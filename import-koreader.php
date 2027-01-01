<?php
 if ( ! defined( 'ABSPATH' ) ) exit;
if ( ! current_user_can( 'manage_options' ) ) {
	wp_die( esc_html__( 'You are not allowed to manage KOReader imports.', 'koreader-import-highlights' ) );
}

$endpoint = rest_url( 'koreader/v1/import' );
?>

<h2>Import from KOReader using the REST API</h2>
<p>Configure your KOReader plugin to send its JSON export to this endpoint:</p>
<p><code><?php echo esc_html( $endpoint ); ?></code></p>
<p>Send a <code>POST</code> request with <code>Content-Type: application/json</code> and a standard KOReader JSON export as the request body.</p>
<p>Authenticate with a WordPress Application Password belonging to a user who can edit posts. Use HTTPS. Each book is imported as a highlight post; repeating an upload updates that book instead of creating duplicates.</p>

