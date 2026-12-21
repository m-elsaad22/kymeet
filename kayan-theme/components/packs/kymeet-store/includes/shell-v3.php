<?php
/**
 * KYMEET app chrome — Qissa-style header, tab bar, search, favorites, footer.
 */
defined( 'ABSPATH' ) || exit;

function kymeet_app_shop_url() {
	if ( function_exists( 'kymeet_wc_active' ) && kymeet_wc_active() && function_exists( 'wc_get_page_permalink' ) ) {
		$url = wc_get_page_permalink( 'shop' );
		if ( $url ) {
			return $url;
		}
	}
	return home_url( '/shop/' );
}

function kymeet_app_account_url() {
	if ( function_exists( 'kymeet_wc_active' ) && kymeet_wc_active() && function_exists( 'wc_get_page_permalink' ) ) {
		$url = wc_get_page_permalink( 'myaccount' );
		if ( $url ) {
			return $url;
		}
	}
	return home_url( '/my-account/' );
}

function kymeet_app_en() {
	return function_exists( 'kymeet_store_is_en' ) && kymeet_store_is_en();
}

function kymeet_render_announce() {
	$en   = kymeet_app_en();
	$text = function_exists( 'kymeet_app_content_get' )
		? kymeet_app_content_get( 'announce_ar', 'announce_en' )
		: '';
	if ( '' === $text ) {
		$text = $en ? 'Authentic fragrances · Cash on delivery · Shipping across Egypt' : 'عطور أصلية · الدفع عند الاستلام · توصيل لجميع المحافظات';
	}
	echo '<div class="kapp-announce qs-top" id="kapp-announce" role="region" aria-label="' . esc_attr( $en ? 'Announcement' : 'إعلان' ) . '">';
	echo '<p>' . esc_html( $text ) . '</p>';
	echo '<button type="button" class="kapp-announce__x" data-kapp-announce-close aria-label="' . esc_attr( $en ? 'Dismiss' : 'إغلاق' ) . '"><i class="fas fa-xmark" aria-hidden="true"></i></button>';
	echo '</div>';
}


function kymeet_render_brands_bar() {
	$en   = function_exists( 'kymeet_app_en' ) ? kymeet_app_en() : false;
	$shop = function_exists( 'kymeet_app_shop_url' ) ? kymeet_app_shop_url() : home_url( '/shop/' );
	$items = array(
		array(
			'slug'  => 'abdul-samad-al-qurashi',
			'name'  => 'Abdul Samad Al Qurashi',
			'image' => 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/brand-asq.webp',
		),
		array(
			'slug'  => 'ibraq',
			'name'  => 'IBRAQ',
			'image' => 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/logo-ibrahim.webp',
		),
		array(
			'slug'  => 'rayhaan',
			'name'  => 'RAYHAAN',
			'image' => 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/brand-rayhaan.webp',
		),
		array(
			'slug'  => 'assaf',
			'name'  => 'ASSAF',
			'image' => 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/brand-assaf.webp',
		),
		array(
			'slug'  => 'afnan',
			'name'  => 'AFNAN',
			'image' => 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/brand-afnan.webp',
		),
		array(
			'slug'  => 'rasasi',
			'name'  => 'Rasasi',
			'image' => 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/logo-rasasi-gold.webp',
		),
		array(
			'slug'  => 'reef',
			'name'  => 'REEF',
			'image' => 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/brand-reef.webp',
		),
		array(
			'slug'  => 'riiffs-parfumes',
			'name'  => 'RIIFFS',
			'image' => 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/kymeet-logo-riiffs.webp',
		),
		array(
			'slug'  => 'deraah',
			'name'  => 'DERAAH',
			'image' => 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/kymeet-logo-deraah.webp',
		),
		array(
			'slug'  => 'al-nabeel',
			'name'  => 'AL NABEEL',
			'image' => 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/brand-al-nabeel.webp',
		),
	);
	echo '<section class="qs-brands-bar" aria-label="' . esc_attr( $en ? 'Brands' : 'الماركات' ) . '">';
	echo '<div class="qs-brands-bar__track">';
	$loop = array_merge( $items, $items );
	foreach ( $loop as $it ) {
		$url = function_exists( 'kymeet_brand_landing_url' )
			? kymeet_brand_landing_url( $it['slug'] )
			: add_query_arg(
				array(
					'kymeet_chip'  => 'brand',
					'kymeet_brand' => $it['slug'],
				),
				$shop
			);
		echo '<a class="qs-brands-bar__item" href="' . esc_url( $url ) . '">';
		echo '<img class="qs-brands-bar__img skip-lazy" src="' . esc_url( $it['image'] ) . '" alt="' . esc_attr( $it['name'] ) . '" loading="lazy" decoding="async" data-no-lazy="1" width="160" height="56">';
		echo '</a>';
	}
	echo '</div></section>';
}

