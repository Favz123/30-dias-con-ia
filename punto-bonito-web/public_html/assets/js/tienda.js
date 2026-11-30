/* Tienda: menú Accesorios, carrusel de anuncios, compartir y "¿Cuántas piezas?". */
{
const acc=document.getElementById('acc'),btn=acc.querySelector('button');
const setAcc=v=>{acc.classList.toggle('abierto',v);btn.setAttribute('aria-expanded',v)};
btn.addEventListener('click',e=>{e.stopPropagation();setAcc(!acc.classList.contains('abierto'))});
if(matchMedia('(hover:hover)').matches){acc.addEventListener('mouseenter',()=>setAcc(true));acc.addEventListener('mouseleave',()=>setAcc(false))}
document.addEventListener('click',e=>{if(!acc.contains(e.target))setAcc(false)});
document.addEventListener('keydown',e=>{if(e.key==='Escape')setAcc(false)});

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
