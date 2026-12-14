/* GoMark 14.12.2026 — помощник в плавающем окне по образцу чата ibm.com.
   Кнопка → подсказки → строка ввода → окно переписки. Ответы — по правилам на данных сайта
   (услуги и цены — из /local/gomark-site/fab/data.php, т.е. из инфоблока «Услуги»).
   Заявки — в штатные веб-формы Аспро: «Заказать звонок» (ID 5) и «Задать вопрос» (ID 4) через callback.php. */
(function () {
  'use strict';
  if (window.__gmFab || document.getElementById('gm-fab')) return;
  window.__gmFab = true;

  var PHONE = '8 800 302-99-79', PHONE_HREF = 'tel:88003029979', TG = 'https://t.me/GomarkinfoBot', MAIL = 'info@gomark.ru';
  var NAME = 'GoMark';
  var START = ['Какие услуги вы оказываете?', 'Сколько стоит 1С в облаке?', 'Подобрать онлайн-кассу', 'Перезвоните мне'];
  var KEY = 'gmChatV1', TIPS_KEY = 'gmFabTips';

  /* ---------- значки (Carbon-подобные, линейные) ---------- */
  var I = {
    spark: '<svg viewBox="0 0 32 32" fill="currentColor" aria-hidden="true"><path d="M17 3l2.2 6.8L26 12l-6.8 2.2L17 21l-2.2-6.8L8 12l6.8-2.2zM8 19l1.1 3.4L12.5 23.5l-3.4 1.1L8 28l-1.1-3.4L3.5 23.5l3.4-1.1z"/></svg>',
    x: '<svg viewBox="0 0 32 32" fill="currentColor" aria-hidden="true"><path d="M24 9.4L22.6 8 16 14.6 9.4 8 8 9.4l6.6 6.6L8 22.6 9.4 24l6.6-6.6 6.6 6.6 1.4-1.4-6.6-6.6z"/></svg>',
    send: '<svg viewBox="0 0 32 32" fill="currentColor" aria-hidden="true"><path d="M27.71 4.29a1 1 0 0 0-1.05-.23l-22 8a1 1 0 0 0 0 1.87l9.6 3.84 3.84 9.6a1 1 0 0 0 .9.63 1 1 0 0 0 .92-.66l8-22a1 1 0 0 0-.21-1.05zM19 24.2l-2.79-7L21 12.41 19.59 11l-4.83 4.83L7.8 13l16.53-6z"/></svg>',
    menu: '<svg viewBox="0 0 32 32" fill="currentColor" aria-hidden="true"><path d="M4 6h24v2H4zM4 24h24v2H4zM4 12h24v2H4zM4 18h24v2H4z"/></svg>',
    restart: '<svg viewBox="0 0 32 32" fill="currentColor" aria-hidden="true"><path d="M18 28A12 12 0 1 0 6 16v6.2l-3.6-3.6L1 20l6 6 6-6-1.4-1.4L8 22.2V16a10 10 0 1 1 10 10z"/></svg>',
    min: '<svg viewBox="0 0 32 32" fill="currentColor" aria-hidden="true"><path d="M8 15h16v2H8z"/></svg>',
    phone: '<svg viewBox="0 0 32 32" fill="currentColor" aria-hidden="true"><path d="M26 29h-.17C6.18 27.87 3.39 11.29 3 6.23A3 3 0 0 1 5.76 3h5.51a2 2 0 0 1 1.86 1.26L14.65 8a2 2 0 0 1-.44 2.16l-2.13 2.15a9.37 9.37 0 0 0 7.58 7.6l2.17-2.15a2 2 0 0 1 2.17-.41l3.77 1.51A2 2 0 0 1 29 20.72V26a3 3 0 0 1-3 3zM6 5a1 1 0 0 0-1 1v.08C5.46 12 8.41 26 25.94 27a1 1 0 0 0 1.06-.94v-5.34l-3.77-1.51-2.87 2.85-.48-.06c-8.7-1.09-9.88-9.79-9.88-9.88l-.06-.48 2.84-2.87L11.28 5z"/></svg>'
  };

  /* ---------- хранилище переписки (на время визита) ---------- */
  var ss = (function () { try { return window.sessionStorage; } catch (e) { return null; } })();
  function load() { try { return JSON.parse(ss.getItem(KEY)) || {msgs: []}; } catch (e) { return {msgs: []}; } }
  function save() { try { ss && ss.setItem(KEY, JSON.stringify(state)); } catch (e) {} }
  function flag(k) { try { return ss && ss.getItem(k) === '1'; } catch (e) { return false; } }
  function setFlag(k) { try { ss && ss.setItem(k, '1'); } catch (e) {} }
  var state = load();

  /* ---------- данные об услугах ---------- */
  var DATA = null, dataWait = null;
  function getData() {
    if (DATA) return Promise.resolve(DATA);
    if (!dataWait) {
      dataWait = fetch('/local/gomark-site/fab/data.php', {credentials: 'same-origin'})
        .then(function (r) { return r.json(); })
        .then(function (j) { DATA = j && j.sections ? j : {sections: []}; return DATA; })
        .catch(function () { DATA = {sections: []}; return DATA; });
    }
    return dataWait;
  }

  /* ---------- распознавание вопроса ---------- */
  var SVC_KEYS = {
    'soprovozhdenie-1s': ['сопровожд', 'обновлен', 'обновить 1с', 'обслуживан'],
    'nastroyka-1s': ['настро', 'доработ', 'печатн', 'отчет', 'обработк'],
    'integraciya-1s': ['обмен', 'банк', 'маркетплейс', 'озон', 'ozon', 'wildberries', 'вайлдберри', 'яндекс маркет'],
    'perenos-1s-v-oblako': ['перенос', 'перенести'],
    'ii-pomoshchnik': ['помощник', 'чат-бот', 'чатбот', 'консультант на сайт'],
    'avtomatizaciya-ii': ['рутин', 'автоматизац процесс', 'автоматизировать'],
    'ii-i-1s': ['ии к 1с', 'ии в 1с', 'ии для 1с', 'нейросеть в 1с', 'подключить ии'],
    'integracii-1s': ['crm', ' срм ', 'битрикс24', 'amocrm', ' амо ', 'телефони', ' api '],
    'sayt-na-bitrix': ['сайт'],
    'internet-magazin': ['интернет-магазин', 'интернет магазин'],
    'telegram-bot': ['телеграм-бот', 'телеграм бот', 'telegram-бот', 'telegram бот', ' бот ', ' бота ', ' ботов '],
    'telegram-mini-app': ['mini app', 'miniapp', 'мини апп', 'мини-апп', 'мини-приложен', 'мини приложен']
  };
  var DIR_KEYS = {
    '1c': ['1с', '1c', 'бухгалтер', ' зуп ', ' унф ', ' ут ', ' erp '],
    'ai': [' ии ', 'искусствен', 'нейросет', 'gpt', ' гпт', 'автоматизац', ' ai '],
    'dev': ['сайт', 'разработ', ' боты ', ' бот ', 'telegram', 'телеграм']
  };
  function norm(s) { return (' ' + String(s || '').toLowerCase().replace(/ё/g, 'е').replace(/[^a-zа-я0-9+\-]+/g, ' ') + ' ').replace(/\s+/g, ' '); }
  function has(q, list) { for (var i = 0; i < list.length; i++) { if (q.indexOf(list[i]) !== -1) return true; } return false; }
  function findService(q) {
    var best = null, len = 0;
    Object.keys(SVC_KEYS).forEach(function (code) {
      SVC_KEYS[code].forEach(function (k) { if (q.indexOf(k) !== -1 && k.length > len) { best = code; len = k.length; } });
    });
    return best;
  }
  function serviceByCode(code) {
    var out = null;
    (DATA.sections || []).forEach(function (s) { (s.items || []).forEach(function (e) { if (e.url === '/services/' + code + '/') out = {s: s, e: e}; }); });
    return out;
  }
  function dirByCode(code) { var out = null; (DATA.sections || []).forEach(function (s) { if (s.code === code) out = s; }); return out; }

  function answer(text) {
    var q = norm(text);
    var m = /^ ?заказать: (.+)$/.exec(String(text).toLowerCase());
    if (m) return [{p: 'Оставьте контакты — менеджер уточнит задачу и назовёт стоимость.'}, {form: 'question', topic: String(text).replace(/^Заказать:\s*/i, ''), message: 'Хочу заказать: ' + String(text).replace(/^Заказать:\s*/i, '')}];
    if (has(q, ['вопрос менеджер', 'задать вопрос'])) return [{p: 'Напишите вопрос и оставьте контакты — менеджер ответит в рабочее время.'}, {form: 'question'}];
    if (has(q, ['помогите подобрать', 'подобрать касс'])) return [{p: 'Опишите коротко, что у вас за бизнес и что нужно, — менеджер подберёт кассу и пришлёт предложение.'}, {form: 'question', topic: 'Подбор онлайн-кассы'}];
    if (/^ ?(привет|здравств|добрый|доброе|доброй|hello|hi|хай)/.test(q) && q.length < 40) {
      return [{p: 'Здравствуйте! Я помощник ' + NAME + '. Расскажу об услугах и ценах, подскажу, куда перейти, или передам ваш вопрос менеджеру.'}, {replies: START}];
    }
    if (has(q, ['перезвон', 'позвоните', 'звонок', 'обратный звон', 'свяжитесь со мной', 'позвонить мне'])) return [{p: 'Оставьте имя и телефон — менеджер перезвонит в рабочее время: Пн–Пт, 9:00–18:00 (Томск).'}, {form: 'callback'}];
    if (has(q, ['телефон', 'контакт', ' почта', ' почту', 'email', 'e-mail', 'связат', 'режим работ', 'часы работ', 'адрес'])) {
      return [{p: 'Связаться с ' + NAME + ':'}, {list: [
        {t: 'Телефон: ' + PHONE, url: PHONE_HREF},
        {t: 'Почта: ' + MAIL, url: 'mailto:' + MAIL},
        {t: 'Telegram: @GomarkinfoBot', url: TG}
      ]}, {p: 'Работаем Пн–Пт, 9:00–18:00 (Томск), с клиентами из любого города — удалённо.'}, {replies: ['Перезвоните мне', 'Какие услуги вы оказываете?']}];
    }
    if (has(q, ['облак', 'cloud', 'аренд', 'удаленн 1с', '1с онлайн', 'онлайн 1с'])) {
      return [{p: '<b>1С в облаке</b> — от 1 595 ₽ в месяц за пользователя. Работаете в своей 1С из любого места, без своего сервера; обновления и резервные копии — на нашей стороне.'},
        {list: [{t: 'Рассчитать стоимость облачной 1С', url: '/cloud/1c/'}, {t: 'Всё об облаке GoMark Cloud', url: '/cloud/'}, {t: 'Перенос вашей 1С в облако', url: '/services/perenos-1s-v-oblako/'}]},
        {replies: ['Перезвоните мне', 'Задать вопрос менеджеру']}];
    }
    if (has(q, ['касс', 'фискал', ' фн', 'офд', 'атол', 'эвотор', 'терминал', 'сканер', 'принтер чек', '54-фз'])) {
      return [{p: 'Подберём онлайн-кассу под ваш бизнес, зарегистрируем в ФНС, подключим ОФД и настроим обмен с 1С.'},
        {list: [{t: 'Онлайн-кассы в магазине', url: '/shop/catalog/onlayn_kassy/'}, {t: 'Весь каталог оборудования', url: '/shop/catalog/'}]},
        {replies: ['Помогите подобрать кассу', 'Перезвоните мне']}];
    }
    if (has(q, ['кабинет', 'войти', ' вход ', 'логин', 'баланс', 'счет на оплат', 'мои заказ', 'оплатить'])) {
      return [{p: 'В личном кабинете — заказы, счета, оплата, баланс и ресурсы облака. Вход — по номеру телефона.'}, {list: [{t: 'Личный кабинет', url: '/personal/'}]}, {replies: ['Задать вопрос менеджеру']}];
    }
    var code = findService(q);
    if (code) {
      var f = serviceByCode(code);
      if (f) {
        return [{p: '<b>' + esc(f.e.name) + '</b>' + (f.e.price ? ' — ' + esc(f.e.price) : '') + '. ' + esc(f.e.text)},
          {list: [{t: 'Подробнее об услуге', url: f.e.url}, {t: 'Все услуги направления «' + f.s.name + '»', url: f.s.url}]},
          {replies: ['Заказать: ' + f.e.name, 'Перезвоните мне']}];
      }
    }
    var dir = null;
    Object.keys(DIR_KEYS).forEach(function (c) { if (!dir && has(q, DIR_KEYS[c])) dir = c; });
    if (dir && dirByCode(dir)) {
      var s = dirByCode(dir);
      return [{p: '<b>' + esc(s.name) + '</b>. ' + esc(s.desc)}, {list: s.items.map(function (e) { return {t: e.name, url: e.url, note: e.price}; })}, {replies: ['Перезвоните мне', 'Задать вопрос менеджеру']}];
    }
    if (has(q, ['услуг', 'занимаетесь', 'чем занимает', 'что делаете', 'что умеете', 'чем можете', 'помогите', ' цен', 'стоимост', 'прайс', 'сколько стоит', 'что предлагаете'])) {
      var list = (DATA.sections || []).map(function (s) { return {t: s.name, url: s.url, note: (s.items || []).length + ' услуги'}; });
      list.push({t: 'Онлайн-кассы и оборудование', url: '/shop/'}, {t: '1С в облаке', url: '/cloud/1c/'});
      return [{p: NAME + ' — IT для бизнеса. Чем можем помочь:'}, {list: list}, {p: 'Спросите про конкретную услугу — расскажу подробнее и назову цену.'}, {replies: ['Сколько стоит 1С в облаке?', 'Перезвоните мне']}];
    }
    return [{p: 'Точного ответа у меня нет — передам вопрос менеджеру. Оставьте, пожалуйста, контакты.'}, {form: 'question', message: text}];
  }

  /* ---------- разметка ---------- */
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]; }); }
  function el(tag, cls, html) { var e = document.createElement(tag); if (cls) e.className = cls; if (html != null) e.innerHTML = html; return e; }
  function time(ts) { var d = new Date(ts); return ('0' + d.getHours()).slice(-2) + ':' + ('0' + d.getMinutes()).slice(-2); }

  var root = el('div');
  root.id = 'gm-fab';
  root.innerHTML =
    '<div class="gmc-tips" aria-live="polite"></div>' +
    '<button type="button" class="gmc-launch" aria-label="Открыть помощника ' + NAME + '" aria-expanded="false">' + I.spark + '</button>' +
    '<div class="gmc-bar"><div class="gmc-chips"></div><div class="gmc-inrow">' + inputHTML('b') + '<button type="button" class="gmc-sq" data-act="callback" aria-label="Заказать звонок" title="Заказать звонок">' + I.phone + '</button></div></div>' +
    '<section class="gmc-panel" role="dialog" aria-label="Помощник ' + NAME + '">' +
      '<div class="gmc-head"><button type="button" class="gmc-ib" data-act="menu" aria-label="Меню" aria-haspopup="true">' + I.menu + '</button>' +
        '<div class="gmc-title"><span class="gmc-ava">' + I.spark + '</span>Помощник ' + NAME + '</div>' +
        '<button type="button" class="gmc-ib" data-act="restart" aria-label="Начать заново" title="Начать заново">' + I.restart + '</button>' +
        '<button type="button" class="gmc-ib" data-act="min" aria-label="Свернуть" title="Свернуть">' + I.min + '</button></div>' +
      '<div class="gmc-menu" role="menu"><button type="button" role="menuitem" data-act="callback">Заказать звонок</button><button type="button" role="menuitem" data-act="question">Задать вопрос менеджеру</button>' +
        '<a role="menuitem" href="' + PHONE_HREF + '">Позвонить: ' + PHONE + '</a><a role="menuitem" href="' + TG + '" target="_blank" rel="noopener">Написать в Telegram</a></div>' +
      '<div class="gmc-log" aria-live="polite"></div>' +
      '<div class="gmc-legal">Продолжая переписку, вы соглашаетесь на обработку данных, которые укажете, по <a href="/include/licenses_detail.php" target="_blank" rel="noopener">соглашению об обработке персональных данных</a>.</div>' +
      '<div class="gmc-foot"><div class="gmc-inrow">' + inputHTML('p') + '<button type="button" class="gmc-sq" data-act="callback" aria-label="Заказать звонок" title="Заказать звонок">' + I.phone + '</button></div></div>' +
    '</section>';

  function inputHTML(id) {
    return '<div class="gmc-input"><textarea rows="1" maxlength="1000" placeholder="Здравствуйте! Чем помочь?" aria-label="Ваш вопрос" data-in="' + id + '"></textarea>' +
      '<button type="button" class="gmc-send" aria-label="Отправить">' + I.send + '</button></div>';
  }

  var logEl, tipsEl;

  function renderMsg(m) {
    var w;
    if (m.who === 'me') {
      w = el('div', 'gmc-msg gmc-me');
      w.appendChild(el('div', 'gmc-meta', 'Вы ' + time(m.ts)));
      var b = el('div', 'gmc-bub'); b.textContent = m.text; w.appendChild(b);
      return w;
    }
    w = el('div', 'gmc-msg gmc-bot');
    w.appendChild(el('span', 'gmc-ava', I.spark));
    w.appendChild(el('div', 'gmc-meta', NAME + ' ' + time(m.ts)));
    var body = el('div', 'gmc-body');
    (m.blocks || []).forEach(function (bl) {
      if (bl.p) body.appendChild(el('p', '', bl.p));
      if (bl.list) {
        var ul = el('ul');
        bl.list.forEach(function (it) {
          var li = el('li');
          var a = el('a', '', esc(it.t)); a.href = it.url; if (/^https?:/.test(it.url)) { a.target = '_blank'; a.rel = 'noopener'; }
          li.appendChild(a);
          if (it.note) li.appendChild(document.createTextNode(' — ' + it.note));
          ul.appendChild(li);
        });
        body.appendChild(ul);
      }
      if (bl.replies && !m.used) {
        var r = el('div', 'gmc-replies');
        bl.replies.forEach(function (t) { var c = el('button', 'gmc-chip'); c.type = 'button'; c.textContent = t; c.addEventListener('click', function () { m.used = true; save(); ask(t); }); r.appendChild(c); });
        body.appendChild(r);
      }
      if (bl.form) body.appendChild(formEl(bl, m));
      if (bl.done) body.appendChild(el('p', '', '<b>Спасибо!</b> ' + esc(bl.done)));
    });
    w.appendChild(body);
    return w;
  }

  function formEl(bl, m) {
    if (m.sent) return el('p', '', '<b>Заявка отправлена.</b> Менеджер свяжется с вами в рабочее время.');
    var q = bl.form === 'question';
    var f = el('form', 'gmc-form');
    f.noValidate = true;
    f.innerHTML =
      '<label>Имя<input type="text" name="name" autocomplete="name" maxlength="60" required></label>' +
      '<label>Телефон<input type="tel" name="phone" autocomplete="tel" inputmode="tel" placeholder="+7" maxlength="20" required></label>' +
      (q ? '<label>Вопрос<textarea name="message" maxlength="3000" required></textarea></label>' : '') +
      '<label class="gmc-hp" aria-hidden="true">Сайт<input type="text" name="website" tabindex="-1" autocomplete="off"></label>' +
      '<label class="gmc-agree"><input type="checkbox" name="agree" value="Y"><span>Соглашаюсь на <a href="/include/licenses_detail.php" target="_blank" rel="noopener">обработку персональных данных</a></span></label>' +
      '<div class="gmc-err" role="alert"></div>' +
      '<button type="submit" class="gmc-btn">' + (q ? 'Отправить вопрос' : 'Перезвоните мне') + '</button>';
    function fld(n) { return f.querySelector('[name="' + n + '"]'); }
    if (q && bl.message) fld('message').value = bl.message;
    var ph = fld('phone'); ph.addEventListener('input', function () { ph.value = ph.value.replace(/[^\d+()\-\s]/g, ''); });
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      var err = f.querySelector('.gmc-err'), btn = f.querySelector('.gmc-btn');
      err.textContent = '';
      var name = fld('name').value.trim(), phone = fld('phone').value.trim(), d = phone.replace(/\D/g, '');
      if (!name) { err.textContent = 'Укажите, как к вам обращаться.'; fld('name').focus(); return; }
      if (d.length < 10 || d.length > 15) { err.textContent = 'Проверьте номер телефона.'; fld('phone').focus(); return; }
      if (q && !fld('message').value.trim()) { err.textContent = 'Напишите вопрос.'; fld('message').focus(); return; }
      if (!fld('agree').checked) { err.textContent = 'Нужно согласие на обработку персональных данных.'; return; }
      var body = new URLSearchParams({type: q ? 'question' : 'callback', name: name, phone: phone, agree: 'Y', website: fld('website').value,
        sessid: (window.BX && BX.bitrix_sessid) ? BX.bitrix_sessid() : '', page: location.pathname});
      if (q) { body.append('message', fld('message').value.trim()); body.append('topic', bl.topic || ''); body.append('log', transcript()); }
      if (window.__gmFabTest) body.append('test', '1');
      btn.disabled = true;
      fetch('/local/gomark-site/fab/callback.php', {method: 'POST', body: body, credentials: 'same-origin'})
        .then(function (r) { return r.json().catch(function () { return {ok: false}; }); })
        .then(function (j) {
          if (j && j.ok) { m.sent = true; save(); renderAll(); bot([{done: q ? 'Вопрос передан менеджеру — ответим в рабочее время.' : 'Перезвоним в рабочее время: Пн–Пт, 9:00–18:00 (Томск).'}]); }
          else { err.textContent = (j && j.error) || ('Не получилось отправить. Позвоните: ' + PHONE + '.'); btn.disabled = false; }
        })
        .catch(function () { err.textContent = 'Нет связи. Позвоните: ' + PHONE + '.'; btn.disabled = false; });
    });
    return f;
  }

  function transcript() {
    return state.msgs.map(function (m) {
      if (m.who === 'me') return 'Посетитель: ' + m.text;
      return 'Помощник: ' + (m.blocks || []).map(function (b) { return (b.p || '').replace(/<[^>]+>/g, '') + (b.list ? ' [' + b.list.map(function (i) { return i.t; }).join('; ') + ']' : ''); }).join(' ').trim();
    }).join('\n').slice(-3500);
  }

  function renderAll() {
    logEl.innerHTML = '';
    state.msgs.forEach(function (m) { logEl.appendChild(renderMsg(m)); });
    logEl.scrollTop = logEl.scrollHeight;
  }

  function bot(blocks) { state.msgs.push({who: 'bot', ts: Date.now(), blocks: blocks}); save(); renderAll(); }

  var busy = false;
  function ask(text) {
    text = String(text || '').trim();
    if (!text || busy) return;
    open();
    state.msgs.push({who: 'me', ts: Date.now(), text: text.slice(0, 1000)});
    save(); renderAll();
    busy = true;
    var typing = el('div', 'gmc-msg gmc-bot'); typing.appendChild(el('span', 'gmc-ava', I.spark));
    typing.appendChild(el('div', 'gmc-meta', NAME)); typing.appendChild(el('div', 'gmc-body', '<span class="gmc-dots"><i></i><i></i><i></i></span>'));
    logEl.appendChild(typing); logEl.scrollTop = logEl.scrollHeight;
    getData().then(function () {
      setTimeout(function () { busy = false; typing.remove(); bot(answer(text)); }, 650);
    });
  }

  function greet() {
    if (!state.msgs.length) bot([{p: 'Здравствуйте! Я помощник ' + NAME + '. Расскажу об услугах и ценах, подскажу, куда перейти, или передам вопрос менеджеру.'}, {replies: START}]);
  }

  function setMode(mode) {
    root.classList.toggle('is-bar', mode === 'bar');
    root.classList.toggle('is-open', mode === 'open');
    root.querySelector('.gmc-launch').setAttribute('aria-expanded', mode ? 'true' : 'false');
    if (mode) { tipsEl.innerHTML = ''; setFlag(TIPS_KEY); }
    state.mode = mode || ''; save();
    var t = root.querySelector(mode === 'open' ? 'textarea[data-in=p]' : 'textarea[data-in=b]');
    if (mode && t && window.innerWidth > 600) setTimeout(function () { t.focus(); }, 60);
  }
  function open() { if (!root.classList.contains('is-open')) { setMode('open'); renderAll(); greet(); } }

  function chipsInto(box, close) {
    box.innerHTML = '';
    if (close) {
      var c = el('div', 'gmc-tipclose'); c.innerHTML = '<span class="gmc-ava">' + I.spark + '</span>';
      var x = el('button', 'gmc-x', I.x); x.type = 'button'; x.setAttribute('aria-label', 'Скрыть');
      x.addEventListener('click', function () { setFlag(TIPS_KEY); if (root.classList.contains('is-bar')) setMode(''); else box.innerHTML = ''; });
      c.appendChild(x); box.appendChild(c);
    }
    START.slice(0, 3).forEach(function (t) {
      var b = el('button', 'gmc-chip'); b.type = 'button'; b.textContent = t;
      b.addEventListener('click', function () { setFlag(TIPS_KEY); ask(t); });
      box.appendChild(b);
    });
    var items = box.children;
    for (var i = 0; i < items.length; i++) (function (n, k) { setTimeout(function () { n.classList.add('is-in'); }, 80 + k * 140); })(items[i], i);
  }

  window.__gmFabAnswer = function (t) { return getData().then(function () { return answer(t); }); }; // для проверки

  function ready(fn) { if (document.readyState !== 'loading') fn(); else document.addEventListener('DOMContentLoaded', fn); }
  ready(function () {
    document.body.appendChild(root);
    logEl = root.querySelector('.gmc-log');
    tipsEl = root.querySelector('.gmc-tips');
    var menu = root.querySelector('.gmc-menu');

    root.querySelector('.gmc-launch').addEventListener('click', function () {
      if (state.msgs.length) { open(); return; }
      setMode('bar'); chipsInto(root.querySelector('.gmc-bar .gmc-chips'), true);
    });

    root.addEventListener('click', function (e) {
      var a = e.target.closest('[data-act]'); if (!a) { if (!e.target.closest('.gmc-menu')) menu.classList.remove('is-on'); return; }
      var act = a.getAttribute('data-act');
      if (act === 'menu') { menu.classList.toggle('is-on'); return; }
      menu.classList.remove('is-on');
      if (act === 'min') setMode('');
      if (act === 'restart') { state = {msgs: []}; save(); renderAll(); greet(); }
      if (act === 'callback') { open(); bot([{p: 'Оставьте имя и телефон — менеджер перезвонит в рабочее время: Пн–Пт, 9:00–18:00 (Томск).'}, {form: 'callback'}]); }
      if (act === 'question') { open(); bot([{p: 'Напишите вопрос и оставьте контакты — менеджер ответит в рабочее время.'}, {form: 'question'}]); }
    });

    root.querySelectorAll('.gmc-input').forEach(function (box) {
      var t = box.querySelector('textarea'), s = box.querySelector('.gmc-send');
      function go() { var v = t.value; t.value = ''; s.classList.remove('is-on'); t.style.height = ''; ask(v); }
      t.addEventListener('input', function () { s.classList.toggle('is-on', !!t.value.trim()); t.style.height = 'auto'; t.style.height = Math.min(t.scrollHeight, 120) + 'px'; });
      t.addEventListener('keydown', function (e) { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); go(); } });
      s.addEventListener('click', go);
    });

    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && (root.classList.contains('is-open') || root.classList.contains('is-bar'))) { setMode(''); root.querySelector('.gmc-launch').focus(); } });
    document.addEventListener('click', function (e) { if (root.classList.contains('is-bar') && !root.contains(e.target)) setMode(''); });

    // подсказки над кнопкой — через 6 с, один раз за визит
    if (!flag(TIPS_KEY) && !state.msgs.length) setTimeout(function () { if (!state.mode) chipsInto(tipsEl, true); }, 6000);
    getData();
  });
})();
