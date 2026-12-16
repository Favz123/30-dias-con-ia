<?php
declare(strict_types=1);
// app/ va junto a public_html; si se subió dentro de public_html, también funciona.
require is_file(__DIR__ . '/../app/bootstrap.php') ? __DIR__ . '/../app/bootstrap.php' : __DIR__ . '/app/bootstrap.php';

/*
 * Tres modos:
 *  - Portada: imagen fija de bienvenida, carrusel de anuncios y tarjetas de secciones.
 *  - Sección: /categoria/bolsos (una categoría) o /seccion/cafe-bonito (un conjunto bonito: varias juntas).
 *  - Colección: /coleccion/para-maestras (las que Esti crea en el panel; un producto puede estar en varias).
 *  - Búsqueda: /?q=taza, con "Quizás buscabas…" si la palabra viene mal escrita.
 */
$q      = trim(mb_substr((string) ($_GET['q'] ?? ''), 0, 60));
$pagina = max(1, (int) ($_GET['pagina'] ?? 1));
$porPagina = (int) cfg('por_pagina', 24);

/** Categorías que se quitaron de la tienda y a dónde se manda a quien llegue a su dirección vieja (Google, enlaces guardados). */
const CATEGORIAS_QUITADAS = [
    'mandiles'  => '/categoria/perfumes',   // Mandiles se cambió por Perfumes
    'vasos'     => '/seccion/cafe-bonito',
    'espejos'   => '/seccion/tocador-bonito',
    'lapiceras' => '/seccion/letras-bonitas',
];

// ¿Qué sección se pidió?
$seccionActual = '';
$noExiste = false;
$coleccion = null;
if (isset($_GET['coleccion'])) {
    $coleccion = coleccion_por_slug((string) $_GET['coleccion']);
    $noExiste = $coleccion === null;   // una colección que se eliminó ya no existe
} elseif (isset($_GET['seccion'])) {
    $s = (string) $_GET['seccion'];
    if (isset(SECCIONES_VIEJAS[$s])) {
        header('Location: ' . seccion_url(SECCIONES_VIEJAS[$s]), true, 301);   // Accesorios y Tazas y termos ahora son conjuntos bonitos
        exit;
    }
    if (isset(SECCIONES[$s]) && seccion_url($s) === '/seccion/' . $s) {
        $seccionActual = $s;
    } elseif (isset(SECCIONES[$s])) {
        header('Location: ' . seccion_url($s), true, 301);   // las de una categoría (y Libros) viven en /categoria/
        exit;
    } else {
        $noExiste = true;
    }
} elseif (isset(CATEGORIAS_QUITADAS[$_GET['categoria'] ?? ''])) {
    header('Location: ' . CATEGORIAS_QUITADAS[$_GET['categoria']], true, 301);   // secciones que ya no están en la tienda
    exit;
} elseif (isset($_GET['categoria'])) {
    $clave = categoria_por_slug((string) $_GET['categoria']);
    if ($clave && isset(SECCIONES[$_GET['categoria']]) && count(SECCIONES[$_GET['categoria']]['cats']) > 1) {
        $seccionActual = (string) $_GET['categoria'];   // Libros: libros + separadores en la misma página
    } elseif ($clave) {
        $seccionActual = seccion_de_categoria($clave);
        $categoriaSola = $clave;
    } else {
        $noExiste = true;
    }
}
if ($noExiste) {
    http_response_code(404);
}

$sec = $seccionActual !== '' ? SECCIONES[$seccionActual] : null;
$padre = isset($sec['dentro']) ? $sec['dentro'] : null;   // Separadores vive dentro de Libros
$hijas = array_keys(array_filter(SECCIONES, fn ($d) => ($d['dentro'] ?? null) === $seccionActual && $seccionActual !== ''));
$cats = isset($categoriaSola) ? [$categoriaSola] : ($sec['cats'] ?? []);
$listado = $sec !== null || $coleccion !== null || $q !== '' || $noExiste;
$productos = [];
$total = 0;
$sugerida = null;

if ($q !== '') {
    $seccionActual = '';
    $q2 = (string) ($_GET['q2'] ?? '') === '1';   // "buscar exactamente lo que escribí"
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
    $base = '/?' . http_build_query(['q' => $sugerida ?? $q, 'q2' => 1]) . '&';
} elseif ($sec) {
    $tituloLista = $sec['nombre'];
    // Una o varias categorías juntas (Bolsos con sus subcategorías, Accesorios…), con páginas.
    [$productos, $total] = buscar_productos($cats, '', '', $pagina, $porPagina);
    $base = seccion_url($seccionActual) . '?';
} elseif ($coleccion) {
    $tituloLista = $coleccion['nombre'];
    [$productos, $total] = productos_de_coleccion((int) $coleccion['id'], $pagina, $porPagina);
    $base = coleccion_url($coleccion) . '?';
} elseif ($noExiste) {
    $tituloLista = 'No encontramos esta sección';
    $base = '/?';
}
$paginas = max(1, (int) ceil($total / $porPagina));

