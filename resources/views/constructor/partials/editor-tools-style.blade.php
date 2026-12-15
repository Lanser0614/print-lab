/* Touch-first controls; shared by both constructor versions. */
#mainCanvas { touch-action: none; }
.undo-btn:disabled, .editor-quick-tools button:disabled { opacity: .35; cursor: default; }
.editor-quick-tools { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; margin-bottom: 14px; }
.editor-quick-tools button { min-height: 40px; white-space: normal; overflow-wrap: anywhere; }
.layer-item .layer-name { min-width: 0; overflow: hidden; text-overflow: ellipsis; }
.layer-del { min-width: 32px; min-height: 32px; }
@media {{ ($miniApp ?? false) ? 'all' : '(max-width: 768px)' }} {
  .header .undo-btn { min-width: 40px; min-height: 40px; }
  .panel-right input[type="range"] { min-height: 36px; }
  .panel-right input[type="text"], .panel-right select, .mobile-panel select { font-size: 16px; min-height: 44px; }
  .editor-quick-tools button, .layer-del { min-height: 44px; }
  .panel-right[data-editor-tab="layers"] #textPanel,
  .panel-right[data-editor-tab="layers"] #transformPanel { display: none !important; }
  .panel-right[data-editor-tab="props"] #layersHeading,
  .panel-right[data-editor-tab="props"] #layersList,
  .panel-right[data-editor-tab="props"] .export-section { display: none; }
  .panel-right, .mobile-panel { overscroll-behavior: contain; }
}
