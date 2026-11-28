<?php
/**
 * Экраны приложения и кабинета рекламы, нарисованные HTML и CSS.
 *
 * Сайт показывает «живые» экраны приложения: чёткие на любом телефоне, ничего не весят как картинки и правятся текстом.
 * Цифры в макетах — пример интерфейса, не статистика. Макеты декоративны: смысл дублируют заголовки, поэтому aria-hidden.
 * Строки здесь статичные и доверенные, поэтому выводятся без экранирования.
 *
 * Состав:
 *   оболочка:  dl_phone() — рамка телефона; dl_ap_status(), dl_ap_bar(), dl_ap_nav() — системные части приложения;
 *   экраны:    dl_scr_home() (лента, играет по кругу на первом экране), dl_scr_audit/queries/undo/guard() (четыре главные
 *              возможности, f1…f4);
 *   карточки:  dl_mock_card('f5'…'f10') — для сетки «А ещё приложение умеет»; dl_mock_step() — шаги «Как это работает»;
 *   сцены:     dl_hero_scene(), dl_stage(), dl_story_phone(), dl_demo_phone().
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ---------- Мелкие части ---------- */

/** Кнопка внутри карточки приложения (рисунок; настоящая кнопка только в блоке «Попробуйте на примере»). */
function dl_ap_btn( $label, $tone = '', $act = '' ) {
    $cls = 'ap-btn' . ( $tone ? ' is-' . $tone : '' );
    if ( '' !== $act ) {
        return '<button type="button" class="' . $cls . '" data-demo-act="' . esc_attr( $act ) . '">' . $label . '</button>';
    }
    return '<span class="' . $cls . '">' . $label . '</span>';
}

/** Число, которое «набегает» от нуля, когда экран появляется на странице (без JS и в спокойном режиме видно сразу). */
function dl_n( $value, $suffix = '' ) {
    return '<span class="num" data-count="' . (int) $value . '">' . number_format( (int) $value, 0, '', "\u{00A0}" ) . '</span>' . $suffix;
}

/** Переключатель. */
function dl_ap_sw( $on = true ) {
    return '<span class="ap-switch' . ( $on ? ' is-on' : '' ) . '"></span>';
}

/** Строка состояния телефона: время слева; сеть, Wi-Fi и батарея справа. */
function dl_ap_status() {
    return '<div class="ap-status"><span class="ap-time">9:41</span><span class="ap-sys">'
        . '<svg class="sy-wifi" viewBox="0 0 16 12" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><path d="M1.1 4.3a10 10 0 0 1 13.8 0M3.6 6.9a6.4 6.4 0 0 1 8.8 0M6.1 9.4a2.8 2.8 0 0 1 3.8 0"/></svg>'
        . '<svg class="sy-sig" viewBox="0 0 16 12" fill="currentColor"><rect x="0" y="8" width="3" height="4" rx=".8"/><rect x="4.3" y="5.4" width="3" height="6.6" rx=".8"/><rect x="8.6" y="2.7" width="3" height="9.3" rx=".8"/><rect x="12.9" y="0" width="3" height="12" rx=".8"/></svg>'
        . '<svg class="sy-bat" viewBox="0 0 26 12" fill="none"><rect x=".6" y=".6" width="22" height="10.8" rx="3.4" stroke="currentColor" stroke-opacity=".55" stroke-width="1.2"/><rect x="2.2" y="2.2" width="14.4" height="7.6" rx="2" fill="currentColor"/><rect x="24" y="3.8" width="1.6" height="4.4" rx=".8" fill="currentColor" fill-opacity=".55"/></svg>'
        . '</span></div>';
}

/**
 * Верхняя панель приложения.
 * $o: title, back (стрелка назад вместо значка), right (bell|dots|share|'' ).
 */
function dl_ap_bar( $o = array() ) {
    $o     = array_merge( array( 'title' => 'Директолог', 'back' => false, 'right' => 'bell' ), $o );
    $left  = $o['back'] ? '<span class="ap-back">' . dl_icon( 'back', 20 ) . '</span>' : '<span class="ap-logo brand-mark">' . dl_icon( 'shield', 14 ) . '</span>';
    $right = '';
    if ( 'bell' === $o['right'] ) {
        $right = '<span class="ap-act ap-bell">' . dl_icon( 'bell', 18 ) . '<i></i></span>';
    } elseif ( $o['right'] ) {
        $right = '<span class="ap-act">' . dl_icon( $o['right'], 18 ) . '</span>';
    }
    return '<div class="ap-bar' . ( $o['back'] ? ' has-back' : '' ) . '">' . $left . '<b>' . $o['title'] . '</b>' . $right . '</div>';
}

/** Нижняя навигация приложения. $on — номер активной вкладки. */
function dl_ap_nav( $on = 0 ) {
    $tabs = array( array( 'feed', 'Лента' ), array( 'layers', 'Кампании' ), array( 'chart', 'Сводка' ), array( 'gear', 'Настройки' ) );
    $h    = '<div class="ap-nav" data-ap-nav>';
    foreach ( $tabs as $i => $t ) {
        $h .= '<span class="ap-nav-i' . ( $i === $on ? ' is-on' : '' ) . '"><i>' . dl_icon( $t[0], 18 ) . '</i>' . $t[1] . '</span>';
    }
    return $h . '</div>';
}

/**
 * Карточка ленты приложения.
 * Ключи: icon, tone (bad|warn|ok|info), title, time, rows [[подпись, значение, bad?]], note, extra, actions [[текст, тон, действие?]], attrs.
 */
