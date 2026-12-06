<?php
/**
 * KYMEET — production fixes (product routing, scripts, schema)
 */
defined( 'ABSPATH' ) || exit;

/**
 * Keep WooCommerce product singles on post_type product (avoid 404 from generic query hooks).
 */
function kymeet_fix_product_main_query( $query ) {
	if ( is_admin() || ! $query->is_main_query() || ! function_exists( 'kymeet_wc_active' ) || ! kymeet_wc_active() ) {
		return;
	}
	if ( ! empty( $query->query_vars['product'] ) ) {
		$query->set( 'post_type', 'product' );
	}
}
add_action( 'pre_get_posts', 'kymeet_fix_product_main_query', 6 );

/**
 * Hide default Uncategorized from product meta / lists.
 */
function kymeet_filter_product_cat_terms( $terms, $post_id, $taxonomy ) {
	if ( is_admin() || 'product_cat' !== $taxonomy || ! is_array( $terms ) ) {
		return $terms;
	}
	$out = array();
	foreach ( $terms as $term ) {
		if ( $term instanceof WP_Term && 'uncategorized' === $term->slug ) {
			continue;
		}
		$out[] = $term;
	}
	return $out;
}
add_filter( 'get_the_terms', 'kymeet_filter_product_cat_terms', 10, 3 );

/**
 * KYMEET app: suppress legacy services / RUKN chrome on the storefront.
 */
function kymeet_app_suppress_legacy_chrome() {
	if ( ! function_exists( 'kymeet_store_active' ) || ! kymeet_store_active() ) {
		return;
	}
	echo '<style id="kymeet-app-legacy-hide">';
	echo 'body.kymeet-app #rukn-toc-tab,body.kymeet-app #rukn-toc-panel,body.kymeet-app #rukn-toc-backdrop{display:none!important}';
	echo 'body.kymeet-app .order-services-phonenumber,body.kymeet-app .order-services--overlay,body.kymeet-app .-order-services--single--popoover,body.kymeet-app .services-grid{display:none!important}';
	echo 'body.kymeet-app footer:not(.kymeet-site-footer):not(.qs-foot){display:none!important}';
	echo 'html body.kymeet-app footer.qs-foot{display:block!important;visibility:visible!important}';
	echo 'body.kymeet-app #loader{display:none!important;pointer-events:none!important}';
	echo 'body.kymeet-app.before-start{opacity:1!important;visibility:visible!important}';
	/* Cached Pepsi CSS hid all homepage sections not wrapped in .kymeet-v4 */
	echo 'body.kymeet-home .kapp-main>.kymeet-v4,body.kymeet-home .kapp-main>.v4-mq,body.kymeet-home main.kapp-main>.kymeet-v4{display:block!important;visibility:visible!important;opacity:1!important;width:100%!important;max-width:none!important}';
	echo 'body.kymeet-home .kapp-main{max-width:none!important}';
	echo '</style>';
}
add_action( 'wp_head', 'kymeet_app_suppress_legacy_chrome', 99 );

/**
 * Contrast / readability for Qissa homepage + leftover global heading colors.
 * Light hero/copy stays dark-on-cream; brand blocks / gold footer stay white-on-dark.
 */
