<?php
/**
 * Лендинг. Одна цель: чтобы человек скачал приложение.
 * Блоки: первый экран (на компьютере две колонки: текст и кнопка слева, справа кабинет с найденными утечками
 * и телефон с рабочими кнопками; до 1023px телефон с Директом и уведомлением Директолога), «Для своего бизнеса» (развилка: вкладка «Реклама уже идёт» — окупаемость,
 * вкладка «Ещё не запускали» — сборка кампании; в каждой три шага, кнопка и телефон), история возможностей (закреплённый телефон, пять шагов, одна кнопка),
 * 6 дополнительных возможностей, «кому подойдёт», вопросы, финальный блок.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
?>
<main id="main">

    <!-- Первый экран (заголовок, текст и кнопка видны сразу, без анимации: так быстрее для LCP): крупный заголовок и кнопка, рядом сцена: телефон с рабочими кнопками и герой, который на него показывает -->
<?php $dl_demo = dl_on( 'show_sec_demo' ); ?>
    <section class="hero" id="top" data-hero<?= $dl_demo ? ' data-demo' : '' ?>>
        <div class="hero-bg" aria-hidden="true"><canvas class="hero-gl" data-gl></canvas></div>
        <div class="wrap hero-grid">
            <div class="hero-in">
                <h1><span class="hl"><span><?= dl_t('h1') ?></span></span> <span class="hl accent"><span><?= dl_t('h1b') ?></span></span></h1>
<?php if ( direktolog_has_text( 'h_sub' ) ) : ?>
                <p class="h-sub"><?= dl_t('h_sub') ?></p>
<?php endif; ?>
                <div class="cta-block">
                    <?= dl_cta( 'hero', 'btn-primary btn-xl', 'data-hero-cta' ) ?>
                </div>
            </div>
            <div class="hero-scene-wrap" data-reveal style="--i:3">
                <?= dl_hero_scene( $dl_demo ) // phpcs:ignore ?>
            </div>
        </div>
    </section>

<?php if ( direktolog_section_on( 'business' ) ) :
    /* Две вкладки: реклама уже идёт (окупаемость) и ещё не запускали (сборка кампании). Вкладка выводится, если она не снята галочкой и у неё есть заголовок. */
    $dl_biz = array();
    foreach ( array( 'roi' => 'dl_roi_phone', 'launch' => 'dl_launch_phone' ) as $dl_k => $dl_fn ) {
        if ( dl_on( 'show_biz_' . $dl_k ) && direktolog_has_text( $dl_k . '_title' ) ) {
            $dl_biz[ $dl_k ] = $dl_fn;
        }
    }
    if ( $dl_biz ) :
        $dl_tabs = count( $dl_biz ) > 1;
?>
    <!-- Для своего бизнеса: развилка сразу после первого экрана. Человек выбирает, про него ли это: реклама уже идёт или ещё нет -->
    <section class="section biz" id="business" data-biz>
        <div class="wrap">
            <h2 class="section-title" data-reveal><?= dl_title( 'biz_title' ) ?></h2>
<?php if ( $dl_tabs ) : ?>
            <div class="biz-tabs" role="tablist" aria-label="<?= esc_attr( dl_t_raw( 'biz_tabs' ) ) ?>" data-reveal style="--i:1">
<?php $dl_i = 0; foreach ( $dl_biz as $dl_k => $dl_fn ) : ?>
                <button type="button" class="biz-tab" role="tab" id="biz-tab-<?= esc_attr( $dl_k ) ?>" aria-controls="biz-<?= esc_attr( $dl_k ) ?>" aria-selected="<?= 0 === $dl_i ? 'true' : 'false' ?>"<?= 0 === $dl_i ? '' : ' tabindex="-1"' ?>><?= dl_t( $dl_k . '_tab' ) ?></button>
<?php $dl_i++; endforeach; ?>
            </div>
<?php endif; ?>
<?php $dl_i = 0; foreach ( $dl_biz as $dl_k => $dl_fn ) : ?>
            <div class="biz-panel" id="biz-<?= esc_attr( $dl_k ) ?>" data-i="<?= (int) $dl_i ?>"<?= $dl_tabs ? ' role="tabpanel" aria-labelledby="biz-tab-' . esc_attr( $dl_k ) . '" tabindex="0"' : '' ?>>
                <div class="launch-copy">
                    <h3 class="biz-h"><?= dl_t( $dl_k . '_title' ) ?></h3>
<?php if ( direktolog_has_text( $dl_k . '_text' ) ) : ?>
                    <p class="launch-lead"><?= dl_t( $dl_k . '_text' ) ?></p>
<?php endif; ?>
                    <ol class="launch-steps">
<?php $dl_li = 0; foreach ( array( 1, 2, 3 ) as $dl_n ) : if ( direktolog_has_text( $dl_k . '_s' . $dl_n . '_t' ) ) : ?>
                        <li><span class="launch-n" aria-hidden="true"><?= (int) ( ++$dl_li ) ?></span><div><h4><?= dl_t( $dl_k . '_s' . $dl_n . '_t' ) ?></h4><p><?= dl_t( $dl_k . '_s' . $dl_n ) ?></p></div></li>
