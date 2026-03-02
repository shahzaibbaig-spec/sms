<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class SISPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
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

        foreach ($permissions as $permissionName) {
            Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]);
        }

        $adminRole = Role::firstOrCreate([
            'name' => 'admin',
            'guard_name' => 'web',
        ]);

        $principalRole = Role::firstOrCreate([
            'name' => 'principal',
            'guard_name' => 'web',
        ]);

        $teacherRole = Role::firstOrCreate([
            'name' => 'teacher',
            'guard_name' => 'web',
        ]);

        $accountsRole = Role::firstOrCreate([
            'name' => 'accounts',
            'guard_name' => 'web',
        ]);

        $adminRole->syncPermissions($permissions);

        $principalRole->syncPermissions([
            'sis.students.view',
            'sis.students.update',
            'sis.guardians.view',
            'sis.medical.view',
            'sis.discipline.approve',
            'sis.enrollments.manage',
            'sis.notes.view',
        ]);

        $teacherRole->syncPermissions([
            'sis.students.view',
            'sis.discipline.view',
            'sis.discipline.create',
            'sis.notes.create',
            'sis.notes.view',
        ]);

        $accountsRole->syncPermissions([
            'sis.students.view',
            'sis.guardians.view',
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
