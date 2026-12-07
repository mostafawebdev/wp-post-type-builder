<?php
/**
 * Add or edit a taxonomy.
 *
 * @package Typewright
 * @var array|null $definition Stored definition, null for a new taxonomy.
 * @var string     $editing    Key being edited.
 */

defined( 'ABSPATH' ) || exit;

$definition = wp_parse_args(
	is_array( $definition ) ? $definition : array(),
	array(
		'slug'         => '',
		'singular'     => '',
		'plural'       => '',
		'description'  => '',
		'hierarchical' => true,
		'public'       => true,
		'show_in_rest' => true,
		'rewrite_slug' => '',
	)
);
?>
<div class="wrap typewright">
	<h1><?php echo '' === $editing ? esc_html__( 'Add taxonomy', 'typewright' ) : esc_html__( 'Edit taxonomy', 'typewright' ); ?></h1>
	<?php Typewright_Admin::notices(); ?>

	<form method="post" action="<?php echo esc_url( Typewright_Admin::form_url( 'typewright_save_taxonomy' ) ); ?>" class="typewright-form">
		<?php echo Typewright_Admin::nonce_field( 'typewright_save_taxonomy' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<input type="hidden" name="editing" value="<?php echo esc_attr( $editing ); ?>" />

		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="typewright-singular"><?php esc_html_e( 'Singular name', 'typewright' ); ?></label></th>
				<td><input name="singular" id="typewright-singular" type="text" class="regular-text" value="<?php echo esc_attr( $definition['singular'] ); ?>" placeholder="<?php esc_attr_e( 'Genre', 'typewright' ); ?>" required /></td>
			</tr>
			<tr>
				<th scope="row"><label for="typewright-plural"><?php esc_html_e( 'Plural name', 'typewright' ); ?></label></th>
				<td><input name="plural" id="typewright-plural" type="text" class="regular-text" value="<?php echo esc_attr( $definition['plural'] ); ?>" placeholder="<?php esc_attr_e( 'Genres', 'typewright' ); ?>" required data-typewright-slug-source /></td>
			</tr>
			<tr>
				<th scope="row"><label for="typewright-slug"><?php esc_html_e( 'Key', 'typewright' ); ?></label></th>
				<td>
					<input name="slug" id="typewright-slug" type="text" class="regular-text code" value="<?php echo esc_attr( $definition['slug'] ); ?>" placeholder="genre" maxlength="20" data-typewright-slug-target />
					<p class="description"><?php esc_html_e( 'Attach it to a post type on that type\'s edit screen.', 'typewright' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Behaviour', 'typewright' ); ?></th>
				<td>
					<label class="typewright-check"><input type="checkbox" name="hierarchical" value="1" <?php checked( $definition['hierarchical'] ); ?> /> <?php esc_html_e( 'Hierarchical, like categories', 'typewright' ); ?></label>
					<label class="typewright-check"><input type="checkbox" name="public" value="1" <?php checked( $definition['public'] ); ?> /> <?php esc_html_e( 'Public, with front-end URLs', 'typewright' ); ?></label>
					<label class="typewright-check"><input type="checkbox" name="show_in_rest" value="1" <?php checked( $definition['show_in_rest'] ); ?> /> <?php esc_html_e( 'Available in the REST API and the block editor', 'typewright' ); ?></label>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="typewright-rewrite-slug"><?php esc_html_e( 'URL', 'typewright' ); ?></label></th>
				<td><code>/</code><input name="rewrite_slug" id="typewright-rewrite-slug" type="text" class="small-text code" value="<?php echo esc_attr( $definition['rewrite_slug'] ); ?>" placeholder="<?php echo esc_attr( '' !== $definition['slug'] ? $definition['slug'] : 'genre' ); ?>" /><code>/term/</code></td>
			</tr>
			<tr>
				<th scope="row"><label for="typewright-description"><?php esc_html_e( 'Description', 'typewright' ); ?></label></th>
				<td><textarea name="description" id="typewright-description" class="large-text" rows="2"><?php echo esc_textarea( $definition['description'] ); ?></textarea></td>
			</tr>
		</table>

		<p class="submit">
			<button type="submit" class="button button-primary"><?php echo '' === $editing ? esc_html__( 'Create taxonomy', 'typewright' ) : esc_html__( 'Save changes', 'typewright' ); ?></button>
			<a class="button" href="<?php echo esc_url( Typewright_Admin::page_url() ); ?>"><?php esc_html_e( 'Cancel', 'typewright' ); ?></a>
		</p>
	</form>
</div>