<?php endif; endforeach; ?>
                    </ol>
                    <div class="launch-cta"><?= dl_cta( $dl_k, 'btn-primary btn-lg' ) ?></div>
                </div>
                <div class="launch-vis">
                    <?= call_user_func( $dl_fn ) // phpcs:ignore ?>
                </div>
            </div>
<?php $dl_i++; endforeach; ?>
        </div>
    </section>
<?php endif; endif; ?>

<?php if ( direktolog_section_on( 'features' ) ) :
    $dl_sc = direktolog_features_shown( direktolog_story_features() );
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
                <div class="story-bg" aria-hidden="true"></div>
                <div class="wrap story-in">
                    <div class="story-copy">
<?php if ( count( $dl_sc ) > 1 ) : /* одна возможность: полоска шагов только повторила бы заголовок */ ?>
                        <div class="st-segs" role="group" aria-label="<?= dl_t('f_title') ?>">
<?php foreach ( $dl_sc as $dl_i => $dl_n ) : ?>
                            <button type="button" class="st-seg" data-i="<?= (int) $dl_i ?>" aria-label="<?= esc_attr( ( $dl_i + 1 ) . '. ' . dl_t_raw( 'f' . $dl_n ) ) ?>"><i aria-hidden="true"></i><span class="st-seg-t"><?= dl_t( 'f' . $dl_n ) ?></span></button>
<?php endforeach; ?>
                        </div>
<?php endif; ?>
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

<?php if ( direktolog_section_on( 'more' ) ) : ?>
    <!-- Ещё шесть возможностей — сетка карточек -->
    <section class="section" id="more">
        <div class="wrap">
            <h2 class="section-title" data-reveal><?= dl_title( 'more_title' ) ?></h2>

            <div class="tiles">
<?php foreach ( direktolog_features_shown( direktolog_more_features() ) as $dl_ti => $dl_n ) : /* --i: плитки идут рядами по две */ ?>
                <article class="tile" data-reveal style="--i:<?= (int) ( $dl_ti % 2 ) ?>">
                    <div class="tile-vis" aria-hidden="true"><?php dl_mock_card( 'f' . $dl_n ); ?></div>
                    <div class="tile-body">
                        <h3><?= dl_t( 'f' . $dl_n ) ?></h3>
                        <p><?= dl_t( 'f' . $dl_n . '_t' ) ?></p>
                    </div>
                </article>
<?php endforeach; ?>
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
    <!-- Кому подойдёт: три карточки с фотографиями (assets/photos, источники в CREDITS.txt) -->
    <section class="section" id="audience">
        <div class="wrap">
            <h2 class="section-title" data-reveal><?= dl_title( 'aud_title' ) ?></h2>
            <div class="aud-grid">
<?php foreach ( $dl_aud as $dl_i => $dl_n ) : ?>
                <article class="aud" data-reveal style="--i:<?= (int) $dl_i ?>">
                    <picture><?php if ( file_exists( DIREKTOLOG_DIR . '/assets/photos/aud-' . $dl_n . '.webp' ) ) : ?><source srcset="<?= dl_photo( 'aud-' . $dl_n . '.webp' ) ?>" type="image/webp"><?php endif; ?><img src="<?= dl_photo( 'aud-' . $dl_n . '.jpg' ) ?>" alt="" width="640" height="853" loading="lazy" decoding="async"></picture>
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
                <div class="final-phone" aria-hidden="true">
                    <?= dl_phone( '<div class="fp-scr"><svg class="fp-lock" viewBox="0 0 24 24"><path d="M7.5 10.5V7.8a4.5 4.5 0 0 1 9 0v2.7" fill="none" stroke="currentColor" stroke-width="2.2"/><rect x="5" y="10" width="14" height="11" rx="3" fill="currentColor"/></svg><div class="fp-date">Среда, 25&nbsp;ноября</div><div class="fp-time">15:20</div>'
                        . '<div class="fp-n">' . dl_mark( 30 ) . '<span><b>Площадка ест бюджет</b><small>1&nbsp;840&nbsp;₽ и&nbsp;0&nbsp;заявок за&nbsp;7&nbsp;дней. Заблокировать?</small></span><i>15:02</i></div>'
                        . '<div class="fp-n">' . dl_mark( 30 ) . '<span><b>Подняли бюджет</b><small>«Окна&nbsp;— Поиск»: 1&nbsp;500&nbsp;→&nbsp;6&nbsp;000&nbsp;₽. Вернуть?</small></span><i>11:21</i></div></div>', 'fp-phone' ) // phpcs:ignore ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Нижняя кнопка на телефоне (появляется, когда главная кнопка ушла за экран); внутри main, чтобы диктор находил её в ориентирах -->
    <div class="dock" data-dock aria-hidden="true">
        <?= dl_cta( 'dock', 'btn-primary btn-lg', 'tabindex="-1"' ) ?>
    </div>
</main>
<?php get_footer(); ?>
