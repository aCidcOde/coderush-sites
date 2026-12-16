# Coderush Sites — Guidelines

Repositório multi-site (5 marcas) com blog escrito pelo Claude Code no cron deste servidor (sem IA paga, sem GitHub Actions). Trabalho direto na branch `main` — cada push dispara deploy webhook.

## Arquitetura do blog-bot

`automation/blog-bot/` gera posts editoriais. **Ativo hoje (2026-11-23): só `sistemavendadireta`** — decisão do usuário ("deixa só o sistemavendadireta"); os demais estão com `enabled: false` em `automation/blog-bot/config/sites.json` (reativar é trocar a flag). Dois tipos de destino:

**File-based** (escreve PHP/HTML local + atualiza home/blog index/sitemap, deploy via push):
- `sistemavendadireta` (Sistema Venda Direta) — **ativo**
- ~~`coderush`~~ e ~~`codafacil`~~ — pausados em 2026-08-05 (`enabled: false`)
- ~~`bfrintelligence`~~ (BFR Intelligence) — **desligado em 2026-11-23** (só o SVD segue gerando conteúdo; posts já publicados continuam no ar). Migrado de API pra file-based em 2026-08-05. Site estático no repo, posts em `/AAAA/MM/DD/slug/index.html` com template claro próprio (`conteudos/blog.css`, branch `isBfr` no publisher). Blog index é `conteudos/index.html`. `api.php` responde 410 e `/data/` é negado; `/conteudos/artigo.html?slug=X` faz 301 pro path datado via `docker/nginx/bfr-artigo-map.conf` (regenerado por `scripts/import-bfr-legacy.py`). Embed de YouTube automático no corpo do post.
- ~~`fluxointeligenteia`~~ — **descontinuado em 2026-08-03** (`enabled: false` no sites.json): a marca foi absorvida pela BFR Intelligence. Nginx responde 301 pra `bfrintelligence.com.br` (posts → `/conteudos/artigo.html?slug=...`), EXCETO `/imagens/posts/` que continua servindo as capas referenciadas pelos artigos migrados. Os 28 posts foram migrados via `POST https://bfrintelligence.com.br/api.php` (Bearer token; exige User-Agent de navegador por causa do Cloudflare).

**API target** (POST multipart cover+payload pra API externa):
- ~~`emergency`~~ (Emergency Documentação) → `https://app-hml.emergency.com.br/api/blog/posts` — **desligado em 2026-11-23** a pedido do usuário ("não vamos mais criar conteúdo lá"). Os posts já publicados continuam no site deles. As duas últimas execuções (15 e 22/11) já falhavam com API 422 "Preencha o campo payload.sources": a pesquisa RSS voltava vazia.

> Padrão de qualidade: qualquer site do hub deve passar na bateria de revisão (status, links internos, title ≤70 real, description ≤160, canonical, JSON-LD válido, gtag, segurança e pesos) antes de ir pro ar — referência é o SVD.

Pipeline (`automation/blog-bot/claude-semanal.sh`): worktree limpa de origin/main → `run.js --mode=pauta` (pickTheme → research RSS → briefing em `out/<site>/<data>/pauta.md`) → **Claude Code** (`claude -p`, roteiro em `automation/blog-bot/claude/post-semanal.md`) escreve `conteudo.json`, desenha `arte.svg`, confere e roda `run.js --mode=publish --conteudo=… --arte=…` → o script commita só o que o publish gerou, dá push (dispara o deploy) e manda o e-mail (msmtp hostinger).

