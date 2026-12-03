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
      root.querySelectorAll('[data-gmc-stock]').forEach(function (e) { e.textContent = cur.avail ? 'В наличии' : 'Под заказ'; e.classList.toggle('is-in', !!cur.avail); });
      root.querySelectorAll('[data-gmc-add]').forEach(function (b) {
        b.dataset.id = cur.id; b.classList.remove('is-done'); b.textContent = 'В корзину';
        b.disabled = !(cur.price > 0);
      });
      root.querySelectorAll('[data-gmc-ocb]').forEach(function (b) { b.setAttribute('data-id', cur.id); });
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
      var tick = function () {
        var r = (root.querySelector('.ym-top') || buy).getBoundingClientRect();
        var hdr = document.querySelector('#headerfixed.fixed, #headerfixed.show, .header-fixed.show');
        var off = 0; if (hdr) { var hr = hdr.getBoundingClientRect(); if (hr.bottom > 0 && hr.top >= -2) off = hr.bottom; }
        sticky.style.top = off + 'px';
        sticky.classList.toggle('is-on', r.bottom < off + 10 && root.getBoundingClientRect().bottom > 200);
      };
      window.addEventListener('scroll', tick, { passive: true }); tick();
      // цена/кнопки полосы обновляются вместе с карточкой
      var origPaint = paint; paint = function () { origPaint(); var p = sticky.querySelector('[data-gmc-price]'); if (p && cur) p.textContent = cur.price > 0 ? money(cur.price) : 'Цена по запросу';
        sticky.querySelectorAll('[data-gmc-ocb]').forEach(function (b) { b.setAttribute('data-id', cur.id); }); };
    }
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
    var rail = root.querySelector('[data-ym-rail]'), next = root.querySelector('[data-ym-rail-next]');
    if (rail && next) {
      var upd = function () { next.style.display = (rail.scrollWidth - rail.clientWidth - rail.scrollLeft > 4) ? '' : 'none'; };
      next.addEventListener('click', function () { rail.scrollBy({ left: rail.clientWidth * 0.8, behavior: 'smooth' }); });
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
        var sec = root.querySelector('#gmc-specs'); if (sec) window.scrollTo({ top: sec.getBoundingClientRect().top + window.scrollY - 120, behavior: 'smooth' });
      });
    });
    var clamp = root.querySelector('[data-ym-clamp]'), more = root.querySelector('[data-ym-more]');
    if (clamp && more) {
      if (clamp.scrollHeight <= clamp.clientHeight + 4) { clamp.classList.add('is-open'); more.style.display = 'none'; }
      more.addEventListener('click', function () { var o = clamp.classList.toggle('is-open'); more.textContent = o ? 'Свернуть' : 'Всё описание'; });
    }
  }

  function boot() { document.querySelectorAll('[data-gmc]').forEach(function (r) { init(r); initYm(r); }); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();
})();
