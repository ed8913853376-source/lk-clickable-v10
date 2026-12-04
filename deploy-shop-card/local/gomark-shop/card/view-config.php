<?php
/* GOMARK SHOP: шаблон 5 — раскладка и стиль страницы покупки как у consumer.huawei.com (MatePad Air buy):
   левая половина — закреплённая галерея на белом, правая колонка 560: заголовок 36/700, подзаголовок, якоря через «|»,
   серый блок акций, шаги «Модель / Цвет / Версия…» (заголовки 20/500, плитки 72px r16, рамка 1px → активная 2px чёрная, цвет — кружки 30px),
   «Комплект», внизу закреплённая сводка: цена, старая цена, «скидка …», «Сведения +», кнопки «В корзину» (контур) и «Купить» (красная).
   Ниже — полоса якорей и разделы. Тексты, логотип и фото — GoMark. */
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
$G = &$arResult['GM'];
require_once __DIR__ . '/parts.php';
$photos = gmcPhotos($G);
$o = $G['offers'][$G['def']] ?? ['price' => 0, 'base' => 0, 'avail' => false, 'id' => 0];
$save = ($o['base'] > $o['price'] && $o['price'] > 0) ? round($o['base'] - $o['price']) : 0;
$offerNames = [];
if (count($G['offers']) > 1 && \Bitrix\Main\Loader::includeModule('iblock')) {
    $ids = array_map(static function ($x) { return (int)$x['id']; }, $G['offers']);
    $r = CIBlockElement::GetList([], ['ID' => $ids], false, false, ['ID', 'NAME']);
    while ($x = $r->Fetch()) {
        $n = (string)$x['NAME'];
        $offerNames[(int)$x['ID']] = preg_match('/\(([^()]+)\)\s*$/u', $n, $m) ? trim($m[1]) : $n;
    }
}
$isKkt = (bool)preg_match('/касс|ккт|фискальн|регистратор/iu', $G['name'] . ' ' . ($G['section']['name'] ?? ''));
$colorHex = static function ($v) {
    $map = ['черн' => '#1f1f1f', 'бел' => '#f4f5f5', 'сер' => '#9aa0a6', 'графит' => '#4a4a4a', 'син' => '#2f5fd0', 'голуб' => '#d2dff2', 'красн' => '#d0312d', 'зел' => '#3b8f4f', 'желт' => '#f5c400', 'оранж' => '#f28c28', 'розов' => '#f4c9d6', 'фиолет' => '#7b5ea7', 'бежев' => '#e8dcc8', 'золот' => '#d4b26a', 'серебр' => '#cfd3d6', 'коричн' => '#7a5230'];
    $l = mb_strtolower($v);
    foreach ($map as $k => $hex) {
        if (mb_strpos($l, $k) !== false) { return $hex; }
    }
    return '';
};
$isColor = static function ($code, $t) { return (bool)preg_match('/цвет|color|tsvet/iu', $code . ' ' . $t['name']); };
$priceFor = static function ($code, $v) use ($G) {
    $min = 0;
    foreach ($G['offers'] as $of) {
        if (($of['pv'][$code] ?? null) === $v && $of['price'] > 0) { $min = $min ? min($min, $of['price']) : $of['price']; }
    }
    return $min;
};
$sep = '<span class="hw-sep">|</span>';
?>
<div class="gmc gmc--m gmc--hw js-popup-block" data-gmc>
    <?= gmcJson($G) ?>
    <?= gmcItemData($G) ?>
    <div class="hw-top">
        <div class="hw-gal">
            <div class="hw-gal__in">
                <div class="hw-gal__main">
                    <?php if ($photos): ?><img src="<?= gmcE($photos[0]['big']) ?>" alt="<?= gmcE($G['name']) ?>" data-gmc-main><?php else: ?><span class="hw-noimg">Фото скоро появится</span><?php endif; ?>
                </div>
                <?php if (count($photos) > 1): ?>
                    <div class="hw-dots">
                        <?php foreach (array_slice($photos, 0, 10) as $i => $p): ?>
                            <button type="button" class="hw-dot<?= $i === 0 ? ' is-on' : '' ?>" data-gmc-thumb="<?= gmcE($p['big']) ?>" aria-label="Фото <?= $i + 1 ?>"></button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="hw-cfg">
            <h1 class="hw-h1"><?= gmcE($G['name']) ?></h1>
            <div class="hw-subt"><?= gmcE($G['short'] !== '' ? $G['short'] : ($offerNames[(int)$o['id']] ?? '')) ?></div>
            <nav class="hw-links">
                <?php if ($G['desc']): ?><a href="#gmc-specs" data-ym-tab-go="desc">ОПИСАНИЕ</a><?= $sep ?><?php endif; ?>
                <?php if ($G['props']): ?><a href="#gmc-specs" data-ym-tab-go="specs">ХАРАКТЕРИСТИКИ</a><?= $sep ?><?php endif; ?>
                <?= gmcFormBtn($G, 'ПОДДЕРЖКА ПРОДУКТОВ', 'hw-links__b', 'question') ?>
            </nav>

            <div class="hw-promo">
                <ul>
                    <?php if ($isKkt): ?>
                        <li>Регистрация кассы в ФНС и подключение к ОФД</li>
                        <li>Настройка обмена с 1С, маркировки и ЕГАИС</li>
                    <?php else: ?>
                        <li>Подбор и проверка совместимости</li>
                        <li>Настройка и подключение под ключ</li>
                    <?php endif; ?>
                    <li>Счёт и закрывающие документы для юрлиц</li>
                </ul>
            </div>

            <div class="hw-blk">
                <div class="hw-blk__t">Модель</div>
                <div class="hw-item is-on is-static"><b><?= gmcE($G['name']) ?></b></div>
            </div>

            <?php foreach ($G['tree'] as $code => $t): $cur = $o['pv'][$code] ?? ''; $col = $isColor($code, $t); ?>
                <div class="hw-blk" data-gmc-prop="<?= gmcE($code) ?>">
                    <div class="hw-blk__t"><?= gmcE($t['name']) ?><?php if ($col): ?> - <span data-gmc-cur><?= gmcE($cur) ?></span><?php endif; ?></div>
                    <?php if ($col): ?>
                        <div class="hw-sw">
                            <?php foreach ($t['values'] as $v): $hx = $colorHex($v); ?>
                                <button type="button" class="hw-sw__i<?= $v === $cur ? ' is-on' : '' ?>" data-gmc-val="<?= gmcE($v) ?>" title="<?= gmcE($v) ?>"><i style="background:<?= $hx ?: '#e0e0e0' ?>"></i></button>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <?php $abbr = preg_match('/\(([^()]+)\)\s*$/u', $t['name'], $mm) ? $mm[1] : ''; ?>
                        <?php foreach ($t['values'] as $v): ?>
                            <button type="button" class="hw-item<?= $v === $cur ? ' is-on' : '' ?>" data-gmc-val="<?= gmcE($v) ?>">
                                <span><?= gmcE($v === 'Без' ? ($abbr !== '' ? 'Без ' . $abbr : 'Не нужно') : $v) ?></span>
                            </button>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>

            <?php if (!$G['tree'] && count($G['offers']) > 1): ?>
                <div class="hw-blk">
                    <div class="hw-blk__t">Версия</div>
                    <?php foreach ($G['offers'] as $i => $of): ?>
                        <button type="button" class="hw-item<?= $i === $G['def'] ? ' is-on' : '' ?>" data-hw-offer="<?= (int)$of['id'] ?>">
                            <span><?= gmcE($offerNames[(int)$of['id']] ?? ('Вариант ' . ($i + 1))) ?></span>
                            <em><?= $of['price'] > 0 ? gmcMoney($of['price']) : 'по запросу' ?></em>
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="hw-blk">
                <div class="hw-blk__t">Комплект <small>(Выберите комплект ниже, чтобы получить товар под ключ.)</small></div>
                <button type="button" class="hw-item is-on" data-hw-kit="solo"><b>Только устройство</b><em data-gmc-price><?= $o['price'] > 0 ? gmcMoney($o['price']) : 'по запросу' ?></em></button>
                <?php if (!empty($G['forms']['question'])): ?>
                    <button type="button" class="hw-item animate-load" data-event="jqm" data-param-id="<?= (int)$G['forms']['question'] ?>" data-name="question" data-gm-msg="<?= gmcE('Хочу комплект под ключ с «' . $G['name'] . '»: ' . ($isKkt ? 'фискальный накопитель, ОФД, регистрация и настройка.' : 'подбор, доставка и настройка.')) ?>">
                        <span><?= $isKkt ? 'Устройство + ФН, ОФД, регистрация и настройка' : 'Устройство + подбор, доставка и настройка' ?></span>
                        <em class="hw-item__ask">Рассчитать</em>
                    </button>
                <?php endif; ?>
            </div>

            <div class="hw-blk">
                <div class="hw-blk__t">Доставка</div>
                <?= gmcDeliv($G, 'gm-dl--hw') ?>
            </div>

            <div class="hw-blk hw-blk--care">
                <div class="hw-blk__t">GoMark Сервис</div>
                <p>Установка, обучение и сопровождение оборудования. Стоимость рассчитаем под вашу задачу и добавим в счёт.</p>
                <?= gmcFormBtn($G, 'Подробнее', 'hw-more', 'question', 'Интересует сервис и сопровождение для «' . $G['name'] . '»: ') ?>
            </div>

            <div class="hw-sum" data-gmc-buy>
                <div class="hw-sum__row">
                    <div class="hw-sum__p">
                        <b data-gmc-price><?= $o['price'] > 0 ? gmcMoney($o['price']) : 'Цена по запросу' ?></b>
                        <span><s data-gmc-old<?= $save ? '' : ' hidden' ?>><?= gmcMoney($o['base']) ?></s> <em data-hw-save<?= $save ? '' : ' hidden' ?>>скидка <span data-hw-save-v><?= gmcMoney($save) ?></span></em></span>
                    </div>
                    <button type="button" class="hw-det" data-hw-det>Сведения <i>+</i></button>
                </div>
                <div class="hw-det__box" data-hw-det-box hidden>
                    <div><span>Цена</span><span data-gmc-price><?= $o['price'] > 0 ? gmcMoney($o['price']) : '—' ?></span></div>
                    <div><span>Наличие</span><?= gmcStock($G) ?></div>
                    <div><span>Оплата</span><span>Картой, по счёту для юрлиц</span></div>
                </div>
                <div class="hw-sum__btns">
                    <button type="button" class="hw-btn hw-btn--out" data-gmc-add data-id="<?= (int)$o['id'] ?>">В корзину</button>
                    <button type="button" class="hw-btn hw-btn--red" data-hw-buy>Купить</button>
                </div>
                <?php if (!empty($G['forms']['question'])): ?>
                    <?= gmcFormBtn($G, 'Узнать о поступлении', 'hw-notify', 'question', 'Сообщите, пожалуйста, о поступлении «' . $G['name'] . '»') ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <nav class="hw-tabs">
        <?php if ($G['desc']): ?><a href="#gmc-specs" data-ym-tab-go="desc">Главные преимущества</a><?php endif; ?>
        <?php if ($G['props']): ?><a href="#gmc-specs" data-ym-tab-go="specs">Характеристики</a><?php endif; ?>
        <?php if ($G['files']): ?><a href="#gmc-specs" data-ym-tab-go="docs">Документы</a><?php endif; ?>
        <?= gmcFormBtn($G, 'Вопросы и ответы', 'hw-tabs__b', 'question') ?>
        <a href="#gmc-reviews">Отзывы</a>
    </nav>
    <div class="hw-bottom"><?php include __DIR__ . '/part-bottom.php'; ?></div>
</div>
