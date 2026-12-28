<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\IsMasterLookup;
use Illuminate\Database\Eloquent\Model;

class MasterNationality extends Model
{
    use IsMasterLookup;

    protected $fillable = ['name', 'requires_country', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return [
            'requires_country' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
