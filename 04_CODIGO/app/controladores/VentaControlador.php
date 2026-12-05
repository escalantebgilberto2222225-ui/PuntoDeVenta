<?php
declare(strict_types=1);

class VentaControlador
{
    public function __construct(
        private Producto $producto,
        private Venta $venta
    )
    {
    }

    public function caja(): void
    {
        $carrito = $this->obtenerCarrito();
        $tokenCsrf = $this->obtenerTokenCsrf();
        $mensaje = $_SESSION['mensaje_caja'] ?? null;
        unset($_SESSION['mensaje_caja']);

        require dirname(__DIR__) . '/vistas/ventas/caja.php';
    }

    public function finalizar(): void
    {
        if (!$this->esSolicitudPost()) {
            $this->responderError('Método no permitido.', 405);
        }

        if (!$this->tokenCsrfValido()) {
            $this->responderError('La sesión expiró. Recarga la caja e inténtalo de nuevo.', 419);
        }

        $metodoPago = $_POST['metodo_pago'] ?? '';
        if (
            !is_string($metodoPago) ||
            !in_array($metodoPago, ['efectivo', 'transferencia', 'tarjeta'], true)
        ) {
            $this->responderError('Selecciona un método de pago válido.', 422);
        }

        $carrito = $this->carritoSesion();
        if ($carrito === []) {
            $this->responderError('Agrega al menos un producto antes de finalizar la venta.', 422);
        }

        $idUsuario = $_SESSION['usuario']['id'] ?? null;
        if (!is_int($idUsuario) || $idUsuario < 1) {
            $this->responderError('La sesión del administrador no es válida. Inicia sesión de nuevo.', 401);
        }

        try {
            $idVenta = $this->venta->registrar($idUsuario, $metodoPago, $carrito);
        } catch (DomainException $error) {
            $this->responderError($error->getMessage(), 409);
        }

        unset($_SESSION['carrito_venta']);
        $_SESSION['venta_finalizada'] = [
            'id_venta' => $idVenta,
            'metodo_pago' => $metodoPago,
        ];

        if (!$this->solicitaJson()) {
            header('Location: ?c=ventas&a=finalizada');
            exit;
        }

        $this->responderJson([
            'correcto' => true,
            'mensaje' => 'Venta registrada correctamente.',
            'redireccion' => '?c=ventas&a=finalizada',
        ]);
    }

    public function finalizada(): void
    {
        if (!isset($_SESSION['venta_finalizada'])) {
            header('Location: ?c=ventas&a=caja');
            exit;
        }

        $ventaFinalizada = $_SESSION['venta_finalizada'];
        unset($_SESSION['venta_finalizada']);
        require dirname(__DIR__) . '/vistas/ventas/finalizada.php';
    }

    public function agregarCodigo(): void
    {
        if (!$this->esSolicitudPost()) {
            $this->responderError('Método no permitido.', 405);
        }

        if (!$this->tokenCsrfValido()) {
            $this->responderError('La sesión expiró. Recarga la caja e inténtalo de nuevo.', 419);
        }

        $codigo = $_POST['codigo_barras'] ?? '';
        if (!is_string($codigo) || trim($codigo) === '' || strlen(trim($codigo)) > 30) {
            $this->responderError('Escribe o escanea un código de barras válido.', 422);
        }

        $codigo = trim($codigo);
        $producto = $this->producto->buscarDisponiblePorCodigo($codigo);

        if ($producto === null) {
            $this->responderError('No se encontró un producto activo con ese código.');
        }

        $idProducto = (int) $producto['id_producto'];
        $carritoSesion = $this->carritoSesion();
        $cantidadActual = $carritoSesion[$idProducto] ?? 0;
        $disponible = (int) $producto['stock_disponible'];

        if ($cantidadActual >= $disponible) {
            $this->responderError('No hay más unidades disponibles de este producto.');
        }

        $carritoSesion[$idProducto] = $cantidadActual + 1;
        $_SESSION['carrito_venta'] = $carritoSesion;

        $this->responderExito($producto['nombre'] . ' agregado al carrito.');
    }

