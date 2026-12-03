// Собирает значки Android-приложения в папку app-icons/: node tools/make-app-icons.mjs
// Нужен Playwright (как для tools/make-brand.mjs). Знак тот же, что на сайте: тёмная плашка #1f1f1f и буква «Д» #ffb340.
import { createRequire } from 'node:module';
const { chromium } = createRequire(import.meta.url)('playwright');
import { fileURLToPath } from 'node:url';
import { dirname, resolve } from 'node:path';
import { mkdirSync, writeFileSync, rmSync, readFileSync } from 'node:fs';

const root = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const out = resolve(root, 'app-icons');
const res = resolve(out, 'res');
const INK = '#1f1f1f', GOLD = '#ffb340';
/* Буква «Д» в сетке 24×24 (тот же контур, что в assets/brand/logo-mark.svg) */
const D = 'M6.02 19V13.92H7.17Q7.38 13.41 7.54 12.78Q7.69 12.15 7.79 11.45Q7.88 10.74 7.94 9.98Q7.99 9.22 7.99 8.43V5.4H16.83V13.92H17.98V19H14.87V16.87H9.14V19ZM10.64 13.92H13.19V8.35H11.19V9.29Q11.19 10.73 11.06 11.9Q10.92 13.06 10.64 13.92Z';

rmSync(out, { recursive: true, force: true });
const put = (file, text) => { const p = resolve(out, file); mkdirSync(dirname(p), { recursive: true }); writeFileSync(p, text); };
const xml = (body) => '<?xml version="1.0" encoding="utf-8"?>\n' + body + '\n';

/* ---------- Адаптивный значок (Android 8+): фон-цвет, буква вектором, одноцветный слой для «тематических» значков Android 13+ ----------
   Холст 108dp, видно 72dp по центру, безопасная зона — круг 66dp. Сетка знака 24×24 ложится на видимые 72dp: масштаб 3, сдвиг 18. */
const layer = (color) => xml(`<vector xmlns:android="http://schemas.android.com/apk/res/android"
    android:width="108dp"
    android:height="108dp"
    android:viewportWidth="108"
    android:viewportHeight="108">
    <group
        android:scaleX="3"
        android:scaleY="3"
        android:translateX="18"
        android:translateY="18">
        <path
            android:fillColor="${color}"
            android:pathData="${D}" />
    </group>
</vector>`);
put('res/drawable/ic_launcher_foreground.xml', layer(GOLD));
put('res/drawable/ic_launcher_monochrome.xml', layer('#FF000000'));
put('res/values/ic_launcher_background.xml', xml(`<resources>
    <color name="ic_launcher_background">${INK}</color>
</resources>`));
const adaptive = xml(`<adaptive-icon xmlns:android="http://schemas.android.com/apk/res/android">
    <background android:drawable="@color/ic_launcher_background" />
    <foreground android:drawable="@drawable/ic_launcher_foreground" />
    <monochrome android:drawable="@drawable/ic_launcher_monochrome" />
</adaptive-icon>`);
put('res/mipmap-anydpi-v26/ic_launcher.xml', adaptive);
put('res/mipmap-anydpi-v26/ic_launcher_round.xml', adaptive);

/* ---------- Значок уведомления в строке состояния: белый силуэт 24dp (система красит его сама) ---------- */
put('res/drawable/ic_stat_direktolog.xml', xml(`<vector xmlns:android="http://schemas.android.com/apk/res/android"
    android:width="24dp"
    android:height="24dp"
    android:viewportWidth="24"
    android:viewportHeight="24">
    <group
        android:scaleX="1.4"
        android:scaleY="1.4"
        android:translateX="-4.8"
        android:translateY="-5.08">
        <path
            android:fillColor="#FFFFFFFF"
            android:pathData="${D}" />
    </group>
</vector>`));

