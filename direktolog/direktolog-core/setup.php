<?php
/**
 * «Настройка сайта»: всё, что можно настроить в WordPress без данных владельца, одной кнопкой; плюс перенос всех настроек
 * Директолога одним файлом (выгрузить с тестового сайта, загрузить на рабочий).
 *
 * Каждый шаг безопасен и повторяем: трогает только то, что ещё стоит по умолчанию WordPress или явно мешает сайту.
 * Видимость для поисковиков не меняется сама: у тестового домена она обычно закрыта, это решает владелец кнопкой рядом.
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** Можно ли удалять файлы без запроса FTP-пароля (на большинстве хостингов — да). */
function direktolog_setup_can_write() {
    if ( ! function_exists( 'get_filesystem_method' ) ) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
    }
    return 'direct' === get_filesystem_method();
}

/** Файл значка из темы (если тема «Директолог» включена). */
function direktolog_setup_theme_file( $rel ) {
    $f = get_stylesheet_directory() . '/' . $rel;
    return file_exists( $f ) ? $f : '';
}

/** Ставит значок «Д» как «Значок сайта» WordPress: его видно во вкладке админки, на странице входа и в приложении WordPress. */
function direktolog_setup_icon() {
    if ( (int) get_option( 'site_icon' ) ) {
        return 0; /* значок уже выбран (свой или наш) */
    }
    $src = direktolog_setup_theme_file( 'assets/brand/icon-512.png' );
    if ( ! $src ) {
        return 0;
    }
    $up = wp_upload_bits( 'direktolog-icon-512.png', null, file_get_contents( $src ) ); // phpcs:ignore
    if ( ! empty( $up['error'] ) ) {
        return 0;
    }
    require_once ABSPATH . 'wp-admin/includes/image.php';
    $id = wp_insert_attachment( array( 'post_mime_type' => 'image/png', 'post_title' => 'Значок Директолога', 'post_status' => 'inherit' ), $up['file'] );
    if ( ! $id || is_wp_error( $id ) ) {
        return 0;
    }
    wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $up['file'] ) );
    update_post_meta( $id, '_direktolog_icon', 1 );
    update_option( 'site_icon', $id );
    return 1;
}

/** Стандартная запись «Привет, мир!», страница-пример и комментарий WordPress, если их никто не правил. */
function direktolog_setup_sample_content() {
    $out = array();
    foreach ( get_posts( array( 'post_type' => array( 'post', 'page' ), 'post_status' => array( 'publish', 'draft' ), 'numberposts' => 20, 'orderby' => 'ID', 'order' => 'ASC' ) ) as $p ) {
        $default_post = 'post' === $p->post_type && in_array( $p->post_name, array( 'hello-world', 'privet-mir', 'привет-мир' ), true );
        $default_page = 'page' === $p->post_type && in_array( urldecode( $p->post_name ), array( 'sample-page', 'пример-страницы', 'primer-stranicy' ), true );
        if ( ( $default_post || $default_page ) && $p->post_modified === $p->post_date ) {
            $out[] = $p;
        }
    }
    return $out;
}

function direktolog_setup_sample_comment() {
    $c = get_comment( 1 );
    return ( $c && 'wapuu@wordpress.example' === $c->comment_author_email ) ? $c : null;
}

