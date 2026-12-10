<?php
/*
[Modulo Cases SVD — pagina dedicada]
@Author: André Gomes ( @acidcode )
@since 2026-08-02
Pagina de cases de clientes da plataforma Sistema Venda Direta.
Fonte de dados unica: ../inc/cases.php (mesma usada pela secao #cases da home).
*/

$todosCases = require __DIR__ . '/../inc/cases.php';
// do mais novo pro mais velho (pedido do usuario em 26/11/2026): 'desde' = quando o projeto entrou
// no ar, AAAA-MM. usort e estavel no PHP 8, entao empate mantem a ordem do arquivo.
usort($todosCases, static fn (array $a, array $b): int => strcmp($b['desde'] ?? '0000-00', $a['desde'] ?? '0000-00'));
$clientCases = array_values(array_filter(
    $todosCases,
    static fn (array $case): bool => empty($case['hidden']) && ($case['status'] ?? 'producao') !== 'desenvolvimento'
));
// produtos em desenvolvimento: secao propria, fora da lista de sistemas em producao
$devCases = array_values(array_filter(
    $todosCases,
    static fn (array $case): bool => empty($case['hidden']) && ($case['status'] ?? 'producao') === 'desenvolvimento'
));

$seoBase = 'https://sistemavendadireta.com.br';
$seoUrl = $seoBase . '/cases/';
$seoTitle = 'Cases de clientes: venda direta, ERP, SaaS e IA | Sistema Venda Direta';
$seoDescription = 'Sistemas em produção: venda direta e MMN, B2B, ERP com NFS-e nacional, SaaS de certidões e agentes de IA, com operações no Brasil, Paraguai e Bolívia.';
$seoImage = $seoBase . '/imagens/Clientes.jpg';

$itemListElements = [];
foreach ($clientCases as $position => $case) {
    $item = [
        '@type' => 'ListItem',
        'position' => $position + 1,
        'name' => $case['name'],
        'description' => $case['summary'],
    ];
    if (!empty($case['url'])) {
        $item['url'] = $case['url'];
    }
    $itemListElements[] = $item;
}

$seoLdGraph = [
    '@context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'WebPage',
            'name' => $seoTitle,
            'description' => $seoDescription,
            'url' => $seoUrl,
            'isPartOf' => [
                '@type' => 'WebSite',
                'name' => 'Sistema Venda Direta',
                'url' => $seoBase . '/',
            ],
        ],
        [
            '@type' => 'ItemList',
            'name' => 'Cases de clientes',
            'itemListElement' => $itemListElements,
        ],
    ],
];
?>
<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title><?= htmlspecialchars($seoTitle, ENT_QUOTES, 'UTF-8') ?></title>
  <meta name="description" content="<?= htmlspecialchars($seoDescription, ENT_QUOTES, 'UTF-8') ?>" />
  <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1" />
  <meta name="theme-color" content="#004AAD" />
  <meta name="author" content="Sistema Venda Direta" />
  <meta name="referrer" content="strict-origin-when-cross-origin" />
  <link rel="canonical" href="<?= htmlspecialchars($seoUrl, ENT_QUOTES, 'UTF-8') ?>" />
  <link rel="icon" type="image/svg+xml" href="../favicon.svg" />
  <link rel="alternate icon" href="../favicon.ico" />
  <link rel="apple-touch-icon" sizes="180x180" href="../apple-touch-icon.png" />
  <link rel="alternate" hreflang="pt-BR" href="<?= htmlspecialchars($seoUrl, ENT_QUOTES, 'UTF-8') ?>" />
  <link rel="alternate" hreflang="x-default" href="<?= htmlspecialchars($seoUrl, ENT_QUOTES, 'UTF-8') ?>" />

  <meta property="og:locale" content="pt_BR" />
  <meta property="og:type" content="website" />
  <meta property="og:title" content="<?= htmlspecialchars($seoTitle, ENT_QUOTES, 'UTF-8') ?>" />
  <meta property="og:description" content="<?= htmlspecialchars($seoDescription, ENT_QUOTES, 'UTF-8') ?>" />
  <meta property="og:url" content="<?= htmlspecialchars($seoUrl, ENT_QUOTES, 'UTF-8') ?>" />
  <meta property="og:site_name" content="Sistema Venda Direta" />
  <meta property="og:image" content="<?= htmlspecialchars($seoImage, ENT_QUOTES, 'UTF-8') ?>" />
  <meta property="og:image:alt" content="Cases de clientes do Sistema Venda Direta" />
  <meta name="twitter:card" content="summary_large_image" />
  <meta name="twitter:title" content="<?= htmlspecialchars($seoTitle, ENT_QUOTES, 'UTF-8') ?>" />
  <meta name="twitter:description" content="<?= htmlspecialchars($seoDescription, ENT_QUOTES, 'UTF-8') ?>" />
  <meta name="twitter:image" content="<?= htmlspecialchars($seoImage, ENT_QUOTES, 'UTF-8') ?>" />
  <meta name="twitter:site" content="@sistemavendadireta" />

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&amp;family=Roboto:wght@300;400;500;700&amp;display=swap" />
  <?php $cssVersion = (string) @filemtime(__DIR__ . '/../css/site-tailwind.css'); ?>
  <link rel="stylesheet" href="../css/site-tailwind.css?v=<?= htmlspecialchars($cssVersion, ENT_QUOTES, 'UTF-8') ?>" />
  <link rel="stylesheet" href="../css/site-optimizations.css?v=<?= (string) @filemtime(__DIR__ . '/../css/site-optimizations.css') ?>" />
  <link rel="stylesheet" href="../css/styles.css?v=<?= htmlspecialchars($cssVersion, ENT_QUOTES, 'UTF-8') ?>" />

  <script type="application/ld+json">
