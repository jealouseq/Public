<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

$company = direktolog_option( 'company' );
$reg     = direktolog_option( 'reg_number' );
$tax     = direktolog_option( 'tax_id' );
$address = direktolog_option( 'address' );
$about   = direktolog_option( 'about' );
$email   = direktolog_option( 'email' );
$phone   = direktolog_option( 'phone' );
$hours   = direktolog_option( 'hours' );

$docs = array();
foreach ( array( 'privacy', 'terms', 'cookies' ) as $doc ) {
    $url = direktolog_legal_url( $doc );
    if ( $url ) {
        $docs[ $doc ] = $url;
    }
}

$socials = array();
foreach ( array( 'Instagram' => 'instagram_url', 'Facebook' => 'facebook_url', 'TikTok' => 'tiktok_url', 'YouTube' => 'youtube_url', 'Telegram' => 'telegram_url' ) as $label => $key ) {
    $link = direktolog_option( $key );
    if ( $link ) {
        $socials[ $label ] = $link;
    }
}

/* Extra items added in Директолог settings → Компания → «Дополнительные пункты». */
$extras = array( 'company' => array(), 'contacts' => array(), 'links' => array(), 'social' => array() );
$raw_extras = direktolog_option( 'extras' );
if ( is_array( $raw_extras ) ) {
    foreach ( $raw_extras as $row ) {
        if ( ! is_array( $row ) || empty( $row['col'] ) || ! isset( $extras[ $row['col'] ] ) ) {
            continue;
        }
        $label = isset( $row['label'] ) ? trim( (string) $row['label'] ) : '';
        $value = isset( $row['value'] ) ? trim( (string) $row['value'] ) : '';
        if ( '' === $label && '' === $value ) {
            continue;
        }
        $extras[ $row['col'] ][] = array( 'label' => $label, 'value' => $value );
    }
}
$is_url = function ( $v ) {
    return (bool) preg_match( '#^(https?://|mailto:|tel:)#i', $v );
};

