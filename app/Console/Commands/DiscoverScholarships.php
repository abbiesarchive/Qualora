<?php

namespace App\Console\Commands;

use App\Services\Discovery\DiscoveryService;
use Illuminate\Console\Command;

/**
 * Run from a team laptop (not the shared host): reads official scholarship sites
 * and saves what it finds as drafts. Admins then review them at
 * /admin/scholarship-drafts. Nothing is published by this command.
 */
class DiscoverScholarships extends Command
{
    protected $signature = 'scholarships:discover
        {urls* : Start pages of official scholarship sites}
        {--max-pages=25 : Most pages to read per site}
        {--depth=2 : How many links deep to follow from the start page (1-3)}
        {--delay=1 : Seconds to wait between page requests}
        {--force : Read pages again even if they gave drafts recently}
        {--dry-run : Read and extract, but save nothing (still uses AI calls)}';

    protected $description = 'Find scholarship pages on official sites and save them as drafts for admin review';

    public function handle(DiscoveryService $discovery): int
    {
        if (! config('services.discovery.enabled')) {
            $this->warn('The discovery tool is switched off. Set DISCOVERY_ENABLED=true in .env to use it.');

            return self::FAILURE;
        }

        $maxPages = max(1, min(100, (int) $this->option('max-pages')));
        $depth = max(1, min(3, (int) $this->option('depth')));
        $delay = max(0.0, (float) $this->option('delay'));
        $rows = [];

        foreach ($this->argument('urls') as $url) {
            if (! filter_var($url, FILTER_VALIDATE_URL) || ! preg_match('#^https?://#i', $url)) {
                $this->error("Not a web address: {$url}");
                $rows[] = [$url, 0, 0, 0, 'not a web address'];

                continue;
            }

            $this->newLine();
            $this->info("== {$url}");

            $report = $discovery->discover(
                $url, $maxPages, $depth, $delay, (bool) $this->option('force'),
                fn (string $line) => $this->line('  '.$line),
                (bool) $this->option('dry-run'),
            );

            if ($report['stopped']) {
                $this->warn('  '.$report['stopped']);
            }

            $rows[] = [$url, $report['pages'], $report['drafts'], $report['ai_calls'], $report['stopped'] ?? 'done'];
        }

        $this->newLine();
        $this->table(['Site', 'Pages read', $this->option('dry-run') ? 'Would draft' : 'New drafts', 'AI calls', 'Result'], $rows);
        $this->line($this->option('dry-run')
            ? 'Dry run: nothing was saved.'
            : 'Review the drafts at '.route('admin.drafts.index').' before anything is published.');

        return self::SUCCESS;
    }
}
