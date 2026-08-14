@extends('layouts.admin')
@section('page-title', 'Quests')

@section('actions')
  <button class="btn btn-ghost" onclick="addQuest()">+ Add Quest</button>
  <button class="btn btn-primary" onclick="saveQuests()" id="btn-save">Save Quests</button>
@endsection

@push('styles')
<style>
  .quest-grid { display: grid; grid-template-columns: 320px 1fr; gap: 20px; min-height: calc(100vh - 150px); }
  .quest-list { display: flex; flex-direction: column; gap: 10px; }
  .quest-card { background: var(--panel); border: 1px solid var(--border); padding: 14px; cursor: pointer; }
  .quest-card.selected { border-color: var(--accent); background: var(--accent-soft); }
  .quest-card strong { display: block; font-size: .95rem; }
  .quest-card span { display: block; margin-top: 4px; color: var(--text-soft); font-size: .8rem; }
  .quest-editor { background: var(--panel); border: 1px solid var(--border); padding: 20px; }
  .editor-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
  .editor-grid.triple { grid-template-columns: 1fr 1fr 1fr; }
  .section-title { margin: 18px 0 10px; font-size: .72rem; letter-spacing: .08em; text-transform: uppercase; color: var(--text-soft); }
  .helper { color: var(--text-soft); font-size: .8rem; line-height: 1.5; }
  .row-actions { display: flex; gap: 10px; justify-content: flex-end; margin-top: 18px; }
  .empty-state { color: var(--text-soft); display: grid; place-items: center; min-height: 220px; }
  @media (max-width: 960px) {
    .quest-grid { grid-template-columns: 1fr; }
    .editor-grid, .editor-grid.triple { grid-template-columns: 1fr; }
  }
</style>
@endpush

@section('content')
<div class="quest-grid">
  <div class="quest-list" id="quest-list"></div>
  <div class="quest-editor" id="quest-editor">
    <div class="empty-state">Select a quest to edit</div>
  </div>
</div>
@endsection

@push('scripts')
<script>
const GAME_UUID = '{{ $game->id }}';
let gameData = null;
let quests = [];
let items = [];
let selectedIdx = -1;

async function init() {
  gameData = await apiGet(`{{ url('api/games') }}/${GAME_UUID}/game-data`);
  quests = (gameData.quests ?? []).map(quest => structuredClone(quest));
  items = (gameData.items ?? []).map(item => structuredClone(item));
  renderList();
}

function makeId(name) {
  const base = String(name || 'quest').toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '') || 'quest';
  let id = base;
  let i = 2;
  while (quests.some(quest => quest.id === id)) id = `${base}_${i++}`;
  return id;
}

function renderList() {
  const list = document.getElementById('quest-list');
  list.innerHTML = '';
  quests.forEach((quest, idx) => {
    const card = document.createElement('div');
    card.className = 'quest-card' + (idx === selectedIdx ? ' selected' : '');
    card.onclick = () => selectQuest(idx);
    card.innerHTML = `
      <strong>${quest.title || quest.id}</strong>
      <span>${quest.id}</span>
      <span>${quest.description || 'No description yet'}</span>
    `;
    list.appendChild(card);
  });
  if (!quests.length) list.innerHTML = '<div class="card"><div class="helper">No quests yet. Add goals, rewards, and completion flags here.</div></div>';
}

function selectQuest(idx) {
  if (selectedIdx >= 0) readForm(selectedIdx);
  selectedIdx = idx;
  renderList();
  renderEditor(idx);
}

