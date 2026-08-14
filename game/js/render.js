import * as THREE from "three";
import { TILE_SIZE, WORLD, TILE_ANIMATIONS, TILE_EDGE_SPRITES } from "./data.js";

// Mutable per-map world dimensions (updated on switchMap)
let worldW = WORLD.width;
let worldH = WORLD.height;
import { getCharacterSprite, sprites, createNpcSprites, WATER_TILE_FRAMES } from "./sprites.js";

const textureCache = new WeakMap();

export const CHAR_FOOT_Y = 16;
const CAMERA_VIEW_HEIGHT = 192;
const MIN_ZOOM = 0.7;
const MAX_ZOOM = 1.8;
const ZOOM_STEP = 0.15;
const WATER_FRAME_RATE = 8;

function getTexture(canvas) {
  if (textureCache.has(canvas)) return textureCache.get(canvas);
  const texture = new THREE.CanvasTexture(canvas);
  texture.generateMipmaps = false;
  texture.magFilter = THREE.NearestFilter;
  texture.minFilter = THREE.NearestFilter;
  texture.colorSpace = THREE.SRGBColorSpace;
  texture.needsUpdate = true;
  textureCache.set(canvas, texture);
  return texture;
}

function createGroundMesh(scene, width, height, color, x, y, z = 0) {
  const mesh = new THREE.Mesh(
    new THREE.PlaneGeometry(width, height),
    new THREE.MeshBasicMaterial({ color })
  );
  mesh.position.set(x + width / 2, -(y + height / 2), z);
  scene.add(mesh);
  return mesh;
}

function createTexturedGroundMesh(scene, canvas, x, y, z = 0) {
  const mesh = new THREE.Mesh(
    new THREE.PlaneGeometry(TILE_SIZE, TILE_SIZE),
    new THREE.MeshBasicMaterial({ map: getTexture(canvas) })
  );
  mesh.position.set(x + TILE_SIZE / 2, -(y + TILE_SIZE / 2), z);
  scene.add(mesh);
  return mesh;
}

function mapTileAt(rows, col, row) {
  if (row < 0 || row >= rows.length) return null;
  if (col < 0 || col >= rows[row].length) return null;
  return rows[row][col];
}

function tileHash(col, row, salt = 0) {
  let value = (col + 1) * 374761393 + (row + 1) * 668265263 + salt * 1442695041;
  value = (value ^ (value >> 13)) * 1274126177;
  return (value ^ (value >> 16)) >>> 0;
}

function drawSpeckles(ctx, col, row, colors, count, alpha = 1) {
  for (let i = 0; i < count; i++) {
    const h = tileHash(col, row, i + 11);
    ctx.fillStyle = colors[h % colors.length];
    ctx.globalAlpha = alpha;
    ctx.fillRect((h >> 4) % TILE_SIZE, (h >> 10) % TILE_SIZE, 1, 1);
  }
  ctx.globalAlpha = 1;
}

function drawGrassSprite(ctx) {
  ctx.drawImage(sprites.grassTile, 0, 0, TILE_SIZE, TILE_SIZE);
}

function waterNeighborMask(rows, col, row) {
  return {
    top: mapTileAt(rows, col, row - 1) === "W",
    right: mapTileAt(rows, col + 1, row) === "W",
    bottom: mapTileAt(rows, col, row + 1) === "W",
    left: mapTileAt(rows, col - 1, row) === "W",
  };
}

