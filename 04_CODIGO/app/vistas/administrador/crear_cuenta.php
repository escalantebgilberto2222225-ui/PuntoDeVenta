<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Crear cuenta de administrador</title>
    <link rel="stylesheet" href="css/admin.css">
</head>
<body>
    <main class="admin-shell product-form-shell">
        <a class="form-back" href="?c=admin&a=inicio">← Volver al panel</a>

        <header class="product-form-header">
            <span class="admin-kicker">Administración</span>
            <h1>Crear cuenta de administrador</h1>
            <p>La nueva cuenta tendrá acceso al panel, inventario, ventas y reportes.</p>
        </header>

        <?php if ($error !== null): ?>
            <p class="admin-message is-error" role="alert">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </p>
        <?php endif; ?>

        <form class="product-form" method="post" action="?c=admin&a=registrarCuenta">
            <input type="hidden" name="token_csrf"
                value="<?= htmlspecialchars($tokenCsrf, ENT_QUOTES, 'UTF-8') ?>">

            <p class="account-role-note">
                Esta cuenta se creará con permisos de administrador.
            </p>

            <div class="account-form-grid">
                <div>
                    <label for="nombre">Nombre</label>
                    <input id="nombre" name="nombre" maxlength="60" autocomplete="given-name" required
                        value="<?= htmlspecialchars((string) ($datos['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <div>
                    <label for="apellido">Apellido</label>
                    <input id="apellido" name="apellido" maxlength="60" autocomplete="family-name" required
                        value="<?= htmlspecialchars((string) ($datos['apellido'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <div class="account-form-full">
                    <label for="correo">Correo electrónico</label>
                    <input id="correo" name="correo" type="email" maxlength="100" autocomplete="email" required
                        value="<?= htmlspecialchars((string) ($datos['correo'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <div class="account-form-full">
                    <label for="telefono">Teléfono <small>(opcional)</small></label>
                    <input id="telefono" name="telefono" maxlength="15" autocomplete="tel"
                        value="<?= htmlspecialchars((string) ($datos['telefono'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <div>
                    <label for="contrasena">Contraseña</label>
                    <input id="contrasena" name="contrasena" type="password" minlength="8"
                        autocomplete="new-password" required>
                </div>

                <div>
                    <label for="confirmar_contrasena">Confirmar contraseña</label>
                    <input id="confirmar_contrasena" name="confirmar_contrasena" type="password"
                        minlength="8" autocomplete="new-password" required>
                </div>
            </div>

            <button type="submit">Crear cuenta de administrador</button>
        </form>
    </main>
</body>
</html>
