<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

final class ColumnFilter
{
    /**
     * @var array<int, int>
     */
    public const array PER_PAGE_OPTIONS = [10, 15, 25, 50, 100];

    public static function extractPerPage(Request $request, int $default = 15): int
    {
        $perPage = $request->integer('per_page', $default);

        return in_array($perPage, self::PER_PAGE_OPTIONS, true) ? $perPage : $default;
    }

    /**
     * @return array<string, string>
     */
    public static function operatorsFor(string $type): array
    {
        return match ($type) {
            'number', 'date' => [
                'equals' => 'Equal',
                'gt' => 'Greater Than',
                'gte' => 'Greater Than Or Equal',
                'lt' => 'Less Than',
                'lte' => 'Less Than Or Equal',
                'not_equals' => 'Not Equal',
            ],
            default => [
                'starts_with' => 'Start With',
                'ends_with' => 'End With',
                'contains' => 'Contains',
                'equals' => 'Equal',
                'not_equals' => 'Not Equal',
            ],
        };
    }

    /**
     * @param  array<string, 'string'|'number'|'date'>  $allowedColumns
     * @return array<string, array{op: string, val: string}>
     */
    public static function extract(Request $request, array $allowedColumns): array
    {
        $raw = $request->input('filters', []);
        if (! is_array($raw)) {
            return [];
        }

        $result = [];
        foreach ($allowedColumns as $key => $type) {
            $entry = $raw[$key] ?? null;
            if (! is_array($entry)) {
                continue;
            }

            $val = trim((string) ($entry['val'] ?? ''));
            if ($val === '') {
                continue;
            }

            $operators = self::operatorsFor($type);
            $op = (string) ($entry['op'] ?? '');
            if (! array_key_exists($op, $operators)) {
                $op = array_key_first($operators) ?? 'equals';
            }

            $result[$key] = [
                'op' => $op,
                'val' => $val,
            ];
        }

        return $result;
    }

    /**
     * @param  array<int, string>  $allowedSorts
     * @return array<string, 'asc'|'desc'>
     */
    public static function extractSorts(Request $request, array $allowedSorts): array
    {
        $rawSorts = $request->input('sorts', []);
        $result = [];

        if (is_array($rawSorts)) {
            foreach ($rawSorts as $column => $direction) {
                $colKey = trim((string) $column);
                if ($colKey === '' || ! in_array($colKey, $allowedSorts, true)) {
                    continue;
                }

                $dir = strtolower(trim((string) $direction));
                if (! in_array($dir, ['asc', 'desc'], true)) {
                    continue;
                }

                $result[$colKey] = $dir;
            }
        }

        if ($result !== []) {
            return $result;
        }

        $legacySort = trim($request->string('sort')->toString());
        if ($legacySort !== '' && in_array($legacySort, $allowedSorts, true)) {
            $dir = strtolower(trim($request->string('direction')->toString())) === 'desc' ? 'desc' : 'asc';
            $result[$legacySort] = $dir;
        }

        return $result;
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     */
    public static function applyString(
        Builder $query,
        string $columnSql,
        string $op,
        string $value,
        bool $nullable = false
    ): void {
        if ($op === 'not_equals') {
            $query->where(function (Builder $sub) use ($columnSql, $value, $nullable): void {
                if ($nullable) {
                    $sub->whereNull($columnSql)->orWhereRaw("LOWER({$columnSql}) != ?", [mb_strtolower($value)]);
                } else {
                    $sub->whereRaw("LOWER({$columnSql}) != ?", [mb_strtolower($value)]);
                }
            });

            return;
        }

        if ($op === 'equals') {
            $query->whereRaw("LOWER({$columnSql}) = ?", [mb_strtolower($value)]);

            return;
        }

        $pattern = match ($op) {
            'starts_with' => $value.'%',
            'ends_with' => '%'.$value,
            default => '%'.$value.'%',
        };

        $likeOp = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
        $query->where($columnSql, $likeOp, $pattern);
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     */
    public static function applyNumber(Builder $query, string $expressionSql, string $op, string $value): void
    {
        if (! is_numeric($value)) {
            $query->whereRaw('1 = 0');

            return;
        }

        $sqlOp = self::comparisonOperator($op);
        $num = (float) $value;
        $binding = ((float) (int) $num === $num) ? (int) $num : $num;
        if ($query->getConnection()->getDriverName() === 'sqlite') {
            $query->whereRaw("{$expressionSql} {$sqlOp} (? + 0)", [$binding]);
        } else {
            $query->whereRaw("{$expressionSql} {$sqlOp} ?", [$binding]);
        }
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     */
    public static function applyDate(Builder $query, string $columnSql, string $op, string $value): void
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            $query->whereRaw('1 = 0');

            return;
        }

        $sqlOp = self::comparisonOperator($op);
        $query->whereDate($columnSql, $sqlOp, $value);
    }

    public static function matchesString(string $candidate, string $op, string $value): bool
    {
        $haystack = mb_strtolower($candidate);
        $needle = mb_strtolower($value);

        return match ($op) {
            'starts_with' => str_starts_with($haystack, $needle),
            'ends_with' => str_ends_with($haystack, $needle),
            'contains' => str_contains($haystack, $needle),
            'equals' => $haystack === $needle,
            'not_equals' => $haystack !== $needle,
            default => true,
        };
    }

    private static function comparisonOperator(string $op): string
    {
        return match ($op) {
            'gt' => '>',
            'gte' => '>=',
            'lt' => '<',
            'lte' => '<=',
            'not_equals' => '!=',
            default => '=',
        };
    }
}
