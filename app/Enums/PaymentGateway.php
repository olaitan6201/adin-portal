<?php

namespace App\Enums;

enum PaymentGateway: string
{
    case PAYSTACK = 'paystack';
    case REMITA = 'remita';

    public function label(): string
    {
        return match ($this) {
            self::PAYSTACK => 'Paystack',
            self::REMITA => 'Remita',
        };
    }
}
