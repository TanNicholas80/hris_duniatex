<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\IsMasterLookup;
use Illuminate\Database\Eloquent\Model;

class MasterOccupation extends Model
{
    use IsMasterLookup;

    protected $fillable = ['name', 'requires_custom_text', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return [
            'requires_custom_text' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
