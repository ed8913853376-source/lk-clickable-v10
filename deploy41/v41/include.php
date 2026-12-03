<?php
/**
 * GOMARK — главная v41 (макет «АБ»): стили v40 (калькулятор, форма) + стили v41, разметка, скрипты.
 * На странице: include $_SERVER['DOCUMENT_ROOT'] . '/local/gomark-home/v41/include.php';
 */
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
$gmHomeBase = '/local/gomark-home';
$gmHomeVer = static function (string $path): string {
    $file = $_SERVER['DOCUMENT_ROOT'] . $path;
    return $path . '?v=' . (is_file($file) ? filemtime($file) : '0');
};
$gmAsset = \Bitrix\Main\Page\Asset::getInstance();
$gmAsset->addString('<link rel="stylesheet" href="' . $gmHomeVer($gmHomeBase . '/css/home.bundle.css') . '">');
$gmAsset->addString('<link rel="stylesheet" href="' . $gmHomeVer($gmHomeBase . '/v41/gmx.css') . '">');
readfile(__DIR__ . '/fragment.html');
foreach (['feedback-config.js', 'feedback.js'] as $gmHomeJs) {
    echo '<script src="' . $gmHomeVer($gmHomeBase . '/js/' . $gmHomeJs) . '" defer></script>' . "\n";
}
echo '<script src="' . $gmHomeVer($gmHomeBase . '/v41/cloud-calc-v41.js') . '" defer></script>' . "\n";
