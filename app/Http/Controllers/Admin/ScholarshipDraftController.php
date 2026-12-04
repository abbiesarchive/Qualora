<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ScholarshipDraft;
use App\Services\ScholarshipExtractionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Drafts found by `php artisan scholarships:discover`, grouped by the page they
 * came from. Reviewing a page opens the normal AI import review screen with
 * that page's drafts and source text; nothing is published from here.
 */
class ScholarshipDraftController extends Controller
{
    public function index(): View
    {
        $this->ensureEnabled();

        $groups = ScholarshipDraft::pending()
            ->orderBy('created_at')
            ->get()
            ->groupBy('source_url');

        return view('admin.drafts.index', ['groups' => $groups]);
    }

    /** Open one page's pending drafts in the import review screen. */
    public function review(Request $request, ScholarshipDraft $draft): RedirectResponse
    {
        $this->ensureEnabled();

        $drafts = ScholarshipDraft::pending()
            ->where('source_url', $draft->source_url)
            ->orderBy('id')
            ->limit(ScholarshipExtractionService::MAX_ITEMS)
            ->get();

        if ($drafts->isEmpty()) {
            return redirect()->route('admin.drafts.index')->with('status', 'Those drafts were already reviewed.');
        }

        $request->session()->put(ScholarshipImportController::SESSION_KEY, [
            'text' => "Source URL: {$draft->source_url}\n\n{$drafts->first()->source_text}",
            'items' => $drafts->pluck('data')->all(),
            'skipped' => 0,
            'draft_ids' => $drafts->pluck('id')->all(),
            'source_url' => $draft->source_url,
        ]);

        return redirect()->route('admin.scholarships.import');
    }

    /** Discard every pending draft from the same page. */
    public function discard(Request $request, ScholarshipDraft $draft): RedirectResponse
    {
        $this->ensureEnabled();

        $count = ScholarshipDraft::pending()
            ->where('source_url', $draft->source_url)
            ->update([
                'status' => ScholarshipDraft::DISCARDED,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);

        return redirect()->route('admin.drafts.index')->with('status', "{$count} draft(s) discarded.");
    }

    /** The whole drafts area is hidden (404) while the discovery tool is switched off. */
    private function ensureEnabled(): void
    {
        abort_unless(config('services.discovery.enabled'), 404);
    }
}
