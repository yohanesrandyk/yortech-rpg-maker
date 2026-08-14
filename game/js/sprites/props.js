import { createSprite } from "./core.js";

export const propSprites = {
  fencePost: createSprite([
    "...tt...",
    "...tt...",
    "...tt...",
    "...tt...",
    "...tt...",
    "...tt...",
    "...tt...",
  ], { t: "#926641" }),

  crate: createSprite([
    "mmmmmmmmmmmm",
    "mttttttttttm",
    "mtmttttttmtm",
    "mttttttttttm",
    "mttmttttmttm",
    "mttttttttttm",
    "mtttmttmtttm",
    "mttttttttttm",
    "mmmmmmmmmmmm",
  ], { m: "#754a2c", t: "#b77b42" }),

  barrel: createSprite([
    "...bbbbbb...",
    "..bmmmmmmB..",
    ".bmmmmmmmmB.",
    ".bttttttttB.",
    ".bmmmmmmmmB.",
    ".bttttttttB.",
    ".bmmmmmmmmB.",
    "..BbbbbbbB..",
  ], { b: "#6a4128", B: "#49301d", m: "#9f6b42", t: "#c78d58" }),

  bench: createSprite([
    "..............",
    "..bbbbbbbbbb..",
    "..bbbbbbbbbb..",
    "...mmmmmmmm...",
    "...m......m...",
    "...m......m...",
    "...m......m...",
  ], { b: "#9a6a42", m: "#6d472d" }),

  sign: createSprite([
    ".....tt.....",
    "....tyyt....",
    "...tyyyyt...",
    "..ttyyyyyt..",
    ".ttyyyyyyytt.",
    ".....tt.....",
    ".....tt.....",
    ".....tt.....",
  ], { t: "#7b5231", y: "#ecd17b" }),

  log: createSprite([
    "bbbbbbbbbbbb",
    "bmmmmmmmmmmB",
    "bmmmmmmmmmmB",
    "bmmmmmmmmmmB",
    "bbbbbbbbbbbb",
  ], { b: "#6f4a2b", m: "#926641", B: "#4d331f" }),

  lamp: createSprite([
    ".....yy.....",
    "....yyyy....",
    ".....yy.....",
    ".....mm.....",
    ".....mm.....",
    ".....mm.....",
    "....mMMm....",
    "...mMMMMm...",
  ], { y: "#f4d66f", m: "#6d472d", M: "#534134" }),

  campfire: createSprite([
    ".....o......",
    "....ooo.....",
    "...oOOOo....",
    "....ooo.....",
    "...ltttl....",
    "..lltttll...",
    "...ltttl....",
  ], { o: "#f18b37", O: "#ffd36d", l: "#6b452b", t: "#8f5f3c" }),

  cart: createSprite([
    "..bbbbbbbbbb..",
    ".bmmmmmmmmmmB.",
    ".bmmmmmmmmmmB.",
    ".bttttttttttB.",
    ".bbbbbbbbbbbb.",
    "..w........w..",
    ".wWw......wWw.",
  ], { b: "#6c4428", B: "#4c301d", m: "#a36d43", t: "#c18958", w: "#5d4d42", W: "#c8b399" }),

  well: createSprite([
    "...rrrrrr....",
    "..rwwwwwwr...",
    "..rwwwwwwr...",
    "..rddddddr...",
    "..rddddddr...",
    "...m....m....",
    "...m....m....",
    "..mmmmmmmm...",
  ], { r: "#78624c", w: "#dfefff", d: "#8e755d", m: "#5c4735" }),

  prompt: createSprite([
    ".....yyy.....",
    "....yyyyy....",
    "...yyyyyyy...",
    "..yyyyyyyyy..",
    ".yyyyyyyyyyy.",
    "..yyyyyyyyy..",
    "...yyyyyyy...",
    "....yyyyy....",
    ".....yyy.....",
  ], { y: "#f4d66f" }),
};
