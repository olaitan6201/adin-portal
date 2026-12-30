<?php

namespace App\Models;

use App\Enums\PaymentGateway;
use App\Enums\PaymentPlan;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'reference',
    'gateway_reference',
    'receipt_number',
    'user_id',
    'application_id',
    'fee_schedule_id',
    'gateway',
    'channel',
    'payment_type',
    'payment_plan',
    'amount',
    'status',
    'gateway_payload',
    'paid_at',
])]
class PaymentTransaction extends Model
{
    use Auditable;

    protected string $auditModule = 'paymentTransactions';

    protected function casts(): array
    {
        return [
            'gateway' => PaymentGateway::class,
            'payment_type' => PaymentType::class,
            'payment_plan' => PaymentPlan::class,
            'status' => PaymentStatus::class,
            'amount' => 'decimal:2',
            'gateway_payload' => 'array',
            'paid_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function feeSchedule(): BelongsTo
    {
        return $this->belongsTo(FeeSchedule::class);
    }
}
