# Plano: Meu Mundo Fit -> lojasuplemento.com.br, com cadastro de produto unico

## Contexto

O Meu Mundo Fit (MMF) roda WordPress 6.2, WooCommerce 7.1, Storefront, 37 plugins e PHP 8.2 (sem correcao de seguranca a partir de 31/12/2026), no mesmo VPS do Atacado. Hoje um produto novo e cadastrado quatro vezes (MMF, Bling, Atacado, Amazon, secao 113). O Ricardo quer:
- uma loja nova em lojasuplemento.com.br;
- o cadastro feito uma vez so (texto, fotos, categorias, atributos);
- boa performance e foco em venda, inclusive para busca por IA e agentes de compra;
- a marca em duas etapas: "Loja Suplemento" com "Meu Mundo Fit" embaixo, depois so lojasuplemento.com.br.

**Medido hoje (29/12/2026, banco do MMF, so leitura):**

| | |
|---|---|
| Produtos | 6.209 publicados (484 com estoque), 6.712 variacoes. O Atacado tem 5.054 |
| Clientes | 61.429 contas reais, criadas de 2014 em diante. O log de pontos mostra 49 mil pedidos antigos (os pedidos foram apagados do WordPress) |
| Pedidos pagos em 2026 | 9 a 29 por mes ate agosto, depois 2 a 6 por mes |
| Avaliacoes | 1.871 em 791 produtos (2014-2019) |
| Conteudo | 168 posts de blog, 32 paginas, redirects do Yoast Premium |
| URLs | produto `/loja/<slug>/`, categoria `/loja/categoria/...` (a Loja NAO repete: ver Fase 4) |
| Fitpoints | 16,8 milhoes de pontos em 92 mil contas. Os ganhos nos ultimos 12 meses somam so **132.665 pontos (R$ 1.327) em 5.714 contas** |

**Decisoes do Ricardo (29/12/2026):**
- O Atacado e o mestre do cadastro.
- Os fitpoints migram com validade de 1 ano a partir do ganho. O que ja tem mais de 1 ano e apagado, sem historico visivel ao cliente, e o e-mail da migracao nao fala de pontos.
- A Loja abre com a regra de preco de hoje do MMF: margem do Atacado x 1,15 + sobrepeso.

**Decisoes do Ricardo (29/12/2026, segunda rodada):**
- Construir tudo pronto no dominio novo e so trocar quando estiver ok. Os dominios sao distintos: o MMF fica no ar, intocado, ate a Fase 5.
- Repo proprio: `github.com/ricardodelfino/lojasuplemento` (ja existe; o local `c:\dev\lojasuplemento` ainda nao tem commit).
- O tema da Loja e PROPRIO e simplificado, de manutencao facil, parecido com o do Atacado. Cores de hoje do MMF (lidas dos `theme_mods` do Storefront), em tokens, para trocar depois.

**Onde mora cada codigo:**
- `lojasuplemento` (repo novo): tema da Loja (`theme/`, pequeno: tokens de cor, cabecalho, card, produto, carrinho e checkout classicos), configuracao do canal, infra e docs.
- `atacado` (repo de hoje): o `atacado-core` continua UM so, agora com canal, e e implantado nas duas lojas (o hook `pre-push` ganha o segundo destino). Uma copia do plugin no repo novo seria duplicacao.
- O lado mestre do espelho entra no Atacado.

**Construcao no dominio final, fechado:** enquanto nao abre, `lojasuplemento.com.br` responde so ao IP do Ricardo (regra de WAF na zona) e com `noindex`. Nada de arquivo `hosts`. Pagamentos em modo de teste ate o pedido real de validacao.

## Recomendacao de plataforma: continuar no WooCommerce

- Os 157 blocos de trabalho do `atacado-core` sao a vantagem da loja: motor de preco, Central, frete, Pix do Inter, antifraude e medicao. Trocar de plataforma joga isso fora.
- Segundo o post da WooCommerce de 19/11/2026, o protocolo de compra por agente do Google (UCP) entra em todas as lojas Woo a partir da versao 11.4 (lancada em 18/12/2026). O ACP (OpenAI e Stripe) esta em desenvolvimento junto com a Stripe.
- O Shopify tem mais coisa pronta para agentes, mas exigiria refazer o motor de preco e a ligacao com a Central e o Bling. A compra por agente com Pix no Brasil ainda esta comecando: nao compensa a troca.

## Arquitetura

**Dois WordPress separados, um codigo, um catalogo:**

    Atacado (wp-admin)  --- MESTRE: texto, fotos, categorias, atributos, variacoes, SKU/GTIN, estoque
          |  push por 127.0.0.1 (assinado com HMAC) + conferencia de madrugada
          v
    Loja Suplemento     --- ESPELHO. Proprio dela: preco, avaliacoes, slug, clientes, pedidos, Anilhas, blog
    Bling  <- pedidos das duas lojas; estoque continua indo so para o Atacado
    Central <- frete, SAC, enviados, rastreio e retiradas das duas lojas

