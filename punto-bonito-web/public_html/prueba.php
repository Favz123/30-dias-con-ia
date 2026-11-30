<?php
declare(strict_types=1);
// Página de PRUEBA del nuevo diseño (portada estilo "La Ruta Bonita").
// Usa los productos reales, pero no reemplaza nada: la tienda sigue en "/".
// Solo se llega con el enlace directo (puntobonito.store/prueba.php) y Google no la indexa.
require is_file(__DIR__ . '/../app/bootstrap.php') ? __DIR__ . '/../app/bootstrap.php' : __DIR__ . '/app/bootstrap.php';

// Secciones del nuevo menú → categorías reales del catálogo.
const PRUEBA_SECCIONES = [
    'bolsos'         => ['nombre' => 'Bolsos',         'cats' => ['BOL']],
    'libros'         => ['nombre' => 'Libros',         'cats' => ['LIB']],
    'tazas'          => ['nombre' => 'Tazas',          'cats' => ['TAZ']],
    'termos'         => ['nombre' => 'Termos',         'cats' => ['TER']],
    'tazas-y-termos' => ['nombre' => 'Tazas y termos', 'cats' => ['TAZ', 'TER', 'VAS']],
    'accesorios'     => ['nombre' => 'Accesorios',     'cats' => ['LLA', 'MON', 'CAR', 'COS', 'ARE', 'ESP']],
    // Lo que aparece en el desplegable de Accesorios, en este orden:
    'llaveros'       => ['nombre' => 'Llaveros',       'cats' => ['LLA'], 'menu' => true],
    'monederos'      => ['nombre' => 'Monederos',      'cats' => ['MON'], 'menu' => true],
    'carteras'       => ['nombre' => 'Carteras',       'cats' => ['CAR'], 'menu' => true],
    'cosmetiqueras'  => ['nombre' => 'Cosmetiqueras',  'cats' => ['COS'], 'menu' => true],
    'aretes'         => ['nombre' => 'Aretes',         'cats' => ['ARE'], 'menu' => true],
    'espejos'        => ['nombre' => 'Espejos',        'cats' => ['ESP'], 'menu' => true],
    'plumas'         => ['nombre' => 'Plumas',         'cats' => ['PLU']],
    'mandiles'       => ['nombre' => 'Mandiles',       'cats' => ['MAN']],
    'vasos'          => ['nombre' => 'Vasos',          'cats' => ['VAS']],
];
const PRUEBA_UBICACION = 'https://share.google/JwAinq6QfcLP03lUG';
const PRUEBA_DIRECCION = 'Av. Luis Donaldo Colosio Murrieta 27';
const PRUEBA_REFERENCIAS = 'A un lado de Tortillerías Kilo y de En Busca de Closet, justo enfrente de Mimikal World';
const PRUEBA_REDES = [
    'tiktok'    => 'https://www.tiktok.com/@punto.bonito.campe',
    'facebook'  => 'https://www.facebook.com/share/1CQhB8N7kL/',
    'instagram' => 'https://www.instagram.com/puntobonitocampeche/',
];

$seccion = (string) ($_GET['seccion'] ?? '');
$sec     = PRUEBA_SECCIONES[$seccion] ?? null;
$q       = trim(mb_substr((string) ($_GET['q'] ?? ''), 0, 60));
$pagina  = max(1, (int) ($_GET['pagina'] ?? 1));
$porPagina = 24;
$productos = [];
$total = 0;
$listado = $sec !== null || $q !== '';

