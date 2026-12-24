<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Mails one line about an error, at most once an hour for the same error.
 *
 * The kind of error, where it is, and the address without its query string.
 * Not the message or the input: either can carry a customer's phone number,
 * and mail is not where that belongs. The log has the rest.
 */
final class ErrorAlert
{
    public static function send(Throwable $error): void
    {
        $to = trim((string) config('monitoring.alert_email'));

        if ($to === '') {
            return;
        }

        // Whatever broke may be the cache or the mail server. An alert that
        // fails must not become a second error on top of the first.
        try {
            $place = str_replace(base_path(), '', $error->getFile()).':'.$error->getLine();

            if (! Cache::add('error-alert:'.md5($error::class.$place), true, now()->addHour())) {
                return;
            }

            $where = app()->runningInConsole() ? 'console' : request()->method().' '.request()->url();

            Mail::raw(
                implode("\n", [$error::class, $place, $where, now('Africa/Cairo')->format('Y-m-d H:i').' Cairo', '', 'Details: storage/logs/laravel.log']),
                static fn ($message) => $message->to($to)->subject('['.config('app.name').'] '.class_basename($error)),
            );
        } catch (Throwable) {
            // Nothing left to tell.
        }
    }
}
