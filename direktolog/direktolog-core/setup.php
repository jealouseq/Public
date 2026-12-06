<?php
/**
 * «Настройка сайта»: всё, что можно настроить в WordPress без данных владельца, одной кнопкой; плюс перенос всех настроек
 * Директолога одним файлом (выгрузить с тестового сайта, загрузить на рабочий).
 *
 * Каждый шаг повторяем. Сама (после обновлений) настройка трогает только значения WordPress по умолчанию и явный мусор;
 * полная настройка — при первом запуске на сайте и по кнопке «Настроить всё».
 * Видимость для поисковиков не меняется сама: у тестового домена она обычно закрыта, это решает владелец кнопкой рядом.
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Можно ли трогать файлы WordPress: способ записи «напрямую» (без FTP-пароля), корень сайта доступен для записи,
 * владелец не запретил изменения файлов (DISALLOW_FILE_MODS) и это не сеть сайтов (там файлы общие).
 */
function direktolog_setup_can_write() {
    if ( is_multisite() || ( function_exists( 'wp_is_file_mod_allowed' ) && ! wp_is_file_mod_allowed( 'direktolog_setup' ) ) ) {
        return false;
    }
    if ( ! function_exists( 'get_filesystem_method' ) ) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
    }
    return 'direct' === get_filesystem_method( array(), ABSPATH ) && wp_is_writable( ABSPATH );
}

/** Файл из темы «Директолог» (если она включена). */
function direktolog_setup_theme_file( $rel ) {
    $f = get_stylesheet_directory() . '/' . $rel;
    return file_exists( $f ) ? $f : '';
}

