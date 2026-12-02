<?php
/*
[Modulo Simulador guiado SVD — PROTOTIPO]
@Author: André Gomes ( @acidcode )
@since 2026-12-02

POR QUE ISSO EXISTE: usuario, 02/12/2026: "o simulador ainda ta bem confuso...
imagina pra uma pessoa leiga usar... montar uma ferramenta tipo wizard, aonde
vamos perguntando? adicionar icones... o usuario poderia adicionar varios
planos, comparar eles".

Prototipo pra avaliar ANTES de trocar o /simulador/: noindex, fora do sitemap,
sem link no site, sem GA4 e sem o cadastro (inc/zap-gate.php) — entram quando
virar a pagina oficial. O calculo e o mesmo motor do /simulador/
(js/simulador-plano.js); js/simulador-wizard.js traduz as 10 respostas em
configuracao do motor, js/simulador-wizard-tela.js e a tela.
*/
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
</head>
<body class="wz-pagina">
  <header class="wz-topo">
    <a href="../../"><img src="../../imagens/Logo-Branco-1.webp" alt="Sistema Venda Direta" width="1000" height="300" style="width:160px;height:auto" /></a>
    <a class="wz-link" href="../">Simulador completo</a>
  </header>
  <main id="wz" aria-live="polite">
    <noscript><p>O simulador guiado precisa de JavaScript.</p></noscript>
  </main>
  <script src="../../js/simulador-plano.js?v=<?= $v('js/simulador-plano.js') ?>"></script>
  <script src="../../js/simulador-wizard.js?v=<?= $v('js/simulador-wizard.js') ?>"></script>
  <script src="../../js/simulador-wizard-tela.js?v=<?= $v('js/simulador-wizard-tela.js') ?>"></script>
</body>
</html>
