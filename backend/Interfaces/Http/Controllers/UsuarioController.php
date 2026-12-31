<?php
namespace maquinas_recreativas\Interfaces\Http\Controllers;

use OpenApi\Attributes as OA;

use maquinas_recreativas\Application\Commands\Usuario\LoginCommand;
use maquinas_recreativas\Application\Commands\Usuario\LoginHandler;
use maquinas_recreativas\Application\Commands\Usuario\RegistrarUsuarioCommand;
use maquinas_recreativas\Application\Commands\Usuario\RegistrarUsuarioHandler;
use maquinas_recreativas\Application\Commands\Usuario\LogoutCommand;
use maquinas_recreativas\Application\Commands\Usuario\LogoutHandler;
use maquinas_recreativas\Application\Commands\Usuario\ActualizarPerfilCommand;
use maquinas_recreativas\Application\Commands\Usuario\ActualizarPerfilHandler;
use maquinas_recreativas\Application\Commands\Usuario\RecuperarContrasenaCommand;
use maquinas_recreativas\Application\Commands\Usuario\RecuperarContrasenaHandler;
use maquinas_recreativas\Application\Commands\Usuario\RegistrarActividadCommand;
use maquinas_recreativas\Application\Commands\Usuario\RegistrarActividadHandler;
use maquinas_recreativas\Application\Commands\Usuario\ActualizarUsuarioAsignadoCommand;
use maquinas_recreativas\Application\Commands\Usuario\ActualizarUsuarioAsignadoHandler;
use maquinas_recreativas\Application\Queries\Usuario\ObtenerUsuarioPorIdQuery;
use maquinas_recreativas\Application\Queries\Usuario\ObtenerUsuarioPorIdHandler;
use maquinas_recreativas\Application\Queries\Usuario\ObtenerTodosUsuariosQuery;
use maquinas_recreativas\Application\Queries\Usuario\ObtenerTodosUsuariosHandler;
use maquinas_recreativas\Application\Queries\Usuario\ObtenerTecnicosPorEspecialidadQuery;
use maquinas_recreativas\Application\Queries\Usuario\ObtenerTecnicosPorEspecialidadHandler;
use maquinas_recreativas\Application\Queries\Usuario\ObtenerUsuariosPorTipoQuery;
use maquinas_recreativas\Application\Queries\Usuario\ObtenerUsuariosPorTipoHandler;
use maquinas_recreativas\Application\Queries\Usuario\BuscarPorEmailQuery;
use maquinas_recreativas\Application\Queries\Usuario\BuscarPorEmailHandler;
use maquinas_recreativas\Application\Queries\Usuario\ObtenerHistorialActividadesQuery;
use maquinas_recreativas\Application\Queries\Usuario\ObtenerHistorialActividadesHandler;
use maquinas_recreativas\Domain\Shared\Exceptions\DomainException;
use maquinas_recreativas\Infrastructure\Security\ValidationHelper;
use maquinas_recreativas\Core\Request;
use maquinas_recreativas\Core\Response;
use maquinas_recreativas\Domain\Shared\ValueObjects\Uuid;   
class UsuarioController
{
    private LoginHandler $loginHandler;
    private RegistrarUsuarioHandler $registrarUsuarioHandler;
    private ObtenerUsuarioPorIdHandler $obtenerUsuarioPorIdHandler;
    private LogoutHandler $logoutHandler;
    private ActualizarPerfilHandler $actualizarPerfilHandler;
    private RecuperarContrasenaHandler $recuperarContrasenaHandler;
    private ObtenerTodosUsuariosHandler $obtenerTodosUsuariosHandler;
    private ObtenerTecnicosPorEspecialidadHandler $obtenerTecnicosHandler;
    private ObtenerUsuariosPorTipoHandler $obtenerUsuariosPorTipoHandler;
    private BuscarPorEmailHandler $buscarPorEmailHandler;
    private ObtenerHistorialActividadesHandler $historialHandler;
    private RegistrarActividadHandler $registrarActividadHandler;
    private ActualizarUsuarioAsignadoHandler $actualizarUsuarioAsignadoHandler;

