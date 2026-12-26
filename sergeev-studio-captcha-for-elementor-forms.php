<?php
/**
 * Plugin Name: Sergeev Studio Captcha for Elementor Forms with Yandex SmartCaptcha
 * Description: Invisible bot and spam protection for Elementor Pro forms with the third-party Yandex SmartCaptcha service.
 * Version: 1.4.1
 * Author: Sergeev Studio
 * Author URI: https://sergeev.studio
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * Requires Plugins: elementor
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: sergeev-studio-captcha-for-elementor-forms
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SSCEF_VERSION', '1.4.1' );
define( 'SSCEF_PATH', plugin_dir_path( __FILE__ ) );
define( 'SSCEF_URL', plugin_dir_url( __FILE__ ) );
define( 'SSCEF_BASENAME', plugin_basename( __FILE__ ) );

require_once SSCEF_PATH . 'includes/class-ysc-settings.php';

add_filter(
	'plugin_action_links_' . SSCEF_BASENAME,
	function ( $links ) {
		$settings = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'admin.php?page=ysc-smartcaptcha' ) ),
			esc_html__( 'Настройки', 'sergeev-studio-captcha-for-elementor-forms' )
		);
		array_unshift( $links, $settings );
		return $links;
	}
);

final class SSCEF_Plugin {

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'plugins_loaded', array( $this, 'init' ) );
	}

	public function init() {
		if ( ! did_action( 'elementor/loaded' ) || ! class_exists( '\ElementorPro\Plugin' ) ) {
			add_action( 'admin_notices', array( $this, 'missing_elementor_pro_notice' ) );
			return;
		}

		require_once SSCEF_PATH . 'includes/class-ysc-field.php';

		new SSCEF_Settings();

		add_action(
			'elementor_pro/forms/fields/register',
			function ( $fields_registrar ) {
				$fields_registrar->register( new SSCEF_Field() );
			}
		);

		add_action( 'wp_enqueue_scripts', array( 'SSCEF_Field', 'register_assets' ), 5 );

		add_action( 'elementor_pro/forms/validation', array( 'SSCEF_Field', 'validate_all_forms' ), 10, 2 );
	}

	public function missing_elementor_pro_notice() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! in_array( $screen->id, array( 'plugins', 'dashboard' ), true ) ) {
			return;
		}
		?>
		<div class="notice notice-warning">
			<p><?php esc_html_e( 'Yandex SmartCaptcha for Elementor Forms требует установленный и активный Elementor Pro.', 'sergeev-studio-captcha-for-elementor-forms' ); ?></p>
		</div>
		<?php
	}
}

SSCEF_Plugin::instance();
