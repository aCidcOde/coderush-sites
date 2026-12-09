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

MEDICAO: baseline de 28 dias em docs/seo-medicao.md. Sem teste A/B classico —
o Google indexa uma URL so, e servir versao diferente pro mesmo endereco e
cloaking. O teste aqui e temporal, com baseline congelado.
*/

require_once __DIR__ . '/../inc/promo.php';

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
  <?php $cssVersion = (string) @filemtime(__DIR__ . '/../css/site-tailwind.css'); ?>
  <link rel="stylesheet" href="../css/site-tailwind.css?v=<?= htmlspecialchars($cssVersion, ENT_QUOTES, 'UTF-8') ?>" />
  <link rel="stylesheet" href="../css/site-optimizations.css?v=<?= (string) @filemtime(__DIR__ . '/../css/site-optimizations.css') ?>" />
  <link rel="stylesheet" href="../css/styles.css?v=<?= htmlspecialchars($cssVersion, ENT_QUOTES, 'UTF-8') ?>" />

  <script type="application/ld+json">
  <?= json_encode([
      '@context' => 'https://schema.org',
      '@type' => 'SoftwareApplication',
      'name' => 'Sistema Venda Direta — Sistema MMN',
      'applicationCategory' => 'BusinessApplication',
      'operatingSystem' => 'Web',
      'description' => $seoDescription,
      'url' => $seoUrl,
      'offers' => [
          '@type' => 'Offer',
          'price' => (string) (promoAtiva() ? PROMO_INSTALL_AVISTA : PROMO_INSTALL_DE),
          'priceCurrency' => 'BRL',
          'description' => 'Instalação a partir de ' . promoPrecoInstalacao()
              . '; mensalidade a partir de R$ 500.',
      ],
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

  <?php include __DIR__ . '/../inc/analytics.php'; ?>
</head>
<body class="bg-brand text-white antialiased font-[var(--font-body)] site-optimized">

  <header class="border-b border-white/10 bg-brand/95">
    <div class="mx-auto flex w-full items-center justify-between gap-4 px-4 py-3 sm:px-8">
      <a href="../"><img decoding="async" src="../imagens/Logo-Branco-1.webp" alt="Sistema Venda Direta" class="h-auto w-[150px] sm:w-[190px]" width="1000" height="300" loading="eager" /></a>
      <div class="flex items-center gap-4">
        <a href="<?= htmlspecialchars($demoHref, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="hidden text-sm font-semibold text-amber-300 hover:text-amber-200 sm:inline">Ver demonstração</a>
        <?php /* atalho pro fechamento: quem chega pelo anuncio e ja decidiu nao
                 deveria ter que rolar a pagina inteira pra achar onde falar */ ?>
        <a href="#falar" class="hidden text-sm font-semibold text-white/90 hover:text-white sm:inline">Falar com o time</a>
        <a href="../sistema-venda-direta/" class="rounded-full bg-amber-400 px-4 py-2 text-sm font-bold text-brand hover:bg-amber-300">Ver a promoção</a>
      </div>
    </div>
  </header>

  <main class="mx-auto max-w-site px-4 sm:px-6">

    <section class="grid items-center gap-8 py-10 lg:grid-cols-[1.1fr_1fr] lg:py-14">
      <div>
        <p class="inline-flex rounded-full border border-amber-300/50 bg-amber-400/15 px-3 py-1 text-xs font-bold uppercase tracking-[0.18em] text-amber-200">
          10 anos · Brasil, Paraguai e Bolívia
        </p>
        <h1 class="mt-4 font-[var(--font-heading)] text-3xl font-bold leading-[1.15] sm:text-4xl lg:text-[42px]">
          Sistema MMN pronto<br />para operar
        </h1>
        <p class="mt-4 text-base leading-relaxed text-white/90 sm:text-lg">
          Um sistema MMN — o sistema de marketing multinível, também chamado de software ou plataforma MMN —
          administra o que a planilha não dá conta: a rede de consultores, o cálculo
          automático das comissões, o escritório virtual de cada distribuidor, a loja e o financeiro.
          O Sistema Venda Direta faz isso há 10 anos — a plataforma já existe, roda hoje e é
          parametrizada para o seu plano de negócio.
        </p>
        <div class="mt-6 flex flex-wrap gap-3">
          <a href="<?= htmlspecialchars($demoHref, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener"
             class="inline-flex items-center justify-center rounded-full bg-amber-400 px-6 py-3.5 text-sm font-bold uppercase tracking-wide text-brand hover:bg-amber-300">
            Entrar na demonstração
          </a>
          <a href="<?= htmlspecialchars($whatsappHref, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer"
             class="inline-flex items-center justify-center rounded-full border border-white/50 px-6 py-3.5 text-sm font-bold uppercase tracking-wide hover:bg-white/10">
            Falar com especialista
          </a>
        </div>
        <p class="mt-3 text-xs text-white/60">A demonstração é um ambiente completo: deixe nome e WhatsApp e ela abre na hora.</p>
      </div>
      <div class="overflow-hidden rounded-3xl border border-white/15 bg-white/5">
        <picture>
          <source srcset="../imagens/lp/hero-oferta.webp" type="image/webp" />
          <img src="../imagens/lp/hero-oferta.jpg"
               alt="Painel de um sistema MMN com a rede de consultores e os indicadores de comissão"
               class="h-full w-full object-cover" width="900" height="720" loading="eager" decoding="async" />
        </picture>
      </div>
    </section>

    <section class="border-t border-white/15 py-10">
      <h2 class="font-[var(--font-heading)] text-2xl font-bold sm:text-[30px]">O que o sistema MMN já traz pronto</h2>
      <div class="mt-2 h-1 w-[72px] rounded-full bg-amber-300"></div>
      <div class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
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
        $recursos = [
            ['Downline visível sem abrir chamado',
             'O consultor abre o escritório e vê a própria rede em tempo real: quem entrou, quem ativou, quem parou de comprar. '
             . 'Enquanto isso mora numa planilha do administrativo, cada dúvida vira uma mensagem para o suporte — e é isso que trava a duplicação.'],
            ['Comissão calculada e paga sem planilha',
             'Fechamento automático de bônus de indicação, níveis, graduação e residual. O erro de cálculo em rede não custa só dinheiro: '
             . 'custa a confiança do distribuidor, que é o ativo que faz a rede crescer.'],
            ['Plano configurado conforme as regras da sua empresa',
             'Unilevel, binário com troca de perna preferencial, comissão por cargo ou combinação dos três. A regra é configurada, '
             . 'não improvisada em código — mudar faixa de comissão não vira projeto de desenvolvimento.'],
            ['Loja com rastreio de venda por consultor',
             'Cada consultor tem vitrine própria e link rastreado. A venda cai na conta de quem indicou, com margem visível no carrinho, '
             . 'sem cupom manual — que sempre acaba vazando para quem não deveria ter.'],
            ['Recompra e ativação mensal no mesmo lugar',
             'O distribuidor renova o pedido, acompanha a ativação e vê o que falta para bater a meta sem sair do escritório. '
             . 'Recompra é o que separa rede que fatura de rede que só cadastra gente.'],
            ['Financeiro que fecha o ciclo',
             'Extrato por consultor, solicitação de saque, aprovação de pedido com saldo e pagamento usando bônus acumulado. '
             . 'O dinheiro entra, circula e sai dentro do sistema.'],
            ['Serviço recorrente, não só produto físico',
             'Operação de assinatura tem comissão residual mês a mês enquanto o cliente mantém o contrato, portal do assinante e '
             . 'visão de cancelamento. É um modelo diferente do de produto, e a plataforma trata os dois.'],
            ['Capacitação dentro da plataforma',
             'Materiais de divulgação atualizados e treinamento por módulos no próprio escritório. Rede que não é treinada não duplica, '
             . 'e material espalhado em grupo de WhatsApp envelhece sem ninguém perceber.'],
            ['Suporte 24h com IA',
             'Um agente de IA (Claude) fica ligado no servidor do seu sistema, com permissões de suporte, e a sua equipe conversa '
             . 'com ele a qualquer hora — inclusive no fechamento de comissão do fim de semana. Ele trabalha sobre o seu sistema de verdade, não sobre um manual genérico.'],
            ['Centro de distribuição com venda no balcão',
             'Ponto de entrega com caixa do balcão, estoque do próprio centro e pedidos de reposição. O CD vende, entrega e presta '
             . 'conta no painel dele, e a venda continua contando para a rede de quem indicou.'],
            ['Relatórios que respondem perguntas',
             'Mais de 30 relatórios organizados pela pergunta que respondem: quem ativou no mês, o que ficou represado, quanto cada nível '
             . 'pagou. Busca por CPF, rastreio ou comissão, sem pedir extração para o suporte.'],
            ['Multi-idioma, multimoeda e documento por país',
             'PT, EN e ES, moeda local sem casas decimais quando o país exige, e CPF/CNPJ, C.I./RUC ou SSN/EIN conforme a operação. '
             . 'Rodando hoje no Brasil, no Paraguai e na Bolívia — não é promessa de roadmap.'],
        ];
        foreach ($recursos as [$titulo, $texto]): ?>
          <article class="rounded-2xl border border-white/20 bg-white/5 p-5">
            <h3 class="font-semibold text-amber-300"><?= htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') ?></h3>
            <p class="mt-2 text-sm leading-relaxed text-white/85"><?= htmlspecialchars($texto, ENT_QUOTES, 'UTF-8') ?></p>
          </article>
        <?php endforeach; ?>
      </div>
    </section>

    <?php require_once __DIR__ . '/../inc/telas-sistema.php';
    echo telasSistema(['escritorio-rede', 'escritorio-graduacao', 'escritorio-bonus', 'admin-plano'], '../', [
        'ancora' => 'por-dentro',
        'titulo' => 'O sistema MMN por dentro',
        'sub' => 'Rede em níveis, carreira com meta por linha, bônus por tipo e o plano de compensação configurado no painel. Clique pra ampliar.',
    ]); ?>

    <section class="border-t border-white/15 py-10">
      <h2 class="font-[var(--font-heading)] text-2xl font-bold sm:text-[30px]">Sistemas MMN rodando hoje</h2>
      <div class="mt-2 h-1 w-[72px] rounded-full bg-amber-300"></div>
      <p class="mt-3 text-base text-white/85">Cada uma dessas operações usa a plataforma. As lojas estão no ar — abra e confira.</p>
      <?= promoVitrine('../') ?>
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
     * ler "Bling", nao "integracao com seu ERP".
     */
    ?>
    <section id="integracoes" class="scroll-mt-28 border-t border-white/15 py-10">
      <h2 class="font-[var(--font-heading)] text-2xl font-bold sm:text-[30px]">Com o que o sistema conversa</h2>
      <div class="mt-2 h-1 w-[72px] rounded-full bg-amber-300"></div>
      <p class="mt-3 max-w-3xl text-base leading-relaxed text-white/85">
        Operação de rede não vive sozinha: precisa receber pagamento, emitir nota e conversar com o
        ERP que já existe. O que está em produção hoje, em cliente real:
      </p>
      <div class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <?php
        $integracoes = [
            ['Pagamento', 'Pix, boleto e cartão via Efí (Gerencianet), Mercado Pago e PayPal. Pagamento com saldo de bônus é nativo.'],
            ['Nota fiscal', 'NF-e e DANFE emitidos dentro do sistema, com NFS-e para operação de serviço — e integração com os campos novos de IBS e CBS da reforma tributária.'],
            ['ERP', 'Sincronização de produtos, clientes e vendas — há cliente rodando com TOTVS. Outros ERPs entram por API.'],
            ['Logística', 'Cálculo de frete e rastreio pelos Correios, com centro de distribuição integrado ao estoque.'],
            ['WhatsApp', 'Contato do consultor e do cliente pelo canal que eles já usam, com rastreio de origem do lead.'],
            ['Google', 'GA4 e Ads com medição de conversão ponta a ponta — inclusive venda fechada fora do site.'],
            ['API própria', 'Endpoints REST para o que for específico da operação, sem depender da nossa fila de desenvolvimento.'],
            ['Multimoeda', 'Guarani, boliviano e real, com documento fiscal por país (CPF/CNPJ, C.I./RUC).'],
        ];
        foreach ($integracoes as [$titulo, $texto]): ?>
          <article class="rounded-2xl border border-white/20 bg-white/5 p-5">
            <h3 class="font-semibold text-amber-300"><?= htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') ?></h3>
            <p class="mt-2 text-sm leading-relaxed text-white/85"><?= htmlspecialchars($texto, ENT_QUOTES, 'UTF-8') ?></p>
          </article>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="border-t border-white/15 py-10">
      <h2 class="font-[var(--font-heading)] text-2xl font-bold sm:text-[30px]">Quanto custa um sistema MMN</h2>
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
            paga a faixa inicial. A tabela completa está na página da oferta.
          </p>
        </div>
      </div>
      <p class="mt-4 text-sm text-white/80">
        Quer conferir se o seu plano de comissões fecha a conta antes de contratar?
        <a href="../simulador/" class="font-semibold text-amber-300 underline decoration-amber-300/40 underline-offset-4 hover:text-white">Use o simulador de plano</a> —
        é gratuito e abre depois de um cadastro rápido (nome e WhatsApp).
      </p>
    </section>

    <section class="border-t border-white/15 py-10">
      <h2 class="font-[var(--font-heading)] text-2xl font-bold sm:text-[30px]">Perguntas frequentes sobre sistema MMN</h2>
      <div class="mt-2 h-1 w-[72px] rounded-full bg-amber-300"></div>
      <div class="mt-6 grid gap-3">
        <?php foreach ($faq as [$pergunta, $resposta]): ?>
          <article class="rounded-2xl border border-white/20 bg-white/5 p-5">
            <h3 class="font-semibold"><?= htmlspecialchars($pergunta, ENT_QUOTES, 'UTF-8') ?></h3>
            <p class="mt-2 text-sm leading-relaxed text-white/85"><?= htmlspecialchars($resposta, ENT_QUOTES, 'UTF-8') ?></p>
          </article>
        <?php endforeach; ?>
      </div>
    </section>

    <section id="demonstracao" class="scroll-mt-20 border-t border-white/15 py-10">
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
          <a href="../cases/" class="inline-flex items-center justify-center rounded-full border border-white/50 px-6 py-3.5 text-sm font-bold uppercase tracking-wide hover:bg-white/10">
            Ver os cases
          </a>
        </div>
      </div>
    </section>

    <?php
    /*
     * FECHAMENTO — o que faltava pra esta ser uma landing page, e nao so uma
     * pagina de produto.
     *
     * Ate 14/09 esta pagina recebia o grupo Sistema MMN (306 das 349 impressoes
     * da conta) com ZERO formulario, ZERO CTA de fechamento e 2 links de zap,
     * contra 5 links, formulario e 2 CTAs da /oferta/. E TODOS os leads que o
     * negocio ja teve — os 5, R$ 8.500 fechados — sairam da /oferta/. Mandar o
     * grosso do trafego pago pra ca sem isto era trocar conversao provada por
     * relevancia hipotetica.
     *
     * Por que nao virou copia da /oferta/: esta pagina e INDEXAVEL e rankeia
     * organicamente pro termo (posicao 25,9 -> 6,0 desde 25/08). Encher de
     * contagem regressiva a transformaria na LP promocional que o Google ja
     * avalia como experiencia abaixo da media. Conteudo primeiro, oferta no fim
     * — que e o que uma boa LP de produto faz.
     *
     * origem="lp-sistema-mmn" separa o lead no painel: e assim que saberemos se
     * a hipotese de mandar o grupo pra ca se paga, comparando com
     * lp-oferta-instalacao.
     */
    ?>
    <section id="falar" class="scroll-mt-24 border-t border-white/15 py-10">
      <div class="grid gap-8 lg:grid-cols-[1fr_420px]">
        <div>
          <h2 class="font-[var(--font-heading)] text-2xl font-bold sm:text-3xl">
            Quer o sistema MMN rodando com a sua marca?
          </h2>
          <p class="mt-3 max-w-2xl text-base leading-relaxed text-white/90">
            Parametrizamos o seu plano — binário, unilevel ou comissão por cargo — com escritório do
            consultor, loja e financeiro integrados. Implantação assistida, sem você montar time de TI.
          </p>
          <?php if (promoAtiva()): ?>
            <p class="mt-4 inline-flex rounded-full border border-amber-300/50 bg-amber-400/15 px-4 py-2 text-sm font-semibold text-amber-200">
              Instalação por R$ <?= number_format(PROMO_INSTALL_AVISTA, 0, ',', '.') ?> à vista até <?= promoPrazoCurto() ?>
            </p>
          <?php endif; ?>
          <a href="<?= htmlspecialchars($whatsappHref, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer"
             class="mt-5 inline-flex w-full items-center justify-center rounded-full bg-[#25D366] px-5 py-3.5 text-sm font-bold uppercase tracking-wide text-white sm:w-auto sm:px-8">
            Prefiro falar no WhatsApp
          </a>
          <p class="mt-3 text-sm text-white/70">Telefone: 11 99456-6726</p>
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
  </main>

  <footer class="border-t border-white/15 bg-brand-dark/40">
    <div class="mx-auto flex max-w-site flex-col gap-3 px-4 py-8 sm:flex-row sm:items-center sm:justify-between sm:px-6">
      <p class="text-sm text-white/70">Sistema Venda Direta · sistema MMN e de venda direta há 10 anos.</p>
      <div class="flex flex-wrap gap-4 text-sm font-semibold">
        <a href="../" class="text-white/85 hover:text-white">Site</a>
        <a href="../cases/" class="text-white/85 hover:text-white">Cases</a>
        <a href="../simulador/" class="text-white/85 hover:text-white">Simulador</a>
        <a href="../blog/" class="text-white/85 hover:text-white">Blog</a>
        <a href="../sistema-venda-direta/" class="text-amber-300 hover:text-amber-200"><?= htmlspecialchars(promoRotulo('Planos e instalação'), ENT_QUOTES, 'UTF-8') ?></a>
      </div>
    </div>
    <div class="mx-auto max-w-site px-4 pb-6 sm:px-6" style="font-size:12px;color:rgba(255,255,255,.75)">CNPJ 23.775.966/0001-04 · Sede: Barueri/SP · Atendimento: Rua Oscar Gomes Cardim, 161, Vila Cordeiro, São Paulo/SP · <a href="/privacidade/" style="color:inherit;text-decoration:underline">Política de Privacidade</a></div>
  </footer>

<script>
/*
 * Rastreamento de lead — portado da /oferta/ em 11/09/2026.
 *
 * A pagina foi criada em 25/08 pra ranquear em "sistema mmn" e tinha link de
 * WhatsApp, mas nao registrava nada: nem o evento no GA4, nem o lead no banco.
 * Mandar trafego pago pra ca sem isso seria perder a medicao inteira.
 *
 * O beacon le a atribuicao da URL, nao do sessionStorage: quando o link abre
 * dentro de app (WebView), o storage e isolado e a atribuicao se perde — foi o
 * que aconteceu com o lead #6 em 26/08, que era uma venda de R$ 3.500.
 */
(function () {
  function track(nome, params) {
    if (window.gtag) gtag("event", nome, params || {});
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
    track("whatsapp_click", { page: "pagina-sistema-mmn" });
    var ref = zapRef();
    if (link.href.indexOf("text=") !== -1 && link.href.indexOf("%5Bref") === -1) {
      link.href += encodeURIComponent(" [ref " + ref + "]");
    }
    try {
      var p = new URLSearchParams(window.location.search);
      var data = new FormData();
      data.append("ref", ref);
      data.append("origem", "pagina-sistema-mmn");
      data.append("ga_client_id", (document.cookie.match(/(?:^|;\s*)_ga=GA\d+\.\d+\.(\d+\.\d+)/) || [])[1] || "");
      ["gclid", "utm_source", "utm_medium", "utm_campaign", "utm_content"].forEach(function (k) {
        var v = p.get(k);
        if (v) data.append(k, v);
      });
      data.append("page_url", window.location.href.split("#")[0]);
      navigator.sendBeacon("/zap-lead.php", data);
    } catch (e) {}
  });
})();
</script>

  <?php /*
    O formulario nao enviava page_url nem gclid: o lead #20 (23/09) entrou pelo
    form e ficou SEM ORIGEM NENHUMA no painel, enquanto o clique de WhatsApp da
    mesma pagina chegava com tudo. A diferenca era so que o beacon do zap mandava
    esses campos e o form nao.

    Preenchido por JS no envio, e nao como campo fixo no HTML, porque o valor
    depende da URL de quem chegou — que e onde vem o gclid e as UTMs do anuncio.

    05/10/2026 — faltava disparar generate_lead. O clique de WhatsApp desta pagina
    mandava whatsapp_click desde 11/09, mas o ENVIO DO FORMULARIO nao mandava
    evento nenhum: so gravava no banco. Como esta e a pagina que recebe o grupo de
    anuncio mais caro, o Google Ads ficou 30 dias marcando "0 conversoes" enquanto
    Karina (22/09), Francisco (23/09) e Alex Shimoda (01/10) chegavam pelo form.
    Quem le o painel conclui que a campanha nao converte; quem le o banco ve tres
    leads. A acao generate_lead do GA4 esta marcada como primaria na conta — ou
    seja, o lugar que deveria contar estava esperando um evento que ninguem enviava.
  */ ?>
  <script>
    (function () {
      var f = document.getElementById("contact-lead-form");
      if (!f) return;
      f.addEventListener("submit", function () {
        if (window.gtag) gtag("event", "generate_lead", { page: "pagina-sistema-mmn" });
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
  <?php $zapOrigem = 'pagina-sistema-mmn'; include __DIR__ . '/../inc/zap-gate.php'; ?>
</body>
</html>