/* ---------- SEO ---------- */
if ($sec) {
    $descripcion = $sec['descripcion'] ?? (count($cats) === 1
        ? CATEGORIAS[$cats[0]]['descripcion']
        : $sec['nombre'] . ' de Punto Bonito' . en_ciudad() . ': ' . implode(', ', array_map(fn ($c) => mb_strtolower(CATEGORIAS[$c]['nombre']), $cats)) . '. Aparta o compra por WhatsApp.');
    $titulo = $sec['nombre'] . en_ciudad() . ' · pide por WhatsApp | Punto Bonito';
    $canonical = seccion_url($seccionActual) . ($pagina > 1 ? '?pagina=' . $pagina : '');
} elseif ($coleccion) {
    $descripcion = $coleccion['descripcion'] !== '' ? $coleccion['descripcion']
        : $coleccion['nombre'] . ': tazas, bolsos, termos y más detalles bonitos de Punto Bonito' . en_ciudad() . '. Aparta o compra por WhatsApp.';
    $titulo = $coleccion['nombre'] . en_ciudad() . ' · pide por WhatsApp | Punto Bonito';
    $canonical = coleccion_url($coleccion) . ($pagina > 1 ? '?pagina=' . $pagina : '');
    if (($fotoCol = coleccion_foto($coleccion, false)) !== null) {
        $og_imagen = url($fotoCol);
    }
} else {
    $titulo = $listado ? $tituloLista . ' | Punto Bonito' : 'Punto Bonito | Bolsos, libros, tazas, termos y accesorios' . en_ciudad();
    $descripcion = 'Tienda de bolsos, libros, separadores, tazas, termos, plumas, perfumes, kits festivos, llaveros, monederos, carteras y cosmetiqueras' . en_ciudad() . '. Mira las fotos y aparta o compra por WhatsApp.';
    $canonical = '/';
}
// Las búsquedas no se indexan; una sección todavía vacía tampoco (Google la tomaría como página sin contenido).
$noindex = $q !== '' || $noExiste || (($sec || $coleccion) && $total === 0);
if ($listado) {
    $jsonld = [jsonld_tienda()];
    if ($coleccion) {
        $jsonld[] = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Inicio', 'item' => url('/')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => $coleccion['nombre'], 'item' => url(coleccion_url($coleccion))],
            ],
        ];
    }
    if ($sec) {
        $jsonld[] = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Inicio', 'item' => url('/')],
                ...($padre ? [['@type' => 'ListItem', 'position' => 2, 'name' => SECCIONES[$padre]['nombre'], 'item' => url(seccion_url($padre))]] : []),
                ['@type' => 'ListItem', 'position' => $padre ? 3 : 2, 'name' => $sec['nombre'], 'item' => url(seccion_url($seccionActual))],
            ],
        ];
    }
    if ($productos) {
        $jsonld[] = jsonld_lista($productos, $sec['nombre'] ?? $coleccion['nombre'] ?? 'Resultados de búsqueda');
    }
} else {
    $jsonld = [jsonld_sitio(), jsonld_tienda()];
}

$wa = fn (string $m) => e(whatsapp_link($m));
$ext = 'target="_blank" rel="noopener"';
$tarjetas = [   // las mismas secciones que la barra del menú
    ['kits-festivos', 'Kits Festivos', 'boni-kits.webp', 'Ver kits'],
    ['bolsos-bonitos', 'Bolsos bonitos', 'boni-bolsos.webp', 'Ver bolsos'],
    ['tocador-bonito', 'Tocador bonito', 'boni-perfumes.webp', 'Ver tocador'],
    ['cafe-bonito', 'Café bonito', 'boni-tazas.webp', 'Ver tazas y termos'],
    ['letras-bonitas', 'Letras bonitas', 'boni-libros.webp', 'Ver plumas y libros'],
    ['detalles-bonitos', 'Detalles bonitos', 'boni-accesorios.webp', 'Ver detalles'],
];

require APP_DIR . '/vistas/tienda-encabezado.php';
?>

<?php if (!$listado): ?>
<div class="hero">
 <img src="/assets/img/portada/navidad-1735.webp" srcset="/assets/img/portada/navidad-1080.webp 1080w, /assets/img/portada/navidad-1735.webp 1735w" sizes="100vw" width="1735" height="906" alt="Boni con gorro navideño junto a un bolso, una taza, un termo y libros con moño rojo: el regalo más bonito, solo aquí, en Punto Bonito" fetchpriority="high">
