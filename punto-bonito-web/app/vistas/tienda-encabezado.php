<?php
/**
 * Encabezado de la tienda: <head> con SEO, franja de dirección, logo con buscador y menú morado.
 * Variables: $titulo, $descripcion, $canonical (ruta), $og_imagen (URL absoluta, opcional),
 * $og_imagen_alt, $og_tipo y $og_precio (ficha de producto), $noindex (bool), $jsonld (lista), $q (búsqueda), $seccionActual (slug).
 * Después de incluirlo, cada página abre su propio <main class="wrap"> (tienda-pie.php lo cierra).
 */
$og_imagen = $og_imagen ?? url('/assets/img/og-image.jpg');
$og_imagen_alt = $og_imagen_alt ?? 'Logo de Punto Bonito: mandala de colores con un bolso al centro';
$seccionActual = $seccionActual ?? '';
$avisoPrueba = mp_modo_prueba() && mp_ve_admin();   // antes de imprimir nada (abre la sesión)
$verCarrito = carrito_visible();
$avisoCarrito = $verCarrito && ajuste('carrito') !== 'publico';
$q = $q ?? '';
$v = '?v=16';
$ext = 'target="_blank" rel="noopener"';
$iconosMenu = [
    'bolsos'   => '<path d="M5 8h14l-1 12H6z"/><path d="M9 8a3 3 0 0 1 6 0"/>',
    'libros'   => '<path d="M4 5h6a3 3 0 0 1 2 1 3 3 0 0 1 2-1h6v14h-6a3 3 0 0 0-2 1 3 3 0 0 0-2-1H4z"/>',
    'tazas'    => '<path d="M4 8h12v6a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5z"/><path d="M16 10h2a2 2 0 0 1 0 4h-2"/>',
    'termos'   => '<rect x="8" y="6" width="8" height="15" rx="2"/><path d="M9 3h6v3H9z"/>',
    'plumas'   => '<path d="M4 20l3-1 11-11-2-2L5 17z"/><path d="m14 6 2-2 2 2-2 2"/>',
    'perfumes' => '<path d="M10 3h4v3h-4z"/><path d="M9 6h6l1 3H8z"/><rect x="6" y="9" width="12" height="12" rx="3"/><path d="M12 13v4"/>',
    'kits-festivos' => '<rect x="3" y="8" width="18" height="4" rx="1"/><path d="M5 12v9h14v-9M12 8v13"/><path d="M12 8C10 4 6 4 7 7s5 1 5 1 4 2 5-1-3-3-5 1"/>',
];
$enAccesorios = $seccionActual === 'accesorios' || !empty(SECCIONES[$seccionActual]['menu']);
?><!DOCTYPE html>
<!--
  Punto Bonito · tienda en línea
  Diseño y desarrollo: Favzstudio.com · https://favzstudio.com
