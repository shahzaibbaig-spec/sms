<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class SisRolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $sisPermissions = [
            'sis.students.view',
            'sis.students.create',
            'sis.students.update',
            'sis.students.delete',
            'sis.guardians.view',
            'sis.guardians.update',
            'sis.medical.view',
            'sis.medical.update',
            'sis.discipline.view',
            'sis.discipline.create',
            'sis.discipline.approve',
            'sis.documents.upload',
            'sis.documents.verify',
            'sis.enrollments.manage',
            'sis.notes.create',
            'sis.notes.view',
        ];

        foreach ($sisPermissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $adminRole = Role::findOrCreate(UserRole::Admin->value, 'web');
        $principalRole = Role::findOrCreate(UserRole::Principal->value, 'web');
        $teacherRole = Role::findOrCreate(UserRole::Teacher->value, 'web');
        $accountsRole = Role::findOrCreate(UserRole::Accounts->value, 'web');

        $this->syncSisPermissions($adminRole, $sisPermissions);

        $this->syncSisPermissions($principalRole, [
            'sis.students.view',
            'sis.students.update',
            'sis.guardians.view',
            'sis.guardians.update',
            'sis.medical.view',
            'sis.discipline.view',
            'sis.discipline.approve',
            'sis.documents.upload',
            'sis.enrollments.manage',
            'sis.notes.view',
            'sis.notes.create',
        ]);

        $this->syncSisPermissions($teacherRole, [
            'sis.students.view',
            'sis.guardians.view',
            'sis.discipline.view',
            'sis.discipline.create',
            'sis.documents.upload',
            'sis.notes.view',
            'sis.notes.create',
        ]);

        $this->syncSisPermissions($accountsRole, [
            'sis.students.view',
            'sis.guardians.view',
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function syncSisPermissions(Role $role, array $sisPermissions): void
    {
        $currentPermissions = $role->permissions()->pluck('name')->all();
        $nonSisPermissions = array_values(array_filter(
            $currentPermissions,
            static fn (string $permission): bool => ! str_starts_with($permission, 'sis.')
        ));

        $role->syncPermissions(array_values(array_unique([
            ...$nonSisPermissions,
            ...$sisPermissions,
        ])));
    }
}