function drawRaisedWaterBank(ctx, col, row, rows) {
  const water = waterNeighborMask(rows, col, row);
  if (!water.top && !water.right && !water.bottom && !water.left) return;

  const h = tileHash(col, row, 211);
  if (water.top) {
    ctx.fillStyle = "#80cf48";
    ctx.fillRect(0, 0, TILE_SIZE, 1);
    ctx.fillStyle = "#c98a47";
    ctx.fillRect(1, 1, TILE_SIZE - 2, 2);
    ctx.fillStyle = "#8f5f35";
    ctx.fillRect(2, 3, TILE_SIZE - 4, 1);
    ctx.fillStyle = "#6b482e";
    ctx.fillRect(3 + (h % 8), 2, 3, 1);
  }
  if (water.left) {
    ctx.fillStyle = "#75c943";
    ctx.fillRect(0, 0, 1, TILE_SIZE);
    ctx.fillStyle = "#bc7c3e";
    ctx.fillRect(1, 1, 2, TILE_SIZE - 2);
    ctx.fillStyle = "#78502f";
    ctx.fillRect(3, 2, 1, TILE_SIZE - 4);
    ctx.fillStyle = "#5d3e2a";
    ctx.fillRect(2, 3 + ((h >> 5) % 8), 1, 3);
  }
  if (water.bottom) {
    ctx.fillStyle = "#c48743";
    ctx.fillRect(1, TILE_SIZE - 4, TILE_SIZE - 2, 2);
    ctx.fillStyle = "#765033";
    ctx.fillRect(0, TILE_SIZE - 2, TILE_SIZE, 1);
    ctx.fillStyle = "#4f3827";
    ctx.fillRect(2, TILE_SIZE - 1, TILE_SIZE - 4, 1);
    ctx.fillStyle = "#e0ad62";
    ctx.fillRect(3 + ((h >> 7) % 7), TILE_SIZE - 4, 4, 1);
  }
  if (water.right) {
    ctx.fillStyle = "#bb7b3d";
    ctx.fillRect(TILE_SIZE - 4, 1, 2, TILE_SIZE - 2);
    ctx.fillStyle = "#6f4a30";
    ctx.fillRect(TILE_SIZE - 2, 0, 1, TILE_SIZE);
    ctx.fillStyle = "#4b3526";
    ctx.fillRect(TILE_SIZE - 1, 2, 1, TILE_SIZE - 4);
    ctx.fillStyle = "#dea75c";
    ctx.fillRect(TILE_SIZE - 4, 3 + ((h >> 9) % 7), 1, 4);
  }
}

function drawWaterCliffEdge(ctx, col, row, rows, x0, y0, x1, y1) {
  const topLand = mapTileAt(rows, col, row - 1) !== "W" && mapTileAt(rows, col, row - 1) !== null;
  const rightLand = mapTileAt(rows, col + 1, row) !== "W" && mapTileAt(rows, col + 1, row) !== null;
  const bottomLand = mapTileAt(rows, col, row + 1) !== "W" && mapTileAt(rows, col, row + 1) !== null;
  const leftLand = mapTileAt(rows, col - 1, row) !== "W" && mapTileAt(rows, col - 1, row) !== null;
  const h = tileHash(col, row, 331);

  if (topLand) {
    ctx.fillStyle = "#5eba43";
    ctx.fillRect(1, 0, TILE_SIZE - 2, 1);
    ctx.fillStyle = "#d2a15b";
    ctx.fillRect(2, 1, TILE_SIZE - 4, 1);
    ctx.fillStyle = "#a16d3e";
    ctx.fillRect(1, 2, TILE_SIZE - 2, 2);
    ctx.fillStyle = "#6b472d";
    ctx.fillRect(3, 4, TILE_SIZE - 6, 1);
    ctx.fillStyle = "#e0b76f";
    ctx.fillRect(3 + (h % 7), 1, 3, 1);
    ctx.fillStyle = "#6f5139";
    ctx.fillRect(6 + ((h >> 4) % 5), 3, 2, 1);
  }
  if (leftLand) {
    ctx.fillStyle = "#57ae3d";
    ctx.fillRect(0, 1, 1, TILE_SIZE - 2);
    ctx.fillStyle = "#c78f4c";
    ctx.fillRect(1, 2, 1, TILE_SIZE - 4);
    ctx.fillStyle = "#9b6338";
    ctx.fillRect(2, 1, 2, TILE_SIZE - 2);
    ctx.fillStyle = "#62412c";
    ctx.fillRect(4, 3, 1, TILE_SIZE - 6);
    ctx.fillStyle = "#d9a765";
    ctx.fillRect(1, 4 + ((h >> 4) % 6), 1, 3);
    ctx.fillStyle = "#6c4e36";
    ctx.fillRect(3, 7 + ((h >> 8) % 4), 1, 2);
  }
  if (bottomLand) {
    ctx.fillStyle = "#b5793f";
    ctx.fillRect(2, TILE_SIZE - 5, TILE_SIZE - 4, 1);
    ctx.fillStyle = "#875635";
    ctx.fillRect(1, TILE_SIZE - 4, TILE_SIZE - 2, 2);
    ctx.fillStyle = "#513729";
    ctx.fillRect(0, TILE_SIZE - 2, TILE_SIZE, 2);
    ctx.fillStyle = "#c99153";
    ctx.fillRect(4 + ((h >> 7) % 6), TILE_SIZE - 5, 3, 1);
    ctx.fillStyle = "#3d2d24";
    ctx.fillRect(7 + ((h >> 10) % 5), TILE_SIZE - 2, 2, 1);
  }
  if (rightLand) {
    ctx.fillStyle = "#ad713c";
    ctx.fillRect(TILE_SIZE - 5, 2, 1, TILE_SIZE - 4);
    ctx.fillStyle = "#805232";
    ctx.fillRect(TILE_SIZE - 4, 1, 2, TILE_SIZE - 2);
    ctx.fillStyle = "#4b3527";
    ctx.fillRect(TILE_SIZE - 2, 0, 2, TILE_SIZE);
    ctx.fillStyle = "#c88c4d";
    ctx.fillRect(TILE_SIZE - 5, 5 + ((h >> 9) % 5), 1, 3);
    ctx.fillStyle = "#392a22";
    ctx.fillRect(TILE_SIZE - 2, 8 + ((h >> 12) % 4), 1, 2);
  }

  ctx.fillStyle = "rgba(9, 53, 91, 0.5)";
  if (topLand) ctx.fillRect(x0, y0, x1 - x0, 1);
  if (leftLand) ctx.fillRect(x0, y0, 1, y1 - y0);
  if (bottomLand) ctx.fillRect(x0, y1 - 2, x1 - x0, 2);
  if (rightLand) ctx.fillRect(x1 - 2, y0, 2, y1 - y0);
}

