<?php

declare(strict_types=1);

use Finishing\Core\Enums\PanelFeature;
use Finishing\Identity\Actions\ChangeCustomerEmail;
use Finishing\Identity\Exceptions\CustomerEmailTaken;
use Finishing\Identity\Models\Customer;
use Finishing\Identity\Models\CustomerLoginCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Laravel\Pennant\Feature;

use function Pest\Laravel\get;

uses(RefreshDatabase::class);

it('corrects the address, and takes back what the old one gave', function (): void {
    $customer = Customer::factory()->create(['email' => 'old@example.test', 'remember_token' => 'kept']);
    CustomerLoginCode::query()->create(['customer_id' => $customer->id, 'code_hash' => 'x', 'expires_at' => now()->addMinutes(5)]);

    app(ChangeCustomerEmail::class)->handle($customer, ' New@Example.test ');

    $customer->refresh();
    expect($customer->email)->toBe('new@example.test')
        ->and($customer->getAttribute('email_verified_at'))->toBeNull()
        ->and($customer->getRememberToken())->not->toBe('kept')
        ->and(CustomerLoginCode::query()->count())->toBe(0);
    expect((string) DB::table('activity_log')->where('event', 'customer.email_changed')->value('properties'))->not->toContain('example.test');

    app(ChangeCustomerEmail::class)->handle($customer, 'NEW@example.test');
    expect(DB::table('activity_log')->where('event', 'customer.email_changed')->count())->toBe(1);
});

it('refuses an address that is another customer\'s, deleted or not', function (): void {
    Customer::factory()->create(['email' => 'taken@example.test'])->delete();
    $customer = Customer::factory()->create(['email' => null]);

    expect(fn () => app(ChangeCustomerEmail::class)->handle($customer, 'Taken@example.test'))->toThrow(CustomerEmailTaken::class)
        ->and($customer->email)->toBeNull()
        ->and(fn () => app(ChangeCustomerEmail::class)->handle($customer, 'nonsense'))->toThrow(InvalidArgumentException::class);
});

it('puts out whoever was signed in through the old address', function (): void {
    Feature::for(null)->activate(PanelFeature::ClientPortal->value);
    $customer = Customer::factory()->create(['email' => 'old@example.test']);
    auth('customer')->login($customer);
    get('/portal/projects')->assertOk();

    app(ChangeCustomerEmail::class)->handle(Customer::query()->findOrFail($customer->id), 'new@example.test');
    // As the next request would: from the session, not from memory.
    Auth::forgetGuards();
    get('/portal/projects')->assertRedirect('/portal/login');
    get('/portal/login')->assertOk();

    auth('customer')->login($customer->refresh());
    get('/portal/projects')->assertOk();
});
