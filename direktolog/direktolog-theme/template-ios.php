<?php
/**
 * /ios — "Директолог is coming to iPhone": a phone mockup with the app inside, the launch progress and an e-mail form
 * "tell me when it is released". Public and indexable. Phone carousel after the 21st.dev "Phone Mockups" component
 * (auto-rotating screens, previous / next / pause), the progress after the "Animated Progress Stepper" idea
 * (progress line, travelling dot, pulsing current step, check marks for finished steps).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();

$st      = direktolog_ios_state();
$status  = $st['status'];
$err     = $st['errors'];
$email   = $st['email'];
$privacy = direktolog_legal_url( 'privacy' );
$lang_home = esc_url( home_url( '/' . direktolog_lang() . '/' ) );

$steps_on = dl_on( 'show_ios_steps' );
$step_now = max( 1, min( 4, (int) direktolog_option( 'ios_step' ) ) ); /* 1 = планирование, 2 = разработка, 3 = проверка в App Store, 4 = релиз (Директолог → iPhone) */
$faq      = array();
for ( $i = 1; $i <= 4; $i++ ) {
    if ( dl_on( 'show_iosfaq' . $i ) && direktolog_has_text( 'ios_q' . $i ) && direktolog_has_text( 'ios_a' . $i ) ) {
        $faq[] = $i;
    }
}
$tools = array( 'ban', 'shield', 'chat', 'gauge', 'file' );
?>
<main id="main" class="ios">

    <!-- Hero: coming soon + the phone with the app inside -->
    <section class="hero ios-hero">
        <div class="aurora" aria-hidden="true"><i></i><i></i><i></i></div>
        <div class="hero-grid" aria-hidden="true"></div>
        <div class="wrap ios-hero-in">
            <span class="dl-badge ios-badge-soon" data-reveal style="--i:0"><span class="ios-live" aria-hidden="true"></span><?= dl_t( 'ios_badge' ) ?></span>
            <h1 data-reveal style="--i:1"><?= dl_t( 'ios_h1' ) ?><br><span class="accent"><?= dl_t( 'ios_h1b' ) ?></span></h1>
            <p class="dl-sub ios-sub" data-reveal style="--i:2"><?= dl_t( 'ios_sub' ) ?></p>
<?php if ( dl_on( 'show_ios_form' ) && 'sent' !== $status ) : ?>
            <div class="ios-cta" data-reveal style="--i:3">
                <a class="btn btn-primary btn-lg" href="#notify" data-ios-cta="hero"><?= dl_icon( 'mail', 22 ) ?><span><?= dl_t( 'ios_notify' ) ?></span></a>
            </div>
<?php endif; ?>

            <div class="ios-stage" data-stage data-reveal style="--i:4">
                <div class="ios-orbit" aria-hidden="true">
<?php foreach ( array( 'ban', 'shield', 'chat', 'gauge' ) as $n => $icon ) : ?>
                    <span class="ios-orb ios-orb-<?= (int) $n + 1 ?>"><i><?= dl_icon( $icon, 20 ) ?></i></span>
