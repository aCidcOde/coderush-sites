<?php
declare(strict_types=1);

/*
[Modulo Landing de Oferta SVD — trafego pago]
@Author: André Gomes ( @acidcode )
@since 2026-08-02
Landing do grupo Venda Direta: demonstracao (aberta e guiada), instalacao promocional e assistente de IA no escritorio.
Nao e linkada pelo index (trafego pago). noindex por ser pagina de campanha com prazo.

Parametros da campanha ficam no bloco de configuracao abaixo — alterar so aqui.
*/

require_once __DIR__ . '/../inc/promo.php';   // vagas fechadas + links das lojas

$mailStatus = $_GET['mail'] ?? '';
$mailStatus = in_array($mailStatus, ['ok', 'erro'], true) ? $mailStatus : '';

// ----------------------------------------------------------------------------
// Configuracao da campanha
// ----------------------------------------------------------------------------
$promoInstallFrom = 5000;          // valor cheio da instalacao (R$)
$promoInstallTo = 3500;            // valor promocional em 2x (R$)
$promoInstallCash = 3000;          // valor promocional a vista (R$)
// Vinha cravado em cada uma das 5 LPs. Estender o prazo virava seis edicoes,
// e bastava esquecer uma pra pagina vender oferta vencida — foi assim que o
// "ate 31/08" sobreviveu 12 dias. Agora le da constante.
$promoDeadline = PROMO_DEADLINE;
// Contador de vagas vem do calendario em inc/promo.php: a promocao seguinte
// nao herda as vagas fechadas na anterior (ver la por que).
[$promoSlots, $promoSlotsFilled] = promoVagas() ?? [0, 0];
$promoSlotsLeft = max(0, $promoSlots - $promoSlotsFilled);
$whatsappPhone = '5511994566726';
$whatsappMessage = 'Ola! vim ' . promoOrigemZap() . ' do Sistema Venda Direta. Quero ver o sistema rodando com o meu plano.';

$monthlyTiers = [
    ['revenue' => 'até R$ 50 mil', 'price' => 'R$ 500'],
    ['revenue' => 'até R$ 100 mil', 'price' => 'R$ 1.000'],
    ['revenue' => 'até R$ 200 mil', 'price' => 'R$ 1.500'],
    ['revenue' => 'até R$ 350 mil', 'price' => 'R$ 3.000'],
    ['revenue' => 'até R$ 500 mil', 'price' => 'R$ 4.500'],
    ['revenue' => 'até R$ 750 mil', 'price' => 'R$ 7.000'],
    ['revenue' => 'até R$ 1 milhão', 'price' => 'R$ 9.000'],
];

/*
 * O FAQ vive aqui, e nao na section que o desenha, porque o head precisa dele
 * antes do body pra emitir o FAQPage. Ate 05/10/2026 o array nascia no meio da
 * pagina e, por isso, as 7 perguntas existiam SO como HTML: o Google lia o texto
 * mas nao tinha dado estruturado nenhum nesta pagina. Eloss e Aliadus, os dois
 * concorrentes que mais aparecem na busca, publicam FAQPage e Offer — a gente
 * tinha a resposta escrita e nao estava marcando.
 */
$faq = [
    ['Já tenho um sistema. Dá para migrar os dados?', 'Sim, desde que tenhamos acesso a eles de forma organizada. A migração entra no escopo da parametrização.'],
    ['Posso usar minha marca e meu domínio?', 'Sim. O sistema roda com a identidade da sua empresa e no seu domínio — é um dos diferenciais da plataforma.'],
    ['Meu plano de negócio é diferente. Serve?', 'A instalação contempla a parametrização do seu plano. Binário, unilevel, comissão por cargo ou modelo próprio: a regra é configurada, não improvisada.'],
    ['O que não está incluso?', 'Integrações de ERP e gateway de pagamento são orçadas separadamente, porque dependem do provedor que você já usa.'],
    ['Existe outro custo além da mensalidade?', 'Não. Novas funcionalidades pedidas depois são acordadas antes de qualquer cobrança.'],
    ['Onde o sistema fica hospedado?', 'Em infraestrutura dedicada Linux, atrás de proteção Cloudflare, com certificado SSL automático e backups replicados. Sua operação não divide servidor com terceiros.'],
    // "aplicativo de venda direta" e palavra comprada no grupo Venda Direta e a pagina
    // nao tinha a palavra (26/11/2026). Resposta fiel: o escritorio e web responsivo
    // (conferido na demo em 390 px); app de loja e projeto a parte — o Wellby e nosso.
    ['Tem aplicativo para o consultor?', 'O escritório do consultor abre no navegador do celular, já ajustado para a tela: ganhos, saldo, rede e plano sem instalar nada. Quando a operação pede aplicativo nas lojas (App Store e Google Play), ele entra como projeto à parte — desenvolvemos o Wellby, aplicativo próprio para iPhone e Apple Watch.'],
    ['Como funciona o suporte?', 'Direto por WhatsApp e telefone, com a mesma equipe que fez a implantação — e 24 horas por dia com um agente de IA ligado no servidor do seu sistema, com permissões de suporte.'],
];

$tz = new DateTimeZone('America/Sao_Paulo');
$deadline = new DateTimeImmutable($promoDeadline . ' 23:59:59', $tz);
$today = new DateTimeImmutable('now', $tz);
$daysLeft = promoDiasRestantes();   // conta por dia de calendario (ver inc/promo.php)
$promoActive = $daysLeft >= 0;
$deadlineLabel = $deadline->format('d/m/Y');

$moneyFrom = 'R$ ' . number_format($promoInstallFrom, 0, ',', '.');
$moneyTo = 'R$ ' . number_format($promoInstallTo, 0, ',', '.');
$moneyCash = 'R$ ' . number_format($promoInstallCash, 0, ',', '.');
$discountCashPct = (int) round((1 - $promoInstallCash / $promoInstallFrom) * 100);

$whatsappHref = 'https://wa.me/' . $whatsappPhone . '?text=' . rawurlencode($whatsappMessage);

$seoBase = 'https://sistemavendadireta.com.br';
$seoUrl = $seoBase . '/sistema-venda-direta/';
// SEO/Ads: o titulo precisa nomear o PRODUTO que a pessoa buscou, nao so a oferta.
// Setembro/2026: o Indice de Qualidade marcou a pagina "abaixo da media" porque
// "multinivel" nao aparecia — na epoca ela recebia as palavras de MMN.
// 26/11/2026: desde a Fim de Ano o grupo MMN cai na /sistema-mmn/ e este grupo so
// compra "sistema/software/aplicativo de venda direta" — e a pagina continuava
// "abaixo" com o titulo abrindo em "Sistema de Marketing Multinivel" (71 chars,
// cortado na busca). O titulo volta a abrir pelo que este grupo compra; MMN fica
// na sigla, e "multinivel" segue no texto.
$seoTitle = 'Sistema de Venda Direta e MMN | ' . promoRotulo('Instalação e Planos');
$seoDescription = 'Sistema de venda direta com escritório do consultor no celular, loja, pedidos, '
    . 'comissão e rede binária ou unilevel (MMN). A partir de ' . promoPrecoInstalacao() . '.';
