<?php
/**
 * Лендинг. Одна цель: чтобы человек скачал приложение.
 * Блоки: первый экран (на компьютере две колонки: текст и кнопка слева, справа кабинет с найденными утечками, карточка
 * «Утекает без заявок» и телефон с рабочими кнопками), история возможностей (закреплённый телефон, четыре шага, одна кнопка),
 * 6 дополнительных возможностей, «кому подойдёт», «как это работает», вопросы, финальный блок.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
?>
<main id="main">

    <!-- Первый экран: крупный заголовок и кнопка, под ними сцена: кабинет с «проверкой», телефон с рабочей кнопкой, счётчик утечки -->
<?php $dl_demo = dl_on( 'show_sec_demo' ); ?>
    <section class="hero" id="top" data-hero<?= $dl_demo ? ' data-demo' : '' ?>>
        <div class="hero-bg" aria-hidden="true"><canvas class="hero-gl" data-gl></canvas></div>
        <div class="wrap hero-grid">
            <div class="hero-in">
                <h1 data-reveal style="--i:0"><span class="hl"><span><?= dl_t('h1') ?></span></span> <span class="hl accent"><span><?= dl_t('h1b') ?></span></span></h1>
<?php if ( direktolog_has_text( 'h_sub' ) ) : ?>
                <p class="h-sub" data-reveal style="--i:1"><?= dl_t('h_sub') ?></p>
<?php endif; ?>
                <div class="cta-block" data-reveal style="--i:2">
                    <?= dl_cta( 'hero', 'btn-primary btn-xl', 'data-hero-cta' ) ?>
                </div>
            </div>
            <div class="hero-scene-wrap" data-reveal style="--i:3">
                <?= dl_hero_scene( $dl_demo ) // phpcs:ignore ?>
            </div>
        </div>
    </section>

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
            <h2 class="section-title" data-reveal><?= dl_title( 'f_title' ) ?></h2>
        </div>
        <div class="story" data-story-track>
            <div class="story-stage">
                <div class="story-bg" aria-hidden="true"><i class="st-ring r1"></i><i class="st-ring r2"></i></div>
                <div class="wrap story-in">
                    <div class="story-copy">
                        <div class="st-segs" role="group" aria-label="<?= dl_t('f_title') ?>">
<?php foreach ( $dl_sc as $dl_i => $dl_n ) : ?>
                            <button type="button" class="st-seg" data-i="<?= (int) $dl_i ?>" aria-label="<?= esc_attr( ( $dl_i + 1 ) . '. ' . dl_t_raw( 'f' . $dl_n ) ) ?>"><i aria-hidden="true"></i><span class="st-seg-t"><?= dl_t( 'f' . $dl_n ) ?></span></button>
<?php endforeach; ?>
                        </div>
                        <div class="st-slides">
<?php foreach ( $dl_sc as $dl_i => $dl_n ) : ?>
                            <article class="st-slide<?= 0 === $dl_i ? ' is-active' : '' ?>" data-i="<?= (int) $dl_i ?>">
                                <h3><?= dl_t( 'f' . $dl_n ) ?></h3>
                                <p><?= dl_t( 'f' . $dl_n . '_t' ) ?></p>
                            </article>
<?php endforeach; ?>
                        </div>
                        <?= dl_cta( 'features', 'btn-primary btn-lg st-cta' ) ?>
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
            <h2 class="section-title" data-reveal><?= dl_title( 'more_title' ) ?></h2>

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
    <!-- Кому подойдёт: три короткие сцены из жизни, без картинок -->
    <section class="section" id="audience">
        <div class="wrap">
            <h2 class="section-title" data-reveal><?= dl_title( 'aud_title' ) ?></h2>
            <div class="aud-grid">
<?php foreach ( $dl_aud as $dl_i => $dl_n ) : ?>
                <article class="aud" data-reveal style="--i:<?= (int) $dl_i ?>">
                    <div class="aud-body">
                        <h3><?= dl_t( 'aud' . $dl_n . '_t' ) ?></h3>
                        <p><?= dl_t( 'aud' . $dl_n ) ?></p>
                    </div>
                </article>
<?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; endif; ?>

<?php if ( dl_on( 'show_sec_how' ) ) :
    $dl_how = array();
    foreach ( array( 1, 2, 3 ) as $dl_n ) {
        if ( direktolog_has_text( 'how' . $dl_n . '_t' ) ) {
            $dl_how[] = $dl_n;
        }
    }
    if ( $dl_how ) : ?>
    <!-- Как это работает: три шага от установки до решения -->
    <section class="section" id="how">
        <div class="wrap">
            <h2 class="section-title" data-reveal><?= dl_title( 'how_title' ) ?></h2>
<?php if ( direktolog_option( 'video_url' ) ) : ?>
            <p class="how-video" data-reveal><a class="btn btn-ghost btn-md" href="<?= dl_u( 'video_url' ) ?>" target="_blank" rel="noopener"><?= dl_icon( 'arrow', 18 ) ?><span><?= dl_t( 'how_video' ) ?></span></a></p>
<?php endif; ?>
            <ol class="how">
<?php foreach ( $dl_how as $dl_i => $dl_n ) : ?>
                <li class="how-step" data-reveal style="--i:<?= (int) $dl_i ?>">
                    <div class="how-vis tile-vis" aria-hidden="true"><?php dl_mock_step( $dl_n ); ?></div>
                    <div class="how-body">
                        <span class="how-n" aria-hidden="true"><?= (int) ( $dl_i + 1 ) ?></span>
                        <h3><?= dl_t( 'how' . $dl_n . '_t' ) ?></h3>
                        <p><?= dl_t( 'how' . $dl_n ) ?></p>
                    </div>
                </li>
<?php endforeach; ?>
            </ol>
        </div>
    </section>
<?php endif; endif; ?>

<?php if ( dl_on( 'show_sec_faq' ) && dl_faq_items() ) : ?>
    <!-- Вопросы -->
    <section class="section" id="faq">
        <div class="wrap wrap-narrow">
            <h2 class="section-title" data-reveal><?= dl_title( 'faq_title' ) ?></h2>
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
<?php if ( direktolog_has_text( 'final_note' ) ) : ?>
                    <p class="final-note"><?= dl_t( 'final_note' ) ?></p>
<?php endif; ?>
                    <div class="final-act">
                        <?= dl_cta( 'final', 'btn-primary btn-xl' ) ?>
                    </div>
                </div>
                <ul class="final-visual" aria-hidden="true">
                    <li class="toast"><span class="toast-mark"><?= dl_mark( 36 ) // phpcs:ignore ?></span><span><b>Площадка без заявок</b><small>1&nbsp;840&nbsp;₽ за 7&nbsp;дней на puzzle&#8209;games.app</small></span><time>12:41</time></li>
                    <li class="toast"><span class="toast-mark"><?= dl_mark( 36 ) // phpcs:ignore ?></span><span><b>Бюджет вернули</b><small>«Окна&nbsp;— Москва»: 6&nbsp;000&nbsp;→ 1&nbsp;500&nbsp;₽</small></span><time>15:09</time></li>
                    <li class="toast"><span class="toast-mark"><?= dl_mark( 36 ) // phpcs:ignore ?></span><span><b>Сайт снова открывается</b><small>Реклама включена</small></span><time>Пн</time></li>
                </ul>
            </div>
        </div>
    </section>
</main>

<!-- Нижняя кнопка на телефоне (появляется, когда главная кнопка ушла за экран) -->
<div class="dock" data-dock aria-hidden="true">
    <?= dl_cta( 'dock', 'btn-primary btn-lg', 'tabindex="-1"' ) ?>
</div>
<?php get_footer(); ?>
