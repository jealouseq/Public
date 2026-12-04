<?php
/**
 * Директолог theme: a single-purpose landing page that drives app downloads.
 *
 * Settings (download link, tracking, company data) live in the companion
 * plugin "Директолог — ядро". The theme runs without it, using the defaults below.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'DIREKTOLOG_VERSION', '4.23.7' );
define( 'DIREKTOLOG_DIR', get_template_directory() );
define( 'DIREKTOLOG_URI', get_template_directory_uri() );

require_once DIREKTOLOG_DIR . '/inc/copy.php';
require_once DIREKTOLOG_DIR . '/inc/mockups.php';

/* -------------------------------------------------------------------------
 * Settings
 * ---------------------------------------------------------------------- */

function direktolog_defaults() {
    return array(
        'brand'       => 'Директолог',
        'apk_url'     => '#top',
        'apk_mode'    => 'auto',
        'apk_target'  => 'same',
        'apk_utm'     => 'no',
        'apk_filename' => '',
        'apk_url_ru'  => '',
        'privacy_url' => '',
        'terms_url'   => '',
        'cookies_url' => '',
        'page_privacy' => '',
        'page_terms'   => '',
        'page_cookies' => '',
        'page_consent' => '',
        'consent_url' => '',
        'company'     => '',
        'reg_number'  => '',
        'tax_id'      => '',
        'address'     => '',
        'about'       => '',
        'email'       => '',
        'phone'       => '',
        'hours'       => '',
        'instagram_url' => '',
        'facebook_url'  => '',
        'tiktok_url'    => '',
        'youtube_url'   => '',
        'telegram_url'  => '',
        'extras'        => '',
        'texts'         => '',
        'seo_title'   => '',
        'seo_desc'    => '',
        'og_image'    => '',
        'canonical'   => '',
        'consent'     => '1',
        'ios_step'    => '1',
        'metrika_id'  => '',
        'app_version' => '',
        'app_size'    => '',
        'app_android' => '',
        'app_updated' => '',
        'app_price'   => '',
    );
}

function direktolog_option( $key ) {
    static $saved = null;
    if ( null === $saved ) {
        $saved = get_option( 'direktolog_core_settings', array() );
        $saved = is_array( $saved ) ? $saved : array();
    }
    if ( isset( $saved[ $key ] ) && '' !== $saved[ $key ] ) {
        return $saved[ $key ];
    }
    /* The contact e-mail the owner deliberately cleared stays empty (the built-in address is only for a fresh install). */
    if ( 'email' === $key && is_array( $saved ) && array_key_exists( $key, $saved ) ) {
        return '';
    }
    $defaults = direktolog_defaults();
    return isset( $defaults[ $key ] ) ? $defaults[ $key ] : '';
}

/** Public URL of a legal page: an external link wins, otherwise the page chosen in Директолог settings. */
function direktolog_legal_url( $key ) {
    $url = direktolog_option( $key . '_url' );
    if ( $url ) {
        return $url;
    }
    $id = (int) direktolog_option( 'page_' . $key );
    /* Без плагина текст документа не собрать (на странице остался бы код [direktolog_legal]), ссылку не показываем */
    if ( $id && 'publish' === get_post_status( $id ) && function_exists( 'direktolog_core_sc_legal' ) ) { /* шорткод плагина, а не запасной темы */
        /* The page shows its text in the visitor's language; ?lang= makes the link right even without the language cookie
           (first visit, a reviewer from Meta, a search robot). The /ru/ page HTML is the same for everyone, so it stays cacheable. */
        $link = (string) get_permalink( $id );
        return count( direktolog_languages() ) > 1 ? (string) add_query_arg( 'lang', direktolog_lang(), $link ) : $link;
    }
    return '';
}
/* -------------------------------------------------------------------------
 * Language
 * ---------------------------------------------------------------------- */

function direktolog_languages() {
    /* Сейчас один язык. Чтобы добавить: перевести тексты в inc/copy.php, добавить код сюда и в правила адресов. */
    return apply_filters( 'direktolog_languages', array( 'ru' => 'RU' ) );
}

/** Названия языков в меню (меню показывается, только если языков больше одного). */
function direktolog_language_names() {
    return array( 'ru' => 'Русский', 'en' => 'English', 'kk' => 'Қазақша' );
}

/**
 * One of the theme's own query variables as a plain lowercase key. They are public, so a visitor could send
 * ?direktolog_lang[]=x; anything that is not a short string counts as empty.
 */
function direktolog_qv( $name ) {
    $v = get_query_var( $name );
    return ( is_string( $v ) || is_int( $v ) ) ? sanitize_key( (string) $v ) : '';
}

/** The language written in the address (/ru/ ...), or '' when there is none. */
function direktolog_path_lang() {
    $c = direktolog_qv( 'direktolog_lang' );
    return in_array( $c, array_keys( direktolog_languages() ), true ) ? $c : '';
}

function direktolog_lang() {
    static $lang = null;
    if ( null !== $lang ) {
        return $lang;
    }
    $allowed   = array_keys( direktolog_languages() );
    $candidate = '';
    /* 1. Language in the address (/ru/): always wins, so an ad link always opens in its own language. */
    $query_ready = isset( $GLOBALS['wp_query'] ) && is_object( $GLOBALS['wp_query'] );
    if ( $query_ready ) {
        $candidate = direktolog_qv( 'direktolog_lang' );
    }
    /* 2. ?lang=xx: the links to the legal pages carry the language this way. */
    if ( ! in_array( $candidate, $allowed, true ) && isset( $_GET['lang'] ) && is_string( $_GET['lang'] ) ) {
        $candidate = sanitize_key( wp_unslash( $_GET['lang'] ) );
    }
    /* 3. The visitor's earlier choice, 4. the browser language, 5. Russian. */
    if ( ! in_array( $candidate, $allowed, true ) && isset( $_COOKIE['direktolog_lang'] ) && is_string( $_COOKIE['direktolog_lang'] ) ) {
        $candidate = sanitize_key( wp_unslash( $_COOKIE['direktolog_lang'] ) );
    }
    if ( ! in_array( $candidate, $allowed, true ) && isset( $_SERVER['HTTP_ACCEPT_LANGUAGE'] ) ) {
        /* "en-US,hy;q=0.8,ru;q=0.5": the supported language with the highest weight wins (primary subtag only: hy-AM → hy);
           equal weights keep the browser's order. */
        $header = strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_ACCEPT_LANGUAGE'] ) ) );
        $best_q = 0.0;
        foreach ( explode( ',', $header ) as $part ) {
            $bits = explode( ';', $part );
            $tag  = strtok( trim( $bits[0] ), '-_' );
            $q    = 1.0;
            foreach ( array_slice( $bits, 1 ) as $param ) {
                if ( preg_match( '/^\s*q\s*=\s*([0-9.]+)/', $param, $qm ) ) {
                    $q = (float) $qm[1];
                }
            }
            if ( $tag && $q > $best_q && in_array( $tag, $allowed, true ) ) {
                $candidate = $tag;
                $best_q    = $q;
            }
        }
    }
    $result = in_array( $candidate, $allowed, true ) ? $candidate : 'ru';
    if ( $query_ready && did_action( 'wp' ) ) {
        $lang = $result; /* Cache only once the request is fully parsed (the "wp" action), so an early call by another plugin cannot pin the wrong language. */
    }
    return $result;
}

/** Text typed in Директолог settings → "Тексты", or null when the field was left empty (then the built-in text is used). */
function direktolog_text_override( $lang, $key ) {
    $texts = direktolog_option( 'texts' );
    if ( is_array( $texts ) && isset( $texts[ $lang ][ $key ] ) && '' !== trim( (string) $texts[ $lang ][ $key ] ) ) {
        return (string) $texts[ $lang ][ $key ];
    }
    return null;
}

function direktolog_copy_value( $key ) {
    static $copy = null;
    if ( null === $copy ) {
        $copy = apply_filters( 'direktolog_copy', direktolog_default_copy() );
    }
    foreach ( array_unique( array( direktolog_lang(), 'ru' ) ) as $l ) {
        $o = direktolog_text_override( $l, $key );
        if ( null !== $o ) {
            return $o;
        }
        if ( isset( $copy[ $l ][ $key ] ) && '' !== $copy[ $l ][ $key ] ) {
            return $copy[ $l ][ $key ];
        }
    }
    /* «Сколько стоит?» отвечает поле «Сколько стоит» из настроек: пока оно пустое, вопроса на сайте нет (цену не выдумываем). */
    if ( 'a2' === $key && '' !== trim( (string) direktolog_option( 'app_price' ) ) ) {
        return trim( (string) direktolog_option( 'app_price' ) );
    }
    return $key;
}

/** True when a text exists for the key (in the current language or Russian). Used to hide empty items. */
function direktolog_has_text( $key ) {
    return $key !== direktolog_copy_value( $key );
}

/** Switches saved as "show" checkboxes: everything is visible until the owner unticks it. */
function dl_on( $key ) {
    return '0' !== (string) direktolog_option( $key );
}

/** FAQ slots that should be printed (slot has question and answer, and is not hidden). */
function dl_faq_items() {
    $out = array();
    for ( $i = 1; $i <= 8; $i++ ) {
        if ( dl_on( 'show_faq' . $i ) && direktolog_has_text( 'q' . $i ) && direktolog_has_text( 'a' . $i ) ) {
            $out[] = $i;
        }
    }
    return $out;
}
/* Template helpers. Everything is escaped here so templates stay readable. */

/**
 * Russian typography for escaped text: numbers never break inside («1 200 ₽» stays on one line), a short preposition or
 * conjunction stays with the next word («за сайтом», «в Директе»), «→» never starts a line.
 */
function dl_typo( $text, $max = 22 ) {
    $nb   = "\u{00A0}";
    $text = preg_replace( '/(\d) (?=\d{3}(?!\d))/u', '$1' . $nb, $text );
    $text = preg_replace( '/(\d) (?=₽|%|руб)/u', '$1' . $nb, $text );
    $text = preg_replace( '/ (→|—)/u', $nb . '$1', $text );
    /* Начало слова проверяем просмотром назад, а не захватом: тогда и подряд идущие короткие слова («и в каждом», «и что за неделю»)
       держатся за следующее. С флагом u \s ловит и неразрывный пробел, поэтому после слова ищем только обычный. */
    $text = preg_replace( '/(?<![^\s(«])(в|во|и|а|но|с|со|к|ко|о|об|у|на|за|по|не|ни|до|от|из|для|без|при|про|или|что|как|это|он|мы|вы|их|её|его)[ \t\r\n]+(?=\S)/iu', '$1' . $nb, $text );
    /* Число держится за следующее слово («30 дней», «9 утра», «2 площадки»), частицы — за предыдущее («есть ли»). */
    $text = preg_replace( '/(\d) (?!(?:и|а|в|с|до|на|по|за|от)[\s\x{00A0}])(?=[а-яёА-ЯЁ])/u', '$1' . $nb, $text ); /* «с 1 500 до 6 000» может переноситься перед «до» */
    $text = preg_replace( '/ (ли|же|бы)(?=[\s.,!?:;]|$)/u', $nb . '$1', $text );
    /* Короткое слово, с которого начинается предложение, не висит в конце строки («…идут? Придёт / уведомление»). */
    $text = preg_replace( '/([.?!]) (\p{Lu}\p{Ll}{0,5},?) (?=\S)/u', '$1 $2' . $nb, $text ); /* до 6 букв: «Термины Директа» склеивать не надо, на 280 px «сделать.» оставалось одно */
    /* Названия не разрываются: «Яндекс Директ», «Яндекс Метрика», «Google Play», «App Store». */
    $text = preg_replace( '/(Яндекс|Google|App) (?=Директ|Метрик|ID|Play|Store)/u', '$1' . $nb, $text );
    /* Короткое слово через дефис («минус-слова», «из-за») не рвётся на дефисе. */
    $text = preg_replace_callback(
        '/(?<![\p{L}\-])([\p{L}]{1,8})-([\p{L}]{1,9})(?![\p{L}\-])/u',
        function ( $m ) {
            return $m[1] . "\u{2011}" . $m[2];
        },
        $text
    );
    return dl_nb_limit( $text, $max );
}

/**
 * Неразрывная цепочка (слова через неразрывный пробел) не длиннее предела: заголовки — 16 знаков, текст — 22. Длиннее не помещается
 * в узкую колонку на 280 px, и браузер рвёт слово посередине («к·рекламному·кабинет|у», «Основания·обработ|ки»). Длинная цепочка
 * делится там, где обе части укладываются в предел (ближе к концу: предлог остаётся со своим словом), иначе пополам по длине.
 */
