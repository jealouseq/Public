<?php
/**
 * /support — contact form ("анкета") handling.
 * The form is posted to /support/ itself. Messages are sent by e-mail to the support address
 * (PixelRedact → Компания → «Email для обращений», or the main e-mail, or the site admin e-mail).
 * Nothing is stored in the database except a small per-visitor counter that limits spam.
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function direktolog_support_types() {
    return array( 'install', 'launch', 'notify', 'connect', 'other' );
}

/** Where the messages go. */
function direktolog_support_recipient() {
    foreach ( array( 'support_email', 'email' ) as $key ) {
        $mail = sanitize_email( (string) direktolog_option( $key ) );
        if ( $mail ) {
            return $mail;
        }
    }
    return sanitize_email( (string) get_option( 'admin_email' ) );
}

function direktolog_support_len( $text ) {
    return function_exists( 'mb_strlen' ) ? mb_strlen( $text, 'UTF-8' ) : strlen( $text );
}

function direktolog_support_cut( $text, $max ) {
    return function_exists( 'mb_substr' ) ? mb_substr( $text, 0, $max, 'UTF-8' ) : substr( $text, 0, $max );
}

/** Form state shared with the template: status (''|sent|invalid|fail|rate|expired), errors (field => true), values. */
function direktolog_support_state( $new = null ) {
    static $state = null;
    if ( null === $state ) {
        $state = array( 'status' => '', 'errors' => array(), 'values' => array() );
    }
    if ( is_array( $new ) ) {
        $state = $new;
    }
    return $state;
}