</div>
<?php endif; ?>

<main class="wrap">
<?php if (!$listado): ?>
 <h1 class="sr-only">Punto Bonito: bolsos, libros, tazas, termos y accesorios</h1>
 <section class="carr" aria-label="Anuncios">
  <div class="pista" id="pista" tabindex="0">
   <div class="slide s6"><img src="/assets/img/portada/kits-360.webp" srcset="/assets/img/portada/kits-360.webp 360w, /assets/img/portada/kits-640.webp 640w" sizes="(max-width:600px) 46vw, 270px" width="360" height="344" alt="Boni con gorro de Santa cargando regalos navideños"><div><h2>¡Ya contamos con kits navideños!</h2><p>Regalos bonitos, listos para entregar esta Navidad.</p><a class="btn" href="<?= e(seccion_url('kits-festivos')) ?>">Ver kits festivos</a></div></div>
   <div class="slide s5"><img src="/assets/img/portada/envios-360.webp" srcset="/assets/img/portada/envios-360.webp 360w, /assets/img/portada/envios-640.webp 640w" sizes="(max-width:600px) 52vw, 260px" width="360" height="383" alt="Boni en su motoneta entregando un regalo por las calles de Campeche. Ya contamos con envíos a domicilio en Campeche por medio de Mandaditos"><div><h2>¡Envíos a domicilio!</h2><p>Ya te llevamos tu pedido en Campeche por medio de Mandaditos.</p><a class="btn" href="<?= $wa('¡Hola, Punto Bonito! 🛵 Quiero un envío a domicilio con Mandaditos.') ?>" <?= $ext ?>>Pedir envío</a></div></div>
   <div class="slide s1"><div><h2>¡Llegaron bolsos nuevos!</h2><p>Colores de temporada para estrenar este mes.</p></div><a class="btn" href="<?= e(seccion_url('bolsos-bonitos')) ?>">Ver bolsos</a></div>
   <div class="slide s2"><div><h2>Aparta tu favorito</h2><p>Escríbenos y te lo guardamos mientras lo liquidas.</p></div><a class="btn" href="<?= $wa('¡Hola, Punto Bonito! 💖 Quiero apartar un producto.') ?>" <?= $ext ?>>Quiero apartar</a></div>
   <div class="slide s3"><div><h2>Regalos para Navidad</h2><p>Tazas, termos y llaveros listos para regalar.</p></div><a class="btn" href="<?= e(seccion_url('cafe-bonito')) ?>">Ver ideas</a></div>
   <div class="slide s4"><div><h2>Novedades cada semana</h2><p>Síguenos para enterarte primero de lo que llega.</p></div><a class="btn" href="/enlaces">Ver redes</a></div>
  </div>
  <button class="nav-c prev" id="prev" aria-label="Anuncio anterior"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="m15 6-6 6 6 6"/></svg></button>
  <button class="nav-c next" id="next" aria-label="Siguiente anuncio"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="m9 6 6 6-6 6"/></svg></button>
  <div class="puntos" id="puntos"></div>
 </section>

 <section class="politicas" aria-label="Antes de comprar">
  <div><b>🛵 Envíos en Campeche</b><span>Con Mandaditos. El costo depende de la distancia: <a href="<?= $wa('¡Hola, Punto Bonito! 🛵 Quiero cotizar un envío con Mandaditos.') ?>" <?= $ext ?>>te lo cotizamos</a>.</span></div>
  <div><b>💖 Aparta tu favorito</b><span>Te lo guardamos mientras lo liquidas.</span></div>
  <div><b>💳 Formas de pago</b><span><?= mp_configurado() ? 'En línea con tarjeta (Mercado Pago), o pregúntanos por WhatsApp.' : 'Pregúntanos por WhatsApp y te damos los datos.' ?></span></div>
  <div><b>🕐 Horario</b><span><?= e(horario_legible()) ?>.</span></div>
 </section>

 <section class="secc">
  <h2>Descubre nuestras secciones</h2>
  <div class="tarjetas">
   <?php foreach ($tarjetas as $i => [$s, $nombre, $img, $boton]): ?>
   <a class="tj <?= $s === 'kits-festivos' ? 'tk' : 't' . $i ?>" href="<?= e(seccion_url($s)) ?>"><img src="/assets/img/portada/<?= $img ?>" alt="" loading="lazy"><div><b><?= e($nombre) ?></b><span><?= $boton ?></span></div></a>
   <?php endforeach; ?>
  </div>
 </section>
 <?php $colPortada = array_filter(colecciones(true), fn ($c) => $c['n'] > 0); if ($colPortada): ?>
 <section class="secc colecciones">
  <h2>Colecciones especiales</h2>
  <div class="tarjetas">
   <?php $i = 0; foreach ($colPortada as $col): $foto = coleccion_foto($col); ?>
   <a class="tj tc<?= $i++ % 6 ?>" href="<?= e(coleccion_url($col)) ?>"><?php if ($foto): ?><img src="<?= e($foto) ?>" alt="" loading="lazy"><?php else: ?><i class="tj-icono" aria-hidden="true"><?= e($col['icono'] !== '' ? $col['icono'] : '✨') ?></i><?php endif; ?><div><b><?= e($col['nombre']) ?></b><span>Ver colección</span></div></a>
   <?php endforeach; ?>
  </div>
 </section>
 <?php endif; ?>
