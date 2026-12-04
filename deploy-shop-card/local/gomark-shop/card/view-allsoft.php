<?php
/* GOMARK SHOP: шаблон 3 — раскладка и стиль страницы лицензии «как Allsoft»:
   белая карточка на сером фоне; слева галерея 200×200 с лентой миниатюр, по центру метки, заголовок, якоря и начало описания,
   справа серый блок цены с зелёной кнопкой «Выбрать лицензию»; ниже «Варианты покупки» строками (артикул, поставка, количество, цена, «В корзину»),
   «Описание» с «Развернуть», «Характеристики», «Отзывы»; при прокрутке — верхняя полоса с кнопкой. Тексты, логотип и фото — GoMark. */
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
$G = &$arResult['GM'];
require_once __DIR__ . '/parts.php';
require __DIR__ . '/lic-rows.php';
$photos = gmcPhotos($G);
$o = $G['offers'][$G['def']] ?? ['price' => 0, 'base' => 0, 'avail' => false, 'id' => 0];
$rt = $G['rating'] ?? ['value' => 0, 'count' => 0];
$rows = $gmcLic['rows'];
$maxBase = 0; $minRow = null;
foreach ($rows as $r) {
    if ($r['price'] > 0 && ($minRow === null || $r['price'] < $minRow['price'])) { $minRow = $r; }
}
$save = ($minRow && $minRow['base'] > $minRow['price']) ? $minRow['base'] - $minRow['price'] : 0;
$disc = ($minRow && $save > 0) ? (int)round($save / $minRow['base'] * 100) : 0;
$showRows = 4;
$restMin = 0; $restMax = 0;
foreach (array_slice($rows, $showRows) as $r) {
    if ($r['price'] > 0) { $restMin = $restMin ? min($restMin, $r['price']) : $r['price']; $restMax = max($restMax, $r['price']); }
}
$stars = static function ($v) {
    $f = $v > 0 ? round($v / 5 * 100) : 100;
    return '<span class="as-stars" aria-hidden="true"><span class="as-stars__on" style="width:' . $f . '%">★★★★★</span>★★★★★</span>';
};
$heart = '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 20s-7-4.4-9.2-8.6C1.3 8.3 3.2 5 6.5 5c2 0 3.3 1.1 4 2.3.4.7 1.6.7 2 0 .7-1.2 2-2.3 4-2.3 3.3 0 5.2 3.3 3.7 6.4C19 15.6 12 20 12 20z"/></svg>';
?>
<div class="gmc gmc--m gmc--as js-popup-block" data-gmc>
    <?= gmcJson($G) ?>
    <?= gmcItemData($G) ?>
    <div class="as-wrap">
        <div class="as-top ym-top">
            <div class="as-left">
                <div class="as-gal">
                    <div class="as-gal__img">
                        <?php if ($photos): ?><img src="<?= gmcE($photos[0]['big']) ?>" alt="<?= gmcE($G['name']) ?>" data-gmc-main><?php else: ?><span class="as-noimg"><?= gmcE(mb_substr($G['name'], 0, 1)) ?></span><?php endif; ?>
                    </div>
                    <?php if (count($photos) > 1): ?>
                        <div class="as-car">
                            <button type="button" class="as-car__arr" data-as-car="-1" aria-label="Назад">‹</button>
                            <div class="as-car__list" data-as-car-list>
                                <?php foreach ($photos as $i => $p): ?>
                                    <button type="button" class="as-car__it<?= $i === 0 ? ' is-on' : '' ?>" data-gmc-thumb="<?= gmcE($p['big']) ?>"><img src="<?= gmcE($p['thumb']) ?>" alt="" loading="lazy"></button>
                                <?php endforeach; ?>
                            </div>
                            <button type="button" class="as-car__arr" data-as-car="1" aria-label="Дальше">›</button>
                        </div>
                    <?php endif; ?>
                </div>
                <?php if ($G['brand'] || $G['section']): ?>
                    <div class="as-prop">
                        <div class="as-prop__t"><?= $G['brand'] ? 'Все товары производителя:' : 'Все товары раздела:' ?></div>
                        <?php if ($G['brand']): ?>
                            <a class="as-prop__d" href="<?= SITE_DIR ?>search/?q=<?= urlencode($G['brand']) ?>"><?= gmcE($G['brand']) ?></a>
                        <?php else: ?>
                            <a class="as-prop__d" href="<?= gmcE($G['section']['url']) ?>"><?= gmcE($G['section']['name']) ?></a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                <ul class="as-awards">
                    <li><i>✓</i><span>Электронная поставка на e-mail</span></li>
                    <li><i>✓</i><span>Счёт и закрывающие документы</span></li>
                </ul>
            </div>

            <div class="as-center">
                <div class="as-tags">
                    <span class="as-tag as-tag--lime">Электронная поставка</span>
                    <?php if ($G['section']): ?><a class="as-tag as-tag--amber" href="<?= gmcE($G['section']['url']) ?>"><?= gmcE($G['section']['name']) ?></a><?php endif; ?>
                </div>
                <div class="as-title">
                    <h1 class="as-h1"><?= gmcE($G['name']) ?></h1>
                    <?php if (!empty($G['forms']['question'])): ?>
                        <span class="as-expert"><span class="as-expert__ava">G</span><?= gmcFormBtn($G, 'Написать менеджеру', 'as-link') ?></span>
                    <?php endif; ?>
                </div>
                <div class="as-anch">
                    <?php if ($G['desc']): ?><a href="#as-desc" data-as-go>Описание</a><?php endif; ?>
                    <a href="#gmc-lic" data-lic-go>Варианты покупки</a>
                    <a href="#gmc-reviews" data-as-go>Отзывы (<span data-as-rvn><?= (int)$rt['count'] ?></span>)</a>
                    <?= $stars($rt['value']) ?>
                </div>
                <div class="as-body">
                    <div class="as-intro">
                        <?php if ($G['short'] !== '' && mb_strtolower(trim($G['short'])) !== mb_strtolower(trim($G['name']))): ?><p><?= gmcE($G['short']) ?></p><?php endif; ?>
                        <?php if ($G['desc']): ?><button type="button" class="as-btn-grey" data-as-go-desc>Перейти к описанию</button><?php endif; ?>
                    </div>
                    <div class="as-price" data-gmc-buy>
                        <?php if ($disc > 0): ?>
                            <div class="as-act"><span class="as-act__ico">акция</span><span class="as-act__t">Скидка <?= $disc ?>%</span></div>
                            <div class="as-pr1"><s><?= gmcMoney($minRow['base']) ?></s><span>Выгода <?= gmcMoney($save) ?></span></div>
                        <?php endif; ?>
                        <div class="as-pr2"><b><?= $gmcLic['min'] > 0 ? 'от ' . gmcMoney($gmcLic['min']) : 'Цена по запросу' ?></b></div>
                        <button type="button" class="as-green as-green--wide" data-lic-go>Выбрать лицензию</button>
                        <div class="as-deliv"><span>Способ поставки:</span><span>На email</span></div>
                    </div>
                </div>
            </div>
        </div>

        <section class="as-sec" id="gmc-lic" data-lic>
            <h2 class="as-h2">Варианты покупки</h2>
            <div class="as-group">
                <div class="as-group__t"><?= gmcE($G['name']) ?></div>
                <div class="as-group__d">Лицензия поставляется в электронном виде на e-mail, указанный в заказе.</div>
                <?php if ($G['props']): ?>
                    <button type="button" class="as-props-link" data-as-props>Характеристики</button>
                    <div class="as-props" data-as-props-box hidden>
                        <?php foreach (array_slice($G['props'], 0, 12) as $p): ?><div><span><?= gmcE($p['n']) ?>:</span> <?= gmcE($p['v']) ?></div><?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <?php foreach ($rows as $k => $r): ?>
                    <div class="as-row<?= $k >= $showRows ? ' is-more' : '' ?>" data-lic-row="<?= (int)$r['id'] ?>"<?= $k >= $showRows ? ' hidden data-as-more' : '' ?>>
                        <div class="as-row__name"><?= gmcE($r['nm']) ?></div>
                        <div class="as-row__line">
                            <div class="as-row__desc">
                                <?php if ($r['art'] !== ''): ?><div>Артикул: <span class="as-art"><?= gmcE($r['art']) ?></span></div><?php endif; ?>
                                <div>цена за копию</div>
                            </div>
                            <div class="as-row__deliv"><div>Поставка:</div><div>на email</div></div>
                            <div class="as-row__price">
                                <?php if ($r['price'] > 0): ?>
                                    <div class="as-qty" data-as-qty>
                                        <button type="button" class="as-qty__m" data-as-q="-1" aria-label="Меньше">−</button>
                                        <input class="as-qty__v" type="text" inputmode="numeric" value="1" data-as-qv aria-label="Количество">
                                        <button type="button" class="as-qty__p" data-as-q="1" aria-label="Больше">+</button>
                                    </div>
                                    <div class="as-row__sum">
                                        <b><?= gmcMoney($r['price']) ?></b>
                                        <?php if ($r['base'] > $r['price']): ?><span><s><?= gmcMoney($r['base']) ?></s> <em>Выгода <?= gmcMoney($r['base'] - $r['price']) ?></em></span><?php endif; ?>
                                        <?php if ($r['auth'] > 0): ?><small>с аккаунтом <?= gmcMoney($r['auth']) ?></small><?php endif; ?>
                                    </div>
                                    <button type="button" class="js-item-action as-fav" data-action="favorite" data-id="<?= (int)$r['id'] ?>" title="В избранное" data-title="В избранное" data-title_added="В избранном" data-notice="1"><?= $heart ?></button>
                                    <button type="button" class="as-green as-row__btn" data-lic-add="<?= (int)$r['id'] ?>">В корзину</button>
                                    <a class="as-green as-row__btn as-row__btn--in" href="<?= SITE_DIR ?>basket/" data-lic-step="<?= (int)$r['id'] ?>" hidden>В корзине <b data-lic-qty>1</b></a>
                                <?php else: ?>
                                    <div class="as-row__sum"><b class="as-ask">Цена по запросу</b></div>
                                    <?= gmcFormBtn($G, 'Запросить', 'as-btn-grey as-row__btn', 'question', 'Подскажите цену: «' . $r['nm'] . '»') ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
                <?php if (count($rows) > $showRows): ?>
                    <button type="button" class="as-more" data-as-showmore>Ещё <?= count($rows) - $showRows ?> <?= gmcPlural(count($rows) - $showRows, 'лицензия', 'лицензии', 'лицензий') ?><?php if ($restMin): ?> <span>от <?= gmcMoney($restMin) ?><?= $restMax > $restMin ? ' до ' . gmcMoney($restMax) : '' ?></span><?php endif; ?></button>
                <?php endif; ?>
            </div>
        </section>

        <?php if ($G['desc']): ?>
            <section class="as-sec" id="as-desc">
                <h2 class="as-h2">Описание</h2>
                <div class="as-desc" data-as-desc><div class="gmc-desc"><?= $G['desc'] ?></div></div>
                <div class="as-expand" data-as-expand-wrap><button type="button" class="as-btn-grey" data-as-expand>Развернуть ↓</button></div>
            </section>
        <?php endif; ?>

        <?php if ($G['props']): ?>
            <section class="as-sec" id="gmc-specs">
                <h2 class="as-h2">Характеристики</h2>
                <dl class="as-specs">
                    <?php foreach ($G['props'] as $p): ?><div><dt><?= gmcE($p['n']) ?></dt><dd><?= gmcE($p['v']) ?></dd></div><?php endforeach; ?>
                </dl>
            </section>
        <?php endif; ?>

        <section class="as-sec" id="gmc-reviews">
            <div class="as-rvh">
                <div class="as-rvh__total">Всего <span data-ym-rv-cnt><?= (int)$rt['count'] ?> <?= gmcPlural((int)$rt['count'], 'отзыв', 'отзыва', 'отзывов') ?></span></div>
                <div class="as-rvh__r">
                    <b data-ym-rv-val><?= $rt['value'] > 0 ? number_format($rt['value'], 1, '.', '') : '—' ?></b>
                    <span class="ym-stars" aria-hidden="true"><span class="ym-stars__on" data-ym-rv-fill style="width:0%">★★★★★</span>★★★★★</span>
                    <?= str_replace('class="as-btn-grey', 'data-ym-write class="as-btn-grey', gmcFormBtn($G, 'Добавить отзыв', 'as-btn-grey', 'feedback')) ?>
                </div>
            </div>
            <div class="ym-rv-slot" data-ym-rv-slot></div>
            <div class="as-rv-empty" data-ym-rv-empty>Отзывов пока нет. Купили лицензию — расскажите, как она работает у вас.</div>
        </section>
    </div>

    <div class="gmc-sticky ym-bar as-bar" data-gmc-sticky>
        <div class="as-bar__in">
            <?php if ($photos): ?><img class="as-bar__img" src="<?= gmcE($photos[0]['thumb']) ?>" alt=""><?php endif; ?>
            <div class="as-bar__t">
                <b><?= gmcE($G['name']) ?></b>
                <span><?php if ($G['desc']): ?><a href="#as-desc" data-as-go>Описание</a><?php endif; ?><a href="#gmc-lic" data-lic-go>Варианты покупки</a><a href="#gmc-reviews" data-as-go>Отзывы (<?= (int)$rt['count'] ?>)</a><?= $stars($rt['value']) ?></span>
            </div>
            <button type="button" class="as-green as-bar__btn" data-lic-go>Выбрать лицензию</button>
        </div>
    </div>
</div>
