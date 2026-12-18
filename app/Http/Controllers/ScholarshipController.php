<?php

namespace App\Http\Controllers;

use App\Models\Scholarship;
use App\Models\ScholarshipStudyRequirement;
use App\Models\UserStudyPlan;
use App\Services\EligibilityService;
use App\Services\FitNoteService;
use App\Services\PreferenceMatchService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ScholarshipController extends Controller
{
    private const PER_PAGE = 9;

    public function index(Request $request, EligibilityService $eligibilityService, PreferenceMatchService $preferences): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', 'in:full,partial'],
            'category' => ['nullable', 'string', 'max:50'],
            'country' => ['nullable', 'string', 'max:100'],
            'countries' => ['nullable', 'array'],
            'countries.*' => ['required', 'string', 'max:100'],
            'location' => ['nullable', 'in:domestic,abroad'],
            'regions' => ['nullable', 'array'],
            'regions.*' => ['required', 'string', Rule::in(self::studyRegions())],
            // Set by the filter form: the student chose the filters, so their profile is not applied.
            'filtered' => ['nullable', 'boolean'],
            'view' => ['nullable', 'in:all,saved'],
            'sort' => ['nullable', Rule::in(EligibilityService::SORTS)],
        ]);

        $selectedCountries = $filters['countries'] ?? [];
        if (! empty($filters['country'])) {
            $selectedCountries[] = $filters['country'];
        }
        $selectedCountries = array_values(array_unique($selectedCountries));

        // "Where you want to study" starts from the student's study preferences on a fresh visit
        // to the full list. Once they use the filters (or clear them), their own choice wins.
        $profile = $request->user()->profile?->loadMissing('languages', 'studyPlan');
        $selectedRegions = array_values(array_unique($filters['regions'] ?? []));
        $regionsFromProfile = false;
        if (! $request->has('regions') && ! $request->boolean('filtered') && ($filters['view'] ?? 'all') !== 'saved') {
            $preferred = array_values(array_intersect((array) ($profile?->studyPlan?->preferred_countries ?? []), UserStudyPlan::LOCATIONS));
            if ($preferred !== [] && ! in_array('Open to anywhere', $preferred, true)) {
                $selectedRegions = $preferred;
                $regionsFromProfile = true;
            }
        }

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
            ->open()
            ->with(['eligibility', 'benefitsList', 'studyRequirements', 'languageRequirements', 'documentsList'])
            ->when(($filters['view'] ?? 'all') === 'saved', function ($query) use ($request) {
                $query->whereHas('savedBy', fn ($query) => $query->where('user_id', $request->user()->getKey()));
            })
            ->when($filters['search'] ?? null, function ($query, string $search) {
                // Case-insensitive on every database (PostgreSQL LIKE is case-sensitive),
                // and % or _ typed by the student are matched literally.
                $term = '%'.addcslashes(trim($search), '\\%_').'%';
                $query->where(function ($query) use ($term) {
                    $query->whereLike('name', $term)
                        ->orWhereLike('provider', $term);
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
            ->when($selectedRegions !== [], fn ($list) => $list->filter(
                fn (Scholarship $s) => $preferences->offersRegion($s, $selectedRegions),
            ))
            ->when($filters['location'] ?? null, fn ($list, string $location) => $list->filter(
                fn (Scholarship $s) => $location === 'abroad'
                    ? $s->anyCountry() || array_diff($s->countries(), ['Indonesia']) !== []
                    : $s->offersCountry('Indonesia'),
            ))
            ->values();

        // Ranking needs every result's eligibility and preference fit, so it runs
        // in PHP on the filtered list and the page is cut afterwards.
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
            'regions' => self::studyRegions(),
            'selectedRegions' => $selectedRegions,
            'regionsFromProfile' => $regionsFromProfile,
            'countries' => $countries,
            'closingSoon' => $closingSoon,
        ]);
    }

    /** @return list<string> the profile's study locations, without "Open to anywhere" (that is no filter) */
    private static function studyRegions(): array
    {
        return array_values(array_diff(UserStudyPlan::LOCATIONS, ['Open to anywhere']));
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