    public function __construct(
        LoginHandler $loginHandler,
        RegistrarUsuarioHandler $registrarUsuarioHandler,
        ObtenerUsuarioPorIdHandler $obtenerUsuarioPorIdHandler,
        LogoutHandler $logoutHandler,
        ActualizarPerfilHandler $actualizarPerfilHandler,
        RecuperarContrasenaHandler $recuperarContrasenaHandler,
        ObtenerTodosUsuariosHandler $obtenerTodosUsuariosHandler,
        ObtenerTecnicosPorEspecialidadHandler $obtenerTecnicosHandler,
        ObtenerUsuariosPorTipoHandler $obtenerUsuariosPorTipoHandler,
        BuscarPorEmailHandler $buscarPorEmailHandler,
        ObtenerHistorialActividadesHandler $historialHandler,
        RegistrarActividadHandler $registrarActividadHandler,
        ActualizarUsuarioAsignadoHandler $actualizarUsuarioAsignadoHandler
    ) {
        $this->loginHandler                  = $loginHandler;
        $this->registrarUsuarioHandler       = $registrarUsuarioHandler;
        $this->obtenerUsuarioPorIdHandler    = $obtenerUsuarioPorIdHandler;
        $this->logoutHandler                 = $logoutHandler;
        $this->actualizarPerfilHandler       = $actualizarPerfilHandler;
        $this->recuperarContrasenaHandler    = $recuperarContrasenaHandler;
        $this->obtenerTodosUsuariosHandler   = $obtenerTodosUsuariosHandler;
        $this->obtenerTecnicosHandler        = $obtenerTecnicosHandler;
        $this->obtenerUsuariosPorTipoHandler = $obtenerUsuariosPorTipoHandler;
        $this->buscarPorEmailHandler         = $buscarPorEmailHandler;
        $this->historialHandler              = $historialHandler;
        $this->registrarActividadHandler     = $registrarActividadHandler;
        $this->actualizarUsuarioAsignadoHandler = $actualizarUsuarioAsignadoHandler;
    }

    #[OA\Post(
        path: "/v1/usuario/register",
        summary: "Registrar un nuevo usuario",
        tags: ["Usuarios"],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["contrasena"],
                properties: [
                    new OA\Property(property: "nombre", type: "string"),
                    new OA\Property(property: "apellido", type: "string"),
                    new OA\Property(property: "ci", type: "string"),
                    new OA\Property(property: "email", type: "string", format: "email"),
                    new OA\Property(property: "tipo", type: "string", default: "Usuario"),
                    new OA\Property(property: "especialidad", type: "string", nullable: true)
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: "Usuario registrado correctamente"),
            new OA\Response(response: 400, description: "Datos incompletos")
        ]
    )]
