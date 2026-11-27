<?php
/**
 * Экраны приложения и кабинета рекламы, нарисованные HTML и CSS.
 *
 * Вместо фотографий (как в образце-фоторедакторе) сайт показывает «живые» экраны приложения: чёткие на любом
 * телефоне, ничего не весят как картинки и правятся текстом. Цифры в макетах — пример интерфейса,
 * не статистика (на сайте это подписано). Макеты декоративны: смысл дублируют заголовки, поэтому aria-hidden.
 * Строки здесь статичные и доверенные, поэтому выводятся без экранирования.
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** Кнопка внутри карточки приложения (только рисунок, не кликается). */
function dl_ap_btn( $label, $tone = '' ) {
    return '<span class="ap-btn' . ( $tone ? ' is-' . $tone : '' ) . '">' . $label . '</span>';
}

/**
 * Карточка ленты приложения.
 * Ключи: icon, tone (bad|warn|ok|info), title, time, rows [[подпись, значение, bad?]], note, actions [[текст, тон]].
 */
function dl_ap_card( $o ) {
    $h  = '<div class="ap-card tone-' . $o['tone'] . '"><div class="ap-card-h"><span class="ap-ic">' . dl_icon( $o['icon'], 16 ) . '</span><b>' . $o['title'] . '</b>';
    $h .= ! empty( $o['time'] ) ? '<small>' . $o['time'] . '</small>' : '';
    $h .= '</div>';
    foreach ( isset( $o['rows'] ) ? $o['rows'] : array() as $r ) {
        $h .= '<p class="ap-kv"><span>' . $r[0] . '</span><b' . ( ! empty( $r[2] ) ? ' class="bad"' : '' ) . '>' . $r[1] . '</b></p>';
    }
    $h .= ! empty( $o['note'] ) ? '<p class="ap-note">' . $o['note'] . '</p>' : '';
    if ( ! empty( $o['actions'] ) ) {
        $h .= '<div class="ap-acts">';
        foreach ( $o['actions'] as $a ) {
            $h .= dl_ap_btn( $a[0], isset( $a[1] ) ? $a[1] : '' );
        }
        $h .= '</div>';
    }
    return $h . '</div>';
}

