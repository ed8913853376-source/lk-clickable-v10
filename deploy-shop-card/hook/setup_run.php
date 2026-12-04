$DRY = false;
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
$code = base64_decode('PD9waHAKLyogR09NQVJLIFNIT1A6INC60LDQutC+0Lkg0YjQsNCx0LvQvtC9INC00LXRgtCw0LvRjNC90L7QuSDRgdGC0YDQsNC90LjRhtGLINC/0L7QutCw0LfQsNGC0Ywg0YLQvtCy0LDRgNGDLgogICDQn9C+0YDRj9C00L7QujogP2dtY2FyZD0wfDF8MiAo0L/RgNC10LTQv9GA0L7RgdC80L7RgtGAKSDihpIg0YHQstC+0LnRgdGC0LLQviDRgtC+0LLQsNGA0LAgR01fQ0FSRCDihpIg0L/QvtC70LUg0YDQsNC30LTQtdC70LAgVUZfR01fQ0FSRCAo0YEg0L3QsNGB0LvQtdC00L7QstCw0L3QuNC10Lwg0LLQstC10YDRhSkg4oaSINGB0YLQsNC90LTQsNGA0YLQvdCw0Y8gQXNwcm8uCiAgINCS0L7Qt9Cy0YDQsNGJ0LDQtdGCICdnbV9jYXJkXzEnLCAnZ21fY2FyZF8yJyDQuNC70LggJycgKNGB0YLQsNC90LTQsNGA0YLQvdCw0Y8g0LrQsNGA0YLQvtGH0LrQsCBBc3BybykuICovCmlmICghZGVmaW5lZCgnQl9QUk9MT0dfSU5DTFVERUQnKSB8fCBCX1BST0xPR19JTkNMVURFRCAhPT0gdHJ1ZSkgewogICAgZXhpdDsKfQppZiAoIWZ1bmN0aW9uX2V4aXN0cygnZ21DYXJkUmVzb2x2ZScpKSB7CiAgICBmdW5jdGlvbiBnbUNhcmRSZXNvbHZlKGFycmF5ICR2YXJzKQogICAgewogICAgICAgICRtYXAgPSBbJ21hcmtldCcgPT4gJ2dtX2NhcmRfMScsICd1c21hbGwnID0+ICdnbV9jYXJkXzInLCAnYXNwcm8nID0+ICcnXTsKICAgICAgICBpZiAoaXNzZXQoJF9HRVRbJ2dtY2FyZCddKSAmJiBpbl9hcnJheSgkX0dFVFsnZ21jYXJkJ10sIFsnMCcsICcxJywgJzInXSwgdHJ1ZSkpIHsKICAgICAgICAgICAgcmV0dXJuIFsnMCcgPT4gJycsICcxJyA9PiAnZ21fY2FyZF8xJywgJzInID0+ICdnbV9jYXJkXzInXVskX0dFVFsnZ21jYXJkJ11dOwogICAgICAgIH0KICAgICAgICBpZiAoIVxCaXRyaXhcTWFpblxMb2FkZXI6OmluY2x1ZGVNb2R1bGUoJ2libG9jaycpKSB7CiAgICAgICAgICAgIHJldHVybiAnJzsKICAgICAgICB9CiAgICAgICAgJElCID0gNTM7CiAgICAgICAgJGlkID0gKGludCkoJHZhcnNbJ0VMRU1FTlRfSUQnXSA/PyAwKTsKICAgICAgICAkY29kZSA9IChzdHJpbmcpKCR2YXJzWydFTEVNRU5UX0NPREUnXSA/PyAnJyk7CiAgICAgICAgaWYgKCEkaWQgJiYgJGNvZGUgPT09ICcnKSB7CiAgICAgICAgICAgIHJldHVybiAnJzsKICAgICAgICB9CiAgICAgICAgJGNhY2hlID0gXEJpdHJpeFxNYWluXERhdGFcQ2FjaGU6OmNyZWF0ZUluc3RhbmNlKCk7CiAgICAgICAgJGtleSA9ICdnbWNhcmRfJyAuICRpZCAuICdfJyAuIG1kNSgkY29kZSk7CiAgICAgICAgaWYgKCRjYWNoZS0+aW5pdENhY2hlKDg2NDAwLCAka2V5LCAnL2dtX2NhcmRfcmVzb2x2ZScpKSB7CiAgICAgICAgICAgIHJldHVybiAoc3RyaW5nKSRjYWNoZS0+Z2V0VmFycygpOwogICAgICAgIH0KICAgICAgICAkY2FjaGUtPnN0YXJ0RGF0YUNhY2hlKCk7CiAgICAgICAgJHRhZ2dlZCA9IGRlZmluZWQoJ0JYX0NPTVBfTUFOQUdFRF9DQUNIRScpOwogICAgICAgIGlmICgkdGFnZ2VkKSB7CiAgICAgICAgICAgICRHTE9CQUxTWydDQUNIRV9NQU5BR0VSJ10tPlN0YXJ0VGFnQ2FjaGUoJy9nbV9jYXJkX3Jlc29sdmUnKTsKICAgICAgICAgICAgJEdMT0JBTFNbJ0NBQ0hFX01BTkFHRVInXS0+UmVnaXN0ZXJUYWcoJ2libG9ja19pZF8nIC4gJElCKTsKICAgICAgICB9CiAgICAgICAgJHJlcyA9ICcnOwogICAgICAgICRmID0gWydJQkxPQ0tfSUQnID0+ICRJQl07CiAgICAgICAgaWYgKCRpZCkgeyAkZlsnSUQnXSA9ICRpZDsgfSBlbHNlIHsgJGZbJz1DT0RFJ10gPSAkY29kZTsgfQogICAgICAgICRlID0gQ0lCbG9ja0VsZW1lbnQ6OkdldExpc3QoW10sICRmLCBmYWxzZSwgWyduVG9wQ291bnQnID0+IDFdLCBbJ0lEJywgJ0lCTE9DS19TRUNUSU9OX0lEJywgJ1BST1BFUlRZX0dNX0NBUkQnXSktPkZldGNoKCk7CiAgICAgICAgJGZvdW5kID0gZmFsc2U7CiAgICAgICAgaWYgKCRlKSB7CiAgICAgICAgICAgICR4bWwgPSAnJzsKICAgICAgICAgICAgaWYgKCFlbXB0eSgkZVsnUFJPUEVSVFlfR01fQ0FSRF9FTlVNX0lEJ10pKSB7CiAgICAgICAgICAgICAgICAkZW4gPSBDSUJsb2NrUHJvcGVydHlFbnVtOjpHZXRCeUlEKCRlWydQUk9QRVJUWV9HTV9DQVJEX0VOVU1fSUQnXSk7CiAgICAgICAgICAgICAgICAkeG1sID0gJGVuID8gKHN0cmluZykkZW5bJ1hNTF9JRCddIDogJyc7CiAgICAgICAgICAgIH0KICAgICAgICAgICAgaWYgKGlzc2V0KCRtYXBbJHhtbF0pKSB7CiAgICAgICAgICAgICAgICAkcmVzID0gJG1hcFskeG1sXTsKICAgICAgICAgICAgICAgICRmb3VuZCA9IHRydWU7CiAgICAgICAgICAgIH0gZWxzZWlmICgkZVsnSUJMT0NLX1NFQ1RJT05fSUQnXSkgewogICAgICAgICAgICAgICAgJGNoYWluID0gW107CiAgICAgICAgICAgICAgICAkbmMgPSBDSUJsb2NrU2VjdGlvbjo6R2V0TmF2Q2hhaW4oJElCLCAoaW50KSRlWydJQkxPQ0tfU0VDVElPTl9JRCddLCBbJ0lEJ10sIHRydWUpOwogICAgICAgICAgICAgICAgZm9yZWFjaCAoJG5jIGFzICRzKSB7ICRjaGFpbltdID0gKGludCkkc1snSUQnXTsgfQogICAgICAgICAgICAgICAgJHZhbHMgPSBbXTsKICAgICAgICAgICAgICAgIGlmICgkY2hhaW4pIHsKICAgICAgICAgICAgICAgICAgICAkc3IgPSBDSUJsb2NrU2VjdGlvbjo6R2V0TGlzdChbXSwgWydJQkxPQ0tfSUQnID0+ICRJQiwgJ0lEJyA9PiAkY2hhaW5dLCBmYWxzZSwgWydJRCcsICdVRl9HTV9DQVJEJ10pOwogICAgICAgICAgICAgICAgICAgIHdoaWxlICgkcyA9ICRzci0+RmV0Y2goKSkgeyAkdmFsc1soaW50KSRzWydJRCddXSA9IChpbnQpJHNbJ1VGX0dNX0NBUkQnXTsgfQogICAgICAgICAgICAgICAgfQogICAgICAgICAgICAgICAgZm9yZWFjaCAoYXJyYXlfcmV2ZXJzZSgkY2hhaW4pIGFzICRzaWQpIHsgLyog0L7RgiDQsdC70LjQttCw0LnRiNC10LPQviDRgNCw0LfQtNC10LvQsCDQuiDQutC+0YDQvdGOICovCiAgICAgICAgICAgICAgICAgICAgaWYgKCFlbXB0eSgkdmFsc1skc2lkXSkpIHsKICAgICAgICAgICAgICAgICAgICAgICAgJGVuID0gQ1VzZXJGaWVsZEVudW06OkdldExpc3QoW10sIFsnSUQnID0+ICR2YWxzWyRzaWRdXSktPkZldGNoKCk7CiAgICAgICAgICAgICAgICAgICAgICAgICR4bWwgPSAkZW4gPyAoc3RyaW5nKSRlblsnWE1MX0lEJ10gOiAnJzsKICAgICAgICAgICAgICAgICAgICAgICAgaWYgKGlzc2V0KCRtYXBbJHhtbF0pKSB7ICRyZXMgPSAkbWFwWyR4bWxdOyAkZm91bmQgPSB0cnVlOyBicmVhazsgfQogICAgICAgICAgICAgICAgICAgIH0KICAgICAgICAgICAgICAgIH0KICAgICAgICAgICAgfQogICAgICAgIH0KICAgICAgICBpZiAoJHRhZ2dlZCkgewogICAgICAgICAgICAkR0xPQkFMU1snQ0FDSEVfTUFOQUdFUiddLT5FbmRUYWdDYWNoZSgpOwogICAgICAgIH0KICAgICAgICAkY2FjaGUtPmVuZERhdGFDYWNoZSgkcmVzKTsKICAgICAgICByZXR1cm4gJHJlczsKICAgIH0KfQo=');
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
