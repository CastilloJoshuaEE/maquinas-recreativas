<?php
/**
 * backend/config/app.php
 *
 * Configuración general de la aplicación
 * 
 * @package maquinas_recreativas\Config
 * @author Tu Equipo
 * @version 1.0.0
 */

// =============================================
// USAR EL NAMESPACE COMPLETO DE ENVMANAGER
// =============================================
use maquinas_recreativas\Config\EnvManager;

// =============================================
// CONFIGURACIÓN DE ZONA HORARIA
// =============================================

date_default_timezone_set(EnvManager::get('APP_TIMEZONE', 'America/Guayaquil'));

// =============================================
// CONFIGURACIÓN DE ERRORES
// =============================================

if (defined('APP_DEBUG') && APP_DEBUG) {
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
}

// =============================================
// CONFIGURACIÓN DE MEMORIA Y EJECUCIÓN
// =============================================

ini_set('memory_limit', EnvManager::get('MEMORY_LIMIT', '256M'));
ini_set('max_execution_time', EnvManager::get('MAX_EXECUTION_TIME', 120));

// =============================================
// CONFIGURACIÓN DE ARCHIVOS
// =============================================

ini_set('upload_max_filesize', EnvManager::get('UPLOAD_MAX_FILESIZE', '10M'));
ini_set('post_max_size', EnvManager::get('POST_MAX_SIZE', '10M'));

// =============================================
// CONFIGURACIÓN DE LOGS
// =============================================

if (defined('RUTA_STORAGE')) {
    define('LOG_PATH', EnvManager::get('LOG_PATH', RUTA_STORAGE . 'logs/'));
} else {
    define('LOG_PATH', EnvManager::get('LOG_PATH', __DIR__ . '/../storage/logs/'));
}
define('LOG_LEVEL', EnvManager::get('LOG_LEVEL', (defined('APP_DEBUG') && APP_DEBUG) ? 'debug' : 'error'));

// Crear directorio de logs si no existe
if (!is_dir(LOG_PATH)) {
    mkdir(LOG_PATH, 0777, true);
}

// =============================================
// CONFIGURACIÓN DE CACHE
// =============================================

if (defined('RUTA_STORAGE')) {
    define('CACHE_PATH', EnvManager::get('CACHE_PATH', RUTA_STORAGE . 'cache/'));
} else {
    define('CACHE_PATH', EnvManager::get('CACHE_PATH', __DIR__ . '/../storage/cache/'));
}
define('CACHE_ENABLED', EnvManager::get('CACHE_ENABLED', (defined('APP_DEBUG') && !APP_DEBUG)));

if (!is_dir(CACHE_PATH) && CACHE_ENABLED) {
    mkdir(CACHE_PATH, 0777, true);
}

// =============================================
// CONFIGURACIÓN DE CORREO
// =============================================

define('MAIL_HOST', EnvManager::get('MAIL_HOST', 'smtp.gmail.com'));
define('MAIL_PORT', EnvManager::get('MAIL_PORT', 587));
define('MAIL_USERNAME', EnvManager::get('MAIL_USERNAME', ''));
define('MAIL_PASSWORD', EnvManager::get('MAIL_PASSWORD', ''));
define('MAIL_ENCRYPTION', EnvManager::get('MAIL_ENCRYPTION', 'tls'));
define('MAIL_FROM_ADDRESS', EnvManager::get('MAIL_FROM_ADDRESS', 'noreply@recreasys.com'));
define('MAIL_FROM_NAME', EnvManager::get('MAIL_FROM_NAME', 'Recrea Sys S.A.'));

// =============================================
// CONFIGURACIÓN DE API
// =============================================

define('API_VERSION', EnvManager::get('API_VERSION', 'v1'));
if (!defined('API_BASE_PATH')) {
    define('API_BASE_PATH', EnvManager::get('API_BASE_PATH', '/api/public'));
}

// =============================================
// CONFIGURACIÓN DE CORS
// =============================================

if (file_exists(__DIR__ . '/../Bootstrap/cors.php')) {
    require_once __DIR__ . '/../Bootstrap/cors.php';
}

if (defined('CORS_ALLOWED_ORIGINS')) {
    // Usar la definición existente
} else {
    define('CORS_ALLOWED_ORIGINS', []);
}

