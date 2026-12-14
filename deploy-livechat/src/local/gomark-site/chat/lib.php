<?php
/**
 * GoMark 14.12.2026 — живой чат сайта ↔ 1С (Система взаимодействия).
 *
 * Посетитель пишет в окне помощника (/local/gomark-site/fab/fab.js) → live.php → таблицы gm_chat_* →
 * POST {сервис КБ_Кабинет}/chat/messages (тот же адрес, учётка и закреплённый сертификат, что у облачной 1С).
 * Ответ менеджера из 1С приходит на POST /api/1c/v1/chat-message (Bearer-токен) → окно посетителя
 * забирает его опросом (live.php?act=poll). Менеджер может ответить и из админки сайта: /bitrix/admin/gm_chat.php.
 *
 * Настройки (модуль gomark.chat):
 *   live    — N (выключен) | admin (только администраторам сайта, для проверки) | Y (всем посетителям);
 *   send1c  — Y/N: передавать сообщения посетителей в 1С;
 *   in_hash — sha256 токена, с которым 1С присылает ответы (сам токен нигде не хранится);
 *   notify  — e-mail для уведомления о новом диалоге (пусто — не уведомлять).
 */
use Bitrix\Main\Application;
use Bitrix\Main\Config\Option;

class GmChat
{
    public const MOD = 'gomark.chat';
    public const T_D = 'gm_chat_dialog';
    public const T_M = 'gm_chat_msg';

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
            STATUS VARCHAR(10) NOT NULL DEFAULT \'open\',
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

    /** Включён ли живой чат для текущего посетителя. */
    public static function liveFor(): bool
    {
        $m = self::opt('live', 'N');
        if ($m === 'Y') return true;
        if ($m === 'admin') {
            global $USER;
            return is_object($USER) && $USER->IsAdmin();
        }
        return false;
    }

    /** Рабочее время менеджеров: Пн–Пт 9:00–18:00 по Томску. */
    public static function online(): bool
    {
        $t = new \DateTime('now', new \DateTimeZone('Asia/Tomsk'));
        $d = (int)$t->format('N');
        $h = (int)$t->format('G');
        return $d <= 5 && $h >= 9 && $h < 18;
    }

    /* ---------- текст ---------- */

