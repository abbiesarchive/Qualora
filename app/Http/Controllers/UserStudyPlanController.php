<?php

namespace App\Http\Controllers;

use App\Models\Profile;
use App\Models\UserStudyPlan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\Rule;

class UserStudyPlanController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validated($request);
        $profile = $request->user()->profile()->firstOrCreate([]);

        if ($profile->studyPlan()->exists()) {
            return Redirect::route('profile.edit')->with('status', 'study-plan-already-exists');
        }

        $profile->studyPlan()->create($validated);

        return Redirect::route('profile.edit')->with('status', 'study-plan-created');
    }

    public function update(Request $request, string $userStudyPlan): RedirectResponse
    {
        $validated = $this->validated($request);
        $studyPlan = $this->profileForAuthenticatedUser()
            ->studyPlan()
            ->whereKey($userStudyPlan)
            ->firstOrFail();

        $studyPlan->update($validated);

        return Redirect::route('profile.edit')->with('status', 'study-plan-updated');
    }

    public function destroy(string $userStudyPlan): RedirectResponse
    {
        $this->profileForAuthenticatedUser()
            ->studyPlan()
            ->whereKey($userStudyPlan)
            ->firstOrFail()
            ->delete();

        return Redirect::route('profile.edit')->with('status', 'study-plan-deleted');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        foreach (UserStudyPlan::LIST_FIELDS as $field) {
            if ($request->has($field)) {
                $request->merge([$field => UserStudyPlan::cleanList($request->input($field))]);
            }
        }

        return $request->validate([
            'study_field_categories' => ['nullable', 'array', 'max:'.count(UserStudyPlan::FIELDS)],
            'study_field_categories.*' => ['string', Rule::in(UserStudyPlan::FIELDS)],
            'preferred_countries' => ['nullable', 'array', 'max:'.count(UserStudyPlan::LOCATIONS)],
            'preferred_countries.*' => ['string', Rule::in(UserStudyPlan::LOCATIONS)],
            'preferred_funding' => ['nullable', 'string', Rule::in(array_keys(UserStudyPlan::FUNDING))],
        ]);
    }

    private function profileForAuthenticatedUser(): Profile
    {
        return Profile::query()
            ->where('user_id', Auth::id())
            ->firstOrFail();
    }
}
