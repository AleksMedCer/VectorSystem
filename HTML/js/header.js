(function(){
  async function initHeader(){
    const whoEl = document.getElementById('who');
    const whoProfile = document.getElementById('whoProfile');
    const roleBadge = document.getElementById('roleBadge');
    const crumbMain = document.getElementById('crumbMain');
    const crumbPage = document.getElementById('crumbPage');
    const breadcrumbNav = document.querySelector('nav.breadcrumb');
    const btnVolver = document.getElementById('btnVolver');
    const logout = document.getElementById('logout');

    // determine page name from title (friendly) — avoid leaving a 'Cargando…' default
    const rawTitle = (document.title || '');
    let pageTitle = rawTitle.includes('—') ? rawTitle.split('—')[0].trim() : rawTitle.trim();
    // ignore loading placeholders like "Cargando…" or "Cargando..."
    const isLoadingTitle = /cargando\.?…?$/i.test(pageTitle) || /\bcargando\b/i.test(pageTitle);
    if (isLoadingTitle) pageTitle = '';
    // if pageTitle is empty, derive from pathname but prettify it
    let friendly = pageTitle || (location.pathname.split('/').pop() || '');
    friendly = friendly.replace(/[-_\.]+/g, ' ');
    friendly = friendly.replace(/\bhtml\b/i, '').trim();
    // avoid showing index or empty as a crumb
    if (/^index$/i.test(friendly)) friendly = '';

    // simple mapping for main section
    const path = location.pathname.toLowerCase();
    let main = '';
    const isDashboardPage = path.includes('dashboard') || /\bdashboard\b/i.test(friendly) || /\bdashboard\b/i.test(pageTitle);
    if (!isDashboardPage){
      if (path.includes('reportes')) main = 'Reportes';
      else if (path.includes('usuarios')) main = 'Gestión';
      else if (path.includes('crear_encuesta') || path.includes('administrar_encuestas') || path.includes('asignar_plantillas')) main = 'Encuestas';
    } else {
      // nunca mostrar breadcrumb en dashboards
      main = '';
      friendly = '';
    }
    if (crumbMain) crumbMain.textContent = main;
    if (crumbPage) crumbPage.textContent = friendly;
    if (breadcrumbNav) {
      const isEmpty = (!main || !String(main).trim()) && (!friendly || !String(friendly).trim());
      breadcrumbNav.style.display = isEmpty ? 'none' : 'inline-flex';
    }

    // En dashboards, ocultar el botón Volver
    if (isDashboardPage && btnVolver) {
      btnVolver.style.display = 'none';
    }

    // fetch whoami to show username and role, and set volver target
    try{
      const BASE = '/VectorSystem';
      const r = await fetch(`${BASE}/php/api/auth/whoami.php`, {credentials:'include'});
      if (!r.ok) throw new Error('noauth');
      const d = await r.json();
      const u = d.usuario || {};
      const roles = (u.roles || []).map(x=>String(x).toLowerCase());
      const isAdmin = roles.includes('admin') || roles.includes('administrador');
      const isGerente = roles.includes('gerente');

    if (whoEl) whoEl.textContent = `${u.nombre || ''} (@${u.usuario || ''})`;
    // Mostrar SIEMPRE el rol debajo del nombre (Administrador/Gerente/Usuario)
    const roleLabel = isAdmin ? 'Administrador' : (isGerente ? 'Gerente' : 'Usuario');
    if (whoProfile) whoProfile.textContent = roleLabel;
    if (roleBadge) roleBadge.textContent = roleLabel;

      // Volver target (solo si no es dashboard)
      if (btnVolver && !isDashboardPage) {
        btnVolver.href = isAdmin ? `${BASE}/html/dashboard_admin.html` : `${BASE}/html/dashboard_gerente.html`;
        btnVolver.addEventListener('click', function(e){ e.preventDefault(); location.href = btnVolver.href; });
      }

      // Logout
      if (logout) logout.addEventListener('click', async function(e){
        e.preventDefault();
        try{ await fetch(`${BASE}/php/api/auth/logout.php`, {method:'POST', credentials:'include'}); }catch(_){}
        try{ await fetch(`${BASE}/logout.php`, {method:'POST', credentials:'include'}); }catch(_){}
        location.href = `${BASE}/index.html`;
      });

    }catch(err){
      // not authenticated — leave defaults
      // optionally redirect to login
    }
  }

  if (window.partialsLoaded) initHeader(); else document.addEventListener('partials:loaded', initHeader);
})();
