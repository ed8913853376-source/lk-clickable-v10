<?php
/* GOMARK SHOP: шаблон 3 — «Лицензия / ПО». Раскладка как у шаблона 1 (Маркет),
   но вместо выбора варианта — таблица лицензий: вариант, срок, цена за месяц, выгода, количество, «В корзину».
   Варианты берутся из торговых предложений; подпись — из скобок в названии предложения: «… (12 Мес)». */
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
$G = &$arResult['GM'];

$gmcLic = ['rows' => [], 'min' => 0, 'monthly' => false];
$ids = [];
foreach ($G['offers'] as $o) {
    $ids[] = (int)$o['id'];
}
$names = [];
if ($ids && \Bitrix\Main\Loader::includeModule('iblock')) {
    $r = CIBlockElement::GetList([], ['ID' => $ids], false, false, ['ID', 'NAME']);
    while ($x = $r->Fetch()) {
        $names[(int)$x['ID']] = (string)$x['NAME'];
    }
}
$base1 = 0; /* цена за 1 месяц — для расчёта выгоды */
foreach ($G['offers'] as $i => $o) {
    $nm = $names[(int)$o['id']] ?? '';
    $label = $o['label'] ?? '';
    if ($label === '' && preg_match('/\(([^()]+)\)\s*$/u', $nm, $m)) {
        $label = trim($m[1]);
    }
    if ($label === '') {
        $label = count($G['offers']) > 1 ? $nm : 'Лицензия';
    }
    $months = 0;
    $life = (bool)preg_match('/lifetime|бессроч/iu', $label);
    if (preg_match('/(\d+)\s*(мес|month)/iu', $label, $m)) {
        $months = (int)$m[1];
    } elseif (preg_match('/(\d+)\s*(год|лет)/iu', $label, $m)) {
        $months = 12 * (int)$m[1];
    }
    $kind = '';
    if (preg_match('/продлен/iu', $label)) {
        $kind = 'Продление';
    } elseif (preg_match('/основная поставка|новая/iu', $label)) {
        $kind = 'Новая лицензия';
    } elseif (preg_match('/upgrade|переход/iu', $nm . ' ' . $label)) {
        $kind = 'Переход';
    }
    if ($months === 1 && $o['price'] > 0) {
        $base1 = (float)$o['price'];
    }
    $gmcLic['rows'][] = [
        'i' => $i,
        'id' => (int)$o['id'],
        'label' => $label,
        'months' => $months,
        'life' => $life,
        'kind' => $kind,
        'price' => (float)$o['price'],
        'base' => (float)$o['base'],
        'auth' => (float)($o['auth'] ?? 0),
        'avail' => (bool)$o['avail'],
    ];
    if ($o['price'] > 0 && ($gmcLic['min'] === 0 || $o['price'] < $gmcLic['min'])) {
        $gmcLic['min'] = (float)$o['price'];
    }
}
foreach ($gmcLic['rows'] as &$row) {
    $row['pm'] = ($row['months'] > 1 && $row['price'] > 0) ? $row['price'] / $row['months'] : 0;
    $row['save'] = ($base1 > 0 && $row['months'] > 1 && $row['price'] > 0) ? (int)round(100 - $row['price'] / ($base1 * $row['months']) * 100) : 0;
    if ($row['months'] > 0) {
        $gmcLic['monthly'] = true;
    }
}
unset($row);
/* лучшая выгода — бейдж «Выгодно» */
$best = -1; $bestSave = 4;
foreach ($gmcLic['rows'] as $k => $row) {
    if ($row['save'] > $bestSave) { $bestSave = $row['save']; $best = $k; }
}
if ($best >= 0) {
    $gmcLic['rows'][$best]['best'] = true;
}
$gmcMode = 'lic';
include __DIR__ . '/view-market.php';
