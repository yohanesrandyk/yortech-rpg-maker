@extends('layouts.admin')
@section('page-title', '🏗️ Props & Buildings')

@section('actions')
  <select id="map-select" style="background:var(--card);border:1px solid var(--border);border-radius:5px;color:var(--text);padding:5px 10px;font-size:.8rem" onchange="onMapChange()"></select>
  <button class="btn btn-primary" onclick="saveAll()" id="btn-save">💾 Save</button>
@endsection

@push('styles')
<style>
  .page-content { padding: 0 !important; overflow: hidden !important; display: grid; grid-template-columns: 1fr 380px; height: calc(100vh - 53px); }

  /* ── LEFT: list panel ── */
  .list-panel { overflow-y: auto; padding: 20px 24px; display: flex; flex-direction: column; }

  .tabs { display: flex; gap: 2px; margin: -20px -24px 18px; background: var(--panel); border-bottom: 1px solid var(--border); padding: 0 20px; flex-shrink: 0; }
  .tab { padding: 12px 16px; font-size: .8rem; cursor: pointer; color: var(--muted); border-bottom: 3px solid transparent; transition: color .15s; white-space: nowrap; }
  .tab:hover { color: var(--text); }
  .tab.active { color: var(--text); border-bottom-color: var(--accent); }
  .tab-panel { display: none; }
  .tab-panel.active { display: block; }

  .item-list { display: flex; flex-direction: column; gap: 8px; }
  .item-row {
    background: var(--panel); border: 1px solid var(--border); border-radius: 8px;
    padding: 10px 12px; display: grid; align-items: start; gap: 8px;
    grid-template-columns: 1fr auto; cursor: pointer; transition: border-color .15s;
  }
  .item-row:hover { border-color: rgba(233,69,96,.3); }
  .item-row.highlighted { border-color: var(--accent); background: rgba(233,69,96,.07); }
  .row-fields { display: flex; gap: 7px; flex-wrap: wrap; align-items: flex-end; }
  .row-actions { display: flex; gap: 5px; align-items: center; flex-shrink: 0; padding-top: 2px; }

  .small-input {
    background: var(--bg); border: 1px solid var(--border); border-radius: 5px;
    color: var(--text); padding: 5px 7px; font-size: .77rem; font-family: var(--mono); width: 68px;
  }
  .small-input:focus { outline: none; border-color: var(--accent); }
  .small-input.wide { width: 96px; }
  .small-input.xwide { width: 180px; }
  .small-input.narrow { width: 52px; }
  select.small-input { width: 88px; }
  .field-wrap { display: flex; flex-direction: column; gap: 3px; }
  .field-wrap label { font-size: .63rem; color: var(--muted); }

  .collider-section { display: flex; gap: 6px; align-items: flex-end; margin-top: 5px; padding-top: 5px; border-top: 1px dashed var(--border); flex-wrap: wrap; }
  .collider-label { font-size: .63rem; color: var(--muted); align-self: center; }

  .add-btn { margin-top: 10px; }

  /* ── RIGHT: map panel ── */
  .map-panel {
    border-left: 1px solid var(--border); background: var(--panel);
    display: flex; flex-direction: column; overflow: hidden;
  }
  .map-panel-header {
    padding: 10px 14px 8px; border-bottom: 1px solid var(--border); flex-shrink: 0;
    font-size: .62rem; letter-spacing: .1em; color: var(--muted); text-transform: uppercase;
  }
  .place-toolbar {
    padding: 10px 12px; border-bottom: 1px solid var(--border); flex-shrink: 0;
    display: flex; flex-direction: column; gap: 7px;
  }
  .place-toolbar label { font-size: .65rem; color: var(--muted); }
  .place-toolbar select {
    width: 100%; background: var(--bg); border: 1px solid var(--border); border-radius: 5px;
    color: var(--text); padding: 5px 8px; font-size: .78rem;
  }
  .place-toolbar select:focus { outline: none; border-color: var(--accent); }

  .mode-indicator {
    padding: 6px 10px; border-radius: 6px; font-size: .72rem; text-align: center;
    background: rgba(233,69,96,.12); border: 1px solid rgba(233,69,96,.3); color: var(--accent);
    display: none;
  }
  .mode-indicator.active { display: block; }

  #map-canvas-wrap {
    flex: 1; overflow: hidden; display: flex; align-items: center; justify-content: center;
    padding: 10px;
  }
  #map-canvas {
    image-rendering: pixelated; display: block; cursor: crosshair;
    border-radius: 4px; border: 1px solid var(--border);
  }
  .map-coords {
    padding: 5px 12px 8px; font-size: .68rem; font-family: var(--mono);
    color: var(--muted); flex-shrink: 0; height: 26px; text-align: right;
  }

  .map-legend {
    padding: 8px 12px; border-top: 1px solid var(--border); flex-shrink: 0;
    display: flex; gap: 12px; flex-wrap: wrap;
  }
  .legend-item { display: flex; align-items: center; gap: 5px; font-size: .65rem; color: var(--muted); }
  .legend-dot { width: 10px; height: 10px; border-radius: 2px; flex-shrink: 0; }
