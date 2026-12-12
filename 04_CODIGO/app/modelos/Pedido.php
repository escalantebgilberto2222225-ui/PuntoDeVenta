<?php
declare(strict_types=1);

class Pedido
{
    public function __construct(private PDO $db)
    {
    }

    public function obtenerCarrito(int $idUsuario): array
    {
        $sql = '
            SELECT
                p.id_producto,
                p.codigo_barras,
                p.nombre,
                p.imagen_url,
                p.activo,
                m.nombre AS marca,
                e.nombre AS escala,
                p.precio_venta,
                p.stock_minimo,
                c.cantidad,
                v.stock_disponible
            FROM carrito c
            JOIN productos p ON p.id_producto = c.id_producto
            JOIN marcas m ON m.id_marca = p.id_marca
            JOIN escalas e ON e.id_escala = p.id_escala
            JOIN v_stock_disponible v ON v.id_producto = p.id_producto
            WHERE c.id_usuario = :id_usuario
            ORDER BY p.nombre
        ';
        $consulta = $this->db->prepare($sql);
        $consulta->execute(['id_usuario' => $idUsuario]);

        $productos = [];
        $totalCentavos = 0;
        foreach ($consulta->fetchAll() as $producto) {
            $precioCentavos = $this->aCentavos((string) $producto['precio_venta']);
            $cantidad = (int) $producto['cantidad'];
            $subtotalCentavos = $precioCentavos * $cantidad;
            $totalCentavos += $subtotalCentavos;
            $producto['id_producto'] = (int) $producto['id_producto'];
            $producto['cantidad'] = $cantidad;
            $producto['precio_venta'] = $precioCentavos / 100;
            $producto['stock_minimo'] = (int) $producto['stock_minimo'];
            $producto['stock_disponible'] = (int) $producto['stock_disponible'];
            $producto['subtotal'] = $subtotalCentavos / 100;
            $productos[] = $producto;
        }

        return [
            'productos' => $productos,
            'total' => $totalCentavos / 100,
        ];
    }

    public function agregarAlCarrito(int $idUsuario, int $idProducto): void
    {
        $this->db->beginTransaction();

        try {
            $producto = $this->bloquearProducto($idProducto);
            if ($producto === null) {
                throw new DomainException('Este producto ya no está disponible.');
            }

            $consultaCantidad = $this->db->prepare(
                'SELECT cantidad FROM carrito WHERE id_usuario = :id_usuario AND id_producto = :id_producto'
            );
            $consultaCantidad->execute([
                'id_usuario' => $idUsuario,
                'id_producto' => $idProducto,
            ]);
            $cantidadActual = $consultaCantidad->fetchColumn();
            $cantidadActual = $cantidadActual === false ? 0 : (int) $cantidadActual;
            $disponible = $this->obtenerUnidadesVendibles([$idProducto])[$idProducto] ?? 0;

            if ($cantidadActual >= $disponible) {
                throw new DomainException(
                    'No hay más unidades disponibles para agregar sin bajar del mínimo configurado.'
                );
            }

            $consulta = $this->db->prepare(
                'INSERT INTO carrito (id_usuario, id_producto, cantidad)
                 VALUES (:id_usuario, :id_producto, 1)
                 ON DUPLICATE KEY UPDATE cantidad = cantidad + 1'
            );
            $consulta->execute([
                'id_usuario' => $idUsuario,
                'id_producto' => $idProducto,
            ]);

            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $error;
        }
    }

    public function actualizarCantidad(int $idUsuario, int $idProducto, int $cantidad): void
    {
        if ($cantidad < 0) {
            throw new DomainException('La cantidad no es válida.');
        }

        if ($cantidad === 0) {
            $consulta = $this->db->prepare(
                'DELETE FROM carrito WHERE id_usuario = :id_usuario AND id_producto = :id_producto'
            );
            $consulta->execute([
                'id_usuario' => $idUsuario,
                'id_producto' => $idProducto,
            ]);
            return;
        }

        $this->db->beginTransaction();

        try {
            if ($this->bloquearProducto($idProducto) === null) {
                throw new DomainException('Este producto ya no está disponible.');
            }

            $disponible = $this->obtenerUnidadesVendibles([$idProducto])[$idProducto] ?? 0;
            if ($cantidad > $disponible) {
                throw new DomainException('La cantidad supera las existencias disponibles para venta; debe conservarse el mínimo configurado.');
            }

            $consulta = $this->db->prepare(
                'INSERT INTO carrito (id_usuario, id_producto, cantidad)
                 VALUES (:id_usuario, :id_producto, :cantidad)
                 ON DUPLICATE KEY UPDATE cantidad = VALUES(cantidad)'
            );
            $consulta->execute([
                'id_usuario' => $idUsuario,
                'id_producto' => $idProducto,
                'cantidad' => $cantidad,
            ]);

            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $error;
        }
    }

