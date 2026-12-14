<?php
/**
 * GoMark — единый чат: запросы окна помощника (сайт и личный кабинет). 14.12.2026, v2.
 *   GET  act=state                               → {live, online, me:{auth, name, companies:[{id,name}]}, chat:{id}|null}
 *   POST act=start  kind=chat|ticket, [name, contact, agree, website, page, history], [company, ctx_type, ctx_id, ctx_title] → {ok, id, token}
 *   POST act=send   token|id, text               → {ok, id}
 *   GET  act=poll   token|id, after, seen        → {ok, msgs, status, card}
 *   GET  act=list   company                      → {ok, tickets:[card]}   (клиент кабинета)
 *   POST act=close  token|id                     → {ok}
 *   POST act=resume k (ссылка из письма гостю)   → {ok, id, token}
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
$in = function (string $k) use ($req): string { return (string)($req->getPost($k) ?? $req->getQuery($k) ?? ''); };
$act = $in('act');
$token = $in('token');
$me = GmChat::me();

/** Диалог по токену браузера или по номеру (клиент кабинета, сотрудник компании). */
$resolve = function () use ($in, $token): ?array {
    $id = (int)$in('id');
    $d = $id > 0 ? GmChat::byId($id) : ($token !== '' ? GmChat::byToken($token) : null);
    return GmChat::canSee($d, $token) ? $d : null;
};
$pub = function (array $m): array {
    return ['id' => $m['id'], 'dir' => $m['dir'], 'author' => $m['dir'] === 'sys' ? '' : $m['author'], 'text' => $m['text'], 'ts' => $m['ts']];
};

if ($act === 'state') {
    $live = GmChat::liveFor();
    $chat = $live ? GmChat::userChat($me) : null;
    gmLiveOut(200, ['live' => $live, 'online' => GmChat::online(),
        'me' => ['auth' => $me['uid'] > 0, 'name' => $me['name'], 'companies' => array_map(function ($c) { return ['id' => $c['id'], 'name' => $c['name']]; }, $me['companies'])],
        'chat' => $chat ? ['id' => (int)$chat['ID']] : null]);
}

/* опрос, список и просмотр работают и после выключения чата — чтобы клиент увидел уже пришедшие ответы */
if ($act === 'poll' || $act === 'open') {
    $d = $resolve();
    if (!$d) gmLiveOut(404, ['ok' => false, 'error' => 'gone']);
    if ($token !== '' && $me['uid'] && !(int)$d['USER_ID']) { GmChat::attach($d); $d = GmChat::byId((int)$d['ID']); }
    try { GmChat::flush((int)$d['ID'], 3); } catch (\Throwable $e) {}
    GmChat::seen((int)$d['ID'], (int)$in('seen'));
    $d = GmChat::byId((int)$d['ID']);
    $after = $act === 'open' ? 0 : max(0, (int)$in('after'));
    gmLiveOut(200, ['ok' => true, 'msgs' => array_map($pub, GmChat::messages((int)$d['ID'], $after)), 'status' => (string)$d['STATUS'],
        'card' => GmChat::card($d), 'online' => GmChat::online()]);
}

if ($act === 'list') {
    if (!$me['uid']) gmLiveOut(401, ['ok' => false]);
    gmLiveOut(200, ['ok' => true, 'tickets' => GmChat::tickets($me, (int)$in('company'))]);
}

if (!$req->isPost()) gmLiveOut(405, ['ok' => false]);
if (!check_bitrix_sessid()) gmLiveOut(403, ['ok' => false, 'error' => 'Страница устарела — обновите её и напишите ещё раз.']);
require_once $_SERVER['DOCUMENT_ROOT'] . '/local/components/gomark/cabinet/lib/ratelimit.php';

if ($act === 'resume') {
    $id = GmChat::resumeId($in('k'));
    $d = $id ? GmChat::byId($id) : null;
    if (!$d) gmLiveOut(404, ['ok' => false, 'error' => 'Ссылка устарела. Напишите нам снова — менеджер ответит.']);
    if (!GomarkRateLimit::hit('chat:resume:' . GomarkRateLimit::ip(), 20, 3600)) gmLiveOut(429, ['ok' => false]);
    gmLiveOut(200, ['ok' => true, 'id' => (int)$d['ID'], 'kind' => (string)$d['KIND'], 'token' => GmChat::rotate((int)$d['ID'])]);
}

