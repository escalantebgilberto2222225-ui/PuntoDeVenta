<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Revisa tu sesión | LeonWheels</title>
    <link rel="stylesheet" href="css/acceso.css">
    <link rel="stylesheet" href="css/admin.css">
</head>
<body>
    <main class="login-page">
        <section class="access-card">
            <div class="brand-mark" aria-hidden="true">
                <svg viewBox="0 0 64 64">
                    <path d="M15 36c1-10 8-18 18-20 8-2 16 1 20 7l-8 5c-3-3-7-5-12-4-6 1-10 6-10 12v12H15V36Z"/>
                    <path d="M34 29h15v7H34zM20 43h31v7H20z"/>
                    <circle cx="23" cy="51" r="7"/><circle cx="48" cy="51" r="7"/>
                    <circle cx="23" cy="51" r="3" fill="#111318"/>
                    <circle cx="48" cy="51" r="3" fill="#111318"/>
                </svg>
            </div>
            <span class="eyebrow">LeonWheels</span>
            <h1>Esta sección es para <?= htmlspecialchars($rolSolicitado, ENT_QUOTES, 'UTF-8') ?>s</h1>
            <p>
                La sesión activa pertenece al perfil
                <strong><?= htmlspecialchars($rolActual, ENT_QUOTES, 'UTF-8') ?></strong>,
                por eso no puede abrir esta página.
            </p>
            <p>
                Si estás probando administrador y cliente en el mismo navegador, ambos comparten la sesión.
                Usa una ventana privada o un perfil de navegador distinto para cada cuenta.
            </p>
            <a class="submit-button access-button" href="?c=acceso&a=iniciar">
                Iniciar sesión con otro usuario
            </a>
        </section>
    </main>
</body>
</html>
