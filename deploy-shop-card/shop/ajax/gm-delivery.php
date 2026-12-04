<?php
/* GOMARK SHOP: расчёт доставки eDost для карточки товара.
   action=city&q=Ново  → подсказки городов (до 8);
   action=calc&id=<товар/предложение>&loc=<ID местоположения> → тарифы eDost (компания, способ, цена, срок), по цене. */
include_once __DIR__ . '/const.php';
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';

use Bitrix\Main\Loader;

header('Content-Type: application/json; charset=utf-8');
$out = static function ($a) {
    echo json_encode($a, JSON_UNESCAPED_UNICODE);
    die();
};
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !check_bitrix_sessid()) {
    $out(['ok' => false, 'error' => 'Обновите страницу и попробуйте ещё раз']);
}
if (!Loader::includeModule('sale') || !Loader::includeModule('catalog')) {
    $out(['ok' => false, 'error' => 'Расчёт недоступен']);
}
$action = (string)($_POST['action'] ?? '');

if ($action === 'city') {
    $q = trim((string)($_POST['q'] ?? ''));
    if (mb_strlen($q) < 2) {
        $out(['ok' => true, 'items' => []]);
    }
    $items = [];
    $res = \Bitrix\Sale\Location\LocationTable::getList([
        'filter' => ['=NAME.LANGUAGE_ID' => 'ru', '%=NAME.NAME' => $q . '%', '=TYPE.CODE' => ['CITY', 'VILLAGE']],
        'select' => ['ID', 'LNAME' => 'NAME.NAME', 'TCODE' => 'TYPE.CODE', 'LEFT_MARGIN', 'RIGHT_MARGIN'],
        'order' => ['TYPE.SORT' => 'ASC', 'SORT' => 'ASC', 'NAME.NAME' => 'ASC'],
        'limit' => 8,
    ]);
    while ($x = $res->fetch()) {
        /* регион для подписи */
        $reg = \Bitrix\Sale\Location\LocationTable::getList([
            'filter' => ['<LEFT_MARGIN' => $x['LEFT_MARGIN'], '>RIGHT_MARGIN' => $x['RIGHT_MARGIN'], '=NAME.LANGUAGE_ID' => 'ru', '=TYPE.CODE' => 'REGION'],
            'select' => ['RNAME' => 'NAME.NAME'],
            'limit' => 1,
        ])->fetch();
        $items[] = ['id' => (int)$x['ID'], 'name' => (string)$x['LNAME'], 'region' => $reg ? (string)$reg['RNAME'] : ''];
    }
    $out(['ok' => true, 'items' => $items]);
}

/* город покупателя по IP (служба геолокации Битрикса, SypexGeo) → местоположение магазина */
if ($action === 'geo') {
    $ip = \Bitrix\Main\Service\GeoIp\Manager::getRealIp();
    $res = $ip ? \Bitrix\Main\Service\GeoIp\Manager::getDataResult($ip, 'ru') : null;
    if (!$res || !$res->isSuccess()) {
        $out(['ok' => false]);
    }
    $g = $res->getGeoData();
    $cityName = trim((string)$g->cityName);
    if ($cityName === '') {
        $out(['ok' => false]);
    }
    $best = null;
    $q = \Bitrix\Sale\Location\LocationTable::getList([
        'filter' => ['=NAME.LANGUAGE_ID' => 'ru', '=NAME.NAME' => $cityName, '=TYPE.CODE' => ['CITY', 'VILLAGE']],
        'select' => ['ID', 'LNAME' => 'NAME.NAME', 'LEFT_MARGIN', 'RIGHT_MARGIN'],
        'order' => ['TYPE.SORT' => 'ASC', 'SORT' => 'ASC'],
        'limit' => 10,
    ]);
    while ($x = $q->fetch()) {
        $reg = \Bitrix\Sale\Location\LocationTable::getList([
            'filter' => ['<LEFT_MARGIN' => $x['LEFT_MARGIN'], '>RIGHT_MARGIN' => $x['RIGHT_MARGIN'], '=NAME.LANGUAGE_ID' => 'ru', '=TYPE.CODE' => 'REGION'],
            'select' => ['RNAME' => 'NAME.NAME'],
            'limit' => 1,
        ])->fetch();
        $item = ['id' => (int)$x['ID'], 'name' => (string)$x['LNAME'], 'region' => $reg ? (string)$reg['RNAME'] : '', 'auto' => true];
        if ($best === null) {
            $best = $item;
        }
        /* одноимённые города — берём тот, что в регионе из геолокации */
        if ($g->regionName && $item['region'] !== '' && mb_stripos($item['region'], preg_replace('/\s*(область|край|республика)\s*/iu', '', (string)$g->regionName)) !== false) {
            $best = $item;
            break;
        }
    }
    $out($best ? ['ok' => true, 'city' => $best] : ['ok' => false]);
}

