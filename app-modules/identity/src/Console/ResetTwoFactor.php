<?php

declare(strict_types=1);

namespace Finishing\Identity\Console;

use Finishing\Identity\Models\User;
use Illuminate\Console\Command;

/**
 * For someone who lost both the phone and the recovery codes.
 *
 * A command and not a button: whoever can clear a second factor can take over
 * the account, so it asks for access to the server.
 */
final class ResetTwoFactor extends Command
{
    protected $signature = 'staff:reset-2fa {email}';

    protected $description = 'Clear two-step sign-in for one member of staff';

    public function handle(): int
    {
        $user = User::query()->where('email', $this->argument('email'))->first();

        if ($user === null) {
            $this->error('No member of staff has that email.');

            return self::FAILURE;
        }

        $user->saveAppAuthenticationSecret(null);
        $user->saveAppAuthenticationRecoveryCodes(null);

        activity()->performedOn($user)->event('identity.two_factor_reset')->log('إلغاء التحقق بخطوتين');

        $this->info('Cleared. They will set it up again at the next sign-in.');

        return self::SUCCESS;
    }
}
