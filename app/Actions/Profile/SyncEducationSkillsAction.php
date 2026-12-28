<?php

declare(strict_types=1);

namespace App\Actions\Profile;

use App\Models\User;
use App\Services\ProfileCompletenessService;
use Illuminate\Support\Facades\DB;

class SyncEducationSkillsAction
{
    public function __construct(
        private readonly ProfileCompletenessService $completenessService,
    ) {}

    /**
     * @param  array<int, array<string, mixed>>  $educations
     * @param  array<int, array<string, mixed>>  $courses
     * @param  array<int, array<string, mixed>>  $languages
     */
    public function execute(User $user, array $educations, array $courses, array $languages): void
    {
        DB::transaction(function () use ($user, $educations, $courses, $languages): void {
            $user->educations()->delete();
            $sortOrder = 1;
            foreach ($educations as $row) {
                $schoolName = trim((string) ($row['school_name'] ?? ''));
                if ($schoolName === '') {
                    continue;
                }

                $user->educations()->create([
                    'level' => (string) $row['level'],
                    'school_name' => $schoolName,
                    'major' => filled($row['major'] ?? null) ? trim((string) $row['major']) : null,
                    'gpa' => filled($row['gpa'] ?? null) ? trim((string) $row['gpa']) : null,
                    'start_year' => filled($row['start_year'] ?? null) ? (int) $row['start_year'] : null,
                    'end_year' => filled($row['end_year'] ?? null) ? (int) $row['end_year'] : null,
                    'sort_order' => $sortOrder++,
                ]);
            }

            $user->courses()->delete();
            foreach ($courses as $row) {
                $courseName = trim((string) ($row['course_name'] ?? ''));
                if ($courseName === '') {
                    continue;
                }

                $user->courses()->create([
                    'course_name' => $courseName,
                    'year' => filled($row['year'] ?? null) ? (int) $row['year'] : null,
                    'duration' => filled($row['duration'] ?? null) ? trim((string) $row['duration']) : null,
                    'certificate_status' => (string) ($row['certificate_status'] ?? 'tidak'),
                    'funded_by' => filled($row['funded_by'] ?? null) ? trim((string) $row['funded_by']) : null,
                ]);
            }

            $user->languages()->delete();
            foreach ($languages as $row) {
                $languageName = trim((string) ($row['language_name'] ?? ''));
                if ($languageName === '') {
                    continue;
                }

                $user->languages()->create([
                    'type' => (string) $row['type'],
                    'language_name' => $languageName,
                    'proficiency' => (string) ($row['proficiency'] ?? 'pasif'),
                ]);
            }

            $this->completenessService->recalculate($user);
        });
    }
}