function dl_ap_card( $o ) {
    $h  = '<div class="ap-card tone-' . $o['tone'] . '"' . ( ! empty( $o['attrs'] ) ? $o['attrs'] : '' ) . '><div class="ap-card-h"><span class="ap-ic">' . dl_icon( $o['icon'], 16 ) . '</span><b>' . $o['title'] . '</b>';
    $h .= ! empty( $o['time'] ) ? '<small>' . $o['time'] . '</small>' : '';
    $h .= '</div>';
    foreach ( isset( $o['rows'] ) ? $o['rows'] : array() as $r ) {
        $h .= '<p class="ap-kv"><span>' . $r[0] . '</span><b' . ( ! empty( $r[2] ) ? ' class="bad"' : '' ) . '>' . $r[1] . '</b></p>';
    }
    $h .= ! empty( $o['note'] ) ? '<p class="ap-note">' . $o['note'] . '</p>' : '';
    $h .= ! empty( $o['extra'] ) ? $o['extra'] : '';
    if ( ! empty( $o['actions'] ) ) {
        $h .= '<div class="ap-acts">';
        foreach ( $o['actions'] as $a ) {
            $h .= dl_ap_btn( $a[0], isset( $a[1] ) ? $a[1] : '', isset( $a[2] ) ? $a[2] : '' );
        }
        $h .= '</div>';
    }
    return $h . '</div>';
}

/** Рамка телефона. $inner — всё, что внутри экрана (строка состояния, содержимое, навигация). */
function dl_phone( $inner, $class = '', $attrs = '' ) {
    return '<div class="phone' . ( $class ? ' ' . $class : '' ) . '"' . $attrs . '><div class="phone-screen"><span class="phone-notch"></span>' . $inner . '<span class="ap-gesture"></span></div></div>';
}

/* ---------- Экран «Лента» — играет по кругу на первом экране (16 с) ---------- */

/** Строка «кабинетов» и итоги за сегодня — верх ленты. */
function dl_ap_today() {
    ob_start();
    ?>
        <div class="ap-accts"><span class="ap-chip is-on"><i class="ap-dot"></i>Окна — Москва<?= dl_icon( 'chev', 12 ) // phpcs:ignore ?></span><span class="ap-chip">Кофейня</span><span class="ap-chip">Ремонт</span></div>
        <div class="ap-today">
            <div class="ap-today-top"><span>Сегодня</span><i class="ap-live"></i></div>
            <div class="ap-today-row">
                <span><small>Расход</small><b>2&nbsp;480&nbsp;₽</b></span>
                <span><small>Заявок</small><b>6</b></span>
                <span><small>Цена</small><b>413&nbsp;₽</b></span>
            </div>
            <div class="ap-minibars" role="presentation"><i style="--h:30%"></i><i style="--h:44%"></i><i style="--h:36%"></i><i style="--h:58%"></i><i style="--h:50%"></i><i style="--h:68%"></i><i style="--h:60%"></i><i style="--h:80%"></i><i style="--h:72%"></i><i style="--h:90%"></i></div>
        </div>
    <?php
    return ob_get_clean();
}

/** Короткая история событий — низ ленты. */
function dl_ap_hist() {
    ob_start();
    ?>
        <div class="ap-list ap-hist">
            <div class="ap-row"><span class="ap-lead is-ok"><?= dl_icon( 'undo', 16 ) // phpcs:ignore ?></span><span class="ap-txt"><b>Бюджет возвращён</b><small>6&nbsp;000 → 1&nbsp;500&nbsp;₽</small></span><time>Вчера</time></div>
            <div class="ap-row"><span class="ap-lead is-bad"><?= dl_icon( 'globe', 16 ) // phpcs:ignore ?></span><span class="ap-txt"><b>Сайт не открывался</b><small>Реклама остановлена</small></span><time>Пн</time></div>
            <div class="ap-row"><span class="ap-lead is-ok"><?= dl_icon( 'file', 16 ) // phpcs:ignore ?></span><span class="ap-txt"><b>Объявление исправлено</b><small>Окна — Поиск</small></span><time>Пн</time></div>
        </div>
    <?php
    return ob_get_clean();
}



/**
 * Лента: сводка за сегодня, ниже события. Цикл: пауза → баннер «Новая заявка» → карточка «слив» → нажатие «Заблокировать» → «готово» →
 * сводка за вчера. Те же 16 секунд двигают плашки вокруг телефона (CSS, без скрипта). Без анимации видна готовая лента.
 */
