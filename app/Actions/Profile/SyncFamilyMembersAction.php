<?php

declare(strict_types=1);

namespace App\Actions\Profile;

use App\Models\MasterOccupation;
use App\Models\User;
use App\Services\ProfileCompletenessService;
use Illuminate\Support\Facades\DB;

class SyncFamilyMembersAction
{
    public function __construct(
        private readonly ProfileCompletenessService $completenessService,
    ) {}

    /**
     * @param  array<int, array<string, mixed>>  $members
     */
    public function execute(User $user, array $members): void
    {
        DB::transaction(function () use ($user, $members): void {
            $user->familyMembers()->delete();

            $occupationIds = collect($members)
                ->pluck('occupation_id')
                ->filter(static fn (mixed $id): bool => filled($id))
                ->map(static fn (mixed $id): int => (int) $id)
                ->unique()
                ->values()
                ->all();

            $occupationsById = $occupationIds !== []
                ? MasterOccupation::whereIn('id', $occupationIds)->get()->keyBy('id')
                : collect();

            $sequenceCounters = [];

            foreach ($members as $member) {
                $name = trim((string) ($member['name'] ?? ''));

                if ($name === '') {
                    continue;
                }

                $relation = (string) $member['relation'];
                $sequenceCounters[$relation] = ($sequenceCounters[$relation] ?? 0) + 1;

                $occupationId = filled($member['occupation_id'] ?? null) ? (int) $member['occupation_id'] : null;
                /** @var MasterOccupation|null $occupationRecord */
                $occupationRecord = $occupationId !== null ? $occupationsById->get($occupationId) : null;

                $occupationOther = ($occupationRecord?->requires_custom_text && filled($member['occupation_other'] ?? null))
                    ? trim((string) $member['occupation_other'])
                    : null;

                $occupationFallback = $occupationRecord !== null
                    ? ($occupationOther ?? $occupationRecord->name)
                    : (filled($member['occupation'] ?? null) ? trim((string) $member['occupation']) : null);

                $user->familyMembers()->create([
                    'family_group' => (string) $member['family_group'],
                    'relation' => $relation,
                    'sequence' => $sequenceCounters[$relation],
                    'name' => mb_strtoupper($name, 'UTF-8'),
                    'gender_id' => filled($member['gender_id'] ?? null) ? (int) $member['gender_id'] : null,
                    'age' => filled($member['age'] ?? null) ? (int) $member['age'] : null,
                    'education_level_id' => filled($member['education_level_id'] ?? null) ? (int) $member['education_level_id'] : null,
                    'occupation_id' => $occupationId,
                    'occupation_other' => $occupationOther,
                    'occupation' => $occupationFallback,
                    'marital_status' => filled($member['marital_status'] ?? null) ? (string) $member['marital_status'] : null,
                ]);
            }

            $this->completenessService->recalculate($user);
        });
    }
}
