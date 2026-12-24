<?php

declare(strict_types=1);

use Finishing\Core\Actions\RestoreBackup;
use Finishing\Core\Actions\RunBackup;
use Finishing\Core\Backup\BackupCipher;
use Finishing\Core\Contracts\BackupStore;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\travelTo;

/*
 * A real dump into a real second database. No RefreshDatabase: it holds a
 * transaction open, and a backup rightly cannot see what is not committed.
 */
beforeEach(function (): void {
    Storage::fake('backups');
    config(['backup.key' => BackupCipher::newKey(), 'backup.folders' => []]);

    foreach (['finishing_bk_from', 'finishing_bk_to'] as $database) {
        DB::statement("DROP DATABASE IF EXISTS {$database}");
        DB::statement("CREATE DATABASE {$database} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        config(["database.connections.{$database}" => ['database' => $database] + config('database.connections.mysql')]);
    }

    config(['database.default' => 'finishing_bk_from']);

    Schema::create('people', function (Blueprint $table): void {
        $table->id();
        $table->string('name');
        $table->text('note')->nullable();
        $table->json('data')->nullable();
        $table->decimal('amount', 10, 3)->nullable();
        $table->boolean('active')->default(true);
        $table->timestamp('at')->nullable();
    });
    Schema::create('visits', function (Blueprint $table): void {
        $table->id();
        $table->foreignId('person_id')->constrained('people');
    });
    Schema::create('sessions', function (Blueprint $table): void {
        $table->string('id')->primary();
    });
});

afterEach(function (): void {
    config(['database.default' => 'mysql']);
    DB::purge('mysql');
    DB::statement('DROP DATABASE IF EXISTS finishing_bk_from');
    DB::statement('DROP DATABASE IF EXISTS finishing_bk_to');
});

it('restores every value exactly as it was', function (): void {
    DB::table('people')->insert([
        ['name' => "منى O'Brien \\ \"x\"", 'note' => "سطر أول\nسطر; ثانٍ\r\n--", 'data' => '{"ar":"قيمة","n":[1,2]}', 'amount' => '12.345', 'active' => false, 'at' => '2026-01-02 03:04:05'],
        ['name' => '😀', 'note' => null, 'data' => null, 'amount' => null, 'active' => true, 'at' => null],
        ['name' => '', 'note' => '', 'data' => null, 'amount' => '0', 'active' => true, 'at' => null],
    ]);
    DB::table('people')->insert(array_map(static fn (int $i): array => ['name' => "n{$i}"], range(1, 450)));
    DB::table('visits')->insert(['person_id' => 1]);
    DB::table('sessions')->insert(['id' => 'secret-session']);

    $done = app(RunBackup::class)->handle();
    app(RestoreBackup::class)->handle($done['name'], 'finishing_bk_to');

    $rows = static fn (string $connection, string $table): array => DB::connection($connection)->table($table)->orderBy('id')->get()->map(static fn ($row): array => (array) $row)->all();

    expect($done['tables'])->toBe(3)
        ->and($rows('finishing_bk_to', 'people'))->toBe($rows('finishing_bk_from', 'people'))
        ->and($rows('finishing_bk_to', 'people'))->toHaveCount(453)
        ->and($rows('finishing_bk_to', 'visits'))->toHaveCount(1)
        // The table comes back; who was signed in does not.
        ->and($rows('finishing_bk_to', 'sessions'))->toBe([]);
});

it('stores nothing readable, and leaves no plain copy behind', function (): void {
    DB::table('people')->insert(['name' => 'FINDME']);
    $done = app(RunBackup::class)->handle();

    $sealed = (string) Storage::disk('backups')->get($done['name']);

    expect($sealed)->not->toContain('FINDME');
    expect($sealed)->not->toStartWith("\x1f\x8b");
    expect(File::glob(storage_path('framework/cache/backup-*')))->toBe([]);
});

it('refuses a damaged backup or the wrong key before touching anything', function (string $how): void {
    DB::table('people')->insert(['name' => 'old']);
    $done = app(RunBackup::class)->handle();
    $sealed = (string) Storage::disk('backups')->get($done['name']);

    match ($how) {
        'cut short' => Storage::disk('backups')->put($done['name'], substr($sealed, 0, -20)),
        'altered' => Storage::disk('backups')->put($done['name'], substr_replace($sealed, 'xx', 60, 2)),
        default => config(['backup.key' => BackupCipher::newKey()]),
    };

    DB::connection('finishing_bk_to')->statement('CREATE TABLE people (id int)');

    expect(fn () => app(RestoreBackup::class)->handle($done['name'], 'finishing_bk_to'))->toThrow(RuntimeException::class);
    expect(Schema::connection('finishing_bk_to')->hasTable('people'))->toBeTrue();
})->with(['cut short', 'altered', 'wrong key']);

it('will not run without a key', function (): void {
    config(['backup.key' => null]);

    expect(fn () => app(RunBackup::class)->handle())->toThrow(RuntimeException::class, 'BACKUP_KEY');
});

it('will not restore over the live database by accident', function (): void {
    app(RunBackup::class)->handle();

    expect(Artisan::call('backup:restore', ['--into' => 'finishing_bk_from']))->toBe(1)
        ->and(Artisan::output())->toContain('live database')
        ->and(Artisan::call('backup:restore'))->toBe(1)
        ->and(Artisan::call('backup:restore', ['--into' => 'finishing_bk_to']))->toBe(0);
});

it('keeps two weeks, then the first of each month', function (): void {
    foreach (['2026-03-01', '2026-08-01', '2026-08-15', '2026-11-02', '2026-11-20', '2026-12-20'] as $day) {
        Storage::disk('backups')->put("database/{$day}_020000.sql.gz.enc", 'x');
    }
    travelTo('2026-12-24 02:00:00');

    app(RunBackup::class)->handle();

    $left = array_map(static fn (string $name): string => substr(basename($name), 0, 10), app(BackupStore::class)->names('database'));
    expect($left)->toBe(['2026-08-01', '2026-11-02', '2026-12-20', '2026-12-24']);
});

it('stores each uploaded file once and can put it back', function (): void {
    config(['backup.folders' => ['private/bk-test'], 'backup.skip' => ['private/bk-test/tmp']]);
    File::ensureDirectoryExists(storage_path('app/private/bk-test/tmp'));
    File::put(storage_path('app/private/bk-test/plan.jpg'), 'image bytes');
    File::put(storage_path('app/private/bk-test/tmp/x'), 'skip me');
    $to = storage_path('framework/testing/restored');

    try {
        expect(app(RunBackup::class)->handle()['files'])->toBe(1)
            ->and(app(RunBackup::class)->handle()['files'])->toBe(0)
            ->and(app(RestoreBackup::class)->files($to))->toBe(1)
            ->and(File::get($to.'/private/bk-test/plan.jpg'))->toBe('image bytes');
    } finally {
        File::deleteDirectory(storage_path('app/private/bk-test'));
        File::deleteDirectory($to);
    }
});