/** Список шагов: [название, сделано?, пояснение]. */
function direktolog_setup_steps() {
    $brand = (string) direktolog_core_value( 'brand', 'Директолог' );
    $s     = direktolog_core_settings();
    $legal = true;
    foreach ( array( 'privacy', 'terms', 'cookies' ) as $k ) {
        $id    = isset( $s[ 'page_' . $k ] ) ? (int) $s[ 'page_' . $k ] : 0;
        $legal = $legal && ( ! empty( $s[ $k . '_url' ] ) || ( $id && 'publish' === get_post_status( $id ) ) );
    }
    $open_comments = (int) $GLOBALS['wpdb']->get_var( "SELECT COUNT(*) FROM {$GLOBALS['wpdb']->posts} WHERE comment_status = 'open' OR ping_status = 'open'" ); // phpcs:ignore
    $files         = array_filter( array( 'readme.html', 'license.txt', 'wp-config-sample.php' ), function ( $f ) { return file_exists( ABSPATH . $f ); } );
    $hello         = file_exists( WP_PLUGIN_DIR . '/hello.php' );
    $ico_src  = direktolog_setup_theme_file( 'assets/brand/favicon.ico' );
    $ico_root = ABSPATH . 'favicon.ico';
    $ico_ok   = ! $ico_src || ( file_exists( $ico_root ) && md5_file( $ico_root ) === md5_file( $ico_src ) );
    $locales  = 0;
    foreach ( get_users( array( 'role__in' => array( 'administrator', 'editor' ), 'fields' => 'ID' ) ) as $uid ) {
        $l = (string) get_user_meta( $uid, 'locale', true );
        $locales += ( '' !== $l && 'ru_RU' !== $l ) ? 1 : 0;
    }
    return array(
        'icon'     => array( 'Значок «Д» во вкладке, в поиске, на телефоне, в админке и на входе', (bool) get_option( 'site_icon' ) && $ico_ok, 'Файл favicon.ico кладётся в корень сайта: его спрашивают роботы поисковиков.' ),
        'name'     => array( 'Название сайта «' . $brand . '», без стандартного описания', get_option( 'blogname' ) === $brand && '' === (string) get_option( 'blogdescription' ), 'Видно во вкладке браузера и в поиске.' ),
        'lang'     => array( 'Русский язык сайта и админки', ( 'ru_RU' === get_option( 'WPLANG' ) || 'ru_RU' === get_locale() ) && ! $locales, 'Если перевода WordPress ещё нет, он скачается; у администраторов с другим языком профиля он сбрасывается на язык сайта.' ),
        'time'     => array( 'Время Москвы, даты вида 28.11.2026, неделя с понедельника', 'Europe/Moscow' === get_option( 'timezone_string' ) && 'd.m.Y' === get_option( 'date_format' ) && 'H:i' === get_option( 'time_format' ) && 1 === (int) get_option( 'start_of_week' ), 'Время заявок из форм и дата обновления политик.' ),
        'links'    => array( 'Красивые адреса страниц (/ru/, /download/, /support/)', '/%postname%/' === get_option( 'permalink_structure' ), 'Без них скрытые страницы не открываются.' ),
        'comments' => array( 'Комментарии, пингбэки и аватары выключены', 'closed' === get_option( 'default_comment_status' ) && 'closed' === get_option( 'default_ping_status' ) && ! get_option( 'show_avatars' ) && 0 === $open_comments, 'У лендинга нет комментариев, а спам через них приходит.' ),
        'sample'   => array( 'Убраны «Привет, мир!», страница-пример и тестовый комментарий', ! direktolog_setup_sample_content() && ! direktolog_setup_sample_comment(), 'Чтобы они не попали в поиск.' ),
        'legal'    => array( 'Созданы политика конфиденциальности, условия и cookies', $legal, 'Тексты берут название компании и почту с экрана «Компания и контакты».' ),
        'files'    => array( 'Удалены readme.html, license.txt и wp-config-sample.php', ! $files, 'readme.html показывает всем версию WordPress.' . ( $files && ! direktolog_setup_can_write() ? ' Хостинг не даёт удалять файлы из админки: удалите их в файловом менеджере.' : '' ) ),
        'hello'    => array( 'Удалён пример плагина Hello Dolly', ! $hello, 'Он ничего не делает и только висит в списке.' ),
    );
}

