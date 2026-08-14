@extends('layouts.admin')
@section('page-title', $game->name)

@section('content')
<div id="dash" style="display: grid; gap: 20px;">
  <div class="hero-grid">
    <div class="metric-card">
      <div class="card-title">Maps</div>
      <div class="metric-value" id="s-maps">-</div>
      <div class="metric-subtle">Connected world spaces in this game</div>
    </div>
    <div class="metric-card">
      <div class="card-title">NPCs</div>
      <div class="metric-value" id="s-npcs">-</div>
      <div class="metric-subtle">Characters placed across all maps</div>
    </div>
    <div class="metric-card">
      <div class="card-title">Props</div>
      <div class="metric-value" id="s-props">-</div>
      <div class="metric-subtle">Buildings, trees, and decor in the world</div>
    </div>
    <div class="metric-card">
      <div class="card-title">Items</div>
      <div class="metric-value" id="s-items">-</div>
      <div class="metric-subtle">Collectibles, tools, keys, and rewards</div>
    </div>
    <div class="metric-card">
      <div class="card-title">Quests</div>
      <div class="metric-value" id="s-quests">-</div>
      <div class="metric-subtle">Objectives and progression hooks</div>
    </div>
  </div>

  <div class="split-grid">
    <div class="card" style="background: linear-gradient(180deg, #ffffff 0%, #fffaf3 100%);">
      <div class="card-heading">
        <div>
          <div class="card-title">Quick Actions</div>
          <h2>Build And Progress</h2>
        </div>
        <span class="badge badge-orange">Live Tools</span>
      </div>

      <div class="list-stack">
        <a href="{{ url('games/'.$game->id.'/map-editor') }}" class="btn btn-ghost" style="justify-content: flex-start;">Edit Map</a>
        <a href="{{ url('games/'.$game->id.'/npcs') }}" class="btn btn-ghost" style="justify-content: flex-start;">Manage NPCs</a>
        <a href="{{ url('games/'.$game->id.'/props') }}" class="btn btn-ghost" style="justify-content: flex-start;">Edit Props</a>
        <a href="{{ url('games/'.$game->id.'/items') }}" class="btn btn-ghost" style="justify-content: flex-start;">Edit Items</a>
        <a href="{{ url('games/'.$game->id.'/quests') }}" class="btn btn-ghost" style="justify-content: flex-start;">Edit Quests</a>
        <a href="{{ url('games/'.$game->id.'/sprite-designer') }}" class="btn btn-ghost" style="justify-content: flex-start;">Sprite Designer</a>
        <div style="height: 2px; background: repeating-linear-gradient(90deg, #eadfce 0 10px, transparent 10px 18px); margin: 4px 0;"></div>
        <button class="btn btn-success" onclick="writeToGame()" style="justify-content: flex-start;">Write data.js to Game</button>
        <a href="{{ url('api/games/'.$game->id.'/game-data/export') }}" class="btn btn-ghost" style="justify-content: flex-start;" download="data.js">Download data.js</a>
        <a href="{{ url('play/'.$game->id) }}" class="btn btn-primary" style="justify-content: flex-start;" target="_blank">Play Game</a>
      </div>
    </div>

    <div class="card" style="background: linear-gradient(180deg, #ffffff 0%, #fffaf3 100%);">
      <div class="card-heading">
        <div>
          <div class="card-title">Progress Snapshot</div>
          <h2>Quest And Item Preview</h2>
        </div>
        <span class="badge badge-blue">Summary</span>
      </div>
      <div id="world-summary" class="list-stack"></div>
    </div>
  </div>

  <div class="card" style="background: linear-gradient(180deg, #ffffff 0%, #fffaf3 100%);">
    <div class="card-heading">
      <div>
        <div class="card-title">World View</div>
        <h2>Primary Map Preview</h2>
      </div>
      <span class="badge badge-green">Rendered</span>
    </div>
    <div style="background: var(--surface-soft); padding: 16px;">
      <canvas id="mini-map" style="display: block; image-rendering: pixelated; max-width: 100%; border-radius: 12px; border: 2px solid #eadfce; background: #fff;"></canvas>
    </div>
  </div>