if ($action === 'calc') {
    $id = (int)($_POST['id'] ?? 0);
    $loc = (int)($_POST['loc'] ?? 0);
    $qty = max(1, (int)($_POST['q'] ?? 1));
    if ($id <= 0 || $loc <= 0) {
        $out(['ok' => false, 'error' => 'Выберите город']);
    }
    $f = $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/edost.delivery/classes/general/delivery_edost.php';
    if (!is_file($f)) {
        $out(['ok' => false, 'error' => 'Расчёт недоступен']);
    }
    Loader::includeModule('edost.delivery');
    require_once $f;
    $p = CCatalogProduct::GetByID($id);
    $weight = (float)($p['WEIGHT'] ?? 0);
    if ($weight <= 0) {
        $weight = 1000; /* вес не заполнен — считаем как 1 кг */
    }
    global $USER;
    $groups = is_object($USER) ? $USER->GetUserGroupArray() : [2];
    $op = CCatalogProduct::GetOptimalPrice($id, 1, $groups, 'N', [], SITE_ID);
    $price = (float)($op['RESULT_PRICE']['DISCOUNT_PRICE'] ?? 0);

    $cache = \Bitrix\Main\Data\Cache::createInstance();
    $key = 'gmdeliv_' . md5(implode('|', [$loc, $weight * $qty, round($price * $qty), $p['LENGTH'] ?? 0, $p['WIDTH'] ?? 0, $p['HEIGHT'] ?? 0, $qty]));
    if ($cache->initCache(3600, $key, '/gm_delivery')) {
        $out($cache->getVars());
    }
    $cfg = CDeliveryEDOST::GetEdostConfig(SITE_ID);
    $r = CDeliveryEDOST::EdostCalculate([
        'LOCATION_TO' => $loc,
        'WEIGHT' => $weight,
        'PRICE' => $price,
        'LENGTH' => (float)($p['LENGTH'] ?? 0),
        'WIDTH' => (float)($p['WIDTH'] ?? 0),
        'HEIGHT' => (float)($p['HEIGHT'] ?? 0),
        'QUANTITY' => $qty,
        'CART' => 'N',
        'SITE_ID' => SITE_ID,
    ], $cfg);
    /* показываем только тарифы, включённые в службе доставки сайта (иначе при оформлении их не будет) */
    $active = [];
    $ps = \Bitrix\Sale\Delivery\Services\Table::getList(['filter' => ['=ACTIVE' => 'Y', '%=CODE' => 'edost:%'], 'select' => ['CODE', 'PARENT_ID']]);
    while ($x = $ps->fetch()) {
        $active[(int)substr($x['CODE'], 6)] = true;
    }
    $list = [];
    foreach ((array)($r['data'] ?? []) as $d) {
        $pr = (float)($d['price'] ?? -1);
        if ($pr < 0 || ($active && empty($active[(int)($d['profile'] ?? -1)]))) {
            continue;
        }
        $list[] = [
            'company' => trim((string)($d['company'] ?? '')),
            'name' => trim((string)($d['name'] ?? '')),
            'price' => $pr,
            'day' => trim((string)($d['day'] ?? '')),
            'office' => ($d['format'] ?? '') === 'office',
        ];
    }
    usort($list, static function ($a, $b) { return $a['price'] <=> $b['price']; });
    /* свои способы магазина (самовывоз, курьер) — если разрешены для этого города */
    $own = [];
    /* самовывоз и курьер GoMark — только Томск (в настройках службы они сейчас разрешены на всю Россию) */
    $locRow = \Bitrix\Sale\Location\LocationTable::getList(['filter' => ['=ID' => $loc, '=NAME.LANGUAGE_ID' => 'ru'], 'select' => ['CODE', 'LNAME' => 'NAME.NAME']])->fetch();
    $locCode = ($locRow && mb_strtolower(trim($locRow['LNAME'])) === 'томск') ? (string)$locRow['CODE'] : '';
    $sv = \Bitrix\Sale\Delivery\Services\Table::getList(['filter' => ['=ACTIVE' => 'Y', '=CLASS_NAME' => '\\Bitrix\\Sale\\Delivery\\Services\\Configurable'], 'select' => ['ID', 'NAME', 'CONFIG']]);
    while ($locCode !== '' && ($x = $sv->fetch())) {
        $rs = \Bitrix\Sale\Internals\ServiceRestrictionTable::getList(['filter' => ['=SERVICE_ID' => $x['ID']]]);
        $okSite = false; $okLoc = true;
        while ($rr = $rs->fetch()) {
            if (strpos($rr['CLASS_NAME'], 'BySite') !== false) {
                $okSite = in_array(SITE_ID, (array)($rr['PARAMS']['SITE_ID'] ?? []), true);
            }
            if (strpos($rr['CLASS_NAME'], 'ByLocation') !== false) {
                $okLoc = \Bitrix\Sale\Delivery\Restrictions\ByLocation::check($locCode, (array)$rr['PARAMS'], (int)$x['ID']);
            }
        }
        if ($okSite && $okLoc) {
            $own[] = ['company' => 'GoMark', 'name' => (string)$x['NAME'] . (mb_stripos($x['NAME'], 'самовывоз') !== false ? ' — Томск' : ' по Томску'), 'price' => (float)($x['CONFIG']['MAIN']['PRICE'] ?? 0), 'day' => '', 'office' => false, 'own' => true];
        }
    }
    usort($own, static function ($a, $b) { return $a['price'] <=> $b['price']; });
    $list = array_merge($own, $list);
    $res = ['ok' => true, 'items' => array_slice($list, 0, 8 + count($own)), 'total' => count($list)];
    if (!$list) {
        $res = ['ok' => false, 'error' => 'В этот город автоматический расчёт недоступен — уточним у менеджера'];
    }
    $cache->startDataCache();
    $cache->endDataCache($res);
    $out($res);
}

$out(['ok' => false, 'error' => 'Неизвестное действие']);
