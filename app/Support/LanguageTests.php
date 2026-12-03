<?php

namespace App\Support;

use App\Http\Controllers\UserLanguageController;

/**
 * Language tests a scholarship can accept, compared with the certificates students
 * add to their profile. Both sides use the same test names, so they always match.
 *
 * Scores are compared as numbers. JLPT is the odd one out: N1 is the best level,
 * so a lower number is better ("JLPT N2 or higher" accepts N1 and N2).
 */
class LanguageTests
{
    /** Spellings found in announcements, mapped to our names. Checked in order. */
    private const ALIASES = [
        'ielts' => 'IELTS',
        'ibt' => 'TOEFL iBT',
        'internet-based' => 'TOEFL iBT',
        'itp' => 'TOEFL ITP',
        'pbt' => 'TOEFL ITP',
        'toeic' => 'TOEIC',
        'duolingo' => 'Duolingo',
        'jlpt' => 'JLPT',
        'japanese language proficiency' => 'JLPT',
        'topik' => 'TOPIK',
        'hsk' => 'HSK',
    ];

    /** @return list<string> tests a scholarship can ask for */
    public static function names(): array
    {
        return array_values(array_diff(UserLanguageController::TESTS, ['Other']));
    }

    /** "TOEFL IBT", "IELTS Academic" -> our name; null when we do not know the test. */
    public static function canonical(?string $name): ?string
    {
        $lower = mb_strtolower(trim((string) $name));
        if ($lower === '') {
            return null;
        }

        foreach (self::names() as $known) {
            if ($lower === mb_strtolower($known)) {
                return $known;
            }
        }

        foreach (self::ALIASES as $needle => $known) {
            if (str_contains($lower, $needle)) {
                return $known;
            }
        }

        return null;
    }

    /** First number in a score as students type it: "6.5" -> 6.5, "N2" -> 2, "80/120" -> 80. */
    public static function score(mixed $raw): ?float
    {
        if (is_int($raw) || is_float($raw)) {
            return (float) $raw;
        }

        return preg_match('/\d+(?:[.,]\d+)?/', (string) $raw, $m) ? (float) str_replace(',', '.', $m[0]) : null;
    }

    public static function meets(string $test, float $score, float $minimum): bool
    {
        return $test === 'JLPT' ? $score <= $minimum : $score >= $minimum;
    }

    /** "IELTS 6.5", "TOEFL iBT 80", "JLPT N2". */
    public static function label(string $test, float $score): string
    {
        $number = rtrim(rtrim(number_format($score, 1, '.', ''), '0'), '.');

        return $test === 'JLPT' ? "JLPT N{$number}" : "{$test} {$number}";
    }

    /**
     * Rows from a form, the AI or the database, cleaned: known tests only, a
     * number as the minimum, one row per test (the first one wins).
     *
     * @return list<array{test: string, min_score: float}>
     */
    public static function clean(mixed $rows): array
    {
        $clean = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            $test = self::canonical(is_array($row) ? ($row['test'] ?? null) : null);
            $min = is_array($row) ? self::score($row['min_score'] ?? null) : null;

            if ($test !== null && $min !== null && ! isset($clean[$test])) {
                $clean[$test] = ['test' => $test, 'min_score' => $min];
            }
        }

        return array_values($clean);
    }
}
