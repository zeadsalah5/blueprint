<?php

declare(strict_types=1);

use Finishing\Content\Filament\Resources\Pages\CreatePost;
use Finishing\Content\Filament\Resources\Pages\EditPost;
use Finishing\Content\Filament\Resources\Pages\ListPosts;
use Finishing\Content\Models\Author;
use Finishing\Content\Models\Post;
use Finishing\Content\Models\PostCategory;
use Finishing\Core\Enums\PublishStatus;
use Finishing\Core\Settings\CompanySettings;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Role::findOrCreate(StaffRole::ContentEditor->value, 'web');
    actingAs(User::factory()->role(StaffRole::ContentEditor)->create());
});

/**
 * @param  array<string, mixed>  $attributes
 */
function draftPost(array $attributes = []): Post
{
    return Post::factory()->create([
        'slug' => 'flat-cost', 'title' => ['ar' => 'تكلفة الشقة', 'en' => 'Flat cost'],
        'status' => PublishStatus::Draft, 'published_at' => null, 'author_id' => null, ...$attributes,
    ]);
}

it('publishes from the status select, into the blog and a sitemap already cached', function (): void {
    $post = draftPost();

    get('/blog/flat-cost')->assertNotFound();
    get('/blog')->assertDontSee('/blog/flat-cost');
    get('/sitemap-posts.xml')->assertDontSee('/blog/flat-cost');

    Livewire::test(EditPost::class, ['record' => $post->getRouteKey()])
        ->fillForm(['status' => PublishStatus::Published->value])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($post->refresh()->isPublished())->toBeTrue();
    get('/blog/flat-cost')->assertOk();
    get('/blog')->assertSee('/blog/flat-cost');
    get('/sitemap-posts.xml')->assertSee('/blog/flat-cost');
});

it('publishes with one click, and keeps what was typed but not saved', function (): void {
    $post = draftPost();

    Livewire::test(EditPost::class, ['record' => $post->getRouteKey()])
        ->fillForm(['title' => ['ar' => 'عنوان جديد']])
        ->callAction('publish')
        ->assertNotified('نُشر المقال')
        ->assertSchemaStateSet(['status' => PublishStatus::Published->value])
        ->assertActionHidden('publish');

    expect($post->refresh()->isPublished())->toBeTrue()
        ->and($post->getTranslation('title', 'ar'))->toBe('عنوان جديد');
});

it('says why an article could not be published', function (): void {
    $post = draftPost();

    Livewire::test(EditPost::class, ['record' => $post->getRouteKey()])
        ->fillForm(['title' => ['ar' => '']])
        ->callAction('publish')
        ->assertNotified('المقال لم يُنشر');

    expect($post->refresh()->status)->toBe(PublishStatus::Draft);
});

it('says an article with a future date is scheduled, not live', function (): void {
    $post = draftPost(['published_at' => now()->addWeek()]);

    Livewire::test(EditPost::class, ['record' => $post->getRouteKey()])
        ->callAction('publish')->assertNotified('المقال مجدول');

    get('/blog/flat-cost')->assertNotFound();
});

it('takes an article down, and dates a published one whose date was cleared', function (): void {
    $post = draftPost(['status' => PublishStatus::Published, 'published_at' => now()->subDay()]);

    Livewire::test(EditPost::class, ['record' => $post->getRouteKey()])
        ->fillForm(['published_at' => null])->call('save')->assertHasNoFormErrors();

    get('/blog/flat-cost')->assertOk();

    Livewire::test(EditPost::class, ['record' => $post->getRouteKey()])
        ->fillForm(['status' => PublishStatus::Draft->value])->call('save')->assertHasNoFormErrors();

    get('/blog/flat-cost')->assertNotFound();
});

it('creates an article already published, with a typed byline', function (): void {
    Livewire::test(CreatePost::class)
        ->fillForm([
            'post_category_id' => PostCategory::factory()->create()->id,
            'byline' => 'كاتب الاختبار',
            'slug' => 'flat-cost',
            'title' => ['ar' => 'تكلفة الشقة'],
            'status' => PublishStatus::Published->value,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    get('/blog/flat-cost')->assertOk()->assertSee('كاتب الاختبار')->assertSee('"@type":"Person"', false)
        ->assertDontSee('/authors/');
    get('/blog')->assertSee('كاتب الاختبار');
    Livewire::test(ListPosts::class)->assertSee('كاتب الاختبار');
});

it('prefers the saved author to the typed name, and never calls the company a person', function (): void {
    $author = Author::factory()->create(['name' => ['ar' => 'مهندس محفوظ', 'en' => 'Saved engineer']]);
    $post = draftPost(['status' => PublishStatus::Published, 'published_at' => now()->subDay(), 'byline' => 'اسم مكتوب', 'author_id' => $author->id]);

    get('/blog/flat-cost')->assertSee('مهندس محفوظ')->assertDontSee('اسم مكتوب');

    $company = app(CompanySettings::class);
    $company->name = ['ar' => 'شركة الاختبار', 'en' => 'Test company'];
    $company->save();
    $post->update(['author_id' => null, 'byline' => 'شركة الاختبار']);

    get('/blog/flat-cost')->assertOk()->assertDontSee('"@type":"Person"', false);
});
