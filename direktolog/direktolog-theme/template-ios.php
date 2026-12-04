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

$steps_on = dl_on( 'show_ios_steps' );
$step_now = max( 1, min( 4, (int) direktolog_option( 'ios_step' ) ) ); /* 1 = планирование, 2 = разработка, 3 = проверка в App Store, 4 = релиз (Директолог → iPhone) */
$faq      = array();
for ( $i = 1; $i <= 4; $i++ ) {
    if ( dl_on( 'show_iosfaq' . $i ) && direktolog_has_text( 'ios_q' . $i ) && direktolog_has_text( 'ios_a' . $i ) ) {
        $faq[] = $i;
    }
}
?>
<main id="main" class="ios">

    <?php /* Hero: coming soon + the phone with the app inside */ ?>
    <section class="hero ios-hero">
        <div class="hero-bg" aria-hidden="true"></div>
        <div class="wrap ios-hero-in">
            <div class="hero-copy ios-copy-main">
                <h1 data-reveal style="--i:1"><?= dl_t( 'ios_h1' ) ?> <span class="accent"><?= dl_t( 'ios_h1b' ) ?></span></h1>
                <?php if ( direktolog_has_text( 'ios_sub' ) ) : ?><p class="dl-sub ios-sub" data-reveal style="--i:2"><?= dl_t( 'ios_sub' ) ?></p><?php endif; ?>
<?php if ( dl_on( 'show_ios_form' ) && 'sent' !== $status ) : ?>
                <div class="ios-cta" data-reveal style="--i:3">
                    <a class="btn btn-primary btn-xl" href="#notify"><span><?= dl_t( 'ios_notify' ) ?></span></a>
                </div>
<?php endif; ?>
            </div>

            <div class="ios-stage" data-stage data-reveal style="--i:3">
<?php
    /* Телефон с тремя экранами приложения (те же, что в истории на главной). */
    $ios_inner = dl_ap_status() . '<div class="ap-body ios-slides" aria-live="off">';
    foreach ( array( 'f1', 'f2', 'f3' ) as $ios_i => $ios_key ) {
        $ios_label  = ( $ios_i + 1 ) . ' / 3 · ' . dl_t_raw( $ios_key );
        $ios_inner .= '<div class="ios-slide sc-slide' . ( 0 === $ios_i ? ' is-active is-live' : '' ) . '" data-slide role="group" aria-roledescription="слайд" aria-label="' . esc_attr( $ios_label ) . '"><div aria-hidden="true">' . dl_screen( $ios_key ) . '</div></div>'; /* экран — рисунок: его смысл в подписи слайда */
    }
    $ios_inner .= '</div>' . dl_ap_nav( 0 );
    echo dl_phone( $ios_inner, 'ios-phone', ' data-ios-carousel role="group" aria-roledescription="карусель" aria-label="' . esc_attr( dl_t_raw( 'ios_screens' ) ) . '"' ); // phpcs:ignore
?>

                <div class="ios-ctrl" data-ios-ctrl>
                    <button type="button" class="ios-ctrl-btn" data-ios-prev aria-label="<?= dl_t( 'ios_prev' ) ?>"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg></button>
                    <span class="ios-dots" aria-hidden="true"><i class="is-active"></i><i></i><i></i></span>
                    <button type="button" class="ios-ctrl-btn" data-ios-pause data-label-pause="<?= dl_t( 'ios_pause' ) ?>" data-label-play="<?= dl_t( 'ios_play' ) ?>" aria-label="<?= dl_t( 'ios_pause' ) ?>"><svg class="i-pause" width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="6" y="5" width="4" height="14" rx="1.2"/><rect x="14" y="5" width="4" height="14" rx="1.2"/></svg><svg class="i-play" width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5.5v13a1 1 0 0 0 1.5.86l10.5-6.5a1 1 0 0 0 0-1.72L9.5 4.64A1 1 0 0 0 8 5.5z"/></svg></button>
                    <button type="button" class="ios-ctrl-btn" data-ios-next aria-label="<?= dl_t( 'ios_next' ) ?>"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg></button>
                </div>
            </div>
        </div>
    </section>

    <?php /* What to expect */ ?>
    <section class="section" id="what">
        <div class="wrap wrap-mid">
            <h2 class="section-title" data-reveal><?= dl_title( 'ios_what_title' ) ?></h2>
            <div class="dl-why ios-what">
