<?php
/**
 * KYMEET Meta (Facebook) Pixel — PageView, ViewContent, AddToCart, InitiateCheckout, Purchase.
 *
 * Pixel ID sources (first non-empty wins):
 * 1) Constant KYMEET_META_PIXEL_ID
 * 2) Option  kymeet_meta_pixel_id
 *
 * Set via: update_option( 'kymeet_meta_pixel_id', 'YOUR_PIXEL_ID' );
 */
defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'kymeet_meta_pixel_id' ) ) {
	function kymeet_meta_pixel_id() {
		$id = '';
		if ( defined( 'KYMEET_META_PIXEL_ID' ) && KYMEET_META_PIXEL_ID ) {
			$id = (string) KYMEET_META_PIXEL_ID;
		}
		if ( ! $id ) {
			$id = (string) get_option( 'kymeet_meta_pixel_id', '' );
		}
		$id = preg_replace( '/\D+/', '', $id );
		return apply_filters( 'kymeet_meta_pixel_id', $id );
	}
}

if ( ! function_exists( 'kymeet_meta_pixel_enabled' ) ) {
	function kymeet_meta_pixel_enabled() {
		return (bool) kymeet_meta_pixel_id();
	}
}

/**
 * Base Pixel bootstrap in <head> (non-blocking). Skips when no Pixel ID configured.
 */
function kymeet_meta_pixel_head() {
	if ( ! function_exists( 'kymeet_store_active' ) || ! kymeet_store_active() ) {
		return;
	}
	$id = kymeet_meta_pixel_id();
	if ( ! $id ) {
		return;
	}
	?>
	<!-- KYMEET Meta Pixel -->
	<script>
	!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?
	n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;
	n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;
	t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script',
	'https://connect.facebook.net/en_US/fbevents.js');
	fbq('init','<?php echo esc_js( $id ); ?>');
	fbq('track','PageView');
	</script>
	<noscript><img height="1" width="1" style="display:none" alt=""
		src="https://www.facebook.com/tr?id=<?php echo esc_attr( $id ); ?>&ev=PageView&noscript=1"/></noscript>
	<!-- End KYMEET Meta Pixel -->
	<?php
}
add_action( 'wp_head', 'kymeet_meta_pixel_head', 5 );

/**
 * Shared tracker helper + contextual events (ViewContent / InitiateCheckout / Purchase).
 */
function kymeet_meta_pixel_footer() {
	if ( ! function_exists( 'kymeet_store_active' ) || ! kymeet_store_active() ) {
		return;
	}
	if ( ! kymeet_meta_pixel_enabled() ) {
		echo '<script>window.kymeetMetaTrack=function(){};window.KYMEET_META={enabled:false};</script>';
		return;
	}

	$payload = array(
		'enabled' => true,
		'currency' => function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : 'EGP',
	);

	/* ViewContent — single product */
	if ( function_exists( 'is_product' ) && is_product() ) {
		$product = function_exists( 'wc_get_product' ) ? wc_get_product( get_the_ID() ) : null;
		if ( $product ) {
			$payload['viewContent'] = array(
				'content_ids'  => array( (string) $product->get_id() ),
				'content_name' => $product->get_name(),
				'content_type' => 'product',
				'value'        => (float) $product->get_price(),
				'currency'     => $payload['currency'],
			);
		}
	}

	/* InitiateCheckout — checkout page (not order received) */
	if ( function_exists( 'is_checkout' ) && is_checkout() && ! ( function_exists( 'is_order_received_page' ) && is_order_received_page() ) ) {
		$cart = function_exists( 'WC' ) && WC()->cart ? WC()->cart : null;
		if ( $cart ) {
			$ids = array();
			foreach ( $cart->get_cart() as $item ) {
				if ( ! empty( $item['product_id'] ) ) {
					$ids[] = (string) $item['product_id'];
				}
			}
			$payload['initiateCheckout'] = array(
				'content_ids'  => $ids,
				'num_items'    => (int) $cart->get_cart_contents_count(),
				'value'        => (float) $cart->get_total( 'edit' ),
				'currency'     => $payload['currency'],
				'content_type' => 'product',
			);
		} else {
			$payload['initiateCheckout'] = array(
				'content_type' => 'product',
				'currency'     => $payload['currency'],
			);
		}
	}

	/* Purchase — thank-you / order received */
	if ( function_exists( 'is_order_received_page' ) && is_order_received_page() ) {
		$order_id = absint( get_query_var( 'order-received' ) );
		$order    = $order_id && function_exists( 'wc_get_order' ) ? wc_get_order( $order_id ) : false;
		if ( $order ) {
			$ids = array();
			foreach ( $order->get_items() as $item ) {
				$pid = $item->get_product_id();
				if ( $pid ) {
					$ids[] = (string) $pid;
				}
			}
			$payload['purchase'] = array(
				'content_ids'  => $ids,
				'content_type' => 'product',
				'value'        => (float) $order->get_total(),
				'currency'     => $order->get_currency() ? $order->get_currency() : $payload['currency'],
				'num_items'    => (int) $order->get_item_count(),
			);
			$payload['purchaseEventId'] = 'order_' . $order->get_id();
		}
	}

	?>
	<script>
	(function(){
		var META=<?php echo wp_json_encode( $payload ); ?>;
		window.KYMEET_META=META;
		window.kymeetMetaTrack=function(eventName, params, opts){
			try{
				if(typeof fbq!=='function') return;
				params=params||{};
				opts=opts||{};
				if(opts.eventID){ fbq('track', eventName, params, {eventID: opts.eventID}); }
				else { fbq('track', eventName, params); }
			}catch(e){}
		};
		if(META.viewContent){ kymeetMetaTrack('ViewContent', META.viewContent); }
		if(META.initiateCheckout){ kymeetMetaTrack('InitiateCheckout', META.initiateCheckout); }
		if(META.purchase){ kymeetMetaTrack('Purchase', META.purchase, META.purchaseEventId ? {eventID: META.purchaseEventId} : {}); }
	})();
	</script>
	<?php
}
add_action( 'wp_footer', 'kymeet_meta_pixel_footer', 20 );