/** Выполняет все шаги. Возвращает число сделанных изменений. */
function direktolog_setup_run() {
    global $wpdb;
    $done  = 0;
    $done += direktolog_setup_icon();
    $brand = (string) direktolog_core_value( 'brand', 'Директолог' );
    if ( $brand && get_option( 'blogname' ) !== $brand ) {
        update_option( 'blogname', $brand );
        ++$done;
    }
    if ( '' !== (string) get_option( 'blogdescription' ) ) {
        update_option( 'blogdescription', '' );
        ++$done;
    }
    /* Язык */
    if ( 'ru_RU' !== get_option( 'WPLANG' ) ) {
        require_once ABSPATH . 'wp-admin/includes/translation-install.php';
        $have = in_array( 'ru_RU', get_available_languages(), true );
        if ( ! $have && function_exists( 'wp_can_install_language_pack' ) && wp_can_install_language_pack() ) {
            $have = (bool) wp_download_language_pack( 'ru_RU' );
        }
        if ( $have ) {
            update_option( 'WPLANG', 'ru_RU' );
            ++$done;
        }
    }
    /* Язык профиля администраторов (у хостинга бывает украинский или английский): пусть будет языком сайта */
    if ( 'ru_RU' === get_option( 'WPLANG' ) ) {
        foreach ( get_users( array( 'role__in' => array( 'administrator', 'editor' ), 'fields' => 'ID' ) ) as $uid ) {
            $l = (string) get_user_meta( $uid, 'locale', true );
            if ( '' !== $l && 'ru_RU' !== $l ) {
                update_user_meta( $uid, 'locale', '' );
                ++$done;
            }
        }
    }
    /* Время и даты */
    foreach ( array( 'timezone_string' => 'Europe/Moscow', 'date_format' => 'd.m.Y', 'time_format' => 'H:i', 'start_of_week' => 1 ) as $k => $v ) {
        if ( (string) get_option( $k ) !== (string) $v ) {
            update_option( $k, $v );
            ++$done;
        }
    }
    /* Адреса */
    if ( '/%postname%/' !== get_option( 'permalink_structure' ) ) {
        global $wp_rewrite;
        $wp_rewrite->set_permalink_structure( '/%postname%/' );
        ++$done;
    }
    /* Комментарии */
    foreach ( array( 'default_comment_status' => 'closed', 'default_ping_status' => 'closed', 'default_pingback_flag' => 0, 'show_avatars' => 0, 'comment_registration' => 1 ) as $k => $v ) {
        if ( (string) get_option( $k ) !== (string) $v ) {
            update_option( $k, $v );
            ++$done;
        }
    }
    $done += (int) $wpdb->query( "UPDATE {$wpdb->posts} SET comment_status = 'closed', ping_status = 'closed' WHERE comment_status = 'open' OR ping_status = 'open'" ); // phpcs:ignore
    /* Пример содержимого */
    foreach ( direktolog_setup_sample_content() as $p ) {
        wp_delete_post( $p->ID, true );
        ++$done;
    }
    $c = direktolog_setup_sample_comment();
    if ( $c ) {
        wp_delete_comment( $c->comment_ID, true );
        ++$done;
    }
    /* Юридические страницы (существующие не трогаются) */
    $done += (int) direktolog_core_create_pages();
    /* Лишние файлы и Hello Dolly */
    if ( direktolog_setup_can_write() ) {
        $ico = direktolog_setup_theme_file( 'assets/brand/favicon.ico' );
        if ( $ico && ( ! file_exists( ABSPATH . 'favicon.ico' ) || md5_file( ABSPATH . 'favicon.ico' ) !== md5_file( $ico ) ) && @copy( $ico, ABSPATH . 'favicon.ico' ) ) { // phpcs:ignore
            ++$done;
        }
        foreach ( array( 'readme.html', 'license.txt', 'wp-config-sample.php' ) as $f ) {
            if ( file_exists( ABSPATH . $f ) && @unlink( ABSPATH . $f ) ) { // phpcs:ignore
                ++$done;
            }
        }
        if ( file_exists( WP_PLUGIN_DIR . '/hello.php' ) ) {
            if ( ! function_exists( 'deactivate_plugins' ) ) {
                require_once ABSPATH . 'wp-admin/includes/plugin.php';
            }
            deactivate_plugins( 'hello.php', true );
            if ( @unlink( WP_PLUGIN_DIR . '/hello.php' ) ) { // phpcs:ignore
                ++$done;
            }
        }
    }
    flush_rewrite_rules( true );
    direktolog_core_purge_caches();
    return $done;
}

/*
 * Настройка запускается сама: при включении плагина и один раз после каждого обновления плагина (при первом заходе в админку).
 * Так после замены архивов сайт уже готов, кнопку можно не нажимать. Видимость для поисковиков сама не меняется.
 */
define( 'DIREKTOLOG_SETUP_V', '2' );
function direktolog_setup_auto() {
    if ( ! current_user_can( 'manage_options' ) || wp_doing_ajax() || DIREKTOLOG_SETUP_V === get_option( 'direktolog_setup_v' ) ) {
        return;
    }
    update_option( 'direktolog_setup_v', DIREKTOLOG_SETUP_V );
    direktolog_setup_run();
}
add_action( 'admin_init', 'direktolog_setup_auto', 40 );

/* ---------- Перенос настроек одним файлом ---------- */

/** Настройки для выгрузки: без номеров страниц (на другом сайте они свои). */
function direktolog_setup_export_data() {
    $s = direktolog_core_settings();
    foreach ( array_keys( $s ) as $k ) {
        if ( 0 === strpos( $k, 'page_' ) || '_page' === $k ) {
            unset( $s[ $k ] );
        }
    }
    return array(
        'direktolog' => 1,
        'version'    => defined( 'DIREKTOLOG_VERSION' ) ? DIREKTOLOG_VERSION : '',
        'from'       => home_url( '/' ),
        'date'       => gmdate( 'Y-m-d' ),
        'settings'   => $s,
    );
}

