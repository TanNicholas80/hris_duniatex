<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\FamilyGroup;
use App\Enums\FamilyMaritalStatus;
use App\Enums\FamilyRelation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeFamilyMember extends Model
{
    protected $fillable = [
        'user_id',
        'family_group',
        'relation',
        'sequence',
        'name',
        'gender_id',
        'age',
        'education_level_id',
        'occupation',
        'marital_status',
    ];

    protected function casts(): array
    {
        return [
            'family_group' => FamilyGroup::class,
            'relation' => FamilyRelation::class,
            'sequence' => 'integer',
            'age' => 'integer',
            'marital_status' => FamilyMaritalStatus::class,
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<MasterGender, $this> */
    public function gender(): BelongsTo
    {
        return $this->belongsTo(MasterGender::class, 'gender_id');
    }

    /** @return BelongsTo<MasterEducationLevel, $this> */
    public function educationLevel(): BelongsTo
    {
        return $this->belongsTo(MasterEducationLevel::class, 'education_level_id');
    }
}
