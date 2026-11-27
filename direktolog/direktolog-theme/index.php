<?php
/**
 * Fallback template for posts, archives and pages (legal pages, etc.).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
?>
<main id="main" class="page">
    <div class="wrap wrap-narrow">
        <?php if ( have_posts() ) : ?>
            <?php while ( have_posts() ) : the_post(); ?>
                <article <?php post_class( 'prose' ); ?>>
                    <h1><?php the_title(); ?></h1>
                    <?php the_content(); ?>
                </article>
            <?php endwhile; ?>
        <?php else : ?>
            <article class="prose">
                <h1>404</h1>
                <p><a class="text-link" href="<?= esc_url( home_url( '/' ) ) ?>">← <?= dl_o('brand') ?></a></p>
            </article>
        <?php endif; ?>
    </div>
</main>
<?php get_footer(); ?>
