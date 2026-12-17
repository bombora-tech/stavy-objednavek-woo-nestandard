<?php
/**
 * Obecný e-mail pro vlastní stav (HTML).
 *
 * @package Bombora\OrderStatuses
 * @var WC_Order $order
 * @var string   $status_label
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_email_header', $email_heading, $email ); ?>

<p><?php esc_html_e( 'Dobrý den,', 'stavy-objednavek' ); ?></p>
<p><?php
/* translators: 1: číslo objednávky, 2: název stavu */
printf( esc_html__( 'Stav Vaší objednávky č. %1$s se změnil na: %2$s.', 'stavy-objednavek' ), esc_html( $order->get_order_number() ), '<strong>' . esc_html( $status_label ) . '</strong>' );
?></p>

<?php
do_action( 'woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email );
do_action( 'woocommerce_email_order_meta', $order, $sent_to_admin, $plain_text, $email );
do_action( 'woocommerce_email_customer_details', $order, $sent_to_admin, $plain_text, $email );

if ( $additional_content ) {
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
}

do_action( 'woocommerce_email_footer', $email );
