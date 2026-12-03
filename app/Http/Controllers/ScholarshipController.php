<?php

namespace App\Http\Controllers;

use App\Models\Scholarship;
use App\Models\ScholarshipStudyRequirement;
use App\Services\EligibilityService;
use App\Services\FitNoteService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ScholarshipController extends Controller
{
    private const PER_PAGE = 9;

    public function index(Request $request, EligibilityService $eligibilityService): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', 'in:full,partial'],
            'category' => ['nullable', 'string', 'max:50'],
            'country' => ['nullable', 'string', 'max:100'],
            'countries' => ['nullable', 'array'],
            'countries.*' => ['required', 'string', 'max:100'],
            'location' => ['nullable', 'in:domestic,abroad'],
            'view' => ['nullable', 'in:all,saved'],
            'sort' => ['nullable', Rule::in(EligibilityService::SORTS)],
        ]);

        $selectedCountries = $filters['countries'] ?? [];
        if (! empty($filters['country'])) {
            $selectedCountries[] = $filters['country'];
        }
        $selectedCountries = array_values(array_unique($selectedCountries));

        $countries = array_values(array_unique(array_merge(
            config('countries', []),
            Scholarship::query()
                ->whereNotNull('study_countries')
                ->pluck('study_countries')
                ->flatten()
                ->filter()
                ->all(),
            ScholarshipStudyRequirement::query()
                ->whereNotNull('study_country')
                ->where('study_country', '!=', '')
                ->distinct()
                ->pluck('study_country')
                ->all(),
        )));
        sort($countries, SORT_NATURAL | SORT_FLAG_CASE);

        $closingSoon = Scholarship::query()
            ->where('is_active', true)
            ->whereDate('deadline', '>=', today())
            ->orderBy('deadline')
            ->limit(4)
            ->get();

        $scholarships = Scholarship::query()
            ->where('is_active', true)
            ->where(function ($query) {
                $query->whereNull('open_date')
                    ->orWhereDate('open_date', '<=', today());
            })
            ->where(function ($query) {
                $query->whereNull('deadline')
                    ->orWhereDate('deadline', '>=', today());
            })
            ->with(['eligibility', 'benefitsList', 'studyRequirements', 'documentsList'])
            ->when(($filters['view'] ?? 'all') === 'saved', function ($query) use ($request) {
                $query->whereHas('savedBy', fn ($query) => $query->where('user_id', $request->user()->getKey()));
            })
            ->when($filters['search'] ?? null, function ($query, string $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('provider', 'like', "%{$search}%");
                });
            })
            ->when($filters['type'] ?? null, function ($query, string $type) {
                $query->where('scholarship_type', $type);
            })
            ->when($filters['category'] ?? null, function ($query, string $category) {
                $query->where('scholarship_category', $category);
            })
            ->withExists([
                'savedBy as is_saved' => fn ($query) => $query->where('user_id', $request->user()->getKey()),
                'applications as is_applied' => fn ($query) => $query->where('user_id', $request->user()->getKey()),
            ])
            ->get()
            // Countries are a JSON list (empty = any country), so these two filters
            // run in PHP. "Any country" scholarships match every country and both locations.
            ->when($selectedCountries !== [], fn ($list) => $list->filter(
                fn (Scholarship $s) => collect($selectedCountries)->contains(fn (string $c) => $s->offersCountry($c)),
            ))
            ->when($filters['location'] ?? null, fn ($list, string $location) => $list->filter(
                fn (Scholarship $s) => $location === 'abroad'
                    ? $s->anyCountry() || array_diff($s->countries(), ['Indonesia']) !== []
                    : $s->offersCountry('Indonesia'),
            ))
            ->values();

        // Ranking needs every result's eligibility and preference fit, so it runs
        // in PHP on the filtered list and the page is cut afterwards.
        $profile = $request->user()->profile?->loadMissing('languages', 'studyPlan');
        $sort = $filters['sort'] ?? 'best';
        $ranked = $eligibilityService->rank($profile, $scholarships, $sort);

        $page = LengthAwarePaginator::resolveCurrentPage();
        $results = (new LengthAwarePaginator(
            $ranked->forPage($page, self::PER_PAGE)->values(),
            $ranked->count(),
            self::PER_PAGE,
            $page,
            ['path' => $request->url(), 'pageName' => 'page'],
        ))->withQueryString();

        return view('scholarships.index', [
            'results' => $results,
            'sort' => $sort,
            'hasProfile' => $profile !== null,
            'hasPreferences' => $profile?->studyPlan !== null && array_filter($profile->studyPlan->only(['study_field_categories', 'preferred_countries', 'preferred_funding'])) !== [],
            'filters' => $filters,
            'selectedCountries' => $selectedCountries,
            'countries' => $countries,
            'closingSoon' => $closingSoon,
        ]);
    }

    public function show(Request $request, Scholarship $scholarship, EligibilityService $eligibilityService, FitNoteService $fitNotes): View
    {
        $scholarship->load([
            'eligibility',
            'studyRequirements',
            'languageRequirements',
            'benefitsList',
            'documentsList',
            'selections',
        ]);

        $user = $request->user();
        $profile = $user->profile?->loadMissing('languages', 'studyPlan');

        $isSaved = $user->savedScholarships()->where('scholarship_id', $scholarship->id)->exists();
        $userApplication = $user->applications()->where('scholarship_id', $scholarship->id)->first();

        $match = $eligibilityService->check($profile, $scholarship);

        return view('scholarships.show', [
            'scholarship' => $scholarship,
            'isSaved' => $isSaved,
            'userApplication' => $userApplication,
            'match' => $match,
            'hasProfile' => $profile !== null,
            // Cached AI note only; the AI is never called on page load.
            'fitNote' => $fitNotes->cached($user, $scholarship),
            'hasExperiences' => $profile !== null && $profile->experiences()->exists(),
        ]);
    }
}
