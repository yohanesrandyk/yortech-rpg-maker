<?php

namespace App\Http\Controllers;

use App\Models\Game;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class SpriteDataController extends Controller
{
    public function getData(Game $game): JsonResponse
    {
        $this->ensureSpritesExist($game);
        $dir = $game->spritesDir();

        return response()->json([
            'buildings'  => $this->parseSimple($dir . 'buildings.js'),
            'nature'     => $this->parseSimple($dir . 'nature.js'),
            'props'      => $this->parseSimple($dir . 'props.js'),
            'characters' => $this->parseCharacters($dir . 'characters.js'),
            'tiles'      => $this->parseSimple($dir . 'tiles.js'),
        ]);
    }

    public function saveSprite(Request $request, Game $game): JsonResponse
    {
        $this->ensureSpritesExist($game);

        $category = $request->input('category');
        $name     = $request->input('name');
        $rows     = $request->input('rows', []);
        $palette  = $request->input('palette', []);
        $scale    = (int) $request->input('scale', 2);

        if (!preg_match('/^\w+$/', $name)) {
            return response()->json(['ok' => false, 'error' => 'Sprite name must be alphanumeric (no spaces)'], 422);
        }

        $dir = $game->spritesDir();

        if ($category === 'characters') {
            $frames = $request->input('frames');
            if (is_array($frames)) {
                return $this->saveCharacterFrames($dir . 'characters.js', $frames);
            }

            return $this->saveCharacterFrame($dir . 'characters.js', $name, $rows);
        }

        $fileMap = ['buildings' => 'buildings.js', 'nature' => 'nature.js', 'props' => 'props.js', 'tiles' => 'tiles.js'];
        $file    = $dir . ($fileMap[$category] ?? '');

        if (!file_exists($file)) {
            return response()->json(['ok' => false, 'error' => 'File not found'], 404);
        }

        $content = file_get_contents($file);
        $updated = $this->replaceSpriteInFile($content, $name, $rows, $palette, $scale);

        if ($updated === null) {
            $content = $this->appendSpriteToFile($content, $name, $rows, $palette, $scale);
        } else {
            $content = $updated;
        }

        file_put_contents($file, $content);
        return response()->json(['ok' => true, 'created' => $updated === null]);
    }

    // ── Ensure per-game sprite files exist ─────────────────

    private function ensureSpritesExist(Game $game): void
    {
        $dir = $game->spritesDir();
        if (!is_dir($dir)) mkdir($dir, 0755, true);

        $source = base_path('game/js/sprites/');
        foreach (['buildings.js', 'characters.js', 'core.js', 'nature.js', 'props.js', 'tiles.js'] as $file) {
            if (!file_exists($dir . $file) && file_exists($source . $file)) {
                copy($source . $file, $dir . $file);
            }
        }
    }

    // ── Parsers ─────────────────────────────────────────────

    private function parseSimple(string $file): array
    {
        if (!file_exists($file)) return [];

        $content = file_get_contents($file);
        $sprites = [];

        preg_match_all(
            '/(\w+):\s*createSprite\(\s*\[([\s\S]*?)\]\s*,\s*\{([\s\S]*?)\}(?:\s*,\s*(\d+))?\s*\)/m',
            $content,
            $matches,
            PREG_SET_ORDER
        );

        foreach ($matches as $m) {
            preg_match_all('/"([^"]*)"/', $m[2], $rowM);
            $rows = $rowM[1];

            $palette = [];
            preg_match_all('/([a-zA-Z]):\s*"(#[0-9a-fA-F]{6})"/', $m[3], $palM, PREG_SET_ORDER);
            foreach ($palM as $pm) {
                $palette[$pm[1]] = $pm[2];
            }

            $scale            = isset($m[4]) && $m[4] !== '' ? (int)$m[4] : 2;
            $sprites[$m[1]]   = ['rows' => $rows, 'palette' => $palette, 'scale' => $scale];
        }

        return $sprites;
    }

    private function parseCharacters(string $file): array
    {
        if (!file_exists($file)) return [];

        $content = file_get_contents($file);
        $palette = [];

        if (preg_match('/const palette\s*=\s*\{([\s\S]*?)\};/', $content, $palBlock)) {
            preg_match_all('/([a-zA-Z]):\s*"(#[0-9a-fA-F]{6})"/', $palBlock[1], $staticM, PREG_SET_ORDER);
            foreach ($staticM as $pm) {
                $palette[$pm[1]] = ['type' => 'static', 'color' => $pm[2]];
            }
            preg_match_all('/([a-zA-Z]):\s*colors\.(\w+)/', $palBlock[1], $dynM, PREG_SET_ORDER);
            foreach ($dynM as $pm) {
                $defaults = ['hair' => '#1d3955', 'body' => '#3f8fd0', 'accent' => '#f4d66f'];
                $palette[$pm[1]] = [
                    'type'    => 'dynamic',
                    'ref'     => $pm[2],
                    'preview' => $defaults[$pm[2]] ?? '#888888',
                ];
            }
        }

        $frames = [];
        preg_match_all(
            '/(\w+):\s*createSprite\(\s*\[([\s\S]*?)\]\s*,\s*palette\s*\)/m',
            $content,
            $frameM,
            PREG_SET_ORDER
        );
        foreach ($frameM as $m) {
            preg_match_all('/"([^"]*)"/', $m[2], $rowM);
            $frames[$m[1]] = $rowM[1];
        }

        return ['palette' => $palette, 'frames' => $frames];
    }

    // ── Writers ─────────────────────────────────────────────

    private function buildSpriteBlock(string $name, array $rows, array $palette, int $scale): string
    {
        $indent   = '    ';
        $rowsStr  = implode(",\n$indent", array_map(fn($r) => '"' . $r . '"', $rows));
        $palPairs = array_map(fn($k, $v) => "$k: \"$v\"", array_keys($palette), array_values($palette));
        $palStr   = implode(', ', $palPairs);
        $scaleStr = $scale !== 2 ? ", $scale" : '';
        return "$name: createSprite([\n$indent$rowsStr,\n  ], { $palStr }$scaleStr)";
    }

    private function replaceSpriteInFile(string $content, string $name, array $rows, array $palette, int $scale): ?string
    {
        $replacement = $this->buildSpriteBlock($name, $rows, $palette, $scale);
        $count       = 0;
        $result      = preg_replace(
            '/' . preg_quote($name, '/') . ':\s*createSprite\(\s*\[[\s\S]*?\]\s*,\s*\{[\s\S]*?\}(?:\s*,\s*\d+)?\s*\)/m',
            $replacement,
            $content,
            -1,
            $count
        );
        return $count > 0 ? $result : null;
    }

    private function appendSpriteToFile(string $content, string $name, array $rows, array $palette, int $scale): string
    {
        $block = '  ' . $this->buildSpriteBlock($name, $rows, $palette, $scale) . ",\n";
        return preg_replace('/\};\s*$/', $block . '};', rtrim($content)) . "\n";
    }

    private function saveCharacterFrame(string $file, string $frameName, array $rows): JsonResponse
    {
        return $this->saveCharacterFrames($file, [$frameName => $rows]);
    }

    private function saveCharacterFrames(string $file, array $frames): JsonResponse
    {
        if (!file_exists($file)) {
            return response()->json(['ok' => false, 'error' => 'characters.js not found'], 404);
        }

        $content = file_get_contents($file);
        $saved = [];
        foreach ($frames as $frameName => $rows) {
            if (!is_string($frameName) || !preg_match('/^(down|side|up)[ABC]$/', $frameName) || !is_array($rows)) {
                return response()->json(['ok' => false, 'error' => 'Invalid character frame data'], 422);
            }

            $indent      = '      ';
            $rowsStr     = implode(",\n$indent", array_map(fn($r) => '"' . addcslashes((string) $r, "\\\"") . '"', $rows));
            $replacement = "$frameName: createSprite([\n$indent$rowsStr,\n    ], palette)";
            $count       = 0;
            $content     = preg_replace(
                '/' . preg_quote($frameName, '/') . ':\s*createSprite\(\s*\[[\s\S]*?\]\s*,\s*palette\s*\)/m',
                $replacement,
                $content,
                -1,
                $count
            );

            if ($count === 0) {
                $content = preg_replace(
                    '/return\s*\{\s*/',
                    "return {\n    {$replacement},\n",
                    $content,
                    1
                );
            }
            $saved[] = $frameName;
        }

        if (file_put_contents($file, $content, LOCK_EX) === false) {
            return response()->json(['ok' => false, 'error' => 'Could not write character sprites'], 500);
        }

        foreach ($saved as $frameName) {
            if (!preg_match('/\b' . preg_quote($frameName, '/') . ':\s*createSprite\(/', $content)) {
                return response()->json(['ok' => false, 'error' => "Frame {$frameName} was not saved"], 500);
            }
        }

        return response()->json(['ok' => true, 'saved' => $saved]);
    }
}