function drawPathTile(ctx, col, row, rows) {
  drawGrassSprite(ctx);

  const top = mapTileAt(rows, col, row - 1) === "P";
  const right = mapTileAt(rows, col + 1, row) === "P";
  const bottom = mapTileAt(rows, col, row + 1) === "P";
  const left = mapTileAt(rows, col - 1, row) === "P";
  const x0 = left ? 0 : 2;
  const y0 = top ? 0 : 2;
  const x1 = right ? TILE_SIZE : TILE_SIZE - 2;
  const y1 = bottom ? TILE_SIZE : TILE_SIZE - 2;

  ctx.fillStyle = "#cdb37a";
  ctx.fillRect(x0, y0, x1 - x0, y1 - y0);
  if (top) ctx.fillRect(x0, 0, x1 - x0, 2);
  if (right) ctx.fillRect(TILE_SIZE - 2, y0, 2, y1 - y0);
  if (bottom) ctx.fillRect(x0, TILE_SIZE - 2, x1 - x0, 2);
  if (left) ctx.fillRect(0, y0, 2, y1 - y0);

  ctx.fillStyle = "rgba(222, 200, 149, 0.7)";
  if (!top) ctx.fillRect(x0 + 2, y0, Math.max(0, x1 - x0 - 4), 1);
  if (!left) ctx.fillRect(x0, y0 + 2, 1, Math.max(0, y1 - y0 - 4));
  ctx.fillStyle = "rgba(122, 91, 56, 0.34)";
  if (!bottom) ctx.fillRect(x0 + 2, y1 - 1, Math.max(0, x1 - x0 - 4), 1);
  if (!right) ctx.fillRect(x1 - 1, y0 + 2, 1, Math.max(0, y1 - y0 - 4));

  if (!top && !left) ctx.clearRect(0, 0, 2, 2);
  if (!top && !right) ctx.clearRect(TILE_SIZE - 2, 0, 2, 2);
  if (!bottom && !left) ctx.clearRect(0, TILE_SIZE - 2, 2, 2);
  if (!bottom && !right) ctx.clearRect(TILE_SIZE - 2, TILE_SIZE - 2, 2, 2);
  if ((!top && !left) || (!top && !right) || (!bottom && !left) || (!bottom && !right)) {
    ctx.globalCompositeOperation = "destination-over";
    drawGrassSprite(ctx);
    ctx.globalCompositeOperation = "source-over";
  }

  ctx.save();
  ctx.beginPath();
  ctx.rect(x0, y0, x1 - x0, y1 - y0);
  ctx.clip();
  drawSpeckles(ctx, col, row, ["#b49462", "#e0c894", "#a98252", "#d7bd86"], 14, 0.95);

  const stoneSeed = tileHash(col, row, 73);
  if (stoneSeed % 3 !== 0) {
    ctx.fillStyle = "rgba(112, 93, 65, 0.22)";
    ctx.fillRect(2 + (stoneSeed % 6), 3 + ((stoneSeed >> 4) % 4), 4, 2);
    ctx.fillRect(9 + ((stoneSeed >> 7) % 3), 10 + ((stoneSeed >> 10) % 3), 3, 2);
  }
  ctx.restore();

  ctx.fillStyle = "rgba(82, 143, 70, 0.55)";
  if (!top) ctx.fillRect(2, 0, TILE_SIZE - 4, 1);
  if (!bottom) ctx.fillRect(2, TILE_SIZE - 1, TILE_SIZE - 4, 1);
  if (!left) ctx.fillRect(0, 2, 1, TILE_SIZE - 4);
  if (!right) ctx.fillRect(TILE_SIZE - 1, 2, 1, TILE_SIZE - 4);

  drawRaisedWaterBank(ctx, col, row, rows);
}

