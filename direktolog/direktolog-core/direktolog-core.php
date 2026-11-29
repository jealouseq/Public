<?php
/**
 * Plugin Name: Директолог — ядро
 * Description: Настройки лендинга «Директолог»: ссылка на скачивание приложения, данные компании, юридические страницы (политика, условия, cookies), Яндекс Метрика / Meta Pixel / Google tag с согласием на cookies, SEO.
 * Version: 1.5.2
 * Author: Директолог
 * Requires at least: 6.2
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

const DIREKTOLOG_CORE_OPTION = 'direktolog_core_settings';

/* =========================================================================
 * Settings structure: tab => [ title, sections => [ title, fields ] ]
 * Field: key => [ label, type, help, placeholder ]
 * Types: text, url, email, textarea, checkbox, page, id_numeric, id_google, token
 * ====================================================================== */

function direktolog_core_tabs_base() {
    return array(
        'download' => array(
            'title'    => 'Скачивание',
            'sections' => array(
                array(
                    'title'  => 'Кнопка «Попробовать»',
                    'fields' => array(
                        'apk_url'      => array( 'Куда ведёт кнопка', 'url', 'Один адрес на весь сайт: прямая ссылка на файл .apk (проще всего загрузить его кнопкой выше) или ссылка на другую страницу (страница загрузки, редирект, облако, трекер). На компьютере кнопка показывает QR-код: Android по нему скачивает приложение, iPhone открывает страницу iPhone. Пока поле пустое, QR-кода нет, а кнопка только прокручивает страницу вверх.', 'https://ваш-сайт.ru/files/direktolog.apk' ),
                        'apk_mode'     => array(
                            'Что делает кнопка',
                            'select',
                            'Если ссылка ведёт на страницу, а выбрано «скачать файл», браузер скачает саму страницу вместо приложения. Режим «Автоматически» выбирает правильно сам: файл скачивается, только если адрес заканчивается на .apk.',
                            array(
                                'auto' => 'Автоматически (рекомендуется)',
                                'file' => 'Скачать файл сразу (ссылка ведёт прямо на .apk)',
                                'page' => 'Перейти на другую страницу (редирект, страница загрузки, внешний сайт)',
                            ),
                        ),
                        'apk_target'   => array(
                            'Где открывать страницу',
                            'select',
                            'Относится к переходу на страницу. Скачивание файла всегда идёт без смены страницы.',
                            array(
                                'same' => 'В этой же вкладке',
                                'new'  => 'В новой вкладке',
                            ),
                        ),
                        'apk_utm'      => array(
                            'Рекламные метки',
                            'select',
                            'Если кнопка ведёт на другую страницу, туда можно передать метки рекламы, с которыми человек пришёл на сайт (utm_…, fbclid, gclid, ttclid). Полезно, когда на той странице своя аналитика.',
                            array(
                                'no'  => 'Не передавать',
                                'yes' => 'Передавать на страницу, куда ведёт кнопка',
                            ),
                        ),
                        'apk_filename' => array( 'Имя файла при скачивании', 'text', 'Необязательно. Например: Direktolog.apk. Работает, если файл лежит на этом же сайте; для чужого сайта имя задаёт он сам.', 'Direktolog.apk' ),
                    ),
                ),
                array(
                    'title'  => 'О приложении (показывается на странице установки и в ответах на вопросы)',
                    'fields' => array(
                        'app_price'   => array( 'Сколько стоит', 'text', 'Например: «Бесплатно» или «14 дней бесплатно, потом 990 ₽ в месяц». Появится ответом на вопрос «Сколько стоит?» на главной. Пусто — вопрос не показывается.', '' ),
                        'app_version' => array( 'Версия приложения', 'text', 'Например: 1.4.2. Показывается на странице установки и передаётся поисковикам.', '' ),
                        'app_size'    => array( 'Размер файла', 'text', 'Например: 18 МБ.', '' ),
                        'app_android' => array( 'Нужная версия Android', 'text', 'Например: 8.0 и новее.', '' ),
                        'app_updated' => array( 'Дата обновления', 'text', 'Например: 2026-11-20 (год-месяц-день).', '' ),
                    ),
                ),
            ),
        ),
        'company'  => array(
            'title'    => 'Компания',
            'sections' => array(
                array(
                    'title'  => 'Данные компании (показываются в подвале и на юридических страницах)',
                    'fields' => array(
                        'brand'      => array( 'Название бренда / приложения', 'text', 'Как называется продукт. Меняется в шапке, подвале и текстах (картинку для соцсетей придётся пересобрать).', 'Директолог' ),
                        'company'    => array( 'Юридическое название', 'text', 'Например: ООО «Рога и Копыта», Sp. z o.o., LLC.', '' ),
                        'reg_number' => array( 'Регистрационный номер', 'text', 'ОГРН / ОГРНИП — как принято в вашей стране.', '' ),
                        'tax_id'     => array( 'Налоговый номер', 'text', 'ИНН / КПП.', '' ),
                        'address'    => array( 'Юридический адрес', 'textarea', 'Полный адрес с индексом и страной. Можно в несколько строк.', '' ),
                        'about'      => array( 'Коротко о компании', 'textarea', 'Одно–два предложения для подвала. Можно оставить пустым.', '' ),
                    ),
                ),
                array(
                    'title'  => 'Контакты',
                    'fields' => array(
                        'email' => array( 'Email для связи', 'email', 'Для вопросов пользователей и запросов по персональным данным.', 'info@example.ru' ),
                        'support_email' => array( 'Email для анкет со страницы /support', 'email', 'Сюда приходят обращения из анкеты. Пусто — используется «Email для связи», а если и он пуст — email администратора сайта.', 'info@example.ru' ),
                        'phone' => array( 'Телефон', 'text', 'Необязательно.', '+7 000 000-00-00' ),
                        'hours' => array( 'Часы работы поддержки', 'text', 'Например: пн–пт 10:00–18:00. Необязательно.', '' ),
                    ),
                ),
                array(
                    'title'  => 'Соцсети (необязательно)',
                    'fields' => array(
                        'instagram_url' => array( 'Instagram', 'url', '', 'https://instagram.com/…' ),
                        'facebook_url'  => array( 'Facebook', 'url', '', 'https://facebook.com/…' ),
                        'tiktok_url'    => array( 'TikTok', 'url', '', 'https://tiktok.com/@…' ),
                        'youtube_url'   => array( 'YouTube', 'url', '', 'https://youtube.com/@…' ),
                        'telegram_url'  => array( 'Telegram', 'url', '', 'https://t.me/…' ),
                    ),
                ),
                array(
                    'title'  => 'Дополнительные пункты в подвале',
                    'custom' => 'extras',
                    'fields' => array(),
                ),
            ),
        ),
        'legal'    => array(
            'title'    => 'Юридические страницы',
            'sections' => array(
                array(
                    'title'  => 'Страницы (политика конфиденциальности, условия, cookies, согласие)',
                    'fields' => array(
                        'page_privacy' => array( 'Политика конфиденциальности', 'page', 'Выберите страницу или нажмите «Создать страницы» выше. Ссылка появится в подвале и на баннере cookies.', '' ),
                        'page_terms'   => array( 'Условия использования', 'page', '', '' ),
                        'page_cookies' => array( 'Политика cookies', 'page', '', '' ),
                        'page_consent' => array( 'Согласие на обработку персональных данных', 'page', 'Отдельный документ согласия (152-ФЗ, с 01.09.2025): ссылка на него стоит у галочки в формах поддержки и «Скоро на iPhone».', '' ),
                        'privacy_url'  => array( 'Или внешняя ссылка на политику конфиденциальности', 'url', 'Заполняйте только если политика лежит на другом сайте. Имеет приоритет над страницей.', '' ),
                        'terms_url'    => array( 'Или внешняя ссылка на условия', 'url', '', '' ),
                        'cookies_url'  => array( 'Или внешняя ссылка на политику cookies', 'url', '', '' ),
                        'consent_url'  => array( 'Или внешняя ссылка на согласие на обработку данных', 'url', '', '' ),
                    ),
                ),
                array(
                    'title'  => 'Что подставляется в тексты страниц',
                    'fields' => array(
                        'legal_updated'  => array( 'Дата последнего обновления', 'text', 'Например: 01.03.2026. Подставляется в конец политик.', '' ),
                        'retention'      => array( 'Срок хранения данных', 'text', 'Например: 12 месяцев. Если пусто, используется общая формулировка.', '' ),
                        'jurisdiction'   => array( 'Применимое право / суд', 'text', 'Например: законодательство Российской Федерации. Если пусто, используется общая формулировка.', '' ),
                        'data_policy'    => array( 'Как приложение обрабатывает данные рекламного кабинета', 'textarea', 'Важно для политики: какие данные кабинета читает приложение, где они хранятся, как долго и как удаляются. Раздел появится на странице только если вы это заполните. Не пишите того, чего приложение не делает.', '' ),
                    ),
                ),
            ),
        ),
        'ads'      => array(
            'title'    => 'Реклама и аналитика',
            'sections' => array(
                array(
                    'title'  => 'Счётчики и теги (загружаются только после согласия на cookies)',
                    'fields' => array(
                        'metrika_id'    => array( 'Яндекс Метрика: номер счётчика', 'id_numeric', 'Только цифры (можно вставить код счётчика целиком: номер найдётся сам). Цель «app_download» срабатывает при нажатии кнопки скачивания, «ios_waitlist» — при записи в список iPhone. Создайте в Метрике цели типа «JavaScript-событие» с этими идентификаторами.', '' ),
                        'meta_pixel_id' => array( 'Meta Pixel ID', 'id_numeric', 'Необязательно, только цифры. Событие «Lead» срабатывает при каждом нажатии кнопки скачивания.', '' ),
                        'google_tag_id' => array( 'Google tag ID', 'id_google', 'Формат G-XXXXXXXXXX или AW-XXXXXXXXX. Событие «app_download» срабатывает при нажатии кнопки скачивания.', '' ),
                        'consent'       => array( 'Баннер согласия на cookies', 'checkbox', 'Пока баннер включён, счётчики не загружаются, пока человек не нажмёт «Принять»: Метрика увидит только часть переходов. Если вы уверены, что согласие не требуется, баннер можно отключить: тогда счётчики загружаются сразу. Пока не указан ни один счётчик или тег, баннер не показывается: спрашивать согласие не о чем.', '' ),
                    ),
                ),
                array(
                    'title'  => 'Подтверждение домена в Meta (Business Manager)',
                    'fields' => array(
                        'fb_domain_verify' => array( 'Код подтверждения домена Meta', 'token', 'Business Manager → Настройки компании → Безопасность бренда → Домены → «Подтвердить» → способ «Мета-тег». Скопируйте только значение content (набор букв и цифр). Тег выводится всегда, независимо от cookies.', '' ),
                    ),
                ),
            ),
        ),
        'seo'      => array(
            'title'    => 'SEO и поделиться',
            'sections' => array(
                array(
                    'title'  => 'Необязательно: тексты уже встроены в тему',
                    'fields' => array(
                        'seo_title' => array( 'Заголовок страницы (вместо встроенного)', 'text', 'Оставьте пустым, чтобы использовать переведённый заголовок.', '' ),
                        'seo_desc'  => array( 'Описание (вместо встроенного)', 'textarea', '', '' ),
                        'canonical' => array( 'Канонический адрес сайта', 'url', 'Итоговый домен, не тестовый.', 'https://ваш-сайт.ru/' ),
                        'og_image'  => array( 'Картинка для превью в соцсетях', 'url', 'Рекомендуется 1200×630.', '' ),
                    ),
                ),
            ),
        ),
    );
}

/** Возможности на главной в порядке показа: номер (ключ f… в текстах темы) => название. Первые пять — история с телефоном. */
function direktolog_core_feature_names() {
    return array(
        1  => 'Найдёт слитый бюджет (история)',
        2  => 'Минус-слова свайпом (история)',
        11 => 'Ловит скликивание (история)',
        3  => 'Откат чужих правок и красная кнопка (история)',
        4  => 'Сайт упал, реклама на паузе (история)',
        5  => 'Заявки с запросами (плитка)',
        12 => 'Ночью реклама спит (плитка)',
        13 => 'Деньги кончатся в пятницу (плитка)',
        15 => 'Виджет на экране телефона (плитка)',
        14 => 'Отчёт клиенту в Telegram (плитка)',
        9  => 'Все клиенты на одном экране (плитка)',
    );
}

