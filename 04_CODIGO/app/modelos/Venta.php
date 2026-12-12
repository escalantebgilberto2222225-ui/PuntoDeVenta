<?php
declare(strict_types=1);

class Venta
{
    private ?array $columnasVentas = null;
    private ?array $columnasDetalle = null;

    public function __construct(private PDO $db)
    {
    }

    public function registrar(int $idUsuario, string $metodoPago, array $carrito): int
    {
        if ($carrito === []) {
            throw new DomainException('El carrito está vacío.');
        }

        $idsProducto = array_map('intval', array_keys($carrito));
        sort($idsProducto, SORT_NUMERIC);
        $marcadores = [];
        $parametros = [];

        foreach ($idsProducto as $indice => $idProducto) {
            $marcador = ':producto_' . $indice;
            $marcadores[] = $marcador;
            $parametros[$marcador] = $idProducto;
        }

        $this->db->beginTransaction();

        try {
            $sqlProductos = '
                SELECT id_producto, precio_compra, precio_venta, stock, activo
                FROM productos
                WHERE id_producto IN (' . implode(', ', $marcadores) . ')
                ORDER BY id_producto
                FOR UPDATE
            ';
            $consultaProductos = $this->db->prepare($sqlProductos);
            $consultaProductos->execute($parametros);
            $productos = [];

            foreach ($consultaProductos->fetchAll() as $producto) {
                $productos[(int) $producto['id_producto']] = $producto;
            }

            if (count($productos) !== count($idsProducto)) {
                throw new DomainException('Uno de los productos del carrito ya no está disponible.');
            }

            $sqlDisponibles = '
                SELECT id_producto, stock_disponible
                FROM v_stock_disponible
                WHERE id_producto IN (' . implode(', ', $marcadores) . ')
            ';
            $consultaDisponibles = $this->db->prepare($sqlDisponibles);
            $consultaDisponibles->execute($parametros);
            $disponibles = [];

            foreach ($consultaDisponibles->fetchAll() as $fila) {
                $disponibles[(int) $fila['id_producto']] = (int) $fila['stock_disponible'];
            }

            $lineas = [];
            $totalCentavos = 0;

            foreach ($carrito as $idProducto => $cantidad) {
                $id = (int) $idProducto;
                if (!isset($productos[$id]) || (int) $productos[$id]['activo'] !== 1) {
                    throw new DomainException('Uno de los productos del carrito está inactivo.');
                }

                if (!isset($disponibles[$id]) || $cantidad > $disponibles[$id]) {
                    throw new DomainException(
                        'No hay existencias suficientes de uno de los productos. Revisa el carrito.'
                    );
                }

                $producto = $productos[$id];
                $precioCentavos = $this->aCentavos((string) $producto['precio_venta']);
                $costoCentavos = $this->aCentavos((string) $producto['precio_compra']);
                $subtotalCentavos = $precioCentavos * $cantidad;
                $totalCentavos += $subtotalCentavos;

                $lineas[] = [
                    'id_producto' => $id,
                    'cantidad' => $cantidad,
                    'precio_centavos' => $precioCentavos,
                    'costo_centavos' => $costoCentavos,
                    'subtotal_centavos' => $subtotalCentavos,
                ];
            }

            $idVenta = $this->insertarVenta(
                $idUsuario,
                $metodoPago,
                $this->formatearCentavos($totalCentavos)
            );

            foreach ($lineas as $linea) {
                $this->insertarDetalle($idVenta, $linea);

                $actualizarStock = $this->db->prepare(
                    'UPDATE productos
                     SET stock = stock - :cantidad
                     WHERE id_producto = :id_producto
                       AND stock >= :cantidad_verificacion'
                );
                $actualizarStock->execute([
                    'cantidad' => $linea['cantidad'],
                    'id_producto' => $linea['id_producto'],
                    'cantidad_verificacion' => $linea['cantidad'],
                ]);

                if ($actualizarStock->rowCount() !== 1) {
                    throw new DomainException(
                        'El inventario cambió mientras se procesaba la venta. Revisa el carrito.'
                    );
                }
            }

            $this->db->commit();
            return $idVenta;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $error;
        }
    }

    public function obtenerPorId(int $idVenta): ?array
    {
        $consulta = $this->db->prepare(
            'SELECT v.id_venta, v.fecha, v.canal, v.metodo_pago, v.estado, v.total,
                    u.nombre, u.apellido, u.correo
             FROM ventas v
             LEFT JOIN usuarios u ON u.id_usuario = v.id_usuario_registra
             WHERE v.id_venta = :id_venta
             LIMIT 1'
        );
        $consulta->execute(['id_venta' => $idVenta]);
        $venta = $consulta->fetch();

        if ($venta === false) {
            return null;
        }

        $consultaDetalle = $this->db->prepare(
            'SELECT dv.id_producto, dv.cantidad, dv.precio_unitario, dv.subtotal,
                    p.codigo_barras, p.nombre
             FROM detalle_venta dv
             JOIN productos p ON p.id_producto = dv.id_producto
             WHERE dv.id_venta = :id_venta
             ORDER BY p.nombre'
        );
        $consultaDetalle->execute(['id_venta' => $idVenta]);

        $venta['lineas'] = $consultaDetalle->fetchAll();
        return $venta;
    }

