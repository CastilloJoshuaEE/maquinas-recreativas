<?php
/**
 * backend/config/constants.php
 * Archivo de constantes globales del sistema
 * 
 * @package Config
 * @author Tu Nombre
 * @version 1.0.0
 */

// Solo definir si no existen
if (!defined('CONFIG_PATH')) {
    define('CONFIG_PATH', __DIR__);
}

if (!defined('DATE_FORMAT')) {
    define('DATE_FORMAT', 'Y-m-d H:i:s');
}

// =============================================
// CONFIGURACIÓN DE SEGURIDAD
// =============================================

if (!defined('ENCRYPT_METHOD')) {
    define('ENCRYPT_METHOD', 'AES-256-CBC');
}

if (!defined('SECRET_KEY')) {
    define('SECRET_KEY', 'clave_super_segura_cambiar_en_produccion_2024');
}
if (!defined('SECRET_IV')) {
    define('SECRET_IV', 'vector_inicial_16_abcdefghijk');
}

if (!defined('API_BASE_PATH')) {
    define('API_BASE_PATH', '/api/public');
}

// =============================================
// CONFIGURACIÓN DE SESIÓN
// =============================================

if (!defined('SESSION_LIFETIME')) {
    define('SESSION_LIFETIME', 7200);
}

if (!defined('SESSION_NAME')) {
    define('SESSION_NAME', 'maquinas_recreativas_session');
}

// =============================================
// ROLES DE USUARIO
// =============================================

if (!defined('ROLES_PERMITIDOS')) {
    define('ROLES_PERMITIDOS', [
        'Administrador',
        'Tecnico',
        'Logistica',
        'Contabilidad',
        'Usuario'
    ]);
}

if (!defined('ESPECIALIDADES_TECNICO')) {
    define('ESPECIALIDADES_TECNICO', [
        'Ensamblador',
        'Comprobador',
        'Mantenimiento'
    ]);
}

// =============================================
// ESTADOS DE USUARIO
// =============================================

if (!defined('ESTADOS_USUARIO')) {
    define('ESTADOS_USUARIO', [
        'Activo',
        'Inhabilitado',
        'Suspendido',
        'Pendiente_asignacion'
    ]);
}

// =============================================
// ESTADOS DE MÁQUINA
// =============================================

if (!defined('ESTADOS_MAQUINA')) {
    define('ESTADOS_MAQUINA', [
        'Ensamblandose',
        'Reensamblandose',
        'Comprobandose',
        'Distribuyendose',
        'Operativa',
        'No operativa',
        'Retirada'
    ]);
}

if (!defined('ETAPAS_MAQUINA')) {
    define('ETAPAS_MAQUINA', [
        'Montaje',
        'Distribucion',
        'Recaudacion'
    ]);
}

// =============================================
// TIPOS DE COMPONENTES
// =============================================

if (!defined('TIPOS_COMPONENTE')) {
    define('TIPOS_COMPONENTE', [
        'Logistico',
        'Electronico',
        'Estructural',
        'Carcasa'
    ]);
}

// =============================================
// CONFIGURACIÓN DE PAGOS
// =============================================

if (!defined('PAGO_ENSAMBLADOR')) {
    define('PAGO_ENSAMBLADOR', 400.00);
}

if (!defined('PAGO_COMPROBADOR')) {
    define('PAGO_COMPROBADOR', 400.00);
}

if (!defined('PAGO_MANTENIMIENTO')) {
    define('PAGO_MANTENIMIENTO', 400.00);
}

if (!defined('EMPRESA_NOMBRE')) {
    define('EMPRESA_NOMBRE', 'Recrea Sys S.A.');
}

if (!defined('EMPRESA_DESCRIPCION')) {
    define('EMPRESA_DESCRIPCION', 'Empresa especializada en el ciclo de vida de máquinas recreativas');
}

// =============================================
// CONFIGURACIÓN DE PAGINACIÓN
// =============================================

if (!defined('ITEMS_POR_PAGINA')) {
    define('ITEMS_POR_PAGINA', 10);
}

if (!defined('MAX_ITEMS_POR_PAGINA')) {
    define('MAX_ITEMS_POR_PAGINA', 100);
}

// =============================================
// CONFIGURACIÓN DE RATE LIMITING
// =============================================

if (!defined('RATE_LIMIT_PUBLICO_MAX')) {
    define('RATE_LIMIT_PUBLICO_MAX', 5);
}

if (!defined('RATE_LIMIT_PUBLICO_TIEMPO')) {
    define('RATE_LIMIT_PUBLICO_TIEMPO', 300);
}

if (!defined('RATE_LIMIT_PRIVADO_MAX')) {
    define('RATE_LIMIT_PRIVADO_MAX', 60);
}

if (!defined('RATE_LIMIT_PRIVADO_TIEMPO')) {
    define('RATE_LIMIT_PRIVADO_TIEMPO', 60);
}

if (!defined('RATE_LIMIT_LOCAL_MAX')) {
    define('RATE_LIMIT_LOCAL_MAX', 300);
}

// =============================================
// ESTADOS DE REPORTE
// =============================================

if (!defined('ESTADOS_REPORTE')) {
    define('ESTADOS_REPORTE', [
        'Pendiente',
        'En proceso',
        'Resuelto'
    ]);
}

// =============================================
// TIPOS DE NOTIFICACIÓN
// =============================================

if (!defined('TIPOS_NOTIFICACION')) {
    define('TIPOS_NOTIFICACION', [
        'Nuevo montaje',
        'Comprobar máquina',
        'Reensamblar máquina',
        'Distribuir máquina',
        'Mantenimiento',
        'Reporte',
        'Comentario'
    ]);
}

// =============================================
// CONFIGURACIÓN DE ARCHIVOS
// =============================================

if (!defined('RUTA_STORAGE')) {
    define('RUTA_STORAGE', __DIR__ . '/../storage/');
}

if (!defined('RUTA_RATE_LIMITS')) {
    define('RUTA_RATE_LIMITS', RUTA_STORAGE . 'rate_limits.json');
}

if (!defined('LOCK_USUARIOS_INICIALES')) {
    define('LOCK_USUARIOS_INICIALES', __DIR__ . '/.usuarios_iniciales.lock');
}

// =============================================
// VALIDACIONES
// =============================================

if (!defined('LONGITUD_MIN_CONTRASENA')) {
    define('LONGITUD_MIN_CONTRASENA', 8);
}

if (!defined('LONGITUD_MIN_CI')) {
    define('LONGITUD_MIN_CI', 6);
}

if (!defined('LONGITUD_MIN_USUARIO')) {
    define('LONGITUD_MIN_USUARIO', 3);
}