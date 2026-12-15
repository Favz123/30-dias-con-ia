<?php
declare(strict_types=1);
// app/ va junto a public_html; si se subió dentro de public_html, también funciona.
require is_file(__DIR__ . '/../app/bootstrap.php') ? __DIR__ . '/../app/bootstrap.php' : __DIR__ . '/app/bootstrap.php';

/*
 * Foto del producto en JPG para el catálogo de Facebook (las fotos de la tienda son WebP,
 * que Facebook no siempre acepta). Se convierte la primera vez y se guarda en uploads/facebook/.
 *   /catalogo-facebook/foto/BOL-0001.jpg
 */
$codigo = (string) ($_GET['c'] ?? '');
$p = preg_match('/^[A-Za-z]{1,3}-\d{1,6}$/', $codigo) ? producto_por_codigo($codigo) : null;
if (!$p || $p['foto'] === '' || !preg_match('/^[a-z0-9-]+\.webp$/', $p['foto'])) {
    http_response_code(404);
    exit;
}

$carpeta = rtrim((string) cfg('carpeta_fotos'), '/');
$origen = $carpeta . '/' . $p['foto'];
$destino = $carpeta . '/facebook/' . str_replace('.webp', '.jpg', $p['foto']);
if (!is_file($destino)) {
    $img = is_file($origen) ? @imagecreatefromwebp($origen) : false;
    if (!$img) {
        http_response_code(404);
        exit;
    }
    if (!is_dir(dirname($destino))) {
        mkdir(dirname($destino), 0775, true);
    }
    // Fondo blanco por si la foto tiene partes transparentes.
    $lienzo = imagecreatetruecolor(imagesx($img), imagesy($img));
    imagefill($lienzo, 0, 0, imagecolorallocate($lienzo, 255, 255, 255));
    imagecopy($lienzo, $img, 0, 0, 0, 0, imagesx($img), imagesy($img));
    imagejpeg($lienzo, $destino, 88);
    imagedestroy($img);
    imagedestroy($lienzo);
}

header_remove('Cache-Control');
header('Content-Type: image/jpeg');
header('Cache-Control: public, max-age=604800');
header('Content-Length: ' . filesize($destino));
readfile($destino);
