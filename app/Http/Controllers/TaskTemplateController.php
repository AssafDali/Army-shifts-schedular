<?php

// app/Http/Controllers/TaskTemplateController.php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTaskTemplateRequest;
use App\Models\Role;
use App\Models\TaskTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * TaskTemplateController — skinny CRUD controller per Role_Expertise.md.
 *
 * Handles the creation, editing, and deletion of mission templates
 * that drive the scheduling engine. All business logic (role syncing,
 * multi-model writes) is wrapped in DB::transaction per guidelines.
 */
class TaskTemplateController extends Controller
{
    public function index(): View
    {
        $templates = TaskTemplate::with('requiredRoles')
            ->withCount('shifts')
            ->orderBy('name')
            ->get();

        return view('task-templates.index', compact('templates'));
    }

    public function create(): View
    {
        $roles = Role::orderBy('name')->get();
        return view('task-templates.create', compact('roles'));
    }

    public function store(StoreTaskTemplateRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            $template = TaskTemplate::create($request->safe()->only([
                'name', 'duration_minutes', 'schedule_type', 'start_time', 'days_of_week', 'specific_date',
            ]));

            // Build the pivot array: role_id => ['required_count' => n]
            // Only include roles where the admin set count > 0.
            $pivotData = [];
            foreach ($request->validated('roles', []) as $roleId => $count) {
                $count = (int) $count;
                if ($count > 0) {
                    $pivotData[(int) $roleId] = ['required_count' => $count];
                }
            }

            $template->requiredRoles()->attach($pivotData);
        });

        return redirect()->route('task-templates.index')
            ->with('success', 'המשימה "' . $request->validated('name') . '" נוצרה בהצלחה.');
    }

    public function edit(TaskTemplate $taskTemplate): View
    {
        $roles = Role::orderBy('name')->get();
        $taskTemplate->load('requiredRoles');

        // Build a simple lookup of existing counts keyed by role_id.
        $existingCounts = $taskTemplate->requiredRoles
            ->pluck('pivot.required_count', 'id');

        return view('task-templates.edit', compact('taskTemplate', 'roles', 'existingCounts'));
    }

    public function update(StoreTaskTemplateRequest $request, TaskTemplate $taskTemplate): RedirectResponse
    {
        DB::transaction(function () use ($request, $taskTemplate): void {
            $taskTemplate->fill($request->safe()->only([
                'name', 'duration_minutes', 'schedule_type', 'start_time', 'days_of_week', 'specific_date',
            ]));

            // If timing or recurring rules changed, clear out future unstaffed shifts
            // so the Generator can recreate them cleanly with the new intervals.
            if ($taskTemplate->isDirty(['duration_minutes', 'schedule_type', 'start_time', 'days_of_week', 'specific_date'])) {
                $taskTemplate->shifts()
                    ->where('start_time', '>', now())
                    ->doesntHave('assignments')
                    ->delete();
            }

            $taskTemplate->save();

            $pivotData = [];
            foreach ($request->validated('roles', []) as $roleId => $count) {
                $count = (int) $count;
                if ($count > 0) {
                    $pivotData[(int) $roleId] = ['required_count' => $count];
                }
            }

            // sync() detaches roles whose count dropped to 0.
            $taskTemplate->requiredRoles()->sync($pivotData);
        });

        return redirect()->route('task-templates.index')
            ->with('success', 'המשימה עודכנה בהצלחה.');
    }

    public function destroy(TaskTemplate $taskTemplate): RedirectResponse
    {
        DB::transaction(function () use ($taskTemplate): void {
            $taskTemplate->delete(); // Soft delete — preserves historical shift records.
            
            // Clean up any orphaned future shifts that haven't happened yet.
            $taskTemplate->shifts()->where('start_time', '>=', now())->delete();
        });

        return redirect()->route('task-templates.index')
            ->with('success', 'המשימה הוסרה.');
    }
}
