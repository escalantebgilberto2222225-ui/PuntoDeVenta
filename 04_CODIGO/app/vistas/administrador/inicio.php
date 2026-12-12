
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Panel de administración</title>
    <link rel="stylesheet" href="css/admin.css">
</head>
<body>
    <main class="admin-shell">
        <header class="admin-header">
            <div>
                <span class="admin-kicker">LeonWheels</span>
                <h1>Panel de administración</h1>
                <p>Bienvenido, <?= htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <nav>
                <a href="?c=ventas&a=caja">Punto de venta</a>
                <a href="?c=productos&a=administrar">Productos e inventario</a>
                <a href="?c=productos&a=catalogos">Catálogo de marcas y escalas</a>
                <a href="?c=ventas&a=reporteAdministrador">Descargar reporte PDF</a>
                <a href="?c=admin&a=crearCuenta">Crear cuenta de administrador</a>
            </nav>
        </header>
    <?php if ($mensajeAdmin !== null): ?>
        <p class="admin-message <?= !empty($mensajeAdmin['error']) ? 'is-error' : '' ?>"
            role="<?= !empty($mensajeAdmin['error']) ? 'alert' : 'status' ?>">
            <?= htmlspecialchars($mensajeAdmin['texto'], ENT_QUOTES, 'UTF-8') ?>
        </p>
    <?php endif; ?>
    <section class="stock-alert-panel <?= $alertasStock !== [] ? 'has-alerts' : 'is-clear' ?>"
        aria-labelledby="alertas-stock">
        <h2 id="alertas-stock">Alertas de inventario</h2>
        <?php if ($alertasStock === []): ?>
            <p class="stock-alert-empty">No hay productos con stock bajo.</p>
        <?php else: ?>
            <p class="stock-alert-caption">Revisa estos productos; se muestran las existencias disponibles después de reservar pedidos.</p>
            <ul class="stock-alert-list">
                <?php foreach ($alertasStock as $producto): ?>
                    <?php $sinStock = (int) $producto['stock_disponible'] === 0; ?>
                    <li class="<?= $sinStock ? 'out-of-stock' : 'low-stock' ?>">
                        <strong><?= htmlspecialchars($producto['nombre'], ENT_QUOTES, 'UTF-8') ?></strong>
                        <span>
                            <?php if ($sinStock): ?>
                                Sin stock
                            <?php else: ?>
                                Stock bajo
                            <?php endif; ?>
                            · Disponible: <?= (int) $producto['stock_disponible'] ?>
                            · Mínimo: <?= (int) $producto['stock_minimo'] ?>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
    <section class="orders-panel" aria-labelledby="pedidos-pendientes">
        <h2 id="pedidos-pendientes">
            Encargos nuevos
            <?php if ($pedidosNuevos !== []): ?>
                <span class="order-count"><?= count($pedidosNuevos) ?></span>
            <?php endif; ?>
        </h2>
        <p class="orders-caption">Pedidos apartados que esperan confirmación de pago.</p>
        <?php if ($pedidosNuevos === []): ?>
            <p class="no-orders">No hay pedidos pendientes por ahora.</p>
        <?php else: ?>
            <?php foreach ($pedidosNuevos as $pedido): ?>
                <article class="order-card">
                    <h3>Pedido #<?= (int) $pedido['id_pedido'] ?> · <?= htmlspecialchars($pedido['nombre_cliente'], ENT_QUOTES, 'UTF-8') ?></h3>
                    <p>
                        <?= htmlspecialchars($pedido['correo'], ENT_QUOTES, 'UTF-8') ?>
                        · <?= htmlspecialchars($pedido['fecha'], ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <ul class="order-products">
                        <?php foreach ($pedido['productos'] as $producto): ?>
                            <li>
                                <?= htmlspecialchars($producto['nombre'], ENT_QUOTES, 'UTF-8') ?>
                                × <?= (int) $producto['cantidad'] ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <p>
                        Total: $<?= number_format($pedido['total'], 2) ?>
                        · Pago:
                        <?= $pedido['metodo_pago'] === 'transferencia' ? 'Transferencia bancaria' : 'Pagar en tienda' ?>
                        · Estado: <?= htmlspecialchars(ucfirst($pedido['estado']), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <p>Confirma el pago únicamente después de verificar que fue recibido.</p>
                    <div class="order-actions">
                    <form method="post" action="?c=pedidos&a=confirmarPago">
                        <input type="hidden" name="token_csrf" value="<?= htmlspecialchars($tokenCsrf, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="id_pedido" value="<?= (int) $pedido['id_pedido'] ?>">
                        <button type="submit">Confirmar pago y registrar venta</button>
                    </form>
                    <form method="post" action="?c=pedidos&a=cancelar">
                        <input type="hidden" name="token_csrf" value="<?= htmlspecialchars($tokenCsrf, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="id_pedido" value="<?= (int) $pedido['id_pedido'] ?>">
                        <button type="submit">Cancelar pedido y liberar stock</button>
                    </form>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
    </main>
</body>
</html>