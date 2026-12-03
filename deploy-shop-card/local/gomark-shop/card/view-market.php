<?php
/* GOMARK SHOP: шаблон 1 — раскладка как у Яндекс Маркета (v2) */
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
require_once __DIR__ . '/parts.php';
$G = $arResult['GM'];
$keys = array_slice(array_values(array_filter($G['props'], static function ($p) { return mb_strlen($p['v']) <= 40; })), 0, 6);
$photos = gmcPhotos($G);
$o = $G['offers'][$G['def']] ?? ['price' => 0, 'base' => 0, 'avail' => false, 'id' => 0];
$disc = ($o['base'] > $o['price'] && $o['price'] > 0) ? round(100 - $o['price'] / $o['base'] * 100) : 0;
?>
<div class="gmc gmc--m" data-gmc>
    <?= gmcJson($G) ?>
    <div class="ym">
        <div class="ym-main">
            <div class="ym-top">
                <?php if (count($photos) > 1): ?>
                    <div class="ym-thumbs" data-ym-thumbs>
                        <?php foreach (array_slice($photos, 0, 8) as $i => $p): ?>
                            <button type="button" class="ym-thumb<?= $i === 0 ? ' is-on' : '' ?>" data-ym-go="<?= $i ?>"><img src="<?= gmcE($p['thumb']) ?>" alt="" loading="lazy"></button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <div class="ym-gallery">
                    <div class="ym-slides" data-ym-slides>
                        <?php if ($photos): foreach ($photos as $i => $p): ?>
                            <div class="ym-slide"><img src="<?= gmcE($p['big']) ?>" alt="<?= gmcE($G['name']) ?>"<?= $i ? ' loading="lazy"' : ' data-gmc-main' ?>></div>
                        <?php endforeach; else: ?>
                            <div class="ym-slide ym-slide--empty">Фото скоро появится</div>
                        <?php endif; ?>
                    </div>
                    <?php if (count($photos) > 1): ?>
                        <div class="ym-dots" data-ym-dots><?php foreach ($photos as $i => $p): ?><i<?= $i === 0 ? ' class="is-on"' : '' ?>></i><?php endforeach; ?></div>
                    <?php endif; ?>
                    <?php if ($G['warranty']): ?><span class="ym-pin">Гарантия <?= gmcE($G['warranty']) ?></span><?php endif; ?>
                </div>
                <div class="ym-info">
                    <h1 class="ym-h1"><?php if ($G['brand']): ?><a class="ym-brand" href="<?= SITE_DIR ?>search/?q=<?= urlencode($G['brand']) ?>"><?= gmcE($G['brand']) ?> ›</a> <?php endif; ?><?= gmcE($G['name']) ?></h1>
                    <div class="ym-sub">
                        <?= gmcStock($G) ?>
                        <?php if ($G['article']): ?><span class="ym-dot">·</span><span>Арт. <?= gmcE($G['article']) ?></span><?php endif; ?>
                    </div>
                    <?= gmcTree($G) ?>
                    <?php if ($keys): ?>
                        <dl class="ym-keys">
                            <?php foreach ($keys as $p): ?><div><dt><?= gmcE($p['n']) ?></dt><dd><?= gmcE($p['v']) ?></dd></div><?php endforeach; ?>
                        </dl>
                        <button type="button" class="ym-pill" data-ym-tab-go="specs">Все характеристики</button>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($G['rail']): ?>
                <section class="ym-sec ym-sec--rail">
                    <h2 class="ym-h2">Ещё может подойти</h2>
                    <div class="ym-rail-wrap">
                        <div class="ym-rail" data-ym-rail>
                            <?php foreach ($G['rail'] as $it): ?>
                                <a class="ym-card" href="<?= gmcE($it['url']) ?>">
                                    <span class="ym-card__ph"><?php if ($it['img']): ?><img src="<?= gmcE($it['img']) ?>" alt="" loading="lazy"><?php endif; ?></span>
                                    <b><?= $it['price'] > 0 ? 'от ' . gmcMoney($it['price']) : 'Цена по запросу' ?></b>
                                    <span class="ym-card__t"><?= gmcE($it['name']) ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                        <button type="button" class="ym-arrow" data-ym-rail-next aria-label="Дальше">›</button>
                    </div>
                </section>
            <?php endif; ?>

            <section class="ym-sec ym-row" id="gmc-specs">
                <h2 class="ym-h2 ym-row__h">О товаре</h2>
                <div class="ym-row__c">
                    <div class="ym-tabs" role="tablist">
                        <?php if ($G['desc']): ?><button type="button" class="ym-tab is-on" data-ym-tab="desc">Описание</button><?php endif; ?>
                        <?php if ($G['props']): ?><button type="button" class="ym-tab<?= $G['desc'] ? '' : ' is-on' ?>" data-ym-tab="specs">Характеристики</button><?php endif; ?>
                        <?php if ($G['files']): ?><button type="button" class="ym-tab" data-ym-tab="docs">Документы</button><?php endif; ?>
                    </div>
                    <?php if ($G['desc']): ?>
                        <div class="ym-pane is-on" data-ym-pane="desc">
                            <div class="ym-clamp" data-ym-clamp><div class="gmc-desc"><?= $G['desc'] ?></div></div>
                            <button type="button" class="ym-pill" data-ym-more>Всё описание</button>
                        </div>
                    <?php endif; ?>
                    <?php if ($G['props']): ?>
                        <div class="ym-pane<?= $G['desc'] ? '' : ' is-on' ?>" data-ym-pane="specs">
                            <dl class="ym-keys ym-keys--full">
                                <?php foreach ($G['props'] as $p): ?><div><dt><?= gmcE($p['n']) ?></dt><dd><?= gmcE($p['v']) ?></dd></div><?php endforeach; ?>
                            </dl>
                        </div>
                    <?php endif; ?>
                    <?php if ($G['files']): ?>
                        <div class="ym-pane" data-ym-pane="docs"><?= gmcFiles($G) ?></div>
                    <?php endif; ?>
                </div>
            </section>
        </div>

        <aside class="ym-aside">
            <div class="ym-tile ym-buy" data-gmc-buy>
                <div class="ym-price">
                    <b data-gmc-price><?= $o['price'] > 0 ? gmcMoney($o['price']) : 'Цена по запросу' ?></b>
                    <s data-gmc-old<?= $disc ? '' : ' hidden' ?>><?= gmcMoney($o['base']) ?></s>
                    <em data-gmc-disc<?= $disc ? '' : ' hidden' ?>>−<?= $disc ?>%</em>
                </div>
                <div class="ym-btns"><?= gmcOcbBtn($G, 'ym-btn') ?><?= gmcBasketBtn($G, 'ym-btn') ?></div>
            </div>
            <div class="ym-tile">
                <div class="ym-tile__h">Доставка и подключение</div>
                <ul class="ym-deliv">
                    <li><b>Самовывоз</b> — Томск</li>
                    <li><b>Доставка</b> — по Томску и транспортной компанией по России</li>
                    <li><b>Подключение</b> — регистрация в ФНС, настройка с 1С</li>
                </ul>
                <?php if ($G['warranty']): ?><div class="ym-tile__foot"><span>Гарантия производителя</span><span><?= gmcE($G['warranty']) ?></span></div><?php endif; ?>
            </div>
            <div class="ym-seller">
                <span class="ym-seller__ava">G</span>
                <span class="ym-seller__t"><b>GoMark</b><small>Продавец · Томск</small></span>
                <?= gmcFormBtn($G, 'Задать вопрос', 'ym-seller__btn') ?>
            </div>
        </aside>
    </div>

    <div class="gmc ym-bar" data-gmc-sticky>
        <div class="ym-bar__in">
            <span class="ym-bar__ph"><?php if (!empty($photos[0])): ?><img src="<?= gmcE($photos[0]['thumb']) ?>" alt=""><?php endif; ?></span>
            <span class="ym-bar__t"><?= gmcE($G['name']) ?></span>
            <b class="ym-bar__p" data-gmc-price><?= $o['price'] > 0 ? gmcMoney($o['price']) : '' ?></b>
            <?= gmcOcbBtn($G, 'ym-btn ym-btn--bar') ?><?= gmcBasketBtn($G, 'ym-btn ym-btn--bar') ?>
        </div>
    </div>
</div>
