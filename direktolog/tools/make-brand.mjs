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
/* Значки для главного экрана Android и поиска Яндекса (manifest и <link rel="icon" sizes="120x120">) */
await svgToPng(resolve(out, 'logo-mark.svg'), 120, 'icon-120.png');
await svgToPng(resolve(out, 'logo-mark.svg'), 192, 'icon-192.png');
await svgToPng(resolve(out, 'logo-mark.svg'), 512, 'icon-512.png');
/* «maskable»: квадрат без скруглений, буква внутри безопасного круга — телефон сам обрежет по форме своих значков */
await svgToPng(resolve(root, 'tools/brand/apple-touch-icon.svg'), 512, 'icon-maskable-512.png', false);
/* favicon.ico из трёх PNG (16, 32, 48): старые браузеры и поисковые роботы спрашивают именно его */
await svgToPng(resolve(out, 'logo-mark.svg'), 16, 'favicon-16.png');
{
  const { writeFileSync, unlinkSync } = await import('node:fs');
  const pngs = [16, 32, 48].map((n) => readFileSync(resolve(out, `favicon-${n}.png`)));
  const head = Buffer.alloc(6 + 16 * pngs.length);
  head.writeUInt16LE(0, 0); head.writeUInt16LE(1, 2); head.writeUInt16LE(pngs.length, 4);
  let offset = head.length;
  pngs.forEach((png, i) => {
    const n = [16, 32, 48][i], e = 6 + 16 * i;
    head.writeUInt8(n, e); head.writeUInt8(n, e + 1); head.writeUInt8(0, e + 2); head.writeUInt8(0, e + 3);
    head.writeUInt16LE(1, e + 4); head.writeUInt16LE(32, e + 6); head.writeUInt32LE(png.length, e + 8); head.writeUInt32LE(offset, e + 12);
    offset += png.length;
  });
  writeFileSync(resolve(out, 'favicon.ico'), Buffer.concat([head, ...pngs]));
  [16, 32, 48].forEach((n) => unlinkSync(resolve(out, `favicon-${n}.png`))); /* нужны только для сборки favicon.ico, в теме не используются */
}

const og = await browser.newPage({ viewport: { width: 1200, height: 630 } });
await og.goto('file://' + resolve(root, 'tools/brand/og.html'));
await og.waitForTimeout(800);
await og.locator('.og').screenshot({ path: resolve(out, 'og-image.jpg'), type: 'jpeg', quality: 90 });

const shot = await browser.newPage({ viewport: { width: 1200, height: 900 } });
await shot.goto('file://' + resolve(root, 'tools/brand/og.html'));
await shot.evaluate(() => document.querySelector('.og').setAttribute('style', '--W:1200px;--H:900px;--pad:64px;--lw:470px;--fs:64px;--ps:25px;--g1:40px;--g2:40px;--pl:556px;--pt:236px;--pw:212px;--hr:-30px;--hh:600px;--dr:-50px;--db:90px;--dd:500px'));
await shot.waitForTimeout(600);
await shot.locator('.og').screenshot({ path: resolve(root, 'direktolog-theme/screenshot.jpg'), type: 'jpeg', quality: 88 });
await browser.close();
console.log('Готово: favicon.ico, apple-touch-icon, icon-120/192/512, icon-maskable-512, og-image.jpg, screenshot.jpg');
