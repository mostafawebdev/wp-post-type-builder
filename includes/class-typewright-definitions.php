<?php
/**
 * The definition store.
 *
 * Everything the plugin knows lives in one option, as two lists: post types and
 * taxonomies. No custom tables, so deactivating the plugin never leaves orphaned
 * rows behind and the definitions can be exported to code at any time.
 */

defined( 'ABSPATH' ) || exit;

final class Typewright_Definitions {

	const OPTION = 'typewright_definitions';

	/**
	 * Post types WordPress already owns. Registering over one of these breaks
	 * the admin, the REST API or the media library, so they are refused.
	 *
	 * @return string[]
	 */
	public static function reserved_post_types() {
		return array(
			'post', 'page', 'attachment', 'revision', 'nav_menu_item',
			'custom_css', 'customize_changeset', 'oembed_cache', 'user_request',
			'wp_block', 'wp_template', 'wp_template_part', 'wp_global_styles',
			'wp_navigation', 'wp_font_family', 'wp_font_face', 'action', 'author',
			'order', 'theme', 'type',
		);
	}

	/**
	 * Taxonomies WordPress owns, plus the ones its post types reserve.
	 *
	 * @return string[]
	 */
	public static function reserved_taxonomies() {
		return array(
			'category', 'post_tag', 'nav_menu', 'link_category', 'post_format',
			'wp_theme', 'wp_template_part_area', 'wp_pattern_category',
		);
	}

	/**
	 * Both lists, because a post type and a taxonomy cannot share a name.
	 *
	 * @return string[]
	 */
	public static function reserved_slugs() {
		return array_merge( self::reserved_post_types(), self::reserved_taxonomies() );
	}

	/**
	 * @return string[]
	 */
	public static function allowed_supports() {
		return array(
			'title', 'editor', 'author', 'thumbnail', 'excerpt',
			'trackbacks', 'custom-fields', 'comments', 'revisions',
			'page-attributes', 'post-formats',
		);
	}

	/**
	 * The stored definitions, normalised to the shape the rest of the plugin expects.
	 *
	 * @return array{types: array<string,array>, taxonomies: array<string,array>}
	 */
	public static function all() {
		$stored = get_option( self::OPTION, array() );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}

