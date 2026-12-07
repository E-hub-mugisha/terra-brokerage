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

    public function test_web_migrations_can_be_switched_off(): void
    {
        config(['app.web_migrations' => false]);
        $super = $this->user('admin@terra.rw');
        $this->actingAs($super)->post('/admin/database/migrate', ['confirm' => 'MIGRATE'])->assertForbidden();
        $this->actingAs($super)->get('/admin/database')->assertOk()->assertSee('switched off');
    }
}
