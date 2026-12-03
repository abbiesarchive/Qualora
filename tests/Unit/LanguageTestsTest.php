<?php

namespace Tests\Unit;

use App\Support\LanguageTests;
use PHPUnit\Framework\TestCase;

class LanguageTestsTest extends TestCase
{
    public function test_common_spellings_map_to_our_test_names(): void
    {
        $this->assertSame('IELTS', LanguageTests::canonical('IELTS Academic'));
        $this->assertSame('TOEFL iBT', LanguageTests::canonical('toefl IBT'));
        $this->assertSame('TOEFL ITP', LanguageTests::canonical('TOEFL PBT/ITP'));
        $this->assertSame('JLPT', LanguageTests::canonical('Japanese Language Proficiency Test'));
        $this->assertNull(LanguageTests::canonical('Cambridge C1 Advanced'));
        $this->assertNull(LanguageTests::canonical(''));
    }

    public function test_scores_are_read_the_way_students_type_them(): void
    {
        $this->assertSame(6.5, LanguageTests::score('6.5'));
        $this->assertSame(6.5, LanguageTests::score('6,5'));
        $this->assertSame(2.0, LanguageTests::score('N2'));
        $this->assertSame(80.0, LanguageTests::score('80/120'));
        $this->assertNull(LanguageTests::score('passed'));
    }

    public function test_clean_keeps_known_tests_with_a_minimum_once_each(): void
    {
        $this->assertSame([
            ['test' => 'IELTS', 'min_score' => 6.5],
            ['test' => 'TOEFL iBT', 'min_score' => 80.0],
        ], LanguageTests::clean([
            ['test' => 'IELTS Academic', 'min_score' => 6.5],
            ['test' => 'TOEFL IBT', 'min_score' => '80'],
            ['test' => 'IELTS', 'min_score' => 7],      // duplicate test: first wins
            ['test' => 'Cambridge', 'min_score' => 180], // unknown test
            ['test' => 'TOEIC', 'min_score' => null],    // no minimum
            ['test' => '', 'min_score' => ''],           // empty form row
        ]));
    }
}
