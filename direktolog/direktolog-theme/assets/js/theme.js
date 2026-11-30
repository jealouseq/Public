(function () {
  'use strict';

  /* The header marks the page "js" at once; if this file is late (slow in-app browser, a cache plugin that delays scripts)
     a watchdog there removes the mark so nothing stays hidden. When the script does run, the mark is set (again). */
  /* Скрипт пришёл позже сторожа (медленная сеть): блоки уже показаны, второй раз их не прячем, иначе сцена первого экрана
     исчезает и появляется заново. Метка ставится до класса js, чтобы между ними не было кадра с невидимыми блоками. */
  if (!document.documentElement.classList.contains('js')) {
    Array.prototype.forEach.call(document.querySelectorAll('[data-reveal]'), function (el) { el.classList.add('is-in'); });
  }
  document.documentElement.classList.add('js', 'dl-ready');

  var config = window.direktologConfig || {};
  /* Номер счётчика Метрики приходит из PHP строкой, а ym() ждёт число (как при инициализации) */
  if (config.ym) config.ym = parseInt(config.ym, 10) || 0;
  var ALLOWED_LANGS = ['ru']; /* добавьте коды языков, когда они появятся в теме */

  function setCookie(name, value, days) {
    var expires = new Date(Date.now() + days * 864e5).toUTCString();
    document.cookie = name + '=' + encodeURIComponent(value) + '; expires=' + expires + '; path=/; SameSite=Lax';
  }
  function getCookie(name) {
    var match = document.cookie.match(new RegExp('(?:^|; )' + name + '=([^;]*)'));
    return match ? decodeURIComponent(match[1]) : '';
  }

  /* Header: gets a hairline border (on a computer, the floating look) once the page scrolls. It never hides itself. */
  function initHeader() {
    var header = document.querySelector('[data-header]');
    if (!header) return;
    /* Шапка не прячется при прокрутке: на телефоне она уезжает вместе со страницей (CSS), на компьютере плавает сверху */
    function update() {
      header.classList.toggle('is-scrolled', window.scrollY > 8);
    }
    update();
    /* Не чаще одного раза за кадр: иначе на телефоне каждое событие прокрутки пересчитывает раскладку */
    var queued = false;
    window.addEventListener('scroll', function () {
      if (queued) return;
      queued = true;
      requestAnimationFrame(function () { queued = false; update(); });
    }, { passive: true });
  }

  /* Language menu: remember the choice, close on outside click. */
  function initLanguage() {
    /* Opened through a language address (/ru/): remember it, so the legal pages and later visits stay in the same language. */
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

  /* iPhone / iPad: the Android app cannot be installed there, so every «Попробовать» leads to the /ios page
     (the page itself is cached for everyone, so the switch is made here, in the browser). Not counted as a download. */
  var IOS = /iP(hone|ad|od)/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
  function initIosLinks() {
    if (!IOS) return;
    document.querySelectorAll('a[data-download][data-ios]').forEach(function (link) {
      /* Страница iPhone: кнопка «Скачать для Android» вела бы на эту же страницу, вместо неё подсказка */
      var box = link.closest('.ios-android'), hint = box && box.querySelector('[data-ios-hint]');
      if (box) { link.hidden = true; if (hint) hint.hidden = false; return; }
      link.setAttribute('href', link.getAttribute('data-ios'));
      ['download', 'data-done', 'target', 'data-pass-utm'].forEach(function (a) { link.removeAttribute(a); });
      link.setAttribute('data-ios-on', '');
    });
  }

  /* Phone / tablet menu (a <details>): closes after a tap on a link or outside it. */
  function initMenu() {
    var menu = document.querySelector('[data-menu]');
    if (!menu) return;
    var root = document.documentElement;
    var wide = window.matchMedia ? window.matchMedia('(min-width: 1024px)') : null;
    /* Открытое меню: страница под ним притемнена и не прокручивается */
    menu.addEventListener('toggle', function () { root.classList.toggle('menu-open', menu.hasAttribute('open')); });
    window.addEventListener('pagehide', function () { menu.removeAttribute('open'); root.classList.remove('menu-open'); }); /* «Назад» не вернёт притемнённую страницу с открытым меню */
    if (wide) { var shut = function () { if (wide.matches) menu.removeAttribute('open'); }; if (wide.addEventListener) wide.addEventListener('change', shut); else if (wide.addListener) wide.addListener(shut); }
    menu.addEventListener('click', function (event) { if (event.target.closest && event.target.closest('a')) menu.removeAttribute('open'); });
    /* Клавиатура: Tab увёл фокус из открытого меню на притемнённую страницу — меню закрывается, страница снова прокручивается */
    menu.addEventListener('focusout', function (event) { if (menu.hasAttribute('open') && event.relatedTarget && !menu.contains(event.relatedTarget)) menu.removeAttribute('open'); });
    /* и pointerdown: Safari на iPhone не присылает click по нажатию на пустое место страницы (как у выбора языка выше) */
    ['click', 'pointerdown'].forEach(function (type) {
      document.addEventListener(type, function (event) { if (menu.hasAttribute('open') && !menu.contains(event.target)) menu.removeAttribute('open'); }, { passive: true });
    });
    document.addEventListener('keydown', function (event) { if (event.key === 'Escape' && menu.hasAttribute('open')) { menu.removeAttribute('open'); var s = menu.querySelector('summary'); if (s) s.focus(); } });
  }

  /* На телефоне плитки, «Кому подойдёт» и шаги листаются вбок: под лентой точки (сколько карточек и где вы),
     ленту можно прокрутить стрелками с клавиатуры. */
  function initRails() {
    var mq = window.matchMedia ? window.matchMedia('(max-width: 640.98px)') : { matches: false };
    document.querySelectorAll('.tiles, .aud-grid').forEach(function (rail) {
      var items = Array.prototype.slice.call(rail.children);
      if (items.length < 2) return;
      var sec = rail.closest('section');
      var title = sec ? sec.querySelector('.section-title') : null;
      var dots = document.createElement('div');
      dots.className = 'rail-dots';
      dots.setAttribute('aria-hidden', 'true');
      items.forEach(function () { dots.appendChild(document.createElement('i')); });
      rail.parentNode.insertBefore(dots, rail.nextSibling);
      function mark() {
        var x = rail.scrollLeft, best = 0, d = Infinity;
        items.forEach(function (it, k) { var dd = Math.abs(it.offsetLeft - rail.offsetLeft - x); if (dd < d) { d = dd; best = k; } });
        /* лента докручена до конца: горит последняя точка (когда видно больше одной карточки, последняя до левого края не доезжает) */
        if (x > 2 && x >= rail.scrollWidth - rail.clientWidth - 2) best = items.length - 1;
        Array.prototype.forEach.call(dots.children, function (dot, k) { dot.classList.toggle('is-on', k === best); });
      }
      function setup() {
        if (mq.matches) {
          rail.setAttribute('tabindex', '0');
          rail.setAttribute('role', 'region');
          if (title) rail.setAttribute('aria-label', title.textContent.trim());
        } else {
          ['tabindex', 'role', 'aria-label'].forEach(function (a) { rail.removeAttribute(a); });
        }
        mark();
      }
      rail.addEventListener('scroll', function () { window.requestAnimationFrame(mark); }, { passive: true });
      if (mq.addEventListener) mq.addEventListener('change', setup);
      setup();
    });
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
    var ctaIn = 0;
    function render() {
      var show = heroOut && !finalIn && !demoIn && !footerIn && !ctaIn;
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
    /* Такая же кнопка уже видна в самом блоке («Для своего бизнеса», «Что ещё внутри»): нижняя уступает, две одинаковые
       кнопки на одном экране не показываем. Низ экрана, который закрывает сама панель (90px), видимым не считается. */
    var inline = Array.prototype.filter.call(document.querySelectorAll('main [data-download]'), function (a) { return a !== hero && !a.closest('[data-dock], [data-final]'); });
    if (inline.length) {
      var seen = [];
      var cio = new IntersectionObserver(function (entries) {
        entries.forEach(function (e) {
          var k = seen.indexOf(e.target);
          if (e.isIntersecting && k < 0) seen.push(e.target);
          if (!e.isIntersecting && k >= 0) seen.splice(k, 1);
        });
        ctaIn = seen.length;
        render();
      }, { rootMargin: '0px 0px -90px 0px', threshold: 0.5 });
      inline.forEach(function (a) { cio.observe(a); });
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
        /* No download link set yet (the button only scrolls up): not a lead, nothing is counted. Same for an iPhone sent to /ios. */
        if ((link.getAttribute('href') || '').charAt(0) === '#' || link.hasAttribute('data-ios-on')) return;
        /* Повторное нажатие в течение 4 секунд — то же самое скачивание: цель не считается второй раз, второй файл не качается */
        var now = Date.now();
        if (link._dlAt && now - link._dlAt < 4000) { if (link.hasAttribute('download')) event.preventDefault(); return; }
        link._dlAt = now;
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
    /* Метрика хранит тот же идентификатор посетителя и в localStorage (_ym_uid и др.) */
    try { Object.keys(window.localStorage).forEach(function (k) { if (/^(_ym|_gcl_)/.test(k)) window.localStorage.removeItem(k); }); } catch (e) {}
  }

  /* Cookie consent: the trackers are started in the browser after "yes" (no reload, so a form page is never re-sent).
     The footer link lets people change their mind. */
  function initConsent() {
    /* Вернуться на место, где человек нажал «Отклонить» (страницу пришлось перезагрузить, чтобы выгрузить счётчики) */
    try {
      var y = window.sessionStorage.getItem('direktolog_y');
      if (y !== null) {
        window.sessionStorage.removeItem('direktolog_y');
        var back = function () { window.scrollTo(0, parseInt(y, 10) || 0); };
        if (document.readyState === 'complete') back(); else window.addEventListener('load', back, { once: true });
      }
    } catch (e) {}
    var banner = document.querySelector('[data-consent]');
    if (!banner) return;
    /* После «Отклонить» страница перезагружается, а Google tag при выгрузке успевает записать _ga_… заново: остатки убираются при каждом открытии */
    if (getCookie('direktolog_consent') === 'no') dropTrackerCookies();
    var accept = banner.querySelector('[data-consent-accept]');
    var reject = banner.querySelector('[data-consent-reject]');
    var wasYes = getCookie('direktolog_consent') === 'yes';
    var opener = null; /* «Настройки cookie» в подвале: после выбора фокус возвращается на эту кнопку */
    function back() { if (opener && document.contains(opener)) { try { opener.focus(); } catch (e) {} } opener = null; }
    if (!getCookie('direktolog_consent')) banner.hidden = false;
    if (accept) accept.addEventListener('click', function () {
      setCookie('direktolog_consent', 'yes', 180);
      banner.hidden = true;
      if (typeof window.direktologStartTracking === 'function') window.direktologStartTracking();
      wasYes = true;
      back();
      /* Согласие дали на странице «спасибо» после записи на iPhone: запись засчитывается сейчас, один раз (initIosForm сам это проверяет) */
      try { initIosForm(); } catch (e) {}
    });
    if (reject) reject.addEventListener('click', function () {
      setCookie('direktolog_consent', 'no', 180);
      banner.hidden = true;
      dropTrackerCookies();
      if (!wasYes) back();
      /* unload trackers that were already running; a GET of the same address, never a re-sent form */
      if (wasYes) {
        try { window.sessionStorage.setItem('direktolog_y', String(Math.round(window.scrollY || 0))); } catch (e) {} /* после перезагрузки вернёмся на то же место */
        window.location.replace(window.location.pathname + window.location.search);
      }
    });
    document.querySelectorAll('[data-consent-open]').forEach(function (btn) {
      btn.addEventListener('click', function () { banner.hidden = false; opener = btn; var first = accept || reject; if (first) { try { first.focus(); } catch (e) {} } });
    });
  }
  /* Spring integrator (same feel as motion's spring: stiffness, damping, mass). */
  function spring(from, to, cfg, onUpdate, onDone) {
    var x = from, v = 0, last = performance.now(), id = 0, cancelled = false;
    function frame(now) {
      if (cancelled) return;
      var dt = Math.min(Math.max((now - last) / 1000, 0), 0.064);
      last = now;
      /* Шаг расчёта не больше 1/125 с: при 30 кадрах в секунду и реже (слабый телефон, занятый браузер) один крупный шаг
         с таким затуханием раскачивал пружину — панель вопроса вырастала до десятков тысяч пикселей и не останавливалась */
      for (var steps = Math.max(1, Math.ceil(dt / 0.008)), h = dt / steps, s = 0; s < steps; s++) {
        v += (-cfg.stiffness * (x - to) - cfg.damping * v) / cfg.mass * h;
        x += v * h;
      }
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
    window.addEventListener('beforeprint', function () { document.querySelectorAll('[data-reveal]').forEach(function (el) { el.classList.add('is-in'); }); });
    var items = document.querySelectorAll('[data-reveal]');
    if (!items.length) return;
    /* After the entrance finishes, drop the hook so hover transforms are never delayed. */
    function settle(el) { setTimeout(function () { el.removeAttribute('data-reveal'); el.classList.remove('is-in'); el.style.removeProperty('--i'); }, 1800); }
    if (!('IntersectionObserver' in window)) {
      items.forEach(function (el) { el.classList.add('is-in'); settle(el); });
      return;
    }
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        entry.target.classList.add('is-in');
        settle(entry.target);
        io.unobserve(entry.target);
      });
    }, { rootMargin: '0px 0px 120px 0px' }); /* блок проявляется чуть раньше, чем войдёт в окно: при быстрой прокрутке пустых мест нет */
    items.forEach(function (el) { io.observe(el); });
  }

  /* /support form: prefill phone model and Android version when the browser tells us (Android only), block double submits. */
  function initSupportForm() {
    /* «Спасибо» после отправки: фокус на сообщении, чтобы диктор его прочитал (role=status, бывший в разметке при загрузке, не озвучивается) */
    var doneBox = document.querySelector('.sp-done[tabindex]');
    if (doneBox) { var focusDone = function () { try { doneBox.focus({ preventScroll: true }); } catch (e) { doneBox.focus(); } }; if (document.readyState === 'complete') setTimeout(focusDone, 60); else window.addEventListener('load', function () { setTimeout(focusDone, 60); }); }
    var form = document.querySelector('[data-support-form]');
    if (!form) return;
    /* The page came back with an error: move focus to the message so screen readers read it
       (a message that is already on the page at load is not announced by itself). The keyboard does not pop up. */
    var alertBox = form.querySelector('.sp-alert');
    if (alertBox) {
      /* Фокус ставится после загрузки: переход по якорю #form / #notify при загрузке иначе сбрасывает его на страницу.
         При ошибке в поле фокус сразу в первом таком поле (сообщение у поля читается вместе с ним), иначе на общем сообщении. */
      var target = form.querySelector('[aria-invalid="true"]') || alertBox;
      var focusIt = function () { try { target.focus({ preventScroll: true }); } catch (e) { target.focus(); } };
      focusIt();
      if (document.readyState === 'complete') setTimeout(focusIt, 60);
      else window.addEventListener('load', function () { setTimeout(focusIt, 60); });
    }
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
      field.removeAttribute('aria-describedby'); /* описание вело на сообщение об ошибке, которое сейчас убираем */
      var msg = wrap.querySelector('.sp-msg');
      if (msg) msg.parentNode.removeChild(msg);
    }
    /* Пустое поле заполняется само; значение, подставленное нами же раньше, можно заменить более точным */
    function fill(field, value) {
      if (!field || !value) return;
      if (field.value && field.value !== field.getAttribute('data-auto')) return; /* человек уже написал своё */
      field.value = String(value).slice(0, 60);
      field.setAttribute('data-auto', field.value);
      clearError(field);
    }
    form.addEventListener('input', function (event) { clearError(event.target); });
    form.addEventListener('change', function (event) { clearError(event.target); });
    var ua = navigator.userAgent || '';
    if (/Android/i.test(ua)) {
      var m = ua.match(/Android\s([\d.]+);\s*([^)]+?)\)/);
      /* Современный Chrome пишет в строке браузера «Android 10; K» для всех телефонов: это не настоящие версия и модель */
      var frozen = m && /^K(;|$)/.test(m[2].trim());
      if (m && !frozen) {
        fill(android, m[1].split('.')[0]);
        var model = m[2].replace(/\sBuild\/.*$/, '').replace(/;\s*wv\s*$/, '').trim();
        if (model && model !== 'K') fill(device, model);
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
      /* Экран минус-слов играет 6 с (колода в style.css: 0,4 + 5,6 с): ему 2 с сверху, чтобы «Всё проверено» успели увидеть */
      var dur = slides[index] && slides[index].querySelector('.q-deck') ? DUR + 2000 : DUR;
      ctrl.style.setProperty('--dur', dur + 'ms');
      timer = setTimeout(function () { show(index + 1); }, dur);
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
    var startX = null, inDeck = false;
    /* Колода минус-слов внутри слайда смахивается сама: её жест карусель не листает,
       и пока человек разбирает карточки, слайд не сменяется сам (таймер начинается заново после касания) */
    phone.addEventListener('pointerdown', function (e) {
      inDeck = !!(e.target.closest && e.target.closest('.q-deck, .q-acts') && !e.target.closest('.is-empty')); /* разобранная колода жест не забирает */
      if (inDeck) clearTimeout(timer);
      startX = inDeck ? null : e.clientX;
    });
    phone.addEventListener('pointerup', function (e) {
      if (inDeck) { inDeck = false; schedule(); return; }
      if (startX === null) return;
      var dx = e.clientX - startX;
      startX = null;
      if (Math.abs(dx) > 40) show(index + (dx < 0 ? 1 : -1));
    });
    phone.addEventListener('pointercancel', function () { startX = null; if (inDeck) { inDeck = false; schedule(); } });
    /* Кнопку мыши отпустили за телефоном (телефон этого не видит): жест забыт, показ слайдов идёт дальше */
    window.addEventListener('pointerup', function (e) {
      if (phone.contains(e.target)) return;
      startX = null;
      if (inDeck) { inDeck = false; schedule(); }
    }, true);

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

  /* Фокус на главную кнопку первого экрана (когда кнопка, на которой он был, исчезла) */
  /* Только для клавиатуры: у тех, кто нажимает мышью или пальцем, фокус не прыгает и рамка не появляется */
  var byKeys = false;
  document.addEventListener('keydown', function (e) { if (e.key === 'Tab' || e.key === 'Enter' || e.key === ' ') byKeys = true; }, true);
  document.addEventListener('pointerdown', function () { byKeys = false; }, { capture: true, passive: true });
  function heroCta() {
    if (!byKeys) { if (document.activeElement && document.activeElement.blur) document.activeElement.blur(); return; }
    var b = document.querySelector('[data-hero-cta]');
    if (b && b.offsetParent) { try { b.focus({ preventScroll: true }); } catch (e) { b.focus(); } }
  }
  /* Число набегает от нуля (образец 21st.dev: Number Ticker). Конечное значение уже стоит в разметке. */
  function countUp(el) {
    var end = parseInt(el.getAttribute('data-count'), 10);
    if (isNaN(end) || REDUCE) return;
    var t0 = null, dur = 1100, run = el._cu = (el._cu || 0) + 1; /* новый запуск останавливает прежний: при частой смене вкладок и шагов счётчики не копятся */
    el.textContent = fmtNum(0);
    function frame(t) {
      if (el._cu !== run) return;
      if (t0 === null) t0 = t;
      var k = Math.min(1, (t - t0) / dur);
      el.textContent = fmtNum(end * (1 - Math.pow(1 - k, 3)));
      if (k < 1) requestAnimationFrame(frame); else el.textContent = fmtNum(end);
    }
    requestAnimationFrame(frame);
  }

  /* Главная кнопка: отсвет идёт за курсором (компьютер), волна от пальца и пружинка (телефон), блик один раз при первом появлении. */
  function initCtaFx() {
    var btns = Array.prototype.slice.call(document.querySelectorAll('.btn-primary'));
    if (!btns.length) return;
    function at(btn, x, y) {
      var r = btn.getBoundingClientRect();
      btn.style.setProperty('--mx', (x - r.left).toFixed(0) + 'px');
      btn.style.setProperty('--my', (y - r.top).toFixed(0) + 'px');
    }
    btns.forEach(function (btn) {
      btn.addEventListener('pointermove', function (e) { if (e.pointerType === 'mouse') at(btn, e.clientX, e.clientY); });
      btn.addEventListener('pointerdown', function (e) {
        if (e.pointerType === 'mouse') return;
        at(btn, e.clientX, e.clientY);
        btn.classList.remove('is-tap');
        void btn.offsetWidth;
        btn.classList.add('is-tap');
      });
      btn.addEventListener('animationend', function (e) { if (e.animationName === 'btn-tap') btn.classList.remove('is-tap'); });
    });
    if (REDUCE || !('IntersectionObserver' in window)) return;
    var big = btns.filter(function (b) { return b.matches('.btn-lg, .btn-xl, .dock .btn'); });
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        var b = entry.target;
        io.unobserve(b);
        setTimeout(function () { b.classList.add('is-shine'); }, 350);
        setTimeout(function () { b.classList.remove('is-shine'); }, 1700);
      });
    }, { threshold: 1 });
    big.forEach(function (b) { io.observe(b); });
  }

  /* «Для своего бизнеса»: переключатель «Реклама уже идёт» / «Ещё не запускали» (вкладки по правилам WAI-ARIA: стрелки, Home, End).
     При смене вкладки телефон в ней проигрывает свой экран заново. Без скрипта обе вкладки идут друг под другом. */
  function initBizTabs() {
    var root = document.querySelector('[data-biz]');
    if (!root) return;
    var tabs = Array.prototype.slice.call(root.querySelectorAll('[role="tab"]'));
    var panels = Array.prototype.slice.call(root.querySelectorAll('[role="tabpanel"]'));
    if (tabs.length < 2 || tabs.length !== panels.length) return;
    root.classList.add('is-tabs');
    function show(i, focus) {
      tabs.forEach(function (t, k) {
        t.setAttribute('aria-selected', k === i ? 'true' : 'false');
        t.tabIndex = k === i ? 0 : -1;
      });
      panels.forEach(function (p, k) { p.hidden = k !== i; });
      var live = panels[i].querySelector('[data-live]');
      if (live && live.classList.contains('is-live')) {
        live.classList.remove('is-live');
        void live.offsetWidth;
        live.classList.add('is-live');
        Array.prototype.forEach.call(live.querySelectorAll('[data-count]'), countUp);
      }
      if (focus) tabs[i].focus();
    }
    tabs.forEach(function (t, k) {
      t.addEventListener('click', function () { if (t.getAttribute('aria-selected') !== 'true') { root.classList.add('is-switched'); show(k); } });
      t.addEventListener('keydown', function (e) {
        var n = tabs.length, j = -1;
        if (e.key === 'ArrowRight') j = (k + 1) % n;
        else if (e.key === 'ArrowLeft') j = (k - 1 + n) % n;
        else if (e.key === 'Home') j = 0;
        else if (e.key === 'End') j = n - 1;
        if (j < 0) return;
        e.preventDefault();
        root.classList.add('is-switched');
        show(j, true);
      });
    });
    show(0);
  }

  /* Экраны с графиками и числами «оживают», когда попадают в окно (стили: .is-live в style.css). */
  function initLive() {
    var targets = Array.prototype.slice.call(document.querySelectorAll('.mock, [data-live]'));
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
    /* Плитки: на телефоне соседняя карточка ленты выглядывает сбоку; её сцена ждёт, пока по ширине видно больше половины */
    var tio = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.intersectionRatio < 0.15 || entry.intersectionRect.width < entry.boundingClientRect.width * 0.6) return;
        live(entry.target);
        tio.unobserve(entry.target);
      });
    }, { rootMargin: '0px 0px -12% 0px', threshold: [0.15, 0.3, 0.45, 0.6, 0.8, 1] });
    targets.forEach(function (el) { (el.closest('.tiles') ? tio : io).observe(el); });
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
    var cur = -1, started = false, queued = false, pin = -1, listK = -1;
    /* Телефон «на боку» (низкий экран): закреплённая сцена не помещается, шаги идут просто подряд, как без скрипта. */
    /* Сюда же низкое горизонтальное окно 641–980 (планшет на боку, ноутбук с масштабом 150–200%): телефон под текстом почти не виден, шаги идут списком */
    var LOW = window.matchMedia ? window.matchMedia('(max-height: 520.98px) and (orientation: landscape), (max-width: 980.98px) and (max-height: 640.98px) and (orientation: landscape)') : { matches: false };
    var on = !LOW.matches;
    slides.concat(screens).forEach(function (el) { el.classList.remove('is-active'); });
    /* Браузер мог уже вернуть прокрутку (перезагрузка, «Назад») по короткой странице без закреплённой сцены. Пока история
       вырастает, привязка прокрутки (scroll anchoring) выключена: иначе страница уезжает вниз на всю длину истории. */
    var de0 = document.documentElement, oa0 = de0.style.overflowAnchor;
    if (on) {
      de0.style.overflowAnchor = 'none'; /* возвращается после первой раскладки, в первом кадре (ниже) */
      root.classList.add('is-ready');
    }

    function clamp(v, lo, hi) { return Math.max(lo, Math.min(hi, v)); }
    /* Высоты меняются только при смене размера окна: на каждом кадре прокрутки читаем лишь положение трека */
    var total = 0;
    function measure() { total = track.offsetHeight - stage.offsetHeight; }
    function metrics() {
      return { top: track.getBoundingClientRect().top, total: total };
    }
    function setStep(i) {
      if (i === cur || i < 0 || i >= n) return;
      cur = i;
      slides.forEach(function (el, k) { el.classList.toggle('is-active', k === i); el.classList.toggle('is-past', k < i); });
      segs.forEach(function (sg, k) { if (k === i) sg.setAttribute('aria-current', 'step'); else sg.removeAttribute('aria-current'); });
      screens.forEach(function (el, k) { el.classList.toggle('is-active', k === i); el.classList.toggle('is-past', k < i); });
      var scr = screens[i].querySelector('[data-tab]');
      var tab = scr ? parseInt(scr.getAttribute('data-tab'), 10) : 0;
      tabs.forEach(function (t, k) { t.classList.toggle('is-on', k === tab); });
      /* Экран проигрывается заново: нажатия, числа, графики */
      /* без принудительного пересчёта раскладки посреди прокрутки: класс снимается и ставится через кадр */
      var sc = screens[i];
      sc.classList.remove('is-live');
      requestAnimationFrame(function () { requestAnimationFrame(function () {
        if (cur !== i) return;
        sc.classList.add('is-live');
        Array.prototype.forEach.call(sc.querySelectorAll('[data-count]'), countUp);
      }); });
    }
    /* Длина шага: вся прокрутка сцены делится на n шагов и «хвост» в 0,4 шага (см. --st в style.css) */
    var TAIL = 0.4;
    function update() {
      queued = false;
      if (!on) { listK = inList(); return; }
      var m = metrics();
      var step = m.total > 0 ? m.total / (n + TAIL) : 1;
      var pos = clamp(-m.top, 0, m.total);
      pin = m.top <= 0 && -m.top < m.total ? pos / m.total : -1; /* сколько истории пройдено, пока сцена закреплена */
      var f = pos / step, idx = Math.min(n - 1, Math.floor(f));
      segs.forEach(function (sg, k) {
        var v = clamp(f - k, 0, 1).toFixed(3);
        if (sg._k !== v) { sg._k = v; sg.style.setProperty('--k', v); } /* пишем только изменившиеся полоски */
      });
      if (started) setStep(idx);
    }
    function go(i) {
      var m = metrics();
      var step = m.total / (n + TAIL);
      var y = window.pageYOffset + m.top + (i + 0.08) * step;
      window.scrollTo({ top: y, behavior: REDUCE ? 'auto' : 'smooth' });
    }
    function queue() { if (!queued) { queued = true; requestAnimationFrame(update); } }

    segs.forEach(function (sg, k) { sg.addEventListener('click', function () { go(k); }); });
    window.addEventListener('scroll', queue, { passive: true });
    /* Смена размера окна и поворот телефона (resize и смена LOW): высоты пересчитываем не чаще раза в кадр, и человек остаётся
       на том же шаге. Раньше шаг сдвигался (его длина считается от высоты окна), а после поворота «на бок» и обратно страница
       уезжала к «Кому подойдёт». Адресная строка телефона высоту шага не меняет (svh): прокрутку тогда не трогаем. */
    var rq = false;
    function inList() { /* шаг, текст которого сейчас читают, пока история идёт списком (телефон «на боку») */
      for (var i = 0; i < n; i++) { var r = slides[i].getBoundingClientRect(); if (r.bottom > 48) return r.top < window.innerHeight ? i : -1; }
      return -1;
    }
    function relayout() {
      rq = false;
      var was = on, p = pin, old = total, k = was ? (p >= 0 ? cur : -1) : listK; /* место до поворота: раскладка уже новая */
      on = !LOW.matches;
      var turn = on !== was, de = document.documentElement, oa = de.style.overflowAnchor, y = -1;
      if (turn && k >= 0) de.style.overflowAnchor = 'none'; /* место задаём сами, браузер не должен его подвинуть */
      if (turn) {
        root.classList.toggle('is-ready', on);
        cur = -1;
        if (!on) slides.concat(screens).forEach(function (el) { el.classList.remove('is-active', 'is-past'); });
      }
      measure();
      if (on && !turn && p >= 0 && Math.abs(total - old) > 1) y = window.pageYOffset + track.getBoundingClientRect().top + p * total;
      else if (turn && on && k >= 0) y = window.pageYOffset + track.getBoundingClientRect().top + (k + 0.08) * total / (n + TAIL);
      else if (turn && !on && k >= 0) y = window.pageYOffset + slides[k].getBoundingClientRect().top - 24;
      if (y >= 0 && Math.abs(y - window.pageYOffset) > 1) { try { window.scrollTo({ top: y, behavior: 'instant' }); } catch (e) { window.scrollTo(0, y); } }
      de.style.overflowAnchor = oa;
      update();
    }
    function relayoutSoon() { if (!rq) { rq = true; requestAnimationFrame(relayout); } }
    window.addEventListener('resize', relayoutSoon);
    /* Высоты меряем в первом кадре, а не сразу: чтение размеров посреди скрипта заставляло браузер раскладывать всю страницу
       до первой отрисовки (около 100 мс на слабом телефоне). Привязка прокрутки возвращается уже после этой раскладки. */
    requestAnimationFrame(function () { measure(); de0.style.overflowAnchor = oa0; update(); });
    if ('IntersectionObserver' in window) {
      var io = new IntersectionObserver(function (entries) {
        if (!entries[entries.length - 1].isIntersecting || started) return;
        started = true; io.disconnect(); update();
      }, { threshold: 0, rootMargin: '0px 0px -12% 0px' }); /* экран в телефоне начинает играть, как только сцена показалась, а не когда телефон уже виден пустым */
      io.observe(stage);
    } else { started = true; }
    if (LOW.addEventListener) { LOW.addEventListener('change', relayoutSoon); } else if (LOW.addListener) { LOW.addListener(relayoutSoon); }
  }

  /* Первый экран: стопка уведомлений в телефоне, кнопки работают. После «Заблокировать» на первой карточке строка
     «Окна — РСЯ» в окне кабинета рядом становится зелёной (.hero.is-stopped); когда всё разобрано, главная кнопка
     на пару секунд привлекает внимание (.hero.is-done). */
  function initDemo() {
    var root = document.querySelector('[data-demo]');
    if (!root) return;
    var stack = root.querySelector('[data-dm-stack]');
    if (!stack) return;
    var cards = Array.prototype.slice.call(stack.querySelectorAll('[data-demo-card]'));
    var toast = root.querySelector('[data-dm-toast]');
    var done = root.querySelector('[data-dm-done]');
    var badge = root.querySelector('[data-dm-badge]');
    var queue = [], toastTimer = 0, busy = false;

    function layout() {
      queue.forEach(function (c, i) {
        c.style.setProperty('--i', i);
        c.classList.toggle('is-front', i === 0);
        if (i === 0) c.removeAttribute('inert'); else c.setAttribute('inert', '');
      });
      /* «Требует решения N» — сколько карточек осталось; когда всё разобрано, цифра не висит над «Готово» */
      if (badge) { badge.textContent = String(queue.length); badge.style.visibility = queue.length ? '' : 'hidden'; }
    }
    function say(msg) {
      if (!toast) return;
      toast.textContent = msg;
      toast.classList.add('is-show');
      clearTimeout(toastTimer);
      toastTimer = setTimeout(function () { toast.classList.remove('is-show'); }, 1900);
    }
    function reset() {
      cards.forEach(function (c) { c.classList.remove('is-out-ok', 'is-out-skip'); c.hidden = false; });
      queue = cards.slice();
      if (done) done.hidden = true;
      root.classList.remove('is-stopped', 'is-done');
      if (toast) toast.classList.remove('is-show');
      layout();
    }
    function finish() {
      if (done) done.hidden = false;
      if (toast) toast.classList.remove('is-show');
      /* Фокус не теряется: кнопка, на которой он был, исчезла, поэтому он переходит на главную кнопку первого экрана */
      if (document.activeElement && (document.activeElement === document.body || document.activeElement.closest('[data-demo-card]'))) heroCta();
      /* Человек всё прошёл: главная кнопка на пару секунд привлекает внимание */
      root.classList.add('is-done');
      setTimeout(function () { root.classList.remove('is-done'); }, 4200);
    }
    stack.addEventListener('click', function (event) {
      var btn = event.target.closest ? event.target.closest('[data-demo-act]') : null;
      if (!btn) return;
      var card = btn.closest('[data-demo-card]');
      if (!card || card !== queue[0]) return;
      /* Двойной щелчок не разбирает вторую карточку, которая встаёт на то же место: короткая пауза после каждого решения */
      if (busy || event.detail > 1) return;
      busy = true;
      setTimeout(function () { busy = false; }, REDUCE ? 0 : 450);
      var ok = btn.getAttribute('data-demo-act') === 'ok';
      card.classList.add(ok ? 'is-out-ok' : 'is-out-skip');
      card.classList.remove('is-front');
      card.setAttribute('inert', '');
      queue.shift();
      if (ok && card.hasAttribute('data-leak')) root.classList.add('is-stopped');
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
    reset();
  }

  /* «Минус-слова свайпом» в истории возможностей: карточку запроса можно смахнуть пальцем или мышью
     (влево — в минус-слова, вправо — оставить) или нажать кнопки под ней. Пока человек не трогает, колода играет сама. */
  function initSwipe() {
    var deck = document.querySelector('.q-deck');
    if (!deck) return;
    var screen = deck.closest('.sc-screen');
    var cards = Array.prototype.slice.call(deck.querySelectorAll('.q-card')).reverse(); /* сверху лежит последняя в разметке */
    var doneEl = deck.querySelector('.q-done');
    var cnt = screen.querySelector('.q-cnt'), doneNote = doneEl ? doneEl.querySelector('small') : null;
    var manual = false, queue = [], drag = null;
    function words(k) {
      if (!k) return 'Новых минус-слов нет';
      var d = k % 10, h = k % 100;
      return k + (d === 1 && h !== 11 ? ' новое минус-слово' : (d >= 2 && d <= 4 && (h < 12 || h > 14) ? ' новых минус-слова' : ' новых минус-слов'));
    }

    function place() {
      queue.forEach(function (c, i) {
        c.style.zIndex = String(10 - i);
        c.style.transform = i === 0 ? '' : 'translateY(' + (i * 0.6) + 'em) scale(' + (1 - i * 0.045) + ')';
      });
      if (doneEl) doneEl.classList.toggle('is-show', !queue.length);
      screen.classList.toggle('is-empty', !queue.length); /* колода разобрана: кнопки под ней гаснут */
      /* Счётчик в шапке экрана — сколько карточек осталось; итог — сколько слов на самом деле ушло в минус */
      if (cnt) { cnt.textContent = String(queue.length); cnt.style.opacity = queue.length ? '1' : '0'; }
      if (doneNote && !queue.length) doneNote.textContent = words(screen.querySelectorAll('.q-neg .is-new.is-added').length);
    }
    function start() {
      if (manual) return;
      manual = true;
      /* Жест посреди автопоказа продолжает колоду с той карточки, что сейчас сверху: уже смахнутые не возвращаются под палец.
         Автопоказ (q-1…q-3 в style.css): 5,6 с после паузы 0,4 с, карточки уходят с 16% и 44%; с 68% (последняя уходит) колода начинается заново. */
      var gone = 0, anim = cards[0].getAnimations ? cards[0].getAnimations()[0] : null;
      if (anim && anim.playState === 'running') {
        var t = (anim.currentTime - 400) / 5600;
        gone = t >= 0.69 ? 0 : (t >= 0.45 ? 2 : (t >= 0.17 ? 1 : 0));
      }
      screen.classList.add('is-manual');
      queue = cards.slice(gone);
      screen.querySelectorAll('.q-neg .is-new').forEach(function (n) { n.classList.remove('is-added'); });
      cards.slice(0, gone).forEach(function (c) {
        c.style.transition = 'none'; c.style.opacity = '0';
        var word = c.querySelector('.q-stamp.is-no.is-auto') && c.getAttribute('data-neg');
        var n = word ? screen.querySelector('.q-neg [data-word="' + word + '"]') : null;
        if (n) n.classList.add('is-added');
      });
      place();
    }
    function fling(dir) {
      var c = queue[0];
      if (!c) return;
      c.style.transition = 'transform .45s cubic-bezier(.22,1,.36,1), opacity .35s';
      c.style.transform = 'translateX(' + (dir < 0 ? -130 : 130) + '%) rotate(' + (dir < 0 ? -16 : 16) + 'deg)';
      c.style.opacity = '0';
      var stamp = c.querySelector(dir < 0 ? '.q-stamp.is-no' : '.q-stamp.is-ok');
      if (stamp) stamp.style.opacity = '1';
      if (dir < 0) {
        /* «В минус» на любой карточке добавляет слово: у мусорных запросов оно задано (data-neg), у остальных это последнее слово
           запроса. Человек нажал — приложение сделало, даже если запрос приносил заявки. */
        var n = chip(c.getAttribute('data-neg') || lastWord(c));
        if (n) n.classList.add('is-added');
      }
      queue.shift();
      place();
    }
    function lastWord(c) {
      var p = c.querySelector('.q-phrase'), w = p ? p.textContent.trim().split(/\s+/) : [];
      return w[w.length - 1] || '';
    }
    /* Чип минус-слова: свой в разметке или новый (он убирается, когда колоду начинают заново) */
    function chip(word) {
      if (!word) return null;
      var row = screen.querySelector('.q-neg');
      var n = row ? row.querySelector('[data-word="' + word.replace(/["\\]/g, '') + '"]') : null;
      if (n || !row) return n;
      n = document.createElement('span');
      n.className = 'neg is-new';
      n.setAttribute('data-word', word);
      n.setAttribute('data-extra', '');
      n.textContent = word;
      row.appendChild(n);
      if (!REDUCE && n.animate) { try { n.animate([{ opacity: 0, transform: 'scale(.85)' }, { opacity: 1, transform: 'none' }], { duration: 350, easing: 'cubic-bezier(.22,1,.36,1)' }); } catch (e) {} }
      return n;
    }
    function restart() {
      queue = cards.slice();
      screen.querySelectorAll('.q-neg [data-extra]').forEach(function (n) { n.parentNode.removeChild(n); });
      screen.querySelectorAll('.q-neg .is-new').forEach(function (n) { n.classList.remove('is-added'); });
      cards.forEach(function (k) { k.style.transition = 'none'; k.style.opacity = ''; k.querySelectorAll('.q-stamp').forEach(function (st) { st.style.opacity = ''; }); });
      place();
      /* Карточки вернулись без полёта; через кадр стопка снова сдвигается плавно (иначе после «заново» следующая карточка прыгает) */
      requestAnimationFrame(function () { requestAnimationFrame(function () { cards.forEach(function (k) { if (k.style.transition === 'none') k.style.transition = ''; }); }); });
    }
    function snapBack(c) {
      c.style.transition = 'transform .35s cubic-bezier(.22,1,.36,1)';
      c.style.transform = '';
      c.querySelectorAll('.q-stamp').forEach(function (st) { st.style.opacity = ''; });
    }
    /* Касание само по себе ничего не делает: колода «берётся» только когда палец пошёл вбок больше чем на 8px.
       Вертикальная прокрутка страницы по колоде (pointercancel) карточку не трогает и показ не останавливает. */
    /* Второй палец не перехватывает карточку, которую уже тянет первый; движения и отпускание чужого указателя не считаются.
       Кнопку мыши отпустили за колодой (отпускания колода не видит): мышь без нажатой кнопки карточку не тянет. */
    deck.addEventListener('pointerdown', function (event) {
      if (drag && drag.card) return;
      drag = { x: event.clientX, y: event.clientY, last: event.clientX, card: null, id: event.pointerId };
    });
    deck.addEventListener('pointermove', function (event) {
      if (!drag || event.pointerId !== drag.id) return;
      if (event.pointerType === 'mouse' && !(event.buttons & 1)) { if (drag.card) snapBack(drag.card); drag = null; return; }
      var dx = event.clientX - drag.x;
      drag.last = event.clientX;
      if (!drag.card) {
        /* Наискосок вниз-вверх — это прокрутка страницы, а не бросок: колода «берётся», только если вбок больше, чем по вертикали */
        if (Math.abs(dx) < 8 || Math.abs(dx) <= Math.abs(event.clientY - drag.y)) return;
        start();
        if (!queue[0]) { drag = null; return; }
        drag.card = queue[0];
        drag.card.style.transition = 'none';
        try { deck.setPointerCapture(drag.id); } catch (e) {}
      }
      drag.card.style.transform = 'translateX(' + dx + 'px) rotate(' + (dx / 14) + 'deg)';
      var no = drag.card.querySelector('.q-stamp.is-no'), yes = drag.card.querySelector('.q-stamp.is-ok');
      if (no) no.style.opacity = dx < -12 ? Math.min(1, -dx / 80) : 0;
      if (yes) yes.style.opacity = dx > 12 ? Math.min(1, dx / 80) : 0;
    });
    deck.addEventListener('pointerup', function (event) {
      if (!drag || event.pointerId !== drag.id) return;
      var d = drag;
      drag = null;
      if (!d.card) { if (manual && !queue.length) restart(); return; } /* нажатие на разобранную колоду: заново */
      var dx = d.last - d.x;
      if (Math.abs(dx) > 60) { fling(dx < 0 ? -1 : 1); return; }
      snapBack(d.card);
    });
    deck.addEventListener('pointercancel', function (event) {
      if (!drag || event.pointerId !== drag.id) return;
      if (drag.card) snapBack(drag.card);
      drag = null;
    });
    screen.querySelectorAll('.q-btn').forEach(function (b) {
      b.addEventListener('click', function () { start(); fling(b.classList.contains('q-x') ? -1 : 1); });
    });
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

  /* Активный пункт меню: подсвечиваем раздел, который сейчас на экране (лиловая «таблетка», как в меню Яндекс Пэй) */
  function initSpy() {
    if (!('IntersectionObserver' in window)) return;
    var links = [].slice.call(document.querySelectorAll('.nav a[href*="#"], .m-menu-list a[href*="#"]')); /* и меню на телефоне */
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

  /* Живой градиент не мешает первой отрисовке и нажатиям: шейдер собирается после загрузки страницы, когда браузер свободен.
     До этого виден тот же CSS-градиент. */
  function initGlowLater() {
    var idle = window.requestIdleCallback ? function (f) { window.requestIdleCallback(f, { timeout: 2000 }); } : function (f) { setTimeout(f, 300); };
    var go = function () { idle(function () { try { initGlow(); } catch (e) {} }); };
    if (document.readyState === 'complete') go(); else window.addEventListener('load', go, { once: true });
  }

  /* Живое свечение за первым экраном: мягкие цветные пятна плывут по шуму. Один фрагментный шейдер, без библиотек.
     Рисуем в половинном разрешении, останавливаемся за экраном и при скрытой вкладке; без WebGL остаётся CSS-свечение. */
  function initGlow() {
    var canvas = document.querySelector('[data-gl]');
    if (!canvas) return;
    /* Слабый телефон (до 4 ядер или до 4 ГБ памяти): остаётся CSS-градиент, батарея важнее движения фона. */
    if ((navigator.hardwareConcurrency && navigator.hardwareConcurrency <= 4) || (navigator.deviceMemory && navigator.deviceMemory <= 4)) return;
    /* Телефоны и планшеты (палец без мыши): живой фон во время прокрутки отнимает кадры, остаётся тот же CSS-градиент */
    if (window.matchMedia && window.matchMedia('(pointer: coarse)').matches && !window.matchMedia('(any-pointer: fine)').matches) return;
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
      + 'vec3 col=vec3(.973,.969,.961);'
      + 'float k=mix(.8,1.,smoothstep(.6,1.4,asp));'
      + 'col=mix(col,vec3(1.,.937,.722),clamp(g2*g2*1.5*k,0.,1.));'
      + 'col=mix(col,vec3(1.,.871,.776),clamp(g3*g3*1.6*k,0.,1.));'
      + 'col=mix(col,vec3(1.,.957,.906),clamp(g1*g1*1.3*k,0.,1.));'
      + 'col=mix(col,vec3(.941,.937,.929),clamp(g4*g4*.8*k,0.,1.));'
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
    var raf = 0, visible = true, W = 0, H = 0;
    function size() {
      var k = Math.min(window.devicePixelRatio || 1, 1) * 0.5;
      var w = Math.max(2, Math.round(canvas.clientWidth * k)), hh = Math.max(2, Math.round(canvas.clientHeight * k));
      if (w !== W || hh !== H) { W = w; H = hh; canvas.width = W; canvas.height = H; gl.viewport(0, 0, W, H); }
    }
    /* Пятна плывут 12 с показа (время за экраном и в скрытой вкладке не считается), потом замирают: последний кадр остаётся
       неподвижным фоном (WCAG 2.2.2, без бесконечных анимаций). Перерисовка при смене размера берёт то же время, без скачка. */
    var LIFE = 12000, played = 0, prev = 0;
    function draw() {
      size();
      gl.uniform2f(uRes, W, H);
      gl.uniform1f(uT, REDUCE ? 12 : played / 1000 + 12);
      gl.drawArrays(gl.TRIANGLES, 0, 3);
    }
    /* Пятна плывут медленно: 20 кадров в секунду хватает, а процессор занят втрое меньше. */
    var last = 0;
    function loop(now) {
      if (prev) played = Math.min(LIFE, played + Math.min(now - prev, 100));
      prev = now;
      if (now - last >= 50 || played >= LIFE) { last = now; draw(); }
      raf = (visible && !document.hidden && played < LIFE) ? requestAnimationFrame(loop) : 0;
      if (!raf) prev = 0;
    }
    draw();
    bg.classList.add('has-gl');
    if (REDUCE) return;
    function kick() { if (!raf && visible && !document.hidden && played < LIFE) raf = requestAnimationFrame(loop); }
    if ('IntersectionObserver' in window) {
      new IntersectionObserver(function (entries) { visible = entries[entries.length - 1].isIntersecting; kick(); }).observe(bg);
    }
    document.addEventListener('visibilitychange', kick);
    window.addEventListener('resize', function () { if (!raf) draw(); });
    kick();
  }

  /* Кнопка «Попробовать».
     Телефон: ссылка ведёт на файл, он скачивается, а кнопка на несколько секунд пишет «Загрузка началась» (тихая загрузка иначе выглядит как «ничего не произошло»).
     Компьютер (есть мышь): приложение ставится на телефон, поэтому вместо скачивания открывается окно с QR-кодом. В коде адрес /app/:
     Android по нему скачивает приложение, iPhone попадает на страницу iPhone (functions.php, parse_request).
     Генератор кода (qr.js) грузится только на компьютере. Если код сделать не удалось (скрипт не загрузился, ссылка слишком длинная, старый браузер),
     кнопка работает как обычная ссылка. Запускается раньше initTracking: на компьютере нажатие считается как «app_qr», а не как скачивание. */
  function initDownloadFx() {
    var links = Array.prototype.slice.call(document.querySelectorAll('a[data-download]'));
    if (!links.length) return;
    var live = null;
    /* Область для «Загрузка началась» создаётся заранее: появившись вместе с текстом, она может промолчать (NVDA, TalkBack) */
    if (document.querySelector('a[data-download][data-done]')) { live = document.createElement('div'); live.className = 'screen-reader-text'; live.setAttribute('role', 'status'); document.body.appendChild(live); }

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
    /* В коде адрес /app/: телефон, который его откроет, сам попадёт куда нужно (iPhone на страницу iPhone, Android на загрузку).
       Метки рекламы со страницы едут дальше, если кнопка их передаёт. */
    function qrTarget(link) {
      if (!config.qrUrl || !window.URL) return absolute(link.getAttribute('href'));
      try {
        var u = new URL(config.qrUrl, window.location.href);
        if (link.hasAttribute('data-pass-utm') && window.URLSearchParams) {
          new URLSearchParams(window.location.search).forEach(function (value, key) { if (AD_TAGS.test(key)) u.searchParams.set(key, value); });
        }
        return u.href;
      } catch (e) { return absolute(link.getAttribute('href')); }
    }
    function trackQr(place) {
      try { if (typeof window.fbq === 'function') window.fbq('trackCustom', 'AppQr', { content_category: place }); } catch (e) {}
      try { if (config.ym && typeof window.ym === 'function') window.ym(config.ym, 'reachGoal', 'app_qr', { place: place }); } catch (e) {}
      try { if (typeof window.gtag === 'function') window.gtag('event', 'app_qr', { place: place }); } catch (e) {}
    }

    /* 1. Компьютер: окно с QR-кодом */
    /* Компьютер: не Android и не iPhone/iPad, и есть мышь или тачпад. Android с мышью (планшет, DeX) скачивает файл как телефон;
       Android в режиме «Версия для ПК» прячет слово Android, но остаётся сенсорным без мыши и тоже скачивает. */
    var ANDROID = /Android/i.test(navigator.userAgent);
    var mq = function (q) { return !!(window.matchMedia && window.matchMedia(q).matches); };
    function isComputer() {
      if (ANDROID || IOS) return false;
      if (/Windows NT|Macintosh|CrOS/.test(navigator.userAgent)) return true; /* планшет на Windows без мыши тоже компьютер */
      return !(mq('(pointer: coarse)') && !mq('(any-pointer: fine)'));
    }
    var canQr = !!config.qr && typeof window.HTMLDialogElement === 'function';
    /* На компьютере кнопка открывает окно с QR-кодом: диктор заранее слышит «диалог», а не ждёт скачивания */
    if (canQr && isComputer()) links.forEach(function (l) { if (!l.hasAttribute('data-ios-on')) l.setAttribute('aria-haspopup', 'dialog'); });
    var state = 0, queue = [], bypass = false, dialog = null, pending = false;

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
        '<span class="qr-img" aria-hidden="true"></span><h2 id="qr-title"></h2><p></p><a class="qr-ios"></a></div>';
      dialog.querySelector('h2').textContent = t.title || '';
      var qp = dialog.querySelector('p');
      if (t.text) qp.textContent = t.text; else qp.remove(); /* без подписи — пустой абзац не оставляем */
      var ios = dialog.querySelector('.qr-ios');
      if (t.ios && t.iosUrl) { ios.textContent = t.ios; ios.href = t.iosUrl; } else { ios.remove(); }
      var x = dialog.querySelector('.qr-x');
      x.setAttribute('aria-label', t.close || '');
      x.addEventListener('click', function () { dialog.close(); });
      dialog.addEventListener('close', function () { document.documentElement.classList.remove('is-qr-open'); });
      /* Нажатие мимо карточки (на затемнённый фон) закрывает окно; выделение текста, протянутое на фон, — нет */
      /* Двойной щелчок по «Попробовать»: второй щелчок попадал уже на фон и закрывал только что открытое окно — первые 0,5 с фон не закрывает */
      var downOnBack = false;
      dialog.addEventListener('pointerdown', function (event) { downOnBack = event.target === dialog && Date.now() - openedAt > 500; });
      dialog.addEventListener('click', function (event) { if (event.target === dialog && downOnBack) dialog.close(); downOnBack = false; });
      document.body.appendChild(dialog);
      /* Уход со страницы (ссылка «Версия для iPhone») — окно закрывается: кнопка «Назад» не вернёт его открытым */
      window.addEventListener('pagehide', function () { if (dialog.open) dialog.close(); });
    }
    var openedAt = 0;
    function openDialog(url) {
      var svg = window.dlQr.svg(url);
      /* Адрес с длинными рекламными метками в код не помещается (в нём до 213 знаков): метки убираются по одной, с наименее
         важных, пока код не соберётся. Раньше в таком случае окно с QR не открывалось вовсе. */
      if (!svg && window.URL) {
        try {
          var u = new URL(url), keys = [], rank = function (k) { var i = ['utm_source', 'utm_medium', 'utm_campaign'].indexOf(k); return i < 0 ? (/^utm_/.test(k) ? 0 : 1) : 4 - i; };
          u.searchParams.forEach(function (v, k) { if (keys.indexOf(k) < 0) keys.push(k); });
          keys.sort(function (x, y) { return rank(x) - rank(y); });
          for (var k = 0; k < keys.length && !svg; k++) { u.searchParams.delete(keys[k]); svg = window.dlQr.svg(u.href); }
        } catch (e) {}
      }
      if (!svg) return false; /* сам адрес длиннее, чем помещается в код */
      if (!dialog) buildDialog();
      dialog.querySelector('.qr-img').innerHTML = svg;
      try { dialog.showModal(); } catch (e) { return false; }
      openedAt = Date.now();
      document.documentElement.classList.add('is-qr-open');
      return true;
    }

    links.forEach(function (link) {
      link.addEventListener('click', function (event) {
        if (bypass || !canQr || !isComputer() || link.hasAttribute('data-ios-on')) return;
        if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return; /* «открыть в новой вкладке» остаётся как есть */
        event.preventDefault();
        event.stopImmediatePropagation();
        passAdTags(link);
        var place = link.getAttribute('data-download') || '';
        var url = qrTarget(link);
        function fallback() { bypass = true; link.click(); bypass = false; }
        /* Окно уже открыто или генератор ещё грузится: повторные нажатия не открывают его снова и не считаются */
        if (pending || (dialog && dialog.open)) return;
        pending = true;
        /* Ответ генератора может не прийти вовсе (сеть зависла, запрос не оборвался): через 3,5 с кнопка работает как обычная ссылка,
           а опоздавший генератор окно уже не откроет (каждое нажатие разрешается один раз) */
        var settled = false;
        function once(fn) { return function () { if (settled) return; settled = true; clearTimeout(slow); pending = false; fn(); }; }
        var onFail = once(fallback);
        var slow = setTimeout(onFail, 3500);
        withQr(once(function () { if (openDialog(url)) trackQr(place); else fallback(); }), onFail);
      });
    });

    /* Скрипт с генератором подгружаем заранее, пока человек читает: к нажатию он уже на месте */
    var warmed = false;
    function warm() {
      if (warmed || !canQr || !isComputer()) return;
      warmed = true;
      var idle = window.requestIdleCallback || function (fn) { return setTimeout(fn, 1200); };
      idle(function () { withQr(function () {}, function () {}); });
    }
    warm();

    /* Встроенный браузер приложения на Android (WebView: «; wv)», Instagram, Facebook, VK, Одноклассники) */
    var INAPP = ANDROID && /; wv\)|FBAN|FBAV|Instagram|VKAndroidApp|OKApp/.test(navigator.userAgent);
    var noteEl = null, noteTimer = 0;
    function inappNote(text) {
      if (!noteEl) {
        noteEl = document.createElement('div');
        noteEl.className = 'dl-note';
        noteEl.setAttribute('role', 'status');
        document.body.appendChild(noteEl);
      }
      noteEl.textContent = text;
      noteEl.hidden = false;
      requestAnimationFrame(function () { noteEl.classList.add('is-show'); });
      clearTimeout(noteTimer);
      noteTimer = setTimeout(function () { noteEl.classList.remove('is-show'); setTimeout(function () { noteEl.hidden = true; }, 300); }, 9000);
    }

    /* 2. Телефон: «Загрузка началась» */
    links.forEach(function (link) {
      var done = link.getAttribute('data-done');
      var label = link.querySelector('span');
      if (!done || !label) return;
      var timer = 0, saved = null;
      function restore() {
        if (!saved) return;
        label.textContent = saved.text;
        link.style.minWidth = '';
        link.classList.remove('is-done');
        saved = null;
      }
      link.addEventListener('click', function () {
        if (!saved) {
          saved = { text: label.textContent };
          link.style.minWidth = link.offsetWidth + 'px'; /* кнопка не прыгает, если новая подпись чуть длиннее */
        }
        label.textContent = done;
        link.classList.add('is-done');
        announce(done);
        clearTimeout(timer);
        timer = setTimeout(restore, 3800);
      });
    });
    /* Подсказка встроенного браузера — при любом режиме ссылки (файл, страница или переадресация на файл), кроме «прокрутить вверх» и iPhone */
    if (INAPP && config.inapp) {
      links.forEach(function (link) {
        link.addEventListener('click', function () {
          if ((link.getAttribute('href') || '').charAt(0) === '#' || link.hasAttribute('data-ios-on')) return;
          inappNote(config.inapp);
        });
      });
    }

  }


  /* Первый экран на телефоне: уведомление Директолога поверх Директа. Выезжает, когда сцена появилась на экране;
     «Заблокировать» — строка «Окна — РСЯ» в Директе становится зелёной, «Позже» — уведомление просто уходит. */
  function initPush() {
    var root = document.querySelector('[data-push]');
    if (!root) return;
    var toast = root.querySelector('[data-push-toast]');
    var row = root.querySelector('.pd-row.is-first .pd-st');
    var card = root.querySelector('[data-push-card]');
    var timer = 0;
    /* Пока уведомление не выехало (и после того, как ушло), его кнопки недоступны и с клавиатуры */
    if (card) card.setAttribute('inert', '');
    function show() { root.classList.add('is-in'); if (card && !root.classList.contains('is-gone')) card.removeAttribute('inert'); }
    if ('IntersectionObserver' in window) {
      var io = new IntersectionObserver(function (es) { if (es[es.length - 1].isIntersecting) { setTimeout(show, 500); io.disconnect(); } }, { threshold: 0.35 });
      io.observe(root);
    } else { show(); }
    root.addEventListener('click', function (e) {
      var b = e.target.closest && e.target.closest('[data-push-act]');
      if (!b || root.classList.contains('is-gone')) return;
      var ok = b.getAttribute('data-push-act') === 'ok';
      root.classList.add('is-gone');
      if (card) card.setAttribute('inert', '');
      if (ok) {
        root.classList.add('is-off');
        if (row) row.textContent = 'Площадка заблокирована';
        if (toast) {
          toast.textContent = '✓ Площадка заблокирована'; toast.classList.add('is-show'); root.classList.add('is-toast');
          clearTimeout(timer); timer = setTimeout(function () { toast.classList.remove('is-show'); root.classList.remove('is-toast'); }, 2600);
        }
      }
      heroCta(); /* кнопки уведомления исчезли: фокус на главную кнопку первого экрана */
    });
  }

  /* Пункты меню из админки, которые ведут на раздел, которого на этой странице нет (раздел выключен), убираются */
  function initNavGuard() {
    Array.prototype.forEach.call(document.querySelectorAll('.nav a[href^="#"], .m-menu-list a[href^="#"], .footer-app a[href^="#"]'), function (a) {
      var id = a.getAttribute('href').slice(1);
      if (id && !document.getElementById(id)) { var li = a.closest('li'); (li || a).parentNode.removeChild(li || a); }
    });
  }

  /* Each part starts on its own: if one fails on an unusual browser, the others (the cookie banner above all) still work. */
  [initNavGuard, initIosLinks, initPush, initRails, initPause, initIosCarousel, initIosSteps, initIosForm, initSupportForm, initReveal, initAccordion,
    initHeader, initLanguage, initMenu, initDock, initDownloadFx, initTracking, initConsent,
    initCtaFx, initBizTabs, initLive, initStory, initSwipe, initDemo, initHeroFx, initGlowLater, initSpy].forEach(function (start) {
    try { start(); } catch (error) { if (window.console && console.error) console.error(error); }
  });
})();
