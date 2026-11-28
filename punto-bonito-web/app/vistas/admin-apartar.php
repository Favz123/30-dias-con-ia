<?php
/**
 * Panel: apartar pieza por pieza (para productos con varias piezas).
 * Variables: $p (producto), $aqui o $volverAqui (a dónde regresar).
 */
$regreso = $volverAqui ?? $aqui;
?>
<form class="apartar-row" method="post" action="/admin/accion.php">
  <?= csrf_campo() ?>
  <input type="hidden" name="id" value="<?= $p['id'] ?>">
  <input type="hidden" name="volver" value="<?= e($regreso) ?>">
  <button class="btn" name="accion" value="apartar_uno"<?= piezas_libres($p) < 1 ? ' disabled' : '' ?>>💖 Apartar 1</button>
  <span><?= $p['apartadas'] ? e(texto_apartadas($p['apartadas'])) : 'Ninguna apartada' ?></span>
  <button class="btn" name="accion" value="liberar_uno"<?= $p['apartadas'] < 1 ? ' disabled' : '' ?>>↩ Liberar 1</button>
  <?php if ($p['apartadas'] > 0): ?>
    <button class="btn pagada" name="accion" value="pagar_apartada">🎉 Pagó 1 apartada (vendida)</button>
  <?php endif; ?>
</form>
