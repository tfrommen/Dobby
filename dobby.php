<?php
/**
 * Dobby
 *
 * @package           tfrommen\Dobby
 * @author            Thorsten Frommen
 * @license           MIT
 *
 * @wordpress-plugin
 * Plugin Name:       Dobby
 * Plugin URI:        https://wordpress.org/plugins/wp-dobby/
 * Description:       Dobby, the friendly Admin Elf, takes care of all your (unwanted) admin notices.
 * Version:           1.4.0
 * Requires at least: 3.1
 * Requires PHP:      5.4
 * Author:            Thorsten Frommen
 * Author URI:        https://tfrommen.de
 * License:           MIT
 * Text Domain:       wp-dobby
 */

namespace tfrommen\Dobby;

defined( 'ABSPATH' ) || die();

if ( ! is_admin() ) {
	return;
}

/**
 * Filter hook.
 *
 * @since 1.1.0
 *
 * @var string
 */
const FILTER_THRESHOLD = 'dobby.threshold';

/**
 * Bootstrap the plugin.
 *
 * @since 1.0.0
 * @wp-hook plugins_loaded
 *
 * @return void
 */
function bootstrap() {

	if ( is_network_admin() ) {
		$action = 'network_admin_notices';
	} elseif ( is_user_admin() ) {
		$action = 'user_admin_notices';
	} else {
		$action = 'admin_notices';
	}

	$is_buffering = false;

	add_action(
		$action,
		function () use ( $action, &$is_buffering ) {

			// Some plugins (e.g., Gravity Forms) call all notice callbacks manually, before the actual hook fires.
			if ( current_filter() !== $action ) {
				return;
			}

			$is_buffering = ob_start();
		},
		~PHP_INT_MAX // This is PHP_INT_MIN, which is not available before PHP 7.0.
	);

	add_action(
		'all_admin_notices',
		function () use ( &$is_buffering ) {

			// Never touch an output buffer that Dobby did not start.
			if ( ! $is_buffering ) {
				return;
			}

			$is_buffering = false;

			$contents = trim( ob_get_clean() );
			if ( '' === $contents ) {
				return;
			}

			load_plugin_textdomain( 'wp-dobby' );

			$dobby_id = 'dobby';

			$closet_id = 'dobby-closet';
			?>
			<div id="<?php echo esc_attr( $dobby_id ); ?>" class="notice hide-if-js">
				<p>
					<span>&#x2728;</span>
					<?php esc_html_e( 'Dobby took care of your admin notices.', 'wp-dobby' ); ?>
					<button class="button"><?php esc_html_e( 'Reveal', 'wp-dobby' ); ?></button>
				</p>
			</div>
			<div id="<?php echo esc_attr( $closet_id ); ?>" class="hide-if-js">
				<?php
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				echo $contents;
				?>
			</div>
			<?php
			wp_enqueue_script(
				'dobby',
				plugin_dir_url( __FILE__ ) . 'assets/js/dobby.js',
				[ 'jquery' ],
				filemtime( plugin_dir_path( __FILE__ ) . 'assets/js/dobby.js' ),
				[ 'in_footer' => true ]
			);

			/**
			 * Filter the minimum number of admin notices required for Dobby to take action.
			 *
			 * @since 1.1.0
			 *
			 * @param int $threshold Required minimum number of admin notices.
			 */
			$threshold = (int) apply_filters( FILTER_THRESHOLD, 1 );
			wp_localize_script(
				'dobby',
				'dobbySettings',
				[
					'selectorCloset' => "#{$closet_id}",
					'selectorDobby'  => "#{$dobby_id}",
					'threshold'      => max( 1, $threshold ),
				]
			);
		},
		PHP_INT_MAX
	);
}

add_action( 'plugins_loaded', __NAMESPACE__ . '\\bootstrap' );
