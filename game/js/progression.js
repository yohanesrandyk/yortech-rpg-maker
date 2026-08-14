function deepClone(value) {
  return JSON.parse(JSON.stringify(value));
}

function normalizeRecord(defs) {
  if (!defs || typeof defs !== "object") return {};
  return Array.isArray(defs)
    ? Object.fromEntries(defs.filter(entry => entry?.id).map(entry => [entry.id, entry]))
    : defs;
}

function normalizeRewards(rewards = []) {
  return rewards
    .map(reward => {
      if (typeof reward === "string") {
        return { itemId: reward, qty: 1 };
      }
      if (!reward) return null;
      return {
        itemId: reward.itemId ?? reward.item ?? "",
        qty: Math.max(1, Number(reward.qty ?? 1) || 1),
      };
    })
    .filter(Boolean)
    .filter(reward => reward.itemId);
}

export function createCatalog(itemDefs, questDefs) {
  return {
    itemDefs: normalizeRecord(itemDefs),
    questDefs: normalizeRecord(questDefs),
  };
}

export function createDefaultSave({
  saveVersion,
  startMap,
  startX,
  startY,
  startingInventory = [],
  startingFlags = [],
}) {
  const inventory = {};
  normalizeRewards(startingInventory).forEach(reward => {
    inventory[reward.itemId] = (inventory[reward.itemId] ?? 0) + reward.qty;
  });

  const flags = {};
  startingFlags.forEach(flag => {
    if (flag) flags[flag] = true;
  });

  return {
    version: saveVersion,
    mapId: startMap,
    player: { x: startX, y: startY },
    talks: 0,
    best: 0,
    inventory,
    quests: {},
    flags,
    seenDialogues: {},
  };
}

export function detectGameId() {
  const match = window.location.pathname.match(/\/play\/([^/]+)/);
  return match?.[1] ?? "shared";
}

export function loadSave(gameId, fallback) {
  try {
    const raw = localStorage.getItem(`yortech-save:${gameId}`);
    if (!raw) return deepClone(fallback);
    const parsed = JSON.parse(raw);
    return {
      ...deepClone(fallback),
      ...parsed,
      player: { ...fallback.player, ...(parsed.player ?? {}) },
      inventory: { ...fallback.inventory, ...(parsed.inventory ?? {}) },
      quests: { ...fallback.quests, ...(parsed.quests ?? {}) },
      flags: { ...fallback.flags, ...(parsed.flags ?? {}) },
      seenDialogues: { ...fallback.seenDialogues, ...(parsed.seenDialogues ?? {}) },
    };
  } catch {
    return deepClone(fallback);
  }
}

export function saveSave(gameId, save) {
  try {
    localStorage.setItem(`yortech-save:${gameId}`, JSON.stringify(save));
  } catch {
    // Ignore storage failures so gameplay continues.
  }
}

export function hasFlag(save, flag) {
  return Boolean(flag && save.flags?.[flag]);
}

export function setFlags(save, flags = []) {
  flags.forEach(flag => {
    if (flag) save.flags[flag] = true;
  });
}

export function getItemCount(save, itemId) {
  return Number(save.inventory?.[itemId] ?? 0);
}

export function addRewards(save, rewards = []) {
  const applied = [];
  normalizeRewards(rewards).forEach(reward => {
    save.inventory[reward.itemId] = (save.inventory[reward.itemId] ?? 0) + reward.qty;
    applied.push(reward);
  });
  return applied;
}

export function consumeRewards(save, rewards = []) {
  normalizeRewards(rewards).forEach(reward => {
    save.inventory[reward.itemId] = Math.max(0, getItemCount(save, reward.itemId) - reward.qty);
    if (save.inventory[reward.itemId] <= 0) delete save.inventory[reward.itemId];
  });
}

export function questStatus(save, questId) {
  return save.quests?.[questId]?.status ?? "locked";
}

export function startQuest(save, questDefs, questId) {
  if (!questId || !questDefs[questId]) return false;
  if (questStatus(save, questId) !== "locked") return false;
  save.quests[questId] = {
    status: "active",
    startedAt: Date.now(),
  };
  return true;
}

export function canCompleteQuest(save, questDefs, questId) {
  const quest = questDefs[questId];
  if (!quest) return false;
  if (questStatus(save, questId) !== "active") return false;

  const requiredFlags = quest.requiredFlags ?? [];
  if (requiredFlags.some(flag => !hasFlag(save, flag))) return false;

  const requiredItems = normalizeRewards(quest.requiredItems ?? []);
  if (requiredItems.some(reward => getItemCount(save, reward.itemId) < reward.qty)) return false;

  return true;
}

export function completeQuest(save, questDefs, questId) {
  if (!canCompleteQuest(save, questDefs, questId)) return { completed: false, rewards: [] };

  const quest = questDefs[questId];
  save.quests[questId] = {
    ...(save.quests[questId] ?? {}),
    status: "completed",
    completedAt: Date.now(),
  };

  if (quest.consumeItems) {
    consumeRewards(save, quest.requiredItems ?? []);
  }

  setFlags(save, quest.setFlags ?? []);
  const rewards = addRewards(save, quest.rewardItems ?? []);
  return { completed: true, rewards };
}

