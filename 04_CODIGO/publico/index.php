<?php
declare(strict_types=1);

ini_set('session.gc_maxlifetime', '14400');
session_start();
$ultimaActividad = $_SESSION['ultima_actividad'] ?? null;
if (is_int($ultimaActividad) && time() - $ultimaActividad > 14400) {
    $_SESSION = [];
    session_regenerate_id(true);
    $_SESSION['sesion_expirada'] = true;
}
$_SESSION['ultima_actividad'] = time();

$pdo = require dirname(__DIR__) . '/configuracion/base_datos.php';

require dirname(__DIR__) . '/app/modelos/Producto.php';
require dirname(__DIR__) . '/app/modelos/Pedido.php';
require dirname(__DIR__) . '/app/modelos/Venta.php';
require dirname(__DIR__) . '/app/modelos/Usuario.php';
require dirname(__DIR__) . '/app/controladores/ProductoControlador.php';
require dirname(__DIR__) . '/app/controladores/TiendaControlador.php';
require dirname(__DIR__) . '/app/controladores/PedidoControlador.php';
require dirname(__DIR__) . '/app/controladores/AccesoControlador.php';
require dirname(__DIR__) . '/app/controladores/VentaControlador.php';

function exigirRol(string $rol): void
{
    if (!isset($_SESSION['usuario'])) {
        header('Location: ?c=acceso&a=iniciar');
        exit;
    }

    if ($_SESSION['usuario']['rol'] !== $rol) {
        http_response_code(403);
        $rolActual = $_SESSION['usuario']['rol'] === 'administrador'
            ? 'administrador'
            : 'cliente';
        $rolSolicitado = $rol === 'administrador' ? 'administración' : 'clientes';
        require dirname(__DIR__) . '/app/vistas/acceso/sin_acceso.php';
        exit;
    }
}

