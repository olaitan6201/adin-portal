<?php

namespace App\Enums;

enum DocumentType: string
{
    // Stage 2 Application Documents
    case PASSPORT = 'passport';
    case NIN = 'nin';
    case OLEVEL = 'olevel';
    case DEGREE = 'degree';

    // Stage 6 Clearance Documents
    case ACCEPTANCE_RECEIPT = 'acceptance_receipt';
    case GUARANTOR_FORM = 'guarantor_form';
    case ATTESTATION = 'attestation';

    public function isClearanceDoc(): bool
    {
        return in_array($this, [
            self::ACCEPTANCE_RECEIPT,
            self::GUARANTOR_FORM,
            self::ATTESTATION,
        ]);
    }
}
