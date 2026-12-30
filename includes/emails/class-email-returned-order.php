<?php
/**
 * E-mail zákazníkovi: Vráceno na sklad.
 *
 * @package Bombora\OrderStatuses
 */

defined( 'ABSPATH' ) || exit;

if ( class_exists( 'Bombora_SO_Email_Returned_Order' ) ) {
	return;
}

class Bombora_SO_Email_Returned_Order extends Bombora_SO_Email_Base {

	public function __construct() {
		$this->id              = 'returned_order';
		$this->status_slug     = 'vraceno-na-sklad';
		$this->default_enabled = 'no';
		$this->title           = __( 'Vráceno na sklad', 'stavy-objednavek' );
		$this->description     = __( 'Odesílá se zákazníkovi, když se objednávka přepne do stavu „Vráceno na sklad“ (zásilka se vrací nebo se vrátila). Ve výchozím stavu vypnuto.', 'stavy-objednavek' );
		parent::__construct();
	}

	public function get_default_subject() {
		return __( 'Zásilka s objednávkou {order_number} se vrací zpět k nám', 'stavy-objednavek' );
	}

	public function get_default_heading() {
		return __( 'Zásilka se vrací zpět k nám', 'stavy-objednavek' );
	}
}
