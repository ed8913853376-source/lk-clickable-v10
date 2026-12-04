/* GOMARK SHOP: плашка магазина во второй строке шапки (только раздел Магазин); данные приходят из top.js */
(function () {
  function money(v) { return Math.round(v).toLocaleString('ru-RU').replace(/,/g, ' ') + ' ₽'; }
  function plural(n, a, b, c) { n = Math.abs(n) % 100; var m = n % 10; if (n > 10 && n < 20) return c; if (m > 1 && m < 5) return b; return m === 1 ? a : c; }
  function run(d) {
    /* рейтинг: пока оценок нет — честный счётчик заказов и приглашение оценить магазин */
    /* место — перед «Сравнением»: колокольчика у гостей нет, есть только «Войти» */
    var anchors = [];
    document.querySelectorAll('.header__main-part .header-compare').forEach(function (c) { var it = c.closest('.line-block__item'); if (it) anchors.push(it); });
    anchors.forEach(function (host) {
      if (host.parentNode.querySelector('.gmh-rate')) return;
      var item = document.createElement('div'); item.className = 'line-block__item gmh-rate-item';
      var sub = d.orders > 0 ? d.orders + ' ' + plural(d.orders, 'заказ', 'заказа', 'заказов') + ' · оцените магазин' : 'Оцените магазин';
      item.innerHTML = '<button type="button" class="gmh-rate animate-load" data-event="jqm" data-param-id="17" data-name="feedback" title="Оставить отзыв о магазине"><span class="gmh-rate__star" aria-hidden="true">★</span><span class="gmh-rate__t"><b>GoMark</b><small>' + sub + '</small></span><span class="gmh-rate__go">Отзыв →</span></button>';
      host.parentNode.insertBefore(item, host);
    });
  }
  function boot() {
    if (window.gmHeaderData) { run(window.gmHeaderData); return; }
    document.addEventListener('gm:header-data', function (e) { run(e.detail); }, { once: true });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();
})();
