import { resolveDialogueNode } from "./progression.js";

export function getNearestNpc(game, npcs) {
  const px = game.player.x + game.player.width / 2;
  const py = game.player.y + game.player.height / 2;
  let nearestIndex = -1;
  let nearestDistance = Infinity;

  npcs.forEach((npc, index) => {
    const nx = npc.x + 8;
    const ny = npc.y + 10;
    const dx = nx - px;
    const dy = ny - py;
    const distance = Math.sqrt(dx * dx + dy * dy);

    if (distance < nearestDistance) {
      nearestDistance = distance;
      nearestIndex = index;
    }
  });

  return nearestDistance <= 28 ? nearestIndex : -1;
}

export function startDialog(game, npcIndex, npcs, save) {
  const npc = npcs[npcIndex];
  const node = resolveDialogueNode(npc, save);

  game.dialog.active = true;
  game.dialog.npcIndex = npcIndex;
  game.dialog.lineIndex = 0;
  game.dialog.node = node;
  game.state = "dialog";
}

export function advanceDialog(game) {
  const lines = game.dialog.node?.lines ?? [];
  if (game.dialog.lineIndex < lines.length - 1) {
    game.dialog.lineIndex += 1;
    return false;
  }

  game.dialog.active = false;
  game.dialog.npcIndex = -1;
  game.dialog.lineIndex = 0;
  game.dialog.node = null;
  game.state = "explore";
  game.talks += 1;
  return true;
}
