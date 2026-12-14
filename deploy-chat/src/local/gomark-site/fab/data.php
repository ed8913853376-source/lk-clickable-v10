<?php
/**
 * GoMark: данные для помощника в плавающем окне — направления и услуги из инфоблока «Услуги» (ID 20).
 * JSON, кэш 1 час. Ничего не пишет.
 */
define('STOP_STATISTICS', true);
define('NO_AGENT_CHECK', true);
define('NOT_CHECK_PERMISSIONS', true);
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=600');

$cache = \Bitrix\Main\Data\Cache::createInstance();
$data = null;
if ($cache->initCache(3600, 'gm_fab_data_v1', '/gm_fab')) {
    $data = $cache->getVars();
} elseif ($cache->startDataCache() && \Bitrix\Main\Loader::includeModule('iblock')) {
    $secs = [];
    $rs = CIBlockSection::GetList(['SORT' => 'ASC'], ['IBLOCK_ID' => 20, 'ACTIVE' => 'Y', 'GLOBAL_ACTIVE' => 'Y', 'DEPTH_LEVEL' => 1], false, ['ID', 'CODE', 'NAME', 'DESCRIPTION']);
    while ($s = $rs->Fetch()) {
        $secs[(int)$s['ID']] = ['code' => $s['CODE'], 'name' => $s['NAME'], 'desc' => trim(strip_tags($s['DESCRIPTION'])), 'url' => '/services/' . $s['CODE'] . '/', 'items' => []];
    }
    $rs = CIBlockElement::GetList(['SORT' => 'ASC', 'ID' => 'ASC'], ['IBLOCK_ID' => 20, 'ACTIVE' => 'Y', 'ACTIVE_DATE' => 'Y', 'SECTION_GLOBAL_ACTIVE' => 'Y'], false, false, ['ID', 'CODE', 'NAME', 'IBLOCK_SECTION_ID', 'PREVIEW_TEXT', 'PROPERTY_PRICE']);
    while ($e = $rs->Fetch()) {
        $sid = (int)$e['IBLOCK_SECTION_ID'];
        if (isset($secs[$sid])) {
            $secs[$sid]['items'][] = ['name' => $e['NAME'], 'text' => trim(strip_tags($e['PREVIEW_TEXT'])), 'price' => trim((string)$e['PROPERTY_PRICE_VALUE']), 'url' => '/services/' . $e['CODE'] . '/'];
        }
    }
    $data = ['sections' => array_values($secs)];
    if (defined('BX_COMP_MANAGED_CACHE')) {
        $GLOBALS['CACHE_MANAGER']->StartTagCache('/gm_fab');
        $GLOBALS['CACHE_MANAGER']->RegisterTag('iblock_id_20');
        $GLOBALS['CACHE_MANAGER']->EndTagCache();
    }
    $cache->endDataCache($data);
}
echo json_encode($data ?: ['sections' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
