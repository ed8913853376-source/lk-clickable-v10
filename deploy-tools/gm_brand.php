<?php
/* GOMark 14.12.2026: написание бренда в видимом тексте — «GOMark» вместо «GoMark».
   Меняются только строки PHP, HTML вне PHP и код JS/HTML вне комментариев.
   Не меняются: комментарии, имена (GoMarkChat, OnGomark…), адреса, заголовки вида X-GoMark-…, CSS. */

const GMB_RX = '~(?<![A-Za-z0-9_$.\\\\/\-@])GoMark(?![A-Za-z0-9_/\-@]|\.[A-Za-z])~';
const GMB_CM = '~(<!--.*?-->|/\*.*?\*/|(?<![:"\'\w\\\\])//[^\n]*)~s';

function gmb_plain(string $s, int &$n): string
{
    $r = preg_replace(GMB_RX, 'GOMark', $s, -1, $c);
    $n += $c;
    return $r;
}

/** Текст вне комментариев. */
function gmb_code(string $s, int &$n): string
{
    $parts = preg_split(GMB_CM, $s, -1, PREG_SPLIT_DELIM_CAPTURE);
    foreach ($parts as $i => $p) {
        if ($i % 2 === 0) $parts[$i] = gmb_plain($p, $n);
    }
    return implode('', $parts);
}

/** @return array{0:string,1:int} новый текст и число замен */
function gmb_transform(string $path, string $src): array
{
    $n = 0;
    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    if ($ext === 'php') {
        $out = '';
        foreach (token_get_all($src) as $tk) {
            if (!is_array($tk)) { $out .= $tk; continue; }
            [$id, $tx] = $tk;
            // служебные записи в журнал ('GoMark pay: …') и User-Agent посетители не видят — не трогаем
            if ($id !== T_INLINE_HTML && (preg_match('~^[\'"]GoMark [a-z]~', $tx) || strpos($tx, 'Mozilla/') !== false)) { $out .= $tx; continue; }
            if ($id === T_CONSTANT_ENCAPSED_STRING || $id === T_ENCAPSED_AND_WHITESPACE || $id === T_INLINE_HTML) {
                $tx = gmb_code($tx, $n);
            }
            $out .= $tx;
        }
        return [$out, $n];
    }
    if ($ext === 'js' || $ext === 'html') return [gmb_code($src, $n), $n];
    return [$src, 0];
}

/** Строки с заменами: номер строки и текст до/после (для проверки глазами). */
function gmb_diff(string $a, string $b): array
{
    $la = explode("\n", $a); $lb = explode("\n", $b); $o = [];
    foreach ($la as $i => $l) {
        if (($lb[$i] ?? null) !== $l) {
            $p = strpos($l, 'GoMark');
            $o[] = ($i + 1) . ': ' . mb_substr(trim(substr($l, max(0, $p - 60), 140)), 0, 120);
        }
    }
    return $o;
}
