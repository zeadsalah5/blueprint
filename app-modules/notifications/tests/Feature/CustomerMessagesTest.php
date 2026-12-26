<?php

declare(strict_types=1);

use Finishing\Core\Enums\PanelFeature;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\Customer;
use Finishing\Notifications\Actions\MarkNotificationsRead;
use Finishing\Notifications\Actions\PruneNotifications;
use Finishing\Notifications\Actions\RecordDelivery;
use Finishing\Notifications\Actions\ResetTemplate;
use Finishing\Notifications\Actions\RetryMessage;
use Finishing\Notifications\Actions\SaveTemplate;
use Finishing\Notifications\Actions\SendCustomerMessage;
use Finishing\Notifications\Actions\SetPreference;
use Finishing\Notifications\Actions\SwitchCustomerMessages;
use Finishing\Notifications\Data\MessageText;
use Finishing\Notifications\Data\OutgoingMessage;
use Finishing\Notifications\Enums\MessageKind;
use Finishing\Notifications\Enums\MessageStatus;
use Finishing\Notifications\Enums\MessageTopic;
use Finishing\Notifications\Enums\NotificationFeature;
use Finishing\Notifications\Exceptions\TemplateRefused;
use Finishing\Notifications\Filament\Pages\MessageTemplatesPage;
use Finishing\Notifications\Filament\Resources\MessageLogResource;
use Finishing\Notifications\Filament\Resources\Pages\ListMessageLogs;
use Finishing\Notifications\Livewire\PortalBell;
use Finishing\Notifications\Mail\CustomerMail;
use Finishing\Notifications\Models\CustomerNotification;
use Finishing\Notifications\Models\MessageLog;
use Finishing\Notifications\Models\NotificationTemplate;
use Finishing\Notifications\Support\MessagePreview;
use Finishing\Notifications\Support\TemplateBook;
use Finishing\Notifications\Tests\Support;
use Finishing\Projects\Tests\Support as Projects;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Laravel\Pennant\Feature;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\travelTo;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    foreach (StaffRole::cases() as $role) {
        Role::findOrCreate($role->value, 'web');
    }
});

function sending(Customer $customer, MessageKind $kind = MessageKind::PaymentRequested): ?MessageLog
{
    return app(SendCustomerMessage::class)->handle(new OutgoingMessage($kind, $customer->email,
        array_map(static fn (array $word): string => $word[1], $kind->words()), $customer->id, url('/portal/projects/x')));
}

function openList(): void
{
    Feature::for(null)->activate(PanelFeature::ClientPortal->value);
    app(SwitchCustomerMessages::class)->handle(true);
}

it('has words for every message in both languages, and renders them', function (MessageKind $kind): void {
    foreach (['ar', 'en'] as $locale) {
        $text = app(TemplateBook::class)->original($kind, $locale);
        $html = MessagePreview::html($kind, $locale, $text);
        expect($html)->toContain($locale === 'ar' ? '<p dir="rtl"' : '<p dir="ltr"');

        // The original must pass the rules an editor is held to.
        app(SaveTemplate::class)->handle($kind, $locale, $text);

        expect($text->subject)->not->toMatch('/^[a-z.]+$/i')
            ->and($text->body.$text->note)->not->toMatch('/(^|\s):[a-z]+|[a-z]+\.[a-z]+\.[a-z]+/i')
            ->and(html_entity_decode(strip_tags((string) preg_replace('/<style.*?<\/style>/s', '', $html))))->not->toContain('{');
    }
})->with(MessageKind::cases());

it('fills in the template in force and queues one email', function (): void {
    Mail::fake();
    $customer = Customer::factory()->create();
    app(SaveTemplate::class)->handle(MessageKind::PaymentRequested, 'ar', new MessageText('مطالبة {reference}', "أهلًا\n\nالمشروع {project}"));
    $log = sending($customer);
    $mail = Support::mail(MessageKind::PaymentRequested);

    expect($log?->subject)->toBe('مطالبة PR-000123')
        ->and($log?->status)->toBe(MessageStatus::Waiting)
        ->and($mail->hasTo((string) $customer->email))->toBeTrue()
        ->and($mail->render())->toContain('المشروع P-000123', '/portal/projects/x')
        // The private link is not readable in the table.
        ->and((string) DB::table('notification_logs')->value('payload'))->not->toContain('portal');

    app(ResetTemplate::class)->handle(MessageKind::PaymentRequested, 'ar');
    expect(NotificationTemplate::query()->count())->toBe(0);
});

