<?php
/* GOMARK SHOP: общий низ карточки (описание, характеристики, документы, отзывы) для шаблонов 4 и 5 */
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
$specsShort = $specsShort ?? 10;
?>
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
                            <div class="ym-specs" data-ym-specs>
                                <div class="ym-specs__h">Общие характеристики</div>
                                <dl class="ym-keys ym-keys--full">
                                    <?php foreach ($G['props'] as $i => $p): $long = mb_strlen($p['v']) > 60; ?>
                                        <div class="<?= $i >= $specsShort ? 'is-extra' : '' ?><?= $long ? ' is-long' : '' ?>"><dt><?= gmcE($p['n']) ?></dt><dd><?= gmcE($p['v']) ?></dd><?php if ($long): ?><button type="button" class="ym-more-v" data-ym-expand aria-label="Показать полностью"></button><?php endif; ?></div>
                                    <?php endforeach; ?>
                                </dl>
                            </div>
                            <?php if (count($G['props']) > $specsShort): ?><button type="button" class="ym-pill" data-ym-specs-all>Все характеристики</button><?php endif; ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($G['files']): ?>
                        <div class="ym-pane" data-ym-pane="docs"><?= gmcFiles($G) ?></div>
                    <?php endif; ?>
                </div>
            </section>

            <section class="ym-sec ym-row" id="gmc-reviews">
                <div class="ym-row__h">
                    <h2 class="ym-h2">Отзывы и вопросы</h2>
                    <div class="ym-rvsum" data-ym-rvsum>
                        <b data-ym-rv-val>—</b>
                        <span class="ym-stars" aria-hidden="true"><span class="ym-stars__on" data-ym-rv-fill style="width:0%">★★★★★</span>★★★★★</span>
                        <small data-ym-rv-cnt>Пока нет оценок</small>
                    </div>
                    <div class="ym-rate__btns">
                        <?= str_replace('class="ym-pill', 'data-ym-write class="ym-pill', gmcFormBtn($G, 'Написать отзыв', 'ym-pill', 'feedback')) ?>
                        <?= gmcFormBtn($G, 'Задать вопрос', 'ym-pill') ?>
                    </div>
                </div>
                <div class="ym-row__c">
                    <div class="ym-rv-slot" data-ym-rv-slot></div>
                    <div class="ym-empty" data-ym-rv-empty>
                        <b>Купили этот товар?</b>
                        <p>Расскажите, как он работает у вас: отзыв поможет другим выбрать кассу. Вопросы по подключению и настройке — отвечаем в рабочее время.</p>
                    </div>
                </div>
            </section>
        </div>

