<?php

declare(strict_types=1);

namespace App\Filament\Portal\Auth;

use Filament\Actions\Action;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Facades\Filament;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\TextInput;
use Filament\Pages\SimplePage;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Schema;
use Finishing\Crm\Rules\EgyptianMobile;
use Finishing\Identity\Actions\SendCustomerLoginCode;
use Finishing\Identity\Actions\VerifyCustomerLoginCode;
use Finishing\Identity\Exceptions\LoginCodeRefused;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;

/**
 * Sign-in for customers: a phone number, then the code we send.
 *
 * The second step appears for any number, known or not.
 *
 * @property-read Schema $form
 */
class Login extends SimplePage
{
    /** @var array<string, mixed>|null */
    public ?array $data = [];

    #[Locked]
    public ?string $phone = null;

    public function mount(): void
    {
        if (Filament::auth()->check()) {
            $this->redirect(Filament::getUrl() ?? '/portal');
        }

        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            TextInput::make('phone')
                ->label(__('portal.login.phone'))
                ->tel()
                // Digits typed on an Arabic keyboard are digits.
                ->telRegex('/^[\d\s()+.\-٠-٩۰-۹]+$/u')
                ->rule(new EgyptianMobile)
                ->required()
                ->autofocus()
                ->autocomplete('tel')
                ->extraInputAttributes(['dir' => 'ltr'])
                ->visible(fn (): bool => $this->phone === null),
            TextInput::make('code')
                ->label(__('portal.login.code'))
                ->required()
                ->autocomplete('one-time-code')
                // autofocus only works as a page loads, and this arrives later.
                ->extraInputAttributes(['dir' => 'ltr', 'inputmode' => 'numeric', 'maxlength' => 6, 'x-init' => '$nextTick(() => $el.focus())'])
                ->visible(fn (): bool => $this->phone !== null),
            Checkbox::make('remember')
                ->label(__('portal.login.remember'))
                ->visible(fn (): bool => $this->phone !== null),
        ]);
    }

    public function submit(SendCustomerLoginCode $send, VerifyCustomerLoginCode $verify): ?LoginResponse
    {
        /** @var array{phone?: string, code?: string, remember?: bool} $data */
        $data = $this->form->getState();

        if ($this->phone === null) {
            $phone = EgyptianMobile::normalise((string) ($data['phone'] ?? ''));
            $this->attempt('phone', fn () => $send->handle($phone, (string) request()->ip()));
            $this->phone = $phone;

            return null;
        }

        $customer = $this->attempt('code', fn () => $verify->handle(
            (string) $this->phone,
            EgyptianMobile::digits((string) ($data['code'] ?? '')),
            (string) request()->ip(),
        ));

        Filament::auth()->login($customer, (bool) ($data['remember'] ?? false));
        session()->regenerate();

        return app(LoginResponse::class);
    }

    public function resend(SendCustomerLoginCode $send): void
    {
        if ($this->phone === null) {
            return;
        }

        $this->attempt('code', fn () => $send->handle((string) $this->phone, (string) request()->ip()));
        $this->data['code'] = null;
        $this->resetErrorBag();
    }

    public function startOver(): void
    {
        $this->phone = null;
        $this->resetErrorBag();
        $this->form->fill();
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('submit')
                ->footer([
                    Actions::make([
                        Action::make('submit')
                            ->label(fn (): string => (string) ($this->phone === null ? __('portal.login.send') : __('portal.login.enter')))
                            ->submit('submit'),
                    ])->fullWidth(),
                    Actions::make([
                        Action::make('resend')->label(__('portal.login.resend'))->link()->action('resend'),
                        Action::make('startOver')->label(__('portal.login.startOver'))->link()->color('gray')->action('startOver'),
                    ])->visible(fn (): bool => $this->phone !== null),
                ]),
        ]);
    }

    public function getTitle(): string|Htmlable
    {
        return (string) __('portal.login.title');
    }

    public function getHeading(): string|Htmlable
    {
        return (string) ($this->phone === null ? __('portal.login.title') : __('portal.login.codeTitle'));
    }

    public function getSubheading(): string|Htmlable
    {
        return (string) ($this->phone === null
            ? __('portal.login.intro')
            : __('portal.login.sent', ['phone' => $this->phone, 'minutes' => SendCustomerLoginCode::MINUTES]));
    }

    /**
     * @template T
     *
     * @param  callable(): T  $try
     * @return T
     */
    private function attempt(string $field, callable $try): mixed
    {
        try {
            return $try();
        } catch (LoginCodeRefused $refused) {
            throw ValidationException::withMessages(['data.'.$field => (string) ($refused->retryAfter === null
                ? __('portal.login.wrong')
                : __('portal.login.wait', ['minutes' => (int) ceil($refused->retryAfter / 60)]))]);
        }
    }
}
