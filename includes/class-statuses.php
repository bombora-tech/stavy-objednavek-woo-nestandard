<?php
/**
 * Registrace stavů, pořadí v seznamu, hromadné akce, barvy a reporty.
 *
 * @package Bombora\OrderStatuses
 */

defined( 'ABSPATH' ) || exit;

class Bombora_SO_Statuses {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ), 5 );
		add_filter( 'wc_order_statuses', array( __CLASS__, 'add_to_order_statuses' ), 20 );

		// Zaplacené stavy → počítají se do tržeb, Analytics a $order->is_paid().
		add_filter( 'woocommerce_order_is_paid_statuses', array( __CLASS__, 'paid_statuses' ) );
		add_filter( 'woocommerce_reports_order_statuses', array( __CLASS__, 'report_statuses' ) );

		// Hromadné akce (HPOS i starý seznam). Samotné zpracování "mark_*" dělá WooCommerce.
		add_filter( 'bulk_actions-woocommerce_page_wc-orders', array( __CLASS__, 'bulk_actions' ), 20 );
		add_filter( 'bulk_actions-edit-shop_order', array( __CLASS__, 'bulk_actions' ), 20 );

		add_action( 'admin_head', array( __CLASS__, 'admin_css' ) );
	}

	public static function register() {
		foreach ( bombora_so_get_statuses() as $slug => $s ) {
			register_post_status(
				'wc-' . $slug,
				array(
					'label'                     => $s['label'],
					'public'                    => true, // stejně jako původní snippety
					'exclude_from_search'       => false,
					'show_in_admin_all_list'    => true,
					'show_in_admin_status_list' => true,
					/* translators: %s: počet objednávek */
					'label_count'               => _n_noop( $s['label'] . ' <span class="count">(%s)</span>', $s['label'] . ' <span class="count">(%s)</span>' ), // phpcs:ignore WordPress.WP.I18n
				)
			);
		}
	}

	/**
	 * Vloží stavy za zvolený stav (např. za "Zpracovává se").
	 * Nejdřív je odstraní, aby nevznikaly duplicity, kdyby běžel i starý snippet.
	 */
	public static function add_to_order_statuses( $order_statuses ) {
		$ours = bombora_so_get_statuses();

		foreach ( array_keys( $ours ) as $slug ) {
			unset( $order_statuses[ 'wc-' . $slug ] );
		}

		foreach ( $ours as $slug => $s ) {
			$new      = array();
			$inserted = false;
			foreach ( $order_statuses as $key => $label ) {
				$new[ $key ] = $label;
				if ( $key === $s['after'] ) {
					$new[ 'wc-' . $slug ] = $s['label'];
					$inserted             = true;
				}
			}
			if ( ! $inserted ) {
				$new[ 'wc-' . $slug ] = $s['label'];
			}
			$order_statuses = $new;
		}

		return $order_statuses;
	}

	public static function paid_statuses( $statuses ) {
		foreach ( bombora_so_get_statuses() as $slug => $s ) {
			if ( ! empty( $s['paid'] ) && ! in_array( $slug, $statuses, true ) ) {
				$statuses[] = $slug;
			}
		}
		return $statuses;
	}

	public static function report_statuses( $statuses ) {
		if ( ! is_array( $statuses ) ) {
			return $statuses;
		}
		// Rozšiřujeme jen "zaplacené" reporty (ty obsahují completed).
		if ( in_array( 'completed', $statuses, true ) ) {
			$statuses = self::paid_statuses( $statuses );
		}
		return $statuses;
	}

	public static function bulk_actions( $actions ) {
		foreach ( bombora_so_get_statuses() as $slug => $s ) {
			/* translators: %s: název stavu */
			$actions[ 'mark_' . $slug ] = sprintf( __( 'Změnit stav na: %s', 'stavy-objednavek' ), $s['label'] );
		}
		return $actions;
	}

	public static function admin_css() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! in_array( $screen->id, array( 'woocommerce_page_wc-orders', 'edit-shop_order', 'shop_order', 'woocommerce_page_bombora-order-statuses' ), true ) ) {
			return;
		}

		$css = '';
		if ( 'woocommerce_page_bombora-order-statuses' === $screen->id ) {
			// Na vlastní stránce nejsou načtené styly WooCommerce – základní vzhled štítku.
			$css .= '.bombora-so mark.order-status{display:inline-flex;line-height:2.5em;color:#454545;background:#e5e5e5;border-radius:4px;border-bottom:1px solid rgba(0,0,0,.05);margin:-.25em 0;cursor:inherit!important;white-space:nowrap;max-width:100%;}'
				. '.bombora-so mark.order-status>span{margin:0 1em;overflow:hidden;text-overflow:ellipsis;}'
				. '.bombora-so .status-processing{background:#c6e1c6;color:#2c4700}.bombora-so .status-on-hold{background:#f8dda7;color:#94660c}'
				. '.bombora-so .status-completed{background:#c8d7e1;color:#2e4453}.bombora-so .status-failed{background:#eba3a3;color:#761919}'
				. '.bombora-so .status-trash{background:#eba3a3;color:#761919}.bombora-so td{vertical-align:middle}';
		}
		foreach ( bombora_so_get_statuses() as $slug => $s ) {
			$class = sanitize_html_class( 'status-' . $slug );
			$css  .= sprintf(
				'.order-status.%1$s{background:%2$s;color:%3$s;}',
				$class,
				sanitize_hex_color( $s['background'] ),
				sanitize_hex_color( $s['color'] )
			);
		}
		echo '<style id="bombora-order-statuses">' . $css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
}
