<?php
/**
 * /download — a quiet guide page: how to install the app on a phone and why it is worth it.
 * It is not linked from anywhere (no menu, no sitemap, noindex) and has no download buttons on purpose:
 * people reach it by typing the address or through a redirect / ad link.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();

/* Три шага установки: нумерованный вертикальный список с соединительной линией (образец 21st.dev: Vertical Titled Stepper). */
$dl_why = array( 1 => 'layers', 2 => 'bell', 3 => 'hand', 4 => 'shield' );

$dl_faq = array();
for ( $i = 1; $i <= 5; $i++ ) {
    if ( dl_on( 'show_dlfaq' . $i ) && direktolog_has_text( 'dl_q' . $i ) && direktolog_has_text( 'dl_a' . $i ) ) {
        $dl_faq[] = $i;
    }
}
$dl_email = direktolog_option( 'email' );
?>
<main id="main" class="dl">

    <!-- Intro -->
    <section class="hero dl-hero">
        <div class="wrap dl-hero-in">
            <div class="dl-intro">
                <p class="h-badge" data-reveal style="--i:0"><span class="eb-dot" aria-hidden="true"></span><?= dl_t( 'dl_badge' ) ?></p>
                <h1 data-reveal style="--i:1"><?= dl_t( 'dl_h1' ) ?><br><span class="accent"><?= dl_t( 'dl_h1b' ) ?></span></h1>
                <p class="dl-sub" data-reveal style="--i:2"><?= dl_t( 'dl_sub' ) ?></p>
            </div>
        </div>
    </section>

<?php if ( dl_on( 'show_dl_steps' ) ) : ?>
    <!-- How to install -->
    <section class="section" id="steps">
        <div class="wrap dl-split">
            <div class="dl-steps-col">
                <h2 class="section-title" data-reveal><?= dl_t( 'dl_steps_title' ) ?></h2>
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
            <div class="hero-visual" data-reveal style="--i:2">
                <div class="stage" data-stage aria-hidden="true">
                    <div class="phone">
                        <span class="phone-notch"></span>
                        <div class="phone-screen">
                            <?php dl_mock_phone_screen(); ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php if ( dl_on( 'show_dl_why' ) ) : ?>
    <!-- Why install -->
    <section class="section" id="why">
        <div class="wrap wrap-mid">
            <h2 class="section-title" data-reveal><?= dl_t( 'dl_why_title' ) ?></h2>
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
    <!-- Troubleshooting -->
    <section class="section" id="help">
        <div class="wrap wrap-narrow">
            <h2 class="section-title" data-reveal><?= dl_t( 'dl_help_title' ) ?></h2>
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

<?php if ( $dl_email && dl_on( 'show_dl_support' ) ) : ?>
    <!-- Support: a mail link only, nothing to download here -->
    <section class="section dl-end">
        <div class="wrap wrap-narrow">
            <div class="dl-support" data-reveal>
                <span class="ico"><?= dl_icon( 'lifebuoy', 20 ) ?></span>
                <h2><?= dl_t( 'dl_support_t' ) ?></h2>
                <p><?= dl_t( 'dl_support' ) ?></p>
                <a class="dl-mail" href="mailto:<?= esc_attr( antispambot( $dl_email ) ) ?>"><?= dl_icon( 'mail', 18 ) ?><?= esc_html( antispambot( $dl_email ) ) ?></a>
            </div>
        </div>
    </section>
<?php endif; ?>

</main>
<?php get_footer(); ?>
