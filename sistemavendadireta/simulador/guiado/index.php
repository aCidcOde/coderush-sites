<?php
/*
[Modulo Simulador guiado SVD — PROTOTIPO]
@Author: André Gomes ( @acidcode )
@since 2026-12-02

POR QUE ISSO EXISTE: usuario, 02/12/2026: "o simulador ainda ta bem confuso...
imagina pra uma pessoa leiga usar... montar uma ferramenta tipo wizard, aonde
vamos perguntando? adicionar icones... o usuario poderia adicionar varios
planos, comparar eles".

PUBLICO DESDE 02/12/2026 (tarde): o /simulador/ pergunta, logo depois do
cadastro, se a pessoa quer o modo guiado (este, recomendado) ou o avancado
(usuario: "logo quando liberar ja tem que aparecer se ele quer fazer com o
wizard ou abrir o modo avancado"). Passa pelo mesmo cadastro (inc/zap-gate.php
trata todo /simulador/*) e tem GA4. Segue noindex: a pagina indexavel e o
/simulador/; esta e um modo dele. O calculo e o mesmo motor
(js/simulador-plano.js); js/simulador-wizard.js traduz as 10 respostas em
configuracao do motor, js/simulador-wizard-tela.js e a tela.
*/
require_once __DIR__ . '/../../inc/promo.php';
$v = static fn (string $arq): string => (string) @filemtime(__DIR__ . '/../../' . $arq);
?><!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <meta name="robots" content="noindex, nofollow" />
  <title>Simulador guiado de plano de bônus | Sistema Venda Direta</title>
  <link rel="icon" type="image/svg+xml" href="../../favicon.svg" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Montserrat:wght@600;700;800&amp;family=Roboto:wght@400;500;600;700&amp;display=swap" />
  <style>:root{--font-heading:"Montserrat",sans-serif;--font-body:"Roboto",sans-serif}body{margin:0}</style>
  <link rel="stylesheet" href="../../css/simulador-wizard.css?v=<?= $v('css/simulador-wizard.css') ?>" />
  <?php include __DIR__ . '/../../inc/analytics.php'; ?>
  <?php /* cadastro antes do simulador: trava ANTES de pintar (quem destrava e o inc/zap-gate.php) */ ?>
  <style>html.zg-sim-travado #wz{filter:blur(6px);pointer-events:none;user-select:none}</style>
  <script>/* 09/12/2026: quem ja se identificou (svd-lead-contato, inc/zap-gate.php) nao trava */(function(){var l=null;try{l=JSON.parse(localStorage.getItem("svd-lead-contato")||"null")}catch(e){}try{if(sessionStorage.getItem("svd-sim-liberado")!=="1"&&!(l&&l.nome&&l.whatsapp)){document.documentElement.classList.add("zg-sim-travado")}}catch(e){}})()</script>
</head>
<body class="wz-pagina">
  <header class="wz-topo">
    <a href="../../"><img src="../../imagens/Logo-Branco-1.webp" alt="Sistema Venda Direta" width="1000" height="300" style="width:160px;height:auto" /></a>
    <a class="wz-topo-btn" href="../?modo=avancado"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h10M18 7h2M4 17h4M12 17h8"/><circle cx="16" cy="7" r="2"/><circle cx="10" cy="17" r="2"/></svg><span>Modo avançado</span></a>
  </header>
  <main id="wz" aria-live="polite">
    <noscript><p>O simulador guiado precisa de JavaScript.</p></noscript>
  </main>
  <script src="../../js/simulador-plano.js?v=<?= $v('js/simulador-plano.js') ?>"></script>
  <script src="../../js/simulador-wizard.js?v=<?= $v('js/simulador-wizard.js') ?>"></script>
  <script src="../../js/simulador-ia.js?v=<?= $v('js/simulador-ia.js') ?>"></script>
  <script src="../../js/simulador-wizard-tela.js?v=<?= $v('js/simulador-wizard-tela.js') ?>"></script>
  <?php $zapOrigem = 'simulador-guiado'; include __DIR__ . '/../../inc/zap-tracking.php'; ?>
</body>
</html>
