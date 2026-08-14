<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>YorTech AI Text Game</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Chakra+Petch:wght@400;500;600;700&family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<style>
  :root {
    --bg: #f5efe2;
    --bg-deep: #1f3528;
    --panel: rgba(255, 250, 241, 0.84);
    --text: #1f2a22;
    --text-soft: #5a665f;
    --accent: #d85b2b;
    --accent-dark: #9d3510;
    --shadow: 0 22px 60px rgba(50, 43, 28, 0.16);
  }
  * { box-sizing: border-box; }
  html {
    scroll-behavior: smooth;
    background:
      radial-gradient(circle at top left, rgba(244, 185, 66, 0.22), transparent 28%),
      radial-gradient(circle at right 20%, rgba(216, 91, 43, 0.2), transparent 26%),
      linear-gradient(180deg, #fbf6eb 0%, #f5efe2 44%, #f0e5d5 100%);
  }
  body {
    margin: 0;
    color: var(--text);
    font-family: 'Outfit', system-ui, sans-serif;
  }
  a { color: inherit; text-decoration: none; }
  .shell { width: min(1180px, calc(100% - 40px)); margin: 0 auto; }
  .site-header { padding: 24px 0 10px; }
  .site-header .shell {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
  }
  .brand { display: inline-flex; align-items: center; gap: 14px; }
  .brand-mark {
    width: 52px;
    height: 52px;
    border: 1px solid rgba(255, 255, 255, 0.6);
    border-radius: 16px;
    background: linear-gradient(135deg, rgba(216, 91, 43, 0.94), rgba(244, 185, 66, 0.92));
    box-shadow: var(--shadow);
  }
  .brand-copy { display: flex; flex-direction: column; gap: 4px; }
  .brand-copy strong,
  .eyebrow,
  .section-kicker,
  .stat-label { font-family: 'Chakra Petch', sans-serif; }
  .brand-copy strong { font-size: 1.06rem; letter-spacing: 0.02em; }
  .brand-copy span { color: var(--text-soft); font-size: 0.86rem; }
  .nav-actions {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
    justify-content: flex-end;
  }
  .btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 46px;
    padding: 0 18px;
    border-radius: 999px;
    border: 1px solid transparent;
    font: 700 0.95rem/1 'Outfit', system-ui, sans-serif;
  }
  .btn-primary {
    color: #fff8f1;
    background: linear-gradient(135deg, var(--accent), var(--accent-dark));
  }
  .btn-secondary {
    background: rgba(255, 250, 241, 0.72);
    border-color: rgba(31, 42, 34, 0.12);
    backdrop-filter: blur(10px);
  }
  .hero { padding: 28px 0 52px; }
  .hero-wrap {
    display: grid;
    grid-template-columns: minmax(0, 1.08fr) minmax(320px, 0.92fr);
    gap: 28px;
    align-items: stretch;
  }
  .hero-main,
  .hero-side,
  .info-card,
  .feature-card,
  .cta-band {
    border: 1px solid rgba(255, 255, 255, 0.54);
    box-shadow: var(--shadow);
  }
  .hero-main {
    padding: 34px;
    border-radius: 36px;
    background: linear-gradient(135deg, rgba(255, 248, 237, 0.94), rgba(255, 243, 222, 0.9));
  }
  .eyebrow,
  .section-kicker {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: var(--accent-dark);
    font-size: 0.78rem;
    letter-spacing: 0.16em;
    text-transform: uppercase;
  }
  .hero h1 {
    margin: 18px 0 16px;
    max-width: 11ch;
    font-size: clamp(3rem, 7vw, 5.4rem);
    line-height: 0.92;
    letter-spacing: -0.05em;
  }
  .hero p { max-width: 58ch; margin: 0; color: var(--text-soft); font-size: 1.06rem; line-height: 1.7; }
  .hero-actions { display: flex; gap: 14px; flex-wrap: wrap; margin-top: 26px; }
  .hero-stats { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; margin-top: 28px; }
  .stat {
    padding: 16px 16px 18px;
    border-radius: 22px;
    background: rgba(255, 255, 255, 0.54);
    border: 1px solid rgba(31, 42, 34, 0.08);
  }
  .stat-value { font-size: 1.8rem; font-weight: 800; line-height: 1; }
  .stat-label { margin-top: 8px; color: var(--text-soft); font-size: 0.76rem; letter-spacing: 0.12em; text-transform: uppercase; }
  .hero-side {
    padding: 24px;
    border-radius: 32px;
    background: linear-gradient(180deg, rgba(31, 53, 40, 0.96), rgba(43, 72, 54, 0.96));
    color: #f8f1e6;
  }
  .console {
    border-radius: 24px;
    padding: 18px;
    background: rgba(11, 19, 14, 0.48);
    border: 1px solid rgba(255, 255, 255, 0.09);
    min-height: 260px;
    margin-top: 18px;
  }
  .terminal-line {
    display: flex;
    gap: 10px;
    align-items: baseline;
    margin: 12px 0;
    font-family: 'Chakra Petch', sans-serif;
    font-size: 0.96rem;
    line-height: 1.45;
  }
  .terminal-line strong { color: #f4b942; }
  .mini-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; margin-top: 16px; }
  .mini-card {
    padding: 14px;
    border-radius: 20px;
    background: rgba(255, 255, 255, 0.08);
    border: 1px solid rgba(255, 255, 255, 0.1);
  }
  .mini-card strong { display: block; margin-bottom: 6px; font-size: 0.98rem; }
  .mini-card p { margin: 0; color: rgba(248, 241, 230, 0.72); font-size: 0.9rem; line-height: 1.55; }
  section { padding: 22px 0 18px; }
  .section-head {
    display: flex;
    align-items: end;
    justify-content: space-between;
    gap: 18px;
    margin-bottom: 22px;
  }
  .section-head h2 {
    margin: 10px 0 0;
    font-size: clamp(2rem, 4vw, 3.1rem);
    line-height: 0.98;
    letter-spacing: -0.045em;
  }
  .section-head p { max-width: 48ch; margin: 0; color: var(--text-soft); line-height: 1.7; }
  .feature-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 18px; }
  .feature-card {
    padding: 24px;
    border-radius: 28px;
    background: var(--panel);
    backdrop-filter: blur(14px);
  }
  .feature-card h3 { margin: 0 0 8px; font-size: 1.2rem; }
  .feature-card p { margin: 0; color: var(--text-soft); line-height: 1.65; }
  .feature-card ul { margin: 16px 0 0; padding-left: 18px; color: var(--text-soft); line-height: 1.7; }
  .info-layout { display: grid; grid-template-columns: 1.1fr 0.9fr; gap: 18px; }
  .info-card { padding: 26px; border-radius: 30px; background: rgba(255, 248, 237, 0.82); }
  .steps { display: grid; gap: 14px; margin-top: 18px; }
  .step {
    display: grid;
    grid-template-columns: 46px 1fr;
    gap: 14px;
    align-items: start;
    padding: 14px;
    border-radius: 20px;
    background: rgba(255, 255, 255, 0.52);
    border: 1px solid rgba(31, 42, 34, 0.08);
  }
  .step-num {
    width: 46px;
    height: 46px;
    border-radius: 14px;
    display: grid;
    place-items: center;
    font: 700 1rem/1 'Chakra Petch', sans-serif;
    color: #fff;
    background: linear-gradient(135deg, var(--accent-dark), var(--accent));
  }
  .step strong { display: block; margin-bottom: 4px; font-size: 1rem; }
  .step p,
  .note-list p { margin: 0; color: var(--text-soft); line-height: 1.65; }
  .note-list { display: grid; gap: 14px; margin-top: 18px; }
  .note { padding: 16px 18px; border-left: 4px solid var(--accent); background: rgba(255, 255, 255, 0.55); }
  .cta-band {
    margin: 26px 0 42px;
    padding: 28px;
    border-radius: 34px;
    background: linear-gradient(135deg, rgba(216, 91, 43, 0.98), rgba(131, 41, 15, 0.98));
    color: #fff5e8;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 18px;
    flex-wrap: wrap;
  }
  .cta-band h3 { margin: 0 0 8px; font-size: 2rem; line-height: 0.98; letter-spacing: -0.04em; }
  .cta-band p { margin: 0; max-width: 54ch; color: rgba(255, 245, 232, 0.84); line-height: 1.7; }
  footer { padding: 0 0 38px; color: var(--text-soft); font-size: 0.92rem; }
  @media (max-width: 980px) {
    .hero-wrap,
    .feature-grid,
    .info-layout { grid-template-columns: 1fr; }
    .hero-stats { grid-template-columns: 1fr; }
    .section-head { align-items: start; flex-direction: column; }
  }
  @media (max-width: 640px) {
    .shell { width: min(100% - 24px, 1180px); }
    .site-header .shell { align-items: start; flex-direction: column; }
    .nav-actions { width: 100%; justify-content: stretch; }
    .nav-actions .btn,
    .hero-actions .btn,
    .cta-band .btn { width: 100%; }
    .hero-main,
    .hero-side,
    .feature-card,
    .info-card,
    .cta-band { padding-left: 20px; padding-right: 20px; border-radius: 24px; }
    .mini-grid { grid-template-columns: 1fr; }
  }
