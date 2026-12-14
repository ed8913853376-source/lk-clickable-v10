<?php
/**
 * GoMark 14.12.2026: плавающая кнопка связи (как у ibm.com) на всех публичных страницах.
 * Файлы: /local/gomark-site/fab/ (fab.css, fab.js, callback.php). Подключается из init.php.
 * Выключить: убрать строку подключения gm_fab.php из init.php.
 */
use Bitrix\Main\EventManager;

EventManager::getInstance()->addEventHandler('main', 'OnProlog', static function () {
    if (defined('ADMIN_SECTION') && ADMIN_SECTION === true) {
        return;
    }
    $uri = (string)($_SERVER['REQUEST_URI'] ?? '');
    if (strpos($uri, '/bitrix/') === 0 || preg_match('~/(order|make)/~', $uri) || !empty($_REQUEST['ajax_mode']) || ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest') {
        return;
    }
    $dir = $_SERVER['DOCUMENT_ROOT'] . '/local/gomark-site/fab/';
    if (!is_file($dir . 'fab.js')) {
        return;
    }
    \Bitrix\Main\Page\Asset::getInstance()->addString(
        '<link rel="stylesheet" href="/local/gomark-site/fab/fab.css?v=' . filemtime($dir . 'fab.css') . '">'
        . '<script src="/local/gomark-site/fab/fab.js?v=' . filemtime($dir . 'fab.js') . '" defer></script>'
    );
});

/* GoMark 14.12.2026: стили своего футера — на всех публичных страницах (разметка: /include/footer/bottom_footer_custom.php). */
EventManager::getInstance()->addEventHandler('main', 'OnProlog', static function () {
    if ((defined('ADMIN_SECTION') && ADMIN_SECTION === true) || strpos((string)($_SERVER['REQUEST_URI'] ?? ''), '/bitrix/') === 0) {
        return;
    }
    $css = $_SERVER['DOCUMENT_ROOT'] . '/local/gomark-site/footer/footer.css';
    if (is_file($css)) {
        \Bitrix\Main\Page\Asset::getInstance()->addString('<link rel="stylesheet" href="/local/gomark-site/footer/footer.css?v=' . filemtime($css) . '">');
    }
});
