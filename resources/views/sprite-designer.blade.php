@extends('layouts.admin')
@section('page-title', '✏️ Sprite Designer')

@push('styles')
<style>
  .page-content { padding: 0 !important; display: grid; grid-template-columns: 240px minmax(0, 1fr) 260px; height: calc(100vh - 53px); overflow: hidden; background: var(--bg); }

  /* ── LEFT: Sprite list ── */
  .sprite-list-panel { background: var(--panel); border-right: 1px solid var(--border); display: flex; flex-direction: column; overflow: hidden; }
  .list-header { padding: 8px 8px 6px; border-bottom: 1px solid var(--border); flex-shrink: 0; display: flex; align-items: center; gap: 6px; }
  .list-header span { font-size: .62rem; letter-spacing: .1em; color: var(--muted); text-transform: uppercase; flex: 1; padding-left: 4px; }
  .cat-header { padding: 8px 12px 4px; font-size: .62rem; letter-spacing: .12em; color: var(--muted); text-transform: uppercase; margin-top: 4px; }
  #sprite-list-inner { overscroll-behavior: contain; }
  .sprite-item { padding: 8px 14px; font-size: .8rem; cursor: pointer; color: var(--text-soft); border-left: 3px solid transparent; transition: color .12s, background .12s; }
  .sprite-item:hover { color: var(--text); background: rgba(255,255,255,.04); }
  .sprite-item.active { color: var(--text); border-left-color: var(--accent); background: rgba(233,69,96,.08); }

  /* ── CENTER: Canvas editor ── */
  .editor-panel { display: flex; flex-direction: column; overflow: hidden; background: var(--bg); }
  .editor-toolbar {
    background: var(--panel); border-bottom: 1px solid var(--border);
    padding: 7px 14px; display: flex; align-items: center; gap: 10px; flex-shrink: 0; flex-wrap: wrap;
  }
  .editor-toolbar label { font-size: .72rem; color: var(--muted); }
  .editor-toolbar input[type=range] { accent-color: var(--accent); }
  #zoom-label { font-size: .75rem; font-family: var(--mono); color: var(--accent2); min-width: 28px; }
  #grid-info  { font-size: .7rem; color: var(--muted); font-family: var(--mono); margin-left: auto; }
  .char-frame-strip { display: none; width: 100%; gap: 8px; flex-wrap: wrap; align-items: center; padding-top: 2px; }
  .char-frame-strip.active { display: flex; }
  .char-frame-group { display: flex; gap: 6px; align-items: center; }
  .char-frame-group-label { font-size: .62rem; letter-spacing: .08em; text-transform: uppercase; color: var(--muted); min-width: 40px; }
  .char-frame-btn {
    border: 1px solid var(--border); background: var(--bg); color: var(--muted); border-radius: 999px;
    padding: 4px 9px; font-size: .7rem; cursor: pointer; transition: all .12s;
  }
  .char-frame-btn:hover { color: var(--text); border-color: var(--muted); }
  .char-frame-btn.active { color: var(--accent); border-color: var(--accent); background: rgba(233,69,96,.1); }
  .char-subheader { padding: 6px 16px 4px; font-size: .58rem; letter-spacing: .1em; text-transform: uppercase; color: var(--muted); }

  #canvas-wrap {
    flex: 1; overflow: auto; overscroll-behavior: contain; display: flex; align-items: flex-start; justify-content: flex-start;
    padding: 24px;
    background:
      linear-gradient(90deg, rgba(255,255,255,.04) 1px, transparent 1px) 0 0 / 24px 24px,
      linear-gradient(180deg, rgba(255,255,255,.04) 1px, transparent 1px) 0 0 / 24px 24px,
      #141421;
  }
  #grid-canvas { image-rendering: pixelated; cursor: crosshair; display: block; margin: auto; box-shadow: 0 16px 40px rgba(0,0,0,.25); }

  .empty-state { flex: 1; display: flex; align-items: center; justify-content: center; color: var(--muted); font-size: .85rem; flex-direction: column; gap: 8px; }
  .empty-state .icon { font-size: 2.5rem; }

  /* ── RIGHT: Palette panel ── */
  .palette-panel { background: var(--panel); border-left: 1px solid var(--border); display: flex; flex-direction: column; overflow: hidden; }
  .palette-header { padding: 10px 14px 6px; font-size: .62rem; letter-spacing: .12em; color: var(--muted); text-transform: uppercase; border-bottom: 1px solid var(--border); flex-shrink: 0; }
  .palette-list { flex: 1; overflow-y: auto; overscroll-behavior: contain; padding: 8px; display: flex; flex-direction: column; gap: 4px; }

  .pal-entry { display: grid; grid-template-columns: 28px 22px 1fr; align-items: center; gap: 6px; padding: 5px 6px; border-radius: 6px; border: 2px solid transparent; cursor: pointer; transition: border-color .12s, background .12s; }
  .pal-entry:hover { background: rgba(255,255,255,.04); }
  .pal-entry.selected { border-color: var(--accent); background: rgba(233,69,96,.1); }
  .pal-swatch { width: 22px; height: 22px; border-radius: 4px; border: 1px solid rgba(255,255,255,.15); flex-shrink: 0; }
  .pal-key { font-size: .85rem; font-family: var(--mono); color: var(--accent2); font-weight: 700; text-align: center; }
  .pal-hex { font-size: .68rem; font-family: var(--mono); color: var(--muted); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .pal-dyn { font-size: .6rem; color: #6ab4f5; white-space: nowrap; }

  .pal-erase { display: grid; grid-template-columns: 28px 22px 1fr; align-items: center; gap: 6px; padding: 5px 6px; border-radius: 6px; border: 2px solid transparent; cursor: pointer; transition: border-color .12s; }
  .pal-erase:hover { background: rgba(255,255,255,.04); }
  .pal-erase.selected { border-color: var(--accent); }
  .erase-icon { width: 22px; height: 22px; border-radius: 4px; border: 1px dashed var(--muted); display: flex; align-items: center; justify-content: center; font-size: .75rem; }

  .color-picker-row { display: flex; gap: 6px; align-items: center; margin-top: 2px; }
  .color-picker-row input[type=color] { width: 32px; height: 24px; border: 1px solid var(--border); border-radius: 3px; background: none; cursor: pointer; padding: 1px; flex-shrink: 0; }
  .color-picker-row input[type=text] { flex: 1; background: var(--bg); border: 1px solid var(--border); border-radius: 3px; color: var(--text); padding: 3px 6px; font-size: .7rem; font-family: var(--mono); min-width: 0; }
  .color-picker-row input:focus { outline: none; border-color: var(--accent); }

  .palette-actions { padding: 10px 8px; border-top: 1px solid var(--border); display: flex; flex-direction: column; gap: 6px; flex-shrink: 0; }
  .footprint-grid { display:grid; grid-template-columns:1fr 1fr; gap:8px; }

  /* ── Import Modal ── */
  #import-overlay {
    position: fixed; inset: 0; background: rgba(0,0,0,.65); z-index: 1000;
    display: none; align-items: center; justify-content: center;
  }
  #import-overlay.open { display: flex; }
  #import-modal {
    background: var(--panel); border: 1px solid var(--border); border-radius: 12px;
    width: 800px; max-width: calc(100vw - 32px); max-height: calc(100vh - 48px);
    display: flex; flex-direction: column; overflow: hidden;
  }
  .modal-header { padding: 14px 18px; border-bottom: 1px solid var(--border); display: flex; align-items: center; gap: 10px; flex-shrink: 0; }
  .modal-header h2 { font-size: .9rem; flex: 1; }
  .modal-header button { background: none; border: none; color: var(--muted); font-size: 1.2rem; cursor: pointer; padding: 2px 6px; border-radius: 4px; }
  .modal-header button:hover { color: var(--text); background: rgba(255,255,255,.07); }

  .modal-body { display: grid; grid-template-columns: 230px 1fr; gap: 0; flex: 1; overflow: hidden; }
  .modal-controls { padding: 14px; border-right: 1px solid var(--border); overflow-y: auto; display: flex; flex-direction: column; gap: 14px; }
  .modal-preview { display: flex; flex-direction: column; overflow: hidden; }

  .section-title { font-size: .65rem; letter-spacing: .1em; color: var(--muted); text-transform: uppercase; margin-bottom: 6px; }

  #drop-zone {
    border: 2px dashed var(--border); border-radius: 8px; padding: 18px 12px;
    text-align: center; cursor: pointer; transition: border-color .2s, background .2s; position: relative;
  }
  #drop-zone:hover, #drop-zone.drag-over { border-color: var(--accent); background: rgba(233,69,96,.06); }
  #drop-zone input { position: absolute; inset: 0; opacity: 0; cursor: pointer; width: 100%; height: 100%; }
  #drop-zone .dz-icon { font-size: 1.4rem; margin-bottom: 4px; }
  #drop-zone p { font-size: .75rem; color: var(--muted); }
  #drop-zone strong { color: var(--text); }
  #file-name { font-size: .68rem; color: var(--accent2); margin-top: 4px; min-height: 14px; }

  #img-preview-wrap { display: none; text-align: center; }
  #img-preview { max-width: 100%; max-height: 80px; image-rendering: pixelated; border-radius: 4px; border: 1px solid var(--border); }

  .mfield { display: flex; flex-direction: column; gap: 3px; }
  .mfield label { font-size: .7rem; color: var(--muted); }
  .mfield-row { display: flex; gap: 6px; align-items: center; }
  .mfield input[type=range] { flex: 1; accent-color: var(--accent); }
  .mfield .val { min-width: 28px; text-align: right; font-size: .78rem; font-family: var(--mono); color: var(--accent2); }
  .mfield input[type=number] { width: 58px; background: var(--bg); border: 1px solid var(--border); border-radius: 4px; color: var(--text); padding: 4px 7px; font-size: .8rem; font-family: var(--mono); }
  .mfield select { background: var(--bg); border: 1px solid var(--border); border-radius: 4px; color: var(--text); padding: 4px 7px; font-size: .78rem; width: 100%; }

  .preview-pane-header { padding: 6px 10px; border-bottom: 1px solid var(--border); display: flex; align-items: center; gap: 8px; flex-shrink: 0; }
  .imp-tabs { display: flex; gap: 2px; }
  .imp-tab { padding: 4px 12px; border-radius: 4px; font-size: .7rem; cursor: pointer; color: var(--muted); transition: all .12s; }
  .imp-tab:hover { color: var(--text); }
  .imp-tab.active { background: rgba(233,69,96,.15); color: var(--accent); }

  #imp-crop-pane { flex: 1; display: flex; flex-direction: column; overflow: hidden; }
  #crop-canvas-wrap { flex: 1; display: flex; align-items: center; justify-content: center; background: #0d0d18; overflow: hidden; }
  #crop-canvas { display: block; }
  .crop-toolbar { padding: 5px 10px; border-top: 1px solid var(--border); display: flex; align-items: center; gap: 8px; flex-shrink: 0; font-size: .68rem; color: var(--muted); }
  #crop-info { flex: 1; font-family: var(--mono); }

  #imp-preview-pane { flex: 1; display: none; flex-direction: column; overflow: hidden; }
  #import-canvas-wrap { flex: 1; overflow: auto; display: flex; align-items: center; justify-content: center; background: repeating-conic-gradient(#222 0% 25%, #1a1a1a 0% 50%) 0 0 / 12px 12px; }
  #import-canvas { image-rendering: pixelated; }

  .modal-footer { padding: 12px 16px; border-top: 1px solid var(--border); display: flex; gap: 8px; justify-content: flex-end; flex-shrink: 0; }

  /* ── Crop mode bar ── */
  #crop-mode-bar {
    background: #1a1a30; border-bottom: 1px solid #e9456044;
    padding: 6px 14px; display: none; align-items: center; gap: 10px; flex-shrink: 0;
  }
  #crop-mode-bar.active { display: flex; }
</style>
@endpush

@section('content')
{{-- LEFT: sprite list --}}
<div class="sprite-list-panel">
  <div class="list-header">
    <span>Sprites</span>
    <button class="btn btn-primary" style="padding:3px 9px;font-size:.7rem" onclick="openNewSprite()">＋ New</button>
  </div>
  <div id="sprite-list-inner" style="overflow-y:auto;flex:1"></div>
</div>

{{-- CENTER: editor --}}
<div class="editor-panel">
  <div class="editor-toolbar" id="toolbar" style="display:none">
    <label>Zoom</label>
    <input type="range" id="zoom" min="2" max="20" value="8" style="width:80px">
    <span id="zoom-label">8×</span>
    <div style="width:1px;height:20px;background:var(--border);margin:0 4px"></div>
    <button class="btn btn-ghost" style="padding:4px 10px;font-size:.72rem" onclick="openImport()">📁 Import Image</button>
    <button class="btn btn-ghost" id="btn-crop" style="padding:4px 10px;font-size:.72rem" onclick="enterCropMode()">✂ Crop</button>
    <button class="btn btn-ghost" id="btn-eraser" style="padding:4px 10px;font-size:.72rem" onclick="selectEraser()">🧹 Eraser</button>
    <span id="grid-info"></span>
    <div id="char-frame-strip" class="char-frame-strip"></div>
  </div>
  <div id="crop-mode-bar">
    <span style="font-size:.75rem;color:var(--accent2)">✂ Drag to select region to keep</span>
    <span id="crop-sel-info" style="font-size:.7rem;font-family:var(--mono);color:var(--muted)"></span>
    <button class="btn btn-success" style="padding:4px 12px;font-size:.75rem;margin-left:auto" onclick="applyCrop()" id="btn-apply-crop" disabled>✅ Apply</button>
    <button class="btn btn-ghost"   style="padding:4px 10px;font-size:.75rem" onclick="exitCropMode()">✕ Cancel</button>
  </div>
  <div id="canvas-wrap">
    <div class="empty-state">
      <div class="icon">✏️</div>
      <div>Select a sprite from the left panel</div>
    </div>
  </div>
