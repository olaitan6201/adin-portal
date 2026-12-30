<?php

namespace App\Services\Payments\Contracts;

use App\Models\PaymentTransaction  as Payment;

interface PaymentGatewayInterface
{
    public function initialize(Payment $payment, string $callbackUrl): array;

    public function verify(string $reference): array;
}
