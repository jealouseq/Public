<?php
/**
 * /ios — "PixelRedact is coming to iPhone" page: the e-mail form "tell me when it is released".
 * The address is sent to the owner by e-mail (the same address as the support form). Nothing is stored in the database
 * except small per-visitor counters that limit spam.
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** Form state shared with the template: status (''|sent|invalid|fail|rate|expired), errors (field => true), email. */
function direktolog_ios_state( $new = null ) {
    static $state = null;
    if ( null === $state ) {
        $state = array( 'status' => '', 'errors' => array(), 'email' => '' );
    }
    if ( is_array( $new ) ) {
        $state = $new;
    }
    return $state;
}

function direktolog_ios_handle() {
    if ( ! direktolog_is_ios() ) {
        return;
    }
    $method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( (string) $_SERVER['REQUEST_METHOD'] ) : 'GET';
    $state  = direktolog_ios_state();

    if ( 'POST' !== $method || ! isset( $_POST['direktolog_ios_nonce'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
        if ( isset( $_GET['sent'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
            $state['status'] = 'sent';
            direktolog_ios_state( $state );
        }
        return;
    }

    /* The owner switched the form off: old open tabs and bots get nothing sent. */
    if ( ! dl_on( 'show_ios_form' ) ) {
        return;
    }

    $typed   = isset( $_POST['ios_email'] ) && is_string( $_POST['ios_email'] ) ? substr( sanitize_text_field( wp_unslash( $_POST['ios_email'] ) ), 0, 120 ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
    $email   = sanitize_email( $typed );
    $consent = ! empty( $_POST['ios_consent'] ); // phpcs:ignore WordPress.Security.NonceVerification

    $nonce = is_string( $_POST['direktolog_ios_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['direktolog_ios_nonce'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
    if ( ! wp_verify_nonce( $nonce, 'direktolog_ios' ) ) {
        /* A tab left open overnight: what the visitor typed comes back, only the page needs a new send. */
        direktolog_ios_state( array( 'status' => 'expired', 'errors' => array(), 'email' => $typed, 'consent' => $consent ) );
        return;
    }

    /* Honeypot: real visitors never see this field. Pretend everything worked. */
    $trap = '';
    foreach ( array( 'dlhp_ios', 'ios_website' ) as $trap_field ) { /* the second name is the old one: forms opened before the update */
        if ( isset( $_POST[ $trap_field ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
            $trap .= sanitize_text_field( wp_unslash( $_POST[ $trap_field ] ) ); // phpcs:ignore WordPress.Security.NonceVerification
        }
    }
    if ( '' !== $trap ) {
        direktolog_ios_done();
        return;
    }

    $errors  = array();
    if ( ! is_email( $email ) || strlen( $email ) > 120 ) {
        $errors['email'] = true;
    }
    if ( ! $consent ) {
        $errors['consent'] = true;
    }
    if ( $errors ) {
        /* В поле возвращается то, что человек ввёл (а не пустая строка): опечатку проще поправить, чем набрать адрес заново */
        direktolog_ios_state( array( 'status' => 'invalid', 'errors' => $errors, 'email' => $typed, 'consent' => $consent ) );
        return;
    }

    /* At most 5 sign-ups per hour from one connection (mobile carriers share one address between many people;
       IPv6 counts the whole /64 network) and 200 per hour for the whole site. */
    $tkey = 'direktolog_ios_' . wp_hash( direktolog_rate_bucket( direktolog_support_ip() ) );
    /* Место в лимите берётся сразу и атомарно, до письма: одновременные запросы не проскочат мимо лимита */
    if ( direktolog_rate_hit( $tkey ) > 5 || direktolog_rate_hit( 'direktolog_ios_all' ) > 200 ) {
        direktolog_ios_state( array( 'status' => 'rate', 'errors' => array(), 'email' => $typed, 'consent' => $consent ) );
        return;
    }

    $lines   = array(
        'Новая подписка: сообщить о выходе приложения на iPhone',
        '',
        'Почта: ' . $email,
        count( direktolog_languages() ) > 1 ? 'Язык сайта: ' . direktolog_lang() : null, /* при одном языке строка — лишний шум */
        'Дата: ' . wp_date( 'd.m.Y H:i T' ),
        '',
        'Сайт этот адрес не сохраняет: перенесите его в свой список, чтобы написать, когда выйдет версия для iPhone.',
    );
    $lines   = array_filter( $lines, function ( $line ) { return null !== $line; } );
    $headers = array( 'Content-Type: text/plain; charset=UTF-8', 'Reply-To: ' . $email );
    $subject = '[' . direktolog_option( 'brand' ) . '] Подписка на выход для iPhone';
    $to      = direktolog_support_recipient();
    $sent    =$to ? wp_mail( $to, $subject, implode( "\n", $lines ), $headers ) : false;
    if ( ! $sent ) {
        direktolog_ios_state( array( 'status' => 'fail', 'errors' => array(), 'email' => $typed, 'consent' => $consent ) );
        return;
    }
    direktolog_ios_done( true );
}

/**
 * Post/Redirect/Get: a refresh does not send the form twice.
 * $real: a real sign-up (not the spam trap) — a 10-minute cookie lets the page count it once for the ads.
 */
function direktolog_ios_done( $real = false ) {
    if ( $real && ! headers_sent() ) {
        setcookie( 'direktolog_ios_done', '1', time() + 600, '/', '', is_ssl(), false );
    }
    wp_safe_redirect( add_query_arg( 'sent', '1', home_url( '/' . direktolog_lang() . '/ios/' ) ) . '#notify' );
    exit;
}
add_action( 'wp', 'direktolog_ios_handle', 5 );
