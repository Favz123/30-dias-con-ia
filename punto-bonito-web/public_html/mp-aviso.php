<?php
declare(strict_types=1);
// Aviso automático de Mercado Pago (webhook / IPN). No muestra nada: solo registra el pago.
// Nunca se confía en lo que llega aquí: el pago se vuelve a consultar a Mercado Pago con nuestro token.
require is_file(__DIR__ . '/../app/bootstrap.php') ? __DIR__ . '/../app/bootstrap.php' : __DIR__ . '/app/bootstrap.php';

$cuerpo = json_decode((string) file_get_contents('php://input'), true) ?: [];
$tipo = (string) ($_GET['type'] ?? $_GET['topic'] ?? $cuerpo['type'] ?? $cuerpo['topic'] ?? '');
$id = (string) ($_GET['data_id'] ?? $_GET['data.id'] ?? $cuerpo['data']['id'] ?? $_GET['id'] ?? '');

if ($tipo === 'payment' && $id !== '') {
    mp_registrar_pago($id);
}
http_response_code(200);
header('Content-Type: text/plain; charset=UTF-8');
echo 'ok';
