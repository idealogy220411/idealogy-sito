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
      misuraInvio(f.elements.pagina?f.elements.pagina.value:'');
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

/* Misura delle visite e della pubblicità: Google Analytics 4 e Google Ads.
   Finché qui sotto ci sono le X non parte niente: nessun banner, nessun cookie.
   Con i codici veri compare il banner e gli strumenti si caricano solo dopo il consenso. */
const MISURA={
  analytics:'G-XLXZ86NL3Z',            // Google Analytics 4: ID di misurazione
  ads:'AW-XXXXXXXXXX',                 // Google Ads: ID del tag
  conversioni:{                        // Google Ads: etichette delle conversioni (la parte dopo la barra in «AW-…/etichetta»)
    contatti:'XXXXXXXXXX', verifica:'XXXXXXXXXX', partner:'XXXXXXXXXX'
  }
};
const vero=v=>typeof v==='string'&&v.length>4&&!v.includes('XXXX');
const misuraAttiva=vero(MISURA.analytics)||vero(MISURA.ads);
const CHIAVE='idealogy-consenso', DURATA=180*24*3600*1000;   // la scelta vale 6 mesi, poi la richiediamo
let scelta=null, gtagPronto=false;
function leggiScelta(){
  try{ const c=JSON.parse(localStorage.getItem(CHIAVE)); if(c&&c.v===1&&Date.now()-c.quando<DURATA) return c; }catch(e){}
  return null;
}
function salvaScelta(stat,pubbl){
  const c={v:1,stat:!!stat,pubbl:!!pubbl,quando:Date.now()};
  try{ localStorage.setItem(CHIAVE,JSON.stringify(c)); }catch(e){}
  return c;
}
function avviaGoogle(c){
  const usaStat=c.stat&&vero(MISURA.analytics), usaAds=c.pubbl&&vero(MISURA.ads);
  const stato={analytics_storage:usaStat?'granted':'denied',ad_storage:usaAds?'granted':'denied',ad_user_data:usaAds?'granted':'denied',ad_personalization:usaAds?'granted':'denied'};
  if(!gtagPronto){
    if(!usaStat&&!usaAds) return;
    window.dataLayer=window.dataLayer||[];
    window.gtag=function(){ dataLayer.push(arguments); };
    gtag('consent','default',stato);
    gtag('js',new Date());
    const s=document.createElement('script'); s.async=true;
    s.src='https://www.googletagmanager.com/gtag/js?id='+encodeURIComponent(usaStat?MISURA.analytics:MISURA.ads);
    document.head.appendChild(s); gtagPronto=true;
  }else gtag('consent','update',stato);   // consenso allargato dopo il primo caricamento
  if(usaStat&&!avviaGoogle.stat){ gtag('config',MISURA.analytics,{cookie_expires:395*24*3600}); avviaGoogle.stat=true; }   // cookie di statistica: 13 mesi
  if(usaAds&&!avviaGoogle.ads){ gtag('config',MISURA.ads); avviaGoogle.ads=true; }
}
function evento(nome,dati){ if(gtagPronto) gtag('event',nome,dati||{}); }
/* Invio di un modulo: evento per Analytics; per i moduli che portano clienti, anche la conversione di Google Ads */
function misuraInvio(pagina){
  evento('invio_modulo',{modulo:pagina||'altro'});
  const tipo=pagina==='home'?'contatti':pagina, etichetta=MISURA.conversioni[tipo];
  if(scelta&&scelta.pubbl&&vero(MISURA.ads)&&vero(etichetta)) evento('conversion',{send_to:MISURA.ads+'/'+etichetta});
}
/* Clic su telefono ed email */
document.addEventListener('click',e=>{
  const a=e.target.closest&&e.target.closest('a[href^="tel:"],a[href^="mailto:"]');
  if(a) evento(a.href.startsWith('tel:')?'clic_telefono':'clic_email',{link:a.getAttribute('href')});
});

