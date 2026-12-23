<?php

declare(strict_types=1);

use Finishing\Core\Contracts\FileScanner;
use Finishing\Core\Contracts\FileScanResult;
use Finishing\Crm\Actions\StoreDraftFile;
use Finishing\Crm\Actions\SubmitLead;
use Finishing\Crm\Data\LeadFileDraft;
use Finishing\Crm\Data\LeadSubmission;
use Finishing\Crm\Enums\LeadSource;
use Finishing\Crm\Exceptions\RejectedUpload;
use Finishing\Crm\Filament\RelationManagers\AttachmentsRelationManager;
use Finishing\Crm\Filament\Resources\Pages\EditLead;
use Finishing\Crm\Livewire\QuoteWizard;
use Finishing\Crm\Models\Lead;
use Finishing\Crm\Settings\QuoteFormSettings;
use Finishing\Crm\Support\DraftFiles;
use Finishing\Crm\Support\LeadTimeline;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    foreach (StaffRole::cases() as $role) {
        Role::findOrCreate($role->value, 'web');
    }

    Storage::fake('local');
    uploads(true);
});

/** @param  list<string>  $types */
function uploads(bool $on, array $types = ['jpg', 'png', 'webp']): void
{
    $settings = app(QuoteFormSettings::class);
    $settings->uploads_enabled = $on;
    $settings->upload_extensions = $types;
    $settings->save();
}

/** A file on disk holding exactly these bytes. */
function bytes(string $content): string
{
    $path = (string) tempnam(sys_get_temp_dir(), 'upl');
    file_put_contents($path, $content);

    return $path;
}

function photo(int $width = 40, int $height = 30): string
{
    // Held in a variable: the temporary file is deleted with its object.
    $file = UploadedFile::fake()->image('p.jpg', $width, $height);

    return (string) $file->getContent();
}

function draftFile(string $name = 'plan.jpg'): LeadFileDraft
{
    return app(StoreDraftFile::class)->handle(bytes(photo()), $name);
}

it('judges a file by its bytes, not its name', function (): void {
    app(StoreDraftFile::class)->handle(bytes('<?php echo 1;'), 'photo.jpg');
})->throws(RejectedUpload::class, 'badType');

it('drops anything hidden after the image data', function (): void {
    $draft = app(StoreDraftFile::class)->handle(bytes(photo().'<?php system("x"); ?>'), 'photo.jpg');

    expect((string) DraftFiles::disk()->get(DraftFiles::path($draft)))->not->toContain('<?php');
});

it('shrinks a large photo', function (): void {
    $draft = app(StoreDraftFile::class)->handle(bytes(photo(3000, 1500)), 'photo.jpg');

    expect(getimagesize(DraftFiles::disk()->path(DraftFiles::path($draft)))[0] ?? 0)->toBe(2400);
});

it('refuses an image that claims impossible dimensions', function (): void {
    // A valid PNG header for 30000 x 30000 pixels, in a few dozen bytes.
    $header = 'IHDR'.pack('NNCCCCC', 30000, 30000, 8, 2, 0, 0, 0);
    $png = "\x89PNG\r\n\x1a\n".pack('N', 13).$header.pack('N', crc32($header));

    app(StoreDraftFile::class)->handle(bytes($png), 'bomb.png');
})->throws(RejectedUpload::class, 'dimensions');

it('takes a pdf only when the owner allows it', function (): void {
    $pdf = bytes("%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF");

    expect(fn () => app(StoreDraftFile::class)->handle($pdf, 'plan.pdf'))->toThrow(RejectedUpload::class, 'badType');

    uploads(true, ['pdf']);

    expect(app(StoreDraftFile::class)->handle($pdf, 'plan.pdf')->extension)->toBe('pdf');
});

it('refuses a file the scanner calls infected', function (): void {
    app()->bind(FileScanner::class, fn (): FileScanner => new class implements FileScanner
    {
        public function scan(string $path): FileScanResult
        {
            return FileScanResult::Infected;
        }

        public function isAvailable(): bool
        {
            return true;
        }
    });

    expect(fn () => draftFile())->toThrow(RejectedUpload::class, 'infected')
        ->and(DraftFiles::disk()->files(DraftFiles::DIRECTORY))->toBe([]);
});

it('never lets a file name choose a path', function (): void {
    $draft = draftFile('../../public/<b>shell</b>.php');

    expect($draft->name)->toEndWith('.jpg');
    expect($draft->name)->not->toContain('/');
    expect($draft->name)->not->toContain('<');
    expect(DraftFiles::path($draft))->toBe('lead-drafts/'.$draft->id.'.jpg');
});