</style>
@endpush

@section('content')
{{-- LEFT: List panel --}}
<div class="list-panel">
  <div class="tabs">
    <div class="tab active" onclick="switchTab('buildings')">🏠 Buildings</div>
    <div class="tab" onclick="switchTab('objects')">📦 Objects</div>
    <div class="tab" onclick="switchTab('fences')">🌿 Fences</div>
  </div>

  <div class="tab-panel active" id="panel-buildings">
    <div class="item-list" id="list-buildings"></div>
    <button class="btn btn-ghost add-btn" onclick="quickAdd('buildings')">+ Add Building</button>
  </div>
  <div class="tab-panel" id="panel-objects">
    <div class="item-list" id="list-objects"></div>
    <button class="btn btn-ghost add-btn" onclick="quickAdd('objects')">+ Add Object</button>
  </div>
  <div class="tab-panel" id="panel-fences">
    <div class="item-list" id="list-fences"></div>
    <button class="btn btn-ghost add-btn" onclick="quickAdd('fences')">+ Add Fence</button>
  </div>
</div>

{{-- RIGHT: Map panel --}}
<div class="map-panel">
  <div class="map-panel-header">🗺 Click to Place</div>

  <div class="place-toolbar">
    <div>
      <label>Category</label>
      <select id="place-cat" onchange="updateVariantSelect()">
        <option value="buildings">🏠 Building</option>
        <option value="objects">📦 Object</option>
        <option value="fences">🌿 Fence</option>
      </select>
    </div>
    <div id="variant-wrap">
      <label>Type / Variant</label>
      <select id="place-variant"></select>
    </div>
    <div id="mode-indicator" class="mode-indicator">📍 Move mode — click map to reposition</div>
  </div>

  <div id="map-canvas-wrap">
    <canvas id="map-canvas"></canvas>
  </div>
  <div class="map-coords" id="map-coords"></div>

  <div class="map-legend">
    <div class="legend-item"><div class="legend-dot" style="background:#5b8ad0"></div> Building</div>
    <div class="legend-item"><div class="legend-dot" style="background:#4caf87;border-radius:50%"></div> Object</div>
    <div class="legend-item"><div class="legend-dot" style="background:#e94560"></div> Fence</div>
  </div>
</div>
@endsection

@push('scripts')
<script>
const GAME_UUID = '{{ $game->id }}';
const WORLD_W = 640, WORLD_H = 384, TILE = 16;

let gameData    = null;   // full multi-map data
let activeMapId = null;

function mergeOldObjects(trees, decor) {
  return [
    ...trees.map(t => ({ x:t.x, y:t.y, kind:t.kind??t.variant??'oak', width:t.width??28, ...(t.collider?{collider:t.collider}:{}), ...(t.spriteFrames?{spriteFrames:t.spriteFrames}:{}), ...(t.frameDuration?{frameDuration:t.frameDuration}:{}) })),
    ...decor.map(d => ({ x:d.x, y:d.y, kind:d.kind??'crate', width:d.width??10, ...(d.collider?{collider:d.collider}:{}), ...(d.spriteFrames?{spriteFrames:d.spriteFrames}:{}), ...(d.frameDuration?{frameDuration:d.frameDuration}:{}) })),
  ];
}

