const LOGICAL_CANVAS_SIZE = 600;
let legacyDraftCanvasSize = null;

function normalizeDraftCoordinates(draft) {
  if (!Array.isArray(draft?.layers) || draft.canvasSize === LOGICAL_CANVAS_SIZE) return draft;
  const previousSize = Number(draft.canvasSize) || legacyDraftCanvasSize || LOGICAL_CANVAS_SIZE;
  if (previousSize <= 0) return draft;
  const ratio = LOGICAL_CANVAS_SIZE / previousSize;
  return {
    ...draft,
    canvasSize: LOGICAL_CANVAS_SIZE,
    layers: draft.layers.map(layer => {
      const next = { ...layer };
      for (const key of ['x', 'y', 'width', 'height', 'radius', 'w', 'h', 'r', 'fontSize']) {
        if (next[key] != null && Number.isFinite(Number(next[key]))) next[key] = Number(next[key]) * ratio;
      }
      return next;
    })
  };
}
