<?php
/* GOMARK SHOP: данные для шапки — баланс лицевого счёта пользователя и число выполненных заказов магазина */
define('STOP_STATISTICS', true);
define('NO_AGENT_CHECK', true);
define('PUBLIC_AJAX_MODE', true);
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
global $USER;
$out = ['auth' => false, 'balance' => null, 'orders' => 0];
if (\Bitrix\Main\Loader::includeModule('sale')) {
    if (is_object($USER) && $USER->IsAuthorized()) {
        $out['auth'] = true;
        $acc = CSaleUserAccount::GetByUserID((int)$USER->GetID(), 'RUB');
        $out['balance'] = $acc ? round((float)$acc['CURRENT_BUDGET'], 2) : 0.0;
    }
    $cache = \Bitrix\Main\Data\Cache::createInstance();
    if ($cache->initCache(3600, 'gm_shop_orders_done', '/gm_header')) {
        $out['orders'] = (int)$cache->getVars();
    } elseif ($cache->startDataCache()) {
        $r = \Bitrix\Sale\Internals\OrderTable::getList(['filter' => ['=CANCELED' => 'N', '=PAYED' => 'Y'], 'select' => ['CNT'], 'runtime' => [new \Bitrix\Main\Entity\ExpressionField('CNT', 'COUNT(*)')]])->fetch();
        $out['orders'] = (int)($r['CNT'] ?? 0);
        $cache->endDataCache($out['orders']);
    }
}
echo json_encode($out, JSON_UNESCAPED_UNICODE);
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_after.php';
