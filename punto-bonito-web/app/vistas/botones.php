<?php
/**
 * Botones de WhatsApp de un producto: Comprar, Apartar y Más información.
 * Cada uno abre WhatsApp con un mensaje ya escrito que incluye nombre, código, precio y enlace.
 * Variable: $p (producto).
 */
?>
<?php
// En la ficha del producto, si hay varias piezas libres, la clienta elige cuántas quiere.
$maxPiezas = !empty($elegirPiezas) ? min(10, piezas_libres($p)) : 1;
$plantilla = fn (string $tipo) => $maxPiezas > 1 ? ' data-plantilla="' . e(whatsapp_link(mensaje_producto($p, $tipo, 0))) . '"' : '';
?>
<?php if ($p['estado'] === 'disponible'): ?>
  <?php if ($maxPiezas > 1): ?>
    <label class="piezas">¿Cuántas piezas?
      <select data-piezas>
        <?php for ($i = 1; $i <= $maxPiezas; $i++): ?><option value="<?= $i ?>"><?= $i ?></option><?php endfor; ?>
      </select>
    </label>
  <?php endif; ?>
  <div class="acciones">
    <a class="btn btn-wa" href="<?= e(whatsapp_link(mensaje_producto($p, 'comprar'))) ?>"<?= $plantilla('comprar') ?> target="_blank" rel="noopener">
      <svg class="ico" aria-hidden="true"><use href="#i-wa"/></svg> Comprar
    </a>
    <a class="btn btn-apartar" href="<?= e(whatsapp_link(mensaje_producto($p, 'apartar'))) ?>"<?= $plantilla('apartar') ?> target="_blank" rel="noopener">💖 Apartar</a>
    <a class="btn btn-info" href="<?= e(whatsapp_link(mensaje_producto($p, 'info'))) ?>" target="_blank" rel="noopener">💬 Más info</a>
  </div>
<?php elseif ($p['estado'] === 'apartado'): ?>
  <div class="acciones">
    <span class="btn btn-off" aria-disabled="true" style="grid-column:1/-1">Apartado por alguien más</span>
    <a class="btn btn-info" style="grid-column:1/-1" href="<?= e(whatsapp_link(mensaje_producto($p, 'info'))) ?>" target="_blank" rel="noopener">💬 ¿Tienen otro igual?</a>
  </div>
<?php else: ?>
  <span class="btn btn-off" aria-disabled="true">¡Se agotó!</span>
<?php endif; ?>