/** Everything the owner can show or hide, grouped for the "Блоки и пункты" tab. Default: visible. */
function direktolog_core_blocks_tab() {
    $feat = array();
    foreach ( direktolog_core_feature_names() as $i => $name ) {
        $feat[ 'show_f' . $i ] = array( $name, 'checkbox', '', '' );
    }
    $faq = array();
    for ( $i = 1; $i <= 8; $i++ ) {
        $faq[ 'show_faq' . $i ] = array( 'Вопрос ' . $i, 'checkbox', 2 === $i ? 'Вопрос о цене появится, когда вы заполните «Сколько стоит» на экране «Ссылка на скачивание».' : ( $i > 6 ? 'Появится, когда вы заполните вопрос и ответ на вкладке «Тексты». В блоке лучше держать не больше шести вопросов.' : '' ), '' );
    }
    $dlfaq = array();
    for ( $i = 1; $i <= 5; $i++ ) {
        $dlfaq[ 'show_dlfaq' . $i ] = array( 'Вопрос ' . $i, 'checkbox', '', '' );
    }
    $iosfaq = array();
    for ( $i = 1; $i <= 4; $i++ ) {
        $iosfaq[ 'show_iosfaq' . $i ] = array( 'Вопрос ' . $i, 'checkbox', '', '' );
    }
    $spfaq = array();
    for ( $i = 1; $i <= 5; $i++ ) {
        $spfaq[ 'show_spfaq' . $i ] = array( 'Ситуация ' . $i, 'checkbox', '', '' );
    }
    return array(
        'title'    => 'Блоки и пункты',
        'sections' => array(
            array(
                'title'  => 'Блоки страницы (уберите галочку, чтобы скрыть блок целиком)',
                'fields' => array(
                    'show_sec_launch'   => array( 'Блок «Для своего бизнеса» (вкладки «Реклама уже идёт» и «Ещё не запускали»)', 'checkbox', 'Идёт сразу после первого экрана; в меню — пункт «Для бизнеса». Чтобы убрать одну вкладку, очистите её заголовок на вкладке «Тексты».', '' ),
                    'show_sec_features' => array( 'Блок «Что умеет Директолог» (5 главных возможностей)', 'checkbox', '', '' ),
                    'show_sec_more'     => array( 'Блок «Что ещё есть» (6 карточек)', 'checkbox', '', '' ),
                    'show_sec_audience' => array( 'Блок «Кому подойдёт» (3 карточки)', 'checkbox', '', '' ),
                    'show_sec_demo'     => array( 'Первый экран: телефон с рабочей кнопкой и счётчиком утечки', 'checkbox', 'Если выключить, в первом экране будет обычный телефон без счётчика.', '' ),
                    'show_sec_faq'      => array( 'Блок «Вопросы»', 'checkbox', 'Скрывается сам, если не осталось ни одного вопроса.', '' ),
                ),
            ),
            array(
                'title'  => 'Возможности: уберите галочку, и возможность исчезнет с сайта',
                'fields' => $feat,
            ),
            array(
                'title'  => 'Вопросы и ответы',
                'fields' => $faq,
            ),
            array(
                'title'  => 'Страница /download — блоки',
                'fields' => array(
                    'show_dl_steps'   => array( 'Блок «Как установить» (3 шага)', 'checkbox', '', '' ),
                    'show_dl_why'     => array( 'Блок «Почему стоит установить» (4 причины)', 'checkbox', '', '' ),
                    'show_dl_help'    => array( 'Блок «Если что-то не получается»', 'checkbox', 'Скрывается сам, если не осталось ни одного вопроса.', '' ),
                    'show_dl_support' => array( 'Блок «Остались вопросы?» (почта)', 'checkbox', 'Показывается, только если в «Компания» указан email.', '' ),
                ),
            ),
            array(
                'title'  => 'Страница /download — вопросы',
                'fields' => $dlfaq,
            ),
            array(
                'title'  => 'Страница /support — блоки',
                'fields' => array(
                    'show_sp_fix'  => array( 'Блок «Быстрые решения» (6 карточек)', 'checkbox', 'Если скрыть, пропадёт и кнопка-ссылка на него в первом экране.', '' ),
                    'show_sp_help' => array( 'Блок «Частые ситуации»', 'checkbox', 'Скрывается сам, если не осталось ни одной ситуации.', '' ),
                ),
            ),
            array(
                'title'  => 'Страница /support — частые ситуации',
                'fields' => $spfaq,
            ),
            array(
                'title'  => 'Страница /ios (приложение для iPhone) — блоки',
                'fields' => array(
                    'show_ios_link'  => array( 'Ссылка «Скоро на iPhone» в шапке сайта и внизу страницы', 'checkbox', 'Если убрать галочку, ссылка исчезнет с главной и других страниц. Сама страница /ios останется доступной по адресу.', '' ),
                    'show_ios_steps' => array( 'Блок «Как идёт запуск» (4 этапа)', 'checkbox', '', '' ),
                    'ios_step'       => array( 'Текущий этап запуска версии для iPhone', 'select', 'Показывается в блоке «Как идёт запуск». Пока версия не выпущена, оставьте «Планирование»: не отмечайте этапы, которых ещё не было.', array( '1' => '1 — Планирование', '2' => '2 — Разработка', '3' => '3 — Проверка в App Store', '4' => '4 — Релиз' ) ),
                    'show_ios_form'  => array( 'Форма «Сообщить о выходе» и кнопки к ней', 'checkbox', 'Если скрыть, на странице не останется ни формы, ни кнопки «Узнать о выходе». Адреса приходят письмами на email для анкет.', '' ),
                    'show_ios_faq'   => array( 'Блок «Вопросы»', 'checkbox', 'Скрывается сам, если не осталось ни одного вопроса.', '' ),
                ),
            ),
            array(
                'title'  => 'Страница /ios — вопросы',
                'fields' => $iosfaq,
            ),
        ),
    );
}

/** Editable texts: group title => [ key => label ]. Empty field = the built-in text is used. */
function direktolog_core_text_groups() {
    $feat = array();
    $names = direktolog_core_feature_names();
    foreach ( $names as $i => $name ) {
        $feat[ 'f' . $i ]        = 'Возможность ' . $i . ': название (' . $name . ')';
        $feat[ 'f' . $i . '_t' ] = 'Возможность ' . $i . ': описание';
    }
    $faq = array( 'faq_title' => 'Заголовок блока' );
    for ( $i = 1; $i <= 8; $i++ ) {
        $faq[ 'q' . $i ] = 'Вопрос ' . $i;
        $faq[ 'a' . $i ] = 'Ответ ' . $i;
    }
    $dl = array(
        'dl_facts_v'     => 'Факты о файле: подпись «Версия»',
        'dl_facts_s'     => 'Факты о файле: подпись «Размер»',
        'dl_facts_a'     => 'Факты о файле: подпись «Android»',
        'dl_facts_d'     => 'Факты о файле: подпись «Обновлено»',
        'dl_write'       => 'Ссылка «Написать в поддержку»',
        'dl_title'       => 'Название вкладки браузера',
        'dl_h1'          => 'Заголовок, строка 1',
        'dl_h1b'         => 'Заголовок, строка 2 (серая)',
        'dl_sub'         => 'Подзаголовок',
        'dl_steps_title' => 'Блок «Как установить»: заголовок',
        'dl_why_title'   => 'Блок «Почему стоит установить»: заголовок',
        'dl_help_title'  => 'Блок «Если что-то не получается»: заголовок',
        'dl_support_t'   => 'Блок «Остались вопросы?»: заголовок',
        'dl_support'     => 'Блок «Остались вопросы?»: подпись',
    );
    for ( $i = 1; $i <= 3; $i++ ) {
        $dl[ 'dl_s' . $i . '_t' ] = 'Шаг ' . $i . ': название';
        $dl[ 'dl_s' . $i ]        = 'Шаг ' . $i . ': описание';
    }
    for ( $i = 1; $i <= 4; $i++ ) {
        $dl[ 'dl_w' . $i . '_t' ] = 'Причина ' . $i . ': название';
        $dl[ 'dl_w' . $i ]        = 'Причина ' . $i . ': описание';
    }
    for ( $i = 1; $i <= 5; $i++ ) {
        $dl[ 'dl_q' . $i ] = 'Вопрос ' . $i;
        $dl[ 'dl_a' . $i ] = 'Ответ ' . $i;
    }
    $sp = array(
        'sp_title'      => 'Название вкладки браузера',
        'sp_h1'         => 'Заголовок, строка 1',
        'sp_h1b'        => 'Заголовок, строка 2 (серая)',
        'sp_sub'        => 'Подзаголовок',
        'sp_link1'      => 'Кнопка-ссылка «Быстрые решения»',
        'sp_link2'      => 'Кнопка-ссылка «Заполнить анкету»',
        'sp_fix_title'  => 'Блок «Быстрые решения»: заголовок',
    );
    for ( $i = 1; $i <= 6; $i++ ) {
        $sp[ 'sp_f' . $i . '_t' ] = 'Решение ' . $i . ': название';
        $sp[ 'sp_f' . $i ]        = 'Решение ' . $i . ': описание';
    }
    $sp['sp_help_title'] = 'Блок «Частые ситуации»: заголовок';
    for ( $i = 1; $i <= 5; $i++ ) {
        $sp[ 'sp_q' . $i ] = 'Ситуация ' . $i . ': вопрос';
        $sp[ 'sp_a' . $i ] = 'Ситуация ' . $i . ': ответ';
    }
    $sp += array(
        'sp_form_title'  => 'Анкета: заголовок',
        'sp_form_sub'    => 'Анкета: подпись под заголовком',
        'sp_side_t'      => 'Анкета: «Что будет дальше» (для скринридеров)',
        'sp_side_1'      => 'Анкета: шаг 1',
        'sp_side_2'      => 'Анкета: шаг 2',
        'sp_side_3'      => 'Анкета: шаг 3',
        'sp_direct'      => 'Анкета: «Или напишите напрямую»',
        'sp_l_name'      => 'Поле «Имя»: подпись',
        'sp_l_email'     => 'Поле «Email»: подпись',
        'sp_l_phone'     => 'Поле «Телефон»: подпись',
        'sp_l_device'    => 'Поле «Модель телефона»: подпись',
        'sp_l_android'   => 'Поле «Версия Android»: подпись',
        'sp_l_type'      => 'Поле «Что не работает»: подпись',
        'sp_l_desc'      => 'Поле «Описание»: подпись',
        'sp_p_name'      => 'Поле «Имя»: подсказка внутри',
        'sp_p_device'    => 'Поле «Модель телефона»: подсказка внутри',
        'sp_p_android'   => 'Поле «Версия Android»: подсказка внутри',
        'sp_p_desc'      => 'Поле «Описание»: подсказка внутри',
        'sp_choose'      => 'Список: «Выберите вариант»',
        'sp_t_install'   => 'Список: «Не устанавливается»',
        'sp_t_launch'    => 'Список: «Не запускается или вылетает»',
        'sp_t_notify'    => 'Список: «Не приходят уведомления»',
        'sp_t_connect'   => 'Список: «Не видно данных по рекламе»',
        'sp_t_other'     => 'Список: «Другое»',
        'sp_consent'     => 'Согласие на обработку данных',
        'sp_submit'      => 'Кнопка отправки',
        'sp_note'        => 'Примечание под кнопкой',
        'sp_ok_t'        => 'После отправки: заголовок',
        'sp_ok'          => 'После отправки: текст',
        'sp_err'         => 'Ошибка: проверьте красные поля',
        'sp_err_email'   => 'Ошибка: неверный email',
        'sp_err_req'     => 'Ошибка: пустое поле',
        'sp_err_desc'    => 'Ошибка: короткое описание',
        'sp_err_consent' => 'Ошибка: нет согласия',
        'sp_err_fail'    => 'Ошибка: письмо не отправилось',
        'sp_err_rate'    => 'Ошибка: слишком много обращений',
        'sp_err_expired' => 'Ошибка: страница устарела',
    );
    $ios = array(
        'ios_title'      => 'Название вкладки браузера',
        'ios_desc'       => 'Описание для поисковиков и соцсетей',
        'ios_notify'     => 'Кнопка «Узнать о выходе»',
        'ios_h1'         => 'Заголовок, строка 1',
        'ios_h1b'        => 'Заголовок, строка 2 (серая)',
        'ios_sub'        => 'Подзаголовок',
        'ios_screens'    => 'Подпись экранов телефона (для скринридеров)',
        'ios_prev'       => 'Кнопка «Предыдущий экран» (подпись)',
        'ios_next'       => 'Кнопка «Следующий экран» (подпись)',
        'ios_pause'      => 'Кнопка «Остановить показ» (подпись)',
        'ios_play'       => 'Кнопка «Продолжить показ» (подпись)',
        'ios_what_title' => 'Блок «Что вас ждёт»: заголовок',
    );
    for ( $i = 1; $i <= 3; $i++ ) {
        $ios[ 'ios_w' . $i . '_t' ] = 'Преимущество ' . $i . ': название';
        $ios[ 'ios_w' . $i ]        = 'Преимущество ' . $i . ': описание';
    }
    $ios['ios_steps_title'] = 'Блок «Как идёт запуск»: заголовок';
    for ( $i = 1; $i <= 4; $i++ ) {
        $ios[ 'ios_s' . $i . '_t' ] = 'Этап ' . $i . ': название';
        $ios[ 'ios_s' . $i ]        = 'Этап ' . $i . ': описание';
    }
    $ios += array(
        'ios_s_done'      => 'Метка «Готово»',
        'ios_s_now'       => 'Метка «Сейчас»',
        'ios_s_next'      => 'Метка «Скоро»',
        'ios_form_title'  => 'Форма: заголовок',
        'ios_form_sub'    => 'Форма: подпись под заголовком',
        'ios_l_email'     => 'Поле email: подпись',
        'ios_consent'     => 'Согласие на письмо',
        'ios_submit'      => 'Кнопка отправки',
        'ios_ok_t'        => 'После отправки: заголовок',
        'ios_ok'          => 'После отправки: текст',
        'ios_err'         => 'Ошибка: проверьте поле',
        'ios_err_fail'    => 'Ошибка: письмо не отправилось',
        'ios_err_expired' => 'Ошибка: страница устарела',
    );
    for ( $i = 1; $i <= 4; $i++ ) {
        $ios[ 'ios_q' . $i ] = 'Вопрос ' . $i;
        $ios[ 'ios_a' . $i ] = 'Ответ ' . $i;
    }
    $ios += array(
        'ios_android_t'   => 'Блок «Есть Android?»: заголовок',
        'ios_android'     => 'Блок «Есть Android?»: текст',
        'ios_android_btn' => 'Блок «Есть Android?»: кнопка',
    );
    return array(
        'Первый экран'            => array(
            'h1'           => 'Заголовок, строка 1',
            'h1b'          => 'Заголовок, строка 2 (серая)',
            'h_sub'        => 'Пояснение под заголовком',
            'cta'          => 'Текст на главной кнопке («Попробовать»)',
            'menu'         => 'Кнопка «Меню» на телефоне',
            'nav_features' => 'Пункт меню «Возможности»',
            'nav_faq'      => 'Пункт меню «Вопросы»',
            'nav_biz'      => 'Пункт меню «Для бизнеса»',
            'f_ios'        => 'Текст ссылки «Скоро на iPhone» (убрать саму ссылку: «Страница /ios» → «Блоки и пункты»)',
        ),
        'Скачивание'              => array(
            'cta_done'     => 'Кнопка на телефоне после нажатия (когда файл начал скачиваться)',
            'cta_inapp'    => 'Подсказка во встроенном браузере приложения (VK, Instagram) после нажатия: если файл не скачался',
            'qr_title'     => 'Окно с QR-кодом на компьютере: заголовок',
            'qr_text'      => 'Окно с QR-кодом на компьютере: текст',
            'qr_close'     => 'Окно с QR-кодом: подпись крестика для скринридеров',
            'qr_ios'       => 'Окно с QR-кодом: ссылка для владельцев iPhone',
        ),
        'Кому подойдёт'           => array(
            'aud_title' => 'Заголовок',
            'aud1_t' => 'Карточка 1: название', 'aud1' => 'Карточка 1: текст',
            'aud2_t' => 'Карточка 2: название', 'aud2' => 'Карточка 2: текст',
            'aud3_t' => 'Карточка 3: название', 'aud3' => 'Карточка 3: текст',
        ),
        'Первый экран: счётчик и телефон' => array(
            'demo_leak'     => 'Подпись счётчика («Уходит без заявок»)',
            'demo_stopped'  => 'Подпись счётчика после блокировки («Больше не уходит»)',
            'demo_per'      => 'Подпись после суммы («за 7 дней»)',
            'demo_hint'     => 'Подсказка под суммой («Нажмите «Заблокировать»…»)',
            'demo_progress' => 'Подпись «Обработано» (прогресс)',
            'demo_done_t'   => 'Когда все уведомления обработаны: заголовок',
            'demo_done'     => 'Когда все уведомления обработаны: текст',
        ),
        'Для своего бизнеса'      => array(
            'biz_title'    => 'Заголовок блока',
            'biz_tabs'     => 'Подпись переключателя для экранного диктора',
            'roi_tab'      => 'Вкладка 1: название («Реклама уже идёт»)',
            'roi_title'    => 'Вкладка 1: заголовок (пустой — вкладки нет)',
            'roi_text'     => 'Вкладка 1: текст под заголовком',
            'roi_s1_t'     => 'Вкладка 1, шаг 1: название', 'roi_s1' => 'Вкладка 1, шаг 1: текст',
            'roi_s2_t'     => 'Вкладка 1, шаг 2: название', 'roi_s2' => 'Вкладка 1, шаг 2: текст',
            'roi_s3_t'     => 'Вкладка 1, шаг 3: название', 'roi_s3' => 'Вкладка 1, шаг 3: текст',
            'launch_tab'   => 'Вкладка 2: название («Ещё не запускали»)',
            'launch_title' => 'Вкладка 2: заголовок (пустой — вкладки нет)',
            'launch_text'  => 'Вкладка 2: текст под заголовком',
            'launch_s1_t'  => 'Вкладка 2, шаг 1: название', 'launch_s1' => 'Вкладка 2, шаг 1: текст',
            'launch_s2_t'  => 'Вкладка 2, шаг 2: название', 'launch_s2' => 'Вкладка 2, шаг 2: текст',
            'launch_s3_t'  => 'Вкладка 2, шаг 3: название', 'launch_s3' => 'Вкладка 2, шаг 3: текст',
        ),
        'Возможности'             => array_merge( array( 'f_title' => 'Заголовок блока с главными возможностями', 'more_title' => 'Заголовок блока «Что ещё есть»' ), $feat ),
        'Вопросы и ответы'        => $faq,
        'Финальный блок'          => array(
            'final_title' => 'Заголовок',
            'final_text'  => 'Подпись под заголовком',
            'final_note'  => 'Строка под кнопкой (например, условия для первых пользователей). Пусто — строки нет',
        ),
        'Подвал и cookies'        => array(
            'f_company'       => 'Заголовок колонки «Компания»',
            'f_contacts'      => 'Заголовок колонки «Контакты»',
            'f_docs'          => 'Заголовок колонки «Документы»',
            'f_app'           => 'Заголовок колонки «Приложение»',
            'f_about'         => 'Текст под логотипом (если не заполнено «Коротко о компании»)',
            'f_reg'           => 'Подпись «ОГРН / ИНН»',
            'f_tax'           => 'Подпись «ИНН»',
            'f_trademark'     => 'Строка про товарные знаки Яндекса (внизу сайта)',
            'privacy'         => 'Ссылка «Конфиденциальность»',
            'terms'           => 'Ссылка «Условия»',
            'cookies'         => 'Ссылка «Cookies»',
            'cookie_settings' => 'Ссылка «Настройки cookies»',
            'consent'         => 'Текст баннера cookies',
            'accept'          => 'Кнопка «Принять»',
            'reject'          => 'Кнопка «Отклонить»',
        ),
        'Страница /download'      => $dl,
        'Страница /support'       => $sp,
        'Страница /ios (iPhone)'  => $ios,
        'Поисковики'             => array(
            'seo_title' => 'Заголовок страницы (title)',
            'seo_desc'  => 'Описание страницы (description)',
        ),
    );
}

