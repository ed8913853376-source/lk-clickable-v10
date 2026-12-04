<?php
/* GOMARK SHOP: данные для шаблонов карточки gm_card_1 / gm_card_2 (подключается из result_modifier.php) */
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Main\Loader;

Loader::includeModule('iblock');
Loader::includeModule('catalog');

global $USER;

$ID = (int)$arResult['ID'];
$IB = (int)$arResult['IBLOCK_ID'];

$gmImg = static function ($f, $w = 1000, $h = 1000) {
    $f = is_array($f) ? (int)($f['ID'] ?? 0) : (int)$f;
    if (!$f) {
        return '';
    }
    $r = CFile::ResizeImageGet($f, ['width' => $w, 'height' => $h], BX_RESIZE_IMAGE_PROPORTIONAL, true);
    return $r['src'] ?? (string)CFile::GetPath($f);
};

$GM = [
    'name' => (string)($arResult['~NAME'] ?? $arResult['NAME']),
    'article' => '',
    'brand' => '',
    'warranty' => '',
    'photos' => [],
    'props' => [],
    'files' => [],
    'offers' => [],
    'tree' => [],
    'rail' => [],
    'desc' => '',
    'short' => '',
    'section' => null,
    'tags' => [],
    'forms' => [],
];

/* ---------- фото ---------- */
$photoIds = [];
foreach (['DETAIL_PICTURE', 'PREVIEW_PICTURE'] as $k) {
    $v = $arResult[$k] ?? null;
    $v = is_array($v) ? (int)($v['ID'] ?? 0) : (int)$v;
    if ($v) {
        $photoIds[] = $v;
    }
}

/* ---------- свойства товара ---------- */
$skip = [
    'MINIMUM_PRICE', 'MAXIMUM_PRICE', 'STORES_FILTER', 'FILES', 'KOD_POSTAVSHCHIKA', 'BLOG_POST_ID',
    'CML2_TRAITS', 'CML2_TAXES', 'CML2_BASE_UNIT', 'SSYLKA_NA_SAYT', 'NAIMENOVANIE_PROIZVODITELYA',
    'MORE_PHOTO', 'POPUP_VIDEO', 'CML2_ATTRIBUTES', 'HIT', 'IN_STOCK', 'LINK_REGION', 'VIDEO', 'VIDEO_YOUTUBE',
    /* служебные: оформление Аспро, витрина mag1c, шаблон карточки, дубль производителя */
    'style_fon', 'style_fon_for_photo', 'BNR_TOP_BG', 'NOMER_TELEFONA', 'GM_CARD', 'BRAND',
    'ZNACHOK_NA_VEB_VITRINE_MAG1C', 'ISKLYUCHIT_IZ_PUBLIKATSII_NA_VEB_VITRINE_MAG1C',
    'ZNACHOK_NA_VEB_VITRINE_MAG1C_DEYSTVUET_DO', 'POYASNENIE_K_ZNACHKU_NA_VEB_VITRINE_MAG1C',
    'EXTENDED_REVIEWS_COUNT', 'EXTENDED_REVIEWS_RAITING', 'vote_count', 'vote_sum', 'rating', 'OSTATOK', 'TSVET_STAROY_TSENY', 'TSVET_TSENY', 'TSVET_TSENY_SO_SKIDKOY', 'RAZMESHCHENIE_NA_SAYTE',
];
$articleCodes = ['CML2_ARTICLE1', 'CML2_ARTICLE', 'ARTICLE', 'ARTIKUL'];
$brandCodes = ['CML2_MANUFACTURER', 'BREND', 'BRAND_NAME', 'BRAND'];
$props = [];
$pr = CIBlockElement::GetProperty($IB, $ID, ['sort' => 'asc'], []);
while ($p = $pr->Fetch()) {
    $code = (string)$p['CODE'];
    $val = $p['VALUE_ENUM'] ?: $p['VALUE'];
    if ($val === '' || $val === null || $val === false || is_array($val)) {
        continue;
    }
    if ($p['PROPERTY_TYPE'] === 'F') {
        if ($code === 'FILES') {
            $fa = CFile::GetFileArray((int)$val);
            if ($fa) {
                $GM['files'][] = ['name' => $fa['ORIGINAL_NAME'] ?: $fa['FILE_NAME'], 'src' => $fa['SRC'], 'size' => (int)$fa['FILE_SIZE']];
            }
        } elseif (stripos($code, 'PHOTO') !== false) {
            $photoIds[] = (int)$val;
        }
        continue;
    }
    if (in_array($code, $articleCodes, true)) {
        if ($GM['article'] === '') {
            $GM['article'] = (string)$val;
        }
        continue;
    }
    if (in_array($code, $brandCodes, true) && $GM['brand'] === '' && !is_numeric($val)) {
        $GM['brand'] = (string)$val;
    }
    if (strpos($code, 'GARANT') === 0 && $GM['warranty'] === '') {
        $GM['warranty'] = (string)$val;
    }
    if (in_array($code, $skip, true) || strpos($code, 'BNR_') === 0 || strpos($code, 'ISKLYUCH') === 0) {
        continue;
    }
    if (in_array($p['PROPERTY_TYPE'], ['E', 'G'], true) || ($p['USER_TYPE'] && $p['USER_TYPE'] !== 'HTML')) {
        continue;
    }
    $v = trim(strip_tags((string)$val));
    if ($v === '') {
        continue;
    }
    if (isset($props[$code])) {
        $props[$code]['v'] .= ', ' . $v;
    } else {
        $props[$code] = ['n' => trim((string)$p['NAME']), 'v' => $v];
    }
}
/* служебные количества («В наличии 1000») в характеристики не выводим */
$props = array_filter($props, static function ($p) { return !preg_match('/^(в наличии|наличие|остаток)$/iu', trim((string)$p['n'])); });
$GM['props'] = array_values($props);

