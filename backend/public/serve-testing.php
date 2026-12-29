<?php
/**
 * backend/public/serve-testing.php
 *
 * Inicia el servidor PHP integrado forzando explícitamente APP_ENV=testing
 * (útil cuando también quieres probar manualmente con curl/Postman contra
 * la base de datos de pruebas test_bd_recrea_sys).
 */

$port = 8000;
$host = 'localhost';
$documentRoot = __DIR__;

putenv('APP_ENV=testing');
$_ENV['APP_ENV'] = 'testing';
$_SERVER['APP_ENV'] = 'testing';

echo "Servidor backend de PRUEBAS (APP_ENV=testing) iniciado en http://{$host}:{$port}\n";
echo "Presiona Ctrl+C para detener\n\n";

$cmd = sprintf(
    'php -S %s:%d -t %s',
    escapeshellarg($host),
    $port,
    escapeshellarg($documentRoot)
);

system($cmd);