?>
<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title><?= htmlspecialchars($seoTitle, ENT_QUOTES, 'UTF-8') ?></title>
  <link rel="canonical" href="<?= htmlspecialchars($seoUrl, ENT_QUOTES, 'UTF-8') ?>" />
  <meta name="description" content="<?= htmlspecialchars($seoDescription, ENT_QUOTES, 'UTF-8') ?>" />
  <?php /*
  INDEXAVEL desde 14/09/2026, quando /oferta/ virou /sistema-venda-direta/.
  Enquanto o endereco nomeava a promocao, manter fora do indice fazia sentido:
  promocao acaba, pagina indexada de oferta vencida vira lixo. Agora a URL nomeia
  o PRODUTO, que e permanente e e o que a pessoa busca — entao ela entra.

  As 4 LPs por segmento (afiliados, parceiros, cosmeticos, suplementos) seguem
  noindex de proposito: sao 91% a 97% identicas entre si e a esta, medido por
  shingles de 8 palavras. Indexar as cinco seria pedir pro Google escolher uma e
  descartar as outras — canibalizacao. Enquanto vivem so como destino de anuncio,
  a duplicacao nao chega ao indice e nao custa nada.

  Para tirar o noindex de alguma delas, o conteudo precisa ser realmente proprio
  antes — nao basta trocar o titulo e o segmento.
  */ ?>
  <meta name="robots" content="index, follow" />
  <meta name="theme-color" content="#004AAD" />
  <meta name="author" content="Sistema Venda Direta" />
  <meta name="referrer" content="strict-origin-when-cross-origin" />
  <link rel="icon" type="image/svg+xml" href="../favicon.svg" />
  <link rel="alternate icon" href="../favicon.ico" />
  <link rel="apple-touch-icon" sizes="180x180" href="../apple-touch-icon.png" />

  <meta property="og:locale" content="pt_BR" />
  <meta property="og:type" content="website" />
  <meta property="og:title" content="<?= htmlspecialchars(promoAtiva() ? PROMO_NOME . ' — Sistema Venda Direta' : $seoTitle, ENT_QUOTES, 'UTF-8') ?>" />
  <meta property="og:description" content="<?= htmlspecialchars($seoDescription, ENT_QUOTES, 'UTF-8') ?>" />
  <meta property="og:url" content="<?= htmlspecialchars($seoUrl, ENT_QUOTES, 'UTF-8') ?>" />
  <meta property="og:site_name" content="Sistema Venda Direta" />
  <meta property="og:image" content="<?= htmlspecialchars($seoBase . promoOgImagem(), ENT_QUOTES, 'UTF-8') ?>" />
  <meta property="og:image:width" content="1200" />
  <meta property="og:image:height" content="630" />
  <meta property="og:image:alt" content="<?= htmlspecialchars(promoOgAlt(), ENT_QUOTES, 'UTF-8') ?>" />
  <meta name="twitter:card" content="summary_large_image" />
  <meta name="twitter:image" content="<?= htmlspecialchars($seoBase . promoOgImagem(), ENT_QUOTES, 'UTF-8') ?>" />

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&amp;family=Roboto:wght@300;400;500;700&amp;display=swap" />
  <?php $cssVersion = (string) @filemtime(__DIR__ . '/../css/site-tailwind.css'); ?>
  <link rel="stylesheet" href="../css/site-tailwind.css?v=<?= htmlspecialchars($cssVersion, ENT_QUOTES, 'UTF-8') ?>" />
  <link rel="stylesheet" href="../css/site-optimizations.css?v=<?= (string) @filemtime(__DIR__ . '/../css/site-optimizations.css') ?>" />
  <link rel="stylesheet" href="../css/styles.css?v=<?= htmlspecialchars($cssVersion, ENT_QUOTES, 'UTF-8') ?>" />

  <?php /*
  DADO ESTRUTURADO — ausente nesta pagina ate 05/10/2026.

  A /sistema-mmn/ emitia SoftwareApplication, Offer e FAQPage desde que nasceu;
  esta, que e o destino de 3 dos 4 grupos de anuncio e a unica indexavel com
  preco promocional, nao emitia NADA. O preco e o prazo estavam escritos no
  corpo e no titulo do anuncio, mas nao em lugar nenhum que o Google leia como
  dado — ou seja, a oferta nao podia aparecer como resultado rico.

  priceValidUntil usa a MESMA constante do rodape e do anuncio (PROMO_DEADLINE).
  Cravar a data aqui repetiria o erro do "ate 31/08", que sobreviveu 12 dias
  vencido porque estava escrito em seis lugares diferentes.

  Fora da promocao a marcacao volta ao valor cheio em vez de calar o preco:
  Offer sem preco e pior que Offer com o preco real.
  */ ?>
  <script type="application/ld+json">
  <?= json_encode([
      '@context' => 'https://schema.org',
      '@type' => 'SoftwareApplication',
      'name' => 'Sistema Venda Direta — software de venda direta e marketing multinível',
      'applicationCategory' => 'BusinessApplication',
      'operatingSystem' => 'Web',
      'description' => $seoDescription,
      'url' => $seoUrl,
      'inLanguage' => 'pt-BR',
      'offers' => array_filter([
          '@type' => 'Offer',
          'price' => (string) ($promoActive ? $promoInstallCash : $promoInstallFrom),
          'priceCurrency' => 'BRL',
          'availability' => 'https://schema.org/InStock',
          'url' => $seoUrl,
          'priceValidUntil' => $promoActive ? $deadline->format('Y-m-d') : null,
          'description' => $promoActive
              ? PROMO_NOME . ': instalação por ' . $moneyCash . ' à vista ou '
                  . $moneyTo . ' em 2x, de ' . $moneyFrom . '. Mensalidade a partir de R$ 500.'
              : 'Instalação a partir de ' . $moneyFrom . '. Mensalidade a partir de R$ 500.',
      ], static fn ($v) => $v !== null),
      'provider' => ['@type' => 'Organization', 'name' => 'Sistema Venda Direta', 'url' => $seoBase],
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
          ['@type' => 'ListItem', 'position' => 2, 'name' => 'Sistema de venda direta', 'item' => $seoUrl],
      ],
  ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) ?>
  </script>

  <?php include __DIR__ . '/../inc/analytics.php'; ?>
  <style>
    /* selo "Novo" do simulador de plano (02/12/2026, igual ao da home) */
    .svd-novo{display:inline-flex;align-items:center;gap:5px;border-radius:999px;background:#fbbf24;color:#004AAD;font:800 10px/1 Roboto,system-ui,sans-serif;letter-spacing:.08em;text-transform:uppercase;padding:4px 7px}
    .svd-novo::before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor;animation:svd-pulso 1.6s ease-in-out infinite}
    @keyframes svd-pulso{50%{opacity:.25}}
    @media (prefers-reduced-motion:reduce){.svd-novo::before{animation:none}}
  </style>
