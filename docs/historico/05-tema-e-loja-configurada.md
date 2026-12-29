# 05 - Tema da Loja e a loja configurada (29/12/2026)

## O que mudou

**Tema proprio** em `theme/` (vira `wp-content/themes/loja`), ativo na Loja:
- `css/tokens.css` e o UNICO lugar da identidade (cores do MMF: topo #000, faixa #191919, destaque #00a1de, texto #232323; fonte do sistema). As variaveis do proprio WooCommerce (`--wc-primary`, `--wc-secondary`...) apontam para os tokens: botoes e avisos seguem a marca sem regra por cima.
- `css/loja.css`: uma folha, sem `!important` de briga. Do CSS do WooCommerce fica so o geral; o de layout e o de tela pequena saem (`woocommerce_enqueue_styles`).
- Templates do WooCommerce NAO sao sobrescritos (atualizacao nunca deixa template velho). So `woocommerce.php` (`woocommerce_content()`), `header.php`, `footer.php`, `index.php`, `404.php`, `front-page.php`.
- Preco (`inc/preco.php`): manchete = `as_pricing_advertised_price()` (Pix), embaixo "ou 3x de R$ X sem juros" de `as_pricing_installments()`. So a manchete leva `woocommerce-Price-amount`. Produto variavel: "a partir de". Conferido: R$ 100 -> "R$ 95,00 no Pix ou 3x de R$ 33,33 sem juros".
- Faixa do topo e rodape leem os numeros do motor (Pix 5%, ate 12x) e os dados da empresa de `as_schema_store_config()`; nada escrito a mao.
- Logo em texto ("Loja Suplemento") ate o Ricardo mandar o arquivo: `loja_logo()` em `inc/marca.php`.
- Home: chamada "a antiga Meu Mundo Fit", mais vendidos, categorias. Menu: categorias de primeiro nivel ate existir menu no wp-admin.

**Deploy do tema:** `.githooks/pre-push` (ativar com `git config core.hooksPath .githooks`) roda `scripts/deploy-tema.sh` quando o push na `main` muda `theme/`: `php -l` e BOM em todo PHP, depois `git archive` do COMMIT por SSH (`lojasuplemento@`), troca a pasta inteira (o que saiu do git sai do servidor). Repo com `eol=lf` (`.gitattributes`).

**Loja configurada (WP-CLI):**
- Carrinho (6) e checkout (7) com os shortcodes classicos, como no Atacado.
- Endereco da loja igual ao do Atacado (rodape e schema); recorte 1:1 das miniaturas.
- Motor de precos da Loja: sem escada de volume (commit do Atacado no branch `loja-tema`, so implantado na Loja com `DEPLOY_SO=loja`), Pix 5% (`interpix`, `woo-pagarme-payments-pix`, `interboleto`), 3x sem juros, parcela minima R$ 5, ate 12x.
- Tabelas do plugin (`wp_as_price_log`, `wp_as_recovery*`, `wp_as_search_log`) criadas: nascem no `admin_init` e ninguem tinha aberto o wp-admin da Loja.

## Medido

- Carga inicial do espelho: pagina 123 de 127, 4.920 produtos criados, 0 erros.
- Home, `/produtos/`, `/carrinho/`, `/minha-conta/` = 200; checkout com carrinho vazio = 302 (normal); pagina inexistente = 404. HTML sem erro de PHP.
- Todos os produtos estao `outofstock` e sem preco: e o esperado (estoque vem do Bling na abertura, preco da planilha).

## Aberto

- **Preco da Loja**: a planilha manda a coluna do MMF para o `price-sync` da Loja (Apps Script; precisa da chave e do destino novos). Sem isso a vitrine e os "Mais vendidos" ficam vazios.
- Estoque: a Central reescreve os vinculos do Bling na abertura (decisao de 29/12).
- Breeze, backup restic da Loja, credenciais do Inter/Pagar.me/Brevo do MMF, frete gratis do MMF como configuracao do canal.
- Descricoes do Atacado com imagem apontando para `meumundofit.com.br/wp-content/uploads/...` (texto copiado do MMF): quebra quando o MMF sair do ar. Levantar quantas e trocar pela foto do Atacado antes da Fase 5.
- Menu do cabecalho e do rodape (paginas institucionais) no wp-admin da Loja, depois de migrar as paginas (Fase 4).
- Conferir o tema no celular de verdade (Ricardo).