- **Mesmo plugin e mesmo tema nas duas lojas**, com `AS_CANAL` (`atacado` | `loja`) no `wp-config.php`. Uma funcao `as_marca()` devolve nome, logo, cores, contatos e redes; ela substitui os 45 textos "Atacado Suplemento" escritos no codigo (9 arquivos no tema, 9 no plugin). Cada recurso e ligado por canal: escada de volume, pagina de revenda, papel de mestre ou de espelho.
- **Espelho, lado do Atacado** (`inc/catalog/mestre.php`): o save do produto, da variacao, do termo ou do estoque entra numa fila do Action Scheduler, que manda os IDs em lote para a Loja. Rota `GET /wp-json/as/v1/catalogo?desde=` para a carga inicial e a conferencia.
- **Espelho, lado da Loja** (`inc/catalog/espelho.php`): grava por CRUD, casando pela meta `_as_mestre_id` (termo e atributo pelo id do mestre). Nunca toca nos campos proprios da Loja. No wp-admin da Loja, o que vem do mestre fica so leitura ("edite no Atacado"). Produto apagado no mestre vira rascunho na Loja.
- **Fotos sem copia:** a Loja so cria o registro do anexo, com o mesmo caminho relativo do arquivo. O nginx da Loja serve a pasta de uploads do Atacado em modo so leitura por um caminho proprio (ex.: `/midia/`), no dominio da Loja. Os uploads proprios da Loja (blog, banner) ficam no caminho normal.
- **Estoque:** o unico escritor de estoque na Loja e o espelho, que repete o estoque do Atacado em segundos. O Bling nao escreve estoque na Loja: assim nao ha dois escritores no mesmo campo (regra da secao 14).
- **Preco da Loja:** a planilha manda a coluna do MMF para o `price-sync` da Loja, o mesmo codigo do Atacado (`inc/sync/price-sync.php`). A regra muda depois na `/precos` da Central.
- **Performance:** a Loja tem todos os dados no proprio banco e o mesmo cache (Breeze) e tema do Atacado. Nada e lido do mestre durante a visita.

## Liberacoes que vou pedir (cada uma na hora em que for usada)

1. Servidor como `root`: criar o site, o usuario `lojasuplemento`, o banco e o pool (PHP 8.4), editar o vhost (`nginx -t` e `reload`). Opcional: PHP do MMF para 8.2.37.
2. Cloudflare, zona `lojasuplemento.com.br`: tirar o encaminhamento para o MMF, SSL Full (strict), Origin Certificate, registro A com proxy, regra de WAF "so o IP do Ricardo" durante a obra.
3. Ler do banco do MMF, sem imprimir, as credenciais do Inter, do Pagar.me e do Brevo, e grava-las na Loja. Copiar os certificados do Inter entre os `private_html`.
4. Commit e push no repo `lojasuplemento` (livre enquanto a Loja esta fechada?) e, no repo `atacado`, cada push do canal e do mestre (push la e producao).
5. Search Console e GA4 do meumundofit.com.br: acrescentar a conta de servico do Atacado como usuario.
6. Na abertura (Fase 5): integracao da loja no Bling, redirect do dominio velho, e-mail aos clientes.
7. Logo: voce manda o arquivo, ou eu desenho um SVG provisorio para aprovar.

## Fases (cada uma termina com relatorio e espera a aprovacao do Ricardo)

### Fase 0: medir e decidir (so leitura, ~1 semana)
- PHP do MMF de 8.2.35 para 8.2.37 agora. E so correcao de seguranca e a loja nova vai levar semanas. Pendencia da secao 158; precisa do OK.
- Dar acesso ao Search Console e ao GA4 do meumundofit.com.br para a conta de servico do Atacado. Hoje ela so ve o Atacado.
- Levantar as URLs do MMF com clique ou impressao em 16 meses (produto, categoria, marca, blog).
- Casar os produtos do MMF com os do Atacado por SKU e depois por GTIN. Contar quantas avaliacoes casam e quais produtos do MMF com estoque faltam no Atacado.
- No Bling: o pedido importado do WooCommerce precisa de vinculo, ou casa pelo SKU? Reaproveitar a loja do MMF no Bling ou criar outra?
- Conferir se o nginx (CloudPanel) consegue ler os uploads do Atacado. Sem isso, o plano B das fotos e servir pelas URLs do Atacado.
- Ler as regras de hoje do MMF: desconto do Pix, tabela de frete gratis por UF, frete gratis Optimum (marca 211), brindes, parcelamento.
- Separar as contas de robo entre os 5.658 cadastros de 2026.

