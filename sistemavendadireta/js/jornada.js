/*
[Jornada do visitante] @since 2026-12-03
Usuario: "saber por onde o cara navegou [...] que ele foi no demo, que ele foi no
simulador, que acessou uma vez, ai acessou no outro dia [...] quantas vezes voltou".
Cada aparelho ganha um id aleatorio (cookie svd_vid + localStorage, 1 ano) e manda pro
/jornada.php: pagina vista (com a origem da visita), tempo na pagina e os eventos que
ja vao pro GA4 e importam pro comercial. O cookie vai junto no cadastro
(enviar-contato.php), que liga o lead a esta trilha. Sem dado pessoal aqui.
Navegador automatizado (navigator.webdriver) nao grava.
*/
(function () {
  "use strict";
  if (window.SVDJORNADA || navigator.webdriver) return;
  var ENDPOINT = "/jornada.php";

  function ls(k, v) {
    try {
      if (arguments.length === 1) return window.localStorage.getItem(k);
      window.localStorage.setItem(k, v);
    } catch (e) {}
    return null;
  }
  function novoId() {
    var a = new Uint8Array(12), i;
    try { window.crypto.getRandomValues(a); } catch (e) { for (i = 0; i < 12; i++) a[i] = Math.floor(Math.random() * 256); }
    var s = "";
    for (i = 0; i < a.length; i++) s += ("0" + a[i].toString(16)).slice(-2);
    return s;
  }
  // Aviso de privacidade (LGPD, 03/12/2026): uma vez por navegador, ate "Entendi".
  // Discreto, embaixo a esquerda; no celular deixa livre o botao flutuante do WhatsApp.
  (function aviso() {
    if (ls("svd-aviso-privacidade") === "1" || location.pathname.indexOf("/privacidade/") === 0) return;
    var st = document.createElement("style");
    st.textContent = ".svd-aviso{position:fixed;left:16px;bottom:16px;z-index:40;max-width:380px;padding:14px 16px;border-radius:16px;"
      + "background:#0b1d42;color:#fff;border:1px solid rgba(255,255,255,.22);box-shadow:0 12px 30px rgba(0,0,0,.35);font:14px/1.5 Roboto,system-ui,sans-serif}"
      + ".svd-aviso p{margin:0 0 10px}.svd-aviso a{color:#fcd34d;text-decoration:underline}"
      + ".svd-aviso button{all:unset;cursor:pointer;display:inline-block;padding:7px 16px;border-radius:999px;background:#fcd34d;color:#04173a;font-weight:700;font-size:13px}"
      + ".svd-aviso button:focus-visible{outline:2px solid #fff;outline-offset:2px}"
      + "@media(max-width:640px){.svd-aviso{left:12px;right:84px;bottom:12px;max-width:none;font-size:13px;padding:12px 14px}}"
      + (location.pathname.indexOf("/simulador/") === 0 ? ".svd-aviso{bottom:96px}@media(max-width:640px){.svd-aviso{bottom:96px}}" : "");
    var d = document.createElement("div");
    d.className = "svd-aviso";
    d.setAttribute("role", "region");
    d.setAttribute("aria-label", "Aviso de privacidade");
    d.innerHTML = '<p>Usamos cookies para medir o uso do site e entender o que você procura. Veja a <a href="/privacidade/">Política de Privacidade</a>.</p><button type="button">Entendi</button>';
    d.querySelector("button").addEventListener("click", function () { ls("svd-aviso-privacidade", "1"); d.remove(); });
    document.head.appendChild(st);
    document.body.appendChild(d);
  })();

  // "Desligar a medicao" (/privacidade/): sem jornada e sem o cookie dela
  if (ls("svd-sem-medicao") === "1") {
    try { document.cookie = "svd_vid=; path=/; max-age=0"; } catch (e) {}
    window.SVDJORNADA = { vid: "", evento: function () {} };
    return;
  }

  var doCookie = (document.cookie.match(/(?:^|;\s*)svd_vid=([a-f0-9]{16,32})/) || [])[1];
  var vid = doCookie || ls("svd-vid") || "";
  if (!/^[a-f0-9]{16,32}$/.test(vid)) vid = novoId();
  ls("svd-vid", vid);
  try {
    document.cookie = "svd_vid=" + vid + "; path=/; max-age=31536000; SameSite=Lax" + (location.protocol === "https:" ? "; Secure" : "");
  } catch (e) {}
  var interno = ls("svd-interno") === "1";

  function envia(corpo) {
    corpo.vid = vid;
    if (interno) corpo.interno = 1;
    var txt = JSON.stringify(corpo);
    try {
      if (navigator.sendBeacon && navigator.sendBeacon(ENDPOINT, new Blob([txt], { type: "text/plain" }))) return;
    } catch (e) {}
    try { fetch(ENDPOINT, { method: "POST", body: txt, keepalive: true, credentials: "same-origin" }); } catch (e) {}
  }

  // pagina vista, com a origem (anuncio, busca, IA, link no WhatsApp...)
  var q = new URLSearchParams(location.search), dados = {};
  ["utm_source", "utm_medium", "utm_campaign", "utm_content"].forEach(function (k) {
    var v = q.get(k);
    if (v) dados[k] = v.slice(0, 80);
  });
  if (q.get("gclid")) dados.gclid = 1;
  try {
    var h = document.referrer ? new URL(document.referrer).host : "";
    if (h && h !== location.host) dados.ref = h;
  } catch (e) {}
  dados.tela = window.innerWidth < 768 ? "celular" : "computador";
  envia({ tipo: "pagina", nome: location.pathname, titulo: (document.title || "").split(/ [|—–] /)[0].slice(0, 90), dados: dados });

  // tempo com a aba visivel; manda ao esconder/sair (o servidor soma)
  var acumulado = 0, desde = document.visibilityState === "visible" ? Date.now() : 0;
  function fecha() {
    if (desde) { acumulado += Date.now() - desde; desde = 0; }
    var s = Math.round(acumulado / 1000);
    acumulado = 0;
    if (s >= 3) envia({ tipo: "tempo", nome: location.pathname, seg: Math.min(s, 3600) });
  }
  document.addEventListener("visibilitychange", function () {
    if (document.visibilityState === "hidden") fecha(); else desde = Date.now();
  });
  window.addEventListener("pagehide", fecha);

  // eventos: repassa o que vai pro GA4 e importa pro comercial (o miudo — cada
  // resposta do guiado, cada aba do avancado — fica so no GA4)
  var VALE = /^(simw?_|simulador_|demo_|whatsapp_|telas_sistema$|cases_lateral$|cta_interno$|generate_lead$|ia_gate_aberto$|site_ia$)/;
  var IGNORA = /^(simw_resposta|simw_empresa|simw_versao|simw_cenario|simulador_aba|simulador_bloco|simulador_bloco_ligar|simulador_cenario|simulador_bonus|simulador_modelo|simulador_escolha_aberta|simulador_carregar_aberto|simulador_ia_aberto|simulador_acoes|simulador_cenarios_ajustar)$/;
  // resultado e plano (10/12/2026): o simw_resultado leva o veredito e o codigo
  // curto do plano (sem o nome da empresa), pro comercial abrir o mesmo plano
  var PARAMS = ["modo", "metodo", "destino", "tela", "case", "modelo", "origem", "qtd", "resultado", "plano", "botao"];
  var vistos = {};
  function repassa(nome, p) {
    if (typeof nome !== "string" || !VALE.test(nome) || IGNORA.test(nome)) return;
    var d = {};
    PARAMS.forEach(function (k) { if (p && p[k] != null && p[k] !== "") d[k] = String(p[k]).slice(0, k === "plano" ? 120 : 60); });
    var chave = nome + JSON.stringify(d), agora = Date.now();
    if (vistos[chave] && agora - vistos[chave] < 10000) return;
    vistos[chave] = agora;
    envia({ tipo: "evento", nome: nome, pagina: location.pathname, dados: d });
  }
  function embrulha() {
    var g = window.gtag;
    if (typeof g !== "function") return false;
    if (g.__svdJornada) return true;
    var novo = function () {
      try { if (arguments[0] === "event") repassa(arguments[1], arguments[2]); } catch (e) {}
      return g.apply(this, arguments);
    };
    novo.__svdJornada = true;
    window.gtag = novo;
    return true;
  }
  if (!embrulha()) document.addEventListener("DOMContentLoaded", embrulha);
  window.SVDJORNADA = { vid: vid, evento: repassa };
})();
