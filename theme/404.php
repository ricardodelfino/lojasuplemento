<?php
/**
 * Pagina nao encontrada. Na Fase 5 os links antigos do Meu Mundo Fit sao
 * redirecionados antes de chegar aqui.
 *
 * @package Loja
 */

defined( 'ABSPATH' ) || exit;
get_header();
?>
<h1 class="titulo-pagina">Página não encontrada</h1>
<p>O endereço mudou ou não existe mais. Busque o produto acima ou veja todos os <a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">produtos</a>.</p>
<?php
get_footer();
