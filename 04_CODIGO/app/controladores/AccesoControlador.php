<?php
declare(strict_types=1);

class AccesoControlador
{
    public function __construct(private Usuario $usuario)
    {
    }

    public function iniciar(): void
    {
        $error = !empty($_SESSION['sesion_expirada'])
            ? 'Tu sesión terminó por inactividad. Inicia sesión de nuevo.'
            : null;
        unset($_SESSION['sesion_expirada']);

        $this->mostrarFormulario($error);
    }

    public function crear(): void
    {
        $error = $_SESSION['error_crear_cuenta'] ?? null;
        unset($_SESSION['error_crear_cuenta']);
        $datos = $_SESSION['datos_crear_cuenta'] ?? [];
        unset($_SESSION['datos_crear_cuenta']);

        $_SESSION['token_csrf'] ??= bin2hex(random_bytes(32));
        $tokenCsrf = $_SESSION['token_csrf'];
        require dirname(__DIR__) . '/vistas/acceso/crear_cuenta.php';
    }

    public function crearAdministrador(): void
    {
        $error = $_SESSION['error_crear_administrador'] ?? null;
        unset($_SESSION['error_crear_administrador']);
        $datos = $_SESSION['datos_crear_administrador'] ?? [];
        unset($_SESSION['datos_crear_administrador']);

        $_SESSION['token_csrf'] ??= bin2hex(random_bytes(32));
        $tokenCsrf = $_SESSION['token_csrf'];
        require dirname(__DIR__) . '/vistas/administrador/crear_cuenta.php';
    }

    public function registrar(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Método no permitido');
        }

        $token = $_POST['token_csrf'] ?? '';
        if (
            !is_string($token) ||
            !isset($_SESSION['token_csrf']) ||
            !hash_equals($_SESSION['token_csrf'], $token)
        ) {
            $_SESSION['error_crear_cuenta'] = 'La sesión expiró. Intenta de nuevo.';
            header('Location: ?c=acceso&a=crear');
            exit;
        }

        $datosCuenta = $this->validarDatosCuenta(
            'datos_crear_cuenta',
            'error_crear_cuenta',
            '?c=acceso&a=crear'
        );

        try {
            $idUsuario = $this->usuario->crearCliente([
                'nombre' => $datosCuenta['nombre'],
                'apellido' => $datosCuenta['apellido'],
                'correo' => $datosCuenta['correo'],
                'telefono' => $datosCuenta['telefono'],
                'contrasena' => password_hash($datosCuenta['contrasena'], PASSWORD_DEFAULT),
            ]);
        } catch (PDOException $error) {
            if ((int) $error->getCode() === 23000) {
                $this->redirigirError(
                    'Ya existe una cuenta con esos datos.',
                    'error_crear_cuenta',
                    '?c=acceso&a=crear'
                );
            }
            throw $error;
        }

        unset($_SESSION['datos_crear_cuenta']);
        session_regenerate_id(true);
        $_SESSION['usuario'] = [
            'id' => $idUsuario,
            'nombre' => $datosCuenta['nombre'],
            'rol' => 'cliente',
        ];
        unset($_SESSION['token_csrf']);

