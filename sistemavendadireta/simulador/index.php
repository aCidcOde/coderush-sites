<?php
declare(strict_types=1);

/*
[Modulo Simulador do Plano SVD]
@Author: André Gomes ( @acidcode )
@since 2026-08-18
@updated 2026-11-26 (Plano SVD como modelo inicial: rede, carreira, 12 meses, 3 cenarios)
@updated 2026-11-27 (aba Seu plano: a pessoa monta o plano dela por blocos)

POR QUE MUDOU: ate 26/11/2026 a pagina so respondia "o seu plano fecha a conta?"
com 9 numeros soltos. O usuario decidiu que o plano de referencia do sistema vira
o plano principal do SVD e pediu um simulador "pra pessoa abrir e sonhar com o
plano dela". O plano veio de um cliente: o nome do cliente, dos consultores e os
dados de producao NAO aparecem em nada publico (texto, JS, PDF, metadado). Os
bonus foram renomeados SVD Inicio, SVD Rede, SVD Carreira, SVD Lideranca, SVD
Conquistas, SVD Link, SVD Lideranca Digital, SVD Prime e SVD Pool; o titulo mais
alto e "Imperial Elite".

SEU PLANO (27/11/2026): a primeira versao abria o Plano SVD pronto e as regras
ficavam escondidas dentro do detalhe de cada bonus — "ficou so uma simulacao,
nao tem como o cara fazer a dele" (usuario). Agora a primeira aba monta o plano:
parte de um modelo (Plano SVD, unilevel simples ou do zero) e cada bloco
(adesao, ativacao, inicio, unilevel, binario, titulos, carreira, lideranca,
conquistas, pool, link, lideranca digital, assinatura) liga, desliga e muda
niveis, geracoes, titulos e kits. A aba Sua rede junta as premissas da operacao
com a previa da arvore. Binario saiu do simulador em 02/12/2026 (pedido do usuario).

O QUE FICOU DO SIMULADOR ANTIGO: o veredito de viabilidade (fecha / no limite /
nao se sustenta / quebra), agora calculado sobre a margem de contribuicao do
mes 12, com bonus, produto, impostos, frete e operacao. E o PDF pela impressao do
navegador, sem biblioteca.

ONDE ESTA O CALCULO: js/simulador-plano.js (motor puro, versionado por plano;
testavel no node) e js/simulador-plano-tela.js (tela). As verificacoes pedidas
(100 PB -> R$ 50; 50 PB em 5 niveis -> R$ 18; 65 PB em 10 niveis -> R$ 32,50;
adesao promocional e normal; vigencia anual do desconto; pool desligado) rodam
na propria pagina, aba Verificacoes.

O QUE E ATIVO, OPCIONAL OU EM ESTUDO: ativo = Inicio, Rede, Link, Lideranca
Digital; opcional = Carreira, Lideranca, Conquistas (ligados no modelo) e Prime
(desligado); em estudo = Pool, sem distribuicao individual — o simulador mostra
so o fundo, com o aviso "regra de distribuicao individual em configuracao".

Calculo roda no browser, sem servidor. Indexavel de proposito. Desde 02/12/2026
abre so depois do cadastro (nome + WhatsApp, inc/zap-gate.php) — usuario: "botao
simulador do menu nao ta pegando dados"; o conteudo segue no HTML pro Google. O link do WhatsApp leva o link da simulacao; a origem da visita (UTM,
gclid) segue pelo svd-attribution do inc/analytics.php, lido pelo zap-gate.
*/

require_once __DIR__ . '/../inc/promo.php';

$seoBase = 'https://sistemavendadireta.com.br';
$seoUrl = $seoBase . '/simulador/';
$seoTitle = 'Simulador de plano de marketing multinível | Plano SVD';
$seoDescription = 'Monte e simule o seu plano de marketing multinível: unilevel, carreira e vendas '
    . 'pelo link, 12 meses em três cenários. Parte do Plano SVD.';

