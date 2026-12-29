<?php
/**
 * Paginas, posts do blog e listas. O blog do Meu Mundo Fit vem para ca na Fase 4.
 *
 * @package Loja
 */

defined( 'ABSPATH' ) || exit;
get_header();

if ( have_posts() ) {
	if ( ! is_singular() ) {
		echo '<h1 class="titulo-pagina">' . esc_html( wp_strip_all_tags( get_the_archive_title() ?: get_bloginfo( 'name' ) ) ) . '</h1>';
	}
	while ( have_posts() ) {
		the_post();
		if ( is_singular() ) {
			echo '<article class="texto">';
			the_title( '<h1 class="titulo-pagina">', '</h1>' );
			the_content();
			echo '</article>';
		} else {
			echo '<article class="item-lista">';
			the_title( '<h2><a href="' . esc_url( get_permalink() ) . '">', '</a></h2>' );
			the_excerpt();
			echo '</article>';
		}
	}
	the_posts_pagination();
} else {
	echo '<h1 class="titulo-pagina">Nada por aqui</h1><p>Use a busca acima ou veja os <a href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">produtos</a>.</p>';
}

get_footer();
