<?php
/**
 * Page not found. Short, in the visitor's language, with a way back.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
?>
<main id="main" class="page page-404">
    <div class="wrap wrap-narrow">
        <article class="notfound">
            <p class="notfound-code" aria-hidden="true">404</p>
            <h1><?= dl_t( 'e404_t' ) ?></h1>
            <p class="notfound-text"><?= dl_t( 'e404' ) ?></p>
            <ul class="notfound-links">
                <li><a href="<?= esc_url( home_url( '/' . direktolog_lang() . '/' ) . '#features' ) ?>"><?= dl_t( 'nav_features' ) ?></a></li>
                <li><a href="<?= esc_url( home_url( '/' . direktolog_lang() . '/' ) . '#how' ) ?>"><?= dl_t( 'nav_how' ) ?></a></li>
                <li><a href="<?= esc_url( home_url( '/' . direktolog_lang() . '/' ) . '#faq' ) ?>"><?= dl_t( 'nav_faq' ) ?></a></li>
                <li><a href="<?= esc_url( home_url( '/' . direktolog_lang() . '/ios/' ) ) ?>"><?= dl_t( 'f_ios' ) ?></a></li>
            </ul>
            <a class="btn btn-primary btn-lg" href="<?= dl_home_url() ?>"><span><?= dl_t( 'e404_btn' ) ?></span></a>
        </article>
    </div>
</main>
<?php get_footer(); ?>
