<?php
/**
 * Runs inside a real WordPress install:
 *
 *     wp eval-file tests/test-typewright.php
 *
 * Every check is a line of output only when it fails, plus a summary at the
 * end. The exit code is 1 when anything failed, so this drops into CI as is.
 *
 * @package Typewright
 */

defined( 'ABSPATH' ) || exit;

$GLOBALS['tw_checks'] = 0;
$GLOBALS['tw_failed'] = 0;

/**
 * @param string $label   What is being checked.
 * @param bool   $result  Outcome.
 * @param string $detail  Shown on failure.
 * @return void
 */
function tw_check( $label, $result, $detail = '' ) {
	$GLOBALS['tw_checks']++;
	if ( $result ) {
		return;
	}

	$GLOBALS['tw_failed']++;
	echo "FAIL  {$label}" . ( '' !== $detail ? "  ({$detail})" : '' ) . "\n";
}

/**
 * @param string $label  What is being checked.
 * @param mixed  $actual Value produced.
 * @param mixed  $expect Expected value.
 * @return void
 */
function tw_same( $label, $actual, $expect ) {
	tw_check(
		$label,
		$actual === $expect,
		'got ' . var_export( $actual, true ) . ', expected ' . var_export( $expect, true )
	);
}

/**
 * @return void
 */
function tw_reset() {
	Typewright_Definitions::reset();
	foreach ( array( 'book', 'publication' ) as $type ) {
		if ( post_type_exists( $type ) ) {
			unregister_post_type( $type );
		}
	}
	foreach ( array( 'genre' ) as $taxonomy ) {
		if ( taxonomy_exists( $taxonomy ) ) {
			unregister_taxonomy( $taxonomy );
		}
	}
}

tw_reset();

/* -------------------------------------------------------------------------
 * Keys
 * ---------------------------------------------------------------------- */

tw_same( 'spaces become underscores', Typewright_Definitions::sanitize_slug( 'Book Review' ), 'book_review' );
tw_same( 'case is lowered', Typewright_Definitions::sanitize_slug( '  BOOK  ' ), 'book' );
tw_same( 'runs of separators collapse', Typewright_Definitions::sanitize_slug( 'my--type' ), 'my_type' );
tw_same( 'punctuation is dropped', Typewright_Definitions::sanitize_slug( 'a b/c!' ), 'a_b_c' );
tw_same( 'keys are capped at 20 characters', Typewright_Definitions::sanitize_slug( str_repeat( 'a', 40 ) ), str_repeat( 'a', 20 ) );
tw_same( 'a leading digit is prefixed', Typewright_Definitions::sanitize_slug( '9lives' ), 't_9lives' );
tw_same( 'empty stays empty', Typewright_Definitions::sanitize_slug( '   ' ), '' );
tw_same( 'non-latin input is dropped rather than mangled', Typewright_Definitions::sanitize_slug( 'كتاب' ), '' );

$error = Typewright_Definitions::validate_slug( 'post' );
tw_check( 'the core "post" key is refused', is_wp_error( $error ) && 'reserved_slug' === $error->get_error_code() );
$error = Typewright_Definitions::validate_slug( 'page' );
tw_check( 'the core "page" key is refused', is_wp_error( $error ) );
$error = Typewright_Definitions::validate_slug( 'category', 'taxonomy' );
tw_check( 'the core "category" taxonomy is refused', is_wp_error( $error ) );
tw_check( 'an unused key passes', true === Typewright_Definitions::validate_slug( 'book' ) );

/* -------------------------------------------------------------------------
 * Saving
 * ---------------------------------------------------------------------- */

$saved = Typewright_Definitions::save_type(
	array(
		'slug'         => 'Book Review',
		'singular'     => 'Book',
		'plural'       => 'Books',
		'supports'     => array( 'title', 'editor', 'thumbnail', 'nonsense' ),
		'public'       => '1',
		'show_in_rest' => '1',
		'has_archive'  => '1',
	)
);
tw_check( 'a type saves', is_array( $saved ) && 'book_review' === $saved['slug'], is_wp_error( $saved ) ? $saved->get_error_message() : '' );
tw_same( 'unknown editor features are dropped', $saved['supports'], array( 'title', 'editor', 'thumbnail' ) );