function drawWaterTile(ctx, col, row, rows, frameIndex = 0) {
  ctx.drawImage(WATER_TILE_FRAMES[frameIndex % WATER_TILE_FRAMES.length], 0, 0, TILE_SIZE, TILE_SIZE);
  drawWaterCliffEdge(ctx, col, row, rows, 0, 0, TILE_SIZE, TILE_SIZE);
}

function tileRes(tile) {
  const animCfg = TILE_ANIMATIONS[tile];
  if (animCfg?.frames?.length) {
    const sp = sprites[animCfg.frames[0]];
    if (sp) return Math.max(sp.width, TILE_SIZE);
  }
  const sp = tile === "W" ? WATER_TILE_FRAMES[0] :
             tile === "P" ? sprites.pathTile :
             tile === "F" ? sprites.floorTile :
             sprites.grassTile;
  return sp ? Math.max(sp.width, TILE_SIZE) : TILE_SIZE;
}

const EDGE_DIRS = [
  { key: "top",    dx: 0, dy: -1, angle: 0 },
  { key: "right",  dx: 1, dy:  0, angle: Math.PI / 2 },
  { key: "bottom", dx: 0, dy:  1, angle: Math.PI },
  { key: "left",   dx: -1, dy: 0, angle: -Math.PI / 2 },
];

function drawTileEdges(ctx, tile, col, row, rows) {
  const edgeCfg = TILE_EDGE_SPRITES[tile];
  if (!edgeCfg) return;
  EDGE_DIRS.forEach(({ key, dx, dy, angle }) => {
    const neighbor = mapTileAt(rows, col + dx, row + dy);
    if (neighbor === tile) return;
    const spriteName = edgeCfg[key] ?? edgeCfg.all;
    if (!spriteName) return;
    const sp = sprites[spriteName];
    if (!sp) return;
    const autoRotate = !edgeCfg[key] && edgeCfg.all;
    if (!autoRotate || angle === 0) {
      ctx.drawImage(sp, 0, 0, TILE_SIZE, TILE_SIZE);
    } else {
      ctx.save();
      ctx.translate(TILE_SIZE / 2, TILE_SIZE / 2);
      ctx.rotate(angle);
      ctx.translate(-TILE_SIZE / 2, -TILE_SIZE / 2);
      ctx.drawImage(sp, 0, 0, TILE_SIZE, TILE_SIZE);
      ctx.restore();
    }
  });
}