</div>

{{-- RIGHT: palette --}}
<div class="palette-panel">
  <div class="palette-header">Palette</div>
  <div class="palette-list" id="palette-list">
    <div style="color:var(--muted);font-size:.75rem;padding:8px">Select a sprite to see its palette</div>
  </div>
  <div class="palette-actions">
    <div id="footprint-box" style="display:none">
      <div style="font-size:.62rem;letter-spacing:.1em;color:var(--muted);text-transform:uppercase;margin-bottom:6px">World Footprint</div>
      <div class="footprint-grid">
        <div class="mfield">
          <label>Width (tiles)</label>
          <input id="footprint-w" type="number" min="1" max="16" value="1">
        </div>
        <div class="mfield">
          <label>Height (tiles)</label>
          <input id="footprint-h" type="number" min="1" max="16" value="1">
        </div>
      </div>
      <div style="font-size:.68rem;color:var(--muted);margin-top:5px">Controls how large the sprite appears in the world, independent from canvas cell detail.</div>
    </div>
    <div id="collider-box" style="display:none">
      <div style="font-size:.62rem;letter-spacing:.1em;color:var(--muted);text-transform:uppercase;margin:6px 0">Collider</div>
      <div class="footprint-grid">
        <div class="mfield">
          <label>X Offset (tiles)</label>
          <input id="collider-x" type="number" step="0.25" value="0">
        </div>
        <div class="mfield">
          <label>Y Offset (tiles)</label>
          <input id="collider-y" type="number" step="0.25" value="0">
        </div>
        <div class="mfield">
          <label>Width (tiles)</label>
          <input id="collider-w" type="number" step="0.25" min="0" value="0">
        </div>
        <div class="mfield">
          <label>Height (tiles)</label>
          <input id="collider-h" type="number" step="0.25" min="0" value="0">
        </div>
      </div>
      <div style="font-size:.68rem;color:var(--muted);margin-top:5px">Offsets and size are in map tiles. Set width or height to 0 to disable the collider.</div>
    </div>
    <button class="btn btn-primary" id="btn-save" disabled onclick="saveSprite()">💾 Save Sprite</button>
    <button class="btn btn-ghost"   id="btn-revert" disabled onclick="revertSprite()">↩ Revert</button>
  </div>
</div>

{{-- NEW SPRITE MODAL --}}
<div id="new-overlay" style="position:fixed;inset:0;background:rgba(0,0,0,.65);z-index:1000;display:none;align-items:center;justify-content:center">
  <div style="background:var(--panel);border:1px solid var(--border);border-radius:12px;width:360px;max-width:calc(100vw - 32px);overflow:hidden">
    <div class="modal-header">
      <h2>＋ New Sprite</h2>
      <button onclick="closeNewSprite()">✕</button>
    </div>
    <div style="padding:18px;display:flex;flex-direction:column;gap:14px">
      <div class="mfield">
        <label>Category</label>
        <select id="new-cat" onchange="onNewCatChange()" style="background:var(--bg);border:1px solid var(--border);border-radius:4px;color:var(--text);padding:6px 8px;font-size:.82rem;width:100%">
          <option value="buildings">Buildings</option>
          <option value="nature">Nature</option>
          <option value="props">Props</option>
          <option value="tiles">Tiles</option>
        </select>
      </div>
      <div class="mfield">
        <label>Name <span style="color:var(--muted);font-size:.65rem">(alphanumeric, no spaces)</span></label>
        <input id="new-name" type="text" placeholder="e.g. myBuilding" style="background:var(--bg);border:1px solid var(--border);border-radius:4px;color:var(--text);padding:6px 9px;font-size:.82rem;width:100%;outline:none" oninput="validateNewName(this)">
        <div id="new-name-err" style="font-size:.68rem;color:var(--accent);display:none;margin-top:2px"></div>
      </div>
      <div id="new-size-cell" style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
        <div class="mfield">
          <label>Canvas Width (cells)</label>
          <input id="new-w" type="number" value="32" min="2" max="128" oninput="updateNewSizeHint()" style="background:var(--bg);border:1px solid var(--border);border-radius:4px;color:var(--text);padding:6px 9px;font-size:.82rem;width:100%;outline:none">
        </div>
        <div class="mfield">
          <label>Canvas Height (cells)</label>
          <input id="new-h" type="number" value="32" min="2" max="128" oninput="updateNewSizeHint()" style="background:var(--bg);border:1px solid var(--border);border-radius:4px;color:var(--text);padding:6px 9px;font-size:.82rem;width:100%;outline:none">
        </div>
      </div>
      <div id="new-footprint-box">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
          <div class="mfield">
            <label>Footprint Width (tiles)</label>
            <input id="new-tw" type="number" value="2" min="1" max="16" oninput="updateNewSizeHint()" style="background:var(--bg);border:1px solid var(--border);border-radius:4px;color:var(--text);padding:6px 9px;font-size:.82rem;width:100%;outline:none">
          </div>
          <div class="mfield">
            <label>Footprint Height (tiles)</label>
            <input id="new-th" type="number" value="2" min="1" max="16" oninput="updateNewSizeHint()" style="background:var(--bg);border:1px solid var(--border);border-radius:4px;color:var(--text);padding:6px 9px;font-size:.82rem;width:100%;outline:none">
          </div>
        </div>
        <div id="new-size-hint" style="font-size:.7rem;color:var(--accent2);margin-top:5px">Canvas 32×32 cells • Footprint 2×2 tiles</div>
      </div>
      <div class="mfield">
        <label>Initial fill color <span style="color:var(--muted);font-size:.65rem">(key "a")</span></label>
        <div style="display:flex;gap:8px;align-items:center">
          <input id="new-color" type="color" value="#4a7c59" style="width:40px;height:30px;border:1px solid var(--border);border-radius:4px;background:none;cursor:pointer;padding:2px">
          <span style="font-size:.72rem;color:var(--muted)">Canvas will be filled with this color — paint over it</span>
        </div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeNewSprite()">Cancel</button>
      <button class="btn btn-primary" id="btn-new-create" onclick="createNewSprite()">Create</button>
    </div>
  </div>
</div>

{{-- IMPORT MODAL --}}
<div id="import-overlay">
  <div id="import-modal">
    <div class="modal-header">
      <h2>📁 Import Image as Sprite</h2>
      <button onclick="closeImport()">✕</button>
    </div>
    <div class="modal-body">
      <div class="modal-controls">

        <div>
          <div class="section-title">1. Upload Image</div>
          <div id="drop-zone">
            <input type="file" id="file-input" accept="image/*">
            <div class="dz-icon">📁</div>
            <p><strong>Click or drag</strong> an image</p>
            <div id="file-name"></div>
          </div>
        </div>

        <div>
          <div class="section-title">2. Import Scale</div>
          <div class="mfield">
            <label>Scale percentage</label>
            <div class="mfield-row">
              <input type="range" id="imp-scale-percent" min="10" max="100" value="100">
              <span class="val" id="imp-scale-percent-val">100%</span>
            </div>
          </div>
        </div>

        <div id="frame-split-opts" style="display:none">
          <div class="section-title">2b. Auto Split</div>
          <div class="mfield">
            <label style="display:flex;align-items:center;gap:8px">
              <input type="checkbox" id="imp-split-enabled" checked>
              <span>Auto-split character sheet</span>
            </label>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:8px">
            <div class="mfield">
              <label>Layout</label>
              <select id="imp-split-layout">
                <option value="strip">1x3 strip</option>
                <option value="grid3x3">3x3 directions</option>
              </select>
            </div>
            <div class="mfield"><label>Frames</label><input type="number" id="imp-split-count" value="3" min="2" max="8"></div>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:8px">
            <div class="mfield">
              <label>Direction Axis</label>
              <select id="imp-grid-axis">
                <option value="rows">Directions in rows</option>
                <option value="cols">Directions in columns</option>
              </select>
            </div>
            <div class="mfield">
              <label>Direction Order</label>
              <select id="imp-direction-order">
                <option value="Down,Side,Up">Down, Side, Up</option>
                <option value="Down,Up,Side">Down, Up, Side</option>
                <option value="Side,Down,Up">Side, Down, Up</option>
                <option value="Side,Up,Down">Side, Up, Down</option>
                <option value="Up,Down,Side">Up, Down, Side</option>
                <option value="Up,Side,Down">Up, Side, Down</option>
              </select>
            </div>
          </div>
          <div style="display:grid;grid-template-columns:1fr;gap:8px;margin-top:8px">
            <div class="mfield"><label>Target</label><div class="val" id="imp-split-target" style="text-align:left;min-width:0">Idle, Step 1, Step 2</div></div>
          </div>
        </div>

        <div id="color-opts">
          <div class="section-title">3. Colors</div>
          <div class="mfield"><label>Max colors</label><div class="mfield-row"><input type="range" id="imp-colors" min="2" max="32" value="12"><span class="val" id="imp-colors-val">12</span></div></div>
          <div class="mfield" style="margin-top:6px"><label>Alpha threshold</label><div class="mfield-row"><input type="range" id="imp-alpha" min="0" max="255" value="30"><span class="val" id="imp-alpha-val">30</span></div></div>
          <div class="mfield" style="margin-top:6px">
            <label>Key style</label>
            <select id="imp-charset">
              <option value="game">Game chars (h H s S b B …)</option>
              <option value="alpha">a–z A–Z</option>
              <option value="alphanum">a–z 0–9</option>
            </select>
          </div>
        </div>

        <div id="char-note" style="display:none;background:rgba(106,180,245,.08);border:1px solid rgba(106,180,245,.25);border-radius:6px;padding:10px;font-size:.72rem;color:#6ab4f5;line-height:1.5">
          Character frame — colors will be mapped to the nearest existing palette entry. Only pixel positions are changed.
        </div>

        <button class="btn btn-success" style="width:100%" id="btn-imp-convert" disabled onclick="importConvert()">⚡ Convert</button>
      </div>

      <div class="modal-preview">
        <div class="preview-pane-header">
          <div class="imp-tabs">
            <span class="imp-tab active" onclick="showImpTab('crop')">✂ Crop</span>
            <span class="imp-tab"        onclick="showImpTab('preview')">👁 Preview</span>
          </div>
          <span id="imp-info" style="color:var(--accent2);font-size:.65rem;margin-left:auto"></span>
        </div>

        {{-- Crop pane --}}
        <div id="imp-crop-pane">
          <div id="crop-canvas-wrap">
            <canvas id="crop-canvas"></canvas>
          </div>
          <div class="crop-toolbar">
            <span id="crop-info">Upload an image to begin cropping</span>
            <button class="btn btn-ghost" style="font-size:.75rem;padding:1px 7px;line-height:1.6" onclick="cropZoom(1/1.15)" title="Zoom out">−</button>
            <span id="crop-zoom-label" style="font-size:.68rem;font-family:var(--mono);color:var(--accent2);min-width:150px;text-align:center">100%</span>
            <button class="btn btn-ghost" style="font-size:.75rem;padding:1px 7px;line-height:1.6" onclick="cropZoom(1.15)" title="Zoom in">+</button>
            <button class="btn btn-ghost" style="font-size:.65rem;padding:2px 7px" onclick="fitView();drawCropCanvas()" title="Fit to view">⊡ Fit</button>
            <button class="btn btn-ghost" style="font-size:.65rem;padding:2px 7px" onclick="resetCrop()">⊠ Reset</button>
          </div>
        </div>

        {{-- Converted preview pane --}}
        <div id="imp-preview-pane">
          <div id="import-canvas-wrap">
            <canvas id="import-canvas"></canvas>
          </div>
        </div>
      </div>
    </div>

    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeImport()">Cancel</button>
      <button class="btn btn-primary" id="btn-imp-load" disabled onclick="loadImport()">✅ Load into Editor</button>
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script>
// ── Editor State ──
const GAME_UUID = '{{ $game->id }}';
const TILE_PX   = 16;   // sprite cells per game tile

function getSpriteTileScale(sprite = current) {
  if (sprite && !sprite.isDynamic && OBJ_CATS_NEW.has(sprite.category)) {
    const cols = sprite.rows?.[0]?.length ?? 0;
    const rows = sprite.rows?.length ?? 0;
    const tileWidth = Math.max(1, Number(sprite.tileWidth) || 1);
    const tileHeight = Math.max(1, Number(sprite.tileHeight) || 1);
    return {
      x: cols > 0 ? cols / tileWidth : TILE_PX,
      y: rows > 0 ? rows / tileHeight : TILE_PX,
    };
  }
  return { x: TILE_PX, y: TILE_PX };
}

