// Both preview and PNG use the same integer edges, even on asymmetric sides.
function getPZ(side = constructorConfig.printArea.side) {
  const area = getPrintAreaForSide(side);
  const x = Math.round(canvas.width * area.x);
  const y = Math.round(canvas.height * area.y);
  return {
    x, y,
    w: Math.round(canvas.width * (Number(area.x) + Number(area.width))) - x,
    h: Math.round(canvas.height * (Number(area.y) + Number(area.height))) - y,
  };
}

function visibleLayer(layer) {
  return layer.opacity > 0 && (layer.type !== 'text' || layer.text.trim() !== '');
}

// Use glyph extents, not the selection box (it includes handles and padding).
function printBounds(layer) {
  let width = layer.w, height = layer.h;
  if (layer.type === 'text') {
    ctx.save();
    ctx.font = layerFont(layer);
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    const m = ctx.measureText(layer.text);
    width = 2 * Math.max(m.actualBoundingBoxLeft, m.actualBoundingBoxRight);
    height = 2 * Math.max(m.actualBoundingBoxAscent, m.actualBoundingBoxDescent);
    ctx.restore();
  } else if (layer.type === 'circle' || layer.type === 'star') {
    width = height = layer.r * 2;
  }
  const angle = ['circle', 'star'].includes(layer.type) ? 0 : layer.rotation * Math.PI / 180;
  const cos = Math.abs(Math.cos(angle)), sin = Math.abs(Math.sin(angle));
  const dx = (width * cos + height * sin) * layer.scale / 2;
  const dy = (width * sin + height * cos) * layer.scale / 2;
  return { left: layer.x - dx, right: layer.x + dx, top: layer.y - dy, bottom: layer.y + dy };
}

function outsidePrintZone(list, area = getPZ()) {
  return list.some(layer => {
    if (!visibleLayer(layer)) return false;
    const b = printBounds(layer);
    return b.left < area.x || b.top < area.y ||
      b.right > area.x + area.w || b.bottom > area.y + area.h;
  });
}

// Fit the composition as a group to preserve relative positions.
function fitPrint() {
  finishInlineTextEditing();
  const items = layers.filter(visibleLayer);
  if (!items.length) return;
  const boxes = items.map(printBounds);
  const x = Math.min(...boxes.map(b => b.left));
  const y = Math.min(...boxes.map(b => b.top));
  const w = Math.max(...boxes.map(b => b.right)) - x;
  const h = Math.max(...boxes.map(b => b.bottom)) - y;
  const area = getPZ();
  const ratio = Math.min(1, (area.w - 4) / w, (area.h - 4) / h);
  if (ratio <= 0 || items.some(layer => layer.scale * ratio < MIN_LAYER_SCALE)) {
    showToast(@json(__('site.editor_reduce')));
    return;
  }
  saveHistory();
  for (const layer of items) {
    layer.x = area.x + area.w / 2 + (layer.x - x - w / 2) * ratio;
    layer.y = area.y + area.h / 2 + (layer.y - y - h / 2) * ratio;
    layer.scale *= ratio;
  }
  refreshUI();
  scheduleCurrentSideDraftSave();
}

function canExport() {
  if (!layers.some(visibleLayer)) {
    showToast(@json(__('site.constructor_no_layers')));
    return false;
  }
  if (outsidePrintZone(layers)) {
    showToast(@json(__('site.editor_overflow')));
    return false;
  }
  return true;
}
