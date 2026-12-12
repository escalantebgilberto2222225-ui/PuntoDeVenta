<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Administrar productos</title>
</head>
<body>
    <h1>Productos e inventario</h1>
    <p><a href="?c=admin&a=inicio">Volver al panel</a></p>
    <p><a href="?c=productos&a=nuevo">Registrar producto</a></p>
    <p><a href="?c=productos&a=catalogos">Catálogo de marcas y escalas</a></p>

    <?php if (isset($_GET['creado']) && $_GET['creado'] === '1'): ?>
        <p role="status">El producto se registró correctamente.</p>
    <?php endif; ?>

    <?php if ($mensajeProducto !== null): ?>
        <p role="<?= !empty($mensajeProducto['error']) ? 'alert' : 'status' ?>">
            <?= htmlspecialchars($mensajeProducto['texto'], ENT_QUOTES, 'UTF-8') ?>
        </p>
    <?php endif; ?>

    <?php if ($productos === []): ?>
        <p>No hay productos registrados.</p>
    <?php else: ?>
        <table border="1" cellpadding="6">
            <thead>
                <tr>
                    <th>Código</th>
                    <th>Producto</th>
                    <th>Imagen</th>
                    <th>Marca</th>
                    <th>Escala</th>
                    <th>Precio</th>
                    <th>Stock físico</th>
                    <th>Disponible</th>
                    <th>Mínimo de venta</th>
                    <th>Estado</th>
                    <th>Agregar existencias</th>
                    <th>Eliminar</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($productos as $producto): ?>
                    <tr>
                        <td><?= htmlspecialchars($producto['codigo_barras'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($producto['nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <?php if (!empty($producto['imagen_url'])): ?>
                                <img src="<?= htmlspecialchars($producto['imagen_url'], ENT_QUOTES, 'UTF-8') ?>"
                                    alt="" width="72" height="48" style="object-fit: cover">
                            <?php else: ?>
                                <span>Sin imagen</span>
                            <?php endif; ?>
                            <form method="post" action="?c=productos&a=imagen">
                                <input type="hidden" name="token_csrf"
                                    value="<?= htmlspecialchars($tokenCsrf, ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="id_producto" value="<?= (int) $producto['id_producto'] ?>">
                                <label class="sr-only" for="imagen-<?= (int) $producto['id_producto'] ?>">
                                    Imagen de <?= htmlspecialchars($producto['nombre'], ENT_QUOTES, 'UTF-8') ?>
                                </label>
                                <input id="imagen-<?= (int) $producto['id_producto'] ?>" name="imagen_url"
                                    maxlength="255" placeholder="imagenes/modelo.jpg o https://"
                                    value="<?= htmlspecialchars((string) ($producto['imagen_url'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                <button type="submit">Guardar imagen</button>
                            </form>
                        </td>
                        <td><?= htmlspecialchars($producto['marca'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($producto['escala'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td>$<?= number_format((float) $producto['precio_venta'], 2) ?></td>
                        <td><?= (int) $producto['stock'] ?></td>
                        <td><?= (int) $producto['stock_disponible'] ?></td>
                        <td><?= (int) $producto['stock_minimo'] ?></td>
                        <td><?= ((int) $producto['activo'] === 1) ? 'Activo' : 'Inactivo' ?></td>
                        <td>
                            <form method="post" action="?c=productos&a=aumentarStock">
                                <input type="hidden" name="token_csrf"
                                    value="<?= htmlspecialchars($tokenCsrf, ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="id_producto" value="<?= (int) $producto['id_producto'] ?>">
                                <label class="sr-only" for="cantidad-<?= (int) $producto['id_producto'] ?>">
                                    Cantidad que se agregará a <?= htmlspecialchars($producto['nombre'], ENT_QUOTES, 'UTF-8') ?>
                                </label>
                                <input id="cantidad-<?= (int) $producto['id_producto'] ?>" name="cantidad"
                                    type="number" min="1" step="1" required>
                                <button type="submit">Agregar stock</button>
                            </form>
                        </td>
                        <td>
                            <?php if ((int) $producto['activo'] === 1): ?>
                                <form method="post" action="?c=productos&a=eliminar"
                                    onsubmit="return confirm('¿Eliminar este producto? Ya no aparecerá en la tienda.')">
                                    <input type="hidden" name="token_csrf"
                                        value="<?= htmlspecialchars($tokenCsrf, ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="id_producto"
                                        value="<?= (int) $producto['id_producto'] ?>">
                                    <button type="submit">Eliminar producto</button>
                                </form>
                            <?php else: ?>
                                <span>Producto eliminado</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</body>
</html>
