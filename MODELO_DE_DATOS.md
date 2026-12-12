# Modelo de datos — LeonWheels

Documento actualizado para revisar la estructura actual de la base de datos
`autos_escala`.

## Resumen

El sistema usa MySQL/MariaDB e InnoDB. Los datos se organizan en:

- catálogo de productos;
- usuarios y permisos;
- carrito y pedidos;
- ventas y detalle de ventas;
- apartados;
- catálogos de marcas, escalas y series.

La vista `v_stock_disponible` calcula las existencias disponibles después de
reservar unidades vigentes.

## Diagrama de relaciones

```mermaid
erDiagram
    ROLES ||--o{ USUARIOS : asigna
    USUARIOS ||--o{ CARRITO : contiene
    USUARIOS ||--o{ PEDIDOS : realiza
    USUARIOS ||--o{ APARTADOS : registra
    USUARIOS ||--o{ VENTAS : registra

    MARCAS ||--o{ PRODUCTOS : clasifica
    ESCALAS ||--o{ PRODUCTOS : clasifica
    SERIES ||--o{ PRODUCTOS : agrupa

    PRODUCTOS ||--o{ CARRITO : se_agrega
    PRODUCTOS ||--o{ DETALLE_PEDIDO : aparece
    PRODUCTOS ||--o{ DETALLE_VENTA : aparece
    PRODUCTOS ||--o{ APARTADOS : se_aparta

    PEDIDOS ||--o{ DETALLE_PEDIDO : contiene
    PEDIDOS o|--|| VENTAS : genera
    VENTAS ||--o{ DETALLE_VENTA : contiene
```

## Tablas principales

### `roles`

| Columna | Tipo | Restricción |
|---|---|---|
| `id_rol` | `INT UNSIGNED` | Llave primaria, autoincrementable |
| `nombre` | `VARCHAR(30)` | Obligatorio, único |

Roles actuales: `administrador` y `cliente`.

### `usuarios`

| Columna | Tipo | Restricción |
|---|---|---|
| `id_usuario` | `INT UNSIGNED` | Llave primaria |
| `nombre` | `VARCHAR(60)` | Obligatorio |
| `apellido` | `VARCHAR(60)` | Obligatorio |
| `correo` | `VARCHAR(100)` | Obligatorio, único |
| `contrasena` | `VARCHAR(255)` | Hash de contraseña |
| `telefono` | `VARCHAR(15)` | Opcional |
| `id_rol` | `INT UNSIGNED` | Llave foránea a `roles` |
| `activo` | `TINYINT(1)` | `1` activo, `0` inactivo |
| `fecha_registro` | `DATETIME` | Fecha actual por defecto |

### `marcas`

| Columna | Tipo | Restricción |
|---|---|---|
| `id_marca` | `INT UNSIGNED` | Llave primaria |
| `nombre` | `VARCHAR(50)` | Obligatorio, único |

La página `?c=productos&a=catalogos` permite agregar y editar marcas sin
modificar la base de datos directamente.

### `escalas`

| Columna | Tipo | Restricción |
|---|---|---|
| `id_escala` | `INT UNSIGNED` | Llave primaria |
| `nombre` | `VARCHAR(10)` | Obligatorio, único |

La misma página permite agregar y editar escalas.

### `series`

| Columna | Tipo | Restricción |
|---|---|---|
| `id_serie` | `INT UNSIGNED` | Llave primaria |
| `nombre` | `VARCHAR(80)` | Obligatorio, único |

Una serie es opcional en el producto.

### `productos`

| Columna | Tipo | Restricción |
|---|---|---|
| `id_producto` | `INT UNSIGNED` | Llave primaria |
| `codigo_barras` | `VARCHAR(30)` | Obligatorio, único |
| `nombre` | `VARCHAR(100)` | Obligatorio |
| `descripcion` | `VARCHAR(255)` | Opcional |
| `id_marca` | `INT UNSIGNED` | Llave foránea a `marcas` |
| `id_escala` | `INT UNSIGNED` | Llave foránea a `escalas` |
| `id_serie` | `INT UNSIGNED` | Llave foránea opcional a `series` |
| `precio_compra` | `DECIMAL(10,2)` | Mayor o igual que cero |
| `precio_venta` | `DECIMAL(10,2)` | Mayor o igual que cero |
| `stock` | `INT UNSIGNED` | Existencias físicas |
| `stock_minimo` | `INT UNSIGNED` | Umbral para alerta |
| `imagen_url` | `VARCHAR(255)` | Ruta local o URL HTTPS |
| `activo` | `TINYINT(1)` | Eliminación lógica |

