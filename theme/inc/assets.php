<?php
/**
 * CSS e JS do tema. Versao = data do arquivo: mudou, o navegador baixa de novo.
 *
 * Duas folhas: `tokens.css` (as cores e medidas, o unico lugar para trocar a
 * identidade) e `loja.css` (todo o resto). Um JS pequeno, com `defer`.
 *
 * @package Loja
 */

defined( 'ABSPATH' ) || exit;

function loja_ver( $rel ) {
	$f = LOJA_DIR . '/' . $rel;
	return file_exists( $f ) ? (string) filemtime( $f ) : '1';
}

add_action( 'wp_enqueue_scripts', 'loja_assets' );
function loja_assets() {
	wp_enqueue_style( 'loja-tokens', LOJA_URL . '/css/tokens.css', array(), loja_ver( 'css/tokens.css' ) );
	wp_enqueue_style( 'loja', LOJA_URL . '/css/loja.css', array( 'loja-tokens' ), loja_ver( 'css/loja.css' ) );
	wp_enqueue_script( 'loja', LOJA_URL . '/js/loja.js', array(), loja_ver( 'js/loja.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );

	// CSS de bloco do WordPress: nenhuma pagina da loja depende dele.
	wp_dequeue_style( 'wp-block-library' );
	wp_dequeue_style( 'global-styles' );
	wp_dequeue_style( 'classic-theme-styles' );
}
