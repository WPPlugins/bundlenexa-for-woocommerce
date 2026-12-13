<?php
/**
 * Front-end rendering.
 *
 * @package WCSB
 */

defined( 'ABSPATH' ) || exit;

final class WCSB_Frontend {
	private $rendered = array();

	public function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_filter( 'body_class', array( $this, 'body_class' ) );
		add_action( 'wp', array( $this, 'maybe_replace_default_add_to_cart' ), 20 );
		add_action( 'woocommerce_single_product_summary', array( $this, 'render_popup_trigger' ), 29 );
		add_action( 'woocommerce_single_product_summary', array( $this, 'render_replacement' ), 30 );
		add_action( 'woocommerce_single_product_summary', array( $this, 'render_popup_trigger_after' ), 31 );
		add_action( 'wp_footer', array( $this, 'render_overlay_campaigns' ), 20 );
		add_shortcode( 'wcsb_campaign', array( $this, 'shortcode' ) );
	}

	public function enqueue_assets() {
		if ( ! is_product() ) {
			return;
		}
		$product = WCSB_Utils::get_wc_product_from_context();
		if ( ! $product || empty( WCSB_Utils::campaigns_for_product( $product->get_id() ) ) ) {
			return;
		}
		$this->enqueue_frontend_assets();
	}

	private function enqueue_frontend_assets() {
		wp_enqueue_style( 'wcsb-frontend', WCSB_URL . 'assets/css/frontend.css', array(), WCSB_VERSION );
		wp_enqueue_script( 'wcsb-frontend', WCSB_URL . 'assets/js/frontend.js', array( 'jquery' ), WCSB_VERSION, true );
		wp_localize_script( 'wcsb-frontend', 'WCSB_FRONT', array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'wcsb_frontend' ),
			'currency' => get_woocommerce_currency(),
			'i18n'    => array(
				'chooseVariation' => __( 'Please choose all required options.', 'bundlenexa-for-woocommerce' ),
				'variationError'  => __( 'A matching variation could not be found.', 'bundlenexa-for-woocommerce' ),
			),
		) );
	}

	public function body_class( $classes ) {
		if ( ! is_product() ) {
			return $classes;
		}
		$product = WCSB_Utils::get_wc_product_from_context();
		if ( $product ) {
			foreach ( WCSB_Utils::campaigns_for_product( $product->get_id() ) as $data ) {
				if ( 'in_page' === $data['display_style'] ) {
					$classes[] = 'wcsb-bundle-replaces-atc';
					break;
				}
			}
		}
		return $classes;
	}

	public function maybe_replace_default_add_to_cart() {
		if ( ! is_product() ) {
			return;
		}

		$product = WCSB_Utils::get_wc_product_from_context();
		if ( ! $product ) {
			return;
		}

		foreach ( WCSB_Utils::campaigns_for_product( $product->get_id() ) as $data ) {
			if ( 'in_page' === $data['display_style'] ) {
				// Replace WooCommerce's native product form with the bundle UI.
				remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30 );
				return;
			}
		}
	}

	public function render_popup_trigger() {
		$this->render_popup_trigger_at( 'before' );
	}

	public function render_popup_trigger_after() {
		$this->render_popup_trigger_at( 'after' );
	}

	private function render_popup_trigger_at( $position ) {
		$product = WCSB_Utils::get_wc_product_from_context();
		if ( ! $product ) {
			return;
		}

		foreach ( WCSB_Utils::campaigns_for_product( $product->get_id() ) as $campaign_id => $data ) {
			if ( 'popup' !== $data['display_style'] || $position !== $data['placement'] ) {
				continue;
			}

			$key = $campaign_id . ':popup-trigger';
			if ( isset( $this->rendered[ $key ] ) ) {
				continue;
			}
			$this->rendered[ $key ] = true;
			?>
			<button type="button"
				class="wcsb-popup-trigger"
				data-wcsb-open="wcsb-modal-<?php echo esc_attr( $campaign_id ); ?>"
				style="--wcsb-popup-button: <?php echo esc_attr( $data['button_color'] ); ?>; --wcsb-popup-button-text: <?php echo esc_attr( $data['button_text_color'] ); ?>;">
				<?php echo esc_html( $data['floating_text'] ? $data['floating_text'] : __( 'View Bundle Offer', 'bundlenexa-for-woocommerce' ) ); ?>
			</button>
			<?php
		}
	}

	public function render_replacement() {
		$product = WCSB_Utils::get_wc_product_from_context();
		if ( ! $product ) {
			return;
		}

		foreach ( WCSB_Utils::campaigns_for_product( $product->get_id() ) as $campaign_id => $data ) {
			if ( 'in_page' === $data['display_style'] ) {
				$this->render_campaign( $campaign_id, $data, $product, 'in_page' );
			}
		}
	}


	public function render_overlay_campaigns() {
		if ( ! is_product() ) {
			return;
		}
		$product = WCSB_Utils::get_wc_product_from_context();
		if ( ! $product ) {
			return;
		}
		foreach ( WCSB_Utils::campaigns_for_product( $product->get_id() ) as $campaign_id => $data ) {
			if ( 'popup' === $data['display_style'] || 'floating' === $data['display_style'] ) {
				$this->render_campaign( $campaign_id, $data, $product, $data['display_style'] );
			}
		}
	}

	public function shortcode( $atts ) {
		$atts = shortcode_atts( array( 'id' => 0 ), $atts, 'wcsb_campaign' );
		$campaign_id = absint( $atts['id'] );
		if ( ! $campaign_id || ! WCSB_Utils::is_campaign_active( $campaign_id ) ) {
			return '';
		}
		$product = WCSB_Utils::get_wc_product_from_context();
		if ( ! $product ) {
			return '';
		}
		$data = WCSB_Utils::get_campaign( $campaign_id );
		if ( ! WCSB_Utils::product_matches_campaign( $product->get_id(), $data ) ) {
			return '';
		}
		$this->enqueue_frontend_assets();
		ob_start();
		$style = in_array( $data['display_style'], array( 'in_page', 'popup', 'floating' ), true ) ? $data['display_style'] : 'in_page';
		if ( 'popup' === $style ) {
			$this->render_popup_shortcode_trigger( $campaign_id, $data );
		}
		$this->render_campaign( $campaign_id, $data, $product, $style );
		return ob_get_clean();
	}

	private function render_popup_shortcode_trigger( $campaign_id, $data ) {
		?>
		<button type="button"
			class="wcsb-popup-trigger wcsb-popup-trigger-shortcode"
			data-wcsb-open="wcsb-modal-<?php echo esc_attr( $campaign_id ); ?>"
			style="--wcsb-popup-button: <?php echo esc_attr( $data['button_color'] ); ?>; --wcsb-popup-button-text: <?php echo esc_attr( $data['button_text_color'] ); ?>;">
			<?php echo esc_html( $data['floating_text'] ? $data['floating_text'] : __( 'View Bundle Offer', 'bundlenexa-for-woocommerce' ) ); ?>
		</button>
		<?php
	}

	private function render_campaign( $campaign_id, $data, $trigger_product, $style ) {
		$key = $campaign_id . ':' . $style;
		if ( isset( $this->rendered[ $key ] ) ) {
			return;
		}
		$this->rendered[ $key ] = true;

		$view = 'in-page.php';
		if ( 'popup' === $style ) {
			$view = 'popup.php';
		} elseif ( 'floating' === $style ) {
			$view = 'floating.php';
		}
		$wcsb_campaign_id = $campaign_id;
		$wcsb_data = $data;
		$wcsb_trigger_product = $trigger_product;
		include WCSB_PATH . 'templates/frontend/' . $view;
	}
}
