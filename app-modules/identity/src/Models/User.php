<?php

declare(strict_types=1);

namespace Finishing\Identity\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Finishing\Core\Concerns\HasUlid;
use Finishing\Identity\Database\Factories\UserFactory;
use Finishing\Identity\Enums\StaffRole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Spatie\Permission\Traits\HasRoles;

/**
 * A member of staff.
 *
 * Staff and customers are deliberately separate models on separate guards
 * (CLAUDE.md): a customer must never be able to reach a staff screen because
 * of a shared table or a shared session.
 *
 * @property int $id
 * @property string $ulid
 * @property string $name
 * @property string $email
 * @property string|null $phone
 * @property bool $is_active
 * @property Carbon|null $email_verified_at
 * @property Carbon|null $deleted_at
 */
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use HasRoles;
    use HasUlid;
    use Notifiable;
    use SoftDeletes;

    /** @var list<string> */
    protected $fillable = ['name', 'email', 'phone', 'password', 'is_active'];

    /** @var list<string> */
    protected $hidden = ['password', 'remember_token'];

    /**
     * spatie/laravel-permission: staff roles live on the web guard only.
     */
    protected string $guard_name = 'web';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    protected static function newFactory(): UserFactory
    {
        return UserFactory::new();
    }

    /**
     * Server-side panel gate. Filament also checks policies per resource; this
     * is the outer door, not the only lock.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $allowed = match ($panel->getId()) {
            'admin' => StaffRole::adminPanel(),
            'field' => StaffRole::fieldPanel(),
            default => [],
        };

        return $this->hasAnyRole(array_map(static fn (StaffRole $r): string => $r->value, $allowed));
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(StaffRole::SuperAdmin->value);
    }
}