La eliminación de un producto cambia `activo` a `0`. Los registros históricos
de ventas y pedidos se conservan.

### `carrito`

Llave primaria compuesta: (`id_usuario`, `id_producto`).

| Columna | Tipo |
|---|---|
| `id_usuario` | Llave foránea a `usuarios` |
| `id_producto` | Llave foránea a `productos` |
| `cantidad` | Entero positivo |

### `pedidos`

| Columna | Tipo | Restricción |
|---|---|---|
| `id_pedido` | `INT UNSIGNED` | Llave primaria |
| `id_usuario` | `INT UNSIGNED` | Llave foránea a `usuarios` |
| `id_venta` | `INT UNSIGNED` | Llave foránea opcional a `ventas` |
| `fecha` | `DATETIME` | Fecha actual por defecto |
| `metodo_pago` | `ENUM` | `pago_en_tienda` o `transferencia` |
| `tipo_entrega` | `ENUM` | `recoger_en_tienda` |
| `estado` | `ENUM` | pendiente, pagado, preparando, entregado o cancelado |
| `total` | `DECIMAL(10,2)` | Mayor o igual que cero |

### `detalle_pedido`

| Columna | Tipo |
|---|---|
| `id_detalle` | Llave primaria |
| `id_pedido` | Llave foránea a `pedidos` |
| `id_producto` | Llave foránea a `productos` |
| `cantidad` | Entero positivo |
| `precio_unitario` | Precio registrado al crear el pedido |
| `subtotal` | `cantidad * precio_unitario` |

### `ventas`

| Columna | Tipo | Restricción |
|---|---|---|
| `id_venta` | `INT UNSIGNED` | Llave primaria |
| `fecha` | `DATETIME` | Fecha actual por defecto |
| `id_usuario_registra` | `INT UNSIGNED` | Usuario que registró la venta |
| `canal` | `ENUM` | `tienda` o `en_linea` |
| `metodo_pago` | `ENUM` | efectivo, transferencia o tarjeta |
| `estado` | `ENUM` | completada o anulada |
| `total` | `DECIMAL(10,2)` | Mayor o igual que cero |

### `detalle_venta`

| Columna | Tipo |
|---|---|
| `id_detalle` | Llave primaria |
| `id_venta` | Llave foránea a `ventas` |
| `id_producto` | Llave foránea a `productos` |
| `cantidad` | Entero positivo |
| `precio_unitario` | Precio vendido |
| `costo_unitario` | Costo de compra |
| `subtotal` | `cantidad * precio_unitario` |

### `apartados`

| Columna | Tipo |
|---|---|
| `id_apartado` | Llave primaria |
| `id_producto` | Llave foránea a `productos` |
| `id_usuario_registra` | Llave foránea a `usuarios` |
| `nombre_cliente` | Nombre del cliente |
| `telefono_cliente` | Teléfono opcional |
| `cantidad` | Entero positivo |
| `precio_total` | Precio total |
| `anticipo` | Anticipo, sin superar el total |
| `fecha_apartado` | Fecha del apartado |
| `fecha_limite` | Fecha límite, no anterior al apartado |
| `estado` | vigente, liquidado, cancelado o vencido |

## Vista `v_stock_disponible`

La vista combina `productos` con las reservas vigentes:

- apartados con estado `vigente`;
- pedidos con estado `pendiente`, `pagado` o `preparando`;
- pedidos que todavía no tienen una venta asociada.

Fórmula:

```text
stock_disponible = stock - cantidad_reservada
```

El panel de administración muestra una alerta cuando:

```text
stock_disponible <= stock_minimo
```

Los productos inactivos no aparecen en las alertas.

## Relaciones importantes

- Un usuario tiene un rol.
- Un usuario puede tener varios pedidos, registros de carrito y ventas.
- Un producto pertenece a una marca y una escala.
- Un producto puede pertenecer a una serie.
- Un pedido contiene uno o varios productos mediante `detalle_pedido`.
- Una venta contiene uno o varios productos mediante `detalle_venta`.
- Un pedido puede generar una venta mediante `pedidos.id_venta`.
- Los apartados reservan unidades y afectan `v_stock_disponible`.

## Reglas del sistema

1. Los precios de compra y venta no pueden ser negativos.
2. El código de barras de un producto es único.
3. El correo de un usuario es único.
4. Los nombres de marcas, escalas y series son únicos.
5. Las cantidades deben ser mayores que cero.
6. El stock disponible considera las reservas pendientes.
7. La eliminación de productos es lógica y conserva el historial.
8. Los reportes administrativos leen ventas, pedidos, inventario y alertas.
