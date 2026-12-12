<?php
declare(strict_types=1);

class Producto
{
    public function __construct(private PDO $db)
    {
    }

    public function listarParaAdministrador(): array
    {
        $sql = '
            SELECT
                p.id_producto,
                p.codigo_barras,
                p.nombre,
                p.imagen_url,
                m.nombre AS marca,
                e.nombre AS escala,
                p.precio_venta,
                p.stock,
                p.stock_minimo,
                p.activo,
                v.stock_disponible
            FROM productos p
            JOIN marcas m ON m.id_marca = p.id_marca
            JOIN escalas e ON e.id_escala = p.id_escala
            JOIN v_stock_disponible v ON v.id_producto = p.id_producto
            ORDER BY p.nombre
        ';

        return $this->db->query($sql)->fetchAll();
    }

    public function listarAlertasDeStock(): array
    {
        $sql = '
            SELECT
                p.id_producto,
                p.nombre,
                p.stock_minimo,
                v.stock_disponible
            FROM productos p
            JOIN v_stock_disponible v ON v.id_producto = p.id_producto
            WHERE p.activo = 1
              AND v.stock_disponible <= p.stock_minimo
            ORDER BY v.stock_disponible ASC, p.nombre
        ';

        return $this->db->query($sql)->fetchAll();
    }

    public function actualizarImagen(int $idProducto, ?string $imagenUrl): void
    {
        $consulta = $this->db->prepare(
            'UPDATE productos
             SET imagen_url = :imagen_url
             WHERE id_producto = :id_producto'
        );
        $consulta->execute([
            'imagen_url' => $imagenUrl,
            'id_producto' => $idProducto,
        ]);
    }

    public function aumentarStock(int $idProducto, int $cantidad): bool
    {
        $consulta = $this->db->prepare(
            'UPDATE productos
             SET stock = stock + :cantidad
             WHERE id_producto = :id_producto'
        );
        $consulta->execute([
            'cantidad' => $cantidad,
            'id_producto' => $idProducto,
        ]);

        return $consulta->rowCount() === 1;
    }

    public function eliminar(int $idProducto): bool
    {
        $consulta = $this->db->prepare(
            'UPDATE productos
             SET activo = 0
             WHERE id_producto = :id_producto
               AND activo = 1'
        );
        $consulta->execute(['id_producto' => $idProducto]);

        return $consulta->rowCount() === 1;
    }

    public function obtenerCatalogos(): array
    {
        return [
            'marcas' => $this->db
                ->query('SELECT id_marca, nombre FROM marcas ORDER BY nombre')
                ->fetchAll(),
            'escalas' => $this->db
                ->query('SELECT id_escala, nombre FROM escalas ORDER BY nombre')
                ->fetchAll(),
            'series' => $this->db
                ->query('SELECT id_serie, nombre FROM series ORDER BY nombre')
                ->fetchAll(),
        ];
    }

    public function crearMarca(string $nombre): int
    {
        $consulta = $this->db->prepare(
            'INSERT INTO marcas (nombre) VALUES (:nombre)'
        );
        $consulta->execute(['nombre' => $nombre]);

        return (int) $this->db->lastInsertId();
    }

    public function actualizarMarca(int $idMarca, string $nombre): bool
    {
        $consulta = $this->db->prepare(
            'UPDATE marcas
             SET nombre = :nombre
             WHERE id_marca = :id_marca'
        );
        $consulta->execute([
            'nombre' => $nombre,
            'id_marca' => $idMarca,
        ]);

        if ($consulta->rowCount() === 1) {
            return true;
        }

        $consultaExistencia = $this->db->prepare(
            'SELECT 1 FROM marcas WHERE id_marca = :id_marca LIMIT 1'
        );
        $consultaExistencia->execute(['id_marca' => $idMarca]);

        return $consultaExistencia->fetch() !== false;
    }

    public function crearEscala(string $nombre): int
    {
        $consulta = $this->db->prepare(
            'INSERT INTO escalas (nombre) VALUES (:nombre)'
        );
        $consulta->execute(['nombre' => $nombre]);

        return (int) $this->db->lastInsertId();
    }

    public function actualizarEscala(int $idEscala, string $nombre): bool
    {
        $consulta = $this->db->prepare(
            'UPDATE escalas
             SET nombre = :nombre
             WHERE id_escala = :id_escala'
        );
        $consulta->execute([
            'nombre' => $nombre,
            'id_escala' => $idEscala,
        ]);

        if ($consulta->rowCount() === 1) {
            return true;
        }

        $consultaExistencia = $this->db->prepare(
            'SELECT 1 FROM escalas WHERE id_escala = :id_escala LIMIT 1'
        );
        $consultaExistencia->execute(['id_escala' => $idEscala]);

        return $consultaExistencia->fetch() !== false;
    }

