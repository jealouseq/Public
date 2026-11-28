<?php
/**
 * Sitemap provider: the landing page in each language (now only /ru/) and the iPhone page.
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
        $urls = array();
        foreach ( array_keys( direktolog_languages() ) as $code ) {
            $urls[] = array( 'loc' => home_url( '/' . $code . '/' ) );
        }
        /* The public iPhone page ("coming soon") in every language. */
        foreach ( array_keys( direktolog_languages() ) as $code ) {
            $urls[] = array( 'loc' => home_url( '/' . $code . '/ios/' ) );
        }
        return $urls;
    }

    public function get_max_num_pages( $object_subtype = '' ) {
        return 1;
    }
}
