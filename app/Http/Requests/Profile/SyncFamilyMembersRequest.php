<?php

declare(strict_types=1);

namespace App\Http\Requests\Profile;

use App\Enums\FamilyGroup;
use App\Enums\FamilyMaritalStatus;
use App\Enums\FamilyRelation;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SyncFamilyMembersRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var User|null $target */
        $target = $this->route('user') ?? $this->user();

        return $this->user() !== null && $target !== null && $this->user()->can('updateProfile', $target);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'members' => ['nullable', 'array', 'max:40'],
            'members.*.family_group' => ['required', Rule::enum(FamilyGroup::class)],
            'members.*.relation' => ['required', Rule::enum(FamilyRelation::class)],
            'members.*.name' => ['nullable', 'string', 'max:255'],
            'members.*.gender_id' => ['nullable', 'integer', 'exists:master_genders,id'],
            'members.*.age' => ['nullable', 'integer', 'min:0', 'max:120'],
            'members.*.education_level_id' => ['nullable', 'integer', 'exists:master_education_levels,id'],
            'members.*.occupation' => ['nullable', 'string', 'max:150'],
            'members.*.marital_status' => ['nullable', Rule::enum(FamilyMaritalStatus::class)],
        ];
    }
}
