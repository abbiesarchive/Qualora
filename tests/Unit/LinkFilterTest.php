<?php

namespace Tests\Unit;

use App\Services\Discovery\LinkFilter;
use PHPUnit\Framework\TestCase;

class LinkFilterTest extends TestCase
{
    private function urls(string $pageUrl, string $html): array
    {
        return array_column((new LinkFilter)->candidates($pageUrl, $html), 'url');
    }

    private function links(array $hrefs): string
    {
        return implode('', array_map(fn (string $h) => "<a href=\"{$h}\">link</a>", $hrefs));
    }

    public function test_keeps_same_site_links_and_resolves_relative_ones(): void
    {
        $urls = $this->urls('https://www.example.org/en/funding/index.html', $this->links([
            '/en/scholarships/masters',
            'phd-programme',
            '../about/../study',
            'https://example.org/en/grants?sub=true',
            '//www.example.org/en/apply',
        ]));

        $this->assertSame([
            'https://www.example.org/en/scholarships/masters',
            'https://www.example.org/en/funding/phd-programme',
            'https://www.example.org/en/study',
            'https://example.org/en/grants?sub=true',
            'https://www.example.org/en/apply',
        ], $urls);
    }

    public function test_drops_other_sites_noise_files_and_non_web_links(): void
    {
        $urls = $this->urls('https://example.org/', $this->links([
            'https://other.org/scholarship',
            '/news/2026/new-awardees',
            '/berita/pengumuman',
            '/alumni/stories',
            '/grantee-stories/blog',
            '/login',
            '/images/poster.jpg',
            '/guide.docx',
            'mailto:help@example.org',
            'javascript:void(0)',
            '#top',
            '/scholarships',
        ]));

        $this->assertSame(['https://example.org/scholarships'], $urls);
    }

    public function test_drops_the_same_page_in_other_languages(): void
    {
        $html = $this->links(['/de/programme', '/fr/programme', '/en/programme', '/id/program', '/scholarship']);

        // Start page in English: other languages go; links without a language stay.
        $this->assertSame([
            'https://example.org/en/programme',
            'https://example.org/scholarship',
        ], $this->urls('https://example.org/en/', $html));

        // Start page without a language: English and Indonesian versions stay.
        $this->assertSame([
            'https://example.org/en/programme',
            'https://example.org/id/program',
            'https://example.org/scholarship',
        ], $this->urls('https://example.org/', $html));
    }

    public function test_dedupes_www_trailing_slash_language_switch_and_the_page_itself(): void
    {
        $urls = $this->urls('https://example.org/home', $this->links([
            '/home',
            '/awards/',
            'https://www.example.org/awards',
            '/awards?lang=id',
            '/awards?lang=en',
        ]));

        $this->assertSame(['https://example.org/awards/'], $urls);
    }

    public function test_keeps_the_link_text_short_and_clean(): void
    {
        $candidates = (new LinkFilter)->candidates('https://example.org/', '<a href="/s2"><span>Master&#039;s</span>
            scholarship</a>');

        $this->assertSame("Master's scholarship", $candidates[0]['text']);
    }

    public function test_caps_the_number_of_links(): void
    {
        $hrefs = array_map(fn (int $i) => "/programme-{$i}", range(1, 200));

        $this->assertCount(LinkFilter::MAX_LINKS, $this->urls('https://example.org/', $this->links($hrefs)));
    }
}