$rutas = [
    'acceso' => [
        'iniciar' => static function () use ($pdo): void {
            (new AccesoControlador(new Usuario($pdo)))->iniciar();
        },
        'autenticar' => static function () use ($pdo): void {
            (new AccesoControlador(new Usuario($pdo)))->autenticar();
        },
        'crear' => static function () use ($pdo): void {
            (new AccesoControlador(new Usuario($pdo)))->crear();
        },
        'registrar' => static function () use ($pdo): void {
            (new AccesoControlador(new Usuario($pdo)))->registrar();
        },
    ],
    'productos' => [
        'index' => static function () use ($pdo): void {
            (new ProductoController(new Producto($pdo)))->index();
        },
        'administrar' => static function () use ($pdo): void {
            exigirRol('administrador');
            (new ProductoController(new Producto($pdo)))->administrar();
        },
        'nuevo' => static function () use ($pdo): void {
            exigirRol('administrador');
            (new ProductoController(new Producto($pdo)))->nuevo();
        },
        'guardar' => static function () use ($pdo): void {
            exigirRol('administrador');
            (new ProductoController(new Producto($pdo)))->guardar();
        },
        'imagen' => static function () use ($pdo): void {
            exigirRol('administrador');
            (new ProductoController(new Producto($pdo)))->actualizarImagen();
        },
        'aumentarStock' => static function () use ($pdo): void {
            exigirRol('administrador');
            (new ProductoController(new Producto($pdo)))->aumentarStock();
        },
        'catalogos' => static function () use ($pdo): void {
            exigirRol('administrador');
            (new ProductoController(new Producto($pdo)))->catalogos();
        },
        'guardarMarca' => static function () use ($pdo): void {
            exigirRol('administrador');
            (new ProductoController(new Producto($pdo)))->guardarMarca();
        },
        'actualizarMarca' => static function () use ($pdo): void {
            exigirRol('administrador');
            (new ProductoController(new Producto($pdo)))->actualizarMarca();
        },
        'guardarEscala' => static function () use ($pdo): void {
            exigirRol('administrador');
            (new ProductoController(new Producto($pdo)))->guardarEscala();
        },
        'actualizarEscala' => static function () use ($pdo): void {
            exigirRol('administrador');
            (new ProductoController(new Producto($pdo)))->actualizarEscala();
        },
        'eliminar' => static function () use ($pdo): void {
            exigirRol('administrador');
            (new ProductoController(new Producto($pdo)))->eliminar();
        },
    ],
    'tienda' => [
        'index' => static function () use ($pdo): void {
            exigirRol('cliente');
            (new TiendaControlador(new Producto($pdo), new Pedido($pdo)))->index();
        },
        'agregar' => static function () use ($pdo): void {
            exigirRol('cliente');
            (new TiendaControlador(new Producto($pdo), new Pedido($pdo)))->agregar();
        },
        'actualizar' => static function () use ($pdo): void {
            exigirRol('cliente');
            (new TiendaControlador(new Producto($pdo), new Pedido($pdo)))->actualizar();
        },
        'quitar' => static function () use ($pdo): void {
            exigirRol('cliente');
            (new TiendaControlador(new Producto($pdo), new Pedido($pdo)))->quitar();
        },
        'finalizar' => static function () use ($pdo): void {
            exigirRol('cliente');
            (new TiendaControlador(new Producto($pdo), new Pedido($pdo)))->finalizar();
        },
        'pedido' => static function () use ($pdo): void {
            exigirRol('cliente');
            (new TiendaControlador(new Producto($pdo), new Pedido($pdo)))->pedido();
        },
        'descargarTicket' => static function () use ($pdo): void {
            exigirRol('cliente');
            (new TiendaControlador(
                new Producto($pdo),
                new Pedido($pdo),
                new Venta($pdo)
            ))->descargarTicket();
        },
        'cancelarPedido' => static function () use ($pdo): void {
            exigirRol('cliente');
            (new TiendaControlador(new Producto($pdo), new Pedido($pdo)))->cancelarPedido();
        },
    ],
    'ventas' => [
        'caja' => static function () use ($pdo): void {
            exigirRol('administrador');
            (new VentaControlador(new Producto($pdo), new Venta($pdo)))->caja();
        },
        'finalizar' => static function () use ($pdo): void {
            exigirRol('administrador');
            (new VentaControlador(new Producto($pdo), new Venta($pdo)))->finalizar();
        },
        'finalizada' => static function () use ($pdo): void {
            exigirRol('administrador');
            (new VentaControlador(new Producto($pdo), new Venta($pdo)))->finalizada();
        },
        'agregarCodigo' => static function () use ($pdo): void {
            exigirRol('administrador');
            (new VentaControlador(new Producto($pdo), new Venta($pdo)))->agregarCodigo();
        },
        'quitar' => static function () use ($pdo): void {
            exigirRol('administrador');
            (new VentaControlador(new Producto($pdo), new Venta($pdo)))->quitar();
        },
        'limpiar' => static function () use ($pdo): void {
            exigirRol('administrador');
            (new VentaControlador(new Producto($pdo), new Venta($pdo)))->limpiar();
        },
        'ticket' => static function () use ($pdo): void {
            exigirRol('administrador');
            (new VentaControlador(new Producto($pdo), new Venta($pdo)))->descargarTicket();
        },
        'reporteAdministrador' => static function () use ($pdo): void {
            exigirRol('administrador');
            (new VentaControlador(
                new Producto($pdo),
                new Venta($pdo),
                new Pedido($pdo)
            ))->descargarReporteAdministrador();
        },
    ],
    'admin' => [
        'inicio' => static function () use ($pdo): void {
            exigirRol('administrador');

            $nombre = $_SESSION['usuario']['nombre'];
            $pedidosNuevos = (new Pedido($pdo))->listarPendientesParaAdministrador();
            $alertasStock = (new Producto($pdo))->listarAlertasDeStock();
            $tokenCsrf = $_SESSION['token_csrf'] ??= bin2hex(random_bytes(32));
            $mensajeAdmin = $_SESSION['mensaje_admin'] ?? null;
            unset($_SESSION['mensaje_admin']);
            require dirname(__DIR__) . '/app/vistas/administrador/inicio.php';
        },
        'crearCuenta' => static function () use ($pdo): void {
            exigirRol('administrador');
            (new AccesoControlador(new Usuario($pdo)))->crearAdministrador();
        },
        'registrarCuenta' => static function () use ($pdo): void {
            exigirRol('administrador');
            (new AccesoControlador(new Usuario($pdo)))->registrarAdministrador();
        },
    ],
    'pedidos' => [
        'confirmarPago' => static function () use ($pdo): void {
            exigirRol('administrador');
            (new PedidoControlador(new Pedido($pdo)))->confirmarPago();
        },
        'cancelar' => static function () use ($pdo): void {
            exigirRol('administrador');
            (new PedidoControlador(new Pedido($pdo)))->cancelar();
        },
    ],
];

$controlador = isset($_GET['c']) && is_string($_GET['c'])
    ? $_GET['c']
    : 'acceso';

$accion = isset($_GET['a']) && is_string($_GET['a'])
    ? $_GET['a']
    : 'iniciar';

if (!isset($rutas[$controlador][$accion])) {
    http_response_code(404);
    exit('Ruta no encontrada');
}

$rutas[$controlador][$accion]();