function ensureMultiMap(data) {
  if (!data.maps) {
    const mapId = 'map_default';
    data.maps = [{
      id: mapId, name: 'World', tiles: data.map || [],
      buildings: data.buildings || [],
      objects: mergeOldObjects(data.prop_trees || [], data.decor_patches || []),
      fences: data.fences || [],
      npcs: data.npcs || [], warps: [],
    }];
    data.startMap = mapId;
  }
  data.maps.forEach(m => {
    if (!m.objects) m.objects = mergeOldObjects(m.prop_trees ?? m.propTrees ?? [], m.decor_patches ?? m.decorPatches ?? []);
    if (!m.buildings) m.buildings = [];
    if (!m.fences) m.fences = [];
  });
  return data;
}

function buildMapSelector() {
  const sel = document.getElementById('map-select');
  sel.innerHTML = '';
  gameData.maps.forEach(m => {
    const opt = document.createElement('option');
    opt.value = m.id; opt.textContent = m.name;
    sel.appendChild(opt);
  });
  sel.value = activeMapId;
}

function onMapChange() {
  activeMapId = document.getElementById('map-select').value;
  gd = gameData.maps.find(m => m.id === activeMapId) ?? gameData.maps[0];
  if (!gd.objects) gd.objects = mergeOldObjects(gd.prop_trees ?? gd.propTrees ?? [], gd.decor_patches ?? gd.decorPatches ?? []);
  updateVariantSelect();
  initMap();
  renderAll();
}
const TILE_COLORS = { G:'#4a7c59', P:'#c8a86b', W:'#2d6a8f', F:'#8b5e3c', H:'#5a4a3a' };

const VARIANTS = {
  buildings: ['farmhouse','barn','cottage','shop','tower','windmill'],
  objects:   ['oak','pine','crate','barrel','bench','sign','reeds','log','flower','lamp','campfire','cart','well'],
  fences:    ['fence'],
};

const BUILDING_PRESETS = {
  farmhouse: { width:64, height:40, baseHeight:18, label:'Farmhouse', collider:{ x:8,  y:18, width:48, height:18 } },
  barn:      { width:72, height:44, baseHeight:20, label:'Barn',      collider:{ x:10, y:20, width:52, height:20 } },
  cottage:   { width:56, height:34, baseHeight:16, label:'Cottage',   collider:{ x:8,  y:16, width:40, height:16 } },
  shop:      { width:76, height:42, baseHeight:18, label:'Shop',      collider:{ x:10, y:18, width:56, height:18 } },
  tower:     { width:54, height:60, baseHeight:18, label:'Tower',     collider:{ x:12, y:20, width:30, height:28 } },
  windmill:  { width:74, height:46, baseHeight:16, label:'Windmill',  collider:{ x:18, y:18, width:34, height:20 } },
};

const OBJECT_PRESETS = {
  oak:      { width: 28, collider:{ x:9,  y:-12, width:10, height:12 } },
  pine:     { width: 24, collider:{ x:8,  y:-12, width:10, height:12 } },
  crate:    { width: 12, collider:{ x:0,  y:-8,  width:12, height:10 } },
  barrel:   { width: 10, collider:{ x:0,  y:-8,  width:10, height:10 } },
  bench:    { width: 18, collider:{ x:0,  y:-4,  width:18, height:6  } },
  sign:     { width: 12, collider:{ x:1,  y:-8,  width:10, height:10 } },
  reeds:    { width: 10, collider:null },
  log:      { width: 12, collider:{ x:0,  y:-4,  width:12, height:6  } },
  flower:   { width: 10, collider:null },
  lamp:     { width: 10, collider:{ x:2,  y:-12, width:6,  height:14 } },
  campfire: { width: 12, collider:{ x:1,  y:-6,  width:10, height:8  } },
  cart:     { width: 20, collider:{ x:0,  y:-8,  width:20, height:10 } },
  well:     { width: 18, collider:{ x:0,  y:-12, width:18, height:14 } },
};

