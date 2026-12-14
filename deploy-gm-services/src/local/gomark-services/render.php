<?php
/**
 * GoMark — раздел «Услуги»: новый дизайн (IBM + Apple), данные из инфоблока «Услуги» (ID 20).
 * Подключается из шаблона компонента bitrix:catalog «gm_services»
 * (/local/templates/.default/components/bitrix/catalog/gm_services/).
 * Файлы Аспро не меняются. Стили — /local/gomark-services/services.css (только внутри .gms).
 *
 * Что берётся из инфоблока: разделы (название, описание, код), услуги (название, анонс,
 * детальное описание с блоками «Что входит» <ul> и «Как работаем» <ol>, свойство PRICE «Цена на карточке»).
 * Картинки направлений и значки услуг — в массивах ниже (по символьному коду).
 */
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

final class GmServices
{
    public const IBLOCK_ID = 20;
    public const BASE = '/local/gomark-services';
    public const PHONE = '8 800 302-99-79';
    public const PHONE_HREF = 'tel:88003029979';
    public const FORM_QUESTION = 4;
    public const FORM_ORDER = 2;

    /** Оформление направлений по коду раздела. */
    private const DIRS = [
        '1c'  => ['img' => 'svc-1c.webp',  'bg' => '#EDEDED', 'dark' => false],
        'ai'  => ['img' => 'svc-ai.webp',  'bg' => '#000000', 'dark' => true],
        'dev' => ['img' => 'svc-dev.webp', 'bg' => '#E6E7EA', 'dark' => false],
    ];

    /** Линейные значки услуг (path d, viewBox 24) по коду элемента. */
    private const ICONS = [
        'soprovozhdenie-1s'   => 'M3 12a9 9 0 0 1 15.5-6.2L21 8M21 3v5h-5M21 12a9 9 0 0 1-15.5 6.2L3 16M3 21v-5h5',
        'nastroyka-1s'        => 'M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M1 14h6M9 8h6M17 16h6',
        'integraciya-1s'      => 'M7 4 3 8l4 4M3 8h14M17 12l4 4-4 4M21 16H7',
        'perenos-1s-v-oblako' => 'M17.5 19H8a6 6 0 1 1 5.7-7.9A4.5 4.5 0 1 1 17.5 19z',
        'ii-pomoshchnik'      => 'M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2zM8 9h8M8 13h5',
        'avtomatizaciya-ii'   => 'M3 3h6v6H3zM15 15h6v6h-6zM6 9v3a3 3 0 0 0 3 3h6',
        'ii-i-1s'             => 'M6 6h12v12H6zM9 9h6v6H9zM9 2v4M15 2v4M9 18v4M15 18v4M2 9h4M2 15h4M18 9h4M18 15h4',
        'integracii-1s'       => 'M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7',
        'sayt-na-bitrix'      => 'M3 4h18v16H3zM3 9h18M6.5 6.5h.01M9.5 6.5h.01',
        'internet-magazin'    => 'M3 3h2l2.4 12.4a2 2 0 0 0 2 1.6h8.7a2 2 0 0 0 2-1.6L21.5 7H6M10 21h.01M18 21h.01',
        'telegram-bot'        => 'M22 2 11 13M22 2l-7 20-4-9-9-4z',
        'telegram-mini-app'   => 'M7 2h10v20H7zM11 18h2',
    ];
    private const ICON_DEFAULT = 'M12 3l9 5-9 5-9-5 9-5zM3 13l9 5 9-5';

