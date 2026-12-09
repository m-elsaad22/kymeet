<?php
$kayan_db_tree = ( isset( $GLOBALS['ThemeTree'] ) && $GLOBALS['ThemeTree'] instanceof ThemeTree )
	? $GLOBALS['ThemeTree']
	: new ThemeTree();
$kayan_db_folder = str_replace( '/*', '', $kayan_db_tree->folderpath );
$PathSaved       = $kayan_db_folder . 'Database/DB/*.*';
$packsDB         = glob( $PathSaved );
if ( ! is_array( $packsDB ) ) {
	$packsDB = array();
}
foreach ( $packsDB as $pack ) {
	require $pack;
}