// Default templates when adding a new item
const DEFAULTS = {
  buildings: (x,y,type='farmhouse') => {
    const preset = BUILDING_PRESETS[type] ?? BUILDING_PRESETS.farmhouse;
    return {
      type,
      x,
      y,
      width: preset.width,
      height: preset.height,
      baseHeight: preset.baseHeight,
      label: preset.label,
      collider: preset.collider ? {
        x: x + preset.collider.x,
        y: y + preset.collider.y,
        width: preset.collider.width,
        height: preset.collider.height,
      } : undefined,
    };
  },
  objects:   (x,y,kind='oak') => {
    const preset = OBJECT_PRESETS[kind] ?? OBJECT_PRESETS.oak;
    return {
      x,
      y,
      kind,
      width: preset.width ?? 16,
      ...(preset.collider ? {
        collider: {
          x: x + preset.collider.x,
          y: y + preset.collider.y,
          width: preset.collider.width,
          height: preset.collider.height,
        },
      } : {}),
    };
  },
  fences:    (x,y) => ({ x, y, width:32, height:4 }),
};

let gd          = null;
let moveTarget  = null;  // { cat, index } — when in move mode
let spriteLibrary = { buildings: [], objects: [] };
let _spriteData = {};
const mapCanvas = document.getElementById('map-canvas');
const mapCtx    = mapCanvas.getContext('2d');
let mapScale    = 1;

// ── Init ──
async function init() {
  const [raw, spriteData] = await Promise.all([
    apiGet(`{{ url('api/games') }}/${GAME_UUID}/game-data`),
    apiGet(`{{ url('api/games') }}/${GAME_UUID}/sprite-data`),
  ]);
  _spriteData = spriteData;
  spriteLibrary = {
    buildings: Object.keys(spriteData.buildings ?? {}),
    objects: [...Object.keys(spriteData.nature ?? {}), ...Object.keys(spriteData.props ?? {})],
  };
  gameData   = ensureMultiMap(raw);
  activeMapId = gameData.startMap ?? gameData.maps[0].id;
  buildMapSelector();
  gd = gameData.maps.find(m => m.id === activeMapId) ?? gameData.maps[0];
  updateVariantSelect();
  initMap();
  renderAll();
}

function renderAll() {
  renderBuildings(); renderObjects(); renderFences(); drawMap();
}

function buildingRatio(type) {
  const s = (_spriteData.buildings ?? {})[type];
  if (!s || !s.rows?.length || !s.rows[0]?.length) return null;
  return s.rows.length / s.rows[0].length;
}

// ── Tab switching ──
function switchTab(name) {
  const tabs = ['buildings','objects','fences'];
  document.querySelectorAll('.tab').forEach((t,i) => t.classList.toggle('active', tabs[i] === name));
  document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
  document.getElementById('panel-' + name).classList.add('active');
  document.getElementById('place-cat').value = name;
  updateVariantSelect();
}

// ── Variant select ──
function updateVariantSelect() {
  const cat = document.getElementById('place-cat').value;
  const sel = document.getElementById('place-variant');
  const vars = VARIANTS[cat] ?? [];
  const prev = sel.value;
  sel.innerHTML = vars.map(v => `<option value="${v}">${v}</option>`).join('');
  if (vars.includes(prev)) sel.value = prev;
  document.getElementById('variant-wrap').style.display = cat === 'fences' ? 'none' : '';
}

