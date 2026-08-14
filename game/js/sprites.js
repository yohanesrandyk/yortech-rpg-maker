import { buildingSprites } from "./sprites/buildings.js";
import { createNpcSprites, makeCharacterSprites } from "./sprites/characters.js";
import { natureSprites } from "./sprites/nature.js";
import { propSprites } from "./sprites/props.js";
import { tileSprites } from "./sprites/tiles.js";

export const sprites = {
  player: makeCharacterSprites({ hair: "#1d3955", body: "#3f8fd0", accent: "#f4d66f" }),
  ...buildingSprites,
  ...natureSprites,
  ...propSprites,
  ...tileSprites,
};

export const WATER_TILE_FRAMES = [
  tileSprites.waterTileA,
  tileSprites.waterTileB,
  tileSprites.waterTileC,
  tileSprites.waterTileD,
];

export { createNpcSprites };

const flipCache = new WeakMap();

function hFlip(canvas) {
  if (flipCache.has(canvas)) return flipCache.get(canvas);
  const flipped = document.createElement("canvas");
  flipped.width = canvas.width;
  flipped.height = canvas.height;
  const ctx = flipped.getContext("2d");
  ctx.translate(canvas.width, 0);
  ctx.scale(-1, 1);
  ctx.drawImage(canvas, 0, 0);
  flipCache.set(canvas, flipped);
  return flipped;
}

export function getCharacterSprite(spriteSet, facing, frame, moving) {
  if (!moving) {
    if (facing === "up") return spriteSet.upA;
    if (facing === "left") return hFlip(spriteSet.sideA);
    if (facing === "right") return spriteSet.sideA;
    return spriteSet.downA;
  }
  if (facing === "up") {
    if (frame === 2) return spriteSet.upC ?? spriteSet.upB;
    if (frame === 1) return spriteSet.upB;
    return spriteSet.upA;
  }
  if (facing === "left" || facing === "right") {
    const raw = frame === 2 ? (spriteSet.sideC ?? spriteSet.sideB) : frame === 1 ? spriteSet.sideB : spriteSet.sideA;
    return facing === "left" ? hFlip(raw) : raw;
  }
  if (frame === 2) return spriteSet.downC ?? spriteSet.downB;
  if (frame === 1) return spriteSet.downB;
  return spriteSet.downA;
}