    public function obtenerResumenAdministrador(): array
    {
        $totales = $this->db->query(
            "SELECT COUNT(*) AS ventas,
                    COALESCE(SUM(total), 0) AS importe_total
             FROM ventas
             WHERE estado = 'completada'"
        )->fetch();

        $hoy = $this->db->query(
            "SELECT COUNT(*) AS ventas,
                    COALESCE(SUM(total), 0) AS importe_hoy
             FROM ventas
             WHERE estado = 'completada'
               AND DATE(fecha) = CURDATE()"
        )->fetch();

        $ventasRecientes = $this->db->query(
            'SELECT v.id_venta, v.fecha, v.canal, v.metodo_pago, v.total
             FROM ventas v
             WHERE v.estado = "completada"
             ORDER BY v.fecha DESC, v.id_venta DESC
             LIMIT 20'
        )->fetchAll();

        return [
            'ventas' => (int) $totales['ventas'],
            'importe_total' => (float) $totales['importe_total'],
            'ventas_hoy' => (int) $hoy['ventas'],
            'importe_hoy' => (float) $hoy['importe_hoy'],
            'recientes' => $ventasRecientes,
        ];
    }

    private function insertarVenta(int $idUsuario, string $metodoPago, string $total): int
    {
        $columnas = $this->obtenerColumnas('ventas');
        $columnaUsuario = in_array('id_usuario_registra', $columnas, true)
            ? 'id_usuario_registra'
            : (in_array('id_usuario', $columnas, true) ? 'id_usuario' : null);

        if ($columnaUsuario === null) {
            throw new RuntimeException('La tabla ventas no tiene una columna de usuario compatible.');
        }

        foreach (['canal', 'metodo_pago', 'total'] as $columna) {
            if (!in_array($columna, $columnas, true)) {
                throw new RuntimeException('Falta la columna ' . $columna . ' en la tabla ventas.');
            }
        }

        $campos = [$columnaUsuario, 'canal', 'metodo_pago', 'total'];
        $valores = [':id_usuario', "'tienda'", ':metodo_pago', ':total'];
        $parametros = [
            'id_usuario' => $idUsuario,
            'metodo_pago' => $metodoPago,
            'total' => $total,
        ];

        if (in_array('estado', $columnas, true)) {
            $campos[] = 'estado';
            $valores[] = "'completada'";
        }

        $sql = 'INSERT INTO ventas (' . implode(', ', $campos) . ')
                VALUES (' . implode(', ', $valores) . ')';
        $consulta = $this->db->prepare($sql);
        $consulta->execute($parametros);

        return (int) $this->db->lastInsertId();
    }

    private function insertarDetalle(int $idVenta, array $linea): void
    {
        $columnas = $this->obtenerColumnas('detalle_venta');
        $camposRequeridos = [
            'id_venta',
            'id_producto',
            'cantidad',
            'precio_unitario',
            'subtotal',
        ];

        foreach ($camposRequeridos as $columna) {
            if (!in_array($columna, $columnas, true)) {
                throw new RuntimeException(
                    'Falta la columna ' . $columna . ' en la tabla detalle_venta.'
                );
            }
        }

        $campos = $camposRequeridos;
        $valores = [
            ':id_venta',
            ':id_producto',
            ':cantidad',
            ':precio_unitario',
            ':subtotal',
        ];
        $parametros = [
            'id_venta' => $idVenta,
            'id_producto' => $linea['id_producto'],
            'cantidad' => $linea['cantidad'],
            'precio_unitario' => $this->formatearCentavos($linea['precio_centavos']),
            'subtotal' => $this->formatearCentavos($linea['subtotal_centavos']),
        ];

        if (in_array('costo_unitario', $columnas, true)) {
            $campos[] = 'costo_unitario';
            $valores[] = ':costo_unitario';
            $parametros['costo_unitario'] = $this->formatearCentavos($linea['costo_centavos']);
        }

        $sql = 'INSERT INTO detalle_venta (' . implode(', ', $campos) . ')
                VALUES (' . implode(', ', $valores) . ')';
        $consulta = $this->db->prepare($sql);
        $consulta->execute($parametros);
    }

    private function obtenerColumnas(string $tabla): array
    {
        if ($tabla === 'ventas' && $this->columnasVentas !== null) {
            return $this->columnasVentas;
        }

        if ($tabla === 'detalle_venta' && $this->columnasDetalle !== null) {
            return $this->columnasDetalle;
        }

        if (!in_array($tabla, ['ventas', 'detalle_venta'], true)) {
            throw new InvalidArgumentException('Tabla no permitida.');
        }

        $columnas = array_column(
            $this->db->query('SHOW COLUMNS FROM ' . $tabla)->fetchAll(),
            'Field'
        );

        if ($tabla === 'ventas') {
            $this->columnasVentas = $columnas;
        } else {
            $this->columnasDetalle = $columnas;
        }

        return $columnas;
    }

    private function aCentavos(string $importe): int
    {
        [$unidades, $centavos] = array_pad(explode('.', $importe, 2), 2, '0');
        return ((int) $unidades * 100) + (int) str_pad(substr($centavos, 0, 2), 2, '0');
    }

    private function formatearCentavos(int $centavos): string
    {
        return intdiv($centavos, 100) . '.' . str_pad((string) ($centavos % 100), 2, '0', STR_PAD_LEFT);
    }
}
