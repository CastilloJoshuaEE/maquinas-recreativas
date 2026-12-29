<?php
/**
 * Infrastructure/Repositories/PDOUsuarioRepository.php
 *
 * Version compatible con MySQL (procedimientos, CALL) y PostgreSQL
 * (funciones, SELECT / SELECT * FROM), a traves de Database::prepareCall()
 * y Database::callScalarProcedure().
 */
declare(strict_types=1);

namespace maquinas_recreativas\Infrastructure\Repositories;

use maquinas_recreativas\Domain\Usuario\Usuario;
use maquinas_recreativas\Domain\Usuario\Tecnico;
use maquinas_recreativas\Domain\Usuario\Logistica;
use maquinas_recreativas\Domain\Usuario\TipoUsuario;
use maquinas_recreativas\Domain\Usuario\EstadoUsuario;
use maquinas_recreativas\Domain\Usuario\UsuarioRepository;
use maquinas_recreativas\Domain\Shared\ValueObjects\Uuid;
use maquinas_recreativas\Domain\Shared\ValueObjects\Email;
use maquinas_recreativas\Infrastructure\Database\Database;
use maquinas_recreativas\Infrastructure\Security\CifradoHelper;
use maquinas_recreativas\Infrastructure\Cache\CacheInterface;
use maquinas_recreativas\Infrastructure\Cache\CacheFactory;
use PDO;

class PDOUsuarioRepository implements UsuarioRepository
{
    private Database $db;
    private CacheInterface $cache;
    private int $ttl = 1800;

    public function __construct(Database $db, ?CacheInterface $cache = null)
    {
        $this->db = $db;
        $this->cache = $cache ?? CacheFactory::create();
    }

    // =========================================================================
    // ESCRITURA
    // =========================================================================