**Sem IA paga (02/12/2026)**: o usuário tirou o OpenRouter ("não precisamos mais de banner") e, no mesmo dia, a OpenAI que entrou no lugar ("não é vc q gera o conteúdo? pq vc mesmo não gera a imagem? [...] deixa tudo dentro do claude code"). Nenhuma chave de IA é lida pelo bot.
- **Texto**: `lib/conteudo.js` confere o `conteudo.json` antes de gravar qualquer coisa (6 sections na ordem, CTA exato, limites de meta tag, palavra proibida, `nomesProibidos` do perfil, link externo, texto sem acento). `--mode=publish` sem `--conteudo` falha — texto de reserva nunca vai pro ar.
- **Arte**: SVG desenhado pelo Claude pro assunto do post; `lib/arte.js` barra texto/imagem/script/recurso externo e rasteriza no Chrome headless. O PNG vira o fundo do topo (`imagens/posts/fundos/<slug>.webp`) e, com o título desenhado pelo `capa-local.py --fundo=`, a capa `.jpg` (og:image). Sem `--arte`, volta a malha gerada por código.
- O SVG, a pauta e o conteúdo ficam commitados em `out/<site>/<data>/`; prévias e PNG não.

## Posicionamento FluxoInteligente IA

FluxoInteligente IA deve ser tratada como empresa de **agentes corporativos integrados ao negócio**, com automação, RAG, tools, canais, permissões, auditoria, observabilidade e governança.

- Rotas principais (v2.0): `/`, `/blog/`
- Páginas `/agentes-corporativos/` e `/link/` e o mascote **Link** foram descontinuados na migração v2.0 — o posicionamento agora vive nas sections da LP modular (value, features, interactive)
- Evitar: vender apenas `n8n`, chatbot simples ou automação genérica
- Usar: agentes corporativos, base de conhecimento, execução segura, permissões, logs, auditoria, canais integrados e evolução contínua
- Stack do site: HTML/CSS/JS vanilla modular em `fluxointeligenteia/pages/` (componentes + sections). LP final regerada por `python3 fluxointeligenteia/tools/build-index.py`. Header/footer globais injetados por `assets/js/site-layout.js` via `data-site` + slots `#flux-slot-header` / `#flux-slot-footer`. Tailwind continua ativo só pros cards/posts gerados pelo blog-bot.

## Cadência

Semanal: dias 1, 8, 15 e 22, 07:17 SP, no crontab do root deste servidor → `automation/blog-bot/claude-semanal.sh` (log em `/var/log/blog-claude/<data>.log`). Só o SVD (o script fixa `SITE=sistemavendadireta`). Ensaio sem publicar: `automation/blog-bot/claude-semanal.sh --ensaio` (deixa a worktree pra conferir). O workflow `.github/workflows/blog-automation.yml` foi apagado em 02/12/2026.

## Modelo editorial (todos os sites)

Schema JSON do contract:
- `eyebrow`, `headline`, `seoTitle` (≤70 chars), `summary` (≤300)
- `answerBox: { question, answer }` — resposta direta no topo (AEO)
- `tldr: string[3]` — 3 bullets resumo
- `sections: { type, title?, body?, items?, ctaLabel?, ctaHref? }[]` — types: `prose | list | callout | cta-inline`
- `faq: { q, a }[]` — pelo menos 1, vira JSON-LD FAQPage

Renderer: emite JSON-LD `BlogPosting` + `FAQPage` quando aplicável.

## Regras críticas

1. **Timezone**: `generatedAt` SEMPRE em BRT explícito (`-03:00`). NUNCA UTC com `Z`. Carbon do Laravel salva `published_at` 3h adiantado se receber UTC. Helper: `nowInBrtIso()` em `run.js` e `lib/api-publisher.js`.

2. **Tom**: consultivo, levemente descontraído, foco educacional. CTAs sutis (máx 2 menções inline ao serviço por post). Ver `feedback_blog_content_tone` na memória.

3. **Sources**: bot envia URLs reais (API valida como required), mas o post final no front NÃO deve listar fontes — quem decide é o template Laravel.

4. **Tailwind safelist**: classes com opacity arbitrária (`bg-blue-400/10`, `border-l-4`) e cores não-default precisam de safelist por site (`tailwind.*.cjs`). Após editar, rodar `npm run build:css`.