    public static function clean(string $s, int $max): string
    {
        $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $s) ?? '';
        $s = preg_replace("/\r\n?/", "\n", $s) ?? '';
        return trim(mb_substr($s, 0, $max));
    }

    /* ---------- диалоги ---------- */

    /** Новый диалог. Возвращает [id, token]; токен знает только браузер посетителя. */
    public static function start(string $name, string $contact, string $page, string $history): array
    {
        self::ensure();
        global $USER;
        $token = bin2hex(random_bytes(24));
        $uid = (is_object($USER) && $USER->IsAuthorized()) ? (int)$USER->GetID() : 0;
        $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
        self::c()->queryExecute('INSERT INTO ' . self::T_D . ' (TOKEN_HASH, CREATED, UPDATED, NAME, CONTACT, PAGE, IP, USER_ID, HISTORY) VALUES ('
            . self::q(hash('sha256', $token)) . ', NOW(), NOW(), ' . self::q($name) . ', ' . self::q($contact) . ', ' . self::q($page) . ', '
            . self::q($ip) . ', ' . $uid . ', ' . self::q($history) . ')');
        $id = (int)self::c()->getInsertedId();
        self::sys($id, 'Посетитель начал чат' . ($page !== '' ? ' на странице ' . $page : '') . '.');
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

    private static function touch(int $id): void
    {
        self::c()->queryExecute('UPDATE ' . self::T_D . ' SET UPDATED = NOW() WHERE ID = ' . $id);
    }

    /** Служебная строка в переписке (видна обеим сторонам). */
    public static function sys(int $dialogId, string $text): void
    {
        self::c()->queryExecute('INSERT INTO ' . self::T_M . ' (DIALOG_ID, DIR, AUTHOR, TEXT, CREATED, SENT_1C) VALUES ('
            . $dialogId . ", 'sys', '', " . self::q($text) . ", NOW(), 'X')");
    }

    /** Сообщение посетителя: записать и передать в 1С. */
    public static function visitor(array $d, string $text): int
    {
        $id = (int)$d['ID'];
        self::c()->queryExecute('INSERT INTO ' . self::T_M . ' (DIALOG_ID, DIR, AUTHOR, TEXT, CREATED) VALUES ('
            . $id . ", 'in', " . self::q((string)$d['NAME']) . ', ' . self::q($text) . ', NOW())');
        $mid = (int)self::c()->getInsertedId();
        if ((string)$d['STATUS'] !== 'open') {
            self::c()->queryExecute('UPDATE ' . self::T_D . " SET STATUS = 'open' WHERE ID = " . $id);
        }
        self::touch($id);
        if (self::count($id, 'in') === 1) self::notify($d, $text);
        self::flush($id);
        return $mid;
    }

    /** Ответ менеджера (из 1С или из админки сайта). $event — ключ от повторов (пусто — без проверки). */
    public static function manager(int $dialogId, string $text, string $author, string $event = ''): bool
    {
        self::ensure();
        $ev = $event === '' ? 'NULL' : self::q($event);
        try {
            self::c()->queryExecute('INSERT INTO ' . self::T_M . ' (DIALOG_ID, DIR, AUTHOR, TEXT, CREATED, EVENT_ID, SENT_1C) VALUES ('
                . $dialogId . ", 'out', " . self::q($author) . ', ' . self::q($text) . ', NOW(), ' . $ev . ", 'X')");
        } catch (\Throwable $e) {
            // тот же event_id уже принят — повтор из 1С, это не ошибка
            if ($event !== '' && self::c()->query('SELECT ID FROM ' . self::T_M . ' WHERE EVENT_ID = ' . $ev)->fetch()) return true;
            throw $e;
        }
        self::touch($dialogId);
        return true;
    }

    public static function close(int $dialogId, string $by): void
    {
        self::ensure();
        self::c()->queryExecute('UPDATE ' . self::T_D . " SET STATUS = 'closed', UPDATED = NOW() WHERE ID = " . $dialogId);
        self::sys($dialogId, $by === 'visitor' ? 'Посетитель завершил чат.' : 'Менеджер завершил чат.');
    }

    private static function count(int $dialogId, string $dir): int
    {
        $r = self::c()->query('SELECT COUNT(*) N FROM ' . self::T_M . ' WHERE DIALOG_ID = ' . $dialogId . ' AND DIR = ' . self::q($dir))->fetch();
        return (int)($r['N'] ?? 0);
    }

    /** Сообщения диалога после $after (для окна посетителя и админки). */
    public static function messages(int $dialogId, int $after = 0, int $limit = 200): array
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

    public static function seen(int $dialogId): void
    {
        self::c()->queryExecute('UPDATE ' . self::T_D . ' SET LAST_SEEN = NOW() WHERE ID = ' . $dialogId);
    }

    /* ---------- передача в 1С ---------- */

    public static function payload(array $d, array $m, bool $first): array
    {
        $contact = (string)$d['CONTACT'];
        $email = filter_var($contact, FILTER_VALIDATE_EMAIL) ? $contact : '';
        $host = (string)Option::get('main', 'server_name', 'gomark.ru');
        $p = [
            'event_id' => 'site-chat-msg-' . $m['ID'],
            'dialog_id' => 's-' . $d['ID'],
            'text' => (string)$m['TEXT'],
            'sent_at' => date('c', strtotime((string)$m['CREATED'])),
            'first' => $first,
            'visitor' => array_filter([
                'name' => (string)$d['NAME'],
                'phone' => $email === '' ? $contact : '',
                'email' => $email,
                'page' => (string)$d['PAGE'] !== '' ? 'https://' . $host . $d['PAGE'] : '',
                'site_user_id' => (int)$d['USER_ID'] ?: null,
            ], function ($v) { return $v !== '' && $v !== null; }),
            'admin_url' => 'https://' . $host . '/bitrix/admin/gm_chat.php?id=' . $d['ID'],
        ];
        if ($first && trim((string)$d['HISTORY']) !== '') $p['history'] = (string)$d['HISTORY'];
        return $p;
    }

    /** Отправить в 1С неотправленные сообщения диалога (или всех диалогов, если $dialogId = 0). */
    public static function flush(int $dialogId = 0, int $limit = 10): int
    {
        if (self::opt('send1c', 'N') !== 'Y') return 0;
        $lib = $_SERVER['DOCUMENT_ROOT'] . '/local/components/gomark/cabinet/lib/cloud_resource.php';
        if (!is_file($lib)) return 0;
        require_once $lib;
        if (!class_exists('GomarkCloudResource')) return 0;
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

    /** Агент Битрикса: раз в 2 минуты дослать в 1С то, что не ушло сразу. */
    public const AGENT = "(require_once \$_SERVER['DOCUMENT_ROOT'].'/local/gomark-site/chat/lib.php') ? \\GmChat::agent() : '';";

    public static function agent(): string
    {
        try { self::flush(0, 30); } catch (\Throwable $e) {}
        return self::AGENT;
    }

    /* ---------- приём ответов из 1С ---------- */

    /** Проверка токена 1С. Сам токен не хранится — только его sha256. */
    public static function tokenOk(string $header): bool
    {
        $hash = self::opt('in_hash', '');
        if ($hash === '' || !preg_match('/^Bearer\s+(\S{32,200})$/', trim($header), $m)) return false;
        return hash_equals($hash, hash('sha256', $m[1]));
    }

    /** Новый токен для 1С: возвращается один раз, в базе остаётся только хэш. */
    public static function newToken(): string
    {
        $t = 'gmc_' . bin2hex(random_bytes(24));
        self::setOpt('in_hash', hash('sha256', $t));
        return $t;
    }

    /* ---------- уведомление ---------- */

    private static function notify(array $d, string $text): void
    {
        $to = self::opt('notify', '');
        if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) return;
        $host = (string)Option::get('main', 'server_name', 'gomark.ru');
        $body = "Новый чат на сайте.\n\nИмя: " . $d['NAME'] . "\nКонтакт: " . $d['CONTACT'] . "\nСтраница: " . $d['PAGE']
            . "\n\nСообщение:\n" . $text . "\n\nОтветить: https://" . $host . '/bitrix/admin/gm_chat.php?id=' . $d['ID']
            . (self::opt('send1c', 'N') === 'Y' ? "\n(диалог передан и в 1С)" : '');
        try {
            \Bitrix\Main\Mail\Mail::send([
                'TO' => $to,
                'SUBJECT' => 'Чат на сайте: ' . ($d['NAME'] !== '' ? $d['NAME'] : 'посетитель') . ', ' . $d['CONTACT'],
                'BODY' => $body,
                'HEADER' => ['From' => (string)Option::get('main', 'email_from', 'info@gomark.ru')],
                'CHARSET' => 'UTF-8',
                'CONTENT_TYPE' => 'text',
            ]);
        } catch (\Throwable $e) {
        }
    }
}