/* ---------- торговые предложения ---------- */
$groups = is_object($USER) ? $USER->GetUserGroupArray() : [2];
$priceOf = static function ($pid) use ($groups) {
    $res = CCatalogProduct::GetOptimalPrice($pid, 1, $groups, 'N', [], SITE_ID);
    $rp = $res['RESULT_PRICE'] ?? [];
    $cp = CCatalogProduct::GetByID($pid);
    return [
        'price' => (float)($rp['DISCOUNT_PRICE'] ?? 0),
        'base' => (float)($rp['BASE_PRICE'] ?? 0),
        'qty' => (float)($cp['QUANTITY'] ?? 0),
        'avail' => (($cp['AVAILABLE'] ?? 'N') === 'Y'),
    ];
};

/* цена для авторизованных — показываем гостю «Войдите, и станет дешевле» */
$isGuest = !(is_object($USER) && $USER->IsAuthorized());
$authGroups = array_values(array_unique(array_merge(array_map('intval', $groups), [2, 6])));
$authOf = static function ($pid) use ($authGroups) {
    $res = CCatalogProduct::GetOptimalPrice($pid, 1, $authGroups, 'N', [], SITE_ID);
    return (float)($res['RESULT_PRICE']['DISCOUNT_PRICE'] ?? 0);
};

$offers = [];
$treeNames = [];
$sku = CCatalogSku::GetInfoByProductIBlock($IB);
if ($sku) {
    $res = CIBlockElement::GetList(
        ['SORT' => 'ASC', 'ID' => 'ASC'],
        ['IBLOCK_ID' => $sku['IBLOCK_ID'], 'ACTIVE' => 'Y', 'PROPERTY_' . $sku['SKU_PROPERTY_ID'] => $ID],
        false,
        false,
        ['ID', 'IBLOCK_ID', 'NAME', 'DETAIL_PICTURE', 'PREVIEW_PICTURE']
    );
    while ($ob = $res->GetNextElement()) {
        $f = $ob->GetFields();
        $o = ['id' => (int)$f['ID'], 'pv' => [], 'img' => ''];
        foreach ($ob->GetProperties() as $c => $p) {
            $isService = in_array($c, ['OSTATOK', 'CML2_LINK'], true) || strpos($c, 'STORES') === 0 || strpos($c, 'CML2_') === 0;
            if (!$isService && $p['PROPERTY_TYPE'] === 'L' && $p['MULTIPLE'] === 'N' && $p['VALUE'] !== '' && $p['VALUE'] !== null && $p['VALUE'] !== false) {
                $o['pv'][$c] = (string)$p['VALUE'];
                $treeNames[$c] = (string)$p['NAME'];
            }
            if ($c === 'MORE_PHOTO' && !empty($p['VALUE'])) {
                $v = is_array($p['VALUE']) ? reset($p['VALUE']) : $p['VALUE'];
                $o['img'] = $gmImg($v);
                $o['thumb'] = $gmImg($v, 120, 160);
            }
        }
        if ($o['img'] === '' && ($f['DETAIL_PICTURE'] || $f['PREVIEW_PICTURE'])) {
            $o['img'] = $gmImg($f['DETAIL_PICTURE'] ?: $f['PREVIEW_PICTURE']);
            $o['thumb'] = $gmImg($f['DETAIL_PICTURE'] ?: $f['PREVIEW_PICTURE'], 120, 160);
        }
        $o += $priceOf((int)$f['ID']);
        $ap = $isGuest ? $authOf((int)$f['ID']) : 0;
        $o['auth'] = ($ap > 0 && $ap < $o['price'] - 0.5) ? $ap : 0;
        $offers[] = $o;
    }
}
if (!$offers) {
    $o = ['id' => $ID, 'pv' => [], 'img' => ''] + $priceOf($ID);
    $ap = $isGuest ? $authOf($ID) : 0;
    $o['auth'] = ($ap > 0 && $ap < $o['price'] - 0.5) ? $ap : 0;
    $offers[] = $o;
}