5. **API target — adicionar novo site (roteiro)**:
   - `sites.json`: `target: "api"`, `api: { baseUrl, endpoint, tokenEnv }`, sem `siteRoot`/`lintTargets`/`assets`
   - Profile em `lib/site-strategy.js` (voice, persona, themes, casualVoice, coverArt)
   - Token em `.env` local — e o `claude-semanal.sh` precisa passar a rodar esse site (hoje fixa só o SVD e a worktree não tem `.env`)
   - Smoke: `node automation/blog-bot/run.js --mode=publish --sites=<id>` esperando 201

## Leads SVD: interesse, jornada e follow-up (03/12/2026)

- **Painel** `sistemavendadireta/painel-leads/`. A aba **Interesse** lê o bloco `interesse` do `storage/ga-stats.json`, gerado por `automation/leads/ga-stats.py` (cron a cada 3 h). Conta pessoas, não cliques, e exclui robô e aparelho da equipe. O GA4 recebe `interno=1` do aparelho que abriu o painel ou entrou com `?interno=1`, e `interno=robo` de navegador automatizado.
- **Jornada**: `js/jornada.js` (cookie `svd_vid`) → `/jornada.php` → `storage/jornada.sqlite` (`inc/jornada.php`). O cadastro grava `leads.visitante`. O cartão do lead mostra visitas, voltas e "copiar resumo"; o e-mail do lead leva a navegação.
- **Follow-up**: `inc/proximos-passos.php` monta a fila "Próximos passos" no painel. `automation/leads/follow-up.php` roda a cada minuto **dentro do container como uid 82** (`docker exec -u 82 coderush-app php /var/www/html/automation/leads/follow-up.php`); nunca rodar como root nos `.sqlite`. Ele faz duas coisas:
  - alerta "voltou ao site" pro comercial — ligado;
  - sequência D+1/D+4/D+10 pro lead "novo" com e-mail — ligada em 03/12 (só leads a partir dessa data). Abertura em `e/a.php` (pixel) e clique em `e/c.php` (grava e liga o aparelho ao lead).
  - **frio (15/12)**: lead aberto (novo, clique WhatsApp, qualificado, reunião) parado mais de 10 dias na mesma etapa vai pra etapa `frio` (`frio_de` guarda de onde veio; quem está na sequência só esfria depois do D+10). Coluna "Frios" no funil: o usuário decide com o vendedor entre "↺ Reaquecer" (volta pra etapa, sem repetir o evento pro Google) e "Perdido". Desde 16/12 o card tem o botão "Frio" pra esfriar na mão quem não responde (o usuário deixa aquecido só quem está conversando). Nada é apagado sozinho. Lead frio que volta ao site também dispara o alerta. A análise diária da IA não lê lead frio.
  - **Fechados e perdidos (15/12)**: saíram do funil para a aba própria (`?aba=encerrados`): resumo, por origem, de que etapa saiu quem se perdeu e os mesmos cards. Ficam guardados como base pra e-mail marketing, remarketing "ou caso ele volte": perdido que volta ao site entra em Próximos passos e dispara o alerta (só visita depois de encerrar), e frio/perdido que chama de novo pelo WhatsApp do anúncio volta pra Entraram. Toda mudança de etapa vai pra `lead_etapas` (`inc/lead-etapas.php`: painel, frio automático, WhatsApp do anúncio, `registrar-venda.php`); antes de 15/12 só há a etapa atual.
  - Ideia pra depois (usuário, 15/12): painel do vendedor com senha própria, só com os leads dele, pra andar a etapa pra frente ou pra trás. "Vamos fazer isso depois".
- **Conversa com IA sobre o site** (topo da home, `inc/conversa-ia.php`): "Abrir no ChatGPT/Claude" passa pelo cadastro (porta `ia` do `inc/zap-gate.php`, só o WhatsApp é obrigatório) e abre a IA com o resumo do sistema e os links. A IA lê `/guia-ia/` (markdown, só o que o site publica). Mudou recurso, preço ou case: atualizar o guia.
- **Análise diária de IA**: `automation/leads/claude-diario.sh` (cron 7h45) faz exporta (sem nome, telefone nem e-mail) → `claude -p` → importa. Grava `ia_analise`, `ia_temperatura` e `ia_passo` no lead e manda o resumo do dia pro e-mail dos leads. O funil virou cartão + modal (`#lead-ID` abre direto). Ensaio: `claude-diario.sh --ensaio`.

