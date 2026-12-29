/*!
 * AdaptGo — main.js
 * ARTECT · vanilla JS + Swiper 11
 * Движение — по принципам Apple «Designing Fluid Interfaces»:
 * отклик на нажатие, 1:1 при перетаскивании, передача скорости в пружину,
 * проекция импульса, «резинка» у границ, прерываемость любой анимации.
 */
(function () {
  'use strict';

  var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  var desktop = window.matchMedia('(min-width: 1024px)');
  var $ = function (sel, root) { return (root || document).querySelector(sel); };
  var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };

  var rubFmt = new Intl.NumberFormat('ru-RU');
  function rub(n) { return rubFmt.format(n) + '\u00a0₽'; }

  function store(key, val) {
    try {
      if (val === undefined) return window.localStorage.getItem(key);
      window.localStorage.setItem(key, val);
    } catch (e) { return null; }
  }

  /* ------------------------------------------------------------------
     Физика: пружина (параметры Apple — response / dampingRatio)
     ------------------------------------------------------------------ */
  function createSpring(apply) {
    var x = 0, v = 0, target = 0, raf = 0, onDone = null;

    function stop() { if (raf) cancelAnimationFrame(raf); raf = 0; }

    return {
      get value() { return x; },
      get running() { return !!raf; },
      set: function (val) { stop(); x = val; v = 0; apply(x); },
      stop: stop,
      to: function (t, opts) {
        opts = opts || {};
        target = t;
        if (typeof opts.velocity === 'number') v = opts.velocity;
        onDone = opts.onDone || null;
        if (reduceMotion.matches) { stop(); x = t; v = 0; apply(x); if (onDone) onDone(); return; }
        var response = opts.response || 0.38;
        var ratio = opts.damping == null ? 1 : opts.damping;
        var k = Math.pow(2 * Math.PI / response, 2);
        var c = 4 * Math.PI * ratio / response;
        var last = performance.now();
        stop();
        var step = function (now) {
          var dt = Math.min((now - last) / 1000, 1 / 30);
          last = now;
          for (var i = 0; i < 4; i++) {
            var a = -k * (x - target) - c * v;
            v += a * dt / 4;
            x += v * dt / 4;
          }
          apply(x);
          if (Math.abs(v) < 2 && Math.abs(x - target) < 0.5) {
            x = target; v = 0; apply(x); raf = 0;
            if (onDone) onDone();
            return;
          }
          raf = requestAnimationFrame(step);
        };
        raf = requestAnimationFrame(step);
      }
    };
  }

  // Проекция точки остановки по скорости (как инерция прокрутки)
  function project(velocity, rate) {
    rate = rate || 0.998;
    return (velocity / 1000) * rate / (1 - rate);
  }

  // «Резинка» за границей
  function rubberband(over, dim, c) {
    c = c || 0.55;
    return (over * dim * c) / (dim + c * Math.abs(over));
  }

  /* Перетаскивание по одной оси с порогом, захватом указателя и историей скорости */
  function draggable(el, opts) {
    var axis = opts.axis;
    var start = null, tracking = false, history = [];

    function pos(e) { return axis === 'x' ? e.clientX : e.clientY; }
    function other(e) { return axis === 'x' ? e.clientY : e.clientX; }

    el.addEventListener('pointerdown', function (e) {
      if (e.button !== 0 || (opts.enabled && !opts.enabled())) return;
      if (e.target.closest('input, select, textarea')) return;
      start = { p: pos(e), o: other(e), id: e.pointerId, base: opts.getValue() };
      tracking = false;
      history = [{ p: start.p, t: e.timeStamp }];
    });

    el.addEventListener('pointermove', function (e) {
      if (!start || e.pointerId !== start.id) return;
      var d = pos(e) - start.p;
      if (!tracking) {
        var dOther = Math.abs(other(e) - start.o);
        if (Math.abs(d) < 10) return;              // гистерезис ~10px
        if (dOther > Math.abs(d)) { start = null; return; } // это прокрутка
        tracking = true;
        el.setPointerCapture(e.pointerId);
        opts.onStart && opts.onStart();
        start.p = pos(e); start.base = opts.getValue(); d = 0; // учитываем точку захвата
      }
      history.push({ p: pos(e), t: e.timeStamp });
      if (history.length > 6) history.shift();
      opts.onMove(start.base + d);
    });

    function end(e) {
      if (!start || e.pointerId !== start.id) return;
      if (tracking) {
        var a = history[0], b = history[history.length - 1];
        var dt = (b.t - a.t) / 1000;
        var vel = dt > 0 ? (b.p - a.p) / dt : 0;
        opts.onEnd(vel);
        // гасим клик после перетаскивания
        el.addEventListener('click', function swallow(ev) { ev.stopPropagation(); ev.preventDefault(); el.removeEventListener('click', swallow, true); }, true);
      }
      start = null; tracking = false;
    }
    el.addEventListener('pointerup', end);
    el.addEventListener('pointercancel', end);
  }

  /* Ловушка фокуса для модальных панелей */
  function trapFocus(container, e) {
    if (e.key !== 'Tab') return;
    var f = $$('a[href], button:not([disabled]), input:not([disabled]), select, textarea, [tabindex]:not([tabindex="-1"])', container)
      .filter(function (n) { return n.offsetParent !== null; });
    if (!f.length) return;
    var first = f[0], last = f[f.length - 1];
    if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
    else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
  }

  /* ------------------------------------------------------------------
     Шапка: закрепляется после прокрутки, показывается при движении вверх
     ------------------------------------------------------------------ */
  function initHeader() {
    var header = $('[data-header]');
    if (!header) return;
    var bar = $('[data-header-bar]', header);
    var root = document.documentElement;
    var pinned = false, revealed = false, lastY = window.scrollY, ticking = false;
    var barTop = 0, barH = 0, pinnedH = 0;

    function measure() {
      if (pinned) return;
      barH = bar.offsetHeight;
      barTop = bar.getBoundingClientRect().top + window.scrollY;
      root.style.setProperty('--bar-h', barH + 'px');
    }

    function setOffset() {
      root.style.setProperty('--bar-offset', (pinned && revealed ? pinnedH : 0) + 'px');
    }

    function update() {
      ticking = false;
      var y = window.scrollY;
      var dy = y - lastY;
      if (!pinned && y > barTop + barH + 80) {
        pinned = true;
        header.classList.add('header--pinned');
        pinnedH = bar.offsetHeight;
      } else if (pinned && y <= barTop) {
        pinned = false; revealed = false;
        header.classList.remove('header--pinned', 'header--revealed');
        measure();
      }
      if (pinned) {
        if (dy < -6 && !revealed) { revealed = true; header.classList.add('header--revealed'); }
        else if (dy > 6 && revealed) { revealed = false; header.classList.remove('header--revealed'); }
      }
      if (Math.abs(dy) > 6) lastY = y;
      setOffset();
    }

    measure();
    window.addEventListener('scroll', function () {
      if (!ticking) { ticking = true; requestAnimationFrame(update); }
    }, { passive: true });
    window.addEventListener('resize', function () { measure(); update(); });
    // Фокус с клавиатуры внутри скрытой шапки — показываем её
    bar.addEventListener('focusin', function () {
      if (pinned && !revealed) { revealed = true; header.classList.add('header--revealed'); setOffset(); }
    });
  }

  /* ------------------------------------------------------------------
     Мобильное меню: выезжает справа, тянется пальцем, уходит туда же
     ------------------------------------------------------------------ */
  function initDrawer() {
    var drawer = $('[data-drawer]');
    if (!drawer) return;
    var panel = $('[data-drawer-panel]', drawer);
    var scrim = $('.drawer__scrim', drawer);
    var opener = $('[data-drawer-open]');
    var isOpen = false, lastFocus = null;

    drawer.style.setProperty('transition', 'none');
    panel.style.transition = 'none';
    scrim.style.transition = 'none';

    function width() { return panel.offsetWidth || 360; }
    var spring = createSpring(function (x) {
      if (reduceMotion.matches) {
        panel.style.transform = 'none';
        panel.style.opacity = x >= width() ? 0 : 1;
      } else {
        panel.style.transform = 'translate3d(' + x + 'px,0,0)';
      }
      scrim.style.opacity = Math.max(0, 1 - x / width());
    });
    spring.set(width() * 1.05);

    function open() {
      if (isOpen) return;
      isOpen = true;
      lastFocus = document.activeElement;
      drawer.classList.add('is-open');
      drawer.inert = false;
      opener && opener.setAttribute('aria-expanded', 'true');
      document.body.classList.add('is-locked');
      spring.to(0, { response: 0.36, damping: 1 });
      setTimeout(function () { var c = $('[data-drawer-close].icon-btn', drawer); c && c.focus(); }, 50);
    }
    function close(velocity) {
      if (!isOpen) return;
      isOpen = false;
      drawer.inert = true;
      opener && opener.setAttribute('aria-expanded', 'false');
      document.body.classList.remove('is-locked');
      spring.to(width() * 1.05, {
        velocity: velocity, response: 0.34, damping: 1,
        onDone: function () { if (!isOpen) drawer.classList.remove('is-open'); }
      });
      lastFocus && lastFocus.focus && lastFocus.focus();
    }

    opener && opener.addEventListener('click', open);
    $$('[data-drawer-close]', drawer).forEach(function (b) { b.addEventListener('click', function () { close(); }); });
    $$('.menu__link', drawer).forEach(function (a) { a.addEventListener('click', function () { close(); }); });
    drawer.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') close();
      trapFocus(panel, e);
    });
    desktop.addEventListener('change', function (m) { if (m.matches) close(); });

    draggable(panel, {
      axis: 'x',
      enabled: function () { return isOpen; },
      getValue: function () { return spring.value; },
      onStart: function () { spring.stop(); },
      onMove: function (x) { spring.set(x < 0 ? rubberband(x, width()) : x); },
      onEnd: function (v) {
        var end = spring.value + project(v);
        if (end > width() * 0.5) close(v);
        else spring.to(0, { velocity: v, response: 0.36, damping: Math.abs(v) > 600 ? 0.82 : 1 });
      }
    });
  }

  /* ------------------------------------------------------------------
     Первый экран — Swiper
     ------------------------------------------------------------------ */
  function initHero() {
    var el = $('[data-hero]');
    if (!el || !window.Swiper) return;
    var auto = !reduceMotion.matches;
    var swiper = new Swiper(el, {
      loop: true,
      speed: 750,
      parallax: true,
      grabCursor: true,
      autoplay: auto ? { delay: 6500, disableOnInteraction: false, pauseOnMouseEnter: true } : false,
      pagination: {
        el: '[data-hero-pagination]',
        clickable: true,
        bulletClass: 'hero__bullet',
        bulletActiveClass: 'is-active',
        renderBullet: function (i, cls) {
          return '<button type="button" class="' + cls + (auto ? '' : ' is-static') + '" aria-label="Слайд ' + (i + 1) + '"></button>';
        }
      },
      a11y: {
        prevSlideMessage: 'Предыдущий слайд',
        nextSlideMessage: 'Следующий слайд',
        paginationBulletMessage: 'Перейти к слайду {{index}}',
        slideLabelMessage: '{{index}} из {{slidesLength}}'
      },
      keyboard: { enabled: true, onlyInViewport: true },
      on: {
        autoplayTimeLeft: function (s, time, progress) {
          var b = $('.hero__bullet.is-active', el);
          if (b) b.style.setProperty('--progress', (1 - progress).toFixed(3));
        },
        slideChange: function () {
          $$('.hero__bullet', el).forEach(function (b) { b.style.setProperty('--progress', 0); });
        }
      }
    });
    // Пауза, когда слайдер вне экрана или вкладка скрыта
    if (auto && 'IntersectionObserver' in window) {
      new IntersectionObserver(function (entries) {
        entries.forEach(function (en) {
          if (!swiper.autoplay) return;
          if (en.isIntersecting) swiper.autoplay.resume(); else swiper.autoplay.pause();
        });
      }, { threshold: 0.2 }).observe(el);
    }
  }

  /* ------------------------------------------------------------------
     Появление блоков при прокрутке
     ------------------------------------------------------------------ */
  function initReveal() {
    var items = $$('[data-reveal]');
    var chat = $('[data-chat]');
    if (!('IntersectionObserver' in window) || reduceMotion.matches) {
      items.forEach(function (n) { n.classList.add('is-revealed'); });
      if (chat) chat.classList.add('is-visible');
      return;
    }
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) { en.target.classList.add('is-revealed'); io.unobserve(en.target); }
      });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.12 });
    items.forEach(function (n) { io.observe(n); });

    if (chat) {
      var io2 = new IntersectionObserver(function (entries) {
        if (entries[0].isIntersecting) { chat.classList.add('is-visible'); io2.disconnect(); }
      }, { threshold: 0.4 });
      io2.observe(chat);
    }
  }

  /* ------------------------------------------------------------------
     Аккордеон: высота анимируется от текущего значения (прерываемо)
     ------------------------------------------------------------------ */
  function initAccordion() {
    $$('[data-accordion]').forEach(function (d) {
      var summary = $('summary', d);
      var content = $('.accordion__content', d);
      var anim = null;
      summary.addEventListener('click', function (e) {
        if (reduceMotion.matches || !content.animate) return;
        e.preventDefault();
        var from = content.getBoundingClientRect().height;
        if (anim) anim.cancel();
        var opening = !d.open || d.dataset.closing === '1';
        if (opening) {
          d.dataset.closing = '';
          d.open = true;
          var to = content.scrollHeight;
          anim = content.animate({ height: [from + 'px', to + 'px'] }, { duration: 380, easing: 'cubic-bezier(0.22, 1, 0.36, 1)' });
          anim.onfinish = function () { anim = null; };
        } else {
          d.dataset.closing = '1';
          anim = content.animate({ height: [from + 'px', '0px'] }, { duration: 320, easing: 'cubic-bezier(0.22, 1, 0.36, 1)' });
          anim.onfinish = function () { d.open = false; d.dataset.closing = ''; anim = null; };
        }
      });
    });
  }

  /* ------------------------------------------------------------------
     Корзина: бейдж, тост, кнопки «в избранное»
     ------------------------------------------------------------------ */
  var toastTimer = null;
  // link: undefined — «В корзину», false — без ссылки, {href, text} — своя
  function toast(text, link) {
    var t = $('[data-toast]');
    if (!t) return;
    var a = $('a', t);
    if (!a.dataset.href) { a.dataset.href = a.getAttribute('href'); a.dataset.text = a.textContent; }
    $('[data-toast-text]', t).textContent = text;
    a.hidden = link === false;
    a.href = link ? link.href : a.dataset.href;
    a.textContent = link ? link.text : a.dataset.text;
    t.classList.add('is-visible');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { t.classList.remove('is-visible'); }, 3200);
  }

  function setCartCount(n, bump) {
    n = parseInt(n, 10) || 0;
    $$('[data-cart-count]').forEach(function (b) {
      b.textContent = n;
      b.hidden = !n;
      if (bump) { b.classList.remove('is-bump'); void b.offsetWidth; b.classList.add('is-bump'); }
    });
    var link = $('[data-cart-link]');
    if (link) link.setAttribute('aria-label', n ? 'Корзина, товаров: ' + n : 'Корзина');
  }

  // Избранное и сравнение хранятся в браузере посетителя
  function savedList(kind) {
    try { return JSON.parse(store('adaptgo-' + kind) || '[]') || []; } catch (e) { return []; }
  }
  function syncSaved() {
    $$('[data-saved-count]').forEach(function (b) {
      var n = savedList(b.dataset.savedCount).length;
      b.textContent = n; b.hidden = !n;
    });
  }
  function markToggles(root) {
    ['fav', 'compare'].forEach(function (kind) {
      var list = savedList(kind);
      $$('[data-toggle="' + kind + '"]', root).forEach(function (b) {
        b.setAttribute('aria-pressed', list.indexOf(b.dataset.id) > -1 ? 'true' : 'false');
      });
    });
  }

  function addToCart(btn, data) {
    if (btn.disabled) return;
    btn.disabled = true;
    btn.setAttribute('aria-busy', 'true');
    var body = new FormData();
    Object.keys(data).forEach(function (k) { body.append(k, data[k]); });
    fetch('/?wc-ajax=add_to_cart', { method: 'POST', body: body, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (r) {
        if (!r || r.error) { toast('Не получилось добавить: товара может не быть в наличии', false); return; }
        if (r.fragments) setCartCount(r.fragments.ag_count, true);
        toast('Товар добавлен в корзину');
        if (btn.classList.contains('btn')) {
          if (!btn.dataset.label) btn.dataset.label = btn.innerHTML;
          btn.classList.add('is-done');
          btn.innerHTML = '<svg class="icon" aria-hidden="true"><use href="#i-check"/></svg>Добавлено';
          clearTimeout(btn._t);
          btn._t = setTimeout(function () { btn.classList.remove('is-done'); btn.innerHTML = btn.dataset.label; }, 1800);
        }
      })
      .catch(function () { toast('Нет связи с сайтом. Попробуйте ещё раз', false); })
      .then(function () { btn.disabled = false; btn.removeAttribute('aria-busy'); });
  }

  function initCartButtons() {
    markToggles();
    document.addEventListener('click', function (e) {
      var add = e.target.closest('[data-add-to-cart]');
      if (add) {
        e.preventDefault();
        var form = add.closest('[data-buy]');
        var vid = form && $('[data-variation-id]', form);
        var id = vid ? vid.value : add.dataset.addToCart;
        if (id && id !== '0') addToCart(add, { product_id: id, quantity: 1 });
        return;
      }
      var tg = e.target.closest('[data-toggle]');
      if (tg) {
        var kind = tg.dataset.toggle, list = savedList(kind), i = list.indexOf(tg.dataset.id);
        if (i > -1) list.splice(i, 1); else list.push(tg.dataset.id);
        store('adaptgo-' + kind, JSON.stringify(list.slice(-60)));
        markToggles();
        if (i < 0) {
          toast(kind === 'fav' ? 'Товар в избранном' : 'Товар добавлен к сравнению', kind === 'fav'
            ? { href: '/favorites/', text: 'Смотреть' } : { href: '/compare/', text: 'Сравнить' });
        }
        syncSaved();
        document.dispatchEvent(new CustomEvent('adaptgo:saved', { detail: kind }));
      }
    });
  }

  /* Плавающая кнопка прячется над подвалом */
  function initFab() {
    var fab = $('[data-help-fab]');
    var footer = $('.footer');
    if (!fab || !footer) return;
    var nearFooter = false, scrollingDown = false, lastY = window.scrollY;
    function sync() { fab.classList.toggle('is-hidden', nearFooter || scrollingDown); }
    if ('IntersectionObserver' in window) {
      new IntersectionObserver(function (entries) { nearFooter = entries[0].isIntersecting; sync(); }, { threshold: 0.05 }).observe(footer);
    }
    // На мобильных кнопка не закрывает контент при чтении: прячется при прокрутке вниз
    window.addEventListener('scroll', function () {
      var y = window.scrollY;
      if (Math.abs(y - lastY) < 8) return;
      scrollingDown = !desktop.matches && y > lastY && y > 200;
      lastY = y; sync();
    }, { passive: true });
  }

  /* ИИ-консультант (inc/assistant.php): кнопки «Помощь с выбором», «Начать диалог»
     и ссылки на #assistant открывают окно чата. Пока окно не загрузилось —
     ведут к блоку #assistant, как обычные ссылки */
  function initAssistant() {
    var sel = '[data-help-fab], a[href$="#assistant"], #assistant .assistant__content .btn';
    document.addEventListener('click', function (e) {
      var a = e.target.closest(sel);
      if (!a || !window.ArtectChat) return;
      e.preventDefault();
      if (a.hasAttribute('data-help-fab')) window.ArtectChat.toggle();
      else window.ArtectChat.open();
    });
    var form = $('#assistant .chat__form');
    if (form) form.addEventListener('submit', function () { if (window.ArtectChat) window.ArtectChat.open(); });
  }

  /* ------------------------------------------------------------------
     Каталог: фильтры-шторка (мобильные), вид, счётчик
     ------------------------------------------------------------------ */
  function initFilters() {
    var sheet = $('[data-sheet]');
    if (!sheet) return;
    var scrim = $('.sheet-scrim');
    var opener = $('[data-sheet-open]');
    var isOpen = false, lastFocus = null;

    function h() { return sheet.offsetHeight || 600; }
    var spring = createSpring(function (y) {
      if (desktop.matches) { sheet.style.transform = ''; return; }
      sheet.style.transform = 'translate3d(0,' + y + 'px,0)';
      scrim.style.opacity = Math.max(0, 1 - y / h());
    });

    function open() {
      if (desktop.matches || isOpen) return;
      isOpen = true;
      lastFocus = document.activeElement;
      sheet.classList.add('is-open', 'is-dragging');
      scrim.classList.add('is-open');
      scrim.style.transition = 'none';
      opener && opener.setAttribute('aria-expanded', 'true');
      sheet.setAttribute('role', 'dialog');
      sheet.setAttribute('aria-modal', 'true');
      document.body.classList.add('is-locked');
      if (!spring.running) spring.set(h());
      spring.to(0, { response: 0.4, damping: 1 });
      setTimeout(function () { var c = $('.filters__close', sheet); c && c.focus(); }, 50);
    }
    function close(v) {
      if (!isOpen) return;
      isOpen = false;
      opener && opener.setAttribute('aria-expanded', 'false');
      document.body.classList.remove('is-locked');
      sheet.removeAttribute('aria-modal');
      sheet.removeAttribute('role');
      spring.to(h(), {
        velocity: v, response: 0.36, damping: 1,
        onDone: function () {
          if (isOpen) return;
          sheet.classList.remove('is-open', 'is-dragging');
          scrim.classList.remove('is-open');
          sheet.style.transform = ''; scrim.style.opacity = ''; scrim.style.transition = '';
        }
      });
      lastFocus && lastFocus.focus && lastFocus.focus();
    }

    $$('[data-sheet-close]').forEach(function (b) { b.addEventListener('click', function () { close(); }); });
    sheet.addEventListener('keydown', function (e) {
      if (!isOpen) return;
      if (e.key === 'Escape') close();
      trapFocus(sheet, e);
    });
    desktop.addEventListener('change', function () {
      if (desktop.matches) {
        isOpen = false; spring.stop();
        sheet.classList.remove('is-open', 'is-dragging');
        scrim.classList.remove('is-open');
        sheet.style.transform = ''; document.body.classList.remove('is-locked');
      }
    });

    $$('[data-sheet-handle], [data-sheet-drag]').forEach(function (zone) {
      draggable(zone, {
        axis: 'y',
        enabled: function () { return isOpen; },
        getValue: function () { return spring.value; },
        onStart: function () { spring.stop(); },
        onMove: function (y) { spring.set(y < 0 ? rubberband(y, h()) : y); },
        onEnd: function (v) {
          var end = spring.value + project(v);
          if (end > h() * 0.4) close(v);
          else spring.to(0, { velocity: v, response: 0.38, damping: Math.abs(v) > 600 ? 0.82 : 1 });
        }
      });
    });
    var handle = $('[data-sheet-handle]');
    handle && handle.addEventListener('click', function () { close(); });

    // Фильтры применяются сразу: подгружаем раздел и меняем только список
    var form = $('[data-filters]');
    var timer = 0;
    function url() {
      var q = new URLSearchParams();
      new FormData(form).forEach(function (v, k) { if (v !== '') q.append(k, v); });
      var s = q.toString();
      return form.action + (s ? (form.action.indexOf('?') > -1 ? '&' : '?') + s : '');
    }
    function apply() {
      var n = $$('input[type="checkbox"]:checked', form).length;
      $$('input[type="number"]', form).forEach(function (i) { if (i.value) n++; });
      $$('[data-filters-count]').forEach(function (c) { c.textContent = n; });
      loadCatalog(url(), false);
    }
    if (form) {
      form.addEventListener('change', function () { clearTimeout(timer); timer = setTimeout(apply, 250); });
      form.addEventListener('submit', function (e) { e.preventDefault(); clearTimeout(timer); apply(); });
      document.addEventListener('change', function (e) {
        if (!e.target.matches('[data-sort]')) return;
        var h = $('input[name="orderby"]', form);
        if (!h) { h = document.createElement('input'); h.type = 'hidden'; h.name = 'orderby'; form.prepend(h); }
        h.value = e.target.value;
        apply();
      });
    }
    // Кнопка «Фильтры» приходит заново вместе со списком
    document.addEventListener('click', function (e) {
      if (e.target.closest('[data-sheet-open]')) { opener = e.target.closest('[data-sheet-open]'); open(); }
      var more = e.target.closest('[data-more]');
      if (more) { e.preventDefault(); loadCatalog(more.href, true); }
    });
    window.addEventListener('popstate', function () { location.reload(); });
  }

  /* Подгрузка каталога: фильтры, сортировка, «Показать ещё» */
  var catalogReq = 0;
  function loadCatalog(href, append) {
    var box = $('[data-catalog-content]');
    if (!box) { location.href = href; return; }
    var id = ++catalogReq;
    box.setAttribute('aria-busy', 'true');
    fetch(href, { credentials: 'same-origin' })
      .then(function (r) { if (!r.ok) throw 0; return r.text(); })
      .then(function (html) {
        if (id !== catalogReq) return;
        var doc = new DOMParser().parseFromString(html, 'text/html');
        var fresh = $('[data-catalog-content]', doc);
        if (!fresh) throw 0;
        if (append) {
          var list = $('[data-products]', box);
          $$('[data-products] > *', fresh).forEach(function (n) { list.appendChild(n); });
          var pg = $('[data-pagination]', box), np = $('[data-pagination]', fresh);
          if (pg && np) pg.replaceWith(np); else if (pg) pg.remove();
        } else {
          box.innerHTML = fresh.innerHTML;
          ['.page-head__count', '[data-filters-total]'].forEach(function (s) {
            var a = $(s), b = $(s, doc);
            if (a && b) a.textContent = b.textContent;
          });
          history.pushState(null, '', href);
        }
        applyView();
        markToggles(box);
      })
      .catch(function () { if (id === catalogReq) location.href = href; })
      .then(function () { if (id === catalogReq) box.removeAttribute('aria-busy'); });
  }

  function applyView() {
    var list = $('[data-products]');
    if (!list) return;
    var isList = store('adaptgo-view') === 'list';
    list.classList.toggle('products--list', isList);
    $$('[data-view]').forEach(function (x) {
      var on = (x.dataset.view === 'list') === isList;
      x.setAttribute('aria-pressed', on ? 'true' : 'false');
      x.classList.toggle('icon-btn--white', !on);
    });
  }
  function initView() {
    applyView();
    document.addEventListener('click', function (e) {
      var b = e.target.closest('[data-view]');
      if (b) { store('adaptgo-view', b.dataset.view); applyView(); }
    });
  }

  /* ------------------------------------------------------------------
     Карточка товара
     ------------------------------------------------------------------ */
  function initProduct() {
    var root = $('[data-product]');
    if (!root) return;

    // Галерея + миниатюры
    var main = null;
    if (window.Swiper && $('[data-gallery]')) {
      var thumbs = $('[data-gallery-thumbs]') && new Swiper('[data-gallery-thumbs]', {
        slidesPerView: 'auto', spaceBetween: 8, watchSlidesProgress: true, freeMode: true
      });
      main = new Swiper('[data-gallery]', {
        spaceBetween: 16, speed: 450, grabCursor: true,
        keyboard: { enabled: true, onlyInViewport: true },
        thumbs: thumbs ? { swiper: thumbs } : undefined,
        a11y: { prevSlideMessage: 'Предыдущее фото', nextSlideMessage: 'Следующее фото' }
      });
    }

    // Варианты: цена, старая цена и доступность по выбранному сочетанию
    var dataEl = $('[data-variations]', root);
    if (dataEl) {
      var variations = JSON.parse(dataEl.textContent);
      var priceEl = $('[data-price]', root), oldEl = $('[data-old-price]', root);
      var idEl = $('[data-variation-id]', root), btn = $('[data-add-to-cart]', root);
      var form = $('[data-buy]', root);
      var names = [];
      $$('[data-option]', form).forEach(function (o) { if (names.indexOf(o.name) < 0) names.push(o.name); });
      var pick = function (first) {
        var fd = new FormData(form);
        var want = names.map(function (n) { return fd.get(n); }).join('\u0001');
        var v = variations.filter(function (x) { return x[1].join('\u0001') === want; })[0];
        idEl.value = v ? v[0] : '';
        priceEl.textContent = v ? v[2] : 'Нет такого варианта';
        oldEl.textContent = v ? v[3] : '';
        oldEl.hidden = !(v && v[3]);
        if (btn) btn.disabled = !(v && v[4]);
        if (!first) { priceEl.classList.remove('is-changing'); void priceEl.offsetWidth; priceEl.classList.add('is-changing'); }
      };
      form.addEventListener('change', function (e) { if (e.target.matches('[data-option]')) pick(false); });
      pick(true);
    }

    // Лайтбокс: раскрывается из кнопки, закрывается в неё же
    var dlg = $('[data-lightbox]');
    var lbSwiper = null;
    var frame = dlg && $('.lightbox__frame', dlg);
    function openLb(originEl) {
      if (!dlg || !dlg.showModal) return;
      var idx = main ? main.activeIndex : 0;
      if (originEl) {
        var r = originEl.getBoundingClientRect();
        dlg.showModal();
        var f = frame.getBoundingClientRect();
        frame.style.transformOrigin = (r.left + r.width / 2 - f.left) + 'px ' + (r.top + r.height / 2 - f.top) + 'px';
      } else {
        dlg.showModal();
      }
      if (!lbSwiper && window.Swiper) {
        lbSwiper = new Swiper('[data-lightbox-swiper]', {
          initialSlide: idx, zoom: { maxRatio: 3 }, keyboard: { enabled: true },
          navigation: { prevEl: '[data-lightbox-prev]', nextEl: '[data-lightbox-next]' },
          on: { slideChange: function (s) { if (main) main.slideTo(s.activeIndex, 0); } }
        });
      } else if (lbSwiper) {
        lbSwiper.slideTo(idx, 0);
      }
      document.body.classList.add('is-locked');
      requestAnimationFrame(function () { dlg.classList.add('is-open'); });
    }
    function closeLb() {
      if (!dlg.open) return;
      dlg.classList.remove('is-open');
      document.body.classList.remove('is-locked');
      var done = function () { dlg.close(); };
      if (reduceMotion.matches) done(); else setTimeout(done, 320);
    }
    var zoomBtn = $('[data-lightbox-open]');
    zoomBtn && zoomBtn.addEventListener('click', function () { openLb(zoomBtn); });
    if (dlg) $$('.gallery__slide', root).forEach(function (s) { s.addEventListener('click', function () { openLb(s); }); });
    if (dlg) {
      $('[data-lightbox-close]', dlg).addEventListener('click', closeLb);
      dlg.addEventListener('cancel', function (e) { e.preventDefault(); closeLb(); });
      dlg.addEventListener('click', function (e) { if (e.target === dlg) closeLb(); });
    }

    // Похожие товары
    if (window.Swiper && $('[data-related]')) {
      new Swiper('[data-related]', {
        slidesPerView: 1.35, spaceBetween: 12, speed: 500, grabCursor: true,
        navigation: { prevEl: '[data-related-prev]', nextEl: '[data-related-next]' },
        breakpoints: { 640: { slidesPerView: 2.2 }, 768: { slidesPerView: 3, spaceBetween: 16 }, 1024: { slidesPerView: 4, spaceBetween: 16 } }
      });
    }

    initTabs();
  }

  /* Вкладки-якоря: индикатор едет от текущей позиции, следит за прокруткой */
  function initTabs() {
    var tabs = $('[data-tabs]');
    if (!tabs) return;
    var list = $('.tabs__list', tabs);
    var ind = $('[data-tabs-indicator]', tabs);
    var links = $$('[data-tab]', tabs);
    var current = null, lockUntil = 0;

    function activate(link) {
      if (!link || link === current) return;
      current = link;
      links.forEach(function (l) { l.classList.toggle('is-active', l === link); if (l === link) l.setAttribute('aria-current', 'location'); else l.removeAttribute('aria-current'); });
      ind.style.width = link.offsetWidth + 'px';
      ind.style.transform = 'translateX(' + link.offsetLeft + 'px)';
      var target = link.offsetLeft - (list.clientWidth - link.offsetWidth) / 2;
      list.scrollTo({ left: target, behavior: reduceMotion.matches ? 'auto' : 'smooth' });
    }
    links.forEach(function (l) {
      l.addEventListener('click', function () { lockUntil = Date.now() + 900; current = null; activate(l); });
    });
    requestAnimationFrame(function () {
      ind.style.transition = 'none';
      var a = $('.is-active', tabs) || links[0];
      current = null; activate(a);
      requestAnimationFrame(function () { ind.style.transition = ''; });
    });
    window.addEventListener('resize', function () { var a = current; current = null; activate(a); });

    if ('IntersectionObserver' in window) {
      var map = {};
      links.forEach(function (l) { var s = document.getElementById(l.getAttribute('href').slice(1)); if (s) map[s.id] = l; });
      var io = new IntersectionObserver(function (entries) {
        if (Date.now() < lockUntil) return;
        entries.forEach(function (en) { if (en.isIntersecting && map[en.target.id]) activate(map[en.target.id]); });
      }, { rootMargin: '-35% 0px -60% 0px' });
      Object.keys(map).forEach(function (id) { io.observe(document.getElementById(id)); });
      // Выше первого раздела — активна первая вкладка
      var first = document.getElementById(links[0].getAttribute('href').slice(1));
      window.addEventListener('scroll', function () {
        if (first && Date.now() > lockUntil && first.getBoundingClientRect().top > window.innerHeight * 0.4) activate(links[0]);
      }, { passive: true });
    }
  }

  /* ------------------------------------------------------------------
     Корзина: каждое изменение сразу считает сервер
     ------------------------------------------------------------------ */
  function initCart() {
    if (!$('[data-cart]')) return;
    var timer = 0, req = 0;
    function swap(p) {
      var id = ++req, box = $('[data-cart]');
      box.setAttribute('aria-busy', 'true');
      p.then(function (r) { return r.text(); }).then(function (html) {
        if (id !== req) return;
        var fresh = $('[data-cart]', new DOMParser().parseFromString(html, 'text/html'));
        if (!fresh) { location.reload(); return; }
        $('[data-cart]').replaceWith(fresh);
        var n = $('[data-cart-total]', fresh);
        setCartCount(n ? n.dataset.cartTotal : 0);
        markToggles(fresh);
      }).catch(function () { location.reload(); });
    }
    function update(extra) {
      var form = $('form[data-cart]');
      if (!form) return;
      var fd = new FormData(form);
      fd.append(extra || 'update_cart', '1');
      swap(fetch(form.action, { method: 'POST', body: fd, credentials: 'same-origin' }));
    }
    function later() { clearTimeout(timer); timer = setTimeout(update, 450); }

    document.addEventListener('click', function (e) {
      var b = e.target.closest('[data-cart] [data-step]');
      if (b) {
        var st = b.closest('[data-stepper]'), input = $('.stepper__value', st), max = parseInt(input.max, 10) || 99;
        input.value = Math.min(max, Math.max(1, (parseInt(input.value, 10) || 1) + parseInt(b.dataset.step, 10)));
        $('[data-step="-1"]', st).disabled = input.value <= 1;
        $('[data-step="1"]', st).disabled = input.value >= max;
        later();
        return;
      }
      var rm = e.target.closest('[data-cart-remove]');
      if (rm) {
        e.preventDefault();
        rm.closest('[data-cart-item]').classList.add('is-removing');
        swap(fetch(rm.href, { credentials: 'same-origin' }));
        return;
      }
      if (e.target.closest('[data-cart-clear]')) { e.preventDefault(); update('ag_clear_cart'); }
    });
    document.addEventListener('change', function (e) {
      if (e.target.matches('[data-cart] .stepper__value')) {
        var v = parseInt(e.target.value, 10);
        e.target.value = Math.min(parseInt(e.target.max, 10) || 99, v >= 1 ? v : 1);
        later();
      } else if (e.target.matches('[data-cart] [data-service]')) later();
    });
    document.addEventListener('submit', function (e) {
      if (e.target.matches('[data-cart]')) { e.preventDefault(); update(); }
    });
  }

  /* Оформление: пересчёт и отправка — штатные WooCommerce, здесь адрес и услуги */
  function initCheckout() {
    var form = $('[data-checkout]');
    if (!form) return;
    form.addEventListener('change', function (e) {
      if (e.target.matches('.shipping_method')) {
        var addr = $('[data-address]', form);
        var pickup = e.target.value.indexOf('local_pickup') === 0;
        addr.hidden = pickup;
        var points = $('[data-pickup]', form);
        if (points) points.hidden = !pickup;
      }
      // Выбор склада запоминаем, чтобы он не сбросился при пересчёте
      if (e.target.name === 'ag_pickup') {
        form.elements.ag_pickup_touched.value = '1';
        if (window.jQuery) window.jQuery(document.body).trigger('update_checkout');
      }
      if (e.target.matches('[data-service]') && window.jQuery) window.jQuery(document.body).trigger('update_checkout');
    });
  }

  /* Форма связи */
  function initFeedback() {
    var f = $('[data-feedback]');
    if (!f) return;
    var err = $('.form-card__error', f), btn = $('button[type="submit"]', f);
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      if (!f.checkValidity()) { var bad = $(':invalid', f); bad && bad.focus(); f.reportValidity(); return; }
      err.hidden = true;
      btn.disabled = true;
      fetch(f.action, { method: 'POST', body: new FormData(f), credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (r) {
          if (!r.success) { err.textContent = r.data || 'Не получилось отправить сообщение.'; err.hidden = false; return; }
          f.classList.add('is-sent');
          f.reset();
          $('.form-card__status', f).scrollIntoView({ block: 'center', behavior: reduceMotion.matches ? 'auto' : 'smooth' });
        })
        .catch(function () { err.textContent = 'Нет связи с сайтом. Попробуйте ещё раз или позвоните нам.'; err.hidden = false; })
        .then(function () { btn.disabled = false; });
    });
  }

  /* ------------------------------------------------------------------
     Меню каталога
     ------------------------------------------------------------------ */
  function initCatalogMenu() {
    var menu = $('[data-cmenu]');
    var openers = $$('[data-cmenu-open]');
    if (!menu || !openers.length) return;
    var pane = $('[data-cmenu-pane]', menu);
    var items = $$('[data-cmenu-item]', menu);
    var cache = {}, timer = 0, isOpen = false, current = null, lastFocus = null;

    function load(id) {
      if (!cache[id]) {
        cache[id] = fetch('/wp-json/adaptgo/v1/menu/' + id).then(function (r) { if (!r.ok) throw 0; return r.json(); })
          .then(function (r) { return r.html; }).catch(function () { delete cache[id]; return ''; });
      }
      return cache[id];
    }
    function place() {
      var bar = $('[data-header-bar]'), header = $('[data-header]');
      var top = header.classList.contains('header--pinned') ? bar.getBoundingClientRect().bottom : header.getBoundingClientRect().bottom;
      menu.style.setProperty('--cmenu-top', Math.max(0, Math.round(top)) + 'px');
    }
    function select(item) {
      if (!desktop.matches || current === item) return;
      current = item;
      items.forEach(function (i) { i.classList.toggle('is-active', i === item); });
      load(item.dataset.cmenuItem).then(function (html) {
        if (current !== item || !html) return;
        pane.innerHTML = html;
        pane.scrollTop = 0;
      });
    }
    function open(btn) {
      isOpen = true;
      lastFocus = btn;
      place();
      var gap = window.innerWidth - document.documentElement.clientWidth;
      document.body.style.paddingRight = gap ? gap + 'px' : '';
      document.body.classList.add('is-locked', 'is-cmenu');
      menu.hidden = false;
      if (!current) current = items[0]; // первая категория уже в разметке
      requestAnimationFrame(function () { menu.classList.add('is-open'); });
      openers.forEach(function (o) { o.setAttribute('aria-expanded', 'true'); });
      if (!desktop.matches) $('.cmenu__top [data-cmenu-close]', menu).focus();
    }
    function close(focus) {
      if (!isOpen) return;
      isOpen = false;
      clearTimeout(timer);
      menu.classList.remove('is-open');
      document.body.classList.remove('is-locked', 'is-cmenu');
      document.body.style.paddingRight = '';
      openers.forEach(function (o) { o.setAttribute('aria-expanded', 'false'); });
      setTimeout(function () { if (!isOpen) menu.hidden = true; }, reduceMotion.matches ? 0 : 250);
      if (focus && lastFocus) lastFocus.focus();
    }
    openers.forEach(function (o) {
      o.addEventListener('click', function (e) {
        if (e.metaKey || e.ctrlKey || e.shiftKey) return;
        e.preventDefault();
        if (isOpen) close(true); else open(o);
      });
    });
    $$('[data-cmenu-close]', menu).forEach(function (b) { b.addEventListener('click', function () { close(true); }); });
    // Категория открывается с небольшой задержкой, чтобы меню не дёргалось под курсором
    items.forEach(function (i) {
      i.addEventListener('mouseenter', function () { clearTimeout(timer); timer = setTimeout(function () { select(i); }, 120); });
      i.addEventListener('mouseleave', function () { clearTimeout(timer); });
      i.addEventListener('focus', function () { select(i); });
      i.addEventListener('keydown', function (e) { if (e.key === 'ArrowRight' && desktop.matches) { e.preventDefault(); select(i); } });
    });
    document.addEventListener('keydown', function (e) {
      if (!isOpen) return;
      if (e.key === 'Escape') close(true);
      if (!desktop.matches) trapFocus(menu, e);
    });
    document.addEventListener('click', function (e) {
      if (isOpen && desktop.matches && !e.target.closest('[data-cmenu-panel], [data-cmenu-open]')) close(false);
    });
    menu.addEventListener('click', function (e) { if (e.target.closest('a[href="#"]')) e.preventDefault(); });
    window.addEventListener('resize', function () { if (isOpen) place(); });
    desktop.addEventListener('change', function () { close(false); });
  }

  /* ------------------------------------------------------------------
     Избранное и сравнение
     ------------------------------------------------------------------ */
  function initSaved() {
    var root = $('[data-saved]');
    if (!root) return;
    var kind = root.dataset.saved, tab = null, diff = false, req = 0;

    function showTab() {
      var tabs = $$('[data-saved-tab]', root);
      if (!tabs.length) return;
      if (!tabs.some(function (b) { return b.dataset.savedTab === tab; })) tab = tabs[0].dataset.savedTab;
      tabs.forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.savedTab === tab ? 'true' : 'false'); });
      $$('[data-group]', root).forEach(function (g) { g.hidden = tab !== '' && g.dataset.group !== tab; });
    }
    function showDiff() {
      var box = $('[data-compare-diff]', root);
      if (box) box.checked = diff;
      $$('.compare', root).forEach(function (c) {
        c.classList.toggle('is-diff', diff);
        $$('.compare__group', c).forEach(function (g) { g.classList.toggle('is-empty', !$('.compare__row:not(.is-same)', g)); });
      });
    }
    function load() {
      var id = ++req;
      root.setAttribute('aria-busy', 'true');
      fetch(root.dataset.src + '?ids=' + savedList(kind).join(','), { cache: 'no-store' })
        .then(function (r) { if (!r.ok) throw 0; return r.json(); })
        .then(function (r) {
          if (id !== req) return;
          store('adaptgo-' + kind, JSON.stringify(r.ids)); // снятые с продажи убираем
          syncSaved();
          root.innerHTML = r.html;
          $$('[data-reveal]', root).forEach(function (n) { n.classList.add('is-revealed'); });
          markToggles(root); showTab(); showDiff();
        })
        .catch(function () { if (id === req) root.innerHTML = '<p class="container">Не получилось загрузить список. Обновите страницу.</p>'; })
        .then(function () { if (id === req) root.removeAttribute('aria-busy'); });
    }
    root.addEventListener('click', function (e) {
      var b = e.target.closest('[data-saved-tab]');
      if (b) { tab = b.dataset.savedTab; showTab(); return; }
      if (e.target.closest('[data-saved-clear]')) { store('adaptgo-' + kind, '[]'); load(); return; }
      var rm = e.target.closest('[data-saved-remove]');
      if (rm) {
        store('adaptgo-' + kind, JSON.stringify(savedList(kind).filter(function (x) { return x !== rm.dataset.savedRemove; })));
        load();
        return;
      }
      var all = e.target.closest('[data-saved-buy]');
      if (all) buyAll(all);
    });
    root.addEventListener('change', function (e) { if (e.target.matches('[data-compare-diff]')) { diff = e.target.checked; showDiff(); } });
    document.addEventListener('adaptgo:saved', function (e) { if (e.detail === kind) load(); });

    // По очереди: корзина на сервере одна, параллельные запросы её затирают
    function buyAll(btn) {
      var ids = $$('.saved-list [data-add-to-cart]', root).map(function (b) { return b.dataset.addToCart; });
      var rest = $$('.saved-list__item', root).length - ids.length;
      if (!ids.length) { toast('Эти товары оформляются на своих страницах', false); return; }
      btn.disabled = true;
      var ok = 0, count = null;
      ids.reduce(function (p, id) {
        return p.then(function () {
          var f = new FormData(); f.append('product_id', id); f.append('quantity', 1);
          return fetch('/?wc-ajax=add_to_cart', { method: 'POST', body: f, credentials: 'same-origin' }).then(function (r) { return r.json(); })
            .then(function (r) { if (r && !r.error && r.fragments) { ok++; count = r.fragments.ag_count; } }).catch(function () {});
        });
      }, Promise.resolve()).then(function () {
        btn.disabled = false;
        if (count !== null) setCartCount(count, true);
        rest += ids.length - ok;
        toast(ok ? 'Добавлено в корзину: ' + ok + (rest ? '. Ещё ' + rest + ' — на странице товара' : '') : 'Не получилось добавить товары', ok ? undefined : false);
      });
    }
    load();
  }

  /* ------------------------------------------------------------------
     Модалки с формами Contact Form 7
     ------------------------------------------------------------------ */
  function formatPhone(v) {
    var d = v.replace(/\D/g, '');
    if (!d) return '';
    if (d[0] === '8' || d[0] === '7') d = d.slice(1);
    d = d.slice(0, 10);
    var o = '+7';
    if (d.length) o += ' (' + d.slice(0, 3);
    if (d.length >= 4) o += ') ' + d.slice(3, 6);
    if (d.length >= 7) o += '-' + d.slice(6, 8);
    if (d.length >= 9) o += '-' + d.slice(8, 10);
    return o;
  }

  function initModals() {
    $$('[data-modal]').forEach(function (dlg) {
      var frame = $('[data-modal-frame]', dlg), view = $('[data-modal-form]', dlg), done = $('[data-modal-done]', dlg);
      var form = $('form', view);
      if (!form || !dlg.showModal) return;
      var role = dlg.id.replace('modal-', '');
      var y = createSpring(function (v) { frame.style.transform = v ? 'translate3d(0,' + v + 'px,0)' : ''; });

      form.setAttribute('novalidate', '');
      var trap = document.createElement('div');
      trap.className = 'visually-hidden';
      trap.setAttribute('aria-hidden', 'true');
      trap.innerHTML = '<input type="text" name="ag_website" tabindex="-1" autocomplete="off">';
      form.appendChild(trap);
      var err = document.createElement('p');
      err.className = 'modal__error';
      err.setAttribute('role', 'alert');
      err.hidden = true;
      var submit = $('[type="submit"]', form);
      submit.parentNode.insertBefore(err, submit);
      submit.disabled = false;

      function open(e) {
        e.preventDefault();
        view.hidden = false; done.hidden = true;
        var set = function (n, v) { var i = form.elements[n]; if (i) i.value = v; };
        set('product-id', view.dataset.product);
        var opts = $$('[data-buy] [data-option]').filter(function (o) { return o.tagName === 'SELECT' || o.checked; }).map(function (o) {
          var g = o.closest('.buy__group'), l = g && $('.buy__label', g);
          return (l ? l.textContent.trim() + ': ' : '') + o.value;
        });
        set('product-options', opts.join('; '));
        var from = this.closest('section, .swiper-slide, aside, footer, header');
        var head = this.closest('.swiper-slide') ? $('.hero__title', this.closest('.swiper-slide')) : from && $('h1, h2', from);
        set('topic', ((head || $('h1')) || {}).textContent || document.title);
        y.set(0);
        dlg.showModal();
        document.body.classList.add('is-locked');
        requestAnimationFrame(function () { dlg.classList.add('is-open'); });
        if (desktop.matches) { var f = $('input:not([type="hidden"])', form); f && f.focus(); }
      }
      function close() {
        if (!dlg.open) return;
        dlg.classList.remove('is-open');
        document.body.classList.remove('is-locked');
        setTimeout(function () { dlg.close(); y.set(0); }, reduceMotion.matches ? 0 : 260);
      }
      $$('[data-modal-open="' + role + '"]' + (role === 'general' ? ', a[href$="#feedback"]' : '')).forEach(function (b) { b.addEventListener('click', open); });
      $$('[data-modal-close]', dlg).forEach(function (b) { b.addEventListener('click', close); });
      dlg.addEventListener('cancel', function (e) { e.preventDefault(); close(); });
      dlg.addEventListener('mousedown', function (e) { if (e.target === dlg) close(); });
      draggable($('[data-modal-handle]', dlg), {
        axis: 'y',
        enabled: function () { return !desktop.matches; },
        getValue: function () { return y.value; },
        onStart: function () { y.stop(); },
        onMove: function (v) { y.set(v < 0 ? rubberband(v, 400) : v); },
        onEnd: function (v) { if (y.value + project(v) > frame.offsetHeight * 0.35) close(); else y.to(0, { velocity: v }); }
      });

      function mark(name, text) {
        var input = form.elements[name];
        if (!input) return null;
        var box = input.closest('.field') || input.closest('.wpcf7-acceptance') || input.parentNode;
        box.classList.toggle('is-bad', !!text);
        input.setAttribute('aria-invalid', text ? 'true' : 'false');
        var tip = $('.field__error', box);
        if (!text) { if (tip) tip.remove(); input.removeAttribute('aria-describedby'); return input; }
        if (!tip) { tip = document.createElement('p'); tip.className = 'field__error'; tip.id = (input.id || role + '-' + name) + '-err'; box.appendChild(tip); }
        tip.innerHTML = '<svg class="icon" aria-hidden="true"><use href="#i-info"/></svg>';
        tip.appendChild(document.createTextNode(text));
        input.setAttribute('aria-describedby', tip.id);
        return input;
      }
      form.addEventListener('input', function (e) {
        var i = e.target;
        if (i.type === 'tel') {
          var atEnd = i.selectionStart === i.value.length;
          if (atEnd && e.inputType !== 'deleteContentBackward') i.value = formatPhone(i.value);
        }
        if (i.name && i.getAttribute('aria-invalid') === 'true') mark(i.name, '');
      });
      form.addEventListener('submit', function (e) {
        e.preventDefault();
        if (submit.disabled) return;
        err.hidden = true;
        $$('[aria-invalid="true"]', form).forEach(function (i) { mark(i.name, ''); });
        submit.disabled = true;
        form.setAttribute('aria-busy', 'true');
        var id = form.elements._wpcf7.value;
        fetch('/wp-json/contact-form-7/v1/contact-forms/' + id + '/feedback', { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } })
          .then(function (r) { return r.json(); })
          .then(function (r) {
            if (r.status === 'mail_sent') {
              var tel = $('[type="tel"]', form);
              $('[data-modal-phone]', done).textContent = tel ? tel.value : '';
              form.reset();
              view.hidden = true; done.hidden = false;
              $('[data-modal-done-title]', done).focus();
              return;
            }
            var first = null;
            (r.invalid_fields || []).forEach(function (f) { var i = mark(f.field, f.message); first = first || i; });
            if (first) first.focus();
            else { err.textContent = r.message || 'Не получилось отправить. Попробуйте ещё раз.'; err.hidden = false; }
          })
          .catch(function () { err.textContent = 'Нет связи с сайтом. Попробуйте ещё раз или позвоните нам.'; err.hidden = false; })
          .then(function () { submit.disabled = false; form.removeAttribute('aria-busy'); });
      });
    });
  }

  /* ------------------------------------------------------------------
     Оформление: подсвечиваем незаполненное и прокручиваем к первому такому полю
     ------------------------------------------------------------------ */
  function initCheckoutErrors() {
    var form = $('[data-checkout]'), jq = window.jQuery;
    if (!form || !jq) return;
    function clear(input) {
      var box = input.closest('.field, .check');
      if (!box || !box.classList.contains('is-bad')) return;
      box.classList.remove('is-bad');
      input.removeAttribute('aria-invalid');
      input.removeAttribute('aria-describedby');
      var tip = $('.field__error', box);
      if (tip) tip.remove();
    }
    var target = null, until = 0;
    function go() {
      jq('html, body').stop(true); // WooCommerce прокручивает к началу формы, а нам нужно само поле
      target.focus({ preventScroll: true });
      target.closest('.field, .check').scrollIntoView({ block: 'center', behavior: reduceMotion.matches ? 'auto' : 'smooth' });
    }
    form.addEventListener('input', function (e) { clear(e.target); target = null; });
    form.addEventListener('change', function (e) { clear(e.target); target = null; });
    // Пересчёт доставки, начатый до отправки, снова уводит страницу наверх — возвращаемся к полю
    jq(document.body).on('updated_checkout', function () { if (target && Date.now() < until) go(); });
    jq(document.body).on('checkout_error', function () {
      $$('.is-bad', form).forEach(function (box) { clear($('input, textarea', box)); });
      var bad = [];
      $$('.woocommerce-NoticeGroup [data-id]', form).forEach(function (li) {
        var input = form.elements[li.dataset.id];
        var box = input && input.closest && input.closest('.field, .check');
        if (!box || box.classList.contains('is-bad')) return;
        box.classList.add('is-bad');
        input.setAttribute('aria-invalid', 'true');
        if (box.classList.contains('field')) {
          var tip = document.createElement('p');
          tip.className = 'field__error';
          tip.id = input.id + '-err';
          tip.innerHTML = '<svg class="icon" aria-hidden="true"><use href="#i-info"/></svg>';
          tip.appendChild(document.createTextNode('Заполните это поле'));
          box.appendChild(tip);
          input.setAttribute('aria-describedby', tip.id);
        }
        bad.push(input);
      });
      if (!bad.length) return;
      bad.sort(function (a, b) { return a.compareDocumentPosition(b) & 4 ? -1 : 1; });
      target = bad[0];
      until = Date.now() + 8000;
      go();
    });
  }

  /* ------------------------------------------------------------------
     Личный кабинет: вкладки входа, показ пароля, маска телефона
     ------------------------------------------------------------------ */
  function initAccount() {
    $$('[data-pass-toggle]').forEach(function (b) {
      var input = b.parentNode.querySelector('input');
      b.hidden = false;
      b.addEventListener('click', function () {
        var show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        b.setAttribute('aria-pressed', show ? 'true' : 'false');
        b.setAttribute('aria-label', show ? 'Скрыть пароль' : 'Показать пароль');
      });
    });
    $$('.account-form input[type="tel"]').forEach(function (i) {
      i.addEventListener('input', function (e) {
        if (i.selectionStart === i.value.length && e.inputType !== 'deleteContentBackward') i.value = formatPhone(i.value);
      });
    });
    $$('[data-saved-text]').forEach(function (n) {
      var c = savedList(n.dataset.savedText).length;
      if (c) n.textContent = 'Товаров: ' + c;
    });
    var auth = $('[data-auth]'), bar = auth && $('[data-auth-tabs]', auth);
    if (!bar) return;
    var tabs = $$('[data-auth-tab]', bar);
    function select(name, focus) {
      tabs.forEach(function (t) {
        var on = t.dataset.authTab === name;
        t.setAttribute('aria-selected', on ? 'true' : 'false');
        t.tabIndex = on ? 0 : -1;
        if (on && focus) t.focus();
      });
      $$('[data-auth-panel]', auth).forEach(function (p) { p.hidden = p.dataset.authPanel !== name; });
    }
    bar.hidden = false;
    auth.classList.add('is-tabs');
    $$('[data-auth-panel]', auth).forEach(function (p) { p.setAttribute('role', 'tabpanel'); p.setAttribute('aria-labelledby', 'auth-tab-' + p.dataset.authPanel); });
    tabs.forEach(function (t) {
      t.addEventListener('click', function () {
        select(t.dataset.authTab);
        $$('.woocommerce-notices-wrapper > *', auth).forEach(function (n) { n.remove(); });
      });
      t.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') { e.preventDefault(); select(t === tabs[0] ? tabs[1].dataset.authTab : tabs[0].dataset.authTab, true); }
      });
    });
    select(location.hash === '#register' ? 'register' : auth.dataset.auth);
  }

  /* ------------------------------------------------------------------ */
  function boot() {
    initHeader();
    initDrawer();
    initHero();
    initReveal();
    initAccordion();
    initCartButtons();
    initFab();
    initAssistant();
    initFilters();
    initView();
    initProduct();
    initCart();
    initCheckout();
    initFeedback();
    initCatalogMenu();
    initSaved();
    initModals();
    initAccount();
    initCheckoutErrors();
    syncSaved();
    window.addEventListener('storage', syncSaved);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
