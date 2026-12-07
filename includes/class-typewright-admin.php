<?php
/**
 * The admin screens and the four things they can do: save a type, save a
 * taxonomy, delete one, and export everything as PHP.
 *
 * Every write goes through admin-post.php with a nonce and a capability check,
 * then redirects back to a screen. Validation errors survive the redirect in a
 * short-lived transient keyed by user, so a rejected form never comes back as a
 * URL full of half-escaped values.
 */

defined( 'ABSPATH' ) || exit;

final class Typewright_Admin {

	const CAPABILITY = 'manage_options';
	const MENU_SLUG  = 'typewright';

	/**
	 * @return void
	 */
	public static function boot() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_typewright_save_type', array( __CLASS__, 'handle_save_type' ) );
		add_action( 'admin_post_typewright_save_taxonomy', array( __CLASS__, 'handle_save_taxonomy' ) );
		add_action( 'admin_post_typewright_delete', array( __CLASS__, 'handle_delete' ) );
		add_action( 'admin_post_typewright_export', array( __CLASS__, 'handle_export' ) );
	}

	/**
	 * @return void
	 */
	public static function menu() {
		add_menu_page(
			__( 'Typewright', 'typewright' ),
			__( 'Typewright', 'typewright' ),
			self::CAPABILITY,
			self::MENU_SLUG,
			array( __CLASS__, 'render' ),
			'dashicons-screenoptions',
			58
		);
	}

	/**
	 * @param string $hook Current admin page.
	 * @return void
	 */
	public static function assets( $hook ) {
		if ( 'toplevel_page_' . self::MENU_SLUG !== $hook ) {
			return;
		}

		wp_enqueue_style( 'typewright-admin', plugins_url( 'assets/admin.css', TYPEWRIGHT_FILE ), array(), TYPEWRIGHT_VERSION );
		wp_enqueue_script( 'typewright-admin', plugins_url( 'assets/admin.js', TYPEWRIGHT_FILE ), array(), TYPEWRIGHT_VERSION, true );
	}

	/**
	 * @return void
	 */
	public static function render() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to manage post types.', 'typewright' ) );
		}

		$view = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : 'list';

		switch ( $view ) {
			case 'type':
				$editing    = isset( $_GET['type'] ) ? Typewright_Definitions::sanitize_slug( wp_unslash( $_GET['type'] ) ) : '';
				$definition = '' !== $editing ? Typewright_Definitions::get_type( $editing ) : null;
				self::view( 'type-form', array( 'definition' => $definition, 'editing' => $editing ) );
				break;

			case 'taxonomy':
				$editing    = isset( $_GET['taxonomy'] ) ? Typewright_Definitions::sanitize_slug( wp_unslash( $_GET['taxonomy'] ) ) : '';
				$definition = '' !== $editing ? Typewright_Definitions::get_taxonomy( $editing ) : null;
				self::view( 'taxonomy-form', array( 'definition' => $definition, 'editing' => $editing ) );
				break;

			case 'export':
				self::view( 'export', array( 'code' => Typewright_Exporter::export() ) );
				break;

			default:
				self::view(
					'list',
					array(
						'types'      => Typewright_Definitions::types(),
						'taxonomies' => Typewright_Definitions::taxonomies(),
					)
				);
		}
	}

	/**
	 * @param string $name Template name, without extension.
	 * @param array  $data Variables for the template.
	 * @return void
	 */
	private static function view( $name, array $data = array() ) {
		$path = TYPEWRIGHT_DIR . 'views/' . $name . '.php';
		if ( ! is_readable( $path ) ) {
			return;
		}

		// phpcs:ignore WordPress.PHP.DontExtract.extract_extract -- template scope.
		extract( $data, EXTR_SKIP );
		include $path;
	}

	/**
	 * @return string
	 */
	public static function page_url( array $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => self::MENU_SLUG ), $args ), admin_url( 'admin.php' ) );
	}

	/**
	 * @return string
	 */
	public static function form_url( $action ) {
		return add_query_arg( 'action', $action, admin_url( 'admin-post.php' ) );
	}

	/**
	 * @param string $action Action name.
	 * @return string Nonce field markup.
	 */
	public static function nonce_field( $action ) {
		return wp_nonce_field( $action, '_typewright_nonce', true, false );
	}

	/**
	 * Show and clear the message left by the last request.
	 *
	 * @return void
	 */
	public static function notices() {
		$key = 'typewright_notice_' . get_current_user_id();

		$error = get_transient( $key . '_error' );
		if ( $error ) {
			delete_transient( $key . '_error' );
			printf( '<div class="notice notice-error"><p>%s</p></div>', esc_html( $error ) );
		}

		$saved = get_transient( $key . '_saved' );
		if ( $saved ) {
			delete_transient( $key . '_saved' );
			printf( '<div class="notice notice-success is-dismissible"><p>%s</p></div>', esc_html( $saved ) );
		}
	}

	/**
	 * @param string $message Message body.
	 * @return void
	 */
	private static function flash_error( $message ) {
		set_transient( 'typewright_notice_' . get_current_user_id() . '_error', $message, 120 );
	}

	/**
	 * @param string $message Message body.
	 * @return void
	 */
	private static function flash_saved( $message ) {
		set_transient( 'typewright_notice_' . get_current_user_id() . '_saved', $message, 120 );
	}

	/**
	 * @return void
	 */
	public static function handle_save_type() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to manage post types.', 'typewright' ), 403 );
		}

		check_admin_referer( 'typewright_save_type', '_typewright_nonce' );

		$editing = isset( $_POST['editing'] ) ? Typewright_Definitions::sanitize_slug( wp_unslash( $_POST['editing'] ) ) : '';
		$input   = wp_unslash( $_POST );
		$saved   = Typewright_Definitions::save_type( $input, $editing );

		if ( is_wp_error( $saved ) ) {
			self::flash_error( $saved->get_error_message() );
			wp_safe_redirect( self::page_url( array( 'view' => 'type', 'type' => $editing ) ) );
			exit;
		}

		self::flash_saved(
			sprintf(
				/* translators: 1: plural name, 2: key. */
				__( '%1$s saved as "%2$s".', 'typewright' ),
				$saved['plural'],
				$saved['slug']
			)
		);
		wp_safe_redirect( self::page_url() );
		exit;
	}

	/**
	 * @return void
	 */
	public static function handle_save_taxonomy() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to manage post types.', 'typewright' ), 403 );
		}

		check_admin_referer( 'typewright_save_taxonomy', '_typewright_nonce' );

		$editing = isset( $_POST['editing'] ) ? Typewright_Definitions::sanitize_slug( wp_unslash( $_POST['editing'] ) ) : '';
		$input   = wp_unslash( $_POST );
		$saved   = Typewright_Definitions::save_taxonomy( $input, $editing );

		if ( is_wp_error( $saved ) ) {
			self::flash_error( $saved->get_error_message() );
			wp_safe_redirect( self::page_url( array( 'view' => 'taxonomy', 'taxonomy' => $editing ) ) );
			exit;
		}

		self::flash_saved(
			sprintf(
				/* translators: 1: plural name, 2: key. */
				__( '%1$s saved as "%2$s".', 'typewright' ),
				$saved['plural'],
				$saved['slug']
			)
		);
		wp_safe_redirect( self::page_url() );
		exit;
	}

	/**
	 * @return void
	 */
	public static function handle_delete() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to manage post types.', 'typewright' ), 403 );
		}

		check_admin_referer( 'typewright_delete', '_typewright_nonce' );

		$slug = isset( $_POST['slug'] ) ? Typewright_Definitions::sanitize_slug( wp_unslash( $_POST['slug'] ) ) : '';
		$kind = isset( $_POST['kind'] ) ? sanitize_key( wp_unslash( $_POST['kind'] ) ) : '';

		if ( 'taxonomy' === $kind ) {
			$deleted = Typewright_Definitions::delete_taxonomy( $slug );
		} else {
			$deleted = Typewright_Definitions::delete_type( $slug );
		}

		if ( $deleted ) {
			self::flash_saved( __( 'Definition removed. The content it described is still in the database.', 'typewright' ) );
		}

		wp_safe_redirect( self::page_url() );
		exit;
	}

	/**
	 * Streams the export as a download.
	 *
	 * @return void
	 */
	public static function handle_export() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to manage post types.', 'typewright' ), 403 );
		}

		check_admin_referer( 'typewright_export', '_typewright_nonce' );

		$code = Typewright_Exporter::export();

		nocache_headers();
		header( 'Content-Type: application/x-php; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=typewright-types.php' );
		header( 'Content-Length: ' . strlen( $code ) );
		echo $code; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- a PHP source download.
		exit;
	}
}
