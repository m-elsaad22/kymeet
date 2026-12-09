<?php
/**
 * Brand / category landings (Qissa + vperfumes style).
 * Unifies /brand/{slug}/ onto WooCommerce product_brand and renders hero + description + products.
 */
defined( 'ABSPATH' ) || exit;

/**
 * Known brand logo URLs (media library) used as landing badges / fallbacks.
 */
function kymeet_brand_logo_map() {
	return array(
		'assaf'                   => 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/brand-assaf.webp',
		'afnan'                   => 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/brand-afnan.webp',
		'rayhaan'                 => 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/brand-rayhaan.webp',
		'ibraq'                   => 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/logo-ibrahim.webp',
		'riiffs-parfumes'         => 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/kymeet-logo-riiffs.webp',
		'al-nabeel'               => 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/brand-al-nabeel.webp',
		'deraah'                  => 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/kymeet-logo-deraah.webp',
		'oud-elite'               => 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/kymeet-logo-oudelite.webp',
		'almas-perfumes'          => 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/brand-almas-perfumes.webp',
		'abdul-samad-al-qurashi'  => 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/brand-asq.webp',
		'rasasi'                  => 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/logo-rasasi-gold.webp',
		'reef'                    => 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/brand-reef.webp',
		'gissah'                  => 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/brand-rayhaan.webp',
		'paris-corner'            => 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/brand-afnan.webp',
	);
}

function kymeet_term_landing_url( $taxonomy, $slug ) {
	$slug = sanitize_title( (string) $slug );
	if ( '' === $slug || ! taxonomy_exists( $taxonomy ) ) {
		return '';
	}
	$term = get_term_by( 'slug', $slug, $taxonomy );
	if ( ! $term || is_wp_error( $term ) ) {
		return '';
	}
	$link = get_term_link( $term );
	return ( ! is_wp_error( $link ) && $link ) ? $link : '';
}

function kymeet_brand_landing_url( $slug ) {
	$tax = function_exists( 'kymeet_store_brand_tax' ) ? kymeet_store_brand_tax() : 'product_brand';
	$url = kymeet_term_landing_url( $tax, $slug );
	if ( $url ) {
		return $url;
	}
	// Soft fallback while rewrites settle.
	return home_url( '/brand/' . sanitize_title( (string) $slug ) . '/' );
}

function kymeet_cat_landing_url( $slug ) {
	$url = kymeet_term_landing_url( 'product_cat', $slug );
	return $url ? $url : '';
}

/**
 * Free /brand/ for Woo product_brand; park legacy perfume_brand elsewhere.
 */
add_filter( 'register_taxonomy_args', 'kymeet_unify_brand_rewrite_args', 99, 2 );
function kymeet_unify_brand_rewrite_args( $args, $taxonomy ) {
	if ( ! is_array( $args ) ) {
		return $args;
	}
	$wc = function_exists( 'kymeet_wc_active' ) && kymeet_wc_active();
	if ( 'product_brand' === $taxonomy && $wc ) {
		$args['rewrite'] = array(
			'slug'         => 'brand',
			'with_front'   => false,
			'hierarchical' => false,
		);
	}
	if ( 'perfume_brand' === $taxonomy && $wc ) {
		$args['rewrite']            = array(
			'slug'       => 'legacy-brand',
			'with_front' => false,
		);
		$args['publicly_queryable'] = false;
	}
	return $args;
}

add_action( 'init', 'kymeet_flush_brand_rewrite_once', 99 );
function kymeet_flush_brand_rewrite_once() {
	if ( get_option( 'kymeet_brand_rewrite_v2' ) ) {
		return;
	}
	flush_rewrite_rules( false );
	update_option( 'kymeet_brand_rewrite_v2', '1', false );
}

/**
 * Seed brand logos + short Arabic descriptions onto product_brand terms.
 */