function dl_nb_limit( $text, $max = 16 ) {
    $nb = "\u{00A0}";
    return preg_replace_callback(
        '/[^\s\x{00A0}]+(?:(?:\x{00A0}|&nbsp;)[^\s\x{00A0}]+)+/u',
        function ( $m ) use ( $nb, $max ) {
            $parts = preg_split( '/\x{00A0}|&nbsp;/u', $m[0] );
            return dl_nb_split( $parts, $max, $nb );
        },
        $text
    );
}
function dl_nb_split( $parts, $max, $nb ) {
    $len = function ( $a ) { return preg_match_all( '/./us', html_entity_decode( implode( ' ', $a ), ENT_QUOTES, 'UTF-8' ) ); };
    $n   = count( $parts );
    if ( $n < 2 || $len( $parts ) <= $max ) {
        return implode( $nb, $parts );
    }
    $best = 1;
    $cost = PHP_INT_MAX;
    for ( $k = $n - 1; $k >= 1; $k-- ) {
        $l = $len( array_slice( $parts, 0, $k ) );
        $r = $len( array_slice( $parts, $k ) );
        if ( $l <= $max && $r <= $max ) {
            $best = $k;
            break;
        }
        if ( max( $l, $r ) < $cost ) {
            $cost = max( $l, $r );
            $best = $k;
        }
    }
    return dl_nb_split( array_slice( $parts, 0, $best ), $max, $nb ) . ' ' . dl_nb_split( array_slice( $parts, $best ), $max, $nb );
}

/** Escaped copy. The last two words are glued with a no-break space (when both are short), so a block rarely ends with one lonely word. */
function dl_t( $key ) {
    $raw  = esc_html( direktolog_copy_value( $key ) );
    $nbmx = preg_match_all( '/./us', html_entity_decode( $raw, ENT_QUOTES, 'UTF-8' ) ) > 22 ? 22 : 16; /* заголовок крупнее текста: цепочка короче */
    $text = dl_typo( $raw, $nbmx );
    /* Only when the pair is short: two long words glued together would overflow a headline. */
    /* Короткая строка (заголовок): склеиваем пару до 14 знаков; абзац или вопрос подлиннее: до 20, иначе на узком телефоне
       последнее слово повисает одно («клиент.», «выключен.»). */
    $plain = preg_match_all( '/./us', html_entity_decode( $text, ENT_QUOTES, 'UTF-8' ) );
    $limit = $plain > 22 ? 20 : 14;
    if ( preg_match( '/(?<!\S)(\S{1,12}) (\S{1,12})$/u', $text, $pair ) && preg_match_all( '/./us', $pair[1] . $pair[2] ) <= $limit && substr_count( $text, ' ' ) >= 2 ) {
        $text = dl_nb_limit( preg_replace( '/ (\S{1,10})$/u', '&nbsp;$1', $text ), $nbmx );
    }
    /* A brand or Latin word with a suffix ("Директолог-nı", "Android-ի") must not break at its hyphen: use a non-breaking hyphen. */
    $text = preg_replace( '/([A-Za-z]{3,})-(?=\p{L})/u', '$1&#8209;', $text );
    return $text;
}

/**
 * Подпись у галочки согласия. Слова в [квадратных скобках] становятся ссылкой на текст согласия (отдельный документ, 152-ФЗ):
 * подпись в одну-две строки, без отдельной строки ссылок. Скобок нет (текст переписан в админке): ссылка «Текст согласия» идёт после фразы.
 * Документа согласия нет: скобки просто убираются.
 */
function dl_consent_text( $key ) {
    $text = dl_t( $key );
    $url  = direktolog_legal_url( 'consent' );
    if ( ! $url ) {
        return str_replace( array( '[', ']' ), '', $text );
    }
    $open = '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">';
    if ( preg_match( '/\[[^\[\]]+\]/u', $text ) ) {
        $text = preg_replace_callback( '/\[([^\[\]]+)\]/u', function ( $m ) use ( $open ) {
            return $open . $m[1] . '</a>';
        }, $text, 1 );
        return str_replace( array( '[', ']' ), '', $text );
    }
    return $text . ' ' . $open . dl_t( 'consent_doc' ) . '</a>';
}

/** Заголовок раздела. Цветного слова больше нет: оранжевый на сайте означает утечку денег, а не украшение. */
function dl_title( $key ) {
    return dl_t( $key );
}


/** Главные возможности (история с телефоном) и плитки «Что ещё внутри», в порядке показа. Номера — ключи f… в copy.php. */
function direktolog_story_features() {
    return array( 1, 2, 11, 3, 4 );
}
function direktolog_more_features() {
    return array( 5, 12, 13, 15, 14, 9 );
}
/** Возможности из списка, которые не выключены в админке (порядок тот же). */
function direktolog_features_shown( $list ) {
    return array_values( array_filter( $list, function ( $n ) { return dl_on( 'show_f' . $n ); } ) );
}

/** Copy as plain text (for attributes; escape on output). */
function dl_t_raw( $key ) {
    return (string) direktolog_copy_value( $key );
}

function dl_o( $key ) {
    return esc_html( direktolog_option( $key ) );
}

function dl_lang_url( $code ) {
    $code = sanitize_key( $code );
    $page = direktolog_hidden_page();
    if ( ! $page && direktolog_is_ios() ) {
        $page = 'ios'; /* the iPhone page keeps its own address in every language */
    }
    /* Legal and other ordinary pages: stay on the page, the language comes from ?lang= and is remembered in a cookie. */
    if ( ! $page && ! direktolog_is_home() && is_singular() ) {
        $link = get_permalink();
        if ( $link ) {
            return esc_url( add_query_arg( 'lang', $code, $link ) );
        }
    }
    return esc_url( home_url( '/' . $code . '/' . ( $page ? $page . '/' : '' ) ) );
}

/** Where the logo leads: the language home when the visitor came through /ru/, otherwise the plain home page. */
function dl_home_url() {
    return esc_url( direktolog_path_lang() ? home_url( '/' . direktolog_lang() . '/' ) : home_url( '/' ) );
}

/* Плагин выключен или удалён: на страницах документов вместо сырого кода [direktolog_legal …] — понятная фраза */
add_action(
    'init',
    function () {
        if ( ! shortcode_exists( 'direktolog_legal' ) ) {
            add_shortcode(
                'direktolog_legal',
                function () {
                    $email = direktolog_option( 'email' );
                    return '<p>Текст документа временно недоступен.' . ( $email ? ' Чтобы получить его, напишите нам: <a href="mailto:' . esc_attr( $email ) . '">' . esc_html( $email ) . '</a>.' : '' ) . '</p>';
                }
            );
        }
    },
    99
);

function direktolog_section_on( $id ) {
    switch ( $id ) {
        case 'business':
            return dl_on( 'show_sec_launch' ) && ( dl_on( 'show_biz_roi' ) || dl_on( 'show_biz_launch' ) ); /* обе вкладки скрыты — блока нет */
        case 'features': /* блок без единой включённой возможности не выводится, ссылки на него тоже */
            return dl_on( 'show_sec_features' ) && (bool) direktolog_features_shown( direktolog_story_features() );
        case 'more':
            return dl_on( 'show_sec_more' ) && (bool) direktolog_features_shown( direktolog_more_features() );
        case 'faq':
            return dl_on( 'show_sec_faq' ) && dl_faq_items();
    }
    return true;
}

/**
 * Меню из админки («Внешний вид → Меню»): две области — шапка (на телефоне в кнопке «Меню») и колонка «Приложение» в подвале.
 * Пункт «#business» ведёт к разделу главной с любой страницы; пункты к выключенным разделам не выводятся;
 * адрес вида «/ru/ios/» дополняется адресом сайта (меню переносится с тестового домена на рабочий без правок).
 * Если владелец меню не назначил, выводится набор по умолчанию ($fallback). Возвращает [адрес, название, класс].
 */
function direktolog_nav_items( $location, $fallback ) {
    $locations = get_nav_menu_locations();
    if ( empty( $locations[ $location ] ) ) {
        return $fallback;
    }
    $items = wp_get_nav_menu_items( (int) $locations[ $location ], array( 'update_post_term_cache' => false ) );
    if ( ! $items ) {
        return $fallback;
    }
    $out = array();
    foreach ( $items as $item ) {
        if ( ! empty( $item->menu_item_parent ) ) {
            continue; /* шапка в одну строку: вложенные пункты не показываем */
        }
        $url   = trim( (string) $item->url );
        $title = trim( wp_strip_all_tags( (string) $item->title ) );
        if ( '' === $url || '' === $title ) {
            continue;
        }
        /* «Скоро на iPhone» снят галочкой («Страница iPhone» → «Что показывать»): пункт меню с адресом …/ios/ тоже не выводится */
        if ( ! dl_on( 'show_ios_link' ) && preg_match( '#/ios/?$#', (string) wp_parse_url( $url, PHP_URL_PATH ) ) ) {
            continue;
        }
        if ( '#' === $url[0] ) {
            $id = sanitize_html_class( substr( $url, 1 ) );
            if ( 'features' === $id && ! direktolog_section_on( 'features' ) && direktolog_section_on( 'more' ) ) {
                $id = 'more'; /* истории нет, плитки есть: «Возможности» ведут к плиткам, как в наборе по умолчанию */
            }
            if ( '' === $id || ! direktolog_section_on( $id ) ) {
                continue;
            }
            $url = dl_anchor( $id );
        } elseif ( '/' === $url[0] && ( ! isset( $url[1] ) || '/' !== $url[1] ) ) {
            if ( direktolog_is_ios() && preg_match( '#/ios/?$#', $url ) ) {
                continue; /* на странице iPhone ссылка на неё же не нужна */
            }
            $url = esc_url( home_url( $url ) );
        } else {
            $url = esc_url( $url );
        }
        $cls   = array_filter( array_map( 'sanitize_html_class', (array) $item->classes ) );
        $out[] = array( $url, esc_html( dl_typo( $title ) ), implode( ' ', $cls ) );
    }
    return $out ? $out : $fallback;
}

/** In-page anchor for the header menu: on the landing page itself it stays "#features", elsewhere it leads back to it. */
function dl_anchor( $id ) {
    if ( direktolog_is_home() ) {
        return '#' . $id;
    }
    return esc_url( home_url( '/' . direktolog_lang() . '/' ) . '#' . $id );
}

/**
 * The brand mark: a bold white «Д» (Golos Text 800) on a near-black squircle, like the letter marks of Yandex services.
 * Not yellow: a yellow «Д» on black would read as an inverted Direct mark (black «Д» on yellow).
 * $bare = true prints only the letter in currentColor (for places that already draw their own plate).
 */
function dl_mark( $size = 34, $bare = false ) {
    $d = 'M6.02 19V13.92H7.17Q7.38 13.41 7.54 12.78Q7.69 12.15 7.79 11.45Q7.88 10.74 7.94 9.98Q7.99 9.22 7.99 8.43V5.4H16.83V13.92H17.98V19H14.87V16.87H9.14V19ZM10.64 13.92H13.19V8.35H11.19V9.29Q11.19 10.73 11.06 11.9Q10.92 13.06 10.64 13.92Z';
    $plate = $bare ? '' : '<rect width="24" height="24" rx="7" fill="#1f1f1f"/>';
    $fill  = $bare ? 'currentColor' : '#ffffff';
    return '<svg class="dl-mark" width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $plate . '<path d="' . $d . '" fill="' . $fill . '"/></svg>';
}

/** Inline SVG icon (stroke style). Paths are 24×24. */
function dl_icon( $name, $size = 22 ) {
    static $paths = array(
        'download' => 'M12 4v11m0 0-4.5-4.5M12 15l4.5-4.5M5 19.5h14',
        'check'    => 'M5 12.5l4.5 4.5L19 7',
        'chev'     => 'M6 9l6 6 6-6',
        'shield'   => 'M12 3l7 3v5c0 4.5-3 8-7 10-4-2-7-5.5-7-10V6l7-3zM9 12l2 2 4-4',
        'phone'    => 'M7 2h10a2 2 0 0 1 2 2v16a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2zM11 18h2',
        'mail'     => 'M4 6h16v12H4zM4 7l8 6 8-6',
        'lifebuoy' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM12 16a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4.9 4.9l4.3 4.3M14.8 14.8l4.3 4.3M14.8 9.2l4.3-4.3M4.9 19.1l4.3-4.3',
        'copy'     => 'M9 9h10v10H9zM5 15V5h10',
        'ban'      => 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18zM5.6 5.6l12.8 12.8',
        'alert'    => 'M10.3 4.2 2.6 17.7a2 2 0 0 0 1.7 3h15.4a2 2 0 0 0 1.7-3L13.7 4.2a2 2 0 0 0-3.4 0zM12 9.5v4M12 17h.01',
        'wallet'   => 'M19 7H5.5a2 2 0 0 1 0-4H17v4M3.5 5v13.5a2 2 0 0 0 2 2H20a1 1 0 0 0 1-1V8a1 1 0 0 0-1-1M16.5 13.5h.01',
        'pulse'    => 'M21.5 12h-4l-3 8-5-16-3 8h-3.5',
        'minus'    => 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18zM8 12h8',
        'sliders'  => 'M21 4h-7M10 4H3M21 12h-9M8 12H3M21 20h-5M12 20H3M14 2v4M8 10v4M16 18v4',
        'trend'    => 'M22 7l-8.5 8.5-5-5L2 17M16 7h6v6',
        'chart'    => 'M3 3v18h18M7 14v4M12 8v10M17 11v7',
        'file'     => 'M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8zM14 3v5h5M9 13h6M9 17h6',
        'bell'     => 'M18 9a6 6 0 0 0-12 0c0 6.5-2.5 8-2.5 8h17S18 15.5 18 9M10.3 20.5a2 2 0 0 0 3.4 0',
        'feed'     => 'M6 4h12a2 2 0 0 1 2 2v2a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2zM6 14h12a2 2 0 0 1 2 2v2a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-2a2 2 0 0 1 2-2z',
        'layers'   => 'm12 3.5 8.5 4.5-8.5 4.5L3.5 8zM3.5 12.5l8.5 4.5 8.5-4.5',
        'target'   => 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18zM12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8zM12 11.5a.5.5 0 1 0 0 1 .5.5 0 0 0 0-1z',
        'back'     => 'm15 6-6 6 6 6',
        'globe'    => 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18zM3 12h18M12 3c2.5 2.6 3.8 5.6 3.8 9s-1.3 6.4-3.8 9c-2.5-2.6-3.8-5.6-3.8-9S9.5 5.6 12 3z',
        'search'   => 'M11 4a7 7 0 1 0 0 14 7 7 0 0 0 0-14zM20.5 20.5 16 16',
        'undo'     => 'M9 14 4 9l5-5M4 9h10.5a5.5 5.5 0 0 1 0 11H11',
        'power'    => 'M12 3v8M6.3 6.6a8 8 0 1 0 11.4 0',
        'x'        => 'M6 6l12 12M18 6 6 18',
        'moon'     => 'M20 14.2A8.5 8.5 0 0 1 9.8 4 8.5 8.5 0 1 0 20 14.2z',
        'send'     => 'M20.5 3.5 3.5 10.6l6.6 2.8 2.8 6.6zM10.1 13.4l10.4-9.9',
        'cursor'   => 'M5 3.5l13 6.2-5.6 1.6-2.2 5.4z',
        'clock'    => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM12 7.5V12l3 2',
    );
    $d = isset( $paths[ $name ] ) ? $paths[ $name ] : '';
    $class = 'ic ic-' . $name;
    return '<svg class="' . esc_attr( $class ) . '" width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . esc_attr( $d ) . '"/></svg>';
}

