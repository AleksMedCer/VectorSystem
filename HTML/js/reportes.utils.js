(function(){
  // Utilities for reportes_totales
  function setExportButtonsDisabled(dis){
    const ids = ['btnRefrescar','btnCSV','btnPDF','btnCSVAll','btnPDFAll'];
    for (const id of ids){ try{ const el = document.getElementById(id); if (el) el.disabled = !!dis; }catch(e){} }
  }

  function showDownloadNotice(show, text = 'Descarga en proceso…'){
    const el = document.getElementById('downloadNotice');
    if (!el) return;
    if (show){ el.textContent = text; el.style.display = 'inline-block'; setExportButtonsDisabled(true); }
    else { el.style.display = 'none'; setExportButtonsDisabled(false); }
  }

  function showMsg(t, ok=true){
    const msg = document.getElementById('msg');
    if(!msg) return;
    msg.className = 'notice ' + (ok?'ok':'error'); msg.style.display='block'; msg.textContent=t;
    setTimeout(()=> msg.style.display='none', 2000);
  }

  // Formateador de porcentajes: muestra 100% sin decimales y recorta .0 si corresponde
  function formatPct(value, total){
    const v = (!total || isNaN(total)) ? 0 : (Number(value) / Number(total)) * 100;
    const rounded = Math.round(v * 10) / 10; // un decimal
    if (rounded % 1 === 0) return String(Math.round(rounded)) + '%';
    return rounded.toFixed(1) + '%';
  }

  // Recorta bordes transparentes de una imagen base64 PNG y devuelve una nueva base64.
  // Si falla por cualquier motivo devuelve la entrada original.
  function trimTransparentBorders(base64Img){
    return new Promise((resolve, reject)=>{
      try{
        const img = new Image();
        img.onload = ()=>{
          try{
            const cw = img.width, ch = img.height;
            const canvas = document.createElement('canvas');
            canvas.width = cw; canvas.height = ch;
            const ctx = canvas.getContext('2d');
            ctx.drawImage(img,0,0);
            try{
              const id = ctx.getImageData(0,0,cw,ch).data;
              let top = 0, bottom = ch-1, left = 0, right = cw-1;
              let found = false;
              for(let y=0;y<ch;y++){
                for(let x=0;x<cw;x++){ if (id[(y*cw + x)*4 + 3] !== 0){ top = y; found = true; break; } }
                if (found) break;
              }
              found = false;
              for(let y=ch-1;y>=0;y--){
                for(let x=0;x<cw;x++){ if (id[(y*cw + x)*4 + 3] !== 0){ bottom = y; found = true; break; } }
                if (found) break;
              }
              found = false;
              for(let x=0;x<cw;x++){
                for(let y=top;y<=bottom;y++){ if (id[(y*cw + x)*4 + 3] !== 0){ left = x; found = true; break; } }
                if (found) break;
              }
              found = false;
              for(let x=cw-1;x>=0;x--){
                for(let y=top;y<=bottom;y++){ if (id[(y*cw + x)*4 + 3] !== 0){ right = x; found = true; break; } }
                if (found) break;
              }
              const w = Math.max(1, right - left + 1);
              const h = Math.max(1, bottom - top + 1);
              if (w === cw && h === ch){ resolve(base64Img); return; }
              const out = document.createElement('canvas'); out.width = w; out.height = h;
              const octx = out.getContext('2d');
              octx.drawImage(canvas, left, top, w, h, 0, 0, w, h);
              const trimmed = out.toDataURL('image/png');
              resolve(trimmed);
            }catch(e){ resolve(base64Img); }
          }catch(e){ resolve(base64Img); }
        };
        img.onerror = ()=>{ resolve(base64Img); };
        img.src = base64Img;
      }catch(e){ resolve(base64Img); }
    });
  }

  // Insertar imagen en pdf manteniendo aspecto. Recibe doc, la coordenada y actual y M (margen superior).
  // Devuelve la nueva coordenada y (ya actualizada) para que el caller la reasigne: y = await insertImageFixed(...)
  async function insertImageFixed(doc, y, M, base64Img, desiredMaxW, desiredMaxH){
    return new Promise(async (resolve)=>{
      try{
        const trimmed = await trimTransparentBorders(base64Img).catch(()=>base64Img);
        const img = new Image();
        img.onload = ()=>{
          try{
            const iw = img.width, ih = img.height;
            const pageW = doc.internal.pageSize.getWidth();
            const printableW = Math.max(100, pageW - 2 * M);
            const maxW = Math.min(desiredMaxW, printableW);
            const maxH = desiredMaxH;
            const ratio = Math.min(maxW/iw, maxH/ih, 1);
            const w = Math.round(iw * ratio);
            const h = Math.round(ih * ratio);
            if (y + h + 30 > doc.internal.pageSize.getHeight() - M){ doc.addPage(); y = M; }
            const x = M + Math.round((printableW - w) / 2);
            doc.addImage(img, 'PNG', x, y, w, h);
            y += h + 12;
          }catch(e){}
          resolve(y);
        };
        img.onerror = ()=>{ resolve(y); };
        img.src = trimmed;
      }catch(e){ resolve(y); }
    });
  }

  // expose
  window.ReportesUtils = {
    setExportButtonsDisabled,
    showDownloadNotice,
    showMsg,
    formatPct,
    trimTransparentBorders,
    insertImageFixed
  };
  window.setExportButtonsDisabled = setExportButtonsDisabled;
  window.showDownloadNotice = showDownloadNotice;
  window.showMsg = showMsg;
  window.formatPct = formatPct;
  window.trimTransparentBorders = trimTransparentBorders;
  window.insertImageFixed = insertImageFixed;
})();
