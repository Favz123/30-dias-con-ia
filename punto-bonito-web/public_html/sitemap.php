<?php
declare(strict_types=1);
// app/ va junto a public_html; si se subió dentro de public_html, también funciona.
require is_file(__DIR__ . '/../app/bootstrap.php') ? __DIR__ . '/../app/bootstrap.php' : __DIR__ . '/app/bootstrap.php';

header('Content-Type: application/xml; charset=utf-8');

// Sólo productos que se ven en la tienda (ni vendidos ni de categorías ocultas, como Lapiceras).
$ocultas = array_keys(array_diff_key(CATEGORIAS, categorias_activas()));
$filtroOcultas = $ocultas ? " AND categoria NOT IN ('" . implode("','", array_map(fn ($c) => preg_replace('/[^A-Z]/', '', $c), $ocultas)) . "')" : '';
$st = db()->prepare("SELECT codigo, foto, actualizado_en FROM productos WHERE estado <> 'vendido'$filtroOcultas ORDER BY id DESC");
$st->execute();

echo '<?xml version="1.0" encoding="UTF-8"?>', "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">', "\n";
echo '<url><loc>', e(url('/')), '</loc><changefreq>daily</changefreq><priority>1.0</priority>',
    '<image:image><image:loc>', e(url('/assets/img/logo-512.png')), '</image:loc></image:image></url>', "\n";
// Sólo las categorías que ya tienen productos (las vacías no se indexan).
$conteo = contar_por_categoria();
foreach (categorias_activas() as $clave => $t) {
    if ($conteo[$clave] === 0) {
        continue;
    }
    echo '<url><loc>', e(url('/categoria/' . $t['slug'])), '</loc><changefreq>daily</changefreq><priority>0.9</priority></url>', "\n";
}
// Secciones que juntan varias categorías (Accesorios, Tazas y termos).
foreach (SECCIONES as $slug => $sec) {
    if (count($sec['cats']) > 1 && array_sum(array_map(fn ($c) => $conteo[$c] ?? 0, $sec['cats'])) > 0) {
        echo '<url><loc>', e(url('/seccion/' . $slug)), '</loc><changefreq>daily</changefreq><priority>0.9</priority></url>', "\n";
    }
}
foreach ($st as $fila) {
    echo '<url><loc>', e(url('/producto/' . $fila['codigo'])), '</loc><lastmod>', e(date('Y-m-d', strtotime($fila['actualizado_en']))), '</lastmod>';
    if ($fila['foto'] !== '') {
        echo '<image:image><image:loc>', e(url('/uploads/' . $fila['foto'])), '</image:loc></image:image>';
    }
    echo '</url>', "\n";
}
// Página de enlaces (la del código QR "Escanéame").
echo '<url><loc>', e(url('/enlaces.html')), '</loc><changefreq>monthly</changefreq><priority>0.5</priority></url>', "\n";
echo '</urlset>', "\n";
