<?php
/**
 * Plugin Name:  OGroup – Page Installer
 * Plugin URI:   https://github.com/kellybusernova/web-IMS-Group
 * Description:  Erstellt automatisch die "The Oppenheim Group" Landingpage beim Aktivieren. Seite danach unter Seiten → OGroup Landingpage auffindbar.
 * Version:      1.0.0
 * Author:       IMS Group
 * License:      GPL-2.0+
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/* ---------------------------------------------------------------
   AKTIVIERUNG – Seite erstellen
--------------------------------------------------------------- */
register_activation_hook( __FILE__, 'ogroup_create_landing_page' );

function ogroup_create_landing_page() {
    // Nicht doppelt anlegen
    $existing = get_posts( [
        'post_type'   => 'page',
        'meta_key'    => '_ogroup_installed',
        'meta_value'  => '1',
        'numberposts' => 1,
    ] );
    if ( ! empty( $existing ) ) return;

    // HTML-Inhalt aus Datei lesen
    $html_file = plugin_dir_path( __FILE__ ) . 'template.html';
    if ( ! file_exists( $html_file ) ) return;
    $html_content = file_get_contents( $html_file );

    $page_id = wp_insert_post( [
        'post_title'     => 'OGroup Landingpage',
        'post_name'      => 'ogroup-landingpage',
        'post_content'   => $html_content,
        'post_status'    => 'publish',
        'post_type'      => 'page',
        'post_author'    => 1,
        'comment_status' => 'closed',
    ] );

    if ( $page_id && ! is_wp_error( $page_id ) ) {
        // Blank-Template setzen (kein Header/Footer vom Theme)
        update_post_meta( $page_id, '_wp_page_template', 'elementor_canvas' );
        update_post_meta( $page_id, '_ogroup_installed', '1' );
        // ID für Admin-Hinweis speichern
        update_option( 'ogroup_page_id', $page_id );
    }
}

/* ---------------------------------------------------------------
   DEAKTIVIERUNG – optional Seite löschen
--------------------------------------------------------------- */
register_deactivation_hook( __FILE__, 'ogroup_maybe_remove_page' );

function ogroup_maybe_remove_page() {
    // Seite bleibt erhalten – nur Plugin-Option löschen
    delete_option( 'ogroup_page_id' );
}

/* ---------------------------------------------------------------
   ADMIN-HINWEIS nach Aktivierung
--------------------------------------------------------------- */
add_action( 'admin_notices', 'ogroup_admin_notice' );

function ogroup_admin_notice() {
    $page_id = get_option( 'ogroup_page_id' );
    if ( ! $page_id ) return;

    $page_url  = get_permalink( $page_id );
    $edit_url  = get_edit_post_link( $page_id );
    ?>
    <div class="notice notice-success is-dismissible" style="border-left-color:#C9A84C;">
        <p>
            <strong>OGroup Landingpage wurde erfolgreich erstellt!</strong><br>
            <a href="<?php echo esc_url( $page_url ); ?>" target="_blank">🌐 Seite ansehen</a>
            &nbsp;&nbsp;|&nbsp;&nbsp;
            <a href="<?php echo esc_url( $edit_url ); ?>" target="_blank">✏️ In Elementor bearbeiten</a>
        </p>
    </div>
    <?php
}

/* ---------------------------------------------------------------
   Sicherstellen: vollständiger HTML-Output (kein WP-Theme drum)
   via Elementor Canvas Template
--------------------------------------------------------------- */
add_filter( 'template_include', 'ogroup_use_canvas_template', 99 );

function ogroup_use_canvas_template( $template ) {
    $page_id = get_option( 'ogroup_page_id' );
    if ( $page_id && is_page( $page_id ) ) {
        // Elementor Canvas prüfen
        $canvas = get_stylesheet_directory() . '/templates/canvas.php';
        if ( file_exists( $canvas ) ) return $canvas;

        // Fallback: eigenes Bare-Metal-Template
        $bare = plugin_dir_path( __FILE__ ) . 'bare-template.php';
        if ( file_exists( $bare ) ) return $bare;
    }
    return $template;
}
