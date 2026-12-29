#!/usr/bin/env bash
# Publica theme/ em wp-content/themes/loja na Loja Suplemento, por SSH (chave do
# PC do Ricardo). O tema no servidor fica IGUAL ao do repo (o que saiu do git sai
# do servidor) e so o que esta COMMITADO sobe. Chamado pelo pre-push
# (.githooks/pre-push) e na mao: bash scripts/deploy-tema.sh
set -euo pipefail
cd "$(dirname "$0")/.."

for f in $(git ls-files 'theme/*.php'); do
	php -l "$f" >/dev/null || { echo "Erro de sintaxe em $f: deploy cancelado"; exit 1; }
	if [ "$(head -c3 "$f" | od -An -tx1 | tr -d ' ')" = "efbbbf" ]; then echo "$f com BOM: deploy cancelado"; exit 1; fi
done

DEST=/home/lojasuplemento/htdocs/lojasuplemento.com.br/wp-content/themes
git archive --format=tar HEAD theme | ssh lojasuplemento@187.127.37.86 "set -e; cd $DEST; rm -rf .loja-novo; mkdir .loja-novo; tar -x -C .loja-novo; rm -rf loja.velho; if [ -d loja ]; then mv loja loja.velho; fi; mv .loja-novo/theme loja; rm -rf .loja-novo loja.velho"
echo "Tema publicado (commit $(git rev-parse --short HEAD))."
