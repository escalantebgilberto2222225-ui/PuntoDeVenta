<?php
declare(strict_types=1);

class PedidoControlador
{
    public function __construct(private Pedido $pedido)
    {
    }

    public function confirmarPago(): void
    {
        $idPedido = $this->validarSolicitud();

        try {
            $this->pedido->confirmarPago($idPedido);
            $this->guardarMensaje('Pago confirmado y venta registrada.', false);
        } catch (DomainException $error) {
            $this->guardarMensaje($error->getMessage(), true);
        }

        header('Location: ?c=admin&a=inicio');
        exit;
    }

    public function cancelar(): void
    {
        $idPedido = $this->validarSolicitud();

        try {
            $this->pedido->cancelarPendiente($idPedido);
            $this->guardarMensaje('Pedido cancelado; las existencias quedaron disponibles nuevamente.', false);
        } catch (DomainException $error) {
            $this->guardarMensaje($error->getMessage(), true);
        }

        header('Location: ?c=admin&a=inicio');
        exit;
    }

    private function validarSolicitud(): int
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            exit('Método no permitido.');
        }

        $token = $_POST['token_csrf'] ?? '';
        if (
            !is_string($token) ||
            !isset($_SESSION['token_csrf']) ||
            !hash_equals($_SESSION['token_csrf'], $token)
        ) {
            $this->guardarMensaje('La sesión expiró. Recarga el panel e inténtalo de nuevo.', true);
            header('Location: ?c=admin&a=inicio');
            exit;
        }

        $entrada = $_POST['id_pedido'] ?? null;
        $idPedido = is_string($entrada) ? filter_var($entrada, FILTER_VALIDATE_INT) : false;
        if ($idPedido === false || $idPedido < 1) {
            $this->guardarMensaje('El pedido seleccionado no es válido.', true);
            header('Location: ?c=admin&a=inicio');
            exit;
        }

        return (int) $idPedido;
    }

    private function guardarMensaje(string $texto, bool $error): void
    {
        $_SESSION['mensaje_admin'] = [
            'texto' => $texto,
            'error' => $error,
        ];
    }
}
