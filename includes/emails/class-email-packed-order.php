<?php
/**
 * E-mail zákazníkovi: Zabaleno.
 *
 * @package Bombora\OrderStatuses
 */

defined( 'ABSPATH' ) || exit;

if ( class_exists( 'Bombora_SO_Email_Packed_Order' ) ) {
	return;
}

class Bombora_SO_Email_Packed_Order extends Bombora_SO_Email_Base {

	public function __construct() {
		$this->id              = 'packed_order';
		$this->status_slug     = 'zabaleno';
		$this->default_enabled = 'yes';
		$this->title           = __( 'Zabaleno', 'stavy-objednavek' );
		$this->description     = __( 'Odesílá se zákazníkovi, když se objednávka přepne do stavu „Zabaleno“.', 'stavy-objednavek' );
		parent::__construct();
	}

	public function get_default_subject() {
		return __( 'Objednávka {order_number} je zabalená', 'stavy-objednavek' );
	}

	public function get_default_heading() {
		return __( 'Vaše objednávka je zabalená', 'stavy-objednavek' );
	}
}
