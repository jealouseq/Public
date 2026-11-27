<?php
/**
 * /support — help for people whose app does not work: quick fixes, common cases and a contact form.
 * Not linked from anywhere, noindex, no download buttons.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();

$sp_state  = direktolog_support_state();
$sp_status = $sp_state['status'];
$sp_err    = $sp_state['errors'];
$sp_val    = wp_parse_args( $sp_state['values'], array( 'name' => '', 'email' => '', 'phone' => '', 'device' => '', 'android' => '', 'type' => '', 'desc' => '', 'consent' => '' ) );
$sp_mail   = direktolog_option( 'support_email' ) ? direktolog_option( 'support_email' ) : direktolog_option( 'email' );
$sp_fixes = array( 1 => 'phone', 2 => 'bolt', 3 => 'bell', 4 => 'gauge', 5 => 'download', 6 => 'shield' );
$sp_faq    = array();
for ( $i = 1; $i <= 5; $i++ ) {
    if ( dl_on( 'show_spfaq' . $i ) && direktolog_has_text( 'sp_q' . $i ) && direktolog_has_text( 'sp_a' . $i ) ) {
        $sp_faq[] = $i;
    }
}
$sp_privacy = direktolog_legal_url( 'privacy' );

/* Small helpers keep the form markup readable. */
$sp_cls  = function ( $field ) use ( $sp_err ) { return isset( $sp_err[ $field ] ) ? ' has-error' : ''; };
$sp_inv  = function ( $field ) use ( $sp_err ) { return isset( $sp_err[ $field ] ) ? ' aria-invalid="true"' : ''; };
$sp_msg  = function ( $field, $key ) use ( $sp_err ) { return isset( $sp_err[ $field ] ) ? '<span class="sp-msg" role="alert">' . dl_t( $key ) . '</span>' : ''; };
?>
<main id="main" class="sp">

    <!-- Intro -->
    <section class="hero sp-hero">
        <div class="aurora" aria-hidden="true"><i></i><i></i><i></i></div>
        <div class="hero-grid" aria-hidden="true"></div>
        <div class="wrap sp-hero-in">
            <span class="dl-badge" data-reveal style="--i:0"><?= dl_icon( 'lifebuoy', 16 ) ?><?= dl_t( 'sp_badge' ) ?></span>
            <h1 data-reveal style="--i:1"><?= dl_t( 'sp_h1' ) ?><br><span class="accent"><?= dl_t( 'sp_h1b' ) ?></span></h1>
            <p class="dl-sub sp-sub" data-reveal style="--i:2"><?= dl_t( 'sp_sub' ) ?></p>
            <div class="sp-links" data-reveal style="--i:3">
                <?php if ( dl_on( 'show_sp_fix' ) ) : ?><a class="sp-pill" href="#fix"><?= dl_icon( 'bolt', 18 ) ?><?= dl_t( 'sp_link1' ) ?></a><?php endif; ?>
                <a class="sp-pill sp-pill-hot" href="#form"><?= dl_icon( 'mail', 18 ) ?><?= dl_t( 'sp_link2' ) ?></a>
            </div>
        </div>
    </section>

<?php if ( dl_on( 'show_sp_fix' ) ) : ?>
    <!-- Quick fixes -->
    <section class="section" id="fix">
        <div class="wrap">
            <h2 class="section-title" data-reveal><?= dl_t( 'sp_fix_title' ) ?></h2>
            <ol class="sp-fixes">
<?php foreach ( $sp_fixes as $n => $icon ) : ?>
                <li class="card sp-fix" data-spot data-reveal style="--i:<?= (int) ( ( $n - 1 ) % 3 ) ?>">
                    <span class="dl-num" aria-hidden="true"><?= (int) $n ?></span>
                    <span class="ico"><?= dl_icon( $icon ) ?></span>
                    <h3><?= dl_t( 'sp_f' . $n . '_t' ) ?></h3>
                    <p><?= dl_t( 'sp_f' . $n ) ?></p>
                </li>
<?php endforeach; ?>
            </ol>
        </div>
    </section>
<?php endif; ?>