    /** Частые вопросы по направлениям (черновик Claude — проверить). */
    private const FAQ = [
        '1c' => [
            ['Работаете с нашей 1С, если она стоит у нас в офисе?', 'Да. Подключаемся удалённо к вашему компьютеру или серверу — выезд не нужен.'],
            ['С какими конфигурациями работаете?', 'Бухгалтерия, Зарплата и управление персоналом, УНФ, Управление торговлей, Комплексная автоматизация, ERP и другие типовые конфигурации.'],
            ['Как считается стоимость доработки?', 'Оцениваем задачу в часах до начала работы и согласуем сумму. Платите только за согласованный объём.'],
            ['Можно ли перенести базу в облако с доработками?', 'Да, переносим базы вместе с доработками и настраиваем доступ пользователям.'],
        ],
        'ai' => [
            ['С чего начать, если мы ещё не пользовались ИИ?', 'С короткого разговора о задаче: найдём одну-две операции, где ИИ быстрее всего окупится, и покажем пример на ваших данных.'],
            ['Наши данные уйдут в чужие сервисы?', 'Заранее согласуем, какие данные и куда передаются. Где нужно, используем модели, которые работают без передачи данных третьим лицам.'],
            ['Можно ли подключить ИИ к нашей 1С?', 'Да. ИИ отвечает на вопросы по данным 1С, заполняет документы и готовит отчёты — в рамках прав, которые вы зададите.'],
            ['Сколько времени занимает внедрение?', 'Первый рабочий вариант обычно — 1–3 недели, дальше дорабатываем по отзывам сотрудников.'],
        ],
        'dev' => [
            ['На чём делаете сайты?', 'На 1С-Битрикс: удобная админка, формы заявок, интернет-магазин и обмен с 1С без сторонних костылей.'],
            ['Можно связать сайт или бота с нашей 1С?', 'Да. Товары, цены, остатки и заказы ходят между сайтом, ботом и 1С автоматически.'],
            ['Чем Mini App отличается от бота?', 'Бот — это переписка и кнопки. Mini App — полноценное приложение внутри Telegram: каталог, корзина, оплата, личный кабинет.'],
            ['Кто будет поддерживать сайт после запуска?', 'Можем мы: обновления, правки, новые разделы — по договору сопровождения.'],
        ],
    ];

    /* ---------- данные ---------- */

    public static function sections(): array
    {
        static $list = null;
        if ($list !== null) {
            return $list;
        }
        $list = [];
        $rs = \CIBlockSection::GetList(['SORT' => 'ASC', 'NAME' => 'ASC'],
            ['IBLOCK_ID' => self::IBLOCK_ID, 'ACTIVE' => 'Y', 'GLOBAL_ACTIVE' => 'Y', 'DEPTH_LEVEL' => 1],
            false, ['ID', 'CODE', 'NAME', 'DESCRIPTION', 'SECTION_PAGE_URL']);
        $rs->SetUrlTemplates('', self::$base . '#SECTION_CODE_PATH#/');
        while ($s = $rs->GetNext()) {
            $list[(int)$s['ID']] = [
                'id' => (int)$s['ID'], 'code' => $s['CODE'], 'name' => $s['~NAME'],
                'desc' => trim(strip_tags($s['~DESCRIPTION'])), 'url' => $s['SECTION_PAGE_URL'],
            ];
        }
        foreach (self::elements() as $e) {
            if (isset($list[$e['sec']])) {
                $list[$e['sec']]['items'][] = $e;
            }
        }
        return $list;
    }

    public static function elements(): array
    {
        static $list = null;
        if ($list !== null) {
            return $list;
        }
        $list = [];
        $rs = \CIBlockElement::GetList(['SORT' => 'ASC', 'ID' => 'ASC'],
            ['IBLOCK_ID' => self::IBLOCK_ID, 'ACTIVE' => 'Y', 'ACTIVE_DATE' => 'Y', 'SECTION_GLOBAL_ACTIVE' => 'Y'],
            false, false,
            ['ID', 'CODE', 'NAME', 'IBLOCK_SECTION_ID', 'PREVIEW_TEXT', 'DETAIL_TEXT', 'DETAIL_PAGE_URL', 'PROPERTY_PRICE']);
        $rs->SetUrlTemplates(self::$base . '#ELEMENT_CODE#/');
        while ($e = $rs->GetNext()) {
            $list[] = [
                'id' => (int)$e['ID'], 'code' => $e['CODE'], 'name' => $e['~NAME'], 'sec' => (int)$e['IBLOCK_SECTION_ID'],
                'text' => trim(strip_tags($e['~PREVIEW_TEXT'])), 'detail' => (string)$e['~DETAIL_TEXT'],
                'price' => trim((string)$e['~PROPERTY_PRICE_VALUE']), 'url' => $e['DETAIL_PAGE_URL'],
            ];
        }
        return $list;
    }

