<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Crear cuenta | LeonWheels</title>
    <link rel="stylesheet" href="css/acceso.css">
</head>
<body>
    <main class="login-page">
        <section class="login-card create-account-card" aria-labelledby="titulo-registro">
            <aside class="brand-panel">
                <div class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 64 64" role="img">
                        <path d="M15 36c1-10 8-18 18-20 8-2 16 1 20 7l-8 5c-3-3-7-5-12-4-6 1-10 6-10 12v12H15V36Z"/>
                        <path d="M34 29h15v7H34z"/>
                        <path d="M20 43h31v7H20z"/>
                        <circle cx="23" cy="51" r="7"/>
                        <circle cx="48" cy="51" r="7"/>
                        <circle cx="23" cy="51" r="3" fill="#111318"/>
                        <circle cx="48" cy="51" r="3" fill="#111318"/>
                    </svg>
                </div>
                <div>
                    <p class="eyebrow">Tienda para clientes</p>
                    <h1>Leon<span>Wheels</span></h1>
                </div>
                <p class="brand-tagline">Crea tu cuenta para apartar modelos y consultar tus pedidos.</p>
            </aside>

            <div class="form-panel">
                <div class="form-heading">
                    <span class="status-dot" aria-hidden="true"></span>
                    <p>Cuenta de cliente</p>
                </div>

                <h2 id="titulo-registro">Crear cuenta</h2>
                <p class="subtitle">Registra tus datos para comprar como cliente.</p>

                <?php if ($error !== null): ?>
                    <div class="alert" role="alert">
                        <span aria-hidden="true">!</span>
                        <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>

                <form method="post" action="?c=acceso&a=registrar">
                    <input type="hidden" name="token_csrf"
                        value="<?= htmlspecialchars($tokenCsrf, ENT_QUOTES, 'UTF-8') ?>">

                    <div class="create-account-grid">
                        <div class="field">
                            <label for="nombre">Nombre</label>
                            <div class="input-wrap">
                                <input id="nombre" name="nombre" maxlength="60" autocomplete="given-name" required
                                    value="<?= htmlspecialchars((string) ($datos['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                        </div>

                        <div class="field">
                            <label for="apellido">Apellido</label>
                            <div class="input-wrap">
                                <input id="apellido" name="apellido" maxlength="60" autocomplete="family-name" required
                                    value="<?= htmlspecialchars((string) ($datos['apellido'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                        </div>

                        <div class="field field-full">
                            <label for="correo">Correo electrónico</label>
                            <div class="input-wrap">
                                <input id="correo" name="correo" type="email" maxlength="100" autocomplete="email" required
                                    value="<?= htmlspecialchars((string) ($datos['correo'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                        </div>

                        <div class="field field-full">
                            <label for="telefono">Teléfono <small>(opcional)</small></label>
                            <div class="input-wrap">
                                <input id="telefono" name="telefono" maxlength="15" autocomplete="tel"
                                    value="<?= htmlspecialchars((string) ($datos['telefono'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                        </div>

                        <div class="field">
                            <label for="contrasena">Contraseña</label>
                            <div class="input-wrap">
                                <input id="contrasena" name="contrasena" type="password" minlength="8" autocomplete="new-password" required>
                            </div>
                        </div>

                        <div class="field">
                            <label for="confirmar_contrasena">Confirmar contraseña</label>
                            <div class="input-wrap">
                                <input id="confirmar_contrasena" name="confirmar_contrasena" type="password" minlength="8" autocomplete="new-password" required>
                            </div>
                        </div>
                    </div>

                    <button class="submit-button" type="submit">
                        <span>Crear mi cuenta</span>
                    </button>
                </form>

                <a class="back-to-login" href="?c=acceso&a=iniciar">Ya tengo una cuenta</a>
            </div>
        </section>
    </main>
</body>
</html>
