#!/usr/bin/env bash
# [Blog do SVD — post semanal escrito pelo Claude Code]
# @Author: Andre Gomes ( @acidcode )
# @since 2026-12-02
#
# POR QUE ISSO EXISTE: ate 02/12/2026 o post saia do GitHub Actions chamando
# IA paga (gpt-4o-mini, primeiro via OpenRouter, por algumas horas via OpenAI).
# O usuario cortou: "nao é vc q gera o conteudo? pq vc mesmo nao gera a imagem?
# [...] deixa tudo dentro do claude code". Agora o cron DESTE servidor chama o
# Claude Code (claude -p, na assinatura do usuario, sem chave de API):
#
#   1. worktree limpa de origin/main (nunca a pasta de producao: o deploy faz
#      reset --hard nela, e trabalho local nao commitado nao pode vazar pro post);
#   2. run.js --mode=pauta escolhe tema/angulo e grava o briefing;
#   3. o Claude le a pauta, escreve conteudo.json, desenha arte.svg, confere e
#      publica (claude/post-semanal.md — o roteiro dele);
#   4. este script confere o relatorio, commita SO o que o publish gera, empurra
#      (o push dispara o deploy) e manda o e-mail do relatorio.
#
# O Claude roda em --permission-mode dontAsk: so os comandos listados abaixo;
# qualquer outra coisa e negada sem travar a rodada esperando aprovacao.
#
# Uso: claude-semanal.sh            rodada real (cron: dias 1, 8, 15 e 22, 07h SP)
#      claude-semanal.sh --ensaio   tudo, menos publicar/commitar/e-mail; a
#                                   worktree fica pra conferir (caminho no log)
set -euo pipefail

REPO=/data/coderush-sites
SITE=sistemavendadireta
CLAUDE_BIN=${CLAUDE_BIN:-/root/.local/bin/claude}
NODE_BIN_DIR=${NODE_BIN_DIR:-/root/.nvm/versions/node/v22.21.1/bin}
EMAIL_PARA=${EMAIL_PARA:-acidkp@gmail.com}
LOG_DIR=/var/log/blog-claude
export PATH="$NODE_BIN_DIR:/usr/local/bin:/usr/bin:/bin"
export TZ=America/Sao_Paulo
export HOME=${HOME:-/root}

ENSAIO=0
[ "${1:-}" = "--ensaio" ] && ENSAIO=1
DATA=$(date +%F)
mkdir -p "$LOG_DIR"
# 03/12/2026: era "$DATA$([ "$ENSAIO" = 1 ] && echo -ensaio)" — com set -e, a atribuicao
# herda o codigo 1 do [ ] fora do ensaio e o script morria aqui, antes do log (o cron
# de 08/12 nao ia publicar nada e ninguem ia saber). So o ensaio funcionava.
SUF=""
if [ "$ENSAIO" = 1 ]; then SUF="-ensaio"; fi
LOG="$LOG_DIR/$DATA$SUF.log"
exec >>"$LOG" 2>&1
echo "=== $(date -Is) inicio (ensaio=$ENSAIO)"

exec 9>/var/lock/blog-claude-semanal.lock
if ! flock -n 9; then
  echo "outra rodada em andamento — saindo"
  exit 0
fi

WT=$(mktemp -d /var/tmp/blog-claude-XXXXXX)
limpar() {
  if [ "$ENSAIO" = 0 ]; then
    git -C "$REPO" worktree remove --force "$WT" >/dev/null 2>&1 || true
    rm -rf "${WT:?}"
    git -C "$REPO" worktree prune
  fi
}
trap limpar EXIT

enviar_email() { # $1 assunto, $2 arquivo do corpo
  [ "$ENSAIO" = 1 ] && return 0
  {
    printf 'From: Blog SVD (Claude Code) <contato@coderush.com.br>\n'
    printf 'To: %s\n' "$EMAIL_PARA"
    printf 'Subject: %s\n' "$1"
    printf 'Content-Type: text/plain; charset=UTF-8\n\n'
    cat "$2"
  } | msmtp -a hostinger "$EMAIL_PARA" || echo "AVISO: e-mail nao saiu"
}

falhar() { # $1 motivo
  echo "FALHA: $1"
  local corpo="$LOG_DIR/$DATA-email.txt"
  { echo "$1"; echo; echo "Log: $LOG"; [ -n "${RESUMO:-}" ] && { echo; echo "Claude:"; echo "$RESUMO"; }; } >"$corpo"
  enviar_email "[FALHA] Blog SVD $DATA" "$corpo"
  exit 1
}

git -C "$REPO" fetch -q origin main
git -C "$REPO" worktree add -q --detach "$WT" origin/main
ln -s "$REPO/node_modules" "$WT/node_modules"
cd "$WT"
echo "worktree: $WT ($(git rev-parse --short HEAD))"

