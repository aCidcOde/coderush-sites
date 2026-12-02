/*
 * Ajuda do simulador avancado (/simulador/) — 02/12/2026.
 * Usuario: "poe uns tipos, um ? do lado de cada label, qdo clica abre um modal
 * explicando o que e cada coisa, com imagem e etc..".
 *
 * Interface (a tela chama isto):
 *   SIMAJUDA.tem(chave)           -> existe explicacao pra chave?
 *   SIMAJUDA.botao(chave, rotulo) -> HTML do "?" (span, nao button: fica dentro de <label>)
 *   SIMAJUDA.abrir(chave)         -> abre o modal
 * A chave e o caminho do campo na configuracao ("operacao.conversao"). Indice
 * numerico some ("titulos.3.meta" -> "titulos.meta"), "cenarios.<cenario>.<k>"
 * vira "cenario.<k>" e "bonus.<k>.ligado" vira "bloco.<k>".
 * Os textos seguem o motor (js/simulador-plano.js): se a conta mudar la, muda aqui.
 * Exemplos com os numeros do Plano SVD (R$ 3 por ponto no pedido, R$ 1 por ponto no bonus).
 */
(function () {
  "use strict";

  // ------------------------------------------------------------ desenhos
  var A = "#fbbf24", B = "#3987e5", V = "#199e70", L = "#d95926", R = "#d55181", T = "#f3f6fb",
      M = "rgba(243,246,251,.62)", LN = "rgba(255,255,255,.28)", CINZA = "#5b6b84";
  function svg(c) {
    return '<svg viewBox="0 0 320 160" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" font-family="Roboto,system-ui,sans-serif">' +
      '<defs><marker id="sim-aj-seta" viewBox="0 0 10 10" refX="8" refY="5" markerWidth="7" markerHeight="7" orient="auto-start-reverse"><path d="M0 0 10 5 0 10z" fill="' + A + '"/></marker></defs>' + c + "</svg>";
  }
  function tx(x, y, s, o) {
    o = o || {};
    return '<text x="' + x + '" y="' + y + '" fill="' + (o.c || T) + '" font-size="' + (o.s || 11) + '" font-weight="' + (o.w || 500) +
      '" text-anchor="' + (o.a || "middle") + '"' + (o.d ? ' text-decoration="line-through"' : "") + ">" + s + "</text>";
  }
  function ln(x1, y1, x2, y2, o) {
    o = o || {};
    return '<line x1="' + x1 + '" y1="' + y1 + '" x2="' + x2 + '" y2="' + y2 + '" stroke="' + (o.c || LN) + '" stroke-width="' + (o.w || 1.5) + '"' +
      (o.d ? ' stroke-dasharray="' + o.d + '"' : "") + (o.seta ? ' marker-end="url(#sim-aj-seta)"' : "") + ' stroke-linecap="round"/>';
  }
  function no(x, y, c, r) { return '<circle cx="' + x + '" cy="' + y + '" r="' + (r || 8) + '" fill="' + c + '"/>'; }
  function pessoa(x, y, c, op) {
    return '<g fill="' + c + '"' + (op ? ' opacity="' + op + '"' : "") + '><circle cx="' + x + '" cy="' + (y - 6) + '" r="5.5"/><path d="M' + (x - 9) + " " + (y + 10) +
      "a9 9 0 0 1 18 0z\"/></g>";
  }
  function estrela(x, y, r, c) {
    var p = [];
    for (var i = 0; i < 10; i++) {
      var a = Math.PI / 5 * i - Math.PI / 2, rr = i % 2 ? r * 0.45 : r;
      p.push((x + rr * Math.cos(a)).toFixed(1) + "," + (y + rr * Math.sin(a)).toFixed(1));
    }
    return '<polygon points="' + p.join(" ") + '" fill="' + c + '"/>';
  }
  function ret(x, y, w, h, o) {
    o = o || {};
    return '<rect x="' + x + '" y="' + y + '" width="' + w + '" height="' + h + '" rx="' + (o.r == null ? 6 : o.r) + '" fill="' + (o.f || "none") + '"' +
      (o.s ? ' stroke="' + o.s + '" stroke-width="' + (o.sw || 1.5) + '"' : "") + (o.op ? ' opacity="' + o.op + '"' : "") + (o.d ? ' stroke-dasharray="' + o.d + '"' : "") + "/>";
  }

  // arvore vista de cima ("Voce" recebe dos niveis de baixo)
  function arvore(linhas) {
    var s = "", L1 = [30, 70, 110];
    L1.forEach(function (x) {
      s += ln(70, 26, x, 62);
      [-13, 0, 13].forEach(function (d) { s += ln(x, 66, x + d, 102, { w: 1 }); });
    });
    s += no(70, 24, A, 10) + tx(92, 28, "Você", { a: "start", w: 700 });
    L1.forEach(function (x) { s += no(x, 64, B, 7.5); [-13, 0, 13].forEach(function (d) { s += no(x + d, 104, "#6da7ec", 5); }); });
    s += tx(70, 140, "· · ·", { c: M, s: 16, w: 700 });
    [[64, 0], [104, 1], [136, 2]].forEach(function (r) {
      s += ln(140, r[0], 312, r[0], { d: "2 4", w: 1, c: "rgba(255,255,255,.16)" });
      s += tx(148, r[0] - 5, linhas[r[1]][0], { a: "start", c: M, s: 11 }) + tx(310, r[0] - 5, linhas[r[1]][1], { a: "end", c: A, s: 12.5, w: 700 });
    });
    return svg(s);
  }
  // bonus de inicio: quem entrou embaixo, o dinheiro sobe
  function subida() {
    var s = "", ys = [140, 104, 68, 32];
    s += ln(40, 132, 40, 112, { c: A, seta: 1 }) + ln(40, 96, 40, 76, { c: A, seta: 1 }) + ln(40, 60, 40, 40, { c: A, seta: 1 });
    s += no(40, ys[0], V, 9) + no(40, ys[1], B, 8) + no(40, ys[2], B, 8) + no(40, ys[3], B, 8);
    s += tx(60, 144, "Entrou: kit de 100 pontos (R$ 300)", { a: "start", w: 700 });
    [["Nível 1 · quem indicou", "50% = R$ 50"], ["Nível 2", "5% = R$ 5"], ["Nível 3", "5% = R$ 5"]].forEach(function (r, i) {
      s += tx(60, ys[i + 1] + 4, r[0], { a: "start", c: M }) + tx(310, ys[i + 1] + 4, r[1], { a: "end", c: A, s: 12.5, w: 700 });
    });
    s += tx(40, 14, "⋮", { c: M, s: 14 });
    return svg(s);
  }
  function escada() {
    var s = "", n = [["Bronze", "2,5 mil"], ["Prata", "5 mil"], ["Ouro", "10 mil"], ["Esmeralda", "20 mil"], ["Diamante", "40 mil"]];
    n.forEach(function (t, i) {
      var h = 22 + i * 21, x = 18 + i * 59;
      s += ret(x, 128 - h, 52, h, { f: A, op: (0.35 + i * 0.16).toFixed(2), r: 5 });
      s += tx(x + 26, 122 - h, t[0], { s: 10.5, w: 700 });
      s += tx(x + 26, 144, t[1], { s: 10, c: M });
    });
    s += ln(12, 129, 308, 129, { c: "rgba(255,255,255,.3)", w: 1 }) + tx(160, 158, "meta do mês, em pontos", { s: 9.5, c: M });
    return svg(s);
  }
  function diferencial() {
    var s = "";
    s += ln(40, 42, 40, 66, { w: 1.5 }) + ln(40, 92, 40, 112, { w: 1.5 });
    s += pessoa(40, 34, A) + pessoa(40, 84, B);
    s += no(26, 130, "#6da7ec", 6) + no(40, 130, "#6da7ec", 6) + no(54, 130, "#6da7ec", 6);
    s += tx(68, 30, "Diamante · taxa 12%", { a: "start", w: 700 }) + tx(68, 46, "recebe 12% − 7% = 5% → R$ 50", { a: "start", c: A, w: 700 });
    s += tx(68, 80, "Ouro · taxa 7%", { a: "start", w: 700 }) + tx(68, 96, "recebe 7% → R$ 70", { a: "start", c: A, w: 700 });
    s += tx(68, 134, "Volume abaixo da Ouro: 1.000 pontos", { a: "start", c: M });
    return svg(s);
  }
  function geracoes() {
    var s = "", xs = [26, 76, 120, 166, 214, 262], y = 56;
    s += ln(26, y, 296, y, { w: 1.5 });
    s += tx(306, y + 4, "…", { c: M, s: 14 });
    xs.forEach(function (x, i) {
      if (i === 0) s += estrela(x, y, 13, A);
      else if (i === 3 || i === 5) s += estrela(x, y, 12, B);
      else s += no(x, y, CINZA, 6);
    });
    s += tx(26, 88, "Você", { w: 700 }) + tx(26, 101, "(líder)", { c: M, s: 10 });
    s += tx(98, 84, "não são", { c: M, s: 9.5 }) + tx(98, 96, "líderes", { c: M, s: 9.5 });
    s += tx(166, 88, "1ª geração", { w: 700 }) + tx(166, 103, "3%", { c: A, s: 13, w: 700 });
    s += tx(262, 88, "2ª geração", { w: 700 }) + tx(262, 103, "1%", { c: A, s: 13, w: 700 });
    s += tx(160, 146, "conta de líder em líder, não de pessoa em pessoa", { c: M, s: 10 });
    return svg(s);
  }
  function fundo(rot, nomes) {
    var s = "";
    s += ret(34, 46, 92, 96, { f: "rgba(251,191,36,.12)", s: A, r: 16 }) + ret(50, 36, 60, 12, { f: "rgba(251,191,36,.3)", s: A, r: 4 });
    [[58, 120], [80, 122], [102, 120], [68, 104], [92, 104], [80, 88]].forEach(function (c) { s += '<circle cx="' + c[0] + '" cy="' + c[1] + '" r="9" fill="' + A + '" stroke="#0a1628" stroke-width="1.5"/>'; });
    s += tx(80, 24, rot, { w: 700, s: 11.5 });
    [40, 84, 128].forEach(function (y, i) {
      s += ln(132, 92, 200, y, { c: A, seta: 1, w: 1.5 }) + pessoa(220, y, i === 1 ? A : B) + tx(240, y + 4, nomes[i], { a: "start", w: 700 });
    });
    return svg(s);
  }
  function loja(taxa1, v1, taxa2, v2) {
    var s = "";
    s += pessoa(34, 76, "#6da7ec") + tx(34, 108, "Cliente", { w: 700 }) + tx(34, 122, "paga R$ 180", { c: M, s: 10 });
    s += ln(54, 76, 100, 76, { c: A, seta: 1 });
    s += ret(106, 22, 66, 112, { s: T, f: "rgba(255,255,255,.06)", r: 12 }) + ret(130, 28, 18, 4, { f: LN, r: 2 });
    s += '<path d="M122 62h6l6 22h20l5-15h-28" fill="none" stroke="' + A + '" stroke-width="2.5" stroke-linejoin="round"/>' + no(137, 92, A, 3) + no(152, 92, A, 3);
    s += tx(139, 116, "loja do", { c: M, s: 9.5 }) + tx(139, 127, "revendedor", { c: M, s: 9.5 });
    s += ln(176, 60, 200, 46, { c: A, seta: 1 }) + ln(176, 96, 200, 112, { c: A, seta: 1 });
    s += pessoa(214, 44, A) + tx(229, 40, "Revendedor", { a: "start", w: 700 }) + tx(229, 55, taxa1 + " = " + v1, { a: "start", c: A, w: 700 });
    s += pessoa(214, 116, B) + tx(229, 112, "Quem indicou", { a: "start", w: 700 }) + tx(229, 127, taxa2 + " = " + v2, { a: "start", c: A, w: 700 });
    return svg(s);
  }
  function caixaKit(x, pb, preco) {
    return ret(x, 52, 96, 72, { f: "rgba(251,191,36,.14)", s: A, r: 8 }) + ln(x + 48, 52, x + 48, 124, { c: A, w: 2 }) + ln(x, 74, x + 96, 74, { c: A, w: 2 }) +
      '<path d="M' + (x + 48) + " 52c-8-14-22-12-18-2 2 4 10 2 18 2zm0 0c8-14 22-12 18-2-2 4-10 2-18 2z\" fill=\"none\" stroke=\"" + A + '" stroke-width="2"/>' +
      tx(x + 48, 98, pb, { w: 800, s: 15 }) + tx(x + 48, 116, preco, { c: T, s: 11 });
  }
  function kit() {
    return svg(tx(160, 22, "Kits de entrada", { w: 700, c: M }) + caixaKit(40, "80 pontos", "R$ 240") + caixaKit(184, "100 pontos", "R$ 300") +
      tx(160, 150, "preço = PB × R$ 3 · bônus de início sobre os pontos", { c: M, s: 10 }));
  }
  function ativacao() {
    var s = "";
    [[46, "Compra de 50 pontos", 5, "libera 5 níveis"], [106, "Compra de 65 pontos", 10, "libera os 10 níveis"]].forEach(function (r) {
      s += tx(10, r[0] + 5, r[1], { a: "start", w: 700, s: 11.5 });
      for (var i = 0; i < 10; i++) s += ret(136 + i * 17.5, r[0] - 8, 13.5, 16, i < r[2] ? { f: A, r: 3 } : { s: LN, r: 3 });
      s += tx(136, r[0] + 26, r[3], { a: "start", c: r[2] === 10 ? A : M, s: 10.5, w: 700 });
    });
    return svg(s);
  }
  function compressao() {
    var s = "";
    s += ln(60, 96, 146, 96, { d: "3 4" }) + ln(174, 96, 258, 96, { d: "3 4" });
    s += pessoa(44, 96, V) + pessoa(160, 96, CINZA) + pessoa(274, 96, A);
    s += ln(151, 84, 169, 104, { c: L, w: 2.5 }) + ln(169, 84, 151, 104, { c: L, w: 2.5 });
    s += '<path d="M52 72Q160 6 266 72" fill="none" stroke="' + A + '" stroke-width="2" stroke-dasharray="5 4" marker-end="url(#sim-aj-seta)"/>';
    s += tx(160, 30, "a fatia sobe para o próximo ativo", { c: A, w: 700, s: 11 });
    s += tx(44, 128, "Carla", { w: 700 }) + tx(44, 142, "comprou", { c: M, s: 10 });
    s += tx(160, 128, "Ana", { w: 700 }) + tx(160, 142, "inativa no mês", { c: M, s: 10 });
    s += tx(274, 128, "Bia", { w: 700 }) + tx(274, 142, "ativa, acima", { c: M, s: 10 });
    return svg(s);
  }
  function cenarios() {
    var s = ln(26, 132, 226, 132, { c: "rgba(255,255,255,.3)", w: 1 });
    s += '<path d="M26 112Q130 100 226 26" fill="none" stroke="' + V + '" stroke-width="2.5"/>';
    s += '<path d="M26 112Q130 104 226 62" fill="none" stroke="' + A + '" stroke-width="2.5"/>';
    s += '<path d="M26 112Q130 110 226 96" fill="none" stroke="' + B + '" stroke-width="2.5"/>';
    s += tx(234, 30, "Expansão", { a: "start", w: 700 }) + tx(234, 66, "Base", { a: "start", w: 700 }) + tx(234, 100, "Conservador", { a: "start", w: 700 });
    s += tx(26, 148, "mês 1", { c: M, s: 10, a: "start" }) + tx(226, 148, "mês 12", { c: M, s: 10, a: "end" });
    return svg(s);
  }
  function caixa() {
    var s = "", v = [-40, -48, -52, -53, -50, -44, -35, -24, -10, 6, 24, 44], z = 72;
    v.forEach(function (x, i) {
      var h = Math.abs(x) * 1.15, px = 22 + i * 24;
      s += ret(px, x < 0 ? z : z - h, 17, h, { f: x < 0 ? L : V, r: 3 });
    });
    s += ln(16, z, 306, z, { c: T, w: 1.2 });
    s += tx(12, z + 4, "0", { c: M, s: 10, a: "end" });
    s += tx(18, 152, "começa no investimento", { c: M, s: 10, a: "start" });
    s += ln(246, 108, 246, z + 4, { c: A, seta: 1 }) + tx(246, 122, "o dinheiro", { c: A, s: 10.5, w: 700 }) + tx(246, 135, "volta aqui", { c: A, s: 10.5, w: 700 });
    return svg(s);
  }
  // pedido de R$ 100 dividido (as mesmas cores do resultado do guiado)
  function pedido100(hl) {
    var seg = [["produto", 20, B], ["bônus", 25, L], ["impostos", 12, "#c98500"], ["frete e operação", 8, R], ["sobra", 35, V]];
    var s = tx(160, 22, "De cada R$ 100 vendidos (exemplo)", { c: M, s: 10.5 }), x = 14;
    seg.forEach(function (g, i) {
      var w = g[1] * 2.92 - 2, op = hl && hl !== g[0] ? 0.3 : 1;
      s += ret(x, 34, w, 34, { f: g[2], r: i === 0 || i === 4 ? 6 : 0, op: op });
      if (w > 40) s += tx(x + w / 2, 55, "R$ " + g[1], { w: 700, s: 11.5 });
      x += w + 2;
    });
    seg.forEach(function (g, i) {
      var cx = i < 3 ? 14 : 168, cy = 94 + (i % 3) * 20, op = hl && hl !== g[0] ? 0.4 : 1;
      s += '<g opacity="' + op + '">' + ret(cx, cy - 9, 11, 11, { f: g[2], r: 2 }) + tx(cx + 17, cy, g[0] + " · R$ " + g[1], { a: "start", s: 11 }) + "</g>";
    });
    return svg(s);
  }
  function teto() {
    var s = tx(160, 22, "Recompra de 100 pontos · cliente paga R$ 300", { c: M, s: 10.5 });
    s += ret(14, 36, 292, 34, { f: "rgba(57,135,229,.35)", r: 6 }) + ret(14, 36, 73, 34, { f: L, r: 6 });
    s += tx(50, 57, "R$ 75", { w: 800, s: 12 }) + tx(196, 57, "o resto: produto, custos e sobra", { s: 10.5, c: T });
    s += tx(14, 96, "Máximo em bônus: R$ 75 (25%)", { a: "start", w: 700, c: A, s: 12 });
    s += tx(14, 116, "unilevel até 50 · carreira até 15", { a: "start", c: M, s: 10.5 }) + tx(14, 132, "liderança até 5 · conquistas 5", { a: "start", c: M, s: 10.5 });
    s += tx(14, 152, "na prática sai menos: só recebe quem está ativo", { a: "start", c: M, s: 10 });
    return svg(s);
  }
  function funil() {
    var s = '<polygon points="50,24 270,24 206,104 114,104" fill="rgba(57,135,229,.28)" stroke="' + B + '" stroke-width="1.5"/>';
    s += tx(160, 50, "45 cadastros", { w: 700, s: 13 }) + tx(160, 72, "60% pagam a adesão", { c: M, s: 10.5 }) + tx(160, 92, "↓", { c: A, s: 13, w: 700 });
    s += tx(160, 130, "27 novos revendedores no mês", { c: A, w: 800, s: 12.5 });
    return svg(s);
  }
  function perda() {
    var s = "";
    for (var i = 0; i < 9; i++) s += pessoa(22 + i * 30, 70, B);
    s += pessoa(292, 70, CINZA, 0.45) + ln(298, 52, 312, 34, { c: L, seta: 0, w: 2 }) + '<path d="M304 32h9v9" fill="none" stroke="' + L + '" stroke-width="2"/>';
    s += tx(160, 118, "todo mês uma parte da rede para de comprar", { c: M, s: 10.5 }) + tx(160, 138, "4% ao mês = 4 de cada 100", { c: A, s: 12, w: 700 });
    return svg(s);
  }
  function clientes() {
    var s = ln(78, 70, 136, 70, { c: A, seta: 1 }) + ln(242, 70, 184, 70, { c: A, seta: 1 });
    s += pessoa(160, 70, A) + tx(160, 102, "Revendedor", { w: 700 });
    s += pessoa(58, 70, "#6da7ec") + tx(58, 102, "cliente", { c: M }) + pessoa(262, 70, "#6da7ec") + tx(262, 102, "cliente", { c: M });
    s += tx(160, 136, "2 clientes × 0,5 pedido por mês = 1 pedido", { c: A, w: 700, s: 11 });
    return svg(s);
  }
  function linhas() {
    var s = "";
    [40, 120, 200, 280].forEach(function (x, i) {
      [-18, 0, 18].forEach(function (d) { s += ln(x, 40, x + d, 80, { w: 1 }) + no(x + d, 82, B, 5.5); });
      s += no(x, 38, A, 8) + tx(x, 118, "Linha " + (i + 1), { w: 700, s: 10.5 }) + tx(x, 104, "· · ·", { c: M, s: 12 });
    });
    s += tx(160, 148, "cada linha é uma árvore independente", { c: M, s: 10.5 });
    return svg(s);
  }
  function largura() { return arvore([["1º nível", "3 pessoas"], ["2º nível", "9"], ["3º nível", "27"]]); }
  function cupom() {
    var s = '<path d="M26 46h112l26 34-26 34H26z" fill="rgba(251,191,36,.14)" stroke="' + A + '" stroke-width="2" stroke-linejoin="round"/>' + '<circle cx="46" cy="80" r="6" fill="none" stroke="' + A + '" stroke-width="2"/>';
    s += tx(96, 88, "−10%", { w: 800, s: 22, c: A });
    s += tx(246, 62, "R$ 180", { c: M, s: 15, d: 1 }) + tx(246, 86, "↓", { c: A, s: 14, w: 700 }) + tx(246, 114, "R$ 162", { w: 800, s: 18 });
    s += tx(246, 136, "o cliente paga", { c: M, s: 10 });
    return svg(s);
  }
  function assinatura() {
    var s = ret(26, 32, 156, 96, { f: "rgba(251,191,36,.12)", s: A, r: 14 });
    s += estrela(52, 56, 10, A) + tx(70, 60, "Clube", { a: "start", w: 700, c: A });
    s += tx(42, 98, "R$ 99", { a: "start", w: 800, s: 24 }) + tx(118, 98, "/mês", { a: "start", c: M, s: 12 });
    s += tx(42, 118, "frete reduzido, brinde…", { a: "start", c: M, s: 10 });
    s += '<path d="M252 54a30 30 0 1 1-26 15" fill="none" stroke="' + A + '" stroke-width="2.5" marker-end="url(#sim-aj-seta)"/>';
    s += tx(252, 88, "todo", { s: 10.5, w: 700 }) + tx(252, 101, "mês", { s: 10.5, w: 700 });
    return svg(s);
  }
  function vml() {
    var s = "", base = 128, k = 0.0105, lin = [["Linha 1", 9000], ["Linha 2", 3000], ["Linha 3", 2000]];
    var cap = base - 4000 * k;
    lin.forEach(function (l, i) {
      var x = 50 + i * 82, h = l[1] * k;
      if (l[1] > 4000) {
        s += ret(x, base - h, 54, h - 4000 * k, { f: CINZA, op: 0.55, r: 4 }) + ret(x, cap, 54, 4000 * k, { f: V, r: 0 });
        s += tx(x + 27, base - h + 16, "não conta", { s: 9.5, c: T });
      } else s += ret(x, base - h, 54, h, { f: V, r: 3 });
      s += tx(x + 27, base + 14, l[0], { s: 10, c: M }) + tx(x + 27, base + 26, (l[1] / 1000).toFixed(0) + " mil PB", { s: 10, w: 700 });
    });
    s += ln(36, cap, 300, cap, { c: A, d: "6 4", w: 2 }) + tx(308, cap - 6, "VML 4 mil", { a: "end", c: A, s: 10.5, w: 700 });
    s += tx(12, 16, "Ouro: conta 4 + 3 + 2 = 9 mil PB, não 14 mil", { a: "start", s: 10.5, c: T, w: 700 });
    return svg(s);
  }
  function meses() {
    var s = tx(14, 42, "campanha: kit de 50 pontos", { a: "start", c: A, w: 700, s: 11 }) + tx(306, 42, "depois: kit normal", { a: "end", c: M, s: 11 });
    for (var i = 0; i < 12; i++) {
      var x = 14 + i * 24.5;
      s += ret(x, 56, 21, 34, i < 3 ? { f: A, r: 5 } : { s: LN, r: 5 }) + tx(x + 10.5, 78, String(i + 1), { s: 11, w: 700, c: i < 3 ? "#0a1628" : T });
    }
    s += tx(160, 120, "do mês 1 até o mês 3", { c: M, s: 11 });
    return svg(s);
  }
  function corte() {
    var s = "";
    for (var d = 1; d <= 31; d++) {
      var c = (d - 1) % 7, r = Math.floor((d - 1) / 7), x = 16 + c * 25, y = 14 + r * 27;
      var o = d === 25 ? { f: A, r: 5 } : d > 25 ? { f: "rgba(57,135,229,.45)", r: 5 } : { s: LN, r: 5, sw: 1 };
      s += ret(x, y, 22, 22, o) + tx(x + 11, y + 15, String(d), { s: 9.5, w: d === 25 ? 800 : 500, c: d === 25 ? "#0a1628" : T });
    }
    s += ret(200, 40, 12, 12, { f: A, r: 3 }) + tx(218, 50, "dia 25: corte", { a: "start", s: 11, w: 700 });
    s += ret(200, 76, 12, 12, { f: "rgba(57,135,229,.45)", r: 3 }) + tx(218, 86, "conta para o", { a: "start", s: 11 }) + tx(218, 100, "mês seguinte", { a: "start", s: 11 });
    return svg(s);
  }
  function pb() {
    var s = '<circle cx="70" cy="80" r="40" fill="rgba(251,191,36,.16)" stroke="' + A + '" stroke-width="3"/>' + tx(70, 90, "PB", { w: 800, s: 26, c: A });
    s += ln(116, 66, 136, 56, { c: A, seta: 1 }) + ln(116, 94, 136, 104, { c: A, seta: 1 });
    s += tx(144, 52, "No pedido", { a: "start", c: M, s: 10.5 }) + tx(144, 68, "1 ponto = R$ 3", { a: "start", w: 800, s: 14 });
    s += tx(144, 104, "No bônus", { a: "start", c: M, s: 10.5 }) + tx(144, 120, "1 ponto = R$ 1", { a: "start", w: 800, s: 14 });
    return svg(s);
  }
  function custos() {
    var s = ret(86, 12, 148, 136, { f: "rgba(255,255,255,.07)", s: LN, r: 8 }) + tx(160, 32, "Custos do mês", { w: 700, c: A, s: 11.5 });
    [["Impostos", "12%"], ["Operação", "6%"], ["Frete", "R$ 12"], ["Aquisição", "R$ 60"], ["Custo fixo", "R$ 22 mil"]].forEach(function (r, i) {
      var y = 56 + i * 20;
      s += tx(100, y, r[0], { a: "start", s: 11 }) + tx(220, y, r[1], { a: "end", s: 11, w: 700 });
      if (i < 4) s += ln(100, y + 7, 220, y + 7, { w: 1, c: "rgba(255,255,255,.12)" });
    });
    return svg(s);
  }
  function frete() {
    var s = ret(54, 50, 120, 56, { f: "rgba(57,135,229,.3)", s: B, r: 6 }) + '<path d="M176 64h30l20 22v20h-50z" fill="rgba(57,135,229,.3)" stroke="' + B + '" stroke-width="1.5" stroke-linejoin="round"/>';
    s += '<circle cx="88" cy="110" r="11" fill="#0a1628" stroke="' + T + '" stroke-width="2"/><circle cx="200" cy="110" r="11" fill="#0a1628" stroke="' + T + '" stroke-width="2"/>';
    s += tx(114, 84, "R$ 12", { w: 800, s: 16 }) + tx(160, 146, "a empresa paga em 30% dos pedidos", { c: M, s: 10.5 });
    return svg(s);
  }
  function cac() {
    var s = '<circle cx="86" cy="76" r="40" fill="rgba(217,89,38,.16)" stroke="' + L + '" stroke-width="2.5"/>' + tx(86, 82, "R$ 60", { w: 800, s: 17 });
    s += ln(132, 76, 196, 76, { c: A, seta: 1 }) + pessoa(226, 78, V) + no(240, 62, A, 8) + tx(240, 66, "+", { w: 800, s: 12, c: "#0a1628" });
    s += tx(226, 112, "novo cadastro", { s: 10.5, w: 700 }) + tx(160, 146, "45 cadastros × R$ 60 = R$ 2.700 no mês", { c: M, s: 10.5 });
    return svg(s);
  }
  // barras com rotulo (desconto, custo do produto, PB bonificaveis)
  function barras(linhas) {
    var s = "";
    linhas.forEach(function (l, i) {
      var y = 18 + i * 44, w = 292 * l[1];
      s += tx(14, y + 8, l[0], { a: "start", s: 10.5, c: M }) + ret(14, y + 13, w, 22, { f: l[2], r: 5 });
      s += tx(w > 90 ? 14 + w - 8 : 14 + w + 8, y + 28, l[3], { a: w > 90 ? "end" : "start", w: 800, s: 12 });
    });
    return svg(s);
  }
  function desconto() {
    return barras([["Preço ao cliente final", 1, B, "R$ 100"], ["O revendedor paga (50% de desconto)", 0.5, A, "R$ 50"], ["Custo do produto (20% do preço)", 0.2, L, "R$ 20 = 40% do que ele pagou"]]);
  }
  function produto() {
    return barras([["Preço ao cliente final", 1, B, "R$ 100"], ["Custo do produto: 20% do preço", 0.2, L, "R$ 20"]]);
  }
  function bonif() {
    return barras([["Pontos qualificáveis: contam para meta e título", 1, B, "100 pontos"], ["Pontos bonificáveis: pagam bônus", 0.8, A, "80 pontos"]]);
  }
  function cresce() {
    var s = "";
    for (var i = 0; i < 12; i++) { var h = 12 + Math.pow(i, 1.45) * 3.3; s += ret(18 + i * 24.5, 132 - h, 18, h, { f: i === 11 ? A : B, r: 3, op: i === 11 ? 1 : 0.75 }); }
    s += ln(12, 133, 308, 133, { c: "rgba(255,255,255,.3)", w: 1 }) + tx(18, 150, "mês 1", { a: "start", c: M, s: 10 }) + tx(302, 150, "mês 12", { a: "end", c: A, s: 10, w: 700 });
    return svg(s);
  }
  function ciclo() {
    var s = '<path d="M150 34a46 46 0 1 1-40 23" fill="none" stroke="' + A + '" stroke-width="3" marker-end="url(#sim-aj-seta)"/>';
    s += tx(150, 76, "12", { w: 800, s: 22 }) + tx(150, 94, "meses", { c: M, s: 11 });
    s += tx(214, 64, "no aniversário,", { a: "start", c: M, s: 10.5 }) + tx(214, 80, "renova com", { a: "start", c: M, s: 10.5 }) + tx(214, 100, "80 pontos", { a: "start", w: 800, s: 15, c: A });
    return svg(s);
  }
  function separados() {
    var s = "";
    function cx(x, y, t, c) { return ret(x, y, 62, 32, { f: "rgba(255,255,255,.08)", s: c, r: 6 }) + tx(x + 31, y + 21, t, { w: 800, s: 12.5 }); }
    s += cx(14, 22, "30 pontos", LN) + tx(92, 43, "+", { s: 16, w: 700 }) + cx(104, 22, "35 pontos", LN) + tx(184, 43, "→", { s: 16, c: M });
    s += tx(202, 36, "pedidos separados", { a: "start", s: 10.5 }) + tx(202, 51, "não somam: 0 nível", { a: "start", s: 10.5, w: 700, c: L });
    s += cx(14, 92, "65 pontos", A) + tx(92, 113, "→", { s: 16, c: M }) + tx(110, 106, "uma compra única", { a: "start", s: 10.5 }) + tx(110, 121, "libera todos os níveis", { a: "start", s: 10.5, w: 700, c: V });
    s += tx(160, 152, "vale a maior compra única do mês", { c: M, s: 10 });
    return svg(s);
  }
  function modelos() {
    var s = "";
    [["Plano SVD", "completo", 6], ["Unilevel", "enxuto", 3], ["Do zero", "tudo desligado", 0]].forEach(function (m, i) {
      var x = 10 + i * 103;
      s += ret(x, 22, 94, 116, { f: i === 0 ? "rgba(251,191,36,.12)" : "rgba(255,255,255,.06)", s: i === 0 ? A : LN, r: 12 });
      s += tx(x + 47, 44, m[0], { w: 800, s: 11.5 });
      for (var j = 0; j < 6; j++) {
        var on = j < m[2], yy = 58 + Math.floor(j / 2) * 20, xx = x + 18 + (j % 2) * 34;
        s += ret(xx, yy, 24, 12, { f: on ? A : "none", s: on ? A : LN, r: 6 }) + no(on ? xx + 18 : xx + 6, yy + 6, on ? "#0a1628" : "rgba(255,255,255,.5)", 4);
      }
      s += tx(x + 47, 128, m[1], { c: M, s: 10 });
    });
    return svg(s);
  }
  function nome() {
    var s = ret(24, 56, 272, 48, { f: "rgba(255,255,255,.08)", s: A, r: 12 }) + tx(44, 86, "Minha Marca Cosméticos", { a: "start", w: 700, s: 13.5 });
    s += '<path d="M264 92l2-8 14-14 6 6-14 14z" fill="none" stroke="' + A + '" stroke-width="2" stroke-linejoin="round"/>';
    s += tx(160, 134, "aparece no resumo, no PDF e no link", { c: M, s: 10.5 });
    return svg(s);
  }

  var FIG = {
    arvore: function () { return arvore([["Nível 1", "10% = R$ 10"], ["Nível 2", "8% = R$ 8"], ["Nível 3", "7% = R$ 7"]]); },
    subida: subida, escada: escada, diferencial: diferencial, geracoes: geracoes,
    conquistas: function () { return fundo("Fundo: 5% dos pontos", ["Ouro", "Diamante", "Imperial"]); },
    pool: function () { return fundo("Pool: 10% dos pontos", ["regra de", "divisão", "própria"]); },
    link: function () { return loja("25%", "R$ 45", "5%", "R$ 9"); },
    kit: kit, ativacao: ativacao, compressao: compressao, cenarios: cenarios, caixa: caixa,
    pedido100: function () { return pedido100(); }, bonus100: function () { return pedido100("bônus"); }, sobra100: function () { return pedido100("sobra"); },
    teto: teto, funil: funil, perda: perda, clientes: clientes, linhas: linhas, largura: largura, cupom: cupom,
    assinatura: assinatura, vml: vml, meses: meses, corte: corte, pb: pb, custos: custos, frete: frete, cac: cac,
    desconto: desconto, produto: produto, bonif: bonif, cresce: cresce, ciclo: ciclo, separados: separados, modelos: modelos, nome: nome
  };

  // ------------------------------------------------------------- textos
  // t: titulo · p: paragrafos · ex: exemplo · dica · fig: desenho · ver: chaves relacionadas
  var REGRA = "Regra do plano", REDE = "Sua rede e a operação", RES = "Resultado", CONC = "Conceito";
  var E = {
    // -------- blocos do construtor
    "bloco.pontos": { g: REGRA, t: "Valor do ponto (PB)", fig: "pb", ver: ["economia.reaisPorPB", "economia.valorPB", "pbBonifSobreQual.recompra"],
      p: ["O plano não fala em reais: fala em pontos. Kit, compra de ativação, meta de título e bônus são todos em pontos. Este bloco diz quanto um ponto vale em dinheiro, por isso vem antes de tudo.",
          "São dois valores: o que o consultor paga por ponto (vira faturamento) e quanto o ponto vale na conta dos bônus. A distância entre eles é o que sobra pra pagar produto, frete, impostos e a operação."],
      ex: "No Plano SVD, 1 ponto custa R$ 3 e vale R$ 1 nos bônus: um kit de 100 pontos rende R$ 300, e um bônus de 10% sobre ele paga R$ 10 (3,3% do valor pago).",
      dica: "Se subir o valor do ponto nos bônus, todos os bônus sobem junto, sem mexer em nenhuma tabela." },
    "bloco.adesao": { g: REGRA, t: "Adesão (kit de entrada)", fig: "kit", ver: ["pb", "bonus.inicio.niveis"],
      p: ["É a primeira compra que a pessoa faz para entrar como revendedor. Você define o tamanho de cada kit em pontos (PB) e quantas pessoas escolhem cada um.",
          "O volume do kit é a base do bônus de início: kit maior paga mais bônus de indicação, mas pesa mais no bolso de quem entra."],
      ex: "Com R$ 3 por ponto, um kit de 100 pontos custa R$ 300. Se o 1º nível do bônus de início é 50%, quem indicou recebe 50 pontos = R$ 50." },
    "bloco.ativacao": { g: REGRA, t: "Ativação mensal", fig: "ativacao", ver: ["compressao", "ativacao.diaCorte"],
      p: ["É a compra mínima que o revendedor faz no mês para continuar recebendo bônus da rede. Quem não compra fica inativo naquele mês.",
          "A maior compra única decide até que nível a pessoa recebe: a compra menor libera só os primeiros níveis; a maior libera todos. Dois pedidos pequenos não se somam."],
      ex: "No Plano SVD: compra de 50 pontos libera os 5 primeiros níveis; de 65 pontos, os 10. Quem fez dois pedidos de 30 pontos não libera nível nenhum." },
    "bloco.inicio": { g: REGRA, t: "Bônus de início (indicação)", fig: "subida", ver: ["bonus.inicio.niveis", "bloco.adesao"],
      p: ["Pago uma vez, quando alguém novo entra na rede, sobre os pontos do kit. O 1º nível é quem indicou; os outros níveis são quem está acima dele.",
          "Com um nível só, vira o bônus de indicação direta. Muitos níveis com porcentagem alta deixam cada entrada cara para a empresa."],
      ex: "Kit de 100 pontos (R$ 300) no Plano SVD: quem indicou recebe 50% (R$ 50) e do 2º ao 10º nível cada um recebe de 3% a 5%. No total, até R$ 85." },
    "bloco.rede": { g: REGRA, t: "Unilevel (bônus sobre a rede)", fig: "arvore", ver: ["bonus.rede.niveis", "bloco.ativacao", "compressao"],
      p: ["Pago todo mês sobre as compras de ativação, recompra e renovação da rede, nível a nível, sem limite de quantas pessoas cada um indica.",
          "É o bônus da renda recorrente. Cada nível tem a sua porcentagem, e quem recebe precisa ter o nível liberado pela ativação do mês."],
      ex: "Pedido de 100 pontos no Plano SVD: o 1º nível acima recebe 10% (R$ 10), o 2º 8% (R$ 8)… até o 10º com 2%. Com todos ativos, o pedido paga até R$ 50." },
    "bloco.titulos": { g: REGRA, t: "Títulos (graduações)", fig: "escada", ver: ["titulos.meta", "vml", "bloco.carreira"],
      p: ["A escada de carreira: Bronze, Prata, Ouro… Cada título tem uma meta de volume no mês, que soma a compra da própria pessoa e a da rede dela.",
          "O título decide quem recebe carreira, liderança e conquistas. Metas baixas espalham títulos e aumentam o bônus pago; metas altas deixam os títulos raros."],
      ex: "No Plano SVD, Bronze pede 2.500 pontos no mês e Diamante, 40.000 pontos. Cada linha conta no máximo o VML do título (no Bronze, 1.250 pontos)." },
    "bloco.carreira": { g: REGRA, t: "Bônus de carreira (diferencial)", fig: "diferencial", ver: ["titulos.taxa", "bloco.titulos"],
      p: ["Quem tem título maior ganha a diferença de taxa sobre o volume de quem está abaixo dele com título menor. Assim ninguém recebe duas vezes a mesma fatia.",
          "A taxa de cada título fica na tabela do bloco Títulos. Quanto maior a distância entre as taxas, mais vale subir de título."],
      ex: "Num volume de 1.000 pontos abaixo de uma Ouro (7%) que está abaixo de uma Diamante (12%): a Ouro recebe 7% (R$ 70) e a Diamante, a diferença de 5% (R$ 50)." },
    "bloco.lideranca": { g: REGRA, t: "Bônus de liderança (gerações)", fig: "geracoes", ver: ["bonus.lideranca.geracoes", "bonus.lideranca.tituloLider"],
      p: ["Paga ao líder uma porcentagem do volume dos outros líderes que se formaram abaixo dele, contando de líder em líder (gerações), e não de pessoa em pessoa.",
          "Incentiva a formar novos líderes em vez de segurar a rede. Geração não é nível: entre um líder e outro pode haver muita gente."],
      ex: "No Plano SVD, líder é quem chegou a Ouro: recebe 3% do volume da 1ª geração, 1% da 2ª e 0,5% da 3ª e da 4ª. Com 10.000 pontos na 1ª geração, são R$ 300." },
    "bloco.conquistas": { g: REGRA, t: "Fundo de conquistas", fig: "conquistas", ver: ["bonus.conquistas.fundo", "bonus.conquistas.tituloMinimo"],
      p: ["Uma fatia de todo o volume do mês vai para um fundo, dividido entre quem chegou aos títulos de cima.",
          "Se ninguém se qualificar no mês, o fundo fica retido com a empresa. É um prêmio de reconhecimento que cresce junto com a empresa."],
      ex: "Fundo de 5% com 100.000 pontos bonificáveis no mês: R$ 5.000 para dividir entre quem é Ouro ou acima." },
    "bloco.pool": { g: REGRA, t: "Pool", fig: "pool", ver: ["bonus.pool.fundo"],
      p: ["Um fundo único que substitui carreira, liderança e conquistas: ligado, os três saem da conta e entra só o pool.",
          "O simulador mostra o tamanho do fundo, mas não a regra de divisão entre as pessoas; por isso não mostra renda individual."],
      ex: "Pool de 10% com 100.000 pontos bonificáveis no mês: R$ 10.000 para dividir." },
    "bloco.link": { g: REGRA, t: "Comissão do link (loja do revendedor)", fig: "link", ver: ["bonus.link.taxa", "digital.base", "operacao.consumidores"],
      p: ["O cliente final compra pela loja online do revendedor, e o revendedor recebe uma comissão em reais sobre a venda.",
          "Não entra na base de pontos da rede, então não é contado duas vezes. É o que faz o revendedor ganhar vendendo, e não só trazendo gente."],
      ex: "Venda de R$ 180 pelo link com comissão de 25%: o revendedor recebe R$ 45." },
    "bloco.liderancaDigital": { g: REGRA, t: "Liderança digital", fig: "link", ver: ["bloco.link"],
      p: ["Quem indicou o revendedor também ganha um pouco sobre as vendas que ele faz pelo link.",
          "Estimula o patrocinador a ensinar a rede a vender online."],
      ex: "Venda de R$ 180 pelo link com liderança digital de 5%: quem indicou o vendedor recebe R$ 9." },
    "bloco.prime": { g: REGRA, t: "Assinatura (clube)", fig: "assinatura", ver: ["bonus.prime.preco", "bonus.prime.adesao"],
      p: ["Uma mensalidade que o revendedor paga em troca de benefícios (frete menor, brinde…). Gera receita fixa para a empresa e pontos para a rede.",
          "Funciona quando o benefício vale mais que o preço para quem assina."],
      ex: "R$ 99 por mês com 10% dos revendedores assinando: numa rede de 500 ativos, 50 assinaturas = R$ 4.950 por mês." },

    // -------- campos dos blocos
    "adesao.opcoes.preco": { g: REGRA, t: "Preço do kit", fig: "kit", ver: ["adesao.opcoes.pb", "bloco.inicio"],
      p: ["Quanto o revendedor paga pelo kit para entrar. É o que entra no caixa da empresa.",
          "Enquanto você não mexer, o preço acompanha os pontos (PB × preço de 1 ponto). Digitou um valor, o kit passa a ter preço próprio: aí preço e PB são independentes."],
      ex: "Kit de R$ 297 que paga 100 pontos: entram R$ 297 no caixa, e o bônus de início é calculado sobre os 100 pontos." },
    "adesao.promo.preco": { g: REGRA, t: "Preço do kit na campanha", fig: "kit", ver: ["adesao.promo.pb"],
      p: ["Quanto custa a entrada durante a campanha. Entra no caixa; os pontos da campanha são a base do bônus de início."],
      ex: "Campanha de R$ 149 com 50 pontos." },
    "adesao.opcoes.pb": { g: REGRA, t: "PB que o kit paga", fig: "kit", ver: ["adesao.opcoes.preco", "pb", "bloco.inicio"],
      p: ["Quantos pontos (PB) o kit gera. É sobre eles que o bônus de início é calculado: o que sai em bônus. O preço do kit (o que entra no caixa) é o campo ao lado."],
      ex: "Kit de 100 pontos com bônus de início de 50% no 1º nível: quem indicou recebe 50 pontos = R$ 50 (com 1 ponto = R$ 1 nos bônus)." },
    "adesao.opcoes.peso": { g: REGRA, t: "Quem escolhe este kit", fig: "kit",
      p: ["A parte das pessoas que entram que escolhe este kit. Se as porcentagens não somarem 100%, o simulador ajusta a proporção."],
      ex: "Kit de 80 pontos com 50% e kit de 100 pontos com 50%: em 10 entradas, 5 de cada, média de 90 pontos por entrada." },
    "adesao.promo.ligada": { g: REGRA, t: "Campanha de entrada promocional", fig: "meses", ver: ["adesao.promo.pb"],
      p: ["Durante alguns meses, todo mundo entra com um kit menor e mais barato. Serve para acelerar a entrada no lançamento.",
          "Tem início e fim: depois volta ao kit normal. Nesses meses, o bônus de início é calculado sobre o kit da campanha."],
      ex: "Campanha de 50 pontos do mês 1 ao 3: a entrada custa R$ 150 e o bônus de início máximo cai para R$ 42,50 por entrada (50 pontos × 85%)." },
    "adesao.promo.pb": { g: REGRA, t: "PB da campanha", fig: "kit", ver: ["adesao.promo.ligada"],
      p: ["O volume do kit durante a campanha promocional."],
      ex: "50 pontos × R$ 3 = entrada de R$ 150 nos meses da campanha." },
    "adesao.promo.inicio": { g: REGRA, t: "Campanha: do mês", fig: "meses", ver: ["adesao.promo.ligada"],
      p: ["O mês da projeção em que a campanha começa (de 1 a 12)."],
      ex: "Do mês 1 até o mês 3: a campanha vale nos três primeiros meses da operação." },
    "adesao.promo.fim": { g: REGRA, t: "Campanha: até o mês", fig: "meses", ver: ["adesao.promo.ligada"],
      p: ["O último mês da campanha. No mês seguinte, a entrada volta ao kit normal."],
      ex: "Até o mês 3: a partir do mês 4, quem entra compra o kit de 80 ou 100 pontos." },
    "ativacao.pbCinco": { g: REGRA, t: "Compra menor (ativação parcial)", fig: "ativacao", ver: ["ativacao.niveisCinco", "ativacao.pbDez"],
      p: ["A compra única mínima para ficar ativo no mês. Ela libera só os primeiros níveis do unilevel."],
      ex: "50 pontos (R$ 150): a pessoa recebe dos 5 primeiros níveis da rede, mas não do 6º ao 10º." },
    "ativacao.niveisCinco": { g: REGRA, t: "Níveis que a compra menor libera", fig: "ativacao", ver: ["ativacao.pbCinco", "compressao"],
      p: ["Até que nível recebe quem fez só a compra menor no mês."],
      ex: "Com 5, quem comprou 50 pontos recebe do 1º ao 5º nível. Do 6º para baixo, a fatia dele sobe para o próximo ativo (com compressão) ou fica com a empresa." },
    "ativacao.pbDez": { g: REGRA, t: "Compra que libera todos os níveis", fig: "separados", ver: ["ativacao.pbCinco"],
      p: ["A compra única que libera a tabela inteira. Pedidos separados não se somam: vale a maior compra do mês."],
      ex: "65 pontos (R$ 195) libera os 10 níveis do Plano SVD. Dois pedidos de 30 e 35 pontos não liberam." },
    "ativacao.diaCorte": { g: REGRA, t: "Dia de corte", fig: "corte",
      p: ["Até que dia do mês a compra conta para aquele mês. Depois do corte, ela vale para o mês seguinte.",
          "É regra de operação do sistema: não muda a conta da projeção, que é feita mês a mês."],
      ex: "Corte no dia 25: quem compra no dia 26 de março fica ativo em abril." },
    "compressao": { g: CONC, t: "Compressão de inativos", fig: "compressao", ver: ["bloco.ativacao"],
      p: ["Quando alguém no caminho não comprou no mês, ele é pulado: a fatia dele sobe para o próximo ativo acima.",
          "Ligada, a rede ativa recebe mais (e a empresa paga mais bônus). Desligada, a fatia do inativo fica com a empresa."],
      ex: "Carla compra; Ana, que indicou a Carla, está inativa. Com compressão, a fatia do 1º nível vai para a Bia, que está acima da Ana e comprou no mês." },
    "bonus.inicio.exigeAtivacao": { g: REGRA, t: "Só recebe quem está ativo", fig: "ativacao", ver: ["bloco.ativacao", "compressao"],
      p: ["Ligado, só recebe o bônus de início quem fez a ativação do mês, e só até o nível que a compra liberou. Desligado, recebe todo mundo acima, mesmo sem comprar."],
      ex: "Ligado: um revendedor que não comprou no mês não ganha o bônus de quem entrou na rede dele. Desligado: ganha igual, e a empresa paga mais." },
    "bonus.rede.exigeAtivacao": { g: REGRA, t: "Só recebe quem está ativo", fig: "ativacao", ver: ["bloco.ativacao", "compressao"],
      p: ["Ligado, só recebe o unilevel quem fez a ativação do mês, e só até o nível que a compra liberou. Desligado, recebe todo mundo acima, mesmo sem comprar."],
      ex: "Ligado: quem comprou 50 pontos recebe só dos 5 primeiros níveis; quem não comprou, nada. Desligado: todos recebem a tabela inteira." },
    "bonus.inicio.niveis": { g: REGRA, t: "Níveis do bônus de início", fig: "subida", ver: ["bloco.inicio"],
      p: ["A porcentagem de cada nível acima de quem entrou. O 1º nível é quem indicou.",
          "A soma de todos os níveis é o máximo que uma entrada pode pagar em bônus."],
      ex: "50 · 5 · 5 · 5 · 5 · 3 · 3 · 3 · 3 · 3 = 85%. Num kit de 100 pontos, até R$ 85 em bônus." },
    "bonus.rede.niveis": { g: REGRA, t: "Níveis do unilevel", fig: "arvore", ver: ["bloco.rede"],
      p: ["A porcentagem de cada nível sobre as compras do mês da rede. O 1º nível é quem indicou quem comprou.",
          "A soma dos níveis é o máximo que um pedido paga de unilevel."],
      ex: "10 · 8 · 7 · 6 · 5 · 4 · 3 · 3 · 2 · 2 = 50%. Num pedido de 100 pontos, até R$ 50 em bônus." },
    "bonus.lideranca.geracoes": { g: REGRA, t: "Gerações da liderança", fig: "geracoes", ver: ["bloco.lideranca", "bonus.lideranca.tituloLider"],
      p: ["A porcentagem de cada geração de líderes abaixo. 1ª geração: o primeiro líder em cada linha; 2ª: o próximo líder abaixo dele; e assim por diante."],
      ex: "3 · 1 · 0,5 · 0,5: o líder ganha 3% do volume da 1ª geração e 1% da 2ª. Com 10.000 pontos na 1ª geração, R$ 300." },
    "bonus.lideranca.tituloLider": { g: REGRA, t: "Líder a partir do título", fig: "escada", ver: ["bloco.lideranca"],
      p: ["A partir de que título a pessoa conta como líder: passa a receber a liderança e a contar como geração para quem está acima."],
      ex: "No Plano SVD, Ouro (10.000 pontos no mês). Baixar para Prata faz mais gente receber e aumenta o bônus pago." },
    "bonus.conquistas.fundo": { g: REGRA, t: "Tamanho do fundo de conquistas", fig: "conquistas", ver: ["bloco.conquistas", "pbBonifSobreQual.recompra"],
      p: ["Quanto de todo o volume bonificável do mês vai para o fundo."],
      ex: "5% de 100.000 pontos = 5.000 pontos = R$ 5.000 para dividir." },
    "bonus.conquistas.tituloMinimo": { g: REGRA, t: "Faixa inicial do fundo", fig: "conquistas", ver: ["bloco.conquistas"],
      p: ["O menor título que participa da divisão do fundo de conquistas."],
      ex: "Ouro: quem é Ouro, Esmeralda, Diamante… divide o fundo. Se ninguém chegou a Ouro no mês, o fundo fica retido." },
    "bonus.pool.fundo": { g: REGRA, t: "Tamanho do pool", fig: "pool", ver: ["bloco.pool"],
      p: ["Quanto do volume bonificável do mês vai para o pool, no lugar de carreira, liderança e conquistas."],
      ex: "10% de 100.000 pontos = R$ 10.000 por mês." },
    "bonus.link.taxa": { g: REGRA, t: "Comissão do revendedor no link", fig: "link", ver: ["digital.base", "digital.cupomTeto"],
      p: ["Quanto o revendedor ganha em cada venda feita pela loja dele."],
      ex: "25% numa venda de R$ 180 = R$ 45." },
    "digital.cupomTeto": { g: REGRA, t: "Teto do cupom do cliente", fig: "cupom", ver: ["operacao.cupomMedio", "digital.base"],
      p: ["O maior desconto que o revendedor pode dar ao cliente com cupom. O cupom sai do preço: reduz a venda e, se a comissão for sobre o valor pago, reduz a comissão também."],
      ex: "Teto de 15%: um produto de R$ 180 sai, no máximo, por R$ 153 com cupom." },
    "digital.base": { g: REGRA, t: "Base da comissão do link", fig: "cupom", ver: ["bonus.link.taxa"],
      p: ["Sobre qual valor a comissão do link é calculada: o que o cliente pagou (depois de cupom e desconto) ou o preço de tabela."],
      ex: "Venda de R$ 180 com cupom de 10% (o cliente paga R$ 162): 25% sobre o valor pago = R$ 40,50; sobre a tabela = R$ 45." },
    "bonus.liderancaDigital.taxa": { g: REGRA, t: "Comissão de quem indicou o vendedor", fig: "link", ver: ["bloco.liderancaDigital"],
      p: ["Quanto o patrocinador ganha em cada venda que o revendedor dele faz pelo link."],
      ex: "5% numa venda de R$ 180 = R$ 9 para quem indicou o vendedor." },
    "bonus.prime.preco": { g: REGRA, t: "Preço da assinatura", fig: "assinatura", ver: ["bonus.prime.adesao", "bonus.prime.margem"],
      p: ["Quanto o assinante paga por mês."],
      ex: "R$ 99 por mês: com 50 assinantes, R$ 4.950 de receita no mês." },
    "bonus.prime.adesao": { g: REGRA, t: "Revendedores que assinam", fig: "assinatura",
      p: ["A parte dos revendedores ativos que paga a assinatura."],
      ex: "10% de 500 ativos = 50 assinantes × R$ 99 = R$ 4.950 por mês." },
    "bonus.prime.pbQual": { g: REGRA, t: "pontos que contam pra meta da assinatura", fig: "bonif", ver: ["pb"],
      p: ["Quantos pontos cada assinatura soma para metas e títulos."],
      ex: "30 pontos por assinatura ajudam o assinante e a rede dele a bater a meta do título." },
    "bonus.prime.pbBonif": { g: REGRA, t: "pontos que pagam bônus da assinatura", fig: "bonif", ver: ["pb"],
      p: ["Quantos pontos de cada assinatura pagam bônus na rede (unilevel, carreira, liderança e fundos)."],
      ex: "20 pontos: no 1º nível do unilevel do Plano SVD (10%), R$ 2 por assinatura." },
    "bonus.prime.margem": { g: REGRA, t: "Margem bruta da assinatura", fig: "assinatura",
      p: ["O que sobra do preço depois do custo dos benefícios (frete, brindes…)."],
      ex: "Margem de 70% em R$ 99: os benefícios custam R$ 29,70 por assinante." },
    "bonus.prime.beneficios": { g: REGRA, t: "Benefícios da assinatura", fig: "assinatura",
      p: ["O que o assinante ganha. É só a descrição: aparece no resumo e no PDF e não muda a conta."],
      ex: "Frete reduzido e mimo mensal." },

    // -------- tabela de titulos
    "titulos": { g: REGRA, t: "Tabela de títulos", fig: "escada", ver: ["titulos.meta", "vml", "titulos.taxa"],
      p: ["Cada linha é um título, do menor para o maior: nome, meta do mês, VML, linhas mínimas e taxa de carreira."],
      ex: "Bronze com meta de 2.500 pontos, VML de 1.250 e carreira de 4%; Diamante com meta de 40.000 pontos e carreira de 12%." },
    "titulos.nome": { g: REGRA, t: "Nome do título", fig: "escada",
      p: ["Como o título aparece para a rede. Só muda o nome, não a conta."],
      ex: "Bronze, Prata, Ouro… ou os nomes da sua marca." },
    "titulos.meta": { g: REGRA, t: "Meta do título (PB)", fig: "vml", ver: ["vml", "titulos.linhas"],
      p: ["O volume do mês que a pessoa precisa somar para ter o título: a compra dela mais a da rede, com cada linha contando no máximo o VML."],
      ex: "Ouro pede 10.000 pontos com VML de 4.000: três linhas de 4.000, 3.000 e 3.000 pontos batem a meta; uma linha só de 10.000 pontos, não." },
    "vml": { g: CONC, t: "VML (volume máximo por linha)", fig: "vml", ver: ["titulos.meta"],
      p: ["O máximo que uma única linha conta para a meta do título. Obriga a pessoa a ter volume em várias linhas, e não depender de uma só."],
      ex: "Ouro com VML de 4.000: uma linha com 9.000 pontos conta só 4.000 para a meta." },
    "titulos.linhas": { g: REGRA, t: "Linhas mínimas", fig: "linhas", ver: ["vml"],
      p: ["Quantos indicados diretos diferentes precisam ter volume no mês para a pessoa ter o título. Zero = sem exigência."],
      ex: "Com 3, a pessoa precisa de volume em pelo menos 3 linhas diferentes." },
    "titulos.taxa": { g: REGRA, t: "Taxa de carreira do título", fig: "diferencial", ver: ["bloco.carreira"],
      p: ["A porcentagem de carreira do título. O bônus de carreira paga a diferença entre a taxa de quem está acima e a de quem está abaixo na mesma linha."],
      ex: "Ouro 7% e Diamante 12%: a Diamante ganha 5% sobre o volume da linha da Ouro." },

    // -------- sua rede: como comeca e cresce
    "operacao.consultoresIniciais": { g: REDE, t: "Revendedores iniciais", fig: "cresce",
      p: ["Quantos revendedores ativos a empresa já tem no mês 1."],
      ex: "40 no exemplo do Plano SVD. Quem está começando do zero põe só os primeiros parceiros." },
    "operacao.linhasFundadoras": { g: REDE, t: "Linhas fundadoras", fig: "linhas", ver: ["operacao.largura"],
      p: ["Em quantas redes independentes a operação começa: cada fundador puxa a própria árvore.",
          "Mais linhas deixam a rede mais larga e rasa (menos níveis); menos linhas, mais funda."],
      ex: "4 linhas com 40 revendedores iniciais: cerca de 10 pessoas em cada árvore." },
    "operacao.largura": { g: REDE, t: "Indicados ativos por revendedor", fig: "largura", ver: ["operacao.linhasFundadoras"],
      p: ["Em média, quantas pessoas ativas cada revendedor tem logo abaixo. Define o formato da árvore.",
          "Quanto maior, mais larga e rasa a rede: os níveis de baixo têm menos gente e pagam menos."],
      ex: "Com 3, cada pessoa tem 3 abaixo, que têm 3 cada: 9 pessoas no 2º nível e 27 no 3º." },
    "operacao.novosCadastros": { g: REDE, t: "Novos cadastros por mês", fig: "funil", ver: ["operacao.conversao", "operacao.crescimentoCadastros"],
      p: ["Quantas pessoas se cadastram no mês 1. Nem todas pagam a adesão: só a parte em Cadastros que pagam a adesão vira revendedor."],
      ex: "45 cadastros com 60% de conversão = 27 novos revendedores no mês." },
    "operacao.crescimentoCadastros": { g: REDE, t: "Crescimento dos cadastros", fig: "cresce", ver: ["operacao.tetoCadastros"],
      p: ["Quanto os cadastros crescem de um mês para o outro, até chegar ao teto."],
      ex: "45 no mês 1 crescendo 6% ao mês: uns 80 cadastros no mês 11." },
    "operacao.tetoCadastros": { g: REDE, t: "Teto de cadastros por mês", fig: "cresce", ver: ["operacao.crescimentoCadastros"],
      p: ["O máximo de cadastros num mês. A rede não cresce para sempre no mesmo ritmo."],
      ex: "Teto de 250: mesmo crescendo 6% ao mês, os cadastros param em 250." },
    "operacao.conversao": { g: REDE, t: "Cadastros que pagam a adesão", fig: "funil",
      p: ["A parte dos cadastros que compra o kit e vira revendedor de verdade."],
      ex: "60%: de 100 cadastros, 60 entram na rede." },
    "operacao.perdaMensal": { g: REDE, t: "Perda mensal de revendedores", fig: "perda",
      p: ["A parte da rede ativa que para de comprar a cada mês. É um dos números que mais pesam no resultado."],
      ex: "4% ao mês numa rede de 500: 20 pessoas saem por mês." },
    "operacao.renovacao": { g: REDE, t: "Renovação anual dos iniciais", fig: "ciclo", ver: ["operacao.pbRenovacao"],
      p: ["No aniversário de 12 meses do plano anual, quantos revendedores iniciais renovam, com a compra de renovação. As renovações se espalham pelo ano."],
      ex: "70%: de 40 iniciais, uns 28 renovam ao longo do ano." },
    "operacao.pbRenovacao": { g: REDE, t: "PB da renovação", fig: "ciclo", ver: ["operacao.renovacao"],
      p: ["O volume da compra de renovação anual. Se for maior que a compra que libera todos os níveis, quem renova fica com a tabela toda liberada naquele mês."],
      ex: "80 pontos = R$ 240 por renovação." },

    // -------- o que os revendedores compram
    "operacao.ativacaoDez": { g: REDE, t: "Revendedores com a compra maior", fig: "ativacao", ver: ["ativacao.pbDez", "operacao.pbMedioDez"],
      p: ["A parte dos revendedores que, no mês, faz uma compra única grande o bastante para liberar todos os níveis."],
      ex: "45%: de 100 ativos, 45 compram 65 pontos ou mais de uma vez." },
    "operacao.ativacaoCinco": { g: REDE, t: "Revendedores com a compra menor", fig: "ativacao", ver: ["ativacao.pbCinco", "operacao.pbMedioCinco"],
      p: ["A parte que compra o suficiente para ficar ativa, mas só libera os primeiros níveis."],
      ex: "20%: de 100, 20 compram entre 50 e 64 pontos. Com 45% na compra maior, os outros 35 não compram no mês e ficam inativos." },
    "operacao.pbMedioDez": { g: REDE, t: "PB médio da compra maior", fig: "ativacao",
      p: ["Quanto, em média, compra quem faz a compra maior do mês."],
      ex: "70 pontos = R$ 210 por pedido." },
    "operacao.pbMedioCinco": { g: REDE, t: "PB médio da compra menor", fig: "ativacao",
      p: ["Quanto, em média, compra quem faz só a compra menor."],
      ex: "55 pontos = R$ 165 por pedido." },
    "operacao.recompraExtra": { g: REDE, t: "Revendedores com pedido extra", fig: "separados", ver: ["operacao.pbRecompraExtra"],
      p: ["A parte que faz mais um pedido separado no mês. Soma volume e bônus, mas não libera nível: vale a maior compra única."],
      ex: "25% com um pedido extra de 40 pontos: numa rede de 100, são 25 pedidos a mais, ou 1.000 pontos." },
    "operacao.pbRecompraExtra": { g: REDE, t: "PB do pedido extra", fig: "separados",
      p: ["O volume médio do pedido extra."],
      ex: "40 pontos = R$ 120 por pedido extra." },

    // -------- clientes e vendas pelo link
    "operacao.consumidores": { g: REDE, t: "Clientes por revendedor", fig: "clientes", ver: ["operacao.pedidosConsumidor", "bloco.link"],
      p: ["Quantos clientes finais, em média, cada revendedor tem comprando pela loja dele."],
      ex: "2 clientes por revendedor numa rede de 500 = 1.000 clientes." },
    "operacao.pedidosConsumidor": { g: REDE, t: "Pedidos por cliente por mês", fig: "clientes",
      p: ["Com que frequência cada cliente compra."],
      ex: "0,5 = um pedido a cada dois meses. 1.000 clientes × 0,5 = 500 pedidos no mês." },
    "operacao.ticketDigital": { g: REDE, t: "Ticket da venda pelo link", fig: "link",
      p: ["O valor médio de um pedido do cliente no preço de tabela, antes de cupom ou desconto."],
      ex: "R$ 180 por pedido." },
    "operacao.consumidorInteligente": { g: REDE, t: "Clientes como consumidor inteligente", fig: "cupom", ver: ["descontos.consumidorInteligente"],
      p: ["Clientes cadastrados que compram sempre com um desconto fixo (o desconto do consumidor inteligente, em Produto e custo). Eles não usam cupom."],
      ex: "30% dos clientes com 40% de desconto: um pedido de R$ 180 sai por R$ 108 para eles." },
    "operacao.usoCupom": { g: REDE, t: "Pedidos com cupom", fig: "cupom", ver: ["operacao.cupomMedio"],
      p: ["A parte dos pedidos dos outros clientes que usa um cupom de desconto do revendedor."],
      ex: "40% dos pedidos com cupom médio de 10%." },
    "operacao.cupomMedio": { g: REDE, t: "Cupom médio", fig: "cupom", ver: ["digital.cupomTeto"],
      p: ["O desconto médio dos cupons usados. Fica limitado ao teto do cupom (bloco Comissão do link)."],
      ex: "Cupom de 10% num pedido de R$ 180: o cliente paga R$ 162." },

    // -------- produto e preco
    "economia.reaisPorPB": { g: REGRA, t: "Preço de 1 ponto no pedido", fig: "pb", ver: ["pb", "economia.valorPB"],
      p: ["Quanto a empresa recebe, em reais, por cada ponto (PB) que o revendedor compra. É o que transforma pontos em faturamento."],
      ex: "R$ 3 por ponto: um pedido de 100 pontos rende R$ 300 de faturamento." },
    "economia.valorPB": { g: REGRA, t: "Valor do PB", fig: "pb", ver: ["pb", "economia.reaisPorPB"],
      p: ["Quanto vale, em reais, cada ponto de bônus. As porcentagens dos bônus são sobre pontos; este número transforma em dinheiro."],
      ex: "R$ 1 por ponto: 10% de um pedido de 100 pontos = 10 pontos = R$ 10. Como o pedido custou R$ 300, isso é 3,3% do valor pago." },
    "descontos.adesao": { g: REDE, t: "Desconto na adesão e renovação", fig: "desconto", ver: ["cmv"],
      p: ["Quanto o revendedor paga a menos que o cliente final no kit e na renovação. Entra na conta do custo do produto, que é medido sobre o preço ao cliente."],
      ex: "Desconto de 40% com custo do produto de 20% do preço ao cliente: o produto custa um terço do que o revendedor pagou (20 ÷ 60)." },
    "descontos.recompra": { g: REDE, t: "Desconto na recompra", fig: "desconto", ver: ["cmv"],
      p: ["O desconto do revendedor nas compras do mês, durante os 12 meses do plano anual."],
      ex: "50% de desconto: um produto de R$ 100 ao cliente sai por R$ 50; com custo de R$ 20, o produto é 40% do que o revendedor pagou." },
    "descontos.consumidorInteligente": { g: REDE, t: "Desconto do consumidor inteligente", fig: "cupom", ver: ["operacao.consumidorInteligente"],
      p: ["O desconto fixo de quem compra como consumidor inteligente."],
      ex: "40%: um pedido de R$ 180 sai por R$ 108." },
    "cmv": { g: REDE, t: "Custo do produto", fig: "produto", ver: ["descontos.recompra"],
      p: ["Quanto custa produzir ou comprar o produto, em porcentagem do preço ao cliente final.",
          "Depende do segmento: cosméticos costumam ficar perto de 20%; alimentos e moda, mais."],
      ex: "Produto vendido a R$ 100 ao cliente, com custo de 20%: custa R$ 20." },
    "pbBonifSobreQual.adesao": { g: REGRA, t: "Pontos do kit que pagam bônus", fig: "bonif", ver: ["pb"],
      p: ["Quanto dos pontos do kit paga bônus. Os pontos qualificáveis contam para meta e título; os bonificáveis pagam bônus."],
      ex: "100%: o kit de 100 pontos paga bônus sobre os 100. Com 80%, sobre 80 pontos." },
    "pbBonifSobreQual.recompra": { g: REGRA, t: "Pontos das compras do mês que pagam bônus", fig: "bonif", ver: ["pb"],
      p: ["Quanto dos pontos das compras do mês (ativação, pedido extra e renovação) paga bônus."],
      ex: "80%: um pedido de 100 pontos conta 100 para o título, mas paga bônus sobre 80." },

    // -------- custos
    "operacao.impostos": { g: REDE, t: "Impostos", fig: "custos",
      p: ["Quanto do faturamento vai para impostos."],
      ex: "12% de R$ 100 mil = R$ 12 mil." },
    "operacao.freteValor": { g: REDE, t: "Frete subsidiado por pedido", fig: "frete", ver: ["operacao.freteParcela"],
      p: ["Quanto a empresa paga do frete, por pedido, quando ela banca o frete."],
      ex: "R$ 12 em 30% dos pedidos: em 1.000 pedidos, R$ 3.600 no mês." },
    "operacao.freteParcela": { g: REDE, t: "Pedidos com frete subsidiado", fig: "frete", ver: ["operacao.freteValor"],
      p: ["A parte dos pedidos em que a empresa paga o frete."],
      ex: "30% de 1.000 pedidos = 300 pedidos × R$ 12 = R$ 3.600." },
    "operacao.cac": { g: REDE, t: "Aquisição por novo cadastro", fig: "cac",
      p: ["Quanto custa trazer cada cadastro novo: anúncio, material, evento, prêmio de lançamento. Conta sobre os cadastros, inclusive os que não pagam a adesão."],
      ex: "R$ 60 × 45 cadastros = R$ 2.700 no mês." },
    "operacao.operacaoVariavel": { g: REDE, t: "Operação variável", fig: "custos",
      p: ["Custos que crescem com as vendas: taxa do cartão, embalagem, atendimento."],
      ex: "6% de R$ 100 mil = R$ 6 mil." },
    "operacao.custoFixo": { g: REDE, t: "Custo fixo mensal", fig: "custos",
      p: ["O que a empresa gasta todo mês, vendendo ou não: equipe, aluguel, sistema, marketing."],
      ex: "R$ 22 mil por mês." },
    "operacao.investimento": { g: REDE, t: "Investimento inicial", fig: "caixa", ver: ["kpi.caixa"],
      p: ["O dinheiro colocado antes de começar. O caixa começa negativo nesse valor; o plano se paga quando o caixa volta a zero."],
      ex: "R$ 40 mil com resultado de R$ 5 mil por mês: volta em 8 meses." },

    // -------- nomes
    "empresa": { g: REGRA, t: "Nome da sua empresa", fig: "nome",
      p: ["Aparece nos títulos, no PDF e no link da simulação. Não muda a conta."] },
    "nomePlano": { g: REGRA, t: "Nome do plano", fig: "nome",
      p: ["Como você chama o seu plano. Aparece no resumo e no PDF. Não muda a conta."] },
    "nomes": { g: REGRA, t: "Nome do bônus no seu plano", fig: "nome",
      p: ["Como este bônus aparece para a sua rede, nas telas e no PDF. Só muda o nome: a conta é a mesma."],
      ex: "\"SVD Rede\" pode virar \"Bônus de Equipe\"." },

    // -------- resultado e conceitos
    "cenarios": { g: RES, t: "Cenários: conservador, base e expansão", fig: "cenarios",
      p: ["O base usa os números que você colocou em Rede e custos. O conservador cresce mais devagar e perde mais gente; a expansão, o contrário.",
          "Olhar os três ajuda a ver se o plano aguenta um ano ruim."],
      ex: "No conservador, os cadastros são 60% do base e a perda mensal sobe 2 pontos (de 4% para 6%)." },
    "kpi.ativos": { g: RES, t: "Revendedores ativos no mês 12", fig: "cresce",
      p: ["Quantos revendedores estão na rede no último mês da projeção: os iniciais e os que entraram, menos os que saíram ou não renovaram."] },
    "kpi.faturamento": { g: RES, t: "Faturamento no mês 12", fig: "cresce",
      p: ["Tudo o que a empresa recebe no mês 12, pelo valor pago: kits, compras do mês, renovações, vendas pelo link e assinaturas."] },
    "kpi.bonus": { g: RES, t: "Bônus projetados no ano", fig: "bonus100",
      p: ["A soma de todos os bônus e comissões dos 12 meses. Já desconta quem não recebe por estar inativo ou sem título."] },
    "kpi.caixa": { g: RES, t: "Caixa no fim do ano", fig: "caixa", ver: ["operacao.investimento"],
      p: ["Começa negativo no investimento inicial e soma o resultado de cada mês. Positivo: o dinheiro investido já voltou."] },
    "teto-pedido": { g: RES, t: "O que um pedido distribui, no máximo", fig: "teto",
      p: ["Se todo mundo acima estiver ativo e com título, quanto um pedido de 100 pontos paga em bônus, somando todas as tabelas.",
          "Na prática sai menos: só recebe quem está ativo e qualificado. É o número para comparar com a margem do produto."],
      ex: "Recompra de 100 pontos (R$ 300) no Plano SVD: até R$ 75 em bônus, ou 25% do valor pago." },
    "modelos": { g: REGRA, t: "Modelos de plano", fig: "modelos",
      p: ["Pontos de partida prontos. O Plano SVD vem completo; o Unilevel simples é mais enxuto; Do zero começa com tudo desligado.",
          "Trocar de modelo muda só as regras do plano. A rede e os custos continuam como estão."] },
    "rodape.payout": { g: RES, t: "Bônus no mês 12", fig: "bonus100", ver: ["teto-pedido"],
      p: ["Quanto do faturamento do mês 12 volta para a rede em bônus e comissões."],
      ex: "19% = de cada R$ 100 vendidos, R$ 19 viram bônus." },
    "rodape.sobra": { g: RES, t: "Sobra no mês 12", fig: "sobra100",
      p: ["O que fica de cada R$ 100 vendidos depois de bônus, produto, impostos, frete e operação. Ainda falta pagar o custo fixo e a aquisição de cadastros.",
          "15% ou mais: o plano fecha a conta. De 5% a 15%: no limite. De 0 a 5%: frágil. Negativa: quebra."],
      ex: "28% = sobram R$ 28 de cada R$ 100 para pagar o custo fixo e dar lucro." },
    "rodape.caixa": { g: RES, t: "Caixa em 12 meses", fig: "caixa", ver: ["operacao.investimento"],
      p: ["Começa negativo no investimento inicial e soma o resultado de cada mês. Positivo: o dinheiro investido já voltou."] },
    "pb": { g: CONC, t: "PB (pontos)", fig: "pb", ver: ["economia.reaisPorPB", "economia.valorPB"],
      p: ["O plano conta tudo em pontos (PB), não em reais. Cada produto vale um número de pontos; metas, títulos e bônus são calculados sobre eles.",
          "Assim a empresa pode mudar o preço sem mudar o plano. Dois números convertem pontos em reais: o faturamento por ponto e o valor pago por ponto no bônus."],
      ex: "Pedido de 100 pontos: a empresa recebe R$ 300 (R$ 3 por ponto). Um bônus de 10% vale 10 pontos = R$ 10 (R$ 1 por ponto)." }
  };
  // a caixa de compressao e o VML aparecem com o caminho do campo
  E["ativacao.compressao"] = E.compressao;
  E["titulos.vml"] = E.vml;

  // premissas dos cenarios: o texto do campo + como o ajuste funciona
  var MULT = { novosCadastros: 1, crescimentoCadastros: 1, consumidores: 1 };
  // exemplos com os ajustes do Plano SVD (cenarios.conservador / cenarios.expansao)
  var EXC = {
    novosCadastros: "Base de 45 cadastros: conservador × 0,6 = 27; expansão × 1,5 = uns 68.",
    crescimentoCadastros: "Base de 6% ao mês: conservador × 0,5 = 3%; expansão × 1,5 = 9%.",
    consumidores: "Base de 2 clientes por revendedor: conservador × 0,7 = 1,4; expansão × 1,3 = 2,6.",
    conversao: "Base de 60%: conservador − 10 = 50%; expansão + 10 = 70%.",
    perdaMensal: "Base de 4% ao mês: conservador + 2 = 6%; expansão − 1 = 3%.",
    ativacaoDez: "Base de 45%: conservador − 10 = 35%; expansão + 10 = 55%."
  };
  ["novosCadastros", "crescimentoCadastros", "conversao", "perdaMensal", "ativacaoDez", "ativacaoCinco", "consumidores", "renovacao", "pedidosConsumidor"].forEach(function (k) {
    var b = E["operacao." + k];
    if (!b) return;
    E["cenario." + k] = { g: RES, t: b.t + " nos cenários", fig: "cenarios", ver: ["operacao." + k, "cenarios"],
      p: [b.p[0], MULT[k]
        ? "Nos cenários, este número multiplica o do base: 0,6 = 60% do base; 1,5 = 50% a mais. O base fica sempre × 1."
        : "Nos cenários, este número soma pontos ao do base: −10 tira 10 pontos percentuais; +10 acrescenta. O base fica sempre + 0."],
      ex: EXC[k] || (MULT[k] ? "Com 0,8, o conservador usa 80% do número do base." : "Com +5, um base de 20% vira 25% naquele cenário.") };
  });

  // ------------------------------------------------------------- chaves
  function norm(k) {
    k = String(k == null ? "" : k);
    var m = k.match(/^cenarios\.(conservador|expansao)\.(.+)$/);
    if (m) return "cenario." + m[2];
    if (/^nomes\./.test(k)) return "nomes";
    var b = k.match(/^bonus\.([A-Za-z]+)\.(ligado|cenarioAlternativo)$/);
    if (b) return "bloco." + b[1];
    return k.split(".").filter(function (s) { return !/^\d+$/.test(s); }).join(".");
  }
  function esc(s) { return String(s == null ? "" : s).replace(/[&<>"']/g, function (c) { return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]; }); }
  function tem(k) { return Object.prototype.hasOwnProperty.call(E, norm(k)); }
  function botao(k, rotulo) {
    var n = norm(k);
    if (!tem(n)) return "";
    var r = rotulo || E[n].t;
    return '<span class="sim-aj" role="button" tabindex="0" data-ajuda="' + esc(n) + '" aria-label="O que é: ' + esc(r) + '?" title="O que é isso?">?</span>';
  }

  // -------------------------------------------------------------- modal
  var fundoEl = null, caixaEl = null, origem = null, overflowAntes = "";
  function montar() {
    if (fundoEl) return;
    fundoEl = document.createElement("div");
    fundoEl.className = "sim-aj-fundo";
    fundoEl.hidden = true;
    fundoEl.innerHTML = '<div class="sim-aj-caixa" role="dialog" aria-modal="true" aria-labelledby="sim-aj-t" tabindex="-1"></div>';
    document.body.appendChild(fundoEl);
    caixaEl = fundoEl.firstChild;
    fundoEl.addEventListener("mousedown", function (ev) { if (ev.target === fundoEl) fechar(); });
    caixaEl.addEventListener("click", function (ev) {
      var t = ev.target.closest("[data-aj-fechar]");
      if (t) { fechar(); return; }
      var ir = ev.target.closest("[data-aj-ir]");
      if (ir) { preencher(ir.getAttribute("data-aj-ir")); var h = caixaEl.querySelector("h2"); if (h) h.focus(); caixaEl.scrollTop = 0; }
    });
  }
  function preencher(n) {
    var e = E[n], d = FIG[e.fig];
    var ver = (e.ver || []).filter(function (v) { return E[v] && v !== n; });
    caixaEl.innerHTML =
      '<button type="button" class="sim-aj-x" data-aj-fechar aria-label="Fechar">×</button>' +
      '<p class="sim-aj-selo">' + esc(e.g || "Entenda") + "</p>" +
      '<h2 id="sim-aj-t" tabindex="-1">' + esc(e.t) + "</h2>" +
      (d ? '<figure class="sim-aj-fig">' + d() + "</figure>" : "") +
      '<div class="sim-aj-txt">' + e.p.map(function (x) { return "<p>" + esc(x) + "</p>"; }).join("") + "</div>" +
      (e.ex ? '<div class="sim-aj-ex"><strong>Exemplo</strong><p>' + esc(e.ex) + "</p></div>" : "") +
      (e.dica ? '<p class="sim-aj-dica"><strong>Dica:</strong> ' + esc(e.dica) + "</p>" : "") +
      (ver.length ? '<div class="sim-aj-ver"><span>Veja também</span>' + ver.map(function (v) {
        return '<button type="button" data-aj-ir="' + esc(v) + '">' + esc(E[v].t) + "</button>";
      }).join("") + "</div>" : "") +
      '<div class="sim-aj-acoes"><button type="button" class="sim-aj-ok" data-aj-fechar>Entendi</button></div>';
  }
  function abrir(k) {
    var n = norm(k);
    if (!tem(n)) return;
    montar();
    var jaAberto = !fundoEl.hidden;
    if (!jaAberto) origem = document.activeElement;
    preencher(n);
    if (!jaAberto) {
      overflowAntes = document.documentElement.style.overflow;
      document.documentElement.style.overflow = "hidden";
      fundoEl.hidden = false;
      document.addEventListener("keydown", teclaModal, true);
    }
    caixaEl.scrollTop = 0;
    var x = caixaEl.querySelector(".sim-aj-x");
    if (x) x.focus();
  }
  function fechar() {
    if (!fundoEl || fundoEl.hidden) return;
    fundoEl.hidden = true;
    document.documentElement.style.overflow = overflowAntes;
    document.removeEventListener("keydown", teclaModal, true);
    if (origem && document.contains(origem) && origem.focus) origem.focus();
    origem = null;
  }
  function teclaModal(ev) {
    if (ev.key === "Escape") { ev.preventDefault(); ev.stopPropagation(); fechar(); return; }
    if (ev.key !== "Tab") return;
    var f = [].slice.call(caixaEl.querySelectorAll("button, [href], [tabindex]:not([tabindex='-1'])")).filter(function (el) { return !el.disabled && el.offsetParent !== null; });
    if (!f.length) return;
    var i = f.indexOf(document.activeElement);
    if (ev.shiftKey && (i <= 0)) { ev.preventDefault(); f[f.length - 1].focus(); }
    else if (!ev.shiftKey && (i === f.length - 1 || i < 0)) { ev.preventDefault(); f[0].focus(); }
  }

  // "?" em qualquer lugar da pagina: captura, pra label/checkbox/bloco nao reagirem
  function alvo(ev) { var t = ev.target; return t && t.closest ? t.closest("[data-ajuda]") : null; }
  document.addEventListener("click", function (ev) {
    var t = alvo(ev);
    if (!t) return;
    ev.preventDefault(); ev.stopPropagation();
    abrir(t.getAttribute("data-ajuda"));
  }, true);
  document.addEventListener("keydown", function (ev) {
    if (ev.key !== "Enter" && ev.key !== " " && ev.key !== "Spacebar") return;
    var t = alvo(ev);
    if (!t) return;
    ev.preventDefault(); ev.stopPropagation();
    abrir(t.getAttribute("data-ajuda"));
  }, true);

  // dados: usado por scripts/svd-doc-ia.js pra gerar /simulador/ia/ com os mesmos textos
  window.SIMAJUDA = { tem: tem, botao: botao, abrir: abrir, fechar: fechar, chaves: function () { return Object.keys(E); },
    dados: function (k) { var e = E[norm(k)]; return e ? { t: e.t, p: e.p, ex: e.ex, dica: e.dica } : null; } };
})();
