<?php
/**
 * Sitemap provider: the landing page in each language (now only /ru/) and the iPhone page, with lastmod.
 * Loaded only when WordPress core sitemaps (WordPress 5.5+) are available.
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Direktolog_Sitemap_Provider extends WP_Sitemaps_Provider {

    public function __construct() {
        $this->name        = 'direktolog';
        $this->object_type = 'direktolog';
    }

    public function get_url_list( $page_num, $object_subtype = '' ) {
        /* Карта из одной страницы: /wp-sitemap-direktolog-2.xml, -99.xml и выдуманные подтипы отвечают 404, а не копией списка. */
        if ( (int) $page_num > 1 || '' !== (string) $object_subtype ) {
            return array();
        }
        /* lastmod: когда менялись файлы, из которых собрана страница, или настройки (тексты, блоки, ссылка). */
        $home = $this->lastmod( array( 'front-page.php', 'inc/copy.php', 'inc/mockups.php' ) );
        $ios  = $this->lastmod( array( 'template-ios.php', 'inc/ios.php', 'inc/copy.php', 'inc/mockups.php' ) );
        $urls = array();
        foreach ( array_keys( direktolog_languages() ) as $code ) {
            $urls[] = array_filter( array( 'loc' => home_url( '/' . $code . '/' ), 'lastmod' => $home ) );
        }
        /* The public iPhone page ("coming soon") in every language. */
        foreach ( array_keys( direktolog_languages() ) as $code ) {
            $urls[] = array_filter( array( 'loc' => home_url( '/' . $code . '/ios/' ), 'lastmod' => $ios ) );
        }
        return $urls;
    }

    private function lastmod( $files ) {
        $t = (int) get_option( 'direktolog_content_saved', 0 );
        foreach ( $files as $f ) {
            $path = DIREKTOLOG_DIR . '/' . $f;
            if ( is_readable( $path ) ) {
                $t = max( $t, (int) filemtime( $path ) );
            }
        }
        /* Время из будущего (часы сервера или FTP «сохранять время») в карту не пишем: поисковик считает такую дату ошибкой. */
        $t = min( $t, time() );
        return $t > 0 ? wp_date( DATE_W3C, $t ) : '';
    }

    public function get_max_num_pages( $object_subtype = '' ) {
        return 1;
    }
}
