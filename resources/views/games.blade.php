@extends('layouts.admin')
@section('page-title', 'Games')

@section('actions')
  <button class="btn btn-primary" onclick="document.getElementById('modal-create').style.display='flex'">+ New Game</button>
@endsection

@section('content')

@if(session('success'))
<div class="toast-container" style="position: static; margin-bottom: 16px;">
  <div class="toast toast-success">{{ session('success') }}</div>
</div>
@endif

<div class="hero-grid" style="margin-bottom: 22px;">
  <div class="metric-card">
    <div class="card-title">Library Size</div>
    <div class="metric-value">{{ $games->count() }}</div>
    <div class="metric-subtle">Game worlds ready to edit and play</div>
  </div>
  <div class="metric-card">
    <div class="card-title">Workspace Mode</div>
    <div class="metric-value" style="font-size: 1.55rem; color: var(--accent);">Creative Build</div>
    <div class="metric-subtle">Maps, NPCs, props, and sprite tools in one place</div>
  </div>
  <div class="metric-card">
    <div class="card-title">Quick Start</div>
    <div class="metric-value" style="font-size: 1.55rem;">Launch Fast</div>
    <div class="metric-subtle">Create a game, tweak assets, then open the playable version</div>
  </div>
</div>

<div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px;">

  @forelse($games as $game)
  <div class="card" style="display: flex; flex-direction: column; gap: 16px; background: linear-gradient(180deg, #ffffff 0%, #fffaf3 100%);">
    <div style="display: flex; align-items: flex-start; gap: 14px;">
      <div style="width: 58px; height: 58px; background: var(--surface); display: grid; place-items: center; font-size: 1.7rem; box-shadow: var(--shadow-card); flex-shrink: 0;">G</div>
      <div style="flex: 1; min-width: 0;">
        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 6px;">
          <strong class="display-font" style="font-size: 1.1rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $game->name }}</strong>
          <span class="badge badge-blue">Editable</span>
        </div>
        @if($game->description)
          <div style="font-size: .88rem; color: var(--text-soft); line-height: 1.5;">{{ $game->description }}</div>
        @else
          <div style="font-size: .88rem; color: var(--text-soft); line-height: 1.5;">No description yet. Open this world and start shaping its maps, characters, and props.</div>
        @endif
      </div>
    </div>

    <div style="padding: 12px 14px; background: var(--surface-soft); color: var(--text);">
      <div class="card-title" style="margin-bottom: 4px; color: var(--text); opacity: .8;">Game ID</div>
      <div style="font: 800 .76rem/1.4 var(--mono); word-break: break-all;">{{ $game->id }}</div>
    </div>

    <div style="display: flex; flex-wrap: wrap; gap: 8px;">
      <a href="{{ url('games/'.$game->id.'/map-editor') }}" class="btn btn-ghost" style="font-size: .83rem;">Map</a>
      <a href="{{ url('games/'.$game->id.'/npcs') }}" class="btn btn-ghost" style="font-size: .83rem;">NPCs</a>
      <a href="{{ url('games/'.$game->id.'/props') }}" class="btn btn-ghost" style="font-size: .83rem;">Props</a>
      <a href="{{ url('games/'.$game->id.'/sprite-designer') }}" class="btn btn-ghost" style="font-size: .83rem;">Sprites</a>
      <a href="{{ url('play/'.$game->id) }}" class="btn btn-success" style="font-size: .83rem;" target="_blank">Play</a>
    </div>

    <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; padding-top: 6px; border-top: 2px dashed #eadfce;">
      <a href="{{ url('games/'.$game->id) }}" style="font-weight: 800; color: var(--text); text-decoration: none;">Open dashboard</a>
      <form method="POST" action="{{ url('games/'.$game->id) }}" onsubmit="return confirm('Delete {{ $game->name }}? This removes all game files.')">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn-danger" style="font-size: .83rem; min-height: 38px; padding: 8px 12px;">Delete</button>
      </form>
    </div>
  </div>
  @empty
  <div class="card" style="grid-column: 1/-1; padding: 40px; text-align: center; background: linear-gradient(180deg, #ffffff 0%, #fffaf3 100%);">
    <div style="font-size: 3rem; margin-bottom: 12px;">+</div>
    <h2 style="font-size: 1.5rem; margin-bottom: 8px;">No games yet</h2>
    <p style="max-width: 460px; margin: 0 auto 18px; color: var(--text-soft); line-height: 1.6;">
      Start your first world, then use the admin tools to build maps, assign NPC behavior, and prepare the playable game.
    </p>
    <div>
      <button class="btn btn-primary" onclick="document.getElementById('modal-create').style.display='flex'">Create First Game</button>
    </div>
  </div>
  @endforelse

</div>

<div id="modal-create" style="display: none; position: fixed; inset: 0; background: rgba(43, 33, 64, .45); z-index: 500; align-items: center; justify-content: center; padding: 20px;">
  <div class="card" style="width: min(460px, 92vw); display: flex; flex-direction: column; gap: 18px; box-shadow: 0 18px 46px rgba(43, 33, 64, .18);">
    <div>
      <div class="card-title">New World</div>
      <div class="display-font" style="font-size: 1.4rem;">Create New Game</div>
    </div>
    <form method="POST" action="{{ url('games') }}" style="display: flex; flex-direction: column; gap: 14px;">
      @csrf
      <div class="field">
        <label>Name *</label>
        <input type="text" name="name" required placeholder="My RPG Adventure" maxlength="120" autofocus>
      </div>
      <div class="field">
        <label>Description</label>
        <textarea name="description" placeholder="A short description..." maxlength="500" rows="3"></textarea>
      </div>
      <div style="display: flex; gap: 10px; justify-content: flex-end; flex-wrap: wrap;">
        <button type="button" class="btn btn-ghost" onclick="document.getElementById('modal-create').style.display='none'">Cancel</button>
        <button type="submit" class="btn btn-primary">Create Game</button>
      </div>
    </form>
  </div>
</div>

@endsection
