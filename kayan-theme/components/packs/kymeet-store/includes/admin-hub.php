<?php
/**
 * KYMEET control-panel hub + hide leftover services/template admin chrome.
 */
defined( 'ABSPATH' ) || exit;

/**
 * Replace the narrow header/footer menu with a KYMEET hub.
 */
add_action( 'admin_menu', 'kymeet_admin_hub_menu', 9 );
function kymeet_admin_hub_menu() {
	remove_menu_page( 'kymeet-hf' );
	add_menu_page(
		'KYMEET',
		'KYMEET',
		'manage_options',
		'kymeet-hub',
		'kymeet_admin_hub_page',
		'dashicons-store',
		3
	);
	add_submenu_page( 'kymeet-hub', 'نظرة عامة', 'نظرة عامة', 'manage_options', 'kymeet-hub', 'kymeet_admin_hub_page' );
	add_submenu_page( 'kymeet-hub', 'الهيدر والفوتر', 'الهيدر والفوتر', 'manage_options', 'kymeet-hf', 'kymeet_hf_page' );
}

add_action( 'admin_menu', 'kymeet_app_content_menu_under_hub', 20 );
function kymeet_app_content_menu_under_hub() {
	if ( ! function_exists( 'kymeet_app_content_page' ) ) {
		return;
	}
	add_submenu_page(
		'kymeet-hub',
		'KYMEET — المحتوى',
		'المحتوى والنصوص',
		'manage_options',
		'kymeet-app-content',
		'kymeet_app_content_page'
	);
}

function kymeet_admin_hub_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$brand_url = admin_url( 'edit-tags.php?taxonomy=product_brand&post_type=product' );
	$cat_url   = admin_url( 'edit-tags.php?taxonomy=product_cat&post_type=product' );
	$prod_url  = admin_url( 'edit.php?post_type=product' );
	$hf_url    = admin_url( 'admin.php?page=kymeet-hf' );
	$content   = admin_url( 'admin.php?page=kymeet-app-content' );
	$pixel     = admin_url( 'customize.php?autofocus[section]=kymeet_meta_pixel' );
	$custom    = admin_url( 'customize.php?autofocus[section]=kymeet_app_content' );
	echo '<div class="wrap" dir="rtl"><h1>KYMEET — لوحة التحكم</h1>';
	echo '<p>كل ما يظهر للزائر يُعدَّل من هنا أو من روابط WooCommerce أدناه. اترك الحقول الفارغة لتستخدم القيم الافتراضية.</p>';
	echo '<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:14px;margin-top:18px">';
	$cards = array(
		array( $hf_url, 'الهيدر والفوتر', 'شعار، روابط القائمة، نصوص الفوتر والسلة' ),
		array( $content, 'المحتوى والنصوص', 'شريط الإعلان، قصة العلامة، تعريف الفوتر…' ),
		array( $custom, 'التخصيص المباشر', 'نفس حقول المحتوى من المظهر ← تخصيص' ),
		array( $prod_url, 'المنتجات', 'الأسعار، الصور، المخزون، العروض' ),
		array( $brand_url, 'البراندات', 'اسم البراند، الوصف القصير، صورة الشعار' ),
		array( $cat_url, 'التصنيفات', 'اسم التصنيف، الوصف، صورة الهيرو' ),
		array( $pixel, 'Meta Pixel', 'معرّف البكسل وأحداث التحويل' ),
	);
	foreach ( $cards as $c ) {
		echo '<a href="' . esc_url( $c[0] ) . '" style="display:block;padding:16px;border:1px solid #dcdcde;border-radius:12px;background:#fff;text-decoration:none;color:#1d2327;box-shadow:0 1px 2px rgba(0,0,0,.04)">';
		echo '<strong style="display:block;font-size:15px;margin-bottom:6px">' . esc_html( $c[1] ) . '</strong>';
		echo '<span style="color:#646970;font-size:13px;line-height:1.45">' . esc_html( $c[2] ) . '</span></a>';
	}
	echo '</div>';
	echo '<hr style="margin:28px 0 16px"><h2>صفحات البراند والتصنيف</h2>';
	echo '<p>صفحة كل براند: <code>/brand/slug/</code> — عدّل الاسم والوصف من <strong>المنتجات ← العلامات التجارية</strong>، والصورة من حقل «صورة العلامة». صفحة التصنيف من <strong>تصنيفات المنتج</strong> (الاسم + الوصف + الصورة المصغّرة).</p>';
	echo '</div>';
}

/**
 * Hide leftover services / legacy perfume CPT menus when WooCommerce powers the store.
 */
add_action( 'admin_menu', 'kymeet_hide_legacy_admin_menus', 999 );
function kymeet_hide_legacy_admin_menus() {
	if ( ! function_exists( 'kymeet_wc_active' ) || ! kymeet_wc_active() ) {
		return;
	}
	remove_menu_page( 'edit.php?post_type=perfumes' );
	remove_submenu_page( 'edit.php?post_type=product', 'edit-tags.php?taxonomy=perfume_brand&post_type=product' );
	remove_submenu_page( 'edit.php?post_type=product', 'edit-tags.php?taxonomy=perfume_category&post_type=product' );
	// Common leftover services template menus from the kayan base theme.
	$slugs = array( 'edit.php?post_type=services', 'services', 'edit-tags.php?taxonomy=services', 'YTS-forms_setting', 'theme-forms' );
	foreach ( $slugs as $slug ) {
		remove_menu_page( $slug );
	}
	global $menu, $submenu;
	if ( is_array( $menu ) ) {
		foreach ( $menu as $i => $item ) {
			$title = isset( $item[0] ) ? wp_strip_all_tags( (string) $item[0] ) : '';
			$slug  = isset( $item[2] ) ? (string) $item[2] : '';
			if ( false !== strpos( $title, 'الخدمات' ) || false !== stripos( $slug, 'services' ) || 'YTS' === $slug ) {
				// Keep WooCommerce / KYMEET; hide generic services dashboard.
				if ( 0 !== strpos( $slug, 'woocommerce' ) && 0 !== strpos( $slug, 'kymeet' ) && 'edit.php?post_type=product' !== $slug ) {
					unset( $menu[ $i ] );
				}
			}
		}
	}
	if ( isset( $submenu['YTS'] ) ) {
		unset( $submenu['YTS'] );
	}
	remove_menu_page( 'YTS' );
}

add_action( 'admin_init', 'kymeet_redirect_legacy_perfume_screens' );
function kymeet_redirect_legacy_perfume_screens() {
	if ( ! function_exists( 'kymeet_wc_active' ) || ! kymeet_wc_active() || ! is_admin() ) {
		return;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
	if ( 'kymeet-hf' === $page && ! isset( $_GET['updated'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		// Keep hf page reachable as submenu; no redirect.
	}
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( $screen && in_array( $screen->post_type, array( 'perfumes', 'services' ), true ) ) {
		wp_safe_redirect( admin_url( 'edit.php?post_type=product' ) );
		exit;
	}
	if ( $screen && in_array( $screen->taxonomy, array( 'perfume_brand', 'perfume_category', 'services' ), true ) ) {
		$tax = ( 'perfume_category' === $screen->taxonomy ) ? 'product_cat' : 'product_brand';
		wp_safe_redirect( admin_url( 'edit-tags.php?taxonomy=' . $tax . '&post_type=product' ) );
		exit;
	}
}
