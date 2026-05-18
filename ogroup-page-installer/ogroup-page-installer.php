<?php
/**
 * Plugin Name:  IMS Group – Landingpage
 * Description:  Zeigt die IMS GROUP Landingpage direkt an – ohne Theme-Wrapper. Aktivieren, fertig.
 * Version:      2.0.0
 * Author:       IMS Group
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/* ---------------------------------------------------------------
   KERN: HTML direkt ausgeben, Theme komplett umgehen
   Greift für: Startseite ODER /ims-landingpage/
--------------------------------------------------------------- */
add_action( 'template_redirect', 'imsgroup_output_page', 1 );

function imsgroup_output_page() {
    $show = false;

    // Auf der Startseite anzeigen
    if ( is_front_page() || is_home() ) {
        $show = true;
    }

    // Auch auf der direkten URL /ims-landingpage/ anzeigen
    if ( is_page( 'ims-landingpage' ) ) {
        $show = true;
    }

    // Gespeicherte Seiten-ID prüfen (Fallback)
    $page_id = get_option( 'imsgroup_page_id' );
    if ( $page_id && is_page( $page_id ) ) {
        $show = true;
    }

    if ( ! $show ) return;

    $html_file = plugin_dir_path( __FILE__ ) . 'template.html';

    if ( ! file_exists( $html_file ) ) {
        echo '<p style="color:red;padding:40px">Fehler: template.html nicht gefunden.</p>';
        exit;
    }

    // Status 200, HTML-Content-Type setzen
    status_header( 200 );
    header( 'Content-Type: text/html; charset=UTF-8' );

    // Vollständige HTML-Datei ausgeben
    readfile( $html_file );
    exit;
}

/* ---------------------------------------------------------------
   AKTIVIERUNG – Seite anlegen (für direkten Aufruf via URL)
--------------------------------------------------------------- */
register_activation_hook( __FILE__, 'imsgroup_on_activate' );

function imsgroup_on_activate() {
    // Seite anlegen wenn noch nicht vorhanden
    $existing = get_page_by_path( 'ims-landingpage' );
    if ( $existing ) {
        update_option( 'imsgroup_page_id', $existing->ID );
        return;
    }

    $id = wp_insert_post( [
        'post_title'     => 'IMS Group Landingpage',
        'post_name'      => 'ims-landingpage',
        'post_status'    => 'publish',
        'post_type'      => 'page',
        'post_content'   => '<!-- IMS GROUP Landingpage – wird vom Plugin gerendert -->',
        'comment_status' => 'closed',
    ] );

    if ( $id && ! is_wp_error( $id ) ) {
        update_option( 'imsgroup_page_id', $id );
    }

    // Permalink-Cache leeren
    flush_rewrite_rules();
}

/* ---------------------------------------------------------------
   DEAKTIVIERUNG
--------------------------------------------------------------- */
register_deactivation_hook( __FILE__, function() {
    flush_rewrite_rules();
} );

/* ---------------------------------------------------------------
   ADMIN-HINWEIS
--------------------------------------------------------------- */
add_action( 'admin_notices', function() {
    if ( ! current_user_can( 'manage_options' ) ) return;

    $home   = home_url( '/' );
    $page   = home_url( '/ims-landingpage/' );
    ?>
    <div class="notice notice-success is-dismissible" style="border-left:4px solid #C9A84C;padding:12px 16px">
        <strong style="color:#C9A84C">IMS Group Landingpage</strong> ist aktiv.<br>
        <a href="<?php echo esc_url( $home ); ?>" target="_blank">▶ Startseite ansehen</a>
        &nbsp;|&nbsp;
        <a href="<?php echo esc_url( $page ); ?>" target="_blank">▶ /ims-landingpage/ ansehen</a>
        &nbsp;|&nbsp;
        <a href="<?php echo admin_url( 'options-reading.php' ); ?>">⚙ Einstellungen → Lesen</a>
    </div>
    <?php
} );

/* ---------------------------------------------------------------
   WICHTIG: WordPress SEO / Cache Plugins nicht blockieren
   Nur bei echten Frontend-Aufrufen umleiten
--------------------------------------------------------------- */
add_filter( 'wpseo_canonical', '__return_false' ); // Yoast: kein Konflikt