### Fase 1: o Atacado vira canal-aware e mestre (repo `atacado`)
- `AS_CANAL` e `as_marca()`, sem mudar nada que o visitante do Atacado ve. Conferir com diff de HTML de home, categoria, produto, carrinho e checkout, antes e depois.
- `mestre.php` e a rota do catalogo, com testes.
- Produtos do MMF com estoque que faltam no Atacado entram no Atacado antes de tudo. Onde o texto ou a foto do MMF for melhor, ele substitui o do Atacado (lista para o Ricardo aprovar).
- O fluxo de cadastro passa a ser: Atacado, depois Bling (importar da loja do Atacado), depois Amazon pela Central. Atualizar a secao 113 e a `/vinculos`.

### Fase 2: a Loja nova no servidor (repo `lojasuplemento`: infra e docs)
- Usuario `lojasuplemento`, PHP 8.4, banco e pool proprios, vhost marcado `# LOJA:` (negacoes, IP real, alias `/midia/`), Origin Certificate.
- Zona `lojasuplemento.com.br`: hoje esta em SSL Flexible com redirecionamento para o MMF. Passa para Full (strict), com as regras de WAF do Atacado e bots verificados liberados.
- WordPress e WooCommerce 11.4+ do zero. Plugins: `atacado-core` (canal loja), os forks do Inter e do Pagar.me com as credenciais do MMF, Breeze. Mais nada.
- Deploy: o tema da Loja sai do repo `lojasuplemento` pelo mesmo modelo do Atacado (GitHub Actions, branch `deploy-production`, chave SSH com comando forcado, chave NOVA). O `atacado-core` vai primeiro para a Loja (teste de fumaca) e depois para o Atacado. A Loja serve de canario.
- Backup no restic, como os outros tres sites.
- Enquanto estiver fechada: sem e-mail a cliente (mu-plugin que bloqueia `wp_mail`, licao L7), cron so para o espelho, `noindex`, WAF so com o IP do Ricardo.

### Fase 3: marca e desenho (tema proprio no repo `lojasuplemento`)
- Logo da etapa 1: "Loja Suplemento" com "Meu Mundo Fit" pequeno embaixo (SVG).
- Tema simplificado: poucas folhas de CSS, cores do MMF num arquivo de tokens, os padroes que provaram converter no Atacado (preco do Pix na manchete, card, frete na pagina de produto, checkout sem distracao) e nada de mega-menu nem variantes. A metade que desenha os motores do plugin (`inc/display/*` do Atacado) e reaproveitada so onde for necessaria.
- A Loja e varejo: sem escada de volume nem pagina de revenda.
- Schema `Organization`: `alternateName` "Meu Mundo Fit" e o Facebook do MMF no `sameAs`, para o Google e as IAs entenderem que e a mesma loja. No Atacado, o `parentOrganization` passa a ser a Loja Suplemento.
- Etapa 2 (so lojasuplemento.com.br): quando o trafego do Search Console tiver migrado, uns 6 meses depois. A troca e so do token do logo.

### Fase 4: carga do catalogo e migracao dos dados
- Carga inicial pelo espelho. O slug do produto da Loja e o do MMF quando o produto casa (option `as_espelho_slugs`), para o redirecionamento ser so a troca do prefixo.
- **Links da Loja sem `/loja/`** (Ricardo, 29/12/2026: o nome agora e Loja Suplemento, `/loja/` no link nao faz sentido): produto `/produto/<slug>/`, categoria `/categoria/<pai>/<filha>/`, marca `/marca/<slug>/`, atributo `/sabor/<termo>/` (como o Atacado), vitrine `/produtos/`, carrinho `/carrinho/`, checkout `/finalizar-compra/`, conta `/minha-conta/`, posts do blog na raiz (como no MMF) e categoria do blog `/blog/<slug>/`. Ja aplicado na Loja em 29/12/2026.
- **Clientes:** as contas reais, sem robo, com o hash da senha preservado (a mesma senha funciona; o WordPress atualiza o hash no primeiro login) e os enderecos de cobranca e entrega. Login pelo Google pelo e-mail, como no Atacado (secao 46).
- **Anilhas:** so os pontos ganhos nos ultimos 12 meses, cada lote vencendo 1 ano depois do ganho, sem o log antigo. O canal loja ganha validade nas Anilhas. O Atacado continua sem validade. O regulamento da pagina de Anilhas da Loja diz a validade de 1 ano.
- **Avaliacoes:** as que casaram, com nota, data e "compra verificada", no produto da Loja.
- **Blog e paginas:** exportacao WXR com as imagens, depois de limpar o que nao tem trafego (lista para o Ricardo).
- **Pedidos:** nao migram (ficam no Bling e no backup do MMF).

