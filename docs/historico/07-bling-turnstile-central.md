# 07 - Bling, Turnstile e Central por loja (29-30/12/2026)

## O que mudou

- **Acesso ao wp-admin:** o login falhava porque a senha do usuario `ricardo` (id 1) era a gerada na instalacao (`LOJA_WP_ADMIN_PASSWORD` em `infra/production.env`). O Ricardo recebeu um link de troca de senha (`get_password_reset_key()`), que so abre do IP dele (WAF).
- **WAF:** a regra da obra ganhou a excecao `starts_with(http.request.uri.path, "/wp-json/wc/")`: a REST do WooCommerce, que so responde com chave. Conferido de fora do IP do Ricardo: com chave 200, sem chave 401, pagina comum 403.
- **Chave da REST para o Bling:** criada no banco da Loja (id 15, usuario `ricardo`, leitura e gravacao, descricao "Bling (loja lojasuplemento.com.br, 29/12/2026)"). O texto com URL, chave e segredo esta SO em `infra/.secrets/bling-woo-chave.txt` (gitignored) na maquina do Ricardo. Na tela do Bling (Integracoes > WooCommerce) a URL ja esta preenchida; chave e segredo o Ricardo cola (regra: eu nao digito chave em formulario).
- **Turnstile:** widget proprio "Loja Suplemento checkout (cartao)" (dominio `lojasuplemento.com.br`, managed), criado com o token da Cloudflare do repo do Atacado (o deste repo le, mas nao cria widget). Chaves na option `as_turnstile` da Loja. O cartao pode fechar.
- **Central por loja:**
  - Central (commit 222a5ff, no ar): `LOJA_SUPLEMENTO_TOKEN` abre so a cotacao e a tabela de plano B; enviados e retiradas so com `?loja=` igual a `LOJA_SUPLEMENTO_BLING_ID` (vazio ate a loja nova existir no Bling); catalogo, giro, produtos e SAC = 403 para ela. Token gerado no servidor (`openssl rand -hex 24`), gravado no `.env` da Central e no `AS_CENTRAL_TOKEN` da Loja sem passar por aqui. Copia do `.env` de antes em `/root/central-env.antes-loja-20261229`.
  - `atacado-core` (implantado so na Loja, commit no Atacado esperando ordem): `as_canal_bling_loja()` (Atacado 204705861; Loja `AS_BLING_LOJA_ID` do wp-config, sem ele 0 e enviados/retiradas nao rodam); `central-catalogo.php` e `inc/sac/core.php` fora da Loja; a cotacao manda `loja` = `as_canal()` (era "atacado" fixo).
  - Conferido da Loja: tabela 200; cotacao 200 (CEP 01310-100, 1 kg: Anjun R$ 12,88 em 4 dias, Jadlog R$ 21,53 em 3); catalogo 403.

## Depois que o Ricardo conectar o Bling

1. Pegar o id da loja nova no Bling; gravar `LOJA_SUPLEMENTO_BLING_ID` no `.env` da Central e `AS_BLING_LOJA_ID` no wp-config da Loja.
2. Na integracao do Bling: estoque do mesmo deposito do Atacado; NAO enviar preco nem cadastro para a loja; importar pedidos.
3. Vinculos pela Central (codigo = id do produto/variacao da Loja com o mesmo SKU), como o `ligar-atacado`; depois conferir que o estoque chegou (a vitrine aparece).
4. Pedido de teste do Ricardo (Pix) para ver o caminho Loja -> Bling -> Central.

## Bling conectado (30/12/2026)

- Loja nova no Bling: "LojaSuplemento.com.br", id **206413297**. Gravado em `AS_BLING_LOJA_ID` (wp-config da Loja, copia de antes em `~/wp-config.antes-bling-20261230.php`) e `LOJA_SUPLEMENTO_BLING_ID` (`.env` da Central, copia em `~/env.antes-bling-loja-20261230`).
- Central (commit 6d535bb, no ar): a loja nova entra ao lado do MMF em `lojas` (frete), `lojasEntregaPropria`, Anjun, validade, torre e nomes das paginas; os ajustes gravados no banco tambem. Liberacao automatica ("c") ficou de fora ate a abertura.
- `node scripts/vinculos.ts ligar-loja [--aplicar] < catalogo.tsv` (TSV id, pai, sku, tipo, status tirado do banco da Loja). Ensaio de 30/12: 10.967 SKUs, 6.106 vinculos + 991 pais a criar, 4.861 SKUs sem produto ativo no Bling. Aplicado em 30/12 com a ordem do Ricardo (integracao conferida por ele: estoque sim, preco e cadastro nao): 6.106 vinculos criados (o ensaio contava os pais duas vezes), 0 erros no fim; amostra de 12 SKUs conferida direto no Bling, todos com um vinculo so da loja nova. A copia da Central (`bling_vinculos`) ficou incompleta porque a leitura da lista apanhou 429 do Bling; a rotina diaria rele. O estoque NAO veio com o vinculo (69 itens em estoque na Loja): o Bling so manda quando o estoque muda, a carga inicial e pelo Bling.

## Aberto

- Ordem do Ricardo para o push no Atacado (canal com id do Bling, catalogo e SAC fora da Loja, `loja` na cotacao). Sem o push, o proximo deploy do Atacado tira isso da Loja.
- Frete gratis: o preco do MMF ja leva o "sobrepeso" que pagava o frete gratis dele. Decidir a regra da Loja (a do MMF por UF, ou a margem como no Atacado).
- Central guardar catalogo e SAC por loja (hoje so os do Atacado).
