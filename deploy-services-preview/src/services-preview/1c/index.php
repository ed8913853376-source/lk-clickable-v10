<?php
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/header.php';
$APPLICATION->SetPageProperty('HIDETITLE', 'Y');
$APPLICATION->SetPageProperty('robots', 'noindex, nofollow');
$APPLICATION->SetTitle('1С: обслуживание и настройка');
/* GoMark: предпросмотр нового дизайна раздела «Услуги», 14.12.2026 */
$gmsPage = 'dir';
include $_SERVER['DOCUMENT_ROOT'] . '/local/gomark-services/preview/include.php';
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/footer.php';
