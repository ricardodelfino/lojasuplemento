# 01 - Migracao do Meu Mundo Fit da Cloudways para a Hostinger (03/10/2026)

Passo 1 de 2: so troca de servidor, mesmo dominio, mesmas versoes. O passo 2 e a loja nova em lojasuplemento.com.br.

## Inventario da origem (Cloudways, medido)

| | |
|---|---|
| Versoes | WordPress 6.2, WooCommerce 7.1.0, PHP 8.2.34, MariaDB 10.6, Storefront 4.2.0, 37 plugins ativos |
| Stack | Hybrid (Nginx + Apache). `.htaccess` so com regras do Breeze e o rewrite padrao do WP: nada a portar |
| Arquivos | 4,0 GB, 122.800 arquivos (3,8 GB em uploads) |
| Banco | 80 tabelas InnoDB, 947 MB. Maiores: `wp_usermeta` 334 MB, `wp_postmeta` 265 MB |
| Dados | 6.192 produtos, 6.658 variacoes, 61.359 usuarios, 107 mil saldos de pontos, 723 pedidos (542 na lixeira) |
| Pedidos por mes | jun 274, jul 374, ago 57, set 7 |
| E-mail | WP Mail SMTP, API do Brevo, remetente `sac@meumundofit.com.br` |
| Gateways | `interpix`, `interboleto`, `woo-pagarme-payments-credit_card` |
| TTFB (com cache frio / quente) | home 3,4 s / 0,07-0,14 s; /loja/ 2,0 s / 0,11-0,13 s |

## O que foi criado na Hostinger

- Site `meumundofit.com.br` no CloudPanel (`clpctl site:add:php`, modelo WordPress, PHP 8.2), usuario `meumundofit`, banco e usuario de banco `meumundofit` (privilegio so nesse banco).
- Decisao de nome: o usuario `lojasuplemento` fica reservado para a loja nova do passo 2; este site sera aposentado quando ela entrar.
- Pool `/etc/php/8.2/fpm/pool.d/meumundofit.com.br.conf`: `pm = dynamic`, 15 filhos, 4 de partida.
- Vhost (arquivo e modelo no SQLite do CloudPanel), marcado `# LOJA:`: negacoes de `wp-config.php`, `.log/.sql/.bak`, PHP em uploads, pastas de log/import do Woo; `real_ip_header CF-Connecting-IP` no bloco 443 e `X-Real-IP` no bloco 8080; cabecalhos `nosniff`/`SAMEORIGIN` no lugar do `global_settings`; `max_execution_time` 300.
- Cloudflare Origin Certificate proprio (`meumundofit.com.br` e `*.meumundofit.com.br`, ate 2041).
- Backup: `/root/backup-lojasuplemento.sh`, `/etc/cron.d/backup-lojasuplemento` (07:00 UTC), `gdrive:backup-lojasuplemento/`.
- Copias dos originais e chave/CSR do certificado: `/root/meumundofit-setup-bak/`.

## Copia de ensaio (medido)

- rsync de 4,0 GB em 63 s; dump em 27 s (68 MB compactado); import em 45 s.
- `wp-config.php`: so `DB_*` trocados e `DISABLE_WP_CRON` ligado. Salts mantidas. Copia do original em `private_html/wp-config.cloudways.bak`.
- Caminho absoluto no banco: 1.498 ocorrencias de `public_html` e os certificados do Inter em `private_html` reescritos com `wp search-replace`. Sobraram ~23 mil ocorrencias de um servidor ainda mais antigo (`680424.cloudwaysapps.com`), que ja estavam quebradas na origem: nao mexidas.
- Breeze desativado e ativado para recriar `advanced-cache.php` e `breeze-config/`.
- E-mail bloqueado pelo mu-plugin `ensaio-migracao.php`; sem crontab.
- Conferido direto no IP novo: home, /loja/, conta, login 200; carrinho vazio 301 (igual a origem); `wp-config.php` 403; www redireciona 301 para a raiz; `robots.txt` identico; title, canonical e meta robots da home identicos; 404 devolve 404.
- TTFB no novo com cache: 0,08-0,10 s em home e /loja/.
- De dentro do servidor: API do Brevo 200, loopback pela Cloudflare 200.
- Atacado: home, carrinho e conta 200 depois de cada mudanca.

## Diferencas conhecidas em relacao a origem

