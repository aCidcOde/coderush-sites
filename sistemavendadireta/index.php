<?php
declare(strict_types=1);

require_once __DIR__ . '/inc/promo.php';   // DEMO_URL do hero + calendario do modal
require_once __DIR__ . '/inc/conversa-ia.php'; // "Abrir no ChatGPT/Claude" do topo (03/12/2026)

$mailStatus = $_GET['mail'] ?? '';
$mailStatus = in_array($mailStatus, ['ok', 'erro'], true) ? $mailStatus : '';

$scriptDir = dirname($_SERVER['SCRIPT_NAME'] ?? '/');
$scriptDir = str_replace('\\', '/', is_string($scriptDir) ? $scriptDir : '/');
$contactRedirect = ($scriptDir === '/' || $scriptDir === '') ? '/' : rtrim($scriptDir, '/') . '/';

$seoBase = 'https://sistemavendadireta.com.br';
$seoUrl = $seoBase . '/';

/*
 * Modal da promocao — 16/11/2026: le o calendario de inc/promo.php (nome, selo,
 * prazo, slug e precos). Antes tinha tudo cravado, inclusive "Promocao 10 Anos"
 * e prazo 31/08 — e por isso saiu do ar sozinho em 31/08 e ninguem percebeu.
 *
 * DESLIGADO de proposito. Abre por cima do conteudo 2,2 s depois da chegada; no
 * celular, e o tipo de pop-up que o Google rebaixa em pagina vinda da busca — e
 * esta home e a principal porta organica. Em agosto: 102 aberturas, 9 cliques.
 * Religar = true (ele se desliga sozinho quando a promocao vigente vence).
 */
$promoModalLigado = false;
$promoModal = [
    'from' => 'R$ ' . number_format(PROMO_INSTALL_DE, 0, ',', '.'),
    'to' => 'R$ ' . number_format(PROMO_INSTALL_PARCELADO, 0, ',', '.'),
    'cash' => 'R$ ' . number_format(PROMO_INSTALL_AVISTA, 0, ',', '.'),
    'deadline' => PROMO_DEADLINE,
];
$promoModalDeadline = new DateTimeImmutable($promoModal['deadline'] . ' 23:59:59', new DateTimeZone('America/Sao_Paulo'));
$promoModalActive = $promoModalLigado
    && new DateTimeImmutable('now', new DateTimeZone('America/Sao_Paulo')) <= $promoModalDeadline;
$promoModalDeadlineLabel = $promoModalDeadline->format('d/m/Y');
// Esta home carrega 711 impressoes organicas em 90 dias e rankeia entre a 1a e a
// 3a posicao pras buscas comerciais do nicho — e levava 10 cliques. O title ja
// tinha os termos; o que nao havia era motivo pra clicar. A description antiga
// era lista de recurso terminando em "ecossistema CodeRush no Brasil", jargao
// interno que desperdicava a posicao mais memoravel do snippet.
// Agora: prova (10 anos, paises reais) e diferencial (pronto pra operar).
// 11/12/2026: o title abre com a marca e com venda direta. A home disputava os
// termos de MMN com a /sistema-mmn/ (19 buscas em comum em 90 dias) e ficava na
// 2a pagina neles; quem traz clique pra ca e "sistema venda direta" (posicao 3,9).
// Os termos de MMN ficam com a /sistema-mmn/.
$seoTitle = 'Sistema Venda Direta: sistema para venda direta e MMN há 10 anos';
$seoDescription = 'Sistema MMN pronto para operar: rede binária e unilevel, escritório do consultor, '
    . 'loja e financeiro integrados. Clientes no Brasil, Paraguai e Bolívia.';
$seoOgImage = $seoBase . '/imagens/og-sistema-venda-direta.jpg';
$seoLogo = $seoBase . '/wp-content/uploads/2023/04/Logo-Azul-004AAD-1.png';

$faqPairs = [
    [
        'JÁ POSSUO UM SISTEMA, POSSO MIGRAR OS DADOS?',
        'Sim, podemos fazer a migração dos dados do seu antigo sistema, desde que tenhamos acesso a eles de forma organizada.',
    ],
    [
        'JÁ TENHO UM SITE, POSSO USAR O SISTEMA VENDA DIRETA JUNTO COM MEU SITE, NO MESMO DOMÍNIO?',
        'Pode sim, criamos um sub-domínio dentro do seu site, ficando por exemplo: painel.seusite.com.br. Basta nos informar depois da compra que deseja usar um domínio já existente.',
    ],
    [
        'JÁ TENHO UM PLANO DE NEGÓCIOS, É POSSÍVEL USÁ-LO?',
        'Sim, a instalação contempla a parametrização do seu plano de negócios.',
    ],
    [
        'COMO EU VOU ADMINISTRAR O SISTEMA?',
        'O sistema possui um painel administrativo com diversos relatórios financeiros e podemos customizar diversos modelos à necessidade apresentada.',
    ],
    [
        'QUAL É A TECNOLOGIA USADA NO SISTEMA?',
        'O sistema Venda Direta foi desenvolvido em PHP com banco MySQL. A solução é hospedada em infraestrutura dedicada (Linux, nginx) nos EUA, com atualizações de runtime alinhadas ao ciclo de manutenção do projeto.',
    ],
    [
        'ALÉM DA MENSALIDADE, EXISTE OUTROS CUSTOS?',
        'Não temos taxas extras, poderá existir cobranças novas na medida em que o cliente peça novas funcionalidades, para isso existirá um acordo prévio.',
    ],
    [
        'TEM INTEGRAÇÃO COM ERP?',
        'Nosso sistema de venda direta tem uma ótima flexibilidade para integrações, hoje temos um parceiro que é o Bling (sistema de gestão que descomplica o seu negócio), mas podemos integrar com o seu ERP.',
    ],
    [
        'POSSO USAR MINHA MARCA E MEU DOMÍNIO?',
        'Sim, um dos diferenciais deste sistema para venda direta é exatamente você utilizar o sistema personalizado com a marca de sua empresa.',
    ],
    [
        'COMO FUNCIONA O ASSISTENTE DE IA?',
        'É um assistente dentro do escritório virtual que ajuda o consultor a consultar as próprias informações — pedidos, pontos e rede — e a entender as regras do plano em linguagem simples. O acesso respeita a conta e as permissões de cada usuário, e alterações e decisões financeiras continuam nos fluxos autorizados do sistema. Escopo e disponibilidade são definidos em cada implantação.',
    ],
    [
        'COMO É FEITO O SUPORTE',
        'Pelo WhatsApp e telefone com a nossa equipe — e 24 horas por dia com um agente de IA ligado no servidor do seu sistema, com permissões de suporte.',
    ],
];

$faqMainEntity = [];
foreach ($faqPairs as $pair) {
    $faqMainEntity[] = [
        '@type' => 'Question',
        'name' => $pair[0],
        'acceptedAnswer' => [
            '@type' => 'Answer',
            'text' => $pair[1],
        ],
    ];
}

// 26/11/2026, pedido do usuario: "procure os logos e ponha eles, so o texto fica ruim".
// Logos capturados do cabecalho do site de cada marca e convertidos pra branco
// monocromatico (faixa azul, mesmo peso visual pra todos) — imagens/integracoes/.
// 'icone': a marca so existe como simbolo (Simple Icons) e vai com o nome do lado.
// Sem arquivo (Jadlog, Pepipost — site nao entregou logo), fica so o nome.
$integrationPartners = [
    ['name' => 'PayPal', 'icone' => 'imagens/integracoes/paypal.svg'],
    ['name' => 'Mercado Pago', 'icone' => 'imagens/integracoes/mercado-pago.svg'],
    ['name' => 'DocuSign', 'logo' => 'imagens/integracoes/docusign.webp'],
    ['name' => 'Twilio', 'logo' => 'imagens/integracoes/twilio.webp'],
    ['name' => 'SendGrid', 'logo' => 'imagens/integracoes/sendgrid.webp'],
    ['name' => 'RD Station', 'logo' => 'imagens/integracoes/rd-station.webp'],
    ['name' => 'Itaú', 'logo' => 'imagens/integracoes/itau.webp'],
    ['name' => 'Bling', 'logo' => 'imagens/integracoes/bling.webp'],
    ['name' => 'Cielo', 'logo' => 'imagens/integracoes/cielo.webp'],
    ['name' => 'Nuvemshop', 'logo' => 'imagens/integracoes/nuvemshop.webp'],
    ['name' => 'Asaas', 'logo' => 'imagens/integracoes/asaas.webp'],
    ['name' => 'Pagar.me', 'logo' => 'imagens/integracoes/pagar-me.webp'],
    ['name' => 'Getnet', 'logo' => 'imagens/integracoes/getnet.webp'],
    ['name' => 'Melhor Envio', 'logo' => 'imagens/integracoes/melhor-envio.webp'],
    ['name' => 'Pepipost'],
    ['name' => 'D4Sign', 'logo' => 'imagens/integracoes/d4sign.webp'],
    ['name' => 'Jadlog'],
    ['name' => 'Efí (Gerencianet)', 'logo' => 'imagens/integracoes/gerencianet.webp'],
    ['name' => 'Rede', 'logo' => 'imagens/integracoes/rede.webp'],
    ['name' => 'PagSeguro', 'icone' => 'imagens/integracoes/pagseguro.svg'],
];
$integrationPartnersTop = array_slice($integrationPartners, 0, (int) ceil(count($integrationPartners) / 2));
$integrationPartnersBottom = array_slice($integrationPartners, (int) ceil(count($integrationPartners) / 2));

/** Um item da faixa de integracoes: logo, icone + nome, ou so o nome. A copia
    duplicada do carrossel (repetir=true) sai sem texto alternativo pra leitor de tela. */
function integrationChip(array $partner, bool $repetir): void
{
    $nome = htmlspecialchars($partner['name'], ENT_QUOTES, 'UTF-8');
    $oculto = $repetir ? ' aria-hidden="true"' : '';
    $alt = $repetir ? '' : $nome;
    if (!empty($partner['logo'])) {
        echo '<span class="integration-name integration-logo"' . $oculto . ' title="' . $nome . '"><img src="'
            . htmlspecialchars($partner['logo'], ENT_QUOTES, 'UTF-8') . '" alt="' . $alt . '" height="28" loading="lazy" decoding="async" /></span>';
        return;
    }
    if (!empty($partner['icone'])) {
        echo '<span class="integration-name integration-logo"' . $oculto . '><img class="integration-icone" src="'
            . htmlspecialchars($partner['icone'], ENT_QUOTES, 'UTF-8') . '" alt="" width="22" height="22" loading="lazy" decoding="async" />'
            . $nome . '</span>';
        return;
    }
    echo '<span class="integration-name"' . $oculto . '>' . $nome . '</span>';
}

