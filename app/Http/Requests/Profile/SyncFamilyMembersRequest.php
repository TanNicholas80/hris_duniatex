<?php

declare(strict_types=1);

namespace App\Http\Requests\Profile;

use App\Enums\FamilyGroup;
use App\Enums\FamilyMaritalStatus;
use App\Enums\FamilyRelation;
use App\Enums\ProfileSection;
use App\Models\MasterOccupation;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SyncFamilyMembersRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var User|null $target */
        $target = $this->route('user') ?? $this->user();
        $actor = $this->user();

        if ($actor === null || $target === null || ! $actor->can('updateSection', [$target, ProfileSection::Family->value])) {
            return false;
        }

        if (! $actor->can('createFamilyMember', $target)) {
            $nonEmptySubmitted = collect($this->input('members', []))
                ->filter(static fn (mixed $m): bool => is_array($m) && trim((string) ($m['name'] ?? '')) !== '')
                ->count();

            if ($nonEmptySubmitted > $target->familyMembers()->count()) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        /** @var User $target */
        $target = $this->route('user') ?? $this->user();
        $historicalGenderIds = $target->familyMembers()->pluck('gender_id')->filter()->unique()->all();
        $historicalEducationIds = $target->familyMembers()->pluck('education_level_id')->filter()->unique()->all();
        $historicalOccupationIds = $target->familyMembers()->pluck('occupation_id')->filter()->unique()->all();

        $activeOrHistorical = static fn (string $table, array $historicalIds) => Rule::exists($table, 'id')
            ->where(static function (Builder $query) use ($historicalIds): void {
                $query->where('is_active', true);
                if ($historicalIds !== []) {
                    $query->orWhereIn('id', $historicalIds);
                }
            });

        return [
            'members' => ['nullable', 'array', 'max:40'],
            'members.*.family_group' => ['required', Rule::enum(FamilyGroup::class)],
            'members.*.relation' => ['required', Rule::enum(FamilyRelation::class)],
            'members.*.name' => ['nullable', 'string', 'max:255'],
            'members.*.gender_id' => ['nullable', 'integer', $activeOrHistorical('master_genders', $historicalGenderIds)],
            'members.*.age' => ['nullable', 'integer', 'min:0', 'max:120'],
            'members.*.education_level_id' => ['nullable', 'integer', $activeOrHistorical('master_education_levels', $historicalEducationIds)],
            'members.*.occupation_id' => ['nullable', 'integer', $activeOrHistorical('master_occupations', $historicalOccupationIds)],
            'members.*.occupation_other' => ['nullable', 'string', 'max:150'],
            'members.*.occupation' => ['nullable', 'string', 'max:150'],
            'members.*.marital_status' => ['nullable', Rule::enum(FamilyMaritalStatus::class)],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $members = $this->input('members', []);
            if (! is_array($members) || $members === []) {
                return;
            }

            $customOccupationIds = MasterOccupation::where('requires_custom_text', true)
                ->pluck('id')
                ->all();

            foreach ($members as $index => $member) {
                if (! is_array($member)) {
                    continue;
                }

                $name = trim((string) ($member['name'] ?? ''));
                if ($name === '') {
                    continue;
                }

                $occupationId = isset($member['occupation_id']) && $member['occupation_id'] !== ''
                    ? (int) $member['occupation_id']
                    : null;

                if ($occupationId !== null
                    && in_array($occupationId, $customOccupationIds, true)
                    && blank($member['occupation_other'] ?? null)
                ) {
                    $validator->errors()->add(
                        "members.{$index}.occupation_other",
                        'Keterangan pekerjaan lainnya wajib diisi jika memilih Lainnya.'
                    );
                }
            }
        });
    }
}
