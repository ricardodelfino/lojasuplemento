# 04 - Fase 1: o catalogo espelhado, ensaiado na Loja (29/12/2026)

## Decisoes do Ricardo (29/12/2026)

- **Logo:** so o texto "Loja Suplemento" no cabecalho, ate ele mandar o definitivo. O SVG provisorio saiu do repo (commit anterior, se precisar).
- **Fase 1:** seguir.
- **Itens so do MMF:** a regata Dry Fit MHP e a camiseta Animal Freak entram no Atacado, so o tamanho com estoque, com vinculo no Bling. As capas de iPhone e a toalha ficam de fora.
- Commit e push no repo `lojasuplemento` livres, sem perguntar.

## As duas camisetas no Atacado

| produto | Atacado | variacao (SKU = codigo do Bling) | preco | vinculo no Bling |
|---|---|---|---|---|
| Camiseta Regata (Dry Fit) Masculina MHP | 105336 | 105338, G, `9386136359115` | R$ 39,39 (custo R$ 23,17 x 1,7) | 1041343716 |
| Camiseta Animal Freak (Preto e Dourado) Universal Nutrition | 105339 | 105342, G, `1100434635140` | R$ 114,75 (custo R$ 67,50 x 1,7) | 1041343721 |

Texto, fotos, peso e medidas vieram do MMF. Categoria Roupas, marca pela taxonomia, estoque 1 (o do Bling). As fotos foram para `uploads/2026/12/` do Atacado e viraram WebP. O produto do Bling e o mesmo do MMF (simples, com o vinculo do MMF `26874`/`28443` e agora o do Atacado).

## O codigo (repo `atacado`, branch local `loja-canal`, sem push)

| arquivo | onde roda | o que faz |
|---|---|---|
| `inc/infra/canal.php` | as duas | `as_canal()`, identidade da loja, modulos por canal |
| `inc/catalog/espelho-comum.php` | as duas | assinatura HMAC (o formato do price-sync), chamada por 127.0.0.1, metas que viajam |
| `inc/catalog/mestre.php` | Atacado | rotas `POST as/v1/catalogo` (`ids` ou `desde`+`pagina`, 40 por pagina), `/catalogo/ids`, `/catalogo/termos`; aviso a Loja dos ids salvos, 20 s depois do ultimo save |
| `inc/catalog/espelho.php` | Loja | rota `POST as/v1/espelho/avisar`, busca e grava por CRUD, conferencia diaria 04h30, fotos por `/midia/`, aviso no wp-admin |

Na Loja ficam fora `central-cadastro` e `central-giro` (peso e custo chegam pelo espelho: um escritor so por campo) e, enquanto a Loja esta fechada, o IndexNow.

**Viaja:** nome, descricao, resumo, status, visibilidade, SKU, GTIN, peso, medidas, ordem, categorias, marcas, atributos (menos `pa_validade-proxima`, que cada loja calcula), fotos (registro do anexo com o caminho e os recortes do Atacado), variacoes, `_as_cost_price`, `_as_validade`, `_as_size_group`.
**Nao viaja:** preco, estoque, avaliacoes, slug depois de criado (o slug novo pode vir da option `as_espelho_slugs`, para manter o endereco do MMF), historico de preco.
Produto que some do Atacado vira rascunho; variacao que some vira privada. Nada e apagado (o vinculo do Bling aponta para o id da Loja).

## Ensaio (29/12/2026)

Sem tocar no codigo do Atacado em producao: o `mestre.php` do ramo foi carregado so dentro de um `wp eval-file` no Atacado, que LEU 8 produtos (as 2 camisetas, 3 variaveis, 3 simples) e os termos para arquivo; a Loja gravou os arquivos.

| | |
|---|---|
| termos | 184 categorias, 149 marcas, 710 sabores, 206 ingredientes, 66 cores, 18 tamanhos, 15 formas, 12 objetivos, em 12,7 s |
| produtos | 8 criados; a segunda passada deu 8 "igual" (o hash pula o que nao mudou) |
| fotos | `https://lojasuplemento.com.br/midia/...webp` 200, `srcset` inteiro por `/midia/` |
| schema | `alternateName: Meu Mundo Fit` |
| rota de aviso | assinatura certa 202, errada 401 |
| catalogo inteiro | 127 paginas de 40 |

