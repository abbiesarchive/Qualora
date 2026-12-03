<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A scholarship can be open to several countries and several fields of study.
 * study_countries: JSON list; null = any country (the student chooses where to study).
 * study_field_categories: JSON list; null = open to all fields.
 * Existing single values are kept as one-item lists.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scholarships', function (Blueprint $table): void {
            $table->json('study_countries')->nullable();
            $table->json('study_field_categories')->nullable();
        });

        DB::table('scholarships')->orderBy('id')->each(function (object $row): void {
            DB::table('scholarships')->where('id', $row->id)->update([
                'study_countries' => $this->toList($row->study_country),
                'study_field_categories' => $this->toList($row->study_field_category),
            ]);
        });

        Schema::table('scholarships', function (Blueprint $table): void {
            $table->dropColumn(['study_country', 'study_field_category']);
        });
    }

    public function down(): void
    {
        Schema::table('scholarships', function (Blueprint $table): void {
            $table->string('study_country')->nullable();
            $table->string('study_field_category')->nullable();
        });

        // Going back to one value keeps the first one.
        DB::table('scholarships')->orderBy('id')->each(function (object $row): void {
            DB::table('scholarships')->where('id', $row->id)->update([
                'study_country' => json_decode((string) $row->study_countries, true)[0] ?? null,
                'study_field_category' => json_decode((string) $row->study_field_categories, true)[0] ?? null,
            ]);
        });

        Schema::table('scholarships', function (Blueprint $table): void {
            $table->dropColumn(['study_countries', 'study_field_categories']);
        });
    }

    private function toList(?string $value): ?string
    {
        return $value === null || trim($value) === '' ? null : json_encode([trim($value)]);
    }
};
