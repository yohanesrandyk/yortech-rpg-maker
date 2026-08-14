import { advanceDialog, getNearestNpc, startDialog } from "./dialogue.js";
import {
  ITEM_DEFS,
  MAPS,
  QUEST_DEFS,
  SAVE_VERSION,
  STARTING_FLAGS,
  STARTING_INVENTORY,
  START_MAP,
  START_X,
  START_Y,
  TILE_SIZE,
  isBlockedTile,
} from "./data.js";
import {
  activeQuestEntries,
  addRewards,
  applyDialogueEffects,
  createCatalog,
  createDefaultSave,
  detectGameId,
  inventoryEntries,
  loadSave,
  saveSave,
} from "./progression.js";
import { createThreeFarmRenderer, CHAR_FOOT_Y } from "./render.js";

const canvas = document.getElementById("gameCanvas");
const overlay = document.getElementById("overlay");
const overlayTag = overlay.querySelector(".overlay-tag");
const overlayTitle = document.getElementById("overlayTitle");
const overlayText = document.getElementById("overlayText");
const interactionHint = document.getElementById("interactionHint");
const worldBadge = document.getElementById("worldBadge");
const dialogBox = document.getElementById("dialogBox");
const dialogName = document.getElementById("dialogName");
const dialogRole = document.getElementById("dialogRole");
const dialogText = document.getElementById("dialogText");
const dialogPortrait = document.getElementById("dialogPortrait");
const scoreEl = document.getElementById("score");
const bestEl = document.getElementById("best");
const inventoryList = document.getElementById("inventoryList");
const questList = document.getElementById("questList");
const saveStateEl = document.getElementById("saveState");
const eventFeed = document.getElementById("eventFeed");
const zoomInBtn = document.getElementById("zoomInBtn");
const zoomOutBtn = document.getElementById("zoomOutBtn");
const zoomLevelEl = document.getElementById("zoomLevel");

const portraitCtx = dialogPortrait.getContext("2d");
const gameId = detectGameId();
const catalog = createCatalog(ITEM_DEFS, QUEST_DEFS);
const bestKey = `farm-talk-best:${gameId}`;

const defaultSave = createDefaultSave({
  saveVersion: SAVE_VERSION,
  startMap: START_MAP,
  startX: START_X,
  startY: START_Y,
  startingInventory: STARTING_INVENTORY,
  startingFlags: STARTING_FLAGS,
});
const save = loadSave(gameId, defaultSave);
save.best = Math.max(Number(localStorage.getItem(bestKey) || 0), Number(save.best || 0));

let activeMapId = MAPS[save.mapId] ? save.mapId : START_MAP;
let activeMap = MAPS[activeMapId];
let activeNpcs = activeMap.npcs ?? [];
let activeObstacles = activeMap.obstacles ?? [];
let activeTiles = activeMap.tiles ?? [];
let warpCooldown = 0;
let progressDirty = false;
let saveIndicatorTimer = 0;
let autosaveTimer = 0;

function initNpcAi(npcs) {
  npcs.forEach(npc => {
    npc.targetX = npc.x;
    npc.targetY = npc.y;
    npc.waitTimer = 0.4 + Math.random() * 1.4;
    npc.isMoving = false;
  });
}

initNpcAi(activeNpcs);

const farmRenderer = createThreeFarmRenderer(canvas);
farmRenderer.switchMap(activeMap);

function syncZoomLabel() {
  zoomLevelEl.textContent = `${Math.round(farmRenderer.getZoom() * 100)}%`;
}

const game = {
  state: "explore",
  time: 0,
  lastTime: 0,
  talks: Number(save.talks || 0),
  best: Number(save.best || 0),
  npcFrame: 0,
  npcFrameIndex: 0,
  npcFrameTimer: 0,
  nearestNpcIndex: -1,
  keys: { left: false, right: false, up: false, down: false },
  interactionPressed: false,
  advancePressed: false,
  clickTarget: null,
  clickPath: [],
  introDismissed: false,
  save,
  player: {
    x: Number(save.player?.x ?? START_X),
    y: Number(save.player?.y ?? START_Y),
    width: 12,
    height: 14,
    speed: 50,
    facing: "down",
    frame: 0,
    frameIndex: 0,
    frameTimer: 0,
    moving: false,
  },
  dialog: {
    active: false,
    npcIndex: -1,
    lineIndex: 0,
    node: null,
  },
};

