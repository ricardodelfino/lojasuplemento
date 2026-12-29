# CLAUDE.md - Loja Suplemento (hoje Meu Mundo Fit)

> Indice do projeto. Historico em `docs/historico/NN-titulo.md`, uma secao por bloco de trabalho.
> Plano da loja nova (aprovado 29/12/2026): `_plan/plano-loja-nova.md`. Licoes da migracao de servidor: `_plan/voc-acompanhou-toda-a-magical-hopcroft.md`. Ler antes de qualquer acao.

## 1. O negocio

- Site: https://meumundofit.com.br (WordPress 6.2, WooCommerce 7.1, tema Storefront). O nome Meu Mundo Fit sera abandonado.
- Destino final: https://lojasuplemento.com.br, um WooCommerce NOVO (do zero), clonado da base do Atacado, recebendo so clientes, produtos, fitpoints (Points and Rewards), pedidos e design do MMF.
- Futuro: cadastro de produto unificado entre Atacado e Loja (imagens, texto, categorias, atributos); so o preco difere.
- Dono/operador: Ricardo Delfino. Trabalha em portugues. Valida no navegador ele mesmo.
- Como trabalhar: perguntar quando a decisao e de negocio; medir antes de afirmar; uma mudanca por vez; nunca usar travessao, so hifen.

## 2. Estado atual

| | |
|---|---|
| Passo 1 | FEITO em 03/10/2026 (cutover 18:02 UTC): MMF saiu da Cloudways para a Hostinger. Ver `docs/historico/01-migracao-hostinger.md` |
| Passo 2 | Loja nova em `lojasuplemento.com.br`: Fase 0 (medicao) feita em 29/12/2026, `docs/historico/02-fase-0-medicao.md`. Site criado e FECHADO (so o IP do Ricardo) em 29/12/2026: `infra/servidor.md`, `docs/historico/03-servidor-e-dominio.md`. Catalogo espelhado no ar (secao 04). Tema proprio ativo, deploy pelo pre-push (secao 05). Atacado e o MESTRE do catalogo; a Loja e espelho. Tema proprio neste repo; `atacado-core` vem do repo do Atacado |
| Origem | Cloudways, `CLOUDWAYS_*` em `infra/production.env` (apagar depois do cancelamento) |
| Destino | Hostinger KVM4 Sao Paulo, 187.127.37.86, Ubuntu 26.04, CloudPanel 2.5 (so Nginx: `.htaccess` nao vale), MariaDB 11.8 |
| MMF no destino | usuario `meumundofit`, raiz `/home/meumundofit/htdocs/meumundofit.com.br`, privados em `/home/meumundofit/htdocs/private_html`, PHP 8.2 (pool proprio, `pm = dynamic`, 15 filhos), banco `meumundofit` |
| Patch local | `wc-simulador-parcelas/includes/class-calculate-values.php` tem `(float)` nosso (a origem rodava PHP 7.4; sem isso produto com variacao sem preco da erro 500). Atualizar o plugin desfaz |
| Patch local 2 | `themes/storefront/inc/storefront-functions.php` linha 643: filtro `frete_gratis_marca_211` na prioridade 0 (era 10), senao a tabela de frete gratis do `wc-shipping-rules` nao aplica acima de R$ 299. Atualizar o Storefront desfaz |
| WP-CLI no destino | `php8.2 /usr/bin/wp ...` (o `php` padrao do shell e 8.4 e o WooCommerce 7.1 e antigo) |
| CDN | Cloudflare, proxy SEMPRE ligado, SSL Full (strict), Origin Certificate ate 2041 |
| Cache | Breeze em arquivo. Sem object cache |
| E-mail | WP Mail SMTP pela API do Brevo (conta propria do MMF, IPs do servidor ja autorizados). Caixas `@meumundofit.com.br` no Zoho, continuam |
| Gateways | Inter Pix, Inter boleto (certificados em `private_html/chave-inter/`), Pagar.me cartao. Frete: Jadlog e tabela |
| Backup | `/root/backup-lojasuplemento.sh`, 07:00 UTC, `gdrive:backup-lojasuplemento/`, log `/var/log/backup-lojasuplemento.log` |

## 3. O servidor e COMPARTILHADO com o Atacado Suplemento

O atacadosuplemento.com.br e a renda principal do dono e mora no mesmo VPS.

**NUNCA tocar ou alterar:** `/home/atacado/`, o banco `atacado`, crontab do usuario `atacado`, `/root/backup-atacado.*`, `/home/backup/atacado/`, `gdrive:backup-atacado/`, vhost e pool de `atacadosuplemento.com.br`, arquivos `*atacado*` em `/etc`, `nginx.conf` e includes globais, configuracao do rclone, `ufw`, a zona `atacadosuplemento.com.br` na Cloudflare, o repo `ricardodelfino/atacado`.

Ler configuracao do Atacado como MODELO e permitido.

**So com confirmacao do Ricardo:** restart/stop de servico, reboot, apt, mudar DNS/SSL/regra na Cloudflare, por site em manutencao, `wp search-replace` e import em banco de producao, `rm -rf`, `git push`.

**Sempre:** `nginx -t` antes de `reload` (nunca `restart`); conferir o Atacado (home, carrinho, conta = 200) depois de qualquer mudanca no servidor.

## 4. Regras

- Segredo so em `infra/production.env` (gitignored). Nunca imprimir, colar em chat ou commitar. O arquivo tem senha com `&`: nao dar `source`, ler chave a chave.
- `wp-config.php`: nao abrir. `wp config get|set <chave>`.
- Token da Cloudflare: so por IPv4 (`curl -4`).
- Vhost: o CloudPanel guarda o modelo no SQLite (`/home/clp/htdocs/app/data/db.sq3`, `site.vhost_template`) e reescreve o arquivo. Mudanca de vhost vai NOS DOIS (arquivo e modelo). Regras proprias marcadas `# LOJA:`.
- Escrita pelo WP-CLI e CRUD do WooCommerce, nao SQL direto em tabela do Woo.
- Commit e push neste repo liberados enquanto a Loja estiver fechada (Ricardo, 29/12/2026).
- Nao largar arquivo PHP de teste na raiz web. Rascunho nunca em pasta que vai para o servidor.

## 5. Acessos

SSH so por chave: `meumundofit@187.127.37.86` (MMF), `lojasuplemento@187.127.37.86` (Loja nova, WP-CLI com o `wp` padrao, PHP 8.4), `root@187.127.37.86` (setup). Cloudways antiga: senha em `CLOUDWAYS_SSH_PASSWORD`.

## 6. Pendencias abertas

| item | origem |
|---|---|
| Ver `docs/historico/01-migracao-hostinger.md`, secao "Aberto" | passo 1 |
| Loja nova: ver "Aberto" em `docs/historico/03-servidor-e-dominio.md` | passo 2 |