function direktolog_support_handle() {
    if ( ! direktolog_is_support() ) {
        return;
    }
    $method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( (string) $_SERVER['REQUEST_METHOD'] ) : 'GET';
    $state  = direktolog_support_state();

    if ( 'POST' !== $method || ! isset( $_POST['direktolog_support_nonce'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
        if ( isset( $_GET['sent'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
            $state['status'] = 'sent';
            direktolog_support_state( $state );
        }
        return;
    }

    $clean = function ( $key, $max ) {
        $v = isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
        return direktolog_support_cut( trim( $v ), $max );
    };

    $type = $clean( 'sp_type', 20 );
    $desc = isset( $_POST['sp_desc'] ) && is_string( $_POST['sp_desc'] ) ? sanitize_textarea_field( wp_unslash( $_POST['sp_desc'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
    $values = array(
        'name'    => $clean( 'sp_name', 80 ),
        'email'   => $clean( 'sp_email', 120 ),
        'phone'   => preg_replace( '/[^0-9+()\-\s]/', '', $clean( 'sp_phone', 30 ) ),
        'device'  => $clean( 'sp_device', 80 ),
        'android' => $clean( 'sp_android', 30 ),
        'type'    => in_array( $type, direktolog_support_types(), true ) ? $type : '',
        'desc'    => direktolog_support_cut( trim( $desc ), 3000 ),
        'consent' => ! empty( $_POST['sp_consent'] ) ? '1' : '', // phpcs:ignore WordPress.Security.NonceVerification
    );

    $nonce = isset( $_POST['direktolog_support_nonce'] ) && is_string( $_POST['direktolog_support_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['direktolog_support_nonce'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
    if ( ! wp_verify_nonce( $nonce, 'direktolog_support' ) ) {
        /* A tab left open for a day: the text the visitor wrote comes back in the form, only the sending must be repeated. */
        direktolog_support_state( array( 'status' => 'expired', 'errors' => array(), 'values' => $values ) );
        return;
    }

    /* Honeypot: real visitors never see this field (its name is not a real address-book field, so browsers do not autofill it).
       The old field name is still checked for forms that were open before the update. */
    if ( '' !== $clean( 'dlhp_sp', 40 ) || '' !== $clean( 'sp_website', 40 ) ) {
        direktolog_support_done();
        return;
    }

    $errors = array();
    if ( ! is_email( $values['email'] ) ) {
        $errors['email'] = true;
    }
    /* Модель телефона необязательна: на Android браузер обычно подставляет её сам, а лишнее обязательное поле отпугивает. */
    if ( '' === $values['type'] ) {
        $errors['type'] = true;
    }
    if ( direktolog_support_len( $values['desc'] ) < 10 ) {
        $errors['desc'] = true;
    }
    if ( '' === $values['consent'] ) {
        $errors['consent'] = true;
    }
    if ( $errors ) {
        direktolog_support_state( array( 'status' => 'invalid', 'errors' => $errors, 'values' => $values ) );
        return;
    }

    /* At most 5 messages per hour from one connection (a mobile carrier can put many people behind one address;
       on IPv6 the whole /64 network counts as one), and 200 per hour for the whole site (a flood stopper). */
    /* Место в лимите берётся сразу и атомарно, до письма: одновременные запросы не проскочат мимо лимита */
    $tkey = 'direktolog_sp_' . wp_hash( direktolog_rate_bucket( direktolog_support_ip() ) ); /* salted, so the stored key cannot be turned back into an address */
    if ( direktolog_rate_hit( $tkey ) > 5 || direktolog_rate_hit( 'direktolog_sp_all' ) > 200 ) {
        direktolog_support_state( array( 'status' => 'rate', 'errors' => array(), 'values' => $values ) );
        return;
    }

    $defaults = direktolog_default_copy();
    $type_ru  = isset( $defaults['ru'][ 'sp_t_' . $values['type'] ] ) ? $defaults['ru'][ 'sp_t_' . $values['type'] ] : $values['type'];
    $ua       = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
    $lines    = array(
        'Новое обращение со страницы /support',
        '',
        'Тип проблемы: ' . $type_ru,
        'Имя: ' . ( '' !== $values['name'] ? $values['name'] : '—' ),
        'Почта: ' . $values['email'],
        'Телефон: ' . ( '' !== $values['phone'] ? $values['phone'] : '—' ),
        'Модель телефона: ' . ( '' !== $values['device'] ? $values['device'] : '—' ),
        'Версия Android: ' . ( '' !== $values['android'] ? $values['android'] : '—' ),
        count( direktolog_languages() ) > 1 ? 'Язык сайта: ' . direktolog_lang() : null, /* при одном языке строка — лишний шум */
        '',
        'Описание:',
        $values['desc'],
        '',
        'Браузер: ' . $ua,
        '',
        'Чтобы ответить, нажмите «Ответить»: письмо уйдёт на ' . $values['email'] . '.',
    );
    $lines   = array_filter( $lines, function ( $line ) { return null !== $line; } );
    $headers = array( 'Content-Type: text/plain; charset=UTF-8', 'Reply-To: ' . $values['email'] );
    $subject = '[' . direktolog_option( 'brand' ) . '] Обращение: ' . $type_ru;

    $sent =direktolog_support_recipient() ? wp_mail( direktolog_support_recipient(), $subject, implode( "\n", $lines ), $headers ) : false;
    if ( ! $sent ) {
        direktolog_support_state( array( 'status' => 'fail', 'errors' => array(), 'values' => $values ) );
        return;
    }
    direktolog_support_done();
}

/** True when $ip lies inside the network $cidr (IPv4 or IPv6). */
function direktolog_ip_in_cidr( $ip, $cidr ) {
    list( $net, $bits ) = array_pad( explode( '/', $cidr, 2 ), 2, null );
    $a = @inet_pton( $ip );
    $b = @inet_pton( $net );
    if ( false === $a || false === $b || strlen( $a ) !== strlen( $b ) ) {
        return false;
    }
    $bits  = null === $bits ? strlen( $a ) * 8 : (int) $bits;
    $bytes = intdiv( $bits, 8 );
    if ( $bytes && 0 !== strncmp( $a, $b, $bytes ) ) {
        return false;
    }
    $rest = $bits % 8;
    if ( $rest ) {
        $mask = ( 0xFF << ( 8 - $rest ) ) & 0xFF;
        return ( ord( $a[ $bytes ] ) & $mask ) === ( ord( $b[ $bytes ] ) & $mask );
    }
    return true;
}

/**
 * Visitor address for the rate limit. REMOTE_ADDR is what the server really saw. A header that names the visitor
 * (Cloudflare's, or X-Real-IP from a proxy on the same network) is believed only when the request really came from that proxy,
 * otherwise anybody could invent an address per request and skip the limit. A site behind another proxy can set it with the
 * "direktolog_client_ip" filter.
 */
function direktolog_support_ip() {
    $remote = isset( $_SERVER['REMOTE_ADDR'] ) ? trim( sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) ) : '';
    $ip     = filter_var( $remote, FILTER_VALIDATE_IP ) ? $remote : '';
    if ( $ip ) {
        $cloudflare = array(
            '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18', '108.162.192.0/18', '190.93.240.0/20',
            '188.114.96.0/20', '197.234.240.0/22', '198.41.128.0/17', '162.158.0.0/15', '104.16.0.0/13', '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
            '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32', '2405:8100::/32', '2a06:98c0::/29', '2c0f:f248::/32',
        );
        $local_proxy = ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE );
        $from_cf     = false;
        foreach ( $cloudflare as $range ) {
            if ( direktolog_ip_in_cidr( $ip, $range ) ) {
                $from_cf = true;
                break;
            }
        }
        /* Локальному прокси (nginx, Docker) верим только в X-Real-IP: заголовок Cloudflare посетитель может прислать сам. */
        $keys = $from_cf ? array( 'HTTP_CF_CONNECTING_IP' ) : ( $local_proxy ? array( 'HTTP_X_REAL_IP' ) : array() );
        foreach ( $keys as $key ) {
            if ( ! empty( $_SERVER[ $key ] ) ) {
                $forwarded = trim( sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) ) );
                if ( filter_var( $forwarded, FILTER_VALIDATE_IP ) ) {
                    $ip = $forwarded;
                    break;
                }
            }
        }
    }
    return (string) apply_filters( 'direktolog_client_ip', $ip );
}

/**
 * What the rate limit counts as "one visitor": the IPv4 address, or the /64 network of an IPv6 address
 * (one phone or home gets a whole /64 and could otherwise use a new address for every message).
 */
/**
 * Счётчик попыток за час. Окно в один час начинается с первой попытки и не продлевается следующими
 * (иначе «5 в час» превращалось бы в «5 подряд без часового перерыва»), через час счётчик начинается заново.
 * Прибавление атомарное: прежнее «прочитать транзиент, записать +1» теряло попытки при одновременных запросах
 * (20 параллельных отправок формы давали до 14 писем вместо 5, 20 неудачных входов считались за 10).
 * Без внешнего кэша объектов счётчик — две строки в таблице настроек с именами транзиента (просроченные WordPress
 * удаляет сам), с Redis / Memcached — ключ в кэше (там add и incr атомарны).
 */
function direktolog_rate_names( $key ) {
    return array( '_transient_' . $key . '_n', '_transient_timeout_' . $key . '_n' ); /* «_n»: не путается со старым форматом счётчика */
}
function direktolog_rate_count( $key ) {
    if ( wp_using_ext_object_cache() ) {
        return (int) wp_cache_get( $key, 'direktolog_rate', true );
    }
    global $wpdb;
    list( $n, $t ) = direktolog_rate_names( $key );
    $rows = $wpdb->get_results( $wpdb->prepare( "SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name IN (%s, %s)", $n, $t ), OBJECT_K ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
    if ( ! isset( $rows[ $n ], $rows[ $t ] ) || (int) $rows[ $t ]->option_value <= time() ) {
        return 0;
    }
    return (int) $rows[ $n ]->option_value;
}
/** Засчитывает одну попытку и возвращает, сколько их стало в текущем окне (с этой). */
function direktolog_rate_hit( $key ) {
    if ( wp_using_ext_object_cache() ) {
        wp_cache_add( $key, 0, 'direktolog_rate', HOUR_IN_SECONDS ); /* уже идущее окно не трогается */
        $count = wp_cache_incr( $key, 1, 'direktolog_rate' );
        if ( false === $count ) { /* ключ вытеснен из кэша между вызовами или кэш не умеет incr: считаем по-старому, не атомарно */
            $count = (int) wp_cache_get( $key, 'direktolog_rate', true ) + 1;
            wp_cache_set( $key, $count, 'direktolog_rate', HOUR_IN_SECONDS );
        }
        return (int) $count;
    }
    global $wpdb;
    list( $n, $t ) = direktolog_rate_names( $key );
    $now = time();
    $end = (string) ( $now + HOUR_IN_SECONDS );
    // phpcs:disable WordPress.DB.DirectDatabaseQuery
    /* Час прошёл: новое окно открывает ровно один из одновременных запросов (тот, чей UPDATE изменил строку) */
    if ( $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND option_value + 0 <= %d", $end, $t, $now ) ) ) {
        $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->options} SET option_value = '0' WHERE option_name = %s", $n ) );
    }
    /* Первая попытка создаёт обе строки; такая же вставка из параллельного запроса пропускается */
    $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'off'), (%s, '0', 'off')", $t, $end, $n ) );
    $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->options} SET option_value = option_value + 1 WHERE option_name = %s", $n ) );
    $count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $n ) );
    // phpcs:enable
    wp_cache_delete( $n, 'options' );
    wp_cache_delete( $t, 'options' );
    return $count;
}
/** Обнуляет счётчик (например, после восстановления пароля: владелец доказал, что почта его). */
function direktolog_rate_clear( $key ) {
    if ( wp_using_ext_object_cache() ) {
        wp_cache_delete( $key, 'direktolog_rate' );
        return;
    }
    global $wpdb;
    list( $n, $t ) = direktolog_rate_names( $key );
    $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name IN (%s, %s)", $n, $t ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
    wp_cache_delete( $n, 'options' );
    wp_cache_delete( $t, 'options' );
}

function direktolog_rate_bucket( $ip ) {
    if ( false !== strpos( $ip, ':' ) ) {
        $bin = @inet_pton( $ip );
        if ( false !== $bin && 16 === strlen( $bin ) ) {
            /* ::ffff:1.2.3.4 — это обычный IPv4-адрес, у каждого посетителя свой (иначе все попали бы в одну корзину) */
            if ( str_repeat( "\0", 10 ) . "\xff\xff" === substr( $bin, 0, 12 ) ) {
                return (string) inet_ntop( substr( $bin, 12 ) );
            }
            return 'v6:' . bin2hex( substr( $bin, 0, 8 ) );
        }
    }
    return $ip;
}

/** Post/Redirect/Get: a refresh does not send the form twice. */
function direktolog_support_done() {
    $url = add_query_arg( 'sent', '1', home_url( '/' . direktolog_lang() . '/support/' ) );
    wp_safe_redirect( $url );
    exit;
}
add_action( 'wp', 'direktolog_support_handle', 5 );