function direktolog_core_text_keys() {
    $keys = array();
    foreach ( direktolog_core_text_groups() as $group ) {
        foreach ( array_keys( $group ) as $k ) {
            $keys[] = $k;
        }
    }
    return $keys;
}

/* =========================================================================
 * Admin screens. Every screen is its own item of the "Директолог" menu in the sidebar.
 * slug => menu (menu label), title, desc, view (public path), intro (callback), panels
 * Panel: id, title ('' = no tab bar when it is the only one), sections (settings fields), texts (names of text groups)
 * ====================================================================== */

function direktolog_core_pages() {
    $base    = direktolog_core_tabs_base();
    $bs      = direktolog_core_blocks_tab();
    $bs      = $bs['sections']; /* 0-2 home, 3-4 /download, 5-6 /support, 7-8 /ios (see direktolog_core_blocks_tab) */
    $company = $base['company']['sections'];
    $extras  = array_pop( $company ); /* "extra footer items" moves to the footer screen */
    $show    = 'Что показывать';

    return array(
        'direktolog-link'     => array(
            'menu'   => 'Ссылка на скачивание',
            'title'  => 'Ссылка на скачивание',
            'desc'   => 'Куда ведут все кнопки «Попробовать» и что они делают: скачивают файл или переводят на другую страницу.',
            'intro'  => 'direktolog_core_intro_link',
            'panels' => array( array( 'id' => 'main', 'title' => '', 'sections' => $base['download']['sections'] ) ),
        ),
        'direktolog-company'  => array(
            'menu'   => 'Компания и контакты',
            'title'  => 'Компания и контакты',
            'desc'   => 'Название, адрес, почта и соцсети. Показываются в подвале и подставляются в юридические страницы. Любой пункт можно оставить пустым: тогда его нет на сайте.',
            'panels' => array( array( 'id' => 'main', 'title' => '', 'sections' => $company ) ),
        ),
        'direktolog-home'     => array(
            'menu'   => 'Главная страница',
            'title'  => 'Главная страница',
            'desc'   => 'Страница, на которую ведёт реклама. Здесь можно скрыть блоки и поменять тексты.',
            'view'   => '/',
            'panels' => array(
                array( 'id' => 'show', 'title' => $show, 'sections' => array_slice( $bs, 0, 3 ) ),
                array( 'id' => 'texts', 'title' => 'Тексты', 'texts' => array( 'Первый экран', 'Первый экран: счётчик и телефон', 'Для своего бизнеса', 'Возможности', 'Кому подойдёт', 'Вопросы и ответы', 'Финальный блок' ) ),
            ),
        ),
        'direktolog-ios'      => array(
            'menu'   => 'Страница iPhone',
            'title'  => 'Страница «Скоро на iPhone»',
            'desc'   => 'Открытая страница для владельцев iPhone: этапы запуска и форма «Сообщить о выходе».',
            'view'   => '/ios/',
            'intro'  => 'direktolog_core_intro_ios',
            'panels' => array(
                array( 'id' => 'show', 'title' => $show, 'sections' => array_slice( $bs, 7, 2 ) ),
                array( 'id' => 'texts', 'title' => 'Тексты', 'texts' => array( 'Страница /ios (iPhone)' ) ),
            ),
        ),
        'direktolog-download' => array(
            'menu'   => 'Страница установки',
            'title'  => 'Страница установки (/download)',
            'desc'   => 'Скрытая страница «Как установить»: открывается только по прямой ссылке, без кнопок скачивания.',
            'view'   => '/download/',
            'intro'  => 'direktolog_core_intro_download',
            'panels' => array(
                array( 'id' => 'show', 'title' => $show, 'sections' => array_slice( $bs, 3, 2 ) ),
                array( 'id' => 'texts', 'title' => 'Тексты', 'texts' => array( 'Страница /download' ) ),
            ),
        ),
        'direktolog-support'  => array(
            'menu'   => 'Страница поддержки',
            'title'  => 'Страница поддержки (/support)',
            'desc'   => 'Скрытая страница для тех, у кого приложение не работает: быстрые решения и анкета на почту.',
            'view'   => '/support/',
            'intro'  => 'direktolog_core_intro_support',
            'panels' => array(
                array( 'id' => 'show', 'title' => $show, 'sections' => array_slice( $bs, 5, 2 ) ),
                array( 'id' => 'texts', 'title' => 'Тексты', 'texts' => array( 'Страница /support' ) ),
            ),
        ),
        'direktolog-footer'   => array(
            'menu'   => 'Подвал и cookies',
            'title'  => 'Подвал и баннер cookies',
            'desc'   => 'Дополнительные пункты в подвале сайта и тексты подвала и баннера cookies.',
            'panels' => array(
                array( 'id' => 'items', 'title' => 'Пункты подвала', 'sections' => array( $extras ) ),
                array( 'id' => 'texts', 'title' => 'Тексты', 'texts' => array( 'Подвал и cookies' ) ),
            ),
        ),
        'direktolog-legal'    => array(
            'menu'   => 'Юридические страницы',
            'title'  => 'Юридические страницы',
            'desc'   => 'Политика конфиденциальности, условия и cookies: создание страниц и данные, которые в них подставляются.',
            'intro'  => 'direktolog_core_intro_legal',
            'panels' => array( array( 'id' => 'main', 'title' => '', 'sections' => $base['legal']['sections'] ) ),
        ),
        'direktolog-ads'      => array(
            'menu'   => 'Реклама и аналитика',
            'title'  => 'Реклама и аналитика',
            'desc'   => 'Яндекс Метрика, Meta Pixel, Google tag, баннер согласия на cookies и подтверждение домена в Meta.',
            'panels' => array( array( 'id' => 'main', 'title' => '', 'sections' => $base['ads']['sections'] ) ),
        ),
        'direktolog-seo'      => array(
            'menu'   => 'SEO и соцсети',
            'title'  => 'SEO и превью в соцсетях',
            'desc'   => 'Как сайт выглядит в поиске и в соцсетях при отправке ссылки. Всё необязательно: тексты уже встроены.',
            'panels' => array(
                array( 'id' => 'main', 'title' => 'Основное', 'sections' => $base['seo']['sections'] ),
                array( 'id' => 'texts', 'title' => 'Тексты', 'texts' => array( 'Поисковики' ) ),
            ),
        ),
    );
}

/** What one screen saves: its fields, its text keys and whether it holds the footer-items list. */
function direktolog_core_scope( $slug ) {
    $pages  = direktolog_core_pages();
    $groups = direktolog_core_text_groups();
    $out    = array( 'fields' => array(), 'text_keys' => array(), 'extras' => false );
    if ( ! isset( $pages[ $slug ] ) ) {
        return $out;
    }
    foreach ( $pages[ $slug ]['panels'] as $panel ) {
        $sections = isset( $panel['sections'] ) ? $panel['sections'] : array();
        foreach ( $sections as $section ) {
            if ( isset( $section['custom'] ) && 'extras' === $section['custom'] ) {
                $out['extras'] = true;
            }
            foreach ( $section['fields'] as $key => $def ) {
                $out['fields'][ $key ] = $def;
            }
        }
        $names = isset( $panel['texts'] ) ? $panel['texts'] : array();
        foreach ( $names as $name ) {
            if ( isset( $groups[ $name ] ) ) {
                foreach ( array_keys( $groups[ $name ] ) as $key ) {
                    $out['text_keys'][] = $key;
                }
            }
        }
    }
    return $out;
}

function direktolog_core_all_fields() {
    static $cache = null;
    if ( null !== $cache ) {
        return $cache;
    }
    $out = array();
    foreach ( array_keys( direktolog_core_pages() ) as $slug ) {
        $scope = direktolog_core_scope( $slug );
        foreach ( $scope['fields'] as $key => $def ) {
            $out[ $key ] = $def;
        }
    }
    $cache = $out;
    return $out;
}

function direktolog_core_admin_url( $slug ) {
    return admin_url( 'admin.php?page=' . $slug );
}

/** The checklist still names the old tabs; this maps them to the new screens. */
function direktolog_core_tab_slug( $tab ) {
    $map = array( 'download' => 'direktolog-link', 'company' => 'direktolog-company', 'legal' => 'direktolog-legal', 'ads' => 'direktolog-ads', 'seo' => 'direktolog-seo' );
    return isset( $map[ $tab ] ) ? $map[ $tab ] : 'direktolog-core';
}

function direktolog_core_settings() {
    $saved = get_option( DIREKTOLOG_CORE_OPTION, array() );
    return is_array( $saved ) ? $saved : array();
}

function direktolog_core_value( $key, $default = '' ) {
    $saved = direktolog_core_settings();
    return ( isset( $saved[ $key ] ) && '' !== $saved[ $key ] ) ? $saved[ $key ] : $default;
}

/* =========================================================================
 * Saving
 * ====================================================================== */

function direktolog_core_register() {
    register_setting( 'direktolog_core_group', DIREKTOLOG_CORE_OPTION, array( 'sanitize_callback' => 'direktolog_core_sanitize' ) );
}
add_action( 'admin_init', 'direktolog_core_register' );

/**
 * Every admin screen posts only its own fields (marked with _page). Everything else that is already saved stays as it is,
 * so saving one screen can never wipe the settings of another. A call without _page (a script, WP-CLI) changes only the keys it passes.
 */
