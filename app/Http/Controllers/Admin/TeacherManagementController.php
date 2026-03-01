<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class TeacherManagementController extends Controller
{
    public function index(): View
    {
        return view('admin.teachers.index', [
            'teachers' => Teacher::with('user')->latest()->paginate(20),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'employee_id' => ['required', 'string', 'max:50', 'unique:teachers,employee_id'],
            'phone' => ['nullable', 'string', 'max:30'],
            'cnic' => ['nullable', 'string', 'max:30'],
            'designation' => ['nullable', 'string', 'max:100'],
            'base_salary' => ['required', 'numeric', 'min:0'],
            'joined_on' => ['nullable', 'date'],
        ]);

        DB::transaction(function () use ($validated): void {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'role' => UserRole::Teacher,
                'password' => Hash::make($validated['password']),
            ]);
            Role::findOrCreate(UserRole::Teacher->value, 'web');
            $user->syncRoles(UserRole::Teacher->value);

            Teacher::create([
                'user_id' => $user->id,
                'employee_id' => $validated['employee_id'],
                'name' => $validated['name'],
                'phone' => $validated['phone'] ?? null,
                'cnic' => $validated['cnic'] ?? null,
                'designation' => $validated['designation'] ?? null,
                'base_salary' => $validated['base_salary'],
                'joined_on' => $validated['joined_on'] ?? null,
                'joining_date' => $validated['joined_on'] ?? null,
                'is_active' => true,
            ]);
        });

        return back()->with('status', 'Teacher created successfully.');
    }

    public function update(Request $request, Teacher $teacher): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'cnic' => ['nullable', 'string', 'max:30'],
            'designation' => ['nullable', 'string', 'max:100'],
            'base_salary' => ['required', 'numeric', 'min:0'],
            'joined_on' => ['nullable', 'date'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($teacher, $validated): void {
            $teacher->user->update([
                'name' => $validated['name'],
                'role' => UserRole::Teacher,
            ]);
            Role::findOrCreate(UserRole::Teacher->value, 'web');
            $teacher->user->syncRoles(UserRole::Teacher->value);

            $teacher->update([
                'name' => $validated['name'],
                'phone' => $validated['phone'] ?? null,
                'cnic' => $validated['cnic'] ?? null,
                'designation' => $validated['designation'] ?? null,
                'base_salary' => $validated['base_salary'],
                'joined_on' => $validated['joined_on'] ?? null,
                'joining_date' => $validated['joined_on'] ?? null,
                'is_active' => (bool) ($validated['is_active'] ?? false),
            ]);
        });

        return back()->with('status', 'Teacher updated successfully.');
    }

    public function destroy(Teacher $teacher): RedirectResponse
    {
        $teacher->user->delete();

        return back()->with('status', 'Teacher deleted successfully.');
    }
}
