// Shared editor history: image objects are reused, layer properties are copied.
let historyGroup = null;
let historyGroupAt = 0;

function editorSnapshot() {
  return { layers: layers.map(layer => ({ ...layer })), selectedId };
}

function sameEditorLayers(a, b) {
  if (a.length !== b.length) return false;
  return a.every((layer, index) => {
    const other = b[index];
    const keys = new Set([...Object.keys(layer), ...Object.keys(other)]);
    return [...keys].every(key => key === 'img' || key === 'imgReady' || layer[key] === other[key]);
  });
}

function syncHistoryButtons() {
  document.getElementById('editorUndo').disabled = history.length === 0;
  document.getElementById('editorRedo').disabled = future.length === 0;
}

function saveHistory(group = null) {
  const now = Date.now();
  if (group && group === historyGroup && now - historyGroupAt < 700) {
    historyGroupAt = now;
    return;
  }
  history.push(editorSnapshot());
  if (history.length > 30) history.shift();
  future = [];
  historyGroup = group;
  historyGroupAt = now;
  syncHistoryButtons();
}

function restoreEditorSnapshot(snapshot) {
  layers = snapshot.layers.map(layer => {
    const copy = { ...layer };
    if (!copy.img) delete copy.imgReady;
    return copy;
  });
  selectedId = layers.some(layer => layer.id === snapshot.selectedId) ? snapshot.selectedId : null;
  hydrateLayerImages(layers, () => renderAll());
  refreshUI();
  scheduleCurrentSideDraftSave();
  syncHistoryButtons();
}

function undo() {
  if (typeof finishInlineTextEditing === 'function') finishInlineTextEditing();
  historyGroup = null;
  const current = editorSnapshot();
  while (history.length) {
    const previous = history.pop();
    if (sameEditorLayers(current.layers, previous.layers)) continue;
    future.push(current);
    restoreEditorSnapshot(previous);
    showToast(@json(__('site.constructor_undone')));
    return;
  }
  syncHistoryButtons();
}

function redo() {
  if (typeof finishInlineTextEditing === 'function') finishInlineTextEditing();
  if (!future.length) return;
  historyGroup = null;
  history.push(editorSnapshot());
  restoreEditorSnapshot(future.pop());
  showToast(@json(__('site.constructor_redone')));
}

function duplicateSelectedLayer() {
  const layer = layers.find(item => item.id === selectedId);
  if (!layer) return;
  saveHistory();
  const copy = { ...layer, id: nextId++, x: layer.x + 12, y: layer.y + 12 };
  if (!copy.img) delete copy.imgReady;
  layers.splice(layers.indexOf(layer) + 1, 0, copy);
  selectedId = copy.id;
  hydrateLayerImages([copy], () => renderAll());
  refreshUI();
  scheduleCurrentSideDraftSave();
}

function moveSelectedLayer(direction) {
  const index = layers.findIndex(item => item.id === selectedId);
  const destination = index + direction;
  if (index < 0 || destination < 0 || destination >= layers.length) return;
  saveHistory();
  [layers[index], layers[destination]] = [layers[destination], layers[index]];
  refreshUI();
  scheduleCurrentSideDraftSave();
}

function centerSelectedLayer() {
  const layer = layers.find(item => item.id === selectedId);
  if (!layer) return;
  const area = getPZ();
  saveHistory();
  layer.x = area.x + area.w / 2;
  layer.y = area.y + area.h / 2;
  refreshUI();
  scheduleCurrentSideDraftSave();
}

document.addEventListener('keydown', event => {
  if (isTypingTarget(event.target) || !(event.ctrlKey || event.metaKey) || event.altKey) return;
  const key = event.key.toLowerCase();
  if (key !== 'z' && key !== 'y') return;
  event.preventDefault();
  if (key === 'y' || event.shiftKey) redo();
  else undo();
});