const WALK_FRAME_SEQUENCE = [1, 0, 2, 0];
const PLAYER_WALK_STRIDE = 10; // pixels of movement per frame advance
const NPC_WALK_FRAME_DURATION = 0.34;

bestEl.textContent = String(game.best);
scoreEl.textContent = String(game.talks);
overlayTag.textContent = "Quest And Save Ready";
overlayTitle.textContent = "Build Progress Into Your World";
overlayText.textContent = "Move with tap or WASD. Press E to talk. Progress now saves, quests can begin or finish, and rewards can add items to your inventory.";
worldBadge.textContent = activeMap.name ?? "World";
saveStateEl.textContent = "Progress Loaded";

function queueFeed(message) {
  const line = document.createElement("div");
  line.className = "event-line";
  line.textContent = message;
  eventFeed.prepend(line);
  while (eventFeed.childElementCount > 4) {
    eventFeed.lastElementChild?.remove();
  }
}

function markProgressDirty(status = "Progress Updated") {
  progressDirty = true;
  saveIndicatorTimer = 1.8;
  saveStateEl.textContent = status;
}

function persistProgress(status = "Progress Saved") {
  save.mapId = activeMapId;
  save.player = { x: game.player.x, y: game.player.y };
  save.talks = game.talks;
  save.best = game.best;
  saveSave(gameId, save);
  localStorage.setItem(bestKey, String(game.best));
  progressDirty = false;
  saveIndicatorTimer = 1.8;
  saveStateEl.textContent = status;
}

function switchActiveMap(mapId, toX, toY) {
  const dest = MAPS[mapId];
  if (!dest) return;

  activeMapId = mapId;
  activeMap = dest;
  activeNpcs = dest.npcs ?? [];
  activeObstacles = dest.obstacles ?? [];
  activeTiles = dest.tiles ?? [];

  initNpcAi(activeNpcs);

  game.player.x = toX;
  game.player.y = toY;
  game.dialog.active = false;
  game.dialog.npcIndex = -1;
  game.dialog.lineIndex = 0;
  game.dialog.node = null;
  game.state = "explore";
  clearClickTarget();

  farmRenderer.switchMap(activeMap);
  worldBadge.textContent = activeMap.name ?? "Map";
  warpCooldown = 1.0;
  markProgressDirty("Map Changed");
}

function checkWarps() {
  if (warpCooldown > 0 || !activeMap.warps?.length) return;
  const px = Math.floor((game.player.x + game.player.width / 2) / TILE_SIZE);
  const py = Math.floor((game.player.y + game.player.height / 2) / TILE_SIZE);
  const warp = activeMap.warps.find(w => w.fromTileX === px && w.fromTileY === py);
  if (warp && MAPS[warp.toMap]) {
    const toX = warp.toTileX * TILE_SIZE + 2;
    const toY = warp.toTileY * TILE_SIZE + 2;
    switchActiveMap(warp.toMap, toX, toY);
  }
}

function getTileAtPixel(x, y) {
  const col = Math.floor(x / TILE_SIZE);
  const row = Math.floor(y / TILE_SIZE);
  if (row < 0 || row >= activeTiles.length || col < 0 || col >= (activeTiles[0]?.length ?? 0)) return "W";
  return activeTiles[row][col];
}

function rectsIntersect(a, b) {
  return a.x < b.x + b.width && a.x + a.width > b.x &&
    a.y < b.y + b.height && a.y + a.height > b.y;
}

function collidesWithObstacle(x, y, width, height) {
  const rect = { x, y, width, height };
  return activeObstacles.some(obstacle => rectsIntersect(rect, obstacle));
}

function isWalkable(x, y, width, height) {
  const corners = [[x, y], [x + width, y], [x, y + height], [x + width, y + height]];
  if (corners.some(([px, py]) => isBlockedTile(getTileAtPixel(px, py)))) return false;
  return !collidesWithObstacle(x, y, width, height);
}

