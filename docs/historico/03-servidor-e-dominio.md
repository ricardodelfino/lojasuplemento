# 03 - A Loja no servidor e no dominio, fechada (29/12/2026)

Liberado pelo Ricardo em 29/12/2026 ("pode fazer tudo", itens 1 a 5). Como operar: `infra/servidor.md`.

## O que foi feito

- **PHP do MMF 8.2.35 -> 8.2.37** (so correcao de seguranca). Antes, `dpkg-repack` dos 18 pacotes em `/home/backup/pre-php82-20261229/` (o repositorio do CloudPanel so tem a versao nova). Depois: MMF home 200 e produto 200; Atacado home, carrinho e conta 200.
- **Site `lojasuplemento.com.br` no CloudPanel**: usuario, banco e pool PHP 8.4 proprios; WordPress 7.2 pt_BR e WooCommerce 11.4.2 do zero; links iguais aos do MMF (`/loja/`, `/loja/categoria/`, `/loja/carrinho/`, `/loja/finalizar-compra/`, `/minha-conta/`); loja, moeda, endereco e pais copiados do MMF; checkout sem login permitido (compra por agente precisa); cron pelo crontab.
- **Fechada**: mu-plugin `loja-fechada.php` (sem e-mail, `noindex`), `blog_public` 0, regra de WAF so com o IP do Ricardo.
- **Vhost** com as regras do Atacado, `/midia/` lendo as fotos do Atacado e Authenticated Origin Pulls exigido.
- **Cloudflare**: `@` e `www` para o servidor, SSL Full (strict), Origin Certificate ate 2041, certificado de cliente da zona.

## O que foi medido

| teste | resultado |
|---|---|
| `/loja/` pela Cloudflare, IP do Ricardo | 200 |
| `/loja/`, `/wp-login.php`, `/wp-json/`, `/?s=x`, `/?p=1` de outro IP (o proprio servidor) | 403 |
| home `/` de outro IP | 200, pagina "Grupo Loja Suplemento" (Worker) |
| direto no IP 187.127.37.86 | 403 (AOP) |
| `/midia/<foto do Atacado>.webp` | 200 `image/webp`; `/midia/x.php` 404; `wp-config.php` 403 |
| cabecalho | `X-Robots-Tag: noindex, nofollow` |
| Atacado, MMF e Central depois de cada mudanca | 200 |

Achado no caminho: a rota do Worker sem `/*` so pega a home SEM query. `/?qualquer-coisa` ia para a origem; a primeira versao da regra de WAF (isentando o caminho `/`) deixava o WordPress aberto por `/?s=` e `/?rest_route=`. A regra isenta a URI `/` inteira, sem query.

## Logo provisorio

`theme/img/` (gerado por `scripts/logo/gerar-logo.py`, texto em curva na Montserrat Black Italic, no estilo do logo do MMF): `logo-escuro.svg` (cabecalho preto), `logo-claro.svg`, as versoes da etapa 2 sem "Meu Mundo Fit" e `icone.svg`. Previa: `docs/logo-provisorio.png`. Ricardo preferiu so o texto ate mandar o definitivo (secao 04): os arquivos sairam do repo.

## Fase 1 no repo do Atacado (comecada, NAO enviada)

Branch local `loja-canal` no repo `atacado` (sem push: push la e producao):

- `inc/infra/canal.php`: `as_canal()` (`AS_CANAL` no wp-config; sem ela, SEMPRE o Atacado), `as_canal_identidade()` (nome, logo, contatos, perfis, frase), `as_canal_modulo_ativo()` (a Loja nao carrega a tabela de revenda).
- `as_schema_store_config()` le a identidade do canal. Ela ja era a "marca" da loja (schema, rodape, llms.txt, e-mails): nao foi criada uma `as_marca()` paralela. `alternateName` "Meu Mundo Fit" no schema da Loja.
- Turnstile, aviso do antifraude e cabecalho do feed sem o dominio do Atacado escrito.
- `tests/canal-test.php` (no CI e no `pre-push`) e o deploy de plugins com a Loja como primeiro destino (`DEPLOY_SO=loja` para ensaio).

## Aberto

- Antes de ativar o `atacado-core` na Loja: conferir rotina por rotina o que o cron dele faz num canal novo (Central, Brevo, feed, recuperacao, Anilhas), e o `mestre.php`/`espelho.php`.
- Worker com a passagem do IP do Ricardo: precisa de token com permissao de Workers, ou colar `infra/cloudflare/ls-landing.js` no painel.
- Credenciais do Inter, Pagar.me e Brevo do MMF para a Loja: quando os plugins estiverem la.