$clientCompanies = [
    ['name' => 'Maua Bank S/A'],
    ['name' => 'Game Station'],
    ['name' => 'Aze Games'],
    ['name' => 'Boliche Game Station'],
    ['name' => 'Bolix Boliche'],
    ['name' => 'SP Diversoes'],
    ['name' => 'Telsan'],
    ['name' => 'Moda do Chef'],
    ['name' => 'Top Game'],
    ['name' => 'Journey Bike'],
    ['name' => 'HB Billions'],
    ['name' => 'Ecotrend'],
    ['name' => 'Elibell'],
    ['name' => 'Organofoods'],
    ['name' => 'Science Life World'],
    ['name' => 'Emergency Doc Imob'],
    ['name' => 'Haiflex'],
    ['name' => 'Beoom+'],
    ['name' => 'Sushitop'],
    ['name' => 'Econ'],
    ['name' => 'Uzi Natural Health'],
    ['name' => 'Moove'],
    ['name' => 'Clean Bit'],
    ['name' => 'XLR Invest'],
    ['name' => 'Protech Nutritional'],
    ['name' => "New Professional's"],
    ['name' => 'ForOne'],
    // 26/11/2026: nomes que estavam em coderush.com.br e nos cases, mas faltavam aqui.
    // BBom ficou de fora de proposito (ver historico) ate o usuario confirmar.
    ['name' => 'AVIG 360'],
    ['name' => 'Velaro Alianças'],
    ['name' => 'Henovar Energy'],
    ['name' => 'RAASA Advogados'],
    ['name' => 'Top Pericias'],
    ['name' => 'Lojas Leader'],
    ['name' => 'Retech Engenharia'],
    ['name' => 'Sublimity'],
    ['name' => 'Isy Sistemas'],
    ['name' => 'BFR Intelligence'],
    ['name' => 'Wellby'],
];

$clientCases = array_values(array_filter(
    require __DIR__ . '/inc/cases.php',
    static fn (array $case): bool => empty($case['hidden']) && !empty($case['featured'])
));
// mesma ordem de /cases/: do mais novo pro mais velho ('desde', AAAA-MM)
usort($clientCases, static fn (array $a, array $b): int => strcmp($b['desde'] ?? '0000-00', $a['desde'] ?? '0000-00'));
$clientCompaniesTop = array_slice($clientCompanies, 0, (int) ceil(count($clientCompanies) / 2));
$clientCompaniesBottom = array_slice($clientCompanies, (int) ceil(count($clientCompanies) / 2));

