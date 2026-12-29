# Pacote de handoff: Meu Mundo Fit (Cloudways) -> Hostinger, depois lojasuplemento.com.br

## Contexto

O Atacado Suplemento saiu da Cloudways e está na Hostinger desde 03/10/2026 (11:45 UTC). O Meu Mundo Fit (MMF) vai para o MESMO VPS, num workspace novo e isolado (repo `github.com/ricardodelfino/lojasuplemento`), e cerca de 15 dias depois troca de domínio para `lojasuplemento.com.br`. Este documento é o que o outro Claude Code precisa para repetir o que funcionou sem repetir os tropeços, e sem encostar no Atacado.

Fontes: `docs/historico/86`, `87`, `89`, `infra/hostinger.md`, `_plan/plano-migracao-hostinger-v2.md`, `.github/workflows/deploy.yml` do repo do Atacado. Nenhum segredo aqui: só NOMES de variáveis.

Legenda: **[FATO]** = aconteceu e foi medido na migração do Atacado. **[SUPOSIÇÃO]** = palpite sobre o MMF, a confirmar. **[VERIFICAR]** = não sei, o inventário da Fase 0 responde.

**Como usar:** salvar este arquivo inteiro no workspace novo como `_plan/handoff-migracao.md`, criar os 3 arquivos da seção 6 e colar o prompt da seção 6.4.

**Princípio que funcionou [FATO]:** uma mudança por vez. A migração troca SÓ o servidor. Troca de domínio, Redis, deploy por CI e limpeza entram depois, uma a uma.

---

## 1. Liberações que o Ricardo deve fazer

Ordem = prioridade. P0 bloqueia o começo, P1 bloqueia o cutover, P2 é depois.

### a) Cloudflare

- [ ] **P0** Dizer em qual conta da Cloudflare está a zona `meumundofit.com.br` (a mesma do Atacado ou outra) e se `lojasuplemento.com.br` já está registrado e adicionado como zona.
- [ ] **P0** Criar um token de API NOVO, só para as zonas do MMF (não reaproveitar o `CF_API_TOKEN` do Atacado). Permissões por zona (`meumundofit.com.br` e, quando existir, `lojasuplemento.com.br`):
  - Zone > Zone > Read
  - Zone > DNS > Edit (trocar os registros A no cutover)
  - Zone > SSL and Certificates > Edit (pedir o Origin Certificate pela API)
  - Zone > Zone Settings > Read
  - Zone > Zone WAF > Edit e Zone > Firewall Services > Read (ler e corrigir regras)
  - Zone > Cache Purge > Purge
  - Zone > Cache Rules > Edit
  - Zone > Single Redirect > Edit (só para a troca de domínio, pode entrar depois)
  - Zone > Analytics > Read (ver eventos do WAF)
  - Filtro de IP do token: o IP do Ricardo. **[FATO]** o token do Atacado só responde por IPv4 (`curl -4`), o filtro recusa o IPv6 da máquina. **[FATO]** token de conta (`cfat_`) se confere em `/accounts/{id}/tokens/verify`, não em `/user/tokens/verify`. Os nomes das permissões podem variar na tela: conferir ao criar.
- [ ] **P0** Proxy: **laranja (ligado) o tempo todo**, antes, durante e depois. **[FATO]** o `ufw` do servidor só aceita 80/443 das faixas da Cloudflare e do IP do Ricardo; registro "DNS only" apontando para a Hostinger deixa o site fora do ar para todo mundo.
- [ ] **P0** SSL/TLS da zona: conferir o modo atual. Destino: **Full (strict)**, sem rebaixar em nenhum momento **[FATO no Atacado]**. O certificado na origem será um Cloudflare Origin Certificate.
- [ ] **P1** Exportar/anotar o que a zona tem hoje: registros DNS (inclusive MX, SPF, DKIM, DMARC e qualquer A cinza tipo `mail.`/`ftp.` apontando para a Cloudways), regras de WAF, Cache Rules, Page Rules, Redirect Rules, Rate Limiting, IP Access Rules. O Claude lê pela API; você só confirma o que não reconhecer.
- [ ] **P1** Redução de TTL: **não se aplica** a registro proxied (TTL "Auto"). **[FATO]** a troca do A pela API levou ~100 s alternando entre o servidor novo e o antigo. Só reduzir TTL de registro cinza, se houver algum que mude.
- [ ] **P1** IP Access Rules: se o seu IP estiver em "allow" na zona do MMF (como está na do Atacado), **regra de WAF não se testa da sua máquina [FATO]**.
- [ ] **P2** Depois do cancelamento da Cloudways: apagar o CNAME `_acme-challenge` que aponta para `cloudwaysapps.com`, se existir **[FATO no Atacado]**.

### b) Cloudways (servidor do MMF)

- [ ] **P0** Backup manual pelo painel (Server > Backups > Take Backup Now) antes de qualquer coisa.
- [ ] **P0** Acesso SSH do usuário master: host, usuário, porta e caminho do app (`/home/master/applications/<app>/public_html`) para `infra/production.env` (`CLOUDWAYS_SSH_*`, `CLOUDWAYS_APP_PATH`). Sua chave SSH pública cadastrada em Server > Master Credentials.
- [ ] **P0** Whitelist: se o servidor tiver restrição de IP para SSH/MySQL (Security > Shell Access), incluir o seu IP. **[FATO]** o firewall da Cloudways só limita ENTRADA: a cópia foi disparada DO servidor antigo PARA o novo.
- [ ] **P0** Anotar, do painel: versão do PHP, se o app está em Hybrid Stack (Nginx + Apache) ou Lightning Stack (só Nginx), o cron cadastrado em Application > Cron Job Management, se Varnish/Redis estão ligados, e add-ons de e-mail (Elastic Email/Rackspace).
- [ ] **P1** Exportação do banco: não precisa do painel, sai por `mysqldump`/`wp db export` no SSH.
- [ ] **NÃO desligar antes da validação:** o servidor, o app, o banco, o SSL. Não mudar a versão do PHP nem o stack na véspera.
- [ ] **P2** Desativar: o servidor antigo fica **72 h em manutenção com cron parado** depois do cutover **[FATO]**. Só então Server > Delete. Antes de apagar: remover a chave temporária de cópia, baixar um último backup, apagar `CLOUDWAYS_*` do `production.env`.

### c) Hostinger (o VPS já existe: nada de reinstalar)

O Claude faz por SSH/`clpctl` ou você pelo painel (`https://187.127.37.86:8443`). O que você libera/decide:

