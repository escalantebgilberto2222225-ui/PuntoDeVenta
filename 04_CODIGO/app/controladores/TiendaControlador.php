<?php
declare(strict_types=1);

class TiendaControlador
{
    public function __construct(
        private Producto $producto,
        private Pedido $pedido,
        private ?Venta $venta = null
    ) {
    }

    public function index(): void
    {
        $idUsuario = $this->idUsuario();
        $busqueda = $_GET['q'] ?? '';
        $busqueda = is_string($busqueda) ? trim($busqueda) : '';
        $productos = $this->producto->listarActivos($busqueda);
        $carrito = $this->pedido->obtenerCarrito($idUsuario);
        $pedidos = $this->pedido->listarParaUsuario($idUsuario);
        $tokenCsrf = $this->obtenerTokenCsrf();
        $mensaje = $_SESSION['mensaje_tienda'] ?? null;
        unset($_SESSION['mensaje_tienda']);

        require dirname(__DIR__) . '/vistas/tienda/inicio.php';
    }

    public function agregar(): void
    {
        $this->validarPost();
        $idProducto = $this->idDesdePost('id_producto');

        try {
            $this->pedido->agregarAlCarrito($this->idUsuario(), $idProducto);
            $this->redirigirConMensaje('Producto agregado al carrito.', false);
        } catch (DomainException $error) {
            $this->redirigirConMensaje($error->getMessage(), true);
        }
    }

    public function actualizar(): void
    {
        $this->validarPost();
        $idProducto = $this->idDesdePost('id_producto');
        $cantidad = $this->idDesdePost('cantidad', true);

        try {
            $this->pedido->actualizarCantidad($this->idUsuario(), $idProducto, $cantidad);
            $this->redirigirConMensaje('Se actualizó el carrito.', false);
        } catch (DomainException $error) {
            $this->redirigirConMensaje($error->getMessage(), true);
        }
    }

    public function quitar(): void
    {
        $this->validarPost();
        $idProducto = $this->idDesdePost('id_producto');
        $this->pedido->actualizarCantidad($this->idUsuario(), $idProducto, 0);
        $this->redirigirConMensaje('Producto eliminado del carrito.', false);
    }

    public function cancelarPedido(): void
    {
        $this->validarPost();
        $idPedido = $this->idDesdePost('id_pedido');

        try {
            $this->pedido->cancelarPendiente($idPedido, $this->idUsuario());
            $this->redirigirConMensaje('Se canceló el pedido y se liberaron las existencias.', false);
        } catch (DomainException $error) {
            $this->redirigirConMensaje($error->getMessage(), true);
        }
    }

    public function finalizar(): void
    {
        $this->validarPost();
        $metodoPago = $_POST['metodo_pago'] ?? '';

        if (!is_string($metodoPago)) {
            $this->redirigirConMensaje('Selecciona una forma de pago válida.', true);
        }

        try {
            $idPedido = $this->pedido->crearDesdeCarrito($this->idUsuario(), $metodoPago);
        } catch (DomainException $error) {
            $this->redirigirConMensaje($error->getMessage(), true);
        }

        header('Location: ?c=tienda&a=pedido&id=' . $idPedido);
        exit;
    }

    public function pedido(): void
    {
        $idPedido = isset($_GET['id']) && is_string($_GET['id'])
            ? filter_var($_GET['id'], FILTER_VALIDATE_INT)
            : false;

        if ($idPedido === false || $idPedido < 1) {
            http_response_code(404);
            exit('Pedido no encontrado.');
        }

        $pedido = $this->pedido->buscarParaUsuario((int) $idPedido, $this->idUsuario());
        if ($pedido === null) {
            http_response_code(404);
            exit('Pedido no encontrado.');
        }

        $tokenCsrf = $this->obtenerTokenCsrf();
        require dirname(__DIR__) . '/vistas/tienda/pedido.php';
    }

