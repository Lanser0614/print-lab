.stage { display:flex; flex:1; flex-direction:column; min-width:0; min-height:0; }
.stage .canvas-area { min-height:0; flex:1; }
.product-switch, .finish-panel { display:none; }
body.constructor-v2 .zone-hint { border:1px dashed #7779; background:transparent; }
body.constructor-v2 .zone-hint.outside { border:2px dashed var(--accent); }
body.constructor-v2 .zone-hint-label { color:#444; }
#fitNotice:not([hidden]) {
  display:flex; align-items:center; justify-content:center; gap:10px;
  padding:4px 12px; font-size:13px; font-weight:700; color:#91111a; background:#fff0ef;
}
#fitNotice button, .product-switch, .finish-panel {
  font:inherit; color:inherit; min-height:44px; cursor:pointer; border:0; padding:0 12px; background:white;
}
#fitNotice button { text-decoration:underline; background:none; }
.export-section summary { cursor:pointer; font-size:14px; font-weight:700; }
.export-section button { width:100%; margin-top:8px; }
body.constructor-v2 .order-dialog {
  border:0; background:none; width:100%; height:100%; max-height:none; max-width:none; margin:0;
}
.order-dialog[open] { display:flex; }
.order-dialog::backdrop { background:#1119; }
#reviewImages { display:flex; gap:10px; margin-bottom:18px; }
#reviewImages figure { flex:1; min-width:0; text-align:center; font-size:13px; }
#reviewImages img { width:100%; max-height:42dvh; object-fit:contain; }
#reviewMeta { display:flex; justify-content:space-between; margin:8px 0 20px; font-size:14px; }
.order-card .btn { min-height:44px; }
#deliveryMap[hidden] { display:none; }
body.constructor-v2 .toast { max-width:92%; white-space:normal; opacity:0; }
body.constructor-v2 .toast.show { opacity:1; }
@media {{ $miniApp ? 'all' : '(max-width: 980px)' }} {
  body.constructor-v2 { --bar:calc(112px + max(env(safe-area-inset-bottom), var(--telegram-safe-bottom, 0px))); }
  body.constructor-v2 .header { padding-block:5px; }
  body.constructor-v2 .undo-btn { width:44px; height:44px; }
  .product-switch {
    display:flex; align-items:center; justify-content:center; gap:16px;
    font-size:13px; font-weight:700; border-bottom:1px solid #ddd;
  }
  .product-switch span:first-child { border-right:1px solid #ddd; padding-right:16px; }
  body.constructor-v2 .mobile-bottom-bar {
    display:grid !important; grid-template-columns:repeat(4,1fr); grid-template-rows:52px 44px;
    height:var(--bar); gap:4px; padding-inline:12px;
  }
  body.constructor-v2 .mobile-tab-btn {
    position:relative; color:#303137; font-family:inherit;
    font-size:12px; font-weight:700; width:auto; height:48px; margin:0;
    background:none; box-shadow:none; border:0; border-radius:10px;
  }
  .mobile-tab-btn input { position:absolute; inset:0; width:100%; opacity:0; cursor:pointer; }
  .mobile-tab-btn:focus-within { outline:2px solid; }
  body.constructor-v2 .mobile-tab-btn.active { background:#fff0ef; color:#b30612; }
  body.constructor-v2 .mobile-tab-btn:disabled { opacity:.5; }
  body.has-art .mobile-tab-btn.first-action, body:not(.has-art) .mobile-tab-btn.edit-action { display:none; }
  .mobile-order-btn { grid-column:1/-1; height:44px; font:inherit; font-size:15px; font-weight:800; }
  body.constructor-v2 .panel-right.mobile-open {
    position:static; transform:none; width:100%; animation:none;
    max-height:40dvh; border-radius:16px 16px 0 0; display:block;
  }
  .panel-right::before { display:none; }
  .finish-panel {
    display:block; width:100%; text-align:right; position:sticky; top:0; z-index:1;
    color:var(--accent); font-size:14px; font-weight:800; border-bottom:1px solid #eee;
  }
  body.constructor-v2 .panel-section { padding:12px 16px; }
  .panel-right[data-editor-tab="layers"] #textPanel,
  .panel-right[data-editor-tab="layers"] #transformPanel,
  .panel-right[data-editor-tab="props"] #layersHeading,
  .panel-right[data-editor-tab="props"] #layersList,
  .panel-right[data-editor-tab="props"] .export-section { display:none !important; }
  body.constructor-v2 .add-menu { top:auto; bottom:calc(var(--bar) + 6px); overflow:auto; max-height:calc(100dvh - var(--bar) - 16px); }
  body.constructor-v2 .mobile-panel { bottom:var(--bar); }
  .inline-text-editor { white-space:pre; padding:2px; }
}
body.constructor-v2 .designer-product-meta { font-size:12px; color:#ddd; }
body.constructor-v2 .undo-btn { display:grid; place-items:center; color:white; }
body.constructor-v2 .undo-btn:hover { color:var(--accent); }
#textInput, #fontSel { min-height:44px; }
#textPanel .field-group { min-width:0; }
@media {{ $miniApp ? 'all' : '(max-width: 980px)' }} {
  body.constructor-v2 #textPanel:not([hidden]) {
    display:grid !important;
    grid-template-columns:1fr 1fr;
    gap:10px;
  }
  #textPanel .panel-label { display:none; }
  #textPanel .field-group { margin:0; }
  #textPanel .field-group:nth-child(2) { grid-column:1/-1; }
  #textColorHex { min-width:0; }
  #boldBtn { min-height:44px; }
  body.constructor-v2 .toast { bottom:auto; top:62px; width:max-content; }
  .mobile-tab-btn svg { pointer-events:none; }
  .mobile-tab-btn:disabled { cursor:default; }
}
