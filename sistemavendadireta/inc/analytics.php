<?php
/*
[Modulo Analytics SVD]
@Author: André Gomes ( @acidcode )
@since 2026-08-02
Snippet Google Analytics 4 compartilhado por todas as paginas do SVD.
Enquanto SVD_GA4_ID estiver vazio, nao emite nada — seguro pra deploy antes de criar a property.
Preencher com o Measurement ID (formato G-XXXXXXXXXX) quando a property GA4 for criada.
*/

const SVD_GA4_ID = 'G-4107EVTE0Q';

/*
GOOGLE ADS — 07/12/2026. A conta tinha a conversao "Whatsapp - Sistema Venda Direta"
marcada como PRINCIPAL, mas o site nunca carregou a tag do Ads: so o GA4. Zero
disparo desde sempre, e o pessoal do Google, na reuniao de 07/12, apontou que
faltava o gatilho do botao de WhatsApp. O disparo sai do inc/zap-gate.php, quando
o WhatsApp abre de fato (depois do cadastro, ou direto pra quem ja se identificou).

Fica de fora: aparelho da equipe e robo (svdInterno) e quem desligou a medicao na
/privacidade/. allow_ad_personalization_signals=false porque a politica de
privacidade fala em MEDIR campanha, nao em remarketing — liberar remarketing e
decisao do usuario e pede atualizar a politica antes.
*/
const SVD_ADS_ID = 'AW-1018451768';
const SVD_ADS_CONVERSOES = ['whatsapp' => 'AW-1018451768/k1oFCNfL9M8CELiu0eUD'];

/*
GOOGLE TAG MANAGER — 07/12/2026. Conteiner criado pelo pessoal do Google na reuniao
de 07/12 e instalado a pedido do usuario ("adicionar isso em todas as paginas").
No dia da instalacao ele estava VAZIO (versao 1, nenhuma tag nem acionador).

ATENCAO a quem mexer no GTM: o GA4 (SVD_GA4_ID) e o Google Ads (SVD_ADS_ID, com a
conversao do WhatsApp) ja carregam por este arquivo. Criar no GTM tag de GA4, de
conversao de WhatsApp ou de "vinculador de conversoes" duplica visita, evento e
conversao. No GTM entra so o que for novo.

Mesma regra do Ads: fora pra equipe, robo e quem desligou a medicao na /privacidade/.
Excecao: ?gtm_debug= (modo de visualizacao do Tag Assistant) carrega sempre, pra
quem testa de um aparelho marcado como equipe.
*/
const SVD_GTM_ID = 'GTM-5GVDDWJR';

/*
GA4 PELO GTM — 07/12/2026. O usuario pediu pra tirar o GA4 do codigo ("pode remover o
analytics do site, senao da conflito.. vou por no tag manager"; "remove so o
analytics"). Avisado antes, e escolheu "remover agora": ate a tag do GA4 ser
publicada no GTM nao ha medicao no GA4 — e o generate_lead importado (conversao
PRINCIPAL das campanhas) para nesse intervalo.

O que continua aqui: o Google Ads (tag + conversao do WhatsApp), o GTM, os
gtag("event", ...) do site inteiro e as regras de equipe/robo/"desligar medicao" —
o GTM ja nao carrega pra quem esta fora, entao o GA4 dele tambem nao.
Voltar o GA4 pro codigo: SVD_GA4_PELO_GTM = false (e apagar a tag do GA4 no GTM,
senao conta em dobro).
*/
const SVD_GA4_PELO_GTM = true;

/*
GOOGLE ADS PELO GTM — 07/12/2026, logo depois do GA4. O usuario, com a consultora
do Google: "tem que remover as do google ads, vai ficar so pelo tag manager".
Sai do codigo a tag AW-1018451768 e a conversao "Whatsapp - Sistema Venda Direta"
(svdConversaoAds vira no-op). No GTM a conversao usa o acionador de evento
personalizado svd_whatsapp_aberto (inc/zap-gate.php) — nunca "clique em wa.me",
que conta quem desiste na caixa de cadastro — com ID 1018451768 e rotulo
k1oFCNfL9M8CELiu0eUD, mais o Vinculador de conversoes em todas as paginas (e ele
que grava o _gcl_aw; sem ele a conversao perde o anuncio).
Voltar o Ads pro codigo: SVD_ADS_PELO_GTM = false (e pausar a tag do Ads no GTM).
*/
const SVD_ADS_PELO_GTM = true;

