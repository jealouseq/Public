<?php
/**
 * Лендинг. Одна цель: чтобы человек скачал приложение.
 * Блоки: первый экран (текст и телефон с приложением), «кабинет и Директолог», история возможностей
 * (закреплённый телефон, четыре шага), 6 дополнительных возможностей, «для кого», «попробуйте на примере», вопросы, финальный блок.
 * Компоненты по образцам 21st.dev: Hero with Dashboard Mockup, Sticky Content Wrapper, Bento Grid Features, Notification Stack,
 * Number Ticker, Marquee, Background Pattern (прожектор за курсором), Ghost Accordion.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
?>
<main id="main">

    <!-- Первый экран -->
    <section class="hero" id="top" data-hero>
        <div class="hero-bg" aria-hidden="true"></div>
        <div class="wrap hero-in">
            <div class="hero-copy">
                <h1 data-reveal style="--i:0"><span class="hl"><span><?= dl_t('h1') ?></span></span><br><span class="hl accent"><span><?= dl_t('h1b') ?></span></span></h1>
<?php if ( direktolog_has_text( 'h_sub' ) ) : ?>
                <p class="h-sub" data-reveal style="--i:1"><?= dl_t('h_sub') ?></p>
<?php endif; ?>

                <div class="cta-block" data-reveal style="--i:2">
                    <?= dl_cta( 'hero', 'btn-primary btn-xl', 'data-hero-cta' ) ?>
                </div>
            </div>
        </div>
        <div class="wrap hero-stage-wrap" data-reveal style="--i:3">
            <?= dl_stage( true ) // phpcs:ignore ?>
        </div>
    </section>

<?php if ( dl_on( 'show_sec_compare' ) ) : ?>
    <!-- Кабинет и Директолог: слева перегруженный кабинет, справа экран блокировки с уведомлениями приложения -->
    <section class="section" id="compare">
        <div class="wrap">
            <h2 class="section-title" data-reveal data-split><?= dl_title( 'compare_title' ) ?></h2>
            <div class="cmp-wrap" data-reveal style="--i:1">
                <div class="cmp-tabs" role="group" aria-label="<?= dl_t('compare_title') ?>" data-cmp-tabs>
                    <button type="button" class="cmp-tab" data-pos="100"><?= dl_icon( 'layers', 16 ) ?><span><?= dl_t('before') ?></span></button>
                    <button type="button" class="cmp-tab" data-pos="0"><?= dl_icon( 'shield', 16 ) ?><span><?= dl_t('after') ?></span></button>
                </div>
                <div class="compare" data-compare>
                    <div class="cmp-layer cmp-before"><?php dl_mock_cabinet(); ?></div>
                    <div class="cmp-layer compare-after"><?php dl_mock_lockphone(); ?></div>
                    <span class="compare-line" aria-hidden="true">
                        <span class="compare-knob"><svg width="18" height="18" viewBox="0 0 16 16" fill="none"><path d="M2 8h12M5 4 1 8l4 4M11 4l4 4-4 4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                    </span>
                    <input class="compare-range" type="range" min="0" max="100" value="50" aria-label="<?= dl_t('compare_title') ?>">
                </div>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php if ( dl_on( 'show_sec_features' ) ) :
    $dl_sc = array();
    foreach ( array( 1, 2, 3, 4 ) as $dl_n ) {
        if ( dl_on( 'show_f' . $dl_n ) ) {
            $dl_sc[] = $dl_n;
        }
    }
    if ( $dl_sc ) :
        $dl_keys = array();
        foreach ( $dl_sc as $dl_n ) {
            $dl_keys[] = 'f' . $dl_n;
        }
?>
    <!-- Возможности: закреплённая сцена. Пока листаешь, меняются текст слева и экран в телефоне справа (образец: Sticky Content Wrapper) -->
    <section class="section story-sec" id="features" data-story style="--n:<?= (int) count( $dl_sc ) ?>">
        <div class="wrap">
            <h2 class="section-title" data-reveal data-split><?= dl_title( 'f_title' ) ?></h2>
        </div>
        <div class="story" data-story-track>
            <div class="story-stage">
                <div class="story-bg" aria-hidden="true"><i class="st-ring r1"></i><i class="st-ring r2"></i></div>
                <div class="wrap story-in">
                    <div class="story-copy">
                        <div class="st-segs" role="group" aria-label="<?= dl_t('f_title') ?>">
<?php foreach ( $dl_sc as $dl_i => $dl_n ) : ?>
                            <button type="button" class="st-seg" data-i="<?= (int) $dl_i ?>" aria-label="<?= esc_attr( ( $dl_i + 1 ) . '. ' . dl_t_raw( 'f' . $dl_n ) ) ?>"><i></i></button>
<?php endforeach; ?>
                        </div>
                        <div class="st-slides">
<?php foreach ( $dl_sc as $dl_i => $dl_n ) : ?>
                            <article class="st-slide<?= 0 === $dl_i ? ' is-active' : '' ?>" data-i="<?= (int) $dl_i ?>">
                                <span class="story-n" aria-hidden="true"><?= sprintf( '%02d', $dl_i + 1 ) ?></span>
                                <h3><?= dl_t( 'f' . $dl_n ) ?></h3>
                                <p><?= dl_t( 'f' . $dl_n . '_t' ) ?></p>
                                <?= dl_cta( 'feature-' . $dl_n, 'btn-primary btn-lg st-cta' ) ?>
                            </article>
<?php endforeach; ?>
                        </div>
                    </div>
                    <div class="story-vis">
                        <?= dl_story_phone( $dl_keys ) // phpcs:ignore ?>
                    </div>
                </div>
            </div>
        </div>
    </section>
<?php endif; endif; ?>

<?php if ( dl_on( 'show_sec_more' ) ) : ?>
    <!-- Ещё шесть возможностей — сетка карточек -->
    <section class="section" id="more">
        <div class="wrap">
            <h2 class="section-title" data-reveal data-split><?= dl_title( 'more_title' ) ?></h2>

            <div class="tiles">
<?php foreach ( range( 5, 10 ) as $dl_n ) : if ( dl_on( 'show_f' . $dl_n ) ) : ?>
                <article class="tile" data-reveal style="--i:<?= (int) ( $dl_n - 5 ) % 3 ?>">
                    <div class="tile-vis" aria-hidden="true"><?php dl_mock_card( 'f' . $dl_n ); ?></div>
                    <div class="tile-body">
                        <h3><?= dl_t( 'f' . $dl_n ) ?></h3>
                        <p><?= dl_t( 'f' . $dl_n . '_t' ) ?></p>
                    </div>
                </article>
<?php endif; endforeach; ?>
            </div>
            <div class="sec-cta" data-reveal><?= dl_cta( 'more', 'btn-primary btn-lg' ) ?></div>
        </div>
    </section>
<?php endif; ?>
<?php if ( dl_on( 'show_sec_audience' ) ) :
    $dl_aud = array();
    foreach ( array( 1, 2, 3 ) as $dl_n ) {
        if ( direktolog_has_text( 'aud' . $dl_n . '_t' ) ) {
            $dl_aud[] = $dl_n;
        }
    }
    if ( $dl_aud ) : ?>
    <!-- Для кого приложение: три карточки с фотографиями -->
    <section class="section" id="audience">
        <div class="wrap">
            <h2 class="section-title" data-reveal data-split><?= dl_title( 'aud_title' ) ?></h2>
            <div class="aud-grid">
<?php foreach ( $dl_aud as $dl_i => $dl_n ) : ?>
                <article class="aud" data-reveal style="--i:<?= (int) $dl_i ?>">
                    <img src="<?= dl_photo( 'aud-' . $dl_n . '.jpg' ) ?>" alt="" width="640" height="853" loading="lazy" decoding="async">
                    <div class="aud-body">
                        <h3><?= dl_t( 'aud' . $dl_n . '_t' ) ?></h3>
                        <p><?= dl_t( 'aud' . $dl_n ) ?></p>
                    </div>
                </article>
<?php endforeach; ?>
            </div>
            <div class="sec-cta" data-reveal><?= dl_cta( 'audience', 'btn-primary btn-lg' ) ?></div>
        </div>
    </section>
<?php endif; endif; ?>

<?php if ( dl_on( 'show_sec_demo' ) ) : ?>
    <!-- Попробуйте на примере: рабочие кнопки в телефоне (образец: Notification Stack) -->
    <section class="section demo" id="demo" data-demo>
        <div class="wrap demo-in">
            <div class="demo-copy">
                <h2 class="section-title" data-reveal data-split><?= dl_title( 'demo_title' ) ?></h2>
                <div class="dm-meter" data-reveal style="--i:1" data-text-leak="<?= esc_attr( dl_t_raw( 'demo_leak' ) ) ?>" data-text-stopped="<?= esc_attr( dl_t_raw( 'demo_stopped' ) ) ?>">
                    <p class="dm-label"><span class="dm-dot" aria-hidden="true"></span><span data-dm-state><?= dl_t('demo_leak') ?></span></p>
                    <p class="dm-num"><b data-dm-leak>1&nbsp;612</b><span>&nbsp;₽</span></p>
                    <div class="dm-prog" aria-hidden="true"><span data-dm-seg></span><span data-dm-seg></span><span data-dm-seg></span></div>
                    <span class="screen-reader-text" data-dm-count>0</span>
                </div>
                <button type="button" class="btn btn-light btn-md dm-again" data-dm-again hidden><?= dl_t('demo_again') ?></button>
            </div>
            <div class="demo-visual" data-reveal style="--i:1">
                <?= dl_demo_phone() // phpcs:ignore ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php if ( dl_on( 'show_sec_faq' ) && dl_faq_items() ) : ?>
    <!-- Вопросы -->
    <section class="section" id="faq">
        <div class="wrap wrap-narrow">
            <h2 class="section-title" data-reveal data-split><?= dl_title( 'faq_title' ) ?></h2>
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
                    <div class="final-act">
                        <?= dl_cta( 'final', 'btn-primary btn-xl' ) ?>
<?php $dl_dl = direktolog_download_target(); if ( 'none' !== $dl_dl['mode'] && direktolog_has_text( 'qr_text' ) ) : ?>
                        <?php /* QR-код для компьютера: рисует theme.js, показывается только на широких экранах с мышью */ ?>
                        <div class="qr-card" data-qr="<?= esc_url( $dl_dl['url'] ) ?>" hidden>
                            <span class="qr-img" data-qr-img aria-hidden="true"></span>
                            <p><?= dl_t( 'qr_text' ) ?></p>
                        </div>
<?php endif; ?>
                    </div>
                </div>
                <div class="final-visual" aria-hidden="true">
                    <img src="<?= dl_photo( 'final.jpg' ) ?>" alt="" width="1200" height="799" loading="lazy" decoding="async">
                    <div class="toast"><i class="brand-mark"><?= dl_icon( 'shield', 14 ) ?></i><b>Найден слив: 1&nbsp;840&nbsp;₽ за 7 дней без заявок</b></div>
                    <div class="toast"><i class="brand-mark"><?= dl_icon( 'check', 14 ) ?></i><b>Новая заявка: «купить окна пвх спб»</b></div>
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
