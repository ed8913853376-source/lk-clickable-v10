<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
/** @var array $arParams @var array $arResult */
include __DIR__ . '/_boot.php';
global $APPLICATION;
$gmsCode = (string)($arResult['VARIABLES']['SECTION_CODE'] ?? '');
if ($gmsCode === '' && !empty($arResult['VARIABLES']['SECTION_CODE_PATH'])) {
    $gmsParts = explode('/', trim($arResult['VARIABLES']['SECTION_CODE_PATH'], '/'));
    $gmsCode = (string)end($gmsParts);
}
$gmsSec = GmServices::findSection($gmsCode);
if (!$gmsSec) {
    $gms404();
    return;
}
$APPLICATION->SetTitle($gmsSec['name']);
$APPLICATION->SetPageProperty('title', $gmsSec['name'] . ' — услуги GoMark');
$APPLICATION->SetPageProperty('description', $gmsSec['desc']);
$APPLICATION->AddChainItem($gmsSec['name'], $gmsSec['url']);
echo GmServices::pageSection($gmsSec);
