@extends('layouts.admin')
@section('page-title', '👥 NPCs')

@section('actions')
  <select id="map-select" style="background:var(--card);border:1px solid var(--border);border-radius:5px;color:var(--text);padding:5px 10px;font-size:.8rem" onchange="onMapChange()"></select>
  <button class="btn btn-ghost" onclick="addNpc()">+ Add NPC</button>
  <button class="btn btn-primary" onclick="saveNpcs()" id="btn-save">💾 Save</button>
@endsection

@push('styles')
<style>
  .npc-grid { display: grid; grid-template-columns: 280px 1fr; gap: 20px; height: calc(100vh - 100px); }
  .npc-list { display: flex; flex-direction: column; gap: 8px; overflow-y: auto; }
  .npc-card {
    background: var(--panel); border: 1px solid var(--border); border-radius: 8px;
    padding: 12px 14px; cursor: pointer; display: flex; align-items: center; gap: 10px;
    transition: border-color .15s, background .15s;
  }
  .npc-card:hover { border-color: var(--accent); background: rgba(233,69,96,.05); }
  .npc-card.selected { border-color: var(--accent); background: rgba(233,69,96,.1); }
  .npc-avatar { width: 36px; height: 36px; border-radius: 50%; border: 2px solid; flex-shrink: 0; }
  .npc-card-info .name { font-size: .85rem; font-weight: 600; }
  .npc-card-info .role { font-size: .72rem; color: var(--muted); }
  .npc-del { margin-left: auto; background: none; border: none; color: var(--muted); cursor: pointer; font-size: 1.1rem; padding: 2px 4px; }
  .npc-del:hover { color: var(--accent); }

  .editor { background: var(--panel); border: 1px solid var(--border); border-radius: 10px; padding: 20px; overflow-y: auto; }
  .editor-empty { display: flex; align-items: center; justify-content: center; height: 200px; color: var(--muted); font-size: .85rem; }
  .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
  .form-grid.triple { grid-template-columns: 1fr 1fr 1fr; }
  .section-header { font-size: .7rem; color: var(--muted); letter-spacing: .1em; text-transform: uppercase; margin: 16px 0 8px; border-bottom: 1px solid var(--border); padding-bottom: 4px; }

  .color-row { display: flex; gap: 10px; align-items: flex-end; }
  .color-field { display: flex; flex-direction: column; gap: 4px; flex: 1; }
  .color-field label { font-size: .72rem; color: var(--muted); }
  .color-picker-wrap { display: flex; gap: 6px; align-items: center; }
  .color-picker-wrap input[type=color] { width: 36px; height: 30px; border: 1px solid var(--border); border-radius: 4px; background: none; cursor: pointer; padding: 2px; }
  .color-picker-wrap input[type=text] { flex: 1; background: var(--bg); border: 1px solid var(--border); border-radius: 4px; color: var(--text); padding: 4px 8px; font-size: .8rem; font-family: var(--mono); }
  .color-picker-wrap input[type=text]:focus { outline: none; border-color: var(--accent); }

  .dialogue-line { display: flex; gap: 8px; align-items: flex-start; }
  .dialogue-line .line-num { width: 20px; padding-top: 8px; font-size: .72rem; color: var(--muted); font-family: var(--mono); flex-shrink: 0; }
  .dialogue-line textarea { flex: 1; resize: vertical; min-height: 52px; }

  .facing-btns { display: flex; gap: 6px; }
  .facing-btn {
    padding: 5px 10px; border: 1px solid var(--border); border-radius: 5px;
    background: var(--bg); color: var(--muted); cursor: pointer; font-size: .78rem;
    transition: border-color .15s, color .15s;
  }
  .facing-btn:hover { color: var(--text); border-color: var(--muted); }
  .facing-btn.selected { background: rgba(233,69,96,.15); border-color: var(--accent); color: var(--accent); }

  .mini-map-wrap { position: relative; display: inline-block; }
  #npc-minimap { display: block; image-rendering: pixelated; border-radius: 6px; border: 1px solid var(--border); cursor: crosshair; }
  .mini-map-note { font-size: .7rem; color: var(--muted); margin-top: 4px; }
</style>
@endpush

@section('content')
<div class="npc-grid">
  <div>
    <div class="npc-list" id="npc-list"></div>
  </div>
  <div class="editor" id="editor">
    <div class="editor-empty">Select an NPC to edit</div>
  </div>
</div>
@endsection

@push('scripts')
<script>
const GAME_UUID = '{{ $game->id }}';
let allNpcs     = [];
let gameData    = null;
let selectedIdx = -1;
let activeMapId = null;

function ensureMultiMap(data) {
  if (!data.maps) {
    const mapId = 'map_default';
    data.maps = [{
      id: mapId, name: 'World',
      tiles: data.map || [], buildings: data.buildings || [],
      prop_trees: data.prop_trees || [], decor_patches: data.decor_patches || [],
      fences: data.fences || [], npcs: data.npcs || [], warps: [],
    }];
    data.startMap = mapId;
  }
  return data;
}