// ── Field helpers ──
function nf(label, key, val, cls='', title='', readonly=false) {
  return `<div class="field-wrap"><label>${label}</label><input class="small-input ${cls}" data-key="${key}" type="number" value="${val??0}"${readonly?' readonly style="opacity:.6"':''}${title?` title="${title}"`:''}></div>`;
}
function sf(label, key, val, options) {
  const opts = options.map(o=>`<option value="${o}" ${o===val?'selected':''}>${o}</option>`).join('');
  return `<div class="field-wrap"><label>${label}</label><select class="small-input" data-key="${key}">${opts}</select></div>`;
}
function tf(label, key, val, cls='') {
  return `<div class="field-wrap"><label>${label}</label><input class="small-input ${cls}" data-key="${key}" type="text" value="${val??''}"></div>`;
}
function animationValue(item) {
  return Array.isArray(item?.spriteFrames) ? item.spriteFrames.join(', ') : '';
}
function animationSpriteSuggestions(cat) {
  return (spriteLibrary[cat] ?? []).slice(0, 8).join(', ');
}
function animationFields(cat, item) {
  const hint = animationSpriteSuggestions(cat);
  const frameLabel = cat === 'buildings' ? 'Anim Sprites' : 'Anim Frames';
  return `
    ${tf(frameLabel, 'sprite_frames', animationValue(item), 'xwide')}
    ${nf('FrameMs', 'frame_ms', item.frameDuration ?? 220, 'narrow')}
    <div class="field-wrap" style="min-width:150px">
      <label>Hint</label>
      <div style="font-size:.62rem;color:var(--muted);line-height:1.35;max-width:170px">${hint || 'Add sprites in Sprite Designer first'}</div>
    </div>
  `;
}
function colliderHtml(c) {
  if (!c) return '';
  return `<div class="collider-section"><span class="collider-label">Collider</span>${nf('X','col_x',c.x,'narrow')}${nf('Y','col_y',c.y,'narrow')}${nf('W','col_w',c.width,'narrow')}${nf('H','col_h',c.height,'narrow')}</div>`;
}
function readRow(el) {
  const v = {};
  el.querySelectorAll('[data-key]').forEach(i => { v[i.dataset.key] = i.type==='number' ? Number(i.value) : i.value; });
  return v;
}
function setField(row, key, value) {
  const input = row.querySelector(`[data-key="${key}"]`);
  if (input) input.value = value ?? '';
}
function parseFrameNames(value) {
  return String(value ?? '')
    .split(',')
    .map(v => v.trim())
    .filter(Boolean);
}
function moveBtn(cat, i) {
  return `<button class="btn btn-ghost" title="Click map to reposition" style="padding:4px 7px;font-size:.78rem" onclick="enterMoveMode('${cat}',${i})">📍</button>`;
}
function delBtnHtml(fn) {
  return `<button class="btn btn-danger" style="padding:4px 8px" onclick="${fn}">×</button>`;
}

// ── Render lists ──
function renderBuildings() {
  const list = document.getElementById('list-buildings');
  list.innerHTML = '';
  gd.buildings.forEach((b,i) => {
    const row = document.createElement('div');
    row.className = 'item-row' + (moveTarget?.cat==='buildings'&&moveTarget.index===i ? ' highlighted' : '');
    row.innerHTML = `
      <div>
        <div class="row-fields">
          ${sf('Type','type',b.type,VARIANTS.buildings)} ${tf('Label','label',b.label,'wide')}
          ${nf('X','x',b.x)} ${nf('Y','y',b.y)}
          ${nf('W','width',b.width)} ${nf('H','height',b.height,'narrow','auto-computed from sprite ratio',true)}
          ${nf('BaseH','baseHeight',b.baseHeight,'narrow')}
          ${animationFields('buildings', b)}
        </div>
        ${colliderHtml(b.collider)}
      </div>
      <div class="row-actions">${moveBtn('buildings',i)} ${delBtnHtml(`delItem('buildings',${i})`)}</div>`;
    list.appendChild(row);
  });
}

function renderObjects() {
  const list = document.getElementById('list-objects');
  list.innerHTML = '';
  gd.objects.forEach((o,i) => {
    const row = document.createElement('div');
    row.className = 'item-row' + (moveTarget?.cat==='objects'&&moveTarget.index===i ? ' highlighted' : '');
    row.innerHTML = `
      <div>
        <div class="row-fields">
          ${sf('Kind','kind',o.kind,VARIANTS.objects)} ${nf('X','x',o.x)} ${nf('Y','y',o.y)}
          ${nf('W','width',o.width ?? 16,'narrow')}
          ${animationFields('objects', o)}
        </div>
        ${colliderHtml(o.collider)}
      </div>
      <div class="row-actions">${moveBtn('objects',i)} ${delBtnHtml(`delItem('objects',${i})`)}</div>`;
    list.appendChild(row);
  });
}

