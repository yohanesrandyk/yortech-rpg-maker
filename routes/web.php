<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\GameDataController;
use App\Http\Controllers\GamesController;
use App\Http\Controllers\SpriteDataController;
use App\Models\Game;

// ── Games list ───────────────────────────────────────────────────────────────
Route::get('/',       fn() => view('landing', ['gameCount' => Game::count()]));
Route::get('/games',  [GamesController::class, 'index']);
Route::post('/games', [GamesController::class, 'store']);
Route::delete('/games/{game}', [GamesController::class, 'destroy']);

// ── Per-game editor views ────────────────────────────────────────────────────
Route::get('/games/{game}/map-editor',      [GamesController::class, 'mapEditor']);
Route::get('/games/{game}/npcs',            [GamesController::class, 'npcs']);
Route::get('/games/{game}/props',           [GamesController::class, 'props']);
Route::get('/games/{game}/items',           [GamesController::class, 'items']);
Route::get('/games/{game}/quests',          [GamesController::class, 'quests']);
Route::get('/games/{game}/sprites',         [GamesController::class, 'sprites']);
Route::get('/games/{game}/sprite-designer', [GamesController::class, 'spriteDesigner']);
Route::get('/games/{game}',                 [GamesController::class, 'dashboard']);

// ── Proxy game JS files for sprite preview in admin ─────────────────────────
// Try per-game sprite override first, then fall back to shared engine files
Route::get('/game-js/{game}/{path}', function (\App\Models\Game $game, string $path) {
    $gamePath   = $game->spritesDir() . ltrim($path, '/');
    $sharedPath = base_path('game/js/' . ltrim($path, '/'));

    $file = (file_exists($gamePath) && !is_dir($gamePath)) ? $gamePath : $sharedPath;
    abort_unless(file_exists($file) && !is_dir($file), 404);

    return response(file_get_contents($file))
        ->header('Content-Type', 'application/javascript; charset=utf-8');
})->where('path', '.*');

// ── Play a specific game ─────────────────────────────────────────────────────
Route::get('/play/{game}',        [GamesController::class, 'play']);
Route::get('/play/{game}/{path}', [GamesController::class, 'playFile'])->where('path', '.*');

// ── Per-game API ─────────────────────────────────────────────────────────────
Route::prefix('api/games/{game}')->group(function () {
    Route::get('/game-data',        [GameDataController::class, 'getData']);
    Route::put('/game-data',        [GameDataController::class, 'saveData']);
    Route::get('/game-data/export', [GameDataController::class, 'exportJs']);
    Route::post('/game-data/write', [GameDataController::class, 'writeToGame']);

    Route::get('/sprite-data',      [SpriteDataController::class, 'getData']);
    Route::put('/sprite-data',      [SpriteDataController::class, 'saveSprite']);
});

// ── Legacy sprite-editor (no game context — shared tool) ────────────────────
Route::get('/sprite-editor', fn() => view('sprite-editor'));