- [ ] **P0** Decisão de nome (recomendação na seção 7): usuário de sistema `lojasuplemento`, site criado já com o domínio final. Não reaproveitar o usuário `atacado`.
- [ ] **P0** Site novo no CloudPanel: "Create a PHP Site", template de vhost WordPress, PHP na versão que o MMF usa hoje **[VERIFICAR]**, usuário próprio, Varnish desligado. Banco e usuário de banco criados no painel, com privilégio SÓ no banco novo.
- [ ] **P0** Senhas novas geradas (usuário do site, banco) direto em `infra/production.env` do workspace novo. Nunca reaproveitar as do Atacado.
- [ ] **P0** Chave SSH: a sua chave pública no usuário novo (CloudPanel > site > SSH/FTP). O setup inicial precisa de `root@` (pool do PHP, backup, certificado); o dia a dia usa só o usuário do site.
- [ ] **P1** PHP: extensões e limites iguais aos do MMF hoje (`php -m` no antigo). Pool próprio (`/etc/php/<versão>/fpm/pool.d/<domínio>.conf`), `pm = dynamic` dimensionado para dividir os 16 GB com o Atacado (ele usa 40 filhos, `memory_limit` 512M).
- [ ] **P1** SSL: Cloudflare Origin Certificate próprio do domínio do MMF (o do Atacado não cobre).
- [ ] **P1** Cron: crontab do usuário novo, só no cutover.
- [ ] **P1** E-mail/SMTP: **o Postfix está DESLIGADO no servidor [FATO]**. Se o MMF manda e-mail por `mail()`/sendmail, não sai nada. Ver seção 7.
- [ ] **P1** Firewall: nada a abrir. 22 aberta (só chave, fail2ban), 80/443 só Cloudflare + seu IP, 8443 só seu IP, 3306 só em `127.0.0.1`. **Não mexer no `ufw`.**
- [ ] **P1** Backup: script e pasta do Drive próprios (`backup-lojasuplemento`), no remote `gdrive` que já existe.

### d) GitHub (`ricardodelfino/lojasuplemento`)

- [ ] **P0** Repo **privado**, vazio. O nome já é o do domínio final (bom: não renomeia depois).
- [ ] **P0** `.gitignore` da seção 6.3 no PRIMEIRO commit, antes de existir `infra/production.env`.
- [ ] **P1** Branch protection na `main`: bloquear force-push e exclusão. Não exigir PR (trabalho solo; no Atacado push na `main` é o deploy).
- [ ] **P2** Só quando houver deploy por CI (depois da migração): secret de repositório `HOSTINGER_DEPLOY_KEY` (chave NOVA, diferente da do Atacado) e uma deploy key **somente leitura** no repo para o servidor clonar. **[FATO]** o secret tem de ser "Repository secret" e a chave colada inteira, de BEGIN a END; colada do Windows chega com CRLF (o workflow do Atacado passa `tr -d '\r'`).
- [ ] **[FATO]** não há `gh` CLI na sua máquina; a API REST do GitHub funciona com o token de `git credential fill`.

### e) Outros serviços

- [ ] **P0** E-mail transacional: qual serviço o MMF usa **[VERIFICAR]**. Se for Brevo na MESMA conta do Atacado, os IPs do servidor (`187.127.37.86` e o IPv6 dele) já estão autorizados. Se for outra conta Brevo, autorizar os dois em app.brevo.com/security/authorised_ips. **[FATO]** sem isso o Brevo responde 401 e nenhum e-mail sai.
- [ ] **P0** Qualquer API com lista de IP permitido (gateway, ERP/Bling, transportadora): o IP de saída muda para o da Hostinger.
- [ ] **P1** Gateways de pagamento: listar os ativos. Na migração a URL NÃO muda, então webhook não muda. **[FATO]** no Atacado os webhooks não foram conferidos chegando; o pedido de teste com Pix funcionou. Certificado/arquivo de gateway com caminho absoluto gravado no banco: ver lição L4.
- [ ] **P1** Pausar anúncios (Google Ads) durante a janela **[FATO: 6 h no Atacado]**. A conta de Ads é a mesma do Atacado: pausar SÓ as campanhas do MMF.
- [ ] **P2** Search Console, GA4, Merchant, pixels: nada muda na migração (mesmo domínio). Tudo muda na troca de domínio (seção 4, Fase 7).

---

## 2. O que levar do ambiente Hostinger atual (nada secreto)

### Servidor [FATO]

| | |
|---|---|
| Máquina | Hostinger KVM4 São Paulo, `187.127.37.86`, 4 vCPU, 16 GB, ~193 GB, fuso UTC |
| SO | Ubuntu 26.04, kernel 7.0 |
| Painel | CloudPanel 2, `https://187.127.37.86:8443` (só o IP do Ricardo). CLI: `clpctl` (como root) |
| Web | Nginx (repositório do CloudPanel). Sem Apache: **`.htaccess` não vale** |
| PHP | 8.4.26 no Atacado (pacotes do CloudPanel). FPMs 7.1 a 8.5 instalados e de pé |
| Banco | MariaDB 11.8.9, só em `127.0.0.1` (`/etc/mysql/mariadb.conf.d/110-atacado.cnf`). Admin do root em `/root/.my.cnf` |
| Redis | ligado e VAZIO, sem senha, sem uso |
| Desligados | Varnish, ProFTPD, **Postfix**, Memcached (`systemctl disable`) |
| SSH | só chave (`/etc/ssh/sshd_config.d/00-atacado.conf`), fail2ban no `sshd` |
| Firewall | `ufw`: 22 aberta; 80/443 Cloudflare + IP do Ricardo; 8443 IP do Ricardo |
| Atualizações | segurança do Ubuntu automática às 08:00 UTC, sem reboot; MariaDB nunca reinicia sozinho. Nginx/PHP/MariaDB à mão |
| Certificado | Cloudflare Origin Certificate por site; zona em Full (strict). Acesso direto ao IP dá aviso de certificado (esperado) |

### Convenção de pastas e nomes (a do Atacado, para espelhar)

| item | Atacado [FATO] | MMF (proposto) |
|---|---|---|
| usuário Linux | `atacado` | `lojasuplemento` |
| raiz web | `/home/atacado/htdocs/atacadosuplemento.com.br` | `/home/lojasuplemento/htdocs/<domínio do site no CloudPanel>` |
| privados (fora da raiz web) | `/home/atacado/htdocs/private_html` | `/home/lojasuplemento/htdocs/private_html` |
| logs | `/home/atacado/logs/{nginx,php,cron}/`, rotação diária, 7 dias | idem no usuário novo |
| pool FPM | `/etc/php/8.4/fpm/pool.d/atacadosuplemento.com.br.conf`, `pm = dynamic`, 40 filhos, 8 de partida, `max_execution_time` 300, `memory_limit` 512M | arquivo próprio, ~15 filhos para começar |
| vhost | modelo no SQLite do CloudPanel (`/home/clp/htdocs/app/data/db.sq3`, `site.vhost_template`); regras próprias marcadas `# ATACADO:` | editar PELO PAINEL; marcar `# LOJA:` |
| cron | crontab do usuário: `*/5 * * * *` `wp cron event run --due-now`, log `~/logs/cron/wp-cron.log`, `DISABLE_WP_CRON` ligado | igual, defasado (`2-59/5`) para não bater com o do Atacado |
| backup | `/root/backup-atacado.sh` 06:30 UTC, log `/var/log/backup-atacado.log`, local `/home/backup/atacado/` (7 dias), Drive `gdrive:backup-atacado/{db,site,uploads}` (30 / 14 / 36 dias, uploads em partes de 512 MB aos domingos) | `/root/backup-lojasuplemento.sh` 07:00 UTC, `/home/backup/lojasuplemento/`, `gdrive:backup-lojasuplemento/` |
| cache de página | Breeze em arquivo, servido pelo PHP (`advanced-cache.php`), não pelo Nginx | o que o MMF usar **[VERIFICAR]** |
| object cache | nenhum | nenhum na migração |
| IP real do visitante | o plugin `atacado-core` troca `REMOTE_ADDR` por `CF-Connecting-IP`; **`real_ip` do Nginx NÃO está configurado** | o MMF não tem esse plugin: precisa de `real_ip` no vhost DELE (lição L9) |

