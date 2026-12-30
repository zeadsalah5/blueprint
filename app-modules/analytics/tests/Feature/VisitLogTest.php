<?php

declare(strict_types=1);

use Finishing\Analytics\Actions\SummariseVisits;
use Finishing\Analytics\Enums\ContactType;
use Finishing\Analytics\Enums\VisitSource;
use Finishing\Analytics\Filament\Resources\ContactClickResource;
use Finishing\Analytics\Filament\Resources\Pages\ListContactClicks;
use Finishing\Analytics\Filament\Resources\Pages\ListVisits;
use Finishing\Analytics\Filament\Resources\VisitResource;
use Finishing\Analytics\Filament\Resources\Widgets\ContactClickStats;
use Finishing\Analytics\Filament\Resources\Widgets\VisitStats;
use Finishing\Analytics\Models\ContactClick;
use Finishing\Analytics\Models\Visit;
use Finishing\Analytics\Support\VisitChannel;
use Finishing\Analytics\Support\VisitLog;
use Finishing\Analytics\Support\VisitorAgent;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Laravel\Pennant\Feature;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\travelTo;

uses(RefreshDatabase::class);

const FIREFOX = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:140.0) Gecko/20100101 Firefox/140.0';

beforeEach(function (): void {
    Feature::for(null)->activate(VisitLog::FEATURE);
});

function visitStaff(StaffRole $role): User
{
    Role::findOrCreate($role->value, 'web');

    return tap(User::factory()->create(), fn (User $user) => $user->assignRole($role->value));
}

it('writes down one page view, without its query string', function (): void {
    get('/areas?q=secret', ['User-Agent' => FIREFOX, 'Referer' => 'https://www.google.com.eg/', 'REMOTE_ADDR' => '10.1.2.3'])->assertOk();

    $visit = Visit::query()->sole();

    expect($visit->path)->toBe('/areas')
        ->and($visit->source)->toBe(VisitSource::Search)
        ->and($visit->source_name)->toBe('Google')
        ->and($visit->referrer_host)->toBe('google.com.eg')
        ->and($visit->is_bot)->toBeFalse()
        ->and($visit->agent)->toBe('Firefox')
        ->and($visit->device)->toBe('desktop')
        ->and($visit->ip)->not->toBeNull();
});

it('writes nothing while the switch is off', function (): void {
    Feature::for(null)->deactivate(VisitLog::FEATURE);

    get('/areas', ['User-Agent' => FIREFOX])->assertOk();
    post('/track/contact', ['type' => 'phone', 'path' => '/areas'], ['User-Agent' => FIREFOX])->assertNoContent();

    expect(Visit::query()->count() + ContactClick::query()->count())->toBe(0);
});

it('leaves out staff, prefetches, missing pages and private links', function (): void {
    get('/areas', ['User-Agent' => FIREFOX, 'Sec-Purpose' => 'prefetch'])->assertOk();
    get('/no-such-page', ['User-Agent' => FIREFOX])->assertNotFound();
    get('/warranty/01ARZ3NDEKTSV4RRFFQ69G5FAV', ['User-Agent' => FIREFOX]);
    actingAs(visitStaff(StaffRole::Admin))->get('/areas')->assertOk();

    expect(Visit::query()->count())->toBe(0);
});

it('still serves the page when the log cannot be written', function (): void {
    Schema::drop('visits');

    get('/areas', ['User-Agent' => FIREFOX])->assertOk();
});

it('tells a person from a program', function (?string $agent, bool $bot, bool $ai, ?string $name, ?string $device): void {
    $read = VisitorAgent::parse($agent);

    expect([$read->isBot, $read->isAiCrawler, $read->name, $read->device])->toBe([$bot, $ai, $name, $device]);
})->with([
    [FIREFOX, false, false, 'Firefox', 'desktop'],
    ['Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Mobile/15E148 Safari/604.1', false, false, 'Safari', 'mobile'],
    ['Mozilla/5.0 (Linux; Android 14; CUBOT X70) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0 Mobile Safari/537.36', false, false, 'Chrome', 'mobile'],
    ['Mozilla/5.0 (Windows NT 10.0) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0 Safari/537.36 Edg/130.0', false, false, 'Edge', 'desktop'],
    ['Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)', true, false, 'Googlebot', null],
    ['Mozilla/5.0 (Linux; Android 6.0.1) Chrome/130 Mobile Safari/537.36 (compatible; GoogleOther)', true, true, 'GoogleOther', null],
    ['Mozilla/5.0 (compatible; GPTBot/1.2; +https://openai.com/gptbot)', true, true, 'GPTBot', null],
    ['curl/8.5.0', true, false, 'curl', null],
    ['Some-Unknown-Crawler/1.0', true, false, null, null],
    ['', true, false, null, null],
    [null, true, false, null, null],
]);

