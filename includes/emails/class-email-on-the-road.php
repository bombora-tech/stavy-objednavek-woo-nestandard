<?php
/**
 * E-mail zákazníkovi: Na cestě.
 *
 * @package Bombora\OrderStatuses
 */

defined( 'ABSPATH' ) || exit;

if ( class_exists( 'Bombora_SO_Email_On_The_Road' ) ) {
	return;
}

class Bombora_SO_Email_On_The_Road extends Bombora_SO_Email_Base {

	public function __construct() {
		$this->id              = 'on_the_road';
		$this->status_slug     = 'arrival-shipment';
		$this->default_enabled = 'yes';
		$this->title           = __( 'Na cestě', 'stavy-objednavek' );
		$this->description     = __( 'Odesílá se zákazníkovi, když se objednávka přepne do stavu „Na cestě“.', 'stavy-objednavek' );
		parent::__construct();
	}

	public function get_default_subject() {
		return __( 'Objednávka {order_number} je na cestě', 'stavy-objednavek' );
	}

	public function get_default_heading() {
		return __( 'Vaše objednávka je na cestě', 'stavy-objednavek' );
	}
}
