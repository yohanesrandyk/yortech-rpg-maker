@extends('layouts.admin')
@section('page-title', '🗺️ Map Editor')

@section('actions')
  <button class="btn btn-ghost" onclick="resetView()">⟳ Reset Zoom</button>
  <button class="btn btn-primary" onclick="saveMap()" id="btn-save">💾 Save</button>
@endsection

@push('styles')
<style>
  .page-content { padding: 0 !important; display: flex; flex-direction: column; height: calc(100vh - 53px); }

  #toolbar {
    background: var(--panel); border-bottom: 1px solid var(--border);
    padding: 6px 12px; display: flex; align-items: center; gap: 6px; flex-wrap: wrap; flex-shrink: 0;
  }
  .tile-btn {
    width: 30px; height: 30px; border-radius: 5px; border: 2px solid transparent;
    cursor: pointer; font-size: .65rem; font-weight: 700; color: #fff;
    text-shadow: 0 1px 3px rgba(0,0,0,.8);
    display: flex; align-items: center; justify-content: center;
    transition: border-color .15s, transform .1s;
  }
  .tile-btn:hover { transform: scale(1.1); }
  .tile-btn.selected { border-color: #fff; box-shadow: 0 0 0 2px var(--accent); }
  .tile-sep { width: 1px; height: 24px; background: var(--border); margin: 0 2px; }
  #tile-info { font-size: .7rem; color: var(--muted); font-family: var(--mono); margin-left: auto; }

  /* Map tabs */
  #map-tabs { display: flex; align-items: center; gap: 4px; }
  .map-tab {
    padding: 4px 10px; border-radius: 5px; border: 1px solid var(--border);
    font-size: .72rem; cursor: pointer; color: var(--muted); background: transparent;
    white-space: nowrap; transition: all .15s;
  }
  .map-tab:hover { color: var(--text); border-color: var(--muted); }
  .map-tab.active { color: var(--text); border-color: var(--accent); background: rgba(233,69,96,.1); }
  .map-tab-add { font-size: 1rem; padding: 2px 8px; }

  #canvas-wrap {
    flex: 1; overflow: auto; cursor: crosshair; position: relative;
    background: repeating-conic-gradient(#1a1a2e 0% 25%, #12121f 0% 50%) 0 0 / 20px 20px;
  }
  #canvas-container { position: relative; display: inline-block; }
  #map-canvas { display: block; image-rendering: pixelated; }
  #warp-overlay { position: absolute; top: 0; left: 0; pointer-events: none; image-rendering: pixelated; }

  /* Warp modal */
  #warp-modal {
    display: none; position: fixed; inset: 0; background: rgba(0,0,0,.6);
    z-index: 600; align-items: center; justify-content: center;
  }
  #warp-modal.open { display: flex; }
  #warp-modal-inner {
    background: var(--panel); border: 1px solid var(--border); border-radius: 10px;
    padding: 20px; width: min(380px,90vw); display: flex; flex-direction: column; gap: 12px;
  }
  #warp-modal-inner h3 { font-size: .9rem; }

  /* Map name modal */
  #name-modal {
    display: none; position: fixed; inset: 0; background: rgba(0,0,0,.6);
    z-index: 600; align-items: center; justify-content: center;
  }
  #name-modal.open { display: flex; }
  #name-modal-inner {
    background: var(--panel); border: 1px solid var(--border); border-radius: 10px;
    padding: 20px; width: min(320px,90vw); display: flex; flex-direction: column; gap: 12px;
  }
</style>
@endpush

@section('content')
<div id="toolbar">
  <span style="font-size:.68rem; color:var(--muted)">TILE</span>
  <button class="tile-btn selected" data-tile="G" style="background:#4a7c59" title="Grass">G</button>
  <button class="tile-btn" data-tile="P" style="background:#c8a86b;color:#333" title="Path">P</button>
  <button class="tile-btn" data-tile="W" style="background:#2d6a8f" title="Water">W</button>
  <button class="tile-btn" data-tile="F" style="background:#8b5e3c" title="Farm Soil">F</button>
  <button class="tile-btn" data-tile="H" style="background:#5a4a3a" title="House">H</button>
  <button class="tile-btn" id="btn-warp" data-tile="__warp__"
    style="background:#7b3cc4; font-size:.7rem" title="Place / edit warp">🚪</button>

  <div class="tile-sep"></div>
  <span style="font-size:.68rem; color:var(--muted)">ZOOM</span>
  <button class="btn btn-ghost" style="padding:3px 8px" onclick="zoom(-2)">−</button>
  <span id="zoom-label" style="font-size:.72rem; font-family:var(--mono); color:var(--accent2); min-width:28px; text-align:center">16px</span>
  <button class="btn btn-ghost" style="padding:3px 8px" onclick="zoom(2)">+</button>

  <div class="tile-sep"></div>
  <button class="btn btn-ghost" style="padding:3px 8px; font-size:.72rem" onclick="fillAll()">🪣 Fill</button>
  <button class="btn btn-ghost" style="padding:3px 8px; font-size:.72rem" onclick="openResizeModal()">⇲ Resize</button>
  <button class="btn btn-ghost" style="padding:3px 8px; font-size:.72rem" onclick="openTileAnimModal()">✨ Animate</button>
  <button class="btn btn-ghost" style="padding:3px 8px; font-size:.72rem" onclick="openTileEdgeModal()">⬛ Edges</button>

  <div class="tile-sep"></div>
  <span style="font-size:.68rem; color:var(--muted)">MAPS</span>
  <div id="map-tabs"></div>
  <button class="btn btn-ghost map-tab-add" title="New map" onclick="addMap()">＋</button>
  <button class="btn btn-ghost" style="padding:3px 8px; font-size:.72rem" title="Rename map" onclick="renameMap()">✎</button>
  <button class="btn btn-danger" style="padding:3px 8px; font-size:.72rem" title="Delete map" onclick="deleteMap()">🗑</button>

  <div id="tile-info">hover to see coords</div>
