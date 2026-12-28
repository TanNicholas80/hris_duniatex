<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

trait IsMasterLookup
{
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    public function scopeForSelection(Builder $query, ?int $includeId = null): Builder
    {
        return $query
            ->where(function (Builder $q) use ($includeId): void {
                $q->where('is_active', true);

                if ($includeId !== null) {
                    $q->orWhere('id', $includeId);
                }
            })
            ->ordered();
    }
}