function renderFences() {
  const list = document.getElementById('list-fences');
  list.innerHTML = '';
  gd.fences.forEach((f,i) => {
    const row = document.createElement('div');
    row.className = 'item-row' + (moveTarget?.cat==='fences'&&moveTarget.index===i ? ' highlighted' : '');
    row.innerHTML = `
      <div class="row-fields">
        ${nf('X','x',f.x)} ${nf('Y','y',f.y)} ${nf('W','width',f.width)} ${nf('H','height',f.height)}
      </div>
      <div class="row-actions">${moveBtn('fences',i)} ${delBtnHtml(`delItem('fences',${i})`)}</div>`;
    list.appendChild(row);
  });
}

// ── Quick add (old-style at center, or map click) ──
function quickAdd(cat) {
  collectAll();
  const variant = document.getElementById('place-variant').value;
  const item = cat === 'fences' ? DEFAULTS[cat](320, 192) : DEFAULTS[cat](320, 192, variant);
  getData(cat).push(item);
  renderAll();
  // Auto-switch tab
  switchTab(cat);
  // Enter move mode on the new item so user can immediately click to place
  const arr = getData(cat);
  enterMoveMode(cat, arr.length - 1);
}

function getData(cat) {
  return { buildings: gd.buildings, objects: gd.objects, fences: gd.fences }[cat];
}

function delItem(cat, i) {
  if (!confirm('Delete?')) return;
  collectAll();
  getData(cat).splice(i, 1);
  if (moveTarget?.cat === cat) exitMoveMode();
  renderAll();
}

// ── Move mode ──
function applyBuildingPresetToRow(row, type, previousType = '') {
  const preset = BUILDING_PRESETS[type] ?? BUILDING_PRESETS.farmhouse;
  const x = Number(row.querySelector('[data-key="x"]')?.value ?? 0);
  const y = Number(row.querySelector('[data-key="y"]')?.value ?? 0);
  const labelInput = row.querySelector('[data-key="label"]');
  const previousLabel = labelInput?.value ?? '';
  const previousPresetLabel = (BUILDING_PRESETS[previousType] ?? {}).label;

  setField(row, 'width', preset.width);
  const ratio = buildingRatio(type);
  setField(row, 'height', ratio !== null ? Math.round(preset.width * ratio) : preset.height);
  setField(row, 'baseHeight', preset.baseHeight);

  if (labelInput && (!previousLabel || previousLabel === previousPresetLabel)) {
    labelInput.value = preset.label;
  }

  if (preset.collider) {
    setField(row, 'col_x', x + preset.collider.x);
    setField(row, 'col_y', y + preset.collider.y);
    setField(row, 'col_w', preset.collider.width);
    setField(row, 'col_h', preset.collider.height);
  }
}

function applyObjectPresetToRow(row, kind) {
  const preset = OBJECT_PRESETS[kind] ?? OBJECT_PRESETS.oak;
  const x = Number(row.querySelector('[data-key="x"]')?.value ?? 0);
  const y = Number(row.querySelector('[data-key="y"]')?.value ?? 0);

  setField(row, 'width', preset.width ?? 16);

  if (!preset.collider) {
    setField(row, 'col_x', '');
    setField(row, 'col_y', '');
    setField(row, 'col_w', '');
    setField(row, 'col_h', '');
    return;
  }

  setField(row, 'col_x', x + preset.collider.x);
  setField(row, 'col_y', y + preset.collider.y);
  setField(row, 'col_w', preset.collider.width);
  setField(row, 'col_h', preset.collider.height);
}

document.addEventListener('change', e => {
  const target = e.target;
  if (!(target instanceof HTMLElement) || !target.matches('.item-row [data-key]')) return;

  const row = target.closest('.item-row');
  if (!row) return;

  if (target.dataset.key === 'type') {
    const previousType = target.dataset.prevValue ?? '';
    applyBuildingPresetToRow(row, target.value, previousType);
    target.dataset.prevValue = target.value;
    return;
  }

  if (target.dataset.key === 'kind') {
    applyObjectPresetToRow(row, target.value);
  }
});

