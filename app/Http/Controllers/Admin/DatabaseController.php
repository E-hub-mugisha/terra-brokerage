<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DatabaseBackup;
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
    public function __construct(private DatabaseBackup $backups) {}

    public function index()
    {
        $migrator = app('migrator');
        $files = $migrator->getMigrationFiles([database_path('migrations')]);
        $repoExists = $migrator->repositoryExists();
        $batches = $repoExists ? $migrator->getRepository()->getMigrationBatches() : [];

        $migrations = collect(array_keys($files))->map(fn ($name) => [
            'name' => $name,
            'ran' => array_key_exists($name, $batches),
            'batch' => $batches[$name] ?? null,
        ]);

        return view('admin.database', [
            'enabled' => config('app.web_migrations'),
            'pending' => $migrations->where('ran', false)->values(),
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

    private function ensureEnabled(): void
    {
        abort_unless(config('app.web_migrations'), 403, 'Web migrations are disabled (WEB_MIGRATIONS=false).');
    }
}
