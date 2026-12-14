<?php
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/header.php';
$APPLICATION->SetTitle('Услуги');
$APPLICATION->SetPageProperty('robots', 'noindex, nofollow');
/* GoMark: предпросмотр нового дизайна раздела «Услуги» на данных инфоблока 20 (шаблон gm_services), 14.12.2026 */
$APPLICATION->IncludeComponent(
    'bitrix:catalog',
    'gm_services',
    [
        'IBLOCK_TYPE' => 'aspro_premier_catalog',
        'IBLOCK_ID' => '20',
        'SEF_MODE' => 'Y',
        'SEF_FOLDER' => '/services-preview/',
        'SEF_URL_TEMPLATES' => [
            'sections' => '',
            'section' => '#SECTION_CODE_PATH#/',
            'element' => '#ELEMENT_CODE#/',
            'compare' => 'compare.php?action=#ACTION_CODE#',
            'smart_filter' => '#SECTION_CODE_PATH#/filter/#SMART_FILTER_PATH#/apply/',
        ],
        'DETAIL_STRICT_SECTION_CHECK' => 'N',
        'USE_MAIN_ELEMENT_SECTION' => 'Y',
        'SET_STATUS_404' => 'Y',
        'SHOW_404' => 'Y',
        'MESSAGE_404' => '',
        'SET_TITLE' => 'N',
        'ADD_SECTIONS_CHAIN' => 'N',
        'ADD_ELEMENT_CHAIN' => 'N',
        'CACHE_TYPE' => 'A',
        'CACHE_TIME' => '36000000',
        'USE_FILTER' => 'N',
        'USE_COMPARE' => 'N',
    ],
    false
);
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/footer.php';
