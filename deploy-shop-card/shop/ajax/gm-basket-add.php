<?php
/* GOMARK SHOP: добавление товара в корзину из карточки gm_card_* */
include_once __DIR__ . '/const.php';
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';

use Bitrix\Main\Loader;

header('Content-Type: application/json; charset=utf-8');
$id = (int)($_POST['id'] ?? 0);
$q = max(1, (int)($_POST['q'] ?? 1));
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !check_bitrix_sessid() || $id <= 0) {
    echo json_encode(['ok' => false, 'error' => 'Обновите страницу и попробуйте ещё раз'], JSON_UNESCAPED_UNICODE);
    die();
}
Loader::includeModule('catalog');
Loader::includeModule('sale');

$siteId = SITE_ID;
$basket = \Bitrix\Sale\Basket::loadItemsForFUser(\Bitrix\Sale\Fuser::getId(), $siteId);
$r = \Bitrix\Catalog\Product\Basket::addProductToBasket($basket, ['PRODUCT_ID' => $id, 'QUANTITY' => $q], ['SITE_ID' => $siteId]);
if ($r->isSuccess()) {
    $s = $basket->save();
    if ($s->isSuccess()) {
        echo json_encode(['ok' => true, 'site' => $siteId, 'count' => count($basket->getQuantityList())]);
        die();
    }
    $r = $s;
}
echo json_encode(['ok' => false, 'site' => $siteId, 'error' => implode('; ', $r->getErrorMessages())], JSON_UNESCAPED_UNICODE);
die();
