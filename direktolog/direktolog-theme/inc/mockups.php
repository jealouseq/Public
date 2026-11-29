<?php
/**
 * Экраны приложения, нарисованные HTML и CSS.
 *
 * Сайт показывает «живые» экраны приложения: чёткие на любом телефоне, ничего не весят как картинки и правятся текстом.
 * Цифры в макетах — пример интерфейса, не статистика. Макеты декоративны: смысл дублируют заголовки, поэтому aria-hidden.
 * Строки здесь статичные и доверенные, поэтому выводятся без экранирования.
 *
 * Один стиль на все экраны: тёмный фон, карточки без рамок и градиентов, одно крупное число на экран, мятная кнопка действия,
 * оранжевый только для потерянных денег. Анимация каждого экрана — одно действие: данные появляются, кнопка нажимается,
 * карточка меняет состояние. Время задаётся прямо в разметке: --d (когда появиться), --t (когда сработать).
 *   .rv          появляется снизу в момент --d;
 *   .swap        два состояния друг над другом: .s-a видно сначала, .s-b появляется в момент --t;
 *   .press       кнопка «нажимается» в момент --t;
 *   [data-count] число набегает от нуля (theme.js).
 * Анимации играют, когда у экрана или карточки есть класс is-live (story: initStory, плитки: initLive, iPhone: карусель).
 *
 * Состав:
 *   оболочка:  dl_phone(), dl_ap_status(), dl_ap_bar(), dl_ap_nav();
 *   лента:     dl_scr_home() (страница установки), dl_demo_phone() (первый экран, кнопки работают);
 *   бизнес:    dl_roi_phone() и dl_launch_phone() (блок «Для своего бизнеса» сразу после первого экрана: две вкладки);
 *   история:   dl_scr_audit(), dl_scr_queries(), dl_scr_bots(), dl_scr_undo(), dl_scr_guard();
 *   плитки:    dl_mock_card( 'f5' | 'f12' | 'f13' | 'f15' | 'f14' | 'f9' );
 *   сцены:     dl_hero_scene(), dl_stage(), dl_story_phone().
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ---------- Мелкие части ---------- */

/** Кнопка в приложении (рисунок; в первом экране — настоящая кнопка с data-demo-act). */
function dl_ap_btn( $label, $tone = '', $act = '', $cls = '' ) {
    $c = 'ap-btn' . ( $tone ? ' is-' . $tone : '' ) . ( $cls ? ' ' . $cls : '' );
    if ( '' !== $act ) {
        return '<button type="button" class="' . $c . '" data-demo-act="' . esc_attr( $act ) . '">' . $label . '</button>';
    }
    return '<span class="' . $c . '">' . $label . '</span>';
}

/** Число, которое «набегает» от нуля, когда экран оживает (без JS и в спокойном режиме видно сразу). */
function dl_n( $value, $suffix = '' ) {
    return '<span class="num" data-count="' . (int) $value . '">' . number_format( (int) $value, 0, '', "\u{00A0}" ) . '</span>' . $suffix;
}

/** Значок в круглой подложке. $tone: bad | warn | ok | info. */
function dl_ap_ic( $icon, $tone = 'info' ) {
    return '<span class="ap-ic is-' . $tone . '">' . dl_icon( $icon, 16 ) . '</span>';
}

/** Строка состояния телефона: время слева; Wi-Fi, сеть и батарея справа. */
function dl_ap_status() {
    return '<div class="ap-status" aria-hidden="true"><span class="ap-time">15:20</span><span class="ap-sys">'
        . '<svg class="sy-wifi" viewBox="0 0 16 12" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><path d="M1.1 4.3a10 10 0 0 1 13.8 0M3.6 6.9a6.4 6.4 0 0 1 8.8 0M6.1 9.4a2.8 2.8 0 0 1 3.8 0"/></svg>'
        . '<svg class="sy-sig" viewBox="0 0 16 12" fill="currentColor"><rect x="0" y="8" width="3" height="4" rx=".8"/><rect x="4.3" y="5.4" width="3" height="6.6" rx=".8"/><rect x="8.6" y="2.7" width="3" height="9.3" rx=".8"/><rect x="12.9" y="0" width="3" height="12" rx=".8"/></svg>'
        . '<svg class="sy-bat" viewBox="0 0 26 12" fill="none"><rect x=".6" y=".6" width="22" height="10.8" rx="3.4" stroke="currentColor" stroke-opacity=".55" stroke-width="1.2"/><rect x="2.2" y="2.2" width="14.4" height="7.6" rx="2" fill="currentColor"/><rect x="24" y="3.8" width="1.6" height="4.4" rx=".8" fill="currentColor" fill-opacity=".55"/></svg>'
        . '</span></div>';
}

/**
 * Верхняя панель экрана: «назад», крупный заголовок, справа необязательная «таблетка».
 * На ленте вместо «назад» — выбор кабинета и колокольчик.
 */
function dl_ap_bar( $title, $right = '' ) {
    return '<div class="ap-bar"><span class="ap-back">' . dl_icon( 'back', 20 ) . '</span><b>' . $title . '</b>' . ( $right ? '<span class="ap-bar-r">' . $right . '</span>' : '' ) . '</div>';
}

/** Нижняя навигация приложения. $on — номер активной вкладки. */
function dl_ap_nav( $on = 0 ) {
    $tabs = array( array( 'feed', 'Лента' ), array( 'layers', 'Кампании' ), array( 'shield', 'Защита' ), array( 'chart', 'Отчёты' ) );
    $h    = '<div class="ap-nav" data-ap-nav aria-hidden="true">';
    foreach ( $tabs as $i => $t ) {
        $h .= '<span class="ap-nav-i' . ( $i === $on ? ' is-on' : '' ) . '"><i>' . dl_icon( $t[0], 18 ) . '</i>' . $t[1] . '</span>';
    }
    return $h . '</div>';
}

/** Рамка телефона. $inner — всё, что внутри экрана (строка состояния, содержимое, навигация). */
function dl_phone( $inner, $class = '', $attrs = '' ) {
    return '<div class="phone' . ( $class ? ' ' . $class : '' ) . '"' . $attrs . '><div class="phone-screen"><span class="phone-notch"></span>' . $inner . '<span class="ap-gesture"></span></div></div>';
}

/**
 * Карточка-событие ленты: значок, заголовок, время; одно крупное значение с подписью; кнопки.
 * Ключи: icon, tone (bad|warn|ok|info), title, time, big, big_tone, cap, chip, extra, actions [[текст, тон, действие?]], attrs, cls.
 */
