<?php
/**
 * GoMark 14.12.2026 — «Чат сайта»: настройки живого чата, токен для 1С, переписка и ответ из админки.
 * Только для администраторов. Описание — /local/gomark-site/chat/lib.php.
 */
require_once $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_before.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/local/gomark-site/chat/lib.php';

global $USER, $APPLICATION;
if (!$USER->IsAdmin()) {
    $APPLICATION->AuthForm('Доступ только для администратора.');
}

GmChat::ensure();
$h = function ($s) { return htmlspecialcharsbx((string)$s); };
$self = $APPLICATION->GetCurPage();
$notice = '';
$newToken = '';
$id = (int)($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && check_bitrix_sessid()) {
    $do = (string)($_POST['do'] ?? '');
    if ($do === 'settings') {
        $live = in_array($_POST['live'] ?? '', ['N', 'admin', 'Y'], true) ? $_POST['live'] : 'N';
        GmChat::setOpt('live', $live);
        GmChat::setOpt('send1c', ($_POST['send1c'] ?? '') === 'Y' ? 'Y' : 'N');
        $mail = trim((string)($_POST['notify'] ?? ''));
        GmChat::setOpt('notify', filter_var($mail, FILTER_VALIDATE_EMAIL) ? $mail : '');
        GmChat::setOpt('requests', ($_POST['requests'] ?? '') === 'Y' ? 'Y' : 'N');
        GmChat::setOpt('mail_client', ($_POST['mail_client'] ?? '') === 'Y' ? 'Y' : 'N');
        GmChat::setOpt('test_company', (string)max(0, (int)($_POST['test_company'] ?? 0)));
        // агент раз в 2 минуты: досылка в 1С и письма «Вам ответили»
        GmChat::installAgent();
        $notice = 'Настройки сохранены.';
    }
    if ($do === 'token') {
        $newToken = GmChat::newToken();
        $notice = 'Создан новый токен. Прежний больше не действует.';
    }
    if ($do === 'reply' && $id > 0) {
        $text = GmChat::clean((string)($_POST['text'] ?? ''), 4000);
        if ($text !== '') {
            $name = trim($USER->GetFirstName()) !== '' ? trim($USER->GetFirstName()) : 'Менеджер GoMark';
            GmChat::manager($id, $text, $name);
        }
        LocalRedirect($self . '?id=' . $id . '&lang=' . LANGUAGE_ID);
    }
    if ($do === 'close' && $id > 0) {
        GmChat::close($id, 'manager');
        LocalRedirect($self . '?id=' . $id . '&lang=' . LANGUAGE_ID);
    }
    if ($do === 'status' && $id > 0) {
        GmChat::status($id, (string)($_POST['status'] ?? ''), 'manager');
        LocalRedirect($self . '?id=' . $id . '&lang=' . LANGUAGE_ID);
    }
    if ($do === 'flush') {
        $n = GmChat::flush(0, 30);
        $notice = 'Отправлено в 1С: ' . $n . '.';
    }
}

$APPLICATION->SetTitle($id ? 'Чат сайта — диалог №' . $id : 'Чат сайта');
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_after.php';

