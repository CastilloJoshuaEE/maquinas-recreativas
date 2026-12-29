<?php
/**
 * backend/Config/constants.global.php
 * 
 * Define constantes globales a partir de EnvManager
 * Este archivo debe cargarse DESPUÉS de EnvManager::load()
 */

// Verificar que EnvManager está cargado usando el namespace completo
if (!class_exists('maquinas_recreativas\Config\EnvManager')) {
    require_once __DIR__ . '/env.php';
}

// Si aún no existe, crear alias para facilitar el uso
if (!class_exists('maquinas_recreativas\Config\EnvManager')) {
    die("Error: EnvManager no pudo ser cargado.");
}

// Usar el namespace completo
use maquinas_recreativas\Config\EnvManager;

// Definir APP_ENV
if (!defined('APP_ENV')) {
    define('APP_ENV', EnvManager::get('APP_ENV', 'production'));
}

// Definir APP_DEBUG
if (!defined('APP_DEBUG')) {
    $debug = EnvManager::get('APP_DEBUG', false);
    define('APP_DEBUG', filter_var($debug, FILTER_VALIDATE_BOOLEAN));
}

// Definir APP_URL
if (!defined('APP_URL')) {
    define('APP_URL', EnvManager::get('APP_URL', 'http://localhost:8000'));
}

// Definir variables de base de datos
if (!defined('DB_HOST')) {
    define('DB_HOST', EnvManager::get('DB_HOST', 'localhost'));
}

if (!defined('DB_USER')) {
    define('DB_USER', EnvManager::get('DB_USER', 'root'));
}

if (!defined('DB_PASS')) {
    define('DB_PASS', EnvManager::get('DB_PASS', ''));
}

if (!defined('DB_NAME')) {
    define('DB_NAME', EnvManager::getDatabaseName());
}

if (!defined('DB_DRIVER')) {
    $driver = EnvManager::get('DB_DRIVER');
    if ($driver === null || trim((string) $driver) === '') {
        $envActual = EnvManager::getEnvironment();
        $archivo = EnvManager::getLoadedFile() ?: '(ninguno)';
        throw new RuntimeException(
            "DB_DRIVER no definido. Entorno detectado: '{$envActual}', archivo cargado: {$archivo}"
        );
    }
    define('DB_DRIVER', $driver);
}

if (!defined('DB_PORT')) {
    define('DB_PORT', EnvManager::get('DB_PORT', 3306));
}

// Definir API_BASE_PATH
if (!defined('API_BASE_PATH')) {
    define('API_BASE_PATH', EnvManager::get('API_BASE_PATH', '/api/public'));
}


error_log("=== CONSTANTES GLOBALES CARGADAS ===");
error_log("APP_ENV: " . APP_ENV);
error_log("APP_DEBUG: " . (APP_DEBUG ? 'true' : 'false'));
error_log("DB_DRIVER: " . DB_DRIVER);
error_log("DB_HOST: " . DB_HOST);
error_log("DB_NAME: " . DB_NAME);
error_log("=====================================");