<?php
/* GOMARK SHOP: шаблон 1 — раскладка как у Яндекс Маркета */
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
require_once __DIR__ . '/parts.php';
$G = $arResult['GM'];
$keys = array_slice($G['props'], 0, 5);
?>
<div class="gmc gmc--m" data-gmc>
    <?= gmcJson($G) ?>
    <div class="gmc-top">
        <?= gmcThumbs($G) ?>
        <div class="gmc-photo">
            <div class="gmc-badges">
                <?php if ($G['warranty']): ?><span class="gmc-bdg">Гарантия <?= gmcE($G['warranty']) ?></span><?php endif; ?>
                <?php if ($G['brand']): ?><span class="gmc-bdg"><?= gmcE($G['brand']) ?></span><?php endif; ?>
            </div>
            <?= gmcMainPhoto($G) ?>
        </div>
        <div class="gmc-info">
            <h1 class="gmc-h1"><?= gmcE($G['name']) ?></h1>
            <div class="gmc-meta">
                <?php if ($G['article']): ?><span>Арт. <?= gmcE($G['article']) ?></span><?php endif; ?>
                <?= gmcStock($G) ?>
            </div>
            <?php if ($keys): ?>
                <div class="gmc-keys">
                    <?php foreach ($keys as $p): ?>
                        <div><span><?= gmcE($p['n']) ?></span><span><?= gmcE($p['v']) ?></span></div>
                    <?php endforeach; ?>
                </div>
                <?php if (count($G['props']) > 5): ?><a class="gmc-more" href="#gmc-specs">Все характеристики →</a><?php endif; ?>
            <?php endif; ?>
            <?= gmcTree($G) ?>
        </div>
        <aside class="gmc-buy" data-gmc-buy>
            <div class="gmc-tile">
                <?= gmcPrice($G) ?>
                <div class="gmc-note">Для юрлиц — счёт и закрывающие документы</div>
                <div class="gmc-btns"><?= gmcOcbBtn($G) ?><?= gmcBasketBtn($G) ?></div>
            </div>
            <div class="gmc-tile">
                <h4>Доставка и подключение</h4>
                <div class="gmc-row"><span>Самовывоз</span><span>Томск</span></div>
                <div class="gmc-row"><span>Доставка</span><span>по Томску и ТК по России</span></div>
                <div class="gmc-row"><span>Подключение</span><span>регистрация в ФНС, настройка с 1С</span></div>
            </div>
            <div class="gmc-tile gmc-tile--list">
                <?php if ($G['warranty']): ?>
                    <div class="gmc-gar"><i>✓</i><div>Гарантия <?= gmcE($G['warranty']) ?><small>от производителя</small></div></div>
                <?php endif; ?>
                <div class="gmc-gar"><i>?</i><div><?= gmcFormBtn($G, 'Задать вопрос или запросить счёт') ?: 'Задать вопрос' ?><small>Ответим в рабочее время</small></div></div>
            </div>
        </aside>
    </div>

    <?php if ($G['rail']): ?>
        <section class="gmc-sec"><h2 class="gmc-h2">Похожие товары</h2><?= gmcRail($G) ?></section>
    <?php endif; ?>

    <section class="gmc-sec gmc-two">
        <div>
            <?php if ($G['desc']): ?><h2 class="gmc-h2">Описание</h2><div class="gmc-desc"><?= $G['desc'] ?></div><?php endif; ?>
            <?php if ($G['files']): ?><h2 class="gmc-h2 gmc-h2--mt">Документы</h2><?= gmcFiles($G) ?><?php endif; ?>
        </div>
        <div id="gmc-specs">
            <?php if ($G['props']): ?><h2 class="gmc-h2">Характеристики</h2><?= gmcSpecs($G['props']) ?><?php endif; ?>
        </div>
    </section>
    <?= gmcSticky($G) ?>
</div>
