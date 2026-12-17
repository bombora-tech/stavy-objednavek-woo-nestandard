<?php
/**
 * Registrace e-mailů pro vlastní stavy + napojení na Email Template Customizer (VillaTheme, "viwec").
 *
 * ID e-mailů (ready_to_pick, packed_order, on_the_road) jsou stejná jako dříve,
 * takže zůstává nastavení ve WooCommerce → E-maily i šablony v Email Template Customizeru.
 *
 * @package Bombora\OrderStatuses
 */

defined( 'ABSPATH' ) || exit;

class Bombora_SO_Emails {

	/**
	 * Klíč v WC()->mailer()->emails => [ třída, soubor ].
	 * Klíče u prvních tří jsou stejné jako v dřívějším snippetu „E-mails GENERAL (new status)“.
	 */
	public static function map() {
		return array(
			'Wc_Email_Ready_To_Pick'           => array( 'Bombora_SO_Email_Ready_To_Pick', 'class-email-ready-to-pick.php' ),
			'Wc_Email_Packed_order'            => array( 'Bombora_SO_Email_Packed_Order', 'class-email-packed-order.php' ),
			'Wc_Email_On_The_Road'             => array( 'Bombora_SO_Email_On_The_Road', 'class-email-on-the-road.php' ),
			'Bombora_SO_Email_Returned_Order'  => array( 'Bombora_SO_Email_Returned_Order', 'class-email-returned-order.php' ),
		);
	}

	public static function init() {
		// Priorita 1000 = až po starém snippetu (999). Pokud snippet ještě běží,
		// jeho e-maily necháme a své nevytvoříme → žádné dvojité odeslání.
		add_filter( 'woocommerce_email_classes', array( __CLASS__, 'register_emails' ), 1000 );
		add_filter( 'woocommerce_email_actions', array( __CLASS__, 'email_actions' ) );

		// Email Template Customizer (VillaTheme) – povolí vlastní šablony pro tyto e-maily.
		add_filter( 'viwec_accept_email_type', array( __CLASS__, 'viwec_accept' ), 9999 );
	}

	public static function register_emails( $emails ) {
		require_once BOMBORA_SO_PATH . 'includes/emails/class-email-base.php';

		// Základní e-maily (pevné třídy).
		foreach ( self::map() as $key => $def ) {
			if ( isset( $emails[ $key ] ) ) {
				continue; // už registruje starý snippet / šablona
			}
			require_once BOMBORA_SO_PATH . 'includes/emails/' . $def[1];
			$emails[ $key ] = new $def[0]();
		}

		// E-maily vlastních stavů přidaných v administraci.
		require_once BOMBORA_SO_PATH . 'includes/emails/class-email-custom.php';
		foreach ( bombora_so_get_statuses() as $slug => $s ) {
			if ( ! empty( $s['core'] ) || empty( $s['email'] ) || isset( $emails[ $s['email_key'] ] ) ) {
				continue;
			}
			$emails[ $s['email_key'] ] = new Bombora_SO_Email_Custom( $slug, $s['email'], $s['label'] );
		}

		return $emails;
	}

	/**
	 * Instance e-mailu pro daný stav (nebo null).
	 *
	 * @param string $slug Slug stavu bez "wc-".
	 * @return WC_Email|null
	 */
	public static function email_for_status( $slug ) {
		$statuses = bombora_so_get_statuses();
		if ( empty( $statuses[ $slug ]['email'] ) || ! function_exists( 'WC' ) ) {
			return null;
		}
		foreach ( WC()->mailer()->get_emails() as $key => $email ) {
			if ( is_object( $email ) && isset( $email->id ) && $email->id === $statuses[ $slug ]['email'] ) {
				return $email;
			}
		}
		return null;
	}

	/**
	 * Odkaz na nastavení e-mailu ve WooCommerce.
	 */
	public static function settings_url( $slug ) {
		$email = self::email_for_status( $slug );
		if ( ! $email ) {
			return '';
		}
		foreach ( WC()->mailer()->get_emails() as $key => $obj ) {
			if ( $obj === $email ) {
				return admin_url( 'admin.php?page=wc-settings&tab=email&section=' . strtolower( $key ) );
			}
		}
		return '';
	}

	public static function email_actions( $actions ) {
		foreach ( array_keys( bombora_so_get_statuses() ) as $slug ) {
			$action = 'woocommerce_order_status_' . $slug;
			if ( ! in_array( $action, $actions, true ) ) {
				$actions[] = $action;
			}
		}
		return $actions;
	}

	public static function viwec_accept( $types ) {
		if ( ! is_array( $types ) ) {
			$types = array();
		}
		foreach ( bombora_so_get_statuses() as $s ) {
			if ( ! empty( $s['email'] ) && ! in_array( $s['email'], $types, true ) ) {
				$types[] = $s['email'];
			}
		}
		return $types;
	}
}
