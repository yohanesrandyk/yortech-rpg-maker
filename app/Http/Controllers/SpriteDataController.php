<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Http\Controllers\GameDataController;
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
        $tileWidth = $request->filled('tileWidth') ? max(1, (int) $request->input('tileWidth')) : null;
        $tileHeight = $request->filled('tileHeight') ? max(1, (int) $request->input('tileHeight')) : null;
        $colliderX = $request->filled('colliderX') ? (float) $request->input('colliderX') : null;
        $colliderY = $request->filled('colliderY') ? (float) $request->input('colliderY') : null;
        $colliderWidth = $request->filled('colliderWidth') ? max(0, (float) $request->input('colliderWidth')) : null;
        $colliderHeight = $request->filled('colliderHeight') ? max(0, (float) $request->input('colliderHeight')) : null;
        $colliderUnits = $request->input('colliderUnits');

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
        $updated = $this->replaceSpriteInFile($content, $name, $rows, $palette, $scale, $tileWidth, $tileHeight, $colliderX, $colliderY, $colliderWidth, $colliderHeight, $colliderUnits);

        if ($updated === null) {
            $content = $this->appendSpriteToFile($content, $name, $rows, $palette, $scale, $tileWidth, $tileHeight, $colliderX, $colliderY, $colliderWidth, $colliderHeight, $colliderUnits);
        } else {
            $content = $updated;
        }

        file_put_contents($file, $content);
        $this->refreshGameDataJs($game);
        return response()->json(['ok' => true, 'created' => $updated === null]);
    }

    // ── Ensure per-game sprite files exist ─────────────────

    private function ensureSpritesExist(Game $game): void
    {
        $dir = $game->spritesDir();
        if (!is_dir($dir)) mkdir($dir, 0755, true);

        $source = base_path('game/js/sprites/');
        foreach (['buildings.js', 'characters.js', 'core.js', 'nature.js', 'props.js', 'tiles.js'] as $file) {
            $target = $dir . $file;
            $shouldRefresh = $file === 'core.js';
            if (($shouldRefresh || !file_exists($target)) && file_exists($source . $file)) {
                copy($source . $file, $target);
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
            '/(\w+):\s*createSprite\(\s*\[([\s\S]*?)\]\s*,\s*\{([\s\S]*?)\}(?:\s*,\s*(\d+))?(?:\s*,\s*\{([\s\S]*?)\})?\s*\)/m',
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

            $scale = isset($m[4]) && $m[4] !== '' ? (int) $m[4] : 2;
            $tileWidth = null;
            $tileHeight = null;
            $collider = null;
            if (!empty($m[5])) {
                if (preg_match('/tileWidth\s*:\s*(\d+)/', $m[5], $tileWidthMatch)) {
                    $tileWidth = (int) $tileWidthMatch[1];
                }
                if (preg_match('/tileHeight\s*:\s*(\d+)/', $m[5], $tileHeightMatch)) {
                    $tileHeight = (int) $tileHeightMatch[1];
                }
                if (
                    preg_match('/colliderX\s*:\s*(-?\d+(?:\.\d+)?)/', $m[5], $colliderXMatch) &&
                    preg_match('/colliderY\s*:\s*(-?\d+(?:\.\d+)?)/', $m[5], $colliderYMatch) &&
                    preg_match('/colliderWidth\s*:\s*(\d+(?:\.\d+)?)/', $m[5], $colliderWidthMatch) &&
                    preg_match('/colliderHeight\s*:\s*(\d+(?:\.\d+)?)/', $m[5], $colliderHeightMatch)
                ) {
                    $collider = [
                        'x' => (float) $colliderXMatch[1],
                        'y' => (float) $colliderYMatch[1],
                        'width' => (float) $colliderWidthMatch[1],
                        'height' => (float) $colliderHeightMatch[1],
                        'units' => preg_match('/colliderUnits\s*:\s*"(\w+)"/', $m[5], $colliderUnitsMatch) ? $colliderUnitsMatch[1] : 'pixels',
                    ];
                }
            }
            $sprites[$m[1]] = [
                'rows' => $rows,
                'palette' => $palette,
                'scale' => $scale,
                'tileWidth' => $tileWidth,
                'tileHeight' => $tileHeight,
                'collider' => $collider,
            ];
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

    private function buildSpriteBlock(string $name, array $rows, array $palette, int $scale, ?int $tileWidth, ?int $tileHeight, ?float $colliderX, ?float $colliderY, ?float $colliderWidth, ?float $colliderHeight, ?string $colliderUnits): string
    {
        $indent   = '    ';
        $rowsStr  = implode(",\n$indent", array_map(fn($r) => '"' . $r . '"', $rows));
        $palPairs = array_map(fn($k, $v) => "$k: \"$v\"", array_keys($palette), array_values($palette));
        $palStr   = implode(', ', $palPairs);
        $metaStr = '';
        if (
            $tileWidth !== null || $tileHeight !== null ||
            ($colliderWidth !== null && $colliderHeight !== null)
        ) {
            $metaPairs = [];
            if ($tileWidth !== null) $metaPairs[] = "tileWidth: {$tileWidth}";
            if ($tileHeight !== null) $metaPairs[] = "tileHeight: {$tileHeight}";
            if ($colliderWidth !== null && $colliderHeight !== null) {
                $metaPairs[] = 'colliderX: ' . $this->formatNumber($colliderX ?? 0);
                $metaPairs[] = 'colliderY: ' . $this->formatNumber($colliderY ?? 0);
                $metaPairs[] = 'colliderWidth: ' . $this->formatNumber($colliderWidth);
                $metaPairs[] = 'colliderHeight: ' . $this->formatNumber($colliderHeight);
                $metaPairs[] = 'colliderUnits: "' . ($colliderUnits ?: 'tiles') . '"';
            }
            $metaStr = ', { ' . implode(', ', $metaPairs) . ' }';
        }
        $scaleStr = ($scale !== 2 || $metaStr !== '') ? ", $scale" : '';
        return "$name: createSprite([\n$indent$rowsStr,\n  ], { $palStr }$scaleStr$metaStr)";
    }

    private function replaceSpriteInFile(string $content, string $name, array $rows, array $palette, int $scale, ?int $tileWidth, ?int $tileHeight, ?float $colliderX, ?float $colliderY, ?float $colliderWidth, ?float $colliderHeight, ?string $colliderUnits): ?string
    {
        $replacement = $this->buildSpriteBlock($name, $rows, $palette, $scale, $tileWidth, $tileHeight, $colliderX, $colliderY, $colliderWidth, $colliderHeight, $colliderUnits);
        $count       = 0;
        $result      = preg_replace(
            '/' . preg_quote($name, '/') . ':\s*createSprite\(\s*\[[\s\S]*?\]\s*,\s*\{[\s\S]*?\}(?:\s*,\s*\d+)?(?:\s*,\s*\{[\s\S]*?\})?\s*\)/m',
            $replacement,
            $content,
            -1,
            $count
        );
        return $count > 0 ? $result : null;
    }

    private function appendSpriteToFile(string $content, string $name, array $rows, array $palette, int $scale, ?int $tileWidth, ?int $tileHeight, ?float $colliderX, ?float $colliderY, ?float $colliderWidth, ?float $colliderHeight, ?string $colliderUnits): string
    {
        $block = '  ' . $this->buildSpriteBlock($name, $rows, $palette, $scale, $tileWidth, $tileHeight, $colliderX, $colliderY, $colliderWidth, $colliderHeight, $colliderUnits) . ",\n";
        return preg_replace('/\};\s*$/', $block . '};', rtrim($content)) . "\n";
    }

    private function formatNumber(float $value): string
    {
        $formatted = rtrim(rtrim(number_format($value, 4, '.', ''), '0'), '.');
        return $formatted === '-0' ? '0' : $formatted;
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

    private function refreshGameDataJs(Game $game): void
    {
        if (!file_exists($game->dataPath())) {
            return;
        }

        $data = json_decode(file_get_contents($game->dataPath()), true);
        $jsDir = dirname($game->dataJsPath());
        if (!is_dir($jsDir)) {
            mkdir($jsDir, 0755, true);
        }
        file_put_contents($game->dataJsPath(), GameDataController::generateDataJsForGame($game, $data));
    }
}
