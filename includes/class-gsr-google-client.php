<?php
if ( ! defined('ABSPATH') ) exit;

if ( ! class_exists('GSR_Google_Client') ) :

/**
 * Google OAuth2 + Sheets client
 * - Credentials: option "gsr_credentials_json" (full JSON string as pasted in admin)
 * - Token:       option "gsr_token_json" (array)
 * - Redirect:    /wp-json/gsr/v1/oauth (dynamic via rest_url)
 */
class GSR_Google_Client {

    /**
     * Build and return configured Google_Client using options (no files).
     */
    public static function client() {
        if ( ! class_exists('Google_Client') ) {
            wp_die('Google SDK not found. Install "google/apiclient" via Composer.');
        }

        $client = new Google_Client();
        $client->setApplicationName('Google Sheets Reports');
        $client->setScopes([ Google_Service_Sheets::SPREADSHEETS ]);
        $client->setAccessType('offline');
        $client->setPrompt('select_account consent');
        $client->setRedirectUri( rest_url('gsr/v1/oauth') );

        // === Credentials from option ===
        $creds_json = get_option('gsr_credentials_json', '');
        if ( ! empty($creds_json) ) {
            $creds_arr = json_decode( $creds_json, true );
            if ( is_array($creds_arr) ) {
                $client->setAuthConfig( $creds_arr );
            } else {
                error_log('GSR: Invalid credentials JSON in option "gsr_credentials_json".');
            }
        } else {
            // Brak credentials – client nadal powstanie, ale autoryzacja się nie uda.
            error_log('GSR: Missing credentials JSON (option "gsr_credentials_json").');
        }

        // === Token from option ===
        $token = get_option('gsr_token_json', []);
        if ( is_array($token) && ! empty($token) ) {
            $client->setAccessToken( $token );
        }

        // Refresh token if expired
        if ( $client->isAccessTokenExpired() ) {
            if ( $client->getRefreshToken() ) {
                $client->fetchAccessTokenWithRefreshToken( $client->getRefreshToken() );
                // Save refreshed token back to option
                update_option( 'gsr_token_json', $client->getAccessToken(), false );
            }
        }

        return $client;
    }

    /**
     * Generate OAuth authorization URL to click in wp-admin.
     */
    public static function get_auth_url() : string {
        return self::client()->createAuthUrl();
    }

    /**
     * REST callback: /wp-json/gsr/v1/oauth
     * Exchanges "code" for token and saves to option.
     */
    public static function handle_oauth_callback( WP_REST_Request $req ) {
        $code = sanitize_text_field( $req->get_param('code') );
        if ( empty($code) ) {
            return new WP_Error('gsr_missing_code', 'Missing "code" param.', ['status' => 400]);
        }

        $client = self::client();
        $client->authenticate( $code );
        $token = $client->getAccessToken();

        if ( ! $token ) {
            return new WP_Error('gsr_token_error', 'Google token not received.', ['status' => 500]);
        }

        // Save token to option (array)
        update_option( 'gsr_token_json', $token, false );

        // You can redirect the admin somewhere else after success if you wish:
        return new WP_REST_Response([ 'ok' => true, 'redirect' => home_url('/') ], 200);
    }
}

endif;
