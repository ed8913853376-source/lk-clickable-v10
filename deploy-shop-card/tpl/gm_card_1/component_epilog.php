<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
$gmcV = (string)@filemtime($_SERVER['DOCUMENT_ROOT'] . '/local/gomark-shop/card/card.css');
\Bitrix\Main\Page\Asset::getInstance()->addCss('/local/gomark-shop/card/card.css?v=' . $gmcV);
\Bitrix\Main\Page\Asset::getInstance()->addJs('/local/gomark-shop/card/card.js?v=' . $gmcV);
