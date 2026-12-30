<?php

namespace App\Repositories;

use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Models\PaymentTransaction as Payment;
use Illuminate\Database\Eloquent\Collection;

class PaymentRepository
{
    public function create(array $data): Payment
    {
        return Payment::create($data);
    }

    public function update(Payment $payment, array $data): bool
    {
        return $payment->update($data);
    }

    public function findByReference(string $reference): ?Payment
    {
        return Payment::with(['application.session', 'application.approvedProgramme', 'user'])
            ->where('reference', $reference)
            ->first();
    }

    public function findByGatewayReference(string $gatewayReference): ?Payment
    {
        return Payment::with(['application.session', 'application.approvedProgramme', 'user'])
            ->where('gateway_reference', $gatewayReference)
            ->first();
    }

    public function getApplicationPayments(int $applicationId): Collection
    {
        return Payment::where('application_id', $applicationId)
            ->latest()
            ->get();
    }

    public function hasSuccessfulPayment(int $applicationId, PaymentType $type): bool
    {
        return Payment::where('application_id', $applicationId)
            ->where('payment_type', $type)
            ->where('status', PaymentStatus::SUCCESS)
            ->exists();
    }
}