if (SVD_GA4_ID !== ''): ?>
<!-- Google tag (gtag.js) -->
<?php /*
gtag.js e o maior arquivo isolado do site: 187 KB, mais que todas as imagens
somadas depois da conversao pra WebP. Nao da pra remover — e ele que registra a
conversao que a campanha usa pra aprender.

O que da pra fazer e nao pagar o handshake do zero. preconnect abre DNS, TCP e
TLS com o googletagmanager antes de o script ser pedido; sem isso a conexao so
comeca quando o parser chega na tag. Em 3G/4G isso costuma valer algumas centenas
de ms no carregamento, e velocidade entra na nota de experiencia da pagina do
Indice de Qualidade — que esta abaixo da media em quase toda palavra da campanha.

crossorigin no dominio que serve o script: sem isso o navegador abre DUAS
conexoes, uma anonima pro preconnect e outra pro download, e o ganho vira zero.
*/ ?>
<link rel="preconnect" href="https://www.googletagmanager.com" crossorigin />
<link rel="dns-prefetch" href="https://www.googletagmanager.com" />
<?php if (!SVD_GA4_PELO_GTM): ?>
<script async src="https://www.googletagmanager.com/gtag/js?id=<?= htmlspecialchars(SVD_GA4_ID, ENT_QUOTES, 'UTF-8') ?>"></script>
<?php endif; ?>
<script>
  window.dataLayer = window.dataLayer || [];
<?php if (SVD_GA4_PELO_GTM): ?>
  // GA4 pelo GTM (07/12/2026): o GA4 que o GTM carrega so recebe a page_view. Evento
  // de gtag() sem send_to ia so pro Google Ads (testado: g/collect nao saia). Com
  // send_to apontando pro GA4 ele chega — entao todo evento do site sem destino
  // explicito ganha o send_to do GA4. Conversao do Ads ja vai com send_to proprio.
  function svdGtag(){dataLayer.push(arguments);}
  function gtag(c, nome, p) {
    if (c === "event" && !(p && p.send_to)) {
      var q = { send_to: "<?= htmlspecialchars(SVD_GA4_ID, ENT_QUOTES, 'UTF-8') ?>" };
      for (var k in (p || {})) { if (Object.prototype.hasOwnProperty.call(p, k)) q[k] = p[k]; }
      return svdGtag(c, nome, q);
    }
    return svdGtag.apply(null, arguments);
  }
<?php else: ?>
  function gtag(){dataLayer.push(arguments);}
<?php endif; ?>
  gtag('js', new Date());
  // trafego interno (03/12/2026): aparelho da equipe (abriu o painel de leads ou
  // entrou com ?interno=1; ?interno=0 desfaz) e navegador automatizado ficam fora
  // da medicao de interesse — o coletor (ga-stats.py) exclui interno=1|robo
  // LGPD (03/12/2026): "desligar a medicao" na /privacidade/ — sem GA4 neste navegador
  try { if (localStorage.getItem("svd-sem-medicao") === "1") window["ga-disable-<?= htmlspecialchars(SVD_GA4_ID, ENT_QUOTES, 'UTF-8') ?>"] = true; } catch (e) {}
  var svdInterno = "";
  try {
    if (/[?&]interno=1(&|$)/.test(location.search)) localStorage.setItem("svd-interno", "1");
    if (/[?&]interno=0(&|$)/.test(location.search)) localStorage.removeItem("svd-interno");
    svdInterno = localStorage.getItem("svd-interno") === "1" ? "1" : "";
  } catch (e) {}
  if (!svdInterno && navigator.webdriver) svdInterno = "robo";
  if (svdInterno) gtag("set", { interno: svdInterno, traffic_type: "internal" });
