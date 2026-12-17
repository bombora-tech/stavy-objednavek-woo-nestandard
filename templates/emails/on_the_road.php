<?php
/**
 * E-mail „on_the_road“ (HTML).
 *
 * Lze přepsat zkopírováním do: {child-theme}/woocommerce/emails/on_the_road.php
 *
 * @package Bombora\OrderStatuses
 * @var WC_Order $order
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_email_header', $email_heading, $email ); ?>

<p><?php esc_html_e( 'Dobrý den,', 'stavy-objednavek' ); ?></p>
<p><?php printf( esc_html__( 'Vaše objednávka č. %s je na cestě. Dopravce Vás bude kontaktovat ohledně doručení.', 'stavy-objednavek' ), esc_html( $order->get_order_number() ) ); ?></p>

<?php
do_action( 'woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email );
do_action( 'woocommerce_email_order_meta', $order, $sent_to_admin, $plain_text, $email );
do_action( 'woocommerce_email_customer_details', $order, $sent_to_admin, $plain_text, $email );

if ( $additional_content ) {
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
}

do_action( 'woocommerce_email_footer', $email );
