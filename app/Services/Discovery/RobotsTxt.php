<?php

namespace App\Services\Discovery;

use App\Exceptions\PageFetchException;
use App\Services\PageTextFetcher;

/**
 * Respects a site's robots.txt before the discovery tool reads a page.
 *
 * Reads the rules for "User-agent: *" (or a group naming Qualora), and lets the
 * longest matching Allow/Disallow path win. No robots.txt, or one we cannot
 * read, means no rules. Rules are fetched once per site per run.
 */
class RobotsTxt
{
    /** @var array<string, list<array{allow: bool, path: string}>> origin => rules */
    private array $rules = [];

    public function __construct(private PageTextFetcher $fetcher) {}

    public function allows(string $url): bool
    {
        $p = parse_url($url);
        $origin = ($p['scheme'] ?? 'https').'://'.($p['host'] ?? '').(isset($p['port']) ? ':'.$p['port'] : '');
        $path = ($p['path'] ?? '/').(isset($p['query']) ? '?'.$p['query'] : '');

        $this->rules[$origin] ??= $this->load($origin);

        $best = null;
        foreach ($this->rules[$origin] as $rule) {
            if ($this->matches($rule['path'], $path) && ($best === null || strlen($rule['path']) > strlen($best['path'])
                || (strlen($rule['path']) === strlen($best['path']) && $rule['allow']))) {
                $best = $rule;
            }
        }

        return $best === null || $best['allow'];
    }

    /**
     * @return list<array{allow: bool, path: string}>
     */
    public function parse(string $body): array
    {
        $groups = [];
        $agents = [];
        $readingAgents = false;

        foreach (preg_split('/\r\n|\r|\n/', $body) ?: [] as $line) {
            $line = trim(preg_replace('/#.*$/', '', $line) ?? '');
            if (! str_contains($line, ':')) {
                continue;
            }
            [$key, $value] = array_map('trim', explode(':', $line, 2));
            $key = strtolower($key);

            if ($key === 'user-agent') {
                if (! $readingAgents) {
                    $agents = [];
                }
                $agents[] = strtolower($value);
                $readingAgents = true;

                continue;
            }

            $readingAgents = false;
            if (in_array($key, ['allow', 'disallow'], true)) {
                foreach ($agents as $agent) {
                    $groups[$agent][] = ['allow' => $key === 'allow', 'path' => $value];
                }
            }
        }

        // A group naming us wins over the "*" group.
        $mine = array_filter($groups, fn (string $agent) => str_contains($agent, 'qualora'), ARRAY_FILTER_USE_KEY);
        $rules = $mine !== [] ? array_merge(...array_values($mine)) : ($groups['*'] ?? []);

        // "Disallow:" with an empty path means "allow everything".
        return array_values(array_filter($rules, fn (array $r) => $r['path'] !== ''));
    }

    /** @return list<array{allow: bool, path: string}> */
    private function load(string $origin): array
    {
        try {
            $response = $this->fetcher->download($origin.'/robots.txt', DiscoveryService::USER_AGENT);
        } catch (PageFetchException) {
            return [];
        }

        return $response['status'] === 200 ? $this->parse($response['body']) : [];
    }

    /** Robots.txt paths are prefixes; "*" matches anything and a final "$" anchors the end. */
    private function matches(string $rule, string $path): bool
    {
        $pattern = '#^'.str_replace(['\*', '\$'], ['.*', '$'], preg_quote($rule, '#')).'#';

        return (bool) preg_match($pattern, $path);
    }
}
