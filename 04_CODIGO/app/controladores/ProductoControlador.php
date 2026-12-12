<?php
declare(strict_types=1);

class ProductoController
{
    public function __construct(private Producto $producto)
    {
    }

    public function administrar(): void
    {
        $productos = $this->producto->listarParaAdministrador();
        $_SESSION['token_csrf'] ??= bin2hex(random_bytes(32));
        $tokenCsrf = $_SESSION['token_csrf'];
        $mensajeProducto = $_SESSION['mensaje_productos'] ?? null;
        unset($_SESSION['mensaje_productos']);

        require dirname(__DIR__) . '/vistas/productos/administrar.php';
    }

    public function actualizarImagen(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            exit('Método no permitido.');
        }

        if (!$this->tokenCsrfValido()) {
            $this->redirigirInventario('La sesión expiró. Recarga el inventario e inténtalo de nuevo.', true);
        }

        $idEntrada = $_POST['id_producto'] ?? null;
        $idProducto = is_string($idEntrada) ? filter_var($idEntrada, FILTER_VALIDATE_INT) : false;
        $imagenEntrada = $_POST['imagen_url'] ?? '';

        if ($idProducto === false || $idProducto < 1 || !is_string($imagenEntrada)) {
            $this->redirigirInventario('Los datos de la imagen no son válidos.', true);
        }

        $imagenUrl = $this->normalizarImagen(trim($imagenEntrada));
        if ($imagenUrl === false) {
            $this->redirigirInventario(
                'No se encontró la imagen o la ruta no es válida. Usa una URL HTTPS o un archivo existente dentro de publico/imagenes, por ejemplo: imagenes/Ferrari F40.png.',
                true
            );
        }