</div>

<div id="canvas-wrap">
  <div id="canvas-container">
    <canvas id="map-canvas"></canvas>
    <canvas id="warp-overlay"></canvas>
  </div>
</div>

{{-- Warp modal --}}
<div id="warp-modal">
  <div id="warp-modal-inner">
    <h3 id="warp-modal-title">🚪 Warp</h3>
    <div style="font-size:.75rem; color:var(--muted)">
      From tile: <span id="warp-from-label" style="color:var(--text); font-family:var(--mono)"></span>
    </div>
    <div class="field">
      <label>Destination Map</label>
      <select id="warp-tomap" style="background:var(--bg);border:1px solid var(--border);border-radius:5px;color:var(--text);padding:6px 9px;font-size:.82rem"></select>
    </div>
    <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px">
      <div class="field"><label>Arrive Tile X</label><input type="number" id="warp-tox" min="0" max="999" value="5"></div>
      <div class="field"><label>Arrive Tile Y</label><input type="number" id="warp-toy" min="0" max="999" value="5"></div>
    </div>
    <div style="display:flex; gap:8px; justify-content:flex-end; margin-top:4px">
      <button class="btn btn-danger" id="warp-delete-btn" onclick="deleteWarp()" style="margin-right:auto">Delete</button>
      <button class="btn btn-ghost" onclick="closeWarpModal()">Cancel</button>
      <button class="btn btn-primary" onclick="saveWarp()">Save Warp</button>
    </div>
  </div>
</div>

{{-- Map name modal --}}
<div id="name-modal">
  <div id="name-modal-inner">
    <h3 id="name-modal-title">Map Name</h3>
    <div class="field">
      <label>Name</label>
      <input type="text" id="name-input" maxlength="40" placeholder="e.g. Village, Dungeon…">
    </div>
    <div style="display:flex; gap:8px; justify-content:flex-end;">
      <button class="btn btn-ghost" onclick="closeNameModal()">Cancel</button>
      <button class="btn btn-primary" onclick="confirmName()">OK</button>
    </div>
  </div>