<?php else: ?>
 <section class="lista">
  <p class="migas"><a href="/">Inicio</a> › <?php if ($padre): ?><a href="<?= e(seccion_url($padre)) ?>"><?= e(SECCIONES[$padre]['nombre']) ?></a> › <?php endif; ?><?= e($tituloLista) ?></p>
  <h1><?= e($tituloLista) ?></h1>
  <?php if ($coleccion && $coleccion['descripcion'] !== ''): ?><p class="col-desc"><?= e($coleccion['descripcion']) ?></p><?php endif; ?>
  <?php if ($hijas && $q === ''): ?>
  <p class="ver-solo">Ver solo: <?php foreach ($hijas as $h): ?><a class="chip" href="<?= e(seccion_url($h)) ?>"><?= e(CATEGORIAS[SECCIONES[$h]['cats'][0]]['icono'] . ' ' . SECCIONES[$h]['nombre']) ?></a> <?php endforeach; ?></p>
  <?php endif; ?>
  <?php if ($sugerida !== null): ?>
  <p class="quizas">Quizás buscabas <strong><?= e($sugerida) ?></strong>, así que te mostramos eso. <a href="/?<?= e(http_build_query(['q' => $q, 'q2' => 1])) ?>">Buscar “<?= e($q) ?>” como lo escribiste</a></p>
  <?php endif; ?>
  <?php if (!$noExiste): ?><p class="cuenta"><?= $total === 1 ? '1 producto' : $total . ' productos' ?></p><?php endif; ?>
  <?php if ($productos): ?>
  <div class="prods">
   <?php $nivelTitulo = 2; foreach ($productos as $p) { require APP_DIR . '/vistas/tienda-tarjeta.php'; } ?>
  </div>
  <?php if ($paginas > 1): ?>
  <nav class="pager" aria-label="Páginas">
   <?php if ($pagina > 1): ?><a class="flecha-p" rel="prev" href="<?= e($base . 'pagina=' . ($pagina - 1)) ?>" aria-label="Página anterior">←</a><?php endif; ?>
   <?php $antes = 0; for ($i = 1; $i <= $paginas; $i++):
       if ($i !== 1 && $i !== $paginas && abs($i - $pagina) > 1) { if ($antes !== -1) { echo '<span class="puntitos">…</span>'; $antes = -1; } continue; }
       $antes = $i; ?>
     <?php if ($i === $pagina): ?><span class="actual" aria-current="page"><?= $i ?></span><?php else: ?><a href="<?= e($base . 'pagina=' . $i) ?>"><?= $i ?></a><?php endif; ?>
   <?php endfor; ?>
   <?php if ($pagina < $paginas): ?><a class="flecha-p" rel="next" href="<?= e($base . 'pagina=' . ($pagina + 1)) ?>" aria-label="Página siguiente">→</a><?php endif; ?>
  </nav>
  <?php endif; ?>
  <?php elseif ($q !== ''): ?>
  <div class="vacio"><strong>No encontramos “<?= e($q) ?>”</strong><p>Prueba con otra palabra o pregúntanos por WhatsApp y te mandamos fotos.</p><a class="btn" href="<?= $wa('¡Hola, Punto Bonito! 👋 Busco: ' . $q) ?>" <?= $ext ?>>Preguntar por WhatsApp</a></div>
  <?php elseif ($noExiste): ?>
  <div class="vacio"><strong>Esta sección no existe</strong><p>Puede que el enlace esté mal escrito. Elige una sección del menú.</p><a class="btn" href="/">Ir al inicio</a></div>
  <?php else: ?>
  <div class="vacio"><strong>Muy pronto</strong><p>Estamos preparando las fotos de esta sección. ¡Escríbenos y pregunta qué hay!</p><a class="btn" href="<?= $wa('¡Hola, Punto Bonito! 👋 ¿Qué tienen en ' . mb_strtolower($tituloLista) . '?') ?>" <?= $ext ?>>Preguntar por WhatsApp</a></div>
  <?php endif; ?>
 </section>
<?php endif; ?>

<?php require APP_DIR . '/vistas/tienda-pie.php';