<?php if (!SVD_GA4_PELO_GTM): ?>
  gtag('config', '<?= htmlspecialchars(SVD_GA4_ID, ENT_QUOTES, 'UTF-8') ?>');
<?php endif; ?>
  // quem e medido (07/12/2026): fora equipe, robo e quem desligou a medicao.
  // Vale pro Ads no codigo (se SVD_ADS_PELO_GTM = false) e pro GTM.
  var svdAds = !svdInterno;
  try { if (localStorage.getItem("svd-sem-medicao") === "1") svdAds = false; } catch (e) {}
<?php if (SVD_ADS_PELO_GTM): ?>
  // Google Ads pelo GTM — ver SVD_ADS_PELO_GTM no topo. Sem tag nem conversao aqui.
  window.svdConversaoAds = function () {};
<?php else: ?>
<?php if (SVD_GA4_PELO_GTM): ?>
  // sem o GA4 no codigo, a biblioteca do gtag vem pela tag do Ads (so pra quem e medido)
  if (svdAds) {
    (function (d) {
      var s = d.createElement("script");
      s.async = true;
      s.src = "https://www.googletagmanager.com/gtag/js?id=<?= SVD_ADS_ID ?>";
      d.head.appendChild(s);
    })(document);
  }
<?php endif; ?>
  if (svdAds) gtag('config', '<?= SVD_ADS_ID ?>', { allow_ad_personalization_signals: false });
  window.svdConversaoAds = function (tipo) {
    var alvo = (<?= json_encode(SVD_ADS_CONVERSOES, JSON_UNESCAPED_SLASHES) ?>)[tipo];
    if (svdAds && alvo && typeof gtag === "function") gtag("event", "conversion", { send_to: alvo, transport_type: "beacon" });
  };
<?php endif; ?>
  // Google Tag Manager (07/12/2026) — ver SVD_GTM_ID no topo
  if (svdAds || /[?&]gtm_debug=/.test(location.search)) {
    (function (d) {
      var s = d.createElement("script");
      s.async = true;
      s.src = "https://www.googletagmanager.com/gtm.js?id=<?= SVD_GTM_ID ?>";
      d.head.appendChild(s);
    })(document);
  }
  // Formulario da pagina aceito (07/12/2026): o enviar-contato.php grava o lead e volta
  // com ?mail=ok. Acionador do GTM pra conversao "Formulario Contato - SVD": o de envio
  // de formulario do GTM disparava, mas a pagina troca na hora (POST + redirect) e o
  // pedido principal da conversao se perdia (teste no Chrome: so o 1p-conversion saia).
  // Uma vez por endereco na sessao: recarregar a tela de sucesso nao conta de novo.
  try {
    if (/[?&]mail=ok(&|$)/.test(location.search)) {
      var svdFormOk = "svd-form-ok:" + location.pathname + location.search;
      if (!sessionStorage.getItem(svdFormOk)) {
        sessionStorage.setItem(svdFormOk, "1");
        dataLayer.push({ event: "svd_formulario_enviado", svd_pagina: location.pathname });
      }
    }
  } catch (e) {}
