<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\StudentPortalProfile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserManagementController extends Controller
{
    public function index(): View
    {
        return view('admin.users.index', [
            'users' => User::query()->with(['portalProfile.student'])->latest()->paginate(15),
            'roles' => UserRole::cases(),
            'students' => Student::query()->orderBy('first_name')->get(['id', 'admission_number', 'first_name', 'last_name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', 'in:'.implode(',', UserRole::values())],
            'password' => ['required', 'string', 'min:8'],
            'student_id' => ['nullable', 'exists:students,id'],
            'relation_type' => ['nullable', 'in:student,parent'],
        ]);

        if ($validated['role'] === UserRole::Parent->value && empty($validated['student_id'])) {
            return back()->withErrors(['student_id' => 'Student is required for Student/Parent portal users.'])->withInput();
        }

        DB::transaction(function () use ($validated): void {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'role' => $validated['role'],
                'is_super_user' => $validated['role'] === UserRole::Admin->value,
                'password' => Hash::make($validated['password']),
            ]);

            Role::findOrCreate($validated['role'], 'web');
            $user->syncRoles($validated['role']);

            if ($validated['role'] === UserRole::Parent->value) {
                StudentPortalProfile::updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'student_id' => $validated['student_id'],
                        'relation_type' => $validated['relation_type'] ?? 'parent',
                    ]
                );
            }
        });

        return back()->with('status', 'User created successfully.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'role' => ['required', 'in:'.implode(',', UserRole::values())],
            'password' => ['nullable', 'string', 'min:8'],
            'student_id' => ['nullable', 'exists:students,id'],
            'relation_type' => ['nullable', 'in:student,parent'],
        ]);

        if ($validated['role'] === UserRole::Parent->value && empty($validated['student_id'])) {
            return back()->withErrors(['student_id' => 'Student is required for Student/Parent portal users.']);
        }

        $payload = [
            'name' => $validated['name'],
            'role' => $validated['role'],
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        DB::transaction(function () use ($user, $payload, $validated): void {
            $payload['is_super_user'] = $validated['role'] === UserRole::Admin->value;
            $user->update($payload);
            Role::findOrCreate($validated['role'], 'web');
            $user->syncRoles($validated['role']);

            if ($validated['role'] === UserRole::Parent->value) {
                StudentPortalProfile::updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'student_id' => $validated['student_id'],
                        'relation_type' => $validated['relation_type'] ?? 'parent',
                    ]
                );
            } else {
                $user->portalProfile()?->delete();
            }
        });

        return back()->with('status', 'User updated successfully.');
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return back()->withErrors(['user' => 'You cannot delete your own account.']);
        }

        $user->delete();

        return back()->with('status', 'User deleted successfully.');
    }
}
