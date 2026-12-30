<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Services\System\BackupService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;
use ZipArchive;

/** Restoring drops and creates tables, so these tests cannot run inside a transaction. */
class BackupTest extends TestCase
{
    use DatabaseMigrations;

    private string $storage;

    protected function setUp(): void
    {
        parent::setUp();
        $this->storage = sys_get_temp_dir().'/backup-test-'.uniqid();
        File::ensureDirectoryExists($this->storage.'/framework');
        $this->app->useStoragePath($this->storage);
        Storage::fake('local');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->storage);
        parent::tearDown();
    }

    public function test_a_backup_brings_back_every_row_and_image(): void
    {
        $user = User::factory()->administrator()->create(['name' => "Ñandú \"O'Hara\" \\ 🙂\nsegunda línea; -- fin", 'bio' => null]);
        User::factory()->count(3)->create();
        Setting::create(['key' => 'app.name', 'value' => 'Reflexiones «día»']);
        Storage::disk('local')->put('documents/1/foto.png', $image = random_bytes(5000));
        $before = $this->contents();
        $path = app(BackupService::class)->create();

        User::query()->update(['name' => 'Cambiado']);
        User::factory()->create();
        Setting::query()->delete();
        Schema::create('sobrante', fn ($table) => $table->id());
        Storage::disk('local')->delete('documents/1/foto.png');

        app(BackupService::class)->restore($path);
        $this->assertSame($before, $this->contents());
        $this->assertFalse(Schema::hasTable('sobrante'));
        $this->assertSame($image, Storage::disk('local')->get('documents/1/foto.png'));
        $this->assertSame($user->name, $user->fresh()->name);

        // Foreign keys work again after the restore.
        $this->expectExceptionMessageMatches('/foreign key/i');
        DB::table('documents')->insert(['user_id' => 9999, 'title' => 'x', 'status' => 'draft', 'analysis_mode' => 'individual']);
    }

    public function test_damaged_and_foreign_files_change_nothing(): void
    {
        User::factory()->create();
        $good = app(BackupService::class)->create();
        $sql = (function () use ($good) {
            $zip = new ZipArchive;
            $zip->open($good);

            return $zip->getFromName('database.sql');
        })();
        $before = $this->contents();

        foreach (['cortado' => substr($sql, 0, -200), 'ajeno' => 'DROP TABLE users;', 'vacio' => ''] as $name => $content) {
            $zip = new ZipArchive;
            $zip->open($path = "$this->storage/$name.zip", ZipArchive::CREATE);
            $zip->addFromString('database.sql', $content);
            $zip->close();

            try {
                app(BackupService::class)->restore($path);
                $this->fail("$name was accepted.");
            } catch (RuntimeException) {
                $this->assertSame($before, $this->contents());
            }
        }
    }

    public function test_only_the_newest_copies_stay_and_only_they_can_be_downloaded(): void
    {
        config(['backup.keep' => 2]);
        foreach ([1, 2, 3] as $day) {
            $this->travelTo("2026-01-0$day 03:30:00");
            app(BackupService::class)->create();
        }
        $this->assertSame(['respaldo-20260103-033000.zip', 'respaldo-20260102-033000.zip'], array_column(app(BackupService::class)->all(), 'name'));

        $this->actingAs(User::factory()->administrator()->create());
        $this->get('/admin/sistema/respaldos/respaldo-20260103-033000.zip')->assertRedirect('/confirmar-contrasena');
        $this->withSession(['auth.password_confirmed_at' => now()->timestamp]);
        $this->get('/admin/sistema/respaldos/respaldo-20260103-033000.zip')->assertOk()->assertDownload();
        foreach (['..%2f..%2f.env', 'respaldo-20260101-033000.zip', 'laravel.log'] as $name) {
            $this->get("/admin/sistema/respaldos/$name")->assertNotFound();
        }
    }

    private function contents(): array
    {
        return collect(Schema::getTableListing(schemaQualified: false))->reject(fn ($table) => in_array($table, ['cache', 'cache_locks', 'sessions', 'jobs'], true))
            ->mapWithKeys(fn ($table) => [$table => json_encode(DB::table($table)->get())])->sortKeys()->all();
    }
}
