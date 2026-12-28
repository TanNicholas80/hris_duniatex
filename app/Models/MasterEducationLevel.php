<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\IsMasterLookup;
use Illuminate\Database\Eloquent\Model;

class MasterEducationLevel extends Model
{
    use IsMasterLookup;

    protected $fillable = ['name', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
