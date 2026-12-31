<?php
declare(strict_types=1);

namespace maquinas_recreativas\Infrastructure\Security;

/**
 * Código de recuperación firmado (HMAC-SHA256), sin tabla adicional.
 * Caduca en 15 minutos y deja de servir al cambiar la contraseña o el usuario.
 */
final class RecoveryToken
{
    private const TTL = 900;

    public static function create(string $state, string $secret): string
    {
        $expires = time() + self::TTL;
        return $expires . '.' . self::sign($expires, $state, $secret);
    }

    public static function isValid(string $token, string $state, string $secret): bool
    {
        [$expires, $mac] = array_pad(explode('.', $token, 2), 2, '');
        return ctype_digit($expires) && (int) $expires >= time()
            && hash_equals(self::sign((int) $expires, $state, $secret), $mac);
    }

    private static function sign(int $expires, string $state, string $secret): string
    {
        if ($secret === '') {
            throw new \RuntimeException('SECRET_KEY no configurada');
        }
        return hash_hmac('sha256', $expires . '|' . $state, $secret);
    }
}