/** Ставит значок «Д» как «Значок сайта» WordPress, если владелец не выбрал свой: его видно в админке, на входе и в приложении WordPress. */
function direktolog_setup_icon() {
    if ( (int) get_option( 'site_icon' ) ) {
        return 0;
    }
    /* Значок, загруженный раньше, берётся снова: без новой копии в медиатеке при каждом запуске */
    $prev = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'meta_key' => '_direktolog_icon', 'fields' => 'ids', 'numberposts' => 1 ) ); // phpcs:ignore
    $file = $prev ? get_attached_file( (int) $prev[0] ) : '';
    if ( $file && file_exists( $file ) ) {
        update_option( 'site_icon', (int) $prev[0] );
        return 1;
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

/** Стандартная запись «Привет, мир!» и страница-пример, если их никто не правил. */
function direktolog_setup_sample_content() {
    $out = array();
    foreach ( get_posts( array( 'post_type' => array( 'post', 'page' ), 'post_status' => array( 'publish', 'draft' ), 'numberposts' => 20, 'orderby' => 'ID', 'order' => 'ASC' ) ) as $p ) {
        $default_post = 'post' === $p->post_type && in_array( urldecode( $p->post_name ), array( 'hello-world', 'privet-mir', 'привет-мир' ), true ); /* русский адрес хранится закодированным */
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

/**
 * Лишние страницы документов: копии, оставшиеся от прежних версий плагина (с сырым кодом [pixelora_legal], [pagera_legal]
 * или нашим [direktolog_legal], но не выбранные в настройках). Свои страницы владельца с другим текстом не трогаются.
 */
function direktolog_setup_old_legal() {
    $s      = direktolog_core_settings();
    $chosen = array();
    foreach ( array( 'privacy', 'terms', 'cookies', 'consent' ) as $k ) {
        $chosen[] = isset( $s[ 'page_' . $k ] ) ? (int) $s[ 'page_' . $k ] : 0;
    }
    $out = array();
    /* Только опубликованные копии: черновик или личная страница владельца (например, скрытые cookies) не трогаются */
    foreach ( get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'numberposts' => 100 ) ) as $p ) {
        if ( in_array( (int) $p->ID, $chosen, true ) ) {
            continue;
        }
        if ( preg_match( '/^\s*\[(pixelora|pagera|direktolog)_legal\b([^\]]*)\]\s*$/', $p->post_content, $m ) ) {
            /* Наш документ — копия, только если у этого документа есть выбранная опубликованная страница.
               Единственную страницу (владелец снял её выбор в настройках) в корзину не убираем. */
            if ( 'direktolog' === $m[1] ) {
                $doc = preg_match( '/\bdoc\s*=\s*["\']?([a-z_-]+)/i', $m[2], $d ) ? sanitize_key( $d[1] ) : 'privacy';
                $own = isset( $s[ 'page_' . $doc ] ) ? (int) $s[ 'page_' . $doc ] : 0;
                if ( ! $own || 'publish' !== get_post_status( $own ) ) {
                    continue;
                }
            }
            $out[] = $p;
        }
    }
    return $out;
}

/** Выбранные страницы документов, у которых адрес с хвостом «-2», «-3»: после удаления копий им возвращаются чистые адреса. */
function direktolog_setup_legal_slugs() {
    $s   = direktolog_core_settings();
    $out = array();
    foreach ( direktolog_core_legal_templates() as $key => $tpl ) {
        $id = isset( $s[ 'page_' . $key ] ) ? (int) $s[ 'page_' . $key ] : 0;
        $p  = $id ? get_post( $id ) : null;
        if ( $p && 'publish' === $p->post_status && $p->post_name !== $tpl['slug'] && preg_match( '/^' . preg_quote( $tpl['slug'], '/' ) . '-\d+$/', $p->post_name ) ) {
            $out[ $id ] = $tpl['slug'];
        }
    }
    return $out;
}

/** Значения WordPress по умолчанию (на английском, украинском и русском), которые настройка имеет право менять сама. */
function direktolog_setup_is_default( $key, $value ) {
    $value    = (string) $value;
    if ( 'timezone_string' === $key && '' === $value && 0.0 !== (float) get_option( 'gmt_offset' ) ) {
        return false; /* пустая зона при сдвиге вроде UTC+5 — это выбор владельца, а не значение по умолчанию */
    }
    $defaults = array(
        'timezone_string' => array( '', 'UTC', 'UTC+0', 'Europe/London', 'Europe/Kiev', 'Europe/Kyiv' ),
        /* «j F Y» и «G:i» — значения по умолчанию у украинского WordPress; на русском сайте их выбрал владелец */
        'date_format'     => 'ru_RU' === get_option( 'WPLANG' ) ? array( 'F j, Y', 'd.m.Y' ) : array( 'F j, Y', 'j F Y', 'd.m.Y' ),
        'time_format'     => 'ru_RU' === get_option( 'WPLANG' ) ? array( 'g:i a', 'H:i' ) : array( 'g:i a', 'G:i', 'H:i' ),
        'blogdescription' => array( '', 'Just another WordPress site', 'Просто ещё один сайт на WordPress', 'Ще один сайт на WordPress' ),
    );
    return isset( $defaults[ $key ] ) && in_array( $value, $defaults[ $key ], true );
}

/** Название сайта «по умолчанию»: пусто, «WordPress» или домен (так его ставит установщик хостинга). */
function direktolog_setup_name_is_default( $name ) {
    $name = trim( wp_specialchars_decode( (string) $name, ENT_QUOTES ) );
    $host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
    return '' === $name || 'WordPress' === $name || 0 === strcasecmp( $name, $host ) || 0 === strcasecmp( $name, preg_replace( '/^www\./', '', $host ) );
}

/**
 * Меню «Шапка» и «Подвал» (тема регистрирует обе области). Создаются, только если в области ещё нет меню:
 * то, что владелец собрал или назначил сам, не трогаем. Пункты — разделы главной (#якорь) и страница iPhone;
 * адреса относительные, поэтому меню переживает перенос сайта на другой домен.
 */
function direktolog_setup_menu_items() {
    $lang = function_exists( 'direktolog_lang' ) ? direktolog_lang() : 'ru';
    return array(
        array( 'Для бизнеса', '#business', '' ),
        array( 'Возможности', '#features', '' ),
        array( 'Вопросы', '#faq', '' ),
        array( 'Скоро на iPhone', '/' . $lang . '/ios/', 'nav-ios' ),
    );
}
function direktolog_setup_menus_missing() {
    $registered = get_registered_nav_menus();
    $locations  = get_nav_menu_locations();
    $missing    = array();
    foreach ( array( 'primary', 'footer' ) as $loc ) {
        if ( isset( $registered[ $loc ] ) && ( empty( $locations[ $loc ] ) || ! wp_get_nav_menu_object( $locations[ $loc ] ) ) ) {
            $missing[] = $loc;
        }
    }
    return $missing;
}
function direktolog_setup_menus() {
    /* Только для темы «Директолог»: у чужой темы свои области с теми же именами, пункты-якоря туда не подходят.
       При включении темы настройка запускается снова и создаёт меню. */
    $missing = 'direktolog-theme' === get_template() ? direktolog_setup_menus_missing() : array();
    if ( ! $missing ) {
        return 0;
    }
    $names     = array( 'primary' => 'Директолог: шапка', 'footer' => 'Директолог: подвал' );
    $locations = get_nav_menu_locations();
    $done      = 0;
    foreach ( $missing as $loc ) {
        $menu = wp_get_nav_menu_object( $names[ $loc ] );
        $id   = $menu ? (int) $menu->term_id : wp_create_nav_menu( $names[ $loc ] );
        if ( is_wp_error( $id ) || ! $id ) {
            continue;
        }
        if ( ! $menu ) {
            $pos = 0;
            foreach ( direktolog_setup_menu_items() as $it ) {
                wp_update_nav_menu_item( $id, 0, array(
                    'menu-item-title'    => $it[0],
                    'menu-item-url'      => $it[1],
                    'menu-item-classes'  => $it[2],
                    'menu-item-type'     => 'custom',
                    'menu-item-status'   => 'publish',
                    'menu-item-position' => ++$pos,
                ) );
            }
        }
        $locations[ $loc ] = $id;
        ++$done;
    }
    set_theme_mod( 'nav_menu_locations', $locations );
    return $done;
}

/** Список шагов: [название, сделано?, пояснение]. */
function direktolog_setup_steps() {
    $brand = (string) direktolog_core_value( 'brand', 'Директолог' );
    $s     = direktolog_core_settings();
    $legal = true;
    foreach ( array( 'privacy', 'terms', 'cookies', 'consent' ) as $k ) {
        $id    = isset( $s[ 'page_' . $k ] ) ? (int) $s[ 'page_' . $k ] : 0;
        $legal = $legal && ( ! empty( $s[ $k . '_url' ] ) || ( $id && ! in_array( get_post_status( $id ), array( false, 'trash' ), true ) ) ); /* скрытый владельцем документ — его выбор */
    }
    $open_comments = (int) $GLOBALS['wpdb']->get_var( "SELECT COUNT(*) FROM {$GLOBALS['wpdb']->posts} WHERE comment_status = 'open' OR ping_status = 'open'" ); // phpcs:ignore
    $files         = array_filter( array( 'readme.html', 'license.txt', 'wp-config-sample.php' ), function ( $f ) { return file_exists( ABSPATH . $f ); } );
    $hello         = file_exists( WP_PLUGIN_DIR . '/hello.php' );
    $ico_ok        = ! direktolog_setup_theme_file( 'assets/brand/favicon.ico' ) || file_exists( ABSPATH . 'favicon.ico' );
    $locales       = 0;
    foreach ( is_multisite() ? array() : get_users( array( 'role__in' => array( 'administrator', 'editor' ), 'fields' => 'ID' ) ) as $uid ) { /* в сети сайтов язык профиля не наш (см. direktolog_setup_run) */
        $l        = (string) get_user_meta( $uid, 'locale', true );
        $locales += ( '' !== $l && 'ru_RU' !== $l ) ? 1 : 0;
    }
    $no_write = ! direktolog_setup_can_write() ? ' Хостинг не даёт менять файлы из админки: сделайте это в файловом менеджере хостинга.' : '';
    return array(
        'icon'     => array( 'Значок «Д» во вкладке, в поиске, на телефоне, в админке и на входе', (bool) get_option( 'site_icon' ) && $ico_ok, 'Файл favicon.ico кладётся в корень сайта: его спрашивают роботы поисковиков.' . ( $ico_ok ? '' : $no_write ) ),
        'name'     => array( 'Название сайта «' . $brand . '», без стандартного описания', wp_specialchars_decode( (string) get_option( 'blogname' ), ENT_QUOTES ) === $brand && '' === (string) get_option( 'blogdescription' ), 'Видно во вкладке браузера и в поиске.' ),
        'lang'     => array( 'Русский язык сайта и админки', ( 'ru_RU' === get_option( 'WPLANG' ) || 'ru_RU' === get_locale() ) && ! $locales, 'Если перевода WordPress ещё нет, он скачается; язык профилей администраторов становится языком сайта.' ),
        'time'     => array( 'Время Москвы, даты вида 28.11.2026, неделя с понедельника', 'Europe/Moscow' === get_option( 'timezone_string' ) && 'd.m.Y' === get_option( 'date_format' ) && 'H:i' === get_option( 'time_format' ) && 1 === (int) get_option( 'start_of_week' ), 'Время заявок из форм и дата обновления политик.' ),
        'links'    => array( 'Красивые адреса страниц (/ru/, /download/, /support/)', '' !== (string) get_option( 'permalink_structure' ) && 'direktolog-theme' === get_template(), 'Без них скрытые страницы не открываются.' ),
        'comments' => array( 'Комментарии, пингбэки и аватары выключены', 'closed' === get_option( 'default_comment_status' ) && 'closed' === get_option( 'default_ping_status' ) && ! get_option( 'show_avatars' ) && 0 === $open_comments, 'У лендинга нет комментариев, а спам через них приходит.' ),
        'sample'   => array( 'Убраны «Привет, мир!», страница-пример и тестовый комментарий', ! direktolog_setup_sample_content() && ! direktolog_setup_sample_comment(), 'Чтобы они не попали в поиск.' ),
        'legal'    => array( 'Политика, условия, cookies и согласие на обработку данных: по одной странице с чистым адресом', $legal && ! direktolog_setup_old_legal() && ! direktolog_setup_legal_slugs(), 'Копии от прежних версий удаляются, адреса вида /privacy-policy-3/ становятся /privacy-policy/.' ),
        'files'    => array( 'Удалены readme.html, license.txt и wp-config-sample.php', ! $files, 'readme.html показывает всем версию WordPress.' . ( $files ? $no_write : '' ) ),
        'hello'    => array( 'Удалён пример плагина Hello Dolly', ! $hello, 'Он ничего не делает и только висит в списке.' ),
        'menus'    => array( 'Меню в шапке и подвале (Внешний вид → Меню)', 'direktolog-theme' === get_template() && ! direktolog_setup_menus_missing(), 'Пункты: «Для бизнеса», «Возможности», «Вопросы», «Скоро на iPhone». Своё меню владельца не заменяется.' ),
    );
}

/**
 * Выполняет настройку. $full = true (кнопка «Настроить всё» и самый первый запуск на сайте): ставит язык, время, форматы
 * и формат адресов как нужно сайту. $full = false (после обновлений плагина): меняет их, только если там стоит значение
 * WordPress по умолчанию, чтобы не перезаписать то, что владелец выбрал сам. Возвращает число изменений.
 */
function direktolog_setup_run( $full = true ) {
    global $wpdb;
    if ( ! direktolog_setup_lock() ) {
        return false; /* настройка уже идёт в соседнем запросе (вторая вкладка админки, двойное нажатие) */
    }
    $done  = 0;
    $done += direktolog_setup_icon();
    $brand = (string) direktolog_core_value( 'brand', 'Директолог' );
    $name  = (string) get_option( 'blogname' );
    if ( $brand && wp_specialchars_decode( $name, ENT_QUOTES ) !== $brand && ( $full || direktolog_setup_name_is_default( $name ) ) ) {
        update_option( 'blogname', $brand );
        ++$done;
    }
    if ( '' !== (string) get_option( 'blogdescription' ) && ( $full || direktolog_setup_is_default( 'blogdescription', get_option( 'blogdescription' ) ) ) ) {
        update_option( 'blogdescription', '' );
        ++$done;
    }
    /* Язык сайта и профилей администраторов (хостинг часто ставит украинский или английский) */
    if ( $full && 'ru_RU' !== get_option( 'WPLANG' ) ) {
        require_once ABSPATH . 'wp-admin/includes/translation-install.php';
        $have = in_array( 'ru_RU', get_available_languages(), true );
        /* install_languages: в сети сайтов перевод общий для всех сайтов, его ставит только суперадминистратор */
        if ( ! $have && current_user_can( 'install_languages' ) && function_exists( 'wp_can_install_language_pack' ) && wp_can_install_language_pack() ) {
            $have = (bool) wp_download_language_pack( 'ru_RU' );
        }
        if ( $have ) {
            update_option( 'WPLANG', 'ru_RU' );
            ++$done;
        }
    }
    /* В сети сайтов язык профиля общий для всех сайтов сети: сбросив его здесь, мы поменяли бы человеку язык и на чужих сайтах */
    if ( $full && ! is_multisite() && 'ru_RU' === get_option( 'WPLANG' ) ) {
        foreach ( get_users( array( 'role__in' => array( 'administrator', 'editor' ), 'fields' => 'ID' ) ) as $uid ) {
            $l = (string) get_user_meta( $uid, 'locale', true );
            if ( '' !== $l && 'ru_RU' !== $l ) {
                update_user_meta( $uid, 'locale', '' );
                ++$done;
            }
        }
    }
    /* Время и даты */
    foreach ( array( 'timezone_string' => 'Europe/Moscow', 'date_format' => 'd.m.Y', 'time_format' => 'H:i' ) as $k => $v ) {
        $now = (string) get_option( $k );
        if ( $now !== $v && ( $full || direktolog_setup_is_default( $k, $now ) ) ) {
            update_option( $k, $v );
            ++$done;
        }
    }
    if ( $full && 1 !== (int) get_option( 'start_of_week' ) ) {
        update_option( 'start_of_week', 1 );
        ++$done;
    }
    /* Адреса: только если стоят «некрасивые» (?p=123). Свою структуру владельца не трогаем. */
    if ( '' === (string) get_option( 'permalink_structure' ) ) {
        global $wp_rewrite;
        $wp_rewrite->set_permalink_structure( '/%postname%/' );
        ++$done;
    }
    /* Комментарии */
    foreach ( array( 'default_comment_status' => 'closed', 'default_ping_status' => 'closed', 'default_pingback_flag' => 0, 'show_avatars' => 0 ) as $k => $v ) {
        if ( $full && (string) get_option( $k ) !== (string) $v ) {
            update_option( $k, $v );
            ++$done;
        }
    }
    /* Уже открытые комментарии у записей закрываются только полной настройкой: владелец мог открыть их сам */
    $open = $full ? $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE comment_status = 'open' OR ping_status = 'open'" ) : array(); // phpcs:ignore
    if ( $open ) {
        $wpdb->query( "UPDATE {$wpdb->posts} SET comment_status = 'closed', ping_status = 'closed' WHERE comment_status = 'open' OR ping_status = 'open'" ); // phpcs:ignore
        foreach ( $open as $pid ) {
            clean_post_cache( (int) $pid );
        }
        $done += count( $open );
    }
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
    /* Документы: при полной настройке недостающие страницы создаются; копии прежних версий уходят в корзину
       (их можно вернуть), выбранным возвращаются чистые адреса. Бережная настройка после обновления страниц не создаёт:
       владелец мог скрыть документ сам. */
    if ( $full ) {
        $done += (int) direktolog_core_create_pages();
    } else {
        if ( ! get_option( 'direktolog_consent_page_v' ) ) {
            /* Новый документ «Согласие на обработку персональных данных» (с версии 1.5) создаётся один раз и на уже настроенных сайтах */
            $done += (int) direktolog_core_create_pages( array( 'consent' ) );
        }
        /* Остальные документы бережная настройка не создаёт, но существующие страницы снова связывает с настройками:
           после удаления и новой установки плагина номера страниц стёрты, а сами страницы остались */
        direktolog_core_create_pages( array(), true );
    }
    update_option( 'direktolog_consent_page_v', 1, false );
    foreach ( direktolog_setup_old_legal() as $p ) {
        if ( wp_trash_post( $p->ID ) ) {
            ++$done;
        }
    }
    foreach ( direktolog_setup_legal_slugs() as $id => $slug ) {
        if ( ! get_page_by_path( $slug, OBJECT, 'page' ) ) {
            wp_update_post( array( 'ID' => $id, 'post_name' => $slug ) ); /* WordPress сам запомнит старый адрес и будет переводить с него */
            ++$done;
        }
    }
    /* Файлы: favicon.ico в корень (если его там нет), лишние файлы и Hello Dolly — только если хостинг разрешает */
    if ( direktolog_setup_can_write() ) {
        $ico = direktolog_setup_theme_file( 'assets/brand/favicon.ico' );
        if ( $ico && ! file_exists( ABSPATH . 'favicon.ico' ) && @copy( $ico, ABSPATH . 'favicon.ico' ) ) { // phpcs:ignore
            ++$done;
        }
        foreach ( array( 'readme.html', 'license.txt', 'wp-config-sample.php' ) as $f ) {
            if ( file_exists( ABSPATH . $f ) && @unlink( ABSPATH . $f ) ) { // phpcs:ignore
                ++$done;
            }
        }
        if ( file_exists( WP_PLUGIN_DIR . '/hello.php' ) && current_user_can( 'delete_plugins' ) ) {
            if ( ! function_exists( 'deactivate_plugins' ) ) {
                require_once ABSPATH . 'wp-admin/includes/plugin.php';
            }
            deactivate_plugins( 'hello.php', true );
            if ( @unlink( WP_PLUGIN_DIR . '/hello.php' ) ) { // phpcs:ignore
                ++$done;
            }
        }
    }
    /* Меню: создаётся, только если в области его ещё нет */
    $done += direktolog_setup_menus();
    flush_rewrite_rules( true );
    direktolog_core_purge_caches();
    direktolog_setup_unlock();
    return $done;
}

/**
 * Замок: на сайте одновременно идёт только одна настройка. Без него несколько вкладок админки сразу после обновления
 * (или двойное нажатие «Настроить всё») запускали её параллельно: 8 одновременных запросов давали по два-три набора
 * пунктов в каждом меню, до 8 значков в медиатеке, а выбранное в настройках «Согласие» оказывалось в корзине.
 * Строка вставляется через INSERT IGNORE (успевает ровно один запрос). Замок оборвавшегося запроса (лимит времени хостинга)
 * считается брошенным через max_execution_time + 30 с, но не раньше чем через 2 минуты.
 */
function direktolog_setup_lock() {
    global $wpdb;
    $now   = time();
    $stale = max( 120, (int) ini_get( 'max_execution_time' ) + 30 );
    // phpcs:disable WordPress.DB.DirectDatabaseQuery
    $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name = 'direktolog_setup_lock' AND option_value + 0 < %d", $now - $stale ) );
    $got = (bool) $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES ('direktolog_setup_lock', %s, 'off')", (string) $now ) );
    // phpcs:enable
    return $got;
}
function direktolog_setup_unlock() {
    global $wpdb;
    $wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name = 'direktolog_setup_lock'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
}

/**
 * Плагин уже стоял на этом сайте: остались его настройки (версии 1.0–1.1 других отметок не ставили) или, после удаления
 * плагина, его страницы документов (в любом статусе, и в корзине), значок или меню.
 */
function direktolog_setup_seen_before() {
    global $wpdb;
    if ( false !== get_option( DIREKTOLOG_CORE_OPTION ) ) {
        return true;
    }
    $page = $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'page' AND post_content LIKE %s LIMIT 1", '%' . $wpdb->esc_like( '[direktolog_legal' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
    $icon = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'meta_key' => '_direktolog_icon', 'fields' => 'ids', 'numberposts' => 1 ) ); // phpcs:ignore
    return $page || $icon || wp_get_nav_menu_object( 'Директолог: шапка' );
}

