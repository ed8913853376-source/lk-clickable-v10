<?php
/* GOMARK SHOP: добавление товара в корзину из карточки gm_card_* */
define('STOP_STATISTICS', true);
define('NO_AGENT_CHECK', true);
define('NOT_CHECK_PERMISSIONS', true);
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';

header('Content-Type: application/json; charset=utf-8');
$id = (int)($_POST['id'] ?? 0);
$q = max(1, (int)($_POST['q'] ?? 1));
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !check_bitrix_sessid() || $id <= 0) {
    echo json_encode(['ok' => false, 'error' => 'Обновите страницу и попробуйте ещё раз']);
    die();
}
\Bitrix\Main\Loader::includeModule('catalog');
\Bitrix\Main\Loader::includeModule('sale');
$r = \Bitrix\Catalog\Product\Basket::addProduct(['PRODUCT_ID' => $id, 'QUANTITY' => $q], ['USE_MERGE' => 'Y']);
if ($r->isSuccess()) {
    echo json_encode(['ok' => true]);
} else {
    echo json_encode(['ok' => false, 'error' => implode('; ', $r->getErrorMessages())], JSON_UNESCAPED_UNICODE);
}
die();
