// Overlap / clipping detector for text. Usage: node overlap.js /ru/ 1440x900,390x844
const { chromium } = require('playwright');
const BASE = process.env.BASE || 'http://127.0.0.1:8081';
const path = process.argv[2] || '/ru/';
const sizes = (process.argv[3] || '1440x900').split(',');
(async () => {
  const b = await chromium.launch();
  for (const s of sizes) {
    const [w, h] = s.split('x').map(Number); const mobile = w < 700;
    const ctx = await b.newContext({ viewport: { width: w, height: h }, deviceScaleFactor: 1, isMobile: mobile, hasTouch: mobile });
    const p = await ctx.newPage();
    await p.goto(BASE + path, { waitUntil: 'networkidle' }); await p.addStyleTag({ content: '.consent,.dock{display:none!important}' }); await p.waitForTimeout(1200);
    await p.addStyleTag({ content: '[data-reveal]{opacity:1!important;transform:none!important;transition:none!important} .js h1[data-reveal] .hl>span{transform:none!important} .w>span{transform:none!important;transition:none!important}' });
    await p.evaluate(() => document.getAnimations().forEach(a => { try { a.pause(); a.currentTime = 9500 } catch (e) {} }));
    const H = await p.evaluate(() => document.documentElement.scrollHeight);
    const found = new Map();
    for (let y = 0; y < H; y += Math.floor(h * 0.6)) {
      await p.evaluate(y => scrollTo(0, y), y); await p.waitForTimeout(350);
      const res = await p.evaluate(() => {
        const out = [];
        const vh = innerHeight, vw = innerWidth;
        const nodes = [];
        const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
        let n;
        while ((n = walker.nextNode())) {
          const t = n.nodeValue.trim(); if (!t) continue;
          const el = n.parentElement; if (!el) continue;
          if (el.closest('script,style,noscript,[hidden],.screen-reader-text,.skip-link,.consent[hidden]')) continue;
          const cs = getComputedStyle(el);
          if (cs.visibility === 'hidden' || cs.display === 'none') continue;
          // effective opacity
          let op = 1, e = el; while (e && e !== document.documentElement) { op *= parseFloat(getComputedStyle(e).opacity); e = e.parentElement; }
          if (op < 0.35) continue;
          const r = document.createRange(); r.selectNodeContents(n);
          const rects = Array.from(r.getClientRects()).filter(q => q.width > 2 && q.height > 2);
          if (!rects.length) continue;
          for (const q of rects) {
            if (q.bottom < 76 || q.top > vh || q.right < 0 || q.left > vw) continue;
            nodes.push({ el, t: t.slice(0, 40), q });
          }
        }
        // 1) text covered by foreign element, or clipped
        for (const it of nodes) {
          const { el, q, t } = it;
          const pts = [[.12, .5], [.5, .5], [.88, .5]];
          let covered = 0;
          for (const [fx, fy] of pts) {
            const x = q.left + q.width * fx, y = q.top + q.height * fy;
            if (x < 0 || y < 0 || x > vw || y > vh) continue;
            if (y < 76) continue;
            const top = document.elementFromPoint(x, y);
            if (!top) continue;
            if (top.closest('.compare-range,.site-header,.dock,.consent') || parseFloat(getComputedStyle(top).opacity) < 0.05) continue;
            if (el.closest('.compare') && top.closest('.compare')) continue;
            if (top === el || el.contains(top) || top.contains(el)) continue;
            // pointer-events none overlays are invisible to hit tests, fine
            covered++;
          }
          if (covered >= 2) out.push({ kind: 'covered', t, x: Math.round(q.left), y: Math.round(q.top + scrollY), by: (document.elementFromPoint(q.left + q.width / 2, q.top + q.height / 2) || {}).className });
          // clipped by overflow ancestors
          let a = el.parentElement;
          while (a && a !== document.body) {
            const cs = getComputedStyle(a);
            if (/(hidden|clip|auto|scroll)/.test(cs.overflowX + cs.overflowY)) {
              const ar = a.getBoundingClientRect();
              if (q.right > ar.right + 1.5 || q.left < ar.left - 1.5 || q.bottom > ar.bottom + 1.5 || q.top < ar.top - 1.5) {
                if (a.matches('.hl, .w, .ev-row')) { /* masked heading / marquee */ } else if (!a.matches('.events, .events-track, .tiles, .aud-grid, .stage, .hero, .section, .sc-feed, .phone-screen, .ap-feed, .compare, .final-card, .cmp-layer, .faq, .acc-panel, .final-visual, .fan, .demo, [data-reveal]') || a.matches('.phone-screen, .ap-feed, .sc-feed, .compare, .cmp-layer')) {
                  out.push({ kind: 'clipped', t, x: Math.round(q.left), y: Math.round(q.top + scrollY), by: a.className.toString().slice(0, 40) });
                }
              }
              break;
            }
            a = a.parentElement;
          }
        }
        // 2) text-text overlap between unrelated elements
        for (let i = 0; i < nodes.length; i++) for (let j = i + 1; j < nodes.length; j++) {
          const A = nodes[i], B = nodes[j];
          if (A.el === B.el || A.el.contains(B.el) || B.el.contains(A.el)) continue;
          const sh = q => ({ left: q.left, right: q.right, top: q.top + q.height * .2, bottom: q.bottom - q.height * .2, width: q.width, height: q.height * .6 });
          const Aq = sh(A.q), Bq = sh(B.q);
          if (A.el.closest('.compare') && B.el.closest('.compare') && (A.el.closest('.cmp-layer') !== B.el.closest('.cmp-layer'))) continue;
          const ix = Math.min(Aq.right, Bq.right) - Math.max(Aq.left, Bq.left);
          const iy = Math.min(Aq.bottom, Bq.bottom) - Math.max(Aq.top, Bq.top);
          if (ix > 3 && iy > 4) {
            const ia = ix * iy, sa = Math.min(Aq.width * Aq.height, Bq.width * Bq.height);
            if (ia / sa > 0.12) out.push({ kind: 'text-text', t: A.t + ' ⟷ ' + B.t, x: Math.round(A.q.left), y: Math.round(A.q.top + scrollY) });
          }
        }
        return out;
      });
      for (const r of res) found.set(r.kind + r.t + r.x + r.y, r);
    }
    console.log(`== ${path} ${s}: ${found.size} issues`);
    [...found.values()].forEach(r => console.log(' ', r.kind, JSON.stringify(r.t), 'at', r.x + ',' + r.y, r.by ? '(' + r.by + ')' : ''));
    await ctx.close();
  }
  await b.close();
})();
