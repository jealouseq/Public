<?php
/**
 * Экраны приложения и кабинета рекламы, нарисованные HTML и CSS.
 *
 * Сайт показывает «живые» экраны приложения: чёткие на любом телефоне, ничего не весят как картинки и правятся текстом.
 * Цифры в макетах — пример интерфейса, не статистика (на сайте это подписано). Макеты декоративны: смысл дублируют
 * заголовки, поэтому aria-hidden. Строки здесь статичные и доверенные, поэтому выводятся без экранирования.
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** Кнопка внутри карточки приложения (только рисунок, не кликается). */
function dl_ap_btn( $label, $tone = '', $act = '' ) {
    $cls = 'ap-btn' . ( $tone ? ' is-' . $tone : '' );
    if ( '' !== $act ) {
        /* настоящая кнопка: используется только в блоке «Попробуйте на примере» */
        return '<button type="button" class="' . $cls . '" data-demo-act="' . esc_attr( $act ) . '">' . $label . '</button>';
    }
    return '<span class="' . $cls . '">' . $label . '</span>';
}

/** Число, которое «набегает» от нуля, когда экран появляется на странице (без JS и в спокойном режиме видно сразу). */
function dl_n( $value, $suffix = '' ) {
    return '<span class="num" data-count="' . (int) $value . '">' . number_format( (int) $value, 0, '', "\u{00A0}" ) . '</span>' . $suffix;
}

/**
 * Карточка ленты приложения.
 * Ключи: icon, tone (bad|warn|ok|info), title, time, rows [[подпись, значение, bad?]], note, actions [[текст, тон]].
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

/** Карточка «слив найден» — используется в нескольких местах. */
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

/** Верхняя панель приложения: значок, название, колокольчик. */
function dl_ap_top() {
    return '<div class="ap-top"><span class="ap-logo brand-mark">' . dl_icon( 'shield', 14 ) . '</span><b>Директолог</b><span class="ap-bell">' . dl_icon( 'bell', 18 ) . '<i></i></span></div>';
}

/** Нижние вкладки приложения. */
function dl_ap_tabs( $on = 0 ) {
    $tabs = array( array( 'feed', 'Лента' ), array( 'layers', 'Кампании' ), array( 'gear', 'Настройки' ) );
    $h    = '<div class="ap-tabs">';
    foreach ( $tabs as $i => $t ) {
        $h .= '<span' . ( $i === $on ? ' class="is-on"' : '' ) . '>' . dl_icon( $t[0], 18 ) . $t[1] . '</span>';
    }
    return $h . '</div>';
}

/** Строка состояния телефона (время, сеть, батарея). */
function dl_ap_status() {
    return '<div class="ap-status"><span>9:41</span><span class="ap-sys"><i></i><i></i><i></i><b></b></span></div>';
}

/**
 * Экран приложения внутри телефона на первом экране: лента проигрывается по кругу (16 с):
 * сканирование → push-уведомление → карточка «слив» → нажатие «Заблокировать» → «готово» → сводка.
 * Без анимации (спокойный режим) видна готовая лента.
 */
function dl_mock_phone_screen() {
    ?>
    <?= dl_ap_status() // phpcs:ignore ?>
    <?= dl_ap_top() // phpcs:ignore ?>
    <div class="ap-feed">
        <div class="ap-day">Сегодня</div>
        <div class="seq seq-2"><?= dl_ap_leak_card( false ) // phpcs:ignore ?></div>
        <div class="seq seq-3"><?php
            echo dl_ap_card( // phpcs:ignore
                array(
                    'icon'  => 'check',
                    'tone'  => 'ok',
                    'title' => 'Площадка заблокирована',
                    'time'  => '12:41',
                    'note'  => 'Показы на ней остановлены.',
                )
            );
        ?></div>
        <div class="seq seq-4"><?php
            echo dl_ap_card( // phpcs:ignore
                array(
                    'icon'  => 'file',
                    'tone'  => 'info',
                    'title' => 'Сводка за вчера',
                    'time'  => '09:00',
                    'rows'  => array(
                        array( 'Потратили', '4&nbsp;320&nbsp;₽' ),
                        array( 'Заявок', '11' ),
                        array( 'Цена заявки', '≈&nbsp;393&nbsp;₽' ),
                    ),
                )
            );
        ?></div>
    </div>
    <div class="ap-push" role="presentation">
        <i class="brand-mark"><?= dl_icon( 'shield', 14 ) // phpcs:ignore ?></i>
        <span><small>Директолог · сейчас</small><b>Найден слив: 1&nbsp;840&nbsp;₽ за 7 дней без заявок</b></span>
    </div>
    <?= dl_ap_tabs( 0 ) // phpcs:ignore ?>
    <?php
}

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

/** Слой «до»: плотный кабинет рекламы с таблицей (нарочно мелкий и перегруженный). */
function dl_mock_cabinet() {
    $rows = array(
        array( 'Окна — Москва', '48&nbsp;213', '1&nbsp;204', '2,50%', '18&nbsp;420,00', '14', '1&nbsp;315,71', '' ),
        array( 'Окна — РСЯ', '212&nbsp;904', '3&nbsp;880', '1,82%', '9&nbsp;870,40', '2', '4&nbsp;935,20', 'bad' ),
        array( 'Ремонт квартир', '30&nbsp;117', '842', '2,80%', '11&nbsp;205,10', '9', '1&nbsp;245,01', '' ),
        array( 'Бренд', '6&nbsp;944', '611', '8,80%', '2&nbsp;340,00', '12', '195,00', '' ),
        array( 'Ретаргетинг', '88&nbsp;450', '1&nbsp;520', '1,72%', '4&nbsp;112,75', '3', '1&nbsp;370,92', '' ),
        array( 'Сайт — Поиск', '19&nbsp;380', '460', '2,37%', '6&nbsp;480,00', '5', '1&nbsp;296,00', '' ),
        array( 'Конкуренты', '12&nbsp;005', '198', '1,65%', '3&nbsp;660,30', '0', '—', 'bad' ),
    );
    ?>
    <div class="cab" aria-hidden="true">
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
    <?php
}