/**
 * Where the download buttons lead and what they do (settings: Direktolog → «Ссылка на скачивание»).
 *   mode 'file': the link is the app file itself, so the browser downloads it (the "download" attribute is set);
 *   mode 'page': the link is another page (a download page, a redirect, a cloud folder): a normal link, nothing is forced to download;
 *   mode 'none': no link saved yet, the button only scrolls to the top.
 * "Automatic" chooses 'file' only when the address ends with .apk. The "download" attribute on a link to a page is what makes a
 * browser save the site's own page instead of the app, so it is never set for pages.
 */
function direktolog_download_target() {
    $lang     = direktolog_lang();
    $url      = trim( (string) direktolog_option( 'apk_url_' . $lang ) );
    $own_lang = '' !== $url;
    if ( ! $own_lang ) {
        $url = trim( (string) direktolog_option( 'apk_url' ) );
    }
    $out = array( 'url' => $url, 'mode' => 'none', 'new_tab' => false, 'filename' => '', 'utm' => false );
    if ( '' === $url || 0 === strpos( $url, '#' ) ) {
        $out['url'] = '#top';
        return $out;
    }
    $setting = (string) direktolog_option( 'apk_mode' );
    /* "Download the file" was chosen for the main link; a language's own link may be a page or a tracker,
       so for it the address decides (a .apk file downloads, anything else opens). */
    if ( 'file' === $setting && $own_lang ) {
        $setting = 'auto';
    }
    $path = strtolower( (string) parse_url( $url, PHP_URL_PATH ) );
    if ( 'file' === $setting || ( 'page' !== $setting && '.apk' === substr( $path, -4 ) ) ) {
        $out['mode'] = 'file';
        $name        = sanitize_file_name( (string) direktolog_option( 'apk_filename' ) );
        /* "Директолог" typed without the extension: Android would not offer to install a file without ".apk". */
        if ( '' !== $name && '.apk' !== strtolower( substr( $name, -4 ) ) ) {
            $name .= '.apk';
        }
        $out['filename'] = $name;
        return $out;
    }
    $out['mode']    = 'page';
    $out['new_tab'] = 'new' === (string) direktolog_option( 'apk_target' );
    $out['utm']     = 'yes' === (string) direktolog_option( 'apk_utm' );
    return $out;
}

/** Download button. $place feeds the conversion event; $attrs is trusted markup from templates only. */
function dl_cta( $place, $class = 'btn-primary btn-lg', $attrs = '', $label = 'cta' ) {
    if ( 'cta' !== $label && ! direktolog_has_text( $label ) ) {
        $label = 'cta'; /* пустой текст в админке — обычная «Попробовать» */
    }
    $t    = direktolog_download_target();
    $rel  = 'nofollow';
    $more = '';
    if ( 'file' === $t['mode'] ) {
        $more = ' download' . ( '' !== $t['filename'] ? '="' . esc_attr( $t['filename'] ) . '"' : '' );
        /* The file saves quietly in the background, so the button confirms it for a moment (theme.js: initDownloadFx). */
        if ( direktolog_has_text( 'cta_done' ) ) {
            $more .= ' data-done="' . esc_attr( dl_t_raw( 'cta_done' ) ) . '"';
        }
    } elseif ( 'page' === $t['mode'] ) {
        if ( $t['new_tab'] ) {
            $more = ' target="_blank"';
            $rel  = 'noopener nofollow';
        }
        if ( $t['utm'] ) {
            $more .= ' data-pass-utm';
        }
    }
    /* An iPhone cannot install the Android app: theme.js sends iPhone visitors to the /ios page instead (the page HTML is cached
       for everyone, so the switch happens in the browser). */
    $more .= ' data-ios="' . esc_url( home_url( '/' . direktolog_lang() . '/ios/' ) ) . '"';
    return '<a class="btn ' . esc_attr( $class ) . '" href="' . esc_url( $t['url'] ) . '" data-download="' . esc_attr( $place ) . '" rel="' . $rel . '"' . $more . ' ' . $attrs . '>'
        . '<span>' . dl_t( $label ) . '</span></a>';
}

/* -------------------------------------------------------------------------
 * Setup & assets
 * ---------------------------------------------------------------------- */

function direktolog_setup() {
    add_theme_support( 'title-tag' );
    register_nav_menus( array(
        'primary' => 'Шапка (на телефоне — в кнопке «Меню»)',
        'footer'  => 'Подвал: колонка «Приложение»',
    ) );
    add_theme_support( 'custom-logo', array( 'height' => 64, 'width' => 220, 'flex-height' => true, 'flex-width' => true ) );
    add_theme_support( 'html5', array( 'gallery', 'caption', 'style', 'script' ) );
}
add_action( 'after_setup_theme', 'direktolog_setup' );

/**
 * Сжатый файл (style.min.css, theme.min.js, qr.min.js) подключается, только если собран из того исходника, что лежит рядом:
 * сборка (tools/build.mjs) пишет в его начало комментарий с отпечатком исходника (src:md5). Правка style.css или theme.js в редакторе тем
 * или по FTP меняет отпечаток, и посетители сразу получают исправленный исходник (до пересборки). Время изменения файлов
 * не сравнивается: его сбивают распаковка архива, FTP с «сохранять время» и часы другого компьютера, и правка, сделанная
 * в первые 10 минут после обновления темы, не доходила до сайта никогда. Сжатый файл без отпечатка не подключается.
 * $min и $src — пути от папки темы; возвращает адрес файла.
 */
function direktolog_build_url( $min, $src ) {
    $min_file = DIREKTOLOG_DIR . '/' . $min;
    $src_file = DIREKTOLOG_DIR . '/' . $src;
    if ( ! is_readable( $min_file ) ) {
        return DIREKTOLOG_URI . '/' . $src;
    }
    if ( ! is_readable( $src_file ) ) {
        return DIREKTOLOG_URI . '/' . $min;
    }
    $head = (string) file_get_contents( $min_file, false, null, 0, 64 ); // phpcs:ignore WordPress.WP.AlternativeFunctions
    $fresh = preg_match( '#^/\*src:([0-9a-f]{32})\*/#', $head, $tag ) && hash_equals( $tag[1], direktolog_file_md5( $src, $src_file ) );
    return DIREKTOLOG_URI . '/' . ( $fresh ? $min : $src );
}

/**
 * md5 исходника. Чтобы не читать 150 КБ на каждый запрос, отпечаток хранится в настройке вместе с временем и размером файла
 * и пересчитывается, только когда они изменились.
 */
function direktolog_file_md5( $rel, $file ) {
    static $memo = null;
    if ( null === $memo ) {
        $memo = get_option( 'direktolog_build_md5', array() );
        $memo = is_array( $memo ) ? $memo : array();
    }
    clearstatcache( true, $file );
    $stamp = filemtime( $file ) . ':' . filesize( $file );
    if ( isset( $memo[ $rel ][0], $memo[ $rel ][1] ) && $memo[ $rel ][0] === $stamp ) {
        return (string) $memo[ $rel ][1];
    }
    $memo[ $rel ] = array( $stamp, (string) md5_file( $file ) );
    update_option( 'direktolog_build_md5', $memo, true );
    return $memo[ $rel ][1];
}

/** Version for an asset address: the theme version plus the file's change time, so an updated file is never served from an old cache. */
function direktolog_asset_ver( $url ) {
    $rel  = ltrim( (string) str_replace( DIREKTOLOG_URI, '', $url ), '/' );
    $file = DIREKTOLOG_DIR . '/' . $rel;
    return DIREKTOLOG_VERSION . ( is_readable( $file ) ? '.' . filemtime( $file ) : '' );
}

function direktolog_style_url() {
    return direktolog_build_url( 'style.min.css', 'style.css' );
}

/**
 * The cookie banner is only needed when there is something to ask about: the banner is switched on in settings
 * AND a Meta Pixel or Google tag is set. Without trackers the site sets only its own technical cookies,
 * and a banner promising "statistics and advertising" would not be true.
 */
function direktolog_consent_needed() {
    /* Счётчики ставит плагин: без него спрашивать согласие не о чем */
    if ( '0' === (string) direktolog_option( 'consent' ) || ! function_exists( 'direktolog_core_head_tracking' ) ) {
        return false;
    }
    return '' !== trim( (string) direktolog_option( 'meta_pixel_id' ) ) || '' !== trim( (string) direktolog_option( 'google_tag_id' ) ) || '' !== trim( (string) direktolog_option( 'metrika_id' ) );
}

function direktolog_assets() {
    $css = direktolog_style_url();
    $js  = direktolog_build_url( 'assets/js/theme.min.js', 'assets/js/theme.js' );
    wp_enqueue_style( 'direktolog-style', $css, array(), direktolog_asset_ver( $css ) );
    wp_enqueue_script( 'direktolog-theme', $js, array(), direktolog_asset_ver( $js ), true );
    /* On a computer the button opens a window with a QR code instead of downloading (an app file is no use on a PC):
       the small generator is fetched only by a visitor with a mouse (theme.js: initDownloadFx). QR на компьютере есть всегда
       (и пока файл приложения не загружен); в коде главная страница сайта: на телефоне человек видит сайт и нажимает
       «Попробовать» (Android скачает, iPhone попадёт на страницу iPhone). */
    $qr     = direktolog_build_url( 'assets/js/qr.min.js', 'assets/js/qr.js' );
    $config = array(
        'ym'     => (int) direktolog_option( 'metrika_id' ),
        'qr'     => add_query_arg( 'ver', direktolog_asset_ver( $qr ), $qr ),
        'qrUrl'  => direktolog_qr_url(),
        'qrText' => array(
            'title'  => dl_t_raw( 'qr_title' ),
            'text'   => direktolog_has_text( 'qr_text' ) ? dl_t_raw( 'qr_text' ) : '',
            'close'  => dl_t_raw( 'qr_close' ),
            'ios'    => dl_t_raw( 'qr_ios' ),
            'iosUrl' => home_url( '/' . direktolog_lang() . '/ios/' ),
        ),
    );
    /* Встроенный браузер приложения (VK, Instagram, Facebook…) на Android часто молча не скачивает файл: после нажатия подсказка */
    if ( direktolog_has_text( 'cta_inapp' ) ) {
        $config['inapp'] = dl_t_raw( 'cta_inapp' );
    }
    wp_localize_script( 'direktolog-theme', 'direktologConfig', $config );
}
add_action( 'wp_enqueue_scripts', 'direktolog_assets' );


/* -------------------------------------------------------------------------
 * Brand: favicon and home-screen icons
 * A site icon chosen in Appearance → Customize → Site Identity wins (WordPress prints it itself);
 * otherwise the theme's own Директолог icons are used, so the tab icon is never the WordPress default.
 * ---------------------------------------------------------------------- */
/**
 * Значки сайта: вкладка браузера (SVG, ICO, PNG), поиск Яндекса (120×120), закладка на iPhone, главный экран Android (manifest).
 * Если владелец поставил свой «Значок сайта» в WordPress, работает он; значок, который поставила «Настройка сайта», считается нашим.
 */
function direktolog_own_site_icon() {
    $id = (int) get_option( 'site_icon' );
    return $id && ! get_post_meta( $id, '_direktolog_icon', true );
}

