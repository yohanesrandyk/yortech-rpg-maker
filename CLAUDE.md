# CLAUDE.md

This file provides guidance to Claude Code (`claude.ai/code`) when working in this repository.

## Project Overview

This repo is a Laravel 12 admin app paired with a browser-playable JavaScript RPG engine.

- Laravel handles the game list, per-game editor screens, and file persistence.
- The playable game lives in `game/` and runs fully in the browser with ES modules.
- Each game gets its own generated data and sprite overrides under `storage/app/games/{uuid}`.

## Key Directories

```text
app/                    Laravel controllers, models, providers
routes/web.php          Web routes for game CRUD, editors, play mode, and APIs
resources/views/        Blade views for dashboard, map editor, NPCs, props, sprites
game/                   Shared browser game shell and engine
game/js/                Engine modules: main loop, renderer, dialogue, fallback data
game/js/sprites/        Canonical sprite module templates copied into each game
storage/app/games/      Per-game generated files and sprite overrides
```

## Useful Commands

```bash
composer run setup
composer run dev
composer run test
npm run dev
npm run build
```

## How The App Works

### Multi-game storage model

Each `Game` uses a UUID and stores files here:

- `storage/app/games/{id}/game-data.json`
- `storage/app/games/{id}/js/data.js`
- `storage/app/games/{id}/js/sprites/*.js`

`App\Models\Game` is the source of truth for these paths.

### Editor to runtime flow

1. A game is created from `/games`.
2. `GamesController::initGameFiles()` seeds default `game-data.json`, `js/data.js`, and sprite files.
3. Editor screens save JSON through `/api/games/{game}/game-data` and sprite modules through `/api/games/{game}/sprite-data`.
4. `GameDataController` regenerates `js/data.js` whenever game data is saved.
5. `/play/{game}` serves the shared engine, but files can be overridden by that game's storage copy.

### Routing conventions

- `/games` shows and creates games.
- `/games/{game}/...` contains editor screens.
- `/api/games/{game}/...` is the editor API.
- `/play/{game}` loads the browser game for one specific game.
- `/play/{game}/{path}` serves per-game assets first, then falls back to shared files in `game/`.
- `/game-js/{game}/{path}` exists for admin-side sprite preview imports.

## Important Implementation Details

### `GameDataController`

- Persists raw editor data to `game-data.json`.
- Generates `js/data.js` from JSON using `generateDataJs()`.
- Supports legacy single-map data by converting it into the newer `maps` structure.
- Precomputes `obstacles` from buildings, trees, decor, and fences during JS export.

### `SpriteDataController`

- Ensures per-game sprite files exist by copying from `game/js/sprites/`.
- Parses existing sprite modules with regex and writes updates back into the JS source.
- Character sprites are updated differently from building/nature/prop sprites.

### Browser engine

The shared game engine currently centers around:

- `game/js/main.js` for input, map switching, movement, NPC roaming, and UI sync
- `game/js/render.js` for rendering
- `game/js/dialogue.js` for conversation flow
- `game/js/data.js` as a shared fallback only

Per-game play sessions should use `/play/{game}/js/data.js`, not the shared fallback file.

## Working Guidelines

- Treat `game/js/data.js` as fallback/template data, not the primary authored world state.
- Be careful when changing regex-based sprite parsing and replacement logic in `SpriteDataController`.
- Changes to shared engine files affect every game unless a per-game override exists.
- Changes to per-game generated files should usually happen through controllers or editor APIs, not by hand.