function dl_ap_card( $o ) {
    $o  = array_merge( array( 'tone' => 'info', 'time' => '', 'big' => '', 'big_tone' => '', 'cap' => '', 'chip' => '', 'extra' => '', 'actions' => array(), 'attrs' => '', 'cls' => '' ), $o );
    $h  = '<div class="ap-card' . ( $o['cls'] ? ' ' . $o['cls'] : '' ) . '"' . $o['attrs'] . '>';
    $h .= '<div class="ap-card-h">' . dl_ap_ic( $o['icon'], $o['tone'] ) . '<b>' . $o['title'] . '</b>' . ( $o['time'] ? '<small>' . $o['time'] . '</small>' : '' ) . '</div>';
    if ( $o['big'] ) {
        $h .= '<p class="ap-big' . ( $o['big_tone'] ? ' is-' . $o['big_tone'] : '' ) . '">' . $o['big'] . '</p>';
    }
    $h .= $o['cap'] ? '<p class="ap-cap">' . $o['cap'] . '</p>' : '';
    $h .= $o['chip'] ? '<p class="ap-chip">' . $o['chip'] . '</p>' : '';
    $h .= $o['extra'];
    if ( $o['actions'] ) {
        $h .= '<div class="ap-acts">';
        foreach ( $o['actions'] as $a ) {
            $h .= dl_ap_btn( $a[0], isset( $a[1] ) ? $a[1] : '', isset( $a[2] ) ? $a[2] : '', isset( $a[3] ) ? $a[3] : '' );
        }
        $h .= '</div>';
    }
    return $h . '</div>';
}

/** Строка списка: значок, название и подпись, справа значение. */
function dl_ap_row( $icon, $tone, $title, $sub = '', $right = '', $attrs = '' ) {
    /* Класс из $attrs (например ' class="rv"') добавляется к «ap-row», а не вторым атрибутом class: второй браузер отбрасывает. */
    $cls = 'ap-row';
    if ( preg_match( '/\sclass="([^"]*)"/', $attrs, $m ) ) {
        $cls  .= ' ' . $m[1];
        $attrs = str_replace( $m[0], '', $attrs );
    }
    return '<div class="' . $cls . '"' . $attrs . '>' . dl_ap_ic( $icon, $tone ) . '<span class="ap-txt"><b>' . $title . '</b>' . ( $sub ? '<small>' . $sub . '</small>' : '' ) . '</span>' . ( $right ? '<span class="ap-val">' . $right . '</span>' : '' ) . '</div>';
}

/* ---------- Лента ---------- */

/** Верх ленты: кабинет, колокольчик, расход за сегодня одной крупной цифрой. */
function dl_ap_head() {
    ob_start();
    ?>
    <div class="ap-top" aria-hidden="true"><span class="ap-acct"><span class="ap-acct-ic">ОМ</span>Окна — Москва<?= dl_icon( 'chev', 12 ) // phpcs:ignore ?></span><span class="ap-bell"><?= dl_icon( 'bell', 18 ) // phpcs:ignore ?><i></i></span></div>
    <div class="ap-sum" aria-hidden="true">
        <span class="ap-sum-l">Расход сегодня</span>
        <b class="ap-sum-n">2&nbsp;480&nbsp;₽</b>
        <span class="ap-sum-c"><span class="ap-up">6 заявок</span> · 413&nbsp;₽ за заявку</span>
    </div>
    <?php
    return ob_get_clean();
}

/** Недавние события — низ ленты. */
function dl_ap_recent() {
    return '<div class="ap-sec" aria-hidden="true">Недавно</div><div class="ap-list ap-recent" aria-hidden="true">'
        . dl_ap_row( 'undo', 'ok', 'Бюджет вернули', '6&nbsp;000 → 1&nbsp;500&nbsp;₽', '<span class="tm">Вчера</span>' )
        . dl_ap_row( 'globe', 'warn', 'Сайт не открывался', 'Реклама стояла 40&nbsp;минут', '<span class="tm">Пн</span>' )
        . '</div>';
}

/** Три события, которые требуют решения (первый экран: кнопки работают, см. initDemo). */
function dl_demo_cards( $live = true ) {
    $cards = array(
        array(
            'icon'     => 'ban',
            'tone'     => 'bad',
            'title'    => 'Площадка ест бюджет',
            'time'     => '15:02',
            'big'      => '1&nbsp;840&nbsp;₽',
            'big_tone' => 'bad',
            'cap'      => 'pazly-dlya-vseh.app · 0 заявок за 7 дней',
            'actions'  => array( array( 'Заблокировать', 'primary', $live ? 'ok' : '' ), array( 'Оставить', '', $live ? 'skip' : '' ) ),
            'attrs'    => $live ? ' data-demo-card data-leak data-ok="Площадка заблокирована" data-skip="Оставили как есть" role="group" aria-label="Площадка ест бюджет"' : '',
        ),
        array(
            'icon'    => 'wallet',
            'tone'    => 'warn',
            'title'   => 'Бюджет подняли вчетверо',
            'time'    => '11:21',
            'big'     => '<s>1&nbsp;500</s> 6&nbsp;000&nbsp;₽',
            'cap'     => 'Окна — Поиск, подняли в 11:20',
            'actions' => array( array( 'Вернуть 1&nbsp;500&nbsp;₽', 'primary', $live ? 'ok' : '' ), array( 'Оставить', '', $live ? 'skip' : '' ) ),
            'attrs'   => $live ? ' data-demo-card data-ok="Бюджет вернули" data-skip="Оставили как есть" role="group" aria-label="Бюджет подняли вчетверо"' : '',
        ),
        array(
            'icon'     => 'trend',
            'tone'     => 'warn',
            'title'    => 'Заявка подорожала',
            'time'     => '10:20',
            'big'      => '401&nbsp;₽',
            'big_tone' => 'bad',
            'cap'      => 'в «Окна — Поиск», неделю назад 312&nbsp;₽',
            'actions'  => array( array( 'Что изменилось', 'primary', $live ? 'ok' : '' ), array( 'Позже', '', $live ? 'skip' : '' ) ),
            'attrs'    => $live ? ' data-demo-card data-ok="В «Окна — Поиск» подняли ставки" data-skip="Напомним вечером" role="group" aria-label="Заявка подорожала"' : '',
        ),
    );
    $h = '';
    foreach ( $cards as $k => $c ) {
        if ( $live ) {
            /* Стопка разложена уже в разметке: без скрипта (или пока он грузится) видна первая карточка, а не пустая */
            $c['cls']    = 0 === $k ? 'is-front' : '';
            $c['attrs'] .= ' style="--i:' . (int) $k . '"' . ( $k ? ' inert' : '' );
        }
        $h .= dl_ap_card( $c );
    }
    return $h;
}

/** Лента без кнопок (страница установки и первый экран, если пример выключен). */
function dl_scr_home() {
    $inner  = dl_ap_status() . '<div class="ap-body ap-home">' . dl_ap_head();
    $inner .= '<div class="ap-sec">Требует решения <span class="ap-badge">3</span></div><div class="dm-slot"><div class="dm-stack is-static">' . dl_demo_cards( false ) . '</div></div>';
    $inner .= dl_ap_recent() . '</div>' . dl_ap_nav( 0 );
    return $inner;
}

/**
 * Телефон первого экрана: три события стопкой, у которых работают кнопки.
 * Нажатие убирает верхнюю карточку, следующая выходит вперёд. Логика — в theme.js (initDemo).
 */