public function register(Request $request): Response
{
    try {
        $data = $request->json();
        if (!isset($data['email'])) {
            throw new DomainException('Datos incompletos', 400);
        }
 
        $command = new RegistrarUsuarioCommand(
            $data['nombre']      ?? '',
            $data['apellido']    ?? '',
            $data['ci']          ?? '',
            $data['email']       ?? '',
            'Usuario',   // el registro público nunca elige su propio rol
            null,
            null   // contraseña generada automáticamente
        );
         
        $result  = $this->registrarUsuarioHandler->handle($command);
        
        // Obtener el ID del usuario recién creado
        $nuevoId = null;
        if ($result instanceof Uuid) {
            $nuevoId = $result->value();
        } elseif (is_string($result)) {
            $nuevoId = $result;
        } elseif (is_object($result) && method_exists($result, 'getId')) {
            $nuevoId = $result->getId()->value();
        }
 
        return (new Response())->json([
            'success' => true,
            'message' => 'Usuario registrado correctamente. Las credenciales han sido enviadas a su correo.',
            'id'      => $nuevoId
        ], 201);
 
    } catch (\Exception $e) {
        error_log("Error en registro de usuario: " . $e->getMessage());
        return (new Response())->json([
            'success' => false,
            'message' => $e->getMessage()
        ], 500);
    }
}
 
    #[OA\Post(
        path: "/v1/usuario/login",
        summary: "Iniciar sesión",
        tags: ["Usuarios"],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["usuario_asignado", "contrasena"],
                properties: [
                    new OA\Property(property: "usuario_asignado", type: "string"),
                    new OA\Property(property: "contrasena", type: "string")
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Inicio de sesión exitoso"),
            new OA\Response(response: 400, description: "Credenciales requeridas"),
            new OA\Response(response: 401, description: "Credenciales incorrectas")
        ]
    )]
 public function login(Request $request): Response
    {
        try {
            $data = $request->json();
            
            error_log("Intento de login");
            
            if (!isset($data['usuario_asignado'])) {
                error_log("Login error: usuario_asignado no proporcionado");
                throw new DomainException('Usuario es requerido', 400);
            }
            
            if (!isset($data['contrasena'])) {
                error_log("Login error: contrasena no proporcionada");
                throw new DomainException('Contraseña es requerida', 400);
            }

            if (empty(trim($data['usuario_asignado']))) {
                throw new DomainException('Usuario es requerido', 400);
            }
            
            if (empty(trim($data['contrasena']))) {
                throw new DomainException('Contraseña es requerida', 400);
            }

            $ip        = $request->getClientIp();
            $userAgent = $request->header('USER_AGENT');

            $command = new LoginCommand($data['usuario_asignado'], $data['contrasena'], $ip, $userAgent);
            $usuario = $this->loginHandler->handle($command);

            session_regenerate_id(true);
            $_SESSION['ID_Usuario']       = $usuario['id'];
            $_SESSION['usuario_asignado'] = $usuario['usuario_asignado'];
            $_SESSION['rol']              = $usuario['tipo'];
            
            error_log("Login exitoso - Usuario: {$usuario['usuario_asignado']}, Rol: {$usuario['tipo']}");

            return (new Response())->json([
                'success' => true, 
                'message' => '¡Bienvenido! Inicio de sesión exitoso.', 
                'usuario' => $usuario
            ]);

        } catch (DomainException $e) {
            //  Error de dominio - mensaje amigable
            error_log("Login DomainException: " . $e->getMessage());
            $statusCode = $this->getStatusCodeForError($e->getCode() ?: $e->getMessage());
            
            //  Mensaje amigable para credenciales
            $message = $e->getMessage();
            if (strpos($message, 'Credenciales') !== false || strpos($message, 'inválidas') !== false) {
                $message = 'Usuario o contraseña incorrectos. Por favor, verifica tus datos.';
            }
            
            return (new Response())->json([
                'success' => false,
                'message' => $message,
                'error_code' => $e->getCode() ?: 'LOGIN_ERROR'
            ], $statusCode);
            
        } catch (\Exception $e) {
            //  Error inesperado
            error_log("Login Exception: " . $e->getMessage());
            return (new Response())->json([
                'success' => false,
                'message' => 'Ha ocurrido un error inesperado. Por favor, intenta de nuevo.',
                'error_code' => 'INTERNAL_ERROR'
            ], 500);
        }
    }

    #[OA\Post(
        path: "/v1/usuario/logout",
        summary: "Cerrar sesión",
        tags: ["Usuarios"],
        responses: [
            new OA\Response(response: 200, description: "Sesión cerrada correctamente")
        ]
    )]
public function logout(Request $request): Response
{
    // Asegurar que la sesión está activa antes de manipularla
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $userId = $_SESSION['ID_Usuario'] ?? null;
    if ($userId) {
        $command = new LogoutCommand(new Uuid($userId));
        $this->logoutHandler->handle($command);
    }

    $_SESSION = [];
        session_unset();

    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
    session_write_close();

    return (new Response())->json(['success' => true, 'message' => 'Sesión cerrada']);
}

    #[OA\Get(
        path: "/v1/usuario/perfil/{id}",
        summary: "Obtener perfil de un usuario",
        tags: ["Usuarios"],
        parameters: [
            new OA\Parameter(name: "id", in: "path", required: false, schema: new OA\Schema(type: "string", format: "uuid"))
        ],
        responses: [
            new OA\Response(response: 200, description: "Datos del usuario"),
            new OA\Response(response: 400, description: "ID no proporcionado o inválido")
        ]
    )]
