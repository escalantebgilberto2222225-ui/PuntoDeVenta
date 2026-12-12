<?php
declare(strict_types=1);

class VentaControlador
{
    public function __construct(
        private Producto $producto,
        private Venta $venta,
        private ?Pedido $pedido = null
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
        $_SESSION['ultima_venta_pdf'] = (int) $ventaFinalizada['id_venta'];
        require dirname(__DIR__) . '/vistas/ventas/finalizada.php';
    }

    public function descargarTicket(): void
    {
        $idEntrada = $_GET['id'] ?? null;
        $idVenta = is_string($idEntrada)
            ? filter_var($idEntrada, FILTER_VALIDATE_INT)
            : false;

        if ($idVenta === false || $idVenta < 1) {
            http_response_code(400);
            exit('Venta no válida.');
        }

        $ultimaVenta = $_SESSION['ultima_venta_pdf'] ?? null;
        if (!is_int($ultimaVenta) || $ultimaVenta !== $idVenta) {
            http_response_code(403);
            exit('No puedes descargar ese ticket.');
        }

        $venta = $this->venta->obtenerPorId($idVenta);
        if ($venta === null) {
            http_response_code(404);
            exit('Venta no encontrada.');
        }

        require_once dirname(__DIR__) . '/reportes/GeneradorPdf.php';
        $pdf = new GeneradorPdf();
        $pdf->linea('LEONWHEELS', 18);
        $pdf->linea('TICKET DE VENTA', 14);
        $pdf->linea('========================================', 9);
        $pdf->linea('Venta #' . $idVenta, 11);
        $pdf->linea('Fecha: ' . (string) $venta['fecha'], 9);
        $pdf->linea('Pago: ' . ucfirst((string) $venta['metodo_pago']), 9);
        $pdf->linea('Estado: ' . ucfirst((string) $venta['estado']), 9);
        $pdf->linea('----------------------------------------', 9);

        foreach ($venta['lineas'] as $linea) {
            $nombre = $this->acortar((string) $linea['nombre'], 28);
            $pdf->linea($nombre, 9);
            $cantidad = (int) $linea['cantidad'];
            $precio = (float) $linea['precio_unitario'];
            $subtotal = (float) $linea['subtotal'];
            $pdf->linea(
                '  ' . $cantidad . ' x $' . number_format($precio, 2)
                . '                    $' . number_format($subtotal, 2),
                9
            );
            $pdf->linea('  Codigo: ' . (string) $linea['codigo_barras'], 8);
        }

        $pdf->linea('----------------------------------------', 9);
        $pdf->linea('TOTAL: $' . number_format((float) $venta['total'], 2), 14);
        $pdf->linea('========================================', 9);
        $pdf->linea('Gracias por su compra!', 10);

        $pdf->generar('ticket-venta-' . $idVenta . '.pdf');
    }

    public function descargarReporteAdministrador(): void
    {
        require_once dirname(__DIR__) . '/reportes/GeneradorPdf.php';

        $resumen = $this->venta->obtenerResumenAdministrador();
        $alertas = $this->producto->listarAlertasDeStock();
        $inventario = $this->producto->listarParaAdministrador();
        $pendientes = $this->pedido !== null
            ? $this->pedido->listarPendientesParaAdministrador()
            : [];

        $pdf = new GeneradorPdf();
        $pdf->linea('LEONWHEELS', 18);
        $pdf->linea('REPORTE GENERAL DE ADMINISTRACION', 14);
        $pdf->linea('Generado: ' . date('d/m/Y H:i'), 9);
        $pdf->linea('========================================', 9);
        $pdf->linea('RESUMEN', 12);
        $pdf->linea('Ventas registradas: ' . $resumen['ventas'], 10);
        $pdf->linea('Ventas de hoy: ' . $resumen['ventas_hoy'], 10);
        $pdf->linea('Importe total: $' . number_format($resumen['importe_total'], 2), 10);
        $pdf->linea('Importe vendido hoy: $' . number_format($resumen['importe_hoy'], 2), 10);
        $pdf->linea('Pedidos pendientes: ' . count($pendientes), 10);
        $pdf->linea('Productos con stock bajo: ' . count($alertas), 10);
        $pdf->linea('----------------------------------------', 9);
        $pdf->linea('STOCK BAJO', 12);

        if ($alertas === []) {
            $pdf->linea('No hay productos con stock bajo.', 10);
        } else {
            foreach ($alertas as $producto) {
                $sinStock = (int) $producto['stock_disponible'] === 0;
                $pdf->linea(
                    $this->acortar((string) $producto['nombre'], 31)
                    . ' | ' . ($sinStock ? 'SIN STOCK' : 'BAJO')
                    . ' | Disp: ' . (int) $producto['stock_disponible']
                    . ' | Min: ' . (int) $producto['stock_minimo'],
                    9
                );
            }
        }

        $pdf->linea('----------------------------------------', 9);
        $pdf->linea('PEDIDOS PENDIENTES', 12);
        if ($pendientes === []) {
            $pdf->linea('No hay pedidos pendientes.', 10);
        } else {
            foreach ($pendientes as $pedido) {
                $pdf->linea(
                    'Pedido #' . (int) $pedido['id_pedido']
                    . ' | ' . $this->acortar((string) $pedido['nombre_cliente'], 18)
                    . ' | $' . number_format((float) $pedido['total'], 2),
                    9
                );
            }
        }

        $pdf->nuevaPagina();
        $pdf->linea('REPORTE DE INVENTARIO', 14);
        $pdf->linea('Generado: ' . date('d/m/Y H:i'), 9);
        $pdf->linea('========================================', 9);

        foreach ($inventario as $producto) {
            $estado = (int) $producto['activo'] !== 1
                ? 'INACTIVO'
                : ((int) $producto['stock_disponible'] <= (int) $producto['stock_minimo']
                    ? 'BAJO'
                    : 'OK');
            $pdf->linea(
                $this->acortar((string) $producto['nombre'], 28)
                . ' | ' . $estado
                . ' | Disp: ' . (int) $producto['stock_disponible']
                . ' | Min: ' . (int) $producto['stock_minimo']
                . ' | $' . number_format((float) $producto['precio_venta'], 2),
                8
            );
        }

        $pdf->nuevaPagina();
        $pdf->linea('ULTIMAS VENTAS', 14);
        $pdf->linea('========================================', 9);
        if ($resumen['recientes'] === []) {
            $pdf->linea('No hay ventas registradas.', 10);
        } else {
            foreach ($resumen['recientes'] as $venta) {
                $pdf->linea(
                    'Venta #' . (int) $venta['id_venta']
                    . ' | ' . (string) $venta['fecha']
                    . ' | ' . ucfirst((string) $venta['metodo_pago'])
                    . ' | $' . number_format((float) $venta['total'], 2),
                    9
                );
            }
        }

        $pdf->generar('reporte-administrador-' . date('Y-m-d') . '.pdf');
    }

    private function acortar(string $texto, int $longitud): string
    {
        $texto = trim($texto);
        if (strlen($texto) <= $longitud) {
            return $texto;
        }
        return substr($texto, 0, max(0, $longitud - 3)) . '...';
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
