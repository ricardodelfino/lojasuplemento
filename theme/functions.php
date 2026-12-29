<?php
/**
 * Tema da Loja Suplemento.
 *
 * Regra do projeto (a mesma do Atacado): o plugin `atacado-core` CALCULA, o tema
 * DESENHA. Todo numero de preco sai de `as_pricing_*()`; o tema nunca faz conta.
 *
 * Um arquivo por assunto em `inc/`. Mudou a cor? `css/tokens.css`. Mudou o logo?
 * `inc/marca.php`. Nada mais precisa ser tocado.
 *
 * @package Loja
 */

defined( 'ABSPATH' ) || exit;

define( 'LOJA_DIR', get_template_directory() );
define( 'LOJA_URL', get_template_directory_uri() );

require LOJA_DIR . '/inc/setup.php';
require LOJA_DIR . '/inc/assets.php';
require LOJA_DIR . '/inc/marca.php';
require LOJA_DIR . '/inc/preco.php';
require LOJA_DIR . '/inc/woocommerce.php';