document.addEventListener('input', e => {
  const target = e.target;
  if (!(target instanceof HTMLElement)) return;
  if (target.matches('#list-buildings .item-row [data-key="width"]')) {
    const row = target.closest('.item-row');
    if (!row) return;
    const typeEl = row.querySelector('[data-key="type"]');
    const ratio = typeEl ? buildingRatio(typeEl.value) : null;
    if (ratio !== null) {
      const w = Number(target.value) || 0;
      setField(row, 'height', Math.round(w * ratio));
    }
  }
});

function enterMoveMode(cat, index) {
  collectAll();
  moveTarget = { cat, index };
  document.getElementById('mode-indicator').classList.add('active');
  // Sync place-cat dropdown + tab
  document.getElementById('place-cat').value = cat;
  updateVariantSelect();
  renderAll(); // re-highlight
  toast('Click on the map to reposition this item');
}

function exitMoveMode() {
  moveTarget = null;
  document.getElementById('mode-indicator').classList.remove('active');
}

// ── Map ──
function initMap() {
  const wrap = document.getElementById('map-canvas-wrap');
  const maxW = wrap.clientWidth  - 20;
  const maxH = wrap.clientHeight - 20;
  mapScale = Math.min(maxW / WORLD_W, maxH / WORLD_H, 1);
  mapCanvas.width  = Math.round(WORLD_W * mapScale);
  mapCanvas.height = Math.round(WORLD_H * mapScale);
}

function drawMap() {
  const ctx = mapCtx;
  const s   = mapScale;
  ctx.clearRect(0, 0, mapCanvas.width, mapCanvas.height);

  // Tile map
  const tileRows = gd.tiles ?? gd.map ?? [];
  if (tileRows.length) {
    tileRows.forEach((row, ty) => {
      for (let tx = 0; tx < row.length; tx++) {
        ctx.fillStyle = TILE_COLORS[row[tx]] ?? TILE_COLORS.G;
        ctx.fillRect(tx*TILE*s, ty*TILE*s, TILE*s, TILE*s);
      }
    });
  }

  // Buildings (blue rect)
  gd.buildings.forEach((b, i) => {
    const hl = moveTarget?.cat==='buildings'&&moveTarget.index===i;
    ctx.fillStyle   = hl ? 'rgba(100,160,255,.6)' : 'rgba(91,138,208,.5)';
    ctx.strokeStyle = hl ? '#ffffff' : '#5b8ad0';
    ctx.lineWidth   = hl ? 2 : 1;
    ctx.fillRect(b.x*s, b.y*s, (b.width||32)*s, (b.height||24)*s);
    ctx.strokeRect(b.x*s, b.y*s, (b.width||32)*s, (b.height||24)*s);
    ctx.fillStyle = hl ? '#fff' : '#aad0ff';
    ctx.font = `${Math.max(7, 9*s)}px sans-serif`;
    ctx.fillText(b.label ?? b.type, b.x*s+2, b.y*s+10*s);
  });

  // Objects (trees + decor unified)
  const OBJ_COLORS = {
    oak:'#4caf87', pine:'#2d7a55', crate:'#f5a623', barrel:'#b67c44', bench:'#8a5b38',
    sign:'#e0c060', reeds:'#8bc34a', log:'#a0724a', flower:'#e91e8c', lamp:'#f7e27a',
    campfire:'#ff8c42', cart:'#91613c', well:'#7a8fa3'
  };
  gd.objects.forEach((o, i) => {
    const hl = moveTarget?.cat==='objects'&&moveTarget.index===i;
    ctx.beginPath();
    ctx.arc(o.x*s, o.y*s, hl ? 7*s : 5*s, 0, Math.PI*2);
    ctx.fillStyle   = hl ? '#fff' : (OBJ_COLORS[o.kind] ?? '#4caf87');
    ctx.strokeStyle = hl ? (OBJ_COLORS[o.kind] ?? '#4caf87') : '#2d5a3d';
    ctx.lineWidth   = hl ? 2 : 1;
    ctx.fill(); ctx.stroke();
  });

  // Fences (red outlines)
  gd.fences.forEach((f, i) => {
    const hl = moveTarget?.cat==='fences'&&moveTarget.index===i;
    ctx.strokeStyle = hl ? '#ff8888' : '#e94560';
    ctx.lineWidth   = hl ? 3 : 2;
    ctx.strokeRect(f.x*s, f.y*s, (f.width||16)*s, Math.max(3, (f.height||4)*s));
  });
}

