<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
/**
 * GoMark — футер сайта (14.12.2026), по образцу ibm.com: тёмный, колонки ссылок, контакты.
 * Ссылки — только на рабочие страницы. Поменять ссылки — массив $gmfCols.
 */
/* Форма заявки — та же, что на главной (14.12): окно «Обсудим вашу задачу», /local/gomark-site/feedback/. */
$gmfFbDir = $_SERVER['DOCUMENT_ROOT'] . '/local/gomark-site/feedback/';
$gmfFbHome = $_SERVER['DOCUMENT_ROOT'] . '/local/gomark-home/js/feedback.js';
$gmfFb = is_file($gmfFbDir . 'feedback.js') && is_file($gmfFbDir . 'feedback.css') && is_file($gmfFbHome);
$gmfCols = [
    'Разделы' => [
        ['Магазин', '/shop/'],
        ['Каталог', '/shop/catalog/'],
        ['Облачная 1С', '/cloud/1c/'],
        ['GoMark Cloud', '/cloud/'],
        ['Бренды', '/brands/'],
    ],
    'Услуги' => [
        ['1С: обслуживание и настройка', '/services/1c/'],
        ['ИИ и автоматизация', '/services/ai/'],
        ['Сайты и боты', '/services/dev/'],
        ['Все услуги', '/services/'],
    ],
    'Клиентам' => [
        ['Личный кабинет', '/personal/'],
        ['Контакты', '/contacts/'],
        ['Договор-оферта', '/include/offer_detail.php'],
        ['Обработка персональных данных', '/include/licenses_detail.php'],
    ],
];
$gmfH = static fn($s) => htmlspecialcharsbx((string)$s);
$gmfYear = date('Y');
?>
<footer class="gmf" role="contentinfo">
  <div class="gmf__in">
    <div class="gmf__top">
      <div class="gmf__brand">
        <a class="gmf__logo" href="/" aria-label="GoMark — на главную"><img src="/local/gomark-site/footer/logo-light.png?v=20261214" width="170" height="32" alt="GoMark"></a>
        <p class="gmf__about">IT для бизнеса: онлайн-кассы, 1С, облако, сайты и автоматизация. Работаем удалённо с компаниями из любого города.</p>
        <p class="gmf__partners">Официальный партнёр АТОЛ · Франчайзи 1С</p>
      </div>
      <?php foreach ($gmfCols as $gmfTitle => $gmfLinks): ?>
      <nav class="gmf__col" aria-label="<?= $gmfH($gmfTitle) ?>">
        <h2 class="gmf__h"><?= $gmfH($gmfTitle) ?></h2>
        <ul>
          <?php foreach ($gmfLinks as [$gmfName, $gmfUrl]): ?>
          <li><a href="<?= $gmfH($gmfUrl) ?>"><?= $gmfH($gmfName) ?></a></li>
          <?php endforeach; ?>
        </ul>
      </nav>
      <?php endforeach; ?>
      <div class="gmf__col gmf__contacts">
        <h2 class="gmf__h">Связаться</h2>
        <a class="gmf__phone" href="tel:88003029979">8 800 302-99-79</a>
        <span class="gmf__muted">Пн–Пт, 9:00–18:00 (Томск)</span>
        <a href="mailto:info@gomark.ru">info@gomark.ru</a>
        <a href="https://t.me/GomarkinfoBot" target="_blank" rel="noopener">Telegram: @GomarkinfoBot</a>
        <?php if ($gmfFb): ?>
        <button type="button" class="gmf__btn" aria-haspopup="dialog" aria-controls="gm-feedback-dialog" data-feedback-topic="Обратный звонок" data-feedback-banner="footer" data-feedback-button="Заказать звонок">Заказать звонок</button>
        <?php else: ?>
        <button type="button" class="gmf__btn" data-event="jqm" data-param-id="5" data-name="callback">Заказать звонок</button>
        <?php endif; ?>
      </div>
    </div>
    <div class="gmf__bottom">
      <span>© <?= $gmfYear ?> GoMark · ООО «Профмонтаж»</span>
      <span class="gmf__legal">
        <a href="/include/licenses_detail.php">Конфиденциальность</a>
        <a href="/include/offer_detail.php">Оферта</a>
        <a href="/include/recommendation_technologies.php">Рекомендательные технологии</a>
      </span>
      <a class="gmf__dev" href="https://aspro.ru" target="_blank" rel="noopener nofollow">Работает на Аспро</a>
    </div>
  </div>
</footer>
<?php if ($gmfFb): ?>
<link rel="stylesheet" href="/local/gomark-site/feedback/feedback.css?v=<?= filemtime($gmfFbDir . 'feedback.css') ?>">
<script src="/local/gomark-site/feedback/feedback.js?v=<?= filemtime($gmfFbDir . 'feedback.js') ?>" data-home-v="<?= filemtime($gmfFbHome) ?>" defer></script>
<?php endif; ?>