function createTerrainCanvas(tile, col, row, rows) {
  const res = tileRes(tile);
  const factor = res / TILE_SIZE;
  const canvas = document.createElement("canvas");
  canvas.width = canvas.height = res;
  const ctx = canvas.getContext("2d");
  ctx.imageSmoothingEnabled = false;

  ctx.save();
  ctx.scale(factor, factor);
  const animCfg = TILE_ANIMATIONS[tile];
  if (animCfg?.frames?.length) {
    const sp = sprites[animCfg.frames[0]];
    if (sp) ctx.drawImage(sp, 0, 0, TILE_SIZE, TILE_SIZE);
  } else if (tile === "W") drawWaterTile(ctx, col, row, rows, 0);
  else if (tile === "P") drawPathTile(ctx, col, row, rows);
  else if (tile === "F") ctx.drawImage(sprites.floorTile, 0, 0, TILE_SIZE, TILE_SIZE);
  else {
    ctx.drawImage(sprites.grassTile, 0, 0, TILE_SIZE, TILE_SIZE);
    drawRaisedWaterBank(ctx, col, row, rows);
  }
  drawTileEdges(ctx, tile, col, row, rows);
  ctx.restore();

  return canvas;
}

function createSpriteObject(scene, canvas, width, height) {
  const material = new THREE.SpriteMaterial({
    map: getTexture(canvas),
    transparent: true,
    alphaTest: 0.1,
    depthTest: false,
  });
  const sprite = new THREE.Sprite(material);
  sprite.center.set(0.5, 0);
  sprite.scale.set(width, height, 1);
  scene.add(sprite);
  return sprite;
}

function spriteWorldSize(canvas, fallbackWidth, fallbackHeight = null) {
  const tileWidth = Number(canvas?.tileWidth);
  const tileHeight = Number(canvas?.tileHeight);
  if (Number.isFinite(tileWidth) && tileWidth > 0 && Number.isFinite(tileHeight) && tileHeight > 0) {
    return {
      width: tileWidth * TILE_SIZE,
      height: tileHeight * TILE_SIZE,
    };
  }

  const width = fallbackWidth ?? canvas?.width ?? TILE_SIZE;
  if (fallbackHeight !== null && fallbackHeight !== undefined) {
    return { width, height: fallbackHeight };
  }

  const sw = Math.max(1, canvas?.width ?? TILE_SIZE);
  const sh = Math.max(1, canvas?.height ?? TILE_SIZE);
  return {
    width,
    height: Math.round(width * sh / sw),
  };
}

function updateSpriteFrame(sprite, canvas) {
  const texture = getTexture(canvas);
  if (sprite.material.map !== texture) {
    sprite.material.map = texture;
    sprite.material.needsUpdate = true;
  }
}

function normalizeFrameNames(value) {
  if (Array.isArray(value)) {
    return value
      .map(name => String(name || "").trim())
      .filter(Boolean);
  }
  if (typeof value === "string") {
    return value
      .split(",")
      .map(name => name.trim())
      .filter(Boolean);
  }
  return [];
}

function getSpriteFrames(frameNames, fallbackCanvas) {
  const frames = normalizeFrameNames(frameNames)
    .map(name => sprites[name])
    .filter(frame => frame && typeof frame.getContext === "function");
  return frames.length ? frames : [fallbackCanvas];
}

function getAnimatedFrame(frames, frameDuration, timeSeconds) {
  if (!frames.length) return null;
  if (frames.length === 1) return frames[0];
  const durationMs = Math.max(80, Number(frameDuration) || 220);
  const index = Math.floor((timeSeconds * 1000) / durationMs) % frames.length;
  return frames[index];
}

function setEntityPlacement(sprite, x, footY, width, height, depthBias = 0) {
  sprite.scale.set(width, height, 1);
  sprite.position.set(x + width / 2, -footY, depthBias);
  sprite.renderOrder = Math.floor(footY * 10) + depthBias;
}

const CHAR_W = TILE_SIZE;
function charDims(canvas) {
  return { w: CHAR_W, h: Math.round(CHAR_W * canvas.height / canvas.width) };
}

