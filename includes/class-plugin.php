<?php
/**
 * Core plugin hooks.
 *
 * @package DDBWCC
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Disables Divi Builder on WooCommerce cart and checkout pages.
 */
final class DDBWCC_Plugin {

	/**
	 * Cached WooCommerce page IDs for the current request.
	 *
	 * @var int[]|null
	 */
	private static $blocked_page_ids = null;

	/**
	 * Register hooks.
	 */
	public static function init(): void {
		$instance = new self();

		add_filter( 'et_builder_fb_enabled_for_post', array( $instance, 'filter_fb_enabled_for_post' ), 10, 2 );
		add_action( 'admin_bar_menu', array( $instance, 'remove_admin_bar_vb_link' ), 1001 );
		add_action( 'admin_enqueue_scripts', array( $instance, 'hide_editor_builder_ui' ) );
		add_filter( 'page_row_actions', array( $instance, 'remove_list_table_divi_link' ), 20, 2 );
		add_filter( 'post_row_actions', array( $instance, 'remove_list_table_divi_link' ), 20, 2 );
	}

	/**
	 * Whether the post is the WooCommerce cart or checkout page.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function is_blocked_wc_page( int $post_id ): bool {
		if ( $post_id <= 0 ) {
			return false;
		}

		if ( null === self::$blocked_page_ids ) {
			self::$blocked_page_ids = array_values(
				array_filter(
					array(
						(int) wc_get_page_id( 'cart' ),
						(int) wc_get_page_id( 'checkout' ),
					),
					static function ( int $id ): bool {
						return $id > 0;
					}
				)
			);
		}

		return in_array( $post_id, self::$blocked_page_ids, true );
	}

	/**
	 * Filter whether Visual Builder is enabled for a post.
	 *
	 * @param bool $enabled Whether FB is enabled.
	 * @param int  $post_id Post ID.
	 */
	public function filter_fb_enabled_for_post( bool $enabled, int $post_id ): bool {
		if ( self::is_blocked_wc_page( $post_id ) ) {
			return false;
		}

		return $enabled;
	}

	/**
	 * Remove "Edit With Divi" from the frontend admin bar.
	 *
	 * @param \WP_Admin_Bar $wp_admin_bar Admin bar instance.
	 */
	public function remove_admin_bar_vb_link( $wp_admin_bar ): void {
		if ( is_admin() || ! is_singular() ) {
			return;
		}

		if ( self::is_blocked_wc_page( (int) get_the_ID() ) ) {
			$wp_admin_bar->remove_node( 'et-use-visual-builder' );
		}
	}

	/**
	 * Hide builder controls in the post editor for blocked pages.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function hide_editor_builder_ui( string $hook ): void {
		if ( 'post.php' !== $hook ) {
			return;
		}

		$post_id = isset( $_GET['post'] ) ? (int) $_GET['post'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( ! $post_id && function_exists( 'get_current_screen' ) ) {
			$screen = get_current_screen();
			if ( $screen && ! empty( $screen->post_id ) ) {
				$post_id = (int) $screen->post_id;
			}
		}

		if ( ! $post_id || ! self::is_blocked_wc_page( $post_id ) ) {
			return;
		}

		wp_add_inline_style(
			'wp-admin',
			'.et-fb-app__return-to-divi-editor,
			 .et-fb-app--classic-editor-overlay,
			 #et_pb_toggle_builder,
			 #et_pb_use_the_builder,
			 #overlay_edit_with_divi,
			 #et_pb_fb_cta { display: none !important; }'
		);

		wp_add_inline_script(
			'et-builder-gutenberg',
			'if ( window.et_builder_gutenberg ) {
				window.et_builder_gutenberg.helpers.canToggle = false;
				window.et_builder_gutenberg.helpers.isEnabled = false;
			}',
			'before'
		);
	}

	/**
	 * Remove "Edit With Divi" from the posts/pages list table.
	 *
	 * @param array<string, string> $actions Row actions.
	 * @param \WP_Post              $post    Post object.
	 * @return array<string, string>
	 */
	public function remove_list_table_divi_link( array $actions, WP_Post $post ): array {
		if ( self::is_blocked_wc_page( (int) $post->ID ) ) {
			unset( $actions['divi'] );
		}

		return $actions;
	}
}
