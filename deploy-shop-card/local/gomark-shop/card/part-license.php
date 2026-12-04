<?php
/* GOMARK SHOP: таблица лицензий для шаблона 3 (подключается из view-market.php при $gmcMode = 'lic') */
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
$hasKind = false;
foreach ($gmcLic['rows'] as $r) {
    if ($r['kind'] !== '') { $hasKind = true; break; }
}
?>
<section class="ym-sec ym-lic" id="gmc-lic" data-lic>
    <div class="ym-lic__head">
        <h2 class="ym-h2">Варианты лицензии</h2>
        <span class="ym-lic__deliv"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>Электронная поставка на e-mail</span>
    </div>
    <div class="ym-lic__list">
        <?php foreach ($gmcLic['rows'] as $r): ?>
            <div class="ym-lic__row<?= !empty($r['best']) ? ' is-best' : '' ?>" data-lic-row="<?= (int)$r['id'] ?>">
                <div class="ym-lic__name">
                    <b><?= gmcE($r['label']) ?></b>
                    <span class="ym-lic__tags">
                        <?php if (!empty($r['best'])): ?><em class="ym-lic__best">Выгодно</em><?php endif; ?>
                        <?php if ($hasKind && $r['kind'] !== ''): ?><span><?= gmcE($r['kind']) ?></span><?php endif; ?>
                        <?php if ($r['termOnly']): ?><?php elseif ($r['life']): ?><span>Без срока</span><?php elseif ($r['months'] > 0): ?><span><?= $r['months'] ?> <?= gmcPlural($r['months'], 'месяц', 'месяца', 'месяцев') ?></span><?php endif; ?>
                    </span>
                </div>
                <div class="ym-lic__pm">
                    <?php if ($r['pm'] > 0): ?><span><?= gmcMoney($r['pm']) ?>/мес</span><?php endif; ?>
                    <?php if ($r['save'] > 0): ?><em>выгода <?= $r['save'] ?>%</em><?php endif; ?>
                </div>
                <div class="ym-lic__price">
                    <?php if ($r['price'] > 0): ?>
                        <b><?= gmcMoney($r['price']) ?></b>
                        <?php if ($r['base'] > $r['price']): ?><s><?= gmcMoney($r['base']) ?></s><?php endif; ?>
                        <?php if ($r['auth'] > 0): ?><small class="ym-lic__auth">с аккаунтом <?= gmcMoney($r['auth']) ?></small><?php endif; ?>
                    <?php else: ?>
                        <b class="ym-lic__ask">Цена по запросу</b>
                    <?php endif; ?>
                </div>
                <div class="ym-lic__buy">
                    <?php if ($r['price'] > 0): ?>
                        <button type="button" class="gmc-btn gmc-btn--pri ym-lic__add" data-lic-add="<?= (int)$r['id'] ?>">В корзину</button>
                        <div class="ym-step ym-lic__step" data-lic-step="<?= (int)$r['id'] ?>" hidden>
                            <button type="button" class="ym-step__b" data-lic-q="-1" aria-label="Меньше">−</button>
                            <a class="ym-step__n" href="<?= SITE_DIR ?>basket/"><b data-lic-qty>1</b><small>шт</small></a>
                            <button type="button" class="ym-step__b" data-lic-q="1" aria-label="Больше">+</button>
                        </div>
                    <?php else: ?>
                        <?= gmcFormBtn($G, 'Узнать цену', 'gmc-btn gmc-btn--sec ym-lic__add', 'question', 'Подскажите цену лицензии «' . $G['name'] . ' — ' . $r['label'] . '»') ?>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <p class="ym-lic__note">Цена за одну лицензию. Нужно несколько — укажите количество, для юрлиц выставим счёт.</p>
</section>
