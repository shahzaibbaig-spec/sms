<?php

namespace Tests\Feature\Sis;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Student;
use App\Models\StudentDisciplineIncident;
use App\Models\StudentMedicalProfile;
use App\Models\User;
use Database\Seeders\SisRolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SisAccessAndWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_view_medical_profile_when_medical_view_permission_is_granted(): void
    {
        $this->seed(SisRolePermissionSeeder::class);

        $teacher = $this->createRoleUser(UserRole::Teacher);
        $teacher->givePermissionTo('sis.medical.view');

        $student = Student::factory()->create();

        $response = $this->actingAs($teacher)->get(route('sis.students.tabs.medical', $student));

        $response->assertOk();
    }

    public function test_principal_can_approve_discipline_incident_workflow(): void
    {
        $this->seed(SisRolePermissionSeeder::class);

        $principal = $this->createRoleUser(UserRole::Principal);
        $teacher = $this->createRoleUser(UserRole::Teacher);
        $student = Student::factory()->create();

        $incident = StudentDisciplineIncident::factory()->create([
            'student_id' => $student->id,
            'created_by' => $teacher->id,
            'approved_by' => null,
            'approved_at' => null,
            'action_taken' => null,
        ]);

        $response = $this->actingAs($principal)->post(
            route('principal.sis.discipline.approve', $incident),
            ['action_taken' => 'Parent meeting scheduled']
        );

        $response->assertOk();
        $incident->refresh();

        $this->assertSame($principal->id, $incident->approved_by);
        $this->assertNotNull($incident->approved_at);
        $this->assertSame('Parent meeting scheduled', $incident->action_taken);
    }

    public function test_medical_profile_updates_create_audit_log_entries(): void
    {
        $this->seed(SisRolePermissionSeeder::class);

        $admin = $this->createRoleUser(UserRole::Admin);
        $student = Student::factory()->create();
        $profile = StudentMedicalProfile::factory()->create([
            'student_id' => $student->id,
            'blood_group' => 'A+',
            'allergies' => 'Dust',
        ]);

        $response = $this->actingAs($admin)->patch(
            route('admin.sis.medical.update', $student),
            [
                'blood_group' => 'B+',
                'allergies' => 'Pollen',
                'conditions' => 'Asthma',
            ]
        );

        $response->assertOk();

        $this->assertDatabaseHas('audit_logs', [
            'entity_type' => StudentMedicalProfile::class,
            'entity_id' => $profile->id,
            'action' => 'updated',
            'performed_by' => $admin->id,
        ]);

        $log = AuditLog::query()
            ->where('entity_type', StudentMedicalProfile::class)
            ->where('entity_id', $profile->id)
            ->where('action', 'updated')
            ->latest()
            ->first();

        $this->assertNotNull($log);
        $this->assertSame('A+', data_get($log?->old_values, 'blood_group'));
        $this->assertSame('B+', data_get($log?->new_values, 'blood_group'));
    }

    private function createRoleUser(UserRole $role): User
    {
        $user = User::factory()->create([
            'role' => $role->value,
            'is_super_user' => false,
        ]);

        $user->assignRole($role->value);

        return $user;
    }
}
