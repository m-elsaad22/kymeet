<?php 
/*
    Dev: YourColor Dev team;
    Function_Name: IsSpeed;
    Function_Role: Check IF User Agent IS Google Speed;
    Return: true (if the user agent is Google )/ false ;
    default : false ;
*/
function IsSpeed() {
	$user_agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? (string) $_SERVER['HTTP_USER_AGENT'] : '';
	if ( $user_agent === '' ) {
		return false;
	}
	return ( false !== strpos( $user_agent, 'Lighthouse' ) || false !== strpos( $user_agent, 'moto g' ) );
}