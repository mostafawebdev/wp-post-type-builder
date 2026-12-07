<?php
/**
 * Registers the stored definitions with WordPress.
 *
 * Everything is registered on `init` at priority 5, before themes and other
 * plugins usually register their own types, and nothing is written to the
 * database: the definitions are the source of truth on every request.
 */

defined( 'ABSPATH' ) || exit;

final class Typewright_Registrar {

	/**
	 * @return void
	 */
	public static function register() {
		$definitions = Typewright_Definitions::all();

		foreach ( $definitions['types'] as $definition ) {
			register_post_type( $definition['slug'], self::post_type_args( $definition ) );
		}

		foreach ( $definitions['taxonomies'] as $definition ) {
			$object_types = self::object_types_for( $definition['slug'], $definitions['types'] );
			register_taxonomy( $definition['slug'], $object_types, self::taxonomy_args( $definition ) );
		}
	}

	/**
	 * Which post types a taxonomy is attached to, read from the type side so a
	 * taxonomy cannot drift out of sync with the types that claim it.
	 *
	 * @param string $taxonomy     Taxonomy key.
	 * @param array  $types        Stored type definitions.
	 * @return string[]
	 */
	public static function object_types_for( $taxonomy, array $types ) {
		$object_types = array();
		foreach ( $types as $type ) {
			if ( in_array( $taxonomy, $type['taxonomies'], true ) ) {
				$object_types[] = $type['slug'];
			}
		}

		// A taxonomy with no type attached still has to be registered somewhere
		// or WordPress will not show it, so it falls back to posts.
		if ( empty( $object_types ) ) {
			$object_types = array( 'post' );
		}

		return $object_types;
	}

	/**
	 * @param array $definition Stored type definition.
	 * @return array
	 */
	public static function post_type_args( array $definition ) {
		$args = array(
			'labels'          => Typewright_Labels::build( $definition['singular'], $definition['plural'] ),
			'description'     => $definition['description'],
			'public'          => (bool) $definition['public'],
			'hierarchical'    => (bool) $definition['hierarchical'],
			'show_ui'         => true,
			'show_in_menu'    => true,
			'show_in_rest'    => (bool) $definition['show_in_rest'],
			'menu_icon'       => $definition['menu_icon'],
			'supports'        => $definition['supports'],
			'has_archive'     => $definition['has_archive']
				? ( '' !== $definition['archive_slug'] ? $definition['archive_slug'] : $definition['slug'] )
				: false,
			'rewrite'         => array(
				'slug'       => '' !== $definition['rewrite_slug'] ? $definition['rewrite_slug'] : $definition['slug'],
				'with_front' => false,
			),
			'capability_type' => 'post',
			'map_meta_cap'    => true,
			'query_var'       => true,
		);

		/**
		 * Filters the arguments a stored type is registered with.
		 *
		 * @param array $args       Registration arguments.
		 * @param array $definition Stored definition.
		 */
		return apply_filters( 'typewright_post_type_args', $args, $definition );
	}

	/**
	 * @param array $definition Stored taxonomy definition.
	 * @return array
	 */
	public static function taxonomy_args( array $definition ) {
		$args = array(
			'labels'          => Typewright_Labels::build( $definition['singular'], $definition['plural'], 'taxonomy' ),
			'description'     => $definition['description'],
			'public'          => (bool) $definition['public'],
			'hierarchical'    => (bool) $definition['hierarchical'],
			'show_ui'         => true,
			'show_admin_column' => true,
			'show_in_rest'    => (bool) $definition['show_in_rest'],
			'rewrite'         => array(
				'slug'       => '' !== $definition['rewrite_slug'] ? $definition['rewrite_slug'] : $definition['slug'],
				'with_front' => false,
			),
		);

		/**
		 * Filters the arguments a stored taxonomy is registered with.
		 *
		 * @param array $args       Registration arguments.
		 * @param array $definition Stored definition.
		 */
		return apply_filters( 'typewright_taxonomy_args', $args, $definition );
	}
}