O remote `gdrive` do rclone (root) usa escopo `drive.file` e o cliente OAuth do projeto Google `atacado-cloud-analytics`, tela de consentimento "Em produção" (token não expira). Reusar o remote; **não reconfigurar**.

### Variáveis do `infra/production.env` do Atacado (só nomes)

| grupo | nomes | no workspace novo |
|---|---|---|
| Servidor (compartilhado, MESMO valor) | `HOSTINGER_SSH_HOST`, `HOSTINGER_SSH_ROOT_USER`, `HOSTINGER_CLOUDPANEL_URL`, `HOSTINGER_CLOUDPANEL_ADMIN_USERNAME`, `HOSTINGER_CLOUDPANEL_ADMIN_PASSWORD`, `PRODUCTION_SSH_HOST`, `PRODUCTION_SSH_PORT` | copiar do `production.env` do Atacado |
| Por site (GERAR NOVO) | `PRODUCTION_URL`, `PRODUCTION_SSH_USER`, `PRODUCTION_APP_PATH`, `HOSTINGER_SITE_USER`, `HOSTINGER_SITE_USER_PASSWORD`, `HOSTINGER_APP_PATH`, `HOSTINGER_DB_NAME`, `HOSTINGER_DB_USER`, `HOSTINGER_DB_PASSWORD`, `PRODUCTION_WORDPRESS_ADMIN_URL`, `PRODUCTION_WORDPRESS_ADMIN_EMAIL`, `PRODUCTION_WORDPRESS_ADMIN_USERNAME`, `PRODUCTION_WORDPRESS_ADMIN_PASSWORD` | valores do MMF |
| Origem (por site, temporário) | `CLOUDWAYS_SSH_HOST`, `CLOUDWAYS_SSH_USER`, `CLOUDWAYS_SSH_PORT`, `CLOUDWAYS_APP_PATH` | os do servidor do MMF; apagar no cancelamento |
| Cloudflare (por zona, NOVO) | `CF_ACCOUNT_ID` (igual se for a mesma conta), `CF_API_TOKEN`, `CF_ZONE_ID` | token e zona do MMF; depois `CF_ZONE_ID_LOJASUPLEMENTO` |
| Google (por propriedade) | `GA4_PROPERTY_ID`, `MERCHANT_CENTER_MAIN_ACCOUNT_ID`, `MERCHANT_CENTER_SUB_ACCOUNT_ATACADO_ID`, `GOOGLE_ADS_LOGIN_CUSTOMER_ID`, `GOOGLE_OAUTHPLAYGROUND_REFRESH_TOKEN`, `GOOGLE_FEED_XML_CREDENTIAL_USER`, `GOOGLE_FEED_XML_CREDENTIAL_PASSWORD` | NÃO levar na migração. Só se o workspace novo for fazer medição, e com IDs do MMF |
| R2 | `CF_R2_ACCESS_KEY_ID`, `CF_R2_SECRET_ACCESS_KEY`, `CF_R2_ENDPOINT` | não levar (R2 abandonado, o backup é no Drive) |

---

## 3. Lições aprendidas na migração do Atacado

