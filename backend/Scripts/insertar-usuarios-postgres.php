<?php
/**
 * scripts/insertar-usuarios-postgres-fixed.php
 * Script para insertar usuarios iniciales en PostgreSQL/Supabase
 * VERSIÓN CORREGIDA - Usa CifradoHelper para encriptar y password_hash
 */

// =============================================
// CARGAR CONSTANTES Y AUTOLOAD
// =============================================
$constantsPath = __DIR__ . '/../config/constants.php';
if (file_exists($constantsPath)) {
    require_once $constantsPath;
}
require_once __DIR__ . '/../vendor/autoload.php';

use maquinas_recreativas\Infrastructure\Security\CifradoHelper;
use maquinas_recreativas\Infrastructure\Database\Database;

echo "============================================\n";
echo "INSERTAR USUARIOS INICIALES - POSTGRESQL\n";
echo "============================================\n\n";

// =============================================
// CONFIGURACION DE BASE DE DATOS
// =============================================

$_ENV['DB_DRIVER'] = 'pgsql';
$_ENV['DB_HOST'] = 'aws-1-us-west-2.pooler.supabase.com';
$_ENV['DB_PORT'] = '6543';
$_ENV['DB_NAME'] = 'postgres';
$_ENV['DB_USER'] = 'postgres.pgufnipywxudxohwejtg';
$_ENV['DB_PASS'] = 'l.54.Mn8ot.l';

echo "Configuración de base de datos:\n";
echo "  Driver: " . ($_ENV['DB_DRIVER'] ?? 'No definido') . "\n";
echo "  Host: " . ($_ENV['DB_HOST'] ?? 'No definido') . "\n";
echo "  Puerto: " . ($_ENV['DB_PORT'] ?? 'No definido') . "\n";
echo "  Base: " . ($_ENV['DB_NAME'] ?? 'No definido') . "\n";
echo "  Usuario: " . ($_ENV['DB_USER'] ?? 'No definido') . "\n";
echo "  Contraseña: " . (isset($_ENV['DB_PASS']) ? '*****' : 'No definido') . "\n\n";

try {
    $db = new Database();
    $conn = $db->getConnection();
    echo "✓ Conexión a base de datos exitosa\n\n";
} catch (Exception $e) {
    echo "✗ Error de conexión: " . $e->getMessage() . "\n";
    exit(1);
}

// =============================================
// FUNCION PARA GENERAR UUID EN POSTGRESQL
// =============================================

function generarUUID($conn) {
    $stmt = $conn->query("SELECT gen_random_uuid() as uuid");
    $row = $stmt->fetch(\PDO::FETCH_ASSOC);
    return $row['uuid'];
}

// =============================================
// DATOS DE USUARIOS (EN TEXTO PLANO)
// =============================================

$usuarios = [
    [
        'nombre' => 'Jean',
        'apellido' => 'Castro',
        'ci' => '1111111111',
        'email' => 'jean@admin.com',
        'contrasena' => '12345678',
        'tipo' => 'Administrador',
        'usuario_asignado' => 'admin1',
        'estado' => 'Activo'
    ],
    [
        'nombre' => 'Sebastián',
        'apellido' => 'Ramírez',
        'ci' => '0987765499',
        'email' => 'sebas@admin.com',
        'contrasena' => '12345678',
        'tipo' => 'Contabilidad',
        'usuario_asignado' => 'sebas2',
        'estado' => 'Activo'
    ],
    [
        'nombre' => 'Edú',
        'apellido' => 'Sabando',
        'ci' => '1316789914',
        'email' => 'esb@gmail.com',
        'contrasena' => '12345678',
        'tipo' => 'Logistica',
        'usuario_asignado' => 'esb',
        'estado' => 'Activo'
    ],
    [
        'nombre' => 'Joshúa',
        'apellido' => 'Castillo',
        'ci' => '0987654321',
        'email' => 'joshua@gmail.com',
        'contrasena' => '12345678',
        'tipo' => 'Tecnico',
        'usuario_asignado' => 'joshua',
        'especialidad' => 'Ensamblador',
        'estado' => 'Activo'
    ],
    [
        'nombre' => 'Euro',
        'apellido' => 'Quiroz',
        'ci' => '0987667890',
        'email' => 'euro@gmail.com',
        'contrasena' => '12345678',
        'tipo' => 'Tecnico',
        'usuario_asignado' => 'euro',
        'especialidad' => 'Comprobador',
        'estado' => 'Activo'
    ],
    [
        'nombre' => 'Joel',
        'apellido' => 'Gabino',
        'ci' => '0980980987',
        'email' => 'joel@gmail.com',
        'contrasena' => '12345678',
        'tipo' => 'Tecnico',
        'usuario_asignado' => 'joel',
        'especialidad' => 'Mantenimiento',
        'estado' => 'Activo'
    ]
];

