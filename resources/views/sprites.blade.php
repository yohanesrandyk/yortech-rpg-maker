@extends('layouts.admin')
@section('page-title', '🖼️ Sprite Viewer')

@section('actions')
  <select id="zoom-select" style="background:var(--card);border:1px solid var(--border);border-radius:5px;color:var(--text);padding:5px 10px;font-size:.8rem" onchange="setZoom(this.value)">
    <option value="2">2× zoom</option>
    <option value="3">3× zoom</option>
    <option value="4" selected>4× zoom</option>
    <option value="6">6× zoom</option>
    <option value="8">8× zoom</option>
  </select>
@endsection

@push('styles')
<style>
  .sprite-section { margin-bottom: 32px; }
  .sprite-section h2 { font-size: .75rem; color: var(--muted); letter-spacing: .12em; text-transform: uppercase; margin-bottom: 14px; padding-bottom: 6px; border-bottom: 1px solid var(--border); }

  .sprite-grid { display: flex; flex-wrap: wrap; gap: 16px; align-items: flex-start; }

  .sprite-card {
    background: var(--panel); border: 1px solid var(--border); border-radius: 10px;
    padding: 14px; display: flex; flex-direction: column; align-items: center; gap: 10px;
    cursor: pointer; transition: border-color .15s;
    min-width: 90px;
  }
  .sprite-card:hover { border-color: var(--accent); }

  .sprite-canvas-wrap {
    background: repeating-conic-gradient(#222 0% 25%, #1a1a2e 0% 50%) 0 0 / 10px 10px;
    border-radius: 6px; padding: 8px; display: flex; gap: 4px; flex-wrap: wrap;
    justify-content: center; align-items: center;
  }
  .sprite-canvas-wrap canvas { image-rendering: pixelated; display: block; }

  .sprite-label { font-size: .72rem; color: var(--text); font-weight: 600; text-align: center; }
  .sprite-sub   { font-size: .65rem; color: var(--muted); text-align: center; }

  .frame-strip { display: flex; gap: 3px; align-items: center; }
  .frame-label { font-size: .6rem; color: var(--muted); writing-mode: vertical-lr; text-orientation: mixed; margin-right: 2px; transform: rotate(180deg); }

  .npc-palette { display: flex; gap: 4px; margin-top: 2px; }
  .palette-dot { width: 10px; height: 10px; border-radius: 50%; border: 1px solid rgba(255,255,255,.2); }

  #loading { display: flex; align-items: center; justify-content: center; min-height: 200px; color: var(--muted); font-size: .85rem; gap: 10px; }
  .spinner { width: 20px; height: 20px; border: 2px solid var(--border); border-top-color: var(--accent); border-radius: 50%; animation: spin .7s linear infinite; }
  @keyframes spin { to { transform: rotate(360deg); } }

  /* Lightbox */
  #lightbox {
    display: none; position: fixed; inset: 0; background: rgba(0,0,0,.85);
    z-index: 999; align-items: center; justify-content: center; flex-direction: column; gap: 16px;
  }
  #lightbox.open { display: flex; }
  #lightbox canvas { image-rendering: pixelated; border-radius: 8px; }
  #lightbox-label { color: var(--text); font-size: .9rem; font-weight: 600; }
  #lightbox-sub   { color: var(--muted); font-size: .75rem; }
  #lightbox-close { position: absolute; top: 20px; right: 24px; background: none; border: none; color: var(--muted); font-size: 1.6rem; cursor: pointer; }
  #lightbox-close:hover { color: var(--text); }
</style>
@endpush

@section('content')
<div id="loading"><div class="spinner"></div> Loading sprites…</div>
<div id="sprite-root" style="display:none"></div>

{{-- Lightbox --}}
<div id="lightbox" onclick="closeLightbox()">
  <button id="lightbox-close" onclick="closeLightbox()">×</button>
  <div id="lightbox-label"></div>
  <div id="lightbox-sub"></div>
  <div id="lightbox-canvas-wrap" style="background:repeating-conic-gradient(#222 0% 25%,#1a1a2e 0% 50%) 0 0/16px 16px;padding:20px;border-radius:12px"></div>
</div>
@endsection

@push('scripts')
<script type="module">
const GAME_UUID = '{{ $game->id }}';

let sprites, createNpcSprites;  // populated via dynamic import in init()

