<?php

declare(strict_types=1);

use Finishing\Analytics\Settings\AnalyticsSettings;
use Finishing\Content\Actions\PublishPage;
use Finishing\Content\Database\Seeders\PageSeeder;
use Finishing\Content\Enums\BlockType;
use Finishing\Content\Enums\PageKey;
use Finishing\Content\Filament\Resources\Pages\EditPage;
use Finishing\Content\Models\Author;
use Finishing\Content\Models\Page;
use Finishing\Content\Models\Post;
use Finishing\Core\Settings\CompanySettings;
use Finishing\Crm\Enums\LeadSource;
use Finishing\Crm\Models\Lead;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Finishing\Seo\Actions\AllowIndexing;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\seed;

beforeEach(function (): void {
    Cache::flush();
    seed(PageSeeder::class);
});

function fixedPage(PageKey $key): Page
{
    return Page::query()->where('key', $key)->sole();
}

/** @return list<array<string, mixed>> */
function paragraph(string $ar, ?string $en = null): array
{
    return [['type' => BlockType::Paragraph->value, 'data' => ['text' => ['ar' => $ar, 'en' => $en]]]];
}

it('hides a page until it is published', function (): void {
    foreach (PageKey::cases() as $key) {
        get('/'.$key->value)->assertNotFound();
    }

    get('/')->assertDontSee('/privacy"', false);
});

it('will not publish an empty page, or a legal draft with a gap in it', function (): void {
    expect(fn () => app(PublishPage::class)->handle(fixedPage(PageKey::About)))->toThrow(InvalidArgumentException::class, 'empty');
    expect(fn () => app(PublishPage::class)->handle(fixedPage(PageKey::Privacy)))->toThrow(InvalidArgumentException::class, 'unfinished');
    expect(fn () => app(PublishPage::class)->handle(fixedPage(PageKey::Terms)))->toThrow(InvalidArgumentException::class, 'unfinished');
});

it('shows a published page, links to it and lists it in the sitemap', function (): void {
    $page = fixedPage(PageKey::Privacy);
    $page->update(['body' => paragraph('نحفظ بياناتك.', 'We keep your data.')]);
    app(PublishPage::class)->handle($page);

    $html = get('/privacy')->assertOk()->assertSee('نحفظ بياناتك.')->content();
    expect(substr_count($html, '<h1'))->toBe(1);

    get('/en/privacy')->assertOk()->assertSee('We keep your data.');
    // In the footer, and beside the consent box.
    expect(substr_count(get('/contact')->content(), '/privacy"'))->toBe(2);
    expect(get('/sitemap-company.xml')->assertOk()->content())->toContain('/privacy');
    expect(get('/sitemap.xml')->content())->toContain('sitemap-company.xml');
});

it('does not serve arabic text at the english address', function (): void {
    $page = fixedPage(PageKey::About);
    $page->update(['title' => ['ar' => 'من نحن'], 'body' => paragraph('نص حقيقي.')]);
    app(PublishPage::class)->handle($page);

    get('/about')->assertOk();
    get('/en/about')->assertNotFound();
});

it('seeds drafts once and never overwrites an edit', function (): void {
    fixedPage(PageKey::About)->update(['body' => paragraph('كتبه المحرر.')]);
    seed(PageSeeder::class);

    expect(Page::query()->count())->toBe(3)
        ->and(json_encode(fixedPage(PageKey::About)->body, JSON_UNESCAPED_UNICODE))->toContain('كتبه المحرر.');
});

it('publishes from the panel', function (): void {
    foreach (StaffRole::cases() as $role) {
        Role::findOrCreate($role->value, 'web');
    }
    actingAs(User::factory()->role(StaffRole::ContentEditor)->create());

    $page = fixedPage(PageKey::About);
    Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])->callAction('publish');
    expect($page->refresh()->isPublished())->toBeFalse();

    $page->update(['body' => paragraph('نص حقيقي.')]);
    Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])->callAction('publish');
    expect($page->refresh()->isPublished())->toBeTrue();
});

it('shows only the ways to reach the company that exist', function (): void {
    get('/contact')->assertOk()->assertDontSee('data-event="click_email"', false);

    $company = app(CompanySettings::class);
    $company->emails = ['hello@example.test'];
    $company->save();

    get('/en/contact')->assertOk()->assertSee('mailto:hello@example.test', false);
});