define('CORS_ALLOWED_METHODS', EnvManager::get('CORS_ALLOWED_METHODS', 'GET, POST, PUT, PATCH, DELETE, OPTIONS'));
define('CORS_ALLOWED_HEADERS', EnvManager::get('CORS_ALLOWED_HEADERS', 'Content-Type, Authorization, X-Requested-With'));
define('CORS_MAX_AGE', EnvManager::get('CORS_MAX_AGE', 86400));

// =============================================
// CONFIGURACIÓN DE RATE LIMITING
// =============================================

define('RATE_LIMIT_ENABLED', EnvManager::get('RATE_LIMIT_ENABLED', (defined('APP_DEBUG') && !APP_DEBUG)));
if (defined('RUTA_RATE_LIMITS')) {
    define('RATE_LIMIT_STORAGE', EnvManager::get('RATE_LIMIT_STORAGE', RUTA_RATE_LIMITS));
} else {
    define('RATE_LIMIT_STORAGE', EnvManager::get('RATE_LIMIT_STORAGE', __DIR__ . '/../storage/rate_limits.json'));
}

// =============================================
// FUNCIÓN DE LOGGING SIMPLE
// =============================================

if (!function_exists('log_message')) {
    /**
     * Escribe un mensaje en el log del sistema
     */
    function log_message(string $level, string $message, array $context = []): void
    {
        $logLevels = [
            'debug' => 0,
            'info' => 1,
            'warning' => 2,
            'error' => 3,
        ];
        
        $currentLevel = defined('LOG_LEVEL') ? ($logLevels[LOG_LEVEL] ?? 0) : 0;
        $messageLevel = $logLevels[$level] ?? 0;
        
        if ($messageLevel < $currentLevel) {
            return;
        }
        
        $date = date('Y-m-d H:i:s');
        $contextStr = !empty($context) ? ' ' . json_encode($context, JSON_UNESCAPED_UNICODE) : '';
        
        $logEntry = "[{$date}] [{$level}] {$message}{$contextStr}\n";
        
        $logFile = (defined('LOG_PATH') ? LOG_PATH : __DIR__ . '/../storage/logs/') . date('Y-m-d') . '.log';
        @file_put_contents($logFile, $logEntry, FILE_APPEND);
    }
}

// =============================================
// FUNCIÓN DE DEBUG
// =============================================

if (!function_exists('dd')) {
    function dd(...$vars): void
    {
        if (!defined('APP_DEBUG') || !APP_DEBUG) {
            return;
        }
        
        header('Content-Type: text/html; charset=utf-8');
        echo '<pre style="background:#f5f5f5; padding:20px; border:1px solid #ddd; margin:20px; font-family:monospace;">';
        foreach ($vars as $var) {
            var_dump($var);
            echo "\n\n";
        }
        echo '</pre>';
        die(1);
    }
}

if (!function_exists('dump')) {
    function dump(...$vars): void
    {
        if (!defined('APP_DEBUG') || !APP_DEBUG) {
            return;
        }
        
        foreach ($vars as $var) {
            echo '<pre style="background:#f5f5f5; padding:10px; border:1px solid #ddd; margin:10px; font-family:monospace;">';
            var_dump($var);
            echo '</pre>';
        }
    }
}

// =============================================
// VALIDACIÓN DE CONFIGURACIÓN
// =============================================

$requiredConstants = ['APP_ENV', 'APP_DEBUG', 'DB_HOST', 'DB_USER', 'DB_NAME'];

foreach ($requiredConstants as $constant) {
    if (!defined($constant)) {
        $msg = "Constante requerida no definida: {$constant}";
        if (function_exists('log_message')) {
            log_message('error', $msg);
        } else {
            error_log($msg);
        }
        if (defined('APP_DEBUG') && APP_DEBUG) {
            throw new RuntimeException($msg);
        }
    }
}

// Log de inicio
if (function_exists('log_message')) {
    log_message('info', 'Aplicación inicializada', [
        'environment' => defined('APP_ENV') ? APP_ENV : 'unknown',
        'debug' => defined('APP_DEBUG') ? APP_DEBUG : false,
        'php_version' => PHP_VERSION
    ]);
}