$c = \Bitrix\Main\Application::getConnection();
?>
<style>
.gmca{font:14px/1.45 Arial,sans-serif;max-width:1100px}
.gmca h3{margin:24px 0 8px}
.gmca table{border-collapse:collapse;width:100%;background:#fff}
.gmca td,.gmca th{border:1px solid #dfe3e8;padding:6px 8px;text-align:left;vertical-align:top}
.gmca th{background:#f4f6f8}
.gmca .n{padding:10px 12px;background:#e9f5e9;border:1px solid #b6dcb6;margin:10px 0}
.gmca .tok{padding:12px;background:#fff7e0;border:1px solid #f0c36d;margin:10px 0;word-break:break-all}
.gmca .tok code{font-size:15px}
.gmca .msg{margin:6px 0;padding:8px 10px;border-radius:4px;max-width:720px;white-space:pre-wrap}
.gmca .in{background:#f4f4f4}
.gmca .out{background:#e5efff;margin-left:80px}
.gmca .sys{color:#6f6f6f;font-size:12px;padding:2px 10px}
.gmca .meta{font-size:12px;color:#6f6f6f;margin-bottom:2px}
.gmca .err{color:#a2191f}
.gmca textarea{width:100%;max-width:720px;height:90px}
</style>
<div class="gmca">
<?php if ($notice): ?><div class="n"><?= $h($notice) ?></div><?php endif; ?>
<?php if ($newToken !== ''): ?>
  <div class="tok"><b>Токен для 1С</b> — скопируйте сейчас и передайте программисту 1С защищённым способом (не в открытом чате). Больше он нигде не показывается.<br><br>
  <code><?= $h($newToken) ?></code><br><br>
  1С отправляет ответы менеджера: <code>POST https://<?= $h(COption::GetOptionString('main', 'server_name', 'gomark.ru')) ?>/api/1c/v1/chat-message</code>, заголовок <code>Authorization: Bearer &lt;токен&gt;</code>.</div>
<?php endif; ?>

<?php if (!$id): ?>
  <form method="post"><?= bitrix_sessid_post() ?><input type="hidden" name="do" value="settings">
  <table>
    <tr><th style="width:260px">Чат с менеджером в окне помощника</th><td>
      <?php $live = GmChat::opt('live', 'N'); foreach (['N' => 'Выключен (только помощник и заявки)', 'admin' => 'Только для администраторов (проверка)', 'Y' => 'Включён для всех посетителей'] as $k => $v): ?>
        <label style="display:block"><input type="radio" name="live" value="<?= $k ?>"<?= $live === $k ? ' checked' : '' ?>> <?= $h($v) ?></label>
      <?php endforeach; ?></td></tr>
    <tr><th>Передавать сообщения в 1С</th><td><label><input type="checkbox" name="send1c" value="Y"<?= GmChat::opt('send1c', 'N') === 'Y' ? ' checked' : '' ?>> да — <code>POST …/gm_cabinet/v1/chat/messages</code> (сервис «Кабинет», та же учётка, что у облачной 1С)</label></td></tr>
    <tr><th>Заявки с веб-форм</th><td><label><input type="checkbox" name="requests" value="Y"<?= GmChat::opt('requests', 'Y') === 'Y' ? ' checked' : '' ?>> записывать сюда и передавать в 1С (форма главной, «Заказать звонок», формы Аспро, заявки из окна помощника); веб-форма и её письмо — как раньше</label></td></tr>
    <tr><th>Письмо клиенту «Вам ответили»</th><td><label><input type="checkbox" name="mail_client" value="Y"<?= GmChat::opt('mail_client', 'Y') === 'Y' ? ' checked' : '' ?>> если ответ менеджера не прочитан 15 минут (на e-mail учётной записи или указанный в чате)</label></td></tr>
    <tr><th>Проверка обращений</th><td>Администратору без своей компании показывать обращения компании №
      <select name="test_company"><option value="0">— нет —</option><?php $cr = $c->query('SELECT ID, UF_NAME FROM b_gm_company ORDER BY UF_NAME'); while ($co = $cr->fetch()): ?><option value="<?= (int)$co['ID'] ?>"<?= (int)GmChat::opt('test_company', '0') === (int)$co['ID'] ? ' selected' : '' ?>><?= $h($co['UF_NAME']) ?></option><?php endwhile; ?></select></td></tr>
    <tr><th>Письмо о новом чате</th><td><input type="email" name="notify" value="<?= $h(GmChat::opt('notify', '')) ?>" size="40" placeholder="например, sale@gomark.ru"> <span style="color:#6f6f6f">пусто — не отправлять</span></td></tr>
    <tr><th>Токен для ответов из 1С</th><td><?= GmChat::opt('in_hash') !== '' ? 'задан' : '<b>не задан</b> — 1С не сможет присылать ответы' ?></td></tr>
  </table>
  <p><input type="submit" class="adm-btn-save" value="Сохранить"></p>
  </form>
  <form method="post" style="display:inline"><?= bitrix_sessid_post() ?><input type="hidden" name="do" value="token"><input type="submit" value="Создать новый токен для 1С" onclick="return confirm('Создать новый токен? Прежний перестанет действовать.')"></form>
  <form method="post" style="display:inline"><?= bitrix_sessid_post() ?><input type="hidden" name="do" value="flush"><input type="submit" value="Дослать в 1С неотправленное"></form>

  <h3>Диалоги</h3>
  <table>
    <tr><th>№</th><th>Вид</th><th>Обновлён</th><th>Кто</th><th>Тема / страница</th><th>Сообщений</th><th>Последнее</th><th>Статус</th></tr>
    <?php
    $res = $c->query('SELECT d.*, (SELECT COUNT(*) FROM ' . GmChat::T_M . " m WHERE m.DIALOG_ID = d.ID AND m.DIR <> 'sys') CNT,
        (SELECT TEXT FROM " . GmChat::T_M . " m2 WHERE m2.DIALOG_ID = d.ID AND m2.DIR <> 'sys' ORDER BY m2.ID DESC LIMIT 1) LASTTEXT,
        (SELECT DIR FROM " . GmChat::T_M . " m3 WHERE m3.DIALOG_ID = d.ID AND m3.DIR <> 'sys' ORDER BY m3.ID DESC LIMIT 1) LASTDIR,
        (SELECT COUNT(*) FROM " . GmChat::T_M . " m4 WHERE m4.DIALOG_ID = d.ID AND m4.DIR = 'in' AND m4.SENT_1C = 'N') UNSENT
        FROM " . GmChat::T_D . ' d ORDER BY d.UPDATED DESC LIMIT 100');
    $any = false;
    while ($r = $res->fetch()): $any = true; ?>
      <tr>
        <td><a href="<?= $h($self . '?id=' . $r['ID'] . '&lang=' . LANGUAGE_ID) ?>"><?= (int)$r['ID'] ?></a></td>
        <td><?= ['chat' => 'Чат', 'ticket' => 'Обращение', 'request' => 'Заявка'][$r['KIND']] ?? $h($r['KIND']) ?></td>
        <td><?= $h($r['UPDATED']) ?></td>
        <td><?= $h($r['NAME']) ?><br><?= $h($r['CONTACT']) ?><?= (int)$r['COMPANY_ID'] ? '<br>компания №' . (int)$r['COMPANY_ID'] : '' ?></td>
        <td><?= $h($r['TITLE']) ?><?= $r['CTX_TITLE'] !== '' ? '<br>' . $h($r['CTX_TITLE']) : '' ?><br><span style="color:#6f6f6f"><?= $h($r['PAGE']) ?></span></td>
        <td><?= (int)$r['CNT'] ?><?= (int)$r['UNSENT'] && GmChat::opt('send1c') === 'Y' ? '<br><span class="err">не в 1С: ' . (int)$r['UNSENT'] . '</span>' : '' ?></td>
        <td><?= $r['LASTDIR'] === 'in' ? '<b>Ждёт ответа:</b> ' : '' ?><?= $h(mb_substr((string)$r['LASTTEXT'], 0, 120)) ?></td>
        <td><?= $h(GmChat::LABELS[$r['STATUS']] ?? $r['STATUS']) ?></td>
      </tr>
    <?php endwhile; if (!$any): ?><tr><td colspan="8">Пока нет диалогов.</td></tr><?php endif; ?>
  </table>
<?php else:
  $d = GmChat::byId($id);
  if (!$d): ?><p>Диалог не найден.</p><?php else: ?>
  <p><a href="<?= $h($self . '?lang=' . LANGUAGE_ID) ?>">← Все диалоги</a></p>
  <table>
    <tr><th style="width:200px">Посетитель</th><td><?= $h($d['NAME']) ?>, <?= $h($d['CONTACT']) ?><?= (int)$d['USER_ID'] ? ' · пользователь сайта №' . (int)$d['USER_ID'] : '' ?></td></tr>
    <tr><th>Начат</th><td><?= $h($d['CREATED']) ?> на странице <?= $h($d['PAGE']) ?></td></tr>
    <tr><th>Вид, тема</th><td><?= ['chat' => 'Чат', 'ticket' => 'Обращение', 'request' => 'Заявка с формы'][$d['KIND']] ?? $h($d['KIND']) ?><?= $d['TITLE'] !== '' ? ': ' . $h($d['TITLE']) : '' ?><?= $d['CTX_TITLE'] !== '' ? ' · ' . $h($d['CTX_TITLE']) : '' ?><?= (int)$d['COMPANY_ID'] ? ' · компания №' . (int)$d['COMPANY_ID'] : '' ?><?= (int)$d['FORM_RESULT'] ? ' · результат веб-формы №' . (int)$d['FORM_RESULT'] : '' ?></td></tr>
    <tr><th>Статус</th><td><?= $h(GmChat::LABELS[$d['STATUS']] ?? $d['STATUS']) ?><?= $d['ONEC_ID'] !== '' ? ' · в 1С: ' . $h($d['ONEC_ID']) : '' ?><?= $d['LAST_SEEN'] ? ' · посетитель был на связи ' . $h($d['LAST_SEEN']) : '' ?></td></tr>
    <?php if (trim((string)$d['HISTORY']) !== ''): ?><tr><th>Переписка с помощником до чата</th><td style="white-space:pre-wrap"><?= $h($d['HISTORY']) ?></td></tr><?php endif; ?>
  </table>
  <h3>Переписка</h3>
  <?php foreach (GmChat::messages($id, 0, 500) as $m): ?>
    <?php if ($m['dir'] === 'sys'): ?><div class="sys"><?= $h(date('d.m H:i', (int)($m['ts'] / 1000))) ?> · <?= $h($m['text']) ?></div>
    <?php else: ?>
      <div class="msg <?= $m['dir'] ?>"><div class="meta"><?= $m['dir'] === 'in' ? 'Посетитель' : $h($m['author']) ?> · <?= $h(date('d.m H:i', (int)($m['ts'] / 1000))) ?>
        <?php if ($m['dir'] === 'in' && GmChat::opt('send1c') === 'Y'): ?> · <?= $m['sent'] === 'Y' ? 'в 1С' : '<span class="err">не в 1С' . ($m['err'] !== '' ? ': ' . $h($m['err']) : '') . '</span>' ?><?php endif; ?></div><?= $h($m['text']) ?></div>
    <?php endif; ?>
  <?php endforeach; ?>
  <form method="post" style="margin-top:14px"><?= bitrix_sessid_post() ?><input type="hidden" name="do" value="reply">
    <textarea name="text" placeholder="Ответ посетителю — появится у него в окне чата"></textarea><br>
    <input type="submit" class="adm-btn-save" value="Ответить">
  </form>
  <?php if ($d['KIND'] === 'ticket'): ?>
  <form method="post" style="margin-top:8px"><?= bitrix_sessid_post() ?><input type="hidden" name="do" value="status">Статус обращения:
    <select name="status"><?php foreach (GmChat::TICKET_ST as $st): ?><option value="<?= $st ?>"<?= $d['STATUS'] === $st ? ' selected' : '' ?>><?= $h(GmChat::LABELS[$st]) ?></option><?php endforeach; ?></select>
    <input type="submit" value="Сохранить"></form>
  <?php elseif (in_array($d['STATUS'], ['open', 'new'], true)): ?>
  <form method="post" style="margin-top:8px"><?= bitrix_sessid_post() ?><input type="hidden" name="do" value="close"><input type="submit" value="<?= $d['KIND'] === 'request' ? 'Отметить обработанной' : 'Завершить чат' ?>"></form>
  <?php endif; ?>
<?php endif; endif; ?>
</div>
<?php
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_admin.php';
