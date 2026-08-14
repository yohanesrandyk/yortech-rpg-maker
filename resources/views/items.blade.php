@extends('layouts.admin')
@section('page-title', 'Items')

@section('actions')
  <button class="btn btn-ghost" onclick="addItem()">+ Add Item</button>
  <button class="btn btn-primary" onclick="saveItems()" id="btn-save">Save Items</button>
@endsection

@push('styles')
<style>
  .catalog-grid { display: grid; grid-template-columns: 320px 1fr; gap: 20px; min-height: calc(100vh - 150px); }
  .catalog-list { display: flex; flex-direction: column; gap: 10px; }
  .catalog-card { background: var(--panel); border: 1px solid var(--border); padding: 14px; display: flex; gap: 12px; align-items: flex-start; cursor: pointer; }
  .catalog-card.selected { border-color: var(--accent); background: var(--accent-soft); }
  .catalog-badge { min-width: 48px; height: 48px; display: grid; place-items: center; background: var(--surface-soft); border: 1px solid var(--border); font: 800 1rem/1 var(--mono); }
  .catalog-meta { flex: 1; min-width: 0; }
  .catalog-meta strong { display: block; font-size: .94rem; }
  .catalog-meta span { display: block; margin-top: 4px; color: var(--text-soft); font-size: .8rem; }
  .catalog-editor { background: var(--panel); border: 1px solid var(--border); padding: 20px; }
  .editor-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
  .editor-grid.triple { grid-template-columns: 1fr 1fr 1fr; }
  .section-title { margin: 18px 0 10px; font-size: .72rem; letter-spacing: .08em; text-transform: uppercase; color: var(--text-soft); }
  .helper { color: var(--text-soft); font-size: .8rem; line-height: 1.5; }
  .row-actions { display: flex; gap: 10px; justify-content: flex-end; margin-top: 18px; }
  .empty-state { color: var(--text-soft); display: grid; place-items: center; min-height: 220px; }
  @media (max-width: 960px) {
    .catalog-grid { grid-template-columns: 1fr; }
    .editor-grid, .editor-grid.triple { grid-template-columns: 1fr; }
  }
</style>
@endpush

@section('content')
<div class="catalog-grid">
  <div class="catalog-list" id="item-list"></div>
  <div class="catalog-editor" id="item-editor">
    <div class="empty-state">Select an item to edit</div>
  </div>
</div>
@endsection

@push('scripts')
<script>
const GAME_UUID = '{{ $game->id }}';
let gameData = null;
let items = [];
let selectedIdx = -1;

async function init() {
  gameData = await apiGet(`{{ url('api/games') }}/${GAME_UUID}/game-data`);
  items = (gameData.items ?? []).map(item => structuredClone(item));
  renderList();
}

function makeId(name) {
  const base = String(name || 'item').toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '') || 'item';
  let id = base;
  let i = 2;
  while (items.some(item => item.id === id)) id = `${base}_${i++}`;
  return id;
}

function renderList() {
  const list = document.getElementById('item-list');
  list.innerHTML = '';
  items.forEach((item, idx) => {
    const card = document.createElement('div');
    card.className = 'catalog-card' + (idx === selectedIdx ? ' selected' : '');
    card.onclick = () => selectItem(idx);
    card.innerHTML = `
      <div class="catalog-badge">${(item.icon || item.name?.[0] || '?').slice(0, 2)}</div>
      <div class="catalog-meta">
        <strong>${item.name || item.id}</strong>
        <span>${item.kind || 'misc'} · ${item.id}</span>
      </div>
    `;
    list.appendChild(card);
  });
  if (!items.length) list.innerHTML = '<div class="card"><div class="helper">No items yet. Add tools, keys, quest rewards, or collectibles.</div></div>';
}

function selectItem(idx) {
  if (selectedIdx >= 0) readForm(selectedIdx);
  selectedIdx = idx;
  renderList();
  renderEditor(idx);
}

function renderEditor(idx) {
  const item = items[idx];
  document.getElementById('item-editor').innerHTML = `
    <div class="card-title">Item Definition</div>
    <h2 style="margin-bottom: 16px;">${item.name || item.id}</h2>
    <div class="editor-grid">
      <div class="field"><label>Name</label><input id="i-name" value="${escapeHtml(item.name ?? '')}"></div>
      <div class="field"><label>ID</label><input id="i-id" value="${escapeHtml(item.id ?? '')}"></div>
    </div>
    <div class="editor-grid triple" style="margin-top:12px;">
      <div class="field">
        <label>Kind</label>
        <select id="i-kind">
          ${['misc','quest','tool','key','consumable','currency'].map(kind => `<option value="${kind}" ${item.kind === kind ? 'selected' : ''}>${kind}</option>`).join('')}
        </select>
      </div>
      <div class="field"><label>Icon</label><input id="i-icon" maxlength="4" value="${escapeHtml(item.icon ?? '')}" placeholder="K"></div>
      <div class="field"><label>Max Stack</label><input id="i-stack" type="number" min="1" value="${Number(item.maxStack ?? 99)}"></div>
    </div>
    <div class="section-title">Description</div>
    <div class="field"><textarea id="i-description" rows="4" placeholder="What is this item used for?">${escapeHtml(item.description ?? '')}</textarea></div>
    <div class="row-actions">
      <button class="btn btn-danger" onclick="deleteItem(${idx})">Delete</button>
    </div>
  `;
}

function readForm(idx) {
  const item = items[idx];
  if (!item) return;
  item.name = document.getElementById('i-name')?.value.trim() || item.name;
  item.id = (document.getElementById('i-id')?.value.trim() || item.id || makeId(item.name)).toLowerCase().replace(/[^a-z0-9_]+/g, '_');
  item.kind = document.getElementById('i-kind')?.value || 'misc';
  item.icon = document.getElementById('i-icon')?.value.trim() || '';
  item.maxStack = Math.max(1, parseInt(document.getElementById('i-stack')?.value || '99', 10) || 99);
  item.description = document.getElementById('i-description')?.value.trim() || '';
}

function addItem() {
  if (selectedIdx >= 0) readForm(selectedIdx);
  const name = `New Item ${items.length + 1}`;
  items.push({ id: makeId(name), name, kind: 'misc', icon: '', maxStack: 99, description: '' });
  selectItem(items.length - 1);
}

function deleteItem(idx) {
  if (!confirm(`Delete ${items[idx].name || items[idx].id}?`)) return;
  items.splice(idx, 1);
  selectedIdx = -1;
  renderList();
  document.getElementById('item-editor').innerHTML = '<div class="empty-state">Select an item to edit</div>';
}

async function saveItems() {
  if (selectedIdx >= 0) readForm(selectedIdx);
  gameData.items = items;
  const btn = document.getElementById('btn-save');
  btn.disabled = true;
  const res = await apiPut(`{{ url('api/games') }}/${GAME_UUID}/game-data`, gameData);
  btn.disabled = false;
  if (res.ok) {
    toast('Items saved!');
    renderList();
    if (selectedIdx >= 0) renderEditor(selectedIdx);
  } else {
    toast('Save failed', 'error');
  }
}

function escapeHtml(value) {
  return String(value).replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;').replaceAll('"', '&quot;');
}

init();
</script>
@endpush
