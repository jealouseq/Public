// Снимок вычисленных стилей: проверка, что чистка CSS ничего не поменяла на экране.
//   node styles.js snap before   — до правки: стили всех элементов и их ::before/::after/::marker/::placeholder, плюс размеры и место
//   node styles.js snap after    — после правки
//   node styles.js diff before after [before2]   — разница; before2 (второй снимок «до») отсеивает то, что меняется само (анимации)
// Переменные: BASE (адрес сайта), P (страницы через запятую), S (размеры окна), M (режимы: normal, reduce, nojs), OUT (папка снимков).
const { chromium } = require('playwright');
const fs = require('fs'); const zlib = require('zlib'); const os = require('os'); const path = require('path');
const BASE = process.env.BASE || 'http://127.0.0.1:8081';
const OUT = process.env.OUT || path.join(os.tmpdir(), 'direktolog-styles');
const PAGES = (process.env.P || '/,/ru/ios/,/ru/support/,/download/,/privacy-policy/,/cookies/,/nope-404/').split(',');
const SIZES = (process.env.S || '1440x900,1280x800,1024x768,768x1024,700x900,480x800,390x844,360x640,280x653,900x420').split(',');
const MODES = (process.env.M || 'normal,reduce,nojs').split(',');
const PARTS = ['::before', '::after', '::marker', '::placeholder', '::backdrop'];
const sleep = ms => new Promise(r => setTimeout(r, ms));
const file = (tag, f) => path.join(OUT, tag, f);

async function grab(p) {
  return p.evaluate(PARTS => {
    const take = cs => { const o = {}; for (let k = 0; k < cs.length; k++) o[cs[k]] = cs.getPropertyValue(cs[k]); return o; };
    return [...document.querySelectorAll('*')].map((el, i) => {
      const cls = typeof el.className === 'string' && el.className.trim() ? '.' + el.className.trim().split(/\s+/).join('.') : '';
      const rec = { id: el.tagName.toLowerCase() + (el.id ? '#' + el.id : '') + cls + '@' + i, s: take(getComputedStyle(el)) };
      for (const ps of PARTS) {
        const c = getComputedStyle(el, ps);
        if (ps !== '::before' && ps !== '::after' || (c.content !== 'none' && c.content !== 'normal')) rec[ps] = take(c);
      }
      const r = el.getBoundingClientRect();
      rec.box = [r.x, r.y + scrollY, r.width, r.height].map(Math.round).join(',');
      return rec;
    });
  }, PARTS);
}

async function snap(tag) {
  fs.mkdirSync(path.join(OUT, tag), { recursive: true });
  const b = await chromium.launch();
  for (const mode of MODES) for (const size of SIZES) for (const page of PAGES) {
    const [w, h] = size.split('x').map(Number); const mobile = w < 700;
    const ctx = await b.newContext({ viewport: { width: w, height: h }, isMobile: mobile, hasTouch: mobile, reducedMotion: mode === 'reduce' ? 'reduce' : 'no-preference', javaScriptEnabled: mode !== 'nojs' });
    const p = await ctx.newPage();
    try {
      await p.goto(BASE + page, { waitUntil: 'networkidle' });
      /* прокрутка до конца и обратно: всё, что появляется при прокрутке, приходит в итоговое состояние */
      const H = await p.evaluate(() => document.documentElement.scrollHeight);
      for (let y = 0; y < H; y += Math.round(h * 0.7)) { await p.evaluate(y => scrollTo(0, y), y); await sleep(120); }
      await p.evaluate(() => scrollTo(0, 0)); await sleep(2500);
      const name = (page.replace(/\//g, '_') || '_') + '_' + size + '_' + mode + '.json.gz';
      fs.writeFileSync(file(tag, name), zlib.gzipSync(JSON.stringify(await grab(p))));
    } catch (e) { console.log('ERR', mode, size, page, e.message.split('\n')[0]); }
    await ctx.close(); process.stdout.write('.');
  }
  await b.close(); console.log('\nsnap', tag, '→', path.join(OUT, tag));
}

function diff(A, Bt, N) {
  const load = (t, f) => { try { return JSON.parse(zlib.gunzipSync(fs.readFileSync(file(t, f)))); } catch (e) { return null; } };
  let total = 0; const agg = new Map();
  for (const f of fs.readdirSync(path.join(OUT, A))) {
    const a = load(A, f), b = load(Bt, f), n = N ? load(N, f) : null;
    if (!a || !b) { console.log('missing', f); continue; }
    if (a.length !== b.length) { console.log('COUNT', f, a.length, b.length); total++; continue; }
    for (let i = 0; i < a.length; i++) {
      const at = f.replace(/\.json\.gz$/, '') + ' ' + a[i].id;
      if (a[i].box !== b[i].box && !(n && n[i] && n[i].box !== a[i].box)) { agg.set(at + ' box ' + a[i].box + ' -> ' + b[i].box, 1); total++; }
      for (const part of ['s', ...PARTS]) {
        const x = a[i][part], y = b[i][part];
        if (!x && !y) continue;
        if (!x || !y) { agg.set(at + ' ' + part + ' presence', 1); total++; continue; }
        for (const prop in x) {
          if (x[prop] === y[prop]) continue;
          if (n && n[i] && n[i][part] && n[i][part][prop] !== x[prop]) continue; /* меняется и между одинаковыми снимками */
          const k = a[i].id.replace(/@\d+$/, '') + ' ' + part + ' ' + prop + ': ' + String(x[prop]).slice(0, 80) + ' -> ' + String(y[prop]).slice(0, 80);
          agg.set(k, (agg.get(k) || 0) + 1); total++;
        }
      }
    }
  }
  console.log('diffs', total);
  [...agg.entries()].slice(0, 150).forEach(([k, v]) => console.log(v, k));
}

const [cmd, ...args] = process.argv.slice(2);
if (cmd === 'snap' && args[0]) snap(args[0]);
else if (cmd === 'diff' && args[1]) diff(...args);
else console.log('node styles.js snap TAG | node styles.js diff TAG_A TAG_B [TAG_A2]');