public function getProfile(Request $request, ?string $id = null): Response
{
    
    if (!isset($_SESSION['ID_Usuario'])) {
        return (new Response())->json([
            'success' => false,
            'message' => 'No autorizado - Debe iniciar sesión'
        ], 401);
    }

    // Si no hay ID en la URL, intentar obtener de la sesión
    if (!$id) {
        $id = $request->query('id');
    }
    
    if (!$id && isset($_SESSION['ID_Usuario'])) {
        $id = $_SESSION['ID_Usuario'];
    }
    
    if (!$id) {
        throw new DomainException('ID de usuario no proporcionado', 400);
    }
    
    if (!ValidationHelper::isValidUUID($id)) {
        throw new DomainException('ID de usuario invalido', 400);
    }

    $includeSensitive = in_array($_SESSION['rol'] ?? '', ['Administrador', 'Contabilidad', 'Tecnico', 'Logistica'])
        || ($_SESSION['ID_Usuario'] ?? '') === $id;
    
    $query = new ObtenerUsuarioPorIdQuery($id, $includeSensitive);
    $usuario = $this->obtenerUsuarioPorIdHandler->handle($query);

    return (new Response())->json(['success' => true, 'usuario' => $usuario]);
}

    #[OA\Post(
        path: "/v1/usuario/actualizar-perfil",
        summary: "Actualizar perfil del usuario autenticado",
        tags: ["Usuarios"],
        security: [["bearerAuth" => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["id"],
                properties: [
                    new OA\Property(property: "id", type: "string"),
                    new OA\Property(property: "nombre", type: "string"),
                    new OA\Property(property: "apellido", type: "string"),
                    new OA\Property(property: "email", type: "string"),
                    new OA\Property(property: "ci", type: "string"),
                    new OA\Property(property: "contrasena", type: "string", nullable: true)
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Perfil actualizado"),
            new OA\Response(response: 403, description: "No autorizado para editar este perfil")
        ]
    )]
    public function updateProfile(Request $request): Response
    {
        $data = $request->json();
        if (!isset($data['id'])) {
            throw new DomainException('ID de usuario requerido', 400);
        }
        if ($_SESSION['ID_Usuario'] !== $data['id']) {
            throw new DomainException('No autorizado', 403);
        }

        $command = new ActualizarPerfilCommand(
            $data['id'], $data['nombre'] ?? '', $data['apellido'] ?? '', $data['email'] ?? '',
            $data['ci'] ?? '', $data['tipo'] ?? '', $data['estado'] ?? 'Activo',
            $data['especialidad'] ?? null, $data['contrasena'] ?? null
        );
        $this->actualizarPerfilHandler->handle($command);

        return (new Response())->json(['success' => true, 'message' => 'Perfil actualizado']);
    }

    #[OA\Post(
        path: "/v1/usuario/buscar-email",
        summary: "Buscar un usuario por su correo electrónico",
        tags: ["Usuarios"],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["email"],
                properties: [
                    new OA\Property(property: "email", type: "string", format: "email")
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Usuario encontrado"),
            new OA\Response(response: 400, description: "Correo requerido")
        ]
    )]
    public function buscarPorEmail(Request $request): Response
    {
        $data = $request->json();
        if (!isset($data['email'])) {
            throw new DomainException('Correo requerido', 400);
        }

        $query   = new BuscarPorEmailQuery($data['email']);
        $usuario = $this->buscarPorEmailHandler->handle($query);

        return (new Response())->json(['success' => true, 'usuario' => $usuario]);
    }

    #[OA\Post(
        path: "/v1/usuario/recuperar-contrasena",
        summary: "Recuperar / restablecer contraseña",
        tags: ["Usuarios"],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["email", "nueva_contrasena"],
                properties: [
                    new OA\Property(property: "email", type: "string", format: "email"),
                    new OA\Property(property: "nueva_contrasena", type: "string")
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Contraseña actualizada"),
            new OA\Response(response: 400, description: "Datos requeridos faltantes")
        ]
    )]
   public function resetPassword(Request $request): Response
    {
        try {
            $data = $request->json();
            
            if (!isset($data['email']) || empty(trim($data['email']))) {
                return (new Response())->json([
                    'success' => false,
                    'message' => 'Por favor, ingresa tu correo electrónico.',
                    'error_code' => 'MISSING_EMAIL'
                ], 400);
            }
            
            // Paso 1: sin código, se envía uno al correo del dueño de la cuenta
            if (empty($data['codigo'])) {
                return $this->enviarCodigoRecuperacion((string) $data['email']);
            }
            // Paso 2: con código válido se permite el cambio
            if (!$this->codigoValido((string) $data['email'], (string) $data['codigo'])) {
                return $this->codigoInvalido();
            }

            if (!isset($data['nueva_contrasena']) || empty(trim($data['nueva_contrasena']))) {
                return (new Response())->json([
                    'success' => false,
                    'message' => 'Por favor, ingresa una nueva contraseña.',
                    'error_code' => 'MISSING_PASSWORD'
                ], 400);
            }

            $command = new RecuperarContrasenaCommand($data['email'], $data['nueva_contrasena']);
            $this->recuperarContrasenaHandler->handle($command);

            return (new Response())->json([
                'success' => true, 
                'message' => '¡Contraseña actualizada correctamente! Ahora puedes iniciar sesión con tu nueva contraseña.'
            ]);

        } catch (DomainException $e) {
            error_log("resetPassword DomainException: " . $e->getMessage());
            $statusCode = $this->getStatusCodeForError($e->getCode() ?: $e->getMessage());
            
            return (new Response())->json([
                'success' => false,
                'message' => $this->getFriendlyMessage($e),
                'error_code' => $e->getCode() ?: 'DOMAIN_ERROR'
            ], $statusCode);
            
        } catch (\Exception $e) {
            error_log("resetPassword Exception: " . $e->getMessage());
            return (new Response())->json([
                'success' => false,
                'message' => 'Ha ocurrido un error inesperado. Por favor, intenta de nuevo.',
                'error_code' => 'INTERNAL_ERROR'
            ], 500);
        }
    }

    #[OA\Post(
        path: "/v1/usuario/recuperar-usuario",
        summary: "Recuperar/actualizar nombre de usuario",
        tags: ["Usuarios"],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["email", "nuevo_usuario"],
                properties: [
                    new OA\Property(property: "email", type: "string", format: "email"),
                    new OA\Property(property: "nuevo_usuario", type: "string")
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Nombre de usuario actualizado"),
            new OA\Response(response: 400, description: "Datos requeridos faltantes")
        ]
    )]
 public function updateUsername(Request $request): Response
    {
        try {
            $data = $request->json();
            
            //  Validación mejorada
            if (!isset($data['email']) || empty(trim($data['email']))) {
                return (new Response())->json([
                    'success' => false,
                    'message' => 'Por favor, ingresa tu correo electrónico.',
                    'error_code' => 'MISSING_EMAIL'
                ], 400);
            }
            
            if (!isset($data['nuevo_usuario']) || empty(trim($data['nuevo_usuario']))) {
                return (new Response())->json([
                    'success' => false,
                    'message' => 'Por favor, ingresa un nuevo nombre de usuario.',
                    'error_code' => 'MISSING_USERNAME'
                ], 400);
            }

            //  Validar formato de email
            if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                return (new Response())->json([
                    'success' => false,
                    'message' => 'El formato del correo electrónico no es válido. Ejemplo: usuario@correo.com',
                    'error_code' => 'INVALID_EMAIL'
                ], 400);
            }

            if (empty($data['codigo'])) {
                return $this->enviarCodigoRecuperacion((string) $data['email']);
            }
            if (!$this->codigoValido((string) $data['email'], (string) $data['codigo'])) {
                return $this->codigoInvalido();
            }

            $command = new ActualizarUsuarioAsignadoCommand($data['email'], $data['nuevo_usuario']);
            $this->actualizarUsuarioAsignadoHandler->handle($command);

            return (new Response())->json([
                'success' => true, 
                'message' => '¡Excelente! Tu nombre de usuario ha sido actualizado correctamente.',
                'usuario' => $data['nuevo_usuario']
            ]);

        } catch (DomainException $e) {
            //  Error de dominio - mensaje amigable
            error_log("updateUsername DomainException: " . $e->getMessage());
            $statusCode = $this->getStatusCodeForError($e->getCode() ?: $e->getMessage());
            
            return (new Response())->json([
                'success' => false,
                'message' => $this->getFriendlyMessage($e),
                'error_code' => $e->getCode() ?: 'DOMAIN_ERROR'
            ], $statusCode);
            
        } catch (\Exception $e) {
            //  Error inesperado
            error_log("updateUsername Exception: " . $e->getMessage());
            return (new Response())->json([
                'success' => false,
                'message' => 'Ha ocurrido un error inesperado. Nuestro equipo ya está trabajando en ello.',
                'error_code' => 'INTERNAL_ERROR'
            ], 500);
        }
    }
    #[OA\Get(
        path: "/v1/usuario/tecnicos/{especialidad}",
        summary: "Obtener técnicos filtrados por especialidad",
        tags: ["Usuarios"],
        parameters: [
            new OA\Parameter(name: "especialidad", in: "path", required: true, schema: new OA\Schema(type: "string"))
        ],
        responses: [
            new OA\Response(response: 200, description: "Lista de técnicos por especialidad")
        ]
    )]

