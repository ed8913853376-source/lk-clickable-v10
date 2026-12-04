/* GOMARK: баланс лицевого счёта в верхней строке шапки — во всех разделах, только для вошедших */
(function () {
  function money(v) { return Math.round(v).toLocaleString('ru-RU').replace(/,/g, ' ') + ' ₽'; }
  var data = null;
  function place() {
    if (!data || !data.auth || data.balance === null) return;
    document.querySelectorAll('.header__top-part').forEach(function (tp) {
      if (tp.querySelector('.gmh-bal')) return;
      var anchor = tp.querySelector('.gm-bell-item');
      var row, before;
      if (anchor) { row = anchor.parentNode; before = anchor; }
      else {
        var ph = tp.querySelector('.phones'); var it = ph && ph.closest('.line-block__item');
        if (!it) return; row = it.parentNode; before = it.nextSibling;
      }
      var item = document.createElement('div'); item.className = 'line-block__item gmh-bal-item';
      item.innerHTML = '<a class="gmh-bal" href="/personal/" title="Лицевой счёт — пополнить и посмотреть операции в кабинете"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="6" width="20" height="14" rx="3"/><path d="M16 13h2M2 10h20"/></svg>Счёт: <b>' + money(data.balance) + '</b></a>';
      row.insertBefore(item, before);
    });
  }
  function boot() {
    fetch('/shop/ajax/gm-header.php', { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) {
      data = d; window.gmHeaderData = d; place();
      document.dispatchEvent(new CustomEvent('gm:header-data', { detail: d }));
      setTimeout(place, 1500); /* колокольчик дорисовывается скриптом позже — встанем перед ним, если ещё не встали */
    }).catch(function () {});
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();
})();