</div>
{{-- Tile animation styles --}}
@push('styles')
<style>
  .ta-tile-row { display:grid; grid-template-columns:28px 1fr auto; align-items:start; gap:10px; padding:10px 0; border-bottom:1px solid var(--border); }
  .ta-tile-row:last-child { border-bottom:none; }
  .ta-char { width:26px; height:26px; border-radius:5px; display:flex; align-items:center; justify-content:center; font-size:.75rem; font-weight:700; color:#fff; flex-shrink:0; text-shadow:0 1px 2px rgba(0,0,0,.6); }
  .ta-frames-wrap { display:flex; flex-wrap:wrap; gap:4px; align-items:center; min-height:30px; }
  .ta-chip { display:flex; align-items:center; gap:3px; background:rgba(255,255,255,.08); border:1px solid var(--border); border-radius:4px; padding:2px 6px; font-size:.68rem; font-family:var(--mono); color:var(--text); }
  .ta-chip button { background:none; border:none; color:var(--muted); cursor:pointer; padding:0 1px; font-size:.75rem; line-height:1; }
  .ta-chip button:hover { color:var(--accent); }
  .ta-avail-chip { background:rgba(106,180,245,.1); border:1px solid rgba(106,180,245,.3); border-radius:4px; padding:2px 7px; font-size:.67rem; font-family:var(--mono); color:#6ab4f5; cursor:pointer; transition:background .12s; }
  .ta-avail-chip:hover { background:rgba(106,180,245,.22); }
  .ta-fps-row { display:flex; align-items:center; gap:6px; margin-top:6px; }
</style>
@endpush

{{-- Resize modal --}}
<div id="resize-modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.6);z-index:600;align-items:center;justify-content:center">
  <div style="background:var(--panel);border:1px solid var(--border);border-radius:10px;padding:20px;width:min(340px,90vw);display:flex;flex-direction:column;gap:14px">
    <h3 style="font-size:.9rem">⇲ Resize Map</h3>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
      <div class="field"><label>Columns (width)</label><input type="number" id="resize-cols" min="4" max="200" value="40"></div>
      <div class="field"><label>Rows (height)</label><input type="number" id="resize-rows" min="4" max="200" value="24"></div>
    </div>
    <div class="field">
      <label>Fill new cells with</label>
      <select id="resize-fill" style="background:var(--bg);border:1px solid var(--border);border-radius:5px;color:var(--text);padding:6px 9px;font-size:.82rem">
        <option value="G">Grass (G)</option>
        <option value="P">Path (P)</option>
        <option value="W">Water (W)</option>
        <option value="F">Farm Soil (F)</option>
      </select>
    </div>
    <div style="font-size:.7rem;color:var(--muted)">Shrinking will remove tiles from the right and bottom edges.</div>
    <div style="display:flex;gap:8px;justify-content:flex-end">
      <button class="btn btn-ghost" onclick="closeResizeModal()">Cancel</button>
      <button class="btn btn-primary" onclick="confirmResize()">Apply</button>
    </div>
  </div>
</div>
{{-- Tile animation modal --}}
<div id="tile-anim-modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.65);z-index:700;align-items:center;justify-content:center">
  <div style="background:var(--panel);border:1px solid var(--border);border-radius:12px;width:min(680px,96vw);max-height:calc(100vh - 48px);display:flex;flex-direction:column;overflow:hidden">
    <div style="padding:14px 18px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:8px;flex-shrink:0">
      <h3 style="font-size:.9rem;flex:1">✨ Tile Animations</h3>
      <button style="background:none;border:none;color:var(--muted);font-size:1.1rem;cursor:pointer" onclick="closeTileAnimModal()">✕</button>
    </div>

    {{-- Available sprite chips --}}
    <div style="padding:10px 16px;border-bottom:1px solid var(--border);flex-shrink:0">
      <div style="font-size:.62rem;letter-spacing:.1em;color:var(--muted);text-transform:uppercase;margin-bottom:6px">Available tile sprites — click to add to selected row</div>
      <div id="ta-avail-sprites" style="display:flex;flex-wrap:wrap;gap:5px">
        <span style="font-size:.72rem;color:var(--muted)">Loading…</span>
      </div>
    </div>

    {{-- Tile rows --}}
    <div style="flex:1;overflow-y:auto;padding:0 16px">
      <div id="ta-tile-rows"></div>
    </div>

    <div style="padding:12px 16px;border-top:1px solid var(--border);display:flex;gap:8px;justify-content:flex-end;flex-shrink:0">
      <span style="font-size:.7rem;color:var(--muted);align-self:center;flex:1">Changes apply after Save Map</span>
      <button class="btn btn-ghost" onclick="closeTileAnimModal()">Cancel</button>
      <button class="btn btn-primary" onclick="applyTileAnimConfig()">✓ Apply</button>
    </div>
  </div>
</div>

{{-- Tile edge modal --}}
<div id="tile-edge-modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.65);z-index:700;align-items:center;justify-content:center">
  <div style="background:var(--panel);border:1px solid var(--border);border-radius:12px;width:min(700px,96vw);max-height:calc(100vh - 48px);display:flex;flex-direction:column;overflow:hidden">
    <div style="padding:14px 18px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:8px;flex-shrink:0">
      <h3 style="font-size:.9rem;flex:1">⬛ Tile Edge Sprites</h3>
      <button style="background:none;border:none;color:var(--muted);font-size:1.1rem;cursor:pointer" onclick="closeTileEdgeModal()">✕</button>
    </div>

    {{-- Help text --}}
    <div style="padding:8px 16px;border-bottom:1px solid var(--border);font-size:.7rem;color:var(--muted);flex-shrink:0;line-height:1.5">
      Edge sprites are overlaid when a different tile type is adjacent. Use <code style="background:rgba(255,255,255,.08);padding:1px 4px;border-radius:3px">.</code> for transparent pixels in the sprite designer.
      <strong style="color:var(--accent2)">Auto-rotate</strong>: design one "top edge" sprite — it's auto-rotated for right/bottom/left. Or disable to assign each direction separately.
    </div>

    {{-- Available sprites --}}
    <div style="padding:10px 16px;border-bottom:1px solid var(--border);flex-shrink:0">
      <div style="font-size:.62rem;letter-spacing:.1em;color:var(--muted);text-transform:uppercase;margin-bottom:6px">Available tile sprites — click a cell below first, then pick here</div>
      <div id="te-avail-sprites" style="display:flex;flex-wrap:wrap;gap:5px">
        <span style="font-size:.72rem;color:var(--muted)">Loading…</span>
      </div>
    </div>

    {{-- Tile rows --}}
    <div style="flex:1;overflow-y:auto;padding:0 16px">
      <div id="te-tile-rows"></div>
    </div>

    <div style="padding:12px 16px;border-top:1px solid var(--border);display:flex;gap:8px;justify-content:flex-end;flex-shrink:0">
      <span style="font-size:.7rem;color:var(--muted);align-self:center;flex:1">Changes apply after Save Map</span>
      <button class="btn btn-ghost" onclick="closeTileEdgeModal()">Cancel</button>
      <button class="btn btn-primary" onclick="applyTileEdgeConfig()">✓ Apply</button>
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script>
const GAME_UUID = '{{ $game->id }}';
const TILE_COLORS = { G:'#4a7c59', P:'#c8a86b', W:'#2d6a8f', F:'#8b5e3c', H:'#5a4a3a' };

let gameData   = null;   // full game-data object
let activeMapId = null;
let mapTiles   = [];     // 2D array [row][col]
let tileSize   = 16;
let paintTile  = 'G';
let painting   = false;
let dirty      = false;

const canvas     = document.getElementById('map-canvas');
const warpCanvas = document.getElementById('warp-overlay');
const ctx        = canvas.getContext('2d');
const wCtx       = warpCanvas.getContext('2d');
const info       = document.getElementById('tile-info');

// ── Multi-map helpers ──────────────────────────────────────────
function ensureMultiMap(data) {
  if (!data.maps) {
    const mapId = 'map_default';
    data.maps = [{
      id: mapId, name: 'World',
      tiles: data.map || [],
      buildings: data.buildings || [], prop_trees: data.prop_trees || [],
      decor_patches: data.decor_patches || [], fences: data.fences || [],
      npcs: data.npcs || [], warps: [],
    }];
    data.startMap = mapId;
    data.startX = data.startX ?? 200;
    data.startY = data.startY ?? 200;
  }
  return data;
}

function activeMap() {
  return gameData.maps.find(m => m.id === activeMapId) ?? gameData.maps[0];
}

function genMapId() {
  return 'map_' + Math.random().toString(36).slice(2, 10);
}

// ── Load ──────────────────────────────────────────────────────
async function init() {
  const raw = await apiGet(`{{ url('api/games') }}/${GAME_UUID}/game-data`);
  gameData = ensureMultiMap(raw);
  activeMapId = gameData.startMap || gameData.maps[0]?.id;
  loadActiveMap();
  renderMapTabs();
}

function loadActiveMap() {
  const m = activeMap();
  mapTiles = (m.tiles || []).map(r => r.split(''));
  dirty = false;
  redraw();
  drawWarps();
}

// ── Map tabs ──────────────────────────────────────────────────
function renderMapTabs() {
  const container = document.getElementById('map-tabs');
  container.innerHTML = '';
  gameData.maps.forEach(m => {
    const btn = document.createElement('button');
    btn.className = 'map-tab' + (m.id === activeMapId ? ' active' : '');
    btn.textContent = m.name;
    btn.title = m.id;
    btn.onclick = () => switchMap(m.id);
    container.appendChild(btn);
  });
}

function switchMap(id) {
  // Flush current map tiles before switching
  activeMap().tiles = mapTiles.map(r => r.join(''));
  activeMapId = id;
  loadActiveMap();
  renderMapTabs();
}

function addMap() {
  showNameModal('New Map', 'Map ' + (gameData.maps.length + 1), name => {
    const id = genMapId();
    gameData.maps.push({
      id, name,
      cols: 40, rows: 24,
      tiles: Array.from({ length: 24 }, () => 'G'.repeat(40)),
      buildings: [], prop_trees: [], decor_patches: [], fences: [], npcs: [], warps: [],
    });
    switchMap(id);
    renderMapTabs();
  });
}

function renameMap() {
  const m = activeMap();
  showNameModal('Rename Map', m.name, name => {
    m.name = name;
    renderMapTabs();
  });
}

function deleteMap() {
  if (gameData.maps.length <= 1) { toast('Cannot delete the only map', 'error'); return; }
  if (!confirm(`Delete map "${activeMap().name}"? All tiles, NPCs and props on this map will be lost.`)) return;
  const idx = gameData.maps.findIndex(m => m.id === activeMapId);
  gameData.maps.splice(idx, 1);
  // Also remove warps pointing to this map from other maps
  const deletedId = activeMapId;
  gameData.maps.forEach(m => {
    m.warps = (m.warps || []).filter(w => w.toMap !== deletedId);
  });
  if (gameData.startMap === deletedId) gameData.startMap = gameData.maps[0].id;
  activeMapId = gameData.startMap || gameData.maps[0].id;
  loadActiveMap();
  renderMapTabs();
}

// ── Name modal ────────────────────────────────────────────────
let _nameCallback = null;
function showNameModal(title, value, callback) {
  document.getElementById('name-modal-title').textContent = title;
  document.getElementById('name-input').value = value;
  document.getElementById('name-modal').classList.add('open');
  _nameCallback = callback;
  setTimeout(() => document.getElementById('name-input').select(), 50);
}
function closeNameModal() { document.getElementById('name-modal').classList.remove('open'); }
function confirmName() {
  const val = document.getElementById('name-input').value.trim();
  if (!val) return;
  closeNameModal();
  if (_nameCallback) { _nameCallback(val); _nameCallback = null; }
}
document.getElementById('name-input').addEventListener('keydown', e => { if (e.key === 'Enter') confirmName(); });

// ── Map dimensions ────────────────────────────────────────────
function getMapDims() {
  const rows = mapTiles.length || 24;
  const cols = mapTiles[0]?.length || 40;
  return { cols, rows };
}

// ── Render ────────────────────────────────────────────────────
function redraw() {
  const { cols: W, rows: H } = getMapDims();
  canvas.width = warpCanvas.width = W * tileSize;
  canvas.height = warpCanvas.height = H * tileSize;
  for (let y = 0; y < H; y++) {
    for (let x = 0; x < W; x++) {
      const t = mapTiles[y]?.[x] ?? 'G';
      ctx.fillStyle = TILE_COLORS[t] ?? '#333';
      ctx.fillRect(x * tileSize, y * tileSize, tileSize, tileSize);
    }
  }
  if (tileSize >= 12) {
    ctx.strokeStyle = 'rgba(0,0,0,0.2)';
    ctx.lineWidth = .5;
    for (let x = 0; x <= W; x++) { ctx.beginPath(); ctx.moveTo(x*tileSize,0); ctx.lineTo(x*tileSize,H*tileSize); ctx.stroke(); }
    for (let y = 0; y <= H; y++) { ctx.beginPath(); ctx.moveTo(0,y*tileSize); ctx.lineTo(W*tileSize,y*tileSize); ctx.stroke(); }
  }
  drawWarps();
}

function drawWarps() {
  wCtx.clearRect(0, 0, warpCanvas.width, warpCanvas.height);
  const warps = activeMap().warps ?? [];
  warps.forEach(w => {
    const x = w.fromTileX * tileSize, y = w.fromTileY * tileSize;
    wCtx.fillStyle = 'rgba(123,60,196,.55)';
    wCtx.fillRect(x, y, tileSize, tileSize);
    wCtx.strokeStyle = '#b97fff';
    wCtx.lineWidth = 1.5;
    wCtx.strokeRect(x + .75, y + .75, tileSize - 1.5, tileSize - 1.5);
    if (tileSize >= 10) {
      wCtx.fillStyle = '#fff';
      wCtx.font = `bold ${Math.max(8, tileSize * 0.55)}px sans-serif`;
      wCtx.textAlign = 'center';
      wCtx.textBaseline = 'middle';
      wCtx.fillText('🚪', x + tileSize / 2, y + tileSize / 2);
    }
  });
}

// ── Painting ──────────────────────────────────────────────────
function tileFromEvent(e) {
  const rect = canvas.getBoundingClientRect();
  const scaleX = canvas.width / rect.width;
  const scaleY = canvas.height / rect.height;
  const tx = Math.floor((e.clientX - rect.left) * scaleX / tileSize);
  const ty = Math.floor((e.clientY - rect.top)  * scaleY / tileSize);
  return { tx, ty };
}

function paintAt(e) {
  const { tx, ty } = tileFromEvent(e);
  const { cols, rows } = getMapDims();
  if (tx < 0 || ty < 0 || tx >= cols || ty >= rows) return;
  if (mapTiles[ty][tx] === paintTile) return;
  mapTiles[ty][tx] = paintTile;
  ctx.fillStyle = TILE_COLORS[paintTile];
  ctx.fillRect(tx * tileSize, ty * tileSize, tileSize, tileSize);
  if (tileSize >= 12) {
    ctx.strokeStyle = 'rgba(0,0,0,0.2)';
    ctx.lineWidth = .5;
    ctx.strokeRect(tx * tileSize + .25, ty * tileSize + .25, tileSize - .5, tileSize - .5);
  }
  dirty = true;
}

function hoverAt(e) {
  const { tx, ty } = tileFromEvent(e);
  const { cols, rows } = getMapDims();
  if (tx < 0 || ty < 0 || tx >= cols || ty >= rows) { info.textContent = ''; return; }
  const tile = mapTiles[ty]?.[tx] ?? '?';
  info.textContent = `col:${tx} row:${ty}  px:(${tx*16+8},${ty*16+8})  tile:${tile}`;
}

canvas.addEventListener('mousedown', e => {
  if (paintTile === '__warp__') { openWarpAt(e); return; }
  painting = true; paintAt(e);
});
canvas.addEventListener('mousemove', e => { hoverAt(e); if (painting) paintAt(e); });
canvas.addEventListener('mouseup',    () => painting = false);
canvas.addEventListener('mouseleave', () => painting = false);
canvas.addEventListener('touchstart', e => { e.preventDefault(); painting = true; paintAt(e.touches[0]); }, { passive: false });
canvas.addEventListener('touchmove',  e => { e.preventDefault(); if (painting) paintAt(e.touches[0]); }, { passive: false });
canvas.addEventListener('touchend',   () => painting = false);

// ── Tile selector ──────────────────────────────────────────────
document.querySelectorAll('.tile-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    document.querySelectorAll('.tile-btn').forEach(b => b.classList.remove('selected'));
    btn.classList.add('selected');
    paintTile = btn.dataset.tile;
    canvas.style.cursor = paintTile === '__warp__' ? 'crosshair' : 'crosshair';
  });
});

