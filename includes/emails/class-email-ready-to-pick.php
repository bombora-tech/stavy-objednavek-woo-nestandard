<?php
/**
 * E-mail zákazníkovi: Připraveno k vyzvednutí.
 *
 * @package Bombora\OrderStatuses
 */

defined( 'ABSPATH' ) || exit;

if ( class_exists( 'Bombora_SO_Email_Ready_To_Pick' ) ) {
	return;
}

class Bombora_SO_Email_Ready_To_Pick extends Bombora_SO_Email_Base {

	public function __construct() {
		$this->id              = 'ready_to_pick';
		$this->status_slug     = 'to_pick';
		$this->default_enabled = 'yes';
		$this->title           = __( 'Připraveno k vyzvednutí', 'stavy-objednavek' );
		$this->description     = __( 'Odesílá se zákazníkovi, když se objednávka přepne do stavu „K vyzvednutí“.', 'stavy-objednavek' );
		parent::__construct();
	}

	public function get_default_subject() {
		return __( 'Objednávka {order_number} je připravená k vyzvednutí', 'stavy-objednavek' );
	}

	public function get_default_heading() {
		return __( 'Objednávka je připravená k vyzvednutí', 'stavy-objednavek' );
	}
}