function dl_scr_home() {
    ob_start();
    ?>
    <?= dl_ap_status() // phpcs:ignore ?>
    <?= dl_ap_bar() // phpcs:ignore ?>
    <div class="ap-body ap-home">
        <?= dl_ap_today() // phpcs:ignore ?>
        <div class="ap-sec"><span>События</span></div>
        <div class="hf-stack">
            <div class="seq seq-1">
                <div class="ap-card tone-ok hf-lead">
                    <div class="ap-card-h"><span class="ap-ic"><?= dl_icon( 'check', 16 ) // phpcs:ignore ?></span><b>Новая заявка</b><small>10:42</small></div>
                    <p class="ap-kv"><span>Запрос</span><b>купить окна пвх спб</b></p>
                </div>
            </div>
            <div class="seq seq-2">
                <div class="ap-card hf-card">
                    <div class="hf-a">
                        <div class="ap-card-h tone-bad"><span class="ap-ic"><?= dl_icon( 'ban', 16 ) // phpcs:ignore ?></span><b>Найден слив бюджета</b><small>12:41</small></div>
                        <p class="ap-kv"><span>Площадка</span><b>puzzle-games.app</b></p>
                        <p class="ap-kv"><span>За 7 дней</span><b>1&nbsp;840&nbsp;₽</b></p>
                        <p class="ap-kv"><span>Заявок</span><b class="bad">0</b></p>
                        <div class="ap-acts"><?= dl_ap_btn( 'Заблокировать', 'danger' ) . dl_ap_btn( 'Оставить' ) // phpcs:ignore ?></div>
                    </div>
                    <div class="hf-b">
                        <div class="ap-card-h tone-ok"><span class="ap-ic"><?= dl_icon( 'check', 16 ) // phpcs:ignore ?></span><b>Площадка заблокирована</b><small>12:41</small></div>
                        <p class="ap-note">Показы на ней остановлены.</p>
                    </div>
                </div>
            </div>
            <div class="seq seq-4">
                <div class="ap-card tone-info">
                    <div class="ap-card-h"><span class="ap-ic"><?= dl_icon( 'file', 16 ) // phpcs:ignore ?></span><b>Сводка за вчера</b><small>09:00</small></div>
                    <p class="ap-kv"><span>Потратили</span><b>4&nbsp;320&nbsp;₽</b></p>
                    <p class="ap-kv"><span>Заявок</span><b>11</b></p>
                </div>
            </div>
        </div>
        <?= dl_ap_hist() // phpcs:ignore ?>
    </div>
    <?= dl_ap_nav( 0 ) // phpcs:ignore ?>
    <?php
    return ob_get_clean();
}

/* ---------- Четыре главные возможности: полные экраны ---------- */

/** Проверки: отклонённое объявление исправляется из уведомления, проверки сайта, денег, модерации и счётчика. */
function dl_scr_guard() {
    ob_start();
    ?>
    <div class="sc-screen" data-tab="3">
        <?= dl_ap_bar( array( 'title' => 'Проверки', 'back' => true, 'right' => 'dots' ) ) // phpcs:ignore ?>
        <div class="ap-card g-alert">
            <div class="g-a">
                <div class="ap-card-h tone-warn"><span class="ap-ic"><?= dl_icon( 'file', 16 ) // phpcs:ignore ?></span><b>Объявление отклонено</b><small>15:08</small></div>
                <p class="ap-kv"><span>Кампания</span><b>Окна — Поиск</b></p>
                <p class="ap-kv"><span>Причина</span><b>Нет подтверждения</b></p>
                <div class="g-budget is-fix"><span class="g-was">Самые низкие цены</span><span class="g-now">Цены от 9&nbsp;900&nbsp;₽</span></div>
                <div class="ap-acts"><?= dl_ap_btn( 'Исправить', 'primary' ) . dl_ap_btn( 'Позже' ) // phpcs:ignore ?></div>
            </div>
            <div class="g-b">
                <div class="ap-card-h tone-ok"><span class="ap-ic"><?= dl_icon( 'check', 16 ) // phpcs:ignore ?></span><b>Отправлено на модерацию</b><small>15:09</small></div>
                <div class="g-budget is-fix is-ok"><span class="g-was">Самые низкие цены</span><span class="g-now">Цены от 9&nbsp;900&nbsp;₽</span></div>
            </div>
        </div>
        <div class="ap-sec"><span>Проверки</span></div>
        <div class="ap-list g-list">
            <div class="ap-row"><span class="ap-lead is-info"><?= dl_icon( 'sliders', 16 ) // phpcs:ignore ?></span><span class="ap-txt"><b>Бюджет и ставки</b></span><?= dl_ap_sw() // phpcs:ignore ?></div>
            <div class="ap-row g-site">
                <span class="ap-lead is-ok g-site-ic"><?= dl_icon( 'globe', 16 ) // phpcs:ignore ?></span>
                <span class="ap-txt"><b>Сайт</b><small class="g-ok">Открывается · 0,4 с</small><small class="g-bad">Не открывается · остановить?</small></span>
                <?= dl_ap_sw() // phpcs:ignore ?>
            </div>
            <div class="ap-row"><span class="ap-lead is-info"><?= dl_icon( 'wallet', 16 ) // phpcs:ignore ?></span><span class="ap-txt"><b>Баланс счёта</b></span><?= dl_ap_sw() // phpcs:ignore ?></div>
            <div class="ap-row"><span class="ap-lead is-info"><?= dl_icon( 'file', 16 ) // phpcs:ignore ?></span><span class="ap-txt"><b>Модерация объявлений</b></span><?= dl_ap_sw() // phpcs:ignore ?></div>
            <div class="ap-row"><span class="ap-lead is-info"><?= dl_icon( 'pulse', 16 ) // phpcs:ignore ?></span><span class="ap-txt"><b>Заявки и счётчик</b></span><?= dl_ap_sw() // phpcs:ignore ?></div>
        </div>
        <div class="g-more"><div class="ap-sec"><span>Недавно</span></div>
        <div class="ap-list g-hist">
            <div class="ap-row"><span class="ap-lead is-ok"><?= dl_icon( 'globe', 16 ) // phpcs:ignore ?></span><span class="ap-txt"><b>Сайт снова открывается</b><small>Рекламу включили</small></span><time>Пн</time></div>
            <div class="ap-row"><span class="ap-lead is-warn"><?= dl_icon( 'alert', 16 ) // phpcs:ignore ?></span><span class="ap-txt"><b>Ставка выросла вдвое</b><small>Предложено вернуть</small></span><time>Пт</time></div>
        </div></div>
    </div>
    <?php
    return ob_get_clean();
}