document.addEventListener('keydown', e => {
  const keys = { g:'G', p:'P', w:'W', f:'F', h:'H' };
  const t = keys[e.key.toLowerCase()];
  if (t) {
    document.querySelectorAll('.tile-btn').forEach(b => b.classList.toggle('selected', b.dataset.tile === t));
    paintTile = t;
  }
});

// ── Zoom ───────────────────────────────────────────────────────
function zoom(delta) {
  tileSize = Math.max(4, Math.min(32, tileSize + delta));
  document.getElementById('zoom-label').textContent = tileSize + 'px';
  redraw();
}
function resetView() { tileSize = 16; document.getElementById('zoom-label').textContent = '16px'; redraw(); }

// ── Fill ───────────────────────────────────────────────────────
function fillAll() {
  if (paintTile === '__warp__') { toast('Switch to a tile first', 'error'); return; }
  if (!confirm(`Fill all tiles with "${paintTile}"?`)) return;
  const { cols, rows } = getMapDims();
  mapTiles = Array.from({ length: rows }, () => Array(cols).fill(paintTile));
  redraw(); dirty = true;
}

// ── Warp tool ──────────────────────────────────────────────────
let warpEditTile = null;   // { tx, ty }
let warpEditExisting = null;

function openWarpAt(e) {
  const { tx, ty } = tileFromEvent(e);
  const { cols, rows } = getMapDims();
  if (tx < 0 || ty < 0 || tx >= cols || ty >= rows) return;
  warpEditTile = { tx, ty };
  const existing = (activeMap().warps ?? []).find(w => w.fromTileX === tx && w.fromTileY === ty);
  warpEditExisting = existing ?? null;

  document.getElementById('warp-from-label').textContent = `(${tx}, ${ty})`;
  document.getElementById('warp-modal-title').textContent = existing ? '🚪 Edit Warp' : '🚪 New Warp';
  document.getElementById('warp-delete-btn').style.display = existing ? '' : 'none';
  document.getElementById('warp-tox').value = existing?.toTileX ?? 5;
  document.getElementById('warp-toy').value = existing?.toTileY ?? 5;

  // Populate destination map dropdown (all other maps)
  const sel = document.getElementById('warp-tomap');
  sel.innerHTML = '';
  gameData.maps.filter(m => m.id !== activeMapId).forEach(m => {
    const opt = document.createElement('option');
    opt.value = m.id;
    opt.textContent = m.name;
    if (existing?.toMap === m.id) opt.selected = true;
    sel.appendChild(opt);
  });

  function updateWarpMaxFromDest() {
    const destId = sel.value;
    const destMap = gameData.maps.find(m => m.id === destId);
    const destTiles = destMap?.tiles ?? [];
    const destCols = destMap?.cols ?? (destTiles[0]?.length ?? 40);
    const destRows = destMap?.rows ?? (destTiles.length || 24);
    document.getElementById('warp-tox').max = destCols - 1;
    document.getElementById('warp-toy').max = destRows - 1;
  }
  sel.addEventListener('change', updateWarpMaxFromDest);
  updateWarpMaxFromDest();

  if (!sel.options.length) {
    toast('Add at least one other map before placing a warp', 'error');
    return;
  }

  document.getElementById('warp-modal').classList.add('open');
}

