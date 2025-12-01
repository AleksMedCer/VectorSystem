;(async function(){
  async function load(id, url){
    try{
      const el = document.getElementById(id);
      if (!el) return;
      const r = await fetch(url, {cache:'no-store'});
      if (!r.ok) return;
      const html = await r.text();
      el.innerHTML = html;
    }catch(e){ /* silent fallback: keep page header */ }
  }
  // load header and footer
  try{
    await load('site-header','partials/header.html');
    await load('site-footer','partials/footer.html');
    // Hide "Volver" on dashboards immediately after injection
    try{
      const p = (location.pathname || '').toLowerCase();
      if (p.includes('dashboard')){
        const volver = document.getElementById('btnVolver');
        if (volver) volver.style.display = 'none';
      }
    }catch(_){}
  }finally{
    // signal consumers that partials finished (success or fallback)
    try{ window.partialsLoaded = true; }catch(e){}
    try{ document.dispatchEvent(new Event('partials:loaded')); }catch(e){}
    // dynamically load header initializer script (if exists)
    try{
      const s = document.createElement('script');
      s.src = 'js/header.js';
      s.defer = true;
      document.head.appendChild(s);
    }catch(e){}
  }
})();
