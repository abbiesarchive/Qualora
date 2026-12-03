<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Scholarships usually accept several tests ("IELTS 6.5 or TOEFL iBT 80"), so the
 * single english_test_type + min_english_score pair becomes a JSON list of
 * {test, min_score}. An existing pair is kept as a one-item list.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scholarships', function (Blueprint $table): void {
            $table->json('language_tests')->nullable();
        });

        DB::table('scholarships')->orderBy('id')->each(function (object $row): void {
            $test = trim((string) $row->english_test_type);
            if ($test === '' || $row->min_english_score === null) {
                return;
            }

            DB::table('scholarships')->where('id', $row->id)->update([
                'language_tests' => json_encode([['test' => $test, 'min_score' => (float) $row->min_english_score]]),
            ]);
        });

        Schema::table('scholarships', function (Blueprint $table): void {
            $table->dropColumn(['english_test_type', 'min_english_score']);
        });
    }

    public function down(): void
    {
        Schema::table('scholarships', function (Blueprint $table): void {
            $table->string('english_test_type')->nullable();
            $table->decimal('min_english_score', 5, 1)->nullable();
        });

        // Going back to one test keeps the first one.
        DB::table('scholarships')->orderBy('id')->each(function (object $row): void {
            $first = json_decode((string) $row->language_tests, true)[0] ?? null;
            DB::table('scholarships')->where('id', $row->id)->update([
                'english_test_type' => $first['test'] ?? null,
                'min_english_score' => $first['min_score'] ?? null,
            ]);
        });

        Schema::table('scholarships', function (Blueprint $table): void {
            $table->dropColumn('language_tests');
        });
    }
};