</script>
<?php endif; ?>
<?php /* jornada do visitante (03/12/2026): por onde andou, quantas vezes voltou — inc/jornada.php */ ?>
<script src="/js/jornada.js?v=<?= (string) @filemtime(__DIR__ . '/../js/jornada.js') ?>" defer></script>
<?php /*
ATRIBUICAO GUARDADA NA ENTRADA, em qualquer pagina — 27/10/2026.

Quem gravava gclid e UTMs na sessao era o js/scripts.js, que a /sistema-mmn/ nao
carrega. Resultado: o lead #50 (26/10) clicou no anuncio do grupo MMN, leu a
pagina por 9 minutos, foi pra home e chamou no WhatsApp — e entrou no banco como
"home", sem gclid, sem campanha. Primeiro lead em 21 dias, contado como organico.

Aqui porque este include esta no head de TODA pagina; o scripts.js continua
fazendo o mesmo, e repetir e inofensivo (so acrescenta chave que veio na URL).
*/ ?>
<script>
  (function () {
    try {
      var p = new URLSearchParams(location.search), chave = "svd-attribution", s = {}, mudou = false;
      try { s = JSON.parse(sessionStorage.getItem(chave) || "{}"); } catch (e) {}
      // utm_source=site|blog e etiqueta de link INTERNO antigo (cache, post compartilhado):
      // nao pode sobrescrever a campanha de quem chegou pelo anuncio.
      var interno = /^(site|blog)$/.test(p.get("utm_source") || "");
      ["gclid", "utm_source", "utm_medium", "utm_campaign", "utm_content"].forEach(function (k) {
        var v = p.get(k);
        if (v && !(interno && k !== "gclid")) { s[k] = v; mudou = true; }
      });
      // 07/12/2026: no iPhone (e no YouTube/Discover da Performance Max) o Google manda
      // gbraid/wbraid no lugar do gclid. Sem isto o lead entrava como "Direto ou organico".
      // Vira utm google/cpc (o painel mostra "Google Ads (sem gclid)"); o gclid real, se
      // vier, continua mandando.
      if (!s.gclid && !s.utm_medium && (p.get("gbraid") || p.get("wbraid"))) {
        s.utm_source = "google"; s.utm_medium = "cpc"; s.utm_content = p.get("gbraid") ? "gbraid" : "wbraid"; mudou = true;
      }
      if (mudou) sessionStorage.setItem(chave, JSON.stringify(s));
    } catch (e) {}
  })();
</script>
<?php /*
CLIQUE NA DEMONSTRACAO, em qualquer pagina — 27/10/2026.

A Promocao de Fim de Ano poe a demonstracao sem cadastro como chamada principal
do anuncio. Ela abre em outro dominio (painel.), onde o GA4 do site nao existe:
sem este evento, o clique que a campanha nova promete seria invisivel, e a
leitura de novembro voltaria a contar so WhatsApp. Delegado no document porque
o link aparece em lugar diferente em cada pagina (cabecalho, hero, faixa do blog).

27/11/2026: a demonstracao passou a pedir nome e WhatsApp antes de abrir. Nas
paginas com o inc/zap-gate.php (todas as que tem link da demo), o cadastro
intercepta o clique antes deste handler e ele mesmo manda o demo_click quando a
demonstracao abre. Este fica de rede de seguranca pra pagina sem o cadastro.
*/ ?>
<?php /*
CLIQUE EM CHAMADA INTERNA — 26/11/2026.

Os links do site e dos posts pra /sistema-mmn/, /sistema-venda-direta/ e
/simulador/ levavam UTM (utm_source=site|blog). UTM em link interno abre sessao
nova no GA4 com a origem trocada e, no svd-attribution acima, sobrescrevia a
campanha de quem veio do anuncio — o lead do Google Ads entrava como "simulador"
ou "cta-artigo". Os links ficaram limpos; quem mede o clique agora e este evento.
*/ ?>
<script>
  document.addEventListener("click", function (ev) {
    var a = ev.target.closest && ev.target.closest("a[href]");
    if (!a || typeof window.gtag !== "function" || a.host !== location.host) return;
    var destino = (a.pathname.match(/^\/(sistema-mmn|sistema-venda-direta|simulador|cases|blog)\//) || [])[1];
    if (!destino || a.pathname === location.pathname) return;
    window.gtag("event", "cta_interno", { page: location.pathname, destino: destino });
  });
</script>
<script>
  document.addEventListener("click", function (ev) {
    var a = ev.target.closest && ev.target.closest('a[href*="painel.sistemavendadireta.com.br/primeiros-passos"]');
    if (!a || typeof window.gtag !== "function") return;
    window.gtag("event", "demo_click", { page: location.pathname, link_url: a.href.split("?")[0] });
  });
</script>
