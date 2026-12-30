<?php

namespace App\Enums;

enum PaymentPlan: string
{
    case FULL_100 = 'full_100';
    case INSTALLMENT_50 = 'installment_50';
    case SEMESTERLY = 'semesterly';

    public function label(): string
    {
        return match ($this) {
            self::FULL_100       => '100% Full Session Payment',
            self::INSTALLMENT_50 => '50% First Installment',
            self::SEMESTERLY     => 'Semesterly Payment Plan',
        };
    }
}