/*
 * Настройка запускается сама при первом заходе администратора в админку (и при включении плагина или темы).
 * Первый раз на сайте — полная; после каждого обновления плагина — бережная: значок, примеры, документы, файлы,
 * а язык, время, форматы и название меняются, только если там стоит значение WordPress по умолчанию.
 */
define( 'DIREKTOLOG_SETUP_V', '5' ); /* 4: меню в шапке и подвале, страница согласия на обработку данных; 5: связать уцелевшие документы с настройками */
/** Один запуск: полный, если на этом сайте настройки ещё не было, иначе бережный. Отмечает версию, чтобы не повторяться. */
function direktolog_setup_once() {
    /* Полная только на сайте, где настройка не запускалась ни разу: версии плагина до 1.3 отмечали лишь direktolog_setup_v,
       1.0–1.1 не отмечали ничего, а удаление плагина стирает отметки (см. direktolog_setup_seen_before).
       «running»: прошлая полная настройка оборвалась (лимит времени хостинга, например на скачивании перевода) — она повторяется. */
    $state = get_option( 'direktolog_setup_full' );
    $first = 'running' === $state || ( ! $state && false === get_option( 'direktolog_setup_v' ) && ! direktolog_setup_seen_before() );
    update_option( 'direktolog_setup_v', DIREKTOLOG_SETUP_V );
    update_option( 'direktolog_setup_full', $first ? 'running' : 1 );
    $n = direktolog_setup_run( $first );
    if ( $first && false !== $n ) {
        update_option( 'direktolog_setup_full', 1 );
    }
    return (int) $n;
}
function direktolog_setup_auto() {
    if ( ! current_user_can( 'manage_options' ) || wp_doing_ajax() || ( DIREKTOLOG_SETUP_V === get_option( 'direktolog_setup_v' ) && 'running' !== get_option( 'direktolog_setup_full' ) ) ) {
        return;
    }
    direktolog_setup_once();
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
    /* Блокнот Windows сохраняет UTF-8 с BOM: json_decode такой файл не читает */
    $json = preg_replace( '/^\xEF\xBB\xBF/', '', (string) $json );
    if ( '' === trim( $json ) ) {
        return 'nofile';
    }
    $data = json_decode( $json, true );
    if ( ! is_array( $data ) ) {
        return 'bad_json';
    }
    if ( isset( $data['settings'] ) && empty( $data['direktolog'] ) ) {
        return 'empty'; /* выгрузка другого продукта ({"pixelora":1,"settings":{…}}) не переименовывает сайт */
    }
    $in = isset( $data['settings'] ) && is_array( $data['settings'] ) ? $data['settings'] : $data;
    unset( $in['_page'], $in['direktolog'], $in['version'], $in['from'], $in['date'] );
    foreach ( array_keys( $in ) as $k ) {
        if ( 0 === strpos( (string) $k, 'page_' ) ) {
            unset( $in[ $k ] );
        }
    }
    /* Считаются только настройки Директолога: чужой JSON (или список) не должен давать «Настройки загружены» */
    $known = array_intersect_key( $in, direktolog_core_all_fields() + array( 'texts' => 1, 'extras' => 1 ) );
    /* Значение не того типа (список вместо адреса) не записывается и в «полей: N» не считается */
    $known = array_filter(
        $known,
        function ( $v, $k ) {
            return in_array( $k, array( 'texts', 'extras' ), true ) ? is_array( $v ) : is_scalar( $v );
        },
        ARRAY_FILTER_USE_BOTH
    );
    if ( ! $known ) {
        return 'empty';
    }
    $clean = direktolog_core_sanitize( $in ); /* без _page: меняются только поля из файла, остальное остаётся как было */
    /* Уже очищено. Второй проход того же фильтра (register_setting) брал тексты из базы и возвращал те, что файл очищает ("h1": "") */
    $hook = 'sanitize_option_' . DIREKTOLOG_CORE_OPTION;
    $had  = remove_filter( $hook, 'direktolog_core_sanitize' );
    update_option( DIREKTOLOG_CORE_OPTION, $clean );
    if ( $had ) {
        add_filter( $hook, 'direktolog_core_sanitize' );
    }
    return count( $known );
}

