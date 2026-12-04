<?php
/**
 * /download — a quiet guide page: how to install the app on a phone and why it is worth it.
 * It is not linked from anywhere (no menu, no sitemap, noindex) and has no download buttons on purpose:
 * people reach it by typing the address or through a redirect / ad link.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();

/* Три шага установки: нумерованный вертикальный список с соединительной линией (образец 21st.dev: Vertical Titled Stepper). */
$dl_why = array( 1 => 'layers', 2 => 'check', 3 => 'download' );

$dl_faq = array();
for ( $i = 1; $i <= 5; $i++ ) {
    if ( dl_on( 'show_dlfaq' . $i ) && direktolog_has_text( 'dl_q' . $i ) && direktolog_has_text( 'dl_a' . $i ) ) {
        $dl_faq[] = $i;
    }
}
$dl_email = direktolog_option( 'email' );
/* Версия, размер, Android и дата файла: только то, что владелец заполнил в настройках. */
$dl_facts = array();
$dl_f     = direktolog_app_facts();
foreach ( array( 'version' => 'dl_facts_v', 'size' => 'dl_facts_s', 'android' => 'dl_facts_a', 'updated' => 'dl_facts_d' ) as $dl_k => $dl_label ) {
    if ( '' !== $dl_f[ $dl_k ] ) {
        $dl_facts[] = array( dl_t( $dl_label ), esc_html( 'updated' === $dl_k && preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $dl_f[ $dl_k ], $dl_m ) ? $dl_m[3] . '.' . $dl_m[2] . '.' . $dl_m[1] : $dl_f[ $dl_k ] ) );
    }
}
?>
<main id="main" class="dl">

    <?php /* Intro */ ?>
    <section class="hero dl-hero">
        <div class="hero-bg" aria-hidden="true"></div>
        <div class="wrap dl-hero-in">
            <div class="dl-intro">
                <h1 data-reveal style="--i:0"><?= dl_t( 'dl_h1' ) ?> <span class="accent"><?= dl_t( 'dl_h1b' ) ?></span></h1>
                <p class="dl-sub" data-reveal style="--i:1"><?= dl_t( 'dl_sub' ) ?></p>
<?php if ( $dl_facts ) : ?>
                <dl class="dl-facts" data-reveal style="--i:2">
<?php foreach ( $dl_facts as $dl_fact ) : ?>
                    <div><dt><?= $dl_fact[0] // phpcs:ignore ?></dt><dd><?= $dl_fact[1] // phpcs:ignore ?></dd></div>
<?php endforeach; ?>
                </dl>
<?php endif; ?>
            </div>
        </div>
    </section>

<?php if ( dl_on( 'show_dl_steps' ) ) : ?>
    <?php /* How to install */ ?>
    <section class="section" id="steps">
        <div class="wrap dl-split">
            <div class="dl-steps-col">
                <h2 class="section-title" data-reveal><?= dl_title( 'dl_steps_title' ) ?></h2>
                <ol class="stepper" data-reveal style="--i:1">
<?php for ( $n = 1; $n <= 3; $n++ ) : ?>
                    <li class="st-item">
                        <span class="st-num" aria-hidden="true"><?= (int) $n ?></span>
                        <div class="st-body">
                            <h3><?= dl_t( 'dl_s' . $n . '_t' ) ?></h3>
                            <p><?= dl_t( 'dl_s' . $n ) ?></p>
                        </div>
                    </li>
<?php endfor; ?>
                </ol>
            </div>
            <div class="dl-vis" data-reveal style="--i:2">
                <?= dl_show_art() // phpcs:ignore ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php if ( dl_on( 'show_dl_why' ) ) : ?>
    <?php /* Why install */ ?>
    <section class="section" id="why">
        <div class="wrap wrap-mid">
            <h2 class="section-title" data-reveal><?= dl_title( 'dl_why_title' ) ?></h2>
            <div class="dl-why">
<?php foreach ( $dl_why as $n => $icon ) : ?>
                <article class="dl-reason" data-reveal style="--i:<?= (int) ( $n - 1 ) % 2 ?>">
                    <span class="ico"><?= dl_icon( $icon, 20 ) ?></span>
                    <h3><?= dl_t( 'dl_w' . $n . '_t' ) ?></h3>
                    <p><?= dl_t( 'dl_w' . $n ) ?></p>
                </article>
<?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php if ( dl_on( 'show_dl_help' ) && $dl_faq ) : ?>
    <?php /* Troubleshooting */ ?>
    <section class="section" id="help">
        <div class="wrap wrap-narrow">
            <h2 class="section-title" data-reveal><?= dl_title( 'dl_help_title' ) ?></h2>
            <div class="faq" data-accordion>
<?php foreach ( $dl_faq as $i ) : ?>
                <div class="acc-item">
                    <h3 class="acc-h"><button type="button" class="acc-btn" id="dl-h<?= (int) $i ?>" aria-controls="dl-p<?= (int) $i ?>" aria-expanded="false"><span><?= dl_t( 'dl_q' . $i ) ?></span><i class="acc-pm" aria-hidden="true"></i></button></h3>
                    <div class="acc-panel" id="dl-p<?= (int) $i ?>" role="region" aria-labelledby="dl-h<?= (int) $i ?>"><div class="acc-inner"><p><?= dl_t( 'dl_a' . $i ) ?></p></div></div>
                </div>
<?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php if ( dl_on( 'show_dl_support' ) ) : ?>
    <?php /* Support: a mail link (when set) and the support form, nothing to download here */ ?>
    <section class="section dl-end">
        <div class="wrap wrap-narrow">
            <div class="dl-support" data-reveal>
                <span class="ico"><?= dl_icon( 'lifebuoy', 20 ) ?></span>
                <h2><?= dl_t( 'dl_support_t' ) ?></h2>
                <p><?= dl_t( 'dl_support' ) ?></p>
                <div class="dl-support-acts">
                    <a class="btn btn-primary btn-md" href="<?= esc_url( home_url( '/' . ( direktolog_path_lang() ? direktolog_lang() . '/' : '' ) . 'support/' ) ) ?>"><?= dl_t( 'dl_write' ) ?></a>
<?php if ( $dl_email ) : ?>
                    <a class="dl-mail" href="mailto:<?= esc_attr( antispambot( $dl_email ) ) ?>"><?= dl_icon( 'mail', 18 ) ?><?= esc_html( antispambot( $dl_email ) ) ?></a>
<?php endif; ?>
                </div>
            </div>
        </div>
    </section>
<?php endif; ?>

</main>
<?php get_footer(); ?>
