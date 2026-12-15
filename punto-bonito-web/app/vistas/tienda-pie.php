<?php
/** Cierre de la tienda: bloques de WhatsApp y redes, </main>, pie con la dirección y los scripts. */
$ext = 'target="_blank" rel="noopener"';
$iconosRedes = [
    'tiktok'    => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M16.6 3c.3 2.2 1.6 3.6 3.9 3.8v3.1a7 7 0 0 1-3.9-1.2v6.1a5.6 5.6 0 1 1-5.6-5.6c.3 0 .6 0 .9.1v3.2a2.5 2.5 0 1 0 1.6 2.3V3z"/></svg>',
    'facebook'  => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M13.5 21v-7.5h2.6l.4-3h-3V8.6c0-.9.3-1.5 1.5-1.5h1.6V4.4c-.3 0-1.2-.1-2.3-.1-2.3 0-3.9 1.4-3.9 4v2.2H7.8v3h2.6V21z"/></svg>',
    'instagram' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor"/></svg>',
];
$nombresRedes = ['tiktok' => 'TikTok', 'facebook' => 'Facebook', 'instagram' => 'Instagram'];
$clasesRedes = ['tiktok' => 'b-tt', 'facebook' => 'b-fb', 'instagram' => 'b-ig'];
?>
 <div class="wa"><p>¿Viste algo que te gustó? Apártalo o cómpralo por WhatsApp.</p><a class="btn" href="<?= e(whatsapp_link('¡Hola, Punto Bonito! 👋 Vi su catálogo en línea y tengo una duda.')) ?>" <?= $ext ?>>Escribir por WhatsApp</a></div>
 <div class="redes"><p>¿Te quedaste con ganas de cosas bonitas? Visita nuestras redes.</p><div class="botones">
  <?php foreach (TIENDA_REDES as $red => $liga): ?>
  <a class="btn <?= $clasesRedes[$red] ?>" href="<?= e($liga) ?>" <?= $ext ?>><?= $iconosRedes[$red] . $nombresRedes[$red] ?></a>
  <?php endforeach; ?>
 </div></div>
</main>

<footer>
 <div class="pie-ubica">
  <p><strong>Visítanos en la tienda</strong><br><?= e(TIENDA_DIRECCION) ?>, <?= e(TIENDA_COLONIA) ?>, C.P. <?= e(TIENDA_CP) ?>, San Francisco de Campeche<br><span><?= e(TIENDA_REFERENCIAS) ?></span></p>
  <p class="pie-horario"><strong>Horario</strong><br><?= e(horario_legible()) ?><br><span>Domingo cerrado</span></p>
  <a class="btn b-ubi" href="<?= e(TIENDA_UBICACION) ?>" <?= $ext ?>><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a7 7 0 0 0-7 7c0 5.2 7 13 7 13s7-7.8 7-13a7 7 0 0 0-7-7Zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5Z"/></svg>Ver ubicación en el mapa</a>
 </div>
 <div class="pie-redes">
  <?php foreach (TIENDA_REDES as $red => $liga): ?>
  <a href="<?= e($liga) ?>" <?= $ext ?> aria-label="<?= $nombresRedes[$red] ?>"><?= $iconosRedes[$red] ?></a>
  <?php endforeach; ?>
 </div>
 <p class="pie-wa">WhatsApp: <a href="<?= e(whatsapp_link('¡Hola, Punto Bonito! 👋')) ?>" <?= $ext ?>><?= e(telefono_legible()) ?></a></p>
 © <?= date('Y') ?> Punto Bonito · Sitio por <a href="https://favzstudio.com" <?= $ext ?>>favzstudio.com</a>
</footer>
<script src="/assets/js/tienda.js<?= $v ?? '' ?>" defer></script>
<?php if ($efecto = efecto_actual()): ?><script src="/assets/js/efectos.js<?= $v ?? '' ?>" data-efecto="<?= e($efecto) ?>" defer></script><?php endif; ?>
</body>
</html>