<?php if ( dl_on( 'show_sp_help' ) && $sp_faq ) : ?>
    <!-- Common cases -->
    <section class="section" id="help">
        <div class="wrap wrap-narrow">
            <h2 class="section-title" data-reveal><?= dl_t( 'sp_help_title' ) ?></h2>
            <div class="faq" data-accordion>
<?php foreach ( $sp_faq as $i ) : ?>
                <div class="acc-item">
                    <h3 class="acc-h"><button type="button" class="acc-btn" id="sp-h<?= (int) $i ?>" aria-controls="sp-p<?= (int) $i ?>" aria-expanded="false"><span><?= dl_t( 'sp_q' . $i ) ?></span><?= dl_icon( 'chev', 16 ) ?></button></h3>
                    <div class="acc-panel" id="sp-p<?= (int) $i ?>" role="region" aria-labelledby="sp-h<?= (int) $i ?>"><div class="acc-inner"><p><?= dl_t( 'sp_a' . $i ) ?></p></div></div>
                </div>
<?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

    <!-- Contact form -->
    <section class="section sp-end" id="form">
        <div class="wrap">
            <div class="sp-card" data-reveal>
                <div class="aurora" aria-hidden="true"><i></i><i></i><i></i></div>

                <div class="sp-side">
                    <h2><?= dl_t( 'sp_form_title' ) ?></h2>
                    <p><?= dl_t( 'sp_form_sub' ) ?></p>
                    <ol class="sp-steps" aria-label="<?= dl_t( 'sp_side_t' ) ?>">
                        <li><span><?= dl_icon( 'mail', 18 ) ?></span><?= dl_t( 'sp_side_1' ) ?></li>
                        <li><span><?= dl_icon( 'check', 18 ) ?></span><?= dl_t( 'sp_side_2' ) ?></li>
                        <li><span><?= dl_icon( 'lifebuoy', 18 ) ?></span><?= dl_t( 'sp_side_3' ) ?></li>
                    </ol>
                    <?php if ( $sp_mail ) : ?>
                    <p class="sp-direct"><?= dl_t( 'sp_direct' ) ?><br><a href="mailto:<?= esc_attr( antispambot( $sp_mail ) ) ?>"><?= esc_html( antispambot( $sp_mail ) ) ?></a></p>
                    <?php endif; ?>
                </div>

                <div class="sp-main">
<?php if ( 'sent' === $sp_status ) : ?>
                    <div class="sp-done" role="status">
                        <span class="ico"><?= dl_icon( 'check', 26 ) ?></span>
                        <h3><?= dl_t( 'sp_ok_t' ) ?></h3>
                        <p><?= dl_t( 'sp_ok' ) ?></p>
                    </div>
<?php else : ?>
                    <form class="sp-form" method="post" action="<?= dl_lang_url( direktolog_lang() ) ?>#form" data-support-form>
<?php if ( in_array( $sp_status, array( 'invalid', 'fail', 'rate', 'expired' ), true ) ) : ?>
                        <p class="sp-alert" role="alert" tabindex="-1"><?= dl_icon( 'shield', 18 ) ?><span><?php
                            $alert_keys = array( 'invalid' => 'sp_err', 'fail' => 'sp_err_fail', 'rate' => 'sp_err_rate', 'expired' => 'sp_err_expired' );
                            echo dl_t( $alert_keys[ $sp_status ] );
                        ?></span></p>