function direktolog_site_icons() {
    if ( direktolog_own_site_icon() ) {
        return;
    }
    $base = DIREKTOLOG_URI . '/assets/brand/';
    echo '<link rel="icon" href="' . esc_url( $base . 'favicon.ico' ) . '" sizes="48x48">' . "\n";
    echo '<link rel="icon" href="' . esc_url( $base . 'favicon.svg' ) . '" type="image/svg+xml">' . "\n";
    echo '<link rel="icon" href="' . esc_url( $base . 'icon-120.png' ) . '" sizes="120x120" type="image/png">' . "\n";
    echo '<link rel="apple-touch-icon" href="' . esc_url( $base . 'apple-touch-icon.png' ) . '">' . "\n";
    echo '<link rel="manifest" href="' . esc_url( home_url( '/manifest.webmanifest' ) ) . '">' . "\n";
}
add_action( 'wp_head', 'direktolog_site_icons', 3 );

/* Основной шрифт (кириллица) запрашивается заранее: заголовок первого экрана рисуется сразу нужным шрифтом, без подмены.
   «Латиницу» (пробелы, цифры, знаки) заранее не запрашиваем: на 3G она отнимает канал у стилей и первый экран появляется
   на 0,5–0,6 с позже, а подмена пробелов почти незаметна (ширина заголовка меняется на 1 px). Проверено замером A/B. */
add_action(
    'wp_head',
    function () {
        echo '<link rel="preload" href="' . esc_url( DIREKTOLOG_URI . '/assets/fonts/golos-cyrillic.woff2?v=2' ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
    },
    1
);

/* Наш значок уже выведен выше: стандартные теги WordPress не дублируют его на сайте (в админке и на входе они остаются). */
add_action(
    'wp',
    function () {
        if ( ! direktolog_own_site_icon() ) {
            remove_action( 'wp_head', 'wp_site_icon', 99 );
        }
    }
);

/* /favicon.ico: браузеры и роботы поисковиков спрашивают его без всяких ссылок. */
add_action(
    'do_faviconico',
    function () {
        if ( direktolog_own_site_icon() ) {
            return;
        }
        header( 'Content-Type: image/x-icon' );
        header( 'Cache-Control: public, max-age=2592000' );
        readfile( DIREKTOLOG_DIR . '/assets/brand/favicon.ico' ); // phpcs:ignore
        exit;
    },
    5
);

/* /manifest.webmanifest: название, цвета и значки для «Добавить на главный экран» на Android. */
add_action(
    'parse_request',
    function ( $wp ) {
        if ( 'manifest.webmanifest' !== $wp->request ) {
            return;
        }
        $base  = DIREKTOLOG_URI . '/assets/brand/';
        $brand = (string) direktolog_option( 'brand' );
        $data  = array(
            'name'             => $brand,
            'short_name'       => $brand,
            'description'      => wp_strip_all_tags( (string) dl_t_raw( 'seo_desc' ) ),
            'lang'             => 'ru',
            'start_url'        => home_url( '/' ),
            'scope'            => home_url( '/' ),
            'display'          => 'browser',
            'background_color' => '#ffffff',
            'theme_color'      => '#ffffff',
            'icons'            => array(
                array( 'src' => $base . 'icon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any' ),
                array( 'src' => $base . 'icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any' ),
                array( 'src' => $base . 'icon-maskable-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable' ),
            ),
        );
        status_header( 200 );
        header( 'Content-Type: application/manifest+json; charset=utf-8' );
        header( 'Cache-Control: public, max-age=86400' );
        header( 'X-Content-Type-Options: nosniff' );
        header_remove( 'X-Powered-By' ); /* ответ уходит до send_headers, где версию PHP убирают для остальных страниц */
        echo wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
        exit;
    },
    1
);

/** Address in the QR code on a computer: the home page of the site (with several languages /ru/). */
function direktolog_qr_url() {
    return home_url( count( direktolog_languages() ) > 1 ? '/' . direktolog_lang() . '/' : '/' );
}

/* /app/ and /ru/app/: the phone that scans the QR code lands in the right place. An iPhone or iPad opens the iPhone page,
   an Android phone gets the app link (the file starts downloading), anything else (a computer) the home page.
   Nothing is stored and nothing is cached: the answer depends on the phone. */
add_action(
    'parse_request',
    function ( $wp ) {
        if ( ! preg_match( '#^(?:([a-z]{2})/)?app/?$#', (string) $wp->request, $m ) ) {
            return;
        }
        $lang = '';
        if ( ! empty( $m[1] ) ) {
            if ( ! array_key_exists( $m[1], direktolog_languages() ) ) {
                return; /* /xx/app/ in a language the site does not have: an ordinary 404 */
            }
            $lang = $m[1];
            set_query_var( 'direktolog_lang', $lang );
        }
        $ua   = isset( $_SERVER['HTTP_USER_AGENT'] ) ? (string) wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) : ''; // phpcs:ignore
        $home = home_url( $lang ? '/' . $lang . '/' : '/' );
        $to   = $home;
        if ( preg_match( '/iPhone|iPad|iPod/i', $ua ) ) {
            $to = home_url( '/' . ( $lang ? $lang : direktolog_lang() ) . '/ios/' );
        } elseif ( false !== stripos( $ua, 'Android' ) ) {
            $t = direktolog_download_target();
            if ( 'none' !== $t['mode'] ) {
                $to = $t['url'];
                /* Ad tags of the page the code was shown on travel on, as the button would pass them (setting "pass UTM") */
                if ( 'page' === $t['mode'] && $t['utm'] ) {
                    foreach ( $_GET as $key => $value ) { // phpcs:ignore WordPress.Security.NonceVerification
                        if ( is_string( $key ) && is_string( $value ) && preg_match( '/^(utm_[a-z0-9_]+|fbclid|gclid|gbraid|wbraid|ttclid|yclid|msclkid|ad_id|adset_id|campaign_id|placement|site_source_name)$/i', $key ) ) {
                            $to = add_query_arg( $key, rawurlencode( sanitize_text_field( wp_unslash( $value ) ) ), $to );
                        }
                    }
                }
            }
        }
        if ( ! defined( 'DONOTCACHEPAGE' ) ) {
            define( 'DONOTCACHEPAGE', true );
        }
        nocache_headers();
        header( 'X-LiteSpeed-Cache-Control: no-cache' );
        header( 'X-Robots-Tag: noindex, nofollow' );
        header( 'Vary: User-Agent' );
        header_remove( 'X-Powered-By' );
        wp_redirect( $to, 302, false ); // phpcs:ignore WordPress.Security.SafeRedirect -- the app link is set by the site owner and may be on another host
        exit;
    },
    1
);

/* Страница входа в админку: знак «Д», фирменные цвета, ссылка на сайт вместо wordpress.org. */
function direktolog_login_logo() {
    $mark = esc_url( DIREKTOLOG_URI . '/assets/brand/logo-mark.svg' );
    /* Стили WordPress для входа подключаются после этих, поэтому селекторы сильнее, а цвет кнопок задан через его же переменные. */
    echo '<style>'
        . 'html body.login{background:#f5f5f5;--wp-admin-theme-color:#1f1f1f;--wp-admin-theme-color--rgb:31,31,31;--wp-admin-theme-color-darker-10:#3a3a3a;--wp-admin-theme-color-darker-10--rgb:58,58,58;--wp-admin-theme-color-darker-20:#000;--wp-admin-theme-color-darker-20--rgb:0,0,0}'
        . 'body.login #login h1 a{background:url(' . $mark . ') center/contain no-repeat;width:84px;height:84px;border-radius:22px}'
        . 'body.login #login form{border:0;border-radius:20px;box-shadow:0 24px 60px -30px rgba(0,0,0,.25)}'
        . 'body.login #login .button-primary{border-radius:10px}'
        . 'body.login #backtoblog a,body.login #nav a{color:#1f1f1f}'
        . '</style>' . "\n";
}
add_action( 'login_enqueue_scripts', 'direktolog_login_logo' );
add_filter( 'login_headerurl', function () { return home_url( '/' ); } );
add_filter( 'login_headertext', function () { return esc_html( direktolog_option( 'brand' ) ); } );
add_filter( 'login_display_language_dropdown', '__return_false' ); /* сайт на одном языке: блок «Язык» на телефоне занимал треть экрана входа */
add_filter( 'login_site_html_link', function () { return '<a href="' . esc_url( home_url( '/' ) ) . '">&larr; На сайт</a>'; } ); /* вместо «Перейти к Директолог» */
/* Письма форм приходят от имени сайта, а не «WordPress» (имя, заданное SMTP-плагином, не трогаем) */
add_filter( 'wp_mail_from_name', function ( $name ) { return 'WordPress' === $name ? wp_specialchars_decode( (string) direktolog_option( 'brand' ), ENT_QUOTES ) : $name; } );

/* Консоль админки: вместо новостей WordPress и «Быстрого черновика» — карточка Директолога со ссылками на нужные экраны. */
function direktolog_dashboard() {
    remove_meta_box( 'dashboard_primary', 'dashboard', 'side' );
    remove_meta_box( 'dashboard_quick_press', 'dashboard', 'side' );
    remove_action( 'welcome_panel', 'wp_welcome_panel' );
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }
    wp_add_dashboard_widget(
        'direktolog_dashboard',
        esc_html( direktolog_option( 'brand' ) ),
        function () {
            $home = esc_url( home_url( '/' ) );
            if ( ! function_exists( 'direktolog_core_settings' ) ) {
                echo '<p>Все настройки сайта живут в плагине «Директолог». <a href="' . esc_url( admin_url( 'plugins.php' ) ) . '">Включите его</a>, и здесь появятся ссылки на нужные экраны.</p>';
                return;
            }
            echo '<p style="display:flex;align-items:center;gap:12px;margin:4px 0 12px"><img src="' . esc_url( DIREKTOLOG_URI . '/assets/brand/logo-mark.svg' ) . '" width="44" height="44" alt="" style="border-radius:12px">'
                . '<span>Сайт приложения. Все настройки — в меню <b>Директолог</b> слева.</span></p><ul style="margin:0">';
            $links = array(
                array( 'admin.php?page=direktolog-core', 'Обзор: что ещё не заполнено' ),
                array( 'admin.php?page=direktolog-setup', 'Настройка сайта и перенос настроек' ),
                array( 'admin.php?page=direktolog-link', 'Ссылка на скачивание' ),
                array( 'admin.php?page=direktolog-home', 'Тексты и блоки главной страницы' ),
            );
            foreach ( $links as $l ) {
                if ( 0 === strpos( $l[0], 'admin.php?page=direktolog-setup' ) && ! function_exists( 'direktolog_setup_screen' ) ) {
                    continue;
                }
                echo '<li><a href="' . esc_url( admin_url( $l[0] ) ) . '">' . esc_html( $l[1] ) . '</a></li>';
            }
            echo '</ul><p><a class="button button-primary" href="' . $home . '" target="_blank" rel="noopener">Открыть сайт</a></p>';
        }
    );
    /* Карточка Директолога первой в левой колонке */
    global $wp_meta_boxes;
    if ( isset( $wp_meta_boxes['dashboard']['normal']['core']['direktolog_dashboard'] ) ) {
        $mine = array( 'direktolog_dashboard' => $wp_meta_boxes['dashboard']['normal']['core']['direktolog_dashboard'] );
        $wp_meta_boxes['dashboard']['normal']['core'] = $mine + $wp_meta_boxes['dashboard']['normal']['core']; // phpcs:ignore
    }
}
add_action( 'wp_dashboard_setup', 'direktolog_dashboard', 20 );

/* -------------------------------------------------------------------------
 * Cleaner, faster pages: no emoji script, no generator tag, no unused block / global styles on the landing pages.
 * ---------------------------------------------------------------------- */
function direktolog_cleanup() {
    remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
    remove_action( 'wp_print_styles', 'print_emoji_styles' );
    remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
    remove_action( 'admin_print_styles', 'print_emoji_styles' );
    remove_action( 'wp_head', 'wp_generator' );
    remove_action( 'wp_head', 'rsd_link' );
    remove_action( 'wp_head', 'wlwmanifest_link' );
    remove_action( 'wp_head', 'wp_shortlink_wp_head', 10 );
    remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
    remove_action( 'wp_head', 'rest_output_link_wp_head', 10 );
    remove_action( 'template_redirect', 'rest_output_link_header', 11 );
    remove_action( 'template_redirect', 'wp_shortlink_header', 11 ); /* короткая ссылка ?p=123 не нужна и показывает номер записи */
    remove_action( 'wp_head', 'feed_links_extra', 3 );
    remove_action( 'wp_head', 'feed_links', 2 );
    /* Global (block theme) styles are not used by this classic theme. */
    remove_action( 'wp_enqueue_scripts', 'wp_enqueue_global_styles' );
    remove_action( 'wp_footer', 'wp_enqueue_global_styles', 1 );
    remove_action( 'wp_body_open', 'wp_global_styles_render_svg_filters' );
    remove_action( 'wp_head', 'wp_print_font_faces', 50 ); /* классическая тема без theme.json: шрифтов там нет, а запросы к базе есть */
}
add_action( 'init', 'direktolog_cleanup' );
/* Документ, который владелец собрал блоками: цвета и размеры шрифта из редактора работают только с глобальными стилями блоков */
add_action(
    'wp',
    function () {
        if ( is_singular() && ! direktolog_is_home() && has_blocks( get_queried_object_id() ) ) {
            add_action( 'wp_enqueue_scripts', 'wp_enqueue_global_styles' );
            add_action( 'wp_footer', 'wp_enqueue_global_styles', 1 );
        }
    }
);