function kymeet_app_contrast_css() {
	$css  = 'html body.kymeet-app .qs-hero__title,html body.kymeet-app .qs-hero__desc,html body.kymeet-app h1.qs-hero__title{color:#111!important;-webkit-text-fill-color:#111!important}';
	$css .= 'html body.kymeet-app .qs-hero__kicker{color:#C9A35A!important}';
	$css .= 'html body.kymeet-app .qs-sec__title,html body.kymeet-app .qs-card__name h3,html body.kymeet-app .qs-card__now,html body.kymeet-app .qs-card__vendor,html body.kymeet-app .qs-cat__label{color:#111!important}';
	$css .= 'html body.kymeet-app .qs-sec__sub,html body.kymeet-app .qs-hero__desc{color:#6B7280!important}';
	$css .= 'html body.kymeet-app .qs-brand__title,html body.kymeet-app .qs-brand__desc,html body.kymeet-app .qs-brand__count,html body.kymeet-app .qs-see-all--light{color:#fff!important;-webkit-text-fill-color:#fff!important}';
	$css .= 'html body.kymeet-app .qs-foot{background:linear-gradient(180deg,#1b1b1f,#121214)!important;color:#F7F4EE!important}';
	$css .= 'html body.kymeet-app .qs-foot h5,html body.kymeet-app .qs-foot a,html body.kymeet-app .qs-logo{color:#F7F4EE!important}';
	$css .= 'html body.kymeet-app .qs-foot p,html body.kymeet-app .qs-foot li,html body.kymeet-app .qs-foot__copy{color:rgba(247,244,238,.78)!important}';
	$css .= 'html body.kymeet-app .qs-bag,html body.kymeet-app .qs-bag b,html body.kymeet-app .qs-bag small,html body.kymeet-app .qs-brands__item{color:#fff!important}';
	$css .= 'html body.kymeet-app .qs-btn--primary{background:#C9A35A!important;color:#fff!important}';
	$css .= '@media (max-width:720px){';
	$css .= 'html body.kymeet-app .qs-hero__title{font-size:clamp(18px,5.8vw,26px)!important;white-space:nowrap!important;overflow:hidden!important;text-overflow:ellipsis!important;max-width:100%!important}';
	$css .= 'html body.kymeet-app .qs-hero__desc{font-size:12px!important;white-space:nowrap!important;overflow:hidden!important;text-overflow:ellipsis!important;max-width:100%!important}';
	$css .= 'html body.kymeet-app .qs-sec__title,html body.kymeet-app .qs-brand__title,html body.kymeet-app .qs-card__name h3,html body.kymeet-app .qs-cat__label{white-space:nowrap!important;overflow:hidden!important;text-overflow:ellipsis!important;max-width:100%!important}';
	$css .= '}';
	return $css;
}

function kymeet_app_contrast_overrides() {
	if ( ! function_exists( 'kymeet_store_active' ) || ! kymeet_store_active() ) {
		return;
	}
	echo '<style id="kymeet-contrast-fix">' . kymeet_app_contrast_css() . '</style>';
}
add_action( 'wp_head', 'kymeet_app_contrast_overrides', 9999 );

function kymeet_app_contrast_overrides_footer() {
	if ( ! function_exists( 'kymeet_store_active' ) || ! kymeet_store_active() ) {
		return;
	}
	echo '<style id="kymeet-contrast-fix-late">' . kymeet_app_contrast_css() . '</style>';
}
add_action( 'wp_footer', 'kymeet_app_contrast_overrides_footer', 9999 );

/**
 * Hero copy: drop currency mentions from description lines so mobile nowrap fits.
 * Matches qs-hero (Qissa redesign) and legacy v4-hero markup if still cached.
 */
function kymeet_app_hero_copy_replacements() {
	return array(
		'تشكيلة أصلية من البيوت المعروضة في المتجر، بأسعار بالجنيه.' => 'تشكيلة أصلية من البيوت المعروضة في المتجر.',
		'تشكيلة أصلية من البيوت المعروضة في المتجر، بأسعار بالجنيه'   => 'تشكيلة أصلية من البيوت المعروضة في المتجر',
		'، بأسعار بالجنيه.' => '.',
		'، بأسعار بالجنيه'  => '',
		' بأسعار بالجنيه.'  => '.',
		' بأسعار بالجنيه'   => '',
		'بالجنيه المصري.'   => '',
		'بالجنيه المصري'    => '',
		' بالجنيه.'         => '.',
		' بالجنيه'          => '',
	);
}