/** Аудит кабинета: оценка рекламы и список дыр с суммами. Нажали «Исправить» — дыра закрыта, оценка растёт. */
function dl_scr_audit() {
    ob_start();
    ?>
    <div class="sc-screen" data-tab="2">
        <?= dl_ap_bar( array( 'title' => 'Аудит кабинета', 'back' => true, 'right' => 'share' ) ) // phpcs:ignore ?>
        <div class="au-score">
            <div class="au-ring">
                <svg viewBox="0 0 100 100" role="presentation"><circle class="au-bg" cx="50" cy="50" r="42"/><circle class="au-arc" cx="50" cy="50" r="42" pathLength="100"/></svg>
                <b class="au-n"><span class="t-a"><?= dl_n( 68 ) // phpcs:ignore ?></span><span class="t-b">81</span></b>
            </div>
            <div class="au-side">
                <span class="au-lbl">Оценка рекламы</span>
                <b class="au-state"><span class="t-a">Есть что исправить</span><span class="t-b">Уже лучше</span></b>
                <span class="ap-pill is-bad au-pill"><span class="t-a">4 проблемы</span><span class="t-b">3 проблемы</span></span>
            </div>
        </div>
        <div class="ap-sec"><span>Где утекают деньги, 30 дней</span></div>
        <div class="ap-list au-list">
            <div class="ap-row au-r1"><span class="ap-lead is-bad"><?= dl_icon( 'ban', 16 ) // phpcs:ignore ?></span><span class="ap-txt"><b>Площадки без заявок</b><small>5 площадок в РСЯ</small></span><span class="au-val"><b class="au-a">4&nbsp;120&nbsp;₽</b><b class="au-b"><?= dl_icon( 'check', 14 ) // phpcs:ignore ?>Закрыто</b></span></div>
            <div class="ap-row"><span class="ap-lead is-warn"><?= dl_icon( 'minus', 16 ) // phpcs:ignore ?></span><span class="ap-txt"><b>Мусорные запросы</b><small>37 запросов</small></span><span class="au-val"><b>1&nbsp;380&nbsp;₽</b></span></div>
            <div class="ap-row"><span class="ap-lead is-warn"><?= dl_icon( 'layers', 16 ) // phpcs:ignore ?></span><span class="ap-txt"><b>Пересечения ключей</b><small>12 пар кампаний</small></span><span class="au-val"><b>640&nbsp;₽</b></span></div>
            <div class="ap-row"><span class="ap-lead is-info"><?= dl_icon( 'sliders', 16 ) // phpcs:ignore ?></span><span class="ap-txt"><b>Ошибки в настройках</b><small>Расписание, регион, счётчик</small></span><span class="au-val"><b class="au-cnt">3</b></span></div>
        </div>
        <div class="au-total"><span>Утекает за 30 дней</span><b class="au-tn"><span class="t-a"><?= dl_n( 6140, '&nbsp;₽' ) // phpcs:ignore ?></span><span class="t-b">2&nbsp;020&nbsp;₽</span></b></div>
        <div class="ap-cta au-cta"><?= dl_ap_btn( 'Исправить по порядку', 'primary' ) // phpcs:ignore ?></div>
    </div>
    <?php
    return ob_get_clean();
}

/** Минус-слова свайпом: колода запросов, влево — в минус-слова, вправо — оставить. */
function dl_scr_queries() {
    $card = function ( $cls, $phrase, $pill, $tone, $why, $rel, $clicks, $leads, $cost, $stamp ) {
        return '<div class="q-card ' . $cls . '"><span class="q-stamp is-' . $stamp . '">' . ( 'no' === $stamp ? 'В минус' : 'Оставить' ) . '</span>'
            . '<p class="q-phrase">' . $phrase . '</p>'
            . '<span class="ap-pill is-' . $tone . '">' . $pill . '</span>'
            . '<p class="q-why">' . $why . '</p>'
            . '<p class="q-rel is-' . $tone . '">' . $rel . '</p>'
            . '<div class="q-stats"><span><small>Кликов</small><b>' . $clicks . '</b></span><span><small>Заявок</small><b' . ( '0' === $leads ? ' class="bad"' : '' ) . '>' . $leads . '</b></span><span><small>Расход</small><b>' . $cost . '</b></span></div>'
            . '<p class="q-camp">' . dl_icon( 'layers', 12 ) . 'Окна — Поиск</p></div>';
    };
    ob_start();
    ?>
    <div class="sc-screen" data-tab="1">
        <?= dl_ap_bar( array( 'title' => 'Минус-слова', 'back' => true, 'right' => 'dots' ) ) // phpcs:ignore ?>
        <div class="q-head"><b>Запросы к проверке</b><span class="ap-pill">12</span></div>
        <div class="q-deck">
            <?= $card( 'q-c3', 'окна своими руками', 'Слова «своими руками»', 'bad', 'Ищут, как сделать самому. Заявок нет.', 'Ещё 5 запросов с этими словами', '9', '0', '270&nbsp;₽', 'no' ) // phpcs:ignore ?>
            <?= $card( 'q-c2', 'купить окна пвх спб', 'Целевой запрос', 'ok', 'Приносит заявки, лучше оставить.', 'Заявка здесь обходится в 207&nbsp;₽', '41', '6', '1&nbsp;240&nbsp;₽', 'ok' ) // phpcs:ignore ?>
            <?= $card( 'q-c1', 'окна пвх бесплатно', 'Слово «бесплатно»', 'bad', 'Ищут бесплатный вариант. Заявок нет.', 'Ещё 14 запросов с этим словом', '18', '0', '540&nbsp;₽', 'no' ) // phpcs:ignore ?>
            <div class="q-done"><span class="q-done-ic"><?= dl_icon( 'check', 22 ) // phpcs:ignore ?></span><b>Проверено</b><span class="ap-pill is-ok">2 минус-слова</span></div>
        </div>
        <div class="q-acts"><span class="q-btn q-x"><?= dl_icon( 'x', 18 ) // phpcs:ignore ?>В минус</span><span class="q-btn q-ok"><?= dl_icon( 'check', 18 ) // phpcs:ignore ?>Оставить</span></div>
        <div class="ap-sec"><span>Добавлено в минус</span></div>
        <div class="q-neg"><span class="neg">реферат</span><span class="neg">скачать</span><span class="neg">вакансии</span><span class="neg q-n1">бесплатно</span><span class="neg q-n2">своими руками</span></div>
    </div>
    <?php
    return ob_get_clean();
}

