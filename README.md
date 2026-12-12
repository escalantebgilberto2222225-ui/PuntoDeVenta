# PuntoDeVenta
Sistema de punto de venta desarrollado para la materia de Base de Datos

## Tienda para clientes

Después de iniciar sesión con un usuario de tipo `cliente`, se abre la tienda LeonWheels. El catálogo consulta los productos activos, sus imágenes y las existencias disponibles. Los clientes pueden buscar modelos, editar el carrito, crear pedidos y consultar su estado.

Los pedidos nuevos quedan en estado `pendiente` y reservan el stock mediante `v_stock_disponible`. El administrador puede confirmar un pago recibido —esto registra la venta y descuenta las existencias— o cancelar el pedido para liberar el stock.

Las imágenes se configuran al registrar el producto con una ruta de un archivo existente dentro de `04_CODIGO/publico/imagenes/`, como `imagenes/Ferrari F40.png`, o con una URL HTTPS. También se admite escribir la ruta con el prefijo `publico/`.

Las sesiones duran hasta cuatro horas de inactividad. Administrador y cliente comparten la sesión del navegador; para probar ambas cuentas a la vez, usa perfiles o ventanas privadas diferentes.

La estructura actual de la base de datos se documenta en
[MODELO_DE_DATOS.md](MODELO_DE_DATOS.md).

### Pagos

La base de datos actual admite transferencia y pago al recoger en tienda. El pedido no cobra en línea: el administrador debe verificar el pago y confirmarlo desde su panel. Se recomienda Mercado Pago Checkout Pro para habilitar posteriormente pagos en línea; requiere una cuenta de vendedor y credenciales de prueba guardadas en la configuración local del servidor.
