<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'application_id',
    'guarantor_signed',
    'guarantor_name',
    'guarantor_phone',
    'attestation_signed',
    'video_kyc_completed',
    'kyc_verified_by',
    'kyc_verified_at',
    'kyc_notes',
    'cleared_by',
    'cleared_at',
])]
class ClearanceRecord extends Model
{
    use Auditable;

    protected string $auditModule = 'admissions';

    protected function casts(): array
    {
        return [
            'guarantor_signed' => 'boolean',
            'attestation_signed' => 'boolean',
            'video_kyc_completed' => 'boolean',
            'kyc_verified_at' => 'datetime',
            'cleared_at' => 'datetime',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }
}
