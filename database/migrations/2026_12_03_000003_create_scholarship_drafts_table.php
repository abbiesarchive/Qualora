<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * AI-extracted scholarships found by the admin discovery tool. They are only
 * drafts: nothing reaches the scholarships table until an admin reviews them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scholarship_drafts', function (Blueprint $table): void {
            $table->id();
            $table->string('source_url', 2048);
            $table->text('source_text');
            $table->json('data');
            $table->string('status')->default('pending'); // pending, approved, discarded
            $table->foreignId('scholarship_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'source_url']);
        });

        // Same as every other table: no access through Supabase's public API.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE scholarship_drafts ENABLE ROW LEVEL SECURITY');
            DB::statement('REVOKE ALL PRIVILEGES ON TABLE public.scholarship_drafts FROM anon, authenticated, PUBLIC');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('scholarship_drafts');
    }
};
