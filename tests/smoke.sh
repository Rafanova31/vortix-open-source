#!/bin/sh
set -e
cd "$(mktemp -d)"
node "$1/skills/vitrine-audit/scripts/init-audit.mjs" --loja "Loja Teste"
node "$1/skills/vitrine-audit/scripts/check-audit.mjs" auditoria-loja-teste
node "$1/skills/vitrine-audit/scripts/build-report.mjs" auditoria-loja-teste
node "$1/skills/vitrine-audit/scripts/pack-audit.mjs" auditoria-loja-teste
test -f auditoria-loja-teste/REPORT.html
test -f auditoria-loja-teste-handoff/BUILD.md
echo "smoke ok"
