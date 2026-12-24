<?php

declare(strict_types=1);

namespace Finishing\Identity\Console;

use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/** Creates one member of staff and shows a password once. */
final class AddStaff extends Command
{
    protected $signature = 'staff:add {email} {name} {role : One of the StaffRole values, such as sales_agent}';

    protected $description = 'Create a member of staff with one role';

    public function handle(): int
    {
        $input = Validator::make($this->arguments(), [
            'email' => ['required', 'email:rfc', 'unique:users,email'],
            'name' => ['required', 'string', 'max:120'],
            'role' => ['required', 'in:'.implode(',', StaffRole::values())],
        ]);

        if ($input->fails()) {
            foreach ($input->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $password = Str::password(20, symbols: false);

        $user = User::query()->create([
            'email' => $this->argument('email'),
            'name' => $this->argument('name'),
            'password' => $password,
            'is_active' => true,
        ]);
        $user->assignRole((string) $this->argument('role'));

        activity()->performedOn($user)->event('identity.staff_added')
            ->withProperties(['role' => $this->argument('role')])->log('إضافة موظف');

        $this->info("Created. Password, shown once: {$password}");

        return self::SUCCESS;
    }
}