    public function crearDesdeCarrito(int $idUsuario, string $metodoPago): int
    {
        if (!in_array($metodoPago, ['pago_en_tienda', 'transferencia'], true)) {
            throw new DomainException('Selecciona una forma de pago válida.');
        }

        $this->db->beginTransaction();

        try {
            $consultaCarrito = $this->db->prepare(
                'SELECT id_producto, cantidad
                 FROM carrito
                 WHERE id_usuario = :id_usuario
                 ORDER BY id_producto
                 FOR UPDATE'
            );
            $consultaCarrito->execute(['id_usuario' => $idUsuario]);
            $carrito = $consultaCarrito->fetchAll();

            if ($carrito === []) {
                throw new DomainException('Agrega productos al carrito antes de confirmar el pedido.');
            }

            $idsProducto = array_map(
                static fn (array $fila): int => (int) $fila['id_producto'],
                $carrito
            );
            $productos = $this->bloquearProductos($idsProducto);
            $disponibles = $this->obtenerUnidadesVendibles($idsProducto);
            $lineas = [];
            $totalCentavos = 0;

            foreach ($carrito as $fila) {
                $idProducto = (int) $fila['id_producto'];
                $cantidad = (int) $fila['cantidad'];
                $producto = $productos[$idProducto] ?? null;

                if ($producto === null || (int) $producto['activo'] !== 1) {
                    throw new DomainException('Uno de los productos ya no está disponible.');
                }

                if (($disponibles[$idProducto] ?? 0) < $cantidad) {
                    throw new DomainException('Las existencias cambiaron o llegaron al mínimo. Revisa las cantidades del carrito.');
                }

                $precioCentavos = $this->aCentavos((string) $producto['precio_venta']);
                $subtotalCentavos = $precioCentavos * $cantidad;
                $totalCentavos += $subtotalCentavos;
                $lineas[] = [
                    'id_producto' => $idProducto,
                    'cantidad' => $cantidad,
                    'precio_centavos' => $precioCentavos,
                    'subtotal_centavos' => $subtotalCentavos,
                ];
            }

            $consultaPedido = $this->db->prepare(
                'INSERT INTO pedidos (id_usuario, metodo_pago, tipo_entrega, estado, total)
                 VALUES (:id_usuario, :metodo_pago, :tipo_entrega, :estado, :total)'
            );
            $consultaPedido->execute([
                'id_usuario' => $idUsuario,
                'metodo_pago' => $metodoPago,
                'tipo_entrega' => 'recoger_en_tienda',
                'estado' => 'pendiente',
                'total' => $this->formatearCentavos($totalCentavos),
            ]);
            $idPedido = (int) $this->db->lastInsertId();

            $consultaDetalle = $this->db->prepare(
                'INSERT INTO detalle_pedido (
                    id_pedido,
                    id_producto,
                    cantidad,
                    precio_unitario,
                    subtotal
                ) VALUES (
                    :id_pedido,
                    :id_producto,
                    :cantidad,
                    :precio_unitario,
                    :subtotal
                )'
            );

            foreach ($lineas as $linea) {
                $consultaDetalle->execute([
                    'id_pedido' => $idPedido,
                    'id_producto' => $linea['id_producto'],
                    'cantidad' => $linea['cantidad'],
                    'precio_unitario' => $this->formatearCentavos($linea['precio_centavos']),
                    'subtotal' => $this->formatearCentavos($linea['subtotal_centavos']),
                ]);
            }

            $consultaVaciar = $this->db->prepare('DELETE FROM carrito WHERE id_usuario = :id_usuario');
            $consultaVaciar->execute(['id_usuario' => $idUsuario]);
            $this->db->commit();

            return $idPedido;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $error;
        }
    }

    public function cancelarPendiente(int $idPedido, ?int $idUsuario = null): void
    {
        $sql = "UPDATE pedidos
                SET estado = 'cancelado'
                WHERE id_pedido = :id_pedido
                  AND estado = 'pendiente'
                  AND id_venta IS NULL";
        $parametros = ['id_pedido' => $idPedido];

        if ($idUsuario !== null) {
            $sql .= ' AND id_usuario = :id_usuario';
            $parametros['id_usuario'] = $idUsuario;
        }

        $consulta = $this->db->prepare($sql);
        $consulta->execute($parametros);

        if ($consulta->rowCount() !== 1) {
            throw new DomainException('El pedido ya no está pendiente o no se encontró.');
        }
    }

    public function confirmarPago(int $idPedido): void
    {
        $this->db->beginTransaction();

        try {
            $consultaPedido = $this->db->prepare(
                'SELECT id_pedido, id_usuario, id_venta, metodo_pago, estado, total
                 FROM pedidos
                 WHERE id_pedido = :id_pedido
                 FOR UPDATE'
            );
            $consultaPedido->execute(['id_pedido' => $idPedido]);
            $pedido = $consultaPedido->fetch();

            if (
                $pedido === false ||
                $pedido['estado'] !== 'pendiente' ||
                $pedido['id_venta'] !== null
            ) {
                throw new DomainException('El pedido ya no está pendiente de pago.');
            }

            $consultaLineas = $this->db->prepare(
                'SELECT id_producto, cantidad, precio_unitario, subtotal
                 FROM detalle_pedido
                 WHERE id_pedido = :id_pedido
                 ORDER BY id_producto
                 FOR UPDATE'
            );
            $consultaLineas->execute(['id_pedido' => $idPedido]);
            $lineasPedido = $consultaLineas->fetchAll();

            if ($lineasPedido === []) {
                throw new DomainException('El pedido no contiene productos.');
            }

            $idsProducto = array_map(
                static fn (array $linea): int => (int) $linea['id_producto'],
                $lineasPedido
            );
            [$marcadores, $parametrosProductos] = $this->crearMarcadores($idsProducto);
            $consultaProductos = $this->db->prepare(
                'SELECT id_producto, precio_compra, stock
                 FROM productos
                 WHERE id_producto IN (' . implode(', ', $marcadores) . ')
                 ORDER BY id_producto
                 FOR UPDATE'
            );
            $consultaProductos->execute($parametrosProductos);
            $productos = [];

            foreach ($consultaProductos->fetchAll() as $producto) {
                $productos[(int) $producto['id_producto']] = $producto;
            }

            $disponibles = $this->obtenerDisponibles($idsProducto);
            $metodoPago = $pedido['metodo_pago'] === 'transferencia'
                ? 'transferencia'
                : 'efectivo';
            $consultaVenta = $this->db->prepare(
                "INSERT INTO ventas (id_usuario_registra, canal, metodo_pago, estado, total)
                 VALUES (:id_usuario, 'en_linea', :metodo_pago, 'completada', :total)"
            );
            $consultaVenta->execute([
                'id_usuario' => (int) $pedido['id_usuario'],
                'metodo_pago' => $metodoPago,
                'total' => $pedido['total'],
            ]);
            $idVenta = (int) $this->db->lastInsertId();

            $consultaDetalleVenta = $this->db->prepare(
                'INSERT INTO detalle_venta (
                    id_venta,
                    id_producto,
                    cantidad,
                    precio_unitario,
                    costo_unitario,
                    subtotal
                ) VALUES (
                    :id_venta,
                    :id_producto,
                    :cantidad,
                    :precio_unitario,
                    :costo_unitario,
                    :subtotal
                )'
            );
            $actualizarStock = $this->db->prepare(
                'UPDATE productos
                 SET stock = stock - :cantidad
                 WHERE id_producto = :id_producto
                   AND stock >= :cantidad_verificacion'
            );

            foreach ($lineasPedido as $linea) {
                $idProducto = (int) $linea['id_producto'];
                $producto = $productos[$idProducto] ?? null;
                $cantidad = (int) $linea['cantidad'];

                if (
                    $producto === null ||
                    (int) $producto['stock'] < $cantidad ||
                    ($disponibles[$idProducto] ?? -1) < 0
                ) {
                    throw new DomainException(
                        'No hay existencias suficientes para confirmar este pedido.'
                    );
                }

                $consultaDetalleVenta->execute([
                    'id_venta' => $idVenta,
                    'id_producto' => $idProducto,
                    'cantidad' => $cantidad,
                    'precio_unitario' => $linea['precio_unitario'],
                    'costo_unitario' => $producto['precio_compra'],
                    'subtotal' => $linea['subtotal'],
                ]);
                $actualizarStock->execute([
                    'cantidad' => $cantidad,
                    'id_producto' => $idProducto,
                    'cantidad_verificacion' => $cantidad,
                ]);

                if ($actualizarStock->rowCount() !== 1) {
                    throw new DomainException('El inventario cambió al confirmar el pedido.');
                }
            }

            $actualizarPedido = $this->db->prepare(
                "UPDATE pedidos
                 SET id_venta = :id_venta, estado = 'pagado'
                 WHERE id_pedido = :id_pedido
                   AND estado = 'pendiente'
                   AND id_venta IS NULL"
            );
            $actualizarPedido->execute([
                'id_venta' => $idVenta,
                'id_pedido' => $idPedido,
            ]);

            if ($actualizarPedido->rowCount() !== 1) {
                throw new DomainException('No se pudo actualizar el estado del pedido.');
            }

            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $error;
        }
    }

    public function buscarParaUsuario(int $idPedido, int $idUsuario): ?array
    {
        $consulta = $this->db->prepare(
            'SELECT id_pedido, id_venta, fecha, metodo_pago, tipo_entrega, estado, total
             FROM pedidos
             WHERE id_pedido = :id_pedido AND id_usuario = :id_usuario
             LIMIT 1'
        );
        $consulta->execute([
            'id_pedido' => $idPedido,
            'id_usuario' => $idUsuario,
        ]);
        $pedido = $consulta->fetch();

        if ($pedido === false) {
            return null;
        }

        $pedido['lineas'] = $this->obtenerLineas($idPedido);
        return $pedido;
    }

    public function listarParaUsuario(int $idUsuario): array
    {
        $consulta = $this->db->prepare(
            'SELECT p.id_pedido, p.id_venta, p.fecha, p.metodo_pago, p.estado, p.total,
                    dp.cantidad, pr.nombre AS producto
             FROM pedidos p
             JOIN detalle_pedido dp ON dp.id_pedido = p.id_pedido
             JOIN productos pr ON pr.id_producto = dp.id_producto
             WHERE p.id_usuario = :id_usuario
             ORDER BY p.fecha DESC, p.id_pedido DESC, pr.nombre'
        );
        $consulta->execute(['id_usuario' => $idUsuario]);

        return $this->agruparPedidos($consulta->fetchAll(), false);
    }

    public function listarPendientesParaAdministrador(): array
    {
        $consulta = $this->db->prepare(
            'SELECT p.id_pedido, p.fecha, p.metodo_pago, p.estado, p.total,
                    u.nombre AS nombre_cliente, u.apellido AS apellido_cliente, u.correo,
                    dp.cantidad, pr.nombre AS producto
             FROM pedidos p
             JOIN usuarios u ON u.id_usuario = p.id_usuario
             JOIN detalle_pedido dp ON dp.id_pedido = p.id_pedido
             JOIN productos pr ON pr.id_producto = dp.id_producto
             WHERE p.estado = :estado
             ORDER BY p.fecha DESC, p.id_pedido DESC, pr.nombre'
        );
        $consulta->execute(['estado' => 'pendiente']);

        return $this->agruparPedidos($consulta->fetchAll(), true);
    }

    private function bloquearProducto(int $idProducto): ?array
    {
        $consulta = $this->db->prepare(
            'SELECT id_producto, precio_venta, activo
             FROM productos
             WHERE id_producto = :id_producto AND activo = 1
             FOR UPDATE'
        );
        $consulta->execute(['id_producto' => $idProducto]);
        $producto = $consulta->fetch();

        return $producto === false ? null : $producto;
    }

    private function bloquearProductos(array $idsProducto): array
    {
        [$marcadores, $parametros] = $this->crearMarcadores($idsProducto);
        $consulta = $this->db->prepare(
            'SELECT id_producto, precio_venta, activo
             FROM productos
             WHERE id_producto IN (' . implode(', ', $marcadores) . ')
             ORDER BY id_producto
             FOR UPDATE'
        );
        $consulta->execute($parametros);

        $productos = [];
        foreach ($consulta->fetchAll() as $producto) {
            $productos[(int) $producto['id_producto']] = $producto;
        }

        return $productos;
    }

    private function obtenerDisponibles(array $idsProducto): array
    {
        [$marcadores, $parametros] = $this->crearMarcadores($idsProducto);
        $consulta = $this->db->prepare(
            'SELECT id_producto, stock_disponible
             FROM v_stock_disponible
             WHERE id_producto IN (' . implode(', ', $marcadores) . ')'
        );
        $consulta->execute($parametros);

        $disponibles = [];
        foreach ($consulta->fetchAll() as $fila) {
            $disponibles[(int) $fila['id_producto']] = (int) $fila['stock_disponible'];
        }

        return $disponibles;
    }

    private function obtenerUnidadesVendibles(array $idsProducto): array
    {
        [$marcadores, $parametros] = $this->crearMarcadores($idsProducto);
        $consulta = $this->db->prepare(
            'SELECT p.id_producto, p.stock_minimo, v.stock_disponible
             FROM productos p
             JOIN v_stock_disponible v ON v.id_producto = p.id_producto
             WHERE p.id_producto IN (' . implode(', ', $marcadores) . ')'
        );
        $consulta->execute($parametros);

        $unidadesVendibles = [];
        foreach ($consulta->fetchAll() as $fila) {
            $idProducto = (int) $fila['id_producto'];
            $unidadesVendibles[$idProducto] = max(
                0,
                (int) $fila['stock_disponible'] - (int) $fila['stock_minimo']
            );
        }

        return $unidadesVendibles;
    }

    private function crearMarcadores(array $idsProducto): array
    {
        $marcadores = [];
        $parametros = [];

        foreach (array_values($idsProducto) as $indice => $idProducto) {
            $marcador = ':producto_' . $indice;
            $marcadores[] = $marcador;
            $parametros[$marcador] = (int) $idProducto;
        }

        return [$marcadores, $parametros];
    }

    private function obtenerLineas(int $idPedido): array
    {
        $consulta = $this->db->prepare(
            'SELECT dp.id_producto, dp.cantidad, dp.precio_unitario, dp.subtotal,
                    p.nombre, p.imagen_url
             FROM detalle_pedido dp
             JOIN productos p ON p.id_producto = dp.id_producto
             WHERE dp.id_pedido = :id_pedido
             ORDER BY p.nombre'
        );
        $consulta->execute(['id_pedido' => $idPedido]);

        return $consulta->fetchAll();
    }

    private function agruparPedidos(array $filas, bool $incluirCliente): array
    {
        $pedidos = [];
        foreach ($filas as $fila) {
            $idPedido = (int) $fila['id_pedido'];
            if (!isset($pedidos[$idPedido])) {
                $pedidos[$idPedido] = [
                    'id_pedido' => $idPedido,
                    'fecha' => $fila['fecha'],
                    'metodo_pago' => $fila['metodo_pago'],
                    'estado' => $fila['estado'],
                    'total' => (float) $fila['total'],
                    'productos' => [],
                ];

                if ($incluirCliente) {
                    $pedidos[$idPedido]['nombre_cliente'] = trim(
                        $fila['nombre_cliente'] . ' ' . $fila['apellido_cliente']
                    );
                    $pedidos[$idPedido]['correo'] = $fila['correo'];
                }
            }

            $pedidos[$idPedido]['productos'][] = [
                'nombre' => $fila['producto'],
                'cantidad' => (int) $fila['cantidad'],
            ];
        }

        return array_values($pedidos);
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
