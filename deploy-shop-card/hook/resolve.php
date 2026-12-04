<?php
/* GOMARK SHOP: какой шаблон детальной страницы показать товару.
   Порядок: ?gmcard=0..5 (предпросмотр) → свойство товара GM_CARD → поле раздела UF_GM_CARD (с наследованием вверх) → стандартная Aspro.
   Возвращает 'gm_card_1', 'gm_card_2', 'gm_card_3', 'gm_card_4', 'gm_card_5' или '' (стандартная карточка Aspro). */
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    exit;
}
if (!function_exists('gmCardResolve')) {
    function gmCardResolve(array $vars)
    {
        $map = ['market' => 'gm_card_1', 'usmall' => 'gm_card_2', 'license' => 'gm_card_3', 'soft1c' => 'gm_card_4', 'config' => 'gm_card_5', 'aspro' => ''];
        if (isset($_GET['gmcard']) && in_array($_GET['gmcard'], ['0', '1', '2', '3', '4', '5'], true)) {
            return ['0' => '', '1' => 'gm_card_1', '2' => 'gm_card_2', '3' => 'gm_card_3', '4' => 'gm_card_4', '5' => 'gm_card_5'][$_GET['gmcard']];
        }
        if (!\Bitrix\Main\Loader::includeModule('iblock')) {
            return '';
        }
        $IB = 53;
        $id = (int)($vars['ELEMENT_ID'] ?? 0);
        $code = (string)($vars['ELEMENT_CODE'] ?? '');
        if (!$id && $code === '') {
            return '';
        }
        $cache = \Bitrix\Main\Data\Cache::createInstance();
        $key = 'gmcard_' . $id . '_' . md5($code);
        if ($cache->initCache(86400, $key, '/gm_card_resolve')) {
            return (string)$cache->getVars();
        }
        $cache->startDataCache();
        $tagged = defined('BX_COMP_MANAGED_CACHE');
        if ($tagged) {
            $GLOBALS['CACHE_MANAGER']->StartTagCache('/gm_card_resolve');
            $GLOBALS['CACHE_MANAGER']->RegisterTag('iblock_id_' . $IB);
        }
        $res = '';
        $f = ['IBLOCK_ID' => $IB];
        if ($id) { $f['ID'] = $id; } else { $f['=CODE'] = $code; }
        $e = CIBlockElement::GetList([], $f, false, ['nTopCount' => 1], ['ID', 'IBLOCK_SECTION_ID', 'PROPERTY_GM_CARD'])->Fetch();
        $found = false;
        if ($e) {
            $xml = '';
            if (!empty($e['PROPERTY_GM_CARD_ENUM_ID'])) {
                $en = CIBlockPropertyEnum::GetByID($e['PROPERTY_GM_CARD_ENUM_ID']);
                $xml = $en ? (string)$en['XML_ID'] : '';
            }
            if (isset($map[$xml])) {
                $res = $map[$xml];
                $found = true;
            } elseif ($e['IBLOCK_SECTION_ID']) {
                $chain = [];
                $nc = CIBlockSection::GetNavChain($IB, (int)$e['IBLOCK_SECTION_ID'], ['ID'], true);
                foreach ($nc as $s) { $chain[] = (int)$s['ID']; }
                $vals = [];
                if ($chain) {
                    $sr = CIBlockSection::GetList([], ['IBLOCK_ID' => $IB, 'ID' => $chain], false, ['ID', 'UF_GM_CARD']);
                    while ($s = $sr->Fetch()) { $vals[(int)$s['ID']] = (int)$s['UF_GM_CARD']; }
                }
                foreach (array_reverse($chain) as $sid) { /* от ближайшего раздела к корню */
                    if (!empty($vals[$sid])) {
                        $en = CUserFieldEnum::GetList([], ['ID' => $vals[$sid]])->Fetch();
                        $xml = $en ? (string)$en['XML_ID'] : '';
                        if (isset($map[$xml])) { $res = $map[$xml]; $found = true; break; }
                    }
                }
            }
        }
        if ($tagged) {
            $GLOBALS['CACHE_MANAGER']->EndTagCache();
        }
        $cache->endDataCache($res);
        return $res;
    }
}
