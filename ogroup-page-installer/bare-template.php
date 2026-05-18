<?php
/**
 * Bare-Metal Template – gibt nur den Seiten-Inhalt aus,
 * ohne Theme-Header, Theme-Footer oder WordPress-Styles.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

// WordPress head actions (notwendig für Plugins/Scripts)
// Wir geben nur den rohen Post-Content aus
$page_id = get_option( 'ogroup_page_id' );
if ( $page_id ) {
    $page = get_post( $page_id );
    if ( $page ) {
        echo $page->post_content;
        exit;
    }
}
// Fallback
wp_head();
the_content();
wp_footer();
