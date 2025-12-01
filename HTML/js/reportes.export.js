(function(){
  async function fetchDetalleEncuesta(id_encuesta){
    const url = `${window.BASE_REL || '../php/api'}/reportes/totales.php?id_encuesta=${encodeURIComponent(id_encuesta)}`;
    const r = await fetch(url, {credentials:'include'});
    const d = await r.json();
    if (!r.ok || !d.ok) throw new Error(d.error || 'No se pudo cargar el detalle');
    return d;
  }

  function exportCSV(){
    if (!window.DATA){ window.ReportesUtils.showMsg('Cargue primero los datos', false); return; }
    window.ReportesUtils.showDownloadNotice(true);
    try{
      const rows = [];
      rows.push(['Encuesta ID','Encuesta título','Pregunta ID','Pregunta','Tipo','Métrica','Categoría','Conteo','Porcentaje','Promedio pregunta','Total pregunta']);
      if (window.DATA.by_hour && Array.isArray(window.DATA.by_hour)){
        rows.push([]); rows.push(['Hora','Conteo']); window.DATA.by_hour.forEach(function(count, hour){ rows.push([String(hour).padStart(2,'0')+':00', count]); }); rows.push([]);
      }
      const enc = window.DATA.encuestas.find(e => +e.id === +window.DATA.seleccionado) || {id:'-', titulo:'(todas)'};
      (window.DATA.preguntas||[]).forEach(q=>{
        const avg = (q.promedio!==null && !isNaN(q.promedio)) ? q.promedio.toFixed(2) : '';
        if (q.tipo === 'texto'){ rows.push([enc.id, enc.titulo, q.id, q.texto, q.tipo, q.metrica||'', 'texto (respuestas)', q.text_only||0, '', avg, q.total||0]); return; }
        (q.dist||[]).forEach(d=>{ const pct = window.formatPct ? window.formatPct(d.value, q.total) : ''; rows.push([enc.id, enc.titulo, q.id, q.texto, q.tipo, q.metrica||'', d.label, d.value, pct, avg, q.total]); });
      });
      const csv = rows.map(r=> r.map(v=>{ const s = (v===null||v===undefined)?'':String(v); return /[",\n]/.test(s) ? `"${s.replace(/"/g,'""')}"` : s; }).join(',')).join('\n');
      const BOM = '\uFEFF';
      const blob = new Blob([BOM + csv], {type:'text/csv;charset=utf-8;'});
      const a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = `reporte_totales_${Date.now()}.csv`; a.click(); URL.revokeObjectURL(a.href);
    }finally{ setTimeout(()=> window.ReportesUtils.showDownloadNotice(false), 500); }
  }

  async function exportPDF(){
    if (!window.DATA){ window.ReportesUtils.showMsg('Cargue primero los datos', false); return; }
    window.ReportesUtils.showDownloadNotice(true);
    try{
      const { jsPDF } = window.jspdf;
      const doc = new jsPDF({orientation:'p', unit:'pt', format:'a4'});
      const enc = window.DATA.encuestas.find(e => +e.id === +window.DATA.seleccionado) || {id:'-', titulo:'(todas)'};
      const M = 28; let y = M;
      doc.setFont('helvetica','bold'); doc.setFontSize(16); doc.text(`Reporte — Vector System`, M, y); y+=16;
      doc.setFont('helvetica','normal'); doc.setFontSize(10); doc.text(`Impreso: ${new Date().toLocaleString()}`, M, y); y+=16;
      doc.setFont('helvetica','normal'); doc.setFontSize(12); y+=2; doc.text(`Encuesta: ${enc.titulo}`, M, y); y+=16;
      doc.setFontSize(10); doc.text(`Total encuestas: ${window.DATA.encuestas.length}  ·  Total respuestas: ${window.DATA.encuestas.reduce((a,e)=>a+(e.total_respuestas||0),0)}  ·  Preguntas: ${(window.DATA.preguntas||[]).length}`, M, y); y+=16;

      if (Array.isArray(window.DATA.by_hour)){
        try{
          const labelsHour = Array.from({length:24}, (_,i)=> (i<10? '0'+i : ''+i) + ':00');
          let imgHour = null;
          try{ const onScreenHour = (window.CHARTS||[]).find(c => c.canvas && c.canvas.id === 'hour_chart'); if (onScreenHour){ try{ imgHour = onScreenHour.toBase64Image(); }catch(e){ imgHour = null; } } }catch(e){ imgHour = null; }
          if (!imgHour){ imgHour = await window.renderChartImageGeneric('bar', labelsHour, window.DATA.by_hour, ['#2575fc'], 520, 130); }
          if (imgHour) y = await window.ReportesUtils.insertImageFixed(doc, y, M, imgHour, 520, 130);
        }catch(e){}
      }

      const qs = window.DATA.preguntas || [];
      for (let i = 0; i < qs.length; i++){
        const q = qs[i]; const estNeeded = 200 + 120; if (y + estNeeded > doc.internal.pageSize.getHeight() - M){ doc.addPage(); y = M; }
        doc.setFont('helvetica','bold'); doc.setFontSize(12);
        const printableW = doc.internal.pageSize.getWidth() - 2*M; const centerX = M + printableW/2;
        doc.text(q.texto, centerX, y, {maxWidth: printableW, align: 'center'}); y+=18;
        doc.setFont('helvetica','normal'); doc.setFontSize(10);
        const meta = `Tipo: ${q.tipo}${q.metrica?` · ${q.metrica}`:''} · Respuestas: ${q.total}` + (q.promedio!==null?` · Promedio: ${q.promedio.toFixed(2)}`:'');
        doc.text(meta, centerX, y, {maxWidth: printableW, align: 'center'}); y+=12;

        if (q.tipo !== 'texto' && q.total > 0){
          try{
            let img = null;
            try{ const onScreen = (window.CHARTS||[]).find(c => c.canvas && c.canvas.id === `c_${q.id}`); if (onScreen){ img = onScreen.toBase64Image(); } }catch(e){ img = null; }
            if (!img){ img = await window.renderChartImageForQuestion(q, 540, 160); }
            if (img) y = await window.ReportesUtils.insertImageFixed(doc, y, M, img, 540, 160);
          }catch(e){}
        }

        const headH = 18; if (y + headH + 20 > 800){ doc.addPage(); y = M; }
        doc.setFillColor(240, 244, 248); doc.rect(M, y, printableW, headH, 'F'); doc.setFont('helvetica','bold'); doc.setFontSize(10);
        doc.text('Categoría', M+8, y+12); doc.text('Respuestas', M + printableW - 140, y+12); doc.text('Porcentaje',  M + printableW - 70, y+12); y += headH;

        doc.setFont('helvetica','normal'); doc.setFontSize(10); let zebra = false;
        if (q.tipo === 'texto'){
          if (y > 780){ doc.addPage(); y = M; }
          if (zebra){ doc.setFillColor(250, 252, 255); doc.rect(M, y, printableW, 16, 'F'); }
          doc.text('texto (respuestas)', M+8, y+12); doc.text(String(q.text_only || 0), M + printableW - 110, y+12); doc.text('', M + printableW - 60, y+12); y += 16; zebra = !zebra;
        }else{
          for (const d of (q.dist||[])){
            if (y > 780){ doc.addPage(); y = M; }
            if (zebra){ doc.setFillColor(250, 252, 255); doc.rect(M, y, printableW, 16, 'F'); }
            const pct = window.formatPct ? window.formatPct(d.value, q.total) : '';
            doc.text(String(d.label), M+8, y+12, {maxWidth: printableW - 140}); doc.text(String(d.value), M + printableW - 140, y+12); doc.text(String(pct), M + printableW - 70, y+12); y += 16; zebra = !zebra;
          }
        }
        y += 22;
      }
      doc.save(`reporte_totales_${Date.now()}.pdf`);
    }finally{ setTimeout(()=> window.ReportesUtils.showDownloadNotice(false), 500); }
  }

  async function exportCSVAll(){
    if (!window.ES_ADMIN){ window.ReportesUtils.showMsg('Solo disponible para administrador', false); return; }
    if (!window.DATA || !Array.isArray(window.DATA.encuestas) || window.DATA.encuestas.length===0){ window.ReportesUtils.showMsg('No hay encuestas para exportar', false); return; }
    window.ReportesUtils.showDownloadNotice(true);
    try{
      const rows = [];
      rows.push(['Encuesta ID','Encuesta título','Pregunta ID','Pregunta','Tipo','Métrica','Categoría','Conteo','Porcentaje','Promedio pregunta','Total pregunta']);
      for (let ei = 0; ei < window.DATA.encuestas.length; ei++){
        const enc = window.DATA.encuestas[ei];
        try{
          const det = await fetchDetalleEncuesta(enc.id);
          (det.preguntas||[]).forEach(q=>{
            const avg = (q.promedio!==null && !isNaN(q.promedio)) ? q.promedio.toFixed(2) : '';
            if (q.tipo === 'texto'){ rows.push([enc.id, enc.titulo, q.id, q.texto, q.tipo, q.metrica||'', 'texto (respuestas)', q.text_only||0, '', avg, q.total||0]); return; }
            (q.dist||[]).forEach(d=>{ const pct = window.formatPct ? window.formatPct(d.value, q.total) : ''; rows.push([enc.id, enc.titulo, q.id, q.texto, q.tipo, q.metrica||'', d.label, d.value, pct, avg, q.total]); });
            if (det.by_hour && Array.isArray(det.by_hour)){ rows.push([]); rows.push(['Hora','Conteo']); det.by_hour.forEach(function(count, hour){ rows.push([String(hour).padStart(2,'0')+':00', count]); }); rows.push([]); }
          });
        }catch(e){ rows.push([enc.id, enc.titulo, '', '(error al cargar preguntas)', '', '', '', '', '', '']); }
      }
      const csv = rows.map(r=> r.map(v=>{ const s = (v===null||v===undefined)?'':String(v); return /[",\n]/.test(s) ? `"${s.replace(/"/g,'""')}"` : s; }).join(',')).join('\n');
      const BOM = '\uFEFF'; const blob = new Blob([BOM + csv], {type:'text/csv;charset=utf-8;'}); const a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = `reporte_todas_encuestas_${Date.now()}.csv`; a.click(); URL.revokeObjectURL(a.href);
    }finally{ setTimeout(()=> window.ReportesUtils.showDownloadNotice(false), 500); }
  }

  async function exportPDFAll(){
    if (!window.ES_ADMIN){ window.ReportesUtils.showMsg('Solo disponible para administrador', false); return; }
    if (!window.DATA || !Array.isArray(window.DATA.encuestas) || window.DATA.encuestas.length===0){ window.ReportesUtils.showMsg('No hay encuestas para exportar', false); return; }
    window.ReportesUtils.showDownloadNotice(true);
    try{
      const { jsPDF } = window.jspdf; const doc = new jsPDF({orientation:'p', unit:'pt', format:'a4'}); const M = 28; let y = M;
      doc.setFont('helvetica','bold'); doc.setFontSize(16); doc.text(`Reporte — Vector System (todas las encuestas)`, M, y); y+=16; doc.setFont('helvetica','normal'); doc.setFontSize(10); doc.text(`Impreso: ${new Date().toLocaleString()}`, M, y); y+=12; doc.setFont('helvetica','normal'); doc.setFontSize(10); doc.text(`Total encuestas: ${window.DATA.encuestas.length}`, M, y); y+=14;
      for (let ei = 0; ei < window.DATA.encuestas.length; ei++){
        const enc = window.DATA.encuestas[ei];
        try{
          const det = await fetchDetalleEncuesta(enc.id);
          doc.setFont('helvetica','bold'); doc.setFontSize(12); if (y > 760){ doc.addPage(); y = M; }
          const printableWEnc = doc.internal.pageSize.getWidth() - 2*M; doc.text(`${enc.titulo}`, M, y, {maxWidth: printableWEnc}); y+=16; doc.setFont('helvetica','normal'); doc.setFontSize(10);
          const totalResp = (det.encuestas||[]).reduce((a,e)=>a+(e.total_respuestas||0),0);
          doc.text(`Respuestas: ${totalResp} · Preguntas: ${(det.preguntas||[]).length}`, M, y); y+=14;

          if (det.by_hour && Array.isArray(det.by_hour)){
            try{
              const labels = Array.from({length:24}, (_,i)=> (i<10? '0'+i : ''+i) + ':00'); let imgHour = null;
              try{ if (+window.DATA.seleccionado === +enc.id){ const onScreenHour = (window.CHARTS||[]).find(c => c.canvas && c.canvas.id === 'hour_chart'); if (onScreenHour){ try{ imgHour = onScreenHour.toBase64Image(); }catch(e){ imgHour = null; } } } }catch(e){ imgHour = null; }
              if (!imgHour){ imgHour = await window.renderChartImageGeneric('bar', labels, det.by_hour, ['#2575fc'], 520, 130); }
              if (imgHour) y = await window.ReportesUtils.insertImageFixed(doc, y, M, imgHour, 520, 130);
            }catch(e){}
          }

          const qs = det.preguntas || [];
          for (let qi = 0; qi < qs.length; qi++){
            const q = qs[qi]; const estNeeded = 200 + 120; if (y + estNeeded > doc.internal.pageSize.getHeight() - M){ doc.addPage(); y = M; }
            doc.setFont('helvetica','bold'); doc.setFontSize(11); const printableW = doc.internal.pageSize.getWidth() - 2*M; const centerX = M + printableW/2; doc.text(q.texto, centerX, y, {maxWidth: printableW, align: 'center'}); y+=16; doc.setFont('helvetica','normal'); doc.setFontSize(9);
            const meta = `Tipo: ${q.tipo}${q.metrica?` · ${q.metrica}`:''} · Respuestas: ${q.total}` + (q.promedio!==null?` · Promedio: ${q.promedio.toFixed(2)}`:''); doc.text(meta, centerX, y, {maxWidth: printableW, align: 'center'}); y+=10;

            if (q.tipo !== 'texto' && q.total > 0){ try{ let imgQ = null; try{ const onScreen = (window.CHARTS||[]).find(c=> c.canvas && c.canvas.id === `c_${q.id}`); if (onScreen){ try{ imgQ = onScreen.toBase64Image(); }catch(e){ imgQ = null; } } }catch(e){ imgQ = null; } if (!imgQ){ imgQ = await window.renderChartImageForQuestion(q, 540, 160); } if (imgQ) y = await window.ReportesUtils.insertImageFixed(doc, y, M, imgQ, 540, 160); }catch(e){} }

            const headH = 18; if (y + headH + 20 > 800){ doc.addPage(); y = M; } doc.setFillColor(240, 244, 248); doc.rect(M, y, printableWEnc, headH, 'F'); doc.setFont('helvetica','bold'); doc.setFontSize(10); doc.text('Categoría', M+8, y+12); doc.text('Respuestas',   M + printableWEnc-140, y+12); doc.text('Porcentaje',   M + printableWEnc-70, y+12); y += headH;

            doc.setFont('helvetica','normal'); doc.setFontSize(10); let zebra = false;
            if (q.tipo === 'texto'){ if (y > 780){ doc.addPage(); y = M; } if (zebra){ doc.setFillColor(250, 252, 255); doc.rect(M, y, printableWEnc, 16, 'F'); } doc.text('texto (respuestas)', M+8, y+12); doc.text(String(q.text_only || 0), M + printableWEnc-110, y+12); doc.text('', M + printableWEnc-60, y+12); y += 16; zebra = !zebra; }else{ for (const d of (q.dist||[])){ if (y > 780){ doc.addPage(); y = M; } if (zebra){ doc.setFillColor(250, 252, 255); doc.rect(M, y, printableWEnc, 16, 'F'); } const pct = window.formatPct ? window.formatPct(d.value, q.total) : ''; doc.text(String(d.label), M+8, y+12, {maxWidth: printableWEnc - 140}); doc.text(String(d.value), M + printableWEnc-140, y+12); doc.text(String(pct), M + printableWEnc-70, y+12); y += 16; zebra = !zebra; } }
            y += 22;
          }

          y += 10; if (y > 790){ doc.addPage(); y = M; } if (ei < window.DATA.encuestas.length - 1){ doc.addPage(); y = M; }
        }catch(e){ if (y > 760){ doc.addPage(); y=M; } doc.setFont('helvetica','bold'); doc.setFontSize(11); doc.text(`${enc.titulo}`, M, y); y+=14; doc.setFont('helvetica','normal'); doc.setFontSize(9); doc.text('(No se pudo cargar el detalle de esta encuesta)', M, y); y+=20; }
      }
      doc.save(`reporte_todas_encuestas_${Date.now()}.pdf`);
    }finally{ setTimeout(()=> window.ReportesUtils.showDownloadNotice(false), 500); }
  }

  window.ReportesExport = { fetchDetalleEncuesta, exportCSV, exportPDF, exportCSVAll, exportPDFAll };
  window.fetchDetalleEncuesta = fetchDetalleEncuesta;
  window.exportCSV = exportCSV; window.exportPDF = exportPDF; window.exportCSVAll = exportCSVAll; window.exportPDFAll = exportPDFAll;
})();
