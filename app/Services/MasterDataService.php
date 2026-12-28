<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\MasterDataRegistry;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;

class MasterDataService
{
    public function paginate(string $type, ?string $search = null, int $perPage = 15): LengthAwarePaginator
    {
        $config = MasterDataRegistry::resolve($type);
        /** @var class-string<Model> $modelClass */
        $modelClass = $config['model'];

        return $modelClass::query()
            ->when(filled($search), function ($query) use ($search): void {
                $query->where('name', 'like', '%'.trim((string) $search).'%');
            })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(string $type, array $data): Model
    {
        $config = MasterDataRegistry::resolve($type);
        /** @var class-string<Model> $modelClass */
        $modelClass = $config['model'];

        $payload = [
            'name' => trim((string) $data['name']),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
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
