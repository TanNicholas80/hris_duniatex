<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LanguageProficiency;
use App\Enums\LanguageType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeLanguage extends Model
{
    protected $fillable = [
        'user_id',
        'type',
        'language_name',
        'proficiency',
    ];

    protected function casts(): array
    {
        return [
            'type' => LanguageType::class,
            'proficiency' => LanguageProficiency::class,
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
