<?php
/* GOMARK SHOP: шаблон 5 — «Конфигуратор» (как страница покупки Huawei):
   слева закреплённая галерея, справа шаги выбора (свойства предложений карточками), блок «Комплект»,
   внизу правой колонки закреплённая сводка: цена, скидка, «В корзину» и «Купить». Ниже — полоса якорей и разделы. */
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
$G = &$arResult['GM'];
require_once __DIR__ . '/parts.php';
$photos = gmcPhotos($G);
$o = $G['offers'][$G['def']] ?? ['price' => 0, 'base' => 0, 'avail' => false, 'id' => 0];
$disc = ($o['base'] > $o['price'] && $o['price'] > 0) ? round($o['base'] - $o['price']) : 0;
$rt = $G['rating'] ?? ['value' => 0, 'count' => 0];
$fill = $rt['value'] > 0 ? round($rt['value'] / 5 * 100) : 0;
/* подписи предложений для варианта без дерева свойств */
$offerNames = [];
if (!$G['tree'] && count($G['offers']) > 1 && \Bitrix\Main\Loader::includeModule('iblock')) {
    $ids = array_map(static function ($x) { return (int)$x['id']; }, $G['offers']);
    $r = CIBlockElement::GetList([], ['ID' => $ids], false, false, ['ID', 'NAME']);
    while ($x = $r->Fetch()) {
        $n = (string)$x['NAME'];
        $offerNames[(int)$x['ID']] = preg_match('/\(([^()]+)\)\s*$/u', $n, $m) ? trim($m[1]) : $n;
    }
}
$isKkt = (bool)preg_match('/касс|ккт|фискальн|регистратор/iu', $G['name'] . ' ' . ($G['section']['name'] ?? ''));
?>
<div class="gmc gmc--m gmc--hw js-popup-block" data-gmc>
    <?= gmcJson($G) ?>
    <?= gmcItemData($G) ?>
    <div class="hw-top">
        <div class="hw-gal">
            <div class="hw-gal__in">
                <div class="hw-gal__main">
                    <?php if ($photos): ?>
                        <img src="<?= gmcE($photos[0]['big']) ?>" alt="<?= gmcE($G['name']) ?>" data-gmc-main>
                    <?php else: ?>
                        <span class="hw-noimg">Фото скоро появится</span>
                    <?php endif; ?>
                </div>
                <?php if (count($photos) > 1): ?>
                    <div class="hw-gal__thumbs">
                        <?php foreach (array_slice($photos, 0, 8) as $i => $p): ?>
                            <button type="button" class="hw-th<?= $i === 0 ? ' is-on' : '' ?>" data-gmc-thumb="<?= gmcE($p['big']) ?>"><img src="<?= gmcE($p['thumb']) ?>" alt="" loading="lazy"></button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="hw-cfg">
            <h1 class="hw-h1"><?= gmcE($G['name']) ?></h1>
            <div class="hw-meta">
                <a href="#gmc-reviews" class="hw-rate"><span class="ym-stars" aria-hidden="true"><span class="ym-stars__on" style="width:<?= $fill ?>%">★★★★★</span>★★★★★</span><?= $rt['value'] > 0 ? '<b>' . number_format($rt['value'], 1, ',', '') . '</b>' : '<span>Нет отзывов</span>' ?></a>
                <?php if ($G['article']): ?><span class="hw-art">Арт. <?= gmcE($G['article']) ?></span><?php endif; ?>
                <?= gmcStock($G) ?>
            </div>
            <?php if ($G['short']): ?><p class="hw-lead"><?= gmcE($G['short']) ?></p><?php endif; ?>

            <div class="hw-promo">
                <?php if ($isKkt): ?>
                    <div>✓ Регистрация в ФНС и подключение к ОФД</div>
                    <div>✓ Настройка обмена с 1С, маркировки и ЕГАИС</div>
                <?php else: ?>
                    <div>✓ Подбор и проверка совместимости</div>
                    <div>✓ Настройка и подключение под ключ</div>
                <?php endif; ?>
                <div>✓ Счёт и закрывающие документы для юрлиц</div>
            </div>

            <?php foreach ($G['tree'] as $code => $t): $cur = $o['pv'][$code] ?? ''; ?>
                <div class="hw-step" data-gmc-prop="<?= gmcE($code) ?>">
                    <div class="hw-step__h"><?= gmcE($t['name']) ?> — <b data-gmc-cur><?= gmcE($cur) ?></b></div>
                    <div class="hw-opts">
                        <?php foreach ($t['values'] as $v): ?>
                            <button type="button" class="hw-opt<?= $v === $cur ? ' is-on' : '' ?>" data-gmc-val="<?= gmcE($v) ?>"><span><?= gmcE($v === 'Без' ? 'Без ' . mb_strtolower($t['name']) : $v) ?></span></button>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <?php if (!$G['tree'] && count($G['offers']) > 1): ?>
                <div class="hw-step">
                    <div class="hw-step__h">Версия</div>
                    <div class="hw-opts hw-opts--col">
                        <?php foreach ($G['offers'] as $i => $of): ?>
                            <button type="button" class="hw-opt hw-opt--row<?= $i === $G['def'] ? ' is-on' : '' ?>" data-hw-offer="<?= (int)$of['id'] ?>">
                                <span><?= gmcE($offerNames[(int)$of['id']] ?? ('Вариант ' . ($i + 1))) ?></span>
                                <b><?= $of['price'] > 0 ? gmcMoney($of['price']) : 'по запросу' ?></b>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="hw-step">
                <div class="hw-step__h">Комплект</div>
                <div class="hw-opts hw-opts--col">
                    <button type="button" class="hw-opt hw-opt--row is-on" data-hw-kit="solo"><span>Только устройство</span><b data-gmc-price><?= $o['price'] > 0 ? gmcMoney($o['price']) : 'по запросу' ?></b></button>
                    <?php if (!empty($G['forms']['question'])): ?>
                        <button type="button" class="hw-opt hw-opt--row animate-load" data-event="jqm" data-param-id="<?= (int)$G['forms']['question'] ?>" data-name="question" data-gm-msg="<?= gmcE('Хочу комплект под ключ с «' . $G['name'] . '»: ' . ($isKkt ? 'фискальный накопитель, ОФД, регистрация и настройка.' : 'подбор, доставка и настройка.')) ?>">
                            <span><?= $isKkt ? 'Касса под ключ: + ФН, ОФД, регистрация и настройка' : 'Под ключ: + подбор, доставка и настройка' ?><small>Рассчитаем стоимость и пришлём предложение</small></span>
                            <b class="hw-kit__ask">Рассчитать</b>
                        </button>
                    <?php endif; ?>
                </div>
            </div>

            <div class="hw-sum" data-gmc-buy>
                <div class="hw-sum__p">
                    <b data-gmc-price><?= $o['price'] > 0 ? gmcMoney($o['price']) : 'Цена по запросу' ?></b>
                    <s data-gmc-old<?= $disc ? '' : ' hidden' ?>><?= gmcMoney($o['base']) ?></s>
                    <em data-hw-save<?= $disc ? '' : ' hidden' ?>>скидка <span data-hw-save-v><?= gmcMoney($disc) ?></span></em>
                </div>
                <div class="hw-sum__btns">
                    <button type="button" class="gmc-btn hw-btn hw-btn--sec" data-gmc-add data-id="<?= (int)$o['id'] ?>">В корзину</button>
                    <button type="button" class="gmc-btn hw-btn hw-btn--pri" data-hw-buy>Купить</button>
                </div>
                <?php if (!$o['avail'] && !empty($G['forms']['question'])): ?>
                    <?= gmcFormBtn($G, 'Узнать о поступлении', 'hw-notify', 'question', 'Сообщите, пожалуйста, о поступлении «' . $G['name'] . '»') ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <nav class="hw-anchors" data-hw-anchors>
        <?php if ($G['desc']): ?><a href="#gmc-specs" data-ym-tab-go="desc">Описание</a><?php endif; ?>
        <?php if ($G['props']): ?><a href="#gmc-specs" data-ym-tab-go="specs">Характеристики</a><?php endif; ?>
        <?php if ($G['files']): ?><a href="#gmc-specs" data-ym-tab-go="docs">Документы</a><?php endif; ?>
        <a href="#gmc-reviews">Отзывы</a>
        <?= gmcFormBtn($G, 'Вопросы и ответы', 'hw-anchors__q', 'question') ?>
    </nav>
    <div class="hw-bottom">
        <?php include __DIR__ . '/part-bottom.php'; ?>
    </div>
</div>