		return array(
			'types'      => isset( $stored['types'] ) && is_array( $stored['types'] ) ? $stored['types'] : array(),
			'taxonomies' => isset( $stored['taxonomies'] ) && is_array( $stored['taxonomies'] ) ? $stored['taxonomies'] : array(),
		);
	}

	/**
	 * @return array<string,array>
	 */
	public static function types() {
		$all = self::all();
		return $all['types'];
	}

	/**
	 * @return array<string,array>
	 */
	public static function taxonomies() {
		$all = self::all();
		return $all['taxonomies'];
	}

	/**
	 * @param string $slug Post type key.
	 * @return array|null
	 */
	public static function get_type( $slug ) {
		$types = self::types();
		return isset( $types[ $slug ] ) ? $types[ $slug ] : null;
	}

	/**
	 * @param string $slug Taxonomy key.
	 * @return array|null
	 */
	public static function get_taxonomy( $slug ) {
		$taxonomies = self::taxonomies();
		return isset( $taxonomies[ $slug ] ) ? $taxonomies[ $slug ] : null;
	}

	/**
	 * Turn whatever was typed into a legal post type or taxonomy key.
	 *
	 * WordPress caps both at 20 characters and they are used in SQL, in
	 * capability names and in the REST route, so this is deliberately strict.
	 *
	 * @param string $raw Raw input.
	 * @return string
	 */
	public static function sanitize_slug( $raw ) {
		$slug = strtolower( (string) $raw );
		$slug = str_replace( array( ' ', '-', '/' ), '_', $slug );
		$slug = preg_replace( '/[^a-z0-9_]/', '', $slug );
		$slug = preg_replace( '/_+/', '_', $slug );
		$slug = trim( (string) $slug, '_' );

		if ( strlen( $slug ) > 20 ) {
			$slug = rtrim( substr( $slug, 0, 20 ), '_' );
		}

		// A key has to start with a letter: WordPress prefixes capability names
		// with the key, and a leading digit produces unreadable capabilities.
		if ( '' !== $slug && ! preg_match( '/^[a-z]/', $slug ) ) {
			$slug = 't_' . $slug;
			$slug = substr( $slug, 0, 20 );
		}

		return $slug;
	}

	/**
	 * @param string $slug     Sanitised key.
	 * @param string $kind     "post_type" or "taxonomy".
	 * @param string $editing  The key being edited, which may keep its own name.
	 * @return true|WP_Error
	 */
	public static function validate_slug( $slug, $kind = 'post_type', $editing = '' ) {
		if ( '' === $slug ) {
			return new WP_Error( 'empty_slug', __( 'A key is required.', 'typewright' ) );
		}

		if ( in_array( $slug, self::reserved_slugs(), true ) ) {
			return new WP_Error(
				'reserved_slug',
				sprintf(
					/* translators: %s: post type or taxonomy key. */
					__( '"%s" is used by WordPress itself. Pick another key.', 'typewright' ),
					$slug
				)
			);
		}

		// A key this plugin already stores is allowed to be re-saved even though
		// it is registered on this request, which is what editing looks like.
		$own_types      = array_keys( self::types() );
		$own_taxonomies = array_keys( self::taxonomies() );

		if ( 'post_type' === $kind && $slug !== $editing && ! in_array( $slug, $own_types, true ) && post_type_exists( $slug ) ) {
			return new WP_Error(
				'post_type_exists',
				sprintf(
					/* translators: %s: post type key. */
					__( 'A post type with the key "%s" is already registered by another plugin or theme.', 'typewright' ),
					$slug
				)
			);
		}

		if ( 'taxonomy' === $kind && $slug !== $editing && ! in_array( $slug, $own_taxonomies, true ) && taxonomy_exists( $slug ) ) {
			return new WP_Error(
				'taxonomy_exists',
				sprintf(
					/* translators: %s: taxonomy key. */
					__( 'A taxonomy with the key "%s" is already registered by another plugin or theme.', 'typewright' ),
					$slug
				)
			);
		}

		// Post types and taxonomies share a namespace in WordPress.
		if ( 'post_type' === $kind && taxonomy_exists( $slug ) ) {
			return new WP_Error(
				'slug_taken_by_taxonomy',
				sprintf(
					/* translators: %s: key. */
					__( '"%s" is already the key of a taxonomy. Post types and taxonomies cannot share a key.', 'typewright' ),
					$slug
				)
			);
		}

		if ( 'taxonomy' === $kind && post_type_exists( $slug ) ) {
			return new WP_Error(
				'slug_taken_by_post_type',
				sprintf(
					/* translators: %s: key. */
					__( '"%s" is already the key of a post type. Post types and taxonomies cannot share a key.', 'typewright' ),
					$slug
				)
			);
		}

		return true;
	}

	/**
	 * Clean one submitted type into a definition.
	 *
	 * @param array  $input   Unslashed form input.
	 * @param string $editing Key being edited, empty for a new type.
	 * @return array|WP_Error
	 */
	public static function sanitize_type( array $input, $editing = '' ) {
		$slug     = self::sanitize_slug( isset( $input['slug'] ) ? $input['slug'] : '' );
		$singular = self::sanitize_label( isset( $input['singular'] ) ? $input['singular'] : '' );
		$plural   = self::sanitize_label( isset( $input['plural'] ) ? $input['plural'] : '' );

		$valid = self::validate_slug( $slug, 'post_type', $editing );
		if ( is_wp_error( $valid ) ) {
			return $valid;
		}

		if ( '' === $singular || '' === $plural ) {
			return new WP_Error( 'missing_label', __( 'A singular and a plural name are both required.', 'typewright' ) );
		}

		$supports = array();
		$posted   = isset( $input['supports'] ) && is_array( $input['supports'] ) ? $input['supports'] : array();
		foreach ( self::allowed_supports() as $support ) {
			if ( in_array( $support, $posted, true ) ) {
				$supports[] = $support;
			}
		}
		if ( empty( $supports ) ) {
			$supports = array( 'title', 'editor' );
		}

		$taxonomies = array();
		$posted_tax = isset( $input['taxonomies'] ) && is_array( $input['taxonomies'] ) ? $input['taxonomies'] : array();
		foreach ( array_keys( self::taxonomies() ) as $known ) {
			if ( in_array( $known, $posted_tax, true ) ) {
				$taxonomies[] = $known;
			}
		}

		$archive_slug = self::sanitize_slug( isset( $input['archive_slug'] ) ? $input['archive_slug'] : '' );
		$rewrite_slug = self::sanitize_slug( isset( $input['rewrite_slug'] ) ? $input['rewrite_slug'] : '' );
		$icon         = isset( $input['menu_icon'] ) ? trim( (string) $input['menu_icon'] ) : '';
		if ( '' !== $icon && ! preg_match( '/^(dashicons-[a-z0-9-]+|data:image\/|https?:\/\/)/', $icon ) ) {
			$icon = 'dashicons-admin-post';
		}

		return array(
			'slug'         => $slug,
			'singular'     => $singular,
			'plural'       => $plural,
			'description'  => isset( $input['description'] ) ? sanitize_text_field( (string) $input['description'] ) : '',
			'supports'     => $supports,
			'hierarchical' => ! empty( $input['hierarchical'] ),
			'public'       => ! empty( $input['public'] ),
			'show_in_rest' => ! empty( $input['show_in_rest'] ),
			'has_archive'  => ! empty( $input['has_archive'] ),
			'archive_slug' => $archive_slug,
			'rewrite_slug' => $rewrite_slug,
			'menu_icon'    => '' === $icon ? 'dashicons-admin-post' : $icon,
			'taxonomies'   => $taxonomies,
		);
	}

	/**
	 * Clean one submitted taxonomy into a definition.
	 *
	 * @param array  $input   Unslashed form input.
	 * @param string $editing Key being edited, empty for a new taxonomy.
	 * @return array|WP_Error
	 */
	public static function sanitize_taxonomy( array $input, $editing = '' ) {
		$slug     = self::sanitize_slug( isset( $input['slug'] ) ? $input['slug'] : '' );
		$singular = self::sanitize_label( isset( $input['singular'] ) ? $input['singular'] : '' );
		$plural   = self::sanitize_label( isset( $input['plural'] ) ? $input['plural'] : '' );

		$valid = self::validate_slug( $slug, 'taxonomy', $editing );
		if ( is_wp_error( $valid ) ) {
			return $valid;
		}

		if ( '' === $singular || '' === $plural ) {
			return new WP_Error( 'missing_label', __( 'A singular and a plural name are both required.', 'typewright' ) );
		}

		return array(
			'slug'         => $slug,
			'singular'     => $singular,
			'plural'       => $plural,
			'description'  => isset( $input['description'] ) ? sanitize_text_field( (string) $input['description'] ) : '',
			'hierarchical' => ! empty( $input['hierarchical'] ),
			'public'       => ! empty( $input['public'] ),
			'show_in_rest' => ! empty( $input['show_in_rest'] ),
			'rewrite_slug' => self::sanitize_slug( isset( $input['rewrite_slug'] ) ? $input['rewrite_slug'] : '' ),
		);
	}

	/**
	 * @param string $raw Raw label.
	 * @return string
	 */
	public static function sanitize_label( $raw ) {
		$label = sanitize_text_field( (string) $raw );
		return trim( preg_replace( '/\s+/', ' ', $label ) );
	}

	/**
	 * Create or update a post type definition.
	 *
	 * @param array  $input   Form input.
	 * @param string $editing Key being edited.
	 * @return array|WP_Error The saved definition.
	 */
	public static function save_type( array $input, $editing = '' ) {
		$definition = self::sanitize_type( $input, $editing );
		if ( is_wp_error( $definition ) ) {
			return $definition;
		}

		$all = self::all();

		// Renaming a key is a new key plus a removal of the old one, and the new
		// key must not collide with a definition that is already stored.
		if ( '' !== $editing && $editing !== $definition['slug'] ) {
			unset( $all['types'][ $editing ] );
		}

		$all['types'][ $definition['slug'] ] = $definition;
		ksort( $all['types'] );

		update_option( self::OPTION, $all, false );

		// A type that is no longer assigned to a taxonomy should not stay in it.
		self::prune_taxonomy_assignments( $all );

		return $definition;
	}

	/**
	 * Create or update a taxonomy definition.
	 *
	 * @param array  $input   Form input.
	 * @param string $editing Key being edited.
	 * @return array|WP_Error The saved definition.
	 */
	public static function save_taxonomy( array $input, $editing = '' ) {
		$definition = self::sanitize_taxonomy( $input, $editing );
		if ( is_wp_error( $definition ) ) {
			return $definition;
		}

		$all = self::all();

		if ( '' !== $editing && $editing !== $definition['slug'] ) {
			unset( $all['taxonomies'][ $editing ] );
			foreach ( $all['types'] as $key => $type ) {
				$all['types'][ $key ]['taxonomies'] = array_values(
					array_diff( $type['taxonomies'], array( $editing ) )
				);
			}
		}

		$all['taxonomies'][ $definition['slug'] ] = $definition;
		ksort( $all['taxonomies'] );

		update_option( self::OPTION, $all, false );

		return $definition;
	}

	/**
	 * @param string $slug Post type key.
	 * @return bool
	 */
	public static function delete_type( $slug ) {
		$all = self::all();
		if ( ! isset( $all['types'][ $slug ] ) ) {
			return false;
		}

		unset( $all['types'][ $slug ] );
		update_option( self::OPTION, $all, false );

		return true;
	}

	/**
	 * @param string $slug Taxonomy key.
	 * @return bool
	 */
	public static function delete_taxonomy( $slug ) {
		$all = self::all();
		if ( ! isset( $all['taxonomies'][ $slug ] ) ) {
			return false;
		}

		unset( $all['taxonomies'][ $slug ] );
		foreach ( $all['types'] as $key => $type ) {
			$all['types'][ $key ]['taxonomies'] = array_values( array_diff( $type['taxonomies'], array( $slug ) ) );
		}
		update_option( self::OPTION, $all, false );

		return true;
	}

	/**
	 * @param array $all Definitions.
	 * @return void
	 */
	private static function prune_taxonomy_assignments( array $all ) {
		$changed = false;
		foreach ( $all['types'] as $key => $type ) {
			$known = array_values( array_intersect( $type['taxonomies'], array_keys( $all['taxonomies'] ) ) );
			if ( $known !== $type['taxonomies'] ) {
				$all['types'][ $key ]['taxonomies'] = $known;
				$changed                            = true;
			}
		}

		if ( $changed ) {
			update_option( self::OPTION, $all, false );
		}
	}

	/**
	 * @return void
	 */
	public static function reset() {
		delete_option( self::OPTION );
	}
}