function getCharacterCollisionBox(x, y, width, height) {
  const hitboxHeight = Math.max(1, height / 2);
  return {
    x,
    y: y + height - hitboxHeight,
    width,
    height: hitboxHeight,
  };
}

function isCharacterWalkable(x, y, width, height) {
  const hitbox = getCharacterCollisionBox(x, y, width, height);
  return isWalkable(hitbox.x, hitbox.y, hitbox.width, hitbox.height);
}

function tileKey(col, row) { return `${col},${row}`; }

function getTileCenter(col, row) {
  return { x: col * TILE_SIZE + TILE_SIZE / 2, y: row * TILE_SIZE + TILE_SIZE / 2 };
}

function getMapDims() {
  return { rows: activeTiles.length, cols: activeTiles[0]?.length ?? 40 };
}

function getNearestTileForRect(x, y, width, height) {
  const { cols, rows } = getMapDims();
  return {
    col: Math.max(0, Math.min(cols - 1, Math.floor((x + width / 2) / TILE_SIZE))),
    row: Math.max(0, Math.min(rows - 1, Math.floor((y + height / 2) / TILE_SIZE))),
  };
}

function isTileWalkable(col, row, width, height) {
  const { cols, rows } = getMapDims();
  if (col < 0 || row < 0 || col >= cols || row >= rows) return false;
  const center = getTileCenter(col, row);
  return isCharacterWalkable(center.x - width / 2, center.y - height / 2, width, height);
}

function findReachableTileNear(col, row, width, height, maxRadius = 3) {
  if (isTileWalkable(col, row, width, height)) return { col, row };
  for (let radius = 1; radius <= maxRadius; radius++) {
    for (let dy = -radius; dy <= radius; dy++) {
      for (let dx = -radius; dx <= radius; dx++) {
        if (Math.abs(dx) !== radius && Math.abs(dy) !== radius) continue;
        if (isTileWalkable(col + dx, row + dy, width, height)) return { col: col + dx, row: row + dy };
      }
    }
  }
  return null;
}

function buildPath(start, goal, width, height) {
  if (!start || !goal) return [];
  const queue = [start];
  const cameFrom = new Map();
  const visited = new Set([tileKey(start.col, start.row)]);
  const dirs = [{ col: 1, row: 0 }, { col: -1, row: 0 }, { col: 0, row: 1 }, { col: 0, row: -1 }];

  while (queue.length > 0) {
    const current = queue.shift();
    if (current.col === goal.col && current.row === goal.row) {
      const path = [];
      let cursor = tileKey(goal.col, goal.row);
      while (cursor !== tileKey(start.col, start.row)) {
        const [col, row] = cursor.split(",").map(Number);
        path.push({ col, row });
        cursor = cameFrom.get(cursor);
        if (!cursor) return [];
      }
      return path.reverse();
    }
    for (const d of dirs) {
      const nc = current.col + d.col;
      const nr = current.row + d.row;
      const key = tileKey(nc, nr);
      if (visited.has(key) || !isTileWalkable(nc, nr, width, height)) continue;
      visited.add(key);
      cameFrom.set(key, tileKey(current.col, current.row));
      queue.push({ col: nc, row: nr });
    }
  }
  return [];
}

function setPathToWorldTarget(worldX, worldY) {
  const startTile = getNearestTileForRect(game.player.x, game.player.y, game.player.width, game.player.height);
  // Offset worldY so tile is picked relative to the sprite foot, not the collision center.
  // foot = player.y + CHAR_FOOT_Y; collision center = player.y + height/2
  // → foot-to-center delta = CHAR_FOOT_Y - height/2
  const footDelta = CHAR_FOOT_Y - game.player.height / 2;
  const goalTile = findReachableTileNear(
    Math.floor(worldX / TILE_SIZE),
    Math.floor((worldY - footDelta) / TILE_SIZE),
    game.player.width,
    game.player.height,
    4
  );
  if (!goalTile) { clearClickTarget(); return; }
  const pathTiles = buildPath(startTile, goalTile, game.player.width, game.player.height);
  if (pathTiles.length === 0 && (startTile.col !== goalTile.col || startTile.row !== goalTile.row)) {
    clearClickTarget();
    return;
  }
  game.clickPath = pathTiles.map(({ col, row }) => getTileCenter(col, row));
  game.clickTarget = getTileCenter(goalTile.col, goalTile.row);
}