        $this->producto->actualizarImagen((int) $idProducto, $imagenUrl === '' ? null : $imagenUrl);
        $this->redirigirInventario('Se actualizó la imagen del producto.', false);
    }

    public function aumentarStock(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            exit('Método no permitido.');
        }

        if (!$this->tokenCsrfValido()) {
            $this->redirigirInventario('La sesión expiró. Recarga el inventario e inténtalo de nuevo.', true);
        }

        $idEntrada = $_POST['id_producto'] ?? null;
        $idProducto = is_string($idEntrada) ? filter_var($idEntrada, FILTER_VALIDATE_INT) : false;
        $cantidadEntrada = $_POST['cantidad'] ?? null;
        $cantidad = is_string($cantidadEntrada)
            ? filter_var($cantidadEntrada, FILTER_VALIDATE_INT)
            : false;

        if ($idProducto === false || $idProducto < 1 || $cantidad === false || $cantidad < 1) {
            $this->redirigirInventario('Indica un producto y una cantidad válida para aumentar el stock.', true);
        }

        try {
            $actualizado = $this->producto->aumentarStock((int) $idProducto, (int) $cantidad);
        } catch (PDOException $error) {
            error_log('Error al aumentar el stock: ' . $error->getMessage());
            $this->redirigirInventario(
                'No se pudo actualizar el stock. El detalle se guardó en el registro del servidor.',
                true
            );
        }

        if (!$actualizado) {
            $this->redirigirInventario('No se encontró el producto para actualizar su stock.', true);
        }

        $this->redirigirInventario('Se agregaron existencias al producto.', false);
    }

    public function eliminar(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            exit('Método no permitido.');
        }

        if (!$this->tokenCsrfValido()) {
            $this->redirigirInventario('La sesión expiró. Recarga el inventario e inténtalo de nuevo.', true);
        }

        $idEntrada = $_POST['id_producto'] ?? null;
        $idProducto = is_string($idEntrada) ? filter_var($idEntrada, FILTER_VALIDATE_INT) : false;

        if ($idProducto === false || $idProducto < 1) {
            $this->redirigirInventario('El producto seleccionado no es válido.', true);
        }

        try {
            $eliminado = $this->producto->eliminar((int) $idProducto);
        } catch (PDOException $error) {
            error_log('Error al eliminar el producto: ' . $error->getMessage());
            $this->redirigirInventario(
                'No se pudo eliminar el producto. El detalle se guardó en el registro del servidor.',
                true
            );
        }

        if (!$eliminado) {
            $this->redirigirInventario('No se encontró el producto activo que intentas eliminar.', true);
        }

        $this->redirigirInventario('El producto se eliminó correctamente.', false);
    }

    public function nuevo(): void
    {
        $this->mostrarFormulario();
    }

    public function catalogos(): void
    {
        $catalogos = $this->producto->obtenerCatalogos();
        $marcas = $catalogos['marcas'];
        $escalas = $catalogos['escalas'];
        $_SESSION['token_csrf'] ??= bin2hex(random_bytes(32));
        $tokenCsrf = $_SESSION['token_csrf'];
        $mensajeCatalogo = $_SESSION['mensaje_catalogo'] ?? null;
        unset($_SESSION['mensaje_catalogo']);

        require dirname(__DIR__) . '/vistas/productos/catalogos.php';
    }

    public function guardarMarca(): void
    {
        $this->guardarCatalogo('marca', 'crearMarca');
    }

    public function actualizarMarca(): void
    {
        $this->actualizarCatalogo('marca', 'actualizarMarca', 'id_marca');
    }

    public function guardarEscala(): void
    {
        $this->guardarCatalogo('escala', 'crearEscala');
    }

    public function actualizarEscala(): void
    {
        $this->actualizarCatalogo('escala', 'actualizarEscala', 'id_escala');
    }

    public function guardar(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Método no permitido');
        }

        if (!$this->tokenCsrfValido()) {
            $this->mostrarFormulario('La sesión expiró. Intenta de nuevo.', $_POST);
            return;
        }

        $datos = $this->validarDatos($_POST);

        if (isset($datos['error'])) {
            $this->mostrarFormulario($datos['error'], $_POST);
            return;
        }

        try {
            $this->producto->crear($datos);
        } catch (PDOException $error) {
            if ($error->getCode() === '23000') {
                $this->mostrarFormulario(
                    'El código de barras ya está registrado o alguno de los catálogos seleccionados no es válido.',
                    $_POST
                );
                return;
            }

            error_log('Error al registrar un producto: ' . $error->getMessage());
            $this->mostrarFormulario(
                'Ocurrió un error en la base de datos. El detalle se guardó en el registro del servidor; puedes revisar los datos e intentarlo de nuevo.',
                $_POST
            );
            return;
        }

        header('Location: ?c=productos&a=administrar&creado=1');
        exit;
    }

    public function index(): void
    {
        $productos = $this->producto->listarActivos();

        require dirname(__DIR__) . '/vistas/productos/listado.php';
    }

    private function validarDatos(array $entrada): array
    {
        foreach ([
            'codigo_barras',
            'nombre',
            'descripcion',
            'imagen_url',
            'precio_compra',
            'precio_venta',
            'stock',
            'stock_minimo',
            'id_marca',
            'id_escala',
            'id_serie',
        ] as $campo) {
            if (isset($entrada[$campo]) && !is_string($entrada[$campo])) {
                return ['error' => 'Revisa los datos enviados e inténtalo de nuevo.'];
            }
        }

        $codigo = trim((string) ($entrada['codigo_barras'] ?? ''));
        $nombre = trim((string) ($entrada['nombre'] ?? ''));
        $descripcion = trim((string) ($entrada['descripcion'] ?? ''));
        $imagenEntrada = trim((string) ($entrada['imagen_url'] ?? ''));
        $imagenUrl = $this->normalizarImagen($imagenEntrada);
        $precioCompra = trim((string) ($entrada['precio_compra'] ?? ''));
        $precioVenta = trim((string) ($entrada['precio_venta'] ?? ''));
        $stock = filter_var($entrada['stock'] ?? null, FILTER_VALIDATE_INT);
        $stockMinimo = filter_var($entrada['stock_minimo'] ?? null, FILTER_VALIDATE_INT);
        $idMarca = filter_var($entrada['id_marca'] ?? null, FILTER_VALIDATE_INT);
        $idEscala = filter_var($entrada['id_escala'] ?? null, FILTER_VALIDATE_INT);
        $idSerieEntrada = $entrada['id_serie'] ?? '';
        $idSerie = $idSerieEntrada === ''
            ? null
            : filter_var($idSerieEntrada, FILTER_VALIDATE_INT);
        $catalogos = $this->producto->obtenerCatalogos();

        if ($codigo === '' || strlen($codigo) > 30) {
            return ['error' => 'El código de barras es obligatorio y debe tener máximo 30 caracteres.'];
        }

        if ($nombre === '' || strlen($nombre) > 100) {
            return ['error' => 'El nombre es obligatorio y debe tener máximo 100 caracteres.'];
        }

        if (strlen($descripcion) > 255) {
            return ['error' => 'La descripción debe tener máximo 255 caracteres.'];
        }

        if ($imagenUrl === false) {
            return ['error' => 'No se encontró la imagen o la ruta no es válida. Usa una URL HTTPS o un archivo existente dentro de publico/imagenes, por ejemplo: imagenes/Ferrari F40.png.'];
        }

        if (!$this->esImporteValido($precioCompra, true)) {
            return ['error' => 'El precio de compra debe ser un importe válido con hasta dos decimales.'];
        }

        if (!$this->esImporteValido($precioVenta, false)) {
            return ['error' => 'El precio de venta debe ser mayor que cero y tener hasta dos decimales.'];
        }

        if ($stock === false || $stock < 0 || $stockMinimo === false || $stockMinimo < 0) {
            return ['error' => 'Las existencias y el mínimo deben ser números enteros iguales o mayores que cero.'];
        }

        if (
            $idMarca === false ||
            !$this->catalogoContiene($catalogos['marcas'], 'id_marca', $idMarca) ||
            $idEscala === false ||
            !$this->catalogoContiene($catalogos['escalas'], 'id_escala', $idEscala)
        ) {
            return ['error' => 'Selecciona una marca y una escala válidas.'];
        }

        if (
            $idSerieEntrada !== '' &&
            ($idSerie === false || !$this->catalogoContiene($catalogos['series'], 'id_serie', $idSerie))
        ) {
            return ['error' => 'Selecciona una serie válida o deja el campo sin seleccionar.'];
        }

        return [
            'codigo_barras' => $codigo,
            'nombre' => $nombre,
            'descripcion' => $descripcion === '' ? null : $descripcion,
            'imagen_url' => $imagenUrl === '' ? null : $imagenUrl,
            'id_marca' => $idMarca,
            'id_escala' => $idEscala,
            'id_serie' => $idSerie,
            'precio_compra' => $precioCompra,
            'precio_venta' => $precioVenta,
            'stock' => $stock,
            'stock_minimo' => $stockMinimo,
        ];
    }

    private function esImporteValido(string $importe, bool $permiteCero): bool
    {
        if (!preg_match('/^\d{1,8}(?:\.\d{1,2})?$/', $importe)) {
            return false;
        }

        return $permiteCero ? (float) $importe >= 0 : (float) $importe > 0;
    }

    private function normalizarImagen(string $imagenUrl): string|false
    {
        if ($imagenUrl === '') {
            return '';
        }

        if (filter_var($imagenUrl, FILTER_VALIDATE_URL)) {
            return strtolower((string) parse_url($imagenUrl, PHP_URL_SCHEME)) === 'https'
                && strlen($imagenUrl) <= 255
                ? $imagenUrl
                : false;
        }

        $ruta = rawurldecode(str_replace('\\', '/', $imagenUrl));
        $ruta = preg_replace('#^/?publico/#i', '', $ruta);

        if (!is_string($ruta) || !preg_match('#^imagenes/(.+)$#i', $ruta, $coincidencias)) {
            return false;
        }

        $segmentos = explode('/', $coincidencias[1]);
        $archivo = array_pop($segmentos);
        if (
            $archivo === null ||
            !preg_match('/\.(?:avif|gif|jpe?g|png|webp)$/i', $archivo) ||
            strlen($imagenUrl) > 255
        ) {
            return false;
        }

        foreach (array_merge($segmentos, [$archivo]) as $segmento) {
            if (
                $segmento === '' ||
                $segmento === '.' ||
                $segmento === '..' ||
                preg_match('/^[\pL\pN._ -]+$/u', $segmento) !== 1
            ) {
                return false;
            }
        }

        $rutaNormalizada = 'imagenes/' . implode(
            '/',
            array_map('rawurlencode', array_merge($segmentos, [$archivo]))
        );
        if (strlen($rutaNormalizada) > 255) {
            return false;
        }

        $archivoLocal = dirname(__DIR__, 2)
            . DIRECTORY_SEPARATOR . 'publico'
            . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, rawurldecode($rutaNormalizada));

        return is_file($archivoLocal) ? $rutaNormalizada : false;
    }

    private function catalogoContiene(array $elementos, string $campoId, int $id): bool
    {
        foreach ($elementos as $elemento) {
            if ((int) $elemento[$campoId] === $id) {
                return true;
            }
        }

        return false;
    }

    private function tokenCsrfValido(): bool
    {
        $token = $_POST['token_csrf'] ?? '';

        return is_string($token)
            && isset($_SESSION['token_csrf'])
            && hash_equals($_SESSION['token_csrf'], $token);
    }

    private function redirigirInventario(string $texto, bool $error): void
    {
        $_SESSION['mensaje_productos'] = [
            'texto' => $texto,
            'error' => $error,
        ];
        header('Location: ?c=productos&a=administrar');
        exit;
    }

    private function guardarCatalogo(
        string $tipo,
        string $metodo
    ): void {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            exit('Método no permitido.');
        }

        if (!$this->tokenCsrfValido()) {
            $this->redirigirCatalogo('La sesión expiró. Recarga la página e inténtalo de nuevo.', true);
        }

        $nombre = trim((string) ($_POST['nombre'] ?? ''));
        $longitudMaxima = $tipo === 'marca' ? 50 : 10;

        if ($nombre === '' || strlen($nombre) > $longitudMaxima) {
            $this->redirigirCatalogo(
                "Escribe un nombre válido para la {$tipo} (máximo {$longitudMaxima} caracteres).",
                true
            );
        }

        try {
            $this->producto->{$metodo}($nombre);
        } catch (PDOException $error) {
            if ((int) $error->getCode() === 23000) {
                $this->redirigirCatalogo("La {$tipo} ya existe.", true);
            }

            error_log("Error al crear {$tipo}: " . $error->getMessage());
            $this->redirigirCatalogo(
                "No se pudo guardar la {$tipo}. El detalle se guardó en el registro del servidor.",
                true
            );
        }

        $this->redirigirCatalogo(
            ucfirst($tipo) . ' agregada correctamente.',
            false
        );
    }

    private function actualizarCatalogo(
        string $tipo,
        string $metodo,
        string $campoId
    ): void {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            exit('Método no permitido.');
        }

        if (!$this->tokenCsrfValido()) {
            $this->redirigirCatalogo('La sesión expiró. Recarga la página e inténtalo de nuevo.', true);
        }

        $idEntrada = $_POST[$campoId] ?? null;
        $id = is_string($idEntrada) ? filter_var($idEntrada, FILTER_VALIDATE_INT) : false;
        $nombre = trim((string) ($_POST['nombre'] ?? ''));
        $longitudMaxima = $tipo === 'marca' ? 50 : 10;

        if ($id === false || $id < 1 || $nombre === '' || strlen($nombre) > $longitudMaxima) {
            $this->redirigirCatalogo(
                "Los datos de la {$tipo} no son válidos.",
                true
            );
        }

        try {
            $actualizado = $this->producto->{$metodo}((int) $id, $nombre);
        } catch (PDOException $error) {
            if ((int) $error->getCode() === 23000) {
                $this->redirigirCatalogo("Ya existe una {$tipo} con ese nombre.", true);
            }

            error_log("Error al actualizar {$tipo}: " . $error->getMessage());
            $this->redirigirCatalogo(
                "No se pudo actualizar la {$tipo}. El detalle se guardó en el registro del servidor.",
                true
            );
        }

        if (!$actualizado) {
            $this->redirigirCatalogo("No se encontró la {$tipo} para actualizar.", true);
        }

        $this->redirigirCatalogo(
            ucfirst($tipo) . ' actualizada correctamente.',
            false
        );
    }

    private function redirigirCatalogo(string $texto, bool $error): void
    {
        $_SESSION['mensaje_catalogo'] = [
            'texto' => $texto,
            'error' => $error,
        ];
        header('Location: ?c=productos&a=catalogos');
        exit;
    }

    private function mostrarFormulario(?string $error = null, array $datos = []): void
    {
        $_SESSION['token_csrf'] ??= bin2hex(random_bytes(32));
        $tokenCsrf = $_SESSION['token_csrf'];
        foreach ($datos as $campo => $valor) {
            if (!is_string($valor)) {
                $datos[$campo] = '';
            }
        }

        $catalogos = $this->producto->obtenerCatalogos();
        $marcas = $catalogos['marcas'];
        $escalas = $catalogos['escalas'];
        $series = $catalogos['series'];

        require dirname(__DIR__) . '/vistas/productos/nuevo.php';
    }
}