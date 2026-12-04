<?php
/* GOMARK SHOP: строки вариантов (лицензии/редакции) из торговых предложений — для шаблонов 3 и 4.
   На входе $G (данные карточки), на выходе $gmcLic = ['rows' => [...], 'min' => ..., 'monthly' => bool]. */
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
require_once __DIR__ . '/parts.php';
$gmcLic = ['rows' => [], 'min' => 0, 'monthly' => false];
$ids = [];
foreach ($G['offers'] as $o) {
    $ids[] = (int)$o['id'];
}
$names = [];
$arts = [];
if ($ids && \Bitrix\Main\Loader::includeModule('iblock')) {
    $r = CIBlockElement::GetList([], ['ID' => $ids], false, false, ['ID', 'NAME']);
    while ($x = $r->Fetch()) {
        $names[(int)$x['ID']] = (string)$x['NAME'];
    }
    /* артикул предложения (код в прайс-листе) */
    $oib = (int)($G['offerIblock'] ?? 0);
    if ($oib) {
        foreach (['CML2_ARTICLE', 'ARTICLE', 'ARTIKUL'] as $pc) {
            $r = CIBlockElement::GetList([], ['IBLOCK_ID' => $oib, 'ID' => $ids], false, false, ['ID', 'PROPERTY_' . $pc]);
            while ($r && ($x = $r->Fetch())) {
                $v = trim((string)($x['PROPERTY_' . $pc . '_VALUE'] ?? ''));
                if ($v !== '' && empty($arts[(int)$x['ID']])) {
                    $arts[(int)$x['ID']] = $v;
                }
            }
        }
    }
}
$base1 = 0; /* цена за 1 месяц — для расчёта выгоды */
foreach ($G['offers'] as $i => $o) {
    $nm = $names[(int)$o['id']] ?? '';
    /* подпись: из скобок в названии предложения, иначе — значения отличающихся свойств */
    $label = '';
    if (preg_match('/\(([^()]+)\)\s*$/u', $nm, $m)) {
        $label = trim($m[1]);
    }
    if ($label === '' && !empty($o['pv'])) {
        $label = implode(' · ', array_filter(array_values($o['pv']), static function ($v) { return $v !== 'Без' && $v !== ''; }));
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
    /* «12 Мес» → «12 месяцев», «LifeTime/бессрочная» → «Бессрочная» */
    $termOnly = false;
    if ($life && preg_match('/^\s*(lifetime\s*\/?\s*)?бессрочн\S*\s*$/iu', $label)) {
        $label = 'Бессрочная';
        $termOnly = true;
    } elseif ($months > 0 && preg_match('/^\s*\d+\s*(мес\S*|month\S*)\s*$/iu', $label)) {
        $label = $months . ' ' . gmcPlural($months, 'месяц', 'месяца', 'месяцев');
        $termOnly = true;
    } else {
        $label = preg_replace_callback('/(\d+)\s*Мес\b\.?/u', static function ($m) {
            return $m[1] . ' ' . gmcPlural((int)$m[1], 'месяц', 'месяца', 'месяцев');
        }, $label);
        $label = preg_replace('/^Продлен\b(?!ие)/u', 'Продление', $label);
        $label = mb_strtoupper(mb_substr($label, 0, 1)) . mb_substr($label, 1);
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
        'termOnly' => $termOnly,
        'nm' => $nm !== '' ? $nm : $G['name'],
        'art' => $arts[(int)$o['id']] ?? '',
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
