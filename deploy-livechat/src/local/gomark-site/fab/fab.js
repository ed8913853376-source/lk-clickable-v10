/* GoMark 14.12.2026 — помощник в плавающем окне по образцу чата ibm.com.
   Кнопка → подсказки → строка ввода → окно переписки. Ответы — по правилам на данных сайта
   (услуги и цены — из /local/gomark-site/fab/data.php, т.е. из инфоблока «Услуги»).
   Заявки — в штатные веб-формы Аспро: «Заказать звонок» (ID 5) и «Задать вопрос» (ID 4) через callback.php.
   14.12: живой чат с менеджером (если включён в /bitrix/admin/gm_chat.php) — сообщения уходят в 1С
   (Система взаимодействия), ответы менеджера приходят в это же окно: /local/gomark-site/chat/live.php. */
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
    talk: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" aria-hidden="true"><path d="M12 4c4.7 0 8.5 3.1 8.5 7s-3.8 7-8.5 7c-1 0-2-.1-2.9-.4L4.5 20l1.3-3.6C4.4 15 3.5 13.1 3.5 11c0-3.9 3.8-7 8.5-7z"/></svg>',
    spark: '<svg viewBox="0 0 32 32" fill="currentColor" aria-hidden="true"><path d="M17 3l2.2 6.8L26 12l-6.8 2.2L17 21l-2.2-6.8L8 12l6.8-2.2zM8 19l1.1 3.4L12.5 23.5l-3.4 1.1L8 28l-1.1-3.4L3.5 23.5l3.4-1.1z"/></svg>',
    x: '<svg viewBox="0 0 32 32" fill="currentColor" aria-hidden="true"><path d="M24 9.4L22.6 8 16 14.6 9.4 8 8 9.4l6.6 6.6L8 22.6 9.4 24l6.6-6.6 6.6 6.6 1.4-1.4-6.6-6.6z"/></svg>',
    send: '<svg viewBox="0 0 32 32" fill="currentColor" aria-hidden="true"><path d="M27.71 4.29a1 1 0 0 0-1.05-.23l-22 8a1 1 0 0 0 0 1.87l9.6 3.84 3.84 9.6a1 1 0 0 0 .9.63 1 1 0 0 0 .92-.66l8-22a1 1 0 0 0-.21-1.05zM19 24.2l-2.79-7L21 12.41 19.59 11l-4.83 4.83L7.8 13l16.53-6z"/></svg>',
    menu: '<svg viewBox="0 0 32 32" fill="currentColor" aria-hidden="true"><path d="M4 6h24v2H4zM4 24h24v2H4zM4 12h24v2H4zM4 18h24v2H4z"/></svg>',
    restart: '<svg viewBox="0 0 32 32" fill="currentColor" aria-hidden="true"><path d="M18 28A12 12 0 1 0 6 16v6.2l-3.6-3.6L1 20l6 6 6-6-1.4-1.4L8 22.2V16a10 10 0 1 1 10 10z"/></svg>',
    min: '<svg viewBox="0 0 32 32" fill="currentColor" aria-hidden="true"><path d="M8 15h16v2H8z"/></svg>',
    person: '<svg viewBox="0 0 32 32" fill="currentColor" aria-hidden="true"><path d="M16 4a5 5 0 1 1-5 5 5 5 0 0 1 5-5m0-2a7 7 0 1 0 7 7 7 7 0 0 0-7-7zM26 30h-2v-5a5 5 0 0 0-5-5h-6a5 5 0 0 0-5 5v5H6v-5a7 7 0 0 1 7-7h6a7 7 0 0 1 7 7z"/></svg>',
    phone: '<svg viewBox="0 0 32 32" fill="currentColor" aria-hidden="true"><path d="M26 29h-.17C6.18 27.87 3.39 11.29 3 6.23A3 3 0 0 1 5.76 3h5.51a2 2 0 0 1 1.86 1.26L14.65 8a2 2 0 0 1-.44 2.16l-2.13 2.15a9.37 9.37 0 0 0 7.58 7.6l2.17-2.15a2 2 0 0 1 2.17-.41l3.77 1.51A2 2 0 0 1 29 20.72V26a3 3 0 0 1-3 3zM6 5a1 1 0 0 0-1 1v.08C5.46 12 8.41 26 25.94 27a1 1 0 0 0 1.06-.94v-5.34l-3.77-1.51-2.87 2.85-.48-.06c-8.7-1.09-9.88-9.79-9.88-9.88l-.06-.48 2.84-2.87L11.28 5z"/></svg>'
  };

  /* ---------- хранилище переписки (на время визита) ---------- */
  var ss = (function () { try { return window.sessionStorage; } catch (e) { return null; } })();
  function load() { try { return JSON.parse(ss.getItem(KEY)) || {msgs: []}; } catch (e) { return {msgs: []}; } }
  function save() { try { ss && ss.setItem(KEY, JSON.stringify(state)); } catch (e) {} }
  function flag(k) { try { return ss && ss.getItem(k) === '1'; } catch (e) { return false; } }
  function setFlag(k) { try { ss && ss.setItem(k, '1'); } catch (e) {} }
  var state = load();

  /* ---------- живой чат с менеджером ---------- */
  var LIVE_URL = '/local/gomark-site/chat/live.php', LKEY = 'gmLiveV1';
  var LIVE = {live: false, online: false};
  var ls = (function () { try { return window.localStorage; } catch (e) { return null; } })();
  function lget() { try { return JSON.parse(ls.getItem(LKEY)) || null; } catch (e) { return null; } }
  function lset(v) { try { if (v) ls.setItem(LKEY, JSON.stringify(v)); else ls.removeItem(LKEY); } catch (e) {} }
  var lv = lget(); // {t: токен диалога (гость), id: номер диалога, a: последний полученный id}
  var unread = 0, pollTimer = null, polling = false;
  /* клиент кабинета: компании, вкладка «Обращения» */
  var ME = {auth: false, name: '', companies: []}, CO = 0, view = 'main', tk = null, tkTimer = null, tUnread = 0, listTimer = null, pendingCtx = null;
  function coSave(v) { CO = v; try { ls.setItem('gmChatCo', String(v)); } catch (e) {} }
  function coLoad() { var v = 0; try { v = +ls.getItem('gmChatCo') || 0; } catch (e) {} return ME.companies.some(function (c) { return c.id === v; }) ? v : (ME.companies[0] ? ME.companies[0].id : 0); }
  function lvParams() { return lv && lv.t ? {token: lv.t} : {id: lv ? lv.id : 0}; }
  function lvQuery() { return lv && lv.t ? 'token=' + encodeURIComponent(lv.t) : 'id=' + (lv ? lv.id : 0); }
  function hasLv() { return !!(lv && (lv.t || lv.id)); }
  function sessid() { return (window.BX && BX.bitrix_sessid) ? BX.bitrix_sessid() : ''; }
  function post(params) {
    params.sessid = sessid();
    return fetch(LIVE_URL, {method: 'POST', body: new URLSearchParams(params), credentials: 'same-origin'})
      .then(function (r) { return r.json().catch(function () { return {ok: false}; }); });
  }
  /* Ответ, который ведёт к менеджеру: живой чат, если включён, иначе — прежняя форма вопроса. */
  function toMgr(p, seed, topic) {
    if (LIVE.live) return [{p: 'Подключаю менеджера — он ответит здесь же, в этом окне.' + (LIVE.online ? '' : '')}, {live: seed || ''}];
    return [{p: p}, {form: 'question', topic: topic || '', message: seed || ''}];
  }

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
    if (m) return toMgr('Оставьте контакты — менеджер уточнит задачу и назовёт стоимость.', 'Хочу заказать: ' + String(text).replace(/^Заказать:\s*/i, ''), String(text).replace(/^Заказать:\s*/i, ''));
    if (has(q, ['вопрос менеджер', 'задать вопрос', 'написать менеджер', 'связь с менеджер', 'позовите менеджер', 'живой человек', 'оператор'])) return toMgr('Напишите вопрос и оставьте контакты — менеджер ответит здесь или по контактам.');
    if (has(q, ['помогите подобрать', 'подобрать касс'])) return toMgr('Опишите коротко, что у вас за бизнес и что нужно, — менеджер подберёт кассу и пришлёт предложение.', 'Помогите подобрать онлайн-кассу', 'Подбор онлайн-кассы');
    if (/^ ?(привет|здравств|добрый|доброе|доброй|hello|hi|хай)/.test(q) && q.length < 40) {
      return [{p: 'Здравствуйте! Я помощник ' + NAME + '. Расскажу об услугах и ценах, подскажу, куда перейти, или передам ваш вопрос менеджеру.'}, {replies: START}];
    }
    if (has(q, ['перезвон', 'позвоните', 'звонок', 'обратный звон', 'свяжитесь со мной', 'позвонить мне'])) return [{p: 'Оставьте имя и телефон — менеджер перезвонит.'}, {form: 'callback'}];
    if (has(q, ['телефон', 'контакт', ' почта', ' почту', 'email', 'e-mail', 'связат', 'режим работ', 'часы работ', 'адрес'])) {
      return [{p: 'Связаться с ' + NAME + ':'}, {list: [
        {t: 'Телефон: ' + PHONE, url: PHONE_HREF},
        {t: 'Почта: ' + MAIL, url: 'mailto:' + MAIL},
        {t: 'Telegram: @GomarkinfoBot', url: TG}
      ]}, {p: 'Работаем с клиентами из любого города — удалённо.'}, {replies: ['Перезвоните мне', 'Какие услуги вы оказываете?']}];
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
    if (LIVE.live) return [{p: 'Точного ответа у меня нет — передам вопрос менеджеру, он ответит здесь же, в этом окне.' + (LIVE.online ? '' : '')}, {live: text}];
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
    '<div class="gmc-pill"><button type="button" class="gmc-talk" data-act="talk" aria-label="Открыть помощника ' + NAME + '" title="Чат с GoMark">' + I.talk + '</button>' +
    '<button type="button" class="gmc-launch" aria-label="Открыть помощника ' + NAME + '" aria-expanded="false">' + I.spark + '<span class="gmc-badge" hidden></span></button></div>' +
    '<div class="gmc-bar"><div class="gmc-chips"></div><div class="gmc-inrow">' + inputHTML('b') + '<button type="button" class="gmc-sq" data-act="callback" aria-label="Заказать звонок" title="Заказать звонок">' + I.phone + '</button></div></div>' +
    '<section class="gmc-panel" role="dialog" aria-label="Помощник ' + NAME + '">' +
      '<div class="gmc-head"><button type="button" class="gmc-ib" data-act="menu" aria-label="Меню" aria-haspopup="true">' + I.menu + '</button>' +
        '<div class="gmc-title"><span class="gmc-ava">' + I.spark + '</span><span class="gmc-tt">Помощник ' + NAME + '</span></div>' +
        '<button type="button" class="gmc-ib" data-act="restart" aria-label="Начать заново" title="Начать заново">' + I.restart + '</button>' +
        '<button type="button" class="gmc-ib" data-act="min" aria-label="Свернуть" title="Свернуть">' + I.min + '</button></div>' +
      '<div class="gmc-tabs" role="tablist" hidden><button type="button" role="tab" data-tab="main" class="is-on">Помощник</button><button type="button" role="tab" data-tab="tickets">Обращения<span class="gmc-tcount" hidden></span></button></div>' +
      '<div class="gmc-menu" role="menu"><button type="button" role="menuitem" data-act="callback">Заказать звонок</button><button type="button" role="menuitem" data-act="question">Написать менеджеру</button>' +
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
      if (m.st === 'sending') w.appendChild(el('div', 'gmc-st', 'Отправляется…'));
      if (m.st === 'err') {
        var st = el('div', 'gmc-st is-err', 'Не отправлено. ');
        var rb = el('button', 'gmc-retry', 'Повторить'); rb.type = 'button';
        rb.addEventListener('click', function () { state.msgs.splice(state.msgs.indexOf(m), 1); save(); sendLive(m.text); });
        st.appendChild(rb); w.appendChild(st);
      }
      return w;
    }
    if (m.who === 'sys') return el('div', 'gmc-sys', esc(m.text));
    if (m.who === 'mgr') {
      w = el('div', 'gmc-msg gmc-bot gmc-mgr');
      w.appendChild(el('span', 'gmc-ava', I.person));
      w.appendChild(el('div', 'gmc-meta', esc(m.name || 'Менеджер') + ' ' + time(m.ts)));
      var mb = el('div', 'gmc-body'); var mp = el('p', 'gmc-pre'); mp.textContent = m.text; mb.appendChild(mp);
      w.appendChild(mb);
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
      if (bl.live != null) body.appendChild(liveForm(bl, m));
      if (bl.done) body.appendChild(el('p', '', '<b>Спасибо!</b> ' + esc(bl.done)));
    });
    w.appendChild(body);
    return w;
  }

  function formEl(bl, m) {
    if (m.sent) return el('p', '', '<b>Заявка отправлена.</b> Менеджер свяжется с вами.');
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
          if (j && j.ok) { m.sent = true; save(); renderAll(); bot([{done: q ? 'Вопрос передан менеджеру — скоро ответим.' : 'Заявка принята — менеджер перезвонит.'}]); }
          else { err.textContent = (j && j.error) || ('Не получилось отправить. Позвоните: ' + PHONE + '.'); btn.disabled = false; }
        })
        .catch(function () { err.textContent = 'Нет связи. Позвоните: ' + PHONE + '.'; btn.disabled = false; });
    });
    return f;
  }

  /* форма начала живого чата: имя, телефон или e-mail, согласие */
  function liveForm(bl, m) {
    if (m.sent || hasLv()) return el('p', 'gmc-muted', 'Чат с менеджером открыт — пишите в поле ниже.');
    var f = el('form', 'gmc-form');
    f.noValidate = true;
    f.innerHTML =
      '<label>Имя<input type="text" name="name" autocomplete="name" maxlength="60"></label>' +
      '<label>Телефон или e-mail<input type="text" name="contact" autocomplete="tel" maxlength="120" placeholder="+7 999 123-45-67 или name@example.ru" required></label>' +
      '<label class="gmc-hp" aria-hidden="true">Сайт<input type="text" name="website" tabindex="-1" autocomplete="off"></label>' +
      '<label class="gmc-agree"><input type="checkbox" name="agree" value="Y"><span>Соглашаюсь на <a href="/include/licenses_detail.php" target="_blank" rel="noopener">обработку персональных данных</a></span></label>' +
      '<div class="gmc-err" role="alert"></div>' +
      '<button type="submit" class="gmc-btn">' + (bl.live ? 'Отправить менеджеру' : 'Начать чат') + '</button>';
    function fld(n) { return f.querySelector('[name="' + n + '"]'); }
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      var err = f.querySelector('.gmc-err'), btn = f.querySelector('.gmc-btn');
      err.textContent = '';
      var c = fld('contact').value.trim(), d = c.replace(/\D/g, '');
      var ok = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(c) || (/^[+\d\s().-]+$/.test(c) && d.length >= 10 && d.length <= 15);
      if (!ok) { err.textContent = 'Укажите телефон или e-mail — чтобы ответ не потерялся, даже если закроете страницу.'; fld('contact').focus(); return; }
      if (!fld('agree').checked) { err.textContent = 'Нужно согласие на обработку персональных данных.'; return; }
      btn.disabled = true;
      post({act: 'start', name: fld('name').value.trim(), contact: c, agree: 'Y', website: fld('website').value, page: location.pathname, history: transcript()})
        .then(function (j) {
          if (!j || !j.ok || !j.token) { err.textContent = (j && j.error) || ('Не получилось. Позвоните: ' + PHONE + '.'); btn.disabled = false; return; }
          lv = {t: j.token, id: j.id, a: 0}; lset(lv);
          m.sent = true; state.live = true; save(); setTitle();
          state.msgs.push({who: 'sys', ts: Date.now(), text: 'Вы на связи с менеджером ' + NAME + '. Ответ придёт сюда' + (j.online ? '' : '') + '.'});
          save(); renderAll();
          if (bl.live) sendLive(bl.live); else focusInput();
          schedulePoll(1500);
        })
        .catch(function () { err.textContent = 'Нет связи. Позвоните: ' + PHONE + '.'; btn.disabled = false; });
    });
    return f;
  }

  function focusInput() { var t = root.querySelector('textarea[data-in=p]'); if (t && window.innerWidth > 600) t.focus(); }

  function setTitle() {
    var tt = root.querySelector('.gmc-tt'), av = root.querySelector('.gmc-title .gmc-ava');
    if (tt) tt.textContent = state.live ? 'Менеджер ' + NAME : 'Помощник ' + NAME;
    if (av) av.innerHTML = state.live ? I.person : I.spark;
    root.querySelectorAll('textarea[data-in]').forEach(function (t) { t.placeholder = view === 'ticket' ? 'Ответ по обращению' : (state.live ? 'Сообщение менеджеру' : 'Здравствуйте! Чем помочь?'); });
  }

  /* перейти к менеджеру: диалог уже есть — сразу в чат, нет — форма контакта */
  function toManager(seed) {
    open();
    if (!LIVE.live) { bot([{p: 'Напишите вопрос и оставьте контакты — менеджер ответит здесь или по контактам.'}, {form: 'question', message: seed || ''}]); return; }
    if (view !== 'main') show('main');
    if (hasLv()) {
      if (!state.live) { state.live = true; state.msgs.push({who: 'sys', ts: Date.now(), text: 'Вы на связи с менеджером ' + NAME + '.'}); save(); setTitle(); renderAll(); }
      if (seed) sendLive(seed); else focusInput();
      schedulePoll(500);
      return;
    }
    if (ME.auth) { // клиент кабинета: без анкеты, контакт — из учётной записи
      post({act: 'start', kind: 'chat', company: CO, page: location.pathname, history: transcript()}).then(function (j) {
        if (!j || !j.ok) { bot([{p: (j && j.error) || ('Не получилось подключить менеджера. Позвоните: ' + PHONE + '.')}]); return; }
        lv = {t: j.token, id: j.id, a: 0}; lset(lv); state.live = true; setTitle();
        state.msgs.push({who: 'sys', ts: Date.now(), text: 'Вы на связи с менеджером ' + NAME + '. Ответ придёт сюда' + (j.online ? '' : '') + '.'});
        save(); renderAll();
        if (seed) sendLive(seed); else focusInput();
        schedulePoll(1500);
      });
      return;
    }
    bot([{p: 'Менеджер ответит здесь же, в этом окне.' + (LIVE.online ? '' : '') + ' Оставьте телефон или e-mail — чтобы ответ не потерялся.'}, {live: seed || ''}]);
  }

  function sendLive(text) {
    text = String(text || '').trim().slice(0, 2000);
    if (!text || !hasLv()) return;
    var m = {who: 'me', ts: Date.now(), text: text, st: 'sending'};
    state.msgs.push(m); save(); renderAll();
    var pp = lvParams(); pp.act = 'send'; pp.text = text;
    post(pp).then(function (j) {
      if (j && j.ok) { m.st = ''; m.sid = j.id; }
      else { m.st = 'err'; if (j && j.error === 'gone') endLive('Чат завершён. Чтобы написать снова, нажмите «Написать менеджеру» в меню.'); }
      save(); renderAll(); schedulePoll(1500);
    }).catch(function () { m.st = 'err'; save(); renderAll(); });
  }

  function endLive(text) {
    lv = null; lset(null); state.live = false;
    if (text) state.msgs.push({who: 'sys', ts: Date.now(), text: text});
    save(); setTitle(); renderAll();
  }

  function badge() {
    var b = root.querySelector('.gmc-badge');
    if (!b) return;
    var n = unread + tUnread;
    b.hidden = !n; b.textContent = n > 9 ? '9+' : String(n);
    root.querySelector('.gmc-launch').setAttribute('aria-label', n ? 'Новый ответ менеджера: ' + n : 'Открыть помощника ' + NAME);
    var tc = root.querySelector('.gmc-tcount'); if (tc) { tc.hidden = !tUnread; tc.textContent = String(tUnread); }
  }

  function poll() {
    if (!hasLv() || polling) return schedulePoll();
    polling = true;
    // новый визит (переписка этой вкладки пуста) — загрузить весь диалог с начала
    var restore = !state.msgs.length;
    var seenNow = root.classList.contains('is-open') && view === 'main' && !document.hidden ? (lv.a || 0) : 0;
    fetch(LIVE_URL + '?act=poll&' + lvQuery() + '&after=' + (restore ? 0 : (lv.a || 0)) + '&seen=' + seenNow, {credentials: 'same-origin'})
      .then(function (r) { return r.json().catch(function () { return {}; }); })
      .then(function (j) {
        polling = false;
        if (j && j.error === 'gone') { endLive(''); return; }
        if (!j || !j.ok) return schedulePoll();
        var fresh = 0;
        (j.msgs || []).forEach(function (x) {
          lv.a = Math.max(lv.a || 0, x.id);
          if (x.dir === 'out') { state.msgs.push({who: 'mgr', ts: x.ts, name: x.author, text: x.text, rid: x.id}); fresh++; }
          else if (x.dir === 'sys' && !restore && /завершил/.test(x.text)) state.msgs.push({who: 'sys', ts: x.ts, text: x.text});
          else if (x.dir === 'in' && restore) state.msgs.push({who: 'me', ts: x.ts, text: x.text, sid: x.id});
        });
        lset(lv);
        if (restore && (j.msgs || []).length) {
          state.msgs.unshift({who: 'sys', ts: Date.now(), text: 'Ваша переписка с менеджером ' + NAME + '.'});
          if (j.status === 'open') { state.live = true; setTitle(); }
        }
        if (j.status === 'closed' && state.live) { state.live = false; setTitle(); state.msgs.push({who: 'sys', ts: Date.now(), text: 'Чат завершён. Если остались вопросы — напишите снова, менеджер ответит.'}); }
        if ((j.msgs || []).length) { save(); if (logEl && view === 'main') renderAll(); }
        if (fresh && !restore && (!root.classList.contains('is-open') || view !== 'main')) { unread += fresh; badge(); }
        schedulePoll();
      })
      .catch(function () { polling = false; schedulePoll(); });
  }

  function schedulePoll(ms) {
    clearTimeout(pollTimer);
    if (!hasLv()) return;
    var openNow = root.classList.contains('is-open') && !document.hidden;
    pollTimer = setTimeout(poll, ms != null ? ms : (openNow ? 4000 : 20000));
  }

  /* ---------- обращения клиента кабинета ---------- */
  var ST_CLS = {new: 'is-new', in_progress: 'is-work', waiting: 'is-wait', resolved: 'is-done'};
  function fmtDate(ts) { var d = new Date(ts), n = new Date(); return d.toDateString() === n.toDateString() ? time(ts) : ('0' + d.getDate()).slice(-2) + '.' + ('0' + (d.getMonth() + 1)).slice(-2); }
  function setTabs() {
    var t = root.querySelector('.gmc-tabs'); if (!t) return;
    t.hidden = !(ME.auth && LIVE.live);
    setTitle();
    t.querySelectorAll('[data-tab]').forEach(function (b) { var on = b.getAttribute('data-tab') === (view === 'main' ? 'main' : 'tickets'); b.classList.toggle('is-on', on); b.setAttribute('aria-selected', on ? 'true' : 'false'); });
    root.setAttribute('data-view', view);
  }
  function show(v, arg) {
    clearTimeout(tkTimer);
    if (v !== 'ticket') tk = null;
    view = v; setTabs();
    if (v === 'main') { renderAll(); if (state.msgs.length === 0) greet(); unread = 0; badge(); return; }
    if (v === 'tickets') return renderTickets();
    if (v === 'new') return renderNew(arg || null);
  }
  function coSelect() {
    if (ME.companies.length < 2) return null;
    var sel = el('select', 'gmc-co'); sel.setAttribute('aria-label', 'Организация');
    ME.companies.forEach(function (c) { var o = el('option', '', esc(c.name)); o.value = c.id; if (c.id === CO) o.selected = true; sel.appendChild(o); });
    return sel;
  }
  function loadTickets() {
    return fetch(LIVE_URL + '?act=list&company=' + CO, {credentials: 'same-origin'}).then(function (r) { return r.json(); })
      .then(function (j) { var l = (j && j.tickets) || []; tUnread = l.reduce(function (a, t) { return a + (t.unread || 0); }, 0); badge(); return l; })
      .catch(function () { return []; });
  }
  function ticketRow(t, onOpen) {
    var b = el('button', 'gmc-tk' + (t.unread ? ' is-unread' : '')); b.type = 'button';
    b.innerHTML = '<span class="gmc-tk__top"><span class="gmc-tk__n">№' + t.id + '</span><span class="gmc-st ' + (ST_CLS[t.status] || '') + '">' + esc(t.statusLabel) + '</span><span class="gmc-tk__d">' + fmtDate(t.updated) + '</span></span>'
      + '<span class="gmc-tk__t">' + esc(t.title || 'Обращение') + '</span>'
      + (t.ctx ? '<span class="gmc-tk__c">' + esc(t.ctx.title) + '</span>' : '')
      + (t.last ? '<span class="gmc-tk__l">' + (t.last.dir === 'out' ? esc(t.last.author || 'Менеджер') + ': ' : '') + esc(t.last.text) + '</span>' : '');
    b.addEventListener('click', function () { onOpen(t); });
    return b;
  }
  function renderTickets(filterCtx) {
    logEl.innerHTML = '';
    var top = el('div', 'gmc-tkbar');
    var sel = coSelect();
    if (sel) { sel.addEventListener('change', function () { coSave(+sel.value); renderTickets(filterCtx); }); top.appendChild(sel); }
    var nb = el('button', 'gmc-btn gmc-btn--sm', 'Новое обращение'); nb.type = 'button';
    nb.addEventListener('click', function () { show('new', filterCtx || null); });
    top.appendChild(nb);
    logEl.appendChild(top);
    var box = el('div', 'gmc-tklist', '<p class="gmc-muted">Загрузка…</p>'); logEl.appendChild(box);
    loadTickets().then(function (l) {
      if (filterCtx) l = l.filter(function (t) { return t.ctx && t.ctx.type === filterCtx.type && String(t.ctx.id) === String(filterCtx.id) && t.status !== 'resolved'; });
      box.innerHTML = '';
      if (filterCtx) box.appendChild(el('p', 'gmc-muted', 'Открытые обращения: ' + esc(filterCtx.title)));
      if (!l.length) box.appendChild(el('p', 'gmc-muted', filterCtx ? 'Открытых обращений нет.' : 'Обращений пока нет. Напишите вопрос — менеджер ответит здесь же, а уведомление придёт на почту.'));
      l.forEach(function (t) { box.appendChild(ticketRow(t, function () { openTicket(t.id); })); });
    });
  }
  function renderNew(ctx) {
    view = 'new'; setTabs();
    logEl.innerHTML = '';
    var back = el('button', 'gmc-back', '← Все обращения'); back.type = 'button'; back.addEventListener('click', function () { show('tickets'); });
    logEl.appendChild(back);
    var f = el('form', 'gmc-form gmc-newtk'); f.noValidate = true;
    f.innerHTML = '<h3>Новое обращение</h3>' + (ctx ? '<p class="gmc-tk__c">' + esc(ctx.title) + '</p>' : '') +
      '<label>Опишите вопрос<textarea name="text" rows="5" maxlength="2000" placeholder="Что произошло и с чем нужна помощь?"></textarea></label>' +
      '<div class="gmc-err" role="alert"></div><button type="submit" class="gmc-btn">Создать обращение</button>';
    var sel = coSelect();
    if (sel) { var lab = el('label', '', 'Организация'); lab.appendChild(sel); f.insertBefore(lab, f.querySelector('label')); sel.addEventListener('change', function () { coSave(+sel.value); }); }
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      var t = f.querySelector('textarea').value.trim(), err = f.querySelector('.gmc-err'), btn = f.querySelector('.gmc-btn');
      if (t.length < 10) { err.textContent = 'Опишите вопрос подробнее — хотя бы 10 символов.'; return; }
      btn.disabled = true; err.textContent = '';
      post({act: 'start', kind: 'ticket', company: CO, page: location.pathname, ctx_type: ctx ? ctx.type : '', ctx_id: ctx ? ctx.id : '', ctx_title: ctx ? ctx.title : ''})
        .then(function (j) {
          if (!j || !j.ok) throw new Error((j && j.error) || '');
          return post({act: 'send', id: j.id, text: t}).then(function () { openTicket(j.id); });
        })
        .catch(function (x) { err.textContent = (x && x.message) || ('Не получилось создать обращение. Позвоните: ' + PHONE + '.'); btn.disabled = false; });
    });
    logEl.appendChild(f);
    setTimeout(function () { var ta = f.querySelector('textarea'); if (ta && window.innerWidth > 600) ta.focus(); }, 60);
  }
  function srvMsg(x) {
    if (x.dir === 'sys') return el('div', 'gmc-sys', esc(x.text));
    if (x.dir === 'out') {
      var w = el('div', 'gmc-msg gmc-bot gmc-mgr'); w.appendChild(el('span', 'gmc-ava', I.person));
      w.appendChild(el('div', 'gmc-meta', esc(x.author || 'Менеджер') + ' ' + time(x.ts)));
      var b = el('div', 'gmc-body'); var p = el('p', 'gmc-pre'); p.textContent = x.text; b.appendChild(p); w.appendChild(b); return w;
    }
    var m = el('div', 'gmc-msg gmc-me');
    m.appendChild(el('div', 'gmc-meta', (x.author && x.author !== ME.name ? esc(x.author) : 'Вы') + ' ' + time(x.ts)));
    var bb = el('div', 'gmc-bub'); bb.textContent = x.text; m.appendChild(bb);
    if (x.st === 'sending') m.appendChild(el('div', 'gmc-st', 'Отправляется…'));
    if (x.st === 'err') m.appendChild(el('div', 'gmc-st is-err', 'Не отправлено — проверьте связь и напишите ещё раз.'));
    return m;
  }
  function renderTicket() {
    if (view !== 'ticket' || !tk) return;
    logEl.innerHTML = '';
    var c = tk.card || {};
    var hd = el('div', 'gmc-tkhead');
    var back = el('button', 'gmc-back', '← Все обращения'); back.type = 'button'; back.addEventListener('click', function () { show('tickets'); });
    hd.appendChild(back);
    hd.appendChild(el('div', 'gmc-tkhead__t', 'Обращение №' + tk.id + (c.statusLabel ? ' <span class="gmc-st ' + (ST_CLS[c.status] || '') + '">' + esc(c.statusLabel) + '</span>' : '')));
    if (c.title) hd.appendChild(el('div', 'gmc-tkhead__s', esc(c.title)));
    if (c.ctx) hd.appendChild(el('div', 'gmc-tk__c', esc(c.ctx.title)));
    logEl.appendChild(hd);
    tk.msgs.forEach(function (x) { logEl.appendChild(srvMsg(x)); });
    if (c.status === 'resolved') logEl.appendChild(el('p', 'gmc-sys', 'Обращение решено. Если вопрос остался — напишите, и оно откроется снова.'));
    logEl.scrollTop = logEl.scrollHeight;
  }
  function openTicket(id) {
    open();
    clearTimeout(tkTimer);
    view = 'ticket'; setTabs();
    tk = {id: id, a: 0, msgs: [], card: null};
    logEl.innerHTML = '<p class="gmc-muted" style="padding:16px">Загрузка…</p>';
    pollTicket(true);
  }
  function pollTicket(first) {
    if (view !== 'ticket' || !tk) return;
    var cur = tk;
    var seen = root.classList.contains('is-open') && !document.hidden ? cur.a : 0;
    fetch(LIVE_URL + '?act=' + (first ? 'open' : 'poll') + '&id=' + cur.id + '&after=' + cur.a + '&seen=' + seen, {credentials: 'same-origin'})
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (tk !== cur) return;
        if (!j || !j.ok) { logEl.innerHTML = '<p class="gmc-muted" style="padding:16px">Обращение не найдено.</p>'; return; }
        var changed = first || (j.msgs || []).length || !cur.card || cur.card.status !== j.card.status;
        cur.card = j.card;
        (j.msgs || []).forEach(function (x) { cur.a = Math.max(cur.a, x.id); cur.msgs = cur.msgs.filter(function (y) { return !(y.tmp && x.dir === 'in' && y.text === x.text); }); cur.msgs.push(x); });
        if (changed) renderTicket();
        if (first) loadTickets();
      })
      .catch(function () {})
      .then(function () { clearTimeout(tkTimer); if (tk === cur) tkTimer = setTimeout(function () { pollTicket(false); }, root.classList.contains('is-open') && !document.hidden ? 4000 : 20000); });
  }
  function sendTicket(text) {
    text = String(text || '').trim().slice(0, 2000);
    if (!text || !tk) return;
    var cur = tk, m = {dir: 'in', author: ME.name, text: text, ts: Date.now(), tmp: true, st: 'sending'};
    cur.msgs.push(m); renderTicket();
    post({act: 'send', id: cur.id, text: text}).then(function (j) {
      if (j && j.ok) { m.st = ''; } else m.st = 'err';
      renderTicket(); clearTimeout(tkTimer); tkTimer = setTimeout(function () { pollTicket(false); }, 800);
    }).catch(function () { m.st = 'err'; renderTicket(); });
  }
  /* обращение по объекту: открытых нет — форма; одно — сразу оно; несколько — выбор */
  function ticketFor(ctx) {
    open();
    if (!ME.auth || !LIVE.live) { toManager(ctx && ctx.title ? 'Вопрос: ' + ctx.title : ''); return; }
    loadTickets().then(function (l) {
      var mine = l.filter(function (t) { return t.ctx && ctx && t.ctx.type === ctx.type && String(t.ctx.id) === String(ctx.id) && t.status !== 'resolved'; });
      if (!mine.length) { pendingCtx = ctx; show('new', ctx); }
      else if (mine.length === 1) openTicket(mine[0].id);
      else { view = 'tickets'; setTabs(); renderTickets(ctx); }
    });
  }
  function refreshList() {
    clearTimeout(listTimer);
    if (!(ME.auth && LIVE.live)) return;
    if (!document.hidden) loadTickets();
    listTimer = setTimeout(refreshList, 30000);
  }

  function transcript() {
    return state.msgs.map(function (m) {
      if (m.who === 'me') return 'Посетитель: ' + m.text;
      if (m.who === 'mgr') return 'Менеджер: ' + m.text;
      if (m.who === 'sys') return '';
      return 'Помощник: ' + (m.blocks || []).map(function (b) { return (b.p || '').replace(/<[^>]+>/g, '') + (b.list ? ' [' + b.list.map(function (i) { return i.t; }).join('; ') + ']' : ''); }).join(' ').trim();
    }).filter(Boolean).join('\n').slice(-3500);
  }

  function renderAll() {
    if (view !== 'main') return;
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
    if (view === 'ticket' && tk) { sendTicket(text); return; }
    if (view !== 'main') show('main');
    if (state.live && hasLv()) { sendLive(text); return; }
    state.msgs.push({who: 'me', ts: Date.now(), text: text.slice(0, 1000)});
    save(); renderAll();
    busy = true;
    var typing = el('div', 'gmc-msg gmc-bot'); typing.appendChild(el('span', 'gmc-ava', I.spark));
    typing.appendChild(el('div', 'gmc-meta', NAME)); typing.appendChild(el('div', 'gmc-body', '<span class="gmc-dots"><i></i><i></i><i></i></span>'));
    logEl.appendChild(typing); logEl.scrollTop = logEl.scrollHeight;
    getData().then(function () {
      setTimeout(function () {
        busy = false; typing.remove();
        var a = answer(text), lb = a.filter(function (b) { return b.live != null; })[0];
        if (lb && (hasLv() || ME.auth)) { toManager(lb.live); return; } // диалог есть или клиент кабинета — сразу к менеджеру
        bot(a);
      }, 650);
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
    if (mode === 'open' && view === 'main') { unread = 0; badge(); }
    schedulePoll(mode === 'open' ? 300 : null);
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

  /* ссылки из писем: ?gmchat=<номер> (клиент кабинета) или ?gmchat=<номер>.<подпись> (гость) */
  function deepLink() {
    var k = '';
    try { k = new URLSearchParams(location.search).get('gmchat') || ''; } catch (e) {}
    if (!k) return;
    try { var u = new URL(location.href); u.searchParams.delete('gmchat'); history.replaceState(null, '', u.pathname + u.search + u.hash); } catch (e) {}
    if (/^\d+\.[0-9a-f]{32}$/.test(k)) {
      post({act: 'resume', k: k}).then(function (j) {
        if (!j || !j.ok) { open(); bot([{p: (j && j.error) || 'Ссылка устарела. Напишите нам снова — менеджер ответит.'}]); return; }
        lv = {t: j.token, id: j.id, a: 0}; lset(lv); state = {msgs: [], live: true}; save(); open(); setTitle(); poll();
      });
    } else if (/^\d+$/.test(k) && ME.auth) {
      fetch(LIVE_URL + '?act=open&id=' + k, {credentials: 'same-origin'}).then(function (r) { return r.json(); }).then(function (j) {
        if (!j || !j.ok) return;
        if (j.card.kind === 'ticket') openTicket(+k);
        else { lv = {id: +k, a: 0}; lset(lv); state = {msgs: [], live: true}; save(); open(); setTitle(); poll(); }
      });
    }
  }

  /* личный кабинет: старый чат из макета убираем, его кнопки ведут в этот чат.
     Кабинет открыт в рамке /personal/cabinet.php (#gm-cab-frame) — перехват ставится и в неё, при каждой её загрузке. */
  function cabinet() {
    if (!/^\/personal\//.test(location.pathname)) return;
    hookDoc(window, document);
    var fr = document.getElementById('gm-cab-frame');
    if (fr) {
      var h = function () { try { hookDoc(fr.contentWindow, fr.contentDocument); } catch (e) {} };
      fr.addEventListener('load', h);
      h();
    }
  }
  function hookDoc(w, d) {
    if (!w || !d || !d.body || d.__gmChatHooked) return;
    d.__gmChatHooked = true;
    var st = d.createElement('style');
    st.textContent = '#full-chat-host,.fc-launcher,.fc-overlay{display:none!important}body.fc-enabled .demo-footer{padding-bottom:0}'
      + '.gm-tk-head{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;flex-wrap:wrap;margin-bottom:12px}'
      + '.gm-tk-new{height:48px;padding:0 20px;border:0;border-radius:4px;background:#0F62FE;color:#fff;font:inherit;font-size:16px;cursor:pointer}.gm-tk-new:hover{background:#0353E9}'
      + '.gm-tk-list{display:flex;flex-direction:column;gap:8px}'
      + '.gm-tk-list .gmc-tk{display:flex;flex-direction:column;gap:4px;width:100%;text-align:left;border:1px solid #E0E0E0;border-radius:8px;background:#fff;padding:12px 16px;font:inherit;cursor:pointer;color:inherit}'
      + '.gm-tk-list .gmc-tk:hover{background:#F4F4F4}.gm-tk-list .gmc-tk.is-unread{border-left:3px solid #0F62FE}'
      + '.gm-tk-list .gmc-tk__top{display:flex;gap:8px;align-items:center;font-size:13px;color:#525252}.gm-tk-list .gmc-tk__d{margin-left:auto}'
      + '.gm-tk-list .gmc-tk__t{font-size:16px;font-weight:600}.gm-tk-list .gmc-tk__c{font-size:13px;color:#0F62FE}.gm-tk-list .gmc-tk__l{font-size:14px;color:#525252}'
      + '.gm-tk-list .gmc-st{display:inline-block;padding:1px 8px;border-radius:10px;font-size:12px;background:#E0E0E0}'
      + '.gm-tk-list .gmc-st.is-new{background:#D0E2FF;color:#002D9C}.gm-tk-list .gmc-st.is-work{background:#E8DAFF;color:#491D8B}'
      + '.gm-tk-list .gmc-st.is-wait{background:#FCF4D6;color:#8E6A00}.gm-tk-list .gmc-st.is-done{background:#DEFBE6;color:#0E6027}';
    (d.head || d.body).appendChild(st);
    var api = Object.freeze({open: function () { toManager(''); }, close: function () { setMode(''); }, reset: function () {}});
    try { w.GoMarkChat = api; } catch (e) {}
    setTimeout(function () { try { w.GoMarkChat = api; } catch (e) {} }, 1500);
    // кнопки кабинета, которые открывали демо-чат
    w.addEventListener('click', function (e) {
      var b = e.target.closest && e.target.closest('[data-action]');
      if (!b || root.contains(b)) return;
      var a = b.getAttribute('data-action');
      if (a === 'order-question') {
        e.preventDefault(); e.stopPropagation();
        var id = b.getAttribute('data-id') || '';
        ticketFor({type: 'order', id: id, title: 'Заказ №' + id});
      } else if (['help', 'client-help', 'account-help', 'wb-client-help', 'so-help'].indexOf(a) !== -1) {
        e.preventDefault(); e.stopPropagation();
        if (ME.auth && LIVE.live) { open(); show('tickets'); } else toManager('');
      }
    }, true);
    // раздел «Обращения»: вместо демо-формы — настоящие обращения
    function fixSupport() {
      var f = d.getElementById('support-form') || d.getElementById('xp-help');
      if (!f) return;
      var card = f.closest('.support-card') || f.parentNode;
      if (!card || card.getAttribute('data-gm') === '1') return;
      card.setAttribute('data-gm', '1');
      card.innerHTML = '<div class="gm-tk-head"><p class="muted" style="margin:0;max-width:520px">Вопросы менеджеру GoMark по заказам, услугам и документам. Ответ придёт в окно чата, а если вы не на сайте — на почту.</p>'
        + '<button type="button" class="gm-tk-new">Новое обращение</button></div><div class="gm-tk-list"><p class="muted">Загрузка…</p></div>';
      card.querySelector('.gm-tk-new').addEventListener('click', function () { if (ME.auth && LIVE.live) { open(); show('new'); } else toManager(''); });
      var box = card.querySelector('.gm-tk-list');
      if (!(ME.auth && LIVE.live)) { box.innerHTML = '<p class="muted">Напишите менеджеру в окне чата — кнопка внизу справа.</p>'; return; }
      loadTickets().then(function (l) {
        box.innerHTML = l.length ? '' : '<p class="muted">Обращений пока нет.</p>';
        l.forEach(function (t) { box.appendChild(ticketRow(t, function () { openTicket(t.id); })); });
      });
    }
    fixSupport();
    new w.MutationObserver(function () { fixSupport(); }).observe(d.body, {childList: true, subtree: true});
  }

  window.gmChat = {
    open: function () { open(); },
    manager: function (seed) { toManager(seed || ''); },
    tickets: function () { open(); show('tickets'); },
    ticket: function (ctx) { ticketFor(ctx || null); },
    openTicket: function (id) { openTicket(+id); }
  };

  window.__gmFabAnswer = function (t) { return getData().then(function () { return answer(t); }); }; // для проверки

  function ready(fn) { if (document.readyState !== 'loading') fn(); else document.addEventListener('DOMContentLoaded', fn); }
  ready(function () {
    document.body.appendChild(root);
    logEl = root.querySelector('.gmc-log');
    tipsEl = root.querySelector('.gmc-tips');
    var menu = root.querySelector('.gmc-menu');

    // значок сообщения и звёздочка открывают одно и то же окно помощника
    function launch() {
      if (state.msgs.length) { open(); return; }
      setMode('bar'); chipsInto(root.querySelector('.gmc-bar .gmc-chips'), true);
    }
    root.querySelector('.gmc-launch').addEventListener('click', launch);

    root.addEventListener('click', function (e) {
      var a = e.target.closest('[data-act]'); if (!a) { if (!e.target.closest('.gmc-menu')) menu.classList.remove('is-on'); return; }
      var act = a.getAttribute('data-act');
      if (act === 'menu') { menu.classList.toggle('is-on'); return; }
      menu.classList.remove('is-on');
      if (act === 'min') setMode('');
      if (act === 'restart') {
        if (state.live && hasLv()) { var cp = lvParams(); cp.act = 'close'; post(cp); }
        if (state.live) { lv = null; lset(null); }
        state = {msgs: []}; save(); setTitle(); renderAll(); greet();
      }
      if (act === 'callback') { open(); bot([{p: 'Оставьте имя и телефон — менеджер перезвонит.'}, {form: 'callback'}]); }
      if (act === 'question') toManager('');
      if (act === 'talk') launch();
      if (act === 'tickets') show('tickets');
      if (act === 'newticket') show('new', pendingCtx);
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

    setTitle();
    root.querySelector('.gmc-tabs').addEventListener('click', function (e) {
      var b = e.target.closest('[data-tab]'); if (!b) return;
      show(b.getAttribute('data-tab') === 'main' ? 'main' : 'tickets');
    });
    fetch(LIVE_URL + '?act=state', {credentials: 'same-origin'}).then(function (r) { return r.json(); })
      .then(function (j) {
        LIVE.live = !!(j && j.live); LIVE.online = !!(j && j.online);
        ME = (j && j.me) || ME; CO = coLoad();
        if (LIVE.live && ME.auth && j.chat && !hasLv()) { lv = {id: j.chat.id, a: 0}; lset(lv); schedulePoll(500); }
        setTabs(); refreshList(); deepLink(); cabinet();
      }).catch(function () {});
    if (hasLv()) schedulePoll(800);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) schedulePoll(300); });

    // подсказки над кнопкой — через 6 с, один раз за визит
    if (!flag(TIPS_KEY) && !state.msgs.length) setTimeout(function () { if (!state.mode) chipsInto(tipsEl, true); }, 6000);
    getData();
  });
})();
