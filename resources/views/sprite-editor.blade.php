@extends('layouts.admin')
@section('page-title', '🎨 Sprite → Text Converter')

@push('styles')
<style>
  .page-content { padding: 0 !important; display: grid; grid-template-columns: 300px 1fr; overflow: hidden; height: calc(100vh - 53px); }

  :root {
    --accent: #e94560; --accent2: #f5a623; --success: #4caf87;
    --mono: 'Courier New', monospace;
  }

  .controls {
    background: var(--panel); border-right: 1px solid var(--border);
    padding: 18px; overflow-y: auto; display: flex; flex-direction: column; gap: 16px;
  }
  .section-title { font-size: .7rem; letter-spacing: .12em; color: var(--muted); text-transform: uppercase; margin-bottom: 6px; }
  #drop-zone {
    border: 2px dashed var(--border); border-radius: 10px; padding: 24px 14px;
    text-align: center; cursor: pointer; transition: border-color .2s, background .2s; position: relative;
  }
  #drop-zone:hover, #drop-zone.drag-over { border-color: var(--accent); background: rgba(233,69,96,.06); }
  #drop-zone input { position: absolute; inset: 0; opacity: 0; cursor: pointer; width: 100%; height: 100%; }
  #drop-zone .icon { font-size: 1.8rem; margin-bottom: 6px; }
  #drop-zone p { font-size: .78rem; color: var(--muted); }
  #drop-zone strong { color: var(--text); }
  #file-name { font-size: .72rem; color: var(--accent2); margin-top: 5px; }

  #img-preview-wrap { display: none; text-align: center; }
  #img-preview { max-width: 100%; max-height: 120px; image-rendering: pixelated; border-radius: 6px; border: 1px solid var(--border); }

  .field { display: flex; flex-direction: column; gap: 4px; }
  .field label { font-size: .75rem; color: var(--muted); }
  .field .row { display: flex; gap: 8px; align-items: center; }
  .field input[type=range] { flex: 1; accent-color: var(--accent); }
  .field .val { min-width: 32px; text-align: right; font-size: .82rem; font-family: var(--mono); color: var(--accent2); }
  .field input[type=number] { width: 60px; background: var(--bg); border: 1px solid var(--border); border-radius: 5px; color: var(--text); padding: 4px 8px; font-size: .82rem; font-family: var(--mono); }
  select { background: var(--bg); border: 1px solid var(--border); border-radius: 5px; color: var(--text); padding: 5px 8px; font-size: .8rem; width: 100%; }

  #palette-table { display: flex; flex-direction: column; gap: 6px; max-height: 180px; overflow-y: auto; }
  .pal-row { display: grid; grid-template-columns: 22px 38px 1fr 36px; align-items: center; gap: 6px; font-size: .76rem; }
  .pal-swatch { width: 18px; height: 18px; border-radius: 3px; border: 1px solid var(--border); }
  .pal-char { background: var(--bg); border: 1px solid var(--border); border-radius: 4px; color: var(--accent2); font-family: var(--mono); text-align: center; padding: 2px 4px; width: 34px; font-size: .82rem; }
  .pal-hex { color: var(--muted); font-family: var(--mono); font-size: .7rem; }
  .pal-pct { color: var(--muted); font-family: var(--mono); font-size: .68rem; text-align: right; }

  .workspace { display: grid; grid-template-columns: 1fr 1fr; gap: 1px; background: var(--border); overflow: hidden; }
  .pane { background: var(--bg); display: flex; flex-direction: column; overflow: hidden; }
  .pane-header { background: var(--panel); padding: 7px 12px; font-size: .7rem; letter-spacing: .1em; color: var(--muted); text-transform: uppercase; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border); flex-shrink: 0; }
  #grid-canvas-wrap { flex: 1; overflow: auto; display: flex; align-items: center; justify-content: center; background: repeating-conic-gradient(#222 0% 25%, #1a1a1a 0% 50%) 0 0 / 16px 16px; }
  #grid-canvas { image-rendering: pixelated; cursor: crosshair; }
  #output-wrap { flex: 1; overflow: auto; padding: 10px; }
  #output-code { font-family: var(--mono); font-size: .7rem; line-height: 1.6; color: #a8d8a8; white-space: pre; background: none; border: none; outline: none; width: 100%; resize: none; min-height: 100%; }
