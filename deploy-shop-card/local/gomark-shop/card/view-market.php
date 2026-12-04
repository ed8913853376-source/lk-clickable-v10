<?php
/* GOMARK SHOP: шаблон 1 — раскладка и поведение как у Яндекс Маркета (v3) */
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
require_once __DIR__ . '/parts.php';
$G = $arResult['GM'];
$gmcLicOn = (isset($gmcMode) && $gmcMode === 'lic' && !empty($gmcLic['rows']));
$keys = array_slice($G['props'], 0, 6);
$photos = gmcPhotos($G);
$o = $G['offers'][$G['def']] ?? ['price' => 0, 'base' => 0, 'avail' => false, 'id' => 0];
$disc = ($o['base'] > $o['price'] && $o['price'] > 0) ? round(100 - $o['price'] / $o['base'] * 100) : 0;
$specsShort = 10;
$heart = '<svg class="ym-ico" width="22" height="22" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 19.6c-.3 0-.6-.1-.8-.3l-6-5.7A4.9 4.9 0 0 1 3.5 10c0-2.7 2-4.8 4.6-4.8 1.6 0 3 .8 3.9 2.1.9-1.3 2.3-2.1 3.9-2.1 2.6 0 4.6 2.1 4.6 4.8 0 1.4-.6 2.7-1.7 3.6l-6 5.7c-.2.2-.5.3-.8.3z" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round"/></svg>';
$cmp = '<svg class="ym-ico" width="22" height="22" viewBox="0 0 24 24" aria-hidden="true"><circle cx="8.8" cy="8.8" r="5.6" fill="none" stroke="currentColor" stroke-width="2.1"/><circle cx="15.2" cy="15.2" r="5.6" fill="none" stroke="currentColor" stroke-width="2.1"/><path d="M10.4 13.6l3.2-3.2" stroke="currentColor" stroke-width="2.1" stroke-linecap="round"/></svg>';
$shr = '<svg class="ym-ico" width="22" height="22" viewBox="0 0 24 24" aria-hidden="true"><path d="M13.6 4.2 20 9.6l-6.4 5.4v-3.2c-3.9-.2-6.6 1-8.6 4.4.4-4.8 3.2-8.2 8.6-8.8z" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linejoin="round"/><path d="M5 12.5V18a2 2 0 0 0 2 2h9.5" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round"/></svg>';
$sim = '<svg class="ym-ico" width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="14" height="14" rx="3" fill="none" stroke="currentColor" stroke-width="2"/><path d="m4 15 4-4 3 3 2-2 4 4" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><path d="M19.5 2.5l.6 1.6 1.6.6-1.6.6-.6 1.6-.6-1.6-1.6-.6 1.6-.6z" fill="currentColor"/></svg>';
$favBtn = static function ($cls, $withText) use ($o, $heart) {
    return '<button type="button" class="js-item-action ' . $cls . '" data-action="favorite" data-id="' . (int)$o['id'] . '" data-gmc-offer-attr title="В избранное" data-title="В избранное" data-title_added="В избранном" data-notice="1">' . $heart . ($withText ? '<span>В избранное</span>' : '') . '</button>';
};
?>
<div class="gmc gmc--m<?= $gmcLicOn ? ' gmc--lic' : '' ?> js-popup-block" data-gmc>
    <?= gmcJson($G) ?>
    <?= gmcItemData($G) ?>
    <div class="ym">
        <div class="ym-main">
            <div class="ym-top">
                <?php if (count($photos) > 1): ?>
                    <div class="ym-thumbs" data-ym-thumbs>
                        <?php foreach (array_slice($photos, 0, 10) as $i => $p): ?>
                            <button type="button" class="ym-thumb<?= $i === 0 ? ' is-on' : '' ?>" data-ym-go="<?= $i ?>"><img src="<?= gmcE($p['thumb']) ?>" alt="" loading="lazy"></button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <div class="ym-gallery">
                    <div class="ym-slides" data-ym-slides>
                        <?php if ($photos): foreach ($photos as $i => $p): ?>
                            <div class="ym-slide" data-ym-zoom="<?= $i ?>"><img src="<?= gmcE($p['big']) ?>" alt="<?= gmcE($G['name']) ?>"<?= $i ? ' loading="lazy"' : ' data-gmc-main' ?>></div>
                        <?php endforeach; else: ?>
                            <div class="ym-slide ym-slide--empty">Фото скоро появится</div>
                        <?php endif; ?>
                    </div>
                    <?php if (count($photos) > 1): ?>
                        <div class="ym-dots" data-ym-dots><?php foreach ($photos as $i => $p): ?><i<?= $i === 0 ? ' class="is-on"' : '' ?>></i><?php endforeach; ?></div>
                    <?php endif; ?>
                    <?php if ($G['warranty']): ?><span class="ym-pin">Гарантия <?= gmcE($G['warranty']) ?></span><?php endif; ?>
                    <?php if ($G['rail']): ?><button type="button" class="ym-similar" data-ym-similar><?= $sim ?>Похожие</button><?php endif; ?>
                </div>
                <div class="ym-info">
                    <div class="ym-badges">
                        <span class="ym-sale" data-ym-sale<?= $disc ? '' : ' hidden' ?>>Скидка <span data-ym-sale-v>−<?= $disc ?>%</span></span>
                        <?php if ($G['section']): ?><a class="ym-badge" href="<?= gmcE($G['section']['url']) ?>"><?= gmcE($G['section']['name']) ?></a><?php endif; ?>
                    </div>
                    <h1 class="ym-h1"><?php if ($G['brand']): ?><a class="ym-brand" href="<?= SITE_DIR ?>search/?q=<?= urlencode($G['brand']) ?>"><?= gmcE($G['brand']) ?> ›</a> <?php endif; ?><?= gmcE($G['name']) ?></h1>
                    <?php $rt = $G['rating'] ?? ['value' => 0, 'count' => 0]; $fill = $rt['value'] > 0 ? round($rt['value'] / 5 * 100) : 0; ?>
                    <div class="ym-rate">
                        <a class="ym-rate__a" href="#gmc-reviews" data-ym-tab-go="reviews">
                            <span class="ym-stars" aria-hidden="true"><span class="ym-stars__on" style="width:<?= $fill ?>%">★★★★★</span>★★★★★</span>
                            <?php if ($rt['value'] > 0): ?><b><?= number_format($rt['value'], 1, ',', '') ?></b><?php if ($rt['count']): ?> <span>(<?= (int)$rt['count'] ?>)</span><?php endif; ?>
                            <?php else: ?><span>Нет отзывов</span><?php endif; ?>
                        </a>
                        <?php if (!empty($G['bought'])): ?><span class="ym-dot">·</span><span><?= (int)$G['bought'] ?> <?= gmcPlural((int)$G['bought'], 'раз купили', 'раза купили', 'раз купили') ?></span><?php endif; ?>
                    </div>
                    <div class="ym-sub">
                        <?= gmcStock($G) ?>
                        <?php if ($G['article']): ?><span class="ym-dot">·</span><span class="ym-art">Арт. <?= gmcE($G['article']) ?><button type="button" class="ym-copy" data-ym-copy="<?= gmcE($G['article']) ?>" aria-label="Скопировать артикул" title="Скопировать"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2"/></svg></button></span><?php endif; ?>
                        <?php if (!empty($G['forms']['question'])): ?><span class="ym-dot">·</span><?= gmcFormBtn($G, 'Задать вопрос', 'ym-sub__link') ?><?php endif; ?>
                    </div>
                    <?php if ($gmcLicOn): ?>
                        <button type="button" class="ym-licjump" data-lic-go>
                            <span><b><?= count($gmcLic['rows']) > 1 ? 'Выберите лицензию' : 'Лицензия' ?></b><small><?= count($gmcLic['rows']) ?> <?= gmcPlural(count($gmcLic['rows']), 'вариант', 'варианта', 'вариантов') ?> · электронная поставка</small></span>
                            <i aria-hidden="true">↓</i>
                        </button>
                    <?php elseif ($G['tree']): ?>
                        <div class="ym-variants">
                            <?= gmcTree($G) ?>
                            <?php if (count($G['offers']) > 2): ?><button type="button" class="ym-pill ym-pill--sm" data-ym-allv>Все варианты · <?= count($G['offers']) ?></button><?php endif; ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($keys): ?>
                        <dl class="ym-keys">
                            <?php foreach ($keys as $p): $long = mb_strlen($p['v']) > 34; ?>
                                <div<?= $long ? ' class="is-long"' : '' ?>><dt><?= gmcE($p['n']) ?></dt><dd><?= gmcE($p['v']) ?></dd><?php if ($long): ?><button type="button" class="ym-more-v" data-ym-expand aria-label="Показать полностью"></button><?php endif; ?></div>
                            <?php endforeach; ?>
                        </dl>
                        <button type="button" class="ym-pill" data-ym-tab-go="specs">Все характеристики</button>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($gmcLicOn): include __DIR__ . '/part-license.php'; endif; ?>

            <?php if ($G['rail']): ?>
                <section class="ym-sec ym-sec--rail" id="gmc-similar">
                    <h2 class="ym-h2">Ещё может подойти</h2>
                    <div class="ym-rail-wrap">
                        <div class="ym-rail" data-ym-rail>
                            <?php foreach ($G['rail'] as $it): ?>
                                <a class="ym-card" href="<?= gmcE($it['url']) ?>">
                                    <span class="ym-card__ph"><?php if ($it['img']): ?><img src="<?= gmcE($it['img']) ?>" alt="" loading="lazy"><?php else: ?><span class="ym-noph"><svg viewBox="0 0 24 24" width="40" height="40" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="10" r="1.6"/><path d="m4 17 5-4 4 3 3-2 4 3"/></svg>Нет фото</span><?php endif; ?></span>
                                    <b><?= $it['price'] > 0 ? 'от ' . gmcMoney($it['price']) : 'Цена по запросу' ?></b>
                                    <span class="ym-card__t"><?= gmcE($it['name']) ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                        <button type="button" class="ym-arrow ym-arrow--prev" data-ym-rail-prev aria-label="Назад" hidden>‹</button>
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

        <aside class="ym-aside">
            <div class="ym-acts">
                <button type="button" class="js-item-action ym-act" data-action="compare" data-id="<?= (int)$o['id'] ?>" data-gmc-offer-attr title="Сравнить" data-title="Сравнить" data-title_added="В сравнении" data-notice="1"><?= $cmp ?><span>Сравнить</span></button>
                <?= $favBtn('ym-act', true) ?>
                <button type="button" class="ym-act" data-ym-share><?= $shr ?><span>Поделиться</span></button>
            </div>
            <?php if ($gmcLicOn): ?>
                <div class="ym-tile ym-buy ym-buy--lic">
                    <div class="ym-price ym-price--from"><small>от</small> <b><?= $gmcLic['min'] > 0 ? gmcMoney($gmcLic['min']) : 'по запросу' ?></b></div>
                    <div class="ym-buy__note">Ключ или лицензия придут на e-mail после оплаты</div>
                    <button type="button" class="gmc-btn gmc-btn--pri ym-btn ym-btn--wide" data-lic-go>Выбрать лицензию</button>
                </div>
            <?php endif; ?>
            <div class="ym-tile ym-buy" data-gmc-buy<?= $gmcLicOn ? ' hidden' : '' ?>>
                <button type="button" class="ym-price" data-ym-price-pop aria-expanded="false">
                    <b data-gmc-price><?= $o['price'] > 0 ? gmcMoney($o['price']) : 'Цена по запросу' ?></b>
                    <s data-gmc-old<?= $disc ? '' : ' hidden' ?>><?= gmcMoney($o['base']) ?></s>
                    <em data-gmc-disc<?= $disc ? '' : ' hidden' ?>>−<?= $disc ?>%</em>
                    <i class="ym-price__chev" aria-hidden="true"></i>
                </button>
                <div class="ym-pop" data-ym-pop hidden>
                    <div class="ym-pop__row"><span>Цена</span><b data-gmc-price></b></div>
                    <div class="ym-pop__row" data-ym-pop-old><span>Без скидки</span><span data-gmc-old-txt></span></div>
                    <div class="ym-pop__row" data-ym-pop-save><span>Экономия</span><span class="ym-pop__save" data-gmc-save></span></div>
                    <p>Цена указана за 1 шт. Для юрлиц — оплата по счёту, закрывающие документы.</p>
                </div>
                <div class="ym-btns" data-ym-btns>
                    <?= gmcOcbBtn($G, 'ym-btn') ?>
                    <div class="ym-cartbox" data-ym-cartbox>
                        <?= gmcBasketBtn($G, 'ym-btn') ?>
                        <div class="ym-step" data-ym-step hidden>
                            <button type="button" class="ym-step__b" data-ym-q="-1" aria-label="Меньше">−</button>
                            <a class="ym-step__n" href="<?= SITE_DIR ?>basket/"><b data-ym-qty>1</b><small>шт</small></a>
                            <button type="button" class="ym-step__b" data-ym-q="1" aria-label="Больше">+</button>
                        </div>
                    </div>
                </div>
            </div>
            <?php global $USER; if (!(is_object($USER) && $USER->IsAuthorized())): ?>
                <?php $hasAuth = false; foreach ($G['offers'] as $of) { if (!empty($of['auth'])) { $hasAuth = true; break; } } ?>
                <div class="ym-login<?= $hasAuth ? ' ym-login--deal' : '' ?>" data-ym-login>
                    <span class="ym-login__ava" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4" fill="none" stroke="currentColor" stroke-width="2"/><path d="M4 21a8 8 0 0 1 16 0" fill="none" stroke="currentColor" stroke-width="2"/></svg></span>
                    <span class="ym-login__t" data-ym-login-deal<?= $hasAuth ? '' : ' hidden' ?>><b>Войдите, и станет дешевле</b><small>С аккаунтом — <span data-ym-authp></span></small></span>
                    <span class="ym-login__t" data-ym-login-plain<?= $hasAuth ? ' hidden' : '' ?>><b>Войдите в личный кабинет</b><small>Заказы, счета и документы в одном месте</small></span>
                    <a class="ym-login__btn" href="<?= SITE_DIR ?>auth/?backurl=<?= urlencode($GLOBALS['APPLICATION']->GetCurPage()) ?>">Войти</a>
                </div>
            <?php endif; ?>
            <?php if (!empty($G['forms']['feedback'])): ?>
                <button type="button" class="ym-bonus animate-load" data-ym-write data-event="jqm" data-param-id="<?= (int)$G['forms']['feedback'] ?>" data-name="feedback">
                    <span class="ym-bonus__v">500<i aria-hidden="true">Б</i></span>
                    <span class="ym-bonus__t"><b>Баллы за отзыв</b><small>После покупки — начислим после проверки отзыва</small></span>
                    <span class="ym-bonus__go" aria-hidden="true">›</span>
                </button>
            <?php endif; ?>
            <?php if ($gmcLicOn): ?>
            <div class="ym-tile">
                <div class="ym-tile__h">Поставка и активация</div>
                <ul class="ym-deliv">
                    <li><b>Электронно</b> — лицензия или ключ на e-mail после оплаты</li>
                    <li><b>Активация</b> — поможем установить и активировать</li>
                    <li><b>Для юрлиц</b> — счёт, договор и закрывающие документы</li>
                </ul>
                <?= gmcFormBtn($G, '<i aria-hidden="true">?</i><span>Помочь подобрать лицензию<small>Подскажем вариант под вашу задачу</small></span>', 'ym-addr', 'question', 'Помогите подобрать лицензию «' . $G['name'] . '»: ') ?>
            </div>
            <?php else: ?>
            <div class="ym-tile">
                <div class="ym-tile__h">Доставка и подключение</div>
                <ul class="ym-deliv">
                    <?php if ($G['deliv']['own']): foreach ($G['deliv']['own'] as $dn): ?>
                        <li><b><?= gmcE($dn) ?></b><?= mb_stripos($dn, 'самовывоз') !== false ? ' — Томск' : ' — по Томску' ?></li>
                    <?php endforeach; else: ?>
                        <li><b>Самовывоз</b> — Томск</li>
                    <?php endif; ?>
                    <?php if ($G['deliv']['tk']): ?><li><b>По России</b> — <?= gmcE(implode(', ', array_slice($G['deliv']['tk'], 0, 6))) ?></li><?php endif; ?>
                    <li><b>Подключение</b> — регистрация в ФНС, настройка с 1С</li>
                </ul>
                <?= gmcFormBtn($G, '<i aria-hidden="true">⌖</i><span>Рассчитать доставку в ваш город<small>Ответим с ценой и сроком</small></span>', 'ym-addr', 'question', 'Рассчитайте, пожалуйста, доставку товара «' . $G['name'] . '» в мой город: ') ?>
                <?php if ($G['warranty']): ?><div class="ym-tile__foot"><span>Гарантия производителя</span><span><?= gmcE($G['warranty']) ?></span></div><?php endif; ?>
            </div>
            <?php endif; ?>
            <?php if ($G['pay']): ?>
                <div class="ym-tile ym-tile--pay">
                    <div class="ym-tile__h">Способы оплаты</div>
                    <div class="ym-paychips">
                        <?php foreach ($G['pay'] as $pn): ?><span><?= gmcE($pn) ?></span><?php endforeach; ?>
                    </div>
                    <div class="ym-tile__note">Юрлицам и ИП — оплата по счёту, закрывающие документы</div>
                </div>
            <?php endif; ?>
            <div class="ym-seller">
                <span class="ym-seller__ava">G</span>
                <span class="ym-seller__t"><b>GoMark</b><small>Продавец · Томск</small></span>
                <?= gmcFormBtn($G, 'Задать вопрос', 'ym-seller__btn') ?>
            </div>
            <ul class="ym-perks">
                <?php if ($gmcLicOn): ?>
                <li><i>✓</i>Лицензия с закрывающими документами</li>
                <li><i>✓</i>Установка, активация и настройка обмена с 1С</li>
                <li><i>✓</i>Счёт для юрлиц и ИП</li>
                <?php else: ?>
                <li><i>✓</i>Регистрация кассы в ФНС и подключение к ОФД</li>
                <li><i>✓</i>Настройка обмена с 1С</li>
                <li><i>✓</i>Счёт и закрывающие документы для юрлиц</li>
                <?php endif; ?>
            </ul>
            <a class="ym-promo ym-promo--blue" href="/cloud/">
                <span class="ym-promo__t">1С в облаке</span>
                <span class="ym-promo__s">Работайте в 1С из браузера — без сервера и установки</span>
                <span class="ym-promo__go">Подробнее →</span>
            </a>
            <?php if (!empty($G['forms']['question']) && !$gmcLicOn): ?>
                <button type="button" class="ym-promo ym-promo--dark animate-load" data-event="jqm" data-param-id="<?= (int)$G['forms']['question'] ?>" data-name="question" data-gm-msg="Интересует касса под ключ: подбор оборудования, регистрация, настройка маркировки и ЕГАИС.">
                    <span class="ym-promo__t">Касса под ключ</span>
                    <span class="ym-promo__s">Подберём оборудование, зарегистрируем и настроим маркировку и ЕГАИС</span>
                    <span class="ym-promo__go">Оставить заявку →</span>
                </button>
            <?php endif; ?>
        </aside>
    </div>

    <?php if (!empty($G['recs'])): ?>
        <section class="ym-recs">
            <h2 class="ym-h2">Рекомендуем</h2>
            <div class="ym-recs__grid">
                <?php foreach ($G['recs'] as $it): ?>
                    <a class="ym-card" href="<?= gmcE($it['url']) ?>">
                        <span class="ym-card__ph"><?php if ($it['img']): ?><img src="<?= gmcE($it['img']) ?>" alt="" loading="lazy"><?php else: ?><span class="ym-noph"><svg viewBox="0 0 24 24" width="40" height="40" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="10" r="1.6"/><path d="m4 17 5-4 4 3 3-2 4 3"/></svg>Нет фото</span><?php endif; ?></span>
                        <b><?= $it['price'] > 0 ? 'от ' . gmcMoney($it['price']) : 'Цена по запросу' ?></b>
                        <span class="ym-card__t"><?= gmcE($it['name']) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if (count($G['offers']) > 2): ?>
        <div class="gmc ym-modal" data-ym-modal hidden>
            <div class="ym-modal__box" role="dialog" aria-modal="true" aria-label="Варианты">
                <div class="ym-modal__h"><b>Варианты</b><button type="button" class="ym-modal__x" data-ym-close aria-label="Закрыть">×</button></div>
                <div class="ym-modal__list">
                    <?php foreach ($G['offers'] as $i => $of): ?>
                        <button type="button" class="ym-vrow<?= $i === $G['def'] ? ' is-on' : '' ?>" data-ym-pick="<?= (int)$of['id'] ?>">
                            <span class="ym-vrow__ph"><?php $th = $of['thumb'] ?: ($photos[0]['thumb'] ?? ''); if ($th): ?><img src="<?= gmcE($th) ?>" alt="" loading="lazy"><?php endif; ?></span>
                            <span class="ym-vrow__t"><?= gmcE($of['label'] ?: $G['name']) ?><small><?= $of['avail'] ? 'В наличии' : 'Под заказ' ?></small></span>
                            <b class="ym-vrow__p"><?= $of['price'] > 0 ? gmcMoney($of['price']) : '—' ?></b>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($photos): ?>
        <div class="gmc ym-viewer" data-ym-viewer hidden>
            <div class="ym-viewer__thumbs">
                <?php foreach ($photos as $i => $p): ?><button type="button" data-ym-vgo="<?= $i ?>"><img src="<?= gmcE($p['thumb']) ?>" alt="" loading="lazy"></button><?php endforeach; ?>
            </div>
            <div class="ym-viewer__stage"><img data-ym-vimg src="" alt="<?= gmcE($G['name']) ?>"></div>
            <button type="button" class="ym-viewer__nav ym-viewer__nav--prev" data-ym-vstep="-1" aria-label="Назад">‹</button>
            <button type="button" class="ym-viewer__nav ym-viewer__nav--next" data-ym-vstep="1" aria-label="Дальше">›</button>
            <button type="button" class="ym-viewer__x" data-ym-vclose aria-label="Закрыть">×</button>
            <script type="application/json" data-ym-vlist><?= json_encode(array_column($photos, 'big'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
        </div>
    <?php endif; ?>

    <div class="gmc ym-bar js-popup-block" data-gmc-sticky>
        <?= gmcItemData($G) ?>
        <div class="ym-bar__in">
            <span class="ym-bar__ph"><?php if (!empty($photos[0])): ?><img src="<?= gmcE($photos[0]['thumb']) ?>" alt=""><?php endif; ?></span>
            <span class="ym-bar__t"><?= gmcE($G['name']) ?><small><?= $o['avail'] ? 'В наличии' : 'Под заказ' ?><?= $G['article'] ? ' · Арт. ' . gmcE($G['article']) : '' ?></small></span>
            <b class="ym-bar__p" data-gmc-price><?= $o['price'] > 0 ? gmcMoney($o['price']) : '' ?></b>
            <?= $favBtn('ym-bar__fav', false) ?>
            <?= gmcOcbBtn($G, 'ym-btn ym-btn--bar') ?><?= gmcBasketBtn($G, 'ym-btn ym-btn--bar') ?>
        </div>
    </div>
</div>
