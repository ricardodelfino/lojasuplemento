<?php
/**
 * Loja em construcao (29/12/2026): nenhum e-mail sai do site e nada e indexado.
 * Apagar este arquivo e AS_LOJA_FECHADA no wp-config.php na abertura (Fase 5).
 */
defined( 'ABSPATH' ) || exit;

if ( defined( 'AS_LOJA_FECHADA' ) && AS_LOJA_FECHADA ) {
	add_filter( 'pre_wp_mail', static function ( $null, $atts ) {
		error_log( '[loja-fechada] e-mail barrado: ' . ( is_array( $atts['to'] ) ? implode( ',', $atts['to'] ) : $atts['to'] ) . ' | ' . $atts['subject'] );
		return false;
	}, 1, 2 );
	add_filter( 'wp_robots', static function ( $robots ) {
		$robots['noindex'] = true;
		$robots['nofollow'] = true;
		return $robots;
	}, 99 );
	add_action( 'send_headers', static function () {
		header( 'X-Robots-Tag: noindex, nofollow', true );
	} );
}
