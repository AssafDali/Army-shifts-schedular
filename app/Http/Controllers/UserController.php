<?php

// app/Http/Controllers/UserController.php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

/**
 * UserController — skinny CRUD for soldier management.
 *
 * Admins can add soldiers, assign roles, and soft-delete departing soldiers.
 * Soft deletion preserves all historical shift assignments for fairness reports.
 */
class UserController extends Controller
{
    public function index(): View
    {
        $users = User::with([
                'roles',
                // Eager-load active + future absences for inline display.
                'absences' => fn($q) => $q->where('end_time', '>', now())
                                          ->orderBy('start_time'),
            ])
            ->withTrashed()
            ->withCount(['shiftAssignments'])
            ->orderBy('name')
            ->get();

        return view('users.index', compact('users'));
    }

    public function create(): View
    {
        $roles = Role::orderBy('name')->get();
        return view('users.create', compact('roles'));
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            $user = User::create([
                'name'     => $request->validated('name'),
                'is_admin' => $request->boolean('is_admin'),
            ]);

            $user->roles()->attach($request->validated('role_ids', []));
        });

        return redirect()->route('users.index')
            ->with('success', 'החייל ' . $request->validated('name') . ' נוסף בהצלחה.');
    }

    public function edit(User $user): View
    {
        $roles = Role::orderBy('name')->get();
        $user->load('roles');

        return view('users.edit', compact('user', 'roles'));
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        DB::transaction(function () use ($request, $user): void {
            $user->update([
                'name'     => $request->validated('name'),
                'is_admin' => $request->boolean('is_admin'),
            ]);

            $user->roles()->sync($request->validated('role_ids', []));
        });

        return redirect()->route('users.index')
            ->with('success', 'פרטי החייל עודכנו בהצלחה.');
    }

    public function destroy(User $user): RedirectResponse
    {
        $user->delete(); // Soft delete — preserves historical assignments.

        return redirect()->route('users.index')
            ->with('success', 'החייל הוסר (שמור לצורכי היסטוריה).');
    }
}