function activeMap() { return gameData.maps.find(m => m.id === activeMapId) ?? gameData.maps[0]; }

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
  if (selectedIdx >= 0) readForm(selectedIdx);
  activeMapId = document.getElementById('map-select').value;
  loadMapNpcs();
}

function loadMapNpcs() {
  allNpcs = (activeMap()?.npcs ?? []).map(n => JSON.parse(JSON.stringify(n)));
  selectedIdx = -1;
  renderList();
  document.getElementById('editor').innerHTML = '<div class="editor-empty">Select an NPC to edit</div>';
}

const FACINGS = ['up','down','left','right'];
const TILE_COLORS = { G:'#4a7c59', P:'#c8a86b', W:'#2d6a8f', F:'#8b5e3c', H:'#5a4a3a' };

async function init() {
  const raw = await apiGet(`{{ url('api/games') }}/${GAME_UUID}/game-data`);
  gameData    = ensureMultiMap(raw);
  activeMapId = gameData.startMap || gameData.maps[0]?.id;
  buildMapSelector();
  loadMapNpcs();
}

function renderList() {
  const list = document.getElementById('npc-list');
  list.innerHTML = '';
  allNpcs.forEach((npc, i) => {
    const card = document.createElement('div');
    card.className = 'npc-card' + (i === selectedIdx ? ' selected' : '');
    card.onclick = () => select(i);

    const avatar = document.createElement('div');
    avatar.className = 'npc-avatar';
    avatar.style.background = npc.palette.body;
    avatar.style.borderColor = npc.palette.accent;

    const info = document.createElement('div');
    info.className = 'npc-card-info';
    info.innerHTML = `<div class="name">${npc.name}</div><div class="role">${npc.role}</div>`;

    const del = document.createElement('button');
    del.className = 'npc-del';
    del.textContent = '×';
    del.title = 'Delete NPC';
    del.onclick = e => { e.stopPropagation(); deleteNpc(i); };

    card.append(avatar, info, del);
    list.appendChild(card);
  });
}

function select(idx) {
  // Save current edit first
  if (selectedIdx >= 0) readForm(selectedIdx);
  selectedIdx = idx;
  renderList();
  renderEditor(idx);
}