    public function descargarTicket(): void
    {
        $idPedido = isset($_GET['id']) && is_string($_GET['id'])
            ? filter_var($_GET['id'], FILTER_VALIDATE_INT)
            : false;

        if ($idPedido === false || $idPedido < 1) {
            http_response_code(404);
            exit('Pedido no encontrado.');
        }

        $pedido = $this->pedido->buscarParaUsuario((int) $idPedido, $this->idUsuario());
        if (
            $pedido === null
            || $pedido['estado'] !== 'pagado'
            || empty($pedido['id_venta'])
            || $this->venta === null
        ) {
            http_response_code(404);
            exit('El ticket no está disponible.');
        }

        $venta = $this->venta->obtenerPorId((int) $pedido['id_venta']);
        if ($venta === null) {
            http_response_code(404);
            exit('Venta no encontrada.');
        }

        require_once dirname(__DIR__) . '/reportes/GeneradorPdf.php';
        $pdf = new GeneradorPdf();
        $pdf->linea('LEONWHEELS', 18);
        $pdf->linea('TICKET DE COMPRA', 14);
        $pdf->linea('========================================', 9);
        $pdf->linea('Pedido #' . (int) $pedido['id_pedido'], 11);
        $pdf->linea('Venta #' . (int) $venta['id_venta'], 11);
        $pdf->linea('Fecha: ' . (string) $venta['fecha'], 9);
        $pdf->linea('Pago: ' . ucfirst((string) $venta['metodo_pago']), 9);
        $pdf->linea('----------------------------------------', 9);

        foreach ($venta['lineas'] as $linea) {
            $nombre = trim((string) $linea['nombre']);
            if (strlen($nombre) > 28) {
                $nombre = substr($nombre, 0, 25) . '...';
            }
            $pdf->linea($nombre, 9);
            $pdf->linea(
                '  ' . (int) $linea['cantidad'] . ' x $'
                . number_format((float) $linea['precio_unitario'], 2)
                . '                    $'
                . number_format((float) $linea['subtotal'], 2),
                9
            );
        }

        $pdf->linea('----------------------------------------', 9);
        $pdf->linea('TOTAL: $' . number_format((float) $venta['total'], 2), 14);
        $pdf->linea('========================================', 9);
        $pdf->linea('Gracias por su compra!', 10);
        $pdf->generar('ticket-compra-' . (int) $pedido['id_pedido'] . '.pdf');
    }

    private function validarPost(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            exit('Método no permitido.');
        }

        $token = $_POST['token_csrf'] ?? '';
        if (
            !is_string($token) ||
            !isset($_SESSION['token_csrf']) ||
            !hash_equals($_SESSION['token_csrf'], $token)
        ) {
            $this->redirigirConMensaje('La sesión expiró. Recarga la tienda e inténtalo de nuevo.', true);
        }
    }

    private function idDesdePost(string $campo, bool $permiteCero = false): int
    {
        $valor = $_POST[$campo] ?? null;
        $id = is_string($valor) ? filter_var($valor, FILTER_VALIDATE_INT) : false;
        $minimo = $permiteCero ? 0 : 1;

        if ($id === false || $id < $minimo) {
            $this->redirigirConMensaje('La información del producto no es válida.', true);
        }

        return (int) $id;
    }

    private function idUsuario(): int
    {
        $idUsuario = $_SESSION['usuario']['id'] ?? null;
        if (!is_int($idUsuario) || $idUsuario < 1) {
            http_response_code(401);
            exit('Inicia sesión para continuar.');
        }

        return $idUsuario;
    }

    private function obtenerTokenCsrf(): string
    {
        $_SESSION['token_csrf'] ??= bin2hex(random_bytes(32));
        return $_SESSION['token_csrf'];
    }

    private function redirigirConMensaje(string $mensaje, bool $esError): void
    {
        $_SESSION['mensaje_tienda'] = [
            'texto' => $mensaje,
            'error' => $esError,
        ];
        header('Location: ?c=tienda&a=index');
        exit;
    }
}
