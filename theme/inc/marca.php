<?php
/**
 * A marca no cabecalho e no rodape.
 *
 * Etapa 1 (29/12/2026): so o texto "Loja Suplemento", ate o Ricardo mandar o
 * logo definitivo. Quando chegar: trocar `loja_logo()` por um <img> do arquivo
 * em `img/` e mais nada.
 *
 * Nome, contatos, CNPJ e endereco vem de `as_schema_store_config()` (plugin,
 * canal `loja`): o mesmo dado do schema, nunca escrito duas vezes.
 *
 * @package Loja
 */

defined( 'ABSPATH' ) || exit;

/** @return array a identidade da loja (vazia sem o plugin). */
function loja_dados() {
	return function_exists( 'as_schema_store_config' ) ? as_schema_store_config() : array( 'name' => get_bloginfo( 'name' ) );
}

function loja_logo() {
	$nome = loja_dados()['name'] ?? get_bloginfo( 'name' );
	printf(
		'<a class="logo" href="%s" rel="home"><span class="logo__texto">%s</span></a>',
		esc_url( home_url( '/' ) ),
		esc_html( $nome )
	);
}

/** "5%" com virgula decimal, do motor de precos (Atacado > Precos da Loja). */
function loja_pix_texto() {
	if ( ! function_exists( 'as_pricing_pix_percent' ) ) {
		return '';
	}
	return as_pricing_format_percent( as_pricing_pix_percent() ) . '%';
}

/** As tres vantagens da faixa do topo. Os numeros vem do plugin, nunca escritos aqui. */
function loja_vantagens() {
	$v = array( 'Envio para todo o Brasil' );
	if ( loja_pix_texto() ) {
		$v[] = loja_pix_texto() . ' off no Pix';
	}
	if ( function_exists( 'as_pricing_installments_total_max' ) ) {
		$v[] = 'Até ' . as_pricing_installments_total_max() . 'x no cartão';
	}
	return $v;
}

function loja_pagamento_texto() {
	$t = 'Pix';
	if ( loja_pix_texto() ) {
		$t .= ' com ' . loja_pix_texto() . ' de desconto';
	}
	if ( function_exists( 'as_pricing_installments_total_max' ) ) {
		$t .= ', cartão de crédito em até ' . as_pricing_installments_total_max() . 'x';
	}
	return $t . '.';
}
