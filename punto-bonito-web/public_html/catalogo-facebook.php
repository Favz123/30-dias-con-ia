<?php
declare(strict_types=1);
// app/ va junto a public_html; si se subió dentro de public_html, también funciona.
require is_file(__DIR__ . '/../app/bootstrap.php') ? __DIR__ . '/../app/bootstrap.php' : __DIR__ . '/app/bootstrap.php';

/*
 * Hoja de productos para el catálogo de Facebook e Instagram (Meta Commerce Manager).
 *   https://puntobonito.store/catalogo-facebook.csv            → Facebook la lee sola cada día
 *   https://puntobonito.store/catalogo-facebook.csv?descargar=1 → la misma hoja, para guardarla o abrirla en Excel
 * Sale lo que se ve en la tienda (sin vendidos ni categorías ocultas). Los apartados salen como
 * "out of stock" para que regresen solos si se liberan. Sin foto o sin precio no se puede subir a Facebook.
 */

/**
 * Categoría de Google (Facebook la acepta) según la categoría del producto en la tienda: cada producto nuevo
 * sale clasificado solo. Al agregar una categoría nueva en bootstrap.php, agrégala aquí también.
 * Kits Festivos no lleva: junta productos de varios tipos y no hay una categoría de Google que le quede.
 */
const CATEGORIA_GOOGLE = [
    'BOL' => 'Apparel & Accessories > Handbags, Wallets & Cases > Handbags',
    'ART' => 'Apparel & Accessories > Handbags, Wallets & Cases > Handbags',
    'CRI' => 'Apparel & Accessories > Handbags, Wallets & Cases > Handbags',
    'MON' => 'Apparel & Accessories > Handbags, Wallets & Cases > Wallets & Money Clips',
    'CAR' => 'Apparel & Accessories > Handbags, Wallets & Cases > Wallets & Money Clips',
    'COS' => 'Luggage & Bags > Cosmetic & Toiletry Bags',
    'LIB' => 'Media > Books',
    'SEP' => 'Office Supplies > Book Accessories > Bookmarks',
    'TAZ' => 'Home & Garden > Kitchen & Dining > Tableware > Drinkware > Mugs',
    'TER' => 'Home & Garden > Kitchen & Dining > Food & Beverage Carriers > Thermoses',
    'PLU' => 'Office Supplies > Office Instruments > Writing & Drawing Instruments > Pens & Pencils > Pens',
    'LLA' => 'Apparel & Accessories > Handbag & Wallet Accessories > Keychains',
    'ARE' => 'Apparel & Accessories > Jewelry > Earrings',
    'PER' => 'Health & Beauty > Personal Care > Cosmetics > Perfume & Cologne',
];

/** Texto plano en una línea, sin emojis raros de control ni espacios de más. */
function texto_hoja(string $t, int $max): string
{
    $t = trim(preg_replace('/\s+/u', ' ', strip_tags($t)));
    return mb_strlen($t) > $max ? rtrim(mb_substr($t, 0, $max - 1)) . '…' : $t;
}

$ocultas = array_keys(array_diff_key(CATEGORIAS, categorias_activas()));
$filtroOcultas = $ocultas ? " AND categoria NOT IN ('" . implode("','", array_map(fn ($c) => preg_replace('/[^A-Z]/', '', $c), $ocultas)) . "')" : '';
$st = db()->prepare("SELECT * FROM productos WHERE estado <> 'vendido' AND precio IS NOT NULL AND precio > 0 AND foto <> ''$filtroOcultas ORDER BY id DESC");
$st->execute();

header('Content-Type: text/csv; charset=utf-8');
if (isset($_GET['descargar'])) {
    header('Content-Disposition: attachment; filename="catalogo-facebook-punto-bonito-' . date('Y-m-d') . '.csv"');
}

$out = fopen('php://output', 'w');
fputcsv($out, ['id', 'title', 'description', 'availability', 'condition', 'price', 'link', 'image_link', 'brand',
    'google_product_category', 'product_type', 'color', 'inventory', 'custom_label_0']);
foreach ($st as $fila) {
    $p = normaliza_producto($fila);
    $cat = CATEGORIAS[$p['categoria']];
    $libres = piezas_libres($p);
    $titulo = $p['nombre'];
    if ($p['color'] !== '' && mb_stripos($titulo, $p['color']) === false) {
        $titulo .= ' ' . mb_strtolower($p['color']);
    }
    $descripcion = $p['descripcion'] !== ''
        ? $p['descripcion']
        : sprintf('%s de Punto Bonito%s. %s', $titulo, en_ciudad(), $cat['descripcion']);
    fputcsv($out, [
        $p['codigo'],
        texto_hoja($titulo, 150),
        texto_hoja($descripcion, 5000),
        $libres > 0 ? 'in stock' : 'out of stock',
        'new',
        number_format((float) $p['precio'], 2, '.', '') . ' MXN',
        producto_url($p, true),
        url('/catalogo-facebook/foto/' . $p['codigo'] . '.jpg'),
        'Punto Bonito',
        CATEGORIA_GOOGLE[$p['categoria']] ?? '',
        $cat['nombre'],
        texto_hoja($p['color'], 100),
        $libres,
        $cat['nombre'],
    ]);
}
fclose($out);