// Canvas mouse events
mapCanvas.addEventListener('mousemove', e => {
  const rect = mapCanvas.getBoundingClientRect();
  const wx = Math.round((e.clientX - rect.left) / mapScale);
  const wy = Math.round((e.clientY - rect.top)  / mapScale);
  document.getElementById('map-coords').textContent =
    `World: (${wx}, ${wy})  Tile: (${Math.floor(wx/TILE)}, ${Math.floor(wy/TILE)})`;
});

mapCanvas.addEventListener('mouseleave', () => {
  document.getElementById('map-coords').textContent = '';
});

mapCanvas.addEventListener('click', e => {
  const rect = mapCanvas.getBoundingClientRect();
  const wx = Math.round((e.clientX - rect.left) / mapScale);
  const wy = Math.round((e.clientY - rect.top)  / mapScale);

  if (moveTarget) {
    // Reposition existing item
    const arr = getData(moveTarget.cat);
    const item = arr[moveTarget.index];
    if (!item) { exitMoveMode(); return; }

    const dx = wx - item.x, dy = wy - item.y;
    item.x = wx; item.y = wy;
    // Shift collider if present
    if (item.collider) {
      item.collider.x += dx;
      item.collider.y += dy;
    }
    exitMoveMode();
    renderAll();
    toast('Repositioned! Hit Save when done.');
  } else {
    // Place new item
    const cat  = document.getElementById('place-cat').value;
    const variant = document.getElementById('place-variant').value;
    collectAll();
    const item = cat === 'fences' ? DEFAULTS[cat](wx, wy) : DEFAULTS[cat](wx, wy, variant);

    getData(cat).push(item);
    switchTab(cat);
    renderAll();
    // Enter move mode on newly placed item so user can fine-tune
    enterMoveMode(cat, getData(cat).length - 1);
  }
});

// ── Collect all current input values into gd ──
function collectAll() {
  gd.buildings = [...document.getElementById('list-buildings').querySelectorAll('.item-row')].map((row,i) => {
    const v = readRow(row), existing = gd.buildings[i] || {};
    const col = existing.collider ? { x:v.col_x, y:v.col_y, width:v.col_w, height:v.col_h } : undefined;
    const spriteFrames = parseFrameNames(v.sprite_frames);
    return {
      type:v.type, x:v.x, y:v.y, width:v.width, height:v.height, baseHeight:v.baseHeight, label:v.label,
      ...(spriteFrames.length ? { spriteFrames } : {}),
      ...(Number(v.frame_ms) > 0 ? { frameDuration:Number(v.frame_ms) } : {}),
      ...(col?{collider:col}:{})
    };
  });
  gd.objects = [...document.getElementById('list-objects').querySelectorAll('.item-row')].map((row,i) => {
    const v = readRow(row), existing = gd.objects[i] || {};
    const col = existing.collider ? { x:v.col_x, y:v.col_y, width:v.col_w, height:v.col_h } : undefined;
    const spriteFrames = parseFrameNames(v.sprite_frames);
    return {
      x:v.x, y:v.y, kind:v.kind, width:Number(v.width) || 16,
      ...(spriteFrames.length ? { spriteFrames } : {}),
      ...(Number(v.frame_ms) > 0 ? { frameDuration:Number(v.frame_ms) } : {}),
      ...(col?{collider:col}:{})
    };
  });
  gd.fences = [...document.getElementById('list-fences').querySelectorAll('.item-row')].map(row => {
    const v = readRow(row);
    return { x:v.x, y:v.y, width:v.width, height:v.height };
  });
}

// ── Save ──
async function saveAll() {
  collectAll();
  const btn = document.getElementById('btn-save');
  btn.disabled = true;
  const res = await apiPut(`{{ url('api/games') }}/${GAME_UUID}/game-data`, gameData);
  btn.disabled = false;
  if (res.ok) toast('Props saved!');
  else toast('Save failed', 'error');
}

init();
</script>
@endpush
