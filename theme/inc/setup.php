<?php
/**
 * Suportes do tema, menus e tamanhos de imagem.
 *
 * Os tamanhos sao os do Atacado (324 no card, 416 na pagina, 100 na miniatura):
 * as fotos vem de la, com os recortes ja gerados, e um tamanho diferente aqui
 * mandaria o navegador baixar o arquivo cheio.
 *
 * @package Loja
 */

defined( 'ABSPATH' ) || exit;

add_action( 'after_setup_theme', 'loja_setup' );
function loja_setup() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support(
		'woocommerce',
		array(
			'single_image_width'    => 416,
			'thumbnail_image_width' => 324,
			'product_grid'          => array(
				'default_columns' => 4,
				'default_rows'    => 4,
				'min_columns'     => 2,
				'max_columns'     => 5,
			),
		)
	);
	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );

	// Menus editaveis em Aparencia > Menus. Sem menu, o cabecalho mostra as
	// categorias de primeiro nivel (`loja_menu_padrao()`).
	register_nav_menus(
		array(
			'principal' => 'Cabeçalho',
			'rodape'    => 'Rodapé',
		)
	);
}

add_action( 'after_setup_theme', 'loja_content_width', 0 );
function loja_content_width() {
	$GLOBALS['content_width'] = 1200;
}

/** Sem menu montado: as categorias de produto de primeiro nivel que tem produto. */
function loja_menu_padrao() {
	$cats = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'parent'     => 0,
			'hide_empty' => true,
			'number'     => 8,
			'orderby'    => 'count',
			'order'      => 'DESC',
			'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
		)
	);
	if ( is_wp_error( $cats ) || ! $cats ) {
		return;
	}
	echo '<ul class="menu">';
	foreach ( $cats as $c ) {
		printf( '<li><a href="%s">%s</a></li>', esc_url( get_term_link( $c ) ), esc_html( $c->name ) );
	}
	echo '</ul>';
}
