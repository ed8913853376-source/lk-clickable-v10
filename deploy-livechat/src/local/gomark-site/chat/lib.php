<?php
/**
 * GoMark — единый чат сайта и кабинета ↔ 1С (Система взаимодействия). 14.12.2026, v2.
 * Логика: https://claude.ai/artifact/XWSjTYm8jdner16hov8Lax ; ТЗ 1С: https://claude.ai/artifact/753eL151LihY7JKfYVkPPz
 *
 * Виды переписки (KIND):
 *   chat    — «Написать менеджеру» в окне помощника (гость или клиент), статусы open | closed;
 *   ticket  — обращение клиента кабинета: к компании и (необязательно) объекту, статусы new | in_progress | waiting | resolved;
 *   request — заявка с любой веб-формы сайта (событие form:onAfterResultAdd), статусы new | done.
 * Всё уходит в 1С одним методом: POST {КБ_Кабинет}/chat/messages. Ответы менеджера и статусы — POST /api/1c/v1/chat-message.
 * Доступ: гость — по токену диалога (браузер) или ссылке из письма; клиент — по учётной записи; обращения компании видят все её сотрудники.
 *
 * Настройки (модуль gomark.chat): live N|admin|Y; send1c Y|N; in_hash — sha256 токена 1С; notify — e-mail о новом диалоге;
 * mail_client Y|N — письмо клиенту «Вам ответили» через 15 минут непрочитанного ответа; requests Y|N — заявки с веб-форм в общий канал;
 * test_company — ID компании, обращения которой видит администратор без своей компании (проверка).
 */
use Bitrix\Main\Application;
use Bitrix\Main\Config\Option;

class GmChat
{
    public const MOD = 'gomark.chat';
    public const T_D = 'gm_chat_dialog';
    public const T_M = 'gm_chat_msg';
    public const KINDS = ['chat', 'ticket', 'request'];
    public const TICKET_ST = ['new', 'in_progress', 'waiting', 'resolved'];
    public const AGENT = "(require_once \$_SERVER['DOCUMENT_ROOT'].'/local/gomark-site/chat/lib.php') ? \\GmChat::agent() : '';";

    /* ---------- база ---------- */

    private static function c()
    {
        return Application::getConnection();
    }

    private static function q(string $s): string
    {
        return "'" . self::c()->getSqlHelper()->forSql($s) . "'";
    }

