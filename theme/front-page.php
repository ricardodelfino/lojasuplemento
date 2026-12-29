<?php
/**
 * A home: os mais vendidos e as categorias. Sem banner por enquanto (nada que
 * pese no primeiro carregamento sem arte definida).
 *
 * @package Loja
 */

defined( 'ABSPATH' ) || exit;
get_header();
?>
<section class="home-chamada">
	<h1>Suplementos originais com envio para todo o Brasil</h1>
	<p>A antiga Meu Mundo Fit agora é Loja Suplemento: a mesma loja, desde 2014.</p>
</section>

<section class="home-bloco">
	<h2>Mais vendidos</h2>
	<?php echo do_shortcode( '[products limit="12" columns="4" orderby="popularity" visibility="visible"]' ); ?>
</section>

<section class="home-bloco">
	<h2>Categorias</h2>
	<?php echo do_shortcode( '[product_categories number="8" parent="0" columns="4" hide_empty="1" orderby="count" order="DESC"]' ); ?>
</section>
<?php
get_footer();
