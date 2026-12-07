<?php
/**
 * The export screen.
 *
 * @package Typewright
 * @var string $code Generated PHP.
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="wrap typewright">
	<h1><?php esc_html_e( 'Export as PHP', 'typewright' ); ?></h1>
	<?php Typewright_Admin::notices(); ?>

	<p class="typewright-intro">
		<?php esc_html_e( 'This file registers the same types and taxonomies without the plugin. Labels are written out in full, so the file keeps working if Typewright is removed.', 'typewright' ); ?>
	</p>

	<div class="typewright-warning">
		<p><?php esc_html_e( 'Once this file is active, delete the definitions here. Two registrations of the same key are not fatal, but only the last one wins and the admin starts lying about where the definition lives.', 'typewright' ); ?></p>
	</div>

	<form method="post" action="<?php echo esc_url( Typewright_Admin::form_url( 'typewright_export' ) ); ?>" class="typewright-export-actions">
		<?php echo Typewright_Admin::nonce_field( 'typewright_export' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<button type="submit" class="button button-primary"><?php esc_html_e( 'Download typewright-types.php', 'typewright' ); ?></button>
		<button type="button" class="button" data-typewright-copy="#typewright-code"><?php esc_html_e( 'Copy to clipboard', 'typewright' ); ?></button>
	</form>

	<pre id="typewright-code" class="typewright-code"><code><?php echo esc_html( $code ); ?></code></pre>
</div>