| # | o que aconteceu [FATO] | causa | no MMF |
|---|---|---|---|
| L1 | O plano v1 tinha senha do banco e usuário SSH escritos e foi para o git | plano gerado com credencial em texto | Não copiar `_plan/plano-migracao-hostinger.md` nem `plano-migracao-vultr.md` para o workspace novo. Segredo só em `infra/production.env` |
| L2 | O plano v1 mandava `git init` na raiz, wp-config novo, salts novas, `DISALLOW_FILE_MODS`, origem em HTTP, SSL rebaixado: tudo errado, virou v2 | plano teórico | Partir do `wp-config.php` ATUAL, trocar só `DB_*` com `wp config set`. **Manter as salts** (trocar derruba a sessão de todo cliente). Sem `DISALLOW_FILE_MODS` se há plugin atualizado pelo wp-admin |
| L3 | **Search-replace de URL: não houve.** O domínio não mudou | - | Na migração do MMF também não há. Só na troca de domínio (Fase 7), e lá é **[SUPOSIÇÃO]** |
| L4 | Caminho absoluto gravado no banco (certificados do Inter, 3 ocorrências numa option serializada) | o gateway guarda o caminho do arquivo | `wp db search '/home/' --all-tables` e `wp db search 'cloudwaysapps.com' --all-tables` no antigo. Corrigir com `wp search-replace '<caminho antigo>' '<novo>'` (trata serializado). **Refazer depois do import FINAL**: o dump final traz o caminho velho de volta |
| L5 | `object-cache.php` e Object Cache Pro vieram junto e não servem fora da Cloudways | licença da Cloudways | Excluir do rsync `wp-content/object-cache.php`, `advanced-cache.php`, `cache/`, `breeze-config/`, `plugins/object-cache-pro/`. Depois do import final: tirar `object-cache-pro` de `active_plugins`, apagar os eventos de cron `objectcache_*`, tirar `WP_REDIS_*` do wp-config |
| L6 | Breeze tem caminho absoluto em `advanced-cache.php` e `breeze-config/` | arquivo gerado | Desativar e ativar o Breeze recria os dois e o `WP_CACHE`. Zerar o cache no cutover |
| L7 | A cópia de ensaio, com banco de verdade, mandaria e-mail a cliente, mexeria em Pix e subiria conversão | cron e e-mail da cópia | Na cópia: `DISABLE_WP_CRON`, **nenhum crontab** e um mu-plugin `ensaio-migracao.php` que devolve `true` em `pre_wp_mail`. Apagar o mu-plugin no cutover. **[SUPOSIÇÃO]** plugin que chama API de e-mail/marketing direto e o Action Scheduler (roda em visita ao wp-admin) escapam disso: ensaio curto e pouco passeio no admin |
| L8 | Brevo respondeu 401 do servidor novo | lista de IP autorizado, IPv4 E IPv6 | Liberar antes do cutover (seção 1e) |
| L9 | `real_ip` do Nginx não foi configurado porque o plugin do Atacado já resolve | decisão para não duplicar | **O MMF não tem o plugin.** Sem `real_ip`, o WordPress vê o IP da Cloudflare em todo visitante: limite de tentativa de login, antifraude, IP do pedido e plugin de segurança erram ou bloqueiam todo mundo. Pôr `set_real_ip_from <faixas da Cloudflare>` + `real_ip_header CF-Connecting-IP` no vhost DO MMF (nunca no `nginx.conf` global). Antes, `nginx -T | grep -n real_ip` |
| L10 | O CloudPanel reescreveu o vhost ao salvar pelo painel | o modelo mora no SQLite dele | Mudar vhost pelo painel (Sites > Vhost). `nginx -t` antes de `reload`. Nunca `restart` |
| L11 | O pool do PHP veio `ondemand` com 250 filhos | padrão do CloudPanel | `pm = dynamic`. Salvar configuração de PHP no painel pode devolver para `ondemand`: conferir depois |
| L12 | `include /etc/nginx/global_settings` mandava cabeçalhos que a produção não mandava (`Referrer-Policy: same-origin`) | padrão do CloudPanel | Comparar `curl -I` do antigo e do novo; decidir cabeçalho por cabeçalho |
| L13 | Sem Apache, `.htaccess` não protege nada. Feed, boletos e CSV ficaram públicos (seção 51) | Nginx puro | Se o MMF está em Hybrid Stack, **toda regra do `.htaccess` (redirect, bloqueio, senha) some**. Ler o `.htaccess` do antigo e portar o que importa para o vhost. Arquivo sensível mora em `private_html`. Vhost do Atacado nega: `wp-config.php`, `.log`/`.sql`/`.bak`, PHP em `uploads/`, `uploads/{feeds,woocommerce_uploads,wc-imports,wc-logs}/`, `/boleto/`, `.git` |
| L14 | SSH com senha estava ligado pelo cloud-init da Hostinger; MariaDB escutava em `0.0.0.0` | padrões | Já corrigido no servidor. Não desfazer |
| L15 | O cron da Cloudways é do painel e não se desliga por SSH | - | No cutover, no antigo: `disabled_commands: [cron]` no `wp-cli.yml` (guardar cópia do original) + `.maintenance` com `<?php $upgrading = time();` (503 em tudo, inclusive página em cache: `wp_maintenance()` roda antes do `advanced-cache.php`). **[VERIFICAR]** como é o cron do MMF |
| L16 | A troca do A na Cloudflare não foi instantânea: ~100 s alternando entre novo (200) e antigo (503) | propagação na borda | Por isso o antigo fica em 503 ANTES da troca: ninguém faz pedido no servidor errado |
| L17 | "Zero downtime" não existe em loja: pedido feito entre o dump e a troca se perde | - | Janela curta com manutenção. Medido: rsync de 3 GB em 33 s, dump 6 s, import 19 s; cutover inteiro em 4 minutos |
| L18 | O workflow de deploy não foi tocado antes do cutover | push na `main` é deploy: mandaria o tema para a cópia | Nenhuma automação de deploy antes do cutover |
| L19 | O deploy antigo copiava sem apagar: 69 MB de `node_modules` na raiz web, restos de anos | - | Se houver deploy por git: `fetch` + `reset --hard` + `clean` (o `~/bin/deploy-tema.sh` do Atacado), chave com `command=` forçado, `.git` negado no vhost |
| L20 | Backup: R2 não funcionou (não ativado). Conta de serviço não tem cota em Gmail pessoal. O cliente OAuth padrão do rclone estoura cota com arquivo grande | - | Já resolvido: reusar o remote `gdrive`. Com `drive.file`, trocar de cliente OAuth esconde o que o anterior criou |
| L21 | Restauração só vale testada | - | Importar o dump num banco de rascunho e contar; `cat uploads.tar.part-* \| tar -x` (o `rclone cat` da pasta embaralha as partes) |
| L22 | Limpeza na véspera tirou 733 MB e 150 mil arquivos da cópia | lixo de plugins antigos | Opcional no MMF, com backup antes. `OPTIMIZE TABLE` é inútil (o import recompacta) |
| L23 | Dump do MariaDB 10.11 entrou no 11.8 sem erro (63 tabelas, `utf8mb4_unicode_520_ci`) | - | **[VERIFICAR]** versão e engine no MMF. Tabela MyISAM não é coberta por `--single-transaction` |
| L24 | Permissões: restaurar como root deixa arquivo do root | - | `chown -R <usuário>:<usuário> /home/<usuário>/htdocs` depois de qualquer cópia como root |
| L25 | Ler o conteúdo do `wp-config.php` e largar PHP de teste na raiz web foram barrados pelo classificador de permissão do Claude Code | - | `wp config get/set <chave>` e `wp config list --fields=name` |
| L26 | Loopback (o site chamando o próprio domínio pela Cloudflare) poderia ser barrado pelo WAF por ASN | regra "Block Paises e AS" | No Atacado passou. Testar na zona do MMF: `curl -sI https://<domínio>/` de dentro do servidor |
| L27 | Rollback depois de entrar pedido no novo não é só trocar o A | o banco novo já divergiu | Voltar: apagar `.maintenance`, tirar `disabled_commands`, A de volta. Pedido novo tem de ser levado no banco |
| L28 | Postfix desligado porque todo `wp_mail()` do Atacado sai pela API do Brevo | - | Se o MMF usa `mail()`: instalar SMTP por API/porta 587 ANTES do cutover. Não religar o Postfix sem o Ricardo |
| L29 | Desempenho: home 0,10 s com o Breeze direto no IP; nada mais foi medido antes/depois | - | Medir TTFB (`curl -w`) de home, categoria e produto no antigo ANTES, várias amostras, para comparar |

---

## 4. Runbook reaproveitável

Os comandos são MODELOS reconstruídos do que foi feito (o histórico guarda o que, não cada linha digitada). `<...>` = preencher. Tudo que escreve pede confirmação do Ricardo.

### Fase 0 - Inventário do antigo (só leitura)

```bash
ssh <CLOUDWAYS_SSH_USER>@<CLOUDWAYS_SSH_HOST> 'cd <CLOUDWAYS_APP_PATH> && \
  wp core version && wp core is-installed --network; \
  wp option get siteurl && wp option get home; \
  wp plugin list --fields=name,status,version && wp theme list; \
  wp config list --fields=name; wp config get table_prefix; \
  php -v | head -1; php -m; \
  wp db size --tables --human-readable | tail -25; \
  wp db query "SELECT ENGINE, COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() GROUP BY ENGINE"; \
  wp db query "SELECT VERSION()"; \
  wp cron event list --fields=hook,next_run_relative,recurrence; \
  du -sh . wp-content/uploads wp-content/plugins wp-content/cache ../private_html 2>/dev/null; \
  find . -type f | wc -l; ls -la wp-content/*.php wp-content/mu-plugins 2>/dev/null; \
  ls -la .htaccess .user.ini wp-cli.yml 2>/dev/null; crontab -l 2>/dev/null'
# caminhos absolutos gravados no banco (L4)
wp db search '/home/' --all-tables --stats
wp db search 'cloudwaysapps.com' --all-tables --stats
```

Mais: `curl -sI` da home, de um produto e de `/wp-login.php` (cabeçalhos de referência), TTFB com várias amostras, zona da Cloudflare lida pela API (DNS, WAF, Cache Rules, Page Rules, Redirects, SSL).

**Pronto quando:** as perguntas da seção 7 estão respondidas e existe `docs/inventario-cloudways.md` no repo novo (sem segredo).

