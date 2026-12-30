<?php

namespace App\Models;

use App\Enums\PaymentPlan;
use App\Enums\PaymentType;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'academic_session_id',
    'programme_id',
    'payment_type',
    'payment_plan',
    'amount',
    'remita_service_type_id',
    'is_active',
])]
class FeeSchedule extends Model
{
    use Auditable;

    protected string $auditModule = 'feeSchedules';

    protected function casts(): array
    {
        return [
            'payment_type' => PaymentType::class,
            'payment_plan' => PaymentPlan::class,
            'amount' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class, 'academic_session_id');
    }

    public function programme(): BelongsTo
    {
        return $this->belongsTo(Programme::class);
    }
}
