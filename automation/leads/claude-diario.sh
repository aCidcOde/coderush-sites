#!/bin/bash
# [Analise diaria de leads — Claude Code no cron deste servidor]
# @since 2026-12-03
# Usuario: "poe uma breve analise de IA, ai voce faz um loop pra todo dia ler o
# comportamento do cliente e nos avisar". Mesmo esquema do blog-bot (claude -p na
# assinatura do usuario, sem chave de API, sem IA paga):
#   1. analise-exporta.php (container, uid 82) -> comportamento dos leads ativos, SEM
#      nome/telefone/e-mail/mensagem
#   2. claude -p com o roteiro claude/analise-diaria.md -> JSON (analise, temperatura,
#      proximo passo, prioridade, resumo do dia); sem ferramenta nenhuma
#   3. analise-importa.php (container, uid 82) -> grava no lead e manda o resumo pro
#      e-mail que recebe os leads
# Cron do root: 45 7 * * *  (o crontab roda em America/Sao_Paulo)
# Ensaio sem gravar nem mandar: claude-diario.sh --ensaio
set -euo pipefail

REPO=/data/coderush-sites
CLAUDE_BIN=${CLAUDE_BIN:-/root/.local/bin/claude}
NODE_BIN_DIR=${NODE_BIN_DIR:-/root/.nvm/versions/node/v22.21.1/bin}
LOG_DIR=/var/log/leads-claude
export PATH="$NODE_BIN_DIR:/usr/local/bin:/usr/bin:/bin"
export TZ=America/Sao_Paulo
export HOME=${HOME:-/root}

ENSAIO=0
SUF=""
if [ "${1:-}" = "--ensaio" ]; then ENSAIO=1; SUF="-ensaio"; fi
DATA=$(date +%F)
mkdir -p "$LOG_DIR"
# (com set -e, "$( [ ... ] && echo )" numa atribuicao derrubava o script fora do ensaio)
LOG="$LOG_DIR/$DATA$SUF.log"
exec >>"$LOG" 2>&1
echo "=== $(date -Is) inicio (ensaio=$ENSAIO)"

exec 9>/var/lock/leads-claude-diario.lock
if ! flock -n 9; then
  echo "outra rodada em andamento — saindo"
  exit 0
fi

TMP=$(mktemp -d /var/tmp/leads-claude-XXXXXX)
trap 'rm -rf "${TMP:?}"' EXIT
PHP_APP=(docker exec -i -u 82 coderush-app php)

falhar() {
  echo "FALHA: $1"
  [ "$ENSAIO" = 1 ] || "${PHP_APP[@]}" /var/www/html/automation/leads/analise-importa.php "--falha=$1" || true
  exit 1
}

"${PHP_APP[@]}" /var/www/html/automation/leads/analise-exporta.php >"$TMP/entrada.json" || falhar "exportacao dos leads falhou"
QTD=$(node -e 'const j=JSON.parse(require("fs").readFileSync(process.argv[1],"utf8"));process.stdout.write(String(j.leads_ativos.length))' "$TMP/entrada.json") \
  || falhar "exportacao nao e JSON valido"
echo "leads ativos: $QTD"
if [ "$QTD" = 0 ]; then
  echo "nenhum lead ativo — nada a analisar"
  exit 0
fi

# o JSON tem & e | (quebram o sed): troca os marcadores em node
PROMPT=$(node -e '
  const fs = require("fs");
  const j = JSON.parse(fs.readFileSync(process.argv[2], "utf8"));
  process.stdout.write(fs.readFileSync(process.argv[1], "utf8")
    .replace("{{HOJE}}", j.hoje).replace("{{DADOS}}", JSON.stringify(j, null, 1)));
' "$REPO/automation/leads/claude/analise-diaria.md" "$TMP/entrada.json")

set +e
cd "$TMP"
timeout 15m "$CLAUDE_BIN" -p "$PROMPT" \
  --model opus \
  --permission-mode dontAsk \
  --output-format json </dev/null >"$TMP/claude.json"
RC=$?
set -e
echo "claude saiu com $RC"
[ "$RC" = 0 ] || falhar "claude -p saiu com codigo $RC (timeout = 124)"

# resultado: so o JSON (tira cerca de codigo se vier)
node -e '
  const fs = require("fs");
  const r = String(JSON.parse(fs.readFileSync(process.argv[1], "utf8")).result || "");
  const t = r.slice(r.indexOf("{"), r.lastIndexOf("}") + 1);
  const j = JSON.parse(t);
  if (!Array.isArray(j.leads)) throw new Error("sem leads");
  fs.writeFileSync(process.argv[2], JSON.stringify(j));
' "$TMP/claude.json" "$TMP/saida.json" || falhar "resposta do Claude nao e o JSON esperado"
cp "$TMP/saida.json" "$LOG_DIR/$DATA$SUF-saida.json"

if [ "$ENSAIO" = 1 ]; then
  echo "ensaio: nada gravado; saida em $LOG_DIR/$DATA-ensaio-saida.json"
  cat "$TMP/saida.json"; echo
  exit 0
fi

"${PHP_APP[@]}" /var/www/html/automation/leads/analise-importa.php <"$TMP/saida.json" || falhar "importacao da analise falhou"
echo "=== $(date -Is) fim"
