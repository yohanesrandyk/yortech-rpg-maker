<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Game extends Model
{
    use HasUuids;

    protected $fillable = ['name', 'description'];

    /** Base directory for all per-game files in Laravel storage */
    public function storageDir(): string
    {
        return storage_path("app/games/{$this->id}");
    }

    /** JSON file used by the admin to persist map/NPC/building data */
    public function dataPath(): string
    {
        return $this->storageDir() . '/game-data.json';
    }

    /** Generated data.js served to the browser game engine */
    public function dataJsPath(): string
    {
        return $this->storageDir() . '/js/data.js';
    }

    /** Directory holding per-game sprite JS files */
    public function spritesDir(): string
    {
        return $this->storageDir() . '/js/sprites/';
    }
}
