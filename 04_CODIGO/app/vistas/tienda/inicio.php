<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tienda | LeonWheels</title>
    <link rel="stylesheet" href="css/tienda.css">
</head>
<body>
    <header class="topbar">
        <a class="brand" href="?c=tienda&a=index" aria-label="LeonWheels, inicio">
            <span class="brand-icon" aria-hidden="true">LW</span>
            <span>Leon<span>Wheels</span></span>
        </a>
        <form class="search" method="get" action="index.php" role="search">
            <input type="hidden" name="c" value="tienda">
            <input type="hidden" name="a" value="index">
            <label class="sr-only" for="busqueda">Buscar modelos</label>
            <input id="busqueda" name="q" type="search" value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>"
                placeholder="Buscar modelos y marcas">
            <button type="submit" aria-label="Buscar">⌕</button>
        </form>
        <nav class="top-links">
            <a href="#pedidos">Mis pedidos</a>
            <a class="cart-link" href="#carrito">
                <span aria-hidden="true">🛒</span> Carrito
                <b><?= count($carrito['productos']) ?></b>
            </a>
        </nav>
    </header>

    <main class="store-shell">
        <section class="hero">
            <div class="hero-copy">
                <span class="hero-kicker">Colecciona tu siguiente favorito</span>
                <h1>Modelos que<br><span>aceleran tu colección.</span></h1>
                <p>Explora autos a escala, revisa existencias y aparta tus modelos favoritos.</p>
                <a class="hero-button" href="#catalogo">Explorar modelos <span aria-hidden="true">→</span></a>
            </div>
            <div class="hero-car" aria-hidden="true">
                <div class="speed-line line-one"></div>
                <div class="speed-line line-two"></div>
                <svg viewBox="0 0 360 180">
                    <path class="car-shadow" d="M37 139h292v16H37z"/>
                    <path class="car-body" d="m43 119 12-29c5-12 16-20 29-23l49-10 38-37c7-7 17-11 27-11h57c13 0 25 7 32 18l26 42 21 9c10 4 16 13 16 24v24H35v-4c0-2 3-3 8-3Z"/>
                    <path class="car-window" d="m146 67 34-33c5-5 12-8 20-8h24v41h-78Zm86-41h22c8 0 15 4 19 11l19 30h-60V26Z"/>
                    <path class="car-detail" d="M38 116h36m204 0h46M177 31v41m55-44v44"/>
                    <path class="car-light" d="m316 103 20 7v12h-20z"/>
                    <path class="wheel" d="M117 129a25 25 0 1 0 50 0 25 25 0 0 0-50 0Zm142 0a25 25 0 1 0 50 0 25 25 0 0 0-50 0Z"/>
                    <circle class="hub" cx="142" cy="129" r="9"/>
                    <circle class="hub" cx="284" cy="129" r="9"/>
                </svg>
                <span class="hero-stamp">LEON<br>WHEELS</span>
            </div>
            <div class="hero-orbit orbit-one"></div>
            <div class="hero-orbit orbit-two"></div>
        </section>

        <?php if ($mensaje !== null): ?>
            <div class="notice <?= !empty($mensaje['error']) ? 'notice-error' : '' ?>" role="<?= !empty($mensaje['error']) ? 'alert' : 'status' ?>">
                <?= htmlspecialchars((string) $mensaje['texto'], ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <div class="content-grid">
            <section id="catalogo" class="catalog">
                <div class="section-heading">
                    <div>
                        <span class="section-kicker">La colección</span>
                        <h2><?= $busqueda === '' ? 'Encuentra tu próximo modelo' : 'Resultados de búsqueda' ?></h2>
                    </div>
                    <span class="result-count"><?= count($productos) ?> modelos</span>
                </div>

                <?php if ($productos === []): ?>
                    <div class="empty-state">
                        <span aria-hidden="true">⌕</span>
                        <h3>No encontramos modelos</h3>
                        <p>Prueba con otro nombre, marca o escala.</p>
                        <a href="?c=tienda&a=index">Ver toda la colección</a>
                    </div>
                <?php else: ?>
                    <div class="product-grid">
                        <?php foreach ($productos as $producto): ?>
                            <?php $disponible = (int) $producto['stock_disponible']; ?>
                            <article class="product-card">
                                <div class="product-image">
                                    <?php if (!empty($producto['imagen_url'])): ?>
                                        <img src="<?= htmlspecialchars($producto['imagen_url'], ENT_QUOTES, 'UTF-8') ?>"
                                            alt="<?= htmlspecialchars($producto['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                                            loading="lazy">
                                    <?php else: ?>
                                        <div class="image-placeholder" aria-label="Imagen no disponible">
                                            <svg viewBox="0 0 80 54" aria-hidden="true">
                                                <path d="m9 37 5-12c2-5 6-8 11-9l13-3 10-10c2-2 4-3 7-3h10c4 0 7 2 9 5l7 12 4 2c2 1 3 3 3 6v8H8v-1c0-1 0-1 1-1Z"/>
                                                <circle cx="27" cy="37" r="7"/><circle cx="66" cy="37" r="7"/>
                                            </svg>
                                            <span>LeonWheels</span>
                                        </div>
                                    <?php endif; ?>
                                    <span class="stock-badge <?= $disponible > 0 ? 'in-stock' : 'out-stock' ?>">
                                        <?= $disponible > 0 ? 'Disponible' : 'Agotado' ?>
                                    </span>
                                </div>
                                <div class="product-info">
                                    <p class="product-brand">
                                        <?= htmlspecialchars($producto['marca'], ENT_QUOTES, 'UTF-8') ?>
                                        <span>·</span>
                                        Escala <?= htmlspecialchars($producto['escala'], ENT_QUOTES, 'UTF-8') ?>
                                    </p>
                                    <h3><?= htmlspecialchars($producto['nombre'], ENT_QUOTES, 'UTF-8') ?></h3>
                                    <?php if (!empty($producto['descripcion'])): ?>
                                        <p class="product-description"><?= htmlspecialchars($producto['descripcion'], ENT_QUOTES, 'UTF-8') ?></p>
                                    <?php endif; ?>
                                    <p class="product-stock">
                                        <?php if ($disponible > 0): ?>
                                            <span class="stock-dot"></span>
                                            <?= $disponible ?> en stock
                                        <?php else: ?>
                                            Sin existencias por ahora
                                        <?php endif; ?>
                                    </p>
                                    <div class="product-buy">
                                        <strong>$<?= number_format((float) $producto['precio_venta'], 2) ?></strong>
                                        <form method="post" action="?c=tienda&a=agregar">
                                            <input type="hidden" name="token_csrf" value="<?= htmlspecialchars($tokenCsrf, ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="id_producto" value="<?= (int) $producto['id_producto'] ?>">
                                            <button type="submit" <?= $disponible < 1 ? 'disabled' : '' ?>>
                                                <?= $disponible > 0 ? 'Agregar' : 'Agotado' ?>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <aside id="carrito" class="cart-panel">
                <div class="cart-heading">
                    <div>
                        <span class="section-kicker">Tu selección</span>
                        <h2>Carrito <span><?= count($carrito['productos']) ?></span></h2>
                    </div>
                    <span class="cart-icon" aria-hidden="true">🛒</span>
                </div>

                <?php if ($carrito['productos'] === []): ?>
                    <div class="cart-empty">
                        <div class="cart-empty-icon" aria-hidden="true">＋</div>
                        <h3>Tu carrito está vacío</h3>
                        <p>Agrega un modelo para empezar tu pedido.</p>
                    </div>
                <?php else: ?>
                    <div class="cart-items">
                        <?php $carritoPuedeFinalizar = true; ?>
                        <?php foreach ($carrito['productos'] as $producto): ?>
                            <?php
                            $unidadesVendibles = max(
                                0,
                                (int) $producto['stock_disponible'] - (int) $producto['stock_minimo']
                            );
                            $cantidadSuperaDisponible = (int) $producto['cantidad'] > $unidadesVendibles;
                            if ((int) $producto['activo'] !== 1 || $cantidadSuperaDisponible) {
                                $carritoPuedeFinalizar = false;
                            }
                            ?>
                            <div class="cart-item">
                                <div class="cart-item-image">
                                    <?php if (!empty($producto['imagen_url'])): ?>
                                        <img src="<?= htmlspecialchars($producto['imagen_url'], ENT_QUOTES, 'UTF-8') ?>"
                                            alt="" loading="lazy">
                                    <?php else: ?>
                                        <span aria-hidden="true">LW</span>
                                    <?php endif; ?>
                                </div>
                                <div class="cart-item-info">
                                    <h3><?= htmlspecialchars($producto['nombre'], ENT_QUOTES, 'UTF-8') ?></h3>
                                    <p><?= htmlspecialchars($producto['marca'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($producto['escala'], ENT_QUOTES, 'UTF-8') ?></p>
                                    <?php if ((int) $producto['activo'] !== 1): ?>
                                        <p class="cart-warning">Este modelo ya no está disponible. Elimínalo para continuar.</p>
                                    <?php elseif ($cantidadSuperaDisponible): ?>
                                        <p class="cart-warning">El producto llegó al mínimo de existencias o ya no hay suficientes unidades para venta. Reduce la cantidad o elimínalo.</p>
                                    <?php endif; ?>
                                    <strong>$<?= number_format($producto['precio_venta'], 2) ?></strong>
                                    <div class="quantity-actions">
                                        <form method="post" action="?c=tienda&a=actualizar">
                                            <input type="hidden" name="token_csrf" value="<?= htmlspecialchars($tokenCsrf, ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="id_producto" value="<?= (int) $producto['id_producto'] ?>">
                                            <input type="hidden" name="cantidad" value="<?= (int) $producto['cantidad'] - 1 ?>">
                                            <button type="submit" aria-label="Quitar una unidad">−</button>
                                        </form>
                                        <span><?= (int) $producto['cantidad'] ?></span>
                                        <form method="post" action="?c=tienda&a=actualizar">
                                            <input type="hidden" name="token_csrf" value="<?= htmlspecialchars($tokenCsrf, ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="id_producto" value="<?= (int) $producto['id_producto'] ?>">
                                            <input type="hidden" name="cantidad" value="<?= (int) $producto['cantidad'] + 1 ?>">
                                            <button type="submit" aria-label="Agregar una unidad"
                                                <?= (int) $producto['activo'] !== 1 || (int) $producto['cantidad'] >= $unidadesVendibles ? 'disabled' : '' ?>>+</button>
                                        </form>
                                    </div>
                                </div>
                                <form class="remove-form" method="post" action="?c=tienda&a=quitar">
                                    <input type="hidden" name="token_csrf" value="<?= htmlspecialchars($tokenCsrf, ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="id_producto" value="<?= (int) $producto['id_producto'] ?>">
                                    <button type="submit" aria-label="Eliminar <?= htmlspecialchars($producto['nombre'], ENT_QUOTES, 'UTF-8') ?>">×</button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="cart-totals">
                        <span>Subtotal</span>
                        <strong>$<?= number_format($carrito['total'], 2) ?></strong>
                        <span>Entrega</span>
                        <strong class="pickup">Recoger en tienda</strong>
                    </div>
                    <div class="cart-total">
                        <span>Total</span>
                        <strong>$<?= number_format($carrito['total'], 2) ?></strong>
                    </div>

                    <form class="checkout-form" method="post" action="?c=tienda&a=finalizar">
                        <input type="hidden" name="token_csrf" value="<?= htmlspecialchars($tokenCsrf, ENT_QUOTES, 'UTF-8') ?>">
                        <label for="metodo_pago">Forma de pago</label>
                        <select id="metodo_pago" name="metodo_pago" required>
                            <option value="transferencia">Transferencia bancaria</option>
                            <option value="pago_en_tienda">Pagar al recoger en tienda</option>
                        </select>
                        <p class="payment-note">El pedido quedará apartado y pendiente de pago. El administrador confirmará contigo el siguiente paso. No se procesa ningún cobro en línea todavía.</p>
                        <button class="checkout-button" type="submit" <?= !$carritoPuedeFinalizar ? 'disabled' : '' ?>>
                            Apartar y confirmar pedido <span aria-hidden="true">→</span>
                        </button>
                    </form>
                <?php endif; ?>
            </aside>
        </div>

        <section id="pedidos" class="orders-section">
            <div class="section-heading">
                <div>
                    <span class="section-kicker">Tu cuenta</span>
                    <h2>Mis pedidos</h2>
                </div>
            </div>
            <?php if ($pedidos === []): ?>
                <p class="orders-empty">Cuando confirmes un pedido, aquí podrás revisar su estado.</p>
            <?php else: ?>
                <div class="orders-list">
                    <?php foreach ($pedidos as $pedidoCliente): ?>
                        <a class="order-row" href="?c=tienda&a=pedido&id=<?= (int) $pedidoCliente['id_pedido'] ?>">
                            <span class="order-number">Pedido #<?= (int) $pedidoCliente['id_pedido'] ?></span>
                            <span><?= htmlspecialchars(implode(', ', array_map(
                                static fn (array $item): string => $item['nombre'] . ' × ' . $item['cantidad'],
                                $pedidoCliente['productos']
                            )), ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="order-status"><?= htmlspecialchars(ucfirst($pedidoCliente['estado']), ENT_QUOTES, 'UTF-8') ?></span>
                            <strong>$<?= number_format($pedidoCliente['total'], 2) ?></strong>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <footer class="store-footer">
        <a class="brand" href="?c=tienda&a=index"><span class="brand-icon" aria-hidden="true">LW</span><span>Leon<span>Wheels</span></span></a>
        <p>Tu próxima pieza favorita está a escala.</p>
    </footer>
</body>
</html>
