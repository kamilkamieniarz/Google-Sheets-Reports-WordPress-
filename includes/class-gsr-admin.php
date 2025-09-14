<?php
if ( ! defined('ABSPATH') ) exit;

if ( ! class_exists('GSR_Admin') ) :

/**
 * Admin UI:
 * - Paste credentials JSON (saved to option "gsr_credentials_json")
 * - Set Spreadsheet ID + ranges
 * - Show token status and allow revoke (delete option "gsr_token_json")
 */
class GSR_Admin {

    const OPT_SHEET_ID       = 'gsr_sheet_id';
    const OPT_DAILY_RANGE    = 'gsr_daily_range';    // e.g. "Daily!A1:Z"
    const OPT_MONTHLY_RANGE  = 'gsr_monthly_range';  // e.g. "Monthly!A1:Z"
    const OPT_CREDS_JSON     = 'gsr_credentials_json';
    const OPT_TOKEN_JSON     = 'gsr_token_json';

    public static function render_settings_form() {
        // Handle Save settings (credentials + sheet/ranges)
        if ( isset($_POST['gsr_save_settings']) && check_admin_referer('gsr_save_settings','gsr_settings_nonce') ) {

            // Credentials JSON (store raw string; we’ll validate JSON)
            $creds_raw = isset($_POST['gsr_credentials_json']) ? wp_unslash($_POST['gsr_credentials_json']) : '';
            if ( $creds_raw !== '' ) {
                $probe = json_decode( $creds_raw, true );
                if ( is_array($probe) ) {
                    update_option( self::OPT_CREDS_JSON, $creds_raw, false );
                    echo '<div class="notice notice-success"><p>Credentials saved.</p></div>';
                } else {
                    echo '<div class="notice notice-error"><p>Invalid credentials JSON. Nothing saved.</p></div>';
                }
            }

            // Sheet + ranges
            update_option( self::OPT_SHEET_ID,      sanitize_text_field( $_POST['gsr_sheet_id']      ?? '' ), false );
            update_option( self::OPT_DAILY_RANGE,   sanitize_text_field( $_POST['gsr_daily_range']   ?? 'Daily!A1:Z' ), false );
            update_option( self::OPT_MONTHLY_RANGE, sanitize_text_field( $_POST['gsr_monthly_range'] ?? 'Monthly!A1:Z' ), false );

            if ( empty($creds_raw) ) {
                echo '<div class="notice notice-success"><p>Settings saved.</p></div>';
            }
        }

        // Revoke (clear) token if requested
        if ( isset($_POST['gsr_revoke_token']) && check_admin_referer('gsr_revoke_token','gsr_revoke_nonce') ) {
            delete_option( self::OPT_TOKEN_JSON );
            echo '<div class="notice notice-success"><p>Token revoked.</p></div>';
        }

        // Load current values
        $sheetId  = get_option( self::OPT_SHEET_ID, '' );
        $daily    = get_option( self::OPT_DAILY_RANGE, 'Daily!A1:Z' );
        $monthly  = get_option( self::OPT_MONTHLY_RANGE, 'Monthly!A1:Z' );
        $creds    = get_option( self::OPT_CREDS_JSON, '' );
        $hasToken = (bool) get_option( self::OPT_TOKEN_JSON );

        ?>
        <h2>Settings</h2>
        <form method="post">
            <?php wp_nonce_field('gsr_save_settings','gsr_settings_nonce'); ?>

            <p><label><strong>Credentials JSON (paste entire file content):</strong><br>
                <textarea name="gsr_credentials_json" rows="8" cols="80" placeholder='{"installed":{"client_id":"...","project_id":"...","auth_uri":"...","token_uri":"..."}}'><?php 
                    // nie pokazujemy całości w textarea (bezpieczeństwo) – zostaw puste pole, by wkleić ponownie
                    echo '';
                ?></textarea>
                <br><small><?php echo $creds ? 'Credentials: <span style="color:green">configured</span>' : 'Credentials: <span style="color:#a00">not set</span>'; ?></small>
            </label></p>

            <p><label><strong>Spreadsheet ID:</strong><br>
                <input type="text" class="regular-text" name="gsr_sheet_id" value="<?php echo esc_attr($sheetId); ?>">
            </label></p>

            <p><label><strong>Daily range:</strong><br>
                <input type="text" class="regular-text" name="gsr_daily_range" value="<?php echo esc_attr($daily); ?>">
            </label></p>

            <p><label><strong>Monthly range:</strong><br>
                <input type="text" class="regular-text" name="gsr_monthly_range" value="<?php echo esc_attr($monthly); ?>">
            </label></p>

            <?php submit_button('Save settings','primary','gsr_save_settings'); ?>
        </form>

        <h2 style="margin-top:24px;">Token</h2>
        <p>Status: <?php echo $hasToken ? '<span style="color:gr