function clearClickTarget() {
  game.clickTarget = null;
  game.clickPath = [];
}

function hideOverlay() {
  if (game.introDismissed) return;
  game.introDismissed = true;
  overlay.classList.add("hidden");
}

function updatePortrait() {
  portraitCtx.clearRect(0, 0, dialogPortrait.width, dialogPortrait.height);
  const colors = activeNpcs[game.dialog.npcIndex]?.portrait ?? { hair: "#5a4f44", body: "#84a59d", accent: "#f6bd60" };
  portraitCtx.fillStyle = colors.hair;
  portraitCtx.fillRect(6, 4, 18, 7);
  portraitCtx.fillStyle = colors.body;
  portraitCtx.fillRect(7, 12, 16, 10);
  portraitCtx.fillStyle = colors.accent;
  portraitCtx.fillRect(10, 18, 10, 6);
  portraitCtx.fillStyle = "#f5e7ce";
  portraitCtx.fillRect(9, 8, 12, 8);
}

function syncProgressPanels() {
  const inventory = inventoryEntries(save, catalog.itemDefs);
  inventoryList.innerHTML = inventory.length
    ? inventory.slice(0, 6).map(item => `<li><strong>${item.name}</strong><span>x${item.qty}</span></li>`).join("")
    : '<li class="empty">No items yet</li>';

  const quests = activeQuestEntries(save, catalog.questDefs);
  questList.innerHTML = quests.length
    ? quests.slice(0, 4).map(quest => `<li><strong>${quest.title}</strong><span>${quest.description || "In progress"}</span></li>`).join("")
    : '<li class="empty">No active quests</li>';
}

function syncUi() {
  worldBadge.textContent = activeMap.name ?? "World";
  syncProgressPanels();

  if (game.dialog.active) {
    const npc = activeNpcs[game.dialog.npcIndex];
    dialogRole.textContent = npc.role;
    dialogName.textContent = npc.name;
    dialogText.textContent = game.dialog.node?.lines?.[game.dialog.lineIndex] ?? "...";
    updatePortrait();
    dialogBox.classList.remove("hidden");
    interactionHint.classList.add("hidden");
    return;
  }

  dialogBox.classList.add("hidden");

  if (game.nearestNpcIndex >= 0) {
    const npc = activeNpcs[game.nearestNpcIndex];
    interactionHint.textContent = `E Talk  ${npc.name} - ${npc.role}`;
    interactionHint.classList.remove("hidden");
  } else if (game.clickTarget) {
    interactionHint.textContent = "Walking...";
    interactionHint.classList.remove("hidden");
  } else {
    interactionHint.classList.add("hidden");
  }
}

function updateFacingFromVector(actor, dx, dy) {
  if (Math.abs(dx) > Math.abs(dy)) actor.facing = dx < 0 ? "left" : "right";
  else if (Math.abs(dy) > 0.001) actor.facing = dy < 0 ? "up" : "down";
}

