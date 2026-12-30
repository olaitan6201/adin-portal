<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            // Bursary
            ['key' => 'bursary.view_dashboard', 'label' => 'View Bursary Financial Dashboard', 'module' => 'Bursary'],
            ['key' => 'bursary.search_remittance', 'label' => 'Search & View Remittances', 'module' => 'Bursary'],
            ['key' => 'bursary.view_reports', 'label' => 'Generate Fee Summary & Drilldowns', 'module' => 'Bursary'],
            ['key' => 'bursary.export_reports', 'label' => 'Export Reports (Excel & PDF)', 'module' => 'Bursary'],

            // Admissions & Registry
            ['key' => 'admissions.review', 'label' => 'Inspect & Verify Applications', 'module' => 'Admissions'],
            ['key' => 'registry.issue_offer', 'label' => 'Issue Admission & Clear Students', 'module' => 'Registry'],

            // Super Admin / System Configuration
            ['key' => 'admin.manage_sessions', 'label' => 'Manage Academic Sessions', 'module' => 'Setup'],
            ['key' => 'admin.manage_programmes', 'label' => 'Manage Faculties, Depts & Programmes', 'module' => 'Setup'],
            ['key' => 'admin.manage_subjects', 'label' => 'Manage O\'Level & Admission Subjects', 'module' => 'Setup'],
            ['key' => 'admin.manage_courses', 'label' => 'Manage Curriculum & Courses', 'module' => 'Setup'],
            ['key' => 'admin.manage_fees', 'label' => 'Configure Fee Schedules', 'module' => 'Setup'],
            ['key' => 'admin.assign_advisers', 'label' => 'Assign Programme Course Advisers', 'module' => 'Setup'],
            ['key' => 'admin.manage_users', 'label' => 'View Directory & Reset Passwords', 'module' => 'Governance'],
            ['key' => 'admin.manage_permissions', 'label' => 'Configure Staff & Role Permissions', 'module' => 'Governance'],
        ];

        foreach ($permissions as $perm) {
            DB::table('permissions')->updateOrInsert(
                ['key' => $perm['key']],
                ['label' => $perm['label'], 'module' => $perm['module'], 'updated_at' => now(), 'created_at' => now()]
            );
        }

        $allPermIds = DB::table('permissions')->pluck('id', 'key');

        // Default Bursary Officer Permissions
        $bursaryKeys = [
            'bursary.view_dashboard',
            'bursary.search_remittance',
            'bursary.view_reports',
            'bursary.export_reports',
        ];
        foreach ($bursaryKeys as $key) {
            DB::table('role_permissions')->updateOrInsert([
                'role' => UserRole::BURSARY->value,
                'permission_id' => $allPermIds[$key],
            ]);
        }

        // Sync all permissions to Super Admin for DB consistency
        foreach ($allPermIds as $permId) {
            DB::table('role_permissions')->updateOrInsert([
                'role' => UserRole::SUPER_ADMIN->value,
                'permission_id' => $permId,
            ]);
        }

        // Seed default Bursary staff account
        User::updateOrCreate(
            ['username' => 'bursar'],
            [
                'name' => 'University Bursar',
                'email' => 'bursar@adin.edu.ng',
                'phone' => '08000000003',
                'password' => Hash::make('password'),
                'role' => UserRole::BURSARY,
            ]
        );
    }
}