it('keeps chosen files across a refresh and removes them on request', function (): void {
    Livewire::test(QuoteWizard::class)
        ->set('upload', UploadedFile::fake()->image('kitchen.jpg'))
        ->assertHasNoErrors();

    $files = (new QuoteWizard)->files();
    expect($files)->toHaveCount(1)->and($files[0]->name)->toBe('kitchen.jpg');

    Livewire::test(QuoteWizard::class)->call('removeFile', $files[0]->id);

    expect((new QuoteWizard)->files())->toBe([])
        ->and(DraftFiles::disk()->files(DraftFiles::DIRECTORY))->toBe([]);
});

it('still names a refused file after the next one succeeds', function (): void {
    $wizard = Livewire::test(QuoteWizard::class)
        ->set('upload', UploadedFile::fake()->createWithContent('notes.jpg', 'plain text'))
        ->set('upload', UploadedFile::fake()->image('good.jpg'));

    expect($wizard->errors()->first('upload'))->toStartWith('notes.jpg')
        ->and((new QuoteWizard)->files())->toHaveCount(1);
});

it('refuses a file over the limit', function (): void {
    $settings = app(QuoteFormSettings::class);
    $settings->upload_max_kb = 1;
    $settings->save();

    Livewire::test(QuoteWizard::class)
        ->set('upload', UploadedFile::fake()->create('big.jpg', 50))
        ->assertHasErrors('upload');
});

it('shows the step in both languages and closes the endpoint when off', function (): void {
    Livewire::test(QuoteWizard::class)->set('step', 5)->assertSee(__('quote.file.drop'));

    uploads(false);

    Livewire::test(QuoteWizard::class)
        ->call('_startUpload', 'upload', [['name' => 'a.jpg', 'size' => 1, 'type' => 'image/jpeg']], false)
        ->assertForbidden();
});

it('attaches the files to the lead, privately, with the scan result', function (): void {
    $draft = draftFile();

    $lead = app(SubmitLead::class)->handle(new LeadSubmission(
        name: 'Test', phone: '01012345678', source: LeadSource::Quote, files: [$draft],
    ));

    $media = $lead->getMedia(Lead::ATTACHMENTS)->sole();

    expect($media->disk)->toBe('local')
        ->and($media->name)->toBe('plan.jpg')
        ->and($media->getCustomProperty('scan'))->toBe('unchecked')
        ->and(DraftFiles::disk()->files(DraftFiles::DIRECTORY))->toBe([]);
});

it('keeps the lead when a file cannot be saved, and says so', function (): void {
    $draft = draftFile();
    DraftFiles::delete($draft);

    $lead = app(SubmitLead::class)->handle(new LeadSubmission(
        name: 'Test', phone: '01012345678', source: LeadSource::Quote, files: [$draft],
    ));

    $lines = $lead->activitiesAsSubject()->get()->map(LeadTimeline::describe(...))->implode("\n");

    expect($lead->exists)->toBeTrue()->and($lines)->toContain('plan.jpg');
});

it('deletes files from forms nobody sent', function (): void {
    $old = draftFile();
    $new = draftFile();
    touch(DraftFiles::disk()->path(DraftFiles::path($old)), now()->subDays(2)->getTimestamp());

    Artisan::call('crm:prune-draft-files');

    expect(DraftFiles::disk()->files(DraftFiles::DIRECTORY))->toBe([DraftFiles::path($new)]);
});

it('lets the responsible agent download a file and hides it from others', function (): void {
    $mine = User::factory()->role(StaffRole::SalesAgent)->create();
    $other = User::factory()->role(StaffRole::SalesAgent)->create();

    $lead = app(SubmitLead::class)->handle(new LeadSubmission(
        name: 'Test', phone: '01012345678', source: LeadSource::Quote, files: [draftFile()],
    ));
    $lead->forceFill(['assigned_to' => $mine->id])->save();

    actingAs($other);
    expect(AttachmentsRelationManager::canViewForRecord($lead, EditLead::class))->toBeFalse();

    actingAs($mine);
    Livewire::test(AttachmentsRelationManager::class, ['ownerRecord' => $lead, 'pageClass' => EditLead::class])
        ->assertSee('لم يُفحص من الفيروسات')
        ->callTableAction('download', $lead->getMedia(Lead::ATTACHMENTS)->sole())
        ->assertFileDownloaded('plan.jpg');
});