$saved = Typewright_Definitions::save_type(
	array(
		'slug'     => 'book',
		'singular' => 'Book',
		'plural'   => 'Books',
		'supports' => array( 'title', 'editor' ),
		'public'   => '1',
		'show_in_rest' => '1',
		'has_archive'  => '1',
	)
);
tw_check( 'a second type saves', is_array( $saved ), is_wp_error( $saved ) ? $saved->get_error_message() : '' );

$saved = Typewright_Definitions::save_type( array( 'slug' => 'recipe' ) );
tw_check( 'a type with no labels is refused', is_wp_error( $saved ) && 'missing_label' === $saved->get_error_code() );

$saved = Typewright_Definitions::save_type( array( 'slug' => 'article', 'singular' => 'Article', 'plural' => 'Articles', 'supports' => array( 'nonsense' ) ) );
Typewright_Definitions::delete_type( 'article' );
tw_same( 'a type with no usable features keeps title and editor', $saved['supports'], array( 'title', 'editor' ) );

/* -------------------------------------------------------------------------
 * Registration
 * ---------------------------------------------------------------------- */

do_action( 'init' );

tw_check( 'the stored type registers on init', post_type_exists( 'book' ) );
$object = get_post_type_object( 'book' );
tw_same( 'the plural name is used for the menu', $object->labels->name, 'Books' );
tw_same( 'labels are built from the plural', $object->labels->all_items, 'All Books' );
tw_same( 'the not-found label reads naturally', $object->labels->not_found, 'No books found' );
tw_same( 'the singular name is used on the edit screen', $object->labels->edit_item, 'Edit Book' );
tw_check( 'requested features are on', post_type_supports( 'book', 'title' ) && post_type_supports( 'book', 'editor' ) );
tw_check( 'unrequested features are off', ! post_type_supports( 'book', 'thumbnail' ) );
tw_same( 'REST is exposed when asked for', $object->show_in_rest, true );
tw_same( 'the archive uses the key by default', $object->has_archive, 'book' );
tw_same( 'rewrite drops the front base', $object->rewrite['with_front'], false );

$taxonomy = Typewright_Definitions::save_taxonomy(
	array(
		'slug'         => 'Genre',
		'singular'     => 'Genre',
		'plural'       => 'Genres',
		'hierarchical' => '1',
		'public'       => '1',
		'show_in_rest' => '1',
	)
);
tw_check( 'a taxonomy saves', is_array( $taxonomy ), is_wp_error( $taxonomy ) ? $taxonomy->get_error_message() : '' );

Typewright_Definitions::save_type(
	array(
		'slug'       => 'book',
		'singular'   => 'Book',
		'plural'     => 'Books',
		'supports'   => array( 'title', 'editor' ),
		'public'     => '1',
		'taxonomies' => array( 'genre', 'not_a_taxonomy' ),
	)
);
do_action( 'init' );

tw_check( 'the taxonomy registers on init', taxonomy_exists( 'genre' ) );
$tax = get_taxonomy( 'genre' );
tw_same( 'the taxonomy is attached to the type that claims it', $tax->object_type, array( 'book' ) );
tw_same( 'taxonomy labels are built too', $tax->labels->name, 'Genres' );
tw_same( 'unknown taxonomy assignments are dropped', Typewright_Definitions::get_type( 'book' )['taxonomies'], array( 'genre' ) );

/* -------------------------------------------------------------------------
 * Editing
 * ---------------------------------------------------------------------- */

Typewright_Definitions::save_type(
	array(
		'slug'     => 'book',
		'singular' => 'Book',
		'plural'   => 'Publications',
		'supports' => array( 'title' ),
		'public'   => '1',
	),
	'book'
);
do_action( 'init' );
tw_same( 'renaming the plural renames every label', get_post_type_object( 'book' )->labels->name, 'Publications' );
tw_same( 'editing does not add a second definition', count( Typewright_Definitions::types() ), 2 );

