<?php
/**
 * Homepage — Qissa / Emarati Scents layout (Kymeet brand + WooCommerce data).
 */
defined( 'ABSPATH' ) || exit;

function kymeet_home_query( $extra = array() ) {
	if ( ! function_exists( 'kymeet_wc_active' ) || ! kymeet_wc_active() ) {
		return array();
	}
	$q = new WP_Query(
		array_merge(
			array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'posts_per_page' => 12,
				'no_found_rows'  => true,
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
	return $rows;
}

function kymeet_home_money( $n ) {
	$n = (float) $n;
	return number_format( $n, 0, '.', ',' );
}

function kymeet_home_discount_pct( $row ) {
	if ( empty( $row['old'] ) || empty( $row['price'] ) || (float) $row['old'] <= (float) $row['price'] ) {
		return 0;
	}
	return (int) round( ( 1 - ( (float) $row['price'] / (float) $row['old'] ) ) * 100 );
}

function kymeet_home_img_tag( $row, $class = 'qs-card__img', $priority = false ) {
	$alt = isset( $row['name'] ) ? $row['name'] : '';
	$attr = array(
		'alt'     => $alt,
		'loading' => $priority ? 'eager' : 'lazy',
		'class'   => $class,
		'decoding'=> 'async',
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

function kymeet_home_card( $row, $extra_class = '' ) {
	$en      = function_exists( 'kymeet_app_en' ) && kymeet_app_en();
	$pid     = ! empty( $row['pid'] ) ? (int) $row['pid'] : 0;
	$wish_id = ! empty( $row['id'] ) ? (string) $row['id'] : ( $pid ? (string) $pid : '' );
	$url     = ! empty( $row['url'] ) ? $row['url'] : '#';
	$pct     = kymeet_home_discount_pct( $row );
	$label   = $en ? 'Add to favorites' : 'المفضلة';
	$add     = $en ? 'Add to cart' : 'أضف للسلة';

	$out  = '<article class="qs-card' . esc_attr( $extra_class ) . '"';
	if ( $wish_id ) {
		$out .= ' data-id="' . esc_attr( $wish_id ) . '" data-pid="' . esc_attr( (string) $pid ) . '"';
	}
	$out .= '>';
	$out .= '<div class="qs-card__media">';
	if ( $pct > 0 ) {
		$out .= '<span class="qs-badge qs-badge--sale">-' . esc_html( (string) $pct ) . '%</span>';
	} elseif ( ! empty( $row['tag'] ) ) {
		$out .= '<span class="qs-badge qs-badge--tag">' . esc_html( $row['tag'] ) . '</span>';
	}
	if ( $wish_id ) {
		$out .= '<button type="button" class="prod-wish qs-card__wish" data-id="' . esc_attr( $wish_id ) . '" aria-label="' . esc_attr( $label ) . '"><i class="far fa-heart" aria-hidden="true"></i></button>';
	}
	$out .= '<a class="qs-card__thumb" href="' . esc_url( $url ) . '">' . kymeet_home_img_tag( $row ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	if ( $wish_id && ! empty( $row['buy'] ) ) {
		$out .= '<button type="button" class="qs-card__atc" onclick="addToCart(\'' . esc_js( $wish_id ) . '\',event' . ( $pid ? ',' . $pid : '' ) . ')">' . esc_html( $add ) . '</button>';
	}
	$out .= '</div><div class="qs-card__body">';
	if ( ! empty( $row['brand'] ) ) {
		$out .= '<span class="qs-card__vendor">' . esc_html( $row['brand'] ) . '</span>';
	}
	$out .= '<a class="qs-card__name" href="' . esc_url( $url ) . '"><h3>' . esc_html( $row['name'] ) . '</h3></a>';
	$out .= '<div class="qs-card__price">';
	if ( isset( $row['price'] ) ) {
		$out .= '<b class="qs-card__now">' . esc_html( kymeet_home_money( $row['price'] ) ) . ' <small>ج.م</small></b>';
	}
	if ( ! empty( $row['old'] ) ) {
		$out .= '<s class="qs-card__old">' . esc_html( kymeet_home_money( $row['old'] ) ) . ' ج.م</s>';
	}
	$out .= '</div></div></article>';
	return $out;
}

function kymeet_home_rail( $id, $rows, $more_url = '' ) {
	$en = function_exists( 'kymeet_app_en' ) && kymeet_app_en();
	if ( ! $rows ) {
		echo '<p class="qs-muted">' . esc_html( $en ? 'No products yet.' : 'لا توجد منتجات بعد.' ) . '</p>';
		return;
	}
	echo '<div class="qs-rail">';
	echo '<button type="button" class="qs-rail__btn qs-rail__btn--prev" data-qs-rail="' . esc_attr( $id ) . '" data-dir="-1" aria-label="' . esc_attr( $en ? 'Previous' : 'السابق' ) . '"><i class="fas fa-chevron-right" aria-hidden="true"></i></button>';
	echo '<div class="qs-track" id="' . esc_attr( $id ) . '">';
	foreach ( $rows as $row ) {
		echo kymeet_home_card( $row ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
	if ( $more_url ) {
		echo '<a class="qs-card qs-card--more" href="' . esc_url( $more_url ) . '"><span>' . esc_html( $en ? 'View all' : 'عرض الكل' ) . '</span><i class="fas fa-arrow-left" aria-hidden="true"></i></a>';
	}
	echo '</div>';
	echo '<button type="button" class="qs-rail__btn qs-rail__btn--next" data-qs-rail="' . esc_attr( $id ) . '" data-dir="1" aria-label="' . esc_attr( $en ? 'Next' : 'التالي' ) . '"><i class="fas fa-chevron-left" aria-hidden="true"></i></button>';
	echo '</div>';
}

function kymeet_home_sec_head( $title, $link = '', $sub = '' ) {
	$en = function_exists( 'kymeet_app_en' ) && kymeet_app_en();
	echo '<div class="qs-sec__head"><div class="qs-sec__titles"><h2 class="qs-sec__title">' . esc_html( $title ) . '</h2>';
	if ( $sub ) {
		echo '<p class="qs-sec__sub">' . esc_html( $sub ) . '</p>';
	}
	echo '</div>';
	if ( $link ) {
		echo '<a class="qs-see-all" href="' . esc_url( $link ) . '">' . esc_html( $en ? 'View all' : 'عرض الكل' ) . ' <i class="fas fa-chevron-left" aria-hidden="true"></i></a>';
	}
	echo '</div>';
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

function kymeet_home_brand_meta() {
	return array(
		'gissah'       => array(
			'ar' => 'عطور عصرية جريئة بطابع فاخر.',
			'en' => 'Bold contemporary fragrances with a luxury finish.',
			'c1' => '#1a1a1a',
			'c2' => '#3d3428',
		),
		'ibraq'        => array(
			'ar' => 'فن عربي أصيل — مسك وعنبر وتركيبات عود غنية.',
			'en' => 'Authentic Arabic artistry — musk, amber, and rich oud.',
			'c1' => '#2c1810',
			'c2' => '#5c3a24',
		),
		'paris-corner' => array(
			'ar' => 'أناقة باريسية بعمق عربي.',
			'en' => 'Parisian elegance with Arabic depth.',
			'c1' => '#1f1630',
			'c2' => '#4a3560',
		),
		'rayhaan'      => array(
			'ar' => 'تركيبات زهرية منعشة وعود من قلب الخليج.',
			'en' => 'Fresh florals and oud from the heart of the Gulf.',
			'c1' => '#102018',
			'c2' => '#2a4a38',
		),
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

function kymeet_render_home_app() {
	$en   = function_exists( 'kymeet_app_en' ) && kymeet_app_en();
	$shop = function_exists( 'kymeet_app_shop_url' ) ? kymeet_app_shop_url() : home_url( '/shop/' );
	$get  = function_exists( 'kymeet_app_content_get' ) ? 'kymeet_app_content_get' : null;
	$kicker = $get ? call_user_func( $get, 'hero_kicker_ar', 'hero_kicker_en' ) : '';
	if ( '' === $kicker ) {
		$kicker = 'KYMEET';
	}
	$hero_line = $get ? call_user_func( $get, 'hero_line_ar', 'hero_line_en' ) : '';
	if ( '' === $hero_line ) {
		$hero_line = $en ? 'Original luxury fragrances with fast delivery across Egypt.' : 'عطور فاخرة أصلية — توصيل سريع داخل مصر.';
	}

	$latest   = kymeet_home_query( array( 'orderby' => 'date', 'order' => 'DESC', 'posts_per_page' => 10 ) );
	$featured = kymeet_home_featured_rows();
	if ( ! $featured ) {
		$featured = array_slice( $latest, 0, 8 );
	}
	$hero_pool = $featured ? $featured : $latest;
	$slides    = array_slice( $hero_pool, 0, 3 );
	if ( count( $slides ) < 1 && $latest ) {
		$slides = array_slice( $latest, 0, 1 );
	}

	$slide_copy = array(
		array(
			'title' => $en ? 'Luxury scents that speak for you' : 'عطور راقية تعبّر عن شخصيتك',
			'desc'  => $hero_line,
		),
		array(
			'title' => $en ? 'Just arrived' : 'وصل حديثًا',
			'desc'  => $en ? 'The newest bottles added to the store.' : 'آخر العطور المضافة إلى المتجر.',
		),
		array(
			'title' => $en ? 'Houses we carry' : 'من بيوت العطر',
			'desc'  => 'GISSAH · IBRAQ · PARIS CORNER · RAYHAAN',
		),
	);

	echo '<main class="qs-main kapp-main">';

	/* ── Hero slideshow (full-bleed, light cream stage — no dark text collisions) ── */
	echo '<section class="qs-hero" id="qs-hero" aria-label="' . esc_attr( $en ? 'Featured' : 'مميز' ) . '">';
	echo '<div class="qs-hero__stage">';
	if ( $slides ) {
		foreach ( $slides as $i => $row ) {
			$copy = $slide_copy[ $i ] ?? $slide_copy[0];
			echo '<div class="qs-hero__slide' . ( 0 === $i ? ' is-on' : '' ) . '">';
			echo '<div class="qs-hero__media">' . kymeet_home_img_tag( $row, 'qs-hero__img', 0 === $i ) . '</div>'; // phpcs:ignore
			echo '<div class="qs-hero__copy">';
			echo '<p class="qs-hero__kicker">' . esc_html( $kicker ) . '</p>';
			echo '<h1 class="qs-hero__title">' . esc_html( $copy['title'] ) . '</h1>';
			echo '<p class="qs-hero__desc">' . esc_html( $copy['desc'] ) . '</p>';
			echo '<div class="qs-hero__cta">';
			echo '<a class="qs-btn qs-btn--primary" href="' . esc_url( $shop ) . '">' . esc_html( $en ? 'Shop now' : 'تسوق الآن' ) . '</a>';
			if ( ! empty( $row['url'] ) ) {
				echo '<a class="qs-btn qs-btn--ghost" href="' . esc_url( $row['url'] ) . '">' . esc_html( $row['name'] ) . '</a>';
			}
			echo '</div></div></div>';
		}
		if ( count( $slides ) > 1 ) {
			echo '<button type="button" class="qs-hero__arrow qs-hero__prev" aria-label="' . esc_attr( $en ? 'Previous' : 'السابق' ) . '"><i class="fas fa-chevron-right"></i></button>';
			echo '<button type="button" class="qs-hero__arrow qs-hero__next" aria-label="' . esc_attr( $en ? 'Next' : 'التالي' ) . '"><i class="fas fa-chevron-left"></i></button>';
			echo '<div class="qs-hero__dots">';
			foreach ( $slides as $i => $row ) {
				echo '<button type="button" class="' . ( 0 === $i ? 'is-on' : '' ) . '" data-qs-dot="' . esc_attr( (string) $i ) . '" aria-label="' . esc_attr( $row['name'] ) . '"></button>';
			}
			echo '</div>';
		}
	} else {
		echo '<div class="qs-hero__slide is-on"><div class="qs-hero__copy qs-hero__copy--solo">';
		echo '<p class="qs-hero__kicker">' . esc_html( $kicker ) . '</p>';
		echo '<h1 class="qs-hero__title">' . esc_html( $slide_copy[0]['title'] ) . '</h1>';
		echo '<p class="qs-hero__desc">' . esc_html( $hero_line ) . '</p>';
		echo '<a class="qs-btn qs-btn--primary" href="' . esc_url( $shop ) . '">' . esc_html( $en ? 'Shop now' : 'تسوق الآن' ) . '</a>';
		echo '</div></div>';
	}
	echo '</div></section>';

	/* ── Category / quick circles ── */
	$circles = array(
		array( $en ? 'Bestsellers' : 'الأكثر مبيعًا', add_query_arg( 'orderby', 'popularity', $shop ), $featured[0]['image'] ?? '' ),
		array( $en ? 'New' : 'وصل حديثًا', add_query_arg( 'orderby', 'date', $shop ), $latest[0]['image'] ?? '' ),
		array( $en ? 'Featured' : 'مميز', add_query_arg( 'kymeet_chip', 'feat', $shop ), $featured[1]['image'] ?? ( $latest[1]['image'] ?? '' ) ),
		array( 'GISSAH', add_query_arg( array( 'kymeet_chip' => 'brand', 'kymeet_brand' => 'gissah' ), $shop ), '' ),
		array( 'IBRAQ', add_query_arg( array( 'kymeet_chip' => 'brand', 'kymeet_brand' => 'ibraq' ), $shop ), '' ),
		array( 'PARIS CORNER', add_query_arg( array( 'kymeet_chip' => 'brand', 'kymeet_brand' => 'paris-corner' ), $shop ), '' ),
		array( 'RAYHAAN', add_query_arg( array( 'kymeet_chip' => 'brand', 'kymeet_brand' => 'rayhaan' ), $shop ), '' ),
		array( $en ? 'All' : 'كل العطور', $shop, '' ),
	);
	$tax = function_exists( 'kymeet_store_brand_tax' ) ? kymeet_store_brand_tax() : 'product_brand';
	if ( taxonomy_exists( $tax ) ) {
		foreach ( array( 'gissah', 'ibraq', 'paris-corner', 'rayhaan' ) as $slug ) {
			$term = get_term_by( 'slug', $slug, $tax );
			if ( $term instanceof WP_Term ) {
				$thumb = kymeet_home_term_thumb( $term );
				foreach ( $circles as &$c ) {
					if ( 0 === strcasecmp( $c[0], $term->name ) || false !== stripos( $c[0], str_replace( '-', ' ', $slug ) ) ) {
						if ( $thumb ) {
							$c[2] = $thumb;
						}
					}
				}
				unset( $c );
			}
		}
	}
	echo '<section class="qs-cats section-padding">';
	echo '<div class="qs-cats__scroll">';
	foreach ( $circles as $c ) {
		echo '<a class="qs-cat" href="' . esc_url( $c[1] ) . '">';
		echo '<span class="qs-cat__ring">';
		if ( $c[2] ) {
			echo '<img src="' . esc_url( $c[2] ) . '" alt="" loading="lazy" width="90" height="90">';
		} else {
			echo '<i class="fas fa-spray-can-sparkles" aria-hidden="true"></i>';
		}
		echo '</span><span class="qs-cat__label">' . esc_html( $c[0] ) . '</span></a>';
	}
	echo '</div></section>';

	/* ── Brand strip (Emarati-style logos) ── */
	echo '<section class="qs-brands" aria-label="' . esc_attr( $en ? 'Brands' : 'العلامات' ) . '">';
	echo '<div class="qs-brands__track">';
	$brand_names = array( 'GISSAH', 'IBRAQ', 'PARIS CORNER', 'RAYHAAN' );
	foreach ( array_merge( $brand_names, $brand_names ) as $bn ) {
		$slug = sanitize_title( $bn );
		echo '<a class="qs-brands__item" href="' . esc_url( add_query_arg( array( 'kymeet_chip' => 'brand', 'kymeet_brand' => $slug ), $shop ) ) . '">' . esc_html( $bn ) . '</a>';
	}
	echo '</div></section>';

	/* ── Bestsellers rail ── */
	echo '<section class="qs-sec">';
	kymeet_home_sec_head( $en ? 'Bestsellers' : 'الأكثر مبيعًا', add_query_arg( 'kymeet_chip', 'feat', $shop ), $en ? 'Curated picks from the store.' : 'مختارات بعناية من المتجر.' );
	kymeet_home_rail( 'qs-rail-best', $featured, add_query_arg( 'kymeet_chip', 'feat', $shop ) );
	echo '</section>';

	/* ── New arrivals grid (Qissa product-grid density) ── */
	echo '<section class="qs-sec qs-sec--soft">';
	kymeet_home_sec_head( $en ? 'Just arrived' : 'وصل حديثًا', add_query_arg( 'orderby', 'date', $shop ) );
	echo '<div class="qs-grid">';
	foreach ( array_slice( $latest, 0, 8 ) as $row ) {
		echo kymeet_home_card( $row ); // phpcs:ignore
	}
	echo '</div></section>';

	/* ── Per-brand carousels (Emarati collection pattern) ── */
	$meta = kymeet_home_brand_meta();
	$order = array( 'gissah', 'ibraq', 'paris-corner', 'rayhaan' );
	foreach ( $order as $slug ) {
		$rows = kymeet_home_brand_rows( $slug );
		if ( ! $rows && taxonomy_exists( $tax ) ) {
			$term = get_term_by( 'slug', $slug, $tax );
			$label = $term instanceof WP_Term ? $term->name : strtoupper( str_replace( '-', ' ', $slug ) );
		} else {
			$label = strtoupper( str_replace( '-', ' ', $slug ) );
			if ( taxonomy_exists( $tax ) ) {
				$term = get_term_by( 'slug', $slug, $tax );
				if ( $term instanceof WP_Term ) {
					$label = $term->name;
				}
			}
		}
		$info = $meta[ $slug ] ?? array( 'ar' => '', 'en' => '', 'c1' => '#1a1a1a', 'c2' => '#333' );
		$desc = $en ? $info['en'] : $info['ar'];
		$link = add_query_arg( array( 'kymeet_chip' => 'brand', 'kymeet_brand' => $slug ), $shop );
		$count = count( $rows );
		echo '<section class="qs-brand" id="qs-brand-' . esc_attr( $slug ) . '" style="--qs-b1:' . esc_attr( $info['c1'] ) . ';--qs-b2:' . esc_attr( $info['c2'] ) . '">';
		echo '<div class="qs-brand__head"><div>';
		echo '<h2 class="qs-brand__title">' . esc_html( $label ) . '</h2>';
		if ( $desc ) {
			echo '<p class="qs-brand__desc">' . esc_html( $desc ) . '</p>';
		}
		if ( $count ) {
			echo '<span class="qs-brand__count">' . esc_html( $en ? ( $count . ' scents' ) : ( $count . ' عطور' ) ) . '</span>';
		}
		echo '</div><a class="qs-see-all qs-see-all--light" href="' . esc_url( $link ) . '">' . esc_html( $en ? 'View all' : 'عرض الكل' ) . '</a></div>';
		if ( $rows ) {
			kymeet_home_rail( 'qs-rail-' . $slug, $rows, $link );
		} else {
			echo '<p class="qs-muted qs-muted--on-dark">' . esc_html( $en ? 'Coming soon.' : 'قريبًا.' ) . '</p>';
		}
		echo '</section>';
	}

	/* ── Price bags ── */
	echo '<section class="qs-sec">';
	kymeet_home_sec_head( $en ? 'Shop by budget' : 'اختر ما يناسبك', $shop, $en ? 'Price ranges available in-store.' : 'شرائح أسعار العطور الموجودة في المتجر.' );
	$bags = array(
		array( '1,000', add_query_arg( array( 'min_price' => 0, 'max_price' => 1000 ), $shop ) ),
		array( '1,500', add_query_arg( array( 'min_price' => 1001, 'max_price' => 1500 ), $shop ) ),
		array( '2,000', add_query_arg( array( 'min_price' => 1501, 'max_price' => 2000 ), $shop ) ),
		array( '6,000', add_query_arg( array( 'min_price' => 2001, 'max_price' => 6000 ), $shop ) ),
	);
	echo '<div class="qs-bags">';
	foreach ( $bags as $b ) {
		echo '<a class="qs-bag" href="' . esc_url( $b[1] ) . '"><b>' . esc_html( $en ? ( 'Up to ' . $b[0] ) : ( 'حتى ' . $b[0] ) ) . '</b><small>ج.م</small></a>';
	}
	echo '</div></section>';

	/* ── USP strip (light, high contrast) ── */
	echo '<section class="qs-usp">';
	$usps = array(
		array( 'fa-truck', $en ? 'Delivery in Egypt' : 'توصيل داخل مصر', $en ? 'On every order' : 'على كل الطلبات' ),
		array( 'fa-hand-holding-dollar', $en ? 'Cash on delivery' : 'الدفع عند الاستلام', $en ? 'For all products' : 'لجميع المنتجات' ),
		array( 'fa-shield-halved', $en ? 'Authentic bottles' : 'عطور أصلية', $en ? 'Guaranteed houses' : 'من البيوت المعتمدة' ),
		array( 'fa-location-dot', $en ? 'Nasr City' : 'مدينة نصر', 'G2 · مكرم عبيد' ),
	);
	foreach ( $usps as $u ) {
		echo '<article class="qs-usp__item"><i class="fas ' . esc_attr( $u[0] ) . '" aria-hidden="true"></i><div><b>' . esc_html( $u[1] ) . '</b><span>' . esc_html( $u[2] ) . '</span></div></article>';
	}
	echo '</section>';

	echo '</main>';

	/* Hero + rail JS */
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
			if(nx)nx.addEventListener('click',function(){go(i+1)});
			if(pv)pv.addEventListener('click',function(){go(i-1)});
			dots.forEach(function(d){d.addEventListener('click',function(){go(+d.getAttribute('data-qs-dot'))})});
			var x0=null;
			root.addEventListener('touchstart',function(e){x0=e.touches[0].clientX},{passive:true});
			root.addEventListener('touchend',function(e){
				if(x0===null)return;
				var dx=e.changedTouches[0].clientX-x0;x0=null;
				if(Math.abs(dx)>40)go(i+(dx<0?1:-1));
			});
		}
		document.querySelectorAll('[data-qs-rail]').forEach(function(btn){
			btn.addEventListener('click',function(){
				var t=document.getElementById(btn.getAttribute('data-qs-rail'));
				if(!t)return;
				var dir=parseInt(btn.getAttribute('data-dir'),10)||1;
				t.scrollBy({left:dir*Math.round(t.clientWidth*0.82)*-1,behavior:'smooth'});
			});
		});
		var hdr=document.getElementById('kapp-hdr');
		if(hdr){
			var onScroll=function(){hdr.classList.toggle('is-scrolled',window.scrollY>24)};
			window.addEventListener('scroll',onScroll,{passive:true});
			onScroll();
		}
	})();
	</script>
	<?php
}