/* ---------- PNG: значки для Android 7 и старше, значок для магазина, лист предпросмотра ---------- */
const browser = await chromium.launch();
async function png(svg, size, file, transparent = true) {
  const page = await browser.newPage({ viewport: { width: size, height: size } });
  await page.setContent(`<html><body style="margin:0;background:transparent">${svg.replace('<svg ', `<svg width="${size}" height="${size}" `)}</body></html>`);
  const p = resolve(out, file); mkdirSync(dirname(p), { recursive: true });
  await page.screenshot({ path: p, omitBackground: transparent });
  await page.close();
}
const glyph = (s, tx, ty, color = GOLD) => `<path transform="translate(${tx} ${ty}) scale(${s})" d="${D}" fill="${color}"/>`;
const svg48 = (body) => `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48">${body}</svg>`;
/* квадрат со скруглением как у знака на сайте (7/24) и круг; поля 3 и 2 из 48 — как у значков Android до 8-й версии */
const legacy = svg48(`<rect x="3" y="3" width="42" height="42" rx="12.25" fill="${INK}"/>` + glyph(1.75, 3, 3));
const round = svg48(`<circle cx="24" cy="24" r="22" fill="${INK}"/>` + glyph(1.8, 2.4, 2.4));
for (const [dpi, size] of [['mdpi', 48], ['hdpi', 72], ['xhdpi', 96], ['xxhdpi', 144], ['xxxhdpi', 192]]) {
  await png(legacy, size, `res/mipmap-${dpi}/ic_launcher.png`);
  await png(round, size, `res/mipmap-${dpi}/ic_launcher_round.png`);
}
/* Магазины (RuStore, Google Play): 512×512, квадрат без скруглений и без прозрачности — форму магазин задаёт сам */
const store = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><rect width="24" height="24" fill="${INK}"/><path d="${D}" fill="${GOLD}"/></svg>`;
await png(store, 512, 'store/icon-512.png', false);

/* Telegram (канал, бот, чат): квадрат 1024×1024 без прозрачности, Telegram сам обрезает его в круг.
   Буква чуть меньше, чем в значке магазина, и стоит по центру круга: её углы не доходят до края. */
const TG = 0.92;
const telegram = (bg, fg) => `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><rect width="24" height="24" fill="${bg}"/><path transform="translate(${(12 - 12 * TG).toFixed(3)} ${(12 - 12.2 * TG).toFixed(3)}) scale(${TG})" d="${D}" fill="${fg}"/></svg>`;
await png(telegram(INK, GOLD), 1024, 'telegram/avatar-1024.png', false);
/* Второй вариант, наоборот: в тёмной теме Telegram тёмный круг сливается со списком чатов, оранжевый виден в обеих темах */
await png(telegram(GOLD, INK), 1024, 'telegram/avatar-orange-1024.png', false);

/* Лист предпросмотра: как значок выглядит под разными формами, в «тематическом» виде и в строке уведомлений */
const full = (bg, fg) => `<svg xmlns="http://www.w3.org/2000/svg" viewBox="18 18 72 72"><rect x="0" y="0" width="108" height="108" fill="${bg}"/><path transform="translate(18 18) scale(3)" d="${D}" fill="${fg}"/></svg>`;
const stat = (c) => `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18"><path transform="translate(-4.8 -5.08) scale(1.4)" d="${D}" fill="${c}"/></svg>`;
const dataUri = (file) => 'data:image/png;base64,' + readFileSync(resolve(res, file)).toString('base64');
const shape = (name, clip, svg, label) => `<figure><div class="ic" style="${clip}">${svg}</div><figcaption>${label}</figcaption></figure>`;
const sheet = await browser.newPage({ viewport: { width: 1120, height: 560 }, deviceScaleFactor: 2 });
await sheet.setContent(`<html><head><meta charset="utf-8"><style>
  body { margin: 0; font: 15px/1.4 system-ui, 'Segoe UI', Roboto, Arial, sans-serif; color: #1f1f1f; background: #f3f1ec; }
  .wrap { padding: 36px 40px 10px; background: #f3f1ec; }
  h1 { font-size: 22px; margin: 0 0 22px; }
  .row { display: flex; gap: 28px; align-items: flex-start; margin-bottom: 30px; flex-wrap: wrap; }
  figure { margin: 0; width: 132px; text-align: center; }
  .ic { width: 96px; height: 96px; margin: 0 auto 10px; overflow: hidden; }
  .ic svg { display: block; width: 100%; height: 100%; }
  figcaption { font-size: 13px; color: #5b5b60; }
  .bar { display: flex; align-items: center; gap: 10px; width: 360px; height: 34px; padding: 0 18px; border-radius: 17px; background: #1f1f1f; color: #fff; font-size: 14px; font-weight: 600; }
  .bar i { margin-left: auto; font-style: normal; font-weight: 400; opacity: .7; }
  .note { display: flex; gap: 12px; align-items: center; width: 360px; padding: 14px 18px; border-radius: 22px; background: #fff; }
  .note .dot { flex: none; display: grid; place-items: center; width: 34px; height: 34px; border-radius: 50%; background: #1f1f1f; }
  .note b { display: block; font-size: 14px; } .note small { color: #5b5b60; font-size: 13px; }
  .col { display: grid; gap: 12px; }
</style></head><body><div class="wrap">
  <h1>Значок приложения «Директолог»</h1>
  <div class="row">
    ${shape('circle', 'border-radius:50%', full(INK, GOLD), 'Круг')}
    ${shape('squircle', 'border-radius:30%', full(INK, GOLD), 'Скруглённый квадрат')}
    ${shape('square', 'border-radius:16%', full(INK, GOLD), 'Квадрат')}
    ${shape('mono-l', 'border-radius:50%', full('#dfe3f5', '#2b3a67'), 'Тематический, светлая тема')}
    ${shape('mono-d', 'border-radius:50%', full('#2f3550', '#d7dcff'), 'Тематический, тёмная тема')}
    ${shape('store', 'border-radius:20%', store, 'Магазин, 512×512')}
  </div>
  <div class="row">
    <div class="col">
      <div class="bar">15:02 ${stat('#fff')}<i>строка состояния</i></div>
      <div class="note"><span class="dot">${stat('#ffb340')}</span><span><b>Директолог</b><small>Площадка без заявок: 1 840 ₽ за 7 дней</small></span></div>
    </div>
    <figure><div class="ic"><img src="${dataUri('mipmap-xxxhdpi/ic_launcher.png')}" width="96" height="96"></div><figcaption>Android 7 и старше</figcaption></figure>
    <figure><div class="ic"><img src="${dataUri('mipmap-xxxhdpi/ic_launcher_round.png')}" width="96" height="96"></div><figcaption>Android 7.1, круглый</figcaption></figure>
  </div>
</div></body></html>`);
await sheet.waitForTimeout(300);
await sheet.locator('.wrap').screenshot({ path: resolve(out, 'preview.png') });
await browser.close();