function tileFrac(cells, axis = 'x', sprite = current) {
  const scale = getSpriteTileScale(sprite);
  const perTile = axis === 'y' ? scale.y : scale.x;
  if (!Number.isFinite(perTile) || perTile <= 0) return '0';
  const value = cells / perTile;
  return Number(value).toFixed(2).replace(/\.00$/, '').replace(/(\.\d)0$/, '$1');
}

function tileDims(w, h, sprite = current) { return `${tileFrac(w, 'x', sprite)}×${tileFrac(h, 'y', sprite)}t`; }
function footprintDims(w, h) { return `${w}×${h} tiles`; }
function tileNum(v) {
  return Number(v || 0).toFixed(2).replace(/\.00$/, '').replace(/(\.\d)0$/, '$1');
}
let spriteData   = null;
let current      = null;   // { category, name, rows (2D char array), palette, scale, tileWidth, tileHeight, isDynamic }
let selectedKey  = null;
let painting     = false;
let originalRows = null;
let pendingCharacterFrames = {};

// ── Crop mode state ──
let cropMode      = false;
let cropPad       = 0;      // cells of padding added around the sprite in crop mode
let cropSel       = null;   // { x1, y1, x2, y2 } in extended-canvas cell coords
let cropHandle    = null;   // 'nw'|'n'|'ne'|'e'|'se'|'s'|'sw'|'w'|'move'|null
let cropMoveStart = null;   // { cx, cy, sel } captured on move-drag start

const PLAYER_PAL = { hair: '#1d3955', body: '#3f8fd0', accent: '#f4d66f' };
const CHARACTER_FRAME_GROUPS = [
  { label: 'Down', frames: [{ name: 'downA', label: 'Idle' }, { name: 'downB', label: 'Step 1' }, { name: 'downC', label: 'Step 2' }] },
  { label: 'Side', frames: [{ name: 'sideA', label: 'Idle' }, { name: 'sideB', label: 'Step 1' }, { name: 'sideC', label: 'Step 2' }] },
  { label: 'Up',   frames: [{ name: 'upA',   label: 'Idle' }, { name: 'upB',   label: 'Step 1' }, { name: 'upC',   label: 'Step 2' }] },
];

const canvas      = (() => { const c = document.createElement('canvas'); c.id = 'grid-canvas'; return c; })();
const canvasWrap  = document.getElementById('canvas-wrap');
const toolbar     = document.getElementById('toolbar');
const zoomSlider  = document.getElementById('zoom');
const zoomLabel   = document.getElementById('zoom-label');
const gridInfo    = document.getElementById('grid-info');
const charFrameStrip = document.getElementById('char-frame-strip');
const paletteList = document.getElementById('palette-list');
const btnSave     = document.getElementById('btn-save');
const btnRevert   = document.getElementById('btn-revert');
const footprintBox = document.getElementById('footprint-box');
const footprintWInput = document.getElementById('footprint-w');
const footprintHInput = document.getElementById('footprint-h');
const colliderBox = document.getElementById('collider-box');
const colliderXInput = document.getElementById('collider-x');
const colliderYInput = document.getElementById('collider-y');
const colliderWInput = document.getElementById('collider-w');
const colliderHInput = document.getElementById('collider-h');

// ── Init ──
async function init() {
  spriteData = await apiGet(`{{ url('api/games') }}/${GAME_UUID}/sprite-data`);
  buildList();
}

function buildList() {
  const inner = document.getElementById('sprite-list-inner');
  inner.innerHTML = '';

  // Objects: buildings + nature + props merged under one header, label shows category tag
  const objHeader = document.createElement('div');
  objHeader.className = 'cat-header';
  objHeader.textContent = '📦 Objects';
  inner.appendChild(objHeader);
  const OBJ_CATS = [
    { key: 'buildings', tag: '🏠' },
    { key: 'nature',    tag: '🌳' },
    { key: 'props',     tag: '🪣' },
  ];
  const objEntries = [];
  OBJ_CATS.forEach(({ key, tag }) => {
    const data = spriteData[key];
    if (!data) return;
    Object.keys(data).forEach(n => objEntries.push({ key, n, tag }));
  });
  objEntries.sort((a, b) => a.n.localeCompare(b.n));
  objEntries.forEach(({ key, n, tag }) => inner.appendChild(makeItem(key, n, `${tag} ${n}`)));

  // Characters
  const charHeader = document.createElement('div');
  charHeader.className = 'cat-header';
  charHeader.textContent = '🧑 Characters';
  inner.appendChild(charHeader);
  if (spriteData.characters) {
    CHARACTER_FRAME_GROUPS.forEach(group => {
      const sub = document.createElement('div');
      sub.className = 'char-subheader';
      sub.textContent = group.label;
      inner.appendChild(sub);
      group.frames.forEach(frame => {
        inner.appendChild(makeItem('characters', frame.name, frame.label, group.label));
      });
    });
  }

  // Tiles
  const tileHeader = document.createElement('div');
  tileHeader.className = 'cat-header';
  tileHeader.textContent = '🗺️ Tiles';
  inner.appendChild(tileHeader);
  if (spriteData.tiles) {
    Object.keys(spriteData.tiles).forEach(n => inner.appendChild(makeItem('tiles', n, n)));
  }
}

function makeItem(category, id, label, meta = '') {
  const el = document.createElement('div');
  el.className = 'sprite-item';
  el.dataset.category = category;
  el.dataset.spriteId = id;
  el.textContent = meta ? `${meta} - ${label}` : label;
  el.addEventListener('click', () => loadSprite(category, id, el));
  return el;
}

function isCharacterFrame(name) {
  return CHARACTER_FRAME_GROUPS.some(group => group.frames.some(frame => frame.name === name));
}

function getCharacterFrameGroup(name) {
  return CHARACTER_FRAME_GROUPS.find(group => group.frames.some(frame => frame.name === name)) ?? null;
}

function getCharacterImportLayout() {
  return document.getElementById('imp-split-layout')?.value ?? 'strip';
}

function getImportDirectionAxis() {
  return document.getElementById('imp-grid-axis')?.value ?? 'rows';
}

function getImportDirectionOrder() {
  return (document.getElementById('imp-direction-order')?.value ?? 'Down,Side,Up').split(',');
}

function updateImportSplitTarget() {
  const charGroup = current?.isDynamic ? getCharacterFrameGroup(current.name) : null;
  const target = document.getElementById('imp-split-target');
  const count = document.getElementById('imp-split-count');
  const layout = document.getElementById('imp-split-layout');
  if (!target || !count || !layout) return;

  if (!charGroup) {
    target.textContent = 'Single frame';
    return;
  }

  if (layout.value === 'grid3x3') {
    count.value = 3;
    count.disabled = true;
    const axis = getImportDirectionAxis();
    const order = getImportDirectionOrder().join(', ');
    target.textContent = axis === 'rows'
      ? `Rows: ${order} · Cols: Idle, Step 1, Step 2`
      : `Cols: ${order} · Rows: Idle, Step 1, Step 2`;
    return;
  }

  count.disabled = false;
  count.value = charGroup.frames.length;
  target.textContent = charGroup.frames.map(frame => frame.label).join(', ');
}

function getImportScalePercent() {
  return clamp(parseInt(document.getElementById('imp-scale-percent')?.value) || 100, 10, 100);
}

function getScaledImportSize(sourceW, sourceH) {
  const scale = getImportScalePercent() / 100;
  return {
    w: clamp(Math.round(sourceW * scale), 2, 128),
    h: clamp(Math.round(sourceH * scale), 2, 128),
  };
}

function getCropGuideDivisions() {
  if (!current?.isDynamic || !document.getElementById('imp-split-enabled')?.checked) {
    return null;
  }

  const layout = getCharacterImportLayout();
  if (layout === 'grid3x3') {
    return { cols: 3, rows: 3 };
  }

  const count = Math.max(1, parseInt(document.getElementById('imp-split-count')?.value) || 3);
  return { cols: count, rows: 1 };
}

function getCropGuidePixelSummary() {
  if (!cropRect) return '';

  const guide = getCropGuideDivisions();
  const sourceW = Math.max(1, Math.round(guide ? (cropRect.w / guide.cols) : cropRect.w));
  const sourceH = Math.max(1, Math.round(guide ? (cropRect.h / guide.rows) : cropRect.h));
  const scaled = getScaledImportSize(sourceW, sourceH);
  const tileHint = ` (${tileDims(scaled.w, scaled.h)})`;

  if (scaled.w === sourceW && scaled.h === sourceH) {
    return `${sourceW}×${sourceH}px${tileHint}`;
  }

  return `${sourceW}×${sourceH}px → ${scaled.w}×${scaled.h}px${tileHint}`;
}

function getCharacterFrameRows(name) {
  const frames = spriteData?.characters?.frames ?? {};
  if (pendingCharacterFrames[name]) return pendingCharacterFrames[name];
  if (frames[name]) return frames[name];
  const fallback = name.endsWith('C') ? name.replace(/C$/, 'B') : name.replace(/B$/, 'A');
  if (pendingCharacterFrames[fallback]) return pendingCharacterFrames[fallback];
  if (frames[fallback]) return frames[fallback];
  const first = Object.values(frames)[0];
  return first ?? [];
}

function renderCharacterFrameStrip() {
  if (!current || current.category !== 'characters') {
    charFrameStrip.classList.remove('active');
    charFrameStrip.innerHTML = '';
    return;
  }

  charFrameStrip.innerHTML = '';
  charFrameStrip.classList.add('active');

  CHARACTER_FRAME_GROUPS.forEach(group => {
    const wrap = document.createElement('div');
    wrap.className = 'char-frame-group';

    const label = document.createElement('div');
    label.className = 'char-frame-group-label';
    label.textContent = group.label;
    wrap.appendChild(label);

    group.frames.forEach(frame => {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'char-frame-btn' + (current.name === frame.name ? ' active' : '');
      btn.textContent = frame.label;
      btn.addEventListener('click', () => {
        const target = document.querySelector(`.sprite-item[data-category="characters"][data-sprite-id="${frame.name}"]`);
        target?.click();
      });
      wrap.appendChild(btn);
    });

    charFrameStrip.appendChild(wrap);
  });
}

// ── Load sprite ──
function loadSprite(category, id, el) {
  if (current?.isDynamic && isCharacterFrame(current.name)) {
    pendingCharacterFrames[current.name] = current.rows.map(r => r.join(''));
  }
  document.querySelectorAll('.sprite-item').forEach(i => i.classList.remove('active'));
  el.classList.add('active');

  if (category === 'characters') {
    const charPal = buildCharPalette(spriteData.characters.palette);
    const rows2d  = getCharacterFrameRows(id).map(r => r.split(''));
    current = { category, name: id, rows: rows2d, palette: charPal, scale: 2, tileWidth: 1, tileHeight: 1, collider: null, isDynamic: true };
  } else {
    const sprite = spriteData[category][id];
    current = {
      category,
      name: id,
      rows: sprite.rows.map(r => r.split('')),
      palette: { ...sprite.palette },
      scale: sprite.scale ?? 2,
      tileWidth: Math.max(1, parseInt(sprite.tileWidth) || 1),
      tileHeight: Math.max(1, parseInt(sprite.tileHeight) || 1),
      collider: sprite.collider ? { ...sprite.collider } : null,
      isDynamic: false,
    };
  }

  originalRows        = current.rows.map(r => [...r]);
  selectedKey         = Object.keys(current.palette)[0] ?? '.';
  toolbar.style.display = 'flex';
  btnSave.disabled    = false;
  btnRevert.disabled  = false;

  renderCharacterFrameStrip();
  renderPalette();
  renderGrid();
  updateInfo();
}

function buildCharPalette(rawPal) {
  const out = {};
  Object.entries(rawPal).forEach(([k, v]) => {
    if (v.type === 'static')  out[k] = v.color;
    if (v.type === 'dynamic') out[k] = v.preview ?? PLAYER_PAL[v.ref] ?? '#888888';
  });
  return out;
}

// ── Grid ──
function zoom() { return parseInt(zoomSlider.value); }

