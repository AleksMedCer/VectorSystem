(function(){
  // Rendering helpers and main data loader
  // Improve Chart.js defaults for better readability and accessibility
  if (window.Chart){
    try{
      Chart.register(ChartDataLabels);
      Chart.defaults.font.family = "Inter, system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', Arial";
      Chart.defaults.font.size = 12;
      Chart.defaults.font.weight = '600';
      Chart.defaults.color = '#0f172a';
      Chart.defaults.plugins.legend.display = false;
      Chart.defaults.plugins.tooltip = { bodyFont: { weight: '600' }, titleFont: { weight: '700' }, backgroundColor: 'rgba(15,23,42,0.9)' };
      Chart.defaults.set('plugins.datalabels', {
        display: (ctx) => ctx.dataset.data[ctx.dataIndex] > 0,
        color: '#ffffff',
        font: { weight: '700', size: 12 },
        anchor: 'center',
        align: 'center',
        clamp: true
      });
    }catch(e){ /* ok */ }
  }
  function makePalette(n){ const out=[]; for(let i=0;i<n;i++){ out.push(`hsl(${Math.round(i*360/n)} 75% 52%)`); } return out; }

  function destroyCharts(){ if(window.CHARTS && Array.isArray(CHARTS)){ CHARTS.forEach(c=>{ try{ c.destroy(); }catch(e){} }); CHARTS = []; } }
  function card(id, val){ try{ document.getElementById(id).textContent = val; }catch(e){} }
  function fillSelect(encuestas, seleccionado){
    try{
      const sel = document.getElementById('selEncuesta');
      if(!sel) return;
      sel.innerHTML = encuestas.map(e => `<option value="${e.id}" ${+seleccionado===+e.id?'selected':''}>${e.titulo} (${e.total_respuestas} respuestas)</option>` ).join('');
    }catch(e){}
  }

  function calcularPromedioGlobal(preguntas){
    const nums = (preguntas||[]).map(p=>p.promedio).filter(v=>v!==null && !isNaN(v));
    if (!nums.length) return '—';
    const avg = nums.reduce((a,b)=>a+b,0)/nums.length;
    return avg.toFixed(2);
  }

  function makeQBox(q){
    const chartsWrap = window.chartsWrap || document.getElementById('charts');
    const box = document.createElement('div');
    box.className='qbox';
    const getTypeColor = (type) => ({'likert':'#dcfce7','unica':'#fef3c7','multiple':'#e0e7ff','texto':'#fce7f3'}[type]||'#f1f5f9');
    const getTypeTextColor = (type) => ({'likert':'#166534','unica':'#92400e','multiple':'#3730a3','texto':'#831843'}[type]||'#475569');
    box.innerHTML = `
      <div class="qheader">
        <div class="qtitle">
          <strong>${q.texto}</strong>
          <div class="qmeta">
            <div class="qmeta-item">
              <span class="qmeta-badge" style="background:${getTypeColor(q.tipo)};color:${getTypeTextColor(q.tipo)}">${q.tipo.toUpperCase()}</span>
            </div>
            ${q.metrica ? `<div class="qmeta-item"><span class="qmeta-badge">${q.metrica}</span></div>` : ''}
            <div class="qmeta-item"><span class="qresponse-count">${q.total} RESPUESTAS</span></div>
            ${q.promedio !== null ? `<div class="qmeta-item"><span class="qaverage">PROMEDIO: ${q.promedio.toFixed(2)}</span></div>` : ''}
          </div>
        </div>
      </div>
      <div class="chart-container"><canvas id="c_${q.id}"></canvas></div>
    `;
    chartsWrap.appendChild(box);

    if (Array.isArray(q.dist) && q.dist.length && q.total > 0){
      const ctx = box.querySelector('canvas').getContext('2d');
      let labels = q.dist.map(d=>d.label);
      let data   = q.dist.map(d=>d.value);
      let backgroundColors = makePalette(labels.length);
      const chartType = (q.tipo === 'unica' || q.tipo === 'multiple') ? 'pie' : 'bar';

      if (chartType === 'pie'){
        try{ const nonZero = data.map((v,i)=> v>0 ? i : -1).filter(i=>i>=0); if (nonZero.length === 1){ const idx = nonZero[0]; labels = [labels[idx]]; data = [data[idx]]; backgroundColors = [backgroundColors[idx]]; } }catch(e){}
      }

      if (chartType === 'pie' && labels.length === 1){
        try{
          const canvasEl = box.querySelector('canvas');
          const dpr = window.devicePixelRatio || 1;
          const wCss = canvasEl.clientWidth || 540;
          const hCss = canvasEl.clientHeight || 200;
          canvasEl.width = Math.max(300, Math.round(wCss * dpr));
          canvasEl.height = Math.max(120, Math.round(hCss * dpr));
          canvasEl.style.width = wCss + 'px'; canvasEl.style.height = hCss + 'px';
          const cctx = canvasEl.getContext('2d');
          cctx.setTransform(dpr,0,0,dpr,0,0);
          cctx.clearRect(0,0,wCss,hCss);
          const cx = wCss / 2; const cy = hCss / 2; const radius = Math.min(wCss, hCss) / 2 - 6;
          cctx.beginPath(); cctx.fillStyle = backgroundColors[0] || '#2575fc'; cctx.arc(cx, cy, Math.max(2, radius), 0, Math.PI * 2); cctx.fill();
          try{ const pctText = window.formatPct ? window.formatPct(data[0] || 0, data.reduce((a,b)=>a+b,0)) : (data[0]+''); cctx.fillStyle = '#ffffff'; const fontSize = Math.max(12, Math.round(14)); cctx.font = `700 ${fontSize}px sans-serif`; cctx.textAlign = 'center'; cctx.textBaseline = 'middle'; cctx.fillText(pctText, cx, cy); }catch(e){}
        }catch(e){}
        return;
      }

      const pluginsConfig = {
        tooltip: { callbacks: { label: (ctx) => { const v = ctx.raw; if (chartType === 'pie'){ const total = ctx.chart.data.datasets[0].data.reduce((a,b)=>a+b,0); const pct = window.formatPct ? window.formatPct(v, total) : (v); return ` ${ctx.label}: ${v} respuesta${v!==1?'s':''} (${pct})`; } return ` ${ctx.label}: ${v} respuesta${v!==1?'s':''}`; } }, backgroundColor: 'rgba(15, 23, 42, 0.9)' },
        datalabels: { color: chartType === 'pie' ? '#ffffff' : '#0f172a', font: { weight: '700', size: 12 }, anchor: chartType === 'pie' ? 'center' : 'end', align: chartType === 'pie' ? 'center' : 'top', formatter: (value, ctx) => { if (chartType === 'pie'){ const total = ctx.chart.data.datasets[0].data.reduce((a,b)=>a+b,0); const pct = window.formatPct ? window.formatPct(value, total) : value; return value > 0 ? pct : ''; } return value > 0 ? value : ''; } }
      };

      const dataset = { label: 'Respuestas', data, backgroundColor: backgroundColors, borderWidth: chartType === 'pie' ? 0 : 1, borderColor: chartType === 'pie' ? '#ffffff' : backgroundColors.map(c=>c) };

      // mark canvas for accessibility
      try{ const canvasEl = box.querySelector('canvas'); if(canvasEl){ canvasEl.setAttribute('role','img'); canvasEl.setAttribute('aria-label', `Gráfica: ${q.texto}`); } }catch(e){}
      const chart  = new Chart(ctx, {
        type: chartType,
        data: { labels, datasets: [dataset] },
        options: { maintainAspectRatio: false, layout: { padding: { top: 8, bottom: 8 } }, plugins: pluginsConfig, scales: chartType === 'bar' ? { x:{ ticks:{ maxRotation:45, minRotation:0, autoSkip:true, font:{weight:'600',size:11}, color:'#475569' }, grid:{display:false} }, y:{ beginAtZero:true, ticks:{ precision:0, stepSize: Math.max(1, Math.ceil(Math.max(...data) / 5)), font:{weight:'600',size:11}, color:'#475569' }, grid:{ color:'#f1f5f9', drawBorder:false } } } : undefined },
        plugins: [ChartDataLabels]
      });
      if(!window.CHARTS) window.CHARTS = [];
      window.CHARTS.push(chart);

      try{
        const legend = document.createElement('div'); legend.className = 'legend-list'; const total = data.reduce((a,b)=>a+b,0);
        labels.forEach((lab, idx) => { const val = data[idx] || 0; const pct = window.formatPct ? window.formatPct(val, total) : val; const item = document.createElement('div'); item.className = 'legend-item'; item.innerHTML = `<div class="legend-swatch" style="background:${backgroundColors[idx]}"></div><div class="legend-label">${lab}</div><div class="legend-meta">${val} · ${pct}</div>`; legend.appendChild(item); });
        box.appendChild(legend);
      }catch(e){}
    } else {
      const canvasContainer = box.querySelector('.chart-container');
      canvasContainer.innerHTML = `\n        <div class="no-data">\n          <div class="no-data-icon">📊</div>\n          <div style="font-weight:600;margin-bottom:4px">No hay respuestas para mostrar</div>\n          <div style="font-size:0.9rem">Esta pregunta no tiene respuestas registradas</div>\n        </div>\n      `;
    }
  }

  function makeHourBox(byHour){
    const chartsWrap = window.chartsWrap || document.getElementById('charts');
    const box = document.createElement('div'); box.className='qbox';
    box.innerHTML = `\n      <div class="qheader">\n        <div class="qtitle"><strong>Distribución por hora (respuestas recibidas)</strong><div class="qmeta"><div class="qmeta-item"><span class="qmeta-badge">HORARIO</span></div></div></div>\n      </div>\n      <div class="chart-container"><canvas id="hour_chart"></canvas></div>\n    `;
    chartsWrap.appendChild(box);
    const ctx = box.querySelector('canvas').getContext('2d');
    const labels = Array.from({length:24}, (_,i)=> (i<10? '0'+i : ''+i) + ':00');
    const data = byHour || Array(24).fill(0);
    const maxVal = Math.max(...data, 1);
    const step = maxVal > 10 ? Math.ceil(maxVal / 5) : 1;
    try{ console.debug('makeHourBox: data=', data, 'maxVal=', maxVal, 'step=', step); }catch(e){}
    const chart = new Chart(ctx, { type: 'bar', data: { labels, datasets: [{ label: 'Respuestas', data, backgroundColor: '#2575fc' }] }, options: { maintainAspectRatio: false, scales: { x:{ grid:{display:false} }, y:{ beginAtZero:true, max: maxVal, ticks:{precision:0, stepSize: step} } }, plugins: { datalabels: { display: (ctx)=>ctx.dataset.data[ctx.dataIndex]>0, color:'#fff', font:{weight:'700',size:11} }, tooltip: { callbacks:{ label:(c)=>` ${c.raw} respuesta${c.raw!==1?'s':''}` } } } } });
    if(!window.CHARTS) window.CHARTS = [];
    window.CHARTS.push(chart);
  }

  async function renderChartImageForQuestion(q, targetW = 540, targetH = 160){
    return new Promise((resolve)=>{
      try{
        const dpr = window.devicePixelRatio || 1;
        const canvas = document.createElement('canvas');
        canvas.width = Math.max(300, Math.round(targetW * dpr));
        canvas.height = Math.max(120, Math.round(targetH * dpr));
        canvas.style.width = targetW + 'px'; canvas.style.height = targetH + 'px';
        const ctx = canvas.getContext('2d'); ctx.scale(dpr, dpr);
        let labels = (q.dist||[]).map(d=>d.label);
        let data = (q.dist||[]).map(d=>d.value);
        let bg = makePalette(labels.length);
        const chartType = (q.tipo === 'unica' || q.tipo === 'multiple') ? 'pie' : 'bar';
        if (chartType === 'pie'){ try{ const nonZero = data.map((v,i)=> v>0 ? i : -1).filter(i=>i>=0); if (nonZero.length === 1){ const idx = nonZero[0]; labels = [labels[idx]]; data = [data[idx]]; bg = [bg[idx]]; } }catch(e){}
        }
        const maxVal = Math.max(...data, 1); const step = maxVal > 10 ? Math.ceil(maxVal / 5) : 1;
        if (chartType === 'pie' && data.length === 1){
          try{
            const wCss = canvas.style.width ? parseInt(canvas.style.width,10) : targetW;
            const hCss = canvas.style.height ? parseInt(canvas.style.height,10) : targetH;
            const fill = bg[0] || '#2575fc'; ctx.clearRect(0,0,canvas.width,canvas.height);
            const cx = wCss/2; const cy = hCss/2; const radius = Math.min(wCss,hCss)/2 - 6;
            ctx.beginPath(); ctx.fillStyle = fill; ctx.arc(cx, cy, Math.max(2, radius), 0, Math.PI*2); ctx.fill();
            try{ ctx.fillStyle = '#fff'; ctx.font = `700 ${Math.max(12, Math.round(14))}px sans-serif`; ctx.textAlign='center'; ctx.textBaseline='middle'; const pct = window.formatPct ? window.formatPct(data[0]||0, data.reduce((a,b)=>a+b,0)) : ''; ctx.fillText(pct, cx, cy); }catch(e){}
          }catch(e){}
        }else{
          const chart = new Chart(ctx, { type: chartType, data: { labels, datasets: [{ data, backgroundColor: bg, borderWidth: chartType==='pie'?0:1 }] }, options: { responsive:false, maintainAspectRatio:false, plugins:{ legend:{display:false}, datalabels: { display: chartType==='pie' ? true : (ctx)=> ctx.dataset.data[ctx.dataIndex] > 0, color: chartType==='pie'? '#fff':'#fff', font:{weight:'700',size:Math.max(10, Math.round(12 * dpr))}, formatter:(v,ctx)=>{ if(chartType==='pie'){ const total = data.reduce((a,b)=>a+b,0); return total? (window.formatPct?window.formatPct(v,total):'') : ''; } return v; } } }, scales: chartType === 'bar' ? { x:{ grid:{display:false} }, y:{ beginAtZero:true, max: maxVal, ticks:{ precision:0, stepSize: step } } } : undefined } });
          setTimeout(()=>{ try{ const img = chart.toBase64Image(); chart.destroy(); canvas.remove(); resolve(img); }catch(e){ try{ chart.destroy(); }catch(e){} canvas.remove(); resolve(null); } }, 350);
          return;
        }
        setTimeout(()=>{ try{ const img = canvas.toDataURL('image/png'); canvas.remove(); resolve(img); }catch(e){ canvas.remove(); resolve(null); } }, 20);
      }catch(e){ resolve(null); }
    });
  }

  async function renderChartImageGeneric(type, labels, dataArr, bgColors, targetW = 540, targetH = 160){
    return new Promise((resolve)=>{
      try{
        const dpr = window.devicePixelRatio || 1;
        const canvas = document.createElement('canvas');
        canvas.width = Math.max(300, Math.round(targetW * dpr));
        canvas.height = Math.max(120, Math.round(targetH * dpr));
        canvas.style.width = targetW + 'px'; canvas.style.height = targetH + 'px';
        const ctx = canvas.getContext('2d'); ctx.scale(dpr, dpr);
        let bg = (bgColors && bgColors.length) ? bgColors : (labels||[]).map((_,i)=>`hsl(${Math.round(i*360/labels.length)} 75% 52%)`);
        if (type === 'pie'){ try{ const nonZero = (dataArr||[]).map((v,i)=> v>0 ? i : -1).filter(i=>i>=0); if (nonZero.length === 1){ const idx = nonZero[0]; labels = [labels[idx]]; dataArr = [dataArr[idx]]; bg = [bg[idx]]; } }catch(e){}
        }
        const maxValArr = Math.max(...(dataArr||[]), 1);
        const stepArr = maxValArr > 10 ? Math.ceil(maxValArr / 5) : 1;
        if (type === 'pie' && (dataArr||[]).length === 1){
          try{
            const wCss = canvas.style.width ? parseInt(canvas.style.width,10) : targetW;
            const hCss = canvas.style.height ? parseInt(canvas.style.height,10) : targetH;
            ctx.clearRect(0,0,canvas.width,canvas.height);
            const fill = bg[0] || '#2575fc'; const cx = wCss/2; const cy = hCss/2; const radius = Math.min(wCss,hCss)/2 - 6;
            ctx.beginPath(); ctx.fillStyle = fill; ctx.arc(cx, cy, Math.max(2, radius), 0, Math.PI*2); ctx.fill();
            try{ ctx.fillStyle = '#fff'; ctx.font = `700 ${Math.max(12, Math.round(14))}px sans-serif`; ctx.textAlign='center'; ctx.textBaseline='middle'; const pct = window.formatPct ? window.formatPct(dataArr[0]||0, (dataArr||[]).reduce((a,b)=>a+b,0)) : ''; ctx.fillText(pct, cx, cy); }catch(e){}
            setTimeout(()=>{ try{ const img = canvas.toDataURL('image/png'); canvas.remove(); resolve(img); }catch(e){ canvas.remove(); resolve(null); } }, 20);
            return;
          }catch(e){}
        }
        const chart = new Chart(ctx, { type: type, data: { labels, datasets: [{ data: dataArr, backgroundColor: bg, borderWidth: type==='pie'?0:1 }] }, options: { responsive:false, maintainAspectRatio:false, plugins:{ legend:{display:false}, datalabels:{ display: type==='pie' ? true : (ctx)=> ctx.dataset.data[ctx.dataIndex] > 0, color:type==='pie'?'#fff':'#fff', font:{weight:'700', size:Math.max(10, Math.round(12 * dpr))}, formatter:(v,ctx)=>{ if(type==='pie'){ const total = dataArr.reduce((a,b)=>a+b,0); return total? (window.formatPct?window.formatPct(v,total):'') : ''; } return v; } } }, scales: type === 'bar' ? { x:{ grid:{display:false} }, y:{ beginAtZero:true, max: maxValArr, ticks:{ precision:0, stepSize: stepArr } } } : undefined } });
        setTimeout(()=>{ try{ const img = chart.toBase64Image(); chart.destroy(); canvas.remove(); resolve(img); }catch(e){ try{ chart.destroy(); }catch(e){} canvas.remove(); resolve(null); } }, 350);
      }catch(e){ resolve(null); }
    });
  }

  async function cargar(){
    try{
      destroyCharts();
      const chartsWrap = window.chartsWrap || document.getElementById('charts'); if(chartsWrap) chartsWrap.innerHTML = '';
      window.ReportesUtils && window.ReportesUtils.showMsg && window.ReportesUtils.showMsg('Cargando...', true);
      const id = (document.getElementById('selEncuesta') && document.getElementById('selEncuesta').value) || '';
      const url = `${window.BASE_REL || '../php/api'}/reportes/totales.php` + (id?`?id_encuesta=${encodeURIComponent(id)}`:'');
      const r = await fetch(url, {credentials:'include'});
      const d = await r.json();
      if(!r.ok || !d.ok){ window.ReportesUtils && window.ReportesUtils.showMsg && window.ReportesUtils.showMsg(d.error||'No se pudo cargar', false); return; }
      window.DATA = d;
      fillSelect(d.encuestas, d.seleccionado || d.encuestas?.[0]?.id || null);
      const sel = document.getElementById('selEncuesta'); if(sel) sel.onchange = cargar;
      const totalRespuestas = d.encuestas.reduce((acc,e)=>acc + (e.total_respuestas||0),0);
      card('k_encuestas', d.encuestas.length); card('k_respuestas', totalRespuestas); card('k_preguntas', d.preguntas ? d.preguntas.length : 0); card('k_promedio', calcularPromedioGlobal(d.preguntas));
      if (Array.isArray(d.by_hour)) { makeHourBox(d.by_hour); }
      (d.preguntas || []).forEach(makeQBox);
      const msg = document.getElementById('msg'); if(msg) msg.style.display='none';
    }catch(e){ window.ReportesUtils && window.ReportesUtils.showMsg && window.ReportesUtils.showMsg('No se pudo cargar', false); }
  }

  window.ReportesRender = {
    makeQBox, makeHourBox, renderChartImageForQuestion, renderChartImageGeneric, cargar, fillSelect, card, destroyCharts, calcularPromedioGlobal
  };
  // backwards compatibility
  window.makeQBox = makeQBox; window.makeHourBox = makeHourBox; window.renderChartImageForQuestion = renderChartImageForQuestion; window.renderChartImageGeneric = renderChartImageGeneric; window.cargar = cargar; window.fillSelect = fillSelect; window.card = card; window.destroyCharts = destroyCharts; window.calcularPromedioGlobal = calcularPromedioGlobal;
})();
