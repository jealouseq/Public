const { chromium, devices } = require('playwright');
const BASE = process.env.BASE || 'http://127.0.0.1:8081';
(async () => {
  const br = await chromium.launch();
  for (const [n, o, path] of [['iphone', devices['iPhone 13'], '/ru/'], ['tablet', { viewport: { width: 900, height: 1100 }, isMobile: true, hasTouch: true }, '/ru/'], ['iphone-legal', devices['iPhone 13'], '/privacy-policy/'], ['desktop', { viewport: { width: 1440, height: 900 } }, '/ru/'], ['desktop-legal', { viewport: { width: 1440, height: 900 } }, '/terms/']]) {
    const ctx = await br.newContext(o); const p = await ctx.newPage();
    await p.goto(BASE + path, { waitUntil: 'networkidle' });
    await p.evaluate(() => { document.cookie = 'direktolog_consent=no; path=/'; const c = document.querySelector('.consent'); if (c) c.hidden = true; });
    const isMenu = await p.locator('.m-menu summary').isVisible();
    const items = await p.locator(isMenu ? '.m-menu-list a' : '.nav a').evaluateAll(as => as.map(a => [a.textContent.trim(), a.getAttribute('href')]));
    const res = [];
    for (let i = 0; i < items.length; i++) {
      if (!p.url().includes(path)) await p.goto(BASE + path, { waitUntil: 'networkidle' });
      if (isMenu) { await p.click('.m-menu summary'); await p.waitForTimeout(200); }
      const sel = (isMenu ? '.m-menu-list a' : '.nav a');
      await Promise.all([p.waitForLoadState('load').catch(() => {}), p.locator(sel).nth(i).click()]);
      await p.waitForTimeout(1100);
      const st = await p.evaluate(h => { const id = (h.split('#')[1] || ''); const el = id ? document.getElementById(id) : null; return { url: location.pathname + location.hash, top: el ? Math.round(el.getBoundingClientRect().top) : null, open: !!document.querySelector('.m-menu[open]') }; }, items[i][1]);
      res.push(items[i][0].slice(0, 16) + ' → ' + st.url + (st.top !== null ? ' (раздел на ' + st.top + 'px)' : '') + (st.open ? ' МЕНЮ НЕ ЗАКРЫЛОСЬ' : ''));
    }
    console.log(n, isMenu ? '[меню-кнопка]' : '[строка]', '\n  ' + res.join('\n  '));
    await ctx.close();
  }
  await br.close();
})();
