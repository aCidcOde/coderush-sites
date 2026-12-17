# Guideline — Agente de monitoramento de tráfego pago

Manual operacional destilado da campanha **SVD - Promoção 10 Anos** (Google Ads,
agosto/2026). Cada regra aqui nasceu de um erro que custou dinheiro ou de um
diagnóstico que levou dias para aparecer. Documento vivo: toda leitura diária que
revelar algo novo entra aqui.

> Princípio que organiza tudo: **melhorar um pouco todo dia**. A campanha não é
> montada e esquecida — é lida, corrigida e registrada. O ganho vem do acúmulo.

---

## 1. Antes de ligar qualquer campanha

Checklist que teria evitado cinco dias de retrabalho:

| Verificação | Por quê |
|---|---|
| **Faturamento ativo na conta** | O Google deixa ativar campanha sem cartão válido e ela simplesmente não veicula. Não avisa em lugar nenhum óbvio. Foi o que travou tudo por semanas. |
| **Conversões ativas e principais** | Ação importada do GA4 chega com status `HIDDEN`. Nesse estado o Google não conta conversão nenhuma e a campanha roda cega. |
| **`primary_for_goal` não é editável por ação** | Quem decide o que entra na coluna "Conversões" é a meta da **categoria** (`customer_conversion_goal`), no nível da conta. |
| **Extensões criadas junto com a campanha** | Sem extensão a campanha entra no leilão em desvantagem. Elas não encarecem o clique. Criar depois custou 10% de parcela de impressões por dois dias. |
| **Rede de Display desmarcada** | Em campanha de Pesquisa, Display significa clique acidental em app. Uma campanha antiga queimou 84% da verba de um dia assim. |
| **Data de término definida** | Oferta com prazo precisa de freio de mão. Campanha não pode sobreviver à promoção que anuncia. |
| **Search Console conectado** | Sem ele, a escolha de palavra é palpite. Ver seção 4. |

## 2. Como ler os números — a ordem importa

Ler na ordem errada leva a conclusão errada. A sequência correta:

1. **Impressões** — está entrando em leilão? Se zero, o problema é elegibilidade,
   lance ou volume do nicho. Não adianta olhar mais nada.
2. **Parcela de impressões e o motivo da perda** — a métrica mais subestimada.
   Distingue os dois mundos:
   - perda por **orçamento** → falta verba, é decisão de investimento;
   - perda por **ranking** → o problema é lance, qualidade ou extensão.
   São diagnósticos opostos e a métrica bruta de gasto não os separa.
3. **Termos de busca** — o que a pessoa digitou de verdade. É aqui que mora quase
   todo o desperdício. Ver seção 3.
4. **CTR** — só faz sentido depois de saber que o tráfego é o certo. CTR alto em
   público errado é armadilha: parece bom e gasta igual.
5. **Custo por clique qualificado** — não o CPC médio. Divida o gasto pelos cliques
   que realmente tinham intenção de compra. Na SVD o CPC era R$ 5,28 e o custo por
   clique útil, ~R$ 18.
6. **Conversões** — por último, e só com amostra. Abaixo de ~15 cliques
   qualificados, zero lead não significa nada.

### Armadilha: a estratégia de lance manda mais que o lance

**Antes de concluir qualquer coisa sobre lance, leia
`campaign.target_impression_share`.** Sob `TARGET_IMPRESSION_SHARE` os lances por
palavra viram enfeite: o relatório continua exibindo
`effective_cpc_bid_micros` com o valor que você digitou, mas quem decide o leilão
é o teto da estratégia, no nível da campanha.

Isso custou semanas de diagnóstico errado. A leitura recorrente era "quase não
aparecemos e o concorrente aparece toda hora", e a hipótese natural era lance
baixo. A campanha estava configurada com **meta de 20% no topo e teto de R$ 6** —
e entregava 31% de topo. Ela já estava *acima* da meta que nós mesmos demos a
ela; o Google segurava por instrução, com 0,0% de perda por orçamento.

O sintoma que parecia confirmar folga de qualidade — `sistema mmn` com lance de
R$ 12 pagando R$ 1,87 — era o mesmo fato visto por outro ângulo: o teto de R$ 6
mandava, não o lance de R$ 12.

Meta e teto são coisas diferentes e andam juntos:

| Campo | O que diz | Sozinho |
|---|---|---|
| `location_fraction` | quanto **tentar** aparecer | sem teto, quer e não pode pagar |
| `cpc_bid_ceiling` | quanto pode **pagar** para conseguir | sem meta, pode pagar e não quer |

Subir um sem o outro não produz efeito. Use `estrategia.py --ver` antes de
qualquer análise de lance.

### Quando o teto vira o freio — e como reconhecer

O caso de 12/09 (abaixo) ensina que subir meta sem volume sobrando só encarece.
O de 19/10/2026 é o oposto, e os sinais que separam os dois são objetivos:

| Sinal | Como medir | 19/10 |
|---|---|---|
| Mercado estável | `impressions / search_impression_share` por dia, duas semanas | ~75 buscas elegíveis/dia no MMN, antes e depois |
| Fatia abaixo da meta | `search_top_impression_share` vs `location_fraction` | 18-44% de topo contra meta de 40% |
| CPC encostado no teto | `average_cpc` vs `cpc_bid_ceiling` | R$ 5,97-6,96 com teto de R$ 7 |
| Qualidade, extensões e página descartadas | `historical_quality_score` por dia, `campaign_asset`, AdsBot no log | QS estável, tudo aprovado, 200 |

Os quatro juntos querem dizer que o leilão encareceu e o Google quer cumprir a
meta mas não pode pagar. O remédio é **subir só o teto, com a meta parada**: o
gasto extra fica limitado ao que falta pra voltar à meta. Se o mercado tivesse
encolhido, ou se a fatia estivesse acima da meta, subir o teto seria o erro de
12/09 repetido.

Fixe o critério de reversão na hora da mudança: CPC subindo sem clique subindo é
a assinatura de exposição marginal cara — volta o teto anterior.

### Meta de parcela alta não cria demanda — só encarece a que existe

Em 12/09/2026 subi a meta de topo de 20% para 70% e o teto de R$ 6 para R$ 12,
porque a campanha estava entregando menos do que podia. O diagnóstico do freio
estava certo; a conclusão sobre o remédio, não.

| | Gasto | Cliques | CPC |
|---|---|---|---|
| 11 dias antes | R$ 89,97 | 24 | R$ 3,75 |
| 4 dias depois | R$ 168,63 | 23 | **R$ 7,33** |

**Praticamente o mesmo número de cliques por quase o dobro do dinheiro**, e zero
lead nos quatro dias.

O que faltou pesar: **o volume de busca é pequeno e fixo** — cerca de 35
impressões por dia no nicho inteiro. Parcela de impressão redistribui quem
aparece dentro de um bolo que não cresce. Ir de 30% para 55% de topo compra um
punhado de exposições marginais, e são justamente as mais caras: as que a gente
perdia por ser a oferta menos competitiva naquele leilão.

**Regra:** meta de parcela alta só se paga quando há volume não atendido. Antes
de subir, olhe o total de impressões elegíveis (`impressions / impression_share`).
Se o mercado inteiro tem dezenas de buscas por dia, o teto de crescimento é
baixo e o custo marginal sobe rápido — o dinheiro rende mais em palavra nova,
página melhor ou outro canal.

**Sintoma de que passou do ponto:** a perda migra de "ranking" para "orçamento"
sem que os cliques aumentem. Foi o que aconteceu em 14/09 — 50% de perda por
orçamento com os mesmos 6 cliques do dia anterior.

Revertido em 16/09 para meta 40% / teto R$ 7.

### Armadilha: dado do dia corrente é incompleto

Relatar número de "hoje" antes do fechamento gera correção no dia seguinte. Em
14/08 a leitura às 17h mostrou R$ 11,87 e o dia fechou em R$ 23,70 — o dobro.
**Analisar sempre o dia anterior fechado**; o dia corrente serve só para detectar
anomalia grosseira (zero impressão, gasto explodindo).

### Seca de lead: medir o tamanho antes de chamar de queda

**Antes de tudo, de quando conta a seca.** Painel zerado não é lead novo: em
26/11/2026 o relatório disse "3 dias sem lead" porque contava do zeramento (23/11);
o último lead real era de 26/10. Desde 27/11 o `dias_sem_lead()` lê o banco e os
arquivos de `/data/backup/svd-leads/` e mostra a data do último.

**Verba é a primeira variável da taxa.** Set–out: 44–124 cliques/semana a ~R$ 250,
2–4 leads/semana (~1 lead a cada 20 cliques). A partir de 12/10: 15–22 cliques a
R$ 60–120, e duas semanas paradas (09–22/11). Com ~17 cliques/semana, menos de um
lead por semana é o esperado — seca curta nessa verba não é sinal de nada; seca
de um mês é. Em 27/11 a verba subiu de R$ 20 para R$ 30/dia.

Em 22/10/2026 a campanha completou 16 dias sem lead, depois da melhor semana da
história (01-05/10: 4 leads pagos em 53 cliques). A sensação foi "caiu do nada".
Antes de mexer em lance, duas perguntas:

**1. A seca é grande para a taxa de sempre?** 11 leads pagos em ~270 cliques até
05/10 dá ~4%. Com 70 cliques e zero lead, a chance de ser azar é ~7% (0,96^70):
improvável, não impossível. E já tinha acontecido igual — 05/09 a 21/09: 71
cliques, R$ 400, zero lead; de 22/09 a 05/10 vieram 7. Com 2-5 cliques por dia,
lead chega em rajada, e semana boa não é a média.

**2. O funil está de pé?** Conferir ponta a ponta, nesta ordem:

| Elo | Como conferir |
|---|---|
| Gente chegando | chegadas com `gclid` nas LPs no log do nginx do host |
| Clique registrando | Chrome headless na LP com `sendBeacon` interceptado: tem que sair `whatsapp_click` e beacon pra `/zap-lead.php`, sem erro de JS |
| Endpoint vivo | `GET /zap-lead.php` = 405, `POST` vazio = 422 |
| Prova social de pé | todo link da vitrine de clientes (`promoClientes()`) abrindo |

O último elo é o que ninguém olha: em 22/10 o domínio da Accenti tinha expirado em
07/10 — um dos 7 links que a página manda o visitante abrir "para ver o sistema
rodando". Confira com redirecionamento seguido até o fim (`curl -L --max-redirs`):
o subdomínio novo dela respondia 308 para ele mesmo, e um `curl -I` sozinho
mostraria só "redireciona", não o loop. Senha na loja (MedPlant) pode ser
pré-lançamento — pergunte antes de tratar como quebrado.

**Lance não conserta conversão.** O teto de R$ 9 levou o topo do MMN de 30% para
56% em três dias e os cliques foram de 1,4 para 2,3 por dia. Se o problema é a
pessoa chegar e não chamar, mais exposição só compra mais gente que não chama.

## 3. Termos de busca — o campo de batalha

Concentre 80% do tempo aqui.

### Frase vaza, exata não

Correspondência de frase hoje é elástica: casa "mesmo significado", não apenas a
sequência. Observado na prática:

- `sistema marketing multinivel` (frase) trouxe `marketing multinivel`,
  `empresas de marketing multinivel`, `mmn no brasil`, `multinivel moderno`;