$sugerida = null;
$q2 = (string) ($_GET['q2'] ?? '') === '1';   // "buscar exactamente lo que escribí"
if ($q !== '') {
    [$productos, $total] = buscar_productos(null, $q, '', $pagina, $porPagina);
    if (!$q2) {
        $sugerida = sugerir_busqueda($q, $total === 0);
        if ($sugerida !== null && slug($sugerida) !== slug($q)) {
            [$prodSug, $totalSug] = buscar_productos(null, $sugerida, '', $pagina, $porPagina);
            if ($totalSug > 0 || $total === 0) {
                [$productos, $total] = [$prodSug, $totalSug];
            } else {
                $sugerida = null;
            }
        } else {
            $sugerida = null;
        }
    }
    $tituloLista = 'Resultados para “' . ($sugerida ?? $q) . '”';
} elseif ($sec) {
    $tituloLista = $sec['nombre'];
    if (count($sec['cats']) === 1) {
        [$productos, $total] = buscar_productos($sec['cats'][0], '', '', $pagina, $porPagina);
    } else {
        // Varias categorías juntas (Accesorios, Tazas y termos): sin paginar, hasta 60 de cada una.
        foreach ($sec['cats'] as $c) {
            [$lista, $n] = buscar_productos($c, '', '', 1, 60);
            $productos = array_merge($productos, $lista);
            $total += min($n, 60);
        }
        $pagina = 1;
    }
}
$paginas = max(1, (int) ceil($total / $porPagina));
$base = 'prueba.php?' . ($q !== '' ? 'q=' . rawurlencode($sugerida ?? $q) . '&q2=1' : 'seccion=' . rawurlencode($seccion));

$wa = fn (string $m) => e(whatsapp_link($m));
$ext = 'target="_blank" rel="noopener"';
$ico = [
    'tiktok'    => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M16.6 3c.3 2.2 1.6 3.6 3.9 3.8v3.1a7 7 0 0 1-3.9-1.2v6.1a5.6 5.6 0 1 1-5.6-5.6c.3 0 .6 0 .9.1v3.2a2.5 2.5 0 1 0 1.6 2.3V3z"/></svg>',
    'facebook'  => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M13.5 21v-7.5h2.6l.4-3h-3V8.6c0-.9.3-1.5 1.5-1.5h1.6V4.4c-.3 0-1.2-.1-2.3-.1-2.3 0-3.9 1.4-3.9 4v2.2H7.8v3h2.6V21z"/></svg>',
    'instagram' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor"/></svg>',
];
$v = '?v=5';
?><!DOCTYPE html>
<html lang="es-MX">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $listado ? e($tituloLista) . ' · ' : '' ?>Prueba del nuevo diseño | Punto Bonito</title>
<meta name="robots" content="noindex, nofollow">
<link rel="icon" href="/favicon.ico">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/assets/css/prueba.css<?= $v ?>">
</head>
<body>
<a class="ubica-top" href="<?= e(PRUEBA_UBICACION) ?>" <?= $ext ?>><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a7 7 0 0 0-7 7c0 5.2 7 13 7 13s7-7.8 7-13a7 7 0 0 0-7-7Zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5Z"/></svg><span><?= e(PRUEBA_DIRECCION) ?><span class="ref"> · enfrente de Mimikal World</span></span><b>Cómo llegar</b></a>
<div class="aviso">Versión de prueba del nuevo diseño. La tienda actual sigue en <a href="/" style="color:#ffd23f">puntobonito.store</a>.</div>

<header>
 <div class="wrap top">
  <a class="logo" href="prueba.php" id="top"><img src="/assets/img/logo.webp" width="92" height="92" alt="Logo Punto Bonito"><span><b>PUNTO<br>BONITO</b><small>Detalles que enamoran ♡</small></span></a>
  <form class="buscar" role="search" action="prueba.php" method="get">
   <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
   <input name="q" type="search" value="<?= e($q) ?>" placeholder="¿Qué detalle bonito buscas?" aria-label="Buscar productos" autocomplete="off">
  </form>
 </div>
</header>