Achado: a Loja nasceu sem a tabela de pedidos do HPOS e a busca (ranking de mais vendidos) le `wp_wc_orders`, como no Atacado. HPOS ligado na Loja (`wp wc hpos enable`), igual ao Atacado.

Testes no ramo: `tests/canal-test.php`, `tests/espelho-test.php` (no CI e no `pre-push`), `pricing-test` 189/189, `check-architecture` ok.

## Para ligar (depende do push no Atacado, com ordem do Ricardo)

1. Push do ramo `loja-canal` (o deploy de plugins manda primeiro para a Loja, depois para o Atacado).
2. No `wp-config.php` do Atacado: `AS_ESPELHO_SEGREDO` (o mesmo da Loja, `LOJA_ESPELHO_SEGREDO` em `infra/production.env` deste repo) e `AS_ESPELHO_LOJA_URL`.
3. Na Loja: `wp eval 'echo as_espelho_conferir();'` faz a carga inicial (127 paginas, em acoes agendadas).
4. Editar um produto no Atacado e ver na Loja em menos de 1 minuto.

A Loja ja tem o `atacado-core` do ramo ativo, `AS_ESPELHO_SEGREDO` e `AS_ESPELHO_MESTRE_URL`.

## Ligado (29/12/2026, com ordem do Ricardo)

- Push do Atacado: `83db68c` (canal), `ee5edbf` (espelho), `5c08f79` (a chamada por 127.0.0.1 nao confere a cadeia do certificado: a origem so tem o Origin Certificate da Cloudflare e o primeiro ensaio deu cURL 60; a assinatura garante as pontas). O deploy de plugins mandou primeiro para a Loja e depois para o Atacado. Atacado conferido: home, carrinho, conta e a camiseta 200; schema `OnlineStore` "Atacado Suplemento" igual; `as_canal()` = atacado, tabela de revenda carregada.
- `AS_ESPELHO_SEGREDO` e `AS_ESPELHO_LOJA_URL` no `wp-config.php` do Atacado.
- Aviso de ponta a ponta: um save da camiseta 105336 no Atacado entrou na fila, o aviso saiu no tique seguinte do cron do Atacado e a Loja buscou o produto (igual, nada regravado). **Demora hoje: ate ~10 min**, porque as acoes agendadas das duas lojas rodam no cron de 5 em 5 minutos (a acao assincrona da Loja chama o proprio dominio pela Cloudflare, e a regra da obra barra o IP do servidor). Depois da abertura fica em segundos.
- Carga inicial: `as_espelho_conferir()`, 127 paginas de 40 produtos, ~20 s por pagina, tocada por um laco de `wp action-scheduler run` no servidor (log em `~/logs/carga-espelho.log`).

## Links sem `/loja/` (Ricardo, 29/12/2026)

"Agora que o nome e Loja Suplemento nao faz sentido manter o `/loja/` nos links": aplicado na Loja no mesmo dia.

| | antes (MMF) | Loja |
|---|---|---|
| produto | `/loja/<slug>/` | `/produto/<slug>/` |
| categoria | `/loja/categoria/...` | `/categoria/<pai>/<filha>/` |
| marca | `/marca/<slug>/` | `/marca/<slug>/` |
| atributo | `/loja/<atributo>/<termo>/` | `/<atributo>/<termo>/` (como o Atacado) |
| vitrine | `/loja/` | `/produtos/` |
| carrinho, checkout | `/loja/carrinho/`, `/loja/finalizar-compra/` | `/carrinho/`, `/finalizar-compra/` |
| conta, blog, paginas | `/minha-conta/`, raiz | iguais; categoria do blog em `/blog/<slug>/` (o `/categoria/` e dos produtos) |

O redirecionamento (um salto so, do dominio velho e do prefixo velho na mesma regra) e a conferencia das 16.957 URLs do Search Console estao na Fase 5 do plano. Na lista do Search Console: 15.035 URLs `/loja/<slug>/` (23.682 cliques), 500 `/loja/<atributo>/<termo>/`, 207 `/loja/categoria/`, 209 `/marca/`, e o blog na raiz.