- `sistema multinivel` (frase) trouxe **`mlm`** — o Google traduziu a sigla.

Consequência: em nicho de vocabulário ambíguo, cada palavra em frase eventualmente
pesca o público errado, e cada pescaria custa um clique cheio.

### Negativa exata preserva a palavra qualificada

Para barrar o termo genérico sem matar a versão que vende:

- negativar `marketing multinivel` **em frase** derrubaria também
  `sistema de marketing multinivel`, que é comprador;
- negativar `[marketing multinivel]` **em exata** mata só a busca literal.

Regra: **lixo óbvio** (curso, vaga, grátis, pirâmide) → frase.
**Termo genérico com versão qualificada irmã** → exata.

### Negativa não casa acento nem variação

`gratis` **não** bloqueia `grátis`. Cada forma precisa ser cadastrada. Vale o
oposto para palavra positiva, que casa variante próxima automaticamente — então
`sistema multinivel` já cobre `sistema multinível`.

### Bloqueie intenção, não termos

Tapar buraco individual é enxugar gelo: a cada dia surge uma variante nova. Quando
o padrão fica claro, negative o **cluster de intenção** inteiro.

Na SVD o padrão era: o vocabulário de MMN é dominado por quem quer **entrar** numa
rede, não por quem quer **comprar** software. Daí o cluster:
`recrutador`, `recrutamento`, `ganhar dinheiro`, `renda extra`, `quero entrar`,
`como entrar`, `trabalhar com`, `ser consultor`, `ser revendedor`.

Pergunta que separa os dois públicos: *quem digita isso quer comprar meu produto
ou quer ser meu cliente do meu cliente?*

### "Plataforma" pesca consumidor: pausar a palavra, não só negativar (30/11/2026)

De 27 a 30/11, `plataforma venda direta` e `plataforma de venda direta` (frase)
deram 6 cliques e R$ 34 — 29% do gasto — e **nenhum** era comprador:
`dealers venda direta` (3), `trazpraca club` (2), `yampi é confiavel` (1). Em
português, "plataforma X" é o nome que o consumidor dá à loja onde comprou; quem
digita está procurando a empresa dele, não um sistema. O clique do Yampi ainda
virou lead (a pessoa escreveu a reclamação do pedido no campo do nome) e contou
conversão no Ads. As duas palavras foram **pausadas** (não removidas: o histórico
fica). Os nomes de empresa entraram como negativa de frase.

**Nome de outra empresa vai em frase, nunca em exata.** `[yampi]` já era negativa
exata e não barrou `yampi é confiavel`; `dealers club` em frase não barrou
`dealers venda direta`. A exata é para termo genérico com versão qualificada irmã;
marca alheia não tem versão que venda.

Conta de 30/11: +20 negativas de frase (yampi, dealers, dealersclub, trazpraca,
traz pra ca/cá, b2drop, nomes de líder e escola de MMN: don failla, odorizzi,
marcio/márcio angelo, academia do multinivel/multinível, dinastia; news, maiores
empresas, portal mmn, e as formas acentuadas de empresas multinível) e +5 exatas
(`multinivel`, `multinível`, `multinivel marketing`, `multinível marketing`,
`mmn 2026`). `como montar um mmn` — que deu o lead bom de 29/11 — continua livre.

## 4. Escolher palavra com dado, não com intuição

O GA4 **não** entrega termo de busca orgânica desde 2011 ("not provided"). Quem
tem esse dado é o **Search Console** — e ele costuma ter meses de histórico já
acumulado no momento da conexão.

A leitura que importa cruza **volume** com **posição orgânica**:

| Situação | Ação | Raciocínio |
|---|---|---|
| Volume alto + posição **> 10** | **Comprar** | A demanda existe e o orgânico não entrega. É exatamente o buraco que anúncio existe para tapar. |
| Volume alto + posição **≤ 5** | **Avaliar** | Já ganhamos de graça; pagar canibaliza o próprio clique. Só vale se concorrente anunciar em cima. |
| Volume alto + **CTR pífio** | **Negativar** | Intenção errada: o Google exibe por proximidade de tema, a pessoa quer outra coisa. |

Isso revelou pontos cegos que a intuição não pegou: `sistema multinivel` tinha 77
impressões orgânicas e nem estava na campanha. E mostrou a maior oportunidade da
conta — `sistema mmn`, 176 impressões com a gente na 25ª posição.

Também confirmou decisões: `mmn` puro tinha 1.165 impressões com **0,3% de CTR**,
provando que negativar foi acerto.

**Lance no nível da palavra** é a ferramenta para essa assimetria: concentre verba
onde o orgânico não salva, não onde ele já entrega.

### Antes de religar palavra por volume, pergunte o que vendeu

Quando o volume cai, a tentação é religar a palavra que trazia impressão. Em
19/10/2026 isso teria devolvido "plataforma de venda direta" — R$ 156 em 7 dias
e zero lead quando foi pausada.

O banco do site guarda o `gclid` de cada lead, e o `click_view` do Ads diz qual
palavra gerou aquele clique exato. Cruzando os dois: os 11 leads pagos vieram de
**7 palavras**, nenhuma delas de "plataforma de venda direta". A pergunta certa
é "quais palavras vendem e quanto da busca delas a gente está perdendo", não "o
que tinha volume".

`click_view` só aceita filtro de **um único dia** (`segments.date = '...'`).
Procure no dia do lead e nos três anteriores, porque a conversa pode vir dias
depois do clique.

### Parceiros de pesquisa: medir por lead antes de desligar