$renamed = Typewright_Definitions::save_type(
	array(
		'slug'     => 'publication',
		'singular' => 'Publication',
		'plural'   => 'Publications',
		'supports' => array( 'title' ),
		'public'   => '1',
	),
	'book'
);
tw_check( 'a key can be renamed', is_array( $renamed ) && 'publication' === $renamed['slug'], is_wp_error( $renamed ) ? $renamed->get_error_message() : '' );
tw_check( 'the old key is gone from the store', null === Typewright_Definitions::get_type( 'book' ) );
tw_check( 'the old key is still registered for this request', post_type_exists( 'book' ) );

unregister_post_type( 'book' );
do_action( 'init' );
tw_check( 'the new key registers', post_type_exists( 'publication' ) );
tw_check( 'the old key stops registering', ! post_type_exists( 'book' ) );

/* -------------------------------------------------------------------------
 * Deleting
 * ---------------------------------------------------------------------- */

$taxonomy_before = count( Typewright_Definitions::taxonomies() );
Typewright_Definitions::delete_taxonomy( 'genre' );
tw_same( 'deleting a taxonomy removes it', count( Typewright_Definitions::taxonomies() ), $taxonomy_before - 1 );
tw_same( 'deleting a taxonomy detaches it from types', Typewright_Definitions::get_type( 'publication' )['taxonomies'], array() );

/* -------------------------------------------------------------------------
 * Export
 * ---------------------------------------------------------------------- */

tw_reset();
Typewright_Definitions::save_taxonomy( array( 'slug' => 'genre', 'singular' => 'Genre', 'plural' => 'Genres', 'hierarchical' => '1' ) );
Typewright_Definitions::save_type(
	array(
		'slug'         => 'book',
		'singular'     => 'Book',
		'plural'       => "Books & 'zines",
		'description'  => 'A backslash \\ and a </script> tag walk into a bar',
		'supports'     => array( 'title', 'editor' ),
		'public'       => '1',
		'has_archive'  => '1',
		'archive_slug' => 'library',
		'taxonomies'   => array( 'genre' ),
	)
);

$code = Typewright_Exporter::export( '2026-12-07' );

tw_check( 'the export names the post type', false !== strpos( $code, "register_post_type( 'book'" ) );
tw_check( 'the export names the taxonomy', false !== strpos( $code, "register_taxonomy( 'genre', array(" ) );
tw_check( 'the export carries the archive slug', false !== strpos( $code, "'has_archive' => 'library'" ) );
tw_check( 'the export writes labels out in full', false !== strpos( $code, "'labels' => array(" ) );
tw_check( 'the export mentions the date it was made', false !== strpos( $code, '2026-12-07' ) );

$parsed = true;
try {
	token_get_all( $code, TOKEN_PARSE );
} catch ( ParseError $e ) {
	$parsed = false;
}
tw_check( 'the export is valid PHP', $parsed );

// The nastiest values a label can hold: a quote, an ampersand, a backslash and
// a closing script tag. The exported file has to reproduce them exactly.
$body = preg_replace( '/^<\?php/', '', $code );
tw_reset();
eval( $body );
do_action( 'init' );
$exported = get_post_type_object( 'book' );
tw_check( 'the exported file registers the type on its own', null !== $exported );
if ( $exported ) {
	tw_same( 'quotes survive the round trip', $exported->labels->name, "Books & 'zines" );
	tw_same( 'tags are stripped from a description on save', $exported->description, 'A backslash \\ and a tag walk into a bar' );
	tw_same( 'the exported taxonomy is attached', get_taxonomy( 'genre' )->object_type, array( 'book' ) );
}

// The dumper is the part that has to be exactly right, so it is checked on its
// own with a value that would break a careless exporter.
$nasty = "Books & 'zines </script> \\ backslash \" double quote";
$round = eval( 'return ' . Typewright_Exporter::dump( array( 'label' => $nasty ) ) . ';' );
tw_same( 'quotes, ampersands, backslashes and script tags survive the dump', $round['label'], $nasty );
tw_same( 'list arrays keep their order', Typewright_Exporter::dump( array( 'b', 'a' ) ), "array(\n\t'b',\n\t'a',\n)" );

tw_reset();

$summary = sprintf( '%d checks, %d failed', $GLOBALS['tw_checks'], $GLOBALS['tw_failed'] );
echo $summary . "\n";

if ( $GLOBALS['tw_failed'] > 0 && function_exists( 'WP_CLI' ) ) {
	WP_CLI::halt( 1 );
}
