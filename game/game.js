(function () {
  const canvas = document.getElementById("gameCanvas");
  const ctx = canvas.getContext("2d");
  const overlay = document.getElementById("overlay");
  const overlayTag = overlay.querySelector(".overlay-tag");
  const overlayTitle = document.getElementById("overlayTitle");
  const overlayText = document.getElementById("overlayText");
  const scoreEl = document.getElementById("score");
  const bestEl = document.getElementById("best");

  if (!ctx) {
    overlayTitle.textContent = "Canvas Not Available";
    overlayText.textContent = "This browser cannot start the prototype because canvas rendering is unavailable.";
    return;
  }

  const tileSize = 16;
  const mapCols = 20;
  const mapRows = 12;
  const world = {
    width: mapCols * tileSize,
    height: mapRows * tileSize,
  };

  const map = [
    "WWWWWWWWWWWWWWWWWWWW",
    "WGGGGGGGGGGGGGGGGGGW",
    "WGGGGGGTTGGGGGGGGGGW",
    "WGGHGGGTTGGHGGGGGGGW",
    "WGGHGGGGGGGHGGGGGGGW",
    "WGGGGGGGGGGHGGGPGGGW",
    "WGGGGGPPPGGGHGGGGGGW",
    "WGGGGGPPPGGGGGGGGGGW",
    "WGGGGGGGGGGGGGGGGGGW",
    "WGGGGGGGTTGGGGGGGGGW",
    "WGGGGGGGTTGGGGGGGGGW",
    "WWWWWWWWWWWWWWWWWWWW",
  ];

  const npcData = [
    {
      name: "Mira",
      x: 6 * tileSize,
      y: 3 * tileSize,
      palette: { hair: "#704f3b", body: "#c86f62", accent: "#f6d36b" },
      lines: [
        "Morning. The tomatoes are slower than the gossip today.",
        "If you want a calm village game, start with walking and talking first.",
        "After that, add farming, inventory, and a simple day cycle."
      ]
    },
    {
      name: "Bram",
      x: 13 * tileSize,
      y: 5 * tileSize,
      palette: { hair: "#32586a", body: "#5c8f78", accent: "#e9f1f4" },
      lines: [
        "I fix the path stones when nobody is looking.",
        "Your player already moves in X and Y now, which is the right first step.",
        "Next, give every NPC a schedule so the world feels alive."
      ]
    },
    {
      name: "Tala",
      x: 10 * tileSize,
      y: 8 * tileSize,
      palette: { hair: "#233142", body: "#8c72c9", accent: "#f4e8c1" },
      lines: [
        "The plaza gets busy near sunset.",
        "Press E near a villager, then Space to continue talking.",
        "You can turn this into ERP sim flavor later with shopkeepers, staff, and tasks."
      ]
    }
  ];

  const game = {
    state: "explore",
    lastTime: 0,
    talks: 0,
    best: Number(localStorage.getItem("village-talk-best") || 0),
    keys: {
      left: false,
      right: false,
      up: false,
      down: false,
    },
    interactionPressed: false,
    advancePressed: false,
    player: {
      x: 3 * tileSize,
      y: 6 * tileSize,
      width: 12,
      height: 14,
      speed: 84,
      facing: "down",
      frame: 0,
      frameTimer: 0,
      moving: false,
    },
    dialog: {
      active: false,
      npcIndex: -1,
      lineIndex: 0,
    },
  };

  bestEl.textContent = String(game.best);
  scoreEl.textContent = String(game.talks);

  function createSprite(rows, palette, scale) {
    const sprite = document.createElement("canvas");
    sprite.width = rows[0].length * scale;
    sprite.height = rows.length * scale;
    const sctx = sprite.getContext("2d");

    for (let y = 0; y < rows.length; y += 1) {
      for (let x = 0; x < rows[y].length; x += 1) {
        const key = rows[y][x];
        if (key === ".") {
          continue;
        }
        sctx.fillStyle = palette[key];
        sctx.fillRect(x * scale, y * scale, scale, scale);
      }
    }

    return sprite;
  }

  function makeCharacterSprites(colors) {
    const palette = {
      h: colors.hair,
      s: "#f3d7b6",
      b: colors.body,
      a: colors.accent,
      d: "#233142",
    };

    return {
      downA: createSprite([
        "..hhh...",
        ".hsssh..",
        ".hsssh..",
        "..bbb...",
        ".abbbba.",
        ".abbbba.",
        "..d..d..",
        ".d....d.",
      ], palette, 2),
      downB: createSprite([
        "..hhh...",
        ".hsssh..",
        ".hsssh..",
        "..bbb...",
        ".abbbba.",
        ".abbbba.",
        "...dd...",
        "..d..d..",
      ], palette, 2),
      sideA: createSprite([
        "..hhh...",
        ".hsssh..",
        "..sshh..",
        "...bbb..",
        "..abbba.",
        "..abbba.",
        "...d.d..",
        "..d...d.",
      ], palette, 2),
      sideB: createSprite([
        "..hhh...",
        ".hsssh..",
        "..sshh..",
        "...bbb..",
        "..abbba.",
        "..abbba.",
        "....dd..",
        "...d..d.",
      ], palette, 2),
      upA: createSprite([
        "..hhh...",
        ".hdddh..",
        ".hsssh..",
        "..bbb...",
        ".abbbba.",
        ".abbbba.",
        "..d..d..",
        ".d....d.",
      ], palette, 2),
      upB: createSprite([
        "..hhh...",
        ".hdddh..",
        ".hsssh..",
        "..bbb...",
        ".abbbba.",
        ".abbbba.",
        "...dd...",
        "..d..d..",
      ], palette, 2),
    };
  }

  const sprites = {
    player: makeCharacterSprites({ hair: "#1b3954", body: "#3d8fd1", accent: "#f6d36b" }),
    npcs: npcData.map((npc) => makeCharacterSprites(npc.palette)),
    tree: createSprite([
      "...lll...",
      "..lllll..",
      ".lllllll.",
      ".lllllll.",
      "..llTll..",
      "...TTT...",
      "...TTT...",
      "...TTT...",
    ], { l: "#5f9a55", T: "#7b5232" }, 2),
    house: createSprite([
      "...rrrr....",
      "..rrrrrr...",
      ".rrrrrrrr..",
      ".rryyyyrr..",
      ".rryyyyrr..",
      ".rrddddrr..",
      ".rrddddrr..",
      ".rrrrrrrr..",
    ], { r: "#cb7d5c", y: "#f2d67d", d: "#9b5c43" }, 2),
    flower: createSprite([
      ".p.",
      "pyp",
      ".g.",
    ], { p: "#d06bb3", y: "#f4de74", g: "#5f9a55" }, 2),
  };

  function resizeCanvas() {
    const dpr = window.devicePixelRatio || 1;
    const displayWidth = Math.max(world.width, Math.floor(canvas.clientWidth * dpr));
    const displayHeight = Math.max(world.height, Math.floor(canvas.clientHeight * dpr));

    if (canvas.width !== displayWidth || canvas.height !== displayHeight) {
      canvas.width = displayWidth;
      canvas.height = displayHeight;
    }
  }

  function getTileAtPixel(x, y) {
    const col = Math.floor(x / tileSize);
    const row = Math.floor(y / tileSize);
    if (row < 0 || row >= mapRows || col < 0 || col >= mapCols) {
      return "W";
    }
    return map[row][col];
  }

  function isWalkable(x, y, width, height) {
    const points = [
      [x, y],
      [x + width, y],
      [x, y + height],
      [x + width, y + height],
    ];

    return points.every(([px, py]) => {
      const tile = getTileAtPixel(px, py);
      return tile !== "W" && tile !== "H" && tile !== "T";
    });
  }

  function getNpcRect(npc) {
    return {
      x: npc.x + 2,
      y: npc.y + 2,
      width: 12,
      height: 14,
    };
  }

  function intersects(a, b) {
    return (
      a.x < b.x + b.width &&
      a.x + a.width > b.x &&
      a.y < b.y + b.height &&
      a.y + a.height > b.y
    );
  }

  function getNearestNpc() {
    const playerCenterX = game.player.x + game.player.width / 2;
    const playerCenterY = game.player.y + game.player.height / 2;
    let nearest = -1;
    let nearestDistance = 9999;

    npcData.forEach((npc, index) => {
      const npcCenterX = npc.x + 8;
      const npcCenterY = npc.y + 10;
      const dx = npcCenterX - playerCenterX;
      const dy = npcCenterY - playerCenterY;
      const distance = Math.sqrt(dx * dx + dy * dy);
      if (distance < nearestDistance) {
        nearestDistance = distance;
        nearest = index;
      }
    });

    return nearestDistance <= 28 ? nearest : -1;
  }

  function startDialog(npcIndex) {
    game.dialog.active = true;
    game.dialog.npcIndex = npcIndex;
    game.dialog.lineIndex = 0;
    game.state = "dialog";
    overlay.classList.add("hidden");
  }

  function finishDialog() {
    game.dialog.active = false;
    game.dialog.npcIndex = -1;
    game.dialog.lineIndex = 0;
    game.state = "explore";
    game.talks += 1;
    scoreEl.textContent = String(game.talks);

    if (game.talks > game.best) {
      game.best = game.talks;
      localStorage.setItem("village-talk-best", String(game.best));
      bestEl.textContent = String(game.best);
    }
  }

  function updateMovement(delta) {
    const player = game.player;
    let moveX = 0;
    let moveY = 0;

    if (game.keys.left) {
      moveX -= 1;
      player.facing = "left";
    }
    if (game.keys.right) {
      moveX += 1;
      player.facing = "right";
    }
    if (game.keys.up) {
      moveY -= 1;
      player.facing = "up";
    }
    if (game.keys.down) {
      moveY += 1;
      player.facing = "down";
    }

    player.moving = moveX !== 0 || moveY !== 0;

    if (moveX !== 0 && moveY !== 0) {
      const inv = Math.SQRT1_2;
      moveX *= inv;
      moveY *= inv;
    }

    const nextX = player.x + moveX * player.speed * delta;
    if (isWalkable(nextX, player.y, player.width, player.height)) {
      player.x = nextX;
    }

    const nextY = player.y + moveY * player.speed * delta;
    if (isWalkable(player.x, nextY, player.width, player.height)) {
      player.y = nextY;
    }

    player.frameTimer += delta;
    if (player.frameTimer >= 0.22) {
      player.frame = (player.frame + 1) % 2;
      player.frameTimer = 0;
    }
  }

  function update(delta) {
    if (game.state === "explore") {
      updateMovement(delta);

      if (game.interactionPressed) {
        const npcIndex = getNearestNpc();
        if (npcIndex >= 0) {
          startDialog(npcIndex);
        }
      }
    } else if (game.state === "dialog" && game.advancePressed) {
      const npc = npcData[game.dialog.npcIndex];
      if (game.dialog.lineIndex < npc.lines.length - 1) {
        game.dialog.lineIndex += 1;
      } else {
        finishDialog();
      }
    }

    game.interactionPressed = false;
    game.advancePressed = false;
  }

  function drawSprite(sprite, x, y, width, height, flipX) {
    ctx.save();
    ctx.translate(Math.round(x), Math.round(y));
    if (flipX) {
      ctx.scale(-1, 1);
      ctx.drawImage(sprite, -width, 0, width, height);
    } else {
      ctx.drawImage(sprite, 0, 0, width, height);
    }
    ctx.restore();
  }

  function getCharacterSprite(set, facing, frame, moving) {
    if (facing === "up") {
      return moving && frame === 1 ? set.upB : set.upA;
    }
    if (facing === "left" || facing === "right") {
      return moving && frame === 1 ? set.sideB : set.sideA;
    }
    return moving && frame === 1 ? set.downB : set.downA;
  }

  function drawMap() {
    for (let row = 0; row < mapRows; row += 1) {
      for (let col = 0; col < mapCols; col += 1) {
        const tile = map[row][col];
        const x = col * tileSize;
        const y = row * tileSize;

        if (tile === "W") {
          ctx.fillStyle = "#6d93b2";
        } else if (tile === "P") {
          ctx.fillStyle = "#d5c29a";
        } else {
          ctx.fillStyle = "#9bcf7a";
        }
        ctx.fillRect(x, y, tileSize, tileSize);

        if (tile === "G") {
          ctx.fillStyle = "rgba(255,255,255,0.08)";
          ctx.fillRect(x + 2, y + 2, 2, 2);
        }
        if (tile === "P") {
          ctx.fillStyle = "#c1ac84";
          ctx.fillRect(x, y + 7, tileSize, 2);
        }
      }
    }

    for (let row = 0; row < mapRows; row += 1) {
      for (let col = 0; col < mapCols; col += 1) {
        const tile = map[row][col];
        const x = col * tileSize;
        const y = row * tileSize;

        if (tile === "T") {
          drawSprite(sprites.tree, x - 8, y - 18, 32, 32, false);
        }
        if (tile === "H") {
          drawSprite(sprites.house, x - 4, y - 8, 40, 32, false);
        }
        if (tile === "G" && (row + col) % 7 === 0) {
          drawSprite(sprites.flower, x + 5, y + 7, 6, 6, false);
        }
      }
    }
  }

  function drawEntities() {
    const entities = [];

    npcData.forEach((npc, index) => {
      entities.push({
        y: npc.y,
        draw: () => {
          const sprite = getCharacterSprite(sprites.npcs[index], "down", 0, false);
          drawSprite(sprite, npc.x, npc.y, 16, 16, false);

          if (!game.dialog.active && getNearestNpc() === index) {
            ctx.fillStyle = "rgba(255, 252, 246, 0.95)";
            ctx.fillRect(npc.x - 2, npc.y - 12, 20, 8);
            ctx.strokeStyle = "#163047";
            ctx.strokeRect(npc.x - 1.5, npc.y - 11.5, 19, 7);
            ctx.fillStyle = "#163047";
            ctx.font = "6px monospace";
            ctx.fillText("E", npc.x + 6, npc.y - 6);
          }
        }
      });
    });

    entities.push({
      y: game.player.y,
      draw: () => {
        const sprite = getCharacterSprite(
          sprites.player,
          game.player.facing,
          game.player.frame,
          game.player.moving
        );
        drawSprite(
          sprite,
          game.player.x,
          game.player.y,
          16,
          16,
          game.player.facing === "left"
        );
      }
    });

    entities.sort((a, b) => a.y - b.y);
    entities.forEach((entity) => entity.draw());
  }

  function drawDialogBox() {
    if (!game.dialog.active) {
      return;
    }

    const npc = npcData[game.dialog.npcIndex];
    const text = npc.lines[game.dialog.lineIndex];
    const boxX = 8;
    const boxY = world.height - 50;
    const boxW = world.width - 16;
    const boxH = 42;

    ctx.fillStyle = "rgba(255, 250, 242, 0.96)";
    ctx.fillRect(boxX, boxY, boxW, boxH);
    ctx.strokeStyle = "#163047";
    ctx.lineWidth = 2;
    ctx.strokeRect(boxX, boxY, boxW, boxH);

    ctx.fillStyle = "#163047";
    ctx.font = "bold 8px monospace";
    ctx.fillText(npc.name, boxX + 8, boxY + 12);
    ctx.font = "7px monospace";

    wrapText(text, boxX + 8, boxY + 24, boxW - 16, 9);
    ctx.fillText("Space to continue", boxX + boxW - 98, boxY + boxH - 8);
  }

  function wrapText(text, x, y, maxWidth, lineHeight) {
    const words = text.split(" ");
    let line = "";
    let offsetY = 0;

    words.forEach((word) => {
      const testLine = line ? `${line} ${word}` : word;
      if (ctx.measureText(testLine).width > maxWidth && line) {
        ctx.fillText(line, x, y + offsetY);
        line = word;
        offsetY += lineHeight;
      } else {
        line = testLine;
      }
    });

    if (line) {
      ctx.fillText(line, x, y + offsetY);
    }
  }

  function render() {
    resizeCanvas();
    ctx.imageSmoothingEnabled = false;

    const scale = Math.min(canvas.width / world.width, canvas.height / world.height);
    const offsetX = Math.floor((canvas.width - world.width * scale) / 2);
    const offsetY = Math.floor((canvas.height - world.height * scale) / 2);

    ctx.setTransform(1, 0, 0, 1, 0, 0);
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    ctx.fillStyle = "#e8dfcc";
    ctx.fillRect(0, 0, canvas.width, canvas.height);

    ctx.save();
    ctx.translate(offsetX, offsetY);
    ctx.scale(scale, scale);

    drawMap();
    drawEntities();
    drawDialogBox();

    ctx.strokeStyle = "rgba(22, 48, 71, 0.18)";
    ctx.lineWidth = 1;
    ctx.strokeRect(0.5, 0.5, world.width - 1, world.height - 1);
    ctx.restore();
  }

  function frame(time) {
    if (!game.lastTime) {
      game.lastTime = time;
    }

    const delta = Math.min(0.033, (time - game.lastTime) / 1000);
    game.lastTime = time;
    update(delta);
    render();
    requestAnimationFrame(frame);
  }

  window.addEventListener("keydown", (event) => {
    if (event.code === "ArrowLeft" || event.code === "KeyA") {
      game.keys.left = true;
    }
    if (event.code === "ArrowRight" || event.code === "KeyD") {
      game.keys.right = true;
    }
    if (event.code === "ArrowUp" || event.code === "KeyW") {
      game.keys.up = true;
    }
    if (event.code === "ArrowDown" || event.code === "KeyS") {
      game.keys.down = true;
    }
    if (event.code === "KeyE") {
      game.interactionPressed = true;
      overlay.classList.add("hidden");
    }
    if (event.code === "Space" || event.code === "Enter") {
      event.preventDefault();
      game.advancePressed = true;
      overlay.classList.add("hidden");
    }
  });

  window.addEventListener("keyup", (event) => {
    if (event.code === "ArrowLeft" || event.code === "KeyA") {
      game.keys.left = false;
    }
    if (event.code === "ArrowRight" || event.code === "KeyD") {
      game.keys.right = false;
    }
    if (event.code === "ArrowUp" || event.code === "KeyW") {
      game.keys.up = false;
    }
    if (event.code === "ArrowDown" || event.code === "KeyS") {
      game.keys.down = false;
    }
  });

  window.addEventListener("resize", render);

  overlayTag.textContent = "Prototype Ready";
  overlayTitle.textContent = "Walk To An NPC";
  overlayText.textContent = "Use WASD or arrows to move. Press E when you are near someone.";

  render();
  requestAnimationFrame(frame);
})();