### Fase 5: troca de dominio (com hora marcada, anuncios do MMF pausados)
- Cloudflare: Single Redirect `meumundofit.com.br/*` -> `lojasuplemento.com.br/${1}` (301), mantido no minimo 1 ano.
- **Redirecionamento por padrao, de um salto so (301), sem cadeia** (`meumundofit.com.br` -> `lojasuplemento.com.br` e o prefixo novo juntos, na MESMA regra):
  - `/loja/carrinho/` -> `/carrinho/`; `/loja/finalizar-compra/` -> `/finalizar-compra/`; `/loja/` -> `/produtos/`;
  - `/loja/categoria/<caminho>/` -> `/categoria/<caminho novo>/` (pela tabela, a arvore e a do Atacado);
  - `/loja/marca/...` e `/marca/...` -> `/marca/<slug>/` (conferir o caminho de marca do MMF na lista do Search Console);
  - `/loja/ofertas/<tag>/` -> a categoria ou marca que corresponde, ou `/produtos/`;
  - `/loja/<atributo>/<termo>/` -> `/<atributo>/<termo>/`;
  - `/loja/<slug>/` -> `/produto/<slug>/` (o que sobra de `/loja/` e produto);
  - o resto (blog, paginas, `/minha-conta/`) fica igual.
- Na Loja, uma tabela de "caminho antigo -> novo" antes do 404, para o que nao segue o padrao: categorias da arvore do Atacado, produtos sem par (vao para a marca ou categoria), redirects antigos do Yoast.
- Conferencia: as 16.957 URLs com impressao (`docs/dados/gsc-urls-mmf-2026-12.tsv`) passam por um script que segue o redirecionamento e exige UM salto e 200 no fim; as que dao 404 viram linha na tabela.
- Search Console: "Mudanca de endereco". Tambem: GA4 (mesma propriedade, fluxo novo), Merchant (site novo, feed do canal loja), webhooks e retornos do Inter e do Pagar.me, Brevo (dominio remetente, SPF/DKIM/DMARC), Bling, Central (token e id da loja), Google Meu Negocio, Reclame Aqui.
- E-mail aos clientes pelo Brevo do MMF: o Meu Mundo Fit agora e Loja Suplemento, a mesma senha vale. Sem falar de pontos.
- O MMF velho fica 30 dias parado, com backup, e depois e desligado (o PHP 8.2 sai do servidor).

### Fase 6: vender para IA e agentes (nas duas lojas)
- Ja vem do Atacado: `llms.txt`, `Product` completo, `robots` aberto, HTML com preco sem JS, feed do Merchant.
- Atributos estruturados no mestre (sabor, peso, doses, proteina por dose): e o que o agente compara. Feito uma vez, vale para as duas lojas e para a Amazon.
- UCP do WooCommerce 11.4: ligar quando estiver disponivel no Brasil. Ponto de atrito conhecido: o Turnstile e o `card-guard` barram agente. Vai precisar de excecao para agente autenticado; desenhar quando o protocolo chegar.
- Feed de produtos para o ChatGPT (cadastro de lojista da OpenAI), do mesmo modulo de feed, por canal.

## Riscos e o que fica aberto

- **Google Ads, politica de "vantagem injusta":** a mesma empresa nao pode anunciar o mesmo produto por dois dominios no mesmo leilao. Os anuncios da Loja ficam fora do Shopping do Atacado, e a decisao e do Ricardo depois da Fase 5. Listagem gratuita do Merchant pode.
- **Texto igual nos dois dominios:** o Google tende a escolher um dos dois por consulta. Mitigacao: titulo, description e avaliacoes proprios da Loja. Acompanhar no Search Console.
- **Risco ao Atacado:** cada mudanca da Fase 1 e conferida com diff de HTML e com os testes, e o deploy passa primeiro pela Loja.
- **Frete gratis da Loja:** a regra de hoje (tabela por UF do MMF + Optimum) vai para a configuracao do canal no `margin-free`. Os limites sao confirmados na Fase 0.

## Verificacao

- Fase 1: `php tests/pricing-test.php`, `check-architecture.sh`, testes novos do mestre, diff de HTML do Atacado igual antes e depois.
- Espelho: editar o texto, a foto e o estoque de um produto no Atacado e ver na Loja em menos de 1 minuto. Conferencia noturna com zero diferenca.
- Loja no ensaio: pedido Pix real do Ricardo, carrinho com o frete da Central, login com a senha antiga de uma conta de teste, Anilhas com validade, avaliacao aparecendo no schema.
- Fase 5: amostra de 200 URLs do MMF com trafego, todas em 301 de um salto so para uma pagina 200; Search Console sem pico de 404 em 72 h.
- Documentacao: secao nova em `docs/historico/` dos dois repos ao fim de cada fase. A regra "Atacado e o mestre do cadastro" sobe para "Regras que ficam".
