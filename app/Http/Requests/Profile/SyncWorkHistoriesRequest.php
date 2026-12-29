<?php

declare(strict_types=1);

namespace App\Http\Requests\Profile;

use App\Enums\ProfileSection;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class SyncWorkHistoriesRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var User|null $target */
        $target = $this->route('user') ?? $this->user();

        return $this->user() !== null
            && $target !== null
            && $this->user()->can('updateSection', [$target, ProfileSection::Work->value]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $maxYear = (int) date('Y') + 1;

        return [
            'work_histories' => ['nullable', 'array', 'max:30'],
            'work_histories.*.start_year' => ['required_with:work_histories.*.company_name_address', 'nullable', 'integer', 'min:1950', "max:{$maxYear}"],
            'work_histories.*.end_year' => ['nullable', 'integer', 'min:1950', "max:{$maxYear}"],
            'work_histories.*.company_name_address' => ['nullable', 'string', 'max:1000'],
            'work_histories.*.position' => ['required_with:work_histories.*.company_name_address', 'nullable', 'string', 'max:150'],
            'work_histories.*.salary_and_benefits' => ['nullable', 'string', 'max:255'],
            'work_histories.*.reason_for_leaving' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
