<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Punto de venta</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 1.5rem auto; max-width: 1000px; padding: 0 1rem; }
        form { margin: 1rem 0; }
        input, button { font: inherit; padding: .65rem; }
        #codigo_barras { max-width: 22rem; width: 70%; }
        video { background: #111; display: block; max-height: 55vh; margin: 1rem 0; width: 100%; }
        table { border-collapse: collapse; margin-top: 1rem; width: 100%; }
        th, td { padding: .6rem; text-align: left; }
        [role="status"], [role="alert"] { margin: 1rem 0; }
        .total { font-size: 1.4rem; font-weight: bold; text-align: right; }
        @media (max-width: 600px) {
            table { font-size: .85rem; }
            th, td { padding: .35rem; }
        }
    </style>
</head>
<body>
    <p><a href="?c=admin&a=inicio">Volver al panel</a></p>
    <h1>Punto de venta</h1>
    <p>Escanea un producto con la cámara o escribe su código de barras.</p>

    <div id="mensaje" role="status" aria-live="polite">
        <?= htmlspecialchars((string) ($mensaje ?? ''), ENT_QUOTES, 'UTF-8') ?>
    </div>

    <form id="formulario-codigo" method="post" action="?c=ventas&a=agregarCodigo">
        <input type="hidden" name="token_csrf"
            value="<?= htmlspecialchars($tokenCsrf, ENT_QUOTES, 'UTF-8') ?>">
        <label for="codigo_barras">Código de barras</label>
        <input id="codigo_barras" name="codigo_barras" maxlength="30" autocomplete="off" required>
        <button type="submit">Agregar al carrito</button>
    </form>

    <button id="iniciar-camara" type="button">Iniciar cámara</button>
    <button id="detener-camara" type="button" disabled>Detener cámara</button>
    <video id="vista-camara" autoplay muted playsinline hidden></video>
    <p id="estado-camara" aria-live="polite"></p>

    <h2>Carrito</h2>
    <form id="formulario-limpiar" method="post" action="?c=ventas&a=limpiar">
        <input type="hidden" name="token_csrf"
            value="<?= htmlspecialchars($tokenCsrf, ENT_QUOTES, 'UTF-8') ?>">
        <button type="submit" <?= $carrito['productos'] === [] ? 'disabled' : '' ?>>Vaciar carrito</button>
    </form>

    <table>
        <thead>
            <tr>
                <th>Producto</th>
                <th>Escala</th>
                <th>Precio</th>
                <th>Cantidad</th>
                <th>Disponible</th>
                <th>Subtotal</th>
                <th>Acción</th>
            </tr>
        </thead>
        <tbody id="productos-carrito">
            <?php foreach ($carrito['productos'] as $producto): ?>
                <tr>
                    <td>
                        <?= htmlspecialchars($producto['nombre'], ENT_QUOTES, 'UTF-8') ?><br>
                        <small><?= htmlspecialchars($producto['codigo_barras'], ENT_QUOTES, 'UTF-8') ?></small>
                    </td>
                    <td><?= htmlspecialchars($producto['escala'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td>$<?= number_format($producto['precio_venta'], 2) ?></td>
                    <td><?= (int) $producto['cantidad'] ?></td>
                    <td><?= (int) $producto['stock_disponible'] ?></td>
                    <td>$<?= number_format($producto['subtotal'], 2) ?></td>
                    <td>
                        <form class="formulario-quitar" method="post" action="?c=ventas&a=quitar">
                            <input type="hidden" name="token_csrf"
                                value="<?= htmlspecialchars($tokenCsrf, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="id_producto"
                                value="<?= (int) $producto['id_producto'] ?>">
                            <button type="submit" aria-label="Quitar una unidad de <?= htmlspecialchars($producto['nombre'], ENT_QUOTES, 'UTF-8') ?>">Quitar una</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <p class="total">Total: <span id="total-carrito">$<?= number_format($carrito['total'], 2) ?></span></p>

    <form id="formulario-finalizar" method="post" action="?c=ventas&a=finalizar">
        <input type="hidden" name="token_csrf"
            value="<?= htmlspecialchars($tokenCsrf, ENT_QUOTES, 'UTF-8') ?>">
        <label for="metodo_pago">Método de pago</label>
        <select id="metodo_pago" name="metodo_pago" required>
            <option value="efectivo">Efectivo</option>
            <option value="transferencia">Transferencia</option>
            <option value="tarjeta">Tarjeta</option>
        </select>
        <button id="boton-finalizar" type="submit" <?= $carrito['productos'] === [] ? 'disabled' : '' ?>>
            Finalizar venta
        </button>
    </form>

    <script>
        const formularioCodigo = document.getElementById('formulario-codigo');
        const campoCodigo = document.getElementById('codigo_barras');
        const mensaje = document.getElementById('mensaje');
        const cuerpoCarrito = document.getElementById('productos-carrito');
        const totalCarrito = document.getElementById('total-carrito');
        const formularioLimpiar = document.getElementById('formulario-limpiar');
        const formularioFinalizar = document.getElementById('formulario-finalizar');
        const botonFinalizar = document.getElementById('boton-finalizar');
        const botonCamara = document.getElementById('iniciar-camara');
        const botonDetener = document.getElementById('detener-camara');
        const video = document.getElementById('vista-camara');
        const estadoCamara = document.getElementById('estado-camara');
        let flujoCamara = null;
        let detector = null;
        let escaneando = false;
        let procesandoCodigo = false;
        let ultimoCodigoDetectado = '';
        let cuadrosSinCodigo = 0;

        function escaparHtml(valor) {
            const elemento = document.createElement('span');
            elemento.textContent = String(valor);
            return elemento.innerHTML;
        }

        function mostrarCarrito(datos) {
            cuerpoCarrito.replaceChildren();

            datos.carrito.forEach((producto) => {
                const fila = document.createElement('tr');
                fila.innerHTML = `
                    <td>${escaparHtml(producto.nombre)}<br><small>${escaparHtml(producto.codigo_barras)}</small></td>
                    <td>${escaparHtml(producto.escala)}</td>
                    <td>$${Number(producto.precio_venta).toFixed(2)}</td>
                    <td>${Number(producto.cantidad)}</td>
                    <td>${Number(producto.stock_disponible)}</td>
                    <td>$${Number(producto.subtotal).toFixed(2)}</td>
                    <td>
                        <form class="formulario-quitar" method="post" action="?c=ventas&a=quitar">
                            <input type="hidden" name="token_csrf" value="<?= htmlspecialchars($tokenCsrf, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="id_producto" value="${Number(producto.id_producto)}">
                            <button type="submit">Quitar una</button>
                        </form>
                    </td>`;
                cuerpoCarrito.appendChild(fila);
            });

            totalCarrito.textContent = '$' + Number(datos.total).toFixed(2);
            formularioLimpiar.querySelector('button').disabled = datos.carrito.length === 0;
            botonFinalizar.disabled = datos.carrito.length === 0;
        }

        async function enviarFormulario(formulario) {
            const respuesta = await fetch(formulario.action, {
                method: 'POST',
                body: new FormData(formulario),
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin'
            });
            const datos = await respuesta.json();

            if (!respuesta.ok || !datos.correcto) {
                throw new Error(datos.mensaje || 'No se pudo actualizar el carrito.');
            }

            mostrarCarrito(datos);
            mensaje.textContent = datos.mensaje;
            return datos;
        }

        formularioCodigo.addEventListener('submit', async (evento) => {
            evento.preventDefault();
            if (!campoCodigo.value.trim()) {
                campoCodigo.focus();
                return;
            }

            try {
                await enviarFormulario(formularioCodigo);
                campoCodigo.value = '';
                campoCodigo.focus();
            } catch (error) {
                mensaje.textContent = error.message;
                campoCodigo.select();
            }
        });

        document.addEventListener('submit', async (evento) => {
            const formulario = evento.target.closest('.formulario-quitar');
            if (!formulario) {
                return;
            }

            evento.preventDefault();
            try {
                await enviarFormulario(formulario);
            } catch (error) {
                mensaje.textContent = error.message;
            }
        });

        formularioLimpiar.addEventListener('submit', async (evento) => {
            evento.preventDefault();
            try {
                await enviarFormulario(formularioLimpiar);
            } catch (error) {
                mensaje.textContent = error.message;
            }
        });

        formularioFinalizar.addEventListener('submit', async (evento) => {
            evento.preventDefault();
            botonFinalizar.disabled = true;
            mensaje.textContent = 'Registrando venta...';

            try {
                const respuesta = await fetch(formularioFinalizar.action, {
                    method: 'POST',
                    body: new FormData(formularioFinalizar),
                    headers: { 'Accept': 'application/json' },
                    credentials: 'same-origin'
                });
                const datos = await respuesta.json();

                if (!respuesta.ok || !datos.correcto) {
                    throw new Error(datos.mensaje || 'No se pudo registrar la venta.');
                }

                window.location.href = datos.redireccion;
            } catch (error) {
                mensaje.textContent = error.message;
                botonFinalizar.disabled = false;
            }
        });

        async function revisarFotograma() {
            if (!escaneando || procesandoCodigo) {
                return;
            }

            try {
                const codigos = await detector.detect(video);
                if (codigos.length === 0) {
                    cuadrosSinCodigo++;
                    if (cuadrosSinCodigo >= 8) {
                        ultimoCodigoDetectado = '';
                    }
                } else if (codigos[0].rawValue) {
                    cuadrosSinCodigo = 0;
                    const codigoLeido = codigos[0].rawValue;
                    if (codigoLeido === ultimoCodigoDetectado) {
                        if (escaneando) {
                            window.setTimeout(revisarFotograma, 250);
                        }
                        return;
                    }

                    ultimoCodigoDetectado = codigoLeido;
                    procesandoCodigo = true;
                    campoCodigo.value = codigoLeido;
                    try {
                        await enviarFormulario(formularioCodigo);
                        mensaje.textContent = 'Código ' + codigoLeido + ': ' + mensaje.textContent;
                    } catch (error) {
                        mensaje.textContent = error.message;
                    } finally {
                        campoCodigo.value = '';
                        procesandoCodigo = false;
                    }
                }
            } catch (error) {
                estadoCamara.textContent = 'No se pudo leer el código. Ajusta la cámara e inténtalo de nuevo.';
            }

            if (escaneando) {
                window.setTimeout(revisarFotograma, 250);
            }
        }

        botonCamara.addEventListener('click', async () => {
            if (!('BarcodeDetector' in window)) {
                estadoCamara.textContent = 'Este navegador no incluye lector de códigos compatible. Usa Chrome actualizado o escribe el código manualmente.';
                return;
            }

            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                estadoCamara.textContent = 'La cámara requiere HTTPS o abrir el sistema como localhost. Puedes escribir el código manualmente.';
                return;
            }

            try {
                const formatosPreferidos = ['ean_13', 'ean_8', 'upc_a', 'upc_e', 'code_128', 'code_39', 'itf'];
                const formatosDisponibles = typeof BarcodeDetector.getSupportedFormats === 'function'
                    ? await BarcodeDetector.getSupportedFormats()
                    : formatosPreferidos;
                const formatos = formatosPreferidos.filter((formato) => formatosDisponibles.includes(formato));

                if (formatos.length === 0) {
                    estadoCamara.textContent = 'El navegador no admite formatos de códigos de barras compatibles.';
                    return;
                }

                detector = new BarcodeDetector({ formats: formatos });
                flujoCamara = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: { ideal: 'environment' } },
                    audio: false
                });
                video.srcObject = flujoCamara;
                video.hidden = false;
                await video.play();
                escaneando = true;
                botonCamara.disabled = true;
                botonDetener.disabled = false;
                estadoCamara.textContent = 'Apunta la cámara al código de barras.';
                revisarFotograma();
            } catch (error) {
                detenerCamara();
                estadoCamara.textContent = error.name === 'NotAllowedError'
                    ? 'No se concedió permiso para usar la cámara.'
                    : 'No se pudo iniciar la cámara. Verifica los permisos o usa el campo manual.';
            }
        });

        function detenerCamara() {
            escaneando = false;
            if (flujoCamara) {
                flujoCamara.getTracks().forEach((pista) => pista.stop());
                flujoCamara = null;
            }
            video.srcObject = null;
            video.hidden = true;
            botonCamara.disabled = false;
            botonDetener.disabled = true;
            estadoCamara.textContent = 'Cámara detenida.';
        }

        botonDetener.addEventListener('click', detenerCamara);
        window.addEventListener('pagehide', detenerCamara);
    </script>
</body>
</html>
