<?php

declare(strict_types=1);

namespace App\Actions\Profile;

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

            $sequenceCounters = [];

            foreach ($members as $member) {
                $name = trim((string) ($member['name'] ?? ''));

                if ($name === '') {
                    continue;
                }

                $relation = (string) $member['relation'];
                $sequenceCounters[$relation] = ($sequenceCounters[$relation] ?? 0) + 1;

                $user->familyMembers()->create([
                    'family_group' => (string) $member['family_group'],
                    'relation' => $relation,
                    'sequence' => $sequenceCounters[$relation],
                    'name' => mb_strtoupper($name, 'UTF-8'),
                    'gender_id' => filled($member['gender_id'] ?? null) ? (int) $member['gender_id'] : null,
                    'age' => filled($member['age'] ?? null) ? (int) $member['age'] : null,
                    'education_level_id' => filled($member['education_level_id'] ?? null) ? (int) $member['education_level_id'] : null,
                    'occupation' => filled($member['occupation'] ?? null) ? trim((string) $member['occupation']) : null,
                    'marital_status' => filled($member['marital_status'] ?? null) ? (string) $member['marital_status'] : null,
                ]);
            }

            $this->completenessService->recalculate($user);
        });
    }
}