<?php endforeach; ?>
                </div>
                <span class="chip ios-chip ios-chip-a" aria-hidden="true"><span class="ios-live"></span><?= dl_t( 'ios_chip1' ) ?></span>
                <span class="chip ios-chip ios-chip-b" aria-hidden="true"><?= dl_icon( 'phone', 16 ) ?><?= dl_t( 'ios_chip2' ) ?></span>

                <div class="ios-phone" data-ios-carousel role="group" aria-roledescription="carousel" aria-label="<?= dl_t( 'ios_screens' ) ?>">
                    <span class="ios-btn ios-btn-l1" aria-hidden="true"></span><span class="ios-btn ios-btn-l2" aria-hidden="true"></span><span class="ios-btn ios-btn-r" aria-hidden="true"></span>
                    <div class="ios-screen">
                        <span class="ios-island" aria-hidden="true"></span>
                        <div class="ios-status" aria-hidden="true">
                            <span>9:41</span>
                            <span class="ios-status-r">
                                <svg width="17" height="11" viewBox="0 0 17 11" fill="currentColor"><rect x="0" y="7" width="3" height="4" rx=".8"/><rect x="4.6" y="5" width="3" height="6" rx=".8"/><rect x="9.2" y="2.5" width="3" height="8.5" rx=".8"/><rect x="13.8" y="0" width="3" height="11" rx=".8"/></svg>
                                <svg width="25" height="12" viewBox="0 0 25 12" fill="none"><rect x=".5" y=".5" width="21" height="11" rx="3.2" stroke="currentColor" opacity=".5"/><rect x="2" y="2" width="16" height="8" rx="2" fill="currentColor"/><rect x="23" y="4" width="1.6" height="4" rx=".8" fill="currentColor" opacity=".5"/></svg>
                            </span>
                        </div>
                        <div class="ios-appbar" aria-hidden="true">
                            <span class="brand-mark"><svg viewBox="0 0 24 24" fill="none"><path d="M12 3 5 5.8v5.5c0 4.5 2.9 8.2 7 9.7 4.1-1.5 7-5.2 7-9.7V5.8z" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/><path d="m8.8 12 2.3 2.3 4.2-4.6" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                            <b><?= dl_o( 'brand' ) ?></b>
                        </div>

                        <div class="ios-slides" aria-live="off">
                            <!-- 1: антислив -->
                            <div class="ios-slide is-active" data-slide role="group" aria-roledescription="slide" aria-label="1 / 3 · <?= dl_t( 'f1' ) ?>">
                                <div class="ios-canvas ios-app"><?= dl_ap_leak_card() ?><div class="ios-done"><?= dl_icon( 'check', 16 ) ?>Площадка заблокирована</div></div>
                                <span class="ios-tag"><?= dl_icon( 'ban', 14 ) ?><?= dl_t( 'f1' ) ?></span>
                            </div>
                            <!-- 2: сводка -->
                            <div class="ios-slide" data-slide role="group" aria-roledescription="slide" aria-label="2 / 3 · <?= dl_t( 'f3' ) ?>">
                                <div class="ios-canvas ios-app"><?php dl_mock_card( 'f3' ); ?></div>
                                <span class="ios-tag"><?= dl_icon( 'chat', 14 ) ?><?= dl_t( 'f3' ) ?></span>
                            </div>
                            <!-- 3: темп расхода -->
                            <div class="ios-slide" data-slide role="group" aria-roledescription="slide" aria-label="3 / 3 · <?= dl_t( 'f4' ) ?>">
                                <div class="ios-canvas ios-app"><?php dl_mock_card( 'f4' ); ?></div>
                                <span class="ios-tag"><?= dl_icon( 'gauge', 14 ) ?><?= dl_t( 'f4' ) ?></span>
                            </div>
                        </div>

                        <div class="ios-tools" aria-hidden="true">
<?php foreach ( $tools as $n => $icon ) : ?>
                            <span<?= 0 === $n ? ' class="is-on"' : '' ?>><?= dl_icon( $icon, 18 ) ?></span>
<?php endforeach; ?>
                        </div>
                        <span class="ios-home" aria-hidden="true"></span>
                    </div>
                </div>

                <div class="ios-ctrl" data-ios-ctrl>
                    <button type="button" class="ios-ctrl-btn" data-ios-prev aria-label="<?= dl_t( 'ios_prev' ) ?>"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg></button>
                    <span class="ios-dots" aria-hidden="true"><i class="is-active"></i><i></i><i></i></span>
                    <button type="button" class="ios-ctrl-btn" data-ios-pause data-label-pause="<?= dl_t( 'ios_pause' ) ?>" data-label-play="<?= dl_t( 'ios_play' ) ?>" aria-label="<?= dl_t( 'ios_pause' ) ?>"><svg class="i-pause" width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="6" y="5" width="4" height="14" rx="1.2"/><rect x="14" y="5" width="4" height="14" rx="1.2"/></svg><svg class="i-play" width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5.5v13a1 1 0 0 0 1.5.86l10.5-6.5a1 1 0 0 0 0-1.72L9.5 4.64A1 1 0 0 0 8 5.5z"/></svg></button>
                    <button type="button" class="ios-ctrl-btn" data-ios-next aria-label="<?= dl_t( 'ios_next' ) ?>"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg></button>
                </div>
            </div>
        </div>
    </section>

    <!-- What to expect -->
    <section class="section" id="what">
        <div class="wrap wrap-mid">
            <h2 class="section-title" data-reveal><?= dl_t( 'ios_what_title' ) ?></h2>
            <div class="dl-why ios-what">
