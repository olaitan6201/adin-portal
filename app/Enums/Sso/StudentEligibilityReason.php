<?php

namespace App\Enums\Sso;

enum StudentEligibilityReason: string
{
    case NotStudent = 'not_student';
    case AccountInactive = 'account_inactive';
    case ProfileMissing = 'profile_missing';
    case ProfileAmbiguous = 'profile_ambiguous';
    case ProfileInconsistent = 'profile_inconsistent';
    case MatriculationMissing = 'matriculation_missing';
    case ClearanceIncomplete = 'clearance_incomplete';
    case ClearanceConflicting = 'clearance_conflicting';
}