<?php endif; ?>
                        <?= wp_nonce_field( 'direktolog_support', 'direktolog_support_nonce', true, false ) ?>
                        <div class="sp-hp" aria-hidden="true"><label>Leave this field empty<input type="text" name="dlhp_sp" value="" tabindex="-1" autocomplete="off"></label></div>

                        <div class="sp-row">
                            <label class="sp-field" for="sp_name"><span class="sp-label"><?= dl_t( 'sp_l_name' ) ?></span>
                                <input id="sp_name" name="sp_name" type="text" maxlength="80" autocomplete="name" placeholder="<?= dl_t( 'sp_p_name' ) ?>" value="<?= esc_attr( $sp_val['name'] ) ?>">
                            </label>
                            <label class="sp-field" for="sp_phone"><span class="sp-label"><?= dl_t( 'sp_l_phone' ) ?></span>
                                <input id="sp_phone" name="sp_phone" type="tel" maxlength="30" autocomplete="tel" inputmode="tel" placeholder="+" value="<?= esc_attr( $sp_val['phone'] ) ?>">
                            </label>
                        </div>

                        <label class="sp-field<?= $sp_cls( 'email' ) ?>" for="sp_email"><span class="sp-label"><?= dl_t( 'sp_l_email' ) ?> <b>*</b></span>
                            <input id="sp_email" name="sp_email" type="email" maxlength="120" required autocomplete="email" inputmode="email"<?= $sp_inv( 'email' ) ?> placeholder="name@example.com" value="<?= esc_attr( $sp_val['email'] ) ?>">
                            <?= $sp_msg( 'email', 'sp_err_email' ) ?>
                        </label>

                        <div class="sp-row">
                            <label class="sp-field<?= $sp_cls( 'device' ) ?>" for="sp_device"><span class="sp-label"><?= dl_t( 'sp_l_device' ) ?> <b>*</b></span>
                                <input id="sp_device" name="sp_device" type="text" maxlength="80" required<?= $sp_inv( 'device' ) ?> placeholder="<?= dl_t( 'sp_p_device' ) ?>" value="<?= esc_attr( $sp_val['device'] ) ?>" data-fill="device">
                                <?= $sp_msg( 'device', 'sp_err_req' ) ?>
                            </label>
                            <label class="sp-field" for="sp_android"><span class="sp-label"><?= dl_t( 'sp_l_android' ) ?></span>
                                <input id="sp_android" name="sp_android" type="text" maxlength="30" placeholder="<?= dl_t( 'sp_p_android' ) ?>" value="<?= esc_attr( $sp_val['android'] ) ?>" data-fill="android">
                            </label>
                        </div>

                        <label class="sp-field<?= $sp_cls( 'type' ) ?>" for="sp_type"><span class="sp-label"><?= dl_t( 'sp_l_type' ) ?> <b>*</b></span>
                            <select id="sp_type" name="sp_type" required<?= $sp_inv( 'type' ) ?>>
                                <option value=""><?= dl_t( 'sp_choose' ) ?></option>
<?php foreach ( direktolog_support_types() as $type ) : ?>
                                <option value="<?= esc_attr( $type ) ?>"<?= selected( $sp_val['type'], $type, false ) ?>><?= dl_t( 'sp_t_' . $type ) ?></option>
<?php endforeach; ?>
                            </select>
                            <?= $sp_msg( 'type', 'sp_err_req' ) ?>
                        </label>

                        <label class="sp-field<?= $sp_cls( 'desc' ) ?>" for="sp_desc"><span class="sp-label"><?= dl_t( 'sp_l_desc' ) ?> <b>*</b></span>
                            <textarea id="sp_desc" name="sp_desc" rows="6" minlength="10" maxlength="3000" required<?= $sp_inv( 'desc' ) ?> placeholder="<?= dl_t( 'sp_p_desc' ) ?>"><?= esc_textarea( $sp_val['desc'] ) ?></textarea>
                            <?= $sp_msg( 'desc', 'sp_err_desc' ) ?>
                        </label>

                        <label class="sp-consent<?= $sp_cls( 'consent' ) ?>" for="sp_consent">
                            <input id="sp_consent" name="sp_consent" type="checkbox" value="1" required<?= $sp_val['consent'] ? ' checked' : '' ?>>
                            <span><?= dl_t( 'sp_consent' ) ?><?php if ( $sp_privacy ) : ?> <a href="<?= esc_url( $sp_privacy ) ?>" target="_blank" rel="noopener"><?= dl_t( 'privacy' ) ?></a><?php endif; ?>
                            <?= $sp_msg( 'consent', 'sp_err_consent' ) ?></span>
                        </label>

                        <button type="submit" class="btn btn-primary btn-lg sp-submit"><?= dl_icon( 'mail', 22 ) ?><span><?= dl_t( 'sp_submit' ) ?></span></button>
                        <p class="sp-note"><?= dl_t( 'sp_note' ) ?></p>
                    </form>
<?php endif; ?>
                </div>
            </div>
        </div>
    </section>

</main>
<?php get_footer(); ?>