- `xmlrpc.php` devolve 403 (o modelo do CloudPanel nega). Na origem devolvia erro 520.
- O Breeze entrega a pagina em gzip mesmo a quem nao pede gzip. Pela Cloudflare nao aparece (ela sempre pede gzip).
- `/boletos-pdf/` continua na raiz web, como na origem (listagem negada, 403).

## Cutover (03/10/2026)

- Origem em manutencao (`.maintenance` com data fixa no futuro, `disabled_commands: [cron]` no `wp-cli.yml`, original em `private_html/wp-cli.yml.orig`) das 17:58 as 18:03 UTC.
- Copia final de uploads, `boletos-pdf` e `private_html`; dump e import finais; caminhos reescritos de novo; Breeze recriado; mu-plugin de ensaio apagado; crontab do usuario (`2-59/5`, `php8.2 /usr/bin/wp cron event run --due-now`).
- Contagens identicas nos dois lados: 32.907 posts, 61.359 usuarios, 676.003 postmeta, 2.501.987 usermeta, 723 pedidos, 107.095 saldos de pontos.
- Registros A de `@` e `www` trocados para `187.127.37.86` pela API as 18:02 UTC; so o novo respondendo a partir de 18:03:25.

## Incidente: PHP 7.4 na origem, 8.2 no destino

- O `php -v` do SSH da Cloudways mostrava 8.2, mas o site era servido em **PHP 7.4** (`.php_version` e pool `cjqwcxrtzv-74`). O destino foi criado em 8.2.
- Efeito: `wc-simulador-parcelas/includes/class-calculate-values.php` divide preco vazio (`''`) por inteiro. No 7.4 e aviso, no 8 e erro fatal. Cerca de 30% das paginas de produto (as que tem variacao sem preco) deram 500 das 18:02 as 19:24 UTC, 88 respostas 500 no total.
- Decisao do Ricardo: manter o PHP 8.2 e corrigir o plugin. Correcao: `(float)` nos argumentos das 4 funcoes de calculo (preco vazio volta a valer 0). Original em `private_html/patches-originais/`. Atualizar o plugin pelo wp-admin desfaz a correcao.
- Depois da correcao: 120 produtos, 12 categorias, 12 marcas, 12 posts e 5 paginas da amostra em 200; carrinho e checkout com os gateways; nenhum fatal novo no log.
- Licao: conferir a versao do PHP do site pelo pool/`.php_version`, nao pelo `php -v` do shell, e incluir paginas de produto no teste do ensaio.
- Avisos (nao fatais) que o PHP 8.2 gera no log: `wpai-woocommerce-add-on` (chave `grouped_product_children`), `wpseo-woocommerce` linha 402, `wp-all-import-pro`.

## Frete gratis pela tabela nao aplicava acima de R$ 299 (09/10/2026)

- Sintoma: a tabela de `wc-shipping-rules` (secao `wcsr_extra_days`, anexo 82730, coluna "Frete Gratis Start") nao dava frete gratis.
- Causa (medida, igual em PHP 7.4 e 8.2, entao nao veio da migracao): o plugin roda em `woocommerce_package_rates` na prioridade 1 e zera a taxa MAIS BARATA. Com carrinho a partir de R$ 299 o frete gratis nativo `free_shipping:41` (minimo 299) ja entra como a mais barata, o plugin "zera" ela, e depois o snippet `frete_gratis_marca_211` do tema (prioridade 10) remove essa taxa quando o carrinho nao tem R$ 300 da marca 211. Sobrava tudo pago. Entre o minimo da tabela e R$ 299 funcionava.
- Correcao: em `themes/storefront/inc/storefront-functions.php` linha 643, prioridade do snippet de 10 para 0 (marcado `// LOJA:`), para ele rodar antes da tabela. Original em `private_html/patches-originais/storefront-functions.php.orig`. Atualizar o tema Storefront desfaz.
- Conferido por simulacao de carrinho (WP-CLI): SP 190 pago, SP 238 e 333 gratis, DF 333 pago e 381 gratis, BA 429 pago e 476 gratis; marca 211 a partir de 300 continua com `free_shipping:41`.

## Aberto

- Pedido de teste real do Ricardo (Pix), com e-mail recebido.
- Apagar a chave temporaria `migracao_tmp` nos dois lados, testar restauracao do backup.
- 72 h depois: apagar o servidor da Cloudways, as variaveis `CLOUDWAYS_*` e o CNAME `_acme-challenge` da zona.
- A zona `lojasuplemento.com.br` esta com SSL em Flexible e regra de encaminhamento para `www.meumundofit.com.br`: tratar no passo 2.