    /** Корень раздела (SEF_FOLDER компонента), например /services/ */
    public static string $base = '/services/';

    public static function dir(string $code): array
    {
        return self::DIRS[$code] ?? ['img' => 'svc-1c.webp', 'bg' => '#EDEDED', 'dark' => false];
    }

    /* ---------- мелкие части ---------- */

    private static function h($s): string
    {
        return htmlspecialcharsbx((string)$s);
    }

    private static function arrow(int $size = 20): string
    {
        return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';
    }

    private static function icon(string $code, int $size = 36): string
    {
        $d = self::ICONS[$code] ?? self::ICON_DEFAULT;
        return '<svg class="gms-ico" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $d . '"/></svg>';
    }

    private static function img(string $file, string $pos = 'right center'): string
    {
        return '<img src="' . self::BASE . '/img/' . $file . '" alt="" loading="lazy" decoding="async" style="object-position:' . $pos . '">';
    }

    /** Тема заявки для кнопок без конкретной услуги (на странице направления — название направления). */
    private static string $fbTopic = 'Услуги GoMark';

    /**
     * Кнопка заявки — та же форма, что на главной («Обсудим вашу задачу»): окно #gm-feedback-dialog,
     * скрипт /local/gomark-home/js/feedback.js, заявка в штатную веб-форму «Задать вопрос» (aspro_premier_question_s1).
     * Окно на страницы вне главной добавляет /local/gomark-site/feedback/feedback.js (подключается в футере).
     */
    private static function formBtn(string $label, string $cls, int $formId = self::FORM_QUESTION, string $service = ''): string
    {
        if ($formId === self::FORM_ORDER) {
            $topic = 'Заказ услуги: ' . $service;
        } else {
            $topic = $service !== '' ? 'Вопрос по услуге: ' . $service : self::$fbTopic;
        }
        return '<button type="button" class="' . $cls . '" aria-haspopup="dialog" aria-controls="gm-feedback-dialog"'
            . ' data-feedback-topic="' . self::h($topic) . '" data-feedback-banner="services" data-feedback-button="' . self::h($label) . '">'
            . self::h($label) . '</button>';
    }

    private static function phoneBtn(string $cls): string
    {
        return '<a class="' . $cls . '" href="' . self::PHONE_HREF . '">' . self::PHONE . '</a>';
    }

    private static function subnav(?int $activeSec): string
    {
        $o = '<nav class="gms-sub px" aria-label="Направления услуг"><a class="gms-sub__home" href="' . self::$base . '">Услуги</a><span class="gms-sub__list">';
        foreach (self::sections() as $s) {
            $on = $activeSec === $s['id'];
            $o .= '<a href="' . $s['url'] . '"' . ($on ? ' class="is-on" aria-current="page"' : '') . '>' . self::h($s['name']) . '</a>';
        }
        return $o . '</span></nav>';
    }

    private static function crumbs(array $items): string
    {
        $o = '<div class="gms-crumbs">';
        $last = count($items) - 1;
        foreach ($items as $i => [$name, $url]) {
            $o .= $i ? ' / ' : '';
            $o .= ($i < $last && $url) ? '<a href="' . $url . '">' . self::h($name) . '</a>' : self::h($name);
        }
        return $o . '</div>';
    }