/* рейтинг (свойства отзывов Аспро) и сколько раз купили (оплаченные и неотменённые заказы) */
$rv = (float)str_replace(',', '.', (string)($arResult['PROPERTIES']['EXTENDED_REVIEWS_RAITING']['VALUE'] ?? ''));
$rc = (int)($arResult['PROPERTIES']['EXTENDED_REVIEWS_COUNT']['VALUE'] ?? 0);
$GM['rating'] = ['value' => $rv > 0 ? min(5, $rv) : 0, 'count' => $rc];
$GM['bought'] = 0;
$pids = array_map(static function ($o) { return (int)$o['id']; }, $offers);
$pids[] = (int)$ID;
$pids = array_values(array_unique(array_filter($pids)));
if ($pids && \Bitrix\Main\Loader::includeModule('sale')) {
    global $DB;
    $q = $DB->Query('SELECT COUNT(DISTINCT b.ORDER_ID) C FROM b_sale_basket b INNER JOIN b_sale_order o ON o.ID = b.ORDER_ID WHERE b.ORDER_ID > 0 AND o.CANCELED <> \'Y\' AND b.PRODUCT_ID IN (' . implode(',', $pids) . ')');
    if ($q && ($row = $q->Fetch())) {
        $GM['bought'] = (int)$row['C'];
    }
}

/* дерево выбора: свойства, которые отличаются у предложений */
$tree = [];
if (count($offers) > 1) {
    $vals = [];
    foreach ($offers as $o) {
        foreach ($o['pv'] as $c => $v) {
            $vals[$c][$v] = true;
        }
    }
    foreach ($vals as $c => $vs) {
        $with = 0;
        foreach ($offers as $o) {
            if (isset($o['pv'][$c])) {
                $with++;
            }
        }
        if (count($vs) > 1 || $with < count($offers)) {
            $list = array_keys($vs);
            if ($with < count($offers)) {
                array_unshift($list, 'Без');
            }
            $tree[$c] = ['name' => $treeNames[$c] ?? $c, 'values' => array_values(array_unique($list))];
        }
    }
    foreach ($offers as &$o) {
        foreach ($tree as $c => $t) {
            if (!isset($o['pv'][$c])) {
                $o['pv'][$c] = 'Без';
            }
        }
        $o['pv'] = array_intersect_key($o['pv'], $tree);
    }
    unset($o);
} else {
    foreach ($offers as &$o) {
        $o['pv'] = [];
    }
    unset($o);
}
/* подпись предложения и картинки для плиток вариантов */
$shortName = static function ($name) {
    if (preg_match('/\(([^)]+)\)/u', $name, $m)) {
        return $m[1];
    }
    if (preg_match('/накопител/iu', $name)) {
        return 'ФН';
    }
    return $name;
};
foreach ($offers as &$o) {
    $parts = [];
    $first = true;
    foreach ($tree as $c => $t) {
        $v = $o['pv'][$c] ?? '';
        $parts[] = ($first && $v !== 'Без') ? $v : ($shortName($t['name']) . ': ' . ($v === 'Без' ? 'без' : $v));
        $first = false;
    }
    $o['label'] = $parts ? implode(' · ', $parts) : '';
    $o['thumb'] = $o['thumb'] ?? '';
}
unset($o);
foreach ($tree as $c => &$t) {
    $imgs = [];
    foreach ($t['values'] as $v) {
        foreach ($offers as $o) {
            if (($o['pv'][$c] ?? '') === $v && $o['thumb'] !== '') {
                $imgs[$v] = $o['thumb'];
                break;
            }
        }
    }
    $t['imgs'] = (count($imgs) === count($t['values']) && count(array_unique($imgs)) > 1) ? $imgs : [];
}
unset($t);
$GM['tree'] = $tree;
$GM['offers'] = $offers;
$GM['offerIblock'] = ($sku && count($offers) && $offers[0]['id'] !== $ID) ? (int)$sku['IBLOCK_ID'] : $IB;