function renderGrid() {
  if (!current) return;
  const { rows } = current;
  const cols = rows[0]?.length ?? 0;
  const Z    = zoom();
  const PAD  = cropMode ? cropPad : 0;
  const extC = cols + 2 * PAD;
  const extR = rows.length + 2 * PAD;

  if (!canvasWrap.contains(canvas)) { canvasWrap.innerHTML = ''; canvasWrap.appendChild(canvas); }

  canvas.width  = extC * Z;
  canvas.height = extR * Z;
  const ctx = canvas.getContext('2d');

  // Draw all cells (sprite pixels inside PAD zone, darker checkered outside)
  for (let ey = 0; ey < extR; ey++) {
    for (let ex = 0; ex < extC; ex++) {
      const sx = ex - PAD, sy = ey - PAD;
      const inSprite = sx >= 0 && sx < cols && sy >= 0 && sy < rows.length;
      let fill;
      if (inSprite) {
        const ch = rows[sy][sx];
        fill = ch === '.' ? ((ex+ey)%2===0 ? '#f6f6f6' : '#dddddd') : (current.palette[ch] ?? '#ff00ff');
      } else {
        fill = (ex+ey)%2===0 ? '#111120' : '#0d0d18';
      }
      ctx.fillStyle = fill;
      ctx.fillRect(ex*Z, ey*Z, Z, Z);
    }
  }

  if (Z >= 6) {
    ctx.strokeStyle = 'rgba(0,0,0,0.3)'; ctx.lineWidth = .5;
    for (let x = 0; x <= cols; x++) { ctx.beginPath(); ctx.moveTo((PAD+x)*Z, PAD*Z); ctx.lineTo((PAD+x)*Z, (PAD+rows.length)*Z); ctx.stroke(); }
    for (let y = 0; y <= rows.length; y++) { ctx.beginPath(); ctx.moveTo(PAD*Z, (PAD+y)*Z); ctx.lineTo((PAD+cols)*Z, (PAD+y)*Z); ctx.stroke(); }
  }

  if (!cropMode && current.collider && !current.isDynamic && OBJ_CATS_NEW.has(current.category)) {
    const scale = getSpriteTileScale(current);
    const unitFactorX = current.collider.units === 'pixels' ? (scale.x / TILE_PX) : scale.x;
    const unitFactorY = current.collider.units === 'pixels' ? (scale.y / TILE_PX) : scale.y;
    const cx = PAD + ((Number(current.collider.x) || 0) * unitFactorX);
    const cy = PAD + ((Number(current.collider.y) || 0) * unitFactorY);
    const cw = (Number(current.collider.width) || 0) * unitFactorX;
    const ch = (Number(current.collider.height) || 0) * unitFactorY;

    if (cw > 0 && ch > 0) {
      ctx.save();
      ctx.fillStyle = 'rgba(52, 211, 153, 0.18)';
      ctx.strokeStyle = '#22c55e';
      ctx.lineWidth = Math.max(2, Math.min(3, Z / 4));
      ctx.setLineDash(Z >= 8 ? [6, 4] : []);
      ctx.fillRect(cx * Z, cy * Z, cw * Z, ch * Z);
      ctx.strokeRect(cx * Z + 0.5, cy * Z + 0.5, cw * Z - 1, ch * Z - 1);
      ctx.restore();

      if (Z >= 8) {
        const lbl = `Collider ${tileNum(Number(current.collider.x) || 0)}, ${tileNum(Number(current.collider.y) || 0)} • ${tileNum(Number(current.collider.width) || 0)}×${tileNum(Number(current.collider.height) || 0)}t`;
        const fs = Math.max(10, Math.min(Z - 1, 13));
        ctx.font = `bold ${fs}px monospace`;
        const tw = ctx.measureText(lbl).width;
        const lx = cx * Z;
        const ly = Math.max(fs + 6, cy * Z - 8);
        ctx.fillStyle = 'rgba(12, 28, 20, 0.82)';
        ctx.fillRect(lx, ly - fs, tw + 10, fs + 8);
        ctx.fillStyle = '#86efac';
        ctx.fillText(lbl, lx + 5, ly + 1);
      }
    }
  }

  if (cropMode) {
    ctx.fillStyle = 'rgba(0,0,0,.55)';
    ctx.fillRect(0, 0, canvas.width, canvas.height);

    if (cropSel) {
      const nx1 = Math.min(cropSel.x1, cropSel.x2);
      const nx2 = Math.max(cropSel.x1, cropSel.x2);
      const ny1 = Math.min(cropSel.y1, cropSel.y2);
      const ny2 = Math.max(cropSel.y1, cropSel.y2);

      // Re-draw selected region undimmed
      for (let ey = ny1; ey <= ny2; ey++) {
        for (let ex = nx1; ex <= nx2; ex++) {
          const sx = ex - PAD, sy = ey - PAD;
          const inSprite = sx >= 0 && sx < cols && sy >= 0 && sy < rows.length;
          let fill;
          if (inSprite) {
            const ch = rows[sy][sx];
            fill = ch === '.' ? ((ex+ey)%2===0 ? '#f6f6f6' : '#dddddd') : (current.palette[ch] ?? '#ff00ff');
          } else {
            fill = (ex+ey)%2===0 ? '#f6f6f6' : '#dddddd'; // transparent padding preview
          }
          ctx.fillStyle = fill;
          ctx.fillRect(ex*Z, ey*Z, Z, Z);
        }
      }
      if (Z >= 6) {
        ctx.strokeStyle = 'rgba(0,0,0,.3)'; ctx.lineWidth = .5;
        for (let rx = nx1; rx <= nx2+1; rx++) { ctx.beginPath(); ctx.moveTo(rx*Z, ny1*Z); ctx.lineTo(rx*Z, (ny2+1)*Z); ctx.stroke(); }
        for (let ry = ny1; ry <= ny2+1; ry++) { ctx.beginPath(); ctx.moveTo(nx1*Z, ry*Z); ctx.lineTo((nx2+1)*Z, ry*Z); ctx.stroke(); }
      }

      // Original sprite boundary indicator
      ctx.save();
      ctx.strokeStyle = 'rgba(106,180,245,.5)';
      ctx.lineWidth = 1;
      ctx.setLineDash([3, 3]);
      ctx.strokeRect(PAD*Z + .5, PAD*Z + .5, cols*Z - 1, rows.length*Z - 1);
      ctx.restore();

      // Marching-ants border
      ctx.save();
      ctx.strokeStyle = '#ffffff';
      ctx.lineWidth = 2;
      ctx.setLineDash([5, 3]);
      ctx.strokeRect(nx1*Z + 1, ny1*Z + 1, (nx2-nx1+1)*Z - 2, (ny2-ny1+1)*Z - 2);
      ctx.restore();

      // Resize handles
      const HS = Math.max(4, Math.min(Math.floor(Z / 2), 7));
      ctx.strokeStyle = '#333';
      ctx.lineWidth = 1;
      Object.values(getCropHandlePositions()).forEach(({ x, y }) => {
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(x - HS, y - HS, HS * 2, HS * 2);
        ctx.strokeRect(x - HS + .5, y - HS + .5, HS * 2 - 1, HS * 2 - 1);
      });

      // Size label
      const sw_ = nx2 - nx1 + 1, sh_ = ny2 - ny1 + 1;
      const lbl = `${sw_}×${sh_} (${tileDims(sw_, sh_)})`;
      const fs  = Math.max(10, Math.min(Z - 1, 13));
      ctx.font  = `bold ${fs}px monospace`;
      ctx.textBaseline = 'middle';
      const tw  = ctx.measureText(lbl).width;
      const lcx = nx1*Z + (nx2-nx1+1)*Z/2;
      const lcy = ny1*Z + (ny2-ny1+1)*Z/2;
      ctx.fillStyle = 'rgba(0,0,0,.7)';
      ctx.fillRect(lcx - tw/2 - 4, lcy - fs/2 - 3, tw + 8, fs + 6);
      ctx.fillStyle = '#ffffff';
      ctx.fillText(lbl, lcx - tw/2, lcy);
    }
  }
}

function updateInfo() {
  if (!current) return;
  const w = current.rows[0]?.length ?? 0;
  const h = current.rows.length;
  const footprint = current.isDynamic ? '' : ` • ${footprintDims(current.tileWidth ?? 1, current.tileHeight ?? 1)}`;
  gridInfo.textContent = `${w}×${h} cells (${tileDims(w, h)})${footprint}`;
}

zoomSlider.addEventListener('input', () => { zoomLabel.textContent = zoomSlider.value + '×'; renderGrid(); });

// ── Paint ──
canvasWrap.addEventListener('wheel', e => e.stopPropagation(), { passive: true });

function cellFromEvent(e) {
  const rect = canvas.getBoundingClientRect();
  const Z = zoom();
  return {
    x: Math.floor((e.clientX - rect.left) * (canvas.width  / rect.width)  / Z),
    y: Math.floor((e.clientY - rect.top)  * (canvas.height / rect.height) / Z),
  };
}

function paintCell(e) {
  if (!current) return;
  const { x, y } = cellFromEvent(e);
  const { rows } = current;
  if (y < 0 || y >= rows.length || x < 0 || x >= rows[0].length) return;
  const key = e.button === 2 ? '.' : (selectedKey ?? '.');
  if (rows[y][x] === key) return;
  rows[y][x] = key;
  const Z = zoom(), ctx = canvas.getContext('2d');
  ctx.fillStyle = key === '.' ? ((x+y)%2===0 ? '#f6f6f6' : '#dddddd') : (current.palette[key] ?? '#ff00ff');
  ctx.fillRect(x*Z, y*Z, Z, Z);
  if (Z >= 6) { ctx.strokeStyle = 'rgba(0,0,0,0.3)'; ctx.lineWidth = .5; ctx.strokeRect(x*Z+.25, y*Z+.25, Z-.5, Z-.5); }
}

// ── Pointer-capture crop drag (works outside canvas bounds) ──
canvas.addEventListener('pointerdown', e => {
  if (!cropMode) return;
  e.preventDefault();
  const { x: px, y: py } = canvasPxFromEvent(e);
  const handle = hitSpriteCropHandle(px, py);
  if (!handle) return;
  cropHandle = handle;
  canvas.setPointerCapture(e.pointerId);
  if (handle === 'move') {
    cropMoveStart = { cx: Math.floor(px / zoom()), cy: Math.floor(py / zoom()), sel: { ...cropSel } };
  }
});
canvas.addEventListener('pointermove', e => {
  if (!cropMode) return;
  const { x: px, y: py } = canvasPxFromEvent(e);
  if (cropHandle) {
    applyCropDrag(cropHandle, px, py);
    updateCropInfo();
    renderGrid();
  } else {
    canvas.style.cursor = HANDLE_CURSORS[hitSpriteCropHandle(px, py)] ?? 'default';
  }
});
canvas.addEventListener('pointerup', e => {
  if (!cropMode || !cropHandle) return;
  canvas.releasePointerCapture(e.pointerId);
  cropHandle    = null;
  cropMoveStart = null;
  canvas.style.cursor = 'default';
});
canvas.addEventListener('pointercancel', () => {
  if (!cropMode) return;
  cropHandle    = null;
  cropMoveStart = null;
});

// ── Mouse events for painting (ignored in crop mode) ──
canvas.addEventListener('mousedown', e => {
  if (cropMode) return;
  e.preventDefault();
  painting = true;
  paintCell(e);
});
canvas.addEventListener('mousemove', e => {
  if (cropMode) {
    if (!cropHandle) {
      const { x: px, y: py } = canvasPxFromEvent(e);
      canvas.style.cursor = HANDLE_CURSORS[hitSpriteCropHandle(px, py)] ?? 'default';
    }
    return;
  }
  if (painting) paintCell(e);
});
canvas.addEventListener('mouseup',     () => { painting = false; });
canvas.addEventListener('mouseleave',  () => { painting = false; });
canvas.addEventListener('contextmenu', e => {
  if (cropMode) { e.preventDefault(); return; }
  e.preventDefault(); painting = true; paintCell(e);
});

// ── Palette ──
function selectEraser() {
  selectedKey = '.';
  renderPalette();
}