    private static function card(array $e): string
    {
        $price = $e['price'] !== '' ? '<span class="gms-card__price">' . self::h($e['price']) . '</span>' : '<span></span>';
        return '<a class="gms-card" href="' . $e['url'] . '">' . self::icon($e['code'])
            . '<span class="gms-card__t">' . self::h($e['name']) . '</span>'
            . '<span class="gms-card__x">' . self::h($e['text']) . '</span>'
            . '<span class="gms-card__f">' . $price . '<span class="gms-card__a">' . self::arrow(22) . '</span></span></a>';
    }

    private static function steps(array $steps, string $title = 'Как мы работаем'): string
    {
        $o = '<section class="gms-steps"><h2 class="gms-h2 px">' . self::h($title) . '</h2><div class="gms-g4">';
        foreach ($steps as $i => $s) {
            $t = is_array($s) ? $s : [null, $s];
            $o .= '<div class="gms-step"><span class="gms-step__n">' . sprintf('%02d', $i + 1) . '</span>'
                . ($t[0] ? '<strong>' . self::h($t[0]) . '</strong>' : '') . '<span>' . self::h($t[1]) . '</span></div>';
        }
        return $o . '</div></section>';
    }

    private static function defaultSteps(): array
    {
        return [['Заявка', 'Оставляете заявку или звоните — уточняем задачу.'], ['Оценка', 'Считаем объём, сроки и стоимость, согласуем с вами.'],
            ['Работа', 'Делаем удалённо и показываем результат.'], ['Сопровождение', 'Отвечаем на вопросы и вносим правки после сдачи.']];
    }

    private static function cta(string $title, string $text, string $variant = 'dark', string $service = ''): string
    {
        $blue = $variant === 'blue';
        $order = $service !== ''
            ? self::formBtn('Заказать услугу', $blue ? 'gms-btn gms-btn--white' : 'gms-btn', self::FORM_ORDER, $service)
            : self::formBtn('Оставить заявку', $blue ? 'gms-btn gms-btn--white' : 'gms-btn');
        return '<section class="gms-cta gms-cta--' . $variant . ' px"><div><h2>' . self::h($title) . '</h2><p>' . self::h($text) . '</p></div>'
            . '<div class="gms-cta__b">' . $order . self::phoneBtn('gms-btn gms-btn--line') . '<span>Пн–Пт, 9:00–18:00 (Томск)</span></div></section>';
    }

    /** «Что входит» и «Как работаем» из детального описания. */
    private static function parseDetail(string $html): array
    {
        $incl = $steps = [];
        if (preg_match('~<ul[^>]*>(.*?)</ul>~su', $html, $m)) {
            preg_match_all('~<li[^>]*>(.*?)</li>~su', $m[1], $li);
            $incl = array_values(array_filter(array_map(static fn($x) => trim(strip_tags($x)), $li[1])));
        }
        if (preg_match('~<ol[^>]*>(.*?)</ol>~su', $html, $m)) {
            preg_match_all('~<li[^>]*>(.*?)</li>~su', $m[1], $li);
            $steps = array_values(array_filter(array_map(static fn($x) => trim(strip_tags($x)), $li[1])));
        }
        $rest = preg_replace('~<h[2-4][^>]*>\s*(Что входит|Как работаем)\s*</h[2-4]>~u', '', $html);
        if ($incl) {
            $rest = preg_replace('~<ul[^>]*>.*?</ul>~su', '', $rest, 1);
        }
        if ($steps) {
            $rest = preg_replace('~<ol[^>]*>.*?</ol>~su', '', $rest, 1);
        }
        $rest = trim((string)$rest);
        return [$incl, $steps, $rest];
    }

    private static function mbUcfirst(string $s): string
    {
        return mb_strtoupper(mb_substr($s, 0, 1)) . mb_substr($s, 1);
    }

    /* ---------- страницы ---------- */

