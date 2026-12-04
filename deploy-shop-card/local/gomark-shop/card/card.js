/* GOMARK SHOP: поведение карточки товара (выбор предложения, фото, корзина, липкая полоса) */
(function () {
  function money(v) { return Math.round(v).toLocaleString('ru-RU').replace(/,/g, ' ') + ' ₽'; }

  function init(root) {
    if (root.__gmc) return; root.__gmc = 1;
    var data; try { data = JSON.parse(root.querySelector('[data-gmc-json]').textContent); } catch (e) { return; }
    var offers = data.offers || [], tree = data.tree || [];
    var cur = offers[data.def] || offers[0];
    var sel = {}; if (cur) tree.forEach(function (c) { sel[c] = cur.pv[c]; });
    var main = root.querySelector('[data-gmc-main]');

    function find() {
      var best = null;
      offers.forEach(function (o) {
        if (best) return;
        var ok = tree.every(function (c) { return o.pv[c] === sel[c]; });
        if (ok) best = o;
      });
      return best;
    }

    function paint() {
      if (!cur) return;
      var disc = (cur.base > cur.price && cur.price > 0) ? Math.round(100 - cur.price / cur.base * 100) : 0;
      root.querySelectorAll('[data-gmc-price]').forEach(function (e) { e.textContent = cur.price > 0 ? money(cur.price) : 'Цена по запросу'; });
      root.querySelectorAll('[data-gmc-old]').forEach(function (e) { e.textContent = money(cur.base); e.hidden = !disc; });
      root.querySelectorAll('[data-gmc-disc]').forEach(function (e) { e.textContent = '−' + disc + '%'; e.hidden = !disc; });
      root.querySelectorAll('[data-ym-sale]').forEach(function (e) { e.hidden = !disc; var v = e.querySelector('[data-ym-sale-v]'); if (v) v.textContent = '−' + disc + '%'; });
      root.querySelectorAll('[data-gmc-stock]').forEach(function (e) { e.textContent = cur.avail ? 'В наличии' : 'Под заказ'; e.classList.toggle('is-in', !!cur.avail); });
      root.querySelectorAll('[data-gmc-add]').forEach(function (b) {
        b.dataset.id = cur.id; b.classList.remove('is-done'); b.textContent = 'В корзину';
        b.disabled = !(cur.price > 0);
      });
      root.querySelectorAll('[data-gmc-ocb]').forEach(function (b) { b.setAttribute('data-id', cur.id); });
      document.querySelectorAll('[data-gmc-item]').forEach(function (el) {
        var it = { IBLOCK_ID: data.offerIblock || 0, ID: cur.id };
        try { var old = JSON.parse(el.getAttribute('data-item')); it.NAME = old.NAME; } catch (e) {}
        el.setAttribute('data-item', JSON.stringify(it)); if (window.jQuery) jQuery(el).data('item', it);
      });
      document.querySelectorAll('[data-gmc-offer-attr]').forEach(function (b) {
        if (b.getAttribute('data-id') != cur.id) {
          b.setAttribute('data-id', cur.id); b.classList.remove('active'); delete b.itemAction;
          try { if (window.JItemAction && window.arAsproCounters) { var key = b.getAttribute('data-action') === 'compare' ? 'COMPARE' : 'FAVORITE'; var c = arAsproCounters[key]; if (c && c.ITEMS && Object.values(c.ITEMS).map(String).indexOf(String(cur.id)) >= 0) b.classList.add('active'); } } catch (e) {}
        }
      });
      root.dispatchEvent(new CustomEvent('gmc:offer', { detail: cur }));
      root.querySelectorAll('[data-gmc-prop]').forEach(function (row) {
        var c = row.getAttribute('data-gmc-prop');
        var lab = row.querySelector('[data-gmc-cur]'); if (lab) lab.textContent = sel[c] || '';
        row.querySelectorAll('[data-gmc-val]').forEach(function (ch) {
          var v = ch.getAttribute('data-gmc-val');
          ch.classList.toggle('is-on', v === sel[c]);
          var exists = offers.some(function (o) {
            return o.pv[c] === v && tree.every(function (k) { return k === c || o.pv[k] === sel[k]; });
          });
          ch.classList.toggle('is-na', !exists);
        });
      });
      if (cur.img && main) { main.src = cur.img; var sl = root.querySelector('[data-ym-slides]'); if (sl) sl.scrollTo({ left: 0 }); }
    }

    root.addEventListener('click', function (e) {
      var ch = e.target.closest('[data-gmc-val]');
      if (ch && root.contains(ch)) {
        var c = ch.closest('[data-gmc-prop]').getAttribute('data-gmc-prop');
        sel[c] = ch.getAttribute('data-gmc-val');
        var o = find();
        if (!o) { // нет точного сочетания — берём первое предложение с этим значением
          o = offers.filter(function (x) { return x.pv[c] === sel[c]; })[0];
          if (o) tree.forEach(function (k) { sel[k] = o.pv[k]; });
        }
        if (o) cur = o;
        paint(); return;
      }
      var th = e.target.closest('[data-gmc-thumb]');
      if (th && main) {
        main.src = th.getAttribute('data-gmc-thumb');
        root.querySelectorAll('[data-gmc-thumb]').forEach(function (t) { t.classList.toggle('is-on', t === th); });
        return;
      }
      var add = e.target.closest('[data-gmc-add]');
      if (add) {
        if (add.classList.contains('is-done')) { location.href = data.basketUrl; return; }
        add.disabled = true; var txt = add.textContent; add.textContent = 'Добавляем…';
        var fd = new FormData(); fd.append('id', add.dataset.id); fd.append('q', 1);
        fd.append('sessid', (window.BX && BX.bitrix_sessid) ? BX.bitrix_sessid() : '');
        fetch(data.addUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
          .then(function (r) { return r.json(); })
          .then(function (j) {
            add.disabled = false;
            if (j && j.ok) {
              root.querySelectorAll('[data-gmc-add]').forEach(function (b) { b.classList.add('is-done'); b.textContent = 'В корзине — оформить'; });
              root.dispatchEvent(new CustomEvent('gmc:added', { detail: { id: +add.dataset.id, qty: j.qty || 1, count: j.count } }));
              try { if (window.BX) BX.onCustomEvent('OnBasketChange'); } catch (er) {}
              try { if (typeof window.basketTop === 'function') window.basketTop('reload'); } catch (er) {}
              if (j.count) document.querySelectorAll('.js-basket-block').forEach(function (bb) {
                bb.classList.remove('header-cart__inner--empty'); bb.classList.add('icon-block-with-counter--count');
                var c = bb.querySelector('.header-cart__count'); if (!c) { c = document.createElement('span'); c.className = 'header-cart__count bg-more-theme count'; bb.appendChild(c); }
                c.textContent = j.count; });
            } else {
              add.textContent = txt; alertBox((j && j.error) || 'Не удалось добавить в корзину');
            }
          })
          .catch(function () { add.disabled = false; add.textContent = txt; alertBox('Не удалось добавить в корзину'); });
      }
    });

    function alertBox(msg) { var n = document.createElement('div'); n.className = 'gmc-toast'; n.textContent = msg;
      n.style.cssText = 'position:fixed;left:50%;bottom:24px;transform:translateX(-50%);background:#161616;color:#fff;padding:12px 18px;border-radius:12px;z-index:3000;font-size:14px';
      document.body.appendChild(n); setTimeout(function () { n.remove(); }, 3500); }

    // липкая полоса: появляется, когда блок покупки ушёл вверх за экран
    var sticky = root.querySelector('[data-gmc-sticky]'), buy = root.querySelector('[data-gmc-buy]');
    if (sticky && buy) {
      document.body.appendChild(sticky);
      // перенесли в body — обработчики кнопок полосы повесим отдельно
      sticky.addEventListener('click', function (e) {
        var b = e.target.closest('[data-gmc-add]');
        if (b) { e.preventDefault(); var t = root.querySelector('[data-gmc-buy] [data-gmc-add]'); if (t) t.click(); }
      });
      // нижний край закреплённой шапки сайта (верхняя строка Аспро + плавающая шапка)
      var headerBottom = function () {
        var off = 0;
        document.querySelectorAll('#headerfixed, #headerfixed .header__inner, .header__top-part, .header-fixed').forEach(function (h) {
          var cs = getComputedStyle(h); if (cs.display === 'none' || cs.visibility === 'hidden' || +cs.opacity === 0) return;
          var p = h, fixed = false; while (p && p !== document.body) { var ps = getComputedStyle(p).position; if (ps === 'fixed' || ps === 'sticky') { fixed = true; break; } p = p.parentElement; }
          if (!fixed) return;
          var hr = h.getBoundingClientRect(); if (hr.height > 0 && hr.top <= 2 && hr.bottom > 0 && hr.bottom < 200) off = Math.max(off, hr.bottom);
        });
        return Math.round(off);
      };
      var tick = function () {
        var r = (root.querySelector('.ym-top') || buy).getBoundingClientRect();
        var off = headerBottom();
        var on = r.bottom < off + 10 && root.getBoundingClientRect().bottom > 200;
        // пока полоса спрятана, она стоит у самого верха — иначе при сдвиге вверх её край выглядывает над шапкой
        sticky.style.top = (on || window.innerWidth < 768) ? off + 'px' : '0px';
        sticky.classList.toggle('is-on', on);
        document.body.classList.toggle('gmc-bar-on', on && window.innerWidth >= 768);
      };
      var raf = 0, follow = function () { tick(); if (Date.now() < followUntil) raf = requestAnimationFrame(follow); else raf = 0; }, followUntil = 0;
      var onScroll = function () { tick(); document.body.classList.toggle('gmc-scrolled', window.scrollY > 4); followUntil = Date.now() + 600; if (!raf) raf = requestAnimationFrame(follow); };
      window.addEventListener('scroll', onScroll, { passive: true }); window.addEventListener('resize', onScroll); window.addEventListener('load', onScroll); setTimeout(onScroll, 400); onScroll();
      root.__gmcTopOffset = function () { return Math.max(headerBottom(), 72) + sticky.offsetHeight + 24; };
      // цена/кнопки полосы обновляются вместе с карточкой
      var origPaint = paint; paint = function () { origPaint(); var p = sticky.querySelector('[data-gmc-price]'); if (p && cur) p.textContent = cur.price > 0 ? money(cur.price) : 'Цена по запросу';
        sticky.querySelectorAll('[data-gmc-ocb]').forEach(function (b) { b.setAttribute('data-id', cur.id); }); };
    }
    root.__gmcSelect = function (id) { var o = offers.filter(function (x) { return x.id === id; })[0]; if (!o) return; cur = o; tree.forEach(function (k) { sel[k] = o.pv[k]; }); paint(); };
    root.__gmcCur = function () { return cur; };
    paint();
  }


  /* шаблон 1 (как Яндекс Маркет): галерея, лента, вкладки, «Всё описание» */
  function initYm(root) {
    if (!root.classList.contains('gmc--m') || root.__ym) return; root.__ym = 1;
    var slides = root.querySelector('[data-ym-slides]');
    var thumbs = root.querySelectorAll('[data-ym-go]');
    var dots = root.querySelectorAll('[data-ym-dots] i');
    function mark(i) {
      thumbs.forEach(function (t, k) { t.classList.toggle('is-on', k === i); });
      dots.forEach(function (d, k) { d.classList.toggle('is-on', k === i); });
    }
    if (slides) {
      thumbs.forEach(function (t) {
        var go = function () { var i = +t.getAttribute('data-ym-go'); slides.scrollTo({ left: slides.clientWidth * i, behavior: 'smooth' }); mark(i); };
        t.addEventListener('click', go); t.addEventListener('mouseenter', go);
      });
      var to; slides.addEventListener('scroll', function () { clearTimeout(to); to = setTimeout(function () { mark(Math.round(slides.scrollLeft / Math.max(1, slides.clientWidth))); }, 60); }, { passive: true });
    }
    var rail = root.querySelector('[data-ym-rail]'), next = root.querySelector('[data-ym-rail-next]'), prev = root.querySelector('[data-ym-rail-prev]');
    if (rail && next) {
      var upd = function () {
        next.hidden = !(rail.scrollWidth - rail.clientWidth - rail.scrollLeft > 4);
        if (prev) prev.hidden = !(rail.scrollLeft > 4);
      };
      next.addEventListener('click', function () { rail.scrollBy({ left: rail.clientWidth * 0.8, behavior: 'smooth' }); });
      if (prev) prev.addEventListener('click', function () { rail.scrollBy({ left: -rail.clientWidth * 0.8, behavior: 'smooth' }); });
      rail.addEventListener('scroll', upd, { passive: true }); window.addEventListener('resize', upd); upd();
    }
    function tab(name) {
      root.querySelectorAll('[data-ym-tab]').forEach(function (b) { b.classList.toggle('is-on', b.getAttribute('data-ym-tab') === name); });
      root.querySelectorAll('[data-ym-pane]').forEach(function (p) { p.classList.toggle('is-on', p.getAttribute('data-ym-pane') === name); });
    }
    root.querySelectorAll('[data-ym-tab]').forEach(function (b) { b.addEventListener('click', function () { tab(b.getAttribute('data-ym-tab')); }); });
    root.querySelectorAll('[data-ym-tab-go]').forEach(function (b) {
      b.addEventListener('click', function () {
        tab(b.getAttribute('data-ym-tab-go'));
        var sec = root.querySelector('#gmc-specs'); if (sec) { var off = root.__gmcTopOffset ? root.__gmcTopOffset() : 160; if (window.innerWidth < 768) off = 80; window.scrollTo({ top: sec.getBoundingClientRect().top + window.scrollY - off, behavior: 'smooth' }); }
      });
    });

    /* ---- v3: корзина-счётчик, варианты, цена, просмотр фото, поделиться ---- */
    var data = {}; try { data = JSON.parse(root.querySelector('[data-gmc-json]').textContent); } catch (e) {}
    var qty = {};
    var addBtn = root.querySelector('[data-gmc-buy] [data-gmc-add]');
    var step = root.querySelector('[data-ym-step]'), qEl = root.querySelector('[data-ym-qty]');
    function headerCount(n) {
      document.querySelectorAll('.js-basket-block').forEach(function (bb) {
        var c = bb.querySelector('.header-cart__count');
        if (n > 0) { bb.classList.remove('header-cart__inner--empty'); bb.classList.add('icon-block-with-counter--count'); if (!c) { c = document.createElement('span'); c.className = 'header-cart__count bg-more-theme count'; bb.appendChild(c); } c.textContent = n; }
        else { bb.classList.add('header-cart__inner--empty'); bb.classList.remove('icon-block-with-counter--count'); if (c) c.remove(); }
      });
    }
    function curId() { var c = root.__gmcCur && root.__gmcCur(); return c ? c.id : (addBtn ? +addBtn.dataset.id : 0); }
    function sync() {
      var id = curId(), q = qty[id] || 0;
      if (addBtn && step) { addBtn.hidden = q > 0; step.hidden = !(q > 0); if (qEl) qEl.textContent = q; }
      var cc = root.__gmcCur && root.__gmcCur(), pr = cc && cc.price ? money(cc.price) : '';
      document.querySelectorAll('.ym-bar [data-gmc-add]').forEach(function (b) {
        if (root.classList.contains('gmc--lic')) { if (!b.__lic) { b.__lic = 1; b.innerHTML = '<span class="ym-bar__btxt">Выбрать лицензию</span>'; } return; }
        b.innerHTML = '<svg class="ym-bar__cart" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 4h2l2.4 11.2a1.5 1.5 0 0 0 1.5 1.2h8.7a1.5 1.5 0 0 0 1.5-1.1L21 8H6.2"/><circle cx="9.5" cy="20" r="1.3"/><circle cx="17.5" cy="20" r="1.3"/></svg>'
          + '<span class="ym-bar__btxt">' + (q > 0 ? 'В корзине: ' + q + ' шт' : 'В корзину') + '</span>'
          + (q > 0 || !pr ? '' : '<span class="ym-bar__bp">' + pr + '</span>');
        b.classList.toggle('is-done', q > 0);
      });
      if (addBtn && q > 0) addBtn.classList.add('is-done');
      root.querySelectorAll('[data-ym-pick]').forEach(function (r) { r.classList.toggle('is-on', +r.getAttribute('data-ym-pick') === id); });
    }
    function post(params) {
      var fd = new FormData(); Object.keys(params).forEach(function (k) { fd.append(k, params[k]); });
      fd.append('sessid', (window.BX && BX.bitrix_sessid) ? BX.bitrix_sessid() : '');
      return fetch(data.addUrl, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); });
    }
    if (data.addUrl) post({ action: 'get' }).then(function (j) { if (j && j.ok && j.items) { Object.keys(j.items).forEach(function (k) { qty[+k] = j.items[k]; }); sync(); } }).catch(function () {});
    root.addEventListener('gmc:added', function (e) { qty[e.detail.id] = e.detail.qty; sync(); });
    root.addEventListener('gmc:offer', function () { setTimeout(sync, 0); });
    root.querySelectorAll('[data-ym-q]').forEach(function (b) {
      b.addEventListener('click', function () {
        var id = curId(), nq = Math.max(0, (qty[id] || 0) + (+b.getAttribute('data-ym-q')));
        step.style.opacity = '.6';
        post({ action: 'set', id: id, q: nq }).then(function (j) {
          step.style.opacity = '';
          if (j && j.ok) { qty[id] = j.qty; if (!j.qty && addBtn) { addBtn.classList.remove('is-done'); addBtn.textContent = 'В корзину'; } sync(); headerCount(j.count); try { if (typeof window.basketTop === 'function') window.basketTop('reload'); } catch (er) {} }
        }).catch(function () { step.style.opacity = ''; });
      });
    });
    // длинные значения характеристик
    root.addEventListener('click', function (e) { var x = e.target.closest('[data-ym-expand]') || e.target.closest('.is-long > dd'); if (x) x.parentElement.classList.toggle('is-open'); });
    // все характеристики
    var sAll = root.querySelector('[data-ym-specs-all]'), specs = root.querySelector('[data-ym-specs]');
    if (sAll && specs) sAll.addEventListener('click', function () { var on = specs.classList.toggle('is-all'); sAll.textContent = on ? 'Свернуть' : 'Все характеристики'; });
    // «Похожие» на фото
    var sim = root.querySelector('[data-ym-similar]');
    if (sim) sim.addEventListener('click', function () { var t = root.querySelector('#gmc-similar'); if (t) { var off2 = root.__gmcTopOffset ? root.__gmcTopOffset() : 160; window.scrollTo({ top: t.getBoundingClientRect().top + window.scrollY - off2, behavior: 'smooth' }); } });
    // цена: подробности
    var pb = root.querySelector('[data-ym-price-pop]'), pop = root.querySelector('[data-ym-pop]');
    function fillPop() {
      var c = root.__gmcCur && root.__gmcCur(); if (!c || !pop) return;
      var m = function (v) { return Math.round(v).toLocaleString('ru-RU').replace(/,/g, ' ') + ' ₽'; };
      var has = c.base > c.price && c.price > 0;
      pop.querySelector('[data-gmc-price]').textContent = c.price > 0 ? m(c.price) : 'по запросу';
      pop.querySelector('[data-ym-pop-old]').hidden = !has; pop.querySelector('[data-ym-pop-save]').hidden = !has;
      if (has) { pop.querySelector('[data-gmc-old-txt]').textContent = m(c.base); pop.querySelector('[data-gmc-save]').textContent = m(c.base - c.price); }
    }
    if (pb && pop) {
      pb.addEventListener('click', function () { var open = pop.hidden; fillPop(); pop.hidden = !open; pb.setAttribute('aria-expanded', open ? 'true' : 'false'); });
      root.addEventListener('gmc:offer', fillPop);
    }
    // окно «Варианты»
    var modal = root.querySelector('[data-ym-modal]'), allv = root.querySelector('[data-ym-allv]');
    function closeModal() { if (modal) { modal.hidden = true; document.documentElement.style.overflow = ''; } }
    if (modal && allv) {
      document.body.appendChild(modal);
      allv.addEventListener('click', function () { sync(); modal.hidden = false; document.documentElement.style.overflow = 'hidden'; });
      modal.addEventListener('click', function (e) {
        if (e.target === modal || e.target.closest('[data-ym-close]')) { closeModal(); return; }
        var r = e.target.closest('[data-ym-pick]'); if (r && root.__gmcSelect) { root.__gmcSelect(+r.getAttribute('data-ym-pick')); sync(); closeModal(); }
      });
    }
    // просмотр фото на весь экран
    var viewer = root.querySelector('[data-ym-viewer]');
    if (viewer) {
      document.body.appendChild(viewer);
      var list = []; try { list = JSON.parse(viewer.querySelector('[data-ym-vlist]').textContent); } catch (e) {}
      var vimg = viewer.querySelector('[data-ym-vimg]'), vi = 0;
      var show = function (i) { vi = (i + list.length) % list.length; vimg.src = list[vi]; viewer.querySelectorAll('[data-ym-vgo]').forEach(function (b, k) { b.classList.toggle('is-on', k === vi); }); };
      var open = function (i) { if (!list.length) return; show(i); viewer.hidden = false; document.documentElement.style.overflow = 'hidden'; };
      var close = function () { viewer.hidden = true; document.documentElement.style.overflow = ''; };
      root.querySelectorAll('[data-ym-zoom]').forEach(function (s) { s.addEventListener('click', function () { open(+s.getAttribute('data-ym-zoom')); }); });
      viewer.addEventListener('click', function (e) {
        var g = e.target.closest('[data-ym-vgo]'); if (g) { show(+g.getAttribute('data-ym-vgo')); return; }
        var st = e.target.closest('[data-ym-vstep]'); if (st) { show(vi + (+st.getAttribute('data-ym-vstep'))); return; }
        if (e.target.closest('[data-ym-vclose]') || e.target.classList.contains('ym-viewer__stage')) close();
      });
      document.addEventListener('keydown', function (e) {
        if (!viewer.hidden) { if (e.key === 'Escape') close(); if (e.key === 'ArrowRight') show(vi + 1); if (e.key === 'ArrowLeft') show(vi - 1); }
        else if (modal && !modal.hidden && e.key === 'Escape') closeModal();
      });
    }
    // поделиться
    var shr = root.querySelector('[data-ym-share]');
    if (shr) shr.addEventListener('click', function () {
      var url = location.href.split('#')[0].replace(/[?&]gmcard=\d/, '').replace(/\?$/, '');
      if (navigator.share) { navigator.share({ title: document.title, url: url }).catch(function () {}); return; }
      var done = function () { var n = document.createElement('div'); n.textContent = 'Ссылка скопирована'; n.style.cssText = 'position:fixed;left:50%;bottom:24px;transform:translateX(-50%);background:#161616;color:#fff;padding:12px 18px;border-radius:12px;z-index:3300;font-size:14px'; document.body.appendChild(n); setTimeout(function () { n.remove(); }, 2500); };
      if (navigator.clipboard) navigator.clipboard.writeText(url).then(done, done); else done();
    });

    var clamp = root.querySelector('[data-ym-clamp]'), more = root.querySelector('[data-ym-more]');
    if (clamp && more) {
      if (clamp.scrollHeight <= clamp.clientHeight + 4) { clamp.classList.add('is-open'); more.style.display = 'none'; }
      more.addEventListener('click', function () { var o = clamp.classList.toggle('is-open'); more.textContent = o ? 'Свернуть' : 'Всё описание'; });
    }
  }

  /* тестовый режим: переходы по товарам из карточки сохраняют ?gmcard=N */
  /* отзывы «Сотбит»: перенос блока в «Отзывы и вопросы», рейтинг, кнопки «Написать отзыв» */
  function initReviews(root) {
    var src = document.getElementById('gmc-rv-src'), slot = root.querySelector('[data-ym-rv-slot]');
    var dataEl = document.getElementById('gmc-rv-data'), rv = { avg: 0, count: 0 };
    try { if (dataEl) rv = JSON.parse(dataEl.textContent) || rv; } catch (e) {}
    var plural = function (n, a, b, c) { n = Math.abs(n) % 100; var m = n % 10; if (n > 10 && n < 20) return c; if (m > 1 && m < 5) return b; return m === 1 ? a : c; };
    var fill = rv.count ? Math.round(rv.avg / 5 * 100) + '%' : '0%', val = rv.count ? String(rv.avg.toFixed(1)).replace('.', ',') : '—';
    var cnt = rv.count ? rv.count + ' ' + plural(rv.count, 'отзыв', 'отзыва', 'отзывов') : 'Пока нет оценок';
    root.querySelectorAll('[data-ym-rv-fill]').forEach(function (e) { e.style.width = fill; });
    root.querySelectorAll('[data-ym-rv-val]').forEach(function (e) { e.textContent = val; });
    root.querySelectorAll('[data-ym-rv-cnt]').forEach(function (e) { e.textContent = cnt; });
    /* строка под названием */
    var top = root.querySelector('.ym-info .ym-rate .ym-rate__a, .ym-rate__a');
    if (top && rv.count) {
      var on = top.querySelector('.ym-stars__on'); if (on) on.style.width = fill;
      Array.prototype.slice.call(top.childNodes).forEach(function (n) { if (n.nodeType === 1 && !n.classList.contains('ym-stars')) n.remove(); else if (n.nodeType === 3 && n.textContent.trim()) n.remove(); });
      var b = document.createElement('b'); b.textContent = val; top.appendChild(b);
      var s = document.createElement('span'); s.textContent = '(' + rv.count + ')'; top.appendChild(s);
    }
    if (src) {
      /* блок Сотбита не показываем — нужен только для окна «Написать отзыв»; окно и скрипты переносим в body */
      var hold = document.createElement('div'); hold.className = 'gmc-rv-hold'; hold.style.display = 'none';
      var block = src.querySelector('#reviews'); if (block) hold.appendChild(block);
      document.body.appendChild(hold);
      while (src.firstChild) document.body.appendChild(src.firstChild);
      src.remove();
    }
    var rvModal = document.getElementById('review_add__modal');
    if (rvModal && rvModal.parentElement !== document.body) document.body.appendChild(rvModal); /* окно поверх шапки, вне контейнеров карточки */
    if (slot && rv.count) {
      var esc = function (s) { return String(s || '').replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }).replace(/\n/g, '<br>'); };
      var starsHtml = function (n) { return '<span class="ym-stars ym-stars--sm" aria-label="Оценка ' + n + ' из 5"><span class="ym-stars__on" style="width:' + (n / 5 * 100) + '%">★★★★★</span>★★★★★</span>'; };
      var colors = ['#3b82f6', '#f97316', '#10b981', '#8b5cf6', '#ef4444', '#0ea5e9'];
      var h = '<div class="rv-sum"><div class="rv-sum__big"><b>' + val + '</b>' + starsHtml(rv.avg) + '<small>' + cnt + '</small></div><div class="rv-bars">';
      [5, 4, 3, 2, 1].forEach(function (s) { var c = (rv.stars && rv.stars[s]) || 0; h += '<div class="rv-bar"><span>' + s + ' ★</span><i><em style="width:' + (rv.count ? c / rv.count * 100 : 0) + '%"></em></i><small>' + c + '</small></div>'; });
      h += '</div></div>';
      var allPh = []; (rv.items || []).forEach(function (it) { (it.photos || []).forEach(function (p) { allPh.push(p); }); });
      if (allPh.length) { h += '<div class="rv-strip">'; allPh.slice(0, 12).forEach(function (p, i) { h += '<button type="button" class="rv-ph" data-rv-ph="' + esc(p.f) + '"><img src="' + esc(p.t) + '" alt="" loading="lazy"></button>'; }); h += '</div>'; }
      h += '<div class="rv-list">';
      (rv.items || []).forEach(function (it, i) {
        var ini = (it.name || 'П').trim().charAt(0).toUpperCase();
        h += '<article class="rv-item"' + (i >= 3 ? ' hidden' : '') + '><div class="rv-item__h"><span class="rv-ava" style="background:' + colors[it.id % colors.length] + '">' + esc(ini) + '</span><div><b>' + esc(it.name) + '</b><small>' + esc(it.date) + '</small></div></div>' + starsHtml(it.rating);
        if (it.plus) h += '<div class="rv-part"><b>Достоинства</b><p>' + esc(it.plus) + '</p></div>';
        if (it.minus) h += '<div class="rv-part"><b>Недостатки</b><p>' + esc(it.minus) + '</p></div>';
        if (it.text) h += '<div class="rv-part">' + (it.plus || it.minus ? '<b>Комментарий</b>' : '') + '<p>' + esc(it.text) + '</p></div>';
        if (it.photos && it.photos.length) { h += '<div class="rv-photos">'; it.photos.forEach(function (p) { h += '<button type="button" class="rv-ph" data-rv-ph="' + esc(p.f) + '"><img src="' + esc(p.t) + '" alt="" loading="lazy"></button>'; }); h += '</div>'; }
        if (it.answer) h += '<div class="rv-answer"><b>Ответ GoMark</b><p>' + esc(it.answer) + '</p></div>';
        if (it.likes || it.dislikes) h += '<div class="rv-help">Отзыв полезен: 👍 ' + it.likes + ' · 👎 ' + it.dislikes + '</div>';
        h += '</article>';
      });
      h += '</div>';
      if ((rv.items || []).length > 3) h += '<button type="button" class="ym-pill rv-more" data-rv-more>Показать ещё ' + ((rv.items.length - 3)) + '</button>';
      slot.innerHTML = h;
      var empty = root.querySelector('[data-ym-rv-empty]'); if (empty) empty.hidden = true;
      var more = slot.querySelector('[data-rv-more]');
      if (more) more.addEventListener('click', function () { slot.querySelectorAll('.rv-item[hidden]').forEach(function (a) { a.hidden = false; }); more.remove(); });
      slot.addEventListener('click', function (e) {
        var b = e.target.closest('[data-rv-ph]'); if (!b) return;
        var ov = document.createElement('div'); ov.className = 'rv-view'; ov.innerHTML = '<img src="' + esc(b.getAttribute('data-rv-ph')) + '" alt=""><button type="button" aria-label="Закрыть">×</button>';
        ov.addEventListener('click', function () { ov.remove(); }); document.body.appendChild(ov);
      });
    }
  }
  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('[data-ym-write]'); if (!b) return;
    var sb = document.querySelector('.btn-reviews--main'), modal = document.getElementById('review_add__modal');
    if (!sb && !modal) return; /* нет Сотбита — откроется обычная форма отзыва */
    e.preventDefault(); e.stopImmediatePropagation();
    var A = window.SA_ReviewsAdd;
    if (A && A.canAddReview === false && A.isAuthUser !== 'Y') { A.canAddReviewError = 'Войдите в аккаунт, чтобы оставить отзыв'; }
    if (A && A.canAddReview === false) { /* правила Сотбита не дают оставить отзыв — показываем причину */
      var n = document.createElement('div'); n.textContent = A.canAddReviewError || 'Сейчас нельзя оставить отзыв';
      n.style.cssText = 'position:fixed;left:50%;bottom:24px;transform:translateX(-50%);max-width:min(92vw,520px);text-align:center;background:#161616;color:#fff;padding:12px 18px;border-radius:12px;z-index:3300;font-size:14px;line-height:19px';
      document.body.appendChild(n); setTimeout(function () { n.remove(); }, 4000);
      return;
    }
    /* открываем окно Сотбита сами — так же, как его кнопка «Написать отзыв» */
    var S = window.BX && BX.Sotbit && BX.Sotbit.Reviews;
    if (modal && S && S.showElement) {
      var q = modal.querySelector('.content__reviews__item__body--quote'); if (q) q.classList.add('display-none-important');
      var iq = modal.querySelector('input[name="ID_QUOTE"]'); if (iq) iq.value = '';
      var go = function () { S.showElement(modal); if (S.fixBodyScroll) S.fixBodyScroll(); };
      if (!window.SimpleBar && BX.loadExt) BX.loadExt('sotbit.b2c.simplebar').then(go, go); else go();
    } else if (sb) { sb.click(); }
  }, true);
  /* копирование артикула */
  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('[data-ym-copy]'); if (!b) return;
    e.preventDefault();
    var t = b.getAttribute('data-ym-copy');
    var done = function () { var n = document.createElement('div'); n.textContent = 'Артикул скопирован'; n.style.cssText = 'position:fixed;left:50%;bottom:24px;transform:translateX(-50%);background:#161616;color:#fff;padding:12px 18px;border-radius:12px;z-index:3300;font-size:14px'; document.body.appendChild(n); setTimeout(function () { n.remove(); }, 2000); };
    if (navigator.clipboard) navigator.clipboard.writeText(t).then(done, done); else done();
  });
  /* «Войдите, и станет дешевле»: цена для авторизованных по выбранному варианту */
  function initLogin(root) {
    var box = root.querySelector('[data-ym-login]'); if (!box) return;
    var deal = box.querySelector('[data-ym-login-deal]'), plain = box.querySelector('[data-ym-login-plain]'), out = box.querySelector('[data-ym-authp]');
    var upd = function () {
      var c = root.__gmcCur && root.__gmcCur(); var a = c && c.auth ? +c.auth : 0;
      if (deal) deal.hidden = !a; if (plain) plain.hidden = !!a; box.classList.toggle('ym-login--deal', !!a);
      if (a && out) out.textContent = money(a) + (c.price ? ' вместо ' + money(c.price) : '');
    };
    root.addEventListener('gmc:offer', upd); upd();
  }
  /* текст в форму вопроса для кнопок «Рассчитать доставку» и «Касса под ключ» */
  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('[data-gm-msg]'); if (!b) return;
    var msg = b.getAttribute('data-gm-msg'), tries = 0;
    var t = setInterval(function () {
      tries++;
      var w = Array.prototype.find.call(document.querySelectorAll('.jqmWindow'), function (x) { return x.offsetHeight > 0; });
      var ta = w && w.querySelector('textarea');
      if (ta) { clearInterval(t); if (!ta.value.trim()) { ta.value = msg; ta.dispatchEvent(new Event('input', { bubbles: true })); } }
      else if (tries > 40) clearInterval(t);
    }, 100);
  }, true);
  function keepGmcard() {
    var m = location.search.match(/[?&]gmcard=(\d)/); if (!m) return;
    document.querySelectorAll('.gmc a[href]').forEach(function (a) {
      var h = a.getAttribute('href'); if (!h || h.charAt(0) !== '/' || h.indexOf('/catalog/') < 0 || /gmcard=/.test(h)) return;
      a.setAttribute('href', h + (h.indexOf('?') < 0 ? '?' : '&') + 'gmcard=' + m[1]);
    });
  }


  /* шаблон 3 «Лицензия / ПО»: таблица вариантов, у каждой строки своя корзина */
  function initLicense(root) {
    if (!root.querySelector('[data-lic]') || root.__lic) return; root.__lic = 1;
    var data = {}; try { data = JSON.parse(root.querySelector('[data-gmc-json]').textContent); } catch (e) {}
    var box = root.querySelector('[data-lic]'); if (!box || !data.addUrl) return;
    if (root.classList.contains('gmc--lic')) document.body.classList.add('gmc-lic-page');
    var qty = {};
    function go() {
      var off = root.__gmcTopOffset ? root.__gmcTopOffset() : 160; if (window.innerWidth < 768) off = 70;
      window.scrollTo({ top: box.getBoundingClientRect().top + window.scrollY - off, behavior: 'smooth' });
      box.classList.remove('is-flash'); void box.offsetWidth; box.classList.add('is-flash');
    }
    document.addEventListener('click', function (e) { var b = e.target.closest('[data-lic-go]'); if (b && (root.contains(b) || b.closest('[data-gmc-sticky]'))) { e.preventDefault(); go(); } });
    // кнопка липкой полосы ведёт к таблице, а не кладёт вариант по умолчанию
    document.addEventListener('click', function (e) {
      var b = e.target.closest('.ym-bar [data-gmc-add], [data-gmc-sticky] [data-gmc-add]');
      if (b) { e.preventDefault(); e.stopPropagation(); go(); }
    }, true);
    function post(params) {
      var fd = new FormData(); Object.keys(params).forEach(function (k) { fd.append(k, params[k]); });
      fd.append('sessid', (window.BX && BX.bitrix_sessid) ? BX.bitrix_sessid() : '');
      return fetch(data.addUrl, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); });
    }
    function toast(msg) { var n = document.createElement('div'); n.className = 'gmc-toast'; n.textContent = msg;
      n.style.cssText = 'position:fixed;left:50%;bottom:24px;transform:translateX(-50%);background:#161616;color:#fff;padding:12px 18px;border-radius:12px;z-index:3300;font-size:14px';
      document.body.appendChild(n); setTimeout(function () { n.remove(); }, 3000); }
    function header(n) {
      document.querySelectorAll('.js-basket-block').forEach(function (bb) {
        var c = bb.querySelector('.header-cart__count');
        if (n > 0) { bb.classList.remove('header-cart__inner--empty'); bb.classList.add('icon-block-with-counter--count'); if (!c) { c = document.createElement('span'); c.className = 'header-cart__count bg-more-theme count'; bb.appendChild(c); } c.textContent = n; }
        else { bb.classList.add('header-cart__inner--empty'); bb.classList.remove('icon-block-with-counter--count'); if (c) c.remove(); }
      });
      try { if (window.BX) BX.onCustomEvent('OnBasketChange'); } catch (er) {}
      try { if (typeof window.basketTop === 'function') window.basketTop('reload'); } catch (er) {}
    }
    function sync() {
      box.querySelectorAll('[data-lic-row]').forEach(function (row) {
        var id = +row.getAttribute('data-lic-row'), q = qty[id] || 0;
        var add = row.querySelector('[data-lic-add]'), st = row.querySelector('[data-lic-step]');
        if (add && st) { add.hidden = q > 0; st.hidden = !(q > 0); st.querySelector('[data-lic-qty]').textContent = q; }
        row.classList.toggle('is-in', q > 0);
      });
    }
    box.addEventListener('click', function (e) {
      var add = e.target.closest('[data-lic-add]');
      if (add && add.hasAttribute('data-lic-add') && add.getAttribute('data-lic-add')) {
        var id = +add.getAttribute('data-lic-add'); add.disabled = true; var t = add.textContent; add.textContent = 'Добавляем…';
        var qv = add.closest('[data-lic-row]') && add.closest('[data-lic-row]').querySelector('[data-as-qv]'); var q0 = qv ? Math.max(1, parseInt(qv.value, 10) || 1) : 1;
        post({ action: q0 > 1 ? 'set' : 'add', id: id, q: q0 }).then(function (j) {
          add.disabled = false; add.textContent = t;
          if (j && j.ok) { qty[id] = j.qty || 1; sync(); header(j.count); } else toast((j && j.error) || 'Не удалось добавить в корзину');
        }).catch(function () { add.disabled = false; add.textContent = t; toast('Не удалось добавить в корзину'); });
        return;
      }
      var qb = e.target.closest('[data-lic-q]');
      if (qb) {
        var row = qb.closest('[data-lic-row]'), rid = +row.getAttribute('data-lic-row');
        var nq = Math.max(0, (qty[rid] || 0) + (+qb.getAttribute('data-lic-q'))), st = row.querySelector('[data-lic-step]');
        st.style.opacity = '.6';
        post({ action: 'set', id: rid, q: nq }).then(function (j) {
          st.style.opacity = '';
          if (j && j.ok) { qty[rid] = j.qty || 0; sync(); header(j.count); }
        }).catch(function () { st.style.opacity = ''; });
      }
    });
    post({ action: 'get' }).then(function (j) { if (j && j.ok && j.items) { Object.keys(j.items).forEach(function (k) { qty[+k] = j.items[k]; }); sync(); } }).catch(function () {});
    root.__licQty = function (id) { return qty[id] || 0; };
    root.__licSet = function (id, q) { return post({ action: 'set', id: id, q: q }).then(function (j) { if (j && j.ok) { qty[id] = j.qty || 0; sync(); header(j.count); } return j; }); };
  }

  /* шаблон 3 «как Allsoft»: миниатюры, якоря, «Развернуть», характеристики, «Ещё N лицензий», количество */
  function initAs(root) {
    if (!root.classList.contains('gmc--as') || root.__as) return; root.__as = 1;
    function to(sel) { var t = document.querySelector(sel); if (!t) return; var off = root.__gmcTopOffset ? root.__gmcTopOffset() : 140; if (window.innerWidth < 768) off = 70; window.scrollTo({ top: t.getBoundingClientRect().top + window.scrollY - off, behavior: 'smooth' }); }
    document.addEventListener('click', function (e) {
      var a = e.target.closest('[data-as-go]'); if (a && (root.contains(a) || a.closest('[data-gmc-sticky]'))) { e.preventDefault(); to(a.getAttribute('href')); }
    });
    root.addEventListener('click', function (e) {
      if (e.target.closest('[data-as-go-desc]')) { to('#as-desc'); return; }
      var c = e.target.closest('[data-as-car]'); if (c) { var l = root.querySelector('[data-as-car-list]'); if (l) l.scrollBy({ left: +c.getAttribute('data-as-car') * 64, behavior: 'smooth' }); return; }
      var pr = e.target.closest('[data-as-props]'); if (pr) { var bx = root.querySelector('[data-as-props-box]'); if (bx) { bx.hidden = !bx.hidden; pr.classList.toggle('is-open', !bx.hidden); } return; }
      var sm = e.target.closest('[data-as-showmore]'); if (sm) { root.querySelectorAll('[data-as-more]').forEach(function (r) { r.hidden = false; }); sm.remove(); return; }
      var ex = e.target.closest('[data-as-expand]'); if (ex) { var d = root.querySelector('[data-as-desc]'); var on = d.classList.toggle('is-open'); ex.textContent = on ? 'Свернуть ↑' : 'Развернуть ↓'; return; }
      var q = e.target.closest('[data-as-q]');
      if (q) {
        var row = q.closest('[data-lic-row]'), inp = row.querySelector('[data-as-qv]'), id = +row.getAttribute('data-lic-row');
        var v = Math.max(1, Math.min(999, (parseInt(inp.value, 10) || 1) + (+q.getAttribute('data-as-q')))); inp.value = v;
        if (root.__licQty && root.__licQty(id) > 0 && root.__licSet) root.__licSet(id, v);
      }
    });
    var d = root.querySelector('[data-as-desc]'), w = root.querySelector('[data-as-expand-wrap]');
    if (d && w) { setTimeout(function () { if (d.scrollHeight <= d.clientHeight + 8) { w.hidden = true; d.classList.add('is-open'); } }, 300); }
    var rvd = document.getElementById('gmc-rv-data');
    if (rvd) { try { var rv = JSON.parse(rvd.textContent); document.querySelectorAll('[data-as-rvn]').forEach(function (e) { e.textContent = rv.count || 0; }); } catch (er) {} }
  }


  /* шаблон 5 «Конфигуратор»: версии без дерева свойств, скидка в сводке, «Купить» = в корзину и перейти */
  function initHw(root) {
    if (!root.classList.contains('gmc--hw') || root.__hw) return; root.__hw = 1;
    var data = {}; try { data = JSON.parse(root.querySelector('[data-gmc-json]').textContent); } catch (e) {}
    var m = function (v) { return Math.round(v).toLocaleString('ru-RU').replace(/,/g, ' ') + ' ₽'; };
    root.addEventListener('click', function (e) {
      var b = e.target.closest('[data-hw-offer]');
      if (b && root.__gmcSelect) { root.__gmcSelect(+b.getAttribute('data-hw-offer')); return; }
      var dt = e.target.closest('[data-hw-det]'); if (dt) { var bx = root.querySelector('[data-hw-det-box]'); if (bx) { bx.hidden = !bx.hidden; dt.classList.toggle('is-open', !bx.hidden); } return; }
      var k = e.target.closest('[data-hw-kit="solo"]');
      if (k) { root.querySelectorAll('[data-hw-kit]').forEach(function (x) { x.classList.toggle('is-on', x === k); }); return; }
      var buy = e.target.closest('[data-hw-buy]');
      if (buy) {
        var c = root.__gmcCur && root.__gmcCur(); if (!c || !(c.price > 0)) return;
        buy.disabled = true; buy.textContent = 'Оформляем…';
        var fd = new FormData(); fd.append('action', 'add'); fd.append('id', c.id); fd.append('q', 1);
        fd.append('sessid', (window.BX && BX.bitrix_sessid) ? BX.bitrix_sessid() : '');
        fetch(data.addUrl, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); })
          .then(function (j) { if (j && j.ok) location.href = data.basketUrl; else { buy.disabled = false; buy.textContent = 'Купить'; } })
          .catch(function () { buy.disabled = false; buy.textContent = 'Купить'; });
      }
    });
    function upd() {
      var c = root.__gmcCur && root.__gmcCur(); if (!c) return;
      var save = (c.base > c.price && c.price > 0) ? c.base - c.price : 0;
      root.querySelectorAll('[data-hw-save]').forEach(function (e) { e.hidden = !save; var v = e.querySelector('[data-hw-save-v]'); if (v) v.textContent = m(save); });
      root.querySelectorAll('[data-hw-offer]').forEach(function (b) { b.classList.toggle('is-on', +b.getAttribute('data-hw-offer') === c.id); });
      root.querySelectorAll('[data-hw-buy]').forEach(function (b) { b.disabled = !(c.price > 0); });
    }
    root.addEventListener('gmc:offer', upd); upd();
  }


  /* расчёт доставки eDost в карточке: город с подсказками → тарифы для выбранного варианта */
  function initDeliv(root) {
    var box = root.querySelector('[data-gm-deliv]'); if (!box || box.__dl) return; box.__dl = 1;
    var url = box.getAttribute('data-url'), form = box.querySelector('[data-dl-form]'), inp = box.querySelector('[data-dl-in]'),
      sug = box.querySelector('[data-dl-sug]'), res = box.querySelector('[data-dl-res]'), cityBtn = box.querySelector('[data-dl-open]');
    var city = null, t = 0, seq = 0;
    var m = function (v) { return v > 0 ? Math.round(v).toLocaleString('ru-RU').replace(/,/g, ' ') + ' ₽' : 'бесплатно'; };
    var esc = function (s) { return String(s || '').replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
    function post(p) { var fd = new FormData(); Object.keys(p).forEach(function (k) { fd.append(k, p[k]); }); fd.append('sessid', (window.BX && BX.bitrix_sessid) ? BX.bitrix_sessid() : ''); return fetch(url, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }); }
    function curId() { var c = root.__gmcCur && root.__gmcCur(); return c ? c.id : 0; }
    function calc() {
      if (!city) return; var id = curId(); if (!id) return;
      res.hidden = false; res.innerHTML = '<div class="gm-dl__wait">Считаем доставку…</div>'; var my = ++seq;
      post({ action: 'calc', id: id, loc: city.id }).then(function (j) {
        if (my !== seq) return;
        if (!j || !j.ok) { res.innerHTML = '<div class="gm-dl__err">' + esc((j && j.error) || 'Не удалось рассчитать') + '</div>'; return; }
        var h = '<ul class="gm-dl__list">';
        j.items.forEach(function (it, i) { h += '<li' + (i > 3 ? ' class="is-more" hidden' : '') + '><span><b>' + esc(it.company) + '</b><small>' + esc(it.name) + (it.day ? ' · ' + esc(it.day) : '') + '</small></span><em>' + m(it.price) + '</em></li>'; });
        h += '</ul>';
        if (j.items.length > 4) h += '<button type="button" class="gm-dl__more" data-dl-more>Ещё ' + (j.items.length - 4) + ' ' + (j.items.length - 4 === 1 ? 'способ' : (j.items.length - 4 < 5 ? 'способа' : 'способов')) + '</button>';
        h += '<div class="gm-dl__note">Предварительно, за 1 шт. Точная стоимость — при оформлении заказа.</div>';
        res.innerHTML = h;
      }).catch(function () { if (my === seq) res.innerHTML = '<div class="gm-dl__err">Не удалось рассчитать, попробуйте ещё раз</div>'; });
    }
    function setCity(c, save) {
      city = c; cityBtn.textContent = c.name; form.hidden = true; sug.hidden = true;
      if (save) { try { localStorage.setItem('gmDlCity', JSON.stringify(c)); } catch (e) {} }
      calc();
    }
    cityBtn.addEventListener('click', function () { form.hidden = !form.hidden; if (!form.hidden) { inp.value = ''; inp.focus(); } });
    inp.addEventListener('input', function () {
      clearTimeout(t); var q = inp.value.trim(); if (q.length < 2) { sug.hidden = true; return; }
      t = setTimeout(function () {
        post({ action: 'city', q: q }).then(function (j) {
          if (!j || !j.ok || !j.items.length) { sug.innerHTML = '<div class="gm-dl__none">Город не найден</div>'; sug.hidden = false; return; }
          sug.innerHTML = j.items.map(function (c) { return '<button type="button" data-dl-c=\'' + esc(JSON.stringify(c)).replace(/'/g, '&#39;') + '\'><b>' + esc(c.name) + '</b>' + (c.region ? '<small>' + esc(c.region) + '</small>' : '') + '</button>'; }).join('');
          sug.hidden = false;
        });
      }, 250);
    });
    inp.addEventListener('keydown', function (e) { if (e.key === 'Enter') { var f = sug.querySelector('[data-dl-c]'); if (f) { e.preventDefault(); f.click(); } } if (e.key === 'Escape') form.hidden = true; });
    box.addEventListener('click', function (e) {
      var c = e.target.closest('[data-dl-c]'); if (c) { try { setCity(JSON.parse(c.getAttribute('data-dl-c')), true); } catch (er) {} return; }
      if (e.target.closest('[data-dl-more]')) { res.querySelectorAll('.is-more').forEach(function (li) { li.hidden = false; }); e.target.closest('[data-dl-more]').remove(); }
    });
    document.addEventListener('click', function (e) { if (!box.contains(e.target)) sug.hidden = true; });
    root.addEventListener('gmc:offer', function () { if (city) calc(); });
    var saved = null; try { saved = JSON.parse(localStorage.getItem('gmDlCity') || 'null'); } catch (e) {}
    if (saved && saved.id) setCity(saved, false);
    else {
      /* города ещё нет — определяем по IP; не получилось — показываем поле ввода */
      post({ action: 'geo' }).then(function (j) { if (j && j.ok && j.city && !city) setCity(j.city, false); else if (!city) form.hidden = false; }).catch(function () { if (!city) form.hidden = false; });
    }
  }

  function boot() { document.querySelectorAll('[data-gmc]').forEach(function (r) { init(r); initYm(r); initLogin(r); initReviews(r); initLicense(r); initHw(r); initAs(r); initDeliv(r); }); keepGmcard(); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();
})();
