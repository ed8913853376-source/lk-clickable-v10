<?php
/**
 * GoMark — раздел «Услуги», ПРЕДПРОСМОТР нового дизайна (14.12.2026).
 * На странице: $gmsPage = 'main'|'dir'|'svc'; include этого файла после header.php.
 * Шаблон и файлы Аспро не меняются. Удалить предпросмотр: папки /services-preview/ и /local/gomark-services/preview/.
 */
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
$gmsBase = '/local/gomark-services/preview';
$gmsCss = $gmsBase . '/preview.css';
$gmsCssFile = $_SERVER['DOCUMENT_ROOT'] . $gmsCss;
\Bitrix\Main\Page\Asset::getInstance()->addString(
    '<link rel="stylesheet" href="' . $gmsCss . '?v=' . (is_file($gmsCssFile) ? filemtime($gmsCssFile) : '0') . '">'
);
$gmsPages = ['main' => 'main.html', 'dir' => 'dir.html', 'svc' => 'svc.html'];
$gmsFile = __DIR__ . '/' . ($gmsPages[$gmsPage ?? 'main'] ?? 'main.html');
if (is_file($gmsFile)) {
    readfile($gmsFile);
}