it('refuses a template that would send nonsense', function (string $subject, string $body, string $says): void {
    expect(fn () => app(SaveTemplate::class)->handle(MessageKind::PaymentRequested, 'ar', new MessageText($subject, $body)))
        ->toThrow(TemplateRefused::class, $says);
})->with([
    'a word it does not have' => ['دفعة {reference}', 'قيمتها {amount}', '{amount}'],
    'a required one gone' => ['دفعة', 'ادفع', '{reference}'],
    'an open brace' => ['دفعة {reference}', 'أهلًا {project', 'قوس'],
]);

it('shows what people type as they typed it', function (): void {
    Mail::fake();
    $evil = '<img src=x> [link](https://evil.test) {reference}';
    app(SendCustomerMessage::class)->handle(new OutgoingMessage(MessageKind::LeadReceived, 'a@example.test', ['name' => $evil, 'reference' => "L-1\nBcc: x@evil.test"]));
    $mail = Support::mail(MessageKind::LeadReceived);

    expect($mail->render())->toContain('&lt;img src=x&gt; [link](https://evil.test) {reference}')
        ->and($mail->log->subject)->not->toContain("\n");
});

it('always sends what matters, and stops only what may be stopped', function (): void {
    Mail::fake();
    openList();
    $customer = Customer::factory()->create();
    foreach (MessageTopic::cases() as $topic) {
        app(SetPreference::class)->handle($customer, $topic, false);
    }

    expect(sending($customer, MessageKind::SiteReport))->toBeNull()
        ->and(sending($customer, MessageKind::CheckDue))->toBeNull()
        ->and(sending($customer))->not->toBeNull()
        // The portal's list has all three.
        ->and(CustomerNotification::query()->where('customer_id', $customer->id)->count())->toBe(3);

    app(SetPreference::class)->handle($customer, MessageTopic::SiteReports, true);
    expect(sending($customer, MessageKind::SiteReport))->not->toBeNull();
});

it('lists nothing while it is switched off, or while the portal is closed', function (): void {
    Mail::fake();
    $customer = Customer::factory()->create();
    app(SwitchCustomerMessages::class)->handle(true);
    sending($customer);
    app(SwitchCustomerMessages::class)->handle(false);
    Feature::for(null)->activate(PanelFeature::ClientPortal->value);
    sending($customer);

    expect(CustomerNotification::query()->count())->toBe(0)->and(MessageLog::query()->count())->toBe(2);
});

it('writes down that it left, that it failed, or that there is no mailer', function (): void {
    $customer = Customer::factory()->create();
    // The test mailer is not a real one, and the log says so.
    expect(sending($customer)?->refresh()->only('status', 'error'))->toBe(['status' => MessageStatus::Failed, 'error' => RecordDelivery::NO_MAILER]);

    Support::realMailer();
    // Counts as real, and still sends nothing.
    config(['mail.default' => 'real', 'mail.mailers.real' => ['transport' => 'failover', 'mailers' => ['array']]]);
    $log = sending($customer)?->refresh() ?? throw new RuntimeException;
    expect($log->status)->toBe(MessageStatus::Sent)->and($log->sent_at)->not->toBeNull();

    (new CustomerMail($log))->failed(new RuntimeException('Connection refused'));
    expect($log->refresh()->status)->toBe(MessageStatus::Failed)->and($log->error)->toContain('Connection refused');

    Mail::fake();
    expect(app(RetryMessage::class)->handle($log))->toBeTrue()->and(app(RetryMessage::class)->handle($log))->toBeFalse();
    expect(Support::mails())->toHaveCount(1)->and($log->refresh()->status)->toBe(MessageStatus::Waiting);
});

it('forgets messages after six months', function (): void {
    Mail::fake();
    openList();
    $customer = Customer::factory()->create();
    sending($customer);
    travelTo(now()->addDays(PruneNotifications::DAYS - 1));
    expect(app(PruneNotifications::class)->handle())->toBe(0);
    travelTo(now()->addDays(2));
    expect(app(PruneNotifications::class)->handle())->toBe(2);
});

