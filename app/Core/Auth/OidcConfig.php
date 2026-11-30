<?php

namespace App\Core\Auth;

/**
 * Whether Cloudron OIDC is ready to start a sign-in (values present, not
 * whether the IdP is reachable).
 */
final class OidcConfig
{
    /**
     * @return list<string>
     */
    public static function requiredKeys(): array
    {
        return ['issuer', 'client_id', 'client_secret', 'redirect_uri'];
    }

    public static function isReady(): bool
    {
        foreach (self::requiredKeys() as $key) {
            $value = config('intranet.oidc.'.$key);

            if (! is_string($value) || trim($value) === '') {
                return false;
            }
        }

        return true;
    }
}