function closeWarpModal() { document.getElementById('warp-modal').classList.remove('open'); }

function saveWarp() {
  const toMap  = document.getElementById('warp-tomap').value;
  const toTileX = parseInt(document.getElementById('warp-tox').value) || 0;
  const toTileY = parseInt(document.getElementById('warp-toy').value) || 0;
  if (!toMap) { closeWarpModal(); return; }

  const m = activeMap();
  if (!m.warps) m.warps = [];

  // Remove existing warp at this tile (if any)
  m.warps = m.warps.filter(w => !(w.fromTileX === warpEditTile.tx && w.fromTileY === warpEditTile.ty));
  m.warps.push({ fromTileX: warpEditTile.tx, fromTileY: warpEditTile.ty, toMap, toTileX, toTileY });

  closeWarpModal();
  dirty = true;
  drawWarps();
  toast('Warp saved');
}

function deleteWarp() {
  const m = activeMap();
  m.warps = (m.warps ?? []).filter(w => !(w.fromTileX === warpEditTile.tx && w.fromTileY === warpEditTile.ty));
  closeWarpModal();
  dirty = true;
  drawWarps();
  toast('Warp removed');
}

// ── Save ───────────────────────────────────────────────────────
async function saveMap() {
  const btn = document.getElementById('btn-save');
  btn.disabled = true;

  // Flush active map tiles
  activeMap().tiles = mapTiles.map(r => r.join(''));

  const res = await apiPut(`{{ url('api/games') }}/${GAME_UUID}/game-data`, gameData);
  btn.disabled = false;
  if (res.ok) { toast('Map saved!'); dirty = false; }
  else toast('Save failed', 'error');
}