    public function save(Usuario $usuario): void
    {
        $id = $usuario->getId()->value();
        $nombre = $usuario->getNombre();
        $apellido = $usuario->getApellido();
        $ciEncriptada = CifradoHelper::encriptar($usuario->getCi());
        $emailEncriptado = CifradoHelper::encriptar($usuario->getEmail()->value());
        $username = $usuario->getUsuarioAsignado();
        $contrasenaHash = $usuario->getContrasenaHash();
        $tipo = $usuario->getTipo()->value();
        $estado = $usuario->getEstado()->value();

        try {
            $existing = $this->searchById($usuario->getId());

            if ($existing) {
                $stmt = $this->db->prepareCall('CALL sp_actualizar_usuario(?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([$id, $nombre, $apellido, $ciEncriptada, $emailEncriptado, $username, $contrasenaHash, $tipo, $estado]);
            } else {
                $stmt = $this->db->prepareCall('CALL sp_insertar_usuario(?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([$id, $nombre, $apellido, $ciEncriptada, $emailEncriptado, $username, $contrasenaHash, $tipo, $estado]);
            }
            $stmt->closeCursor();

            $this->saveSpecificUserData($usuario);
        } catch (\Exception $e) {
            throw new \RuntimeException('Error al guardar usuario: ' . $e->getMessage(), 0, $e);
        }

        $this->invalidateUser($id, $username, $usuario->getEmail()->value(), $tipo);
    }

    private function saveSpecificUserData(Usuario $usuario): void
    {
        $id = $usuario->getId()->value();
        $conn = $this->db->getConnection();

        if ($usuario instanceof Tecnico) {
            $esp = $usuario->getEspecialidad();
            $cnt = $usuario->getCantidadActividades();
            $stmt = $this->db->prepareCall('CALL sp_insertar_tecnico(?, ?, ?)');
            $stmt->execute([$id, $esp, $cnt]);
            $stmt->closeCursor();
        } elseif ($usuario instanceof Logistica) {
            $check = $conn->prepare('SELECT ID_Logistica FROM Logistica WHERE ID_Logistica = ?');
            $check->execute([$id]);
            $exists = $check->fetchColumn() > 0;
            $check->closeCursor();

            if (!$exists) {
                $stmt = $conn->prepare('INSERT INTO Logistica (ID_Logistica) VALUES (?)');
                $stmt->execute([$id]);
                $stmt->closeCursor();
            }
        }
    }

    public function delete(Uuid $id): void
    {
        $usuario = $this->searchById($id);

        $stmt = $this->db->prepareCall('CALL sp_eliminar_usuario(?)');
        $stmt->execute([$id->value()]);
        $stmt->closeCursor();

        if ($usuario) {
            $this->invalidateUser(
                $usuario->getId()->value(),
                $usuario->getUsuarioAsignado(),
                $usuario->getEmail()->value(),
                $usuario->getTipo()->value()
            );
        } else {
            $this->cache->delete("usuario:id:{$id->value()}");
        }
    }

    // =========================================================================
    // LECTURA
    // =========================================================================

    public function searchById(Uuid $id): ?Usuario
    {
        $cacheKey = "usuario:id:{$id->value()}";

        return $this->cache->remember($cacheKey, function () use ($id) {
            $stmt = $this->db->prepareCall('CALL sp_buscar_usuario_por_id(?)');
            $stmt->execute([$id->value()]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $stmt->closeCursor();
            return $row ? $this->hydrate($row) : null;
        }, $this->ttl);
    }

    public function findById(Uuid $id): ?Usuario
    {
        return $this->searchById($id);
    }

    public function searchByEmail(string $email): ?Usuario
    {
        $cacheKey = 'usuario:email:' . md5($email);

        return $this->cache->remember($cacheKey, function () use ($email) {
            $stmt = $this->db->prepareCall('CALL sp_buscar_usuario_por_email(?)');
            $stmt->execute([$email]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $stmt->closeCursor();
            return $row ? $this->hydrate($row) : null;
        }, $this->ttl);
    }

    public function findByEmail(string $email): ?Usuario
    {
        return $this->searchByEmail($email);
    }
public function searchByUsuarioAsignado(string $usuarioAsignado): ?Usuario
{
    $cacheKey = "usuario:username:{$usuarioAsignado}";

    return $this->cache->remember($cacheKey, function () use ($usuarioAsignado) {
        // 1. Intentar con la función almacenada
        try {
            $stmt = $this->db->prepareCall('CALL sp_buscar_usuario_por_username(?)');
            $stmt->execute([$usuarioAsignado]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $stmt->closeCursor();

            if ($row) {
                error_log("Usuario encontrado vía sp_buscar_usuario_por_username: {$usuarioAsignado}");
                // Normalizar claves antes de verificar
                $normalizedRow = $this->normalizeKeys($row);
                if (!empty($normalizedRow['ID_Usuario'])) {
                    return $this->hydrate($normalizedRow);
                } else {
                    error_log("ID_Usuario vacío en resultado de función, usando fallback");
                }
            }
        } catch (Exception $e) {
            error_log("Error al ejecutar sp_buscar_usuario_por_username: " . $e->getMessage());
        }

        // 2. FALLBACK: consulta directa a la tabla
        error_log("Fallback: consultando tabla usuario para: {$usuarioAsignado}");
        $conn = $this->db->getConnection();
        // Usar alias para forzar el nombre de columna en mayúsculas
        $sql = "SELECT ID_Usuario AS ID_Usuario, ci, nombre, apellido, email, tipo, usuario_asignado, contrasena, estado, fecha_registro
                FROM usuario
                WHERE usuario_asignado = :username";
        $stmt2 = $conn->prepare($sql);
        $stmt2->execute([':username' => $usuarioAsignado]);
        $directRow = $stmt2->fetch(PDO::FETCH_ASSOC);
        $stmt2->closeCursor();

        if ($directRow) {
            // Normalizar claves (por si acaso)
            $directRow = $this->normalizeKeys($directRow);
            
            // Verificar que ID_Usuario no sea null o vacío
            $idUsuario = $directRow['ID_Usuario'] ?? null;
            if (empty($idUsuario)) {
                error_log("ID_Usuario vacío en fallback para {$usuarioAsignado}");
                return null;
            }

            // Si el tipo es Técnico, obtener especialidad
            if ($directRow['tipo'] === 'Tecnico') {
                $sqlTec = "SELECT Especialidad, Cantidad_Actividades FROM Tecnico WHERE ID_Tecnico = :id";
                $stmt3 = $conn->prepare($sqlTec);
                $stmt3->execute([':id' => $idUsuario]);
                $tecnicoRow = $stmt3->fetch(PDO::FETCH_ASSOC);
                $stmt3->closeCursor();
                if ($tecnicoRow) {
                    $directRow['Especialidad'] = $tecnicoRow['especialidad'] ?? $tecnicoRow['Especialidad'];
                    $directRow['Cantidad_Actividades'] = $tecnicoRow['cantidad_actividades'] ?? $tecnicoRow['Cantidad_Actividades'] ?? 0;
                }
            }
            error_log("Usuario encontrado en fallback: {$usuarioAsignado} con ID: {$idUsuario}");
            return $this->hydrate($directRow);
        }

        error_log("Usuario no encontrado: {$usuarioAsignado}");
        return null;
    }, $this->ttl);
}
    public function findAll(array $filtros = []): array
    {
        $cacheKey = 'usuarios:all:' . md5(serialize($filtros));

        return $this->cache->remember($cacheKey, function () use ($filtros) {
            $tipo = $filtros['tipo'] ?? null;
            $estado = $filtros['estado'] ?? null;
            $ci = isset($filtros['ci']) ? CifradoHelper::encriptar($filtros['ci']) : null;
            $limit = (int) ($filtros['limit'] ?? 100);
            $offset = (int) ($filtros['offset'] ?? 0);

            $stmt = $this->db->prepareCall('CALL sp_listar_usuarios(?, ?, ?, ?, ?)');
            $stmt->execute([$tipo, $estado, $ci, $limit, $offset]);

            $usuarios = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $usuarios[] = $this->hydrate($row);
            }
            $stmt->closeCursor();

            return $usuarios;
        }, $this->ttl);
    }

    public function findByTipo(string $tipo, ?Uuid $excluirId = null): array
    {
        $excluirStr = $excluirId ? $excluirId->value() : null;
        $cacheKey = "usuarios:tipo:{$tipo}:excluir:" . ($excluirStr ?? 'none');

        return $this->cache->remember($cacheKey, function () use ($tipo, $excluirStr) {
            $stmt = $this->db->prepareCall('CALL sp_listar_usuarios_por_tipo(?, ?)');
            $stmt->execute([$tipo, $excluirStr]);

            $usuarios = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $usuarios[] = $this->hydrate($row);
            }
            $stmt->closeCursor();

            return $usuarios;
        }, $this->ttl);
    }

    public function findTecnicosByEspecialidad(string $especialidad): array
    {
        $stmt = $this->db->prepareCall('CALL sp_tecnicos_por_especialidad(?)');
        $stmt->execute([$especialidad]);

        $tecnicos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();

        return $tecnicos;
    }

    // =========================================================================
    // EXISTS / COUNT
    // =========================================================================

    public function existsByEmail(string $emailEncriptado): bool
    {
        return (bool) $this->db->callScalarProcedure('sp_existe_email', [$emailEncriptado]);
    }

    public function existsByCi(string $ciEncriptada): bool
    {
        return (bool) $this->db->callScalarProcedure('sp_existe_ci', [$ciEncriptada]);
    }

    public function existsByUsuarioAsignado(string $usuarioAsignado): bool
    {
        return (bool) $this->db->callScalarProcedure('sp_existe_username', [$usuarioAsignado]);
    }

    public function existsByUsuarioAsignadoAndNotId(string $usuarioAsignado, Uuid $id): bool
    {
        return (bool) $this->db->callScalarProcedure('sp_existe_username_excluyendo_id', [$usuarioAsignado, $id->value()]);
    }

    public function hasMachinesAssigned(Uuid $id): bool
    {
        return (bool) $this->db->callScalarProcedure('sp_usuario_tiene_maquinas', [$id->value()]);
    }

    // =========================================================================
    // SESION / HISTORIAL
    // =========================================================================

    public function registrarLogout(Uuid $id): void
    {
        $stmt = $this->db->prepareCall('CALL sp_registrar_logout(?)');
        $stmt->execute([$id->value()]);
        $stmt->closeCursor();
    }

    public function registrarActividad(Uuid $id, string $descripcion): void
    {
        $stmt = $this->db->prepareCall('CALL sp_registrar_actividad(?, ?)');
        $stmt->execute([$id->value(), $descripcion]);
        $stmt->closeCursor();
    }

    public function obtenerHistorialActividades(Uuid $id): array
    {
        $stmt = $this->db->prepareCall('CALL sp_obtener_historial_actividades(?, 50)');
        $stmt->execute([$id->value()]);

        $actividades = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();

        return $actividades;
    }

    // =========================================================================
    // METODOS ADICIONALES PARA ADMINISTRADOR
    // =========================================================================

    public function getEstadisticas(): array
    {
        $cacheKey = 'admin:estadisticas';

        return $this->cache->remember($cacheKey, function () {
            $stmt = $this->db->prepareCall('CALL sp_estadisticas_usuarios()');
            $stmt->execute();

            $data = $stmt->fetch(PDO::FETCH_ASSOC);
            $stmt->closeCursor();

            return [
                'total' => (int) ($data['total'] ?? 0),
                'por_tipo' => [
                    'Administrador' => (int) ($data['administradores'] ?? 0),
                    'Tecnico' => (int) ($data['tecnicos'] ?? 0),
                    'Logistica' => (int) ($data['logistica'] ?? 0),
                    'Contabilidad' => (int) ($data['contabilidad'] ?? 0),
                    'Usuario' => (int) ($data['usuarios_normales'] ?? 0),
                ],
                'por_estado' => [
                    'Activo' => (int) ($data['activos'] ?? 0),
                    'Inhabilitado' => (int) ($data['inhabilitados'] ?? 0),
                    'Pendiente de asignacion' => (int) ($data['pendientes'] ?? 0),
                ],
            ];
        }, 300);
    }

    public function updateEstado(Uuid $usuarioId, string $nuevoEstado): bool
    {
        $stmt = $this->db->prepareCall('CALL sp_cambiar_estado_usuario(?, ?)');
        $result = $stmt->execute([$usuarioId->value(), $nuevoEstado]);
        $stmt->closeCursor();

        $v = $usuarioId->value();
        $this->cache->delete("usuario:id:{$v}");
        $this->cache->delete('admin:estadisticas');
        if ($this->cache instanceof \maquinas_recreativas\Infrastructure\Cache\RedisCache) {
            $this->cache->deleteByPattern('admin:usuarios:filters:*');
            $this->cache->deleteByPattern('usuarios:all:*');
            $this->cache->deleteByPattern('usuarios:tipo:*');
        }

        return $result;
    }

    public function cambiarContrasena(Uuid $usuarioId, string $nuevaContrasena): bool
    {
        $stmt = $this->db->prepareCall('CALL sp_cambiar_contrasena_usuario(?, ?)');
        $result = $stmt->execute([$usuarioId->value(), $nuevaContrasena]);
        $stmt->closeCursor();

        $this->cache->delete("usuario:id:{$usuarioId->value()}");

        return $result;
    }

    public function actualizarUsername(Uuid $usuarioId, string $nuevoUsername): bool
    {
        $stmt = $this->db->prepareCall('CALL sp_actualizar_username(?, ?)');
        $result = $stmt->execute([$usuarioId->value(), $nuevoUsername]);
        $stmt->closeCursor();

        $v = $usuarioId->value();
        $this->cache->delete("usuario:id:{$v}");
        $this->cache->delete("usuario:username:{$nuevoUsername}");

        return $result;
    }

    // =========================================================================
    // INVALIDACION HELPER
    // =========================================================================

    private function invalidateUser(string $id, string $username, string $emailPlain, string $tipo): void
    {
        $this->cache->delete("usuario:id:{$id}");
        $this->cache->delete("usuario:username:{$username}");
        $this->cache->delete('usuario:email:' . md5($emailPlain));
        $this->cache->delete("usuarios:tipo:{$tipo}:excluir:none");
        $this->cache->delete("usuarios:tipo:{$tipo}:excluir:{$id}");
        $this->cache->delete('admin:estadisticas');

        if ($this->cache instanceof \maquinas_recreativas\Infrastructure\Cache\RedisCache) {
            $this->cache->deleteByPattern('usuarios:all:*');
            if ($tipo === 'Tecnico') {
                $this->cache->deleteByPattern('tecnicos:especialidad:*');
            }
            $this->cache->deleteByPattern('admin:usuarios:filters:*');
        }
    }

    // =========================================================================
    // HYDRATE
    // =========================================================================

    public function hydrate(array $row): Usuario
    {
        $id = new Uuid($row['ID_Usuario']);

        $emailRaw = !empty($row['email']) ? CifradoHelper::desencriptar($row['email']) : '';
        if (empty($emailRaw) || $emailRaw === false) {
            $emailRaw = $row['usuario_asignado'] . '@temp.local';
        }
        $email = new Email($emailRaw);

        $tipo = new TipoUsuario($row['tipo']);
        $estado = new EstadoUsuario($row['estado']);

        $ciDecrypted = !empty($row['ci']) ? CifradoHelper::desencriptar($row['ci']) : '';
        if (empty($ciDecrypted) || $ciDecrypted === false || strlen($ciDecrypted) < 6) {
            error_log("ADVERTENCIA: No se pudo desencriptar CI para usuario {$row['ID_Usuario']}");
            $ciDecrypted = '***ENCRIPTADO***';
        }
        $ci = $ciDecrypted;

        switch ($tipo->value()) {
            case TipoUsuario::TECNICO:
                $esp = $row['Especialidad'] ?? null;
                if (empty($esp)) {
                    error_log("AVISO: Tecnico {$row['ID_Usuario']} sin fila en tabla Tecnico.");
                    return new Usuario($id, $row['nombre'], $row['apellido'], $ci, $email,
                        $row['usuario_asignado'], $row['contrasena'], $tipo, $estado);
                }
                return new Tecnico($id, $row['nombre'], $row['apellido'], $ci, $email,
                    $row['usuario_asignado'], $row['contrasena'], $estado,
                    $esp, (int) ($row['Cantidad_Actividades'] ?? 0));

            case TipoUsuario::LOGISTICA:
                return new Logistica($id, $row['nombre'], $row['apellido'], $ci, $email,
                    $row['usuario_asignado'], $row['contrasena'], $estado);

            default:
                return new Usuario($id, $row['nombre'], $row['apellido'], $ci, $email,
                    $row['usuario_asignado'], $row['contrasena'], $tipo, $estado);
        }
    }
    /**
 * Normaliza las claves del array para que sean compatibles
 * con el formato esperado (mayúsculas para IDs)
 */
private function normalizeKeys(array $row): array
{
    $normalized = [];
    
    // Mapeo de claves en minúscula a mayúscula
    $map = [
        'id_usuario' => 'ID_Usuario',
        'id_tecnico' => 'ID_Tecnico',
        'id_logistica' => 'ID_Logistica',
        'id_maquina' => 'ID_Maquina',
        'id_comercio' => 'ID_Comercio',
        'id_montaje' => 'ID_Montaje',
        'id_componente' => 'ID_Componente',
        'id_reporte' => 'ID_Reporte',
        'id_comentario' => 'ID_Comentario',
        'id_recaudacion' => 'ID_Recaudacion',
        'id_informe' => 'ID_Informe',
        'id_historial' => 'ID_Historial',
        'id_notificacion' => 'ID_Notificacion',
        'id_registro' => 'ID_Registro',
        'id_inicio_sesion' => 'ID_Inicio_Sesion',
        'id_distribucion' => 'ID_Distribucion',
        'id_informe_detalle' => 'ID_Informe_Detalle',
        'id_historial_actividades' => 'ID_Historial_Actividades',
        'id_notificaciones' => 'ID_Notificaciones',
        'especialidad' => 'Especialidad',
        'cantidad_actividades' => 'Cantidad_Actividades',
        'nombre_maquina' => 'Nombre_Maquina',
        'fecha_registro' => 'Fecha_Registro',
        'usuario_asignado' => 'usuario_asignado',
        'contrasena' => 'contrasena',
    ];
    
    foreach ($row as $key => $value) {
        $newKey = $map[strtolower($key)] ?? $key;
        $normalized[$newKey] = $value;
    }
    
    return $normalized;
}
}