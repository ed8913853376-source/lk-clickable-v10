<?php
/**
 * GoMark: заявки из окна помощника (плавающая кнопка).
 * type=callback → штатная веб-форма Аспро «Заказать звонок» (ID 5: имя, телефон);
 * type=question → «Задать вопрос» (ID 4: имя, телефон, услуга, сообщение — с перепиской).
 * Как обычные формы сайта: результат + почтовое уведомление формы.
 * Защита: sessid, поле-ловушка, не больше 3 заявок за 10 минут с одной сессии.
 */
define('STOP_STATISTICS', true);
define('NO_AGENT_CHECK', true);
define('NOT_CHECK_PERMISSIONS', true);
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';

header('Content-Type: application/json; charset=utf-8');
$out = static function (array $a, int $code = 200) {
    http_response_code($code);
    echo json_encode($a, JSON_UNESCAPED_UNICODE);
    require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_after.php';
    exit;
};

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !check_bitrix_sessid()) {
    $out(['ok' => false, 'error' => 'Обновите страницу и попробуйте ещё раз.'], 400);
}
if (trim((string)($_POST['website'] ?? '')) !== '') {
    $out(['ok' => true]);
}
$name = trim(strip_tags((string)($_POST['name'] ?? '')));
$phone = trim(strip_tags((string)($_POST['phone'] ?? '')));
$digits = preg_replace('~\D~', '', $phone);
if ($name === '' || mb_strlen($name) > 60) {
    $out(['ok' => false, 'error' => 'Укажите, как к вам обращаться.'], 422);
}
if (strlen($digits) < 10 || strlen($digits) > 15) {
    $out(['ok' => false, 'error' => 'Проверьте номер телефона.'], 422);
}
if (($_POST['agree'] ?? '') !== 'Y') {
    $out(['ok' => false, 'error' => 'Нужно согласие на обработку персональных данных.'], 422);
}

$now = time();
$hits = array_filter((array)($_SESSION['GM_FAB_CALLBACK'] ?? []), static fn($t) => $t > $now - 600);
if (count($hits) >= 3) {
    $out(['ok' => false, 'error' => 'Заявка уже отправлена. Мы перезвоним в рабочее время.'], 429);
}

// Проверка без записи — только для администратора (?test=1)
global $USER;
if (($_POST['test'] ?? '') === '1' && is_object($USER) && $USER->IsAdmin()) {
    $out(['ok' => true, 'test' => true]);
}

if (!\Bitrix\Main\Loader::includeModule('form')) {
    $out(['ok' => false, 'error' => 'Форма временно недоступна. Позвоните: 8 800 302-99-79.'], 500);
}
$page = mb_substr(strip_tags((string)($_POST['page'] ?? '')), 0, 200);
$type = ($_POST['type'] ?? 'callback') === 'question' ? 'question' : 'callback';
if ($type === 'question') {
    $msg = trim(strip_tags((string)($_POST['message'] ?? '')));
    if ($msg === '') {
        $out(['ok' => false, 'error' => 'Напишите вопрос.'], 422);
    }
    $msg = mb_substr($msg, 0, 3000);
    $log = trim(strip_tags((string)($_POST['log'] ?? '')));
    if ($log !== '') {
        $msg .= "\n\n— Переписка с помощником на сайте —\n" . mb_substr($log, 0, 4000);
    }
    $msg .= "\n\nСтраница: " . $page;
    $formId = 4;
    $values = ['form_text_16' => $name, 'form_text_17' => $phone, 'form_text_19' => mb_substr(strip_tags((string)($_POST['topic'] ?? '')), 0, 200), 'form_textarea_20' => $msg];
} else {
    $formId = 5;
    $values = ['form_text_21' => $name, 'form_text_22' => $phone];
}
$resultId = CFormResult::Add($formId, $values, 'N');
if (!$resultId) {
    global $strError;
    $out(['ok' => false, 'error' => 'Не получилось отправить. Позвоните: 8 800 302-99-79.'], 500);
}
CFormCRM::onResultAdded($formId, $resultId);
CFormResult::SetEvent($resultId);
CFormResult::Mail($resultId);
$hits[] = $now;
$_SESSION['GM_FAB_CALLBACK'] = array_values($hits);
$out(['ok' => true]);