/** Загружает настройки из файла. Возвращает число записанных полей или строку с ошибкой. */
function direktolog_setup_import( $json ) {
    $data = json_decode( (string) $json, true );
    if ( ! is_array( $data ) ) {
        return 'Файл не читается: это не файл настроек Директолога.';
    }
    $in = isset( $data['settings'] ) && is_array( $data['settings'] ) ? $data['settings'] : $data;
    unset( $in['_page'], $in['direktolog'], $in['version'], $in['from'], $in['date'] );
    foreach ( array_keys( $in ) as $k ) {
        if ( 0 === strpos( (string) $k, 'page_' ) ) {
            unset( $in[ $k ] );
        }
    }
    if ( ! $in ) {
        return 'В файле нет настроек.';
    }
    $clean = direktolog_core_sanitize( $in ); /* без _page: меняются только поля из файла, остальное остаётся как было */
    update_option( DIREKTOLOG_CORE_OPTION, $clean );
    return count( $in );
}

/* ---------- Обработчики кнопок ---------- */

function direktolog_setup_handle_run() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( 'Недостаточно прав.' );
    }
    check_admin_referer( 'direktolog_setup_run' );
    $n = direktolog_setup_run();
    wp_safe_redirect( admin_url( 'admin.php?page=direktolog-setup&ran=' . (int) $n ) );
    exit;
}
add_action( 'admin_post_direktolog_setup_run', 'direktolog_setup_handle_run' );

function direktolog_setup_handle_visibility() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( 'Недостаточно прав.' );
    }
    check_admin_referer( 'direktolog_setup_visibility' );
    $open = ! empty( $_POST['open'] ); // phpcs:ignore WordPress.Security.NonceVerification
    update_option( 'blog_public', $open ? '1' : '0' );
    direktolog_core_purge_caches();
    wp_safe_redirect( admin_url( 'admin.php?page=direktolog-setup&visible=' . ( $open ? '1' : '0' ) ) );
    exit;
}
add_action( 'admin_post_direktolog_setup_visibility', 'direktolog_setup_handle_visibility' );

