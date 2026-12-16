<?php
declare(strict_types=1);
// app/ va junto a public_html; si se subió dentro de public_html, también funciona.
require is_file(__DIR__ . '/../app/bootstrap.php') ? __DIR__ . '/../app/bootstrap.php' : __DIR__ . '/app/bootstrap.php';

$codigo = (string) ($_GET['c'] ?? '');
$p = preg_match('/^[A-Za-z]{1,3}-\d{1,6}$/', $codigo) ? producto_por_codigo($codigo) : null;
if ($p && $p['codigo'] !== $codigo) {   // código viejo (se cambió en el panel) o en minúsculas
    header('Location: ' . producto_url($p), true, 301);
    exit;
}

if (!$p || !producto_visible($p)) {
    http_response_code($p ? 410 : 404); // 410: ya se vendió hace tiempo
    $titulo = 'Este producto ya no está disponible | Punto Bonito';
    $descripcion = 'El producto que buscas ya se vendió. Mira el catálogo con los productos disponibles.';
    $canonical = '/';
    $noindex = true;
    require APP_DIR . '/vistas/tienda-encabezado.php';
    ?>
<main class="wrap">
  <section class="lista">
    <div class="vacio" style="max-width:640px;margin:20px auto">
      <?php if ($codigo !== ''): ?>
      <strong>Este producto ya encontró nuevo hogar 💖</strong>
      <p>Ya se vendió o no existe. Tenemos muchos más esperándote.</p>
      <?php else: ?>
      <strong>No encontramos esta página</strong>
      <p>Puede que el enlace esté mal escrito. Elige una sección del menú.</p>
      <?php endif; ?>
      <a class="btn" href="/">Ir al inicio</a>
    </div>
  </section>
<?php
    require APP_DIR . '/vistas/tienda-pie.php';
    exit;
}

$categoriaP = CATEGORIAS[$p['categoria']];
$titulo = sprintf('%s%s | Punto Bonito', $p['nombre'], $p['precio'] !== null ? ' ' . precio($p['precio']) : '');
$descripcion = $p['descripcion'] !== ''
    ? mb_substr($p['descripcion'], 0, 150)
    : sprintf('%s%s de Punto Bonito%s. Mira la foto y apártalo o cómpralo por WhatsApp.', $p['nombre'], $p['precio'] !== null ? ' a ' . precio($p['precio']) : '', en_ciudad());
$canonical = producto_url($p);
$og_imagen = url(foto_url($p));
$og_imagen_alt = texto_alt($p);
$og_tipo = 'product';
$og_precio = $p['precio'];
// Medidas reales de la foto, para que la página no "brinque" al cargar.
$medidas = $p['foto'] !== '' ? @getimagesize(rtrim((string) cfg('carpeta_fotos'), '/') . '/' . $p['foto']) : false;
[$fotoAncho, $fotoAlto] = $medidas ? [$medidas[0], $medidas[1]] : [1200, 1200];
$noindex = $p['estado'] === 'vendido';

$disponibilidad = [
    'disponible' => 'https://schema.org/InStock',
    'apartado'   => 'https://schema.org/LimitedAvailability',
    'vendido'    => 'https://schema.org/SoldOut',
][$p['estado']];
$producto = [
    '@context' => 'https://schema.org',
    '@type' => 'Product',
    'name' => $p['nombre'],
    'sku' => $p['codigo'],
    'image' => [url(foto_url($p))],
    'description' => $descripcion,
    'category' => $categoriaP['nombre'],
    'itemCondition' => 'https://schema.org/NewCondition',
    'brand' => ['@type' => 'Brand', 'name' => 'Punto Bonito'],
];
if ($p['color'] !== '') {
    $producto['color'] = $p['color'];
}
if ($p['precio'] !== null) {
    $producto['offers'] = [
        '@type' => 'Offer',
        'price' => $p['precio'],
        'priceCurrency' => 'MXN',
        'availability' => $disponibilidad,
        'inventoryLevel' => ['@type' => 'QuantitativeValue', 'value' => piezas_libres($p)],
        'itemCondition' => 'https://schema.org/NewCondition',
        'url' => producto_url($p, true),
        'seller' => ['@type' => 'Organization', 'name' => 'Punto Bonito'],
    ];
}
$migas = [
    '@context' => 'https://schema.org',
    '@type' => 'BreadcrumbList',
    'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Inicio', 'item' => url('/')],
        ['@type' => 'ListItem', 'position' => 2, 'name' => $categoriaP['nombre'], 'item' => url('/categoria/' . $categoriaP['slug'])],
        ['@type' => 'ListItem', 'position' => 3, 'name' => $p['nombre']],
    ],
];
$jsonld = [$producto, $migas];

