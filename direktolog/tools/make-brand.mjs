// Пересобирает картинки бренда: node tools/make-brand.mjs
// Нужен Playwright:  npm i -D playwright && npx playwright install chromium
// Исходники: tools/brand/og.html (превью ссылок), assets/brand/logo-mark.svg и tools/brand/apple-touch-icon.svg (значки).
import { createRequire } from 'node:module';
const { chromium } = createRequire(import.meta.url)('playwright');
import { fileURLToPath } from 'node:url';
import { dirname, resolve } from 'node:path';
import { readFileSync } from 'node:fs';

const root = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const out = resolve(root, 'direktolog-theme/assets/brand');
const browser = await chromium.launch();

async function svgToPng(svgPath, size, file, transparent = true) {
  const page = await browser.newPage({ viewport: { width: size, height: size } });
  const svg = readFileSync(svgPath, 'utf8');
  await page.setContent(`<html><body style="margin:0;background:transparent">${svg.replace('<svg ', `<svg width="${size}" height="${size}" `)}</body></html>`);
  await page.screenshot({ path: resolve(out, file), omitBackground: transparent });
  await page.close();
}

await svgToPng(resolve(out, 'logo-mark.svg'), 32, 'favicon-32.png');
await svgToPng(resolve(out, 'logo-mark.svg'), 48, 'favicon-48.png');
await svgToPng(resolve(root, 'tools/brand/apple-touch-icon.svg'), 180, 'apple-touch-icon.png', false);

const og = await browser.newPage({ viewport: { width: 1200, height: 630 } });
await og.goto('file://' + resolve(root, 'tools/brand/og.html'));
await og.waitForTimeout(800);
await og.locator('.og').screenshot({ path: resolve(out, 'og-image.jpg'), type: 'jpeg', quality: 90 });

const shot = await browser.newPage({ viewport: { width: 1200, height: 900 } });
await shot.goto('file://' + resolve(root, 'tools/brand/og.html'));
await shot.evaluate(() => { const o = document.querySelector('.og'); o.style.height = '900px'; o.querySelector('.og-copy').style.top = '150px'; const p = o.querySelector('.og-panel'); p.style.top = '100px'; p.style.height = '700px'; });
await shot.locator('.og').screenshot({ path: resolve(root, 'direktolog-theme/screenshot.jpg'), type: 'jpeg', quality: 88 });
await browser.close();
console.log('Готово: favicon-32/48, apple-touch-icon, og-image.jpg, screenshot.jpg');