function direktolog_core_sanitize( $input ) {
    $input  = is_array( $input ) ? $input : array();
    $old    = get_option( DIREKTOLOG_CORE_OPTION, array() );
    $output = is_array( $old ) ? $old : array();
    $pages  = direktolog_core_pages();
    $slug   = isset( $input['_page'] ) ? sanitize_key( $input['_page'] ) : '';
    $form   = ( '' !== $slug && isset( $pages[ $slug ] ) );

    if ( $form ) {
        $scope     = direktolog_core_scope( $slug );
        $fields    = $scope['fields'];
        $text_keys = $scope['text_keys'];
        $has_extra = $scope['extras'];
    } else {
        $fields    = direktolog_core_all_fields();
        $text_keys = direktolog_core_text_keys();
        $has_extra = true;
    }

    foreach ( $fields as $key => $def ) {
        if ( ! $form && ( ! isset( $input[ $key ] ) || ! is_scalar( $input[ $key ] ) ) ) {
            continue; /* испорченное значение в файле настроек ({"apk_url": [...]}) не стирает сохранённое */
        }
        /* WordPress has already removed the slashes before this function runs. Numbers (page ids saved by a script) are kept as they are. */
        $raw = isset( $input[ $key ] ) ? $input[ $key ] : '';
        $raw = is_scalar( $raw ) ? trim( (string) $raw ) : '';
        switch ( $def[1] ) {
            case 'url':
                $output[ $key ] = esc_url_raw( $raw );
                break;
            case 'email':
                $mail = sanitize_email( $raw );
                if ( '' !== $raw && '' === $mail ) {
                    /* A typo ("info@pixelredact" without ".com") must not silently erase the address: the old one stays and the owner is told. */
                    $mail = isset( $old[ $key ] ) ? (string) $old[ $key ] : '';
                    if ( function_exists( 'add_settings_error' ) ) {
                        add_settings_error( DIREKTOLOG_CORE_OPTION, 'bad_' . $key, sprintf( 'Адрес «%s» не похож на email (поле «%s»). Сохранён прежний адрес — проверьте написание.', esc_html( $raw ), esc_html( $def[0] ) ), 'error' );
                    }
                }
                $output[ $key ] = $mail;
                break;
            case 'checkbox':
                /* A ticked box is sent as "1"; an unticked box is simply absent, which only counts inside the real form. */
                $output[ $key ] = empty( $input[ $key ] ) ? '0' : '1';
                break;
            case 'page':
                $output[ $key ] = absint( $raw );
                break;
            case 'select':
                /* Only a value from the list of choices (the list is the fourth item of the field definition). */
                $choices        = ( isset( $def[3] ) && is_array( $def[3] ) ) ? $def[3] : array();
                $output[ $key ] = isset( $choices[ $raw ] ) ? $raw : (string) key( $choices );
                break;
            case 'id_numeric':
                /* The whole Meta Pixel code pasted instead of the number: take the id from fbq('init', '…'). Otherwise the longest
                   run of digits (gluing all digits of a snippet together would give a wrong id). */
                if ( preg_match( '/fbq\(\s*[\'"]init[\'"]\s*,\s*[\'"]?(\d{5,20})/', $raw, $m ) ) {
                    $output[ $key ] = $m[1];
                } elseif ( preg_match( '/^[\d\s.\-]*$/', $raw ) ) {
                    $output[ $key ] = preg_replace( '/\D/', '', $raw ); /* "1234 5678 9012" typed with spaces */
                } elseif ( preg_match_all( '/\d+/', $raw, $m ) && $m[0] ) {
                    usort( $m[0], function ( $a, $b ) { return strlen( $b ) - strlen( $a ); } );
                    $output[ $key ] = $m[0][0];
                } else {
                    $output[ $key ] = '';
                }
                break;
            case 'token':
                /* The whole meta tag pasted: keep only what is inside content="…". */
                if ( preg_match( '/content\s*=\s*["\']([^"\']+)["\']/i', $raw, $m ) ) {
                    $raw = $m[1];
                }
                $output[ $key ] = preg_replace( '/[^A-Za-z0-9_-]/', '', $raw );
                break;
            case 'id_google':
                /* "g-abc123", or the id inside a pasted gtag snippet / URL. */
                $output[ $key ] = preg_match( '/\b((?:G|AW)-[A-Z0-9]+(?:-[A-Z0-9]+)*)\b/i', $raw, $m ) ? strtoupper( $m[1] ) : '';
                if ( '' !== $raw && '' === $output[ $key ] ) {
                    /* Как с email: нераспознанное значение не стирает рабочий тег, остаётся прежний */
                    $output[ $key ] = isset( $old[ $key ] ) ? (string) $old[ $key ] : '';
                    if ( function_exists( 'add_settings_error' ) ) {
                        add_settings_error( DIREKTOLOG_CORE_OPTION, 'bad_' . $key, 'Google tag ID не распознан: нужен вид G-XXXXXXXXXX или AW-XXXXXXXXX (GTM-… — это контейнер Tag Manager, он сюда не подходит).' . ( '' !== $output[ $key ] ? ' Сохранён прежний: ' . esc_html( $output[ $key ] ) . '.' : '' ), 'error' );
                    }
                }
                break;
            case 'textarea':
                $output[ $key ] = sanitize_textarea_field( $raw );
                break;
            default:
                $output[ $key ] = sanitize_text_field( $raw );
        }
    }

    /* Extra footer items: a list of rows, empty rows are dropped, so deleting a row in the admin really removes it. */
    if ( $has_extra && ( $form || ( isset( $input['extras'] ) && is_array( $input['extras'] ) ) ) ) { /* испорченное значение в файле настроек не стирает пункты */
        $extras = array();
        if ( isset( $input['extras'] ) && is_array( $input['extras'] ) ) {
            foreach ( $input['extras'] as $row ) {
                if ( ! is_array( $row ) ) {
                    continue;
                }
                $col = isset( $row['col'] ) ? sanitize_key( $row['col'] ) : '';
                if ( ! in_array( $col, array( 'company', 'contacts', 'links', 'social' ), true ) ) {
                    continue;
                }
                $label = isset( $row['label'] ) ? sanitize_text_field( $row['label'] ) : '';
                $value = isset( $row['value'] ) && is_scalar( $row['value'] ) ? trim( (string) $row['value'] ) : '';
                /* "instagram.com/name" typed without https:// in the links / social columns is still a link. */
                if ( in_array( $col, array( 'links', 'social' ), true ) && preg_match( '#^(www\.)?[a-z0-9-]+(\.[a-z0-9-]+)+(/\S*)?$#i', $value ) ) {
                    $value = 'https://' . $value;
                }
                $value = preg_match( '#^(https?://|mailto:|tel:)#i', $value ) ? esc_url_raw( $value, array( 'http', 'https', 'mailto', 'tel' ) ) : sanitize_text_field( $value );
                if ( '' === $label && '' === $value ) {
                    continue;
                }
                $extras[] = array( 'col' => $col, 'label' => $label, 'value' => $value );
            }
        }
        $output['extras'] = $extras;
    }

    /* Text overrides per language: only non-empty values are stored, so a cleared field falls back to the built-in text. */
    if ( $text_keys && ( $form || isset( $input['texts'] ) ) ) {
        $texts = ( isset( $output['texts'] ) && is_array( $output['texts'] ) ) ? $output['texts'] : array();
        foreach ( array( 'ru' ) as $lang ) {
            foreach ( $text_keys as $tk ) {
                if ( ! isset( $input['texts'][ $lang ][ $tk ] ) ) {
                    continue;
                }
                $v = sanitize_textarea_field( $input['texts'][ $lang ][ $tk ] );
                if ( '' !== trim( $v ) ) {
                    $texts[ $lang ][ $tk ] = $v;
                } else {
                    unset( $texts[ $lang ][ $tk ] );
                }
            }
            if ( isset( $texts[ $lang ] ) && ! $texts[ $lang ] ) {
                unset( $texts[ $lang ] );
            }
        }
        $output['texts'] = $texts;
    }

    return $output;
}

/* =========================================================================
 * Shortcodes used inside the legal pages (they always show the current settings)
 * [direktolog field="company"]  [direktolog field="retention" default="…"]
 * [direktolog_if field="data_policy"]…[/direktolog_if]
 * ====================================================================== */

function direktolog_core_field_text( $field ) {
    switch ( $field ) {
        case 'site':
            return home_url( '/' );
        case 'domain':
            $host = wp_parse_url( home_url( '/' ), PHP_URL_HOST );
            return $host ? $host : '';
        case 'operator':
            $c = direktolog_core_value( 'company' );
            return $c ? $c : direktolog_core_value( 'brand', 'Директолог' );
        case 'ads_enabled':
            return ( direktolog_core_value( 'metrika_id' ) || direktolog_core_value( 'meta_pixel_id' ) || direktolog_core_value( 'google_tag_id' ) ) ? '1' : '';
        case 'brand':
            return direktolog_core_value( 'brand', 'Директолог' );
        case 'reg_full': /* «ОГРН 1234…»: подпись не дублируется, если владелец уже написал её в поле */
        case 'tax_full':
            $v   = trim( (string) direktolog_core_value( 'reg_full' === $field ? 'reg_number' : 'tax_id' ) );
            $lbl = 'reg_full' === $field ? ( preg_match( '/^\d{15}$/', $v ) ? 'ОГРНИП' : 'ОГРН' ) : 'ИНН'; /* 15 цифр — ОГРНИП предпринимателя */
            return '' === $v ? '' : ( preg_match( '/^\s*(ОГРН|ИНН)/iu', $v ) ? $v : $lbl . ' ' . $v );
        case 'reqs_full': /* «ОГРН …, ИНН …»: только заполненные, без висящей запятой */
            return implode( ', ', array_filter( array( direktolog_core_field_text( 'reg_full' ), direktolog_core_field_text( 'tax_full' ) ), 'strlen' ) );
        case 'consent_on': /* баннер согласия на cookie показывается (включён и есть что спрашивать) */
        case 'consent_off':
            $ads = ( direktolog_core_value( 'metrika_id' ) || direktolog_core_value( 'meta_pixel_id' ) || direktolog_core_value( 'google_tag_id' ) );
            $on  = $ads && '0' !== (string) direktolog_core_value( 'consent', '1' );
            return ( 'consent_on' === $field ? $on : ( $ads && ! $on ) ) ? '1' : '';
        default:
            /* Только простые поля настроек (не тексты, не списки и не служебные значения) */
            $fields = direktolog_core_all_fields();
            if ( ! isset( $fields[ $field ] ) || in_array( $fields[ $field ][1], array( 'checkbox', 'page' ), true ) ) {
                return '';
            }
            $v = direktolog_core_value( $field );
            return is_scalar( $v ) ? (string) $v : '';
    }
}

function direktolog_core_sc_field( $atts ) {
    $a = shortcode_atts( array( 'field' => '', 'default' => '' ), $atts, 'direktolog' );
    $v = direktolog_core_field_text( sanitize_key( $a['field'] ) );
    if ( '' === $v ) {
        $v = $a['default'];
    }
    if ( in_array( $a['field'], array( 'domain', 'site', 'email' ), true ) ) {
        return '<span style="white-space:nowrap">' . esc_html( $v ) . '</span>'; /* адрес не рвётся по дефису */
    }
    return nl2br( esc_html( $v ) );
}
add_shortcode( 'direktolog', 'direktolog_core_sc_field' );

function direktolog_core_sc_if( $atts, $content = '' ) {
    $a = shortcode_atts( array( 'field' => '' ), $atts, 'direktolog_if' );
    return '' !== direktolog_core_field_text( sanitize_key( $a['field'] ) ) ? do_shortcode( $content ) : '';
}
add_shortcode( 'direktolog_if', 'direktolog_core_sc_if' );
/* WordPress cannot nest a shortcode inside itself, so the legal texts use a second name for the inner level. */
add_shortcode( 'direktolog_if2', 'direktolog_core_sc_if' );

/* =========================================================================
 * Legal pages (Russian, Azerbaijani, Armenian)
 * The three pages hold one shortcode, [direktolog_legal doc="privacy"], which prints the text in the visitor's language.
 * The texts live in legal-templates.php. They are generic starting texts, not legal advice:
 * have a lawyer of your country check them. To write a page by hand, replace the shortcode with your own text.
 * ====================================================================== */

require_once __DIR__ . '/legal-templates.php';
require_once __DIR__ . '/setup.php'; /* «Настройка сайта»: WordPress одной кнопкой и перенос настроек файлом */

function direktolog_core_legal_templates() {
    $texts = direktolog_core_legal_texts();
    $out   = array();
    foreach ( array( 'privacy' => 'privacy-policy', 'terms' => 'terms', 'cookies' => 'cookies', 'consent' => 'personal-data-consent' ) as $key => $slug ) {
        $out[ $key ] = array(
            'title'   => $texts['ru'][ $key ]['title'],
            'slug'    => $slug,
            'content' => '[direktolog_legal doc="' . $key . '"]',
        );
    }
    return $out;
}

/** Language of the visitor (the theme decides it); Russian when the theme is not active. */
function direktolog_core_current_lang() {
    $lang = function_exists( 'direktolog_lang' ) ? direktolog_lang() : 'ru';
    return 'ru' === $lang ? $lang : 'ru'; /* пока один язык */
}

function direktolog_core_sc_legal( $atts ) {
    $a     = shortcode_atts( array( 'doc' => 'privacy' ), $atts, 'direktolog_legal' );
    $doc   = sanitize_key( $a['doc'] );
    $texts = direktolog_core_legal_texts();
    $lang  = direktolog_core_current_lang();
    if ( isset( $texts[ $lang ][ $doc ] ) ) {
        return do_shortcode( $texts[ $lang ][ $doc ]['content'] );
    }
    return isset( $texts['ru'][ $doc ] ) ? do_shortcode( $texts['ru'][ $doc ]['content'] ) : '';
}
add_shortcode( 'direktolog_legal', 'direktolog_core_sc_legal' );

/* The page title follows the language too (heading, browser tab, menus). Admin screens keep the Russian title. */
function direktolog_core_legal_title( $title, $post_id = 0 ) {
    if ( is_admin() || ! $post_id ) {
        return $title;
    }
    $lang = direktolog_core_current_lang();
    if ( 'ru' === $lang ) {
        return $title;
    }
    $texts = direktolog_core_legal_texts();
    foreach ( array( 'privacy', 'terms', 'cookies', 'consent' ) as $key ) {
        if ( (int) direktolog_core_value( 'page_' . $key ) === (int) $post_id && isset( $texts[ $lang ][ $key ] ) ) {
            return $texts[ $lang ][ $key ]['title'];
        }
    }
    return $title;
}
add_filter( 'the_title', 'direktolog_core_legal_title', 10, 2 );

