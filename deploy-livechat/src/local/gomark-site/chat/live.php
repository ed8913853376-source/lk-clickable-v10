<?php
/**
 * GoMark 14.12.2026 — живой чат: запросы окна помощника.
 *   GET  ?act=state                         → {live, online}
 *   POST act=start  name, contact, agree=Y, website(ловушка), page, history, sessid → {ok, token, id}
 *   POST act=send   token, text, sessid     → {ok, id}
 *   GET/POST act=poll token, after          → {ok, msgs:[{id, dir:in|out|sys, author, text, ts}], status}
 *   POST act=close  token, sessid           → {ok}
 * Описание — /local/gomark-site/chat/lib.php.
 */
define('NO_KEEP_STATISTIC', true);
define('NO_AGENT_STATISTIC', true);
define('NOT_CHECK_PERMISSIONS', true);
define('STOP_STATISTICS', true);
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';
require_once __DIR__ . '/lib.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');

function gmLiveOut(int $code, array $data): void
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    die();
}

$req = \Bitrix\Main\Application::getInstance()->getContext()->getRequest();
$act = (string)($req->getPost('act') ?? $req->getQuery('act') ?? '');
$post = $req->isPost();

if ($act === 'state') {
    gmLiveOut(200, ['live' => GmChat::liveFor(), 'online' => GmChat::online()]);
}

$token = (string)($req->getPost('token') ?? $req->getQuery('token') ?? '');

/* опрос и завершение работают и после выключения чата — чтобы посетитель увидел уже пришедший ответ */
if ($act === 'poll') {
    $d = GmChat::byToken($token);
    if (!$d) gmLiveOut(404, ['ok' => false, 'error' => 'gone']);
    $after = max(0, (int)($req->getPost('after') ?? $req->getQuery('after') ?? 0));
    try { GmChat::flush((int)$d['ID'], 3); } catch (\Throwable $e) {}
    GmChat::seen((int)$d['ID']);
    $msgs = array_map(function ($m) {
        return ['id' => $m['id'], 'dir' => $m['dir'], 'author' => $m['dir'] === 'out' ? $m['author'] : '', 'text' => $m['text'], 'ts' => $m['ts']];
    }, GmChat::messages((int)$d['ID'], $after));
    gmLiveOut(200, ['ok' => true, 'msgs' => $msgs, 'status' => (string)$d['STATUS'], 'online' => GmChat::online()]);
}

if (!$post) gmLiveOut(405, ['ok' => false]);
if (!check_bitrix_sessid()) gmLiveOut(403, ['ok' => false, 'error' => 'Страница устарела — обновите её и напишите ещё раз.']);

require_once $_SERVER['DOCUMENT_ROOT'] . '/local/components/gomark/cabinet/lib/ratelimit.php';

if ($act === 'close') {
    $d = GmChat::byToken($token);
    if ($d && (string)$d['STATUS'] === 'open') GmChat::close((int)$d['ID'], 'visitor');
    gmLiveOut(200, ['ok' => true]);
}

if (!GmChat::liveFor()) gmLiveOut(403, ['ok' => false, 'live' => false, 'error' => 'Чат с менеджером сейчас недоступен. Позвоните: 8 800 302-99-79.']);

if ($act === 'start') {
    if (trim((string)$req->getPost('website')) !== '') gmLiveOut(200, ['ok' => false]);
    if ((string)$req->getPost('agree') !== 'Y') gmLiveOut(422, ['ok' => false, 'error' => 'Нужно согласие на обработку персональных данных.']);
    $name = GmChat::clean((string)$req->getPost('name'), 60);
    $contact = GmChat::clean((string)$req->getPost('contact'), 120);
    $email = filter_var($contact, FILTER_VALIDATE_EMAIL);
    $digits = preg_replace('/\D+/', '', $contact) ?? '';
    $phone = preg_match('/^[+\d\s().-]+$/', $contact) && strlen($digits) >= 10 && strlen($digits) <= 15;
    if (!$email && !$phone) gmLiveOut(422, ['ok' => false, 'error' => 'Укажите телефон или e-mail, чтобы ответ не потерялся.']);
    if (!GomarkRateLimit::hit('chat:start:' . GomarkRateLimit::ip(), 5, 3600)) {
        gmLiveOut(429, ['ok' => false, 'error' => 'Слишком много новых чатов подряд. Позвоните: 8 800 302-99-79.']);
    }
    $page = GmChat::clean((string)$req->getPost('page'), 300);
    if ($page !== '' && $page[0] !== '/') $page = '';
    [$id, $tok] = GmChat::start($name, $contact, $page, GmChat::clean((string)$req->getPost('history'), 3500));
    gmLiveOut(200, ['ok' => true, 'token' => $tok, 'id' => $id, 'online' => GmChat::online()]);
}

if ($act === 'send') {
    $d = GmChat::byToken($token);
    if (!$d) gmLiveOut(404, ['ok' => false, 'error' => 'gone']);
    $text = GmChat::clean((string)$req->getPost('text'), 2000);
    if ($text === '') gmLiveOut(422, ['ok' => false, 'error' => 'Пустое сообщение.']);
    if (!GomarkRateLimit::hit('chat:send:' . $d['ID'], 30, 600)) {
        gmLiveOut(429, ['ok' => false, 'error' => 'Слишком много сообщений подряд — подождите немного.']);
    }
    $mid = GmChat::visitor($d, $text);
    gmLiveOut(200, ['ok' => true, 'id' => $mid]);
}

gmLiveOut(400, ['ok' => false]);
