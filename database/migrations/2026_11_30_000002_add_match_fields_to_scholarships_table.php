<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fields the admin form and AI import can fill directly, so imported scholarships
 * carry what the eligibility check (min_age) and preference match (field, country) use.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scholarships', function (Blueprint $table): void {
            $table->unsignedTinyInteger('min_age')->nullable();
            $table->string('study_field_category')->nullable();
            $table->string('study_country')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('scholarships', function (Blueprint $table): void {
            $table->dropColumn(['min_age', 'study_field_category', 'study_country']);
        });
    }
};
