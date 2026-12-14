<?php
/**
 * GoMark 14.12.2026 — приём ответа менеджера из 1С в чат сайта.
 * POST https://gomark.ru/api/1c/v1/chat-message
 * Authorization: Bearer <токен из /bitrix/admin/gm_chat.php>
 * Тело (JSON): {"event_id":"…","dialog_id":"s-12","kind":"message"|"status"|"close","text":"…","status":"new|in_progress|waiting|resolved","manager":{"name":"…"},"sent_at":"…"}
 * Ответ: 200 {"ok":true} (повтор с тем же event_id — тоже 200), 400/401/404 {"ok":false,"error":"…"}.
 */
define('NO_KEEP_STATISTIC', true);
define('NO_AGENT_STATISTIC', true);
define('NOT_CHECK_PERMISSIONS', true);
define('STOP_STATISTICS', true);
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/local/gomark-site/chat/lib.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function gmApiOut(int $code, array $data): void
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    die();
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') gmApiOut(405, ['ok' => false, 'error' => 'METHOD']);

$auth = (string)($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
if ($auth === '' && function_exists('getallheaders')) {
    foreach (getallheaders() as $k => $v) {
        if (strtolower($k) === 'authorization') $auth = (string)$v;
    }
}
if (!GmChat::tokenOk($auth)) gmApiOut(401, ['ok' => false, 'error' => 'UNAUTHORIZED']);

$raw = (string)file_get_contents('php://input', false, null, 0, 65536);
$j = json_decode($raw, true);
if (!is_array($j)) gmApiOut(400, ['ok' => false, 'error' => 'BAD_JSON']);

$event = GmChat::clean((string)($j['event_id'] ?? ''), 100);
$did = (int)preg_replace('/^s-/', '', (string)($j['dialog_id'] ?? ''));
$kind = (string)($j['kind'] ?? 'message');
if ($event === '' || $did <= 0) gmApiOut(400, ['ok' => false, 'error' => 'EVENT_OR_DIALOG_MISSING']);
$d = GmChat::byId($did);
if (!$d) gmApiOut(404, ['ok' => false, 'error' => 'DIALOG_NOT_FOUND']);

if ($kind === 'close') {
    GmChat::close($did, 'manager');
    gmApiOut(200, ['ok' => true]);
}
if ($kind === 'status') {
    $st = (string)($j['status'] ?? '');
    if (!GmChat::status($did, $st, 'manager')) gmApiOut(400, ['ok' => false, 'error' => 'BAD_STATUS']);
    gmApiOut(200, ['ok' => true]);
}

$text = GmChat::clean((string)($j['text'] ?? ''), 4000);
if ($text === '') gmApiOut(400, ['ok' => false, 'error' => 'TEXT_EMPTY']);
$name = GmChat::clean((string)($j['manager']['name'] ?? ''), 100);
GmChat::manager($did, $text, $name !== '' ? $name : 'Менеджер GoMark', 'onec:' . $event);
gmApiOut(200, ['ok' => true]);
