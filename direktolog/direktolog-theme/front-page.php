<?php
/**
 * Лендинг. Одна цель: чтобы человек скачал приложение.
 * Блоки: первый экран (текст и телефон с приложением), «кабинет и Директолог», 4 главные возможности (строки «текст + экран»),
 * 8 дополнительных (сетка), вопросы, финальный блок.
 * Компоненты по образцам 21st.dev: Hero with Dashboard Mockup, Sticky Content Wrapper, Bento Grid Features, Notification Stack,
 * Number Ticker, Marquee, Background Pattern (прожектор за курсором), Ghost Accordion.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();

/* Иконка каждой возможности (метка в строке, значок в карточке). */
$dl_icons = array( 1 => 'ban', 2 => 'shield', 3 => 'trend', 4 => 'chart', 5 => 'gauge', 6 => 'pulse', 7 => 'wallet', 8 => 'minus', 9 => 'sliders', 10 => 'history', 11 => 'users', 12 => 'file' );
?>
<main id="main">

    <!-- Первый экран -->
    <section class="hero" id="top" data-hero>
        <div class="hero-bg" aria-hidden="true"></div>
        <div class="wrap hero-in">
            <div class="hero-copy">
<?php if ( direktolog_has_text( 'h_badge' ) ) : ?>
                <p class="h-badge" data-reveal style="--i:0"><span class="eb-dot" aria-hidden="true"></span><?= dl_t('h_badge') ?></p>
<?php endif; ?>
                <h1 data-reveal style="--i:0"><span class="hl"><span><?= dl_t('h1') ?></span></span><br><span class="hl accent"><span><?= dl_t('h1b') ?></span></span></h1>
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

        </div>
        <div class="wrap hero-stage-wrap" data-reveal style="--i:3">
            <?= dl_stage( true ) // phpcs:ignore ?>
<?php if ( direktolog_has_text( 'demo_note' ) ) : ?>
            <p class="demo-note"><?= dl_t('demo_note') ?></p>
<?php endif; ?>
        </div>
    </section>

<?php if ( dl_on( 'show_sec_events' ) ) :
    $dl_ev_icons = array( 1 => 'ban', 2 => 'alert', 3 => 'pulse', 4 => 'wallet', 5 => 'gauge', 6 => 'shield', 7 => 'file', 8 => 'trend' );
    $dl_ev_tone  = array( 1 => 'bad', 2 => 'warn', 3 => 'bad', 4 => 'warn', 5 => 'warn', 6 => 'bad', 7 => 'warn', 8 => 'warn' );
    $dl_ev       = array();
    foreach ( $dl_ev_icons as $dl_n => $dl_ic ) {
        if ( direktolog_has_text( 'ev' . $dl_n ) ) {
            $dl_ev[ $dl_n ] = $dl_ic;
        }
    }
    if ( $dl_ev ) : ?>
    <!-- Лента событий: что ловит приложение (образец 21st.dev: Marquee) -->
    <div class="events" role="region" aria-label="<?= dl_t('nav_features') ?>">
        <div class="events-track">
<?php foreach ( array( 0, 1 ) as $dl_dup ) : ?>
            <ul class="events-group"<?= $dl_dup ? ' aria-hidden="true"' : '' ?>>
<?php foreach ( $dl_ev as $dl_n => $dl_ic ) : ?>
                <li class="tone-<?= esc_attr( $dl_ev_tone[ $dl_n ] ) ?>"><span class="ev-ic"><?= dl_icon( $dl_ic, 16 ) ?></span><?= dl_t( 'ev' . $dl_n ) ?></li>
<?php endforeach; ?>
            </ul>
<?php endforeach; ?>
        </div>
    </div>
<?php endif; endif; ?>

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

<?php if ( dl_on( 'show_sec_features' ) ) :
    $dl_sc = array();
    foreach ( array( 1, 2, 3, 4 ) as $dl_n ) {
        if ( dl_on( 'show_f' . $dl_n ) ) {
            $dl_sc[] = $dl_n;
        }
    }