function kymeet_render_app_header() {
	$en   = kymeet_app_en();
	$home = home_url( '/' );
	$shop = kymeet_app_shop_url();
	// Prefer the uploaded KYMEET mark + wordmark for a clean Qissa-like header.
	$logo_mark = 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/kymeet-logo-mark.webp';
	$logo_word = 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/kymeet-logo-word.webp';
	$logo      = function_exists( 'kymeet_store_logo_url' ) ? kymeet_store_logo_url() : '';
	if ( ! $logo ) {
		$logo = $logo_mark;
	}
	$name = get_bloginfo( 'name' );
	$alt  = $name ? $name : 'KYMEET';
	echo '<header class="kapp-hdr kapp-hdr--minimal" id="kapp-hdr">';
	echo '<div class="qs-hrow qs-hrow--branded">';
	echo '<a class="kapp-brand" href="' . esc_url( $home ) . '">';
	echo '<img class="kapp-brand__word skip-lazy" src="' . esc_url( $logo_word ) . '" alt="' . esc_attr( $alt ) . '" width="220" height="64" decoding="async" data-no-lazy="1" onerror="this.hidden=true;var t=this.nextElementSibling;if(t){t.hidden=false;}">';
	echo '<span class="kapp-brand__name" hidden>' . esc_html( $name ? $name : 'KYMEET' ) . '</span>';
	echo '</a>';
	echo '</div>';
	echo '</header>';
	kymeet_render_search_panel();
	kymeet_render_wish_panel();
	kymeet_render_menu_panel();
	kymeet_render_notify_panel();
	?>
	<script>
	(function(){
		function wishCount(){
			var n=0;
			try{n=(JSON.parse(localStorage.getItem('kymeet_wish_v1')||'[]')||[]).length}catch(e){}
			document.querySelectorAll('[data-qs-wishcount]').forEach(function(el){el.hidden=n<1;el.textContent=String(n)});
		}
		wishCount();
		document.addEventListener('click',function(e){if(e.target.closest('.prod-wish,.qs-card__wish,[data-kapp-open="wish"]'))setTimeout(wishCount,30)});
		function cartBadge(){
			document.querySelectorAll('#kappCartCount,[data-qs-cartcount]').forEach(function(el){
				var n=parseInt(el.textContent,10)||0;
				el.hidden=n<1;
			});
		}
		cartBadge();
		var cart=document.getElementById('kappCartCount');
		if(cart&&window.MutationObserver)new MutationObserver(cartBadge).observe(cart,{childList:true,characterData:true,subtree:true});
	})();
	</script>
	<?php
}

function kymeet_render_search_panel() {
	$en = kymeet_app_en();
	echo '<div class="kapp-sheet" id="kapp-search" hidden role="dialog" aria-modal="true" aria-labelledby="kapp-search-title">';
	echo '<div class="kapp-sheet__bar"><h2 id="kapp-search-title">' . esc_html( $en ? 'Search' : 'بحث' ) . '</h2>';
	echo '<button type="button" class="kapp-icon-btn" data-kapp-close aria-label="' . esc_attr( $en ? 'Close' : 'إغلاق' ) . '"><i class="fas fa-xmark"></i></button></div>';
	echo '<label class="kapp-search-field"><span class="screen-reader-text">' . esc_html( $en ? 'Search perfumes' : 'ابحث عن عطر' ) . '</span>';
	echo '<input type="search" id="kapp-q" autocomplete="off" placeholder="' . esc_attr( $en ? 'Search by name or brand…' : 'ابحث بالاسم أو العلامة…' ) . '"></label>';
	echo '<ul class="kapp-suggest" id="kapp-suggest" role="listbox"></ul>';
	echo '<div class="kapp-results" id="kapp-results"></div>';
	echo '</div>';
}

