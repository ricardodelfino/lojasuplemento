# 02 - Fase 0 da loja nova: o que foi medido (29/12/2026)

Plano: `_plan/plano-loja-nova.md`. Tudo so leitura, nos bancos do MMF e do Atacado.

## Produtos: o Atacado ja tem quase tudo

| | |
|---|---|
| Produtos publicados no MMF | 6.209 |
| Casam com o Atacado (SKU, depois `_gtin`, depois slug) | 5.060 (4 so pelo slug) |
| Com o MESMO slug nos dois | 4.677 |
| Sem par no Atacado | 1.149, so 6 com estoque (toalha, 2 camisetas, 3 capas de iPhone) |

O SKU do Atacado e o GTIN na maioria (o `_gtin` existe em 362). Conclusao: o espelho do Atacado cobre o catalogo do MMF; os 6 sem par sao acessorio e nao justificam cadastro antes.

## Avaliacoes

1.871 em 791 produtos; **1.346 (72%) em 467 produtos que casam**. As 525 restantes estao em produtos que o Atacado nao tem (fora de linha).

## Cores de hoje do MMF (Storefront, `theme_mods` e CSS adicional)

Cabecalho `#000000` com texto branco; destaque, titulos, links e botao `#00a1de` (o CSS adicional usa tambem `#00aeef` e `#0088c5`); texto `#232323`; barra do topo `#191919`. Logo atual: `logo-meu-mundo-fit-transparente-1.png` (anexo 52102).

## Regras de venda de hoje

- Desconto de 5% no Pix (`woocommerce-payment-discounts`, `interpix`).
- Cartao (Pagar.me) ate 12x, 3 sem juros, parcela minima R$ 5, juros 1% (simulador).
- Frete gratis por faixa de CEP (`frete-free-extra-days-032020.csv.txt`): R$ 199 em SP capital e interior (01000-000 a 19999-999), R$ 349 Sul, Sudeste e parte do Centro-Oeste, R$ 449 BA/MT, R$ 699 Nordeste e parte do Norte, R$ 949 o resto. Mais o `free_shipping:41` (minimo R$ 299) e a regra da marca 211 (Optimum, R$ 300). Na pratica (historico 01): SP 238 ja gratis.
- Brindes: `free-gifts-for-woocommerce`.

## Clientes

| cadastro | contas | com CEP | com pedido (log de pontos) |
|---|---|---|---|
| 2014-2022 | 48.652 | 43.926 | 31.327 |
| 2023-2025 | 7.119 | 2.983 | 2.252 |
| 2026 | 5.658 | 5.250 | 240 |

Junho de 2026 teve 4.475 cadastros (o normal e ~100 por mes), quase todos Gmail e com CEP: cara de importacao em lote, nao de robo. 38 contas `mailinator.com` em 2026 sao lixo.

## Servidor

- O nginx roda como `clp`, que le `/home/atacado/...` por ACL (os arquivos tem `+`): o alias de fotos da Loja para os uploads do Atacado funciona sem mudar permissao. Uploads do Atacado: 3,2 GB, pasta plana.
- Consulta com subconsulta correlacionada no banco do MMF travou 4 minutos (log de pontos sem indice em `user_id`): usar tabela temporaria com chave.

## Bling (decisao tecnica, proposta)

O estoque so chega a uma loja com vinculo no Bling, e o codigo do vinculo e o id do WooCommerce. Proposta: reaproveitar a loja do MMF no Bling, e a Central refazer os vinculos dela com os ids da Loja nova na abertura (ela ja cria e apaga vinculo pela API). O Bling continua o unico escritor de estoque nas duas lojas; o espelho nao escreve estoque. Isso substitui o "estoque pelo espelho" do plano: e o comportamento de hoje, e nao cria segundo escritor.

## Aberto

- Search Console e GA4 do meumundofit.com.br: falta dar acesso a `atacado-claude-medidor@atacado-cloud-analytics.iam.gserviceaccount.com`.
- De onde vieram os 4.475 cadastros de junho de 2026.

## Acrescentado em 29/12/2026, depois da liberacao

### Os 4.475 cadastros de junho de 2026 sao robo

Nao foi importacao nem o login automatico do Google (so 29 das 4.475 contas tem a marca do One Tap, `onetap_profilepicture_url`). Sao contas criadas pelo checkout, com endereco completo:

- 4.416 com cidade "Jaguariaíva" e 27 CEPs diferentes;
- so 23 CPFs diferentes para 4.448 contas;
- e-mail Gmail aleatorio (`gaqejo86@gmail.com`), nome comum em maiusculas (`CARLOS SANTOS`), login `nome.sobrenome-NNNN`;
- 9 pedidos ao todo (8 concluidos, 1 reembolsado), de clientes de verdade misturados no periodo.

Junho teve 4.475 cadastros e julho 542, contra 13 a 124 nos outros meses de 2026. E o padrao de teste de cartao (secao 131 do Atacado).

**Regra da migracao (Fase 4):** fica de fora a conta criada em 2026 cujo CPF aparece em mais de 3 contas, salvo se tiver pedido pago. Hoje sao 28 CPFs em 5.027 contas, 4.925 delas de 2026.

### URLs do MMF com impressao no Google (Search Console, 27/08/2025 a 27/12/2026)

16.957 paginas com impressao, 25.800 cliques, 8,77 milhoes de impressoes. 92% dos cliques sao de `/loja/...`. A home tem 1.157 cliques e o post `como-medir-gordura-corporal-usando-o-adipometro` tem 386. A busca mais clicada e "meu mundo fit" (659). A lista completa esta em `docs/dados/gsc-urls-mmf-2026-12.tsv` (url, cliques, impressoes) e vira a tabela de redirecionamento da Fase 5.

### A zona lojasuplemento.com.br antes da obra

- `@` e `www` com proxy apontavam para 192.0.2.1, que nao existe. Quem respondia era o Worker `ls-landing` (pagina "Grupo Loja Suplemento"), pelas rotas `lojasuplemento.com.br` e `www.lojasuplemento.com.br`. As rotas sem `/*` so pegam a HOME SEM query string. A copia original do Worker esta em `infra/cloudflare/ls-landing.original.js`.
- SSL Flexible. MX da ImprovMX (`amazon@lojasuplemento.com.br` vai para o Outlook). DKIM da freshemail, `sac` para o Freshdesk, verificacao do Facebook.
- Page rules: `pay.lojasuplemento.com.br/` para o PDV de bitcoin; `*.lojasuplemento.com.br/vaga` para um Google Forms.
