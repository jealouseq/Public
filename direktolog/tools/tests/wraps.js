// Line-break checker: lonely last words, words broken across lines, lines that start with a dash or punctuation.
const { chromium } = require('playwright');
const BASE = process.env.BASE || 'http://127.0.0.1:8081';
const pages = (process.env.PAGES || '/ru/,/download/,/support/,/ru/ios/,/nope/').split(',');
const sizes = (process.env.S || '1440x900,1280x720,1024x768,820x1180,390x844,360x740,320x640').split(',');
(async () => {
  const b = await chromium.launch();
  let total = 0;
  for (const s of sizes) {
    const [w, h] = s.split('x').map(Number); const mob = w < 700;
    const ctx = await b.newContext({ viewport: { width: w, height: h }, isMobile: mob, hasTouch: mob, reducedMotion: 'reduce' });
    for (const path of pages) {
      const p = await ctx.newPage();
      await p.goto(BASE + path, { waitUntil: 'networkidle' });
      await p.addStyleTag({ content: '.consent{display:none!important} [data-reveal]{opacity:1!important;transform:none!important}' });
      await p.waitForTimeout(300);
      const res = await p.evaluate(() => {
        const out = [];
        const sel = 'h1, h2, h3, p, li, dt, dd, .btn span, .acc-btn span, .toast b, .toast small, .dm-label, .notfound-links a, .footer-col a, .sp-label';
        const skip = el => el.closest('.phone-screen, .tile-vis, .cab, [hidden], .consent, .dock, .m-menu-list, .screen-reader-text, .st-slide:not(.is-active), .sc-slide') || getComputedStyle(el).visibility === 'hidden' || el.getClientRects().length === 0;
        document.querySelectorAll(sel).forEach(el => {
          if (skip(el)) return;
          if (el.querySelector('p, li, h1, h2, h3, .accent, .hl')) return; // only leaf blocks; a heading with a deliberate second line is fine
          const tokens = [];
          const walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT);
          let n;
          while ((n = walker.nextNode())) {
            const t = n.nodeValue; const re = /[^ \n\t]+/g; let m;
            while ((m = re.exec(t))) {
              const r = document.createRange(); r.setStart(n, m.index); r.setEnd(n, m.index + m[0].length);
              const rects = [...r.getClientRects()].filter(x => x.width > 0);
              if (!rects.length) continue;
              tokens.push({ t: m[0], top: Math.round(rects[0].top), lines: new Set(rects.map(x => Math.round(x.top))).size });
            }
          }
          if (!tokens.length) return;
          const lines = [];
          tokens.forEach(tk => { const L = lines.find(l => Math.abs(l.top - tk.top) < 4); if (L) L.toks.push(tk.t); else lines.push({ top: tk.top, toks: [tk.t] }); });
          lines.sort((a, b) => a.top - b.top);
          const text = el.textContent.replace(/\s+/g, ' ').trim().slice(0, 60);
          tokens.forEach(tk => { if (tk.lines > 1 && !/\s/.test(tk.t)) out.push('BROKEN «' + tk.t + '» in «' + text + '»'); });
          if (lines.length >= 2) {
            const last = lines[lines.length - 1].toks;
            const lw = last.join(' ').replace(/[ ]/g, ' ');
            if (last.length === 1 && lw.length <= 9) out.push('WIDOW «' + lw + '» in «' + text + '»');
            lines.slice(1).forEach(l => { if (/^[—–:;,.!?)»]/.test(l.toks[0])) out.push('LINE STARTS «' + l.toks[0] + '» in «' + text + '»'); });
          }
        });
        return [...new Set(out)];
      });
      if (res.length) { console.log('== ' + path + ' ' + s); res.forEach(r => console.log('  ' + r)); total += res.length; }
      await p.close();
    }
    await ctx.close();
  }
  console.log('TOTAL', total);
  await b.close();
})();
