const { chromium } = require('playwright');
const BASE = process.env.BASE || 'http://127.0.0.1:8081';
(async () => {
  const br = await chromium.launch();
  // keyboard
  let p = await (await br.newContext({ viewport: { width: 1440, height: 900 } })).newPage();
  await p.goto(BASE + '/ru/', { waitUntil: 'networkidle' });
  await p.evaluate(() => { const c = document.querySelector('.consent'); if (c) c.hidden = true; });
  const seen = []; let noRing = 0, hidden = 0;
  for (let i = 0; i < 70; i++) {
    await p.keyboard.press('Tab');
    const f = await p.evaluate(() => { const e = document.activeElement; if (!e || e === document.body) return null; const cs = getComputedStyle(e); const b = e.getBoundingClientRect(); return { t: (e.textContent || e.getAttribute('aria-label') || e.tagName).trim().replace(/\s+/g, ' ').slice(0, 24), ring: cs.outlineStyle !== 'none' || cs.boxShadow !== 'none', vis: b.width > 0 && b.height > 0 && b.bottom > 0 && b.top < innerHeight + 5 }; });
    if (!f) continue; seen.push(f.t); if (!f.ring) noRing++; if (!f.vis) hidden++;
  }
  console.log('Tab: элементов', seen.length, 'без рамки фокуса', noRing, 'за экраном', hidden, '\n  ', [...new Set(seen)].slice(0, 30).join(' | '));
  // QR dialog by keyboard
  await p.focus('.hero a[data-download]'); await p.keyboard.press('Enter'); await p.waitForTimeout(600);
  const open = await p.evaluate(() => !!document.querySelector('dialog[open]'));
  await p.keyboard.press('Escape'); await p.waitForTimeout(400);
  console.log('QR по Enter:', open, 'закрылось по Esc:', await p.evaluate(() => !document.querySelector('dialog[open]')), 'фокус вернулся на кнопку:', await p.evaluate(() => document.activeElement && document.activeElement.matches('[data-download]')));
  // reduced motion
  p = await (await br.newContext({ viewport: { width: 1440, height: 900 }, reducedMotion: 'reduce' })).newPage();
  const errs = []; p.on('pageerror', e => errs.push(e.message));
  await p.goto(BASE + '/ru/', { waitUntil: 'networkidle' });
  await p.evaluate(async () => { for (let y = 0; y < document.documentElement.scrollHeight; y += 600) { scrollTo(0, y); await new Promise(r => setTimeout(r, 80)); } });
  const inv = await p.evaluate(() => [...document.querySelectorAll('h2,h3,p')].filter(e => { const b = e.getBoundingClientRect(); return b.height > 0 && parseFloat(getComputedStyle(e).opacity) < 0.5 && !e.closest('.phone,.tile-vis,.st-slide:not(.is-active),.dr,[hidden]'); }).length);
  console.log('Меньше движения: невидимых текстов', inv, 'ошибок', errs.length);
  // no JS
  p = await (await br.newContext({ viewport: { width: 390, height: 844 }, javaScriptEnabled: false })).newPage();
  await p.goto(BASE + '/ru/', { waitUntil: 'load' });
  await p.waitForTimeout(4500);
  const nojs = await p.evaluate(() => ({ cls: document.documentElement.className, hiddenText: [...document.querySelectorAll('h2,h3,p')].filter(e => { const b = e.getBoundingClientRect(); return b.height > 0 && parseFloat(getComputedStyle(e).opacity) < 0.5 && !e.closest('.phone,.tile-vis,.dr,[hidden]'); }).length, cta: document.querySelector('a[data-download]').getAttribute('href') }));
  console.log('Без JavaScript:', JSON.stringify(nojs));
  await p.screenshot({ path: require('os').tmpdir() + '/direktolog-nojs.png', fullPage: false });
  await br.close();
})();
