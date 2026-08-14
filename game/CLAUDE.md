# CLAUDE.md

This file provides guidance to Claude Code (`claude.ai/code`) when working inside the `game/` runtime.

## Overview

`game/` contains the shared browser game shell and engine used by every Laravel-managed game in this repo.

- No build step is required for the runtime itself.
- The browser loads ES modules directly.
- Shared files in this folder act as defaults and fallbacks.
- Per-game data and sprite overrides are served from Laravel storage at runtime.

## Runtime Entry Points

```text
index.html            Browser shell used by /play/{game}
game.js               Legacy top-level file
js/main.js            Main game loop and interaction logic
js/render.js          Renderer implementation
js/dialogue.js        Dialogue helpers and NPC interaction logic
js/data.js            Shared fallback world data
js/sprites.js         Sprite exports
js/sprites/*.js       Procedural sprite definitions/templates
styles/               Runtime CSS
```

## How It Is Served

Laravel does not expose `game/` directly as a static standalone app in normal use.

- `/play/{game}` serves `game/index.html` with a `<base>` tag for that game.
- `/play/{game}/{path}` serves per-game files from `storage/app/games/{id}` first.
- If no per-game override exists, Laravel falls back to the shared file in `game/`.

That means imports like `./data.js` resolve to the game-specific generated file during play mode.

## Data Model Expectations

`js/main.js` expects `js/data.js` to export:

- `MAPS`
- `START_MAP`
- `START_X`
- `START_Y`
- `TILE_SIZE`
- `isBlockedTile()`

Each map can contain:

- `tiles`
- `buildings`
- `propTrees`
- `decorPatches`
- `fences`
- `npcs`
- `warps`
- `obstacles`

## Development Notes

- Keep shared runtime code generic because it is reused across all games.
- Prefer changing Laravel generators/controllers when the runtime data contract changes.
- Do not assume `game/js/data.js` is the active authored world; it is only fallback content.
- If you add new runtime assets, make sure Laravel play-file serving can reach them.
