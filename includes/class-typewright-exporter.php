<?php
/**
 * Turns the stored definitions into a PHP file.
 *
 * The export exists because the admin is the right place to try a post type and
 * the wrong place to keep one forever: the definitions belong in code, where
 * they are reviewed, versioned and deployed. The generated file is plain
 * WordPress API calls with no dependency on this plugin, and the labels are
 * written out in full rather than rebuilt, so deleting the plugin later changes
 * nothing about the site.
 */

defined( 'ABSPATH' ) || exit;

final class Typewright_Exporter {

	/**
	 * A complete PHP file, ready to save as a plugin or paste into functions.php.
	 *
	 * @param string $date Date stamp for the header comment.
	 * @return string
	 */
	public static function export( $date = '' ) {
		if ( '' === $date ) {
			$date = gmdate( 'Y-m-d' );
		}

		$definitions = Typewright_Definitions::all();
		$lines       = array();
		$lines[]     = '<?php';
		$lines[]     = '/**';
		$lines[]     = ' * Post types and taxonomies exported from Typewright on ' . $date . '.';
		$lines[]     = ' *';
		$lines[]     = ' * Save this as a small plugin (or paste it into functions.php), then delete the';
		$lines[]     = ' * definitions in Typewright so nothing is registered twice.';
		$lines[]     = ' */';
		$lines[]     = '';
		$lines[]     = "add_action( 'init', function () {";

		foreach ( $definitions['types'] as $definition ) {
			$args    = Typewright_Registrar::post_type_args( $definition );
			$lines[] = "\tregister_post_type( " . self::string( $definition['slug'] ) . ', ' . self::dump( $args, 1 ) . ' );';
			$lines[] = '';
		}

		foreach ( $definitions['taxonomies'] as $definition ) {
			$args         = Typewright_Registrar::taxonomy_args( $definition );
			$object_types = Typewright_Registrar::object_types_for( $definition['slug'], $definitions['types'] );
			$lines[]      = "\tregister_taxonomy( " . self::string( $definition['slug'] ) . ', ' . self::dump( $object_types, 1 ) . ', ' . self::dump( $args, 1 ) . ' );';
			$lines[]      = '';
		}

		if ( empty( $definitions['types'] ) && empty( $definitions['taxonomies'] ) ) {
			$lines[] = "\t// Nothing to export yet.";
			$lines[] = '';
		}

		$lines[] = '} );';
		$lines[] = '';

		return implode( "\n", $lines );
	}

	/**
	 * Short array syntax, indented, one key per line, keys left unquoted when
	 * they are plain identifiers. Written here rather than var_export() because
	 * the output is read by people.
	 *
	 * @param mixed $value  Value to dump.
	 * @param int   $depth  Current depth, used for indentation.
	 * @return string
	 */
	public static function dump( $value, $depth = 0 ) {
		$indent = str_repeat( "\t", $depth );

		if ( is_array( $value ) ) {
			if ( empty( $value ) ) {
				return 'array()';
			}

			$is_list = array_keys( $value ) === range( 0, count( $value ) - 1 );
			$inner   = $indent . "\t";
			$parts   = array();

			foreach ( $value as $key => $item ) {
				if ( $is_list ) {
					$parts[] = $inner . self::dump( $item, $depth + 1 );
					continue;
				}

				// Keys are always quoted: several WordPress argument names are PHP
				// reserved words ("public", "static", "class"), and a bare reserved
				// word is a parse error in an array literal.
				$parts[] = $inner . self::string( (string) $key ) . ' => ' . self::dump( $item, $depth + 1 );
			}

			return "array(\n" . implode( ",\n", $parts ) . ",\n" . $indent . ')';
		}

		if ( is_bool( $value ) ) {
			return $value ? 'true' : 'false';
		}

		if ( null === $value ) {
			return 'null';
		}

		if ( is_int( $value ) || is_float( $value ) ) {
			return (string) $value;
		}

		return self::string( (string) $value );
	}

	/**
	 * Single quoted PHP string. Single quotes are used because they are the only
	 * form where nothing inside the string is interpreted, and the two characters
	 * that still need escaping are handled here.
	 *
	 * @param string $value Raw value.
	 * @return string
	 */
	public static function string( $value ) {
		return "'" . str_replace( array( '\\', "'" ), array( '\\\\', "\\'" ), $value ) . "'";
	}
}