    public function crear(array $datos): void
    {
        $sql = '
            INSERT INTO productos (
                codigo_barras,
                nombre,
                descripcion,
                id_marca,
                id_escala,
                id_serie,
                precio_compra,
                precio_venta,
                imagen_url,
                stock,
                stock_minimo
            ) VALUES (
                :codigo_barras,
                :nombre,
                :descripcion,
                :id_marca,
                :id_escala,
                :id_serie,
                :precio_compra,
                :precio_venta,
                :imagen_url,
                :stock,
                :stock_minimo
            )
        ';

        $consulta = $this->db->prepare($sql);
        $consulta->execute($datos);
    }

    public function buscarDisponiblePorCodigo(string $codigoBarras): ?array
    {
        $sql = '
            SELECT
                p.id_producto,
                p.codigo_barras,
                p.nombre,
                m.nombre AS marca,
                e.nombre AS escala,
                p.precio_venta,
                v.stock_disponible
            FROM productos p
            JOIN marcas m ON m.id_marca = p.id_marca
            JOIN escalas e ON e.id_escala = p.id_escala
            JOIN v_stock_disponible v ON v.id_producto = p.id_producto
            WHERE p.codigo_barras = :codigo_barras
              AND p.activo = 1
            LIMIT 1
        ';

        $consulta = $this->db->prepare($sql);
        $consulta->execute(['codigo_barras' => $codigoBarras]);
        $producto = $consulta->fetch();

        return $producto === false ? null : $producto;
    }

    public function obtenerParaCarrito(array $idsProducto): array
    {
        if ($idsProducto === []) {
            return [];
        }

        $marcadores = [];
        $parametros = [];

        foreach (array_values($idsProducto) as $indice => $idProducto) {
            $marcador = ':producto_' . $indice;
            $marcadores[] = $marcador;
            $parametros[$marcador] = (int) $idProducto;
        }

        $sql = '
            SELECT
                p.id_producto,
                p.codigo_barras,
                p.nombre,
                m.nombre AS marca,
                e.nombre AS escala,
                p.precio_venta,
                v.stock_disponible
            FROM productos p
            JOIN marcas m ON m.id_marca = p.id_marca
            JOIN escalas e ON e.id_escala = p.id_escala
            JOIN v_stock_disponible v ON v.id_producto = p.id_producto
            WHERE p.id_producto IN (' . implode(', ', $marcadores) . ')
              AND p.activo = 1
        ';

        $consulta = $this->db->prepare($sql);
        $consulta->execute($parametros);

        $productos = [];
        foreach ($consulta->fetchAll() as $producto) {
            $productos[(int) $producto['id_producto']] = $producto;
        }

        return $productos;
    }

    public function listarActivos(?string $busqueda = null): array
    {
        $sql = '
            SELECT
                p.id_producto,
                p.codigo_barras,
                p.nombre,
                p.descripcion,
                m.nombre AS marca,
                e.nombre AS escala,
                s.nombre AS serie,
                p.precio_venta,
                p.imagen_url,
                v.stock_disponible
            FROM productos p
            JOIN marcas m ON m.id_marca = p.id_marca
            JOIN escalas e ON e.id_escala = p.id_escala
            LEFT JOIN series s ON s.id_serie = p.id_serie
            JOIN v_stock_disponible v ON v.id_producto = p.id_producto
            WHERE p.activo = 1
              AND v.stock_disponible > p.stock_minimo
        ';

        $parametros = [];
        if ($busqueda !== null && trim($busqueda) !== '') {
            $sql .= '
                AND (
                    p.nombre LIKE :busqueda_nombre
                    OR m.nombre LIKE :busqueda_marca
                    OR e.nombre LIKE :busqueda_escala
                    OR s.nombre LIKE :busqueda_serie
                )
            ';
            $coincidencia = '%' . trim($busqueda) . '%';
            $parametros = [
                'busqueda_nombre' => $coincidencia,
                'busqueda_marca' => $coincidencia,
                'busqueda_escala' => $coincidencia,
                'busqueda_serie' => $coincidencia,
            ];
        }

        $sql .= ' ORDER BY p.nombre';
        $consulta = $this->db->prepare($sql);
        $consulta->execute($parametros);

        return $consulta->fetchAll();
    }
}