<?php foreach ( array( 1 => 'sparkle', 2 => 'bell', 3 => 'phone' ) as $n => $icon ) : ?>
                <article class="card dl-reason" data-spot data-reveal style="--i:<?= (int) $n - 1 ?>">
                    <span class="ico"><?= dl_icon( $icon ) ?></span>
                    <h3><?= dl_t( 'ios_w' . $n . '_t' ) ?></h3>
                    <p><?= dl_t( 'ios_w' . $n ) ?></p>
                </article>
<?php endforeach; ?>
            </div>
        </div>
    </section>

<?php if ( $steps_on ) : ?>
    <!-- Launch progress -->
    <section class="section" id="progress">
        <div class="wrap wrap-mid">
            <h2 class="section-title" data-reveal><?= dl_t( 'ios_steps_title' ) ?></h2>
            <ol class="ios-steps" data-ios-steps style="--n:4;--now:<?= (int) $step_now ?>">
                <li class="ios-track" aria-hidden="true"><span class="ios-fill"></span><span class="ios-dot"></span></li>
<?php for ( $n = 1; $n <= 4; $n++ ) :
    $state = $n < $step_now ? 'is-done' : ( $n === $step_now ? 'is-now' : 'is-next' );
    $label = $n < $step_now ? 'ios_s_done' : ( $n === $step_now ? 'ios_s_now' : 'ios_s_next' ); ?>
                <li class="ios-step <?= $state ?>"<?= $n === $step_now ? ' aria-current="step"' : '' ?> style="--k:<?= (int) $n ?>">
                    <span class="ios-num" aria-hidden="true"><b><?= (int) $n ?></b><?= dl_icon( 'check', 16 ) ?></span>
                    <h3><?= dl_t( 'ios_s' . $n . '_t' ) ?></h3>
                    <p><?= dl_t( 'ios_s' . $n ) ?></p>
                    <em><?= dl_t( $label ) ?></em>
                </li>
<?php endfor; ?>
            </ol>
        </div>
    </section>
<?php endif; ?>

<?php if ( dl_on( 'show_ios_form' ) ) : ?>
    <!-- Notify me -->
    <section class="section ios-end" id="notify">
        <div class="wrap">
            <div class="sp-card ios-card" data-reveal>
                <div class="aurora" aria-hidden="true"><i></i><i></i><i></i></div>
                <div class="sp-side ios-copy">
                    <h2><?= dl_t( 'ios_form_title' ) ?></h2>
                    <p><?= dl_t( 'ios_form_sub' ) ?></p>
                    <p class="ios-note"><?= dl_icon( 'shield', 16 ) ?><span><?= dl_t( 'ios_note' ) ?></span></p>
                </div>
                <div class="sp-main">
<?php if ( 'sent' === $status ) : ?>
                    <div class="sp-done" role="status" data-ios-done>
                        <span class="ico"><?= dl_icon( 'check', 26 ) ?></span>
                        <h3><?= dl_t( 'ios_ok_t' ) ?></h3>
                        <p><?= dl_t( 'ios_ok' ) ?></p>
                    </div>
<?php else : ?>
                    <form class="sp-form ios-form" method="post" action="<?= dl_lang_url( direktolog_lang() ) ?>#notify" data-ios-form data-support-form>
