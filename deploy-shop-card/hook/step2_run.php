$DRY = false;
$R = $_SERVER['DOCUMENT_ROOT'];
$SHA = '38c79ff612671984f2a7523d1c55db21813ba50e';
$base = 'https://raw.githubusercontent.com/ed8913853376-source/lk-clickable-v10/' . $SHA . '/deploy-shop-card/';
$files = [['header/header.css','/local/gomark-shop/header/header.css','7b1d7305c0eb3125cab7d7307bc18487'],['header/header.js','/local/gomark-shop/header/header.js','af1026e07ec4128f3c53adebe1c999b2'],['shop/ajax/gm-header.php','/shop/ajax/gm-header.php','6be12cf8f79f2b52da44f79c8fea49f6'],['local/gomark-shop/card/card.css','/local/gomark-shop/card/card.css','43c36f9ec1aa97b55197747c8d0ea812'],['local/gomark-shop/card/view-market.php','/local/gomark-shop/card/view-market.php','eb201a3064b68cae5be207ba2e4fcd3a']];
$out = [];
$dl = [];
foreach ($files as $f) {
    $h = new \Bitrix\Main\Web\HttpClient(['socketTimeout' => 20, 'streamTimeout' => 30]);
    $b = $h->get($base . $f[0]);
    if (md5($b) !== $f[2]) { echo 'BAD md5 ' . $f[0]; return; }
    $dl[] = [$f[1], $b];
}
$out[] = 'downloaded ' . count($dl);
/* header.php: подключить шапку магазина */
$hp = $R . '/bitrix/templates/aspro-premier/header.php';
$hs = file_get_contents($hp);
$old = "<link rel=\"stylesheet\" href=\"/local/shop-styles.css\">";
$new = $old . "\n\t<link rel=\"stylesheet\" href=\"/local/gomark-shop/header/header.css?<?=@filemtime(\$_SERVER['DOCUMENT_ROOT'].'/local/gomark-shop/header/header.css')?>\">\n\t<script src=\"/local/gomark-shop/header/header.js?<?=@filemtime(\$_SERVER['DOCUMENT_ROOT'].'/local/gomark-shop/header/header.js')?>\" defer></script>";
$already = strpos($hs, '/local/gomark-shop/header/header.css') !== false;
$out[] = 'header.php anchor: ' . substr_count($hs, $old) . ($already ? ' (already patched)' : '');
/* скидка 3% для зарегистрированных */
\Bitrix\Main\Loader::includeModule('catalog');
$ex = CCatalogDiscount::GetList([], ['NAME' => 'GoMark: скидка для вошедших 3%', 'SITE_ID' => 'sh'], false, false, ['ID'])->Fetch();
$out[] = $ex ? 'discount exists id=' . $ex['ID'] : 'discount will be created';
if (!$DRY) {
    $BK = $R . '/upload/gm_deploy/fix-' . date('YmdHis');
    foreach ($dl as $d) {
        $p = $R . $d[0];
        if (!is_dir(dirname($p))) mkdir(dirname($p), 0755, true);
        if (is_file($p)) { @mkdir(dirname($BK . $d[0]), 0755, true); copy($p, $BK . $d[0]); }
        file_put_contents($p, $d[1]);
        $out[] = $d[0] . ' written md5 ' . md5_file($p);
    }
    if (!$already && substr_count($hs, $old) === 1) {
        @mkdir($BK . '/bitrix/templates/aspro-premier', 0755, true);
        copy($hp, $BK . '/bitrix/templates/aspro-premier/header.php');
        file_put_contents($hp, str_replace($old, $new, $hs));
        $out[] = 'header.php patched';
    }
    if (!$ex) {
        $id = CCatalogDiscount::Add(['SITE_ID' => 'sh', 'ACTIVE' => 'Y', 'NAME' => 'GoMark: скидка для вошедших 3%', 'VALUE_TYPE' => 'P', 'VALUE' => 3, 'CURRENCY' => 'RUB', 'PRIORITY' => 2, 'LAST_DISCOUNT' => 'N', 'RENEWAL' => 'N', 'GROUP_IDS' => [6], 'CATALOG_GROUP_IDS' => [], 'NOTES' => 'Скидка для авторизованных покупателей магазина, применяется сверх других скидок (приоритет 2). Включена 04.12 по решению владельца.']);
        $out[] = $id ? 'discount created id=' . $id : 'discount ERR ' . (($e = $GLOBALS['APPLICATION']->GetException()) ? $e->GetString() : '');
    }
    CIBlock::clearIblockTagCache(53);
    BXClearCache(true, '/sh/bitrix/catalog.element/');
    $out[] = 'backup ' . str_replace($R, '', $BK);
}
echo implode("\n", $out);
