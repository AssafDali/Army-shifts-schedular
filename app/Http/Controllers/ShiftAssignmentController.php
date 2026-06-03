<?php

// app/Http/Controllers/ShiftAssignmentController.php

namespace App\Http\Controllers;

use App\Models\Shift;
use App\Models\ShiftAssignment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ShiftAssignmentController extends Controller
{
    /**
     * Update all assignments for a specific shift (Smart Shift Editor).
     */
    public function updateBatch(Request $request, Shift $shift): RedirectResponse
    {
        $validated = $request->validate([
            'assignments'           => 'array',
            'assignments.*.id'      => 'nullable|exists:shift_assignments,id',
            'assignments.*.role_id' => 'required|exists:roles,id',
            'assignments.*.user_id' => ['nullable', Rule::exists('users', 'id')->whereNull('deleted_at')],
        ]);

        $assignmentsData = $validated['assignments'] ?? [];
        $submittedIds = collect($assignmentsData)->pluck('id')->filter()->toArray();

        DB::transaction(function () use ($shift, $assignmentsData, $submittedIds) {
            // Clean up unlocked ghost assignments omitted from the payload
            ShiftAssignment::where('shift_id', $shift->id)
                ->where('is_locked', false)
                ->whereNotIn('id', $submittedIds)
                ->delete();

            foreach ($assignmentsData as $data) {
                // If a user_id is provided, we either create or update
                if (!empty($data['user_id'])) {
                    if (!empty($data['id'])) {
                        // Update existing assignment
                        $assignment = ShiftAssignment::find($data['id']);
                        if ($assignment && $assignment->shift_id === $shift->id) {
                            $assignment->update([
                                'user_id'   => $data['user_id'],
                                'is_locked' => true,
                            ]);
                        }
                    } else {
                        // Create new assignment
                        ShiftAssignment::create([
                            'shift_id'    => $shift->id,
                            'user_id'     => $data['user_id'],
                            'role_id'     => $data['role_id'],
                            'is_locked'   => true,
                            'has_warning' => false,
                        ]);
                    }
                } else {
                    // If user_id is empty, but we had an ID, it means the officer
                    // changed an assigned slot to "Unassigned". Delete it.
                    if (!empty($data['id'])) {
                        $assignment = ShiftAssignment::find($data['id']);
                        if ($assignment && $assignment->shift_id === $shift->id) {
                            $assignment->delete();
                        }
                    }
                }
            }
        });

        return redirect()->route('shifts.index')
            ->with('success', 'המשמרת עודכנה וננעלה בהצלחה.');
    }
}
