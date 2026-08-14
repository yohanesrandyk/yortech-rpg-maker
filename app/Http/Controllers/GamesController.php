<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Http\Controllers\GameDataController;
use Illuminate\Http\Request;

class GamesController extends Controller
{
    public function index()
    {
        $games = Game::latest()->get();
        return view('games', compact('games'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:120',
            'description' => 'nullable|string|max:500',
        ]);

        $game = Game::create($validated);
        $this->initGameFiles($game);

        return redirect()->to(url("games/{$game->id}/map-editor"))
            ->with('success', "Game \"{$game->name}\" created.");
    }

    public function destroy(Game $game)
    {
        // Remove per-game storage directory
        $dir = $game->storageDir();
        if (is_dir($dir)) {
            $this->deleteDir($dir);
        }

        $game->delete();
        return redirect()->to(url('games'))->with('success', 'Game deleted.');
    }

    // ── Editor views ────────────────────────────────────────

    public function mapEditor(Game $game)
    {
        return view('map-editor', compact('game'));
    }

    public function npcs(Game $game)
    {
        return view('npcs', compact('game'));
    }

    public function props(Game $game)
    {
        return view('props', compact('game'));
    }

    public function items(Game $game)
    {
        return view('items', compact('game'));
    }

    public function quests(Game $game)
    {
        return view('quests', compact('game'));
    }

    public function sprites(Game $game)
    {
        return view('sprites', compact('game'));
    }

    public function spriteDesigner(Game $game)
    {
        return view('sprite-designer', compact('game'));
    }

    public function dashboard(Game $game)
    {
        return view('dashboard', compact('game'));
    }

    // ── Play ────────────────────────────────────────────────

    public function play(Game $game)
    {
        $file = base_path('game/index.html');
        abort_unless(file_exists($file), 404);
        $html = str_replace(
            '<head>',
            "<head><base href=\"" . url("play/{$game->id}") . "/\">",
            file_get_contents($file)
        );
        return response($html)->header('Content-Type', 'text/html; charset=utf-8');
    }

    public function playFile(Game $game, string $path)
    {
        $cleanPath  = ltrim($path, '/');
        $gamePath   = $game->storageDir() . '/' . $cleanPath;
        $sharedPath = base_path('game/' . $cleanPath);

        // js/data.js is always per-game and depends on current sprite metadata,
        // so regenerate it on every request before serving.
        if ($cleanPath === 'js/data.js' && file_exists($game->dataPath())) {
            $data = json_decode(file_get_contents($game->dataPath()), true);
            $dir  = dirname($gamePath);
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            file_put_contents($gamePath, GameDataController::generateDataJsForGame($game, $data));
        }

        $file = (file_exists($gamePath) && !is_dir($gamePath)) ? $gamePath : $sharedPath;
        abort_unless(file_exists($file) && !is_dir($file), 404);

        $mime = match (pathinfo($file, PATHINFO_EXTENSION)) {
            'js'          => 'application/javascript',
            'css'         => 'text/css',
            'html'        => 'text/html',
            'png'         => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'gif'         => 'image/gif',
            'svg'         => 'image/svg+xml',
            default       => 'text/plain',
        };
        return response(file_get_contents($file))->header('Content-Type', $mime . '; charset=utf-8');
    }

    // ── Helpers ─────────────────────────────────────────────

    private function initGameFiles(Game $game): void
    {
        $dir = $game->storageDir();
        if (!is_dir($dir)) mkdir($dir, 0755, true);

        $spritesDir = $game->spritesDir();
        if (!is_dir($spritesDir)) mkdir($spritesDir, 0755, true);

        $jsDir = $game->storageDir() . '/js/';
        if (!is_dir($jsDir)) mkdir($jsDir, 0755, true);

        // Copy canonical sprite JS files so the game has a starting point
        $sourceSprites = base_path('game/js/sprites/');
        foreach (['buildings.js', 'characters.js', 'core.js', 'nature.js', 'props.js'] as $file) {
            $src = $sourceSprites . $file;
            $dst = $spritesDir . $file;
            $shouldRefresh = $file === 'core.js';
            if (file_exists($src) && ($shouldRefresh || !file_exists($dst))) {
                copy($src, $dst);
            }
        }

        // Create default game-data.json if it doesn't exist
        if (!file_exists($game->dataPath())) {
            $mapId   = 'map_' . str_replace('-', '', substr($game->id, 0, 8));
            $default = [
                'maps' => [[
                    'id'            => $mapId,
                    'name'          => 'World',
                    'tiles'         => array_fill(0, 24, str_repeat('G', 40)),
                    'buildings'     => [],
                    'prop_trees'    => [],
                    'decor_patches' => [],
                    'fences'        => [],
                    'npcs'          => [],
                    'warps'         => [],
                ]],
                'startMap' => $mapId,
                'startX'   => 200,
                'startY'   => 200,
                'items' => [],
                'quests' => [],
                'startingInventory' => [],
                'startingFlags' => [],
            ];
            file_put_contents($game->dataPath(), json_encode($default, JSON_PRETTY_PRINT));

            // Also generate data.js immediately so /play/{uuid}/js/data.js
            // serves this empty world instead of falling back to the shared data.js
            if (!is_dir(dirname($game->dataJsPath()))) {
                mkdir(dirname($game->dataJsPath()), 0755, true);
            }
            file_put_contents($game->dataJsPath(), GameDataController::generateDataJsForGame($game, $default));
        }
    }

    private function deleteDir(string $dir): void
    {
        foreach (scandir($dir) as $item) {
            if ($item === '.' || $item === '..') continue;
            $path = $dir . DIRECTORY_SEPARATOR . $item;
            is_dir($path) ? $this->deleteDir($path) : unlink($path);
        }
        rmdir($dir);
    }
}