function renderEditor(idx) {
  const n   = allNpcs[idx];
  const ed  = document.getElementById('editor');
  ed.innerHTML = `
    <h3 style="font-size:.9rem;margin-bottom:16px">Editing <span style="color:var(--accent2)">${n.name}</span></h3>

    <div class="section-header">Identity</div>
    <div class="form-grid">
      <div class="field"><label>Name</label><input id="e-name" value="${n.name}"></div>
      <div class="field"><label>Role</label><input id="e-role" value="${n.role}"></div>
    </div>

    <div class="section-header">Position</div>
    <div class="form-grid triple">
      <div class="field"><label>X (spawn)</label><input id="e-x" type="number" value="${n.x}"></div>
      <div class="field"><label>Y (spawn)</label><input id="e-y" type="number" value="${n.y}"></div>
      <div class="field"><label>Roam Radius</label><input id="e-roam" type="number" value="${n.roamRadius}"></div>
    </div>
    <div class="form-grid triple" style="margin-top:10px">
      <div class="field"><label>Home X</label><input id="e-hx" type="number" value="${n.homeX}"></div>
      <div class="field"><label>Home Y</label><input id="e-hy" type="number" value="${n.homeY}"></div>
      <div class="field">
        <label>Facing</label>
        <div class="facing-btns" id="facing-btns">
          ${FACINGS.map(f => `<button class="facing-btn${f===n.facing?' selected':''}" data-f="${f}">${f}</button>`).join('')}
        </div>
      </div>
    </div>

    <div style="margin-top:12px">
      <div class="section-header">Position on Map (click to move)</div>
      <div class="mini-map-wrap">
        <canvas id="npc-minimap" width="400" height="240"></canvas>
      </div>
      <div class="mini-map-note">Click on the map to set spawn position</div>
    </div>

    <div class="section-header">Palette</div>
    <div class="color-row">
      ${colorField('Hair',   'e-hair',   n.palette.hair)}
      ${colorField('Body',   'e-body',   n.palette.body)}
      ${colorField('Accent', 'e-accent', n.palette.accent)}
    </div>

    <div class="section-header">Dialogue Lines</div>
    ${n.lines.map((line, i) => `
      <div class="dialogue-line" style="${i>0?'margin-top:8px':''}">
        <div class="line-num">${i+1}.</div>
        <textarea class="e-line field input" style="background:var(--bg);border:1px solid var(--border);border-radius:5px;color:var(--text);padding:6px 9px;font-size:.82rem;font-family:inherit" data-idx="${i}">${line}</textarea>
      </div>`).join('')}
  `;

  // Facing buttons
  ed.querySelectorAll('.facing-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      ed.querySelectorAll('.facing-btn').forEach(b => b.classList.remove('selected'));
      btn.classList.add('selected');
    });
  });

  // Color sync
  ['hair','body','accent'].forEach(k => {
    const picker = document.getElementById(`e-${k}-picker`);
    const text   = document.getElementById(`e-${k}-text`);
    picker.addEventListener('input', () => text.value = picker.value);
    text.addEventListener('input', () => { if (/^#[0-9a-f]{6}$/i.test(text.value)) picker.value = text.value; });
  });

  // Mini-map
  drawMinimap(n);
  document.getElementById('npc-minimap').addEventListener('click', e => {
    const canvas = e.currentTarget;
    const rect = canvas.getBoundingClientRect();
    const rx = (e.clientX - rect.left) / rect.width;
    const ry = (e.clientY - rect.top)  / rect.height;
    const wx = Math.round(rx * 640);
    const wy = Math.round(ry * 384);
    document.getElementById('e-x').value  = wx;
    document.getElementById('e-y').value  = wy;
    document.getElementById('e-hx').value = wx;
    document.getElementById('e-hy').value = wy;
    drawMinimap({ ...n, x: wx, y: wy });
  });
}

function colorField(label, id, value) {
  return `<div class="color-field">
    <label>${label}</label>
    <div class="color-picker-wrap">
      <input type="color" id="${id}-picker" value="${value}">
      <input type="text"  id="${id}-text"   value="${value}" maxlength="7">
    </div>
  </div>`;
}

function drawMinimap(npc) {
  const canvas = document.getElementById('npc-minimap');
  if (!canvas || !gameData) return;
  const sx = canvas.width / 640, sy = canvas.height / 384;
  const ctx = canvas.getContext('2d');
  (activeMap()?.tiles ?? []).forEach((row, y) => {
    for (let x = 0; x < row.length; x++) {
      ctx.fillStyle = TILE_COLORS[row[x]] ?? '#333';
      ctx.fillRect(x * 16 * sx, y * 16 * sy, 16 * sx + .5, 16 * sy + .5);
    }
  });
  // All other NPCs (grey)
  allNpcs.forEach((n, i) => {
    if (i === selectedIdx) return;
    ctx.fillStyle = '#666';
    ctx.beginPath(); ctx.arc(n.x * sx, n.y * sy, 3, 0, Math.PI*2); ctx.fill();
  });
  // This NPC
  ctx.fillStyle = npc.palette?.body ?? '#e94560';
  ctx.strokeStyle = npc.palette?.accent ?? '#fff';
  ctx.lineWidth = 1.5;
  ctx.beginPath(); ctx.arc(npc.x * sx, npc.y * sy, 5, 0, Math.PI*2); ctx.fill(); ctx.stroke();
  // Roam radius circle
  ctx.strokeStyle = npc.palette?.body ?? '#e94560';
  ctx.lineWidth = 1;
  ctx.globalAlpha = .3;
  ctx.beginPath();
  ctx.arc(npc.x * sx, npc.y * sy, (npc.roamRadius ?? 30) * sx, 0, Math.PI*2);
  ctx.stroke();
  ctx.globalAlpha = 1;
}

function readForm(idx) {
  const n = allNpcs[idx];
  const get = id => document.getElementById(id)?.value ?? '';
  n.name        = get('e-name');
  n.role        = get('e-role');
  n.x           = parseInt(get('e-x'))    || 0;
  n.y           = parseInt(get('e-y'))    || 0;
  n.homeX       = parseInt(get('e-hx'))   || 0;
  n.homeY       = parseInt(get('e-hy'))   || 0;
  n.roamRadius  = parseInt(get('e-roam')) || 30;
  n.facing      = document.querySelector('.facing-btn.selected')?.dataset.f ?? 'down';
  n.palette     = { hair: get('e-hair-text'), body: get('e-body-text'), accent: get('e-accent-text') };
  n.portrait    = { ...n.palette };
  n.lines       = [...document.querySelectorAll('.e-line')].map(t => t.value);
}

function addNpc() {
  allNpcs.push({
    name: 'NewNPC', role: 'Villager',
    x: 200, y: 200, homeX: 200, homeY: 200, roamRadius: 30, facing: 'down',
    palette: { hair: '#4a4a4a', body: '#7a7a7a', accent: '#e8e8e8' },
    portrait: { hair: '#4a4a4a', body: '#7a7a7a', accent: '#e8e8e8' },
    lines: ['...', '...', '...'],
  });
  select(allNpcs.length - 1);
}

function deleteNpc(idx) {
  if (!confirm(`Delete ${allNpcs[idx].name}?`)) return;
  allNpcs.splice(idx, 1);
  if (selectedIdx >= allNpcs.length) selectedIdx = allNpcs.length - 1;
  renderList();
  if (selectedIdx >= 0) renderEditor(selectedIdx);
  else document.getElementById('editor').innerHTML = '<div class="editor-empty">Select an NPC to edit</div>';
}

async function saveNpcs() {
  if (selectedIdx >= 0) readForm(selectedIdx);
  const btn = document.getElementById('btn-save');
  btn.disabled = true;
  activeMap().npcs = allNpcs;
  const res = await apiPut(`{{ url('api/games') }}/${GAME_UUID}/game-data`, gameData);
  btn.disabled = false;
  if (res.ok) { toast('NPCs saved!'); renderList(); }
  else toast('Save failed', 'error');
}

init();
</script>
@endpush
