<?php

declare(strict_types=1);

namespace App\Queries;

use App\Enums\UserRole;
use App\Models\User;
use App\Support\ColumnFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class UserFilterQuery
{
    /**
     * @var array<string, 'string'|'number'|'date'>
     */
    public const FILTERABLE_COLUMNS = [
        'user' => 'string',
        'ktp' => 'string',
        'role' => 'string',
        'completion' => 'number',
        'status' => 'string',
        'created_at' => 'date',
    ];

    /**
     * @var array<int, string>
     */
    public const SORTABLE_COLUMNS = [
        'user',
        'ktp',
        'role',
        'completion',
        'status',
        'created_at',
    ];

    /**
     * @return Builder<User>
     */
    public function apply(Request $request): Builder
    {
        $search = trim($request->string('q')->toString());
        $legacyRole = $request->string('role')->toString();
        $legacyStatus = $request->string('status')->toString();
        $legacyCompleteness = $request->string('completeness')->toString();
        $filters = ColumnFilter::extract($request, self::FILTERABLE_COLUMNS);
        $sorts = ColumnFilter::extractSorts($request, self::SORTABLE_COLUMNS);

        $query = User::query()
            ->leftJoin('employee_profiles', 'employee_profiles.user_id', '=', 'users.id')
            ->select('users.*')
            ->with('profile')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $likeOp = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
                $query->where(function (Builder $sub) use ($search, $likeOp): void {
                    $sub->where('users.name', $likeOp, "%{$search}%")
                        ->orWhere('users.email', $likeOp, "%{$search}%")
                        ->orWhere('employee_profiles.ktp_number', $likeOp, "%{$search}%")
                        ->orWhere('employee_profiles.full_name', $likeOp, "%{$search}%");
                });
            })
            ->when(! isset($filters['role']) && UserRole::tryFrom($legacyRole) !== null, function (Builder $query) use ($legacyRole): void {
                $query->where('users.role', $legacyRole);
            })
            ->when(! isset($filters['status']) && $legacyStatus === 'active', fn (Builder $query): Builder => $query->where('users.is_active', true))
            ->when(! isset($filters['status']) && $legacyStatus === 'inactive', fn (Builder $query): Builder => $query->where('users.is_active', false))
            ->when(! isset($filters['completion']) && $legacyCompleteness === 'complete', function (Builder $query): void {
                $query->where('employee_profiles.is_profile_complete', true);
            })
            ->when(! isset($filters['completion']) && $legacyCompleteness === 'incomplete', function (Builder $query): void {
                $query->where(function (Builder $sub): void {
                    $sub->whereNull('employee_profiles.is_profile_complete')
                        ->orWhere('employee_profiles.is_profile_complete', false);
                });
            });

        foreach ($filters as $column => $entry) {
            $op = $entry['op'];
            $val = $entry['val'];

            match ($column) {
                'user' => $this->applyUserFilter($query, $op, $val),
                'ktp' => ColumnFilter::applyString($query, 'employee_profiles.ktp_number', $op, $val, nullable: true),
                'role' => $this->applyRoleFilter($query, $op, $val),
                'completion' => ColumnFilter::applyNumber(
                    $query,
                    'COALESCE(employee_profiles.profile_completion_percentage, 0)',
                    $op,
                    $val
                ),
                'status' => $this->applyBooleanLabelFilter($query, 'users.is_active', ['Aktif' => true, 'Nonaktif' => false], $op, $val),
                'created_at' => ColumnFilter::applyDate($query, 'users.created_at', $op, $val),
                default => null,
            };
        }

        if ($sorts === []) {
            return $query->latest('users.id');
        }

        foreach ($sorts as $sortCol => $direction) {
            match ($sortCol) {
                'user' => $query->orderBy('users.name', $direction),
                'ktp' => $query->orderBy('employee_profiles.ktp_number', $direction),
                'role' => $query->orderBy('users.role', $direction),
                'completion' => $query->orderByRaw('COALESCE(employee_profiles.profile_completion_percentage, 0) '.$direction),
                'status' => $query->orderBy('users.is_active', $direction),
                'created_at' => $query->orderBy('users.created_at', $direction),
                default => null,
            };
        }

        return $query;
    }

    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     */
    private function applyUserFilter(Builder $query, string $op, string $val): void
    {
        if ($op === 'not_equals') {
            $lower = mb_strtolower($val);
            $query->whereRaw('LOWER(users.name) != ?', [$lower])
                ->whereRaw('LOWER(users.email) != ?', [$lower]);

            return;
        }

        $query->where(function (Builder $sub) use ($op, $val): void {
            ColumnFilter::applyString($sub, 'users.name', $op, $val);
            $sub->orWhere(function (Builder $orSub) use ($op, $val): void {
                ColumnFilter::applyString($orSub, 'users.email', $op, $val);
            });
        });
    }

    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     */
    private function applyRoleFilter(Builder $query, string $op, string $val): void
    {
        $matching = [];
        foreach (UserRole::cases() as $case) {
            if ($op === 'not_equals') {
                if (ColumnFilter::matchesString($case->label(), 'equals', $val)
                    || ColumnFilter::matchesString($case->value, 'equals', $val)) {
                    continue;
                }
                $matching[] = $case->value;

                continue;
            }

            if (ColumnFilter::matchesString($case->label(), $op, $val)
                || ColumnFilter::matchesString($case->value, $op, $val)) {
                $matching[] = $case->value;
            }
        }

        if ($matching === []) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->whereIn('users.role', $matching);
    }

    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @param  array<string, bool>  $labelMap
     */
    private function applyBooleanLabelFilter(Builder $query, string $columnSql, array $labelMap, string $op, string $val): void
    {
        $matches = [];
        foreach ($labelMap as $label => $boolVal) {
            if (ColumnFilter::matchesString($label, $op, $val)) {
                $matches[] = $boolVal;
            }
        }

        $matches = array_values(array_unique($matches));
        if ($matches === []) {
            $query->whereRaw('1 = 0');

            return;
        }

        if (count($matches) === 1) {
            $query->where($columnSql, $matches[0]);
        }
    }

    /**
     * @return array{total: int, complete: int, incomplete: int, inactive: int}
     */
    public function kpis(): array
    {
        $total = User::count();
        $complete = User::whereHas('profile', fn (Builder $p): Builder => $p->where('is_profile_complete', true))->count();
        $inactive = User::where('is_active', false)->count();

        return [
            'total' => $total,
            'complete' => $complete,
            'incomplete' => max(0, $total - $complete),
            'inactive' => $inactive,
        ];
    }
}