add_action( 'init', 'kymeet_seed_brand_landing_meta', 110 );
function kymeet_seed_brand_landing_meta() {
	if ( get_option( 'kymeet_brand_landing_meta_v1' ) || ! taxonomy_exists( 'product_brand' ) ) {
		return;
	}
	$map   = kymeet_brand_logo_map();
	$terms = get_terms(
		array(
			'taxonomy'   => 'product_brand',
			'hide_empty' => false,
			'number'     => 200,
		)
	);
	if ( is_wp_error( $terms ) || ! $terms ) {
		return;
	}
	$en = function_exists( 'kymeet_store_is_en' ) && kymeet_store_is_en();
	foreach ( $terms as $term ) {
		$img = get_term_meta( $term->term_id, 'kymeet_brand_image', true );
		if ( ( ! is_string( $img ) || '' === trim( $img ) ) && ! empty( $map[ $term->slug ] ) ) {
			update_term_meta( $term->term_id, 'kymeet_brand_image', esc_url_raw( $map[ $term->slug ] ) );
		}
		if ( empty( $term->description ) ) {
			$desc = sprintf(
				/* translators: %s brand name */
				$en ? 'Discover authentic %s fragrances at KYMEET — curated bottles with cash on delivery across Egypt.' : 'اكتشف تشكيلة %s الأصلية لدى KYMEET — عطور مختارة مع الدفع عند الاستلام لجميع المحافظات.',
				$term->name
			);
			wp_update_term(
				$term->term_id,
				'product_brand',
				array(
					'description' => $desc,
				)
			);
		}
	}
	// Category short descriptions when empty.
	if ( taxonomy_exists( 'product_cat' ) ) {
		$cats = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
				'number'     => 100,
			)
		);
		if ( ! is_wp_error( $cats ) ) {
			foreach ( $cats as $cat ) {
				if ( empty( $cat->description ) && 'uncategorized' !== $cat->slug ) {
					$desc = sprintf(
						$en ? 'Shop the %s collection — authentic pieces selected for everyday luxury.' : 'تسوّق مجموعة %s — قطع أصلية مختارة لأناقة يومية.',
						$cat->name
					);
					wp_update_term( $cat->term_id, 'product_cat', array( 'description' => $desc ) );
				}
			}
		}
	}
	update_option( 'kymeet_brand_landing_meta_v1', '1', false );
}

/**
 * Redirect legacy chip shop filters + perfume_brand URLs to real brand landings.
 */
add_action( 'template_redirect', 'kymeet_redirect_to_term_landings', 5 );
function kymeet_redirect_to_term_landings() {
	if ( is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return;
	}

	// Shop ?kymeet_chip=brand&kymeet_brand=slug → /brand/slug/
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( function_exists( 'is_shop' ) && is_shop() && isset( $_GET['kymeet_chip'] ) && 'brand' === sanitize_key( wp_unslash( $_GET['kymeet_chip'] ) ) ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$slug = isset( $_GET['kymeet_brand'] ) ? sanitize_title( wp_unslash( $_GET['kymeet_brand'] ) ) : '';
		if ( $slug ) {
			$url = kymeet_brand_landing_url( $slug );
			if ( $url ) {
				wp_safe_redirect( $url, 301 );
				exit;
			}
		}
	}

	// Legacy perfume_brand → matching product_brand.
	if ( is_tax( 'perfume_brand' ) && taxonomy_exists( 'product_brand' ) ) {
		$obj = get_queried_object();
		if ( $obj instanceof WP_Term && ! empty( $obj->slug ) ) {
			$url = kymeet_term_landing_url( 'product_brand', $obj->slug );
			if ( $url ) {
				wp_safe_redirect( $url, 301 );
				exit;
			}
		}
	}
}

