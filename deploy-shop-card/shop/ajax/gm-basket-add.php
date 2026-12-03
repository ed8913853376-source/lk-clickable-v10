<?php
/* GOMARK SHOP: корзина для карточки gm_card_*: add — добавить, set — задать количество (0 — убрать), get — сколько в корзине */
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
Loader::includeModule('catalog');
Loader::includeModule('sale');

$action = (string)($_POST['action'] ?? 'add');
$id = (int)($_POST['id'] ?? 0);
$siteId = SITE_ID;
$basket = \Bitrix\Sale\Basket::loadItemsForFUser(\Bitrix\Sale\Fuser::getId(), $siteId);

$qtyOf = static function ($basket) {
    $map = [];
    foreach ($basket as $item) {
        if ($item->canBuy() && !$item->isDelay()) {
            $pid = (int)$item->getProductId();
            $map[$pid] = ($map[$pid] ?? 0) + (float)$item->getQuantity();
        }
    }
    return $map;
};

if ($action === 'get') {
    $map = $qtyOf($basket);
    $out(['ok' => true, 'items' => (object)$map, 'count' => count($map)]);
}

if ($id <= 0) {
    $out(['ok' => false, 'error' => 'Не выбран товар']);
}

if ($action === 'set') {
    $q = max(0, (int)($_POST['q'] ?? 0));
    $found = null;
    foreach ($basket as $item) {
        if ((int)$item->getProductId() === $id && !$item->isDelay()) {
            $found = $item;
            break;
        }
    }
    if ($found) {
        $r = ($q === 0) ? $found->delete() : $found->setField('QUANTITY', $q);
    } elseif ($q > 0) {
        $r = \Bitrix\Catalog\Product\Basket::addProductToBasket($basket, ['PRODUCT_ID' => $id, 'QUANTITY' => $q], ['SITE_ID' => $siteId]);
    } else {
        $r = new \Bitrix\Main\Result();
    }
} else {
    $q = max(1, (int)($_POST['q'] ?? 1));
    $r = \Bitrix\Catalog\Product\Basket::addProductToBasket($basket, ['PRODUCT_ID' => $id, 'QUANTITY' => $q], ['SITE_ID' => $siteId]);
}

if ($r->isSuccess()) {
    $s = $basket->save();
    if ($s->isSuccess()) {
        $map = $qtyOf($basket);
        $out(['ok' => true, 'qty' => (float)($map[$id] ?? 0), 'count' => count($map)]);
    }
    $r = $s;
}
$out(['ok' => false, 'error' => implode('; ', $r->getErrorMessages())]);