// ── Tile Animations ───────────────────────────────────────────
const TILE_DEFS = [
  { char: 'G', label: 'Grass',     bg: '#4a7c59' },
  { char: 'P', label: 'Path',      bg: '#c8a86b' },
  { char: 'W', label: 'Water',     bg: '#2d6a8f' },
  { char: 'F', label: 'Farm Soil', bg: '#8b5e3c' },
  { char: 'H', label: 'House',     bg: '#5a4a3a' },
];

let tileAnimConfig = {};   // { G: { frames: [...], fps: 4 }, ... }
let tileAnimSpriteData = null;
let tileAnimActiveChar = null;

async function openTileAnimModal() {
  tileAnimConfig = JSON.parse(JSON.stringify(gameData.tileAnimations ?? {}));

  // Fetch available tile sprites once
  if (!tileAnimSpriteData) {
    try {
      const sd = await apiGet(`{{ url('api/games') }}/${GAME_UUID}/sprite-data`);
      tileAnimSpriteData = Object.keys(sd.tiles ?? {});
    } catch { tileAnimSpriteData = []; }
  }

  renderTileAnimAvail();
  renderTileAnimRows();
  tileAnimActiveChar = null;
  document.getElementById('tile-anim-modal').style.display = 'flex';
}

function closeTileAnimModal() {
  document.getElementById('tile-anim-modal').style.display = 'none';
}

function renderTileAnimAvail() {
  const wrap = document.getElementById('ta-avail-sprites');
  wrap.innerHTML = '';
  if (!tileAnimSpriteData?.length) {
    wrap.innerHTML = '<span style="font-size:.72rem;color:var(--muted)">No tile sprites found — create some in the Sprite Designer first.</span>';
    return;
  }
  tileAnimSpriteData.forEach(name => {
    const chip = document.createElement('span');
    chip.className = 'ta-avail-chip';
    chip.textContent = name;
    chip.title = 'Add to selected tile row';
    chip.addEventListener('click', () => {
      if (!tileAnimActiveChar) { toast('Click a tile row first to select it', 'error'); return; }
      if (!tileAnimConfig[tileAnimActiveChar]) tileAnimConfig[tileAnimActiveChar] = { frames: [], fps: 4 };
      if (!tileAnimConfig[tileAnimActiveChar].frames.includes(name)) {
        tileAnimConfig[tileAnimActiveChar].frames.push(name);
        renderTileAnimRows();
      }
    });
    wrap.appendChild(chip);
  });
}

function renderTileAnimRows() {
  const wrap = document.getElementById('ta-tile-rows');
  wrap.innerHTML = '';
  TILE_DEFS.forEach(({ char, label, bg }) => {
    const cfg = tileAnimConfig[char];
    const isActive = char === tileAnimActiveChar;

    const row = document.createElement('div');
    row.className = 'ta-tile-row';
    row.style.background = isActive ? 'rgba(233,69,96,.06)' : '';
    row.addEventListener('click', e => {
      if (e.target.tagName === 'BUTTON' || e.target.tagName === 'INPUT') return;
      tileAnimActiveChar = char;
      renderTileAnimRows();
    });

    // Tile character badge
    const badge = document.createElement('div');
    badge.className = 'ta-char';
    badge.style.background = bg;
    badge.textContent = char;
    row.appendChild(badge);

    // Frames + fps
    const mid = document.createElement('div');
    mid.style.minWidth = '0';

    const framesRow = document.createElement('div');
    framesRow.style.cssText = 'display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin-bottom:4px';

    const framesLabel = document.createElement('span');
    framesLabel.style.cssText = 'font-size:.65rem;color:var(--muted);flex-shrink:0';
    framesLabel.textContent = `${label} frames:`;
    framesRow.appendChild(framesLabel);

    const framesWrap = document.createElement('div');
    framesWrap.className = 'ta-frames-wrap';

    (cfg?.frames ?? []).forEach((name, i) => {
      const chip = document.createElement('span');
      chip.className = 'ta-chip';
      chip.innerHTML = `${name}<button title="Remove" onclick="tileAnimRemoveFrame('${char}',${i})">✕</button>`;
      framesWrap.appendChild(chip);
    });

    if (!cfg?.frames?.length) {
      const ph = document.createElement('span');
      ph.style.cssText = 'font-size:.68rem;color:var(--muted);font-style:italic';
      ph.textContent = cfg ? '(no frames — pick from above)' : '(disabled)';
      framesWrap.appendChild(ph);
    }
    framesRow.appendChild(framesWrap);
    mid.appendChild(framesRow);

    if (cfg) {
      const fpsRow = document.createElement('div');
      fpsRow.className = 'ta-fps-row';
      fpsRow.innerHTML = `<label style="font-size:.65rem;color:var(--muted)">FPS</label>
        <input type="range" min="1" max="24" value="${cfg.fps ?? 4}" style="width:90px;accent-color:var(--accent)"
          oninput="tileAnimSetFps('${char}',this.value);this.nextElementSibling.textContent=this.value">
        <span style="font-size:.72rem;font-family:var(--mono);color:var(--accent2);min-width:20px">${cfg.fps ?? 4}</span>`;
      mid.appendChild(fpsRow);
    }

    row.appendChild(mid);

    // Enable/disable toggle
    const toggle = document.createElement('div');
    toggle.style.cssText = 'display:flex;flex-direction:column;align-items:center;gap:4px;flex-shrink:0;padding-top:2px';
    const cb = document.createElement('input');
    cb.type = 'checkbox';
    cb.checked = !!cfg;
    cb.title = cfg ? 'Disable animation' : 'Enable animation';
    cb.addEventListener('change', e => {
      e.stopPropagation();
      if (cb.checked) {
        tileAnimConfig[char] = { frames: [], fps: 4 };
        tileAnimActiveChar = char;
      } else {
        delete tileAnimConfig[char];
        if (tileAnimActiveChar === char) tileAnimActiveChar = null;
      }
      renderTileAnimRows();
    });
    const cbLabel = document.createElement('span');
    cbLabel.style.cssText = 'font-size:.6rem;color:var(--muted)';
    cbLabel.textContent = cfg ? 'ON' : 'OFF';
    toggle.append(cb, cbLabel);
    row.appendChild(toggle);

    wrap.appendChild(row);
  });
}

