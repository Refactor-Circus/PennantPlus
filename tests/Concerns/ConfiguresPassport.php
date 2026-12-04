<?php

declare(strict_types=1);

namespace RefactorCircus\PennantPlus\Tests\Concerns;

use Illuminate\Contracts\Config\Repository;
use RuntimeException;

/**
 * Passport's install, as a host runs it: the API's `auth:api` guard on the
 * `passport` driver, and the RSA key pair `passport:keys` would write, made
 * once per process.
 */
trait ConfiguresPassport
{
    /**
     * @var array{private: string, public: string}|null
     */
    private static ?array $passportKeys = null;

    protected function configurePassport(Repository $config): void
    {
        $keys = self::passportKeys();

        $config->set('auth.guards.api', ['driver' => 'passport', 'provider' => 'users']);
        $config->set('passport.private_key', $keys['private']);
        $config->set('passport.public_key', $keys['public']);
    }

    /**
     * @return array{private: string, public: string}
     */
    private static function passportKeys(): array
    {
        if (self::$passportKeys !== null) {
            return self::$passportKeys;
        }

        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $details = $key === false ? false : openssl_pkey_get_details($key);

        if ($key === false || $details === false || ! openssl_pkey_export($key, $private) || ! is_string($private) || ! is_string($details['key'] ?? null)) {
            throw new RuntimeException('Could not make an RSA key pair for Passport: '.openssl_error_string());
        }

        return self::$passportKeys = ['private' => $private, 'public' => $details['key']];
    }
}
