<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\ColumnFilter;
use App\Support\MasterDataRegistry;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;

class MasterDataService
{
    /**
     * @var array<string, 'string'|'number'|'date'>
     */
    public const FILTERABLE_COLUMNS = [
        'sort_order' => 'number',
        'name' => 'string',
        'flag' => 'string',
        'status' => 'string',
    ];

    /**
     * @var array<int, string>
     */
    public const SORTABLE_COLUMNS = [
        'sort_order',
        'name',
        'flag',
        'status',
    ];

    /**
     * @param  array<string, array{op: string, val: string}>  $filters
     * @param  array<string, 'asc'|'desc'>  $sorts
     */
    public function paginate(
        string $type,
        ?string $search = null,
        array $filters = [],
        array $sorts = [],
        int $perPage = 15
    ): LengthAwarePaginator {
        $config = MasterDataRegistry::resolve($type);
        /** @var class-string<Model> $modelClass */
        $modelClass = $config['model'];
        $flagColumn = $config['flag_column'];

        $query = $modelClass::query()
            ->when(filled($search), function (Builder $query) use ($search): void {
                $query->where('name', 'like', '%'.trim((string) $search).'%');
            });

        foreach ($filters as $column => $entry) {
            $op = $entry['op'];
            $val = $entry['val'];

            match ($column) {
                'sort_order' => ColumnFilter::applyNumber($query, 'sort_order', $op, $val),
                'name' => ColumnFilter::applyString($query, 'name', $op, $val),
                'flag' => $flagColumn !== null
                    ? $this->applyBooleanLabel($query, $flagColumn, ['Aktif' => true, 'Tidak' => false], $op, $val)
                    : null,
                'status' => $this->applyBooleanLabel($query, 'is_active', ['Aktif' => true, 'Nonaktif' => false], $op, $val),
                default => null,
            };
        }

        if ($sorts === []) {
            $query->orderBy('sort_order')->orderBy('name');
        } else {
            foreach ($sorts as $sortCol => $direction) {
                match ($sortCol) {
                    'sort_order' => $query->orderBy('sort_order', $direction),
                    'name' => $query->orderBy('name', $direction),
                    'flag' => $flagColumn !== null ? $query->orderBy($flagColumn, $direction) : null,
                    'status' => $query->orderBy('is_active', $direction),
                    default => null,
                };
            }
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  array<string, bool>  $labelMap
     */
    private function applyBooleanLabel(Builder $query, string $column, array $labelMap, string $op, string $val): void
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
            $query->where($column, $matches[0]);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(string $type, array $data): Model
    {
        $config = MasterDataRegistry::resolve($type);
        /** @var class-string<Model> $modelClass */
        $modelClass = $config['model'];

        $sortOrder = array_key_exists('sort_order', $data) && $data['sort_order'] !== null && $data['sort_order'] !== ''
            ? (int) $data['sort_order']
            : ((int) ($modelClass::max('sort_order') ?? 0) + 1);

        $payload = [
            'name' => trim((string) $data['name']),
            'sort_order' => $sortOrder,
            'is_active' => true,
        ];

        if ($config['flag_column'] !== null) {
            $payload[$config['flag_column']] = (bool) ($data[$config['flag_column']] ?? false);
        }

        return $modelClass::create($payload);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(string $type, int $id, array $data): Model
    {
        $config = MasterDataRegistry::resolve($type);
        /** @var class-string<Model> $modelClass */
        $modelClass = $config['model'];

        $record = $modelClass::findOrFail($id);

        $payload = [
            'name' => trim((string) $data['name']),
            'sort_order' => (int) ($data['sort_order'] ?? $record->getAttribute('sort_order') ?? 0),
        ];

        if ($config['flag_column'] !== null) {
            $payload[$config['flag_column']] = (bool) ($data[$config['flag_column']] ?? false);
        }

        $record->update($payload);

        return $record;
    }

    public function toggleStatus(string $type, int $id): Model
    {
        $config = MasterDataRegistry::resolve($type);
        /** @var class-string<Model> $modelClass */
        $modelClass = $config['model'];

        $record = $modelClass::findOrFail($id);
        $record->update([
            'is_active' => ! (bool) $record->getAttribute('is_active'),
        ]);

        return $record;
    }

    public function isReferenced(string $type, int $id): bool
    {
        $config = MasterDataRegistry::resolve($type);

        foreach ($config['references'] as $ref) {
            /** @var class-string<Model> $refModel */
            $refModel = $ref['model'];
            if ($refModel::where($ref['column'], $id)->exists()) {
                return true;
            }
        }

        return false;
    }

    public function delete(string $type, int $id): bool
    {
        $config = MasterDataRegistry::resolve($type);
        /** @var class-string<Model> $modelClass */
        $modelClass = $config['model'];

        $record = $modelClass::findOrFail($id);

        if ($this->isReferenced($type, $id)) {
            return false;
        }

        try {
            $record->delete();
        } catch (QueryException $e) {
            if ($e->getCode() === '23000') {
                return false;
            }

            throw $e;
        }

        return true;
    }
}
