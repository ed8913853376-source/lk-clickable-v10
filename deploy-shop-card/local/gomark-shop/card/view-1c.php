<?php
/* GOMARK SHOP: шаблон 4 — «как 1С» (страница решения): шапка с вкладками-якорями,
   справа паспорт продукта и кнопки, в основной колонке «Как приобрести» и прайс-лист редакций с кнопкой «Заказать».
   Варианты — торговые предложения (как в шаблоне 3). */
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
$G = &$arResult['GM'];
require_once __DIR__ . '/parts.php';
require __DIR__ . '/lic-rows.php';
$photos = gmcPhotos($G);
$o = $G['offers'][$G['def']] ?? ['price' => 0, 'base' => 0, 'avail' => false, 'id' => 0];
$passport = array_slice($G['props'], 0, 7);
$rt = $G['rating'] ?? ['value' => 0, 'count' => 0];
?>
<div class="gmc gmc--m gmc--1c js-popup-block" data-gmc>
    <?= gmcJson($G) ?>
    <?= gmcItemData($G) ?>
    <div class="c1-head">
        <div class="c1-head__img">
            <?php if ($photos): ?><img src="<?= gmcE($photos[0]['big']) ?>" alt="<?= gmcE($G['name']) ?>" data-gmc-main><?php else: ?><span class="c1-noimg"><?= gmcE(mb_substr($G['name'], 0, 1)) ?></span><?php endif; ?>
        </div>
        <div class="c1-head__t">
            <?php if ($G['section']): ?><a class="c1-back" href="<?= gmcE($G['section']['url']) ?>">‹ <?= gmcE($G['section']['name']) ?></a><?php endif; ?>
            <h1 class="c1-h1"><?= gmcE($G['name']) ?></h1>
            <?php if ($G['short']): ?><p class="c1-lead"><?= gmcE($G['short']) ?></p><?php endif; ?>
            <nav class="c1-tabs" data-c1-tabs>
                <a href="#c1-buy" class="is-on">Приобретение</a>
                <?php if ($G['desc']): ?><a href="#gmc-specs" data-ym-tab-go="desc">О продукте</a><?php endif; ?>
                <?php if ($G['props']): ?><a href="#gmc-specs" data-ym-tab-go="specs">Характеристики</a><?php endif; ?>
                <a href="#gmc-reviews">Отзывы<?= $rt['count'] ? ' · ' . (int)$rt['count'] : '' ?></a>
            </nav>
        </div>
    </div>

    <div class="c1-grid">
        <div class="c1-main">
            <section class="c1-sec" id="c1-buy">
                <h2 class="c1-h2">Прайс-лист</h2>
                <div class="c1-table" data-lic>
                    <div class="c1-tr c1-tr--h">
                        <span>Наименование</span>
                        <span>Цена, ₽</span>
                        <span></span>
                    </div>
                    <?php foreach ($gmcLic['rows'] as $r): ?>
                        <div class="c1-tr" data-lic-row="<?= (int)$r['id'] ?>">
                            <span class="c1-name"><?= gmcE($G['name']) ?><?= count($gmcLic['rows']) > 1 || $r['label'] !== 'Лицензия' ? '. <b>' . gmcE($r['label']) . '</b>' : '' ?><small>Электронная поставка<?= $r['kind'] ? ' · ' . gmcE($r['kind']) : '' ?></small></span>
                            <span class="c1-price">
                                <?php if ($r['price'] > 0): ?>
                                    <b><?= number_format($r['price'], 0, ',', ' ') ?></b>
                                    <?php if ($r['base'] > $r['price']): ?><s><?= number_format($r['base'], 0, ',', ' ') ?></s><?php endif; ?>
                                    <?php if ($r['auth'] > 0): ?><small>с аккаунтом <?= number_format($r['auth'], 0, ',', ' ') ?></small><?php endif; ?>
                                <?php else: ?>
                                    <span class="c1-ask">по запросу</span>
                                <?php endif; ?>
                            </span>
                            <span class="c1-act">
                                <?php if ($r['price'] > 0): ?>
                                    <button type="button" class="c1-order" data-lic-add="<?= (int)$r['id'] ?>">Заказать</button>
                                    <span class="ym-step c1-step" data-lic-step="<?= (int)$r['id'] ?>" hidden>
                                        <button type="button" class="ym-step__b" data-lic-q="-1" aria-label="Меньше">−</button>
                                        <a class="ym-step__n" href="<?= SITE_DIR ?>basket/"><b data-lic-qty>1</b><small>шт</small></a>
                                        <button type="button" class="ym-step__b" data-lic-q="1" aria-label="Больше">+</button>
                                    </span>
                                <?php else: ?>
                                    <?= gmcFormBtn($G, 'Запросить', 'c1-order c1-order--sec', 'question', 'Подскажите цену: «' . $G['name'] . ' — ' . $r['label'] . '»') ?>
                                <?php endif; ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
                <p class="c1-note">Цены рекомендованные розничные, за одну лицензию. Для юрлиц — оплата по счёту.</p>
            </section>

            <section class="c1-sec">
                <h2 class="c1-h2">Как приобрести электронную поставку</h2>
                <ol class="c1-steps">
                    <li><b>Оформите заказ</b><span>Добавьте нужную редакцию в корзину или оставьте заявку — для юрлиц выставим счёт с реквизитами.</span></li>
                    <li><b>Получите лицензию</b><span>После оплаты регистрационные данные и ссылки на дистрибутив придут на e-mail, указанный в заказе.</span></li>
                    <li><b>Установите и активируйте</b><span>Поможем установить программу, активировать лицензию и настроить работу — удалённо или с выездом в Томске.</span></li>
                </ol>
            </section>

            <?php include __DIR__ . '/part-bottom.php'; ?>
        </div>

        <aside class="c1-side">
            <div class="c1-card">
                <div class="c1-card__price"><small>от</small> <b><?= $gmcLic['min'] > 0 ? gmcMoney($gmcLic['min']) : 'по запросу' ?></b></div>
                <a class="c1-btn c1-btn--pri" href="#c1-buy" data-lic-go>Приобрести</a>
                <?= gmcFormBtn($G, 'Внедрение и настройка', 'c1-btn c1-btn--sec', 'question', 'Интересует внедрение и настройка «' . $G['name'] . '»: ') ?>
                <?= gmcFormBtn($G, 'Задать вопрос', 'c1-btn c1-btn--link', 'question') ?>
            </div>
            <?php if ($passport): ?>
                <div class="c1-card c1-pass">
                    <div class="c1-card__h">О продукте</div>
                    <dl>
                        <?php foreach ($passport as $p): ?>
                            <div><dt><?= gmcE($p['n']) ?></dt><dd><?= gmcE($p['v']) ?></dd></div>
                        <?php endforeach; ?>
                    </dl>
                </div>
            <?php endif; ?>
            <div class="c1-card c1-help">
                <div class="c1-card__h">Сопровождение</div>
                <p>Установка, обновления и консультации по работе программы — специалисты GoMark в Томске.</p>
                <?= gmcFormBtn($G, 'Оставить заявку →', 'c1-help__a', 'question', 'Нужно сопровождение «' . $G['name'] . '»: ') ?>
            </div>
        </aside>
    </div>
</div>
