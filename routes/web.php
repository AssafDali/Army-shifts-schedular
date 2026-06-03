<?php

// routes/web.php

use App\Http\Controllers\AbsenceController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ShiftAssignmentController;
use App\Http\Controllers\ShiftController;
use App\Http\Controllers\TaskTemplateController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WorkloadController;
use Illuminate\Support\Facades\Route;

// Root and dashboard both redirect to the schedule view.
Route::get('/', fn() => redirect()->route('shifts.index'));
Route::get('/dashboard', fn() => redirect()->route('shifts.index'))
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function (): void {

    // ── Schedule (core feature) ────────────────────────────────────────────────
    Route::get('/schedule',           [ShiftController::class, 'index'])   ->name('shifts.index');
    Route::post('/schedule/generate', [ShiftController::class, 'generate'])->name('shifts.generate');
    Route::post('/shifts/{shift}/assignments', [ShiftAssignmentController::class, 'updateBatch'])->name('shifts.assignments.update');

    // ── Task Templates CRUD ────────────────────────────────────────────────────
    Route::resource('task-templates', TaskTemplateController::class);

    // ── Soldiers CRUD (no show page — list is the overview) ───────────────────
    Route::resource('users', UserController::class)->except(['show']);

    // ── Workload Analytics ─────────────────────────────────────────────────────
    Route::get('/workload', [WorkloadController::class, 'index'])->name('workload.index');

    // ── Absences (no edit — delete and re-enter) ──────────────────────────────
    Route::resource('absences', AbsenceController::class)
        ->only(['index', 'create', 'store', 'destroy']);

    // ── Breeze Profile ─────────────────────────────────────────────────────────
    Route::get('/profile',    [ProfileController::class, 'edit'])   ->name('profile.edit');
    Route::patch('/profile',  [ProfileController::class, 'update']) ->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