/* ---------- Обработчики кнопок ---------- */

function direktolog_setup_handle_run() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( 'Недостаточно прав.' );
    }
    check_admin_referer( 'direktolog_setup_run' );
    $n = direktolog_setup_run( true );
    update_option( 'direktolog_setup_full', 1 );
    update_option( 'direktolog_setup_v', DIREKTOLOG_SETUP_V );
    /* false: настройка уже идёт (вторая вкладка, двойной щелчок) — «Изменений: 0» здесь было бы неправдой */
    wp_safe_redirect( admin_url( 'admin.php?page=direktolog-setup&ran=' . ( false === $n ? 'busy' : (int) $n ) ) );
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
    $file = ( isset( $_FILES['file']['tmp_name'] ) && is_string( $_FILES['file']['tmp_name'] ) ) ? $_FILES['file']['tmp_name'] : ''; // phpcs:ignore -- file[] (массив) раньше давал фатальную ошибку
    $r    = null;
    if ( '' !== $file && is_uploaded_file( $file ) ) {
        if ( (int) $_FILES['file']['size'] < 1048576 ) { // phpcs:ignore
            $json = (string) file_get_contents( $file ); // phpcs:ignore
        } else {
            $r = 'too_big'; /* раньше молча считалось «не файл настроек» */
        }
    } elseif ( isset( $_FILES['file']['error'] ) && in_array( $_FILES['file']['error'], array( UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE ), true ) ) { // phpcs:ignore
        $r = 'too_big'; /* больше, чем разрешает хостинг (upload_max_filesize) */
    } elseif ( isset( $_POST['json'] ) && is_string( $_POST['json'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
        $json = wp_unslash( $_POST['json'] ); // phpcs:ignore
        if ( strlen( $json ) >= 1048576 ) {
            $r = 'too_big'; /* тот же предел, что у файла: 10 МБ, вставленные в поле, попадали в настройки и в каждую страницу */
        }
    }
    if ( null === $r ) {
        $r = direktolog_setup_import( $json );
    }
    $q = is_int( $r ) ? 'imported=' . $r : 'import_error=' . rawurlencode( $r ); /* только код: текст ошибки берётся из списка на экране */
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
    /* Просьба включить тему выводит direktolog_core_notices() на всех экранах Директолога */

    // phpcs:disable WordPress.Security.NonceVerification
    if ( isset( $_GET['ran'] ) && 'busy' === $_GET['ran'] ) {
        echo '<div class="notice notice-warning"><p>Настройка уже идёт в другой вкладке. Обновите страницу через минуту.</p></div>';
    } elseif ( isset( $_GET['ran'] ) ) {
        echo '<div class="notice notice-success"><p>Готово. Изменений: ' . (int) $_GET['ran'] . '.</p></div>';
    }
    if ( isset( $_GET['visible'] ) ) {
        echo '<div class="notice notice-success"><p>' . ( '1' === $_GET['visible'] ? 'Сайт открыт для поисковиков.' : 'Сайт закрыт от поисковиков.' ) . '</p></div>';
    }
    if ( isset( $_GET['imported'] ) ) {
        echo '<div class="notice notice-success"><p>Настройки загружены, полей: ' . (int) $_GET['imported'] . '. Проверьте «Обзор»: там видно, что ещё не заполнено.</p></div>';
    }
    $import_errors = array(
        'bad_json' => 'Файл не читается: это не файл настроек Директолога.',
        'empty'    => 'В файле нет настроек Директолога.',
        'nofile'   => 'Выберите файл настроек (.json) или вставьте его содержимое.',
        'too_big'  => 'Файл больше 1 МБ: это не файл настроек Директолога.',
    );
    $ie = isset( $_GET['import_error'] ) ? sanitize_key( wp_unslash( $_GET['import_error'] ) ) : '';
    if ( isset( $import_errors[ $ie ] ) ) {
        echo '<div class="notice notice-error"><p>' . esc_html( $import_errors[ $ie ] ) . '</p></div>';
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
    echo '<p class="description">Делает то, что отмечено крестиком в списке выше: название сайта, язык, московское время, адреса, комментарии, документы, меню. Ваши страницы, записи и тексты Директолога остаются как есть.</p></form></div>';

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