function updatePlayer(delta) {
  const player = game.player;
  let moveX = 0;
  let moveY = 0;
  const usingKeyboard = game.keys.left || game.keys.right || game.keys.up || game.keys.down;
  const prevX = player.x;
  const prevY = player.y;

  if (usingKeyboard) {
    clearClickTarget();
    if (game.keys.left) { moveX -= 1; player.facing = "left"; }
    if (game.keys.right) { moveX += 1; player.facing = "right"; }
    if (game.keys.up) { moveY -= 1; player.facing = "up"; }
    if (game.keys.down) { moveY += 1; player.facing = "down"; }
  } else if (game.clickPath.length > 0) {
    let waypoint = game.clickPath[0];
    let dx = (waypoint.x - player.width / 2) - player.x;
    let dy = (waypoint.y - player.height / 2) - player.y;
    let distance = Math.hypot(dx, dy);

    // Continue into the next path tile without an idle frame resetting the walk cycle.
    while (distance <= 2 && game.clickPath.length > 0) {
      game.clickPath.shift();
      if (game.clickPath.length === 0) {
        clearClickTarget();
        break;
      }
      waypoint = game.clickPath[0];
      dx = (waypoint.x - player.width / 2) - player.x;
      dy = (waypoint.y - player.height / 2) - player.y;
      distance = Math.hypot(dx, dy);
    }

    if (game.clickPath.length > 0 && distance > 0) {
      moveX = dx / distance;
      moveY = dy / distance;
      updateFacingFromVector(player, dx, dy);
    }
  }

  const wasMoving = player.moving;
  player.moving = moveX !== 0 || moveY !== 0;
  if (moveX !== 0 && moveY !== 0) { moveX *= Math.SQRT1_2; moveY *= Math.SQRT1_2; }

  const nextX = player.x + moveX * player.speed * delta;
  if (isCharacterWalkable(nextX, player.y, player.width, player.height)) player.x = nextX;
  else if (game.clickTarget) clearClickTarget();

  const nextY = player.y + moveY * player.speed * delta;
  if (isCharacterWalkable(player.x, nextY, player.width, player.height)) player.y = nextY;
  else if (game.clickTarget) clearClickTarget();

  if (Math.abs(player.x - prevX) > 0.1 || Math.abs(player.y - prevY) > 0.1) {
    markProgressDirty("Progress Updated");
  }

  const distanceMoved = Math.hypot(player.x - prevX, player.y - prevY);
  if (player.moving) {
    if (!wasMoving) {
      player.frameIndex = 0;
      player.frame = WALK_FRAME_SEQUENCE[player.frameIndex];
      player.frameTimer = 0;
    }
    player.frameTimer += distanceMoved;
    if (player.frameTimer >= PLAYER_WALK_STRIDE) {
      player.frameIndex = (player.frameIndex + 1) % WALK_FRAME_SEQUENCE.length;
      player.frame = WALK_FRAME_SEQUENCE[player.frameIndex];
      player.frameTimer -= PLAYER_WALK_STRIDE;
    }
  } else {
    player.frameIndex = 0;
    player.frame = 0;
    player.frameTimer = 0;
  }

  game.npcFrameTimer += delta;
  if (game.npcFrameTimer >= NPC_WALK_FRAME_DURATION) {
    game.npcFrameIndex = (game.npcFrameIndex + 1) % WALK_FRAME_SEQUENCE.length;
    game.npcFrame = WALK_FRAME_SEQUENCE[game.npcFrameIndex];
    game.npcFrameTimer = 0;
  }
}

function pickNpcTarget(npc) {
  for (let attempt = 0; attempt < 12; attempt++) {
    const tx = npc.homeX + (Math.random() * 2 - 1) * npc.roamRadius;
    const ty = npc.homeY + (Math.random() * 2 - 1) * npc.roamRadius;
    if (isCharacterWalkable(tx, ty, 12, 14)) { npc.targetX = tx; npc.targetY = ty; return; }
  }
  npc.targetX = npc.homeX;
  npc.targetY = npc.homeY;
}

function updateNpc(npc, delta) {
  if (game.dialog.active) {
    npc.isMoving = false;
    return;
  }
  if (npc.waitTimer > 0) { npc.waitTimer -= delta; npc.isMoving = false; return; }

  const dx = npc.targetX - npc.x;
  const dy = npc.targetY - npc.y;
  const distance = Math.hypot(dx, dy);

  if (distance < 1.5) {
    npc.waitTimer = 0.8 + Math.random() * 2.2;
    pickNpcTarget(npc);
    npc.isMoving = false;
    return;
  }

  const speed = 24;
  updateFacingFromVector(npc, dx, dy);
  const nextX = npc.x + (dx / distance) * speed * delta;
  const nextY = npc.y + (dy / distance) * speed * delta;
  if (isCharacterWalkable(nextX, nextY, 12, 14)) {
    npc.x = nextX;
    npc.y = nextY;
    npc.isMoving = true;
  } else {
    npc.waitTimer = 1;
    pickNpcTarget(npc);
    npc.isMoving = false;
  }
}

function handleDialogFinished() {
  const npc = activeNpcs[game.dialog.npcIndex];
  const node = game.dialog.node;
  const outcome = applyDialogueEffects(save, catalog, npc, node);

  if (outcome.messages.length) {
    outcome.messages.forEach(queueFeed);
  }

  if (outcome.changed) {
    markProgressDirty("Progress Updated");
  }

  scoreEl.textContent = String(game.talks);
  if (game.talks > game.best) {
    game.best = game.talks;
    bestEl.textContent = String(game.best);
    markProgressDirty("Best Updated");
  }
}