<?= json_encode($seoLdGraph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) ?>

  </script>
  <?php include __DIR__ . '/../inc/analytics.php'; ?>
  <style>
    /* lateral de clientes (02/12/2026): acompanha a rolagem, o case da vez colorido e
       os outros em preto e branco; clique leva direto pro case. Classes proprias: o
       Tailwind do site e pre-compilado. */
    .cs-grade { display: block; }
    .cs-lado { position: sticky; top: var(--cs-topo, 74px); z-index: 30; margin: 0 -16px; padding: 8px 16px; background: rgba(0, 63, 145, .96); -webkit-backdrop-filter: blur(6px); backdrop-filter: blur(6px); border-bottom: 1px solid rgba(255, 255, 255, .12); }
    .cs-lado p { display: none; }
    .cs-lado ul { list-style: none; margin: 0; padding: 0; display: flex; gap: 8px; overflow-x: auto; scrollbar-width: none; }
    .cs-lado ul::-webkit-scrollbar { display: none; }
    .cs-lado li.sep { display: none; }
    .cs-lado a { display: flex; align-items: center; gap: 10px; flex: 0 0 auto; text-decoration: none; color: rgba(255, 255, 255, .7); border-radius: 12px; padding: 4px; transition: background .2s, color .2s; }
    .cs-lado .tile { display: grid; place-items: center; width: 44px; height: 44px; flex: 0 0 44px; border-radius: 10px; background: #fff; overflow: hidden; transition: filter .25s, opacity .25s, box-shadow .25s; }
    .cs-lado .tile.escuro { background: #0f172a; }
    .cs-lado .tile img { max-width: 36px; max-height: 30px; width: auto; height: auto; object-fit: contain; }
    .cs-lado .tile b { font: 800 .8rem/1 Montserrat, system-ui, sans-serif; color: #0f172a; }
    .cs-lado .nome { display: none; font-size: .86rem; font-weight: 600; line-height: 1.25; }
    .cs-lado.rolando a:not(.ativo) .tile { filter: grayscale(1); opacity: .45; }
    .cs-lado a.ativo { color: #fff; background: rgba(255, 255, 255, .12); }
    .cs-lado a.ativo .tile { box-shadow: 0 0 0 2px #fcd34d; }
    .cs-lado a:hover .tile { filter: none; opacity: 1; }
    .cs-lado a:focus-visible { outline: 2px solid #fcd34d; outline-offset: 2px; }
    .cs-casos > section { scroll-margin-top: calc(var(--cs-topo, 74px) + 76px); }
    @media (min-width: 1024px) {
      .cs-grade { display: grid; grid-template-columns: 250px minmax(0, 1fr); gap: 28px; align-items: start; }
      .cs-lado { top: calc(var(--cs-topo, 100px) + 16px); margin: 24px 0 0; padding: 12px; border: 1px solid rgba(255, 255, 255, .15); border-radius: 20px; background: rgba(255, 255, 255, .05); max-height: calc(100vh - var(--cs-topo, 100px) - 32px); overflow-y: auto; }
      .cs-lado p { display: block; margin: 2px 6px 10px; font-size: .68rem; letter-spacing: .16em; text-transform: uppercase; font-weight: 700; color: rgba(255, 255, 255, .6); }
      .cs-lado ul { display: grid; gap: 2px; overflow: visible; }
      .cs-lado li.sep { display: block; margin: 10px 6px 4px; font-size: .68rem; letter-spacing: .16em; text-transform: uppercase; font-weight: 700; color: rgba(255, 255, 255, .6); }
      .cs-lado a { padding: 5px 8px 5px 5px; }
      .cs-lado .tile { width: 40px; height: 40px; flex-basis: 40px; }
      .cs-lado .nome { display: block; }
      .cs-casos > section { scroll-margin-top: calc(var(--cs-topo, 100px) + 16px); }
    }
    @media (prefers-reduced-motion: reduce) { .cs-lado a, .cs-lado .tile { transition: none; } }
  </style>
</head>
<body class="bg-brand text-white antialiased font-[var(--font-body)] site-optimized">
  <a href="#conteudo" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-full focus:bg-white focus:px-4 focus:py-2 focus:font-semibold focus:text-brand">
    Pular para o conteúdo
  </a>

  <header class="sticky top-0 z-40 border-b border-white/10 bg-brand/95 backdrop-blur">
    <div class="mx-auto max-w-site px-4 sm:px-6">
      <nav class="flex items-center justify-between gap-4 py-3" aria-label="Menu principal">
        <a href="../" class="block" aria-label="Sistema Venda Direta">
          <img decoding="async"
            src="../imagens/Logo-Branco-1.webp"
            alt="Sistema Venda Direta"
            class="h-auto w-[165px] sm:w-[210px] lg:w-[260px]"
            width="1000"
            height="300"
          />
        </a>

        <ul class="hidden items-center gap-6 lg:flex">
          <li><a href="../" class="text-sm font-medium text-white/90 hover:text-white">Site principal</a></li>
          <li><a href="../inteligencia-artificial/" class="text-sm font-medium text-white/90 hover:text-white">IA para MMN</a></li>
          <li><a href="./" class="rounded-md bg-white/15 px-3 py-2 text-sm font-medium">Cases</a></li>
          <li><a href="../blog/" class="text-sm font-medium text-white/90 hover:text-white">Blog</a></li>
        </ul>

        <a href="../#contato" class="hidden rounded-full border border-white/70 px-4 py-2 text-sm font-medium transition hover:bg-white/10 md:inline-flex">
          Solicite um Orçamento
        </a>
      </nav>
    </div>
  </header>

  <main id="conteudo" class="mx-auto max-w-site px-4 sm:px-6">
    <section class="py-10">
      <p class="text-xs font-semibold uppercase tracking-[0.22em] text-white/70">Cases de clientes</p>
      <h1 class="mt-3 font-[var(--font-heading)] text-3xl font-semibold leading-tight sm:text-4xl">
        Sistemas em produção desenvolvidos pela Sistema Venda Direta
      </h1>
      <div class="mt-3 h-1 w-[72px] rounded-full bg-white"></div>
      <p class="mt-4 max-w-3xl text-base leading-relaxed text-white/90">
        Venda direta e MMN, e-commerce, ERP, SaaS e IA aplicada. Cada operação tem sua própria regra de negócio —
        moeda, idioma, documento fiscal, plano de comissões, integração — e abaixo está o que foi entregue em cada uma,
        sem generalização, com o escopo real de cada projeto.
      </p>
      <?php /* numeros do grupo, os mesmos publicados em coderush.com.br (26/11/2026) */ ?>
      <div class="mt-6 grid max-w-3xl gap-3 sm:grid-cols-3">
        <div class="rounded-2xl border border-white/20 bg-white/5 px-4 py-3">
          <p class="font-[var(--font-heading)] text-2xl font-semibold">+40</p>
          <p class="mt-1 text-sm text-white/80">projetos entregues pelo grupo nos últimos anos</p>
        </div>
        <div class="rounded-2xl border border-white/20 bg-white/5 px-4 py-3">
          <p class="font-[var(--font-heading)] text-2xl font-semibold">+24</p>
          <p class="mt-1 text-sm text-white/80">anos de experiência da equipe</p>
        </div>
        <div class="rounded-2xl border border-white/20 bg-white/5 px-4 py-3">
          <p class="font-[var(--font-heading)] text-2xl font-semibold">5</p>
          <p class="mt-1 text-sm text-white/80">países com operação de cliente</p>
        </div>
      </div>
    </section>

    <?php
    // um item da lateral: logo pequeno (ou iniciais) + nome
    $itemLado = static function (array $case): string {
        $nome = htmlspecialchars($case['name'], ENT_QUOTES, 'UTF-8');
        $slug = htmlspecialchars($case['slug'], ENT_QUOTES, 'UTF-8');
        $escuro = ($case['logoBg'] ?? '') === 'escuro' ? ' escuro' : '';
        if (!empty($case['logoFallback'])) {
            $arq = (!empty($case['logo']) && is_file(__DIR__ . '/../' . $case['logo'])) ? $case['logo'] : $case['logoFallback'];
            $marca = '<img src="../' . htmlspecialchars($arq, ENT_QUOTES, 'UTF-8') . '" alt="" loading="lazy" decoding="async" />';
        } else {
            $ini = mb_strtoupper(mb_substr(preg_replace('/[^\p{L}\p{N} ]/u', '', $case['name']), 0, 1));
            $marca = '<b>' . htmlspecialchars($ini, ENT_QUOTES, 'UTF-8') . '</b>';
        }
        return '<li><a href="#' . $slug . '" data-case="' . $slug . '" title="' . $nome . '"><span class="tile' . $escuro . '">' . $marca
            . '</span><span class="nome">' . $nome . '</span></a></li>';
    };
    ?>
    <div class="cs-grade">
      <nav class="cs-lado" aria-label="Clientes">
        <p>Clientes</p>
        <ul>
          <?php foreach ($clientCases as $case) { echo $itemLado($case); } ?>
          <?php if (!empty($devCases)): ?>
          <li class="sep" aria-hidden="true">Em desenvolvimento</li>
          <?php foreach ($devCases as $case) { echo $itemLado($case); } ?>
          <?php endif; ?>
        </ul>
      </nav>
      <div class="cs-casos">
    <?php foreach ($clientCases as $case): ?>
<?php include __DIR__ . '/../inc/case-card.php'; ?>
    <?php endforeach; ?>

    <?php /* 26/11/2026: produto em desenvolvimento NAO vai junto dos sistemas em producao
             (briefing do usuario) — secao propria, com selo de prova de conceito. */ ?>
    <?php if (!empty($devCases)): ?>
      <section id="em-desenvolvimento" class="scroll-mt-28" style="padding-top:3rem;padding-bottom:.5rem">
        <p class="text-xs font-semibold uppercase tracking-[0.22em] text-white/70">Inovação</p>
        <h2 class="mt-3 font-[var(--font-heading)] text-2xl font-semibold leading-tight sm:text-3xl">Produtos em desenvolvimento e inovação aplicada</h2>
        <div class="mt-3 h-1 w-[72px] rounded-full bg-white"></div>
        <p class="mt-4 max-w-3xl text-base leading-relaxed text-white/90">
          Projetos que ainda não estão em produção: protótipos funcionais em que aplicamos IA a problemas reais de operação.
        </p>
      </section>
      <?php foreach ($devCases as $case): ?>
<?php include __DIR__ . '/../inc/case-card.php'; ?>
      <?php endforeach; ?>
    <?php endif; ?>
      </div>
    </div>

    <section class="py-10">
      <div class="rounded-[30px] border border-white/30 bg-white/[0.08] p-6 text-center sm:p-8">
        <h2 class="font-[var(--font-heading)] text-2xl font-semibold sm:text-3xl">Sua operação tem uma regra que nenhum sistema pronto atende?</h2>
        <p class="mx-auto mt-3 max-w-2xl text-base leading-relaxed text-white/90">
          Moeda local, documento fiscal por país, plano de comissões próprio, forma de entrega combinada.
          É exatamente aí que a plataforma é ajustada ao seu negócio.
        </p>
        <a href="../#contato" class="mt-6 inline-flex rounded-full border border-white/70 px-6 py-3 text-sm font-semibold uppercase tracking-wide hover:bg-white/10">
          Solicite um Orçamento
        </a>
      </div>
    </section>
  </main>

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
          <p class="text-sm text-white/90">Atendimento: Rua Oscar Gomes Cardim, 161 — Vila Cordeiro, São Paulo/SP</p>
        </div>

        <div class="space-y-3">
          <h4 class="font-[var(--font-heading)] text-lg font-semibold">Institucional</h4>
          <nav class="grid gap-2 text-sm text-white/90" aria-label="Menu institucional">
            <a href="../" class="hover:underline">Sistema Venda Direta</a>
            <a href="../wordpress/" class="hover:underline">WordPress</a>
            <a href="../simulador/" class="hover:underline">Simulador de plano</a>
            <a href="../inteligencia-artificial/" class="hover:underline">Multinível com IA</a>
            <a href="./" class="hover:underline">Cases</a>
            <a href="../blog/" class="hover:underline">Blog</a>
          </nav>
        </div>

        <div class="space-y-4">
          <h4 class="font-[var(--font-heading)] text-lg font-semibold">Desenvolvendo sistemas desde 2002</h4>
          <a href="../#contato" class="inline-flex rounded-full border border-white/70 px-5 py-2.5 text-sm font-semibold uppercase tracking-wide hover:bg-white/10">
            Solicite um Orçamento
          </a>
          <div class="flex items-center gap-3">
            <a href="https://facebook.com/sistemavendadireta" target="_blank" rel="noopener noreferrer" aria-label="Facebook" class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-[#3b5998] text-sm font-bold">f</a>
            <a href="https://www.youtube.com/@andregomes8954" target="_blank" rel="noopener noreferrer" aria-label="YouTube" class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-[#cd201f] text-sm font-bold">▶</a>
          </div>
        </div>
      </div>

      <div class="mt-8 border-t border-white/15 pt-4 text-xs text-white/70">
        © Sistema Venda Direta - Todos os direitos reservados.
      </div>
    </div>
    <div class="mx-auto max-w-site px-4 pb-6 sm:px-6" style="font-size:12px;color:rgba(255,255,255,.75)"><a href="/privacidade/" style="color:inherit;text-decoration:underline">Política de Privacidade</a></div>
  </footer>

  <?php /* 10/12/2026: so o icone do WhatsApp (usuario: "coloca so um icone"). data-cta mantem o botao "flutuante" no rastreio */ ?>
  <a href="https://wa.me/+5511994566726" target="_blank" rel="noopener noreferrer" aria-label="Falar no WhatsApp" data-cta="flutuante" class="svd-zap-flutua"><svg viewBox="0 0 24 24" width="30" height="30" aria-hidden="true" focusable="false" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413z"/></svg></a>
  <script>
    (function () {
      var lado = document.querySelector(".cs-lado");
      if (!lado || !("IntersectionObserver" in window)) return;
      var header = document.querySelector("header.sticky");
      function topo() { document.documentElement.style.setProperty("--cs-topo", (header ? header.offsetHeight : 74) + "px"); }
      topo(); window.addEventListener("resize", topo);
      var links = {}, ativo = null, lista = lado.querySelector("ul");
      lado.querySelectorAll("a[data-case]").forEach(function (a) { links[a.getAttribute("data-case")] = a; });
      function marcar(slug) {
        if (slug === ativo) return;
        ativo = slug;
        lado.classList.toggle("rolando", !!slug);
        Object.keys(links).forEach(function (k) {
          links[k].classList.toggle("ativo", k === slug);
          if (k === slug) links[k].setAttribute("aria-current", "true"); else links[k].removeAttribute("aria-current");
        });
        var a = slug && links[slug];
        if (!a) return;
        // mantem o da vez visivel dentro da lateral (sem rolar a pagina)
        if (getComputedStyle(lista).display === "flex") lista.scrollLeft = a.offsetLeft - lista.clientWidth / 2 + a.offsetWidth / 2;
        else if (a.offsetTop < lado.scrollTop || a.offsetTop + a.offsetHeight > lado.scrollTop + lado.clientHeight) lado.scrollTop = a.offsetTop - lado.clientHeight / 2;
      }
      var vis = {};
      var io = new IntersectionObserver(function (es) {
        es.forEach(function (e) { vis[e.target.id] = e.isIntersecting; });
        var da = Object.keys(links).filter(function (k) { return vis[k]; })[0] || null;
        marcar(da);
      }, { rootMargin: "-35% 0px -60% 0px" });
      Object.keys(links).forEach(function (k) { var sec = document.getElementById(k); if (sec) io.observe(sec); });
      lado.addEventListener("click", function (ev) {
        var a = ev.target.closest && ev.target.closest("a[data-case]");
        if (!a) return;
        var sec = document.getElementById(a.getAttribute("data-case"));
        if (!sec) return;
        ev.preventDefault();
        var suave = !(window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches);
        sec.scrollIntoView({ behavior: suave ? "smooth" : "auto", block: "start" });
        history.replaceState(null, "", "#" + a.getAttribute("data-case"));
        if (typeof window.gtag === "function") window.gtag("event", "cases_lateral", { case: a.getAttribute("data-case") });
      });
    })();
  </script>
  <?php $zapOrigem = 'cases'; include __DIR__ . '/../inc/zap-tracking.php'; ?>
</body>
</html>
