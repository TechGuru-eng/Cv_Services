(() => {
  'use strict';
  const $ = id => document.getElementById(id);
  const states = Object.fromEntries(['single', 'before', 'after'].map(key => [key, { image: null, filename: '', marks: [], redo: [], version: 0 }]));
  let mode = 'single', active = 'single', tool = 'pen', draft = null, pointer = null, start = null, previewURL = null, previewCanvas = null;
  const canvas = $('editor-canvas'), ctx = canvas.getContext('2d');
  const titles = { single: 'Votre CV', before: 'CV avant', after: 'CV après' };
  const say = message => { $('status').textContent = message; };
  const current = () => states[active];
  function setMode(value) {
    finishStroke(); mode = value; active = value === 'single' ? 'single' : 'before';
    for (const [id, yes] of [['single-mode', mode === 'single'], ['pair-mode', mode === 'pair']]) {
      $(id).classList.toggle('active', yes); $(id).setAttribute('aria-pressed', yes);
    }
    $('pair-options').hidden = mode !== 'pair'; $('export-title').textContent = mode === 'pair' ? 'Un avant / après prêt à partager' : 'Un CV prêt à publier';
    renderSlots(); renderEditor(); say('');
  }
  function renderSlots() {
    $('slots').replaceChildren();
    for (const key of mode === 'single' ? ['single'] : ['before', 'after']) {
      const state = states[key], slot = document.createElement('div'); slot.className = 'upload-slot' + (key === active ? ' active-slot' : '');
      const head = document.createElement('div'); head.className = 'slot-head';
      const title = document.createElement('strong'); title.textContent = titles[key];
      const status = document.createElement('span'); status.className = 'slot-state'; status.textContent = state.image ? 'Importé' : 'À importer'; head.append(title, status);
      const name = document.createElement('p'); name.className = 'slot-name'; name.textContent = state.filename || 'Choisissez votre image';
      const input = document.createElement('input'); input.type = 'file'; input.accept = 'image/jpeg,image/png,image/webp'; input.className = 'upload-input'; input.dataset.slot = key;
      input.addEventListener('change', () => { if (input.files[0]) loadFile(key, input.files[0]); });
      const buttons = document.createElement('div'); buttons.className = 'slot-buttons';
      const upload = document.createElement('button'); upload.textContent = state.image ? 'Remplacer' : 'Importer'; upload.onclick = () => input.click(); buttons.append(upload);
      if (state.image) { const edit = document.createElement('button'); edit.textContent = 'Modifier'; edit.setAttribute('aria-pressed', key === active); edit.onclick = () => { finishStroke(); active = key; renderSlots(); renderEditor(); }; buttons.append(edit); }
      slot.addEventListener('dragover', event => { event.preventDefault(); });
      slot.addEventListener('drop', event => { event.preventDefault(); if (event.dataTransfer.files[0]) loadFile(key, event.dataTransfer.files[0]); });
      slot.append(head, name, buttons, input); $('slots').append(slot);
    }
  }
  async function loadFile(key, file) {
    if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) { say('Choisissez une image JPG, PNG ou WebP. Exportez les PDF en image auparavant.'); return; }
    if (file.size > 20 * 1024 * 1024) { say('Cette image dépasse 20 Mo. Réduisez sa taille avant de l’importer.'); return; }
    const state = states[key];
    if (state.marks.length && !confirm('Remplacer cette image effacera ses marques. Continuer ?')) return;
    const version = ++state.version, url = URL.createObjectURL(file), image = new Image();
    say('Importation de l’image…');
    try {
      await new Promise((resolve, reject) => { image.onload = resolve; image.onerror = reject; image.src = url; });
      if (state.version !== version) return;
      if (image.naturalWidth * image.naturalHeight > 24000000) throw new Error('Cette image dépasse 24 millions de pixels. Réduisez sa taille.');
      finishStroke(); Object.assign(state, { image, filename: file.name, marks: [], redo: [] }); active = key;
      renderSlots(); renderEditor(); say('Image importée. Couvrez les informations privées avant de télécharger.');
    } catch (error) { say(error.message || 'Impossible de lire cette image. Essayez un autre fichier.'); }
    finally { URL.revokeObjectURL(url); }
  }
  function drawMarks(context, marks, width, height) {
    for (const mark of marks) {
      context.fillStyle = mark.colour; context.strokeStyle = mark.colour;
      if (mark.type === 'box') { context.fillRect(mark.x * width, mark.y * height, mark.w * width, mark.h * height); continue; }
      const radius = mark.width * width / 2;
      context.lineWidth = radius * 2; context.lineCap = 'round'; context.lineJoin = 'round';
      context.beginPath(); mark.points.forEach((point, i) => { if (i === 0) context.moveTo(point.x * width, point.y * height); else context.lineTo(point.x * width, point.y * height); }); context.stroke();
      for (const point of mark.points) { context.beginPath(); context.arc(point.x * width, point.y * height, radius, 0, Math.PI * 2); context.fill(); }
    }
  }
  function repaint() {
    const state = current(); if (!state.image) return;
    ctx.clearRect(0, 0, canvas.width, canvas.height); ctx.drawImage(state.image, 0, 0, canvas.width, canvas.height);
    drawMarks(ctx, [...state.marks, ...(draft ? [draft] : [])], canvas.width, canvas.height);
    updateControls();
  }
  function updateControls() {
    const state = current(), ready = mode === 'single' ? !!states.single.image : !!states.before.image && !!states.after.image;
    $('undo').disabled = !state.marks.length; $('redo').disabled = !state.redo.length; $('clear').disabled = !state.marks.length;
    $('download-current').hidden = mode === 'single'; $('download-current').disabled = !state.image;
    for (const id of ['preview-button', 'download-button']) $(id).disabled = !ready;
    $('mark-count').textContent = state.image ? state.marks.length + ' marque(s) · ' + state.image.naturalWidth + ' × ' + state.image.naturalHeight + ' px' : 'Aucune image importée';
  }
  function renderEditor() {
    const state = current(); $('editor-label').textContent = titles[active].toUpperCase(); $('filename').textContent = state.filename || 'Importez une image pour commencer';
    $('empty').hidden = !!state.image; $('canvas-wrap').hidden = !state.image;
    if (state.image) {
      // A smaller editing surface preserves responsiveness; normalized strokes export at full resolution.
      const scale = Math.min(1, 1800 / Math.max(state.image.naturalWidth, state.image.naturalHeight));
      canvas.width = Math.round(state.image.naturalWidth * scale); canvas.height = Math.round(state.image.naturalHeight * scale); repaint();
    }
    applyZoom(); updateControls();
  }
  function applyZoom() { const scale = Number($('zoom').value); $('canvas-wrap').style.width = (scale * 100) + '%'; $('canvas-wrap').style.maxWidth = (620 * scale) + 'px'; }
  function point(event) { const r = canvas.getBoundingClientRect(); return { x: Math.max(0, Math.min(1, (event.clientX - r.left) / r.width)), y: Math.max(0, Math.min(1, (event.clientY - r.top) / r.height)) }; }
  function finishStroke() {
    if (draft && (draft.type === 'pen' || draft.w * canvas.width >= 2 && draft.h * canvas.height >= 2)) { current().marks.push(draft); current().redo = []; }
    draft = null; start = null; pointer = null; repaint();
  }
  canvas.addEventListener('pointerdown', event => {
    if (!current().image || pointer !== null || event.button !== 0) return;
    event.preventDefault(); start = point(event); pointer = event.pointerId; canvas.setPointerCapture(pointer);
    const colour = $('colour').value;
    draft = tool === 'pen' ? { type: 'pen', colour, width: Number($('size').value) / canvas.getBoundingClientRect().width, points: [start] } : { type: 'box', colour, x: start.x, y: start.y, w: 0, h: 0 }; repaint();
  });
  canvas.addEventListener('pointermove', event => {
    if (event.pointerId !== pointer || !draft) return;
    if (draft.type === 'pen') { for (const sample of event.getCoalescedEvents?.() || [event]) draft.points.push(point(sample)); }
    else { const p = point(event); Object.assign(draft, { x: Math.min(start.x, p.x), y: Math.min(start.y, p.y), w: Math.abs(start.x - p.x), h: Math.abs(start.y - p.y) }); }
    repaint();
  });
  canvas.addEventListener('pointerup', event => { if (event.pointerId === pointer) finishStroke(); });
  canvas.addEventListener('pointercancel', () => { draft = null; start = null; pointer = null; repaint(); });
  function undo() { finishStroke(); const state = current(); if (state.marks.length) state.redo.push(state.marks.pop()); repaint(); }
  function redo() { finishStroke(); const state = current(); if (state.redo.length) state.marks.push(state.redo.pop()); repaint(); }
  function editedImage(state) {
    if (!state.image) throw new Error('Importez les images nécessaires avant de télécharger.');
    const output = document.createElement('canvas'); output.width = state.image.naturalWidth; output.height = state.image.naturalHeight;
    const context = output.getContext('2d'); context.fillStyle = '#ffffff'; context.fillRect(0, 0, output.width, output.height); context.drawImage(state.image, 0, 0);
    drawMarks(context, state.marks, output.width, output.height); return output;
  }
  function fitText(context, text, maxWidth, startSize, minSize = 12) {
    let size = startSize; context.font = `600 ${size}px system-ui`;
    while (size > minSize && context.measureText(text).width > maxWidth) { context.font = `600 ${--size}px system-ui`; }
    while (context.measureText(text).width > maxWidth && text.length > 1) text = text.slice(0, -2) + '…';
    return text;
  }
  function composePair() {
    const before = editedImage(states.before), after = editedImage(states.after), vertical = $('layout').value === 'vertical';
    const width = vertical ? 1400 : 2400, pad = 64, gap = 48, head = 190, footer = 120, label = 60, cardWidth = vertical ? width - pad * 2 : (width - pad * 2 - gap) / 2;
    const maxHeight = vertical ? 2000 : 1850;
    const cardHeight = Math.min(maxHeight, Math.max(before.height / before.width, after.height / after.width) * cardWidth);
    const output = document.createElement('canvas'); output.width = width; output.height = Math.ceil(head + (vertical ? 2 * (cardHeight + label) + gap : cardHeight + label) + footer);
    const context = output.getContext('2d'); context.fillStyle = '#f2f6fc'; context.fillRect(0, 0, width, output.height);
    context.fillStyle = '#102744'; context.fillText(fitText(context, $('brand-text').value.trim() || 'HireMe', width - 2 * pad, 38), pad, 70);
    context.font = '700 54px system-ui'; context.fillText('Une présentation qui fait la différence.', pad, 140);
    [before, after].forEach((image, i) => {
      const x = vertical ? pad : pad + i * (cardWidth + gap), y = head + (vertical ? i * (cardHeight + label + gap) : 0);
      context.fillStyle = i ? '#1465dc' : '#667990'; context.fillRect(x, y, cardWidth, label);
      context.font = '700 27px system-ui'; context.fillStyle = 'white'; context.fillText(i ? 'APRÈS · CV OPTIMISÉ' : 'AVANT · CV INITIAL', x + 24, y + 39);
      context.fillStyle = 'white'; context.fillRect(x, y + label, cardWidth, cardHeight);
      const scale = Math.min(cardWidth / image.width, cardHeight / image.height);
      const w = image.width * scale, h = image.height * scale;
      context.drawImage(image, x + (cardWidth - w) / 2, y + label + (cardHeight - h) / 2, w, h);
    });
    context.fillStyle = '#526b86'; const link = $('link-text').value.trim(); context.fillText(fitText(context, link, width - 2 * pad, 30), pad, output.height - 50);
    return output;
  }
  function result() { finishStroke(); return mode === 'single' ? editedImage(states.single) : composePair(); }
  function download(output, name) {
    output.toBlob(blob => {
      if (!blob) { say('Le téléchargement a échoué. Réduisez la taille des images.'); return; }
      if (window.HireMeAndroid?.saveImage) {
        const reader = new FileReader();
        reader.onload = () => { window.HireMeAndroid.saveImage(reader.result.split(',')[1], name); say('Choisissez où enregistrer votre image.'); };
        reader.readAsDataURL(blob); return;
      }
      const url = URL.createObjectURL(blob), anchor = document.createElement('a'); anchor.href = url; anchor.download = name; document.body.append(anchor); anchor.click(); anchor.remove(); setTimeout(() => URL.revokeObjectURL(url), 60000);
      say('PNG téléchargé. Vérifiez les détails masqués avant de publier.');
    }, 'image/png');
  }
  function safeAction(action) { try { action(); } catch (error) { say(error.message || 'Impossible de générer ce visuel.'); } }
  function showPreview() {
    safeAction(() => { previewCanvas = result(); previewCanvas.toBlob(blob => {
      if (!blob) { say('Impossible de générer l’aperçu.'); return; }
      if (previewURL) URL.revokeObjectURL(previewURL); previewURL = URL.createObjectURL(blob); $('preview-image').src = previewURL; $('preview-dialog').showModal();
    }, 'image/png'); });
  }
  $('single-mode').onclick = () => setMode('single'); $('pair-mode').onclick = () => setMode('pair');
  for (const [id, value] of [['pen-tool', 'pen'], ['box-tool', 'box']]) $(id).onclick = () => {
    finishStroke(); tool = value; for (const other of ['pen-tool', 'box-tool']) { $(other).classList.toggle('selected', other === id); $(other).setAttribute('aria-pressed', other === id); }
  };
  $('colour').oninput = () => { $('colour-value').textContent = $('colour').value.toUpperCase(); };
  document.querySelectorAll('[data-colour]').forEach(button => { button.onclick = () => { $('colour').value = button.dataset.colour; $('colour').oninput(); }; });
  $('size').oninput = () => { $('size-value').textContent = $('size').value + ' px'; }; $('zoom').onchange = applyZoom;
  $('undo').onclick = undo; $('redo').onclick = redo;
  $('clear').onclick = () => { if (confirm('Effacer toutes les marques de ce CV ?')) { draft = null; start = null; pointer = null; current().redo = []; current().marks = []; repaint(); } };
  $('start-upload').onclick = () => document.querySelector(`[data-slot="${active}"]`).click();
  $('preview-button').onclick = showPreview;
  $('download-button').onclick = () => safeAction(() => download(result(), mode === 'single' ? 'cv-masque.png' : 'cv-avant-apres.png'));
  $('download-current').onclick = () => safeAction(() => { finishStroke(); download(editedImage(current()), 'cv-' + active + '-masque.png'); });
  $('close-preview').onclick = $('return-edit').onclick = () => $('preview-dialog').close();
  $('download-preview').onclick = () => { if (previewCanvas) download(previewCanvas, mode === 'single' ? 'cv-masque.png' : 'cv-avant-apres.png'); };
  $('preview-dialog').addEventListener('close', () => { if (previewURL) URL.revokeObjectURL(previewURL); previewURL = null; previewCanvas = null; });
  document.addEventListener('keydown', event => {
    if (['INPUT', 'SELECT', 'TEXTAREA'].includes(event.target.tagName)) return;
    if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'z') { event.preventDefault(); event.shiftKey ? redo() : undo(); }
  });
  setMode('single');
})();
