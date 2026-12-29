# Vhost da Loja Suplemento (arquivo do Nginx + modelo do CloudPanel, site id 4).
# Repo lojasuplemento: infra/servidor.md.
#   python3 patch-vhost-loja.py observar   negacoes + /midia/ + AOP so pedindo o certificado
#   python3 patch-vhost-loja.py exigir     idem, sem o certificado da zona lojasuplemento: 403
#   python3 patch-vhost-loja.py desligar   idem, sem AOP
import sqlite3, shutil, time, re, subprocess, sys

DB = '/home/clp/htdocs/app/data/db.sq3'
SITE = 4
F = '/etc/nginx/sites-enabled/lojasuplemento.com.br.conf'
CA = '/etc/nginx/ssl-certificates/lojasuplemento-origin-pull-ca.crt'
UP = '/home/atacado/htdocs/atacadosuplemento.com.br/wp-content/uploads/'

DENY = r'''  # LOJA: negacoes (as mesmas do Atacado)
  location = /wp-config.php { deny all; }
  location ~* \.(log|sql|bak)$ { deny all; }
  location ~* ^/wp-content/uploads/.*\.php$ { deny all; }
  location ~* ^/wp-content/uploads/(feeds|woocommerce_uploads|wc-imports|wc-logs)/ { deny all; }
  # LOJA: fotos do catalogo, lidas da pasta do Atacado (mestre), so imagem, so leitura
  location ^~ /midia/ {
    location ~* "^/midia/((?:\d{4}/\d{2}/)?[^/]+\.(?:jpe?g|png|gif|webp|avif))$" {
      alias ''' + UP + r'''$1;
      add_header Access-Control-Allow-Origin "*";
      expires max;
      access_log off;
    }
    return 404;
  }
  # LOJA: fim

'''
HDR = '''  # LOJA: sem o global_settings do CloudPanel (igual ao Atacado)
  add_header X-Content-Type-Options nosniff;
  add_header X-Frame-Options SAMEORIGIN;'''

INI, FIM = '  # LOJA: Authenticated Origin Pulls\n', '  # LOJA: fim AOP\n'
OBSERVAR = INI + f'''  ssl_client_certificate {CA};
  ssl_verify_client optional_no_ca;
  location = /__aop {{ return 200 "$ssl_client_verify\\n"; }}
''' + FIM
EXIGIR = INI + f'''  ssl_client_certificate {CA};
  ssl_verify_client optional;
  set $as_aop $ssl_client_verify;
  if ($realip_remote_addr = 127.0.0.1) {{ set $as_aop SUCCESS; }}
  if ($as_aop != SUCCESS) {{ return 403; }}
''' + FIM
BLOCO = re.compile(re.escape(INI) + r'.*?' + re.escape(FIM), re.S)
ANCORA = re.compile(r'^(  (?:ssl_certificate [^\n]+|\{\{ssl_certificate\}\})\n)', re.M)


def base(s):
    if '# LOJA: negacoes' in s:
        return s
    a = '  location ~/\\.git {'
    assert s.count(a) == 1, 'ancora .git'
    assert s.count('  include /etc/nginx/global_settings;') == 1, 'ancora global_settings'
    return s.replace(a, DENY + a).replace('  include /etc/nginx/global_settings;', HDR)


def patch(s, novo):
    s = BLOCO.sub('', base(s))
    if novo is None:
        return s
    assert len(ANCORA.findall(s)) == 2, 'esperava 2 blocos com ssl_certificate'
    return ANCORA.sub(lambda m: m.group(1) + novo, s)


modo = sys.argv[1]
novo = {'observar': OBSERVAR, 'exigir': EXIGIR, 'desligar': None}[modo]
ts = time.strftime('%Y%m%d-%H%M%S')
shutil.copy(DB, DB + '.bak-' + ts)
shutil.copy(F, '/root/vhost-loja.bak-' + ts)
antes = open(F).read()
depois = patch(antes, novo).replace('max_execution_time=60;', 'max_execution_time=300;').replace('max_input_time=60;', 'max_input_time=300;')
open(F, 'w').write(depois)
if subprocess.run(['nginx', '-t']).returncode != 0:
    open(F, 'w').write(antes)
    sys.exit('nginx -t falhou: arquivo restaurado, nada mudou')
c = sqlite3.connect(DB)
t = c.execute('select vhost_template from site where id=?', (SITE,)).fetchone()[0]
c.execute('update site set vhost_template=? where id=?', (patch(t, novo), SITE))
c.execute('update php_settings set max_execution_time=300, max_input_time=300 where site_id=?', (SITE,))
c.commit()
subprocess.run(['systemctl', 'reload', 'nginx'], check=True)
print('ok', modo, 'backup em /root/vhost-loja.bak-' + ts)