<nav class="barra" aria-label="Secciones">
 <ul class="menu">
  <li><a href="prueba.php?seccion=bolsos"<?= $seccion === 'bolsos' ? ' class="act"' : '' ?>><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 8h14l-1 12H6z"/><path d="M9 8a3 3 0 0 1 6 0"/></svg>Bolsos</a></li>
  <li><a href="prueba.php?seccion=libros"<?= $seccion === 'libros' ? ' class="act"' : '' ?>><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 5h6a3 3 0 0 1 2 1 3 3 0 0 1 2-1h6v14h-6a3 3 0 0 0-2 1 3 3 0 0 0-2-1H4z"/></svg>Libros</a></li>
  <li><a href="prueba.php?seccion=tazas"<?= $seccion === 'tazas' ? ' class="act"' : '' ?>><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 8h12v6a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5z"/><path d="M16 10h2a2 2 0 0 1 0 4h-2"/></svg>Tazas</a></li>
  <li><a href="prueba.php?seccion=termos"<?= $seccion === 'termos' ? ' class="act"' : '' ?>><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="8" y="6" width="8" height="15" rx="2"/><path d="M9 3h6v3H9z"/></svg>Termos</a></li>
  <li><a href="prueba.php?seccion=plumas"<?= $seccion === 'plumas' ? ' class="act"' : '' ?>><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 20l3-1 11-11-2-2L5 17z"/><path d="m14 6 2-2 2 2-2 2"/></svg>Plumas</a></li>
  <li><a href="prueba.php?seccion=mandiles"<?= $seccion === 'mandiles' ? ' class="act"' : '' ?>><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M8 3c0 2 1.5 3 4 3s4-1 4-3"/><path d="M6 8h12l-1 13H7z"/><path d="M9 13h6"/></svg>Mandiles</a></li>
  <li id="acc"><button type="button" aria-expanded="false" aria-controls="subAcc"<?= $seccion === 'accesorios' || !empty($sec['menu']) ? ' class="act"' : '' ?>><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="8" cy="8" r="4"/><path d="m11 11 8 8M15 15l2-2M17 17l2-2"/></svg>Accesorios<svg class="flecha" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="m6 9 6 6 6-6"/></svg></button>
   <ul class="sub" id="subAcc">
    <?php foreach (PRUEBA_SECCIONES as $s => $d): if (empty($d['menu'])) continue; ?>
    <li><a href="prueba.php?seccion=<?= e($s) ?>"><?= e($d['nombre']) ?></a></li>
    <?php endforeach; ?>
   </ul>
  </li>
 </ul>
</nav>

<?php if (!$listado): ?>
<div class="hero">
 <picture>
  <source media="(max-width:600px)" srcset="/assets/img/prueba/hero-1080x400.webp" width="1080" height="400">
  <img src="/assets/img/prueba/hero-1920x480.webp" width="1920" height="480" alt="Boni te da la bienvenida a Punto Bonito">
 </picture>
</div>
<?php endif; ?>

<main class="wrap">
<?php if (!$listado): ?>
 <section class="carr" aria-label="Anuncios">
  <div class="pista" id="pista" tabindex="0">
   <div class="slide s1"><div><h2>¡Llegaron bolsos nuevos!</h2><p>Colores de temporada para estrenar este mes.</p></div><a class="btn" href="<?= $wa('¡Hola, Punto Bonito! 👋 Quiero ver los bolsos nuevos.') ?>" <?= $ext ?>>Pregunta por WhatsApp</a></div>
   <div class="slide s2"><div><h2>Aparta tu favorito</h2><p>Escríbenos y te lo guardamos mientras lo liquidas.</p></div><a class="btn" href="<?= $wa('¡Hola, Punto Bonito! 💖 Quiero apartar un producto.') ?>" <?= $ext ?>>Quiero apartar</a></div>
   <div class="slide s3"><div><h2>Regalos para Navidad</h2><p>Tazas, termos y llaveros listos para regalar.</p></div><a class="btn" href="<?= $wa('¡Hola, Punto Bonito! 🎁 Busco un regalo de Navidad.') ?>" <?= $ext ?>>Ver ideas</a></div>
   <div class="slide s4"><div><h2>Novedades cada semana</h2><p>Síguenos para enterarte primero de lo que llega.</p></div><a class="btn" href="/enlaces.html" <?= $ext ?>>Ver redes</a></div>
  </div>
  <button class="nav-c prev" id="prev" aria-label="Anuncio anterior"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="m15 6-6 6 6 6"/></svg></button>
  <button class="nav-c next" id="next" aria-label="Siguiente anuncio"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="m9 6 6 6-6 6"/></svg></button>
  <div class="puntos" id="puntos"></div>
 </section>

 <section class="secc">
  <h2>Descubre nuestras secciones</h2>
  <div class="tarjetas">
   <a class="tj t1" href="prueba.php?seccion=bolsos"><img src="/assets/img/prueba/bolsos.webp" alt=""><div><b>Bolsos</b><span>Ver colección</span></div></a>
   <a class="tj t2" href="prueba.php?seccion=accesorios"><img src="/assets/img/prueba/accesorios.webp" alt=""><div><b>Accesorios</b><span>Ver colección</span></div></a>
   <a class="tj t3" href="prueba.php?seccion=libros"><img src="/assets/img/prueba/libros.webp" alt=""><div><b>Libros</b><span>Ver selección</span></div></a>
   <a class="tj t4" href="prueba.php?seccion=tazas-y-termos"><img src="/assets/img/prueba/tazas.webp" alt=""><div><b>Tazas y termos</b><span>Ver colección</span></div></a>
   <a class="tj t5" href="prueba.php?seccion=plumas"><img src="/assets/img/prueba/plumas.svg" alt=""><div><b>Plumas</b><span>Ver colección</span></div></a>
   <a class="tj t6" href="prueba.php?seccion=mandiles"><img src="/assets/img/prueba/mandiles.svg" alt=""><div><b>Mandiles</b><span>Ver colección</span></div></a>
  </div>
 </section>
