<?php
/**
 * Labels, built from two words the user typed.
 *
 * WordPress needs about twenty labels per post type. Writing them by hand is
 * where most custom post types end up half-translated or stuck saying "Posts".
 * They are all derived from the singular and plural name here, in one place, so
 * a rename in the admin renames every string on every screen.
 */

defined( 'ABSPATH' ) || exit;

final class Typewright_Labels {

	/**
	 * @param string $singular Singular name, already sanitised.
	 * @param string $plural   Plural name, already sanitised.
	 * @param string $kind     "post_type" or "taxonomy".
	 * @return array<string,string>
	 */
	public static function build( $singular, $plural, $kind = 'post_type' ) {
		if ( 'taxonomy' === $kind ) {
			return self::taxonomy_labels( $singular, $plural );
		}

		return self::post_type_labels( $singular, $plural );
	}

	/**
	 * @param string $singular Singular name.
	 * @param string $plural   Plural name.
	 * @return array<string,string>
	 */
	private static function post_type_labels( $singular, $plural ) {
		return array(
			'name'                     => $plural,
			'singular_name'            => $singular,
			'menu_name'                => $plural,
			'all_items'                => sprintf(
				/* translators: %s: plural post type name. */
				__( 'All %s', 'typewright' ),
				$plural
			),
			'add_new'                  => __( 'Add new', 'typewright' ),
			'add_new_item'             => sprintf(
				/* translators: %s: singular post type name. */
				__( 'Add new %s', 'typewright' ),
				$singular
			),
			'edit_item'                => sprintf(
				/* translators: %s: singular post type name. */
				__( 'Edit %s', 'typewright' ),
				$singular
			),
			'new_item'                 => sprintf(
				/* translators: %s: singular post type name. */
				__( 'New %s', 'typewright' ),
				$singular
			),
			'view_item'                => sprintf(
				/* translators: %s: singular post type name. */
				__( 'View %s', 'typewright' ),
				$singular
			),
			'view_items'               => sprintf(
				/* translators: %s: plural post type name. */
				__( 'View %s', 'typewright' ),
				$plural
			),
			'search_items'             => sprintf(
				/* translators: %s: plural post type name. */
				__( 'Search %s', 'typewright' ),
				$plural
			),
			'not_found'                => sprintf(
				/* translators: %s: plural post type name. */
				__( 'No %s found', 'typewright' ),
				strtolower( $plural )
			),
			'not_found_in_trash'       => sprintf(
				/* translators: %s: plural post type name. */
				__( 'No %s found in the trash', 'typewright' ),
				strtolower( $plural )
			),
			'parent_item_colon'        => sprintf(
				/* translators: %s: singular post type name. */
				__( 'Parent %s:', 'typewright' ),
				$singular
			),
			'archives'                 => sprintf(
				/* translators: %s: singular post type name. */
				__( '%s archive', 'typewright' ),
				$singular
			),
			'attributes'               => sprintf(
				/* translators: %s: singular post type name. */
				__( '%s attributes', 'typewright' ),
				$singular
			),
			'featured_image'           => __( 'Featured image', 'typewright' ),
			'set_featured_image'       => __( 'Set featured image', 'typewright' ),
			'remove_featured_image'    => __( 'Remove featured image', 'typewright' ),
			'use_featured_image'       => __( 'Use as featured image', 'typewright' ),
			'insert_into_item'         => sprintf(
				/* translators: %s: singular post type name, lower case. */
				__( 'Insert into %s', 'typewright' ),
				strtolower( $singular )
			),
			'uploaded_to_this_item'    => sprintf(
				/* translators: %s: singular post type name, lower case. */
				__( 'Uploaded to this %s', 'typewright' ),
				strtolower( $singular )
			),
			'filter_items_list'        => sprintf(
				/* translators: %s: plural post type name, lower case. */
				__( 'Filter %s list', 'typewright' ),
				strtolower( $plural )
			),
			'items_list_navigation'    => sprintf(
				/* translators: %s: plural post type name, lower case. */
				__( '%s list navigation', 'typewright' ),
				strtolower( $plural )
			),
			'items_list'               => sprintf(
				/* translators: %s: plural post type name. */
				__( '%s list', 'typewright' ),
				$plural
			),
			'item_published'           => sprintf(
				/* translators: %s: singular post type name. */
				__( '%s published', 'typewright' ),
				$singular
			),
			'item_updated'             => sprintf(
				/* translators: %s: singular post type name. */
				__( '%s updated', 'typewright' ),
				$singular
			),
		);
	}

