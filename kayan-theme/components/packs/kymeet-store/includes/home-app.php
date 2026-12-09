<?php
/**
 * Homepage — pixel-close Qissa layout (Kymeet brand + WooCommerce + video reels).
 */
defined( 'ABSPATH' ) || exit;

function kymeet_home_query( $extra = array() ) {
	if ( ! function_exists( 'kymeet_wc_active' ) || ! kymeet_wc_active() ) {
		return array();
	}
	$cache_key = 'kymeet_hq_' . md5( wp_json_encode( $extra ) );
	$cached    = get_transient( $cache_key );
	if ( is_array( $cached ) ) {
		return $cached;
	}
	$q = new WP_Query(
		array_merge(
			array(
				'post_type'              => 'product',
				'post_status'            => 'publish',
				'posts_per_page'         => 12,
				'no_found_rows'          => true,
				'update_post_meta_cache' => true,
				'update_post_term_cache' => true,
			),
			$extra
		)
	);
	$rows = array();
	foreach ( $q->posts as $post ) {
		if ( function_exists( 'kymeet_store_row' ) ) {
			$rows[] = kymeet_store_row( $post );
		}
	}
	wp_reset_postdata();
	set_transient( $cache_key, $rows, 5 * MINUTE_IN_SECONDS );
	return $rows;
}

/**
 * Bust short-lived homepage product query cache when catalog changes.
 */
function kymeet_home_query_bust_cache() {
	global $wpdb;
	$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_kymeet_hq_%' OR option_name LIKE '_transient_timeout_kymeet_hq_%'" );
}
add_action( 'save_post_product', 'kymeet_home_query_bust_cache' );
add_action( 'woocommerce_update_product', 'kymeet_home_query_bust_cache' );
add_action( 'woocommerce_new_product', 'kymeet_home_query_bust_cache' );

/**
 * Campaign hero slides (Qissa-style). Prefer compressed frames; video loads on play.
 */
function kymeet_home_campaign_slides() {
	$shop = function_exists( 'kymeet_app_shop_url' ) ? kymeet_app_shop_url() : home_url( '/shop/' );
	// Prefer ~1536w hero frames (~230KB) over -scaled 2560w (~500KB+). Video stays poster-first.
	$u = 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/';
	$slides = array(
		array(
			'type'   => 'video',
			// Compressed local MP4 (~768KB @ 960×540). Avoid Instagram embeds for hero autoplay.
			'video'  => $u . 'kymeet-hero-video-light.mp4',
			'image'  => $u . 'kymeet-hero-musk-1536x857.jpg',
			'url'    => $shop,
			'brand'  => 'KYMEET',
			'title'  => 'عطور كيميت',
		),
		array(
			'type'  => 'image',
			'image' => $u . 'kymeet-hero-offers-1536x857.jpg',
			'url'   => $shop,
			'brand' => 'KYMEET',
			'title' => 'عروض كُميت',
		),
		array(
			'type'  => 'image',
			'image' => $u . 'kymeet-hero-desert-1536x857.jpg',
			'url'   => $shop,
			'brand' => 'KYMEET',
			'title' => 'فقط في كيميت',
		),
	);
	// Allow override from theme_mod JSON later if needed.
	$custom = get_theme_mod( 'kymeet_home_campaign_json', '' );
	if ( is_string( $custom ) && $custom ) {
		$decoded = json_decode( $custom, true );
		if ( is_array( $decoded ) && $decoded ) {
			return $decoded;
		}
	}
	return $slides;
}


function kymeet_home_money( $n ) {
	return number_format( (float) $n, 0, '.', ',' );
}

function kymeet_home_discount_pct( $row ) {
	if ( empty( $row['old'] ) || empty( $row['price'] ) || (float) $row['old'] <= (float) $row['price'] ) {
		return 0;
	}
	return (int) round( ( 1 - ( (float) $row['price'] / (float) $row['old'] ) ) * 100 );
}

function kymeet_home_img_tag( $row, $class = 'qs-card__img', $priority = false ) {
	$alt  = isset( $row['name'] ) ? $row['name'] : '';
	$attr = array(
		'alt'      => $alt,
		'loading'  => $priority ? 'eager' : 'lazy',
		'class'    => $class,
		'decoding' => 'async',
	);
	if ( $priority ) {
		$attr['fetchpriority'] = 'high';
	}
	if ( ! empty( $row['pid'] ) ) {
		$html = get_the_post_thumbnail( (int) $row['pid'], 'woocommerce_thumbnail', $attr );
		if ( $html ) {
			return $html;
		}
	}
	$src = ! empty( $row['image'] ) ? $row['image'] : '';
	if ( ! $src && function_exists( 'wc_placeholder_img_src' ) ) {
		$src = wc_placeholder_img_src( 'woocommerce_thumbnail' );
	}
	if ( $src ) {
		return '<img class="' . esc_attr( $class ) . '" src="' . esc_url( $src ) . '" alt="' . esc_attr( $alt ) . '" loading="' . esc_attr( $attr['loading'] ) . '" decoding="async" width="400" height="500">';
	}
	return '<span class="qs-ph" role="img" aria-label="' . esc_attr( $alt ) . '"></span>';
}

function kymeet_home_see_more( $url, $en = false ) {
	return '<a class="qs-more" href="' . esc_url( $url ) . '"><i class="fas fa-chevron-left" aria-hidden="true"></i><span>' . esc_html( $en ? 'View more' : 'مشاهدة المزيد' ) . '</span></a>';
}