function kymeet_app_rewrite_hero_copy_html( $html ) {
	if ( ! is_string( $html ) || '' === $html ) {
		return $html;
	}
	if ( false === strpos( $html, 'v4-hero__copy' ) && false === strpos( $html, 'qs-hero__desc' ) ) {
		return $html;
	}
	$map  = kymeet_app_hero_copy_replacements();
	$html = str_replace( array_keys( $map ), array_values( $map ), $html );
	$html = preg_replace_callback(
		'/(<(?:div class="v4-hero__copy"|p class="qs-hero__desc")[^>]*>[\s\S]*?)(<\/(?:div|p)>)/u',
		static function ( $m ) {
			$chunk = $m[0];
			$chunk = preg_replace( '/[،,]?\s*بأسعار\s*بالجنيه(?:\s*المصري)?\.?/u', '', $chunk );
			$chunk = preg_replace( '/\s*\bEGP\b\.?/i', '', $chunk );
			return $chunk;
		},
		$html
	);
	return $html;
}

function kymeet_app_hero_copy_buffer_start() {
	if ( is_admin() || ! function_exists( 'kymeet_store_active' ) || ! kymeet_store_active() ) {
		return;
	}
	if ( ! is_front_page() && ! is_home() ) {
		return;
	}
	ob_start( 'kymeet_app_rewrite_hero_copy_html' );
}
add_action( 'template_redirect', 'kymeet_app_hero_copy_buffer_start', 0 );

/**
 * Shop/archive: no giant Woo category tiles or banner images (chips + grid on home cover categories).
 */
function kymeet_wc_app_shop_layout() {
	if ( ! function_exists( 'kymeet_store_active' ) || ! kymeet_store_active() || ! function_exists( 'kymeet_wc_active' ) || ! kymeet_wc_active() ) {
		return;
	}
	if ( ! function_exists( 'is_shop' ) || ( ! is_shop() && ! is_product_taxonomy() ) ) {
		return;
	}
	remove_filter( 'woocommerce_product_loop_start', 'woocommerce_maybe_show_product_subcategories', 10 );
	remove_action( 'woocommerce_archive_description', 'woocommerce_taxonomy_archive_description', 10 );
	remove_action( 'woocommerce_archive_description', 'woocommerce_product_archive_description', 10 );
}
add_action( 'wp', 'kymeet_wc_app_shop_layout', 20 );

function kymeet_wc_strip_archive_banner_images( $html ) {
	if ( ! function_exists( 'kymeet_app_ui_active' ) || ! kymeet_app_ui_active() ) {
		return $html;
	}
	if ( ! is_string( $html ) || '' === $html ) {
		return $html;
	}
	$html = preg_replace( '/<img[^>]*>/i', '', $html );
	$html = preg_replace( '/<figure[^>]*>\\s*<\\/figure>/i', '', $html );
	return $html;
}
add_filter( 'woocommerce_taxonomy_archive_description', 'kymeet_wc_strip_archive_banner_images' );
add_filter( 'woocommerce_product_archive_description', 'kymeet_wc_strip_archive_banner_images' );

/**
 * WC template compatibility marker (ThemeStatic still renders @single/product.php).
 */
function kymeet_wc_single_product_template_path() {
	return get_template_directory() . '/woocommerce/single-product.php';
}

/**
 * Omit empty aggregateRating from legacy schema pack (avoid fake review signals).
 */
function kymeet_schema_strip_empty_ratings( $data ) {
	if ( ! is_array( $data ) ) {
		return $data;
	}
	if ( isset( $data['aggregateRating'] ) && is_array( $data['aggregateRating'] ) ) {
		$rv = isset( $data['aggregateRating']['ratingValue'] ) ? trim( (string) $data['aggregateRating']['ratingValue'] ) : '';
		$rc = isset( $data['aggregateRating']['reviewCount'] ) ? trim( (string) $data['aggregateRating']['reviewCount'] ) : '';
		$cnt = isset( $data['aggregateRating']['ratingCount'] ) ? trim( (string) $data['aggregateRating']['ratingCount'] ) : '';
		if ( '' === $rv || ( '' === $rc && '' === $cnt ) ) {
			unset( $data['aggregateRating'] );
		}
	}
	return $data;
}
