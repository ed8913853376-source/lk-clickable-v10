<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
$gmcV = (string)@filemtime($_SERVER['DOCUMENT_ROOT'] . '/local/gomark-shop/card/card.css');
\Bitrix\Main\Page\Asset::getInstance()->addCss('/local/gomark-shop/card/card.css?v=' . $gmcV);
\Bitrix\Main\Page\Asset::getInstance()->addJs('/local/gomark-shop/card/card.js?v=' . $gmcV);

/* Отзывы «Сотбит: Расширенные отзывы»: рейтинг и список выводятся вне кеша карточки,
   чтобы новый отзыв появлялся сразу. card.js переносит блок в раздел «Отзывы и вопросы». */
$gmcId = (int)($arResult['ID'] ?? 0);
if ($gmcId > 0 && \Bitrix\Main\Loader::includeModule('sotbit.reviews')) {
    global $DB, $APPLICATION;
    $gmcRv = ['avg' => 0, 'count' => 0, 'stars' => [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0], 'items' => []];
    $q = $DB->Query("SELECT ID, ID_USER, RATING, TEXT, ADVANTAGES, FLAWS, ANSWER, FILES, LIKES, DISLIKES, ANONYMITY, DATE_CREATION FROM b_sotbit_reviews_reviews WHERE ID_ELEMENT = " . $gmcId . " AND ACTIVE = 'Y' AND MODERATED = 'Y' ORDER BY DATE_CREATION DESC");
    $sum = 0; $users = [];
    while ($q && ($row = $q->Fetch())) {
        $r = max(1, min(5, (int)$row['RATING']));
        $gmcRv['stars'][$r]++; $gmcRv['count']++; $sum += $r;
        if (count($gmcRv['items']) >= 30) { continue; }
        $uid = (int)$row['ID_USER'];
        if ($uid && !isset($users[$uid])) {
            $u = CUser::GetByID($uid)->Fetch();
            $users[$uid] = $u ? trim($u['NAME'] . ' ' . ($u['LAST_NAME'] ? mb_substr($u['LAST_NAME'], 0, 1) . '.' : '')) : '';
            if ($users[$uid] === '' && $u) { $users[$uid] = (string)$u['LOGIN']; }
        }
        $name = ($row['ANONYMITY'] === 'Y' || empty($users[$uid])) ? 'Покупатель' : $users[$uid];
        $photos = [];
        $files = @unserialize((string)$row['FILES'], ['allowed_classes' => false]);
        if (is_array($files)) {
            foreach ($files as $fid) {
                $fa = CFile::GetFileArray((int)$fid);
                if (!$fa || strpos((string)$fa['CONTENT_TYPE'], 'image') !== 0) { continue; }
                $th = CFile::ResizeImageGet($fa, ['width' => 160, 'height' => 160], BX_RESIZE_IMAGE_EXACT, true);
                $photos[] = ['t' => $th['src'] ?? $fa['SRC'], 'f' => $fa['SRC']];
            }
        }
        $gmcRv['items'][] = [
            'id' => (int)$row['ID'], 'name' => $name, 'rating' => $r,
            'date' => FormatDate('j F Y', MakeTimeStamp($row['DATE_CREATION'], 'YYYY-MM-DD HH:MI:SS')),
            'text' => (string)$row['TEXT'], 'plus' => (string)$row['ADVANTAGES'], 'minus' => (string)$row['FLAWS'],
            'answer' => (string)$row['ANSWER'], 'likes' => (int)$row['LIKES'], 'dislikes' => (int)$row['DISLIKES'], 'photos' => $photos,
        ];
    }
    if ($gmcRv['count']) { $gmcRv['avg'] = round($sum / $gmcRv['count'], 1); }
    echo '<script type="application/json" id="gmc-rv-data">' . json_encode($gmcRv, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . '</script>';
    echo '<div id="gmc-rv-src" style="display:none">';
    $APPLICATION->IncludeComponent('sotbit:rvw.base', '', [
        'ID_ELEMENT' => $gmcId,
        'SHOW_REVIEWS' => 'Y',
        'DEFAULT_RATING_ACTIVE' => '5',
        'REVIEWS_TEXTBOX_MAXLENGTH' => '1000',
        'CACHE_TYPE' => 'A',
        'CACHE_TIME' => '36000000',
    ]);
    echo '</div>';
}