$seoLdGraph = [
    '@context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'Organization',
            '@id' => $seoUrl . '#organization',
            'name' => 'Sistema Venda Direta',
            'url' => $seoUrl,
            // 09/12/2026: CNPJ (nome fantasia, nunca a razao social — usuario). A sede
            // do CNPJ e Barueri/SP; o PostalAddress abaixo e o endereco de atendimento.
            'taxID' => '23.775.966/0001-04',
            'logo' => [
                '@type' => 'ImageObject',
                'url' => $seoLogo,
            ],
            'areaServed' => 'Brasil',
            'parentOrganization' => [
                '@type' => 'Organization',
                'name' => 'CodeRush',
                'url' => 'https://coderush.com.br/',
            ],
            'sameAs' => [
                'https://facebook.com/sistemavendadireta',
                'https://www.youtube.com/@andregomes8954',
                'https://coderush.com.br/',
            ],
            // Endereco fisico entrou em 14/09/2026 — antes o site nao tinha
            // nenhum. Nao e formalidade: para software B2B de ticket alto, o
            // Google trata endereco e telefone verificaveis como sinal de que
            // existe empresa atras da pagina. Quem compara fornecedor tambem
            // procura isso antes de assinar.
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => 'Rua Oscar Gomes Cardim, 161',
                'addressLocality' => 'São Paulo',
                'addressRegion' => 'SP',
                'postalCode' => '04580-040',
                'addressCountry' => 'BR',
            ],
            'contactPoint' => [
                '@type' => 'ContactPoint',
                'contactType' => 'sales',
                'telephone' => '+55-11-99456-6726',
                'email' => 'contato@sistemavendadireta.com.br',
                'areaServed' => 'BR',
                'availableLanguage' => ['Portuguese', 'Spanish'],
            ],
        ],
        [
            '@type' => 'WebSite',
            '@id' => $seoUrl . '#website',
            'url' => $seoUrl,
            'name' => 'Sistema Venda Direta',
            'publisher' => ['@id' => $seoUrl . '#organization'],
        ],
        [
            '@type' => 'WebPage',
            '@id' => $seoUrl . '#webpage',
            'url' => $seoUrl,
            'name' => $seoTitle,
            'description' => $seoDescription,
            'inLanguage' => 'pt-BR',
            'isPartOf' => ['@id' => $seoUrl . '#website'],
        ],
        [
            '@type' => 'FAQPage',
            'mainEntity' => $faqMainEntity,
        ],
    ],
];
?>
<!doctype html>
<!--
/*
[Modulo Landing Page Comercial SVD]
@Author: André Gomes ( @acidcode )
@since 2026-02-06
Landing page publica reescrita em Tailwind, sem dependencias de WordPress, com foco em SEO e performance.
*/
-->
<html lang="pt-BR">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title><?= htmlspecialchars($seoTitle, ENT_QUOTES, 'UTF-8') ?></title>
  <meta name="description" content="<?= htmlspecialchars($seoDescription, ENT_QUOTES, 'UTF-8') ?>" />
  <meta name="keywords" content="Sistema Venda Direta, MMN, marketing multinível, vendas diretas, plano binário, unilevel, loja virtual, gateway de pagamento, ERP, Brasil" />
  <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1" />
  <meta name="theme-color" content="#004AAD" />
  <meta name="author" content="Sistema Venda Direta" />
  <meta name="referrer" content="strict-origin-when-cross-origin" />
  <link rel="canonical" href="<?= htmlspecialchars($seoUrl, ENT_QUOTES, 'UTF-8') ?>" />
  <link rel="icon" type="image/svg+xml" href="favicon.svg" />
  <link rel="alternate icon" href="favicon.ico" />
  <link rel="apple-touch-icon" sizes="180x180" href="apple-touch-icon.png" />
  <link rel="alternate" hreflang="pt-BR" href="<?= htmlspecialchars($seoUrl, ENT_QUOTES, 'UTF-8') ?>" />
  <link rel="alternate" hreflang="x-default" href="<?= htmlspecialchars($seoUrl, ENT_QUOTES, 'UTF-8') ?>" />

  <meta property="og:locale" content="pt_BR" />
  <meta property="og:type" content="website" />
  <meta property="og:title" content="<?= htmlspecialchars($seoTitle, ENT_QUOTES, 'UTF-8') ?>" />
  <meta property="og:description" content="<?= htmlspecialchars($seoDescription, ENT_QUOTES, 'UTF-8') ?>" />
  <meta property="og:url" content="<?= htmlspecialchars($seoUrl, ENT_QUOTES, 'UTF-8') ?>" />
  <meta property="og:site_name" content="Sistema Venda Direta" />
  <meta property="og:image" content="<?= htmlspecialchars($seoOgImage, ENT_QUOTES, 'UTF-8') ?>" />
  <meta property="og:image:alt" content="<?= htmlspecialchars($seoTitle, ENT_QUOTES, 'UTF-8') ?>" />
  <meta property="og:image:width" content="1200" />
  <meta property="og:image:height" content="630" />
  <meta property="og:image:type" content="image/jpeg" />
  <meta name="twitter:card" content="summary_large_image" />
  <meta name="twitter:title" content="<?= htmlspecialchars($seoTitle, ENT_QUOTES, 'UTF-8') ?>" />
  <meta name="twitter:description" content="<?= htmlspecialchars($seoDescription, ENT_QUOTES, 'UTF-8') ?>" />
  <meta name="twitter:image" content="<?= htmlspecialchars($seoOgImage, ENT_QUOTES, 'UTF-8') ?>" />
  <meta name="twitter:site" content="@sistemavendadireta" />

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&amp;family=Roboto:wght@300;400;500;700&amp;family=Roboto+Slab:wght@400;600&amp;display=swap" />
  <link rel="stylesheet" href="css/site-tailwind.css?v=<?= filemtime(__DIR__ . '/css/site-tailwind.css') ?>" />
  <link rel="stylesheet" href="css/site-optimizations.css?v=<?= filemtime(__DIR__ . '/css/site-optimizations.css') ?>" />
  <link rel="stylesheet" href="css/styles.css?v=<?= filemtime(__DIR__ . '/css/styles.css') ?>" />
  <style>
    /* selo "Novo" do simulador guiado (02/12/2026) */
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
    /* cartao das operacoes no ar (04/12/2026) */
    .op-card{display:flex;flex-direction:column;border:1px solid rgba(255,255,255,.2);background:rgba(255,255,255,.05);border-radius:20px;overflow:hidden}
    .op-logo{display:flex;align-items:center;justify-content:center;min-height:148px;padding:26px 24px;background:#fff}
    .op-logo.escuro{background:#0f172a}
    .op-logo img{display:block;width:auto;height:auto;max-height:96px;max-width:min(100%,340px);object-fit:contain}
    .op-corpo{display:flex;flex-direction:column;flex:1;padding:20px 22px 22px}
    .op-nome{margin:0;font-family:var(--font-heading,Montserrat),system-ui,sans-serif;font-weight:700;font-size:1.4rem;line-height:1.25}
    .op-seg{margin:6px 0 0;font-size:.88rem;font-weight:600;line-height:1.45;color:#fcd34d}
    .op-resumo{margin:12px 0 0;font-size:.98rem;line-height:1.65;color:rgba(255,255,255,.9)}
    .op-lista{display:grid;gap:10px;margin:16px 0 0;padding:16px 0 0;list-style:none;border-top:1px solid rgba(255,255,255,.15)}
    .op-lista li{display:flex;align-items:flex-start;gap:10px;font-size:.95rem;line-height:1.5;color:rgba(255,255,255,.92)}
    .op-lista svg{flex:0 0 18px;width:18px;height:18px;margin-top:2px;color:#fcd34d}
    .op-acao{margin-top:auto;padding-top:20px}
    .op-btn{display:flex;align-items:center;justify-content:center;padding:11px 20px;border:1px solid rgba(255,255,255,.7);border-radius:999px;color:#fff;text-decoration:none;
      font-weight:600;font-size:.85rem;letter-spacing:.04em;text-transform:uppercase;transition:background .15s}
    .op-btn:hover{background:rgba(255,255,255,.1)}
    .op-btn:focus-visible{outline:3px solid #fcd34d;outline-offset:2px}
    @media (max-width:640px){.op-logo{min-height:128px;padding:22px 18px}.op-logo img{max-height:84px}.op-corpo{padding:18px 18px 20px}}
  </style>

  <script type="application/ld+json"><?= json_encode($seoLdGraph, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
  <?php include __DIR__ . '/inc/analytics.php'; ?>
</head>
<body class="bg-brand text-white antialiased font-[var(--font-body)] site-optimized">
  <a href="#conteudo" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-full focus:bg-white focus:px-4 focus:py-2 focus:text-brand focus:font-semibold">
    Pular para o conteúdo
  </a>

  <header id="site-header" class="sticky top-0 z-40 border-b border-white/10 bg-brand/95 backdrop-blur">
    <div class="mx-auto max-w-site px-4 sm:px-6">
      <nav class="flex items-center justify-between gap-4 py-3" aria-label="Menu principal">
        <a href="/" class="block" aria-label="Sistema Venda Direta">
          <img decoding="async"
            src="imagens/Logo-Branco-1.webp"
            alt="Sistema Venda Direta"
            class="h-auto w-[165px] sm:w-[210px] lg:w-[260px]"
            width="1000"
            height="300"
          />
        </a>

        <ul class="hidden items-center gap-6 lg:flex">
          <li><a href="#funcionalidades" class="whitespace-nowrap rounded-md bg-white/15 px-3 py-2 text-sm font-medium">Funcionalidades</a></li>
          <li><a href="sistema-mmn/" class="whitespace-nowrap text-sm font-medium text-white/90 hover:text-white">Sistema MMN</a></li>
          <li><a href="simulador/" class="inline-flex items-center gap-2 whitespace-nowrap text-sm font-semibold text-white hover:text-amber-200">Simulador <span class="svd-novo">Novo</span></a></li>
          <li><a href="cases/" class="whitespace-nowrap text-sm font-medium text-white/90 hover:text-white">Cases</a></li>
        </ul>

        <a href="#contato" class="hidden rounded-full border border-white/70 px-4 py-2 text-sm font-medium transition hover:bg-white/10 md:inline-flex">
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
            <a href="#funcionalidades" class="rounded-lg border border-white/20 bg-white/5 px-3 py-2">Funcionalidades</a>
            <a href="simulador/" class="flex items-center justify-between rounded-lg border border-amber-300/50 bg-amber-400/10 px-3 py-2 font-semibold">Simulador de plano <span class="svd-novo">Novo</span></a>
            <a href="#porque" class="rounded-lg border border-white/20 bg-white/5 px-3 py-2">Porque</a>
            <a href="#vantagens" class="rounded-lg border border-white/20 bg-white/5 px-3 py-2">Vantagens</a>
            <a href="#desenvolvimento-ia" class="rounded-lg border border-white/20 bg-white/5 px-3 py-2">Desenvolvimento com IA</a>
            <a href="cases/" class="rounded-lg border border-white/20 bg-white/5 px-3 py-2">Cases</a>
            <a href="sistema-mmn/" class="rounded-lg border border-white/20 bg-white/5 px-3 py-2">Sistema MMN</a>
          <a href="#clientes" class="rounded-lg border border-white/20 bg-white/5 px-3 py-2">Clientes</a>
            <a href="#contato" class="rounded-lg border border-white/65 px-3 py-2 text-center font-semibold">Orçamento</a>
          </div>
        </details>
      </div>
    </div>
  </header>

  <main id="conteudo" class="mx-auto max-w-site px-4 sm:px-6">
    <section id="secao1" class="grid items-center gap-6 py-8 md:py-10 lg:grid-cols-2 lg:gap-10">
      <div class="space-y-5">
        <?php /* 23/11/2026: o H1 fica como esta — a home e top 3 organico em "sistema
                 venda direta" e mexer nele arrisca a posicao. Muda o que vem embaixo:
                 a lista solta ("Sistema, Escritorio Virtual, Administrador... Matrizes
                 de todos os tipos") virou frase de beneficio, e o selo da promocao
                 vigente entra acima do titulo (some sozinho quando ela acaba). */ ?>
        <?php if (promoAtiva()): ?>
        <p class="inline-flex rounded-full border border-amber-300/50 bg-amber-400/15 px-3 py-1 text-xs font-bold uppercase tracking-[0.18em] text-amber-200">
          <?= htmlspecialchars(PROMO_SELO, ENT_QUOTES, 'UTF-8') ?>
        </p>
        <?php endif; ?>
        <h1 class="font-[var(--font-heading)] text-3xl font-bold leading-[1.15] sm:text-4xl lg:text-[40px]">
          Sistema completo de marketing<br />
          multinível e venda direta
        </h1>
        <p class="max-w-[620px] text-base leading-relaxed text-white/90 sm:text-lg">
          Loja virtual, escritório do consultor, rede e comissões no mesmo sistema — em português, espanhol e inglês,
          com real, dólar e euro. Agora com <a href="#assistente-ia" class="font-semibold text-amber-200 underline decoration-amber-300/50 underline-offset-4 hover:text-white">assistente de IA no escritório virtual</a> e <a href="#suporte-ia" class="font-semibold text-amber-200 underline decoration-amber-300/50 underline-offset-4 hover:text-white">suporte 24h com IA</a>.
        </p>
        <?php /* 16/11/2026: o botao dizia "Quero testar uma demonstracao" e levava pro
           formulario de contato. A demonstracao existe e abre sem cadastro — e foi o
           que os visitantes pagos de novembro clicaram (4 de 17; formulario, zero).
           27/11/2026: continua sendo a chamada principal, mas agora pede nome e
           WhatsApp antes de abrir (inc/zap-gate.php) — sem isso ninguem virava lead. */ ?>
        <div class="flex flex-wrap gap-3">
          <a href="<?= htmlspecialchars(demoLink('home-hero'), ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="inline-flex items-center justify-center rounded-full bg-amber-400 px-5 py-2.5 text-sm font-bold uppercase tracking-wide text-brand hover:bg-amber-300">
            Entrar na demonstração
          </a>
          <a href="#contato" class="inline-flex items-center gap-2 rounded-full border border-white/70 px-5 py-2.5 text-sm font-semibold uppercase tracking-wide hover:bg-white/10">
            Falar com um especialista
          </a>
        </div>
        <p class="text-sm text-white/70">Loja, escritório virtual e painel administrativo. Só nome e WhatsApp, e abre na hora.</p>
        <?php /* 03/12/2026: "o site esta muito grande [...] logo no Hero: voce quer conversar
                 sobre esse site atraves da IA?" — o clique passa pelo cadastro (so WhatsApp) */ ?>
        <?= conversaIa('home-hero') ?>
      </div>
      <?php /* 02/12/2026: a animacao generica deu lugar a tela real (demo): painel da
               empresa no computador e o escritorio do consultor no celular */ ?>
      <figure class="sis-hero">
        <span class="sis-desk"><span class="sis-pontos" aria-hidden="true"><i></i><i></i><i></i></span>
          <img src="imagens/sistema/admin-visao-geral-800.webp" srcset="imagens/sistema/admin-visao-geral-800.webp 800w, imagens/sistema/admin-visao-geral.webp 1600w" sizes="(min-width: 1024px) 560px, 92vw"
            alt="Painel administrativo do Sistema Venda Direta: vendas, centros de distribuição, consultores ativos e pedidos x bônus pagos" width="1600" height="1000" fetchpriority="high" decoding="async" /></span>
        <span class="sis-cel"><img src="imagens/sistema/celular-escritorio.webp" alt="Escritório do consultor no celular: pontos do mês, título e saldo" width="480" height="861" decoding="async" /></span>
        <figcaption>Painel da empresa e escritório do consultor no celular (tela real da demonstração).</figcaption>
      </figure>
    </section>

    <?php
    /*
     * A home nao tinha NENHUM link pra /oferta/ — a promocao que encerra em
     * 30/09 era invisivel pra quem chegava aqui, e a home e a maior porta de
     * entrada organica (posicao 1,6 em "sistema venda direta"). Agora o grupo
     * Venda Direta dos anuncios tambem aponta pra ca, entao a oferta precisa
     * estar no caminho.
     *
     * Reaproveita o promoStrip dos posts em vez de criar componente novo: ele ja
     * se auto-desliga quando o prazo passa (vira convite neutro pro produto) e
     * as classes dele ja estao no safelist do Tailwind deste site.
     */
    require_once __DIR__ . '/inc/promo.php';
    echo promoStrip('home');
    ?>

    <?php /* 02/12/2026 — simulador guiado. Usuario: "da um destaque como novidade.. e poe
             um card tb disso". O link passa pelo cadastro (inc/zap-gate.php pega
             a[href*="simulador/"]) e abre direto o modo guiado; o menu continua indo pro
             /simulador/, que pergunta guiado ou avancado. A imagem e a tela real do
             resultado (empresa ficticia), recortada em largura de celular. */ ?>
    <section id="simulador-plano" class="scroll-mt-28 py-10">
      <div class="rounded-[30px] border border-amber-300/50 bg-white/[0.06] p-6 sm:p-8">
        <div class="grid items-center gap-8 lg:grid-cols-[1fr_420px]">
          <div>
            <p class="inline-flex items-center gap-2 rounded-full border border-amber-300/50 bg-amber-400/15 px-3 py-1 text-xs font-bold uppercase tracking-[0.18em] text-amber-200">
              <span class="svd-novo">Novo</span> Simulador de plano
            </p>
            <h2 class="mt-4 font-[var(--font-heading)] text-[30px] font-semibold leading-tight">O seu plano de comissões fecha a conta?</h2>
            <div class="mt-2 h-1 w-[72px] rounded-full bg-white"></div>
            <p class="mt-4 max-w-3xl text-base leading-relaxed text-white/90">
              Responda 9 perguntas simples — o que você vende, quanto custa a entrada, quanto divide com a rede — e veja,
              mês a mês, quanto a rede recebe, quanto sobra pra empresa e em que mês o caixa sai do vermelho.
            </p>
            <ul class="mt-6 grid gap-3 text-sm text-white/90 sm:grid-cols-2">
              <li class="flex items-start gap-2 rounded-2xl border border-white/20 bg-white/5 px-4 py-3"><svg class="mt-0.5 h-4 w-4 shrink-0 text-amber-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg><span>Sem planilha: uma pergunta por vez</span></li>
              <li class="flex items-start gap-2 rounded-2xl border border-white/20 bg-white/5 px-4 py-3"><svg class="mt-0.5 h-4 w-4 shrink-0 text-amber-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg><span>Compare versões do plano lado a lado</span></li>
              <li class="flex items-start gap-2 rounded-2xl border border-white/20 bg-white/5 px-4 py-3"><svg class="mt-0.5 h-4 w-4 shrink-0 text-amber-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg><span>Link curto pra mostrar pro sócio</span></li>
              <li class="flex items-start gap-2 rounded-2xl border border-white/20 bg-white/5 px-4 py-3"><svg class="mt-0.5 h-4 w-4 shrink-0 text-amber-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg><span>Planos prontos que fecham a conta</span></li>
            </ul>
            <div class="mt-6 flex flex-wrap items-center gap-3">
              <a href="simulador/guiado/" class="inline-flex items-center justify-center rounded-full bg-amber-400 px-5 py-2.5 text-sm font-bold uppercase tracking-wide text-brand hover:bg-amber-300">
                Simular meu plano
              </a>
              <span class="text-sm text-white/70">Só nome e WhatsApp, e abre na hora.</span>
            </div>
          </div>
          <figure class="mx-auto w-full max-w-[420px]">
            <div class="overflow-hidden rounded-2xl ring-1 ring-white/15">
              <img decoding="async" src="imagens/simulador-guiado-resultado.webp?v=20261210" alt="Resultado do simulador: o plano se paga, de cada R$ 100 vendidos R$ 21 voltam pra rede em bônus, e o caixa sai do vermelho no mês 8" class="block h-auto w-full" width="800" height="998" loading="lazy" />
            </div>
            <figcaption class="mt-2 text-center text-xs text-white/70">Exemplo de resultado, com uma empresa fictícia.</figcaption>
          </figure>
        </div>
      </div>
    </section>

    <section id="funcionalidades" class="scroll-mt-28 py-10">
      <h2 class="font-[var(--font-heading)] text-3xl font-semibold sm:text-[42px]">Funcionalidades</h2>
      <div class="mt-2 h-1 w-[72px] rounded-full bg-white"></div>
      <?php /* 23/11/2026: "sistema mmn", "sistema de marketing multinivel" e variantes
               (~1.000 impressoes em 90 dias) caem TODAS na home, na posicao 12-15, e
               nao na /sistema-mmn/, que e a pagina sobre isso. A home so citava a
               /sistema-mmn/ no menu. Link no corpo, com as palavras da busca, e o
               sinal que diz ao Google qual pagina responde essa pergunta. */ ?>
      <p class="mt-4 max-w-3xl text-base leading-relaxed text-white/90">
        Tudo o que um <a href="sistema-mmn/" class="font-semibold text-amber-200 underline decoration-amber-300/50 underline-offset-4 hover:text-white">sistema de marketing multinível</a>
        precisa — rede, comissões e escritório do consultor —, mais a loja e o financeiro da venda direta.
      </p>

      <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <article class="rounded-[30px] border border-white/55 bg-brand p-5 text-center">
          <img decoding="async" src="imagens/pagamento-online.webp" alt="Integração com Meios de Pagamento" class="mx-auto h-14 w-14" width="512" height="512" loading="lazy" />
          <h3 class="mt-3 font-[var(--font-heading)] text-base font-semibold">Integração com Meios de Pagamento</h3>
          <p class="mt-2 text-sm text-white/85">Diversas opções de pagamento disponíveis.</p>
        </article>

        <article class="rounded-[30px] border border-white/55 bg-brand p-5 text-center">
          <img decoding="async" src="imagens/erp.webp" alt="Integração com ERP" class="mx-auto h-14 w-14" width="128" height="128" loading="lazy" />
          <h3 class="mt-3 font-[var(--font-heading)] text-base font-semibold">Integração com ERP</h3>
          <p class="mt-2 text-sm text-white/85">Integre seus dados em um só lugar.</p>
        </article>

        <article class="rounded-[30px] border border-white/55 bg-brand p-5 text-center">
          <img decoding="async" src="imagens/no-mundo-todo.webp" alt="Módulo Logistica 1" class="mx-auto h-14 w-14" width="512" height="512" loading="lazy" />
          <h3 class="mt-3 font-[var(--font-heading)] text-base font-semibold">Integração com Meios de Logística</h3>
          <p class="mt-2 text-sm text-white/85">Opções de envio para todo o país.</p>
        </article>

        <article class="rounded-[30px] border border-white/55 bg-brand p-5 text-center">
          <img decoding="async" src="imagens/grafico-de-barras.webp" alt="Relatórios Completos" class="mx-auto h-14 w-14" width="512" height="512" loading="lazy" />
          <h3 class="mt-3 font-[var(--font-heading)] text-base font-semibold">Relatórios Completos</h3>
          <p class="mt-2 text-sm text-white/85">Rede e Financeiros</p>
        </article>

        <article class="rounded-[30px] border border-white/55 bg-brand p-5 text-center">
          <img decoding="async" src="imagens/mapa-do-site.webp" alt="Plano de compensação configurável" class="mx-auto h-14 w-14" width="512" height="512" loading="lazy" />
          <h3 class="mt-3 font-[var(--font-heading)] text-base font-semibold">Plano de Compensação</h3>
          <p class="mt-2 text-sm text-white/85">Configurado conforme as regras da sua empresa.</p>
          <a href="simulador/guiado/" class="mt-3 inline-flex items-center gap-2 text-sm font-semibold text-amber-200 underline decoration-amber-300/50 underline-offset-4 hover:text-white">Simular o meu <span class="svd-novo">Novo</span></a>
        </article>

        <article class="rounded-[30px] border border-white/55 bg-brand p-5 text-center">
          <img decoding="async" src="imagens/trabalho-em-equipe.webp" alt="Responsivo no Mobile" class="mx-auto h-14 w-14" width="512" height="512" loading="lazy" />
          <h3 class="mt-3 font-[var(--font-heading)] text-base font-semibold">Mobile</h3>
          <p class="mt-2 text-sm text-white/85">Acesse o sistema de qualquer lugar.</p>
        </article>
      </div>
    </section>

    <?php require_once __DIR__ . '/inc/telas-sistema.php';
    echo telasSistema(['escritorio-inicio', 'escritorio-rede', 'escritorio-graduacao', 'escritorio-bonus', 'escritorio-links', 'loja-produtos', 'admin-visao-geral', 'admin-relatorios', 'admin-plano'], '', [
        'ancora' => 'por-dentro',
        'titulo' => 'O sistema por dentro',
        'sub' => 'Telas reais: o que o consultor vê no escritório, a loja dele e o painel da empresa. Clique pra ampliar.',
    ]); ?>

    <?php /*
     * ASSISTENTE DE IA NO ESCRITORIO — 16/11/2026.
     * Separado da secao da BFR logo abaixo de proposito: la e agente no WhatsApp
     * (parceria); aqui e o assistente DENTRO do escritorio virtual. Juntos, davam a
     * entender que o Medinho responde no WhatsApp — e nao responde. Medinho entra so
     * como nome de exemplo, sem citar o cliente que o usa. Escopo e disponibilidade
     * variam por implantacao: nada aqui promete que vem em todo plano.
     */ ?>
    <section id="assistente-ia" class="scroll-mt-28 py-10">
      <div class="rounded-[30px] border border-white/30 bg-white/[0.06] p-6 sm:p-8">
        <div class="grid items-center gap-6 lg:grid-cols-[1fr_auto]">
          <div>
            <h4 class="font-[var(--font-heading)] text-[30px] font-semibold leading-tight">Assistente de IA no escritório virtual</h4>
            <div class="mt-2 h-1 w-[72px] rounded-full bg-white"></div>
            <p class="mt-4 max-w-3xl text-base leading-relaxed text-white/90">
              Respostas mais rápidas para a sua rede. O <strong>Medinho</strong> é um exemplo de assistente integrado ao
              escritório virtual: ele ajuda o consultor a consultar as próprias informações e a entender pedidos, pontos,
              rede e regras do plano de negócios em linguagem simples.
            </p>
            <p class="mt-3 max-w-3xl text-base leading-relaxed text-white/85">
              O acesso às informações respeita a conta e as permissões de cada usuário. Alterações operacionais e
              decisões financeiras continuam nos fluxos autorizados do sistema.
            </p>
          </div>

          <div class="flex flex-col items-stretch gap-3 sm:min-w-[280px]">
            <a href="#form" class="inline-flex items-center justify-center rounded-full border border-white/75 px-5 py-2.5 text-sm font-semibold uppercase tracking-wide hover:bg-white/10">
              Falar com um especialista
            </a>
          </div>
        </div>

        <div class="mt-6 grid gap-3 text-sm text-white/90 sm:grid-cols-2 lg:grid-cols-4">
          <div class="rounded-2xl border border-white/20 bg-white/5 px-4 py-3">Consulta pedidos, pontos e rede</div>
          <div class="rounded-2xl border border-white/20 bg-white/5 px-4 py-3">Explica o plano em linguagem simples</div>
          <div class="rounded-2xl border border-white/20 bg-white/5 px-4 py-3">Respeita conta e permissões</div>
          <div class="rounded-2xl border border-white/20 bg-white/5 px-4 py-3">Alterações só nos fluxos autorizados</div>
        </div>
      </div>

      <?php /* Suporte 24h com IA (26/11/2026, pedido do usuario: "tem que ter na home, na pagina do
               sistema e na campanha"). Como funciona, nas palavras dele: "a gente liga o Claude Code no
               servidor com permissoes pra suporte, e o cliente interage com ele". Nao prometer canal
               (WhatsApp/chat) nem que ele corrige sozinho — nao foi confirmado. */ ?>
      <div id="suporte-ia" class="mt-6 scroll-mt-28 rounded-[30px] border border-amber-300/40 bg-white/[0.06] p-6 sm:p-8">
        <div class="grid items-center gap-6 lg:grid-cols-[1fr_auto]">
          <div>
            <p class="text-xs font-semibold uppercase tracking-[0.22em] text-amber-200">Novo</p>
            <h4 class="mt-2 font-[var(--font-heading)] text-[30px] font-semibold leading-tight">Suporte 24h com IA</h4>
            <div class="mt-2 h-1 w-[72px] rounded-full bg-white"></div>
            <p class="mt-4 max-w-3xl text-base leading-relaxed text-white/90">
              Fechamento de comissão no domingo, dúvida de pedido de madrugada: a sua operação não espera o horário
              comercial. Um <strong>agente de IA (Claude)</strong> fica ligado no servidor do seu sistema, com permissões
              de suporte, e a sua equipe conversa com ele a qualquer hora.
            </p>
            <p class="mt-3 max-w-3xl text-base leading-relaxed text-white/85">
              Ele trabalha sobre o seu sistema de verdade — não sobre um manual genérico — e só dentro das permissões de
              suporte que a gente libera. A nossa equipe continua no WhatsApp e no telefone.
            </p>
          </div>

          <div class="flex flex-col items-stretch gap-3 sm:min-w-[280px]">
            <a href="#form" class="inline-flex items-center justify-center rounded-full border border-white/75 px-5 py-2.5 text-sm font-semibold uppercase tracking-wide hover:bg-white/10">
              Quero conhecer
            </a>
          </div>
        </div>

        <div class="mt-6 grid gap-3 text-sm text-white/90 sm:grid-cols-2 lg:grid-cols-4">
          <div class="rounded-2xl border border-white/20 bg-white/5 px-4 py-3">Atende 24h, inclusive fim de semana</div>
          <div class="rounded-2xl border border-white/20 bg-white/5 px-4 py-3">Conhece o seu sistema, não um manual</div>
          <div class="rounded-2xl border border-white/20 bg-white/5 px-4 py-3">Só com permissões de suporte</div>
          <div class="rounded-2xl border border-white/20 bg-white/5 px-4 py-3">Equipe humana no WhatsApp e telefone</div>
        </div>
      </div>
    </section>

    <section id="cases" class="scroll-mt-28 py-10">
      <h4 class="font-[var(--font-heading)] text-[30px] font-semibold">Operações no ar</h4>
      <div class="mt-2 h-1 w-[72px] rounded-full bg-white"></div>
      <h2 class="mt-4 font-[var(--font-heading)] text-xl font-semibold sm:text-2xl">
        Sistemas desenvolvidos e mantidos pela Sistema Venda Direta — de venda direta e e-commerce a ERP, SaaS e IA.
      </h2>

      <div class="mt-6 grid gap-4 md:grid-cols-2">
        <?php foreach ($clientCases as $case): ?>
          <?php /* 04/12/2026: "poe o logo maior, embaixo as informacoes de uma forma boa pra
                   ler" — faixa do logo mais alta, nome em destaque, segmento em texto normal
                   (nao mais caixa alta espacada), lista com check sem uma caixa por item e o
                   botao sempre no rodape do cartao. Estilo em .op-* (<style> do topo). */ ?>
          <article class="op-card">
            <div class="op-logo<?= (($case['logoBg'] ?? '') === 'escuro') ? ' escuro' : '' ?>">
              <picture>
                <?php /* source so quando o arquivo existe: <source> apontando pra 404 NAO
         cai no <img>, mostra imagem quebrada */ ?>
                <?php if (is_file(__DIR__ . '/' . $case['logo'])): ?>
                <source srcset="<?= htmlspecialchars($case['logo'], ENT_QUOTES, 'UTF-8') ?>" type="image/webp" />
                <?php endif; ?>
                <img
                  src="<?= htmlspecialchars($case['logoFallback'], ENT_QUOTES, 'UTF-8') ?>"
                  alt="<?= htmlspecialchars($case['name'], ENT_QUOTES, 'UTF-8') ?>"
                  width="<?= (int) $case['logoWidth'] ?>"
                  height="<?= (int) $case['logoHeight'] ?>"
                  loading="lazy"
                />
              </picture>
            </div>
            <div class="op-corpo">
              <h3 class="op-nome"><?= htmlspecialchars($case['name'], ENT_QUOTES, 'UTF-8') ?></h3>
              <p class="op-seg"><?= htmlspecialchars($case['segment'], ENT_QUOTES, 'UTF-8') ?></p>
              <p class="op-resumo"><?= htmlspecialchars($case['summary'], ENT_QUOTES, 'UTF-8') ?></p>
              <?php /* home mostra 4: desde 26/11/2026 os cases trazem 7 a 12 implementacoes
                       recentes, e a lista inteira fica em /cases/ */ ?>
              <ul class="op-lista">
                <?php foreach (array_slice($case['highlights'], 0, 4) as $highlight): ?>
                  <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg><span><?= htmlspecialchars($highlight, ENT_QUOTES, 'UTF-8') ?></span></li>
                <?php endforeach; ?>
              </ul>
              <div class="op-acao">
                <?php if (!empty($case['url'])): ?>
                  <a href="<?= htmlspecialchars($case['url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="op-btn">Visitar operação</a>
                <?php else: ?>
                  <a href="cases/#<?= htmlspecialchars($case['slug'], ENT_QUOTES, 'UTF-8') ?>" class="op-btn">Ver o case completo</a>
                <?php endif; ?>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>

      <a href="cases/" class="mt-6 inline-flex rounded-full border border-white/40 px-5 py-2.5 text-sm font-semibold uppercase tracking-wide hover:bg-white/10">
        Ver todos os cases
      </a>
    </section>

    <section class="py-8">
      <h3 class="font-[var(--font-heading)] text-xl font-semibold">Veja abaixo um video explicando o funcionamento básico do sistema</h3>
      <div class="mt-4 overflow-hidden rounded-2xl border border-white/20 bg-brand-dark/30">
        <div class="aspect-video">
          <iframe
            class="h-full w-full"
            title="YouTube video player"
            src="https://www.youtube.com/embed/b1-JqxgRhas"
            loading="lazy"
            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
            referrerpolicy="strict-origin-when-cross-origin"
            allowfullscreen
          ></iframe>
        </div>
      </div>
    </section>

    <?php /* 23/11/2026: "Por que escolher", "Caracteristicas do Sistema" e
             "Vantagens" eram tres secoes genericas seguidas (duas animacoes so de
             enfeite) entre as funcionalidades e o que diferencia de verdade. Viraram
             uma. "sistema venda direta" segue no texto: a home e top 3 nessa busca.
             id="vantagens" mantido no grid porque o menu mobile aponta pra ele. */ ?>
    <section id="porque" class="scroll-mt-28 py-10">
      <div class="grid items-center gap-6 lg:grid-cols-2">
        <div class="lottie-sem-celular mx-auto w-full max-w-[420px] rounded-2xl bg-brand-soft/25 p-2 ring-1 ring-white/15">
          <div class="lottie-box h-[240px] w-full sm:h-[320px]" data-lottie-src="imagens/lottie-porque.json" data-lottie-mobile="false" aria-label="Animação de gestão"></div>
        </div>

        <div>
          <h4 class="font-[var(--font-heading)] text-[30px] font-semibold leading-tight">Por que escolher a Sistema Venda Direta?</h4>
          <div class="mt-2 h-1 w-[72px] rounded-full bg-white"></div>
          <p class="mt-4 text-base leading-relaxed text-white/90">
            O sistema venda direta foi desenhado para empresas de marketing multinível, venda direta e marketing de rede, por um
            time que desenvolve sistemas desde 2002. Para operação em rede, o
            <a href="sistema-mmn/" class="font-semibold text-amber-200 underline decoration-amber-300/50 underline-offset-4 hover:text-white">sistema MMN</a>
            traz unilevel e binário, comissão automática e escritório do consultor. Funciona com quatro módulos — Administração, Centro de Distribuição,
            Escritório Virtual e Loja Virtual —, com integração com ERP, relatórios em tempo real e plano de compensação
            configurado conforme as regras da sua empresa.
          </p>
          <div id="vantagens" class="mt-5 grid gap-3 text-sm text-white/90 sm:grid-cols-3">
            <div class="rounded-2xl border border-white/20 bg-white/5 px-4 py-3"><strong>Economia:</strong> administração e controle no mesmo sistema online.</div>
            <div class="rounded-2xl border border-white/20 bg-white/5 px-4 py-3"><strong>Sob medida:</strong> visão diferente? Desenvolvemos para você.</div>
            <div class="rounded-2xl border border-white/20 bg-white/5 px-4 py-3"><strong>Facilidade:</strong> simples para o consultor e para o administrador.</div>
          </div>
          <a href="#form" class="mt-6 inline-flex rounded-full border border-white/70 px-5 py-2.5 text-sm font-semibold uppercase tracking-wide hover:bg-white/10">
            Orçamento
          </a>
        </div>
      </div>
    </section>

    <section id="desenvolvimento-ia" class="scroll-mt-28 py-10">
      <div class="rounded-[30px] border border-white/30 bg-white/[0.06] p-6 sm:p-8">
        <div class="grid items-center gap-6 lg:grid-cols-[1fr_auto]">
          <div>
            <h4 class="font-[var(--font-heading)] text-[30px] font-semibold leading-tight">Tecnologia que evolui com o seu negócio</h4>
            <div class="mt-2 h-1 w-[72px] rounded-full bg-white"></div>
            <p class="mt-4 max-w-3xl text-base leading-relaxed text-white/90">
              Usamos IA para acelerar a análise de demandas e o desenvolvimento de funcionalidades. Nossa equipe
              define as regras com a empresa, revisa a implementação, testa os fluxos e acompanha a publicação.
              Isso permite evoluir a plataforma com novos módulos, integrações e experiências específicas para cada operação.
            </p>
            <p class="mt-3 max-w-3xl text-base leading-relaxed text-white/85">
              Para projetos sob medida fora da plataforma — sistemas internos, integrações e novas frentes —,
              o mesmo time desenvolve do zero: ERP com nota fiscal, SaaS e agentes de IA já estão em produção.
            </p>
          </div>

          <div class="flex flex-col items-stretch gap-3 sm:min-w-[280px]">
            <a href="cases/" class="inline-flex items-center justify-center rounded-full border border-white/75 px-5 py-2.5 text-sm font-semibold uppercase tracking-wide hover:bg-white/10">
              Ver os cases
            </a>
          </div>
        </div>

        <div class="mt-6 grid gap-3 text-sm text-white/90 sm:grid-cols-2 lg:grid-cols-4">
          <div class="rounded-2xl border border-white/20 bg-white/5 px-4 py-3">Regras definidas com a empresa</div>
          <div class="rounded-2xl border border-white/20 bg-white/5 px-4 py-3">Implementação revisada pela equipe</div>
          <div class="rounded-2xl border border-white/20 bg-white/5 px-4 py-3">Fluxos testados antes de publicar</div>
          <div class="rounded-2xl border border-white/20 bg-white/5 px-4 py-3">Publicação acompanhada</div>
        </div>
      </div>
    </section>


    <?php
    /*
     * PARCERIA BFR INTELLIGENCE — substituiu o bloco generico de "IA para MMN"
     * em 14/09/2026.
     *
     * O texto anterior prometia categoria ("frente dedicada de IA", "reduzir
     * custo, diminuir retrabalho") sem dizer o que a pessoa leva. Promessa de
     * categoria nao vende software: quem compara fornecedor quer saber o que
     * recebe e quando.
     *
     * O id="ia-mmn" foi mantido de proposito — o menu e links externos apontam
     * pra essa ancora, e trocar quebraria todos sem aviso.
     *
     * A /inteligencia-artificial/ NAO ficou orfa: segue linkada do rodape, dos
     * cases, do blog e da pagina WordPress. Conferido antes de remover os dois
     * botoes daqui — ela tambem tem zero impressao organica em 30 dias.
     */
    ?>
    <section id="ia-mmn" class="scroll-mt-28 py-10">
      <div class="rounded-[30px] border border-sky-300/40 bg-sky-400/[0.08] p-6 sm:p-8">
        <div class="grid items-center gap-6 lg:grid-cols-[1fr_auto]">
          <div>
            <div class="flex flex-wrap items-center gap-4">
              <picture>
                <source srcset="imagens/parceiros-bfr.webp" type="image/webp" />
                <img src="imagens/parceiros-bfr.png" alt="BFR Intelligence" class="h-12 w-auto" width="360" height="205" loading="lazy" decoding="async" />
              </picture>
              <p class="inline-flex rounded-full border border-sky-300/50 bg-sky-400/15 px-3 py-1 text-xs font-bold uppercase tracking-[0.14em] text-sky-200">Parceria oficial</p>
            </div>
            <h4 class="mt-4 font-[var(--font-heading)] text-[30px] font-semibold leading-tight">
              Agentes de IA no WhatsApp da sua rede
            </h4>
            <div class="mt-2 h-1 w-[72px] rounded-full bg-sky-300"></div>
            <p class="mt-4 max-w-3xl text-base leading-relaxed text-white/90">
              O gargalo de uma operação de rede não é vender — é responder a mesma pergunta mil vezes.
              Quanto ganhei, quando cai, por que meu bônus mudou, como cadastro alguém. Isso consome o
              dia do suporte e trava a duplicação.
            </p>
            <p class="mt-3 max-w-3xl text-base leading-relaxed text-white/85">
              Em parceria com a <strong>BFR Intelligence</strong>, seu sistema ganha um agente que conhece
              o seu plano e responde no WhatsApp, no mesmo minuto. O time humano volta a cuidar do que
              precisa de gente.
            </p>
          </div>

          <div class="flex flex-col items-stretch gap-3 sm:min-w-[300px]">
            <a href="sistema-venda-direta/#ia-bfr" class="inline-flex items-center justify-center rounded-full bg-sky-400 px-5 py-2.5 text-sm font-bold uppercase tracking-wide text-brand hover:bg-sky-300">
              Ver a degustação
            </a>
            <a href="https://bfrintelligence.com.br/?utm_source=svd&amp;utm_medium=home&amp;utm_campaign=parceria-ia" target="_blank" rel="noopener" class="inline-flex items-center justify-center rounded-full border border-sky-300/60 px-5 py-2.5 text-sm font-semibold uppercase tracking-wide text-sky-100 hover:bg-sky-400/15">
              Conhecer a BFR
            </a>
          </div>
        </div>

        <div class="mt-6 grid gap-3 text-sm text-white/90 sm:grid-cols-2 lg:grid-cols-4">
          <div class="rounded-2xl border border-sky-300/25 bg-sky-400/10 px-4 py-3">Responde sobre plano e comissão</div>
          <div class="rounded-2xl border border-sky-300/25 bg-sky-400/10 px-4 py-3">Atende no WhatsApp do consultor</div>
          <div class="rounded-2xl border border-sky-300/25 bg-sky-400/10 px-4 py-3">Treinado na sua base</div>
          <div class="rounded-2xl border border-sky-300/25 bg-sky-400/10 px-4 py-3">Com registro para auditoria</div>
        </div>
      </div>
    </section>

    <section class="py-10">
      <h4 class="font-[var(--font-heading)] text-[30px] font-semibold">
        Integrações com diversas tecnologias
      </h4>
      <div class="mt-2 h-1 w-[72px] rounded-full bg-white"></div>
      <h2 class="mt-4 font-[var(--font-heading)] text-xl font-semibold sm:text-2xl">
        Integrações disponíveis e desenvolvimento conforme o projeto.
      </h2>
      <div class="integration-carousel mt-6 rounded-2xl border border-white/25 bg-brand-dark/40 p-4 sm:p-5" aria-label="Parceiros integrados ao sistema">
        <div class="integration-row">
          <div class="integration-track integration-track-top">
            <?php foreach ($integrationPartnersTop as $partner): ?>
              <?php integrationChip($partner, false); ?>
            <?php endforeach; ?>
            <?php foreach ($integrationPartnersTop as $partner): ?>
              <?php integrationChip($partner, true); ?>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="integration-row mt-3">
          <div class="integration-track integration-track-bottom">
            <?php foreach ($integrationPartnersBottom as $partner): ?>
              <?php integrationChip($partner, false); ?>
            <?php endforeach; ?>
            <?php foreach ($integrationPartnersBottom as $partner): ?>
              <?php integrationChip($partner, true); ?>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <a href="#form" class="mt-6 inline-flex rounded-full border border-white/70 px-5 py-2.5 text-sm font-semibold uppercase tracking-wide hover:bg-white/10">
        Orçamento
      </a>
    </section>


    <section id="clientes" class="scroll-mt-28 py-10">
      <h4 class="font-[var(--font-heading)] text-[30px] font-semibold">Quem usa e recomenda!</h4>
      <div class="mt-2 h-1 w-[72px] rounded-full bg-white"></div>
      <h2 class="mt-4 font-[var(--font-heading)] text-xl font-semibold sm:text-2xl">Confira o que alguns clientes têm a dizer sobre o Sistema Venda Direta.</h2>

      <div class="mt-6 grid gap-4 md:grid-cols-2">
        <article class="rounded-2xl border border-white/20 bg-white/5 p-5">
          <p class="text-sm leading-relaxed text-white/90">Há mais de 10 anos usamos o sistema venda direta, que nos ajuda a gerenciar nossa rede de distribuidores e a aumentar nossas vendas com perfeição, eu recomendo! Já estamos a 10 anos aprimorando e crescendo, com um escritorio virtual simples para qualquer pessoa.</p>
          <div class="mt-4 flex items-center gap-3">
            <img decoding="async" src="imagens/logo@2x-q5j2vw22ajhto7ptb6lous0grda1y29olapc310134.webp" alt="Ecotrend South América" class="h-10 w-10 rounded-full bg-white/15 p-1" loading="lazy" />
            <div>
              <p class="font-semibold">Leandro Sato</p>
              <p class="text-sm text-white/80">Ecotrend South America</p>
            </div>
          </div>
          <p class="mt-3 text-base">★★★★★</p>
        </article>

        <article class="rounded-2xl border border-white/20 bg-white/5 p-5">
          <p class="text-sm leading-relaxed text-white/90">Há 15 anos trabalhamos com a empresa SVD, manteve nosso sistema ERP legado de 2006 e reestruturou para novas versões, além de implementar novas funcionalidades. O sistema gerencia toda nossa operação, desde comercial ao faturamento.</p>
          <div class="mt-4 flex items-center gap-3">
            <img decoding="async" src="imagens/logo_sistema-q5j2yjxlnn52kfujrc1mx3thco5hr6uayh8v191vgg.webp" alt="Emergency Doc Imob" class="h-10 w-10 rounded-full bg-white/15 p-1" loading="lazy" />
            <div>
              <p class="font-semibold">Carlos Lemos</p>
              <p class="text-sm text-white/80">Emergency Doc Imob</p>
            </div>
          </div>
          <p class="mt-3 text-base">★★★★★</p>
        </article>

        <article class="rounded-2xl border border-white/20 bg-white/5 p-5">
          <p class="text-sm leading-relaxed text-white/90">O sistema de MMN da empresa nos ajuda a gerenciar nossos distribuidores em todo o mundo. Trabalhamos com vários idiomas e moedas, com centros de distribuição em diferentes países. O módulo de centro de distribuição nos auxilia muito.</p>
          <div class="mt-4 flex items-center gap-3">
            <img decoding="async" src="imagens/logo-1-q5j39t21h8jnkdi31p5u9rl5dqoowqim66f4vid6yo.webp" alt="Science Life" class="h-10 w-10 rounded-full bg-white/15 p-1" loading="lazy" />
            <div>
              <p class="font-semibold">Alessandro</p>
              <p class="text-sm text-white/80">Science Life</p>
            </div>
          </div>
          <p class="mt-3 text-base">★★★★★</p>
        </article>

        <article class="rounded-2xl border border-white/20 bg-white/5 p-5">
          <p class="text-sm leading-relaxed text-white/90">O sistema de Ecommerce da Sistema Venda Direta nos ajuda a gerenciar nossos clientes e vendas de vouchers. Contamos com módulos customizados de anti-fraude e controle de clientes. O sistema suporta o volume das promoções sem problemas.</p>
          <div class="mt-4 flex items-center gap-3">
            <img decoding="async" src="imagens/341249332_244034884767561_2785740054709534699_n-150x150.webp" alt="SP Diversoões" class="h-10 w-10 rounded-full" loading="lazy" />
            <div>
              <p class="font-semibold">Yoshiaki Shinagawa</p>
              <p class="text-sm text-white/80">SP Diversões / Game Station</p>
            </div>
          </div>
          <p class="mt-3 text-base">★★★★★</p>
        </article>
      </div>
    </section>

    <section class="py-10">
      <h4 class="font-[var(--font-heading)] text-[30px] font-semibold">
        Empresas que nós já atendemos:
      </h4>
      <div class="mt-2 h-1 w-[72px] rounded-full bg-white"></div>
      <div class="integration-carousel mt-6 rounded-2xl border border-white/25 bg-brand-dark/40 p-4 sm:p-5" aria-label="Empresas atendidas pela Sistema Venda Direta">
        <div class="integration-row">
          <div class="integration-track integration-track-top">
            <?php foreach ($clientCompaniesTop as $company): ?>
              <span class="integration-name"><?= htmlspecialchars($company['name'], ENT_QUOTES, 'UTF-8') ?></span>
            <?php endforeach; ?>
            <?php foreach ($clientCompaniesTop as $company): ?>
              <span class="integration-name" aria-hidden="true"><?= htmlspecialchars($company['name'], ENT_QUOTES, 'UTF-8') ?></span>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="integration-row mt-3">
          <div class="integration-track integration-track-bottom">
            <?php foreach ($clientCompaniesBottom as $company): ?>
              <span class="integration-name"><?= htmlspecialchars($company['name'], ENT_QUOTES, 'UTF-8') ?></span>
            <?php endforeach; ?>
            <?php foreach ($clientCompaniesBottom as $company): ?>
              <span class="integration-name" aria-hidden="true"><?= htmlspecialchars($company['name'], ENT_QUOTES, 'UTF-8') ?></span>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </section>

    <section id="form" class="scroll-mt-28 py-10">
      <h4 id="contato" class="font-[var(--font-heading)] text-[30px] font-semibold">Fale conosco</h4>
      <div class="mt-2 h-1 w-[72px] rounded-full bg-white"></div>

      <?php if ($mailStatus === 'ok'): ?>
        <div class="mt-6 rounded-2xl border border-emerald-300/35 bg-emerald-500/10 px-4 py-3 text-sm text-white/90">
          Recebemos seus dados. Vamos abrir o WhatsApp com uma mensagem pronta para agilizar seu atendimento.
        </div>
      <?php elseif ($mailStatus === 'erro'): ?>
        <div class="mt-6 rounded-2xl border border-rose-300/35 bg-rose-500/10 px-4 py-3 text-sm text-white/90">
          Nao conseguimos enviar seus dados agora. Revise o WhatsApp informado ou use o atalho direto para falar com o comercial.
        </div>
      <?php endif; ?>

      <div class="mt-6 grid gap-6 lg:grid-cols-[1.05fr_0.95fr]">
        <div class="space-y-5">
          <h2 class="text-base leading-relaxed text-white/90 sm:text-lg">
            Preencha seu nome e WhatsApp para nosso time comercial retornar o mais breve possivel.
          </h2>
          <div class="rounded-2xl border border-white/20 bg-white/5 p-5">
            <h3 class="mt-2 text-lg font-semibold">Prefere falar agora?</h3>
            <p class="mt-2 text-sm text-white/85">Se quiser pular o formulario, fale direto com nossa equipe comercial no WhatsApp.</p>
            <a
              href="https://wa.me/5511994566726?text=Ol%C3%A1%2C%20quero%20um%20or%C3%A7amento%20e%20acesso%20%C3%A0%20demonstra%C3%A7%C3%A3o%20do%20Sistema%20Venda%20Direta."
              target="_blank"
              rel="noopener noreferrer"
              class="mt-4 inline-flex w-full items-center justify-center rounded-full border border-white/70 px-4 py-2.5 text-sm font-semibold hover:bg-white/10"
            >
              Falar no WhatsApp agora
            </a>
            <p class="mt-3 text-sm text-white/70"><b>Telefone para Contato:</b> 11 99456-6726</p>
          </div>
        </div>

        <div class="rounded-[28px] border border-white/20 bg-white/5 p-5 sm:p-6">
          <h3 class="text-lg font-semibold">Receber contato comercial</h3>
          <p class="mt-2 text-sm text-white/85">Enviamos seu lead para a equipe e, na sequencia, uma pessoa real via entrar em contato..</p>

          <form
            id="contact-lead-form"
            action="enviar-contato.php"
            method="post"
            class="mt-5 space-y-4"
            data-whatsapp-phone="5511994566726"
            data-whatsapp-message-template="Ola, vim pelo site da Sistema Venda Direta. Meu nome e {nome} e meu WhatsApp e {whatsapp}. Quero um orcamento e uma demonstracao."
          >
            <input type="hidden" name="redirect" value="<?= htmlspecialchars($contactRedirect, ENT_QUOTES, 'UTF-8') ?>" />
            <input type="hidden" name="origem" value="home-svd" />
            <input type="hidden" name="servico" value="Sistema Venda Direta" />
            <input type="hidden" name="mensagem" value="Lead enviado pela home" />

            <div>
              <label for="contact-nome" class="mb-2 block text-sm font-medium text-white/90">Nome</label>
              <!-- honeypot: invisivel pra humano, irresistivel pra bot. Nao usa
                   display:none porque bot moderno detecta; posicao fora da tela
                   funciona melhor. tabindex e autocomplete off evitam que o campo
                   receba foco por engano na navegacao por teclado. -->
              <input type="text" name="website" tabindex="-1" autocomplete="off"
                     aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;opacity:0" />
              <input id="contact-nome" name="nome" type="text" required autocomplete="name" placeholder="Seu nome" class="w-full rounded-2xl border border-white/20 bg-white/10 px-4 py-3 text-sm text-white placeholder:text-white/45 focus:border-white/60 focus:outline-none focus:ring-2 focus:ring-white/20" />
            </div>

            <div>
              <label for="contact-whatsapp" class="mb-2 block text-sm font-medium text-white/90">WhatsApp</label>
              <input id="contact-whatsapp" name="whatsapp" type="tel" required autocomplete="tel" inputmode="tel" placeholder="(11) 99999-9999" class="w-full rounded-2xl border border-white/20 bg-white/10 px-4 py-3 text-sm text-white placeholder:text-white/45 focus:border-white/60 focus:outline-none focus:ring-2 focus:ring-white/20" />
            </div>

            <button type="submit" class="inline-flex w-full items-center justify-center rounded-full bg-white px-5 py-3 text-sm font-semibold uppercase tracking-wide text-brand transition hover:-translate-y-0.5 hover:bg-white/90">
              Quero falar com o comercial
            </button>
            <p style="margin-top:10px;font-size:12px;line-height:1.5;color:rgba(255,255,255,.75)">Usamos seus dados para retornar o contato. Veja a <a href="/privacidade/" style="color:inherit;text-decoration:underline">Política de Privacidade</a>.</p>
          </form>

          <?php if ($mailStatus === 'ok'): ?>
            <div class="mt-4 rounded-2xl border border-emerald-300/30 bg-emerald-500/10 p-4">
              <p class="text-sm font-semibold text-white">Lead enviado com sucesso.</p>
              <a id="contact-success-whatsapp-link" href="https://wa.me/5511994566726" target="_blank" rel="noopener noreferrer" class="mt-3 inline-flex w-full items-center justify-center rounded-full border border-emerald-200/45 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-white/10">
                Abrir WhatsApp agora
              </a>
            </div>
          <?php elseif ($mailStatus === 'erro'): ?>
            <div class="mt-4 rounded-2xl border border-rose-300/30 bg-rose-500/10 p-4">
              <p class="text-sm font-semibold text-white">Não foi possível concluir o envio.</p>
              <p class="mt-1 text-sm text-white/80">Tente novamente em instantes ou use o atalho direto para falar com nossa equipe.</p>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </section>

    <section class="py-10">
      <h2 class="font-[var(--font-heading)] text-[30px] font-semibold">Precisa de ajuda?</h2>
      <h4 class="mt-2 font-[var(--font-heading)] text-[26px] font-semibold">Dúvidas frequentes</h4>
      <h3 class="mt-2 text-base leading-relaxed">Abaixo as dúvidas mais frequentes, caso ainda persista a dúvida, entre em contato <b>clicando no ícone do WhatsApp</b></h3>

      <div class="mt-6 space-y-2">
        <details class="rounded-lg border border-white/20 bg-white/5 p-4">
          <summary class="cursor-pointer font-semibold">JÁ POSSUO UM SISTEMA, POSSO MIGRAR OS DADOS?</summary>
          <p class="mt-2 text-sm text-white/90">Sim, podemos fazer a migração dos dados do seu antigo sistema, desde que tenhamos acesso a eles de forma organizada.</p>
        </details>

        <details class="rounded-lg border border-white/20 bg-white/5 p-4">
          <summary class="cursor-pointer font-semibold">JÁ TENHO UM SITE, POSSO USAR O SISTEMA VENDA DIRETA JUNTO COM MEU SITE, NO MESMO DOMÍNIO?</summary>
          <p class="mt-2 text-sm text-white/90">Pode sim, criamos um sub-domínio dentro do seu site, ficando por exemplo: painel.seusite.com.br. Basta nos informar depois da compra que deseja usar um domínio já existente.</p>
        </details>

        <details class="rounded-lg border border-white/20 bg-white/5 p-4">
          <summary class="cursor-pointer font-semibold">JÁ TENHO UM PLANO DE NEGÓCIOS, É POSSÍVEL USÁ-LO?</summary>
          <p class="mt-2 text-sm text-white/90">Sim, a instalação contempla a parametrização do seu plano de negócios.</p>
        </details>

        <details class="rounded-lg border border-white/20 bg-white/5 p-4">
          <summary class="cursor-pointer font-semibold">COMO EU VOU ADMINISTRAR O SISTEMA?</summary>
          <p class="mt-2 text-sm text-white/90">O sistema possui um painel administrativo com diversos relatórios financeiros e podemos customizar diversos modelos à necessidade apresentada.</p>
        </details>

        <details class="rounded-lg border border-white/20 bg-white/5 p-4">
          <summary class="cursor-pointer font-semibold">QUAL É A TECNOLOGIA USADA NO SISTEMA?</summary>
          <p class="mt-2 text-sm text-white/90">O sistema Venda Direta foi desenvolvido em PHP com banco MySQL. A solução é hospedada em infraestrutura dedicada (Linux, nginx) nos EUA, com atualizações de runtime alinhadas ao ciclo de manutenção do projeto.</p>
        </details>

        <details class="rounded-lg border border-white/20 bg-white/5 p-4">
          <summary class="cursor-pointer font-semibold">ALÉM DA MENSALIDADE, EXISTE OUTROS CUSTOS?</summary>
          <p class="mt-2 text-sm text-white/90">Não temos taxas extras, poderá existir cobranças novas na medida em que o cliente peça novas funcionalidades, para isso existirá um acordo prévio.</p>
        </details>

        <details class="rounded-lg border border-white/20 bg-white/5 p-4">
          <summary class="cursor-pointer font-semibold">TEM INTEGRAÇÃO COM ERP?</summary>
          <p class="mt-2 text-sm text-white/90">Nosso sistema de venda direta tem uma ótima flexibilidade para integrações, hoje temos um parceiro que é o Bling (sistema de gestão que descomplica o seu negócio), mas podemos integrar com o seu ERP.</p>
        </details>

        <details class="rounded-lg border border-white/20 bg-white/5 p-4">
          <summary class="cursor-pointer font-semibold">POSSO USAR MINHA MARCA E MEU DOMÍNIO?</summary>
          <p class="mt-2 text-sm text-white/90">Sim, um dos diferenciais deste sistema para venda direta é exatamente você utilizar o sistema personalizado com a marca de sua empresa.</p>
        </details>

        <details class="rounded-lg border border-white/20 bg-white/5 p-4">
          <summary class="cursor-pointer font-semibold">COMO É FEITO O SUPORTE</summary>
          <p class="mt-2 text-sm text-white/90">Pelo WhatsApp e telefone com a nossa equipe — e 24 horas por dia com um agente de IA ligado no servidor do seu sistema, com permissões de suporte.</p>
        </details>
      </div>
    </section>
        <section class="py-10">
      <div class="flex items-end justify-between gap-4">
        <div>
          <h2 class="font-[var(--font-heading)] text-[30px] font-semibold">Blog SVD</h2>
          <div class="mt-2 h-1 w-[72px] rounded-full bg-white"></div>
        </div>
        <a href="blog/" class="text-sm font-semibold text-white/85 hover:text-white">Ver todos os posts</a>
      </div>

      <div class="mt-6 grid gap-4 md:grid-cols-2 lg:grid-cols-3 destaca-md2 destaca-lg3">
<!-- BLOG-HOME-CARDS:START -->
<article class="overflow-hidden rounded-2xl border border-white/15 bg-white/5" data-blog-path="2026/12/08/sistema-mmn-gratis-vem-graca-custa-depois/" data-blog-image="imagens/posts/sistema-mmn-gratis-vem-graca-custa-depois.jpg" data-blog-slug="sistema-mmn-gratis-vem-graca-custa-depois" data-blog-date="2026-12-08">
  <div class="relative" style="background:#040c1e url('imagens/posts/fundos/sistema-mmn-gratis-vem-graca-custa-depois.webp') center/cover no-repeat">
    <div class="relative p-4" style="min-height:11rem;display:flex;flex-direction:column;justify-content:flex-end;background:linear-gradient(90deg,rgba(4,12,30,.55) 0%,rgba(4,12,30,.15) 100%)">
      <span class="block h-1 w-10 rounded-full bg-white" aria-hidden="true"></span>
      <span class="mt-3 block text-[11px] font-semibold uppercase tracking-[0.22em] text-white/80">08/12/2026</span>
      <h2 class="mt-1 text-lg font-semibold leading-snug text-white"><a href="2026/12/08/sistema-mmn-gratis-vem-graca-custa-depois/" class="hover:underline">Sistema de MMN grátis: o que vem de graça e o que custa depois</a></h2>
    </div>
  </div>
  <div class="p-4">
    <p class="text-sm leading-relaxed text-white/80">O software para MMN gratuito costuma resolver cadastro e rede. A conta chega no comissionamento: fechamento, estorno e mudança de plano.</p>
  </div>
</article>
<article class="overflow-hidden rounded-2xl border border-white/15 bg-white/5" data-blog-path="2026/12/02/escolher-fornecedor-sistema-marketing-multinivel/" data-blog-image="imagens/posts/escolher-fornecedor-sistema-marketing-multinivel.jpg" data-blog-slug="escolher-fornecedor-sistema-marketing-multinivel" data-blog-date="2026-12-02">
  <div class="relative" style="background:#040c1e url('imagens/posts/fundos/escolher-fornecedor-sistema-marketing-multinivel.webp') center/cover no-repeat">
    <div class="relative p-4" style="min-height:11rem;display:flex;flex-direction:column;justify-content:flex-end;background:linear-gradient(90deg,rgba(4,12,30,.55) 0%,rgba(4,12,30,.15) 100%)">
      <span class="block h-1 w-10 rounded-full bg-white" aria-hidden="true"></span>
      <span class="mt-3 block text-[11px] font-semibold uppercase tracking-[0.22em] text-white/80">02/12/2026</span>
      <h2 class="mt-1 text-lg font-semibold leading-snug text-white"><a href="2026/12/02/escolher-fornecedor-sistema-marketing-multinivel/" class="hover:underline">Como escolher o fornecedor de sistema de marketing multinível</a></h2>
    </div>
  </div>
  <div class="p-4">
    <p class="text-sm leading-relaxed text-white/80">Dicas práticas para escolher o melhor sistema de venda direta para sua empresa.</p>
  </div>
</article>
<article class="overflow-hidden rounded-2xl border border-white/15 bg-white/5" data-blog-path="2026/11/26/novas-notas-fiscais-ibs-cbs-integracao-sistema/" data-blog-image="imagens/posts/novas-notas-fiscais-ibs-cbs-integracao-sistema.jpg" data-blog-slug="novas-notas-fiscais-ibs-cbs-integracao-sistema" data-blog-date="2026-11-26">
  <div class="relative" style="background:#040c1e url('imagens/posts/fundos/novas-notas-fiscais-ibs-cbs-integracao-sistema.webp') center/cover no-repeat">
    <div class="relative p-4" style="min-height:11rem;display:flex;flex-direction:column;justify-content:flex-end;background:linear-gradient(90deg,rgba(4,12,30,.55) 0%,rgba(4,12,30,.15) 100%)">
      <span class="block h-1 w-10 rounded-full bg-white" aria-hidden="true"></span>
      <span class="mt-3 block text-[11px] font-semibold uppercase tracking-[0.22em] text-white/80">26/11/2026</span>
      <h2 class="mt-1 text-lg font-semibold leading-snug text-white"><a href="2026/11/26/novas-notas-fiscais-ibs-cbs-integracao-sistema/" class="hover:underline">Novas notas fiscais com IBS e CBS: o que muda e como integrar ao sistema</a></h2>
    </div>
  </div>
  <div class="p-4">
    <p class="text-sm leading-relaxed text-white/80">A reforma tributária mudou o layout das notas em 2026. Veja os campos novos, onde a integração costuma quebrar e como deixar o sistema emitindo certo.</p>
  </div>
</article>
<!-- BLOG-HOME-CARDS:END -->
      </div>
    </section>
  </main>
<!-- BLOG-FOOTER START -->
  <footer class="mt-10 border-t border-white/15 bg-brand-dark/40">
    <div class="mx-auto max-w-site px-4 py-10 sm:px-6">
      <div class="grid gap-8 md:grid-cols-3">
        <div class="space-y-3">
          <img decoding="async" src="imagens/Logo-Branco-1.webp" alt="Sistema Venda Direta" class="h-auto w-[180px]" width="1000" height="300" loading="lazy" />
          <p class="max-w-sm text-sm leading-relaxed text-white/85">
            A Sistema Venda Direta desenvolve soluções para operação comercial, vendas diretas e evolução tecnológica com IA aplicada ao negócio.
          </p>
          <p class="text-sm text-white/90">Telefone: <a href="tel:+5511994566726" class="font-semibold hover:underline">11 99456-6726</a></p>
          <p class="text-sm text-white/90">Email: <a href="mailto:contato@sistemavendadireta.com.br" class="font-semibold hover:underline">contato@sistemavendadireta.com.br</a></p>
          <p class="text-sm text-white/90">CNPJ: <span class="font-semibold">23.775.966/0001-04</span> · Sede: Barueri/SP</p>
          <?php /* itemprop casa o endereco visivel com o PostalAddress do JSON-LD:
                   dado estruturado que contradiz o que esta na tela vale menos. */ ?>
          <address class="text-sm not-italic leading-relaxed text-white/90" itemscope itemtype="https://schema.org/PostalAddress">
            <span class="text-white/70">Atendimento:</span>
            <span itemprop="streetAddress">Rua Oscar Gomes Cardim, 161</span> — Vila Cordeiro<br />
            <span itemprop="addressLocality">São Paulo</span>/<span itemprop="addressRegion">SP</span>,
            CEP <span itemprop="postalCode">04580-040</span>
          </address>
        </div>

        <div class="space-y-3">
          <h4 class="font-[var(--font-heading)] text-lg font-semibold">Institucional</h4>
          <nav class="grid gap-2 text-sm text-white/90" aria-label="Menu institucional">
            <a href="/" class="hover:underline">Sistema Venda Direta</a>
            <a href="wordpress/" class="hover:underline">WordPress</a>
            <a href="cases/" class="hover:underline">Cases de clientes</a>
            <a href="inteligencia-artificial/" class="hover:underline">Multinível com IA</a>
            <a href="cases/" class="hover:underline">Cases</a>
            <a href="blog/" class="hover:underline">Blog</a>
          </nav>
        </div>

        <div class="space-y-4">
          <h4 class="font-[var(--font-heading)] text-lg font-semibold">Desenvolvendo sistemas desde 2002</h4>
          <a href="/#contato" class="inline-flex rounded-full border border-white/70 px-5 py-2.5 text-sm font-semibold uppercase tracking-wide hover:bg-white/10">
            Orçamento
          </a>
          <div class="flex items-center gap-3">
            <a href="https://facebook.com/sistemavendadireta" target="_blank" rel="noopener noreferrer" aria-label="Facebook" class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-[#3b5998] text-sm font-bold">f</a>
            <a href="https://www.youtube.com/@andregomes8954" target="_blank" rel="noopener noreferrer" aria-label="YouTube" class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-[#cd201f] text-sm font-bold">▶</a>
          </div>
        </div>
      </div>

      <?php /* 02/12/2026: sai a faixa com coderush.com.br e codafacil.dev (usuario: "remove isso do rodape") */ ?>
    </div>
    <div class="mx-auto max-w-site px-4 pb-6 sm:px-6" style="font-size:12px;color:rgba(255,255,255,.75)"><a href="/privacidade/" style="color:inherit;text-decoration:underline">Política de Privacidade</a></div>
  </footer>
  <!-- BLOG-FOOTER END -->

  <?php /* 10/12/2026: so o icone do WhatsApp (usuario: "coloca so um icone"). data-cta mantem o botao "flutuante" no rastreio */ ?>
  <a href="https://wa.me/+5511994566726" target="_blank" rel="noopener noreferrer" aria-label="Falar no WhatsApp" data-cta="flutuante" class="svd-zap-flutua"><svg viewBox="0 0 24 24" width="30" height="30" aria-hidden="true" focusable="false" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413z"/></svg></a>

  <?php if ($promoModalActive): ?>
    <!-- Modal da promocao de instalacao (1x por sessao; expira em <?= htmlspecialchars($promoModal['deadline'], ENT_QUOTES, 'UTF-8') ?>) -->
    <div id="promo-modal" class="fixed inset-0 z-[90] hidden items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="promo-modal-titulo">
      <div id="promo-modal-backdrop" class="absolute inset-0 bg-black/70 backdrop-blur-sm"></div>
      <div class="relative w-full max-w-md overflow-hidden rounded-[28px] border border-amber-300/50 bg-gradient-to-b from-brand to-brand-dark p-6 text-center shadow-[0_30px_80px_rgba(0,0,0,0.5)] sm:p-8">
        <button id="promo-modal-fechar" type="button" aria-label="Fechar" class="absolute right-4 top-4 inline-flex h-9 w-9 items-center justify-center rounded-full border border-white/30 text-lg leading-none text-white/80 hover:bg-white/10">&times;</button>

        <p class="inline-flex rounded-full border border-amber-300/50 bg-amber-400/15 px-3 py-1 text-[11px] font-bold uppercase tracking-[0.18em] text-amber-200">
          <?= htmlspecialchars(PROMO_SELO, ENT_QUOTES, 'UTF-8') ?>
        </p>
        <h2 id="promo-modal-titulo" class="mt-4 font-[var(--font-heading)] text-2xl font-bold leading-tight sm:text-[28px]">
          <?= htmlspecialchars(PROMO_NOME, ENT_QUOTES, 'UTF-8') ?>: <span class="text-amber-300">até 40% OFF</span> na instalação
        </h2>
        <div class="mt-4 flex flex-wrap items-end justify-center gap-2">
          <span class="text-lg font-semibold text-white/50 line-through"><?= htmlspecialchars($promoModal['from'], ENT_QUOTES, 'UTF-8') ?></span>
          <span class="font-[var(--font-heading)] text-4xl font-bold text-amber-300"><?= htmlspecialchars($promoModal['to'], ENT_QUOTES, 'UTF-8') ?></span>
          <span class="pb-1 text-sm font-semibold text-white/85">em 2x</span>
        </div>
        <p class="mt-1 text-sm font-semibold text-white/90">ou <span class="text-amber-300 font-bold"><?= htmlspecialchars($promoModal['cash'], ENT_QUOTES, 'UTF-8') ?></span> à vista</p>
        <p class="mt-3 text-xs text-white/70">Válida até <?= htmlspecialchars($promoModalDeadlineLabel, ENT_QUOTES, 'UTF-8') ?> · mensalidade proporcional ao faturamento</p>

        <a id="promo-modal-cta" href="sistema-venda-direta/" class="mt-5 inline-flex w-full items-center justify-center rounded-full bg-amber-400 px-6 py-3.5 text-sm font-bold uppercase tracking-wide text-brand transition hover:-translate-y-0.5 hover:bg-amber-300">
          Ver a oferta completa
        </a>
        <button id="promo-modal-depois" type="button" class="mt-3 text-xs font-semibold text-white/60 hover:text-white/85">
          Agora não, continuar no site
        </button>
      </div>
    </div>
    <script>
      (function () {
        var modal = document.getElementById("promo-modal");
        if (!modal) return;
        var KEY = "svd-promo-modal-visto";
        try { if (window.sessionStorage.getItem(KEY)) return; } catch (e) {}
        function track(name) {
          if (typeof window.gtag === "function") { window.gtag("event", name, { page: "home-modal" }); }
        }
        function fechar() {
          modal.classList.add("hidden");
          modal.classList.remove("flex");
          try { window.sessionStorage.setItem(KEY, "1"); } catch (e) {}
        }
        window.setTimeout(function () {
          modal.classList.remove("hidden");
          modal.classList.add("flex");
          track("promo_modal_view");
        }, 2200);
        document.getElementById("promo-modal-fechar").addEventListener("click", fechar);
        document.getElementById("promo-modal-depois").addEventListener("click", fechar);
        document.getElementById("promo-modal-backdrop").addEventListener("click", fechar);
        document.addEventListener("keydown", function (ev) { if (ev.key === "Escape") fechar(); });
        document.getElementById("promo-modal-cta").addEventListener("click", function () {
          track("promo_modal_click");
          try { window.sessionStorage.setItem(KEY, "1"); } catch (e) {}
        });
      })();
    </script>
  <?php endif; ?>

  <script src="js/lottie.min.js" defer></script>

  <script src="js/scripts.js" defer></script>
  <?php $zapOrigem = 'home'; include __DIR__ . '/inc/zap-tracking.php'; ?>
</body>
</html>
