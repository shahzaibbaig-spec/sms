<?php

namespace App\Http\Controllers\Principal;

use App\Http\Controllers\Controller;
use App\Models\Mark;
use App\Models\MarkAuditLog;
use App\Models\SchoolClass;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MarkController extends Controller
{
    public function index(Request $request): View
    {
        $classId = $request->integer('class_id');
        $term = $request->string('term')->toString();

        $query = Mark::with(['student', 'schoolClass', 'teacher.user', 'subject'])->latest();

        if ($classId > 0) {
            $query->where('school_class_id', $classId);
        }

        if ($term !== '') {
            $query->where('term', $term);
        }

        return view('principal.marks.index', [
            'marks' => $query->paginate(25)->withQueryString(),
            'classes' => SchoolClass::orderBy('name')->orderBy('section')->get(),
            'selectedClassId' => $classId > 0 ? $classId : null,
            'selectedTerm' => $term,
        ]);
    }

    public function update(Request $request, Mark $mark): RedirectResponse
    {
        $validated = $request->validate([
            'marks_obtained' => ['required', 'numeric', 'min:0'],
            'total_marks' => ['required', 'numeric', 'gt:0'],
            'remarks' => ['nullable', 'string', 'max:255'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        if ($validated['marks_obtained'] > $validated['total_marks']) {
            return back()->withErrors(['marks_obtained' => 'Marks obtained cannot exceed total marks.']);
        }

        DB::transaction(function () use ($mark, $validated, $request): void {
            $oldValue = (float) $mark->marks_obtained;
            $newValue = (float) $validated['marks_obtained'];

            $mark->update([
                'marks_obtained' => $newValue,
                'obtained_marks' => $newValue,
                'total_marks' => $validated['total_marks'],
                'remarks' => $validated['remarks'] ?? null,
            ]);

            MarkAuditLog::create([
                'mark_id' => $mark->id,
                'changed_by' => $request->user()->id,
                'old_value' => $oldValue,
                'new_value' => $newValue,
                'reason' => $validated['reason'],
            ]);
        });

        return back()->with('status', 'Mark updated successfully with audit log.');
    }
}