/* The browser tab title is built from a different filter than the heading. */
function direktolog_core_legal_doc_title( $parts ) {
    if ( is_admin() || ! is_singular( 'page' ) ) {
        return $parts;
    }
    $translated = direktolog_core_legal_title( isset( $parts['title'] ) ? $parts['title'] : '', get_queried_object_id() );
    if ( $translated ) {
        $parts['title'] = $translated;
    }
    return $parts;
}
add_filter( 'document_title_parts', 'direktolog_core_legal_doc_title' );

/**
 * Removes the sample content WordPress installs ("Hello world!" post, the draft privacy-policy page) so it cannot
 * appear in search results, and points WordPress at our privacy page. Only untouched default content is removed.
 */
function direktolog_core_tidy_defaults() {
    $hello = get_post( 1 );
    if ( $hello && 'post' === $hello->post_type && 'hello-world' === $hello->post_name && $hello->post_modified === $hello->post_date && false !== stripos( $hello->post_content, 'WordPress' ) ) {
        wp_delete_post( 1, true );
    }
    $old = (int) get_option( 'wp_page_for_privacy_policy' );
    $our = (int) direktolog_core_value( 'page_privacy' );
    if ( $old && $our && $old !== $our ) {
        $draft = get_post( $old );
        if ( $draft && 'draft' === $draft->post_status && false !== strpos( $draft->post_content, 'privacy-policy-tutorial' ) ) {
            wp_delete_post( $old, true );
        }
    }
    if ( $our && 'publish' === get_post_status( $our ) ) {
        update_option( 'wp_page_for_privacy_policy', $our );
        $post = get_post( $our );
        /* Только хвост «-2», «-3» (адрес был занят черновиком WordPress) и только если чистый адрес свободен:
           свой адрес, выбранный владельцем, не меняется, и страница не переименовывается при каждом запуске */
        if ( $post && preg_match( '/^privacy-policy-\d+$/', $post->post_name ) && ! get_page_by_path( 'privacy-policy', OBJECT, 'page' ) ) {
            wp_update_post( array( 'ID' => $our, 'post_name' => 'privacy-policy' ) );
        }
    }
}

/**
 * Старые адреса документов вида /privacy-policy-3/ (от прежних установок) ведут на текущую страницу с кодом 301:
 * WordPress сам такие адреса для страниц не запоминает, а в поиске и в чужих ссылках они могли остаться.
 */
function direktolog_core_legal_old_urls() {
    if ( ! is_404() ) {
        return;
    }
    $uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore
    $path = trim( (string) wp_parse_url( $uri, PHP_URL_PATH ), '/' );
    $home = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
    if ( '' !== $home && 0 === strpos( $path . '/', $home . '/' ) ) {
        $path = trim( substr( $path, strlen( $home ) ), '/' ); /* сайт в подпапке */
    }
    foreach ( direktolog_core_legal_templates() as $key => $tpl ) {
        /* Только адрес первого уровня (или /ru/…): /blog/cookies-12/ к документам отношения не имеет */
        if ( ! preg_match( '#^(?:[a-z]{2}/)?' . preg_quote( $tpl['slug'], '#' ) . '-\d+$#', $path ) ) {
            continue;
        }
        /* Только своя страница: внешний адрес из настроек wp_safe_redirect заменил бы на вход в админку */
        $id  = (int) direktolog_core_value( 'page_' . $key );
        $url = ( $id && 'publish' === get_post_status( $id ) ) ? get_permalink( $id ) : '';
        if ( $url ) {
            $query = (string) wp_parse_url( $uri, PHP_URL_QUERY );
            wp_safe_redirect( $url . ( '' !== $query ? ( false === strpos( $url, '?' ) ? '?' : '&' ) . $query : '' ), 301 );
            exit;
        }
    }
}
add_action( 'template_redirect', 'direktolog_core_legal_old_urls', 1 );

/** Public URL of a legal page: an external link wins, otherwise the chosen WordPress page. */
function direktolog_core_page_url( $key ) {
    $url = direktolog_core_value( $key . '_url' );
    if ( $url ) {
        return $url;
    }
    $id = (int) direktolog_core_value( 'page_' . $key );
    return ( $id && 'publish' === get_post_status( $id ) ) ? (string) get_permalink( $id ) : '';
}

/** [direktolog_link page="privacy" text="…"] — a link to a legal page, or plain text if the page does not exist yet. */
function direktolog_core_sc_link( $atts ) {
    $a   = shortcode_atts( array( 'page' => 'privacy', 'text' => '' ), $atts, 'direktolog_link' );
    $key = sanitize_key( $a['page'] );
    $url = direktolog_core_page_url( $key );
    $tpl = direktolog_core_legal_templates();
    /* Без text= ссылка не должна стать пустым <a>: подписью служит название документа */
    $txt = esc_html( '' !== trim( (string) $a['text'] ) ? $a['text'] : ( isset( $tpl[ $key ] ) ? $tpl[ $key ]['title'] : '' ) );
    return $url ? '<a href="' . esc_url( $url ) . '">' . $txt . '</a>' : $txt;
}
add_shortcode( 'direktolog_link', 'direktolog_core_sc_link' );
/* =========================================================================
 * Creating the pages
 * ====================================================================== */

function direktolog_core_create_pages( $only = array() ) {
    $settings = direktolog_core_settings();
    $created  = 0;
    foreach ( direktolog_core_legal_templates() as $key => $tpl ) {
        if ( $only && ! in_array( $key, $only, true ) ) {
            continue;
        }
        $field = 'page_' . $key;
        $id    = isset( $settings[ $field ] ) ? (int) $settings[ $field ] : 0;
        if ( ( $id && 'publish' === get_post_status( $id ) ) || ! empty( $settings[ $key . '_url' ] ) ) {
            continue; /* своя страница есть или документ лежит по внешней ссылке */
        }
        /* A page made by an earlier install (the plugin was removed and added again) is reused, so no "-2", "-3" copies appear. */
        global $wpdb;
        $found = (int) $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status = 'publish' AND post_content LIKE %s ORDER BY ID ASC LIMIT 1", '%' . $wpdb->esc_like( '[direktolog_legal doc="' . $key . '"' ) . '%' ) ); // phpcs:ignore
        if ( $found ) {
            $settings[ $field ] = $found;
            continue;
        }
        $new = wp_insert_post(
            array(
                'post_type'    => 'page',
                'post_status'  => 'publish',
                'post_title'   => $tpl['title'],
                'post_name'    => $tpl['slug'],
                'post_content' => $tpl['content'],
            )
        );
        if ( $new && ! is_wp_error( $new ) ) {
            $settings[ $field ] = (int) $new;
            ++$created;
        }
    }
    if ( empty( $settings['legal_updated'] ) ) {
        $settings['legal_updated'] = date_i18n( 'd.m.Y' );
    }
    update_option( DIREKTOLOG_CORE_OPTION, $settings );
    direktolog_core_tidy_defaults();
    return $created;
}

/** Writes the multilingual shortcode into the three legal pages again (replaces older single-language texts). */
function direktolog_core_reset_pages() {
    $settings = direktolog_core_settings();
    $count    = 0;
    foreach ( direktolog_core_legal_templates() as $key => $tpl ) {
        $id = isset( $settings[ 'page_' . $key ] ) ? (int) $settings[ 'page_' . $key ] : 0;
        if ( $id && 'publish' === get_post_status( $id ) ) {
            wp_update_post( array( 'ID' => $id, 'post_content' => $tpl['content'] ) );
            ++$count;
        }
    }
    direktolog_core_tidy_defaults();
    return $count;
}

/**
 * One-time upgrade: pages created by an older plugin version hold a single-language text (and a broken shortcode tag).
 * Pages that still contain the old, untouched template are switched to the three-language version.
 */
function direktolog_core_migrate() {
    /* admin_init срабатывает и для запросов посетителей к admin-ajax.php / admin-post.php: только администратор */
    if ( '2' === (string) get_option( 'direktolog_core_legal_v' ) || ! current_user_can( 'manage_options' ) || wp_doing_ajax() ) {
        return;
    }
    $settings = direktolog_core_settings();
    foreach ( direktolog_core_legal_templates() as $key => $tpl ) {
        $id = isset( $settings[ 'page_' . $key ] ) ? (int) $settings[ 'page_' . $key ] : 0;
        if ( ! $id ) {
            continue;
        }
        $post = get_post( $id );
        if ( $post && false === strpos( $post->post_content, '[direktolog_legal' ) && false !== strpos( $post->post_content, '[direktolog field="domain"]' ) ) {
            wp_update_post( array( 'ID' => $id, 'post_content' => $tpl['content'] ) );
        }
    }
    direktolog_core_tidy_defaults();
    update_option( 'direktolog_core_legal_v', '2' );
}
add_action( 'admin_init', 'direktolog_core_migrate', 30 ); /* in the admin only: no visitor request ever deletes or rewrites a page */

function direktolog_core_activate() {
    if ( function_exists( 'direktolog_setup_once' ) ) {
        /* Настройка WordPress сразу при включении плагина. Документы создаёт только первая (полная) настройка:
           при повторном включении скрытая или удалённая владельцем страница не возвращается и не появляется копия «-2». */
        direktolog_setup_once();
        return;
    }
    direktolog_core_create_pages();
}
register_activation_hook( __FILE__, 'direktolog_core_activate' );

function direktolog_core_handle_reset_pages() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( 'Недостаточно прав.' );
    }
    check_admin_referer( 'direktolog_reset_pages' );
    $n = direktolog_core_reset_pages();
    wp_safe_redirect( admin_url( 'admin.php?page=direktolog-legal&reset=' . (int) $n ) );
    exit;
}
add_action( 'admin_post_direktolog_reset_pages', 'direktolog_core_handle_reset_pages' );

function direktolog_core_handle_create_pages() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( 'Недостаточно прав.' );
    }
    check_admin_referer( 'direktolog_create_pages' );
    $n = direktolog_core_create_pages();
    wp_safe_redirect( admin_url( 'admin.php?page=direktolog-legal&created=' . (int) $n ) );
    exit;
}
add_action( 'admin_post_direktolog_create_pages', 'direktolog_core_handle_create_pages' );

/* =========================================================================
 * Checklist: what an ad platform expects to find
 * ====================================================================== */

function direktolog_core_checklist() {
    $s   = direktolog_core_settings();
    $has = function ( $k ) use ( $s ) {
        return ! empty( $s[ $k ] );
    };
    $page = function ( $key ) use ( $s, $has ) {
        if ( $has( $key . '_url' ) ) {
            return true;
        }
        $id = isset( $s[ 'page_' . $key ] ) ? (int) $s[ 'page_' . $key ] : 0;
        return $id && 'publish' === get_post_status( $id );
    };
    $has_link = function ( $url ) {
        return '' !== (string) $url && 0 !== strpos( (string) $url, '#' );
    };
    $dl_ok = $has_link( isset( $s['apk_url'] ) ? $s['apk_url'] : '' );
    return array(
        array( 'Ссылка на скачивание приложения', $dl_ok, true, 'download' ),
        array( 'Цена приложения (ответ на вопрос «Сколько стоит?»)', $has( 'app_price' ), true, 'download' ),
        array( 'Версия, размер файла и нужная версия Android', $has( 'app_version' ) && $has( 'app_size' ) && $has( 'app_android' ), false, 'download' ),
        array( 'Юридическое название компании', $has( 'company' ), true, 'company' ),
        array( 'Юридический адрес', $has( 'address' ), true, 'company' ),
        array( 'Email для связи', $has( 'email' ), true, 'company' ),
        array( 'Политика конфиденциальности (страница или ссылка)', $page( 'privacy' ), true, 'legal' ),
        array( 'Условия использования', $page( 'terms' ), true, 'legal' ),
        array( 'Политика cookies', $page( 'cookies' ), true, 'legal' ),
        array( 'Согласие на обработку персональных данных (ссылка у галочек в формах)', $page( 'consent' ), true, 'legal' ),
        array( 'Регистрационный номер', $has( 'reg_number' ), false, 'company' ),
        array( 'Описание обработки данных рекламного кабинета', $has( 'data_policy' ), true, 'legal' ),
        array( 'Дата обновления политик', $has( 'legal_updated' ), false, 'legal' ),
        array( 'Яндекс Метрика (номер счётчика)', $has( 'metrika_id' ), false, 'ads' ),
        array( 'Meta Pixel ID (если рекламируетесь в Meta)', $has( 'meta_pixel_id' ), false, 'ads' ),
        array( 'Подтверждение домена в Meta', $has( 'fb_domain_verify' ), false, 'ads' ),
    );
}

/** Published pages that look like legal pages (same title or slug) but are not the ones chosen in the settings. */
function direktolog_core_stray_pages() {
    $s      = direktolog_core_settings();
    $chosen = array();
    foreach ( array( 'privacy', 'terms', 'cookies', 'consent' ) as $k ) {
        $chosen[] = isset( $s[ 'page_' . $k ] ) ? (int) $s[ 'page_' . $k ] : 0;
    }
    $titles = array();
    foreach ( direktolog_core_legal_templates() as $tpl ) {
        $titles[] = $tpl['title'];
    }
    $out = array();
    foreach ( get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'numberposts' => 50 ) ) as $p ) {
        if ( in_array( (int) $p->ID, $chosen, true ) ) {
            continue;
        }
        if ( in_array( $p->post_title, $titles, true ) || preg_match( '/^(privacy-policy|terms|cookies|personal-data-consent)(-\d+)?$/', $p->post_name ) ) {
            $out[] = $p;
        }
    }
    return $out;
}

