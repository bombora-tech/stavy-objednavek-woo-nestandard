<?php
/**
 * Plugin Name:       Bombora Order Statuses
 * Plugin URI:        https://github.com/bombora-tech/stavy-objednavek-woo-nestandard
 * Description:       Nestandardní stavy objednávek WooCommerce (Zabaleno, Na cestě, K vyzvednutí, Vráceno na sklad) včetně automatických e-mailů a podpory Email Template Customizer (VillaTheme). Nahrazuje dřívější snippety – slugy stavů i ID e-mailů zůstávají stejné.
 * Version:           1.1.0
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

define( 'BOMBORA_SO_VERSION', '1.1.0' );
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
 * Název option s vlastními stavy přidanými v administraci (WooCommerce → Stavy objednávek).
 */
const BOMBORA_SO_OPTION = 'bombora_so_custom_statuses';

/**
 * Základní stavy (v kódu, zamčené proti smazání).
 *
 * Klíč = slug BEZ prefixu "wc-" (stejný jako v původních snippetech, NEMĚNIT –
 * jinak staré objednávky ztratí stav a rozbije se synchronizace Flash Services).
 *
 * @return array<string, array>
 */
function bombora_so_core_statuses() {
	return array(
		'zabaleno'         => array(
			'label'      => _x( 'Zabaleno', 'Order status', 'stavy-objednavek' ),
			'after'      => 'wc-processing',
			'paid'       => true,
			'background' => '#d7f8a7',
			'color'      => '#966919',
			'email'      => 'packed_order',
			'email_key'  => 'Wc_Email_Packed_order',
			'core'       => true,
		),
		'arrival-shipment' => array(
			'label'      => _x( 'Na cestě', 'Order status', 'stavy-objednavek' ),
			'after'      => 'wc-zabaleno',
			'paid'       => true,
			'background' => '#d7f8a7',
			'color'      => '#0c942b',
			'email'      => 'on_the_road',
			'email_key'  => 'Wc_Email_On_The_Road',
			'core'       => true,
		),
		'to_pick'          => array(
			'label'      => _x( 'K vyzvednutí', 'Order status', 'stavy-objednavek' ),
			'after'      => 'wc-arrival-shipment',
			'paid'       => true,
			'background' => '#fff1c2',
			'color'      => '#966919',
			'email'      => 'ready_to_pick',
			'email_key'  => 'Wc_Email_Ready_To_Pick',
			'core'       => true,
		),
		'vraceno-na-sklad' => array(
			'label'      => _x( 'Vráceno na sklad', 'Order status', 'stavy-objednavek' ),
			'after'      => 'wc-completed',
			'paid'       => false,
			'background' => '#e5d5f7',
			'color'      => '#5b2a86',
			'email'      => 'returned_order',
			'email_key'  => 'Bombora_SO_Email_Returned_Order',
			'core'       => true,
		),
	);
}

/**
 * Vlastní stavy uložené v databázi tohoto webu (surová data, bez překladu).
 *
 * @return array<string, array>
 */
function bombora_so_custom_statuses_raw() {
	$raw = get_option( BOMBORA_SO_OPTION, array() );
	return is_array( $raw ) ? $raw : array();
}

/**
 * ID e-mailu a klíč v WC()->mailer() pro vlastní stav.
 */
function bombora_so_custom_email_id( $slug ) {
	return 'bombora_' . str_replace( '-', '_', $slug );
}

function bombora_so_custom_email_key( $slug ) {
	return 'Bombora_SO_Email_' . str_replace( '-', '_', $slug );
}

/**
 * Všechny stavy pluginu: základní + vlastní z administrace.
 *
 * @return array<string, array>
 */
function bombora_so_get_statuses() {
	static $cache = null;
	if ( null !== $cache && did_action( 'init' ) ) {
		return $cache;
	}

	$statuses = bombora_so_core_statuses();

	foreach ( bombora_so_custom_statuses_raw() as $slug => $s ) {
		if ( isset( $statuses[ $slug ] ) || empty( $s['label'] ) ) {
			continue;
		}
		$label = (string) $s['label'];
		// WPML: název stavu přeložitelný v WPML → Překlad řetězců (kontext "bombora-order-statuses").
		$label = apply_filters( 'wpml_translate_single_string', $label, 'bombora-order-statuses', 'status_' . $slug );

		$statuses[ $slug ] = array(
			'label'      => $label,
			'after'      => isset( $s['after'] ) ? (string) $s['after'] : 'wc-completed',
			'paid'       => ! empty( $s['paid'] ),
			'background' => ! empty( $s['background'] ) ? $s['background'] : '#e5e5e5',
			'color'      => ! empty( $s['color'] ) ? $s['color'] : '#454545',
			'email'      => ! empty( $s['email'] ) ? bombora_so_custom_email_id( $slug ) : '',
			'email_key'  => ! empty( $s['email'] ) ? bombora_so_custom_email_key( $slug ) : '',
			'core'       => false,
		);
	}

	/**
	 * Filtr pro úpravu stavů (např. z Flash Services nebo Bombora Manageru).
	 */
	$statuses = apply_filters( 'bombora_order_statuses', $statuses );

	if ( did_action( 'init' ) ) {
		$cache = $statuses;
	}
	return $statuses;
}

/**
 * Vyprázdní cache stavů (po uložení v administraci).
 */
function bombora_so_flush_cache() {
	// Statická cache je v rámci jednoho požadavku; po uložení se stránka přesměruje, stačí to.
	wp_cache_delete( BOMBORA_SO_OPTION, 'options' );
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
		require_once BOMBORA_SO_PATH . 'includes/class-admin.php';

		Bombora_SO_Statuses::init();
		Bombora_SO_Emails::init();
		Bombora_SO_Compat::init();
		Bombora_SO_Admin::init();

		do_action( 'bombora_order_statuses_loaded' );
	}
);
