<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Qualora now matches postgraduate (S2/S3) scholarships. The profile says where the
 * student is now and what they want to study; scholarships say whether a finished
 * degree, work experience or civil-servant status is required.
 *
 * Semester columns stay in place but are no longer checked.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profiles', function (Blueprint $table): void {
            $table->string('academic_status')->nullable();
            $table->string('target_degree')->nullable();
            $table->decimal('work_experience_years', 4, 1)->nullable();
            $table->boolean('is_civil_servant')->nullable();
        });

        Schema::table('scholarships', function (Blueprint $table): void {
            $table->boolean('requires_degree_completed')->nullable();
            $table->decimal('min_experience_years', 4, 1)->nullable();
            $table->boolean('requires_civil_servant')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('profiles', function (Blueprint $table): void {
            $table->dropColumn(['academic_status', 'target_degree', 'work_experience_years', 'is_civil_servant']);
        });

        Schema::table('scholarships', function (Blueprint $table): void {
            $table->dropColumn(['requires_degree_completed', 'min_experience_years', 'requires_civil_servant']);
        });
    }
};
