<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
$gmcV = (string)@filemtime($_SERVER['DOCUMENT_ROOT'] . '/local/gomark-shop/card/card.css');
\Bitrix\Main\Page\Asset::getInstance()->addCss('/local/gomark-shop/card/card.css?v=' . $gmcV);
\Bitrix\Main\Page\Asset::getInstance()->addJs('/local/gomark-shop/card/card.js?v=' . $gmcV);

/* Отзывы «Сотбит: Расширенные отзывы»: рейтинг и список выводятся вне кеша карточки,
   чтобы новый отзыв появлялся сразу. card.js переносит блок в раздел «Отзывы и вопросы». */
$gmcId = (int)($arResult['ID'] ?? 0);
if ($gmcId > 0 && \Bitrix\Main\Loader::includeModule('sotbit.reviews')) {
    global $DB, $APPLICATION;
    $gmcRv = ['avg' => 0, 'count' => 0];
    $q = $DB->Query("SELECT COUNT(*) C, AVG(RATING) A FROM b_sotbit_reviews_reviews WHERE ID_ELEMENT = " . $gmcId . " AND ACTIVE = 'Y' AND MODERATED = 'Y'");
    if ($q && ($row = $q->Fetch())) {
        $gmcRv = ['avg' => round((float)$row['A'], 1), 'count' => (int)$row['C']];
    }
    echo '<script type="application/json" id="gmc-rv-data">' . json_encode($gmcRv) . '</script>';
    echo '<div id="gmc-rv-src" style="display:none">';
    $APPLICATION->IncludeComponent('sotbit:rvw.base', '', [
        'ID_ELEMENT' => $gmcId,
        'SHOW_REVIEWS' => 'Y',
        'DEFAULT_RATING_ACTIVE' => '5',
        'REVIEWS_TEXTBOX_MAXLENGTH' => '1000',
        'CACHE_TYPE' => 'A',
        'CACHE_TIME' => '36000000',
    ]);
    echo '</div>';
}
