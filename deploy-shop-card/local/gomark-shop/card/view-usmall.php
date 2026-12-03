<?php
/* GOMARK SHOP: шаблон 2 — раскладка как у usmall */
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
require_once __DIR__ . '/parts.php';
$G = $arResult['GM'];
$half = (int)ceil(count($G['props']) / 2);
?>
<div class="gmc gmc--u" data-gmc>
    <?= gmcJson($G) ?>
    <div class="gmc-top">
        <?= gmcThumbs($G) ?>
        <div class="gmc-photo">
            <?= gmcMainPhoto($G) ?>
            <span class="gmc-photo__stock"><?= gmcStock($G) ?></span>
        </div>
        <div class="gmc-info">
            <?php if ($G['brand']): ?><a class="gmc-brand" href="<?= SITE_DIR ?>search/?q=<?= urlencode($G['brand']) ?>"><?= gmcE($G['brand']) ?> ›</a><?php endif; ?>
            <h1 class="gmc-h1"><?= gmcE($G['name']) ?></h1>
            <div class="gmc-meta">
                <?php if ($G['article']): ?><span>Артикул: <?= gmcE($G['article']) ?></span><?php endif; ?>
                <?php if ($G['warranty']): ?><span>Гарантия <?= gmcE($G['warranty']) ?></span><?php endif; ?>
            </div>
            <?= gmcTree($G) ?>
            <?php if ($G['short']): ?><p class="gmc-short"><?= gmcE($G['short']) ?> <a href="#gmc-about">Подробнее ↓</a></p><?php endif; ?>
        </div>
        <aside class="gmc-buy" data-gmc-buy>
            <div class="gmc-box">
                <?= gmcPrice($G) ?>
                <div class="gmc-brow"><?= gmcBasketBtn($G) ?></div>
                <?= gmcOcbBtn($G, 'gmc-btn--ghost') ?>
            </div>
            <div class="gmc-links">
                <?= gmcFormBtn($G, '<i>?</i><span>Подключение и настройка<small>Задать вопрос специалисту</small></span>', 'gmc-lk') ?>
                <?php if ($G['section']): ?>
                    <a class="gmc-lk" href="<?= gmcE($G['section']['url']) ?>"><i>▦</i><span>Все товары раздела<small><?= gmcE($G['section']['name']) ?></small></span></a>
                <?php endif; ?>
                <?php if ($G['brand']): ?>
                    <a class="gmc-lk" href="<?= SITE_DIR ?>search/?q=<?= urlencode($G['brand']) ?>"><i><?= gmcE(mb_substr($G['brand'], 0, 1)) ?></i><span>Все товары <?= gmcE($G['brand']) ?><small>Производитель</small></span></a>
                <?php endif; ?>
                <?php if ($G['files']): ?>
                    <a class="gmc-lk" href="#gmc-docs"><i>⎙</i><span>Документы<small><?= count($G['files']) ?> файл(а)</small></span></a>
                <?php endif; ?>
            </div>
        </aside>
    </div>

    <?php if ($G['tags']): ?>
        <div class="gmc-tags">
            <?php foreach ($G['tags'] as $t): ?><a href="<?= gmcE($t['url']) ?>"><?= gmcE($t['name']) ?></a><?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($G['rail']): ?>
        <div class="gmc-pane"><h2 class="gmc-h2">Рекомендуемые товары</h2><?= gmcRail($G, 'u') ?></div>
    <?php endif; ?>

    <?php if ($G['desc']): ?>
        <section class="gmc-sec" id="gmc-about"><h2 class="gmc-h2">О товаре</h2><div class="gmc-desc gmc-desc--wide"><?= $G['desc'] ?></div></section>
    <?php endif; ?>

    <?php if ($G['props']): ?>
        <section class="gmc-sec"><h2 class="gmc-h2">Характеристики</h2>
            <div class="gmc-specs2"><?= gmcSpecs(array_slice($G['props'], 0, $half)) ?><?= gmcSpecs(array_slice($G['props'], $half)) ?></div>
        </section>
    <?php endif; ?>

    <?php if ($G['files']): ?>
        <section class="gmc-sec" id="gmc-docs"><h2 class="gmc-h2">Документы</h2><?= gmcFiles($G) ?></section>
    <?php endif; ?>
    <?= gmcSticky($G) ?>
</div>
