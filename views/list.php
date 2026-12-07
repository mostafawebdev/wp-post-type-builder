<?php
/**
 * The definitions screen.
 *
 * @package Typewright
 * @var array $types      Stored post type definitions.
 * @var array $taxonomies Stored taxonomy definitions.
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="wrap typewright">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Typewright', 'typewright' ); ?></h1>
	<a href="<?php echo esc_url( Typewright_Admin::page_url( array( 'view' => 'type' ) ) ); ?>" class="page-title-action"><?php esc_html_e( 'Add new type', 'typewright' ); ?></a>
	<a href="<?php echo esc_url( Typewright_Admin::page_url( array( 'view' => 'taxonomy' ) ) ); ?>" class="page-title-action"><?php esc_html_e( 'Add new taxonomy', 'typewright' ); ?></a>
	<a href="<?php echo esc_url( Typewright_Admin::page_url( array( 'view' => 'export' ) ) ); ?>" class="page-title-action"><?php esc_html_e( 'Export as PHP', 'typewright' ); ?></a>
	<hr class="wp-header-end" />

	<?php Typewright_Admin::notices(); ?>

	<p class="typewright-intro">
		<?php esc_html_e( 'Post types and taxonomies registered here are registered on every request from the definitions below, so nothing is written to the database and deactivating the plugin removes them cleanly. When a definition has settled, export it to PHP and keep it in code.', 'typewright' ); ?>
	</p>

	<h2><?php esc_html_e( 'Post types', 'typewright' ); ?></h2>
	<?php if ( empty( $types ) ) : ?>
		<p class="typewright-empty"><?php esc_html_e( 'No post types yet. A post type is the shape of a piece of content: a book, a recipe, a job listing.', 'typewright' ); ?></p>
	<?php else : ?>
		<table class="wp-list-table widefat fixed striped typewright-table">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Name', 'typewright' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Key', 'typewright' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Supports', 'typewright' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Taxonomies', 'typewright' ); ?></th>
					<th scope="col"><?php esc_html_e( 'REST', 'typewright' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Archive', 'typewright' ); ?></th>
					<th scope="col" class="typewright-actions"><?php esc_html_e( 'Actions', 'typewright' ); ?></th>
				</tr>
			</thead>
			<tbody>
			<?php foreach ( $types as $type ) : ?>
				<tr>
					<td>
						<strong><?php echo esc_html( $type['plural'] ); ?></strong>
						<div class="typewright-muted"><?php echo esc_html( $type['singular'] ); ?></div>
					</td>
					<td><code><?php echo esc_html( $type['slug'] ); ?></code></td>
					<td><?php echo esc_html( implode( ', ', $type['supports'] ) ); ?></td>
					<td>
						<?php
						echo esc_html(
							empty( $type['taxonomies'] )
								? __( 'None', 'typewright' )
								: implode( ', ', $type['taxonomies'] )
						);
						?>
					</td>
					<td><?php echo $type['show_in_rest'] ? esc_html__( 'Yes', 'typewright' ) : esc_html__( 'No', 'typewright' ); ?></td>
					<td>
						<?php
						if ( $type['has_archive'] ) {
							echo '<code>/' . esc_html( '' !== $type['archive_slug'] ? $type['archive_slug'] : $type['slug'] ) . '/</code>';
						} else {
							esc_html_e( 'No', 'typewright' );
						}
						?>
					</td>
					<td class="typewright-actions">
						<a class="button button-small" href="<?php echo esc_url( Typewright_Admin::page_url( array( 'view' => 'type', 'type' => $type['slug'] ) ) ); ?>"><?php esc_html_e( 'Edit', 'typewright' ); ?></a>
						<form method="post" action="<?php echo esc_url( Typewright_Admin::form_url( 'typewright_delete' ) ); ?>" class="typewright-inline" data-typewright-confirm="<?php echo esc_attr( sprintf( /* translators: %s: plural name. */ __( 'Remove %s? The content stays in the database but disappears from the admin.', 'typewright' ), $type['plural'] ) ); ?>">
							<?php echo Typewright_Admin::nonce_field( 'typewright_delete' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<input type="hidden" name="slug" value="<?php echo esc_attr( $type['slug'] ); ?>" />
							<input type="hidden" name="kind" value="post_type" />
							<button type="submit" class="button button-small typewright-danger"><?php esc_html_e( 'Remove', 'typewright' ); ?></button>
						</form>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>

	<h2><?php esc_html_e( 'Taxonomies', 'typewright' ); ?></h2>
	<?php if ( empty( $taxonomies ) ) : ?>
		<p class="typewright-empty"><?php esc_html_e( 'No taxonomies yet. A taxonomy groups content: a genre, a region, a skill.', 'typewright' ); ?></p>
	<?php else : ?>
		<table class="wp-list-table widefat fixed striped typewright-table">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Name', 'typewright' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Key', 'typewright' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Structure', 'typewright' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Attached to', 'typewright' ); ?></th>
					<th scope="col" class="typewright-actions"><?php esc_html_e( 'Actions', 'typewright' ); ?></th>
				</tr>
			</thead>
			<tbody>
			<?php foreach ( $taxonomies as $taxonomy ) : ?>
				<?php $attached = Typewright_Registrar::object_types_for( $taxonomy['slug'], $types ); ?>
				<tr>
					<td>
						<strong><?php echo esc_html( $taxonomy['plural'] ); ?></strong>
						<div class="typewright-muted"><?php echo esc_html( $taxonomy['singular'] ); ?></div>
					</td>
					<td><code><?php echo esc_html( $taxonomy['slug'] ); ?></code></td>
					<td><?php echo $taxonomy['hierarchical'] ? esc_html__( 'Hierarchical', 'typewright' ) : esc_html__( 'Tags', 'typewright' ); ?></td>
					<td><code><?php echo esc_html( implode( ', ', $attached ) ); ?></code></td>
					<td class="typewright-actions">
						<a class="button button-small" href="<?php echo esc_url( Typewright_Admin::page_url( array( 'view' => 'taxonomy', 'taxonomy' => $taxonomy['slug'] ) ) ); ?>"><?php esc_html_e( 'Edit', 'typewright' ); ?></a>
						<form method="post" action="<?php echo esc_url( Typewright_Admin::form_url( 'typewright_delete' ) ); ?>" class="typewright-inline" data-typewright-confirm="<?php echo esc_attr( sprintf( /* translators: %s: plural name. */ __( 'Remove %s?', 'typewright' ), $taxonomy['plural'] ) ); ?>">
							<?php echo Typewright_Admin::nonce_field( 'typewright_delete' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<input type="hidden" name="slug" value="<?php echo esc_attr( $taxonomy['slug'] ); ?>" />
							<input type="hidden" name="kind" value="taxonomy" />
							<button type="submit" class="button button-small typewright-danger"><?php esc_html_e( 'Remove', 'typewright' ); ?></button>
						</form>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
</div>
