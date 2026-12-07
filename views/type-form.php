<?php
/**
 * Add or edit a post type.
 *
 * @package Typewright
 * @var array|null $definition Stored definition, null for a new type.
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
		'supports'     => array( 'title', 'editor', 'thumbnail' ),
		'hierarchical' => false,
		'public'       => true,
		'show_in_rest' => true,
		'has_archive'  => true,
		'archive_slug' => '',
		'rewrite_slug' => '',
		'menu_icon'    => 'dashicons-admin-post',
		'taxonomies'   => array(),
	)
);

$taxonomies = Typewright_Definitions::taxonomies();
?>
<div class="wrap typewright">
	<h1><?php echo '' === $editing ? esc_html__( 'Add post type', 'typewright' ) : esc_html__( 'Edit post type', 'typewright' ); ?></h1>
	<?php Typewright_Admin::notices(); ?>

	<form method="post" action="<?php echo esc_url( Typewright_Admin::form_url( 'typewright_save_type' ) ); ?>" class="typewright-form">
		<?php echo Typewright_Admin::nonce_field( 'typewright_save_type' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<input type="hidden" name="editing" value="<?php echo esc_attr( $editing ); ?>" />

		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="typewright-singular"><?php esc_html_e( 'Singular name', 'typewright' ); ?></label></th>
				<td>
					<input name="singular" id="typewright-singular" type="text" class="regular-text" value="<?php echo esc_attr( $definition['singular'] ); ?>" placeholder="<?php esc_attr_e( 'Book', 'typewright' ); ?>" required />
					<p class="description"><?php esc_html_e( 'Used on the edit screen: "Edit Book".', 'typewright' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="typewright-plural"><?php esc_html_e( 'Plural name', 'typewright' ); ?></label></th>
				<td>
					<input name="plural" id="typewright-plural" type="text" class="regular-text" value="<?php echo esc_attr( $definition['plural'] ); ?>" placeholder="<?php esc_attr_e( 'Books', 'typewright' ); ?>" required data-typewright-slug-source />
					<p class="description"><?php esc_html_e( 'Used in the menu: "Books", "All Books", "Search Books".', 'typewright' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="typewright-slug"><?php esc_html_e( 'Key', 'typewright' ); ?></label></th>
				<td>
					<input name="slug" id="typewright-slug" type="text" class="regular-text code" value="<?php echo esc_attr( $definition['slug'] ); ?>" placeholder="book" maxlength="20" data-typewright-slug-target />
					<p class="description"><?php esc_html_e( 'Up to 20 characters, letters, numbers and underscores. Changing the key of an existing type detaches its content, so it is best left alone once there is content.', 'typewright' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Editor features', 'typewright' ); ?></th>
				<td>
					<fieldset>
						<?php foreach ( Typewright_Definitions::allowed_supports() as $support ) : ?>
							<label class="typewright-check">
								<input type="checkbox" name="supports[]" value="<?php echo esc_attr( $support ); ?>" <?php checked( in_array( $support, $definition['supports'], true ) ); ?> />
								<?php echo esc_html( $support ); ?>
							</label>
						<?php endforeach; ?>
					</fieldset>
					<p class="description"><?php esc_html_e( 'Title and editor are added back automatically if nothing is ticked.', 'typewright' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Behaviour', 'typewright' ); ?></th>
				<td>
					<label class="typewright-check"><input type="checkbox" name="public" value="1" <?php checked( $definition['public'] ); ?> /> <?php esc_html_e( 'Public, with front-end URLs', 'typewright' ); ?></label>
					<label class="typewright-check"><input type="checkbox" name="hierarchical" value="1" <?php checked( $definition['hierarchical'] ); ?> /> <?php esc_html_e( 'Hierarchical, with parent pages', 'typewright' ); ?></label>
					<label class="typewright-check"><input type="checkbox" name="show_in_rest" value="1" <?php checked( $definition['show_in_rest'] ); ?> /> <?php esc_html_e( 'Available in the REST API and the block editor', 'typewright' ); ?></label>
					<label class="typewright-check"><input type="checkbox" name="has_archive" value="1" <?php checked( $definition['has_archive'] ); ?> /> <?php esc_html_e( 'Has an archive page', 'typewright' ); ?></label>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="typewright-archive-slug"><?php esc_html_e( 'Archive URL', 'typewright' ); ?></label></th>
				<td>
					<code>/</code><input name="archive_slug" id="typewright-archive-slug" type="text" class="small-text code" value="<?php echo esc_attr( $definition['archive_slug'] ); ?>" placeholder="<?php echo esc_attr( '' !== $definition['slug'] ? $definition['slug'] : 'book' ); ?>" /><code>/</code>
					<p class="description"><?php esc_html_e( 'Leave empty to use the key.', 'typewright' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="typewright-rewrite-slug"><?php esc_html_e( 'Single URL', 'typewright' ); ?></label></th>
				<td>
					<code>/</code><input name="rewrite_slug" id="typewright-rewrite-slug" type="text" class="small-text code" value="<?php echo esc_attr( $definition['rewrite_slug'] ); ?>" placeholder="<?php echo esc_attr( '' !== $definition['slug'] ? $definition['slug'] : 'book' ); ?>" /><code>/title/</code>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="typewright-menu-icon"><?php esc_html_e( 'Menu icon', 'typewright' ); ?></label></th>
				<td>
					<input name="menu_icon" id="typewright-menu-icon" type="text" class="regular-text code" value="<?php echo esc_attr( $definition['menu_icon'] ); ?>" />
					<p class="description"><?php esc_html_e( 'A Dashicon class such as dashicons-book, or an image URL.', 'typewright' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Taxonomies', 'typewright' ); ?></th>
				<td>
					<?php if ( empty( $taxonomies ) ) : ?>
						<p class="description"><?php esc_html_e( 'No taxonomies defined yet.', 'typewright' ); ?></p>
					<?php else : ?>
						<fieldset>
							<?php foreach ( $taxonomies as $taxonomy ) : ?>
								<label class="typewright-check">
									<input type="checkbox" name="taxonomies[]" value="<?php echo esc_attr( $taxonomy['slug'] ); ?>" <?php checked( in_array( $taxonomy['slug'], $definition['taxonomies'], true ) ); ?> />
									<?php echo esc_html( $taxonomy['plural'] ); ?> <code><?php echo esc_html( $taxonomy['slug'] ); ?></code>
								</label>
							<?php endforeach; ?>
						</fieldset>
					<?php endif; ?>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="typewright-description"><?php esc_html_e( 'Description', 'typewright' ); ?></label></th>
				<td><textarea name="description" id="typewright-description" class="large-text" rows="2"><?php echo esc_textarea( $definition['description'] ); ?></textarea></td>
			</tr>
		</table>

		<p class="submit">
			<button type="submit" class="button button-primary"><?php echo '' === $editing ? esc_html__( 'Create post type', 'typewright' ) : esc_html__( 'Save changes', 'typewright' ); ?></button>
			<a class="button" href="<?php echo esc_url( Typewright_Admin::page_url() ); ?>"><?php esc_html_e( 'Cancel', 'typewright' ); ?></a>
		</p>
	</form>
</div>