function tileAnimRemoveFrame(char, idx) {
  tileAnimConfig[char]?.frames.splice(idx, 1);
  renderTileAnimRows();
}

function tileAnimSetFps(char, val) {
  if (tileAnimConfig[char]) tileAnimConfig[char].fps = parseInt(val) || 4;
}

function applyTileAnimConfig() {
  gameData.tileAnimations = tileAnimConfig;
  dirty = true;
  closeTileAnimModal();
  toast('Tile animations set — hit Save Map to write to game');
}

document.getElementById('tile-anim-modal').addEventListener('click', e => {
  if (e.target === document.getElementById('tile-anim-modal')) closeTileAnimModal();
});

// ── Tile Edge Sprites ─────────────────────────────────────────
const EDGE_DIR_KEYS  = ['top', 'right', 'bottom', 'left'];
const EDGE_DIR_ICONS = { top: '↑', right: '→', bottom: '↓', left: '←' };

let tileEdgeConfig     = {};
let tileEdgeSpriteData = null;   // shared with anim modal
let tileEdgeFocused    = null;   // { char, dir } — which input is receiving available-sprite clicks

async function openTileEdgeModal() {
  tileEdgeConfig = JSON.parse(JSON.stringify(gameData.tileEdgeSprites ?? {}));

  if (!tileEdgeSpriteData) {
    try {
      const sd = await apiGet(`{{ url('api/games') }}/${GAME_UUID}/sprite-data`);
      tileEdgeSpriteData = Object.keys(sd.tiles ?? {});
    } catch { tileEdgeSpriteData = []; }
  }

  tileEdgeFocused = null;
  renderTileEdgeAvail();
  renderTileEdgeRows();
  document.getElementById('tile-edge-modal').style.display = 'flex';
}

function closeTileEdgeModal() {
  document.getElementById('tile-edge-modal').style.display = 'none';
}

function renderTileEdgeAvail() {
  const wrap = document.getElementById('te-avail-sprites');
  wrap.innerHTML = '';
  if (!tileEdgeSpriteData?.length) {
    wrap.innerHTML = '<span style="font-size:.72rem;color:var(--muted)">No tile sprites found — create some in the Sprite Designer first.</span>';
    return;
  }
  tileEdgeSpriteData.forEach(name => {
    const chip = document.createElement('span');
    chip.className = 'ta-avail-chip';
    chip.textContent = name;
    chip.addEventListener('click', () => {
      if (!tileEdgeFocused) { toast('Click an input cell first', 'error'); return; }
      const { char, dir } = tileEdgeFocused;
      if (!tileEdgeConfig[char]) tileEdgeConfig[char] = {};
      tileEdgeConfig[char][dir] = name;
      renderTileEdgeRows();
      // Re-focus the same cell after re-render
      setTimeout(() => {
        const inp = document.getElementById(`te-inp-${char}-${dir}`);
        if (inp) { inp.focus(); tileEdgeFocused = { char, dir }; }
      }, 0);
    });
    wrap.appendChild(chip);
  });
}