$seccionActual = seccion_de_categoria($p['categoria']);
$urlSeccion = seccion_url($seccionActual);
$nombreSeccion = SECCIONES[$seccionActual]['nombre'] ?? $categoriaP['nombre'];

// Más productos disponibles de la misma categoría.
[$similares] = buscar_productos($p['categoria'], '', '', 1, 9);
$similares = array_slice(array_values(array_filter($similares, fn ($s) => $s['id'] !== $p['id'] && $s['estado'] === 'disponible')), 0, 4);

$libres = piezas_libres($p);
$maxPiezas = $p['estado'] === 'disponible' ? min(10, $libres) : 1;
$plantilla = fn (string $tipo) => $maxPiezas > 1 && whatsapp_producto($p, $tipo) !== $p['whatsapp_catalogo'] ? ' data-plantilla="' . e(whatsapp_link(mensaje_producto($p, $tipo, 0))) . '"' : '';
$waP = fn (string $tipo) => e(whatsapp_producto($p, $tipo));
$pagable = mp_configurado() && $p['estado'] === 'disponible' && $p['precio'] !== null && $libres > 0;
$ext = 'target="_blank" rel="noopener"';

require APP_DIR . '/vistas/tienda-encabezado.php';
?>
<main class="wrap">
  <section class="lista">
    <p class="migas"><a href="/">Inicio</a> › <?php if (isset(SECCIONES[$seccionActual]['dentro'])): $padre = SECCIONES[$seccionActual]['dentro']; ?><a href="<?= e(seccion_url($padre)) ?>"><?= e(SECCIONES[$padre]['nombre']) ?></a> › <?php endif; ?><a href="<?= e($urlSeccion) ?>"><?= e($nombreSeccion) ?></a> › <?= e($p['nombre']) ?></p>
    <div class="ficha">
      <figure class="ficha-foto">
        <img src="<?= e(foto_url($p)) ?>" width="<?= $fotoAncho ?>" height="<?= $fotoAlto ?>" alt="<?= e(texto_alt($p)) ?>" fetchpriority="high">
        <?php if ($p['estado'] !== 'disponible'): ?><span class="cinta"><?= e(ESTADOS_TIENDA[$p['estado']]) ?></span><?php endif; ?>
      </figure>
      <div class="ficha-info">
        <div class="chips">
          <span class="chip fuerte"><?= e($categoriaP['singular']) ?></span>
          <?php if ($p['color'] !== ''): ?><span class="chip"><?= e($p['color']) ?></span><?php endif; ?>
          <?php if ($p['detalle'] !== ''): ?><span class="chip"><?= e($p['detalle']) ?></span><?php endif; ?>
          <?php if (es_nuevo($p)): ?><span class="chip nuevo">✨ Nuevo</span><?php endif; ?>
        </div>
        <h1><?= e($p['nombre']) ?></h1>
        <p class="ficha-precio"><?= $p['precio'] !== null ? e(precio($p['precio'])) : 'Precio por WhatsApp' ?></p>
        <p class="cod">Código: <?= e($p['codigo']) ?></p>
        <?php if ($p['estado'] === 'disponible'): ?>
          <p class="stock<?= $libres <= 2 ? ' pocas' : '' ?>">Disponibles: <b><?= $libres ?></b><?= $libres === 1 ? ' · ¡es la última!' : '' ?></p>
        <?php elseif ($p['estado'] === 'vendido'): ?>
          <p class="stock agotado">Agotado</p>
        <?php endif; ?>
        <?php if ($p['descripcion'] !== ''): ?><p class="desc"><?= nl2br(e($p['descripcion'])) ?></p><?php endif; ?>
        <?php if ($colsP = colecciones_del_producto((int) $p['id'])): ?>
          <p class="ver-solo">También en: <?php foreach ($colsP as $col): ?><a class="chip" href="<?= e(coleccion_url($col)) ?>"><?= e(($col['icono'] !== '' ? $col['icono'] . ' ' : '') . $col['nombre']) ?></a> <?php endforeach; ?></p>
        <?php endif; ?>

        <?php if ($p['estado'] === 'disponible'): ?>
          <?php if ($maxPiezas > 1): ?>
          <label class="piezas">¿Cuántas piezas?
            <select data-piezas>
              <?php for ($i = 1; $i <= $maxPiezas; $i++): ?><option value="<?= $i ?>"><?= $i ?></option><?php endfor; ?>
            </select>
          </label>
          <?php endif; ?>
          <div class="acc grande">
            <a class="c" href="<?= $waP('comprar') ?>"<?= $plantilla('comprar') ?> <?= $ext ?>>Comprar por WhatsApp</a>
            <a class="a" href="<?= $waP('apartar') ?>"<?= $plantilla('apartar') ?> <?= $ext ?>>Apartar</a>
            <a class="i" href="<?= $waP('info') ?>" <?= $ext ?>>Más info</a>
            <?php if (carrito_visible() && $libres > 0): ?><button type="button" class="k" data-agregar="<?= e($p['codigo']) ?>" data-max="<?= $maxPiezas ?>" data-con-piezas>🛒 Agregar al carrito</button><?php endif; ?>
            <?php if ($pagable): ?><a class="p" href="/pagar.php?c=<?= e(rawurlencode($p['codigo'])) ?>" data-pagar rel="nofollow">💳 Pagar en línea con Mercado Pago</a><?php endif; ?>
          </div>
          <?php if ($pagable): ?><p class="nota-pago">Pago seguro con Mercado Pago. Al pagar te apartamos tu pieza y te escribimos para la entrega.</p><?php endif; ?>
        <?php elseif ($p['estado'] === 'apartado'): ?>
          <div class="acc grande">
            <span class="off">Apartado por alguien más</span>
            <a class="i" style="grid-column:1/-1" href="<?= $waP('info') ?>" <?= $ext ?>>¿Tienen otro igual?</a>
          </div>
          <p class="desc">Si el apartado se libera, vuelve a estar disponible aquí mismo.</p>
        <?php else: ?>
          <div class="acc grande"><span class="off">¡Se agotó!</span></div>
        <?php endif; ?>
        <button class="compartir" type="button" data-compartir data-titulo="<?= e($p['nombre']) ?>" data-url="<?= e(producto_url($p, true)) ?>">🔗 Compartir este producto</button>
      </div>
    </div>
  </section>

  <?php if ($similares): ?>
  <section class="lista">
    <h2 class="sub-tit">Más <?= e(mb_strtolower($categoriaP['nombre'])) ?></h2>
    <div class="prods">
      <?php $nivelTitulo = 3; foreach ($similares as $p) { require APP_DIR . '/vistas/tienda-tarjeta.php'; } ?>
    </div>
    <p style="text-align:center;margin-top:18px"><a class="btn ver-mas" href="<?= e($urlSeccion) ?>">Ver todo en <?= e(mb_strtolower($nombreSeccion)) ?> →</a></p>
  </section>
  <?php endif; ?>
<?php require APP_DIR . '/vistas/tienda-pie.php';