</style>
@endpush

@section('content')
<aside class="controls">
  <div>
    <div class="section-title">1. Upload Image</div>
    <div id="drop-zone">
      <input type="file" id="file-input" accept="image/*">
      <div class="icon">📁</div>
      <p><strong>Click or drag</strong> a sprite image</p>
      <div id="file-name"></div>
    </div>
  </div>
  <div id="img-preview-wrap">
    <div class="section-title">Source</div>
    <img id="img-preview" alt="preview">
  </div>
  <div>
    <div class="section-title">2. Grid Size</div>
    <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px">
      <div class="field"><label>Width</label><input type="number" id="grid-w" value="26" min="4" max="128"></div>
      <div class="field"><label>Height</label><input type="number" id="grid-h" value="24" min="4" max="128"></div>
    </div>
    <div class="field" style="margin-top:10px">
      <label>Preview zoom</label>
      <div class="row">
        <input type="range" id="zoom" min="2" max="24" value="12">
        <span class="val" id="zoom-val">12×</span>
      </div>
    </div>
  </div>
  <div>
    <div class="section-title">3. Quantization</div>
    <div class="field"><label>Max colors</label><div class="row"><input type="range" id="max-colors" min="2" max="32" value="12"><span class="val" id="max-colors-val">12</span></div></div>
    <div class="field"><label>Alpha threshold</label><div class="row"><input type="range" id="alpha-thresh" min="0" max="255" value="30"><span class="val" id="alpha-val">30</span></div></div>
    <div class="field" style="margin-top:6px">
      <label>Palette key style</label>
      <select id="charset-mode">
        <option value="game">Game chars (h H s S b B a d …)</option>
        <option value="alpha">a–z A–Z</option>
        <option value="alphanum">a–z 0–9</option>
      </select>
    </div>
  </div>
  <button class="btn btn-primary" style="width:100%" id="btn-convert">⚡ Convert</button>
  <div id="palette-section" style="display:none">
    <div class="section-title">4. Edit Palette Keys</div>
    <div id="palette-table"></div>
    <button class="btn btn-ghost" style="width:100%;margin-top:8px" id="btn-regen" disabled>↻ Re-apply keys</button>
  </div>
</aside>

<section class="workspace">
  <div class="pane">
    <div class="pane-header">Pixel Grid Preview <span id="grid-info" style="color:var(--accent2);font-size:.68rem"></span></div>
    <div id="grid-canvas-wrap"><canvas id="grid-canvas"></canvas></div>
  </div>
  <div class="pane">
    <div class="pane-header">Generated Code <button class="btn btn-ghost" id="btn-copy" style="padding:2px 8px;font-size:.68rem">Copy</button></div>
    <div id="output-wrap"><textarea id="output-code" readonly spellcheck="false" placeholder="// Upload an image and click Convert..."></textarea></div>
  </div>
</section>
@endsection

@push('scripts')
<script>
const CHARSETS = {
  game:     ['h','H','s','S','n','b','B','a','d','l','k','w','f','F','r','R','g','G','c','C','t','T','m','M','p','P','y','Y','e','E','i','I'],
  alpha:    'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ'.split(''),
  alphanum: 'abcdefghijklmnopqrstuvwxyz0123456789'.split(''),
};

let sourceImg = null, quantized = null;
const $ = id => document.getElementById(id);

$('zoom').addEventListener('input', () => { $('zoom-val').textContent = $('zoom').value+'×'; if(quantized) renderGrid(); });
$('max-colors').addEventListener('input', () => $('max-colors-val').textContent = $('max-colors').value);
$('alpha-thresh').addEventListener('input', () => $('alpha-val').textContent = $('alpha-thresh').value);

