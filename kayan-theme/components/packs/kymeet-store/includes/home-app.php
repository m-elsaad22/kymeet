<?php
/**
 * Homepage — pixel-close Qissa layout (Kymeet brand + WooCommerce + video reels).
 */
defined( 'ABSPATH' ) || exit;

function kymeet_home_query( $extra = array() ) {
	$pt = 'product';
	if ( function_exists( 'kymeet_store_pt' ) ) {
		$pt = kymeet_store_pt();
	} elseif ( ! function_exists( 'kymeet_wc_active' ) || ! kymeet_wc_active() ) {
		$pt = post_type_exists( 'perfumes' ) ? 'perfumes' : 'product';
	}
	if ( 'product' === $pt && ( ! function_exists( 'kymeet_wc_active' ) || ! kymeet_wc_active() ) ) {
		return array();
	}
	$q = new WP_Query(
		array_merge(
			array(
				'post_type'           => $pt,
				'post_status'         => 'publish',
				'posts_per_page'      => 12,
				'no_found_rows'       => true,
				'ignore_sticky_posts' => true,
			),
			$extra
		)
	);
	$rows = array();
	foreach ( $q->posts as $post ) {
		if ( function_exists( 'kymeet_store_row' ) ) {
			$row = kymeet_store_row( $post );
			if ( is_array( $row ) ) {
				$rows[] = $row;
			}
		}
	}
	wp_reset_postdata();
	return $rows;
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

	$out  = '<article class="qs-card' . ( $oos ? ' qs-card--oos' : '' ) . esc_attr( $extra_class ) . '"';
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
	if ( ! empty( $row['tag'] ) && empty( $badges ) ) {
		$out .= '<span class="qs-pill qs-pill--tag">' . esc_html( $row['tag'] ) . '</span>';
	}
	$out .= '</div>';
	if ( $wish_id ) {
		$out .= '<button type="button" class="prod-wish qs-card__wish" data-id="' . esc_attr( $wish_id ) . '" aria-label="' . esc_attr( $label ) . '"><i class="far fa-heart" aria-hidden="true"></i></button>';
	}
	$out .= '<a class="qs-card__thumb" href="' . esc_url( $url ) . '">' . kymeet_home_img_tag( $row ) . '</a>'; // phpcs:ignore
	if ( $oos ) {
		$out .= '<div class="qs-card__oos"><i class="fas fa-ban" aria-hidden="true"></i> ' . esc_html( $en ? 'Out of stock' : 'نفذ من المخزون' ) . '</div>';
	}
	$out .= '</div><div class="qs-card__body">';
	$out .= '<a class="qs-card__name" href="' . esc_url( $url ) . '"><h3>' . esc_html( $row['name'] ) . '</h3></a>';
	$out .= '<div class="qs-card__foot">';
	$out .= '<div class="qs-card__price">';
	if ( isset( $row['price'] ) ) {
		$out .= '<b class="qs-card__now">' . ( $en ? 'EGP ' : '' ) . esc_html( kymeet_home_money( $row['price'] ) ) . ( $en ? '' : ' <small>ج.م</small>' ) . '</b>';
	}
	if ( ! empty( $row['old'] ) ) {
		$out .= '<s class="qs-card__old">' . esc_html( $en ? ( 'Instead of ' . kymeet_home_money( $row['old'] ) . ' EGP' ) : ( 'بدلاً من ' . kymeet_home_money( $row['old'] ) . ' ج.م' ) ) . '</s>';
	}
	$out .= '</div><div class="qs-card__acts">';
	if ( $wish_id && ! empty( $row['buy'] ) && ! $oos ) {
		$out .= '<button type="button" class="qs-card__bag" onclick="addToCart(\'' . esc_js( $wish_id ) . '\',event' . ( $pid ? ',' . $pid : '' ) . ')" aria-label="' . esc_attr( $en ? 'Add to cart' : 'أضف للسلة' ) . '"><i class="fas fa-bag-shopping" aria-hidden="true"></i></button>';
	} else {
		$out .= '<span class="qs-card__bag qs-card__bag--off" aria-hidden="true"><i class="fas fa-bag-shopping"></i></span>';
	}
	if ( $wish_id ) {
		$out .= '<button type="button" class="prod-wish qs-heart" data-id="' . esc_attr( $wish_id ) . '" aria-label="' . esc_attr( $label ) . '"><i class="far fa-heart" aria-hidden="true"></i></button>';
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

function kymeet_home_rail( $id, $rows, $limit = 8 ) {
	$rows = array_slice( (array) $rows, 0, $limit );
	if ( ! $rows ) {
		return;
	}
	echo '<div class="qs-rail"><div class="qs-track" id="' . esc_attr( $id ) . '">';
	foreach ( $rows as $row ) {
		echo kymeet_home_card( $row ); // phpcs:ignore
	}
	echo '</div></div>';
}

function kymeet_home_term_thumb( $term ) {
	if ( ! $term instanceof WP_Term ) {
		return '';
	}
	if ( 'product_cat' === $term->taxonomy ) {
		$thumb_id = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
		if ( $thumb_id ) {
			$url = wp_get_attachment_image_url( $thumb_id, 'woocommerce_thumbnail' );
			if ( $url ) {
				return $url;
			}
		}
	}
	$img = get_term_meta( $term->term_id, 'kymeet_brand_image', true );
	return is_string( $img ) ? trim( $img ) : '';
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

function kymeet_home_sale_rows( $pool = null ) {
	$rows = is_array( $pool ) ? $pool : kymeet_home_query( array( 'posts_per_page' => 16, 'orderby' => 'date', 'order' => 'DESC' ) );
	$sale = array();
	foreach ( $rows as $r ) {
		if ( ! empty( $r['old'] ) && (float) $r['old'] > (float) $r['price'] ) {
			$sale[] = $r;
		}
	}
	return $sale ? $sale : $rows;
}

function kymeet_home_filter_brand( $rows, $slug ) {
	$out = array();
	$slug = sanitize_title( $slug );
	foreach ( (array) $rows as $r ) {
		$hay = strtolower( (string) ( $r['brand'] ?? '' ) . ' ' . (string) ( $r['id'] ?? '' ) );
		if ( false !== strpos( $hay, str_replace( '-', '', $slug ) ) || false !== strpos( $hay, $slug ) ) {
			$out[] = $r;
		}
	}
	return $out;
}

function kymeet_home_video_reels() {
	// Unique reel shortcodes only (deduped). Embed URLs kept under the hood; UI never names the host.
	return array(
		array(
			'id'  => 'DeKXZUoR6ij',
			'url' => 'https://www.instagram.com/reel/DeKXZUoR6ij/',
		),
		array(
			'id'  => 'DeMaSIuIvAO',
			'url' => 'https://www.instagram.com/reel/DeMaSIuIvAO/',
		),
		array(
			'id'  => 'DeMZXK5o02G',
			'url' => 'https://www.instagram.com/reel/DeMZXK5o02G/',
		),
		array(
			'id'  => 'DeKXpM3xqXC',
			'url' => 'https://www.instagram.com/reel/DeKXpM3xqXC/',
		),
	);
}

function kymeet_home_reel_embed_url( $id ) {
	return 'https://www.instagram.com/reel/' . rawurlencode( $id ) . '/embed/captioned/?cr=1&v=14&wp=540';
}

function kymeet_home_render_video_player( $reel, $variant = 'wide' ) {
	$en    = function_exists( 'kymeet_app_en' ) && kymeet_app_en();
	$embed = kymeet_home_reel_embed_url( $reel['id'] );
	$cls   = 'wide' === $variant ? 'qs-video qs-video--wide' : 'qs-video qs-video--reel';
	echo '<div class="' . esc_attr( $cls ) . '">';
	echo '<div class="qs-video__frame" data-qs-embed="' . esc_url( $embed ) . '">';
	echo '<button type="button" class="qs-video__fallback qs-video__boot" aria-label="' . esc_attr( $en ? 'Play video' : 'تشغيل الفيديو' ) . '">';
	echo '<span class="qs-video__play" aria-hidden="true"><i class="fas fa-play"></i></span>';
	echo '</button>';
	echo '<a class="qs-video__ext" href="' . esc_url( $reel['url'] ) . '" target="_blank" rel="noopener noreferrer" hidden></a>';
	echo '</div></div>';
}

function kymeet_home_render_reels_carousel( $reels ) {
	$en = function_exists( 'kymeet_app_en' ) && kymeet_app_en();
	echo '<section class="qs-sec qs-sec--reels" id="qs-reels">';
	echo '<div class="qs-sec__head">';
	echo '<h2 class="qs-sec__title">' . esc_html( $en ? 'Videos' : 'فيديوهات' ) . '</h2>';
	echo '</div>';
	echo '<div class="qs-reels">';
	foreach ( $reels as $reel ) {
		echo '<button type="button" class="qs-reel" data-qs-embed="' . esc_url( kymeet_home_reel_embed_url( $reel['id'] ) ) . '" data-qs-href="' . esc_url( $reel['url'] ) . '" aria-label="' . esc_attr( $en ? 'Play video' : 'تشغيل الفيديو' ) . '">';
		echo '<div class="qs-reel__media">';
		echo '<span class="qs-reel__shade" aria-hidden="true"></span>';
		echo '<span class="qs-reel__play" aria-hidden="true"><i class="fas fa-play"></i></span>';
		echo '</div></button>';
	}
	echo '</div></section>';
}

function kymeet_render_home_app() {
	$en   = function_exists( 'kymeet_app_en' ) && kymeet_app_en();
	$shop = function_exists( 'kymeet_app_shop_url' ) ? kymeet_app_shop_url() : home_url( '/shop/' );
	// One primary catalog pull — reuse for sale/brand/hero to avoid N+1 WP_Query storms.
	$latest   = kymeet_home_query( array( 'orderby' => 'date', 'order' => 'DESC', 'posts_per_page' => 16 ) );
	$featured = kymeet_home_featured_rows();
	if ( ! $featured ) {
		$featured = array_slice( $latest, 0, 8 );
	}
	$pool   = $featured ? array_merge( $featured, $latest ) : $latest;
	$sale   = kymeet_home_sale_rows( $pool );
	$reels  = kymeet_home_video_reels();
	$hero   = array_slice( $featured ? $featured : $latest, 0, 3 );
	$brands = array(
		'gissah'       => array( 'GISSAH', 'جيسه' ),
		'ibraq'        => array( 'IBRAQ', 'إبراق' ),
		'paris-corner' => array( 'PARIS CORNER', 'باريس كورنر' ),
		'rayhaan'      => array( 'RAYHAAN', 'ريحان' ),
	);
	$brand_cache = array();
	foreach ( array_keys( $brands ) as $slug ) {
		$filtered = kymeet_home_filter_brand( $pool, $slug );
		$brand_cache[ $slug ] = $filtered ? $filtered : kymeet_home_brand_rows( $slug );
	}

	/*
	 * .kymeet-v4 wrapper is required for compatibility with cached Pepsi-era CSS:
	 * body.kymeet-home .kapp-main>:not(.kymeet-v4){display:none!important}
	 */
	echo '<main class="qs-main kapp-main">';
	echo '<div class="kymeet-v4 v4-mq">';

	/* 3. Hero banner — full-bleed rounded slides */
	echo '<section class="qs-hero" id="qs-hero">';
	echo '<div class="qs-hero__stage">';
	if ( $hero ) {
		foreach ( $hero as $i => $row ) {
			echo '<a class="qs-hero__slide' . ( 0 === $i ? ' is-on' : '' ) . '" href="' . esc_url( $row['url'] ) . '">';
			echo '<span class="qs-hero__media">' . kymeet_home_img_tag( $row, 'qs-hero__img', 0 === $i ) . '</span>'; // phpcs:ignore
			echo '<span class="qs-hero__shade"></span>';
			echo '<span class="qs-hero__copy">';
			echo '<span class="qs-hero__brand">KYMEET</span>';
			echo '<span class="qs-hero__title">' . esc_html( $row['name'] ) . '</span>';
			if ( isset( $row['price'] ) ) {
				echo '<span class="qs-hero__price">' . esc_html( kymeet_home_money( $row['price'] ) ) . ' ج.م</span>';
			}
			echo '</span></a>';
		}
		if ( count( $hero ) > 1 ) {
			echo '<button type="button" class="qs-hero__arrow qs-hero__prev" aria-label="' . esc_attr( $en ? 'Previous' : 'السابق' ) . '"><i class="fas fa-chevron-right"></i></button>';
			echo '<button type="button" class="qs-hero__arrow qs-hero__next" aria-label="' . esc_attr( $en ? 'Next' : 'التالي' ) . '"><i class="fas fa-chevron-left"></i></button>';
			echo '<div class="qs-hero__dots">';
			foreach ( $hero as $i => $_r ) {
				echo '<button type="button" class="' . ( 0 === $i ? 'is-on' : '' ) . '" data-qs-dot="' . esc_attr( (string) $i ) . '"></button>';
			}
			echo '</div>';
		}
	}
	echo '</div></section>';

	/* 4. Brand logos strip */
	echo '<section class="qs-logo-strip" aria-label="' . esc_attr( $en ? 'Brands' : 'الماركات' ) . '">';
	echo '<div class="qs-logo-strip__track">';
	$logo_loop = array_merge( array_values( $brands ), array_values( $brands ) );
	$logo_slugs = array_merge( array_keys( $brands ), array_keys( $brands ) );
	foreach ( $logo_loop as $li => $lab ) {
		$slug = $logo_slugs[ $li ];
		$url  = add_query_arg( array( 'kymeet_chip' => 'brand', 'kymeet_brand' => $slug ), $shop );
		echo '<a class="qs-logo-strip__item" href="' . esc_url( $url ) . '"><b>' . esc_html( $lab[0] ) . '</b><small>' . esc_html( $lab[1] ) . '</small></a>';
	}
	echo '</div></section>';

	/* 5. Half-price / deals offers */
	echo '<section class="qs-sec" id="qs-deals">';
	kymeet_home_sec_head( $en ? 'Offers under half price' : 'عروض بأقل من نص السعر🔥', add_query_arg( 'kymeet_chip', 'feat', $shop ), $en );
	kymeet_home_grid( $sale, 4, array( 0 => array( array( 'text' => $en ? 'TREND' : 'تريند', 'cls' => 'qs-pill--trend' ) ) ) );
	echo '</section>';

	/* 6. Video reels carousel */
	kymeet_home_render_reels_carousel( $reels );

	/* 7. Brand logo grid */
	echo '<section class="qs-sec qs-sec--flush" id="qs-brand-grid">';
	echo '<div class="qs-brand-grid">';
	foreach ( $brands as $slug => $lab ) {
		$url  = add_query_arg( array( 'kymeet_chip' => 'brand', 'kymeet_brand' => $slug ), $shop );
		$term = taxonomy_exists( function_exists( 'kymeet_store_brand_tax' ) ? kymeet_store_brand_tax() : 'product_brand' )
			? get_term_by( 'slug', $slug, function_exists( 'kymeet_store_brand_tax' ) ? kymeet_store_brand_tax() : 'product_brand' )
			: null;
		$img  = $term instanceof WP_Term ? kymeet_home_term_thumb( $term ) : '';
		if ( ! $img ) {
			$brows = isset( $brand_cache[ $slug ] ) ? $brand_cache[ $slug ] : array();
			$img   = ! empty( $brows[0]['image'] ) ? $brows[0]['image'] : '';
		}
		echo '<a class="qs-brand-tile" href="' . esc_url( $url ) . '">';
		echo '<span class="qs-brand-tile__logo">';
		if ( $img ) {
			echo '<img src="' . esc_url( $img ) . '" alt="" loading="lazy" width="96" height="96">';
		} else {
			echo '<b>' . esc_html( function_exists( 'mb_substr' ) ? mb_substr( $lab[0], 0, 1 ) : substr( $lab[0], 0, 1 ) ) . '</b>';
		}
		echo '</span><span class="qs-brand-tile__name">' . esc_html( $lab[0] ) . '</span>';
		echo '<span class="qs-brand-tile__ar">' . esc_html( $lab[1] ) . '</span></a>';
	}
	echo '</div>';
	echo '<a class="qs-gold-bar" href="' . esc_url( $shop ) . '" aria-label="' . esc_attr( $en ? 'All brands' : 'كل الماركات' ) . '"><i class="fas fa-chevron-left"></i></a>';
	echo '</section>';

	/* Brand pills */
	echo '<div class="qs-pills">';
	foreach ( $brands as $slug => $lab ) {
		echo '<a class="qs-chip" href="' . esc_url( add_query_arg( array( 'kymeet_chip' => 'brand', 'kymeet_brand' => $slug ), $shop ) ) . '">' . esc_html( $lab[1] ) . '</a>';
	}
	echo '</div>';

	/* 8. Per-brand collection rows (GISSAH first as “flagship”) */
	foreach ( array( 'gissah', 'rayhaan' ) as $slug ) {
		$rows = isset( $brand_cache[ $slug ] ) ? $brand_cache[ $slug ] : array();
		if ( ! $rows ) {
			continue;
		}
		$lab  = $brands[ $slug ];
		$link = add_query_arg( array( 'kymeet_chip' => 'brand', 'kymeet_brand' => $slug ), $shop );
		echo '<section class="qs-sec" id="qs-col-' . esc_attr( $slug ) . '">';
		kymeet_home_sec_head( $en ? ( $lab[0] . ' collection' ) : ( 'مجموعة ' . $lab[1] ), $link, $en );
		kymeet_home_grid( $rows, 4 );
		echo '</section>';
	}

	/* 9. Category circles */
	$cats = array(
		array( $en ? 'Perfume' : 'عطور', $en ? 'Perfume' : 'Perfume', add_query_arg( 'orderby', 'popularity', $shop ), $latest[0]['image'] ?? '' ),
		array( $en ? 'Musk' : 'مسك', 'Musk', add_query_arg( 's', 'مسك', $shop ), $latest[1]['image'] ?? '' ),
		array( $en ? 'Bakhoor' : 'بخور', 'Bakhoor', add_query_arg( 's', 'بخور', $shop ), $latest[2]['image'] ?? '' ),
		array( $en ? 'Gifts' : 'هدايا', 'Box', $shop, $featured[0]['image'] ?? '' ),
		array( $en ? 'Men' : 'رجالي', 'Men', add_query_arg( 'kymeet_chip', 'men', $shop ), $featured[1]['image'] ?? '' ),
		array( $en ? 'Women' : 'نسائي', 'Women', add_query_arg( 'kymeet_chip', 'women', $shop ), $sale[0]['image'] ?? '' ),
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
	echo '<div class="qs-cat-more-wrap"><a class="qs-more qs-more--fill" href="' . esc_url( $shop ) . '">' . esc_html( $en ? 'Show more' : 'عرض المزيد' ) . ' <i class="fas fa-chevron-down"></i></a></div>';
	echo '</section>';

	/* 10. For Him / For Her */
	echo '<section class="qs-gender" id="qs-gender">';
	echo '<a class="qs-gender__card qs-gender__card--him" href="' . esc_url( add_query_arg( 'kymeet_chip', 'men', $shop ) ) . '">';
	if ( ! empty( $featured[0]['image'] ) ) {
		echo '<img src="' . esc_url( $featured[0]['image'] ) . '" alt="" loading="lazy">';
	}
	echo '<span class="qs-gender__shade"></span><span class="qs-gender__txt"><b>' . esc_html( $en ? 'For Him' : 'له' ) . '</b><small>For Him</small></span></a>';
	echo '<a class="qs-gender__card qs-gender__card--her" href="' . esc_url( add_query_arg( 'kymeet_chip', 'women', $shop ) ) . '">';
	if ( ! empty( $featured[1]['image'] ) ) {
		echo '<img src="' . esc_url( $featured[1]['image'] ) . '" alt="" loading="lazy">';
	} elseif ( ! empty( $latest[1]['image'] ) ) {
		echo '<img src="' . esc_url( $latest[1]['image'] ) . '" alt="" loading="lazy">';
	}
	echo '<span class="qs-gender__shade"></span><span class="qs-gender__txt"><b>' . esc_html( $en ? 'For Her' : 'لها' ) . '</b><small>For Her</small></span></a>';
	echo '</section>';

	/* 11. Featured collection (bukhoor-style → featured picks) */
	echo '<section class="qs-sec" id="qs-featured-picks">';
	kymeet_home_sec_head( $en ? 'Featured picks' : 'مختارات مميزة', add_query_arg( 'kymeet_chip', 'feat', $shop ), $en );
	kymeet_home_grid(
		$featured,
		4,
		array(
			0 => array( array( 'text' => $en ? 'Featured' : 'مميزة', 'cls' => 'qs-pill--brown' ) ),
			1 => array( array( 'text' => $en ? 'Featured' : 'مميزة', 'cls' => 'qs-pill--brown' ) ),
		)
	);
	echo '</section>';

	/* 12. Content video 1 (rounded player) */
	if ( ! empty( $reels[0] ) ) {
		echo '<section class="qs-sec qs-sec--video" id="qs-video-1">';
		kymeet_home_render_video_player( $reels[0], 'wide' );
		echo '</section>';
	}

	/* 13. Post-video product row */
	echo '<section class="qs-sec" id="qs-after-video-1">';
	kymeet_home_grid( array_slice( $latest, 0, 2 ), 2 );
	echo '</section>';

	/* 14. New arrivals */
	echo '<section class="qs-sec" id="qs-new">';
	kymeet_home_sec_head( $en ? 'New' : 'جديد', add_query_arg( 'orderby', 'date', $shop ), $en );
	$new_badges = array();
	foreach ( array_slice( $latest, 0, 4 ) as $i => $_r ) {
		$new_badges[ $i ] = array( array( 'text' => $en ? 'NEW' : 'جديد', 'cls' => 'qs-pill--new' ) );
	}
	kymeet_home_grid( $latest, 4, $new_badges );
	echo '</section>';

	/* 15. Special offers */
	echo '<section class="qs-sec" id="qs-offers">';
	kymeet_home_sec_head( $en ? 'Special offers' : 'عروضنا المميزة', add_query_arg( 'kymeet_chip', 'feat', $shop ), $en );
	kymeet_home_grid(
		$sale,
		4,
		array(
			0 => array( array( 'text' => $en ? 'BEST OFFERS' : 'عروضنا المميزة', 'cls' => 'qs-pill--offer' ) ),
			1 => array( array( 'text' => $en ? 'BEST OFFERS' : 'عروضنا المميزة', 'cls' => 'qs-pill--offer' ) ),
		)
	);
	echo '</section>';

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
	$ibraq = isset( $brand_cache['ibraq'] ) ? $brand_cache['ibraq'] : array();
	$ibimg = ! empty( $ibraq[0]['image'] ) ? $ibraq[0]['image'] : ( $featured[0]['image'] ?? '' );
	echo '<section class="qs-promo" id="qs-promo-ibraq">';
	echo '<a class="qs-promo__banner" href="' . esc_url( add_query_arg( array( 'kymeet_chip' => 'brand', 'kymeet_brand' => 'ibraq' ), $shop ) ) . '">';
	if ( $ibimg ) {
		echo '<img src="' . esc_url( $ibimg ) . '" alt="IBRAQ" loading="lazy">';
	}
	echo '<span class="qs-promo__shade"></span>';
	echo '<span class="qs-promo__inner">';
	echo '<span class="qs-promo__mark"><b>IBRAQ</b><i></i><em>إبراق</em></span>';
	echo '<span class="qs-promo__row"><strong>' . esc_html( $en ? 'IBRAQ (Ibrahim Al Qurashi)' : 'ابراق (ابراهيم القرشي)' ) . '</strong>';
	echo kymeet_home_see_more( add_query_arg( array( 'kymeet_chip' => 'brand', 'kymeet_brand' => 'ibraq' ), $shop ), $en ); // phpcs:ignore
	echo '</span></span></a></section>';

	/* 19. Content video 3 */
	if ( ! empty( $reels[2] ) ) {
		echo '<section class="qs-sec qs-sec--video" id="qs-video-3">';
		kymeet_home_render_video_player( $reels[2], 'wide' );
		echo '</section>';
	}

	/* 20–22. IBRAQ collection + post products */
	if ( $ibraq ) {
		echo '<section class="qs-sec" id="qs-ibraq">';
		kymeet_home_sec_head( $en ? 'IBRAQ collection' : 'مجموعة إبراق', add_query_arg( array( 'kymeet_chip' => 'brand', 'kymeet_brand' => 'ibraq' ), $shop ), $en );
		kymeet_home_grid( $ibraq, 4 );
		echo '</section>';
	}

	/* PARIS CORNER + RAYHAAN rows */
	foreach ( array( 'paris-corner', 'rayhaan' ) as $slug ) {
		$rows = isset( $brand_cache[ $slug ] ) ? $brand_cache[ $slug ] : array();
		if ( ! $rows ) {
			continue;
		}
		$lab  = $brands[ $slug ];
		$link = add_query_arg( array( 'kymeet_chip' => 'brand', 'kymeet_brand' => $slug ), $shop );
		echo '<section class="qs-sec" id="qs-col-' . esc_attr( $slug ) . '-2">';
		kymeet_home_sec_head( $lab[0], $link, $en );
		kymeet_home_grid( $rows, 4 );
		echo '</section>';
	}

	/* 23–24. Content video 4 (last unique reel) */
	if ( ! empty( $reels[3] ) ) {
		echo '<section class="qs-sec qs-sec--video" id="qs-video-4">';
		kymeet_home_render_video_player( $reels[3], 'wide' );
		echo '</section>';
	}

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

	echo '</div>'; // .kymeet-v4
	echo '</main>';
	?>
	<script>
	(function(){
		var root=document.getElementById('qs-hero');
		if(root){
			var slides=[].slice.call(root.querySelectorAll('.qs-hero__slide'));
			var dots=[].slice.call(root.querySelectorAll('[data-qs-dot]'));
			var i=0;
			function go(n){
				if(!slides.length)return;
				i=(n+slides.length)%slides.length;
				slides.forEach(function(s,k){s.classList.toggle('is-on',k===i)});
				dots.forEach(function(d,k){d.classList.toggle('is-on',k===i)});
			}
			var t=setInterval(function(){go(i+1)},6500);
			root.addEventListener('mouseenter',function(){clearInterval(t)});
			var nx=root.querySelector('.qs-hero__next'),pv=root.querySelector('.qs-hero__prev');
			if(nx)nx.addEventListener('click',function(e){e.preventDefault();go(i+1)});
			if(pv)pv.addEventListener('click',function(e){e.preventDefault();go(i-1)});
			dots.forEach(function(d){d.addEventListener('click',function(){go(+d.getAttribute('data-qs-dot'))})});
		}
		var hdr=document.getElementById('kapp-hdr');
		if(hdr){
			var onScroll=function(){hdr.classList.toggle('is-scrolled',window.scrollY>12)};
			window.addEventListener('scroll',onScroll,{passive:true});
			onScroll();
		}
		function mountEmbed(el){
			var url=el.getAttribute('data-qs-embed');
			if(!url||el.getAttribute('data-qs-ready'))return;
			el.setAttribute('data-qs-ready','1');
			var frame=document.createElement('iframe');
			frame.src=url;
			frame.title='Video';
			frame.loading='lazy';
			frame.setAttribute('allowfullscreen','true');
			frame.setAttribute('allowtransparency','true');
			frame.setAttribute('frameborder','0');
			frame.setAttribute('scrolling','no');
			var media=el.classList.contains('qs-reel')?el.querySelector('.qs-reel__media'):el;
			if(!media)media=el;
			media.innerHTML='';
			media.appendChild(frame);
		}
		document.addEventListener('click',function(e){
			var boot=e.target.closest('[data-qs-embed]');
			if(!boot)return;
			e.preventDefault();
			mountEmbed(boot);
		});
	})();
	</script>
	<?php
}