export function evaluateConditions(conditions, save) {
  if (!conditions || (Array.isArray(conditions) && conditions.length === 0)) return true;
  if (Array.isArray(conditions)) return conditions.every(condition => evaluateCondition(condition, save));
  return evaluateCondition(conditions, save);
}

function evaluateCondition(condition, save) {
  if (!condition) return true;
  if (typeof condition === "string") return hasFlag(save, condition);
  if (Array.isArray(condition)) return condition.every(entry => evaluateCondition(entry, save));
  if (condition.all) return condition.all.every(entry => evaluateCondition(entry, save));
  if (condition.any) return condition.any.some(entry => evaluateCondition(entry, save));
  if (condition.not) return !evaluateCondition(condition.not, save);
  if (condition.flag) return hasFlag(save, condition.flag);
  if (condition.quest) return questStatus(save, condition.quest) === (condition.status ?? "completed");
  if (condition.item || condition.itemId) {
    return getItemCount(save, condition.itemId ?? condition.item) >= Number(condition.qty ?? 1);
  }
  return true;
}

export function resolveDialogueNode(npc, save) {
  const fallbackLines = npc.lines?.length ? npc.lines : ["...", "...", "..."];
  const nodes = Array.isArray(npc.dialogue) && npc.dialogue.length
    ? npc.dialogue
    : [{ id: "default", lines: fallbackLines }];

  const visibleNode = nodes.find(node => {
    if (!evaluateConditions(node.conditions, save)) return false;
    if ((node.once || node.repeatable === false) && node.id && save.seenDialogues?.[dialogKey(npc.id, node.id)]) {
      return false;
    }
    return true;
  });

  const selected = visibleNode
    ?? nodes.find(node => evaluateConditions(node.conditions, save) && !node.once && node.repeatable !== false)
    ?? { id: "default", lines: fallbackLines };
  return {
    id: selected.id ?? "default",
    lines: selected.lines?.length ? selected.lines : fallbackLines,
    startQuest: selected.startQuest ?? null,
    completeQuest: selected.completeQuest ?? null,
    rewardItems: normalizeRewards(selected.rewardItems ?? []),
    setFlags: selected.setFlags ?? [],
    once: Boolean(selected.once || selected.repeatable === false),
  };
}

function dialogKey(npcId, nodeId) {
  return `${npcId}:${nodeId}`;
}

export function applyDialogueEffects(save, catalog, npc, node) {
  const messages = [];
  let changed = false;

  if (node.once && node.id) {
    save.seenDialogues[dialogKey(npc.id, node.id)] = true;
    changed = true;
  }

  if (node.startQuest && startQuest(save, catalog.questDefs, node.startQuest)) {
    const quest = catalog.questDefs[node.startQuest];
    messages.push(`Quest started: ${quest?.title ?? node.startQuest}`);
    changed = true;
  }

  if (node.setFlags?.length) {
    setFlags(save, node.setFlags);
    changed = true;
  }

  if (node.rewardItems?.length) {
    const rewards = addRewards(save, node.rewardItems);
    if (rewards.length) {
      messages.push(`Received: ${formatRewards(rewards, catalog.itemDefs)}`);
      changed = true;
    }
  }

  if (node.completeQuest) {
    const result = completeQuest(save, catalog.questDefs, node.completeQuest);
    if (result.completed) {
      const quest = catalog.questDefs[node.completeQuest];
      messages.push(`Quest completed: ${quest?.title ?? node.completeQuest}`);
      if (result.rewards.length) {
        messages.push(`Reward: ${formatRewards(result.rewards, catalog.itemDefs)}`);
      }
      changed = true;
    }
  }

  return { changed, messages };
}

export function formatRewards(rewards, itemDefs) {
  return normalizeRewards(rewards)
    .map(reward => {
      const label = itemDefs[reward.itemId]?.name ?? reward.itemId;
      return reward.qty > 1 ? `${label} x${reward.qty}` : label;
    })
    .join(", ");
}

export function inventoryEntries(save, itemDefs) {
  return Object.entries(save.inventory ?? {})
    .filter(([, qty]) => qty > 0)
    .map(([itemId, qty]) => ({
      itemId,
      qty,
      name: itemDefs[itemId]?.name ?? itemId,
      description: itemDefs[itemId]?.description ?? "",
      kind: itemDefs[itemId]?.kind ?? "misc",
    }))
    .sort((a, b) => a.name.localeCompare(b.name));
}

export function activeQuestEntries(save, questDefs) {
  return Object.entries(save.quests ?? {})
    .filter(([, quest]) => quest?.status === "active")
    .map(([questId]) => ({
      questId,
      title: questDefs[questId]?.title ?? questId,
      description: questDefs[questId]?.description ?? "",
    }))
    .sort((a, b) => a.title.localeCompare(b.title));
}
