<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
/** @var array $arParams @var array $arResult */
include __DIR__ . '/_boot.php';
global $APPLICATION;
$gmsEl = GmServices::findElement((string)($arResult['VARIABLES']['ELEMENT_CODE'] ?? ''));
if (!$gmsEl) {
    $gms404();
    return;
}
$APPLICATION->SetTitle($gmsEl['name']);
$APPLICATION->SetPageProperty('title', $gmsEl['name'] . ($gmsEl['price'] !== '' ? ' — ' . $gmsEl['price'] : '') . ' | GoMark');
$APPLICATION->SetPageProperty('description', $gmsEl['text']);
$APPLICATION->AddChainItem($gmsEl['name']);
echo GmServices::pageElement($gmsEl);
