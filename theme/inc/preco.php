<?php
/**
 * O bloco de preco (card, pagina de produto e variacao).
 *
 * Manchete = `as_pricing_advertised_price()`: o preco do Pix, o MESMO numero que
 * vai para o schema e para o feed. Embaixo, o parcelamento no cartao
 * (`as_pricing_installments()`). Nada e calculado aqui.
 *
 * So a manchete leva a classe `woocommerce-Price-amount` (e o que leitor
 * automatico, Google e agente de compra procuram); as linhas derivadas saem em
 * texto (`loja_preco_derivado()`). Regra que veio do Atacado (secao 48 de la).
 *
 * @package Loja
 */

defined( 'ABSPATH' ) || exit;

/** "R$ 33,33" sem a classe canonica: parcela, preco no cartao. */
function loja_preco_derivado( $valor ) {
	return '<span class="preco__derivado">R$&nbsp;' . esc_html( number_format( (float) $valor, 2, ',', '.' ) ) . '</span>';
}

add_filter( 'woocommerce_get_price_html', 'loja_preco_html', 20, 2 );
function loja_preco_html( $html, $product ) {
	if ( ! function_exists( 'as_pricing_advertised_price' ) || ! $product instanceof WC_Product ) {
		return $html;
	}

	$a_partir = false;
	if ( $product->is_type( 'variable' ) ) {
		$preco    = $product->get_variation_price( 'min', true );
		$a_partir = $preco !== $product->get_variation_price( 'max', true );
	} else {
		$preco = $product->get_price();
	}
	if ( '' === $preco || null === $preco || ! is_numeric( $preco ) ) {
		return $html;
	}

	$pix     = as_pricing_advertised_price( (float) $preco );
	$cartao  = as_pricing_unit_price( (float) $preco );
	$parcela = as_pricing_installments( $cartao );

	$saida  = '<span class="preco">';
	$saida .= $a_partir ? '<span class="preco__apartir">a partir de</span> ' : '';
	$saida .= '<span class="preco__principal">' . wc_price( $pix ) . '</span> <span class="preco__rotulo">no Pix</span>';
	if ( $parcela['n'] > 1 ) {
		$saida .= '<span class="preco__parcelas">ou ' . (int) $parcela['n'] . 'x de ' . loja_preco_derivado( $parcela['value'] ) . ' sem juros</span>';
	} elseif ( $cartao > $pix ) {
		$saida .= '<span class="preco__parcelas">' . loja_preco_derivado( $cartao ) . ' no cartão</span>';
	}
	$saida .= '</span>';

	return $saida;
}
