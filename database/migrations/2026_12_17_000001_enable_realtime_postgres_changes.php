<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Supabase Realtime Postgres Changes (live database changes) for scholarships and saved_scholarships.
 *
 * Realtime only sends a change to a subscriber whose role can SELECT the row, so this adds
 * read policies for the "authenticated" role only. The anon key still reads nothing.
 * Tokens with role "authenticated" are issued only by Laravel (App\Services\SupabaseRealtimeToken)
 * to logged-in users.
 *
 * - scholarships: the catalog every logged-in student already sees, readable by any signed-in token.
 * - saved_scholarships: only the rows whose user_id matches the token's app_user_id claim.
 *
 * Replica identity FULL lets Realtime filter DELETE events by user_id (and send the old row of
 * an UPDATE on scholarships, so pages can ignore AI-cache writes). Postgres only.
 */
return new class extends Migration
{
    private array $tables = ['scholarships', 'saved_scholarships'];

    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('GRANT SELECT ON TABLE public.scholarships, public.saved_scholarships TO authenticated');

        DB::statement('DROP POLICY IF EXISTS "realtime_read_scholarships" ON public.scholarships');
        DB::statement(<<<'SQL'
            CREATE POLICY "realtime_read_scholarships" ON public.scholarships
            FOR SELECT TO authenticated
            USING (true)
        SQL);

        DB::statement('DROP POLICY IF EXISTS "realtime_read_own_saved" ON public.saved_scholarships');
        DB::statement(<<<'SQL'
            CREATE POLICY "realtime_read_own_saved" ON public.saved_scholarships
            FOR SELECT TO authenticated
            USING (user_id::text = ((SELECT auth.jwt()) ->> 'app_user_id'))
        SQL);

        foreach ($this->tables as $table) {
            DB::statement("ALTER TABLE public.\"{$table}\" REPLICA IDENTITY FULL");
        }

        // Supabase creates this publication; add the tables only if they are not in it yet.
        DB::statement(<<<'SQL'
            DO $$
            DECLARE t text;
            BEGIN
                IF NOT EXISTS (SELECT 1 FROM pg_publication WHERE pubname = 'supabase_realtime') THEN
                    CREATE PUBLICATION supabase_realtime;
                END IF;
                FOREACH t IN ARRAY ARRAY['scholarships', 'saved_scholarships'] LOOP
                    IF NOT EXISTS (
                        SELECT 1 FROM pg_publication_tables
                        WHERE pubname = 'supabase_realtime' AND schemaname = 'public' AND tablename = t
                    ) THEN
                        EXECUTE format('ALTER PUBLICATION supabase_realtime ADD TABLE public.%I', t);
                    END IF;
                END LOOP;
            END $$;
        SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        foreach ($this->tables as $table) {
            DB::statement(<<<SQL
                DO \$\$
                BEGIN
                    IF EXISTS (
                        SELECT 1 FROM pg_publication_tables
                        WHERE pubname = 'supabase_realtime' AND schemaname = 'public' AND tablename = '{$table}'
                    ) THEN
                        ALTER PUBLICATION supabase_realtime DROP TABLE public."{$table}";
                    END IF;
                END \$\$;
            SQL);
            DB::statement("ALTER TABLE public.\"{$table}\" REPLICA IDENTITY DEFAULT");
        }

        DB::statement('DROP POLICY IF EXISTS "realtime_read_own_saved" ON public.saved_scholarships');
        DB::statement('DROP POLICY IF EXISTS "realtime_read_scholarships" ON public.scholarships');
        // The SELECT grant is left alone: Supabase grants it to "authenticated" by default,
        // and without a policy RLS still blocks every row.
    }
};
