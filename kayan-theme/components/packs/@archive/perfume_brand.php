<?php
/**
 * Legacy perfume_brand archive — redirect to Woo product_brand landing when possible.
 */
$Styles = array();
$this->Part( 'header', array( 'Styles' => $Styles ) );
$kx_obj = get_queried_object();
if ( $kx_obj instanceof WP_Term && taxonomy_exists( 'product_brand' ) && function_exists( 'kymeet_term_landing_url' ) ) {
	$url = kymeet_term_landing_url( 'product_brand', $kx_obj->slug );
	if ( $url ) {
		wp_safe_redirect( $url, 301 );
		exit;
	}
}
if ( function_exists( 'kymeet_wc_render_archive' ) && function_exists( 'kymeet_wc_active' ) && kymeet_wc_active() ) {
	kymeet_wc_render_archive();
} else {
	kymeet_store_render_archive( ( $kx_obj && isset( $kx_obj->name ) ) ? $kx_obj->name : '', ( $kx_obj && isset( $kx_obj->description ) ) ? $kx_obj->description : '' );
}
$this->Part( 'footer', array( 'Styles' => $Styles ) );