echo "Insertando usuarios...\n\n";

try {
    // 1. Eliminar datos existentes
    $conn->exec("DELETE FROM Tecnico");
    $conn->exec("DELETE FROM Logistica");
    $conn->exec("DELETE FROM usuario");
    echo "  ✓ Datos existentes eliminados\n";

    // 2. Insertar usuarios
    $usuariosInsertados = [];
    foreach ($usuarios as $u) {
        // Encriptar CI y Email con CifradoHelper
        $ciEnc = CifradoHelper::encriptar($u['ci']);
        $emailEnc = CifradoHelper::encriptar($u['email']);
        
        // Hashear contraseña con password_hash
        $contrasenaHash = password_hash($u['contrasena'], PASSWORD_BCRYPT);
        
        // Generar UUID
        $userId = generarUUID($conn);

        $stmt = $conn->prepare("
            INSERT INTO usuario (
                ID_Usuario, nombre, apellido, ci, email, 
                contrasena, tipo, usuario_asignado, estado, fecha_registro
            ) VALUES (
                ?::uuid, ?, ?, ?, ?, ?, ?, ?, ?, NOW()
            )
        ");
        $stmt->execute([
            $userId,
            $u['nombre'],
            $u['apellido'],
            $ciEnc,
            $emailEnc,
            $contrasenaHash,
            $u['tipo'],
            $u['usuario_asignado'],
            $u['estado']
        ]);
        
        echo "  ✓ Usuario {$u['usuario_asignado']} creado\n";
        
        // Guardar para insertar técnicos después
        $usuariosInsertados[$u['usuario_asignado']] = $userId;
        
        // Insertar técnico si aplica
        if ($u['tipo'] === 'Tecnico' && isset($u['especialidad'])) {
            $stmt = $conn->prepare("
                INSERT INTO Tecnico (ID_Tecnico, Especialidad, Cantidad_Actividades) 
                VALUES (?::uuid, ?, 0)
            ");
            $stmt->execute([$userId, $u['especialidad']]);
            echo "    Especialidad: {$u['especialidad']}\n";
        }
        
        // Insertar logistica si aplica
        if ($u['tipo'] === 'Logistica') {
            $stmt = $conn->prepare("
                INSERT INTO Logistica (ID_Logistica) 
                VALUES (?::uuid)
            ");
            $stmt->execute([$userId]);
            echo "    Registrado como logistica\n";
        }
    }

    echo "\n============================================\n";
    echo "✓ PROCESO COMPLETADO\n";
    echo "============================================\n";
    echo "\nUsuarios creados:\n";
    echo "  admin1 / 12345678 (Administrador)\n";
    echo "  sebas2 / 12345678 (Contabilidad)\n";
    echo "  esb / 12345678 (Logistica)\n";
    echo "  joshua / 12345678 (Técnico Ensamblador)\n";
    echo "  euro / 12345678 (Técnico Comprobador)\n";
    echo "  joel / 12345678 (Técnico Mantenimiento)\n";
    echo "\n";

} catch (PDOException $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    echo "  Código: " . $e->getCode() . "\n";
}