$has_company  = $company || $reg || $tax || $address || $extras['company'];
$has_contacts = $email || $phone || $hours || $extras['contacts'];
$consent_on   = direktolog_consent_needed();
?>
<footer class="site-footer">
    <div class="wrap footer-grid">
        <div class="footer-brand">
            <a class="brand" href="<?= dl_home_url() ?>">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none"><path d="M12 3 5 5.8v5.5c0 4.5 2.9 8.2 7 9.7 4.1-1.5 7-5.2 7-9.7V5.8z" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/><path d="m8.8 12 2.3 2.3 4.2-4.6" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </span>
                <span class="brand-name"><?= dl_o('brand') ?></span>
            </a>
            <?php if ( $about ) : ?><p class="footer-about"><?= esc_html( $about ) ?></p><?php endif; ?>
            <?php if ( $socials || $extras['social'] ) : ?>
            <ul class="footer-social">
                <?php foreach ( $socials as $label => $link ) : ?><li><a href="<?= esc_url( $link ) ?>" target="_blank" rel="noopener nofollow"><?= esc_html( $label ) ?></a></li><?php endforeach; ?>
                <?php foreach ( $extras['social'] as $item ) : if ( ! $is_url( $item['value'] ) ) { continue; } ?><li><a href="<?= esc_url( $item['value'] ) ?>" target="_blank" rel="noopener nofollow"><?= esc_html( '' !== $item['label'] ? $item['label'] : ( wp_parse_url( $item['value'], PHP_URL_HOST ) ? wp_parse_url( $item['value'], PHP_URL_HOST ) : preg_replace( '#^(mailto|tel):#i', '', $item['value'] ) ) ) ?></a></li><?php endforeach; ?>
            </ul>
            <?php endif; ?>
        </div>

        <?php if ( $has_company ) : ?>
        <div class="footer-col">
            <h2 class="footer-title"><?= dl_t('f_company') ?></h2>
            <ul>
                <?php if ( $company ) : ?><li class="strong"><?= esc_html( $company ) ?></li><?php endif; ?>
                <?php if ( $reg ) : ?><li><span><?= dl_t('f_reg') ?></span> <?= esc_html( $reg ) ?></li><?php endif; ?>
                <?php if ( $tax ) : ?><li><span><?= dl_t('f_tax') ?></span> <?= esc_html( $tax ) ?></li><?php endif; ?>
                <?php if ( $address ) : ?><li><?= nl2br( esc_html( $address ) ) ?></li><?php endif; ?>
                <?php foreach ( $extras['company'] as $item ) : ?><li><?php if ( $is_url( $item['value'] ) ) : ?><a href="<?= esc_url( $item['value'] ) ?>"><?= esc_html( '' !== $item['label'] ? $item['label'] : $item['value'] ) ?></a><?php else : ?><?php if ( '' !== $item['label'] ) : ?><span><?= esc_html( $item['label'] ) ?></span> <?php endif; ?><?= esc_html( $item['value'] ) ?><?php endif; ?></li><?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <?php if ( $has_contacts ) : ?>
        <div class="footer-col">
            <h2 class="footer-title"><?= dl_t('f_contacts') ?></h2>
            <ul>
                <?php if ( $email ) : ?><li><a href="mailto:<?= esc_attr( antispambot( $email ) ) ?>"><?= esc_html( antispambot( $email ) ) ?></a></li><?php endif; ?>
                <?php $tel = preg_replace( '/[^0-9+]/', '', (string) $phone ); /* "по запросу" or other text without digits stays plain text, not a dead link */ ?>
                <?php if ( $phone ) : ?><li><?php if ( strlen( ltrim( $tel, '+' ) ) >= 5 ) : ?><a href="tel:<?= esc_attr( $tel ) ?>"><?= esc_html( $phone ) ?></a><?php else : ?><?= esc_html( $phone ) ?><?php endif; ?></li><?php endif; ?>
                <?php if ( $hours ) : ?><li><?= esc_html( $hours ) ?></li><?php endif; ?>
                <?php foreach ( $extras['contacts'] as $item ) : ?><li><?php if ( $is_url( $item['value'] ) ) : ?><a href="<?= esc_url( $item['value'] ) ?>"><?= esc_html( '' !== $item['label'] ? $item['label'] : $item['value'] ) ?></a><?php else : ?><?php if ( '' !== $item['label'] ) : ?><span><?= esc_html( $item['label'] ) ?></span> <?php endif; ?><?= esc_html( $item['value'] ) ?><?php endif; ?></li><?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <?php if ( $docs || $extras['links'] || $consent_on ) : ?>
        <div class="footer-col footer-docs">
            <h2 class="footer-title"><?= dl_t('f_docs') ?></h2>
            <ul>
                <?php foreach ( $docs as $doc => $link ) : ?><li><a href="<?= esc_url( $link ) ?>"><?= dl_t( $doc ) ?></a></li><?php endforeach; ?>
                <?php foreach ( $extras['links'] as $item ) : if ( ! $is_url( $item['value'] ) ) { continue; } ?><li><a href="<?= esc_url( $item['value'] ) ?>"><?= esc_html( '' !== $item['label'] ? $item['label'] : $item['value'] ) ?></a></li><?php endforeach; ?>
                <?php if ( $consent_on ) : ?><li><button type="button" class="footer-link" data-consent-open><?= dl_t('cookie_settings') ?></button></li><?php endif; ?>
            </ul>
        </div>
        <?php endif; ?>
    </div>

    <div class="wrap footer-bottom">
        <?php if ( direktolog_has_text( 'f_trademark' ) ) : ?><p class="footer-tm"><?= dl_t( 'f_trademark' ) ?></p><?php endif; ?>
        <p class="copyright">© <?= esc_html( gmdate( 'Y' ) ) ?> <?= $company ? esc_html( $company ) : dl_o('brand') ?></p>
        <?php if ( ! direktolog_is_ios() && dl_on( 'show_ios_link' ) && direktolog_has_text( 'f_ios' ) ) : ?><a class="footer-ios" href="<?= esc_url( home_url( '/' . direktolog_lang() . '/ios/' ) ) ?>"><span class="ios-live" aria-hidden="true"></span><?= dl_t( 'f_ios' ) ?><?= dl_icon( 'chev', 14 ) ?></a><?php endif; ?>
    </div>
</footer>

<?php if ( $consent_on ) : ?>
<div class="consent" data-consent hidden role="dialog" aria-live="polite" aria-label="<?= dl_t('aria_cookies') ?>">
    <p><?= dl_t('consent') ?><?php if ( isset( $docs['cookies'] ) ) : ?> <a href="<?= esc_url( $docs['cookies'] ) ?>"><?= dl_t('cookies') ?></a><?php endif; ?></p>
    <div class="consent-actions">
        <button type="button" class="btn btn-ghost btn-sm" data-consent-reject><?= dl_t('reject') ?></button>
        <button type="button" class="btn btn-primary btn-sm" data-consent-accept><?= dl_t('accept') ?></button>
    </div>
</div>
<?php endif; ?>

<?php wp_footer(); ?>
</body>
</html>
