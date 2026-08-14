<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'Admin') · YorTech Game</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Archivo:wght@500;600;700;800&display=swap" rel="stylesheet">
<style>
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
  :root {
    --bg: #f3f2f2;
    --panel: #ffffff;
    --surface: #eae9e9;
    --surface-soft: #f8f4f4;
    --border: #d7d3d3;
    --border-strong: #bab6b6;
    --accent: #ec3013;
    --accent-dark: #ae1800;
    --accent-soft: #fff2ef;
    --text: #201e1d;
    --text-soft: #605d5d;
    --muted: #605d5d;
    --success: #2f8f68;
    --warn: #ff9783;
    --danger: #d64545;
    --mono: 'Courier New', monospace;
    --nav-w: 248px;
    --shadow-card: 0 3px 14px rgba(45, 43, 43, 0.09);
    --shadow-float: 0 12px 32px rgba(45, 43, 43, 0.12);
  }

  html { background: var(--bg); }
  body {
    min-height: 100vh;
    display: grid;
    grid-template-columns: var(--nav-w) 1fr;
    background: linear-gradient(180deg, #f8f7f7 0%, #f1f0f0 100%);
    color: var(--text);
    font-family: 'Archivo', system-ui, sans-serif;
  }

  h1, h2, h3, h4, h5, h6, .display-font {
    font-family: 'Archivo', system-ui, sans-serif;
    font-weight: 800;
    letter-spacing: 0;
  }

  a { color: inherit; }

  nav {
    position: sticky;
    top: 0;
    height: 100vh;
    overflow-y: auto;
    padding: 18px 14px;
    background: var(--surface);
    border-right: 1px solid var(--border);
    display: flex;
    flex-direction: column;
    gap: 10px;
  }
  .nav-logo {
    background: var(--panel);
    border: 1px solid var(--border);
    border-radius: 6px;
    padding: 16px 14px;
    box-shadow: var(--shadow-card);
  }
  .nav-logo strong {
    display: block;
    font-size: 1.06rem;
    line-height: 1.05;
    margin-bottom: 6px;
  }
  .nav-logo span {
    display: inline-block;
    background: var(--accent);
    color: #fff;
    padding: 4px 8px;
    font-size: .66rem;
    font-weight: 800;
    letter-spacing: .08em;
    text-transform: uppercase;
  }
  .nav-section {
    padding: 10px 10px 2px;
    color: var(--text-soft);
    font-size: .68rem;
    font-weight: 800;
    letter-spacing: .1em;
    text-transform: uppercase;
  }
  nav a {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 12px;
    text-decoration: none;
    color: var(--text-soft);
    font-size: .9rem;
    font-weight: 700;
    border-left: 3px solid transparent;
    border-radius: 4px;
    transition: background .14s ease, color .14s ease, border-color .14s ease;
  }
  nav a:hover {
    background: rgba(32, 30, 29, 0.05);
    color: var(--text);
  }
  nav a.active {
    background: var(--accent-soft);
    color: var(--accent);
    border-left-color: var(--accent);
  }
  nav a .icon {
    width: 18px;
    text-align: center;
    flex-shrink: 0;
  }
  .nav-spacer { flex: 1; }
  .nav-version {
    margin-top: 6px;
    padding: 12px;
    border: 1px solid var(--border);
    border-radius: 6px;
    background: var(--panel);
    color: var(--text-soft);
    font-size: .72rem;
    font-weight: 700;
  }

  main {
    min-width: 0;
    min-height: 100vh;
    display: flex;
    flex-direction: column;
  }
  .page-header {
    position: sticky;
    top: 0;
    z-index: 20;
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 20px 28px;
    background: rgba(243, 242, 242, 0.94);
    backdrop-filter: blur(10px);
    border-bottom: 1px solid var(--border);
  }
  .page-header-copy {
    display: flex;
    flex-direction: column;
    gap: 6px;
  }
  .page-header h1 {
    font-size: 1.65rem;
    line-height: 1;
  }
  .page-eyebrow {
    display: inline-block;
    width: fit-content;
    background: var(--accent);
    color: #fff;
    padding: 4px 8px;
    font-size: .68rem;
    font-weight: 800;
    letter-spacing: .1em;
    text-transform: uppercase;
  }
  .page-header .actions {
    margin-left: auto;
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
  }
  .page-content {
    flex: 1;
    padding: 28px;
  }

  .btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    min-height: 40px;
    padding: 10px 16px;
    border: 1px solid transparent;
    cursor: pointer;
    text-decoration: none;
    font: 800 .88rem/1 'Archivo', system-ui, sans-serif;
    transition: background .14s ease, border-color .14s ease, color .14s ease, opacity .14s ease;
  }
  .btn:hover { opacity: .92; }
  .btn:active { opacity: .85; }
  .btn:disabled { opacity: .5; cursor: not-allowed; }
  .btn-primary { background: var(--accent); color: #fff; }
  .btn-success { background: var(--success); color: #fff; }
  .btn-warn { background: var(--warn); color: var(--text); }
  .btn-ghost {
    background: var(--panel);
    color: var(--text);
    border-color: var(--border);
  }
  .btn-danger { background: var(--danger); color: #fff; }

  .card {
    background: var(--panel);
    border: 1px solid var(--border);
    border-radius: 6px;
    padding: 20px;
    box-shadow: var(--shadow-card);
  }
  .card-title {
    font-size: .7rem;
    color: var(--text-soft);
    letter-spacing: .1em;
    text-transform: uppercase;
    margin-bottom: 10px;
    font-weight: 800;
  }
  .card-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 14px;
  }
  .card-heading h2,
  .card-heading h3 {
    font-size: 1.08rem;
    margin: 0;
  }

  .field { display: flex; flex-direction: column; gap: 6px; }
  .field label {
    font-size: .76rem;
    color: var(--text-soft);
    letter-spacing: .04em;
    text-transform: uppercase;
    font-weight: 800;
  }
  .field input,
  .field select,
  .field textarea,
  select,
  input[type="text"],
  input[type="number"],
  textarea {
    width: 100%;
    background: var(--surface-soft);
    border: 1px solid var(--border);
    color: var(--text);
    padding: 10px 12px;
    font: 600 .92rem/1.4 'Archivo', system-ui, sans-serif;
    transition: border-color .14s ease, box-shadow .14s ease, background .14s ease;
  }
  .field input:focus,
  .field select:focus,
  .field textarea:focus,
  select:focus,
  input[type="text"]:focus,
  input[type="number"]:focus,
  textarea:focus {
    outline: none;
    border-color: var(--accent);
    box-shadow: 0 0 0 3px rgba(236, 48, 19, 0.12);
    background: #fff;
  }
  .field textarea { resize: vertical; min-height: 88px; }

  .badge {
    display: inline-flex;
    align-items: center;
    padding: 4px 8px;
    font-size: .68rem;
    font-weight: 800;
    letter-spacing: .06em;
    text-transform: uppercase;
  }
  .badge-green { background: rgba(47, 143, 104, .12); color: var(--success); }
  .badge-blue { background: rgba(32, 30, 29, .08); color: var(--text); }
  .badge-orange { background: rgba(236, 48, 19, .12); color: var(--accent); }
  .badge-red { background: rgba(214, 69, 69, .12); color: var(--danger); }

  .hero-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 18px;
  }
  .metric-card {
    background: var(--panel);
    border: 1px solid var(--border);
    padding: 18px;
    box-shadow: var(--shadow-card);
  }
  .metric-card .metric-value {
    margin-top: 10px;
    font: 800 2.2rem/1 'Archivo', system-ui, sans-serif;
    color: var(--text);
  }
  .metric-card .metric-subtle {
    margin-top: 6px;
    font-size: .8rem;
    color: var(--text-soft);
  }

  .split-grid {
    display: grid;
    grid-template-columns: 1.2fr .8fr;
    gap: 20px;
  }

  .list-stack {
    display: flex;
    flex-direction: column;
    gap: 10px;
  }

  .toast-container {
    position: fixed;
    right: 22px;
    bottom: 22px;
    display: flex;
    flex-direction: column;
    gap: 10px;
    z-index: 9999;
  }
  .toast {
    max-width: 340px;
    padding: 12px 16px;
    color: #fff;
    font-weight: 800;
    box-shadow: var(--shadow-float);
    animation: slideIn .24s ease;
  }
  .toast-success { background: var(--success); }
  .toast-error { background: var(--danger); }
  @keyframes slideIn {
    from { transform: translateY(8px); opacity: 0; }
    to { transform: translateY(0); opacity: 1; }
  }

  ::-webkit-scrollbar { width: 10px; height: 10px; }
  ::-webkit-scrollbar-track { background: transparent; }
  ::-webkit-scrollbar-thumb { background: #bab6b6; }

  @media (max-width: 960px) {
    body { grid-template-columns: 1fr; }
    nav {
      position: static;
      height: auto;
      border-right: none;
      border-bottom: 1px solid var(--border);
    }
    .page-header,
    .page-content { padding-left: 18px; padding-right: 18px; }
    .split-grid { grid-template-columns: 1fr; }
  }

  @media (max-width: 700px) {
    nav {
      flex-direction: row;
      flex-wrap: wrap;
      align-items: flex-start;
    }
    .nav-logo { width: 100%; }
    .nav-spacer, .nav-version { display: none; }
    .page-header {
      position: static;
      flex-direction: column;
      align-items: flex-start;
    }
    .page-header .actions { margin-left: 0; width: 100%; }
    .page-header .actions > * { flex: 1 1 auto; }
  }
</style>
@stack('styles')
</head>
<body>

<nav>
  <div class="nav-logo">
    <strong>Game Admin</strong>
    <span>YorTech AI Text Game</span>
  </div>

  <div class="nav-section">Games</div>
  <a href="{{ url('/games') }}" class="{{ request()->is('games') ? 'active' : '' }}">
    <span class="icon">G</span> All Games
  </a>

  @isset($game)
  <div class="nav-section" style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="{{ $game->name }}">
    {{ Str::limit($game->name, 18) }}
  </div>
  <a href="{{ url('/games/'.$game->id.'/map-editor') }}" class="{{ request()->is('games/*/map-editor') ? 'active' : '' }}">
    <span class="icon">M</span> Map Editor
  </a>
  <a href="{{ url('/games/'.$game->id.'/npcs') }}" class="{{ request()->is('games/*/npcs') ? 'active' : '' }}">
    <span class="icon">N</span> NPCs
  </a>
  <a href="{{ url('/games/'.$game->id.'/props') }}" class="{{ request()->is('games/*/props') ? 'active' : '' }}">
    <span class="icon">P</span> Props & Buildings
  </a>
  <a href="{{ url('/games/'.$game->id.'/items') }}" class="{{ request()->is('games/*/items') ? 'active' : '' }}">
    <span class="icon">I</span> Items
  </a>
  <a href="{{ url('/games/'.$game->id.'/quests') }}" class="{{ request()->is('games/*/quests') ? 'active' : '' }}">
    <span class="icon">Q</span> Quests
  </a>
  <a href="{{ url('/games/'.$game->id.'/sprite-designer') }}" class="{{ request()->is('games/*/sprite-designer') ? 'active' : '' }}">
    <span class="icon">S</span> Sprite Designer
  </a>
  <a href="{{ url('/games/'.$game->id) }}" class="{{ request()->is('games/'.$game->id) ? 'active' : '' }}">
    <span class="icon">D</span> Dashboard
  </a>
  <a href="{{ url('/play/'.$game->id) }}" target="_blank">
    <span class="icon">></span> Play Game
  </a>

  <div class="nav-section">Tools</div>
  <a href="{{ url('/sprite-editor') }}" class="{{ request()->is('sprite-editor') ? 'active' : '' }}">
    <span class="icon">T</span> Sprite Converter
  </a>
  @endisset

  <div class="nav-spacer"></div>
  <div class="nav-version">v0.1 · PHP {{ PHP_VERSION }}</div>
</nav>

<main>
  <div class="page-header">
    <div class="page-header-copy">
      <span class="page-eyebrow">Admin Control Room</span>
      <h1>@yield('page-title', 'Dashboard')</h1>
    </div>
    <div class="actions">@yield('actions')</div>
  </div>
  <div class="page-content">
    @yield('content')
  </div>
</main>

<div class="toast-container" id="toasts"></div>

<script>
function toast(msg, type = 'success') {
  const el = document.createElement('div');
  el.className = `toast toast-${type}`;
  el.textContent = (type === 'success' ? 'OK ' : 'X ') + msg;
  document.getElementById('toasts').appendChild(el);
  setTimeout(() => el.remove(), 3500);
}

const CSRF = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

async function apiGet(url) {
  const r = await fetch(url);
  return r.json();
}

async function apiPut(url, data) {
  const r = await fetch(url, {
    method: 'PUT',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
    body: JSON.stringify(data),
  });
  return r.json();
}

async function apiPost(url, data = {}) {
  const r = await fetch(url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
    body: JSON.stringify(data),
  });
  return r.json();
}
</script>
@stack('scripts')
</body>
</html>