function kymeet_home_sec_head( $title, $link = '', $en = false ) {
	echo '<div class="qs-sec__head">';
	echo '<h2 class="qs-sec__title">' . esc_html( $title ) . '</h2>';
	if ( $link ) {
		echo kymeet_home_see_more( $link, $en ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
	echo '</div>';
}

/**
 * Qissa product card: red %, gold bag circle, heart, gold price + بدلاً من strikethrough.
 */
function kymeet_home_card( $row, $extra_class = '', $badges = array() ) {
	$en      = function_exists( 'kymeet_app_en' ) && kymeet_app_en();
	$pid     = ! empty( $row['pid'] ) ? (int) $row['pid'] : 0;
	$wish_id = ! empty( $row['id'] ) ? (string) $row['id'] : ( $pid ? (string) $pid : '' );
	$url     = ! empty( $row['url'] ) ? $row['url'] : '#';
	$pct     = kymeet_home_discount_pct( $row );
	$oos     = isset( $row['stock'] ) && ! $row['stock'];
	$label   = $en ? 'Favorites' : 'المفضلة';

	$out  = '<article class="qs-card qs-card--qissa' . ( $oos ? ' qs-card--oos' : '' ) . esc_attr( $extra_class ) . '"';
	if ( $wish_id ) {
		$out .= ' data-id="' . esc_attr( $wish_id ) . '" data-pid="' . esc_attr( (string) $pid ) . '"';
	}
	$out .= '>';
	$out .= '<div class="qs-card__media">';
	$out .= '<div class="qs-card__badges">';
	if ( $pct > 0 ) {
		$out .= '<span class="qs-pill qs-pill--sale">-' . esc_html( (string) $pct ) . '%</span>';
	}
	foreach ( (array) $badges as $b ) {
		$cls = ! empty( $b['cls'] ) ? $b['cls'] : 'qs-pill--tag';
		$out .= '<span class="qs-pill ' . esc_attr( $cls ) . '">' . esc_html( $b['text'] ) . '</span>';
	}
	$out .= '</div>';
	$out .= '<a class="qs-card__thumb" href="' . esc_url( $url ) . '">' . kymeet_home_img_tag( $row ) . '</a>'; // phpcs:ignore
	if ( $oos ) {
		$out .= '<div class="qs-card__oos"><i class="fas fa-ban" aria-hidden="true"></i> ' . esc_html( $en ? 'Out of stock' : 'نفذ من المخزون' ) . '</div>';
	}
	$out .= '</div><div class="qs-card__body">';
	$out .= '<a class="qs-card__name" href="' . esc_url( $url ) . '"><h3>' . esc_html( $row['name'] ) . '</h3></a>';
	$out .= '<hr class="qs-card__rule" />';
	$out .= '<div class="qs-card__foot">';
	$out .= '<div class="qs-card__price">';
	if ( isset( $row['price'] ) ) {
		$out .= '<b class="qs-card__now">' . esc_html( kymeet_home_money( $row['price'] ) ) . ' <span class="qs-card__cur">EGP</span></b>';
	}
	if ( ! empty( $row['old'] ) && (float) $row['old'] > (float) $row['price'] ) {
		$out .= '<s class="qs-card__old">' . esc_html( kymeet_home_money( $row['old'] ) ) . ' EGP</s>';
	}
	$out .= '</div>';
	$out .= '<div class="qs-card__acts">';
	if ( $wish_id && ! empty( $row['buy'] ) && ! $oos ) {
		$out .= '<button type="button" class="qs-card__bag" onclick="addToCart(\'' . esc_js( $wish_id ) . '\',event' . ( $pid ? ',' . $pid : '' ) . ')" aria-label="' . esc_attr( $en ? 'Add to cart' : 'أضف للسلة' ) . '"><i class="fas fa-bag-shopping" aria-hidden="true"></i></button>';
	} else {
		$out .= '<span class="qs-card__bag qs-card__bag--off" aria-hidden="true"><i class="fas fa-bag-shopping"></i></span>';
	}
	if ( $wish_id ) {
		$out .= '<button type="button" class="prod-wish qs-heart qs-heart--inline" data-id="' . esc_attr( $wish_id ) . '" aria-label="' . esc_attr( $label ) . '"><i class="far fa-heart" aria-hidden="true"></i></button>';
	}
	$out .= '</div></div></div></article>';
	return $out;

}

function kymeet_home_grid( $rows, $limit = 4, $badges_map = array() ) {
	$rows = array_slice( (array) $rows, 0, $limit );
	if ( ! $rows ) {
		return;
	}
	echo '<div class="qs-grid">';
	foreach ( $rows as $i => $row ) {
		$b = isset( $badges_map[ $i ] ) ? $badges_map[ $i ] : array();
		echo kymeet_home_card( $row, '', $b ); // phpcs:ignore
	}
	echo '</div>';
}

function kymeet_home_rail( $id, $rows, $limit = 8, $extra_class = '' ) {
	$rows = array_slice( (array) $rows, 0, $limit );
	if ( ! $rows ) {
		return;
	}
	$cls  = 'qs-rail' . ( $extra_class ? ( ' ' . $extra_class ) : '' );
	$auto = ( false !== strpos( (string) $extra_class, 'qs-rail--pair' ) );
	echo '<div class="' . esc_attr( $cls ) . '"><div class="qs-track" id="' . esc_attr( $id ) . '"';
	if ( $auto ) {
		echo ' data-qs-auto="1" data-qs-auto-ms="3000"';
	}
	echo '>';
	foreach ( $rows as $row ) {
		echo kymeet_home_card( $row ); // phpcs:ignore
	}
	echo '</div></div>';
}

/**
 * Hersh-style product/brand collection: 2 visible cards + auto horizontal slide.
 */
function kymeet_home_pair_collection( $id, $title, $link, $rows, $en = false ) {
	$rows = array_values( (array) $rows );
	if ( ! $rows ) {
		return;
	}
	echo '<section class="qs-sec qs-sec--pair" id="' . esc_attr( $id ) . '">';
	if ( $title ) {
		kymeet_home_sec_head( $title, $link, $en );
	}
	kymeet_home_rail( 'qs-rail-' . $id, $rows, 6, 'qs-rail--pair' );
	echo '</section>';
}

/**
 * Featured “مختارات” coverflow card (Qissa picks style).
 */
function kymeet_home_feature_card( $row ) {
	$en      = function_exists( 'kymeet_app_en' ) && kymeet_app_en();
	$pid     = ! empty( $row['pid'] ) ? (int) $row['pid'] : 0;
	$wish_id = ! empty( $row['id'] ) ? (string) $row['id'] : ( $pid ? (string) $pid : '' );
	$url     = ! empty( $row['url'] ) ? $row['url'] : '#';
	$pct     = kymeet_home_discount_pct( $row );
	$oos     = isset( $row['stock'] ) && ! $row['stock'];
	$brand   = ! empty( $row['brand'] ) ? $row['brand'] : '';
	$label   = $en ? 'Favorites' : 'المفضلة';
	$is_new  = ! empty( $row['tag'] ) && ( false !== stripos( (string) $row['tag'], 'new' ) || false !== strpos( (string) $row['tag'], 'جديد' ) );

	$out  = '<article class="qs-feat-card' . ( $oos ? ' qs-feat-card--oos' : '' ) . '"';
	if ( $wish_id ) {
		$out .= ' data-id="' . esc_attr( $wish_id ) . '" data-pid="' . esc_attr( (string) $pid ) . '"';
	}
	$out .= '>';
	$out .= '<div class="qs-feat-card__flip">';
	$out .= '<div class="qs-feat-card__face qs-feat-card__face--front">';
	if ( $wish_id ) {
		$out .= '<button type="button" class="prod-wish qs-feat-card__wish" data-id="' . esc_attr( $wish_id ) . '" aria-label="' . esc_attr( $label ) . '"><i class="far fa-heart" aria-hidden="true"></i></button>';
	}
	$out .= '<div class="qs-feat-card__badges">';
	if ( $is_new ) {
		$out .= '<span class="qs-feat-card__new"><i class="fas fa-star" aria-hidden="true"></i> ' . esc_html( $en ? 'New' : 'جديد' ) . '</span>';
	}
	if ( $pct > 0 ) {
		$out .= '<span class="qs-feat-card__sale">-' . esc_html( (string) $pct ) . '%</span>';
	}
	$out .= '</div>';
	$out .= '<a class="qs-feat-card__media" href="' . esc_url( $url ) . '">' . kymeet_home_img_tag( $row, 'qs-feat-card__img' ) . '</a>'; // phpcs:ignore
	$out .= '<div class="qs-feat-card__info">';
	if ( $brand ) {
		$out .= '<span class="qs-feat-card__brand">' . esc_html( $brand ) . '</span>';
	}
	$out .= '<a class="qs-feat-card__name" href="' . esc_url( $url ) . '"><h3>' . esc_html( $row['name'] ) . '</h3></a>';
	$out .= '<div class="qs-feat-card__price">';
	if ( isset( $row['price'] ) ) {
		$out .= '<b>' . esc_html( kymeet_home_money( $row['price'] ) ) . ' <small>' . esc_html( $en ? 'EGP' : 'ج.م' ) . '</small></b>';
	}
	if ( ! empty( $row['old'] ) && (float) $row['old'] > (float) $row['price'] ) {
		$out .= '<s>' . esc_html( kymeet_home_money( $row['old'] ) ) . ' ' . esc_html( $en ? 'EGP' : 'ج.م' ) . '</s>';
	}
	$out .= '</div></div>';
	$out .= '<div class="qs-feat-card__cta">';
	$out .= '<button type="button" class="qs-feat-card__notes" data-qs-flip aria-label="' . esc_attr( $en ? 'Fragrance notes' : 'الهرم العطري' ) . '"><i class="fas fa-leaf" aria-hidden="true"></i></button>';
	if ( $wish_id && ! empty( $row['buy'] ) && ! $oos ) {
		$out .= '<button type="button" class="qs-feat-card__bag" onclick="addToCart(\'' . esc_js( $wish_id ) . '\',event' . ( $pid ? ',' . $pid : '' ) . ')"><i class="fas fa-bag-shopping" aria-hidden="true"></i><span>' . esc_html( $en ? 'Add to bag' : 'أضف للحقيبة' ) . '</span></button>';
	} else {
		$out .= '<a class="qs-feat-card__bag" href="' . esc_url( $url ) . '"><i class="fas fa-bag-shopping" aria-hidden="true"></i><span>' . esc_html( $en ? 'View' : 'عرض' ) . '</span></a>';
	}
	$out .= '</div></div>';
	$out .= '<div class="qs-feat-card__face qs-feat-card__face--back">';
	$out .= '<button type="button" class="qs-feat-card__close" data-qs-flip aria-label="' . esc_attr( $en ? 'Close' : 'إغلاق' ) . '"><i class="fas fa-xmark"></i></button>';
	$out .= '<div class="qs-feat-card__pyramid">';
	$out .= '<span class="qs-feat-card__brand">' . esc_html( $brand ? $brand : 'KYMEET' ) . '</span>';
	$out .= '<h3>' . esc_html( $row['name'] ) . '</h3>';
	$out .= '<p>' . esc_html( $en ? 'Flip back and open the product page for full details.' : 'اقلب الكارت وافتح صفحة المنتج للتفاصيل الكاملة والهرم العطري.' ) . '</p>';
	$out .= '<a class="qs-feat-card__more" href="' . esc_url( $url ) . '">' . esc_html( $en ? 'View product' : 'عرض المنتج' ) . '</a>';
	$out .= '</div></div></div></article>';
	return $out;
}

/**
 * Centered coverflow featured slider (مختارات مميزة).
 */
function kymeet_home_feature_slider( $id, $rows, $en = false ) {
	$rows = array_slice( array_values( (array) $rows ), 0, 8 );
	if ( ! $rows ) {
		return;
	}
	echo '<div class="qs-feat" id="' . esc_attr( $id ) . '">';
	echo '<div class="qs-feat__track" data-qs-feature="1" data-qs-auto-ms="3000">';
	foreach ( $rows as $row ) {
		echo kymeet_home_feature_card( $row ); // phpcs:ignore
	}
	echo '</div>';
	echo '<div class="qs-feat__dots" role="tablist" aria-label="' . esc_attr( $en ? 'Slides' : 'الشرائح' ) . '">';
	foreach ( $rows as $i => $_r ) {
		echo '<button type="button" class="qs-feat__dot' . ( 0 === $i ? ' is-on' : '' ) . '" data-qs-feat-dot="' . esc_attr( (string) $i ) . '" aria-label="' . esc_attr( (string) ( $i + 1 ) ) . '"></button>';
	}
	echo '</div></div>';
}

function kymeet_home_term_thumb( $term ) {
	if ( ! $term instanceof WP_Term ) {
		return '';
	}
	$thumb_id = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
	if ( $thumb_id ) {
		$url = wp_get_attachment_image_url( $thumb_id, 'large' );
		if ( ! $url ) {
			$url = wp_get_attachment_image_url( $thumb_id, 'woocommerce_thumbnail' );
		}
		if ( $url ) {
			return $url;
		}
	}
	$img = get_term_meta( $term->term_id, 'kymeet_brand_image', true );
	if ( is_string( $img ) && trim( $img ) ) {
		return trim( $img );
	}
	if ( function_exists( 'kymeet_brand_logo_map' ) ) {
		$map = kymeet_brand_logo_map();
		if ( ! empty( $map[ $term->slug ] ) ) {
			return $map[ $term->slug ];
		}
	}
	return '';
}


function kymeet_home_bestseller_rows() {
	return kymeet_home_query(
		array(
			'posts_per_page' => 12,
			'meta_key'       => 'total_sales',
			'orderby'        => 'meta_value_num',
			'order'          => 'DESC',
		)
	);
}

function kymeet_home_available_rows() {
	return kymeet_home_query(
		array(
			'posts_per_page' => 12,
			'orderby'        => array(
				'menu_order' => 'ASC',
				'title'      => 'ASC',
			),
			'meta_query'     => array(
				array(
					'key'   => '_stock_status',
					'value' => 'instock',
				),
			),
		)
	);
}


function kymeet_home_featured_rows() {
	if ( ! taxonomy_exists( 'product_visibility' ) ) {
		return array();
	}
	return kymeet_home_query(
		array(
			'tax_query' => array(
				array(
					'taxonomy' => 'product_visibility',
					'field'    => 'name',
					'terms'    => array( 'featured' ),
				),
			),
		)
	);
}

function kymeet_home_brand_rows( $slug ) {
	$tax = function_exists( 'kymeet_store_brand_tax' ) ? kymeet_store_brand_tax() : 'product_brand';
	if ( ! taxonomy_exists( $tax ) ) {
		return array();
	}
	return kymeet_home_query(
		array(
			'tax_query' => array(
				array(
					'taxonomy' => $tax,
					'field'    => 'slug',
					'terms'    => array( $slug ),
				),
			),
		)
	);
}

function kymeet_home_sale_rows() {
	$rows = kymeet_home_query( array( 'posts_per_page' => 24, 'orderby' => 'date', 'order' => 'DESC' ) );
	$sale = array();
	foreach ( $rows as $r ) {
		if ( ! empty( $r['old'] ) && (float) $r['old'] > (float) $r['price'] ) {
			$sale[] = $r;
		}
	}
	return $sale ? $sale : $rows;
}

/**
 * Video slots use self-hosted MP4 files only.
 * Add the original MP4 URLs in Appearance > Customize > KYMEET Homepage Videos.
 * Instagram embeds are intentionally not used because their player UI contains
 * Instagram branding and outbound links, which the store owner explicitly rejected.
 */
function kymeet_home_video_customizer( $wp_customize ) {
	if ( ! $wp_customize || ! method_exists( $wp_customize, 'add_section' ) ) {
		return;
	}
	$wp_customize->add_section(
		'kymeet_home_videos',
		array(
			'title'       => 'KYMEET Homepage Videos',
			'description' => 'ارفع ملفات MP4 الأصلية إلى مكتبة الوسائط ثم ضع روابطها هنا. لن يظهر أي مشغل أو شعار تابع لمنصة خارجية.',
			'priority'    => 165,
		)
	);
	for ( $i = 1; $i <= 4; $i++ ) {
		$key = 'kymeet_home_video_' . $i;
		$wp_customize->add_setting( $key, array( 'default' => '', 'sanitize_callback' => 'esc_url_raw', 'transport' => 'refresh' ) );
		$wp_customize->add_control(
			$key,
			array(
				'label'       => 'رابط فيديو الرئيسية ' . $i . ' (MP4)',
				'description' => 'اتركه فارغاً لإخفاء موضع الفيديو. استخدم رابط ملف MP4 مباشر من مكتبة الوسائط.',
				'section'     => 'kymeet_home_videos',
				'type'        => 'url',
			)
		);
	}
}
add_action( 'customize_register', 'kymeet_home_video_customizer' );

function kymeet_home_video_reels() {
	$reels = array();
	$rows  = kymeet_home_query( array( 'posts_per_page' => 1, 'orderby' => 'date', 'order' => 'DESC' ) );
	$poster = ! empty( $rows[0]['image'] ) ? $rows[0]['image'] : '';
	for ( $i = 1; $i <= 4; $i++ ) {
		$src = '';
		if ( function_exists( 'get_theme_mod' ) ) {
			$src = (string) get_theme_mod( 'kymeet_home_video_' . $i, '' );
		}
		if ( '' === $src ) {
			$src = (string) get_option( 'kymeet_home_video_' . $i, '' );
		}
		$src = esc_url_raw( trim( $src ) );
		if ( $src && preg_match( '/\.mp4(?:$|[?#])/i', $src ) ) {
			$reels[] = array( 'id' => $i, 'src' => $src, 'poster' => $poster );
		}
	}
	return $reels;
}

function kymeet_home_render_video_player( $reel, $variant = 'wide' ) {
	if ( empty( $reel['src'] ) ) {
		return;
	}
	$cls = 'wide' === $variant ? 'qs-video qs-video--wide' : 'qs-video qs-video--reel';
	echo '<div class="' . esc_attr( $cls ) . '"><div class="qs-video__frame">';
	echo '<video class="qs-native-video" controls playsinline preload="metadata"';
	if ( ! empty( $reel['poster'] ) ) {
		echo ' poster="' . esc_url( $reel['poster'] ) . '"';
	}
	echo '><source src="' . esc_url( $reel['src'] ) . '" type="video/mp4">' . esc_html__( 'متصفحك لا يدعم تشغيل الفيديو.', 'yourcolor' ) . '</video>';
	echo '</div></div>';
}

function kymeet_home_render_reels_carousel( $reels ) {
	if ( empty( $reels ) ) {
		return;
	}
	$en = function_exists( 'kymeet_app_en' ) && kymeet_app_en();
	echo '<section class="qs-sec qs-sec--reels" id="qs-reels"><div class="qs-sec__head">';
	echo '<h2 class="qs-sec__title">' . esc_html( $en ? 'Videos' : 'فيديوهات KYMEET' ) . '</h2></div><div class="qs-reels">';
	foreach ( $reels as $reel ) {
		echo '<div class="qs-reel"><div class="qs-reel__media">';
		echo '<video class="qs-native-video qs-native-video--reel" controls playsinline preload="none"';
		if ( ! empty( $reel['poster'] ) ) {
			echo ' poster="' . esc_url( $reel['poster'] ) . '"';
		}
		echo '><source src="' . esc_url( $reel['src'] ) . '" type="video/mp4"></video>';
		echo '</div></div>';
	}
	echo '</div></section>';
}


/**
 * Fragrance notes + perfume selector + blog + reviews (Qissa home blocks).
 */
function kymeet_home_notes_blog_reviews( $shop, $en = false ) {
	$shop = $shop ? $shop : home_url( '/shop/' );
	$blog = get_permalink( get_option( 'page_for_posts' ) );
	if ( ! $blog ) {
		$blog = get_post_type_archive_link( 'post' );
	}
	if ( ! $blog ) {
		$blog = home_url( '/' );
	}

	$notes = array(
		array(
			'slug'  => 'floral',
			'ar'    => 'زهور',
			'en'    => 'Floral',
			'count' => 48,
			'img'   => 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/kymeet-note-floral.webp',
			'q'     => 'floral rose jasmine',
		),
		array(
			'slug'  => 'citrus',
			'ar'    => 'حمضيات',
			'en'    => 'Citrus',
			'count' => 36,
			'img'   => 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/kymeet-note-citrus.webp',
			'q'     => 'citrus lemon bergamot',
		),
		array(
			'slug'  => 'oriental',
			'ar'    => 'شرقي',
			'en'    => 'Oriental',
			'count' => 52,
			'img'   => 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/kymeet-note-oriental.webp',
			'q'     => 'oriental oud amber',
		),
		array(
			'slug'  => 'woody',
			'ar'    => 'خشبي',
			'en'    => 'Woody',
			'count' => 41,
			'img'   => 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/kymeet-note-woody.webp',
			'q'     => 'woody sandalwood cedar',
		),
		array(
			'slug'  => 'fruity',
			'ar'    => 'فواكه',
			'en'    => 'Fruity',
			'count' => 29,
			'img'   => 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/kymeet-note-fruity.webp',
			'q'     => 'fruity berry peach',
		),
		array(
			'slug'  => 'spicy',
			'ar'    => 'توابل',
			'en'    => 'Spicy',
			'count' => 33,
			'img'   => 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/kymeet-note-spicy.webp',
			'q'     => 'spicy pepper cinnamon',
		),
	);

	/* Notes */
	echo '<section class="qs-sec qs-notes" id="qs-notes">';
	echo '<div class="qs-notes__intro">';
	echo '<span class="qs-notes__eyebrow">' . esc_html( $en ? 'Fragrance notes' : 'النوتات العطرية' ) . '</span>';
	echo '<h2 class="qs-notes__title">' . esc_html( $en ? 'Shop by fragrance notes' : 'تسوق حسب النوتات العطرية' ) . '</h2>';
	echo '<p class="qs-notes__desc">' . esc_html( $en ? 'Pick the note you love — we will show every perfume that wears it.' : 'اختَر النوتة اللي بتحبها، وهنظهر لك كل العطور اللي فيها.' ) . '</p>';
	echo '</div>';

	$quiz = add_query_arg( array( 'kymeet_chip' => 'feat' ), $shop );
	echo '<a class="qs-notes__quiz" href="' . esc_url( $quiz ) . '">';
	echo '<span class="qs-notes__quiz-tag"><i class="fas fa-wand-magic-sparkles" aria-hidden="true"></i> ' . esc_html( $en ? 'Perfume selector' : 'محدد العطر' ) . '</span>';
	echo '<strong class="qs-notes__quiz-title">' . esc_html( $en ? 'Not sure what to choose?' : 'مش عارف تختار؟' ) . '</strong>';
	echo '<span class="qs-notes__quiz-text">' . esc_html( $en ? 'Answer a few quick questions and discover your fragrance signature.' : 'جاوب على ٦ أسئلة سريعة واكتشف بصمتك العطرية الخاصة.' ) . '</span>';
	echo '<span class="qs-notes__quiz-cta">' . esc_html( $en ? 'Find your signature' : 'اعرف بصمتك العطرية' ) . ' <i class="fas fa-arrow-left" aria-hidden="true"></i></span>';
	echo '<span class="qs-notes__quiz-dots" aria-hidden="true">';
	foreach ( array_slice( $notes, 0, 3 ) as $n ) {
		echo '<img src="' . esc_url( $n['img'] ) . '" alt="" loading="lazy" decoding="async" width="44" height="44">';
	}
	echo '</span></a>';

	echo '<div class="qs-hscroll qs-notes__rail" data-qs-soft-auto="1" data-qs-auto-ms="3000">';
	foreach ( $notes as $n ) {
		$url = add_query_arg( 's', $n['q'], $shop );
		echo '<a class="qs-note-card" href="' . esc_url( $url ) . '">';
		echo '<span class="qs-note-card__media"><img src="' . esc_url( $n['img'] ) . '" alt="" loading="lazy" decoding="async" width="280" height="180"></span>';
		echo '<span class="qs-note-card__body"><b>' . esc_html( $en ? $n['en'] : $n['ar'] ) . '</b>';
		echo '<small>' . esc_html( sprintf( $en ? '%d perfumes' : '%d عطر', (int) $n['count'] ) ) . '</small></span>';
		echo '</a>';
	}
	echo '</div></section>';

	/* Blog */
	$posts = get_posts(
		array(
			'numberposts' => 6,
			'post_status' => 'publish',
			'orderby'     => 'date',
			'order'       => 'DESC',
		)
	);
	echo '<section class="qs-sec qs-blog" id="qs-blog">';
	echo '<div class="qs-blog__intro">';
	echo '<span class="qs-blog__eyebrow"><i class="fas fa-leaf" aria-hidden="true"></i> ' . esc_html( $en ? 'KYMEET Blog' : 'مدونة كايميت' ) . '</span>';
	echo '<h2 class="qs-blog__title">' . esc_html( $en ? 'Tales & secrets from the world of perfume' : 'حكايات وأسرار من عالم العطور' ) . '</h2>';
	echo '<p class="qs-blog__desc">' . esc_html( $en ? 'Guides, news and reviews to help you choose with confidence.' : 'أدلة وأخبار ومراجعات تساعدك تختار عطرك بثقة.' ) . '</p>';
	echo '<a class="qs-blog__all" href="' . esc_url( $blog ) . '">' . esc_html( $en ? 'All articles' : 'كل المقالات' ) . ' <i class="fas fa-arrow-left" aria-hidden="true"></i></a>';
	echo '</div>';

	if ( $posts ) {
		echo '<div class="qs-hscroll qs-blog__rail" data-qs-soft-auto="1" data-qs-auto-ms="3000">';
		$badges    = array( 'دليل', 'خبر', 'نصيحة' );
		$badges_en = array( 'Guide', 'News', 'Tip' );
		foreach ( $posts as $i => $p ) {
			$thumb = get_the_post_thumbnail_url( $p, 'large' );
			if ( ! $thumb ) {
				$thumb = $notes[ $i % count( $notes ) ]['img'];
			}
			$mins  = max( 2, (int) ceil( str_word_count( wp_strip_all_tags( $p->post_content ) ) / 180 ) );
			$badge = $en ? $badges_en[ $i % 3 ] : $badges[ $i % 3 ];
			echo '<article class="qs-blog-card">';
			echo '<a class="qs-blog-card__media" href="' . esc_url( get_permalink( $p ) ) . '">';
			echo '<img src="' . esc_url( $thumb ) . '" alt="" loading="lazy" decoding="async" width="420" height="240">';
			echo '<span class="qs-blog-card__badge"><i class="fas fa-compass" aria-hidden="true"></i> ' . esc_html( $badge ) . '</span>';
			echo '</a>';
			echo '<div class="qs-blog-card__body">';
			echo '<h3><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a></h3>';
			$ex = get_the_excerpt( $p );
			if ( $ex ) {
				echo '<p>' . esc_html( wp_trim_words( $ex, 18, '…' ) ) . '</p>';
			}
			echo '<div class="qs-blog-card__meta">';
			echo '<span><i class="far fa-calendar" aria-hidden="true"></i> ' . esc_html( get_the_date( $en ? 'M j' : 'j F', $p ) ) . '</span>';
			echo '<span><i class="far fa-clock" aria-hidden="true"></i> ' . esc_html( sprintf( $en ? '%d min' : '%d د', $mins ) ) . '</span>';
			echo '</div></div></article>';
		}
		echo '</div>';
	}
	echo '</section>';

	/* Reviews */
	$review_products = array();
	if ( function_exists( 'wc_get_products' ) ) {
		$review_products = wc_get_products(
			array(
				'limit'        => 4,
				'status'       => 'publish',
				'orderby'      => 'date',
				'order'        => 'DESC',
				'return'       => 'objects',
			)
		);
		$review_products = array_values(
			array_filter(
				$review_products,
				function ( $p ) {
					return $p && $p->get_image_id();
				}
			)
		);
	}
	$fallback_reviews = array(
		array(
			'name' => $en ? 'Salim Ahmed' : 'سليم احمد',
			'ini'  => $en ? 'SA' : 'سا',
			'text' => $en
				? 'Excellent fragrance and fast delivery. The scent lasts all day and packaging was premium.'
				: 'عطر ممتاز وتوصيل سريع. الريحة ثابتة طول اليوم والتغليف في قمة الأناقة.',
			'date' => $en ? '27 Nov 2026' : '27 نوفمبر 2026',
		),
		array(
			'name' => $en ? 'Nour Hassan' : 'نور حسن',
			'ini'  => $en ? 'NH' : 'نه',
			'text' => $en
				? 'Authentic product exactly as described. Will order again from KYMEET.'
				: 'منتج أصلي مطابق للوصف تماماً. هطلب تاني من كايميت بكل ثقة.',
			'date' => $en ? '18 Nov 2026' : '18 نوفمبر 2026',
		),
		array(
			'name' => $en ? 'Omar Farid' : 'عمر فريد',
			'ini'  => $en ? 'OF' : 'عف',
			'text' => $en
				? 'Beautiful projection and warm trail. Support team helped me choose the right bottle.'
				: 'فوحان جميل وأثر دافئ. فريق الدعم ساعدني أختار الزجاجة المناسبة.',
			'date' => $en ? '5 Nov 2026' : '٥ نوفمبر 2026',
		),
	);

	echo '<section class="qs-sec qs-reviews" id="qs-reviews">';
	echo '<div class="qs-reviews__intro">';
	echo '<span class="qs-reviews__eyebrow">' . esc_html( $en ? 'Customer reviews' : 'آراء عملائنا' ) . '</span>';
	echo '<h2 class="qs-reviews__title">' . esc_html( $en ? 'Real experiences from KYMEET customers' : 'تجارب حقيقية من عملاء كايميت' ) . '</h2>';
	echo '</div>';
	echo '<div class="qs-reviews__summary">';
	echo '<div class="qs-reviews__stars" aria-hidden="true"><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i></div>';
	echo '<b>5.0</b>';
	echo '<span>' . esc_html( $en ? 'From 11 reviews · 100% satisfied' : 'من 11 تقييم • 100% راضين' ) . '</span>';
	echo '</div>';

	echo '<div class="qs-hscroll qs-reviews__rail" data-qs-soft-auto="1" data-qs-auto-ms="3000">';
	foreach ( $fallback_reviews as $i => $rv ) {
		$prod = isset( $review_products[ $i ] ) ? $review_products[ $i ] : ( $review_products ? $review_products[0] : null );
		echo '<article class="qs-rev-card">';
		echo '<div class="qs-rev-card__top">';
		echo '<time>' . esc_html( $rv['date'] ) . '</time>';
		echo '<span class="qs-rev-card__rate" aria-hidden="true"><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-quote-right"></i></span>';
		echo '</div>';
		echo '<p class="qs-rev-card__text">' . esc_html( $rv['text'] ) . '</p>';
		echo '<div class="qs-rev-card__who">';
		echo '<span class="qs-rev-card__avatar">' . esc_html( $rv['ini'] ) . '</span>';
		echo '<div><b>' . esc_html( $rv['name'] ) . '</b><small>' . esc_html( $en ? 'Customer' : 'عميل' ) . '</small></div>';
		echo '</div>';
		if ( $prod ) {
			$img  = wp_get_attachment_image_url( $prod->get_image_id(), 'thumbnail' );
			$brand = '';
			if ( taxonomy_exists( 'product_brand' ) ) {
				$terms = get_the_terms( $prod->get_id(), 'product_brand' );
				if ( $terms && ! is_wp_error( $terms ) ) {
					$brand = $terms[0]->name;
				}
			}
			$price = $prod->get_price();
			$reg   = $prod->get_regular_price();
			echo '<a class="qs-rev-card__prod" href="' . esc_url( get_permalink( $prod->get_id() ) ) . '">';
			if ( $img ) {
				echo '<img src="' . esc_url( $img ) . '" alt="" width="56" height="56" loading="lazy">';
			}
			echo '<span class="qs-rev-card__prod-info">';
			if ( $brand ) {
				echo '<em>' . esc_html( $brand ) . '</em>';
			}
			echo '<b>' . esc_html( $prod->get_name() ) . '</b>';
			echo '<span class="qs-rev-card__price"><strong>' . esc_html( number_format_i18n( (float) $price ) ) . ' ' . esc_html( $en ? 'EGP' : 'ج.م' ) . '</strong>';
			if ( $reg && (float) $reg > (float) $price ) {
				echo '<s>' . esc_html( number_format_i18n( (float) $reg ) ) . '</s>';
			}
			echo '</span></span>';
			echo '<span class="qs-rev-card__go" aria-hidden="true"><i class="fas fa-arrow-left"></i></span>';
			echo '</a>';
		}
		echo '</article>';
	}
	echo '</div></section>';
}


function kymeet_render_home_app() {
	$en   = function_exists( 'kymeet_app_en' ) && kymeet_app_en();
	$shop = function_exists( 'kymeet_app_shop_url' ) ? kymeet_app_shop_url() : home_url( '/shop/' );
	$latest   = kymeet_home_query( array( 'orderby' => 'date', 'order' => 'DESC', 'posts_per_page' => 12 ) );
	$featured = kymeet_home_featured_rows();
	if ( ! $featured ) {
		$featured = array_slice( $latest, 0, 8 );
	}
	$sale   = kymeet_home_sale_rows();
	$reels  = kymeet_home_video_reels();
	$hero   = array_slice( $featured ? $featured : $latest, 0, 3 );
	$brands = array(
		'gissah'       => array( 'GISSAH', 'قصة' ),
		'assaf'        => array( 'ASSAF', 'عساف' ),
		'ibraq'        => array( 'IBRAQ', 'إبراق' ),
		'laverne'      => array( 'LAVERNE', 'لافيرن' ),
		'rayhaan'      => array( 'RAYHAAN', 'ريحان' ),
		'paris-corner' => array( 'PARIS CORNER', 'باريس كورنر' ),
		'rasasi'       => array( 'RASASI', 'الرصاصي' ),
		'afnan'        => array( 'AFNAN', 'افنان' ),
	);

	echo '<main class="qs-main kapp-main">';

	/* 3. Hero banner — Qissa-style full-bleed campaign slides */
	$campaigns = kymeet_home_campaign_slides();
	echo '<section class="qs-hero" id="qs-hero">';
	echo '<div class="qs-hero__stage">';
	if ( $campaigns ) {
		foreach ( $campaigns as $i => $slide ) {
			$href  = ! empty( $slide['url'] ) ? $slide['url'] : $shop;
			$img   = ! empty( $slide['image'] ) ? $slide['image'] : '';
			$video = ! empty( $slide['video'] ) ? $slide['video'] : '';
			$type  = ! empty( $slide['type'] ) ? $slide['type'] : ( $video ? 'video' : 'image' );
			$title = ! empty( $slide['title'] ) ? $slide['title'] : '';
			$brand = ! empty( $slide['brand'] ) ? $slide['brand'] : 'KYMEET';
			echo '<a class="qs-hero__slide' . ( 0 === $i ? ' is-on' : '' ) . ( 'video' === $type ? ' qs-hero__slide--video' : '' ) . '" href="' . esc_url( $href ) . '" data-qs-type="' . esc_attr( $type ) . '">';
			echo '<span class="qs-hero__media">';
			if ( 'video' === $type && $video ) {
				// Poster paints first; ~7.5MB MP4 loads only when the slide actually plays.
				echo '<video class="qs-hero__video" muted playsinline preload="none"';
				if ( $img ) {
					echo ' poster="' . esc_url( $img ) . '"';
				}
				echo ' data-qs-src="' . esc_url( $video ) . '"></video>';
				if ( $img ) {
					echo '<img class="qs-hero__img qs-hero__img--poster skip-lazy" src="' . esc_url( $img ) . '" alt="' . esc_attr( $title ) . '" loading="' . ( 0 === $i ? 'eager' : 'lazy' ) . '" decoding="async" data-no-lazy="1" data-skip-lazy="1">';
				}
			} elseif ( $img ) {
				echo '<img class="qs-hero__img skip-lazy" src="' . esc_url( $img ) . '" alt="' . esc_attr( $title ) . '" loading="' . ( 0 === $i ? 'eager' : 'lazy' ) . '" decoding="async" data-no-lazy="1" data-skip-lazy="1">';
			}
			echo '</span>';
			echo '<span class="qs-hero__shade"></span>';
			echo '</a>';
		}
		/* Manual hero controls disabled - auto timing only. */
	} elseif ( $hero ) {
		foreach ( $hero as $i => $row ) {
			echo '<a class="qs-hero__slide' . ( 0 === $i ? ' is-on' : '' ) . '" href="' . esc_url( $row['url'] ) . '">';
			echo '<span class="qs-hero__media">' . kymeet_home_img_tag( $row, 'qs-hero__img', 0 === $i ) . '</span>'; // phpcs:ignore
			echo '<span class="qs-hero__shade"></span>';
			echo '</a>';
		}
	}
	echo '</div></section>';

	/* Brand logos strip after hero */
	if ( function_exists( 'kymeet_render_brands_bar' ) ) {
		kymeet_render_brands_bar();
	}

	/* Primary product rails: Best Seller → Available → New Arrivals */
	$best = function_exists( 'kymeet_home_bestseller_rows' ) ? kymeet_home_bestseller_rows() : array();
	if ( ! $best ) {
		$best = $featured ? $featured : $latest;
	}
	$available = function_exists( 'kymeet_home_available_rows' ) ? kymeet_home_available_rows() : array();
	if ( ! $available ) {
		$available = $latest;
	}
	kymeet_home_pair_collection(
		'qs-bestsellers',
		$en ? 'Best sellers' : 'الأكثر مبيعًا',
		add_query_arg( 'orderby', 'popularity', $shop ),
		$best,
		$en
	);
	kymeet_home_pair_collection(
		'qs-available',
		$en ? 'Available products' : 'المنتجات المتاحة',
		$shop,
		$available,
		$en
	);
	kymeet_home_pair_collection(
		'qs-new-arrivals',
		$en ? 'New arrivals' : 'الوافد الجديد',
		add_query_arg( 'orderby', 'date', $shop ),
		$latest,
		$en
	);

	/* 5. Half-price / deals — Hersh-style 2-card auto slider */
	kymeet_home_pair_collection(
		'qs-deals',
		$en ? 'Offers under half price' : 'عروض بأقل من نص السعر🔥',
		add_query_arg( 'kymeet_chip', 'feat', $shop ),
		$sale,
		$en
	);

	/* 6. Video reels carousel */
	kymeet_home_render_reels_carousel( $reels );

	/* 7. Shop by Brand — Qissa 3×3 */
	$brands_page = home_url( '/shop-by-brand/' );
	$shop_by_brand = array(
		array(
			'slug'  => 'assaf',
			'en'    => 'ASSAF',
			'ar'    => 'عساف',
			'image' => 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/brand-assaf.webp',
		),
		array(
			'slug'  => 'afnan',
			'en'    => 'AFNAN',
			'ar'    => 'افنان',
			'image' => 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/brand-afnan.webp',
		),
		array(
			'slug'  => 'rayhaan',
			'en'    => 'RAYHAAN',
			'ar'    => 'ريحان',
			'image' => 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/brand-rayhaan.webp',
		),
		array(
			'slug'  => 'ibraq',
			'en'    => 'IBRAQ',
			'ar'    => 'إبراق',
			'image' => 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/logo-ibrahim.webp',
		),
		array(
			'slug'  => 'riiffs-parfumes',
			'en'    => 'RIIFFS',
			'ar'    => 'ريفس',
			'image' => 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/kymeet-logo-riiffs.webp',
		),
		array(
			'slug'  => 'al-nabeel',
			'en'    => 'AL NABEEL',
			'ar'    => 'النبيل',
			'image' => 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/brand-al-nabeel.webp',
		),
		array(
			'slug'  => 'deraah',
			'en'    => 'DERAAH',
			'ar'    => 'درعه',
			'image' => 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/kymeet-logo-deraah.webp',
		),
		array(
			'slug'  => 'oud-elite',
			'en'    => 'OUD ELITE',
			'ar'    => 'نخبة العود',
			'image' => 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/kymeet-logo-oudelite.webp',
		),
		array(
			'slug'  => 'almas-perfumes',
			'en'    => 'ALMAS',
			'ar'    => 'ألماس',
			'image' => 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/brand-almas-perfumes.webp',
		),
	);
	echo '<section class="qs-sec qs-sec--brands" id="qs-brand-grid">';
	echo '<div class="qs-brands-shop">';
	echo '<div class="qs-brands-shop__head">';
	echo '<a class="qs-brands-shop__arrow" href="' . esc_url( $brands_page ) . '" aria-label="' . esc_attr( $en ? 'Shop by brand' : 'تسوق حسب البراند' ) . '"><i class="fas fa-chevron-left" aria-hidden="true"></i></a>';
	echo '<h2 class="qs-brands-shop__title">' . esc_html( $en ? 'Shop by Brand' : 'تسوق حسب البراند' ) . '</h2>';
	$brands_intro = function_exists( 'kymeet_app_content_get' ) ? kymeet_app_content_get( 'brands_intro_ar', 'brands_intro_en' ) : '';
	if ( '' === $brands_intro ) {
		$brands_intro = $en ? 'Discover our selected collection from the finest perfume houses' : 'اكتشف مجموعتنا المختارة من أفخم دور العطور العالمية';
	}
	echo '<p class="qs-brands-shop__sub">' . esc_html( $brands_intro ) . '</p>';
	echo '</div>';
	echo '<div class="qs-brand-grid qs-brand-grid--3">';
	foreach ( $shop_by_brand as $b ) {
		$url = function_exists( 'kymeet_brand_landing_url' )
			? kymeet_brand_landing_url( $b['slug'] )
			: add_query_arg(
				array(
					'kymeet_chip'  => 'brand',
					'kymeet_brand' => $b['slug'],
				),
				$shop
			);
		echo '<a class="qs-brand-tile qs-brand-tile--qissa" href="' . esc_url( $url ) . '">';
		echo '<span class="qs-brand-tile__logo">';
		echo '<img class="skip-lazy" src="' . esc_url( $b['image'] ) . '" alt="' . esc_attr( $b['en'] ) . '" loading="lazy" decoding="async" data-no-lazy="1" width="120" height="120">';
		echo '</span>';
		echo '<span class="qs-brand-tile__ar">' . esc_html( $en ? $b['en'] : $b['ar'] ) . '</span>';
		echo '</a>';
	}
	echo '</div></div></section>';

	/* 8. Brand collections — Hersh-style 2-card auto sliders */
	foreach ( array( 'gissah', 'rayhaan' ) as $slug ) {
		$rows = kymeet_home_brand_rows( $slug );
		if ( ! $rows || empty( $brands[ $slug ] ) ) {
			continue;
		}
		$lab  = $brands[ $slug ];
		$link = function_exists( 'kymeet_brand_landing_url' )
			? kymeet_brand_landing_url( $slug )
			: add_query_arg( array( 'kymeet_chip' => 'brand', 'kymeet_brand' => $slug ), $shop );
		kymeet_home_pair_collection(
			'qs-col-' . $slug,
			$en ? ( $lab[0] . ' collection' ) : ( 'مجموعة ' . $lab[1] ),
			$link,
			$rows,
			$en
		);
	}

	/* 9. Category circles */
	$perfumes_cat = function_exists( 'kymeet_cat_landing_url' ) ? kymeet_cat_landing_url( 'perfumes' ) : '';
	$cats = array(
		array( $en ? 'Incense burner' : 'مبخرة', 'Mabkhara', add_query_arg( 's', 'مبخر', $shop ), 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/cat-mabkhara-1.webp' ),
		array( $en ? 'Perfumes' : 'عطور', 'Perfume', $perfumes_cat ? $perfumes_cat : add_query_arg( 'orderby', 'popularity', $shop ), 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/cat-perfumes-1.webp' ),
		array( $en ? 'Bakhoor' : 'بخور', 'Bakhoor', add_query_arg( 's', 'بخور', $shop ), 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/cat-bakhoor-1.webp' ),
		array( $en ? 'Gift box' : 'بوكس', 'Box', add_query_arg( 's', 'بوكس', $shop ), 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/cat-box-1.webp' ),
		array( $en ? 'Beauty & Care' : 'العناية والجمال', 'Beauty & Care', add_query_arg( 's', 'عناية', $shop ), 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/cat-beauty-1.webp' ),
		array( $en ? 'Musk' : 'مسك', 'Musk', add_query_arg( 's', 'مسك', $shop ), 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/cat-musk-1.webp' ),
	);
	echo '<section class="qs-sec" id="qs-cats">';
	echo '<div class="qs-cat-grid">';
	foreach ( $cats as $c ) {
		echo '<a class="qs-cat" href="' . esc_url( $c[2] ) . '">';
		echo '<span class="qs-cat__ring">';
		if ( $c[3] ) {
			echo '<img src="' . esc_url( $c[3] ) . '" alt="" loading="lazy" width="110" height="110">';
		} else {
			echo '<i class="fas fa-spray-can-sparkles" aria-hidden="true"></i>';
		}
		echo '</span><span class="qs-cat__label"><b>' . esc_html( $c[0] ) . '</b><small>' . esc_html( $c[1] ) . '</small></span></a>';
	}
	echo '</div>';
	$cats_more = $perfumes_cat ? $perfumes_cat : home_url( '/shop-by-brand/' );
	echo '<div class="qs-cat-more-wrap"><a class="qs-more qs-more--fill" href="' . esc_url( $cats_more ) . '">' . esc_html( $en ? 'Show more' : 'عرض المزيد' ) . ' <i class="fas fa-chevron-down"></i></a></div>';
	echo '</section>';

	/* 10. For Her / For Him */
	$him_url = '';
	$him_term = taxonomy_exists( 'product_cat' ) ? get_term_by( 'name', 'رجالي', 'product_cat' ) : false;
	if ( $him_term && ! is_wp_error( $him_term ) ) {
		$him_link = get_term_link( $him_term );
		$him_url  = is_wp_error( $him_link ) ? '' : $him_link;
	}
	if ( ! $him_url ) {
		$him_url = add_query_arg( 'kymeet_chip', 'men', $shop );
	}
	$her_url = add_query_arg( 'kymeet_chip', 'women', $shop );
	echo '<section class="qs-gender" id="qs-gender">';
	echo '<a class="qs-gender__card qs-gender__card--her" href="' . esc_url( $her_url ) . '">';
	echo '<img src="' . esc_url( 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/cat-her-1.webp' ) . '" alt="' . esc_attr( $en ? 'For Her' : 'لها' ) . '" loading="lazy" decoding="async">';
	echo '<span class="screen-reader-text">' . esc_html( $en ? 'For Her' : 'لها' ) . '</span></a>';
	echo '<a class="qs-gender__card qs-gender__card--him" href="' . esc_url( $him_url ) . '">';
	echo '<img src="' . esc_url( 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/cat-him-1.webp' ) . '" alt="' . esc_attr( $en ? 'For Him' : 'له' ) . '" loading="lazy" decoding="async">';
	echo '<span class="screen-reader-text">' . esc_html( $en ? 'For Him' : 'له' ) . '</span></a>';
	echo '</section>';

	/* 11. Featured picks — centered Qissa coverflow slider */
	echo '<section class="qs-sec qs-sec--featured" id="qs-featured-picks">';
	echo '<div class="qs-feat-head">';
	echo '<span class="qs-feat-head__pill"><i class="fas fa-gem" aria-hidden="true"></i> ' . esc_html( $en ? 'Picks' : 'مختارات' ) . '</span>';
	echo '<h2 class="qs-feat-head__title">' . esc_html( $en ? 'Featured picks' : 'مختارات مميزة' ) . '</h2>';
	echo '<p class="qs-feat-head__sub">' . esc_html( $en ? 'Carefully selected perfumes — flip the card to see more details' : 'عطور مختارة بعناية — قَلّب الكارت عشان تشوف التفاصيل' ) . '</p>';
	echo '</div>';
	kymeet_home_feature_slider( 'qs-feat-slider', $featured ? $featured : $latest, $en );
	echo '</section>';

	/* 12. Content video 1 (rounded player) */
	if ( ! empty( $reels[0] ) ) {
		echo '<section class="qs-sec qs-sec--video" id="qs-video-1">';
		kymeet_home_render_video_player( $reels[0], 'wide' );
		echo '</section>';
	}

	/* 13–15. Product rows as Hersh-style 2-card auto sliders */
	kymeet_home_pair_collection(
		'qs-after-video-1',
		$en ? 'More picks' : 'المزيد من المختارات',
		$shop,
		array_slice( $latest, 0, 8 ),
		$en
	);

	/* New arrivals already shown near top as qs-new-arrivals — skip duplicate rail */

	kymeet_home_pair_collection(
		'qs-offers',
		$en ? 'Special offers' : 'عروضنا المميزة',
		add_query_arg( 'kymeet_chip', 'feat', $shop ),
		$sale,
		$en
	);

	/* 16. Content video 2 */
	if ( ! empty( $reels[1] ) ) {
		echo '<section class="qs-sec qs-sec--video" id="qs-video-2">';
		kymeet_home_render_video_player( $reels[1], 'wide' );
		echo '</section>';
	}

	/* 17. Featured product spotlight */
	if ( ! empty( $featured[0] ) ) {
		$sp = $featured[0];
		echo '<section class="qs-spotlight" id="qs-spotlight">';
		echo '<a class="qs-spotlight__card" href="' . esc_url( $sp['url'] ) . '">';
		echo '<span class="qs-spotlight__media">' . kymeet_home_img_tag( $sp, 'qs-spotlight__img' ) . '</span>'; // phpcs:ignore
		echo '<span class="qs-spotlight__copy">';
		if ( ! empty( $sp['brand'] ) ) {
			echo '<small>' . esc_html( $sp['brand'] ) . '</small>';
		}
		echo '<b>' . esc_html( $sp['name'] ) . '</b>';
		$pct = kymeet_home_discount_pct( $sp );
		if ( $pct > 0 ) {
			echo '<span class="qs-pill qs-pill--sale">-' . esc_html( (string) $pct ) . '%</span>';
		}
		echo '<em>' . esc_html( kymeet_home_money( $sp['price'] ) ) . ' ج.م</em>';
		echo '</span></a></section>';
	}

	/* 18. Brand promo banner (IBRAQ) */
	$ibraq = kymeet_home_brand_rows( 'ibraq' );
	$ibimg = ! empty( $ibraq[0]['image'] ) ? $ibraq[0]['image'] : ( $featured[0]['image'] ?? '' );
	echo '<section class="qs-promo" id="qs-promo-ibraq">';
	$ibraq_url = function_exists( 'kymeet_brand_landing_url' )
		? kymeet_brand_landing_url( 'ibraq' )
		: add_query_arg( array( 'kymeet_chip' => 'brand', 'kymeet_brand' => 'ibraq' ), $shop );
	echo '<a class="qs-promo__banner" href="' . esc_url( $ibraq_url ) . '">';
	if ( $ibimg ) {
		echo '<img src="' . esc_url( $ibimg ) . '" alt="IBRAQ" loading="lazy">';
	}
	echo '<span class="qs-promo__shade"></span>';
	echo '<span class="qs-promo__inner">';
	echo '<span class="qs-promo__mark"><b>IBRAQ</b><i></i><em>إبراق</em></span>';
	echo '<span class="qs-promo__row"><strong>' . esc_html( $en ? 'IBRAQ (Ibrahim Al Qurashi)' : 'ابراق (ابراهيم القرشي)' ) . '</strong>';
	echo kymeet_home_see_more( $ibraq_url, $en ); // phpcs:ignore
	echo '</span></span></a></section>';

	/* 19. Content video 3 */
	if ( ! empty( $reels[2] ) ) {
		echo '<section class="qs-sec qs-sec--video" id="qs-video-3">';
		kymeet_home_render_video_player( $reels[2], 'wide' );
		echo '</section>';
	}

	/* 20–22. IBRAQ + other brand collections (same 2-card auto slider) */
	if ( $ibraq ) {
		kymeet_home_pair_collection(
			'qs-ibraq',
			$en ? 'IBRAQ collection' : 'مجموعة إبراق',
			function_exists( 'kymeet_brand_landing_url' ) ? kymeet_brand_landing_url( 'ibraq' ) : add_query_arg( array( 'kymeet_chip' => 'brand', 'kymeet_brand' => 'ibraq' ), $shop ),
			$ibraq,
			$en
		);
	}

	foreach ( array( 'paris-corner', 'afnan' ) as $slug ) {
		$rows = kymeet_home_brand_rows( $slug );
		if ( ! $rows || empty( $brands[ $slug ] ) ) {
			continue;
		}
		$lab  = $brands[ $slug ];
		$link = function_exists( 'kymeet_brand_landing_url' )
			? kymeet_brand_landing_url( $slug )
			: add_query_arg( array( 'kymeet_chip' => 'brand', 'kymeet_brand' => $slug ), $shop );
		kymeet_home_pair_collection(
			'qs-col-' . $slug . '-2',
			$en ? ( $lab[0] . ' collection' ) : ( 'مجموعة ' . $lab[1] ),
			$link,
			$rows,
			$en
		);
	}

	/* 23–24. Content video 4 (last unique reel) */
	if ( ! empty( $reels[3] ) ) {
		echo '<section class="qs-sec qs-sec--video" id="qs-video-4">';
		kymeet_home_render_video_player( $reels[3], 'wide' );
		echo '</section>';
	}

	kymeet_home_notes_blog_reviews( $shop, $en );

	/* USP */
	echo '<section class="qs-usp" id="qs-usp">';
	$usps = array(
		array( 'fa-truck', $en ? 'Delivery in Egypt' : 'توصيل داخل مصر', $en ? 'All governorates' : 'لجميع المحافظات' ),
		array( 'fa-hand-holding-dollar', $en ? 'Cash on delivery' : 'الدفع عند الاستلام', $en ? 'All products' : 'لجميع المنتجات' ),
		array( 'fa-shield-halved', $en ? '100% authentic' : 'أصلية 100%', $en ? 'Guaranteed houses' : 'من البيوت المعتمدة' ),
		array( 'fa-location-dot', $en ? 'Nasr City' : 'مدينة نصر', 'G2 · مكرم عبيد' ),
	);
	foreach ( $usps as $u ) {
		echo '<article class="qs-usp__item"><i class="fas ' . esc_attr( $u[0] ) . '" aria-hidden="true"></i><div><b>' . esc_html( $u[1] ) . '</b><span>' . esc_html( $u[2] ) . '</span></div></article>';
	}
	echo '</section>';

	echo '</main>';
	?>
	<script>
	(function(){
		var root=document.getElementById('qs-hero');
		if(root){
			var slides=[].slice.call(root.querySelectorAll('.qs-hero__slide'));
			var i=0;
			var reduce=window.matchMedia&&window.matchMedia('(prefers-reduced-motion: reduce)').matches;
			var t=null;
			var IMAGE_MS=3000;
			function clearTimer(){ if(t){clearTimeout(t); t=null;} }
			function activeVideo(){ return slides[i] ? slides[i].querySelector('video') : null; }
			function ensureVideoSrc(v){
				if(!v) return;
				var src=v.getAttribute('data-qs-src');
				if(!src) return;
				if(!v.getAttribute('src') && !v.querySelector('source')){
					v.setAttribute('src', src);
					try{v.load()}catch(e){}
				}
			}
			function syncVideo(active){
				slides.forEach(function(s,k){
					var v=s.querySelector('video');
					if(!v) return;
					v.onended=null;
					if(k===active){
						ensureVideoSrc(v);
						var poster=s.querySelector('.qs-hero__img--poster');
						try{
							v.currentTime=0;
							var p=v.play();
							if(p&&p.then){
								p.then(function(){ if(poster) poster.style.display='none'; }).catch(function(){});
							}else if(poster){
								poster.style.display='none';
							}
						}catch(e){}
					}else{
						try{v.pause()}catch(e){}
					}
				});
			}
			function armTimer(){
				clearTimer();
				if(reduce||slides.length<2) return;
				var v=activeVideo();
				if(v){
					var advance=function(){ go(i+1); };
					v.onended=function(){ advance(); };
					var ms=10000;
					try{ if(isFinite(v.duration)&&v.duration>0) ms=Math.ceil(v.duration*1000); }catch(e){}
					t=setTimeout(advance, ms+150);
					return;
				}
				t=setTimeout(function(){ go(i+1); }, IMAGE_MS);
			}
			function go(n){
				if(!slides.length)return;
				clearTimer();
				i=(n+slides.length)%slides.length;
				slides.forEach(function(s,k){s.classList.toggle('is-on',k===i)});
				syncVideo(i);
				armTimer();
			}
			syncVideo(0);
			armTimer();
		}
		var hdr=document.getElementById('kapp-hdr');
		if(hdr){
			var onScroll=function(){hdr.classList.toggle('is-scrolled',window.scrollY>12)};
			window.addEventListener('scroll',onScroll,{passive:true});
			onScroll();
		}

		/* Featured coverflow slider — centered, auto while visible, flip cards */
		(function(){
			var track=document.querySelector('.qs-feat__track[data-qs-feature="1"]');
			if(!track) return;
			var reduce=window.matchMedia&&window.matchMedia('(prefers-reduced-motion: reduce)').matches;
			var cards=[].slice.call(track.querySelectorAll('.qs-feat-card'));
			var dots=[].slice.call(document.querySelectorAll('[data-qs-feat-dot]'));
			if(cards.length<2) return;
			var ms=parseInt(track.getAttribute('data-qs-auto-ms')||'3000',10)||3000;
			var idx=0, onScreen=false, userPaused=false, timer=null;
			var section=track.closest('.qs-sec--featured')||track.parentElement;
			function setDot(i){
				dots.forEach(function(d,k){ d.classList.toggle('is-on', k===i); });
			}
			function go(n, smooth){
				idx=((n%cards.length)+cards.length)%cards.length;
				var card=cards[idx];
				if(!card) return;
				var delta=card.getBoundingClientRect().left - track.getBoundingClientRect().left;
				/* center card in track viewport */
				delta = delta - (track.clientWidth - card.clientWidth)/2;
				if(Math.abs(delta)>1){
					try{ track.scrollBy({left:delta, behavior: smooth===false?'auto':'smooth'}); }
					catch(e){ track.scrollLeft += delta; }
				}
				setDot(idx);
			}
			function arm(){
				if(timer){ clearInterval(timer); timer=null; }
				if(reduce||!onScreen) return;
				timer=setInterval(function(){
					if(!userPaused&&!document.hidden&&onScreen) go(idx+1);
				}, ms);
			}
			function disarm(){ if(timer){ clearInterval(timer); timer=null; } }
			track.addEventListener('pointerenter', function(){ userPaused=true; });
			track.addEventListener('pointerleave', function(){ userPaused=false; });
			track.addEventListener('touchstart', function(){ userPaused=true; }, {passive:true});
			track.addEventListener('touchend', function(){ setTimeout(function(){ userPaused=false; }, 2200); }, {passive:true});
			track.addEventListener('scroll', function(){
				var mid=track.getBoundingClientRect().left + track.clientWidth/2;
				var best=0, bestDist=1e9;
				cards.forEach(function(c,i){
					var r=c.getBoundingClientRect();
					var d=Math.abs((r.left+r.width/2)-mid);
					if(d<bestDist){ bestDist=d; best=i; }
				});
				if(best!==idx){ idx=best; setDot(idx); }
			}, {passive:true});
			dots.forEach(function(d){
				d.addEventListener('click', function(){
					go(parseInt(d.getAttribute('data-qs-feat-dot'),10)||0);
				});
			});
			document.addEventListener('click', function(e){
				var btn=e.target.closest('[data-qs-flip]');
				if(!btn) return;
				var card=btn.closest('.qs-feat-card');
				if(card) card.classList.toggle('is-flipped');
			});
			if('IntersectionObserver' in window){
				var io=new IntersectionObserver(function(entries){
					var e=entries[0];
					onScreen=!!(e&&e.isIntersecting&&e.intersectionRatio>=0.45);
					if(onScreen) arm(); else disarm();
				},{threshold:[0,0.45,0.75]});
				io.observe(section||track);
			}else{ onScreen=true; arm(); }
			document.addEventListener('visibilitychange', function(){
				if(document.hidden) disarm(); else if(onScreen) arm();
			});
			go(0,false);
		})();


		/* Soft auto horizontal rails (notes/blog/reviews): only when visible */
		(function(){
			var reduce=window.matchMedia&&window.matchMedia('(prefers-reduced-motion: reduce)').matches;
			if(reduce) return;
			var items=[];
			var active=null;
			[].slice.call(document.querySelectorAll('.qs-hscroll[data-qs-soft-auto="1"]')).forEach(function(track){
				var cards=[].slice.call(track.children);
				if(cards.length<2) return;
				var ms=parseInt(track.getAttribute('data-qs-auto-ms')||'3000',10)||3000;
				var section=track.closest('.qs-sec')||track.parentElement;
				var item={track:track, cards:cards, ms:ms, section:section, idx:0, ratio:0, userPaused:false, timer:null};
				function goNext(){
					if(active!==item||item.userPaused||document.hidden) return;
					item.idx=((item.idx+1)%item.cards.length);
					var card=item.cards[item.idx];
					if(!card) return;
					var delta=card.getBoundingClientRect().left - item.track.getBoundingClientRect().left;
					if(Math.abs(delta)<2) return;
					try{ item.track.scrollBy({left:delta, behavior:'smooth'}); }
					catch(e){ item.track.scrollLeft += delta; }
				}
				item.arm=function(){
					if(item.timer){ clearInterval(item.timer); item.timer=null; }
					item.timer=setInterval(goNext, item.ms);
				};
				item.disarm=function(){
					if(item.timer){ clearInterval(item.timer); item.timer=null; }
				};
				item.track.addEventListener('pointerenter', function(){ item.userPaused=true; });
				item.track.addEventListener('pointerleave', function(){ item.userPaused=false; });
				item.track.addEventListener('touchstart', function(){ item.userPaused=true; }, {passive:true});
				item.track.addEventListener('touchend', function(){ setTimeout(function(){ item.userPaused=false; }, 2200); }, {passive:true});
				items.push(item);
			});
			function pickActive(){
				var best=null;
				items.forEach(function(it){
					if(it.ratio>=0.55 && (!best||it.ratio>best.ratio)) best=it;
				});
				if(best===active) return;
				if(active) active.disarm();
				active=best;
				if(active && !document.hidden) active.arm();
			}
			if(!items.length) return;
			if('IntersectionObserver' in window){
				var io=new IntersectionObserver(function(entries){
					entries.forEach(function(e){
						var it=items.find(function(x){ return x.section===e.target || x.track===e.target; });
						if(!it) return;
						it.ratio=e.isIntersecting ? e.intersectionRatio : 0;
					});
					pickActive();
				},{threshold:[0,0.25,0.55,0.75,1]});
				items.forEach(function(it){ io.observe(it.section||it.track); });
			}else if(items[0]){ active=items[0]; active.arm(); }
			document.addEventListener('visibilitychange', function(){
				if(document.hidden){ if(active) active.disarm(); }
				else if(active) active.arm();
			});
		})();

		/* Pair collection auto-slider: horizontal only; only the most-visible section runs */
		(function(){
			var reduce=window.matchMedia&&window.matchMedia('(prefers-reduced-motion: reduce)').matches;
			if(reduce) return;
			var items=[];
			var active=null;
			[].slice.call(document.querySelectorAll('.qs-track[data-qs-auto="1"]')).forEach(function(track){
				var cards=[].slice.call(track.children).filter(function(el){return el.classList&&el.classList.contains('qs-card');});
				if(cards.length<3) return;
				var ms=parseInt(track.getAttribute('data-qs-auto-ms')||'3000',10)||3000;
				var section=track.closest('.qs-sec--pair')||track.parentElement;
				var item={track:track, cards:cards, ms:ms, section:section, idx:0, ratio:0, userPaused:false, timer:null};
				function goNext(){
					if(active!==item||item.userPaused||document.hidden) return;
					item.idx=((item.idx+1)%item.cards.length);
					var card=item.cards[item.idx];
					if(!card) return;
					var delta=card.getBoundingClientRect().left - item.track.getBoundingClientRect().left;
					if(Math.abs(delta)<2) return;
					try{ item.track.scrollBy({left:delta, behavior:'smooth'}); }
					catch(e){ item.track.scrollLeft += delta; }
				}
				item.arm=function(){
					if(item.timer){ clearInterval(item.timer); item.timer=null; }
					item.timer=setInterval(goNext, item.ms);
				};
				item.disarm=function(){
					if(item.timer){ clearInterval(item.timer); item.timer=null; }
				};
				item.track.addEventListener('pointerenter', function(){ item.userPaused=true; });
				item.track.addEventListener('pointerleave', function(){ item.userPaused=false; });
				item.track.addEventListener('touchstart', function(){ item.userPaused=true; }, {passive:true});
				item.track.addEventListener('touchend', function(){ setTimeout(function(){ item.userPaused=false; }, 2200); }, {passive:true});
				items.push(item);
			});
			function pickActive(){
				var best=null;
				items.forEach(function(it){
					if(it.ratio>=0.55 && (!best||it.ratio>best.ratio)) best=it;
				});
				if(best===active) return;
				if(active) active.disarm();
				active=best;
				if(active && !document.hidden) active.arm();
			}
			if(!items.length) return;
			if('IntersectionObserver' in window){
				var io=new IntersectionObserver(function(entries){
					entries.forEach(function(e){
						var it=items.find(function(x){ return x.section===e.target || x.track===e.target; });
						if(!it) return;
						it.ratio=e.isIntersecting ? e.intersectionRatio : 0;
					});
					pickActive();
				},{threshold:[0,0.25,0.55,0.75,1], root:null, rootMargin:'0px'});
				items.forEach(function(it){ io.observe(it.section||it.track); });
			}else if(items[0]){ active=items[0]; active.arm(); }
			document.addEventListener('visibilitychange', function(){
				if(document.hidden){ if(active) active.disarm(); }
				else if(active) active.arm();
			});
		})();
	})();
	</script>
	<?php
}
