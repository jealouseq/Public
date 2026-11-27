<?php
/**
 * Лендинг. Одна цель: чтобы человек скачал приложение.
 * Блоки: первый экран (телефон с приложением), строка возможностей, «кабинет и Директолог», 9 возможностей
 * (у каждой кнопка скачивания), вопросы, финальный блок.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();

/* Девять возможностей: иконка для плашки, чипа и карточки. */
$dl_icons = array( 1 => 'ban', 2 => 'shield', 3 => 'chat', 4 => 'gauge', 5 => 'pulse', 6 => 'wallet', 7 => 'minus', 8 => 'sparkle', 9 => 'file' );
$dl_delay = array( 1 => 0, 2 => 2.2, 3 => 4.1, 4 => 1.3, 5 => 5.2, 6 => 3.3, 7 => 0.8, 8 => 4.8, 9 => 2.9 );
?>
<main id="main">

    <!-- Первый экран -->
    <section class="hero" id="top">
        <div class="aurora" aria-hidden="true"><i></i><i></i><i></i></div>
        <div class="hero-grid" aria-hidden="true"></div>
        <div class="wrap hero-in">
<?php if ( direktolog_has_text( 'h_badge' ) ) : ?>
            <p class="h-badge" data-reveal style="--i:0"><?= dl_icon( 'target', 16 ) ?><span><?= dl_t('h_badge') ?></span></p>
<?php endif; ?>
            <h1 data-reveal style="--i:0"><?= dl_t('h1') ?><br><span class="accent"><?= dl_t('h1b') ?></span></h1>
<?php if ( direktolog_has_text( 'h_sub' ) ) : ?>
            <p class="h-sub" data-reveal style="--i:1"><?= dl_t('h_sub') ?></p>
<?php endif; ?>

            <div class="cta-block" data-reveal style="--i:2">
                <?= dl_cta( 'hero', 'btn-primary btn-xl', 'data-hero-cta' ) ?>
                <ul class="trust">
                    <li><?= dl_icon( 'lock', 16 ) ?><span><?= dl_t('trust1') ?></span></li>
                    <li><?= dl_icon( 'hand', 16 ) ?><span><?= dl_t('trust2') ?></span></li>
                    <li><?= dl_icon( 'phone', 16 ) ?><span><?= dl_t('trust3') ?></span></li>
                </ul>
            </div>

            <div class="stage" data-stage data-reveal style="--i:3" aria-hidden="true">
                <span class="float float-l notif"><i class="brand-mark"><?= dl_icon( 'shield', 16 ) ?></i><span><b><?= dl_o('brand') ?></b><small><?= dl_t('n1_t') ?></small></span></span>
                <span class="float float-r notif"><i class="brand-mark"><?= dl_icon( 'shield', 16 ) ?></i><span><b><?= dl_o('brand') ?></b><small><?= dl_t('n2_t') ?></small></span></span>

                <div class="phone">
                    <span class="phone-notch"></span>
                    <div class="phone-screen">
                        <?php dl_mock_phone_screen(); ?>
                    </div>
                </div>

                <?php if ( dl_on( 'show_f4' ) ) : ?><span class="chip chip-a"><?= dl_icon('check', 16) ?><?= dl_t('chip4') ?></span><?php endif; ?>
                <?php if ( dl_on( 'show_f2' ) ) : ?><span class="chip chip-b"><?= dl_icon('check', 16) ?><?= dl_t('chip2') ?></span><?php endif; ?>
                <?php if ( dl_on( 'show_f3' ) ) : ?><span class="chip chip-c"><?= dl_icon('check', 16) ?><?= dl_t('chip3') ?></span><?php endif; ?>
                <?php if ( dl_on( 'show_f1' ) ) : ?><span class="chip chip-d"><?= dl_icon('check', 16) ?><?= dl_t('chip1') ?></span><?php endif; ?>
            </div>
        </div>
    </section>

<?php if ( dl_on( 'show_sec_pills' ) ) : ?>
    <!-- Все возможности одной строкой -->
    <div class="ticker" role="region" aria-label="<?= dl_t('f_title') ?>">
        <div class="ticker-track">
<?php foreach ( array( 0 => '', 1 => ' ticker-dup' ) as $dl_dup => $dl_cls ) : ?>
            <ul class="ticker-cloud<?= $dl_cls ?>"<?= $dl_dup ? ' aria-hidden="true"' : '' ?>>
<?php foreach ( $dl_icons as $dl_n => $dl_ic ) : if ( dl_on( 'show_f' . $dl_n ) ) : ?>
                <li style="--d:<?= esc_attr( $dl_delay[ $dl_n ] ) ?>"><span class="tk-ic"><?= dl_icon( $dl_ic, 18 ) ?></span><?= dl_t( 'f' . $dl_n ) ?></li>
<?php endif; endforeach; ?>
            </ul>
<?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>
<?php if ( direktolog_has_text( 'demo_note' ) ) : ?>
    <p class="demo-note"><?= dl_t('demo_note') ?></p>
<?php endif; ?>

<?php if ( dl_on( 'show_sec_compare' ) ) : ?>
    <!-- Кабинет и Директолог -->
    <section class="section" id="compare">
        <div class="wrap">
            <h2 class="section-title" data-reveal><?= dl_t('compare_title') ?></h2>
<?php if ( direktolog_has_text( 'compare_sub' ) ) : ?>
            <p class="section-sub" data-reveal><?= dl_t('compare_sub') ?></p>
