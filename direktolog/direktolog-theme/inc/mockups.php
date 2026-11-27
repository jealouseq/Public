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
 *   экраны:    dl_scr_home() (лента, играет по кругу на первом экране), dl_scr_leak/guard/price/digest() (четыре главные
 *              возможности), dl_scr_lock() (экран блокировки: «после» в сравнении);
 *   карточки:  dl_mock_card('f1'…'f12') — для сетки «Дополнительно»; dl_mock_cabinet() — «до» в сравнении;
 *   сцены:     dl_stage(), dl_story_phone(), dl_demo_phone().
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

/** Круглый значок площадки: первая буква на цветном фоне. */
function dl_ap_av( $letter, $tone = '' ) {
    return '<span class="ap-av' . ( $tone ? ' is-' . $tone : '' ) . '">' . $letter . '</span>';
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

/** Карточка «слив найден» (сетка «Дополнительно» и страницы). */
function dl_ap_leak_card( $count = true ) {
    return dl_ap_card(
        array(
            'icon'    => 'ban',
            'tone'    => 'bad',
            'title'   => 'Найден слив бюджета',
            'time'    => '12:41',
            'rows'    => array(
                array( 'Площадка', 'puzzle-games.app' ),
                array( 'За 7 дней', $count ? dl_n( 1840, '&nbsp;₽' ) : '1&nbsp;840&nbsp;₽' ),
                array( 'Заявок', '0', true ),
            ),
            'actions' => array( array( 'Заблокировать', 'danger' ), array( 'Оставить', '' ) ),
        )
    );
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
            <div class="ap-row"><span class="ap-lead is-ok"><?= dl_icon( 'wallet', 16 ) // phpcs:ignore ?></span><span class="ap-txt"><b>Баланс пополнен</b><small>Хватит на 9 дней</small></span><time>Вчера</time></div>
            <div class="ap-row"><span class="ap-lead is-bad"><?= dl_icon( 'globe', 16 ) // phpcs:ignore ?></span><span class="ap-txt"><b>Сайт не открывался</b><small>Реклама остановлена</small></span><time>Пн</time></div>
            <div class="ap-row"><span class="ap-lead is-warn"><?= dl_icon( 'alert', 16 ) // phpcs:ignore ?></span><span class="ap-txt"><b>Объявление отклонено</b><small>Окна — РСЯ</small></span><time>Пн</time></div>
        </div>
    <?php
    return ob_get_clean();
}



/**
 * Лента: сводка за сегодня, ниже события. Цикл: пауза → push → карточка «слив» → нажатие «Заблокировать» → «готово» →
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
    <div class="ap-push" role="presentation">
        <i class="brand-mark"><?= dl_icon( 'shield', 14 ) // phpcs:ignore ?></i>
        <span><small>Директолог · сейчас</small><b>Найден слив: 1&nbsp;840&nbsp;₽ за 7 дней без заявок</b></span>
    </div>
    <?php
    return ob_get_clean();
}

/* ---------- Четыре главные возможности: полные экраны ---------- */

/** Антислив: площадки, которые тратят деньги без заявок; блокировка одним нажатием. */
function dl_scr_leak() {
    ob_start();
    ?>
    <div class="sc-screen" data-tab="1">
        <?= dl_ap_bar( array( 'title' => 'Антислив', 'back' => true, 'right' => 'dots' ) ) // phpcs:ignore ?>
        <div class="ap-seg"><span class="is-on">Площадки</span><span>Запросы</span><span>Клики</span></div>
        <div class="ap-sum">
            <span class="ap-sum-l">Без заявок за 7 дней</span>
            <b class="ap-sum-n"><span class="t-a"><?= dl_n( 4120, '&nbsp;₽' ) // phpcs:ignore ?></span><span class="t-b">2&nbsp;280&nbsp;₽</span></b>
        </div>
        <div class="ap-list s1-list">
            <div class="ap-row s1-hot">
                <div class="ap-row-main">
                    <?= dl_ap_av( 'P', 'bad' ) // phpcs:ignore ?>
                    <span class="ap-txt"><b>puzzle-games.app</b><small>312 кликов · 0 заявок</small></span>
                    <span class="ap-val bad">1&nbsp;840&nbsp;₽</span>
                </div>
                <div class="ap-track"><i style="--v:100%"></i></div>
                <div class="s1-sw">
                    <div class="s1-a ap-acts"><?= dl_ap_btn( 'Заблокировать', 'danger' ) . dl_ap_btn( 'Оставить' ) // phpcs:ignore ?></div>
                    <div class="s1-b"><?= dl_icon( 'check', 16 ) // phpcs:ignore ?>Заблокирована</div>
                </div>
            </div>
            <div class="ap-row"><div class="ap-row-main"><?= dl_ap_av( 'G', 'warn' ) // phpcs:ignore ?><span class="ap-txt"><b>game-zone.top</b><small>204 клика · 0 заявок</small></span><span class="ap-val bad">1&nbsp;120&nbsp;₽</span></div><div class="ap-track"><i style="--v:61%"></i></div></div>
            <div class="ap-row"><div class="ap-row-main"><?= dl_ap_av( 'N', 'warn' ) // phpcs:ignore ?><span class="ap-txt"><b>news-click.net</b><small>131 клик · 0 заявок</small></span><span class="ap-val bad">780&nbsp;₽</span></div><div class="ap-track"><i style="--v:42%"></i></div></div>
            <div class="ap-row"><div class="ap-row-main"><?= dl_ap_av( 'R', 'warn' ) // phpcs:ignore ?><span class="ap-txt"><b>recipes-hub.ru</b><small>57 кликов · 0 заявок</small></span><span class="ap-val bad">380&nbsp;₽</span></div><div class="ap-track"><i style="--v:21%"></i></div></div>
            <div class="ap-row"><div class="ap-row-main"><?= dl_ap_av( 'К', 'ok' ) // phpcs:ignore ?><span class="ap-txt"><b>kupi-okna.ru</b><small>41 клик · 3 заявки</small></span><span class="ap-val">210&nbsp;₽</span></div><div class="ap-track"><i style="--v:11%"></i></div></div>
        </div>
        <div class="ap-toast s1-toast"><?= dl_icon( 'check', 16 ) // phpcs:ignore ?>Площадка заблокирована</div>
    </div>
    <?php
    return ob_get_clean();
}

/** Защита от ошибок: резкая смена бюджета и проверка сайта. */
function dl_scr_guard() {
    ob_start();
    ?>
    <div class="sc-screen" data-tab="3">
        <?= dl_ap_bar( array( 'title' => 'Защита', 'back' => true, 'right' => 'dots' ) ) // phpcs:ignore ?>
        <div class="ap-card g-alert">
            <div class="g-a">
                <div class="ap-card-h tone-warn"><span class="ap-ic"><?= dl_icon( 'alert', 16 ) // phpcs:ignore ?></span><b>Резкая смена бюджета</b><small>15:08</small></div>
                <p class="ap-kv"><span>Кампания</span><b>Окна — Москва</b></p>
                <div class="g-budget"><span class="g-was">1&nbsp;500&nbsp;₽</span><?= dl_icon( 'arrow', 16 ) // phpcs:ignore ?><span class="g-now">6&nbsp;000&nbsp;₽</span></div>
                <p class="ap-note">Автостратегия может заново пройти обучение.</p>
                <div class="ap-acts"><?= dl_ap_btn( 'Вернуть 1&nbsp;500&nbsp;₽', 'primary' ) . dl_ap_btn( 'Оставить' ) // phpcs:ignore ?></div>
            </div>
            <div class="g-b">
                <div class="ap-card-h tone-ok"><span class="ap-ic"><?= dl_icon( 'check', 16 ) // phpcs:ignore ?></span><b>Бюджет возвращён</b><small>15:09</small></div>
                <div class="g-budget is-ok"><span class="g-was">6&nbsp;000&nbsp;₽</span><?= dl_icon( 'arrow', 16 ) // phpcs:ignore ?><span class="g-now">1&nbsp;500&nbsp;₽</span></div>
            </div>
        </div>
        <div class="ap-sec"><span>Проверки</span></div>
        <div class="ap-list g-list">
            <div class="ap-row"><span class="ap-lead is-info"><?= dl_icon( 'sliders', 16 ) // phpcs:ignore ?></span><span class="ap-txt"><b>Бюджет и ставки</b></span><?= dl_ap_sw() // phpcs:ignore ?></div>
            <div class="ap-row g-site">
                <span class="ap-lead is-ok g-site-ic"><?= dl_icon( 'globe', 16 ) // phpcs:ignore ?></span>
                <span class="ap-txt"><b>Сайт</b><small class="g-ok">Открывается · 0,4 с</small><small class="g-bad">Реклама остановлена</small></span>
                <?= dl_ap_sw() // phpcs:ignore ?>
            </div>
            <div class="ap-row"><span class="ap-lead is-info"><?= dl_icon( 'wallet', 16 ) // phpcs:ignore ?></span><span class="ap-txt"><b>Баланс счёта</b></span><?= dl_ap_sw() // phpcs:ignore ?></div>
            <div class="ap-row"><span class="ap-lead is-info"><?= dl_icon( 'file', 16 ) // phpcs:ignore ?></span><span class="ap-txt"><b>Модерация объявлений</b></span><?= dl_ap_sw() // phpcs:ignore ?></div>
            <div class="ap-row"><span class="ap-lead is-info"><?= dl_icon( 'gauge', 16 ) // phpcs:ignore ?></span><span class="ap-txt"><b>Темп расхода</b></span><?= dl_ap_sw() // phpcs:ignore ?></div>
        </div>
        <div class="g-more"><div class="ap-sec"><span>Недавно</span></div>
        <div class="ap-list g-hist">
            <div class="ap-row"><span class="ap-lead is-ok"><?= dl_icon( 'globe', 16 ) // phpcs:ignore ?></span><span class="ap-txt"><b>Сайт снова открывается</b><small>Реклама запущена</small></span><time>Пн</time></div>
            <div class="ap-row"><span class="ap-lead is-warn"><?= dl_icon( 'alert', 16 ) // phpcs:ignore ?></span><span class="ap-txt"><b>Ставка выросла вдвое</b><small>Предложено вернуть</small></span><time>Пт</time></div>
        </div></div>
    </div>
    <?php
    return ob_get_clean();
}

/** Контроль цены заявки: цена, график, кампания-виновник. */
function dl_scr_price() {
    ob_start();
    ?>
    <div class="sc-screen" data-tab="2">
        <?= dl_ap_bar( array( 'title' => 'Цена заявки', 'back' => true, 'right' => 'dots' ) ) // phpcs:ignore ?>
        <div class="p-head">
            <span class="p-n"><?= dl_n( 431, '&nbsp;₽' ) // phpcs:ignore ?></span>
            <span class="ap-pill is-bad p-delta"><?= dl_icon( 'trend', 12 ) // phpcs:ignore ?>+38%</span>
        </div>
        <div class="p-chart">
            <svg viewBox="0 0 260 96" preserveAspectRatio="none" role="presentation">
                <defs><linearGradient id="pgrad" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#ff7a7a" stop-opacity=".38"/><stop offset="1" stop-color="#ff7a7a" stop-opacity="0"/></linearGradient></defs>
                <line class="p-ref" x1="0" y1="58" x2="260" y2="58"/>
                <path class="p-area" d="M0 66 L26 62 L52 68 L78 60 L104 63 L130 56 L156 50 L182 38 L208 26 L234 14 L260 8 V96 H0 Z"/>
                <polyline class="p-line" points="0,66 26,62 52,68 78,60 104,63 130,56 156,50 182,38 208,26 234,14 260,8"/>
                </svg>
            <i class="p-dot"></i>
        </div>
        <div class="ap-sec"><span>Кампании</span></div>
        <div class="ap-list p-list">
            <div class="ap-row p-hot"><div class="ap-row-main"><span class="ap-lead is-bad"><?= dl_icon( 'trend', 16 ) // phpcs:ignore ?></span><span class="ap-txt"><b>Окна — РСЯ</b></span><span class="ap-val bad">612&nbsp;₽</span></div><div class="ap-track"><i style="--v:100%"></i></div></div>
            <div class="ap-row"><div class="ap-row-main"><span class="ap-lead is-info"><?= dl_icon( 'layers', 16 ) // phpcs:ignore ?></span><span class="ap-txt"><b>Окна — Поиск</b></span><span class="ap-val">298&nbsp;₽</span></div><div class="ap-track"><i style="--v:49%"></i></div></div>
            <div class="ap-row"><div class="ap-row-main"><span class="ap-lead is-info"><?= dl_icon( 'layers', 16 ) // phpcs:ignore ?></span><span class="ap-txt"><b>Ретаргетинг</b></span><span class="ap-val">331&nbsp;₽</span></div><div class="ap-track"><i style="--v:54%"></i></div></div>
            <div class="ap-row"><div class="ap-row-main"><span class="ap-lead is-info"><?= dl_icon( 'layers', 16 ) // phpcs:ignore ?></span><span class="ap-txt"><b>Сайт — Поиск</b></span><span class="ap-val">342&nbsp;₽</span></div><div class="ap-track"><i style="--v:56%"></i></div></div>
        </div>
        <div class="ap-cta"><?= dl_ap_btn( 'Показать причину', 'primary' ) // phpcs:ignore ?></div>
        <div class="p-scrim"></div>
        <div class="p-sheet">
            <span class="p-grab"></span>
            <div class="ap-card-h tone-bad"><span class="ap-ic"><?= dl_icon( 'ban', 16 ) // phpcs:ignore ?></span><b>Причина найдена</b></div>
            <p class="ap-note ap-note-first">В кампании «Окна — РСЯ» три площадки тратят деньги без заявок.</p>
            <div class="ap-acts"><?= dl_ap_btn( 'Заблокировать', 'danger' ) . dl_ap_btn( 'Позже' ) // phpcs:ignore ?></div>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

/** Сводка за день: итоги вчера, что просело, действие. */
function dl_scr_digest() {
    ob_start();
    ?>
    <div class="sc-screen" data-tab="2">
        <?= dl_ap_bar( array( 'title' => 'Сводка за вчера', 'back' => true, 'right' => 'share' ) ) // phpcs:ignore ?>
        <div class="ap-kpis">
            <span><small>Потратили</small><b><?= dl_n( 4320, '&nbsp;₽' ) // phpcs:ignore ?></b></span>
            <span><small>Заявок</small><b><?= dl_n( 11 ) // phpcs:ignore ?></b></span>
            <span><small>Цена заявки</small><b><?= dl_n( 393, '&nbsp;₽' ) // phpcs:ignore ?></b></span>
        </div>
        <div class="d-chart" role="presentation"><i style="--h:42%"></i><i style="--h:58%"></i><i style="--h:50%"></i><i style="--h:72%"></i><i style="--h:64%"></i><i style="--h:48%"></i><i class="is-last" style="--h:86%"></i></div>
        <div class="ap-sec"><span>Что просело</span></div>
        <div class="ap-list d-list">
            <div class="ap-row d-r1"><span class="ap-lead is-bad"><?= dl_icon( 'ban', 16 ) // phpcs:ignore ?></span><span class="ap-txt"><b>puzzle-games.app</b><small class="d-sm-a">780&nbsp;₽ без заявок</small><small class="d-sm-b">Заблокирована</small></span><i class="d-state"></i></div>
            <div class="ap-row d-r2"><span class="ap-lead is-bad"><?= dl_icon( 'ban', 16 ) // phpcs:ignore ?></span><span class="ap-txt"><b>game-zone.top</b><small class="d-sm-a">370&nbsp;₽ без заявок</small><small class="d-sm-b">Заблокирована</small></span><i class="d-state"></i></div>
        </div>
        <div class="ap-sec"><span>Что сделать</span></div>
        <div class="ap-list d-todo">
            <div class="ap-row"><span class="ap-lead is-info"><?= dl_icon( 'minus', 16 ) // phpcs:ignore ?></span><span class="ap-txt"><b>Добавить 6 минус-слов</b></span><span class="ap-chev"><?= dl_icon( 'chevr', 16 ) // phpcs:ignore ?></span></div>
            <div class="ap-row"><span class="ap-lead is-info"><?= dl_icon( 'file', 16 ) // phpcs:ignore ?></span><span class="ap-txt"><b>Проверить объявление</b></span><span class="ap-chev"><?= dl_icon( 'chevr', 16 ) // phpcs:ignore ?></span></div>
        </div>
        <div class="ap-cta d-cta"><span class="d-btn-a"><?= dl_ap_btn( 'Заблокировать обе', 'danger' ) // phpcs:ignore ?></span><span class="d-btn-b"><?= dl_ap_btn( 'Готово', 'ok' ) // phpcs:ignore ?></span></div>
    </div>
    <?php
    return ob_get_clean();
}

/** Экран по ключу возможности (f1…f4). */
function dl_screen( $key ) {
    $map = array( 'f1' => 'dl_scr_leak', 'f2' => 'dl_scr_guard', 'f3' => 'dl_scr_price', 'f4' => 'dl_scr_digest' );
    return isset( $map[ $key ] ) ? call_user_func( $map[ $key ] ) : '';
}

/* ---------- Экран блокировки: «после» в сравнении ---------- */

/** Экран блокировки телефона с уведомлениями приложения. */
function dl_scr_lock() {
    ob_start();
    ?>
    <?= dl_ap_status() // phpcs:ignore ?>
    <div class="lk">
        <div class="lk-clock"><b>9:41</b></div>
        <div class="lk-stack">
            <div class="lk-n lk-n1">
                <p class="lk-app"><i class="brand-mark"><?= dl_icon( 'shield', 10 ) // phpcs:ignore ?></i>Директолог<span>сейчас</span></p>
                <b>Найден слив бюджета</b>
                <p>puzzle-games.app: 1&nbsp;840&nbsp;₽ за 7 дней без заявок</p>
                <div class="lk-acts"><span>Заблокировать</span><span>Оставить</span></div>
            </div>
            <div class="lk-n lk-n2">
                <p class="lk-app"><i class="brand-mark"><?= dl_icon( 'shield', 10 ) // phpcs:ignore ?></i>Директолог<span>09:00</span></p>
                <b>Сводка за вчера</b>
                <p>4&nbsp;320&nbsp;₽ потрачено, 11 заявок. Просели 2 площадки.</p>
            </div>
            <div class="lk-n lk-n3">
                <p class="lk-app"><i class="brand-mark"><?= dl_icon( 'shield', 10 ) // phpcs:ignore ?></i>Директолог<span>Пн</span></p>
                <b>Сайт не открывается</b>
                <p>Реклама остановлена, пока он недоступен.</p>
            </div>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

/* ---------- Карточки для сетки «Дополнительно» ---------- */

/** Картинка карточки возможности (f1…f12). */
function dl_mock_card( $key ) {
    echo '<div class="mock">';
    switch ( $key ) {
        case 'f1':
            echo dl_ap_leak_card(); // phpcs:ignore
            break;
        case 'f2':
            echo dl_ap_card( // phpcs:ignore
                array(
                    'icon'    => 'alert',
                    'tone'    => 'warn',
                    'title'   => 'Резкая смена бюджета',
                    'time'    => '15:08',
                    'rows'    => array(
                        array( 'Кампания', 'Окна — Москва' ),
                        array( 'Бюджет', '1&nbsp;500 → 6&nbsp;000&nbsp;₽' ),
                    ),
                    'note'    => 'Автостратегия может заново пройти обучение.',
                    'actions' => array( array( 'Вернуть 1&nbsp;500&nbsp;₽', 'ok' ), array( 'Оставить', '' ) ),
                )
            );
            break;
        case 'f3':
            echo dl_ap_card( // phpcs:ignore
                array(
                    'icon'    => 'trend',
                    'tone'    => 'warn',
                    'title'   => 'Цена заявки выросла на 38%',
                    'time'    => '10:20',
                    'rows'    => array(
                        array( 'Кампания', 'Окна — РСЯ' ),
                        array( 'Была', dl_n( 312, '&nbsp;₽' ) ),
                        array( 'Стала', dl_n( 431, '&nbsp;₽' ), true ),
                    ),
                    'extra'   => '<svg class="ap-line" viewBox="0 0 220 56" role="presentation"><line class="ln-ref" x1="0" y1="34" x2="220" y2="34"/><polyline class="ln-a" points="0,38 22,36 44,40 66,35 88,37 110,33 132,30 154,24 176,18 198,12 220,8"/><circle class="ln-dot" cx="220" cy="8" r="3.5"/></svg>',
                    'actions' => array( array( 'Показать причину', 'primary' ), array( 'Оставить', '' ) ),
                )
            );
            break;
        case 'f4':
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
                    'note'    => 'Просели 2 площадки: 1&nbsp;150&nbsp;₽ без заявок.',
                    'actions' => array( array( 'Заблокировать обе', 'danger' ) ),
                )
            );
            break;
        case 'f5':
            echo '<div class="ap-card tone-info"><div class="ap-card-h"><span class="ap-ic">' . dl_icon( 'gauge', 16 ) . '</span><b>Темп расхода</b><small>14:02</small></div>'; // phpcs:ignore
            echo '<p class="ap-note ap-note-first">К 14:00 потрачено <b>78%</b> дневного бюджета</p>';
            echo '<div class="pace" role="presentation"><i style="--h:18%"></i><i style="--h:26%"></i><i style="--h:34%"></i><i style="--h:44%"></i><i style="--h:52%"></i><i style="--h:63%"></i><i style="--h:78%" class="is-hot"></i></div>';
            echo '<div class="pace-lbl"><span>08</span><span>14:00</span><span>20</span></div>';
            echo '<p class="ap-kv"><span>Прогноз на месяц</span><b class="bad">' . dl_n( 131000, '&nbsp;₽' ) . '</b></p></div>'; // phpcs:ignore
            break;
        case 'f6':
            ?>
            <div class="ap-card tone-bad">
                <div class="ap-card-h"><span class="ap-ic"><?= dl_icon( 'pulse', 16 ) // phpcs:ignore ?></span><b>Заявки пропали</b><small>11:15</small></div>
                <svg class="spark" viewBox="0 0 220 80" role="presentation">
                    <line x1="0" y1="72" x2="220" y2="72" class="sp-axis"/>
                    <polyline class="sp-a" points="0,30 24,26 48,34 72,24 96,28 120,22 144,26 168,20 192,24 220,22"/>
                    <polyline class="sp-b" points="0,50 24,46 48,52 72,44 96,48 120,40 144,58 168,70 192,71 220,71"/>
                    <circle class="sp-dot" cx="220" cy="71" r="4"/>
                </svg>
                <div class="spark-tags"><span class="tag tag-a">Клики</span><span class="tag tag-b">Заявки: 0</span></div>
            </div>
            <?php
            break;
        case 'f7':
            ?>
            <div class="row-card"><span class="rc-ic"><?= dl_icon( 'wallet', 18 ) // phpcs:ignore ?></span><span class="rc-t"><b>Баланс</b><small>хватит на 2 дня</small></span><span class="rc-bar"><i style="--w:22%"></i></span></div>
            <div class="row-card"><span class="rc-ic is-bad"><?= dl_icon( 'alert', 18 ) // phpcs:ignore ?></span><span class="rc-t"><b>Модерация</b><small>2 объявления отклонены</small></span></div>
            <?php
            break;
        case 'f8':
            ?>
            <div class="neg-list"><span class="neg">бесплатно</span><span class="neg">своими руками</span><span class="neg">реферат</span><span class="neg">скачать</span><span class="neg">вакансии</span></div>
            <div class="ap-acts ap-acts-solo"><?= dl_ap_btn( 'Добавить минус-слова', 'primary' ) // phpcs:ignore ?></div>
            <?php
            break;
        case 'f9':
            ?>
            <div class="ap-card tone-info">
                <div class="ap-card-h"><span class="ap-ic"><?= dl_icon( 'sliders', 16 ) // phpcs:ignore ?></span><b>Правило</b><span class="ap-switch is-on"></span></div>
                <p class="ap-kv"><span>Если</span><b>3 дня без заявок</b></p>
                <p class="ap-kv"><span>и расход</span><b>больше 1&nbsp;000&nbsp;₽</b></p>
                <p class="ap-kv"><span>Тогда</span><b>предложить остановить</b></p>
            </div>
            <?php
            break;
        case 'f10':
            ?>
            <div class="log">
                <p class="log-row"><time>15:08</time><span><b>Бюджет кампании</b><small>1&nbsp;500 → 6&nbsp;000&nbsp;₽</small></span><em>Отменить</em></p>
                <p class="log-row"><time>12:41</time><span><b>Блокировка площадки</b><small>puzzle-games.app</small></span><em>Отменить</em></p>
                <p class="log-row"><time>09:30</time><span><b>Ставка</b><small>38 → 41&nbsp;₽</small></span><em>Отменить</em></p>
            </div>
            <?php
            break;
        case 'f11':
            ?>
            <div class="acc-list">
                <p class="acc-row"><i>ОК</i><span><b>Окна</b><small>24&nbsp;300&nbsp;₽ за 7 дней</small></span><u class="st-ok"></u></p>
                <p class="acc-row"><i>КФ</i><span><b>Кофейня</b><small>11&nbsp;900&nbsp;₽ за 7 дней</small></span><u class="st-bad"></u></p>
                <p class="acc-row"><i>РМ</i><span><b>Ремонт квартир</b><small>9&nbsp;100&nbsp;₽ за 7 дней</small></span><u class="st-ok"></u></p>
            </div>
            <?php
            break;
        case 'f12':
            ?>
            <div class="doc">
                <p class="doc-t">Отчёт за неделю</p>
                <div class="doc-stats"><span><small>Расход</small><b><?= dl_n( 27400, '&nbsp;₽' ) // phpcs:ignore ?></b></span><span><small>Заявки</small><b><?= dl_n( 71 ) // phpcs:ignore ?></b></span><span><small>Заявка</small><b><?= dl_n( 386, '&nbsp;₽' ) // phpcs:ignore ?></b></span></div>
                <i class="doc-line"></i><i class="doc-line w2"></i><i class="doc-line w3"></i>
            </div>
            <?php
            break;
    }
    echo '</div>';
}

/* ---------- «До»: кабинет рекламы в окне браузера ---------- */

/** Слой «до»: плотный кабинет рекламы с таблицей (нарочно перегруженный, не по образцу какого-то сервиса). */
function dl_mock_cabinet() {
    $rows = array(
        array( 'Окна — Москва', '48&nbsp;213', '1&nbsp;204', '2,50%', '18&nbsp;420,00', '14', '1&nbsp;315,71', '' ),
        array( 'Окна — РСЯ', '212&nbsp;904', '3&nbsp;880', '1,82%', '9&nbsp;870,40', '2', '4&nbsp;935,20', 'bad' ),
        array( 'Ремонт квартир', '30&nbsp;117', '842', '2,80%', '11&nbsp;205,10', '9', '1&nbsp;245,01', '' ),
        array( 'Бренд', '6&nbsp;944', '611', '8,80%', '2&nbsp;340,00', '12', '195,00', '' ),
        array( 'Ретаргетинг', '88&nbsp;450', '1&nbsp;520', '1,72%', '4&nbsp;112,75', '3', '1&nbsp;370,92', '' ),
        array( 'Сайт — Поиск', '19&nbsp;380', '460', '2,37%', '6&nbsp;480,00', '5', '1&nbsp;296,00', '' ),
        array( 'Конкуренты', '12&nbsp;005', '198', '1,65%', '3&nbsp;660,30', '0', '—', 'bad' ),
        array( 'Кофейня — РСЯ', '41&nbsp;770', '905', '2,17%', '5&nbsp;032,50', '4', '1&nbsp;258,13', '' ),
    );
    ?>
    <div class="cab" aria-hidden="true">
        <div class="cab-chrome"><i></i><i></i><i></i><span class="cab-url"><?= dl_icon( 'lock', 10 ) // phpcs:ignore ?>рекламный кабинет</span></div>
        <div class="cab-app">
            <div class="cab-side"><i class="is-on"></i><i></i><i></i><i></i><i></i><i></i></div>
            <div class="cab-main">
                <div class="cab-top"><span class="is-on">Кампании</span><span>Группы</span><span>Объявления</span><span>Ключевые фразы</span><span>Площадки</span><span>Отчёты</span></div>
                <div class="cab-filters"><span>Период: 7 дней</span><span>Статус: все</span><span>Фильтры (3)</span><span>Столбцы</span></div>
                <table class="cab-table">
                    <thead><tr><th>Кампания</th><th>Показы</th><th>Клики</th><th>CTR</th><th>Расход, ₽</th><th>Конв.</th><th>CPA, ₽</th></tr></thead>
                    <tbody>
                    <?php foreach ( $rows as $r ) : ?>
                        <tr<?= $r[7] ? ' class="is-bad"' : '' // phpcs:ignore ?>>
                            <td><?= $r[0] // phpcs:ignore ?></td><td><?= $r[1] // phpcs:ignore ?></td><td><?= $r[2] // phpcs:ignore ?></td><td><?= $r[3] // phpcs:ignore ?></td><td><?= $r[4] // phpcs:ignore ?></td><td><?= $r[5] // phpcs:ignore ?></td><td><?= $r[6] // phpcs:ignore ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <svg class="cab-chart" viewBox="0 0 400 60" preserveAspectRatio="none" role="presentation"><polyline points="0,40 30,34 60,38 90,22 120,30 150,18 180,34 210,26 240,44 270,20 300,28 330,12 360,24 400,16"/><polyline class="c2" points="0,50 40,44 80,48 120,40 160,46 200,36 240,50 280,38 320,44 360,34 400,42"/></svg>
            </div>
        </div>
    </div>
    <?php
}

/** Слой «после»: телефон с экраном блокировки и тремя уведомлениями приложения. */
function dl_mock_lockphone() {
    ?>
    <div class="aft" aria-hidden="true">
        <?= dl_phone( dl_scr_lock(), 'phone-flat aft-phone' ) // phpcs:ignore ?>
    </div>
    <?php
}

/* ---------- Сцены ---------- */

/**
 * Телефон на сцене. $hero = true: первый экран главной (веер фотографий, плашки возможностей, две «живые» карточки,
 * которые идут в такт 16-секундной ленте в телефоне: CSS, без скрипта). $hero = false: просто телефон (страница установки).
 */
function dl_stage( $hero = false ) {
    ob_start();
    ?>
    <div class="stage<?= $hero ? ' stage-hero' : ' stage-plain' ?>" data-stage aria-hidden="true">
<?php if ( $hero ) : ?>
        <figure class="fan fan-l"><img src="<?= dl_photo( 'hero-1.jpg' ) ?>" alt="" width="620" height="826" decoding="async" fetchpriority="high"></figure>
        <figure class="fan fan-r"><img src="<?= dl_photo( 'hero-2.jpg' ) ?>" alt="" width="620" height="826" decoding="async" fetchpriority="high"></figure>
<?php endif; ?>
        <?= dl_phone( dl_scr_home() ) // phpcs:ignore ?>
<?php if ( $hero ) : ?>
        <span class="chip chip-a"><?= dl_icon( 'check', 16 ) // phpcs:ignore ?><?= dl_t( 'f1' ) ?></span>
        <span class="chip chip-b"><?= dl_icon( 'check', 16 ) // phpcs:ignore ?><?= dl_t( 'f2' ) ?></span>
        <span class="chip chip-c"><?= dl_icon( 'check', 16 ) // phpcs:ignore ?><?= dl_t( 'f3' ) ?></span>
        <span class="chip chip-d"><?= dl_icon( 'check', 16 ) // phpcs:ignore ?><?= dl_t( 'f4' ) ?></span>
        <div class="float f-leak">
            <span class="fl-ic"><?= dl_icon( 'ban', 16 ) // phpcs:ignore ?></span>
            <span class="fl-t"><small><i class="s-a">Уходит без заявок</i><i class="s-b">Остановлено</i></small><b class="fl-n"></b></span>
        </div>
        <div class="float f-site">
            <span class="fs-dot"></span>
            <span class="fs-t">
                <b class="fs-ok">Сайт открывается</b>
                <b class="fs-bad">Сайт не открывается</b>
            </span>
        </div>
<?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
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