    public function quitar(): void
    {
        if (!$this->esSolicitudPost()) {
            $this->responderError('Método no permitido.', 405);
        }

        if (!$this->tokenCsrfValido()) {
            $this->responderError('La sesión expiró. Recarga la caja e inténtalo de nuevo.', 419);
        }

        $idEntrada = $_POST['id_producto'] ?? null;
        $idProducto = is_string($idEntrada)
            ? filter_var($idEntrada, FILTER_VALIDATE_INT)
            : false;
        if ($idProducto === false || $idProducto < 1) {
            $this->responderError('Producto no válido.', 422);
        }

        $carritoSesion = $this->carritoSesion();
        if (isset($carritoSesion[$idProducto])) {
            if ($carritoSesion[$idProducto] > 1) {
                $carritoSesion[$idProducto]--;
            } else {
                unset($carritoSesion[$idProducto]);
            }
        }

        $_SESSION['carrito_venta'] = $carritoSesion;
        $this->responderExito('Se actualizó el carrito.');
    }

    public function limpiar(): void
    {
        if (!$this->esSolicitudPost()) {
            $this->responderError('Método no permitido.', 405);
        }

        if (!$this->tokenCsrfValido()) {
            $this->responderError('La sesión expiró. Recarga la caja e inténtalo de nuevo.', 419);
        }

        $_SESSION['carrito_venta'] = [];
        $this->responderExito('Se vació el carrito.');
    }

    private function obtenerCarrito(): array
    {
        $carritoSesion = $this->carritoSesion();
        $productos = $this->producto->obtenerParaCarrito(array_keys($carritoSesion));
        $carrito = [];
        $total = 0.0;

        foreach ($carritoSesion as $idProducto => $cantidad) {
            if (!isset($productos[$idProducto])) {
                unset($_SESSION['carrito_venta'][$idProducto]);
                continue;
            }

            $producto = $productos[$idProducto];
            $precio = (float) $producto['precio_venta'];
            $subtotal = $precio * $cantidad;
            $total += $subtotal;
            $carrito[] = [
                'id_producto' => (int) $idProducto,
                'codigo_barras' => $producto['codigo_barras'],
                'nombre' => $producto['nombre'],
                'marca' => $producto['marca'],
                'escala' => $producto['escala'],
                'precio_venta' => $precio,
                'cantidad' => $cantidad,
                'stock_disponible' => (int) $producto['stock_disponible'],
                'subtotal' => $subtotal,
            ];
        }

        return ['productos' => $carrito, 'total' => $total];
    }

    private function carritoSesion(): array
    {
        if (!isset($_SESSION['carrito_venta']) || !is_array($_SESSION['carrito_venta'])) {
            $_SESSION['carrito_venta'] = [];
        }

        $carrito = [];
        foreach ($_SESSION['carrito_venta'] as $idProducto => $cantidad) {
            $id = filter_var($idProducto, FILTER_VALIDATE_INT);
            $cantidadValida = filter_var($cantidad, FILTER_VALIDATE_INT);
            if ($id !== false && $id > 0 && $cantidadValida !== false && $cantidadValida > 0) {
                $carrito[$id] = $cantidadValida;
            }
        }

        $_SESSION['carrito_venta'] = $carrito;
        return $carrito;
    }

    private function esSolicitudPost(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
    }

    private function obtenerTokenCsrf(): string
    {
        $_SESSION['token_csrf'] ??= bin2hex(random_bytes(32));
        return $_SESSION['token_csrf'];
    }

    private function tokenCsrfValido(): bool
    {
        $token = $_POST['token_csrf'] ?? '';

        return is_string($token)
            && isset($_SESSION['token_csrf'])
            && hash_equals($_SESSION['token_csrf'], $token);
    }

    private function responderExito(string $mensaje): void
    {
        if (!$this->solicitaJson()) {
            $_SESSION['mensaje_caja'] = $mensaje;
            header('Location: ?c=ventas&a=caja');
            exit;
        }

        $carrito = $this->obtenerCarrito();
        $this->responderJson([
            'correcto' => true,
            'mensaje' => $mensaje,
            'carrito' => $carrito['productos'],
            'total' => $carrito['total'],
        ]);
    }

    private function responderError(string $mensaje, int $estado = 422): void
    {
        if (!$this->solicitaJson()) {
            $_SESSION['mensaje_caja'] = $mensaje;
            header('Location: ?c=ventas&a=caja');
            exit;
        }

        $this->responderJson([
            'correcto' => false,
            'mensaje' => $mensaje,
        ], $estado);
    }

    private function solicitaJson(): bool
    {
        $acepta = $_SERVER['HTTP_ACCEPT'] ?? '';
        return is_string($acepta) && str_contains($acepta, 'application/json');
    }

    private function responderJson(array $datos, int $estado = 200): void
    {
        http_response_code($estado);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        exit;
    }
}
