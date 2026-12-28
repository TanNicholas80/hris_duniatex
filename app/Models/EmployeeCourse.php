<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CertificateStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeCourse extends Model
{
    protected $fillable = [
        'user_id',
        'course_name',
        'year',
        'duration',
        'certificate_status',
        'funded_by',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'certificate_status' => CertificateStatus::class,
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
