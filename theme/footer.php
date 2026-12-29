<?php
/**
 * Rodape: institucional, atendimento, pagamento e os dados da empresa.
 * Contatos, CNPJ e endereco vem do plugin (`loja_dados()`).
 *
 * @package Loja
 */

defined( 'ABSPATH' ) || exit;
$loja = loja_dados();
?>
</main>

<footer class="rodape">
	<div class="caixa rodape__colunas">
		<div>
			<h2 class="rodape__titulo">Institucional</h2>
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'rodape',
					'container'      => false,
					'depth'          => 1,
					'fallback_cb'    => false,
				)
			);
			?>
		</div>
		<div>
			<h2 class="rodape__titulo">Atendimento</h2>
			<ul>
				<?php if ( ! empty( $loja['whatsapp'] ) ) : ?>
					<li><a href="<?php echo esc_url( $loja['whatsapp'] ); ?>" rel="noopener" target="_blank">WhatsApp <?php echo esc_html( $loja['phone_display'] ?? '' ); ?></a></li>
				<?php endif; ?>
				<li><a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>">Meus pedidos</a></li>
			</ul>
		</div>
		<div>
			<h2 class="rodape__titulo">Pagamento</h2>
			<p><?php echo esc_html( loja_pagamento_texto() ); ?></p>
		</div>
	</div>
	<div class="rodape__empresa">
		<div class="caixa">
			<?php
			$partes = array_filter(
				array(
					$loja['legal_name'] ?? '',
					! empty( $loja['tax_id'] ) ? 'CNPJ ' . $loja['tax_id'] : '',
					trim( ( $loja['address_street'] ?? '' ) . ( ! empty( $loja['address_city'] ) ? ', ' . $loja['address_city'] . '/' . ( $loja['address_state'] ?? '' ) : '' ), ', ' ),
				)
			);
			echo esc_html( implode( ' · ', $partes ) );
			?>
		</div>
	</div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