function kymeet_render_wish_panel() {
	$en = kymeet_app_en();
	echo '<div class="kapp-wish" id="kymeet-wish" hidden>';
	echo '<div class="wrap"><h1>' . esc_html( $en ? 'Favorites' : 'المفضلة' ) . '</h1>';
	echo '<p class="kapp-muted">' . esc_html( $en ? 'Saved on this device (localStorage).' : 'محفوظة على هذا الجهاز (localStorage).' ) . '</p>';
	echo '<div class="kapp-results" id="kapp-wish-grid"></div></div></div>';
}

function kymeet_shop_chip_url( $args ) {
	return add_query_arg( $args, kymeet_app_shop_url() );
}


function kymeet_render_menu_panel() {
	$en   = kymeet_app_en();
	$home = home_url( '/' );
	$shop = kymeet_app_shop_url();
	$acc  = kymeet_app_account_url();
	echo '<div class="kapp-sheet kapp-menu" id="kapp-menu" hidden role="dialog" aria-modal="true" aria-labelledby="kapp-menu-title">';
	echo '<div class="kapp-sheet__bar"><h2 id="kapp-menu-title">' . esc_html( $en ? 'Menu' : 'القائمة' ) . '</h2>';
	echo '<button type="button" class="kapp-icon-btn" data-kapp-close aria-label="' . esc_attr( $en ? 'Close' : 'إغلاق' ) . '"><i class="fas fa-xmark"></i></button></div>';
	echo '<nav class="kapp-menu__nav">';
	$links = array(
		array( $home, $en ? 'Home' : 'الرئيسية', 'fas fa-house' ),
		array( home_url( '/shop-by-brand/' ), $en ? 'Brands' : 'البراندات', 'fas fa-tags' ),
		array( function_exists( 'kymeet_cat_landing_url' ) && kymeet_cat_landing_url( 'perfumes' ) ? kymeet_cat_landing_url( 'perfumes' ) : $shop, $en ? 'Categories' : 'التصنيفات', 'fas fa-border-all' ),
		array( add_query_arg( 'kymeet_chip', 'feat', $shop ), $en ? 'Featured' : 'مختارات مميزة', 'fas fa-star' ),
		array( $acc, $en ? 'My account' : 'حسابي', 'fas fa-user' ),
	);
	foreach ( $links as $l ) {
		echo '<a href="' . esc_url( $l[0] ) . '"><i class="' . esc_attr( $l[2] ) . '" aria-hidden="true"></i><span>' . esc_html( $l[1] ) . '</span></a>';
	}
	echo '</nav></div>';
}

function kymeet_render_notify_panel() {
	$en = kymeet_app_en();
	echo '<div class="kapp-sheet kapp-notify" id="kapp-notify" hidden role="dialog" aria-modal="true" aria-labelledby="kapp-notify-title">';
	echo '<div class="kapp-sheet__bar"><h2 id="kapp-notify-title">' . esc_html( $en ? 'Notifications' : 'الإشعارات' ) . '</h2>';
	echo '<button type="button" class="kapp-icon-btn" data-kapp-close aria-label="' . esc_attr( $en ? 'Close' : 'إغلاق' ) . '"><i class="fas fa-xmark"></i></button></div>';
	echo '<ul class="kapp-notify__list">';
	$items = array(
		array( $en ? 'Cash on delivery available nationwide' : 'الدفع عند الاستلام متاح لجميع المحافظات', 'fas fa-truck' ),
		array( $en ? 'New arrivals from RAYHAAN & GISSAH' : 'وصول جديد من RAYHAAN و GISSAH', 'fas fa-star' ),
		array( $en ? 'Free shipping tips inside the cart' : 'نصائح الشحن المجاني داخل السلة', 'fas fa-gift' ),
	);
	foreach ( $items as $it ) {
		echo '<li><i class="' . esc_attr( $it[1] ) . '" aria-hidden="true"></i><span>' . esc_html( $it[0] ) . '</span></li>';
	}
	echo '</ul></div>';
}