-->
<html lang="es-MX">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titulo) ?></title>
<meta name="description" content="<?= e($descripcion) ?>">
<?php if (!empty($noindex)): ?>
<meta name="robots" content="noindex, follow">
<?php else: ?>
<meta name="robots" content="index, follow, max-image-preview:large">
<link rel="canonical" href="<?= e(url($canonical)) ?>">
<?php endif; ?>
<meta name="theme-color" content="#6b2fa0">
<meta property="og:type" content="<?= e($og_tipo ?? 'website') ?>">
<?php if (!empty($og_precio)): ?>
<meta property="product:price:amount" content="<?= e((string) $og_precio) ?>">
<meta property="product:price:currency" content="MXN">
<?php endif; ?>
<meta property="og:locale" content="es_MX">
<meta property="og:site_name" content="Punto Bonito">
<meta property="og:title" content="<?= e($titulo) ?>">
<meta property="og:description" content="<?= e($descripcion) ?>">
<meta property="og:url" content="<?= e(url($canonical)) ?>">
<meta property="og:image" content="<?= e($og_imagen) ?>">
<?php if (str_ends_with($og_imagen, '/og-image.jpg')): ?>
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<?php endif; ?>
<meta property="og:image:alt" content="<?= e($og_imagen_alt) ?>">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= e($titulo) ?>">
<meta name="twitter:description" content="<?= e($descripcion) ?>">
<meta name="twitter:image" content="<?= e($og_imagen) ?>">
<meta name="twitter:image:alt" content="<?= e($og_imagen_alt) ?>">
<!-- Verificación del dominio en Meta Business Suite (Facebook e Instagram) -->
<meta name="facebook-domain-verification" content="<?= e(FACEBOOK_VERIFICACION) ?>">
<?php if (cfg('google_verificacion')): ?>
<meta name="google-site-verification" content="<?= e((string) cfg('google_verificacion')) ?>">
<?php endif; ?>
<link rel="icon" href="/favicon.ico" sizes="16x16 32x32 48x48 64x64">
<link rel="icon" type="image/png" sizes="96x96" href="/assets/img/favicon-96.png">
<link rel="icon" type="image/png" sizes="192x192" href="/assets/img/favicon-192.png">
<link rel="apple-touch-icon" sizes="180x180" href="/assets/img/apple-touch-icon.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/assets/css/tienda.css<?= $v ?>">
<?php if (ga_activo()): ?>
<script src="/ga.php" async></script>
<?php endif; ?>
<?php foreach (($jsonld ?? []) as $bloque): ?>
<script type="application/ld+json"><?= json_encode($bloque, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
<?php endforeach; ?>
</head>
<body>
<a class="ubica-top" href="<?= e(TIENDA_UBICACION) ?>" <?= $ext ?>><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a7 7 0 0 0-7 7c0 5.2 7 13 7 13s7-7.8 7-13a7 7 0 0 0-7-7Zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5Z"/></svg><span><?= e(TIENDA_DIRECCION) ?><span class="ref"> · enfrente de Mimikal World</span></span><b>Cómo llegar</b></a>

<?php if ($avisoCarrito): ?>
<div class="aviso-prueba" role="note">👀 Vista previa del carrito: solo tú lo ves. Para mostrarlo a todas, actívalo en Panel → Ajustes.</div>
<?php endif; ?>
<?php if ($avisoPrueba): ?>
<div class="aviso-prueba" role="note">🧪 Mercado Pago en modo prueba: solo tú ves “Pagar en línea”. Paga con una tarjeta de prueba y el nombre APRO.</div>
<?php endif; ?>
<header>
 <div class="wrap top">
  <a class="logo" href="/" id="top"><img src="/assets/img/logo.webp" width="92" height="92" alt="Logo Punto Bonito"><span><b>PUNTO<br>BONITO</b><small>Detalles que enamoran ♡</small></span></a>
  <form class="buscar" role="search" action="/" method="get">
   <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
   <input name="q" type="search" value="<?= e($q) ?>" placeholder="¿Qué detalle bonito buscas?" aria-label="Buscar productos" autocomplete="off">
  </form>
  <?php if ($verCarrito): ?>
  <a class="ir-carrito" href="/carrito.php" data-ir-carrito aria-label="Mi carrito"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M2 3h3l2.6 12.4a1 1 0 0 0 1 .8h9.7a1 1 0 0 0 1-.8L21 7H6"/></svg><span class="cuenta-carrito" data-cuenta-carrito hidden>0</span></a>
  <?php endif; ?>
 </div>
</header>

<nav class="barra" aria-label="Secciones">
 <ul class="menu">
  <?php foreach ($iconosMenu as $s => $ico):
      $actual = $seccionActual === $s || ($seccionActual !== '' && (SECCIONES[$seccionActual]['dentro'] ?? '') === $s);
      if (!empty(SECCIONES[$s]['desplegable'])):   // Bolsos: menú con sus subcategorías, como Accesorios ?>
  <li class="desp" id="desp-<?= e($s) ?>"><button type="button" aria-expanded="false" aria-controls="sub-<?= e($s) ?>"<?= $actual ? ' class="act"' : '' ?>><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><?= $ico ?></svg><?= e(SECCIONES[$s]['nombre']) ?><svg class="flecha" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></button>
   <ul class="sub" id="sub-<?= e($s) ?>">
    <li><a href="<?= e(seccion_url($s)) ?>">Ver todos</a></li>
    <?php foreach (SECCIONES as $h => $d): if (($d['dentro'] ?? '') !== $s) continue; ?>
    <li><a href="<?= e(seccion_url($h)) ?>"<?= $seccionActual === $h ? ' aria-current="page"' : '' ?>><?= e($d['nombre']) ?></a></li>
    <?php endforeach; ?>
   </ul>
  </li>
  <?php else: ?>
  <li><a href="<?= e(seccion_url($s)) ?>"<?= $seccionActual === $s ? ' class="act" aria-current="page"' : ($actual ? ' class="act"' : '') ?>><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><?= $ico ?></svg><?= e(SECCIONES[$s]['nombre']) ?></a></li>
  <?php endif; endforeach; ?>
  <li class="desp" id="acc"><button type="button" aria-expanded="false" aria-controls="subAcc"<?= $enAccesorios ? ' class="act"' : '' ?>><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="8" cy="8" r="4"/><path d="m11 11 8 8M15 15l2-2M17 17l2-2"/></svg>Accesorios<svg class="flecha" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></button>
   <ul class="sub" id="subAcc">
    <li><a href="<?= e(seccion_url('accesorios')) ?>">Ver todos</a></li>
    <?php foreach (SECCIONES as $s => $d): if (empty($d['menu'])) continue; ?>
    <li><a href="<?= e(seccion_url($s)) ?>"><?= e($d['nombre']) ?></a></li>
    <?php endforeach; ?>
   </ul>
  </li>
 </ul>
</nav>