    public static function ensure(): void
    {
        static $done = false;
        if ($done) return;
        $c = self::c();
        $c->queryExecute('CREATE TABLE IF NOT EXISTS ' . self::T_D . ' (
            ID INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            TOKEN_HASH CHAR(64) NOT NULL,
            CREATED DATETIME NOT NULL,
            UPDATED DATETIME NOT NULL,
            NAME VARCHAR(100) NOT NULL DEFAULT \'\',
            CONTACT VARCHAR(120) NOT NULL DEFAULT \'\',
            PAGE VARCHAR(300) NOT NULL DEFAULT \'\',
            IP VARCHAR(45) NOT NULL DEFAULT \'\',
            USER_ID INT UNSIGNED NOT NULL DEFAULT 0,
            STATUS VARCHAR(20) NOT NULL DEFAULT \'open\',
            ONEC_ID VARCHAR(100) NOT NULL DEFAULT \'\',
            HISTORY TEXT NULL,
            LAST_SEEN DATETIME NULL,
            UNIQUE KEY ux_token (TOKEN_HASH),
            KEY ix_upd (UPDATED)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        $c->queryExecute('CREATE TABLE IF NOT EXISTS ' . self::T_M . ' (
            ID INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            DIALOG_ID INT UNSIGNED NOT NULL,
            DIR VARCHAR(3) NOT NULL,
            AUTHOR VARCHAR(100) NOT NULL DEFAULT \'\',
            TEXT TEXT NOT NULL,
            CREATED DATETIME NOT NULL,
            EVENT_ID VARCHAR(100) NULL,
            SENT_1C CHAR(1) NOT NULL DEFAULT \'N\',
            TRIES TINYINT UNSIGNED NOT NULL DEFAULT 0,
            ERR VARCHAR(255) NOT NULL DEFAULT \'\',
            UNIQUE KEY ux_event (EVENT_ID),
            KEY ix_dialog (DIALOG_ID, ID)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        // v2: виды переписки, компания, объект, прочитано, письма
        $have = [];
        $r = $c->query('SHOW COLUMNS FROM ' . self::T_D);
        while ($x = $r->fetch()) $have[$x['Field']] = $x['Type'];
        $add = [
            'KIND' => "VARCHAR(10) NOT NULL DEFAULT 'chat'",
            'COMPANY_ID' => 'INT UNSIGNED NOT NULL DEFAULT 0',
            'TITLE' => "VARCHAR(200) NOT NULL DEFAULT ''",
            'CTX_TYPE' => "VARCHAR(20) NOT NULL DEFAULT ''",
            'CTX_ID' => "VARCHAR(60) NOT NULL DEFAULT ''",
            'CTX_TITLE' => "VARCHAR(200) NOT NULL DEFAULT ''",
            'READ_OUT' => 'INT UNSIGNED NOT NULL DEFAULT 0',
            'MAIL_OUT' => 'INT UNSIGNED NOT NULL DEFAULT 0',
            'FORM_RESULT' => 'INT UNSIGNED NOT NULL DEFAULT 0',
        ];
        $added = false;
        foreach ($add as $col => $def) {
            if (!isset($have[$col])) { $c->queryExecute('ALTER TABLE ' . self::T_D . ' ADD ' . $col . ' ' . $def); $added = true; }
        }
        if (isset($have['STATUS']) && stripos($have['STATUS'], 'varchar(10)') !== false) {
            $c->queryExecute('ALTER TABLE ' . self::T_D . " MODIFY STATUS VARCHAR(20) NOT NULL DEFAULT 'open'");
        }
        if ($added && !isset($have['COMPANY_ID'])) {
            $c->queryExecute('ALTER TABLE ' . self::T_D . ' ADD KEY ix_company (COMPANY_ID, KIND), ADD KEY ix_user (USER_ID, KIND)');
        }
        $done = true;
    }

    /* ---------- настройки ---------- */

    public static function opt(string $k, string $def = ''): string
    {
        return (string)Option::get(self::MOD, $k, $def);
    }

    public static function setOpt(string $k, string $v): void
    {
        Option::set(self::MOD, $k, $v);
    }

    private static function isAdmin(): bool
    {
        global $USER;
        return is_object($USER) && $USER->IsAdmin();
    }

    /** Включён ли живой чат для текущего посетителя. */
    public static function liveFor(): bool
    {
        $m = self::opt('live', 'N');
        return $m === 'Y' || ($m === 'admin' && self::isAdmin());
    }

    /** Рабочее время менеджеров: Пн–Пт 9:00–18:00 по Томску. */
    public static function online(): bool
    {
        $t = new \DateTime('now', new \DateTimeZone('Asia/Tomsk'));
        $d = (int)$t->format('N');
        $h = (int)$t->format('G');
        return $d <= 5 && $h >= 9 && $h < 18;
    }

    public static function clean(string $s, int $max): string
    {
        $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $s) ?? '';
        $s = preg_replace("/\r\n?/", "\n", $s) ?? '';
        return trim(mb_substr($s, 0, $max));
    }

    /* ---------- кто пишет ---------- */

    /** Текущий пользователь сайта и его компании (из загрузки 1С: b_gm_company / b_gm_member). */
    public static function me(): array
    {
        static $me = null;
        if ($me !== null) return $me;
        global $USER;
        $me = ['uid' => 0, 'name' => '', 'email' => '', 'phone' => '', 'companies' => []];
        if (!is_object($USER) || !$USER->IsAuthorized()) return $me;
        $uid = (int)$USER->GetID();
        $u = \CUser::GetByID($uid)->Fetch() ?: [];
        $me['uid'] = $uid;
        $me['name'] = trim((string)($u['NAME'] ?? '') . ' ' . (string)($u['LAST_NAME'] ?? '')) ?: (string)($u['LOGIN'] ?? '');
        $me['email'] = filter_var((string)($u['EMAIL'] ?? ''), FILTER_VALIDATE_EMAIL) ? (string)$u['EMAIL'] : '';
        $me['phone'] = (string)($u['PERSONAL_PHONE'] ?? '') ?: (string)($u['PERSONAL_MOBILE'] ?? '');
        $lib = $_SERVER['DOCUMENT_ROOT'] . '/local/components/gomark/cabinet/lib/company.php';
        if (is_file($lib)) {
            require_once $lib;
            if (class_exists('GomarkCabinetCompany')) {
                foreach (\GomarkCabinetCompany::memberships($uid) as $m) {
                    $me['companies'][] = ['id' => (int)$m['id'], 'name' => (string)$m['name'], 'xml' => (string)$m['xml'], 'contact' => (string)$m['contact']];
                }
            }
        }
        // проверка администратором: обращения выбранной компании (настройка на /bitrix/admin/gm_chat.php)
        $tc = (int)self::opt('test_company', '0');
        if (!$me['companies'] && $tc > 0 && $USER->IsAdmin()) {
            $r = self::c()->query('SELECT ID, UF_NAME, UF_XML_ID FROM b_gm_company WHERE ID = ' . $tc)->fetch();
            if ($r) $me['companies'][] = ['id' => (int)$r['ID'], 'name' => (string)$r['UF_NAME'] . ' (проверка)', 'xml' => (string)$r['UF_XML_ID'], 'contact' => ''];
        }
        return $me;
    }

    public static function company(array $me, int $id): ?array
    {
        foreach ($me['companies'] as $c) {
            if ($c['id'] === $id) return $c;
        }
        return null;
    }

    /** Может ли текущий посетитель видеть диалог: токен браузера, автор или сотрудник компании. */
    public static function canSee(?array $d, string $token = ''): bool
    {
        if (!$d) return false;
        if ($token !== '' && hash_equals((string)$d['TOKEN_HASH'], hash('sha256', $token))) return true;
        $me = self::me();
        if (!$me['uid']) return false;
        if ((int)$d['USER_ID'] === $me['uid']) return true;
        return (int)$d['COMPANY_ID'] > 0 && self::company($me, (int)$d['COMPANY_ID']) !== null;
    }

    /* ---------- диалоги ---------- */

    /** Новый диалог. $o: kind, name, contact, page, history, company, ctx_type, ctx_id, ctx_title, title, status, uid. Возвращает [id, token]. */
    public static function create(array $o): array
    {
        self::ensure();
        $me = self::me();
        $kind = in_array($o['kind'] ?? 'chat', self::KINDS, true) ? $o['kind'] : 'chat';
        $status = $o['status'] ?? ($kind === 'chat' ? 'open' : 'new');
        $token = bin2hex(random_bytes(24));
        $f = [
            'TOKEN_HASH' => hash('sha256', $token), 'NAME' => mb_substr((string)($o['name'] ?? ''), 0, 100), 'CONTACT' => mb_substr((string)($o['contact'] ?? ''), 0, 120),
            'PAGE' => mb_substr((string)($o['page'] ?? ''), 0, 300), 'IP' => (string)($_SERVER['REMOTE_ADDR'] ?? ''), 'HISTORY' => (string)($o['history'] ?? ''),
            'KIND' => $kind, 'STATUS' => $status, 'TITLE' => mb_substr((string)($o['title'] ?? ''), 0, 200),
            'CTX_TYPE' => mb_substr((string)($o['ctx_type'] ?? ''), 0, 20), 'CTX_ID' => mb_substr((string)($o['ctx_id'] ?? ''), 0, 60),
            'CTX_TITLE' => mb_substr((string)($o['ctx_title'] ?? ''), 0, 200),
        ];
        $uid = array_key_exists('uid', $o) ? (int)$o['uid'] : (int)$me['uid'];
        $cols = 'CREATED, UPDATED, USER_ID, COMPANY_ID, FORM_RESULT';
        $vals = 'NOW(), NOW(), ' . $uid . ', ' . (int)($o['company'] ?? 0) . ', ' . (int)($o['form_result'] ?? 0);
        foreach ($f as $k => $v) {
            $cols .= ', ' . $k;
            $vals .= ', ' . self::q($v);
        }
        self::c()->queryExecute('INSERT INTO ' . self::T_D . ' (' . $cols . ') VALUES (' . $vals . ')');
        $id = (int)self::c()->getInsertedId();
        if ($kind === 'chat') self::sys($id, 'Начат чат' . ($f['PAGE'] !== '' ? ' на странице ' . $f['PAGE'] : '') . '.');
        if ($kind === 'ticket') self::sys($id, 'Обращение №' . $id . ' создано' . ($f['CTX_TITLE'] !== '' ? ': ' . $f['CTX_TITLE'] : '') . '.');
        return [$id, $token];
    }

    public static function byToken(string $token): ?array
    {
        if (!preg_match('/^[0-9a-f]{48}$/', $token)) return null;
        self::ensure();
        $r = self::c()->query('SELECT * FROM ' . self::T_D . ' WHERE TOKEN_HASH = ' . self::q(hash('sha256', $token)))->fetch();
        return $r ?: null;
    }

    public static function byId(int $id): ?array
    {
        self::ensure();
        $r = self::c()->query('SELECT * FROM ' . self::T_D . ' WHERE ID = ' . $id)->fetch();
        return $r ?: null;
    }

    /** Новый токен диалога (возврат по ссылке из письма) — прежний токен браузера перестаёт действовать. */
    public static function rotate(int $id): string
    {
        $token = bin2hex(random_bytes(24));
        self::c()->queryExecute('UPDATE ' . self::T_D . ' SET TOKEN_HASH = ' . self::q(hash('sha256', $token)) . ' WHERE ID = ' . $id);
        return $token;
    }

    private static function touch(int $id): void
    {
        self::c()->queryExecute('UPDATE ' . self::T_D . ' SET UPDATED = NOW() WHERE ID = ' . $id);
    }

    private static function setStatus(int $id, string $st): void
    {
        self::c()->queryExecute('UPDATE ' . self::T_D . ' SET STATUS = ' . self::q($st) . ', UPDATED = NOW() WHERE ID = ' . $id);
    }

    public static function sys(int $dialogId, string $text): void
    {
        self::c()->queryExecute('INSERT INTO ' . self::T_M . ' (DIALOG_ID, DIR, AUTHOR, TEXT, CREATED, SENT_1C) VALUES ('
            . $dialogId . ", 'sys', '', " . self::q($text) . ", NOW(), 'X')");
    }

    /** Сообщение клиента: записать и передать в 1С. Завершённый чат или решённое обращение открывается снова. */
    public static function visitor(array $d, string $text, string $author = ''): int
    {
        $id = (int)$d['ID'];
        $me = self::me();
        $author = $author !== '' ? $author : ((string)$d['NAME'] !== '' ? (string)$d['NAME'] : (string)$me['name']);
        self::c()->queryExecute('INSERT INTO ' . self::T_M . ' (DIALOG_ID, DIR, AUTHOR, TEXT, CREATED) VALUES ('
            . $id . ", 'in', " . self::q(mb_substr($author, 0, 100)) . ', ' . self::q($text) . ', NOW())');
        $mid = (int)self::c()->getInsertedId();
        $st = (string)$d['STATUS'];
        if ($d['KIND'] === 'chat' && $st !== 'open') self::setStatus($id, 'open');
        if ($d['KIND'] === 'ticket' && $st === 'resolved') { self::setStatus($id, 'new'); self::sys($id, 'Клиент снова открыл обращение.'); }
        if ($d['KIND'] === 'ticket' && $st === 'waiting') self::setStatus($id, 'in_progress');
        if ((string)$d['TITLE'] === '' && $d['KIND'] !== 'chat') {
            self::c()->queryExecute('UPDATE ' . self::T_D . ' SET TITLE = ' . self::q(mb_substr(preg_replace('/\s+/u', ' ', $text) ?? '', 0, 90)) . ' WHERE ID = ' . $id);
        }
        self::touch($id);
        if (self::count($id, 'in') === 1) self::notify(self::byId($id) ?: $d, $text);
        self::flush($id);
        return $mid;
    }

    /** Ответ менеджера (из 1С или админки сайта). $event — ключ от повторов. */
    public static function manager(int $dialogId, string $text, string $author, string $event = ''): bool
    {
        self::ensure();
        $ev = $event === '' ? 'NULL' : self::q($event);
        try {
            self::c()->queryExecute('INSERT INTO ' . self::T_M . ' (DIALOG_ID, DIR, AUTHOR, TEXT, CREATED, EVENT_ID, SENT_1C) VALUES ('
                . $dialogId . ", 'out', " . self::q(mb_substr($author, 0, 100)) . ', ' . self::q($text) . ', NOW(), ' . $ev . ", 'X')");
        } catch (\Throwable $e) {
            if ($event !== '' && self::c()->query('SELECT ID FROM ' . self::T_M . ' WHERE EVENT_ID = ' . $ev)->fetch()) return true;
            throw $e;
        }
        $d = self::byId($dialogId);
        if ($d && $d['KIND'] === 'ticket' && $d['STATUS'] === 'new') self::setStatus($dialogId, 'in_progress');
        if ($d && $d['KIND'] === 'request' && $d['STATUS'] === 'new') self::setStatus($dialogId, 'done');
        if ($d && $d['KIND'] === 'chat' && $d['STATUS'] !== 'open') self::setStatus($dialogId, 'open');
        self::touch($dialogId);
        return true;
    }

    public const LABELS = ['new' => 'Новое', 'in_progress' => 'В работе', 'waiting' => 'Ждёт вашего ответа', 'resolved' => 'Решено',
        'open' => 'Открыт', 'closed' => 'Завершён', 'done' => 'Обработана'];

    /** Статус из 1С, от клиента или из админки. */
    public static function status(int $dialogId, string $st, string $by = 'manager'): bool
    {
        $d = self::byId($dialogId);
        if (!$d) return false;
        $ok = ($d['KIND'] === 'ticket' && in_array($st, self::TICKET_ST, true)) || ($d['KIND'] === 'chat' && in_array($st, ['open', 'closed'], true))
            || ($d['KIND'] === 'request' && in_array($st, ['new', 'done'], true));
        if (!$ok || $d['STATUS'] === $st) return $ok;
        self::setStatus($dialogId, $st);
        if ($d['KIND'] === 'chat' && $st === 'closed') self::sys($dialogId, $by === 'visitor' ? 'Посетитель завершил чат.' : 'Менеджер завершил чат.');
        elseif ($d['KIND'] === 'ticket') self::sys($dialogId, 'Статус: ' . self::LABELS[$st] . ($by === 'visitor' ? ' (отметил клиент)' : '') . '.');
        return true;
    }

    /** Завершить: чат → closed, обращение → resolved, заявка → done. Клиентское завершение уходит в 1С событием. */
    public static function close(int $dialogId, string $by): void
    {
        $d = self::byId($dialogId);
        if (!$d) return;
        self::status($dialogId, $d['KIND'] === 'ticket' ? 'resolved' : ($d['KIND'] === 'request' ? 'done' : 'closed'), $by);
        if ($by === 'visitor' && self::opt('send1c', 'N') === 'Y') self::event($d, 'close');
    }

    private static function count(int $dialogId, string $dir): int
    {
        $r = self::c()->query('SELECT COUNT(*) N FROM ' . self::T_M . ' WHERE DIALOG_ID = ' . $dialogId . ' AND DIR = ' . self::q($dir))->fetch();
        return (int)($r['N'] ?? 0);
    }

    public static function messages(int $dialogId, int $after = 0, int $limit = 300): array
    {
        self::ensure();
        $res = self::c()->query('SELECT ID, DIR, AUTHOR, TEXT, UNIX_TIMESTAMP(CREATED) TS, SENT_1C, ERR FROM ' . self::T_M
            . ' WHERE DIALOG_ID = ' . $dialogId . ' AND ID > ' . $after . ' ORDER BY ID LIMIT ' . $limit);
        $out = [];
        while ($r = $res->fetch()) {
            $out[] = ['id' => (int)$r['ID'], 'dir' => $r['DIR'], 'author' => (string)$r['AUTHOR'], 'text' => (string)$r['TEXT'],
                'ts' => (int)$r['TS'] * 1000, 'sent' => $r['SENT_1C'], 'err' => (string)$r['ERR']];
        }
        return $out;
    }

    /** Посетитель на связи; $upto — до какого ответа менеджера прочитано. */
    public static function seen(int $dialogId, int $upto = 0): void
    {
        self::c()->queryExecute('UPDATE ' . self::T_D . ' SET LAST_SEEN = NOW()' . ($upto > 0 ? ', READ_OUT = GREATEST(READ_OUT, ' . $upto . ')' : '') . ' WHERE ID = ' . $dialogId);
    }

    /** Карточка диалога для окна чата и списков. */
    public static function card(array $d): array
    {
        $last = self::c()->query('SELECT DIR, AUTHOR, TEXT, UNIX_TIMESTAMP(CREATED) TS FROM ' . self::T_M . ' WHERE DIALOG_ID = ' . (int)$d['ID']
            . " AND DIR <> 'sys' ORDER BY ID DESC LIMIT 1")->fetch();
        $unread = self::c()->query('SELECT COUNT(*) N FROM ' . self::T_M . ' WHERE DIALOG_ID = ' . (int)$d['ID'] . " AND DIR = 'out' AND ID > " . (int)$d['READ_OUT'])->fetch();
        return ['id' => (int)$d['ID'], 'kind' => (string)$d['KIND'], 'status' => (string)$d['STATUS'], 'statusLabel' => self::LABELS[$d['STATUS']] ?? (string)$d['STATUS'],
            'title' => (string)$d['TITLE'],
            'ctx' => (string)$d['CTX_TYPE'] !== '' ? ['type' => (string)$d['CTX_TYPE'], 'id' => (string)$d['CTX_ID'], 'title' => (string)$d['CTX_TITLE']] : null,
            'company' => (int)$d['COMPANY_ID'], 'updated' => strtotime((string)$d['UPDATED']) * 1000,
            'last' => $last ? ['dir' => $last['DIR'], 'author' => $last['DIR'] === 'out' ? (string)$last['AUTHOR'] : '', 'text' => mb_substr((string)$last['TEXT'], 0, 140), 'ts' => (int)$last['TS'] * 1000] : null,
            'unread' => (int)($unread['N'] ?? 0)];
    }

    /** Обращения компании (видят все сотрудники) или личные — если компании нет. */
    public static function tickets(array $me, int $companyId): array
    {
        self::ensure();
        if (!$me['uid']) return [];
        $where = $companyId > 0 && self::company($me, $companyId)
            ? 'COMPANY_ID = ' . $companyId
            : 'USER_ID = ' . (int)$me['uid'] . ' AND COMPANY_ID = 0';
        $res = self::c()->query('SELECT * FROM ' . self::T_D . " WHERE KIND = 'ticket' AND " . $where . ' ORDER BY UPDATED DESC LIMIT 100');
        $out = [];
        while ($d = $res->fetch()) $out[] = self::card($d);
        return $out;
    }

    /** Открытый чат клиента (вход с другого устройства). */
    public static function userChat(array $me): ?array
    {
        if (!$me['uid']) return null;
        self::ensure();
        $r = self::c()->query('SELECT * FROM ' . self::T_D . " WHERE KIND = 'chat' AND STATUS = 'open' AND USER_ID = " . (int)$me['uid'] . ' ORDER BY UPDATED DESC LIMIT 1')->fetch();
        return $r ?: null;
    }

    /** Гость вошёл в кабинет — его чат привязывается к учётной записи и компании. */
    public static function attach(array $d): void
    {
        $me = self::me();
        if (!$me['uid'] || (int)$d['USER_ID'] > 0) return;
        $co = (int)($me['companies'][0]['id'] ?? 0);
        self::c()->queryExecute('UPDATE ' . self::T_D . ' SET USER_ID = ' . (int)$me['uid'] . ', COMPANY_ID = ' . $co . ' WHERE ID = ' . (int)$d['ID']);
    }

    /* ---------- заявки с веб-форм ---------- */

    /** form:onAfterResultAdd — любая веб-форма сайта: главная, «Заказать звонок», формы Аспро, заявки из окна помощника. */
    public static function onFormResult($formId, $resultId): void
    {
        try {
            if (self::opt('requests', 'Y') !== 'Y' || !\Bitrix\Main\Loader::includeModule('form')) return;
            $form = \CForm::GetByID((int)$formId)->Fetch();
            $arAnswer = [];
            $arResult = [];
            \CFormResult::GetDataByID((int)$resultId, [], $arResult, $arAnswer);
            $lines = [];
            $name = $phone = $email = $topic = '';
            foreach ((array)$arAnswer as $sid => $answers) {
                foreach ((array)$answers as $a) {
                    $v = trim((string)(($a['USER_TEXT'] ?? '') !== '' ? $a['USER_TEXT'] : ($a['ANSWER_TEXT'] ?? '')));
                    if ($v === '' || $v === '—') continue;
                    $title = (string)($a['TITLE'] ?? $sid);
                    $u = strtoupper((string)$sid);
                    if ($name === '' && (strpos($u, 'NAME') !== false || $u === 'FIO' || mb_stripos($title, 'имя') !== false)) $name = $v;
                    if ($phone === '' && (strpos($u, 'PHONE') !== false || mb_stripos($title, 'телефон') !== false)) $phone = $v;
                    if ($email === '' && filter_var($v, FILTER_VALIDATE_EMAIL)) $email = $v;
                    if ($topic === '' && in_array($u, ['NEED_PRODUCT', 'PRODUCT', 'SERVICE', 'TOPIC'], true)) $topic = $v;
                    $lines[] = $title . ': ' . $v;
                }
            }
            $formName = (string)($form['NAME'] ?? ('Форма ' . $formId));
            $page = (string)parse_url((string)($_POST['source_page'] ?? $_POST['page'] ?? $_SERVER['HTTP_REFERER'] ?? ''), PHP_URL_PATH);
            $me = self::me();
            [$id] = self::create(['kind' => 'request', 'name' => $name !== '' && $name !== 'Заявка с главной' ? $name : (string)$me['name'],
                'contact' => $phone !== '' ? $phone : ($email !== '' ? $email : (string)$me['email']),
                'page' => $page, 'title' => $formName . ($topic !== '' ? ': ' . $topic : ''), 'form_result' => (int)$resultId,
                'company' => (int)($me['companies'][0]['id'] ?? 0)]);
            $d = self::byId($id);
            if ($d) self::visitor($d, mb_substr("Заявка с сайта — «" . $formName . "»\n" . implode("\n", $lines), 0, 4000));
        } catch (\Throwable $e) {
            // заявка уже сохранена веб-формой и ушла письмом — ошибка чата её не ломает
        }
    }

    /* ---------- передача в 1С ---------- */

    public static function payload(array $d, array $m, bool $first): array
    {
        $contact = (string)$d['CONTACT'];
        $email = filter_var($contact, FILTER_VALIDATE_EMAIL) ? $contact : '';
        $host = (string)Option::get('main', 'server_name', 'gomark.ru');
        $client = null;
        if ((int)$d['USER_ID'] > 0) {
            $client = ['site_user_id' => (int)$d['USER_ID']];
            if ((int)$d['COMPANY_ID'] > 0) {
                $co = self::c()->query('SELECT UF_XML_ID, UF_NAME FROM b_gm_company WHERE ID = ' . (int)$d['COMPANY_ID'])->fetch();
                $mem = self::c()->query('SELECT UF_CONTACT_XML_ID FROM b_gm_member WHERE UF_COMPANY_ID = ' . (int)$d['COMPANY_ID'] . ' AND UF_USER_ID = ' . (int)$d['USER_ID'] . ' LIMIT 1')->fetch();
                if ($co) { $client['partner_guid'] = (string)$co['UF_XML_ID']; $client['company_name'] = (string)$co['UF_NAME']; }
                if ($mem && (string)$mem['UF_CONTACT_XML_ID'] !== '') $client['contact_guid'] = (string)$mem['UF_CONTACT_XML_ID'];
            }
        }
        $p = [
            'event_id' => 'site-chat-msg-' . $m['ID'],
            'dialog_id' => 's-' . $d['ID'],
            'kind' => (string)$d['KIND'],
            'title' => (string)$d['TITLE'],
            'text' => (string)$m['TEXT'],
            'sent_at' => date('c', strtotime((string)$m['CREATED'])),
            'first' => $first,
            'visitor' => array_filter([
                'name' => (string)$m['AUTHOR'] !== '' ? (string)$m['AUTHOR'] : (string)$d['NAME'],
                'phone' => $email === '' ? $contact : '',
                'email' => $email,
                'page' => (string)$d['PAGE'] !== '' ? 'https://' . $host . $d['PAGE'] : '',
            ], function ($v) { return $v !== '' && $v !== null; }),
            'admin_url' => 'https://' . $host . '/bitrix/admin/gm_chat.php?id=' . $d['ID'],
        ];
        if ($client) $p['client'] = $client;
        if ((string)$d['CTX_TYPE'] !== '') $p['context'] = ['type' => (string)$d['CTX_TYPE'], 'site_id' => (string)$d['CTX_ID'], 'title' => (string)$d['CTX_TITLE']];
        if ($first && trim((string)$d['HISTORY']) !== '') $p['history'] = (string)$d['HISTORY'];
        return $p;
    }

    private static function lib1c(): bool
    {
        $lib = $_SERVER['DOCUMENT_ROOT'] . '/local/components/gomark/cabinet/lib/cloud_resource.php';
        if (!is_file($lib)) return false;
        require_once $lib;
        return class_exists('GomarkCloudResource');
    }

    /** Служебное событие в 1С (клиент завершил чат или закрыл обращение). */
    private static function event(array $d, string $kind): void
    {
        if (!self::lib1c()) return;
        $body = json_encode(['event_id' => 'site-chat-' . $kind . '-' . $d['ID'] . '-' . time(), 'dialog_id' => 's-' . $d['ID'], 'kind' => $kind], JSON_UNESCAPED_UNICODE);
        \GomarkCloudResource::call('POST', '/chat/messages', $body, 10);
    }

    /** Отправить в 1С неотправленные сообщения (одного диалога или всех). */
    public static function flush(int $dialogId = 0, int $limit = 10): int
    {
        if (self::opt('send1c', 'N') !== 'Y' || !self::lib1c()) return 0;
        self::ensure();
        $res = self::c()->query('SELECT * FROM ' . self::T_M . " WHERE DIR = 'in' AND SENT_1C = 'N' AND TRIES < 20"
            . ($dialogId ? ' AND DIALOG_ID = ' . $dialogId : '') . ' ORDER BY ID LIMIT ' . $limit);
        $sent = 0;
        while ($m = $res->fetch()) {
            $d = self::byId((int)$m['DIALOG_ID']);
            if (!$d) continue;
            $first = !self::c()->query('SELECT ID FROM ' . self::T_M . ' WHERE DIALOG_ID = ' . (int)$d['ID']
                . " AND DIR = 'in' AND SENT_1C = 'Y' LIMIT 1")->fetch();
            $body = json_encode(self::payload($d, $m, $first), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $r = \GomarkCloudResource::call('POST', '/chat/messages', $body, 15);
            $ok = in_array($r['code'], [200, 201], true) && is_array($r['json']) && !empty($r['json']['ok']);
            if ($ok) {
                $sent++;
                self::c()->queryExecute('UPDATE ' . self::T_M . " SET SENT_1C = 'Y', ERR = '' WHERE ID = " . (int)$m['ID']);
                $ext = (string)($r['json']['discussion_id'] ?? '');
                if ($ext !== '' && (string)$d['ONEC_ID'] === '') {
                    self::c()->queryExecute('UPDATE ' . self::T_D . ' SET ONEC_ID = ' . self::q(mb_substr($ext, 0, 100)) . ' WHERE ID = ' . (int)$d['ID']);
                }
            } else {
                $err = $r['err'] !== '' ? $r['err'] : ('HTTP ' . $r['code'] . ' ' . mb_substr(strip_tags((string)$r['body']), 0, 150));
                self::c()->queryExecute('UPDATE ' . self::T_M . ' SET TRIES = TRIES + 1, ERR = ' . self::q(mb_substr($err, 0, 255)) . ' WHERE ID = ' . (int)$m['ID']);
            }
        }
        return $sent;
    }

    /** Агент раз в 2 минуты: дослать в 1С и отправить письма «Вам ответили». */
    public static function agent(): string
    {
        try { self::flush(0, 30); } catch (\Throwable $e) {}
        try { self::mailReplies(); } catch (\Throwable $e) {}
        return self::AGENT;
    }

    public static function installAgent(): void
    {
        \CAgent::RemoveAgent(self::AGENT, '');
        \CAgent::AddAgent(self::AGENT, '', 'N', 120);
    }

    /* ---------- письма клиенту ---------- */

    private static function secret(): string
    {
        $s = self::opt('link_secret', '');
        if ($s === '') { $s = bin2hex(random_bytes(32)); self::setOpt('link_secret', $s); }
        return $s;
    }

    /** Ссылка для гостя: открывает его диалог в окне чата (?gmchat=id.подпись). */
    public static function resumeKey(int $id): string
    {
        return $id . '.' . substr(hash_hmac('sha256', 'resume:' . $id, self::secret()), 0, 32);
    }

    public static function resumeId(string $k): int
    {
        if (!preg_match('/^(\d{1,10})\.([0-9a-f]{32})$/', $k, $m)) return 0;
        return hash_equals(substr(hash_hmac('sha256', 'resume:' . $m[1], self::secret()), 0, 32), $m[2]) ? (int)$m[1] : 0;
    }

    /** Адрес для письма клиенту: e-mail учётной записи или указанный в чате. */
    public static function recipient(array $d): string
    {
        if ((int)$d['USER_ID'] > 0) {
            $u = \CUser::GetByID((int)$d['USER_ID'])->Fetch();
            if ($u && filter_var((string)$u['EMAIL'], FILTER_VALIDATE_EMAIL)) return (string)$u['EMAIL'];
        }
        return filter_var((string)$d['CONTACT'], FILTER_VALIDATE_EMAIL) ? (string)$d['CONTACT'] : '';
    }

    /** Письмо клиенту, если ответ менеджера не прочитан 15 минут. $dry — только посчитать, без отправки. */
    public static function mailReplies(bool $dry = false): array
    {
        $out = [];
        if (self::opt('mail_client', 'Y') !== 'Y') return $out;
        self::ensure();
        $host = (string)Option::get('main', 'server_name', 'gomark.ru');
        $res = self::c()->query('SELECT d.*, MAX(m.ID) MAXOUT FROM ' . self::T_D . ' d JOIN ' . self::T_M . " m ON m.DIALOG_ID = d.ID AND m.DIR = 'out'"
            . ' WHERE m.ID > d.READ_OUT AND m.ID > d.MAIL_OUT AND m.CREATED < NOW() - INTERVAL 15 MINUTE AND m.CREATED > NOW() - INTERVAL 7 DAY'
            . ' GROUP BY d.ID LIMIT 20');
        while ($d = $res->fetch()) {
            $to = self::recipient($d);
            if (!$dry) self::c()->queryExecute('UPDATE ' . self::T_D . ' SET MAIL_OUT = ' . (int)$d['MAXOUT'] . ' WHERE ID = ' . (int)$d['ID']);
            if ($to === '') { $out[] = ['id' => (int)$d['ID'], 'to' => '', 'sent' => false]; continue; } // только телефон — менеджер позвонит
            $msgs = self::c()->query('SELECT AUTHOR, TEXT FROM ' . self::T_M . ' WHERE DIALOG_ID = ' . (int)$d['ID'] . " AND DIR = 'out' AND ID > " . (int)$d['READ_OUT'] . ' ORDER BY ID');
            $text = '';
            while ($m = $msgs->fetch()) $text .= ($m['AUTHOR'] !== '' ? $m['AUTHOR'] : 'Менеджер GoMark') . ":\n" . $m['TEXT'] . "\n\n";
            $link = (int)$d['USER_ID'] > 0
                ? 'https://' . $host . '/personal/?gmchat=' . (int)$d['ID'] . '#support'
                : 'https://' . $host . '/?gmchat=' . self::resumeKey((int)$d['ID']);
            $what = $d['KIND'] === 'ticket' ? 'по обращению №' . $d['ID'] . ((string)$d['TITLE'] !== '' ? ' «' . $d['TITLE'] . '»' : '')
                : ($d['KIND'] === 'request' ? 'на вашу заявку' : 'в чате на сайте');
            $mail = ['TO' => $to, 'SUBJECT' => 'GoMark: вам ответили ' . $what,
                'BODY' => "Здравствуйте!\n\nМенеджер GoMark ответил " . $what . ":\n\n" . trim($text) . "\n\nОткрыть переписку и ответить: " . $link
                    . "\n\nПисьмо отправлено автоматически: ответ не был прочитан на сайте. Отвечайте в окне чата на сайте.",
                'HEADER' => ['From' => (string)Option::get('main', 'email_from', 'info@gomark.ru')], 'CHARSET' => 'UTF-8', 'CONTENT_TYPE' => 'text'];
            $sent = false;
            if (!$dry) {
                try { $sent = (bool)\Bitrix\Main\Mail\Mail::send($mail); } catch (\Throwable $e) {}
            }
            $out[] = ['id' => (int)$d['ID'], 'to' => $to, 'sent' => $sent, 'subject' => $mail['SUBJECT'], 'link' => $link];
        }
        return $out;
    }

    /* ---------- приём из 1С ---------- */

    public static function tokenOk(string $header): bool
    {
        $hash = self::opt('in_hash', '');
        if ($hash === '' || !preg_match('/^Bearer\s+(\S{32,200})$/', trim($header), $m)) return false;
        return hash_equals($hash, hash('sha256', $m[1]));
    }

    public static function newToken(): string
    {
        $t = 'gmc_' . bin2hex(random_bytes(24));
        self::setOpt('in_hash', hash('sha256', $t));
        return $t;
    }

    /* ---------- письмо менеджерам ---------- */

    private static function notify(array $d, string $text): void
    {
        $to = self::opt('notify', '');
        if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL) || $d['KIND'] === 'request') return; // о заявках приходит письмо веб-формы
        $host = (string)Option::get('main', 'server_name', 'gomark.ru');
        $what = $d['KIND'] === 'ticket' ? 'Новое обращение №' . $d['ID'] : 'Новый чат на сайте';
        $body = $what . ".\n\nКто: " . trim($d['NAME'] . ' ' . $d['CONTACT']) . ((int)$d['USER_ID'] ? ' (пользователь сайта №' . (int)$d['USER_ID'] . ')' : '')
            . ((string)$d['CTX_TITLE'] !== '' ? "\nК чему: " . $d['CTX_TITLE'] : '') . "\nСтраница: " . $d['PAGE']
            . "\n\nСообщение:\n" . $text . "\n\nОтветить: https://" . $host . '/bitrix/admin/gm_chat.php?id=' . $d['ID']
            . (self::opt('send1c', 'N') === 'Y' ? "\n(передано и в 1С)" : '');
        try {
            \Bitrix\Main\Mail\Mail::send(['TO' => $to, 'SUBJECT' => $what . ': ' . ($d['NAME'] !== '' ? $d['NAME'] : 'клиент'), 'BODY' => $body,
                'HEADER' => ['From' => (string)Option::get('main', 'email_from', 'info@gomark.ru')], 'CHARSET' => 'UTF-8', 'CONTENT_TYPE' => 'text']);
        } catch (\Throwable $e) {
        }
    }
}
