<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
/* GoMark 14.12.2026: свой футер вместо стандартного футера Аспро (тот скрыт стилем #footer в footer.css).
   Разметка — /local/gomark-site/footer/footer.php. Откат: удалить этот файл и footer.css. */
$gmFooter = $_SERVER['DOCUMENT_ROOT'] . '/local/gomark-site/footer/footer.php';
if (is_file($gmFooter)) {
    include $gmFooter;
}
