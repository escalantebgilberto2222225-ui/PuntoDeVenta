<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Venta completada</title>
</head>
<body>
    <h1>Venta registrada</h1>
    <p>La venta #<?= (int) $ventaFinalizada['id_venta'] ?> se guardó correctamente.</p>
    <p>Método de pago: <?= htmlspecialchars($ventaFinalizada['metodo_pago'], ENT_QUOTES, 'UTF-8') ?></p>
    <p>El inventario fue actualizado.</p>
    <p><a href="?c=ventas&a=ticket&id=<?= (int) $ventaFinalizada['id_venta'] ?>">Descargar ticket en PDF</a></p>
    <p><a href="?c=ventas&a=caja">Iniciar otra venta</a></p>
    <p><a href="?c=admin&a=inicio">Volver al panel</a></p>
</body>
</html>
