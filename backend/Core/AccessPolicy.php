<?php
declare(strict_types=1);

namespace maquinas_recreativas\Core;

/**
 * Control de acceso central: todo está cerrado salvo lo que se declare aquí.
 */
final class AccessPolicy
{
    private const PUBLIC_PATHS = [
        '/', '/health',
        '/usuario/login', '/usuario/logout', '/usuario/register',
        '/usuario/recuperar-contrasena', '/usuario/recuperar-usuario', '/usuario/buscar-email',
    ];

    /** Solo públicas fuera de producción (diagnóstico y pruebas). */
    private const DEV_PATHS = ['/test-db', '/reset-rate-limits'];

    /** @return array{int,string}|null  [código HTTP, mensaje] si se deniega */
    public static function check(string $method, string $path, string $base, ?string $userId, ?string $role, bool $isProduction): ?array
    {
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base)) ?: '/';
        }
        if (in_array($path, self::PUBLIC_PATHS, true)) {
            return null;
        }
        if (in_array($path, self::DEV_PATHS, true)) {
            return $isProduction ? [404, 'Endpoint no encontrado'] : null;
        }
        if (!$userId) {
            return [401, 'No autorizado - Debe iniciar sesión'];
        }
        $roles = self::rolesFor(strtoupper($method), $path);
        if ($roles !== null && !in_array($role, $roles, true)) {
            return [403, 'No tiene permisos suficientes'];
        }
        return null;
    }

    private static function rolesFor(string $method, string $path): ?array
    {
        $read = $method === 'GET';
        if (str_starts_with($path, '/administrador')) {
            return ['Administrador'];
        }
        if (str_starts_with($path, '/contabilidad')) {
            return ['Contabilidad', 'Administrador'];
        }
        if (!$read && (str_starts_with($path, '/comercio') || $path === '/maquina/register')) {
            return ['Logistica', 'Administrador'];
        }
        if (!$read && (str_starts_with($path, '/maquina') || str_starts_with($path, '/componentes'))) {
            return ['Tecnico', 'Logistica', 'Administrador'];
        }
        return null;
    }
}