public function obtenerTecnicos(Request $request, string $especialidad): Response
{
    error_log("=== obtenerTecnicos - especialidad: $especialidad ===");
    
    $tecnicos = [];
    
    try {
        $query = new ObtenerTecnicosPorEspecialidadQuery($especialidad);
        $tecnicos = $this->obtenerTecnicosHandler->handle($query);
        
        if (!is_array($tecnicos)) {
            $tecnicos = [];
        }
        
        error_log("Técnicos obtenidos: " . count($tecnicos));
        
    } catch (\Throwable $e) {
        error_log("Error en obtenerTecnicos: " . $e->getMessage());
        $tecnicos = [];
    }
    
    // Asegurar que todos los valores sean UTF-8 y sin caracteres problemáticos
    $cleanTecnicos = [];
    foreach ($tecnicos as $t) {
        $clean = [];
        foreach ($t as $k => $v) {
            if (is_string($v)) {
                $v = preg_replace('/[\x00-\x1F\x7F]/u', '', $v);
                if (!mb_check_encoding($v, 'UTF-8')) {
                    $v = mb_convert_encoding($v, 'UTF-8', 'UTF-8');
                }
            }
            $clean[$k] = $v;
        }
        $cleanTecnicos[] = $clean;
    }
    
    $payload = ['success' => true, 'tecnicos' => $cleanTecnicos];
    
    // Verificar que se pueda codificar antes de enviar
    $encoded = json_encode($payload);
    if ($encoded === false) {
        error_log("FATAL: json_encode falló para técnicos de $especialidad. Último error: " . json_last_error_msg());
        // Devolver array vacío como último recurso
        $payload = ['success' => true, 'tecnicos' => []];
    }
    
    return (new Response())->json($payload);
}

    #[OA\Get(
        path: "/v1/usuarios/por-tipo",
        summary: "Obtener usuarios filtrados por tipo",
        tags: ["Usuarios"],
        parameters: [
            new OA\Parameter(name: "tipo", in: "query", required: true, schema: new OA\Schema(type: "string")),
            new OA\Parameter(name: "excluirId", in: "query", required: false, schema: new OA\Schema(type: "string"))
        ],
        responses: [
            new OA\Response(response: 200, description: "Lista de usuarios por tipo"),
            new OA\Response(response: 400, description: "Tipo requerido")
        ]
    )]