it('names the channel', function (?string $referrer, array $query, VisitSource $source, ?string $name): void {
    $channel = VisitChannel::read($referrer, $query, 'www.example.com');

    expect([$channel->source, $channel->name])->toBe([$source, $name]);
})->with([
    [null, [], VisitSource::Direct, null],
    ['https://example.com/services', [], VisitSource::Internal, null],
    ['https://www.google.com/', ['gclid' => 'abc'], VisitSource::Ads, 'Google Ads'],
    [null, ['utm_source' => 'google', 'utm_medium' => 'cpc'], VisitSource::Ads, 'Google Ads'],
    [null, ['utm_source' => 'google', 'utm_medium' => 'organic'], VisitSource::Search, 'Google'],
    ['android-app://com.google.android.googlequicksearchbox/', [], VisitSource::Search, 'Google'],
    ['https://eg.search.yahoo.com/', [], VisitSource::Search, 'Yahoo'],
    ['https://mail.google.com/', [], VisitSource::Site, 'mail.google.com'],
    ['https://gemini.google.com/', [], VisitSource::Ai, 'Gemini'],
    [null, ['utm_source' => 'chatgpt.com'], VisitSource::Ai, 'ChatGPT'],
    ['https://l.facebook.com/', [], VisitSource::Social, 'Facebook'],
    [null, ['fbclid' => 'x'], VisitSource::Social, 'Facebook'],
    ['https://notfacebook.com/', [], VisitSource::Site, 'notfacebook.com'],
    ['not a url', ['utm_source' => ['array']], VisitSource::Direct, null],
]);

it('credits a call to the ad that brought the visitor', function (): void {
    get('/areas?gclid=abc', ['User-Agent' => FIREFOX])->assertOk();
    get('/services', ['User-Agent' => FIREFOX, 'Referer' => url('/areas')])->assertOk();
    post('/track/contact', ['type' => 'phone', 'path' => '/services?x=1'], ['User-Agent' => FIREFOX])->assertNoContent();

    $click = ContactClick::query()->sole();

    expect($click->type)->toBe(ContactType::Phone)
        ->and($click->path)->toBe('/services')
        ->and($click->source)->toBe(VisitSource::Ads);
});

it('refuses a click it does not know, and ignores one from a bot', function (): void {
    post('/track/contact', ['type' => 'fax', 'path' => '/'], ['User-Agent' => FIREFOX])->assertInvalid('type');
    post('/track/contact', ['type' => 'phone', 'path' => '/'], ['User-Agent' => 'curl/8'])->assertNoContent();

    expect(ContactClick::query()->count())->toBe(0);
});

it('adds the week up by Cairo days, and channels by people', function (): void {
    // 00:30 in Cairo on the 30th is still the 29th in UTC.
    travelTo('2026-12-29 22:30:00');
    Visit::factory()->count(2)->create(['ip' => '1.1.1.1', 'source' => VisitSource::Search]);
    Visit::factory()->bot()->create(['ip' => '2.2.2.2', 'source' => VisitSource::Search]);
    Visit::factory()->bot('GPTBot')->create(['ip' => '2.2.2.2', 'source' => VisitSource::AiCrawler]);
    Visit::factory()->create(['created_at' => '2026-12-29 21:59:00', 'source' => VisitSource::Ads]);
    Visit::factory()->create(['created_at' => '2026-12-23 21:59:00', 'source' => VisitSource::Ads]);
    ContactClick::query()->create(['type' => 'phone', 'path' => '/', 'source' => 'ads']);
    ContactClick::query()->create(['type' => 'whatsapp', 'path' => '/', 'source' => 'direct']);

    $sum = app(SummariseVisits::class)->handle();

    expect($sum->daily)->toBe([0, 0, 0, 0, 0, 1, 4])
        ->and($sum->today())->toBe(4)
        ->and($sum->botsToday)->toBe(2)
        ->and($sum->addressesToday)->toBe(2)
        ->and($sum->peopleFrom(VisitSource::Search))->toBe(2)
        ->and($sum->peopleFrom(VisitSource::Ads))->toBe(1)
        ->and($sum->aiCrawls)->toBe(1)
        ->and($sum->clicksToday(ContactType::Phone))->toBe(1)
        ->and($sum->clicksThisWeek(ContactType::Whatsapp))->toBe(1)
        ->and($sum->adClicks)->toBe(['phone' => 1]);
});

