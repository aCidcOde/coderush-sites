<?php
declare(strict_types=1);

/*
[Pagina de produto — Sistema MMN]
@Author: André Gomes ( @acidcode )
@since 2026-08-25

POR QUE ESTA PAGINA EXISTE: "sistema mmn" e a maior demanda comercial do nicho —
182 impressoes em 90 dias — e estavamos na posicao 26,9, ou seja, pagina 3.
Nenhuma pagina do site era SOBRE isso: quem buscava caia na home, que fala de
"venda direta" primeiro e trata MMN como sinonimo secundario.

Artigo de blog rankeia pra duvida; pagina de produto rankeia pra produto. Esta e
de produto: o termo esta na URL, no title, no H1, no primeiro paragrafo e nos
subtitulos, sem repeticao forcada.

REPAGINADA EM 10/12/2026 (usuario: "essa pagina ta meio degradada [...]
desatualizada em relacao a index"). Ganhou o cabecalho, o rodape, a conversa com
IA, as telas reais, o simulador e o botao flutuante da home; o conteudo de MMN
(recursos, planos e bonus, integracoes, preco, FAQ) e o que separa esta pagina da
home. No Search Console (90 dias ate 08/12) as duas aparecem nas mesmas buscas de
MMN e a home ganha quase todas (posicao 15-20 contra 25-70 aqui). Ancoras
#demonstracao, #integracoes e #falar sao destino de sitelink/anuncio: nao mudar.

MEDICAO: baseline de 28 dias em docs/seo-medicao.md. Sem teste A/B classico —
o Google indexa uma URL so, e servir versao diferente pro mesmo endereco e
cloaking. O teste aqui e temporal, com baseline congelado.
*/

require_once __DIR__ . '/../inc/promo.php';
require_once __DIR__ . '/../inc/conversa-ia.php'; // "Abrir no ChatGPT/Claude" do topo, como na home

$seoBase = 'https://sistemavendadireta.com.br';
$seoUrl = $seoBase . '/sistema-mmn/';
// 23/11/2026: "software" entrou no title. No Search Console (90 dias) as buscas de
// compra somam ~300 impressoes so nas variantes com "software" (software mmn,
// software para/de marketing multinivel) — e todas caiam na home, nao aqui.
// "plataforma" desceu pro primeiro paragrafo, onde continua sendo lida.
$seoTitle = 'Sistema MMN: software de marketing multinível pronto para operar';
// 160 chars e onde o Google corta no desktop. Passar disso entrega a frase pra
// ele reescrever — e a promessa que traz o clique deixa de ser nossa.
$seoDescription = 'Sistema MMN com rede unilevel, escritório do consultor, loja e '
    . 'financeiro integrados. A partir de ' . promoPrecoInstalacao() . '. Veja a demonstração na hora.';

$whatsappHref = 'https://wa.me/5511994566726?text=' . rawurlencode(
    'Ola! Vi a pagina de Sistema MMN no site e quero saber mais.');
$demoHref = demoLink('sistema-mmn');