<?php else: ?>
 <section class="lista">
  <p class="migas"><a href="prueba.php">Inicio</a> › <?= e($tituloLista) ?></p>
  <h1><?= e($tituloLista) ?></h1>
  <?php if ($sugerida !== null): ?>
  <p class="quizas">Quizás buscabas <strong><?= e($sugerida) ?></strong>, así que te mostramos eso. <a href="prueba.php?q=<?= e(rawurlencode($q)) ?>&amp;q2=1">Buscar “<?= e($q) ?>” como lo escribiste</a></p>
  <?php endif; ?>
  <p class="cuenta"><?= $total === 1 ? '1 producto' : $total . ' productos' ?></p>
  <?php if ($productos): ?>
  <div class="prods">
   <?php foreach ($productos as $p): $cp = CATEGORIAS[$p['categoria']]; ?>
   <article class="prod">
    <a class="foto" href="<?= e(producto_url($p)) ?>" tabindex="-1" aria-hidden="true">
     <img src="<?= e(foto_url($p, true)) ?>" width="600" height="600" loading="lazy" decoding="async" alt="<?= e(texto_alt($p)) ?>">
     <span class="tag"><?= e($cp['singular']) ?></span>
     <?php if (es_nuevo($p)): ?><span class="tag nuevo">Nuevo</span><?php endif; ?>
     <?php if ($p['estado'] !== 'disponible'): ?><span class="cinta"><?= e(ESTADOS_TIENDA[$p['estado']]) ?></span><?php endif; ?>
    </a>
    <div class="cuerpo">
     <h2><a href="<?= e(producto_url($p)) ?>"><?= e($p['nombre']) ?></a></h2>
     <span class="precio"><?= $p['precio'] !== null ? e(precio($p['precio'])) : 'Precio por WhatsApp' ?></span>
     <span class="cod"><?= e($p['codigo']) ?></span>
     <div class="acc">
     <?php if ($p['estado'] === 'disponible'): ?>
      <a class="c" href="<?= $wa(mensaje_producto($p, 'comprar')) ?>" <?= $ext ?>>Comprar</a>
      <a class="a" href="<?= $wa(mensaje_producto($p, 'apartar')) ?>" <?= $ext ?>>Apartar</a>
      <a class="i" href="<?= $wa(mensaje_producto($p, 'info')) ?>" <?= $ext ?>>Más info</a>
     <?php elseif ($p['estado'] === 'apartado'): ?>
      <span class="off">Apartado</span>
      <a class="i" style="grid-column:1/-1" href="<?= $wa(mensaje_producto($p, 'info')) ?>" <?= $ext ?>>¿Tienen otro igual?</a>
     <?php else: ?>
      <span class="off">¡Se agotó!</span>
     <?php endif; ?>
     </div>
    </div>
   </article>
   <?php endforeach; ?>
  </div>
  <?php if ($paginas > 1): ?>
  <nav class="pager" aria-label="Páginas">
   <?php if ($pagina > 1): ?><a class="flecha-p" href="<?= e($base . '&pagina=' . ($pagina - 1)) ?>" aria-label="Página anterior">←</a><?php endif; ?>
   <?php $antes = 0; for ($i = 1; $i <= $paginas; $i++):
       if ($i !== 1 && $i !== $paginas && abs($i - $pagina) > 1) { if ($antes !== -1) { echo '<span class="puntitos">…</span>'; $antes = -1; } continue; }
       $antes = $i; ?>
     <?php if ($i === $pagina): ?><span class="actual" aria-current="page"><?= $i ?></span><?php else: ?><a href="<?= e($base . '&pagina=' . $i) ?>"><?= $i ?></a><?php endif; ?>
   <?php endfor; ?>
   <?php if ($pagina < $paginas): ?><a class="flecha-p" href="<?= e($base . '&pagina=' . ($pagina + 1)) ?>" aria-label="Página siguiente">→</a><?php endif; ?>
  </nav>
  <?php endif; ?>
  <?php else: ?>
  <div class="vacio"><strong>Muy pronto</strong><p>Estamos preparando las fotos de esta sección. ¡Escríbenos y pregunta qué hay!</p><a class="btn" href="<?= $wa('¡Hola, Punto Bonito! 👋 ¿Qué tienen en ' . mb_strtolower($tituloLista) . '?') ?>" <?= $ext ?>>Preguntar por WhatsApp</a></div>
  <?php endif; ?>
 </section>