function dl_demo_phone() {
    $inner  = dl_ap_status() . '<div class="ap-body ap-home dm-area">' . dl_ap_head();
    $inner .= '<div class="ap-sec" aria-hidden="true">Требует решения <span class="ap-badge" data-dm-badge>3</span></div><div class="dm-slot"><div class="dm-stack" data-dm-stack>' . dl_demo_cards( true ) . '</div>';
    $inner .= '<div class="dm-done" data-dm-done hidden><span class="dm-done-ic">' . dl_icon( 'check', 22 ) . '</span><b>' . dl_t( 'demo_done_t' ) . '</b><p>' . dl_t( 'demo_done' ) . '</p></div></div>';
    $inner .= dl_ap_recent() . '<div class="dm-toast" data-dm-toast role="status" aria-live="polite"></div></div>' . dl_ap_nav( 0 );
    return dl_phone( $inner, 'dm-phone', ' data-dm-phone role="group" aria-label="Пример уведомлений в приложении"' );
}

/* ---------- Главные возможности: полные экраны истории ---------- */

/**
 * Аудит: сколько уходит впустую за 30 дней, из чего складывается (полоса из трёх частей и список).
 * Действие: «Закрыть самую дорогую» — площадки закрыты, сумма уменьшается до 2 020 ₽.
 */
function dl_scr_audit() {
    ob_start();
    ?>
    <div class="sc-screen" data-tab="3">
        <?= dl_ap_bar( 'Аудит', '<span class="ap-badge is-soft">30 дней</span>' ) // phpcs:ignore ?>
        <div class="au-hero rv" style="--d:.1s">
            <span class="au-l swap" style="--t:3.3s"><span class="s-a">Уходит впустую</span><span class="s-b">Осталось закрыть</span></span>
            <b class="au-n swap" style="--t:3.3s"><span class="s-a"><?= dl_n( 6140, '&nbsp;₽' ) // phpcs:ignore ?></span><span class="s-b">2&nbsp;020&nbsp;₽</span></b>
            <span class="au-bar"><i class="au-s1" style="--g:4120"></i><i class="au-s2" style="--g:1380"></i><i class="au-s3" style="--g:640"></i></span>
        </div>
        <div class="ap-list au-list rv" style="--d:.55s">
            <?= dl_ap_row( 'ban', 'bad', 'Площадки без заявок', '5 площадок в РСЯ', '<span class="swap" style="--t:3.2s"><b class="s-a is-bad">4&nbsp;120&nbsp;₽</b><b class="s-b is-ok">' . dl_icon( 'check', 14 ) . 'Закрыто</b></span>', ' class="rv" style="--d:.55s"' ) // phpcs:ignore ?>
            <?= dl_ap_row( 'search', 'warn', 'Мусорные запросы', '37 запросов', '<b>1&nbsp;380&nbsp;₽</b>', ' class="rv" style="--d:.7s"' ) // phpcs:ignore ?>
            <?= dl_ap_row( 'copy', 'warn', 'Пересечения ключей', '12 пар фраз', '<b>640&nbsp;₽</b>', ' class="rv" style="--d:.85s"' ) // phpcs:ignore ?>
            <?= dl_ap_row( 'sliders', 'info', 'Ошибки в настройках', 'регион, расписание, цели', '<b>3</b>', ' class="rv" style="--d:1s"' ) // phpcs:ignore ?>
        </div>
        <div class="ap-cta rv" style="--d:1.2s"><span class="swap" style="--t:3.1s"><span class="s-a"><?= dl_ap_btn( 'Закрыть самую дорогую', 'primary', '', 'press" style="--t:2.7s' ) // phpcs:ignore ?></span><span class="s-b ap-done"><?= dl_icon( 'check', 16 ) // phpcs:ignore ?>Закрыли 5 площадок</span></span></div>
    </div>
    <?php
    return ob_get_clean();
}

/** Минус-слова свайпом: колода запросов, влево — в минус-слова, вправо — оставить (колоду можно смахнуть: initSwipe). */
function dl_scr_queries() {
    $card = function ( $cls, $phrase, $pill, $tone, $clicks, $leads, $cost, $stamp, $neg = '' ) {
        /* Обе печати есть у каждой карточки: смахнуть можно в любую сторону. */
        return '<div class="q-card ' . $cls . '"' . ( $neg ? ' data-neg="' . esc_attr( $neg ) . '"' : '' ) . '><span class="q-stamp is-no' . ( 'no' === $stamp ? ' is-auto' : '' ) . '">В минус</span><span class="q-stamp is-ok' . ( 'ok' === $stamp ? ' is-auto' : '' ) . '">Оставить</span>'
            . '<span class="q-lbl">Запрос</span>'
            . '<p class="q-phrase">' . $phrase . '</p>'
            . '<span class="q-pill is-' . $tone . '">' . $pill . '</span>'
            . '<div class="q-stats"><span><b>' . $clicks . '</b><small>кликов</small></span><span><b' . ( '0' === $leads ? ' class="is-bad"' : '' ) . '>' . $leads . '</b><small>заявок</small></span><span><b>' . $cost . '</b><small>расход</small></span></div></div>';
    };
    ob_start();
    ?>
    <div class="sc-screen" data-tab="1">
        <?= dl_ap_bar( 'Минус-слова', '<span class="ap-badge q-cnt">3</span>' ) // phpcs:ignore ?>
        <div class="q-deck">
            <?= $card( 'q-c3', 'окна своими руками', 'Ищут, как сделать самому', 'bad', '9', '0', '270&nbsp;₽', 'no', 'своими руками' ) // phpcs:ignore ?>
            <?= $card( 'q-c2', 'купить окна пвх москва', 'Целевой, приносит заявки', 'ok', '40', '6', '1&nbsp;240&nbsp;₽', 'ok' ) // phpcs:ignore ?>
            <?= $card( 'q-c1', 'окна пвх бесплатно', 'Ищут бесплатно', 'bad', '18', '0', '540&nbsp;₽', 'no', 'бесплатно' ) // phpcs:ignore ?>
            <div class="q-done"><span class="q-done-ic"><?= dl_icon( 'check', 22 ) // phpcs:ignore ?></span><b>Всё проверено</b><small>2 новых минус-слова</small></div>
        </div>
        <div class="q-acts"><span class="q-btn q-x" role="presentation"><?= dl_icon( 'x', 18 ) // phpcs:ignore ?>В минус</span><span class="q-btn q-ok"><?= dl_icon( 'check', 18 ) // phpcs:ignore ?>Оставить</span></div>
        <div class="ap-sec">Минус-слова</div>
        <div class="q-neg"><span class="neg">реферат</span><span class="neg">скачать</span><span class="neg q-n1 is-new" data-word="бесплатно">бесплатно</span><span class="neg q-n2 is-new" data-word="своими руками">своими руками</span></div>
    </div>
    <?php
    return ob_get_clean();
}

/**
 * Скликивание: клики с одной площадки набегают на графике, ниже по очереди загораются признаки ботов,
 * затем «Заблокировать площадку» — карточка становится зелёной.
 */