/* предложение по умолчанию: из OID, иначе первое в наличии с ценой, иначе первое с ценой */
$def = 0;
$oid = (int)($arParams['OID'] ?? 0);
foreach ($offers as $i => $o) {
    if ($oid && $o['id'] === $oid) {
        $def = $i;
        break;
    }
}
if (!$oid) {
    $found = false;
    foreach ($offers as $i => $o) {
        if ($o['price'] > 0 && $o['avail']) {
            $def = $i;
            $found = true;
            break;
        }
    }
    if (!$found) {
        foreach ($offers as $i => $o) {
            if ($o['price'] > 0) {
                $def = $i;
                break;
            }
        }
    }
}
$GM['def'] = $def;

/* фото: товар + фото предложений */
foreach ($offers as $o) {
    if ($o['img'] !== '') {
        $GM['offerPhotos'][] = $o['img'];
    }
}
foreach (array_unique(array_filter($photoIds)) as $fid) {
    $big = $gmImg($fid, 1000, 1000);
    if ($big !== '') {
        $GM['photos'][] = ['big' => $big, 'thumb' => $gmImg($fid, 160, 160)];
    }
}

/* ---------- раздел, теги, похожие ---------- */
$secId = (int)$arResult['IBLOCK_SECTION_ID'];
if ($secId) {
    $s = CIBlockSection::GetList([], ['ID' => $secId, 'IBLOCK_ID' => $IB], false, ['ID', 'NAME', 'SECTION_PAGE_URL', 'IBLOCK_SECTION_ID'])->GetNext();
    if ($s) {
        $GM['section'] = ['name' => $s['~NAME'], 'url' => $s['~SECTION_PAGE_URL']];
        $parent = (int)$s['IBLOCK_SECTION_ID'];
        $tr = CIBlockSection::GetList(['SORT' => 'ASC', 'NAME' => 'ASC'], ['IBLOCK_ID' => $IB, 'ACTIVE' => 'Y', 'GLOBAL_ACTIVE' => 'Y', 'SECTION_ID' => $parent ?: false, 'CNT_ACTIVE' => 'Y'], true, ['ID', 'NAME', 'SECTION_PAGE_URL']);
        while ($t = $tr->GetNext()) {
            if ((int)$t['ID'] !== $secId && (int)$t['ELEMENT_CNT'] > 0) {
                $GM['tags'][] = ['name' => $t['~NAME'], 'url' => $t['~SECTION_PAGE_URL']];
            }
        }
    }
    $r = CIBlockElement::GetList(
        ['SORT' => 'ASC', 'ID' => 'DESC'],
        ['IBLOCK_ID' => $IB, 'ACTIVE' => 'Y', 'SECTION_ID' => $secId, '!ID' => $ID],
        false,
        ['nTopCount' => 10],
        ['ID', 'IBLOCK_ID', 'NAME', 'DETAIL_PAGE_URL', 'PREVIEW_PICTURE', 'DETAIL_PICTURE', 'PROPERTY_MINIMUM_PRICE']
    );
    while ($e = $r->GetNext()) {
        $pic = $e['PREVIEW_PICTURE'] ?: $e['DETAIL_PICTURE'];
        if (!$pic) { /* нет своей картинки: доп. фото товара, затем фото первого предложения */
            $mp = CIBlockElement::GetProperty($IB, $e['ID'], ['sort' => 'asc'], ['CODE' => 'MORE_PHOTO'])->Fetch();
            if ($mp && $mp['VALUE']) { $pic = $mp['VALUE']; }
        }
        if (!$pic) {
            $of = CIBlockElement::GetList(['SORT' => 'ASC', 'ID' => 'ASC'], ['IBLOCK_ID' => 54, 'PROPERTY_907' => $e['ID'], 'ACTIVE' => 'Y', [
                'LOGIC' => 'OR', ['!PREVIEW_PICTURE' => false], ['!DETAIL_PICTURE' => false]]], false, ['nTopCount' => 1], ['ID', 'PREVIEW_PICTURE', 'DETAIL_PICTURE'])->Fetch();
            if ($of) { $pic = $of['PREVIEW_PICTURE'] ?: $of['DETAIL_PICTURE']; }
        }
        $GM['rail'][] = [
            'name' => $e['~NAME'],
            'url' => $e['~DETAIL_PAGE_URL'],
            'img' => $pic ? $gmImg($pic, 400, 400) : '',
            'price' => (float)$e['PROPERTY_MINIMUM_PRICE_VALUE'],
        ];
    }
    /* товары с фото — вперёд */
    usort($GM['rail'], static function ($a, $b) { return (int)!$a['img'] - (int)!$b['img']; });
}

