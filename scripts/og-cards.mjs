// Renders the link-preview cards (the picture shown above a shared link) to
// public/redesign/v2/img/og/cards/<key>.jpg, 1200x630, from config/og-cards.php and the blog posts.
//
//   node scripts/og-cards.mjs            all cards
//   node scripts/og-cards.mjs work-nexa  only cards whose key contains "work-nexa"
//
// Needs PHP (for the manifest) and Playwright (a dev dependency). The layouts use a card
// automatically when its file exists, so re-run this after changing a card's wording.
import { execFileSync } from 'node:child_process';
import { mkdirSync, writeFileSync, rmSync, statSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join, resolve } from 'node:path';
import { pathToFileURL } from 'node:url';
import { chromium } from 'playwright';

const root = resolve(import.meta.dirname, '..');
const pub = (p) => pathToFileURL(join(root, 'public', p)).href;
const out = join(root, 'public/redesign/v2/img/og/cards');
mkdirSync(out, { recursive: true });

const cards = JSON.parse(execFileSync('php', [join(root, 'scripts/og-cards-manifest.php')], { encoding: 'utf8', maxBuffer: 1 << 24 }));
const only = process.argv[2];
const esc = (s) => String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');

// the headline's size steps down with its length, so every card fills the same block
const size = (h) => (h.length <= 34 ? 66 : h.length <= 60 ? 54 : h.length <= 84 ? 46 : 40);

function art(c) {
    if (c.art === 'dark') {
        return `<div class="art art--dark"><ul>${(c.list || []).map(([n, t]) => `<li><span>${esc(n)}</span>${esc(t)}</li>`).join('')}</ul></div>`;
    }
    if (c.art === 'collage') {
        return `<div class="art art--collage">${c.collage.map((p) => `<img src="${pub('redesign/v2/img/' + p)}">`).join('')}</div>`;
    }
    if (c.art === 'sketch') {
        return `<div class="art art--sketch"><span class="cat">${esc(c.cat)}</span><span class="sk">${c.sketch}</span></div>`;
    }
    return `<div class="art"><img src="${pub(c.art)}"></div>`;
}