public function getByTipo(Request $request): Response
{
    $tipo = $request->query('tipo');
    $excluirId = $request->query('excluirId');
    
    if (!$tipo) {
        throw new DomainException('Tipo de usuario requerido', 400);
    }
    
    error_log("getByTipo: tipo=$tipo, excluirId=$excluirId");
    
    $query = new ObtenerUsuariosPorTipoQuery($tipo, $excluirId);
    $usuarios = $this->obtenerUsuariosPorTipoHandler->handle($query);
    
    error_log("getByTipo: encontrados " . count($usuarios) . " usuarios");
    
    // Asegurar que la respuesta tenga la estructura esperada por el frontend
    $responseData = [
        'success' => true,
        'usuarios' => $usuarios
    ];
    
    return (new Response())->json($responseData);
}
    #[OA\Post(
        path: "/v1/historial-actividades",
        summary: "Registrar una actividad del usuario autenticado",
        tags: ["Usuarios"],
        security: [["bearerAuth" => []]],
        requestBody: new OA\RequestBody(
            required: false,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: "descripcion", type: "string")
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Actividad registrada"),
            new OA\Response(response: 401, description: "No autenticado")
        ]
    )]
public function registrarActividad(Request $request): Response
{
    $data = $request->json();
    $descripcion = $data['descripcion'] ?? 'Actividad no especificada';
    
    // Convertir el ID de sesión a Uuid
    $usuarioId = $_SESSION['ID_Usuario'] ?? null;
    if (!$usuarioId) {
        throw new DomainException('Usuario no autenticado', 401);
    }
    
    $uuid = new Uuid($usuarioId);
    $command = new RegistrarActividadCommand($uuid, $descripcion);
    $this->registrarActividadHandler->handle($command);

    return (new Response())->json(['success' => true, 'message' => 'Actividad registrada']);
}
    #[OA\Get(
        path: "/v1/historial-actividades",
        summary: "Obtener historial de actividades del usuario",
        tags: ["Usuarios"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(name: "usuarioId", in: "query", required: false, schema: new OA\Schema(type: "string"))
        ],
        responses: [
            new OA\Response(response: 200, description: "Historial de actividades"),
            new OA\Response(response: 400, description: "ID de usuario requerido")
        ]
    )]
