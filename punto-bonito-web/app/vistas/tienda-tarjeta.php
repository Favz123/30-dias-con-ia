<?php
/**
 * Tarjeta de un producto en los listados.
 * Variables: $p (producto), $nivelTitulo (2 o 3, opcional).
 */
$cp = CATEGORIAS[$p['categoria']];
$h = 'h' . ($nivelTitulo ?? 2);
$waP = fn (string $tipo) => e(whatsapp_link(mensaje_producto($p, $tipo)));
$pagable = mp_configurado() && $p['estado'] === 'disponible' && $p['precio'] !== null && piezas_libres($p) > 0;
?>
   <article class="prod">
    <a class="foto" href="<?= e(producto_url($p)) ?>" tabindex="-1" aria-hidden="true">
     <img src="<?= e(foto_url($p, true)) ?>" width="600" height="600" loading="lazy" decoding="async" alt="<?= e(texto_alt($p)) ?>">
     <span class="tag"><?= e($cp['singular']) ?></span>
     <?php if (es_nuevo($p)): ?><span class="tag nuevo">Nuevo</span><?php endif; ?>
     <?php if ($p['estado'] !== 'disponible'): ?><span class="cinta"><?= e(ESTADOS_TIENDA[$p['estado']]) ?></span><?php endif; ?>
    </a>
    <div class="cuerpo">
     <<?= $h ?> class="nom"><a href="<?= e(producto_url($p)) ?>"><?= e($p['nombre']) ?></a></<?= $h ?>>
     <span class="precio"><?= $p['precio'] !== null ? e(precio($p['precio'])) : 'Precio por WhatsApp' ?></span>
     <span class="cod"><?= e($p['codigo']) ?></span>
     <div class="acc">
     <?php if ($p['estado'] === 'disponible'): ?>
      <a class="c" href="<?= $waP('comprar') ?>" target="_blank" rel="noopener">Comprar</a>
      <a class="a" href="<?= $waP('apartar') ?>" target="_blank" rel="noopener">Apartar</a>
      <a class="i" href="<?= $waP('info') ?>" target="_blank" rel="noopener">Más info</a>
      <?php if (carrito_visible() && piezas_libres($p) > 0): ?><button type="button" class="k" data-agregar="<?= e($p['codigo']) ?>" data-max="<?= min(10, piezas_libres($p)) ?>">🛒 Agregar al carrito</button><?php endif; ?>
      <?php if ($pagable): ?><a class="p" href="/pagar.php?c=<?= e(rawurlencode($p['codigo'])) ?>" rel="nofollow">💳 Pagar en línea</a><?php endif; ?>
     <?php elseif ($p['estado'] === 'apartado'): ?>
      <span class="off">Apartado</span>
      <a class="i" style="grid-column:1/-1" href="<?= $waP('info') ?>" target="_blank" rel="noopener">¿Tienen otro igual?</a>
     <?php else: ?>
      <span class="off">¡Se agotó!</span>
     <?php endif; ?>
     </div>
    </div>
   </article>