<?php endif; ?>

 <div class="wa"><p>¿Viste algo que te gustó? Apártalo o cómpralo por WhatsApp.</p><a class="btn" href="<?= $wa('¡Hola, Punto Bonito! 👋 Vi su catálogo en línea y tengo una duda.') ?>" <?= $ext ?>>Escribir por WhatsApp</a></div>
 <div class="redes"><p>¿Te quedaste con ganas de cosas bonitas? Visita nuestras redes.</p><div class="botones">
  <a class="btn b-tt" href="<?= e(PRUEBA_REDES['tiktok']) ?>" <?= $ext ?>><?= $ico['tiktok'] ?>TikTok</a>
  <a class="btn b-fb" href="<?= e(PRUEBA_REDES['facebook']) ?>" <?= $ext ?>><?= $ico['facebook'] ?>Facebook</a>
  <a class="btn b-ig" href="<?= e(PRUEBA_REDES['instagram']) ?>" <?= $ext ?>><?= $ico['instagram'] ?>Instagram</a>
 </div></div>
</main>

<footer>
 <div class="pie-ubica">
  <p><strong>Visítanos en la tienda</strong><br><?= e(PRUEBA_DIRECCION) ?><br><span><?= e(PRUEBA_REFERENCIAS) ?></span></p>
  <a class="btn b-ubi" href="<?= e(PRUEBA_UBICACION) ?>" <?= $ext ?>><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a7 7 0 0 0-7 7c0 5.2 7 13 7 13s7-7.8 7-13a7 7 0 0 0-7-7Zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5Z"/></svg>Ver ubicación en el mapa</a>
 </div>
 <div class="pie-redes">
  <a href="<?= e(PRUEBA_REDES['tiktok']) ?>" <?= $ext ?> aria-label="TikTok"><?= $ico['tiktok'] ?></a>
  <a href="<?= e(PRUEBA_REDES['facebook']) ?>" <?= $ext ?> aria-label="Facebook"><?= $ico['facebook'] ?></a>
  <a href="<?= e(PRUEBA_REDES['instagram']) ?>" <?= $ext ?> aria-label="Instagram"><?= $ico['instagram'] ?></a>
 </div>
 Punto Bonito<?= e(en_ciudad() ? ' · ' . cfg('ciudad') : '') ?> · Sitio por <a href="https://favzstudio.com" <?= $ext ?>>favzstudio.com</a>
</footer>
<script src="/assets/js/prueba.js<?= $v ?>"></script>
</body>
</html>