/* Warnings at the top of every admin screen: things that break the site's only job (the download) or confuse search engines. */
function direktolog_core_notices() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }
    /* Только в консоли и на экранах Директолога: на остальных экранах админки лишние запросы и шум не нужны */
    $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
    /* «Простые» адреса (?p=123): адреса темы /ru/, /ios/, /support/, /download/, /app/ отдают главную или 404, формы не отправляются.
       Предупреждаем и на экране «Постоянные ссылки», где их обычно и переключают. */
    if ( '' === (string) get_option( 'permalink_structure' ) && 'direktolog-theme' === get_template() && ( ! $screen || in_array( $screen->id, array( 'dashboard', 'options-permalink' ), true ) || false !== strpos( (string) $screen->id, 'direktolog' ) ) ) {
        echo '<div class="notice notice-error"><p><b>Директолог:</b> выбраны простые адреса (?p=123). Страницы /ru/, /ios/, /download/, /support/ и переход по QR-коду (/app/) сейчас не работают, формы не отправляются. Выберите «Название записи» в <a href="' . esc_url( admin_url( 'options-permalink.php' ) ) . '">Настройки → Постоянные ссылки</a> и сохраните.</p></div>';
    }
    if ( $screen && 'dashboard' !== $screen->id && false === strpos( (string) $screen->id, 'direktolog' ) ) {
        return;
    }
    $s   = direktolog_core_settings();
    $url = isset( $s['apk_url'] ) ? (string) $s['apk_url'] : '';
    if ( '' === $url || 0 === strpos( $url, '#' ) ) {
        echo '<div class="notice notice-error"><p><b>Директолог:</b> не задана ссылка на приложение. Все кнопки «Попробовать» на сайте сейчас никуда не ведут. <a href="' . esc_url( direktolog_core_admin_url( 'direktolog-link' ) ) . '">Указать ссылку</a></p></div>';
    }
    if ( empty( $s['company'] ) || empty( $s['address'] ) ) {
        echo '<div class="notice notice-warning"><p><b>Директолог:</b> не указаны юридическое название и адрес. Политика конфиденциальности сейчас называет оператором данных только бренд, а по закону о персональных данных нужен оператор с реквизитами. <a href="' . esc_url( direktolog_core_admin_url( 'direktolog-company' ) ) . '">Заполнить</a></p></div>';
    }
    $stray = direktolog_core_stray_pages();
    if ( $stray ) {
        $links = array();
        foreach ( $stray as $p ) {
            $links[] = '<a href="' . esc_url( get_edit_post_link( $p->ID ) ) . '">' . esc_html( $p->post_title . ' (/' . $p->post_name . '/)' ) . '</a>';
        }
        echo '<div class="notice notice-warning"><p><b>Директолог:</b> на сайте есть лишние страницы с названиями документов. Поисковики видят их как дубли, а на некоторых вместо текста служебный код. Удалите их (в карту сайта они уже не попадают): ' . implode( ', ', $links ) . '</p></div>'; // phpcs:ignore
    }
}
add_action( 'admin_notices', 'direktolog_core_notices' );

/* =========================================================================
 * Admin page
 * ====================================================================== */

/* One top-level item "Директолог" right after "Comments", with a screen per topic. */
function direktolog_core_menu() {
    add_menu_page( 'Директолог', 'Директолог', 'manage_options', 'direktolog-core', 'direktolog_core_overview', 'dashicons-smartphone', 26 );
    add_submenu_page( 'direktolog-core', 'Обзор — Директолог', 'Обзор', 'manage_options', 'direktolog-core', 'direktolog_core_overview' );
    foreach ( direktolog_core_pages() as $slug => $p ) {
        add_submenu_page( 'direktolog-core', $p['title'] . ' — Директолог', $p['menu'], 'manage_options', $slug, 'direktolog_core_screen' );
    }
}
add_action( 'admin_menu', 'direktolog_core_menu' );

/* The old address (Settings → Директолог) now leads to the new menu. */
function direktolog_core_legacy_redirect() {
    global $pagenow;
    if ( 'options-general.php' === $pagenow && isset( $_GET['page'] ) && 'direktolog-core' === $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification
        wp_safe_redirect( direktolog_core_admin_url( 'direktolog-core' ) );
        exit;
    }
}
add_action( 'admin_init', 'direktolog_core_legacy_redirect' );

function direktolog_core_render_field( $key, $def ) {
    $settings = direktolog_core_settings();
    $value    = isset( $settings[ $key ] ) ? $settings[ $key ] : ( 'checkbox' === $def[1] ? '1' : '' );
    $id       = 'direktolog-' . $key;
    $name     = DIREKTOLOG_CORE_OPTION . '[' . $key . ']';
    $ph       = isset( $def[3] ) ? $def[3] : '';

    echo '<div class="direktolog-field"><label for="' . esc_attr( $id ) . '"><strong>' . esc_html( $def[0] ) . '</strong></label>';
    if ( 'textarea' === $def[1] ) {
        echo '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="3" placeholder="' . esc_attr( $ph ) . '">' . esc_textarea( $value ) . '</textarea>';
    } elseif ( 'checkbox' === $def[1] ) {
        echo '<label class="direktolog-check"><input id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" type="checkbox" value="1" ' . checked( $value, '1', false ) . '> Показывать</label>';
    } elseif ( 'select' === $def[1] ) {
        $choices = ( isset( $def[3] ) && is_array( $def[3] ) ) ? $def[3] : array();
        $value   = ( '' !== $value && isset( $choices[ $value ] ) ) ? $value : (string) key( $choices );
        echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
        foreach ( $choices as $choice => $label ) {
            echo '<option value="' . esc_attr( $choice ) . '"' . selected( $value, (string) $choice, false ) . '>' . esc_html( $label ) . '</option>';
        }
        echo '</select>';
    } elseif ( 'page' === $def[1] ) {
        wp_dropdown_pages(
            array(
                'name'              => $name,
                'id'                => $id,
                'selected'          => (int) $value,
                'show_option_none'  => '— не выбрана —',
                'option_none_value' => 0,
            )
        );
    } else {
        $type = 'url' === $def[1] ? 'url' : ( 'email' === $def[1] ? 'email' : 'text' );
        echo '<input id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" type="' . esc_attr( $type ) . '" value="' . esc_attr( $value ) . '" placeholder="' . esc_attr( $ph ) . '">';
        /* Ссылка на приложение: файл можно загрузить прямо сюда, адрес подставится сам */
        if ( 'url' === $def[1] && 0 === strpos( $key, 'apk_url' ) && current_user_can( 'upload_files' ) ) {
            echo '<p class="direktolog-media-row"><button type="button" class="button direktolog-media" data-target="' . esc_attr( $id ) . '" data-title="Файл приложения (.apk)" data-use="Взять ссылку на этот файл">Загрузить или выбрать файл .apk</button></p>';
        }
    }
    if ( ! empty( $def[2] ) ) {
        echo '<p class="description">' . esc_html( $def[2] ) . '</p>';
    }
    echo '</div>';
}

/** Repeater: any number of extra items for the footer. Remove a row with ×, add one with the button. */
function direktolog_core_render_extras() {
    $settings = direktolog_core_settings();
    $rows     = ( isset( $settings['extras'] ) && is_array( $settings['extras'] ) ) ? array_values( $settings['extras'] ) : array();
    $cols     = array(
        'company'  => 'Колонка «Компания»',
        'contacts' => 'Колонка «Контакты»',
        'links'    => 'Колонка «Документы» (ссылка)',
        'social'   => 'Соцсети и мессенджеры (ссылка)',
    );
    $row_html = function ( $i, $row ) use ( $cols ) {
        $name = DIREKTOLOG_CORE_OPTION . '[extras][' . $i . ']';
        $out  = '<div class="direktolog-extra"><select name="' . esc_attr( $name ) . '[col]">';
        foreach ( $cols as $k => $label ) {
            $out .= '<option value="' . esc_attr( $k ) . '"' . selected( isset( $row['col'] ) ? $row['col'] : 'company', $k, false ) . '>' . esc_html( $label ) . '</option>';
        }
        $out .= '</select>';
        $out .= '<input type="text" name="' . esc_attr( $name ) . '[label]" value="' . esc_attr( isset( $row['label'] ) ? $row['label'] : '' ) . '" placeholder="Название, например: Лицензия">';
        $out .= '<input type="text" name="' . esc_attr( $name ) . '[value]" value="' . esc_attr( isset( $row['value'] ) ? $row['value'] : '' ) . '" placeholder="Значение или ссылка (https://…)">';
        $out .= '<button type="button" class="button direktolog-extra-del" title="Удалить пункт" aria-label="Удалить пункт">×</button></div>';
        return $out;
    };
    echo '<p class="description">Добавляйте любые пункты: номер лицензии, WhatsApp, второй email, ссылку на правила возврата. Если значение — ссылка (https://, mailto:, tel:), пункт станет ссылкой. Для «Документов» и «Соцсетей» нужна ссылка. Чтобы удалить пункт, нажмите ×. Пустые строки на сайте не показываются.</p>';
    echo '<div id="direktolog-extras">';
    foreach ( $rows as $i => $row ) {
        echo $row_html( $i, is_array( $row ) ? $row : array() ); // phpcs:ignore WordPress.Security.EscapeOutput
    }
    echo '</div>';
    echo '<template id="direktolog-extra-tpl">' . $row_html( '__I__', array() ) . '</template>'; // phpcs:ignore WordPress.Security.EscapeOutput
    echo '<p><button type="button" class="button" id="direktolog-extra-add">+ Добавить пункт</button></p>';
}

/** Editor for the texts of one screen, per language. Empty = built-in text (shown as the placeholder). */
function direktolog_core_render_texts( $group_names ) {
    $settings = direktolog_core_settings();
    $saved    = ( isset( $settings['texts'] ) && is_array( $settings['texts'] ) ) ? $settings['texts'] : array();
    $defaults = function_exists( 'direktolog_default_copy' ) ? direktolog_default_copy() : array();
    $all      = direktolog_core_text_groups();
    $langs    = array( 'ru' => 'Русский' );
    $long     = array( 'consent', 'final_text', 'seo_desc' );

    echo '<div class="direktolog-box"><p><strong>Как это работает.</strong> Пустое поле — на сайте используется встроенный текст (он виден серым внутри поля). Впишите свой, и он заменит встроенный. Очистите поле — вернётся встроенный.</p></div>';
    echo '<div class="direktolog-langs">';
    $first = true;
    foreach ( $langs as $code => $name ) {
        echo '<button type="button" class="button' . ( $first ? ' button-primary' : '' ) . '" data-lang="' . esc_attr( $code ) . '">' . esc_html( $name ) . '</button> ';
        $first = false;
    }
    echo '</div>';
    $first = true;
    foreach ( $langs as $code => $name ) {
        echo '<div class="direktolog-lang" data-lang-panel="' . esc_attr( $code ) . '"' . ( $first ? '' : ' hidden' ) . '>';
        $n = 0;
        foreach ( $group_names as $group ) {
            if ( ! isset( $all[ $group ] ) ) {
                continue;
            }
            $keys = $all[ $group ];
            $open = ( 0 === $n || 1 === count( $group_names ) ) ? ' open' : '';
            ++$n;
            echo '<details class="direktolog-group"' . $open . '><summary>' . esc_html( $group ) . ' <span>' . count( $keys ) . '</span></summary><div class="direktolog-group-body">';
            foreach ( $keys as $key => $label ) {
                $val = isset( $saved[ $code ][ $key ] ) ? $saved[ $code ][ $key ] : '';
                $ph  = isset( $defaults[ $code ][ $key ] ) ? $defaults[ $code ][ $key ] : '';
                $nm  = DIREKTOLOG_CORE_OPTION . '[texts][' . $code . '][' . $key . ']';
                echo '<div class="direktolog-field"><label for="t-' . esc_attr( $code . '-' . $key ) . '"><strong>' . esc_html( $label ) . '</strong></label>';
                if ( in_array( $key, $long, true ) || preg_match( '/^(a\d|f\d_t|dl_(a\d|s\d|w\d|sub|support)|sp_(a\d|f\d|sub|side_t|form_sub|p_desc|consent|note|ok|err\w*)|ios_(desc|sub|w\d|s\d|a\d|form_sub|note|consent|ok|err\w*|android))$/', $key ) ) {
                    echo '<textarea id="t-' . esc_attr( $code . '-' . $key ) . '" name="' . esc_attr( $nm ) . '" rows="2" placeholder="' . esc_attr( $ph ) . '">' . esc_textarea( $val ) . '</textarea>';
                } else {
                    echo '<input type="text" id="t-' . esc_attr( $code . '-' . $key ) . '" name="' . esc_attr( $nm ) . '" value="' . esc_attr( $val ) . '" placeholder="' . esc_attr( $ph ) . '">';
                }
                echo '</div>';
            }
            echo '</div></details>';
        }
        echo '</div>';
        $first = false;
    }
}

/* ---- Notes at the top of the screens ---- */

function direktolog_core_intro_download() {
    $dl = home_url( '/download/' );
    echo '<div class="direktolog-box"><p><strong>Адрес страницы:</strong> <a href="' . esc_url( $dl ) . '" target="_blank" rel="noopener">' . esc_html( $dl ) . '</a></p>'
        . '<p class="description">Как установить приложение на телефон и почему стоит его скачать. Страницы нет ни в меню, ни в поиске, ни в карте сайта, она закрыта от индексации: попасть на неё можно только по этой ссылке (например, из рекламы или через редирект). Кнопок скачивания на ней нет. Если адрес не открывается, один раз нажмите «Сохранить» в Настройки → Постоянные ссылки.</p></div>';
}

function direktolog_core_intro_support() {
    $sp = home_url( '/support/' );
    echo '<div class="direktolog-box"><p><strong>Адрес страницы:</strong> <a href="' . esc_url( $sp ) . '" target="_blank" rel="noopener">' . esc_html( $sp ) . '</a></p>'
        . '<p class="description">Её тоже нет в меню, поиске и карте сайта, она закрыта от индексации и без кнопок скачивания. Анкета приходит на почту: «Email для анкет со страницы /support» на экране «Компания и контакты» (если пусто — «Email для связи», затем email администратора сайта). Если письма не доходят, проверьте отправку почты на сайте (например, плагином SMTP). Тот же адрес с языком: <code>' . esc_html( home_url( '/ru/support/' ) ) . '</code>.</p></div>';
}

/** What a button does with the saved settings (the same rule the theme uses). Returns [ 'file' | 'page' | 'none', url ]. */
function direktolog_core_download_behaviour( $lang = '' ) {
    $s    = direktolog_core_settings();
    $own  = $lang && ! empty( $s[ 'apk_url_' . $lang ] );
    $url  = trim( (string) ( $own ? $s[ 'apk_url_' . $lang ] : ( isset( $s['apk_url'] ) ? $s['apk_url'] : '' ) ) );
    if ( '' === $url || 0 === strpos( $url, '#' ) ) {
        return array( 'none', $url );
    }
    $mode = isset( $s['apk_mode'] ) ? $s['apk_mode'] : 'auto';
    if ( 'file' === $mode && $own ) {
        $mode = 'auto'; /* a language's own link: the address decides (see the theme) */
    }
    $path = strtolower( (string) parse_url( $url, PHP_URL_PATH ) );
    if ( 'file' === $mode || ( 'page' !== $mode && '.apk' === substr( $path, -4 ) ) ) {
        return array( 'file', $url );
    }
    return array( 'page', $url );
}