<?php foreach ( array( 1 => 'check', 2 => 'bell', 3 => 'phone' ) as $n => $icon ) : ?>
                <article class="dl-reason" data-reveal style="--i:<?= (int) $n - 1 ?>">
                    <span class="ico"><?= dl_icon( $icon, 20 ) ?></span>
                    <h3><?= dl_t( 'ios_w' . $n . '_t' ) ?></h3>
                    <p><?= dl_t( 'ios_w' . $n ) ?></p>
                </article>
<?php endforeach; ?>
            </div>
        </div>
    </section>

<?php if ( $steps_on ) : ?>
    <?php /* Launch progress */ ?>
    <section class="section" id="progress">
        <div class="wrap wrap-mid">
            <h2 class="section-title" data-reveal><?= dl_title( 'ios_steps_title' ) ?></h2>
            <ol class="ios-steps" data-ios-steps style="--n:4;--now:<?= (int) $step_now ?>">
                <li class="ios-track" aria-hidden="true"><span class="ios-fill"></span><span class="ios-dot"></span></li>
<?php for ( $n = 1; $n <= 4; $n++ ) :
    $state = $n < $step_now ? 'is-done' : ( $n === $step_now ? 'is-now' : 'is-next' );
    $label = $n < $step_now ? 'ios_s_done' : ( $n === $step_now ? 'ios_s_now' : 'ios_s_next' ); ?>
                <li class="ios-step <?= $state ?>"<?= $n === $step_now ? ' aria-current="step"' : '' ?> style="--k:<?= (int) $n ?>">
                    <span class="ios-num" aria-hidden="true"><b><?= (int) $n ?></b><?= dl_icon( 'check', 16 ) ?></span>
                    <h3><?= dl_t( 'ios_s' . $n . '_t' ) ?></h3>
                    <p><?= dl_t( 'ios_s' . $n ) ?></p>
                    <?php if ( direktolog_has_text( $label ) ) : ?><em><?= dl_t( $label ) ?></em><?php endif; ?>
                </li>
<?php endfor; ?>
            </ol>
        </div>
    </section>
<?php endif; ?>

<?php if ( dl_on( 'show_ios_form' ) ) : ?>
    <?php /* Notify me */ ?>
    <section class="section ios-end" id="notify">
        <div class="wrap">
            <div class="sp-card ios-card" data-reveal>
                <div class="sp-side ios-copy">
                    <h2><?= dl_t( 'ios_form_title' ) ?></h2>
                    <p><?= dl_t( 'ios_form_sub' ) ?></p>
                    <?= dl_person_art( 'wait', 'sp-art', '260px' ) // phpcs:ignore ?>
                </div>
                <div class="sp-main">
<?php if ( 'sent' === $status ) : ?>
                    <div class="sp-done" role="status" tabindex="-1" data-ios-done>
                        <span class="ico"><?= dl_icon( 'check', 22 ) ?></span>
                        <h3><?= dl_t( 'ios_ok_t' ) ?></h3>
                        <p><?= dl_t( 'ios_ok' ) ?></p>
                    </div>
<?php else : ?>
                    <form class="sp-form ios-form" method="post" action="<?= dl_lang_url( direktolog_lang() ) ?>#notify" data-support-form>
<?php if ( in_array( $status, array( 'invalid', 'fail', 'rate', 'expired' ), true ) ) :
    $alerts = array( 'invalid' => 'ios_err', 'fail' => 'ios_err_fail', 'rate' => 'ios_err_rate', 'expired' => 'ios_err_expired' ); ?>
                        <p class="sp-alert" role="alert" tabindex="-1"><?= dl_icon( 'alert', 18 ) ?><span><?= dl_t( $alerts[ $status ] ) ?></span></p>