function renderTileEdgeRows() {
  const wrap = document.getElementById('te-tile-rows');
  wrap.innerHTML = '';

  TILE_DEFS.forEach(({ char, label, bg }) => {
    const cfg    = tileEdgeConfig[char];
    const autoRot = cfg && !cfg.top && !cfg.right && !cfg.bottom && !cfg.left && cfg.all !== undefined;

    const row = document.createElement('div');
    row.className = 'ta-tile-row';
    row.style.alignItems = 'start';

    // Badge
    const badge = document.createElement('div');
    badge.className = 'ta-char';
    badge.style.cssText = `background:${bg};margin-top:8px`;
    badge.textContent = char;
    row.appendChild(badge);

    // Config area
    const mid = document.createElement('div');
    mid.style.minWidth = '0';

    if (!cfg) {
      const ph = document.createElement('span');
      ph.style.cssText = 'font-size:.72rem;color:var(--muted);font-style:italic;line-height:2.2';
      ph.textContent = `${label} — disabled`;
      mid.appendChild(ph);
    } else {
      // Auto-rotate toggle
      const modeRow = document.createElement('div');
      modeRow.style.cssText = 'display:flex;align-items:center;gap:8px;margin-bottom:8px';

      const autoLbl = document.createElement('label');
      autoLbl.style.cssText = 'display:flex;align-items:center;gap:5px;font-size:.7rem;color:var(--muted);cursor:pointer';
      const autoCb = document.createElement('input');
      autoCb.type = 'checkbox';
      autoCb.checked = !!autoRot;
      autoCb.addEventListener('change', () => {
        if (autoCb.checked) {
          // Switch to auto-rotate: keep 'all', clear per-direction
          const prev = cfg.top || cfg.all || '';
          tileEdgeConfig[char] = { all: prev };
        } else {
          // Switch to per-direction
          const prev = cfg.all || '';
          tileEdgeConfig[char] = { top: prev, right: '', bottom: '', left: '' };
        }
        renderTileEdgeRows();
      });
      autoLbl.append(autoCb, 'Auto-rotate (one sprite for all directions)');
      modeRow.appendChild(autoLbl);
      mid.appendChild(modeRow);

      // Inputs
      const inputGrid = document.createElement('div');
      inputGrid.style.cssText = 'display:grid;gap:6px;';
      inputGrid.style.gridTemplateColumns = autoRot ? '1fr' : '1fr 1fr';

      const dirs = autoRot ? ['all'] : EDGE_DIR_KEYS;
      dirs.forEach(dir => {
        const cell = document.createElement('div');
        cell.style.cssText = 'display:flex;align-items:center;gap:5px';

        const dirLabel = document.createElement('span');
        dirLabel.style.cssText = 'font-size:.68rem;color:var(--muted);min-width:36px;text-align:right;font-family:var(--mono)';
        dirLabel.textContent = dir === 'all' ? 'All' : `${EDGE_DIR_ICONS[dir]} ${dir}`;

        const inp = document.createElement('input');
        inp.type = 'text';
        inp.id = `te-inp-${char}-${dir}`;
        inp.value = cfg[dir] ?? '';
        inp.placeholder = 'sprite name…';
        inp.style.cssText = 'background:var(--bg);border:1px solid var(--border);border-radius:4px;color:var(--text);padding:3px 7px;font-size:.72rem;font-family:var(--mono);flex:1;min-width:0;outline:none';
        inp.addEventListener('focus', () => {
          tileEdgeFocused = { char, dir };
          inp.style.borderColor = 'var(--accent)';
        });
        inp.addEventListener('blur', () => {
          inp.style.borderColor = '';
          tileEdgeConfig[char][dir] = inp.value.trim();
        });
        inp.addEventListener('input', () => { tileEdgeConfig[char][dir] = inp.value.trim(); });

        const clrBtn = document.createElement('button');
        clrBtn.type = 'button';
        clrBtn.style.cssText = 'background:none;border:none;color:var(--muted);cursor:pointer;padding:2px 4px;font-size:.8rem';
        clrBtn.title = 'Clear';
        clrBtn.textContent = '✕';
        clrBtn.addEventListener('click', () => {
          tileEdgeConfig[char][dir] = '';
          renderTileEdgeRows();
        });

        cell.append(dirLabel, inp, clrBtn);
        inputGrid.appendChild(cell);
      });
      mid.appendChild(inputGrid);
    }

    row.appendChild(mid);

    // Enable toggle
    const toggle = document.createElement('div');
    toggle.style.cssText = 'display:flex;flex-direction:column;align-items:center;gap:4px;flex-shrink:0;padding-top:8px';
    const cb = document.createElement('input');
    cb.type = 'checkbox';
    cb.checked = !!cfg;
    cb.addEventListener('change', () => {
      if (cb.checked) {
        tileEdgeConfig[char] = { all: '', top: '', right: '', bottom: '', left: '' };
      } else {
        delete tileEdgeConfig[char];
        if (tileEdgeFocused?.char === char) tileEdgeFocused = null;
      }
      renderTileEdgeRows();
    });
    const cbLbl = document.createElement('span');
    cbLbl.style.cssText = 'font-size:.6rem;color:var(--muted)';
    cbLbl.textContent = cfg ? 'ON' : 'OFF';
    toggle.append(cb, cbLbl);
    row.appendChild(toggle);

    wrap.appendChild(row);
  });
}

function applyTileEdgeConfig() {
  // Strip entries where all sprite names are empty
  const cleaned = {};
  Object.entries(tileEdgeConfig).forEach(([char, cfg]) => {
    if (!cfg) return;
    const vals = Object.values(cfg).filter(v => v && v.trim());
    if (vals.length) cleaned[char] = cfg;
  });
  gameData.tileEdgeSprites = cleaned;
  dirty = true;
  closeTileEdgeModal();
  toast('Tile edges set — hit Save Map to write to game');
}

document.getElementById('tile-edge-modal').addEventListener('click', e => {
  if (e.target === document.getElementById('tile-edge-modal')) closeTileEdgeModal();
});

// ── Resize ────────────────────────────────────────────────────
function openResizeModal() {
  const { cols, rows } = getMapDims();
  document.getElementById('resize-cols').value = cols;
  document.getElementById('resize-rows').value = rows;
  document.getElementById('resize-modal').style.display = 'flex';
}

function closeResizeModal() {
  document.getElementById('resize-modal').style.display = 'none';
}

function confirmResize() {
  const newCols = Math.max(4, Math.min(200, parseInt(document.getElementById('resize-cols').value) || 40));
  const newRows = Math.max(4, Math.min(200, parseInt(document.getElementById('resize-rows').value) || 24));
  const fill    = document.getElementById('resize-fill').value || 'G';
  const { cols: oldCols, rows: oldRows } = getMapDims();

  if (newCols === oldCols && newRows === oldRows) { closeResizeModal(); return; }

  const newTiles = Array.from({ length: newRows }, (_, y) =>
    Array.from({ length: newCols }, (_, x) => mapTiles[y]?.[x] ?? fill)
  );
  mapTiles = newTiles;

  // Update stored cols/rows so the map object knows its new size
  const m = activeMap();
  m.cols = newCols;
  m.rows = newRows;

  closeResizeModal();
  redraw();
  dirty = true;
  toast(`Map resized to ${newCols}×${newRows}`);
}

document.getElementById('resize-modal').addEventListener('click', e => {
  if (e.target === document.getElementById('resize-modal')) closeResizeModal();
});

init();
</script>
@endpush