?>
    <!-- Возможности, блок 1: четыре главные. Слева текст, справа закреплённый телефон, экран меняется при прокрутке (образец: Sticky Content Wrapper) -->
    <section class="section" id="features">
        <div class="wrap">
            <h2 class="section-title" data-reveal><?= dl_t('f_title') ?></h2>

            <div class="showcase" data-showcase>
                <div class="sc-steps">
<?php foreach ( $dl_sc as $dl_i => $dl_n ) : ?>
                    <article class="sc-step<?= 0 === $dl_i ? ' is-active' : '' ?>" data-n="<?= (int) ( $dl_i + 1 ) ?>">
                        <div class="sc-copy">
                            <p class="row-label"><span class="row-ic"><?= dl_icon( $dl_icons[ $dl_n ], 14 ) ?></span><span><?= dl_t( 'f' . $dl_n . '_c' ) ?></span></p>
                            <h3><?= dl_t( 'f' . $dl_n ) ?></h3>
                            <p><?= dl_t( 'f' . $dl_n . '_t' ) ?></p>
                            <?= dl_cta( 'feature-' . $dl_n, 'btn-ghost btn-sm' ) ?>
                        </div>
                        <div class="row-vis" aria-hidden="true"><div class="panel"><?php dl_mock_card( 'f' . $dl_n ); ?></div></div>
                    </article>
<?php endforeach; ?>
                </div>
                <div class="sc-pin">
<?php
    $dl_keys = array();
    foreach ( $dl_sc as $dl_n ) {
        $dl_keys[] = 'f' . $dl_n;
    }
    echo dl_showcase_phone( $dl_keys ); // phpcs:ignore
?>
                </div>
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
<?php if ( dl_on( 'show_sec_audience' ) ) :
    $dl_aud = array();
    foreach ( array( 1, 2, 3, 4 ) as $dl_n ) {
        if ( direktolog_has_text( 'aud' . $dl_n . '_t' ) ) {
            $dl_aud[] = $dl_n;
        }
    }
    if ( $dl_aud ) : ?>
    <!-- Для кого приложение: четыре карточки с фотографиями -->
    <section class="section" id="audience">
        <div class="wrap">
            <h2 class="section-title" data-reveal><?= dl_t('aud_title') ?></h2>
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
                <h2 class="section-title" data-reveal><?= dl_t('demo_title') ?></h2>
<?php if ( direktolog_has_text( 'demo_hint' ) ) : ?>
                <p class="demo-hint" data-reveal style="--i:1"><?= dl_t('demo_hint') ?></p>
<?php endif; ?>
                <div class="dm-meter" data-reveal style="--i:2" data-text-leak="<?= esc_attr( dl_t_raw( 'demo_leak' ) ) ?>" data-text-stopped="<?= esc_attr( dl_t_raw( 'demo_stopped' ) ) ?>">
                    <p class="dm-label"><span class="dm-dot" aria-hidden="true"></span><span data-dm-state><?= dl_t('demo_leak') ?></span></p>
                    <p class="dm-num"><b data-dm-leak>1&nbsp;612</b><span>&nbsp;₽</span></p>
                    <div class="dm-prog" aria-hidden="true"><span data-dm-seg></span><span data-dm-seg></span><span data-dm-seg></span></div>
                    <p class="dm-prog-l"><?= dl_t('demo_progress') ?>: <b data-dm-count>0</b> / 3</p>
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
                    <div class="final-act">
                        <?= dl_cta( 'final', 'btn-primary btn-xl' ) ?>
                    </div>
                </div>
                <div class="final-visual" aria-hidden="true">
                    <img src="<?= dl_photo( 'final.jpg' ) ?>" alt="" width="1200" height="799" loading="lazy" decoding="async">
                    <div class="toast"><i class="brand-mark"><?= dl_icon( 'shield', 14 ) ?></i><span><small>Директолог · сейчас</small><b>Найден слив: 1&nbsp;840&nbsp;₽ за 7 дней без заявок</b></span></div>
                    <div class="toast"><i class="brand-mark"><?= dl_icon( 'shield', 14 ) ?></i><span><small>Директолог · 09:00</small><b>Сводка за вчера готова</b></span></div>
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
