<?php
/**
 * Společný základ pro e-maily vlastních stavů.
 *
 * Šablony: plugin/templates/emails/{id}.php
 * Přepis v šabloně webu: {child-theme}/woocommerce/emails/{id}.php (původní soubory v bricks-child dál fungují).
 *
 * @package Bombora\OrderStatuses
 */

defined( 'ABSPATH' ) || exit;

if ( class_exists( 'Bombora_SO_Email_Base' ) ) {
	return;
}

abstract class Bombora_SO_Email_Base extends WC_Email {

	/**
	 * Slug stavu bez "wc-", při jehož nastavení se e-mail odešle.
	 *
	 * @var string
	 */
	protected $status_slug = '';

	/**
	 * Výchozí stav zapnutí ("yes"/"no") pro nové instalace.
	 *
	 * @var string
	 */
	protected $default_enabled = 'yes';

	public function __construct() {
		$this->customer_email = true;
		$this->template_base  = BOMBORA_SO_PATH . 'templates/';
		$this->template_html  = 'emails/' . $this->id . '.php';
		$this->template_plain = 'emails/plain/' . $this->id . '.php';
		$this->placeholders   = array(
			'{order_date}'   => '',
			'{order_number}' => '',
		);

		add_action( 'woocommerce_order_status_' . $this->status_slug . '_notification', array( $this, 'trigger' ), 10, 2 );

		parent::__construct();
	}

	public function init_form_fields() {
		parent::init_form_fields();
		if ( isset( $this->form_fields['enabled'] ) ) {
			$this->form_fields['enabled']['default'] = $this->default_enabled;
		}
	}

	/**
	 * @param int           $order_id ID objednávky.
	 * @param WC_Order|bool $order    Objednávka.
	 */
	public function trigger( $order_id, $order = false ) {
		$this->setup_locale();

		if ( $order_id && ! is_a( $order, 'WC_Order' ) ) {
			$order = wc_get_order( $order_id );
		}

		if ( is_a( $order, 'WC_Order' ) ) {
			$this->object                         = $order;
			$this->recipient                      = $order->get_billing_email();
			$this->placeholders['{order_date}']   = wc_format_datetime( $order->get_date_created() );
			$this->placeholders['{order_number}'] = $order->get_order_number();
		}

		if ( $this->is_enabled() && $this->get_recipient() ) {
			$this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );
		}

		$this->restore_locale();
	}

	protected function template_args( $plain ) {
		return array(
			'order'              => $this->object,
			'email_heading'      => $this->get_heading(),
			'additional_content' => $this->get_additional_content(),
			'sent_to_admin'      => false,
			'plain_text'         => $plain,
			'email'              => $this,
		);
	}

	public function get_content_html() {
		return wc_get_template_html( $this->template_html, $this->template_args( false ), '', $this->template_base );
	}

	public function get_content_plain() {
		return wc_get_template_html( $this->template_plain, $this->template_args( true ), '', $this->template_base );
	}
}