function direktolog_core_intro_link() {
    $s      = direktolog_core_settings();
    $labels = array(
        'file' => 'скачивает файл прямо на телефон, страница не меняется',
        'page' => ( isset( $s['apk_target'] ) && 'new' === $s['apk_target'] ) ? 'открывает указанную страницу в новой вкладке' : 'переводит посетителя на указанную страницу',
        'none' => 'пока никуда не ведёт: вставьте ссылку ниже',
    );
    $now   = direktolog_core_download_behaviour();
    $per = '';
    echo '<div class="direktolog-box"><p><strong>Сейчас кнопка ' . esc_html( $labels[ $now[0] ] ) . '.</strong></p>'
        . ( $per ? '<ul style="list-style:disc;margin-left:20px">' . $per . '</ul><p class="description">Для своих ссылок языков режим «Скачать файл сразу» не навязывается: файл .apk скачивается, любая другая ссылка открывается как страница.</p>' : '' )
        . '<p class="description"><strong>На компьютере</strong> кнопка ничего не скачивает: она открывает окно с QR-кодом на эту же ссылку, чтобы человек продолжил на телефоне. Поэтому ссылка лучше короткая (до 60–70 символов), тогда код читается легче.</p>'
        . '<p class="description"><strong>Как настроить.</strong> Вставьте ссылку в первое поле и выберите, что должна делать кнопка.</p>'
        . '<ul class="description" style="list-style:disc;margin-left:20px">'
        . '<li><strong>Файл лежит на этом сайте:</strong> загрузите .apk в «Медиафайлы», скопируйте адрес файла и вставьте сюда. Режим «Автоматически».</li>'
        . '<li><strong>Файл лежит на другом хостинге или в облаке</strong> и ссылка заканчивается на .apk: вставьте её, режим «Автоматически».</li>'
        . '<li><strong>Кнопка должна вести на другую страницу</strong> (страница загрузки на другом сайте, редирект, трекер, ссылка вида Google Drive / Dropbox / Mediafire): вставьте адрес страницы, режим «Перейти на другую страницу». Можно открыть её в новой вкладке и передать рекламные метки.</li>'
        . '</ul>'
        . '<p class="description">Важно: если ссылка ведёт на страницу, а кнопка настроена скачивать файл, браузер скачает саму страницу сайта вместо приложения. Режим «Автоматически» этого не допускает. Проверьте кнопку с телефона после сохранения. Из встроенных браузеров соцсетей и мессенджеров файлы иногда не скачиваются: надёжнее вести на страницу, где человека просят открыть ссылку в Chrome.</p></div>';
}

function direktolog_core_intro_ios() {
    $ios_url = home_url( '/ios/' );
    echo '<div class="direktolog-box"><p><strong>Адрес страницы:</strong> <a href="' . esc_url( $ios_url ) . '" target="_blank" rel="noopener">' . esc_html( $ios_url ) . '</a></p>'
        . '<p class="description">Сообщает, что версия для iPhone в планах, и собирает email для письма о выходе. Эта страница открыта для поисковиков и ссылок. Тот же адрес с языком: <code>' . esc_html( home_url( '/ru/ios/' ) ) . '</code>. Адреса из формы приходят письмом на «Email для анкет со страницы /support» (экран «Компания и контакты»). Ссылку «Скоро на iPhone» в шапке сайта и внизу страницы можно убрать галочкой ниже, в блоке «Страница /ios — блоки». Текущий этап запуска («Планирование», «Разработка», «Проверка в App Store», «Релиз») выбирается на этом экране.</p></div>';
}

function direktolog_core_intro_legal() {
    $url   = wp_nonce_url( admin_url( 'admin-post.php?action=direktolog_create_pages' ), 'direktolog_create_pages' );
    $reset = wp_nonce_url( admin_url( 'admin-post.php?action=direktolog_reset_pages' ), 'direktolog_reset_pages' );
    echo '<div class="direktolog-box"><p><strong>Не знаете, с чего начать?</strong> Нажмите — на сайте появятся четыре страницы с готовыми текстами: политика конфиденциальности, условия, cookies и согласие на обработку персональных данных. Название компании, адрес и email подставляются автоматически с экрана «Компания и контакты».</p>'
        . '<p><a class="button button-primary" href="' . esc_url( $url ) . '">Создать страницы</a> '
        . '<a class="button" href="' . esc_url( $reset ) . '" onclick="return confirm(\'Тексты четырёх страниц будут заменены на шаблонные. Ваши правки на этих страницах пропадут. Продолжить?\');">Обновить тексты</a></p>'
        . '<p class="description">Это шаблоны общего вида, а не юридическая консультация: покажите их юристу вашей страны. «Обновить тексты» нужно, если страницы были созданы старой версией плагина. Чтобы написать страницу вручную, замените в ней строку <code>[direktolog_legal doc="privacy"]</code> своим текстом.</p></div>';
}

/* ---- Overview ---- */

function direktolog_core_overview() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }
    echo '<div class="wrap direktolog-admin"><h1>Директолог: обзор</h1>';
    echo '<p class="direktolog-lead">Здесь всё, что можно менять на сайте. Выберите нужный раздел в меню слева («Директолог») или на карточках ниже.</p>';

    $items = direktolog_core_checklist();
    $todo  = 0;
    foreach ( $items as $it ) {
        if ( $it[2] && ! $it[1] ) {
            ++$todo;
        }
    }
    echo '<div class="direktolog-check-box' . ( $todo ? '' : ' is-done' ) . '"><h2>' . ( $todo ? 'Осталось заполнить для рекламы: ' . (int) $todo : 'Всё обязательное заполнено ✓' ) . '</h2><ul>';
    foreach ( $items as $it ) {
        $mark  = $it[1] ? '<span class="ok">✓</span>' : ( $it[2] ? '<span class="no">✗</span>' : '<span class="opt">○</span>' );
        $label = esc_html( $it[0] ) . ( $it[2] ? '' : ' <em>(желательно)</em>' );
        echo '<li>' . $mark . ' ' . ( $it[1] ? $label : '<a href="' . esc_url( direktolog_core_admin_url( direktolog_core_tab_slug( $it[3] ) ) ) . '">' . $label . '</a>' ) . '</li>';
    }
    echo '</ul></div>';

    $setup_left = 0;
    foreach ( direktolog_setup_steps() as $st ) {
        $setup_left += $st[1] ? 0 : 1;
    }
    if ( $setup_left ) {
        echo '<div class="direktolog-box"><p><strong>WordPress ещё не настроен под сайт:</strong> не сделано шагов: ' . (int) $setup_left . '. <a class="button button-primary" href="' . esc_url( direktolog_core_admin_url( 'direktolog-setup' ) ) . '">Настроить одной кнопкой</a></p></div>';
    }
    echo '<h2 class="direktolog-h2">Что где менять</h2><div class="direktolog-cards">';
    foreach ( direktolog_core_pages() as $slug => $p ) {
        echo '<a class="direktolog-card" href="' . esc_url( direktolog_core_admin_url( $slug ) ) . '"><strong>' . esc_html( $p['menu'] ) . '</strong><span>' . esc_html( $p['desc'] ) . '</span></a>';
    }
    echo '</div>';

    echo '<h2 class="direktolog-h2">Ссылка для рекламы</h2><div class="direktolog-box"><ul>'
        . '<li>Директ и другие каналы: <code>' . esc_html( home_url( '/ru/' ) ) . '</code> (можно добавить метки: <code>?utm_source=yandex&amp;utm_campaign=…</code>)</li></ul>'
        . '<p class="description">Вставляйте ссылку в поле «Ссылка» объявления. В адреса с <code>yclid</code> и <code>utm_*</code> счётчик Метрики сам подхватит источник. Не ведите рекламу на скрытые страницы /download и /support: у них нет кнопки скачивания и они закрыты от индексации.</p></div>';

    echo '<h2 class="direktolog-h2">Адреса страниц</h2><div class="direktolog-box"><ul>'
        . '<li>Главная: <a href="' . esc_url( home_url( '/' ) ) . '" target="_blank" rel="noopener">' . esc_html( home_url( '/' ) ) . '</a></li>'
        . '<li>iPhone (открытая): <a href="' . esc_url( home_url( '/ios/' ) ) . '" target="_blank" rel="noopener">' . esc_html( home_url( '/ios/' ) ) . '</a></li>'
        . '<li>Установка (скрытая): <a href="' . esc_url( home_url( '/download/' ) ) . '" target="_blank" rel="noopener">' . esc_html( home_url( '/download/' ) ) . '</a></li>'
        . '<li>Поддержка (скрытая): <a href="' . esc_url( home_url( '/support/' ) ) . '" target="_blank" rel="noopener">' . esc_html( home_url( '/support/' ) ) . '</a></li></ul>'
        . '<p class="description">Скрытых страниц нет в меню, поиске и карте сайта: на них попадают только по прямой ссылке.</p></div>';
    echo '</div>';
}

/* ---- One screen (all screens except the overview) ---- */

