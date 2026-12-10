/*
 * Simulador do Plano SVD — tela. Le e escreve a configuracao; quem calcula e o
 * window.SIM (simulador-plano.js). Sistema Venda Direta · 2026-11-26
 *
 * 27/11/2026 — aba "Seu plano". Ate aqui a pessoa so mexia no Plano SVD por
 * dentro do detalhe de cada bonus: a tela parecia uma simulacao pronta, sem
 * jeito de montar o plano dela. Agora o plano se monta por blocos (adesao,
 * ativacao, inicio, unilevel, binario, titulos, carreira, lideranca,
 * conquistas, pool, link, lideranca digital, assinatura): cada bloco liga e
 * desliga, e niveis, geracoes, titulos e kits entram e saem. A partida e um
 * modelo (Plano SVD, unilevel ou do zero; binario saiu em 02/12/2026). A aba "Sua rede" junta os
 * numeros da operacao com a previa da arvore.
 */
(function () {
  "use strict";
  var SIM = window.SIM;
  if (!SIM) return;

  // ------------------------------------------------------------ utilidades
  function $(s, el) { return (el || document).querySelector(s); }
  function $$(s, el) { return Array.prototype.slice.call((el || document).querySelectorAll(s)); }
  var fBRL = new Intl.NumberFormat("pt-BR", { style: "currency", currency: "BRL", maximumFractionDigits: 0 });
  var fBRL2 = new Intl.NumberFormat("pt-BR", { style: "currency", currency: "BRL", minimumFractionDigits: 2, maximumFractionDigits: 2 });
  var fInt = new Intl.NumberFormat("pt-BR", { maximumFractionDigits: 0 });
  var fDec = new Intl.NumberFormat("pt-BR", { maximumFractionDigits: 1 });
  function brl(v) { return fBRL.format(Math.round(v || 0)); }
  function brl2(v) { return fBRL2.format(v || 0); }
  function int(v) { return fInt.format(Math.round(v || 0)); }
  function pct(v) { return fDec.format(v || 0) + "%"; }
  function compacto(v) {
    var a = Math.abs(v), s = v < 0 ? "−" : "";
    if (a >= 1e6) return s + "R$ " + fDec.format(a / 1e6) + " mi";
    if (a >= 1e4) return s + "R$ " + fInt.format(a / 1e3) + " mil";
    return s + fBRL.format(Math.round(a));
  }
  function esc(t) { return String(t == null ? "" : t).replace(/[&<>"']/g, function (c) { return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]; }); }
  function evento(nome, dados) { try { if (window.gtag) window.gtag("event", nome, dados || {}); } catch (e) {} }
  function clone(o) { return JSON.parse(JSON.stringify(o)); }
  function soma(a) { return a.reduce(function (s, v) { return s + (+v || 0); }, 0); }
  function texto(v, c) { return typeof v === "function" ? v(c) : v; }

  var CHAVE = "svd-simulador";
  var LIM = SIM.LIMITES;
  var CENARIOS = [["conservador", "Conservador"], ["base", "Base"], ["expansao", "Expansão"]];
  var ORDEM = ["inicio", "rede", "binario", "carreira", "lideranca", "conquistas", "pool", "link", "liderancaDigital"];
  // O grafico empilha por familia, nao por bonus: com bonus ligando e desligando,
  // oito cores vizinhas nao se distinguem (validador: laranja x ambar, rosa x
  // vermelho). Estas quatro passam em todos os pares, no escuro e na impressao;
  // o valor de cada bonus fica na dica, na tabela e na aba de detalhe.
  var FAMILIAS = [
    { k: "entrada", nome: "Entrada", cor: "var(--f1)", bonus: ["inicio"] },
    { k: "rede", nome: "Rede", cor: "var(--f2)", bonus: ["rede", "binario"] },
    { k: "carreira", nome: "Carreira e liderança", cor: "var(--f3)", bonus: ["carreira", "lideranca", "conquistas", "pool"] },
    { k: "link", nome: "Vendas pelo link", cor: "var(--f4)", bonus: ["link", "liderancaDigital"] }
  ];
  var COR = {};
  FAMILIAS.forEach(function (f) { f.bonus.forEach(function (k) { COR[k] = f.cor; }); });
  var COR_CENARIO = { conservador: "var(--s2)", base: "var(--s1)", expansao: "var(--s3)" };
  var NOME_CENARIO = { conservador: "Conservador", base: "Base", expansao: "Expansão" };

  var estado = { cfg: null, cenario: "base", mes: 12, aba: "plano", res: {}, usou: false, origem: "padrao", abertos: {} };
  function nome(k) { return SIM.nomeBonus(estado.cfg, k); }
  function marcarUso() { estado.sujo = true; if (!estado.usou) { estado.usou = true; evento("simulador_plano_uso"); } }
  // "?" de ajuda ao lado do rotulo (js/simulador-ajuda.js; sem ele, nada aparece)
  function ajudaQ(chave, rot) { return window.SIMAJUDA && window.SIMAJUDA.botao ? window.SIMAJUDA.botao(chave, rot) : ""; }

  // ------------------------------------------------------ carregar / salvar
  function b64enc(s) { return btoa(unescape(encodeURIComponent(s))).replace(/\+/g, "-").replace(/\//g, "_").replace(/=+$/, ""); }
  function b64dec(s) { s = s.replace(/-/g, "+").replace(/_/g, "/"); while (s.length % 4) s += "="; return decodeURIComponent(escape(atob(s))); }
  function pacote() {
    return { v: estado.cfg.versao, c: estado.cenario, d: SIM.diferenca(SIM.planoPadrao(estado.cfg.versao), estado.cfg) || {} };
  }
  function abrirPacote(p) {
    var cfg = SIM.aplicar(SIM.planoPadrao(p.v), p.d || {});
    cfg.versao = SIM.PLANOS[p.v] ? p.v : SIM.VERSAO_ATUAL;
    estado.cenario = SIM.PLANOS[p.v] && ["conservador", "base", "expansao"].indexOf(p.c) >= 0 ? p.c : "base";
    return cfg;
  }
  // ------------------------------------------ link legivel (IA, 02/12/2026)
  // Usuario: "faca ele IA friendly". Cada parametro e um caminho da config:
  // ?modo=avancado&base=svd|unilevel|zero&empresa=X&bonus.rede.niveis=8,5,3,2,2
  // &economia.valorPB=1&titulos.quantidade=4&titulos.0.meta=2000&cenario=base.
  // Lista = virgula; decimal = ponto; sim/nao pra ligar. Caminho que nao existe e
  // ignorado (e avisado). Documentado em /simulador/ia/ (scripts/svd-doc-ia.js).
  var LISTAS_OBJ = { titulos: "titulos", "adesao.opcoes": "kits" };
  function caminhoSeguro(o, path) {
    var ks = path.split(".");
    for (var i = 0; i < ks.length; i++) {
      if (o == null || typeof o !== "object" || !Object.prototype.hasOwnProperty.call(o, ks[i])) return false;
      o = o[ks[i]];
    }
    return true;
  }
  function converter(atualV, v, path) {
    v = String(v).trim();
    if (Array.isArray(atualV)) {
      var l = v.split(/[;,\s]+/).filter(Boolean).map(parseFloat).filter(isFinite);
      return l.length ? l.slice(0, limiteDe(path)) : undefined;
    }
    if (typeof atualV === "boolean") return /^(1|true|sim|s|on|ligado|yes)$/i.test(v) ? true : /^(0|false|nao|não|n|off|desligado|no)$/i.test(v) ? false : undefined;
    if (typeof atualV === "number") { var n = parseFloat(v.replace(",", ".")); return isFinite(n) ? n : undefined; }
    if (typeof atualV === "string") return v.slice(0, 80);
    return undefined;
  }
  function ajustarQtd(cfg, path, n) {
    var arr = obterEm(cfg, path), lim = LIM[LISTAS_OBJ[path]];
    n = Math.max(1, Math.min(lim, Math.round(n) || arr.length));
    while (arr.length > n) arr.pop();
    while (arr.length < n) arr.push(JSON.parse(JSON.stringify(arr[arr.length - 1])));
  }
  function deParametrosAvancado(q) {
    var chaves = [];
    q.forEach(function (v, k) { if (chaves.indexOf(k) < 0) chaves.push(k); });
    if (!chaves.some(function (k) { return k === "base" || k === "empresa" || k === "nomePlano" || k === "cmv" || k.indexOf(".") > 0; })) return null;
    var base = (q.get("base") || "").toLowerCase();
    base = base === "simples" ? "unilevel" : SIM.MODELOS[base] ? base : "svd";
    var cfg = SIM.aplicarModelo(SIM.planoPadrao(), base), ignorados = [];
    chaves.forEach(function (k) {
      if (k === "modo" || k === "base" || k === "cenario" || /^(utm_|gclid|fbclid|gbraid|wbraid)/.test(k)) return;
      var v = q.get(k), mq = k.match(/^(titulos|adesao\.opcoes)\.quantidade$/);
      if (mq) { ajustarQtd(cfg, mq[1], parseFloat(v)); return; }
      var mi = k.match(/^(titulos|adesao\.opcoes)\.(\d+)\./);
      if (mi && +mi[2] < LIM[LISTAS_OBJ[mi[1]]] && +mi[2] >= obterEm(cfg, mi[1]).length) ajustarQtd(cfg, mi[1], +mi[2] + 1);
      var mp = k.match(/^adesao\.(opcoes\.(\d+)|promo)\.preco$/);
      if (mp && (!mp[2] || +mp[2] < obterEm(cfg, "adesao.opcoes").length)) {
        var pv = parseFloat(String(v).replace(",", "."));
        if (isFinite(pv) && pv >= 0) definirEm(cfg, k, pv); else ignorados.push(k);
        return;
      }
      if (/(^|\.)(versao|modelo|__proto__|constructor|prototype)(\.|$)/.test(k) || /^bonus\.binario\./.test(k) || !caminhoSeguro(cfg, k)) { ignorados.push(k); return; }
      var atualV = obterEm(cfg, k);
      if (atualV !== null && typeof atualV === "object" && !Array.isArray(atualV)) { ignorados.push(k); return; }
      var novo = converter(atualV, v, k);
      if (novo === undefined) { ignorados.push(k); return; }
      definirEm(cfg, k, novo);
    });
    if (cfg.empresa && !q.get("nomePlano")) cfg.nomePlano = "Plano " + cfg.empresa;
    var cen = { cauteloso: "conservador", conservador: "conservador", provavel: "base", "provável": "base", base: "base", otimista: "expansao", expansao: "expansao", "expansão": "expansao" }[(q.get("cenario") || "").toLowerCase()];
    return { cfg: cfg, ignorados: ignorados, cenario: cen };
  }
  // o inverso: so o que difere do modelo de partida, pra IA ler e mexer
  function linkLegivel() {
    var c = estado.cfg, base = SIM.MODELOS[c.modelo] ? c.modelo : "svd", ref = SIM.aplicarModelo(SIM.planoPadrao(), base);
    var q = ["modo=avancado", "base=" + base];
    function andar(o, r, p) {
      if (Array.isArray(o) && (!o.length || typeof o[0] !== "object")) { if (JSON.stringify(o) !== JSON.stringify(r)) q.push(p + "=" + o.join(",")); return; }
      if (Array.isArray(o)) {
        if (!Array.isArray(r) || r.length !== o.length) q.push(p + ".quantidade=" + o.length);
        o.forEach(function (x, i) { andar(x, Array.isArray(r) ? r[i] : undefined, p + "." + i); });
        return;
      }
      if (o && typeof o === "object") {
        Object.keys(o).forEach(function (k) {
          if (!p && (k === "versao" || k === "modelo" || k === "nomes")) return;
          if (p === "bonus" && k === "binario") return;
          andar(o[k], r && typeof r === "object" ? r[k] : undefined, p ? p + "." + k : k);
        });
        return;
      }
      if (o !== r) q.push(p + "=" + encodeURIComponent(o));
    }
    andar(c, ref, "");
    if (estado.cenario !== "base") q.push("cenario=" + estado.cenario);
    return location.origin + "/simulador/?" + q.join("&");
  }
  function abrirIA() {
    if (!window.SIMIA) return;
    var r = estado.res[estado.cenario], u = r && r.meses[11], ref = SIM.planoPadrao();
    var mexeu = SIM.planoMudou(estado.cfg) || SIM.diferenca(ref, estado.cfg) !== undefined;
    var resumo = u ? "no mês 12 (cenário " + NOME_CENARIO[estado.cenario].toLowerCase() + "), " + int(u.ativos) + " consultores ativos, faturamento de " + brl(u.faturamento) +
      " no mês e bônus de " + pct(u.faturamento > 0 ? u.bonusTotal / u.faturamento * 100 : 0) + " do faturamento; caixa em 12 meses: " + brl(r.meses[11].caixa) + "." : "";
    window.SIMIA.abrir({ modo: "avancado", link: mexeu ? linkLegivel() : "", resumo: mexeu ? resumo : "" });
  }

  function carregar() {
    var cfg = null;
    var ia = deParametrosAvancado(new URLSearchParams(location.search));
    if (ia) { cfg = ia.cfg; estado.origem = "link"; estado.origemTipo = "ia"; estado.iaIgnorados = ia.ignorados; if (ia.cenario) estado.cenario = ia.cenario; }
    var m = location.hash.match(/[#&]p=([A-Za-z0-9_-]+)/);
    if (!cfg && m) { try { cfg = abrirPacote(JSON.parse(b64dec(m[1]))); estado.origem = "link"; estado.origemTipo = "p"; } catch (e) { cfg = null; } }
    // link curto do simulador guiado (#w=, 02/12/2026): so as respostas; o
    // SIMW (js/simulador-wizard.js) remonta o plano igual ao guiado
    var w = location.hash.match(/[#&]w=([^&]+)/);
    if (!cfg && w && window.SIMW) {
      try {
        var resp = window.SIMW.decodificar(w[1]);
        if (resp) {
          cfg = window.SIMW.montarPlano(resp); estado.origem = "link"; estado.origemTipo = "w";
          var k = location.hash.match(/[#&]k=(conservador|base|expansao)/);
          if (k) estado.cenario = k[1];
        }
      } catch (e) { cfg = null; }
    }
    if (!cfg) {
      try {
        var s = JSON.parse(localStorage.getItem(CHAVE) || "null");
        // rascunho automatico (02/12/2026): F5 volta com o que estava na tela
        if (s && s.v) { cfg = abrirPacote(s); estado.origem = s.d && Object.keys(s.d).length ? "salvo" : "padrao"; estado.salvoId = s.salvoId || null; }
      } catch (e) { cfg = null; }
    }
    estado.cfg = SIM.normalizar(cfg || SIM.planoPadrao());
  }
  function salvarRascunho() {
    try { var p = pacote(); p.salvoId = estado.salvoId || null; localStorage.setItem(CHAVE, JSON.stringify(p)); } catch (e) {}
  }

  // ------------------------------------------- meus planos: carregar e salvar
  // Usuario, 02/12: "no avancado ele pode tb carregar um que ja tinha feito, pra
  // refinar o plano". Lista os planos completos do guiado (svd-sim-planos, que o
  // SIMW remonta igual ao "ajuste fino") e os salvos aqui (svd-sim-avancados).
  var CHAVE_GUIADO = "svd-sim-planos", CHAVE_SALVOS = "svd-sim-avancados", MAX_SALVOS = 10;
  function lerJson(k) { try { return JSON.parse(localStorage.getItem(k) || "null"); } catch (e) { return null; } }
  function planosGuiados() {
    var s = lerJson(CHAVE_GUIADO), W = window.SIMW;
    if (!s || !Array.isArray(s.planos) || !W) return [];
    return s.planos.filter(function (p) {
      // margem virou pergunta do guiado em 10/12/2026: plano antigo usa a media do tipo de produto
      if (p && p.resp && p.resp.margem === undefined && p.resp.segmento !== undefined) p.resp.margem = W.completar(p.resp).margem;
      return p && p.resp && W.PERGUNTAS.every(function (q) { return p.resp[q.id] !== undefined; });
    });
  }
  function salvos() { var s = lerJson(CHAVE_SALVOS); return s && Array.isArray(s.planos) ? s.planos.filter(function (x) { return x && x.id && x.pacote; }) : []; }
  function gravarSalvos(l) { try { localStorage.setItem(CHAVE_SALVOS, JSON.stringify({ planos: l.slice(0, MAX_SALVOS) })); return true; } catch (e) { return false; } }
  function resumoGuiado(p) {
    var W = window.SIMW, r = W.completar(p.resp);
    return [r.margem + "% de margem", r.modelo === "svd" ? "bônus completo" : "bônus simples", "bônus de até " + fDec.format(r.generosidade) + "% de cada pedido" + (r.divisao ? " em " + r.divisao.niveis.length + (r.divisao.niveis.length === 1 ? " nível" : " níveis") : "")].filter(Boolean).join(" · ");
  }
  function quando(iso) {
    try { return new Date(iso).toLocaleString("pt-BR", { day: "2-digit", month: "2-digit", hour: "2-digit", minute: "2-digit" }); } catch (e) { return ""; }
  }
  function contarPlanos() {
    var g = planosGuiados().length, s = salvos().length, n = g + s, b = $("#btn-carregar-n"), d = $("#sim-carregar-dica");
    if (b) { b.hidden = !n; b.textContent = n; }
    var ba = $("#btn-acoes-n"); if (ba) { ba.hidden = !n; ba.textContent = n; }
    if (d) {
      d.hidden = !n;
      d.innerHTML = !n ? "" : (g ? "Já fez um plano no modo guiado? " : "Você tem " + s + (s === 1 ? " plano salvo. " : " planos salvos. ")) +
        '<button type="button" class="sim-link" data-carregar>' + (g ? "Carregar e refinar aqui" : "Carregar") + " (" + n + ")</button>";
    }
  }
  function dialogoPlanos() {
    var d = $("#sim-planos");
    if (d) return d;
    d = document.createElement("div");
    d.id = "sim-planos"; d.className = "sim sim-dlg nao-imprime"; d.hidden = true;
    d.setAttribute("role", "dialog"); d.setAttribute("aria-modal", "true"); d.setAttribute("aria-labelledby", "sim-planos-t");
    d.innerHTML = '<div class="caixa"><button type="button" class="x" data-dlg-fechar aria-label="Fechar">&times;</button>' +
      '<p class="selo">Meus planos</p><h2 id="sim-planos-t">Carregar um plano</h2>' +
      '<p class="sub">Abra um plano que você já fez pra refinar aqui. O plano da tela é trocado pelo escolhido.</p>' +
      '<div id="sim-planos-lista"></div>' +
      '<div class="sim-passo-nav"><span></span><button type="button" class="sim-btn" data-nova>+ Começar uma simulação nova</button></div></div>';
    document.body.appendChild(d);
    d.addEventListener("click", function (ev) {
      if (ev.target === d || (ev.target.closest && ev.target.closest("[data-dlg-fechar]"))) { fecharPlanos(); return; }
      var b = ev.target.closest ? ev.target.closest("button") : null;
      if (!b) return;
      if (b.dataset.abrirGuiado) abrirGuiado(b.dataset.abrirGuiado);
      else if (b.dataset.abrirSalvo) abrirSalvo(b.dataset.abrirSalvo);
      else if (b.dataset.apagarSalvo) apagarSalvo(b.dataset.apagarSalvo);
    });
    d.addEventListener("keydown", function (ev) { if (ev.key === "Escape") fecharPlanos(); });
    return d;
  }
  var focoAntes = null;
  function abrirPlanos() {
    var d = dialogoPlanos(), g = planosGuiados(), s = salvos(), h = "";
    function item(nomeP, sub, attr, extra) {
      return '<li><div class="info"><strong>' + esc(nomeP) + "</strong><span>" + esc(sub) + '</span></div><div class="acoes">' + extra +
        '<button type="button" class="sim-btn forte" ' + attr + ">Abrir</button></div></li>";
    }
    if (g.length) h += '<p class="sim-grupo-tit">Feitos no modo guiado</p><ul class="lista">' + g.map(function (p) {
      return item(p.nome || "Plano sem nome", resumoGuiado(p), 'data-abrir-guiado="' + esc(p.id) + '"', "");
    }).join("") + "</ul>";
    if (s.length) h += '<p class="sim-grupo-tit">Salvos aqui no avançado</p><ul class="lista">' + s.map(function (p) {
      return item(p.nome, "salvo em " + quando(p.quando) + (p.id === estado.salvoId ? " · aberto agora" : ""), 'data-abrir-salvo="' + esc(p.id) + '"',
        '<button type="button" class="sim-mini" data-apagar-salvo="' + esc(p.id) + '" aria-label="Apagar ' + esc(p.nome) + '">Apagar</button>');
    }).join("") + "</ul>";
    if (!h) h = '<p class="vazio">Nenhum plano salvo ainda. <a href="guiado/">Faça um no modo guiado</a> (10 perguntas) ou monte aqui e toque em <strong>Salvar</strong>.</p>';
    $("#sim-planos-lista").innerHTML = h;
    focoAntes = document.activeElement;
    d.hidden = false; document.documentElement.classList.add("sim-dlg-aberto");
    var f = d.querySelector("[data-abrir-guiado], [data-abrir-salvo], a, .x");
    if (f) f.focus();
    evento("simulador_carregar_aberto", { guiados: g.length, salvos: s.length });
  }
  function fecharPlanos() {
    var d = $("#sim-planos");
    if (!d || d.hidden) return;
    d.hidden = true; document.documentElement.classList.remove("sim-dlg-aberto");
    if (focoAntes && focoAntes.focus) try { focoAntes.focus(); } catch (e) {}
  }
  // ------------------------------------------------------- nova simulacao
  function dialogoNova() {
    var d = $("#sim-nova");
    if (d) return d;
    d = document.createElement("div");
    d.id = "sim-nova"; d.className = "sim sim-dlg nao-imprime"; d.hidden = true;
    d.setAttribute("role", "dialog"); d.setAttribute("aria-modal", "true"); d.setAttribute("aria-labelledby", "sim-nova-t");
    var op = function (k, tit, txt) {
      return '<button type="button" class="sim-nova-op" data-nova-modelo="' + k + '"><strong>' + tit + "</strong><span>" + txt + "</span></button>";
    };
    d.innerHTML = '<div class="caixa"><button type="button" class="x" data-nova-fechar aria-label="Fechar">&times;</button>' +
      '<p class="selo">Nova simulação</p><h2 id="sim-nova-t">Começar uma simulação nova</h2>' +
      '<p class="sub">A simulação da tela fica guardada no <strong>Carregar</strong> se você salvar antes. Por onde quer começar?</p>' +
      '<div class="sim-nova-ops">' +
        op("svd", "Do Plano SVD", "O plano completo, já preenchido e funcionando. Você ajusta o que quiser.") +
        op("unilevel", "Unilevel simples", "Indicação, unilevel de 6 níveis, carreira com 4 títulos e comissão no link.") +
        op("zero", "Do zero", "Tudo desligado. Você liga bônus por bônus.") +
        '<a class="sim-nova-op guiado" href="guiado/" data-nova-guiado><strong>Responder 10 perguntas</strong><span>O modo guiado monta o plano pra você; depois dá pra trazer pra cá no Carregar.</span></a>' +
      "</div>" +
      '<div class="sim-passo-nav"><button type="button" class="sim-btn" data-salvar>Salvar a atual antes</button><button type="button" class="sim-btn" data-nova-fechar>Cancelar</button></div></div>';
    document.body.appendChild(d);
    d.addEventListener("click", function (ev) {
      if (ev.target === d || (ev.target.closest && ev.target.closest("[data-nova-fechar]"))) { fecharNova(); return; }
      var b = ev.target.closest ? ev.target.closest("[data-nova-modelo]") : null;
      if (b) novaSimulacao(b.getAttribute("data-nova-modelo"));
      else if (ev.target.closest && ev.target.closest("[data-nova-guiado]")) evento("simulador_nova", { de: "guiado" });
    });
    d.addEventListener("keydown", function (ev) { if (ev.key === "Escape") fecharNova(); });
    return d;
  }
  var focoNova = null;
  function abrirNova() {
    fecharPlanos();
    var d = dialogoNova();
    focoNova = document.activeElement;
    d.hidden = false; document.documentElement.classList.add("sim-dlg-aberto");
    var f = d.querySelector("[data-nova-modelo]"); if (f) f.focus();
  }
  function fecharNova() {
    var d = $("#sim-nova");
    if (!d || d.hidden) return;
    d.hidden = true; document.documentElement.classList.remove("sim-dlg-aberto");
    if (focoNova && focoNova.focus) try { focoNova.focus(); } catch (e) {}
  }
  function novaSimulacao(modelo) {
    if (!podeTrocar()) return;
    var empresa = estado.cfg.empresa || "";
    var cfg = SIM.aplicarModelo(SIM.planoPadrao(), modelo);
    cfg.empresa = empresa;  // mesma empresa, plano novo: nao precisa digitar de novo
    if (empresa && modelo !== "svd") cfg.nomePlano = "Plano " + empresa;
    estado.cenario = "base";
    fecharNova();
    trocarPara(cfg, null, "Nova simulação: " + (SIM.MODELOS[modelo] || SIM.MODELOS.svd).nome + ". Ajuste as regras à vontade.", "nova-" + modelo);
    evento("simulador_nova", { de: modelo });
  }

  function podeTrocar() {
    return !estado.sujo || window.confirm("Trocar o plano da tela pelo escolhido? As mudanças que você não salvou se perdem.");
  }
  function trocarPara(cfg, salvoId, msg, de) {
    estado.cfg = SIM.normalizar(cfg); estado.salvoId = salvoId; estado.abertos = {}; estado.sujo = false;
    fecharPlanos(); montarTudo(); salvarRascunho(); contarPlanos(); irPara("plano");
    aviso(msg); evento("simulador_carregar", { de: de });
  }
  function abrirGuiado(id) {
    var p = planosGuiados().filter(function (x) { return String(x.id) === id; })[0];
    if (!p || !podeTrocar()) return;
    estado.cenario = "base";
    trocarPara(window.SIMW.montarPlano(p.resp), null, "“" + (p.nome || "Plano") + "” carregado do modo guiado. Agora refine as regras.", "guiado");
  }
  function abrirSalvo(id) {
    var p = salvos().filter(function (x) { return x.id === id; })[0];
    if (!p || !podeTrocar()) return;
    var cfg;
    try { cfg = abrirPacote(p.pacote); } catch (e) { aviso("Não deu pra abrir esse plano."); return; }
    trocarPara(cfg, p.id, "“" + p.nome + "” carregado.", "avancado");
  }
  function apagarSalvo(id) {
    var l = salvos(), p = l.filter(function (x) { return x.id === id; })[0];
    if (!p || !window.confirm("Apagar “" + p.nome + "” dos seus planos?")) return;
    gravarSalvos(l.filter(function (x) { return x.id !== id; }));
    if (estado.salvoId === id) { estado.salvoId = null; salvarRascunho(); }
    contarPlanos(); abrirPlanos();
  }
  function salvarPlano() {
    var c = estado.cfg, l = salvos();
    var nomeP = (c.nomePlano || "").trim() || (c.empresa || "").trim() || "Meu plano";
    var it = { id: estado.salvoId || "a" + Date.now().toString(36), nome: nomeP, quando: new Date().toISOString(), pacote: pacote() };
    l = l.filter(function (x) { return x.id !== it.id; });
    l.unshift(it);
    if (!gravarSalvos(l)) { aviso("Não deu para salvar neste navegador. Use o link."); return; }
    estado.salvoId = it.id; estado.sujo = false; salvarRascunho(); contarPlanos();
    aviso("Salvo em Meus planos: " + nomeP + ". Abra de novo pelo Carregar.");
    evento("simulador_salvar");
  }

  function linkCompartilhavel() { return location.origin + location.pathname + "#p=" + b64enc(JSON.stringify(pacote())); }
  function aviso(txt) {
    var t = document.createElement("div");
    t.className = "sim-toast nao-imprime"; t.setAttribute("role", "status"); t.textContent = txt;
    document.body.appendChild(t);
    setTimeout(function () { t.remove(); }, 2600);
  }

  // ------------------------------------------------------- caminho na cfg
  function obterEm(o, path) { return path.split(".").reduce(function (x, k) { return x == null ? x : x[k]; }, o); }
  function definirEm(o, path, v) {
    var ks = path.split(".");
    for (var i = 0; i < ks.length - 1; i++) o = o[ks[i]];
    o[ks[ks.length - 1]] = v;
  }
  function obter(path) { return obterEm(estado.cfg, path); }
  function definir(path, v) { definirEm(estado.cfg, path, v); }
  // moeda: casas = centavos (2) ou so inteiro (0, custo fixo e investimento)
  function fmtMoeda(v, casas) { return new Intl.NumberFormat("pt-BR", { minimumFractionDigits: casas, maximumFractionDigits: casas }).format(+v || 0); }
  function lerMoeda(txt, casas) {
    var dig = String(txt).replace(/\D/g, "").slice(-12);
    return (parseInt(dig || "0", 10) || 0) / Math.pow(10, casas);
  }
  // numero com virgula (04/12/2026). Usuario: "% [...] com mascara com virgula pro cara
  // digitar o valor quebrado [...] campo text pra nao ter o pra cima e pra baixo do input
  // number". % e pontos: mascara livre ("12,5"; ponto vira virgula); fora do foco, milhar
  // separado ("900.000"). O valor guardado continua numero (a conta e o link nao mudam).
  function fmtNum(v, casas, agrupar) {
    return new Intl.NumberFormat("pt-BR", { maximumFractionDigits: casas, useGrouping: !!agrupar }).format(+v || 0);
  }
  function lerNum(txt) { var v = parseFloat(String(txt).replace(/\./g, "").replace(",", ".")); return isFinite(v) ? v : NaN; }
  function mascaraNum(el) {
    var casas = +el.dataset.num, s = String(el.value).replace(/\./g, ",").replace(/[^\d,]/g, ""), i = s.indexOf(",");
    if (i >= 0) s = casas ? s.slice(0, i + 1) + s.slice(i + 1).replace(/,/g, "").slice(0, casas) : s.slice(0, i);
    if (s !== el.value) { el.value = s; try { el.setSelectionRange(s.length, s.length); } catch (e) {} }
  }
  function inNum(path, v, casas, extra) {
    return '<input class="sim-in" type="text" inputmode="' + (casas ? "decimal" : "numeric") + '" autocomplete="off"' +
      (path ? ' data-path="' + path + '"' : "") + ' data-num="' + casas + '" value="' + (v == null || v === "" ? "" : fmtNum(v, casas, true)) + '"' + (extra || "") + ">";
  }
  function comSufixo(input, suf) { return '<span class="sim-sufixo">' + input + '<i aria-hidden="true">' + esc(suf) + "</i></span>"; }
  function fmtPts(v) { return new Intl.NumberFormat("pt-BR", { maximumFractionDigits: 1 }).format(+v || 0); }
  function textoEqPts(v) { return "= " + brl2((+v || 0) * estado.cfg.economia.reaisPorPB) + " em compras"; }
  function textoEqReais(v) { return "≈ " + fmtPts(v) + " pontos"; }
  // mudou o preco do ponto ou o valor: atualiza os "= R$" e "≈ pontos" sem remontar
  function renderEquivalencias() {
    var rp = estado.cfg.economia.reaisPorPB;
    $$("[data-eq-pts]").forEach(function (s) { s.textContent = textoEqPts(obter(s.dataset.eqPts)); });
    $$("[data-eq-reais]").forEach(function (s) { s.textContent = textoEqReais(obter(s.dataset.eqReais)); });
    $$("input[data-pts]").forEach(function (el) { if (el !== document.activeElement) el.value = fmtMoeda((+obter(el.dataset.path) || 0) * rp, 2); });
  }
  function campo(path, rotulo, opc) {
    opc = opc || {};
    var v = obter(path);
    if (!opc.tipo && opc.un && /^R\$/.test(opc.un)) {
      var casas = opc.casas != null ? opc.casas : 2, resto = opc.un.replace(/^R\$,?\s*/, "");
      return '<label class="sim-campo"><span>' + esc(rotulo) + ajudaQ(path, rotulo) + (resto ? "<small>" + esc(resto) + "</small>" : "") + "</span>" +
        '<span class="sim-moeda"><i aria-hidden="true">R$</i><input class="sim-in" type="text" inputmode="numeric" autocomplete="off" data-path="' + path + '" data-moeda="' + casas + '" value="' + fmtMoeda(opc.valor != null ? opc.valor : v, casas) + '"' +
        (opc.kitPreco ? " data-kit-preco" : "") +
        (opc.estrutural ? ' data-estrutural="' + opc.estrutural + '"' : "") + "></span>" +
        (opc.ajuda ? '<small class="ajuda">' + esc(opc.ajuda) + "</small>" : "") + "</label>";
    }
    var ajuda = opc.ajuda ? '<small class="ajuda">' + esc(opc.ajuda) + "</small>" : "";
    var un = opc.un ? "<small>" + esc(opc.un) + "</small>" : "";
    var est = opc.estrutural ? ' data-estrutural="' + opc.estrutural + '"' : "";
    // compra em reais (02/12/2026): a pessoa digita R$, o simulador guarda em pontos
    if (!opc.tipo && opc.emReais) {
      return '<label class="sim-campo"><span>' + esc(rotulo) + ajudaQ(path, rotulo) + "</span>" +
        '<span class="sim-moeda"><i aria-hidden="true">R$</i><input class="sim-in" type="text" inputmode="numeric" autocomplete="off" data-path="' + path + '" data-moeda="2" data-pts="1" value="' +
        fmtMoeda((+v || 0) * estado.cfg.economia.reaisPorPB, 2) + '"' + est + "></span>" +
        '<small class="sim-eq" data-eq-reais="' + path + '">' + textoEqReais(v) + "</small>" + ajuda + "</label>";
    }
    // regra em pontos: "pts" dentro do campo e o valor em reais embaixo
    if (!opc.tipo && opc.un === "PB") {
      return '<label class="sim-campo"><span>' + esc(rotulo) + ajudaQ(path, rotulo) + "</span>" +
        comSufixo(inNum(path, v, 2, est), "pts") +
        (opc.semReais ? "" : '<small class="sim-eq" data-eq-pts="' + path + '">' + textoEqPts(v) + "</small>") + ajuda + "</label>";
    }
    if (opc.tipo === "check") {
      return '<div><label class="sim-check"><input type="checkbox" data-path="' + path + '"' + est + (v ? " checked" : "") + "> " + esc(rotulo) + ajudaQ(path, rotulo) + "</label>" + ajuda + "</div>";
    }
    if (opc.tipo === "select") {
      return '<label class="sim-campo"><span>' + esc(rotulo) + ajudaQ(path, rotulo) + un + '</span><select class="sim-in" data-path="' + path + '"' + est +
        (opc.texto ? ' data-texto="1"' : "") + ">" + opc.opcoes.map(function (o) {
          return '<option value="' + esc(o[0]) + '"' + (String(o[0]) === String(v) ? " selected" : "") + ">" + esc(o[1]) + "</option>";
        }).join("") + "</select>" + ajuda + "</label>";
    }
    if (opc.tipo === "texto") {
      return '<label class="sim-campo"><span>' + esc(rotulo) + ajudaQ(path, rotulo) + '</span><input class="sim-in" data-texto="1" data-path="' + path + '"' + est + ' value="' + esc(v) + '" maxlength="' + (opc.max || 80) + '"' +
        (opc.placeholder ? ' placeholder="' + esc(opc.placeholder) + '"' : "") + ">" + ajuda + "</label>";
    }
    // %: o simbolo vai grudado no campo; o resto da unidade ("dos pontos") fica no rotulo
    var ePct = opc.un && /^%/.test(opc.un), resto = ePct ? opc.un.replace(/^%\s*/, "") : opc.un;
    var casasN = opc.casas != null ? opc.casas : (opc.step === 1 ? 0 : 2);
    var inp = inNum(path, v, casasN, est);
    return '<label class="sim-campo"><span>' + esc(rotulo) + ajudaQ(path, rotulo) + (resto ? "<small>" + esc(resto) + "</small>" : "") + "</span>" +
      (ePct ? comSufixo(inp, "%") : inp) + ajuda + "</label>";
  }
  // tabela de niveis ou geracoes, com botoes de por e tirar
  function tabelaNiveis(path, rot, plural, max) {
    var arr = obter(path);
    return '<div class="sim-niveis">' + arr.map(function (v, i) {
      return '<label><span>' + rot + " " + (i + 1) + "</span>" + comSufixo(inNum(path + "." + i, v, 2, ' aria-label="' + rot + " " + (i + 1) + ', em %"'), "%") + "</label>";
    }).join("") + "</div>" +
      '<div class="sim-mini-acoes">' +
      '<button type="button" class="sim-mini" data-acao="mais" data-lista="' + path + '"' + (arr.length >= max ? " disabled" : "") + ">+ " + rot.toLowerCase() + "</button>" +
      '<button type="button" class="sim-mini" data-acao="menos" data-lista="' + path + '"' + (arr.length <= 1 ? " disabled" : "") + ">− " + rot.toLowerCase() + "</button>" +
      '<span data-soma="' + path + '" data-rot="' + rot.toLowerCase() + "|" + plural + '"></span>' + ajudaQ(path, "Tabela de " + plural) + "</div>";
  }
  function renderSomas() {
    $$("[data-soma]").forEach(function (el) {
      var arr = obter(el.dataset.soma) || [], r = el.dataset.rot.split("|");
      el.textContent = arr.length + " " + (arr.length === 1 ? r[0] : r[1]) + " · soma " + pct(soma(arr)) + " (até " + LIM[el.dataset.soma.indexOf("geracoes") >= 0 ? "geracoes" : "niveis"] + ")";
    });
  }
  function opcoesTitulos() { return estado.cfg.titulos.map(function (t, i) { return [i, t.nome]; }); }
  function listaPct(a) { return a.map(function (v) { return fDec.format(v); }).join(" · ") + "%"; }
  function nomeTit(i) { var t = estado.cfg.titulos[i]; return t ? esc(t.nome) : "—"; }
  function regraAtivacao(c) {
    var a = c.ativacao;
    return int(a.pbCinco) + " pts libera " + (a.niveisCinco === 1 ? "o 1º nível" : "os primeiros " + a.niveisCinco + " níveis") + "; " + int(a.pbDez) + " pts libera todos";
  }
  function trocadoPeloPool(k, c) { return ["carreira", "lideranca", "conquistas"].indexOf(k) >= 0 && !!c.bonus.pool.cenarioAlternativo; }

  // --------------------------------------------------------- calculo
  var timer = null;
  function calcular() {
    SIM.normalizar(estado.cfg);
    CENARIOS.forEach(function (c) { estado.res[c[0]] = SIM.simular(estado.cfg, c[0], 12); });
  }
  function atual() { return estado.res[estado.cenario]; }
  function mesSel() { return atual().meses[estado.mes - 1]; }
  function agendar() { clearTimeout(timer); timer = setTimeout(atualizar, 120); }

  document.addEventListener("input", aoMudar);
  document.addEventListener("focusin", function (ev) {
    var el = ev.target;
    if (el && el.dataset && el.dataset.moeda != null) setTimeout(function () { try { el.select(); } catch (e) {} }, 0);
    // numero: no foco, sem o ponto do milhar (edita "900000"), e ja selecionado
    if (el && el.dataset && el.dataset.num != null) {
      var n = lerNum(el.value);
      if (isFinite(n)) el.value = fmtNum(n, +el.dataset.num, false);
      setTimeout(function () { try { el.select(); } catch (e) {} }, 0);
    }
  });
  // campos sem data-path (conferencia da carreira): mascara antes de quem le o valor
  document.addEventListener("input", function (ev) {
    var el = ev.target;
    if (el && el.dataset && el.dataset.num != null && !el.dataset.path) mascaraNum(el);
  }, true);
  document.addEventListener("change", function (ev) {
    var el = ev.target;
    if (el && el.dataset && el.dataset.num != null && !el.dataset.path) { var n = lerNum(el.value); if (isFinite(n)) el.value = fmtNum(n, +el.dataset.num, true); }
  }, true);
  document.addEventListener("change", aoMudar);
  function aoMudar(ev) {
    var el = ev.target;
    if (!el || !el.dataset || !el.dataset.path) return;
    if (ev.type === "input" && el.type === "checkbox") return;
    var v;
    if (el.type === "checkbox") v = el.checked;
    else if (el.dataset.texto) v = el.value;
    else if (el.dataset.moeda != null) {
      var casas = +el.dataset.moeda;
      v = lerMoeda(el.value, casas);
      var reaisDigitados = v;
      if (el.dataset.pts) v = Math.round(v / (estado.cfg.economia.reaisPorPB || 1) * 100) / 100;  // R$ -> pontos
      if (el.hasAttribute("data-kit-preco")) el.removeAttribute("data-kit-preco");
      if (ev.type === "input") {
        el.value = fmtMoeda(reaisDigitados, casas);
        try { el.setSelectionRange(el.value.length, el.value.length); } catch (e) {}
      }
    } else if (el.dataset.num != null) {
      if (ev.type === "input") mascaraNum(el);
      v = lerNum(el.value);
      if (!isFinite(v)) return;
      if (ev.type === "change") el.value = fmtNum(v, +el.dataset.num, true);
    } else {
      v = parseFloat(String(el.value).replace(",", "."));
      if (!isFinite(v)) return;
    }
    definir(el.dataset.path, v);
    marcarUso();
    if (el.getAttribute("role") === "switch") evento("simulador_bloco_ligar", { bloco: el.closest("[data-bloco]") ? el.closest("[data-bloco]").dataset.bloco : el.dataset.path, ligado: v });
    if (el.dataset.path === "empresa") renderTitulosEmpresa();
    var est = el.dataset.estrutural;
    if (est && (est !== "change" || ev.type === "change")) remontar();
    agendar();
  }

  // ------------------------------------------------------------- hero
  function renderTitulosEmpresa() {
    var e = (estado.cfg.empresa || "").trim();
    $$(".sim-nome-empresa").forEach(function (n) { n.textContent = e || "sua empresa"; });
  }
  function renderHero() {
    var r = atual(), u = r.meses[11];
    $("#k-ativos").textContent = int(u.ativos);
    $("#k-ativos-sub").textContent = int(u.consumidores) + " clientes comprando pelo link";
    $("#k-fat").textContent = compacto(u.faturamento);
    $("#k-fat-sub").textContent = compacto(r.total.faturamento) + " no ano";
    $("#k-bonus").textContent = compacto(r.total.bonus);
    $("#k-bonus-sub").textContent = pct(r.total.faturamento ? r.total.bonus / r.total.faturamento * 100 : 0) + " do faturamento";
    $("#k-caixa").textContent = compacto(r.total.caixaFinal);
    $("#k-caixa-sub").textContent = r.total.equilibrio ? "resultado positivo a partir do mês " + r.total.equilibrio : "ainda sem mês positivo em 12 meses";
    $$("[data-cenario]").forEach(function (b) { b.setAttribute("aria-pressed", String(b.dataset.cenario === estado.cenario)); });
  }

  // --------------------------------------------------------- graficos
  function ticks(max) {
    if (max <= 0) return [0];
    var p = Math.pow(10, Math.floor(Math.log10(max))), passo = [1, 2, 2.5, 5, 10].map(function (k) { return k * p; })
      .filter(function (s) { return max / s <= 5; })[0] || p * 10;
    var t = []; for (var v = 0; v <= max + passo * 0.001; v += passo) t.push(v);
    if (t[t.length - 1] < max) t.push(t[t.length - 1] + passo);
    return t;
  }
  function dica(cont, html, x, y) {
    var d = $(".sim-dica", cont);
    if (!d) { d = document.createElement("div"); d.className = "sim-dica"; cont.appendChild(d); }
    if (!html) { d.style.display = "none"; return; }
    d.innerHTML = html; d.style.display = "block";
    var w = d.offsetWidth, W = cont.clientWidth;
    d.style.left = Math.max(4, Math.min(W - w - 4, x + 14)) + "px";
    d.style.top = Math.max(4, y - 10) + "px";
  }
  // desenha na largura real: viewBox fixo esticava o texto no desktop e encolhia no celular
  // no PDF (A4 paisagem) o layout de impressao ainda nao existe quando o beforeprint
  // dispara: a largura de cada grafico vem fixa daqui
  var LARGURA_IMPRESSAO = { "g-bonus": 940, "g-arvore": 430, "g-caixa": 900 };
  var imprimindo = false;
  function largura(cont) {
    if (imprimindo) return LARGURA_IMPRESSAO[cont.id] || 430;
    var w = cont.clientWidth - 24; return w > 200 ? Math.round(w) : 720;
  }
  function legenda(itens, linha) {
    return '<ul class="sim-legenda">' + itens.map(function (i) {
      return '<li><i class="' + (linha ? "linha" : "") + '" style="background:' + i[1] + '"></i>' + esc(i[0]) + "</li>";
    }).join("") + "</ul>";
  }

  // colunas empilhadas: bonus por familia, mes a mes
  function grafBonus(cont, meses) {
    var fam = FAMILIAS.map(function (f) {
      return { f: f, v: meses.map(function (m) { return soma(f.bonus.map(function (k) { return m.bonus[k] ? m.bonus[k].projetado : 0; })); }) };
    }).filter(function (x) { return x.v.some(function (v) { return v > 0.5; }); });
    if (!fam.length) {
      cont.innerHTML = '<p class="sim-aviso" style="margin:0;padding:24px 8px;text-align:center">Nenhum bônus ligado no seu plano. Ligue os blocos na aba Seu plano.</p>';
      return;
    }
    var W = largura(cont), H = W < 480 ? 220 : 260, L = 56, R = 8, T = 18, Bm = 28;
    var max = Math.max.apply(null, meses.map(function (m) { return m.bonusTotal; }).concat([1]));
    var tk = ticks(max), top = tk[tk.length - 1];
    var banda = (W - L - R) / meses.length, larg = Math.min(24, banda * 0.62);
    var y = function (v) { return T + (H - T - Bm) * (1 - v / top); };
    var s = '<svg viewBox="0 0 ' + W + " " + H + '" role="img" aria-label="Bônus projetados por origem, mês a mês">';
    tk.forEach(function (t) {
      s += '<line class="grade" x1="' + L + '" x2="' + (W - R) + '" y1="' + y(t) + '" y2="' + y(t) + '"/>' +
        '<text class="eixo" x="' + (L - 6) + '" y="' + (y(t) + 4) + '" text-anchor="end">' + compacto(t) + "</text>";
    });
    meses.forEach(function (m, i) {
      var x = L + banda * i + (banda - larg) / 2, base = 0;
      var visiveis = fam.filter(function (z) { return z.v[i] > 0.5; });
      visiveis.forEach(function (z, j) {
        var v = z.v[i], y0 = y(base), y1 = y(base + v), h = Math.max(0, y0 - y1 - (j > 0 ? 2 : 0));
        var yt = y1, ultimo = j === visiveis.length - 1, r = ultimo ? Math.min(4, h) : 0;
        if (h > 0) {
          s += '<path fill="' + z.f.cor + '" d="M' + x + "," + (yt + h) + "V" + (yt + r) + "Q" + x + "," + yt + " " + (x + r) + "," + yt +
            "H" + (x + larg - r) + "Q" + (x + larg) + "," + yt + " " + (x + larg) + "," + (yt + r) + "V" + (yt + h) + 'Z"/>';
        }
        base += v;
      });
      s += '<text class="eixo" x="' + (L + banda * i + banda / 2) + '" y="' + (H - 8) + '" text-anchor="middle">' + m.mes + "</text>";
      s += '<rect data-i="' + i + '" x="' + (L + banda * i) + '" y="' + T + '" width="' + banda + '" height="' + (H - T - Bm) + '" fill="transparent"/>';
    });
    var u = meses[meses.length - 1];
    s += '<text class="rotulo" x="' + (L + banda * (meses.length - 0.5)) + '" y="' + (y(u.bonusTotal) - 6) + '" text-anchor="middle">' + compacto(u.bonusTotal) + "</text>";
    s += "</svg>";
    cont.innerHTML = legenda(fam.map(function (z) { return [z.f.nome, z.f.cor]; })) + s;
    $$("rect[data-i]", cont).forEach(function (r) {
      r.addEventListener("mousemove", function (ev) {
        var i = +r.dataset.i, m = meses[i], b = cont.getBoundingClientRect();
        var html = "<b>Mês " + m.mes + " · " + brl(m.bonusTotal) + "</b>" + fam.slice().reverse().map(function (z) {
          if (z.v[i] <= 0.5) return "";
          var det = z.f.bonus.filter(function (k) { return m.bonus[k] && m.bonus[k].projetado > 0.5; });
          return '<div><span><i style="background:' + z.f.cor + '"></i>' + esc(z.f.nome) + "</span><span>" + brl(z.v[i]) + "</span></div>" +
            (det.length > 1 || (det.length === 1 && nome(det[0]) !== z.f.nome) ? det.map(function (k) {
              return '<div class="det"><span>' + esc(nome(k)) + "</span><span>" + brl(m.bonus[k].projetado) + "</span></div>";
            }).join("") : "");
        }).join("");
        dica(cont, html, ev.clientX - b.left, ev.clientY - b.top);
      });
      r.addEventListener("mouseleave", function () { dica(cont, ""); });
    });
  }

  // linhas: caixa acumulado por cenario
  function grafCaixa(cont) {
    var W = largura(cont), estreito = W < 520, H = estreito ? 220 : 260, L = 64, R = estreito ? 14 : 150, T = 14, Bm = 28;
    var todos = [];
    CENARIOS.forEach(function (c) { estado.res[c[0]].meses.forEach(function (m) { todos.push(m.caixa); }); });
    var inv = -estado.res.base.op.investimento;
    todos.push(inv, 0);
    var mx = Math.max.apply(null, todos), mn = Math.min.apply(null, todos);
    var tk = ticks(Math.max(Math.abs(mx), Math.abs(mn))), passo = tk[1] || 1;
    var top = Math.ceil(mx / passo) * passo, bot = Math.floor(mn / passo) * passo;
    if (top === bot) top = bot + passo;
    var y = function (v) { return T + (H - T - Bm) * (top - v) / (top - bot); };
    var x = function (i) { return L + (W - L - R) * i / 12; };
    var s = '<svg viewBox="0 0 ' + W + " " + H + '" role="img" aria-label="Caixa acumulado por cenário">';
    for (var v = bot; v <= top + passo * 0.001; v += passo) {
      s += '<line class="' + (Math.abs(v) < 1e-6 ? "zero" : "grade") + '" x1="' + L + '" x2="' + (W - R) + '" y1="' + y(v) + '" y2="' + y(v) + '"/>' +
        '<text class="eixo" x="' + (L - 6) + '" y="' + (y(v) + 4) + '" text-anchor="end">' + compacto(v) + "</text>";
    }
    for (var i = 0; i <= 12; i += 2) s += '<text class="eixo" x="' + x(i) + '" y="' + (H - 8) + '" text-anchor="middle">' + (i === 0 ? "início" : i) + "</text>";
    var finais = [];
    CENARIOS.forEach(function (c) {
      var pts = [[x(0), y(inv)]].concat(estado.res[c[0]].meses.map(function (m, k) { return [x(k + 1), y(m.caixa)]; }));
      s += '<polyline fill="none" stroke="' + COR_CENARIO[c[0]] + '" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" points="' + pts.map(function (p) { return p.join(","); }).join(" ") + '"/>';
      var f = pts[pts.length - 1];
      s += '<circle cx="' + f[0] + '" cy="' + f[1] + '" r="4" fill="' + COR_CENARIO[c[0]] + '" stroke="var(--sim-surface)" stroke-width="2"/>';
      finais.push({ y: f[1], txt: c[1] + " " + compacto(estado.res[c[0]].total.caixaFinal) });
    });
    finais.sort(function (a, b) { return a.y - b.y; });
    var colidem = finais.some(function (f, k) { return k > 0 && f.y - finais[k - 1].y < 14; });
    if (!colidem && !estreito) finais.forEach(function (f) { s += '<text class="rotulo" x="' + (W - R + 8) + '" y="' + (f.y + 4) + '">' + esc(f.txt) + "</text>"; });
    s += '<line class="cruz" x1="0" x2="0" y1="' + T + '" y2="' + (H - Bm) + '" stroke="rgba(255,255,255,.4)" stroke-width="1" style="display:none"/>';
    s += '<rect class="alvo" x="' + L + '" y="' + T + '" width="' + (W - L - R) + '" height="' + (H - T - Bm) + '" fill="transparent"/>';
    s += "</svg>";
    cont.innerHTML = legenda(CENARIOS.map(function (c) { return [c[1], COR_CENARIO[c[0]]]; }), true) + s;
    var svg = $("svg", cont), cruz = $(".cruz", cont);
    $(".alvo", cont).addEventListener("mousemove", function (ev) {
      var b = svg.getBoundingClientRect(), px = (ev.clientX - b.left) * W / b.width;
      var k = Math.max(0, Math.min(12, Math.round((px - L) / ((W - L - R) / 12))));
      cruz.setAttribute("x1", x(k)); cruz.setAttribute("x2", x(k)); cruz.style.display = "";
      var c2 = cont.getBoundingClientRect();
      dica(cont, "<b>" + (k === 0 ? "Início (investimento)" : "Mês " + k) + "</b>" + CENARIOS.map(function (c) {
        var val = k === 0 ? inv : estado.res[c[0]].meses[k - 1].caixa;
        return '<div><span><i style="background:' + COR_CENARIO[c[0]] + '"></i>' + c[1] + "</span><span>" + brl(val) + "</span></div>";
      }).join(""), ev.clientX - c2.left, ev.clientY - c2.top);
    });
    $(".alvo", cont).addEventListener("mouseleave", function () { cruz.style.display = "none"; dica(cont, ""); });
  }

  // -------------------------------------------------------- rede (arvore)
  function corTitulo(i) { return "var(--t" + (i + 1) + ")"; }
  function renderArvore(cont, m) {
    var e = m.estrutura, tit = e.titulos, cfg = estado.cfg;
    var linhasMostrar = Math.min(e.niveis.length, 5);
    var W = largura(cont), estreito = W < 520, rowH = estreito ? 56 : 64, H = linhasMostrar * rowH + 30;
    var L = estreito ? 62 : 96, R = estreito ? 112 : 200, maxNos = estreito ? 7 : 14;
    var s = '<svg viewBox="0 0 ' + W + " " + H + '" role="img" aria-label="Árvore ilustrativa de uma linha fundadora">';
    var prev = null;
    for (var d = 0; d < linhasMostrar; d++) {
      var qtd = e.niveis[d], mostrar = Math.max(1, Math.min(Math.round(qtd), d === 0 ? 1 : maxNos));
      var yy = 22 + d * rowH, pos = [];
      for (var i = 0; i < mostrar; i++) pos.push(L + (W - L - R) * (mostrar === 1 ? 0.5 : i / (mostrar - 1)));
      if (prev) pos.forEach(function (px, i) {
        var pai = prev[Math.min(prev.length - 1, Math.floor(i * prev.length / pos.length))];
        s += '<line x1="' + pai + '" y1="' + (yy - rowH + 9) + '" x2="' + px + '" y2="' + (yy - 9) + '" stroke="rgba(255,255,255,.22)" stroke-width="1"/>';
      });
      var cor = tit[d] >= 0 ? corTitulo(tit[d]) : "var(--t0)";
      pos.forEach(function (px) { s += '<circle cx="' + px + '" cy="' + yy + '" r="' + (d === 0 ? 9 : 6) + '" fill="' + cor + '" stroke="var(--sim-surface)" stroke-width="2"/>'; });
      s += '<text x="8" y="' + (yy + 4) + '" class="forte">' + (d === 0 ? "Fundador" : "Nível " + d) + "</text>";
      s += '<text x="' + (W - R + 12) + '" y="' + (yy - 2) + '" class="forte">' + int(qtd) + (estreito ? "" : (qtd >= 1.5 ? " consultores" : " consultor")) + "</text>";
      s += '<text x="' + (W - R + 12) + '" y="' + (yy + 14) + '">' + (tit[d] >= 0 ? esc(cfg.titulos[tit[d]].nome) : "sem título") + "</text>";
      prev = pos;
    }
    var resto = 0; for (var k = linhasMostrar; k < e.niveis.length; k++) resto += e.niveis[k];
    if (resto > 0.5) s += '<text x="' + L + '" y="' + (H - 4) + '">+ ' + int(resto) + " consultores em mais " + (e.niveis.length - linhasMostrar) + " nível(is)</text>";
    s += "</svg>";
    var presentes = []; tit.forEach(function (t) { if (presentes.indexOf(t) < 0) presentes.push(t); });
    presentes.sort(function (a, b) { return a - b; });
    cont.innerHTML = legenda(presentes.map(function (t) { return [t >= 0 ? cfg.titulos[t].nome : "Sem título", t >= 0 ? corTitulo(t) : "var(--t0)"]; })) + s;
  }

  function renderRede() {
    var m = mesSel(), r = atual(), cfg = estado.cfg;
    $$(".sim-mes-rot").forEach(function (n) { n.textContent = "mês " + estado.mes; });
    $("#r-ativos").textContent = int(m.ativos);
    $("#r-ativos-sub").textContent = int(m.adesoes) + " adesões · " + int(m.saem) + " saídas no mês";
    $("#r-pedidos").textContent = int(m.pedidos);
    $("#r-pedidos-sub").textContent = int(m.pedDigital) + " de clientes pelo link";
    $("#r-pb").textContent = int(m.pbQual) + " pontos";
    $("#r-pb-sub").textContent = int(m.pbBonifTotal) + " pagam bônus · " + brl(m.pbQual * estado.cfg.economia.reaisPorPB) + " em compras";
    $("#r-elig").textContent = pct(m.ativosPct * 100);
    $("#r-elig-sub").textContent = pct(m.dezPct * 100) + " com todos os níveis liberados";
    $("#r-estrutura").textContent = m.estrutura.linhas + " linhas fundadoras · " + fDec.format(m.estrutura.largura) +
      " indicados ativos por consultor · " + m.estrutura.profundidade + " níveis abaixo do fundador";
    if (estado.aba === "rede" && !imprimindo) renderArvore($("#g-arvore"), m);
    var tit = m.titulos.map(function (q, i) { return q >= 0.5 ? '<li><i style="background:' + corTitulo(i) + '"></i>' + esc(cfg.titulos[i].nome) + ": " + int(q) + "</li>" : ""; }).join("");
    $("#r-titulos").innerHTML = tit || "<li>Nenhum título neste mês: a rede ainda não fecha a meta de " + esc(cfg.titulos[0].nome) + " (" + int(cfg.titulos[0].meta) + " pontos).</li>";
    var marcos = r.meses.filter(function (x) { return x.novoTituloFundador != null && x.novoTituloFundador >= 0; });
    $("#r-marcos").innerHTML = marcos.length ? marcos.map(function (x) {
      return '<div class="sim-marco"><b>Mês ' + x.mes + "</b><span>Fundador chega a <strong>" + esc(cfg.titulos[x.novoTituloFundador].nome) + "</strong></span></div>";
    }).join("") : '<p class="sim-aviso">Em 12 meses o fundador ainda não fecha a meta de ' + esc(cfg.titulos[0].nome) + " neste cenário. Tente mais cadastros ou mais indicados ativos por consultor.</p>";
    var u = r.meses[11], prox = u.tituloFundador + 1;
    if (prox < cfg.titulos.length) {
      var t = cfg.titulos[prox], e = u.estrutura, q = u.pbMedio;
      var f = e.niveis.length > 1 ? e.niveis[1] / e.niveis[0] : 0;
      var linhaVol = 0; for (var k = 1; k < e.niveis.length; k++) linhaVol += e.niveis[k];
      linhaVol = f > 0 ? linhaVol / f * q : 0;
      var qv = q + f * Math.min(linhaVol, t.vml || Infinity);
      $("#r-proximo").innerHTML = "Próxima conquista do fundador: <strong>" + esc(t.nome) + "</strong> — " + int(qv) + " de " + int(t.meta) +
        " pontos no mês 12 (faltam " + int(Math.max(0, t.meta - qv)) + "; cada linha conta no máximo " + int(t.vml) + " pontos).";
    } else $("#r-proximo").textContent = "O fundador está no título mais alto do plano.";
    if (estado.aba === "rede" && !imprimindo) grafBonus($("#g-bonus"), r.meses);
    tabelaBonusMes();
  }

  function tabelaBonusMes() {
    var r = atual(), linhas = ORDEM.filter(function (k) { return r.meses.some(function (m) { return m.bonus[k].projetado > 0.5; }); });
    var h = '<table class="sim-tabela"><thead><tr><th>Bônus</th>' + r.meses.map(function (m) { return "<th>Mês " + m.mes + "</th>"; }).join("") + "<th>Ano</th></tr></thead><tbody>";
    linhas.forEach(function (k) {
      var tot = 0;
      h += "<tr><td>" + esc(nome(k)) + "</td>" + r.meses.map(function (m) { tot += m.bonus[k].projetado; return "<td>" + brl(m.bonus[k].projetado) + "</td>"; }).join("") + "<td>" + brl(tot) + "</td></tr>";
    });
    h += '<tr class="total"><td>Total</td>' + r.meses.map(function (m) { return "<td>" + brl(m.bonusTotal) + "</td>"; }).join("") + "<td>" + brl(r.total.bonus) + "</td></tr></tbody></table>";
    $("#t-bonus").innerHTML = h;
  }

  // calculadora de carreira: a pessoa testa a propria rede
  function renderCarreira() {
    var cfg = estado.cfg, pessoal = lerNum($("#c-pessoal").value) || 0;
    var compra = lerNum($("#c-compra").value) || 0;
    var linhas = $$("#c-linhas input").map(function (i) { return lerNum(i.value) || 0; });
    var t = SIM.tituloAlcancado(pessoal, linhas, cfg.titulos);
    var prof = SIM.profundidadePorCompras([compra], cfg.ativacao, cfg.bonus.rede.niveis.length);
    var carreira = cfg.bonus.carreira.ligado && !cfg.bonus.pool.cenarioAlternativo;
    var out = '<p class="sim-aviso" style="margin-top:0">Título no mês: <strong style="color:var(--sim-text)">' + (t >= 0 ? esc(cfg.titulos[t].nome) : "ainda sem título") + "</strong>" +
      (t >= 0 && carreira ? " · " + esc(nome("carreira")) + " de " + pct(cfg.titulos[t].taxa) + " pelo diferencial" : "") + "</p>";
    if (cfg.bonus.rede.ligado) {
      out += '<p class="sim-aviso">Sua maior compra única do mês (' + int(compra) + " pontos) " + (prof ? "libera <strong style=\"color:var(--sim-text)\">" + prof + (prof === 1 ? " nível" : " níveis") + "</strong> do " + esc(nome("rede")) + "." : "não libera níveis do " + esc(nome("rede")) + ": precisa de uma compra única de " + int(cfg.ativacao.pbCinco) + " PB.") + "</p>";
    }
    var prox = t + 1;
    if (prox < cfg.titulos.length) {
      var alvo = cfg.titulos[prox], qv = SIM.volumeQualificado(pessoal, linhas, alvo), falta = Math.max(0, alvo.meta - qv);
      var cortadas = linhas.filter(function (v) { return v > alvo.vml; }).length;
      out += '<div style="margin-top:12px"><div style="display:flex;justify-content:space-between;font-size:.85rem;margin-bottom:6px"><span>Caminho até <strong>' + esc(alvo.nome) + "</strong></span><span>" + int(qv) + " / " + int(alvo.meta) + " PB</span></div>" +
        '<div class="sim-medidor" role="meter" aria-valuemin="0" aria-valuemax="' + alvo.meta + '" aria-valuenow="' + Math.round(qv) + '"><i style="width:' + Math.min(100, alvo.meta > 0 ? qv / alvo.meta * 100 : 100) + '%"></i></div>' +
        '<p class="sim-aviso">Faltam ' + int(falta) + " pontos qualificados. " + (cortadas ? cortadas + " linha(s) passam do VML de " + int(alvo.vml) + " pontos e contam só até esse limite: o caminho é crescer outra linha." : "Nenhuma linha passa do VML de " + int(alvo.vml) + " PB.") + "</p></div>";
    } else out += '<p class="sim-aviso">Título mais alto do plano.</p>';
    $("#c-saida").innerHTML = out;
  }

  // ------------------------------------------------------------- saude
  var TEXTO_VEREDITO = {
    fecha: ["O plano fecha a conta", "sobram {s} do faturamento depois de bônus, produto, impostos, frete e operação. Há folga para devolução, inadimplência e meses fracos."],
    limite: ["Fecha, mas no limite", "sobram só {s}. Funciona enquanto tudo corre bem; um mês de devolução acima do previsto já come a margem."],
    fragil: ["Não se sustenta", "sobram {s}, na prática zero. O plano só se paga se a rede crescer todo mês, e nenhuma rede cresce para sempre."],
    quebra: ["O plano quebra", "o plano paga {s} a mais do que a margem comporta: cada pedido aumenta o prejuízo."]
  };
  var ICONE = { fecha: "✓", limite: "!", fragil: "!", quebra: "✕" };
  function renderSaude() {
    var r = atual(), v = SIM.veredito(r), t = TEXTO_VEREDITO[v.nivel], tot = r.total;
    var box = $("#s-veredito");
    box.className = "sim-veredito " + v.nivel;
    box.innerHTML = '<p class="sim-aviso" style="margin:0">Mês 12 · cenário ' + NOME_CENARIO[estado.cenario] + '</p><div class="tit"><span aria-hidden="true">' + ICONE[v.nivel] + "</span>" + t[0] + "</div>" +
      "<p>No mês 12, os bônus projetados somam " + pct(v.payout) + " do faturamento e " + t[1].replace("{s}", pct(Math.abs(v.sobra))) + "</p>" +
      "<p>" + (tot.equilibrio ? "A operação passa a dar resultado no mês " + tot.equilibrio + (tot.retorno ? " e recupera o investimento no mês " + tot.retorno + "." : "; o investimento ainda não volta em 12 meses.") :
        "A operação não chega a resultado positivo em 12 meses: com esse volume, o custo fixo e a aquisição pesam mais que a margem. Aqui o problema é escala, não o plano.") +
      " A maior necessidade de caixa é de " + brl(Math.abs(Math.min(0, tot.caixaMinimo))) + ".</p>";
    var linhas = [
      ["Faturamento no ano", function (x) { return brl(x.total.faturamento); }],
      ["Bônus projetados no ano", function (x) { return brl(x.total.bonus); }],
      ["Bônus ÷ faturamento", function (x) { return pct(x.total.faturamento ? x.total.bonus / x.total.faturamento * 100 : 0); }],
      ["Consultores ativos no mês 12", function (x) { return int(x.meses[11].ativos); }],
      ["Resultado no ano", function (x) { return brl(x.total.resultado); }],
      ["Caixa no fim do ano", function (x) { return brl(x.total.caixaFinal); }],
      ["Maior necessidade de caixa", function (x) { return brl(Math.abs(Math.min(0, x.total.caixaMinimo))); }],
      ["Primeiro mês com resultado", function (x) { return x.total.equilibrio ? "mês " + x.total.equilibrio : "—"; }]
    ];
    var h = '<table class="sim-tabela" style="min-width:480px"><thead><tr><th></th>' + CENARIOS.map(function (c) { return "<th>" + c[1] + "</th>"; }).join("") + "</tr></thead><tbody>";
    linhas.forEach(function (l) { h += "<tr><td>" + l[0] + "</td>" + CENARIOS.map(function (c) { return "<td>" + l[1](estado.res[c[0]]) + "</td>"; }).join("") + "</tr>"; });
    $("#s-cenarios").innerHTML = h + "</tbody></table>";
    $("#s-premissas-cenario").innerHTML = textoPremissasCenario();
    if (estado.aba === "saude" && !imprimindo) grafCaixa($("#g-caixa"));
    tabelaCaixa();
    tabelaDre();
  }
  var ROTULO_OP = { novosCadastros: "novos cadastros por mês", crescimentoCadastros: "crescimento dos cadastros", conversao: "cadastros que pagam a adesão",
    perdaMensal: "perda mensal de consultores", consumidores: "clientes por consultor", renovacao: "renovação anual", pedidosConsumidor: "pedidos por cliente/mês" };
  function rotuloOp(k) {
    var a = estado.cfg.ativacao;
    if (k === "ativacaoDez") return "consultores que fazem a compra que libera tudo";
    if (k === "ativacaoCinco") return "consultores que fazem só a compra mínima";
    return ROTULO_OP[k] || k;
  }
  function textoPremissasCenario() {
    var cfg = estado.cfg;
    return CENARIOS.map(function (c) {
      var op = SIM.operacaoDoCenario(cfg, c[0]);
      return "<li><strong>" + c[1] + ":</strong> " + Object.keys(cfg.cenarios.conservador).map(function (k) {
        var un = ["conversao", "perdaMensal", "ativacaoDez", "ativacaoCinco", "renovacao", "crescimentoCadastros"].indexOf(k) >= 0 ? "%" : "";
        return esc(rotuloOp(k)) + " " + fDec.format(op[k]) + un;
      }).join(" · ") + "</li>";
    }).join("");
  }
  function tabelaCaixa() {
    var h = '<table class="sim-tabela"><thead><tr><th>Cenário</th><th>Início</th>' + estado.res.base.meses.map(function (m) { return "<th>Mês " + m.mes + "</th>"; }).join("") + "</tr></thead><tbody>";
    CENARIOS.forEach(function (c) {
      var r = estado.res[c[0]];
      h += "<tr><td>" + c[1] + "</td><td>" + brl(-r.op.investimento) + "</td>" + r.meses.map(function (m) { return '<td class="' + (m.caixa < 0 ? "neg" : "") + '">' + brl(m.caixa) + "</td>"; }).join("") + "</tr>";
    });
    $("#t-caixa").innerHTML = h + "</tbody></table>";
  }
  function tabelaDre() {
    var r = atual(), M = r.meses;
    function linha(rot, f, cls) {
      var tot = 0, cel = M.map(function (m) { var v = f(m); tot += v; return '<td class="' + (v < -0.5 && cls !== "sub" ? "neg" : "") + '">' + brl(v) + "</td>"; }).join("");
      return '<tr class="' + (cls || "") + '"><td>' + rot + "</td>" + cel + "<td>" + brl(tot) + "</td></tr>";
    }
    var h = '<table class="sim-tabela"><thead><tr><th>' + esc(NOME_CENARIO[estado.cenario]) + "</th>" + M.map(function (m) { return "<th>Mês " + m.mes + "</th>"; }).join("") + "<th>Ano</th></tr></thead><tbody>";
    h += linha("Faturamento (pedidos pagos)", function (m) { return m.faturamento; }, "total");
    h += linha("· adesões", function (m) { return m.receita.adesao; }, "sub");
    h += linha("· ativação e recompra", function (m) { return m.receita.recompra; }, "sub");
    h += linha("· renovações", function (m) { return m.receita.renovacao; }, "sub");
    h += linha("· vendas digitais", function (m) { return m.receita.digital; }, "sub");
    if (M.some(function (m) { return m.receita.prime > 0; })) h += linha("· " + esc(nome("prime")), function (m) { return m.receita.prime; }, "sub");
    h += linha("Impostos", function (m) { return -m.impostos; });
    h += linha("Custo dos produtos", function (m) { return -m.cmv; });
    h += linha("Frete subsidiado", function (m) { return -m.frete; });
    ORDEM.forEach(function (k) { if (M.some(function (m) { return m.bonus[k].projetado > 0.5; })) h += linha(esc(nome(k)), function (m) { return -m.bonus[k].projetado; }); });
    h += linha("Operação variável", function (m) { return -m.operacao; });
    h += linha("Margem de contribuição", function (m) { return m.contribuicao; }, "total");
    h += linha("Aquisição de consultores", function (m) { return -m.cac; });
    h += linha("Custo fixo", function (m) { return -m.custoFixo; });
    h += linha("Resultado do mês", function (m) { return m.resultado; }, "total");
    h += '<tr class="total"><td>Caixa acumulado</td>' + M.map(function (m) { return '<td class="' + (m.caixa < 0 ? "neg" : "pos") + '">' + brl(m.caixa) + "</td>"; }).join("") + "<td>" + brl(r.total.caixaFinal) + "</td></tr>";
    $("#t-dre").innerHTML = h + "</tbody></table>";
  }

  // ------------------------------------------------------ bonus em detalhe
  // Leitura de cada bonus: formula, requisitos e efeito de mudar uma variavel.
  // As regras se editam na aba Seu plano (botao em cada bonus leva ate o bloco).
  var BONUS = [
    { k: "inicio", status: "ativo", liga: "bonus.inicio.ligado",
      resumo: function (c) { var n = c.bonus.inicio.niveis.length; return "Pago na adesão, " + (n === 1 ? "no 1º nível" : "do 1º ao " + n + "º nível") + ", sobre os pontos que pagam bônus do kit de entrada."; },
      formula: function (c) { var n = c.bonus.inicio.niveis; return "<code>pontos que pagam bônus da adesão × % do nível</code>. Tabela: " + listaPct(n) + " (soma " + pct(soma(n)) + "). A soma é o teto do que um pedido distribui, não o que uma pessoa recebe."; },
      requisitos: function (c) { return "Elegibilidade nível a nível: " + (c.bonus.inicio.exigeAtivacao ? "quem recebe precisa estar ativo na competência, com a profundidade liberada pela sua maior compra única (" + regraAtivacao(c) + ")." : "basta existir a upline no nível.") + " Adesão de " + c.adesao.opcoes.map(function (o) { return int(o.pb); }).join(" ou ") + " pontos" + (c.adesao.promo.ligada ? "; campanha de " + int(c.adesao.promo.pb) + " PB do mês " + c.adesao.promo.inicio + " ao " + c.adesao.promo.fim + "." : "."); },
      sens: { path: "operacao.conversao", delta: 10, rot: "10 p.p. a mais de cadastros que pagam a adesão" } },
    { k: "rede", status: "ativo", liga: "bonus.rede.ligado",
      resumo: function (c) { var n = c.bonus.rede.niveis.length; return "Pago todo mês, " + (n === 1 ? "no 1º nível" : "do 1º ao " + n + "º nível") + ", sobre os pontos que pagam bônus de ativação, recompra e renovação."; },
      formula: function (c) { var n = c.bonus.rede.niveis; return "<code>pontos que pagam bônus do pedido × % do nível</code>. Tabela: " + listaPct(n) + " (soma " + pct(soma(n)) + "). Um pedido de 100 pontos gera no máximo " + brl2(SIM.valorPedidoNaTabela(100, n, n.length, c.economia.valorPB)) + "."; },
      requisitos: function (c) { return (c.bonus.rede.exigeAtivacao !== false ? "A maior compra única paga na competência libera a profundidade: " + regraAtivacao(c) + ". Pedidos separados não se somam." : "Sem exigência de ativação: basta existir a upline no nível.") + " Corte no dia " + c.ativacao.diaCorte + "; compressão de inativos " + (c.ativacao.compressao ? "ligada (o inativo é pulado e o valor sobe para o próximo ativo)." : "desligada (o valor do inativo fica com a empresa)."); },
      sens: { path: "operacao.ativacaoDez", delta: 10, rot: function (c) { return "10 p.p. a mais de consultores com compra única de " + int(c.ativacao.pbDez) + " pontos"; } } },
    { k: "carreira", status: "opcional", liga: "bonus.carreira.ligado",
      resumo: "Diferencial entre títulos na mesma linha: quem tem título maior recebe a diferença de taxa sobre o volume de baixo.",
      formula: function (c) { return "<code>pontos que pagam bônus × (taxa do título − taxa do título abaixo na linha)</code>. Taxas: " + c.titulos.map(function (t) { return esc(t.nome) + " " + pct(t.taxa); }).join(" · ") + ". Nunca paga a taxa cheia para cada graduado da cadeia: no máximo a maior taxa alcançada sobre cada pedido."; },
      requisitos: function () { return "Título pela meta de pontos qualificados do mês, contando cada linha até o VML. Faixa: do título mais próximo acima do pedido (piso) ao mais alto da cadeia (teto); o caixa usa o teto."; },
      sens: { path: "operacao.largura", delta: 1, rot: "um indicado ativo a mais por consultor" } },
    { k: "lideranca", status: "opcional", liga: "bonus.lideranca.ligado",
      resumo: function (c) { var n = c.bonus.lideranca.geracoes.length; return n + (n === 1 ? " geração" : " gerações") + " de líderes qualificados. Geração de líder não é nível da árvore: conta-se de líder em líder."; },
      formula: function (c) { return "<code>pontos elegíveis do grupo de cada geração × taxa</code>: " + listaPct(c.bonus.lideranca.geracoes) + "."; },
      requisitos: function (c) { return "Líder = título " + nomeTit(c.bonus.lideranca.tituloLider) + " ou acima. Faixa: só a 1ª geração (piso) a todas as gerações empilhadas na árvore sintética (teto)."; },
      sens: { path: "operacao.largura", delta: 1, rot: "um indicado ativo a mais por consultor" } },
    { k: "conquistas", status: "opcional", liga: "bonus.conquistas.ligado",
      resumo: "Fundo de premiação distribuído por faixas de conquista.",
      formula: function (c) { return "<code>Fundo = pontos elegíveis × " + pct(c.bonus.conquistas.fundo) + "</code>. Só é projetado como pago se houver quem qualifique; sem qualificado, fica retido."; },
      requisitos: function (c) { return "Faixas = títulos a partir de " + nomeTit(c.bonus.conquistas.tituloMinimo) + ". A divisão entre faixas é regra do plano; o simulador mostra o fundo e quantos qualificam, não renda individual."; },
      extra: function (m) { var c = estado.cfg, q = m.titulos.map(function (v, i) { return i >= c.bonus.conquistas.tituloMinimo && v >= 0.5 ? esc(c.titulos[i].nome) + ": " + int(v) : ""; }).filter(Boolean); return "Qualificados no mês: " + (q.join(" · ") || "ninguém ainda"); },
      sens: { path: "operacao.novosCadastros", fator: 1.2, rot: "20% a mais de cadastros por mês" } },
    { k: "link", status: "ativo", liga: "bonus.link.ligado",
      resumo: "Comissão em reais para o titular do link da loja, nas vendas digitais a clientes.",
      formula: function (c) { return "<code>" + (c.digital.base === "tabela" ? "valor de tabela" : "valor pago") + " da venda digital × " + pct(c.bonus.link.taxa) + "</code>. Fora da base de pontos: não gera bônus de rede (sem contagem dupla) e não há comissão extra para ponto de entrega."; },
      requisitos: function (c) { return "Cupom do cliente limitado a " + pct(c.digital.cupomTeto) + ". Consumidor inteligente compra com " + pct(c.descontos.consumidorInteligente) + " de desconto."; },
      sens: { path: "operacao.consumidores", delta: 1, rot: "um cliente a mais por consultor" } },
    { k: "liderancaDigital", status: "ativo", liga: "bonus.liderancaDigital.ligado",
      resumo: "Comissão em reais para o patrocinador direto de quem vendeu pelo link.",
      formula: function (c) { return "<code>base da venda digital × " + pct(c.bonus.liderancaDigital.taxa) + "</code>, separada dos bônus em pontos."; },
      requisitos: function () { return "Paga quando o titular do link tem patrocinador; venda de fundador fica com a empresa."; },
      sens: { path: "operacao.pedidosConsumidor", delta: 0.25, rot: "um pedido a mais por cliente a cada 4 meses" } },
    { k: "prime", status: "opcional", liga: "bonus.prime.ligado", modulo: true,
      resumo: "Módulo de assinatura, desligado no Plano SVD. Ligado, entra com preço, pontos e benefícios próprios.",
      formula: function (c) { var p = c.bonus.prime; return "<code>assinantes × " + brl2(p.preco) + "</code> de receita; cada assinatura soma " + int(p.pbQual) + " pontos qualificáveis e " + int(p.pbBonif) + " pontos que pagam bônus (base do bônus de rede)."; },
      requisitos: function (c) { return "Benefícios: " + esc(c.bonus.prime.beneficios) + ". Quem não habilitou o módulo não tem assinatura na projeção."; },
      sens: { path: "bonus.prime.adesao", delta: 10, rot: "10 p.p. a mais de assinantes" } },
    { k: "pool", status: "estudo", liga: "bonus.pool.cenarioAlternativo",
      resumo: "Fundo único que substitui carreira, liderança e conquistas. No Plano SVD está em estudo e desligado.",
      formula: function (c) { return "<code>Fundo = pontos elegíveis × " + pct(c.bonus.pool.fundo) + "</code> (premissa do simulador). Ligado, carreira, liderança e conquistas saem da conta: as saídas não são cumulativas."; },
      requisitos: function () { return '<span class="sim-alerta" style="display:block"><strong>Regra de distribuição individual em configuração.</strong> O simulador mostra só o fundo; não projeta renda individual.</span>'; },
      sens: { path: "bonus.pool.fundo", delta: 1, rot: "1 p.p. a mais no fundo" } }
  ];
  var ROT_STATUS = { ativo: "Plano SVD: ativo", opcional: "Plano SVD: opcional", estudo: "Plano SVD: em estudo", fora: "Fora do Plano SVD" };

  function montarBonus() {
    var abertos = $$("#b-lista details[open]").map(function (d) { return d.dataset.k; });
    $("#b-lista").innerHTML = BONUS.map(function (b) {
      var c = estado.cfg;
      return '<details class="sim-bonus" data-k="' + b.k + '"' + (abertos.indexOf(b.k) >= 0 ? " open" : "") + "><summary>" +
        '<span class="nome">' + (COR[b.k] ? '<span class="sim-cor" style="background:' + COR[b.k] + '"></span>' : "") + esc(nome(b.k)) +
        ' <span class="sim-status ' + b.status + '">' + ROT_STATUS[b.status] + "</span></span>" +
        '<span class="valor" data-v="' + b.k + '">—</span><span class="desc" data-resumo="' + b.k + '">' + texto(b.resumo, c) + ' <span class="seta"></span></span></summary>' +
        '<div class="corpo">' +
        '<div class="sim-tres" data-tres="' + b.k + '"></div><p class="sim-aviso" data-extra="' + b.k + '" style="margin:0"></p>' +
        '<div class="sim-formula"><strong>Fórmula.</strong> <span data-formula="' + b.k + '">' + b.formula(c) + "</span></div>" +
        '<div class="sim-formula"><strong>Requisitos.</strong> <span data-req="' + b.k + '">' + b.requisitos(c) + "</span></div>" +
        '<p class="nao-imprime"><button type="button" class="sim-btn" data-editar="' + b.k + '">Mudar esta regra no seu plano</button></p></div></details>';
    }).join("");
    $$("#b-lista details").forEach(function (d) {
      d.addEventListener("toggle", function () { if (d.open) { evento("simulador_bonus", { bonus: d.dataset.k }); renderValoresBonus(); } });
    });
  }
  function simularCom(muda) {
    var cfg = clone(estado.cfg);
    muda(cfg);
    return SIM.simular(cfg, estado.cenario, 12).meses[estado.mes - 1];
  }
  function valorDo(b, m) { return b.modulo ? m.receita.prime : m.bonus[b.k].projetado; }
  function sensibilidade(b) {
    var novo = simularCom(function (cfg) {
      var atualV = obterEm(cfg, b.sens.path);
      definirEm(cfg, b.sens.path, b.sens.fator ? atualV * b.sens.fator : atualV + b.sens.delta);
    });
    return [valorDo(b, novo) - valorDo(b, mesSel()), b.modulo ? "na receita da assinatura" : "neste bônus"];
  }
  function renderValoresBonus() {
    var m = mesSel(), r = atual(), c = estado.cfg;
    BONUS.forEach(function (b) {
      var alvo = $('[data-v="' + b.k + '"]');
      if (!alvo) return;
      var ligado = !!obter(b.liga), trocado = trocadoPeloPool(b.k, c);
      var ano = soma(r.meses.map(function (x) { return valorDo(b, x); }));
      alvo.innerHTML = ligado && !trocado ? brl(valorDo(b, m)) + '<br><small style="font-weight:400;font-size:.72rem;color:var(--sim-muted)">' + (b.modulo ? "receita no " : "projetado no ") + "mês " + estado.mes + "</small>" :
        '<small style="font-weight:400;font-size:.78rem;color:var(--sim-muted)">' + (trocado ? "substituído pelo pool" : "fora do seu plano") + "</small>";
      $('[data-resumo="' + b.k + '"]').innerHTML = texto(b.resumo, c) + ' <span class="seta"></span>';
      $('[data-formula="' + b.k + '"]').innerHTML = b.formula(c);
      $('[data-req="' + b.k + '"]').innerHTML = b.requisitos(c);
      var det = alvo.closest("details");
      var tres = $('[data-tres="' + b.k + '"]'), extra = $('[data-extra="' + b.k + '"]');
      if (!det.open) return;
      if (!ligado || trocado) {
        tres.innerHTML = "";
        if (trocado) { extra.textContent = "Com o pool ligado, este bônus sai da conta: o pool fica no lugar de carreira, liderança e conquistas."; return; }
        var v = valorDo(b, simularCom(function (cfg) { definirEm(cfg, b.liga, true); }));
        extra.textContent = "Desligado no seu plano. Ligado com estas regras, " + (b.modulo ? "a assinatura renderia " : "pagaria ") + brl(v) + " no mês " + estado.mes +
          (b.k === "pool" ? ", e carreira, liderança e conquistas sairiam da conta." : ".");
        return;
      }
      if (b.modulo) {
        tres.innerHTML = "<div><span>Assinantes no mês " + estado.mes + "</span><strong>" + int(m.prime) + "</strong></div><div><span>Receita no mês</span><strong>" + brl(m.receita.prime) + "</strong></div><div><span>Receita no ano</span><strong>" + brl(ano) + "</strong></div>";
      } else {
        var x = m.bonus[b.k];
        tres.innerHTML = "<div><span>Potencial (tabela cheia)</span><strong>" + brl(x.potencial) + "</strong></div><div><span>Elegível (há quem receba)</span><strong>" + brl(x.elegivel) + "</strong></div><div><span>Projetado para pagamento</span><strong>" + brl(x.projetado) + "</strong></div>";
      }
      var s = sensibilidade(b), linhas = [];
      if (!b.modulo && m.bonus[b.k].faixa && Math.abs(m.bonus[b.k].faixa[1] - m.bonus[b.k].faixa[0]) > 1) linhas.push("Faixa estimada: " + brl(m.bonus[b.k].faixa[0]) + " a " + brl(m.bonus[b.k].faixa[1]) + ".");
      linhas.push("No ano: " + brl(ano) + ".");
      linhas.push("Com " + texto(b.sens.rot, c) + ": " + (s[0] >= 0 ? "+" : "−") + brl(Math.abs(s[0])) + " " + s[1] + " no mês " + estado.mes + ".");
      if (b.extra) linhas.push(b.extra(m));
      extra.innerHTML = linhas.join(" ");
    });
  }

  // ---------------------------------------------------------- seu plano
  // Cada bloco: o nome que o mercado usa, o que ele faz, a ficha de uma linha
  // (que aparece fechada e no resumo) e os campos. `liga` = chave liga/desliga.
  function corpoAdesao(c) {
    var o = c.adesao.opcoes;
    return '<div class="sim-grid sim-g3">' + o.map(function (k, i) {
      return '<div class="sim-kit"><div class="sim-kit-cab"><strong>Kit ' + (i + 1) + "</strong>" +
        (o.length > 1 ? '<button type="button" class="sim-mini" data-acao="tirar" data-lista="adesao.opcoes" data-i="' + i + '" aria-label="Tirar o kit ' + (i + 1) + '">✕</button>' : "") + "</div>" +
        campoPrecoKit("adesao.opcoes." + i, "Preço do kit", "Entra no caixa.") +
        campo("adesao.opcoes." + i + ".pb", "Pontos que o kit paga", { un: "PB", semReais: true, ajuda: "Base do bônus de início." }) +
        campo("adesao.opcoes." + i + ".peso", "Quem escolhe este kit", { un: "% das adesões", min: 0 }) + "</div>";
    }).join("") + "</div>" +
      '<div class="sim-mini-acoes"><button type="button" class="sim-mini" data-acao="mais" data-lista="adesao.opcoes"' + (o.length >= LIM.kits ? " disabled" : "") + ">+ kit</button>" +
      '<span class="sim-aviso" style="margin:0">Até ' + LIM.kits + " kits. As proporções se ajustam para somar 100%. O preço entra no caixa; os pontos são a base do bônus de início.</span></div>" +
      '<div style="margin-top:14px">' + campo("adesao.promo.ligada", "Campanha de entrada promocional", { tipo: "check", ajuda: "Com início e fim: não vira mínimo permanente." }) + "</div>" +
      '<div class="sim-grid sim-g4" style="margin-top:8px">' +
      campoPrecoKit("adesao.promo", "Preço na campanha", "") + campo("adesao.promo.pb", "Pontos da campanha", { un: "PB", semReais: true }) + campo("adesao.promo.inicio", "Do mês", { min: 1, max: 12, step: 1 }) + campo("adesao.promo.fim", "Até o mês", { min: 1, max: 12, step: 1 }) + "</div>";
  }
  // preco do kit: sem preco proprio mostra PB x preco do ponto; digitou, fica proprio
  function campoPrecoKit(base, rotulo, ajudaTxt) {
    var k = obter(base), proprio = k && k.preco != null && k.preco !== "";
    return campo(base + ".preco", rotulo, { un: "R$", ajuda: ajudaTxt, valor: SIM.precoKit(k, estado.cfg), kitPreco: !proprio });
  }
  function renderPrecosKit() {
    $$("[data-kit-preco]").forEach(function (el) {
      if (el === document.activeElement) return;
      var base = el.dataset.path.replace(/\.preco$/, ""), k = obter(base);
      if (k && (k.preco == null || k.preco === "")) el.value = fmtMoeda(SIM.precoKit(k, estado.cfg), 2);
    });
  }
  var ROT_TIT = { meta: "meta em pontos", vml: "VML em pontos", linhas: "linhas mínimas", taxa: "taxa de carreira em %" };
  function corpoTitulos(c) {
    var n = c.titulos.length;
    return '<div class="sim-tabela-wrap"><table class="sim-tabela sim-tabela-edit" style="min-width:600px"><thead><tr><th>Título</th><th>Meta (pontos)</th><th>VML (pontos)</th><th>Linhas</th><th>Carreira (%)</th><th><span class="sim-sr">Tirar</span></th></tr></thead><tbody>' +
      c.titulos.map(function (t, i) {
        return '<tr><td><span class="sim-cor" style="background:' + corTitulo(i) + '"></span> <input class="sim-in" data-texto="1" data-estrutural="change" data-path="titulos.' + i + '.nome" value="' + esc(t.nome) + '" maxlength="30" aria-label="Nome do título ' + (i + 1) + '"></td>' +
          ["meta", "vml", "linhas", "taxa"].map(function (f) {
            return "<td>" + inNum("titulos." + i + "." + f, t[f], f === "linhas" ? 0 : 2, ' aria-label="' + esc(t.nome) + ", " + ROT_TIT[f] + '"').replace('class="sim-in"', 'class="sim-in curto"') + "</td>";
          }).join("") +
          "<td>" + (n > 1 ? '<button type="button" class="sim-mini" data-acao="tirar" data-lista="titulos" data-i="' + i + '" aria-label="Tirar o título ' + esc(t.nome) + '">✕</button>' : "") + "</td></tr>";
      }).join("") + "</tbody></table></div>" +
      '<div class="sim-mini-acoes"><button type="button" class="sim-mini" data-acao="mais" data-lista="titulos"' + (n >= LIM.titulos ? " disabled" : "") + ">+ título</button>" +
      '<span class="sim-aviso" style="margin:0">Até ' + LIM.titulos + " títulos, do menor para o maior. VML é o máximo que uma única linha conta para a meta; linhas é o mínimo de linhas com volume.</span></div>";
  }
  var BLOCOS = [
    // 02/12/2026: o ponto e a regua de tudo (kits, ativacao, metas e base dos
    // bonus) — vem antes de qualquer regra, aberto
    { grupo: "Pontos (PB)", itens: [
      { k: "pontos", tit: "Valor do ponto (PB)", abertoPadrao: true,
        svd: "No Plano SVD: 1 PB = R$ 1,00 nos bônus.",
        desc: "Tudo no plano é medido em pontos (o plano chama de PB): kits, ativação, metas e bônus. Aqui você diz quanto um ponto vale.",
        ficha: function (c) { return "1 PB = " + brl2(c.economia.valorPB) + " nos bônus"; },
        // usuario, 02/12: "aqui poderia so ser o valor de PB.. complicou demais 4
        // informacoes" — o resto fica em "Mais opcoes do ponto", fechado
        corpo: function () {
          return '<div class="sim-grid sim-g2">' +
            campo("economia.valorPB", "Valor do PB", { un: "R$", step: 0.01, min: 0, ajuda: "Quanto 1 ponto paga nos bônus." }) + "</div>" +
            '<p class="sim-pontos-ex" id="pl-pontos-ex"></p>' +
            '<details class="sim-pontos-mais"' + (estado.pontosMais ? " open" : "") + "><summary>Mais opções do ponto</summary>" +
            '<div class="sim-grid sim-g3" style="margin-top:12px">' +
            campo("economia.reaisPorPB", "Preço de 1 PB no pedido", { un: "R$", step: 0.01, min: 0.01, ajuda: "Kit de 100 PB = 100 × este valor." }) +
            campo("pbBonifSobreQual.adesao", "Pontos do kit que pagam bônus", { un: "%", min: 0, max: 100 }) +
            campo("pbBonifSobreQual.recompra", "Pontos das compras do mês que pagam bônus", { un: "%", min: 0, max: 100 }) +
            "</div></details>";
        } }
    ] },
    { grupo: "Entrada e ativação", itens: [
      { k: "adesao", tit: "Adesão (kit de entrada)", svd: "No Plano SVD: kits de R$ 240 (80 pontos) e R$ 300 (100 pontos), meio a meio.",
        desc: "O que o consultor compra para entrar. O preço entra no caixa; os pontos do kit são a base do bônus de início.",
        ficha: function (c) { var o = c.adesao.opcoes.map(function (x) { return brl(SIM.precoKit(x, c)) + " (" + int(x.pb) + " pts)"; }); return (o.length === 1 ? "Kit de " : "Kits de ") + (o.length > 1 ? o.slice(0, -1).join(", ") + " ou " + o[o.length - 1] : o[0]) + (c.adesao.promo.ligada ? " · campanha de " + brl(SIM.precoKit(c.adesao.promo, c)) : ""); },
        corpo: corpoAdesao },
      { k: "ativacao", tit: "Ativação mensal", svd: "No Plano SVD: R$ 150 (50 pontos) libera 5 níveis e R$ 195 (65 pontos) libera os 10.",
        desc: "A compra mínima do mês para receber. A maior compra única define até que nível a pessoa recebe; pedidos separados não se somam.",
        ficha: function (c) { return regraAtivacao(c) + (c.ativacao.compressao ? " · com compressão" : " · sem compressão"); },
        corpo: function () {
          return '<div class="sim-grid sim-g4">' + campo("ativacao.pbCinco", "Compra mínima pra ficar ativo", { un: "PB", ajuda: "Libera só os primeiros níveis." }) +
            campo("ativacao.niveisCinco", "Níveis que ela libera", { min: 1, max: LIM.niveis, step: 1 }) +
            campo("ativacao.pbDez", "Compra que libera todos os níveis", { un: "PB" }) +
            campo("ativacao.diaCorte", "Dia de corte do mês", { min: 1, max: 31, step: 1 }) + "</div>" +
            campo("ativacao.compressao", "Compressão de inativos: o inativo é pulado e o valor sobe para o próximo ativo", { tipo: "check" });
        } }
    ] },
    { grupo: "Bônus sobre a rede", itens: [
      { k: "inicio", liga: "bonus.inicio.ligado", bonus: true, tit: "Bônus de início (indicação)", svd: "No Plano SVD: SVD Início, 10 níveis, soma 85%.",
        desc: "Pago quando alguém da rede entra, sobre o volume do kit. Com um nível só, é o bônus de indicação direta.",
        ficha: function (c) { var n = c.bonus.inicio.niveis; return n.length + (n.length === 1 ? " nível: " : " níveis: ") + listaPct(n) + (n.length > 1 ? " (soma " + pct(soma(n)) + ")" : ""); },
        corpo: function () { return tabelaNiveis("bonus.inicio.niveis", "Nível", "níveis", LIM.niveis) + campo("bonus.inicio.exigeAtivacao", "Quem recebe precisa estar ativo, com a profundidade liberada pela ativação", { tipo: "check" }); } },
      { k: "rede", liga: "bonus.rede.ligado", bonus: true, tit: "Unilevel", svd: "No Plano SVD: SVD Rede, 10 níveis, soma 50%.",
        desc: "Pago todo mês sobre ativação, recompra e renovação da rede, nível a nível, sem limite de largura.",
        ficha: function (c) { var n = c.bonus.rede.niveis; return n.length + (n.length === 1 ? " nível: " : " níveis: ") + listaPct(n) + (n.length > 1 ? " (soma " + pct(soma(n)) + ")" : ""); },
        corpo: function () { return tabelaNiveis("bonus.rede.niveis", "Nível", "níveis", LIM.niveis) + campo("bonus.rede.exigeAtivacao", "Quem recebe precisa estar ativo, com a profundidade liberada pela ativação", { tipo: "check" }); } }
    ] },
    { grupo: "Carreira e liderança", itens: [
      { k: "titulos", tit: "Títulos (graduações)", svd: "No Plano SVD: 8 títulos, de Bronze a Imperial Elite.",
        desc: "A escada de carreira. A meta soma o volume da pessoa e o da rede no mês, com cada linha contando até o VML do título.",
        ficha: function (c) { var t = c.titulos, u = t[t.length - 1]; return t.length + (t.length === 1 ? " título: " : " títulos, de ") + esc(t[0].nome) + " (" + int(t[0].meta) + " pts)" + (t.length > 1 ? " a " + esc(u.nome) + " (" + int(u.meta) + " pts)" : ""); },
        corpo: corpoTitulos },
      { k: "carreira", liga: "bonus.carreira.ligado", bonus: true, tit: "Bônus de carreira (diferencial)", svd: "No Plano SVD: SVD Carreira, de 4% a 15%.",
        desc: "Quem tem título maior recebe a diferença de taxa sobre o volume de baixo.",
        ficha: function (c) { var tx = c.titulos.map(function (t) { return +t.taxa || 0; }); return "diferencial de " + pct(Math.min.apply(null, tx)) + " a " + pct(Math.max.apply(null, tx)) + " por título"; },
        corpo: function () { return '<p class="sim-aviso" style="margin:0">A taxa de cada título fica na tabela do bloco <button type="button" class="sim-link" data-abrir="titulos">Títulos</button>.</p>'; } },
      { k: "lideranca", liga: "bonus.lideranca.ligado", bonus: true, tit: "Bônus de liderança (gerações)", svd: "No Plano SVD: SVD Liderança, 4 gerações.",
        desc: "Paga sobre o volume de outros líderes da linha, de líder em líder. Geração não é nível da árvore.",
        ficha: function (c) { var g = c.bonus.lideranca.geracoes; return g.length + (g.length === 1 ? " geração: " : " gerações: ") + listaPct(g) + " · líder a partir de " + nomeTit(c.bonus.lideranca.tituloLider); },
        corpo: function () { return tabelaNiveis("bonus.lideranca.geracoes", "Geração", "gerações", LIM.geracoes) + '<div class="sim-grid sim-g3">' + campo("bonus.lideranca.tituloLider", "Líder a partir do título", { tipo: "select", opcoes: opcoesTitulos(), estrutural: "change" }) + "</div>"; } },
      { k: "conquistas", liga: "bonus.conquistas.ligado", bonus: true, tit: "Fundo de conquistas", svd: "No Plano SVD: SVD Conquistas, fundo de 5%.",
        desc: "Um fundo dividido entre quem chega aos títulos de cima. Sem ninguém qualificado, o fundo fica retido.",
        ficha: function (c) { return "fundo de " + pct(c.bonus.conquistas.fundo) + " para " + nomeTit(c.bonus.conquistas.tituloMinimo) + " ou acima"; },
        corpo: function () { return '<div class="sim-grid sim-g3">' + campo("bonus.conquistas.fundo", "Fundo", { un: "% dos pontos" }) + campo("bonus.conquistas.tituloMinimo", "Faixa inicial", { tipo: "select", opcoes: opcoesTitulos(), estrutural: "change" }) + "</div>"; } },
      { k: "pool", liga: "bonus.pool.cenarioAlternativo", bonus: true, tit: "Pool", svd: "No Plano SVD: SVD Pool, em estudo.",
        desc: "Um fundo único no lugar de carreira, liderança e conquistas: ligado, os três saem da conta.",
        ficha: function (c) { return "fundo de " + pct(c.bonus.pool.fundo) + " · substitui carreira, liderança e conquistas"; },
        corpo: function () { return '<div class="sim-grid sim-g3">' + campo("bonus.pool.fundo", "Fundo do pool", { un: "% dos pontos" }) + '</div><p class="sim-alerta">O simulador mostra só o tamanho do fundo: a regra de divisão entre as pessoas não entra na projeção, então não há renda individual.</p>'; } }
    ] },
    { grupo: "Vendas ao cliente", itens: [
      { k: "link", liga: "bonus.link.ligado", bonus: true, tit: "Comissão do link (loja do consultor)", svd: "No Plano SVD: SVD Link, 25%.",
        desc: "O cliente compra pela loja do consultor, e o consultor recebe em reais, fora da base de pontos.",
        ficha: function (c) { return pct(c.bonus.link.taxa) + " do valor " + (c.digital.base === "tabela" ? "de tabela" : "pago") + " · cupom até " + pct(c.digital.cupomTeto); },
        corpo: function () {
          return '<div class="sim-grid sim-g3">' + campo("bonus.link.taxa", "Comissão do titular", { un: "%" }) + campo("digital.cupomTeto", "Teto do cupom do cliente", { un: "%" }) +
            campo("digital.base", "Base da comissão", { tipo: "select", texto: true, opcoes: [["pago", "Valor pago pelo cliente"], ["tabela", "Valor de tabela"]] }) + "</div>";
        } },
      { k: "liderancaDigital", liga: "bonus.liderancaDigital.ligado", bonus: true, tit: "Liderança digital", svd: "No Plano SVD: SVD Liderança Digital, 5%.",
        desc: "O patrocinador de quem vendeu pelo link também recebe, em reais.",
        ficha: function (c) { return pct(c.bonus.liderancaDigital.taxa) + " para o patrocinador de quem vendeu"; },
        corpo: function () { return '<div class="sim-grid sim-g3">' + campo("bonus.liderancaDigital.taxa", "Comissão do patrocinador", { un: "%" }) + "</div>"; } },
      { k: "prime", liga: "bonus.prime.ligado", bonus: true, tit: "Assinatura (clube)", svd: "No Plano SVD: SVD Prime, opcional e desligado.",
        desc: "Mensalidade com benefícios para o consultor. Gera receita e volume para a rede.",
        ficha: function (c) { var p = c.bonus.prime; return brl2(p.preco) + " por mês · " + pct(p.adesao) + " dos consultores assinam"; },
        corpo: function () {
          return '<div class="sim-grid sim-g3">' + campo("bonus.prime.preco", "Preço mensal", { un: "R$" }) + campo("bonus.prime.adesao", "Consultores que assinam", { un: "%" }) +
            campo("bonus.prime.pbQual", "Pontos pra meta", { un: "PB", semReais: true }) + campo("bonus.prime.pbBonif", "Pontos que pagam bônus", { un: "PB", semReais: true }) + campo("bonus.prime.margem", "Margem bruta", { un: "%" }) +
            campo("bonus.prime.beneficios", "Benefícios", { tipo: "texto" }) + "</div>";
        } }
    ] }
  ];
  function cadaBloco(fn) { BLOCOS.forEach(function (g) { g.itens.forEach(fn); }); }
  function blocoLigado(b) { return b.liga ? !!obter(b.liga) : true; }
  function fichaTexto(b) {
    var c = estado.cfg;
    if (!blocoLigado(b)) return "Fora do seu plano";
    if (trocadoPeloPool(b.k, c)) return "Substituído pelo pool";
    return b.ficha(c);
  }
  function nomePadrao(k) { return SIM.nomeBonus(Object.assign({}, estado.cfg, { nomes: {} }), k); }
  function htmlBloco(b) {
    var c = estado.cfg, ligado = blocoLigado(b), aberto = estado.abertos[b.k] !== undefined ? !!estado.abertos[b.k] : !!b.abertoPadrao;
    var apagado = !ligado || trocadoPeloPool(b.k, c);
    var chave = b.liga
      ? '<label class="sim-switch"><input type="checkbox" role="switch" data-path="' + b.liga + '" data-estrutural="1"' + (ligado ? " checked" : "") + ' aria-label="' + esc(b.tit) + ' no meu plano"><span aria-hidden="true"></span></label>'
      : '<span class="sim-regra" title="Regra do plano: sempre presente">regra</span>';
    var apelido = b.bonus && c.nomes[b.k] && String(c.nomes[b.k]).trim() ? ' <em>· ' + esc(c.nomes[b.k]) + "</em>" : "";
    return '<div class="sim-bloco' + (apagado ? " desligado" : "") + '" id="bloco-' + b.k + '" data-bloco="' + b.k + '">' +
      '<div class="cab">' + chave +
      '<button type="button" class="abre" data-bloco-abre="' + b.k + '" aria-expanded="' + aberto + '" aria-controls="bc-' + b.k + '">' +
      '<span class="tit">' + (COR[b.k] ? '<span class="sim-cor" style="background:' + COR[b.k] + '"></span>' : "") + esc(b.tit) + apelido + "</span>" +
      '<span class="sub" data-ficha="' + b.k + '">' + fichaTexto(b) + "</span></button>" + ajudaQ("bloco." + b.k, b.tit) + "</div>" +
      '<div class="corpo" id="bc-' + b.k + '"' + (aberto ? "" : " hidden") + ">" +
      '<p class="desc">' + b.desc + ' <span class="svd">' + b.svd + "</span></p>" +
      (b.bonus ? '<div class="sim-grid sim-g3">' + campo("nomes." + b.k, "Nome no seu plano", { tipo: "texto", max: 40, placeholder: nomePadrao(b.k), estrutural: "change" }) + "</div>" : "") +
      b.corpo(c) + "</div></div>";
  }
  function montarPlano() {
    $("#pl-blocos").innerHTML = BLOCOS.map(function (g) {
      return '<div class="sim-grupo"><p class="sim-grupo-tit">' + g.grupo + "</p>" + g.itens.map(htmlBloco).join("") + "</div>";
    }).join("");
    renderSomas();
  }
  function montarModelos() {
    var c = estado.cfg;
    $("#pl-modelos").innerHTML = Object.keys(SIM.MODELOS).map(function (k) {
      var m = SIM.MODELOS[k];
      return '<button type="button" class="sim-modelo" data-modelo="' + k + '" aria-pressed="' + (c.modelo === k) + '"><strong>' + esc(m.nome) + "</strong><span>" + esc(m.resumo) + "</span></button>";
    }).join("");
  }
  function trocarModelo(k) {
    var mudou = SIM.planoMudou(estado.cfg);
    if (estado.cfg.modelo === k && !mudou) return;
    if (mudou && !window.confirm("Trocar de modelo desfaz as mudanças que você fez nas regras do plano. A rede e os custos continuam como estão. Trocar?")) return;
    estado.cfg = SIM.aplicarModelo(estado.cfg, k);
    estado.abertos = {};
    evento("simulador_modelo", { modelo: k });
    marcarUso();
    montarModelos(); remontar(); agendar();
    aviso("Modelo " + SIM.MODELOS[k].nome + " aplicado. Agora ajuste bloco a bloco.");
  }
  function limiteDe(path) {
    return path === "titulos" ? LIM.titulos : path === "adesao.opcoes" ? LIM.kits : path === "bonus.lideranca.geracoes" ? LIM.geracoes : LIM.niveis;
  }
  function novoItem(path, arr) {
    var u = arr[arr.length - 1];
    if (path === "titulos") return { nome: "Título " + (arr.length + 1), meta: Math.round((+u.meta || 1000) * 2), vml: Math.round((+u.vml || 500) * 2), linhas: +u.linhas || 0, taxa: (+u.taxa || 0) + 1 };
    if (path === "adesao.opcoes") return { pb: (+u.pb || 0) + 20, peso: 25 };
    return +u || 0;
  }
  function acaoLista(btn) {
    var path = btn.dataset.lista, arr = obter(path), acao = btn.dataset.acao, i = +btn.dataset.i;
    if (acao === "mais" && arr.length < limiteDe(path)) arr.push(novoItem(path, arr));
    else if (acao === "menos" && arr.length > 1) { i = arr.length - 1; arr.pop(); }
    else if (acao === "tirar" && arr.length > 1) arr.splice(i, 1);
    else return;
    // tirar um titulo do meio nao pode mudar o titulo de lider e a faixa de conquistas
    if (path === "titulos" && acao !== "mais") {
      var B = estado.cfg.bonus;
      if (B.lideranca.tituloLider > i) B.lideranca.tituloLider--;
      if (B.conquistas.tituloMinimo > i) B.conquistas.tituloMinimo--;
    }
    marcarUso(); remontar(); agendar();
  }
  function abrirBloco(k) {
    estado.abertos[k] = true;
    montarPlano();
    var el = $("#bloco-" + k);
    if (el) { el.scrollIntoView({ block: "start", behavior: "smooth" }); var b = $(".abre", el); if (b) b.focus({ preventScroll: true }); }
  }
  // remonta os blocos depois de mudanca de estrutura, devolvendo o foco
  function remontar() {
    var f = document.activeElement, sel = null, dentro = f && f.closest ? f.closest("#pl-blocos, #b-lista") : null;
    if (dentro && f.dataset) {
      if (f.dataset.path) sel = '[data-path="' + f.dataset.path + '"]';
      else if (f.dataset.acao) sel = '[data-acao="' + f.dataset.acao + '"][data-lista="' + f.dataset.lista + '"]' + (f.dataset.i ? '[data-i="' + Math.min(+f.dataset.i, obter(f.dataset.lista).length - 1) + '"]' : "");
      else if (f.dataset.blocoAbre) sel = '[data-bloco-abre="' + f.dataset.blocoAbre + '"]';
    }
    SIM.normalizar(estado.cfg);
    montarPlano(); montarBonus();
    if (sel) {
      var n = $(sel, dentro.id === "b-lista" ? $("#b-lista") : $("#pl-blocos"));
      if (n && !n.disabled) n.focus({ preventScroll: true });
      else if (f.dataset.lista) { var alt = $('[data-lista="' + f.dataset.lista + '"]:not([disabled])', $("#pl-blocos")); if (alt) alt.focus({ preventScroll: true }); }
    }
  }
  function renderFichas() {
    cadaBloco(function (b) { var el = $('[data-ficha="' + b.k + '"]'); if (el) el.innerHTML = fichaTexto(b); });
    renderSomas();
  }
  function renderResumoPlano() {
    var c = estado.cfg, m = SIM.MODELOS[c.modelo] || SIM.MODELOS.svd, mudou = SIM.planoMudou(c);
    $("#pl-nome").textContent = (c.nomePlano || "").trim() || "Meu plano";
    $("#pl-base").textContent = "A partir do modelo " + m.nome + (mudou ? ", com as suas mudanças." : ", sem mudanças.");
    $$("[data-modelo]").forEach(function (b) { b.setAttribute("aria-pressed", String(b.dataset.modelo === c.modelo)); });
    var tr = SIM.tetoPorPedido(c, "recompra"), ta = SIM.tetoPorPedido(c, "adesao");
    function linhaTeto(rot, t) {
      return '<div class="sim-teto-linha"><span>' + rot + " de 100 pontos (" + brl(t.pago) + ")</span><strong>até " + brl2(t.total) + "</strong><small>" + pct(t.pct) + " do valor pago" +
        (t.itens.length ? ": " + t.itens.map(function (i) { return esc(nome(i.k)) + " " + brl2(i.valor); }).join(" · ") : "") + "</small></div>";
    }
    $("#pl-teto").innerHTML = linhaTeto("Adesão", ta) + linhaTeto("Recompra", tr) +
      (tr.binario ? '<p class="sim-aviso" style="margin-top:4px">O binário fica fora desta conta: cada pedido conta na perna de todos os de cima, e o limite é o teto ' + (c.bonus.binario.teto > 0 ? "de " + brl(c.bonus.binario.teto) + " " : "") + "por consultor.</p>" : "");
    var tem = [], fora = [];
    cadaBloco(function (b) {
      var rot = b.bonus ? nome(b.k) : b.tit;
      if (blocoLigado(b) && !trocadoPeloPool(b.k, c)) tem.push("<li><strong>" + esc(rot) + "</strong><span>" + b.ficha(c) + "</span></li>");
      else if (b.bonus) fora.push(esc(rot));
    });
    $("#pl-ficha").innerHTML = tem.join("");
    $("#pl-fora").innerHTML = fora.length ? "Fora do plano: " + fora.join(", ") + "." : "";
    var r = atual(), v = SIM.veredito(r), box = $("#pl-result");
    box.className = "sim-veredito mini " + v.nivel;
    box.innerHTML = '<p class="sim-aviso" style="margin:0">Mês 12 · cenário ' + NOME_CENARIO[estado.cenario] + '</p><div class="tit"><span aria-hidden="true">' + ICONE[v.nivel] + "</span>" + TEXTO_VEREDITO[v.nivel][0] + "</div>" +
      "<p>Os bônus somam " + pct(v.payout) + " do faturamento e, depois de produto, impostos, frete e operação, " + (v.sobra >= 0 ? "sobram " + pct(v.sobra) + "." : "faltam " + pct(-v.sobra) + ".") + "</p>";
  }

  // ------------------------------------------------------------ sua rede
  function gruposRede() {
    var a = estado.cfg.ativacao, cinco = a.niveisCinco === 1 ? "o 1º nível" : "os primeiros " + a.niveisCinco + " níveis", rpC = estado.cfg.economia.reaisPorPB;
    return [
      ["Como a rede começa", [
        ["operacao.consultoresIniciais", "Consultores iniciais", { step: 1, min: 1 }],
        ["operacao.linhasFundadoras", "Linhas fundadoras", { step: 1, min: 1, ajuda: "Quantas redes independentes começam a operação." }],
        ["operacao.largura", "Indicados ativos por consultor", { step: 0.1, min: 1.2, ajuda: "Quanto maior, mais larga e rasa a rede." }]]],
      ["Como ela cresce", [
        ["operacao.novosCadastros", "Novos cadastros por mês", { step: 1, min: 0 }],
        ["operacao.crescimentoCadastros", "Crescimento dos cadastros", { un: "% ao mês" }],
        ["operacao.tetoCadastros", "Teto de cadastros por mês", { step: 1, ajuda: "A rede não cresce para sempre." }],
        ["operacao.conversao", "Cadastros que pagam a adesão", { un: "%" }],
        ["operacao.perdaMensal", "Perda mensal de consultores", { un: "%" }],
        ["operacao.renovacao", "Renovação anual dos iniciais", { un: "%" }],
        ["operacao.pbRenovacao", "Valor da renovação anual", { emReais: true }]]],
      ["O que os consultores compram", [
        ["operacao.ativacaoDez", "Fazem a compra que libera tudo", { un: "% dos consultores", ajuda: "Compra única de " + brl(a.pbDez * rpC) + " (" + int(a.pbDez) + " pontos) ou mais." }],
        ["operacao.ativacaoCinco", "Fazem só a compra mínima", { un: "% dos consultores", ajuda: "De " + brl(a.pbCinco * rpC) + " a " + brl(Math.max(a.pbCinco, a.pbDez - 1) * rpC) + ": libera " + cinco + "." }],
        ["operacao.pbMedioDez", "Compra média de quem libera tudo", { emReais: true }],
        ["operacao.pbMedioCinco", "Compra média de quem faz a mínima", { emReais: true }],
        ["operacao.recompraExtra", "Consultores com pedido extra no mês", { un: "%", ajuda: "Pedido separado: soma pontos, não libera nível." }],
        ["operacao.pbRecompraExtra", "Valor do pedido extra", { emReais: true }]]],
      ["Clientes e vendas pelo link", [
        ["operacao.consumidores", "Clientes por consultor", { step: 0.1 }],
        ["operacao.pedidosConsumidor", "Pedidos por cliente por mês", { step: 0.05 }],
        ["operacao.ticketDigital", "Ticket da venda digital", { un: "R$, preço ao cliente" }],
        ["operacao.consumidorInteligente", "Clientes como consumidor inteligente", { un: "%" }],
        ["operacao.usoCupom", "Pedidos com cupom", { un: "%" }],
        ["operacao.cupomMedio", "Cupom médio", { un: "%", ajuda: "Limitado ao teto do cupom." }]]],
      ["Produto e custo", [
        ["descontos.adesao", "Desconto na adesão e renovação", { un: "%" }],
        ["descontos.recompra", "Desconto na recompra (12 meses)", { un: "%" }],
        ["descontos.consumidorInteligente", "Desconto do consumidor inteligente", { un: "%" }],
        ["cmv", "Custo do produto", { un: "% do preço ao cliente" }]]],
      ["Custos da empresa", [
        ["operacao.impostos", "Impostos", { un: "% do faturamento" }],
        ["operacao.freteValor", "Frete subsidiado por pedido", { un: "R$" }],
        ["operacao.freteParcela", "Pedidos com frete subsidiado", { un: "%" }],
        ["operacao.cac", "Aquisição por novo cadastro", { un: "R$" }],
        ["operacao.operacaoVariavel", "Operação variável", { un: "% do faturamento", ajuda: "Gateway, embalagem, atendimento." }],
        ["operacao.custoFixo", "Custo fixo mensal", { un: "R$", casas: 0 }],
        ["operacao.investimento", "Investimento inicial", { un: "R$", casas: 0 }]]]
    ];
  }
  function montarPremissas() {
    $("#p-grupos").innerHTML = gruposRede().map(function (g) {
      return '<div class="sim-card"><h3>' + g[0] + '</h3><div class="sim-grid sim-g2" style="margin-top:12px">' +
        g[1].map(function (f) { return campo(f[0], f[1], f[2]); }).join("") + "</div>" +
        (g[0] === "Produto e custo" ? '<p class="sim-aviso" id="p-margens"></p><p class="sim-aviso">O valor do ponto (PB) fica no passo 1, Regras do plano.</p>' : "") + "</div>";
    }).join("");
    montarCenarios();
    renderMargens();
  }
  // --------------------------------------------- ajustar os cenarios (modal)
  var MULTIPLICA_OP = { novosCadastros: 1, crescimentoCadastros: 1, consumidores: 1 };
  // unidade de cada premissa, igual no Base e nos cenarios
  var UN_CEN = { novosCadastros: ["por mês", 0], crescimentoCadastros: ["% ao mês", 1], consumidores: ["por consultor", 1], pedidosConsumidor: ["por mês", 2] };
  function unCen(k) { return UN_CEN[k] || ["%", 1]; }
  function fmtCen(k, v) { return new Intl.NumberFormat("pt-BR", { maximumFractionDigits: unCen(k)[1] }).format(+v || 0); }
  function campoCen(k, rot, valor, c) {
    var u = unCen(k)[0];
    return '<span class="sim-cen-campo' + (c ? "" : " fixo") + '">' +
      (c ? '<input class="sim-in" type="text" inputmode="decimal" autocomplete="off" data-cen="' + c + "|" + k + '" value="' + fmtCen(k, valor) + '" aria-label="' + rot + ": " + esc(rotuloOp(k)) + ", em " + u + '">'
         : '<output aria-label="Base: ' + esc(rotuloOp(k)) + '">' + fmtCen(k, valor) + "</output>") +
      "<i>" + u + "</i></span>";
  }
  function montarCenarios() {
    var el = $("#p-cenarios"), cfg = estado.cfg;
    if (!el) return;
    var ops = { conservador: SIM.operacaoDoCenario(cfg, "conservador"), expansao: SIM.operacaoDoCenario(cfg, "expansao") };
    el.innerHTML = Object.keys(cfg.cenarios.conservador).map(function (k) {
      return '<div class="sim-cen-linha"><div class="nome"><strong>' + esc(rotuloOp(k)) + ajudaQ("cenarios.conservador." + k, rotuloOp(k)) + "</strong></div>" +
        '<label class="cel"><span class="rot">Conservador</span>' + campoCen(k, "Conservador", ops.conservador[k], "conservador") + "</label>" +
        '<div class="cel base"><span class="rot">Base</span>' + campoCen(k, "Base", cfg.operacao[k]) + "</div>" +
        '<label class="cel"><span class="rot">Expansão</span>' + campoCen(k, "Expansão", ops.expansao[k], "expansao") + "</label></div>";
    }).join("") + '<p class="sim-aviso">O Base muda em Rede e custos; os cenários acompanham na mesma proporção.</p>';
  }
  // valor digitado -> fator (multiplica) ou diferenca (porcentagem) sobre o Base
  function aoMudarCenario(el) {
    var p = el.dataset.cen.split("|"), c = p[0], k = p[1], base = +estado.cfg.operacao[k];
    var v = parseFloat(String(el.value).replace(/\./g, "").replace(",", "."));
    if (!isFinite(v)) return;
    if (MULTIPLICA_OP[k]) { if (!base) return; estado.cfg.cenarios[c][k] = Math.round(v / base * 10000) / 10000; }
    else estado.cfg.cenarios[c][k] = Math.round((v - base) * 100) / 100;
    marcarUso(); agendar();
  }
  function renderCenariosPrevia() {
    // campo que a pessoa nao esta editando segue o Base (mudou em Rede e custos)
    var cfg = estado.cfg, d = $("#sim-cen-dlg");
    if (!d || d.hidden) return;
    var ops = { conservador: SIM.operacaoDoCenario(cfg, "conservador"), expansao: SIM.operacaoDoCenario(cfg, "expansao") };
    $$("[data-cen]").forEach(function (el) {
      if (el === document.activeElement) return;
      var p = el.dataset.cen.split("|");
      el.value = fmtCen(p[1], ops[p[0]][p[1]]);
    });
  }
  var focoCen = null;
  function abrirCenarios() {
    var d = $("#sim-cen-dlg");
    montarCenarios();
    focoCen = document.activeElement;
    d.hidden = false; document.documentElement.classList.add("sim-dlg-aberto");
    var f = d.querySelector("input"); if (f) f.focus();
    evento("simulador_cenarios_ajustar");
  }
  function fecharCenarios() {
    var d = $("#sim-cen-dlg");
    if (!d || d.hidden) return;
    d.hidden = true; document.documentElement.classList.remove("sim-dlg-aberto");
    if (focoCen && focoCen.focus) try { focoCen.focus(); } catch (e) {}
  }

  function renderMargens() {
    var c = estado.cfg, cmv = c.cmv / 100, el = $("#p-margens");
    if (!el) return;
    var mA = 1 - cmv / (1 - c.descontos.adesao / 100), mR = 1 - cmv / (1 - c.descontos.recompra / 100), mD = 1 - cmv;
    el.innerHTML = "Margem bruta por canal (antes de bônus): adesão " + pct(mA * 100) + " · recompra " + pct(mR * 100) + " · venda ao cliente " + pct(mD * 100) +
      ". Desconto comercial não é bônus: o faturamento já é o valor pago.";
  }
  function renderOperacao() {
    var u = atual().meses[11], e = u.estrutura;
    $("#o-cenario").textContent = "cenário " + NOME_CENARIO[estado.cenario].toLowerCase();
    $("#o-ativos").textContent = int(u.ativos);
    $("#o-niveis").textContent = e.profundidade;
    $("#o-titulos").textContent = int(soma(u.titulos));
    $("#o-texto").textContent = e.linhas + " linhas fundadoras com " + int(e.porLinha) + " consultores cada, " + fDec.format(e.largura) + " indicados ativos por consultor. " +
      int(u.adesoes) + " adesões e " + int(u.saem) + " saídas no mês 12.";
    if (estado.aba === "operacao" && !imprimindo) renderArvore($("#g-arvore-op"), u);
  }

  // -------------------------------------------------------- verificacoes
  function renderVerificacoes() {
    var v = SIM.verificacoes(), ok = v.filter(function (x) { return x.ok; }).length;
    $("#v-resumo").textContent = ok + " de " + v.length + " verificações passaram (Plano SVD, versão " + SIM.VERSAO_ATUAL.replace("svd-", "") + ", e blocos do construtor).";
    $("#v-lista").innerHTML = v.map(function (x) {
      var fmt = function (n) { return Number.isInteger(n) && x.nome.indexOf("PB") >= 0 && x.nome.indexOf("níveis") >= 0 && n <= 15 ? n + " níveis" : (x.nome.indexOf("Desconto") === 0 ? n + "%" : (x.nome.indexOf("volta") >= 0 ? n + " PB" : brl2(n))); };
      return '<li><span class="marca ' + (x.ok ? "ok" : "erro") + '" aria-label="' + (x.ok ? "passou" : "falhou") + '">' + (x.ok ? "✓" : "✕") + "</span><span>" + esc(x.nome) +
        (x.nota ? "<small>" + esc(x.nota) + "</small>" : "") + "</span><span>" + fmt(x.obtido) + "</span></li>";
    }).join("");
  }

  // ------------------------------------------------------- rodape e CTA
  function renderRodape() {
    var r = atual(), v = SIM.veredito(r);
    $("#f-cenario").textContent = NOME_CENARIO[estado.cenario];
    $("#f-payout").textContent = pct(v.payout);
    $("#f-sobra").textContent = pct(v.sobra);
    $("#f-caixa").textContent = compacto(r.total.caixaFinal);
  }
  function atualizarCta() {
    var c = estado.cfg, e = (c.empresa || "").trim(), m = SIM.MODELOS[c.modelo] || SIM.MODELOS.svd;
    var plano = (c.nomePlano || "").trim() || "meu plano";
    var qual = plano + (plano !== m.nome ? ", a partir do modelo " + m.nome : SIM.planoMudou(c) ? ", com mudanças" : "");
    var txt = "Olá! Montei o meu plano no simulador do Sistema Venda Direta (" + qual + ")" +
      (e ? " para a " + e : "") + " e quero conversar sobre colocar esse plano para rodar. Minha simulação: " + linkCompartilhavel();
    $$(".sim-cta-zap").forEach(function (a) { a.href = "https://wa.me/5511994566726?text=" + encodeURIComponent(txt); });
  }

  // --------------------------------------------------------------- geral
  function renderPontos() {
    var el = $("#pl-pontos-ex"), c = estado.cfg;
    if (!el) return;
    var E = c.economia, pago = 100 * E.reaisPorPB;
    var baseR = 100 * c.pbBonifSobreQual.recompra / 100 * E.valorPB, baseA = 100 * c.pbBonifSobreQual.adesao / 100 * E.valorPB;
    el.innerHTML = "Um bônus de 10% sobre um pedido de 100 pontos paga <strong>" + brl2(baseR * 0.1) + "</strong>" +
      (pago > 0 ? " — " + pct(baseR * 0.1 / pago * 100) + " dos " + brl2(pago) + " que o consultor pagou." : ".") +
      (Math.abs(baseA - baseR) > 0.005 ? " No kit, " + brl2(baseA * 0.1) + "." : "");
  }
  function atualizar() {
    calcular();
    salvarRascunho();
    renderCenariosPrevia();
    renderPontos();
    renderPrecosKit();
    renderEquivalencias();
    renderHero(); renderRede(); renderSaude(); renderValoresBonus(); renderMargens(); renderRodape(); atualizarCta(); renderCarreira();
    renderFichas(); renderResumoPlano(); renderOperacao();
  }
  function montarTudo() {
    $$("[data-path]").forEach(function (el) {
      if (el.closest("#b-lista") || el.closest("#p-grupos") || el.closest("#p-cenarios") || el.closest("#pl-blocos")) return;
      var v = obter(el.dataset.path);
      if (el.type === "checkbox") el.checked = !!v;
      else if (el.dataset.num != null) el.value = v == null ? "" : fmtNum(v, +el.dataset.num, true);
      else if (el.dataset.moeda != null && !el.dataset.pts) el.value = fmtMoeda(v, +el.dataset.moeda);
      else if (!el.dataset.pts) el.value = v == null ? "" : v;
    });
    montarModelos(); montarPlano(); montarBonus(); montarPremissas(); renderTitulosEmpresa(); atualizar();
  }
  var ABAS = ["plano", "operacao", "saude", "rede", "bonus", "verificacoes"];
  function abrirAba(a) {
    if (ABAS.indexOf(a) < 0) a = "plano";
    estado.aba = a;
    try { sessionStorage.setItem("svd-sim-aba", a); } catch (e) {}
    $$(".sim-abas [role=tab]").forEach(function (b) { b.setAttribute("aria-selected", String(b.dataset.aba === a)); });
    $$(".sim-painel").forEach(function (p) { p.hidden = p.id !== "aba-" + a; });
    if (a === "operacao") montarPremissas();
    redesenhar();
  }
  function redesenhar() {
    if (!estado.res.base) return;
    if (estado.aba === "rede") { renderArvore($("#g-arvore"), mesSel()); grafBonus($("#g-bonus"), atual().meses); }
    if (estado.aba === "saude") grafCaixa($("#g-caixa"));
    if (estado.aba === "operacao") renderArvore($("#g-arvore-op"), atual().meses[11]);
  }
  var timerTela = null;
  window.addEventListener("resize", function () { if (!imprimindo) { clearTimeout(timerTela); timerTela = setTimeout(redesenhar, 150); } });
  function prepararImpressao() {
    if (!estado.res.base) return;
    imprimindo = true;
    renderArvore($("#g-arvore"), mesSel()); grafBonus($("#g-bonus"), atual().meses); grafCaixa($("#g-caixa"));
  }
  function depoisImpressao() { imprimindo = false; redesenhar(); }
  window.addEventListener("beforeprint", prepararImpressao);
  window.addEventListener("afterprint", depoisImpressao);
  function irPara(aba) {
    abrirAba(aba);
    var nav = $(".sim-abas");
    if (nav) window.scrollTo({ top: nav.getBoundingClientRect().top + window.pageYOffset - 4, behavior: "smooth" });
  }

  function iniciar() {
    carregar();
    // gatilhos no lead (js/simulador-ia.js): modo e o link legivel do plano da hora
    if (window.SVDLEAD) { window.SVDLEAD.modo = "avancado"; window.SVDLEAD.plano = function () { return linkLegivel(); }; }
    // selects de mes
    $$(".sim-mes").forEach(function (s) {
      s.innerHTML = Array.apply(null, Array(12)).map(function (_, i) { return '<option value="' + (i + 1) + '"' + (i === 11 ? " selected" : "") + ">Mês " + (i + 1) + "</option>"; }).join("");
      s.addEventListener("change", function () { estado.mes = +s.value; $$(".sim-mes").forEach(function (o) { o.value = s.value; }); renderRede(); renderValoresBonus(); });
    });
    $$("[data-cenario]").forEach(function (b) {
      b.addEventListener("click", function () { estado.cenario = b.dataset.cenario; evento("simulador_cenario", { cenario: estado.cenario }); atualizar(); });
    });
    $$(".sim-abas [role=tab]").forEach(function (b) {
      b.addEventListener("click", function () { abrirAba(b.dataset.aba); evento("simulador_aba", { aba: b.dataset.aba }); });
    });
    $$("[data-ir]").forEach(function (b) { b.addEventListener("click", function () { irPara(b.dataset.ir); evento("simulador_aba", { aba: b.dataset.ir }); }); });
    $$("[data-tabela]").forEach(function (b) {
      b.addEventListener("click", function () {
        var alvo = $("#" + b.dataset.tabela), abrir = alvo.hidden;
        alvo.hidden = !abrir; b.textContent = abrir ? "Esconder tabela" : "Ver em tabela";
      });
    });
    // seu plano
    $("#pl-modelos").addEventListener("click", function (ev) { var t = ev.target.closest("[data-modelo]"); if (t) trocarModelo(t.dataset.modelo); });
    // "Mais opcoes do ponto" continua aberto quando os blocos remontam
    $("#pl-blocos").addEventListener("toggle", function (ev) { if (ev.target.classList && ev.target.classList.contains("sim-pontos-mais")) estado.pontosMais = ev.target.open; }, true);
    $("#pl-blocos").addEventListener("click", function (ev) {
      var t = ev.target.closest("button");
      if (!t) return;
      if (t.dataset.blocoAbre) {
        var k = t.dataset.blocoAbre, ab = t.getAttribute("aria-expanded") !== "true";
        estado.abertos[k] = ab; t.setAttribute("aria-expanded", String(ab)); $("#bc-" + k).hidden = !ab;
        if (ab) evento("simulador_bloco", { bloco: k });
      } else if (t.dataset.acao) acaoLista(t);
      else if (t.dataset.abrir) abrirBloco(t.dataset.abrir);
    });
    $("#b-lista").addEventListener("click", function (ev) {
      var t = ev.target.closest("[data-editar]");
      if (!t) return;
      ev.preventDefault();
      abrirAba("plano"); abrirBloco(t.dataset.editar);
    });
    // calculadora de carreira
    function linhaCarreira(v) {
      var l = document.createElement("label"); l.className = "sim-campo";
      l.innerHTML = "<span>Linha " + ($$("#c-linhas label").length + 1) + "<small>pontos no mês</small></span>" + comSufixo(inNum("", v, 2), "pts");
      $("#c-linhas").appendChild(l);
    }
    [900, 700, 400].forEach(linhaCarreira);
    $("#c-mais").addEventListener("click", function () { if ($$("#c-linhas label").length < 10) { linhaCarreira(0); renderCarreira(); } });
    $("#c-menos").addEventListener("click", function () { var ls = $$("#c-linhas label"); if (ls.length > 1) { ls[ls.length - 1].remove(); renderCarreira(); } });
    $("#calc-carreira").addEventListener("input", renderCarreira);

    document.addEventListener("click", function (ev) {
      var t = ev.target.closest ? ev.target.closest("[data-salvar], [data-carregar], [data-ia], [data-nova]") : null;
      if (!t) return;
      if (t.hasAttribute("data-nova")) abrirNova();
      else if (t.hasAttribute("data-ia")) abrirIA(); else if (t.hasAttribute("data-salvar")) salvarPlano(); else abrirPlanos();
    });
    // menu de acoes do rodape
    (function () {
      var bt = $("#btn-acoes"), lista = $("#sim-acoes-lista");
      if (!bt || !lista) return;
      function itens() { return Array.prototype.slice.call(lista.querySelectorAll("[role=menuitem]")); }
      function abrir(sim) {
        lista.hidden = !sim; bt.setAttribute("aria-expanded", String(sim));
        if (sim) { var i = itens()[0]; if (i) i.focus(); evento("simulador_acoes"); }
      }
      bt.addEventListener("click", function (ev) { ev.stopPropagation(); abrir(lista.hidden); });
      lista.addEventListener("click", function (ev) { if (ev.target.closest && ev.target.closest("[role=menuitem]")) abrir(false); });
      document.addEventListener("click", function (ev) { if (!lista.hidden && !(ev.target.closest && ev.target.closest(".sim-acoes"))) abrir(false); });
      lista.addEventListener("keydown", function (ev) {
        var l = itens(), i = l.indexOf(document.activeElement);
        if (ev.key === "Escape") { abrir(false); bt.focus(); }
        else if (ev.key === "ArrowDown") { ev.preventDefault(); l[(i + 1) % l.length].focus(); }
        else if (ev.key === "ArrowUp") { ev.preventDefault(); l[(i - 1 + l.length) % l.length].focus(); }
      });
    })();
    // engrenagem dos cenarios
    document.addEventListener("click", function (ev) {
      var t = ev.target.closest ? ev.target.closest("[data-cen-config], [data-cen-fechar], [data-cen-padrao]") : null;
      var d = $("#sim-cen-dlg");
      if (!t) { if (ev.target === d) fecharCenarios(); return; }
      if (t.hasAttribute("data-cen-config")) abrirCenarios();
      else if (t.hasAttribute("data-cen-fechar")) fecharCenarios();
      else {
        estado.cfg.cenarios = JSON.parse(JSON.stringify(SIM.planoPadrao(estado.cfg.versao).cenarios));
        marcarUso(); montarCenarios(); agendar(); aviso("Cenários de volta ao padrão.");
      }
    });
    $("#sim-cen-dlg").addEventListener("keydown", function (ev) { if (ev.key === "Escape") fecharCenarios(); });
    $("#sim-cen-dlg").addEventListener("input", function (ev) { if (ev.target.dataset && ev.target.dataset.cen) aoMudarCenario(ev.target); });
    // saiu do campo: mostra o valor como o simulador entendeu (limite 0-100% etc.)
    $("#sim-cen-dlg").addEventListener("focusout", function (ev) { if (ev.target.dataset && ev.target.dataset.cen) setTimeout(renderCenariosPrevia, 150); });
    // outra aba salvou um plano no guiado: atualiza a contagem
    window.addEventListener("storage", function (ev) { if (ev.key === CHAVE_GUIADO || ev.key === CHAVE_SALVOS) contarPlanos(); });
    $("#btn-link").addEventListener("click", function () {
      var url = linkCompartilhavel();
      history.replaceState(null, "", url);
      (navigator.clipboard ? navigator.clipboard.writeText(url) : Promise.reject()).then(function () { aviso("Link copiado: abre esta simulação com estes parâmetros."); },
        function () { window.prompt("Copie o link da simulação:", url); });
      evento("simulador_link");
      if (window.SVDLEAD && window.SVDLEAD.evento) window.SVDLEAD.evento("compartilhar", { destino: "copiar" });
    });
    $("#btn-restaurar").addEventListener("click", function () {
      estado.cfg = SIM.normalizar(SIM.planoPadrao()); estado.cenario = "base"; estado.abertos = {};
      try { localStorage.removeItem(CHAVE); } catch (e) {}
      history.replaceState(null, "", location.pathname + location.search);
      montarTudo(); aviso("Plano SVD original restaurado.");
    });
    $("#btn-pdf").addEventListener("click", function () {
      var c = estado.cfg, e = (c.empresa || "").trim(), m = SIM.MODELOS[c.modelo] || SIM.MODELOS.svd;
      $("#pdf-plano").textContent = (c.nomePlano || "").trim() || "Meu plano";
      $("#pdf-data").textContent = (e ? e + " · " : "") + "Cenário " + NOME_CENARIO[estado.cenario] + " · modelo " + m.nome + (SIM.planoMudou(c) ? " com mudanças" : "") +
        " · Plano SVD " + SIM.VERSAO_ATUAL.replace("svd-", "") + " · gerado em " + new Date().toLocaleDateString("pt-BR") + " · projeção ilustrativa, não é renda prometida";
      $("#pdf-link").textContent = linkCompartilhavel();
      var fechados = $$("#b-lista details:not([open])");
      fechados.forEach(function (d) { d.open = true; });
      renderValoresBonus();
      $$("[data-tabela]").forEach(function (b) { $("#" + b.dataset.tabela).dataset.antes = $("#" + b.dataset.tabela).hidden ? "1" : ""; $("#" + b.dataset.tabela).hidden = false; });
      evento("simulador_plano_pdf");
      prepararImpressao();
      window.print();
      setTimeout(function () {
        depoisImpressao();
        fechados.forEach(function (d) { d.open = false; });
        $$("[data-tabela]").forEach(function (b) { var t = $("#" + b.dataset.tabela); if (t.dataset.antes) t.hidden = true; });
      }, 600);
    });
    $$(".sim-cta-zap").forEach(function (a) { a.addEventListener("mousedown", atualizarCta); a.addEventListener("focus", atualizarCta); });

    // vagas fixas do "?" na pagina (KPIs, cenarios, rodape)
    $$("[data-ajuda-slot]").forEach(function (s) { s.outerHTML = ajudaQ(s.dataset.ajudaSlot, s.dataset.rot || ""); });
    montarTudo();
    renderVerificacoes();
    contarPlanos();
    var abaSalva = null;
    try { abaSalva = sessionStorage.getItem("svd-sim-aba"); } catch (e) {}
    abrirAba(estado.origemTipo === "p" || estado.origemTipo === "ia" ? "saude" : estado.origemTipo === "w" ? "plano" : abaSalva || "plano");
    if (estado.origem === "link") {
      var ign = estado.iaIgnorados || [];
      aviso(estado.origemTipo === "w" ? "Plano do modo guiado aberto. Agora ajuste as regras."
        : estado.origemTipo === "ia" ? (ign.length ? "Plano do link aberto. Ignorei o que não existe aqui: " + ign.slice(0, 4).join(", ") + (ign.length > 4 ? "…" : "") : "Plano do link aberto. Confira o resultado.")
        : "Simulação aberta a partir do link compartilhado.");
      if (estado.origemTipo === "ia") evento("simulador_link_ia", { ignorados: ign.length });
      // o rascunho ja tem o plano do link: sem o link na barra, F5 volta com as mudancas
      try { sessionStorage.setItem("svd-sim-modo", "avancado"); } catch (e) {}
      history.replaceState(null, "", location.pathname + "?modo=avancado");
    } else if (estado.origem === "salvo") aviso("Continuando de onde você parou.");
  }

  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", iniciar); else iniciar();

  // 04/12/2026: "ficou 2 botoes de avancar". O "Continuar" do resumo lateral (fixo, pra
  // nao precisar descer o passo inteiro) some quando o do rodape do passo entra na tela,
  // e volta quando ele sai: um so a vista. No celular o lateral ja nao aparece (CSS).
  (function () {
    if (!("IntersectionObserver" in window)) return;
    var io = new IntersectionObserver(function (ents) {
      ents.forEach(function (en) {
        var sec = en.target.closest("section");
        if (!sec) return;
        Array.prototype.forEach.call(sec.querySelectorAll(".sim-so-lado"), function (b) {
          b.classList.toggle("sim-lado-oculto", en.isIntersecting);
        });
      });
    });
    Array.prototype.forEach.call(document.querySelectorAll(".sim-passo-nav"), function (n) { io.observe(n); });
  })();
})();