// FAQ em JSON-LD: e o formato que a busca e as IAs extraem como resposta direta.
$faq = [
    ['O que é um sistema MMN?',
     'É a plataforma que administra uma operação de marketing multinível: cadastro e rede de '
     . 'consultores, cálculo automático de comissões e bônus, escritório virtual de cada '
     . 'distribuidor, loja para venda ao consumidor e o financeiro que paga tudo isso. Sem ele, '
     . 'a rede é controlada em planilha — o que funciona até a primeira dezena de consultores.'],
    ['Quanto custa um sistema MMN?',
     'No Sistema Venda Direta a instalação parte de ' . promoPrecoInstalacao() . ' e a mensalidade começa em R$ 500, '
     . 'escalando conforme o faturamento da operação. A instalação inclui a parametrização do seu '
     . 'plano de negócio: a regra de comissão é configurada, não improvisada.'],
    ['Quanto tempo leva para colocar no ar?',
     'A New Professional\'s, no Paraguai, entrou em operação em 10 dias — com três idiomas, preço '
     . 'em guarani e 170 SKUs carregados. O prazo depende do tamanho do catálogo e da complexidade '
     . 'do plano, mas a plataforma já existe: não se constrói do zero.'],
    ['Dá para simular o plano de comissões antes de contratar?',
     'Sim, de graça. No simulador de plano você escolhe quantos níveis paga e quanto vai para cada um, informa a '
     . 'entrada, a compra mínima, o custo fixo e o imposto, e vê mês a mês quanto a rede recebe, quanto sobra para a '
     . 'empresa e em que mês o caixa sai do vermelho. Se o plano dá prejuízo, ele mostra o que mudar para chegar no lucro.'],
    ['O sistema suporta plano unilevel e binário?',
     'Sim. A plataforma suporta rede unilevel, binária com troca de perna preferencial e comissão '
     . 'por cargo. Hoje recomendamos planos baseados em unilevel e carreira — o simulador de plano '
     . 'do site mostra por que a matemática costuma fechar melhor assim.'],
    ['Dá para testar antes de contratar?',
     'Sim. Você deixa nome e WhatsApp e entra na hora no ambiente de demonstração: loja com produtos reais, escritório do '
     . 'consultor e painel administrativo, com as credenciais publicadas na própria página.'],
    ['O sistema funciona em outros países?',
     'Sim. Há operações rodando no Brasil, no Paraguai e na Bolívia, com múltiplos idiomas, '
     . 'múltiplas moedas e documento fiscal por país (CPF/CNPJ, C.I./RUC).'],

    // As perguntas abaixo entraram em 20/09/2026, depois de comparar com o FAQ
    // do concorrente que mais aparece na busca. O dele nao e SEO — e a lista de
    // objecoes que travam a venda, respondidas antes de a pessoa perguntar:
    // "preciso de equipe tecnica?", "vale migrar do sistema atual?", "serve pra
    // servico recorrente?". O nosso respondia o que e conveniente contar.
    ['Preciso de equipe técnica para mexer nas regras de comissão?',
     'Não. As faixas, percentuais e condições de graduação são configuradas no administrativo, '
     . 'não no código. Mudar o plano é tarefa de quem entende do negócio, não de desenvolvedor — '
     . 'e isso importa porque plano de marketing muda: ele é ajustado conforme a rede reage.'],
    ['Vale a pena migrar de planilha ou de um sistema antigo?',
     'Migramos o seu sistema atual como parte da implantação: cadastro de consultores, a rede com '
     . 'a estrutura preservada, histórico de pedidos e saldos. O medo legítimo aqui é perder a '
     . 'genealogia no caminho — é o ativo da operação. A árvore vem inteira, com a posição de cada '
     . 'distribuidor onde estava.'],
    ['Serve para serviço recorrente ou só para produto físico?',
     'Os dois, e são modelos diferentes. Produto físico usa catálogo, margem por consultor, frete e '
     . 'recompra. Serviço recorrente usa comissão residual mês a mês enquanto o contrato durar, '
     . 'portal do assinante e acompanhamento de cancelamento. A plataforma trata cada um com as '
     . 'ferramentas do seu modelo, em vez de forçar assinatura dentro de uma loja de produto.'],
    ['O sistema é white label? Aparece a marca de vocês?',
     'A operação roda com a sua marca, suas cores e seu domínio. O consultor e o cliente final não '
     . 'veem o Sistema Venda Direta em lugar nenhum — veem a sua empresa.'],
    ['E se a rede crescer rápido? O sistema aguenta?',
     'A base instalada inclui operação com mais de dez anos de rede ativa e centro de distribuição '
     . 'integrado. A mensalidade acompanha o faturamento em faixas, então crescer não gera '
     . 'renegociação de contrato nem migração de plataforma no meio do caminho.'],
    ['Com quais sistemas de pagamento e gestão vocês integram?',
     'Pagamento por Pix, boleto e cartão via Efí (Gerencianet) e outros adquirentes conforme a '
     . 'operação; emissão de NF-e e NFS-e; e integração com ERP por API — há cliente rodando com '
     . 'TOTVS sincronizando produtos, clientes e vendas. Integração fora dessa lista é avaliada '
     . 'caso a caso, e a plataforma expõe API para o que for específico da sua operação.'],
    ['Quem cuida do sistema depois que entra no ar?',
     'A mesma equipe que implanta. Há operações que acompanhamos há mais de dez anos, com evolução '
     . 'contínua — não é entrega de projeto e adeus. Suporte em português com a nossa equipe no horário '
     . 'comercial e, a qualquer hora, um agente de IA ligado no servidor do seu sistema, com permissões de suporte.'],
];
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
  <meta property="og:title" content="<?= htmlspecialchars($seoTitle, ENT_QUOTES, 'UTF-8') ?>" />
  <meta property="og:description" content="<?= htmlspecialchars($seoDescription, ENT_QUOTES, 'UTF-8') ?>" />
  <meta property="og:url" content="<?= htmlspecialchars($seoUrl, ENT_QUOTES, 'UTF-8') ?>" />
  <meta property="og:site_name" content="Sistema Venda Direta" />
  <meta property="og:image" content="<?= htmlspecialchars($seoBase . promoOgImagem(), ENT_QUOTES, 'UTF-8') ?>" />

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&amp;family=Roboto:wght@300;400;500;700&amp;display=swap" />
  <link rel="preload" as="image" href="../imagens/sistema/escritorio-rede-800.webp" fetchpriority="high" />
  <link rel="stylesheet" href="../css/site-tailwind.css?v=<?= (string) @filemtime(__DIR__ . '/../css/site-tailwind.css') ?>" />
  <link rel="stylesheet" href="../css/site-optimizations.css?v=<?= (string) @filemtime(__DIR__ . '/../css/site-optimizations.css') ?>" />
  <link rel="stylesheet" href="../css/styles.css?v=<?= (string) @filemtime(__DIR__ . '/../css/styles.css') ?>" />
  <style>
    /* tela real no topo (mesmo desenho da home): painel no computador + escritorio no celular */
    .sis-hero{position:relative;width:100%;max-width:600px;margin:0 auto;padding:0 0 0 22px}
    .sis-desk{display:block;border-radius:14px;overflow:hidden;background:#fff;box-shadow:0 24px 60px rgba(0,0,0,.35);outline:1px solid rgba(255,255,255,.15)}
    .sis-pontos{display:flex;gap:5px;padding:8px 10px;background:#e8edf5}.sis-pontos i{width:9px;height:9px;border-radius:50%;background:#c3ccd9}
    .sis-desk img{display:block;width:100%;height:auto}
    .sis-cel{position:absolute;left:0;bottom:-22px;width:29%;border-radius:22px;overflow:hidden;border:6px solid #0b1220;background:#fff;box-shadow:0 18px 40px rgba(0,0,0,.45)}
    .sis-cel img{display:block;width:100%;height:auto;aspect-ratio:390/600;object-fit:cover;object-position:top}
    .sis-hero figcaption{margin:30px 0 0;padding-left:34%;text-align:right;font-size:.75rem;line-height:1.4;color:rgba(255,255,255,.6)}
    @media (max-width:640px){.sis-hero{padding-left:14px}.sis-cel{width:32%;border-width:4px;border-radius:16px}}
    .svd-novo{display:inline-flex;align-items:center;gap:5px;border-radius:999px;background:#fbbf24;color:#004AAD;font:800 10px/1 Roboto,system-ui,sans-serif;letter-spacing:.08em;text-transform:uppercase;padding:4px 7px}
    .svd-novo::before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor;animation:svd-pulso 1.6s ease-in-out infinite}
    @keyframes svd-pulso{50%{opacity:.25}}
    @media (prefers-reduced-motion:reduce){.svd-novo::before{animation:none}}
    /* recursos e bonus: cartao com icone (10/12/2026) */
    .mmn-ic{display:inline-grid;place-items:center;width:40px;height:40px;border-radius:12px;background:rgba(252,211,77,.14);color:#fcd34d;flex:none}
    .mmn-ic svg{width:22px;height:22px}
    /* FAQ aberto/fechado: o texto continua no HTML (busca e IA leem igual) */
    .mmn-faq details{border:1px solid rgba(255,255,255,.2);background:rgba(255,255,255,.05);border-radius:16px}
    .mmn-faq details[open]{background:rgba(255,255,255,.08);border-color:rgba(252,211,77,.45)}
    .mmn-faq summary{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:16px 18px;cursor:pointer;list-style:none;font-weight:600}
    .mmn-faq summary::-webkit-details-marker{display:none}
    .mmn-faq summary::after{content:"+";flex:none;font:700 1.3rem/1 Roboto,system-ui,sans-serif;color:#fcd34d}
    .mmn-faq details[open] summary::after{content:"\2212"}
    .mmn-faq summary:focus-visible{outline:3px solid #fcd34d;outline-offset:2px;border-radius:16px}
    .mmn-faq details p{margin:0;padding:0 18px 16px;font-size:.92rem;line-height:1.6;color:rgba(255,255,255,.86)}
  </style>

  <script type="application/ld+json">
  <?= json_encode([
      '@context' => 'https://schema.org',
      '@type' => 'SoftwareApplication',
      'name' => 'Sistema Venda Direta — Sistema MMN',
      'applicationCategory' => 'BusinessApplication',
      'operatingSystem' => 'Web',
      'description' => $seoDescription,
      'url' => $seoUrl,
      'image' => $seoBase . '/imagens/sistema/escritorio-rede.webp',
      'offers' => [
          '@type' => 'Offer',
          'price' => (string) (promoAtiva() ? PROMO_INSTALL_AVISTA : PROMO_INSTALL_DE),
          'priceCurrency' => 'BRL',
          'description' => 'Instalação a partir de ' . promoPrecoInstalacao()
              . '; mensalidade a partir de R$ 500.',
      ],
      'provider' => ['@type' => 'Organization', 'name' => 'Sistema Venda Direta', 'url' => $seoBase, 'taxID' => '23.775.966/0001-04'],
  ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) ?>
  </script>

  <script type="application/ld+json">
  <?= json_encode([
      '@context' => 'https://schema.org',
      '@type' => 'FAQPage',
      'mainEntity' => array_map(static fn ($p) => [
          '@type' => 'Question',
          'name' => $p[0],
          'acceptedAnswer' => ['@type' => 'Answer', 'text' => $p[1]],
      ], $faq),
  ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) ?>
  </script>

  <script type="application/ld+json">
  <?= json_encode([
      '@context' => 'https://schema.org',
      '@type' => 'BreadcrumbList',
      'itemListElement' => [
          ['@type' => 'ListItem', 'position' => 1, 'name' => 'Sistema Venda Direta', 'item' => $seoBase . '/'],
          ['@type' => 'ListItem', 'position' => 2, 'name' => 'Sistema MMN', 'item' => $seoUrl],
      ],
  ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) ?>
  </script>

  <?php include __DIR__ . '/../inc/analytics.php'; ?>
</head>
<body class="bg-brand text-white antialiased font-[var(--font-body)] site-optimized">
  <a href="#conteudo" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-full focus:bg-white focus:px-4 focus:py-2 focus:text-brand focus:font-semibold">
    Pular para o conteúdo
  </a>

  <?php /* 10/12/2026: o mesmo cabecalho da home (era um topo proprio, so com logo e
           dois links). Os itens apontam pras secoes desta pagina; o logo volta pra home. */ ?>
  <header id="site-header" class="sticky top-0 z-40 border-b border-white/10 bg-brand/95 backdrop-blur">
    <div class="mx-auto max-w-site px-4 sm:px-6">
      <nav class="flex items-center justify-between gap-4 py-3" aria-label="Menu principal">
        <a href="../" class="block" aria-label="Sistema Venda Direta — página inicial">
          <img decoding="async" src="../imagens/Logo-Branco-1.webp" alt="Sistema Venda Direta" class="h-auto w-[165px] sm:w-[210px] lg:w-[260px]" width="1000" height="300" />
        </a>

        <ul class="hidden items-center gap-6 lg:flex">
          <li><a href="#recursos" class="whitespace-nowrap text-sm font-medium text-white/90 hover:text-white">Recursos</a></li>
          <li><a href="#planos" class="whitespace-nowrap text-sm font-medium text-white/90 hover:text-white">Planos e bônus</a></li>
          <li><a href="../simulador/guiado/" class="inline-flex items-center gap-2 whitespace-nowrap text-sm font-semibold text-white hover:text-amber-200">Simulador <span class="svd-novo">Novo</span></a></li>
          <li><a href="#preco" class="whitespace-nowrap text-sm font-medium text-white/90 hover:text-white">Preço</a></li>
          <li><a href="../cases/" class="whitespace-nowrap text-sm font-medium text-white/90 hover:text-white">Cases</a></li>
        </ul>

        <a href="#falar" class="hidden rounded-full border border-white/70 px-4 py-2 text-sm font-medium transition hover:bg-white/10 md:inline-flex">
          Orçamento
        </a>
      </nav>

      <div class="pb-3 lg:hidden">
        <details class="group rounded-2xl border border-white/20 bg-white/5 p-2">
          <summary class="flex cursor-pointer list-none items-center justify-between rounded-xl px-3 py-2 text-sm font-semibold">
            Navegação
            <svg class="h-4 w-4 transition-transform group-open:rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
              <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd"></path>
            </svg>
          </summary>
          <div class="mt-2 grid gap-2 px-1 pb-1 text-sm font-medium">
            <a href="#recursos" class="rounded-lg border border-white/20 bg-white/5 px-3 py-2">Recursos</a>
            <a href="#planos" class="rounded-lg border border-white/20 bg-white/5 px-3 py-2">Planos e bônus</a>
            <a href="../simulador/guiado/" class="flex items-center justify-between rounded-lg border border-amber-300/50 bg-amber-400/10 px-3 py-2 font-semibold">Simulador de plano <span class="svd-novo">Novo</span></a>
            <a href="#por-dentro" class="rounded-lg border border-white/20 bg-white/5 px-3 py-2">Telas do sistema</a>
            <a href="#integracoes" class="rounded-lg border border-white/20 bg-white/5 px-3 py-2">Integrações</a>
            <a href="#preco" class="rounded-lg border border-white/20 bg-white/5 px-3 py-2">Preço</a>
            <a href="../cases/" class="rounded-lg border border-white/20 bg-white/5 px-3 py-2">Cases</a>
            <a href="../" class="rounded-lg border border-white/20 bg-white/5 px-3 py-2">Página inicial</a>
            <a href="#falar" class="rounded-lg border border-white/65 px-3 py-2 text-center font-semibold">Orçamento</a>
          </div>
        </details>
      </div>
    </div>
  </header>

  <main id="conteudo" class="mx-auto max-w-site px-4 sm:px-6">

    <section class="grid items-center gap-6 py-8 md:py-10 lg:grid-cols-2 lg:gap-10">
      <div class="space-y-5">
        <p class="inline-flex rounded-full border border-amber-300/50 bg-amber-400/15 px-3 py-1 text-xs font-bold uppercase tracking-[0.18em] text-amber-200">
          <?= promoAtiva() ? htmlspecialchars(PROMO_SELO, ENT_QUOTES, 'UTF-8') : '10 anos · Brasil, Paraguai e Bolívia' ?>
        </p>
        <h1 class="font-[var(--font-heading)] text-3xl font-bold leading-[1.15] sm:text-4xl lg:text-[42px]">
          Sistema MMN pronto<br />para operar
        </h1>
        <p class="max-w-[620px] text-base leading-relaxed text-white/90 sm:text-lg">
          Um sistema MMN — o sistema de marketing multinível, também chamado de software ou plataforma MMN —
          administra o que a planilha não dá conta: a rede de consultores, o cálculo automático das comissões,
          o escritório virtual de cada distribuidor, a loja e o financeiro. O Sistema Venda Direta faz isso há
          10 anos: a plataforma já existe, roda hoje e é configurada para o seu plano de negócio.
        </p>
        <div class="flex flex-wrap gap-3">
          <a href="<?= htmlspecialchars($demoHref, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="inline-flex items-center justify-center rounded-full bg-amber-400 px-5 py-2.5 text-sm font-bold uppercase tracking-wide text-brand hover:bg-amber-300">
            Entrar na demonstração
          </a>
          <a href="#falar" class="inline-flex items-center gap-2 rounded-full border border-white/70 px-5 py-2.5 text-sm font-semibold uppercase tracking-wide hover:bg-white/10">
            Falar com um especialista
          </a>
        </div>
        <p class="text-sm text-white/70">Loja, escritório do consultor e painel administrativo. Só nome e WhatsApp, e abre na hora.</p>
        <?= conversaIa('sistema-mmn-hero') ?>
      </div>
      <figure class="sis-hero">
        <span class="sis-desk"><span class="sis-pontos" aria-hidden="true"><i></i><i></i><i></i></span>
          <img src="../imagens/sistema/escritorio-rede-800.webp" srcset="../imagens/sistema/escritorio-rede-800.webp 800w, ../imagens/sistema/escritorio-rede.webp 1600w" sizes="(min-width: 1024px) 560px, 92vw"
            alt="Escritório do consultor no sistema MMN: rede em níveis, com quantas pessoas ativas e sem plano em cada nível" width="1600" height="1000" fetchpriority="high" decoding="async" /></span>
        <span class="sis-cel"><img src="../imagens/sistema/celular-escritorio.webp" alt="Escritório do consultor no celular: pontos do mês, título e saldo" width="480" height="861" decoding="async" /></span>
        <figcaption>Rede em níveis no computador e escritório do consultor no celular (tela real da demonstração).</figcaption>
      </figure>
    </section>

    <?php /* faixa da promocao vigente. Nao usa o promoStrip(): ele inclui o cadastro com
             a origem "blog-..." (feito pros posts) antes do zap-tracking desta pagina,
             e o clique saia no rastreio como "blog-sistema-mmn". Some quando a promocao acaba. */
    if (promoAtiva()):
        $dias = promoDiasRestantes();
        $prazo = $dias === 0 ? 'último dia' : ($dias === 1 ? 'último dia amanhã' : "faltam {$dias} dias"); ?>
      <aside class="flex flex-col gap-3 rounded-2xl border border-amber-300/40 bg-amber-400/10 p-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <p class="font-semibold text-amber-200"><?= htmlspecialchars(PROMO_NOME, ENT_QUOTES, 'UTF-8') ?>: instalação de R$ <?= number_format(PROMO_INSTALL_DE, 0, ',', '.') ?> por R$ <?= number_format(PROMO_INSTALL_AVISTA, 0, ',', '.') ?> à vista</p>
          <p class="mt-1 text-sm text-white/80">Condição válida até <?= promoPrazoCurto() ?> — <?= $prazo ?>.</p>
        </div>
        <a href="<?= htmlspecialchars(promoLink('sistema-mmn'), ENT_QUOTES, 'UTF-8') ?>" class="inline-flex flex-shrink-0 items-center justify-center rounded-full bg-amber-300 px-5 py-2.5 text-sm font-bold uppercase tracking-[0.12em] text-brand hover:bg-amber-200">Ver a promoção</a>
      </aside>
    <?php endif; ?>

    <?php
    /*
     * Cada item nomeia UMA situação concreta da operação, não uma categoria
     * de software. "Rede e genealogia" não diz nada para quem decide;
     * "o consultor vê a downline sem abrir chamado no suporte" diz.
     *
     * O padrão veio de medir o concorrente que mais aparece na busca: a
     * página de multinível da Eloss tem 3.483 palavras e 53 subtítulos, cada
     * um um caso de uso. A nossa tinha 1.030 palavras e 12. Não é o visual
     * deles que ranqueia — é a profundidade.
     */
    $icone = static function (string $k): string {
        $p = [
            'rede' => '<circle cx="12" cy="4.5" r="2"/><circle cx="5" cy="19" r="2"/><circle cx="12" cy="19" r="2"/><circle cx="19" cy="19" r="2"/><path d="M12 6.5V17M12 11.5H5V17M12 11.5h7V17"/>',
            'calc' => '<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M8 7h8M8 11h2M12 11h2M8 15h2M12 15h2M16 11v4"/>',
            'ajuste' => '<path d="M4 7h10M18 7h2M4 17h4M12 17h8"/><circle cx="16" cy="7" r="2"/><circle cx="10" cy="17" r="2"/>',
            'loja' => '<path d="M3 4h2.2l2.2 11h10.4l2.2-8H6.2"/><circle cx="9" cy="19.5" r="1.4"/><circle cx="17" cy="19.5" r="1.4"/>',
            'ciclo' => '<path d="M20 12a8 8 0 1 1-2.3-5.6"/><path d="M20 4v4h-4"/>',
            'dinheiro' => '<rect x="3" y="6" width="18" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6 9.5v5M18 9.5v5"/>',
            'assinatura' => '<rect x="3.5" y="5" width="17" height="15" rx="2"/><path d="M3.5 10h17M8 3v4M16 3v4"/><path d="m9 15 2 2 4-4"/>',
            'livro' => '<path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v15H6.5A2.5 2.5 0 0 0 4 20.5z"/><path d="M4 20.5A2.5 2.5 0 0 0 6.5 23H20v-5"/>',
            'ia' => '<path d="M12 3l1.9 4.9L19 10l-5.1 2.1L12 17l-1.9-4.9L5 10l5.1-2.1z"/><path d="M19 16l.8 1.9 1.9.8-1.9.8L19 21.4l-.8-1.9-1.9-.8 1.9-.8z"/>',
            'predio' => '<path d="M5 21V4h10v17M15 9h4v12M3 21h18"/><path d="M8 8h1.5M11 8h1.5M8 12h1.5M11 12h1.5M8 16h1.5M11 16h1.5"/>',
            'grafico' => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
            'globo' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18"/><path d="M12 3c2.5 2.6 3.8 5.6 3.8 9s-1.3 6.4-3.8 9c-2.5-2.6-3.8-5.6-3.8-9S9.5 5.6 12 3z"/>',
            'pessoa' => '<circle cx="12" cy="8" r="3.5"/><path d="M5 20c.5-3.8 3.2-6 7-6s6.5 2.2 7 6"/>',
            'binario' => '<circle cx="12" cy="5" r="2"/><circle cx="5.5" cy="18.5" r="2"/><circle cx="18.5" cy="18.5" r="2"/><path d="M11 6.8 6.5 16.6M13 6.8l4.5 9.8"/>',
            'degraus' => '<path d="M3 20h4.5v-4.5H12V11h4.5V6.5H21"/><path d="M3 20h18"/>',
            'estrela' => '<path d="m12 4 2.4 5 5.4.6-4 3.7 1.1 5.3L12 16l-4.9 2.6 1.1-5.3-4-3.7 5.4-.6z"/>',
            'link' => '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>',
            'presente' => '<path d="M4 10h16v10H4z"/><path d="M3 7h18v3H3z"/><path d="M12 7v13"/><path d="M12 7c-1.5-3-5-3.5-5-1.5S10 7 12 7zM12 7c1.5-3 5-3.5 5-1.5S14 7 12 7z"/>',
        ];
        return '<span class="mmn-ic"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' . ($p[$k] ?? $p['rede']) . '</svg></span>';
    };
    $recursos = [
        ['rede', 'Downline visível sem abrir chamado',
         'O consultor abre o escritório e vê a própria rede em tempo real: quem entrou, quem ativou, quem parou de comprar. '
         . 'Enquanto isso mora numa planilha do administrativo, cada dúvida vira uma mensagem para o suporte — e é isso que trava a duplicação.'],
        ['calc', 'Comissão calculada e paga sem planilha',
         'Fechamento automático de bônus de indicação, níveis, graduação e residual. O erro de cálculo em rede não custa só dinheiro: '
         . 'custa a confiança do distribuidor, que é o ativo que faz a rede crescer.'],
        ['ajuste', 'Plano configurado conforme as regras da sua empresa',
         'Unilevel, binário com troca de perna preferencial, comissão por cargo ou combinação dos três. A regra é configurada, '
         . 'não improvisada em código — mudar faixa de comissão não vira projeto de desenvolvimento.'],
        ['loja', 'Loja com rastreio de venda por consultor',
         'Cada consultor tem vitrine própria e link rastreado. A venda cai na conta de quem indicou, com margem visível no carrinho, '
         . 'sem cupom manual — que sempre acaba vazando para quem não deveria ter.'],
        ['ciclo', 'Recompra e ativação mensal no mesmo lugar',
         'O distribuidor renova o pedido, acompanha a ativação e vê o que falta para bater a meta sem sair do escritório. '
         . 'Recompra é o que separa rede que fatura de rede que só cadastra gente.'],
        ['dinheiro', 'Financeiro que fecha o ciclo',
         'Extrato por consultor, solicitação de saque, aprovação de pedido com saldo e pagamento usando bônus acumulado. '
         . 'O dinheiro entra, circula e sai dentro do sistema.'],
        ['assinatura', 'Serviço recorrente, não só produto físico',
         'Operação de assinatura tem comissão residual mês a mês enquanto o cliente mantém o contrato, portal do assinante e '
         . 'visão de cancelamento. É um modelo diferente do de produto, e a plataforma trata os dois.'],
        ['livro', 'Capacitação dentro da plataforma',
         'Materiais de divulgação atualizados e treinamento por módulos no próprio escritório. Rede que não é treinada não duplica, '
         . 'e material espalhado em grupo de WhatsApp envelhece sem ninguém perceber.'],
        ['ia', 'Suporte 24h com IA',
         'Um agente de IA (Claude) fica ligado no servidor do seu sistema, com permissões de suporte, e a sua equipe conversa '
         . 'com ele a qualquer hora — inclusive no fechamento de comissão do fim de semana. Ele trabalha sobre o seu sistema de verdade, não sobre um manual genérico.'],
        ['predio', 'Centro de distribuição com venda no balcão',
         'Ponto de entrega com caixa do balcão, estoque do próprio centro e pedidos de reposição. O CD vende, entrega e presta '
         . 'conta no painel dele, e a venda continua contando para a rede de quem indicou.'],
        ['grafico', 'Relatórios que respondem perguntas',
         'Mais de 30 relatórios organizados pela pergunta que respondem: quem ativou no mês, o que ficou represado, quanto cada nível '
         . 'pagou. Busca por CPF, rastreio ou comissão, sem pedir extração para o suporte.'],
        ['globo', 'Multi-idioma, multimoeda e documento por país',
         'PT, EN e ES, moeda local sem casas decimais quando o país exige, e CPF/CNPJ, C.I./RUC ou SSN/EIN conforme a operação. '
         . 'Rodando hoje no Brasil, no Paraguai e na Bolívia — não é promessa de roadmap.'],
    ];
    ?>
    <section id="recursos" class="scroll-mt-28 py-10">
      <h2 class="font-[var(--font-heading)] text-[28px] font-semibold leading-tight sm:text-[36px]">O que o sistema MMN já traz pronto</h2>
      <div class="mt-2 h-1 w-[72px] rounded-full bg-amber-300"></div>
      <p class="mt-4 max-w-3xl text-base leading-relaxed text-white/90">
        Rede, comissões, escritório do consultor, loja e financeiro no mesmo sistema. Cada item abaixo é uma situação
        da operação que o sistema resolve sem planilha nem chamado no suporte.
      </p>
      <div class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        <?php foreach ($recursos as [$ic, $titulo, $texto]): ?>
          <article class="rounded-2xl border border-white/20 bg-white/5 p-5">
            <div class="flex items-center gap-3">
              <?= $icone($ic) ?>
              <h3 class="font-semibold leading-snug text-amber-200"><?= htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') ?></h3>
            </div>
            <p class="mt-3 text-sm leading-relaxed text-white/85"><?= htmlspecialchars($texto, ENT_QUOTES, 'UTF-8') ?></p>
          </article>
        <?php endforeach; ?>
      </div>
    </section>

    <?php
    /*
     * PLANOS E BONUS (10/12/2026). O que separa esta pagina da home: a home fala do
     * sistema inteiro; aqui e o plano de compensacao, que e o que quem busca
     * "sistema mmn" quer saber se o sistema calcula. Os bonus sao os do Plano SVD
     * (o plano principal do sistema, o mesmo do simulador) mais binario e cargo.
     */
    $bonus = [
        ['presente', 'Bônus de início', 'Quem indica ganha na entrada do novo consultor (kit ou pedido mínimo), em um ou mais níveis acima dele.'],
        ['rede', 'Unilevel por níveis', 'Um % de cada recompra para cada nível acima de quem comprou, com compressão: o nível de quem não ativou sobe para o próximo ativo.'],
        ['binario', 'Binário', 'Pontos na perna menor, com perna preferencial e teto por consultor. O sistema faz a conta das duas pernas a cada pedido.'],
        ['degraus', 'Carreira e títulos', 'Título pela meta de pontos do mês, com limite por linha. Quem tem título maior ganha a diferença sobre quem está abaixo.'],
        ['estrela', 'Liderança e fundo de conquistas', 'Gerações de líderes e um fundo dividido entre os títulos mais altos, pagos só a quem chegou lá.'],
        ['pessoa', 'Comissão por cargo', 'Percentual pelo cargo do consultor, editável no administrativo — como na operação do Paraguai, em guarani.'],
        ['link', 'Venda pelo link do consultor', 'Comissão na venda para o cliente final, que compra na loja do consultor; a venda conta na rede de quem indicou.'],
        ['ciclo', 'Ativação mensal', 'A compra mínima do mês libera os bônus: uma compra menor libera os primeiros níveis, a maior libera a tabela toda.'],
    ];
    ?>
    <section id="planos" class="scroll-mt-28 border-t border-white/15 py-10">
      <h2 class="font-[var(--font-heading)] text-[28px] font-semibold leading-tight sm:text-[36px]">Planos de compensação que o sistema MMN calcula</h2>
      <div class="mt-2 h-1 w-[72px] rounded-full bg-amber-300"></div>
      <p class="mt-4 max-w-3xl text-base leading-relaxed text-white/90">
        O plano de marketing é configurado no painel, não no código: percentuais, níveis, metas e condições de
        graduação mudam sem projeto de desenvolvimento. Estes são os bônus que o sistema já fecha sozinho todo mês:
      </p>
      <div class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <?php foreach ($bonus as [$ic, $titulo, $texto]): ?>
          <article class="rounded-2xl border border-white/20 bg-white/5 p-5">
            <?= $icone($ic) ?>
            <h3 class="mt-3 font-semibold leading-snug"><?= htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') ?></h3>
            <p class="mt-2 text-sm leading-relaxed text-white/85"><?= htmlspecialchars($texto, ENT_QUOTES, 'UTF-8') ?></p>
          </article>
        <?php endforeach; ?>
      </div>

      <?php /* simulador guiado: mesmo cartao da home, com o que mudou em 10/12 (niveis,
               planos prontos, "Como chegar no lucro"). O link passa pelo cadastro. */ ?>
      <div id="simulador-plano" class="mt-8 scroll-mt-28 rounded-[30px] border border-amber-300/50 bg-white/[0.06] p-6 sm:p-8">
        <div class="grid items-center gap-8 lg:grid-cols-[1fr_380px]">
          <div>
            <p class="inline-flex items-center gap-2 rounded-full border border-amber-300/50 bg-amber-400/15 px-3 py-1 text-xs font-bold uppercase tracking-[0.18em] text-amber-200">
              <span class="svd-novo">Novo</span> Simulador de plano
            </p>
            <h3 class="mt-4 font-[var(--font-heading)] text-[26px] font-semibold leading-tight sm:text-[30px]">O seu plano de comissões fecha a conta?</h3>
            <p class="mt-4 max-w-3xl text-base leading-relaxed text-white/90">
              Antes de configurar o sistema, teste o plano. Em 9 perguntas você escolhe quantos níveis paga e quanto vai
              para cada um, informa a entrada, a compra mínima, o custo fixo e o imposto — e vê, mês a mês, quanto a rede
              recebe, quanto sobra para a empresa e em que mês o caixa sai do vermelho.
            </p>
            <ul class="mt-6 grid gap-3 text-sm text-white/90 sm:grid-cols-2">
              <li class="flex items-start gap-2 rounded-2xl border border-white/20 bg-white/5 px-4 py-3"><svg class="mt-0.5 h-4 w-4 shrink-0 text-amber-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg><span>Níveis e % de cada um, com o total na hora</span></li>
              <li class="flex items-start gap-2 rounded-2xl border border-white/20 bg-white/5 px-4 py-3"><svg class="mt-0.5 h-4 w-4 shrink-0 text-amber-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg><span>Planos prontos que fecham a conta</span></li>
              <li class="flex items-start gap-2 rounded-2xl border border-white/20 bg-white/5 px-4 py-3"><svg class="mt-0.5 h-4 w-4 shrink-0 text-amber-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg><span>Deu prejuízo? Ele mostra o que mudar</span></li>
              <li class="flex items-start gap-2 rounded-2xl border border-white/20 bg-white/5 px-4 py-3"><svg class="mt-0.5 h-4 w-4 shrink-0 text-amber-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg><span>Versões do plano lado a lado</span></li>
            </ul>
            <div class="mt-6 flex flex-wrap items-center gap-3">
              <a href="../simulador/guiado/" class="inline-flex items-center justify-center rounded-full bg-amber-400 px-5 py-2.5 text-sm font-bold uppercase tracking-wide text-brand hover:bg-amber-300">
                Simular meu plano
              </a>
              <span class="text-sm text-white/70">Grátis. Só nome e WhatsApp, e abre na hora.</span>
            </div>
          </div>
          <figure class="mx-auto w-full max-w-[380px]">
            <div class="overflow-hidden rounded-2xl ring-1 ring-white/15">
              <img decoding="async" src="../imagens/simulador-guiado-resultado.webp?v=20261210" alt="Resultado do simulador de plano: o plano se paga e o gráfico do caixa mês a mês" class="block h-auto w-full" width="800" height="998" loading="lazy" />
            </div>
            <figcaption class="mt-2 text-center text-xs text-white/70">Exemplo de resultado, com uma empresa fictícia.</figcaption>
          </figure>
        </div>
      </div>
    </section>

    <?php require_once __DIR__ . '/../inc/telas-sistema.php';
    echo telasSistema(['escritorio-rede', 'escritorio-graduacao', 'escritorio-bonus', 'escritorio-links', 'admin-plano', 'admin-relatorios'], '../', [
        'ancora' => 'por-dentro',
        'titulo' => 'O sistema MMN por dentro',
        'sub' => 'Rede em níveis, carreira com meta por linha, bônus por tipo, links do consultor e o plano de compensação configurado no painel. Toque para ampliar.',
    ]); ?>

    <section class="border-t border-white/15 py-10">
      <h2 class="font-[var(--font-heading)] text-[28px] font-semibold leading-tight sm:text-[36px]">IA no dia a dia da rede</h2>
      <div class="mt-2 h-1 w-[72px] rounded-full bg-amber-300"></div>
      <div class="mt-6 grid gap-4 md:grid-cols-2">
        <article class="rounded-[24px] border border-white/25 bg-white/[0.06] p-6">
          <?= $icone('pessoa') ?>
          <h3 class="mt-3 font-[var(--font-heading)] text-xl font-semibold">Assistente no escritório do consultor</h3>
          <p class="mt-2 text-sm leading-relaxed text-white/85">
            O consultor pergunta em linguagem simples sobre os próprios pedidos, pontos, rede e regras do plano — o
            <strong>Medinho</strong> é um exemplo em operação. Ele só vê o que a conta e as permissões daquele usuário permitem.
          </p>
        </article>
        <article class="rounded-[24px] border border-amber-300/40 bg-white/[0.06] p-6">
          <?= $icone('ia') ?>
          <h3 class="mt-3 font-[var(--font-heading)] text-xl font-semibold">Suporte 24h com IA</h3>
          <p class="mt-2 text-sm leading-relaxed text-white/85">
            Um agente de IA (Claude) ligado no servidor do seu sistema, com permissões de suporte, atende a sua equipe a
            qualquer hora — inclusive no fechamento de comissão do domingo. A nossa equipe continua no WhatsApp e no telefone.
          </p>
        </article>
      </div>
      <a href="../inteligencia-artificial/" class="mt-5 inline-flex text-sm font-semibold text-amber-200 underline decoration-amber-300/50 underline-offset-4 hover:text-white">Como a IA entra no multinível</a>
    </section>

    <section id="cases" class="scroll-mt-28 border-t border-white/15 py-10">
      <h2 class="font-[var(--font-heading)] text-[28px] font-semibold leading-tight sm:text-[36px]">Sistemas MMN rodando hoje</h2>
      <div class="mt-2 h-1 w-[72px] rounded-full bg-amber-300"></div>
      <p class="mt-4 text-base text-white/85">Cada uma dessas operações usa a plataforma. As lojas estão no ar — abra e confira.</p>
      <?= promoVitrine('../') ?>
      <a href="../cases/" class="mt-6 inline-flex rounded-full border border-white/40 px-5 py-2.5 text-sm font-semibold uppercase tracking-wide hover:bg-white/10">
        Ver todos os cases
      </a>
    </section>

    <?php
    /*
     * INTEGRACOES COM NOME PROPRIO.
     *
     * Na comparacao de 20/09/2026, o Maxnivel era o unico concorrente que nomeava
     * adquirente e ERP — Bling, Cielo, GetNet, PagSeguro, NF-e. Os outros diziam
     * "integra com tudo", que nao prova nada. Nos temos as integracoes e nao
     * listavamos: a pagina citava 6 marcas soltas no meio do texto.
     *
     * Nomear e o que transforma promessa em verificavel. Quem ja usa Bling quer
     * ler "Bling", nao "integracao com seu ERP". #integracoes e destino de sitelink.
     */
    $integracoes = [
        ['dinheiro', 'Pagamento', 'Pix, boleto e cartão via Efí (Gerencianet), Mercado Pago e PayPal. Pagamento com saldo de bônus é nativo.'],
        ['livro', 'Nota fiscal', 'NF-e e DANFE emitidos dentro do sistema, com NFS-e para operação de serviço — e integração com os campos novos de IBS e CBS da reforma tributária.'],
        ['predio', 'ERP', 'Sincronização de produtos, clientes e vendas — há cliente rodando com TOTVS. Outros ERPs entram por API.'],
        ['loja', 'Logística', 'Cálculo de frete e rastreio pelos Correios, com centro de distribuição integrado ao estoque.'],
        ['pessoa', 'WhatsApp', 'Contato do consultor e do cliente pelo canal que eles já usam, com rastreio de origem do lead.'],
        ['grafico', 'Google', 'GA4 e Ads com medição de conversão ponta a ponta — inclusive venda fechada fora do site.'],
        ['link', 'API própria', 'Endpoints REST para o que for específico da operação, sem depender da nossa fila de desenvolvimento.'],
        ['globo', 'Multimoeda', 'Guarani, boliviano e real, com documento fiscal por país (CPF/CNPJ, C.I./RUC).'],
    ];
    ?>
    <section id="integracoes" class="scroll-mt-28 border-t border-white/15 py-10">
      <h2 class="font-[var(--font-heading)] text-[28px] font-semibold leading-tight sm:text-[36px]">Com o que o sistema conversa</h2>
      <div class="mt-2 h-1 w-[72px] rounded-full bg-amber-300"></div>
      <p class="mt-4 max-w-3xl text-base leading-relaxed text-white/85">
        Operação de rede não vive sozinha: precisa receber pagamento, emitir nota e conversar com o
        ERP que já existe. O que está em produção hoje, em cliente real:
      </p>
      <div class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <?php foreach ($integracoes as [$ic, $titulo, $texto]): ?>
          <article class="rounded-2xl border border-white/20 bg-white/5 p-5">
            <div class="flex items-center gap-3">
              <?= $icone($ic) ?>
              <h3 class="font-semibold text-amber-200"><?= htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') ?></h3>
            </div>
            <p class="mt-3 text-sm leading-relaxed text-white/85"><?= htmlspecialchars($texto, ENT_QUOTES, 'UTF-8') ?></p>
          </article>
        <?php endforeach; ?>
      </div>
    </section>

    <section id="preco" class="scroll-mt-28 border-t border-white/15 py-10">
      <h2 class="font-[var(--font-heading)] text-[28px] font-semibold leading-tight sm:text-[36px]">Quanto custa um sistema MMN</h2>
      <div class="mt-2 h-1 w-[72px] rounded-full bg-amber-300"></div>
      <div class="mt-6 grid gap-4 sm:grid-cols-2">
        <div class="rounded-2xl border border-amber-300/40 bg-white/[0.07] p-5">
          <p class="text-xs font-semibold uppercase tracking-[0.16em] text-white/60">Instalação</p>
          <p class="mt-1 font-[var(--font-heading)] text-3xl font-bold text-amber-300">a partir de <?= promoPrecoInstalacao() ?></p>
          <p class="mt-2 text-sm leading-relaxed text-white/85">
            Inclui a parametrização do seu plano de negócio, carga de catálogo, identidade da marca e
            o domínio no ar com certificado.
          </p>
        </div>
        <div class="rounded-2xl border border-white/20 bg-white/5 p-5">
          <p class="text-xs font-semibold uppercase tracking-[0.16em] text-white/60">Mensalidade</p>
          <p class="mt-1 font-[var(--font-heading)] text-3xl font-bold">a partir de R$ 500</p>
          <p class="mt-2 text-sm leading-relaxed text-white/85">
            Escala conforme o faturamento da operação — quem fatura mais paga mais, quem está começando
            paga a faixa inicial. A tabela completa está na <a href="../sistema-venda-direta/" class="font-semibold text-amber-200 underline decoration-amber-300/50 underline-offset-4 hover:text-white">página da oferta</a>.
          </p>
        </div>
      </div>
      <p class="mt-4 text-sm text-white/80">
        Quer conferir se o seu plano de comissões fecha a conta antes de contratar?
        <a href="../simulador/guiado/" class="font-semibold text-amber-300 underline decoration-amber-300/40 underline-offset-4 hover:text-white">Use o simulador de plano</a> —
        é gratuito e abre depois de um cadastro rápido (nome e WhatsApp).
      </p>
    </section>

    <section class="border-t border-white/15 py-10">
      <h2 class="font-[var(--font-heading)] text-[28px] font-semibold leading-tight sm:text-[36px]">Perguntas frequentes sobre sistema MMN</h2>
      <div class="mt-2 h-1 w-[72px] rounded-full bg-amber-300"></div>
      <div class="mmn-faq mt-6 grid gap-3">
        <?php foreach ($faq as $k => [$pergunta, $resposta]): ?>
          <details<?= $k === 0 ? ' open' : '' ?>>
            <summary><?= htmlspecialchars($pergunta, ENT_QUOTES, 'UTF-8') ?></summary>
            <p><?= htmlspecialchars($resposta, ENT_QUOTES, 'UTF-8') ?></p>
          </details>
        <?php endforeach; ?>
      </div>
    </section>

    <section id="demonstracao" class="scroll-mt-28 border-t border-white/15 py-10">
      <div class="rounded-[24px] border border-amber-300/40 bg-amber-400/10 p-6 sm:p-8">
        <h2 class="font-[var(--font-heading)] text-2xl font-bold">Veja o sistema MMN funcionando agora</h2>
        <p class="mt-3 max-w-3xl text-base leading-relaxed text-white/90">
          Loja, escritório do consultor e painel administrativo, com dados de uma operação real de 12
          meses. Sem agendamento: deixe nome e WhatsApp e entre na hora — as credenciais estão publicadas na própria página.
        </p>
        <div class="mt-5 flex flex-wrap gap-3">
          <a href="<?= htmlspecialchars($demoHref, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener"
             class="inline-flex items-center justify-center rounded-full bg-amber-400 px-6 py-3.5 text-sm font-bold uppercase tracking-wide text-brand hover:bg-amber-300">
            Entrar na demonstração
          </a>
          <a href="../simulador/guiado/" class="inline-flex items-center justify-center rounded-full border border-white/50 px-6 py-3.5 text-sm font-bold uppercase tracking-wide hover:bg-white/10">
            Simular meu plano
          </a>
        </div>
      </div>
    </section>

    <?php
    /*
     * FECHAMENTO — o que faltava pra esta ser uma landing page, e nao so uma
     * pagina de produto. Ate 14/09 esta pagina recebia o grupo Sistema MMN com
     * ZERO formulario. Conteudo primeiro, oferta no fim — que e o que uma boa LP
     * de produto faz. origem="lp-sistema-mmn" separa o lead no painel.
     */
    ?>
    <section id="falar" class="scroll-mt-28 border-t border-white/15 py-10">
      <div class="grid gap-8 lg:grid-cols-[1fr_420px]">
        <div>
          <h2 class="font-[var(--font-heading)] text-[28px] font-semibold leading-tight sm:text-[36px]">
            Quer o sistema MMN rodando com a sua marca?
          </h2>
          <p class="mt-3 max-w-2xl text-base leading-relaxed text-white/90">
            Configuramos o seu plano — unilevel, binário, comissão por cargo ou a combinação — com escritório do
            consultor, loja e financeiro integrados. Implantação assistida, sem você montar time de TI.
          </p>
          <?php if (promoAtiva()): ?>
            <p class="mt-4 inline-flex rounded-full border border-amber-300/50 bg-amber-400/15 px-4 py-2 text-sm font-semibold text-amber-200">
              Instalação por R$ <?= number_format(PROMO_INSTALL_AVISTA, 0, ',', '.') ?> à vista até <?= promoPrazoCurto() ?>
            </p>
          <?php endif; ?>
          <div>
            <a href="<?= htmlspecialchars($whatsappHref, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" data-cta="formulario"
               class="mt-5 inline-flex w-full items-center justify-center rounded-full bg-[#25D366] px-5 py-3.5 text-sm font-bold uppercase tracking-wide text-white sm:w-auto sm:px-8">
              Prefiro falar no WhatsApp
            </a>
          </div>
          <p class="mt-3 text-sm text-white/70">Telefone: <a href="tel:+5511994566726" class="font-semibold hover:underline">11 99456-6726</a></p>
        </div>

        <div class="rounded-[24px] border border-white/20 bg-brand-dark/40 p-5 sm:p-6">
          <form id="contact-lead-form" action="../enviar-contato.php" method="post" class="space-y-4">
            <input type="hidden" name="redirect" value="/sistema-mmn/" />
            <input type="hidden" name="origem" value="lp-sistema-mmn" />
            <input type="hidden" name="servico" value="Sistema MMN — implantacao" />
            <input type="hidden" name="mensagem" value="Lead da pagina de sistema MMN" />
            <!-- honeypot: bot preenche, gente nao ve. Mesmo campo do enviar-contato.php -->
            <input type="text" name="website" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true" />

            <div>
              <label for="mmn-nome" class="mb-2 block text-sm font-medium text-white/90">Nome</label>
              <input id="mmn-nome" name="nome" type="text" required autocomplete="name" placeholder="Seu nome"
                     class="w-full rounded-2xl border border-white/20 bg-white/10 px-4 py-3 text-sm text-white placeholder:text-white/45 focus:border-white/60 focus:outline-none focus:ring-2 focus:ring-white/20" />
            </div>
            <div>
              <label for="mmn-whatsapp" class="mb-2 block text-sm font-medium text-white/90">WhatsApp</label>
              <input id="mmn-whatsapp" name="whatsapp" type="tel" required autocomplete="tel" inputmode="tel" placeholder="(11) 99999-9999"
                     class="w-full rounded-2xl border border-white/20 bg-white/10 px-4 py-3 text-sm text-white placeholder:text-white/45 focus:border-white/60 focus:outline-none focus:ring-2 focus:ring-white/20" />
            </div>
            <button type="submit"
                    class="inline-flex w-full items-center justify-center rounded-full bg-amber-400 px-5 py-3.5 text-sm font-bold uppercase tracking-wide text-brand transition hover:-translate-y-0.5 hover:bg-amber-300">
              Quero uma proposta
            </button>
            <p class="text-center text-xs text-white/60">Sem compromisso. Respondemos em horário comercial.</p>
            <p style="margin-top:10px;font-size:12px;line-height:1.5;color:rgba(255,255,255,.75)">Usamos seus dados para retornar o contato. Veja a <a href="/privacidade/" style="color:inherit;text-decoration:underline">Política de Privacidade</a>.</p>
          </form>
        </div>
      </div>
    </section>

    <?php /* leitura de quem ainda esta escolhendo: posts de MMN (fortalece o assunto da pagina) */
    $posts = [
        ['2026/12/02/escolher-fornecedor-sistema-marketing-multinivel/', 'Como escolher o fornecedor de sistema de marketing multinível'],
        ['2026/12/08/sistema-mmn-gratis-vem-graca-custa-depois/', 'Sistema de MMN grátis: o que vem de graça e o que custa depois'],
        ['2026/10/15/comissao-cargo-plano-pontos-venda-direta/', 'Comissão por cargo ou plano de pontos em venda direta?'],
        ['2026/06/15/construindo-plano-carreira-marketing-multinivel/', 'Construindo um plano de carreira em marketing multinível'],
    ];
    ?>
    <section class="border-t border-white/15 py-10">
      <div class="flex items-end justify-between gap-4">
        <div>
          <h2 class="font-[var(--font-heading)] text-2xl font-semibold">Para ir mais fundo</h2>
          <div class="mt-2 h-1 w-[72px] rounded-full bg-amber-300"></div>
        </div>
        <a href="../blog/" class="text-sm font-semibold text-white/85 hover:text-white">Ver o blog</a>
      </div>
      <div class="mt-6 grid gap-3 sm:grid-cols-2">
        <?php foreach ($posts as [$url, $titulo]): ?>
          <a href="../<?= htmlspecialchars($url, ENT_QUOTES, 'UTF-8') ?>" class="flex items-center justify-between gap-4 rounded-2xl border border-white/20 bg-white/5 px-5 py-4 font-semibold leading-snug hover:border-amber-300/50 hover:bg-white/10">
            <span><?= htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') ?></span>
            <svg class="h-5 w-5 shrink-0 text-amber-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
          </a>
        <?php endforeach; ?>
      </div>
    </section>
  </main>

  <?php /* 10/12/2026: o mesmo rodape da home (era uma linha com 5 links) */ ?>
  <footer class="mt-10 border-t border-white/15 bg-brand-dark/40">
    <div class="mx-auto max-w-site px-4 py-10 sm:px-6">
      <div class="grid gap-8 md:grid-cols-3">
        <div class="space-y-3">
          <img decoding="async" src="../imagens/Logo-Branco-1.webp" alt="Sistema Venda Direta" class="h-auto w-[180px]" width="1000" height="300" loading="lazy" />
          <p class="max-w-sm text-sm leading-relaxed text-white/85">
            A Sistema Venda Direta desenvolve soluções para operação comercial, vendas diretas e evolução tecnológica com IA aplicada ao negócio.
          </p>
          <p class="text-sm text-white/90">Telefone: <a href="tel:+5511994566726" class="font-semibold hover:underline">11 99456-6726</a></p>
          <p class="text-sm text-white/90">Email: <a href="mailto:contato@sistemavendadireta.com.br" class="font-semibold hover:underline">contato@sistemavendadireta.com.br</a></p>
          <p class="text-sm text-white/90">CNPJ: <span class="font-semibold">23.775.966/0001-04</span> · Sede: Barueri/SP</p>
          <address class="text-sm not-italic leading-relaxed text-white/90">
            <span class="text-white/70">Atendimento:</span>
            Rua Oscar Gomes Cardim, 161 — Vila Cordeiro<br />
            São Paulo/SP, CEP 04580-040
          </address>
        </div>

        <div class="space-y-3">
          <h4 class="font-[var(--font-heading)] text-lg font-semibold">Institucional</h4>
          <nav class="grid gap-2 text-sm text-white/90" aria-label="Menu institucional">
            <a href="../" class="hover:underline">Sistema Venda Direta</a>
            <a href="../simulador/guiado/" class="hover:underline">Simulador de plano</a>
            <a href="../cases/" class="hover:underline">Cases de clientes</a>
            <a href="../inteligencia-artificial/" class="hover:underline">Multinível com IA</a>
            <a href="../wordpress/" class="hover:underline">WordPress</a>
            <a href="../blog/" class="hover:underline">Blog</a>
          </nav>
        </div>

        <div class="space-y-4">
          <h4 class="font-[var(--font-heading)] text-lg font-semibold">Desenvolvendo sistemas desde 2002</h4>
          <a href="../sistema-venda-direta/" class="inline-flex rounded-full bg-amber-400 px-5 py-2.5 text-sm font-bold uppercase tracking-wide text-brand hover:bg-amber-300">
            <?= htmlspecialchars(promoRotulo('Planos e instalação'), ENT_QUOTES, 'UTF-8') ?>
          </a>
          <div class="flex items-center gap-3">
            <a href="https://facebook.com/sistemavendadireta" target="_blank" rel="noopener noreferrer" aria-label="Facebook" class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-[#3b5998] text-sm font-bold">f</a>
            <a href="https://www.youtube.com/@andregomes8954" target="_blank" rel="noopener noreferrer" aria-label="YouTube" class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-[#cd201f] text-sm font-bold">▶</a>
          </div>
        </div>
      </div>
    </div>
    <div class="mx-auto max-w-site px-4 pb-6 sm:px-6" style="font-size:12px;color:rgba(255,255,255,.75)"><a href="/privacidade/" style="color:inherit;text-decoration:underline">Política de Privacidade</a></div>
  </footer>

  <a href="<?= htmlspecialchars($whatsappHref, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" aria-label="Falar no WhatsApp" data-cta="flutuante" class="svd-zap-flutua"><svg viewBox="0 0 24 24" width="30" height="30" aria-hidden="true" focusable="false" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413z"/></svg></a>

  <?php /* 10/12/2026: rastreio comum do site (zap, formulario com gclid/UTM e o
           cadastro do inc/zap-gate.php), no lugar dos dois scripts copiados que
           a pagina tinha — o do zap nem rodava, o zap-gate para o clique antes. */
  $zapOrigem = 'pagina-sistema-mmn'; include __DIR__ . '/../inc/zap-tracking.php'; ?>
</body>
</html>
