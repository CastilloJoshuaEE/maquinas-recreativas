<?php
/**
 * config/env.php
 *
 * Carga y gestiona las variables de entorno desde el archivo .env
 * 
 * @package maquinas_recreativas\Config
 */
namespace maquinas_recreativas\Config;

class EnvManager
{
    private static array $variables = [];
    private static bool $loaded = false;
    private static string $envFileLoaded = '';
    private static ?string $detectedEnvironment = null;

    /**
     * Determina si la ejecución actual ocurre en un entorno local (localhost / loopback)
     * y fuera de plataformas de nube como Render.
     */
    public static function isLocalEnvironment(): bool
    {
        // En plataformas cloud/hosting conocidas nunca se considera local
        if (getenv('RENDER') !== false || getenv('RENDER_EXTERNAL_URL') !== false) {
            return false;
        }
        if (getenv('RAILWAY_ENVIRONMENT') !== false || getenv('FLY_APP_NAME') !== false) {
            return false;
        }

        // En CLI puro (sin servidor HTTP) se considera local si no está en la nube
        if (PHP_SAPI === 'cli' || PHP_SAPI === 'phpdbg') {
            return true;
        }

        $localIps = ['127.0.0.1', '::1', '::ffff:127.0.0.1'];
        $remoteAddr = $_SERVER['REMOTE_ADDR'] ?? '';
        $isLoopbackIp = $remoteAddr === '' || in_array($remoteAddr, $localIps, true);

        $rawHost = strtolower($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? '');
        // Quitar puerto (compatible con IPv6 [::1]:8000)
        if (str_starts_with($rawHost, '[')) {
            $host = preg_replace('/\]:\d+$/', ']', $rawHost);
        } else {
            $host = preg_replace('/:\d+$/', '', $rawHost);
        }

        $isLocalHost = $host === ''
            || $host === 'localhost'
            || $host === '127.0.0.1'
            || $host === '[::1]';

        return $isLoopbackIp && $isLocalHost;
    }

    /**
     * Detecta automáticamente el entorno actual (testing, development o production).
     *
     * Prioridad:
     * 1. Variable APP_ENV explícita del sistema/proceso (si no está vacía).
     * 2. Constante TEST_ENVIRONMENT === true o ejecución directa vía PHPUnit/CLI de tests.
     * 3. Solo en localhost (nunca en producción/nube):
     *    - Cabecera X-App-Env: testing, User-Agent con PHPUnit o ?test=... => testing.
     *    - Resto de peticiones locales => development.
     * 4. Cualquier otro caso (servidor público/cloud) => production.
     */
    public static function detectEnvironment(): string
    {
        if (self::$detectedEnvironment !== null) {
            return self::$detectedEnvironment;
        }

        // 1. Variable de entorno explícita del proceso/servidor
        $explicitEnv = getenv('APP_ENV');
        if ($explicitEnv === false || trim((string) $explicitEnv) === '') {
            $explicitEnv = $_ENV['APP_ENV'] ?? $_SERVER['APP_ENV'] ?? '';
        }
        $explicitEnv = strtolower(trim((string) $explicitEnv));

        if ($explicitEnv !== '') {
            self::$detectedEnvironment = $explicitEnv;
            return self::$detectedEnvironment;
        }

        // 2. Constante de entorno de pruebas o ejecución directa con PHPUnit
        if (defined('TEST_ENVIRONMENT') && TEST_ENVIRONMENT === true) {
            self::$detectedEnvironment = 'testing';
            return self::$detectedEnvironment;
        }

        if (PHP_SAPI === 'cli' || PHP_SAPI === 'phpdbg') {
            $argv0 = strtolower(str_replace('\\', '/', $_SERVER['argv'][0] ?? ''));
            if (
                defined('PHPUNIT_COMPOSER_INSTALL')
                || str_contains($argv0, 'phpunit')
                || str_contains($argv0, '/tests/')
            ) {
                self::$detectedEnvironment = 'testing';
                return self::$detectedEnvironment;
            }
        }

        // 3. Detección automática en servidor local (nunca se confía en headers en producción)
        if (self::isLocalEnvironment()) {
            $headerEnv = strtolower(trim((string) ($_SERVER['HTTP_X_APP_ENV'] ?? '')));
            $userAgent = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
            $isTestRequest = (
                $headerEnv === 'testing'
                || stripos($userAgent, 'PHPUnit') !== false
                || isset($_GET['test'])
            );

            self::$detectedEnvironment = $isTestRequest ? 'testing' : 'development';
            return self::$detectedEnvironment;
        }

        // 4. Por defecto en servidores remotos/cloud: production
        self::$detectedEnvironment = 'production';
        return self::$detectedEnvironment;
    }

