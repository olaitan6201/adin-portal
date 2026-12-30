<?php

namespace App\Enums;
enum PaymentType: string
{
    case APPLICATION_FEE = 'application_fee';
    case ACCEPTANCE_FEE = 'acceptance_fee';
    case SCHOOL_FEES = 'school_fees';

    public function label(): string
    {
        return match ($this) {
            self::APPLICATION_FEE => 'Application Form Fee',
            self::ACCEPTANCE_FEE  => 'Acceptance Fee',
            self::SCHOOL_FEES     => 'School Fees (Tuition)',
        };
    }
}
