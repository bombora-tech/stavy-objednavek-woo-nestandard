<?php
/**
 * Upozornění, pokud na webu ještě běží původní snippety (Code Snippets).
 * Plugin s nimi umí běžet souběžně bez dvojitých e-mailů, ale snippety je potřeba vypnout.
 *
 * @package Bombora\OrderStatuses
 */

defined( 'ABSPATH' ) || exit;

class Bombora_SO_Compat {

	/**
	 * Funkce definované ve starých snippetech => název snippetu na zgruzie.cz.
	 */
	public static function legacy_snippets() {
		return array(
			'register_zabaleno_order_status'             => 'Order status - Zabaleno',
			'register_shipment_arrival_order_status'     => 'Order status - Na ceste',
			'register_to_pick_order_status'              => 'Order status - PickUp [Zasilkovna]',
			'bombora_register_returned_order_status'     => 'Order status - Vráceno na sklad',
			'add_ready_to_ship_woocommerce_email_action' => 'E-mails GENERAL (new status)',
		);
	}

	public static function init() {
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
	}

	public static function active_legacy() {
		$active = array();
		foreach ( self::legacy_snippets() as $fn => $name ) {
			if ( function_exists( $fn ) ) {
				$active[] = $name;
			}
		}
		return $active;
	}

	public static function notice() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$active = self::active_legacy();
		if ( ! $active ) {
			return;
		}
		echo '<div class="notice notice-warning"><p><strong>' . esc_html__( 'Nestandardní stavy objednávek:', 'stavy-objednavek' ) . '</strong> ';
		esc_html_e( 'Stavy a e-maily už zajišťuje tento plugin. V Code Snippets prosím deaktivujte tyto snippety:', 'stavy-objednavek' );
		echo ' <em>' . esc_html( implode( ', ', $active ) ) . '</em>. ';
		esc_html_e( 'Snippet „Email Templates - add statuses“ nevypínejte – obsahuje i e-maily věrnostního programu a WPify.', 'stavy-objednavek' );
		echo '</p></div>';
	}
}