DIR="automation/blog-bot/out/$SITE/$DATA"
node automation/blog-bot/run.js --mode=pauta --sites=$SITE --date="$DATA" || falhar "run.js --mode=pauta falhou"

if [ "$ENSAIO" = 1 ]; then
  MODO_FINAL=dry-run
  TITULO_PASSO_4="Conferir tudo (ENSAIO: nao publique)"
else
  MODO_FINAL=publish
  TITULO_PASSO_4="Publicar"
fi
PROMPT=$(sed -e "s|{{DATA}}|$DATA|g" -e "s|{{DIR}}|$DIR|g" -e "s|{{MODO_FINAL}}|$MODO_FINAL|g" \
  -e "s|{{TITULO_PASSO_4}}|$TITULO_PASSO_4|g" automation/blog-bot/claude/post-semanal.md)

set +e
timeout 50m "$CLAUDE_BIN" -p "$PROMPT" \
  --model opus \
  --permission-mode dontAsk \
  --allowedTools "Read" "Glob" "Grep" \
    "Edit(./$DIR/**)" "Write(./$DIR/**)" \
    "Bash(node automation/blog-bot/run.js *)" \
    "Bash(node automation/blog-bot/scripts/previa-arte.js *)" \
  --output-format json >"$LOG_DIR/$DATA-claude.json"
RC=$?
set -e
RESUMO=$(node -e 'try{const j=JSON.parse(require("fs").readFileSync(process.argv[1],"utf8"));process.stdout.write(String(j.result||""))}catch(e){}' "$LOG_DIR/$DATA-claude.json")
echo "claude saiu com $RC"
echo "$RESUMO"

if [ "$ENSAIO" = 1 ]; then
  echo "ensaio: nada publicado; arquivos em $WT/$DIR"
  exit 0
fi

[ "$RC" = 0 ] || falhar "claude -p saiu com codigo $RC (timeout = 124)"

RELATORIO="automation/blog-bot/reports/run-$DATA-publish.json"
[ -f "$RELATORIO" ] || falhar "o Claude nao chegou a publicar (sem $RELATORIO)"
node -e 'const r=JSON.parse(require("fs").readFileSync(process.argv[1],"utf8"));process.exit(r.ok&&r.sites.some(s=>s.ok&&s.publishResult&&s.publishResult.postPath)?0:1)' "$RELATORIO" \
  || falhar "relatorio do publish nao esta ok ($RELATORIO)"

# so o que vai pro ar: previas e PNG da arte ficam fora do commit (o SVG fica —
# e a fonte da arte; o PNG se refaz a partir dele)
rm -f "$DIR"/previa-* "$DIR"/*-arte.png automation/blog-bot/reports/run-"$DATA"-dry-run.json
git add -A -- sistemavendadireta "automation/blog-bot/out/$SITE" automation/blog-bot/reports
FORA=$(git status --porcelain | grep -vE '^\?\? node_modules$' | grep -vE '^[MADR ]  ' || true)
[ -z "$FORA" ] || echo "AVISO: alteracoes fora do commit (ignoradas): $FORA"
git diff --cached --quiet && falhar "publish ok mas nada mudou no disco"

TITULO=$(node -e 'const r=JSON.parse(require("fs").readFileSync(process.argv[1],"utf8"));const s=r.sites.find(x=>x.ok&&x.publishResult);const c=JSON.parse(require("fs").readFileSync(s.outputPath,"utf8"));process.stdout.write(c.content.headline)' "$RELATORIO")
git commit -q -m "feat(blog): post semanal do SVD — $TITULO

Escrito e ilustrado pelo Claude Code (automation/blog-bot/claude-semanal.sh).

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>"

for tentativa in 1 2 3; do
  if git push -q origin HEAD:main; then
    PUSH_OK=1
    break
  fi
  git fetch -q origin main && git rebase -q origin/main || falhar "rebase falhou antes do push"
done
[ "${PUSH_OK:-0}" = 1 ] || falhar "push falhou 3 vezes (commit $(git rev-parse --short HEAD) ficou so na worktree)"
echo "push ok: $(git rev-parse --short HEAD)"

BLOGBOT_OUTCOME=success COMMIT_OUTCOME=success RUN_ID="claude-$DATA" RUN_URL="$LOG" \
  node automation/blog-bot/scripts/build-email-summary.js >/dev/null
CORPO="$LOG_DIR/$DATA-email.txt"
{ echo "$RESUMO"; echo; echo "----"; cat automation/blog-bot/reports/last-email-body.txt; } >"$CORPO"
enviar_email "[OK] Blog SVD $DATA — $TITULO" "$CORPO"
echo "=== $(date -Is) fim"