public function obtenerHistorialActividades(Request $request): Response
{
    $usuarioId = $request->query('usuarioId') ?? $_SESSION['ID_Usuario'] ?? null;
    if (!$usuarioId) {
        throw new DomainException('ID de usuario requerido', 400);
    }

    $uuid = new Uuid($usuarioId);
    $query = new ObtenerHistorialActividadesQuery($uuid);
    $historial = $this->historialHandler->handle($query);

    return (new Response())->json(['success' => true, 'historial' => $historial]);
}
#[OA\Get(
    path: "/v1/administradores",
    summary: "Obtener lista de administradores",
    tags: ["Usuarios"],
    responses: [
        new OA\Response(response: 200, description: "Lista de administradores")
    ]
)]
public function getAdministradores(Request $request): Response
{
    $query = new ObtenerUsuariosPorTipoQuery('Administrador', null);
    $usuarios = $this->obtenerUsuariosPorTipoHandler->handle($query);
    
    error_log("getAdministradores: encontrados " . count($usuarios) . " administradores");
    
    return (new Response())->json([
        'success' => true,
        'administradores' => $usuarios
    ]);
}
   /**
     * Obtiene el código HTTP según el error
     */
    private function estadoRecuperacion(\maquinas_recreativas\Domain\Usuario\Usuario $u): string
    {
        return $u->getContrasenaHash() . '|' . $u->getUsuarioAsignado();
    }

    private function enviarCodigoRecuperacion(string $email): Response
    {
        $usuario = $this->recuperarContrasenaHandler->buscarPorCorreo($email);
        if ($usuario) {
            $codigo = \maquinas_recreativas\Infrastructure\Security\RecoveryToken::create(
                $this->estadoRecuperacion($usuario),
                (string) SECRET_KEY
            );
            (new \maquinas_recreativas\Infrastructure\Services\Email\BrevoEmailService())->enviar(
                $email, '', 'Código de recuperación', "Tu código (válido 15 minutos): {$codigo}"
            );
        }
        // Misma respuesta exista o no la cuenta (evita enumerar usuarios)
        return (new Response())->json([
            'success' => true,
            'message' => 'Si el correo está registrado, recibirás un código de recuperación.'
        ]);
    }

    private function codigoValido(string $email, string $codigo): bool
    {
        $usuario = $this->recuperarContrasenaHandler->buscarPorCorreo($email);
        return $usuario !== null && \maquinas_recreativas\Infrastructure\Security\RecoveryToken::isValid(
            $codigo,
            $this->estadoRecuperacion($usuario),
            (string) SECRET_KEY
        );
    }

    private function codigoInvalido(): Response
    {
        return (new Response())->json(['success' => false, 'message' => 'Código inválido o vencido.'], 400);
    }

    private function getStatusCodeForError(string $errorCode): int
    {
        $map = [
            'USER_NOT_FOUND_BY_EMAIL' => 404,
            'USER_USERNAME_EXISTS' => 409,
            'USER_USERNAME_TOO_SHORT' => 422,
            'USER_INVALID_EMAIL' => 400,
            'INVALID_CREDENTIALS' => 401,
            'USER_INACTIVE' => 403,
            'MISSING_EMAIL' => 400,
            'MISSING_USERNAME' => 400,
            'MISSING_PASSWORD' => 400,
            'MISSING_FIELDS' => 400,
            'LOGIN_ERROR' => 401,
            'INTERNAL_ERROR' => 500
        ];
        
        return $map[$errorCode] ?? 400;
    }

    /**
     * Obtiene mensaje amigable para el usuario
     */
    private function getFriendlyMessage(\Exception $e): string
    {
        $errorCode = $e->getCode();
        
        $messages = [
            'USER_NOT_FOUND_BY_EMAIL' => 'No encontramos una cuenta con este correo electrónico. Verifica que esté registrado.',
            'USER_USERNAME_EXISTS' => 'Este nombre de usuario ya está en uso. Por favor, elige otro.',
            'USER_USERNAME_TOO_SHORT' => 'El nombre de usuario debe tener al menos 3 caracteres.',
            'USER_INVALID_EMAIL' => 'El formato del correo electrónico no es válido. Ejemplo: usuario@correo.com',
            'INVALID_CREDENTIALS' => 'Usuario o contraseña incorrectos. Por favor, verifica tus datos.',
            'USER_INACTIVE' => 'Esta cuenta está desactivada. Contacta al administrador.',
            'MISSING_EMAIL' => 'Por favor, ingresa tu correo electrónico.',
            'MISSING_USERNAME' => 'Por favor, ingresa un nombre de usuario.',
            'MISSING_PASSWORD' => 'Por favor, ingresa una contraseña.',
            'MISSING_FIELDS' => 'Por favor, completa todos los campos requeridos.'
        ];
        
        // Si el mensaje ya es amigable, usarlo
        if (isset($messages[$errorCode])) {
            return $messages[$errorCode];
        }
        
        // Si el mensaje de la excepción no es técnico, usarlo
        $message = $e->getMessage();
        if (!$this->isTechnicalMessage($message)) {
            return $message;
        }
        
        // Mensaje por defecto
        return 'Ha ocurrido un error. Por favor, intenta de nuevo.';
    }

    /**
     * Detecta si un mensaje es técnico
     */
    private function isTechnicalMessage(string $message): bool
    {
        $patterns = [
            '/SQLSTATE/',
            '/PDOException/',
            '/en D:\\\\/',
            '/Stack trace/',
            '/#\d+/',
            '/\/var\/www/',
            '/vendor\//',
            '/No se encontró un usuario/',
            '/Credenciales inválidas/'
        ];
        
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $message)) {
                return true;
            }
        }
        
        return false;
    }
}