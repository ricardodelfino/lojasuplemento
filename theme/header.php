<?php
/**
 * Cabecalho: faixa de vantagens, marca, busca, conta, carrinho e o menu.
 *
 * @package Loja
 */

defined( 'ABSPATH' ) || exit;
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="pular" href="#conteudo">Pular para o conteúdo</a>

<div class="faixa">
	<div class="caixa faixa__itens">
		<?php foreach ( loja_vantagens() as $v ) : ?>
			<span><?php echo esc_html( $v ); ?></span>
		<?php endforeach; ?>
	</div>
</div>

<header class="topo">
	<div class="caixa topo__linha">
		<button class="topo__menu-botao" type="button" aria-controls="menu-principal" aria-expanded="false">
			<span class="icone icone--menu" aria-hidden="true"></span><span class="sr">Menu</span>
		</button>

		<?php loja_logo(); ?>

		<form class="busca" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
			<label class="sr" for="busca-campo">Buscar produtos</label>
			<input id="busca-campo" type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="O que você procura?" autocomplete="off">
			<input type="hidden" name="post_type" value="product">
			<button type="submit"><span class="icone icone--busca" aria-hidden="true"></span><span class="sr">Buscar</span></button>
		</form>

		<nav class="topo__atalhos" aria-label="Conta e carrinho">
			<a class="topo__conta" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>">
				<span class="icone icone--conta" aria-hidden="true"></span><span class="topo__rotulo">Minha conta</span>
			</a>
			<a class="topo__carrinho" href="<?php echo esc_url( wc_get_cart_url() ); ?>">
				<span class="icone icone--carrinho" aria-hidden="true"></span><span class="topo__rotulo">Carrinho</span>
				<?php echo loja_carrinho_qtd(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</a>
		</nav>
	</div>

	<nav id="menu-principal" class="menu-principal" aria-label="Categorias">
		<div class="caixa">
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'principal',
					'container'      => false,
					'depth'          => 2,
					'fallback_cb'    => 'loja_menu_padrao',
				)
			);
			?>
		</div>
	</nav>
</header>

<main id="conteudo" class="conteudo caixa">
