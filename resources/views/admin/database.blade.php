@extends('layouts.portal')
@section('title', 'Database & backups')
@section('subtitle', 'Apply new database changes safely, with an automatic backup first')

@section('content')
@unless ($enabled)
    <div class="alert alert-secondary"><i class="bi bi-lock"></i> Running migrations from the browser is switched off (<code>WEB_MIGRATIONS=false</code>). Backups still work.</div>
@endunless

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Pending migrations</span>
                <span class="badge {{ $pending->isEmpty() ? 'bg-success' : 'bg-warning text-dark' }}">{{ $pending->count() }} pending</span>
            </div>
            <div class="card-body">
                @if ($pending->isEmpty())
                    <x-empty icon="check2-circle" title="Database is up to date" text="All migrations have been applied." />
                @else
                    @php
                        $badge = [
                            'applied' => ['bg-info text-dark', 'Already in database', 'Its tables/columns exist but it is not recorded. Record it; do not run it.'],
                            'partial' => ['bg-danger', 'Partly in database', 'Some of its tables/columns exist and some are missing. Sync will create only the missing ones.'],
                            'new' => ['bg-warning text-dark', 'Not applied', 'Will be applied when you migrate.'],
                            'unknown' => ['bg-secondary', 'Cannot detect', 'No table or column changes found to check (e.g. a data-only migration).'],
                        ];
                    @endphp
                    <ul class="list-unstyled small mb-3">
                        @foreach ($pending as $m)
                            <li class="py-2 border-bottom">
                                <div class="d-flex justify-content-between gap-2 align-items-center">
                                    <code class="text-break">{{ $m['name'] }}</code>
                                    <span class="badge {{ $badge[$m['state']][0] }} text-nowrap" title="{{ $badge[$m['state']][2] }}">{{ $badge[$m['state']][1] }}</span>
                                </div>
                                @if ($m['state'] === 'partial')
                                    <div class="text-muted mt-1">Missing: {{ collect($m['checks'])->where('exists', false)->pluck('label')->implode(', ') }}</div>
                                @endif
                            </li>
                        @endforeach
                    </ul>

                    @if ($enabled && $conflicts)
                        <div class="alert alert-info small">
                            <strong>Your database already contains {{ $conflicts }} of these migration(s).</strong>
                            This happens when the database was imported from an SQL file: the tables exist, but Laravel's <code>migrations</code> table does not list them.
                            Running them would fail with "table already exists". Record them as applied first (this only writes to the <code>migrations</code> table; no data is touched), then migrate the rest.
                        </div>
                        <form method="POST" action="{{ route('admin.database.record') }}" class="border rounded p-3 mb-3">@csrf
                            <div class="fw-semibold mb-2">Step 1: Sync the migrations table with your database</div>
                            @foreach ($pending->whereIn('state', ['applied', 'partial', 'unknown']) as $m)
                                <div class="form-check small mb-1">
                                    <input class="form-check-input" type="checkbox" name="migrations[]" value="{{ $m['name'] }}" id="rec{{ $loop->index }}" @checked(in_array($m['state'], ['applied', 'partial']))>
                                    <label class="form-check-label" for="rec{{ $loop->index }}">
                                        <code>{{ $m['name'] }}</code>
                                        @if ($m['state'] === 'applied')<span class="text-muted">: already there, will just be recorded</span>@endif
                                        @if ($m['state'] === 'partial')<span class="text-muted">: will create only what's missing ({{ collect($m['checks'])->where('exists', false)->pluck('label')->implode(', ') }}), then record</span>@endif
                                        @if ($m['state'] === 'unknown')<span class="text-muted">: cannot detect; only tick if you know it already ran</span>@endif
                                    </label>
                                </div>
                            @endforeach
                            <div class="small text-muted mt-2"><i class="bi bi-shield-check"></i> Existing tables and records are never changed. If anything has to be created, a backup is taken first.</div>
                            @error('migrations')<div class="text-danger small">{{ $message }}</div>@enderror
                            <label class="form-label small mb-1 mt-2" for="confirmRecord">Type <strong>RECORD</strong> to confirm</label>
                            <div class="d-flex gap-2">
                                <input name="confirm" id="confirmRecord" class="form-control form-control-sm" autocomplete="off" style="max-width:200px" required>
                                <button class="btn btn-info btn-sm"><i class="bi bi-journal-check"></i> Sync &amp; record</button>
                            </div>
                            @error('confirm')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </form>
                    @endif

                    @if ($enabled && ! $conflicts)
                        <form method="POST" action="{{ route('admin.database.preview') }}" class="mb-3">@csrf
                            <button class="btn btn-outline-primary btn-sm"><i class="bi bi-eye"></i> Preview SQL (changes nothing)</button>
                        </form>

                        <form method="POST" action="{{ route('admin.database.migrate') }}" class="border rounded p-3 bg-light">@csrf
                            <div class="fw-semibold mb-1">Run pending migrations</div>
                            <ol class="small text-muted ps-3 mb-2">
                                <li>A full backup of the database is taken first. If it fails, nothing runs.</li>
                                <li>Only new migrations are applied. Existing records are not deleted.</li>
                            </ol>
                            <label class="form-label small mb-1" for="confirm">Type <strong>MIGRATE</strong> to confirm</label>
                            <div class="d-flex gap-2">
                                <input name="confirm" id="confirm" class="form-control form-control-sm @error('confirm') is-invalid @enderror" autocomplete="off" style="max-width:200px" required>
                                <button class="btn btn-primary btn-sm"><i class="bi bi-database-up"></i> Back up &amp; migrate</button>
                            </div>
                            @error('confirm')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </form>
                    @endif
                @endif

                @if ($preview)
                    <div class="mt-3"><div class="small fw-semibold mb-1">SQL preview</div><pre class="bg-dark text-light rounded p-3 small mb-0" style="max-height:320px;overflow:auto;white-space:pre-wrap">{{ $preview }}</pre></div>
                @endif
                @if ($output)
                    <div class="mt-3"><div class="small fw-semibold mb-1">Migration output</div><pre class="bg-dark text-light rounded p-3 small mb-0" style="max-height:320px;overflow:auto;white-space:pre-wrap">{{ $output }}</pre></div>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-header">Applied migrations ({{ $ran->count() }})</div>
            <div class="table-responsive" style="max-height:360px">
                <table class="table table-sm align-middle mb-0 small">
                    <thead><tr><th>Migration</th><th class="text-end">Batch</th></tr></thead>
                    <tbody>
                    @foreach ($ran as $m)<tr><td><code>{{ $m['name'] }}</code></td><td class="text-end">{{ $m['batch'] }}</td></tr>@endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Backups</span>
                <form method="POST" action="{{ route('admin.database.backup') }}">@csrf<button class="btn btn-sm btn-primary"><i class="bi bi-cloud-arrow-down"></i> Back up now</button></form>
            </div>
            <div class="list-group list-group-flush small">
                @forelse ($backups as $b)
                    <div class="list-group-item d-flex justify-content-between align-items-center">
                        <div><div class="fw-semibold text-break">{{ $b['name'] }}</div><div class="text-muted">{{ $b['date']->format('d M Y H:i') }} · {{ number_format($b['size'] / 1024, 1) }} KB</div></div>
                        <a href="{{ route('admin.database.download', $b['name']) }}" class="btn btn-sm btn-light" title="Download"><i class="bi bi-download"></i></a>
                    </div>
                @empty
                    <div class="list-group-item"><x-empty icon="database" title="No backups yet" /></div>
                @endforelse
            </div>
            <div class="card-footer bg-white small text-muted">The newest {{ \App\Services\DatabaseBackup::KEEP }} backups are kept, stored privately (not web-accessible). Download important ones and keep a copy off the server.</div>
        </div>

        <div class="card">
            <div class="card-header"><i class="bi bi-shield-check"></i> Safe database changes</div>
            <div class="card-body small">
                <ul class="ps-3 mb-2">
                    <li>Only <strong>add</strong> things in a new migration: new tables, or new columns that are <code>nullable()</code> or have a <code>default()</code>.</li>
                    <li>Never edit a migration that has already run. Create a new one instead.</li>
                    <li>Rename or remove columns in two releases: add the new one and copy the data, then remove the old one later.</li>
                    <li>Never run <code>migrate:fresh</code>, <code>refresh</code>, <code>reset</code> or <code>db:seed</code> on the live site: they wipe or duplicate data.</li>
                    <li>Test on a copy of the live database before migrating production.</li>
                </ul>
                <div class="fw-semibold">To restore a backup</div>
                <div class="text-muted">Import the downloaded <code>.sql.gz</code> file in phpMyAdmin (Import tab), or run <code>gunzip &lt; file.sql.gz | mysql -u USER -p DATABASE</code>.</div>
            </div>
        </div>
    </div>
</div>
@endsection