function createCamera() {
  const camera = new THREE.OrthographicCamera(-100, 100, 100, -100, 0.1, 1000);
  camera.position.set(worldW / 2, -worldH / 2, 100);
  camera.lookAt(worldW / 2, -worldH / 2, 0);
  return camera;
}

function resizeRenderer(renderer, camera, zoomLevel) {
  const canvas = renderer.domElement;
  const dpr = Math.min(window.devicePixelRatio || 1, 2);
  const width = Math.max(1, Math.floor(canvas.clientWidth * dpr));
  const height = Math.max(1, Math.floor(canvas.clientHeight * dpr));

  if (canvas.width !== width || canvas.height !== height) {
    renderer.setPixelRatio(dpr);
    renderer.setSize(canvas.clientWidth, canvas.clientHeight, false);
  }

  const aspect = Math.max(canvas.clientWidth, 1) / Math.max(canvas.clientHeight, 1);
  const visibleHeight = Math.min(CAMERA_VIEW_HEIGHT / zoomLevel, worldH);
  const visibleWidth = Math.min(visibleHeight * aspect, worldW);

  camera.left = -visibleWidth / 2;
  camera.right = visibleWidth / 2;
  camera.top = visibleHeight / 2;
  camera.bottom = -visibleHeight / 2;
  camera.updateProjectionMatrix();

  return { visibleWidth, visibleHeight };
}

function clampCameraToWorld(camera, viewport, targetX, targetY) {
  const halfW = viewport.visibleWidth / 2;
  const halfH = viewport.visibleHeight / 2;
  const minX = halfW, maxX = worldW - halfW;
  const minY = halfH, maxY = worldH - halfH;
  const clampedX = minX <= maxX ? Math.min(Math.max(targetX, minX), maxX) : worldW / 2;
  const clampedY = minY <= maxY ? Math.min(Math.max(targetY, minY), maxY) : worldH / 2;
  camera.position.set(clampedX, -clampedY, 100);
}

function screenToWorld(canvas, camera, clientX, clientY) {
  const rect = canvas.getBoundingClientRect();
  if (rect.width <= 0 || rect.height <= 0) return null;
  const localX = clientX - rect.left;
  const localY = clientY - rect.top;
  if (localX < 0 || localY < 0 || localX > rect.width || localY > rect.height) return null;
  const worldX = camera.position.x + ((localX / rect.width) - 0.5) * (camera.right - camera.left);
  const worldY = -camera.position.y + ((localY / rect.height) - 0.5) * (camera.top - camera.bottom);
  return {
    x: Math.max(0, Math.min(worldX, worldW)),
    y: Math.max(0, Math.min(worldY, worldH)),
  };
}

function disposeObj(obj) {
  obj.geometry?.dispose();
  if (obj.material) {
    // Do NOT dispose textures from the shared textureCache — they may be reused
    obj.material.dispose();
  }
}

