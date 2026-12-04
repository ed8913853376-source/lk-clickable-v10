$DRY = __DRY__;
\Bitrix\Main\Loader::includeModule('iblock');
$R = $_SERVER['DOCUMENT_ROOT'];
$IB = 53;
$out = [];
/* 1. свойство товара */
$p = CIBlockProperty::GetList([], ['IBLOCK_ID' => $IB, 'CODE' => 'GM_CARD'])->Fetch();
if ($p) { $out[] = 'prop GM_CARD exists id=' . $p['ID']; }
elseif ($DRY) { $out[] = 'will create prop GM_CARD'; }
else {
    $ob = new CIBlockProperty;
    $pid = $ob->Add(['IBLOCK_ID' => $IB, 'NAME' => 'Шаблон детальной страницы', 'CODE' => 'GM_CARD', 'PROPERTY_TYPE' => 'L', 'LIST_TYPE' => 'L', 'MULTIPLE' => 'N', 'SORT' => 50, 'ACTIVE' => 'Y',
        'HINT' => 'Пусто — как у раздела; если и у раздела пусто — стандартная карточка',
        'VALUES' => [
            ['VALUE' => 'Как Яндекс Маркет', 'XML_ID' => 'market', 'SORT' => 10],
            ['VALUE' => 'Как usmall', 'XML_ID' => 'usmall', 'SORT' => 20],
            ['VALUE' => 'Стандартная (Aspro)', 'XML_ID' => 'aspro', 'SORT' => 30],
        ]]);
    $out[] = $pid ? 'prop created id=' . $pid : 'prop ERR ' . $ob->LAST_ERROR;
}
/* 2. поле раздела */
$ent = 'IBLOCK_' . $IB . '_SECTION';
$uf = CUserTypeEntity::GetList([], ['ENTITY_ID' => $ent, 'FIELD_NAME' => 'UF_GM_CARD'])->Fetch();
if ($uf) { $out[] = 'uf exists id=' . $uf['ID']; }
elseif ($DRY) { $out[] = 'will create UF_GM_CARD on ' . $ent; }
else {
    $ute = new CUserTypeEntity;
    $ufid = $ute->Add(['ENTITY_ID' => $ent, 'FIELD_NAME' => 'UF_GM_CARD', 'USER_TYPE_ID' => 'enumeration', 'SORT' => 500, 'MULTIPLE' => 'N', 'MANDATORY' => 'N', 'SHOW_FILTER' => 'N', 'SHOW_IN_LIST' => 'Y', 'EDIT_IN_LIST' => 'Y',
        'SETTINGS' => ['DISPLAY' => 'LIST', 'LIST_HEIGHT' => 1],
        'EDIT_FORM_LABEL' => ['ru' => 'Шаблон карточек товаров', 'en' => 'Product card template'],
        'LIST_COLUMN_LABEL' => ['ru' => 'Шаблон карточек', 'en' => 'Card template'],
        'HELP_MESSAGE' => ['ru' => 'Для всех товаров раздела и подразделов, если у товара не указан свой шаблон']]);
    if ($ufid) {
        $en = new CUserFieldEnum;
        $en->SetEnumValues($ufid, ['n0' => ['VALUE' => 'Как Яндекс Маркет', 'XML_ID' => 'market', 'SORT' => 10], 'n1' => ['VALUE' => 'Как usmall', 'XML_ID' => 'usmall', 'SORT' => 20], 'n2' => ['VALUE' => 'Стандартная (Aspro)', 'XML_ID' => 'aspro', 'SORT' => 30]]);
        $out[] = 'uf created id=' . $ufid;
    } else { global $APPLICATION; $ex = $APPLICATION->GetException(); $out[] = 'uf ERR ' . ($ex ? $ex->GetString() : ''); }
}
/* 3. файлы */
$d = $R . '/bitrix/templates/aspro-premier/components/bitrix/catalog/main/page_blocks/';
$f1 = $d . 'element_1_custom.php'; $f2 = $d . 'element_gm.php';
$s1 = file_get_contents($f1); $s2 = file_get_contents($f2);
$old1 = "/* GOMARK SHOP 03.12: предпросмотр новых карточек (?gmcard=1|2) */\nif (isset(\$_GET['gmcard']) && in_array(\$_GET['gmcard'], ['1', '2'], true) && is_file(__DIR__ . '/element_gm.php')) {\n    include __DIR__ . '/element_gm.php';\n    return;\n}";
$new1 = "/* GOMARK SHOP 04.12: шаблон карточки из свойства товара GM_CARD / поля раздела UF_GM_CARD; ?gmcard=0|1|2 — предпросмотр */\nif (is_file(__DIR__ . '/gm_card_resolve.php') && is_file(__DIR__ . '/element_gm.php')) {\n    require_once __DIR__ . '/gm_card_resolve.php';\n    \$gmCardTpl = gmCardResolve(isset(\$arResult['VARIABLES']) && is_array(\$arResult['VARIABLES']) ? \$arResult['VARIABLES'] : []);\n    if (\$gmCardTpl !== '') {\n        include __DIR__ . '/element_gm.php';\n        return;\n    }\n}";
$old2 = "\$gmTpl = ((\$_GET['gmcard'] ?? '') === '2') ? 'gm_card_2' : 'gm_card_1';";
$new2 = "\$gmTpl = (isset(\$gmCardTpl) && in_array(\$gmCardTpl, ['gm_card_1', 'gm_card_2'], true)) ? \$gmCardTpl : (((\$_GET['gmcard'] ?? '') === '2') ? 'gm_card_2' : 'gm_card_1');";
$out[] = 'f1 old found: ' . substr_count($s1, $old1) . ', f2 old found: ' . substr_count($s2, $old2);
$code = __RESOLVE__;
$out[] = 'resolve md5 ' . md5($code) . ' len ' . strlen($code);
if (!$DRY && substr_count($s1, $old1) === 1 && substr_count($s2, $old2) === 1) {
    $BK = $R . '/upload/gm_deploy/fix-' . date('YmdHis') . '/bitrix/templates/aspro-premier/components/bitrix/catalog/main/page_blocks';
    mkdir($BK, 0755, true);
    copy($f1, $BK . '/element_1_custom.php'); copy($f2, $BK . '/element_gm.php');
    file_put_contents($d . 'gm_card_resolve.php', $code);
    file_put_contents($f1, str_replace($old1, $new1, $s1));
    file_put_contents($f2, str_replace($old2, $new2, $s2));
    $out[] = 'written; backup ' . str_replace($R, '', $BK) . '; resolve md5 on disk ' . md5_file($d . 'gm_card_resolve.php');
}
echo implode("\n", $out);
