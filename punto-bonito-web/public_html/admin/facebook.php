<?php
declare(strict_types=1);
// app/ va junto a public_html; si se subió dentro de public_html, también funciona.
require is_file(__DIR__ . '/../../app/bootstrap.php') ? __DIR__ . '/../../app/bootstrap.php' : __DIR__ . '/../app/bootstrap.php';
requiere_login();

/* Catálogo de Facebook e Instagram: la dirección de la hoja de productos y cómo conectarla. */
$ocultas = array_keys(array_diff_key(CATEGORIAS, categorias_activas()));
$filtroOcultas = $ocultas ? " AND categoria NOT IN ('" . implode("','", array_map(fn ($c) => preg_replace('/[^A-Z]/', '', $c), $ocultas)) . "')" : '';
$cuenta = db()->query("SELECT
        SUM(CASE WHEN precio IS NOT NULL AND precio > 0 AND foto <> '' THEN 1 ELSE 0 END) AS entran,
        SUM(CASE WHEN precio IS NULL OR precio = 0 THEN 1 ELSE 0 END) AS sin_precio,
        SUM(CASE WHEN foto = '' THEN 1 ELSE 0 END) AS sin_foto
    FROM productos WHERE estado <> 'vendido'$filtroOcultas")->fetch();
$hoja = url('/catalogo-facebook.csv');

$titulo = 'Catálogo de Facebook';
$volver = '/admin/';
require APP_DIR . '/vistas/admin-encabezado.php';
?>
<section class="panel">
  <h2>🛍️ Tu hoja de productos</h2>
  <p class="hint">Sale sola de tu tienda: cada vez que subes, vendes o apartas algo, la hoja cambia. Hoy lleva <b><?= (int) $cuenta['entran'] === 1 ? '1 producto' : (int) $cuenta['entran'] . ' productos' ?></b>.</p>
  <?php
  $faltan = array_filter([
      (int) $cuenta['sin_precio'] === 1 ? '1 producto sin precio' : ((int) $cuenta['sin_precio'] ? (int) $cuenta['sin_precio'] . ' productos sin precio' : ''),
      (int) $cuenta['sin_foto'] === 1 ? '1 sin foto' : ((int) $cuenta['sin_foto'] ? (int) $cuenta['sin_foto'] . ' sin foto' : ''),
  ]);
  ?>
  <?php if ($faltan): ?>
    <p class="aviso-wa">✏️ Facebook pide foto y precio. No entran: <?= e(implode(' ni ', $faltan)) ?>. Ponles precio o foto en el panel y entran solos.</p>
  <?php endif; ?>
  <label>Dirección de la hoja (para pegar en Facebook)
    <input readonly value="<?= e($hoja) ?>" onclick="this.select()">
  </label>
  <a class="btn primary block" href="/catalogo-facebook.csv?descargar=1">⬇️ Descargar la hoja (CSV)</a>
</section>

<section class="panel">
  <h2>📋 Cómo conectarla (una sola vez)</h2>
  <ol class="hint">
    <li>Entra a <a href="https://business.facebook.com/commerce" target="_blank" rel="noopener">Commerce Manager</a> con la cuenta de la página de Punto Bonito y crea un catálogo de tipo <b>Comercio electrónico</b> (o abre el que ya tengas).</li>
    <li>Ve a <b>Catálogo → Fuentes de datos → Agregar artículos → Fuente de datos (hoja)</b>.</li>
    <li>Elige <b>Usar una URL</b>, pega la dirección de arriba y programa la actualización <b>diaria</b>. Moneda: <b>MXN</b>.</li>
    <li>Así Facebook e Instagram se mantienen al día solos. Si prefieres subirla a mano, usa el botón de descargar y sube el archivo.</li>
  </ol>
  <p class="hint">Lo apartado sale como “agotado” y vuelve solo si lo liberas. Lo vendido sale de la hoja y Facebook lo quita en la siguiente actualización.</p>
</section>
<?php require APP_DIR . '/vistas/admin-pie.php';