if ($act === 'close') {
    $d = $resolve();
    if ($d) GmChat::close((int)$d['ID'], 'visitor');
    gmLiveOut(200, ['ok' => true]);
}

if (!GmChat::liveFor()) gmLiveOut(403, ['ok' => false, 'live' => false, 'error' => 'Чат с менеджером сейчас недоступен. Позвоните: 8 800 302-99-79.']);

if ($act === 'start') {
    $kind = $in('kind') === 'ticket' ? 'ticket' : 'chat';
    if (trim($in('website')) !== '') gmLiveOut(200, ['ok' => false]);
    $page = GmChat::clean($in('page'), 300);
    if ($page !== '' && $page[0] !== '/') $page = '';
    if ($me['uid']) {
        // клиент кабинета: анкета не нужна — контакт из учётной записи
        $name = $me['name'];
        $contact = $me['email'] !== '' ? $me['email'] : $me['phone'];
        $company = (int)$in('company');
        if ($company && !GmChat::company($me, $company)) $company = 0;
        if (!$company && $me['companies']) $company = (int)$me['companies'][0]['id'];
        if ($kind === 'chat' && ($open = GmChat::userChat($me))) {
            gmLiveOut(200, ['ok' => true, 'id' => (int)$open['ID'], 'token' => GmChat::rotate((int)$open['ID']), 'online' => GmChat::online()]);
        }
    } else {
        if ($kind === 'ticket') gmLiveOut(401, ['ok' => false, 'error' => 'Войдите в личный кабинет, чтобы создать обращение.']);
        if ($in('agree') !== 'Y') gmLiveOut(422, ['ok' => false, 'error' => 'Нужно согласие на обработку персональных данных.']);
        $name = GmChat::clean($in('name'), 60);
        $contact = GmChat::clean($in('contact'), 120);
        $digits = preg_replace('/\D+/', '', $contact) ?? '';
        $phone = preg_match('/^[+\d\s().-]+$/', $contact) && strlen($digits) >= 10 && strlen($digits) <= 15;
        if (!filter_var($contact, FILTER_VALIDATE_EMAIL) && !$phone) gmLiveOut(422, ['ok' => false, 'error' => 'Укажите телефон или e-mail, чтобы ответ не потерялся.']);
        $company = 0;
    }
    if (!GomarkRateLimit::hit('chat:start:' . ($me['uid'] ? 'u' . $me['uid'] : GomarkRateLimit::ip()), $me['uid'] ? 20 : 5, 3600)) {
        gmLiveOut(429, ['ok' => false, 'error' => 'Слишком много новых обращений подряд. Позвоните: 8 800 302-99-79.']);
    }
    [$id, $tok] = GmChat::create(['kind' => $kind, 'name' => $name, 'contact' => $contact, 'page' => $page, 'company' => $company,
        'history' => GmChat::clean($in('history'), 3500), 'ctx_type' => preg_replace('/[^a-z_]/', '', $in('ctx_type')) ?? '',
        'ctx_id' => GmChat::clean($in('ctx_id'), 60), 'ctx_title' => GmChat::clean($in('ctx_title'), 200)]);
    gmLiveOut(200, ['ok' => true, 'id' => $id, 'token' => $tok, 'online' => GmChat::online()]);
}

if ($act === 'send') {
    $d = $resolve();
    if (!$d) gmLiveOut(404, ['ok' => false, 'error' => 'gone']);
    $text = GmChat::clean($in('text'), 2000);
    if ($text === '') gmLiveOut(422, ['ok' => false, 'error' => 'Пустое сообщение.']);
    if (!GomarkRateLimit::hit('chat:send:' . $d['ID'], 30, 600)) gmLiveOut(429, ['ok' => false, 'error' => 'Слишком много сообщений подряд — подождите немного.']);
    gmLiveOut(200, ['ok' => true, 'id' => GmChat::visitor($d, $text)]);
}

gmLiveOut(400, ['ok' => false]);