function dl_scr_bots() {
    $bars = array( 8, 10, 7, 12, 9, 34, 58, 72, 86, 94, 100, 90 );
    $b    = '';
    foreach ( $bars as $k => $v ) {
        $b .= '<i' . ( $k >= 5 ? ' class="is-hot"' : '' ) . ' style="--h:' . $v . '%;--k:' . $k . '"></i>';
    }
    ob_start();
    ?>
    <div class="sc-screen" data-tab="2">
        <?= dl_ap_bar( 'Защита от ботов' ) // phpcs:ignore ?>
        <div class="ap-card bt-card rv" style="--d:.1s">
            <div class="ap-card-h"><?= dl_ap_ic( 'cursor', 'bad' ) // phpcs:ignore ?><b>prizy-bonusy-online.ru</b><small>РСЯ</small></div>
            <p class="ap-big"><?= dl_n( 140 ) // phpcs:ignore ?> <span class="ap-big-u">кликов за час</span></p>
            <div class="bt-bars"><?= $b // phpcs:ignore ?></div>
            <span class="bt-axis"><span>13:00</span><span>14:00</span></span>
        </div>
        <div class="ap-sec rv" style="--d:1.2s">Почему похоже на ботов</div>
        <div class="ap-list bt-list rv" style="--d:1.2s">
            <?= dl_ap_row( 'clock', 'bad', '3 секунды на сайте', 'обычно 1 минута 40 секунд', '', ' class="rv" style="--d:1.4s"' ) // phpcs:ignore ?>
            <?= dl_ap_row( 'x', 'bad', '96% уходят сразу', 'с других площадок 31%', '', ' class="rv" style="--d:1.65s"' ) // phpcs:ignore ?>
            <?= dl_ap_row( 'target', 'bad', '0 заявок', 'за 140 кликов', '', ' class="rv" style="--d:1.9s"' ) // phpcs:ignore ?>
        </div>
        <div class="ap-cta rv" style="--d:2.2s"><span class="swap" style="--t:3.6s"><span class="s-a"><?= dl_ap_btn( 'Заблокировать площадку', 'primary', '', 'press" style="--t:3.2s' ) // phpcs:ignore ?></span><span class="s-b ap-done"><?= dl_icon( 'check', 16 ) // phpcs:ignore ?>Площадка заблокирована</span></span></div>
    </div>
    <?php
    return ob_get_clean();
}