<?php endif; ?>
            <div class="compare" data-compare data-reveal style="--i:1">
                <div class="cmp-layer"><?php dl_mock_cabinet(); ?></div>
                <div class="cmp-layer compare-after"><?php dl_mock_digest(); ?></div>
                <span class="compare-tag compare-tag-l"><?= dl_t('before') ?></span>
                <span class="compare-tag compare-tag-r"><?= dl_t('after') ?></span>
                <span class="compare-line" aria-hidden="true">
                    <span class="compare-knob"><svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M2 8h12M5 4 1 8l4 4M11 4l4 4-4 4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                </span>
                <input class="compare-range" type="range" min="0" max="100" value="50" aria-label="<?= dl_t('compare_title') ?>">
            </div>
        </div>
    </section>
<?php endif; ?>

<?php if ( dl_on( 'show_sec_features' ) ) : ?>
    <!-- Возможности, блок 1: четыре главных, у каждой «экран» и кнопка -->
    <section class="section" id="features">
        <div class="wrap">
            <h2 class="section-title" data-reveal><?= dl_t('f_title') ?></h2>

            <div class="big-grid">
<?php foreach ( array( 1, 2, 3, 4 ) as $dl_n ) : if ( dl_on( 'show_f' . $dl_n ) ) : ?>
                <article class="card card-big" data-spot data-reveal style="--i:<?= (int) ( $dl_n - 1 ) % 2 ?>">
                    <div class="vis" aria-hidden="true"><?php dl_mock_card( 'f' . $dl_n ); ?></div>
                    <div class="card-body">
                        <span class="ico"><?= dl_icon( $dl_icons[ $dl_n ] ) ?></span>
                        <h3><?= dl_t( 'f' . $dl_n ) ?></h3>
                        <p><?= dl_t( 'f' . $dl_n . '_t' ) ?></p>
                        <?= dl_cta( 'feature-' . $dl_n, 'btn-ghost btn-sm' ) ?>
                    </div>
                </article>
<?php endif; endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php if ( dl_on( 'show_sec_more' ) ) : ?>
    <!-- Возможности, блок 2: ещё пять -->
    <section class="section" id="more">
        <div class="wrap">
            <h2 class="section-title" data-reveal><?= dl_t('more_title') ?></h2>

            <div class="mini-grid">
<?php foreach ( array( 5, 6, 7, 8, 9 ) as $dl_n ) : if ( dl_on( 'show_f' . $dl_n ) ) : ?>
                <article class="card card-mini" data-spot data-reveal style="--i:<?= (int) ( $dl_n - 5 ) % 3 ?>">
                    <div class="vis" aria-hidden="true"><?php dl_mock_card( 'f' . $dl_n ); ?></div>
                    <div class="card-body">
                        <h3><?= dl_t( 'f' . $dl_n ) ?></h3>
                        <p><?= dl_t( 'f' . $dl_n . '_t' ) ?></p>
                        <?= dl_cta( 'feature-' . $dl_n, 'btn-ghost btn-sm' ) ?>
                    </div>
                </article>
<?php endif; endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>
<?php if ( dl_on( 'show_sec_faq' ) && dl_faq_items() ) : ?>
    <!-- Вопросы -->
    <section class="section" id="faq">
        <div class="wrap wrap-narrow">
            <h2 class="section-title" data-reveal><?= dl_t('faq_title') ?></h2>
            <div class="faq" data-accordion>
<?php foreach ( dl_faq_items() as $i ) : ?>
                <div class="acc-item">
                    <h3 class="acc-h"><button type="button" class="acc-btn" id="faq-h<?= (int) $i ?>" aria-controls="faq-p<?= (int) $i ?>" aria-expanded="false"><span><?= dl_t( 'q' . $i ) ?></span><?= dl_icon('chev', 16) ?></button></h3>
                    <div class="acc-panel" id="faq-p<?= (int) $i ?>" role="region" aria-labelledby="faq-h<?= (int) $i ?>"><div class="acc-inner"><p><?= dl_t( 'a' . $i ) ?></p></div></div>
                </div>
<?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

    <!-- Финальный блок: наклонная «стена» уведомлений, колонки движутся в разные стороны -->
    <section class="section final" data-final>
        <div class="wrap">
            <div class="final-card final-wall" data-reveal>
                <div class="wall" aria-hidden="true">
<?php foreach ( array( 1 => 0, 2 => 3, 3 => 5, 4 => 1, 5 => 6 ) as $dl_col => $dl_off ) : ?>
                    <div class="wall-col wc-<?= (int) $dl_col ?>"><div class="wall-track">
                        <?= dl_wall_group( $dl_off ) ?>
                        <?= str_replace( 'class="wall-group"', 'class="wall-group" aria-hidden="true"', dl_wall_group( $dl_off ) ) ?>
                    </div></div>
<?php endforeach; ?>
                </div>

                <div class="final-copy">
                    <h2><?= dl_t('final_title') ?></h2>
                    <p><?= dl_t('final_text') ?></p>
                    <?= dl_cta( 'final', 'btn-primary btn-xl' ) ?>
                </div>
            </div>
        </div>
    </section>
</main>

<!-- Нижняя кнопка на телефоне (появляется, когда главная кнопка ушла за экран) -->
<div class="dock" data-dock aria-hidden="true">
    <?= dl_cta( 'dock', 'btn-primary btn-lg', 'tabindex="-1"' ) ?>
</div>
<?php get_footer(); ?>
