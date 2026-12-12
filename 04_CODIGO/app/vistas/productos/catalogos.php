<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Catálogo de marcas y escalas</title>
    <link rel="stylesheet" href="css/admin.css">
</head>
<body>
    <main class="admin-shell catalog-shell">
        <a class="form-back" href="?c=admin&a=inicio">← Volver al panel</a>

        <header class="product-form-header">
            <span class="admin-kicker">Catálogos</span>
            <h1>Marcas y escalas</h1>
            <p>Administra los valores que se muestran al registrar productos.</p>
        </header>

        <?php if ($mensajeCatalogo !== null): ?>
            <p class="admin-message <?= !empty($mensajeCatalogo['error']) ? 'is-error' : '' ?>"
                role="<?= !empty($mensajeCatalogo['error']) ? 'alert' : 'status' ?>">
                <?= htmlspecialchars($mensajeCatalogo['texto'], ENT_QUOTES, 'UTF-8') ?>
            </p>
        <?php endif; ?>

        <div class="catalog-grid">
            <section class="catalog-panel" aria-labelledby="titulo-marcas">
                <h2 id="titulo-marcas">Marcas</h2>

                <form class="catalog-new-form" method="post" action="?c=productos&a=guardarMarca">
                    <input type="hidden" name="token_csrf"
                        value="<?= htmlspecialchars($tokenCsrf, ENT_QUOTES, 'UTF-8') ?>">
                    <label for="nueva-marca">Nueva marca</label>
                    <input id="nueva-marca" name="nombre" maxlength="50" required>
                    <button type="submit">Agregar marca</button>
                </form>

                <div class="catalog-list">
                    <?php foreach ($marcas as $marca): ?>
                        <form method="post" action="?c=productos&a=actualizarMarca">
                            <input type="hidden" name="token_csrf"
                                value="<?= htmlspecialchars($tokenCsrf, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="id_marca" value="<?= (int) $marca['id_marca'] ?>">
                            <label class="sr-only" for="marca-<?= (int) $marca['id_marca'] ?>">
                                Nombre de la marca
                            </label>
                            <input id="marca-<?= (int) $marca['id_marca'] ?>" name="nombre"
                                maxlength="50" required
                                value="<?= htmlspecialchars($marca['nombre'], ENT_QUOTES, 'UTF-8') ?>">
                            <button type="submit">Guardar</button>
                        </form>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="catalog-panel" aria-labelledby="titulo-escalas">
                <h2 id="titulo-escalas">Escalas</h2>

                <form class="catalog-new-form" method="post" action="?c=productos&a=guardarEscala">
                    <input type="hidden" name="token_csrf"
                        value="<?= htmlspecialchars($tokenCsrf, ENT_QUOTES, 'UTF-8') ?>">
                    <label for="nueva-escala">Nueva escala</label>
                    <input id="nueva-escala" name="nombre" maxlength="10" required>
                    <button type="submit">Agregar escala</button>
                </form>

                <div class="catalog-list">
                    <?php foreach ($escalas as $escala): ?>
                        <form method="post" action="?c=productos&a=actualizarEscala">
                            <input type="hidden" name="token_csrf"
                                value="<?= htmlspecialchars($tokenCsrf, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="id_escala" value="<?= (int) $escala['id_escala'] ?>">
                            <label class="sr-only" for="escala-<?= (int) $escala['id_escala'] ?>">
                                Nombre de la escala
                            </label>
                            <input id="escala-<?= (int) $escala['id_escala'] ?>" name="nombre"
                                maxlength="10" required
                                value="<?= htmlspecialchars($escala['nombre'], ENT_QUOTES, 'UTF-8') ?>">
                            <button type="submit">Guardar</button>
                        </form>
                    <?php endforeach; ?>
                </div>
            </section>
        </div>
    </main>
</body>
</html>
