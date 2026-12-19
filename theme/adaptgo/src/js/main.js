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
  function toast(text, withLink) {
    var t = $('[data-toast]');
    if (!t) return;
    $('[data-toast-text]', t).textContent = text;
    $('a', t).hidden = withLink === false;
    t.classList.add('is-visible');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { t.classList.remove('is-visible'); }, 2800);
  }

  function setCartCount(n, bump) {
    store('adaptgo-cart', String(n));
    $$('[data-cart-count]').forEach(function (b) {
      b.textContent = n;
      b.hidden = !n;
      if (bump) { b.classList.remove('is-bump'); void b.offsetWidth; b.classList.add('is-bump'); }
    });
    var link = $('[data-cart-link]');
    if (link) link.setAttribute('aria-label', n ? 'Корзина, товаров: ' + n : 'Корзина');
  }

  function initCartButtons() {
    var saved = parseInt(store('adaptgo-cart'), 10);
    if (saved) setCartCount(saved);
    document.addEventListener('click', function (e) {
      var add = e.target.closest('[data-add-to-cart]');
      if (add) {
        var n = (parseInt(store('adaptgo-cart'), 10) || 0) + 1;
        setCartCount(n, true);
        toast('Товар добавлен в корзину');
        if (add.classList.contains('btn')) {
          if (!add.dataset.label) add.dataset.label = add.innerHTML;
          add.classList.add('is-done');
          add.innerHTML = '<svg class="icon" aria-hidden="true"><use href="#i-check"/></svg>Добавлено';
          clearTimeout(add._t);
          add._t = setTimeout(function () { add.classList.remove('is-done'); add.innerHTML = add.dataset.label; }, 1800);
        }
        return;
      }
      var tg = e.target.closest('[data-toggle]');
      if (tg) {
        var on = tg.getAttribute('aria-pressed') !== 'true';
        tg.setAttribute('aria-pressed', on ? 'true' : 'false');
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

    opener && opener.addEventListener('click', open);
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

    // Счётчик выбранных фильтров
    var form = $('#filters-form');
    var counter = $('[data-filters-count]');
    function count() {
      var n = $$('input[type="checkbox"]:checked', form).length;
      $$('input[type="number"]', form).forEach(function (i) { if (i.value) n++; });
      if (counter) counter.textContent = n;
    }
    form && form.addEventListener('input', count);
    form && form.addEventListener('reset', function () { setTimeout(count, 0); });
  }

  function initView() {
    var list = $('[data-products]');
    if (!list) return;
    var btns = $$('[data-view]');
    btns.forEach(function (b) {
      b.addEventListener('click', function () {
        var isList = b.dataset.view === 'list';
        list.classList.toggle('products--list', isList);
        btns.forEach(function (x) {
          var on = x === b;
          x.setAttribute('aria-pressed', on ? 'true' : 'false');
          x.classList.toggle('icon-btn--white', !on);
        });
      });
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
      var thumbs = new Swiper('[data-gallery-thumbs]', {
        slidesPerView: 'auto', spaceBetween: 8, watchSlidesProgress: true, freeMode: true
      });
      main = new Swiper('[data-gallery]', {
        spaceBetween: 16, speed: 450, grabCursor: true,
        keyboard: { enabled: true, onlyInViewport: true },
        thumbs: { swiper: thumbs },
        a11y: { prevSlideMessage: 'Предыдущее фото', nextSlideMessage: 'Следующее фото' }
      });
    }

    // Цена от выбранного размера
    var base = parseInt(root.dataset.basePrice, 10);
    var priceEl = $('[data-price]', root);
    $$('input[name="size"]', root).forEach(function (r) {
      r.addEventListener('change', function () {
        priceEl.textContent = rub(base + (parseInt(r.dataset.extra, 10) || 0));
        priceEl.classList.remove('is-changing'); void priceEl.offsetWidth; priceEl.classList.add('is-changing');
      });
    });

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
    $$('.gallery__slide', root).forEach(function (s) { s.addEventListener('click', function () { openLb(s); }); });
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
     Корзина и оформление: пересчёт сумм
     ------------------------------------------------------------------ */
  function plural(n, forms) {
    var a = n % 10, b = n % 100;
    if (a === 1 && b !== 11) return forms[0];
    if (a >= 2 && a <= 4 && (b < 12 || b > 14)) return forms[1];
    return forms[2];
  }

  function initSummary() {
    var summary = $('[data-summary]');
    if (!summary) return;
    var cartRoot = $('[data-cart]');
    var checkout = $('[data-checkout]');

    function goods() {
      if (!cartRoot) return null;
      var sum = 0, qty = 0;
      $$('[data-cart-item]', cartRoot).forEach(function (it) {
        var p = parseInt(it.dataset.price, 10);
        var q = parseInt($('.stepper__value', it).value, 10) || 1;
        sum += p * q; qty += q;
        $('[data-item-sum]', it).textContent = rub(p * q);
        $('[data-item-unit]', it).hidden = q < 2;
      });
      return { sum: sum, qty: qty };
    }

    var baseGoods = parseInt($('[data-sum-goods]', summary).textContent.replace(/\D/g, ''), 10) || 0;

    function recalc() {
      var g = goods();
      var goodsSum = g ? g.sum : baseGoods;
      if (g) {
        $('[data-sum-qty]', summary).textContent = g.qty;
        $('[data-sum-goods]', summary).textContent = rub(g.sum);
        var head = $('[data-cart-head]');
        if (head) head.textContent = g.qty ? g.qty + ' ' + plural(g.qty, ['товар', 'товара', 'товаров']) : 'Корзина пуста';
        setCartCount(g.qty);
      }
      var extra = 0;
      $$('[data-addon]:checked').forEach(function (c) { extra += parseInt(c.dataset.addon, 10); });
      var extraRow = $('[data-sum-extra-row]', summary);
      extraRow.hidden = !extra;
      $('[data-sum-extra]', summary).textContent = rub(extra);

      var delivery = 0;
      if (checkout) {
        var d = $('input[name="delivery"]:checked', checkout);
        var val = d ? d.dataset.delivery : '0';
        var label;
        if (val === 'manager') { label = 'По согласованию'; delivery = 0; }
        else { delivery = parseInt(val, 10) || 0; label = delivery ? (d.hasAttribute('data-delivery-from') ? 'от ' : '') + rub(delivery) : 'Бесплатно'; }
        $('[data-sum-delivery]', summary).textContent = label;
        var addr = $('[data-address]', checkout);
        var pickup = d && d.hasAttribute('data-pickup');
        addr.hidden = pickup;
        $$('input', addr).forEach(function (i) { if (i.name === 'address') i.required = !pickup; });
      }
      $('[data-sum-total]', summary).textContent = rub(goodsSum + extra + delivery);
    }

    document.addEventListener('change', function (e) {
      if (e.target.matches('[data-addon], input[name="delivery"]')) recalc();
    });

    if (cartRoot) {
      cartRoot.addEventListener('click', function (e) {
        var b = e.target.closest('[data-step]');
        if (b) {
          var input = $('.stepper__value', b.closest('[data-stepper]'));
          input.value = Math.min(99, Math.max(1, (parseInt(input.value, 10) || 1) + parseInt(b.dataset.step, 10)));
          $('[data-step="-1"]', b.closest('[data-stepper]')).disabled = input.value <= 1;
          recalc();
          return;
        }
        var rm = e.target.closest('[data-cart-remove]');
        if (rm) {
          var item = rm.closest('[data-cart-item]');
          item.classList.add('is-removing');
          setTimeout(function () { item.remove(); recalc(); }, reduceMotion.matches ? 0 : 300);
        }
      });
      cartRoot.addEventListener('input', function (e) {
        if (e.target.matches('.stepper__value')) {
          var v = parseInt(e.target.value, 10);
          if (v > 99) e.target.value = 99;
          $('[data-step="-1"]', e.target.closest('[data-stepper]')).disabled = !(v > 1);
          recalc();
        }
      });
      cartRoot.addEventListener('change', function (e) {
        if (e.target.matches('.stepper__value') && !(parseInt(e.target.value, 10) >= 1)) { e.target.value = 1; recalc(); }
      });
      var clear = $('[data-cart-clear]');
      clear && clear.addEventListener('click', function () {
        $$('[data-cart-item]', cartRoot).forEach(function (i) { i.remove(); });
        recalc();
      });
    }

    if (checkout) {
      var form = $('#checkout-form');
      form.addEventListener('submit', function (e) {
        e.preventDefault();
        var bad = $$(':invalid', form).filter(function (i) { return i.offsetParent !== null; })[0];
        if (bad) { bad.focus(); bad.reportValidity(); return; }
        toast('Заказ оформлен — демо, без отправки', false);
      });
    }
    recalc();
  }

  /* Форма обратной связи (демо) */
  function initFeedback() {
    var f = $('[data-feedback]');
    if (!f) return;
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      if (!f.checkValidity()) { var bad = $(':invalid', f); bad && bad.focus(); f.reportValidity(); return; }
      f.classList.add('is-sent');
      f.reset();
    });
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
    initFilters();
    initView();
    initProduct();
    initSummary();
    initFeedback();
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
