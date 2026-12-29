<?php
/**
 * Toda pagina do WooCommerce que nao e conteudo de pagina (vitrine, categoria,
 * marca, produto). Carrinho, checkout e conta sao paginas com shortcode e
 * passam por `page.php`.
 *
 * @package Loja
 */

defined( 'ABSPATH' ) || exit;
get_header();
woocommerce_content();
get_footer();
