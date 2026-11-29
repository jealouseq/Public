<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
?><!doctype html>
<html lang="<?= esc_attr( direktolog_lang() ) ?>">
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#ffffff">
    <meta name="color-scheme" content="only light">
    <?php /* "js" hides the blocks that fade in while scrolling. If the page script does not arrive within 4 s
       (slow in-app browser, a cache plugin that delays scripts, a blocker), the mark is removed so nothing stays invisible. */ ?>
    <script>(function(d){d.className+=' js';setTimeout(function(){if(!/(^|\s)dl-ready(\s|$)/.test(d.className))d.className=d.className.replace(/(^|\s)js(?=\s|$)/g,' ');},4000);})(document.documentElement);</script>
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main"><?= dl_t('skip') ?></a>

<header class="site-header" data-header>
    <div class="wrap header-in">
        <a class="brand" href="<?= dl_home_url() ?>" aria-label="<?= dl_o('brand') ?>">
            <?php if ( has_custom_logo() ) : ?>
                <?php /* the image only: the_custom_logo() prints its own link, and a link inside a link is invalid HTML */ ?>
                <?= wp_get_attachment_image( (int) get_theme_mod( 'custom_logo' ), 'full', false, array( 'class' => 'custom-logo', 'alt' => '' ) ) ?>
            <?php else : ?>
                <span class="brand-mark" aria-hidden="true"><?= dl_mark( 34 ) // phpcs:ignore ?></span>
                <span class="brand-name"><?= dl_o('brand') ?></span>
            <?php endif; ?>
        </a>

        <?php
        /* Пункты меню: разделы главной и в конце страница iPhone (или меню из админки). На компьютере строкой, на телефоне и планшете в «Меню». */
        $dl_menu = array();
        if ( ! direktolog_hidden_page() && ! direktolog_is_ios() ) {
            if ( direktolog_section_on( 'business' ) && direktolog_has_text( 'nav_biz' ) ) {
                $dl_menu[] = array( dl_anchor( 'business' ), dl_t( 'nav_biz' ), '' );
            }
            if ( direktolog_section_on( 'features' ) ) {
                $dl_menu[] = array( dl_anchor( 'features' ), dl_t( 'nav_features' ), '' );
            } elseif ( direktolog_section_on( 'more' ) ) {
                $dl_menu[] = array( dl_anchor( 'more' ), dl_t( 'nav_features' ), '' );
            }
            if ( dl_on( 'show_sec_faq' ) && dl_faq_items() ) {
                $dl_menu[] = array( dl_anchor( 'faq' ), dl_t( 'nav_faq' ), '' );
            }
            if ( dl_on( 'show_ios_link' ) && direktolog_has_text( 'f_ios' ) ) {
                $dl_menu[] = array( esc_url( home_url( '/' . direktolog_lang() . '/ios/' ) ), dl_t( 'f_ios' ), 'nav-ios' );
            }
            /* Меню, назначенное в «Внешний вид → Меню → Шапка», заменяет набор по умолчанию */
            $dl_menu = direktolog_nav_items( 'primary', $dl_menu );
        }
        ?>
        <?php if ( $dl_menu ) : ?>
        <nav class="nav" aria-label="<?= dl_t('aria_nav') ?>">
            <?php foreach ( $dl_menu as $dl_item ) : ?><a<?= $dl_item[2] ? ' class="' . esc_attr( $dl_item[2] ) . '"' : '' ?> href="<?= $dl_item[0] // phpcs:ignore ?>"><?= $dl_item[1] // phpcs:ignore ?></a><?php endforeach; ?>
        </nav>
        <?php else : ?>
        <span></span>
        <?php endif; ?>

        <div class="header-end">
            <?php if ( count( direktolog_languages() ) > 1 ) : $names = direktolog_language_names(); ?>
            <details class="lang" data-lang>
                <summary aria-label="<?= dl_t('aria_lang') ?>: <?= esc_attr( strtoupper( direktolog_lang() ) ) ?>"><?= esc_html( strtoupper( direktolog_lang() ) ) ?>
                    <svg width="12" height="12" viewBox="0 0 12 12" fill="none" aria-hidden="true"><path d="M3 4.5 6 7.5l3-3" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </summary>
                <ul class="lang-menu">
                    <?php foreach ( array_keys( direktolog_languages() ) as $code ) : ?><li><a href="<?= dl_lang_url( $code ) ?>" data-lang-choice="<?= esc_attr( $code ) ?>"><?= esc_html( isset( $names[ $code ] ) ? $names[ $code ] : strtoupper( $code ) ) ?></a></li><?php endforeach; ?>
                </ul>
            </details>
            <?php endif; ?>
            <?php if ( direktolog_is_ios() ) : $ios_open = dl_on( 'show_ios_form' ) && 'sent' !== direktolog_ios_state()['status']; ?><?php if ( $ios_open ) : ?><a class="btn btn-primary btn-sm" href="#notify"><span><?= dl_t( 'ios_notify' ) ?></span></a><?php endif; ?>
            <?php elseif ( ! direktolog_hidden_page() ) : ?><?= dl_cta( 'header', 'btn-primary btn-sm' ) ?><?php endif; ?>
            <?php if ( $dl_menu ) : ?>
            <details class="m-menu" data-menu>
                <summary aria-label="<?= dl_t( 'menu' ) ?>"><span class="m-menu-ic" aria-hidden="true"><i></i><i></i></span><span class="m-menu-t"><?= dl_t( 'menu' ) ?></span></summary>
                <div class="m-menu-sheet">
                    <nav class="m-menu-list" aria-label="<?= dl_t('aria_nav') ?>">
                        <?php foreach ( $dl_menu as $dl_item ) : ?><a<?= $dl_item[2] ? ' class="' . esc_attr( $dl_item[2] ) . '"' : '' ?> href="<?= $dl_item[0] // phpcs:ignore ?>"><?= $dl_item[1] // phpcs:ignore ?></a><?php endforeach; ?>
                    </nav>
                    <?php if ( ! direktolog_is_ios() && ! direktolog_hidden_page() ) : ?><div class="m-menu-cta"><?= dl_cta( 'menu', 'btn-primary btn-lg' ) ?></div><?php endif; ?>
                </div>
            </details>
            <?php endif; ?>
        </div>
    </div>
</header>
