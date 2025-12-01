<?php
// C:\xampp\htdocs\VectorSystem\public\encuesta.php
declare(strict_types=1);
?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Encuesta — Vector System</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="icon" type="image/png" href="../Image/VECTOR-SYSTEM.png">
<link rel="stylesheet" href="../css/dashboard.css">
<style>
  main{max-width:860px;margin:0 auto}
  .card{background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:16px}
  .field{display:flex;flex-direction:column;gap:6px;margin:10px 0}
  .inp{padding:.6rem .7rem;border:1px solid #cbd5e1;border-radius:10px;background:#fff;font:inherit}
  .row{display:flex;gap:12px;flex-wrap:wrap}
  .row .col{flex:1;min-width:200px}
  .notice{display:none;border:1px solid;border-radius:10px;padding:.7rem .9rem;margin:12px 0}
  .notice.ok{display:block;border-color:#a7f3d0;background:#ecfdf5;color:#065f46}
  .notice.error{display:block;border-color:#fecaca;background:#fef2f2;color:#7f1d1d}
  .q{margin:14px 0;padding:12px;border:1px dashed #e5e7eb;border-radius:10px}
  .opts label{display:block;margin:.25rem 0}
  .actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:10px}
  .hidden{display:none}
</style>
</head>
<body>
<header>
  <div class="brand">VECTOR SYSTEM</div>
</header>

<main class="dashboard-grid">
  <section class="panel-box col-12">
    <div id="encuestaHead" class="card">
      <h2 id="eTitulo">Encuesta</h2>
      <p id="eDesc" class="muted"></p>
    </div>

    <!-- Paso 1: Datos del usuario final -->
    <div id="paso1" class="card" style="margin-top:12px">
      <h3>Datos del usuario</h3>
      <div class="row">
        <div class="col field">
          <label for="u_nombre">Nombre</label>
          <input id="u_nombre" class="inp" autocomplete="name" placeholder="">
        </div>
        <div class="col field">
          <label for="u_apellido">Apellido</label>
          <input id="u_apellido" class="inp" autocomplete="family-name" placeholder="">
        </div>
      </div>
      <div class="row">
        <div class="col field">
          <label for="u_cel">Celular (requerido)</label>
          <input id="u_cel" class="inp" autocomplete="tel" placeholder="">
        </div>
        <div class="col field">
          <label for="u_mail">Correo (opcional)</label>
          <input id="u_mail" class="inp" autocomplete="email" placeholder="nombre@dominio.com">
        </div>
      </div>
      <div class="actions">
        <button id="btnContinuar" class="btn">Continuar</button>
      </div>
      <div id="msg1" class="notice"></div>
    </div>

    <!-- Paso 2: Preguntas -->
    <div id="paso2" class="card hidden" style="margin-top:12px">
      <h3>Responde las siguientes preguntas</h3>
      <form id="formResp"></form>
      <div class="actions">
        <button id="btnEnviar" class="btn">Enviar</button>
        <button id="btnAtras" class="btn secondary">Atrás</button>
      </div>
      <div id="msg2" class="notice"></div>
    </div>
  </section>
</main>

<script>
const BASE = '/VectorSystem';

let API_ROOT = null;
let TOKEN = new URLSearchParams(location.search).get('t') || '';

function showMsg(elId, text, ok=true){
  const el = document.getElementById(elId);
  el.className = 'notice ' + (ok ? 'ok' : 'error');
  el.textContent = text;
  el.style.display = 'block';
}

async function resolveApiRoot(){
  const candidates = [`${BASE}/PHP/Api`, `${BASE}/php/api`];
  for (const root of candidates) {
    try {
      const r = await fetch(`${root}/status.php`, {credentials:'include'});
      if (r.ok) {
        const d = await r.json().catch(()=>null);
        if (d && d.ok) { API_ROOT = root; return; }
      }
    } catch(_){}
  }
  API_ROOT = `${BASE}/PHP/Api`;
}

async function cargarEncuesta(){
  const url = `${API_ROOT}/public/encuesta_cargar.php?t=${encodeURIComponent(TOKEN)}`;
  const r = await fetch(url);
  if (!r.ok) {
    document.getElementById('eTitulo').textContent = 'Encuesta no disponible';
    document.getElementById('eDesc').textContent = '';
    throw new Error('No disponible');
  }
  const d = await r.json();
  if (!d.ok) throw new Error(d.error || 'Error');
  // Header
  document.getElementById('eTitulo').textContent = d.encuesta.titulo || 'Encuesta';
  document.getElementById('eDesc').textContent   = d.encuesta.descripcion || '';

  // Render preguntas (sin mostrar valores numéricos al usuario)
  const form = document.getElementById('formResp');
  form.innerHTML = '';
  (d.preguntas || []).forEach((q, idx) => {
    const wrap = document.createElement('div');
    wrap.className = 'q';
    wrap.dataset.qid = q.id;

    const h = document.createElement('div');
    h.innerHTML = `<strong>${idx+1}. ${q.texto}${q.obligatoria ? ' <span class="muted">(obligatoria)</span>' : ''}</strong>`;
    wrap.appendChild(h);

    const body = document.createElement('div');
    if (q.tipo === 'unica') {
      body.className = 'opts';
      (q.opciones || []).forEach((opt, i) => {
        const id = `q_${q.id}_${i}`;
        // value = valor (numérico), pero el texto mostrado NO incluye (valor)
        body.insertAdjacentHTML('beforeend',
          `<label for="${id}">
             <input type="radio" name="q_${q.id}" id="${id}" value="${opt.valor}">
             ${opt.texto}
           </label>`);
      });
    } else if (q.tipo === 'likert') {
      const met = (q.metrica || '1-5');
      const [min, max] = met === '0-10' ? [0,10] : [1,5];
      let html = '<div class="opts">';
      for (let v=min; v<=max; v++){
        const id = `q_${q.id}_${v}`;
        html += `<label for="${id}" style="display:inline-block;margin-right:8px">
                   <input type="radio" name="q_${q.id}" id="${id}" value="${v}"> ${v}
                 </label>`;
      }
      html += '</div>';
      body.innerHTML = html;
    } else { // texto
      body.innerHTML = `<textarea class="inp" rows="3" name="q_${q.id}" placeholder="Escribe aquí..."></textarea>`;
    }

    wrap.appendChild(body);
    form.appendChild(wrap);
  });
}

function getUsuario(){
  return {
    nombre:   document.getElementById('u_nombre').value.trim(),
    apellido: document.getElementById('u_apellido').value.trim(),
    celular:  document.getElementById('u_cel').value.trim(),
    correo:   document.getElementById('u_mail').value.trim(),
  };
}

function validarPaso1(){
  const u = getUsuario();
  if (!u.celular) { showMsg('msg1','El celular es obligatorio', false); return false; }
  document.getElementById('msg1').style.display = 'none';
  return true;
}

function validarRespuestas(){
  // revisa obligatorias
  let ok = true, msg = '';
  document.querySelectorAll('#formResp .q').forEach(q=>{
    const qid  = parseInt(q.dataset.qid,10);
    const head = q.querySelector('strong').textContent;

    // encuentra el input por nombre
    const radios = q.querySelectorAll('input[type=radio]');
    const textarea = q.querySelector('textarea');

    const isRequired = head.includes('(obligatoria)');
    let hasAnswer = false;

    if (radios.length){
      radios.forEach(r=>{ if (r.checked) hasAnswer = true; });
    } else if (textarea) {
      if (textarea.value.trim() !== '') hasAnswer = true;
    }

    if (isRequired && !hasAnswer){
      ok = false;
      msg = 'Responde todas las obligatorias';
    }
  });
  if (!ok) showMsg('msg2', msg || 'Faltan respuestas', false);
  else document.getElementById('msg2').style.display = 'none';
  return ok;
}

function recolectarRespuestas(){
  const out = [];
  document.querySelectorAll('#formResp .q').forEach(q=>{
    const qid = parseInt(q.dataset.qid,10);
    const radios = q.querySelectorAll('input[type=radio]');
    const textarea = q.querySelector('textarea');

    if (radios.length){
      let val = null;
      radios.forEach(r=>{ if (r.checked) val = parseInt(r.value,10); });
      if (val !== null && !Number.isNaN(val)) out.push({id_pregunta: qid, valor: val});
    } else if (textarea) {
      const t = textarea.value.trim();
      out.push({id_pregunta: qid, texto: t});
    }
  });
  return out;
}

document.getElementById('btnContinuar').addEventListener('click', ()=>{
  if (!validarPaso1()) return;
  document.getElementById('paso1').classList.add('hidden');
  document.getElementById('paso2').classList.remove('hidden');
});

document.getElementById('btnAtras').addEventListener('click', (e)=>{
  e.preventDefault();
  document.getElementById('paso2').classList.add('hidden');
  document.getElementById('paso1').classList.remove('hidden');
});

document.getElementById('btnEnviar').addEventListener('click', async (e)=>{
  e.preventDefault();
  if (!validarRespuestas()) return;

  const payload = {
    t: TOKEN,
    usuario: getUsuario(),
    respuestas: recolectarRespuestas()
  };

  try{
    const r = await fetch(`${API_ROOT}/public/responder.php`, {
      method:'POST', headers:{'Content-Type':'application/json'},
      body: JSON.stringify(payload)
    });
    const d = await r.json().catch(()=> ({}));
    if (r.ok && d.ok){
      showMsg('msg2','¡Gracias! Tu respuesta fue enviada.', true);
      // limpia el formulario si quieres:
      // document.getElementById('formResp').reset();
    } else {
      showMsg('msg2', d.error || 'No se pudo enviar', false);
    }
  }catch(err){
    showMsg('msg2','Error de conexión con el servidor', false);
  }
});

(async ()=>{
  if (!TOKEN){ document.getElementById('eTitulo').textContent='Token faltante'; return; }
  await resolveApiRoot();
  try{ await cargarEncuesta(); }catch(_){}
})();
</script>
</body>
</html>
