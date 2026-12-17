<?php
/**
 * Plugin Name:       Bombora – Nestandardní stavy objednávek
 * Plugin URI:        https://github.com/bombora-tech/stavy-objednavek-woo-nestandard
 * Description:       Vlastní stavy objednávek WooCommerce (Zabaleno, Na cestě, K vyzvednutí, Vráceno na sklad) včetně automatických e-mailů a podpory Email Template Customizer (VillaTheme). Nahrazuje dřívější snippety – slugy stavů i ID e-mailů zůstávají stejné.
 * Version:           1.0.0
 * Author:            Bombora group s.r.o.
 * Text Domain:       stavy-objednavek
 * Domain Path:       /languages
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * WC requires at least: 8.0
 *
 * @package Bombora\OrderStatuses
 */

defined( 'ABSPATH' ) || exit;

define( 'BOMBORA_SO_VERSION', '1.0.0' );
define( 'BOMBORA_SO_FILE', __FILE__ );
define( 'BOMBORA_SO_PATH', plugin_dir_path( __FILE__ ) );

/**
 * Kompatibilita s HPOS (High-Performance Order Storage).
 */
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
);

/**
 * Definice stavů – jediné místo, kde se stavy nastavují.
 *
 * Klíč = slug BEZ prefixu "wc-" (stejný jako v původních snippetech, NEMĚNIT –
 * jinak staré objednávky ztratí stav a rozbije se synchronizace Flash Services).
 *
 * @return array<string, array>
 */
function bombora_so_get_statuses() {
	$statuses = array(
		'zabaleno'          => array(
			'label'      => _x( 'Zabaleno', 'Order status', 'stavy-objednavek' ),
			'after'      => 'wc-processing',
			'paid'       => true,
			'background' => '#d7f8a7',
			'color'      => '#966919',
			'email'      => 'packed_order',
		),
		'arrival-shipment'  => array(
			'label'      => _x( 'Na cestě', 'Order status', 'stavy-objednavek' ),
			'after'      => 'wc-zabaleno',
			'paid'       => true,
			'background' => '#d7f8a7',
			'color'      => '#0c942b',
			'email'      => 'on_the_road',
		),
		'to_pick'           => array(
			'label'      => _x( 'K vyzvednutí', 'Order status', 'stavy-objednavek' ),
			'after'      => 'wc-arrival-shipment',
			'paid'       => true,
			'background' => '#fff1c2',
			'color'      => '#966919',
			'email'      => 'ready_to_pick',
		),
		'vraceno-na-sklad'  => array(
			'label'      => _x( 'Vráceno na sklad', 'Order status', 'stavy-objednavek' ),
			'after'      => 'wc-completed',
			'paid'       => false,
			'background' => '#e5d5f7',
			'color'      => '#5b2a86',
			'email'      => 'returned_order',
		),
	);

	/**
	 * Filtr pro úpravu stavů (např. z Flash Services nebo Bombora Manageru).
	 */
	return apply_filters( 'bombora_order_statuses', $statuses );
}

/**
 * Je slug jeden z našich stavů? Pomocník pro ostatní pluginy (Flash Services).
 *
 * @param string $status Slug s prefixem "wc-" i bez něj.
 */
function bombora_so_is_custom_status( $status ) {
	$status = 0 === strpos( (string) $status, 'wc-' ) ? substr( $status, 3 ) : (string) $status;
	return array_key_exists( $status, bombora_so_get_statuses() );
}

add_action(
	'plugins_loaded',
	function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action(
				'admin_notices',
				function () {
					echo '<div class="notice notice-error"><p>' . esc_html__( 'Plugin „Nestandardní stavy objednávek“ vyžaduje aktivní WooCommerce.', 'stavy-objednavek' ) . '</p></div>';
				}
			);
			return;
		}

		load_plugin_textdomain( 'stavy-objednavek', false, dirname( plugin_basename( BOMBORA_SO_FILE ) ) . '/languages' );

		require_once BOMBORA_SO_PATH . 'includes/class-statuses.php';
		require_once BOMBORA_SO_PATH . 'includes/class-emails.php';
		require_once BOMBORA_SO_PATH . 'includes/class-compat.php';

		Bombora_SO_Statuses::init();
		Bombora_SO_Emails::init();
		Bombora_SO_Compat::init();

		do_action( 'bombora_order_statuses_loaded' );
	}
);