it('shows a customer their own list, and what is new once', function (): void {
    Mail::fake();
    openList();
    [$mine, $other] = [Customer::factory()->create(), Customer::factory()->create()];
    sending($mine);
    sending($other, MessageKind::WarrantyIssued);
    actingAs($mine, 'customer');

    Livewire::test(PortalBell::class)->assertSee('1');
    get('/portal/notifications')->assertOk()->assertSee('PR-000123')->assertSee(__('notify.new'))->assertDontSee('W-000123');
    get('/portal/notifications')->assertDontSee(__('notify.new').' ·');
    expect(CustomerNotification::query()->where('customer_id', $other->id)->whereNull('read_at')->count())->toBe(1);
});

it('counts as read only what was on the screen', function (): void {
    Mail::fake();
    openList();
    $customer = Customer::factory()->create();
    sending($customer);
    $seen = (int) CustomerNotification::query()->max('id');
    sending($customer);
    app(MarkNotificationsRead::class)->handle($customer, $seen);

    expect(CustomerNotification::query()->whereNull('read_at')->count())->toBe(1);
});

it('lets a customer choose from the portal', function (): void {
    openList();
    $customer = Customer::factory()->create();
    actingAs($customer, 'customer');
    get('/portal/notifications/settings')->assertOk()->assertSee((string) $customer->email);
    post('/portal/notifications/settings', ['checks' => '1'])->assertRedirect('/portal/notifications/settings');

    expect(sending($customer, MessageKind::SiteReport))->toBeNull();
    app(SwitchCustomerMessages::class)->handle(false);
    get('/portal/notifications')->assertNotFound();
    get('/portal/notifications/settings')->assertNotFound();
});

it('stops one topic from its email, and asks first', function (): void {
    Mail::fake();
    $customer = Customer::factory()->create();
    $stop = (string) sending($customer, MessageKind::SiteReport)?->payload['stop'];

    get($stop)->assertOk()->assertSee(__('notify.stop.site_reports'));
    get(str_replace('site_reports', 'checks', $stop))->assertForbidden();
    expect(sending($customer, MessageKind::SiteReport))->not->toBeNull();
    post($stop)->assertOk();
    expect(sending($customer, MessageKind::SiteReport))->toBeNull()
        ->and(sending($customer, MessageKind::CheckDue))->not->toBeNull();
});

it('lets administrators edit the words from the panel', function (): void {
    actingAs(Projects::staff(StaffRole::Admin));
    $page = Livewire::test(MessageTemplatesPage::class)->assertOk()
        ->set('data.kind', MessageKind::PaymentDue->value)
        ->assertSet('data.subject', app(TemplateBook::class)->original(MessageKind::PaymentDue, 'ar')->subject)
        ->set('data.subject', 'النهارده ميعاد {wrong}')->call('save')->assertNotified();
    expect(NotificationTemplate::query()->count())->toBe(0);

    $page->set('data.subject', 'النهارده ميعاد {reference}')->call('save')->assertHasNoErrors();
    expect(NotificationTemplate::query()->sole()->subject)->toBe('النهارده ميعاد {reference}');
    $page->callAction('switch');
    expect(NotificationFeature::CustomerMessages->isOn())->toBeTrue();
});

it('keeps the words and the log to those who need them', function (StaffRole $role, bool $words, bool $log): void {
    actingAs(Projects::staff($role));
    expect(MessageTemplatesPage::canAccess())->toBe($words)->and(MessageLogResource::canAccess())->toBe($log);
})->with([
    [StaffRole::Admin, true, true],
    [StaffRole::SalesManager, false, true],
    [StaffRole::SalesAgent, false, false],
    [StaffRole::Finance, false, false],
]);

it('sends a failed email again from the log', function (): void {
    $log = sending(Customer::factory()->create()) ?? throw new RuntimeException;
    Mail::fake();
    actingAs(Projects::staff(StaffRole::SalesManager));
    Livewire::test(ListMessageLogs::class)->assertCanSeeTableRecords([$log])->callTableAction('retry', $log->refresh());

    expect(Support::mails())->toHaveCount(1);
});
