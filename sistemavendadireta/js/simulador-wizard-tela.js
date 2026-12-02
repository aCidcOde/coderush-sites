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
  var CURTO = { segmento: "Produto", rede: "Rede hoje", novos: "Novos por mês", kit: "Kit de entrada",
    minimo: "Compra mínima", modelo: "Bônus", generosidade: "Teto de bônus", online: "Venda online",
    custos: "Custo fixo", investimento: "Investimento" };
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
    semente: '<path d="M12 21v-8"/><path d="M12 13C12 9 9.5 6.5 5 6.5c0 4 2.5 6.5 7 6.5z"/><path d="M12 11c0-3.5 2-5.5 6.5-5.5 0 3.5-2 5.5-6.5 5.5z"/>',
    pessoa: '<circle cx="12" cy="8" r="3.5"/><path d="M5 20c.5-3.8 3.2-6 7-6s6.5 2.2 7 6"/>',
    pessoas: '<circle cx="9" cy="8.5" r="3"/><circle cx="17" cy="9.5" r="2.5"/><path d="M3 20c.4-3.4 2.7-5.5 6-5.5s5.6 2.1 6 5.5"/><path d="M15.5 14.6c2.9.1 4.9 1.9 5.5 4.9"/>',
    grupo: '<circle cx="12" cy="7" r="2.6"/><circle cx="5.5" cy="10" r="2.2"/><circle cx="18.5" cy="10" r="2.2"/><path d="M7.5 19c.3-3 2.2-5 4.5-5s4.2 2 4.5 5"/><path d="M2 19c.2-2.4 1.6-4 3.5-4.3M22 19c-.2-2.4-1.6-4-3.5-4.3"/>',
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
    lapis: '<path d="m4 20 1-4L16 5l3 3L8 19z"/><path d="m14 7 3 3"/>',
    copia: '<rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V5.5A1.5 1.5 0 0 0 14.5 4h-9A1.5 1.5 0 0 0 4 5.5v9A1.5 1.5 0 0 0 5.5 16H8"/>',
    ajuste: '<path d="M4 7h10M18 7h2M4 17h4M12 17h8"/><circle cx="16" cy="7" r="2"/><circle cx="10" cy="17" r="2"/>',
    zap: '<path d="M4 20l1.3-3.8A8 8 0 1 1 8 19z"/><path d="M9 9.5c0 3 2.5 5.5 5.5 5.5l1-1.5-2-1-1 1c-1-.5-1.6-1.1-2-2l1-1-1-2z"/>',
    seta: '<path d="M5 12h14M13 6l6 6-6 6"/>',
    volta: '<path d="M19 12H5M11 6l-6 6 6 6"/>',
    lixo: '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
    estrela: '<path d="m12 4 2.4 5 5.4.6-4 3.7 1.1 5.3L12 16l-4.9 2.6 1.1-5.3-4-3.7 5.4-.6z"/>',
    lista: '<path d="M9 6h11M9 12h11M9 18h11"/><path d="m3.5 6 1 1 2-2M3.5 12l1 1 2-2M3.5 18l1 1 2-2"/>',
    mais: '<path d="M12 5v14M5 12h14"/>'
  };
  function icone(k, cls) {
    return '<svg class="wz-ic' + (cls ? " " + cls : "") + '" viewBox="0 0 24 24" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' + (IC[k] || IC.caixa) + "</svg>";
  }

  // ---------------------------------------------------------------- utilidades
  function esc(s) { return String(s == null ? "" : s).replace(/[&<>"']/g, function (c) { return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]; }); }
  function inteiro(v) { return Math.round(v).toLocaleString("pt-BR"); }
  function evento(nome, p) { if (typeof window.gtag === "function") window.gtag("event", nome, p || {}); }
  function b64enc(s) { return btoa(unescape(encodeURIComponent(s))).replace(/\+/g, "-").replace(/\//g, "_").replace(/=+$/, ""); }
  function opcaoDe(q, v) { return q.opcoes.filter(function (o) { return o.v === v; })[0] || null; }
  function rotuloResposta(id, v) {
    if (id === "generosidade") { var c = {}; c[id] = v; v = W.completar(c)[id]; }
    var q = Q.filter(function (x) { return x.id === id; })[0], o = q && opcaoDe(q, v);
    return o ? o.rot : "—";
  }

  // ----------------------------------------------------------------- planos
  function carregar() {
    try {
      var s = JSON.parse(localStorage.getItem(CHAVE) || "null");
      if (s && Array.isArray(s.planos)) {
        estado.planos = s.planos.slice(0, MAX_PLANOS);
        estado.planos.forEach(function (p) { if (p.resp && p.resp.generosidade !== undefined) p.resp.generosidade = W.completar(p.resp).generosidade; });
        estado.atual = s.atual;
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
  function criarPlano(resp, nome) {
    if (estado.planos.length >= MAX_PLANOS) estado.planos.shift();
    var p = { id: "p" + Date.now().toString(36) + Math.random().toString(36).slice(2, 5), nome: nome || proximoNome(), resp: JSON.parse(JSON.stringify(resp || {})) };
    estado.planos.push(p); estado.atual = p.id; gravar();
    return p;
  }
  function completo(p) { return Q.every(function (q) { return p.resp[q.id] !== undefined; }); }

  var cache = {};
  function calc(p, cenario) {
    var k = JSON.stringify(W.completar(p.resp)) + "|" + cenario;
    if (!cache[k]) { var cfg = W.montarPlano(p.resp); cache[k] = { cfg: cfg, r: W.resumo(cfg, cenario) }; }
    return cache[k];
  }

  // ------------------------------------------------------------------- telas
  function ir(tela, extra) {
    estado.tela = tela;
    if (extra) Object.keys(extra).forEach(function (k) { estado[k] = extra[k]; });
    render();
    window.scrollTo(0, 0);
    var h = raiz.querySelector("h1");
    if (h) { h.setAttribute("tabindex", "-1"); try { h.focus({ preventScroll: true }); } catch (e) { h.focus(); } }
  }

  function render() {
    var html = estado.tela === "pergunta" ? telaPergunta()
      : estado.tela === "resultado" ? telaResultado()
      : estado.tela === "comparar" ? telaComparar()
      : telaInicio();
    raiz.innerHTML = '<div class="wz-tela">' + html + "</div>";
    if (estado.tela === "resultado") ligarGraficoCaixa();
  }

  // ......................................................................... inicio
  function telaInicio() {
    var salvos = estado.planos.filter(completo);
    var lista = salvos.length ? (
      '<section class="wz-salvos" aria-labelledby="wz-salvos-t">' +
        '<div class="wz-salvos-topo"><h2 id="wz-salvos-t">Seus planos</h2>' +
        (salvos.length > 1 ? '<button type="button" class="wz-btn" data-acao="comparar">' + icone("comparar") + "Comparar os " + salvos.length + "</button>" : "") +
        "</div><ul>" +
        salvos.map(function (p) {
          var r = calc(p, "base").r;
          return '<li><button type="button" class="wz-salvo" data-acao="abrir" data-id="' + p.id + '">' +
            '<span class="wz-salvo-nome">' + esc(p.nome) + "</span>" +
            '<span class="wz-salvo-info">R$ ' + Math.round(r.por100.bonus) + " pra rede · R$ " + Math.round(r.por100.sobra) +
            " de sobra · " + (r.retorno ? "volta no mês " + r.retorno : "não volta em 12 meses") + "</span>" + icone("seta") + "</button></li>";
        }).join("") + "</ul></section>") : "";
    return (
      '<section class="wz-inicio">' +
        '<span class="wz-selo">Simulador guiado · Plano de bônus</span>' +
        "<h1>Monte o plano de bônus da sua empresa <em>em 10 perguntas</em></h1>" +
        '<p class="wz-lead">Sem termo técnico. No fim você vê quanto a rede pode vender, quanto ela recebe e quanto sobra pra empresa — e cria outras versões pra comparar.</p>' +
        '<ol class="wz-como">' +
          "<li>" + icone("lista") + "<span><strong>Responda</strong> perguntas simples sobre a sua empresa</span></li>" +
          "<li>" + icone("vendas") + "<span><strong>Veja</strong> para onde vai cada R$ 100 vendidos</span></li>" +
          "<li>" + icone("comparar") + "<span><strong>Compare</strong> versões do plano lado a lado</span></li>" +
        "</ol>" +
        '<button type="button" class="wz-btn forte grande" data-acao="comecar">' + (salvos.length ? "Montar um plano novo" : "Começar") + icone("seta") + "</button>" +
        '<p class="wz-nota">Leva uns 2 minutos. O cálculo roda no seu navegador.</p>' +
      "</section>" + lista
    );
  }

  // ...................................................................... pergunta
  function telaPergunta() {
    var p = planoAtual(), i = estado.passo, q = Q[i], v = p.resp[q.id];
    var pct = Math.round(i / Q.length * 100);
    var opcoes = q.opcoes.map(function (o, j) {
      var sel = v === o.v;
      return '<button type="button" role="radio" aria-checked="' + sel + '" class="wz-op' + (sel ? " sel" : "") + '" data-acao="responder" data-i="' + j + '">' +
        '<span class="wz-op-ic">' + icone(o.icone) + "</span>" +
        '<span class="wz-op-txt"><span class="wz-op-rot">' + esc(o.rot) + "</span>" +
        (o.desc ? '<span class="wz-op-desc">' + esc(o.desc) + "</span>" : "") + "</span>" +
        '<span class="wz-op-marca" aria-hidden="true">' + icone("ok") + "</span></button>";
    }).join("");
    var respondidas = Q.filter(function (x) { return p.resp[x.id] !== undefined; });
    var lado = respondidas.length ? (
      '<aside class="wz-lado" aria-label="Respostas até aqui"><h2>Seu plano até aqui</h2><ul>' +
        Q.map(function (x, k) {
          if (p.resp[x.id] === undefined) return "";
          var o = opcaoDe(x, p.resp[x.id]);
          return '<li><button type="button" data-acao="ir-pergunta" data-i="' + k + '"' + (k === i ? ' aria-current="step"' : "") + ">" +
            icone(o ? o.icone : "caixa") + '<span><span class="k">' + esc(CURTO[x.id]) + '</span><span class="v">' + esc(o ? o.rot : "—") + "</span></span></button></li>";
        }).join("") + "</ul></aside>") : "";
    return (
      '<div class="wz-q-grade">' +
        '<section class="wz-q">' +
          '<div class="wz-prog">' +
            '<button type="button" class="wz-link" data-acao="voltar">' + icone("volta") + (i === 0 ? "Início" : "Voltar") + "</button>" +
            '<span class="wz-prog-n">Pergunta ' + (i + 1) + " de " + Q.length + "</span>" +
          "</div>" +
          '<div class="wz-barra" role="progressbar" aria-valuemin="0" aria-valuemax="' + Q.length + '" aria-valuenow="' + i + '"><i style="width:' + pct + '%"></i></div>' +
          '<h1 id="wz-q-t">' + esc(q.titulo) + "</h1>" +
          '<p class="wz-ajuda">' + esc(q.ajuda) + "</p>" +
          '<div class="wz-opcoes' + (q.opcoes.length > 4 ? " muitas" : "") + '" role="radiogroup" aria-labelledby="wz-q-t">' + opcoes + "</div>" +
          (estado.voltarPara === "resultado" && completo(p)
            ? '<button type="button" class="wz-link wz-pular" data-acao="ver-resultado">Voltar ao resultado sem mudar' + icone("seta") + "</button>"
            : (v !== undefined ? '<button type="button" class="wz-link wz-pular" data-acao="proxima">Manter e seguir' + icone("seta") + "</button>" : "")) +
        "</section>" + lado +
      "</div>"
    );
  }

  // ..................................................................... resultado
  // situacao vem de SIMW.resumo (margem + custo fixo + retorno)
  var VEREDITO = {
    paga: { ic: "ok", cor: "ok", t: "O plano se paga", curto: "Se paga" },
    apertado: { ic: "alerta", cor: "alerta", t: "Se paga, mas com margem apertada", curto: "Margem apertada" },
    demora: { ic: "alerta", cor: "alerta", t: "Dá lucro todo mês, mas o investimento demora a voltar", curto: "Volta depois de 12 meses" },
    "custo-fixo": { ic: "alerta", cor: "alerta", t: "As vendas ainda não pagam o custo fixo", curto: "Não paga o custo fixo" },
    quebra: { ic: "erro", cor: "erro", t: "Do jeito que está, cada venda dá prejuízo", curto: "Venda dá prejuízo" }
  };
  // ordem validada (dataviz validate_palette, surface #0a1628): bonus, produto,
  // frete+operacao, impostos, sobra
  var FATIAS = [
    { k: "bonus", rot: "Bônus pra rede", cor: "#d95926" },
    { k: "produto", rot: "Produto", cor: "#3987e5" },
    { k: "freteOperacao", rot: "Frete e operação", cor: "#d55181" },
    { k: "impostos", rot: "Impostos", cor: "#c98500" },
    { k: "sobra", rot: "Sobra pra empresa", cor: "#199e70" }
  ];

  // usuario, 02/12: "faltou botao de criar novo, que dai vem zerado e com o
  // wizard". Fica no topo do resultado e da comparacao, sempre visivel.
  function barraPlanos() {
    var n = estado.planos.filter(completo).length;
    return '<div class="wz-barra-planos">' +
      '<button type="button" class="wz-link" data-acao="inicio">' + icone("lista") + "Meus planos" + (n ? " (" + n + ")" : "") + "</button>" +
      '<button type="button" class="wz-btn forte" data-acao="do-zero">' + icone("mais") + "Novo plano</button>" +
    "</div>";
  }

  function segmentoCenario() {
    return '<div class="wz-seg" role="group" aria-label="Cenário de crescimento">' +
      Object.keys(W.CENARIOS).map(function (c) {
        return '<button type="button" data-acao="cenario" data-c="' + c + '" aria-pressed="' + (estado.cenario === c) + '">' + W.CENARIOS[c] + "</button>";
      }).join("") + "</div>";
  }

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
    return '<div class="wz-card wz-viz"><h2>Para onde vão R$ 100 vendidos</h2>' +
      '<p class="wz-sub">No mês 12, cenário ' + W.CENARIOS[estado.cenario].toLowerCase() + ".</p>" +
      '<div class="wz-barra100" role="img" aria-label="' + esc(FATIAS.map(function (f) { return f.rot + " R$ " + Math.round(r.por100[f.k]); }).join(", ")) + '">' + segs + "</div>" +
      (falta ? '<p class="wz-falta">' + icone("alerta") + "Faltam R$ " + Math.round(falta) + " em cada R$ 100: bônus e custos passam do que entra.</p>" : "") +
      '<ul class="wz-legenda">' + legenda + "</ul></div>";
  }

  function graficoCaixa() {
    return '<div class="wz-card wz-viz"><h2>Caixa da empresa, mês a mês</h2>' +
      '<p class="wz-sub">Começa com o investimento negativo e soma o resultado de cada mês. Acima da linha, o dinheiro voltou.</p>' +
      '<div class="wz-caixa"><div class="wz-caixa-svg"></div><div class="wz-tip" role="status" hidden></div></div>' +
      '<p class="wz-eixo">Meses 1 a 12 · <span class="pos">■</span> caixa positivo <span class="neg">■</span> ainda negativo</p></div>';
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
      var cor = v >= 0 ? "#199e70" : "#5b6b85", rr = Math.min(4, alto, larg / 2), d;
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
      : r.retorno ? "O investimento volta no mês " + r.retorno + "."
      : "No mês 12 já sobram " + W.moeda(r.resultadoMes) + " depois do custo fixo, mas o investimento ainda não voltou.";
    var kpis = [
      { ic: "pessoas", rot: "Revendedores ativos", val: inteiro(r.ativos), sub: "no mês 12" },
      { ic: "vendas", rot: "Vendas por mês", val: W.moeda(r.faturamentoMes), sub: "no mês 12 · " + W.moeda(r.faturamentoAno) + " no ano" },
      { ic: "presente", rot: "Bônus pagos à rede", val: W.moeda(r.bonusMes) + "/mês", sub: "R$ " + bonus + " de cada R$ 100" },
      { ic: "calendario", rot: "Investimento volta", val: r.retorno ? "Mês " + r.retorno : "Depois de 12 meses", sub: "caixa no mês 12: " + W.moeda(r.caixaFinal) }
    ].map(function (k) {
      return '<div class="wz-kpi">' + icone(k.ic) + '<span class="rot">' + k.rot + '</span><span class="val">' + esc(k.val) + '</span><span class="sub">' + esc(k.sub) + "</span></div>";
    }).join("");

    var dicas = W.dicas(p.resp).map(function (d, i) {
      return '<li>' + icone("lampada") + '<div><p>' + esc(d.texto) + "</p>" +
        (d.alt ? '<button type="button" class="wz-link" data-acao="variar" data-i="' + i + '">' + icone("comparar") + "Criar uma versão assim e comparar</button>" : "") +
        "</div></li>";
    }).join("");

    var respostas = Q.map(function (q, i) {
      var o = opcaoDe(q, p.resp[q.id]);
      return '<li><button type="button" data-acao="mudar" data-i="' + i + '">' + icone(o ? o.icone : "caixa") +
        '<span><span class="k">' + esc(CURTO[q.id]) + '</span><span class="v">' + esc(o ? o.rot : "—") + "</span></span>" +
        '<span class="wz-mudar">' + icone("lapis") + "mudar</span></button></li>";
    }).join("");

    var cfg = c.cfg, op = cfg.operacao;
    var completoUrl = "../#p=" + b64enc(JSON.stringify(W.pacoteCompleto(cfg, estado.cenario)));
    var zap = "https://wa.me/5511994566726?text=" + encodeURIComponent(
      "Olá! Montei um plano no simulador guiado do Sistema Venda Direta (" + p.nome + "): R$ " + bonus + " de cada R$ 100 pra rede, sobra de R$ " + sobra +
      ". Quero conversar sobre ele. " + location.origin + "/simulador/" + completoUrl.slice(2));
    var n = estado.planos.filter(completo).length;

    return (
      '<section class="wz-res">' + barraPlanos() +
        '<div class="wz-res-topo">' +
          '<label class="wz-nome"><span class="sr-only">Nome do plano</span>' + icone("lapis") +
            '<input type="text" maxlength="40" value="' + esc(p.nome) + '" data-campo="nome" /></label>' +
          segmentoCenario() +
        "</div>" +
        '<h1 class="wz-veredito cor-' + ver.cor + '">' + icone(ver.ic) + "<span>" + ver.t + "</span></h1>" +
        '<p class="wz-frase">' + frase + " " + retorno + "</p>" +
        '<div class="wz-kpis">' + kpis + "</div>" +
        '<div class="wz-res-grade">' + barra100(r) + graficoCaixa() + "</div>" +
        (dicas ? '<div class="wz-card wz-dicas"><h2>O que mudaria o resultado</h2><ul>' + dicas + "</ul></div>" : "") +
        '<div class="wz-card wz-respostas"><h2>O que você respondeu</h2><ul>' + respostas + "</ul></div>" +
        '<div class="wz-acoes">' +
          '<button type="button" class="wz-btn forte" data-acao="nova-versao">' + icone("copia") + "Criar outra versão</button>" +
          (n > 1 ? '<button type="button" class="wz-btn" data-acao="comparar">' + icone("comparar") + "Comparar os " + n + " planos</button>" : "") +
          '<button type="button" class="wz-btn" data-acao="do-zero">' + icone("mais") + "Novo plano (do zero)</button>" +
          '<a class="wz-btn" href="' + completoUrl + '">' + icone("ajuste") + "Ajuste fino no simulador completo</a>" +
          '<a class="wz-btn zap" href="' + esc(zap) + '" target="_blank" rel="noopener">' + icone("zap") + "Conversar sobre este plano</a>" +
        "</div>" +
        '<p class="wz-aviso">Projeção ilustrativa, não é promessa de renda nem de resultado. Premissas: custo do produto de ' + cfg.cmv +
          "% do preço (" + esc(W.NOME_SEGMENTO[p.resp.segmento] || "produto") + "), impostos de " + op.impostos + "%, " +
          op.conversao + "% dos cadastros viram compra e " + op.perdaMensal + "% da rede para por mês. Todas mudam no ajuste fino.</p>" +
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
        linha("Kit de entrada", "pacote", function () { return null; }, function (r, p) { return esc(rotuloResposta("kit", p.resp.kit)); }) +
        linha("Compra mínima", "carrinho", function () { return null; }, function (r, p) { return esc(rotuloResposta("minimo", p.resp.minimo)); }) +
        linha("Teto de bônus", "balanca", function () { return null; }, function (r, p) { return esc(rotuloResposta("generosidade", p.resp.generosidade)); }) +
        linha("Volta pra rede (de cada R$ 100)", "presente", function () { return null; }, function (r) { return "R$ " + Math.round(r.por100.bonus); }) +
        linha("Sobra pra empresa (de cada R$ 100)", "cofre", function (r) { return Math.round(r.por100.sobra); }, function (r) { return (r.por100.sobra < 0 ? "−" : "") + "R$ " + Math.abs(Math.round(r.por100.sobra)); }, "maior") +
        linha("Revendedores ativos (mês 12)", "pessoas", function (r) { return r.ativos; }, function (r) { return inteiro(r.ativos); }, "maior") +
        linha("Vendas por mês (mês 12)", "vendas", function (r) { return Math.round(r.faturamentoMes); }, function (r) { return W.moeda(r.faturamentoMes); }, "maior") +
        linha("Caixa no mês 12", "carteira", function (r) { return Math.round(r.caixaFinal); }, function (r) { return W.moeda(r.caixaFinal); }, "maior") +
        linha("Investimento volta", "calendario", function (r) { return r.retorno || null; }, function (r) { return r.retorno ? "mês " + r.retorno : "depois de 12 meses"; }, "menor") +
        "</tbody></table></div>" +
        '<div class="wz-comp-mob"><ul class="wz-comp-planos">' + ps.map(function (p) {
          return '<li><span>' + esc(p.nome) + '</span><button type="button" class="wz-mini" data-acao="abrir" data-id="' + p.id + '">abrir</button>' +
            '<button type="button" class="wz-mini" data-acao="remover" data-id="' + p.id + '" aria-label="Remover ' + esc(p.nome) + '">' + icone("lixo") + "</button></li>";
        }).join("") + "</ul>" + blocos.join("") + "</div>"
    ) : '<p class="wz-lead">Nenhum plano completo ainda.</p>';
    return (
      '<section class="wz-comp">' +
        '<div class="wz-prog"><button type="button" class="wz-link" data-acao="voltar-res">' + icone("volta") + "Voltar</button></div>" + barraPlanos() +
        "<h1>Comparar planos</h1>" +
        '<p class="wz-lead">Mesmas perguntas, respostas diferentes. A estrela marca o melhor de cada linha.</p>' +
        '<div class="wz-comp-topo">' + segmentoCenario() + "</div>" + corpo +
      "</section>"
    );
  }

  // ------------------------------------------------------------------- acoes
  raiz.addEventListener("click", function (ev) {
    var b = ev.target.closest("[data-acao]");
    if (!b) return;
    var acao = b.getAttribute("data-acao"), p = planoAtual();
    if (acao === "comecar" || acao === "do-zero") {
      criarPlano({});
      evento("simw_inicio", { origem: acao });
      ir("pergunta", { passo: 0, voltarPara: null });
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
      else ir("inicio");
    } else if (acao === "ir-pergunta" || acao === "mudar") {
      ir("pergunta", { passo: +b.getAttribute("data-i"), voltarPara: acao === "mudar" ? "resultado" : estado.voltarPara });
    } else if (acao === "ver-resultado") {
      ir("resultado");
    } else if (acao === "cenario") {
      estado.cenario = b.getAttribute("data-c");
      evento("simw_cenario", { cenario: estado.cenario });
      var y = window.scrollY; render(); window.scrollTo(0, y);
    } else if (acao === "nova-versao") {
      var copia = criarPlano(p.resp, p.nome + " (versão)");
      evento("simw_versao", { de: "copia" });
      ir("resultado", { atual: copia.id });
      aviso("Versão criada. Toque numa resposta pra mudar e compare depois.");
    } else if (acao === "variar") {
      var d = W.dicas(p.resp)[+b.getAttribute("data-i")];
      if (d && d.alt) {
        var resp = Object.assign({}, p.resp, d.alt);
        var nome = p.nome + (d.tipo === "bonus" ? " · bônus menor" : d.tipo === "caixa" ? " · mais gente" : " · versão");
        criarPlano(resp, nome);
        evento("simw_versao", { de: "dica-" + d.tipo });
        ir("comparar");
      }
    } else if (acao === "comparar") {
      evento("simw_comparar", { planos: estado.planos.filter(completo).length });
      ir("comparar");
    } else if (acao === "inicio") {
      ir("inicio");
    } else if (acao === "voltar-res") {
      ir(p && completo(p) ? "resultado" : "inicio");
    } else if (acao === "abrir") {
      estado.atual = b.getAttribute("data-id"); gravar();
      ir("resultado");
    } else if (acao === "remover") {
      var id = b.getAttribute("data-id");
      estado.planos = estado.planos.filter(function (x) { return x.id !== id; });
      if (estado.atual === id) estado.atual = (estado.planos[estado.planos.length - 1] || {}).id || null;
      gravar();
      ir(estado.planos.filter(completo).length ? "comparar" : "inicio");
    }
  });

  raiz.addEventListener("input", function (ev) {
    if (ev.target.getAttribute("data-campo") === "nome") {
      var p = planoAtual();
      if (p) { p.nome = ev.target.value.trim() || p.nome; gravar(); }
    }
  });

  function avancar() {
    var p = planoAtual();
    if (estado.voltarPara === "resultado" && completo(p)) { ir("resultado"); return; }
    if (estado.passo < Q.length - 1) { ir("pergunta", { passo: estado.passo + 1 }); return; }
    evento("simw_resultado", { modelo: String(p.resp.modelo) });
    ir("resultado", { voltarPara: null });
  }

  function aviso(txt) {
    var t = document.createElement("div");
    t.className = "wz-toast"; t.setAttribute("role", "status"); t.textContent = txt;
    document.body.appendChild(t);
    setTimeout(function () { t.remove(); }, 3500);
  }

  carregar();
  var p0 = planoAtual();
  if (p0 && completo(p0) && /[?&]abrir=resultado/.test(location.search)) estado.tela = "resultado";
  render();
})();