    public static function pageSections(): string
    {
        $secs = self::sections();
        $n = 0;
        foreach ($secs as $s) {
            $n += count($s['items'] ?? []);
        }
        $o = '<div class="gms">' . self::subnav(null);
        // первый экран
        $o .= '<section class="gms-split gms-hero"><div class="gms-hero__t px">'
            . self::crumbs([['Главная', '/'], ['Услуги', null]])
            . '<div class="gms-hero__m"><h1 class="gms-h1">Настроим 1С, внедрим ИИ, сделаем сайт и бота</h1>'
            . '<p class="gms-lead">Обслуживаем и дорабатываем 1С, связываем её с другими системами, разрабатываем сайты и Telegram-боты. Работаем с компаниями из любого города — удалённо.</p>'
            . '<div class="gms-btns">' . self::formBtn('Обсудить задачу', 'gms-btn') . self::phoneBtn('gms-btn gms-btn--line') . '</div></div>'
            . '<div class="gms-facts"><span><b>' . $n . '</b>услуг</span><span><b>' . count($secs) . '</b>направления</span><span><b>Удалённо</b>из любого города</span></div></div>'
            . '<div class="gms-hdirs">';
        $i = 0;
        foreach ($secs as $s) {
            $d = self::dir($s['code']);
            $i++;
            $o .= '<a class="gms-hdir" href="#gms-' . self::h($s['code']) . '"><span class="gms-hdir__t"><span class="gms-meta">' . sprintf('%02d', $i) . ' · ' . count($s['items'] ?? []) . ' услуги</span>'
                . '<span class="gms-hdir__n">' . self::h($s['name']) . '</span></span><span class="gms-hdir__i" style="background:' . $d['bg'] . '">' . self::img($d['img'], '75% center') . '</span></a>';
        }
        $o .= '</div></section>';
        // направления
        $i = 0;
        foreach ($secs as $s) {
            $i++;
            $o .= '<section class="gms-dirblock" id="gms-' . self::h($s['code']) . '">' . self::banner($s, $i) . '<div class="gms-g4">';
            foreach ($s['items'] ?? [] as $e) {
                $o .= self::card($e);
            }
            $o .= '</div></section>';
        }
        $o .= self::steps(self::defaultSteps());
        $o .= self::cta('Обсудим вашу задачу', 'Опишите, что нужно, — перезвоним в рабочее время и предложим решение.', 'blue');
        return $o . '</div>';
    }

    private static function banner(array $s, int $num): string
    {
        $d = self::dir($s['code']);
        return '<a class="gms-ban' . ($d['dark'] ? ' is-dark' : '') . '" href="' . $s['url'] . '" style="background:' . $d['bg'] . '">' . self::img($d['img'])
            . '<span class="gms-ban__t px"><span class="gms-meta">' . sprintf('%02d', $num) . ' · Направление</span>'
            . '<span class="gms-ban__h">' . self::h($s['name']) . '</span><span class="gms-ban__x">' . self::h($s['desc']) . '</span>'
            . '<span class="gms-link">Все услуги направления ' . self::arrow() . '</span></span></a>';
    }

