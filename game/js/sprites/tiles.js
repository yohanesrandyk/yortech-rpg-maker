import { createSprite } from "./core.js";

export const tileSprites = {
  grassTile: createSprite([
    "BdlSBkdn",
    "llhdklHd",
    "bdwHlklb",
    "BddsHhBl",
    "kbaskkak",
    "bsHnlldn",
    "kSBbawlk",
    "BHhbBBhb",
  ], { h: "#3a920d", H: "#3a9119", s: "#3d9027", S: "#3f990d", n: "#40961a", b: "#429a11", B: "#479f1a", a: "#489c2d", d: "#4aa313", l: "#50a91d", k: "#5eb828", w: "#6bc435" }),

  waterTileA: createSprite([
    "WWwWWWWW",
    "WssWWWwW",
    "WWWWWWwW",
    "WwWWsWWW",
    "WWWWWWWW",
    "WWwWWWWW",
    "WwWWWsWW",
    "WWWWWWWW",
  ], { W: "#2087b8", w: "#2a95c7", s: "#74d6ee" }),

  waterTileB: createSprite([
    "wWWWWWWW",
    "WWWWWWWW",
    "WsWWwWWW",
    "WWWWWWwW",
    "wWWWWsWW",
    "WWWWWWWW",
    "WWWwWWWW",
    "WsWWWWwW",
  ], { W: "#2087b8", w: "#2a95c7", s: "#74d6ee" }),

  waterTileC: createSprite([
    "WWWWwWWW",
    "WwWWWWWW",
    "WWWWWWWW",
    "WWWwWWsW",
    "WsWWWWWW",
    "WWWWwWWW",
    "WWWWWWWW",
    "WwWWWsWW",
  ], { W: "#2087b8", w: "#2a95c7", s: "#74d6ee" }),

  waterTileD: createSprite([
    "WwWWWsWW",
    "WWWWWWwW",
    "WsWWWWWW",
    "WWWWWWWW",
    "WwWWWWWW",
    "WsWWWwWW",
    "WWWWWWWW",
    "WWWsWWWW",
  ], { W: "#2087b8", w: "#2a95c7", s: "#74d6ee" }),

  pathTile: createSprite([
    "PPPPPPPP",
    "PlPPpPPP",
    "PPPPPPPl",
    "PPpPPlPP",
    "PPPPPPpP",
    "lPPPPPPP",
    "PPPpPPPl",
    "PPPPPlPP",
  ], { P: "#cdb37a", l: "#dec895", p: "#b49462" }),

  floorTile: createSprite([
    "FFFFFlFF",
    "lFFFFFFF",
    "ffffffff",
    "FFlFFFFl",
    "FFFFFlFF",
    "ffffffff",
    "lFFFFFFF",
    "FFFFlFFF",
  ], { F: "#8f6137", f: "#6f4a2b", l: "#a87949" }),
};
