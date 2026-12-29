<?php

declare(strict_types=1);

namespace App\Http\Requests\Profile;

use App\Enums\ProfileSection;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class SyncOrganizationsRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var User|null $target */
        $target = $this->route('user') ?? $this->user();

        return $this->user() !== null
            && $target !== null
            && $this->user()->can('updateSection', [$target, ProfileSection::Organizations->value]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $maxYear = (int) date('Y') + 1;

        return [
            'organizations' => ['nullable', 'array', 'max:30'],
            'organizations.*.organization_name' => ['nullable', 'string', 'max:255'],
            'organizations.*.type' => ['nullable', 'string', 'max:100'],
            'organizations.*.year' => ['nullable', 'integer', 'min:1950', "max:{$maxYear}"],
            'organizations.*.position' => ['nullable', 'string', 'max:150'],
            'organizations.*.is_active' => ['nullable', 'boolean'],
        ];
    }
}