    public static function pageSection(array $s): string
    {
        $d = self::dir($s['code']);
        $items = $s['items'] ?? [];
        $min = '';
        foreach ($items as $e) {
            if ($e['price'] !== '') { $min = $e['price']; break; }
        }
        self::$fbTopic = 'Услуги: ' . $s['name'];
        $o = '<div class="gms">' . self::subnav($s['id']);
        $o .= '<section class="gms-split gms-hero gms-hero--img"><div class="gms-hero__t px">'
            . self::crumbs([['Главная', '/'], ['Услуги', self::$base], [$s['name'], null]])
            . '<div class="gms-hero__m"><h1 class="gms-h1">' . self::h($s['name']) . '</h1><p class="gms-lead">' . self::h($s['desc']) . '</p>'
            . '<div class="gms-btns">' . self::formBtn('Обсудить задачу', 'gms-btn') . '<a class="gms-btn gms-btn--line" href="#gms-list">Смотреть услуги</a></div></div></div>'
            . '<div class="gms-hero__img' . ($d['dark'] ? ' is-dark' : '') . '" style="background:' . $d['bg'] . '">' . self::img($d['img'], '72% center') . '</div></section>';
        // услуги 2×2
        $o .= '<section class="gms-list" id="gms-list"><h2 class="gms-h2 px">Услуги направления</h2><div class="gms-g2">';
        foreach ($items as $e) {
            [$incl] = self::parseDetail($e['detail']);
            $tags = array_slice(array_values(array_filter($incl, static fn($t) => mb_strlen($t) <= 30)), 0, 3);
            $o .= '<a class="gms-card gms-card--big" href="' . $e['url'] . '">' . self::icon($e['code'], 48)
                . '<span class="gms-card__t">' . self::h($e['name']) . '</span><span class="gms-card__x">' . self::h($e['text']) . '</span>';
            if ($tags) {
                $o .= '<span class="gms-tags">';
                foreach ($tags as $t) {
                    $o .= '<span>' . self::h(self::mbUcfirst($t)) . '</span>';
                }
                $o .= '</span>';
            }
            $o .= '<span class="gms-card__f">' . ($e['price'] !== '' ? '<span class="gms-card__price">' . self::h($e['price']) . '</span>' : '<span></span>')
                . '<span class="gms-link">Подробнее ' . self::arrow() . '</span></span></a>';
        }
        $o .= '</div></section>';
        // FAQ
        if (!empty(self::FAQ[$s['code']])) {
            $o .= '<section class="gms-faq gms-split px"><div><h2 class="gms-h2">Частые вопросы</h2><p class="gms-muted">Не нашли ответ — '
                . self::formBtn('задайте вопрос', 'gms-textbtn') . '.</p></div><div>';
            foreach (self::FAQ[$s['code']] as $k => [$q, $a]) {
                $open = $k === 0;
                $o .= '<div class="gms-faq__i"><button type="button" class="gms-faq__q" data-gms-faq aria-expanded="' . ($open ? 'true' : 'false') . '"><span>'
                    . self::h($q) . '</span><span class="gms-faq__s" aria-hidden="true">' . ($open ? '−' : '+') . '</span></button><p class="gms-faq__a"' . ($open ? '' : ' hidden') . '>' . self::h($a) . '</p></div>';
            }
            $o .= '</div></section>';
        }
        // другие направления
        $others = array_filter(self::sections(), static fn($x) => $x['id'] !== $s['id']);
        if ($others) {
            $o .= '<section class="gms-g2 gms-tiles">';
            foreach ($others as $x) {
                $dx = self::dir($x['code']);
                $o .= '<a class="gms-tile' . ($dx['dark'] ? ' is-dark' : '') . '" href="' . $x['url'] . '" style="background:' . $dx['bg'] . '">' . self::img($dx['img'], '80% center')
                    . '<span class="gms-meta">Другое направление</span><span class="gms-tile__n">' . self::h($x['name']) . ' →</span></a>';
            }
            $o .= '</section>';
        }
        $o .= self::cta('Обсудим вашу задачу', 'Расскажите, что нужно сделать, — перезвоним в рабочее время и предложим решение.', 'blue');
        return $o . self::faqScript() . '</div>';
    }

