<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Registrar producto | LeonWheels</title>
    <link rel="stylesheet" href="css/admin.css">
</head>
<body>
    <main class="admin-shell product-form-shell">
        <a class="form-back" href="?c=productos&a=administrar">← Volver a productos</a>
        <header class="product-form-header">
            <span class="admin-kicker">Inventario · LeonWheels</span>
            <h1>Registrar producto</h1>
            <p>Completa la información del modelo para agregarlo al catálogo.</p>
        </header>

    <?php if ($error !== null): ?>
        <div class="admin-message is-error product-error" role="alert" aria-live="assertive">
            <strong>No se pudo guardar el producto.</strong>
            <span><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></span>
            <?php if (str_contains($error, 'imagen')): ?>
                <span>Ejemplo válido: <code>imagenes/Ferrari F40.png</code>. Asegúrate de que el archivo exista dentro de <code>publico/imagenes/</code>.</span>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <form class="product-form" method="post" action="?c=productos&a=guardar">
        <input
            type="hidden"
            name="token_csrf"
            value="<?= htmlspecialchars($tokenCsrf, ENT_QUOTES, 'UTF-8') ?>"
        >

        <p>
            <label for="codigo_barras">Código de barras</label>
            <input id="codigo_barras" name="codigo_barras" maxlength="30" required
                value="<?= htmlspecialchars((string) ($datos['codigo_barras'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
        </p>

        <p>
            <label for="nombre">Nombre o modelo</label>
            <input id="nombre" name="nombre" maxlength="100" required
                value="<?= htmlspecialchars((string) ($datos['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
        </p>

        <p>
            <label for="descripcion">Descripción</label>
            <textarea id="descripcion" name="descripcion" maxlength="255"><?= htmlspecialchars((string) ($datos['descripcion'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
        </p>

        <p>
            <label for="imagen_url">Imagen del producto</label>
            <input id="imagen_url" name="imagen_url" maxlength="255"
                placeholder="imagenes/modelo.jpg o https://..."
                value="<?= htmlspecialchars((string) ($datos['imagen_url'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            <small>
                Opcional. Usa una imagen existente en <code>publico/imagenes/</code>, por ejemplo
                <code>imagenes/Ferrari F40.png</code>, o una dirección que empiece con <code>https://</code>.
                También se acepta escribir <code>publico/imagenes/...</code>.
            </small>
        </p>

        <p>
            <label for="id_marca">Marca</label>
            <select id="id_marca" name="id_marca" required>
                <option value="">Selecciona una marca</option>
                <?php foreach ($marcas as $marca): ?>
                    <option value="<?= (int) $marca['id_marca'] ?>"
                        <?= (string) ($datos['id_marca'] ?? '') === (string) $marca['id_marca'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($marca['nombre'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>

        <p>
            <label for="id_escala">Escala</label>
            <select id="id_escala" name="id_escala" required>
                <option value="">Selecciona una escala</option>
                <?php foreach ($escalas as $escala): ?>
                    <option value="<?= (int) $escala['id_escala'] ?>"
                        <?= (string) ($datos['id_escala'] ?? '') === (string) $escala['id_escala'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($escala['nombre'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>

        <p>
            <label for="id_serie">Serie o colección</label>
            <select id="id_serie" name="id_serie">
                <option value="">Sin serie</option>
                <?php foreach ($series as $serie): ?>
                    <option value="<?= (int) $serie['id_serie'] ?>"
                        <?= (string) ($datos['id_serie'] ?? '') === (string) $serie['id_serie'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($serie['nombre'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>

        <p>
            <label for="precio_compra">Precio de compra</label>
            <input id="precio_compra" name="precio_compra" type="number" min="0" step="0.01" required
                value="<?= htmlspecialchars((string) ($datos['precio_compra'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
        </p>

        <p>
            <label for="precio_venta">Precio de venta</label>
            <input id="precio_venta" name="precio_venta" type="number" min="0.01" step="0.01" required
                value="<?= htmlspecialchars((string) ($datos['precio_venta'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
        </p>

        <p>
            <label for="stock">Existencias</label>
            <input id="stock" name="stock" type="number" min="0" step="1" required
                value="<?= htmlspecialchars((string) ($datos['stock'] ?? '0'), ENT_QUOTES, 'UTF-8') ?>">
        </p>

        <p>
            <label for="stock_minimo">Mínimo para alerta</label>
            <input id="stock_minimo" name="stock_minimo" type="number" min="0" step="1" required
                value="<?= htmlspecialchars((string) ($datos['stock_minimo'] ?? '2'), ENT_QUOTES, 'UTF-8') ?>">
        </p>

        <button type="submit">Guardar producto</button>
    </form>
    </main>
</body>
</html>
