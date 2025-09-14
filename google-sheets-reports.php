<?php
/**
 * Plugin Name: Google Sheets Reports
 * Description: Bezpieczna integracja z Google (OAuth2 + Sheets): dzienny i miesięczny raport. Brak twardych ścieżek i domen — credentials i token w opcjach WP.
 * Version:     1.0.1
 * Author:      Kamil Kamieniarz
 * Text Domain: google-sheets-reports
 */

if ( ! defined('ABSPATH') ) exit;

/**
 * Opcjonalny autoload (jeśli masz Composer w projekcie / wtyczce).
 * Gdy nie używasz — usuń ten blok lub zostaw jak jest (nie przeszkadza).
 */
foreach ([
    ABSPATH . 'vendor/autoload.php',
    plugin_dir_path(__FILE__) . 'vendor/autoload.php',
] as $auto) {
    if ( file_exists($auto) ) { require_once $auto; break; }
}

/** Dołącz klasy pluginu */
require_once __DIR__ . '/includes/class-gsr-google-client.php';
require_once __DIR__ . '/includes/class-gsr-admin.php';
require_once __DIR__ . '/includes/class-gsr-reports.php';

/** REST: dynamiczny callback OAuth */
add_action('rest_api_init', function(){
    register_rest_route('gsr/v1', '/oauth', [
        'methods'             => 'GET',
        'callback'            => ['GSR_Google_Client', 'handle_oauth_callback'],
        'permission_callback' => '__return_true',
    ]);
});

/** CRON: dzienny i miesięczny harmonogram */
register_activation_hook(__FILE__, function(){
    if ( ! wp_next_scheduled('gsr_daily_report') ) {
        wp_schedule_event( time() + 60, 'daily', 'gsr_daily_report' );
    }
    if ( ! wp_next_scheduled('gsr_monthly_report') ) {
        // 1. dzień następnego miesiąca, 03:00
        $first = strtotime( date('Y-m-01 03:00:00') );
        $first = ($first > time()) ? $first : strtotime('+1 month', $first);
        wp_schedule_event( $first, 'monthly', 'gsr_monthly_report' );
    }
});
register_deactivation_hook(__FILE__, function(){
    wp_clear_scheduled_hook('gsr_daily_report');
    wp_clear_scheduled_hook('gsr_monthly_report');
});
add_action('gsr_daily_report',   ['GSR_Reports','run_daily']);
add_action('gsr_monthly_report', ['GSR_Reports','run_monthly']);

/** Narzędzia → Google Sheets Reports (formularz ustawień + manual run) */
add_action('admin_menu', function(){
    add_management_page(
        'Google Sheets Reports',
        'Google Sheets Reports',
        'manage_options',
        'gsr-tools',
        function(){
            echo '<div class="wrap"><h1>Google Sheets Reports</h1>';
            echo '<p>1) Wklej <code>credentials.json</code> w ustawieniach poniżej. 2) Kliknij „Authorize with Google”. 3) Ustaw Spreadsheet ID i zakresy. 4) Uruchom raport.</p>';

            // Przycisk autoryzacji (OAuth)
            $auth_url = GSR_Google_Client::get_auth_url();
            echo '<p><a class="button button-primary" href="'.esc_url($auth_url).'">Authorize with Google</a></p>';

            // Formularz ustawień
            GSR_Admin::render_settings_form();

            // Manualne odpalenie raportów
            echo '<hr><h2>Run Now</h2><form method="post">';
            wp_nonce_field('gsr_reports', 'gsr_nonce');
            submit_button('Run Daily Report', 'secondary', 'gsr_run_daily', false);
            submit_button('Run Monthly Report', 'secondary', 'gsr_run_monthly', false);
            echo '</form></div>';

            if ( 'POST' === $_SERVER['REQUEST_METHOD'] && isset($_POST['gsr_nonce']) && wp_verify_nonce($_POST['gsr_nonce'],'gsr_reports') ) {
                if ( isset($_POST['gsr_run_daily']) )   { GSR_Reports::run_daily();   echo '<div class="notice notice-success"><p>Daily report executed.</p></div>'; }
                if ( isset($_POST['gsr_run_monthly']) ) { GSR_Reports::run_monthly(); echo '<div class="notice notice-success"><p>Monthly report executed.</p></div>'; }
            }
        }
    );
});