function direktolog_core_screen() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }
    $pages = direktolog_core_pages();
    $slug  = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
    if ( ! isset( $pages[ $slug ] ) ) {
        return;
    }
    $page   = $pages[ $slug ];
    $panels = $page['panels'];
    $ids    = array();
    foreach ( $panels as $panel ) {
        $ids[] = $panel['id'];
    }
    $active = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : $ids[0]; // phpcs:ignore WordPress.Security.NonceVerification
    if ( ! in_array( $active, $ids, true ) ) {
        $active = $ids[0];
    }

    echo '<div class="wrap direktolog-admin"><h1>' . esc_html( $page['title'] );
    if ( ! empty( $page['view'] ) ) {
        echo ' <a class="page-title-action" href="' . esc_url( home_url( $page['view'] ) ) . '" target="_blank" rel="noopener">Открыть на сайте ↗</a>';
    }
    echo '</h1>';
    echo '<p class="direktolog-lead">' . esc_html( $page['desc'] ) . '</p>';
    settings_errors();

    if ( 'direktolog-legal' === $slug ) {
        if ( isset( $_GET['created'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
            $n = (int) $_GET['created']; // phpcs:ignore WordPress.Security.NonceVerification
            echo '<div class="notice notice-success is-dismissible"><p>' . ( $n ? 'Создано страниц: ' . $n . '. Проверьте тексты в разделе «Страницы» и заполните данные компании.' : 'Все страницы уже созданы.' ) . '</p></div>';
        }
        if ( isset( $_GET['reset'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
            echo '<div class="notice notice-success is-dismissible"><p>Тексты обновлены на страницах: ' . (int) $_GET['reset'] . '. </p></div>'; // phpcs:ignore WordPress.Security.NonceVerification
        }
    }
    if ( ! empty( $page['intro'] ) && function_exists( $page['intro'] ) ) {
        call_user_func( $page['intro'] );
    }

    if ( count( $panels ) > 1 ) {
        echo '<h2 class="nav-tab-wrapper direktolog-tabs">';
        foreach ( $panels as $panel ) {
            echo '<a href="#' . esc_attr( $panel['id'] ) . '" data-tab="' . esc_attr( $panel['id'] ) . '" class="nav-tab' . ( $panel['id'] === $active ? ' nav-tab-active' : '' ) . '">' . esc_html( $panel['title'] ) . '</a>';
        }
        echo '</h2>';
    }

    /* novalidate: a wrong address in a field on a hidden tab would otherwise block saving without any visible message; the server checks every field. */
    echo '<form method="post" action="options.php" id="direktolog-form" novalidate>';
    settings_fields( 'direktolog_core_group' );
    echo '<input type="hidden" name="' . esc_attr( DIREKTOLOG_CORE_OPTION ) . '[_page]" value="' . esc_attr( $slug ) . '">';

    foreach ( $panels as $panel ) {
        echo '<div class="direktolog-panel" data-panel="' . esc_attr( $panel['id'] ) . '"' . ( $panel['id'] === $active ? '' : ' hidden' ) . '>';
        if ( ! empty( $panel['texts'] ) ) {
            direktolog_core_render_texts( $panel['texts'] );
        }
        $sections = isset( $panel['sections'] ) ? $panel['sections'] : array();
        foreach ( $sections as $section ) {
            echo '<section><h2>' . esc_html( $section['title'] ) . '</h2>';
            if ( isset( $section['custom'] ) && 'extras' === $section['custom'] ) {
                direktolog_core_render_extras();
            }
            foreach ( $section['fields'] as $fkey => $def ) {
                direktolog_core_render_field( $fkey, $def );
            }
            echo '</section>';
        }
        echo '</div>';
    }

    echo '<div class="direktolog-savebar">';
    submit_button( 'Сохранить изменения', 'primary large', 'submit', false );
    echo '<span class="direktolog-saved-note">Изменения появятся на сайте сразу: кеш LiteSpeed (Hostinger), WP Rocket, W3 Total Cache и WP Super Cache очищается сам при сохранении. Если стоит другой кеш или CDN — очистите его вручную.</span></div>';
    echo '</form></div>';

    ?>
    <script>
    (function () {
        var form = document.getElementById('direktolog-form');
        var dirty = false;
        var tabs = document.querySelectorAll('.direktolog-tabs [data-tab]');
        var panels = document.querySelectorAll('.direktolog-panel');
        var ref = form ? form.querySelector('input[name="_wp_http_referer"]') : null;
        var refBase = ref ? ref.value.replace(/([?&])tab=[^&#]*&?/, '$1').replace(/[?&]$/, '') : '';
        function show(name) {
            tabs.forEach(function (t) { t.classList.toggle('nav-tab-active', t.getAttribute('data-tab') === name); });
            panels.forEach(function (p) { p.hidden = p.getAttribute('data-panel') !== name; });
            /* After saving, WordPress returns to the address stored here: keep the open tab. */
            if (ref && refBase) { ref.value = refBase + (refBase.indexOf('?') > -1 ? '&' : '?') + 'tab=' + name; }
        }
        tabs.forEach(function (t) {
            t.addEventListener('click', function (e) { e.preventDefault(); show(t.getAttribute('data-tab')); history.replaceState(null, '', '#' + t.getAttribute('data-tab')); });
        });
        var h = location.hash.replace('#', '');
        if (h && document.querySelector('[data-panel="' + h + '"]')) { show(h); }
        else if (tabs.length) { var a = document.querySelector('.direktolog-tabs .nav-tab-active'); if (a) { show(a.getAttribute('data-tab')); } }

        /* Texts: one language at a time */
        var langBtns = document.querySelectorAll('.direktolog-langs [data-lang]');
        langBtns.forEach(function (b) {
            b.addEventListener('click', function () {
                var code = b.getAttribute('data-lang');
                langBtns.forEach(function (x) { x.classList.toggle('button-primary', x === b); });
                document.querySelectorAll('[data-lang-panel]').forEach(function (p) { p.hidden = p.getAttribute('data-lang-panel') !== code; });
            });
        });

        /* Extra footer items: add and delete rows */
        var box = document.getElementById('direktolog-extras');
        var tpl = document.getElementById('direktolog-extra-tpl');
        var add = document.getElementById('direktolog-extra-add');
        if (box && tpl && add) {
            add.addEventListener('click', function () {
                var html = tpl.innerHTML.replace(/__I__/g, String(Date.now()));
                var wrap = document.createElement('div');
                wrap.innerHTML = html.trim();
                box.appendChild(wrap.firstChild);
                dirty = true;
            });
            box.addEventListener('click', function (e) {
                var del = e.target.closest('.direktolog-extra-del');
                if (del) { del.closest('.direktolog-extra').remove(); dirty = true; }
            });
        }

        /* Warn before leaving with unsaved changes */
        if (form) {
            form.addEventListener('input', function () { dirty = true; });
            form.addEventListener('change', function () { dirty = true; });
            form.addEventListener('submit', function () { dirty = false; });
            window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
        }
    })();
    </script>
    <?php
}

function direktolog_core_admin_css() {
    $page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
    if ( 0 !== strpos( $page, 'direktolog-' ) ) {
        return;
    }
    wp_add_inline_style(
        'common',
        '.direktolog-admin{max-width:960px}'
        . '.direktolog-admin .page-title-action{margin-left:10px}'
        . '.direktolog-lead{font-size:14px;color:#50575e;margin:6px 0 14px;max-width:760px}'
        . '.direktolog-h2{margin:26px 0 8px}'
        . '.direktolog-check-box{background:#fff;border:1px solid #dcdcde;border-left:4px solid #d63638;border-radius:6px;padding:4px 20px 14px;margin:16px 0}'
        . '.direktolog-check-box.is-done{border-left-color:#1a7f37}'
        . '.direktolog-why{display:block;margin:2px 0 0 18px;color:#646970;font-size:12px}'
        . '.direktolog-check-box ul{columns:2;margin:0}.direktolog-check-box li{margin:6px 0;break-inside:avoid}'
        . '.direktolog-check-box .ok{color:#1a7f37;font-weight:700}.direktolog-check-box .no{color:#d63638;font-weight:700}.direktolog-check-box .opt{color:#8c8f94}'
        . '.direktolog-cards{display:grid;grid-template-columns:repeat(auto-fill,minmax(270px,1fr));gap:12px}'
        . '.direktolog-card{display:flex;flex-direction:column;gap:6px;background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:14px 16px;text-decoration:none;color:#1d2327;transition:border-color .15s,box-shadow .15s}'
        . '.direktolog-card:hover,.direktolog-card:focus{border-color:#8b5cf6;box-shadow:0 2px 10px rgba(139,92,246,.18);color:#1d2327}'
        . '.direktolog-card strong{font-size:14px;color:#6d28d9}.direktolog-card span{font-size:13px;line-height:1.45;color:#50575e}'
        . '.direktolog-tabs{margin-top:8px}'
        . '.direktolog-panel section{background:#fff;border:1px solid #dcdcde;border-radius:6px;padding:4px 20px 12px;margin:16px 0}'
        . '.direktolog-box{background:#f6f0ff;border:1px solid #d9c8ff;border-radius:6px;padding:4px 20px;margin:16px 0}'
        . '.direktolog-field{margin:0 0 18px}.direktolog-field label{display:block;margin-bottom:6px}'
        . '.direktolog-field input[type=text],.direktolog-field input[type=url],.direktolog-field input[type=email],.direktolog-field textarea,.direktolog-field select{width:100%;max-width:640px}'
        . '.direktolog-field .direktolog-check{display:inline-flex;gap:6px;align-items:center}'
        . '.direktolog-extra{display:grid;grid-template-columns:230px 1fr 1.3fr 36px;gap:8px;margin:0 0 8px;align-items:center}'
        . '.direktolog-extra input,.direktolog-extra select{width:100%;max-width:none}.direktolog-extra .button{padding:0 10px;font-size:18px;line-height:28px}'
        . '.direktolog-langs{margin:16px 0 4px}'
        . '.direktolog-group{background:#fff;border:1px solid #dcdcde;border-radius:6px;margin:12px 0}'
        . '.direktolog-group>summary{cursor:pointer;padding:12px 20px;font-size:15px;font-weight:600;list-style:none;display:flex;align-items:center;gap:10px}'
        . '.direktolog-group>summary::-webkit-details-marker{display:none}'
        . '.direktolog-group>summary::before{content:"\25B8";color:#8b5cf6;transition:transform .15s}'
        . '.direktolog-group[open]>summary::before{transform:rotate(90deg)}'
        . '.direktolog-group>summary span{margin-left:auto;background:#f0f0f1;border-radius:99px;padding:1px 9px;font-size:12px;font-weight:500;color:#50575e}'
        . '.direktolog-group-body{padding:6px 20px 4px;border-top:1px solid #f0f0f1}'
        . '.direktolog-savebar{position:sticky;bottom:0;z-index:5;display:flex;align-items:center;gap:14px;flex-wrap:wrap;margin:18px -10px 0;padding:12px 10px;background:rgba(240,240,241,.96);border-top:1px solid #dcdcde}'
        . '.direktolog-saved-note{font-size:12.5px;color:#646970}'
        . '.direktolog-media-row{margin:8px 0 0}'
        . '@media(max-width:800px){.direktolog-check-box ul{columns:1}.direktolog-extra{grid-template-columns:1fr}}'
    );
}
add_action( 'admin_enqueue_scripts', 'direktolog_core_admin_css' );

/* Allow admins to upload .apk files into the media library (may still be blocked by the host). */
function direktolog_core_allow_apk( $mimes ) {
    if ( current_user_can( 'manage_options' ) ) {
        $mimes['apk'] = 'application/vnd.android.package-archive';
    }
    return $mimes;
}
add_filter( 'upload_mimes', 'direktolog_core_allow_apk' );

/* An .apk is a zip archive inside, so the server's file check sees "application/zip" and WordPress refuses the upload
   ("this file type is not permitted"). For an administrator, a file named .apk that really starts like a zip archive is accepted as an app. */
function direktolog_core_apk_filetype( $data, $file, $filename ) {
    if ( ! current_user_can( 'manage_options' ) || '.apk' !== strtolower( substr( (string) $filename, -4 ) ) || ( ! empty( $data['ext'] ) && 'apk' === $data['ext'] ) ) {
        return $data;
    }
    $head = is_readable( $file ) ? (string) file_get_contents( $file, false, null, 0, 4 ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions
    if ( "PK\x03\x04" === $head ) {
        $data['ext']  = 'apk';
        $data['type'] = 'application/vnd.android.package-archive';
    }
    return $data;
}
add_filter( 'wp_check_filetype_and_ext', 'direktolog_core_apk_filetype', 10, 3 );

/* «Загрузить или выбрать файл»: the app file goes into the media library and its address lands in the field by itself. */
function direktolog_core_media_picker( $hook ) {
    $page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
    if ( 'direktolog-link' !== $page || ! current_user_can( 'upload_files' ) ) {
        return;
    }
    wp_enqueue_media();
    wp_register_script( 'direktolog-core-media', false, array( 'media-views' ), false, true );
    wp_enqueue_script( 'direktolog-core-media' );
    wp_add_inline_script(
        'direktolog-core-media',
        '(function(){document.addEventListener("click",function(e){var b=e.target.closest&&e.target.closest(".direktolog-media");'
        . 'if(!b||!window.wp||!wp.media)return;e.preventDefault();var input=document.getElementById(b.getAttribute("data-target"));if(!input)return;'
        . 'var frame=wp.media({title:b.getAttribute("data-title"),button:{text:b.getAttribute("data-use")},multiple:false});'
        . 'frame.on("select",function(){var a=frame.state().get("selection").first().toJSON();if(!a||!a.url)return;input.value=a.url;'
        . 'input.dispatchEvent(new Event("input",{bubbles:true}));input.dispatchEvent(new Event("change",{bubbles:true}));input.focus();});frame.open();});})();'
    );
}
add_action( 'admin_enqueue_scripts', 'direktolog_core_media_picker' );

/* =========================================================================
 * Tracking: starts only after the visitor accepted cookies
 * ====================================================================== */

/**
 * Яндекс Метрика, Pixel и Google tag. The consent check runs in the visitor's browser (cookie "direktolog_consent"), not on the server,
 * so the page HTML is the same for everyone and can safely sit in a hosting / CDN cache.
 */
function direktolog_core_head_tracking() {
    if ( is_admin() ) {
        return;
    }
    $google = direktolog_core_value( 'google_tag_id' );
    $google = ( $google && preg_match( '/^(G|AW)-[A-Z0-9-]+$/', (string) $google ) ) ? (string) $google : '';
    $pixel  = direktolog_core_value( 'meta_pixel_id' );
    $pixel  = ( $pixel && ctype_digit( (string) $pixel ) ) ? (string) $pixel : '';
    $ym     = direktolog_core_value( 'metrika_id' );
    $ym     = ( $ym && ctype_digit( (string) $ym ) ) ? (string) $ym : '';
    if ( ! $google && ! $pixel && ! $ym ) {
        return;
    }
    /* Владелец сайта своими визитами не портит статистику (чтобы проверить счётчик, откройте страницу с ?dl_track=1). */
    if ( current_user_can( 'manage_options' ) && ! isset( $_GET['dl_track'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
        return;
    }
    $need_consent = '0' !== (string) direktolog_core_value( 'consent', '1' );

    /* window.direktologStartTracking() is also called by the theme when the visitor taps "Accept", so no page reload is needed. */
    $js = '(function(){function start(){if(start.done)return;start.done=1;';
    if ( $google ) {
        $js .= 'var G=' . wp_json_encode( $google ) . ',s=document.createElement("script");s.async=true;s.src="https://www.googletagmanager.com/gtag/js?id="+G;document.head.appendChild(s);'
            . 'window.dataLayer=window.dataLayer||[];window.gtag=function(){dataLayer.push(arguments);};gtag("js",new Date());gtag("config",G);';
    }
    if ( $ym ) {
        $js .= '(function(m,e,t,r,i,k,a){m[i]=m[i]||function(){(m[i].a=m[i].a||[]).push(arguments)};m[i].l=1*new Date();for(var j=0;j<document.scripts.length;j++){if(document.scripts[j].src===r){return}}k=e.createElement(t),a=e.getElementsByTagName(t)[0],k.async=1,k.src=r,a.parentNode.insertBefore(k,a)})(window,document,"script","https://mc.yandex.ru/metrika/tag.js","ym");'
            . 'ym(' . (int) $ym . ',"init",{clickmap:true,trackLinks:true,accurateTrackBounce:true,webvisor:false});';
    }
    if ( $pixel ) {
        $js .= '!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version="2.0";n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,"script","https://connect.facebook.net/en_US/fbevents.js");'
            . 'fbq("init",' . wp_json_encode( $pixel ) . ');fbq("track","PageView");';
    }
    $js .= '}window.direktologStartTracking=start;';
    $js .= $need_consent ? 'if(/(?:^|;\s*)direktolog_consent=yes(?:;|$)/.test(document.cookie))start();' : 'start();';
    $js .= '})();';
    echo '<script>' . $js . '</script>' . "\n";
}add_action( 'wp_head', 'direktolog_core_head_tracking', 5 );

/**
 * Settings saved → the page cache is emptied, so a new download link or text reaches the ad visitors at once
 * (LiteSpeed Cache on Hostinger keeps pages for days otherwise). Each call only runs when that cache plugin is active.
 */
function direktolog_core_purge_caches() {
    do_action( 'litespeed_purge_all' );                  /* LiteSpeed Cache (Hostinger) */
    if ( function_exists( 'rocket_clean_domain' ) ) {   /* WP Rocket */
        rocket_clean_domain();
    }
    if ( function_exists( 'w3tc_flush_all' ) ) {        /* W3 Total Cache */
        w3tc_flush_all();
    }
    if ( function_exists( 'wp_cache_clear_cache' ) ) {  /* WP Super Cache */
        wp_cache_clear_cache();
    }
    do_action( 'direktolog_core_purge_caches' );
}
add_action( 'update_option_' . DIREKTOLOG_CORE_OPTION, 'direktolog_core_purge_caches' );
add_action( 'add_option_' . DIREKTOLOG_CORE_OPTION, 'direktolog_core_purge_caches' );
/* Меню изменили или назначили области — страницы в кэше тоже обновляются */
add_action( 'wp_update_nav_menu', 'direktolog_core_purge_caches' );
add_action( 'wp_delete_nav_menu', 'direktolog_core_purge_caches' );
add_action( 'update_option_theme_mods_' . get_option( 'stylesheet' ), 'direktolog_core_purge_caches' );

/* Meta domain verification: a plain meta tag, not a tracker, so it is printed regardless of cookie consent. */
function direktolog_core_head_verify() {
    $code = direktolog_core_value( 'fb_domain_verify' );
    if ( $code && preg_match( '/^[A-Za-z0-9_-]+$/', $code ) ) {
        echo '<meta name="facebook-domain-verification" content="' . esc_attr( $code ) . '">' . "\n";
    }
}
add_action( 'wp_head', 'direktolog_core_head_verify', 1 );