<?php if ( in_array( $status, array( 'invalid', 'fail', 'rate', 'expired' ), true ) ) :
    $alerts = array( 'invalid' => 'ios_err', 'fail' => 'ios_err_fail', 'rate' => 'sp_err_rate', 'expired' => 'ios_err_expired' ); ?>
                        <p class="sp-alert" role="alert" tabindex="-1"><?= dl_icon( 'shield', 18 ) ?><span><?= dl_t( $alerts[ $status ] ) ?></span></p>
<?php endif; ?>
                        <?= wp_nonce_field( 'direktolog_ios', 'direktolog_ios_nonce', true, false ) ?>
                        <div class="sp-hp" aria-hidden="true"><label>Leave this field empty<input type="text" name="dlhp_ios" value="" tabindex="-1" autocomplete="off"></label></div>

                        <label class="sp-field<?= isset( $err['email'] ) ? ' has-error' : '' ?>" for="ios_email"><span class="sp-label"><?= dl_t( 'ios_l_email' ) ?> <b>*</b></span>
                            <input id="ios_email" name="ios_email" type="email" maxlength="120" required autocomplete="email" inputmode="email"<?= isset( $err['email'] ) ? ' aria-invalid="true"' : '' ?> placeholder="name@example.com" value="<?= esc_attr( $email ) ?>">
                            <?php if ( isset( $err['email'] ) ) : ?><span class="sp-msg" role="alert"><?= dl_t( 'sp_err_email' ) ?></span><?php endif; ?>
                        </label>

                        <label class="sp-consent<?= isset( $err['consent'] ) ? ' has-error' : '' ?>" for="ios_consent">
                            <input id="ios_consent" name="ios_consent" type="checkbox" value="1" required<?= ! empty( $st['consent'] ) ? ' checked' : '' ?>>
                            <span><?= dl_t( 'ios_consent' ) ?><?php if ( $privacy ) : ?> <a href="<?= esc_url( $privacy ) ?>" target="_blank" rel="noopener"><?= dl_t( 'privacy' ) ?></a><?php endif; ?>
                            <?php if ( isset( $err['consent'] ) ) : ?><span class="sp-msg" role="alert"><?= dl_t( 'sp_err_consent' ) ?></span><?php endif; ?></span>
                        </label>

                        <button type="submit" class="btn btn-primary btn-lg sp-submit"><?= dl_icon( 'mail', 22 ) ?><span><?= dl_t( 'ios_submit' ) ?></span></button>
                    </form>
<?php endif; ?>
                </div>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php if ( dl_on( 'show_ios_faq' ) && $faq ) : ?>
    <!-- Questions -->
    <section class="section" id="faq">
        <div class="wrap wrap-narrow">
            <h2 class="section-title" data-reveal><?= dl_t( 'faq_title' ) ?></h2>
            <div class="faq" data-accordion>
<?php foreach ( $faq as $i ) : ?>
                <div class="acc-item">
                    <h3 class="acc-h"><button type="button" class="acc-btn" id="ios-h<?= (int) $i ?>" aria-controls="ios-p<?= (int) $i ?>" aria-expanded="false"><span><?= dl_t( 'ios_q' . $i ) ?></span><?= dl_icon( 'chev', 16 ) ?></button></h3>
                    <div class="acc-panel" id="ios-p<?= (int) $i ?>" role="region" aria-labelledby="ios-h<?= (int) $i ?>"><div class="acc-inner"><p><?= dl_t( 'ios_a' . $i ) ?></p></div></div>
                </div>
<?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

    <!-- Android users -->
    <section class="section dl-end">
        <div class="wrap wrap-narrow">
            <div class="dl-support ios-android" data-reveal>
                <span class="ico"><?= dl_icon( 'phone' ) ?></span>
                <h2><?= dl_t( 'ios_android_t' ) ?></h2>
                <p><?= dl_t( 'ios_android' ) ?></p>
                <a class="btn btn-ghost btn-lg" href="<?= $lang_home ?>"><span><?= dl_t( 'ios_android_btn' ) ?></span></a>
            </div>
        </div>
    </section>

</main>
<?php get_footer(); ?>
