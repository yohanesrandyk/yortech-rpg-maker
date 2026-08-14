export function createSprite(rows, palette, scale = 2) {
  const sprite = document.createElement("canvas");
  sprite.width = rows[0].length * scale;
  sprite.height = rows.length * scale;
  const ctx = sprite.getContext("2d");

  for (let y = 0; y < rows.length; y += 1) {
    for (let x = 0; x < rows[y].length; x += 1) {
      const key = rows[y][x];
      if (key === ".") {
        continue;
      }
      ctx.fillStyle = palette[key];
      ctx.fillRect(x * scale, y * scale, scale, scale);
    }
  }

  return sprite;
}
