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

_prime_post_caches( array_filter( array_map( 'intval', array( direktolog_option( 'page_privacy' ), direktolog_option( 'page_terms' ), direktolog_option( 'page_cookies' ), direktolog_option( 'page_consent' ) ) ) ), false, false ); /* четыре документа одним запросом */
$docs = array();
foreach ( array( 'privacy', 'terms', 'cookies', 'consent' ) as $doc ) {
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
                <span class="brand-mark" aria-hidden="true"><?= dl_mark( 34 ) // phpcs:ignore ?></span>
                <span class="brand-name"><?= dl_o('brand') ?></span>
            </a>
            <?php if ( $about ) : ?><p class="footer-about"><?= esc_html( $about ) ?></p><?php elseif ( direktolog_has_text( 'f_about' ) ) : ?><p class="footer-about"><?= dl_t( 'f_about' ) ?></p><?php endif; ?>
            <?php if ( $socials || $extras['social'] ) : ?>
            <ul class="footer-social">
                <?php foreach ( $socials as $label => $link ) : ?><li><a href="<?= esc_url( $link ) ?>" target="_blank" rel="noopener nofollow"><?= esc_html( $label ) ?></a></li><?php endforeach; ?>
                <?php foreach ( $extras['social'] as $item ) : if ( ! $is_url( $item['value'] ) ) { continue; } ?><li><a href="<?= esc_url( $item['value'] ) ?>" target="_blank" rel="noopener nofollow"><?= esc_html( '' !== $item['label'] ? $item['label'] : ( wp_parse_url( $item['value'], PHP_URL_HOST ) ? wp_parse_url( $item['value'], PHP_URL_HOST ) : preg_replace( '#^(mailto|tel):#i', '', $item['value'] ) ) ) ?></a></li><?php endforeach; ?>
            </ul>
            <?php endif; ?>
        </div>

        <?php
        /* Колонка «Приложение»: разделы главной и страница iPhone (на скрытых страницах её нет: там не продаём). */
        $app_links = array();
        if ( ! direktolog_hidden_page() ) {
            if ( direktolog_section_on( 'business' ) && direktolog_has_text( 'nav_biz' ) ) { $app_links[] = array( dl_anchor( 'business' ), dl_t( 'nav_biz' ) ); }
            if ( direktolog_section_on( 'features' ) ) { $app_links[] = array( dl_anchor( 'features' ), dl_t( 'nav_features' ) ); } elseif ( direktolog_section_on( 'more' ) ) { $app_links[] = array( dl_anchor( 'more' ), dl_t( 'nav_features' ) ); }
            if ( dl_on( 'show_sec_faq' ) && dl_faq_items() ) { $app_links[] = array( dl_anchor( 'faq' ), dl_t( 'nav_faq' ) ); }
            if ( ! direktolog_is_ios() && dl_on( 'show_ios_link' ) && direktolog_has_text( 'f_ios' ) ) { $app_links[] = array( esc_url( home_url( '/' . direktolog_lang() . '/ios/' ) ), dl_t( 'f_ios' ) ); }
            $app_links = direktolog_nav_items( 'footer', $app_links ); /* меню «Подвал» из админки, если назначено */
        }
        ?>
        <?php if ( $app_links ) : ?>
        <div class="footer-col footer-app">
            <h2 class="footer-title"><?= dl_t( 'f_app' ) ?></h2>
            <ul>
                <?php foreach ( $app_links as $al ) : ?><li><a href="<?= $al[0] // phpcs:ignore ?>"><?= $al[1] // phpcs:ignore ?></a></li><?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <?php if ( $has_company ) : ?>
        <div class="footer-col footer-company">
            <h2 class="footer-title"><?= dl_t('f_company') ?></h2>
            <ul>
                <?php if ( $company ) : ?><li class="strong"><?= esc_html( $company ) ?></li><?php endif; ?>
                <?php
                /* Если владелец уже написал «ОГРН …» или «ИНН …» в самом поле, подпись не повторяем, а берём из поля: обе строки выглядят одинаково */
                $dl_req = function ( $value, $re, $label ) {
                    if ( preg_match( $re, $value, $m ) && '' !== trim( $m[2] ) ) {
                        $label = function_exists( 'mb_strtoupper' ) ? mb_strtoupper( $m[1] ) : $m[1];
                        $value = trim( $m[2] );
                    }
                    return '<li><span>' . esc_html( $label ) . '</span> ' . esc_html( $value ) . '</li>';
                };
                if ( $reg ) {
                    /* 15 цифр — номер предпринимателя, как в документах */
                    echo $dl_req( $reg, '/^\s*(ОГРНИП|ОГРН)[\s:№]*(.*)$/iu', preg_match( '/^\d{15}$/', preg_replace( '/[\s-]+/', '', $reg ) ) ? 'ОГРНИП' : direktolog_copy_value( 'f_reg' ) ); // phpcs:ignore
                }
                if ( $tax ) {
                    echo $dl_req( $tax, '/^\s*(ИНН)[\s:№]*(.*)$/iu', direktolog_copy_value( 'f_tax' ) ); // phpcs:ignore
                }
                ?>
                <?php if ( $address ) : ?><li><?= nl2br( esc_html( $address ) ) ?></li><?php endif; ?>
                <?php foreach ( $extras['company'] as $item ) : ?><li><?php if ( $is_url( $item['value'] ) ) : ?><a href="<?= esc_url( $item['value'] ) ?>"><?= esc_html( '' !== $item['label'] ? $item['label'] : $item['value'] ) ?></a><?php else : ?><?php if ( '' !== $item['label'] ) : ?><span><?= esc_html( $item['label'] ) ?></span> <?php endif; ?><?= esc_html( $item['value'] ) ?><?php endif; ?></li><?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <?php if ( $has_contacts ) : ?>
        <div class="footer-col footer-contacts">
            <h2 class="footer-title"><?= dl_t('f_contacts') ?></h2>
            <ul>
                <?php if ( $email ) : $dl_at = strrpos( $email, '@' ); /* перенос только перед «@»: в узкой колонке на телефоне адрес рвался посередине имени */ ?><li><a href="mailto:<?= esc_attr( antispambot( $email ) ) ?>"><?= false === $dl_at ? esc_html( antispambot( $email ) ) : esc_html( antispambot( substr( $email, 0, $dl_at ) ) ) . '<wbr>' . esc_html( antispambot( substr( $email, $dl_at ) ) ) ?></a></li><?php endif; ?>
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
                <?php foreach ( $docs as $doc => $link ) : ?><li><a href="<?= esc_url( $link ) ?>"><?= dl_t( 'consent' === $doc ? 'doc_consent' : $doc ) ?></a></li><?php endforeach; ?>
                <?php foreach ( $extras['links'] as $item ) : if ( ! $is_url( $item['value'] ) ) { continue; } ?><li><a href="<?= esc_url( $item['value'] ) ?>"><?= esc_html( '' !== $item['label'] ? $item['label'] : $item['value'] ) ?></a></li><?php endforeach; ?>
                <?php if ( $consent_on ) : ?><li><button type="button" class="footer-link" data-consent-open><?= dl_t('cookie_settings') ?></button></li><?php endif; ?>
            </ul>
        </div>
        <?php endif; ?>
    </div>

    <div class="wrap footer-bottom">
        <?php if ( direktolog_has_text( 'f_trademark' ) ) : ?><p class="footer-tm"><?= dl_t( 'f_trademark' ) ?></p><?php endif; ?>
        <p class="copyright">© <?= esc_html( wp_date( 'Y' ) ) ?> <?= $company ? esc_html( $company ) : dl_o('brand') ?></p>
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
