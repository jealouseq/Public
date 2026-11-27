<?php
/**
 * /download — a quiet guide page: how to install the app on a phone and why it is worth it.
 * It is not linked from anywhere (no menu, no sitemap, noindex) and has no download buttons on purpose:
 * people reach it by typing the address or through a redirect / ad link.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();

/* Three pinned note cards joined by a dashed line (after the 21st.dev "How It Works" component). */
$dl_steps = array(
    1 => array( 'icon' => 'shield', 'rgb' => '47,139,255', 'rot' => '-2.2deg', 'dy' => '0px' ),
    2 => array( 'icon' => 'phone',  'rgb' => '34,201,255', 'rot' => '1.8deg',  'dy' => '34px' ),
    3 => array( 'icon' => 'target', 'rgb' => '61,227,168', 'rot' => '-1.4deg', 'dy' => '10px' ),
);
$dl_why = array( 1 => 'sparkle', 2 => 'bell', 3 => 'hand', 4 => 'shield' );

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
        <div class="aurora" aria-hidden="true"><i></i><i></i><i></i></div>
        <div class="hero-grid" aria-hidden="true"></div>
        <div class="wrap dl-hero-in">
            <div class="dl-intro">
                <span class="dl-badge" data-reveal style="--i:0"><?= dl_icon( 'shield', 16 ) ?><?= dl_t( 'dl_badge' ) ?></span>
                <h1 data-reveal style="--i:1"><?= dl_t( 'dl_h1' ) ?><br><span class="accent"><?= dl_t( 'dl_h1b' ) ?></span></h1>
                <p class="dl-sub" data-reveal style="--i:2"><?= dl_t( 'dl_sub' ) ?></p>
            </div>

            <div class="stage dl-stage" data-stage data-reveal style="--i:3" aria-hidden="true">
                <div class="phone">
                    <span class="phone-notch"></span>
                    <div class="phone-screen">
                        <?php dl_mock_phone_screen(); ?>
                    </div>
                </div>
                <?php if ( direktolog_has_text( 'dl_chip1' ) ) : ?><span class="chip chip-a"><?= dl_icon( 'check', 16 ) ?><?= dl_t( 'dl_chip1' ) ?></span><?php endif; ?>
                <?php if ( direktolog_has_text( 'dl_chip2' ) ) : ?><span class="chip chip-b"><?= dl_icon( 'check', 16 ) ?><?= dl_t( 'dl_chip2' ) ?></span><?php endif; ?>
            </div>
        </div>
    </section>

<?php if ( dl_on( 'show_dl_steps' ) ) : ?>
    <!-- How to install -->
    <section class="section" id="steps">
        <div class="wrap">
            <h2 class="section-title" data-reveal><?= dl_t( 'dl_steps_title' ) ?></h2>
            <div class="dl-board">
                <svg class="dl-wire" viewBox="0 0 1000 100" preserveAspectRatio="none" aria-hidden="true"><path d="M162 25 C 300 25, 360 59, 500 59 S 700 35, 838 35"/></svg>
            <ol class="dl-steps">
<?php foreach ( $dl_steps as $n => $step ) : ?>
                <li class="card dl-step" data-spot data-reveal style="--i:<?= (int) $n - 1 ?>;--c:<?= esc_attr( $step['rgb'] ) ?>;--rot:<?= esc_attr( $step['rot'] ) ?>;--dy:<?= esc_attr( $step['dy'] ) ?>">
                    <span class="dl-pin" aria-hidden="true"></span>
                    <span class="dl-num" aria-hidden="true">0<?= (int) $n ?></span>
                    <span class="ico"><?= dl_icon( $step['icon'] ) ?></span>
                    <h3><?= dl_t( 'dl_s' . $n . '_t' ) ?></h3>
                    <p><?= dl_t( 'dl_s' . $n ) ?></p>
                </li>
<?php endforeach; ?>
            </ol>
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
                <article class="card dl-reason" data-spot data-reveal style="--i:<?= (int) ( $n - 1 ) % 2 ?>">
                    <span class="ico"><?= dl_icon( $icon ) ?></span>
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
                    <h3 class="acc-h"><button type="button" class="acc-btn" id="dl-h<?= (int) $i ?>" aria-controls="dl-p<?= (int) $i ?>" aria-expanded="false"><span><?= dl_t( 'dl_q' . $i ) ?></span><?= dl_icon( 'chev', 16 ) ?></button></h3>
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
                <span class="ico"><?= dl_icon( 'lifebuoy' ) ?></span>
                <h2><?= dl_t( 'dl_support_t' ) ?></h2>
                <p><?= dl_t( 'dl_support' ) ?></p>
                <a class="dl-mail" href="mailto:<?= esc_attr( antispambot( $dl_email ) ) ?>"><?= dl_icon( 'mail', 18 ) ?><?= esc_html( antispambot( $dl_email ) ) ?></a>
            </div>
        </div>
    </section>
<?php endif; ?>

</main>
<?php get_footer(); ?>