function update(delta) {
  game.time += delta;
  if (warpCooldown > 0) warpCooldown -= delta;

  if (game.state === "explore") {
    updatePlayer(delta);
    checkWarps();
    activeNpcs.forEach(npc => updateNpc(npc, delta));
    game.nearestNpcIndex = getNearestNpc(game, activeNpcs);

    if (game.interactionPressed && game.nearestNpcIndex >= 0) {
      clearClickTarget();
      startDialog(game, game.nearestNpcIndex, activeNpcs, save);
      hideOverlay();
    }
  } else if (game.state === "dialog" && game.advancePressed) {
    const npcIndex = game.dialog.npcIndex;
    const node = game.dialog.node;
    const finished = advanceDialog(game);
    if (finished) {
      game.dialog.npcIndex = npcIndex;
      game.dialog.node = node;
      handleDialogFinished();
      game.dialog.npcIndex = -1;
      game.dialog.node = null;
    }
  }

  if (progressDirty) {
    autosaveTimer += delta;
    if (autosaveTimer >= 1.5) {
      persistProgress();
      autosaveTimer = 0;
    }
  } else {
    autosaveTimer = 0;
  }

  if (saveIndicatorTimer > 0) {
    saveIndicatorTimer -= delta;
    if (saveIndicatorTimer <= 0) saveStateEl.textContent = "Auto Save Ready";
  }

  game.interactionPressed = false;
  game.advancePressed = false;
  syncUi();
}

function frame(time) {
  if (!game.lastTime) game.lastTime = time;
  const delta = Math.min(0.033, (time - game.lastTime) / 1000);
  game.lastTime = time;
  update(delta);
  farmRenderer.render(game, game.nearestNpcIndex);
  requestAnimationFrame(frame);
}

canvas.addEventListener("pointerdown", event => {
  hideOverlay();
  if (game.dialog.active) {
    game.advancePressed = true;
    return;
  }
  const target = farmRenderer.screenToWorld(event.clientX, event.clientY);
  if (target) setPathToWorldTarget(target.x, target.y);
});

window.addEventListener("keydown", event => {
  hideOverlay();
  if (event.code === "ArrowLeft" || event.code === "KeyA") game.keys.left = true;
  if (event.code === "ArrowRight" || event.code === "KeyD") game.keys.right = true;
  if (event.code === "ArrowUp" || event.code === "KeyW") game.keys.up = true;
  if (event.code === "ArrowDown" || event.code === "KeyS") game.keys.down = true;
  if (event.code === "KeyE") game.interactionPressed = true;
  if (event.code === "Space" || event.code === "Enter") {
    event.preventDefault();
    game.advancePressed = true;
  }
});

window.addEventListener("keyup", event => {
  if (event.code === "ArrowLeft" || event.code === "KeyA") game.keys.left = false;
  if (event.code === "ArrowRight" || event.code === "KeyD") game.keys.right = false;
  if (event.code === "ArrowUp" || event.code === "KeyW") game.keys.up = false;
  if (event.code === "ArrowDown" || event.code === "KeyS") game.keys.down = false;
});

window.addEventListener("resize", () => {
  farmRenderer.resize();
  farmRenderer.render(game, game.nearestNpcIndex);
});

zoomInBtn.addEventListener("click", () => {
  farmRenderer.zoomIn();
  syncZoomLabel();
  farmRenderer.resize();
  farmRenderer.render(game, game.nearestNpcIndex);
});

zoomOutBtn.addEventListener("click", () => {
  farmRenderer.zoomOut();
  syncZoomLabel();
  farmRenderer.resize();
  farmRenderer.render(game, game.nearestNpcIndex);
});

window.addEventListener("beforeunload", () => {
  persistProgress("Progress Saved");
});

setTimeout(hideOverlay, 1200);
syncUi();
syncZoomLabel();
farmRenderer.resize();
farmRenderer.render(game, game.nearestNpcIndex);
requestAnimationFrame(frame);
