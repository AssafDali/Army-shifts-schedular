<?php

// app/Http/Controllers/AbsenceController.php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAbsenceRequest;
use App\Models\Absence;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * AbsenceController — logs when a soldier is off-base/unavailable.
 *
 * Absence records are checked by GenerateScheduleService as hard constraints:
 * no soldier may be assigned to a shift that overlaps their absence period.
 */
class AbsenceController extends Controller
{
    public function index(): View
    {
        $absences = Absence::with('user')
            ->orderByDesc('start_time')
            ->paginate(25);

        return view('absences.index', compact('absences'));
    }

    public function create(): View
    {
        // Only active (non-soft-deleted) soldiers can be selected.
        $users = User::orderBy('name')->get();

        return view('absences.create', compact('users'));
    }

    public function store(StoreAbsenceRequest $request): RedirectResponse
    {
        Absence::create($request->validated());

        return redirect()->route('absences.index')
            ->with('success', 'ההיעדרות נרשמה בהצלחה ותיחסם בהפקת לוח השיבוצים.');
    }

    public function destroy(Absence $absence): RedirectResponse
    {
        $absence->delete();

        return redirect()->route('absences.index')
            ->with('success', 'ההיעדרות הוסרה.');
    }
}