### Fase 1 - Site novo na Hostinger

1. Olhar antes (só leitura): `clpctl list`, `ls /home`, `nginx -T | grep -n server_name`, `ls /etc/php/*/fpm/pool.d/`, `free -h`, `df -h`, `ufw status`.
2. Criar site, usuário e banco pelo painel (ou `clpctl site:add:php` / `clpctl db:add`; conferir a sintaxe com `clpctl list`).
3. `private_html` em `/home/<usuário>/htdocs/private_html`, `chmod 700`.
4. Pool do PHP: `pm = dynamic`, limites iguais aos do MMF hoje. Extensões conferidas com `php<versão> -m`.
5. Vhost (pelo painel): negações da L13, `real_ip` da L9, `.git` negado. `nginx -t && systemctl reload nginx`.
6. Origin Certificate: chave e CSR gerados no servidor, certificado pedido pela API da Cloudflare (`POST /certificates`), instalado no site.
7. Backup: `/root/backup-lojasuplemento.sh` (copiar a ESTRUTURA do script do Atacado, sem editar o dele), cron do root às 07:00 UTC, log próprio.

**Pronto quando:** `curl -k --resolve <domínio>:443:187.127.37.86 https://<domínio>/` (da máquina do Ricardo) responde pelo site vazio, o Atacado segue 200 em home/carrinho/conta, e `systemctl --failed` está vazio.

### Fase 2 - Cópia de ensaio (antigo no ar, intocado)

```bash
# chave TEMPORÁRIA gerada no antigo, pública autorizada só no usuário novo
# DO servidor antigo:
rsync -a --info=stats2 \
  --exclude 'wp-content/cache/' --exclude 'wp-content/object-cache.php' \
  --exclude 'wp-content/advanced-cache.php' --exclude 'wp-content/breeze-config/' \
  --exclude 'wp-content/plugins/object-cache-pro/' \
  <CLOUDWAYS_APP_PATH>/ <usuário>@187.127.37.86:<PRODUCTION_APP_PATH>/
rsync -a <CLOUDWAYS_APP_PATH>/../private_html/ <usuário>@187.127.37.86:/home/<usuário>/htdocs/private_html/
mysqldump --single-transaction --quick --routines --triggers <banco> | gzip > ~/mmf-ensaio.sql.gz   # e scp

# no novo, como usuário do site:
zcat mmf-ensaio.sql.gz | wp db import -
wp config set DB_NAME <...>; wp config set DB_USER <...>; wp config set DB_PASSWORD <...>; wp config set DB_HOST 127.0.0.1
wp config set DISABLE_WP_CRON true --raw
wp config delete WP_REDIS_CONFIG; wp config delete WP_REDIS_DISABLED     # e o que mais for da Cloudways
# mu-plugin de ensaio: add_filter('pre_wp_mail','__return_true');
wp search-replace '<caminho antigo>' '/home/<usuário>/htdocs' --all-tables --dry-run   # depois sem --dry-run
wp plugin deactivate breeze && wp plugin activate breeze                 # se usar Breeze
```

**Pronto quando:** contagens iguais dos dois lados (`wp post list --post_type=shop_order` ou a tabela de pedidos, options, posts, users), `wp db check` ok, log do PHP vazio, sem crontab, e-mail bloqueado.

### Fase 3 - Validação pela cópia

`C:\Windows\System32\drivers\etc\hosts` do Ricardo: `187.127.37.86 <domínio>` e `www.<domínio>`. Em HTTPS (aviso de certificado é esperado). Checklist da seção 5, blocos funcional e segurança. Tirar a linha do `hosts` ao terminar.

**Pronto quando:** o Ricardo navegou e aprovou; Brevo/SMTP respondeu de dentro do servidor; loopback pela Cloudflare 200.

### Fase 4 - Cutover (o Ricardo escolhe a hora, anúncios pausados)

1. Antigo: cópia do `wp-cli.yml`, `disabled_commands: [cron]`, `.maintenance` (L15). Conferir 503.
2. `rsync` final SÓ de `wp-content/uploads/` e `private_html/` (não o `wp-config.php`). Dump final, import.
3. Novo: refazer o `search-replace` de caminho (L4), `object-cache-pro` fora, eventos `objectcache_*` apagados, cache zerado, **mu-plugin de ensaio apagado**, crontab do usuário (`2-59/5 * * * * cd <raiz> && wp cron event run --due-now >> ~/logs/cron/wp-cron.log 2>&1`).
4. Conferir: último pedido e contagens idênticos nos dois lados.
5. Cloudflare, pela API (`curl -4`): registros A de `@` e `www` para `187.127.37.86`, proxied. Conferir se há AAAA apontando para o antigo.
6. Acompanhar ~2 min até só o novo responder.

**Pronto quando:** home/produto/carrinho/conta 200 pelo domínio público, primeiro cron rodou, log do PHP vazio, nenhum 5xx no Nginx, cron do antigo recusando, pedido de teste real do Ricardo pago e com e-mail recebido.

### Fase 5 - Pós-migração (mesmo dia)

Backup rodado à mão e restauração testada em banco de rascunho; `PRODUCTION_SSH_*` do `production.env` apontando para o novo; chave temporária apagada dos dois lados; webhook de gateway conferido no painel do gateway; seção do histórico escrita.

### Fase 6 - Monitoramento (72 h) e desligamento

`tail` de `~/logs/php/` e `~/logs/nginx/`, `/var/log/backup-lojasuplemento.log` com uma linha `ok` por dia, Search Console sem pico de erro, Atacado sem mudança de TTFB. Depois de 72 h: seção 1b, item de desativar.

### Fase 7 - Troca de domínio para lojasuplemento.com.br (bloco SEPARADO, ~15 dias depois) [SUPOSIÇÃO inteira]

Não foi feito no Atacado. Esboço para planejar no workspace novo:

1. Zona `lojasuplemento.com.br` na Cloudflare, proxied, Full (strict), Origin Certificate próprio, regras de WAF copiadas.
2. Vhost atendendo os dois nomes; backup do banco.
3. `wp search-replace 'meumundofit.com.br' 'lojasuplemento.com.br' --all-tables --skip-columns=guid --dry-run` e ler o relatório ANTES. O WP-CLI trata dado serializado; SQL `REPLACE` na mão corrompe. Cuidado com e-mails `@meumundofit.com.br` (não trocar sem decidir) e com URL escapada em JSON (`https:\/\/`).
4. `WP_HOME`/`WP_SITEURL` se estiverem no wp-config; cache zerado; permalinks regravados.
5. 301 do domínio velho inteiro, caminho a caminho (Single Redirect na Cloudflare ou bloco no vhost), mantido por no mínimo 1 ano. Domínio velho continua registrado.
6. Fora do servidor: Search Console (propriedade nova + Mudança de endereço), GA4 (URL do fluxo), Merchant (site reivindicado, feed), Google Ads (URLs finais), pixels e verificação de domínio, webhooks e URLs de retorno dos gateways, login social (URIs de redirecionamento do OAuth), domínio remetente do e-mail (SPF, DKIM, DMARC), ERP/Bling, transportadoras, Reclame Aqui, perfil do Google.
7. No repo do ATACADO (tarefa de lá, não do workspace novo): o schema cita o Meu Mundo Fit como `parentOrganization`.