let ZOOM = 4;
const root = document.getElementById('sprite-root');

// ── Utility ──────────────────────────────────────────────
function scaledCanvas(src, zoom) {
  const c = document.createElement('canvas');
  c.width  = src.width  * zoom;
  c.height = src.height * zoom;
  const ctx = c.getContext('2d');
  ctx.imageSmoothingEnabled = false;
  ctx.drawImage(src, 0, 0, c.width, c.height);
  return c;
}

function card(label, sub, canvases, zoom, rawCanvases) {
  const div = document.createElement('div');
  div.className = 'sprite-card';
  div.title = 'Click to enlarge';

  const wrap = document.createElement('div');
  wrap.className = 'sprite-canvas-wrap';
  canvases.forEach(c => wrap.appendChild(scaledCanvas(c, zoom)));

  const lbl = document.createElement('div'); lbl.className = 'sprite-label'; lbl.textContent = label;
  const s   = document.createElement('div'); s.className   = 'sprite-sub';   s.textContent = sub;

  div.append(wrap, lbl, s);

  div.addEventListener('click', () => openLightbox(label, sub, rawCanvases ?? canvases, 8));
  return div;
}

function section(title) {
  const div = document.createElement('div');
  div.className = 'sprite-section';
  div.innerHTML = `<h2>${title}</h2>`;
  const grid = document.createElement('div'); grid.className = 'sprite-grid';
  div.appendChild(grid);
  root.appendChild(div);
  return grid;
}

// ── Character frame layout ────────────────────────────────
function charCard(name, sub, spriteSet, palette, zoom) {
  const div = document.createElement('div');
  div.className = 'sprite-card';
  div.title = 'Click to enlarge';

  const wrap = document.createElement('div');
  wrap.className = 'sprite-canvas-wrap';
  wrap.style.flexDirection = 'column';
  wrap.style.gap = '2px';

  const DIRS = [
    { label: '↓', frames: [spriteSet.downA, spriteSet.downB, spriteSet.downC ?? spriteSet.downB] },
    { label: '↑', frames: [spriteSet.upA,   spriteSet.upB,   spriteSet.upC ?? spriteSet.upB] },
    { label: '←→', frames: [spriteSet.sideA, spriteSet.sideB, spriteSet.sideC ?? spriteSet.sideB] },
  ];

  DIRS.forEach(d => {
    const row = document.createElement('div');
    row.style.cssText = 'display:flex;gap:2px;align-items:center';
    const fl = document.createElement('span');
    fl.style.cssText = 'font-size:.55rem;color:var(--muted);width:14px;text-align:center;flex-shrink:0';
    fl.textContent = d.label;
    row.appendChild(fl);
    d.frames.forEach(f => row.appendChild(scaledCanvas(f, zoom)));
    wrap.appendChild(row);
  });

  const lbl = document.createElement('div'); lbl.className = 'sprite-label'; lbl.textContent = name;
  const s   = document.createElement('div'); s.className   = 'sprite-sub';   s.textContent = sub;

  // Palette dots
  const pal = document.createElement('div'); pal.className = 'npc-palette';
  if (palette) {
    Object.values(palette).forEach(c => {
      const dot = document.createElement('div'); dot.className = 'palette-dot'; dot.style.background = c; pal.appendChild(dot);
    });
  }

  div.append(wrap, lbl, s, pal);

  const allFrames = [spriteSet.downA, spriteSet.downB, spriteSet.sideA, spriteSet.sideB, spriteSet.upA, spriteSet.upB];
  div.addEventListener('click', () => openLightboxChar(name, sub, spriteSet, 10));
  return div;
}

// ── Lightbox ─────────────────────────────────────────────
window.closeLightbox = () => document.getElementById('lightbox').classList.remove('open');
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeLightbox(); });

function openLightbox(label, sub, canvases, zoom) {
  const lb = document.getElementById('lightbox');
  document.getElementById('lightbox-label').textContent = label;
  document.getElementById('lightbox-sub').textContent   = sub;
  const wrap = document.getElementById('lightbox-canvas-wrap');
  wrap.innerHTML = '';
  wrap.style.display = 'flex'; wrap.style.gap = '6px'; wrap.style.flexWrap = 'wrap'; wrap.style.justifyContent = 'center';
  canvases.forEach(c => { const sc = scaledCanvas(c, zoom); wrap.appendChild(sc); });
  lb.classList.add('open');
}

