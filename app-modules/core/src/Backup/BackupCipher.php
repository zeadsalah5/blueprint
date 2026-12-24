<?php

declare(strict_types=1);

namespace Finishing\Core\Backup;

use RuntimeException;

/**
 * Encrypts a file in pieces, so its size does not matter.
 *
 * libsodium's secretstream: each piece is authenticated and so is the last
 * one, which means a truncated or altered backup fails to open instead of
 * restoring half a database.
 */
final class BackupCipher
{
    private const int CHUNK = 1024 * 1024;

    public static function newKey(): string
    {
        return base64_encode(sodium_crypto_secretstream_xchacha20poly1305_keygen());
    }

    public function encrypt(string $from, string $to): void
    {
        [$in, $out] = $this->open($from, $to);
        [$state, $header] = sodium_crypto_secretstream_xchacha20poly1305_init_push($this->key());
        fwrite($out, $header);

        do {
            $piece = (string) fread($in, self::CHUNK);
            $last = feof($in);
            fwrite($out, sodium_crypto_secretstream_xchacha20poly1305_push(
                $state,
                $piece,
                '',
                $last ? SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL : SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_MESSAGE,
            ));
        } while (! $last);

        fclose($in);
        fclose($out);
    }

    public function decrypt(string $from, string $to): void
    {
        [$in, $out] = $this->open($from, $to);
        $header = (string) fread($in, SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES);

        if (strlen($header) !== SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES) {
            throw new RuntimeException('This is not a backup file.');
        }

        $state = sodium_crypto_secretstream_xchacha20poly1305_init_pull($header, $this->key());
        $finished = false;

        while (! $finished && ! feof($in)) {
            $piece = (string) stream_get_contents($in, self::CHUNK + SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_ABYTES);
            $opened = $piece === '' ? false : sodium_crypto_secretstream_xchacha20poly1305_pull($state, $piece);

            if ($opened === false) {
                throw new RuntimeException('The backup is damaged, or BACKUP_KEY is not the key it was made with.');
            }

            fwrite($out, $opened[0]);
            $finished = $opened[1] === SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL;
        }

        fclose($in);
        fclose($out);

        if (! $finished) {
            throw new RuntimeException('The backup is cut short.');
        }
    }

    private function key(): string
    {
        $key = base64_decode(trim((string) config('backup.key')), true);

        if ($key === false || strlen($key) !== SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_KEYBYTES) {
            throw new RuntimeException('BACKUP_KEY is missing or malformed. Make one with: php artisan backup:key');
        }

        return $key;
    }

    /**
     * @return array{0: resource, 1: resource}
     */
    private function open(string $from, string $to): array
    {
        $in = fopen($from, 'rb');
        $out = fopen($to, 'wb');

        if ($in === false || $out === false) {
            throw new RuntimeException('Could not open the files for a backup.');
        }

        return [$in, $out];
    }
}