export function createThreeFarmRenderer(canvas) {
  const renderer = new THREE.WebGLRenderer({ canvas, antialias: false, alpha: false });
  renderer.setClearColor(0xe9dfca, 1);
  renderer.sortObjects = true;

  const scene = new THREE.Scene();
  const camera = createCamera();
  let zoomLevel = 1;

  // Per-map scene objects (rebuilt on switchMap)
  let groundMeshes = [];
  let animatedWaterTiles = [];
  let lastWaterFrame = -1;
  let animatedTiles  = [];   // generic: { canvas, factor, tileChar }
  let animLastFrames = {};   // tileChar -> last frame index drawn
  let propSprites  = [];
  let npcObjects   = [];
  let activeNpcSprites = [];
  let activeNpcs   = [];

  // Persistent across maps
  const playerSprite = createSpriteObject(scene, sprites.player.downA, CHAR_W, CHAR_W);
  const promptSprite = createSpriteObject(scene, sprites.prompt, 8, 8);
  promptSprite.visible = false;

  function clearMapObjects() {
    groundMeshes.forEach(obj => {
      scene.remove(obj);
      disposeObj(obj);
    });
    propSprites.forEach(entry => {
      scene.remove(entry.sprite);
      disposeObj(entry.sprite);
    });
    npcObjects.forEach(obj => {
      scene.remove(obj);
      disposeObj(obj);
    });
    groundMeshes = [];
    animatedWaterTiles = [];
    lastWaterFrame = -1;
    animatedTiles  = [];
    animLastFrames = {};
    propSprites  = [];
    npcObjects   = [];
    activeNpcSprites = [];
    activeNpcs   = [];
  }

  function buildScene(mapData) {
    clearMapObjects();
    activeNpcs = mapData.npcs ?? [];

    const tileRows = mapData.tiles ?? [];
    const mapCols = mapData.cols ?? (tileRows[0]?.length ?? 40);
    const mapRows = mapData.rows ?? (tileRows.length || 24);
    worldW = mapCols * TILE_SIZE;
    worldH = mapRows * TILE_SIZE;

    // Ground tiles
    tileRows.forEach((row, rowIdx) => {
      for (let col = 0; col < row.length; col++) {
        const tile = row[col];
        const x = col * TILE_SIZE;
        const y = rowIdx * TILE_SIZE;
        const terrainCanvas = createTerrainCanvas(tile, col, rowIdx, tileRows);
        const mesh = createTexturedGroundMesh(scene, terrainCanvas, x, y, 0);
        groundMeshes.push(mesh);

        if (TILE_ANIMATIONS[tile]?.frames?.length) {
          animatedTiles.push({ canvas: terrainCanvas, factor: terrainCanvas.width / TILE_SIZE, tileChar: tile });
        } else if (tile === "W") {
          animatedWaterTiles.push({ canvas: terrainCanvas, col, row: rowIdx, rows: tileRows, factor: terrainCanvas.width / TILE_SIZE });
        }

      }
    });

    // Buildings
    (mapData.buildings ?? []).forEach(b => {
      const canvasSprite =
        b.type === "barn" ? sprites.barn :
        b.type === "cottage" ? sprites.cottage :
        b.type === "shop" ? sprites.shop :
        b.type === "tower" ? sprites.tower :
        b.type === "windmill" ? sprites.windmill :
        sprites.farmhouse;
      const frames = getSpriteFrames(b.spriteFrames, canvasSprite);
      const size = spriteWorldSize(frames[0], b.width, b.height);
      const renderW = size.width;
      const renderH = size.height;
      const sp = createSpriteObject(scene, frames[0], renderW, renderH);
      setEntityPlacement(sp, b.x, b.y + size.height, renderW, renderH, -2);
      propSprites.push({ sprite: sp, frames, frameDuration: b.frameDuration });
    });

    // Objects (trees + decor unified; back-compat with old separate arrays)
    const mapObjects = mapData.objects ?? [
      ...(mapData.propTrees ?? mapData.prop_trees ?? []).map(t => ({ ...t, kind: t.kind ?? t.variant ?? "oak" })),
      ...(mapData.decorPatches ?? mapData.decor_patches ?? []),
    ];
    mapObjects.forEach(obj => {
      const spriteKey = obj.kind === "oak" ? "treeOak" : obj.kind === "pine" ? "treePine" : obj.kind;
      const spriteCanvas = sprites[spriteKey] ?? sprites.log;
      const frames = getSpriteFrames(obj.spriteFrames, spriteCanvas);
      const size = spriteWorldSize(frames[0], obj.width);
      const renderW = size.width;
      const renderH = size.height;
      const sp = createSpriteObject(scene, frames[0], renderW, renderH);
      setEntityPlacement(sp, obj.x, obj.y, renderW, renderH, -1);
      propSprites.push({ sprite: sp, frames, frameDuration: obj.frameDuration });
    });

    // NPC sprites
    activeNpcSprites = createNpcSprites(activeNpcs);
    npcObjects = activeNpcs.map((npc, i) =>
      createSpriteObject(scene, activeNpcSprites[i].walk.downA, CHAR_W, CHAR_W)
    );
  }

  function renderFrame(game, nearestNpcIndex) {
    const viewport = resizeRenderer(renderer, camera, zoomLevel);
    clampCameraToWorld(
      camera, viewport,
      game.player.x + game.player.width / 2,
      game.player.y + game.player.height / 2
    );

    const waterFrame = Math.floor(game.time * WATER_FRAME_RATE);
    if (animatedWaterTiles.length && waterFrame !== lastWaterFrame) {
      animatedWaterTiles.forEach(tile => {
        const ctx = tile.canvas.getContext("2d");
        ctx.imageSmoothingEnabled = false;
        ctx.clearRect(0, 0, tile.canvas.width, tile.canvas.height);
        ctx.save();
        ctx.scale(tile.factor, tile.factor);
        drawWaterTile(ctx, tile.col, tile.row, tile.rows, waterFrame);
        ctx.restore();
        getTexture(tile.canvas).needsUpdate = true;
      });
      lastWaterFrame = waterFrame;
    }

    // Generic tile animations
    Object.entries(TILE_ANIMATIONS).forEach(([tileChar, config]) => {
      if (!config.frames?.length) return;
      const fps = config.fps || 4;
      const frameIdx = Math.floor(game.time * fps) % config.frames.length;
      if (frameIdx === animLastFrames[tileChar]) return;
      animLastFrames[tileChar] = frameIdx;
      const spriteCanvas = sprites[config.frames[frameIdx]];
      if (!spriteCanvas) return;
      animatedTiles.filter(t => t.tileChar === tileChar).forEach(t => {
        const tCtx = t.canvas.getContext("2d");
        tCtx.clearRect(0, 0, t.canvas.width, t.canvas.height);
        tCtx.save();
        tCtx.scale(t.factor, t.factor);
        tCtx.drawImage(spriteCanvas, 0, 0, TILE_SIZE, TILE_SIZE);
        tCtx.restore();
        getTexture(t.canvas).needsUpdate = true;
      });
    });


    propSprites.forEach(entry => {
      const frame = getAnimatedFrame(entry.frames, entry.frameDuration, game.time);
      if (frame) updateSpriteFrame(entry.sprite, frame);
    });

    activeNpcs.forEach((npc, index) => {
      const sprite = getCharacterSprite(activeNpcSprites[index].walk, npc.facing, game.npcFrame, npc.isMoving);
      updateSpriteFrame(npcObjects[index], sprite);
      const { w: nw, h: nh } = charDims(sprite);
      setEntityPlacement(npcObjects[index], npc.x, npc.y + CHAR_FOOT_Y, nw, nh);
    });

    const playerFrame = getCharacterSprite(sprites.player, game.player.facing, game.player.frame, game.player.moving);
    updateSpriteFrame(playerSprite, playerFrame);
    const { w: pw, h: ph } = charDims(playerFrame);
    setEntityPlacement(playerSprite, game.player.x, game.player.y + CHAR_FOOT_Y, pw, ph);

    if (!game.dialog.active && nearestNpcIndex >= 0) {
      const npc = activeNpcs[nearestNpcIndex];
      promptSprite.visible = true;
      updateSpriteFrame(promptSprite, sprites.prompt);
      setEntityPlacement(promptSprite, npc.x + 4, npc.y - 2, 8, 8, 999);
      promptSprite.material.rotation = Math.sin(game.time * 4) * 0.08;
    } else {
      promptSprite.visible = false;
    }

    renderer.render(scene, camera);
  }

  return {
    render: renderFrame,
    resize: () => resizeRenderer(renderer, camera, zoomLevel),
    switchMap: (mapData) => buildScene(mapData),
    screenToWorld: (clientX, clientY) => screenToWorld(canvas, camera, clientX, clientY),
    zoomIn: () => {
      zoomLevel = Math.min(MAX_ZOOM, Number((zoomLevel + ZOOM_STEP).toFixed(2)));
      return zoomLevel;
    },
    zoomOut: () => {
      zoomLevel = Math.max(MIN_ZOOM, Number((zoomLevel - ZOOM_STEP).toFixed(2)));
      return zoomLevel;
    },
    getZoom: () => zoomLevel,
  };
}