const dropZone = $('drop-zone');
dropZone.addEventListener('dragover', e => { e.preventDefault(); dropZone.classList.add('drag-over'); });
dropZone.addEventListener('dragleave', () => dropZone.classList.remove('drag-over'));
dropZone.addEventListener('drop', e => { e.preventDefault(); dropZone.classList.remove('drag-over'); if(e.dataTransfer.files[0]) loadFile(e.dataTransfer.files[0]); });
$('file-input').addEventListener('change', () => { if($('file-input').files[0]) loadFile($('file-input').files[0]); });

function loadFile(file) {
  if (!file.type.startsWith('image/')) return;
  $('file-name').textContent = file.name;
  const url = URL.createObjectURL(file), img = new Image();
  img.onload = () => {
    sourceImg = img; $('img-preview').src = url; $('img-preview-wrap').style.display = 'block';
    $('grid-h').value = Math.max(4, Math.min(64, Math.round(Number($('grid-w').value) / img.width * img.height)));
  };
  img.src = url;
}

$('btn-convert').addEventListener('click', convert);
function convert() {
  if (!sourceImg) return;
  const W = clamp(parseInt($('grid-w').value)||26, 4, 128);
  const H = clamp(parseInt($('grid-h').value)||24, 4, 128);
  const alpha = parseInt($('alpha-thresh').value), nColors = parseInt($('max-colors').value);
  const off = document.createElement('canvas');
  off.width = W; off.height = H;
  const ctx = off.getContext('2d');
  ctx.drawImage(sourceImg, 0, 0, W, H);
  const { data: px } = ctx.getImageData(0, 0, W, H);
  const pixels = [];
  for (let i = 0; i < W * H; i++) pixels.push(px[i*4+3] < alpha ? null : [px[i*4],px[i*4+1],px[i*4+2]]);
  const opaque = pixels.filter(Boolean);
  const k = Math.min(nColors, new Set(opaque.map(c=>rgbKey(c))).size);
  const centers = kmeansQuantize(opaque, k);
  const charset = CHARSETS[$('charset-mode').value];
  const palette = centers.map((c,i) => ({ color:c, char:charset[i%charset.length], hex:rgbToHex(c) }));
  const grid = pixels.map(p => p===null ? -1 : nearestCenter(p, centers));
  quantized = { grid, w:W, h:H, palette };
  renderGrid(); renderPaletteEditor(); generateCode();
  $('palette-section').style.display = 'block';
  $('btn-regen').disabled = false;
}

$('btn-regen').addEventListener('click', () => { readPaletteEdits(); generateCode(); });

function renderGrid() {
  const { grid, w, h, palette } = quantized;
  const zoom = parseInt($('zoom').value);
  const canvas = $('grid-canvas');
  canvas.width = w*zoom; canvas.height = h*zoom;
  const ctx = canvas.getContext('2d');
  for (let y=0;y<h;y++) for (let x=0;x<w;x++) {
    const idx = grid[y*w+x]; if(idx===-1) continue;
    const [r,g,b] = palette[idx].color;
    ctx.fillStyle = `rgb(${r},${g},${b})`; ctx.fillRect(x*zoom,y*zoom,zoom,zoom);
  }
  if (zoom>=6) { ctx.strokeStyle='rgba(0,0,0,0.2)'; ctx.lineWidth=.5; for(let x=0;x<=w;x++){ctx.beginPath();ctx.moveTo(x*zoom,0);ctx.lineTo(x*zoom,h*zoom);ctx.stroke();} for(let y=0;y<=h;y++){ctx.beginPath();ctx.moveTo(0,y*zoom);ctx.lineTo(w*zoom,y*zoom);ctx.stroke();} }
  $('grid-info').textContent = `${w}×${h} @ ${zoom}×`;
}

