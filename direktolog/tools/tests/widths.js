const { chromium } = require('playwright');
const BASE = process.env.BASE || 'http://127.0.0.1:8081';
const widths = [1920, 1536, 1440, 1366, 1280, 1100, 1024, 900, 820, 768, 701, 700, 640, 600, 480, 414, 390, 360, 320];
const pages = ['/ru/', '/download/', '/ru/ios/', '/support/', '/nope/'];
(async () => {
  const b = await chromium.launch();
  const rows = [];
  for (const w of widths) {
    const mob = w <= 700;
    const ctx = await b.newContext({ viewport: { width: w, height: mob ? 800 : 900 }, isMobile: mob, hasTouch: mob });
    for (const path of pages) {
      const p = await ctx.newPage();
      const errs = []; p.on('pageerror', e => errs.push(e.message));
      await p.goto(BASE + path, { waitUntil: 'load' });
      await p.waitForTimeout(500);
      const H = await p.evaluate(() => document.documentElement.scrollHeight);
      for (let y = 0; y < H; y += 700) { await p.evaluate(v => scrollTo({ top: v, behavior: 'instant' }), y); await p.waitForTimeout(40); }
      await p.waitForTimeout(500);
      const r = await p.evaluate(() => {
        const cw = document.documentElement.clientWidth, sw = document.documentElement.scrollWidth;
        const wide = [];
        document.querySelectorAll('body *').forEach(e => {
          const st = getComputedStyle(e); if (st.display === 'none' || st.position === 'fixed') return;
          if (e.closest('.tiles, .aud-grid, .compare, .story-stage, .cmp-layer, .phone, .hero-bg, .final-card, .site-header, [aria-hidden="true"]')) return;
          const r = e.getBoundingClientRect(); if (r.width && (r.right > cw + 1 || r.left < -1) && !e.closest('.marquee')) wide.push((e.className || e.tagName).toString().slice(0, 30) + ' ' + Math.round(r.left) + '..' + Math.round(r.right));
        });
        const fs = [...document.querySelectorAll('p,li,h1,h2,h3,a,button,span,small,label')].filter(e => { const r = e.getBoundingClientRect(); const c = getComputedStyle(e); return r.width > 0 && c.display !== 'none' && c.visibility !== 'hidden' && !e.closest('.phone,.mock,.compare,.cmp-layer,[aria-hidden="true"]') && parseFloat(c.fontSize) < 12.5 && e.textContent.trim().length > 2; }).map(e => e.textContent.trim().slice(0, 24) + ' ' + getComputedStyle(e).fontSize);
        return { over: sw - cw, wide: wide.slice(0, 3), tiny: fs.slice(0, 3) };
      });
      if (r.over > 0 || r.wide.length || r.tiny.length || errs.length) rows.push(`${w} ${path}: overflow=${r.over} wide=${JSON.stringify(r.wide)} tiny=${JSON.stringify(r.tiny)} err=${errs}`);
      await p.close();
    }
    await ctx.close();
  }
  console.log(rows.length ? rows.join('\n') : 'ALL OK at ' + widths.join(','));
  await b.close();
})();