<?php endif; ?>
                        <?= wp_nonce_field( 'direktolog_ios', 'direktolog_ios_nonce', true, false ) ?>
                        <div class="sp-hp" aria-hidden="true"><label>Оставьте это поле пустым<input type="text" name="dlhp_ios" value="" tabindex="-1" autocomplete="off"></label></div>

                        <label class="sp-field<?= isset( $err['email'] ) ? ' has-error' : '' ?>" for="ios_email"><span class="sp-label"><?= dl_t( 'ios_l_email' ) ?> <b>*</b></span>
                            <input id="ios_email" name="ios_email" type="email" maxlength="120" required autocomplete="email" inputmode="email"<?= isset( $err['email'] ) ? ' aria-invalid="true" aria-describedby="ios_email-err"' : '' ?> placeholder="name@example.com" value="<?= esc_attr( $email ) ?>">
                            <?php if ( isset( $err['email'] ) ) : ?><span class="sp-msg" id="ios_email-err" role="alert"><?= dl_t( 'sp_err_email' ) ?></span><?php endif; ?>
                        </label>

                        <label class="sp-consent<?= isset( $err['consent'] ) ? ' has-error' : '' ?>" for="ios_consent">
                            <input id="ios_consent" name="ios_consent" type="checkbox" value="1" required<?= ! empty( $st['consent'] ) ? ' checked' : '' ?><?= isset( $err['consent'] ) ? ' aria-invalid="true" aria-describedby="ios_consent-err"' : '' ?>>
                            <span><?= dl_t( 'ios_consent' ) ?><?php $dl_cdoc = direktolog_legal_url( 'consent' ); if ( $dl_cdoc || $privacy ) : ?><span class="sp-consent-links"><?php if ( $dl_cdoc ) : ?><a href="<?= esc_url( $dl_cdoc ) ?>" target="_blank" rel="noopener"><?= dl_t( 'consent_doc' ) ?></a><?php endif; ?><?php if ( $privacy ) : ?><a href="<?= esc_url( $privacy ) ?>" target="_blank" rel="noopener"><?= dl_t( 'privacy' ) ?></a><?php endif; ?></span><?php endif; ?>
                            <?php if ( isset( $err['consent'] ) ) : ?><span class="sp-msg" id="ios_consent-err" role="alert"><?= dl_t( 'sp_err_consent' ) ?></span><?php endif; ?></span>
                        </label>

                        <button type="submit" class="btn btn-primary btn-lg sp-submit"><span><?= dl_t( 'ios_submit' ) ?></span></button>
                    </form>
<?php endif; ?>
                </div>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php if ( dl_on( 'show_ios_faq' ) && $faq ) : ?>
    <?php /* Questions */ ?>
    <section class="section" id="faq">
        <div class="wrap wrap-narrow">
            <h2 class="section-title" data-reveal><?= dl_title( 'faq_title' ) ?></h2>
            <div class="faq" data-accordion>
<?php foreach ( $faq as $i ) : ?>
                <div class="acc-item">
                    <h3 class="acc-h"><button type="button" class="acc-btn" id="ios-h<?= (int) $i ?>" aria-controls="ios-p<?= (int) $i ?>" aria-expanded="false"><span><?= dl_t( 'ios_q' . $i ) ?></span><i class="acc-pm" aria-hidden="true"></i></button></h3>
                    <div class="acc-panel" id="ios-p<?= (int) $i ?>" role="region" aria-labelledby="ios-h<?= (int) $i ?>"><div class="acc-inner"><p><?= dl_t( 'ios_a' . $i ) ?></p></div></div>
                </div>
<?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

    <?php /* Android users */ ?>
    <section class="section dl-end">
        <div class="wrap wrap-narrow">
            <div class="dl-support ios-android" data-reveal>
                <span class="ico"><?= dl_icon( 'phone', 20 ) ?></span>
                <h2><?= dl_t( 'ios_android_t' ) ?></h2>
                <p><?= dl_t( 'ios_android' ) ?></p>
                <?= dl_cta( 'ios-android', 'btn-primary btn-md', '', 'ios_android_btn' ) ?>
<?php if ( direktolog_has_text( 'ios_android_ios' ) ) : /* на самом iPhone кнопка вела бы на эту же страницу: вместо неё подсказка (initIosLinks) */ ?>
                <p class="ios-android-hint" data-ios-hint hidden><?= dl_t( 'ios_android_ios' ) ?></p>
<?php endif; ?>
            </div>
        </div>
    </section>

</main>
<?php get_footer(); ?>