</head>
<body class="bg-brand text-white antialiased font-[var(--font-body)] site-optimized">

  <?php if ($promoActive): ?>
    <div class="sticky top-0 z-50 border-b border-amber-300/40 bg-amber-400 text-brand">
      <div class="mx-auto flex max-w-site flex-nowrap items-center justify-between gap-3 px-4 py-2 sm:px-6">
        <p class="min-w-0 text-xs font-bold uppercase leading-tight tracking-wide sm:text-sm">
          <span class="sm:hidden"><?= htmlspecialchars(PROMO_CURTO, ENT_QUOTES, 'UTF-8') ?></span><span class="hidden sm:inline"><?= htmlspecialchars(PROMO_NOME, ENT_QUOTES, 'UTF-8') ?></span>:<span class="max-[359px]:hidden"> até</span> <?= (int) $discountCashPct ?>% OFF<span class="hidden lg:inline"> na instalação · encerra <?= htmlspecialchars($deadlineLabel, ENT_QUOTES, 'UTF-8') ?></span>
          <span class="ml-1 whitespace-nowrap rounded-full bg-brand px-2 py-0.5 text-[10px] font-bold text-white sm:text-xs"><?= (int) $daysLeft ?> dia<?= $daysLeft === 1 ? '' : 's' ?></span>
        </p>
        <a href="#garantir" class="shrink-0 whitespace-nowrap rounded-full bg-brand px-3 py-1.5 text-[11px] font-bold uppercase tracking-wide text-white hover:bg-brand-dark sm:px-4 sm:text-xs">
          Garantir<span class="hidden sm:inline"> desconto</span>
        </a>
      </div>
    </div>
  <?php endif; ?>

  <header class="border-b border-white/10 bg-brand/95">
    <?php /* 09/12/2026: no celular eram logo + 3 links na mesma linha — o logo encolhia pra ~90 px
             e "Ver demonstração"/"Simulador de plano" quebravam em duas linhas. Agora, abaixo do md:
             logo + botão da demonstração em cima, simulador e cases na linha fina de baixo. */ ?>
    <div class="mx-auto flex w-full items-center justify-between gap-3 px-4 py-3 sm:px-8">
      <a href="../" target="_blank" rel="noopener" class="shrink-0" aria-label="Abrir o site do Sistema Venda Direta em nova aba"><img decoding="async" src="../imagens/Logo-Branco-1.webp" alt="Sistema Venda Direta" class="h-auto w-[160px] max-[359px]:w-[128px] sm:w-[200px]" width="1000" height="300" loading="eager" /></a>
      <div class="flex items-center gap-5">
        <a href="/demonstracao/?de=venda-direta-topo" target="_blank" rel="noopener" class="whitespace-nowrap rounded-full bg-amber-400 px-4 py-2 text-[13px] font-bold text-brand hover:bg-amber-300 max-[359px]:px-3 max-[359px]:text-xs md:rounded-none md:bg-transparent md:p-0 md:text-sm md:font-semibold md:text-amber-300 md:hover:bg-transparent md:hover:text-amber-200">Ver demonstração</a>
        <a href="../simulador/" class="hidden items-center gap-2 whitespace-nowrap text-sm font-semibold text-white/85 hover:text-white md:inline-flex">Simulador de plano <span class="svd-novo">Novo</span></a>
        <a href="../cases/" class="hidden whitespace-nowrap text-sm font-semibold text-white/85 hover:text-white md:inline">Cases</a>
        <a href="<?= htmlspecialchars($whatsappHref, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="hidden whitespace-nowrap rounded-full bg-[#25D366] px-4 py-2 text-sm font-bold lg:inline-flex">
          Falar agora
        </a>
      </div>
    </div>
    <nav class="flex items-center justify-center gap-6 border-t border-white/10 px-4 py-2 md:hidden" aria-label="Mais atalhos">
      <a href="../simulador/" class="inline-flex items-center gap-2 whitespace-nowrap text-[13px] font-semibold text-white/85 hover:text-white">Simulador de plano <span class="svd-novo">Novo</span></a>
      <a href="../cases/" class="whitespace-nowrap text-[13px] font-semibold text-white/85 hover:text-white">Cases</a>
    </nav>
  </header>

  <main class="mx-auto max-w-site px-4 sm:px-6">

    <section class="py-10 lg:py-14">
      <div>
        <?php if ($promoActive): ?>
        <p class="inline-flex rounded-full border border-amber-300/50 bg-amber-400/15 px-3 py-1 text-xs font-bold uppercase tracking-[0.18em] text-amber-200">
          <?= htmlspecialchars(PROMO_SELO, ENT_QUOTES, 'UTF-8') ?>
        </p>
        <?php endif; ?>
        <?php /* 23/11/2026: o H1 abria com "Sistema de marketing multinivel..." e o
                 paragrafo com "Plataforma completa de MMN... binaria e unilevel".
                 Desde a Fim de Ano esta pagina e destino SO do grupo Venda Direta
                 (o grupo MMN vai pra /sistema-mmn/), e quem buscou "sistema de venda
                 direta" lia multinivel antes de qualquer outra coisa — as sessoes
                 pagas daqui duraram 12 s em media contra 3,5 min na /sistema-mmn/.
                 "Multinivel" continua no paragrafo e no <title>: foi a falta dela
                 que derrubou o Indice de Qualidade desta pagina em setembro.

                 A demonstracao virou botao do topo, como na /sistema-mmn/; o preco
                 desceu pro cartao logo abaixo. */ ?>
        <h1 class="mt-4 font-[var(--font-heading)] text-3xl font-bold leading-[1.1] sm:text-4xl lg:text-[46px]">
          Sistema de venda direta para a sua rede de consultores
        </h1>
        <p class="mt-4 max-w-3xl text-base leading-relaxed text-white/90 sm:text-lg">
          <?php if ($promoActive): ?><strong class="text-amber-200">Feche 2026 na planilha pela última vez.</strong> <?php endif; ?>Pedidos, comissão, loja e escritório do consultor no mesmo
          sistema — com rede unilevel ou binária quando a operação é de marketing multinível. O sistema já existe, roda hoje
          e é configurado com a regra da sua empresa.
        </p>

        <div class="mt-6 grid max-w-3xl gap-3 sm:grid-cols-2">
          <a href="<?= htmlspecialchars(demoLink('venda-direta-hero'), ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener"
             class="inline-flex items-center justify-center rounded-full bg-amber-400 px-6 py-3.5 text-sm font-bold uppercase tracking-wide text-brand transition hover:-translate-y-0.5 hover:bg-amber-300">
            Entrar na demonstração
          </a>
          <a href="<?= htmlspecialchars($whatsappHref, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center justify-center rounded-full bg-[#25D366] px-6 py-3.5 text-sm font-bold uppercase tracking-wide text-white transition hover:-translate-y-0.5">
            Falar no WhatsApp
          </a>
        </div>
        <p class="mt-3 text-sm text-white/70">
          Loja, escritório e painel: só nome e WhatsApp, e abre na hora. Prefere ver com o seu plano?
          <a href="#garantir" class="font-semibold text-amber-200 underline decoration-amber-300/50 underline-offset-4 hover:text-white">Peça a demonstração guiada</a>.
        </p>
      </div>

      <div class="mt-8 grid items-stretch gap-6 lg:grid-cols-2">
        <div class="flex flex-col justify-center rounded-3xl border border-amber-300/40 bg-white/[0.07] p-5 sm:p-6">
          <p class="text-sm font-semibold uppercase tracking-[0.18em] text-white/70">Instalação</p>
          <div class="mt-2 flex flex-wrap items-end gap-3">
            <?php if ($promoActive): ?><span class="text-2xl font-semibold text-white/50 line-through"><?= htmlspecialchars($moneyFrom, ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
            <span class="font-[var(--font-heading)] text-5xl font-bold text-amber-300"><?= htmlspecialchars($promoActive ? $moneyTo : $moneyFrom, ENT_QUOTES, 'UTF-8') ?></span>
            <?php if ($promoActive): ?><span class="pb-1 text-sm font-semibold text-white/85">em 2x &nbsp;·&nbsp; ou <span class="text-amber-300 font-bold"><?= htmlspecialchars($moneyCash, ENT_QUOTES, 'UTF-8') ?></span> à vista</span><?php endif; ?>
          </div>
          <p class="mt-2 text-sm text-white/85">
            <?php if ($promoActive): ?>Parcelado: metade no fechamento, metade na entrega. À vista: <strong><?= htmlspecialchars($moneyCash, ENT_QUOTES, 'UTF-8') ?></strong> no fechamento. <?php endif; ?>Mensalidade a partir de <strong>R$ 500</strong>, proporcional ao seu faturamento.
          </p>
          <a href="#garantir" class="mt-5 inline-flex items-center justify-center rounded-full border border-amber-300/60 px-6 py-3 text-sm font-bold uppercase tracking-wide text-amber-200 hover:bg-white/10">
            <?= $promoActive ? 'Quero garantir o desconto' : 'Quero uma proposta' ?>
          </a>
          <?php if ($promoActive && $promoSlots > 0): ?>
            <p class="mt-3 text-center text-xs text-white/70">
              <?= (int) $promoSlotsFilled ?> das <?= (int) $promoSlots ?> vagas já preenchidas (<?= promoClientesHtml() ?>) — restam <strong class="text-amber-300"><?= (int) $promoSlotsLeft ?></strong> até <?= htmlspecialchars($deadlineLabel, ENT_QUOTES, 'UTF-8') ?>.
            </p>
            <div class="mx-auto mt-2 h-1.5 w-full max-w-[260px] overflow-hidden rounded-full bg-white/15">
              <div class="h-full rounded-full bg-amber-400" style="width: <?= (int) round($promoSlotsFilled / max(1, $promoSlots) * 100) ?>%"></div>
            </div>
          <?php elseif ($promoActive): ?>
            <p class="mt-3 text-center text-xs text-white/70">
              Já operam com o SVD: <?= promoClientesHtml() ?>.
            </p>
          <?php endif; ?>
        </div>

        <div class="relative overflow-hidden rounded-3xl border border-amber-300/40 bg-white/[0.07]">
          <picture>
            <source srcset="../imagens/lp/hero-oferta.webp" type="image/webp" />
            <img
              src="../imagens/lp/hero-oferta.jpg"
              alt="Painel do escritório virtual com a rede de consultores conectada"
              class="h-full min-h-[280px] w-full object-cover"
              width="900"
              height="720"
              loading="eager"
              decoding="async"
              fetchpriority="high"
            />
          </picture>
        </div>
      </div>
    </section>

    <section class="pb-4">
      <div class="grid gap-3 md:grid-cols-3">
        <div class="rounded-2xl border border-white/20 bg-white/5 p-5">
          <p class="font-[var(--font-heading)] text-3xl font-bold text-amber-300">10 dias</p>
          <p class="mt-1 text-sm text-white/85">foi o prazo da última implantação internacional: loja, escritório e admin no ar em julho de 2026.</p>
        </div>
        <div class="rounded-2xl border border-white/20 bg-white/5 p-5">
          <p class="font-[var(--font-heading)] text-3xl font-bold text-amber-300">10 anos</p>
          <p class="mt-1 text-sm text-white/85">de Sistema Venda Direta no ar — com um time que desenvolve sistemas de vendas, financeiro e fiscal desde 2002.</p>
        </div>
        <div class="rounded-2xl border border-white/20 bg-white/5 p-5">
          <p class="font-[var(--font-heading)] text-3xl font-bold text-amber-300">5 países</p>
          <p class="mt-1 text-sm text-white/85">atendidos pela plataforma — Brasil, Paraguai, Bolívia, Estados Unidos e Portugal — em três idiomas e moeda local.</p>
        </div>
      </div>
    </section>

    <section class="py-10">
      <h2 class="font-[var(--font-heading)] text-2xl font-bold sm:text-[32px]">O que o software de venda direta já traz pronto</h2>
      <div class="mt-2 h-1 w-[72px] rounded-full bg-amber-300"></div>

      <div class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        <?php
        $included = [
            'Escritório virtual do consultor, com dashboard de ganhos, saldo e ativação',
            'Rede multinível binária com troca de perna preferencial e árvore unilevel',
            'Ranking de líderes, contas inativas e contas pendentes',
            'Convites por e-mail com acompanhamento de cadastro',
            'Recompra e pacotes com desconto por plano',
            'Pedidos com PIX, cartão, boleto, depósito e pagamento com bônus',
            'Carrinho com valor de compra, venda e lucro, e cálculo de frete',
            'Financeiro: extrato, saque e aprovação de pedido com saldo',
            'Loja virtual integrada ao cadastro do consultor',
            '11 relatórios prontos, mais os customizados na parametrização',
            'Múltiplos idiomas (PT/EN/ES) e múltiplas moedas',
            'Servidor Linux dedicado, filtro de acesso e backup replicado',
        ];
        foreach ($included as $item): ?>
          <div class="flex gap-3 rounded-2xl border border-white/20 bg-white/5 px-4 py-3">
            <span class="mt-0.5 font-bold text-amber-300" aria-hidden="true">✓</span>
            <span class="text-sm leading-relaxed text-white/90"><?= htmlspecialchars($item, ENT_QUOTES, 'UTF-8') ?></span>
          </div>
        <?php endforeach; ?>
      </div>

      <p class="mt-4 text-sm text-white/70">
        Integrações de ERP e gateway de pagamento são orçadas à parte, conforme o provedor escolhido.
      </p>
    </section>

    <?php require_once __DIR__ . '/../inc/telas-sistema.php';
    echo telasSistema(['loja-produtos', 'escritorio-inicio', 'escritorio-links', 'escritorio-rede', 'admin-visao-geral', 'admin-relatorios', 'escritorio-bonus', 'admin-plano'], '../', [
        'ancora' => 'por-dentro',
        'titulo' => 'Veja as telas antes de fechar',
        'sub' => 'A loja do consultor, o escritório e o painel da empresa, como ficam no ar. Clique pra ampliar.',
    ]); ?>

    <?php /* 23/11/2026: substitui "Implantacao assistida por IA", que falava de
             como A GENTE usa IA (170 SKUs, 900 chaves de traducao de uma implantacao
             so). Quem compra quer saber o que a rede DELE ganha. Texto alinhado com
             a secao #assistente-ia da home; Medinho so como exemplo, sem cliente. */ ?>
    <section class="py-10">
      <h2 class="font-[var(--font-heading)] text-2xl font-bold sm:text-[32px]">Assistente de IA no escritório do consultor</h2>
      <div class="mt-2 h-1 w-[72px] rounded-full bg-amber-300"></div>
      <p class="mt-4 max-w-3xl text-base leading-relaxed text-white/90">
        Menos dúvida repetida no suporte. O assistente ajuda o consultor a consultar as próprias informações e a entender
        pedidos, pontos, rede e regras do plano em linguagem simples, dentro do escritório virtual. O <strong>Medinho</strong>
        é um exemplo de assistente integrado assim.
      </p>
      <div class="mt-6 grid gap-3 text-sm text-white/90 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-white/20 bg-white/5 px-4 py-3">Consulta pedidos, pontos e rede</div>
        <div class="rounded-2xl border border-white/20 bg-white/5 px-4 py-3">Explica o plano em linguagem simples</div>
        <div class="rounded-2xl border border-white/20 bg-white/5 px-4 py-3">Respeita conta e permissões</div>
        <div class="rounded-2xl border border-white/20 bg-white/5 px-4 py-3">Alterações só nos fluxos autorizados</div>
      </div>
      <p class="mt-4 text-sm text-white/70">
        Decisões financeiras e alterações operacionais continuam nos fluxos autorizados do sistema. Escopo e disponibilidade
        são definidos em cada implantação.
      </p>

      <?php /* Suporte 24h com IA (26/11/2026) — mesmo texto-base da home (#suporte-ia). Sem prometer canal
               nem correcao automatica: nao foi confirmado. */ ?>
      <div class="mt-8 rounded-2xl border border-amber-300/40 bg-white/5 p-5 sm:p-6">
        <h3 class="font-[var(--font-heading)] text-xl font-bold sm:text-2xl">E suporte 24h com IA para a sua equipe</h3>
        <p class="mt-3 max-w-3xl text-base leading-relaxed text-white/90">
          Um <strong>agente de IA (Claude)</strong> fica ligado no servidor do seu sistema, com permissões de suporte, e a sua
          equipe conversa com ele a qualquer hora — inclusive no fechamento de comissão do fim de semana. Ele trabalha sobre o
          seu sistema de verdade, não sobre um manual genérico. A nossa equipe continua no WhatsApp e no telefone.
        </p>
      </div>
    </section>

    <?php /* 23/11/2026: junta tres blocos que falavam do nosso processo
             (implantacao com IA, tecnologia, "10 dias / migracao / Bling") num so,
             contado do lado de quem contrata. Hospedagem e seguranca ficaram no FAQ. */ ?>
    <section class="py-10">
      <h2 class="font-[var(--font-heading)] text-2xl font-bold sm:text-[32px]">Como o sistema entra no ar</h2>
      <div class="mt-2 h-1 w-[72px] rounded-full bg-amber-300"></div>
      <p class="mt-4 max-w-3xl text-base leading-relaxed text-white/90">
        O sistema já existe — o trabalho é colocar a sua operação dentro dele. A IA acelera a carga de dados e a tradução;
        a equipe revisa e testa tudo antes de publicar.
      </p>
      <div class="mt-6 grid gap-4 md:grid-cols-3">
        <div class="rounded-2xl border border-amber-300/40 bg-white/[0.07] p-5">
          <p class="font-[var(--font-heading)] text-lg font-bold text-amber-300">1. Seu plano configurado</p>
          <p class="mt-2 text-sm leading-relaxed text-white/90">Comissão, bônus, cargos e qualificação parametrizados com a regra da sua empresa — binário, unilevel, por cargo ou modelo próprio.</p>
        </div>
        <div class="rounded-2xl border border-amber-300/40 bg-white/[0.07] p-5">
          <p class="font-[var(--font-heading)] text-lg font-bold text-amber-300">2. Seus dados migrados</p>
          <p class="mt-2 text-sm leading-relaxed text-white/90">Vindo de planilha ou de outro sistema, trazemos cadastro, rede e catálogo com escopo e preço definidos antes do contrato.</p>
        </div>
        <div class="rounded-2xl border border-amber-300/40 bg-white/[0.07] p-5">
          <p class="font-[var(--font-heading)] text-lg font-bold text-amber-300">3. No ar com a sua marca</p>
          <p class="mt-2 text-sm leading-relaxed text-white/90">Loja, escritório e administrativo no seu domínio, testados antes do primeiro consultor entrar. Integração com o Bling, nosso ERP parceiro, ou com o que você já usa.</p>
        </div>
      </div>

      <figure class="mt-6 rounded-2xl border border-white/20 bg-white/5 p-5 sm:p-6">
        <blockquote class="text-base leading-relaxed text-white/90">
          "Há mais de 10 anos usamos o sistema venda direta, que nos ajuda a gerenciar nossa rede de distribuidores
          e a aumentar nossas vendas com perfeição, eu recomendo!"
        </blockquote>
        <figcaption class="mt-3 text-sm font-semibold text-white/80">Leandro Sato — Ecotrend South America <span class="ml-2 text-amber-300">★★★★★</span></figcaption>
      </figure>
    </section>

    <section class="py-10">
      <h2 class="font-[var(--font-heading)] text-2xl font-bold sm:text-[32px]">Não é promessa — é operação rodando</h2>
      <div class="mt-2 h-1 w-[72px] rounded-full bg-amber-300"></div>

      <?= promoVitrine("../") ?>
    </section>

    <section class="py-10">
      <h2 class="font-[var(--font-heading)] text-2xl font-bold sm:text-[32px]">Mensalidade proporcional ao seu faturamento</h2>
      <div class="mt-2 h-1 w-[72px] rounded-full bg-amber-300"></div>
      <p class="mt-4 max-w-3xl text-base leading-relaxed text-white/90">
        Você não paga por porte que ainda não tem. A mensalidade acompanha o faturamento da operação — começa em R$ 500 e sobe por faixa.
      </p>

      <div class="mt-6 overflow-x-auto rounded-2xl border border-white/20 bg-white/5">
        <table class="w-full min-w-[420px] text-left text-sm">
          <thead class="border-b border-white/15 text-white/70">
            <tr>
              <th class="px-5 py-3 font-semibold uppercase tracking-wide">Faturamento mensal</th>
              <th class="px-5 py-3 font-semibold uppercase tracking-wide">Mensalidade</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($monthlyTiers as $tier): ?>
              <tr class="border-b border-white/10 last:border-0">
                <td class="px-5 py-3 text-white/90"><?= htmlspecialchars($tier['revenue'], ENT_QUOTES, 'UTF-8') ?></td>
                <td class="px-5 py-3 font-semibold text-amber-300"><?= htmlspecialchars($tier['price'], ENT_QUOTES, 'UTF-8') ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <p class="mt-3 text-sm text-white/70">
        Acima de R$ 1 milhão por mês, avaliamos a infraestrutura e apresentamos a proposta com pelo menos 30 dias de antecedência.
      </p>
    </section>


    <section id="simulador" class="scroll-mt-24 py-10">
      <h2 class="font-[var(--font-heading)] text-2xl font-bold sm:text-[32px]">Simule os números da sua operação</h2>
      <div class="mt-2 h-1 w-[72px] rounded-full bg-amber-300"></div>
      <p class="mt-4 max-w-3xl text-base leading-relaxed text-white/90">
        Ajuste os três controles e veja o faturamento projetado, quanto o plano distribui em comissões
        e quanto o sistema custa nessa faixa — sem cadastro, sem e-mail.
      </p>

      <div class="mt-6 grid gap-6 lg:grid-cols-[1.1fr_1fr]">
        <div class="rounded-[24px] border border-white/20 bg-white/5 p-5 sm:p-6">
          <div>
            <div class="flex items-center justify-between gap-3">
              <label for="sim-consultores" class="text-sm font-semibold text-white/90">Consultores ativos</label>
              <span id="sim-consultores-out" class="rounded-full bg-white/10 px-3 py-1 text-sm font-bold text-amber-300">100</span>
            </div>
            <input id="sim-consultores" type="range" min="10" max="3000" step="10" value="100" class="mt-3 w-full" style="accent-color:#fcd34d" />
          </div>

          <div class="mt-6">
            <div class="flex items-center justify-between gap-3">
              <label for="sim-ticket" class="text-sm font-semibold text-white/90">Compra média mensal por consultor</label>
              <span id="sim-ticket-out" class="rounded-full bg-white/10 px-3 py-1 text-sm font-bold text-amber-300">R$ 300</span>
            </div>
            <input id="sim-ticket" type="range" min="50" max="2000" step="50" value="300" class="mt-3 w-full" style="accent-color:#fcd34d" />
          </div>

          <div class="mt-6">
            <div class="flex items-center justify-between gap-3">
              <label for="sim-payout" class="text-sm font-semibold text-white/90">Payout do plano (comissões + bônus)</label>
              <span id="sim-payout-out" class="rounded-full bg-white/10 px-3 py-1 text-sm font-bold text-amber-300">40%</span>
            </div>
            <input id="sim-payout" type="range" min="10" max="60" step="5" value="40" class="mt-3 w-full" style="accent-color:#fcd34d" />
            <p class="mt-2 text-xs text-white/60">Payout é o total que o plano devolve pra rede. Acima de ~50% costuma comprometer a margem — parametrizamos isso com você na implantação.</p>
          </div>
        </div>

        <div class="flex flex-col gap-3">
          <div class="rounded-2xl border border-white/20 bg-white/5 px-5 py-4">
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-white/60">Faturamento projetado / mês</p>
            <p id="sim-faturamento" class="mt-1 font-[var(--font-heading)] text-3xl font-bold text-white">R$ 30.000</p>
          </div>
          <div class="rounded-2xl border border-white/20 bg-white/5 px-5 py-4">
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-white/60">Comissões distribuídas pela rede</p>
            <p id="sim-comissoes" class="mt-1 font-[var(--font-heading)] text-3xl font-bold text-white">R$ 12.000</p>
            <p class="mt-1 text-xs text-white/60">calculadas e pagas automaticamente pelo sistema</p>
          </div>
          <div class="rounded-2xl border border-amber-300/40 bg-white/[0.07] px-5 py-4">
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-white/60">Mensalidade do sistema nessa faixa</p>
            <p id="sim-mensalidade" class="mt-1 font-[var(--font-heading)] text-3xl font-bold text-amber-300">R$ 500</p>
            <p id="sim-percentual" class="mt-1 text-xs text-white/60">1,7% do faturamento projetado</p>
          </div>
          <a href="#garantir" class="inline-flex items-center justify-center rounded-full bg-amber-400 px-6 py-3.5 text-sm font-bold uppercase tracking-wide text-brand transition hover:-translate-y-0.5 hover:bg-amber-300">
            Quero esse plano rodando
          </a>
        </div>
      </div>
      <p class="mt-3 text-xs text-white/55">Projeção ilustrativa a partir dos valores informados — não é promessa de resultado. A tabela oficial de mensalidades está acima; acima de R$ 1 milhão/mês, proposta sob avaliação de infraestrutura.</p>

      <script>
        (function () {
          var tiers = [[50000,500],[100000,1000],[200000,1500],[350000,3000],[500000,4500],[750000,7000],[1000000,9000]];
          var brl = new Intl.NumberFormat("pt-BR",{style:"currency",currency:"BRL",maximumFractionDigits:0});
          var pct = new Intl.NumberFormat("pt-BR",{maximumFractionDigits:1});
          var used = false;
          function $(id){return document.getElementById(id);}
          function calc(){
            var c = +$("sim-consultores").value, t = +$("sim-ticket").value, p = +$("sim-payout").value;
            $("sim-consultores-out").textContent = c.toLocaleString("pt-BR");
            $("sim-ticket-out").textContent = brl.format(t);
            $("sim-payout-out").textContent = p + "%";
            var fat = c * t;
            $("sim-faturamento").textContent = brl.format(fat);
            $("sim-comissoes").textContent = brl.format(fat * p / 100);
            var fee = null;
            for (var i = 0; i < tiers.length; i++) { if (fat <= tiers[i][0]) { fee = tiers[i][1]; break; } }
            window.__svdSimBucket = fat <= 50000 ? "ate-50k" : fat <= 100000 ? "50k-100k" : fat <= 200000 ? "100k-200k" : fat <= 350000 ? "200k-350k" : fat <= 500000 ? "350k-500k" : fat <= 1000000 ? "500k-1M" : "acima-1M";
            if (fee === null) {
              $("sim-mensalidade").textContent = "Sob proposta";
              $("sim-percentual").textContent = "acima de R$ 1 milhão/mês — avaliação de infraestrutura";
            } else {
              $("sim-mensalidade").textContent = brl.format(fee);
              $("sim-percentual").textContent = pct.format(fee / fat * 100) + "% do faturamento projetado";
            }
            if (!used) { used = true; if (typeof window.gtag === "function") { window.gtag("event", "simulator_use", { page: "lp-sistema-venda-direta" }); } }
          }
          ["sim-consultores","sim-ticket","sim-payout"].forEach(function(id){ $(id).addEventListener("input", calc); });
          calc(); used = false;
        })();
      </script>
    </section>

    <?php /* 02/12/2026, usuario: "fala sobre o simulador na tela de promocao". A
             calculadora acima e a da mensalidade por faixa; este e o simulador do
             plano de comissoes. O link passa pelo cadastro (inc/zap-gate.php) e abre
             o modo guiado. Imagem: tela real do resultado (empresa ficticia). */ ?>
    <section id="simulador-plano" class="scroll-mt-24 py-10">
      <div class="rounded-[30px] border border-amber-300/50 bg-white/[0.06] p-6 sm:p-8">
        <div class="grid items-center gap-8 lg:grid-cols-[1fr_420px]">
          <div>
            <p class="inline-flex items-center gap-2 rounded-full border border-amber-300/50 bg-amber-400/15 px-3 py-1 text-xs font-bold uppercase tracking-[0.18em] text-amber-200">
              <span class="svd-novo">Novo</span> Simulador de plano
            </p>
            <h2 class="mt-4 font-[var(--font-heading)] text-2xl font-bold sm:text-[32px]">Antes de fechar, veja se o seu plano de comissões fecha a conta</h2>
            <div class="mt-2 h-1 w-[72px] rounded-full bg-amber-300"></div>
            <p class="mt-4 max-w-3xl text-base leading-relaxed text-white/90">
              Responda 9 perguntas — o que você vende, quanto custa a entrada, quanto divide com a rede — e veja, mês a mês,
              quanto a rede recebe, quanto sobra pra empresa e em que mês o caixa sai do vermelho. O plano que você montar é o que
              a gente coloca pra rodar no sistema.
            </p>
            <ul class="mt-6 grid gap-3 text-sm text-white/90 sm:grid-cols-2">
              <li class="flex items-start gap-2 rounded-2xl border border-white/20 bg-white/5 px-4 py-3"><svg class="mt-0.5 h-4 w-4 shrink-0 text-amber-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg><span>Sem planilha: uma pergunta por vez</span></li>
              <li class="flex items-start gap-2 rounded-2xl border border-white/20 bg-white/5 px-4 py-3"><svg class="mt-0.5 h-4 w-4 shrink-0 text-amber-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg><span>Compare versões do plano lado a lado</span></li>
              <li class="flex items-start gap-2 rounded-2xl border border-white/20 bg-white/5 px-4 py-3"><svg class="mt-0.5 h-4 w-4 shrink-0 text-amber-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg><span>Monte conversando com o ChatGPT ou o Claude</span></li>
              <li class="flex items-start gap-2 rounded-2xl border border-white/20 bg-white/5 px-4 py-3"><svg class="mt-0.5 h-4 w-4 shrink-0 text-amber-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg><span>Leve o plano pronto pra conversa com a gente</span></li>
            </ul>
            <div class="mt-6 flex flex-wrap items-center gap-3">
              <a href="../simulador/guiado/" class="inline-flex items-center justify-center rounded-full bg-amber-400 px-5 py-2.5 text-sm font-bold uppercase tracking-wide text-brand hover:bg-amber-300">
                Simular meu plano
              </a>
              <span class="text-sm text-white/70">Só nome e WhatsApp, e abre na hora.</span>
            </div>
          </div>
          <figure class="mx-auto w-full max-w-[420px]">
            <div class="overflow-hidden rounded-2xl ring-1 ring-white/15">
              <img decoding="async" src="../imagens/simulador-guiado-resultado.webp?v=20261210" alt="Resultado do simulador: o plano se paga, de cada R$ 100 vendidos R$ 21 voltam pra rede em bônus, e o caixa sai do vermelho no mês 8" class="block h-auto w-full" width="800" height="998" loading="lazy" />
            </div>
            <figcaption class="mt-2 text-center text-xs text-white/70">Exemplo de resultado, com uma empresa fictícia.</figcaption>
          </figure>
        </div>
      </div>
    </section>

    <?php
    /*
     * PARCERIA BFR INTELLIGENCE — agentes de IA para degustacao.
     *
     * Entra ANTES do bloco de preco de proposito: e argumento pra decidir, nao
     * item de nota fiscal. Quem esta comparando fornecedor de sistema de rede
     * costuma decidir por preco; um agente de IA atendendo a rede e algo que o
     * concorrente nao tem como igualar na mesma proposta.
     *
     * Amarrado ao mesmo PROMO_DEADLINE do resto: uma segunda data pra controlar
     * seria mais uma coisa pra vencer sem ninguem perceber — foi exatamente o
     * que aconteceu com o "ate 31/08" que ficou 12 dias no ar depois do prazo.
     * Some junto com a promocao, sozinho.
     *
     * "Degustacao" e o termo do combinado: periodo de uso pra sentir o valor,
     * nao teste tecnico. Por isso o texto fala em agente rodando na operacao,
     * nao em "trial".
     */
    if (promoAtiva()): ?>
    <section id="ia-bfr" class="scroll-mt-24 py-10">
      <div class="rounded-[30px] border border-sky-300/40 bg-sky-400/[0.08] p-6 sm:p-8">
        <div class="grid gap-8 lg:grid-cols-[1.15fr_1fr] lg:items-center">
          <div>
            <div class="flex flex-wrap items-center gap-4">
              <picture>
                <source srcset="../imagens/parceiros-bfr.webp" type="image/webp" />
                <img src="../imagens/parceiros-bfr.png" alt="BFR Intelligence" class="h-12 w-auto" width="360" height="205" loading="lazy" decoding="async" />
              </picture>
              <p class="inline-flex rounded-full border border-sky-300/50 bg-sky-400/15 px-3 py-1 text-xs font-bold uppercase tracking-[0.14em] text-sky-200">Parceria oficial</p>
            </div>
            <h2 class="mt-4 font-[var(--font-heading)] text-2xl font-bold sm:text-[32px]">
              Agentes de IA para a sua rede, <span class="text-sky-200">em degustação</span>
            </h2>
            <p class="mt-3 max-w-2xl text-base leading-relaxed text-white/90">
              Quem fechar a instalação dentro da promoção leva também um agente de IA da
              <strong>BFR Intelligence</strong> rodando na operação, por tempo limitado. Não é
              demonstração gravada: é agente atendendo de verdade, com a sua base de conhecimento.
            </p>
            <ul class="mt-5 grid gap-2 text-sm text-white/85 sm:grid-cols-2">
              <li class="flex gap-2"><span class="text-sky-300">•</span> Responde dúvida de consultor sobre plano e comissão</li>
              <li class="flex gap-2"><span class="text-sky-300">•</span> Atende no WhatsApp, sem trocar de ferramenta</li>
              <li class="flex gap-2"><span class="text-sky-300">•</span> Treinado na sua base, não em resposta genérica</li>
              <li class="flex gap-2"><span class="text-sky-300">•</span> Com registro do que respondeu, para auditoria</li>
            </ul>
            <p class="mt-4 text-sm text-white/70">
              Disponível para quem fechar até <?= promoPrazoCurto() ?>. Depois da degustação você decide se
              continua — sem multa e sem ficar preso a contrato.
            </p>
          </div>
          <div class="rounded-[24px] border border-white/20 bg-brand-dark/40 p-6">
            <p class="text-sm font-semibold text-sky-200">Por que isso importa numa rede</p>
            <p class="mt-3 text-sm leading-relaxed text-white/85">
              O maior gargalo de uma operação de rede não é vender: é responder a mesma pergunta
              mil vezes. Quanto ganhei, quando cai, por que meu bônus mudou, como cadastro alguém.
              Isso consome o dia do suporte e trava a duplicação.
            </p>
            <p class="mt-3 text-sm leading-relaxed text-white/85">
              Um agente que conhece o seu plano responde no mesmo minuto, no canal onde o consultor
              já está — e o time humano volta a cuidar do que precisa de gente.
            </p>
            <a href="https://bfrintelligence.com.br/?utm_source=svd&utm_medium=parceria&utm_campaign=degustacao-ia"
               target="_blank" rel="noopener"
               class="mt-5 inline-flex items-center justify-center rounded-full border border-sky-300/60 px-5 py-2.5 text-sm font-bold uppercase tracking-wide text-sky-100 hover:bg-sky-400/15">
              Conhecer a BFR Intelligence
            </a>
          </div>
        </div>
      </div>
    </section>
    <?php endif; ?>

    <section id="garantir" class="scroll-mt-24 py-10">
      <div class="rounded-[30px] border border-amber-300/40 bg-white/[0.07] p-6 sm:p-8">
        <div class="grid gap-8 lg:grid-cols-[1fr_1fr]">
          <div>
            <h2 class="font-[var(--font-heading)] text-2xl font-bold sm:text-[32px]">
              Veja o sistema rodando com <span class="text-amber-300">o seu plano</span>
            </h2>
            <p class="mt-3 text-base leading-relaxed text-white/90">
              Deixe seu WhatsApp. Na demonstração guiada, de 20 minutos, alguém da equipe entende o seu plano
              e mostra o sistema rodando com as regras da sua empresa — sem apresentação genérica.
            </p>
            <?php if ($promoActive): ?>
              <p class="mt-4 inline-flex rounded-full border border-amber-300/50 bg-amber-400/15 px-4 py-2 text-sm font-semibold text-amber-200">
                Instalação por <?= htmlspecialchars($moneyTo, ENT_QUOTES, 'UTF-8') ?> em 2x ou <?= htmlspecialchars($moneyCash, ENT_QUOTES, 'UTF-8') ?> à vista até <?= htmlspecialchars($deadlineLabel, ENT_QUOTES, 'UTF-8') ?>
              </p>
            <?php endif; ?>

            <a href="<?= htmlspecialchars($whatsappHref, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="mt-5 inline-flex w-full items-center justify-center rounded-full bg-[#25D366] px-5 py-3.5 text-sm font-bold uppercase tracking-wide text-white sm:w-auto sm:px-8">
              Prefiro falar no WhatsApp
            </a>
            <p class="mt-3 text-sm text-white/70">Telefone: 11 99456-6726</p>
          </div>

          <div class="rounded-[24px] border border-white/20 bg-brand-dark/40 p-5 sm:p-6">
            <form
              id="contact-lead-form"
              action="../enviar-contato.php"
              method="post"
              class="space-y-4"
              data-whatsapp-phone="<?= htmlspecialchars($whatsappPhone, ENT_QUOTES, 'UTF-8') ?>"
              data-whatsapp-message-template="Ola, vim <?= htmlspecialchars(promoOrigemZap(), ENT_QUOTES, 'UTF-8') ?>. Meu nome e {nome} e meu WhatsApp e {whatsapp}."
            >
              <input type="hidden" name="redirect" value="/sistema-venda-direta/" />
              <input type="hidden" name="origem" value="lp-sistema-venda-direta" />
              <?php /* A equipe precisa saber o que foi prometido: demonstracao guiada com o plano da pessoa. */ ?>
              <input type="hidden" name="servico" value="Sistema Venda Direta — demonstração guiada" />
              <input type="hidden" name="mensagem" value="Pediu demonstração guiada com o próprio plano (LP venda direta)" />

              <div>
                <label for="contact-nome" class="mb-2 block text-sm font-medium text-white/90">Nome</label>
                <input id="contact-nome" name="nome" type="text" required autocomplete="name" placeholder="Seu nome" class="w-full rounded-2xl border border-white/20 bg-white/10 px-4 py-3 text-sm text-white placeholder:text-white/45 focus:border-white/60 focus:outline-none focus:ring-2 focus:ring-white/20" />
              </div>

              <div>
                <label for="contact-whatsapp" class="mb-2 block text-sm font-medium text-white/90">WhatsApp</label>
                <input id="contact-whatsapp" name="whatsapp" type="tel" required autocomplete="tel" inputmode="tel" placeholder="(11) 99999-9999" class="w-full rounded-2xl border border-white/20 bg-white/10 px-4 py-3 text-sm text-white placeholder:text-white/45 focus:border-white/60 focus:outline-none focus:ring-2 focus:ring-white/20" />
              </div>

              <button type="submit" class="inline-flex w-full items-center justify-center rounded-full bg-amber-400 px-5 py-3.5 text-sm font-bold uppercase tracking-wide text-brand transition hover:-translate-y-0.5 hover:bg-amber-300">
                Quero a demonstração guiada
              </button>
              <p class="text-center text-xs text-white/60">Sem compromisso. Respondemos em horário comercial.</p>
              <p style="margin-top:10px;font-size:12px;line-height:1.5;color:rgba(255,255,255,.75)">Usamos seus dados para retornar o contato. Veja a <a href="/privacidade/" style="color:inherit;text-decoration:underline">Política de Privacidade</a>.</p>
            </form>

            <?php if ($mailStatus === 'ok'): ?>
              <div class="mt-4 rounded-2xl border border-emerald-300/30 bg-emerald-500/10 p-4">
                <p class="text-sm font-semibold text-white">Recebemos seu contato.</p>
                <a id="contact-success-whatsapp-link" href="<?= htmlspecialchars($whatsappHref, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="mt-3 inline-flex w-full items-center justify-center rounded-full border border-emerald-200/45 px-4 py-2.5 text-sm font-semibold text-white hover:bg-white/10">
                  Abrir WhatsApp agora
                </a>
              </div>
            <?php elseif ($mailStatus === 'erro'): ?>
              <div class="mt-4 rounded-2xl border border-rose-300/30 bg-rose-500/10 p-4">
                <p class="text-sm font-semibold text-white">Não foi possível concluir o envio.</p>
                <p class="mt-1 text-sm text-white/80">Tente novamente ou fale direto no WhatsApp.</p>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </section>

    <section class="py-10">
      <h2 class="font-[var(--font-heading)] text-2xl font-bold sm:text-[32px]">Perguntas que todo mundo faz antes de fechar</h2>
      <div class="mt-2 h-1 w-[72px] rounded-full bg-amber-300"></div>

      <div class="mt-6 grid gap-3">
        <?php /* $faq esta no bloco de configuracao, no topo — o head usa pro FAQPage */ ?>
        <?php foreach ($faq as $pair): ?>
          <details class="rounded-2xl border border-white/20 bg-white/5 p-4">
            <summary class="cursor-pointer font-semibold"><?= htmlspecialchars($pair[0], ENT_QUOTES, 'UTF-8') ?></summary>
            <p class="mt-2 text-sm leading-relaxed text-white/90"><?= htmlspecialchars($pair[1], ENT_QUOTES, 'UTF-8') ?></p>
          </details>
        <?php endforeach; ?>
      </div>
    </section>

    <?php if ($promoActive): ?>

    <section class="py-12 text-center">
      <h2 class="font-[var(--font-heading)] text-2xl font-bold sm:text-3xl">
        <?= htmlspecialchars(PROMO_NOME, ENT_QUOTES, 'UTF-8') ?>: <?= htmlspecialchars($moneyFrom, ENT_QUOTES, 'UTF-8') ?> viram <?= htmlspecialchars($moneyCash, ENT_QUOTES, 'UTF-8') ?> à vista<?= $promoActive ? ' até ' . htmlspecialchars($deadlineLabel, ENT_QUOTES, 'UTF-8') : '' ?>
      </h2>
      <p class="mx-auto mt-3 max-w-2xl text-base leading-relaxed text-white/90">
        Depois disso, a instalação volta ao valor cheio. Se a sua operação vai rodar em 2027, fechar agora sai bem mais barato.
      </p>
      <a href="#garantir" class="mt-6 inline-flex rounded-full bg-amber-400 px-8 py-3.5 text-sm font-bold uppercase tracking-wide text-brand transition hover:-translate-y-0.5 hover:bg-amber-300">
        Garantir o desconto
      </a>
    </section>

    <?php endif; ?>
  </main>

  <footer class="border-t border-white/15 bg-brand-dark/40">
    <div class="mx-auto max-w-site px-4 py-8 sm:px-6">
      <div class="flex flex-wrap items-center justify-between gap-4">
        <a href="../" target="_blank" rel="noopener" aria-label="Abrir o site do Sistema Venda Direta em nova aba"><img decoding="async" src="../imagens/Logo-Branco-1.webp" alt="Sistema Venda Direta" class="h-auto w-[150px]" width="1000" height="300" loading="lazy" /></a>
        <?php /* Endereco fisico na LP de trafego pago nao e formalidade: quem
                 chega por anuncio nao conhece a empresa, e endereco verificavel
                 e um dos poucos sinais de que existe alguem atras da pagina.
                 itemprop casa com o PostalAddress do JSON-LD da home. */ ?>
        <div class="text-sm leading-relaxed text-white/85">
          <p>contato@sistemavendadireta.com.br · 11 99456-6726</p>
          <p class="mt-1">CNPJ 23.775.966/0001-04 · Sede: Barueri/SP</p>
          <address class="mt-1 not-italic text-white/70" itemscope itemtype="https://schema.org/PostalAddress">
            Atendimento:
            <span itemprop="streetAddress">Rua Oscar Gomes Cardim, 161</span> — Vila Cordeiro ·
            <span itemprop="addressLocality">São Paulo</span>/<span itemprop="addressRegion">SP</span> ·
            CEP <span itemprop="postalCode">04580-040</span>
          </address>
        </div>
      </div>
      <p class="mt-6 text-xs text-white/60">
        © Sistema Venda Direta — Todos os direitos reservados.
        <?php if ($promoActive): ?><?= htmlspecialchars(PROMO_NOME, ENT_QUOTES, 'UTF-8') ?> — condição promocional de instalação (<?= htmlspecialchars($moneyTo, ENT_QUOTES, 'UTF-8') ?> em duas parcelas ou <?= htmlspecialchars($moneyCash, ENT_QUOTES, 'UTF-8') ?> à vista) válida para contratos fechados até <?= htmlspecialchars($deadlineLabel, ENT_QUOTES, 'UTF-8') ?>,
        <?= $promoSlots > 0 ? 'limitada a ' . (int) $promoSlots . ' implantações no período. ' : '' ?>Não cumulativa com outras condições comerciais.<?php endif; ?>
      </p>
    </div>
    <div class="mx-auto max-w-site px-4 pb-6 sm:px-6" style="font-size:12px;color:rgba(255,255,255,.75)"><a href="/privacidade/" style="color:inherit;text-decoration:underline">Política de Privacidade</a></div>
  </footer>

  <?php /* 10/12/2026: so o icone do WhatsApp (usuario: "coloca so um icone"). data-cta mantem o botao "flutuante" no rastreio */ ?>
  <a href="<?= htmlspecialchars($whatsappHref, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" aria-label="Falar no WhatsApp" data-cta="flutuante" class="svd-zap-flutua"><svg viewBox="0 0 24 24" width="30" height="30" aria-hidden="true" focusable="false" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413z"/></svg></a>

  <script src="../js/scripts.js" defer></script>
  <script>
    // Eventos de conversao GA4 — no-op enquanto o gtag nao estiver carregado (SVD_GA4_ID vazio).
    (function () {
      function track(name, params) {
        if (typeof window.gtag === "function") {
          var enriched = params || {};
          if (window.__svdSimBucket) {
            enriched.sim_faturamento = window.__svdSimBucket;
          }
          window.gtag("event", name, enriched);
        }
      }
      function zapRef() {
        try {
          var r = window.sessionStorage.getItem("svd-zap-ref");
          if (!r) {
            r = Math.random().toString(36).slice(2, 7).toUpperCase().replace(/[^A-Z0-9]/g, "X");
            while (r.length < 5) r += "X";
            window.sessionStorage.setItem("svd-zap-ref", r);
          }
          return r;
        } catch (e) { return "AAAAA"; }
      }
      document.addEventListener("click", function (event) {
        var link = event.target.closest && event.target.closest('a[href*="wa.me"]');
        if (!link) return;
        track("whatsapp_click", { page: "lp-sistema-venda-direta" });
        var ref = zapRef();
        // embute o codigo de referencia na mensagem pre-preenchida do WhatsApp
        if (link.href.indexOf("text=") !== -1 && link.href.indexOf("%5Bref") === -1) {
          link.href += encodeURIComponent(" [ref " + ref + "]");
        }
        // registra o lead de intencao no servidor com a atribuicao da sessao
        try {
          var stored = {};
          try { stored = JSON.parse(window.sessionStorage.getItem("svd-attribution") || "{}"); } catch (e) {}
          var data = new FormData();
          data.append("ref", ref);
          data.append("origem", "lp-sistema-venda-direta");
          data.append("ga_client_id", (document.cookie.match(/(?:^|;\s*)_ga=GA\d+\.\d+\.(\d+\.\d+)/) || [])[1] || "");
          if (stored.gclid) data.append("gclid", stored.gclid);
          if (stored.utm_source) data.append("utm_source", stored.utm_source);
          if (stored.utm_medium) data.append("utm_medium", stored.utm_medium);
          if (stored.utm_campaign) data.append("utm_campaign", stored.utm_campaign);
          if (stored.utm_content) data.append("utm_content", stored.utm_content);
          if (window.__svdSimBucket) data.append("sim_faturamento", window.__svdSimBucket);
          data.append("page_url", window.location.href.split("#")[0]);
          navigator.sendBeacon("/zap-lead.php", data);
        } catch (e) {}
      });
      var form = document.getElementById("contact-lead-form");
      if (form) {
        form.addEventListener("submit", function () {
          track("generate_lead", { page: "lp-sistema-venda-direta" });
        });
      }
    })();
  </script>

  <?php /*
    O formulario nao enviava page_url nem gclid: o lead #20 (23/09) entrou pelo
    form e ficou SEM ORIGEM NENHUMA no painel, enquanto o clique de WhatsApp da
    mesma pagina chegava com tudo. A diferenca era so que o beacon do zap mandava
    esses campos e o form nao.

    Preenchido por JS no envio, e nao como campo fixo no HTML, porque o valor
    depende da URL de quem chegou — que e onde vem o gclid e as UTMs do anuncio.
  */ ?>
  <script>
    (function () {
      var f = document.getElementById("contact-lead-form");
      if (!f) return;
      f.addEventListener("submit", function () {
        var p = new URLSearchParams(location.search);
        var guardado = {};
        try { guardado = JSON.parse(sessionStorage.getItem("svd-attribution") || "{}"); } catch (e) {}
        function põe(nome, valor) {
          if (!valor) return;
          var i = document.createElement("input");
          i.type = "hidden"; i.name = nome; i.value = valor;
          f.appendChild(i);
        }
        põe("page_url", location.href.split("#")[0]);
        ["gclid", "utm_source", "utm_medium", "utm_campaign", "utm_content"].forEach(function (k) {
          põe(k, p.get(k) || guardado[k] || "");
        });
        var ga = document.cookie.match(/(?:^|;\s*)_ga=GA\d+\.\d+\.(\d+\.\d+)/);
        põe("ga_client_id", ga ? ga[1] : "");
      });
    })();
  </script>
  <?php $zapOrigem = 'lp-sistema-venda-direta'; include __DIR__ . '/../inc/zap-gate.php'; ?>
</body>
</html>