    public static function pageElement(array $e): string
    {
        $secs = self::sections();
        $s = $secs[$e['sec']] ?? null;
        $d = self::dir($s['code'] ?? '');
        [$incl, $steps, $rest] = self::parseDetail($e['detail']);
        $o = '<div class="gms">' . self::subnav($s['id'] ?? null);
        $crumbs = [['Услуги', self::$base]];
        if ($s) {
            $crumbs[] = [$s['name'], $s['url']];
        }
        $crumbs[] = [$e['name'], null];
        $o .= '<section class="gms-split gms-hero gms-hero--img"><div class="gms-hero__t px">' . self::crumbs($crumbs)
            . '<div class="gms-hero__m"><h1 class="gms-h1">' . self::h($e['name']) . '</h1><p class="gms-lead">' . self::h($e['text']) . '</p></div>'
            . '<div class="gms-pricebox"><div>' . ($e['price'] !== '' ? '<span class="gms-muted">Стоимость</span><span class="gms-pricebox__v">' . self::h($e['price']) . '</span>' : '<span class="gms-pricebox__v">Стоимость — по задаче</span>') . '</div>'
            . '<div class="gms-btns">' . self::formBtn('Заказать услугу', 'gms-btn', self::FORM_ORDER, $e['name']) . self::formBtn('Задать вопрос', 'gms-btn gms-btn--white', self::FORM_QUESTION, $e['name']) . '</div></div></div>'
            . '<div class="gms-hero__img' . ($d['dark'] ? ' is-dark' : '') . '" style="background:' . $d['bg'] . '">' . self::img($d['img'], '72% center') . '</div></section>';
        if ($incl) {
            $o .= '<section class="gms-incl gms-split px"><h2 class="gms-h2">Что входит</h2><ul>';
            foreach ($incl as $x) {
                $o .= '<li><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12l5 5L20 6"/></svg><span>' . self::h(self::mbUcfirst($x)) . '</span></li>';
            }
            $o .= '</ul></section>';
        }
        if ($rest !== '' && trim(strip_tags($rest)) !== '') {
            $o .= '<section class="gms-text px">' . $rest . '</section>';
        }
        $o .= self::steps($steps ?: self::defaultSteps(), 'Как работаем');
        $o .= self::cta('Заказать услугу', 'Оставьте заявку — перезвоним в рабочее время, уточним задачу и назовём стоимость.', 'blue', $e['name']);
        if ($s) {
            $more = array_filter($s['items'] ?? [], static fn($x) => $x['id'] !== $e['id']);
            if ($more) {
                $o .= '<section class="gms-more"><h2 class="gms-h2 px">Другие услуги: ' . self::h($s['name']) . '</h2><div class="gms-g3">';
                foreach ($more as $x) {
                    $o .= self::card($x);
                }
                $o .= '</div></section>';
            }
        }
        return $o . '</div>';
    }

    private static function faqScript(): string
    {
        return '<script>document.addEventListener("click",function(e){var b=e.target.closest("[data-gms-faq]");if(!b)return;var p=b.parentNode.querySelector(".gms-faq__a"),o=b.getAttribute("aria-expanded")==="true";b.setAttribute("aria-expanded",o?"false":"true");p.hidden=o;b.querySelector(".gms-faq__s").textContent=o?"+":"−";});</script>';
    }

    /* ---------- общее для шаблона ---------- */

    public static function boot(string $sefFolder): void
    {
        \Bitrix\Main\Loader::includeModule('iblock');
        self::$base = $sefFolder;
        $css = self::BASE . '/services.css';
        $file = $_SERVER['DOCUMENT_ROOT'] . $css;
        \Bitrix\Main\Page\Asset::getInstance()->addString('<link rel="stylesheet" href="' . $css . '?v=' . (is_file($file) ? filemtime($file) : '0') . '">');
        global $APPLICATION;
        $APPLICATION->SetPageProperty('HIDETITLE', 'Y');
    }

    public static function findSection(string $code): ?array
    {
        foreach (self::sections() as $s) {
            if ($s['code'] === $code) {
                return $s;
            }
        }
        return null;
    }

    public static function findElement(string $code): ?array
    {
        foreach (self::elements() as $e) {
            if ($e['code'] === $code) {
                return $e;
            }
        }
        return null;
    }
}