	/**
	 * @param string $singular Singular name.
	 * @param string $plural   Plural name.
	 * @return array<string,string>
	 */
	private static function taxonomy_labels( $singular, $plural ) {
		return array(
			'name'                       => $plural,
			'singular_name'              => $singular,
			'menu_name'                  => $plural,
			'all_items'                  => sprintf(
				/* translators: %s: plural taxonomy name. */
				__( 'All %s', 'typewright' ),
				$plural
			),
			'edit_item'                  => sprintf(
				/* translators: %s: singular taxonomy name. */
				__( 'Edit %s', 'typewright' ),
				$singular
			),
			'view_item'                  => sprintf(
				/* translators: %s: singular taxonomy name. */
				__( 'View %s', 'typewright' ),
				$singular
			),
			'update_item'                => sprintf(
				/* translators: %s: singular taxonomy name. */
				__( 'Update %s', 'typewright' ),
				$singular
			),
			'add_new_item'               => sprintf(
				/* translators: %s: singular taxonomy name. */
				__( 'Add new %s', 'typewright' ),
				$singular
			),
			'new_item_name'              => sprintf(
				/* translators: %s: singular taxonomy name. */
				__( 'New %s name', 'typewright' ),
				$singular
			),
			'parent_item'                => sprintf(
				/* translators: %s: singular taxonomy name. */
				__( 'Parent %s', 'typewright' ),
				$singular
			),
			'parent_item_colon'          => sprintf(
				/* translators: %s: singular taxonomy name. */
				__( 'Parent %s:', 'typewright' ),
				$singular
			),
			'search_items'               => sprintf(
				/* translators: %s: plural taxonomy name. */
				__( 'Search %s', 'typewright' ),
				$plural
			),
			'popular_items'              => sprintf(
				/* translators: %s: plural taxonomy name. */
				__( 'Popular %s', 'typewright' ),
				$plural
			),
			'separate_items_with_commas' => sprintf(
				/* translators: %s: plural taxonomy name, lower case. */
				__( 'Separate %s with commas', 'typewright' ),
				strtolower( $plural )
			),
			'add_or_remove_items'        => sprintf(
				/* translators: %s: plural taxonomy name, lower case. */
				__( 'Add or remove %s', 'typewright' ),
				strtolower( $plural )
			),
			'choose_from_most_used'      => sprintf(
				/* translators: %s: plural taxonomy name, lower case. */
				__( 'Choose from the most used %s', 'typewright' ),
				strtolower( $plural )
			),
			'not_found'                  => sprintf(
				/* translators: %s: plural taxonomy name, lower case. */
				__( 'No %s found', 'typewright' ),
				strtolower( $plural )
			),
			'no_terms'                   => sprintf(
				/* translators: %s: plural taxonomy name, lower case. */
				__( 'No %s', 'typewright' ),
				strtolower( $plural )
			),
			'items_list_navigation'      => sprintf(
				/* translators: %s: plural taxonomy name, lower case. */
				__( '%s list navigation', 'typewright' ),
				strtolower( $plural )
			),
			'items_list'                 => sprintf(
				/* translators: %s: plural taxonomy name. */
				__( '%s list', 'typewright' ),
				$plural
			),
			'back_to_items'              => sprintf(
				/* translators: %s: plural taxonomy name. */
				__( 'Back to %s', 'typewright' ),
				$plural
			),
		);
	}
}
