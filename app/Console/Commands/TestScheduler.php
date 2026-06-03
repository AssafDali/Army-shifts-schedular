<?php

// app/Console/Commands/TestScheduler.php

namespace App\Console\Commands;

use App\Models\Shift;
use App\Services\GenerateScheduleService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class TestScheduler extends Command
{
    /**
     * The console command signature.
     *
     * Optional arguments allow overriding the default 7-day window from the CLI:
     *   php artisan schedule:test
     *   php artisan schedule:test --days=14
     *   php artisan schedule:test --start=2026-05-25 --days=3
     */
    protected $signature = 'schedule:test
                            {--start= : Start date (Y-m-d). Defaults to today.}
                            {--days=7  : Number of days to schedule. Defaults to 7.}';

    /**
     * The console command description (shown in `php artisan list`).
     */
    protected $description = 'Run the GenerateScheduleService for the upcoming week and display a summary.';

    /**
     * Constructor — inject the scheduling service via the IoC container.
     * Keeping the command skinny: no business logic lives here (Role_Expertise.md).
     */
    public function __construct(private readonly GenerateScheduleService $scheduler)
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * Resolves the date window, delegates entirely to GenerateScheduleService,
     * then renders a formatted summary table to the terminal.
     */
    public function handle(): int
    {
        // ----------------------------------------------------------------
        // Resolve the scheduling window from CLI options or defaults.
        // All date/time work is done through Carbon (Role_Expertise.md).
        // ----------------------------------------------------------------
        $startInput = $this->option('start');
        $days       = max(1, (int) $this->option('days'));

        $startDate = $startInput
            ? Carbon::createFromFormat('Y-m-d', $startInput)->startOfDay()
            : Carbon::today()->startOfDay();

        $endDate = $startDate->copy()->addDays($days)->startOfDay();

        // ----------------------------------------------------------------
        // Count the shifts in the window BEFORE running so we can report
        // total shifts processed (the service doesn't return this).
        // ----------------------------------------------------------------
        $totalShifts = Shift::whereBetween('start_time', [$startDate, $endDate])->count();

        // ----------------------------------------------------------------
        // Display the run header.
        // ----------------------------------------------------------------
        $this->newLine();
        $this->info('╔══════════════════════════════════════════════╗');
        $this->info('║      Miluim Auto-Scheduler — Test Run        ║');
        $this->info('╚══════════════════════════════════════════════╝');
        $this->newLine();

        $this->line(sprintf(
            '  <fg=cyan>Window:</> %s  →  %s  (<fg=cyan>%d days</>)',
            $startDate->toDateString(),
            $endDate->toDateString(),
            $days
        ));
        $this->line(sprintf('  <fg=cyan>Shifts to fill:</> %d', $totalShifts));
        $this->newLine();

        if ($totalShifts === 0) {
            $this->warn('  No shifts found in this window. Run the seeder first:');
            $this->line('    php artisan db:seed --class=TaskTemplateSeeder');
            $this->newLine();
            return self::FAILURE;
        }

        // ----------------------------------------------------------------
        // Run the scheduling engine.
        // ----------------------------------------------------------------
        $this->line('  <fg=yellow>Running scheduling engine…</>');
        $this->newLine();

        $startedAt = microtime(true);

        /** @var array{total_shifts: int, required_slots: int, filled_slots: int, missing_slots: int, assigned: int, unfilled: int, warnings: int} $stats */
        $stats = $this->scheduler->generate($startDate, $endDate);

        $elapsed = round(microtime(true) - $startedAt, 2);

        // ----------------------------------------------------------------
        // Render the results table.
        // ----------------------------------------------------------------
        $this->table(
            ['Metric', 'Result'],
            [
                ['📅  Total Shifts (סה"כ משמרות)',   $stats['total_shifts']],
                ['📋  Required Slots (תקנים נדרשים)', $stats['required_slots']],
                ['✅  Filled Slots (תקנים שאוישו)',   $stats['filled_slots']],
                ['🕳️  Missing Slots (חורים)',          $stats['missing_slots']],
                ['⚠️  Rest Warnings (אזהרות מנוחה)',   $stats['warnings']],
                ['⏱️  Execution time',                 "{$elapsed}s"],
            ]
        );

        // ----------------------------------------------------------------
        // Print a contextual status line.
        // ----------------------------------------------------------------
        $this->newLine();

        if ($stats['missing_slots'] === 0) {
            $this->info('  ✅  All slots filled successfully!');
        } else {
            $this->warn(sprintf(
                '  ⚠️   %d slot(s) could not be filled automatically. '
                . 'Use the manual override UI to assign soldiers.',
                $stats['missing_slots']
            ));
        }

        if ($stats['warnings'] > 0) {
            $this->warn(sprintf(
                '  ⚠️   %d assignment(s) were made with exactly 4 hours of rest. '
                . 'Review these in the schedule view.',
                $stats['warnings']
            ));
        }

        $this->newLine();

        return self::SUCCESS;
    }
}
