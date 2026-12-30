<?php

namespace App\Repositories;

use App\Enums\PaymentPlan;
use App\Enums\PaymentType;
use App\Models\FeeSchedule;

class FeeRepository
{
    public function findActiveFee(
        int $sessionId,
        PaymentType $type,
        ?int $programmeId = null,
        PaymentPlan $plan = PaymentPlan::FULL_100
    ): ?FeeSchedule {
        return FeeSchedule::where('academic_session_id', $sessionId)
            ->where('payment_type', $type)
            ->where('payment_plan', $plan)
            ->where('is_active', true)
            ->where(function ($q) use ($programmeId) {
                $q->where('programme_id', $programmeId)
                    ->orWhereNull('programme_id');
            })
            ->orderByRaw('programme_id IS NULL ASC')
            ->first();
    }
}