function renderPaletteEditor() {
  $('palette-table').innerHTML = '';
  quantized.palette.forEach((e,i) => {
    const row = document.createElement('div'); row.className='pal-row';
    const sw = document.createElement('div'); sw.className='pal-swatch'; sw.style.background=e.hex;
    const ci = document.createElement('input'); ci.className='pal-char'; ci.maxLength=1; ci.value=e.char; ci.dataset.idx=i;
    const hx = document.createElement('span'); hx.className='pal-hex'; hx.textContent=e.hex;
    const pct = Math.round(quantized.grid.filter(v=>v===i).length/(quantized.w*quantized.h)*100);
    const pp = document.createElement('span'); pp.className='pal-pct'; pp.textContent=pct+'%';
    row.append(sw,ci,hx,pp); $('palette-table').appendChild(row);
  });
}
function readPaletteEdits() { document.querySelectorAll('.pal-char').forEach(inp=>{ const i=parseInt(inp.dataset.idx); const v=inp.value.trim(); if(v&&v!=='.'&&quantized.palette[i]) quantized.palette[i].char=v[0]; }); }

function generateCode() {
  const { grid, w, h, palette } = quantized;
  const rows = []; for(let y=0;y<h;y++){let r='';for(let x=0;x<w;x++){const i=grid[y*w+x];r+=i===-1?'.':palette[i].char;}rows.push(r);}
  const seen=new Set(), pal=[];
  palette.forEach(e=>{ if(!seen.has(e.char)){seen.add(e.char);pal.push(`  ${e.char}: "${e.hex}",`);} });
  $('output-code').value = `// Generated by YorTech Sprite Editor\n// Grid: ${w}×${h}   Colors: ${palette.length}\n\nconst palette = {\n${pal.join('\n')}\n};\n\nconst rows = [\n${rows.map(r=>`  "${r}"`).join(',\n')},\n];\n\n// import { createSprite } from "./js/sprites/core.js";\n// export const mySprite = createSprite(rows, palette, 2);`;
}

$('btn-copy').addEventListener('click', () => { if($('output-code').value && !$('output-code').value.startsWith('//  Upload')) navigator.clipboard.writeText($('output-code').value).then(()=>toast('Copied!')); });

function rgbKey([r,g,b]) { return (r<<16)|(g<<8)|b; }
function rgbToHex([r,g,b]) { return '#'+[r,g,b].map(v=>v.toString(16).padStart(2,'0')).join(''); }
function colorDist([r1,g1,b1],[r2,g2,b2]) { return (r1-r2)**2+(g1-g2)**2+(b1-b2)**2; }
function nearestCenter(color, centers) { let best=0,bestD=Infinity; centers.forEach((c,i)=>{ const d=colorDist(color,c); if(d<bestD){bestD=d;best=i;} }); return best; }
function clamp(v,lo,hi) { return Math.max(lo,Math.min(hi,v)); }
function kmeansQuantize(pixels, k) {
  if (!pixels.length||k===0) return [];
  const centers=[pixels[Math.floor(Math.random()*pixels.length)]];
  while (centers.length<k) {
    const dists=pixels.map(p=>Math.min(...centers.map(c=>colorDist(p,c))));
    const total=dists.reduce((s,d)=>s+d,0);
    let r=Math.random()*total;
    for(let i=0;i<dists.length;i++){r-=dists[i];if(r<=0){centers.push(pixels[i]);break;}}
    if(centers.length<k) centers.push(pixels[pixels.length-1]);
  }
  for(let iter=0;iter<20;iter++){
    const sums=centers.map(()=>[0,0,0,0]);
    pixels.forEach(p=>{const ci=nearestCenter(p,centers);sums[ci][0]+=p[0];sums[ci][1]+=p[1];sums[ci][2]+=p[2];sums[ci][3]++;});
    let moved=false;
    sums.forEach((s,i)=>{if(!s[3])return;const nr=Math.round(s[0]/s[3]),ng=Math.round(s[1]/s[3]),nb=Math.round(s[2]/s[3]);if(nr!==centers[i][0]||ng!==centers[i][1]||nb!==centers[i][2])moved=true;centers[i]=[nr,ng,nb];});
    if(!moved)break;
  }
  centers.sort((a,b)=>(0.299*a[0]+0.587*a[1]+0.114*a[2])-(0.299*b[0]+0.587*b[1]+0.114*b[2]));
  return centers;
}
</script>
@endpush