/* ---------- «Рекомендуем»: популярные товары из других разделов ---------- */
$GM['recs'] = [];
$rf = ['IBLOCK_ID' => $IB, 'ACTIVE' => 'Y', '!ID' => $ID, '!PREVIEW_PICTURE' => false];
if ($secId) {
    $rf['!SECTION_ID'] = $secId;
}
$r = CIBlockElement::GetList(['SHOW_COUNTER' => 'DESC', 'SORT' => 'ASC'], $rf, false, ['nTopCount' => 12], ['ID', 'IBLOCK_ID', 'NAME', 'DETAIL_PAGE_URL', 'PREVIEW_PICTURE', 'PROPERTY_MINIMUM_PRICE']);
while ($e = $r->GetNext()) {
    $GM['recs'][] = [
        'name' => $e['~NAME'],
        'url' => $e['~DETAIL_PAGE_URL'],
        'img' => $gmImg($e['PREVIEW_PICTURE'], 400, 400),
        'price' => (float)$e['PROPERTY_MINIMUM_PRICE_VALUE'],
    ];
}

/* ---------- тексты ---------- */
$GM['desc'] = (string)($arResult['~DETAIL_TEXT'] ?? '');
$GM['short'] = trim(strip_tags((string)($arResult['~PREVIEW_TEXT'] ?? '')));
if ($GM['desc'] === '' && $GM['short'] !== '') {
    $GM['desc'] = htmlspecialcharsbx($GM['short']);
}
if ($GM['short'] === '' && $GM['desc'] !== '') {
    $GM['short'] = TruncateText(trim(strip_tags($GM['desc'])), 180);
}

/* ---------- оплата и доставка из настроек магазина ---------- */
$GM['pay'] = [];
$GM['deliv'] = ['own' => [], 'tk' => []];
if (Loader::includeModule('sale')) {
    $r = \Bitrix\Sale\PaySystem\Manager::getList(['filter' => ['=ACTIVE' => 'Y'], 'select' => ['ID', 'NAME', 'ACTION_FILE'], 'order' => ['SORT' => 'ASC']]);
    while ($x = $r->fetch()) {
        if ($x['ACTION_FILE'] === 'inner' || mb_stripos($x['NAME'], 'бонус') !== false) {
            continue;
        }
        $GM['pay'][] = (string)$x['NAME'];
    }
    $r = \Bitrix\Sale\Delivery\Services\Table::getList(['filter' => ['=ACTIVE' => 'Y'], 'select' => ['ID', 'NAME', 'CLASS_NAME'], 'order' => ['SORT' => 'ASC']]);
    while ($x = $r->fetch()) {
        $cls = (string)$x['CLASS_NAME'];
        if (strpos($cls, 'Configurable') !== false) {
            $rs = \Bitrix\Sale\Internals\ServiceRestrictionTable::getList(['filter' => ['=SERVICE_ID' => $x['ID'], '=SERVICE_TYPE' => 0]]);
            $ok = false;
            while ($q = $rs->fetch()) {
                if (strpos($q['CLASS_NAME'], 'BySite') !== false && in_array(SITE_ID, (array)($q['PARAMS']['SITE_ID'] ?? []), true)) {
                    $ok = true;
                }
            }
            if ($ok) {
                $GM['deliv']['own'][] = (string)$x['NAME'];
            }
        } elseif (strpos($cls, 'AutomaticProfile') !== false && mb_stripos($x['NAME'], 'почту') === false) {
            $n = trim(preg_replace('/\s*\(.*$/u', '', $x['NAME']));
            $n = preg_replace('/^EMS\s+/u', '', $n);
            if ($n !== '' && !preg_match('/^(Доставка курьером|Самовывоз|Постамат)$/u', $n)) {
                $GM['deliv']['tk'][$n] = $n;
            }
        }
    }
    $GM['deliv']['own'] = array_values(array_unique($GM['deliv']['own']));
    $GM['deliv']['tk'] = array_values($GM['deliv']['tk']);
}

/* ---------- веб-формы Аспро текущего сайта ---------- */
if (Loader::includeModule('form')) {
    foreach (['question', 'callback', 'feedback'] as $k) {
        $fr = CForm::GetBySID('aspro_premier_' . $k . '_' . SITE_ID)->Fetch();
        if ($fr) {
            $GM['forms'][$k] = (int)$fr['ID'];
        }
    }
}

$arResult['GM'] = $GM;