A intuição manda desligar a rede de parceiros ("tráfego barato é tráfego
ruim"). O mesmo cruzamento gclid × `click_view`, com `segments.ad_network_type`,
mostrou o contrário em 27/10/2026: **3 dos 11 leads pagos vieram de
SEARCH_PARTNERS** — 108 cliques e R$ 99,60 ali (~R$ 33 por lead) contra R$ 1.557
no Google para 8 leads (~R$ 195). Os três eram "sistema de venda direta".
Volume pequeno, mas a direção é clara o bastante para não cortar o canal mais
barato da conta por preconceito. A Fim de Ano nasceu com parceiros ligados.

Revisto em 30/11/2026, num pedido de "evitar origem que não faz sentido":
novembro inteiro deu 2 cliques e R$ 1,95 nos parceiros. Desligar economiza nada e
corta o canal que mais barato trouxe lead — continua ligado. O que mudou nesse dia
foi a **localização**: de "presença ou interesse" para **presença** (só quem está
na região), porque "interesse" mostra o anúncio pra quem só pesquisa sobre o
lugar. As sessões pagas de Tirana (Albânia) no GA4 não aparecem no Ads — o Ads só
viu Brasil —, então são robô com gclid copiado, não clique pago.

## 5. Quando mexer no quê

Ordem de alavancas, da mais barata para a mais cara:

1. **Negativas** — tiram desperdício sem custo nenhum. Sempre primeiro.
2. **Extensões** — melhoram posição sem encarecer o clique.
3. **Correspondência** — fechar de frase para exata corta vazamento na origem.
4. **Lance** — só depois que o tráfego já é o certo. Subir lance com vazamento
   aberto é comprar tráfego ruim mais caro.
5. **Texto do anúncio** — por último, e só com dado. Ver seção 6.

### Uma variável por vez (e quando quebrar a regra)

Mexer em três coisas no mesmo dia impede saber o que causou o resultado. Quebre a
regra conscientemente quando as mudanças vêm do mesmo diagnóstico e se reforçam —
e registre que quebrou. Mitigação: dê lance próprio à palavra que você quer
isolar, assim ela fica mensurável separadamente.

### Auditar o texto do anúncio é rotina, não arqueologia

Em 12/09/2026 os **9 anúncios da conta** — cinco deles no ar — anunciavam "até
31/08", prazo vencido havia 12 dias, enquanto o site vendia com prazo 30/09.
Ninguém tinha olhado desde a criação.

Prazo vencido não é só constrangimento: quem clica, compara com a página e
desiste — e o clique a gente paga igual. É desperdício que não aparece em nenhum
relatório de termo de busca, porque o tráfego estava *certo*.

`anuncios.py --auditar` varre data vencida, estouro de caractere e caixa alta.
Rodar sempre que a oferta mudar de prazo, e no fechamento de cada mês.

Para corrigir, `--trocar "de" "para"` usa `AdService.mutate_ads` com FieldMask,
preservando o histórico do anúncio. **Remover e recriar zera o aprendizado
acumulado** — nunca faça isso só para trocar uma data.

### Antes de ligar campanha parada há tempo

Campanha criada e nunca veiculada acumula defeito silencioso. Checklist do que
estava errado nas 4 do SVD, paradas desde 10/08:

- **extensões: zero** (a campanha ativa tinha 12). Entram direto no Ad Rank e não
  custam clique — subir sem elas repete a perda de 90% por ranking do primeiro dia;
- **texto com prazo vencido** (acima);
- **estratégia de lance defasada** em relação à campanha que já aprendeu.

### Trocar de promoção: o site vira pela data, a campanha nasce nova

Na virada 10 Anos → Fim de Ano (01/11/2026) o nome da promoção estava escrito à
mão em ~50 linhas de 7 páginas, e o card de compartilhamento (og:image) tinha o
prazo **desenhado na imagem** — dizia "ATÉ 31/08" dois meses depois de vencer.

- **Site:** `PROMO_CALENDARIO` em `inc/promo.php` lista as promoções em ordem; a
  vigente é a primeira cujo `fim` não passou. Nome, slug (utm_campaign), selo,
  contador de vagas e og:image saem dali. A troca acontece à meia-noite, sem
  deploy. Promoção nova = uma linha no calendário + `imagens/og-oferta-<slug>.jpg`.
- **Vagas não passam de uma promoção para outra.** "7 das 10 preenchidas" eram da
  10 Anos; repetir na seguinte seria escassez inventada (`'vagas' => null`).
- **Campanha:** uma por promoção, com a data de fim igual à do calendário.
  Sitelink **não** se reaproveita entre promoções quando carrega `utm_campaign`
  na URL — o lead viria atribuído à promoção errada. Frase de destaque e telefone
  (sem URL) se vinculam normalmente.

Ao replicar extensão, **vincule o asset existente, não clone**. `asset` é
reaproveitável entre campanhas e consolida métrica; rodar `extensoes.py` de novo
cria cópias e fatia o histórico entre clones. Use `vincular-extensoes.py`.

### Demonstração no anúncio: dobra o clique, não garante a conversa

Primeiros 4 dias da Fim de Ano (01 a 04/11/2026), contra a semana anterior da
10 Anos: CTR de 7% para 14%, CPC de R$ 5,63 para R$ 4,34, ~5 cliques/dia em vez
de ~3. Um em cada quatro visitantes pagos clicou na demonstração (4 de 17
sessões) — e nenhum chamou no WhatsApp. A demonstração abre em outro domínio
(painel.), então **o que acontece lá dentro não aparece no GA4 do site**: sem
medir quem entrou na loja ou no escritório da demo, "clicou na demonstração" é
o fim da trilha.

- Ao voltar com campanha, medir a demo por dentro (GA4 ou log no painel.) antes de
  julgar a chamada.
- Na mesma leitura, as sessões pagas da /sistema-venda-direta/ duraram em média
  **12 s** contra 3,5 min na /sistema-mmn/. Amostra de 7, mas é a primeira página a
  revisar.

**Leitura de 27/11/2026 — a demonstração levou o interesse embora.** De 26/10 a
27/11 nenhum lead real (o último, 26/10). Dos visitantes pagos em 28 dias: 8
`demo_click`, 12 `simulator_use`, zero WhatsApp e zero formulário — o funil estava
de pé (Chrome headless nas 4 LPs, celular e desktop). O anúncio prometia
"Demonstração sem Cadastro" e o sitelink "Ver demonstração" ia **direto pro
painel.**, pulando o site: clique pago que não deixa nem `gclid` no nosso GA4. Na
10 Anos, que levava ao WhatsApp, vieram 19 leads reais e 2 vendas (14/08 a 26/10).
Decisão do usuário: a demonstração passa pelo mesmo cadastro (seção abaixo).

### Cadastro antes do WhatsApp: lead com nome em vez de clique anônimo

Desde 23/11/2026 nenhum botão de WhatsApp do site abre o app sem nome e WhatsApp
(e-mail opcional) — `inc/zap-gate.php`, decisão do usuário: quem não deixa contato
não tem interesse. Para a leitura da campanha isso muda três coisas:

- **"Cliques de WhatsApp" anônimos (status `zap`) param de entrar no painel.** O
  que entra é lead com nome, status `novo`, serviço "WhatsApp — cadastro antes da
  conversa". Comparar com outubro pede somar `zap` antigo com esses leads novos.
- **Conversão no Ads:** o cadastro dispara `generate_lead` (principal, importada
  do GA4) e `whatsapp_click` (secundária). Não há contagem dupla na coluna
  Conversões.
- **Atrito medido:** `whatsapp_gate_aberto` (abriu o cadastro) contra
  `generate_lead` — se a diferença for grande, o problema é o pedido de dado, não
  o anúncio.
- **Demonstração também (27/11/2026).** Os links do painel.../primeiros-passos
  abrem o mesmo cadastro (botão âmbar, lead com `canal=demo` e serviço
  "Demonstração — cadastro antes de abrir"). Eventos: `demo_gate_aberto` →
  `generate_lead` (`metodo=demo`) → `demo_click` só quando a demo abre de fato.
  Nos posts o cadastro entra pela faixa `promoStrip()`. Sitelink de demonstração
  aponta pra `/sistema-mmn/?...&abrir=demo#demonstracao`, que abre o cadastro na
  chegada — **nunca apontar sitelink pra domínio fora do site**: o clique some do
  GA4 e não há onde capturar o contato. Anúncio: "Veja a Demonstração Agora"
  (título fixo na posição 2) e destaque "Demonstração na hora". Calculadora e
  simulador continuavam sem cadastro (até 02/12: o simulador passou a pedir nome e
  WhatsApp; em 03/12 entrou a porta "conversa com IA" no topo da home, que só pede o
  WhatsApp — `generate_lead` com `metodo=simulador` / `metodo=ia`). A calculadora de
  preço das páginas de segmento segue sem cadastro.
- **Nenhum link aponta pro painel (27/11, tarde).** Todo botão de demonstração
  (home, LPs, simulador, posts, blog-bot) vai pra `/demonstracao/?de=<botão>`,
  página `noindex` que abre o cadastro na chegada; o endereço do painel só sai do
  cadastro. Link interno sem UTM (`?de=` identifica o botão). **Sem atalho na
  demonstração:** quem já se identificou vê a caixa do mesmo jeito, preenchida,
  e abre com um clique; dados iguais não geram lead nem `generate_lead` de novo.
  (O WhatsApp mantém o atalho.) O painel roda em
  outro servidor e a página "primeiros passos" dele é pública: quem já tem o
  endereço (ou acha no Google) ainda entra direto.
- **Comparar antes/depois com a mesma régua:** antes, `demo_click` contava todo
  clique no link; agora conta só quem passou do cadastro. Queda de `demo_click`
  é esperada — a medida de sucesso é `generate_lead` com `metodo=demo`.

### Leitura de 04/12/2026: a promoção de fim de ano acertou o clique

Números da campanha "SVD - Promocao Fim de Ano", 27/11 a 03/12 (R$ 30/dia):
- **Investimento e cliques:** R$ 221, 45 cliques, CTR de 9,9% e CPC de R$ 4,92.
- **Conversões:** 3 no Ads (R$ 74 cada). Batem com o banco até 03/12. O lead de 04/12 ainda não tinha entrado no Ads, por causa do atraso GA4 → Ads (ler conversão com 1 a 2 dias de folga).
- **Qualidade:** os 2 leads de 29/11 viraram "perdido"; os de 03/12 e 04/12 estão qualificados. A demonstração e o cadastro antes do WhatsApp trazem gente com nome, e o comercial consegue conversar.
- **Verba:** parcela de impressões de 45% e **22% perdidos por orçamento**. Há demanda sem atender com R$ 30/dia. Subir verba é decisão do usuário; registrar a sugestão, não mexer.
- **Régua desde 03/12 (painel de leads):** quem lê a campanha usa a aba **Interesse**:
  - ela conta pessoas e visitas engajadas, porque o "Direct" do GA4 é quase todo robô (71 sessões, 4 engajadas numa semana);
  - o modal de cada lead mostra a jornada, a análise diária e o "voltou ao site", e serve para julgar a qualidade do clique pago;
  - a página de entrada das campanhas está em "De onde vêm e o que fazem": /sistema-mmn e /sistema-venda-direta.

### Leitura de 07/12/2026: agora o limite é o ranking, não a verba

Período lido: 23/11 a 06/12. Sem mudança na conta desde 30/11.

**Mudou a perda:**
- Até 01/12 a campanha perdia por verba (até 49% num dia).
- Desde 03/12, **perda por verba 0% e por ranking 39–55%**, gastando R$ 25–36/dia com orçamento de R$ 30.
- Subir verba não resolve. O limite é o Ad Rank: teto de CPC de R$ 8 no maximizar cliques, mais a qualidade.

**Qualidade:**
- "sistema de venda direta" e "sistema venda direta" têm IQ 7, mas **experiência na página abaixo da média**. Destino: /sistema-venda-direta/, que tem rejeição de 56% no GA4, contra 36% do /sistema-mmn/.
- As exatas de "marketing multinível" têm IQ 3–5, com relevância do anúncio abaixo da média. O RSA do grupo MMN já está com os 15 títulos.

**Rede:** parceiros de pesquisa tiveram 182 impressões, CTR 1,1%, R$ 1,95 e nenhuma conversão. Irrelevante.

**Horário:** 00–06h teve 17 cliques, R$ 72 (12% do gasto) e nenhuma conversão. As 4 conversões vieram entre 06h e 21h.

**Termos ruins (14 dias):** "dealers venda direta" (R$ 16,72), "trazpraca club" (R$ 11,84), "yampi é confiavel" (gerou o lead ruim de 29/11), "stc marketing multinivel", "empresas de multinível no brasil", "mkt multinivel".

**Termos que converteram fora da lista:** "sistema para multinivel" e "como montar um mmn".

**Conversões:** 4 `generate_lead` (principal) desde 01/11. O `whatsapp` é secundário (3). Pouco volume para estratégia de conversão (<15/mês).

**Aplicado em 07/12/2026**, com o aval do usuário:
- **Negativas:** "stc" (frase), mais "empresas de multinível no brasil" (com e sem acento), "empresa de multinivel/multinível" e "mkt multinivel" (exatas). Total: 146 negativas. "dealers", "trazpraca" e "yampi" já estavam negativadas desde 30/11; o gasto delas no período é anterior.
- **Palavra nova:** "sistema para multinivel" (frase, grupo Sistema MMN).
- **Teto do maximizar cliques:** R$ 8 → **R$ 10**, para atacar a perda por ranking. A verba segue em R$ 30.
- **Horário:** todos os dias, **06h–24h**, no fuso America/Sao_Paulo.
- **Parceiros de pesquisa:** seguem ligados (ver a seção 4).
- A página do grupo Venda Direta ficou para depois da reunião com o Google: a ideia é testá-la como experimento A/B.

**Critério de reversão, lido em 14/12** (ANULADO na mesma tarde: a reunião com o Google trocou o lance para maximizar conversões e o teto deixou de existir; ver a seção seguinte):
- O teto volta a R$ 8 se o **CPC médio subir sem os cliques subirem**, ou se a perda por verba voltar acima de 20% com a perda por ranking parada.
- Sucesso é a perda por ranking abaixo de 35% com CPC médio até R$ 6,50.
- O horário é revisto se a parcela de impressões cair sem queda de lead.

### Gatilho do WhatsApp: a conversão principal nunca tinha disparado (07/12/2026)

Na reunião de 07/12, o Google apontou que o botão de WhatsApp não tinha gatilho.

**Causa:** a conta tinha a conversão nativa **"Whatsapp - Sistema Venda Direta"** (WEBPAGE, CONTACT, uma por clique) como **principal**. Mas o site do SVD **nunca carregou a tag do Ads** (`AW-1018451768`), só o GA4. Zero disparo desde sempre. O mesmo vale para "Contato" e "Formulário Contato - SVD", também principais e mortas. As únicas conversões que contavam eram as do GA4 importadas: `generate_lead` (principal) e `whatsapp_click` (secundária).

**Como ficou:**
- `inc/analytics.php` carrega o Ads com `allow_ad_personalization_signals: false`: a política fala em medir, não em remarketing.
- Fica fora: aparelho da equipe (`?interno=1`), robô e quem desligou a medição na /privacidade/.
- `inc/zap-gate.php` dispara a conversão nativa quando o **WhatsApp abre de fato**: depois do cadastro, ou direto para quem já se identificou. O clique no botão antes do cadastro vira `whatsapp_botao` no GA4.
- Os eventos `whatsapp_botao`, `whatsapp_gate_aberto` e `whatsapp_click` levam o parâmetro `botao` (dimensão do GA4 criada em 07/12): `flutuante`, `cabecalho`, `formulario` ou `pagina`.
- Testado no Chrome com o envio bloqueado. O rótulo `k1oFCNfL9M8CELiu0eUD` sai no `pagead/conversion`.

**Contagem dupla:** lead novo pelo WhatsApp gera `generate_lead` (principal) e "Whatsapp - SVD" (principal), então **2 conversões para 1 pessoa**. No maximizar cliques isso não mexe no lance, só infla a coluna "Conversões". Antes de migrar para lance por conversão, deixar o WhatsApp como secundária, ou ler por ação (`segments.conversion_action_name`).

### Reunião com o Google (07/12/2026, 14h33–15h20): Performance Max, AI Max e lance por conversão

Mudanças feitas pelo especialista do Google com o usuário. Lidas no `change_event` (cliente `GOOGLE_ADS_WEB_CLIENT`; o que saiu pela API às 11h foi a leitura da manhã). Decisão do usuário: contraria o "não aceitar PMax nem ampla com lance inteligente antes de 15 conversões/mês" da pauta, e vale como foi decidido. O trabalho agora é medir.

**Pesquisa ("SVD - Promocao Fim de Ano"):**
- Lance: maximizar cliques (teto R$ 10) → **maximizar conversões, sem CPA alvo**. Em aprendizado desde 07/12.
- Verba: R$ 30 → **R$ 20/dia**.
- **AI Max ligado**: busca além das palavras-chave, texto gerado pelo Google e expansão de URL final. Termos proibidos no texto gerado: ChatGPT, Ferramenta Gratuita, Grátis.
- Títulos: saiu a contagem regressiva dos dois anúncios. Venda Direta: título fixo 1 virou "Aplicativo de Venda Direta". Sistema MMN: entraram "Aplicativo para MMN", "Site de Marketing Multinivel" e "Script Marketing Multinivel".
- Grupo Sistema MMN: exclui 18–24 e 65+ anos e a renda 50% mais baixa.
- Logo, nome da empresa, 2 imagens e **WhatsApp no anúncio** (botão "Posso ajudar?", 11 99456-6726), este na conta toda.

**Performance Max ("SVD - Performance MAX"), nova:** R$ 20/dia, maximizar conversões, **sem data de fim**. Brasil por **presença ou interesse** (a Pesquisa é só presença desde 30/11). 1 grupo de recursos com destino na home e expansão de URL ligada. 18 imagens: 9 geradas pela IA do Google, 7 de banco e 2 telas da loja de 2023, uma com marca d'água iStock. 6 vídeos gerados pelo Google. Sinais: 12 temas de busca de indústria/fabricante B2B e 1 público. **Nenhuma palavra negativa**: as 146 da Pesquisa não valem para ela.

**Verba total: R$ 40/dia** (era R$ 30).

**Riscos que a leitura diária vigia** (`pmax.py`, também no relatório diário):
- **Termo de quem quer trabalhar ou estudar MMN** ("renda extra", "como entrar", "curso", "revendedora") comprado pela PMax ou pelo AI Max. Neste nicho é o desperdício clássico. A PMax aceita negativa de palavra na campanha: replicar ali as da Pesquisa quando aparecerem.
- **Termo que é negativa na Pesquisa** aparecendo na PMax.
- **Página de destino fora da lista** (expansão de URL caindo em post do blog ou em /privacidade/).
- **App e site de baixa qualidade** nos posicionamentos da PMax.
- **Clique no WhatsApp do anúncio**: vai direto para a conversa, sem passar pelo site. Não gera lead no painel nem gclid, e o comercial precisa registrar à mão.

**Metas de conversão viraram lance.** A Pesquisa usa as metas da conta, e entre elas há "lance" em PURCHASE, PHONE_CALL_LEAD, SUBMIT_LEAD_FORM, CONTACT, YouTube (inscrição e visualização seguinte) e GOOGLE_HOSTED. A PMax tem as próprias metas: lead, contato, compra, ligação e GOOGLE_HOSTED. Consequências:
- A **contagem dupla** do WhatsApp (acima) agora pesa no lance.
- As ações mortas "Contato" e "Formulário Contato - SVD" ainda são principais.
- As metas do YouTube estão como lance na conta.

Tudo isso espera a decisão do usuário.

**Ler antes de mexer:** o aprendizado do lance por conversão pede de 1 a 2 semanas sem mudança grande. Negativar termo ruim e excluir posicionamento não reiniciam o aprendizado. Trocar verba ou meta reinicia.

**Leitura marcada para 21/12** (14 dias):
- custo por lead de cada campanha, pelo card do lead (o painel mostra "Pesquisa · grupo · palavra" ou "Performance Max · rede");
- lead qualificado por campanha;
- quanto do custo da Pesquisa veio de termo ampliado pelo AI Max.

PMax com R$ 140+ gastos e nenhum lead real em 7 dias: levar ao usuário. Não pausar sem ele.

**Fim de ano:** a `agenda-fim-de-ano.sh` só mexe na Pesquisa (R$ 10 em 24/12; a campanha termina em 31/12). A PMax não tem data de fim nem entra na agenda. Decidir com o usuário antes de 24/12.

**Aplicado no fim da tarde de 07/12** (liberado pelo usuário; nada mexeu em verba):
- PMax: as 146 negativas da Pesquisa, mais 3 de quem procura trabalho. Só presença. Ferramenta: `ajustes-ia.py`.
- PMax e Pesquisa: URL excluída da expansão para `/blog`, `/20` (posts), `/privacidade`, `/descadastrar`, `/guia-ia`, `/painel-leads` e `/simulador/ia`.
- Imagens: saíram as 2 telas de 2023 (uma reprovada, outra com iStock) e entraram 3 telas reais. **Limite de 20 imagens por grupo de recursos**: remover antes de ligar.
- **1 lead = 1 conversão** (`metas-conversao.py`):
  - só o `generate_lead` (GA4, todas as portas) é principal de lead;
  - "Whatsapp - SVD", "Formulário Contato" e "Contato" são secundárias;
  - as metas do YouTube estão fora do lance;
  - no GA4, o `generate_lead` conta 1 por sessão. A API do Ads não muda a contagem de ação importada do GA4: "field is immutable".
- **Remarketing liberado** pelo usuário: a /privacidade/ foi atualizada em 07/12. A tag do Ads no GTM já manda `rmkt/collect`.
- PMax **segue em janeiro** (decisão do usuário). A etapa `encerrar` da agenda só pausa o relatório diário se não houver outra campanha ligada.
- **Buracos de rastreio que ficaram:**
  - O clique no WhatsApp do próprio anúncio vai direto para a conversa: sem lead no painel, sem gclid, sem conversão. Desde 07/12 a mensagem pronta é "Olá! Vi o anúncio do Sistema Venda Direta no Google e quero saber mais." (recurso 446741202814, editável no lugar pela API). Quem chega com essa frase veio do anúncio.
  - No GTM, os acionadores ainda são `#zg-b` e "clique em wa.me" para o WhatsApp, e envio de formulário para o Formulário. O certo é `svd_whatsapp_aberto` e `svd_formulario_enviado`. Como as duas viraram secundárias, isso não pesa no lance, só no relatório. **Resolvido em 07/12 (versão 8 do GTM):** o usuário passou a administração do GTM para cá. A Tag Manager API foi ativada no projeto `svd-analytics-2026`, e a conta de serviço `svd-analytics@svd-analytics-2026.iam.gserviceaccount.com` tem permissão total no contêiner (`accounts/6435937260/containers/326566649`).
- A conversão do WhatsApp agora dispara em `svd_whatsapp_aberto`, e a do formulário em `svd_formulario_enviado`. Os acionadores antigos foram apagados.
- Teste no site no ar:
  - conta: cadastro novo e quem já é cadastrado;
  - não conta: cadastro da demonstração e quem desiste no cadastro;
  - formulário: o envio chega completo.
- Para mudar o GTM:
  1. editar a área de trabalho pela API;
  2. rodar `quick_preview` (compilou?);
  3. `create_version` com nota (o quê e por quê);
  4. `publish`;
  5. testar no Chrome headless.
- Voltar atrás = publicar a versão anterior.
- Leitura: `gtm.py`.

**Medição, no mesmo dia:**
- Google Tag Manager `GTM-5GVDDWJR` em todas as páginas, posts inclusive. Os posts agora carregam o `inc/analytics.php`.
- O **GA4 passou a vir pelo GTM**, a pedido do usuário. Com o GA4 do GTM, `gtag('event')` sem `send_to` ia só para o Ads, e o GA4 recebia só a page_view. O `gtag()` do site agora acrescenta `send_to` do GA4 em todo evento sem destino.
- **No GTM, não criar tag de evento que o site já manda nem conversão de WhatsApp**: conta em dobro.
- Voltar o GA4 para o código: `SVD_GA4_PELO_GTM = false`, e apagar a tag do GA4 no GTM.
- **O Google Ads também saiu do código** (`SVD_ADS_PELO_GTM`), a pedido do usuário com a consultora do Google. A página só carrega o GTM.
- Acionadores que o site manda no `dataLayer` para o GTM (`inc/zap-gate.php`), com `svd_pagina`, `svd_botao` e `svd_metodo`:
  - `svd_whatsapp_aberto`: o WhatsApp abriu, depois do cadastro;
  - `svd_cadastro`;
  - `svd_demo_aberta`.
- A conversão "Whatsapp - Sistema Venda Direta" no GTM: tag de conversão do Ads com ID `1018451768` e rótulo `k1oFCNfL9M8CELiu0eUD`, acionador de evento personalizado `svd_whatsapp_aberto`, e o **Vinculador de conversões** em todas as páginas. Nunca usar o acionador de clique em `wa.me`: ele conta quem desiste na caixa de cadastro.
- Enquanto não estiver publicado no GTM, a conversão não dispara.
- **Formulário da página:** o acionador de envio de formulário do GTM perde o pedido principal da conversão, porque a página troca na hora (POST e redirect). O teste no Chrome mostrou só o `1p-conversion` saindo. Use `svd_formulario_enviado`, que o `inc/analytics.php` manda na tela de sucesso (`?mail=ok`), uma vez por sessão.
- **A tag do Ads no GTM manda remarketing** (`rmkt/collect`, `viewthroughconversion`), mas a /privacidade/ diz que não usamos dado para anúncio personalizado. Ou desliga a personalização no GTM, ou atualiza a política. Decisão do usuário.
- Conversão otimizada (telefone/e-mail) pelo GTM ainda não está montada: o site só faz o `gtag('set','user_data')`.
- O `gbraid`/`wbraid` (iPhone, YouTube/Discover) vira `google/cpc` na atribuição. Antes, esse lead entrava como direto.

**Primeiro dia da PMax (07–08/12), leitura de 08/12:**
- **Números:** R$ 23,53, 3.027 impressões e 72 cliques, nenhum lead.
- **Canais:** 93% das impressões foram no YouTube (2.585 no celular), o resto em Discover (109) e Display (104). Na rede de Pesquisa, zero.
- **Onde passou:** jogo de futebol completo, oração ao vivo, ruído branco para dormir, funk e telejornal. É o inventário barato que a PMax compra quando não tem conversão para aprender.
- **No site (GA4, `sessionCampaignName`), só o dia 07:** 53 sessões, todas na home, quase todas no celular. Cerca de 24 s de engajamento e 1,2 página por sessão. 1 clique no botão do WhatsApp e nenhum cadastro. (A primeira leitura disse "nenhum clique": o relatório do GA4 cortava em 40 linhas. Para contar evento por campanha, filtrar o evento ou subir o `limit`.) No mesmo dia, a Pesquisa teve 1 clique (R$ 6,70) que usou o simulador.
- **Os vídeos** "Cadência acentuada vídeo" (canal "Video ad upload channel") são montados pela ferramenta de vídeo do Google a partir das imagens do grupo. Tirar a imagem do grupo não muda o vídeo. Depois da troca de 07/12, 2 vídeos continuavam com a tela de 2023, com data 27/06/2023 e o banner "Auto Protection" de outra empresa.
  - Ao trocar imagem, conferir também os vídeos pela miniatura: `img.youtube.com/vi/<id>/hqdefault.jpg` e os quadros `1.jpg`, `2.jpg` e `3.jpg`.
- **Imagens de banco** ("Foto de banco de imagens gratuita"): a URL da API devolve "Stock image unavailable". Só dá para ver na interface do Ads.
- **As imagens "geradas"** mostram gente diante de um painel inventado com a marca. O grupo está no **limite de 20 imagens**, então imagem nova entra no lugar de outra.
- **Marca:** o logo quadrado tem 139 px (mínimo 128, recomendado 1200).
- **Exclusões da conta:** só domínio estacionado. Não há exclusão de transmissão ao vivo nem de outros tipos de conteúdo.
- **Antes de remover recurso** (vídeo, imagem) pela API, confirmar com o usuário. Remover é decisão dele, mesmo quando segue uma decisão anterior.

**Aplicado em 08/12** (o usuário autorizou: "pode fazer, autorizo"):
- Saíram os 2 vídeos com a tela de 2023 e as 9 imagens geradas por IA.
- Entraram 9 imagens com telas reais nos 4 formatos (1,91:1, 1:1, 4:5 e 9:16). O grupo ficou com 12 telas reais e 8 fotos de banco.
- Logo quadrado em 1200 px.
- Exclusão de transmissão ao vivo na conta (`customer_negative_criterion`, `LIVE_STREAMING_VIDEO`).
- **Ferramentas:**
  - `ajustes-ia.py --pmax-recursos` (`--tirar=`, `--por=`, `--logo=`, `--videos=`). Detecta o formato pela proporção. Remove antes de ligar, por causa do limite de 20. O logo novo entra antes de o antigo sair.
  - Gerador em `automation/ads/criativos/`:
    - `pecas.html`: as peças, com as telas de `imagens/sistema`;
    - `video.js`: roteiro de 20 s, `render(t)` quadro a quadro;
    - `gerar.mjs`: Chrome headless + ffmpeg;
    - `logo-quadrado.svg`.
  - O servidor não tem ffmpeg: `pip install --target <dir> imageio-ffmpeg` e `FFMPEG=<binário>`.
  - Arquivos gerados em `/data/backup/svd-ads-criativos/<data>/`.
- **Imagem sem texto por cima.** O texto vai só no vídeo: o Google limita imagem com texto ou logo sobreposto.
- **Vídeo sobe pela própria API do Ads** (`YouTubeVideoUploadService`; `ajustes-ia.py --subir-videos=… --ligar --tirar=…`). Não precisa do login do YouTube.
  - Sem `channel_id`, o vídeo vai para o canal que o Google mantém para a conta ("Video ad upload channel"), sempre como "não listado".
  - Ele processa em cerca de 1 minuto e depois vira recurso.
  - Armadilhas:
    - a google-ads 31.2.0 quebra no upload ("`raise_formatted_for_status` missing 'version'"), corrigido dentro do script;
    - no GAQL, o recurso é `you_tube_video_upload`.
- **Em 08/12 subiram os 3 vídeos reais:** youtu.be/D1mGfVDyRlk (16:9), youtu.be/T4CinpuLKMU (9:16) e youtu.be/apWISfpHPIc (1:1). Na PMax, eles entraram no lugar dos 4 automáticos.

**Aplicado em 09/12 — sitelinks e textos** ("vamos trabalhar os siteslinks pra melhorar o anuncio" → "o titulos tb" → "Trocar tudo", com o preço):
- **A PMax estava sem sitelink e sem frase de destaque.** Os da Pesquisa ficam no `campaign_asset` da Pesquisa e não valem para a PMax. A qualidade do grupo mostrava "Sitelinks" em branco.
- **8 sitelinks próprios da PMax, sem UTM** (`SITELINKS_PMAX` no `ajustes-ia.py`, `--pmax-extensoes`, idempotente):
  - os da Pesquisa levam `utm_campaign=promo-fim-de-ano`, e a PMax segue em janeiro;
  - com a marcação automática ligada, o gclid já dá o nome da campanha no GA4;
  - cada sitelink num endereço diferente, porque o Google reprova destino repetido. Âncoras: `#simulador`, `#garantir`, `#ia-bfr` e `#simulador-plano` da `/sistema-venda-direta/`, `#demonstracao` e `#integracoes` da `/sistema-mmn/`.
- **Frase de destaque não tem URL:** reaproveita o recurso da Pesquisa, e as métricas somam. Fica de fora a de promoção com data.
- **Textos** (`--pmax-textos --tirar=… --titulos="A|B" --longos=… --descricoes=…`):
  - o grupo já estava no máximo (15 títulos, 5 longos, 5 descrições), então o `--tirar` sai antes na mesma chamada;
  - texto é imutável: corrigir acento é tirar o antigo e pôr o novo;
  - o script barra limite de caracteres (30/90/90), mínimo e máximo por tipo, exclamação, e exige uma descrição de até 60.
- **Critério da troca:**
  - **saíram:** os sem acento; os genéricos ("Plataforma Completa", "Tudo em 1 para o Sucesso", "Revolucionar"); o "B2B" que o site não usa como posicionamento;
  - **ficaram:** os que mais trouxeram clique em 07–08/12;
  - **entraram:** textos que dizem o que o sistema faz e que o site sustenta (5 países, Bling, binário/unilevel, suporte 24h com IA, demonstração com o sistema real). Também entrou "Mensalidade desde R$ 500", para afastar o clique só de curiosidade.
- **Depois da troca,** os 25 textos e os 8 sitelinks voltam para "em análise", e a força do anúncio fica PENDING até o Google revisar.
- **"Clipes animados"** (o Google anima uma imagem com IA) **não existe na API v25** e é teste no painel. Na PMax, a IA já inventou painel com a nossa marca. Se o usuário quiser testar, criar no painel e conferir cada clipe antes de aceitar.

**Recomendações do Google de 09/12 (planilha da Pesquisa, nota 88%)** — o que foi feito e o que foi recusado:
- **Imagens na Pesquisa (+4,7, a maior):** na Pesquisa a imagem não pode ter texto (`IMAGE_EXTENSIONS_TEXT_OR_GRAPHIC_OVERLAY`).
  - As telas reais de 07/12 foram reprovadas, embora a PMax aprove as mesmas.
  - As fotos de banco gratuitas do Google (as da PMax) também reprovaram na hora, por texto ou colagem (`IMAGE_EXTENSIONS_COLLAGE`).
  - Saíram todas; a Pesquisa segue sem imagem.
  - Só passa foto real sem nenhum texto (equipe, escritório, evento de cliente). Pedir ao usuário; não gerar com IA.
  - Ferramenta: `ajustes-ia.py --pesquisa-imagens --usar=… --tirar=…`. O `--trocar-imagens` mexe na PMax junto.
- **Logo da empresa:** trocado pelo de 1200 px, na campanha (`--pesquisa-imagens --logo-id=`). A recomendação pede na conta, mas a conta é compartilhada.
- **Recusadas:**
  - **anúncio responsivo sugerido:** títulos genéricos ("Fale Conosco", "Entre Em Contato"), e os 2 grupos já têm um com 15 títulos. A força "Média" vem dos títulos fixados (demonstração e desconto), que são de propósito;
  - **Rede de Display na Pesquisa:** a PMax já compra Display, e o tráfego de fora da busca é o de baixa intenção;
  - **lista de clientes e dados de conversão no Customer Match:** mandaria contato de lead/cliente ao Google, contra a regra de dado pessoal;
  - **formulário de lead do Google:** o lead não passa pelo cadastro e pelo WhatsApp do site;
  - **app do Google Ads.**
- **Aplicado pelo usuário no painel (09/12, 09:43):**
  - a recomendação de verba levou a Pesquisa de R$ 20 para R$ 41 e, no mesmo clique, pôs CPA desejado de R$ 98,40. O "aumentar verba" do Google vem com CPA junto, e o `change_event` registra as duas coisas como `GOOGLE_ADS_RECOMMENDATIONS`;
  - o usuário quis "+20 em cada campanha", mas a PMax ficou em R$ 20. Mudar verba pela API só com pedido explícito: o classificador barra quando o usuário apenas descreveu o que fez;
  - o "Adicionar anúncios responsivos" criou um segundo anúncio genérico no grupo Venda Direta, que foi pausado a pedido dele.
- **Aplicação automática de recomendações: LIGADA por decisão do usuário** (09/12, "Deixar ligado"):
  - inclui anúncio responsivo, força do anúncio (ligada na reunião de 07/12), correspondência ampla, aumento do CPA desejado e rotação de anúncios;
  - ao ler a conta, conferir no `change_event` o que mudou sozinho;
  - mudança que não fomos nós que fizemos: o `client_type` é `GOOGLE_ADS_RECOMMENDATIONS` (aplicada por alguém no painel de recomendações) ou de assinatura (automática).
- **O AI Max compra nome de outra empresa** (08–09/12: simplifique, softcom, appmax, soften, fruitfy, upseller, "e commerce"):
  - nesses dois dias, quase todo o custo da Pesquisa foi para esses termos, com CPC de R$ 5–11, visita de 1 a 10 s e nenhuma conversão;
  - em 08/12 faltou verba para as nossas palavras (perda de 90% por orçamento);
  - **decisão do usuário (09/12): manter o AI Max e negativar todo dia.** Na rotina, ler o bloco "AI MAX NA PESQUISA" e negativar em frase todo nome de empresa ou produto que não é o nosso (`negativas.py --add=`) e copiar para a PMax (`ajustes-ia.py --copiar-negativas`);
  - termo genérico de outro mercado vai como exata (`--exatas="e commerce"`) para não barrar "sistema mmn com e-commerce";
  - se o AI Max continuar levando a maior parte do custo sem conversão, levar de novo ao usuário na leitura de 15/12. A opção é desligar só a expansão de termos (`ai_max_ad_group_setting.disable_search_term_matching` nos 2 grupos), sem desligar o resto do AI Max.
- **Gateway da tag do Google:** serve a tag pelo próprio domínio e recupera medição que bloqueador corta. Fica no Cloudflare, que é do usuário. Não procurar credencial; ele liga ou passa o acesso.

**Acompanhar a troca de criativos** (relatório diário das 7h, dois blocos novos no `pmax.resumo_diario`):
- **"PERFORMANCE MAX POR CRIATIVO":** impressões, cliques e taxa de clique por origem (tela real, vídeo real, foto de banco, e o que sobrar de automático ou IA).
  - Impressão e clique por recurso se sobrepõem, porque um anúncio mostra vários recursos. Compare a taxa de clique, não a soma.
- **"QUALIDADE DA VISITA (GA4)":** por campanha, mostra visitas, % engajadas, segundos por visita, cliques no botão do WhatsApp e cadastros.
  - Alerta quando a PMax passa de 20 visitas com menos de 30 s cada e nenhum cadastro.
- **Base do 1º dia (07/12), antes da troca:**
  - Canal: YouTube com 93% das impressões.
  - Visita: 53 visitas, 32% engajadas, ~24 s cada, 1 clique no botão do WhatsApp, 0 cadastros.
  - Taxa de clique por origem: vídeo automático 2,2%, imagem de IA 2,7%, foto de banco 1,7%. As telas reais estrearam no fim da tarde, com 36 impressões e 11%: amostra pequena.
- **Quando ler:**
  - **09/12** é o primeiro dia inteiro. Em 08/12 o grupo ficou em revisão depois da troca e quase não rodou.
  - **15/12:** semana com os criativos novos contra o 1º dia.
  - **21/12:** a decisão da verba, que já estava marcada.
- **Sinal bom:** a visita da PMax sobe de ~24 s, aparece cadastro e a parte do YouTube cai.
- **Sinal ruim:** tudo igual com os criativos reais. Aí o problema é o público que a PMax compra sem conversão, não a imagem. Levar ao usuário na leitura de 21/12.

### Leitura de 14/12/2026: o AI Max levou todo o custo da Pesquisa, e a exclusão de URL não segura a expansão

**Pesquisa, 07–13/12** (maximizar conversões e AI Max desde 07/12; CPA desejado de R$ 98,40 desde 09/12):
- R$ 179, 24 cliques, nenhum lead no painel. Só 2 "Conversation started" (WhatsApp do próprio anúncio).
- **Os 19 cliques com termo visível vieram do AI Max** (`segments.search_term_match_source`: 17 `AI_MAX_BROAD_MATCH` e 2 `AI_MAX_KEYWORDLESS`). As nossas palavras tiveram 17 impressões e nenhum clique. Termos: rd station, lowify, "vendas online", ciss, simplifique, soften, wmc, softcom, appmax, bling, fruitfy, upseller.
- A semana anterior (30/11–06/12, maximizar cliques, só palavras nossas): R$ 95 em termos, 21 cliques, 2 leads qualificados no painel (03 e 04/12).
- Impressões por dia caíram de 50–97 para 13–27 desde 10/12, logo depois do CPA desejado de R$ 98,40 que veio junto com o "aumentar verba" de 09/12.
- **A negativa diária não acompanha:** cada dia aparece outro nome de empresa. Negativados em 14/12: rd station, lowify, ciss, wmc e martins (frase); rd, bling, "vendas online" e "procedimento de vendas" (exata). Copiados para a PMax.
- **Levado ao usuário em 14/12:** desligar a expansão de termos (`ad_group.ai_max_ad_group_setting.disable_search_term_matching` nos 2 grupos) e tirar o CPA desejado. Trocar o CPA reinicia o aprendizado; a campanha acaba em 31/12.

**Performance Max, 07–13/12:** R$ 145, 358 cliques, 1 lead real no painel (13/12, demonstração, qualificado) e 4 "Conversation started". Em 13/12, 38% das visitas engajadas e 127 s por visita (no 1º dia eram ~24 s).

**A exclusão de URL (`campaign_criterion` WEBPAGE negativo, URL CONTAINS) não segurou a expansão:**
- posts com `/20` no endereço seguiram recebendo impressão todo dia até 13/12, nas duas campanhas, embora o critério esteja ENABLED desde 07/12;
- **a expansão sai do domínio e vai para subdomínio de cliente**: a PMax mandou 17 cliques (R$ 30) para a loja de um cliente em `<cliente>.sistemavendadireta.com.br/loja` e mostrou outra loja de cliente. Anúncio nosso levando para loja de cliente.
- O controle que resolve é desligar a expansão: `campaign.asset_automation_settings` com `FINAL_URL_EXPANSION_TEXT_ASSET_AUTOMATION` → OPTED_OUT, na PMax e na Pesquisa. Na PMax o destino passa a ser só a home e os sitelinks. Hoje 92% dos cliques da PMax já caem na home.
- Levado ao usuário em 14/12. O campo antigo `campaign.url_expansion_opt_out` não existe na v25.

**Aplicado em 14/12** (usuário: "pode fazer então", depois de dizer que tinha receio de desfazer dica do Google):
- expansão de URL desligada nas duas campanhas (`ajustes-ia.py --sem-expansao-url`; a lista `asset_automation_settings` é regravada inteira, com o texto gerado e a imagem extraída como estavam);
- Pesquisa sem CPA desejado (`--sem-cpa-alvo`), de volta a como o especialista deixou em 07/12;
- **AI Max mantido** até a leitura de 21/12, que fecha os 14 dias combinados com o Google. Negativa diária segue.
- Voltar: `--sem-expansao-url --religar` e `--sem-cpa-alvo --cpa=98.40`.
- **Como falar com o usuário sobre desfazer recomendação do Google:** ele tem receio de "prejudicar a campanha". Separar o que foi decisão do especialista (respeitar o prazo de teste combinado) do que entrou por botão de recomendação (o CPA veio junto com o "aumentar verba"). Dizer que volta com um clique e o que se perde no aprendizado.

**Rastrear o WhatsApp do anúncio (14/12):** o comercial registra cada conversa no funil do painel ("Registrar conversa do WhatsApp do anúncio"). Vira lead com `origem = anuncio-whatsapp`, `utm_source = google`, `utm_medium = cpc` e `utm_campaign` = `pesquisa`, `pmax` ou vazio. Na leitura, somar esses leads aos do site por campanha. Os "Conversation started" do Ads, por dia do clique, ajudam a achar a campanha de quem foi registrado sem ela. **Não** mandar o telefone ao Google (conversão otimizada para leads), por causa da regra de dado pessoal. Em 08–12/12 foram 6 conversas (Pesquisa em 08 e 10/12; PMax 3 em 11/12 e 1 em 12/12). 5 foram registradas (#83 a #87), e uma era de alguém procurando revendedor na região, ou seja, consumidor, não empresa.

**Mensagem pronta por campanha (15/12):** recurso de mensagem (BUSINESS_MESSAGE) ligado na campanha substitui o da conta do mesmo tipo. A PMax ganhou o seu (448903119621, "Olá! Vi o Sistema Venda Direta no Google e quero conhecer o sistema."), com o mesmo número e o mesmo botão; o da conta (446741202814, "...quero saber mais.") ficou na conta e na Pesquisa. Script: `ajustes-ia.py --zap-mensagem [--campanha=...]`; voltar com `--zap-mensagem --voltar`. Ao criar recurso de mensagem pela API, **sempre** pôr `message_provider = WHATSAPP` explícito: sem ele o recurso nasce `UNSPECIFIED` e ligar na campanha devolve só "500 Internal error", sem dizer o campo (o provedor dá para acertar depois com update e máscara `business_message_asset.message_provider`). O recurso novo fica em análise (PENDING) por algumas horas; enquanto isso, conferir se a PMax segue gerando "Conversation started".

**"Conversation started"** é a conversão do botão de WhatsApp do próprio anúncio. Conta como principal nas duas campanhas e não vira lead no painel: perguntar ao comercial se as conversas chegaram (mensagem pronta "Vi o anúncio do Sistema Venda Direta no Google").

### Leitura de 16/12/2026: o retorno do vendedor sobre o WhatsApp do anúncio

**O vendedor, por áudio:**
- conversa só com 2: o Marcelo, do Rio, que não está no painel, e um de Campinas;
- o resto "nem sabia o que era o sistema" ("o que é esse negócio de multinível?"; "clicou por clicar") ou não responde depois de 3 ou 4 mensagens;
- a maioria dos que não respondem tem DDD 9x.

O usuário pediu para deixar aquecido só quem responde: 7 qualificados foram para Frios e só o #85 ficou (DDD 19).

**De onde vieram as 6 "Conversation started" de 08–12/12**: buscar por hora com `segments.date, segments.hour, segments.conversion_action_name, segments.ad_network_type` em `campaign`, no fuso da conta (São Paulo).
- **PMax: 4 conversas, todas vindas da Pesquisa que a PMax compra** (`ad_network_type = SEARCH`), não do YouTube.
  - Nesses dias os termos da PMax eram marcas de cosméticos ("agilise cosméticos" virou conversa), inclusive a de um cliente nosso.
  - Vinham puxados pela expansão de URL até as lojas dos clientes nos subdomínios: o Google lia o domínio como loja de cosmético. Quem chega assim é consumidor, não empresa.
- **Pesquisa: 2 conversas**, de termos do AI Max com nome de concorrente ("rd", "appmax").
- **Casar o print do WhatsApp com a hora do clique é frágil.** Na lista de conversas, o WhatsApp mostra só a hora para mensagem do dia; essa hora é da última mensagem, não do primeiro contato. Só bateram:
  - #83 (PMax 11/12 21h);
  - #84 (Pesquisa 08/12 10h, provável);
  - #85 (PMax 11/12 13h, provável).

**Depois de 14/12** (expansão de URL desligada):
- os termos de cosméticos e a loja do cliente sumiram;
- em 15–16/12 a PMax teve 17 impressões na Pesquisa e nenhum clique; o resto foi YouTube: 135 cliques, R$ 23, nenhum lead.
- Na leitura de 21/12, olhar o YouTube da PMax e decidir se ela continua.

**Negativas de 16/12** (frase, copiadas para a PMax):
- concorrentes: zappy, smb store, citel, mercos, gestãoclick/gestaoclick, totvs, wme sistemas, agendor, infoarte, sap business one, tecnicon, sistema nano, vendasexternas, perfect ecommerce platform;
- "whatsapp business", "site oficial" e a marca do cliente nas duas grafias.
- **"cosméticos" ficou de fora de propósito:** bloquearia "sistema de venda direta para cosméticos", que é cliente em potencial.

**Para levar ao usuário em 21/12:** passar "Conversation started" a conversão secundária (só observação).
- **Por quê:** hoje ela é principal e a estratégia "maximizar conversões" corre atrás do toque no WhatsApp, que veio de consumidor e de quem procurava concorrente. Os leads que o vendedor consegue trabalhar vieram do cadastro no site.
- **Custo:** reinicia o aprendizado. É mudança de meta de conversão, então só com pedido explícito do usuário.
- **Usuário aprovou em 16/12 ("sim pode fazer"), mas a API não deixa fazer.** Só pela interface do Google Ads, pelo usuário.
- **Em espera:** depois de saber que só dá pela interface, o usuário preferiu deixar como está e decidir com o Google na reunião de 17/12 ("deixa sem, amanhã temos reunião"). Não mexer até ele trazer a decisão.
  - Ação "Conversation started": id 7934158514. Não aparece em `conversion_action` e só se acha pelo `segments.conversion_action`.
  - Tentar torná-la secundária devolve `MUTATE_NOT_ALLOWED`.
  - A meta dela volta como `UNKNOWN~GOOGLE_HOSTED`, tanto na conta quanto na campanha. Mexer nela devolve `BAD_RESOURCE_ID` ("'UNKNOWN' part of the resource name is invalid").
  - A Pesquisa usa as metas da conta (`goal_config_level = CUSTOMER`); a PMax usa metas próprias (`CAMPAIGN`).
  - **Conferir depois:** `customer_conversion_goal` com origem GOOGLE_HOSTED com `biddable` false, ou "Conversation started" com `metrics.conversions` zerado e `all_conversions` contando.

**Painel:** o card ganhou o botão "Frio" para esfriar quem não responde sem esperar os 10 dias. Não manda evento ao Google.

### 17/12/2026: alerta "a PMax não tem as negativas" estava errado

- **O alerta do relatório comparava "texto contido" e ignorava o tipo de negativa.**
  - A exata [marketing multinível] acusava "sistema de marketing multinível", que ela não barra e é termo bom.
  - Ele também dizia "a PMax não tem as negativas" sem olhar as da PMax, que são copiadas todo dia.
- **Agora `pmax.bloqueia()` segue a regra do Google:**
  - exata: a busca inteira;
  - frase: as palavras em sequência;
  - ampla: todas as palavras, em qualquer ordem;
  - sem variação de acento ou plural.
- **Como o alerta sai agora:**
  - só acusa falta quando a negativa da Pesquisa não existe na PMax;
  - termo que já é negativa na PMax vira uma linha só ("conferir se repete amanhã").
- **Negativa vale do momento em que entra:** o termo do mesmo dia ainda aparece no relatório. Em 16/12, "whatsapp business" (06h, R$ 10,10) e "zappy" (08h, R$ 11,29) levaram toda a verba da Pesquisa antes das negativas das 11h56.
- **Bling:** a negativa é exata de propósito. O texto do anúncio cita a integração com o Bling, e "sistema mmn integrado bling" tem que passar.
  - As variações de concorrente entraram como frase: "sistema bling", "bling sistema", "bling sistemas" e "erp bling".
- **Negativas de 17/12** (frase, copiadas para a PMax): as variações do Bling e atimo, focco, geovendas, ideris, olist, sankhya, senior sistemas, simsoft, benner, softup, viasoft, winthor, marketup e hiper loja.

**Relatório diário:**
- de 12 a 14/12 o e-mail das 7h falhou ("553 Sender address rejected: not owned by user" e conexão derrubada pela Hostinger). O mesmo envio passou minutos depois; agora o `enviar_email` tenta 4 vezes;
- "dias sem lead" contava pela data UTC e ignorava lead da noite. Corrigido para o horário de São Paulo.

**Search Console:** a propriedade `sc-domain` inclui os subdomínios dos clientes (logins e lojas), que trazem a maior parte dos cliques. Para o site do SVD, filtrar `page` por `^https://sistemavendadireta\.com\.br/`. O quadro do painel já filtra.

### Pausar sem desmontar

Pausa longa (04/11 a dezembro de 2026, decisão do usuário): **pausar só a
campanha**, não grupos e anúncios — religar vira um clique e não sobra grupo
pausado esquecido. Comentar no cron o `relatorio-diario.py` (`#PAUSA-ADS`) pra ele
não mandar "R$ 0,00" todo dia. O blog-bot e o `ga-stats.py` continuam: GA4 e
Search Console guardam o histórico, a leitura da pausa se faz na volta.

### Voltar da pausa: ler o mês parado antes de montar a campanha

Leitura de 05 a 22/11/2026, com a campanha parada, feita antes de montar a de
dezembro:

- **O GA4 mostrou 115 sessões; reais eram 33.** O resto era robô: tráfego
  "direto" dos EUA e da China com 11% de engajamento, e sessões **"Paid Search" com
  o gclid da promoção vindas da Albânia, EUA e Emirados — com a campanha pausada e
  gasto zero**. Robô reaproveitando URL de anúncio aparece como mídia paga.
  Filtrar por país (Brasil) antes de comparar período.
- **Sem anúncio, o site faz ~2 visitas reais por dia e nenhum lead.** É a linha de
  base: o que passar disso em dezembro é da campanha.
- **Search Console separa onde pagar.** "sistema (de/para) venda direta" ficou no
  top 3 orgânico; a família "sistema/software mmn" caiu da posição ~12 para 20–30.
  Mesmo assim o grupo Venda Direta não perde verba: "sistema de venda direta" é a
  palavra que mais vendeu no histórico (seção 4).
- **Página de destino tem que falar a língua do grupo.** A /sistema-venda-direta/,
  destino só do grupo Venda Direta, abria com "Sistema de marketing multinível" e
  "rede binária e unilevel" — sessões pagas de 12 s contra 3,5 min na /sistema-mmn/.
  Em 23/11 o H1 passou a falar de venda direta (multinível ficou no parágrafo e no
  title, por causa do Índice de Qualidade).
- **Formulário vazio de lead real enche de spam.** 7 envios "Free AI API" em dois
  dias, com um `prompt.txt` de isca pra agente de IA que lê lead — nunca abrir os
  links. Spam marcado como `robo` não conta no relatório; o filtro foi reforçado.

O retorno foi agendado (`automation/ads/agenda-fim-de-ano.sh` no crontab): liga,
religa o relatório, reduz a verba no Natal e pausa o relatório depois do fim —
cada etapa manda e-mail com o estado lido da API. O usuário antecipou a volta
para 23/11; as etapas de ligar viraram execução manual do mesmo script.

No checklist de religar: o campo da API que liga os **parceiros de pesquisa** é
`network_settings.target_search_network`. O `target_partner_search_network` é
outra coisa (rede de parceiros do Google, reservada) e vem `False` — lê-lo como
"parceiros desligados" é alarme falso.

### Canal avaliado: anúncios no ChatGPT (07/12/2026)

O usuário recebeu indicação ("tão falando que está muito bom"). O link que chegou era um anúncio da própria OpenAI no Google (`ads.openai.com`, com gclid).

**O que é:**
- Começou nos EUA em 09/02/2026. O Ads Manager self-serve abriu em beta em 05/05/2026. No Brasil, segundo fontes de terceiros, começou em agosto de 2026.
- Aparece só para usuários Free e Go (quem paga Plus/Pro não vê) e usa o contexto da conversa.
- Cobrança por CPM ou CPC. Medição por pixel e Conversions API.
- O investimento mínimo varia conforme a fonte e não foi confirmado.

**Bloqueio para o SVD:** a política (atualizada em 20/11/2026) restringe a fase atual a nichos de consumo: casa e estilo de vida, serviços locais, viagens, produtos digitais e educação. "All other categories are currently restricted or disallowed at launch." Software B2B não está na lista. O nicho de MMN ainda passa pela regra contra "implausible offers".

**Recomendação:** não pôr verba agora. Se o usuário quiser:
- testar a aprovação com uma conta self-serve e um anúncio, sem gastar;
- só pensar em teste pago depois da leitura de 21/12. Seria pequeno, com o pixel pelo GTM usando os eventos `svd_cadastro` e `svd_formulario_enviado`, e com a /privacidade/ citando a OpenAI.

A presença orgânica no ChatGPT (/guia-ia/, /llms.txt, a conversa com IA da home) continua sendo o caminho de custo zero.

## 6. O que NÃO fazer

- **Não pesquisar o próprio anúncio no Google.** Cada busca sem clique derruba o
  CTR, que define quanto você paga. Com volume baixo, meia dúzia de buscas estraga
  a média por semanas. Use **Visualização e diagnóstico de anúncios**.
- **Não trocar texto que está performando.** CTR alto significa que o texto
  convence. Trocar joga fora o único indicador bom e não há dado que diga qual
  texto novo seria melhor.
- **Não confundir "eficácia do anúncio" com fator de leilão.** Ela é métrica de
  diagnóstico e **não entra no Ad Rank** — o Google é explícito. Anúncio marcado
  como `POOR` pode ter CTR excelente.
- **Não ligar todas as campanhas de uma vez.** Em nicho de baixo volume, dividir o
  pouco tráfego em cinco frentes impede qualquer uma de acumular histórico.
- **Não subir lance para resolver perda por ranking sem antes checar extensões e
  qualidade.** Costuma ser o mais caro dos três.
- **Não reverter sem registrar.** Desfazer uma mudança também é mudança. Em
  16/10/2026 o teto voltou de R$ 4 para R$ 7 e o histórico seguiu dizendo R$ 4 por
  três dias, até o `change_event` da conta mostrar a reversão. Quem lê o painel
  conclui a partir do estado errado. Na dúvida sobre o que mudou, consulte
  `change_event` antes de explicar qualquer variação.

- **Não pôr UTM em link interno.** UTM é para tráfego que chega de fora. Em link
  do próprio site ele abre sessão nova no GA4 com a origem trocada e, no
  `svd-attribution` (sessionStorage), sobrescrevia a campanha do lead: quem veio
  do anúncio, leu a /sistema-mmn/ e clicou em "Use o simulador" virava lead de
  `site / simulador`. Até 26/11/2026 eram 60 links assim nos posts
  (`cta-artigo`) e 8 nas páginas. Hoje os links são limpos, o clique é medido
  pelo evento `cta_interno` (`page`, `destino`) e a captura ignora
  `utm_source=site|blog` que ainda chegue por link antigo.

## 7. Rotina

**Diária** — dia anterior fechado: impressões, parcela e motivo da perda, termos
de busca novos, custo por clique qualificado. Negativar o que apareceu de errado.

**Semanal** — relatório completo de termos (`negativas.py --termos`), revisão de
palavras sem impressão (candidatas a remoção ou lance), leitura do Search Console
para novas oportunidades.

**Sempre** — registrar no histórico **o que** foi feito, **por quê** e **o efeito
medido**. O "por quê" é o que se esquece primeiro e o que impede desfazer sem
querer uma decisão que funcionou.

## 8. Ferramentas

Em `automation/ads/`, todas idempotentes:

| Script | Função |
|---|---|
| `criar-campanhas.py` | Cria as campanhas pausadas. Tem guarda de política (caixa alta reprova RSA). |
| `preparar-lancamento.py` | Saneia conversões e remove campanha antiga. |
| `ligar-campanha.py` | Liga/pausa campanha + grupos + anúncios de uma vez. `--status`, `--fim`. |
| `extensoes.py` | Sitelinks, frases de destaque e telefone. |
| `negativas.py` | `--termos` lista buscas reais; `--add` (frase) e `--exatas` (exata). |
| `palavras.py` | `--ver`, `--adicionar`, `--trocar` (correspondência), `--lance-de`. |
| `lance.py` | Lance por grupo, com parcela de impressões lado a lado. Teto de segurança. |
| `teto-horario.py` | Teto de CPC do **maximizar cliques** (TARGET_SPEND; o `lance.py` não vale nessa estratégia e o `estrategia.py` só cobre parcela de impressão) e programação de horário (`--horario=6-24`, `--sem-horario`). |
| `search-console.py` | Classifica consultas em comprar / avaliar / ignorar. |
| `renovar-token.py` | OAuth do Ads. Ver armadilha abaixo. |
| `_conta.py` | Credencial compartilhada e `--conta=<apelido>`. Evita ID cravado no topo de cada script. |
| `estrategia.py` | Meta e teto de parcela de impressão. **Leia antes de analisar lance.** |
| `anuncios.py` | `--auditar` (data vencida, limite, caixa alta) e `--trocar` preservando histórico e pin; `--fixar` fixa título em posição; `--anuncio=<id>` restringe a um anúncio. |
| `vincular-extensoes.py` | Replica assets de uma campanha em outras sem clonar. |
| `conversoes-bfr.py` | Ações de conversão da BFR e o `send_to` da tag AW. |
| `criar-campanha-bfr.py` | Primeira campanha da BFR. Valida RSA antes de enviar. |
| `pmax.py` | **Leitura** da Performance Max e do AI Max: canal, recurso, termos (marca negativa da Pesquisa e busca de trabalho/curso), posicionamentos, páginas de destino da expansão de URL, AI Max × palavra-chave e lead → campanha pelo `click_view`. `--dias=`, `--desde=`, `--leads`. O `relatorio-diario.py` usa `resumo_diario()`; o `ga-stats.py` usa `mapear_gclids()`. |
| `gtm.py` | **Leitura** do GTM-5GVDDWJR: versão publicada e nota, tags e o que dispara cada uma, mudanças não publicadas na área de trabalho. Edição pela API (conta de serviço com permissão total). Ver "Resolvido em 07/12 (versão 8 do GTM)". |
| `ajustes-ia.py` | Ajustes da PMax e do AI Max: `--copiar-negativas` (com `--extra=`), `--presenca`, `--excluir-urls=`, `--trocar-imagens` (`--tirar=`, `--por=` ou `--usar=`), `--pmax-recursos` (imagem nos 4 formatos, logo, vídeo do YouTube), `--subir-videos`, `--pmax-extensoes` (sitelinks da PMax sem UTM e destaques da Pesquisa) e `--pmax-textos` (troca título, título longo e descrição), `--pesquisa-imagens` (imagem e logo só da Pesquisa). Tem `--dry-run`. |
| `criativos/` | Gera imagens e vídeos da PMax com as telas reais (`node criativos/gerar.mjs --saida=… --imagens --videos=16x9,9x16,1x1`). |
| `metas-conversao.py` | O que conta pro lance: `--ver`, `--secundaria=`, `--principal=`, `--fora-do-lance=CATEGORIA/ORIGEM`. |
| `criar-campanha-fim-de-ano.py` | Promoção de Fim de Ano (Maximizar cliques com teto, parceiros ligados). Herda negativas e destaques de outra campanha; idempotente. |

### Armadilhas técnicas da API

- **`protobuf_helpers.field_mask(None, pb)` ignora campos com valor padrão.**
  `primary_for_goal=False` e `biddable=False` eram silenciosamente descartados do
  update — a API respondia sucesso e nada mudava. Use máscara explícita.
- **`REMOVED` não pode ser gravado via update**; exige a operação `remove`.
- **Conversão importada do GA4 não se retira (30/11/2026).** Lead fora do público
  (o do Yampi) contou `generate_lead` e `whatsapp_click`. O
  `ConversionAdjustmentUploadService` com `RETRACTION` responde que retração só
  vale para ação `SALESFORCE`, `UPLOAD_CLICKS` ou `WEBPAGE` — as importadas do GA4
  ficam como estão, e o GA4 não apaga evento. Com lance **Maximizar cliques**
  (TARGET_SPEND) isso não ensina nada errado ao lance, que não olha conversão; o
  que ensina é a negativa. Se um dia o lance passar a otimizar conversão, a
  qualidade tem que entrar pela ação de upload (lead qualificado marcado no
  painel), não pelo `generate_lead` cru. No painel o lead vira **perdido**.
  Testar adjustment com `validate_only` e `adjustment_date_time` no passado
  (data futura dá "Date is after allowed maximum").
- **`match_type` não é editável**: remove e recria, o que zera o histórico da
  palavra. Aceitável quando o histórico é de tráfego errado.
- **Caixa alta reprova o anúncio inteiro** (`policy topic CAPITALIZATION`).
  Siglas passam; palavra inteira em maiúscula, não. `OFF` derrubou um RSA.
- **Contagem regressiva em RSA**: `{COUNTDOWN(2026-12-31 23:59:00,16)}` dentro do
  título (o último número é quantos dias antes do fim ela começa a aparecer). A API
  aceitou com `validate_only` antes de gravar; o título passa de 30 caracteres no
  texto cru, mas o limite vale para o texto exibido. Consequência (26/11/2026): o
  `anuncios.py --trocar` recusava QUALQUER edição dos anúncios com contagem
  regressiva, porque contava a sintaxe crua (53). Agora `tamanho_exibido()` conta
  o customizador como 8 caracteres.
- **Suporte 24h com IA (26/11/2026)**: entrou no lugar de "10 Anos de Mercado" (o
  título menos exibido sem pin: 2 e 0 impressões) nos dois RSAs da Fim de Ano, e
  como frase de destaque. O texto do site não promete canal nem correção
  automática — só "agente de IA no servidor, com permissões de suporte".
- **`campaign.primary_status` fica defasado** por até 24h após ativar. O campo
  autoritativo é `serving_status`.
- **Refresh token expira em 7 dias** enquanto o app OAuth estiver em modo "Teste"
  no Cloud Console. Publicar o app resolve em definitivo.
- **Keyword Planner exige acesso Standard**; token Basic recebe `PERMISSION_DENIED`.
  Em 12/09/2026 o token ainda estava em *explorer access* — sem Planner e sem
  Search Console na BFR, palavra nova é hipótese, e a compensação é negativa
  grande na largada e leitura de termos em 48h, não no fim do teste.
- **`contains_eu_political_advertising` é obrigatório na v25** ao criar campanha.
  Omitir devolve `The required field was not present` apontando para o campo.
- **Criação de campanha falha *depois* do orçamento.** O orçamento é um mutate
  separado e anterior; se a campanha quebrar, ele fica órfão e uma nova execução
  cria outro. Reaproveite por nome.
- **`campaign.start_date`/`end_date` não existem na v25** — são
  `start_date_time`/`end_date_time`.
- **Filtrar por `campaign.name` exige `campaign.name` no SELECT** (GAQL), senão
  `EXPECTED_REFERENCED_FIELD_IN_SELECT_CLAUSE`.
- **`segments.conversion_action_name` não convive com `metrics.cost_micros`** na
  mesma consulta.
- **"Aprovado (limitado)" esconde título reprovado.** A política é avaliada por
  texto e por anúncio: em 19/10/2026 "Comissões Automáticas" estava reprovado
  (`MISLEADING_CONTENT`) num anúncio e aprovado em outro. O status do anúncio não
  diz qual texto caiu; leia `responsive_search_ad.headlines[].policy_summary_info`
  título a título. `ad_group_ad_asset_view.policy_summary` não existe na v25.
- **Trocar texto de RSA soltava o pin.** Montar o `AdTextAsset` só com `text`
  descarta o `pinned_field`; o pin do "Até 40% de Desconto" sumiu assim nas trocas
  de data. `anuncios.py --trocar` agora copia a fixação do original, e
  `--fixar "texto" --posicao=1` refixa. Nada avisa quando o pin some: a RSA
  continua aprovada e só passa a sortear o título da oferta como qualquer outro.

### Revisão anúncio × site × Search Console (26/11/2026)

O que a revisão de 26/11 achou e o que ficou de regra:

- **Leia `ad_group_ad_asset_view` antes de trocar texto.** Ele traz impressão e
  pin por título. Os dois RSAs fixavam 3 títulos na posição 1 e 2 na posição 2:
  sobrava só a posição 3 para sortear. Trocamos apenas os títulos com quase
  nenhuma impressão ("Comece 2027 com Sistema Novo", "Clientes em 5 Países") e a
  descrição menos exibida ("Teste a demonstração...", que repetia o título fixo).
- **O Índice de Qualidade aponta qual palavra falta no texto.**
  `sistema de marketing multinivel` tinha IQ 3 e anúncio "abaixo": nenhum título
  dizia "marketing multinível". Entrou "Sistema Marketing Multinível" fixado na
  posição 1 (é o 4º candidato da posição), e "Sistema Binário Multinível" entrou
  solto. No grupo Venda Direta entraram "Sistema para Vendas Diretas" (fixado na
  posição 1) e "Venda Direta no Celular": a palavra `aplicativo de venda direta`
  não tinha resposta, e o escritório é web responsivo, não app de loja.
- **Página "abaixo da média" pode ser título desalinhado.** A /sistema-venda-direta/
  abria o `<title>` com "Sistema de Marketing Multinível" (71 caracteres) desde
  setembro, quando recebia as palavras de MMN. Desde a Fim de Ano o grupo MMN cai
  na /sistema-mmn/, então o título voltou a abrir por "Sistema de Venda Direta".
  O FAQ ganhou "Tem aplicativo para o consultor?".
- **Extensões.** As frases de destaque sem acento ("Suporte em portugues",
  "Implantacao com IA", "Clientes em 5 paises") foram recriadas com acento, porque
  asset não se edita. Entrou o 6º sitelink, "Integração com ERP e NF", que aponta
  para /sistema-mmn/#integracoes, e o primeiro snippet estruturado da campanha
  (cabeçalho "Serviços", aceito pela API em pt-BR).
- **Palavra nova sai do Search Console.** `plataforma venda direta` tinha 47
  impressões orgânicas na posição 10,7 e não era comprada; idem
  `sistema para marketing multinivel` (108, posição 20,7). As duas entraram em frase.
- **Sitemap no Search Console.** Os sitemaps cadastrados eram de 2016 a 2023, com
  erro (www, http, subdomínio `site.` sem DNS), e o atual nunca tinha sido
  enviado. Hoje só o `https://sistemavendadireta.com.br/sitemap.xml` está
  cadastrado. O `lastmod` das páginas fixas vem de `seo.extraPaths` no
  `sites.json`: atualize a data ao mudar a página e regere o sitemap com
  `updateSitemap`.

### Conta compartilhada: o que é de conta e o que é de campanha

A `3578927161` hospeda SVD, BFR, Elibell e kernelpanic. Isso muda o alcance de
algumas mudanças:

- **ação de conversão é recurso de conta** — criar uma para a BFR aparece no
  relatório de todos. Hoje é tolerável porque nenhuma campanha usa lance por
  conversão (parcela de impressão ou Maximizar cliques), então misturar não envenena
  algoritmo nenhum; exige apenas segmentar por nome na leitura. **No dia em que
  alguma campanha migrar para Maximize Conversions, isto vira problema real e a
  BFR precisa de conta própria.** Prefixe o nome da ação com a marca;
- **extensão de conta (`customer_asset`) vaza entre marcas** — sitelink do SVD
  apareceria em anúncio de oficina mecânica. Vincule sempre por campanha.

### Sitelink: query antes do fragmento

`https://site.com/#contato?utm_source=...` joga tudo para dentro do fragmento —
`location.search` fica vazio e o `gclid` nunca chega ao rastreamento. A forma
correta é `https://site.com/?utm_source=...#contato`.

---

*Última atualização: 09/12/2026 — PMax ganhou 8 sitelinks sem UTM e 8 destaques; 16 textos reescritos (acento, genéricos fora, preço dentro).
Anterior: 30/11/2026 — "plataforma (de) venda direta" pausadas (6 de 6 cliques eram consumidor procurando outra empresa); +25 negativas; localização só por presença; parceiros seguem ligados; lead do Yampi marcado perdido (conversão do GA4 não se retira); cópia do SVD em coderush.com.br/sistemavendadireta/ vira 301 pro domínio.
Anterior: 27/11/2026 — demonstração passa pelo cadastro de nome e WhatsApp; anúncio, destaque e sitelink sem "sem cadastro" (sitelink agora na /sistema-mmn/?abrir=demo); verba R$ 30/dia; relatório conta a seca desde o último lead real.
Anterior: 23/11/2026 — Fim de Ano RELIGADA em 23/11 (o usuário antecipou
para ajustar até 01/12; verba R$ 10 em 24/12 e fim do relatório seguem agendados): títulos
"Comece 2027 com Sistema Novo", "Comissão sem Planilha em 2027", "Assistente de IA no
Escritório" e contagem regressiva a partir de 15/12; LP de venda direta e home
reescritas no plot "Feche 2026 na planilha pela última vez"; painel de leads zerado
(histórico em /data/backup/svd-leads e no Drive).*