### Rollback

- **Antes do cutover:** nada a desfazer, o antigo nunca foi tocado. Apagar o site novo se quiser.
- **Depois do cutover, sem pedido novo:** apagar `.maintenance`, restaurar o `wp-cli.yml`, A de volta para o IP da Cloudways. Minutos.
- **Depois de entrar pedido no novo:** o mesmo, mais levar os pedidos novos no banco. Decisão do Ricardo.

---

## 5. Checklist de validação final

**Funcional**
- [ ] Home, categoria, produto simples e variável, busca
- [ ] Carrinho, cálculo de frete, cupom
- [ ] Checkout até a tela de pagamento em cada gateway ativo; pedido real pago (Ricardo)
- [ ] Login, cadastro, recuperação de senha, login social se houver
- [ ] Formulários (contato, newsletter)
- [ ] E-mail de pedido chegando; remetente e SPF/DKIM passando
- [ ] wp-admin: editar produto, subir imagem, atualizar plugin
- [ ] Cron: `wp cron event list` sem evento atrasado; log do cron crescendo
- [ ] Webhook do gateway com entrega 200 no painel do gateway
- [ ] Integração de estoque/ERP escrevendo

**Desempenho**
- [ ] TTFB de home, categoria e produto, várias amostras, contra o medido no antigo
- [ ] Cache de página servindo (cabeçalho do plugin de cache) e NÃO servindo carrinho/checkout/conta/logado
- [ ] `free -h` e carga do servidor com os dois sites; TTFB do Atacado igual a antes

**SEO**
- [ ] `robots.txt` idêntico ao antigo; sitemap 200 e com as mesmas URLs
- [ ] Canonical, `<title>` e meta robots iguais em 5 páginas de amostra (diff do HTML do antigo contra o novo)
- [ ] Redirects 301 que existiam (`.htaccess`, plugin de redirect) respondendo igual
- [ ] `http://` -> `https://` e `www` -> raiz (ou o inverso) como antes
- [ ] 404 devolve 404; Search Console sem pico nas 72 h

**Segurança**
- [ ] 403 em `/wp-config.php`, `/.git/`, `*.sql`, `*.log`, `*.bak`, PHP em `/wp-content/uploads/`
- [ ] `xmlrpc.php` como estava no antigo (decidir: bloquear se nada usa)
- [ ] Cabeçalhos comparados com o antigo (`X-Content-Type-Options`, `X-Frame-Options`)
- [ ] Arquivos do site com dono `<usuário>:<usuário>`; `private_html` 700; `/home/atacado` inacessível ao usuário novo
- [ ] Usuário de banco só enxerga o próprio banco (`SHOW GRANTS`)
- [ ] `wp user list --role=administrator`: só gente conhecida
- [ ] IP real do visitante num pedido de teste (não uma faixa da Cloudflare)
- [ ] Acesso direto ao IP por HTTP/HTTPS de fora da Cloudflare não responde

**Backup e monitoramento**
- [ ] Backup rodou, está no Drive, restauração testada (contagem de tabelas e pedidos)
- [ ] mu-plugin de ensaio apagado; linha do `hosts` removida; chave temporária apagada
- [ ] Atacado: backup das 06:30 UTC com `ok` no dia seguinte

---

## 6. Arquivos para o novo workspace

### 6.1 `CLAUDE.md`

