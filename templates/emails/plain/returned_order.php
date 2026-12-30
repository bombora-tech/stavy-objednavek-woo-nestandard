<?php
/**
 * E-mail „returned_order“ (prostý text).
 *
 * @package Bombora\OrderStatuses
 * @var WC_Order $order
 */

defined( 'ABSPATH' ) || exit;

echo "=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=\n";
echo esc_html( wp_strip_all_tags( $email_heading ) ) . "\n";
echo "=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=\n\n";

esc_html_e( 'Dobrý den,', 'stavy-objednavek' );
echo "\n\n";
printf( esc_html__( 'Zásilka s Vaší objednávkou č. %s nebyla doručena ani vyzvednuta a dopravce ji vrací zpět na náš sklad. Pokud o ni máte stále zájem, odpovězte prosím na tento e-mail a domluvíme se na dalším postupu.', 'stavy-objednavek' ), esc_html( $order->get_order_number() ) );
echo "\n\n----------------------------------------\n\n";

do_action( 'woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email );
echo "\n----------------------------------------\n\n";
do_action( 'woocommerce_email_order_meta', $order, $sent_to_admin, $plain_text, $email );
do_action( 'woocommerce_email_customer_details', $order, $sent_to_admin, $plain_text, $email );

if ( $additional_content ) {
	echo esc_html( wp_strip_all_tags( wptexturize( $additional_content ) ) );
	echo "\n\n----------------------------------------\n\n";
}

echo wp_kses_post( apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text' ) ) );