function direktolog_trim_styles() {
    if ( direktolog_is_home() || direktolog_hidden_page() ) {
        foreach ( array( 'wp-block-library', 'wp-block-library-theme', 'global-styles', 'classic-theme-styles' ) as $handle ) {
            wp_dequeue_style( $handle );
        }
    }
}
add_action( 'wp_enqueue_scripts', 'direktolog_trim_styles', 100 );

/* -------------------------------------------------------------------------
 * Caching: hosting CDNs and cache plugins often keep HTML for days. Pages that depend on the visitor's language
 * (the plain address "/", the legal pages) must never be shared between visitors; the /ru/ address is
 * the same for everyone, so a short shared cache is fine. Hidden pages already send "no-store".
 * ---------------------------------------------------------------------- */
function direktolog_cache_headers() {
    if ( is_admin() || is_user_logged_in() || headers_sent() ) {
        return;
    }
    /* Страница с паролем: WordPress уже запретил кэш, общий кэш отдал бы открытую версию чужим */
    if ( is_singular() && get_post() && '' !== (string) get_post()->post_password ) {
        return;
    }
    /* Cache plugins and hosting page caches (LiteSpeed, WP Rocket ...) ignore the headers below. Pages that differ per visitor
       (language by cookie / browser, a form with a one-day nonce) tell them to keep out. */
    /* Пока язык один, «/» и юридические страницы одинаковы для всех и тоже кэшируются. */
    $per_visitor = ! direktolog_path_lang() && count( direktolog_languages() ) > 1;
    if ( $per_visitor || direktolog_hidden_page() || direktolog_is_ios() ) {
        if ( ! defined( 'DONOTCACHEPAGE' ) ) {
            define( 'DONOTCACHEPAGE', true );
        }
        if ( ! headers_sent() ) {
            header( 'X-LiteSpeed-Cache-Control: no-cache' );
        }
    }
    if ( direktolog_hidden_page() || direktolog_is_ios() ) {
        return; /* hidden pages and the iPhone page (it has a form with a nonce) send their own no-store headers */
    }
    if ( ! $per_visitor ) {
        /* 404 общий кэш (CDN) держит минуту, а не десять: адрес, который был недоступен во время смены темы или до сброса правил
           адресов (/ru/ из рекламы), не должен ещё 10 минут отдавать «не найдено» */
        header( 'Cache-Control: public, max-age=0, s-maxage=' . ( is_404() ? 60 : 600 ) . ', must-revalidate' );
    } else {
        header( 'Cache-Control: private, no-cache, max-age=0, must-revalidate' );
        header( 'Vary: Cookie, Accept-Language', false );
    }
}
add_action( 'template_redirect', 'direktolog_cache_headers', 20 );

/* -------------------------------------------------------------------------
 * A landing site has no blog: author, date, category, tag and search pages are sent to the home page (visitors only),
 * and the user list is not exposed (the login name would otherwise leak through ?author=1 and the REST API).
 * ---------------------------------------------------------------------- */
function direktolog_redirect_archives() {
    if ( is_user_logged_in() ) {
        return;
    }
    /* /author/<имя>/ и ?author=N отвечают одинаково, есть такой пользователь или нет: иначе по ответу (301 или 404) подбирали логин */
    if ( '' !== (string) get_query_var( 'author_name' ) || get_query_var( 'author' ) ) {
        wp_safe_redirect( home_url( '/' ), 301 );
        exit;
    }
    if ( is_author() || is_date() || is_category() || is_tag() || is_tax() || is_search() || is_attachment() ) {
        wp_safe_redirect( home_url( '/' ), 301 );
        exit;
    }
}
add_action( 'template_redirect', 'direktolog_redirect_archives', 1 );

/* /RU/, /Support/, /IOS/: адреса темы заданы правилами, а они различают регистр, и такой адрес (набран вручную, исправлен
   клавиатурой телефона) давал 404. Ведём на тот же адрес в нижнем регистре со слешем в конце, метки сохраняются. */
function direktolog_lowercase_redirect() {
    if ( ! is_404() ) {
        return;
    }
    $uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
    $path = rawurldecode( (string) wp_parse_url( $uri, PHP_URL_PATH ) );
    $home = rtrim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' ); /* сайт в подпапке */
    if ( '' !== $home && 0 !== stripos( $path . '/', $home . '/' ) ) {
        return;
    }
    $rel   = '/' . trim( substr( $path, strlen( $home ) ), '/' );
    $low   = strtolower( $rel );
    $langs = implode( '|', array_map( 'preg_quote', array_keys( direktolog_languages() ) ) );
    if ( $low === $rel || ! preg_match( '#^/(?:(?:' . $langs . ')|(?:(?:' . $langs . ')/)?(?:ios|download|support|app))$#', $low ) ) {
        return;
    }
    $query = (string) wp_parse_url( $uri, PHP_URL_QUERY );
    wp_safe_redirect( home_url( $low . '/' ) . ( '' !== $query ? '?' . $query : '' ), 301 );
    exit;
}
add_action( 'template_redirect', 'direktolog_lowercase_redirect', 1 );

/* No blog, so no RSS: /feed/ and its variants lead to the home page. */
function direktolog_no_feeds() {
    wp_safe_redirect( home_url( '/' ), 301 );
    exit;
}
foreach ( array( 'do_feed', 'do_feed_rdf', 'do_feed_rss', 'do_feed_rss2', 'do_feed_atom', 'do_feed_rss2_comments', 'do_feed_atom_comments' ) as $direktolog_feed ) {
    add_action( $direktolog_feed, 'direktolog_no_feeds', 1 );
}