function kymeet_term_hero_image( $term ) {
	if ( ! $term instanceof WP_Term ) {
		return '';
	}
	// Categories: Woo thumbnail first.
	if ( 'product_cat' === $term->taxonomy ) {
		$thumb_id = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
		if ( $thumb_id ) {
			$u = wp_get_attachment_image_url( $thumb_id, 'large' );
			if ( $u ) {
				return $u;
			}
		}
	}
	// Brands/cats: prefer a real product photo as the full-bleed hero.
	$posts = get_posts(
		array(
			'post_type'              => 'product',
			'post_status'            => 'publish',
			'posts_per_page'         => 1,
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_meta_cache' => true,
			'update_post_term_cache' => false,
			'tax_query'              => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'taxonomy' => $term->taxonomy,
					'field'    => 'term_id',
					'terms'    => array( $term->term_id ),
				),
			),
		)
	);
	if ( $posts ) {
		$u = get_the_post_thumbnail_url( (int) $posts[0], 'large' );
		if ( $u ) {
			return $u;
		}
	}
	$thumb_id = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
	if ( $thumb_id ) {
		$u = wp_get_attachment_image_url( $thumb_id, 'large' );
		if ( $u ) {
			return $u;
		}
	}
	$img = get_term_meta( $term->term_id, 'kymeet_brand_image', true );
	if ( is_string( $img ) && $img ) {
		return $img;
	}
	$map = kymeet_brand_logo_map();
	if ( ! empty( $map[ $term->slug ] ) ) {
		return $map[ $term->slug ];
	}
	return '';
}

function kymeet_term_short_description( $term ) {
	if ( ! $term instanceof WP_Term ) {
		return '';
	}
	$raw = term_description( $term->term_id, $term->taxonomy );
	$raw = wp_strip_all_tags( (string) $raw );
	$raw = trim( preg_replace( '/\s+/u', ' ', $raw ) );
	if ( $raw ) {
		return $raw;
	}
	$en = function_exists( 'kymeet_store_is_en' ) && kymeet_store_is_en();
	if ( 'product_brand' === $term->taxonomy ) {
		return sprintf(
			$en ? 'Authentic %s fragrances, curated at KYMEET.' : 'تشكيلة %s الأصلية — مختارة بعناية لدى KYMEET.',
			$term->name
		);
	}
	return sprintf(
		$en ? 'Explore the %s collection.' : 'استكشف مجموعة %s.',
		$term->name
	);
}

function kymeet_term_badge_image( $term ) {
	if ( ! $term instanceof WP_Term ) {
		return '';
	}
	$map = kymeet_brand_logo_map();
	if ( ! empty( $map[ $term->slug ] ) ) {
		return $map[ $term->slug ];
	}
	$img = get_term_meta( $term->term_id, 'kymeet_brand_image', true );
	if ( is_string( $img ) && trim( $img ) ) {
		return trim( $img );
	}
	$thumb_id = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
	if ( $thumb_id ) {
		$u = wp_get_attachment_image_url( $thumb_id, 'woocommerce_thumbnail' );
		if ( $u ) {
			return $u;
		}
	}
	return '';
}