/** Слой «после»: экран приложения с одной понятной сводкой. */
function dl_mock_digest() {
    ?>
    <div class="dig" aria-hidden="true">
        <?= dl_ap_top() // phpcs:ignore ?>
        <div class="dig-body">
            <div class="ap-card tone-info dig-card">
                <div class="ap-card-h"><span class="ap-ic"><?= dl_icon( 'file', 16 ) // phpcs:ignore ?></span><b>Сводка за вчера</b><small>09:00</small></div>
                <div class="dig-stats">
                    <span><small>Потратили</small><b><?= dl_n( 4320, '&nbsp;₽' ) // phpcs:ignore ?></b></span>
                    <span><small>Заявок</small><b><?= dl_n( 11 ) // phpcs:ignore ?></b></span>
                    <span><small>Цена заявки</small><b><?= dl_n( 393, '&nbsp;₽' ) // phpcs:ignore ?></b></span>
                </div>
                <p class="ap-note"><b>Что просело:</b> две площадки в РСЯ потратили 1&nbsp;150&nbsp;₽ без заявок.</p>
                <div class="ap-acts"><?= dl_ap_btn( 'Заблокировать обе', 'danger' ) . dl_ap_btn( 'Подробнее' ) // phpcs:ignore ?></div>
            </div>
        </div>
    </div>
    <?php
}

/**
 * Телефон на сцене. $hero = true: первый экран главной (веер фотографий, плашки возможностей, две «живые» карточки,
 * которые идут в такт 16-секундной ленте в телефоне: CSS, без скрипта). $hero = false: просто телефон (страница установки).
 */
function dl_stage( $hero = false ) {
    ob_start();
    ?>
    <div class="stage<?= $hero ? ' stage-hero' : ' stage-plain' ?>" data-stage aria-hidden="true">
<?php if ( $hero ) : ?>
        <figure class="fan fan-l"><img src="<?= dl_photo( 'hero-1.jpg' ) ?>" alt="" width="620" height="826" decoding="async" fetchpriority="high"><figcaption><?= dl_icon( 'wallet', 14 ) // phpcs:ignore ?>Кофейня</figcaption></figure>
        <figure class="fan fan-r"><img src="<?= dl_photo( 'hero-2.jpg' ) ?>" alt="" width="620" height="826" decoding="async" fetchpriority="high"><figcaption><?= dl_icon( 'layers', 14 ) // phpcs:ignore ?>Интернет-магазин</figcaption></figure>
<?php endif; ?>
        <div class="phone">
            <span class="phone-notch"></span>
            <div class="phone-screen"><?php dl_mock_phone_screen(); ?></div>
        </div>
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
                <span class="fs-ok"><b>Сайт открывается</b><small>проверено только что</small></span>
                <span class="fs-bad"><b>Сайт не открывается</b><small>реклама остановлена</small></span>
            </span>
        </div>
<?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}

/**
 * Закреплённый телефон блока «Возможности»: экраны главных возможностей сменяют друг друга, пока человек листает текст.
 * $keys — ключи экранов (f1…f4). Смену экранов делает theme.js; без скрипта виден первый.
 */
function dl_showcase_phone( $keys ) {
    ob_start();
    ?>
    <div class="stage sc-stage" data-stage aria-hidden="true">
        <div class="stage-clip">
            <div class="phone">
                <span class="phone-notch"></span>
                <div class="phone-screen">
                    <?= dl_ap_status() // phpcs:ignore ?>
                    <?= dl_ap_top() // phpcs:ignore ?>
                    <div class="sc-feed">
<?php foreach ( $keys as $i => $key ) : ?>
                        <div class="sc-slide<?= 0 === $i ? ' is-active' : '' ?>" data-n="<?= (int) ( $i + 1 ) ?>"><?php dl_mock_card( $key ); ?></div>
<?php endforeach; ?>
                    </div>
                    <?= dl_ap_tabs( 0 ) // phpcs:ignore ?>
                </div>
            </div>
        </div>
        <ol class="sc-dots">
<?php foreach ( $keys as $i => $key ) : ?>
            <li<?= 0 === $i ? ' class="is-active"' : '' ?>></li>
<?php endforeach; ?>
        </ol>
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
    ob_start();
    ?>
    <div class="phone dm-phone" data-dm-phone>
        <span class="phone-notch"></span>
        <div class="phone-screen">
            <?= dl_ap_status() // phpcs:ignore ?>
            <?= dl_ap_top() // phpcs:ignore ?>
            <div class="dm-area">
                <div class="dm-stack" data-dm-stack>
<?php foreach ( $cards as $i => $card ) : ?>
                    <?= dl_ap_card( $card ) // phpcs:ignore ?>
<?php endforeach; ?>
                </div>
                <div class="dm-done" data-dm-done hidden>
                    <span class="dm-done-ic"><?= dl_icon( 'check', 22 ) // phpcs:ignore ?></span>
                    <b><?= dl_t( 'demo_done_t' ) ?></b>
                    <p><?= dl_t( 'demo_done' ) ?></p>
                </div>
                <div class="dm-toast" data-dm-toast role="status" aria-live="polite"></div>
            </div>
            <?= dl_ap_tabs( 0 ) // phpcs:ignore ?>
        </div>
    </div>
    <?php
    return ob_get_clean();
}
