/* GoMark 14.12.2026 — форма заявки «как на главной» на всех страницах сайта.
   На главной своя такая же форма (#gm-feedback-dialog) — там этот файл ничего не делает.
   На остальных страницах добавляет то же окно и подключает скрипт главной:
   /local/gomark-home/js/feedback-config.js + feedback.js (отправка — /local/gomark-home/ajax/feedback.php,
   штатная веб-форма «Задать вопрос»). Кнопки открытия — любые элементы с data-feedback-topic. */
(() => {
 'use strict';
 if (document.getElementById('gm-feedback-dialog')) return;
 const me = document.currentScript;
 const v = (me && me.dataset.homeV) || '1';
 const close = '<svg aria-hidden="true" width="18" height="18" viewBox="0 0 14 14"><path fill-rule="evenodd" clip-rule="evenodd" d="M.293.293a1 1 0 0 1 1.414 0L7 5.586 12.293.293a1 1 0 1 1 1.414 1.414L8.414 7l5.293 5.293a1 1 0 0 1-1.414 1.414L7 8.414l-5.293 5.293a1 1 0 0 1-1.414-1.414L5.586 7 .293 1.707a1 1 0 0 1 0-1.414Z"/></svg>';
 const arrow = '<svg aria-hidden="true" width="20" height="20" viewBox="0 0 16 16" fill="none"><path d="M10 3L14 8M14 8L10 13M14 8H2" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
 const html =
  '<dialog class="gm-feedback" id="gm-feedback-dialog" aria-labelledby="gm-feedback-title" aria-describedby="gm-feedback-intro">'
  + '<button class="gm-feedback-close" type="button" aria-label="Закрыть форму" data-feedback-close>' + close + '</button>'
  + '<div data-feedback-form-view>'
  + '<h2 id="gm-feedback-title">Обсудим вашу задачу</h2>'
  + '<p class="gm-feedback-intro" id="gm-feedback-intro">Оставьте контакт — свяжемся с вами и поможем с решением.</p>'
  + '<form class="gm-feedback-form" method="post" aria-label="Обратная связь">'
  + '<div class="gm-feedback-field"><label for="gm-feedback-topic">Тема обращения</label><textarea id="gm-feedback-topic" name="topic" rows="1" maxlength="200" readonly></textarea></div>'
  + '<div class="gm-feedback-field"><label for="gm-feedback-contact">Телефон или e-mail</label><input id="gm-feedback-contact" name="contact" type="text" maxlength="254" placeholder="+7 999 123-45-67 или name@example.ru" required aria-describedby="gm-feedback-contact-help"><p class="gm-feedback-help" id="gm-feedback-contact-help">Ответим по указанному телефону или e-mail.</p></div>'
  + '<div class="gm-feedback-field"><label for="gm-feedback-comment">Комментарий</label><textarea id="gm-feedback-comment" name="comment" rows="3" maxlength="4000" placeholder="Расскажите, что нужно сделать"></textarea></div>'
  + '<input type="hidden" name="source_banner"><input type="hidden" name="source_button"><input type="hidden" name="source_page">'
  + '<div class="gm-feedback-trap" aria-hidden="true"><label for="gm-feedback-website">Ваш сайт</label><input id="gm-feedback-website" name="website" type="text" tabindex="-1" autocomplete="off"></div>'
  + '<p class="gm-feedback-error" data-feedback-error role="alert" hidden></p>'
  + '<button class="gm-feedback-submit" type="submit"><span>Отправить</span>' + arrow + '</button>'
  + '</form></div>'
  + '<div class="gm-feedback-result" data-feedback-result hidden><h2 id="gm-feedback-result-title">Заявка отправлена</h2><p>Спасибо! Свяжемся с вами по указанному контакту.</p><button class="gm-feedback-submit" type="button" data-feedback-close>Закрыть</button></div>'
  + '<p class="gm-feedback-status" data-feedback-status role="status" aria-live="polite"></p>'
  + '</dialog>';
 const wrap = document.createElement('div');
 wrap.className = 'gmfb';
 wrap.innerHTML = html;
 document.body.appendChild(wrap);
 const load = src => new Promise((ok, no) => {
  const s = document.createElement('script');
  s.src = src + '?v=' + encodeURIComponent(v);
  s.onload = ok; s.onerror = no;
  document.head.appendChild(s);
 });
 load('/local/gomark-home/js/feedback-config.js').then(() => load('/local/gomark-home/js/feedback.js')).catch(() => {});
})();
