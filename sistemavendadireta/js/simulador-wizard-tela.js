/*
 * Simulador guiado — tela. Perguntas uma a uma, resultado em linguagem simples,
 * varios planos salvos neste navegador e comparacao lado a lado.
 * Quem traduz resposta -> plano e window.SIMW (simulador-wizard.js); quem
 * calcula e window.SIM (simulador-plano.js). Sistema Venda Direta · 2026-12-02
 */
(function () {
  "use strict";
  var W = window.SIMW, SIM = window.SIM;
  var raiz = document.getElementById("wz");
  if (!W || !SIM || !raiz) return;

  var CHAVE = "svd-sim-planos";
  var MAX_PLANOS = 6;
  var Q = W.PERGUNTAS;
  var CURTO = { margem: "Margem do produto", rede: "Rede hoje", novos: "Novos por mês", kit: "Entrada",
    minimo: "Compra mínima", modelo: "Bônus", generosidade: "Bônus por pedido", clientes: "Vendas pra clientes",
    custos: "Custo fixo" };
  var estado = { planos: [], atual: null, tela: "inicio", passo: 0, cenario: "base", voltarPara: null };

  // ------------------------------------------------------------------ icones
  // tracos simples em 24x24, stroke = currentColor
  var IC = {
    frasco: '<path d="M9 3h6M10 3v4l-3 3.5V19a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2v-8.5L14 7V3"/><path d="M7 14h10"/>',
    folha: '<path d="M5 19c0-8 6-14 15-14-.5 9-6 15-14 15"/><path d="M5 19l8-8"/>',
    camiseta: '<path d="M8.5 4 12 6l3.5-2L20 7l-2 4h-2v9H8v-9H6L4 7z"/>',
    xicara: '<path d="M5 9h11v4.5A5.5 5.5 0 0 1 10.5 19h0A5.5 5.5 0 0 1 5 13.5z"/><path d="M16 10.5h1.5a2.5 2.5 0 0 1 0 5H16"/><path d="M9 3.5v2.5M12.5 3.5v2.5"/>',
    casa: '<path d="M4 11.5 12 4l8 7.5"/><path d="M6 10v10h12V10"/><path d="M10 20v-5h4v5"/>',
    caixa: '<path d="M4 8 12 4l8 4v8l-8 4-8-4z"/><path d="m4 8 8 4 8-4M12 12v8"/>',
    digital: '<rect x="3" y="4.5" width="18" height="12" rx="2"/><path d="M8.5 20h7M12 16.5V20"/><path d="m10.5 8 4 2.5-4 2.5z"/>',
    semente: '<path d="M12 21v-8"/><path d="M12 13C12 9 9.5 6.5 5 6.5c0 4 2.5 6.5 7 6.5z"/><path d="M12 11c0-3.5 2-5.5 6.5-5.5 0 3.5-2 5.5-6.5 5.5z"/>',
    pessoa: '<circle cx="12" cy="8" r="3.5"/><path d="M5 20c.5-3.8 3.2-6 7-6s6.5 2.2 7 6"/>',
    pessoas: '<circle cx="9" cy="8.5" r="3"/><circle cx="17" cy="9.5" r="2.5"/><path d="M3 20c.4-3.4 2.7-5.5 6-5.5s5.6 2.1 6 5.5"/><path d="M15.5 14.6c2.9.1 4.9 1.9 5.5 4.9"/>',
    grupo: '<circle cx="12" cy="7" r="2.6"/><circle cx="5.5" cy="10" r="2.2"/><circle cx="18.5" cy="10" r="2.2"/><path d="M7.5 19c.3-3 2.2-5 4.5-5s4.2 2 4.5 5"/><path d="M2 19c.2-2.4 1.6-4 3.5-4.3M22 19c-.2-2.4-1.6-4-3.5-4.3"/>',
    globo: '<circle cx="12" cy="12" r="9"/><path d="M3 12h18"/><path d="M12 3c2.5 2.6 3.8 5.6 3.8 9s-1.3 6.4-3.8 9c-2.5-2.6-3.8-5.6-3.8-9S9.5 5.6 12 3z"/>',
    multidao: '<circle cx="6" cy="7" r="2"/><circle cx="12" cy="6" r="2"/><circle cx="18" cy="7" r="2"/><circle cx="9" cy="13" r="2"/><circle cx="15" cy="13" r="2"/><path d="M5 20c.3-2 1.8-3.4 4-3.4s3.7 1.4 4 3.4M11 20c.3-2 1.8-3.4 4-3.4s3.7 1.4 4 3.4"/>',
    mais1: '<circle cx="10" cy="8" r="3.5"/><path d="M3.5 20c.5-3.8 3-6 6.5-6 1.7 0 3.1.5 4.2 1.4"/><path d="M18 14v6M15 17h6"/>',
    mais2: '<circle cx="10" cy="8" r="3.5"/><path d="M3.5 20c.5-3.8 3-6 6.5-6 1.7 0 3.1.5 4.2 1.4"/><path d="M18 14v6M15 17h6"/>',
    mais3: '<circle cx="10" cy="8" r="3.5"/><path d="M3.5 20c.5-3.8 3-6 6.5-6 1.7 0 3.1.5 4.2 1.4"/><path d="M18 14v6M15 17h6"/>',
    foguete: '<path d="M14 4c3 0 6 1 6 1s1 3 1 6c0 4-4 7-8 9l-3-3-3-3c2-4 5-10 7-10z"/><circle cx="15" cy="9" r="1.8"/><path d="M7 14c-2 0-3.5 1.5-4 6 4.5-.5 6-2 6-4"/>',
    pacote: '<path d="M4 10h16v10H4z"/><path d="M3 7h18v3H3z"/><path d="M12 7v13"/><path d="M12 7c-1.5-3-5-3.5-5-1.5S10 7 12 7zM12 7c1.5-3 5-3.5 5-1.5S14 7 12 7z"/>',
    carrinho: '<path d="M3 4h2.2l2.2 11h10.4l2.2-8H6.2"/><circle cx="9" cy="19.5" r="1.4"/><circle cx="17" cy="19.5" r="1.4"/>',
    arvore: '<circle cx="12" cy="4.5" r="2"/><circle cx="5" cy="19" r="2"/><circle cx="12" cy="19" r="2"/><circle cx="19" cy="19" r="2"/><path d="M12 6.5V17M12 11.5H5V17M12 11.5h7V17"/>',
    degraus: '<path d="M3 20h4.5v-4.5H12V11h4.5V6.5H21"/><path d="M3 20h18"/><path d="m17.5 3 1.2 1.8 2 .3-1.5 1.4.4 2-1.7-.9"/>',
    binario: '<circle cx="12" cy="5" r="2"/><circle cx="5.5" cy="18.5" r="2"/><circle cx="18.5" cy="18.5" r="2"/><path d="M11 6.8 6.5 16.6M13 6.8l4.5 9.8"/>',
    duvida: '<circle cx="12" cy="12" r="9"/><path d="M9.6 9.4a2.5 2.5 0 1 1 3.4 2.4c-.7.3-1 .9-1 1.6v.5"/><path d="M12 17h.01"/>',
    cofre: '<rect x="3.5" y="5" width="17" height="14" rx="2"/><circle cx="12" cy="12" r="3"/><path d="M12 9v.5M12 14.5v.5M7 19v1.5M17 19v1.5"/>',
    balanca: '<path d="M12 4v16M7.5 20h9M5 7.5h14"/><path d="M5 7.5 2.5 13a2.6 2.6 0 0 0 5 0zM19 7.5 16.5 13a2.6 2.6 0 0 0 5 0z"/>',
    presente: '<path d="M12 20.5s-7.5-4.3-7.5-10A4.2 4.2 0 0 1 12 8a4.2 4.2 0 0 1 7.5 2.5c0 5.7-7.5 10-7.5 10z"/>',
    link: '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>',
    aperto: '<path d="M4 5h16v11H10l-5 4v-4H4z"/><path d="M8 9.5h8M8 12.5h5"/>',
    predio: '<path d="M5 21V4h10v17M15 9h4v12M3 21h18"/><path d="M8 8h1.5M11 8h1.5M8 12h1.5M11 12h1.5M8 16h1.5M11 16h1.5"/>',
    carteira: '<path d="M4 7h14a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a1 1 0 0 1-1-1z"/><path d="M4 7 15 4v3"/><path d="M16 13.5h2"/>',
    ok: '<circle cx="12" cy="12" r="9"/><path d="m8 12.5 2.8 2.8L16.5 9"/>',
    alerta: '<path d="M12 4 2.5 20h19z"/><path d="M12 10v4.5M12 17.5h.01"/>',
    erro: '<circle cx="12" cy="12" r="9"/><path d="m9 9 6 6M15 9l-6 6"/>',
    vendas: '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
    calendario: '<rect x="3.5" y="5" width="17" height="15" rx="2"/><path d="M3.5 10h17M8 3v4M16 3v4"/><path d="m9 15 2 2 4-4"/>',
    lampada: '<path d="M9 18h6M10 21h4"/><path d="M12 3a6 6 0 0 0-3.5 10.9c.6.5 1 1.2 1 2V16h5v-.1c0-.8.4-1.5 1-2A6 6 0 0 0 12 3z"/>',
    comparar: '<rect x="3" y="4" width="7" height="16" rx="1.5"/><rect x="14" y="4" width="7" height="16" rx="1.5"/><path d="M5.5 9h2M5.5 12.5h2M16.5 9h2M16.5 12.5h2"/>',
    ia: '<path d="M12 3l1.9 4.9L19 10l-5.1 2.1L12 17l-1.9-4.9L5 10l5.1-2.1z"/><path d="M19 16l.8 1.9 1.9.8-1.9.8L19 21.4l-.8-1.9-1.9-.8 1.9-.8z"/>',
    lapis: '<path d="m4 20 1-4L16 5l3 3L8 19z"/><path d="m14 7 3 3"/>',
    copia: '<rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V5.5A1.5 1.5 0 0 0 14.5 4h-9A1.5 1.5 0 0 0 4 5.5v9A1.5 1.5 0 0 0 5.5 16H8"/>',
    ajuste: '<path d="M4 7h10M18 7h2M4 17h4M12 17h8"/><circle cx="16" cy="7" r="2"/><circle cx="10" cy="17" r="2"/>',
    zap: '<path d="M4 20l1.3-3.8A8 8 0 1 1 8 19z"/><path d="M9 9.5c0 3 2.5 5.5 5.5 5.5l1-1.5-2-1-1 1c-1-.5-1.6-1.1-2-2l1-1-1-2z"/>',
    seta: '<path d="M5 12h14M13 6l6 6-6 6"/>',
    volta: '<path d="M19 12H5M11 6l-6 6 6 6"/>',
    lixo: '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
    estrela: '<path d="m12 4 2.4 5 5.4.6-4 3.7 1.1 5.3L12 16l-4.9 2.6 1.1-5.3-4-3.7 5.4-.6z"/>',
    lista: '<path d="M9 6h11M9 12h11M9 18h11"/><path d="m3.5 6 1 1 2-2M3.5 12l1 1 2-2M3.5 18l1 1 2-2"/>',
    mais: '<path d="M12 5v14M5 12h14"/>',
    menos: '<path d="M5 12h14"/>',
    recibo: '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="m9.5 14.5 5-5"/><circle cx="9.7" cy="9.7" r=".9"/><circle cx="14.3" cy="14.3" r=".9"/>'
  };
  function icone(k, cls) {
    return '<svg class="wz-ic' + (cls ? " " + cls : "") + '" viewBox="0 0 24 24" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' + (IC[k] || IC.caixa) + "</svg>";
  }

  // ---------------------------------------------------------------- utilidades
  function esc(s) { return String(s == null ? "" : s).replace(/[&<>"']/g, function (c) { return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]; }); }
  function inteiro(v) { return Math.round(v).toLocaleString("pt-BR"); }
  function evento(nome, p) { if (typeof window.gtag === "function") window.gtag("event", nome, p || {}); }
  function b64enc(s) { return btoa(unescape(encodeURIComponent(s))).replace(/\+/g, "-").replace(/\//g, "_").replace(/=+$/, ""); }
  function pctTxt(v) { return (Math.round(v * 10) / 10).toLocaleString("pt-BR", { maximumFractionDigits: 1 }) + "%"; }
  // sufixo de cada formato de faixa
  var SUFIXO = { pct: " de cada pedido", margem: " de margem", reais: " na entrada", "reais-mes": " por mês" };
  function fmtValor(q, v) { return q.formato === "pct" || q.formato === "margem" ? pctTxt(v) : "R$ " + inteiro(v); }
  function fmtFaixa(q, v) { return fmtValor(q, v) + (SUFIXO[q.formato] || SUFIXO["reais-mes"]); }
  function opcaoDe(q, v) {
    if (q.tipo === "faixa" || q.tipo === "divisao") return v === undefined ? null : { v: v, rot: fmtFaixa(q, v), icone: q.icone };
    if (q.tipo === "custos") return v === undefined ? null : { v: v, rot: "R$ " + inteiro(v) + " por mês", icone: q.icone };
    if (q.tipo === "clientes") return v === undefined ? null : { v: v, rot: "", icone: q.icone };
    return q.opcoes.filter(function (o) { return o.v === v; })[0] || null;
  }
  // rotulo de uma resposta a partir do plano inteiro (vendas pra clientes junta 3 valores)
  function rotuloDe(q, resp) {
    if (q.tipo === "divisao") {
      if (resp[q.id] === undefined) return "—";
      var cd = W.completar(resp), nn = (cd.divisao || W.formatoDoModelo(cd.modelo)).niveis.length;
      return pctTxt(cd.generosidade) + " de cada pedido · " + nn + (nn === 1 ? " nível" : " níveis");
    }
    if (q.tipo === "custos" && resp[q.id] !== undefined) {
      var cc = W.completar(resp);
      return "R$ " + inteiro(cc.custos) + " por mês · imposto de " + pctTxt(cc.imposto);
    }
    if (q.tipo === "clientes") {
      var c = W.completar(resp);
      return c.clientes === 0 ? "Sem venda pra clientes"
        : c.clientes + (c.clientes === 1 ? " cliente" : " clientes") + "/mês · R$ " + inteiro(c.ticket) + " · " + c.comissao + "% de comissão";
    }
    var o = opcaoDe(q, resp[q.id]);
    return o ? o.rot : "—";
  }
  function rotuloResposta(id, v) {
    if (id === "generosidade" || id === "modelo" || id === "minimo" || id === "custos" || id === "kit" || id === "margem") { var c = {}; c[id] = v; v = W.completar(c)[id]; }
    var q = Q.filter(function (x) { return x.id === id; })[0], o = q && opcaoDe(q, v);
    return o ? o.rot : "—";
  }

  // ----------------------------------------------------------------- planos
  function carregar() {
    try {
      var s = JSON.parse(localStorage.getItem(CHAVE) || "null");
      if (s && Array.isArray(s.planos)) {
        estado.planos = s.planos.slice(0, MAX_PLANOS);
        estado.planos.forEach(function (p) {
          if (p.resp && p.resp.generosidade !== undefined) p.resp.generosidade = W.completar(p.resp).generosidade;
          if (p.resp && p.resp.segmento !== undefined) p.resp.segmento = W.completar(p.resp).segmento;
          // margem virou pergunta em 10/12/2026: plano antigo usa a media do tipo de produto
          if (p.resp && p.resp.segmento !== undefined && p.resp.margem === undefined) p.resp.margem = W.completar(p.resp).margem;
          if (p.resp && p.resp.rede !== undefined) p.resp.rede = W.completar(p.resp).rede;
        });
        estado.atual = s.atual;
        gravar(); // grava ja migrado (opcao que saiu da lista nao fica no aparelho)
      }
    } catch (e) {}
  }
  function gravar() { try { localStorage.setItem(CHAVE, JSON.stringify({ planos: estado.planos, atual: estado.atual })); } catch (e) {} }
  function planoAtual() { return estado.planos.filter(function (p) { return p.id === estado.atual; })[0] || null; }
  function proximoNome() {
    var n = 1, nomes = estado.planos.map(function (p) { return p.nome; });
    while (nomes.indexOf("Plano " + n) >= 0) n++;
    return "Plano " + n;
  }
  function nomeUnico(base, ignorarId) {
    var nomes = estado.planos.filter(function (p) { return p.id !== ignorarId; }).map(function (p) { return p.nome; });
    if (nomes.indexOf(base) < 0) return base;
    var n = 2;
    while (nomes.indexOf(base + " " + n) >= 0) n++;
    return base + " " + n;
  }
  function criarPlano(resp, nome) {
    if (estado.planos.length >= MAX_PLANOS) estado.planos.shift();
    var p = { id: "p" + Date.now().toString(36) + Math.random().toString(36).slice(2, 5), nome: nome || proximoNome(), resp: JSON.parse(JSON.stringify(resp || {})) };
    estado.planos.push(p); estado.atual = p.id; gravar();
    return p;
  }
  function completo(p) { return Q.every(function (q) { return p.resp[q.id] !== undefined; }); }

  var cacheCam = {};
  function caminhosDe(p) {
    var k = W.codificar(Object.assign({}, p.resp, { empresa: "" }));
    if (!cacheCam[k]) cacheCam[k] = W.caminhos(p.resp);
    return cacheCam[k];
  }
  var cache = {};
  function calc(p, cenario) {
    var k = JSON.stringify(W.completar(p.resp)) + "|" + (p.resp.empresa || "") + "|" + cenario;
    if (!cache[k]) { var cfg = W.montarPlano(p.resp); cache[k] = { cfg: cfg, r: W.resumo(cfg, cenario) }; }
    return cache[k];
  }

  // ------------------------------------------------------------------- telas
  function rotaAtual() {
    if (estado.tela === "pergunta") return "#pergunta-" + (estado.passo + 1);
    return estado.tela === "inicio" ? "" : "#" + estado.tela;
  }
  function lerRota(h) {
    var m = String(h || "").replace(/^#/, ""), p = planoAtual(), q = m.match(/^pergunta-(\d+)$/);
    if (m === "nome" && p) return { tela: "nome" };
    if (q && p && +q[1] >= 1 && +q[1] <= Q.length) return { tela: "pergunta", passo: +q[1] - 1 };
    if (m === "resultado" && p && completo(p)) return { tela: "resultado" };
    if (m === "comparar" && estado.planos.filter(completo).length) return { tela: "comparar" };
    return m === "" || m === "inicio" ? { tela: "inicio" } : null;
  }
  function gravarRota(trocar) {
    var url = location.pathname + location.search + rotaAtual();
    if (location.pathname + location.search + location.hash === url) return;
    try { history[trocar ? "replaceState" : "pushState"]({ wz: 1 }, "", url); } catch (e) {}
  }
  window.addEventListener("popstate", function () {
    var r = lerRota(location.hash);
    if (!r) return;
    ir(r.tela, r.passo !== undefined ? { passo: r.passo } : null, true);
  });

  function ir(tela, extra, semHistorico) {
    estado.tela = tela;
    if (extra) Object.keys(extra).forEach(function (k) { estado[k] = extra[k]; });
    render();
    gravarRota(!!semHistorico);
    window.scrollTo(0, 0);
    var h = raiz.querySelector("h1");
    if (h) { h.setAttribute("tabindex", "-1"); try { h.focus({ preventScroll: true }); } catch (e) { h.focus(); } }
  }

  function render() {
    var html = estado.tela === "nome" ? telaNome()
      : estado.tela === "pergunta" ? telaPergunta()
      : estado.tela === "resultado" ? telaResultado()
      : estado.tela === "comparar" ? telaComparar()
      : telaInicio();
    raiz.innerHTML = '<div class="wz-tela">' + html + "</div>";
    if (estado.tela === "resultado") ligarGraficoCaixa();
    if (estado.tela === "pergunta") { ligarFaixa(); ligarCustos(); ligarClientes(); ligarDivisao(); }
  }

  // ......................................................................... inicio
  // cartao de um plano salvo: situacao (icone e cor), previa dos R$ 100 e numeros
  function cartaoPlano(p) {
    var r = calc(p, "base").r, ver = VEREDITO[r.situacao] || VEREDITO.paga;
    var mg = W.completar(p.resp).margem;
    var barra = FATIAS.map(function (f) {
      var v = Math.max(0, r.por100[f.k]);
      return v > 0 ? '<i style="flex:' + v.toFixed(2) + " 1 0;background:" + f.cor + '"></i>' : "";
    }).join("");
    function chip(ic, txt) { return '<span class="wz-chip">' + icone(ic) + txt + "</span>"; }
    return '<li class="wz-salvo-card cor-' + ver.cor + '">' +
      '<button type="button" class="wz-salvo" data-acao="abrir" data-id="' + p.id + '" aria-label="Abrir ' + esc(p.nome) + ": " + esc(ver.curto) + '">' +
        '<span class="wz-salvo-st" aria-hidden="true">' + icone(ver.ic) + "</span>" +
        '<span class="wz-salvo-corpo">' +
          '<span class="wz-salvo-nome">' + esc(p.nome) + "</span>" +
          '<span class="wz-salvo-ver">' + esc(ver.curto) + "</span>" +
          '<span class="wz-salvo-barra" aria-hidden="true">' + barra + "</span>" +
          '<span class="wz-salvo-legenda">a cada R$ 100 vendidos</span>' +
          '<span class="wz-salvo-chips">' +
            chip("presente", "R$ " + Math.round(r.por100.bonus) + " pra rede") +
            chip("cofre", "R$ " + Math.round(r.por100.sobra) + " de sobra") +
            chip("calendario", r.semVermelho ? "caixa sempre positivo" : r.retorno ? "sai do vermelho no mês " + r.retorno : "no vermelho em 12 meses") +
            chip("caixa", mg + "% de margem") +
          "</span>" +
        "</span>" + icone("seta") +
      "</button>" +
      '<button type="button" class="wz-salvo-apagar" data-acao="remover" data-ficar="1" data-id="' + p.id + '" aria-label="Apagar o plano ' + esc(p.nome) + '" title="Apagar">' + icone("lixo") + "</button>" +
    "</li>";
  }

  function telaInicio() {
    var salvos = estado.planos.filter(completo);
    var lista = salvos.length ? (
      '<section class="wz-salvos" aria-labelledby="wz-salvos-t">' +
        '<div class="wz-salvos-topo"><h2 id="wz-salvos-t">Seus planos</h2>' +
        (salvos.length > 1 ? '<button type="button" class="wz-btn" data-acao="comparar">' + icone("comparar") + "Comparar os " + salvos.length + "</button>" : "") +
        "</div><ul>" +
        salvos.map(cartaoPlano).join("") + "</ul></section>") : "";
    return (
      '<section class="wz-inicio">' +
        '<span class="wz-selo">Simulador guiado · Plano de bônus</span>' +
        "<h1>Monte o plano de bônus da sua empresa <em>em " + Q.length + " perguntas</em></h1>" +
        '<p class="wz-lead">Sem termo técnico. No fim você vê quanto a rede pode vender, quanto ela recebe e quanto sobra pra empresa — e cria outras versões pra comparar.</p>' +
        prontos() +
        '<div class="wz-zero"><p>Prefere montar do seu jeito?</p>' +
          '<button type="button" class="wz-btn forte grande" data-acao="comecar">Responder as ' + Q.length + " perguntas" + icone("seta") + "</button>" +
          '<p class="wz-nota">Leva uns 2 minutos. O cálculo roda no seu navegador.</p></div>' +
        (window.SIMIA ? '<div class="wz-ia-chamada">' + window.SIMIA.chamada('data-acao="ia"') + "</div>" : "") +
      "</section>" + lista
    );
  }

  // PLANOS PRONTOS (10/12/2026). Usuario: "qdo for abrir poe sugestoes de
  // planos que deem certo". As respostas vem de SIMW.SUGESTOES; o numero de
  // cada cartao e calculado aqui (cenario provavel) e so aparece o que se paga.
  function prontos() {
    var cards = W.SUGESTOES.map(function (s) {
      var r = calc({ resp: s.resp }, "base").r;
      if (r.situacao !== "paga" || !r.retorno) return "";
      var c = W.completar(s.resp);
      var quando = r.semVermelho ? "caixa positivo desde o mês 1" : "sai do vermelho no mês " + r.retorno;
      return '<li><button type="button" class="wz-pronto" data-acao="pronto" data-id="' + s.id + '">' +
        '<span class="wz-pronto-topo"><span class="wz-pronto-ic">' + icone(s.icone) + '</span><span class="wz-pronto-nome">' + esc(s.nome) + "</span></span>" +
        '<span class="wz-pronto-para">' + esc(s.para) + "</span>" +
        '<span class="wz-pronto-fatos">Margem de ' + c.margem + "% · rede hoje: " + esc(c.rede === 10 ? "até 10" : rotuloResposta("rede", c.rede).toLowerCase()) + " · " +
          esc(rotuloResposta("novos", c.novos).toLowerCase()) + " pessoas novas por mês · entrada de R$ " + inteiro(c.kit) +
          " · bônus " + (c.modelo === "svd" ? "completo" : "simples") + ", até " + pctTxt(c.generosidade) + " de cada pedido</span>" +
        '<span class="wz-pronto-res">' + icone("ok") + "<strong>Se paga</strong> · " + quando + "</span>" +
        '<span class="wz-salvo-chips">' +
          '<span class="wz-chip">' + icone("cofre") + "R$ " + Math.round(r.por100.sobra) + " de cada R$ 100 pra empresa</span>" +
          '<span class="wz-chip">' + icone("carteira") + "caixa no mês 12: " + W.moeda(r.caixaFinal) + "</span>" +
        "</span>" +
        '<span class="wz-pronto-cta">Usar este plano' + icone("seta") + "</span>" +
      "</button></li>";
    }).join("");
    if (!cards) return "";
    return '<section class="wz-prontos" id="wz-prontos" aria-labelledby="wz-prontos-t">' +
      '<h2 id="wz-prontos-t">Comece por um plano que fecha a conta</h2>' +
      '<p class="wz-nota">Pontos de partida que dão lucro. Escolha o mais parecido com a sua empresa e troque o que for diferente.</p>' +
      "<ul>" + cards + "</ul></section>";
  }

  // ...................................................................... pergunta
  function navPasso(voltar, continuar, podeSeguir) {
    return '<div class="wz-nav">' +
      '<button type="button" class="wz-btn" data-acao="' + voltar + '">' + icone("volta") + "Voltar</button>" +
      (continuar === "submit"
        ? '<button type="submit" class="wz-btn forte grande">Continuar' + icone("seta") + "</button>"
        : '<button type="button" class="wz-btn forte grande" data-acao="' + continuar + '"' + (podeSeguir ? "" : " disabled") + ">Continuar" + icone("seta") + "</button>") +
    "</div>";
  }

  // usuario, 02/12: "primeira pergunta deve ser o nome da empresa, dai ja salva
  // com esse nome". Nao conta no "Pergunta X de 10".
  function telaNome() {
    var p = planoAtual(), v = p.resp.empresa || "";
    return (
      '<div class="wz-q-grade"><section class="wz-q">' +
        '<div class="wz-prog">' +
          '<span class="wz-prog-n">Antes de começar</span>' +
        "</div>" +
        '<div class="wz-barra" aria-hidden="true"><i style="width:0%"></i></div>' +
        '<h1 id="wz-q-t">Qual é o nome da sua empresa?</h1>' +
        '<p class="wz-ajuda">O plano fica salvo com esse nome. Ainda não tem? Use o nome do projeto.</p>' +
        '<form class="wz-nome-form" data-form="empresa" novalidate>' +
          '<label class="sr-only" for="wz-empresa">Nome da empresa</label>' +
          '<input id="wz-empresa" class="wz-campo" type="text" maxlength="60" autocomplete="organization" placeholder="Ex.: Minha Marca Cosméticos" value="' + esc(v) + '" />' +
          '<p class="wz-erro" id="wz-empresa-erro"></p>' +
          navPasso(estado.voltarPara === "resultado" && completo(p) ? "ver-resultado" : "inicio", "submit", true) +
        "</form>" +
      "</section></div>"
    );
  }

  // ---------------------------------------------------------- controles deslizantes
  // faixa: um valor (compra minima em R$/mes, teto de bonus em %); o valor e o
  // efeito aparecem enquanto arrasta
  function blocoFaixa(q, v) {
    var val = v !== undefined ? v : W.PADRAO[q.id];
    var marca = q.marca ? '<span class="wz-faixa-marca" style="left:' + ((q.marca.v - q.min) / (q.max - q.min) * 100) + '%">' + esc(q.marca.rot) + "</span>" : "";
    return '<div class="wz-faixa" data-q="' + q.id + '">' +
      '<output class="wz-faixa-val" for="wz-range" id="wz-faixa-val"></output>' +
      '<div class="wz-faixa-trilho"><input id="wz-range" class="wz-range" type="range" min="' + q.min + '" max="' + q.max + '" step="' + q.passo + '" value="' + val + '" aria-labelledby="wz-q-t" />' + marca + "</div>" +
      '<div class="wz-faixa-lim"><span>' + fmtValor(q, q.min) + "</span><span>" + fmtValor(q, q.max) + "</span></div>" +
      '<div class="wz-faixa-nota" id="wz-faixa-nota" aria-live="polite"></div>' +
      (q.refs ? '<div class="wz-refs"><p>Não sabe a sua? Use a média do seu tipo de produto:</p><div class="wz-refs-l">' + q.refs.map(function (x) {
        return '<button type="button" class="wz-ref" data-acao="ref" data-v="' + x.v + '" data-seg="' + x.seg + '">' + esc(x.rot) + " <strong>" + x.v + "%</strong></button>";
      }).join("") + "</div></div>" : "") +
    "</div>";
  }
  // verde no teto baixo, ambar perto do Plano SVD (25%), vermelho acima de 40%
  function corTeto(v) {
    var h = v <= 15 ? 140 : v <= 25 ? 140 - (v - 15) / 10 * 95 : v <= 40 ? 45 - (v - 25) / 15 * 45 : 0;
    return "hsl(" + Math.round(h) + ", 85%, 58%)";
  }
  function zonaTeto(v) {
    if (v < 15) return "Econômico — sobra mais pra empresa";
    if (v < 22) return "Equilibrado";
    if (v <= 27) return "Perto do teto do Plano SVD (25%)";
    if (v <= 35) return "Acima do Plano SVD — a margem aperta";
    return "Muito alto — risco de não fechar a conta";
  }
  var previa = { raf: 0 };
  function notaFaixa(q, v) {
    if (q.formato === "margem") {
      return "<p>Um produto vendido a <strong>R$ 100</strong> custou <strong>R$ " + inteiro(100 - v) + "</strong> pra você. Bônus, impostos e frete o simulador desconta depois.</p>";
    }
    if (q.formato === "reais") {
      var novos = planoAtual().resp.novos || W.PADRAO.novos;
      return "<p>Pago uma vez, quando a pessoa entra. Com umas <strong>" + novos + " pessoas novas por mês</strong>, são cerca de <strong>R$ " +
        inteiro(v * novos) + " por mês</strong> em entradas</p>";
    }
    if (q.formato !== "pct") return "<p>Cada revendedor ativo compra pelo menos <strong>R$ " + inteiro(v * 12) + " por ano</strong></p>";
    var t = W.tetosDoTeto(v), p = planoAtual();
    var cfg = W.montarPlano(Object.assign({}, p.resp, { generosidade: v })), r = W.resumo(cfg, "base"), d = W.divisao100(cfg);
    var rs = function (x) { return "R$ " + x.toLocaleString("pt-BR", { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
    var chips = d.geracoes.map(function (x, i) {
      return '<li><span>' + (i === 0 ? "Quem indicou" : (i + 1) + "ª geração") + "</span><strong>" + rs(x) + "</strong></li>";
    }).join("") +
      (d.binario ? "<li><span>Binário (perna menor)</span><strong>até " + rs(d.binario) + "</strong></li>" : "") +
      (d.carreira ? "<li><span>Carreira (títulos)</span><strong>até " + rs(d.carreira) + "</strong></li>" : "") +
      (d.lideres ? "<li><span>Líderes e prêmios</span><strong>" + rs(d.lideres) + "</strong></li>" : "");
    var sobraMes = r.resultadoMes >= 0
      ? "sobram <strong>~" + W.moeda(r.resultadoMes) + " por mês</strong> pra empresa, já pagando o custo fixo"
      : "faltam <strong>~" + W.moeda(-r.resultadoMes) + " por mês</strong> pra pagar o custo fixo";
    return '<p class="wz-zona" style="color:' + corTeto(v) + '">' + icone(v > 27 ? "alerta" : "balanca") + zonaTeto(v) + "</p>" +
      '<div class="wz-divisao"><p>Num pedido de <strong>R$ 100</strong>, até <strong>' + rs(t.recompra) + "</strong> viram bônus:</p>" +
        '<ul class="wz-geracoes">' + chips + "</ul>" +
        '<p class="wz-sub">Na entrada (kit ou pedido mínimo), até ' + rs(t.adesao) + " de cada R$ 100. Só recebe quem comprou no mês, então na prática sai menos.</p></div>" +
      '<p class="wz-previa">No mês 12, com o seu plano: a rede recebe <strong>~' + W.moeda(r.bonusRede) + " por mês</strong> em bônus" +
        (r.comissaoClientes > 0 ? " (fora " + W.moeda(r.comissaoClientes) + " de comissão nas vendas pros clientes)" : "") + ", " + sobraMes +
        " e o caixa " + (r.semVermelho ? "<strong>fica positivo desde o mês 1</strong>" : r.retorno ? "<strong>sai do vermelho no mês " + r.retorno + "</strong>" : "<strong>não sai do vermelho em 12 meses</strong>") + ".</p>";
  }
  function ligarFaixa() {
    var r = document.getElementById("wz-range");
    if (!r) return;
    var q = Q[estado.passo];
    function pinta() {
      var v = +r.value, pct = (v - +r.min) / (+r.max - +r.min) * 100;
      var cor = q.formato === "pct" ? corTeto(v) : "";
      var out = document.getElementById("wz-faixa-val");
      out.innerHTML = fmtValor(q, v) + "<small>" + (SUFIXO[q.formato] || SUFIXO["reais-mes"]) + "</small>";
      out.style.color = cor;
      r.setAttribute("aria-valuetext", fmtFaixa(q, v));
      r.style.setProperty("--wz-pct", pct + "%");
      if (cor) r.style.setProperty("--wz-cor", cor);
      cancelAnimationFrame(previa.raf);
      previa.raf = requestAnimationFrame(function () {
        var nota = document.getElementById("wz-faixa-nota");
        if (nota) nota.innerHTML = notaFaixa(q, v);
      });
    }
    r.addEventListener("input", pinta);
    pinta();
  }

  // custos: um controle por item, total somando na hora
  function blocoCustos(q, resp) {
    var itens = Object.assign(W.custosSugeridos(W.completar(resp).rede), resp.custosItens || {});
    return '<div class="wz-custos">' + q.itens.map(function (it) {
      var v = itens[it.k];
      return '<div class="wz-custo">' +
        '<div class="wz-custo-topo">' + icone(it.icone) + '<label for="wz-c-' + it.k + '"><strong>' + esc(it.rot) + "</strong><span>" + esc(it.ajuda) + "</span></label>" +
          '<output id="wz-c-' + it.k + '-v">R$ ' + inteiro(v) + "</output></div>" +
        '<input id="wz-c-' + it.k + '" class="wz-range" type="range" data-item="' + it.k + '" min="' + it.min + '" max="' + it.max + '" step="' + it.passo + '" value="' + v + '" />' +
      "</div>";
    }).join("") +
      '<div class="wz-custos-total"><span>Total por mês</span><output id="wz-custos-total">R$ ' + inteiro(W.somaCustos(itens)) + "</output></div>" +
      blocoImposto(q.imposto, W.completar(resp).imposto) +
    "</div>";
  }
  // imposto sobre as vendas (10/12/2026): o motor ja descontava 12% sem a
  // pessoa ver. Fica junto dos custos, fora do total do mes (e % de cada venda)
  function blocoImposto(it, v) {
    return '<div class="wz-custo wz-imposto">' +
      '<div class="wz-custo-topo">' + icone("recibo") + '<label for="wz-c-imposto"><strong>' + esc(it.rot) + "</strong><span>" + esc(it.ajuda) + "</span></label>" +
        '<output id="wz-c-imposto-v">' + pctTxt(v) + "</output></div>" +
      '<input id="wz-c-imposto" class="wz-range" type="range" data-imposto="1" min="' + it.min + '" max="' + it.max + '" step="' + it.passo + '" value="' + v + '" />' +
      '<p class="wz-sub" id="wz-imposto-nota"></p>' +
    "</div>";
  }
  // vendas pra clientes: 3 controles e o efeito no mes 12, ao vivo
  function fmtItem(it, v) {
    if (it.formato === "clientes") return v === 0 ? "nenhum" : v + (v === 1 ? " cliente" : " clientes");
    if (it.formato === "pct") return v + "%";
    return "R$ " + inteiro(v);
  }
  function blocoClientes(q, resp) {
    var c = W.completar(resp);
    return '<div class="wz-custos wz-clientes">' + q.itens.map(function (it) {
      var v = c[it.k];
      return '<div class="wz-custo">' +
        '<div class="wz-custo-topo">' + icone(it.icone) + '<label for="wz-c-' + it.k + '"><strong>' + esc(it.rot) + "</strong><span>" + esc(it.ajuda) + "</span></label>" +
          '<output id="wz-c-' + it.k + '-v">' + fmtItem(it, v) + "</output></div>" +
        '<input id="wz-c-' + it.k + '" class="wz-range" type="range" data-item="' + it.k + '" min="' + it.min + '" max="' + it.max + '" step="' + it.passo + '" value="' + v + '" />' +
      "</div>";
    }).join("") +
      '<div class="wz-faixa-nota wz-clientes-nota" id="wz-clientes-nota" aria-live="polite"></div>' +
    "</div>";
  }
  var previaClientes = { raf: 0 };
  function ligarClientes() {
    var caixa = raiz.querySelector(".wz-clientes");
    if (!caixa) return;
    var q = Q[estado.passo];
    function pinta() {
      var vals = {};
      caixa.querySelectorAll("input[data-item]").forEach(function (r) {
        var k = r.getAttribute("data-item"), it = q.itens.filter(function (x) { return x.k === k; })[0], v = +r.value;
        vals[k] = v;
        document.getElementById("wz-c-" + k + "-v").textContent = fmtItem(it, v);
        r.setAttribute("aria-valuetext", fmtItem(it, v));
        r.style.setProperty("--wz-pct", ((v - +r.min) / (+r.max - +r.min) * 100) + "%");
      });
      cancelAnimationFrame(previaClientes.raf);
      previaClientes.raf = requestAnimationFrame(function () {
        var nota = document.getElementById("wz-clientes-nota");
        if (!nota) return; // ja saiu da tela (confirmou antes do quadro seguinte)
        if (!vals.clientes) { nota.innerHTML = "<p>Sem venda pra clientes: só entra o que os próprios revendedores compram.</p>"; return; }
        var r = W.resumo(W.montarPlano(Object.assign({}, planoAtual().resp, vals)), "base");
        nota.innerHTML = '<p class="wz-previa">No mês 12 isso soma <strong>' + W.moeda(r.vendasClientes) + " por mês</strong> em vendas pros clientes (" +
          Math.round(r.vendasClientes / (r.faturamentoMes || 1) * 100) + "% do que a empresa vende) e paga <strong>" + W.moeda(r.comissaoClientes) +
          " por mês</strong> de comissão pros revendedores.</p>";
      });
      return vals;
    }
    caixa.addEventListener("input", pinta);
    pinta();
    caixa.lerValores = pinta;
  }

  function ligarCustos() {
    // .wz-clientes reaproveita o visual de .wz-custos, mas tem a propria ligacao
    var caixa = raiz.querySelector(".wz-custos:not(.wz-clientes)");
    if (!caixa) return;
    function pinta() {
      var itens = {};
      caixa.querySelectorAll("input[data-item]").forEach(function (r) {
        var v = +r.value, k = r.getAttribute("data-item");
        itens[k] = v;
        document.getElementById("wz-c-" + k + "-v").textContent = "R$ " + inteiro(v);
        r.setAttribute("aria-valuetext", "R$ " + inteiro(v) + " por mês");
        r.style.setProperty("--wz-pct", ((v - +r.min) / (+r.max - +r.min) * 100) + "%");
      });
      document.getElementById("wz-custos-total").textContent = "R$ " + inteiro(W.somaCustos(itens));
      var ri = document.getElementById("wz-c-imposto");
      if (ri) {
        var vi = +ri.value;
        document.getElementById("wz-c-imposto-v").textContent = pctTxt(vi);
        ri.setAttribute("aria-valuetext", pctTxt(vi) + " das vendas");
        ri.style.setProperty("--wz-pct", ((vi - +ri.min) / (+ri.max - +ri.min) * 100) + "%");
        document.getElementById("wz-imposto-nota").innerHTML = "De cada <strong>R$ 100</strong> vendidos, <strong>R$ " + rs2(vi) + "</strong> vão pra impostos. Sai de cada venda, por isso não soma no total do mês.";
      }
      return itens;
    }
    caixa.addEventListener("input", pinta);
    pinta();
    caixa.lerItens = pinta;
    caixa.lerImposto = function () { var ri = document.getElementById("wz-c-imposto"); return ri ? +ri.value : undefined; };
  }

  // ------------------------------------------------------ divisao por nivel
  // Usuario, 10/12/2026: "quantos niveis voce quer pagar? Ai o cara vai falar
  // 3 niveis. Ai voce coloca ali quanto % em cada nivel ... coloca um total
  // embaixo ... uma barra ... vai diminuindo todos em proporcao". estado.div
  // guarda a divisao enquanto a pessoa mexe; o Continuar grava resp.divisao e o
  // total em resp.generosidade (o resto do simulador le o total).
  function numBR(v) { return (Math.round(v * 10) / 10).toLocaleString("pt-BR", { maximumFractionDigits: 1 }); }
  function rs2(v) { return v.toLocaleString("pt-BR", { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
  function modeloDiv() { return estado.div.svd ? "svd" : "unilevel"; }
  function somaDivTela() { return Math.round(W.somaDiv(estado.div, modeloDiv()) * 10) / 10; }
  function valorDiv(k) { var d = estado.div; return k.charAt(0) === "n" ? d.niveis[+k.slice(1)] : d[k]; }
  function poeDiv(k, v) { var d = estado.div; if (k.charAt(0) === "n") d.niveis[+k.slice(1)] = v; else d[k] = v; }
  function minDiv(k) { return k.charAt(0) === "n" ? 0.5 : 0; }
  // limite de cada pedaco (30%) e do total (o maximo da barra)
  function limitaDiv(k, v) {
    var q = Q.filter(function (x) { return x.id === "generosidade"; })[0];
    var livre = q.max - (somaDivTela() - valorDiv(k));
    return Math.round(Math.max(minDiv(k), Math.min(30, livre, v)) * 10) / 10;
  }
  function linhasDiv() {
    var d = estado.div;
    function linha(k, rot, sub, v) {
      return '<li class="wz-div-l"><label class="wz-div-rot" for="wz-dv-' + k + '"><strong>' + rot + "</strong>" + (sub ? "<span>" + sub + "</span>" : "") + "</label>" +
        '<span class="wz-step">' +
          '<button type="button" class="wz-step-b" data-acao="div-passo" data-k="' + k + '" data-d="-1" aria-label="Diminuir ' + rot + '">' + icone("menos") + "</button>" +
          '<span class="wz-step-v"><input id="wz-dv-' + k + '" data-k="' + k + '" type="text" inputmode="decimal" autocomplete="off" value="' + numBR(v) + '" /><i aria-hidden="true">%</i></span>' +
          '<button type="button" class="wz-step-b" data-acao="div-passo" data-k="' + k + '" data-d="1" aria-label="Aumentar ' + rot + '">' + icone("mais") + "</button>" +
        "</span></li>";
    }
    return d.niveis.map(function (v, i) { return linha("n" + i, (i + 1) + "º nível", i === 0 ? "quem indicou" : "", v); }).join("") +
      '<li class="wz-div-sep">Além dos níveis</li>' +
      linha("carreira", "Carreira (títulos)", "o máximo, pra quem tem título", d.carreira) +
      (d.svd ? linha("lideres", "Prêmios de líderes", "liderança e fundo de conquistas", d.lideres) : "");
  }
  function blocoDivisao(q, resp) {
    var c = W.completar(resp), svd = c.modelo === "svd";
    var d = c.divisao || W.divisaoPadrao(c.modelo, c.generosidade), n = d.niveis.length;
    estado.div = { niveis: d.niveis.slice(), carreira: d.carreira, lideres: svd ? d.lideres : 0, svd: svd, guardados: [], snap: null };
    var marca = '<span class="wz-faixa-marca" style="left:' + ((q.marca.v - q.min) / (q.max - q.min) * 100) + '%">' + esc(q.marca.rot) + "</span>";
    var nums = [];
    for (var k = 1; k <= W.MAX_NIVEIS; k++) nums.push(k);
    return '<div class="wz-div">' +
      '<div class="wz-div-bloco"><h2 class="wz-div-t" id="wz-div-t1"><span class="wz-div-num" aria-hidden="true">1</span>Quantos níveis você quer pagar?</h2>' +
        '<div class="wz-div-n" role="radiogroup" aria-labelledby="wz-div-t1">' + nums.map(function (k) {
          return '<button type="button" role="radio" class="wz-div-nb' + (k === n ? " sel" : "") + '" aria-checked="' + (k === n) + '" data-acao="div-n" data-n="' + k + '">' + k + "</button>";
        }).join("") + "</div></div>" +
      '<div class="wz-div-bloco"><h2 class="wz-div-t"><span class="wz-div-num" aria-hidden="true">2</span>Quanto vai pra cada nível?</h2>' +
        '<p class="wz-sub">Em % do valor de cada pedido que o revendedor faz.</p>' +
        '<ul class="wz-div-linhas" id="wz-div-linhas">' + linhasDiv() + "</ul></div>" +
      '<div class="wz-div-bloco wz-div-total"><h2 class="wz-div-t"><span class="wz-div-num" aria-hidden="true">3</span>Total</h2>' +
        '<p class="wz-div-tot">Você está dividindo <output id="wz-div-tot"></output> de cada pedido</p>' +
        '<p class="wz-sub" id="wz-div-rs"></p>' +
        '<div class="wz-faixa-trilho"><input id="wz-div-range" class="wz-range" type="range" min="' + q.min + '" max="' + q.max + '" step="' + q.passo + '" aria-label="Total dividido com a rede, em % de cada pedido" />' + marca + "</div>" +
        '<div class="wz-faixa-lim"><span>' + q.min + "%</span><span>" + q.max + "%</span></div>" +
        '<p class="wz-sub">Quer dividir menos ou mais? Puxe a barra: todos os níveis mudam juntos, na mesma proporção.</p>' +
        '<p class="wz-zona" id="wz-div-zona"></p>' +
      "</div>" +
      '<div class="wz-faixa-nota" id="wz-div-nota" aria-live="polite"></div>' +
    "</div>";
  }
  function notaDivisao(tot) {
    var p = planoAtual(), d = estado.div;
    var resp = Object.assign({}, p.resp, { generosidade: tot, divisao: { niveis: d.niveis.slice(), carreira: d.carreira, lideres: d.lideres } });
    var cfg = W.montarPlano(resp), r = W.resumo(cfg, "base"), kit = W.completar(resp).kit, ad = SIM.tetoPorPedido(cfg, "adesao").pct;
    var sobraMes = r.resultadoMes >= 0
      ? "sobram <strong>~" + W.moeda(r.resultadoMes) + " por mês</strong> pra empresa, já pagando o custo fixo"
      : "faltam <strong>~" + W.moeda(-r.resultadoMes) + " por mês</strong> pra pagar o custo fixo";
    return "<p>Na entrada (kit ou pedido de R$ " + inteiro(kit) + "), quem indicou e a rede acima recebem até <strong>R$ " + rs2(kit * ad / 100) +
        "</strong>. Só ganha quem comprou no mês, então na prática a rede recebe menos que o total.</p>" +
      '<p class="wz-previa">No mês 12, com o seu plano: a rede recebe <strong>~' + W.moeda(r.bonusRede) + " por mês</strong> em bônus" +
        (r.comissaoClientes > 0 ? " (fora " + W.moeda(r.comissaoClientes) + " de comissão nas vendas pros clientes)" : "") + ", " + sobraMes +
        " e o caixa " + (r.semVermelho ? "<strong>fica positivo desde o mês 1</strong>" : r.retorno ? "<strong>sai do vermelho no mês " + r.retorno + "</strong>" : "<strong>não sai do vermelho em 12 meses</strong>") + ".</p>";
  }
  var previaDiv = { raf: 0 };
  // atualiza total, barra, zona e botoes; `menos` = campo que a pessoa esta digitando (nao reescreve)
  function pintaDiv(menos) {
    var d = estado.div, rg = document.getElementById("wz-div-range");
    if (!d || !rg) return;
    var tot = somaDivTela(), cor = corTeto(tot);
    var out = document.getElementById("wz-div-tot");
    out.textContent = numBR(tot) + "%"; out.style.color = cor;
    if (!d.snap) rg.value = tot;
    var vb = Math.min(+rg.max, Math.max(+rg.min, d.snap ? +rg.value : tot));
    rg.style.setProperty("--wz-pct", ((vb - +rg.min) / (+rg.max - +rg.min) * 100) + "%");
    rg.style.setProperty("--wz-cor", cor);
    rg.setAttribute("aria-valuetext", numBR(tot) + "% de cada pedido");
    var z = document.getElementById("wz-div-zona");
    z.style.color = cor; z.innerHTML = icone(tot > 27 ? "alerta" : "balanca") + zonaTeto(tot);
    var mi = W.completar(planoAtual().resp).minimo;
    document.getElementById("wz-div-rs").innerHTML = "Num pedido de <strong>R$ " + inteiro(mi) + "</strong> (a compra mínima do mês), até <strong>R$ " + rs2(mi * tot / 100) + "</strong> viram bônus.";
    raiz.querySelectorAll(".wz-div-l input[data-k]").forEach(function (e) {
      if (e !== menos) e.value = numBR(valorDiv(e.getAttribute("data-k")));
    });
    var q = Q.filter(function (x) { return x.id === "generosidade"; })[0];
    raiz.querySelectorAll(".wz-step-b").forEach(function (b) {
      var k = b.getAttribute("data-k"), v = valorDiv(k);
      b.setAttribute("aria-disabled", String(+b.getAttribute("data-d") < 0 ? v <= minDiv(k) : tot >= q.max || v >= 30));
    });
    cancelAnimationFrame(previaDiv.raf);
    previaDiv.raf = requestAnimationFrame(function () {
      var nota = document.getElementById("wz-div-nota");
      if (nota && estado.div) nota.innerHTML = notaDivisao(somaDivTela());
    });
  }
  function ligarDivisao() {
    var caixa = raiz.querySelector(".wz-div"), rg = document.getElementById("wz-div-range");
    if (!caixa || !rg) return;
    // barra do total: escala a divisao de quando comecou a puxar (sem acumular arredondamento)
    rg.addEventListener("input", function () {
      var d = estado.div;
      if (!d.snap) d.snap = { niveis: d.niveis.slice(), carreira: d.carreira, lideres: d.lideres };
      var e = W.escalaDiv(d.snap, +rg.value, modeloDiv(), 0.1);
      d.niveis = e.niveis; d.carreira = e.carreira; if (d.svd) d.lideres = e.lideres;
      pintaDiv();
    });
    rg.addEventListener("change", function () { estado.div.snap = null; pintaDiv(); });
    // digitar o % de um nivel
    caixa.addEventListener("input", function (ev) {
      var e = ev.target;
      if (!e.matches || !e.matches("input[data-k]")) return;
      var v = parseFloat(String(e.value).replace(",", "."));
      if (!isFinite(v)) return;
      var k = e.getAttribute("data-k");
      poeDiv(k, limitaDiv(k, v));
      estado.div.snap = null;
      pintaDiv(e);
    });
    caixa.addEventListener("change", function (ev) {
      if (ev.target.matches && ev.target.matches("input[data-k]")) pintaDiv();
    });
    pintaDiv();
  }
  function mudaNiveis(n) {
    var d = estado.div, q = Q.filter(function (x) { return x.id === "generosidade"; })[0];
    // tirou niveis e voltou: os valores de antes voltam
    while (d.niveis.length > n) d.guardados[d.niveis.length - 1] = d.niveis.pop();
    while (d.niveis.length < n) {
      var i = d.niveis.length, ult = d.niveis[i - 1] || 1;
      d.niveis.push(d.guardados[i] !== undefined ? d.guardados[i] : Math.max(0.5, Math.min(1, ult)));
    }
    if (W.somaDiv(d, modeloDiv()) > q.max) {
      var e = W.escalaDiv(d, q.max, modeloDiv(), 0.1);
      d.niveis = e.niveis; d.carreira = e.carreira; if (d.svd) d.lideres = e.lideres;
    }
    d.snap = null;
    document.getElementById("wz-div-linhas").innerHTML = linhasDiv();
    raiz.querySelectorAll(".wz-div-nb").forEach(function (b) {
      var sel = +b.getAttribute("data-n") === n;
      b.classList.toggle("sel", sel); b.setAttribute("aria-checked", String(sel));
    });
    pintaDiv();
  }

  function telaPergunta() {
    var p = planoAtual(), i = estado.passo, q = Q[i], v = p.resp[q.id];
    var pct = Math.round(i / Q.length * 100);
    var opcoes = q.tipo ? "" : q.opcoes.map(function (o, j) {
      var sel = v === o.v;
      return '<button type="button" role="radio" aria-checked="' + sel + '" class="wz-op' + (sel ? " sel" : "") + '" data-acao="responder" data-i="' + j + '">' +
        '<span class="wz-op-ic">' + icone(o.icone) + "</span>" +
        '<span class="wz-op-txt"><span class="wz-op-rot">' + esc(o.rot) + "</span>" +
        (o.desc ? '<span class="wz-op-desc">' + esc(o.desc) + "</span>" : "") + "</span>" +
        '<span class="wz-op-marca" aria-hidden="true">' + icone("ok") + "</span></button>";
    }).join("");
    var respondidas = Q.filter(function (x) { return p.resp[x.id] !== undefined; });
    var lado = respondidas.length || p.resp.empresa ? (
      '<aside class="wz-lado" aria-label="Respostas até aqui"><h2>Seu plano até aqui</h2><ul>' +
        (p.resp.empresa ? '<li><button type="button" data-acao="nome">' + icone("predio") + '<span><span class="k">Empresa</span><span class="v">' + esc(p.resp.empresa) + "</span></span></button></li>" : "") +
        Q.map(function (x, k) {
          if (p.resp[x.id] === undefined) return "";
          var o = opcaoDe(x, p.resp[x.id]);
          return '<li><button type="button" data-acao="ir-pergunta" data-i="' + k + '"' + (k === i ? ' aria-current="step"' : "") + ">" +
            icone(o ? o.icone : "caixa") + '<span><span class="k">' + esc(CURTO[x.id]) + '</span><span class="v">' + esc(rotuloDe(x, p.resp)) + "</span></span></button></li>";
        }).join("") + "</ul></aside>") : "";
    return (
      '<div class="wz-q-grade">' +
        '<section class="wz-q">' +
          '<div class="wz-prog">' +
            '<span class="wz-prog-n">Pergunta ' + (i + 1) + " de " + Q.length + "</span>" +
          "</div>" +
          '<div class="wz-barra" role="progressbar" aria-valuemin="0" aria-valuemax="' + Q.length + '" aria-valuenow="' + i + '"><i style="width:' + pct + '%"></i></div>' +
          '<h1 id="wz-q-t">' + esc(q.titulo) + "</h1>" +
          '<p class="wz-ajuda">' + esc(q.ajuda) + "</p>" +
          (q.tipo === "faixa" ? blocoFaixa(q, v)
            : q.tipo === "custos" ? blocoCustos(q, p.resp)
            : q.tipo === "clientes" ? blocoClientes(q, p.resp)
            : q.tipo === "divisao" ? blocoDivisao(q, p.resp)
            : '<div class="wz-opcoes' + (q.opcoes.length > 4 ? " muitas" : "") + '" role="radiogroup" aria-labelledby="wz-q-t">' + opcoes + "</div>") +
          // faixa e custos confirmam o valor do controle; opcao segue com a resposta
          // marcada (escolher ja avanca sozinho — o Continuar serve pra quem voltou)
          navPasso("voltar", q.tipo === "faixa" ? "confirmar-faixa" : q.tipo === "custos" ? "confirmar-custos" : q.tipo === "clientes" ? "confirmar-clientes" : q.tipo === "divisao" ? "confirmar-divisao" : "proxima",
            q.tipo ? true : v !== undefined) +
        "</section>" + lado +
      "</div>"
    );
  }

  // ..................................................................... resultado
  // situacao vem de SIMW.resumo (margem + custo fixo + mes em que o caixa sai do vermelho)
  var VEREDITO = {
    paga: { ic: "ok", cor: "ok", t: "O plano se paga", curto: "Se paga" },
    apertado: { ic: "alerta", cor: "alerta", t: "Se paga, mas com margem apertada", curto: "Margem apertada" },
    demora: { ic: "alerta", cor: "alerta", t: "Já dá lucro no mês, mas o caixa ainda não saiu do vermelho", curto: "No vermelho em 12 meses" },
    "custo-fixo": { ic: "alerta", cor: "alerta", t: "As vendas ainda não pagam o custo fixo", curto: "Não paga o custo fixo" },
    quebra: { ic: "erro", cor: "erro", t: "Do jeito que está, cada venda dá prejuízo", curto: "Venda dá prejuízo" }
  };
  // ordem validada (dataviz validate_palette, surface #0a1628): bonus, produto,
  // frete+operacao, impostos, sobra
  var FATIAS = [
    { k: "bonus", rot: "Bônus e comissões da rede", cor: "#d95926" },
    { k: "produto", rot: "Produto", cor: "#3987e5" },
    { k: "freteOperacao", rot: "Frete e operação", cor: "#d55181" },
    { k: "impostos", rot: "Impostos", cor: "#c98500" },
    { k: "sobra", rot: "Sobra pra empresa", cor: "#199e70" }
  ];

  // usuario, 02/12: "faltou botao de criar novo, que dai vem zerado e com o
  // wizard". Fica no topo do resultado e da comparacao, sempre visivel.
  function barraPlanos(comNovo) {
    var n = estado.planos.filter(completo).length;
    return '<div class="wz-barra-planos">' +
      '<button type="button" class="wz-link" data-acao="inicio">' + icone("lista") + "Meus planos" + (n ? " (" + n + ")" : "") + "</button>" +
      (comNovo ? '<button type="button" class="wz-btn forte" data-acao="do-zero">' + icone("mais") + "Novo plano</button>" : "") +
    "</div>";
  }
  // mudou so o total (caminho "bonus menor", dica): a divisao salva acompanha
  function comDivisao(resp) {
    if (resp.divisao) { var c = W.completar(resp); if (c.divisao) resp.divisao = c.divisao; }
    return resp;
  }
  function linkCurto(p) { return location.origin + "/simulador/guiado/#c=" + W.codificar(p.resp); }

  // CENARIOS SAIRAM (10/12/2026). Usuario: "cauteloso, provavel e otimista tb
  // remove isso. So deixa o plano que ele configurou". Tudo no cenario base.


  function barra100(r) {
    var vals = FATIAS.map(function (f) { return Math.max(0, r.por100[f.k]); });
    var tot = vals.reduce(function (a, b) { return a + b; }, 0) || 1;
    var falta = r.por100.sobra < 0 ? -r.por100.sobra : 0;
    var segs = FATIAS.map(function (f, i) {
      if (vals[i] <= 0) return "";
      var w = vals[i] / tot * 100;
      return '<span class="wz-fatia" style="width:' + w.toFixed(2) + "%;background:" + f.cor + '" title="' + esc(f.rot) + ": R$ " + Math.round(r.por100[f.k]) + '">' +
        (w >= 9 ? "<b>R$ " + Math.round(r.por100[f.k]) + "</b>" : "") + "</span>";
    }).join("");
    var legenda = FATIAS.map(function (f) {
      var v = r.por100[f.k];
      return '<li><i style="background:' + f.cor + '"></i><span>' + f.rot + "</span><strong>" + (v < 0 ? "−" : "") + "R$ " + Math.abs(Math.round(v)) + "</strong></li>";
    }).join("");
    var lucro12 = r.sobraMes - r.custoFixoMes - r.aquisicaoMes;
    return '<div class="wz-card wz-viz"><h2>Para onde vão R$ 100 vendidos</h2>' +
      '<p class="wz-sub">Pense em cada R$ 100 que entram com as vendas do mês 12. A barra mostra pra onde vai cada pedaço; o <strong>verde</strong> é o que fica com a empresa.</p>' +
      '<div class="wz-barra100" role="img" aria-label="' + esc(FATIAS.map(function (f) { return f.rot + " R$ " + Math.round(r.por100[f.k]); }).join(", ")) + '">' + segs + "</div>" +
      (falta ? '<p class="wz-falta">' + icone("alerta") + "Faltam R$ " + Math.round(falta) + " em cada R$ 100: bônus e custos passam do que entra.</p>" : "") +
      '<ul class="wz-legenda">' + legenda + "</ul>" +
      // o verde ainda paga o custo fixo: sem isso a pessoa le "sobra" como lucro
      '<p class="wz-conclusao">' + icone("lampada") + "<span>No mês 12 o verde soma <strong>" + W.moeda(r.sobraMes) + "</strong>. Dele ainda sai o custo fixo (" +
        W.moeda(r.custoFixoMes) + ")" + (r.aquisicaoMes > 0 ? " e o custo de trazer gente nova (" + W.moeda(r.aquisicaoMes) + ")" : "") + ". " +
        (lucro12 >= 0 ? "Fica <strong>" + W.moeda(lucro12) + " de lucro</strong> no mês." : "Faltam <strong>" + W.moeda(-lucro12) + "</strong> no mês: o custo fixo é maior que a sobra.") +
      "</span></p></div>";
  }

  function graficoCaixa() {
    var r = calc(planoAtual(), estado.cenario).r, cx = r.caixaMeses, iMin = cx.indexOf(Math.min.apply(null, cx));
    var fim = cx[cx.length - 1];
    // 10/12/2026: comeca do zero, sem investimento (usuario: "comeca zerado
    // deixando os meses de prejuizo vermelho e qdo comeca dar lucro verde")
    return '<div class="wz-card wz-viz"><h2>Caixa da empresa, mês a mês</h2>' +
      '<p class="wz-sub">Cada barra é o caixa da empresa no fim do mês: o lucro de cada mês somado ao dos anteriores, começando do zero. ' +
      '<strong>Vermelho</strong>: ainda no prejuízo. <strong>Verde</strong>: já está no lucro.</p>' +
      '<div class="wz-caixa"><div class="wz-caixa-svg"></div><div class="wz-tip" role="status" hidden></div></div>' +
      '<p class="wz-eixo">Meses 1 a 12 · <span class="pos">■</span> no lucro <span class="neg">■</span> no prejuízo</p>' +
      '<ul class="wz-marcos">' +
        (cx[iMin] < 0 ? "<li>" + icone("alerta") + "<span><strong>Pior momento: mês " + (iMin + 1) + ", " + W.moeda(cx[iMin]) + ".</strong> É o dinheiro que você precisa ter pra atravessar o começo.</span></li>" : "") +
        "<li>" + icone(r.retorno ? "ok" : "calendario") + "<span>" + (r.semVermelho ? "<strong>O caixa fica positivo desde o primeiro mês.</strong>" : r.retorno ? "<strong>O caixa sai do vermelho no mês " + r.retorno + ".</strong>" : "<strong>O caixa não sai do vermelho em 12 meses.</strong>") + "</span></li>" +
        "<li>" + icone("cofre") + "<span>" + (fim >= 0 ? "No fim do mês 12 a empresa tem <strong>" + W.moeda(fim) + "</strong> em caixa." : "No fim do mês 12 o caixa ainda está em <strong>" + W.moeda(fim) + "</strong>.") + "</span></li>" +
      "</ul></div>";
  }

  // tabela de 12 meses, resumida pro leigo (a do avancado tem 20+ linhas)
  function tabelaMeses(r) {
    var linhas = r.meses.map(function (m, i) {
      var volta = !r.semVermelho && r.retorno === i + 1;
      return "<tr" + (volta ? ' class="volta"' : "") + "><th scope=\"row\"><span class=\"lg\">Mês </span>" + (i + 1) + (volta ? ' <span class="wz-tag-volta">saiu do vermelho</span>' : "") + "</th>" +
        '<td class="opc">' + m.ativos.toLocaleString("pt-BR") + "</td>" +
        "<td>" + W.moeda(m.vendas) + "</td>" +
        '<td class="opc">' + W.moeda(m.bonus) + "</td>" +
        '<td class="' + (m.resultado < 0 ? "neg" : "pos") + '">' + W.moeda(m.resultado) + "</td>" +
        '<td class="' + (m.caixa < 0 ? "neg" : "pos") + '"><strong>' + W.moeda(m.caixa) + "</strong></td></tr>";
    }).join("");
    return '<div class="wz-card wz-meses"><h2>Mês a mês, em resumo</h2>' +
      '<p class="wz-sub"><strong>Lucro do mês</strong> = vendas menos produto, bônus, impostos, frete, operação e custo fixo. ' +
      "<strong>Caixa</strong> = o lucro de cada mês somado ao dos anteriores, começando do zero.</p>" +
      '<div class="wz-meses-wrap"><table><thead><tr><th scope="col">Mês</th><th scope="col" class="opc">Revendedores</th><th scope="col">Vendas</th>' +
      '<th scope="col" class="opc">Bônus pra rede</th><th scope="col">Lucro<span class="lg"> do mês</span></th><th scope="col">Caixa</th></tr></thead><tbody>' + linhas + "</tbody></table></div>" +
      (r.retorno && !r.semVermelho ? '<p class="wz-meses-nota"><span class="wz-tag-volta">mês ' + r.retorno + "</span> linha verde: o caixa saiu do vermelho</p>" : "") + "</div>";
  }

  function svgCaixa(r, L) {
    var vals = r.caixaMeses, n = vals.length;
    var A = L < 420 ? 210 : 230, mx = 2, topo = 24, base = 44;
    var max = Math.max(0, Math.max.apply(null, vals)), min = Math.min(0, Math.min.apply(null, vals));
    var amp = (max - min) || 1, h = A - topo - base;
    var y = function (v) { return topo + (max - v) / amp * h; };
    var y0 = y(0), passo = (L - 2 * mx) / n, larg = Math.max(6, passo - (L < 420 ? 4 : 6));
    var iMin = vals.indexOf(Math.min.apply(null, vals));
    // rotulo so no ultimo mes e no pior — o pior so se nao encostar no ultimo
    var rotular = function (i) { return i === n - 1 || (i === iMin && n - 1 - iMin >= (L < 420 ? 5 : 3)); };
    var barras = vals.map(function (v, i) {
      var x = mx + i * passo + (passo - larg) / 2, yv = y(v), alto = Math.max(1, Math.abs(yv - y0));
      // verde no lucro, vermelho no prejuizo (10/12/2026). Par validado no
      // dataviz validate_palette sobre #0a1628: CVD protan 6,5 (faixa que exige
      // 2a codificacao: aqui e a barra acima/abaixo do zero e a legenda)
      var cor = v >= 0 ? "#199e70" : "#e66767", rr = Math.min(4, alto, larg / 2), d;
      // ponta arredondada so na extremidade de dado; base reta no zero
      if (v >= 0) d = "M" + x + "," + y0 + "V" + (yv + rr) + "Q" + x + "," + yv + " " + (x + rr) + "," + yv + "H" + (x + larg - rr) + "Q" + (x + larg) + "," + yv + " " + (x + larg) + "," + (yv + rr) + "V" + y0 + "Z";
      else d = "M" + x + "," + y0 + "V" + (yv - rr) + "Q" + x + "," + yv + " " + (x + rr) + "," + yv + "H" + (x + larg - rr) + "Q" + (x + larg) + "," + yv + " " + (x + larg) + "," + (yv - rr) + "V" + y0 + "Z";
      var cx = x + larg / 2, ancora = i === n - 1 ? "end" : "middle", tx = i === n - 1 ? x + larg : cx;
      var rot = rotular(i) ? '<text class="wz-rot-val" x="' + tx + '" y="' + (v >= 0 ? yv - 7 : yv + 16) + '" text-anchor="' + ancora + '">' + W.moeda(v) + "</text>" : "";
      return '<g class="wz-mes" tabindex="0" data-i="' + i + '" aria-label="Mês ' + (i + 1) + ": caixa " + W.moeda(v) + '">' +
        '<rect class="wz-hit" x="' + (mx + i * passo) + '" y="' + topo + '" width="' + passo + '" height="' + h + '"/>' +
        '<path d="' + d + '" fill="' + cor + '"/>' + rot +
        '<text class="wz-rot-mes" x="' + cx + '" y="' + (A - 6) + '" text-anchor="middle">' + (i + 1) + "</text></g>";
    }).join("");
    return '<svg viewBox="0 0 ' + L + " " + A + '" width="' + L + '" height="' + A + '" role="group" aria-label="Caixa acumulado nos 12 meses">' +
      '<line class="wz-zero" x1="' + mx + '" x2="' + (L - mx) + '" y1="' + y0 + '" y2="' + y0 + '"/>' + barras + "</svg>";
  }

  function ligarGraficoCaixa() {
    var caixa = raiz.querySelector(".wz-caixa");
    if (!caixa) return;
    var alvo = caixa.querySelector(".wz-caixa-svg"), tip = caixa.querySelector(".wz-tip");
    var r = calc(planoAtual(), estado.cenario).r;
    alvo.innerHTML = svgCaixa(r, Math.max(260, Math.floor(caixa.clientWidth)));
    function mostra(g) {
      var i = +g.getAttribute("data-i"), box = g.getBoundingClientRect(), cx = caixa.getBoundingClientRect();
      tip.innerHTML = "<strong>Mês " + (i + 1) + "</strong><span>Caixa " + W.moeda(r.caixaMeses[i]) + "</span><span>Resultado do mês " + W.moeda(r.resultadoMeses[i]) + "</span>";
      tip.hidden = false;
      tip.style.left = Math.max(80, Math.min(cx.width - 80, box.left - cx.left + box.width / 2)) + "px";
    }
    alvo.querySelectorAll(".wz-mes").forEach(function (g) {
      g.addEventListener("mouseenter", function () { mostra(g); });
      g.addEventListener("focus", function () { mostra(g); });
      g.addEventListener("click", function () { mostra(g); });
    });
    caixa.addEventListener("mouseleave", function () { tip.hidden = true; });
  }

  // redesenha o grafico quando a largura muda (girar o celular, redimensionar)
  var larguraAntes = 0, timerLargura = null;
  window.addEventListener("resize", function () {
    clearTimeout(timerLargura);
    timerLargura = setTimeout(function () {
      if (estado.tela === "resultado" && Math.abs(window.innerWidth - larguraAntes) > 20) { larguraAntes = window.innerWidth; ligarGraficoCaixa(); }
    }, 150);
  });

  function telaResultado() {
    var p = planoAtual(), c = calc(p, estado.cenario), r = c.r, ver = VEREDITO[r.situacao] || VEREDITO.paga;
    var bonus = Math.round(r.por100.bonus), sobra = Math.round(r.por100.sobra);
    var frase = r.situacao === "quebra"
      ? "Bônus e custos passam do que entra: em cada R$ 100 vendidos faltam R$ " + Math.abs(sobra) + "."
      : "De cada R$ 100 vendidos, R$ " + bonus + " voltam pra rede em bônus e sobram R$ " + sobra + " pra empresa, depois de produto, impostos, frete e operação.";
    var retorno = r.situacao === "quebra" ? ""
      : r.situacao === "custo-fixo" ? "No mês 12 essa sobra ainda fica " + W.moeda(-r.resultadoMes) + " abaixo do custo fixo."
      : r.semVermelho ? "O caixa fica positivo desde o primeiro mês."
      : r.retorno ? "O caixa sai do vermelho no mês " + r.retorno + "."
      : "No mês 12 já sobram " + W.moeda(r.resultadoMes) + " depois do custo fixo, mas o caixa ainda não saiu do vermelho.";
    var kpis = [
      { ic: "pessoas", rot: "Revendedores ativos", val: inteiro(r.ativos), sub: "no mês 12" },
      { ic: "vendas", rot: "Vendas por mês", val: W.moeda(r.faturamentoMes), sub: "no mês 12 · " + W.moeda(r.faturamentoAno) + " no ano" },
      { ic: "presente", rot: "Bônus e comissões pagos", val: W.moeda(r.bonusMes) + "/mês", sub: "R$ " + bonus + " de cada R$ 100" },
      { ic: "calendario", rot: r.semVermelho ? "Caixa positivo" : "Sai do vermelho", val: r.semVermelho ? "Desde o mês 1" : r.retorno ? "Mês " + r.retorno : "Depois de 12 meses", sub: "caixa no mês 12: " + W.moeda(r.caixaFinal) }
    ].map(function (k) {
      return '<div class="wz-kpi">' + icone(k.ic) + '<span class="rot">' + k.rot + '</span><span class="val">' + esc(k.val) + '</span><span class="sub">' + esc(k.sub) + "</span></div>";
    }).join("");

    // plano no prejuizo: caminhos pro lucro no topo; plano que ja da lucro: as
    // dicas de sempre, la embaixo. Os dois botoes criam a versao e abrem ela.
    var cam = caminhosDe(p);
    var caminhos = cam.lucro ? "" : cam.lista.map(function (x, i) {
      var quando = x.r.semVermelho ? "caixa positivo desde o mês 1" : x.r.retorno ? "sai do vermelho no mês " + x.r.retorno : "caixa no mês 12: " + W.moeda(x.r.caixaFinal);
      return '<li class="' + (x.resolve ? "ok" : "parcial") + '">' +
        '<p class="wz-cam-o">' + (x.varias ? "Juntando: " + esc(x.varias.join("; ")) : esc(x.texto)) + "</p>" +
        '<p class="wz-cam-e">' + icone(x.resolve ? "ok" : "alerta") + (x.resolve
          ? "<span><strong>Dá lucro:</strong> " + quando + ", caixa no mês 12 de " + W.moeda(x.r.caixaFinal) + ".</span>"
          : "<span>Melhora, mas sozinho não basta: o caixa do mês 12 vai de " + W.moeda(r.caixaFinal) + " pra " + W.moeda(x.r.caixaFinal) + ".</span>") + "</p>" +
        '<button type="button" class="wz-btn ' + (x.resolve ? "forte" : "") + '" data-acao="caminho" data-i="' + i + '">Criar essa versão' + icone("seta") + "</button>" +
      "</li>";
    }).join("");
    var dicas = !cam.lucro ? "" : W.dicas(p.resp).map(function (d, i) {
      return '<li>' + icone("lampada") + '<div><p>' + esc(d.texto) + "</p>" +
        (d.alt ? '<button type="button" class="wz-link" data-acao="variar" data-i="' + i + '">' + icone("seta") + "Criar essa versão</button>" : "") +
        "</div></li>";
    }).join("");

    var respostas = (p.resp.empresa ? '<li><button type="button" data-acao="mudar-nome">' + icone("predio") +
        '<span><span class="k">Empresa</span><span class="v">' + esc(p.resp.empresa) + "</span></span>" +
        '<span class="wz-mudar">' + icone("lapis") + "mudar</span></button></li>" : "") + Q.map(function (q, i) {
      var o = opcaoDe(q, p.resp[q.id]);
      return '<li><button type="button" data-acao="mudar" data-i="' + i + '">' + icone(o ? o.icone : "caixa") +
        '<span><span class="k">' + esc(CURTO[q.id]) + '</span><span class="v">' + esc(rotuloDe(q, p.resp)) + "</span></span>" +
        '<span class="wz-mudar">' + icone("lapis") + "mudar</span></button></li>";
    }).join("");

    var cfg = c.cfg, op = cfg.operacao;
    // simulador completo (avancado) leva o codigo curto (#w=): remonta o plano
    // pelo SIMW. Desde 10/12/2026 so aparece no fim do resultado (usuario: "tira o
    // avancado por enquanto, esconde... deixa uma opcao no final de acessar o
    // completo avancado. Galera nao vai conseguir usar o avancado")
    var completoUrl = "../#w=" + W.codificar(p.resp) + "&k=" + estado.cenario;
    var zap = "https://wa.me/5511994566726?text=" + encodeURIComponent(
      "Olá! Montei um plano no simulador guiado do Sistema Venda Direta (" + p.nome + "): R$ " + bonus + " de cada R$ 100 pra rede, sobra de R$ " + sobra +
      ". Quero conversar sobre ele. " + linkCurto(p));
    var n = estado.planos.filter(completo).length;

    return (
      '<section class="wz-res">' + barraPlanos(false) +
        '<div class="wz-res-topo">' +
          '<label class="wz-nome"><span class="sr-only">Nome do plano</span>' + icone("lapis") +
            '<input type="text" maxlength="40" size="' + tamanhoNome(p.nome) + '" value="' + esc(p.nome) + '" data-campo="nome" /></label>' +
        "</div>" +
        '<h1 class="wz-veredito cor-' + ver.cor + '">' + icone(ver.ic) + "<span>" + ver.t + "</span></h1>" +
        '<p class="wz-frase">' + frase + " " + retorno + "</p>" +
        (caminhos ? '<div class="wz-card wz-caminhos"><h2>' + icone("lampada") + "Como chegar no lucro</h2>" +
          '<p class="wz-sub">Mudanças calculadas no seu plano. Toque em uma: a versão nova abre na hora e esta fica salva em Meus planos.</p>' +
          "<ul>" + caminhos + "</ul></div>" : "") +
        '<div class="wz-kpis">' + kpis + "</div>" +
        '<div class="wz-res-grade">' + barra100(r) + graficoCaixa() + "</div>" +
        tabelaMeses(r) +
        (dicas ? '<div class="wz-card wz-dicas"><h2>O que mudaria o resultado</h2><ul>' + dicas + "</ul></div>" : "") +
        '<div class="wz-card wz-respostas"><h2>O que você respondeu</h2><ul>' + respostas + "</ul></div>" +
        '<div class="wz-card wz-avancado">' + icone("ajuste") + "<div><h2>Simulador completo</h2>" +
          "<p>Pra quem já conhece plano de marketing multinível: cada bônus, nível, título e premissa, regra por regra. Abre com este plano.</p>" +
          '<a class="wz-link" href="' + completoUrl + '" data-avancado="1">Abrir o simulador completo' + icone("seta") + "</a></div></div>" +
        // usuario, 02/12: "essas opcoes deixa fixa na base dessa tela, da destaque
        // pra ajuste fino... criar outra versao e novo plano deve ser 1 botao so...
        // conversar no zap deixa um botao flutuando"
        '<div class="wz-dock" role="region" aria-label="Ações do plano"><div class="wz-dock-in">' +
          '<div class="wz-novo">' +
            '<button type="button" class="wz-btn forte" data-acao="novo-menu" aria-haspopup="true" aria-expanded="false">' + icone("mais") + "<span>Novo plano</span></button>" +
            '<div class="wz-menu" role="menu" hidden>' +
              '<button type="button" role="menuitem" data-acao="nova-versao">' + icone("copia") + "<span><strong>Copiar este e mudar</strong><small>mesmas respostas, você troca o que quiser</small></span></button>" +
              '<button type="button" role="menuitem" data-acao="prontos">' + icone("ok") + "<span><strong>Usar um plano pronto</strong><small>pontos de partida que fecham a conta</small></span></button>" +
              '<button type="button" role="menuitem" data-acao="do-zero">' + icone("mais") + "<span><strong>Começar do zero</strong><small>todas as perguntas em branco</small></span></button>" +
            "</div>" +
          "</div>" +
          (n > 1 ? '<button type="button" class="wz-btn" data-acao="comparar" aria-label="Comparar os ' + n + ' planos">' + icone("comparar") + '<span class="rot">Comparar (' + n + ")</span></button>" : "") +
          '<button type="button" class="wz-btn" data-acao="compartilhar" aria-label="Compartilhar este plano">' + icone("link") + '<span class="rot">Compartilhar</span></button>' +
          (window.SIMIA ? '<button type="button" class="wz-btn" data-acao="ia" aria-label="Refinar este plano com uma IA (ChatGPT ou Claude)"><span class="sia-mini">' + window.SIMIA.logos() + '</span><span class="rot">Usar IA</span></button>' : "") +
        "</div></div>" +
        '<a class="wz-zap-flutua" href="' + esc(zap) + '" target="_blank" rel="noopener" aria-label="Conversar sobre este plano no WhatsApp">' + icone("zap") + '<span class="rot">Conversar</span></a>' +
        '<p class="wz-aviso">Projeção ilustrativa, não é promessa de renda nem de resultado. Premissas: margem do produto de ' + (100 - cfg.cmv) +
          "%, impostos de " + op.impostos + "%, " +
          op.conversao + "% dos cadastros viram compra e " + op.perdaMensal + "% da rede para por mês. Todas mudam no simulador completo.</p>" +
      "</section>"
    );
  }

  // ...................................................................... comparar
  function telaComparar() {
    var ps = estado.planos.filter(completo);
    var rs = ps.map(function (p) { return calc(p, estado.cenario).r; });
    // melhor por linha: maior (ou menor, quando 'menor')
    // no celular a tabela vira um card por item (a coluna de rotulos comia a tela)
    var blocos = [];
    function linha(rot, ic, valor, texto, melhor) {
      var nums = ps.map(function (p, i) { return valor(rs[i], p); });
      var alvo = null;
      if (melhor && ps.length > 1) {
        var validos = nums.filter(function (x) { return x !== null && isFinite(x); });
        if (validos.length) alvo = melhor === "menor" ? Math.min.apply(null, validos) : Math.max.apply(null, validos);
        if (validos.length && validos.every(function (x) { return x === alvo; })) alvo = null;
      }
      var celulas = ps.map(function (p, i) {
        var top = alvo !== null && nums[i] === alvo;
        return { top: top, html: texto(rs[i], p) + (top ? icone("estrela", "wz-top") + '<span class="sr-only"> (melhor)</span>' : "") };
      });
      blocos.push('<div class="wz-met"><h2>' + icone(ic) + rot + "</h2><ul>" + ps.map(function (p, i) {
        return "<li" + (celulas[i].top ? ' class="melhor"' : "") + "><span>" + esc(p.nome) + "</span><strong>" + celulas[i].html + "</strong></li>";
      }).join("") + "</ul></div>");
      return "<tr><th scope=\"row\">" + icone(ic) + rot + "</th>" + celulas.map(function (c) {
        return "<td" + (c.top ? ' class="melhor"' : "") + ">" + c.html + "</td>";
      }).join("") + "</tr>";
    }
    var corpo = ps.length ? (
      '<div class="wz-tabela-wrap"><table class="wz-tabela"><thead><tr><th scope="col"><span class="sr-only">Item</span></th>' +
        ps.map(function (p) {
          return '<th scope="col"><span class="wz-col-nome">' + esc(p.nome) + "</span>" +
            '<span class="wz-col-acoes"><button type="button" class="wz-mini" data-acao="abrir" data-id="' + p.id + '">abrir</button>' +
            '<button type="button" class="wz-mini" data-acao="remover" data-id="' + p.id + '" aria-label="Remover ' + esc(p.nome) + '">' + icone("lixo") + "</button></span></th>";
        }).join("") + "</tr></thead><tbody>" +
        linha("Resultado", "ok", function () { return null; }, function (r) { var v = VEREDITO[r.situacao] || VEREDITO.paga; return '<span class="wz-tag cor-' + v.cor + '">' + icone(v.ic) + v.curto + "</span>"; }) +
        linha("Modelo de bônus", "arvore", function () { return null; }, function (r, p) { return esc(rotuloResposta("modelo", p.resp.modelo)); }) +
        linha("Entrada (kit ou pedido)", "pacote", function () { return null; }, function (r, p) { return esc(rotuloResposta("kit", p.resp.kit)); }) +
        linha("Compra mínima", "carrinho", function () { return null; }, function (r, p) { return esc(rotuloResposta("minimo", p.resp.minimo)); }) +
        linha("Vendas pra clientes", "pessoas", function () { return null; }, function (r, p) { return esc(rotuloDe(Q.filter(function (x) { return x.id === "clientes"; })[0], p.resp)); }) +
        linha("Custo fixo por mês", "predio", function () { return null; }, function (r, p) { return esc(rotuloResposta("custos", W.completar(p.resp).custos)); }) +
        linha("Imposto sobre as vendas", "recibo", function () { return null; }, function (r, p) { return pctTxt(W.completar(p.resp).imposto); }) +
        linha("Bônus por pedido", "balanca", function () { return null; }, function (r, p) { return esc(rotuloDe(Q.filter(function (x) { return x.id === "generosidade"; })[0], p.resp)); }) +
        linha("Volta pra rede (de cada R$ 100)", "presente", function () { return null; }, function (r) { return "R$ " + Math.round(r.por100.bonus); }) +
        linha("Sobra pra empresa (de cada R$ 100)", "cofre", function (r) { return Math.round(r.por100.sobra); }, function (r) { return (r.por100.sobra < 0 ? "−" : "") + "R$ " + Math.abs(Math.round(r.por100.sobra)); }, "maior") +
        linha("Revendedores ativos (mês 12)", "pessoas", function (r) { return r.ativos; }, function (r) { return inteiro(r.ativos); }, "maior") +
        linha("Vendas por mês (mês 12)", "vendas", function (r) { return Math.round(r.faturamentoMes); }, function (r) { return W.moeda(r.faturamentoMes); }, "maior") +
        linha("Caixa no mês 12", "carteira", function (r) { return Math.round(r.caixaFinal); }, function (r) { return W.moeda(r.caixaFinal); }, "maior") +
        linha("Sai do vermelho", "calendario", function (r) { return r.retorno || null; }, function (r) { return r.semVermelho ? "desde o mês 1" : r.retorno ? "mês " + r.retorno : "depois de 12 meses"; }, "menor") +
        "</tbody></table></div>" +
        '<div class="wz-comp-mob"><ul class="wz-comp-planos">' + ps.map(function (p) {
          return '<li><span>' + esc(p.nome) + '</span><button type="button" class="wz-mini" data-acao="abrir" data-id="' + p.id + '">abrir</button>' +
            '<button type="button" class="wz-mini" data-acao="remover" data-id="' + p.id + '" aria-label="Remover ' + esc(p.nome) + '">' + icone("lixo") + "</button></li>";
        }).join("") + "</ul>" + blocos.join("") + "</div>"
    ) : '<p class="wz-lead">Nenhum plano completo ainda.</p>';
    return (
      '<section class="wz-comp">' +
        '<div class="wz-prog"><button type="button" class="wz-link" data-acao="voltar-res">' + icone("volta") + "Voltar</button></div>" + barraPlanos(true) +
        "<h1>Comparar planos</h1>" +
        '<p class="wz-lead">Mesmas perguntas, respostas diferentes. A estrela marca o melhor de cada linha.</p>' +
        corpo +
      "</section>"
    );
  }

  // ------------------------------------------------------------------- acoes
  raiz.addEventListener("click", function (ev) {
    var b = ev.target.closest("[data-acao]");
    if (!b) return;
    var acao = b.getAttribute("data-acao"), p = planoAtual();
    if (acao === "ref") {
      var rgr = document.getElementById("wz-range");
      if (rgr) { rgr.value = b.getAttribute("data-v"); rgr.dispatchEvent(new Event("input", { bubbles: true })); }
      estado.refSeg = b.getAttribute("data-seg");
      raiz.querySelectorAll(".wz-ref").forEach(function (x) { x.classList.toggle("sel", x === b); });
      return;
    }
    if (acao === "caminho") {
      var cm = caminhosDe(p).lista[+b.getAttribute("data-i")];
      if (!cm) return;
      var nb = p.nome.split(" · ")[0];
      var np = criarPlano(comDivisao(Object.assign({}, p.resp, cm.alt)), nomeUnico(nb + " · " + cm.curto));
      evento("simw_versao", { de: "caminho-" + cm.tipo });
      eventoResultado(np, "caminho-" + cm.tipo);
      ir("resultado", { atual: np.id, voltarPara: null });
      aviso("Nova versão criada: " + cm.curto + ". A anterior fica em Meus planos.");
      return;
    }
    if (acao === "pronto") {
      var sug = W.SUGESTOES.filter(function (x) { return x.id === b.getAttribute("data-id"); })[0];
      if (!sug) return;
      var pp = criarPlano(sug.resp, nomeUnico(sug.nome));
      evento("simw_pronto", { origem: sug.id });
      eventoResultado(pp, sug.id);
      ir("resultado", { voltarPara: null });
      aviso("Plano pronto aberto. Toque em \u201cmudar\u201d no que for diferente na sua empresa.");
      return;
    }
    if (acao === "prontos") {
      ir("inicio");
      var lp = document.getElementById("wz-prontos");
      if (lp) lp.scrollIntoView({ block: "start" });
      return;
    }
    if (acao === "comecar" || acao === "do-zero") {
      criarPlano({});
      evento("simw_inicio", { origem: acao });
      ir("nome", { passo: 0, voltarPara: null });
      focarEmpresa();
    } else if (acao === "responder") {
      var q = Q[estado.passo], o = q.opcoes[+b.getAttribute("data-i")];
      p.resp[q.id] = o.v; gravar();
      raiz.querySelectorAll(".wz-op").forEach(function (x) { x.classList.remove("sel"); x.setAttribute("aria-checked", "false"); });
      b.classList.add("sel"); b.setAttribute("aria-checked", "true");
      evento("simw_resposta", { pergunta: q.id, valor: String(o.v) });
      setTimeout(avancar, 220);
    } else if (acao === "proxima") {
      avancar();
    } else if (acao === "voltar") {
      if (estado.voltarPara === "resultado" && completo(p)) ir("resultado");
      else if (estado.passo > 0) ir("pergunta", { passo: estado.passo - 1 });
      else { ir("nome"); focarEmpresa(); }
    } else if (acao === "ir-pergunta" || acao === "mudar") {
      ir("pergunta", { passo: +b.getAttribute("data-i"), voltarPara: acao === "mudar" ? "resultado" : estado.voltarPara });
    } else if (acao === "div-n") {
      mudaNiveis(+b.getAttribute("data-n"));
    } else if (acao === "div-passo") {
      if (b.getAttribute("aria-disabled") === "true") return;
      var kd = b.getAttribute("data-k"), vd = valorDiv(kd), dir = +b.getAttribute("data-d");
      // anda de 0,5 em 0,5 (de 6,9 vai pra 7 ou 6,5)
      var nvd = dir > 0 ? Math.floor(vd * 2 + 1e-9) / 2 + 0.5 : Math.ceil(vd * 2 - 1e-9) / 2 - 0.5;
      poeDiv(kd, limitaDiv(kd, nvd));
      estado.div.snap = null;
      pintaDiv();
    } else if (acao === "confirmar-divisao") {
      var dd = estado.div, totd = somaDivTela();
      p.resp.divisao = { niveis: dd.niveis.slice(), carreira: dd.carreira };
      if (dd.svd) p.resp.divisao.lideres = dd.lideres;
      p.resp.generosidade = totd;
      gravar();
      evento("simw_resposta", { pergunta: "generosidade", valor: numBR(totd) + "% em " + dd.niveis.length + " níveis" });
      avancar();
    } else if (acao === "confirmar-faixa") {
      var qf = Q[estado.passo], rg = document.getElementById("wz-range");
      p.resp[qf.id] = +rg.value;
      if (qf.id === "margem") {
        // o tipo de produto so muda o frete (digital); arrastou pra outra margem: "outro"
        var ref = qf.refs.filter(function (x) { return x.seg === estado.refSeg; })[0];
        if (ref && ref.v === +rg.value) p.resp.segmento = ref.seg;
        else if (!p.resp.segmento || p.resp.segmento === "digital") p.resp.segmento = "outro";
        estado.refSeg = null;
      }
      gravar();
      evento("simw_resposta", { pergunta: qf.id, valor: String(rg.value) });
      avancar();
    } else if (acao === "novo-menu") {
      var menu = b.parentNode.querySelector(".wz-menu"), abrir = menu.hidden;
      menu.hidden = !abrir; b.setAttribute("aria-expanded", String(abrir));
      if (abrir) { var pri = menu.querySelector("button"); if (pri) pri.focus(); }
    } else if (acao === "compartilhar") {
      var url = linkCurto(p), celular = !!(navigator.share && /Mobi|Android|iPhone/i.test(navigator.userAgent));
      evento("simw_compartilhar");
      if (window.SVDLEAD && window.SVDLEAD.evento) window.SVDLEAD.evento("compartilhar", { destino: celular ? "celular" : "copiar" });
      if (celular) {
        navigator.share({ title: "Plano " + p.nome, text: "Olha o plano que montei no simulador do Sistema Venda Direta:", url: url }).catch(function () {});
      } else if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(url).then(function () { aviso("Link copiado. Quem abrir vê este mesmo plano."); },
          function () { window.prompt("Copie o link do plano:", url); });
      } else {
        window.prompt("Copie o link do plano:", url);
      }
    } else if (acao === "confirmar-clientes") {
      var cc = raiz.querySelector(".wz-clientes"), vv = cc && cc.lerValores ? cc.lerValores() : {};
      ["clientes", "ticket", "comissao"].forEach(function (k) { if (vv[k] !== undefined) p.resp[k] = vv[k]; });
      delete p.resp.online;
      gravar();
      evento("simw_resposta", { pergunta: "clientes", valor: [p.resp.clientes, p.resp.ticket, p.resp.comissao].join("/") });
      avancar();
    } else if (acao === "confirmar-custos") {
      var cx = raiz.querySelector(".wz-custos:not(.wz-clientes)"), itens = cx && cx.lerItens ? cx.lerItens() : W.custosSugeridos(W.completar(p.resp).rede);
      p.resp.custosItens = itens;
      p.resp.custos = W.somaCustos(itens);
      var imp = cx && cx.lerImposto ? cx.lerImposto() : undefined;
      if (imp !== undefined) p.resp.imposto = imp;
      gravar();
      evento("simw_resposta", { pergunta: "custos", valor: String(p.resp.custos) });
      avancar();
    } else if (acao === "ia") {
      var pia = planoAtual(), comPlano = estado.tela === "resultado" && pia && completo(pia);
      var ria = comPlano ? calc(pia, estado.cenario).r : null;
      window.SIMIA.abrir({ modo: "guiado",
        link: comPlano ? location.origin + "/simulador/guiado/?" + W.paraParametros(pia.resp) : "",
        resumo: ria ? "de cada R$ 100 vendidos, R$ " + Math.round(ria.por100.bonus) + " vão pra rede e sobram R$ " + Math.round(ria.por100.sobra) +
          " pra empresa; " + (ria.semVermelho ? "o caixa fica positivo desde o mês 1" : ria.retorno ? "o caixa sai do vermelho no mês " + ria.retorno : "o caixa não sai do vermelho em 12 meses") + "." : "" });
    } else if (acao === "nome" || acao === "mudar-nome") {
      ir("nome", acao === "mudar-nome" ? { voltarPara: "resultado" } : null);
      focarEmpresa();
    } else if (acao === "ver-resultado") {
      ir("resultado");
    } else if (acao === "nova-versao") {
      var copia = criarPlano(p.resp, nomeUnico(p.nome + " (versão)"));
      evento("simw_versao", { de: "copia" });
      ir("resultado", { atual: copia.id });
      var resp = raiz.querySelector(".wz-respostas");
      if (resp) resp.scrollIntoView({ behavior: "smooth", block: "start" });
      aviso("Versão criada. Toque em \u201cmudar\u201d no que quiser trocar.");
    } else if (acao === "variar") {
      var d = W.dicas(p.resp)[+b.getAttribute("data-i")];
      if (d && d.alt) {
        var resp = comDivisao(Object.assign({}, p.resp, d.alt));
        var nome = nomeUnico(p.nome.split(" · ")[0] + (d.tipo === "bonus" ? " · bônus menor" : d.tipo === "caixa" ? " · mais gente" : " · versão"));
        var nv = criarPlano(resp, nome);
        evento("simw_versao", { de: "dica-" + d.tipo });
        ir("resultado", { atual: nv.id, voltarPara: null });
        aviso("Nova versão criada. A anterior fica em Meus planos.");
      }
    } else if (acao === "comparar") {
      evento("simw_comparar", { planos: estado.planos.filter(completo).length });
      if (window.SVDLEAD && window.SVDLEAD.evento) window.SVDLEAD.evento("comparar", { qtd: estado.planos.filter(completo).length, plano: "" });
      ir("comparar");
    } else if (acao === "inicio") {
      ir("inicio");
    } else if (acao === "voltar-res") {
      ir(p && completo(p) ? "resultado" : "inicio");
    } else if (acao === "abrir") {
      estado.atual = b.getAttribute("data-id"); gravar();
      ir("resultado");
    } else if (acao === "remover") {
      var id = b.getAttribute("data-id"), alvo = estado.planos.filter(function (x) { return x.id === id; })[0];
      // usuario, 02/12: "faltou opcao de poder apagar, com confirm"
      if (!alvo || !window.confirm("Apagar o plano “" + alvo.nome + "”? Não dá pra desfazer.")) return;
      estado.planos = estado.planos.filter(function (x) { return x.id !== id; });
      if (estado.atual === id) estado.atual = (estado.planos[estado.planos.length - 1] || {}).id || null;
      gravar();
      evento("simw_apagar");
      aviso("Plano apagado.");
      if (b.hasAttribute("data-ficar")) render();
      else ir(estado.planos.filter(completo).length ? "comparar" : "inicio");
    }
  });

  // link do fim do resultado pro simulador completo (10/12/2026)
  raiz.addEventListener("click", function (ev) {
    if (ev.target.closest && ev.target.closest("[data-avancado]")) evento("simw_avancado");
  });

  document.addEventListener("click", function (ev) {
    if (ev.target.closest && ev.target.closest(".wz-novo")) return;
    raiz.querySelectorAll(".wz-menu").forEach(function (m) { m.hidden = true; });
  });
  document.addEventListener("keydown", function (ev) {
    if (ev.key !== "Escape") return;
    raiz.querySelectorAll(".wz-menu").forEach(function (m) { m.hidden = true; });
  });

  function focarEmpresa() {
    var c = document.getElementById("wz-empresa");
    if (c) setTimeout(function () { try { c.focus(); c.select(); } catch (e) {} }, 30);
  }

  raiz.addEventListener("submit", function (ev) {
    var f = ev.target;
    if (!f || f.getAttribute("data-form") !== "empresa") return;
    ev.preventDefault();
    var campo = document.getElementById("wz-empresa"), nome = campo.value.replace(/\s+/g, " ").trim(), p = planoAtual();
    var erro = document.getElementById("wz-empresa-erro");
    if (nome.length < 2) {
      erro.textContent = "Digite o nome da empresa (ou do projeto).";
      campo.setAttribute("aria-invalid", "true"); campo.focus();
      return;
    }
    p.resp.empresa = nome;
    p.nome = nomeUnico(nome, p.id);
    gravar();
    evento("simw_empresa");
    if (estado.voltarPara === "resultado" && completo(p)) ir("resultado");
    else ir("pergunta", { passo: 0 });
  });

  // largura do campo acompanha o nome (com 14ch fixo, "Bela Cosméticos" cortava)
  function tamanhoNome(nome) { return Math.max(8, Math.min(40, String(nome || "").length + 2)); }

  raiz.addEventListener("input", function (ev) {
    if (ev.target.getAttribute("data-campo") === "nome") {
      ev.target.size = tamanhoNome(ev.target.value);
      var p = planoAtual();
      if (p) { p.nome = ev.target.value.trim() || p.nome; gravar(); }
    }
  });

  function avancar() {
    var p = planoAtual();
    if (estado.voltarPara === "resultado" && completo(p)) { ir("resultado"); return; }
    if (estado.passo < Q.length - 1) { ir("pergunta", { passo: estado.passo + 1 }); return; }
    eventoResultado(p, "perguntas");
    ir("resultado", { voltarPara: null });
  }
  // 10/12/2026: o resultado leva o plano (codigo curto, sem o nome da empresa)
  // e o veredito, pra jornada do lead mostrar QUAL plano a pessoa montou
  function eventoResultado(p, origem) {
    var r = calc(p, "base").r, v = VEREDITO[r.situacao] || VEREDITO.paga;
    var sem = Object.assign({}, p.resp); delete sem.empresa;
    evento("simw_resultado", { modelo: String(p.resp.modelo), origem: origem,
      resultado: v.curto + (r.situacao === "paga" || r.situacao === "apertado" ? (r.semVermelho ? " · positivo desde o mês 1" : " · sai do vermelho no mês " + r.retorno) : ""),
      plano: W.codificar(sem) });
  }

  function aviso(txt) {
    var t = document.createElement("div");
    t.className = "wz-toast"; t.setAttribute("role", "status"); t.textContent = txt;
    document.body.appendChild(t);
    setTimeout(function () { t.remove(); }, 3500);
  }

  // gatilhos no lead (js/simulador-ia.js): modo e o link legivel do plano da hora
  if (window.SVDLEAD) {
    window.SVDLEAD.modo = "guiado";
    window.SVDLEAD.plano = function () {
      var pp = planoAtual();
      return pp && completo(pp) ? location.origin + "/simulador/guiado/?" + W.paraParametros(pp.resp) : "";
    };
  }

  carregar();
  // link curto de plano compartilhado: entra na lista de quem abriu (sem
  // duplicar) e abre direto no resultado
  var mc = location.hash.match(/[#&]c=([^&]+)/);
  var qs = new URLSearchParams(location.search);
  var deIA = W.deParametros(function (k) { return qs.get(k); });
  if (deIA) {
    // link legivel (montado por uma IA, 02/12/2026): mesmo caminho do #c=
    mc = [null, W.codificar(deIA)];
    evento("simw_link_ia");
    history.replaceState(null, "", location.pathname);
  }
  if (mc) {
    var recebido = W.decodificar(mc[1]);
    if (recebido) {
      var cod = W.codificar(recebido);
      var ja = estado.planos.filter(function (x) { return completo(x) && W.codificar(x.resp) === cod; })[0];
      if (ja) { estado.atual = ja.id; gravar(); } else { criarPlano(recebido, nomeUnico(recebido.empresa || "Plano compartilhado")); }
      estado.tela = "resultado";
      evento("simw_link_aberto");
    }
  } else {
    // F5 (ou link) numa fase: volta pra ela
    var rota = lerRota(location.hash);
    if (rota) { estado.tela = rota.tela; if (rota.passo !== undefined) estado.passo = rota.passo; }
  }
  var p0 = planoAtual();
  if (p0 && completo(p0) && /[?&]abrir=resultado/.test(location.search)) estado.tela = "resultado";
  render();
  gravarRota(true);
})();
