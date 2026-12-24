<?php

declare(strict_types=1);

use App\Filament\Portal\Auth\Login;
use Filament\Facades\Filament;
use Finishing\Core\Enums\PanelFeature;
use Finishing\Identity\Actions\SendCustomerLoginCode;
use Finishing\Identity\Actions\VerifyCustomerLoginCode;
use Finishing\Identity\Exceptions\LoginCodeRefused;
use Finishing\Identity\Models\Customer;
use Finishing\Identity\Models\CustomerLoginCode;
use Finishing\Identity\Notifications\CustomerLoginCodeMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Pennant\Feature;
use Livewire\Livewire;

use function Pest\Laravel\get;
use function Pest\Laravel\travel;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Notification::fake();
    Feature::for(null)->activate(PanelFeature::ClientPortal->value);
    Filament::setCurrentPanel('portal');
    Customer::factory()->create(['phone' => '01012345678', 'email_verified_at' => null]);
});

function knownCustomer(): Customer
{
    return Customer::query()->where('phone', '01012345678')->firstOrFail();
}

/** Reads the code out of the last mail, as the customer would. */
function sentCode(): string
{
    $customer = knownCustomer();
    $mail = Notification::sent($customer, CustomerLoginCodeMail::class)->last();
    preg_match('/>(\d{6})</', (string) $mail->toMail($customer)->render(), $found);

    return $found[1] ?? '';
}

function askForCode(string $phone = '01012345678', string $ip = '1.1.1.1'): void
{
    app(SendCustomerLoginCode::class)->handle($phone, $ip);
}

function useCode(string $code, string $phone = '01012345678', string $ip = '1.1.1.1'): Customer
{
    return app(VerifyCustomerLoginCode::class)->handle($phone, $code, $ip);
}

it('signs a customer in with the code from their email, once', function (): void {
    askForCode();
    $code = sentCode();

    expect(CustomerLoginCode::sole()->code_hash)->not->toContain($code);
    expect(useCode($code)->id)->toBe(knownCustomer()->id);
    expect(Customer::query()->whereNotNull('email_verified_at')->count())->toBe(1);
    expect(fn () => useCode($code))->toThrow(LoginCodeRefused::class);
});

it('refuses a code that is too old, or not the newest', function (): void {
    askForCode();
    $first = sentCode();
    askForCode();
    $second = sentCode();

    if ($first !== $second) {
        expect(fn () => useCode($first))->toThrow(LoginCodeRefused::class);
    }

    travel(11)->minutes();
    expect(fn () => useCode($second))->toThrow(LoginCodeRefused::class);
});

it('stops taking guesses after five wrong ones, even for the right code', function (): void {
    askForCode();
    $code = sentCode();
    $wrong = $code === '000000' ? '000001' : '000000';

    foreach (range(1, 5) as $i) {
        expect(fn () => useCode($wrong, ip: "2.2.2.{$i}"))->toThrow(LoginCodeRefused::class);
    }

    expect(CustomerLoginCode::sole()->attempts)->toBe(5)
        ->and(fn () => useCode($code))->toThrow(LoginCodeRefused::class);
});

it('treats a number it does not know exactly like one it does', function (): void {
    foreach (['01012345678', '01099999999'] as $phone) {
        foreach (range(1, 3) as $i) {
            askForCode($phone, "3.3.3.{$i}");
        }

        try {
            askForCode($phone, '3.3.3.9');
            $wait = null;
        } catch (LoginCodeRefused $refused) {
            $wait = $refused->retryAfter;
        }

        expect($wait)->toBeGreaterThan(0);
    }

    Notification::assertSentTimes(CustomerLoginCodeMail::class, 3);
});

it('sends nothing to someone switched off, or with no email', function (): void {
    Customer::factory()->inactive()->create(['phone' => '01112345678']);
    Customer::factory()->create(['phone' => '01212345678', 'email' => null]);
    askForCode('01112345678');
    askForCode('01212345678');

    Notification::assertNothingSent();
});

it('does not let a customer in who was switched off after asking', function (): void {
    askForCode();
    $code = sentCode();
    knownCustomer()->update(['is_active' => false]);

    expect(fn () => useCode($code))->toThrow(LoginCodeRefused::class);
});

it('walks through both steps on the page, with an Arabic keyboard', function (): void {
    $page = Livewire::test(Login::class)
        ->fillForm(['phone' => '٠١٠١٢٣٤٥٦٧٨'])->call('submit')->assertHasNoFormErrors()
        ->assertSet('phone', '01012345678');

    $page->fillForm(['code' => '12'])->call('submit')->assertHasErrors('data.code');
    expect(auth('customer')->check())->toBeFalse();

    $code = strtr(sentCode(), ['0' => '٠', '1' => '١', '2' => '٢', '3' => '٣', '4' => '٤', '5' => '٥', '6' => '٦', '7' => '٧', '8' => '٨', '9' => '٩']);
    $page->fillForm(['code' => $code])->call('submit')->assertHasNoErrors();

    expect(auth('customer')->user()?->is(knownCustomer()))->toBeTrue();
});

it('shows a stranger the same second step', function (): void {
    Livewire::test(Login::class)->fillForm(['phone' => '01099999999'])->call('submit')
        ->assertHasNoErrors()->assertSet('phone', '01099999999')->assertSee('01099999999');

    Livewire::test(Login::class)->fillForm(['phone' => '123'])->call('submit')->assertHasErrors('data.phone');
});

it('does not exist until the owner opens it', function (): void {
    get('/portal/login')->assertOk();
    Feature::for(null)->deactivate(PanelFeature::ClientPortal->value);
    get('/portal/login')->assertNotFound();
    get('/portal')->assertNotFound();
});
