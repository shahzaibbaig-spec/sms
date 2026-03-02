<?php

namespace App\Http\Controllers\Principal;

use App\Http\Controllers\Controller;
use App\Models\Mark;
use Illuminate\Http\RedirectResponse;

class MarkLockController extends Controller
{
    public function store(Mark $mark): RedirectResponse
    {
        $mark->update(['is_locked' => true]);

        return back()->with('status', 'Mark locked successfully.');
    }

    public function destroy(Mark $mark): RedirectResponse
    {
        $mark->update(['is_locked' => false]);

        return back()->with('status', 'Mark unlocked successfully.');
    }
}

