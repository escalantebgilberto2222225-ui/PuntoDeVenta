}
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Iniciar sesión | LeonWheels</title>
    <link rel="stylesheet" href="css/acceso.css">
</head>
<body>
    <main class="login-page">
        <section class="login-card" aria-labelledby="titulo-acceso">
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
                    <p class="eyebrow">Punto de venta</p>
                    <h1>Leon<span>Wheels</span></h1>
                </div>
                <p class="brand-tagline">Potencia, control y velocidad para tu negocio.</p>
            </aside>

            <div class="form-panel">
                <div class="form-heading">
                    <span class="status-dot" aria-hidden="true"></span>
                    <p>Acceso al sistema</p>
                </div>

                <h2 id="titulo-acceso">Bienvenido de nuevo</h2>
                <p class="subtitle">Ingresa tus datos para continuar.</p>

                <?php if ($error !== null): ?>
                    <div class="alert" role="alert">
                        <span aria-hidden="true">!</span>
                        <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>

                <form method="post" action="?c=acceso&a=autenticar">
                    <input
                        type="hidden"
                        name="token_csrf"
                        value="<?= htmlspecialchars($tokenCsrf, ENT_QUOTES, 'UTF-8') ?>"
                    >

                    <div class="field">
                        <label for="correo">Correo electrónico</label>
                        <div class="input-wrap">
                            <svg class="input-icon" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M3 6.5A2.5 2.5 0 0 1 5.5 4h13A2.5 2.5 0 0 1 21 6.5v11a2.5 2.5 0 0 1-2.5 2.5h-13A2.5 2.5 0 0 1 3 17.5v-11Z"/>
                                <path d="m4.5 6 7.5 6 7.5-6"/>
                            </svg>
                            <input id="correo" name="correo" type="email" placeholder="nombre@correo.com" autocomplete="email" required>
                        </div>
                    </div>

                    <div class="field">
                        <label for="contrasena">Contraseña</label>
                        <div class="input-wrap">
                            <svg class="input-icon" viewBox="0 0 24 24" aria-hidden="true">
                                <rect x="4" y="10" width="16" height="11" rx="2"/>
                                <path d="M8 10V7a4 4 0 0 1 8 0v3"/>
                            </svg>
                            <input id="contrasena" name="contrasena" type="password" placeholder="Ingresa tu contraseña" autocomplete="current-password" required>
                            <button class="password-toggle" type="button" aria-label="Mostrar contraseña" aria-controls="contrasena">
                                <svg class="eye-open" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z"/>
                                    <circle cx="12" cy="12" r="2.5"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <button class="submit-button" type="submit">
                        <span>Iniciar sesión</span>
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M5 12h14M14 7l5 5-5 5"/>
                        </svg>
                    </button>
                </form>

                <p class="create-account-note">
                    ¿Aún no tienes cuenta?
                    <a href="?c=acceso&a=crear">Crear cuenta</a>
                </p>

                <p class="secure-note">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M12 3 5 6v5c0 4.8 2.9 8.4 7 10 4.1-1.6 7-5.2 7-10V6l-7-3Z"/>
                        <path d="m9 12 2 2 4-4"/>
                    </svg>
                    Conexión segura
                </p>
            </div>
        </section>
    </main>

    <script>
        const passwordInput = document.getElementById('contrasena');
        const passwordToggle = document.querySelector('.password-toggle');

        passwordToggle.addEventListener('click', () => {
            const visible = passwordInput.type === 'text';
            passwordInput.type = visible ? 'password' : 'text';
            passwordToggle.setAttribute('aria-label', visible ? 'Mostrar contraseña' : 'Ocultar contraseña');
            passwordToggle.classList.toggle('is-visible', !visible);
        });
    </script>
</body>
</html>