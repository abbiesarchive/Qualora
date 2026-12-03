<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Field of interest and study location become multi-select (a JSON list each).
 * Existing single answers are kept as one-item lists. Funding stays single:
 * picking both "full" and "partial" would just mean "no preference".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_study_plans', function (Blueprint $table): void {
            $table->json('study_field_categories')->nullable();
            $table->json('preferred_countries')->nullable();
        });

        DB::table('user_study_plans')->orderBy('user_study_plans_id')->each(function (object $row): void {
            DB::table('user_study_plans')->where('user_study_plans_id', $row->user_study_plans_id)->update([
                'study_field_categories' => $this->toList($row->study_field_category),
                'preferred_countries' => $this->toList($row->preferred_country),
            ]);
        });

        Schema::table('user_study_plans', function (Blueprint $table): void {
            $table->dropColumn(['study_field_category', 'preferred_country']);
        });
    }

    public function down(): void
    {
        Schema::table('user_study_plans', function (Blueprint $table): void {
            $table->text('study_field_category')->nullable();
            $table->text('preferred_country')->nullable();
        });

        // Going back to one value keeps the first choice.
        DB::table('user_study_plans')->orderBy('user_study_plans_id')->each(function (object $row): void {
            DB::table('user_study_plans')->where('user_study_plans_id', $row->user_study_plans_id)->update([
                'study_field_category' => json_decode((string) $row->study_field_categories, true)[0] ?? null,
                'preferred_country' => json_decode((string) $row->preferred_countries, true)[0] ?? null,
            ]);
        });

        Schema::table('user_study_plans', function (Blueprint $table): void {
            $table->dropColumn(['study_field_categories', 'preferred_countries']);
        });
    }

    private function toList(?string $value): ?string
    {
        return $value === null || trim($value) === '' ? null : json_encode([trim($value)]);
    }
};
