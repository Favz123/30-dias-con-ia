/* Efectos de temporada: nieve, corazones, burbujas, tréboles, confeti, hojas, calabazas,
   ajolotes y confeti dorado. Uno a la vez, se elige en Panel → Ajustes → Efecto de temporada.
   Canvas fijo que no tapa clics (pointer-events:none), se pausa con la pestaña oculta
   y no corre si la persona pidió menos movimiento. */
(function () {
  var tipo = (document.currentScript && document.currentScript.dataset.efecto) || 'nieve';
  if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  var c = document.createElement('canvas');
  c.setAttribute('aria-hidden', 'true');
  c.style.cssText = 'position:fixed;inset:0;width:100%;height:100%;pointer-events:none;z-index:50';
  document.body.appendChild(c);
  var x = c.getContext('2d'), w, h, dpr = Math.min(devicePixelRatio || 1, 2), ps = [];
  var R = Math.random, TAU = Math.PI * 2;
  function al(a, b) { return a + R() * (b - a); }
  function de(lista) { return lista[Math.floor(R() * lista.length)]; }

  /* Dibujos pequeños que se preparan una vez (más rápido que dibujar cada cuadro). */
  function sprite(tam, dibujar) {
    var s = document.createElement('canvas'); s.width = s.height = tam * dpr;
    var g = s.getContext('2d'); g.scale(dpr, dpr); dibujar(g, tam); return s;
  }
  function emoji(e, tam) {
    return sprite(tam, function (g, t) {
      g.font = Math.round(t * 0.82) + 'px "Apple Color Emoji","Segoe UI Emoji","Noto Color Emoji",sans-serif';
      g.textAlign = 'center'; g.textBaseline = 'middle'; g.fillText(e, t / 2, t / 2 + t * 0.05);
    });
  }
  function ajolote(tam) {
    return sprite(tam, function (g, t) {
      var k = t / 40; g.scale(k, k); g.lineCap = 'round';
      g.strokeStyle = '#e0287d'; g.lineWidth = 3.2;           // branquias
      [[-1, 0], [1, 0]].forEach(function (l) {
        var s = l[0];
        [[-.5, -8], [0, -10], [.5, -6]].forEach(function (b) {
          g.beginPath(); g.moveTo(20 + s * 9, 19 + b[0] * 6); g.lineTo(20 + s * 18, 19 + b[1] + b[0] * 8); g.stroke();
        });
      });
      g.fillStyle = '#ffc2dc'; g.beginPath(); g.ellipse(20, 22, 12, 10, 0, 0, TAU); g.fill();   // cabeza
      g.strokeStyle = '#f472b6'; g.lineWidth = 1.5; g.stroke();
      g.fillStyle = '#3a0c20'; g.beginPath(); g.arc(15, 21, 1.8, 0, TAU); g.arc(25, 21, 1.8, 0, TAU); g.fill();
      g.fillStyle = '#ff8fb8'; g.beginPath(); g.arc(12.5, 25, 2, 0, TAU); g.arc(27.5, 25, 2, 0, TAU); g.fill();
      g.strokeStyle = '#3a0c20'; g.lineWidth = 1.3; g.beginPath(); g.arc(20, 24.5, 2.6, .3, Math.PI - .3); g.stroke();
    });
  }

  var colores = ['#e0287d', '#f5b82e', '#1b7fc4', '#1fa855', '#6b2fa0', '#f0782a', '#ff6fae'];
  var dorados = ['#f5c542', '#e6a817', '#ffd96a', '#c99a1e', '#fff1b0'];
  var conf = {
    nieve:     { n: 70, v: [.35, 1.25], r: [1.6, 4.6] },
    corazones: { n: 26, v: [.5, 1.2], r: [16, 30], img: ['💖', '💗', '💕', '❤️', '💜'] },
    treboles:  { n: 26, v: [.5, 1.2], r: [16, 30], img: ['☘️', '🍀'] },
    hojas:     { n: 24, v: [.6, 1.3], r: [18, 32], img: ['🍂', '🍁', '🍃'] },
    calabazas: { n: 18, v: [.5, 1.1], r: [20, 34], img: ['🎃'] },
    ajolotes:  { n: 18, v: [.5, 1.1], r: [24, 38], ajolote: true },
    burbujas:  { n: 30, v: [.4, 1.1], r: [6, 20], sube: true },
    confeti:   { n: 80, v: [1, 2.2], r: [4, 9], pal: colores },
    dorado:    { n: 80, v: [1, 2.2], r: [4, 9], pal: dorados }
  }[tipo];
  if (!conf) return;
  var hojas = {};
  function hoja(e, t) { var k = e + t; return hojas[k] || (hojas[k] = conf.ajolote ? ajolote(t) : emoji(e, t)); }

  function nuevo(inicio) {
    var p = { x: R() * w, r: al(conf.r[0], conf.r[1]), v: al(conf.v[0], conf.v[1]), f: R() * TAU,
              giro: al(-.03, .03), ang: R() * TAU, a: al(.6, .95) };
    p.y = inicio ? R() * h : (conf.sube ? h + p.r * 2 : -p.r * 2);
    if (conf.img || conf.ajolote) { p.r = Math.round(p.r / 4) * 4; p.img = hoja(conf.img ? de(conf.img) : 'a', p.r); }
    if (conf.pal) { p.col = de(conf.pal); p.ancho = p.r * al(.4, .7); }
    if (conf.sube) p.col = de(colores);
    return p;
  }
  function medir() {
    w = innerWidth; h = innerHeight;
    c.width = w * dpr; c.height = h * dpr; x.setTransform(dpr, 0, 0, dpr, 0, 0);
    var n = Math.round(conf.n * Math.min(1, Math.max(.45, w / 1300)));
    while (ps.length < n) ps.push(nuevo(true));
    ps.length = n;
  }
  function pintar(p) {
    if (tipo === 'nieve') {
      x.beginPath(); x.arc(p.x, p.y, p.r, 0, TAU); x.fillStyle = 'rgba(255,255,255,' + p.a + ')'; x.fill();
    } else if (p.img) {
      x.save(); x.translate(p.x, p.y); x.rotate(Math.sin(p.ang) * .5); x.globalAlpha = p.a;
      x.drawImage(p.img, -p.r / 2, -p.r / 2, p.r, p.r); x.restore();
    } else if (conf.sube) {
      x.globalAlpha = .55; x.beginPath(); x.arc(p.x, p.y, p.r, 0, TAU);
      x.fillStyle = p.col + '33'; x.fill(); x.strokeStyle = p.col; x.lineWidth = 1.5; x.stroke();
      x.fillStyle = '#fff'; x.globalAlpha = .8; x.beginPath(); x.arc(p.x - p.r * .35, p.y - p.r * .35, p.r * .22, 0, TAU); x.fill();
      x.globalAlpha = 1;
    } else {                                     // confeti: tira que gira y "voltea"
      x.save(); x.translate(p.x, p.y); x.rotate(p.ang); x.scale(1, Math.cos(p.f * 3));
      x.fillStyle = p.col; x.fillRect(-p.ancho / 2, -p.r / 2, p.ancho, p.r); x.restore();
    }
  }
  var antes = 0;
  function paso(t) {
    var dt = Math.min(3, (t - antes) / 16.7 || 1); antes = t;
    x.clearRect(0, 0, w, h);
    if (tipo === 'nieve') { x.shadowColor = 'rgba(160,120,200,.55)'; x.shadowBlur = 3; }
    for (var i = 0; i < ps.length; i++) {
      var p = ps[i];
      p.f += .012 * dt; p.ang += p.giro * dt * (conf.pal ? 6 : 1);
      p.y += (conf.sube ? -p.v : p.v) * dt; p.x += Math.sin(p.f) * (conf.img ? .8 : .4) * dt;
      if (p.y > h + p.r * 2 + 10 || p.y < -p.r * 2 - 10) ps[i] = p = nuevo(false);
      pintar(p);
    }
    x.shadowBlur = 0;
    if (!document.hidden) requestAnimationFrame(paso);
  }
  addEventListener('resize', medir);
  document.addEventListener('visibilitychange', function () { if (!document.hidden) { antes = performance.now(); requestAnimationFrame(paso); } });
  medir(); requestAnimationFrame(paso);
})();
