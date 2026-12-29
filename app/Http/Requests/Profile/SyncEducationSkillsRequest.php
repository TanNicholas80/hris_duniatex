<?php

declare(strict_types=1);

namespace App\Http\Requests\Profile;

use App\Enums\CertificateStatus;
use App\Enums\EducationLevel;
use App\Enums\LanguageProficiency;
use App\Enums\LanguageType;
use App\Enums\ProfileSection;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SyncEducationSkillsRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var User|null $target */
        $target = $this->route('user') ?? $this->user();

        return $this->user() !== null
            && $target !== null
            && $this->user()->can('updateSection', [$target, ProfileSection::Education->value]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $maxYear = (int) date('Y') + 5;

        return [
            'educations' => ['nullable', 'array', 'max:20'],
            'educations.*.level' => ['required', Rule::enum(EducationLevel::class)],
            'educations.*.school_name' => ['nullable', 'string', 'max:255'],
            'educations.*.major' => ['nullable', 'string', 'max:150'],
            'educations.*.gpa' => ['nullable', 'string', 'max:20'],
            'educations.*.start_year' => ['nullable', 'integer', 'min:1950', "max:{$maxYear}"],
            'educations.*.end_year' => ['nullable', 'integer', 'min:1950', "max:{$maxYear}"],

            'courses' => ['nullable', 'array', 'max:30'],
            'courses.*.course_name' => ['nullable', 'string', 'max:255'],
            'courses.*.year' => ['nullable', 'integer', 'min:1950', "max:{$maxYear}"],
            'courses.*.duration' => ['nullable', 'string', 'max:100'],
            'courses.*.certificate_status' => ['nullable', Rule::enum(CertificateStatus::class)],
            'courses.*.funded_by' => ['nullable', 'string', 'max:150'],

            'languages' => ['nullable', 'array', 'max:30'],
            'languages.*.type' => ['required', Rule::enum(LanguageType::class)],
            'languages.*.language_name' => ['nullable', 'string', 'max:100'],
            'languages.*.proficiency' => ['nullable', Rule::enum(LanguageProficiency::class)],
        ];
    }
}