/** Карточка «слив найден» — используется в нескольких местах. */
function dl_ap_leak_card() {
    return dl_ap_card(
        array(
            'icon'    => 'ban',
            'tone'    => 'bad',
            'title'   => 'Найден слив бюджета',
            'time'    => '12:41',
            'rows'    => array(
                array( 'Площадка', 'puzzle-games.app' ),
                array( 'За 7 дней', '1&nbsp;840&nbsp;₽' ),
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
        <i class="ap-scan"></i>
        <div class="ap-day">Сегодня</div>
        <div class="seq seq-2"><?= dl_ap_leak_card() // phpcs:ignore ?></div>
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
                    'icon'  => 'sparkle',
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

/** Картинка карточки возможности (f1…f9). */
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
                    'icon'    => 'sparkle',
                    'tone'    => 'info',
                    'title'   => 'Сводка за вчера',
                    'time'    => '09:00',
                    'rows'    => array(
                        array( 'Потратили', '4&nbsp;320&nbsp;₽' ),
                        array( 'Заявок', '11' ),
                        array( 'Цена заявки', '≈&nbsp;393&nbsp;₽' ),
                    ),
                    'note'    => 'Просели 2 площадки: 1&nbsp;150&nbsp;₽ без заявок.',
                    'actions' => array( array( 'Заблокировать обе', 'danger' ) ),
                )
            );
            break;
        case 'f4':
            echo '<div class="ap-card tone-info"><div class="ap-card-h"><span class="ap-ic">' . dl_icon( 'gauge', 16 ) . '</span><b>Темп расхода</b><small>14:02</small></div>'; // phpcs:ignore
            echo '<p class="ap-note ap-note-first">К 14:00 потрачено <b>78%</b> дневного бюджета</p>';
            echo '<div class="pace" role="presentation"><i style="--h:18%"></i><i style="--h:26%"></i><i style="--h:34%"></i><i style="--h:44%"></i><i style="--h:52%"></i><i style="--h:63%"></i><i style="--h:78%" class="is-hot"></i></div>';
            echo '<div class="pace-lbl"><span>08</span><span>14:00</span><span>20</span></div>';
            echo '<div class="ap-acts">' . dl_ap_btn( 'Снизить ставки' ) . dl_ap_btn( 'Всё в порядке' ) . '</div></div>'; // phpcs:ignore
            break;
        case 'f5':
            ?>
            <svg class="spark" viewBox="0 0 220 96" role="presentation">
                <line x1="0" y1="86" x2="220" y2="86" class="sp-axis"/>
                <polyline class="sp-a" points="0,40 24,36 48,44 72,34 96,38 120,32 144,36 168,30 192,34 220,32"/>
                <polyline class="sp-b" points="0,62 24,58 48,64 72,56 96,60 120,52 144,70 168,84 192,85 220,85"/>
                <circle class="sp-dot" cx="220" cy="85" r="5"/>
            </svg>
            <div class="spark-tags"><span class="tag tag-a">Клики</span><span class="tag tag-b">Заявки: 0</span></div>
            <?php
            break;
        case 'f6':
            ?>
            <div class="row-card"><span class="rc-ic"><?= dl_icon( 'wallet', 18 ) // phpcs:ignore ?></span><span class="rc-t"><b>Баланс</b><small>хватит на 2 дня</small></span><span class="rc-bar"><i style="--w:22%"></i></span></div>
            <div class="row-card"><span class="rc-ic is-bad"><?= dl_icon( 'alert', 18 ) // phpcs:ignore ?></span><span class="rc-t"><b>Модерация</b><small>2 объявления отклонены</small></span></div>
            <?php
            break;
        case 'f7':
            ?>
            <div class="neg-list"><span class="neg">бесплатно</span><span class="neg">своими руками</span><span class="neg">реферат</span><span class="neg">скачать</span><span class="neg">вакансии</span></div>
            <div class="ap-acts ap-acts-solo"><?= dl_ap_btn( 'Добавить минус-слова', 'ok' ) // phpcs:ignore ?></div>
            <?php
            break;
        case 'f8':
            ?>
            <div class="ap-msg ap-out">Почему выросла цена заявки?</div>
            <div class="ap-msg">Вчера две площадки потратили 1&nbsp;150&nbsp;₽ без заявок. Заблокировать их?</div>
            <?php
            break;
        case 'f9':
            ?>
            <div class="doc">
                <p class="doc-t">Отчёт за неделю</p>
                <div class="doc-stats"><span><small>Расход</small><b>27&nbsp;400&nbsp;₽</b></span><span><small>Заявки</small><b>71</b></span><span><small>Заявка</small><b>386&nbsp;₽</b></span></div>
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
                <div class="ap-card-h"><span class="ap-ic"><?= dl_icon( 'sparkle', 16 ) // phpcs:ignore ?></span><b>Сводка за вчера</b><small>09:00</small></div>
                <div class="dig-stats">
                    <span><small>Потратили</small><b>4&nbsp;320&nbsp;₽</b></span>
                    <span><small>Заявок</small><b>11</b></span>
                    <span><small>Цена заявки</small><b>393&nbsp;₽</b></span>
                </div>
                <p class="ap-note"><b>Что просело:</b> две площадки в РСЯ потратили 1&nbsp;150&nbsp;₽ без заявок.</p>
                <div class="ap-acts"><?= dl_ap_btn( 'Заблокировать обе', 'danger' ) . dl_ap_btn( 'Подробнее' ) // phpcs:ignore ?></div>
            </div>
        </div>
    </div>
    <?php
}

/** Колонка «стены уведомлений» за финальной кнопкой: набор заметок, начиная со смещения $off. */
function dl_wall_group( $off ) {
    $notes = array(
        array( 'ban', 'Найдена площадка-слив' ),
        array( 'alert', 'Бюджет вырос в 4 раза' ),
        array( 'pulse', 'Заявки пропали' ),
        array( 'wallet', 'Деньги заканчиваются' ),
        array( 'minus', 'Новые минус-слова' ),
        array( 'gauge', 'Реклама не откручивается' ),
        array( 'sparkle', 'Сводка за вчера' ),
        array( 'file', 'Недельный отчёт готов' ),
    );
    $out = '<div class="wall-group">';
    for ( $i = 0; $i < 6; $i++ ) {
        $n    = $notes[ ( $i + $off ) % 8 ];
        $out .= '<div class="wall-note"><i>' . dl_icon( $n[0], 18 ) . '</i><span><small>Директолог · сейчас</small><b>' . $n[1] . '</b></span></div>';
    }
    return $out . '</div>';
}