    public static function load(?string $envPath = null): void
    {
        if (self::$loaded) {
            return;
        }

        // ============================================================
        // Detectar automáticamente qué archivo cargar
        // ============================================================
        $currentAppEnv = self::detectEnvironment();
        error_log("EnvManager: APP_ENV detectado = '{$currentAppEnv}'");

        if ($currentAppEnv === 'testing' && !defined('TEST_ENVIRONMENT')) {
            define('TEST_ENVIRONMENT', true);
        }

        // Si no se especificó una ruta, buscar según el entorno
        if ($envPath === null) {
            $basePath = dirname(__DIR__);
            $candidates = match ($currentAppEnv) {
                'testing' => ['/.env.testing', '/.env'],
                'development', 'local' => ['/.env.development', '/.env.dev', '/.env'],
                'production' => ['/.env.production', '/.env'],
                default => ['/.env.' . $currentAppEnv, '/.env'],
            };

            foreach ($candidates as $candidate) {
                $fullPath = $basePath . $candidate;
                if (file_exists($fullPath)) {
                    $envPath = $fullPath;
                    self::$envFileLoaded = $envPath;
                    error_log("EnvManager: Cargando " . basename($envPath) . " desde: {$envPath}");
                    break;
                }
            }

            if ($envPath === null) {
                error_log("EnvManager: Ningún archivo .env encontrado para '{$currentAppEnv}', usando variables del entorno del sistema");
                // Asegurar APP_ENV en entorno del proceso
                putenv("APP_ENV={$currentAppEnv}");
                $_ENV['APP_ENV'] = $currentAppEnv;
                $_SERVER['APP_ENV'] = $currentAppEnv;
                self::$loaded = true;
                return;
            }
        }

        if (!file_exists($envPath)) {
            error_log("EnvManager: Archivo no encontrado: {$envPath}");
            self::$loaded = true;
            return;
        }

        $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        foreach ($lines as $line) {
            $line = trim($line);

            // Saltar líneas vacías y comentarios
            if ($line === '' || strpos($line, '#') === 0) {
                continue;
            }

            $parts = explode('=', $line, 2);

            if (count($parts) !== 2) {
                continue;
            }

            $key = trim($parts[0]);
            $value = trim($parts[1]);
            $value = trim($value, "\"'");

            self::$variables[$key] = $value;

            // Establecer variable de entorno SOLO si no existe previamente
            // o si es APP_ENV (permitir que el archivo .env lo defina)
            if ($key === 'APP_ENV' || getenv($key) === false) {
                putenv("$key=$value");
            }
            if ($key === 'APP_ENV' || !isset($_ENV[$key])) {
                $_ENV[$key] = $value;
            }
            if ($key === 'APP_ENV' || !isset($_SERVER[$key])) {
                $_SERVER[$key] = $value;
            }
        }

        // Garantizar que APP_ENV quede sincronizado con el entorno detectado
        if (!isset(self::$variables['APP_ENV'])) {
            self::$variables['APP_ENV'] = $currentAppEnv;
        }
        putenv("APP_ENV=" . self::$variables['APP_ENV']);
        $_ENV['APP_ENV'] = self::$variables['APP_ENV'];
        $_SERVER['APP_ENV'] = self::$variables['APP_ENV'];

        self::$loaded = true;
        error_log("EnvManager: Cargadas " . count(self::$variables) . " variables de entorno desde " . basename($envPath));
        
        // Log de variables importantes para debug
        $importantKeys = ['APP_ENV', 'DB_DRIVER', 'DB_HOST', 'DB_NAME'];
        foreach ($importantKeys as $key) {
            if (isset(self::$variables[$key])) {
                error_log("EnvManager: {$key} = " . self::$variables[$key]);
            } else {
                error_log("EnvManager: {$key} NO DEFINIDO en el archivo");
            }
        }
    }
    
    public static function get(string $key, $default = null)
    {
        if (!self::$loaded) {
            self::load();
        }

        // Prioridad: variables cargadas > $_SERVER > getenv() > $_ENV > default
        if (array_key_exists($key, self::$variables)) {
            return self::$variables[$key];
        }

        $value = $_SERVER[$key] ?? null;
        if ($value !== null) {
            return $value;
        }

        $value = getenv($key);
        if ($value !== false) {
            return $value;
        }

        if (array_key_exists($key, $_ENV)) {
            return $_ENV[$key];
        }

        return $default;
    }
    
    public static function all(): array
    {
        if (!self::$loaded) {
            self::load();
        }

        return array_merge($_ENV, self::$variables);
    }

    public static function has(string $key): bool
    {
        if (!self::$loaded) {
            self::load();
        }

        return isset($_SERVER[$key])
            || getenv($key) !== false
            || array_key_exists($key, self::$variables)
            || array_key_exists($key, $_ENV);
    }

    public static function getEnvironment(): string
    {
        return self::get('APP_ENV', 'development');
    }

    public static function isDevelopment(): bool
    {
        return in_array(self::getEnvironment(), ['development', 'local']);
    }

    public static function isTesting(): bool
    {
        return self::getEnvironment() === 'testing'
            || (defined('TEST_ENVIRONMENT') && TEST_ENVIRONMENT === true);
    }

    public static function isProduction(): bool
    {
        return self::getEnvironment() === 'production';
    }

    public static function getDatabaseName(): string
    {
        if (self::isTesting()) {
            return self::get('DB_NAME', self::get('DB_NAME_TEST', 'test_bd_recrea_sys'));
        }

        return self::get('DB_NAME', 'bd_recrea_sys');
    }

    /**
     * Obtiene la ruta del archivo .env cargado
     */
    public static function getLoadedFile(): string
    {
        return self::$envFileLoaded;
    }
}