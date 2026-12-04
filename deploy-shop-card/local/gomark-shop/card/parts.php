<?php
/* GOMARK SHOP: общие куски разметки карточки */
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

if (!function_exists('gmcE')) {
    function gmcE($s)
    {
        return htmlspecialcharsbx((string)$s);
    }

    function gmcMoney($v)
    {
        return number_format((float)$v, 0, ',', ' ') . ' ₽';
    }

    function gmcPlural($n, $one, $few, $many)
    {
        $n = abs((int)$n) % 100; $m = $n % 10;
        if ($n > 10 && $n < 20) { return $many; }
        if ($m > 1 && $m < 5) { return $few; }
        return $m === 1 ? $one : $many;
    }

    function gmcJson(array $G)
    {
        $data = [
            'offers' => $G['offers'],
            'tree' => array_keys($G['tree']),
            'def' => $G['def'],
            'basketUrl' => SITE_DIR . 'basket/',
            'addUrl' => SITE_DIR . 'ajax/gm-basket-add.php',
            'offerIblock' => (int)($G['offerIblock'] ?? 0),
        ];
        return '<script type="application/json" data-gmc-json>' . json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . '</script>';
    }

    function gmcItemData(array $G)
    {
        $o = $G['offers'][$G['def']] ?? ['id' => 0];
        $item = ['IBLOCK_ID' => (int)($G['offerIblock'] ?? 0), 'ID' => (int)$o['id'], 'NAME' => $G['name']];
        return '<div hidden data-gmc-item data-item="' . htmlspecialcharsbx(json_encode($item, JSON_UNESCAPED_UNICODE)) . '"></div>';
    }

    function gmcPhotos(array $G)
    {
        $list = $G['photos'];
        if (!$list) {
            foreach (($G['offerPhotos'] ?? []) as $src) {
                $list[] = ['big' => $src, 'thumb' => $src];
            }
        }
        return $list;
    }

    function gmcThumbs(array $G)
    {
        $ph = gmcPhotos($G);
        if (count($ph) < 2) {
            return '';
        }
        $h = '<div class="gmc-thumbs">';
        foreach (array_slice($ph, 0, 7) as $i => $p) {
            $h .= '<button type="button" class="gmc-thumb' . ($i === 0 ? ' is-on' : '') . '" data-gmc-thumb="' . gmcE($p['big']) . '"><img src="' . gmcE($p['thumb']) . '" alt="" loading="lazy"></button>';
        }
        return $h . '</div>';
    }

    function gmcMainPhoto(array $G)
    {
        $ph = gmcPhotos($G);
        $src = $ph[0]['big'] ?? '';
        return $src !== ''
            ? '<img class="gmc-main" data-gmc-main src="' . gmcE($src) . '" alt="' . gmcE($G['name']) . '">'
            : '<div class="gmc-nophoto">Фото скоро появится</div>';
    }

    function gmcTree(array $G, $withPrices = false)
    {
        if (!$G['tree']) {
            return '';
        }
        $def = $G['offers'][$G['def']] ?? null;
        $h = '<div class="gmc-tree">';
        foreach ($G['tree'] as $code => $t) {
            $cur = $def['pv'][$code] ?? '';
            $h .= '<div class="gmc-tree__row" data-gmc-prop="' . gmcE($code) . '"><div class="gmc-lbl">' . gmcE($t['name']) . ': <span data-gmc-cur>' . gmcE($cur) . '</span></div><div class="gmc-chips">';
            $imgs = $t['imgs'] ?? [];
            foreach ($t['values'] as $v) {
                $img = isset($imgs[$v]) ? '<img src="' . gmcE($imgs[$v]) . '" alt="" loading="lazy">' : '';
                $h .= '<button type="button" class="gmc-chip' . ($img ? ' gmc-chip--img' : '') . ($v === $cur ? ' is-on' : '') . '" data-gmc-val="' . gmcE($v) . '">' . $img . '<span>' . gmcE($v) . '</span></button>';
            }
            $h .= '</div></div>';
        }
        return $h . '</div>';
    }

    function gmcPrice(array $G)
    {
        $o = $G['offers'][$G['def']] ?? ['price' => 0, 'base' => 0];
        $disc = ($o['base'] > $o['price'] && $o['price'] > 0) ? round(100 - $o['price'] / $o['base'] * 100) : 0;
        return '<div class="gmc-price"><b data-gmc-price>' . ($o['price'] > 0 ? gmcMoney($o['price']) : 'Цена по запросу') . '</b>'
            . '<s data-gmc-old' . ($disc ? '' : ' hidden') . '>' . gmcMoney($o['base']) . '</s>'
            . '<em data-gmc-disc' . ($disc ? '' : ' hidden') . '>−' . $disc . '%</em></div>';
    }

    function gmcStock(array $G)
    {
        $o = $G['offers'][$G['def']] ?? ['avail' => false];
        return '<span class="gmc-stock' . ($o['avail'] ? ' is-in' : '') . '" data-gmc-stock>' . ($o['avail'] ? 'В наличии' : 'Под заказ') . '</span>';
    }

    function gmcBasketBtn(array $G, $cls = '')
    {
        $o = $G['offers'][$G['def']] ?? ['id' => 0];
        return '<button type="button" class="gmc-btn gmc-btn--pri ' . $cls . '" data-gmc-add data-id="' . (int)$o['id'] . '">В корзину</button>';
    }

    function gmcOcbBtn(array $G, $cls = '')
    {
        $o = $G['offers'][$G['def']] ?? ['id' => 0];
        return '<button type="button" class="gmc-btn gmc-btn--sec animate-load ' . $cls . '" data-event="jqm" data-name="ocb" data-param-form_id="ocb" data-id="' . (int)$o['id'] . '" data-gmc-ocb>Купить в 1 клик</button>';
    }

    function gmcFormBtn(array $G, $text, $cls = 'gmc-link', $form = 'question', $msg = '')
    {
        if (empty($G['forms'][$form])) {
            return '';
        }
        return '<button type="button" class="' . $cls . ' animate-load" data-event="jqm" data-param-id="' . (int)$G['forms'][$form] . '" data-name="' . gmcE($form) . '"' . ($msg !== '' ? ' data-gm-msg="' . gmcE($msg) . '"' : '') . '>' . $text . '</button>';
    }

    /* расчёт доставки eDost: город → тарифы (shop/ajax/gm-delivery.php) */
    function gmcDeliv(array $G, $cls = '')
    {
        return '<div class="gm-dl ' . $cls . '" data-gm-deliv data-url="' . SITE_DIR . 'ajax/gm-delivery.php">'
            . '<div class="gm-dl__h"><span class="gm-dl__ico" aria-hidden="true">⌖</span><span>Доставка в <button type="button" class="gm-dl__city" data-dl-open>ваш город</button></span></div>'
            . '<div class="gm-dl__form" data-dl-form hidden><input type="text" class="gm-dl__in" placeholder="Начните вводить город" autocomplete="off" data-dl-in aria-label="Город доставки"><div class="gm-dl__sug" data-dl-sug hidden></div></div>'
            . '<div class="gm-dl__res" data-dl-res hidden></div>'
            . '</div>';
    }

    function gmcSpecs(array $props, $cls = '')
    {
        if (!$props) {
            return '';
        }
        $h = '<table class="gmc-spec ' . $cls . '"><tbody>';
        foreach ($props as $p) {
            $h .= '<tr><td>' . gmcE($p['n']) . '</td><td>' . gmcE($p['v']) . '</td></tr>';
        }
        return $h . '</tbody></table>';
    }

    function gmcFiles(array $G)
    {
        if (!$G['files']) {
            return '';
        }
        $h = '<ul class="gmc-files">';
        foreach ($G['files'] as $f) {
            $ext = strtoupper(pathinfo($f['name'], PATHINFO_EXTENSION));
            $h .= '<li><a href="' . gmcE($f['src']) . '" target="_blank" rel="noopener"><i>' . gmcE($ext ?: 'FILE') . '</i><span>' . gmcE($f['name']) . '<small>' . CFile::FormatSize($f['size']) . '</small></span></a></li>';
        }
        return $h . '</ul>';
    }

    function gmcRail(array $G, $variant = 'm')
    {
        if (!$G['rail']) {
            return '';
        }
        $h = '<div class="gmc-rail">';
        foreach ($G['rail'] as $it) {
            $h .= '<a class="gmc-mini" href="' . gmcE($it['url']) . '"><div class="gmc-mini__ph">'
                . ($it['img'] ? '<img src="' . gmcE($it['img']) . '" alt="" loading="lazy">' : '')
                . '</div><b>' . ($it['price'] > 0 ? 'от ' . gmcMoney($it['price']) : 'Цена по запросу') . '</b><span>' . gmcE($it['name']) . '</span></a>';
        }
        return $h . '</div>';
    }

    function gmcSticky(array $G)
    {
        $ph = gmcPhotos($G);
        return '<div class="gmc gmc-sticky" data-gmc-sticky><div class="gmc-sticky__in">'
            . '<div class="gmc-sticky__ph">' . (!empty($ph[0]) ? '<img src="' . gmcE($ph[0]['thumb']) . '" alt="">' : '') . '</div>'
            . '<div class="gmc-sticky__t">' . gmcE($G['name']) . '</div>'
            . '<div class="gmc-sticky__p" data-gmc-price></div>'
            . gmcOcbBtn($G, 'gmc-btn--sm') . gmcBasketBtn($G, 'gmc-btn--sm')
            . '</div></div>';
    }
}
