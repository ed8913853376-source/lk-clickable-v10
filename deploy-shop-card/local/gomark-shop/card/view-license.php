<?php
/* GOMARK SHOP: шаблон 3 — «Лицензия / ПО». Раскладка как у шаблона 1 (Маркет),
   но вместо выбора варианта — таблица лицензий: вариант, срок, цена за месяц, выгода, количество, «В корзину».
   Варианты берутся из торговых предложений; подпись — из скобок в названии предложения: «… (12 Мес)». */
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
$G = &$arResult['GM'];
require_once __DIR__ . '/parts.php';

require __DIR__ . '/lic-rows.php';
$gmcMode = 'lic';
include __DIR__ . '/view-market.php';
