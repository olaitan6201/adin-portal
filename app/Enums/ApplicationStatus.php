<?php

namespace App\Enums;

enum ApplicationStatus: string
{
    case DRAFT = 'draft';               // Step 2: Filling form / unpaid
    case SUBMITTED = 'submitted';       // Step 2: Form + Docs + App Fee paid
    case REJECTED = 'rejected';         // Step 3: Blurry doc / failed check (needs re-upload)
    case VERIFIED = 'verified';         // Step 3: Passed Support/Registry check
    case OFFERED = 'offered';           // Step 4: Provisional Admission Letter + Matric No. issued
    case ACCEPTED = 'accepted';         // Step 5: Acceptance Fee paid
    case CLEARED = 'cleared';           // Step 6: Clearance docs + Video KYC approved by Registry
    case ENROLLED = 'enrolled';         // Step 7: School Fees paid -> Active Student

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Draft (Incomplete)',
            self::SUBMITTED => 'Submitted for Verification',
            self::REJECTED => 'Action Required (Rejected)',
            self::VERIFIED => 'Verified',
            self::OFFERED => 'Admission Offered',
            self::ACCEPTED => 'Offer Accepted (Pending Clearance)',
            self::CLEARED => 'Cleared (Pending School Fees)',
            self::ENROLLED => 'Enrolled Student',
        };
    }
}
