<?php
/* GOMARK SHOP: шаблон 4 — раскладка и стиль страницы «Приобретение» как у solutions.1c.ru:
   заголовок с иконкой и кнопкой «К списку», меню-плашки (активная — белая с оранжевой рамкой), подменю пунктиром,
   слева текст «Как приобрести» и карточка «Прайс-лист» (Код · Наименование · Цены · «Заказать» с полосами строк),
   справа паспорт продукта в карточке с тенью, оранжевые кнопки-плитки в две строки и блок «Сопровождение». Тексты — GoMark. */
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
$G = &$arResult['GM'];
require_once __DIR__ . '/parts.php';
require __DIR__ . '/lic-rows.php';
$photos = gmcPhotos($G);
$o = $G['offers'][$G['def']] ?? ['price' => 0, 'base' => 0, 'avail' => false, 'id' => 0];
$rt = $G['rating'] ?? ['value' => 0, 'count' => 0];
$cleanProps = array_values(array_filter($G['props'], static function ($p) { return !preg_match('/^(в наличии|наличие|остаток)/iu', $p['n']); }));
$passport = array_slice($cleanProps, 0, 4);
$suit = array_slice($cleanProps, 4, 3);
$chev = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m9 6 6 6-6 6"/></svg>';
$q = static function ($text, $cls, $msg) use ($G) { return gmcFormBtn($G, $text, $cls, 'question', $msg); };
?>
<div class="gmc gmc--m gmc--1c js-popup-block" data-gmc>
    <?= gmcJson($G) ?>
    <?= gmcItemData($G) ?>
    <div class="c1-ph">
        <div class="c1-ph__t">
            <span class="c1-ph__ico"><?php if ($photos): ?><img src="<?= gmcE($photos[0]['thumb']) ?>" alt="" data-gmc-main><?php else: ?><?= gmcE(mb_substr($G['name'], 0, 1)) ?><?php endif; ?></span>
            <h1 class="c1-ph__name"><?= gmcE($G['name']) ?></h1>
        </div>
        <?php if ($G['section']): ?><a class="c1-back" href="<?= gmcE($G['section']['url']) ?>"><?= $chev ?><span>К списку</span></a><?php endif; ?>
    </div>

    <nav class="c1-menu">
        <?php if ($G['desc']): ?><a class="c1-menu__a" href="#gmc-specs" data-ym-tab-go="desc">О решении</a><?php endif; ?>
        <span class="c1-menu__a is-cur">Приобретение</span>
        <?php if ($G['props']): ?><a class="c1-menu__a" href="#gmc-specs" data-ym-tab-go="specs">Характеристики</a><?php endif; ?>
        <a class="c1-menu__a" href="#gmc-reviews">Отзывы<?= $rt['count'] ? ' (' . (int)$rt['count'] . ')' : '' ?></a>
        <?= $q('Поддержка', 'c1-menu__a', 'Вопрос по поддержке «' . $G['name'] . '»: ') ?>
    </nav>
    <div class="c1-sub">
        <b>Приобретение продукта</b>
        <?= $q('Внедрение и настройка', 'c1-sub__a', 'Интересует внедрение и настройка «' . $G['name'] . '»: ') ?>
        <?= $q('Консультация по выбору', 'c1-sub__a', 'Помогите выбрать редакцию «' . $G['name'] . '»: ') ?>
    </div>

    <div class="c1-grid">
        <div class="c1-main">
            <div class="c1-text">
                <p>GoMark рекомендует приобретать «<?= gmcE($G['name']) ?>» вместе с установкой и настройкой: специалисты подберут редакцию, установят программу, обучат пользователей и возьмут на сопровождение.</p>
                <h3>Как приобрести электронную поставку</h3>
                <p>Выберите нужную позицию в прайс-листе ниже и нажмите «Заказать» — товар попадёт в корзину. Юрлицам и ИП выставим счёт с реквизитами организации, ИНН и КПП.</p>
                <p>После оплаты лицензия регистрируется на покупателя, а регистрационные данные и ссылки на дистрибутив приходят на e-mail, указанный в заказе.</p>
                <p>Передать продукт можно разными способами:</p>
                <ul>
                    <li>установим и активируем продукт на компьютере пользователя — удалённо или с выездом в Томске;</li>
                    <li>пришлём комплект поставки по электронной почте;</li>
                    <li>поможем зарегистрировать продукт в личном кабинете производителя.</li>
                </ul>
            </div>

            <section class="c1-price" id="c1-buy" data-lic>
                <h2 class="c1-price__t">Прайс-лист «<?= gmcE($G['name']) ?>»</h2>
                <div class="c1-tw">
                    <table class="c1-tbl">
                        <thead>
                            <tr><th class="c1-td-code"><span>Код</span></th><th class="c1-td-name"><span>Наименование</span></th><th class="c1-td-price"><span>Цены, ₽</span></th><th class="c1-td-cart"></th></tr>
                        </thead>
                        <tbody>
                            <tr class="c1-tr-sub"><td></td><td></td><td class="c1-td-price"><small>Рекоменд. розница</small></td><td></td></tr>
                            <?php foreach ($gmcLic['rows'] as $r): ?>
                                <tr data-lic-row="<?= (int)$r['id'] ?>">
                                    <td class="c1-td-code"><?= gmcE($r['art'] !== '' ? $r['art'] : (string)$r['id']) ?></td>
                                    <td class="c1-td-name"><?= gmcE($r['nm']) ?>. Электронная поставка</td>
                                    <td class="c1-td-price"><?php if ($r['price'] > 0): ?><?= number_format($r['price'], 0, ',', ' ') ?><?php if ($r['auth'] > 0): ?><small class="c1-auth">с аккаунтом <?= number_format($r['auth'], 0, ',', ' ') ?></small><?php endif; ?><?php else: ?><span class="c1-ask">по запросу</span><?php endif; ?></td>
                                    <td class="c1-td-cart">
                                        <?php if ($r['price'] > 0): ?>
                                            <button type="button" class="c1-order" data-lic-add="<?= (int)$r['id'] ?>"><span>Заказать</span><?= $chev ?></button>
                                            <a class="c1-order c1-order--in" href="<?= SITE_DIR ?>basket/" data-lic-step="<?= (int)$r['id'] ?>" hidden><span>В корзине <b data-lic-qty>1</b></span><?= $chev ?></a>
                                        <?php else: ?>
                                            <?= $q('<span>Запросить</span>' . $chev, 'c1-order', 'Подскажите цену: «' . $r['nm'] . '»') ?>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php if (!empty($G['files'])): ?><a class="c1-outline" href="<?= gmcE($G['files'][0]['src']) ?>" target="_blank" rel="noopener"><span>Прайс-лист</span><?= $chev ?></a><?php endif; ?>
            </section>

            <div class="c1-bottom"><?php include __DIR__ . '/part-bottom.php'; ?></div>
        </div>

        <aside class="c1-side">
            <div class="c1-sum">
                <div class="c1-sum__type">Программный продукт<?= $G['brand'] ? ' ' . gmcE($G['brand']) : '' ?></div>
                <?php if ($passport): ?>
                    <div class="c1-sum__info">
                        <?php foreach ($passport as $p): ?><div><span><?= gmcE($p['n']) ?>:</span><b><?= gmcE($p['v']) ?></b></div><?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <?php if ($suit): ?>
                    <div class="c1-sum__suit">
                        <?php foreach ($suit as $p): ?><div><span><?= gmcE($p['n']) ?>:</span><small><?= gmcE($p['v']) ?></small></div><?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <?php if ($gmcLic['min'] > 0): ?><div class="c1-sum__price">от <b><?= gmcMoney($gmcLic['min']) ?></b></div><?php endif; ?>
            </div>
            <div class="c1-links">
                <a class="c1-tile c1-tile--pri" href="#c1-buy" data-lic-go><b>Приобрести</b><span>Электронную поставку</span></a>
                <?= $q('<b>Заказать</b><span>Внедрение и настройку</span>', 'c1-tile c1-tile--out', 'Интересует внедрение и настройка «' . $G['name'] . '»: ') ?>
                <?= $q('<b>Консультация</b><span>По выбору редакции</span>', 'c1-tile c1-tile--out', 'Помогите выбрать редакцию «' . $G['name'] . '»: ') ?>
                <?= $q('Отправить запрос в GoMark', 'c1-tile c1-tile--plain', 'Вопрос по «' . $G['name'] . '»: ') ?>
            </div>
            <div class="c1-phone">
                <div class="c1-phone__t">Сопровождение</div>
                <ul><li>Телефон: <a href="tel:88003029979">8 800 302-99-79</a></li><li>Томск, специалисты GoMark</li></ul>
                <?= $q('Поддержка', 'c1-phone__btn', 'Нужна поддержка по «' . $G['name'] . '»: ') ?>
            </div>
        </aside>
    </div>
</div>
