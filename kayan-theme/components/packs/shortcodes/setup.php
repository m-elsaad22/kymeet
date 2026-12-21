<?php
$kayan_sc_tree = ( isset( $GLOBALS['ThemeTree'] ) && $GLOBALS['ThemeTree'] instanceof ThemeTree )
	? $GLOBALS['ThemeTree']
	: new ThemeTree();
$kayan_sc_folder = str_replace( '/*', '', $kayan_sc_tree->folderpath );
$PathSaved       = $kayan_sc_folder . 'shortcodes/codes/*.*';
$packsDB         = glob( $PathSaved );
if ( ! is_array( $packsDB ) ) {
	$packsDB = array();
}
foreach ( $packsDB as $pack ) {
	require $pack;
}
