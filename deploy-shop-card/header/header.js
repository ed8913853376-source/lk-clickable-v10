/* GOMARK SHOP: рейтинг магазина во второй строке шапки и баланс лицевого счёта в верхней строке */
(function () {
  function money(v) { return Math.round(v).toLocaleString('ru-RU').replace(/,/g, ' ') + ' ₽'; }
  function plural(n, a, b, c) { n = Math.abs(n) % 100; var m = n % 10; if (n > 10 && n < 20) return c; if (m > 1 && m < 5) return b; return m === 1 ? a : c; }
  function run(d) {
    /* рейтинг: пока оценок нет — честный счётчик заказов и приглашение оценить магазин */
    document.querySelectorAll('.header__main-part .gm-bell-host').forEach(function (host) {
      if (host.parentNode.querySelector('.gmh-rate')) return;
      var item = document.createElement('div'); item.className = 'line-block__item gmh-rate-item';
      var sub = d.orders > 0 ? d.orders + ' ' + plural(d.orders, 'заказ', 'заказа', 'заказов') + ' · оцените магазин' : 'Оцените магазин';
      item.innerHTML = '<button type="button" class="gmh-rate animate-load" data-event="jqm" data-param-id="17" data-name="feedback" title="Оставить отзыв о магазине"><span class="gmh-rate__star" aria-hidden="true">★</span><span class="gmh-rate__t"><b>GoMark</b><small>' + sub + '</small></span><span class="gmh-rate__go">Отзыв →</span></button>';
      host.parentNode.insertBefore(item, host);
    });
    /* баланс лицевого счёта — только для вошедших */
    if (!d.auth || d.balance === null) return;
    document.querySelectorAll('.header__top-part .gm-bell-item').forEach(function (bell) {
      var row = bell.parentNode; if (!row || row.querySelector('.gmh-bal')) return;
      var item = document.createElement('div'); item.className = 'line-block__item gmh-bal-item';
      item.innerHTML = '<a class="gmh-bal" href="/personal/" title="Лицевой счёт — пополнить и посмотреть операции в кабинете"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="6" width="20" height="14" rx="3"/><path d="M16 13h2M2 10h20"/></svg>Счёт: <b>' + money(d.balance) + '</b></a>';
      row.insertBefore(item, bell);
    });
  }
  function boot() {
    fetch('/shop/ajax/gm-header.php', { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(run).catch(function () {});
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();
})();