put('README.md', `# Значки Android-приложения «Директолог»

Знак тот же, что на сайте: тёмная плашка \`${INK}\`, буква «Д» \`${GOLD}\`. Как выглядит — в \`preview.png\`.

## Как подключить

1. В проекте приложения удалите старые файлы \`ic_launcher*\` из всех папок \`app/src/main/res/\` (\`mipmap-*\`, \`drawable\`, \`drawable-v24\`, \`values\`). Иначе сборка упадёт на дублях или покажет прежнюю картинку.
2. Скопируйте содержимое папки \`res/\` в \`app/src/main/res/\`.
3. В \`AndroidManifest.xml\` у \`<application>\` должно быть:
   \`android:icon="@mipmap/ic_launcher"\` и \`android:roundIcon="@mipmap/ic_launcher_round"\`.
4. Для уведомлений: \`.setSmallIcon(R.drawable.ic_stat_direktolog)\` и \`.setColor(0xFFFFB340)\` (или \`0xFF1F1F1F\`).

## Что внутри

- \`res/mipmap-anydpi-v26/\` — адаптивный значок (Android 8+): фон-цвет, буква вектором, одноцветный слой для тематических значков Android 13+.
- \`res/drawable/ic_launcher_foreground.xml\`, \`ic_launcher_monochrome.xml\` — слои адаптивного значка.
- \`res/values/ic_launcher_background.xml\` — цвет фона.
- \`res/mipmap-mdpi … xxxhdpi/\` — PNG 48, 72, 96, 144, 192 px для Android 7 и старше (обычный и круглый).
- \`res/drawable/ic_stat_direktolog.xml\` — белый значок уведомления для строки состояния.
- \`store/icon-512.png\` — значок для RuStore и Google Play.
- \`telegram/avatar-1024.png\` — картинка профиля для Telegram (канал, бот или чат): квадрат 1024×1024, Telegram сам обрезает его в круг. Как значок приложения: тёмный фон, оранжевая буква.
- \`telegram/avatar-orange-1024.png\` — то же наоборот (оранжевый фон, тёмная буква): заметнее в тёмной теме Telegram.

Пересборка: \`node tools/make-app-icons.mjs\`.
`);
console.log('Готово: app-icons/ (res, store/icon-512.png, preview.png, README.md)');
