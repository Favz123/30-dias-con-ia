<?php
declare(strict_types=1);
// Aviso automático de Mercado Pago (webhook / IPN). No muestra nada: solo registra el pago.
// Nunca se confía en lo que llega aquí: el pago se vuelve a consultar a Mercado Pago con nuestro token.
require is_file(__DIR__ . '/../app/bootstrap.php') ? __DIR__ . '/../app/bootstrap.php' : __DIR__ . '/app/bootstrap.php';

$cuerpo = json_decode((string) file_get_contents('php://input'), true) ?: [];
$tipo = (string) ($_GET['type'] ?? $_GET['topic'] ?? $cuerpo['type'] ?? $cuerpo['topic'] ?? '');
$id = (string) ($_GET['data_id'] ?? $_GET['data.id'] ?? $cuerpo['data']['id'] ?? $_GET['id'] ?? '');

$resultado = 'ignorado';
if ($tipo === 'payment' && $id !== '') {
    $resultado = mp_registrar_pago($id) ? 'registrado' : 'no se pudo registrar';
} elseif ($tipo === 'merchant_order' && preg_match('/^\d{1,30}$/', $id)) {
    // Aviso de "orden": se registran los pagos que trae.
    [$cod, $orden] = mp_api('GET', '/merchant_orders/' . $id);
    $resultado = 'orden ' . $cod;
    foreach ((array) ($orden['payments'] ?? []) as $pg) {
        if (!empty($pg['id'])) {
            $resultado = mp_registrar_pago((string) $pg['id']) ? 'registrado (orden)' : 'no se pudo registrar (orden)';
        }
    }
}
// Último aviso recibido, para revisarlo en el panel.
if ($tipo !== '') {
    guardar_ajuste('mp_ultimo_aviso', date('d/m/Y H:i') . " · $tipo $id · $resultado");
}
http_response_code(200);
header('Content-Type: text/plain; charset=UTF-8');
echo 'ok';
