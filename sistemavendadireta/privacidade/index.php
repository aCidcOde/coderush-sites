<?php
/*
[Politica de Privacidade do SVD]
@since 2026-12-03
Usuario: "terminar de resolver as questoes de LGPD". O site passou a ligar a navegacao
ao lead (inc/jornada.php), a mandar e-mail de acompanhamento com abertura/clique
(automation/leads/follow-up.php) e a fazer analise diaria por IA sem dado pessoal
(automation/leads/claude-diario.sh). Esta pagina diz o que e coletado, pra que, por
quanto tempo e como pedir acesso/exclusao, e tem o botao de desligar a medicao neste
navegador (localStorage svd-sem-medicao: o GA4 e o js/jornada.js respeitam).
Mudou algo do que o site coleta? Atualize aqui e a data do topo.
Controlador identificado pelo nome fantasia e CNPJ (09/12/2026; a razao social nao vai
pro site, pedido do usuario). Sede do CNPJ em Barueri/SP; o endereco de Sao Paulo e o
de atendimento, como no rodape.
*/
$seoUrl = 'https://sistemavendadireta.com.br/privacidade/';
$seoTitle = 'Política de Privacidade | Sistema Venda Direta';
$seoDescription = 'Quais dados o site da Sistema Venda Direta coleta, para que servem, por quanto tempo ficam guardados e como pedir acesso, correção ou exclusão.';
$cssVersion = (string) @filemtime(__DIR__ . '/../css/site-tailwind.css');
$esc = static fn (string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= $esc($seoTitle) ?></title>
  <meta name="description" content="<?= $esc($seoDescription) ?>" />
  <meta name="robots" content="index, follow" />
  <meta name="referrer" content="strict-origin-when-cross-origin" />
  <link rel="canonical" href="<?= $esc($seoUrl) ?>" />
  <link rel="icon" type="image/svg+xml" href="../favicon.svg" />
  <link rel="alternate icon" href="../favicon.ico" />
  <link rel="apple-touch-icon" sizes="180x180" href="../apple-touch-icon.png" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&amp;family=Roboto:wght@300;400;500;700&amp;display=swap" />
  <link rel="stylesheet" href="../css/site-tailwind.css?v=<?= $esc($cssVersion) ?>" />
  <link rel="stylesheet" href="../css/site-optimizations.css?v=<?= (string) @filemtime(__DIR__ . '/../css/site-optimizations.css') ?>" />
  <link rel="stylesheet" href="../css/styles.css?v=<?= $esc($cssVersion) ?>" />
  <?php include __DIR__ . '/../inc/analytics.php'; ?>
  <style>
    .priv { max-width: 48rem; }
    .priv h1 { font-family: var(--font-heading, Montserrat), system-ui, sans-serif; font-weight: 700; font-size: clamp(1.8rem, 4vw, 2.4rem); line-height: 1.2; margin: 0; }
    .priv .atualizado { margin: 10px 0 0; color: rgba(255,255,255,.7); font-size: .9rem; }
    .priv h2 { font-family: var(--font-heading, Montserrat), system-ui, sans-serif; font-weight: 700; font-size: 1.25rem; margin: 2.2rem 0 .6rem; }
    .priv p, .priv li { color: rgba(255,255,255,.9); line-height: 1.7; }
    .priv p { margin: 0 0 .9rem; }
    .priv ul { margin: 0 0 1rem; padding-left: 1.2rem; list-style: disc; }
    .priv li { margin: 0 0 .4rem; }
    .priv a { color: #fcd34d; text-decoration: underline; }
    .priv strong { color: #fff; }
    .priv .tabela { overflow-x: auto; margin: 0 0 1rem; }
    .priv table { width: 100%; border-collapse: collapse; font-size: .92rem; min-width: 30rem; }
    .priv th, .priv td { text-align: left; padding: .55rem .7rem; border-bottom: 1px solid rgba(255,255,255,.15); vertical-align: top; }
    .priv th { color: #fcd34d; font-weight: 600; }
    .priv code { font-size: .88em; background: rgba(255,255,255,.1); padding: 1px 6px; border-radius: 6px; }
    .priv .caixa { margin: 1rem 0 0; padding: 1.1rem 1.2rem; border: 1px solid rgba(252,211,77,.45); border-radius: 16px; background: rgba(252,211,77,.08); }
    .priv .caixa p { margin: 0 0 .7rem; }
    .priv button.btn-medicao { display: inline-flex; padding: .6rem 1.1rem; border-radius: 999px; border: 1px solid rgba(255,255,255,.7); background: transparent;
      color: #fff; font: 600 .95rem Roboto, system-ui, sans-serif; cursor: pointer; }
    .priv button.btn-medicao:hover { background: rgba(255,255,255,.1); }
  </style>
</head>
<body class="bg-brand text-white antialiased font-[var(--font-body)] site-optimized">
  <header class="border-b border-white/10 bg-brand/95">
    <div class="mx-auto max-w-site px-4 sm:px-6">
      <nav class="flex items-center justify-between gap-4 py-3" aria-label="Menu principal">
        <a href="../" class="block" aria-label="Sistema Venda Direta">
          <img decoding="async" src="../imagens/Logo-Branco-1.webp" alt="Sistema Venda Direta"
            class="h-auto w-[165px] sm:w-[210px] lg:w-[260px]" width="1000" height="300" />
        </a>
        <a href="../" class="hidden rounded-full border border-white/70 px-4 py-2 text-sm font-medium transition hover:bg-white/10 md:inline-flex">
          Voltar para o site
        </a>
      </nav>
    </div>
  </header>

  <main id="conteudo" class="mx-auto max-w-site px-4 py-10 sm:px-6">
    <article class="priv">
      <h1>Política de Privacidade</h1>
      <p class="atualizado">Última atualização: 09/12/2026</p>

      <p>Esta página explica quais dados o site <strong>sistemavendadireta.com.br</strong> coleta, para que servem, por quanto tempo ficam guardados e como você pode pedir acesso, correção ou exclusão, conforme a Lei Geral de Proteção de Dados (Lei 13.709/2018).</p>
      <p>O responsável pelos dados (controlador) é a <strong>Sistema Venda Direta</strong>, CNPJ 23.775.966/0001-04, com sede em Barueri/SP e atendimento na Rua Oscar Gomes Cardim, 161, Vila Cordeiro, São Paulo/SP, CEP 04580-040. Canal de privacidade: <a href="mailto:contato@sistemavendadireta.com.br?subject=Privacidade">contato@sistemavendadireta.com.br</a>.</p>

      <h2>1. O que coletamos</h2>
      <p><strong>Quando você se cadastra</strong> para abrir o simulador ou a demonstração, para falar no WhatsApp ou pelo formulário de contato:</p>
      <ul>
        <li>nome, WhatsApp e, se você informar, e-mail e mensagem;</li>
        <li>a página e a campanha pela qual você chegou (por exemplo, um anúncio do Google);</li>
        <li>o endereço IP e o navegador usados no cadastro, para segurança e bloqueio de spam.</li>
      </ul>
      <p><strong>Enquanto você navega</strong>, por meio de um cookie nosso e do Google Analytics:</p>
      <ul>
        <li>as páginas visitadas, o tempo em cada uma e o que você usou no site (simulador, demonstração, galeria de telas, cases);</li>
        <li>de onde veio cada visita (busca, anúncio, link, e-mail) e o tipo de aparelho (celular ou computador).</li>
      </ul>
      <p>Antes do cadastro, esses dados de navegação não identificam você: ficam ligados só a um código aleatório do navegador. <strong>Depois do cadastro</strong>, passam a fazer parte do seu atendimento, para que a nossa equipe saiba o que você já viu e não repita perguntas.</p>
      <p>Os planos que você monta no simulador ficam salvos <strong>no seu navegador</strong>, não no nosso servidor. O link de um plano só chega até nós se você usar a opção de levá-lo para uma IA ou de compartilhá-lo.</p>
      <p><strong>Nos e-mails de acompanhamento</strong>, registramos se a mensagem foi aberta e em qual link você clicou.</p>

      <h2>2. Para que usamos</h2>
      <ul>
        <li>Responder o seu contato e mostrar o sistema.</li>
        <li>Fazer o acompanhamento comercial. Isso inclui até três e-mails de acompanhamento, se você informou e-mail. Dá para parar de recebê-los a qualquer momento pelo link no rodapé de cada mensagem.</li>
        <li>Organizar o atendimento: uma análise automática resume o seu comportamento no site e nos e-mails, para a equipe saber a quem responder primeiro. Essa análise é feita <strong>sem o seu nome, telefone ou e-mail</strong>.</li>
        <li>Entender o que gera interesse no site e melhorar as páginas e o simulador.</li>
        <li>Medir o resultado das nossas campanhas de anúncio. Para isso, quando você se cadastra, o site envia ao Google uma versão criptografada (hash) do seu telefone e e-mail, que serve só para o Google Ads saber que o anúncio gerou um contato. Quando você abre o WhatsApp pelo site, o Google Ads também recebe esse aviso. As ferramentas do Google são carregadas pelo Google Tag Manager, que não grava dados próprios e também fica desligado quando você desliga a medição.</li>
        <li>Mostrar anúncios do Sistema Venda Direta a quem já visitou o site (<strong>remarketing</strong>), no Google, no YouTube e em sites parceiros do Google. Para isso, o Google Ads registra que o seu navegador passou por aqui. Não enviamos ao Google o seu nome, telefone ou e-mail para isso. Você pode desligar no item 6 (vale para este navegador) ou nas <a href="https://adssettings.google.com/" rel="noopener" target="_blank">configurações de anúncios do Google</a>.</li>
        <li>Proteger o site contra spam e uso indevido.</li>
      </ul>
      <p><strong>Base legal (LGPD, art. 7º):</strong> procedimentos preliminares a um contrato, a seu pedido (inciso V), e legítimo interesse (inciso IX) para a medição, o remarketing e o acompanhamento, sempre com a opção de se opor (veja os itens 5 e 6).</p>

      <h2>3. Com quem compartilhamos</h2>
      <p>Não vendemos seus dados. Eles passam apenas pelos serviços que fazem o site e o atendimento funcionarem:</p>
      <ul>
        <li><strong>Google</strong> (Analytics e Ads), para medição e remarketing;</li>
        <li><strong>provedor de e-mail</strong>, para os contatos e os e-mails de acompanhamento;</li>
        <li><strong>Cloudflare</strong>, rede que entrega e protege o site;</li>
        <li><strong>Anthropic</strong> (Claude), que faz a análise diária do comportamento, sem nome, telefone ou e-mail;</li>
        <li><strong>WhatsApp</strong> (Meta), quando você conversa com a gente por lá.</li>
      </ul>
      <p>Alguns desses serviços ficam fora do Brasil. Eles tratam os dados conforme as próprias políticas e os padrões de proteção aceitos pela LGPD para transferência internacional.</p>

      <h2>4. Por quanto tempo guardamos</h2>
      <ul>
        <li><strong>Navegação</strong> (páginas e ações no site): 13 meses.</li>
        <li><strong>IP e navegador do cadastro</strong>: 6 meses.</li>
        <li><strong>Dados do cadastro</strong>: enquanto houver conversa comercial e por até 24 meses depois do último contato. Depois disso, o cadastro é anonimizado. Se você virar cliente, guardamos pelo prazo que o contrato e a lei exigirem.</li>
        <li><strong>E-mails de acompanhamento</strong>: param na hora em que você se descadastra.</li>
      </ul>

      <h2>5. Cookies e armazenamento no navegador</h2>
      <div class="tabela">
        <table>
          <thead><tr><th>Nome</th><th>Para quê</th><th>Duração</th></tr></thead>
          <tbody>
            <tr><td><code>svd_vid</code></td><td>código aleatório que liga as páginas visitadas (o percurso no site)</td><td>1 ano</td></tr>
            <tr><td><code>_ga</code>, <code>_ga_*</code></td><td>Google Analytics</td><td>até 2 anos</td></tr>
            <tr><td><code>_gcl_au</code>, <code>_gcl_aw</code></td><td>Google Ads: liga o contato ao anúncio que trouxe a visita</td><td>90 dias</td></tr>
            <tr><td>cookies do Google (domínios do Google e do DoubleClick)</td><td>Google Ads: remarketing, mostrar nossos anúncios a quem já visitou o site</td><td>até 13 meses</td></tr>
            <tr><td><code>svd-lead-contato</code> (armazenamento local)</td><td>lembra o seu cadastro para não pedir de novo</td><td>até você limpar o navegador</td></tr>
            <tr><td><code>svd-sim-*</code> (armazenamento local)</td><td>planos salvos no simulador</td><td>até você limpar o navegador</td></tr>
          </tbody>
        </table>
      </div>
      <p>Você pode apagar ou bloquear cookies nas configurações do navegador. O site continua funcionando, mas pode pedir o cadastro de novo.</p>

      <div class="caixa" id="medicao">
        <p><strong>Desligar a medição neste navegador</strong></p>
        <p id="medicao-estado">A medição (Google Analytics, Google Ads com remarketing e percurso no site) está <strong>ligada</strong> neste navegador.</p>
        <button type="button" class="btn-medicao" id="medicao-btn">Desligar a medição</button>
      </div>

      <h2>6. Seus direitos</h2>
      <p>A qualquer momento, você pode pedir:</p>
      <ul>
        <li>confirmação de que tratamos seus dados e acesso a eles;</li>
        <li>correção de dados incompletos ou desatualizados;</li>
        <li>exclusão dos dados (o cadastro, o percurso no site e o histórico de e-mails);</li>
        <li>portabilidade;</li>
        <li>informação sobre com quem compartilhamos;</li>
        <li>oposição ao tratamento por legítimo interesse, inclusive à medição e aos e-mails de acompanhamento.</li>
      </ul>
      <p>Escreva para <a href="mailto:contato@sistemavendadireta.com.br?subject=Privacidade">contato@sistemavendadireta.com.br</a> com o assunto “Privacidade”, ou chame no WhatsApp <a href="https://wa.me/5511994566726">11 99456-6726</a>. Respondemos em até 15 dias. Você também pode reclamar à Autoridade Nacional de Proteção de Dados (ANPD).</p>

      <h2>7. Mudanças</h2>
      <p>Se esta política mudar, a data no topo é atualizada.</p>
    </article>
  </main>

  <footer class="mt-10 border-t border-white/15">
    <div class="mx-auto max-w-site px-4 py-8 text-sm text-white/80 sm:px-6">
      Sistema Venda Direta · CNPJ 23.775.966/0001-04 · Sede: Barueri/SP · Atendimento: Rua Oscar Gomes Cardim, 161, Vila Cordeiro, São Paulo/SP · <a href="mailto:contato@sistemavendadireta.com.br" class="underline">contato@sistemavendadireta.com.br</a>
    </div>
  </footer>

  <script>
    (function () {
      var CHAVE = "svd-sem-medicao";
      var estado = document.getElementById("medicao-estado"), btn = document.getElementById("medicao-btn");
      function desligada() { try { return localStorage.getItem(CHAVE) === "1"; } catch (e) { return false; } }
      function mostra() {
        var off = desligada();
        estado.innerHTML = "A medição (Google Analytics, Google Ads com remarketing e percurso no site) está <strong>" + (off ? "desligada" : "ligada") + "</strong> neste navegador.";
        btn.textContent = off ? "Religar a medição" : "Desligar a medição";
      }
      btn.addEventListener("click", function () {
        try {
          if (desligada()) {
            localStorage.removeItem(CHAVE);
          } else {
            localStorage.setItem(CHAVE, "1");
            // apaga o codigo da jornada e os cookies do Google Analytics e do Google Ads deste navegador
            localStorage.removeItem("svd-vid");
            document.cookie.split(";").forEach(function (c) {
              var n = c.split("=")[0].trim();
              if (n === "svd_vid" || n === "_ga" || n.indexOf("_ga_") === 0 || n.indexOf("_gcl_") === 0) {
                document.cookie = n + "=; path=/; max-age=0";
                document.cookie = n + "=; path=/; domain=.sistemavendadireta.com.br; max-age=0";
              }
            });
          }
        } catch (e) {}
        mostra();
      });
      mostra();
    })();
  </script>
</body>
</html>
