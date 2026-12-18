<?php

namespace App\Http\Controllers;

use App\Models\Scholarship;
use App\Models\UserApplication;
use App\Services\EligibilityService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /** How many top matches the dashboard shows. */
    public const TOP_MATCHES = 3;

    /** Eligibility fields that count toward profile completeness (label => column). */
    public const PROFILE_FIELDS = [
        'Academic status' => 'academic_status',
        'Target degree' => 'target_degree',
        'GPA' => 'gpa',
        'Major' => 'major',
        'Age' => 'age',
        'Campus' => 'campus',
        'Nationality' => 'nationality',
        'Work experience' => 'work_experience_years',
        'Civil servant (ASN)' => 'is_civil_servant',
        'Financial need' => 'has_financial_need',
    ];

    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $profile = $user->profile;

        // Missing values mean "unknown", so null (not false) is what counts as unfilled.
        $missing = collect(self::PROFILE_FIELDS)
            ->filter(fn (string $column) => $profile === null || $profile->{$column} === null || $profile->{$column} === '')
            ->keys()
            ->values();

        $total = count(self::PROFILE_FIELDS);

        $applications = $user->applications()
            ->with('scholarship')
            ->orderByDesc('applied_at')
            ->get();
        $applicationCounts = [
            'total' => $applications->count(),
            'accepted' => $applications->where('status', 'accepted')->count(),
            'rejected' => $applications->where('status', 'rejected')->count(),
        ];
        $upcomingAnnouncements = $applications->filter(function (UserApplication $application) {
            $scholarship = $application->scholarship;

            return $scholarship?->announcement_date && $scholarship->announcement_date->isFuture();
        })->sortBy(fn (UserApplication $application) => $application->scholarship->announcement_date);

        // Top matches: same ranking and statuses as the results page (EligibilityService),
        // limited to scholarships the student may be eligible or almost eligible for.
        $topMatches = collect();
        if ($profile !== null) {
            $profile->loadMissing('languages', 'studyPlan');
            $open = Scholarship::query()
                ->open()
                ->with(['eligibility', 'studyRequirements', 'languageRequirements'])
                ->get();
            $topMatches = app(EligibilityService::class)
                ->rank($profile, $open)
                ->filter(fn (array $row) => in_array($row['result']['status'], [EligibilityService::ELIGIBLE, EligibilityService::ALMOST], true))
                ->take(self::TOP_MATCHES)
                ->values();
        }

        return view('dashboard', [
            'topMatches' => $topMatches,
            'user' => $user,
            'hasProfile' => $profile !== null,
            'missing' => $missing,
            'completePercent' => (int) round(($total - $missing->count()) / $total * 100),
            'applications' => $applications,
            'applicationCounts' => $applicationCounts,
            'upcomingAnnouncements' => $upcomingAnnouncements,
        ]);
    }
}