function openLightboxChar(name, sub, spriteSet, zoom) {
  const lb = document.getElementById('lightbox');
  document.getElementById('lightbox-label').textContent = name;
  document.getElementById('lightbox-sub').textContent   = sub;
  const wrap = document.getElementById('lightbox-canvas-wrap');
  wrap.innerHTML = '';
  wrap.style.display = 'flex'; wrap.style.flexDirection = 'column'; wrap.style.gap = '4px';
  const DIRS = [
    { label: '↓ Down', frames: [spriteSet.downA, spriteSet.downB, spriteSet.downC ?? spriteSet.downB] },
    { label: '↑ Up',   frames: [spriteSet.upA,   spriteSet.upB,   spriteSet.upC ?? spriteSet.upB] },
    { label: '← Side →', frames: [spriteSet.sideA, spriteSet.sideB, spriteSet.sideC ?? spriteSet.sideB] },
  ];
  DIRS.forEach(d => {
    const row = document.createElement('div');
    row.style.cssText = 'display:flex;gap:6px;align-items:center';
    const fl = document.createElement('span');
    fl.style.cssText = 'font-size:.65rem;color:#888;width:60px;flex-shrink:0';
    fl.textContent = d.label;
    row.appendChild(fl);
    d.frames.forEach(f => row.appendChild(scaledCanvas(f, zoom)));
    wrap.appendChild(row);
  });
  lb.classList.add('open');
}

// ── Zoom ─────────────────────────────────────────────────
window.setZoom = (z) => { ZOOM = parseInt(z); rebuild(); };

// ── Build ─────────────────────────────────────────────────
let npcData = [];

async function build(zoom) {
  root.innerHTML = '';

  // ── PLAYER ──
  const charSec = section('Characters');
  charSec.appendChild(charCard('Player', 'protagonist', sprites.player, { hair:'#1d3955', body:'#3f8fd0', accent:'#f4d66f' }, zoom));

  // ── NPCs ──
  if (npcData.length) {
    const npcSprites = createNpcSprites(npcData);
    npcData.forEach((npc, i) => {
      charSec.appendChild(charCard(npc.name, npc.role, npcSprites[i].walk, npc.palette, zoom));
    });
  }

  // ── BUILDINGS ──
  const bldSec = section('Buildings');
  bldSec.appendChild(card('Farmhouse', `${sprites.farmhouse.width/2}×${sprites.farmhouse.height/2}px`, [sprites.farmhouse], zoom));
  bldSec.appendChild(card('Barn',      `${sprites.barn.width/2}×${sprites.barn.height/2}px`,           [sprites.barn],      zoom));

  // ── NATURE ──
  const natSec = section('Nature');
  [
    ['Oak Tree',  'treeOak',  'nature'],
    ['Pine Tree', 'treePine', 'nature'],
    ['Flower',    'flower',   'nature'],
    ['Crop',      'crop',     'nature'],
    ['Reeds',     'reeds',    'nature'],
  ].forEach(([name, key]) => {
    const s = sprites[key];
    if (s) natSec.appendChild(card(name, `${s.width/2}×${s.height/2}px`, [s], zoom));
  });

  // ── PROPS ──
  const propSec = section('Props');
  [
    ['Crate',      'crate'],
    ['Sign',       'sign'],
    ['Log',        'log'],
    ['Fence Post', 'fencePost'],
    ['Prompt',     'prompt'],
  ].forEach(([name, key]) => {
    const s = sprites[key];
    if (s) propSec.appendChild(card(name, `${s.width/2}×${s.height/2}px`, [s], zoom));
  });
}

async function rebuild() {
  root.style.display = 'none';
  await build(ZOOM);
  root.style.display = 'block';
}

// ── Init ──────────────────────────────────────────────────
async function init() {
  const mod = await import(`{{ url('game-js') }}/${GAME_UUID}/sprites.js`);
  sprites          = mod.sprites;
  createNpcSprites = mod.createNpcSprites;

  try {
    const res = await fetch(`{{ url('api/games') }}/${GAME_UUID}/game-data`);
    if (res.ok) npcData = (await res.json()).npcs ?? [];
  } catch (e) { /* proceed without NPCs */ }

  await build(ZOOM);
  document.getElementById('loading').style.display = 'none';
  root.style.display = 'block';
}

init();
</script>
@endpush