/**
 * WooCommerce thank-you hook backup (covers themes that skip order-received body class timing).
 */
function kymeet_meta_pixel_thankyou( $order_id ) {
	if ( ! kymeet_meta_pixel_enabled() || ! $order_id || ! function_exists( 'wc_get_order' ) ) {
		return;
	}
	$order = wc_get_order( $order_id );
	if ( ! $order ) {
		return;
	}
	$ids = array();
	foreach ( $order->get_items() as $item ) {
		$pid = $item->get_product_id();
		if ( $pid ) {
			$ids[] = (string) $pid;
		}
	}
	$data = array(
		'content_ids'  => $ids,
		'content_type' => 'product',
		'value'        => (float) $order->get_total(),
		'currency'     => $order->get_currency() ? $order->get_currency() : 'EGP',
		'num_items'    => (int) $order->get_item_count(),
	);
	$eid = 'order_' . $order->get_id();
	echo '<script>document.addEventListener("DOMContentLoaded",function(){if(window.__kymeetPurchaseSent)return;window.__kymeetPurchaseSent=1;if(typeof kymeetMetaTrack==="function"){kymeetMetaTrack("Purchase",' . wp_json_encode( $data ) . ',{eventID:' . wp_json_encode( $eid ) . '});}});</script>';
}
add_action( 'woocommerce_thankyou', 'kymeet_meta_pixel_thankyou', 20 );

/**
 * Appearance → Customize: Meta Pixel ID field.
 */
function kymeet_meta_pixel_customize( $wp_customize ) {
	$wp_customize->add_section(
		'kymeet_meta_pixel',
		array(
			'title'    => 'KYMEET — Meta Pixel',
			'priority' => 165,
		)
	);
	$wp_customize->add_setting(
		'kymeet_meta_pixel_id',
		array(
			'type'              => 'option',
			'capability'        => 'edit_theme_options',
			'sanitize_callback' => static function ( $v ) {
				return preg_replace( '/\D+/', '', (string) $v );
			},
			'default'           => '',
		)
	);
	$wp_customize->add_control(
		'kymeet_meta_pixel_id',
		array(
			'label'       => 'Meta Pixel ID',
			'description' => 'Digits only. Leave empty to disable Pixel loading. Events: PageView, ViewContent, AddToCart, InitiateCheckout, Purchase.',
			'section'     => 'kymeet_meta_pixel',
			'type'        => 'text',
		)
	);
}
add_action( 'customize_register', 'kymeet_meta_pixel_customize' );
