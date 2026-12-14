/* GoMark 14.12.2026 — плавающая кнопка связи: подсказки, панель «Перезвоните мне», «Задать вопрос» (форма Аспро id 4). */
(function () {
  'use strict';
  if (window.__gmFab || document.getElementById('gm-fab')) return;
  window.__gmFab = true;
  var PHONE = '8 800 302-99-79', PHONE_HREF = 'tel:88003029979';
  var TIPS = [
    {t: 'Какие услуги вы оказываете?', href: '/services/'},
    {t: 'Сколько стоит 1С в облаке?', href: '/cloud/'},
    {t: 'Перезвоните мне', open: true}
  ];
  var ss = (function () { try { return window.sessionStorage; } catch (e) { return null; } })();
  function seen(k) { try { return ss && ss.getItem(k) === '1'; } catch (e) { return false; } }
  function mark(k) { try { ss && ss.setItem(k, '1'); } catch (e) {} }

  var root = document.createElement('div');
  root.id = 'gm-fab';
  root.innerHTML =
    '<div class="gmf-tips" aria-live="polite"></div>' +
    '<div class="gmf-panel" role="dialog" aria-modal="false" aria-labelledby="gmf-title">' +
      '<div class="gmf-head"><b id="gmf-title">Перезвоним вам</b><span>Оставьте номер — менеджер позвонит в рабочее время: Пн–Пт, 9:00–18:00 (Томск).</span></div>' +
      '<form class="gmf-form" novalidate><div class="gmf-body">' +
        '<label>Имя<input type="text" name="name" autocomplete="name" maxlength="60" required></label>' +
        '<label>Телефон<input type="tel" name="phone" autocomplete="tel" inputmode="tel" placeholder="+7" maxlength="20" required></label>' +
        '<label class="gmf-hp" aria-hidden="true">Сайт<input type="text" name="website" tabindex="-1" autocomplete="off"></label>' +
        '<label class="gmf-agree"><input type="checkbox" name="agree" value="Y" required><span>Соглашаюсь на <a href="/include/licenses_detail.php" target="_blank" rel="noopener">обработку персональных данных</a></span></label>' +
        '<div class="gmf-err" role="alert"></div>' +
        '<button type="submit" class="gmf-send">Перезвоните мне</button>' +
      '</div></form>' +
      '<div class="gmf-ok" role="status"><b>Спасибо!</b>Заявка принята — перезвоним в рабочее время.</div>' +
      '<div class="gmf-alt"><button type="button" class="gmf-q" data-event="jqm" data-param-id="4" data-name="question">Задать вопрос</button><a href="' + PHONE_HREF + '">' + PHONE + '</a></div>' +
    '</div>' +
    '<button type="button" class="gmf-btn" aria-expanded="false" aria-label="Связаться с GoMark">' +
      '<svg class="gmf-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/><path d="M8 9h8M8 13h5"/></svg>' +
      '<svg class="gmf-x" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>' +
    '</button>';

  function ready(fn) { if (document.readyState !== 'loading') fn(); else document.addEventListener('DOMContentLoaded', fn); }
  ready(function () {
    document.body.appendChild(root);
    var btn = root.querySelector('.gmf-btn'), tips = root.querySelector('.gmf-tips'), form = root.querySelector('.gmf-form'),
        err = root.querySelector('.gmf-err'), send = root.querySelector('.gmf-send');

    function open(v) {
      root.classList.toggle('is-open', v);
      btn.setAttribute('aria-expanded', v ? 'true' : 'false');
      btn.setAttribute('aria-label', v ? 'Закрыть' : 'Связаться с GoMark');
      if (v) { hideTips(); mark('gmFabTips'); setTimeout(function () { var i = form.querySelector('input[name=name]'); if (i && window.innerWidth > 600) i.focus(); }, 60); }
    }
    btn.addEventListener('click', function () { open(!root.classList.contains('is-open')); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && root.classList.contains('is-open')) { open(false); btn.focus(); } });
    document.addEventListener('click', function (e) { if (root.classList.contains('is-open') && !root.contains(e.target) && !e.target.closest('.jqmWindow,.jqmOverlay')) open(false); });
    root.querySelector('.gmf-q').addEventListener('click', function () { setTimeout(function () { open(false); }, 50); });

    // подсказки: через 6 с, один раз за визит
    function hideTips() { tips.innerHTML = ''; }
    function showTips() {
      if (seen('gmFabTips') || root.classList.contains('is-open')) return;
      var x = document.createElement('button');
      x.type = 'button'; x.className = 'gmf-tipx'; x.setAttribute('aria-label', 'Скрыть подсказки'); x.textContent = '×';
      x.addEventListener('click', function () { mark('gmFabTips'); hideTips(); });
      tips.appendChild(x);
      TIPS.forEach(function (t, i) {
        var b = document.createElement('button');
        b.type = 'button'; b.className = 'gmf-tip'; b.textContent = t.t;
        b.addEventListener('click', function () {
          mark('gmFabTips');
          if (t.open) { open(true); } else { location.href = t.href; }
        });
        tips.appendChild(b);
        setTimeout(function () { b.classList.add('is-in'); }, 120 + i * 160);
      });
      setTimeout(function () { x.classList.add('is-in'); }, 120);
    }
    setTimeout(showTips, 6000);

    // телефон: только цифры и +()- пробел
    var ph = form.querySelector('input[name=phone]');
    ph.addEventListener('input', function () { ph.value = ph.value.replace(/[^\d+()\-\s]/g, ''); });

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      err.textContent = '';
      var name = form.name.value.trim(), phone = form.phone.value.trim(), digits = phone.replace(/\D/g, '');
      if (!name) { err.textContent = 'Укажите, как к вам обращаться.'; form.name.focus(); return; }
      if (digits.length < 10 || digits.length > 15) { err.textContent = 'Проверьте номер телефона.'; form.phone.focus(); return; }
      if (!form.agree.checked) { err.textContent = 'Нужно согласие на обработку персональных данных.'; return; }
      var sid = (window.BX && BX.bitrix_sessid) ? BX.bitrix_sessid() : '';
      var body = new URLSearchParams({name: name, phone: phone, agree: 'Y', website: form.website.value, sessid: sid, page: location.pathname});
      if (window.__gmFabTest) body.append('test', '1');
      send.disabled = true; send.textContent = 'Отправляем…';
      fetch('/local/gomark-site/fab/callback.php', {method: 'POST', body: body, credentials: 'same-origin'})
        .then(function (r) { return r.json().catch(function () { return {ok: false}; }); })
        .then(function (j) {
          if (j && j.ok) { root.classList.add('is-sent'); }
          else { err.textContent = (j && j.error) || ('Не получилось отправить. Позвоните: ' + PHONE + '.'); }
        })
        .catch(function () { err.textContent = 'Нет связи. Позвоните: ' + PHONE + '.'; })
        .then(function () { send.disabled = false; send.textContent = 'Перезвоните мне'; });
    });
  });
})();
