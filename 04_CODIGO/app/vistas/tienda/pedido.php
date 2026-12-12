<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pedido #<?= (int) $pedido['id_pedido'] ?> | LeonWheels</title>
    <link rel="stylesheet" href="css/tienda.css">
</head>
<body>
    <header class="topbar">
        <a class="brand" href="?c=tienda&a=index" aria-label="LeonWheels, tienda">
            <span class="brand-icon" aria-hidden="true">LW</span>
            <span>Leon<span>Wheels</span></span>
        </a>
        <a class="back-link" href="?c=tienda&a=index">Volver a la tienda</a>
    </header>
    <main class="order-page">
        <section class="order-confirmation">
            <div class="confirmation-icon" aria-hidden="true">✓</div>
            <span class="section-kicker">Pedido recibido</span>
            <h1>
                <?php if ($pedido['estado'] === 'pendiente'): ?>
                    Tu modelo está apartado.
                <?php elseif ($pedido['estado'] === 'pagado'): ?>
                    Pago confirmado.
                <?php elseif ($pedido['estado'] === 'cancelado'): ?>
                    Pedido cancelado.
                <?php else: ?>
                    Tu pedido está <?= htmlspecialchars($pedido['estado'], ENT_QUOTES, 'UTF-8') ?>.
                <?php endif; ?>
            </h1>
            <p>
                <?php if ($pedido['estado'] === 'pendiente'): ?>
                    El administrador ya puede ver tu encargo. Tu pedido quedará reservado mientras coordinan el pago y la recogida.
                <?php elseif ($pedido['estado'] === 'pagado'): ?>
                    El pago fue confirmado por la tienda. Tu pedido está registrado y el inventario fue actualizado.
                <?php elseif ($pedido['estado'] === 'cancelado'): ?>
                    El pedido fue cancelado y las existencias reservadas quedaron disponibles nuevamente.
                <?php else: ?>
                    Consulta con la tienda si necesitas más información sobre tu pedido.
                <?php endif; ?>
            </p>
            <div class="order-reference">
                <span>Número de pedido</span>
                <strong>#<?= (int) $pedido['id_pedido'] ?></strong>
            </div>
            <div class="confirmation-details">
                <div>
                    <span>Estado</span>
                    <strong><?= htmlspecialchars(ucfirst($pedido['estado']), ENT_QUOTES, 'UTF-8') ?></strong>
                </div>
                <div>
                    <span>Forma de pago elegida</span>
                    <strong><?= $pedido['metodo_pago'] === 'transferencia' ? 'Transferencia bancaria' : 'Pagar al recoger en tienda' ?></strong>
                </div>
                <div>
                    <span>Entrega</span>
                    <strong>Recoger en tienda</strong>
                </div>
            </div>
            <div class="confirmation-items">
                <?php foreach ($pedido['lineas'] as $linea): ?>
                    <div class="confirmation-item">
                        <span><?= htmlspecialchars($linea['nombre'], ENT_QUOTES, 'UTF-8') ?> × <?= (int) $linea['cantidad'] ?></span>
                        <strong>$<?= number_format((float) $linea['subtotal'], 2) ?></strong>
                    </div>
                <?php endforeach; ?>
                <div class="confirmation-total">
                    <span>Total del pedido</span>
                    <strong>$<?= number_format((float) $pedido['total'], 2) ?></strong>
                </div>
            </div>
            <?php if ($pedido['estado'] === 'pendiente'): ?>
                <p class="payment-note confirmation-note">Este pedido está pendiente de pago; aún no se realizó ningún cobro en línea. El pago por Mercado Pago estará disponible cuando la tienda configure su cuenta.</p>
            <?php endif; ?>
            <?php if ($pedido['estado'] === 'pagado' && !empty($pedido['id_venta'])): ?>
                <a class="checkout-button confirmation-button"
                    href="?c=tienda&a=descargarTicket&id=<?= (int) $pedido['id_pedido'] ?>">
                    Descargar ticket de compra en PDF
                </a>
            <?php endif; ?>
            <?php if ($pedido['estado'] === 'pendiente'): ?>
                <form method="post" action="?c=tienda&a=cancelarPedido">
                    <input type="hidden" name="token_csrf" value="<?= htmlspecialchars($tokenCsrf, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="id_pedido" value="<?= (int) $pedido['id_pedido'] ?>">
                    <button class="cancel-order-button" type="submit">Cancelar este pedido</button>
                </form>
            <?php endif; ?>
            <a class="checkout-button confirmation-button" href="?c=tienda&a=index#pedidos">Ver mis pedidos</a>
        </section>
    </main>
</body>
</html>
