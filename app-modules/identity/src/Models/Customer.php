<?php

declare(strict_types=1);

namespace Finishing\Identity\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Finishing\Core\Concerns\HasUlid;
use Finishing\Identity\Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * A customer of the company, authenticating on the `customer` guard.
 *
 * Customers sign in by phone OTP from phase 10, so `password` stays nullable:
 * an account can exist, created from a won lead, before the customer has ever
 * set one.
 *
 * @property int $id
 * @property string $ulid
 * @property string $name
 * @property string $phone
 * @property string|null $email
 * @property bool $is_active
 */
class Customer extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory;

    use HasUlid;
    use Notifiable;
    use SoftDeletes;

    /** @var list<string> */
    protected $fillable = ['name', 'phone', 'whatsapp', 'email', 'password', 'is_active'];

    /** @var list<string> */
    protected $hidden = ['password', 'remember_token'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    protected static function newFactory(): CustomerFactory
    {
        return CustomerFactory::new();
    }

    /**
     * A customer reaches the portal and nothing else. Returning false for every
     * other panel is what keeps /admin and /field closed to them even if a
     * route or middleware is ever misconfigured.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $panel->getId() === 'portal' && $this->is_active;
    }
}
