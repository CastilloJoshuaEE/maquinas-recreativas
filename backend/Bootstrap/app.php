<?php
/**
 * maquinas_recreativas/backend/bootstrap/app.php - Bootstrap Application
 * 
 * Inicializa todos los componentes del sistema en el orden correcto:
 * 1. Definir constantes base
 * 2. Configuración de errores
 * 3. Autoloader de Composer (PRIMERO)
 * 4. Cargar EnvManager y variables de entorno
 * 5. Constantes globales
 * 6. Configuración de la aplicación
 * 
 * @package maquinas_recreativas\Bootstrap
 * @author Tu Equipo
 * @version 1.0
 */

// =============================================
// 1. DEFINIR BASE_PATH SI NO ESTÁ DEFINIDA
// =============================================
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

// =============================================
// 2. CONFIGURACIÓN DE ERRORES
// =============================================
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

// Eliminar headers sensibles
header_remove('X-Powered-By');

// =============================================
// 3. AUTOLOADER DE COMPOSER - ¡PRIMERO!
// =============================================
$autoloadPath = BASE_PATH . '/vendor/autoload.php';
if (!file_exists($autoloadPath)) {
    die("Error: Ejecuta 'composer install' primero.");
}
require_once $autoloadPath;

// =============================================
// 4. DETECTAR ENTORNO Y CARGAR ENVMANAGER
// =============================================
require_once BASE_PATH . '/config/env.php';

// EnvManager detecta automáticamente testing / development / production
// y define TEST_ENVIRONMENT si corresponde.
\maquinas_recreativas\Config\EnvManager::load();

// =============================================
// 5. CONSTANTES GLOBALES
// =============================================
require_once BASE_PATH . '/config/constants.global.php';
require_once BASE_PATH . '/config/constants.php';

// =============================================
// 6. CORS
// =============================================
if (file_exists(BASE_PATH . '/Bootstrap/cors.php')) {
    require_once BASE_PATH . '/Bootstrap/cors.php';
}

// =============================================
// 7. CONFIGURACIÓN DE LA APLICACIÓN
// =============================================
require_once BASE_PATH . '/config/app.php';

// =============================================
// 8. CONFIGURACIÓN DE SESIÓN
// =============================================
if (file_exists(BASE_PATH . '/Bootstrap/session.php')) {
    require_once BASE_PATH . '/Bootstrap/session.php';
}

// =============================================
// 9. HEADERS DE SEGURIDAD
// =============================================
if (file_exists(BASE_PATH . '/Bootstrap/security.php')) {
    require_once BASE_PATH . '/Bootstrap/security.php';
}
if (file_exists(BASE_PATH . '/Bootstrap/rate_limit.php')) {
    require_once BASE_PATH . '/Bootstrap/rate_limit.php';
}

// =============================================
// 10. CONFIRMAR ENTORNO DE PRUEBAS
// =============================================
if (\maquinas_recreativas\Config\EnvManager::isTesting() && !defined('TEST_ENVIRONMENT')) {
    define('TEST_ENVIRONMENT', true);
}

// =============================================
// 11. INICIALIZAR CONTENEDOR DE DEPENDENCIAS
// =============================================
if (file_exists(BASE_PATH . '/config/dependencies.php')) {
    require_once BASE_PATH . '/config/dependencies.php';
}

// =============================================
// 12. CARGAR REDIS
// =============================================
if (file_exists(BASE_PATH . '/Bootstrap/redis.php')) {
    require_once BASE_PATH . '/Bootstrap/redis.php';
}

error_log("Bootstrap: Aplicación inicializada correctamente");