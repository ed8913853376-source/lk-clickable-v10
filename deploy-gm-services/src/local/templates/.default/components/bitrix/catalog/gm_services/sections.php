<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
/** @var array $arParams */
include __DIR__ . '/_boot.php';
global $APPLICATION;
$APPLICATION->SetTitle('Услуги');
$APPLICATION->SetPageProperty('title', 'Услуги GoMark: 1С, ИИ и автоматизация, сайты и Telegram-боты');
$APPLICATION->SetPageProperty('description', 'Обслуживание и настройка 1С, внедрение ИИ и интеграции, разработка сайтов на 1С-Битрикс и Telegram-ботов. Работаем удалённо с компаниями из любого города.');
echo GmServices::pageSections();