const page = (c) => `<!DOCTYPE html><html><head><meta charset="utf-8"><style>
@font-face { font-family: "Inter Tight"; src: url("${pub('redesign/v2/fonts/inter-tight-var.woff2')}") format("woff2"); font-weight: 100 900; }
* { box-sizing: border-box; margin: 0; padding: 0; }
html, body { width: 1200px; height: 630px; }
body { display: grid; grid-template-columns: 1fr 520px; background: #eff4f7; color: #10201b; font-family: "Inter Tight", system-ui, sans-serif; -webkit-font-smoothing: antialiased; }
.txt { display: flex; flex-direction: column; padding: 50px 52px 46px 60px; min-width: 0; }
.top { display: flex; align-items: center; justify-content: space-between; }
.top img { height: 30px; }
.top span { font-size: 15px; color: rgb(16 32 27 / .5); letter-spacing: .01em; }
.k { display: flex; align-items: center; gap: 10px; margin-top: 46px; font-size: 14px; letter-spacing: .14em; text-transform: uppercase; color: rgb(16 32 27 / .58); }
.k::before { content: ""; width: 8px; height: 8px; border-radius: 50%; background: #84b63a; flex: none; }
h1 { margin-top: 18px; font-weight: 400; font-size: ${size(c.h)}px; line-height: 1.04; letter-spacing: -.035em; color: #00302e; text-wrap: balance; }
.lede { margin-top: 22px; font-size: 23px; line-height: 1.35; letter-spacing: -.01em; color: rgb(16 32 27 / .72); text-wrap: pretty; }
.pts { display: grid; grid-template-columns: 1fr 1fr; gap: 26px; margin-top: auto; padding-top: 22px; border-top: 1px solid rgb(16 32 27 / .14); }
.pts b { display: flex; align-items: center; gap: 8px; font-weight: 500; font-size: 13px; letter-spacing: .12em; text-transform: uppercase; color: #00302e; }
.pts b::before { content: ""; width: 6px; height: 6px; border-radius: 50%; background: #84b63a; }
.pts p { margin-top: 8px; font-size: 19px; line-height: 1.3; letter-spacing: -.01em; color: #10201b; }
.art { position: relative; overflow: hidden; background: #07181a; }
.art > img { width: 100%; height: 100%; object-fit: cover; display: block; }
.art--collage { display: grid; grid-template-columns: 1fr 1fr; grid-template-rows: 1fr 1fr; gap: 6px; padding: 6px; }
.art--collage img { width: 100%; height: 100%; object-fit: cover; display: block; }
.art--dark { display: flex; align-items: center; padding: 0 48px; }
.art--dark ul { list-style: none; display: grid; gap: 26px; }
.art--dark li { display: flex; align-items: baseline; gap: 18px; font-size: 32px; letter-spacing: -.03em; color: #f4f2ea; font-weight: 400; }
.art--dark li span { font-size: 16px; letter-spacing: .06em; color: #84b63a; font-variant-numeric: tabular-nums; min-width: 22px; }
.art--sketch { display: grid; place-items: center; background: #fff; }
.art--sketch .cat { position: absolute; top: 40px; left: 44px; font-size: 14px; letter-spacing: .14em; text-transform: uppercase; color: rgb(16 32 27 / .58); }
.art--sketch .sk { width: 84%; }
.sk svg { display: block; width: 100%; height: auto; overflow: visible; fill: none; stroke: rgb(16 32 27 / .55); stroke-width: 1.6; }
.sk svg path, .sk svg rect, .sk svg circle { vector-effect: non-scaling-stroke; }
.sk svg .m { fill: #fff; }
.sk svg circle:not(.m):not(.k) { fill: rgb(16 32 27 / .45); stroke: none; }
.sk svg .k { fill: #84b63a; stroke: none; }
</style></head><body>
<div class="txt">
  <div class="top"><img src="${pub('assets/images/logo/shifttech.png')}"><span>shifttechgs.com</span></div>
  <p class="k">${esc(c.kicker)}</p>
  <h1>${esc(c.h)}</h1>
  ${c.lede ? `<p class="lede">${esc(c.lede)}</p>` : ''}
  ${c.points && c.points.length ? `<div class="pts">${c.points.map(([l, t]) => `<div><b>${esc(l)}</b><p>${esc(t)}</p></div>`).join('')}</div>` : ''}
</div>
${art(c)}
</body></html>`;

const browser = await chromium.launch();
const ctx = await browser.newContext({ viewport: { width: 1200, height: 630 }, deviceScaleFactor: 1 });
const p = await ctx.newPage();
const tmp = join(tmpdir(), 'shifttech-og-card.html');
let n = 0;
for (const [key, c] of Object.entries(cards)) {
    if (only && !key.includes(only)) continue;
    writeFileSync(tmp, page(c));
    await p.goto(pathToFileURL(tmp).href, { waitUntil: 'load' });
    await p.evaluate(() => document.fonts.ready);
    // a headline that still runs too tall steps down until the block fits
    await p.evaluate(() => {
        const t = document.querySelector('.txt'), h = document.querySelector('h1');
        let s = parseFloat(getComputedStyle(h).fontSize);
        while (t.scrollHeight > t.clientHeight + 1 && s > 30) { s -= 2; h.style.fontSize = s + 'px'; }
    });
    const file = join(out, key + '.jpg');
    await p.screenshot({ path: file, type: 'jpeg', quality: 84 });
    console.log(key.padEnd(62), Math.round(statSync(file).size / 1024) + ' KB');
    n++;
}
rmSync(tmp, { force: true });
await browser.close();
console.log(n + ' cards written to public/redesign/v2/img/og/cards/');
