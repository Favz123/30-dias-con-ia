<?php
declare(strict_types=1);
// Google Analytics (GA4) para todas las páginas públicas, también enlaces.html.
// El ID de medición se pega en Panel → Ajustes; si no hay ID, o quien visita tiene abierto el panel, no se carga nada.
require is_file(__DIR__ . '/../app/bootstrap.php') ? __DIR__ . '/../app/bootstrap.php' : __DIR__ . '/app/bootstrap.php';

header('Content-Type: application/javascript; charset=utf-8');
header('X-Robots-Tag: noindex');

if (!ga_activo()) {
    echo "/* Google Analytics apagado */\n";
    return;
}
$id = json_encode(ga_id());
?>
(function () {
  if (window.pbGa) return; window.pbGa = 1;
  var id = <?= $id ?>;
  var s = document.createElement('script');
  s.async = true;
  s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(id);
  document.head.appendChild(s);
  window.dataLayer = window.dataLayer || [];
  function gtag() { dataLayer.push(arguments); }
  window.gtag = gtag;
  gtag('js', new Date());
  gtag('config', id);

  function evento(nombre, datos) {
    datos = datos || {};
    datos.pagina = location.pathname;
    datos.transport_type = 'beacon';
    gtag('event', nombre, datos);
  }
  function texto(el) { return (el.innerText || el.textContent || el.value || '').replace(/\s+/g, ' ').trim().slice(0, 60); }

  // Clics en botones y ligas
  document.addEventListener('click', function (e) {
    var el = e.target.closest ? e.target.closest('a, button') : null;
    if (!el) return;
    var href = el.getAttribute('href') || '';
    if (/^https:\/\/(wa\.me|api\.whatsapp\.com)\//.test(href)) {
      evento('clic_whatsapp', { boton: texto(el) });
    } else if (el.hasAttribute('data-agregar')) {
      evento('agregar_al_carrito', { producto: el.getAttribute('data-agregar') });
    } else if (el.hasAttribute('data-pagar')) {
      evento('clic_pagar_en_linea', { boton: texto(el) });
    } else if (/instagram\.com|facebook\.com|tiktok\.com/.test(href)) {
      evento('clic_redes', { red: href.replace(/^https?:\/\/(www\.)?/, '').split('/')[0] });
    } else if (/share\.google|maps\.|goo\.gl/.test(href)) {
      evento('clic_como_llegar');
    }
  }, true);

  // Formularios de pago (producto y carrito): ¿fue a Mercado Pago o mandó el pedido por WhatsApp?
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (!f.classList || !f.classList.contains('form-pagar')) return;
    var b = e.submitter;
    if (b && b.value === 'whatsapp') {
      evento('clic_whatsapp', { boton: 'Pedido del carrito por WhatsApp' });
    } else if (f.checkValidity()) {
      evento('ir_a_mercado_pago', { desde: /carrito/.test(f.getAttribute('action') || '') ? 'carrito' : 'producto' });
    }
  }, true);

  // Pago aprobado (página de regreso de Mercado Pago): se cuenta una sola vez por número de operación.
  function compra() {
    var m = document.querySelector('[data-ga-compra]');
    if (!m) return;
    var op = m.getAttribute('data-ga-compra');
    try { if (sessionStorage.getItem('pbGa' + op)) return; sessionStorage.setItem('pbGa' + op, '1'); } catch (x) {}
    gtag('event', 'purchase', {
      transaction_id: op,
      value: parseFloat(m.getAttribute('data-ga-monto')) || 0,
      currency: 'MXN',
      items: [{ item_id: m.getAttribute('data-ga-producto') || 'pedido', item_name: m.getAttribute('data-ga-nombre') || 'Pedido' }]
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', compra); else compra();
})();