it('turns a message into a lead from the contact page', function (): void {
    post('/leads', [
        'form' => 'contact', 'name' => 'منى أحمد', 'phone' => '01012345678', 'consent' => '1',
        'subject' => 'maintenance', 'message' => 'عندي تسريب في الحمام ومحتاج حد يعاينه.',
    ])->assertRedirect()->assertSessionHasNoErrors();

    $lead = Lead::query()->sole();
    expect($lead->source)->toBe(LeadSource::Contact)
        ->and($lead->details)->toContain('صيانة')->toContain('تسريب');
});

it('shows a contact error on the contact form, in arabic, with what was typed', function (): void {
    $this->from('/contact')
        ->post('/leads', ['form' => 'contact', 'name' => 'منى أحمد', 'phone' => '01012345678', 'message' => 'قصير'])
        ->assertRedirect('/contact#form');

    get('/contact')
        ->assertSee('منى أحمد')
        ->assertSee('id="contact-message-error"', false)
        ->assertSee('أدخل الموضوع.')
        ->assertSee('الرسالة: 10 أحرف على الأقل.')
        ->assertDontSee('field is required');

    expect(Lead::query()->count())->toBe(0);
});

it('has an arabic message for every rule the forms use', function (string $rule): void {
    $line = __('validation.'.$rule, [], 'ar');
    $text = is_array($line) ? implode(' ', $line) : $line;

    expect($text)->toMatch('/\p{Arabic}/u');
})->with([
    'accepted', 'after', 'array', 'boolean', 'date', 'email', 'file', 'image', 'in', 'integer', 'max', 'min',
    'numeric', 'prohibited', 'regex', 'required', 'string', 'unique', 'uploaded', 'url', 'password',
]);

it('gives an author a page, indexed only once they have published', function (): void {
    app(AllowIndexing::class)->handle(true);
    $author = Author::factory()->create(['slug' => 'eng-mona', 'is_active' => true]);

    get('/authors/eng-mona')->assertOk()->assertSee('noindex', false)->assertSee('"@type":"ProfilePage"', false);

    $post = Post::factory()->published()->create(['author_id' => $author->id]);

    get('/authors/eng-mona')->assertOk()->assertDontSee('content="noindex', false)->assertSee($post->title);
    get('/blog/'.$post->slug)->assertSee('/authors/eng-mona', false);

    $author->update(['is_active' => false]);
    get('/authors/eng-mona')->assertNotFound();
    get('/blog/'.$post->slug)->assertOk()->assertDontSee('/authors/eng-mona', false);
});

it('answers a missing address in the language it was asked in', function (): void {
    get('/no-such-page')->assertNotFound()->assertSee(__('error.404.t', [], 'ar'))->assertSee('dir="rtl"', false);
    get('/en/no-such-page')->assertNotFound()->assertSee(__('error.404.t', [], 'en'))->assertSee('dir="ltr"', false)
        ->assertSee(__('nServices', [], 'en'))->assertDontSee(__('nServices', [], 'ar'));
});

it('shows the 500 page even when the settings cannot be read', function (): void {
    config(['app.debug' => false]);
    Route::get('/_boom', static function (): never {
        throw new RuntimeException('secret detail');
    });
    app()->bind(AnalyticsSettings::class, static fn () => throw new RuntimeException('database is down'));

    get('/_boom')->assertStatus(500)->assertSee(__('error.500.t', [], 'ar'))->assertDontSee('secret detail');
});

it('leads every quote button somewhere that exists', function (string $path): void {
    $html = get($path)->assertOk()->content();
    preg_match_all('/href="#([a-z][\w-]*)"/', $html, $links);

    foreach (array_unique($links[1]) as $id) {
        expect([$path, $id, str_contains($html, 'id="'.$id.'"')])->toBe([$path, $id, true]);
    }
})->with(['/', '/services', '/areas', '/projects', '/blog', '/quote', '/contact', '/search']);

it('keeps the empty blog and projects out of the menu and the sitemap', function (): void {
    $home = get('/')->assertOk()->content();
    expect($home)->not->toContain('href="'.url('/blog').'"')->not->toContain('href="'.url('/projects').'"');

    expect(get('/sitemap-pages.xml')->content())->not->toContain('/blog')->not->toContain('/projects');
    expect(get('/sitemap.xml')->content())->not->toContain('posts')->not->toContain('projects');

    Post::factory()->published()->create(['slug' => 'a-guide']);
    Cache::flush();
    // What a new request starts with.
    app()->forgetScopedInstances();

    expect(get('/sitemap-pages.xml')->content())->toContain('/blog')
        ->and(get('/sitemap.xml')->content())->toContain('posts');
});