```markdown
# CLAUDE.md - Loja Suplemento (hoje Meu Mundo Fit)

> Indice do projeto. Historico em `docs/historico/NN-titulo.md`, uma secao por bloco
> de trabalho (o que mudou, o que foi medido, o que ficou aberto).
> Plano da migracao: `_plan/handoff-migracao.md`. Ler antes de qualquer acao.

## 1. O negocio

- Site: https://meumundofit.com.br (WordPress/WooCommerce). Vai virar https://lojasuplemento.com.br cerca de 15 dias depois da migracao.
- Dono/operador: Ricardo Delfino. Trabalha em portugues. Valida no navegador ele mesmo.
- E loja no ar: downtime ou bug no checkout e prejuizo direto.
- Como trabalhar: perguntar quando a decisao e de negocio; medir antes de afirmar; uma mudanca por vez; nunca usar travessao, so hifen.

## 2. Estado atual (preencher e manter)

| | |
|---|---|
| Fase | Migracao Cloudways -> Hostinger, Fase 0 (inventario) |
| Origem | Cloudways, servidor proprio do MMF (`CLOUDWAYS_*` em `infra/production.env`) |
| Destino | Hostinger KVM4 Sao Paulo, 187.127.37.86, Ubuntu 26.04, CloudPanel (so Nginx: `.htaccess` nao vale), MariaDB 11.8, PHP por site |
| Usuario / raiz | `lojasuplemento`, `/home/lojasuplemento/htdocs/<dominio>` (confirmar na Fase 1) |
| Privados | `/home/lojasuplemento/htdocs/private_html` |
| CDN | Cloudflare, proxy SEMPRE ligado, SSL Full (strict), Origin Certificate |
| Cache, e-mail, gateways, cron | preencher com o inventario |

## 3. O servidor e COMPARTILHADO com o Atacado Suplemento

O atacadosuplemento.com.br e a renda principal do dono e mora no mesmo VPS.

**NUNCA tocar, ler para copiar segredo ou alterar:**
- `/home/atacado/` (qualquer coisa), o banco `atacado` e o usuario de banco dele
- crontab do usuario `atacado`, `/root/backup-atacado.sh`, `/home/backup/atacado/`, `gdrive:backup-atacado/`
- vhost e pool PHP-FPM de `atacadosuplemento.com.br`
- `/etc/apt/apt.conf.d/52atacado-unattended`, `/etc/mysql/mariadb.conf.d/110-atacado.cnf`, `/etc/ssh/sshd_config.d/00-atacado.conf`, `/etc/needrestart/conf.d/atacado.conf`, `/etc/systemd/system/apt-daily-upgrade.timer.d/atacado.conf`
- `nginx.conf` e includes globais, configuracao do rclone (o remote `gdrive` se USA, nao se reconfigura)
- o repo `ricardodelfino/atacado`, a zona `atacadosuplemento.com.br` na Cloudflare, as campanhas do Atacado no Google Ads (a conta e a mesma)

Ler configuracao do Atacado como MODELO (ex.: `cat` do script de backup, do pool, `nginx -T`) e permitido. Arquivo novo de servidor leva `lojasuplemento` no nome.

**So com confirmacao explicita do Ricardo, a cada vez:**
- qualquer comando como `root@` que escreva
- `systemctl restart|stop` de qualquer servico, `reboot`, `apt upgrade/install`, atualizar o CloudPanel
- `ufw` (qualquer regra), reabilitar Postfix/Varnish/Memcached/ProFTPD
- `systemctl reload nginx|php*-fpm` (sempre depois de `nginx -t` / `php-fpm -t`)
- mudar DNS, SSL ou regra na Cloudflare; purgar cache
- `wp search-replace` sem `--dry-run`, `wp db import/reset/drop`, `DROP`/`DELETE`/`TRUNCATE`
- `rm -rf`, `rsync --delete`, `chown/chmod -R` fora de `/home/lojasuplemento`
- por o site antigo em manutencao, ligar crontab, apagar o mu-plugin de ensaio
- `git push` (quando houver deploy, push na `main` e deploy)

**Proibido sempre:** `systemctl restart mariadb` sem o Ricardo olhando; `nginx -s stop`; comando com curinga que alcance `/home/*` ou todos os bancos; imprimir, colar em chat ou commitar segredo.

## 4. Regras

- Segredo so em `infra/production.env` e `infra/.secrets/` (gitignored). Carregar com `node --env-file=infra/production.env`, nunca imprimir o arquivo.
- `wp-config.php`: nao abrir. `wp config get|set <chave>` e `wp config list --fields=name`.
- Nao largar arquivo PHP de teste na raiz web.
- Token da Cloudflare: so por IPv4 (`curl -4`). O IP do Ricardo pode estar em "allow": regra de WAF nao se testa da maquina dele.
- A copia de ensaio tem banco de verdade: sem crontab e com e-mail bloqueado ate o cutover.
- Escrita pelo WP-CLI e CRUD do WooCommerce, nao SQL direto em tabela do Woo.
- Vhost se muda pelo painel do CloudPanel (ele reescreve o arquivo).
- Protecao que dependia de `.htaccess` nao existe aqui: arquivo sensivel vai para `private_html`.
- Teste de interacao (clicar, comprar), nao de presenca no HTML. Tempo so vale com varias amostras.
- Conferir o Atacado (home, carrinho, conta = 200) depois de qualquer mudanca no servidor.
- Rascunho e relatorio nunca dentro de pasta que vai para o servidor.

## 5. Acessos

SSH: `lojasuplemento@187.127.37.86` (dia a dia), `root@187.127.37.86` (so setup, com confirmacao). So chave. WP-CLI: `cd <raiz> && wp ...`. CloudPanel em `:8443` (so o IP do Ricardo). Nomes das variaveis em `.env.example`.

## 6. Pendencias abertas

| item | origem |
|---|---|
| Responder as perguntas da secao 7 do handoff | handoff |
| Troca de dominio para lojasuplemento.com.br (Fase 7) | handoff |

## 7. Mapa do historico

| assunto | secoes |
|---|---|
| (vazio) | |
```

### 6.2 `.env.example` (copiar para `infra/production.env` e preencher)

```dotenv
# --- Site (por site: valores NOVOS, nunca os do Atacado) ---
PRODUCTION_URL=
PRODUCTION_SSH_HOST=
PRODUCTION_SSH_USER=
PRODUCTION_SSH_PORT=
PRODUCTION_APP_PATH=
PRODUCTION_WORDPRESS_ADMIN_URL=
PRODUCTION_WORDPRESS_ADMIN_EMAIL=
PRODUCTION_WORDPRESS_ADMIN_USERNAME=
PRODUCTION_WORDPRESS_ADMIN_PASSWORD=

# --- Hostinger: servidor (compartilhado, copiar do production.env do Atacado) ---
HOSTINGER_SSH_HOST=
HOSTINGER_SSH_ROOT_USER=
HOSTINGER_CLOUDPANEL_URL=
HOSTINGER_CLOUDPANEL_ADMIN_USERNAME=
HOSTINGER_CLOUDPANEL_ADMIN_PASSWORD=

# --- Hostinger: este site (gerar no CloudPanel) ---
HOSTINGER_SITE_USER=
HOSTINGER_SITE_USER_PASSWORD=
HOSTINGER_APP_PATH=
HOSTINGER_DB_NAME=
HOSTINGER_DB_USER=
HOSTINGER_DB_PASSWORD=

# --- Cloudways: origem (apagar depois do cancelamento) ---
CLOUDWAYS_SSH_HOST=
CLOUDWAYS_SSH_USER=
CLOUDWAYS_SSH_PORT=
CLOUDWAYS_APP_PATH=
CLOUDWAYS_DB_NAME=

# --- Cloudflare (token NOVO, so as zonas deste site; usar com curl -4) ---
CF_ACCOUNT_ID=
CF_API_TOKEN=
CF_ZONE_ID=
CF_ZONE_ID_LOJASUPLEMENTO=

# --- E-mail transacional (se o site usar chave de API fora do banco) ---
BREVO_API_KEY=
```

### 6.3 `.gitignore`

```gitignore
# OS e editor
.DS_Store
Thumbs.db
*.code-workspace
.vscode/
.idea/

# Segredos (NUNCA commitar)
*.env
.env*
!.env.example
wp-config.php
infra/.secrets/
*service-account*.json
client_secret*.json
*-credentials.json
*.pem
*.p12
*.key
*.crt
*.csr
id_rsa*
id_ed25519*

# Dados do site (nunca no git)
*.sql
*.sql.gz
*.tar
*.tar.gz
*.zip
uploads/
/dump_*
/backup*/

# Rascunho e temporario
/scratch/
/scratch*
*.log
*.tmp
cookies.txt
node_modules/

# Gerados
**/*.min.css
**/*.min.js
```

### 6.4 Primeiro prompt

```text
Voce vai migrar o site Meu Mundo Fit (WooCommerce) de um servidor da Cloudways para um VPS da Hostinger que JA esta em producao com outro site meu, o atacadosuplemento.com.br. Esse outro site e minha renda principal e nao pode ser afetado.

Leia, nesta ordem, antes de qualquer comando:
1. CLAUDE.md (regras e o que nunca tocar)
2. _plan/handoff-migracao.md (o que aconteceu na migracao do Atacado, runbook e licoes)
3. .env.example (nomes das variaveis; os valores estao em infra/production.env, que voce carrega sem imprimir)

Hoje faca SO a Fase 0 do runbook, tudo em modo leitura:
- inventario do servidor antigo (Cloudways) pelo SSH e WP-CLI
- leitura da zona na Cloudflare pela API
- leitura do estado do servidor da Hostinger (sem escrever nada)

Entregue docs/inventario-cloudways.md (sem nenhum segredo) com: versoes, plugins, tema, tamanho de banco e arquivos, cron, como o e-mail sai, gateways, caminhos absolutos gravados no banco, regras de .htaccess que vao deixar de valer no Nginx, e a lista do que difere do Atacado. Responda as perguntas da secao 7 do handoff que o inventario conseguir responder e me devolva as que so eu sei.

