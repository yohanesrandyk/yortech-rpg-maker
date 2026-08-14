export function createSprite(rows, palette, scale = 2, meta = {}) {
  let spriteScale = scale;
  let spriteMeta = meta;

  if (scale && typeof scale === "object") {
    spriteMeta = scale;
    spriteScale = Number(scale.scale ?? 2);
  }

  const sprite = document.createElement("canvas");
  sprite.width = rows[0].length * spriteScale;
  sprite.height = rows.length * spriteScale;
  const ctx = sprite.getContext("2d");

  for (let y = 0; y < rows.length; y += 1) {
    for (let x = 0; x < rows[y].length; x += 1) {
      const key = rows[y][x];
      if (key === ".") {
        continue;
      }
      ctx.fillStyle = palette[key];
      ctx.fillRect(x * spriteScale, y * spriteScale, spriteScale, spriteScale);
    }
  }

  sprite.spriteScale = spriteScale;
  sprite.tileWidth = Number.isFinite(Number(spriteMeta?.tileWidth)) ? Number(spriteMeta.tileWidth) : null;
  sprite.tileHeight = Number.isFinite(Number(spriteMeta?.tileHeight)) ? Number(spriteMeta.tileHeight) : null;

  return sprite;
}
