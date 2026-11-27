<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
?><!doctype html>
<html lang="<?= esc_attr( direktolog_lang() ) ?>">
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#ffffff">
    <meta name="color-scheme" content="light">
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
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none"><path d="M12 3 5 5.8v5.5c0 4.5 2.9 8.2 7 9.7 4.1-1.5 7-5.2 7-9.7V5.8z" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/><path d="m8.8 12 2.3 2.3 4.2-4.6" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </span>
                <span class="brand-name"><?= dl_o('brand') ?></span>
            <?php endif; ?>
        </a>

        <?php if ( ! direktolog_hidden_page() && ! direktolog_is_ios() ) : ?>
        <nav class="nav" aria-label="<?= dl_t('aria_nav') ?>">
            <?php if ( dl_on( 'show_ios_link' ) && direktolog_has_text( 'f_ios' ) ) : ?><a class="nav-ios" href="<?= esc_url( home_url( '/' . direktolog_lang() . '/ios/' ) ) ?>"><span class="ios-live" aria-hidden="true"></span><?= dl_t( 'f_ios' ) ?></a><?php endif; ?>
            <?php if ( dl_on( 'show_sec_features' ) ) : ?><a href="<?= dl_anchor( 'features' ) ?>"><?= dl_t('nav_features') ?></a>
            <?php elseif ( dl_on( 'show_sec_more' ) ) : ?><a href="<?= dl_anchor( 'more' ) ?>"><?= dl_t('nav_features') ?></a><?php endif; ?>
            <?php if ( dl_on( 'show_sec_faq' ) && dl_faq_items() ) : ?><a href="<?= dl_anchor( 'faq' ) ?>"><?= dl_t('nav_faq') ?></a><?php endif; ?>
        </nav>
        <?php else : ?>
        <span></span>
        <?php endif; ?>

        <div class="header-end">
            <?php if ( ! direktolog_hidden_page() && ! direktolog_is_ios() && dl_on( 'show_ios_link' ) && direktolog_has_text( 'f_ios' ) ) : ?><a class="hdr-ios" href="<?= esc_url( home_url( '/' . direktolog_lang() . '/ios/' ) ) ?>"><span class="ios-live" aria-hidden="true"></span><?= dl_t( 'f_ios' ) ?></a><?php endif; ?>
            <?php if ( count( direktolog_languages() ) > 1 ) : $names = direktolog_language_names(); ?>
            <details class="lang" data-lang>
                <summary aria-label="<?= dl_t('aria_lang') ?>: <?= esc_attr( strtoupper( direktolog_lang() ) ) ?>"><?= esc_html( strtoupper( direktolog_lang() ) ) ?>
                    <svg width="12" height="12" viewBox="0 0 12 12" fill="none" aria-hidden="true"><path d="M3 4.5 6 7.5l3-3" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </summary>
                <ul class="lang-menu">
                    <?php foreach ( array_keys( direktolog_languages() ) as $code ) : ?><li><a href="<?= dl_lang_url( $code ) ?>" data-lang-choice="<?= esc_attr( $code ) ?>"><?= esc_html( isset( $names[ $code ] ) ? $names[ $code ] : strtoupper( $code ) ) ?></a></li><?php endforeach; ?>
                </ul>
            </details>
            <?php endif; ?>
            <?php if ( direktolog_is_ios() ) : $ios_open = dl_on( 'show_ios_form' ) && 'sent' !== direktolog_ios_state()['status']; ?><?php if ( $ios_open ) : ?><a class="btn btn-primary btn-sm" href="#notify"><span><?= dl_t( 'ios_notify' ) ?></span></a><?php endif; ?>
            <?php elseif ( ! direktolog_hidden_page() ) : ?><?= dl_cta( 'header', 'btn-primary btn-sm' ) ?><?php endif; ?>
        </div>
    </div>
    <i class="scroll-bar" data-scroll-bar aria-hidden="true"></i>
</header>
