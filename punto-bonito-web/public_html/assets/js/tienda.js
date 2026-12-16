/* Tienda: menú Accesorios, carrusel de anuncios, compartir y "¿Cuántas piezas?". */
{
// Menús desplegables (Bolsos bonitos, Tocador bonito, Café bonito…): se abre uno a la vez.
const desps=[...document.querySelectorAll('.menu .desp')];
const setDesp=(d,v)=>{d.classList.toggle('abierto',v);d.querySelector('button').setAttribute('aria-expanded',v)};
desps.forEach(d=>{
 d.querySelector('button').addEventListener('click',e=>{e.stopPropagation();const v=!d.classList.contains('abierto');desps.forEach(o=>setDesp(o,false));setDesp(d,v)});
 if(matchMedia('(hover:hover)').matches){d.addEventListener('mouseenter',()=>setDesp(d,true));d.addEventListener('mouseleave',()=>setDesp(d,false))}
});
document.addEventListener('click',e=>{desps.forEach(d=>{if(!d.contains(e.target))setDesp(d,false)})});
document.addEventListener('keydown',e=>{if(e.key==='Escape')desps.forEach(d=>setDesp(d,false))});

const pista=document.getElementById('pista');
if(pista){
const slides=[...pista.children],puntos=document.getElementById('puntos');
puntos.innerHTML=slides.map((_,i)=>`<button aria-label="Anuncio ${i+1}"></button>`).join('');
const dots=[...puntos.children];let idx=0;
const ir=i=>{idx=(i+slides.length)%slides.length;pista.scrollTo({left:slides[idx].offsetLeft-pista.offsetLeft})};
const marcar=()=>{idx=Math.round(pista.scrollLeft/pista.clientWidth);dots.forEach((d,i)=>d.setAttribute('aria-current',i===idx))};
pista.addEventListener('scroll',()=>requestAnimationFrame(marcar));marcar();
dots.forEach((d,i)=>d.addEventListener('click',()=>{ir(i);reiniciar()}));
document.getElementById('prev').addEventListener('click',()=>{ir(idx-1);reiniciar()});
document.getElementById('next').addEventListener('click',()=>{ir(idx+1);reiniciar()});
pista.addEventListener('keydown',e=>{if(e.key==='ArrowRight'){e.preventDefault();ir(idx+1);reiniciar()}if(e.key==='ArrowLeft'){e.preventDefault();ir(idx-1);reiniciar()}});
const quieto=matchMedia('(prefers-reduced-motion:reduce)').matches;let timer;
const reiniciar=()=>{clearInterval(timer);if(!quieto)timer=setInterval(()=>ir(idx+1),5000)};
const carr=pista.parentElement;carr.addEventListener('mouseenter',()=>clearInterval(timer));carr.addEventListener('mouseleave',reiniciar);
reiniciar();
}
}

// Botón "Compartir": usa el menú de compartir del celular o copia el enlace.
document.querySelectorAll('[data-compartir]').forEach(btn=>{
 btn.addEventListener('click',()=>{
  const url=btn.dataset.url,titulo=btn.dataset.titulo;
  if(navigator.share){navigator.share({title:titulo+' · Punto Bonito',url}).catch(()=>{});return}
  if(navigator.clipboard){navigator.clipboard.writeText(url).then(()=>{const antes=btn.textContent;btn.textContent='✅ ¡Enlace copiado!';setTimeout(()=>{btn.textContent=antes},2200)})}
 });
});

// Ficha del producto: "¿Cuántas piezas?" cambia el mensaje de WhatsApp y el pago en línea.
{
const sel=document.querySelector('[data-piezas]');
if(sel){
 const marca=encodeURIComponent('{piezas}');
 const actualizar=()=>{
  const n=parseInt(sel.value,10)||1;
  const texto=encodeURIComponent(n>1?' '+n+' piezas* de':'*');
  document.querySelectorAll('[data-plantilla]').forEach(a=>{a.href=a.dataset.plantilla.split(marca).join(texto)});
  document.querySelectorAll('[data-pagar]').forEach(a=>{const u=new URL(a.href,location.href);u.searchParams.set('n',n);a.href=u.pathname+u.search});
 };
 sel.addEventListener('change',actualizar);actualizar();
}
}

// Carrito: se guarda en este navegador como "BOL-0001*2,TAZ-0003*1".
{
const CLAVE='pb_carrito';
const leer=()=>{const o={};(localStorage.getItem(CLAVE)||'').split(',').forEach(p=>{const m=/^([A-Za-z]{1,3}-\d{1,6})\*(\d{1,2})$/.exec(p);if(m)o[m[1].toUpperCase()]=+m[2]});return o};
const texto=o=>Object.entries(o).map(([c,n])=>c+'*'+n).join(',');
const guardar=o=>{localStorage.setItem(CLAVE,texto(o));pintar()};
const pintar=()=>{const n=Object.values(leer()).reduce((a,b)=>a+b,0);document.querySelectorAll('[data-cuenta-carrito]').forEach(s=>{s.textContent=n;s.hidden=n===0})};
const irCarrito=()=>{location.href='/carrito.php?c='+encodeURIComponent(texto(leer()))};
document.querySelectorAll('[data-ir-carrito]').forEach(a=>a.addEventListener('click',e=>{e.preventDefault();irCarrito()}));
document.querySelectorAll('[data-agregar]').forEach(b=>b.addEventListener('click',()=>{
 const o=leer(),c=b.dataset.agregar,max=+b.dataset.max||1;
 let n=1;if(b.hasAttribute('data-con-piezas')){const s=document.querySelector('[data-piezas]');if(s)n=+s.value||1}
 o[c]=Math.min(max,(o[c]||0)+n);guardar(o);
 const antes=b.textContent;b.textContent='✅ ¡Agregado! Ver carrito';b.classList.add('listo');
 b.onclick=()=>irCarrito();setTimeout(()=>{b.textContent=antes;b.classList.remove('listo');b.onclick=null},4000);
}));
const pag=document.querySelector('[data-pagina-carrito]');
if(pag){
 const q=new URLSearchParams(location.search);
 if(!q.has('c')&&Object.keys(leer()).length){irCarrito()}
 else if(q.has('c')){localStorage.setItem(CLAVE,pag.dataset.texto||'')}   // el servidor ya quitó lo agotado
 document.querySelectorAll('[data-cant]').forEach(s=>s.addEventListener('change',()=>{const o=leer();o[s.dataset.cant]=+s.value;guardar(o);irCarrito()}));
 document.querySelectorAll('[data-quitar]').forEach(b=>b.addEventListener('click',()=>{const o=leer();delete o[b.dataset.quitar];guardar(o);irCarrito()}));
}
if(document.querySelector('[data-vaciar-carrito]'))localStorage.removeItem(CLAVE);
pintar();
}