</style>
</head>
<body id="top">
  <header class="site-header">
    <div class="shell">
      <a href="{{ url('/') }}" class="brand">
        <div class="brand-mark" aria-hidden="true"></div>
        <div class="brand-copy">
          <strong>YorTech AI Text Game</strong>
          <span>Worldbuilding tools for browser-playable RPGs</span>
        </div>
      </a>
      <nav class="nav-actions">
        <a href="#features" class="btn btn-secondary">Features</a>
        <a href="#workflow" class="btn btn-secondary">Workflow</a>
        <a href="{{ url('games') }}" class="btn btn-primary">Open Builder</a>
      </nav>
    </div>
  </header>

  <main>
    <section class="hero">
      <div class="shell hero-wrap">
        <div class="hero-main">
          <span class="eyebrow">Build Worlds Faster</span>
          <h1>Design maps, NPCs, and sprites for a playable web RPG.</h1>
          <p>
            YorTech combines a Laravel editor workspace with a browser-based game runtime, so you can create a world,
            tune its data, and launch the playable version from the same place.
          </p>
          <div class="hero-actions">
            <a href="{{ url('games') }}" class="btn btn-primary">Enter Game Admin</a>
            <a href="#features" class="btn btn-secondary">See What You Can Build</a>
          </div>
          <div class="hero-stats">
            <div class="stat">
              <div class="stat-value">{{ $gameCount }}</div>
              <div class="stat-label">Games In Workspace</div>
            </div>
            <div class="stat">
              <div class="stat-value">2D</div>
              <div class="stat-label">Browser RPG Runtime</div>
            </div>
            <div class="stat">
              <div class="stat-value">JS + PHP</div>
              <div class="stat-label">Editor To Play Loop</div>
            </div>
          </div>
        </div>

        <aside class="hero-side">
          <div>
            <span class="section-kicker">Runtime Snapshot</span>
          </div>
          <div class="console">
            <div class="terminal-line"><strong>$</strong><span>create new world "Lantern Vale"</span></div>
            <div class="terminal-line"><strong>></strong><span>seed map grid, default start point, sprite templates</span></div>
            <div class="terminal-line"><strong>$</strong><span>edit map, props, NPC dialogue, and warps</span></div>
            <div class="terminal-line"><strong>></strong><span>generate per-game data.js and runtime overrides</span></div>
            <div class="terminal-line"><strong>$</strong><span>open /play/{game}</span></div>
            <div class="terminal-line"><strong>></strong><span>load shared engine with your game-specific assets</span></div>
          </div>
          <div class="mini-grid">
            <div class="mini-card">
              <strong>Editor Views</strong>
              <p>Map tools, NPC authoring, props, and sprite design from one admin workspace.</p>
            </div>
            <div class="mini-card">
              <strong>Play Instantly</strong>
              <p>Open a dedicated play route for each game without a separate server stack.</p>
            </div>
          </div>
        </aside>
      </div>
    </section>

    <section id="features">
      <div class="shell">
        <div class="section-head">
          <div>
            <span class="section-kicker">Core Features</span>
            <h2>Everything centered around the edit to play loop.</h2>
          </div>
          <p>
            The app is set up for fast iteration: shape the world in admin screens, regenerate runtime data, and launch
            the same game in the browser with per-game overrides.
          </p>
        </div>

        <div class="feature-grid">
          <article class="feature-card">
            <h3>Map-first editing</h3>
            <p>Build tile-based spaces, place buildings and props, and organize multiple maps inside each game.</p>
            <ul>
              <li>Map grids and start positions</li>
              <li>Obstacles, fences, and decor</li>
              <li>Warp points between maps</li>
            </ul>
          </article>

          <article class="feature-card">
            <h3>NPC-driven storytelling</h3>
            <p>Author named characters with movement zones, portraits, facing direction, and dialogue lines.</p>
            <ul>
              <li>Roaming behavior</li>
              <li>Dialogue line sets</li>
              <li>Portrait and palette support</li>
            </ul>
          </article>

          <article class="feature-card">
            <h3>Sprite customization</h3>
            <p>Use shared procedural sprite modules as templates, then save per-game overrides when you need them.</p>
            <ul>
              <li>Buildings, props, nature, and characters</li>
              <li>Per-game sprite module copies</li>
              <li>Live admin preview support</li>
            </ul>
          </article>
        </div>
      </div>
    </section>

    <section id="workflow">
      <div class="shell info-layout">
        <div class="info-card">
          <span class="section-kicker">Workflow</span>
          <h2 style="margin: 12px 0 0; font-size: clamp(2rem, 4vw, 2.8rem); line-height: 1;">From blank game to playable route.</h2>
          <div class="steps">
            <div class="step">
              <div class="step-num">01</div>
              <div>
                <strong>Create a game</strong>
                <p>The workspace seeds default JSON, generated runtime data, and starting sprite files for that game.</p>
              </div>
            </div>
            <div class="step">
              <div class="step-num">02</div>
              <div>
                <strong>Edit the world</strong>
                <p>Use the admin pages to shape maps, props, NPCs, and sprite overrides for a single game UUID.</p>
              </div>
            </div>
            <div class="step">
              <div class="step-num">03</div>
              <div>
                <strong>Launch the playable build</strong>
                <p>Open `/play/{game}` to run the shared browser engine against that game's generated assets.</p>
              </div>
            </div>
          </div>
        </div>

        <div class="info-card">
          <span class="section-kicker">Good Fit</span>
          <h2 style="margin: 12px 0 0; font-size: clamp(2rem, 4vw, 2.8rem); line-height: 1;">Best when you want fast local iteration.</h2>
          <div class="note-list">
            <div class="note">
              <p><strong>Shared engine, per-game data:</strong> runtime code stays reusable while maps and sprites can vary by game.</p>
            </div>
            <div class="note">
              <p><strong>No separate game server:</strong> the playable experience is browser-side, which keeps testing lightweight.</p>
            </div>
            <div class="note">
              <p><strong>Single workspace:</strong> design, tweak, and play from routes already wired into the Laravel app.</p>
            </div>
          </div>
        </div>
      </div>
    </section>

    <div class="shell">
      <section class="cta-band">
        <div>
          <h3>Open the builder and start your next world.</h3>
          <p>
            Jump into the games workspace to create a new project, edit content, and launch the browser play view.
          </p>
        </div>
        <div class="nav-actions">
          <a href="{{ url('games') }}" class="btn btn-primary">Go To Games</a>
          <a href="#top" class="btn btn-secondary">Back To Top</a>
        </div>
      </section>
    </div>
  </main>

  <footer>
    <div class="shell">
      YorTech AI Text Game combines a Laravel admin surface with a browser-playable JavaScript runtime.
    </div>
  </footer>
</body>
</html>