        header('Location: ?c=tienda&a=index');
        exit;
    }

    public function registrarAdministrador(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Método no permitido');
        }

        $token = $_POST['token_csrf'] ?? '';
        if (
            !is_string($token) ||
            !isset($_SESSION['token_csrf']) ||
            !hash_equals($_SESSION['token_csrf'], $token)
        ) {
            $_SESSION['error_crear_administrador'] = 'La sesión expiró. Intenta de nuevo.';
            header('Location: ?c=admin&a=crearCuenta');
            exit;
        }

        $datosCuenta = $this->validarDatosCuenta(
            'datos_crear_administrador',
            'error_crear_administrador',
            '?c=admin&a=crearCuenta'
        );

        try {
            $this->usuario->crearAdministrador([
                'nombre' => $datosCuenta['nombre'],
                'apellido' => $datosCuenta['apellido'],
                'correo' => $datosCuenta['correo'],
                'telefono' => $datosCuenta['telefono'],
                'contrasena' => password_hash($datosCuenta['contrasena'], PASSWORD_DEFAULT),
            ]);
        } catch (PDOException $error) {
            if ((int) $error->getCode() === 23000) {
                $this->redirigirError(
                    'Ya existe una cuenta con esos datos.',
                    'error_crear_administrador',
                    '?c=admin&a=crearCuenta'
                );
            }
            throw $error;
        }

        unset($_SESSION['datos_crear_administrador']);
        $_SESSION['mensaje_admin'] = [
            'texto' => 'La cuenta de administrador se creó correctamente.',
            'error' => false,
        ];

        header('Location: ?c=admin&a=inicio');
        exit;
    }

    private function validarDatosCuenta(
        string $claveDatos,
        string $claveError,
        string $rutaError
    ): array {
        $nombre = trim((string) ($_POST['nombre'] ?? ''));
        $apellido = trim((string) ($_POST['apellido'] ?? ''));
        $correo = strtolower(trim((string) ($_POST['correo'] ?? '')));
        $telefono = trim((string) ($_POST['telefono'] ?? ''));
        $contrasena = (string) ($_POST['contrasena'] ?? '');
        $confirmacion = (string) ($_POST['confirmar_contrasena'] ?? '');

        $_SESSION[$claveDatos] = [
            'nombre' => $nombre,
            'apellido' => $apellido,
            'correo' => $correo,
            'telefono' => $telefono,
        ];

        if (
            $nombre === '' ||
            strlen($nombre) > 60 ||
            $apellido === '' ||
            strlen($apellido) > 60
        ) {
            $this->redirigirError('Escribe tu nombre y apellido.', $claveError, $rutaError);
        }

        if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || strlen($correo) > 100) {
            $this->redirigirError('Escribe un correo electrónico válido.', $claveError, $rutaError);
        }

        if ($telefono !== '' && (strlen($telefono) > 15 || !preg_match('/^[0-9+() -]+$/', $telefono))) {
            $this->redirigirError('Escribe un teléfono válido.', $claveError, $rutaError);
        }

        if (strlen($contrasena) < 8) {
            $this->redirigirError(
                'La contraseña debe tener al menos 8 caracteres.',
                $claveError,
                $rutaError
            );
        }

        if (!hash_equals($contrasena, $confirmacion)) {
            $this->redirigirError('Las contraseñas no coinciden.', $claveError, $rutaError);
        }

        if (!$this->usuario->correoDisponible($correo)) {
            $this->redirigirError(
                'Ya existe una cuenta con ese correo electrónico.',
                $claveError,
                $rutaError
            );
        }

        return [
            'nombre' => $nombre,
            'apellido' => $apellido,
            'correo' => $correo,
            'telefono' => $telefono !== '' ? $telefono : null,
            'contrasena' => $contrasena,
        ];
    }

    private function redirigirError(
        string $mensaje,
        string $claveError,
        string $rutaError
    ): void {
        $_SESSION[$claveError] = $mensaje;
        header("Location: {$rutaError}");
        exit;
    }

    public function autenticar(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Método no permitido');
        }

        $token = $_POST['token_csrf'] ?? '';

        if (
            !is_string($token) ||
            !isset($_SESSION['token_csrf']) ||
            !hash_equals($_SESSION['token_csrf'], $token)
        ) {
            $this->mostrarFormulario('La sesión expiró. Intenta de nuevo.');
            return;
        }

        $correo = $_POST['correo'] ?? '';
        $contrasena = $_POST['contrasena'] ?? '';

        if (!is_string($correo) || !is_string($contrasena)) {
            $this->mostrarFormulario('Correo o contraseña incorrectos.');
            return;
        }

        $usuario = $this->usuario->buscarPorCorreo(trim($correo));

        if (
            $usuario === null ||
            !password_verify($contrasena, $usuario['contrasena'])
        ) {
            $this->mostrarFormulario('Correo o contraseña incorrectos.');
            return;
        }

        if (!in_array($usuario['rol'], ['administrador', 'cliente'], true)) {
            http_response_code(403);
            exit('El usuario tiene un rol no permitido.');
        }

        session_regenerate_id(true);

        $_SESSION['usuario'] = [
            'id' => (int) $usuario['id_usuario'],
            'nombre' => $usuario['nombre'],
            'rol' => $usuario['rol'],
        ];

        unset($_SESSION['token_csrf']);

        if ($usuario['rol'] === 'administrador') {
            header('Location: ?c=admin&a=inicio');
            exit;
        }

        header('Location: ?c=tienda&a=index');
        exit;
    }

    private function mostrarFormulario(?string $error = null): void
    {
        $_SESSION['token_csrf'] ??= bin2hex(random_bytes(32));
        $tokenCsrf = $_SESSION['token_csrf'];

        require dirname(__DIR__) . '/vistas/acceso/iniciar_sesion.php';
    }
}