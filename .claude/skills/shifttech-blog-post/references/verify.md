# Checking the post locally

Use the PHP that is on PATH (`Get-Command php`); the wamp path in CLAUDE.md may not exist on this
machine. The Chrome extension may not reach the local server, so the checks use the project's own
Playwright (a dev dependency).

## 1. Syntax, seed, serve

```powershell
$p = (Get-Command php).Source
& $p -l database\seeders\PostSeeder.php
& $p artisan db:seed --class=PostSeeder --force     # local database only
& $p artisan config:clear; & $p artisan view:clear
$srv = Start-Process -FilePath $p -ArgumentList "artisan","serve","--port=8765" -PassThru -WindowStyle Hidden
Start-Sleep 4
```

Stop the server when done:

```powershell
Get-CimInstance Win32_Process -Filter "Name='php.exe'" | Where-Object { $_.CommandLine -match '8765|server.php' } | ForEach-Object { Stop-Process -Id $_.ProcessId -Force }
```

If the slug changed after a first seed, remove the old local row:
`& $p artisan tinker --execute="App\Models\Post::where('slug','<old-slug>')->delete();"`

## 2. The rendered page

```powershell
$h = (Invoke-WebRequest "http://127.0.0.1:8765/blog/<slug>" -UseBasicParsing).Content
"title: " + [regex]::Match($h,'<title>(.*?)</title>').Groups[1].Value
"meta description length: " + [regex]::Match($h,'name="description" content="([^"]*)"').Groups[1].Value.Length
"FAQ questions in schema: " + ([regex]::Matches($h,'"@type":\s*"Question"').Count)
"reading time: " + [regex]::Match($h,'(\d+)\s*min read').Value
$b = (Invoke-WebRequest "http://127.0.0.1:8765/blog" -UseBasicParsing).Content
"first on /blog: " + [regex]::Match($b,'href="[^"]*/blog/([a-z0-9-]+)"').Groups[1].Value
```

## 3. Browser check (links, errors, screenshots)

Save as a scratchpad `.mjs` file and run it with `node`. It sets a cookie choice first so the consent
popup does not cover the screenshots.

```js
import { createRequire } from 'module';
const require = createRequire('C:/WCBS_Projects/Experiments/Claude/shifttech_new_site/package.json');
const { chromium } = require('playwright');
const slug = '<slug>', out = '<scratchpad>/';
const browser = await chromium.launch();
const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 } });
await ctx.addInitScript(() => localStorage.setItem('st-consent', JSON.stringify({ v: 1, analytics: false, at: new Date().toISOString() })));
const page = await ctx.newPage();
const errs = []; page.on('pageerror', e => errs.push(e.message));
for (const [path, sel, name] of [[`/blog/${slug}`, '.bp__cover', 'post'], ['/blog', '.bl-feat__img, .bl-card__img', 'blog'], ['/', '.ins__art', 'home']]) {
  await page.goto('http://127.0.0.1:8765' + path, { waitUntil: 'networkidle' });
  await page.waitForTimeout(path === '/' ? 6000 : 800);
  await page.evaluate(() => document.querySelectorAll('.sp-up,.sp-lines,.ins__lead').forEach(el => el.classList.add('is-in')));
  const el = page.locator(sel).first();
  await el.scrollIntoViewIfNeeded(); await page.waitForTimeout(1000);
  await el.screenshot({ path: out + `art-${name}.png` });
}
await page.goto(`http://127.0.0.1:8765/blog/${slug}`, { waitUntil: 'networkidle' });
for (const l of [...new Set(await page.$$eval('article a[href^="/"]', as => as.map(a => a.getAttribute('href'))))]) {
  console.log('link', l, (await page.request.get('http://127.0.0.1:8765' + l)).status());
}
console.log('errors:', errs.length ? errs : 'none');
await browser.close();
```

Look at the three screenshots, and at the card jpg from drawing.md. Every link should be 200.