function renderPalette() {
  paletteList.innerHTML = '';
  footprintBox.style.display = current && !current.isDynamic ? '' : 'none';
  colliderBox.style.display = current && !current.isDynamic && OBJ_CATS_NEW.has(current.category) ? '' : 'none';
  if (current && !current.isDynamic) {
    footprintWInput.value = Math.max(1, parseInt(current.tileWidth) || 1);
    footprintHInput.value = Math.max(1, parseInt(current.tileHeight) || 1);
    const collider = current.collider ?? { x: 0, y: 0, width: 0, height: 0 };
    const factor = collider.units === 'pixels' ? TILE_PX : 1;
    colliderXInput.value = tileNum((Number(collider.x) || 0) / factor);
    colliderYInput.value = tileNum((Number(collider.y) || 0) / factor);
    colliderWInput.value = tileNum((Number(collider.width) || 0) / factor);
    colliderHInput.value = tileNum((Number(collider.height) || 0) / factor);
  }
  const eraserBtn = document.getElementById('btn-eraser');
  if (eraserBtn) eraserBtn.style.background = selectedKey === '.' ? 'rgba(233,69,96,.25)' : '';

  const eraseEl = document.createElement('div');
  eraseEl.className = 'pal-erase' + (selectedKey === '.' ? ' selected' : '');
  eraseEl.innerHTML = `<div class="erase-icon">✕</div><span style="font-size:.85rem;font-family:var(--mono);color:var(--muted);text-align:center">.</span><span class="pal-hex">transparent</span>`;
  eraseEl.addEventListener('click', () => { selectedKey = '.'; renderPalette(); });
  paletteList.appendChild(eraseEl);

  const sep = document.createElement('div');
  sep.style.cssText = 'height:1px;background:var(--border);margin:4px 0';
  paletteList.appendChild(sep);

  const isDynamic = current.isDynamic;
  const rawPal    = isDynamic ? (spriteData.characters.palette ?? {}) : null;

  Object.entries(current.palette).forEach(([key, color]) => {
    const entry = document.createElement('div');
    entry.className = 'pal-entry' + (key === selectedKey ? ' selected' : '');

    const swatch = document.createElement('div');
    swatch.className = 'pal-swatch';
    swatch.style.background = color;

    const keyEl = document.createElement('div');
    keyEl.className = 'pal-key';
    keyEl.textContent = key;

    const infoCol = document.createElement('div');
    infoCol.style.overflow = 'hidden';

    if (isDynamic && rawPal?.[key]?.type === 'dynamic') {
      const dynEl = document.createElement('div');
      dynEl.className = 'pal-dyn';
      dynEl.textContent = 'colors.' + rawPal[key].ref;
      infoCol.appendChild(dynEl);
    } else {
      const row = document.createElement('div');
      row.className = 'color-picker-row';
      const picker = document.createElement('input'); picker.type = 'color'; picker.value = color;
      const text   = document.createElement('input'); text.type = 'text';   text.value = color; text.maxLength = 7;
      picker.addEventListener('input', () => { text.value = picker.value; updatePaletteColor(key, picker.value, swatch); });
      text.addEventListener('input',   () => { if (/^#[0-9a-f]{6}$/i.test(text.value)) { picker.value = text.value; updatePaletteColor(key, text.value, swatch); } });
      row.append(picker, text);
      infoCol.appendChild(row);
    }

    entry.append(swatch, keyEl, infoCol);
    entry.addEventListener('click', e => { if (e.target.tagName === 'INPUT') return; selectedKey = key; renderPalette(); });
    paletteList.appendChild(entry);
  });

  if (!isDynamic) {
    const addBtn = document.createElement('button');
    addBtn.className = 'btn btn-ghost';
    addBtn.style.cssText = 'margin-top:8px;font-size:.72rem;padding:5px 8px';
    addBtn.textContent = '+ Add Color';
    addBtn.addEventListener('click', addPaletteColor);
    paletteList.appendChild(addBtn);
  }
}

function updatePaletteColor(key, color, swatch) {
  current.palette[key] = color;
  swatch.style.background = color;
  renderGrid();
}

function addPaletteColor() {
  const used = new Set(Object.keys(current.palette));
  const chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*';
  const newKey = [...chars].find(c => !used.has(c));
  if (!newKey) { toast('Palette is full', 'error'); return; }
  current.palette[newKey] = '#ff0000';
  selectedKey = newKey;
  renderPalette();
}

function updateFootprintFromInputs() {
  if (!current || current.isDynamic) return;
  current.tileWidth = Math.max(1, parseInt(footprintWInput.value) || 1);
  current.tileHeight = Math.max(1, parseInt(footprintHInput.value) || 1);
  updateInfo();
}

footprintWInput?.addEventListener('input', updateFootprintFromInputs);
footprintHInput?.addEventListener('input', updateFootprintFromInputs);

function updateColliderFromInputs() {
  if (!current || current.isDynamic || !OBJ_CATS_NEW.has(current.category)) return;
  const width = Math.max(0, parseFloat(colliderWInput.value) || 0);
  const height = Math.max(0, parseFloat(colliderHInput.value) || 0);
  if (width === 0 || height === 0) {
    current.collider = null;
    renderGrid();
    return;
  }
  current.collider = {
    x: parseFloat(colliderXInput.value) || 0,
    y: parseFloat(colliderYInput.value) || 0,
    width,
    height,
    units: 'tiles',
  };
  renderGrid();
}

colliderXInput?.addEventListener('input', updateColliderFromInputs);
colliderYInput?.addEventListener('input', updateColliderFromInputs);
colliderWInput?.addEventListener('input', updateColliderFromInputs);
colliderHInput?.addEventListener('input', updateColliderFromInputs);

// ── Crop mode ──
const HANDLE_CURSORS = {
  nw: 'nw-resize', n: 'n-resize', ne: 'ne-resize',
  e: 'e-resize', se: 'se-resize', s: 's-resize',
  sw: 'sw-resize', w: 'w-resize', move: 'move',
};

function canvasPxFromEvent(e) {
  const rect = canvas.getBoundingClientRect();
  return {
    x: (e.clientX - rect.left) * (canvas.width  / rect.width),
    y: (e.clientY - rect.top)  * (canvas.height / rect.height),
  };
}

function getCropHandlePositions() {
  if (!cropSel) return {};
  const Z      = zoom();
  const left   = cropSel.x1 * Z;
  const right  = (cropSel.x2 + 1) * Z;
  const top    = cropSel.y1 * Z;
  const bottom = (cropSel.y2 + 1) * Z;
  const midX   = (left + right) / 2;
  const midY   = (top + bottom) / 2;
  return {
    nw: { x: left,  y: top    }, n:  { x: midX,  y: top    }, ne: { x: right, y: top    },
    e:  { x: right, y: midY   },                               w:  { x: left,  y: midY   },
    sw: { x: left,  y: bottom }, s:  { x: midX,  y: bottom }, se: { x: right, y: bottom },
  };
}

function hitSpriteCropHandle(px, py) {
  if (!cropSel || !current) return null;
  const Z    = zoom();
  const cols = current.rows[0]?.length ?? 0;
  const rows = current.rows.length;
  const extC = cols + 2 * cropPad;
  const extR = rows + 2 * cropPad;
  const cx = Math.floor(px / Z);
  const cy = Math.floor(py / Z);
  if (cx < 0 || cy < 0 || cx >= extC || cy >= extR) return null;
  const { x1, y1, x2, y2 } = cropSel;
  // Edge zone: 1-cell band around each selection border
  const E = 1;
  const nearTop    = cy <= y1 + E;
  const nearBottom = cy >= y2 - E;
  const nearLeft   = cx <= x1 + E;
  const nearRight  = cx >= x2 - E;
  // Corners first
  if (nearTop    && nearLeft ) return 'nw';
  if (nearTop    && nearRight) return 'ne';
  if (nearBottom && nearLeft ) return 'sw';
  if (nearBottom && nearRight) return 'se';
  // Edges
  if (nearTop   ) return 'n';
  if (nearBottom) return 's';
  if (nearLeft  ) return 'w';
  if (nearRight ) return 'e';
  // Interior = move
  return 'move';
}


function applyCropDrag(handle, px, py) {
  const Z    = zoom();
  const cols = current.rows[0]?.length ?? 0;
  const rows = current.rows.length;
  const extC = cols + 2 * cropPad;
  const extR = rows + 2 * cropPad;
  const clX  = v => Math.max(0, Math.min(extC - 1, v));
  const clY  = v => Math.max(0, Math.min(extR - 1, v));
  const cx   = Math.floor(px / Z);
  const cy   = Math.floor(py / Z);
  if      (handle === 'nw') { cropSel.x1 = clX(Math.min(cx, cropSel.x2)); cropSel.y1 = clY(Math.min(cy, cropSel.y2)); }
  else if (handle === 'n' ) { cropSel.y1 = clY(Math.min(cy, cropSel.y2)); }
  else if (handle === 'ne') { cropSel.x2 = clX(Math.max(cx, cropSel.x1)); cropSel.y1 = clY(Math.min(cy, cropSel.y2)); }
  else if (handle === 'e' ) { cropSel.x2 = clX(Math.max(cx, cropSel.x1)); }
  else if (handle === 'se') { cropSel.x2 = clX(Math.max(cx, cropSel.x1)); cropSel.y2 = clY(Math.max(cy, cropSel.y1)); }
  else if (handle === 's' ) { cropSel.y2 = clY(Math.max(cy, cropSel.y1)); }
  else if (handle === 'sw') { cropSel.x1 = clX(Math.min(cx, cropSel.x2)); cropSel.y2 = clY(Math.max(cy, cropSel.y1)); }
  else if (handle === 'w' ) { cropSel.x1 = clX(Math.min(cx, cropSel.x2)); }
  else if (handle === 'move' && cropMoveStart) {
    const dx = cx - cropMoveStart.cx;
    const dy = cy - cropMoveStart.cy;
    const w  = cropMoveStart.sel.x2 - cropMoveStart.sel.x1;
    const h  = cropMoveStart.sel.y2 - cropMoveStart.sel.y1;
    let nx1  = Math.max(0, Math.min(extC - 1 - w, cropMoveStart.sel.x1 + dx));
    let ny1  = Math.max(0, Math.min(extR - 1 - h, cropMoveStart.sel.y1 + dy));
    cropSel.x1 = nx1; cropSel.x2 = nx1 + w;
    cropSel.y1 = ny1; cropSel.y2 = ny1 + h;
  }
}

function enterCropMode() {
  if (!current) return;
  const cols    = current.rows[0]?.length ?? 0;
  const rows    = current.rows.length;
  const PAD     = Math.max(8, Math.ceil(Math.max(cols, rows) / 4));
  cropPad       = PAD;
  cropMode      = true;
  cropHandle    = null;
  cropMoveStart = null;
  // Selection starts at the sprite bounds within the padded canvas
  cropSel       = { x1: PAD, y1: PAD, x2: PAD + cols - 1, y2: PAD + rows - 1 };
  document.getElementById('crop-mode-bar').classList.add('active');
  document.getElementById('btn-crop').style.display = 'none';
  updateCropInfo();
  renderGrid();
}

function exitCropMode() {
  cropMode      = false;
  cropPad       = 0;
  cropSel       = null;
  cropHandle    = null;
  cropMoveStart = null;
  canvas.style.cursor = 'crosshair';
  document.getElementById('crop-mode-bar').classList.remove('active');
  document.getElementById('btn-crop').style.display = '';
  renderGrid();
}

function updateCropInfo() {
  if (!cropSel) return;
  const w = cropSel.x2 - cropSel.x1 + 1;
  const h = cropSel.y2 - cropSel.y1 + 1;
  document.getElementById('crop-sel-info').textContent = `${w}×${h} cells (${tileDims(w, h)})`;
  document.getElementById('btn-apply-crop').disabled = w < 1 || h < 1;
}

function applyCrop() {
  if (!cropSel || !current) { exitCropMode(); return; }
  const { x1, y1, x2, y2 } = cropSel;
  const PAD  = cropPad;
  const cols = current.rows[0]?.length ?? 0;
  const rows = current.rows.length;
  const newRows = [];
  for (let ey = y1; ey <= y2; ey++) {
    const row = [];
    for (let ex = x1; ex <= x2; ex++) {
      const sx = ex - PAD, sy = ey - PAD;
      row.push(sy >= 0 && sy < rows && sx >= 0 && sx < cols ? current.rows[sy][sx] : '.');
    }
    newRows.push(row);
  }
  current.rows = newRows;
  exitCropMode();
  updateInfo();
  toast(`Resized to ${x2-x1+1} × ${y2-y1+1}`);
}

// ── Save / Revert ──
async function saveSprite() {
  if (!current) return;
  btnSave.disabled = true;
  let ok = true;
  let error = 'Save failed';

  if (current.isDynamic && Object.keys(pendingCharacterFrames).length > 0) {
    pendingCharacterFrames[current.name] = current.rows.map(r => r.join(''));
    const framesToSave = Object.fromEntries(
      Object.entries(pendingCharacterFrames).map(([name, rows]) => [name, [...rows]])
    );
    const res = await apiPut(`{{ url('api/games') }}/${GAME_UUID}/sprite-data`, {
      category: current.category,
      name: current.name,
      rows: current.rows.map(r => r.join('')),
      frames: framesToSave,
      palette: {},
      scale: current.scale,
    });
    const saved = new Set(res.saved ?? []);
    const missing = Object.keys(framesToSave).filter(name => !saved.has(name));
    ok = !!res.ok && missing.length === 0;
    error = res.error ?? (missing.length ? `Frames not saved: ${missing.join(', ')}` : error);
    if (ok && spriteData?.characters?.frames) {
      Object.assign(spriteData.characters.frames, framesToSave);
    }
  } else {
    const res = await apiPut(`{{ url('api/games') }}/${GAME_UUID}/sprite-data`, {
      category: current.category,
      name:     current.name,
      rows:     current.rows.map(r => r.join('')),
      palette:  current.isDynamic ? {} : current.palette,
      scale:    current.scale,
      tileWidth: current.isDynamic ? null : current.tileWidth,
      tileHeight: current.isDynamic ? null : current.tileHeight,
      colliderX: current.isDynamic || !current.collider ? null : current.collider.x,
      colliderY: current.isDynamic || !current.collider ? null : current.collider.y,
      colliderWidth: current.isDynamic || !current.collider ? null : current.collider.width,
      colliderHeight: current.isDynamic || !current.collider ? null : current.collider.height,
      colliderUnits: current.isDynamic || !current.collider ? null : (current.collider.units ?? 'tiles'),
    });
    ok = !!res.ok;
    error = res.error ?? error;
    if (ok) {
      if (current.isDynamic) {
        if (spriteData?.characters?.frames) {
          spriteData.characters.frames[current.name] = current.rows.map(r => r.join(''));
        }
      } else {
        spriteData[current.category] = spriteData[current.category] ?? {};
        spriteData[current.category][current.name] = {
          rows:    current.rows.map(r => r.join('')),
          palette: { ...current.palette },
          scale:   current.scale,
          tileWidth: current.tileWidth,
          tileHeight: current.tileHeight,
          collider: current.collider ? { ...current.collider } : null,
        };
      }
    }
  }
  btnSave.disabled = false;
  if (ok) {
    originalRows = current.rows.map(r => [...r]);
    pendingCharacterFrames = {};
    if (current.isNew) {
      current.isNew = false;
      const activeItem = document.querySelector('.sprite-item.active');
      if (activeItem) activeItem.textContent = current.name;
    }
    toast(`${current.name} saved!`);
  } else {
    toast(error, 'error');
  }
}

function revertSprite() {
  if (!originalRows) return;
  current.rows = originalRows.map(r => [...r]);
  renderGrid();
  toast('Reverted to saved state.');
}

// ── Keyboard ──
document.addEventListener('keydown', e => {
  if (!current || e.target.tagName === 'INPUT') return;
  if (e.key === 'e' || e.key === 'E') { selectedKey = '.'; renderPalette(); return; }
  if (e.key === 'Escape') closeImport();
  const keys = Object.keys(current.palette);
  const n = parseInt(e.key);
  if (!isNaN(n) && n >= 1 && n <= keys.length) { selectedKey = keys[n-1]; renderPalette(); }
});

// ═══════════════════════════════════════════════════════
// ── IMPORT FROM IMAGE ──
// ═══════════════════════════════════════════════════════
const CHARSETS = {
  game:     ['h','H','s','S','n','b','B','a','d','l','k','w','f','F','r','R','g','G','c','C','t','T','m','M','p','P','y','Y','e','E','i','I'],
  alpha:    [...'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ'],
  alphanum: [...'abcdefghijklmnopqrstuvwxyz0123456789'],
};

let importState = null;
let sourceImg   = null;
let cropRect    = null;   // { x, y, w, h } in image pixel coords
let cropDrag    = null;   // crop resize/move drag
let panDrag     = null;   // pan drag
let dispScale   = 1;      // base scale: canvas px per image px at "fit" zoom
let viewScale   = 1;      // current zoom
let viewPanX    = 0;      // image pixel at canvas left edge
let viewPanY    = 0;      // image pixel at canvas top edge

const impCanvas     = document.getElementById('import-canvas');
const impCanvasWrap = document.getElementById('import-canvas-wrap');
const impInfo       = document.getElementById('imp-info');
const cropCanvas    = document.getElementById('crop-canvas');
const cropCtx       = cropCanvas.getContext('2d');
const btnImpConvert = document.getElementById('btn-imp-convert');
const btnImpLoad    = document.getElementById('btn-imp-load');
const HANDLE_R      = 6;

// ── Tab switching ──
function showImpTab(tab) {
  document.querySelectorAll('.imp-tab').forEach((t, i) => t.classList.toggle('active', ['crop','preview'][i] === tab));
  document.getElementById('imp-crop-pane').style.display    = tab === 'crop'    ? 'flex' : 'none';
  document.getElementById('imp-preview-pane').style.display = tab === 'preview' ? 'flex' : 'none';
}

function openImport() {
  if (!current) return;
  const charGroup = current.isDynamic ? getCharacterFrameGroup(current.name) : null;
  document.getElementById('imp-scale-percent').value = 100;
  document.getElementById('imp-scale-percent-val').textContent = '100%';
  document.getElementById('color-opts').style.display = current.isDynamic ? 'none' : '';
  document.getElementById('char-note').style.display  = current.isDynamic ? '' : 'none';
  document.getElementById('frame-split-opts').style.display = charGroup ? '' : 'none';
  document.getElementById('imp-split-enabled').checked = !!charGroup;
  document.getElementById('imp-split-layout').value = 'strip';
  document.getElementById('imp-grid-axis').value = 'rows';
  document.getElementById('imp-direction-order').value = 'Down,Side,Up';
  document.getElementById('imp-split-count').value = charGroup ? charGroup.frames.length : 3;
  updateImportSplitTarget();
  importState = null;
  btnImpLoad.disabled = true;
  impInfo.textContent = '';
  impCanvas.width = 1; impCanvas.height = 1;
  showImpTab('crop');
  document.getElementById('import-overlay').classList.add('open');
}

function closeImport() {
  document.getElementById('import-overlay').classList.remove('open');
}

function shouldSplitCharacterImport() {
  return !!(current?.isDynamic && getCharacterFrameGroup(current.name) && document.getElementById('imp-split-enabled')?.checked);
}

document.getElementById('imp-split-layout')?.addEventListener('change', () => { updateImportSplitTarget(); drawCropCanvas(); });
document.getElementById('imp-split-count')?.addEventListener('input', () => { updateImportSplitTarget(); drawCropCanvas(); });
document.getElementById('imp-grid-axis')?.addEventListener('change', () => { updateImportSplitTarget(); drawCropCanvas(); });
document.getElementById('imp-direction-order')?.addEventListener('change', () => { updateImportSplitTarget(); drawCropCanvas(); });
document.getElementById('imp-split-enabled')?.addEventListener('change', () => drawCropCanvas());

document.getElementById('import-overlay').addEventListener('click', e => {
  if (e.target === document.getElementById('import-overlay')) closeImport();
});

// Drop zone
const dropZone = document.getElementById('drop-zone');
dropZone.addEventListener('dragover',  e => { e.preventDefault(); dropZone.classList.add('drag-over'); });
dropZone.addEventListener('dragleave', () => dropZone.classList.remove('drag-over'));
dropZone.addEventListener('drop',      e => { e.preventDefault(); dropZone.classList.remove('drag-over'); if (e.dataTransfer.files[0]) loadFile(e.dataTransfer.files[0]); });
document.getElementById('file-input').addEventListener('change', function() { if (this.files[0]) loadFile(this.files[0]); });

function loadFile(file) {
  if (!file.type.startsWith('image/')) return;
  document.getElementById('file-name').textContent = file.name;
  const url = URL.createObjectURL(file);
  const img = new Image();
  img.onload = () => {
    sourceImg = img;
    cropRect  = tileSquareCrop(img.naturalWidth, img.naturalHeight);
    initCropCanvas();
    drawCropCanvas();
    btnImpConvert.disabled = false;
    showImpTab('crop');
  };
  img.src = url;
}

function initCropCanvas() {
  const wrap = document.getElementById('crop-canvas-wrap');
  const W = wrap.clientWidth  || 460;
  const H = wrap.clientHeight || 310;
  cropCanvas.width  = W;
  cropCanvas.height = H;
  dispScale = Math.min(W / sourceImg.naturalWidth, H / sourceImg.naturalHeight);
  fitView();
}

function fitView() {
  viewScale = dispScale;
  viewPanX  = -(cropCanvas.width  / viewScale - sourceImg.naturalWidth)  / 2;
  viewPanY  = -(cropCanvas.height / viewScale - sourceImg.naturalHeight) / 2;
  updateZoomLabel();
}

function clampPan() {
  const visW = cropCanvas.width  / viewScale;
  const visH = cropCanvas.height / viewScale;
  viewPanX = clamp(viewPanX, -visW * 0.25, sourceImg.naturalWidth  - visW * 0.75);
  viewPanY = clamp(viewPanY, -visH * 0.25, sourceImg.naturalHeight - visH * 0.75);
}

function updateZoomLabel() {
  const el = document.getElementById('crop-zoom-label');
  if (!el) return;
  const zoomText = Math.round(viewScale / dispScale * 100) + '%';
  const pixelText = getCropGuidePixelSummary();
  el.textContent = pixelText ? `${zoomText} · ${pixelText}` : zoomText;
}

function imgToCanvas(ix, iy) { return { cx:(ix-viewPanX)*viewScale, cy:(iy-viewPanY)*viewScale }; }
function canvasToImg(cx, cy) { return { ix: cx/viewScale+viewPanX,  iy: cy/viewScale+viewPanY  }; }

function tileSquareCrop(iW, iH) {
  if (current?.category === 'tiles') {
    const size = Math.min(iW, iH);
    return { x: Math.floor((iW - size) / 2), y: Math.floor((iH - size) / 2), w: size, h: size };
  }
  return { x: 0, y: 0, w: iW, h: iH };
}

function resetCrop() {
  if (!sourceImg) return;
  cropRect = tileSquareCrop(sourceImg.naturalWidth, sourceImg.naturalHeight);
  fitView();
  drawCropCanvas();
}

// ── Crop canvas drawing ──
function drawCropCanvas() {
  if (!sourceImg || !cropRect) return;
  updateZoomLabel();
  const W = cropCanvas.width, H = cropCanvas.height;
  const { x, y, w, h } = cropRect;

  cropCtx.fillStyle = '#0d0d18';
  cropCtx.fillRect(0, 0, W, H);
  cropCtx.drawImage(sourceImg,
    -viewPanX * viewScale, -viewPanY * viewScale,
    sourceImg.naturalWidth * viewScale, sourceImg.naturalHeight * viewScale);

  const { cx:rx,  cy:ry  } = imgToCanvas(x,   y);
  const { cx:rx2, cy:ry2 } = imgToCanvas(x+w, y+h);
  const rw = rx2-rx, rh = ry2-ry;

  cropCtx.fillStyle = 'rgba(0,0,0,.55)';
  cropCtx.fillRect(0, 0, W, ry);
  cropCtx.fillRect(0, ry, rx, rh);
  cropCtx.fillRect(rx+rw, ry, W-rx-rw, rh);
  cropCtx.fillRect(0, ry+rh, W, H-ry-rh);

  const guide = getCropGuideDivisions();
  if (guide) {
    cropCtx.save();
    cropCtx.strokeStyle = 'rgba(255,255,255,.95)';
    cropCtx.lineWidth = 1.5;
    cropCtx.setLineDash([]);

    for (let i = 1; i < guide.cols; i++) {
      cropCtx.beginPath();
      cropCtx.moveTo(rx + (rw * i / guide.cols), ry);
      cropCtx.lineTo(rx + (rw * i / guide.cols), ry + rh);
      cropCtx.stroke();
    }

    for (let i = 1; i < guide.rows; i++) {
      cropCtx.beginPath();
      cropCtx.moveTo(rx, ry + (rh * i / guide.rows));
      cropCtx.lineTo(rx + rw, ry + (rh * i / guide.rows));
      cropCtx.stroke();
    }

    cropCtx.restore();
  }

  cropCtx.strokeStyle = '#fff'; cropCtx.lineWidth = 1.5;
  cropCtx.strokeRect(rx, ry, rw, rh);

  getCropHandles().forEach(hnd => {
    cropCtx.beginPath(); cropCtx.arc(hnd.cx, hnd.cy, HANDLE_R, 0, Math.PI*2);
    cropCtx.fillStyle = '#fff'; cropCtx.strokeStyle = 'rgba(0,0,0,.5)'; cropCtx.lineWidth = 1;
    cropCtx.fill(); cropCtx.stroke();
  });

  document.getElementById('crop-info').textContent =
    `${Math.round(x)},${Math.round(y)}  ${Math.round(w)}×${Math.round(h)} px`;
}

function getCropHandles() {
  const { x, y, w, h } = cropRect;
  const { cx:rx,  cy:ry  } = imgToCanvas(x,   y);
  const { cx:rx2, cy:ry2 } = imgToCanvas(x+w, y+h);
  const rw = rx2-rx, rh = ry2-ry;
  return [
    { type:'nw', cx:rx,      cy:ry      }, { type:'n', cx:rx+rw/2, cy:ry      },
    { type:'ne', cx:rx+rw,   cy:ry      }, { type:'e', cx:rx+rw,   cy:ry+rh/2 },
    { type:'se', cx:rx+rw,   cy:ry+rh   }, { type:'s', cx:rx+rw/2, cy:ry+rh   },
    { type:'sw', cx:rx,      cy:ry+rh   }, { type:'w', cx:rx,      cy:ry+rh/2 },
  ];
}

function hitCropHandle(mx, my) {
  if (!cropRect) return null;
  for (const hnd of getCropHandles()) {
    const dx=mx-hnd.cx, dy=my-hnd.cy;
    if (dx*dx+dy*dy <= (HANDLE_R+3)*(HANDLE_R+3)) return hnd.type;
  }
  const { cx:rx, cy:ry } = imgToCanvas(cropRect.x, cropRect.y);
  const { cx:rx2,cy:ry2 } = imgToCanvas(cropRect.x+cropRect.w, cropRect.y+cropRect.h);
  if (mx>=rx && mx<=rx2 && my>=ry && my<=ry2) return 'move';
  return null;
}

const CROP_CURSORS = {
  nw:'nw-resize', n:'n-resize', ne:'ne-resize', e:'e-resize',
  se:'se-resize', s:'s-resize', sw:'sw-resize', w:'w-resize', move:'move',
};

function cropMouse(e) {
  const rect = cropCanvas.getBoundingClientRect();
  return {
    mx: (e.clientX - rect.left) * (cropCanvas.width  / rect.width),
    my: (e.clientY - rect.top)  * (cropCanvas.height / rect.height),
  };
}

cropCanvas.addEventListener('mousedown', e => {
  if (!sourceImg) return;
  const { mx, my } = cropMouse(e);
  if (e.button === 1) {
    panDrag = { startMX:mx, startMY:my, startPanX:viewPanX, startPanY:viewPanY };
    e.preventDefault(); return;
  }
  if (!cropRect) return;
  const type = hitCropHandle(mx, my);
  if (type) {
    cropDrag = { type, startMX:mx, startMY:my, startCrop:{...cropRect} };
  } else {
    panDrag = { startMX:mx, startMY:my, startPanX:viewPanX, startPanY:viewPanY };
  }
  e.preventDefault();
});

cropCanvas.addEventListener('mousemove', e => {
  const { mx, my } = cropMouse(e);

  if (panDrag) {
    viewPanX = panDrag.startPanX - (mx - panDrag.startMX) / viewScale;
    viewPanY = panDrag.startPanY - (my - panDrag.startMY) / viewScale;
    clampPan();
    drawCropCanvas();
    cropCanvas.style.cursor = 'grabbing';
    return;
  }

  if (cropDrag) {
    const dxImg = (mx - cropDrag.startMX) / viewScale;
    const dyImg = (my - cropDrag.startMY) / viewScale;
    const sc = cropDrag.startCrop;
    const iW = sourceImg.naturalWidth, iH = sourceImg.naturalHeight;
    let { x, y, w, h } = sc;
    switch (cropDrag.type) {
      case 'move': x=clamp(sc.x+dxImg,0,iW-w);       y=clamp(sc.y+dyImg,0,iH-h); break;
      case 'nw': { const nx=clamp(sc.x+dxImg,0,sc.x+sc.w-1); w=sc.w+(sc.x-nx); x=nx;
                   const ny=clamp(sc.y+dyImg,0,sc.y+sc.h-1); h=sc.h+(sc.y-ny); y=ny; break; }
      case 'n':  { const ny=clamp(sc.y+dyImg,0,sc.y+sc.h-1); h=sc.h+(sc.y-ny); y=ny; break; }
      case 'ne': { w=clamp(sc.w+dxImg,1,iW-sc.x);
                   const ny=clamp(sc.y+dyImg,0,sc.y+sc.h-1); h=sc.h+(sc.y-ny); y=ny; break; }
      case 'e':  { w=clamp(sc.w+dxImg,1,iW-sc.x); break; }
      case 'se': { w=clamp(sc.w+dxImg,1,iW-sc.x); h=clamp(sc.h+dyImg,1,iH-sc.y); break; }
      case 's':  { h=clamp(sc.h+dyImg,1,iH-sc.y); break; }
      case 'sw': { const nx=clamp(sc.x+dxImg,0,sc.x+sc.w-1); w=sc.w+(sc.x-nx); x=nx;
                   h=clamp(sc.h+dyImg,1,iH-sc.y); break; }
      case 'w':  { const nx=clamp(sc.x+dxImg,0,sc.x+sc.w-1); w=sc.w+(sc.x-nx); x=nx; break; }
    }
    if (current?.category === 'tiles' && cropDrag.type !== 'move') {
      const size = Math.max(1, Math.min(w, h));
      const anchorRight  = cropDrag.type === 'nw' || cropDrag.type === 'sw' || cropDrag.type === 'w';
      const anchorBottom = cropDrag.type === 'nw' || cropDrag.type === 'ne' || cropDrag.type === 'n';
      x = clamp(anchorRight  ? (sc.x + sc.w - size) : sc.x, 0, iW - size);
      y = clamp(anchorBottom ? (sc.y + sc.h - size) : sc.y, 0, iH - size);
      w = size; h = size;
    }
    cropRect = { x, y, w:Math.max(1,w), h:Math.max(1,h) };
    drawCropCanvas();
    return;
  }

  const type = hitCropHandle(mx, my);
  cropCanvas.style.cursor = type ? (CROP_CURSORS[type] ?? 'default') : 'grab';
});

cropCanvas.addEventListener('mouseup',    () => { cropDrag = null; panDrag = null; });
cropCanvas.addEventListener('mouseleave', () => { cropDrag = null; panDrag = null; });

// ── Wheel zoom ──
cropCanvas.addEventListener('wheel', e => {
  e.preventDefault();
  if (!sourceImg) return;
  const { mx, my } = cropMouse(e);
  const { ix, iy } = canvasToImg(mx, my);
  const factor = e.deltaY < 0 ? 1.15 : 1/1.15;
  viewScale = clamp(viewScale * factor, dispScale * 0.5, dispScale * 16);
  viewPanX  = ix - mx / viewScale;
  viewPanY  = iy - my / viewScale;
  clampPan();
  updateZoomLabel();
  drawCropCanvas();
}, { passive: false });

// ── Zoom buttons (called from toolbar) ──
function cropZoom(factor) {
  if (!sourceImg) return;
  const cx = cropCanvas.width/2, cy = cropCanvas.height/2;
  const { ix, iy } = canvasToImg(cx, cy);
  viewScale = clamp(viewScale * factor, dispScale * 0.5, dispScale * 16);
  viewPanX  = ix - cx / viewScale;
  viewPanY  = iy - cy / viewScale;
  clampPan();
  updateZoomLabel();
  drawCropCanvas();
}

document.getElementById('imp-colors').addEventListener('input', function() { document.getElementById('imp-colors-val').textContent = this.value; });
document.getElementById('imp-alpha').addEventListener('input',  function() { document.getElementById('imp-alpha-val').textContent  = this.value; });
document.getElementById('imp-scale-percent').addEventListener('input', function() {
  document.getElementById('imp-scale-percent-val').textContent = `${this.value}%`;
});

function importConvert() {
  if (!sourceImg || !current) return;
  const { x: cx, y: cy, w: cw, h: ch } = cropRect ?? { x:0, y:0, w:sourceImg.naturalWidth, h:sourceImg.naturalHeight };
  const alpha = parseInt(document.getElementById('imp-alpha').value);

  if (shouldSplitCharacterImport()) {
    const layout = getCharacterImportLayout();
    const targets = [];
    if (layout === 'grid3x3') {
      getImportDirectionOrder().forEach(label => {
        CHARACTER_FRAME_GROUPS.find(group => group.label === label)?.frames.forEach(frame => targets.push(frame.name));
      });
    } else {
      const charGroup = getCharacterFrameGroup(current.name);
      (charGroup?.frames ?? []).forEach(frame => targets.push(frame.name));
    }

    const regions = buildImportRegions(cx, cy, cw, ch, layout, targets.length);
    const frames = [];
    for (let i = 0; i < regions.length; i++) {
      const region = regions[i];
      const { w: frameW, h: frameH } = getScaledImportSize(region.w, region.h);
      const converted = convertImportRegion(region.x, region.y, region.w, region.h, frameW, frameH, alpha);
      if (!converted) return;
      frames.push({ ...converted, target: targets[i] ?? current.name });
    }

    importState = { frames, w: frames[0]?.w ?? 0, h: frames[0]?.h ?? 0, layout, targets };
    renderImportPreview();
    btnImpLoad.disabled = false;
    showImpTab('preview');
    return;
  }

  const { w: targetW, h: targetH } = getScaledImportSize(cw, ch);
  const fallbackConverted = convertImportRegion(cx, cy, cw, ch, targetW, targetH, alpha);
  if (fallbackConverted) {
    importState = fallbackConverted;
    renderImportPreview();
    btnImpLoad.disabled = false;
    showImpTab('preview');
    return;
  }
}

function renderImportPreview() {
  if (importState?.frames?.length) {
    const frames = importState.frames;
    const zoom = Math.max(1, Math.min(20, Math.floor(380 / Math.max(importState.w, importState.h))));
    impCanvasWrap.innerHTML = '';
    impCanvasWrap.style.display = 'flex';
    impCanvasWrap.style.alignItems = 'center';
    impCanvasWrap.style.justifyContent = 'center';
    impCanvasWrap.style.gap = '14px';
    impCanvasWrap.style.flexWrap = 'wrap';

    frames.forEach((frameState, index) => {
      const card = document.createElement('div');
      card.style.display = 'flex';
      card.style.flexDirection = 'column';
      card.style.alignItems = 'center';
      card.style.gap = '6px';

      const label = document.createElement('div');
      label.style.cssText = 'font-size:.68rem;color:var(--muted)';
      label.textContent = importState.layout === 'grid3x3'
        ? `${frameState.target.replace(/([A-Z])/g, ' $1').replace(/^./, c => c.toUpperCase()).replace('Side ', 'Side - ')}`
        : (getCharacterFrameGroup(current.name)?.frames?.[index]?.label ?? `Frame ${index + 1}`);

      card.append(label, makeImportPreviewCanvas(frameState, zoom));
      impCanvasWrap.appendChild(card);
    });

    impInfo.textContent = `${importState.w}x${importState.h} cells · ${frames.length} frames`;
    return;
  }

  const { grid, w, h, palette } = importState;
  const zoom = Math.max(1, Math.min(20, Math.floor(380 / Math.max(w, h))));
  if (!impCanvasWrap.contains(impCanvas)) {
    impCanvasWrap.innerHTML = '';
    impCanvasWrap.appendChild(impCanvas);
  }
  impCanvas.width  = w * zoom;
  impCanvas.height = h * zoom;
  const ctx = impCanvas.getContext('2d');
  for (let y = 0; y < h; y++) {
    for (let x = 0; x < w; x++) {
      const idx = grid[y*w+x];
      if (idx === -1) {
        ctx.fillStyle = (x+y)%2===0 ? '#f6f6f6' : '#dddddd';
      } else {
        const c = palette[idx].color;
        ctx.fillStyle = Array.isArray(c) ? `rgb(${c[0]},${c[1]},${c[2]})` : palette[idx].hex;
      }
      ctx.fillRect(x*zoom, y*zoom, zoom, zoom);
    }
  }
  impInfo.textContent = `${w}×${h} cells · ${palette.length} colors`;
}

function loadImport() {
  if (!importState || !current) return;

  if (importState?.frames?.length) {
    importState.frames.forEach(frameState => {
      const rows = gridToRowsStrings(frameState);
      if (frameState.target && current.isDynamic) {
        spriteData.characters.frames[frameState.target] = rows;
        pendingCharacterFrames[frameState.target] = rows;
      }
    });

    if (current.isDynamic) {
      current.rows = getCharacterFrameRows(current.name).map(r => r.split(''));
      originalRows = current.rows.map(r => [...r]);
      closeImport();
      renderGrid();
      renderPalette();
      updateInfo();
      toast(importState.layout === 'grid3x3'
        ? 'Loaded full 3x3 character sheet. Hit Save to write all directions.'
        : `Loaded ${importState.frames.length} split frames. Hit Save to write the full direction.`);
      return;
    }
  }

  const { grid, w, h, palette } = importState;

  // Build new rows
  const rows = [];
  for (let y = 0; y < h; y++) {
    let row = '';
    for (let x = 0; x < w; x++) {
      const idx = grid[y*w+x];
      row += idx === -1 ? '.' : palette[idx].char;
    }
    rows.push(row.split(''));
  }
  current.rows = rows;

  if (!current.isDynamic) {
    // Rebuild palette (deduplicate by char)
    const newPal = {};
    palette.forEach(e => { if (!newPal[e.char]) newPal[e.char] = e.hex; });
    current.palette = newPal;
    selectedKey = Object.keys(newPal)[0] ?? '.';
  }

  closeImport();
  renderGrid();
  renderPalette();
  updateInfo();
  toast(`Loaded ${w}×${h} image into editor — remember to Save!`);
}

// ── Color utils ──
function buildImportRegions(cx, cy, cw, ch, layout, count) {
  if (layout === 'grid3x3' && count >= 9) {
    const regions = [];
    const axis = getImportDirectionAxis();
    const cellW = Math.max(1, Math.floor(cw / 3));
    const cellH = Math.max(1, Math.floor(ch / 3));
    const startX = cx + Math.floor((cw - cellW * 3) / 2);
    const startY = cy + Math.floor((ch - cellH * 3) / 2);
    if (axis === 'rows') {
      for (let row = 0; row < 3; row++) {
        for (let col = 0; col < 3; col++) {
          regions.push({
            x: startX + cellW * col,
            y: startY + cellH * row,
            w: cellW,
            h: cellH,
          });
        }
      }
    } else {
      for (let col = 0; col < 3; col++) {
        for (let row = 0; row < 3; row++) {
          regions.push({
            x: startX + cellW * col,
            y: startY + cellH * row,
            w: cellW,
            h: cellH,
          });
        }
      }
    }
    return regions;
  }

  const safeCount = Math.max(1, count);
  const cellW = Math.max(1, Math.floor(cw / safeCount));
  const startX = cx + Math.floor((cw - cellW * safeCount) / 2);
  return Array.from({ length: safeCount }, (_, index) => ({
    x: startX + cellW * index,
    y: cy,
    w: cellW,
    h: ch,
  }));
}

function getOpaqueBounds(pixels, W, H) {
  let minX = W;
  let minY = H;
  let maxX = -1;
  let maxY = -1;

  for (let y = 0; y < H; y++) {
    for (let x = 0; x < W; x++) {
      if (!pixels[y * W + x]) continue;
      if (x < minX) minX = x;
      if (y < minY) minY = y;
      if (x > maxX) maxX = x;
      if (y > maxY) maxY = y;
    }
  }

  if (maxX < minX || maxY < minY) return null;
  return { minX, minY, maxX, maxY, width: maxX - minX + 1, height: maxY - minY + 1 };
}

function repositionOpaquePixels(pixels, W, H, options = {}) {
  const bounds = getOpaqueBounds(pixels, W, H);
  if (!bounds) return pixels;

  const {
    centerX = true,
    centerY = true,
    bottomAlign = false,
  } = options;

  const targetMinX = centerX
    ? Math.floor((W - bounds.width) / 2)
    : bounds.minX;
  const targetMinY = bottomAlign
    ? Math.max(0, H - bounds.height)
    : centerY
      ? Math.floor((H - bounds.height) / 2)
      : bounds.minY;

  const dx = targetMinX - bounds.minX;
  const dy = targetMinY - bounds.minY;
  if (!dx && !dy) return pixels;

  const shifted = new Array(W * H).fill(null);
  for (let y = 0; y < H; y++) {
    for (let x = 0; x < W; x++) {
      const pixel = pixels[y * W + x];
      if (!pixel) continue;
      const nx = x + dx;
      const ny = y + dy;
      if (nx < 0 || nx >= W || ny < 0 || ny >= H) continue;
      shifted[ny * W + nx] = pixel;
    }
  }
  return shifted;
}

function convertImportRegion(cx, cy, cw, ch, W, H, alpha) {
  const sourceW = Math.max(1, Math.round(cw));
  const sourceH = Math.max(1, Math.round(ch));
  const sourceCanvas = document.createElement('canvas');
  sourceCanvas.width = sourceW;
  sourceCanvas.height = sourceH;
  const sourceCtx = sourceCanvas.getContext('2d');
  sourceCtx.imageSmoothingEnabled = false;
  sourceCtx.drawImage(sourceImg, cx, cy, cw, ch, 0, 0, sourceW, sourceH);
  const { data: sourcePx } = sourceCtx.getImageData(0, 0, sourceW, sourceH);

  const sourcePixels = [];
  for (let i = 0; i < sourceW * sourceH; i++) {
    sourcePixels.push(sourcePx[i * 4 + 3] < alpha ? null : [sourcePx[i * 4], sourcePx[i * 4 + 1], sourcePx[i * 4 + 2]]);
  }

  const sourceBounds = getOpaqueBounds(sourcePixels, sourceW, sourceH);
  if (!sourceBounds) {
    toast('One imported frame has no opaque pixels at this alpha threshold.', 'error');
    return null;
  }

  const targetPixels = new Array(W * H).fill(null);
  const drawScale = Math.min(W / sourceBounds.width, H / sourceBounds.height);
  const drawW = Math.max(1, Math.round(sourceBounds.width * drawScale));
  const drawH = Math.max(1, Math.round(sourceBounds.height * drawScale));
  const offsetX = Math.floor((W - drawW) / 2);
  const offsetY = current.isDynamic
    ? Math.max(0, H - drawH)
    : Math.floor((H - drawH) / 2);

  for (let y = 0; y < drawH; y++) {
    const srcY = sourceBounds.minY + Math.min(sourceBounds.height - 1, Math.floor(y / drawScale));
    for (let x = 0; x < drawW; x++) {
      const srcX = sourceBounds.minX + Math.min(sourceBounds.width - 1, Math.floor(x / drawScale));
      const pixel = sourcePixels[srcY * sourceW + srcX];
      if (!pixel) continue;
      const targetX = offsetX + x;
      const targetY = offsetY + y;
      if (targetX < 0 || targetX >= W || targetY < 0 || targetY >= H) continue;
      targetPixels[targetY * W + targetX] = pixel;
    }
  }

  const processedPixels = repositionOpaquePixels(targetPixels, W, H, {
    centerX: true,
    centerY: !current.isDynamic,
    bottomAlign: current.isDynamic,
  });

  const opaque = processedPixels.filter(Boolean);
  if (!opaque.length) {
    toast('One imported frame has no visible pixels after scaling.', 'error');
    return null;
  }

  let palette, grid;

  if (current.isDynamic) {
    const palEntries = Object.entries(current.palette);
    const palRgb = palEntries.map(([, hex]) => hexToRgb(hex));
    grid = processedPixels.map(p => p === null ? -1 : nearestIdx(p, palRgb));
    palette = palEntries.map(([key, hex]) => ({ char: key, hex, color: hexToRgb(hex) }));
  } else {
    const nColors = Math.min(parseInt(document.getElementById('imp-colors').value), new Set(opaque.map(c => rgbKey(c))).size);
    const centers = kmeansQuantize(opaque, nColors);
    const charset = CHARSETS[document.getElementById('imp-charset').value];
    const validChars = charset.filter(c => c !== '.');
    palette = centers.map((c, i) => ({ color: c, char: validChars[i % validChars.length], hex: rgbToHex(c) }));
    grid = processedPixels.map(p => p === null ? -1 : nearestIdx(p, centers));
  }

  return { grid, w: W, h: H, palette };
}

function gridToRowsStrings(state) {
  const rows = [];
  for (let y = 0; y < state.h; y++) {
    let row = '';
    for (let x = 0; x < state.w; x++) {
      const idx = state.grid[y * state.w + x];
      row += idx === -1 ? '.' : state.palette[idx].char;
    }
    rows.push(row);
  }
  return rows;
}

function makeImportPreviewCanvas(state, zoom) {
  const preview = document.createElement('canvas');
  preview.width = state.w * zoom;
  preview.height = state.h * zoom;
  const ctx = preview.getContext('2d');
  for (let y = 0; y < state.h; y++) {
    for (let x = 0; x < state.w; x++) {
      const idx = state.grid[y * state.w + x];
      if (idx === -1) {
        ctx.fillStyle = (x + y) % 2 === 0 ? '#f6f6f6' : '#dddddd';
      } else {
        const c = state.palette[idx].color;
        ctx.fillStyle = Array.isArray(c) ? `rgb(${c[0]},${c[1]},${c[2]})` : state.palette[idx].hex;
      }
      ctx.fillRect(x * zoom, y * zoom, zoom, zoom);
    }
  }
  return preview;
}

function rgbKey([r,g,b]) { return (r<<16)|(g<<8)|b; }
function rgbToHex([r,g,b]) { return '#'+[r,g,b].map(v=>v.toString(16).padStart(2,'0')).join(''); }
function hexToRgb(hex) { const n=parseInt(hex.slice(1),16); return [(n>>16)&255,(n>>8)&255,n&255]; }
function colorDist([r1,g1,b1],[r2,g2,b2]) { return (r1-r2)**2+(g1-g2)**2+(b1-b2)**2; }
function nearestIdx(color, centers) { let best=0,bestD=Infinity; centers.forEach((c,i)=>{ const d=colorDist(color,c); if(d<bestD){bestD=d;best=i;} }); return best; }
function clamp(v,lo,hi) { return Math.max(lo,Math.min(hi,v)); }

function kmeansQuantize(pixels, k) {
  if (!pixels.length || k <= 0) return [];
  const centers = [pixels[Math.floor(Math.random()*pixels.length)]];
  while (centers.length < k) {
    const dists = pixels.map(p => Math.min(...centers.map(c => colorDist(p,c))));
    const total = dists.reduce((s,d)=>s+d,0);
    let r = Math.random()*total;
    for (let i=0;i<dists.length;i++) { r-=dists[i]; if(r<=0){centers.push(pixels[i]);break;} }
    if (centers.length < k) centers.push(pixels[pixels.length-1]);
  }
  for (let iter=0;iter<20;iter++) {
    const sums = centers.map(()=>[0,0,0,0]);
    pixels.forEach(p=>{ const ci=nearestIdx(p,centers); sums[ci][0]+=p[0];sums[ci][1]+=p[1];sums[ci][2]+=p[2];sums[ci][3]++; });
    let moved=false;
    sums.forEach((s,i)=>{ if(!s[3])return; const nr=Math.round(s[0]/s[3]),ng=Math.round(s[1]/s[3]),nb=Math.round(s[2]/s[3]); if(nr!==centers[i][0]||ng!==centers[i][1]||nb!==centers[i][2])moved=true; centers[i]=[nr,ng,nb]; });
    if(!moved)break;
  }
  centers.sort((a,b)=>(0.299*a[0]+0.587*a[1]+0.114*a[2])-(0.299*b[0]+0.587*b[1]+0.114*b[2]));
  return centers;
}

// ═══════════════════════════════════════════════════════
// ── NEW SPRITE ──
// ═══════════════════════════════════════════════════════
const OBJ_CATS_NEW = new Set(['buildings', 'nature', 'props']);

function onNewCatChange() {
  const cat = document.getElementById('new-cat').value;
  document.getElementById('new-size-cell').style.display = 'grid';
  document.getElementById('new-footprint-box').style.display = OBJ_CATS_NEW.has(cat) ? '' : 'none';
  updateNewSizeHint();
}

function updateNewSizeHint() {
  const w = parseInt(document.getElementById('new-w')?.value) || 16;
  const h = parseInt(document.getElementById('new-h')?.value) || 16;
  const tw = parseInt(document.getElementById('new-tw')?.value) || 1;
  const th = parseInt(document.getElementById('new-th')?.value) || 1;
  const cat = document.getElementById('new-cat')?.value;
  const hint = document.getElementById('new-size-hint');
  if (!hint) return;
  hint.textContent = OBJ_CATS_NEW.has(cat)
    ? `Canvas ${w}×${h} cells • Footprint ${tw}×${th} tiles`
    : `Canvas ${w}×${h} cells`;
}

function openNewSprite() {
  document.getElementById('new-name').value = '';
  document.getElementById('new-name-err').style.display = 'none';
  onNewCatChange();
  document.getElementById('new-overlay').style.display = 'flex';
  setTimeout(() => document.getElementById('new-name').focus(), 50);
}

function closeNewSprite() {
  document.getElementById('new-overlay').style.display = 'none';
}

document.getElementById('new-overlay').addEventListener('click', e => {
  if (e.target === document.getElementById('new-overlay')) closeNewSprite();
});

function validateNewName(input) {
  const err = document.getElementById('new-name-err');
  const val = input.value.trim();
  if (!val) { err.style.display = 'none'; return true; }
  if (!/^\w+$/.test(val)) {
    err.textContent = 'Only letters, numbers, and underscores allowed.';
    err.style.display = 'block';
    return false;
  }
  // Check for duplicate in current category
  const cat = document.getElementById('new-cat').value;
  const existing = cat === 'characters'
    ? Object.keys(spriteData?.characters?.frames ?? {})
    : Object.keys(spriteData?.[cat] ?? {});
  if (existing.includes(val)) {
    err.textContent = `"${val}" already exists in ${cat}.`;
    err.style.display = 'block';
    return false;
  }
  err.style.display = 'none';
  return true;
}

function createNewSprite() {
  const name = document.getElementById('new-name').value.trim();
  if (!validateNewName(document.getElementById('new-name')) || !name) {
    toast('Fix the name field first.', 'error'); return;
  }
  const category = document.getElementById('new-cat').value;
  const W = clamp(parseInt(document.getElementById('new-w').value) || 16, 2, 128);
  const H = clamp(parseInt(document.getElementById('new-h').value) || 16, 2, 128);
  const tileWidth = OBJ_CATS_NEW.has(category)
    ? clamp(parseInt(document.getElementById('new-tw').value) || 1, 1, 16)
    : 1;
  const tileHeight = OBJ_CATS_NEW.has(category)
    ? clamp(parseInt(document.getElementById('new-th').value) || 1, 1, 16)
    : 1;
  const color    = document.getElementById('new-color').value;

  // Build an empty grid filled with 'a'
  const rows2d = Array.from({ length: H }, () => Array(W).fill('a'));
  const palette = { a: color };

  current = { category, name, rows: rows2d, palette, scale: 2, tileWidth, tileHeight, collider: null, isDynamic: false, isNew: true };
  originalRows = rows2d.map(r => [...r]);
  selectedKey  = 'a';
  spriteData[category] = spriteData[category] ?? {};
  spriteData[category][name] = {
    rows: rows2d.map(r => r.join('')),
    palette: { ...palette },
    scale: 2,
    tileWidth,
    tileHeight,
    collider: null,
  };

  // Add to sprite list and select
  const inner = document.getElementById('sprite-list-inner');
  // Find or create the category header section, then append item
  const allHeaders = inner.querySelectorAll('.cat-header');
  const catLabels  = { buildings: '🏠 Buildings', nature: '🌳 Nature', props: '🪣 Props' };
  let targetHeader = null;
  allHeaders.forEach(h => { if (h.textContent === catLabels[category]) targetHeader = h; });

  const newItem = makeItem(category, name, name + ' ✦');
  if (targetHeader) {
    // Insert after the last .sprite-item that follows this header
    let sibling = targetHeader.nextSibling;
    let lastInCat = targetHeader;
    while (sibling && (!sibling.classList || !sibling.classList.contains('cat-header'))) {
      if (sibling.classList && sibling.classList.contains('sprite-item')) lastInCat = sibling;
      sibling = sibling.nextSibling;
    }
    lastInCat.after(newItem);
  } else {
    inner.appendChild(newItem);
  }

  toolbar.style.display = 'flex';
  btnSave.disabled      = false;
  btnRevert.disabled    = false;
  document.querySelectorAll('.sprite-item').forEach(i => i.classList.remove('active'));
  newItem.classList.add('active');

  renderPalette();
  renderGrid();
  updateInfo();
  closeNewSprite();
  toast(`New sprite "${name}" created — draw it and hit Save!`);
}

init();
</script>
@endpush
