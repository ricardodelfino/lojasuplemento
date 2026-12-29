# A Loja Suplemento no servidor

Criada em 29/12/2026 (secao 03). Mesmo VPS do Atacado (187.127.37.86, CloudPanel). As regras da secao 3 do `CLAUDE.md` valem aqui tambem.

| | |
|---|---|
| Site no CloudPanel | `lojasuplemento.com.br`, site id 4, PHP 8.4, pool na porta 19002 |
| Usuario | `lojasuplemento`, so chave SSH (a mesma do PC do Ricardo, `atacado-claude`) |
| Raiz | `/home/lojasuplemento/htdocs/lojasuplemento.com.br` |
| Banco | `lojasuplemento` (usuario `lojasuplemento`); senhas em `infra/production.env` (`LOJA_*`) |
| WordPress | 7.2, pt_BR, WooCommerce 11.4.2. Admin `ricardo` (senha em `LOJA_WP_ADMIN_PASSWORD`) |
| wp-config | `AS_CANAL=loja`, `AS_LOJA_FECHADA=true`, `DISABLE_WP_CRON`, `WP_ENVIRONMENT_TYPE=staging` (vira `production` na abertura) |
| Cron | crontab do usuario: `wp cron event run --due-now` a cada 5 min, log em `~/logs/cron/` |
| Links | sem `/loja/` (29/12/2026): produto `/produto/<slug>/`, categoria `/categoria/`, marca `/marca/`, atributo `/sabor/<termo>/`, vitrine `/produtos/`, `/carrinho/`, `/finalizar-compra/`, `/minha-conta/`, blog na raiz e `/blog/<categoria>/`. O redirecionamento dos links do MMF esta na Fase 5 do plano |

## Enquanto a Loja esta fechada

Tres travas, que saem juntas na abertura (Fase 5):

1. **Worker `ls-landing`** (rota so da home sem query): mostra a pagina "Grupo Loja Suplemento" para todo mundo. O codigo com a passagem do IP do Ricardo para a loja esta em `infra/cloudflare/ls-landing.js`, mas o token da API nao tem permissao de Workers: enquanto ninguem colar esse arquivo no painel, o Ricardo ve a home da loja pelo `/?inicio`.
2. **Regra de WAF** (zona lojasuplemento.com.br, fase `http_request_firewall_custom`): bloqueia tudo que nao vem do IP do Ricardo (`177.128.56.80` e `2804:d8c:a11::/48`), menos a home sem query. Se o IP do Ricardo mudar, trocar na regra.
3. **mu-plugin `loja-fechada.php`** (copia em `infra/servidor/`): nenhum `wp_mail` sai (vai para o log do PHP) e toda pagina sai com `noindex, nofollow`. `blog_public` = 0.

## Vhost

`/root/patch-vhost-loja.py observar|exigir|desligar` (copia em `infra/servidor/`), sempre no arquivo e no modelo do CloudPanel, com `nginx -t` antes do `reload`. Regras `# LOJA:`:

- as negacoes do Atacado (`wp-config.php`, `.log/.sql/.bak`, PHP em `uploads/`, pastas internas de `uploads/`);
- **`/midia/`**: as fotos do catalogo lidas da pasta `uploads/` do Atacado (o mestre), so imagem (jpg, png, gif, webp, avif), sem subir nada. O nginx (usuario `clp`) le `/home/atacado` pela ACL que ja existia;
- sem o `global_settings` do CloudPanel (os dois cabecalhos do Atacado);
- **Authenticated Origin Pulls** em `exigir`: so a Cloudflare da NOSSA zona chega na origem (CA propria em `/etc/nginx/ssl-certificates/lojasuplemento-origin-pull-ca.crt`, certificado de cliente na zona ate 2041, chave da CA apagada). Direto no IP = 403. Teste de dentro do servidor: `curl --resolve lojasuplemento.com.br:443:127.0.0.1`.
- `max_execution_time` e `max_input_time` de 300 s (como o Atacado).

## Cloudflare (zona lojasuplemento.com.br)

- `@` e `www`: A 187.127.37.86 com proxy. `*`, `pay`, MX, DKIM, `sac` e as page rules ficaram como estavam.
- SSL Full (strict), Always Use HTTPS. Origin Certificate de `lojasuplemento.com.br` e `*.lojasuplemento.com.br` ate 25/12/2041, instalado pelo `clpctl site:install:certificate`.

## Feito depois (secao 06)

- Backup no restic: sistema `loja` em `/root/backup-restic.sh`, Drive e R2, 07:20 UTC (`/etc/cron.d/backup-loja`).
- Breeze 2.6.7 com as opcoes do Atacado.
- Inter e Pagar.me ativos com as credenciais do MMF (certificados em `private_html/chave-inter/`), `BANCO_INTER_DISABLE_WEBHOOKS`. Brevo com o dominio autenticado e remetente `pedidos@lojasuplemento.com.br`.