/** Откат правок и красная кнопка: что изменилось за сутки, вернуть одним нажатием; стоп всей рекламы. */
function dl_scr_undo() {
    ob_start();
    ?>
    <div class="sc-screen" data-tab="1">
        <?= dl_ap_bar( array( 'title' => 'Изменения', 'back' => true, 'right' => 'dots' ) ) // phpcs:ignore ?>
        <div class="u-chart" role="presentation">
            <span class="u-cap">Расход по часам</span>
            <div class="u-bars"><i style="--h:22%"></i><i style="--h:26%"></i><i style="--h:20%"></i><i style="--h:30%"></i><i style="--h:24%"></i><i style="--h:28%"></i><i class="is-hot" style="--h:62%"></i><i class="is-hot" style="--h:88%"></i><i class="is-hot" style="--h:100%"></i></div>
        </div>
        <div class="ap-sec"><span>Что изменилось за сутки</span></div>
        <div class="ap-list u-list">
            <div class="ap-row u-hot"><span class="ap-lead is-warn"><?= dl_icon( 'wallet', 16 ) // phpcs:ignore ?></span><span class="ap-txt"><b>Бюджет кампании</b><small class="u-sm-a">1&nbsp;500 → 6&nbsp;000&nbsp;₽</small><small class="u-sm-b">Снова 1&nbsp;500&nbsp;₽</small></span><span class="u-act"><span class="u-a"><?= dl_ap_btn( 'Вернуть', 'primary' ) // phpcs:ignore ?></span><span class="u-b"><?= dl_icon( 'check', 14 ) // phpcs:ignore ?>Готово</span></span></div>
            <div class="ap-row"><span class="ap-lead is-warn"><?= dl_icon( 'sliders', 16 ) // phpcs:ignore ?></span><span class="ap-txt"><b>Ставка</b><small>38 → 95&nbsp;₽</small></span><span class="u-act"><?= dl_ap_btn( 'Вернуть' ) // phpcs:ignore ?></span></div>
            <div class="ap-row"><span class="ap-lead is-info"><?= dl_icon( 'power', 16 ) // phpcs:ignore ?></span><span class="ap-txt"><b>Кампания на паузе</b><small>Кофейня · 09:30</small></span><span class="u-act"><?= dl_ap_btn( 'Вернуть' ) // phpcs:ignore ?></span></div>
            <div class="ap-row"><span class="ap-lead is-info"><?= dl_icon( 'ban', 16 ) // phpcs:ignore ?></span><span class="ap-txt"><b>Блокировка площадки</b><small>puzzle-games.app</small></span><span class="u-act"><?= dl_ap_btn( 'Вернуть' ) // phpcs:ignore ?></span></div>
            <div class="ap-row"><span class="ap-lead is-info"><?= dl_icon( 'minus', 16 ) // phpcs:ignore ?></span><span class="ap-txt"><b>Минус-слово</b><small>«бесплатно» · 08:15</small></span><span class="u-act"><?= dl_ap_btn( 'Вернуть' ) // phpcs:ignore ?></span></div>
        </div>
        <div class="ap-cta u-cta"><span class="u-stop"><?= dl_icon( 'power', 18 ) // phpcs:ignore ?>Остановить всю рекламу</span></div>
        <div class="p-scrim u-scrim"></div>
        <div class="p-sheet u-sheet">
            <span class="p-grab"></span>
            <div class="ap-card-h tone-bad"><span class="ap-ic"><?= dl_icon( 'power', 16 ) // phpcs:ignore ?></span><b>Реклама остановлена</b></div>
            <p class="ap-note ap-note-first">На паузе 4 кампании. Кнопка ниже запустит те, что работали раньше.</p>
            <div class="ap-acts"><?= dl_ap_btn( 'Включить как было', 'primary' ) . dl_ap_btn( 'Закрыть' ) // phpcs:ignore ?></div>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

/** Экран по ключу возможности: f1 аудит, f2 минус-слова, f3 откат и красная кнопка, f4 сторож. */
function dl_screen( $key ) {
    $map = array(
        'f1' => 'dl_scr_audit',
        'f2' => 'dl_scr_queries',
        'f3' => 'dl_scr_undo',
        'f4' => 'dl_scr_guard',
    );
    return isset( $map[ $key ] ) ? call_user_func( $map[ $key ] ) : '';
}

/* ---------- Экран блокировки: «после» в сравнении ---------- */


/* ---------- Картинки шагов «Как это работает» ---------- */

/** Картинка шага (1 — вход, 2 — аудит, 3 — решение). */
function dl_mock_step( $n ) {
    echo '<div class="mock">';
    if ( 1 === (int) $n ) {
        ?>
        <div class="ap-card tone-info">
            <div class="ap-card-h"><span class="ap-ic"><?= dl_icon( 'shield', 16 ) // phpcs:ignore ?></span><b>Директолог</b></div>
            <p class="ap-kv"><span>Окна — Москва</span><b class="ok"><?= dl_icon( 'check', 14 ) // phpcs:ignore ?></b></p>
            <p class="ap-kv"><span>Кофейня</span><b>&rsaquo;</b></p>
            <div class="ap-acts"><span class="ap-btn is-ya"><i>Я</i>Войти через Яндекс</span></div>
        </div>
        <?php
    } elseif ( 2 === (int) $n ) {
        echo dl_ap_card( // phpcs:ignore
            array(
                'icon'  => 'ban',
                'tone'  => 'bad',
                'title' => 'Аудит кабинета',
                'time'  => '30 дней',
                'rows'  => array(
                    array( 'Площадки без заявок', '4&nbsp;120&nbsp;₽', true ),
                    array( 'Мусорные запросы', '1&nbsp;380&nbsp;₽' ),
                    array( 'Уходит всего', '6&nbsp;140&nbsp;₽', true ),
                ),
            )
        );
    } else {
        echo dl_ap_card( // phpcs:ignore
            array(
                'icon'    => 'minus',
                'tone'    => 'warn',
                'title'   => 'окна пвх бесплатно',
                'rows'    => array(
                    array( 'Заявок', '0', true ),
                    array( 'Расход', '540&nbsp;₽' ),
                ),
                'actions' => array( array( 'В минус', 'danger' ), array( 'Оставить' ) ),
            )
        );
    }
    echo '</div>';
}

/* ---------- Карточки для сетки «А ещё приложение умеет» ---------- */

/** Картинка карточки возможности (f5…f10). */
function dl_mock_card( $key ) {
    echo '<div class="mock">';
    switch ( $key ) {
        case 'f5': // Заявка с запросом
            ?>
            <div class="ap-card tone-ok">
                <div class="ap-card-h"><span class="ap-ic"><?= dl_icon( 'check', 16 ) // phpcs:ignore ?></span><b>Новая заявка</b><small>10:42</small></div>
                <p class="lead-q"><?= dl_icon( 'search', 14 ) // phpcs:ignore ?>купить окна пвх спб</p>
                <p class="ap-kv"><span>Кампания</span><b>Окна — Поиск</b></p>
                <p class="ap-kv"><span>Цена заявки</span><b><?= dl_n( 312, '&nbsp;₽' ) // phpcs:ignore ?></b></p>
                <div class="ap-acts"><?= dl_ap_btn( 'Целевая', 'ok' ) . dl_ap_btn( 'Спам', 'danger' ) // phpcs:ignore ?></div>
            </div>
            <?php
            break;
        case 'f6': // Цена заявки и причина
            echo dl_ap_card( // phpcs:ignore
                array(
                    'icon'    => 'trend',
                    'tone'    => 'warn',
                    'title'   => 'Заявка подорожала на 38%',
                    'time'    => '10:20',
                    'rows'    => array(
                        array( 'Кампания', 'Окна — РСЯ' ),
                        array( 'Была → стала', '312 → 431&nbsp;₽', true ),
                    ),
                    'extra'   => '<svg class="ap-line" viewBox="0 0 220 56" role="presentation"><line class="ln-ref" x1="0" y1="34" x2="220" y2="34"/><polyline class="ln-a" points="0,38 22,36 44,40 66,35 88,37 110,33 132,30 154,24 176,18 198,12 220,8"/><circle class="ln-dot" cx="220" cy="8" r="3.5"/></svg>',
                    'actions' => array( array( 'Показать причину', 'primary' ) ),
                )
            );
            break;
        case 'f7': // Свои правила
            ?>
            <div class="ap-card tone-info">
                <div class="ap-card-h"><span class="ap-ic"><?= dl_icon( 'sliders', 16 ) // phpcs:ignore ?></span><b>Правило</b><span class="ap-switch is-on"></span></div>
                <p class="ap-kv"><span>Если расход</span><b>больше 1&nbsp;000&nbsp;₽</b></p>
                <p class="ap-kv"><span>и заявок</span><b>нет</b></p>
                <p class="ap-kv"><span>Тогда</span><b>остановить кампанию</b></p>
                <div class="rule-mode"><span class="is-on">Спросить меня</span><span>Сделать сам</span></div>
            </div>
            <?php
            break;
        case 'f8': // Необычный расход: сегодняшняя линия выходит из коридора «как обычно»
            echo dl_ap_card( // phpcs:ignore
                array(
                    'icon'    => 'gauge',
                    'tone'    => 'warn',
                    'title'   => 'Расход выше обычного',
                    'time'    => '14:05',
                    'rows'    => array(
                        array( 'Сегодня к 14:00', dl_n( 3900, '&nbsp;₽' ), true ),
                        array( 'Обычно', '≈&nbsp;1&nbsp;200&nbsp;₽' ),
                    ),
                    'extra'   => '<svg class="ap-line" viewBox="0 0 220 56" role="presentation"><rect class="ln-band" x="0" y="26" width="220" height="18" rx="5"/><polyline class="ln-a" points="0,37 22,35 44,38 66,34 88,36 110,33 132,29 154,19 176,11 198,6 220,3"/><circle class="ln-dot" cx="220" cy="3" r="3.5"/></svg>',
                    'actions' => array( array( 'Показать кампанию', 'primary' ) ),
                )
            );
            break;
        case 'f9': // Клиенты и отчёты
            ?>
            <div class="acc-list">
                <p class="acc-row"><i>ОК</i><span><b>Окна — Москва</b><small>Всё в порядке</small></span><u class="st-ok"></u></p>
                <p class="acc-row"><i>КФ</i><span><b>Кофейня</b><small>Сайт не открывается</small></span><u class="st-bad"></u></p>
                <p class="acc-row"><i>РМ</i><span><b>Ремонт квартир</b><small>Денег на 2 дня</small></span><u class="st-warn"></u></p>
            </div>
            <p class="doc-send"><?= dl_icon( 'share', 12 ) // phpcs:ignore ?>Отправить отчёт клиенту</p>
            <?php
            break;
        case 'f10': // Утренняя сводка
            echo dl_ap_card( // phpcs:ignore
                array(
                    'icon'    => 'file',
                    'tone'    => 'info',
                    'title'   => 'Сводка за вчера',
                    'time'    => '09:00',
                    'rows'    => array(
                        array( 'Потратили', dl_n( 4320, '&nbsp;₽' ) ),
                        array( 'Заявок', dl_n( 11 ) ),
                        array( 'Цена заявки', '≈&nbsp;' . dl_n( 393, '&nbsp;₽' ) ),
                    ),
                    'note'    => 'Что сделать: заблокировать 2 площадки.',
                    'actions' => array( array( 'Заблокировать обе', 'danger' ) ),
                )
            );
            break;
    }
    echo '</div>';
}

/* ---------- «До»: кабинет рекламы в окне браузера ---------- */

/**
 * Сцена первого экрана: слева окно рекламного кабинета, по которому проходит зелёная «проверка» и отмечает красным строки без заявок,
 * в центре телефон с рабочей кнопкой, справа счётчик утечки и карточка с заявкой. Ход проверки рисует theme.js (initScan).
 * Всё в cqw от ширины сцены, поэтому масштабируется целиком; на узком экране окно и карточки прячутся, остаётся телефон и счётчик.
 */

/**
 * Глянцевые «предметы» на CSS (как объёмные картинки у Яндекс Пэй): монета с рублём, плитка с логотипом, стопка карточек.
 * Размер задаёт font-size у родителя (всё в em).
 */
function dl_obj( $kind, $class = '' ) {
    $c = $class ? ' ' . $class : '';
    if ( 'coin' === $kind ) {
        return '<i class="obj obj-coin' . $c . '" aria-hidden="true"></i>';
    }
    if ( 'tile' === $kind ) {
        return '<i class="obj obj-tile' . $c . '" aria-hidden="true"><b></b><span>' . dl_icon( 'shield', 40 ) . '</span></i>';
    }
    return '<i class="obj obj-cards' . $c . '" aria-hidden="true"><b></b><b></b><b></b></i>';
}

function dl_hero_scene( $demo = true ) {
    $rows = array(
        array( 'Окна — Москва', '1&nbsp;204', '38', '15&nbsp;240', '' ),
        array( 'Окна — РСЯ', '3&nbsp;880', '0', '4&nbsp;120', 'a' ),
        array( 'Ремонт квартир', '842', '21', '11&nbsp;300', '' ),
        array( 'Бренд', '611', '18', '2&nbsp;980', '' ),
        array( 'Конкуренты', '198', '0', '2&nbsp;020', 'b' ),
        array( 'Кофейня — РСЯ', '905', '14', '6&nbsp;070', '' ),
    );
    ob_start();
    ?>
    <div class="scene" data-stage data-scan>
        <div class="scene-glow" aria-hidden="true"></div>
        <div class="scene-win" aria-hidden="true">
            <div class="cab scan">
                <div class="cab-chrome"><i></i><i></i><i></i><span class="cab-url"><?= dl_icon( 'lock', 10 ) // phpcs:ignore ?>рекламный кабинет</span></div>
                <div class="cab-app">
                    <div class="cab-side"><i class="is-on"></i><i></i><i></i><i></i><i></i></div>
                    <div class="cab-main">
                        <div class="cab-top"><span class="is-on">Кампании</span><span>Группы</span><span>Объявления</span><span>Площадки</span></div>
                        <div class="scan-box">
                            <table class="cab-table">
                                <thead><tr><th>Кампания</th><th>Клики</th><th>Заявки</th><th>Расход, ₽</th></tr></thead>
                                <tbody>
                                <?php foreach ( $rows as $r ) : ?>
                                    <tr<?= $r[4] ? ' class="is-bad" data-flag="' . esc_attr( $r[4] ) . '"' : '' // phpcs:ignore ?>><td><?= $r[0] // phpcs:ignore ?><?= $r[4] ? '<em class="scan-tag">без заявок</em>' : '' // phpcs:ignore ?></td><td><?= $r[1] // phpcs:ignore ?></td><td><?= $r[2] // phpcs:ignore ?></td><td><?= $r[3] // phpcs:ignore ?></td></tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                            <i class="scan-line"></i>
                        </div>
                        <div class="scan-total"><span>Уходит без заявок за 30 дней</span><b data-scan-total>6&nbsp;140&nbsp;₽</b></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="scene-obj" aria-hidden="true"><?= dl_obj( 'tile' ) // phpcs:ignore ?></div>
        <div class="scene-phone">
            <?= $demo ? dl_demo_phone() : dl_phone( dl_scr_home() ) // phpcs:ignore ?>
        </div>
        <div class="scene-side">
<?php if ( $demo ) : ?>
            <div class="dm-meter" data-text-leak="<?= esc_attr( dl_t_raw( 'demo_leak' ) ) ?>" data-text-stopped="<?= esc_attr( dl_t_raw( 'demo_stopped' ) ) ?>">
                <p class="dm-label"><span class="dm-dot" aria-hidden="true"></span><span data-dm-state><?= dl_t( 'demo_leak' ) ?></span></p>
                <p class="dm-num"><b data-dm-leak>1&nbsp;612</b><span>&nbsp;₽</span></p>
                <div class="dm-prog" aria-hidden="true"><span data-dm-seg></span><span data-dm-seg></span><span data-dm-seg></span></div>
                <span class="screen-reader-text" data-dm-count>0</span>
            </div>
            <button type="button" class="btn btn-light btn-md dm-again" data-dm-again hidden><?= dl_t( 'demo_again' ) ?></button>
<?php endif; ?>
            <div class="scene-note" aria-hidden="true">
                <span class="fd-ic"><?= dl_icon( 'check', 18 ) // phpcs:ignore ?></span>
                <span class="fd-t"><b>Новая заявка</b><small>«купить окна пвх спб»</small></span>
            </div>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

/* ---------- Сцены ---------- */

/** Телефон на сцене (страница установки и запасной вариант первого экрана без интерактивного примера). */
function dl_stage() {
    return '<div class="stage stage-plain" data-stage aria-hidden="true">' . dl_phone( dl_scr_home() ) . '</div>';
}

/**
 * Закреплённый телефон истории «Возможности»: экраны главных возможностей сменяют друг друга, пока человек листает.
 * $keys — ключи (f1…f4). Смену экранов и «оживление» делает theme.js (initStory); без скрипта виден первый экран.
 */
function dl_story_phone( $keys ) {
    ob_start();
    ?>
    <div class="st-phone" aria-hidden="true">
        <div class="st-glow"></div>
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

/**
 * Блок «Попробуйте на примере»: телефон с тремя уведомлениями, у которых работают кнопки.
 * Нажатие убирает верхнюю карточку, следующая выходит вперёд (образец 21st.dev: Notification Stack). Логика — в theme.js (initDemo).
 */
function dl_demo_phone() {
    $cards = array(
        array(
            'icon'    => 'ban',
            'tone'    => 'bad',
            'title'   => 'Найден слив бюджета',
            'time'    => '12:41',
            'rows'    => array( array( 'Площадка', 'puzzle-games.app' ), array( 'За 7 дней', '1&nbsp;840&nbsp;₽' ), array( 'Заявок', '0', true ) ),
            'actions' => array( array( 'Заблокировать', 'danger', 'ok' ), array( 'Оставить', '', 'skip' ) ),
            'attrs'   => ' data-demo-card data-leak data-ok="Площадка заблокирована" data-skip="Оставлено без изменений" role="group" aria-label="Найден слив бюджета"',
        ),
        array(
            'icon'    => 'alert',
            'tone'    => 'warn',
            'title'   => 'Резкая смена бюджета',
            'time'    => '15:08',
            'rows'    => array( array( 'Кампания', 'Окна — Москва' ), array( 'Бюджет', '1&nbsp;500 → 6&nbsp;000&nbsp;₽' ) ),
            'note'    => 'Автостратегия может заново пройти обучение.',
            'actions' => array( array( 'Вернуть 1&nbsp;500&nbsp;₽', 'primary', 'ok' ), array( 'Оставить', '', 'skip' ) ),
            'attrs'   => ' data-demo-card data-ok="Бюджет возвращён" data-skip="Оставлено без изменений" role="group" aria-label="Резкая смена бюджета"',
        ),
        array(
            'icon'    => 'trend',
            'tone'    => 'warn',
            'title'   => 'Цена заявки выросла на 38%',
            'time'    => '10:20',
            'rows'    => array( array( 'Была', '312&nbsp;₽' ), array( 'Стала', '431&nbsp;₽', true ) ),
            'extra'   => '<svg class="ap-line" viewBox="0 0 220 56" role="presentation"><line class="ln-ref" x1="0" y1="34" x2="220" y2="34"/><polyline class="ln-a" points="0,38 22,36 44,40 66,35 88,37 110,33 132,30 154,24 176,18 198,12 220,8"/><circle class="ln-dot" cx="220" cy="8" r="3.5"/></svg>',
            'actions' => array( array( 'Показать причину', 'primary', 'ok' ), array( 'Оставить', '', 'skip' ) ),
            'attrs'   => ' data-demo-card data-ok="Причина: кампания «Окна — РСЯ»" data-skip="Оставлено без изменений" role="group" aria-label="Цена заявки выросла на 38%"',
        ),
    );
    $inner  = dl_ap_status() . dl_ap_bar();
    $inner .= '<div class="ap-body ap-home dm-area">' . dl_ap_today() . '<div class="ap-sec"><span>Требуют решения</span></div><div class="dm-slot"><div class="dm-stack" data-dm-stack>';
    foreach ( $cards as $card ) {
        $inner .= dl_ap_card( $card );
    }
    $inner .= '</div><div class="dm-done" data-dm-done hidden><span class="dm-done-ic">' . dl_icon( 'check', 22 ) . '</span><b>' . dl_t( 'demo_done_t' ) . '</b><p>' . dl_t( 'demo_done' ) . '</p></div></div>' . dl_ap_hist();
    $inner .= '<div class="dm-toast" data-dm-toast role="status" aria-live="polite"></div></div>' . dl_ap_nav( 0 );
    return dl_phone( $inner, 'dm-phone', ' data-dm-phone' );
}
