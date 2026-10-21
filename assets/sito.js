/* Sito Idealogy: comportamenti comuni a tutte le pagine (menù, menù a cassetto, modulo «Scrivi», invio dei moduli, Esc).
   Le icone sono <svg>: per nasconderle serve l'attributo hidden (la proprietà .hidden esiste solo sugli elementi HTML) */

/* Menù a tendina (Servizi, Contatti): si aprono col clic, uno alla volta, e si chiudono uscendo col mouse */
const tendine=[...document.querySelectorAll('.has-drop')].map(li=>{
  const b=li.querySelector('button'); return {li,b,m:document.getElementById(b.getAttribute('aria-controls'))};
});
function tendina(v,apri){ v.m.hidden=!apri; v.b.setAttribute('aria-expanded',apri); }
tendine.forEach(v=>{
  v.b.addEventListener('click',()=>{ const apri=v.m.hidden; tendine.forEach(w=>tendina(w,false)); tendina(v,apri); });
  v.li.addEventListener('mouseleave',()=>tendina(v,false));
});

/* Menù a cassetto (telefono e tablet) */
const burger=document.getElementById('burger'), menuMob=document.getElementById('menu-mobile');
function mobile(apri){
  menuMob.hidden=!apri;
  burger.setAttribute('aria-expanded',apri);
  burger.setAttribute('aria-label',apri?'Chiudi il menu':'Apri il menu');
  burger.querySelector('.ico-menu').toggleAttribute('hidden',apri);
  burger.querySelector('.ico-chiudi').toggleAttribute('hidden',!apri);
}
burger.addEventListener('click',()=>mobile(menuMob.hidden));
menuMob.querySelector('.mob-cta').addEventListener('click',()=>mobile(false));
menuMob.querySelectorAll('.mob-btn').forEach(b=>{
  const sub=document.getElementById(b.getAttribute('aria-controls'));
  b.addEventListener('click',()=>{ sub.hidden=!sub.hidden; b.setAttribute('aria-expanded',!sub.hidden); });
});

/* Modulo «Scrivi» a comparsa: c'è nelle pagine che lo hanno; in Contatti «Scrivi» porta al modulo della pagina */
const modulo=document.getElementById('contatti'), apriCt=document.getElementById('apri-contatti');
function contatti(apri){
  modulo.hidden=!apri;
  if(apri){ mostraModulo(modulo); mobile(false); document.getElementById('dialogo').focus(); }
  else apriCt.focus();
}
if(modulo){
  apriCt.addEventListener('click',e=>{ e.preventDefault(); contatti(true); });
  modulo.querySelectorAll('[data-chiudi]').forEach(b=>b.addEventListener('click',()=>contatti(false)));
}

/* Moduli di contatto: inviano a invia.php senza cambiare pagina.
   Un modulo senza action (anteprima pubblicata) non invia niente e mostra solo la conferma. */
function mostraModulo(box){ box.querySelector('[data-da-inviare]').hidden=false; box.querySelector('[data-inviato]').hidden=true; }
document.querySelectorAll('form[data-invio]').forEach(f=>{
  const box=f.closest('[data-modulo]'), err=f.querySelector('.form-err'), btn=f.querySelector('[type="submit"]');
  f.addEventListener('submit',async e=>{
    e.preventDefault(); err.hidden=true;
    /* Campi in cui basta compilarne uno (es. email o telefono) */
    const uno=f.querySelector('[data-almeno-uno]');
    if(uno&&![...uno.querySelectorAll('input')].some(i=>i.value.trim())){
      err.textContent='Scrivi almeno uno tra email e telefono.'; err.hidden=false; uno.querySelector('input').focus(); return;
    }
    const testo=btn.textContent; btn.disabled=true; btn.textContent='Invio in corso…';
    try{
      if(f.getAttribute('action')){
        const r=await fetch(f.action,{method:'POST',body:new FormData(f),headers:{Accept:'application/json'}});
        const esito=await r.json().catch(()=>({}));
        if(!r.ok||!esito.ok) throw new Error(esito.errore||'Il messaggio non è partito.');
      }
      f.reset();
      box.querySelector('[data-da-inviare]').hidden=true;
      const fatto=box.querySelector('[data-inviato]'); fatto.hidden=false; fatto.focus();
    }catch(x){
      err.textContent=(x instanceof TypeError?'Il messaggio non è partito: controlla la connessione.':x.message)+' Riprova, oppure chiama lo 0575 403643.';
      err.hidden=false;
    }finally{ btn.disabled=false; btn.textContent=testo; }
  });
});
document.querySelectorAll('[data-di-nuovo]').forEach(b=>b.addEventListener('click',()=>{
  const box=b.closest('[data-modulo]'); mostraModulo(box); box.querySelector('input:not([type="hidden"])').focus();
}));

/* Moduli che si riempiono con i dati del link (es. indirizzo e comune scritti nella home) */
document.querySelectorAll('form[data-precompila]').forEach(f=>{
  new URLSearchParams(location.search).forEach((v,k)=>{ const c=f.elements[k]; if(c&&c.type!=='hidden'&&c.type!=='checkbox') c.value=v.slice(0,200); });
});

/* Esc chiude il modulo «Scrivi», poi i menù aperti */
document.addEventListener('keydown',e=>{
  if(e.key!=='Escape') return;
  if(modulo&&!modulo.hidden) contatti(false);
  else if(tendine.some(v=>!v.m.hidden)){ const v=tendine.find(v=>!v.m.hidden); tendina(v,false); v.b.focus(); }
  else if(!menuMob.hidden){ mobile(false); burger.focus(); }
});
