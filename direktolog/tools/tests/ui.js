const { chromium } = require('playwright');
const B = process.env.BASE || 'http://127.0.0.1:8081';
let fails = 0;
const ok = (c, m) => { if (!c) fails++; console.log((c ? 'PASS ' : 'FAIL ') + m); };
(async () => {
  const b = await chromium.launch();
  const errs = [];
  let ctx = await b.newContext({ viewport: { width: 1440, height: 900 } });
  let p = await ctx.newPage();
  p.on('pageerror', e => errs.push(e.message));
  p.on('console', m => { if (m.type() === 'error') errs.push(m.text()); });
  await p.goto(B + '/ru/', { waitUntil: 'networkidle' });
  await p.waitForTimeout(800);

  // --- structure and removed texts
  ok(await p.locator('.st-slide').count() === 5 && await p.locator('.sc-slide').count() === 5 && await p.locator('.tile').count() === 6 && await p.locator('.aud').count() === 3, '5 story steps + 5 phone screens + 6 tiles + 3 audience cards');
  ok(await p.locator(".events-sec, .events-group").count() === 0, "events strip is gone");
  const text = await p.evaluate(() => document.body.innerText);
  ok(!/нейро|искусственн/i.test(text) && (text.match(/ИИ/g) || []).length <= 2, 'ИИ only in hero');
  for (const bad of ['Приложение для Android', 'Без пароля от кабинета', 'Меняет только по вашей кнопке', 'Экраны — пример интерфейса', 'Нажимайте кнопки в телефоне', 'Обработано']) {
    ok(!text.includes(bad), 'small text removed: «' + bad + '»');
  }
  ok(await p.locator('.h-badge, .trust, .demo-note, .row-label, .fan figcaption').count() === 0, 'no badge / trust / caption elements');

  // --- section titles are plain (orange means a leak, not decoration)
  ok(await p.locator('.section-title .ttl-a, .section-title .w').count() === 0, 'section titles have no coloured / split words');
  ok(await p.locator('.st-cta').count() === 1, 'story has one CTA, not one per step');
  ok(await p.locator('.st-slide a, .st-slide button').count() === 0, 'hidden story steps hold no focusable buttons');
  await p.waitForTimeout(500);

  // --- story
  const m = await p.evaluate(() => { const t = document.querySelector('[data-story-track]'); return { top: t.getBoundingClientRect().top + scrollY, h: t.offsetHeight, sh: document.querySelector('.story-stage').offsetHeight }; });
  const total = m.h - m.sh;
  ok(m.h > m.sh * 2.5, 'story track is tall: ' + m.h + ' vs stage ' + m.sh);
  const seen = [];
  for (let i = 0; i < 5; i++) {
    await p.evaluate(y => scrollTo({ top: y, behavior: 'instant' }), m.top + ((i + .5) / 5.4) * total);
    await p.waitForTimeout(900);
    seen.push(await p.evaluate(() => [[...document.querySelectorAll('.st-slide')].findIndex(s => s.classList.contains('is-active')), [...document.querySelectorAll('.sc-slide')].findIndex(s => s.classList.contains('is-active')), String([...document.querySelectorAll('[data-story] .st-slide')].findIndex(s => s.classList.contains('is-active')))].join('/')));
  }
  ok(seen.join(',') === '0/0/0,1/1/1,2/2/2,3/3/3,4/4/4', 'story follows scroll: ' + seen.join(' '));
  const top = await p.evaluate(() => Math.round(document.querySelector('.story-stage').getBoundingClientRect().top));
  ok(top === 0, 'stage stays pinned (top=' + top + ')');
  ok(await p.evaluate(() => document.querySelector('.sc-slide.is-active').classList.contains('is-live')), 'active screen is playing (is-live)');
  const nav = await p.evaluate(() => [...document.querySelectorAll('.st-phone .ap-nav-i')].findIndex(e => e.classList.contains('is-on')));
  ok(nav === 2, 'phone nav follows the screen (tab ' + nav + ')');
  const fill = await p.evaluate(() => [...document.querySelectorAll('.st-seg')].map(s => s.style.getPropertyValue('--k')).join(','));
  ok(/^1.*,1.*,1.*,0?\.?\d+/.test(fill) || fill.startsWith('1'), 'segments fill as you scroll: ' + fill);
  // click a segment -> jumps to the step
  await p.click('.st-seg[data-i="1"]');
  await p.waitForTimeout(1600);
  ok(await p.evaluate(() => String([...document.querySelectorAll('[data-story] .st-slide')].findIndex(s => s.classList.contains('is-active')))) === '1', 'segment click jumps to step 2');
  ok(await p.evaluate(() => document.querySelector('.st-seg[data-i="1"]').getAttribute('aria-current') === 'step'), 'current step is marked for screen readers');
  // minus words: the top card can be swiped left by hand
  const deck = await p.locator('.sc-slide.is-active .q-deck').boundingBox();
  if (deck) {
    await p.mouse.move(deck.x + deck.width / 2, deck.y + deck.height / 2);
    await p.mouse.down(); await p.mouse.move(deck.x + deck.width / 2 - 160, deck.y + deck.height / 2, { steps: 8 }); await p.mouse.up();
    await p.waitForTimeout(700);
    ok(await p.evaluate(() => document.querySelector('.sc-slide.is-active .sc-screen').classList.contains('is-manual') && document.querySelector('.q-neg [data-word="бесплатно"]').classList.contains('is-added')), 'minus-words card swipes by hand and the word lands in minus words');
  } else { ok(false, 'minus-words deck visible'); }

  // --- hero scene: big phone with the demo and the hero pointing at it
  await p.evaluate(() => window.scrollTo(0, 0));
  await p.waitForTimeout(900);
  ok(await p.locator('.scene .scene-person').count() === 1 && await p.locator('.scene .dm-phone').count() === 1 && await p.locator('.scene-win, .scene-m, [data-push]').count() === 0, 'hero scene: demo phone and the hero, no Direct imitation');
  ok(await p.evaluate(() => { const i = document.querySelector('.scene-person'); return i.complete && i.naturalWidth > 0 && i.getAttribute('alt') === '' && i.getAttribute('fetchpriority') === 'high'; }), 'hero picture loads, decorative, high priority');
  ok(await p.evaluate(() => { const h = document.querySelector('.hero').getBoundingClientRect(), i = document.querySelector('.scene-person').getBoundingClientRect(); return Math.abs(i.bottom - h.bottom) < 2; }), 'hero stands on the bottom edge of the panel');
  ok(await p.evaluate(() => parseFloat(getComputedStyle(document.querySelector('.hero h1')).fontSize) > parseFloat(getComputedStyle(document.querySelector('.section-title')).fontSize) + 8), 'main headline clearly larger than section titles');
  ok(await p.evaluate(() => parseFloat(getComputedStyle(document.querySelector('.scene .phone-screen')).fontSize) >= 12.5), 'hero phone text is readable (>= 12.5px)');
  const ph = await p.evaluate(() => { const r = document.querySelector('.scene-phone .phone').getBoundingClientRect(); return [Math.round(r.top), Math.round(r.bottom), innerHeight]; });
  ok(ph[1] <= ph[2], 'hero phone fits the 1440x900 screen: ' + ph);
  const order = await p.evaluate(() => [].map.call(document.querySelectorAll('main > section'), s => s.id || (s.classList.contains('final') ? 'final' : '?')).join(','));
  ok(order === 'top,business,features,more,audience,faq,final', 'section order: ' + order);
  ok(await p.evaluate(() => getComputedStyle(document.querySelector('.hero h1')).fontFamily.indexOf('Golos Text') >= 0), 'headline uses the display font');

  // --- demo
  await p.evaluate(() => document.querySelector('[data-demo]').scrollIntoView({ block: 'center' }));
  await p.waitForTimeout(1200);
  await p.click('[data-dm-stack] .is-front [data-demo-act="ok"]'); await p.waitForTimeout(700);
  ok(await p.evaluate(() => /заблокирована/.test(document.querySelector('[data-dm-toast]').textContent)), 'after «Заблокировать» the phone confirms it');
  await p.click('[data-dm-stack] .is-front [data-demo-act="skip"]'); await p.waitForTimeout(700);
  await p.click('[data-dm-stack] .is-front [data-demo-act="ok"]'); await p.waitForTimeout(900);
  ok(await p.evaluate(() => !document.querySelector('[data-dm-done]').hidden && !document.querySelector('[data-dm-again], [data-push-again]')), 'demo finishes: done card, no restart button');
  ok(await p.evaluate(() => { const b = document.querySelector('[data-dm-badge]'); return !!b && b.style.visibility === 'hidden' && b.textContent === '0'; }), 'demo progress 3/3 (badge «Требует решения» 0, hidden)');

  // --- buttons: one label, no icons; a sensible number of them
  ok(await p.locator('a[data-download] svg').count() === 0, 'CTA buttons carry no QR / download icons');
  const nCta = await p.locator('a[data-download]:not(.m-menu-sheet a)').count(); // кнопка в закрытом меню не на виду
  ok(nCta >= 5 && nCta <= 8, 'CTA count is calm: ' + nCta);
  ok(await p.locator('.nav a').count() === 4 && await p.evaluate(() => [...document.querySelectorAll('.nav a')].pop().classList.contains('nav-ios') && document.querySelector('.nav a').hash === '#business'), 'menu: business first, three sections, the iPhone link last');
  await ctx.close();

  // --- tablet + mobile
  for (const [w, h] of [[820, 1100], [390, 844], [360, 740]]) {
    ctx = await b.newContext({ viewport: { width: w, height: h }, deviceScaleFactor: 1, isMobile: w < 700, hasTouch: w < 700 });
    p = await ctx.newPage();
    p.on('pageerror', e => errs.push(e.message));
    await p.goto(B + '/ru/', { waitUntil: 'networkidle' });
    await p.waitForTimeout(600);
    const mm = await p.evaluate(() => { const t = document.querySelector('[data-story-track]'); return { top: t.getBoundingClientRect().top + scrollY, h: t.offsetHeight, sh: document.querySelector('.story-stage').offsetHeight }; });
    const tt = mm.h - mm.sh;
    const got = [];
    for (let i = 0; i < 5; i++) {
      await p.evaluate(y => scrollTo({ top: y, behavior: 'instant' }), mm.top + ((i + .5) / 5.4) * tt);
      await p.waitForTimeout(700);
      got.push(await p.evaluate(() => String([...document.querySelectorAll('[data-story] .st-slide')].findIndex(s => s.classList.contains('is-active')))));
    }
    ok(got.join('') === '01234', w + 'px: story steps ' + got.join(''));
    const sw = await p.evaluate(() => [document.documentElement.scrollWidth, document.documentElement.clientWidth]);
    ok(sw[0] <= sw[1], w + 'px: no horizontal scroll ' + sw);
    if (w < 1024) {
      await p.evaluate(() => scrollTo(0, 0)); await p.waitForTimeout(300);
      await p.click('[data-menu] summary'); await p.waitForTimeout(300);
      ok(await p.locator('.m-menu-list a:visible').count() === 4, w + 'px: menu opens with 4 links');
      await p.click('.m-menu-list a[href$="#faq"]'); await p.waitForTimeout(900);
      ok(!(await p.evaluate(() => document.querySelector('[data-menu]').hasAttribute('open'))), w + 'px: menu closes after a tap');
    }
    if (w < 700) {
      ok(await p.locator('.rail-dots').count() === 2, w + 'px: dots under the two side-scrolling rails');
      await p.evaluate(() => scrollTo(0, document.querySelector('[data-story]').offsetTop + 500)); await p.waitForTimeout(700); /* внутри истории: в блоке «Для своего бизнеса» нижняя кнопка уступает кнопке блока */
      ok(await p.evaluate(() => document.querySelector('[data-dock]').classList.contains('is-visible')), w + 'px: dock visible mid-page');
      await p.evaluate(() => document.querySelector('[data-demo]').scrollIntoView({ block: 'center', behavior: 'instant' })); await p.waitForTimeout(900);
      ok(!(await p.evaluate(() => document.querySelector('[data-dock]').classList.contains('is-visible'))), w + 'px: dock steps aside in demo');
    }
    await ctx.close();
  }

  // --- reduced motion: everything visible and static
  ctx = await b.newContext({ viewport: { width: 1440, height: 900 }, reducedMotion: 'reduce' });
  p = await ctx.newPage();
  p.on('pageerror', e => errs.push(e.message));
  await p.goto(B + '/ru/', { waitUntil: 'networkidle' });
  await p.waitForTimeout(500);
  if (await p.$('.seq-2')) ok(await p.evaluate(() => getComputedStyle(document.querySelector('.seq-2')).opacity) === '1', 'reduced motion: hero feed is static and visible');
  if (await p.$('.seq-2')) ok(await p.evaluate(() => getComputedStyle(document.querySelector('.hf-b')).visibility) === 'hidden' && await p.evaluate(() => getComputedStyle(document.querySelector('.hf-a')).visibility) === 'visible', 'reduced motion: the leak card shows its action state');
  ok(await p.evaluate(() => getComputedStyle(document.querySelector('.hero-scene-wrap')).opacity === '1' && getComputedStyle(document.querySelector('.scene-person')).visibility === 'visible'), 'reduced motion: hero scene is visible');
  await p.evaluate(() => document.querySelector('[data-story]').scrollIntoView());
  const mr = await p.evaluate(() => { const t = document.querySelector('[data-story-track]'); return { top: t.getBoundingClientRect().top + scrollY, h: t.offsetHeight, sh: document.querySelector('.story-stage').offsetHeight }; });
  await p.evaluate(y => scrollTo({ top: y, behavior: 'instant' }), mr.top + .6 * (mr.h - mr.sh));
  await p.waitForTimeout(500);
  ok(await p.evaluate(() => String([...document.querySelectorAll('[data-story] .st-slide')].findIndex(s => s.classList.contains('is-active')))) === '3' && await p.evaluate(() => getComputedStyle(document.querySelector('.st-slide.is-active h3')).opacity) === '1', 'reduced motion: story still switches steps');
  await ctx.close();

  // --- no JS: steps follow one another, nothing hidden
  ctx = await b.newContext({ viewport: { width: 1440, height: 900 }, javaScriptEnabled: false });
  p = await ctx.newPage();
  await p.goto(B + '/ru/', { waitUntil: 'load' });
  ok(await p.evaluate(() => !document.querySelector('[data-story]').classList.contains('is-ready')) && await p.locator('.st-slide h3:visible').count() === 5, 'no JS: all five steps visible in a column');
  ok(await p.locator('.story-vis:visible').count() === 0, 'no JS: pinned phone is not used');
  await ctx.close();

  // --- iPhone: every CTA leads to /ios, nothing is downloaded
  ctx = await b.newContext({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true, userAgent: 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Mobile/15E148 Safari/604.1' });
  p = await ctx.newPage();
  await p.goto(B + '/ru/', { waitUntil: 'networkidle' });
  const iosHrefs = await p.evaluate(() => [...document.querySelectorAll('a[data-download]')].map(a => a.getAttribute('href')));
  ok(iosHrefs.length > 0 && iosHrefs.every(h => /\/ios\/$/.test(h)), 'iPhone: CTAs lead to /ios/ (' + iosHrefs.length + ')');
  await ctx.close();

  console.log('page errors:', errs.length ? errs : 'none');
  console.log('FAILS:', fails);
  await b.close();
})().catch(e => { console.error('CRASH', e.message); process.exit(1); });
