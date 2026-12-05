/* Nieve navideña: copos ligeros sobre la página. No tapa clics (pointer-events:none),
   se pausa con la pestaña oculta y no corre si la persona pidió menos movimiento.
   Se enciende o apaga en Panel → Ajustes → Nieve navideña. */
(function () {
  if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  var c = document.createElement('canvas');
  c.setAttribute('aria-hidden', 'true');
  c.style.cssText = 'position:fixed;inset:0;width:100%;height:100%;pointer-events:none;z-index:50';
  document.body.appendChild(c);
  var x = c.getContext('2d'), w, h, copos = [], dpr = Math.min(devicePixelRatio || 1, 2);
  function medir() {
    w = innerWidth; h = innerHeight;
    c.width = w * dpr; c.height = h * dpr; x.setTransform(dpr, 0, 0, dpr, 0, 0);
    var n = Math.round(Math.min(70, Math.max(25, w / 18)));
    while (copos.length < n) copos.push(nuevo(true));
    copos.length = n;
  }
  function nuevo(inicio) {
    return { x: Math.random() * w, y: inicio ? Math.random() * h : -10, r: 1.6 + Math.random() * 3,
             v: 0.35 + Math.random() * 0.9, f: Math.random() * 6.28, a: 0.55 + Math.random() * 0.4 };
  }
  var antes = 0;
  function paso(t) {
    var dt = Math.min(3, (t - antes) / 16.7 || 1); antes = t;
    x.clearRect(0, 0, w, h);
    for (var i = 0; i < copos.length; i++) {
      var p = copos[i];
      p.y += p.v * dt; p.f += 0.012 * dt; p.x += Math.sin(p.f) * 0.4 * dt;
      if (p.y > h + 10) copos[i] = p = nuevo(false);
      x.beginPath(); x.arc(p.x, p.y, p.r, 0, 6.28);
      x.fillStyle = 'rgba(255,255,255,' + p.a + ')';
      x.shadowColor = 'rgba(160,120,200,.55)'; x.shadowBlur = 3;
      x.fill();
    }
    if (!document.hidden) requestAnimationFrame(paso);
  }
  addEventListener('resize', medir);
  document.addEventListener('visibilitychange', function () { if (!document.hidden) { antes = performance.now(); requestAnimationFrame(paso); } });
  medir(); requestAnimationFrame(paso);
})();
