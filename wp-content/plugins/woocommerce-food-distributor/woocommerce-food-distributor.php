<?php

/**
 * @link              https://jackhaigh.com
 * @since             1.0.0
 * @package           Woocommerce_Food_Distributor
 *
 * @wordpress-plugin
 * Plugin Name:       WooCommerce Food Distribution
 * Description:       Modifies a WooCommerce site to cater towards food based stores.
 * Version:           1.0.0
 * Author:            Jack Haigh
 * Author URI:        https://jackhaigh.com
 * License:           GPL-2.0+
 * License URI:       http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain:       woocommerce-food-distributor
 * Domain Path:       /languages
 */
defined( 'ABSPATH' ) or die( 'Nope, not accessing this' );

/**
 * Check if WooCommerce is active
 */
if ( in_array( 'woocommerce/woocommerce.php', apply_filters( 'active_plugins', get_option( 'active_plugins' ) ) ) ) {

	if ( ! class_exists( 'WC_SP' ) ) {

		/**
		 * Localisation
		 **/
		load_plugin_textdomain( 'wc_sp', false, dirname( plugin_basename( __FILE__ ) ) . '/' );

		class WC_SP {
			public function __construct() {
				// called only after woocommerce has finished loading
				add_action( 'woocommerce_init', array( &$this, 'woocommerce_loaded' ) );
				// called after all plugins have loaded
				add_action( 'plugins_loaded', array( &$this, 'plugins_loaded' ) );

				// called just before the woocommerce template functions are included
				add_action( 'init', array( &$this, 'include_template_functions' ), 20 );

				// indicates we are running the admin
				if ( is_admin() ) {
					// ...
				}

				// indicates we are being served over ssl
				if ( is_ssl() ) {
					// ...
				}

				// take care of anything else that needs to be done immediately upon plugin instantiation, here in the constructor
			}


			/**
			 * Hook callbacks registered in the constructor. They were previously
			 * undefined, which is a fatal TypeError on PHP 8+.
			 */
			public function woocommerce_loaded() {}
			public function plugins_loaded() {}

			/**
			 * Override any of the template functions from woocommerce/woocommerce-template.php
			 * with our own template functions file
			 */
			public function include_template_functions() {
				include( 'woocommerce-template.php' );
			}
			/**
			* Include Settings Panel
			*/
			public function include_settings_functions() {
				include( 'settings-panel.php');
			}
		}

		// finally instantiate our plugin class and add it to the set of globals
		$GLOBALS['wc_sp'] = new WC_SP();
	}
}


