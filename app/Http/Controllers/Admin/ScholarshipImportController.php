<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\PageFetchException;
use App\Http\Controllers\Controller;
use App\Models\Scholarship;
use App\Models\ScholarshipDraft;
use App\Services\PageTextFetcher;
use App\Services\ScholarshipExtractionService;
use App\Support\ScholarshipRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\MessageBag;
use Illuminate\View\View;

/**
 * Review step for AI-extracted scholarships. Nothing reaches the database until
 * an admin has edited the drafts and every row passes the normal admin rules.
 */
class ScholarshipImportController extends Controller
{
    public const SESSION_KEY = 'admin_import';

    public function create(Request $request): View
    {
        return view('admin.scholarships.import', [
            'import' => $request->session()->get(self::SESSION_KEY),
            'countries' => config('countries'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $rows = array_slice((array) $request->input('items', []), 0, ScholarshipExtractionService::MAX_ITEMS, true);
        $rows = array_filter($rows, fn ($row) => is_array($row) && ! empty($row['include']));

        if ($rows === []) {
            return back()->withInput()->with('import_error', 'Tick at least one scholarship to save.');
        }

        $errors = new MessageBag;
        $clean = [];
        $seen = [];

        foreach ($rows as $i => $row) {
            $validator = Validator::make($row, ScholarshipRules::rules($row['year'] ?? null), ScholarshipRules::messages());

            if ($validator->fails()) {
                foreach ($validator->errors()->messages() as $field => $messages) {
                    foreach ($messages as $message) {
                        $errors->add("items.$i.$field", $message);
                    }
                }

                continue;
            }

            $data = ScholarshipRules::normalizeForStorage($validator->validated());
            $key = mb_strtolower($data['name']).'|'.$data['year'];

            if (isset($seen[$key])) {
                $errors->add("items.$i.name", 'The same name and year appears twice in this batch.');

                continue;
            }

            $seen[$key] = true;
            $clean[$i] = $data;
        }

        if ($errors->isNotEmpty()) {
            return back()->withInput()->withErrors($errors);
        }

        $import = $request->session()->get(self::SESSION_KEY, []);

        DB::transaction(function () use ($clean, $import, $request): void {
            $saved = array_map(fn (array $data) => Scholarship::create($data), $clean);
            $this->closeDrafts($import, $request->user()->id, $saved);
        });

        $request->session()->forget(self::SESSION_KEY);

        // Drafts from the discovery tool go back to the drafts list, where more may wait.
        return redirect()
            ->route(empty($import['draft_ids']) ? 'admin.scholarships.index' : 'admin.drafts.index')
            ->with('status', count($clean).' scholarship(s) saved.');
    }

    /**
     * Downloads one page the admin typed in and puts its text in the extraction box.
     * No AI call and nothing saved: the admin reads the text, then clicks Extract.
     */
    public function fetch(Request $request, PageTextFetcher $fetcher): RedirectResponse
    {
        $url = $request->validate(['url' => ['required', 'url', 'max:2000']])['url'];

        try {
            $page = $fetcher->fetchPage($url)['text'];
        } catch (PageFetchException $e) {
            return redirect()->route('admin.scholarships.import')->withInput()->with('import_error', $e->getMessage());
        }

        // The "Source URL" line counts toward the limit too, or Extract would reject the text.
        $full = "Source URL: $url\n\n$page";
        $text = mb_substr($full, 0, ScholarshipExtractionService::SOURCE_MAX_CHARS);

        $notice = 'Page text loaded below. Read it, trim anything unrelated, then click Extract.';
        if (mb_strlen($full) > mb_strlen($text)) {
            $notice .= ' This page is long, so only its first '.number_format(ScholarshipExtractionService::SOURCE_MAX_CHARS)
                .' characters fit. If a requirement is missing, delete menu text at the top and paste the missing part.';
        }

        return redirect()->route('admin.scholarships.import')
            ->withInput(['text' => $text])
            ->with('import_notice', $notice);
    }

    /**
     * "Discard these drafts". For drafts from the discovery tool, ?keep=1 means
     * "leave for later": they stay pending in the drafts list.
     */
    public function discard(Request $request): RedirectResponse
    {
        $import = $request->session()->pull(self::SESSION_KEY, []);

        if (! empty($import['draft_ids'])) {
            if (! $request->boolean('keep')) {
                $this->closeDrafts($import, $request->user()->id, []);
            }

            return redirect()->route('admin.drafts.index');
        }

        return redirect()->route('admin.scholarships.import');
    }

    /**
     * Mark discovery drafts as reviewed: the ones saved become approved (linked to
     * their new scholarship), the rest of the batch is discarded. Drafts another
     * admin already handled are left alone.
     *
     * @param  array<string, mixed>  $import  the review session
     * @param  array<int, Scholarship>  $saved  row index => saved scholarship
     */
    private function closeDrafts(array $import, int $adminId, array $saved): void
    {
        foreach ($import['draft_ids'] ?? [] as $i => $draftId) {
            ScholarshipDraft::pending()->whereKey($draftId)->update([
                'status' => isset($saved[$i]) ? ScholarshipDraft::APPROVED : ScholarshipDraft::DISCARDED,
                'scholarship_id' => isset($saved[$i]) ? $saved[$i]->id : null,
                'reviewed_by' => $adminId,
                'reviewed_at' => now(),
            ]);
        }
    }
}
