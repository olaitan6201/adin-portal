<?php

namespace Database\Seeders;

use App\Enums\PaymentPlan;
use App\Enums\PaymentType;
use App\Enums\UserRole;
use App\Models\AcademicSession;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\FeeSchedule;
use App\Models\Programme;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $session = AcademicSession::firstOrCreate(
            ['name' => '2026/2027'],
            [
                'short_year'      => '2026',
                'is_current'      => true,
                'admissions_open' => true,
            ]
        );

        $computingFaculty = Faculty::firstOrCreate(
            ['code' => 'FOC'],
            ['name' => 'Faculty of Computing & Digital Sciences', 'is_active' => true]
        );

        $csDept = Department::firstOrCreate(
            ['code' => 'CSC'],
            [
                'faculty_id' => $computingFaculty->id,
                'name'       => 'Department of Computer Science',
                'is_active'  => true,
            ]
        );

        $bscCs = Programme::firstOrCreate(
            ['code' => 'CSC'],
            [
                'department_id'         => $csDept->id,
                'name'                  => 'B.Sc. Computer Science',
                'award_type'            => 'B.Sc.',
                'duration_years'        => 4,
                'entry_requirements'    => 'Five (5) O-Level credit passes including English Language, Mathematics, Physics, and two other science subjects.',
                'is_open_for_admission' => true,
            ]
        );

        $mgtFaculty = Faculty::firstOrCreate(
            ['code' => 'FMS'],
            ['name' => 'Faculty of Management & Social Sciences', 'is_active' => true]
        );

        $busDept = Department::firstOrCreate(
            ['code' => 'BUS'],
            [
                'faculty_id' => $mgtFaculty->id,
                'name'       => 'Department of Business Administration',
                'is_active'  => true,
            ]
        );

        $bscBus = Programme::firstOrCreate(
            ['code' => 'BUS'],
            [
                'department_id'         => $busDept->id,
                'name'                  => 'B.Sc. Business Administration',
                'award_type'            => 'B.Sc.',
                'duration_years'        => 4,
                'entry_requirements'    => 'Five (5) O-Level credit passes including English Language, Mathematics, Economics, and two other relevant subjects.',
                'is_open_for_admission' => true,
            ]
        );

        FeeSchedule::firstOrCreate(
            [
                'academic_session_id' => $session->id,
                'programme_id'        => null, // Global across all programmes
                'payment_type'        => PaymentType::APPLICATION_FEE,
                'payment_plan'        => PaymentPlan::FULL_100,
            ],
            [
                'amount'    => 10000.00,
                'is_active' => true,
            ]
        );

        FeeSchedule::firstOrCreate(
            [
                'academic_session_id' => $session->id,
                'programme_id'        => null,
                'payment_type'        => PaymentType::ACCEPTANCE_FEE,
                'payment_plan'        => PaymentPlan::FULL_100,
            ],
            [
                'amount'    => 25000.00,
                'is_active' => true,
            ]
        );

     $tuitionPlans = [
            ['plan' => PaymentPlan::FULL_100,       'amount' => 150000.00],
            ['plan' => PaymentPlan::INSTALLMENT_50, 'amount' => 75000.00],
            ['plan' => PaymentPlan::SEMESTERLY,     'amount' => 80000.00],
        ];

        foreach ($tuitionPlans as $item) {
            FeeSchedule::firstOrCreate(
                [
                    'academic_session_id' => $session->id,
                    'programme_id'        => $bscCs->id,
                    'payment_type'        => PaymentType::SCHOOL_FEES,
                    'payment_plan'        => $item['plan'],
                ],
                [
                    'amount'    => $item['amount'],
                    'is_active' => true,
                ]
            );
        }

        User::firstOrCreate(
            ['email' => 'admin@adin.edu.ng'],
            [
                'name'      => 'System Super Admin',
                'phone'     => '08000000001',
                'role'      => UserRole::SUPER_ADMIN,
                'is_active' => true,
                'password'  => Hash::make('password'),
            ]
        );

        User::firstOrCreate(
            ['email' => 'registry@adin.edu.ng'],
            [
                'name'      => 'Registry Officer',
                'phone'     => '08000000002',
                'role'      => UserRole::REGISTRY,
                'is_active' => true,
                'password'  => Hash::make('password'),
            ]
        );
    }
}
