<?php

namespace App\Http\Requests;

use App\Models\Profile;
use App\Models\User;
use App\Models\UserStudyPlan;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        foreach (UserStudyPlan::LIST_FIELDS as $field) {
            if ($this->has($field)) {
                $this->merge([$field => UserStudyPlan::cleanList($this->input($field))]);
            }
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'sometimes',
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
            'campus' => ['nullable', 'string', 'max:255'],
            'major' => ['nullable', 'string', 'max:255'],
            'academic_status' => ['nullable', 'string', Rule::in(array_keys(Profile::ACADEMIC_STATUSES))],
            'target_degree' => ['nullable', 'string', Rule::in(array_keys(Profile::TARGET_DEGREES))],
            'work_experience_years' => ['nullable', 'numeric', 'min:0', 'max:50'],
            'is_civil_servant' => ['nullable', 'boolean'],
            'gpa' => ['nullable', 'numeric', 'min:0', 'max:4'],
            'age' => ['nullable', 'integer', 'min:15', 'max:60'],
            'nationality' => ['nullable', 'string', 'max:255'],
            'has_financial_need' => ['nullable', 'boolean'],
            'study_field_categories' => ['nullable', 'array', 'max:'.count(UserStudyPlan::FIELDS)],
            'study_field_categories.*' => ['string', Rule::in(UserStudyPlan::FIELDS)],
            'preferred_countries' => ['nullable', 'array', 'max:'.count(UserStudyPlan::LOCATIONS)],
            'preferred_countries.*' => ['string', Rule::in(UserStudyPlan::LOCATIONS)],
            'preferred_funding' => ['nullable', 'string', Rule::in(array_keys(UserStudyPlan::FUNDING))],
        ];
    }
}
