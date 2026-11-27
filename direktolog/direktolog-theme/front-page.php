<?php
/**
 * Лендинг. Одна цель: чтобы человек скачал приложение.
 * Блоки: первый экран (текст и телефон с приложением), «кабинет и Директолог», 4 главные возможности (строки «текст + экран»),
 * 8 дополнительных (сетка), вопросы, финальный блок.
 * Компоненты по образцу 21st.dev: Hero with Dashboard Mockup, Alternating Rows, Bento Grid Features, Ghost Accordion.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();

/* Иконка каждой возможности (метка в строке, значок в карточке). */
$dl_icons = array( 1 => 'ban', 2 => 'shield', 3 => 'trend', 4 => 'chart', 5 => 'gauge', 6 => 'pulse', 7 => 'wallet', 8 => 'minus', 9 => 'sliders', 10 => 'history', 11 => 'users', 12 => 'file' );
?>
<main id="main">

    <!-- Первый экран -->
    <section class="hero" id="top">
        <div class="wrap hero-in">
            <div class="hero-copy">
<?php if ( direktolog_has_text( 'h_badge' ) ) : ?>
                <p class="h-badge" data-reveal style="--i:0"><span class="eb-dot" aria-hidden="true"></span><?= dl_t('h_badge') ?></p>
<?php endif; ?>
                <h1 data-reveal style="--i:0"><?= dl_t('h1') ?><br><span class="accent"><?= dl_t('h1b') ?></span></h1>
<?php if ( direktolog_has_text( 'h_sub' ) ) : ?>
                <p class="h-sub" data-reveal style="--i:1"><?= dl_t('h_sub') ?></p>
<?php endif; ?>

                <div class="cta-block" data-reveal style="--i:2">
                    <?= dl_cta( 'hero', 'btn-primary btn-xl', 'data-hero-cta' ) ?>
                    <ul class="trust">
                        <li><?= dl_icon( 'check', 16 ) ?><span><?= dl_t('trust1') ?></span></li>
                        <li><?= dl_icon( 'check', 16 ) ?><span><?= dl_t('trust2') ?></span></li>
                    </ul>
                </div>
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
<?php if ( direktolog_has_text( 'demo_note' ) ) : ?>
                <p class="demo-note"><?= dl_t('demo_note') ?></p>
<?php endif; ?>
            </div>
        </div>
    </section>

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
    <!-- Возможности, блок 1: четыре главные — строки «текст и экран» -->
    <section class="section" id="features">
        <div class="wrap">
            <h2 class="section-title" data-reveal><?= dl_t('f_title') ?></h2>

            <div class="rows">
<?php foreach ( array( 1, 2, 3, 4 ) as $dl_n ) : if ( dl_on( 'show_f' . $dl_n ) ) : ?>
                <article class="row" data-reveal>
                    <div class="row-copy">
                        <p class="row-label"><span class="row-ic"><?= dl_icon( $dl_icons[ $dl_n ], 14 ) ?></span><span><?= dl_t( 'f' . $dl_n . '_c' ) ?></span></p>
                        <h3><?= dl_t( 'f' . $dl_n ) ?></h3>
                        <p><?= dl_t( 'f' . $dl_n . '_t' ) ?></p>
                    </div>
                    <div class="row-vis" aria-hidden="true"><div class="panel"><?php dl_mock_card( 'f' . $dl_n ); ?></div></div>
                </article>
<?php endif; endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php if ( dl_on( 'show_sec_more' ) ) : ?>
    <!-- Возможности, блок 2: ещё восемь — сетка карточек -->
    <section class="section" id="more">
        <div class="wrap">
            <h2 class="section-title" data-reveal><?= dl_t('more_title') ?></h2>

            <div class="tiles">
<?php foreach ( array( 5, 6, 7, 8, 9, 10, 11, 12 ) as $dl_n ) : if ( dl_on( 'show_f' . $dl_n ) ) : ?>
                <article class="tile" data-reveal style="--i:<?= (int) ( $dl_n - 5 ) % 4 ?>">
                    <div class="tile-vis" aria-hidden="true"><?php dl_mock_card( 'f' . $dl_n ); ?></div>
                    <div class="tile-body">
                        <h3><?= dl_t( 'f' . $dl_n ) ?></h3>
                        <p><?= dl_t( 'f' . $dl_n . '_t' ) ?></p>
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
                    <h3 class="acc-h"><button type="button" class="acc-btn" id="faq-h<?= (int) $i ?>" aria-controls="faq-p<?= (int) $i ?>" aria-expanded="false"><span><?= dl_t( 'q' . $i ) ?></span><i class="acc-pm" aria-hidden="true"></i></button></h3>
                    <div class="acc-panel" id="faq-p<?= (int) $i ?>" role="region" aria-labelledby="faq-h<?= (int) $i ?>"><div class="acc-inner"><p><?= dl_t( 'a' . $i ) ?></p></div></div>
                </div>
<?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

    <!-- Финальный блок -->
    <section class="section final" data-final>
        <div class="wrap">
            <div class="final-card" data-reveal>
                <div class="final-copy">
                    <h2><?= dl_t('final_title') ?></h2>
                    <p><?= dl_t('final_text') ?></p>
                </div>
                <div class="final-act">
                    <?= dl_cta( 'final', 'btn-light btn-xl' ) ?>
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
