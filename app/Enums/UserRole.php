<?php

namespace App\Enums;

enum UserRole: string
{
    case APPLICANT = 'applicant';
    case STUDENT = 'student';
    case ADMISSION_SUPPORT = 'admission_support';
    case REGISTRY = 'registry';
    case BURSARY = 'bursary';
    case SUPER_ADMIN = 'super_admin';
    case ADMIN = 'admin';

    public function isStaff(): bool
    {
        return in_array($this, [
            self::ADMISSION_SUPPORT,
            self::REGISTRY,
            self::BURSARY,
            self::SUPER_ADMIN,
            self::ADMIN,
        ]);
    }

    public static function middleware(self ...$roles): string
    {
        return 'role:' . implode(',', array_map(fn(self $role) => $role->value, $roles));
    }

    public function dashboardRoute(): string
    {
        return match ($this) {
            self::BURSARY => route('bursary.dashboard'),
            self::ADMIN, self::SUPER_ADMIN => route('admin.dashboard'),
            default => route('staff.applications.index'),
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::SUPER_ADMIN => 'Super Admin',
            self::ADMIN => 'Administrator',
            self::BURSARY => 'Bursary / Finance',
            self::REGISTRY => 'Registry Officer',
            self::ADMISSION_SUPPORT => 'Admissions Support',
            self::APPLICANT => 'Applicant',
            self::STUDENT => 'Student',
        };
    }
}