Nao crie site, banco nem usuario, nao copie arquivo e nao mude DNS nesta sessao. Pare e me mostre o inventario e o plano da Fase 1 para eu aprovar.
```

---

## 7. Riscos e diferenças

### O que provavelmente difere no MMF [SUPOSIÇÃO, salvo indicação]

| tema | no Atacado [FATO] | risco no MMF |
|---|---|---|
| Código | tema e plugin próprios, versionados, com testes | provavelmente tema e plugins de terceiros, sem repo. O repo novo começa só com infra e docs |
| IP do visitante | plugin próprio resolve | precisa de `real_ip` no vhost (L9). **Maior risco técnico** |
| E-mail | Brevo por API | se for `mail()`, não sai (Postfix desligado). Se for add-on de SMTP da Cloudways, deixa de existir |
| Stack de origem | Lightning (só Nginx) | se for Hybrid, o `.htaccess` inteiro some (redirects, bloqueios) |
| Cache | Breeze | pode ser Breeze + Varnish da Cloudways, ou outro plugin. Varnish não existe no destino |
| Object cache | saiu | idem; se o MMF depende de Redis para aguentar, medir sem ele no ensaio |
| PHP | 8.4 | pode exigir versão mais antiga (o CloudPanel tem de 7.1 a 8.5). Não subir versão junto com a migração |
| Banco | 63 tabelas InnoDB, 236 MB | MyISAM, prefixo diferente de `wp_`, tabelas gigantes de log/Action Scheduler |
| Volume | 3 GB, 87 mil arquivos | desconhecido; define a janela |
| Recursos | sozinho no VPS | dois pools dividindo 16 GB; o do Atacado tem 40 filhos de até 512M |
| Plugins de segurança | nenhum | Wordfence e afins guardam caminho absoluto (`.user.ini`, `auto_prepend_file`) e regras por IP |
| Google Ads | conta compartilhada | pausar só as campanhas do MMF; conversão do MMF vem do import do GA4 |
| Domínio | não mudou | muda em 15 dias: a parte de maior risco de SEO e não foi ensaiada |
| WAF | 5 regras afinadas, bots verificados liberados | a zona do MMF pode ter regra bloqueando bot bom ou o ASN da Hostinger |

### Recomendação de nomes (decisão do Ricardo)

Usuário Linux, banco e pastas com o nome FINAL (`lojasuplemento`) desde já, porque caminho absoluto acaba gravado no banco e em arquivos de cache (L4, L6): o caminho não pode mudar na troca de domínio. Site no CloudPanel criado como `lojasuplemento.com.br`, com `meumundofit.com.br` e `www` acrescentados ao `server_name` do vhost. **[SUPOSIÇÃO]** não testei o CloudPanel com domínio extra no vhost; se ele atrapalhar, criar o site como `meumundofit.com.br` e aceitar essa pasta para sempre. O que importa é a pasta não mudar depois.

### Verificar na Cloudways ANTES de começar

- [ ] Stack (Hybrid ou Lightning), versão do PHP e do banco
- [ ] Conteúdo do `.htaccess` e do `.user.ini`
- [ ] Como o e-mail sai (plugin, add-on, `mail()`)
- [ ] Cron do painel e `crontab -l`
- [ ] Drop-ins e mu-plugins em `wp-content/`
- [ ] Gateways ativos, onde guardam certificado/arquivo
- [ ] Tamanho do banco, das maiores tabelas e de `uploads`
- [ ] Multisite? Mais de um app no mesmo servidor?
- [ ] Pedidos por dia e horário de menor movimento

### Perguntas para o Ricardo

1. A zona `meumundofit.com.br` está na mesma conta da Cloudflare do Atacado? Em que plano?
2. `lojasuplemento.com.br` já está registrado? Já é zona na Cloudflare?
3. O MMF é WooCommerce com quais gateways? Algum usa certificado em arquivo (como o Inter)?
4. Quem manda o e-mail da loja? Mesma conta Brevo do Atacado?
5. Tema e plugins: algum é código próprio que deva ir para o repo, ou tudo é de terceiros atualizado pelo wp-admin?
6. Há ERP/Bling, marketplace ou transportadora integrada com lista de IP ou URL de retorno?
7. Pedidos por dia e melhor janela para o cutover?
8. Aceita os nomes propostos (usuário `lojasuplemento`, site já com o domínio final)?
9. O workspace novo pode usar `root@` no setup, ou você prefere executar você mesmo os passos de root que eu listar?
10. Na troca de domínio: os e-mails `@meumundofit.com.br` continuam? O domínio velho fica redirecionando para sempre?
11. O backup do MMF pode ir para o mesmo Drive, em pasta própria?

---

## O que ainda falta saber (curto)

- Tudo sobre o servidor do MMF: nunca o acessei. Stack, PHP, plugins, tamanho, cron e e-mail são suposição até a Fase 0.
- Se a zona do MMF está na mesma conta da Cloudflare e o que há de regras nela.
- Se o CloudPanel aceita bem um site com dois domínios no vhost (recomendação de nomes).
- Os comandos exatos de `clpctl` nesta versão do CloudPanel (conferir com `clpctl list`).
- Como o Breeze trata cookies de sessão (pendência aberta do próprio Atacado, seção 89).
- Webhooks de gateway chegando depois de migrar: não foi conferido nem no Atacado.
- Memória somada dos dois pools do PHP sob carga: não medida.

---

## Plano que o Claude Code do workspace novo deve seguir

Ordem fixa. Cada fase termina com relatório e PARA para aprovação do Ricardo. Detalhe e comandos: seção 4.

| fase | o que faz | escreve onde | portão para seguir |
|---|---|---|---|
| 0. Inventário | lê Cloudways, Cloudflare e Hostinger | só `docs/inventario-cloudways.md` no repo | perguntas da seção 7 respondidas |
| 1. Site novo | site, usuário, banco, pool, vhost (`real_ip`, negações), Origin Certificate, backup | Hostinger, só recursos `lojasuplemento` | site vazio responde por `--resolve`; Atacado 200; `systemctl --failed` vazio |
| 2. Ensaio | rsync e dump do antigo, wp-config por `wp config`, cron fora, e-mail bloqueado, search-replace de caminho | só o site novo | contagens iguais, log do PHP vazio |
| 3. Validação | Ricardo navega pelo `hosts`; checklist da seção 5 | nada | aprovação do Ricardo, e-mail e loopback testados |
| 4. Cutover | manutenção no antigo, delta, dump final, ajustes, crontab, registros A | antigo (manutenção), novo, DNS | pedido real pago, cron rodando, zero 5xx |
| 5. Pós | backup e restauração testados, env apontando para o novo, chave temporária apagada, histórico | servidor e repo | checklist da seção 5 completo |
| 6. 72 h | observar logs, backup, Search Console, TTFB do Atacado | nada | Ricardo cancela a Cloudways |
| 7. Domínio novo | bloco próprio, plano próprio, ensaio próprio | - | só depois da Fase 6 fechada |

Regras de execução: nada de melhoria junto (Redis, troca de versão do PHP, limpeza, deploy por CI ficam para depois); todo passo que escreve é confirmado; depois de cada mudança no servidor, conferir o Atacado; nenhum segredo em arquivo versionado, em commit ou no chat.

## Verificação deste pacote

O pacote só é lido. A prova é a Fase 0 no workspace novo: se o inventário sair sem o Claude novo precisar perguntar "onde fica X no servidor" ou "como vocês fizeram Y", o handoff está completo; cada pergunta dessas vira uma linha a acrescentar aqui.
