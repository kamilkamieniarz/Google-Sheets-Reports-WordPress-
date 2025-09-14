<?php
if ( ! defined('ABSPATH') ) exit;

if ( ! class_exists('GSR_Reports') ) :

/**
 * Uruchamianie raportów (dzienny i miesięczny) + pomocniczy zapis do Google Sheets.
 * OAuth/klient – przez GSR_Google_Client::client().
 *
 * 🔧 Gdzie wkleić swoją logikę:
 *  - W run_daily() → w miejsce oznaczone // TODO (daily)
 *  - W run_monthly() → w miejsce oznaczone // TODO (monthly)
 *  Zbierz dane i przygotuj $rows jako tablicę wierszy do wpisania:
 *      $rows[] = ['2025-09-14 08:00', 'metric-name', 123, 456.78];
 */
class GSR_Reports {

    /** DZIENNY */
    public static function run_daily() {
        // Google client + Sheets service
        if ( ! class_exists('GSR_Google_Client') ) { error_log('GSR: Google client class missing'); return; }
        $client  = GSR_Google_Client::client();
        if ( ! class_exists('Google_Service_Sheets') ) { error_log('GSR: Google Sheets SDK missing'); return; }
        $service = new Google_Service_Sheets($client);

        $sheetId = get_option( GSR_Admin::OPT_SHEET_ID );
        $range   = get_option( GSR_Admin::OPT_DAILY_RANGE, 'Daily!A1:Z' );
        if ( ! $sheetId || ! $range ) { error_log('GSR: Missing sheetId or daily range'); return; }

        // === TODO (daily) – wklej tu logikę z "raport_codzienny.php" po odsyfieniu ===
        // Przykład (usuń po wklejeniu swojego kodu):
        $rows = [];
        $rows[] = [ current_time('mysql'), 'example-daily', 1, 2.34 ];

        // Zapis do Arkusza
        self::append_rows( $service, $sheetId, $range, $rows );
    }

    /** MIESIĘCZNY */
    public static function run_monthly() {
        if ( ! class_exists('GSR_Google_Client') ) { error_log('GSR: Google client class missing'); return; }
        $client  = GSR_Google_Client::client();
        if ( ! class_exists('Google_Service_Sheets') ) { error_log('GSR: Google Sheets SDK missing'); return; }
        $service = new Google_Service_Sheets($client);

        $sheetId = get_option( GSR_Admin::OPT_SHEET_ID );
        $range   = get_option( GSR_Admin::OPT_MONTHLY_RANGE, 'Monthly!A1:Z' );
        if ( ! $sheetId || ! $range ) { error_log('GSR: Missing sheetId or monthly range'); return; }

        // === TODO (monthly) – wklej tu logikę z "raport_miesieczny.php" po odsyfieniu ===
        $rows = [];
        $rows[] = [ date('Y-m'), 'example-monthly', 999 ];

        self::append_rows( $service, $sheetId, $range, $rows );
    }

    /**
     * Helper: dopisuje wiersze do Google Sheets (append).
     * $rows = [ [col1, col2, ...], [col1, col2, ...], ... ]
     */
    protected static function append_rows( Google_Service_Sheets $service, string $sheetId, string $range, array $rows ) : void {
        if ( empty($rows) ) return;

        $body   = new Google_Service_Sheets_ValueRange([ 'values' => $rows ]);
        $params = [ 'valueInputOption' => 'USER_ENTERED', 'insertDataOption' => 'INSERT_ROWS' ];

        try {
            $service->spreadsheets_values->append( $sheetId, $range, $body, $params );
        } catch ( Exception $e ) {
            error_log( 'GSR append_rows error: ' . $e->getMessage() );
        }
    }
}

endif;
