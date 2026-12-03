<?php

namespace App\Services\Discovery;

use App\Exceptions\GeminiException;
use App\Exceptions\NoScholarshipFoundException;
use App\Exceptions\PageFetchException;
use App\Models\Scholarship;
use App\Models\ScholarshipDraft;
use App\Services\PageTextFetcher;
use App\Services\ScholarshipExtractionService;

/**
 * Admin discovery tool: start from an official scholarship site, find its
 * scholarship pages and turn them into DRAFTS for admin review.
 *
 * Bounded on purpose (CLAUDE.md rule 9): same site only, a page limit, a pause
 * between requests, robots.txt respected, SSRF-safe fetching. The AI only picks
 * links and copies facts; nothing becomes a real scholarship until an admin
 * reviews and saves it (rule 4).
 *
 * Flow per site: read the start page and extract any scholarships on it, then
 * let the AI pick promising links. Pages that hold no scholarship themselves
 * (e.g. a "programmes" list) get their links picked too, up to $depth levels.
 */
class DiscoveryService
{
    public const USER_AGENT = 'QualoraBot/1.0 (admin scholarship discovery; reviewed by a human)';

    /** A page that already gave drafts this recently is not read again. */
    public const REREAD_AFTER_DAYS = 180;

    /** Stop a site after this many AI errors in a row (e.g. the free-tier limit). */
    private const MAX_AI_ERRORS = 3;

    public function __construct(
        private PageTextFetcher $fetcher,
        private LinkFilter $links,
        private RobotsTxt $robots,
        private ScholarshipLinkPicker $picker,
        private ScholarshipExtractionService $extractor,
    ) {}

    /**
     * @param  callable(string): void|null  $log  progress lines for the command output
     * @param  bool  $dryRun  read and extract, but save no drafts
     * @return array{site: string, pages: int, drafts: int, ai_calls: int, skipped: list<array{url: string, reason: string}>, stopped: ?string}
     */
    public function discover(string $startUrl, int $maxPages = 25, int $depth = 2, float $delaySeconds = 1.0, bool $force = false, ?callable $log = null, bool $dryRun = false): array
    {
        $log ??= fn (string $line) => null;
        $report = ['site' => $startUrl, 'pages' => 0, 'drafts' => 0, 'ai_calls' => 0, 'skipped' => [], 'stopped' => null];
        $queue = [[$startUrl, 0]];
        $seen = [];
        $found = $this->knownNames();
        $aiErrors = 0;

        while ($queue !== [] && $report['pages'] < $maxPages) {
            [$url, $level] = array_shift($queue);

            if (isset($seen[$url])) {
                continue;
            }
            $seen[$url] = true;

            if (! $this->robots->allows($url)) {
                $this->skip($report, $log, $url, 'robots.txt asks bots not to read this page');

                continue;
            }

            if (! $force && $level > 0 && $this->readRecently($url)) {
                $this->skip($report, $log, $url, 'already gave drafts in the last '.self::REREAD_AFTER_DAYS.' days (use --force to read again)');

                continue;
            }

            if ($report['pages'] > 0 && $delaySeconds > 0) {
                usleep((int) ($delaySeconds * 1_000_000));
            }

            try {
                $page = $this->fetcher->fetchPage($url, self::USER_AGENT);
            } catch (PageFetchException $e) {
                $reason = $e->status === 403 ? 'the site blocks automated requests (403), use the paste flow' : $e->getMessage();
                $this->skip($report, $log, $url, $reason);

                if ($level === 0) {
                    $report['stopped'] = 'Could not read the start page.';

                    return $report;
                }

                continue;
            }

            $report['pages']++;
            $seen[$page['url']] = true;
            $log("Read {$page['url']}");

            // 1. Scholarships written on this page.
            $items = [];
            try {
                $report['ai_calls']++;
                $items = $this->extractor->extract("Source URL: {$page['url']}\n\n".$page['text'])['items'];
                $aiErrors = 0;
            } catch (NoScholarshipFoundException) {
                // A normal answer for a page that only lists links.
                $aiErrors = 0;
            } catch (GeminiException $e) {
                $log('  AI error: '.$e->getMessage());
                if (++$aiErrors >= self::MAX_AI_ERRORS) {
                    $report['stopped'] = 'Stopped after repeated AI errors. Try again later.';

                    return $report;
                }
            }

            foreach ($items as $item) {
                $key = self::nameKey($item['name']);
                if (isset($found[$key])) {
                    $log("  Skipped \"{$item['name']}\": already in Qualora or in the drafts");

                    continue;
                }
                $found[$key] = true;
                $report['drafts']++;

                if ($dryRun) {
                    $log("  Would draft: {$item['name']}");

                    continue;
                }

                $draft = new ScholarshipDraft;
                $draft->forceFill([
                    'source_url' => $page['url'],
                    'source_text' => mb_substr($page['text'], 0, ScholarshipExtractionService::SOURCE_MAX_CHARS),
                    'data' => $item,
                    'status' => ScholarshipDraft::PENDING,
                ])->save();

                $log("  Draft: {$item['name']}");
            }

            // 2. Follow links from the start page, and from pages that only point elsewhere.
            if ($level < $depth && ($level === 0 || $items === [])) {
                $candidates = array_values(array_filter(
                    $this->links->candidates($page['url'], $page['html']),
                    fn (array $link) => ! isset($seen[$link['url']]),
                ));

                $budget = $maxPages - $report['pages'] - count($queue);
                if ($candidates !== [] && $budget > 0) {
                    try {
                        $report['ai_calls']++;
                        foreach ($this->picker->pick($page['url'], $candidates, $budget) as $next) {
                            $queue[] = [$next, $level + 1];
                        }
                        $aiErrors = 0;
                    } catch (GeminiException $e) {
                        $log('  AI error while choosing links: '.$e->getMessage());
                        if (++$aiErrors >= self::MAX_AI_ERRORS) {
                            $report['stopped'] = 'Stopped after repeated AI errors. Try again later.';

                            return $report;
                        }
                    }
                }
            }
        }

        if ($queue !== []) {
            $report['stopped'] = 'Reached the page limit; '.count($queue).' page(s) were not read.';
        }

        return $report;
    }

    /**
     * Names already saved as scholarships or waiting as pending drafts, so the
     * same scholarship found on two pages (or two runs) is drafted only once.
     *
     * @return array<string, true>
     */
    private function knownNames(): array
    {
        $names = Scholarship::query()->pluck('name')
            ->merge(ScholarshipDraft::pending()->get()->map(fn (ScholarshipDraft $d) => $d->data['name'] ?? null));

        return $names->filter()->mapWithKeys(fn (string $n) => [self::nameKey($n) => true])->all();
    }

    /**
     * Compare names by their letters and digits only, so "Study Scholarships – Music",
     * "Study Scholarships - Music" and "Study Scholarships - Music (STM)" are one scholarship.
     */
    public static function nameKey(string $name): string
    {
        $name = preg_replace('/\([^)]*\)/u', ' ', mb_strtolower($name)) ?? $name;

        return preg_replace('/[^\p{L}\p{N}]+/u', '', $name) ?? $name;
    }

    private function readRecently(string $url): bool
    {
        return ScholarshipDraft::query()
            ->where('source_url', $url)
            ->where('created_at', '>=', now()->subDays(self::REREAD_AFTER_DAYS))
            ->exists();
    }

    /** @param  callable(string): void  $log */
    private function skip(array &$report, callable $log, string $url, string $reason): void
    {
        $report['skipped'][] = ['url' => $url, 'reason' => $reason];
        $log("Skipped {$url}: {$reason}");
    }
}
