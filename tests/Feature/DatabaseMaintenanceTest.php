<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\DatabaseBackup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class DatabaseMaintenanceTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private array $before = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->before = array_column(app(DatabaseBackup::class)->list(), 'name');
    }

    protected function tearDown(): void
    {
        // Remove only backups created by this test.
        foreach (app(DatabaseBackup::class)->list() as $b) {
            if (! in_array($b['name'], $this->before, true)) {
                File::delete(DatabaseBackup::dir().DIRECTORY_SEPARATOR.$b['name']);
            }
        }
        parent::tearDown();
    }

    private function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    public function test_only_super_admin_can_open_database_page(): void
    {
        $this->actingAs($this->user('admin@terra.rw'))->get('/admin/database')->assertOk()->assertSee('Database is up to date');
        $this->actingAs($this->user('ops@terra.rw'))->get('/admin/database')->assertForbidden();
        $this->actingAs($this->user('ops@terra.rw'))->post('/admin/database/migrate', ['confirm' => 'MIGRATE'])->assertForbidden();
        $this->actingAs($this->user('partner@terra.rw'))->post('/admin/database/backups')->assertForbidden();
    }

    public function test_backup_contains_structure_and_data_and_downloads(): void
    {
        $super = $this->user('admin@terra.rw');
        $this->actingAs($super)->post('/admin/database/backups')->assertRedirect()->assertSessionHas('success');

        $new = collect(app(DatabaseBackup::class)->list())->first(fn ($b) => ! in_array($b['name'], $this->before, true));
        $this->assertNotNull($new);
        $sql = gzdecode(file_get_contents(DatabaseBackup::dir().DIRECTORY_SEPARATOR.$new['name']));
        $this->assertStringContainsString('CREATE TABLE `users`', $sql);
        $this->assertStringContainsString('admin@terra.rw', $sql);

        $this->actingAs($super)->get('/admin/database/backups/'.$new['name'])->assertOk()->assertDownload($new['name']);
        // Path traversal and unknown files are refused.
        $this->actingAs($super)->get('/admin/database/backups/..%2F..%2F.env')->assertNotFound();
        $this->actingAs($super)->get('/admin/database/backups/backup-nope.sql.gz')->assertNotFound();
    }

    public function test_migrate_requires_confirmation_and_takes_backup_first(): void
    {
        $super = $this->user('admin@terra.rw');
        $this->actingAs($super)->post('/admin/database/migrate', ['confirm' => 'yes'])->assertSessionHasErrors('confirm');

        $users = User::count();
        $this->actingAs($super)->post('/admin/database/migrate', ['confirm' => 'MIGRATE'])->assertRedirect()->assertSessionHas('success');
        $this->assertSame($users, User::count()); // records untouched
        $this->assertTrue(collect(app(DatabaseBackup::class)->list())->contains(fn ($b) => str_contains($b['name'], 'before-migrate')));

        $this->actingAs($super)->post('/admin/database/preview')->assertRedirect()->assertSessionHas('preview');
    }

    /** Simulates a database imported from an SQL dump: tables exist, `migrations` table is empty. */
    public function test_imported_database_records_existing_migrations_instead_of_failing(): void
    {
        $super = $this->user('admin@terra.rw');
        $all = \Illuminate\Support\Facades\DB::table('migrations')->pluck('migration')->all();
        \Illuminate\Support\Facades\DB::table('migrations')->delete();

        // Page detects them as already in the database and offers to record them.
        $this->actingAs($super)->get('/admin/database')->assertOk()->assertSee('Already in database')->assertSee('Sync &amp; record', false)->assertDontSee('Back up &amp; migrate', false);

        // Migrating is refused (instead of crashing on "table already exists").
        $users = User::count();
        $this->actingAs($super)->post('/admin/database/migrate', ['confirm' => 'MIGRATE'])->assertSessionHas('error');
        $this->assertSame($users, User::count());

        // Confirmation required; unknown names rejected.
        $this->actingAs($super)->post('/admin/database/record', ['migrations' => $all, 'confirm' => 'no'])->assertSessionHasErrors('confirm');
        $this->actingAs($super)->post('/admin/database/record', ['migrations' => ['made_up_migration'], 'confirm' => 'RECORD'])->assertSessionHasErrors('migrations.0');

        // Record them all: nothing pending, data untouched.
        $this->actingAs($super)->post('/admin/database/record', ['migrations' => $all, 'confirm' => 'RECORD'])->assertSessionHas('success');
        $this->assertEqualsCanonicalizing($all, \Illuminate\Support\Facades\DB::table('migrations')->pluck('migration')->all());
        $this->assertSame($users, User::count());
        $this->actingAs($super)->get('/admin/database')->assertSee('Database is up to date');
    }

    /** Imported DB missing some tables/columns (e.g. no `sessions` table): sync creates only what's missing. */
    public function test_sync_completes_partly_applied_migrations_without_touching_data(): void
    {
        $super = $this->user('admin@terra.rw');
        $all = \Illuminate\Support\Facades\DB::table('migrations')->pluck('migration')->all();
        \Illuminate\Support\Facades\DB::table('migrations')->delete();
        \Illuminate\Support\Facades\Schema::dropIfExists('sessions');
        \Illuminate\Support\Facades\Schema::table('users', fn ($t) => $t->dropColumn('auto_publish'));
        $users = User::count();
        $superFlag = $super->fresh()->is_super_admin;

        // Partial migrations now get a (pre-ticked) checkbox instead of leaving the form empty.
        $this->actingAs($super)->get('/admin/database')->assertOk()->assertSee('Partly in database')
            ->assertSee('0001_01_01_000000_create_users_table')->assertSee('table sessions');

        $this->actingAs($super)->post('/admin/database/record', ['migrations' => $all, 'confirm' => 'RECORD'])
            ->assertSessionMissing('error')->assertSessionHas('success');
        $output = session('output');
        $this->assertStringContainsString('created table sessions', $output);
        $this->assertStringContainsString('added column users.auto_publish', $output);
        $this->assertStringContainsString('kept existing table users', $output);

        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasTable('sessions'));
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasColumn('users', 'auto_publish'));
        $this->assertSame($users, User::count());
        $this->assertSame($superFlag, $super->fresh()->is_super_admin);
        $this->assertEqualsCanonicalizing($all, \Illuminate\Support\Facades\DB::table('migrations')->pluck('migration')->all());
        $this->assertTrue(collect(app(DatabaseBackup::class)->list())->contains(fn ($b) => str_contains($b['name'], 'before-complete')));
        $this->actingAs($super)->get('/admin/database')->assertSee('Database is up to date');
    }

    public function test_inspector_detects_new_and_partial_migrations(): void
    {
        $inspector = app(\App\Services\MigrationInspector::class);
        $this->assertSame('applied', $inspector->inspect(database_path('migrations/2026_12_07_000001_add_photo_to_property_owners.php'))['state']);
        $this->assertSame('applied', $inspector->inspect(database_path('migrations/2026_01_01_000001_create_brokerage_tables.php'))['state']);

        \Illuminate\Support\Facades\Schema::table('property_owners', fn ($t) => $t->dropColumn('photo'));
        $this->assertSame('new', $inspector->inspect(database_path('migrations/2026_12_07_000001_add_photo_to_property_owners.php'))['state']);

        \Illuminate\Support\Facades\Schema::table('users', fn ($t) => $t->dropColumn('auto_publish'));
        $result = $inspector->inspect(database_path('migrations/2026_12_04_000001_add_super_admin_and_independent_operators.php'));
        $this->assertSame('partial', $result['state']);
        $this->assertContains('users.auto_publish', collect($result['checks'])->where('exists', false)->pluck('label')->all());

        // MySQL schema changes are not rolled back with the test transaction: restore them for later tests.
        \Illuminate\Support\Facades\Schema::table('property_owners', fn ($t) => $t->string('photo')->nullable()->after('full_name'));
        \Illuminate\Support\Facades\Schema::table('users', fn ($t) => $t->boolean('auto_publish')->default(false)->after('is_independent'));
    }

    public function test_web_migrations_can_be_switched_off(): void
    {
        config(['app.web_migrations' => false]);
        $super = $this->user('admin@terra.rw');
        $this->actingAs($super)->post('/admin/database/migrate', ['confirm' => 'MIGRATE'])->assertForbidden();
        $this->actingAs($super)->get('/admin/database')->assertOk()->assertSee('switched off');
    }
}