it('adds up an empty log', function (): void {
    $sum = app(SummariseVisits::class)->handle();

    expect([$sum->today(), $sum->botsToday, $sum->addressesToday, $sum->clicksToday(ContactType::Phone)])->toBe([0, 0, 0, 0]);
});

it('shows, filters and groups the visits', function (): void {
    $person = Visit::factory()->create(['ip' => '1.1.1.1']);
    $bot = Visit::factory()->bot()->create(['ip' => '2.2.2.2']);
    $old = Visit::factory()->create(['created_at' => now()->subDays(40)]);

    actingAs(visitStaff(StaffRole::SeoManager));

    Livewire::test(ListVisits::class)->assertOk()
        ->assertCanSeeTableRecords([$person, $bot])->assertCanNotSeeTableRecords([$old])
        ->filterTable('is_bot', false)->assertCanSeeTableRecords([$person])->assertCanNotSeeTableRecords([$bot])
        ->resetTableFilters()->filterTable('period', '90')->assertCanSeeTableRecords([$old])
        ->searchTable('2.2.2.2')->assertCanSeeTableRecords([$bot])->assertCanNotSeeTableRecords([$person]);

    foreach (['source', 'is_bot', 'path', 'ip'] as $group) {
        Livewire::test(ListVisits::class)->set('tableGrouping', $group.':asc')->assertOk();
    }

    Livewire::test(VisitStats::class)->assertSee('بشر: 1 · بوت: 1');
    Livewire::test(ContactClickStats::class)->assertOk();
});

it('lists the calls and the messages', function (): void {
    $call = ContactClick::query()->create(['type' => 'phone', 'path' => '/services', 'source' => 'ads']);
    $chat = ContactClick::query()->create(['type' => 'whatsapp', 'path' => '/areas', 'source' => 'search']);

    actingAs(visitStaff(StaffRole::SeoManager));

    Livewire::test(ListContactClicks::class)->assertCanSeeTableRecords([$call, $chat])
        ->filterTable('type', 'phone')->assertCanSeeTableRecords([$call])->assertCanNotSeeTableRecords([$chat]);
});

it('is open to those who answer for measurement, and only while it is on', function (): void {
    actingAs(visitStaff(StaffRole::SalesAgent));
    get(VisitResource::getUrl(panel: 'admin'))->assertForbidden();
    get(ContactClickResource::getUrl(panel: 'admin'))->assertForbidden();

    // The panel signs out a session that changes hands.
    session()->flush();
    actingAs(visitStaff(StaffRole::Admin));
    get(VisitResource::getUrl(panel: 'admin'))->assertOk();

    Feature::for(null)->deactivate(VisitLog::FEATURE);
    get(VisitResource::getUrl(panel: 'admin'))->assertForbidden();
});

it('forgets both after ninety days', function (): void {
    Visit::factory()->create(['created_at' => now()->subDays(91)]);
    $kept = Visit::factory()->create(['created_at' => now()->subDays(89)]);
    ContactClick::query()->forceCreate(['type' => 'phone', 'path' => '/', 'source' => 'direct', 'created_at' => now()->subDays(91)]);

    expect(Artisan::call('analytics:prune-visits'))->toBe(0);

    expect(Visit::query()->pluck('id')->all())->toBe([$kept->id])->and(ContactClick::query()->count())->toBe(0);
});
