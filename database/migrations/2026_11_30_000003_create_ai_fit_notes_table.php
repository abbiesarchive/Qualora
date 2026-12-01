<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Cached, per-student AI notes linking a student's experience to a scholarship's
 * written requirements. Deleted with the user (privacy) or the scholarship.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_fit_notes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('scholarship_id')->constrained()->cascadeOnDelete();
            $table->json('content');
            // Hash of the inputs sent to the AI; a changed profile or scholarship means a stale note.
            $table->string('input_hash', 64);
            $table->timestamps();

            $table->unique(['user_id', 'scholarship_id']);
        });

        // Same as every other table: no access through Supabase's public API.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE ai_fit_notes ENABLE ROW LEVEL SECURITY');
            DB::statement('REVOKE ALL PRIVILEGES ON TABLE public.ai_fit_notes FROM anon, authenticated, PUBLIC');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_fit_notes');
    }
};