/* Banner per il consenso: «Rifiuta», «Scegli» e «Accetta» hanno lo stesso peso; la X vale come «Rifiuta» */
function bannerConsenso(daUtente){
  let b=document.getElementById('consenso');
  if(b){ b.hidden=false; b.querySelector('.cs-b').focus(); return; }
  const cookie=document.querySelector('a[href$="cookie/"]');
  const linkCookie=cookie?cookie.getAttribute('href'):'cookie/';
  const conStat=vero(MISURA.analytics), conAds=vero(MISURA.ads);   // il banner parla solo degli strumenti attivi
  b=document.createElement('div'); b.id='consenso'; b.className='consenso';
  b.setAttribute('role','region'); b.setAttribute('aria-label','Consenso ai cookie');
  b.innerHTML=`<div class="cs-in">
    <button type="button" class="cs-x" data-cs="rifiuta" aria-label="Chiudi e rifiuta i cookie facoltativi"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
    <p class="cs-t">I cookie li scegli tu</p>
    <p class="cs-p">Con il tuo consenso usiamo i cookie di ${conAds?'Google Analytics, per capire come viene usato il sito, e di Google Ads, per misurare i risultati della pubblicità':'Google Analytics, per capire come viene usato il sito e migliorarlo'}. Puoi cambiare idea quando vuoi da «Preferenze cookie» in fondo alla pagina. <a href="${linkCookie}">Leggi la cookie policy</a>.</p>
    <div class="cs-scelte" hidden>
      <label class="cs-opz"><input type="checkbox" checked disabled> <span><strong>Necessari</strong> ricordano le tue scelte, sempre attivi</span></label>
      ${conStat?'<label class="cs-opz"><input type="checkbox" name="stat"> <span><strong>Statistiche</strong> Google Analytics</span></label>':''}
      ${conAds?'<label class="cs-opz"><input type="checkbox" name="pubbl"> <span><strong>Pubblicità</strong> Google Ads</span></label>':''}
    </div>
    <div class="cs-btn">
      <button type="button" class="cs-b" data-cs="rifiuta">Rifiuta</button>
      <button type="button" class="cs-b" data-cs="scegli" aria-expanded="false">Scegli</button>
      <button type="button" class="cs-b" data-cs="salva" hidden>Salva le scelte</button>
      <button type="button" class="cs-b" data-cs="accetta">Accetta tutti</button>
    </div>
  </div>`;
  document.body.appendChild(b);
  const pannello=b.querySelector('.cs-scelte');
  const casella=n=>pannello.querySelector(`[name="${n}"]`);
  if(scelta){ if(casella('stat')) casella('stat').checked=scelta.stat; if(casella('pubbl')) casella('pubbl').checked=scelta.pubbl; }
  b.addEventListener('click',e=>{
    const t=e.target.closest('[data-cs]'); if(!t) return;
    const azione=t.dataset.cs;
    if(azione==='scegli'){ pannello.hidden=false; t.hidden=true; b.querySelector('[data-cs="salva"]').hidden=false; (casella('stat')||casella('pubbl')).focus(); return; }
    const prima=scelta;
    if(azione==='accetta') scelta=salvaScelta(true,true);
    else if(azione==='rifiuta') scelta=salvaScelta(false,false);
    else scelta=salvaScelta(!!(casella('stat')&&casella('stat').checked),!!(casella('pubbl')&&casella('pubbl').checked));
    b.hidden=true;
    /* Se togli un consenso già dato, la pagina si ricarica così gli strumenti si fermano */
    if(gtagPronto&&prima&&((prima.stat&&!scelta.stat)||(prima.pubbl&&!scelta.pubbl))) location.reload();
    else avviaGoogle(scelta);
  });
  /* Il fuoco si sposta sul banner solo se l'ha aperto chi visita (da «Preferenze cookie») */
  if(daUtente===true) b.querySelector('.cs-b').focus();
}
if(misuraAttiva){
  scelta=leggiScelta();
  if(scelta) avviaGoogle(scelta); else bannerConsenso();
  document.querySelectorAll('[data-preferenze]').forEach(x=>{ x.hidden=false; x.addEventListener('click',()=>bannerConsenso(true)); });
}