function direktolog_setup_handle_export() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( 'Недостаточно прав.' );
    }
    check_admin_referer( 'direktolog_setup_export' );
    $host = preg_replace( '/[^a-z0-9.-]/i', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
    nocache_headers();
    header( 'Content-Type: application/json; charset=utf-8' );
    header( 'Content-Disposition: attachment; filename="direktolog-' . $host . '-' . gmdate( 'Y-m-d' ) . '.json"' );
    echo wp_json_encode( direktolog_setup_export_data(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
    exit;
}
add_action( 'admin_post_direktolog_setup_export', 'direktolog_setup_handle_export' );

function direktolog_setup_handle_import() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( 'Недостаточно прав.' );
    }
    check_admin_referer( 'direktolog_setup_import' );
    $json = '';
    if ( ! empty( $_FILES['file']['tmp_name'] ) && is_uploaded_file( $_FILES['file']['tmp_name'] ) && (int) $_FILES['file']['size'] < 1048576 ) { // phpcs:ignore
        $json = (string) file_get_contents( $_FILES['file']['tmp_name'] ); // phpcs:ignore
    } elseif ( ! empty( $_POST['json'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
        $json = wp_unslash( $_POST['json'] ); // phpcs:ignore
    }
    $r = direktolog_setup_import( $json );
    $q = is_int( $r ) ? 'imported=' . $r : 'import_error=' . rawurlencode( $r );
    wp_safe_redirect( admin_url( 'admin.php?page=direktolog-setup&' . $q ) );
    exit;
}
add_action( 'admin_post_direktolog_setup_import', 'direktolog_setup_handle_import' );

/* ---------- Экран ---------- */

function direktolog_setup_screen() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }
    $act = esc_url( admin_url( 'admin-post.php' ) );
    echo '<div class="wrap direktolog-admin"><h1>Директолог: настройка сайта</h1>';
    echo '<p class="direktolog-lead">Здесь WordPress настраивается под сайт приложения одной кнопкой, а все настройки Директолога переносятся одним файлом.</p>';

    // phpcs:disable WordPress.Security.NonceVerification
    if ( isset( $_GET['ran'] ) ) {
        echo '<div class="notice notice-success"><p>Готово. Изменений: ' . (int) $_GET['ran'] . '.</p></div>';
    }
    if ( isset( $_GET['visible'] ) ) {
        echo '<div class="notice notice-success"><p>' . ( '1' === $_GET['visible'] ? 'Сайт открыт для поисковиков.' : 'Сайт закрыт от поисковиков.' ) . '</p></div>';
    }
    if ( isset( $_GET['imported'] ) ) {
        echo '<div class="notice notice-success"><p>Настройки загружены: ' . (int) $_GET['imported'] . ' полей. Проверьте «Обзор»: там видно, что ещё не заполнено.</p></div>';
    }
    if ( isset( $_GET['import_error'] ) ) {
        echo '<div class="notice notice-error"><p>' . esc_html( sanitize_text_field( wp_unslash( $_GET['import_error'] ) ) ) . '</p></div>';
    }
    // phpcs:enable

    /* 1. WordPress */
    $steps = direktolog_setup_steps();
    $left  = 0;
    foreach ( $steps as $st ) {
        $left += $st[1] ? 0 : 1;
    }
    echo '<div class="direktolog-check-box' . ( $left ? '' : ' is-done' ) . '"><h2>' . ( $left ? '1. WordPress: осталось ' . (int) $left : '1. WordPress настроен ✓' ) . '</h2><ul>';
    foreach ( $steps as $st ) {
        echo '<li>' . ( $st[1] ? '<span class="ok">✓</span>' : '<span class="no">✗</span>' ) . ' ' . esc_html( $st[0] ) . '<span class="direktolog-why">' . esc_html( $st[2] ) . '</span></li>';
    }
    echo '</ul>';
    echo '<form method="post" action="' . $act . '"><input type="hidden" name="action" value="direktolog_setup_run">';
    wp_nonce_field( 'direktolog_setup_run' );
    echo '<p><button class="button button-primary button-hero">' . ( $left ? 'Настроить всё' : 'Проверить ещё раз' ) . '</button></p>';
    echo '<p class="description">Трогает только стандартные настройки WordPress и примеры. Ваши страницы, записи и тексты остаются как есть.</p></form></div>';

    /* 2. Поисковики */
    $public = '1' === (string) get_option( 'blog_public' );
    echo '<h2 class="direktolog-h2">2. Поисковики</h2><div class="direktolog-box">';
    echo '<p><strong>' . ( $public ? 'Сайт открыт для Яндекса и Google.' : 'Сайт закрыт от поисковиков.' ) . '</strong> '
        . ( $public ? 'Так и нужно для рабочего домена.' : 'Для тестового домена это правильно, для рабочего откройте перед запуском рекламы.' ) . '</p>';
    echo '<form method="post" action="' . $act . '"><input type="hidden" name="action" value="direktolog_setup_visibility"><input type="hidden" name="open" value="' . ( $public ? '' : '1' ) . '">';
    wp_nonce_field( 'direktolog_setup_visibility' );
    echo '<button class="button">' . ( $public ? 'Закрыть от поисковиков' : 'Открыть для поисковиков' ) . '</button></form></div>';

    /* 3. Перенос */
    echo '<h2 class="direktolog-h2">3. Перенос настроек одним файлом</h2><div class="direktolog-box">';
    echo '<p>Выгрузите файл на одном сайте (например, тестовом) и загрузите на другом: перенесутся ссылка на приложение, данные компании, счётчики, тексты и все галочки. Страницы документов на новом сайте создаются свои.</p>';
    echo '<form method="post" action="' . $act . '" style="margin:0 0 16px"><input type="hidden" name="action" value="direktolog_setup_export">';
    wp_nonce_field( 'direktolog_setup_export' );
    echo '<button class="button">Скачать файл настроек</button></form>';
    echo '<form method="post" action="' . $act . '" enctype="multipart/form-data"><input type="hidden" name="action" value="direktolog_setup_import">';
    wp_nonce_field( 'direktolog_setup_import' );
    echo '<p><label>Файл настроек (.json): <input type="file" name="file" accept=".json,application/json"></label></p>';
    echo '<p><label>или вставьте содержимое файла:<br><textarea name="json" rows="5" class="large-text code" placeholder="{ &quot;direktolog&quot;: 1, &quot;settings&quot;: { … } }"></textarea></label></p>';
    echo '<p><button class="button button-primary">Загрузить настройки</button> <span class="description">Поля, которых нет в файле, не меняются.</span></p></form></div>';

    echo '<h2 class="direktolog-h2">4. Что заполнить самому</h2><div class="direktolog-box"><p>Ссылку на приложение, данные компании и счётчики знаете только вы. Список того, что ещё пусто, — на экране <a href="' . esc_url( direktolog_core_admin_url( 'direktolog-core' ) ) . '">«Обзор»</a>.</p></div>';
    echo '</div>';
}

function direktolog_setup_menu() {
    add_submenu_page( 'direktolog-core', 'Настройка сайта — Директолог', 'Настройка сайта', 'manage_options', 'direktolog-setup', 'direktolog_setup_screen', 1 );
}
add_action( 'admin_menu', 'direktolog_setup_menu', 11 );
