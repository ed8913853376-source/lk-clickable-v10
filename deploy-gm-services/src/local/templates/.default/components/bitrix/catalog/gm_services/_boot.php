<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
/* GoMark: новый дизайн раздела «Услуги». Вся разметка — /local/gomark-services/render.php */
require_once $_SERVER['DOCUMENT_ROOT'] . '/local/gomark-services/render.php';
GmServices::boot((string)($arParams['SEF_FOLDER'] ?: '/services/'));
$gms404 = static function () use ($arParams) {
    \Bitrix\Iblock\Component\Tools::process404('Страница не найдена', true, true, true, $arParams['FILE_404'] ?? '');
};
