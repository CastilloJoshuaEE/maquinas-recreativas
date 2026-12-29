<?php
/**
 * backend/Scripts/InserterPostgres.php
 * 
 * Script para insertar usuarios iniciales en PostgreSQL/Supabase
 */

namespace maquinas_recreativas\Scripts;

use maquinas_recreativas\Infrastructure\Security\CifradoHelper;

class InserterPostgres
{
    private $connection;

    public function __construct($connection)
    {
        $this->connection = $connection;
    }

    public function insertarUsuariosIniciales()
    {
        $usuarios = [
            // Administrador:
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
            // Contabilidad:
            [
                'nombre' => 'Sebastián',
                'apellido' => 'Ramírez',
                'ci' => '0987765499',
                'email' => 'sebas@admin.com',
                'contrasena' => '12345678',
                'tipo' => 'Contabilidad',
                'usuario_asignado' => 'sebas',
                'estado' => 'Activo'
            ],
            // Logística:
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
            // Técnicos:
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

        foreach ($usuarios as $usuario) {
            $this->insertarUsuarioSiNoExiste($usuario);
        }
    }

    private function insertarUsuarioSiNoExiste($datosUsuario)
    {
        if (!$this->usuarioExiste($datosUsuario['email'], $datosUsuario['ci'])) {
            $this->insertarUsuario($datosUsuario);
            return true;
        }
        echo "  ⚠ Usuario {$datosUsuario['usuario_asignado']} ya existe\n";
        return false;
    }

    private function usuarioExiste($email, $ci)
    {
        $emailEnc = CifradoHelper::encriptar($email);
        $ciEnc = CifradoHelper::encriptar($ci);
        
        $query = "SELECT ID_Usuario FROM usuario WHERE email = $1 OR ci = $2";
        $stmt = $this->connection->prepare($query);
        $stmt->execute([$emailEnc, $ciEnc]);
        
        return $stmt->rowCount() > 0;
    }

    private function insertarUsuario($datos)
    {
        $ciEnc = CifradoHelper::encriptar($datos['ci']);
        $emailEnc = CifradoHelper::encriptar($datos['email']);
        $contrasenaHash = password_hash($datos['contrasena'], PASSWORD_BCRYPT);

        // Generar UUID con gen_random_uuid() en PostgreSQL
        // Usar FETCH en lugar de query directo
        $stmtUuid = $this->connection->prepare("SELECT gen_random_uuid() as uuid");
        $stmtUuid->execute();
        $uuidRow = $stmtUuid->fetch(\PDO::FETCH_ASSOC);
        $userId = $uuidRow['uuid'];

        // Si por alguna razón el UUID es null, generar uno manualmente
        if (empty($userId)) {
            // Generar UUID v4 manualmente
            $userId = sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
                mt_rand(0, 0xffff), mt_rand(0, 0xffff),
                mt_rand(0, 0xffff),
                mt_rand(0, 0x0fff) | 0x4000,
                mt_rand(0, 0x3fff) | 0x8000,
                mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
            );
            echo "  ⚠ UUID generado manualmente: {$userId}\n";
        }

        $query = "INSERT INTO usuario (ID_Usuario, nombre, apellido, ci, email, contrasena, tipo, usuario_asignado, estado, fecha_registro)
                  VALUES ($1, $2, $3, $4, $5, $6, $7, $8, $9, NOW())";
        $stmt = $this->connection->prepare($query);
        $stmt->execute([
            $userId,
            $datos['nombre'],
            $datos['apellido'],
            $ciEnc,
            $emailEnc,
            $contrasenaHash,
            $datos['tipo'],
            $datos['usuario_asignado'],
            $datos['estado']
        ]);

        echo "  ✓ Usuario {$datos['usuario_asignado']} creado correctamente\n";

        switch ($datos['tipo']) {
            case 'Tecnico':
                if (isset($datos['especialidad'])) {
                    $this->insertarTecnico($userId, $datos['especialidad']);
                    echo "    Especialidad: {$datos['especialidad']}\n";
                }
                break;
            case 'Logistica':
                $this->insertarLogistica($userId);
                echo "    Registrado como logistica\n";
                break;
        }

        return $userId;
    }

    private function insertarTecnico($userId, $especialidad)
    {
        $query = "INSERT INTO Tecnico (ID_Tecnico, Especialidad, Cantidad_Actividades) VALUES ($1, $2, 0)";
        $stmt = $this->connection->prepare($query);
        $stmt->execute([$userId, $especialidad]);
    }

    private function insertarLogistica($userId)
    {
        $query = "INSERT INTO Logistica (ID_Logistica) VALUES ($1)";
        $stmt = $this->connection->prepare($query);
        $stmt->execute([$userId]);
    }

    /**
     * Limpia todos los usuarios y datos relacionados
     * ¡CUIDADO! Esto elimina todos los datos
     */
    public function limpiarUsuarios()
    {
        echo "\n⚠ ATENCIÓN: Eliminando todos los usuarios...\n";
        
        $this->connection->exec("DELETE FROM Tecnico");
        $this->connection->exec("DELETE FROM Logistica");
        $this->connection->exec("DELETE FROM inicio_sesion");
        $this->connection->exec("DELETE FROM historial_actividades");
        $this->connection->exec("DELETE FROM componente_usuario");
        $this->connection->exec("DELETE FROM comentario");
        $this->connection->exec("DELETE FROM notificaciones");
        $this->connection->exec("DELETE FROM NotificacionMaquinaRecreativa");
        $this->connection->exec("DELETE FROM reporte");
        $this->connection->exec("DELETE FROM usuario");
        
        echo "  ✓ Todos los usuarios eliminados\n";
    }
}