add_filter(
    'rest_endpoints',
    function ( $endpoints ) {
        if ( ! is_user_logged_in() ) {
            unset( $endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
        }
        return $endpoints;
    }
);

/* Логин администратора не должен утекать и через oEmbed (превью ссылок): там по умолчанию есть имя автора и ссылка на /author/. */
add_filter(
    'oembed_response_data',
    function ( $data ) {
        unset( $data['author_name'], $data['author_url'] );
        return $data;
    }
);

/* Страница входа не подсказывает, существует ли такой пользователь: одна общая фраза на любую ошибку логина или пароля. */
add_filter(
    'login_errors',
    function ( $error ) {
        global $errors;
        $codes = ( isset( $errors ) && is_wp_error( $errors ) ) ? $errors->get_error_codes() : array();
        if ( array_intersect( $codes, array( 'invalid_username', 'invalid_email', 'incorrect_password' ) ) ) {
            return '<strong>Ошибка:</strong> неверное имя пользователя или пароль.';
        }
        return $error;
    }
);

/* Подбор пароля: после 10 неудачных входов с одного адреса за час вход с этого адреса закрыт до конца часа
   (и с верным паролем). «Забыли пароль?» работает как обычно. Адрес определяется так же, как для формы поддержки. */
function direktolog_login_key() {
    $ip = direktolog_support_ip();
    return $ip ? 'direktolog_login_' . md5( direktolog_rate_bucket( $ip ) ) : '';
}
/* Счётчик и по имени пользователя (30 неудач за час): подбор с разных адресов тоже упирается в предел */
function direktolog_login_user_key( $username ) {
    $u = strtolower( trim( (string) $username ) );
    if ( '' === $u ) {
        return '';
    }
    /* Логин и почта одного пользователя считаются вместе: иначе, чередуя их, получали два предела по 30 */
    $user = get_user_by( 'login', $u );
    if ( ! $user && is_email( $u ) ) {
        $user = get_user_by( 'email', $u );
    }
    return 'direktolog_login_u_' . md5( $user ? 'id:' . (int) $user->ID : $u );
}
/**
 * Браузер, из которого этот пользователь уже входил: подписанная cookie (номер пользователя и HMAC с солью сайта, подделать нельзя).
 * Для него пределы по адресу и по имени не действуют, считаются только неудачи самих доверенных браузеров (10 за час):
 * иначе кто угодно с трёх адресов (30 неверных паролей) закрывал владельцу вход на час. Возвращает ключ счётчика или ''.
 */
function direktolog_login_device_sig( $uid ) {
    /* В подпись входит кусок хеша пароля (как у cookie входа WordPress): после смены пароля старая отметка перестаёт действовать */
    $user = get_userdata( (int) $uid );
    $frag = $user ? substr( (string) $user->user_pass, 8, 4 ) : '';
    return hash_hmac( 'sha256', 'direktolog-known|' . (int) $uid . '|' . $frag, wp_salt( 'secure_auth' ) );
}
function direktolog_login_device_key( $username ) {
    $raw = ( isset( $_COOKIE['direktolog_known'] ) && is_string( $_COOKIE['direktolog_known'] ) ) ? wp_unslash( $_COOKIE['direktolog_known'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
    if ( '' === (string) $username || ! preg_match( '/^(\d{1,20})\.([a-f0-9]{64})$/', $raw, $m ) ) {
        return '';
    }
    $user = get_user_by( 'login', $username );
    if ( ! $user && is_email( $username ) ) {
        $user = get_user_by( 'email', $username );
    }
    if ( ! $user || (int) $user->ID !== (int) $m[1] || ! hash_equals( direktolog_login_device_sig( $user->ID ), $m[2] ) ) {
        return '';
    }
    return 'direktolog_login_d_' . md5( $raw );
}
add_action(
    'wp_login',
    function ( $login, $user = null ) {
        if ( headers_sent() || ! ( $user instanceof WP_User ) ) {
            return;
        }
        $value = $user->ID . '.' . direktolog_login_device_sig( $user->ID );
        foreach ( array_unique( array( SITECOOKIEPATH, COOKIEPATH ) ) as $path ) { /* вход живёт по адресу WordPress (сайт может стоять в подпапке) */
            setcookie( 'direktolog_known', $value, time() + YEAR_IN_SECONDS, $path, COOKIE_DOMAIN, is_ssl(), true );
        }
    },
    10,
    2
);
/* Счётчики входа и форм (по две строки на адрес и имя): просроченные удаляются раз в час, а не раз в сутки, как у WordPress,
   поэтому подбор пароля с тысяч адресов не раздувает таблицу настроек. С внешним кэшем объектов функция ничего не делает. */
add_action( 'direktolog_rate_gc', 'delete_expired_transients' );
add_action(
    'init',
    function () {
        if ( ! wp_next_scheduled( 'direktolog_rate_gc' ) ) {
            wp_schedule_event( time() + HOUR_IN_SECONDS, 'hourly', 'direktolog_rate_gc' );
        }
    }
);
add_action( 'switch_theme', function () { wp_clear_scheduled_hook( 'direktolog_rate_gc' ); } ); /* другая тема: задача не остаётся висеть */
add_action(
    'wp_login_failed',
    function ( $username, $error = null ) {
        if ( is_wp_error( $error ) && $error->get_error_code() === 'direktolog_too_many' ) {
            return;
        }
        foreach ( array( direktolog_login_key(), direktolog_login_user_key( $username ), direktolog_login_device_key( $username ) ) as $key ) {
            if ( $key ) {
                direktolog_rate_hit( $key );
            }
        }
    },
    10,
    2
);
add_filter(
    'authenticate',
    function ( $user, $username ) {
        if ( '' === (string) $username ) {
            return $user;
        }
        $dkey = direktolog_login_device_key( $username );
        if ( $dkey ) {
            $blocked = direktolog_rate_count( $dkey ) >= 10;
        } else {
            $key     = direktolog_login_key();
            $ukey    = direktolog_login_user_key( $username );
            $blocked = ( $key && direktolog_rate_count( $key ) >= 10 ) || ( $ukey && direktolog_rate_count( $ukey ) >= 30 );
        }
        if ( $blocked ) {
            return new WP_Error( 'direktolog_too_many', '<strong>Ошибка:</strong> слишком много попыток входа. Попробуйте через час или восстановите пароль.' );
        }
        return $user;
    },
    30,
    2
);
/* Неизвестное имя отвечало на 60–80 мс быстрее, чем неверный пароль к настоящему (там проверяется хеш): по времени ответа
   подбирали логины. Для неизвестного имени делается та же работа: проверка пароля по хешу настоящего пользователя
   (тот же алгоритм и та же стоимость; результат не используется). */
add_filter(
    'authenticate',
    function ( $user, $username, $password = '' ) {
        if ( is_wp_error( $user ) && '' !== (string) $password && array_intersect( $user->get_error_codes(), array( 'invalid_username', 'invalid_email' ) ) ) {
            global $wpdb;
            $hash = (string) $wpdb->get_var( "SELECT user_pass FROM {$wpdb->users} ORDER BY ID ASC LIMIT 1" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            if ( '' !== $hash ) {
                wp_check_password( (string) $password, $hash );
            }
        }
        return $user;
    },
    25,
    3
);
/* Неизвестное имя и неверный пароль дают одну и ту же ошибку и для самого WordPress: иначе страница входа оставляла имя
   в поле только для настоящего пользователя, и по ответу было видно, существует ли он. */
add_filter(
    'authenticate',
    function ( $user ) {
        if ( is_wp_error( $user ) && array_intersect( $user->get_error_codes(), array( 'invalid_username', 'invalid_email' ) ) ) {
            return new WP_Error( 'incorrect_password', '<strong>Ошибка:</strong> неверное имя пользователя или пароль.' );
        }
        return $user;
    },
    100
);
/* «Попробуйте через час или восстановите пароль»: после восстановления пароля (почта владельца) счётчики входа обнуляются */
add_action(
    'after_password_reset',
    function ( $user ) {
        if ( ! ( $user instanceof WP_User ) ) {
            return;
        }
        /* и счётчик доверенного браузера: иначе владелец, сбросив пароль, оставался заблокированным в своём же браузере */
        $dkey = 'direktolog_login_d_' . md5( $user->ID . '.' . direktolog_login_device_sig( $user->ID ) );
        foreach ( array( direktolog_login_key(), direktolog_login_user_key( $user->user_login ), direktolog_login_user_key( $user->user_email ), $dkey ) as $key ) {
            if ( $key ) {
                direktolog_rate_clear( $key );
            }
        }
    }
);

/* «Забыли пароль?» тоже не подсказывает, есть ли такой пользователь (всегда «проверьте почту»), и не больше 5 запросов в час
   с одного адреса: страницу нельзя использовать, чтобы засыпать почту администратора письмами. */
add_action(
    'lostpassword_post',
    function ( $errors, $user_data = false ) {
        $ip  = direktolog_support_ip();
        $key = $ip ? 'direktolog_lostpw_' . md5( direktolog_rate_bucket( $ip ) ) : '';
        if ( $key && direktolog_rate_hit( $key ) > 5 ) { /* засчитывается сразу и атомарно: параллельные запросы не проскочат */
            $errors->add( 'direktolog_too_many', '<strong>Ошибка:</strong> слишком много запросов. Попробуйте через час.' );
            return;
        }
        /* Такого пользователя нет: тот же ответ, что и для настоящего, письмо не отправляется */
        /* (для адреса почты WordPress к этому моменту уже добавил свою ошибку «нет такого адреса»: её тоже не показываем) */
        if ( ! $user_data && ! array_diff( $errors->get_error_codes(), array( 'invalid_email', 'invalidcombo', 'invalid_username' ) ) ) {
            wp_safe_redirect( add_query_arg( 'checkemail', 'confirm', wp_login_url() ) );
            exit;
        }
    },
    10,
    2
);

/* XML-RPC лендингу не нужен (нет приложений, публикующих записи): xmlrpc.php отвечает 403, pingback и system.multicall убраны. */
add_filter( 'xmlrpc_enabled', '__return_false' );
add_action(
    'init',
    function () {
        if ( ! headers_sent() ) {
            header_remove( 'X-Powered-By' ); /* и на странице входа, в REST и admin-ajax: send_headers там не срабатывает */
        }
        if ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) {
            status_header( 403 );
            exit;
        }
    },
    0
);
add_filter(
    'xmlrpc_methods',
    function ( $methods ) {
        unset( $methods['pingback.ping'], $methods['pingback.extensions.getPingbacks'], $methods['system.multicall'] );
        return $methods;
    }
);

/* robots.txt: рекламные метки — не новые страницы. Реклама в Директе ведёт на /ru/?utm_…&yclid=…, а Яндекс узнаёт адреса
   и из визитов по счётчику Метрики, поэтому без Clean-param он обходит сотни копий главной (дубли, лишний обход).
   Директива межсекционная, Google её пропускает. Список совпадает с метками, которые кнопка передаёт дальше (theme.js / /app/). */
add_filter(
    'robots_txt',
    function ( $output, $public ) {
        if ( ! $public || false !== stripos( (string) $output, 'Clean-param:' ) ) {
            return $output;
        }
        $tags = array( 'utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'utm_id', 'yclid', 'ysclid', 'gclid', 'gbraid', 'wbraid', 'fbclid', 'ttclid', 'msclkid', '_openstat', 'ad_id', 'adset_id', 'campaign_id', 'placement', 'site_source_name' );
        return rtrim( (string) $output ) . "\n\nClean-param: " . implode( '&', $tags ) . "\n";
    },
    20,
    2
);

/* The sitemap lists only the landing pages and legal pages: no blog posts, categories or user pages. */
add_filter(
    'wp_sitemaps_post_types',
    function ( $types ) {
        unset( $types['post'] );
        return $types;
    }
);
add_filter(
    'wp_sitemaps_add_provider',
    function ( $provider, $name ) {
        return in_array( $name, array( 'users', 'taxonomies' ), true ) ? false : $provider;
    },
    10,
    2
);

/* The plain "/" points its canonical at /ru/ (unless the owner set an own canonical), so the sitemap lists the language
   addresses instead of it: neither the "latest posts" home entry nor a static front page is listed then. */
/* Ядро всегда добавляет в карту страниц запись о главной, и если её «выключить» фильтром, остаётся пустой <url/>
   (Вебмастер считает это ошибкой). Поэтому список страниц собирается здесь сам, без записи о «/». */
add_filter(
    'wp_sitemaps_posts_pre_url_list',
    function ( $list, $post_type, $page ) {
        if ( null !== $list || 'page' !== $post_type || direktolog_option( 'canonical' ) || 'posts' !== get_option( 'show_on_front' ) ) {
            return $list;
        }
        $args = apply_filters(
            'wp_sitemaps_posts_query_args',
            array(
                'orderby'                => 'ID',
                'order'                  => 'ASC',
                'post_type'              => 'page',
                'posts_per_page'         => wp_sitemaps_get_max_urls( 'post' ),
                'paged'                  => max( 1, (int) $page ),
                'post_status'            => array( 'publish' ),
                'has_password'           => false,
                'no_found_rows'          => true,
                'update_post_term_cache' => false,
                'update_post_meta_cache' => false,
                'ignore_sticky_posts'    => true,
            ),
            'page'
        );
        $out = array();
        foreach ( ( new WP_Query( $args ) )->posts as $post ) {
            $out[] = apply_filters( 'wp_sitemaps_posts_entry', array( 'loc' => get_permalink( $post ), 'lastmod' => wp_date( DATE_W3C, strtotime( $post->post_modified_gmt ) ) ), $post, 'page' );
        }
        return $out;
    },
    10,
    3
);
add_filter(
    'wp_sitemaps_posts_query_args',
    function ( $args, $post_type ) {
        $front = (int) get_option( 'page_on_front' );
        if ( 'page' === $post_type && $front && ! direktolog_option( 'canonical' ) ) {
            $args['post__not_in'] = array_merge( isset( $args['post__not_in'] ) ? (array) $args['post__not_in'] : array(), array( $front ) );
        }
        /* Only the legal pages chosen in the settings: duplicates and leftovers of other sites stay out of search. */
        $legal = array();
        foreach ( array( 'privacy', 'terms', 'cookies', 'consent' ) as $doc ) {
            $id = (int) direktolog_option( 'page_' . $doc );
            if ( $id && 'publish' === get_post_status( $id ) ) {
                $legal[] = $id;
            }
        }
        if ( 'page' === $post_type && $legal ) {
            $args['post__in'] = $legal;
        }
        return $args;
    },
    10,
    2
);

/* Basic security headers for every public page. */
function direktolog_security_headers() {
    if ( is_admin() || headers_sent() ) {
        return;
    }
    header( 'X-Content-Type-Options: nosniff' );
    /* Минимальная политика: сайт нельзя встроить в чужую страницу, подменить базовый адрес или вставить плагины <object> */
    header( "Content-Security-Policy: frame-ancestors 'self'; base-uri 'self'; object-src 'none'" );
    header( 'Referrer-Policy: strict-origin-when-cross-origin' );
    header( 'X-Frame-Options: SAMEORIGIN' );
    header( 'Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()' );
    /* Браузер полгода открывает сайт только по https; версию PHP не показываем */
    if ( is_ssl() ) {
        header( 'Strict-Transport-Security: max-age=15552000' );
    }
    header_remove( 'X-Powered-By' );
}
add_action( 'send_headers', 'direktolog_security_headers' );
/* Переадресации не подписываются «X-Redirect-By: WordPress» */
add_filter( 'x_redirect_by', '__return_false' );

/* The sitemap (/wp-sitemap.xml) also lists the three language addresses. The hidden pages are never listed. */
function direktolog_sitemap_register() {
    require_once DIREKTOLOG_DIR . '/inc/sitemap.php';
    wp_register_sitemap_provider( 'direktolog', new Direktolog_Sitemap_Provider() );
}
add_action( 'init', 'direktolog_sitemap_register', 20 );
/* Когда владелец сохранил настройки (тексты, блоки, ссылку): дата изменения /ru/ и /ru/ios/ в карте сайта (lastmod). */
function direktolog_content_saved() {
    update_option( 'direktolog_content_saved', time(), false );
}
add_action( 'update_option_direktolog_core_settings', 'direktolog_content_saved' );
add_action( 'add_option_direktolog_core_settings', 'direktolog_content_saved' );

/* -------------------------------------------------------------------------
 * First-run setup (when the theme is activated)
 * Fills only what is still at the WordPress default, so nothing the owner chose is overwritten.
 * ---------------------------------------------------------------------- */
function direktolog_first_run() {
    /* Pretty addresses are required for /ru/, /download/ and /support/. */
    if ( '' === (string) get_option( 'permalink_structure' ) ) {
        global $wp_rewrite;
        /* Through WP_Rewrite, so the flush below already builds the pretty rules (and writes .htaccess) instead of the plain ones. */
        if ( isset( $wp_rewrite ) && is_object( $wp_rewrite ) && method_exists( $wp_rewrite, 'set_permalink_structure' ) ) {
            $wp_rewrite->set_permalink_structure( '/%postname%/' );
        } else {
            update_option( 'permalink_structure', '/%postname%/' );
        }
    }
    /* The default tagline ("Just another WordPress site") would leak into search snippets. */
    if ( in_array( (string) get_option( 'blogdescription' ), array( 'Just another WordPress site', 'Просто ещё один сайт на WordPress' ), true ) ) {
        update_option( 'blogdescription', '' );
    }
    if ( '' === trim( (string) get_option( 'blogname' ) ) || 'WordPress' === get_option( 'blogname' ) ) {
        update_option( 'blogname', direktolog_option( 'brand' ) );
    }
    /* A landing page has no comments. */
    update_option( 'default_comment_status', 'closed' );
    update_option( 'default_ping_status', 'closed' );
    delete_option( 'direktolog_rewrite_v' );
    flush_rewrite_rules( true );
    update_option( 'direktolog_rewrite_v', DIREKTOLOG_VERSION );
}
add_action( 'after_switch_theme', 'direktolog_first_run' );

/* Если плагин «Директолог» уже стоит, тема при включении сразу делает всю настройку WordPress (значок, язык, время, примеры, файлы). */
add_action(
    'after_switch_theme',
    function () {
        if ( function_exists( 'direktolog_setup_once' ) ) {
            direktolog_setup_once();
        }
    },
    20
);

/**
 * Facts about the app file typed in Директолог → Скачивание → «О приложении». Empty strings when not filled:
 * nothing is shown or promised that the owner did not write.
 */
function direktolog_app_facts() {
    $v = function ( $k ) {
        return trim( (string) direktolog_option( $k ) );
    };
    $price = $v( 'app_price' );
    return array(
        'version'     => $v( 'app_version' ),
        'size'        => $v( 'app_size' ),
        'android'     => $v( 'app_android' ),
        'updated'     => $v( 'app_updated' ),
        'price'       => $price,
        'price_value' => preg_match( '/^\s*(бесплатно|0)\s*$/iu', $price ) ? '0' : '',
    );
}

/* A red strip for the site owner (only when logged in) while the button has nowhere to lead: then no visitor can download the app. */
function direktolog_owner_warning() {
    if ( ! current_user_can( 'manage_options' ) || 'none' !== direktolog_download_target()['mode'] ) {
        return;
    }
    /* Без плагина «Директолог» экрана настроек нет: тогда подсказываем включить плагин */
    $has_core = function_exists( 'direktolog_core_settings' );
    $url      = $has_core ? admin_url( 'admin.php?page=direktolog-link' ) : admin_url( 'plugins.php' );
    $label    = $has_core ? 'Загрузить файл .apk' : 'Включить плагин «Директолог»';
    echo '<div class="owner-warn" role="alert">На телефоне кнопка «Попробовать» никуда не ведёт: не загружен файл приложения. <a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a> (это сообщение видите только вы)</div>';
}
add_action( 'wp_body_open', 'direktolog_owner_warning' );

/* -------------------------------------------------------------------------
 * SEO: title, description, Open Graph, hreflang, structured data
 * ---------------------------------------------------------------------- */

function direktolog_document_title( $title ) {
    if ( direktolog_is_ios() ) {
        return direktolog_copy_value( 'ios_title' );
    }
    if ( direktolog_is_home() && ! direktolog_hidden_page() ) {
        /* A title typed for this language (Тексты) wins over the one global title, which wins over the built-in one. */
        $own    = direktolog_text_override( direktolog_lang(), 'seo_title' );
        $custom = direktolog_option( 'seo_title' );
        return null !== $own ? $own : ( $custom ? $custom : direktolog_copy_value( 'seo_title' ) );
    }
    return $title;
}
/* Ordinary pages (documents): «Политика конфиденциальности — Директолог», never the bare domain that WordPress uses as the site name. */
add_filter(
    'document_title_parts',
    function ( $parts ) {
        $parts['site'] = direktolog_option( 'brand' );
        unset( $parts['tagline'] );
        return $parts;
    }
);
add_filter( 'document_title_separator', function () { return '—'; } );

/* Long documents (five sections or more) get a short table of contents after the first paragraph: on a phone the privacy policy
   is several screens of text, and people usually look for one thing («Срок хранения», «Ваши права»). */
function direktolog_doc_toc( $html ) {
    if ( ! is_singular( 'page' ) || direktolog_is_home() || ! in_the_loop() || ! is_main_query() ) {
        return $html;
    }
    if ( preg_match_all( '#<h2([^>]*)>(.*?)</h2>#su', $html, $m, PREG_SET_ORDER ) < 5 ) {
        return $html;
    }
    $items = '';
    $n     = 0;
    $html  = preg_replace_callback(
        '#<h2([^>]*)>(.*?)</h2>#su',
        function ( $h ) use ( &$items, &$n ) {
            if ( false !== strpos( $h[1], 'id=' ) ) {
                return $h[0];
            }
            $n++;
            $id     = 'doc-' . $n;
            $items .= '<li><a href="#' . $id . '">' . wp_strip_all_tags( $h[2] ) . '</a></li>';
            return '<h2 id="' . $id . '"' . $h[1] . '>' . $h[2] . '</h2>';
        },
        $html
    );
    $toc = '<nav class="doc-toc" aria-label="Содержание"><b>Содержание</b><ol>' . $items . '</ol></nav>';
    $pos = strpos( $html, '</p>' );
    return false === $pos ? $toc . $html : substr( $html, 0, $pos + 4 ) . $toc . substr( $html, $pos + 4 );
}
add_filter( 'the_content', 'direktolog_doc_toc', 20 );

/* Заголовки документов (политика, условия, cookies) переносятся по тем же правилам, что и тексты сайта:
   короткие предлоги и последнее короткое слово не остаются одни на строке. */
add_filter(
    'the_content',
    function ( $html ) {
        if ( ! is_page() || false === strpos( $html, '<h2' ) ) {
            return $html;
        }
        return preg_replace_callback(
            '#<h2([^>]*)>([^<]+)</h2>#u',
            function ( $m ) {
                $text = dl_typo( $m[2], 16 );
                if ( preg_match( '/(?<!\S)(\S{1,12}) (\S{1,12})$/u', $text, $pair ) && substr_count( $text, ' ' ) >= 1 && preg_match_all( '/./us', $pair[1] . $pair[2] ) <= 20 ) {
                    $text = dl_nb_limit( preg_replace( '/ (\S{1,12})$/u', '&nbsp;$1', $text ), 16 );
                }
                return '<h2' . $m[1] . '>' . $text . '</h2>';
            },
            $html
        );
    },
    15 /* до оглавления: в него попадают уже склеенные заголовки */
);

/**
 * Карточка ссылки для мессенджеров и соцсетей (Telegram, WhatsApp, ВКонтакте и др.): название, описание, адрес и картинка сайта.
 * Картинка одна на весь сайт: своя из настроек («Картинка для превью в соцсетях») или assets/brand/og-image.jpg (1200×630).
 */
function direktolog_share_tags( $type, $title, $desc, $url ) {
    $own     = (bool) direktolog_option( 'og_image' );
    $default = DIREKTOLOG_URI . '/assets/brand/og-image.jpg';
    /* версия в адресе: соцсети запоминают картинку по адресу и после обновления темы иначе показывали бы прежнюю */
    $image   = $own ? direktolog_option( 'og_image' ) : add_query_arg( 'ver', direktolog_asset_ver( $default ), $default );
    $locales = array( 'ru' => 'ru_RU', 'en' => 'en_US', 'kk' => 'kk_KZ' );
    $title   = wp_strip_all_tags( (string) $title );
    $desc    = trim( wp_strip_all_tags( (string) $desc ) );
    echo '<meta property="og:site_name" content="' . esc_attr( direktolog_option( 'brand' ) ) . '">' . "\n";
    echo '<meta property="og:locale" content="' . esc_attr( isset( $locales[ direktolog_lang() ] ) ? $locales[ direktolog_lang() ] : 'ru_RU' ) . '">' . "\n";
    echo '<meta property="og:type" content="' . esc_attr( $type ) . '">' . "\n";
    echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
    if ( '' !== $desc ) {
        echo '<meta property="og:description" content="' . esc_attr( $desc ) . '">' . "\n";
    }
    echo '<meta property="og:url" content="' . esc_url( $url ) . '">' . "\n";
    echo '<meta property="og:image" content="' . esc_url( $image ) . '">' . "\n";
    if ( ! $own ) {
        echo '<meta property="og:image:type" content="image/jpeg">' . "\n" . '<meta property="og:image:width" content="1200">' . "\n" . '<meta property="og:image:height" content="630">' . "\n";
    }
    echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
    echo '<meta name="twitter:title" content="' . esc_attr( $title ) . '">' . "\n";
    if ( '' !== $desc ) {
        echo '<meta name="twitter:description" content="' . esc_attr( $desc ) . '">' . "\n";
    }
    echo '<meta name="twitter:image" content="' . esc_url( $image ) . '">' . "\n";
}

/* Documents get a description built from their own first lines. */
function direktolog_page_description() {
    if ( ! is_singular( 'page' ) || direktolog_is_home() || direktolog_hidden_page() || direktolog_is_ios() ) {
        return;
    }
    $post = get_post();
    if ( ! $post || post_password_required( $post ) || '' !== (string) $post->post_password ) {
        return; /* текст страницы с паролем не уходит в описание и карточку для мессенджеров */
    }
    /* Код, который некому разобрать (плагин выключен), в описание не попадает */
    $text = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( preg_replace( '/\[\/?[a-z][a-z0-9_-]*[^\]]*\]/i', '', do_shortcode( (string) $post->post_content ) ) ) ) );
    if ( '' === $text ) {
        return;
    }
    $text = wp_html_excerpt( $text, 160, '…' );
    if ( direktolog_seo_plugin() ) {
        /* Документ — обычная страница WordPress: canonical, Open Graph и разметку ставит SEO-плагин (Yoast, Rank Math …), без дублей.
           Тема добавляет только описание, если в плагине для этой страницы его нет. */
        if ( '' === trim( get_post_meta( $post->ID, '_yoast_wpseo_metadesc', true ) . get_post_meta( $post->ID, 'rank_math_description', true ) ) ) {
            echo '<meta name="description" content="' . esc_attr( $text ) . '">' . "\n";
        }
        return;
    }
    echo '<meta name="description" content="' . esc_attr( $text ) . '">' . "\n";
    /* Ссылка на документ в мессенджере показывается карточкой с названием и картинкой сайта */
    $title = wp_strip_all_tags( get_the_title( $post ) );
    direktolog_share_tags( 'article', $title, $text, get_permalink( $post ) );
    direktolog_ld( direktolog_ld_breadcrumbs( $title, get_permalink( $post ) ) );
}
add_action( 'wp_head', 'direktolog_page_description', 2 );

/* WordPress prints a title returned from this filter as it is, so it is escaped here (the meta tags escape the plain value themselves). */
add_filter( 'pre_get_document_title', function ( $title ) { return esc_html( direktolog_document_title( $title ) ); }, 99 ); /* после SEO-плагинов (у Yoast и Rank Math 15) */

/* SEO-плагины не знают виртуальных адресов темы (/, /ru/, /ios/, /download/, /support/): Yoast SEO и Rank Math печатали там второй
   canonical на «/», заголовок «Директолог -» и свою разметку, Rank Math ещё и снимал noindex со скрытых страниц. Здесь теги ставит тема. */
function direktolog_seo_plugin() {
    return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' ) || defined( 'THE_SEO_FRAMEWORK_VERSION' );
}
add_action(
    'wp_head',
    function () {
        if ( ! direktolog_is_home() && ! direktolog_is_ios() && ! direktolog_hidden_page() ) {
            return;
        }
        if ( has_filter( 'wpseo_frontend_presenters' ) || defined( 'WPSEO_VERSION' ) ) { /* Yoast SEO: его теги убираются, <title> печатает ядро */
            add_filter( 'wpseo_frontend_presenters', '__return_empty_array' );
            if ( ! has_action( 'wp_head', '_wp_render_title_tag' ) ) {
                add_action( 'wp_head', '_wp_render_title_tag', 1 );
            }
        }
        if ( has_action( 'rank_math/head' ) ) { /* Rank Math: его блок убирается целиком, <title> остаётся, robots печатает ядро */
            remove_all_actions( 'rank_math/head' );
            add_action( 'rank_math/head', '_wp_render_title_tag', 1 );
            add_filter( 'wp_robots', 'wp_robots_noindex' );
            add_filter( 'wp_robots', 'wp_robots_max_image_preview_large' );
            add_filter( 'wp_robots', 'direktolog_hidden_robots', PHP_INT_MAX );
        }
    },
    0
);

function direktolog_head_meta() {
    $ios    = direktolog_is_ios();
    $hidden = direktolog_hidden_page();
    if ( $hidden ) {
        /* Скрытые страницы закрыты от поиска, но ссылку на них присылают людям: в мессенджере она тоже должна выглядеть карточкой */
        $k = 'support' === $hidden ? 'sp' : 'dl';
        direktolog_share_tags( 'website', direktolog_copy_value( $k . '_title' ), direktolog_copy_value( $k . '_sub' ), home_url( '/' . $hidden . '/' ) );
        return;
    }
    if ( ! $ios && ! direktolog_is_home() ) {
        return;
    }
    $title     = direktolog_document_title( '' );
    $desc      = $ios ? direktolog_copy_value( 'ios_desc' ) : ( null !== direktolog_text_override( direktolog_lang(), 'seo_desc' ) ? direktolog_text_override( direktolog_lang(), 'seo_desc' ) : ( direktolog_option( 'seo_desc' ) ? direktolog_option( 'seo_desc' ) : direktolog_copy_value( 'seo_desc' ) ) );
    /* A custom canonical (Директолог → SEO) only applies to the plain home page; every language address keeps its own, as the hreflang tags promise. */
    $canonical = $ios ? home_url( '/' . direktolog_lang() . '/ios/' ) : ( ( direktolog_option( 'canonical' ) && ! direktolog_path_lang() ) ? direktolog_option( 'canonical' ) : home_url( '/' . direktolog_lang() . '/' ) );
    /* x-default points at the address the plain "/" is canonical to (the Russian page, or the owner's own canonical), never at a URL that canonicalises elsewhere. */
    $x_default = $ios ? home_url( '/ru/ios/' ) : ( direktolog_option( 'canonical' ) ? direktolog_option( 'canonical' ) : home_url( '/ru/' ) );

    remove_action( 'wp_head', 'rel_canonical' ); /* WordPress would print a second canonical when a static front page is set */
    echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
    echo '<link rel="canonical" href="' . esc_url( $canonical ) . '">' . "\n";
    foreach ( array_keys( direktolog_languages() ) as $code ) {
        echo '<link rel="alternate" hreflang="' . esc_attr( $code ) . '" href="' . dl_lang_url( $code ) . '">' . "\n";
    }
    echo '<link rel="alternate" hreflang="x-default" href="' . esc_url( $x_default ) . '">' . "\n";
    direktolog_share_tags( 'website', $title, $desc, $canonical );

    if ( $ios ) {
        /* no app structured data: the iPhone app is not released yet; only the place of the page on the site */
        direktolog_ld( direktolog_ld_breadcrumbs( $title, $canonical ) );
        return;
    }

    /* Разметка главной одним графом: компания (Organization), сайт (WebSite: название сайта в выдаче вместо домена),
       приложение (MobileApplication) и вопросы (FAQPage) — ровно те, что видны на странице. Рейтингов и отзывов нет и не будет. */
    $home   = home_url( '/' );
    $logo   = DIREKTOLOG_URI . '/assets/brand/icon-512.png';
    $org    = array(
        '@type' => 'Organization',
        '@id'   => $home . '#organization',
        'name'  => direktolog_option( 'brand' ),
        'url'   => $home,
        'logo'  => $logo,
    );
    $company = trim( wp_strip_all_tags( (string) direktolog_option( 'company' ) ) );
    if ( '' !== $company ) {
        $org['legalName'] = $company;
    }
    if ( is_email( (string) direktolog_option( 'email' ) ) ) {
        $org['email'] = (string) direktolog_option( 'email' );
    }
    if ( '' !== trim( (string) direktolog_option( 'phone' ) ) ) {
        $org['telephone'] = trim( wp_strip_all_tags( (string) direktolog_option( 'phone' ) ) );
    }
    $same = array();
    foreach ( array( 'telegram_url', 'youtube_url', 'instagram_url', 'facebook_url', 'tiktok_url' ) as $k ) {
        $u = esc_url_raw( trim( (string) direktolog_option( $k ) ), array( 'https', 'http' ) );
        if ( $u ) {
            $same[] = $u;
        }
    }
    if ( $same ) {
        $org['sameAs'] = $same;
    }
    $graph = array(
        $org,
        array(
            '@type'      => 'WebSite',
            '@id'        => $home . '#website',
            'url'        => $home,
            'name'       => direktolog_option( 'brand' ),
            'inLanguage' => direktolog_lang(),
            'publisher'  => array( '@id' => $home . '#organization' ),
        ),
    );
    $schema = array(
        '@type'               => 'MobileApplication',
        '@id'                 => $canonical . '#app',
        'name'                => direktolog_option( 'brand' ),
        'url'                 => $canonical,
        'image'               => $logo,
        'operatingSystem'     => 'ANDROID',
        'applicationCategory' => 'BusinessApplication',
        'description'         => $desc,
        'inLanguage'          => direktolog_lang(),
        'publisher'           => array( '@id' => $home . '#organization' ),
    );
    $target = direktolog_download_target();
    if ( 'file' === $target['mode'] ) {
        $schema['downloadUrl'] = esc_url_raw( $target['url'] ); /* Only a direct link to the file; a link to another page or the "#top" placeholder is skipped. */
    }
    $facts = direktolog_app_facts();
    if ( $facts['version'] ) {
        $schema['softwareVersion'] = $facts['version'];
    }
    if ( $facts['size'] ) {
        $schema['fileSize'] = $facts['size'];
    }
    if ( $facts['android'] ) {
        $schema['operatingSystem'] = 'Android ' . $facts['android'];
    }
    /* «Дата обновления» — обычное поле: «20.11.2026» или «ноябрь» в dateModified валидатор считает ошибкой, такая дата не выводится */
    $updated = direktolog_iso_date( $facts['updated'] );
    if ( '' !== $updated ) {
        $schema['dateModified'] = $updated;
    }
    if ( '' !== $facts['price_value'] ) {
        $schema['offers'] = array( '@type' => 'Offer', 'price' => $facts['price_value'], 'priceCurrency' => 'RUB' );
    }
    $graph[] = $schema;
    /* Вопросы — из того же источника, что и блок «Вопросы» (dl_faq_items), и только когда блок показан */
    if ( dl_on( 'show_sec_faq' ) && dl_faq_items() ) {
        $faq = array();
        foreach ( dl_faq_items() as $i ) {
            $faq[] = array(
                '@type'          => 'Question',
                'name'           => wp_strip_all_tags( direktolog_copy_value( 'q' . $i ) ),
                'acceptedAnswer' => array( '@type' => 'Answer', 'text' => wp_strip_all_tags( direktolog_copy_value( 'a' . $i ) ) ),
            );
        }
        $graph[] = array( '@type' => 'FAQPage', '@id' => $canonical . '#faq', 'url' => $canonical, 'mainEntity' => $faq );
    }
    direktolog_ld( array( '@context' => 'https://schema.org', '@graph' => $graph ) );
}
add_action( 'wp_head', 'direktolog_head_meta', 2 );

/** Structured data block; JSON_HEX_TAG keeps a typed «</script>» from closing it. */
function direktolog_ld( $data ) {
    if ( empty( $data ) ) {
        return;
    }
    if ( ! isset( $data['@context'] ) ) {
        $data = array( '@context' => 'https://schema.org' ) + $data;
    }
    echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . '</script>' . "\n";
}

/** «Директолог › страница» для документов и страницы iPhone: в выдаче вместо адреса показывается путь по сайту. */
function direktolog_ld_breadcrumbs( $name, $url ) {
    $main = direktolog_option( 'canonical' ) ? direktolog_option( 'canonical' ) : home_url( '/' . direktolog_lang() . '/' );
    return array(
        '@type'           => 'BreadcrumbList',
        'itemListElement' => array(
            array( '@type' => 'ListItem', 'position' => 1, 'name' => direktolog_option( 'brand' ), 'item' => esc_url_raw( $main ) ),
            array( '@type' => 'ListItem', 'position' => 2, 'name' => wp_strip_all_tags( (string) $name ), 'item' => esc_url_raw( $url ) ),
        ),
    );
}

/** A date typed by hand («2026-11-20», «20.11.2026», «20/11/2026») as ISO 8601, or '' when it is not a real date. */
function direktolog_iso_date( $text ) {
    $text = trim( (string) $text );
    if ( preg_match( '/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $text, $m ) ) {
        list( , $y, $mo, $d ) = $m;
    } elseif ( preg_match( '#^(\d{1,2})[./](\d{1,2})[./](\d{4})$#', $text, $m ) ) {
        list( , $d, $mo, $y ) = $m;
    } else {
        return '';
    }
    return checkdate( (int) $mo, (int) $d, (int) $y ) ? sprintf( '%04d-%02d-%02d', $y, $mo, $d ) : '';
}

function direktolog_body_classes( $classes ) {
    $classes[] = 'lang-' . sanitize_html_class( direktolog_lang() );
    if ( direktolog_path_lang() ) {
        $classes[] = 'lang-from-path';
    }
    if ( direktolog_is_ios() ) {
        $classes[] = 'is-ios';
    }
    if ( direktolog_is_home() && ! direktolog_hidden_page() && ! direktolog_is_ios() ) {
        $classes[] = 'is-landing';
    }
    if ( direktolog_hidden_page() ) {
        $classes[] = 'is-hidden-page';
        $classes[] = 'is-' . direktolog_hidden_page();
    }
    return $classes;
}
add_filter( 'body_class', 'direktolog_body_classes' );

/* -------------------------------------------------------------------------
 * Hidden pages: /download (install guide) and /support (fixes + contact form).
 * They have no WordPress page behind them, so they cannot show up in menus, search or sitemaps,
 * and they are sent with noindex. Open them by typing the address or through a redirect / ad link.
 * ---------------------------------------------------------------------- */

/** 'download', 'support' or '' for every other request. */
function direktolog_hidden_page() {
    if ( direktolog_qv( 'direktolog_download' ) ) {
        return 'download';
    }
    if ( direktolog_qv( 'direktolog_support' ) ) {
        return 'support';
    }
    return '';
}

function direktolog_is_support() {
    return 'support' === direktolog_hidden_page();
}

/** The public "coming soon on iPhone" page: /ios/ and /ru/ios/. Unlike the hidden pages it is indexable. */
function direktolog_is_ios() {
    return isset( $GLOBALS['wp_query'] ) && (bool) direktolog_qv( 'direktolog_ios' );
}

/** True for /ru/ (the home page in a fixed language, used as the ad landing address). */
function direktolog_is_langhome() {
    return isset( $GLOBALS['wp_query'] ) && (bool) direktolog_path_lang() && ! direktolog_hidden_page() && ! direktolog_is_ios();
}

/** The landing page: the normal front page or a language address. */
function direktolog_is_home() {
    return is_front_page() || direktolog_is_langhome();
}

function direktolog_hidden_rewrite() {
    /* Language addresses: example.com/ru/  example.com/ru/download/  example.com/ru/support/ */
    add_rewrite_rule( '^(ru)/?$', 'index.php?direktolog_lang=$matches[1]', 'top' );
    add_rewrite_rule( '^(ru)/(download|support)/?$', 'index.php?direktolog_lang=$matches[1]&direktolog_$matches[2]=1', 'top' );
    add_rewrite_rule( '^download/?$', 'index.php?direktolog_download=1', 'top' );
    add_rewrite_rule( '^support/?$', 'index.php?direktolog_support=1', 'top' );
    add_rewrite_rule( '^(ru)/ios/?$', 'index.php?direktolog_lang=$matches[1]&direktolog_ios=1', 'top' );
    add_rewrite_rule( '^ios/?$', 'index.php?direktolog_ios=1', 'top' );
}
add_action( 'init', 'direktolog_hidden_rewrite' );

/* Rewrite rules are flushed once per theme version, so the addresses work right after an update.
   Late priority: every other plugin has registered its own rules by then, so none of them is lost in the flush. */
function direktolog_rewrite_flush_once() {
    if ( get_option( 'direktolog_rewrite_v' ) !== DIREKTOLOG_VERSION ) {
        flush_rewrite_rules( false );
        update_option( 'direktolog_rewrite_v', DIREKTOLOG_VERSION );
    }
}
add_action( 'init', 'direktolog_rewrite_flush_once', 99 );

function direktolog_hidden_query_vars( $vars ) {
    $vars[] = 'direktolog_lang';
    $vars[] = 'direktolog_download';
    $vars[] = 'direktolog_support';
    $vars[] = 'direktolog_ios';
    return $vars;
}
add_filter( 'query_vars', 'direktolog_hidden_query_vars' );

/* Эти переменные приходят только из адресов /ru/, /download/, /support/, /ios/. Дописанные вручную
   (?direktolog_lang=xx к любой странице) не действуют: иначе документ показал бы главную или 404. */
add_filter(
    'request',
    function ( $vars ) {
        global $wp;
        $matched = array();
        if ( isset( $wp ) && is_object( $wp ) && ! empty( $wp->matched_query ) ) {
            parse_str( (string) $wp->matched_query, $matched );
        }
        foreach ( array( 'direktolog_lang', 'direktolog_download', 'direktolog_support', 'direktolog_ios' ) as $key ) {
            if ( isset( $vars[ $key ] ) && ! isset( $matched[ $key ] ) ) {
                unset( $vars[ $key ] );
            }
        }
        return $vars;
    }
);

function direktolog_hidden_template( $template ) {
    if ( direktolog_is_ios() ) {
        return DIREKTOLOG_DIR . '/template-ios.php';
    }
    $page = direktolog_hidden_page();
    if ( $page ) {
        return DIREKTOLOG_DIR . '/template-' . $page . '.php';
    }
    return direktolog_is_langhome() ? DIREKTOLOG_DIR . '/front-page.php' : $template;
}
add_filter( 'template_include', 'direktolog_hidden_template' );

/* The request is rewritten to index.php, which WordPress treats as the blog home. Undo that so the home-page SEO tags are not printed. */
function direktolog_hidden_prepare() {
    if ( direktolog_is_ios() ) {
        /* iPhone page: indexable, but it holds a form with a nonce, so it is never cached. */
        global $wp_query;
        $wp_query->is_home = false;
        $wp_query->is_404  = false;
        status_header( 200 );
        nocache_headers();
        return;
    }
    if ( direktolog_is_langhome() ) {
        /* Language landing page: a normal, indexable page. */
        global $wp_query;
        $wp_query->is_404 = false;
        status_header( 200 );
        return;
    }
    if ( ! direktolog_hidden_page() ) {
        return;
    }
    global $wp_query;
    $wp_query->is_home = false;
    $wp_query->is_404  = false;
    status_header( 200 );
    header( 'X-Robots-Tag: noindex, nofollow, noarchive', true );
    nocache_headers();
}
add_action( 'wp', 'direktolog_hidden_prepare' );

function direktolog_hidden_robots( $robots ) {
    if ( is_404() ) {
        unset( $robots['index'] );
        $robots['noindex'] = true;
    }
    if ( direktolog_hidden_page() ) {
        unset( $robots['index'], $robots['follow'], $robots['max-snippet'], $robots['max-video-preview'] ); /* Yoast SEO ставит «index, follow» */
        $robots['noindex']   = true;
        $robots['nofollow']  = true;
        $robots['noarchive'] = true;
        unset( $robots['max-image-preview'] );
    }
    return $robots;
}
add_filter( 'wp_robots', 'direktolog_hidden_robots', PHP_INT_MAX ); /* последним: SEO-плагины (Yoast) переписывают robots на своём шаге */

function direktolog_hidden_title( $title ) {
    $page = direktolog_hidden_page();
    if ( 'download' === $page ) {
        return esc_html( direktolog_copy_value( 'dl_title' ) ); /* WordPress prints this title as it is */
    }
    if ( 'support' === $page ) {
        return esc_html( direktolog_copy_value( 'sp_title' ) );
    }
    if ( is_404() ) {
        return esc_html( direktolog_copy_value( 'e404_t' ) . ' — ' . direktolog_option( 'brand' ) );
    }
    return $title;
}
add_filter( 'pre_get_document_title', 'direktolog_hidden_title', 20 );

/* Виртуальные адреса (/ru/, /download/, /support/, /ios/) показывают свои шаблоны: основной запрос не выбирает записи из базы зря. */
add_filter(
    'posts_pre_query',
    function ( $posts, $query ) {
        if ( $query->is_main_query() && ! is_admin() && ( $query->get( 'direktolog_lang' ) || $query->get( 'direktolog_download' ) || $query->get( 'direktolog_support' ) || $query->get( 'direktolog_ios' ) ) ) {
            $query->found_posts   = 0;
            $query->max_num_pages = 0;
            return array();
        }
        return $posts;
    },
    10,
    2
);

require_once DIREKTOLOG_DIR . '/inc/support.php';
require_once DIREKTOLOG_DIR . '/inc/ios.php';