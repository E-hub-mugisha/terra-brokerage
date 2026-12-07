<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DatabaseBackup;
use App\Services\MigrationInspector;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Super admin: run database migrations from the browser (for hosts without SSH).
 *
 * Safety rules:
 *  - Only `migrate --force` is exposed. It applies NEW migrations only and never drops or empties
 *    tables. fresh / refresh / reset / rollback / db:wipe are deliberately not reachable here.
 *  - A full backup is taken automatically right before migrating; if the backup fails, nothing runs.
 *  - The admin must type MIGRATE to confirm, only one run can happen at a time, and every run is logged.
 *  - Can be switched off entirely with WEB_MIGRATIONS=false in .env.
 */
class DatabaseController extends Controller
{
    public function __construct(private DatabaseBackup $backups, private MigrationInspector $inspector) {}

    public function index()
    {
        $migrations = $this->migrations();

        return view('admin.database', [
            'enabled' => config('app.web_migrations'),
            'pending' => $migrations->where('ran', false)->values(),
            'conflicts' => $migrations->where('ran', false)->whereIn('state', ['applied', 'partial'])->count(),
            'ran' => $migrations->where('ran', true)->sortByDesc('batch')->values(),
            'backups' => $this->backups->list(),
            'preview' => session('preview'),
            'output' => session('output'),
        ]);
    }

    /** Show the SQL that pending migrations would run, without changing anything. */
    public function preview()
    {
        $this->ensureEnabled();
        Artisan::call('migrate', ['--pretend' => true, '--force' => true]);

        return back()->with('preview', trim(Artisan::output()) ?: 'Nothing to migrate.');
    }

    public function backup()
    {
        try {
            $name = $this->backups->create('manual');
        } catch (\Throwable $e) {
            return back()->with('error', 'Backup failed: '.$e->getMessage());
        }

        return back()->with('success', 'Backup created: '.$name);
    }

    public function download(string $file)
    {
        $path = $this->backups->path($file);
        abort_unless($path, 404);

        return response()->download($path);
    }

    public function migrate(Request $request)
    {
        $this->ensureEnabled();
        $request->validate(['confirm' => ['required', 'in:MIGRATE']], ['confirm.in' => 'Type MIGRATE (in capitals) to confirm.']);

        // Refuse to run if pending migrations are already in the database: they would fail with
        // "table already exists". Those must be recorded as applied first.
        $conflicts = $this->migrations()->where('ran', false)->whereIn('state', ['applied', 'partial']);
        if ($conflicts->isNotEmpty()) {
            return back()->with('error', $conflicts->count().' pending migration(s) already exist in the database. Record them as applied first (see below), then migrate.');
        }

        $lock = Cache::lock('web-migrate', 600);
        if (! $lock->get()) {
            return back()->with('error', 'A migration is already running. Wait for it to finish.');
        }

        try {
            @set_time_limit(0);

            // 1. Backup first. No backup, no migration.
            try {
                $backup = $this->backups->create('before-migrate');
            } catch (\Throwable $e) {
                return back()->with('error', 'Migration NOT run because the backup failed: '.$e->getMessage());
            }

            // 2. Apply new migrations only.
            $code = Artisan::call('migrate', ['--force' => true]);
            $output = trim(Artisan::output());

            Log::warning('Web migration run', ['user' => $request->user()->email, 'exit' => $code, 'backup' => $backup, 'output' => $output]);

            return back()
                ->with($code === 0 ? 'success' : 'error', $code === 0
                    ? 'Migrations finished. Backup saved as '.$backup.'.'
                    : 'Migration failed. Your data before the run is in '.$backup.'. See the output below.')
                ->with('output', $output ?: 'Nothing to migrate.');
        } catch (\Throwable $e) {
            Log::error('Web migration failed', ['user' => $request->user()->email, 'error' => $e->getMessage()]);

            return back()->with('error', 'Migration failed: '.$e->getMessage().' A backup was taken before the run; download it below if you need to restore.');
        } finally {
            $lock->release();
        }
    }

    /**
     * Mark selected pending migrations as applied WITHOUT running them. For databases imported from
     * an SQL dump, where the tables exist but the `migrations` table does not list them.
     */
    public function record(Request $request)
    {
        $this->ensureEnabled();
        $pending = $this->migrations()->where('ran', false)->keyBy('name');
        $data = $request->validate([
            'migrations' => ['required', 'array', 'min:1'],
            'migrations.*' => ['string', \Illuminate\Validation\Rule::in($pending->keys()->all())],
            'confirm' => ['required', 'in:RECORD'],
        ], ['confirm.in' => 'Type RECORD (in capitals) to confirm.', 'migrations.required' => 'Tick at least one migration.']);

        $selected = collect($data['migrations']);
        $partial = $selected->filter(fn ($n) => $pending[$n]['state'] === 'partial');
        $recordOnly = $selected->diff($partial);
        $report = [];

        // Partly-applied ones: back up, then create only the missing tables/columns before recording.
        if ($partial->isNotEmpty()) {
            try {
                $backup = $this->backups->create('before-complete');
            } catch (\Throwable $e) {
                return back()->with('error', 'Nothing was changed because the backup failed: '.$e->getMessage());
            }
            $report[] = "Backup saved as {$backup}.";
            $files = app('migrator')->getMigrationFiles([database_path('migrations')]);
            // Complete in migration order (dependencies such as foreign keys come first).
            foreach ($pending->keys()->intersect($partial) as $name) {
                try {
                    $log = $this->inspector->complete($name, $files[$name]);
                    $report[] = "{$name}: ".implode('; ', $log ?: ['nothing missing']);
                } catch (\Throwable $e) {
                    Log::error('Completing migration failed', ['migration' => $name, 'error' => $e->getMessage()]);

                    return back()->with('error', "Could not complete {$name}: ".$e->getMessage()." Your data before this step is in {$backup}.")
                        ->with('output', implode("\n", $report));
                }
            }
        }

        $count = $this->inspector->record($recordOnly->all());
        Log::warning('Migrations recorded / completed', ['user' => $request->user()->email, 'recorded' => $recordOnly->values(), 'completed' => $partial->values()]);

        if ($recordOnly->isNotEmpty()) {
            $report[] = $count.' migration(s) recorded as already applied: '.$recordOnly->implode(', ');
        }

        return back()->with('success', 'Done. Existing tables and records were not changed.')->with('output', implode("\n", $report));
    }

    /** Every migration file with: ran?, batch, and (for pending ones) whether it already exists in the DB. */
    private function migrations()
    {
        $migrator = app('migrator');
        $files = $migrator->getMigrationFiles([database_path('migrations')]);
        $batches = $migrator->repositoryExists() ? $migrator->getRepository()->getMigrationBatches() : [];

        return collect($files)->map(function ($path, $name) use ($batches) {
            $ran = array_key_exists($name, $batches);
            $info = $ran ? ['state' => 'ran', 'checks' => []] : $this->inspector->inspect($path);

            return ['name' => $name, 'ran' => $ran, 'batch' => $batches[$name] ?? null] + $info;
        })->values();
    }

    private function ensureEnabled(): void
    {
        abort_unless(config('app.web_migrations'), 403, 'Web migrations are disabled (WEB_MIGRATIONS=false).');
    }
}