</div>

@push('scripts')
<script>
const GAME_UUID = '{{ $game->id }}';
const TILE_COLORS = { G:'#4a7c59', P:'#c8a86b', W:'#2d6a8f', F:'#8b5e3c', H:'#5a4a3a' };

async function load() {
  const data = await apiGet(`{{ url('api/games') }}/${GAME_UUID}/game-data`);
  const maps = data.maps ?? [];
  const totals = maps.reduce((acc, map) => {
    acc.npcs += (map.npcs ?? []).length;
    acc.props += (map.buildings ?? []).length;
    acc.props += (map.prop_trees ?? map.propTrees ?? []).length;
    acc.props += (map.decor_patches ?? map.decorPatches ?? []).length;
    return acc;
  }, { npcs: 0, props: 0 });

  document.getElementById('s-maps').textContent = maps.length;
  document.getElementById('s-npcs').textContent = totals.npcs;
  document.getElementById('s-props').textContent = totals.props;
  document.getElementById('s-items').textContent = (data.items ?? []).length;
  document.getElementById('s-quests').textContent = (data.quests ?? []).length;

  const summary = document.getElementById('world-summary');
  summary.innerHTML = '';

  const questPreview = (data.quests ?? []).slice(0, 3);
  questPreview.forEach(quest => {
    const row = document.createElement('div');
    row.style.cssText = 'padding:12px 14px;background:var(--surface-soft);';
    row.innerHTML = `<strong style="display:block;font-size:.9rem;">${quest.title ?? quest.id}</strong><span style="display:block;margin-top:4px;color:var(--text-soft);font-size:.8rem;">${quest.description || 'No description yet.'}</span>`;
    summary.appendChild(row);
  });

  const itemPreview = document.createElement('div');
  itemPreview.style.cssText = 'padding:12px 14px;background:var(--surface-soft);';
  itemPreview.innerHTML = `<strong style="display:block;font-size:.9rem;">Items</strong><span style="display:block;margin-top:4px;color:var(--text-soft);font-size:.8rem;">${(data.items ?? []).slice(0, 6).map(item => item.name ?? item.id).join(', ') || 'No items yet.'}</span>`;
  summary.appendChild(itemPreview);

  if (!questPreview.length && !(data.items ?? []).length) {
    const empty = document.createElement('div');
    empty.style.cssText = 'padding:18px;background:var(--surface-soft);color:var(--text-soft);text-align:center;font-weight:700;';
    empty.textContent = 'No quest or item content yet. Start by adding items, then wire them into quests.';
    summary.prepend(empty);
  }

  const canvas = document.getElementById('mini-map');
  const SCALE = 10;
  canvas.width = 40 * SCALE;
  canvas.height = 24 * SCALE;
  const ctx = canvas.getContext('2d');
  const previewMap = maps[0] ?? { tiles: [] };
  (previewMap.tiles ?? []).forEach((row, y) => {
    for (let x = 0; x < row.length; x++) {
      ctx.fillStyle = TILE_COLORS[row[x]] ?? '#222';
      ctx.fillRect(x * SCALE, y * SCALE, SCALE, SCALE);
    }
  });
  (previewMap.npcs ?? []).forEach(n => {
    ctx.fillStyle = n.palette?.body ?? '#444';
    ctx.beginPath();
    ctx.arc(n.x / 16 * SCALE + SCALE / 2, n.y / 16 * SCALE + SCALE / 2, SCALE * .4, 0, Math.PI * 2);
    ctx.fill();
  });
}

async function writeToGame() {
  const res = await apiPost(`{{ url('api/games') }}/${GAME_UUID}/game-data/write`);
  if (res.ok) toast('data.js written to game folder!');
  else toast(res.error ?? 'Write failed', 'error');
}

load();
</script>
@endpush
@endsection
