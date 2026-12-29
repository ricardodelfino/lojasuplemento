# 06 - Pagamento, e-mail, preco, cache e backup (29/12/2026, noite)

## O que mudou

**Atacado:** o motor de precos sem escada na Loja (commit 975b5cc) foi para a `main` com ordem do Ricardo. O Atacado segue com as 10 faixas (conferido depois do deploy; home, carrinho e conta = 200).

**Pagamento (copiado do MMF, sem imprimir nada):**
- Inter (Pix e boleto): certificados em `private_html/chave-inter/` da Loja (600, dono `lojasuplemento`), configuracao do MMF com os caminhos novos. Token do Inter conferido (OAuth ok). `BANCO_INTER_DISABLE_WEBHOOKS` = true no wp-config: o webhook do Inter e um por conta e a Loja nao pode tomar o do MMF enquanto ele vende. A baixa do Pix na Loja e pela varredura do plugin ate a abertura.
- Pagar.me (cartao): configuracao e chaves do MMF (hub `331a69d1...`), parcela minima R$ 5, ate 10x, 3 sem juros, 3DS acima de R$ 150 como no MMF. O Hub reclama `webhookIncorrect` (os avisos do Pagar.me vao para o MMF): esperado ate reconectar o Hub no dominio novo na abertura. NUNCA clicar em "Desconectar" no Pagar.me da Loja (desligaria o do MMF).
- Motor de precos: total de parcelas 10 (igual ao Pagar.me; era 12).
- Os dois plugins ativos; gateways disponiveis: cartao do Pagar.me e Pix do Inter (boleto depende do carrinho).

**Cartao ainda nao fecha:** o Turnstile (`as_turnstile`) nao tem chave na Loja e, no dominio de producao, o `turnstile.php` recusa cartao sem chave. Falta criar um widget proprio da Loja na Cloudflare (pede OK do Ricardo: e chave nova).

**E-mail (Brevo do MMF):** dominio `lojasuplemento.com.br` adicionado e AUTENTICADO no Brevo (DKIM `brevo1/brevo2._domainkey`, `brevo-code` e `_dmarc` p=none na zona), remetente `pedidos@lojasuplemento.com.br` ("Loja Suplemento"). `AS_BREVO_API_KEY/FROM_EMAIL/FROM_NAME` no wp-config; remetente do WooCommerce igual. Enquanto `AS_LOJA_FECHADA`, o mu-plugin barra todo `wp_mail` antes do Brevo (prioridade 1).

**Preco:** novo modulo do `atacado-core`, so no canal loja: `inc/sync/preco-planilha-loja.php`. Le de hora em hora o CSV da planilha PriceMmf (a mesma que o WP All Import do MMF le; URL na option `as_loja_preco_planilha`) e entrega ao `as_price_sync_apply()`: mesma trava de queda, log, purga e feed do Atacado. Teste `tests/preco-planilha-loja-test.php`. Primeira carga: 2.020 linhas, **830 precos gravados**, 1.190 SKUs que o Atacado nao tem. Dos 837 itens com estoque no Atacado, 822 tem preco na planilha, 11 so no banco do MMF, 4 sem preco nenhum. Preco da Loja / preco do Atacado: mediana 1,049 (p10 1,034, p90 1,085). Implantado so na Loja (`DEPLOY_SO=loja`); o commit no Atacado espera a ordem do Ricardo.

**Cache:** Breeze 2.6.7 com as mesmas opcoes do Atacado (arquivo, exclui carrinho, finalizar-compra, minha-conta, feeds).

**Backup:** sistema `loja` no `/root/backup-restic.sh` (banco `lojasuplemento`, site e `private_html`, sem `wp-content/cache`), `DESTINOS_loja="gdrive r2"`, cron `/etc/cron.d/backup-loja` as 07:20 UTC (644), entra na soma do limite do R2. Primeiro backup rodado a mao: 79 MB em cada destino. Copias de antes em `/root/backup-restic.*.antes-loja-20261229`. O `backup-lojasuplemento` antigo e o do MMF (sistema `meumundofit`).

## Por que a loja ainda aparece vazia

Todo produto esta `outofstock`: o estoque e do Bling e ainda nao ha loja do Bling ligada a Loja. Com preco ja gravado, a vitrine aparece quando o estoque chegar.

## Decisao proposta ao Ricardo: loja NOVA no Bling

Recomendacao: criar uma integracao WooCommerce nova no Bling para lojasuplemento.com.br (nome sugerido "lojasuplemento.com.br"; o "Loja Suplemento" que ja existe no Bling, id 204678449, e a AMAZON) em vez de reaproveitar a do MMF:
- o estoque roda ja, e o ensaio de pedido ponta a ponta (Loja -> Bling -> Central) acontece antes da troca;
- o MMF continua vendendo com a loja dele ate o dia da troca; depois ela e desligada no Bling;
- o dia da troca fica menor (nada de reescrever vinculos naquele dia).

Na integracao: estoque do mesmo deposito do Atacado; NAO mandar preco nem cadastro do Bling para a loja (preco e da planilha, cadastro e do espelho). Os vinculos (codigo = id do produto/variacao da Loja pelo SKU) a Central cria, como o `ligar-atacado` faz no Atacado.

Para o Bling falar com a Loja fechada: regra de WAF com excecao para `/wp-json/wc/v3/` (so com chave da REST). Pede OK do Ricardo.

## A Central e a Loja

A Loja ainda nao fala com a Central (sem `AS_CENTRAL_TOKEN`), entao o checkout nao tem frete. NAO dar a ela o token do Atacado: o `LOJAS_TOKEN` e um so e a Central trataria a Loja como o Atacado (o `POST /v1/catalogo` da Loja sobrescreveria o catalogo do Atacado na Central; enviados e retiradas viriam com os pedidos do Atacado). Antes: a Central ganha um token por loja e o id da loja do Bling de cada uma.

## Aberto

- OK do Ricardo: push do modulo de preco no Atacado; widget do Turnstile da Loja; excecao de WAF para o Bling.
- Ricardo: criar a loja nova no Bling (precisa da chave da REST da Loja: ele gera em WooCommerce > Configuracoes > Avancado > REST API, ou autoriza eu gerar).
- Central: token por loja, vinculos da loja nova, frete e as rotinas (enviados, retiradas, catalogo) por loja.
- 15 itens com estoque no Atacado sem preco na planilha (11 tem preco no banco do MMF).
- Frete gratis do MMF como configuracao do canal (`margin-free`).
- Reconectar o Hub do Pagar.me e o webhook do Inter no dominio novo na abertura (Fase 5).