function kymeet_render_shop_chips() {
	if ( ! function_exists( 'kymeet_store_active' ) || ! kymeet_store_active() ) {
		return '';
	}
	$en    = kymeet_app_en();
	$base  = remove_query_arg( array( 'kymeet_chip', 'kymeet_brand' ), kymeet_app_shop_url() );
	$cur   = isset( $_GET['kymeet_chip'] ) ? sanitize_key( wp_unslash( $_GET['kymeet_chip'] ) ) : 'all'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$brand = isset( $_GET['kymeet_brand'] ) ? sanitize_title( wp_unslash( $_GET['kymeet_brand'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( '' === $cur || 'all' === $cur ) {
		$cur = 'all';
	}
	$chips = array(
		array( 'all', $en ? 'All' : 'الكل', $base ),
		array( 'men', $en ? 'Men' : 'رجالي', add_query_arg( 'kymeet_chip', 'men', $base ) ),
		array( 'women', $en ? 'Women' : 'نسائي', add_query_arg( 'kymeet_chip', 'women', $base ) ),
		array( 'feat', $en ? 'Featured' : 'مميز', add_query_arg( 'kymeet_chip', 'feat', $base ) ),
	);
	$out = '<div class="kapp-chips" role="tablist" aria-label="' . esc_attr( $en ? 'Filters' : 'تصفية' ) . '">';
	foreach ( $chips as $c ) {
		$on = ( ! $brand && $cur === $c[0] ) ? ' on' : '';
		$out .= '<a class="kapp-chip' . $on . '" role="tab" href="' . esc_url( $c[2] ) . '">' . esc_html( $c[1] ) . '</a>';
	}
	$tax = function_exists( 'kymeet_store_brand_tax' ) ? kymeet_store_brand_tax() : 'product_brand';
	if ( taxonomy_exists( $tax ) ) {
		$terms = get_terms(
			array(
				'taxonomy'   => $tax,
				'hide_empty' => true,
				'number'     => 12,
			)
		);
		if ( ! is_wp_error( $terms ) ) {
			$on_tax = ( function_exists( 'is_tax' ) && is_tax( $tax ) ) ? get_queried_object() : null;
			foreach ( $terms as $term ) {
				$on  = ( $brand === $term->slug || ( $on_tax instanceof WP_Term && (int) $on_tax->term_id === (int) $term->term_id ) ) ? ' on' : '';
				$url = function_exists( 'kymeet_brand_landing_url' )
					? kymeet_brand_landing_url( $term->slug )
					: add_query_arg(
						array(
							'kymeet_chip'  => 'brand',
							'kymeet_brand' => $term->slug,
						),
						$base
					);
				$out .= '<a class="kapp-chip' . $on . '" role="tab" href="' . esc_url( $url ) . '">' . esc_html( $term->name ) . '</a>';
			}
		}
	}
	$out .= '</div>';
	return $out;
}

function kymeet_echo_shop_chips() {
	echo kymeet_render_shop_chips(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

add_action(
	'woocommerce_before_shop_loop',
	static function () {
		if ( function_exists( 'kymeet_store_active' ) && kymeet_store_active() ) {
			kymeet_echo_shop_chips();
		}
	},
	4
);

function kymeet_shop_chip_from_request() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( ! isset( $_GET['kymeet_chip'] ) ) {
		return '';
	}
	$chip = sanitize_key( wp_unslash( $_GET['kymeet_chip'] ) );
	return in_array( $chip, array( 'all', '' ), true ) ? '' : $chip;
}

function kymeet_apply_shop_chip_query( $query ) {
	if ( is_admin() || ! $query instanceof WP_Query ) {
		return;
	}
	$chip = kymeet_shop_chip_from_request();
	if ( '' === $chip ) {
		return;
	}
	if ( 'feat' === $chip && taxonomy_exists( 'product_visibility' ) ) {
		$tax_query   = (array) $query->get( 'tax_query' );
		$tax_query[] = array(
			'taxonomy' => 'product_visibility',
			'field'    => 'name',
			'terms'    => array( 'featured' ),
			'operator' => 'IN',
		);
		$query->set( 'tax_query', $tax_query );
	}
	if ( 'brand' === $chip && ! empty( $_GET['kymeet_brand'] ) && function_exists( 'kymeet_store_brand_tax' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$tax_query   = (array) $query->get( 'tax_query' );
		$tax_query[] = array(
			'taxonomy' => kymeet_store_brand_tax(),
			'field'    => 'slug',
			'terms'    => sanitize_title( wp_unslash( $_GET['kymeet_brand'] ) ),
		);
		$query->set( 'tax_query', $tax_query );
	}
	if ( ( 'men' === $chip || 'women' === $chip ) && function_exists( 'kymeet_audience_product_ids' ) ) {
		$ids = kymeet_audience_product_ids( $chip );
		$query->set( 'post__in', $ids ? $ids : array( 0 ) );
	}
}

add_action(
	'woocommerce_product_query',
	static function ( $query ) {
		if ( '' === kymeet_shop_chip_from_request() ) {
			$post_in = $query->get( 'post__in' );
			if ( is_array( $post_in ) && 1 === count( $post_in ) && 0 === (int) $post_in[0] ) {
				$query->set( 'post__in', array() );
			}
		}
	},
	5
);
add_action( 'woocommerce_product_query', 'kymeet_apply_shop_chip_query', 30 );

function kymeet_render_cart_chrome() {
	$en = kymeet_app_en();
	echo '<span id="cartCount" class="screen-reader-text" aria-hidden="true">0</span>';
	echo '<div class="cart-overlay" id="cartOverlay" onclick="closeCart()"></div>';
	echo '<aside class="cart-drawer" id="cartDrawer" aria-label="' . esc_attr( $en ? 'Cart' : 'السلة' ) . '">';
	echo '<div class="cart-head"><h3>' . esc_html( $en ? 'Your cart' : 'سلتك' ) . '</h3>';
	echo '<button type="button" onclick="closeCart()" aria-label="' . esc_attr( $en ? 'Close' : 'إغلاق' ) . '"><i class="fas fa-xmark"></i></button></div>';
	echo '<div class="cart-body" id="cartBody"><div class="cart-empty"><i class="fas fa-bag-shopping"></i><p>' . esc_html( $en ? 'Your cart is empty.' : 'سلتك فارغة.' ) . '</p></div></div>';
	echo '<div class="cart-foot"><div class="cart-total"><span>' . esc_html( $en ? 'Subtotal' : 'المجموع' ) . '</span><b id="cartTotal">0</b></div>';
	echo '<a href="#" class="btn btn-gold" onclick="checkout(event)">' . esc_html( $en ? 'Checkout' : 'إتمام الطلب' ) . ' <i class="fas fa-arrow-left"></i></a></div></aside>';
	echo '<div class="toast" id="toast" role="status" aria-live="polite"><i class="fas fa-check"></i><div><b id="toastTitle">' . esc_html( $en ? 'Added' : 'تمت الإضافة' ) . '</b><small id="toastMsg"></small></div></div>';
	$wa = preg_replace( '/\D+/', '', (string) get_option( 'whatsapp_number' ) );
	if ( $wa ) {
		echo '<a href="https://wa.me/' . esc_attr( $wa ) . '" class="fab cfg-wa" id="fab" target="_blank" rel="noopener noreferrer" aria-label="WhatsApp"><i class="fab fa-whatsapp"></i></a>';
	}
}

function kymeet_render_app_footer() {
	$en   = kymeet_app_en();
	$shop = kymeet_app_shop_url();
	$acc  = kymeet_app_account_url();
	$home = home_url( '/' );
	$wa   = preg_replace( '/\D+/', '', (string) get_option( 'whatsapp_number' ) );
	$phone_raw = (string) get_option( 'phonenumber' );
	$phone = preg_replace( '/\D+/', '', $phone_raw );
	if ( ! $phone && $wa ) {
		$phone = $wa;
	}
	$phone_display = $phone_raw ? $phone_raw : ( $phone ? ( '+' . $phone ) : '' );
	$ig = '';
	$tt = '';
	$social = get_option( 'social_footer_list' );
	if ( is_array( $social ) ) {
		foreach ( $social as $row ) {
			$type = isset( $row['type'] ) ? strtolower( (string) $row['type'] ) : '';
			$url  = isset( $row['url'] ) ? (string) $row['url'] : ( isset( $row['link'] ) ? (string) $row['link'] : '' );
			if ( ! $url ) {
				continue;
			}
			if ( ! $ig && false !== strpos( $type, 'insta' ) ) {
				$ig = $url;
			}
			if ( ! $tt && false !== strpos( $type, 'tik' ) ) {
				$tt = $url;
			}
		}
	}
	if ( ! $ig ) {
		$ig = (string) get_option( 'instagram_url' );
	}
	if ( ! $tt ) {
		$tt = (string) get_option( 'tiktok_url' );
	}
	$logo_word = 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/kymeet-logo-word.webp';
	$name = get_bloginfo( 'name' );
	$alt  = $name ? $name : 'KYMEET';

	$about_links = array(
		array( $home, $en ? 'About us' : 'من نحن' ),
		array( home_url( '/privacy-policy/' ), $en ? 'Privacy policy' : 'سياسة الخصوصية' ),
		array( home_url( '/shipping/' ), $en ? 'Shipping & delivery' : 'الشحن والتوصيل' ),
		array( home_url( '/returns/' ), $en ? 'Returns policy' : 'السياسات والاسترجاع' ),
		array( get_permalink( get_option( 'page_for_posts' ) ) ?: home_url( '/' ), $en ? 'Blog' : 'المدونة' ),
	);
	$support_links = array(
		array( $acc, $en ? 'Track order' : 'تتبع الطلب' ),
		array( home_url( '/faqs/' ), $en ? 'FAQ' : 'الأسئلة الشائعة' ),
		array( home_url( '/contact/' ), $en ? 'Contact us' : 'اتصل بنا' ),
	);

	echo '<footer class="qs-foot qs-foot--qissa">';
	echo '<div class="qs-foot__brand">';
	echo '<img class="qs-foot__logo skip-lazy" src="' . esc_url( $logo_word ) . '" alt="' . esc_attr( $alt ) . '" width="180" height="52" decoding="async" data-no-lazy="1">';
	$slogan = function_exists( 'kymeet_app_content_get' ) ? kymeet_app_content_get( 'footer_blurb_ar', 'footer_blurb_en' ) : '';
	if ( '' === $slogan ) {
		$slogan = $en ? 'A perfume for every moment' : 'لكل لحظة عطر يحكيها';
	}
	echo '<p class="qs-foot__slogan">' . esc_html( $slogan ) . '</p>';
	echo '</div>';

	$mail = (string) get_option( 'admin_email' );
	$addr = (string) get_option( 'company__adress' );
	if ( ! $addr ) {
		$addr = trim( (string) get_option( 'woocommerce_store_address' ) . ' ' . (string) get_option( 'woocommerce_store_address_2' ) );
	}

	echo '<div class="qs-foot__social">';
	if ( $tt ) {
		echo '<a class="qs-foot__soc" href="' . esc_url( $tt ) . '" target="_blank" rel="noopener noreferrer" aria-label="TikTok"><i class="fa-brands fa-tiktok" aria-hidden="true"></i></a>';
	}
	if ( $ig ) {
		echo '<a class="qs-foot__soc" href="' . esc_url( $ig ) . '" target="_blank" rel="noopener noreferrer" aria-label="Instagram"><i class="fa-brands fa-instagram" aria-hidden="true"></i></a>';
	}
	if ( ! $tt && ! $ig ) {
		echo '<a class="qs-foot__soc" href="' . esc_url( $home ) . '" aria-label="KYMEET"><i class="fa-brands fa-instagram" aria-hidden="true"></i></a>';
	}
	echo '</div>';

	echo '<div class="qs-foot__contact">';
	echo '<h5>' . esc_html( $en ? 'Contact us' : 'تواصل معنا' ) . '</h5>';
	echo '<div class="qs-foot__contact-icons">';
	if ( $wa ) {
		echo '<a href="https://wa.me/' . esc_attr( $wa ) . '" target="_blank" rel="noopener noreferrer" aria-label="WhatsApp"><i class="fa-brands fa-whatsapp" aria-hidden="true"></i></a>';
	}
	if ( $phone ) {
		echo '<a href="tel:' . esc_attr( $phone ) . '" aria-label="' . esc_attr( $en ? 'Call' : 'اتصال' ) . '"><i class="fas fa-phone" aria-hidden="true"></i></a>';
	}
	if ( $mail ) {
		echo '<a href="mailto:' . esc_attr( $mail ) . '" aria-label="Email"><i class="fas fa-envelope" aria-hidden="true"></i></a>';
	}
	if ( ! $wa && ! $phone && $addr ) {
		echo '<a href="' . esc_url( $home ) . '" aria-label="' . esc_attr( $en ? 'Store' : 'المتجر' ) . '"><i class="fas fa-location-dot" aria-hidden="true"></i></a>';
	}
	echo '</div>';
	if ( $phone_display ) {
		echo '<a class="qs-foot__phone" href="tel:' . esc_attr( $phone ? $phone : $phone_display ) . '">' . esc_html( $phone_display ) . '</a>';
	} elseif ( $wa ) {
		echo '<a class="qs-foot__phone" href="https://wa.me/' . esc_attr( $wa ) . '" target="_blank" rel="noopener noreferrer">+' . esc_html( $wa ) . '</a>';
	} elseif ( $mail ) {
		echo '<a class="qs-foot__phone" href="mailto:' . esc_attr( $mail ) . '">' . esc_html( $mail ) . '</a>';
	}
	if ( $addr ) {
		echo '<p class="qs-foot__addr">' . esc_html( $addr ) . '</p>';
	}
	echo '</div>';

	echo '<div class="qs-foot__acc">';
	echo '<details class="qs-foot__details" open>';
	echo '<summary><span>' . esc_html( $en ? 'About us' : 'معلومات عنا' ) . '</span><i class="fas fa-chevron-down" aria-hidden="true"></i></summary>';
	echo '<ul>';
	foreach ( $about_links as $l ) {
		echo '<li><a href="' . esc_url( $l[0] ) . '">' . esc_html( $l[1] ) . '</a></li>';
	}
	echo '</ul></details>';
	echo '<details class="qs-foot__details">';
	echo '<summary><span>' . esc_html( $en ? 'Customer service' : 'خدمة العملاء' ) . '</span><i class="fas fa-chevron-down" aria-hidden="true"></i></summary>';
	echo '<ul>';
	foreach ( $support_links as $l ) {
		echo '<li><a href="' . esc_url( $l[0] ) . '">' . esc_html( $l[1] ) . '</a></li>';
	}
	echo '</ul></details>';
	echo '</div>';

	$pay_logos = array(
		array( 'InstaPay', 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/pay-instapay-1.webp' ),
		array( 'Etisalat Cash', 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/pay-etisalat-cash.webp' ),
		array( 'Orange Cash', 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/pay-orange-cash.webp' ),
		array( 'Vodafone Cash', 'https://kymeet-perfumes.com/wp-content/uploads/2026/12/pay-vodafone-cash.webp' ),
	);
	echo '<div class="qs-foot__trust">';
	echo '<span>' . esc_html( $en ? 'Safe shopping' : 'تسوق آمن' ) . '</span>';
	echo '<div class="qs-foot__pay" aria-label="' . esc_attr( $en ? 'Payment methods' : 'طرق الدفع' ) . '">';
	foreach ( $pay_logos as $pay ) {
		echo '<span class="qs-foot__pay-logo"><img src="' . esc_url( $pay[1] ) . '" alt="' . esc_attr( $pay[0] ) . '" loading="lazy" decoding="async" width="88" height="36"></span>';
	}
	echo '</div></div>';

	echo '<div class="qs-foot__meta">';
	$dev_logo = get_template_directory_uri() . '/assets/branding/m-elsaad-dev.webp';
	$dev_ver  = file_exists( get_template_directory() . '/assets/branding/m-elsaad-dev.webp' ) ? (string) filemtime( get_template_directory() . '/assets/branding/m-elsaad-dev.webp' ) : '1';
	echo '<a class="qs-foot__dev" href="https://wa.me/201556644443" target="_blank" rel="noopener noreferrer" aria-label="' . esc_attr( $en ? 'Programming and Design M ElSaad' : 'برمجة وتصميم M ElSaad' ) . '">';
	echo '<img class="skip-lazy" src="' . esc_url( $dev_logo . '?v=' . $dev_ver ) . '" alt="' . esc_attr( $en ? 'Programming & Design M ElSaad' : 'برمجة وتصميم M ElSaad' ) . '" width="176" height="59" decoding="async" data-no-lazy="1" data-skip-lazy="1">';
	echo '</a>';
	echo '<p class="qs-foot__copy">© ' . esc_html( gmdate( 'Y' ) ) . ' ' . esc_html( $alt ) . '. ' . esc_html( $en ? 'All rights reserved.' : 'جميع الحقوق محفوظة.' ) . '</p>';
	echo '</div>';
	echo '</footer>';
}


function kymeet_store_appnav() {
	$en   = kymeet_app_en();
	$home = home_url( '/' );
	$fp   = is_front_page();
	$out  = '<nav class="appnav kapp-tabbar qs-appnav" aria-label="' . esc_attr( $en ? 'Main' : 'التنقل الرئيسي' ) . '">';
	$out .= '<a class="an-i" href="#kapp-menu" data-kapp-open="menu" aria-label="' . esc_attr( $en ? 'Menu' : 'القائمة' ) . '"><i class="fas fa-bars" aria-hidden="true"></i></a>';
	$out .= '<a class="an-i an-i--bell" href="#kapp-notify" data-kapp-open="notify" aria-label="' . esc_attr( $en ? 'Notifications' : 'الإشعارات' ) . '"><i class="fas fa-bell" aria-hidden="true"></i><b class="qs-badge-count qs-badge-count--on" data-qs-notifycount>3</b></a>';
	$out .= '<a class="an-i" href="#kapp-search" data-kapp-open="search" aria-label="' . esc_attr( $en ? 'Search' : 'بحث' ) . '"><i class="fas fa-magnifying-glass" aria-hidden="true"></i></a>';
	$out .= '<a class="an-i an-i--cart" href="#kymeet-cart" onclick="if(typeof openCart===\'function\'){openCart();}return false;" aria-label="' . esc_attr( $en ? 'Cart' : 'السلة' ) . '"><i class="fas fa-bag-shopping" aria-hidden="true"></i><b class="qs-badge-count" id="kappCartCount" data-qs-cartcount hidden>0</b></a>';
	$out .= '<a class="an-i" href="#kymeet-wish" data-kapp-open="wish" aria-label="' . esc_attr( $en ? 'Wishlist' : 'المفضلة' ) . '"><i class="far fa-heart" aria-hidden="true"></i></a>';
	$out .= '<a class="an-i an-i--home' . ( $fp ? ' on' : '' ) . '" href="' . esc_url( $home ) . '" aria-label="' . esc_attr( $en ? 'Home' : 'الرئيسية' ) . '"><i class="fas fa-house" aria-hidden="true"></i></a>';
	$out .= '</nav>';
	return $out;
}

