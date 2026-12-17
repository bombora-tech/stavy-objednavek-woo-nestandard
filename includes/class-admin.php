<?php
/**
 * Administrace: WooCommerce → Stavy objednávek.
 * Přehled všech stavů + přidání / úprava / smazání vlastních stavů.
 *
 * @package Bombora\OrderStatuses
 */

defined( 'ABSPATH' ) || exit;

class Bombora_SO_Admin {

	const PAGE       = 'bombora-order-statuses';
	const CAP        = 'manage_woocommerce';
	const MAX_SLUG   = 17; // post_status má max. 20 znaků včetně "wc-".
	const MAX_LABEL  = 50;

	/**
	 * Slugy, které nesmí vlastní stav použít.
	 */
	const RESERVED = array( 'pending', 'processing', 'on-hold', 'completed', 'cancelled', 'refunded', 'failed', 'checkout-draft', 'draft', 'trash', 'publish', 'private', 'future', 'auto-draft', 'inherit' );

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 60 );
		add_action( 'admin_post_bombora_so_save', array( __CLASS__, 'handle_save' ) );
		add_action( 'admin_post_bombora_so_delete', array( __CLASS__, 'handle_delete' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( BOMBORA_SO_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function url( array $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => self::PAGE ), $args ), admin_url( 'admin.php' ) );
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Stavy objednávek', 'stavy-objednavek' ) . '</a>' );
		return $links;
	}

	public static function menu() {
		add_submenu_page(
			'woocommerce',
			__( 'Stavy objednávek', 'stavy-objednavek' ),
			__( 'Stavy objednávek', 'stavy-objednavek' ),
			self::CAP,
			self::PAGE,
			array( __CLASS__, 'render' )
		);
	}

	/* ------------------------------------------------------------------ */
	/* Pomocníci                                                          */
	/* ------------------------------------------------------------------ */

	private static function hpos() {
		return class_exists( \Automattic\WooCommerce\Utilities\OrderUtil::class )
			&& \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();
	}

	/**
	 * @param string $key Stav s prefixem "wc-".
	 */
	private static function orders_url( $key ) {
		return self::hpos()
			? admin_url( 'admin.php?page=wc-orders&status=' . rawurlencode( $key ) )
			: admin_url( 'edit.php?post_type=shop_order&post_status=' . rawurlencode( $key ) );
	}

	/**
	 * @param string $key Stav s prefixem "wc-".
	 */
	private static function count( $key ) {
		$slug = 0 === strpos( $key, 'wc-' ) ? substr( $key, 3 ) : $key;
		return function_exists( 'wc_orders_count' ) ? (int) wc_orders_count( $slug ) : 0;
	}

	private static function badge( $label, $bg, $color ) {
		return sprintf(
			'<mark class="order-status" style="background:%1$s;color:%2$s;"><span>%3$s</span></mark>',
			esc_attr( sanitize_hex_color( $bg ) ? $bg : '#e5e5e5' ),
			esc_attr( sanitize_hex_color( $color ) ? $color : '#454545' ),
			esc_html( $label )
		);
	}

	/**
	 * Vygeneruje / očistí slug: malá písmena bez diakritiky, a–z 0–9 a pomlčky.
	 */
	public static function make_slug( $text ) {
		$slug = strtolower( remove_accents( (string) $text ) );
		$slug = preg_replace( '/[^a-z0-9]+/', '-', $slug );
		$slug = trim( (string) $slug, '-' );
		if ( strlen( $slug ) > self::MAX_SLUG ) {
			$slug = rtrim( substr( $slug, 0, self::MAX_SLUG ), '-' );
		}
		return $slug;
	}

	private static function back( array $args ) {
		wp_safe_redirect( self::url( $args ) );
		exit;
	}

	private static function fail( $message, array $keep = array() ) {
		set_transient( 'bombora_so_err_' . get_current_user_id(), $message, 120 );
		self::back( array_merge( $keep, array( 'bso_msg' => 'error' ) ) );
	}

	/* ------------------------------------------------------------------ */
	/* Uložení / smazání                                                  */
	/* ------------------------------------------------------------------ */

	public static function handle_save() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'Nemáte oprávnění.', 'stavy-objednavek' ), 403 );
		}
		check_admin_referer( 'bombora_so_save' );

		$post     = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification
		$editing  = isset( $post['original'] ) ? sanitize_key( $post['original'] ) : '';
		$custom   = bombora_so_custom_statuses_raw();
		$core     = bombora_so_core_statuses();
		$form_arg = $editing ? array( 'action' => 'edit', 'status' => $editing ) : array( 'action' => 'add' );

		$label = isset( $post['label'] ) ? trim( sanitize_text_field( $post['label'] ) ) : '';
		if ( '' === $label ) {
			self::fail( __( 'Vyplňte název stavu.', 'stavy-objednavek' ), $form_arg );
		}
		if ( function_exists( 'mb_substr' ) ) {
			$label = mb_substr( $label, 0, self::MAX_LABEL );
		}

		if ( $editing ) {
			if ( isset( $core[ $editing ] ) || ! isset( $custom[ $editing ] ) ) {
				self::fail( __( 'Tento stav nelze upravit.', 'stavy-objednavek' ) );
			}
			$slug = $editing; // slug se po vytvoření nemění
		} else {
			$slug = self::make_slug( ! empty( $post['slug'] ) ? $post['slug'] : $label );
			if ( '' === $slug ) {
				self::fail( __( 'Z názvu nejde vytvořit slug – zadejte ho ručně (a–z, 0–9, pomlčka).', 'stavy-objednavek' ), $form_arg );
			}
			if ( in_array( $slug, self::RESERVED, true ) || isset( $core[ $slug ] ) || isset( $custom[ $slug ] )
				|| array_key_exists( 'wc-' . $slug, wc_get_order_statuses() ) || get_post_status_object( 'wc-' . $slug ) ) {
				/* translators: %s: slug */
				self::fail( sprintf( __( 'Slug „%s“ už existuje nebo je rezervovaný. Zvolte jiný.', 'stavy-objednavek' ), $slug ), $form_arg );
			}
		}

		$statuses = wc_get_order_statuses();
		$after    = isset( $post['after'] ) ? sanitize_text_field( $post['after'] ) : 'wc-completed';
		if ( ! array_key_exists( $after, $statuses ) || 'wc-' . $slug === $after ) {
			$after = 'wc-completed';
		}

		$bg    = isset( $post['background'] ) ? sanitize_hex_color( $post['background'] ) : '';
		$color = isset( $post['color'] ) ? sanitize_hex_color( $post['color'] ) : '';

		$custom[ $slug ] = array(
			'label'      => $label,
			'after'      => $after,
			'paid'       => ! empty( $post['paid'] ),
			'background' => $bg ? $bg : '#e5e5e5',
			'color'      => $color ? $color : '#454545',
			'email'      => ! empty( $post['email'] ),
			'created'    => isset( $custom[ $slug ]['created'] ) ? $custom[ $slug ]['created'] : gmdate( 'Y-m-d H:i:s' ),
		);

		update_option( BOMBORA_SO_OPTION, $custom, true );
		bombora_so_flush_cache();

		// WPML – název stavu do Překladu řetězců.
		do_action( 'wpml_register_single_string', 'bombora-order-statuses', 'status_' . $slug, $label );

		self::back( array( 'bso_msg' => $editing ? 'updated' : 'added', 'bso_status' => $slug ) );
	}

	public static function handle_delete() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'Nemáte oprávnění.', 'stavy-objednavek' ), 403 );
		}
		$slug = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		check_admin_referer( 'bombora_so_delete_' . $slug );

		$custom = bombora_so_custom_statuses_raw();
		if ( ! isset( $custom[ $slug ] ) || isset( bombora_so_core_statuses()[ $slug ] ) ) {
			self::fail( __( 'Tento stav nelze smazat.', 'stavy-objednavek' ) );
		}

		$count = self::count( 'wc-' . $slug );
		if ( $count > 0 ) {
			/* translators: %d: počet objednávek */
			self::fail( sprintf( _n( 'Stav nelze smazat – je v něm %d objednávka. Nejdřív ji přesuňte do jiného stavu.', 'Stav nelze smazat – je v něm %d objednávek. Nejdřív je přesuňte do jiného stavu.', $count, 'stavy-objednavek' ), $count ) );
		}

		unset( $custom[ $slug ] );
		update_option( BOMBORA_SO_OPTION, $custom, true );
		delete_option( 'woocommerce_' . bombora_so_custom_email_id( $slug ) . '_settings' );
		bombora_so_flush_cache();

		self::back( array( 'bso_msg' => 'deleted' ) );
	}

	/* ------------------------------------------------------------------ */
	/* Výstup                                                             */
	/* ------------------------------------------------------------------ */

	public static function render() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$action = isset( $_GET['action'] ) ? sanitize_key( $_GET['action'] ) : '';
		$status = isset( $_GET['status'] ) ? sanitize_key( $_GET['status'] ) : '';
		// phpcs:enable

		echo '<div class="wrap bombora-so">';
		self::notices();

		if ( 'add' === $action ) {
			self::render_form( '' );
		} elseif ( 'edit' === $action && $status ) {
			self::render_form( $status );
		} else {
			self::render_list();
		}
		echo '</div>';
	}

	private static function notices() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$msg = isset( $_GET['bso_msg'] ) ? sanitize_key( $_GET['bso_msg'] ) : '';
		if ( ! $msg ) {
			return;
		}
		$texts = array(
			'added'   => __( 'Stav byl přidán. Pokud jste zaškrtli e-mail, zapněte ho ve WooCommerce → Nastavení → E-maily.', 'stavy-objednavek' ),
			'updated' => __( 'Stav byl uložen.', 'stavy-objednavek' ),
			'deleted' => __( 'Stav byl smazán.', 'stavy-objednavek' ),
		);
		if ( 'error' === $msg ) {
			$key  = 'bombora_so_err_' . get_current_user_id();
			$text = (string) get_transient( $key );
			delete_transient( $key );
			printf( '<div class="notice notice-error"><p>%s</p></div>', esc_html( $text ? $text : __( 'Akce se nezdařila.', 'stavy-objednavek' ) ) );
		} elseif ( isset( $texts[ $msg ] ) ) {
			printf( '<div class="notice notice-success is-dismissible"><p>%s</p></div>', esc_html( $texts[ $msg ] ) );
		}
	}

	private static function render_list() {
		$ours      = bombora_so_get_statuses();
		$paid      = function_exists( 'wc_get_is_paid_statuses' ) ? wc_get_is_paid_statuses() : array();
		$all       = wc_get_order_statuses();
		$wc_native = array( 'wc-pending', 'wc-processing', 'wc-on-hold', 'wc-completed', 'wc-cancelled', 'wc-refunded', 'wc-failed', 'wc-checkout-draft' );

		echo '<h1 class="wp-heading-inline">' . esc_html__( 'Stavy objednávek', 'stavy-objednavek' ) . '</h1> ';
		echo '<a href="' . esc_url( self::url( array( 'action' => 'add' ) ) ) . '" class="page-title-action">' . esc_html__( 'Přidat stav', 'stavy-objednavek' ) . '</a>';
		echo '<hr class="wp-header-end">';
		echo '<p>' . esc_html__( 'Všechny stavy objednávek na tomto webu v pořadí, v jakém se nabízejí u objednávky. Základní stavy Bombora jsou v kódu pluginu a nejdou smazat (závisí na nich Flash Services). Vlastní stavy můžete upravit nebo smazat, pokud v nich není žádná objednávka.', 'stavy-objednavek' ) . '</p>';

		echo '<table class="widefat striped"><thead><tr>';
		$heads = array(
			__( 'Stav', 'stavy-objednavek' ),
			__( 'Slug', 'stavy-objednavek' ),
			__( 'Objednávky', 'stavy-objednavek' ),
			__( 'Zaplacený', 'stavy-objednavek' ),
			__( 'E-mail zákazníkovi', 'stavy-objednavek' ),
			__( 'Typ', 'stavy-objednavek' ),
			'',
		);
		foreach ( $heads as $h ) {
			echo '<th>' . esc_html( $h ) . '</th>';
		}
		echo '</tr></thead><tbody>';

		foreach ( $all as $key => $label ) {
			$slug  = substr( $key, 3 );
			$mine  = isset( $ours[ $slug ] ) ? $ours[ $slug ] : null;
			$count = self::count( $key );

			if ( $mine ) {
				$type = ! empty( $mine['core'] ) ? __( 'Základní Bombora', 'stavy-objednavek' ) : __( 'Vlastní', 'stavy-objednavek' );
			} elseif ( in_array( $key, $wc_native, true ) ) {
				$type = 'WooCommerce';
			} else {
				$type = __( 'Jiný plugin', 'stavy-objednavek' );
			}

			echo '<tr>';
			echo '<td>' . ( $mine ? self::badge( $label, $mine['background'], $mine['color'] ) : '<mark class="order-status ' . esc_attr( sanitize_html_class( 'status-' . $slug ) ) . '"><span>' . esc_html( $label ) . '</span></mark>' ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput
			echo '<td><code>' . esc_html( $key ) . '</code></td>';
			echo '<td>' . ( $count ? '<a href="' . esc_url( self::orders_url( $key ) ) . '">' . esc_html( number_format_i18n( $count ) ) . '</a>' : '0' ) . '</td>';
			echo '<td>' . ( in_array( $slug, $paid, true ) ? '✓' : '–' ) . '</td>';

			// E-mail.
			echo '<td>';
			if ( $mine && ! empty( $mine['email'] ) ) {
				$email = Bombora_SO_Emails::email_for_status( $slug );
				$url   = Bombora_SO_Emails::settings_url( $slug );
				if ( $email ) {
					$on = $email->is_enabled();
					echo '<a href="' . esc_url( $url ) . '">' . esc_html( $email->get_title() ) . '</a> ';
					echo '<span style="color:' . ( $on ? '#0c942b' : '#b32d2e' ) . ';">(' . esc_html( $on ? __( 'zapnuto', 'stavy-objednavek' ) : __( 'vypnuto', 'stavy-objednavek' ) ) . ')</span>';
					echo '<br><code>' . esc_html( $email->id ) . '</code>';
				} else {
					echo '<code>' . esc_html( $mine['email'] ) . '</code>';
				}
			} else {
				echo '–';
			}
			echo '</td>';

			echo '<td>' . esc_html( $type ) . '</td>';

			// Akce.
			echo '<td style="white-space:nowrap;">';
			if ( $mine && empty( $mine['core'] ) ) {
				echo '<a class="button button-small" href="' . esc_url( self::url( array( 'action' => 'edit', 'status' => $slug ) ) ) . '">' . esc_html__( 'Upravit', 'stavy-objednavek' ) . '</a> ';
				if ( 0 === $count ) {
					echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline;" onsubmit="return confirm(\'' . esc_js( __( 'Opravdu smazat tento stav?', 'stavy-objednavek' ) ) . '\');">';
					echo '<input type="hidden" name="action" value="bombora_so_delete"><input type="hidden" name="status" value="' . esc_attr( $slug ) . '">';
					wp_nonce_field( 'bombora_so_delete_' . $slug );
					echo '<button type="submit" class="button button-small button-link-delete">' . esc_html__( 'Smazat', 'stavy-objednavek' ) . '</button></form>';
				} else {
					echo '<span class="description" title="' . esc_attr__( 'Stav s objednávkami nelze smazat.', 'stavy-objednavek' ) . '">' . esc_html__( 'nelze smazat', 'stavy-objednavek' ) . '</span>';
				}
			} elseif ( $mine ) {
				echo '<span class="description">🔒 ' . esc_html__( 'v kódu', 'stavy-objednavek' ) . '</span>';
			}
			echo '</td></tr>';
		}
		echo '</tbody></table>';

		echo '<p class="description" style="margin-top:12px;">' . esc_html__( 'Zaplacené stavy se počítají do tržeb a Analytics. E-maily se nastavují ve WooCommerce → Nastavení → E-maily, vlastní obsah v Email Template Customizeru. Názvy vlastních stavů přeložíte ve WPML → Překlad řetězců (doména „bombora-order-statuses“).', 'stavy-objednavek' ) . '</p>';
	}

	private static function render_form( $slug ) {
		$custom = bombora_so_custom_statuses_raw();
		$core   = bombora_so_core_statuses();

		if ( $slug && ( isset( $core[ $slug ] ) || ! isset( $custom[ $slug ] ) ) ) {
			echo '<h1>' . esc_html__( 'Stavy objednávek', 'stavy-objednavek' ) . '</h1>';
			echo '<div class="notice notice-error"><p>' . esc_html__( 'Tento stav nelze upravit (základní stav v kódu, nebo neexistuje).', 'stavy-objednavek' ) . '</p></div>';
			echo '<p><a href="' . esc_url( self::url() ) . '">&larr; ' . esc_html__( 'Zpět na přehled', 'stavy-objednavek' ) . '</a></p>';
			return;
		}

		$s = $slug ? $custom[ $slug ] : array(
			'label'      => '',
			'after'      => 'wc-completed',
			'paid'       => false,
			'background' => '#e5e5e5',
			'color'      => '#454545',
			'email'      => false,
		);

		$statuses = wc_get_order_statuses();
		unset( $statuses[ 'wc-' . $slug ] );

		echo '<h1>' . esc_html( $slug ? __( 'Upravit stav', 'stavy-objednavek' ) : __( 'Přidat stav', 'stavy-objednavek' ) ) . '</h1>';
		echo '<p><a href="' . esc_url( self::url() ) . '">&larr; ' . esc_html__( 'Zpět na přehled', 'stavy-objednavek' ) . '</a></p>';

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="bombora_so_save">';
		if ( $slug ) {
			echo '<input type="hidden" name="original" value="' . esc_attr( $slug ) . '">';
		}
		wp_nonce_field( 'bombora_so_save' );

		echo '<table class="form-table" role="presentation"><tbody>';

		// Název.
		echo '<tr><th scope="row"><label for="bso-label">' . esc_html__( 'Název', 'stavy-objednavek' ) . '</label></th><td>';
		echo '<input name="label" id="bso-label" type="text" class="regular-text" required maxlength="' . (int) self::MAX_LABEL . '" value="' . esc_attr( $s['label'] ) . '">';
		echo '<p class="description">' . esc_html__( 'Zobrazuje se v administraci a zákazníkovi v Můj účet. Česky – ostatní jazyky ve WPML → Překlad řetězců.', 'stavy-objednavek' ) . '</p></td></tr>';

		// Slug.
		echo '<tr><th scope="row"><label for="bso-slug">' . esc_html__( 'Slug', 'stavy-objednavek' ) . '</label></th><td>';
		if ( $slug ) {
			echo '<code>wc-' . esc_html( $slug ) . '</code><p class="description">' . esc_html__( 'Slug se po vytvoření nemění (objednávky jsou na něj uložené).', 'stavy-objednavek' ) . '</p>';
		} else {
			echo '<code>wc-</code><input name="slug" id="bso-slug" type="text" class="regular-text" maxlength="' . (int) self::MAX_SLUG . '" pattern="[a-z0-9-]*" placeholder="' . esc_attr__( 'vytvoří se z názvu', 'stavy-objednavek' ) . '">';
			/* translators: %d: max. počet znaků */
			echo '<p class="description">' . esc_html( sprintf( __( 'Nepovinné. Malá písmena bez diakritiky, číslice a pomlčky, max. %d znaků (např. ceka-na-platbu). Po uložení nejde změnit.', 'stavy-objednavek' ), self::MAX_SLUG ) ) . '</p>';
		}
		echo '</td></tr>';

		// Pozice.
		echo '<tr><th scope="row"><label for="bso-after">' . esc_html__( 'Pozice v seznamu', 'stavy-objednavek' ) . '</label></th><td>';
		echo '<select name="after" id="bso-after">';
		foreach ( $statuses as $key => $label ) {
			/* translators: %s: název stavu */
			echo '<option value="' . esc_attr( $key ) . '"' . selected( $s['after'], $key, false ) . '>' . esc_html( sprintf( __( 'za „%s“', 'stavy-objednavek' ), $label ) ) . '</option>';
		}
		echo '</select></td></tr>';

		// Barvy.
		echo '<tr><th scope="row">' . esc_html__( 'Barva štítku', 'stavy-objednavek' ) . '</th><td>';
		echo '<label>' . esc_html__( 'Pozadí', 'stavy-objednavek' ) . ' <input type="color" name="background" id="bso-bg" value="' . esc_attr( $s['background'] ) . '"></label> &nbsp; ';
		echo '<label>' . esc_html__( 'Text', 'stavy-objednavek' ) . ' <input type="color" name="color" id="bso-color" value="' . esc_attr( $s['color'] ) . '"></label> &nbsp; ';
		echo '<mark class="order-status" id="bso-preview" style="background:' . esc_attr( $s['background'] ) . ';color:' . esc_attr( $s['color'] ) . ';"><span>' . esc_html( $s['label'] ? $s['label'] : __( 'Náhled', 'stavy-objednavek' ) ) . '</span></mark>';
		echo '</td></tr>';

		// Zaplacený.
		echo '<tr><th scope="row">' . esc_html__( 'Zaplacený stav', 'stavy-objednavek' ) . '</th><td><label><input type="checkbox" name="paid" value="1"' . checked( ! empty( $s['paid'] ), true, false ) . '> ';
		echo esc_html__( 'Počítat objednávky v tomto stavu jako zaplacené (tržby, reporty, Analytics).', 'stavy-objednavek' ) . '</label></td></tr>';

		// E-mail.
		echo '<tr><th scope="row">' . esc_html__( 'E-mail zákazníkovi', 'stavy-objednavek' ) . '</th><td><label><input type="checkbox" name="email" value="1"' . checked( ! empty( $s['email'] ), true, false ) . '> ';
		echo esc_html__( 'Vytvořit e-mail pro tento stav', 'stavy-objednavek' ) . '</label>';
		echo '<p class="description">' . esc_html__( 'Objeví se ve WooCommerce → Nastavení → E-maily a v Email Template Customizeru. Je ve výchozím stavu vypnutý – zapněte ho až po nastavení textu/šablony. Výchozí text: „Stav Vaší objednávky č. X se změnil na: …“.', 'stavy-objednavek' ) . '</p></td></tr>';

		echo '</tbody></table>';
		submit_button( $slug ? __( 'Uložit změny', 'stavy-objednavek' ) : __( 'Přidat stav', 'stavy-objednavek' ) );
		echo '</form>';

		// Živý náhled štítku.
		?>
		<script>
		(function(){
			var l=document.getElementById('bso-label'),b=document.getElementById('bso-bg'),c=document.getElementById('bso-color'),p=document.getElementById('bso-preview');
			function u(){p.style.background=b.value;p.style.color=c.value;p.firstChild.textContent=l.value||'<?php echo esc_js( __( 'Náhled', 'stavy-objednavek' ) ); ?>';}
			[l,b,c].forEach(function(e){e.addEventListener('input',u);});
		})();
		</script>
		<?php
	}
}