function kymeet_render_term_landing_hero( $term ) {
	if ( ! $term instanceof WP_Term ) {
		return;
	}
	$en    = function_exists( 'kymeet_store_is_en' ) && kymeet_store_is_en();
	$is_brand = ( 'product_brand' === $term->taxonomy );
	$parent_label = $is_brand
		? ( $en ? 'Brands' : 'العلامات التجارية' )
		: ( $en ? 'Categories' : 'التصنيفات' );
	$parent_url = $is_brand
		? home_url( '/shop-by-brand/' )
		: home_url( '/shop-by-brand/' );
	$hero  = kymeet_term_hero_image( $term );
	$badge = $is_brand ? kymeet_term_badge_image( $term ) : '';
	if ( ! $badge ) {
		$badge = $hero;
	}
	$count = isset( $term->count ) ? (int) $term->count : 0;
	$desc  = kymeet_term_short_description( $term );
	$mod   = $is_brand ? 'kapp-land--brand' : 'kapp-land--cat';
	$label = $term->name;
	// Woo default parent category is often named "All products".
	if ( ! $is_brand && in_array( $term->slug, array( 'perfumes', 'uncategorized' ), true ) && ( 'جميع المنتجات' === $label || 'All products' === $label ) ) {
		$label = $en ? 'Perfumes' : 'عطور';
	}

	echo '<section class="kapp-land ' . esc_attr( $mod ) . '" aria-label="' . esc_attr( $label ) . '">';
	echo '<div class="kapp-land__stage">';
	if ( $hero ) {
		echo '<img class="kapp-land__bg skip-lazy" src="' . esc_url( $hero ) . '" alt="" decoding="async" data-no-lazy="1">';
	}
	echo '<span class="kapp-land__shade" aria-hidden="true"></span>';
	if ( $is_brand && $badge ) {
		echo '<div class="kapp-land__badge"><img class="skip-lazy" src="' . esc_url( $badge ) . '" alt="' . esc_attr( $label ) . '" decoding="async" data-no-lazy="1" width="120" height="120"></div>';
	} else {
		echo '<h1 class="kapp-land__overlay-title">' . esc_html( $label ) . '</h1>';
	}
	echo '</div>';
	if ( $is_brand ) {
		echo '<div class="kapp-land__bar"><h1 class="kapp-land__bar-title">' . esc_html( $label ) . '</h1></div>';
	}
	echo '</section>';

	echo '<section class="kapp-land-meta"><div class="wrap">';
	if ( ! $is_brand ) {
		echo '<h1 class="kapp-land-meta__title">' . esc_html( $label ) . '</h1>';
	}
	echo '<p class="kapp-land-meta__crumb">';
	echo '<a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html( $en ? 'Home' : 'الرئيسية' ) . '</a>';
	echo '<span aria-hidden="true"> › </span>';
	echo '<a href="' . esc_url( $parent_url ) . '">' . esc_html( $parent_label ) . '</a>';
	echo '<span aria-hidden="true"> › </span>';
	echo '<span>' . esc_html( $label ) . '</span>';
	echo '</p>';
	if ( $count > 0 ) {
		echo '<p class="kapp-land-meta__count">' . esc_html(
			sprintf(
				/* translators: 1: count 2: term name */
				$en ? '%1$d items in %2$s' : '%1$d عناصر في %2$s',
				$count,
				$label
			)
		) . '</p>';
	}
	if ( $desc ) {
		echo '<p class="kapp-land-meta__desc">' . esc_html( $desc ) . '</p>';
	}
	echo '</div></section>';
}

