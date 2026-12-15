# PrintLab mobile studio audit

Base: master b2c007cdbd2bc945f72b0e468d575b9f1cbb88bd.

## Fixed in this PR
- Both editors: Undo/Redo previously only displayed toasts; use bounded snapshots, restore selection and loaded images, save restored drafts.
- History for property changes, bold, drag/resize/rotation, inline text (v2), duplicate, center and layer ordering.
- Restored layer IDs were strings while selection and inline editing expected numbers.
- User-controlled layer names were interpolated into innerHTML; use textContent and explicit event listeners.
- Separate layers/properties mobile sheets and make controls easier to tap; handle touch cancellation.
- AI Studio: choose from four sequentially generated results, prompt counter and status; use the V2 route even if feature flag is off; keep V2 while switching variant/side; check pending side. Report sessionStorage errors.
 
## Next, not included
- Stable logical canvas coordinates with versioned draft migration, per-side export and physical DPI validation (avoid breaking existing saved drafts).
- Telegram Mini App initData validation, session handling, bot entry and safe-area/viewport verification on real iOS/Android Telegram clients.
- Replace duplicated canvas engines and giant Blade views incrementally; browser-level editor tests, pinch gestures, accessibility.
- Protect public constructor fallback from production database seeding, verify generation quotas and upload validation.
- AI results are held in page memory, not persisted; no new generation request is made when selecting an existing result.
 
## Verification
Review JS and Blade changes, run npm build, php artisan test, and manual iOS/Android/desktop scenarios for add, drag, change properties, undo/redo, reload, variant/side, AI selection, order preview and print export. No runtime or device test was executed during this connector-only edit.
