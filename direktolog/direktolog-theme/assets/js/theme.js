(function () {
  'use strict';

  /* The header marks the page "js" at once; if this file is late (slow in-app browser, a cache plugin that delays scripts)
     a watchdog there removes the mark so nothing stays hidden. When the script does run, the mark is set (again). */
  document.documentElement.classList.add('js', 'dl-ready');

  var config = window.direktologConfig || {};
  var ALLOWED_LANGS = ['ru']; /* добавьте коды языков, когда они появятся в теме */

  function setCookie(name, value, days) {
    var expires = new Date(Date.now() + days * 864e5).toUTCString();
    document.cookie = name + '=' + encodeURIComponent(value) + '; expires=' + expires + '; path=/; SameSite=Lax';
  }
  function getCookie(name) {
    var match = document.cookie.match(new RegExp('(?:^|; )' + name + '=([^;]*)'));
    return match ? decodeURIComponent(match[1]) : '';
  }

  /* Header: gets a hairline border once the page scrolls. On phones it also tucks away while you scroll down
     (more room for the content) and comes back as soon as you scroll up, at the top of the page, or while the language menu is open. */
  function initHeader() {
    var header = document.querySelector('[data-header]');
    if (!header) return;
    var phone = window.matchMedia ? window.matchMedia('(max-width: 640px)') : { matches: false };
    var lang = header.querySelector('[data-lang]');
    var lastY = Math.max(0, window.scrollY);
    function show() { header.classList.remove('is-hidden'); }
    function update() {
      var y = window.scrollY;
      header.classList.toggle('is-scrolled', y > 8);
      if (!phone.matches || y <= 80 || (lang && lang.hasAttribute('open'))) { show(); lastY = Math.max(0, y); return; }
      /* Rubber-band overscroll at the bottom of the page must not flip the header. */
      if (y + window.innerHeight >= document.documentElement.scrollHeight - 2) return;
      var dy = y - lastY;
      if (Math.abs(dy) < 7) return;
      header.classList.toggle('is-hidden', dy > 0);
      lastY = y;
    }
    update();
    window.addEventListener('scroll', update, { passive: true });
    window.addEventListener('resize', function () { if (!phone.matches) show(); });
    if (lang) lang.addEventListener('toggle', function () { if (lang.hasAttribute('open')) show(); });
  }

  /* Language menu: remember the choice, close on outside click. */
  function initLanguage() {
    /* Opened through /az/, /hy/ or /ru/: remember it, so the legal pages and later visits stay in the same language. */
    if (document.body.classList.contains('lang-from-path') && ALLOWED_LANGS.indexOf(document.documentElement.lang) !== -1) setCookie('direktolog_lang', document.documentElement.lang, 365);
    var lang = document.querySelector('[data-lang]');
    if (!lang) return;
    lang.querySelectorAll('[data-lang-choice]').forEach(function (link) {
      link.addEventListener('click', function () {
        var code = link.getAttribute('data-lang-choice');
        if (ALLOWED_LANGS.indexOf(code) !== -1) setCookie('direktolog_lang', code, 365);
      });
    });
    function close() { lang.removeAttribute('open'); }
    /* pointerdown as well as click: iOS Safari does not send click for a tap on a non-clickable area. */
    ['click', 'pointerdown'].forEach(function (type) {
      document.addEventListener(type, function (event) { if (!lang.contains(event.target)) close(); }, { passive: true });
    });
    lang.addEventListener('keydown', function (event) {
      if (event.key === 'Escape' && lang.hasAttribute('open')) {
        close();
        var summary = lang.querySelector('summary');
        if (summary) summary.focus();
      }
    });
    /* Tabbing out of the menu closes it. */
    lang.addEventListener('focusout', function (event) {
      if (event.relatedTarget && !lang.contains(event.relatedTarget)) close();
    });
  }

  /*
   * Before/after slider. Behaviour follows 21st.dev "Side By Side Slide":
   * the divider springs toward the cursor on hover and returns to the middle on leave.
   * Touch: drag. Keyboard / screen readers: the hidden range input.
   */
  function initCompare() {
    var box = document.querySelector('[data-compare]');
    if (!box) return;
    var range = box.querySelector('.compare-range');
    var tabs = Array.prototype.slice.call(document.querySelectorAll('[data-cmp-tabs] .cmp-tab'));
    var HOME = 50, STIFFNESS = 300, DAMPING = 30, K0 = STIFFNESS, D0 = DAMPING;
    var target = HOME, current = HOME, velocity = 0, last = 0, raf = 0, lived = false;
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var fromRange = false; /* while the range input (keyboard, touch drag) drives the slider, its value is not written back */
    /* Узкий экран: два полных вида (кабинет или приложение) вместо ползунка посередине. Переключают вкладки или смахивание. */
    var mq = window.matchMedia ? window.matchMedia('(max-width: 700px)') : { matches: false };
    var tabsMode = mq.matches;
    function home() { return tabsMode ? 0 : HOME; }

    function sync() {
      var side = current > 56 ? 0 : (current < 44 ? 1 : -1);
      tabs.forEach(function (tab, k) {
        tab.classList.toggle('is-on', k === side);
        tab.setAttribute('aria-pressed', k === side ? 'true' : 'false');
      });
      /* Уведомления справа появляются, когда ползунок впервые открывает их */
      if (!lived && current < 92) { lived = true; box.classList.add('is-live'); }
    }
    function paint() {
      box.style.setProperty('--pos', current.toFixed(2) + '%');
      if (!fromRange) range.value = Math.round(current);
      sync();
    }
    function step(now) {
      var dt = Math.min((now - last) / 1000, 0.032);
      last = now;
      var force = -STIFFNESS * (current - target) - DAMPING * velocity;
      velocity += force * dt;
      current += velocity * dt;
      paint();
      if (Math.abs(velocity) < 0.02 && Math.abs(current - target) < 0.05) {
        current = target; velocity = 0; paint(); raf = 0;
        return;
      }
      raf = requestAnimationFrame(step);
    }
    function moveTo(value) {
      target = Math.max(0, Math.min(100, value));
      if (reduce) { current = target; paint(); return; }
      if (!raf) { last = performance.now(); raf = requestAnimationFrame(step); }
    }
    function pct(event) {
      var rect = box.getBoundingClientRect();
      return ((event.clientX - rect.left) / rect.width) * 100;
    }

    /* Mouse: the divider follows the cursor. Touch is handled by the range input itself (drag or tap),
       so a finger that starts a vertical scroll over the photo does not jump the divider. */
    box.addEventListener('pointermove', function (event) {
      if (event.pointerType === 'mouse') { fromRange = false; moveTo(pct(event)); }
    });
    box.addEventListener('pointerdown', function (event) {
      if (event.pointerType === 'mouse') { fromRange = false; moveTo(pct(event)); }
    });
    box.addEventListener('pointerleave', function (event) {
      if (event.pointerType === 'mouse') { fromRange = false; moveTo(HOME); }
    });
    /* Телефон: палец ведёт границу за собой, при отпускании вид «доезжает» до кабинета или приложения. Вертикальная прокрутка страницы не мешает (touch-action: pan-y). */
    var drag = null;
    box.addEventListener('pointerdown', function (event) {
      if (event.pointerType === 'mouse' || !tabsMode) return;
      drag = { x: event.clientX, y: event.clientY, start: target, on: false };
    });
    box.addEventListener('pointermove', function (event) {
      if (!drag || event.pointerType === 'mouse') return;
      var dx = event.clientX - drag.x, dy = event.clientY - drag.y;
      if (!drag.on) {
        if (Math.abs(dx) > 10 && Math.abs(dx) > Math.abs(dy) * 1.2) { drag.on = true; try { box.setPointerCapture(event.pointerId); } catch (e) {} } else { return; }
      }
      fromRange = false; velocity = 0;
      current = target = Math.max(0, Math.min(100, drag.start + (dx / box.getBoundingClientRect().width) * 100));
      paint();
    });
    function endDrag(event) {
      if (!drag) return;
      var d = drag; drag = null;
      if (!d.on) return;
      var dx = event.clientX - d.x;
      moveTo(Math.abs(dx) > 45 ? (dx < 0 ? 0 : 100) : d.start);
    }
    box.addEventListener('pointerup', endDrag);
    box.addEventListener('pointercancel', endDrag);
    var onMode = function () {
      tabsMode = mq.matches;
      if (tabsMode) { drag = null; fromRange = false; moveTo(target < 50 ? 0 : 100); }
    };
    if (mq.addEventListener) { mq.addEventListener('change', onMode); } else if (mq.addListener) { mq.addListener(onMode); }

    range.addEventListener('input', function () {
      fromRange = true;
      moveTo(Number(range.value));
    });
    range.addEventListener('keydown', function (event) {
      /* Keyboard steps land at once, without the spring lag. */
      if (/^(Arrow|Home|End|Page)/.test(event.key)) { velocity = 0; }
    });
    range.addEventListener('keyup', function () { current = target = Number(range.value); velocity = 0; paint(); });
    /* Вкладки «Кабинет» и «Директолог» двигают ползунок к краю */
    tabs.forEach(function (tab) {
      tab.addEventListener('click', function () { fromRange = false; moveTo(Number(tab.getAttribute('data-pos'))); });
    });

    if (reduce || !('IntersectionObserver' in window)) { current = target = home(); box.classList.add('is-live'); lived = true; paint(); return; }
    /* Сначала виден только кабинет; когда блок появляется на экране, ползунок плавно открывает уведомления справа. */
    current = target = 100;
    paint();
    var hint = new IntersectionObserver(function (entries) {
      if (!entries[entries.length - 1].isIntersecting) return;
      hint.disconnect();
      setTimeout(function () {
        STIFFNESS = 46; DAMPING = 11;
        fromRange = false;
        moveTo(home());
        setTimeout(function () { STIFFNESS = K0; DAMPING = D0; }, 2600);
      }, 650);
    }, { threshold: 0.6 });
    hint.observe(box);
  }

  /* Mobile sticky download bar: visible once the hero button leaves the screen. */
  function initDock() {
    var dock = document.querySelector('[data-dock]');
    var hero = document.querySelector('[data-hero-cta]');
    var final = document.querySelector('[data-final]');
    var demo = document.querySelector('[data-demo]');
    var footer = document.querySelector('.site-footer');
    if (!dock || !hero || !('IntersectionObserver' in window)) return;
    var heroOut = false;
    var finalIn = false;
    var demoIn = false;
    var footerIn = false;
    function render() {
      var show = heroOut && !finalIn && !demoIn && !footerIn;
      dock.classList.toggle('is-visible', show);
      dock.setAttribute('aria-hidden', show ? 'false' : 'true');
      dock.querySelector('a').tabIndex = show ? 0 : -1;
      document.body.classList.toggle('has-dock', show);
    }
    /* When several changes are delivered at once, the last one is the current state. */
    function latest(entries) { return entries[entries.length - 1]; }
    new IntersectionObserver(function (entries) {
      var e = latest(entries);
      heroOut = !e.isIntersecting && e.boundingClientRect.top < 0;
      render();
    }).observe(hero);
    if (final) {
      new IntersectionObserver(function (entries) {
        finalIn = latest(entries).isIntersecting;
        render();
      }, { threshold: 0.35 }).observe(final);
    }
    /* В блоке «Попробуйте на примере» нижняя кнопка закрыла бы телефон: она уступает место. */
    if (demo) {
      new IntersectionObserver(function (entries) {
        demoIn = latest(entries).isIntersecting;
        render();
      }, { threshold: 0.25 }).observe(demo);
    }
    /* The footer has nothing to download: the bar steps aside so it never sits on the iPhone button. */
    if (footer) {
      new IntersectionObserver(function (entries) {
        footerIn = latest(entries).isIntersecting;
        render();
      }).observe(footer);
    }
  }

  /* Conversion events for Meta Pixel / Google tag (only present after consent). */
  /* A button that leads to another page can carry the ad tags the visitor arrived with (utm_*, fbclid ...), when the owner switched it on. */
  var AD_TAGS = /^(utm_[a-z0-9_]+|fbclid|gclid|gbraid|wbraid|ttclid|yclid|msclkid|ad_id|adset_id|campaign_id|placement|site_source_name)$/i;
  function passAdTags(link) {
    if (!link.hasAttribute('data-pass-utm') || !window.URLSearchParams || !window.URL) return;
    try {
      var url = new URL(link.href, window.location.href), changed = false;
      new URLSearchParams(window.location.search).forEach(function (value, key) {
        if (AD_TAGS.test(key) && !url.searchParams.has(key)) { url.searchParams.set(key, value); changed = true; }
      });
      if (changed) link.href = url.href;
    } catch (e) {}
  }

  function initTracking() {
    document.querySelectorAll('[data-download]').forEach(function (link) {
      passAdTags(link); /* now, so that "open in new tab" and a long press carry the tags too */
      link.addEventListener('click', function (event) {
        passAdTags(link);
        /* No download link set yet (the button only scrolls up): not a lead, nothing is counted. */
        if ((link.getAttribute('href') || '').charAt(0) === '#') return;
        var place = link.getAttribute('data-download');
        var hasFb = typeof window.fbq === 'function', hasG = typeof window.gtag === 'function';
        var hasYm = !!config.ym && typeof window.ym === 'function'; /* Яндекс.Метрика (запускается после согласия на cookies) */
        /* A button that leaves for another page in this same tab waits a moment, so the event is sent before the page unloads. */
        var leaves = (hasFb || hasG || hasYm) && !link.hasAttribute('download') && link.target !== '_blank' &&
          !event.defaultPrevented && event.button === 0 && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey;
        var gone = false;
        function go() { if (!gone) { gone = true; window.location.href = link.href; } }
        if (leaves) { event.preventDefault(); setTimeout(go, 350); }
        if (hasFb) {
          window.fbq('track', 'Lead', { content_name: 'app_download', content_category: place });
        }
        if (hasYm) {
          /* Цель «app_download» в Метрике; callback — ссылка откроется, как только событие отправлено (не позже 350 мс). */
          try { window.ym(config.ym, 'reachGoal', 'app_download', { place: place }, leaves ? go : undefined); } catch (e) {}
        }
        if (hasG) {
          var params = { place: place };
          if (leaves) { params.event_callback = go; params.event_timeout = 350; }
          window.gtag('event', 'app_download', params);
        }
      });
    });
  }

  /* Tracker cookies set by Meta Pixel and Google tag: removed when the visitor withdraws consent. */
  function dropTrackerCookies() {
    var host = window.location.hostname, parts = host.split('.'), domains = [''];
    for (var i = 0; i < parts.length - 1; i++) domains.push('; domain=.' + parts.slice(i).join('.'));
    document.cookie.split(';').forEach(function (pair) {
      var name = pair.split('=')[0].trim();
      if (!/^(_fbp|_fbc|_ga|_ga_.+|_gid|_gat.*|_gcl_.+|_ym_.+|_ymab_param|yandexuid|yuidss|ymex|yabs-sid|_yasc|i|ys|gdpr|is_gdpr|is_gdpr_b|cmp\d+)$/.test(name)) return;
      domains.forEach(function (d) { document.cookie = name + '=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/' + d; });
    });
  }

  /* Cookie consent: the trackers are started in the browser after "yes" (no reload, so a form page is never re-sent).
     The footer link lets people change their mind. */
  function initConsent() {
    var banner = document.querySelector('[data-consent]');
    if (!banner) return;
    var accept = banner.querySelector('[data-consent-accept]');
    var reject = banner.querySelector('[data-consent-reject]');
    var wasYes = getCookie('direktolog_consent') === 'yes';
    if (!getCookie('direktolog_consent')) banner.hidden = false;
    if (accept) accept.addEventListener('click', function () {
      setCookie('direktolog_consent', 'yes', 180);
      banner.hidden = true;
      if (typeof window.direktologStartTracking === 'function') window.direktologStartTracking();
      wasYes = true;
    });
    if (reject) reject.addEventListener('click', function () {
      setCookie('direktolog_consent', 'no', 180);
      banner.hidden = true;
      dropTrackerCookies();
      /* unload trackers that were already running; a GET of the same address, never a re-sent form */
      if (wasYes) window.location.replace(window.location.pathname + window.location.search);
    });
    document.querySelectorAll('[data-consent-open]').forEach(function (btn) {
      btn.addEventListener('click', function () { banner.hidden = false; });
    });
  }
  /* Spring integrator (same feel as motion's spring: stiffness, damping, mass). */
  function spring(from, to, cfg, onUpdate, onDone) {
    var x = from, v = 0, last = performance.now(), id = 0, cancelled = false;
    function frame(now) {
      if (cancelled) return;
      var dt = Math.min((now - last) / 1000, 0.032);
      last = now;
      v += (-cfg.stiffness * (x - to) - cfg.damping * v) / cfg.mass * dt;
      x += v * dt;
      if (Math.abs(v) < 0.5 && Math.abs(x - to) < 0.5) { onUpdate(to); onDone && onDone(); return; }
      onUpdate(x);
      id = requestAnimationFrame(frame);
    }
    id = requestAnimationFrame(frame);
    return function cancel() { cancelled = true; cancelAnimationFrame(id); };
  }

  /* FAQ accordion: single open item, spring height, keyboard navigation (21st.dev "Accordion"). */
  function initAccordion() {
    var root = document.querySelector('[data-accordion]');
    if (!root) return;
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var cfg = { stiffness: 480, damping: 40, mass: 0.6 };
    var items = Array.prototype.map.call(root.querySelectorAll('.acc-item'), function (item) {
      return { btn: item.querySelector('.acc-btn'), panel: item.querySelector('.acc-panel'), stop: null };
    });

    function setOpen(entry, open, animate) {
      var panel = entry.panel;
      entry.btn.setAttribute('aria-expanded', String(open));
      panel.classList.toggle('is-open', open);
      if (open) { panel.removeAttribute('inert'); panel.removeAttribute('aria-hidden'); }
      else { panel.setAttribute('inert', ''); panel.setAttribute('aria-hidden', 'true'); }
      if (entry.stop) entry.stop();
      var start = panel.getBoundingClientRect().height;
      var end = open ? panel.scrollHeight : 0;
      if (!animate || reduce) { panel.style.height = open ? 'auto' : '0px'; return; }
      panel.style.height = start + 'px';
      entry.stop = spring(start, end, cfg, function (h) { panel.style.height = Math.max(0, h) + 'px'; }, function () {
        panel.style.height = open ? 'auto' : '0px';
        entry.stop = null;
      });
    }

    items.forEach(function (entry, index) {
      entry.btn.addEventListener('click', function () {
        var willOpen = entry.btn.getAttribute('aria-expanded') !== 'true';
        items.forEach(function (other) {
          if (other !== entry && other.btn.getAttribute('aria-expanded') === 'true') setOpen(other, false, true);
        });
        setOpen(entry, willOpen, true);
      });
      entry.btn.addEventListener('keydown', function (event) {
        var next = -1;
        if (event.key === 'ArrowDown') next = (index + 1) % items.length;
        else if (event.key === 'ArrowUp') next = (index - 1 + items.length) % items.length;
        else if (event.key === 'Home') next = 0;
        else if (event.key === 'End') next = items.length - 1;
        if (next >= 0) { event.preventDefault(); items[next].btn.focus(); }
      });
      setOpen(entry, index === 0, false);
    });
  }

  /* Quiet entrance for blocks: a short fade and a few pixels of lift, once, when the block scrolls into view. */
  function initReveal() {
    var items = document.querySelectorAll('[data-reveal]');
    if (!items.length) return;
    /* After the entrance finishes, drop the hook so hover transforms are never delayed. */
    function settle(el) { setTimeout(function () { el.removeAttribute('data-reveal'); el.classList.remove('is-in'); el.style.removeProperty('--i'); }, 1800); }
    if (!('IntersectionObserver' in window)) {
      items.forEach(function (el) { el.classList.add('is-in'); settle(el); });
      return;
    }
    function hostOf(el) { return el; }
    function reveal(el) { el.classList.add('is-in'); settle(el); }
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        var host = entry.target;
        if (host.hasAttribute('data-reveal')) reveal(host);
        else [].forEach.call(host.children, function (child) { if (child.hasAttribute('data-reveal')) reveal(child); });
        io.unobserve(host);
      });
    }, { rootMargin: '0px 0px -40px 0px' });
    var seen = [];
    items.forEach(function (el) {
      var host = hostOf(el);
      if (seen.indexOf(host) === -1) { seen.push(host); io.observe(host); }
    });
  }

  /* /support form: prefill phone model and Android version when the browser tells us (Android only), block double submits. */
  function initSupportForm() {
    var form = document.querySelector('[data-support-form]');
    if (!form) return;
    /* The page came back with an error: move focus to the message so screen readers read it
       (a message that is already on the page at load is not announced by itself). The keyboard does not pop up. */
    var alertBox = form.querySelector('.sp-alert');
    if (alertBox) { try { alertBox.focus({ preventScroll: true }); } catch (e) { alertBox.focus(); } }
    var device = form.querySelector('[data-fill="device"]');
    var android = form.querySelector('[data-fill="android"]');
    /* A red "fill this in" message disappears as soon as the field has a value (typed or filled in automatically). */
    function clearError(field) {
      var wrap = field.closest ? field.closest('.has-error') : null;
      var filled = field.type === 'checkbox' ? field.checked : String(field.value).trim() !== '';
      if (filled && field.checkValidity && !field.checkValidity()) filled = false; /* e.g. an e-mail without "@" is still wrong */
      if (filled && field.id === 'sp_desc' && String(field.value).trim().length < 10) filled = false;
      if (!wrap || !filled) return;
      wrap.classList.remove('has-error');
      field.removeAttribute('aria-invalid');
      var msg = wrap.querySelector('.sp-msg');
      if (msg) msg.parentNode.removeChild(msg);
    }
    function fill(field, value) {
      if (field && value && !field.value) { field.value = String(value).slice(0, 60); clearError(field); }
    }
    form.addEventListener('input', function (event) { clearError(event.target); });
    form.addEventListener('change', function (event) { clearError(event.target); });
    var ua = navigator.userAgent || '';
    if (/Android/i.test(ua)) {
      var m = ua.match(/Android\s([\d.]+);\s*([^)]+?)\)/);
      if (m) {
        fill(android, m[1].split('.')[0]);
        if (m[2] && !/^K$/.test(m[2].trim())) fill(device, m[2].replace(/\sBuild\/.*$/, '').trim());
      }
      if (navigator.userAgentData && navigator.userAgentData.getHighEntropyValues) {
        navigator.userAgentData.getHighEntropyValues(['model', 'platformVersion']).then(function (v) {
          if (v.model) fill(device, v.model);
          if (v.platformVersion) fill(android, String(v.platformVersion).split('.')[0]);
        }).catch(function () {});
      }
    }
    var submit = form.querySelector('button[type="submit"]');
    form.addEventListener('submit', function () {
      if (!submit || !form.checkValidity()) return;
      setTimeout(function () { submit.disabled = true; submit.classList.add('is-busy'); }, 0);
    });
    /* Back button (the page comes from the browser cache): the button must not stay locked. */
    window.addEventListener('pageshow', function () {
      if (submit) { submit.disabled = false; submit.classList.remove('is-busy'); }
    });
  }

  /* Blocks that are off screen stop their looping animations (saves battery and keeps scrolling smooth on phones). */
  function initPause() {
    if (!('IntersectionObserver' in window)) return;
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) { entry.target.classList.toggle('is-paused', !entry.isIntersecting); });
    }, { rootMargin: '120px 0px' });
    document.querySelectorAll('.hero, .section, .site-footer').forEach(function (el) { io.observe(el); });
  }

  /* /ios page: phone carousel (auto-rotating screens, previous / next / pause, swipe), after the 21st.dev "Phone Mockups" component. */
  function initIosCarousel() {
    var phone = document.querySelector('[data-ios-carousel]');
    var ctrl = document.querySelector('[data-ios-ctrl]');
    if (!phone || !ctrl) return;
    var slides = [].slice.call(phone.querySelectorAll('[data-slide]'));
    var tools = phone.querySelectorAll('.ap-nav-i');
    var dots = ctrl.querySelectorAll('.ios-dots i');
    var prev = ctrl.querySelector('[data-ios-prev]');
    var next = ctrl.querySelector('[data-ios-next]');
    var pauseBtn = ctrl.querySelector('[data-ios-pause]');
    var DUR = 5000, index = 0, timer = 0, inView = true;
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var paused = reduce;
    ctrl.style.setProperty('--dur', DUR + 'ms');

    function schedule() {
      clearTimeout(timer);
      if (paused || !inView || document.hidden) return;
      timer = setTimeout(function () { show(index + 1); }, DUR);
      /* The progress dot restarts with the timer, so after a pause or scrolling away it never runs ahead. */
      var dot = dots[index];
      if (dot) { dot.classList.remove('is-active'); void dot.offsetWidth; dot.classList.add('is-active'); }
    }
    function show(i) {
      index = (i + slides.length) % slides.length;
      slides.forEach(function (s, n) {
        s.classList.toggle('is-active', n === index);
        s.setAttribute('aria-hidden', n === index ? 'false' : 'true');
        if (n === index) { s.classList.remove('is-live'); void s.offsetWidth; s.classList.add('is-live'); }
      });
      dots.forEach(function (d, n) { d.classList.toggle('is-active', n === index); });
      var scr = slides[index] && slides[index].querySelector('[data-tab]');
      var tab = scr ? parseInt(scr.getAttribute('data-tab'), 10) : 0;
      tools.forEach(function (t, n) { t.classList.toggle('is-on', n === tab); });
      schedule();
    }
    function setPaused(value) {
      paused = value;
      ctrl.classList.toggle('is-paused', paused);
      /* One fixed name ("Stop the show") with a pressed state: a toggle that also renamed itself would be read as "Play, pressed". */
      pauseBtn.setAttribute('aria-label', pauseBtn.getAttribute('data-label-pause'));
      pauseBtn.setAttribute('aria-pressed', paused ? 'true' : 'false');
      pauseBtn.setAttribute('title', pauseBtn.getAttribute(paused ? 'data-label-play' : 'data-label-pause'));
      schedule();
    }
    if (prev) prev.addEventListener('click', function () { show(index - 1); });
    if (next) next.addEventListener('click', function () { show(index + 1); });
    if (pauseBtn) pauseBtn.addEventListener('click', function () { setPaused(!paused); });

    /* Swipe on the phone. */
    var startX = null;
    phone.addEventListener('pointerdown', function (e) { startX = e.clientX; });
    phone.addEventListener('pointerup', function (e) {
      if (startX === null) return;
      var dx = e.clientX - startX;
      startX = null;
      if (Math.abs(dx) > 40) show(index + (dx < 0 ? 1 : -1));
    });
    phone.addEventListener('pointercancel', function () { startX = null; });

    /* Rotate only while the phone is on screen and the tab is visible. */
    if ('IntersectionObserver' in window) {
      new IntersectionObserver(function (entries) { inView = entries[entries.length - 1].isIntersecting; schedule(); }, { threshold: 0.25 }).observe(phone);
    }
    document.addEventListener('visibilitychange', schedule);
    setPaused(paused);
    show(0);
  }

  /* /ios page: launch progress. The line and the dot travel to the current step once the block scrolls into view. */
  function initIosSteps() {
    var el = document.querySelector('[data-ios-steps]');
    if (!el) return;
    if (!('IntersectionObserver' in window)) { el.classList.add('is-in'); return; }
    var io = new IntersectionObserver(function (entries) {
      if (entries[entries.length - 1].isIntersecting) { el.classList.add('is-in'); io.disconnect(); }
    }, { threshold: 0.35 });
    io.observe(el);
  }

  /* /ios page: count the e-mail sign-up once, on the "thank you" screen. */
  function initIosForm() {
    if (!document.querySelector('[data-ios-done]')) return;
    /* Only right after a real sign-up: the server sets this short cookie with the redirect, so a bookmarked or shared
       "?sent=1" address counts nothing. */
    if (getCookie('direktolog_ios_done') !== '1') return;
    try {
      if (window.sessionStorage.getItem('direktolog_ios_lead')) return;
    } catch (e) {}
    var counted = false;
    /* A custom event, not "Lead": the Android download ads optimise on "Lead", and iPhone sign-ups must not mix into it. */
    if (typeof window.fbq === 'function') { window.fbq('trackCustom', 'IosWaitlist', { content_name: 'ios_waitlist', content_category: 'ios' }); counted = true; }
    if (typeof window.gtag === 'function') { window.gtag('event', 'ios_waitlist', { place: 'ios' }); counted = true; }
    if (config.ym && typeof window.ym === 'function') { try { window.ym(config.ym, 'reachGoal', 'ios_waitlist', { place: 'ios' }); counted = true; } catch (e) {} }
    /* Remembered only when something was really counted: without cookie consent nothing is sent, and a later "yes" must still count the visit. */
    if (counted) {
      try { window.sessionStorage.setItem('direktolog_ios_lead', '1'); } catch (e) {}
      document.cookie = 'direktolog_ios_done=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/';
    }
  }


  /* ---------- Движение: оживающие экраны, закреплённый телефон, интерактивный пример ---------- */
  var REDUCE = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);

  /* 1 840 000 -> «1 840 000» с неразрывными пробелами */
  function fmtNum(n) { return String(Math.round(n)).replace(/\B(?=(\d{3})+(?!\d))/g, ' '); }

  /* Число набегает от нуля (образец 21st.dev: Number Ticker). Конечное значение уже стоит в разметке. */
  function countUp(el) {
    var end = parseInt(el.getAttribute('data-count'), 10);
    if (isNaN(end) || REDUCE) return;
    var t0 = null, dur = 1100;
    el.textContent = fmtNum(0);
    function frame(t) {
      if (t0 === null) t0 = t;
      var k = Math.min(1, (t - t0) / dur);
      el.textContent = fmtNum(end * (1 - Math.pow(1 - k, 3)));
      if (k < 1) requestAnimationFrame(frame); else el.textContent = fmtNum(end);
    }
    requestAnimationFrame(frame);
  }

  /* Экраны с графиками и числами «оживают», когда попадают в окно (стили: .is-live в style.css). */
  function initLive() {
    var targets = Array.prototype.slice.call(document.querySelectorAll('.mock'));
    function live(el) {
      el.classList.add('is-live');
      Array.prototype.forEach.call(el.querySelectorAll('[data-count]'), countUp);
    }
    if (!('IntersectionObserver' in window)) { targets.forEach(function (el) { el.classList.add('is-live'); }); return; }
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        live(entry.target);
        io.unobserve(entry.target);
      });
    }, { rootMargin: '0px 0px -12% 0px', threshold: 0.15 });
    targets.forEach(function (el) { io.observe(el); });
  }

  /* История «Возможности»: сцена закрепляется на экране, а пока листаешь, меняются шаг слева и экран в телефоне справа
     (образец: Sticky Content Wrapper). Без скрипта шаги просто идут подряд (CSS: .story-sec:not(.is-ready)). */
  function initStory() {
    var root = document.querySelector('[data-story]');
    if (!root) return;
    var track = root.querySelector('[data-story-track]');
    var stage = root.querySelector('.story-stage');
    var slides = Array.prototype.slice.call(root.querySelectorAll('.st-slide'));
    var screens = Array.prototype.slice.call(root.querySelectorAll('.sc-slide'));
    var segs = Array.prototype.slice.call(root.querySelectorAll('.st-seg'));
    var tabs = Array.prototype.slice.call(root.querySelectorAll('.ap-nav-i'));
    var n = slides.length;
    if (!track || !stage || !n || screens.length !== n) return;
    var cur = -1, started = false, queued = false;
    /* Телефон «на боку» (низкий экран): закреплённая сцена не помещается, шаги идут просто подряд, как без скрипта. */
    var LOW = window.matchMedia ? window.matchMedia('(max-height: 520px) and (orientation: landscape)') : { matches: false };
    var on = !LOW.matches;
    slides.concat(screens).forEach(function (el) { el.classList.remove('is-active'); });
    if (on) root.classList.add('is-ready');

    function clamp(v, lo, hi) { return Math.max(lo, Math.min(hi, v)); }
    function metrics() {
      var rect = track.getBoundingClientRect();
      return { top: rect.top, total: track.offsetHeight - stage.offsetHeight };
    }
    function setStep(i) {
      if (i === cur || i < 0 || i >= n) return;
      cur = i;
      root.setAttribute('data-step', String(i));
      slides.forEach(function (el, k) { el.classList.toggle('is-active', k === i); el.classList.toggle('is-past', k < i); });
      screens.forEach(function (el, k) { el.classList.toggle('is-active', k === i); el.classList.toggle('is-past', k < i); });
      var scr = screens[i].querySelector('[data-tab]');
      var tab = scr ? parseInt(scr.getAttribute('data-tab'), 10) : 0;
      tabs.forEach(function (t, k) { t.classList.toggle('is-on', k === tab); });
      /* Экран проигрывается заново: нажатия, числа, графики */
      screens[i].classList.remove('is-live');
      void screens[i].offsetWidth;
      screens[i].classList.add('is-live');
      Array.prototype.forEach.call(screens[i].querySelectorAll('[data-count]'), countUp);
    }
    function update() {
      queued = false;
      if (!on) return;
      var m = metrics();
      var p = m.total > 0 ? clamp(-m.top / m.total, 0, 1) : 0;
      var f = p * n, idx = Math.min(n - 1, Math.floor(f));
      root.style.setProperty('--p', p.toFixed(4));
      segs.forEach(function (sg, k) { sg.style.setProperty('--k', (k < idx ? 1 : (k === idx ? f - idx : 0)).toFixed(3)); });
      if (started) setStep(idx);
    }
    function go(i) {
      var m = metrics();
      var y = window.pageYOffset + m.top + ((i + 0.5) / n) * m.total;
      window.scrollTo({ top: y, behavior: REDUCE ? 'auto' : 'smooth' });
    }
    function queue() { if (!queued) { queued = true; requestAnimationFrame(update); } }

    segs.forEach(function (sg, k) { sg.addEventListener('click', function () { go(k); }); });
    /* Клавиатура: фокус на кнопке скрытого шага переключает историю на этот шаг */
    slides.forEach(function (sl, k) { sl.addEventListener('focusin', function () { if (k !== cur) go(k); }); });
    window.addEventListener('scroll', queue, { passive: true });
    window.addEventListener('resize', queue);
    if ('IntersectionObserver' in window) {
      var io = new IntersectionObserver(function (entries) {
        if (!entries[entries.length - 1].isIntersecting || started) return;
        started = true; io.disconnect(); update();
      }, { threshold: 0.3 });
      io.observe(stage);
    } else { started = true; }
    var onLow = function () {
      on = !LOW.matches;
      root.classList.toggle('is-ready', on);
      if (on) { cur = -1; update(); } else { slides.concat(screens).forEach(function (el) { el.classList.remove('is-active', 'is-past'); }); }
    };
    if (LOW.addEventListener) { LOW.addEventListener('change', onLow); } else if (LOW.addListener) { LOW.addListener(onLow); }
    update();
  }

  /* «Попробуйте на примере»: стопка уведомлений, кнопки работают; счётчик утечки идёт, пока слив не заблокирован. */
  function initDemo() {
    var root = document.querySelector('[data-demo]');
    if (!root) return;
    var stack = root.querySelector('[data-dm-stack]');
    var cards = Array.prototype.slice.call(stack.querySelectorAll('[data-demo-card]'));
    var toast = root.querySelector('[data-dm-toast]');
    var done = root.querySelector('[data-dm-done]');
    var numEl = root.querySelector('[data-dm-leak]');
    var stateEl = root.querySelector('[data-dm-state]');
    var cntEl = root.querySelector('[data-dm-count]');
    var segs = Array.prototype.slice.call(root.querySelectorAll('[data-dm-seg]'));
    var again = root.querySelector('[data-dm-again]');
    var meter = root.querySelector('.dm-meter');
    var textLeak = meter.getAttribute('data-text-leak') || '';
    var textStop = meter.getAttribute('data-text-stopped') || '';
    var START = 1612, RATE = 7.3;
    var queue = [], leak = START, stopped = false, handled = 0, visible = false, last = 0, raf = 0, toastTimer = 0;

    function paint() { numEl.textContent = fmtNum(leak); }
    function layout() {
      queue.forEach(function (c, i) {
        c.style.setProperty('--i', i);
        c.classList.toggle('is-front', i === 0);
        if (i === 0) c.removeAttribute('inert'); else c.setAttribute('inert', '');
      });
    }
    function say(msg) {
      toast.textContent = msg;
      toast.classList.add('is-show');
      clearTimeout(toastTimer);
      toastTimer = setTimeout(function () { toast.classList.remove('is-show'); }, 1900);
    }
    function reset() {
      cards.forEach(function (c) { c.classList.remove('is-out-ok', 'is-out-skip'); c.hidden = false; });
      queue = cards.slice();
      leak = START; stopped = false; handled = 0;
      done.hidden = true; again.hidden = true;
      root.classList.remove('is-stopped', 'is-done');
      stateEl.textContent = textLeak;
      segs.forEach(function (sg) { sg.classList.remove('is-on'); });
      cntEl.textContent = '0';
      toast.classList.remove('is-show');
      paint(); layout();
    }
    function finish() {
      done.hidden = false;
      again.hidden = false;
      toast.classList.remove('is-show');
      /* Человек всё прошёл: главная кнопка на пару секунд привлекает внимание */
      root.classList.add('is-done');
      setTimeout(function () { root.classList.remove('is-done'); }, 4200);
    }
    stack.addEventListener('click', function (event) {
      var btn = event.target.closest ? event.target.closest('[data-demo-act]') : null;
      if (!btn) return;
      var card = btn.closest('[data-demo-card]');
      if (!card || card !== queue[0]) return;
      var ok = btn.getAttribute('data-demo-act') === 'ok';
      card.classList.add(ok ? 'is-out-ok' : 'is-out-skip');
      card.classList.remove('is-front');
      card.setAttribute('inert', '');
      queue.shift();
      handled += 1;
      cntEl.textContent = String(handled);
      if (segs[handled - 1]) segs[handled - 1].classList.add('is-on');
      if (ok && card.hasAttribute('data-leak')) {
        stopped = true;
        root.classList.add('is-stopped');
        stateEl.textContent = textStop;
      }
      layout();
      say(card.getAttribute(ok ? 'data-ok' : 'data-skip') || '');
      setTimeout(function () {
        card.hidden = true;
        if (!queue.length) finish();
      }, REDUCE ? 0 : 520);
      /* Фокус переходит на следующую карточку, чтобы клавиатуру не «теряло». */
      var nextBtn = queue[0] ? queue[0].querySelector('[data-demo-act]') : null;
      if (nextBtn) { try { nextBtn.focus({ preventScroll: true }); } catch (e) { nextBtn.focus(); } }
    });
    again.addEventListener('click', function () {
      reset();
      var first = queue[0] ? queue[0].querySelector('[data-demo-act]') : null;
      if (first) { try { first.focus({ preventScroll: true }); } catch (e) { first.focus(); } }
    });

    function tick(now) {
      if (!last) last = now;
      var dt = Math.min((now - last) / 1000, 0.1);
      last = now;
      if (!stopped) { leak += dt * RATE; paint(); }
      raf = visible ? requestAnimationFrame(tick) : 0;
    }
    if ('IntersectionObserver' in window && !REDUCE) {
      new IntersectionObserver(function (entries) {
        visible = entries[entries.length - 1].isIntersecting;
        if (visible && !raf) { last = 0; raf = requestAnimationFrame(tick); }
      }, { threshold: 0.2 }).observe(root);
    }
    reset();
  }

  /* Первый экран: телефон слегка наклоняется за курсором (только мышь, без «спокойного режима»). */
  function initHeroFx() {
    var hero = document.querySelector('[data-hero]');
    if (!hero || REDUCE || !window.matchMedia('(hover: hover) and (pointer: fine)').matches) return;
    var stage = hero.querySelector('[data-stage]');
    if (!stage) return;
    var raf = 0, ev = null;
    function clamp(v) { return Math.max(-1, Math.min(1, v)); }
    hero.addEventListener('pointermove', function (event) {
      ev = event;
      if (raf) return;
      raf = requestAnimationFrame(function () {
        raf = 0;
        var r = hero.getBoundingClientRect();
        var s = stage.getBoundingClientRect();
        stage.style.setProperty('--px', clamp((ev.clientX - (s.left + s.width / 2)) / (r.width / 2)).toFixed(3));
        stage.style.setProperty('--py', clamp((ev.clientY - (s.top + s.height / 2)) / (r.height / 2)).toFixed(3));
      });
    });
    hero.addEventListener('pointerleave', function () {
      stage.style.setProperty('--px', 0); stage.style.setProperty('--py', 0);
    });
  }

  /* «Проверка» кабинета в первом экране: зелёная линия идёт по таблице, строки без заявок краснеют, внизу набегает сумма.
     Играет, пока сцена на экране, и повторяется. Без скрипта и в «спокойном режиме» видно итоговый кадр. */
  function initScan() {
    var box = document.querySelector('[data-scan] .scan');
    if (!box || REDUCE || !('IntersectionObserver' in window)) return;
    var totalEl = box.querySelector('[data-scan-total]');
    var timers = [], running = false, raf = 0;
    var NB = ' ';
    function at(ms, fn) { timers.push(setTimeout(fn, ms)); }
    function stop() { timers.forEach(clearTimeout); timers = []; cancelAnimationFrame(raf); }
    function fmt(n) { return String(Math.round(n)).replace(/\B(?=(\d{3})+(?!\d))/g, NB) + NB + '₽'; }
    function count(to) {
      var t0 = performance.now(), D = 1100;
      (function step(now) {
        var k = Math.min((now - t0) / D, 1), e = 1 - Math.pow(1 - k, 3);
        totalEl.textContent = fmt(to * e);
        if (k < 1) raf = requestAnimationFrame(step);
      })(t0);
    }
    function cycle() {
      stop();
      box.classList.add('is-live');
      box.classList.remove('is-scan', 'is-flag-a', 'is-flag-b', 'is-total');
      totalEl.textContent = fmt(0);
      at(700, function () { box.classList.add('is-scan'); });
      at(700 + 3400 * 0.3, function () { box.classList.add('is-flag-a'); });
      at(700 + 3400 * 0.9, function () { box.classList.add('is-flag-b'); });
      at(4400, function () { box.classList.add('is-total'); count(6140); });
      at(11200, cycle);
    }
    new IntersectionObserver(function (entries) {
      var on = entries[entries.length - 1].isIntersecting;
      if (on && !running) { running = true; cycle(); }
      if (!on && running) { running = false; stop(); }
    }, { threshold: 0.25 }).observe(box);
  }

  /* Живое свечение за первым экраном: мягкие цветные пятна плывут по шуму. Один фрагментный шейдер, без библиотек.
     Рисуем в половинном разрешении, останавливаемся за экраном и при скрытой вкладке; без WebGL остаётся CSS-свечение. */
  /* Активный пункт меню: подсвечиваем раздел, который сейчас на экране (лиловая «таблетка», как в меню Яндекс Пэй) */
  function initSpy() {
    if (!('IntersectionObserver' in window)) return;
    var links = [].slice.call(document.querySelectorAll('.nav a[href*="#"]'));
    var map = [];
    links.forEach(function (a) {
      var id = (a.hash || '').slice(1), el = id && document.getElementById(id);
      if (el) map.push({ a: a, el: el });
    });
    if (!map.length) return;
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (e) {
        map.forEach(function (m) {
          if (m.el !== e.target) return;
          if (e.isIntersecting) m.a.setAttribute('aria-current', 'true'); else m.a.removeAttribute('aria-current');
        });
      });
    }, { rootMargin: '-40% 0px -55% 0px' });
    map.forEach(function (m) { io.observe(m.el); });
  }

  function initGlow() {
    var canvas = document.querySelector('[data-gl]');
    if (!canvas) return;
    var bg = canvas.parentNode;
    var gl = null;
    try { gl = canvas.getContext('webgl', { antialias: false, alpha: false, powerPreference: 'low-power' }); } catch (e) { gl = null; }
    if (!gl) return;
    var vs = 'attribute vec2 p;void main(){gl_Position=vec4(p,0.,1.);}';
    var fs = 'precision mediump float;uniform vec2 uRes;uniform float uT;'
      + 'float h(vec2 p){return fract(sin(dot(p,vec2(127.1,311.7)))*43758.5453);}'
      + 'float n(vec2 p){vec2 i=floor(p),f=fract(p);f=f*f*(3.-2.*f);return mix(mix(h(i),h(i+vec2(1.,0.)),f.x),mix(h(i+vec2(0.,1.)),h(i+vec2(1.,1.)),f.x),f.y);}'
      + 'float fbm(vec2 p){float v=0.,a=.5;for(int i=0;i<4;i++){v+=a*n(p);p*=2.03;a*=.5;}return v;}'
      + 'void main(){'
      + 'vec2 uv=gl_FragCoord.xy/uRes;float asp=uRes.x/uRes.y;vec2 p=vec2((uv.x-.5)*asp,uv.y-.5);float t=uT*.05;'
      + 'vec2 q=vec2(fbm(p*1.7+t),fbm(p*1.7+vec2(5.2,1.3)-t));vec2 w=p+(q-.5)*.6;'
      + 'float g1=smoothstep(.78,0.,length((w-vec2(.28*asp,-.12+.04*sin(t*5.)))*vec2(.8,1.)));'
      + 'float g2=smoothstep(.85,0.,length(w-vec2(-.5*asp,.46)));'
      + 'float g3=smoothstep(.62,0.,length(w-vec2(.52*asp,.6+.05*cos(t*4.))));'
      + 'float g4=smoothstep(.6,0.,length(w-vec2(-.05*asp,.1+.06*sin(t*6.))));'
      + 'vec3 col=vec3(.969,.902,.929);'
      + 'float k=mix(.8,1.,smoothstep(.6,1.4,asp));'
      + 'col=mix(col,vec3(.976,.725,.827),clamp(g2*g2*1.5*k,0.,1.));'
      + 'col=mix(col,vec3(.706,.824,.973),clamp(g3*g3*1.6*k,0.,1.));'
      + 'col=mix(col,vec3(.965,.922,.788),clamp(g1*g1*1.3*k,0.,1.));'
      + 'col=mix(col,vec3(.863,.816,.984),clamp(g4*g4*.8*k,0.,1.));'
      + 'col+=(h(gl_FragCoord.xy+uT)-.5)*.01;'
      + 'gl_FragColor=vec4(col,1.);}';
    function mk(type, src) {
      var sh = gl.createShader(type);
      gl.shaderSource(sh, src); gl.compileShader(sh);
      return gl.getShaderParameter(sh, gl.COMPILE_STATUS) ? sh : null;
    }
    var v = mk(gl.VERTEX_SHADER, vs), f = mk(gl.FRAGMENT_SHADER, fs);
    if (!v || !f) return;
    var pr = gl.createProgram();
    gl.attachShader(pr, v); gl.attachShader(pr, f); gl.linkProgram(pr);
    if (!gl.getProgramParameter(pr, gl.LINK_STATUS)) return;
    gl.useProgram(pr);
    var buf = gl.createBuffer();
    gl.bindBuffer(gl.ARRAY_BUFFER, buf);
    gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 3, -1, -1, 3]), gl.STATIC_DRAW);
    var loc = gl.getAttribLocation(pr, 'p');
    gl.enableVertexAttribArray(loc);
    gl.vertexAttribPointer(loc, 2, gl.FLOAT, false, 0, 0);
    var uRes = gl.getUniformLocation(pr, 'uRes'), uT = gl.getUniformLocation(pr, 'uT');
    var t0 = performance.now(), raf = 0, visible = true, W = 0, H = 0;
    function size() {
      var k = Math.min(window.devicePixelRatio || 1, 1) * 0.5;
      var w = Math.max(2, Math.round(canvas.clientWidth * k)), hh = Math.max(2, Math.round(canvas.clientHeight * k));
      if (w !== W || hh !== H) { W = w; H = hh; canvas.width = W; canvas.height = H; gl.viewport(0, 0, W, H); }
    }
    function draw(now) {
      size();
      gl.uniform2f(uRes, W, H);
      gl.uniform1f(uT, REDUCE ? 12 : (now - t0) / 1000 + 12);
      gl.drawArrays(gl.TRIANGLES, 0, 3);
    }
    function loop(now) { draw(now); raf = (visible && !document.hidden) ? requestAnimationFrame(loop) : 0; }
    draw(t0);
    bg.classList.add('has-gl');
    if (REDUCE) return;
    function kick() { if (!raf && visible && !document.hidden) raf = requestAnimationFrame(loop); }
    if ('IntersectionObserver' in window) {
      new IntersectionObserver(function (entries) { visible = entries[entries.length - 1].isIntersecting; kick(); }).observe(bg);
    }
    document.addEventListener('visibilitychange', kick);
    window.addEventListener('resize', function () { if (!raf) draw(performance.now()); });
    kick();
  }

  /* Заголовки: слова выезжают по одному (стили: [data-split] в style.css). Разметка не меняется, меняется только обёртка слов. */
  function initSplit() {
    Array.prototype.forEach.call(document.querySelectorAll('[data-split]'), function (el) {
      var idx = 0;
      (function walk(node) {
        Array.prototype.slice.call(node.childNodes).forEach(function (ch) {
          if (ch.nodeType === 3) {
            var frag = document.createDocumentFragment();
            ch.nodeValue.split(/(\s+)/).forEach(function (part) {
              if (!part) return;
              if (/^\s+$/.test(part)) { frag.appendChild(document.createTextNode(' ')); return; }
              var w = document.createElement('span'), inner = document.createElement('span');
              w.className = 'w';
              inner.textContent = part;
              inner.style.setProperty('--wi', idx++);
              w.appendChild(inner);
              frag.appendChild(w);
            });
            node.replaceChild(frag, ch);
          } else if (ch.nodeType === 1 && ch.nodeName !== 'BR') { walk(ch); }
        });
      })(el);
    });
  }

  /* Большие кнопки слегка тянутся к курсору. */
  function initMagnet() {
    if (REDUCE || !window.matchMedia('(hover: hover) and (pointer: fine)').matches) return;
    Array.prototype.forEach.call(document.querySelectorAll('.btn-xl, .btn-lg.btn-primary'), function (btn) {
      btn.addEventListener('pointermove', function (event) {
        var r = btn.getBoundingClientRect();
        btn.style.setProperty('--tx', (((event.clientX - r.left) / r.width - 0.5) * 12).toFixed(1) + 'px');
        btn.style.setProperty('--ty', (((event.clientY - r.top) / r.height - 0.5) * 9).toFixed(1) + 'px');
      });
      btn.addEventListener('pointerleave', function () { btn.style.removeProperty('--tx'); btn.style.removeProperty('--ty'); });
    });
  }

  /* Тонкая полоса прогресса прокрутки под шапкой. */
  function initProgress() {
    var bar = document.querySelector('[data-scroll-bar]');
    if (!bar) return;
    var queued = false;
    function update() {
      queued = false;
      var max = document.documentElement.scrollHeight - window.innerHeight;
      bar.style.setProperty('--p', max > 0 ? Math.min(1, Math.max(0, window.scrollY / max)).toFixed(4) : 0);
    }
    window.addEventListener('scroll', function () { if (!queued) { queued = true; requestAnimationFrame(update); } }, { passive: true });
    update();
  }

  /* Мягкая подсветка карточки под курсором. */
  function initTileSpot() {
    Array.prototype.forEach.call(document.querySelectorAll('.tile'), function (tile) {
      tile.addEventListener('pointermove', function (event) {
        var r = tile.getBoundingClientRect();
        tile.style.setProperty('--mx', (event.clientX - r.left) + 'px');
        tile.style.setProperty('--my', (event.clientY - r.top) + 'px');
      });
    });
  }

  /* Кнопка «Попробовать».
     Телефон: ссылка ведёт на файл, он скачивается, а кнопка на несколько секунд пишет «Загрузка началась» (тихая загрузка иначе выглядит как «ничего не произошло»).
     Компьютер (есть мышь): приложение ставится на телефон, поэтому вместо скачивания открывается окно с QR-кодом на ту же ссылку.
     Генератор кода (qr.js) грузится только на компьютере. Если код сделать не удалось (скрипт не загрузился, ссылка слишком длинная, старый браузер),
     кнопка работает как обычная ссылка. Запускается раньше initTracking: на компьютере нажатие считается как «app_qr», а не как скачивание. */
  function initDownloadFx() {
    var links = Array.prototype.slice.call(document.querySelectorAll('a[data-download]'));
    if (!links.length) return;
    var live = null;

    function announce(text) {
      if (!live) {
        live = document.createElement('div');
        live.className = 'screen-reader-text';
        live.setAttribute('role', 'status');
        document.body.appendChild(live);
      }
      live.textContent = '';
      setTimeout(function () { live.textContent = text; }, 40);
    }
    function absolute(href) {
      try { return new URL(href, window.location.href).href; } catch (e) { return ''; }
    }
    function trackQr(place) {
      try { if (typeof window.fbq === 'function') window.fbq('trackCustom', 'AppQr', { content_category: place }); } catch (e) {}
      try { if (config.ym && typeof window.ym === 'function') window.ym(config.ym, 'reachGoal', 'app_qr', { place: place }); } catch (e) {}
      try { if (typeof window.gtag === 'function') window.gtag('event', 'app_qr', { place: place }); } catch (e) {}
    }

    /* 1. Компьютер: окно с QR-кодом */
    var desktop = window.matchMedia ? window.matchMedia('(hover: hover) and (pointer: fine)') : { matches: false };
    var canQr = !!config.qr && typeof window.HTMLDialogElement === 'function';
    var state = 0, queue = [], bypass = false, dialog = null;

    function withQr(ok, fail) {
      if (window.dlQr) { ok(); return; }
      if (state === 3) { fail(); return; }
      queue.push({ ok: ok, fail: fail });
      if (state === 1) return;
      state = 1;
      var s = document.createElement('script');
      s.src = config.qr;
      s.async = true;
      s.onload = function () {
        state = window.dlQr ? 2 : 3;
        queue.splice(0).forEach(function (q) { (state === 2 ? q.ok : q.fail)(); });
      };
      s.onerror = function () { state = 3; queue.splice(0).forEach(function (q) { q.fail(); }); };
      document.head.appendChild(s);
    }
    function buildDialog() {
      var t = config.qrText || {};
      dialog = document.createElement('dialog');
      dialog.className = 'qr-dialog';
      dialog.setAttribute('aria-labelledby', 'qr-title');
      dialog.innerHTML = '<div class="qr-in"><button type="button" class="qr-x"><svg class="ic" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg></button>' +
        '<span class="qr-img" aria-hidden="true"></span><h2 id="qr-title"></h2><p></p></div>';
      dialog.querySelector('h2').textContent = t.title || '';
      dialog.querySelector('p').textContent = t.text || '';
      var x = dialog.querySelector('.qr-x');
      x.setAttribute('aria-label', t.close || '');
      x.addEventListener('click', function () { dialog.close(); });
      /* Нажатие мимо карточки (на затемнённый фон) закрывает окно */
      dialog.addEventListener('click', function (event) { if (event.target === dialog) dialog.close(); });
      document.body.appendChild(dialog);
    }
    function openDialog(url) {
      var svg = window.dlQr.svg(url);
      if (!svg) return false; /* ссылка длиннее, чем помещается в код */
      if (!dialog) buildDialog();
      dialog.querySelector('.qr-img').innerHTML = svg;
      try { dialog.showModal(); } catch (e) { return false; }
      return true;
    }

    links.forEach(function (link) {
      link.addEventListener('click', function (event) {
        if (bypass || !canQr || !desktop.matches) return;
        if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return; /* «открыть в новой вкладке» остаётся как есть */
        if ((link.getAttribute('href') || '').charAt(0) === '#') return; /* ссылка ещё не задана: кнопка просто прокручивает вверх */
        event.preventDefault();
        event.stopImmediatePropagation();
        passAdTags(link);
        var place = link.getAttribute('data-download') || '';
        var url = absolute(link.getAttribute('href'));
        function fallback() { bypass = true; link.click(); bypass = false; }
        withQr(function () { if (openDialog(url)) trackQr(place); else fallback(); }, fallback);
      });
    });

    /* Скрипт с генератором подгружаем заранее, пока человек читает: к нажатию он уже на месте */
    var warmed = false;
    function warm() {
      if (warmed || !canQr || !desktop.matches) return;
      warmed = true;
      var idle = window.requestIdleCallback || function (fn) { return setTimeout(fn, 1200); };
      idle(function () { withQr(function () {}, function () {}); });
    }
    warm();
    if (desktop.addEventListener) desktop.addEventListener('change', warm);

    /* 2. Телефон: «Загрузка началась» */
    var CHECK = '<path d="M5 12.5l4.5 4.5L19 7"/>';
    links.forEach(function (link) {
      var done = link.getAttribute('data-done');
      var label = link.querySelector('span');
      var icon = link.querySelector('.ic-download');
      if (!done || !label) return;
      var timer = 0, saved = null;
      function restore() {
        if (!saved) return;
        label.textContent = saved.text;
        if (icon) icon.innerHTML = saved.icon;
        link.style.minWidth = '';
        link.classList.remove('is-done');
        saved = null;
      }
      link.addEventListener('click', function () {
        if (!saved) {
          saved = { text: label.textContent, icon: icon ? icon.innerHTML : '' };
          link.style.minWidth = link.offsetWidth + 'px'; /* кнопка не прыгает, если новая подпись чуть длиннее */
        }
        label.textContent = done;
        if (icon) icon.innerHTML = CHECK;
        link.classList.add('is-done');
        announce(done);
        clearTimeout(timer);
        timer = setTimeout(restore, 3800);
      });
    });
  }

  /* Each part starts on its own: if one fails on an unusual browser, the others (the cookie banner above all) still work. */
  [initSplit, initPause, initIosCarousel, initIosSteps, initIosForm, initSupportForm, initReveal, initAccordion,
    initHeader, initLanguage, initCompare, initDock, initDownloadFx, initTracking, initConsent,
    initLive, initStory, initDemo, initHeroFx, initGlow, initScan, initSpy, initProgress, initTileSpot, initMagnet].forEach(function (start) {
    try { start(); } catch (error) { if (window.console && console.error) console.error(error); }
  });
})();