function kymeet_render_float_filter_bar() {
	$en = function_exists( 'kymeet_store_is_en' ) && kymeet_store_is_en();
	echo '<div class="kapp-float-bar" role="toolbar" aria-label="' . esc_attr( $en ? 'Filter and sort' : 'تصفية وترتيب' ) . '">';
	echo '<button type="button" class="kapp-float-bar__btn" data-kapp-float="filter"><i class="fas fa-filter" aria-hidden="true"></i><span>' . esc_html( $en ? 'Filter by' : 'تصفية حسب' ) . '</span></button>';
	echo '<span class="kapp-float-bar__sep" aria-hidden="true"></span>';
	echo '<button type="button" class="kapp-float-bar__btn" data-kapp-float="sort"><i class="fas fa-sliders" aria-hidden="true"></i><span>' . esc_html( $en ? 'Sort by' : 'ترتيب حسب' ) . '</span></button>';
	echo '</div>';
	?>
	<script>
	(function(){
		function panel(kind){
			var f=document.querySelector('.kx-filters');
			var o=document.querySelector('form.woocommerce-ordering');
			if(kind==='filter'&&f){
				f.classList.toggle('is-open');
				f.scrollIntoView({behavior:'smooth',block:'center'});
				return;
			}
			if(kind==='sort'&&o){
				o.classList.add('is-open');
				var s=o.querySelector('select');
				if(s){try{s.focus();s.click()}catch(e){}
				o.scrollIntoView({behavior:'smooth',block:'center'});
			}
		}
		document.addEventListener('click',function(e){
			var b=e.target.closest('[data-kapp-float]');
			if(!b)return;
			e.preventDefault();
			panel(b.getAttribute('data-kapp-float'));
		});
	})();
	</script>
	<?php
}

/**
 * Shop index: brands + categories directory (no generic “المتجر” framing).
 */
function kymeet_render_shop_directory() {
	$en = function_exists( 'kymeet_store_is_en' ) && kymeet_store_is_en();
	echo '<section class="kapp-dir"><div class="wrap">';
	echo '<header class="kapp-dir__head">';
	echo '<h1 class="kapp-dir__title">' . esc_html( $en ? 'Browse by brand & category' : 'تسوّق حسب البراند والتصنيف' ) . '</h1>';
	echo '<p class="kapp-dir__sub">' . esc_html( $en ? 'Pick a house or category — each page opens with its story, then the products.' : 'اختَر البراند أو التصنيف — كل صفحة تبدأ بصورته ووصف مختصر ثم المنتجات.' ) . '</p>';
	echo '</header>';

	if ( taxonomy_exists( 'product_brand' ) ) {
		$brands = get_terms(
			array(
				'taxonomy'   => 'product_brand',
				'hide_empty' => false,
				'number'     => 36,
				'orderby'    => 'name',
			)
		);
		if ( ! is_wp_error( $brands ) && $brands ) {
			usort(
				$brands,
				static function ( $a, $b ) {
					$ac = (int) $a->count;
					$bc = (int) $b->count;
					if ( $ac === $bc ) {
						return strcasecmp( $a->name, $b->name );
					}
					return ( $ac < $bc ) ? 1 : -1;
				}
			);
			echo '<h2 class="kapp-dir__h">' . esc_html( $en ? 'Brands' : 'البراندات' ) . '</h2>';
			echo '<div class="kapp-dir__grid kapp-dir__grid--brands">';
			$shown = 0;
			foreach ( $brands as $b ) {
				if ( $shown >= 18 ) {
					break;
				}
				$link = get_term_link( $b );
				if ( is_wp_error( $link ) ) {
					continue;
				}
				$img = kymeet_term_badge_image( $b );
				if ( ! $img ) {
					$img = kymeet_term_hero_image( $b );
				}
				echo '<a class="kapp-dir__card" href="' . esc_url( $link ) . '">';
				if ( $img ) {
					echo '<span class="kapp-dir__logo"><img class="skip-lazy" src="' . esc_url( $img ) . '" alt="" loading="lazy" decoding="async" data-no-lazy="1" width="72" height="72"></span>';
				}
				echo '<span class="kapp-dir__name">' . esc_html( $b->name ) . '</span>';
				echo '<small class="kapp-dir__n">' . esc_html( (string) (int) $b->count ) . '</small>';
				echo '</a>';
				$shown++;
			}
			echo '</div>';
		}
	}

	if ( taxonomy_exists( 'product_cat' ) ) {
		$cats = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => true,
				'parent'     => 0,
				'number'     => 16,
			)
		);
		if ( ! is_wp_error( $cats ) && $cats ) {
			echo '<h2 class="kapp-dir__h">' . esc_html( $en ? 'Categories' : 'التصنيفات' ) . '</h2>';
			echo '<div class="kapp-dir__grid kapp-dir__grid--cats">';
			foreach ( $cats as $c ) {
				if ( 'uncategorized' === $c->slug ) {
					continue;
				}
				$link = get_term_link( $c );
				if ( is_wp_error( $link ) ) {
					continue;
				}
				$img = kymeet_term_hero_image( $c );
				echo '<a class="kapp-dir__card kapp-dir__card--cat" href="' . esc_url( $link ) . '">';
				if ( $img ) {
					echo '<span class="kapp-dir__thumb"><img src="' . esc_url( $img ) . '" alt="" loading="lazy" width="160" height="100"></span>';
				}
				echo '<span class="kapp-dir__name">' . esc_html( $c->name ) . '</span>';
				echo '</a>';
			}
			echo '</div>';
		}
	}
	echo '</div></section>';
}