function renderEditor(idx) {
  const quest = quests[idx];
  document.getElementById('quest-editor').innerHTML = `
    <div class="card-title">Quest Definition</div>
    <h2 style="margin-bottom: 16px;">${quest.title || quest.id}</h2>
    <div class="editor-grid">
      <div class="field"><label>Title</label><input id="q-title" value="${escapeHtml(quest.title ?? '')}"></div>
      <div class="field"><label>ID</label><input id="q-id" value="${escapeHtml(quest.id ?? '')}"></div>
    </div>
    <div class="section-title">Description</div>
    <div class="field"><textarea id="q-description" rows="4">${escapeHtml(quest.description ?? '')}</textarea></div>
    <div class="section-title">Requirements</div>
    <div class="editor-grid">
      <div class="field"><label>Required Flags</label><textarea id="q-required-flags" rows="4" placeholder="flag_intro_done&#10;flag_gate_open">${escapeHtml((quest.requiredFlags ?? []).join('\n'))}</textarea></div>
      <div class="field"><label>Required Items</label><textarea id="q-required-items" rows="4" placeholder="rusty_key:1&#10;apple:3">${escapeHtml(formatRewards(quest.requiredItems ?? []))}</textarea></div>
    </div>
    <div class="editor-grid triple" style="margin-top:12px;">
      <div class="field">
        <label>Consume Required Items</label>
        <select id="q-consume">
          <option value="0" ${quest.consumeItems ? '' : 'selected'}>No</option>
          <option value="1" ${quest.consumeItems ? 'selected' : ''}>Yes</option>
        </select>
      </div>
      <div class="field"><label>Reward Items</label><textarea id="q-reward-items" rows="4" placeholder="gold_coin:5&#10;forest_badge:1">${escapeHtml(formatRewards(quest.rewardItems ?? []))}</textarea></div>
      <div class="field"><label>Set Flags On Complete</label><textarea id="q-set-flags" rows="4" placeholder="quest_bridge_complete">${escapeHtml((quest.setFlags ?? []).join('\n'))}</textarea></div>
    </div>
    <div class="section-title">Reference</div>
    <div class="helper">Available items: ${items.length ? items.map(item => item.id).join(', ') : 'none yet'}</div>
    <div class="row-actions">
      <button class="btn btn-danger" onclick="deleteQuest(${idx})">Delete</button>
    </div>
  `;
}

function readForm(idx) {
  const quest = quests[idx];
  if (!quest) return;
  quest.title = document.getElementById('q-title')?.value.trim() || quest.title;
  quest.id = (document.getElementById('q-id')?.value.trim() || quest.id || makeId(quest.title)).toLowerCase().replace(/[^a-z0-9_]+/g, '_');
  quest.description = document.getElementById('q-description')?.value.trim() || '';
  quest.requiredFlags = parseFlags(document.getElementById('q-required-flags')?.value);
  quest.requiredItems = parseRewards(document.getElementById('q-required-items')?.value);
  quest.consumeItems = document.getElementById('q-consume')?.value === '1';
  quest.rewardItems = parseRewards(document.getElementById('q-reward-items')?.value);
  quest.setFlags = parseFlags(document.getElementById('q-set-flags')?.value);
}

function addQuest() {
  if (selectedIdx >= 0) readForm(selectedIdx);
  const title = `New Quest ${quests.length + 1}`;
  quests.push({
    id: makeId(title),
    title,
    description: '',
    requiredFlags: [],
    requiredItems: [],
    consumeItems: false,
    rewardItems: [],
    setFlags: [],
  });
  selectQuest(quests.length - 1);
}

function deleteQuest(idx) {
  if (!confirm(`Delete ${quests[idx].title || quests[idx].id}?`)) return;
  quests.splice(idx, 1);
  selectedIdx = -1;
  renderList();
  document.getElementById('quest-editor').innerHTML = '<div class="empty-state">Select a quest to edit</div>';
}

async function saveQuests() {
  if (selectedIdx >= 0) readForm(selectedIdx);
  gameData.quests = quests;
  const btn = document.getElementById('btn-save');
  btn.disabled = true;
  const res = await apiPut(`{{ url('api/games') }}/${GAME_UUID}/game-data`, gameData);
  btn.disabled = false;
  if (res.ok) {
    toast('Quests saved!');
    renderList();
    if (selectedIdx >= 0) renderEditor(selectedIdx);
  } else {
    toast('Save failed', 'error');
  }
}

function parseFlags(value) {
  return String(value || '').split(/\r?\n/).map(line => line.trim()).filter(Boolean);
}

function parseRewards(value) {
  return String(value || '')
    .split(/\r?\n/)
    .map(line => line.trim())
    .filter(Boolean)
    .map(line => {
      const [itemId, qty] = line.split(':');
      return { itemId: itemId.trim(), qty: Math.max(1, parseInt(qty || '1', 10) || 1) };
    })
    .filter(reward => reward.itemId);
}

function formatRewards(rewards) {
  return (rewards ?? []).map(reward => `${reward.itemId}:${reward.qty ?? 1}`).join('\n');
}

function escapeHtml(value) {
  return String(value).replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;').replaceAll('"', '&quot;');
}

init();
</script>
@endpush