- **Google Ads (07/12/2026)**: `inc/analytics.php` carrega a tag `AW-1018451768` (fora para equipe, robô e quem desligou a medição). O `inc/zap-gate.php` dispara a conversão nativa "Whatsapp - Sistema Venda Direta" quando o WhatsApp abre. `whatsapp_botao` (parâmetro `botao`) mede o clique antes do cadastro. Ver o guia de tráfego pago.
  - **GTM `GTM-5GVDDWJR`**: carrega em todas as páginas, posts inclusive; os posts agora usam o `inc/analytics.php`.
  - **O GA4 e o Google Ads vêm só pelo GTM** (`SVD_GA4_PELO_GTM`, `SVD_ADS_PELO_GTM`). Acionadores no dataLayer: `svd_whatsapp_aberto`, `svd_cadastro`, `svd_demo_aberta` (`inc/zap-gate.php`). O `gtag()` do site põe `send_to` do GA4 em todo evento, porque sem isso o GA4 do GTM só recebe page_view.
  - Não criar no GTM tag que o site já manda.
  - Desde a reunião com o Google de 07/12 há a Performance Max e o AI Max: leitura em `automation/ads/pmax.py`, também no relatório diário.
  - O card do lead mostra a campanha, o grupo e a palavra (gclid → `click_view`, no `ga-stats.py`).
  - **Criativos da PMax (08/12):** só telas reais da demonstração.
    - Gerador: `automation/ads/criativos/` (Chrome headless + ffmpeg).
    - Troca: `ajustes-ia.py --pmax-recursos`.
    - Vídeo: sobe pela própria API do Ads, com `--subir-videos`, sem login do YouTube.
    - Imagem sem texto por cima.
    - O relatório diário compara a taxa de clique por origem do criativo e a qualidade da visita por campanha (GA4).
    - Sitelinks e textos (09/12): a PMax tem os seus sitelinks, sem UTM (`ajustes-ia.py --pmax-extensoes`). A extensão da Pesquisa não vale para ela. Troca de título e descrição com `--pmax-textos`.

  Textos em `follow-up-textos.php` (prévia: `--previa=<dir>`, ensaio: `--ensaio`). Descadastro em `/descadastrar/`.

## Scripts úteis

- `node automation/blog-bot/run.js --mode=pauta --sites=<id> --date=AAAA-MM-DD` — escolhe tema e grava o briefing
- `node automation/blog-bot/run.js --mode=dry-run --sites=<id> --date=… --conteudo=<json> [--arte=<svg>]` — só confere texto e arte
- `node automation/blog-bot/run.js --mode=publish --sites=<id> --date=… --conteudo=<json> --arte=<svg>` — publica
- `node automation/blog-bot/scripts/previa-arte.js --svg=<arte.svg> --titulo="…"` — prévia da arte e da capa
- `node automation/blog-bot/scripts/render-preview.js --site=<id>` — renderiza 1 contract em HTML local

## Design system Emergency (referência pros próximos sites API)

Paleta deep-navy + gold extraída do CSS real do emergency.com.br + tokens.css do planetacertidoes-saas. Personagem mascote robótico opcional aparece quando o ângulo do post é analítico (DD imobiliária, auditoria, checklist). **Regra absoluta**: ZERO pessoas reais fotorealísticas; só mascote estilizado quando regra de uso permite, ou abstração pura.

Histórico: com capa por IA, `gpt-5-image` respeitava melhor a regra e `gemini-3-pro` às vezes ignorava. Desde 02/12/2026 não há capa por IA no bot (ver Pipeline).

## Não fazer

- Não criar PRs neste repo (work direto na main, deploy automático por push)
- Não usar `--no-verify` em git ou pular hooks
- Não citar fontes no post final (front decide; bot envia por causa da validação)
- Não enviar `generatedAt` em UTC
