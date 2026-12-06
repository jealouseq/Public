<?php
/**
 * Page not found. Short, in the visitor's language, with a way back.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
?>
<main id="main" class="page page-404">
    <div class="wrap nf-grid">
        <article class="notfound">
            <p class="notfound-code" aria-hidden="true">404</p>
            <h1><?= dl_t( 'e404_t' ) ?></h1>
            <p class="notfound-text"><?= dl_t( 'e404' ) ?></p>
            <ul class="notfound-links">
                <?php /* только разделы, которые есть на главной, и iPhone, если ссылка на неё не снята */ ?>
                <?php if ( direktolog_section_on( 'features' ) || direktolog_section_on( 'more' ) ) : ?><li><a href="<?= esc_url( home_url( '/' . direktolog_lang() . '/' ) . ( direktolog_section_on( 'features' ) ? '#features' : '#more' ) ) ?>"><?= dl_t( 'nav_features' ) ?></a></li><?php endif; ?>
                <?php if ( direktolog_section_on( 'faq' ) ) : ?><li><a href="<?= esc_url( home_url( '/' . direktolog_lang() . '/' ) . '#faq' ) ?>"><?= dl_t( 'nav_faq' ) ?></a></li><?php endif; ?>
                <?php if ( dl_on( 'show_ios_link' ) && direktolog_has_text( 'f_ios' ) ) : ?><li><a href="<?= esc_url( home_url( '/' . direktolog_lang() . '/ios/' ) ) ?>"><?= dl_t( 'f_ios' ) ?></a></li><?php endif; ?>
            </ul>
            <a class="btn btn-primary btn-lg" href="<?= dl_home_url() ?>"><span><?= dl_t( 'e404_btn' ) ?></span></a>
        </article>
        <?= dl_person_art( 'shrug', 'p-art nf-art', '(min-width: 981px) 360px, 250px' ) // phpcs:ignore ?>
    </div>
</main>
<?php get_footer(); ?>