$demoHref = demoLink('simulador');
$v = static fn (string $arq): string => (string) @filemtime(__DIR__ . '/../' . $arq);
?>
<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title><?= htmlspecialchars($seoTitle, ENT_QUOTES, 'UTF-8') ?></title>
  <meta name="description" content="<?= htmlspecialchars($seoDescription, ENT_QUOTES, 'UTF-8') ?>" />
  <link rel="canonical" href="<?= htmlspecialchars($seoUrl, ENT_QUOTES, 'UTF-8') ?>" />
  <meta name="theme-color" content="#004AAD" />
  <link rel="icon" type="image/svg+xml" href="../favicon.svg" />
  <link rel="alternate icon" href="../favicon.ico" />

  <meta property="og:locale" content="pt_BR" />
  <meta property="og:type" content="website" />
  <meta property="og:title" content="Simulador do Plano SVD: monte o seu plano" />
  <meta property="og:description" content="<?= htmlspecialchars($seoDescription, ENT_QUOTES, 'UTF-8') ?>" />
  <meta property="og:url" content="<?= htmlspecialchars($seoUrl, ENT_QUOTES, 'UTF-8') ?>" />
  <meta property="og:site_name" content="Sistema Venda Direta" />
  <meta property="og:image" content="<?= htmlspecialchars($seoBase . promoOgImagem(), ENT_QUOTES, 'UTF-8') ?>" />
  <meta name="twitter:card" content="summary_large_image" />
  <meta name="twitter:image" content="<?= htmlspecialchars($seoBase . promoOgImagem(), ENT_QUOTES, 'UTF-8') ?>" />
  <script type="application/ld+json">
  <?= json_encode([
      '@context' => 'https://schema.org',
      '@graph' => [
          [
              '@type' => 'WebApplication',
              'name' => 'Simulador do Plano SVD',
              'alternateName' => 'Simulador de plano de marketing multinível',
              'url' => $seoUrl,
              'description' => $seoDescription,
              'applicationCategory' => 'BusinessApplication',
              'operatingSystem' => 'Web',
              'inLanguage' => 'pt-BR',
              'isAccessibleForFree' => true,
              'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'BRL'],
              'provider' => ['@type' => 'Organization', 'name' => 'Sistema Venda Direta', 'url' => $seoBase . '/'],
          ],
          [
              '@type' => 'BreadcrumbList',
              'itemListElement' => [
                  ['@type' => 'ListItem', 'position' => 1, 'name' => 'Sistema Venda Direta', 'item' => $seoBase . '/'],
                  ['@type' => 'ListItem', 'position' => 2, 'name' => 'Simulador do Plano SVD', 'item' => $seoUrl],
              ],
          ],
      ],
  ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) ?>
  </script>

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&amp;family=Roboto:wght@300;400;500;700&amp;display=swap" />
  <link rel="stylesheet" href="../css/site-tailwind.css?v=<?= $v('css/site-tailwind.css') ?>" />
  <link rel="stylesheet" href="../css/site-optimizations.css?v=<?= $v('css/site-optimizations.css') ?>" />
  <link rel="stylesheet" href="../css/styles.css?v=<?= $v('css/styles.css') ?>" />
  <link rel="stylesheet" href="../css/simulador.css?v=<?= $v('css/simulador.css') ?>" />
  <?php if (is_file(__DIR__ . '/../css/simulador-ajuda.css')): ?><link rel="stylesheet" href="../css/simulador-ajuda.css?v=<?= $v('css/simulador-ajuda.css') ?>" /><?php endif; ?>
  <?php include __DIR__ . '/../inc/analytics.php'; ?>
  <?php /* cadastro antes do simulador (02/12/2026): trava ANTES de pintar, pra o
           simulador usavel nao piscar; quem destrava e o inc/zap-gate.php */ ?>
  <style>
    html.zg-sim-travado main.sim, html.zg-sim-travado .sim-rodape{filter:blur(6px);pointer-events:none;user-select:none}
  </style>
  <script>/* 09/12/2026: quem ja se identificou (svd-lead-contato, inc/zap-gate.php) nao trava */(function(){var l=null;try{l=JSON.parse(localStorage.getItem("svd-lead-contato")||"null")}catch(e){}try{if(sessionStorage.getItem("svd-sim-liberado")!=="1"&&!(l&&l.nome&&l.whatsapp)){document.documentElement.classList.add("zg-sim-travado")}}catch(e){}})()</script>
</head>
<body class="bg-brand text-white antialiased font-[var(--font-body)] site-optimized">

  <header class="nao-imprime border-b border-white/10 bg-brand/95">
    <div class="mx-auto flex w-full items-center justify-between gap-4 px-4 py-3 sm:px-8">
      <a href="../"><img decoding="async" src="../imagens/Logo-Branco-1.webp" alt="Sistema Venda Direta" class="h-auto w-[150px] sm:w-[190px]" width="1000" height="300" loading="eager" /></a>
      <?php /* 02/12/2026, usuario: "adiciona icones nos botoes, da destaque pra cada botao" */ ?>
      <div class="sim-topo-acoes">
        <a href="guiado/" class="sim-topo-btn"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6h11M9 12h11M9 18h11"/><path d="m3.5 6 1 1 2-2M3.5 12l1 1 2-2M3.5 18l1 1 2-2"/></svg><span class="lg">Modo guiado</span><span class="cu">Guiado</span></a>
        <a href="<?= htmlspecialchars($demoHref, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="sim-topo-btn demo"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="13" rx="2"/><path d="m10 8.5 4 2.5-4 2.5z"/><path d="M8 21h8M12 17v4"/></svg><span>Ver demonstração</span></a>
        <a href="../sistema-venda-direta/" class="sim-topo-btn forte"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8z"/><circle cx="7.5" cy="7.5" r="1.5"/></svg><span class="lg">Ver a promoção</span><span class="cu">Promoção</span></a>
      </div>
    </div>
  </header>

  <main class="sim mx-auto max-w-site px-4 pb-40 sm:px-6">

    <div class="so-impressao" style="border-bottom:1px solid #cbd5e1;padding-bottom:10px;margin-bottom:12px">
      <p style="font-size:11px;letter-spacing:.14em;text-transform:uppercase">Sistema Venda Direta</p>
      <p style="font-size:21px;font-weight:800;margin-top:4px">Simulação: <span id="pdf-plano">Plano SVD</span> — <span class="sim-nome-empresa">sua empresa</span></p>
      <p id="pdf-data" style="font-size:11px;margin-top:4px"></p>
      <p style="font-size:9px;margin-top:2px;word-break:break-all">Abrir esta simulação: <span id="pdf-link"></span></p>
    </div>

    <section class="sim-hero">
      <?php /* 02/12/2026, usuario: "titulo da pagina e subtexto tb" (largura toda) */ ?>
      <div class="sim-hero-topo">
        <span class="sim-selo nao-imprime">Plano SVD · simulador</span>
        <h1>Monte o <em>seu plano</em> e veja a rede crescer</h1>
        <p class="lead">
          Comece pelo Plano SVD, já preenchido e funcionando, ou por um modelo unilevel ou do zero.
          Ligue e desligue cada bônus, mude níveis, títulos e porcentagens, diga como a sua rede cresce
          e veja 12 meses em três cenários.
        </p>
      </div>
      <div class="sim-hero-esq">
        <div class="sim-empresa nao-imprime">
          <label for="sim-empresa">Nome da sua empresa</label>
          <input id="sim-empresa" class="sim-in" data-path="empresa" data-texto="1" maxlength="80" placeholder="Ex.: Minha Marca Cosméticos" autocomplete="organization" />
        </div>
        <p class="sim-carregar-dica nao-imprime" id="sim-carregar-dica" hidden></p>
        <div class="sim-ia-dica nao-imprime" data-sia-chamada="data-ia" data-sia-titulo="Prefere conversar? Monte ou refine o plano com uma IA"></div>
      </div>
      <div class="sim-grid" style="grid-template-columns:repeat(2,minmax(0,1fr))">
        <div class="sim-kpi"><div class="rot">Consultores ativos no mês 12<span data-ajuda-slot="kpi.ativos" data-rot="Consultores ativos"></span></div><div class="val" id="k-ativos">—</div><div class="sub" id="k-ativos-sub"></div></div>
        <div class="sim-kpi"><div class="rot">Faturamento no mês 12<span data-ajuda-slot="kpi.faturamento" data-rot="Faturamento"></span></div><div class="val" id="k-fat">—</div><div class="sub" id="k-fat-sub"></div></div>
        <div class="sim-kpi"><div class="rot">Bônus projetados no ano<span data-ajuda-slot="kpi.bonus" data-rot="Bônus projetados"></span></div><div class="val" id="k-bonus">—</div><div class="sub" id="k-bonus-sub"></div></div>
        <div class="sim-kpi"><div class="rot">Caixa no fim do ano<span data-ajuda-slot="kpi.caixa" data-rot="Caixa no fim do ano"></span></div><div class="val" id="k-caixa">—</div><div class="sub" id="k-caixa-sub"></div></div>
      </div>
    </section>
    <?php /* 02/12/2026, usuario: "estica isso em 100%, poe icone, e da uma
             explicacao breve.. pode ser botao maior" e "pode deixar o card em
             12/12 embaixo do topo" — largura toda, fora da grade do topo */ ?>
    <div class="sim-cenarios nao-imprime">
      <div class="sim-cenarios-cab">
        <p class="sim-cenarios-tit">Cenário da projeção<span data-ajuda-slot="cenarios" data-rot="Cenários"></span></p>
        <button type="button" class="sim-cen-config" data-cen-config aria-haspopup="dialog">
          <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/></svg>
          Ajustar cenários
        </button>
      </div>
      <div class="sim-cenarios-op" role="group" aria-label="Cenário da projeção">
        <button type="button" data-cenario="conservador" aria-pressed="false">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 7l6 6 4-4 8 8"/><path d="M21 11v6h-6"/></svg>
          <strong>Conservador</strong><span>Menos gente entrando e mais saindo</span>
        </button>
        <button type="button" data-cenario="base" aria-pressed="true">
          <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="3"/></svg>
          <strong>Base</strong><span>Os números que você informou</span>
        </button>
        <button type="button" data-cenario="expansao" aria-pressed="false">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 17l6-6 4 4 8-8"/><path d="M21 13V7h-6"/></svg>
          <strong>Expansão</strong><span>Mais gente entrando e menos saindo</span>
        </button>
      </div>
    </div>
    <p class="sim-aviso" style="margin:0 0 18px">
      Projeções ilustrativas: dependem das premissas que você informa e não são promessa de renda nem de resultado.
      O cálculo roda no seu navegador e nada é enviado.
    </p>

    <?php /* 02/12/2026, usuario: "arruma isso ta confuso tudo junto". As 6 abas
             lado a lado ("Monte" e "Veja" misturados) viram 3 passos em ordem e,
             separado, o que e aprofundamento. */ ?>
    <nav class="sim-abas" aria-label="Partes do simulador">
      <div class="sim-passos" role="tablist" aria-label="Passos">
        <button type="button" role="tab" data-aba="plano" aria-selected="true"><span class="n">1</span><span class="t">Regras<span class="lg"> do plano</span></span></button>
        <span class="seta" aria-hidden="true"></span>
        <button type="button" role="tab" data-aba="operacao" aria-selected="false"><span class="n">2</span><span class="t">Rede<span class="lg"> e custos</span></span></button>
        <span class="seta" aria-hidden="true"></span>
        <button type="button" role="tab" data-aba="saude" aria-selected="false"><span class="n">3</span><span class="t">Resultado</span></button>
      </div>
      <div class="sim-mais" role="tablist" aria-label="Mais detalhes">
        <span class="sim-abas-rot" aria-hidden="true">Mais detalhes</span>
        <button type="button" role="tab" data-aba="rede" aria-selected="false">Crescimento<span class="lg"> da rede</span></button>
        <button type="button" role="tab" data-aba="bonus" aria-selected="false">Cada bônus</button>
        <button type="button" role="tab" data-aba="verificacoes" aria-selected="false">Conferência<span class="lg"> do cálculo</span></button>
      </div>
    </nav>

    <!-- SEU PLANO -->
    <section id="aba-plano" class="sim-painel sim-sec" role="tabpanel" aria-label="Passo 1: regras do plano">
      <header>
        <div>
          <p class="sim-passo-de">Passo 1 de 3</p>
          <h2>Regras do plano</h2>
          <div class="sim-barra"></div>
          <p>Escolha um modelo para começar e ajuste bloco a bloco: ligue o que o seu plano paga, desligue o que não paga e mude níveis, títulos e porcentagens. A projeção recalcula a cada mudança.</p>
        </div>
      </header>
      <p class="sim-grupo-tit nao-imprime">Comece de um modelo<span data-ajuda-slot="modelos" data-rot="Modelos de plano"></span></p>
      <div class="sim-modelos nao-imprime" id="pl-modelos" role="group" aria-label="Modelos de plano"></div>
      <div class="sim-montar">
        <div id="pl-blocos" class="nao-imprime"></div>
        <aside class="sim-resumo" aria-label="Resumo do seu plano">
          <div class="sim-card">
            <p class="rot">Seu plano agora</p>
            <h3 id="pl-nome" style="margin-top:6px">Plano SVD</h3>
            <p class="sim-aviso" id="pl-base" style="margin-top:4px"></p>
            <p class="sim-grupo-tit" style="margin:16px 0 0">O que um pedido distribui, no máximo<span data-ajuda-slot="teto-pedido" data-rot="O que um pedido distribui"></span></p>
            <div class="sim-teto" id="pl-teto"></div>
            <p class="sim-grupo-tit" style="margin:16px 0 0">O que o plano tem</p>
            <ul class="sim-ficha" id="pl-ficha"></ul>
            <p class="sim-aviso" id="pl-fora"></p>
            <label class="sim-campo nao-imprime" style="margin-top:14px"><span>Nome do plano</span><input class="sim-in" data-path="nomePlano" data-texto="1" maxlength="60" /></label>
          </div>
          <div id="pl-result" class="sim-veredito mini"></div>
          <button type="button" class="sim-btn forte nao-imprime sim-so-lado" data-ir="operacao">Continuar: rede e custos</button>
        </aside>
      </div>
      <div class="sim-passo-nav nao-imprime"><span></span><button type="button" class="sim-btn forte" data-ir="operacao">Continuar: rede e custos <span aria-hidden="true">&rarr;</span></button></div>
    </section>

    <!-- SUA REDE -->
    <section id="aba-operacao" class="sim-painel sim-sec" role="tabpanel" aria-label="Passo 2: rede e custos" hidden>
      <header>
        <div>
          <p class="sim-passo-de">Passo 2 de 3</p>
          <h2>Rede e custos</h2>
          <div class="sim-barra"></div>
          <p>Como a rede começa e cresce, o que consultores e clientes compram, o preço do produto e quanto custa operar. São os números do cenário base; o conservador e o de expansão saem deles.</p>
        </div>
      </header>
      <div class="sim-montar">
        <div>
          <div id="p-grupos" class="sim-grid sim-g2"></div>
        </div>
        <aside class="sim-resumo nao-imprime" aria-label="Prévia da rede">
          <div class="sim-card">
            <p class="rot">Sua rede no mês 12 · <span id="o-cenario">cenário base</span></p>
            <div class="sim-grid sim-kpis3">
              <div class="sim-kpi mini"><div class="rot">Ativos</div><div class="val" id="o-ativos">—</div></div>
              <div class="sim-kpi mini"><div class="rot">Níveis</div><div class="val" id="o-niveis">—</div></div>
              <div class="sim-kpi mini"><div class="rot">Com título</div><div class="val" id="o-titulos">—</div></div>
            </div>
            <p class="sim-aviso" id="o-texto"></p>
            <div class="sim-graf sim-arvore" id="g-arvore-op" style="margin-top:10px"></div>
            <p class="sim-aviso">Uma linha fundadora, ilustrada.</p>
          </div>
          <button type="button" class="sim-btn forte sim-so-lado" data-ir="saude">Ver o resultado</button>
        </aside>
      </div>
      <div class="sim-passo-nav nao-imprime"><button type="button" class="sim-btn" data-ir="plano"><span aria-hidden="true">&larr;</span> Regras do plano</button><button type="button" class="sim-btn forte" data-ir="saude">Ver o resultado <span aria-hidden="true">&rarr;</span></button></div>
    </section>

    <!-- POTENCIAL DA REDE -->
    <section id="aba-rede" class="sim-painel sim-sec" role="tabpanel" aria-label="Crescimento da rede" hidden>
      <header>
        <div>
          <p class="sim-passo-de">Mais detalhes</p>
          <h2>Crescimento da rede da <span class="sim-nome-empresa">sua empresa</span></h2>
          <div class="sim-barra"></div>
          <p>Veja a rede crescer, quem já chega a um título e de onde vem cada bônus. Escolha o mês para ver a fotografia daquele momento.</p>
        </div>
        <label class="sim-campo nao-imprime" style="min-width:150px"><span>Fotografia do</span><select class="sim-in sim-mes" aria-label="Mês da fotografia"></select></label>
      </header>

      <div class="sim-grid sim-g4">
        <div class="sim-kpi"><div class="rot">Consultores ativos · <span class="sim-mes-rot">mês 12</span></div><div class="val" id="r-ativos">—</div><div class="sub" id="r-ativos-sub"></div></div>
        <div class="sim-kpi"><div class="rot">Pedidos pagos no mês</div><div class="val" id="r-pedidos">—</div><div class="sub" id="r-pedidos-sub"></div></div>
        <div class="sim-kpi"><div class="rot">Volume do mês</div><div class="val" id="r-pb">—</div><div class="sub" id="r-pb-sub"></div></div>
        <div class="sim-kpi"><div class="rot">Consultores aptos a receber</div><div class="val" id="r-elig">—</div><div class="sub" id="r-elig-sub"></div></div>
      </div>

      <div class="sim-grid sim-g2" style="margin-top:14px">
        <div class="sim-card">
          <h3>Uma linha fundadora, ilustrada</h3>
          <p id="r-estrutura"></p>
          <div class="sim-graf sim-arvore" id="g-arvore" style="margin-top:12px"></div>
          <p class="sim-aviso">Árvore sintética e equilibrada, só para visualizar. Numa rede real as linhas crescem de forma desigual; por isso compressão, diferencial e gerações aparecem como faixa estimada.</p>
        </div>
        <div class="sim-card">
          <h3>Títulos e conquistas</h3>
          <p>Títulos na rede no <span class="sim-mes-rot">mês 12</span>:</p>
          <ul class="sim-legenda" id="r-titulos" style="margin-top:8px"></ul>
          <h3 style="margin-top:16px">Marcos do fundador</h3>
          <div id="r-marcos" style="margin-top:6px"></div>
          <p class="sim-aviso" id="r-proximo"></p>
        </div>
      </div>

      <div class="sim-card" style="margin-top:14px">
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:8px;align-items:baseline">
          <h3>Bônus projetados por origem, mês a mês</h3>
          <button type="button" class="sim-link nao-imprime" data-tabela="t-bonus-wrap">Ver em tabela</button>
        </div>
        <div class="sim-graf" id="g-bonus" style="margin-top:10px"></div>
        <div class="sim-tabela-wrap" id="t-bonus-wrap" hidden style="margin-top:10px"><div id="t-bonus"></div></div>
      </div>

      <div class="sim-card" id="calc-carreira" style="margin-top:14px">
        <h3>Veja o caminho até a sua próxima conquista</h3>
        <p>Informe o seu volume e o de cada linha no mês. O título usa a meta de pontos do mês, e cada linha conta no máximo o VML do título.</p>
        <div class="sim-grid sim-g2" style="margin-top:12px">
          <div>
            <div class="sim-grid sim-g2">
              <label class="sim-campo"><span>Seu volume pessoal<small>pontos no mês</small></span><span class="sim-sufixo"><input id="c-pessoal" class="sim-in" type="text" inputmode="decimal" autocomplete="off" data-num="2" value="100" /><i aria-hidden="true">pts</i></span></label>
              <label class="sim-campo"><span>Sua maior compra única<small>pontos</small></span><span class="sim-sufixo"><input id="c-compra" class="sim-in" type="text" inputmode="decimal" autocomplete="off" data-num="2" value="65" /><i aria-hidden="true">pts</i></span></label>
            </div>
            <div id="c-linhas" class="sim-grid sim-g2" style="margin-top:10px"></div>
            <div class="nao-imprime" style="display:flex;gap:8px;margin-top:10px">
              <button type="button" class="sim-btn" id="c-mais">+ linha</button>
              <button type="button" class="sim-btn" id="c-menos">− linha</button>
            </div>
          </div>
          <div id="c-saida"></div>
        </div>
      </div>
      <div class="sim-passo-nav nao-imprime"><button type="button" class="sim-btn" data-ir="saude"><span aria-hidden="true">&larr;</span> Voltar ao resultado</button><span></span></div>
    </section>

    <!-- SAUDE DA OPERACAO -->
    <section id="aba-saude" class="sim-painel sim-sec" role="tabpanel" aria-label="Passo 3: resultado" hidden>
      <header>
        <div>
          <p class="sim-passo-de">Passo 3 de 3</p>
          <h2>Resultado: o plano fecha a conta?</h2>
          <div class="sim-barra"></div>
          <p>O lado da empresa: faturamento pelo valor pago, custo do produto, bônus projetados, custos e caixa. É aqui que se vê se o plano fecha a conta.</p>
        </div>
      </header>
      <div id="s-veredito" class="sim-veredito"></div>
      <div class="sim-grid sim-g2" style="margin-top:14px">
        <div class="sim-card">
          <h3>Os três cenários lado a lado</h3>
          <div class="sim-tabela-wrap" style="margin-top:10px" id="s-cenarios"></div>
          <p class="sim-aviso">O que muda de um cenário para outro:</p>
          <ul id="s-premissas-cenario" class="sim-aviso" style="padding-left:18px;margin-top:6px"></ul>
        </div>
        <div class="sim-card">
          <div style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:8px;align-items:baseline">
            <h3>Caixa acumulado</h3>
          </div>
          <p>Parte do investimento inicial, negativo, e soma o resultado de cada mês.</p>
          <div class="sim-graf" id="g-caixa" style="margin-top:10px"></div>
          <div class="sim-tabela-wrap" id="t-caixa-wrap" style="margin-top:10px"><div id="t-caixa"></div></div>
        </div>
      </div>
      <div class="sim-card" style="margin-top:14px">
        <h3>Mês a mês, no cenário escolhido</h3>
        <p>Cada bônus aparece na base certa (pontos ou reais) e só uma vez: fundos e comissões não se somam em dobro.</p>
        <div class="sim-tabela-wrap" style="margin-top:10px" id="t-dre"></div>
      </div>
      <div class="sim-passo-nav nao-imprime"><button type="button" class="sim-btn" data-ir="operacao"><span aria-hidden="true">&larr;</span> Rede e custos</button><button type="button" class="sim-btn forte" data-salvar>Salvar em Meus planos</button></div>
    </section>

    <!-- BONUS -->
    <section id="aba-bonus" class="sim-painel sim-sec" role="tabpanel" aria-label="Cada bônus em detalhe" hidden>
      <header>
        <div>
          <p class="sim-passo-de">Mais detalhes</p>
          <h2>Cada bônus em detalhe</h2>
          <div class="sim-barra"></div>
          <p>Abra cada bônus para ver a fórmula, os requisitos e o efeito de mudar uma variável. As regras se mudam no passo 1, Regras do plano. <strong>Potencial</strong> é a tabela cheia; <strong>elegível</strong>, o que tem quem receba na rede; <strong>projetado</strong>, o que sai do caixa.</p>
        </div>
        <label class="sim-campo nao-imprime" style="min-width:150px"><span>Valores do</span><select class="sim-in sim-mes" aria-label="Mês dos valores"></select></label>
      </header>
      <div id="b-lista" class="sim-grid"></div>
      <div class="sim-passo-nav nao-imprime"><button type="button" class="sim-btn" data-ir="saude"><span aria-hidden="true">&larr;</span> Voltar ao resultado</button><span></span></div>
    </section>

    <!-- VERIFICACOES -->
    <section id="aba-verificacoes" class="sim-painel sim-sec sim-verif" role="tabpanel" aria-label="Conferência do cálculo" hidden>
      <header>
        <div>
          <p class="sim-passo-de">Mais detalhes</p>
          <h2>Conferência do cálculo</h2>
          <div class="sim-barra"></div>
          <p>Casos simples, conferidos no seu navegador contra as regras do Plano SVD original e dos blocos do construtor, para você confiar nos números.</p>
        </div>
      </header>
      <p id="v-resumo" style="font-weight:700"></p>
      <ul id="v-lista" style="margin-top:8px"></ul>
      <div class="sim-passo-nav nao-imprime"><button type="button" class="sim-btn" data-ir="saude"><span aria-hidden="true">&larr;</span> Voltar ao resultado</button><span></span></div>
    </section>

    <section class="sim-sec nao-imprime">
      <div class="sim-card" style="display:grid;gap:14px">
        <div>
          <h2>Quer esse plano rodando na <span class="sim-nome-empresa">sua empresa</span>?</h2>
          <div class="sim-barra"></div>
          <p style="margin-top:10px;color:var(--sim-text-2);max-width:760px;line-height:1.55">
            O Plano SVD já roda no Sistema Venda Direta, e o plano que você montou aqui também pode rodar.
            Na conversa a gente parte desta simulação: o link vai junto com a mensagem.
          </p>
        </div>
        <div style="display:flex;flex-wrap:wrap;gap:10px">
          <a class="sim-btn zap sim-cta-zap" href="https://wa.me/5511994566726" target="_blank" rel="noopener noreferrer">Conversar sobre adaptar este plano</a>
          <a class="sim-btn forte" href="<?= htmlspecialchars($demoHref, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener">Ver o sistema funcionando</a>
          <button type="button" class="sim-btn" id="btn-restaurar">Voltar ao Plano SVD original</button>
        </div>
      </div>
    </section>
  </main>

  <?php /* Ajustar os cenarios (02/12/2026): era um quadro no passo 2; o usuario pediu
           "uma engrenagem la em cima no cenario... e poe uma modal la, explicando" */ ?>
  <div id="sim-cen-dlg" class="sim sim-dlg nao-imprime" hidden role="dialog" aria-modal="true" aria-labelledby="sim-cen-t">
    <div class="caixa larga">
      <button type="button" class="x" data-cen-fechar aria-label="Fechar">&times;</button>
      <p class="selo">Cenários</p>
      <h2 id="sim-cen-t">Ajustar os cenários</h2>
      <p class="sub">O <strong>Base</strong> são os números que você colocou em Rede e custos. Diga como cada um fica se a rede andar <strong>pior</strong> (Conservador) ou <strong>melhor</strong> (Expansão) que o esperado.</p>
      <div id="p-cenarios"></div>
      <div class="sim-passo-nav">
        <button type="button" class="sim-btn" data-cen-padrao>Voltar ao padrão</button>
        <button type="button" class="sim-btn forte" data-cen-fechar>Pronto</button>
      </div>
    </div>
  </div>

  <div class="sim sim-rodape nao-imprime">
    <div>
      <div class="item"><span>Cenário</span><strong id="f-cenario">Base</strong></div>
      <div class="item"><span>Bônus<span class="lg"> no mês 12</span><span data-ajuda-slot="rodape.payout" data-rot="Bônus no mês 12"></span></span><strong id="f-payout">—</strong></div>
      <div class="item opc"><span>Sobra no mês 12<span data-ajuda-slot="rodape.sobra" data-rot="Sobra no mês 12"></span></span><strong id="f-sobra">—</strong></div>
      <div class="item"><span>Caixa<span class="lg"> em 12 meses</span><span data-ajuda-slot="rodape.caixa" data-rot="Caixa em 12 meses"></span></span><strong id="f-caixa">—</strong></div>
      <?php /* 02/12/2026, usuario: "rodape ficou espremido.. os numeros sao importantes..
               poe um botao de acoes, quando clica abre um menu" */ ?>
      <div class="acoes sim-acoes">
        <button type="button" class="sim-btn forte" id="btn-acoes" aria-haspopup="menu" aria-expanded="false" aria-controls="sim-acoes-lista">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>Ações<span class="sim-conta" id="btn-acoes-n" hidden></span>
        </button>
        <div class="sim-acoes-lista" id="sim-acoes-lista" role="menu" aria-label="Ações da simulação" hidden>
          <button type="button" role="menuitem" id="btn-nova" data-nova><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>Nova simulação</button>
          <button type="button" role="menuitem" id="btn-carregar" data-carregar><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>Carregar um plano<span class="sim-conta" id="btn-carregar-n" hidden></span></button>
          <button type="button" role="menuitem" id="btn-salvar" data-salvar><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h11l3 3v13H5z"/><path d="M8 4v5h7V4M8 20v-6h8v6"/></svg>Salvar em Meus planos</button>
          <button type="button" role="menuitem" id="btn-ia" data-ia data-sia-logos>Montar ou refinar com IA</button>
          <button type="button" role="menuitem" id="btn-link"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/></svg>Copiar link do plano</button>
          <button type="button" role="menuitem" id="btn-pdf"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3h7l5 5v13H7z"/><path d="M14 3v5h5M10 13h6M10 17h6"/></svg>Baixar em PDF</button>
        </div>
      </div>
    </div>
  </div>

  <?php /* ESCOLHA DO MODO (02/12/2026). Usuario: "logo quando liberar ja tem que
           aparecer se ele quer fazer com o wizard ou abrir o modo avancado".
           Aparece assim que o cadastro libera o simulador (espera a classe
           zg-sim-travado sair) e toda vez que alguem chega aqui, menos: link de
           simulacao (#p=, vem do "ajuste fino" do guiado ou de compartilhar),
           ?modo=avancado e quem ja escolheu o avancado nesta aba. */ ?>
  <style>
    #sc[hidden]{display:none}
    #sc{position:fixed;inset:0;z-index:9990;display:flex;align-items:center;justify-content:center;background:rgba(2,12,34,.8);padding:16px;overflow:auto}
    #sc .sc-caixa{position:relative;width:100%;max-width:780px;background:#0a3f93;border:1px solid rgba(255,255,255,.2);border-radius:24px;padding:26px 22px 22px;box-shadow:0 24px 60px rgba(0,0,0,.45);color:#fff;font-family:Roboto,system-ui,sans-serif;margin:auto}
    #sc .sc-selo{display:inline-flex;border:1px solid rgba(252,211,77,.5);background:rgba(252,211,77,.14);color:#fde68a;border-radius:999px;padding:5px 12px;font-size:.7rem;font-weight:700;letter-spacing:.14em;text-transform:uppercase;margin:0}
    #sc h2{font:800 clamp(1.4rem,3.4vw,1.9rem)/1.15 Montserrat,system-ui,sans-serif;margin:12px 40px 4px 0}
    #sc .sc-sub{color:rgba(255,255,255,.8);margin:0 0 18px;font-size:.98rem;line-height:1.5}
    #sc .sc-opcoes{display:grid;gap:12px;grid-template-columns:1fr}
    @media (min-width:640px){#sc .sc-opcoes{grid-template-columns:1fr 1fr}}
    #sc .sc-op{position:relative;display:flex;flex-direction:column;gap:8px;text-align:left;background:rgba(255,255,255,.08);border:1.5px solid rgba(255,255,255,.2);border-radius:18px;padding:18px;color:#fff;font:inherit;cursor:pointer;text-decoration:none}
    #sc .sc-op:hover{background:rgba(255,255,255,.13)}
    #sc .sc-op.rec{border-color:#fcd34d;background:rgba(252,211,77,.12)}
    #sc .sc-op svg{width:30px;height:30px;color:#fcd34d}
    #sc .sc-op strong{font:800 1.2rem Montserrat,system-ui,sans-serif}
    #sc .sc-op .t{color:rgba(255,255,255,.82);font-size:.92rem;line-height:1.5}
    #sc .sc-op .cta{margin-top:auto;padding-top:6px;font-weight:700;font-size:.9rem;color:#fcd34d}
    #sc .sc-tag{position:absolute;top:14px;right:14px;background:#fbbf24;color:#0a2a66;border-radius:999px;padding:4px 10px;font-size:.7rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase}
    #sc .sc-x{position:absolute;top:14px;right:14px;width:36px;height:36px;border:0;border-radius:50%;background:rgba(255,255,255,.14);color:#fff;font-size:22px;line-height:36px;cursor:pointer;padding:0}
    #sc :focus-visible{outline:3px solid #fcd34d;outline-offset:2px}
    #sc .sc-ia{margin:14px 0 0}
    #sc .sc-ia .sia-cta{max-width:none}
  </style>
  <div id="sc" class="nao-imprime" hidden role="dialog" aria-modal="true" aria-labelledby="sc-t">
    <div class="sc-caixa">
      <button type="button" class="sc-x" data-sc="avancado" aria-label="Fechar e usar o modo avançado">&times;</button>
      <p class="sc-selo">Simulador de plano</p>
      <h2 id="sc-t">Como você quer montar o seu plano?</h2>
      <p class="sc-sub">Os dois usam o mesmo cálculo. Dá pra trocar de modo depois.</p>
      <div class="sc-opcoes">
        <a class="sc-op rec" href="guiado/" data-sc="guiado">
          <span class="sc-tag">Recomendado</span>
          <svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6h11M9 12h11M9 18h11"/><path d="m3.5 6 1 1 2-2M3.5 12l1 1 2-2M3.5 18l1 1 2-2"/></svg>
          <strong>Guiado</strong>
          <span class="t">10 perguntas simples, sem termo técnico. Em 2 minutos você vê se o plano se paga e compara versões lado a lado.</span>
          <span class="cta">Montar respondendo perguntas &rarr;</span>
        </a>
        <button type="button" class="sc-op" data-sc="avancado">
          <svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h10M18 7h2M4 17h4M12 17h8"/><circle cx="16" cy="7" r="2"/><circle cx="10" cy="17" r="2"/></svg>
          <strong>Avançado</strong>
          <span class="t">Todas as regras do plano: níveis, títulos, kits, ativação e cenários. Para quem já conhece plano de marketing multinível.</span>
          <span class="cta">Abrir o modo avançado &rarr;</span>
        </button>
      </div>
      <div class="sc-ia" data-sia-chamada="data-sc-ia" data-sia-titulo="Ou monte conversando com uma IA"></div>
    </div>
  </div>
  <script>
    (function () {
      var caixa = document.getElementById("sc"), html = document.documentElement;
      var q = new URLSearchParams(location.search);
      function escolheuAvancado() { try { return sessionStorage.getItem("svd-sim-modo") === "avancado"; } catch (e) { return false; } }
      if (/[#&][pw]=/.test(location.hash) || q.get("modo") === "avancado" || escolheuAvancado()) return;
      function evento(nome, p) { if (typeof window.gtag === "function") window.gtag("event", nome, p || {}); }
      function mostrar() {
        caixa.hidden = false; html.style.overflow = "hidden";
        evento("simulador_escolha_aberta");
        setTimeout(function () { try { caixa.querySelector(".sc-op.rec").focus(); } catch (e) {} }, 30);
      }
      function avancado() {
        try { sessionStorage.setItem("svd-sim-modo", "avancado"); } catch (e) {}
        caixa.hidden = true; html.style.overflow = "";
        evento("simulador_escolha", { modo: "avancado" });
      }
      caixa.addEventListener("click", function (ev) {
        if (ev.target.closest && ev.target.closest("[data-sc-ia]")) { if (window.SIMIA) window.SIMIA.abrir({ modo: "escolha" }); return; }
        var b = ev.target.closest ? ev.target.closest("[data-sc]") : null;
        if (!b) { if (ev.target === caixa) avancado(); return; }
        if (b.getAttribute("data-sc") === "avancado") { ev.preventDefault(); avancado(); }
        else evento("simulador_escolha", { modo: "guiado" });
      });
      document.addEventListener("keydown", function (ev) { if (ev.key === "Escape" && !caixa.hidden) avancado(); });
      // com o cadastro aberto, espera ele liberar o simulador
      if (html.classList.contains("zg-sim-travado") && window.MutationObserver) {
        var mo = new MutationObserver(function () {
          if (!html.classList.contains("zg-sim-travado")) { mo.disconnect(); mostrar(); }
        });
        mo.observe(html, { attributes: true, attributeFilter: ["class"] });
      } else {
        mostrar();
      }
    })();
  </script>
  <script src="../js/simulador-plano.js?v=<?= $v('js/simulador-plano.js') ?>"></script>
  <script src="../js/simulador-wizard.js?v=<?= $v('js/simulador-wizard.js') ?>"></script>
  <script src="../js/simulador-ia.js?v=<?= $v('js/simulador-ia.js') ?>"></script>
  <?php if (is_file(__DIR__ . '/../js/simulador-ajuda.js')): ?><script src="../js/simulador-ajuda.js?v=<?= $v('js/simulador-ajuda.js') ?>"></script><?php endif; ?>
  <script src="../js/simulador-plano-tela.js?v=<?= $v('js/simulador-plano-tela.js') ?>"></script>
  <?php $zapOrigem = 'simulador'; include __DIR__ . '/../inc/zap-tracking.php'; ?>
</body>
</html>
