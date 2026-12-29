<?php
/**
 * O que o tema muda no WooCommerce. Os templates do WooCommerce NAO sao
 * sobrescritos (atualizacao do WooCommerce nunca deixa template velho aqui);
 * o desenho e CSS, e o resto sao estes ganchos.
 *
 * Carrinho e checkout sao os CLASSICOS (shortcodes), como no Atacado: os campos
 * brasileiros, o frete da Central e os gateways do plugin contam com eles.
 *
 * @package Loja
 */

defined( 'ABSPATH' ) || exit;

// Sem barra lateral em nenhuma pagina da loja.
remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );

// Os wrappers padrao do WooCommerce saem: o `woocommerce.php` do tema ja abre o <main>.
remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );

/** O numero de itens do carrinho no cabecalho (HTML cacheado igual para todos; o numero chega por fragmento). */
function loja_carrinho_qtd() {
	$n = ( function_exists( 'WC' ) && WC()->cart ) ? WC()->cart->get_cart_contents_count() : 0;
	return '<span class="carrinho__qtd" data-qtd="' . (int) $n . '">' . (int) $n . '</span>';
}

add_filter( 'woocommerce_add_to_cart_fragments', 'loja_fragmento_carrinho' );
function loja_fragmento_carrinho( $fragmentos ) {
	$fragmentos['span.carrinho__qtd'] = loja_carrinho_qtd();
	return $fragmentos;
}

// Relacionados: 4 por linha, como a grade.
add_filter( 'woocommerce_output_related_products_args', 'loja_relacionados' );
function loja_relacionados( $args ) {
	$args['posts_per_page'] = 4;
	$args['columns']        = 4;
	return $args;
}
