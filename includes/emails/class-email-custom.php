<?php
/**
 * E-mail zákazníkovi pro vlastní stav přidaný v administraci (WooCommerce → Stavy objednávek).
 * Ve výchozím stavu vypnutý – zapíná se ve WooCommerce → Nastavení → E-maily.
 *
 * Šablona: templates/emails/bombora-status.php (obecný text „stav se změnil na: …“).
 * Vlastní obsah: Email Template Customizer, nebo {child-theme}/woocommerce/emails/{id}.php.
 *
 * @package Bombora\OrderStatuses
 */

defined( 'ABSPATH' ) || exit;

if ( class_exists( 'Bombora_SO_Email_Custom' ) ) {
	return;
}

class Bombora_SO_Email_Custom extends Bombora_SO_Email_Base {

	/**
	 * Název stavu (pro text e-mailu).
	 *
	 * @var string
	 */
	public $status_label = '';

	/**
	 * @param string $slug  Slug stavu bez "wc-".
	 * @param string $id    ID e-mailu (bombora_<slug>).
	 * @param string $label Název stavu.
	 */
	public function __construct( $slug, $id, $label ) {
		$this->id              = $id;
		$this->status_slug     = $slug;
		$this->status_label    = $label;
		$this->default_enabled = 'no';
		/* translators: %s: název stavu */
		$this->title = sprintf( __( 'Stav: %s', 'stavy-objednavek' ), $label );
		/* translators: %s: název stavu */
		$this->description = sprintf( __( 'Odesílá se zákazníkovi, když se objednávka přepne do stavu „%s“. Vlastní stav přidaný ve WooCommerce → Stavy objednávek.', 'stavy-objednavek' ), $label );
		parent::__construct();

		// Theme override podle ID, jinak obecná šablona pluginu.
		if ( ! locate_template( 'woocommerce/emails/' . $id . '.php' ) ) {
			$this->template_html  = 'emails/bombora-status.php';
			$this->template_plain = 'emails/plain/bombora-status.php';
		}
	}

	public function get_default_subject() {
		/* translators: %s: název stavu */
		return sprintf( __( 'Objednávka {order_number}: %s', 'stavy-objednavek' ), $this->status_label );
	}

	public function get_default_heading() {
		return $this->status_label;
	}

	protected function template_args( $plain ) {
		$args                 = parent::template_args( $plain );
		$args['status_label'] = $this->status_label;
		return $args;
	}
}
