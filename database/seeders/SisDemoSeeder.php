<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\AcademicClass;
use App\Models\AcademicYear;
use App\Models\ClassTeacher;
use App\Models\Guardian;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentAchievement;
use App\Models\StudentActivity;
use App\Models\StudentAddress;
use App\Models\StudentContact;
use App\Models\StudentDisciplineIncident;
use App\Models\StudentDocument;
use App\Models\StudentEnrollment;
use App\Models\StudentMedicalProfile;
use App\Models\StudentNote;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class SisDemoSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $this->call(SisRolePermissionSeeder::class);

            $principalUser = $this->firstOrCreateRoleUser(
                role: UserRole::Principal->value,
                email: 'principal.sis@sms.test',
                name: 'SIS Principal'
            );

            $teacherUsers = collect([
                $this->firstOrCreateRoleUser(UserRole::Teacher->value, 'teacher.one@sms.test', 'Teacher One'),
                $this->firstOrCreateRoleUser(UserRole::Teacher->value, 'teacher.two@sms.test', 'Teacher Two'),
                $this->firstOrCreateRoleUser(UserRole::Teacher->value, 'teacher.three@sms.test', 'Teacher Three'),
            ]);

            $currentYear = AcademicYear::query()->firstOrCreate(
                ['name' => now()->format('Y').'-'.now()->addYear()->format('Y')],
                [
                    'start_date' => now()->startOfYear()->toDateString(),
                    'end_date' => now()->endOfYear()->toDateString(),
                    'is_current' => true,
                    'status' => 'active',
                ]
            );

            $teacherProfiles = $teacherUsers->map(function (User $teacherUser, int $index): Teacher {
                return Teacher::query()->updateOrCreate(
                    ['user_id' => $teacherUser->id],
                    [
                        'employee_id' => sprintf('TS-%04d', $index + 1),
                        'name' => $teacherUser->name,
                        'designation' => 'Subject Teacher',
                        'phone' => fake()->numerify('03#########'),
                        'base_salary' => fake()->randomFloat(2, 45000, 90000),
                        'joined_on' => now()->subYears(fake()->numberBetween(1, 7))->toDateString(),
                        'joining_date' => now()->subYears(fake()->numberBetween(1, 7))->toDateString(),
                        'is_active' => true,
                    ]
                );
            })->values();

            $classBlueprints = [
                ['name' => 'Grade 6', 'level' => 6, 'section' => 'A'],
                ['name' => 'Grade 7', 'level' => 7, 'section' => 'B'],
                ['name' => 'Grade 8', 'level' => 8, 'section' => 'A'],
            ];

            foreach ($classBlueprints as $classIndex => $blueprint) {
                $academicClass = AcademicClass::query()->firstOrCreate(
                    ['name' => $blueprint['name']],
                    ['level_order' => $blueprint['level']]
                );

                $section = Section::query()->firstOrCreate([
                    'academic_class_id' => $academicClass->id,
                    'name' => $blueprint['section'],
                ]);

                $teacherProfile = $teacherProfiles[$classIndex % $teacherProfiles->count()];

                $schoolClass = SchoolClass::query()->updateOrCreate(
                    ['name' => $blueprint['name'], 'section' => $blueprint['section']],
                    [
                        'academic_class_id' => $academicClass->id,
                        'section_id' => $section->id,
                        'class_teacher_id' => $teacherProfile->id,
                    ]
                );

                ClassTeacher::query()->updateOrCreate([
                    'teacher_id' => $teacherProfile->id,
                    'academic_class_id' => $academicClass->id,
                    'section_id' => $section->id,
                ]);

                $subject = Subject::query()->updateOrCreate(
                    ['school_class_id' => $schoolClass->id, 'name' => 'Mathematics'],
                    ['teacher_id' => $teacherProfile->id, 'code' => 'MATH-'.$blueprint['level'].$blueprint['section']]
                );

                TeacherAssignment::query()->updateOrCreate([
                    'teacher_id' => $teacherProfile->id,
                    'academic_class_id' => $academicClass->id,
                    'section_id' => $section->id,
                    'subject_id' => $subject->id,
                ]);

                Student::factory()->count(6)->create([
                    'current_class_id' => $schoolClass->id,
                    'class_id' => $schoolClass->id,
                    'academic_class_id' => $academicClass->id,
                    'section_id' => $section->id,
                ])->each(function (Student $student) use ($currentYear, $schoolClass, $section, $principalUser): void {
                    $father = Guardian::factory()->create([
                        'first_name' => fake()->firstNameMale(),
                        'last_name' => $student->last_name,
                        'phone' => fake()->numerify('03#########'),
                        'email' => fake()->safeEmail(),
                    ]);

                    $mother = Guardian::factory()->create([
                        'first_name' => fake()->firstNameFemale(),
                        'last_name' => $student->last_name,
                        'phone' => fake()->numerify('03#########'),
                        'email' => fake()->safeEmail(),
                    ]);

                    $student->guardians()->sync([
                        $father->id => ['relationship_type' => 'father', 'is_primary' => true],
                        $mother->id => ['relationship_type' => 'mother', 'is_primary' => false],
                    ]);

                    StudentAddress::factory()->create([
                        'student_id' => $student->id,
                        'address_type' => 'current',
                        'is_primary' => true,
                    ]);

                    StudentAddress::factory()->create([
                        'student_id' => $student->id,
                        'address_type' => 'permanent',
                        'is_primary' => false,
                    ]);

                    StudentContact::factory()->create([
                        'student_id' => $student->id,
                        'guardian_id' => $father->id,
                        'contact_type' => 'guardian',
                        'name' => $father->full_name ?: $father->first_name,
                        'relationship' => 'father',
                        'phone' => $father->phone,
                        'email' => $father->email,
                        'is_primary' => true,
                    ]);

                    StudentContact::factory()->create([
                        'student_id' => $student->id,
                        'guardian_id' => $mother->id,
                        'contact_type' => 'guardian',
                        'name' => $mother->full_name ?: $mother->first_name,
                        'relationship' => 'mother',
                        'phone' => $mother->phone,
                        'email' => $mother->email,
                        'is_primary' => false,
                    ]);

                    StudentEnrollment::factory()->create([
                        'student_id' => $student->id,
                        'academic_year_id' => $currentYear->id,
                        'class_id' => $schoolClass->id,
                        'section_id' => $section->id,
                        'roll_no' => strtoupper(fake()->unique()->bothify('R-###')),
                        'status' => 'active',
                    ]);

                    StudentMedicalProfile::factory()->create([
                        'student_id' => $student->id,
                    ]);

                    StudentActivity::factory()->count(2)->create([
                        'student_id' => $student->id,
                    ]);

                    StudentAchievement::factory()->count(2)->create([
                        'student_id' => $student->id,
                    ]);

                    $incident = StudentDisciplineIncident::factory()->create([
                        'student_id' => $student->id,
                        'created_by' => $principalUser->id,
                    ]);

                    StudentDisciplineIncident::query()->whereKey($incident->id)->update([
                        'approved_by' => $principalUser->id,
                        'approved_at' => now(),
                        'action_taken' => 'Counseling completed',
                    ]);

                    StudentDocument::factory()->count(2)->create([
                        'student_id' => $student->id,
                        'uploaded_by' => $principalUser->id,
                        'file_path' => 'private/sis/students/'.$student->id.'/documents/'.now()->format('Y/m').'/'.fake()->uuid().'.pdf',
                    ]);

                    StudentNote::factory()->count(2)->create([
                        'student_id' => $student->id,
                        'created_by' => $principalUser->id,
                        'updated_by' => $principalUser->id,
                    ]);
                });
            }
        });
    }

    private function firstOrCreateRoleUser(string $role, string $email, string $name): User
    {
        $user = User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'role' => $role,
                'is_super_user' => false,
                'password' => Hash::make('password'),
            ]
        );

        $roleModel = Role::findOrCreate($role, 'web');
        $user->syncRoles([$roleModel->name]);

        return $user;
    }
}