/** Откат правок: вчетверо поднятый бюджет возвращается кнопкой; ниже другие правки за день и красная кнопка. */
function dl_scr_undo() {
    ob_start();
    ?>
    <div class="sc-screen" data-tab="1">
        <?= dl_ap_bar( 'Изменения', '<span class="ap-badge is-soft">Сегодня</span>' ) // phpcs:ignore ?>
        <div class="ap-card u-card rv swap-card" style="--d:.1s">
            <div class="ap-card-h"><?= dl_ap_ic( 'wallet', 'warn' ) // phpcs:ignore ?><b>Бюджет кампании</b><small>11:20</small></div>
            <p class="ap-big swap" style="--t:2.9s"><span class="s-a"><s>1&nbsp;500</s> 6&nbsp;000&nbsp;₽</span><span class="s-b is-ok">1&nbsp;500&nbsp;₽</span></p>
            <p class="ap-cap">Окна — Поиск · поменял подрядчик</p>
            <div class="ap-acts swap" style="--t:2.9s"><span class="s-a"><?= dl_ap_btn( 'Вернуть 1&nbsp;500&nbsp;₽', 'primary', '', 'press" style="--t:2.5s' ) // phpcs:ignore ?></span><span class="s-b ap-done"><?= dl_icon( 'check', 16 ) // phpcs:ignore ?>Вернули как было</span></div>
        </div>
        <div class="ap-sec rv" style="--d:.6s">Ещё за сегодня</div>
        <div class="ap-list rv" style="--d:.6s">
            <?= dl_ap_row( 'sliders', 'info', 'Ставка', '38 → 95&nbsp;₽ · 10:05', '<span class="u-undo">' . dl_icon( 'undo', 15 ) . '</span>', ' class="rv" style="--d:.75s"' ) // phpcs:ignore ?>
            <?= dl_ap_row( 'power', 'info', 'Кампания выключена', 'Кофейня · 09:30', '<span class="u-undo">' . dl_icon( 'undo', 15 ) . '</span>', ' class="rv" style="--d:.9s"' ) // phpcs:ignore ?>
            <?= dl_ap_row( 'minus', 'info', 'Минус-слово', '«отзывы» · 08:15', '<span class="u-undo">' . dl_icon( 'undo', 15 ) . '</span>', ' class="rv" style="--d:1.05s"' ) // phpcs:ignore ?>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

/** Сайт упал: уведомление с кнопкой «Остановить рекламу», ниже то, за чем следит приложение. */
function dl_scr_guard() {
    ob_start();
    ?>
    <div class="sc-screen" data-tab="2">
        <?= dl_ap_bar( 'Сайт и счёт' ) // phpcs:ignore ?>
        <div class="ap-card g-card rv" style="--d:.1s">
            <div class="swap" style="--t:2.9s">
                <div class="s-a">
                    <div class="ap-card-h"><?= dl_ap_ic( 'globe', 'bad' ) // phpcs:ignore ?><b>Сайт не открывается</b><small>15:08</small></div>
                    <p class="ap-big is-bad"><?= dl_n( 6 ) // phpcs:ignore ?> <span class="ap-big-u">кликов впустую</span></p>
                    <p class="ap-cap">okna-nord-msk.ru не отвечает 10 минут</p>
                    <div class="ap-acts"><?= dl_ap_btn( 'Остановить рекламу', 'primary', '', 'press" style="--t:2.5s' ) . dl_ap_btn( 'Позже' ) // phpcs:ignore ?></div>
                </div>
                <div class="s-b">
                    <div class="ap-card-h"><?= dl_ap_ic( 'check', 'ok' ) // phpcs:ignore ?><b>Реклама на паузе</b><small>15:09</small></div>
                    <p class="ap-big is-ok">0 <span class="ap-big-u">кликов впустую</span></p>
                    <p class="ap-cap">Когда сайт откроется, придёт уведомление</p>
                    <div class="ap-acts"><?= dl_ap_btn( 'Включить сейчас' ) // phpcs:ignore ?></div>
                </div>
            </div>
        </div>
        <div class="ap-sec rv" style="--d:.6s">Следим каждые 5 минут</div>
        <div class="ap-list g-list rv" style="--d:.6s">
            <?= dl_ap_row( 'globe', 'bad', 'Сайт', 'okna-nord-msk.ru', '<span class="g-st is-bad">Не отвечает</span>', ' class="rv" style="--d:.75s"' ) // phpcs:ignore ?>
            <?= dl_ap_row( 'wallet', 'info', 'Баланс', '45&nbsp;900&nbsp;₽', '<span class="g-st">На 9 дней</span>', ' class="rv" style="--d:.9s"' ) // phpcs:ignore ?>
            <?= dl_ap_row( 'file', 'ok', 'Модерация', '24 объявления', '<span class="g-st is-ok">Всё одобрено</span>', ' class="rv" style="--d:1.05s"' ) // phpcs:ignore ?>
            <?= dl_ap_row( 'pulse', 'ok', 'Счётчик Метрики', 'цели на месте', '<span class="g-st is-ok">Работает</span>', ' class="rv" style="--d:1.2s"' ) // phpcs:ignore ?>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

/**
 * Запуск с нуля: человек рассказал о бизнесе, приложение по очереди собирает кампанию (запросы, минус-слова, объявления,
 * регион и время), показывает прогноз на месяц, затем «Запустить рекламу» — кампания уходит на модерацию.
 */
function dl_scr_launch() {
    $wait = '<span class="lw-wait"><i class="lw-spin"></i>подбираем</span>';
    $rows = array(
        array( 'search', 'Запросы', 'по словам «окна пвх»', '86 запросов', '1.4s', '.6s' ),
        array( 'minus', 'Минус-слова', 'бесплатно, вакансии', '42 слова', '1.9s', '.75s' ),
        array( 'file', 'Объявления', 'заголовки и тексты', '6 объявлений', '2.4s', '.9s' ),
        array( 'clock', 'Регион и время', 'когда приходят заявки', 'СПб, 9–21', '2.9s', '1.05s' ),
    );
    ob_start();
    ?>
    <div class="sc-screen lw">
        <?= dl_ap_bar( 'Новая реклама', '<span class="ap-badge is-soft">Шаг 2 из 3</span>' ) // phpcs:ignore ?>
        <div class="ap-card lw-biz rv" style="--d:.1s">
            <div class="ap-card-h"><span class="ap-acct-ic lw-biz-ic">ОП</span><b>Окна ПВХ в Петербурге</b></div>
            <p class="ap-cap">okna-nord-spb.ru · 30&nbsp;000&nbsp;₽ в месяц</p>
        </div>
        <div class="ap-sec rv" style="--d:.45s">Собираем кампанию</div>
        <div class="ap-list lw-list">
        <?php foreach ( $rows as $r ) : ?>
            <?= dl_ap_row( $r[0], 'info', $r[1], $r[2], '<span class="swap" style="--t:' . $r[4] . '"><span class="s-a">' . $wait . '</span><b class="s-b is-ok">' . dl_icon( 'check', 14 ) . $r[3] . '</b></span>', ' class="rv" style="--d:' . $r[5] . '"' ) // phpcs:ignore ?>
        <?php endforeach; ?>
        </div>
        <div class="ap-card lw-fc rv" style="--d:3.3s">
            <span class="lw-fc-l">Прогноз на месяц</span>
            <p class="ap-big">≈&nbsp;1&nbsp;200 <span class="ap-big-u">кликов</span></p>
            <p class="ap-cap">клик около 25&nbsp;₽, бюджет 30&nbsp;000&nbsp;₽</p>
        </div>
        <div class="ap-cta rv" style="--d:3.7s"><span class="swap" style="--t:4.9s"><span class="s-a"><?= dl_ap_btn( 'Запустить рекламу', 'primary', '', 'press" style="--t:4.5s' ) // phpcs:ignore ?></span><span class="s-b ap-done"><?= dl_icon( 'check', 16 ) // phpcs:ignore ?>Отправили на модерацию</span></span></div>
    </div>
    <?php
    return ob_get_clean();
}

/**
 * Окупаемость: сколько принесла реклама за месяц и какая кампания в минусе. Действие: «Урезать вдвое» у убыточной кампании.
 */
function dl_scr_roi() {
    ob_start();
    ?>
    <div class="sc-screen roi">
        <?= dl_ap_bar( 'Окупаемость', '<span class="ap-badge is-soft">Ноябрь</span>' ) // phpcs:ignore ?>
        <div class="roi-hero rv" style="--d:.1s">
            <span class="roi-l">Продажи с рекламы</span>
            <b class="roi-n"><?= dl_n( 180000, '&nbsp;₽' ) // phpcs:ignore ?></b>
            <span class="roi-c">потратили 48&nbsp;200&nbsp;₽ · 6 продаж из 131 заявки</span>
        </div>
        <div class="roi-chart rv" style="--d:.35s">
            <div class="roi-ws"><span class="roi-w"><span class="roi-bars"><i class="is-sp" style="--h:18%;--k:0"></i><i class="is-rv" style="--h:50%;--k:1"></i></span><small>1–7</small></span><span class="roi-w"><span class="roi-bars"><i class="is-sp" style="--h:20%;--k:2"></i><i class="is-rv" style="--h:70%;--k:3"></i></span><small>8–14</small></span><span class="roi-w"><span class="roi-bars"><i class="is-sp" style="--h:21%;--k:4"></i><i class="is-rv" style="--h:80%;--k:5"></i></span><small>15–21</small></span><span class="roi-w"><span class="roi-bars"><i class="is-sp" style="--h:21%;--k:6"></i><i class="is-rv" style="--h:100%;--k:7"></i></span><small>22–30</small></span></div>
            <span class="roi-leg"><i class="is-sp"></i>расход<i class="is-rv"></i>выручка</span>
        </div>
        <div class="ap-sec rv" style="--d:.5s">По кампаниям</div>
        <div class="ap-list roi-list">
            <?= dl_ap_row( 'search', 'ok', 'Окна — Поиск', 'потратили 26&nbsp;100&nbsp;₽', '<b class="is-ok">+93&nbsp;900&nbsp;₽</b>', ' class="rv" style="--d:.65s"' ) // phpcs:ignore ?>
            <?= dl_ap_row( 'target', 'ok', 'Окна — Ретаргетинг', 'потратили 12&nbsp;300&nbsp;₽', '<b class="is-ok">+47&nbsp;700&nbsp;₽</b>', ' class="rv" style="--d:.8s"' ) // phpcs:ignore ?>
            <?= dl_ap_row( 'layers', 'bad', 'Окна — РСЯ', 'потратили 9&nbsp;800&nbsp;₽', '<b class="is-bad">−9&nbsp;800&nbsp;₽</b>', ' class="rv roi-minus" style="--d:.95s"' ) // phpcs:ignore ?>
        </div>
        <div class="ap-card roi-act rv" style="--d:1.7s">
            <div class="swap" style="--t:3.5s">
                <div class="s-a">
                    <div class="ap-card-h"><?= dl_ap_ic( 'trend', 'bad' ) // phpcs:ignore ?><b>«Окна — РСЯ» в минусе</b></div>
                    <p class="ap-cap">Ни одной продажи при расходе 9&nbsp;800&nbsp;₽</p>
                    <div class="ap-acts"><?= dl_ap_btn( 'Урезать вдвое', 'primary', '', 'press" style="--t:3.1s' ) . dl_ap_btn( 'Позже' ) // phpcs:ignore ?></div>
                </div>
                <div class="s-b">
                    <div class="ap-card-h"><?= dl_ap_ic( 'check', 'ok' ) // phpcs:ignore ?><b>Бюджет урезан</b></div>
                    <p class="ap-cap">«Окна — РСЯ»: 4&nbsp;900&nbsp;₽ в месяц вместо 9&nbsp;800&nbsp;₽</p>
                    <div class="ap-acts"><?= dl_ap_btn( 'Вернуть как было' ) // phpcs:ignore ?></div>
                </div>
            </div>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

/** Телефон блока «Окупаемость» (вкладка «Реклама уже идёт»). */
function dl_roi_phone() {
    $inner = dl_ap_status() . '<div class="ap-body">' . dl_scr_roi() . '</div>' . dl_ap_nav( 3 );
    return '<div class="lw-phone" data-live aria-hidden="true">' . dl_phone( $inner ) . '</div>';
}

/** Телефон блока «Запуск с нуля»: экран играет один раз, когда блок появляется на экране (initLive по data-live). */
function dl_launch_phone() {
    $inner = dl_ap_status() . '<div class="ap-body">' . dl_scr_launch() . '</div>' . dl_ap_nav( 1 );
    return '<div class="lw-phone" data-live aria-hidden="true">' . dl_phone( $inner ) . '</div>';
}

/** Экран по ключу возможности. */
function dl_screen( $key ) {
    $map = array(
        'f1'  => 'dl_scr_audit',
        'f2'  => 'dl_scr_queries',
        'f3'  => 'dl_scr_undo',
        'f4'  => 'dl_scr_guard',
        'f11' => 'dl_scr_bots',
    );
    return isset( $map[ $key ] ) ? call_user_func( $map[ $key ] ) : '';
}

/* ---------- Плитки «Что ещё внутри» ---------- */

/** Картинка плитки (f5, f12, f13, f15, f14, f9). Каждая — одно действие, которое проигрывается, когда плитка видна. */
function dl_mock_card( $key ) {
    echo '<div class="mock mock-' . esc_attr( $key ) . '">';
    switch ( $key ) {
        case 'f5': // Заявка с запросом: приходит заявка с запросом, человек отмечает её как спам
            ?>
            <div class="ap-card rv" style="--d:.1s">
                <div class="ap-card-h"><?= dl_ap_ic( 'check', 'ok' ) // phpcs:ignore ?><b>Новая заявка</b><small>10:42</small></div>
                <p class="lq rv" style="--d:.5s"><?= dl_icon( 'search', 14 ) // phpcs:ignore ?>купить окна пвх спб</p>
                <p class="ap-cap rv" style="--d:.7s">Окна — Поиск · заявка за 312&nbsp;₽</p>
                <div class="ap-acts swap" style="--t:2.1s"><span class="s-a"><?= dl_ap_btn( 'Целевая', 'primary' ) . dl_ap_btn( 'Спам', '', '', 'press" style="--t:1.7s' ) // phpcs:ignore ?></span><span class="s-b ap-done"><?= dl_icon( 'check', 16 ) // phpcs:ignore ?>Отмечено как спам</span></div>
            </div>
            <?php
            break;
        case 'f12': // Ночь: 24 столбца по часам, ночные красные; «Выключать ночью» — ночные гаснут
            $h = array( 30, 26, 24, 22, 20, 24, 30, 40, 58, 72, 80, 84, 78, 74, 76, 80, 82, 78, 70, 62, 54, 46, 40, 34 );
            $b = '';
            foreach ( $h as $k => $v ) {
                $b .= '<i' . ( $k < 7 ? ' class="is-night"' : '' ) . ' style="--h:' . $v . '%;--k:' . $k . '"></i>';
            }
            ?>
            <div class="ap-card rv" style="--d:.1s">
                <div class="ap-card-h"><?= dl_ap_ic( 'moon', 'warn' ) // phpcs:ignore ?><b>Ночью заявок нет</b><small>30 дней</small></div>
                <div class="nt-bars"><?= $b // phpcs:ignore ?></div>
                <span class="nt-axis"><span>00</span><span>07</span><span>12</span><span>18</span><span>23</span></span>
                <p class="ap-cap nt-cap swap" style="--t:2.6s"><span class="s-a">С 00 до 07 ушло <b class="is-bad">1&nbsp;900&nbsp;₽</b>, заявок 0</span><span class="s-b">Ночью реклама выключена</span></p>
                <div class="ap-acts swap" style="--t:2.6s"><span class="s-a"><?= dl_ap_btn( 'Выключать ночью', 'primary', '', 'press" style="--t:2.2s' ) // phpcs:ignore ?></span><span class="s-b ap-done"><?= dl_icon( 'check', 16 ) // phpcs:ignore ?>Показы с 07:00 до 24:00</span></div>
            </div>
            <?php
            break;
        case 'f13': // Баланс: полоса тает, дни считаются вниз до пятницы, приходит напоминание
            ?>
            <div class="ap-card rv" style="--d:.1s">
                <div class="ap-card-h"><?= dl_ap_ic( 'wallet', 'warn' ) // phpcs:ignore ?><b>Баланс кабинета</b></div>
                <p class="ap-big swap" style="--t:1.5s"><span class="s-a">На 2 дня</span><span class="s-b is-warn">До пятницы</span></p>
                <span class="bl-track"><i></i></span>
                <p class="ap-cap">3&nbsp;100&nbsp;₽ при расходе 1&nbsp;500&nbsp;₽ в день</p>
                <div class="ap-acts swap" style="--t:2.6s"><span class="s-a"><?= dl_ap_btn( 'Напомнить в четверг', 'primary', '', 'press" style="--t:2.2s' ) // phpcs:ignore ?></span><span class="s-b ap-done"><?= dl_icon( 'bell', 16 ) // phpcs:ignore ?>Напомним в четверг в 10:00</span></div>
            </div>
            <?php
            break;
        case 'f15': // Виджет на главном экране телефона: значки, виджет, число заявок прибавляется
            ?>
            <div class="wg-home rv" style="--d:.1s">
                <div class="wg">
                    <div class="wg-h"><span class="wg-mark"><?= dl_mark( 22 ) // phpcs:ignore ?></span>Сегодня<i class="wg-live"></i></div>
                    <b class="wg-n"><?= dl_n( 2480, '&nbsp;₽' ) // phpcs:ignore ?></b>
                    <span class="wg-c">заявок <b class="swap" style="--t:2.2s"><span class="s-a">5</span><span class="s-b is-ok">6</span></b>&nbsp;· цена <b class="swap" style="--t:2.2s"><span class="s-a">496&nbsp;₽</span><span class="s-b">413&nbsp;₽</span></b></span>
                </div>
                <div class="wg-apps"><i style="--c:#55565b"></i><i style="--c:#3f4044"></i><i style="--c:#4a4b50"></i><i style="--c:#36373b"></i><i style="--c:#45464a"></i><i style="--c:#5c5d62"></i></div>
                <div class="wg-push rv" style="--d:2s"><span class="wg-mark"><?= dl_mark( 18 ) // phpcs:ignore ?></span><span><b>Новая заявка</b>купить окна пвх москва</span></div>
            </div>
            <?php
            break;
        case 'f14': // Отчёт клиенту: числа набегают, нажимается «Отправить в Telegram»
            ?>
            <div class="ap-card rv" style="--d:.1s">
                <div class="ap-card-h"><?= dl_ap_ic( 'file', 'info' ) // phpcs:ignore ?><b>Отчёт за ноябрь</b><small>Окна — Москва</small></div>
                <div class="rp-stats">
                    <span><small>Расход</small><b><?= dl_n( 48200, '&nbsp;₽' ) // phpcs:ignore ?></b></span>
                    <span><small>Заявки</small><b><?= dl_n( 131 ) // phpcs:ignore ?></b></span>
                    <span><small>Цена</small><b><?= dl_n( 368, '&nbsp;₽' ) // phpcs:ignore ?></b></span>
                </div>
                <div class="ap-acts swap" style="--t:2.3s"><span class="s-a"><?= dl_ap_btn( dl_icon( 'send', 15 ) . 'Отправить в Telegram', 'primary', '', 'press" style="--t:1.9s' ) // phpcs:ignore ?></span><span class="s-b ap-done"><?= dl_icon( 'check', 16 ) // phpcs:ignore ?>Отправлено клиенту</span></div>
            </div>
            <?php
            break;
        case 'f9': // Все клиенты: строки выезжают, у «Кофейни» статус меняется на красный
            ?>
            <div class="ap-list acc-list rv" style="--d:.1s">
                <?= dl_ap_row( 'check', 'ok', 'Окна — Москва', 'всё в порядке', '<u class="st is-ok"></u>', ' class="rv" style="--d:.3s"' ) // phpcs:ignore ?>
                <div class="ap-row rv" style="--d:.45s"><span class="swap" style="--t:1.9s"><span class="s-a"><?= dl_ap_ic( 'check', 'ok' ) // phpcs:ignore ?></span><span class="s-b"><?= dl_ap_ic( 'globe', 'bad' ) // phpcs:ignore ?></span></span><span class="ap-txt"><b>Кофейня</b><small class="swap" style="--t:1.9s"><span class="s-a">всё в порядке</span><span class="s-b is-bad">сайт не открывается</span></small></span><span class="ap-val"><u class="st swap-dot" style="--t:1.9s"></u></span></div>
                <?= dl_ap_row( 'wallet', 'warn', 'Ремонт квартир', 'денег на 2 дня', '<u class="st is-warn"></u>', ' class="rv" style="--d:.6s"' ) // phpcs:ignore ?>
            </div>
            <?php
            break;
    }
    echo '</div>';
}

/* ---------- Первый экран ---------- */

/**
 * Сцена первого экрана. На компьютере (две колонки: текст слева, сцена справа): окно рекламного кабинета с уже найденными
 * строками без заявок и поверх его правого нижнего угла телефон с рабочими кнопками. До 1023px вместо них телефон
 * с Директом и уведомлением Директолога (dl_direct_phone). Размеры в cqh/cqw от сцены: всё помещается в высоту окна браузера.
 */
/**
 * Окно кабинета Директа (список кампаний) для первого экрана: вид как в кабинете, без логотипа Яндекса.
 * Строки без конверсий подсвечены — это то, что нашёл Директолог; на телефоне окно компактное (CSS прячет лишнее).
 */
function dl_direct_window() {
    $ic = array(
        'camp'   => '<rect x="3" y="3" width="6" height="6" rx="1.5"/><rect x="11" y="3" width="6" height="6" rx="1.5"/><rect x="3" y="11" width="6" height="6" rx="1.5"/><rect x="11" y="11" width="6" height="6" rx="1.5"/>',
        'stat'   => '<path d="M4 16V9M10 16V4M16 16v-5" stroke-width="2.2" stroke-linecap="round" fill="none"/>',
        'tool'   => '<path d="M12.5 3.5a4 4 0 0 0-4.8 5.3L3.5 13a1.8 1.8 0 0 0 2.5 2.5l4.2-4.2a4 4 0 0 0 5.3-4.8l-2.4 2.4-2-.5-.5-2z" fill="none" stroke-width="1.7" stroke-linejoin="round"/>',
        'help'   => '<circle cx="10" cy="10" r="7" fill="none" stroke-width="1.8"/><path d="M8 8a2 2 0 1 1 2.8 1.8c-.6.3-.8.7-.8 1.4M10 14h.01" fill="none" stroke-width="1.8" stroke-linecap="round"/>',
        'bell'   => '<path d="M6 13V9a4 4 0 0 1 8 0v4l1.5 2h-11z" fill="none" stroke-width="1.8" stroke-linejoin="round"/>',
        'search' => '<circle cx="9" cy="9" r="5" fill="none" stroke-width="2"/><path d="M13 13l4 4" stroke-width="2" stroke-linecap="round"/>',
        'filter' => '<path d="M3 5h14M6 10h8M8.5 15h3" stroke-width="2" stroke-linecap="round" fill="none"/>',
        'lock'   => '<rect x="5" y="9" width="10" height="8" rx="2"/><path d="M7 9V7a3 3 0 0 1 6 0v2" fill="none" stroke-width="2"/>',
        'cal'    => '<rect x="3" y="4.5" width="14" height="12" rx="2.5" fill="none" stroke-width="1.8"/><path d="M3 8.5h14M7 3v3M13 3v3" stroke-width="1.8" stroke-linecap="round" fill="none"/>',
    );
    $svg = function ( $k ) use ( $ic ) {
        return '<svg viewBox="0 0 20 20" aria-hidden="true">' . $ic[ $k ] . '</svg>';
    };
    /* название, тип, номер, расход, конверсии, цена цели, клики, CTR, цена клика, подсветка */
    $rows = array(
        array( 'Окна — Поиск', 'ЕПК', '104873211', '15&nbsp;240', '38', '401', '1&nbsp;128', '6,4', '13,5', '' ),
        array( 'Окна — РСЯ', 'ЕПК', '104873212', '4&nbsp;120', '0', '—', '1&nbsp;904', '0,9', '2,2', 'is-mark is-first' ),
        array( 'Ремонт квартир', 'Мастер', '105220087', '11&nbsp;300', '21', '538', '846', '4,1', '13,4', '' ),
        array( 'Бренд', 'ЕПК', '105220090', '2&nbsp;980', '18', '166', '612', '12,8', '4,9', '' ),
        array( 'Конкуренты', 'ЕПК', '106004311', '2&nbsp;020', '0', '—', '377', '1,7', '5,4', 'is-mark' ),
    );
    $h  = '<div class="dr"><div class="dr-chrome"><i></i><i></i><i></i></div>';
    $h .= '<div class="dr-bar"><span class="dr-acc">okna-nord <em>▾</em></span>'
        . '<span class="dr-bal"><small>Общий счёт</small>45&nbsp;900&nbsp;₽</span><span class="dr-pay">Пополнить</span><span class="dr-ic">' . $svg( 'bell' ) . '</span><span class="dr-ava">ОН</span></div>';
    $h .= '<div class="dr-app"><div class="dr-nav"><span class="on">' . $svg( 'camp' ) . '</span><span>' . $svg( 'stat' ) . '</span><span>' . $svg( 'tool' ) . '</span><span>' . $svg( 'help' ) . '</span></div><div class="dr-main">';
    $h .= '<div class="dr-head"><b class="dr-h">Кампании</b><span class="dr-btn">+ Создать</span></div>';
    $h .= '<div class="dr-tabs"><span class="on">Кампании</span><span>Группы</span><span>Объявления</span><span>Ключевые фразы</span></div>';
    $h .= '<div class="dr-tool"><span class="dr-in">' . $svg( 'search' ) . 'Поиск по&nbsp;названию или&nbsp;№</span><span class="dr-chip">Статус: все</span><span class="dr-chip dr-date">' . $svg( 'cal' ) . '19–25 ноя</span><span class="dr-chip">' . $svg( 'filter' ) . 'Фильтр</span></div>';
    $h .= '<table class="dr-t"><thead><tr><th scope="col" class="c-chk"><i></i></th><th scope="col" class="c-name">Кампания</th><th scope="col" class="c-st">Статус</th>'
        . '<th scope="col" class="c-sp">Расход,&nbsp;₽</th><th scope="col" class="c-conv">Конверсии</th><th scope="col" class="c-cpa">Цена цели,&nbsp;₽</th>'
        . '<th scope="col" class="c-clk">Клики</th><th scope="col" class="c-ctr">CTR,&nbsp;%</th><th scope="col" class="c-cpc">Цена клика,&nbsp;₽</th></tr></thead><tbody>';
    foreach ( $rows as $r ) {
        $h .= '<tr' . ( $r[9] ? ' class="' . $r[9] . '"' : '' ) . '><td class="c-chk"><i></i></td><td class="c-name"><b>' . $r[0] . '</b><small>' . $r[1] . ' · №&nbsp;' . $r[2] . '</small></td>'
            . '<td class="c-st"><span class="dst">Идут показы</span></td><td class="c-sp">' . $r[3] . '</td><td class="c-conv">' . $r[4] . '</td><td class="c-cpa">' . $r[5] . '</td>'
            . '<td class="c-clk">' . $r[6] . '</td><td class="c-ctr">' . $r[7] . '</td><td class="c-cpc">' . $r[8] . '</td></tr>';
    }
    $h .= '</tbody><tfoot><tr><td class="c-chk"></td><td class="c-name">Итого</td><td class="c-st"></td><td class="c-sp">35&nbsp;660</td><td class="c-conv">77</td><td class="c-cpa">463</td><td class="c-clk">4&nbsp;867</td><td class="c-ctr">3,9</td><td class="c-cpc">7,3</td></tr></tfoot></table>';
    return $h . '</div></div></div>';
}

/**
 * Первый экран на телефоне: в телефоне открыт Директ (светлый список кампаний), сверху приходит уведомление Директолога.
 * Кнопки работают (theme.js: initPush): «Отключить» — уведомление уезжает, строка «Окна — РСЯ» становится зелёной.
 */
function dl_direct_phone() {
    $rows = array(
        array( 'Окна — Поиск', '104873211', '38', '' ),
        array( 'Окна — РСЯ', '104873212', '0', 'is-mark is-first' ),
        array( 'Ремонт квартир', '105220087', '21', '' ),
        array( 'Конкуренты', '106004311', '0', 'is-mark' ),
        array( 'Бренд', '105220090', '18', '' ),
    );
    $h  = dl_ap_status();
    $h .= '<div class="pd-top" aria-hidden="true"><span class="pd-acc">okna-nord ▾</span></div>';
    $h .= '<div class="pd-h" aria-hidden="true"><b>Кампании</b><span>19–25 ноя</span></div>';
    $h .= '<div class="pd-list" aria-hidden="true"><div class="pd-th"><span>Кампания</span><span>Статус</span><span>Конв.</span></div>';
    foreach ( $rows as $r ) {
        $h .= '<div class="pd-row ' . $r[3] . '"><span class="pd-n"><b>' . $r[0] . '</b><small>№&nbsp;' . $r[1] . '</small></span>'
            . '<span class="pd-st">Идут показы</span><span class="pd-c">' . $r[2] . '</span></div>';
    }
    $h .= '</div>';
    $h .= '<div class="pd-push" data-push-card role="group" aria-label="' . esc_attr( 'Уведомление Директолога' ) . '"><span class="pd-ic">' . dl_mark( 36 ) . '</span><div class="pd-txt">'
        . '<p class="pd-who"><b>Директолог</b><span>сейчас</span></p>'
        . '<p>«Окна — РСЯ»: <em>4&nbsp;120&nbsp;₽</em> и&nbsp;0&nbsp;конверсий за&nbsp;7&nbsp;дней. Больше всего съела площадка pazly&#8209;dlya&#8209;vseh.app</p>'
        . '<div class="pd-acts"><button type="button" class="pd-btn is-ok" data-push-act="ok">Отключить</button><button type="button" class="pd-btn" data-push-act="later">Позже</button></div></div></div>';
    $h .= '<div class="pd-toast" data-push-toast role="status" aria-live="polite"></div>';
    return '<div class="scene-m" data-push><div class="pd-crop">' . dl_phone( '<div class="pd-scr">' . $h . '</div>', 'pd-phone' ) . '</div></div>';
}

/**
 * Первый экран: слева окно кабинета Директа (в перспективе), справа телефон с приложением.
 * На телефоне окно компактное сверху слева, телефон ниже справа заходит под его угол.
 */
function dl_hero_scene( $demo = true ) {
    ob_start();
    ?>
    <div class="scene scene-dx" data-stage>
        <div class="scene-glow" aria-hidden="true"></div>
        <div class="scene-win" aria-hidden="true"><?= dl_direct_window() // phpcs:ignore ?></div>
        <div class="scene-phone">
            <?= $demo ? dl_demo_phone() : dl_phone( dl_scr_home() ) // phpcs:ignore ?>
        </div>
        <?= dl_direct_phone() // phpcs:ignore ?>
    </div>
    <?php
    return ob_get_clean();
}

/* ---------- Сцены ---------- */

/** Телефон на сцене (страница установки). */
function dl_stage() {
    return '<div class="stage stage-plain" data-stage aria-hidden="true">' . dl_phone( dl_scr_home() ) . '</div>';
}

/**
 * Закреплённый телефон истории «Возможности»: экраны главных возможностей сменяют друг друга, пока человек листает.
 * $keys — ключи возможностей. Смену экранов и «оживление» делает theme.js (initStory); без скрипта виден первый экран.
 */
function dl_story_phone( $keys ) {
    ob_start();
    ?>
    <div class="st-phone" aria-hidden="true">
        <?php
        $inner  = dl_ap_status();
        $inner .= '<div class="ap-body st-feed">';
        foreach ( $keys as $i => $key ) {
            $inner .= '<div class="sc-slide' . ( 0 === $i ? ' is-active' : '' ) . '" data-n="' . (int) ( $i + 1 ) . '">' . dl_screen( $key ) . '</div>';
        }
        $inner .= '</div>' . dl_ap_nav( 0 );
        echo dl_phone( $inner, 'st-device' ); // phpcs:ignore
        ?>
    </div>
    <?php
    return ob_get_clean();
}
