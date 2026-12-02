/*
 * Simulador guiado (wizard) — perguntas em linguagem simples -> plano do motor.
 * Sistema Venda Direta · 2026-12-02
 *
 * POR QUE ISSO EXISTE: o /simulador/ expoe as ~70 premissas do motor (PB,
 * compressao, niveis 50·5·5·5…, unilevel, pool). Usuario, 02/12: "o simulador
 * ainda ta bem confuso... imagina pra uma pessoa leiga usar... montar uma
 * ferramenta tipo wizard, aonde vamos perguntando... o usuario poderia
 * adicionar varios planos, comparar eles".
 *
 * Este modulo e so a TRADUCAO: cada resposta vira um pedaco da configuracao do
 * motor (js/simulador-plano.js, que nao muda). Quem calcula continua sendo o
 * SIM.simular; o "Ajuste fino" abre o simulador completo com a mesma config.
 *
 * Os valores de cada opcao (custo do produto por segmento, PB por real, etc.)
 * sao PONTO DE PARTIDA de simulacao, mostrados no resultado como premissas que
 * a pessoa troca — nao sao dado de mercado.
 *
 * O "quanto devolver pra rede" nao e uma tabela de niveis: e um alvo de % do
 * faturamento. calibrar() escala as tabelas de bonus ate o mes 12 do cenario
 * base bater o alvo. E a unica pergunta de bonus que um leigo sabe responder.
 *
 * Funcao pura, testavel no node: require("./simulador-wizard.js")(SIM).
 */
(function (raiz) {
  "use strict";

  function fabrica(SIM) {
    function clone(o) { return JSON.parse(JSON.stringify(o)); }
    function arred(v, passo) { return Math.round(v / passo) * passo; }

    // ------------------------------------------------------------ perguntas
    // icone = chave do desenho em simulador-wizard-tela.js
    var PERGUNTAS = [
      { id: "segmento", titulo: "O que a sua empresa vende?",
        ajuda: "Serve pra estimar quanto custa o produto que sai em cada venda.",
        opcoes: [
          { v: "cosmeticos", rot: "Cosméticos e perfumaria", icone: "frasco" },
          { v: "suplementos", rot: "Suplementos e bem-estar", icone: "folha" },
          { v: "moda", rot: "Moda e acessórios", icone: "camiseta" },
          { v: "alimentos", rot: "Alimentos e bebidas", icone: "xicara" },
          { v: "casa", rot: "Casa e utilidades", icone: "casa" },
          { v: "outro", rot: "Outro produto", icone: "caixa" }
        ] },
      { id: "rede", titulo: "Quantos revendedores você tem hoje?",
        ajuda: "Se está começando, conte só você e os primeiros parceiros.",
        opcoes: [
          { v: 10, rot: "Estou começando", desc: "até 10 pessoas", icone: "semente" },
          { v: 40, rot: "Até 50", icone: "pessoa" },
          { v: 120, rot: "De 50 a 200", icone: "pessoas" },
          { v: 500, rot: "De 200 a 1.000", icone: "grupo" },
          { v: 1500, rot: "Mais de 1.000", icone: "multidao" }
        ] },
      { id: "novos", titulo: "Quantas pessoas novas você espera trazer por mês?",
        ajuda: "Gente que entra na rede comprando o kit. Na dúvida, escolha a menor.",
        opcoes: [
          { v: 10, rot: "Umas 10", icone: "mais1" },
          { v: 30, rot: "Umas 30", icone: "mais2" },
          { v: 60, rot: "Umas 60", icone: "mais3" },
          { v: 120, rot: "Mais de 100", icone: "foguete" }
        ] },
      { id: "kit", titulo: "Quanto custa o kit de entrada?",
        ajuda: "É o que o revendedor paga pra entrar: produtos pra começar a vender.",
        opcoes: [
          { v: 150, rot: "R$ 150", desc: "kit pequeno", icone: "pacote" },
          { v: 300, rot: "R$ 300", desc: "kit médio", icone: "pacote" },
          { v: 500, rot: "R$ 500", desc: "kit grande", icone: "pacote" },
          { v: 1000, rot: "R$ 1.000", desc: "kit completo", icone: "pacote" }
        ] },
      { id: "minimo", titulo: "Quanto o revendedor compra por mês pra continuar ativo?",
        ajuda: "A compra mínima mensal. Quem compra recebe os bônus daquele mês.",
        opcoes: [
          { v: 90, rot: "R$ 90", icone: "carrinho" },
          { v: 150, rot: "R$ 150", icone: "carrinho" },
          { v: 200, rot: "R$ 200", icone: "carrinho" },
          { v: 300, rot: "R$ 300", icone: "carrinho" }
        ] },
      { id: "modelo", titulo: "Como você quer premiar quem traz gente nova?",
        ajuda: "Você pode mudar depois e comparar os modelos lado a lado.",
        opcoes: [
          { v: "unilevel", rot: "Simples", desc: "Ganha quem indicou e mais algumas gerações abaixo dele.", icone: "arvore" },
          { v: "svd", rot: "Completo", desc: "Indicação, gerações, carreira com títulos e prêmios pra líderes.", icone: "degraus" },
          { v: "binario", rot: "Duas equipes", desc: "Cada um monta duas equipes e ganha sobre a menor (binário).", icone: "binario" },
          { v: "sugerir", rot: "Não sei, me sugira", desc: "Começamos pelo simples, que é o mais fácil de explicar pra rede.", icone: "duvida" }
        ] },
      // 02/12/2026 — usuario: "pega o teto do bonus que tem no plano [de
      // referencia]". A pergunta virou o TETO por pedido (o que o dono do plano
      // decide de verdade), em fracao do teto do Plano SVD: ate R$ 25 de cada
      // R$ 100 na recompra e R$ 36,67 no kit (SIM.tetoPorPedido). Quanto volta
      // NA PRATICA (nem toda a rede acima se qualifica) e resultado, nao pergunta.
      // Rotulos e descricoes saem do proprio plano (ver tetosDoNivel).
      { id: "generosidade", titulo: "Quanto o plano pode pagar de bônus, no máximo, em cada pedido?",
        ajuda: "É o teto: quanto de cada pedido vira bônus quando toda a rede acima está qualificada. Na prática volta menos — o resultado mostra quanto.",
        opcoes: [
          { v: 60, rot: "Econômico", icone: "cofre" },
          { v: 80, rot: "Equilibrado", icone: "balanca" },
          { v: 100, rot: "No teto do Plano SVD", icone: "presente" }
        ] },
      { id: "online", titulo: "Os revendedores vão vender pela internet?",
        ajuda: "Cada um com a própria loja/link: o cliente compra direto e o revendedor ganha comissão.",
        opcoes: [
          { v: "sim", rot: "Sim, com link próprio", icone: "link" },
          { v: "nao", rot: "Não, só venda pessoal", icone: "aperto" }
        ] },
      { id: "custos", titulo: "Quanto custa manter a empresa por mês?",
        ajuda: "Equipe, aluguel, sistema, marketing — tudo que você paga vendendo ou não.",
        opcoes: [
          { v: 8000, rot: "Até R$ 10 mil", icone: "predio" },
          { v: 20000, rot: "Cerca de R$ 20 mil", icone: "predio" },
          { v: 40000, rot: "Cerca de R$ 40 mil", icone: "predio" },
          { v: 80000, rot: "R$ 80 mil ou mais", icone: "predio" }
        ] },
      { id: "investimento", titulo: "Quanto você vai investir pra começar?",
        ajuda: "Estoque inicial, lançamento, sistema. O resultado mostra quando ele volta.",
        opcoes: [
          { v: 20000, rot: "Até R$ 20 mil", icone: "carteira" },
          { v: 50000, rot: "Cerca de R$ 50 mil", icone: "carteira" },
          { v: 100000, rot: "Cerca de R$ 100 mil", icone: "carteira" },
          { v: 250000, rot: "R$ 250 mil ou mais", icone: "carteira" }
        ] }
    ];

    // custo do produto, % do preco ao consumidor — ponto de partida por segmento
    var CMV = { cosmeticos: 20, suplementos: 22, moda: 35, alimentos: 40, casa: 35, outro: 30 };
    var NOME_SEGMENTO = {};
    PERGUNTAS[0].opcoes.forEach(function (o) { NOME_SEGMENTO[o.v] = o.rot; });

    var PADRAO = { segmento: "cosmeticos", rede: 40, novos: 30, kit: 300, minimo: 200, modelo: "unilevel",
                   generosidade: 80, online: "sim", custos: 20000, investimento: 50000 };

    // teto do plano de referencia (Plano SVD): o maximo que um pedido distribui
    // com toda a rede acima qualificada
    var REF = SIM.planoPadrao();
    var TETO_REF = {
      recompra: SIM.tetoPorPedido(REF, "recompra").pct,   // 25%
      adesao: SIM.tetoPorPedido(REF, "adesao").pct,       // 36,67%
      link: REF.bonus.link.taxa,                          // 25%
      liderancaDigital: REF.bonus.liderancaDigital.taxa   // 5%
    };
    function tetosDoNivel(nivel) {
      var k = nivel / 100;
      return { recompra: TETO_REF.recompra * k, adesao: TETO_REF.adesao * k, link: TETO_REF.link * k,
               liderancaDigital: TETO_REF.liderancaDigital * k };
    }
    // descricao de cada opcao com os numeros reais do teto
    PERGUNTAS.filter(function (q) { return q.id === "generosidade"; })[0].opcoes.forEach(function (o) {
      var t = tetosDoNivel(o.v);
      o.desc = "Até R$ " + Math.round(t.recompra) + " de cada R$ 100 na recompra e R$ " + Math.round(t.adesao) + " no kit" +
        (o.v === 100 ? " — o máximo do plano de referência" : "");
    });

    function completar(resp) {
      var r = {};
      Object.keys(PADRAO).forEach(function (k) { r[k] = resp && resp[k] !== undefined && resp[k] !== null ? resp[k] : PADRAO[k]; });
      // planos salvos na 1a versao do prototipo (02/12, manha) guardavam o alvo
      // em R$ (15/20/25); hoje a resposta e o nivel do teto (60/80/100)
      var antigo = { 15: 60, 20: 80, 25: 100 };
      if (antigo[r.generosidade]) r.generosidade = antigo[r.generosidade];
      return r;
    }

    // ---------------------------------------------------------- calibragem
    function payout(cfg) {
      var u = SIM.simular(cfg, "base", 12).meses[11];
      return u.faturamento > 0 ? u.bonusTotal / u.faturamento * 100 : 0;
    }
    // Teto de um pedido de recompra no plano (inclui o binario, que o
    // tetoPorPedido do motor nao soma: ele e calculado sobre a perna menor)
    function tetoRecompra(cfg) {
      var t = SIM.tetoPorPedido(cfg, "recompra").pct, B = cfg.bonus;
      if (B.binario.ligado) t += B.binario.taxa * cfg.economia.valorPB / cfg.economia.reaisPorPB * cfg.pbBonifSobreQual.recompra / 100;
      return t;
    }
    function fatiaInicio(cfg) {
      var x = SIM.tetoPorPedido(cfg, "adesao");
      var it = x.itens.filter(function (i) { return i.k === "inicio"; })[0];
      return it && x.pago > 0 ? it.valor / x.pago * 100 : 0;
    }
    // Leva as tabelas do modelo ate o teto escolhido: rede/binario/carreira/
    // lideranca/conquistas pelo teto da recompra; o bonus de inicio pelo que
    // falta pro teto do kit; link e lideranca digital direto na taxa.
    function calibrar(base, nivel) {
      var alvo = tetosDoNivel(nivel), cfg = clone(base), B = cfg.bonus;
      function esc(lista, f, passo) { return lista.map(function (x) { return Math.max(0, arred(x * f, passo)); }); }
      var atual = tetoRecompra(cfg), f = atual > 0 ? alvo.recompra / atual : 1;
      B.rede.niveis = esc(B.rede.niveis, f, 0.5);
      B.lideranca.geracoes = esc(B.lideranca.geracoes, f, 0.25);
      B.conquistas.fundo = Math.max(0, arred(B.conquistas.fundo * f, 0.5));
      B.binario.taxa = Math.max(0, arred(B.binario.taxa * f, 0.5));
      cfg.titulos = cfg.titulos.map(function (t) { var n = clone(t); n.taxa = Math.max(0, arred(t.taxa * f, 0.5)); return n; });
      if (B.inicio.ligado) {
        var ini = fatiaInicio(cfg), resto = SIM.tetoPorPedido(cfg, "adesao").pct - ini, quer = alvo.adesao - resto;
        if (ini > 0 && quer > 0) B.inicio.niveis = esc(B.inicio.niveis, quer / ini, 0.5);
      }
      if (B.link.ligado) B.link.taxa = arred(alvo.link, 0.5);
      if (B.liderancaDigital.ligado) B.liderancaDigital.taxa = arred(alvo.liderancaDigital, 0.5);
      return cfg;
    }

    // ------------------------------------------------------ resposta -> plano
    function montarPlano(resp) {
      var r = completar(resp);
      var modelo = r.modelo === "sugerir" ? "unilevel" : r.modelo;
      var cfg = SIM.aplicarModelo(SIM.planoPadrao(), modelo);
      var rp = cfg.economia.reaisPorPB, op = cfg.operacao;
      cfg.nomePlano = "Meu plano";
      cfg.cmv = CMV[r.segmento] || 30;

      // kit unico; renovacao anual com kit do mesmo tamanho
      var pbKit = Math.max(10, Math.round(r.kit / rp));
      cfg.adesao.opcoes = [{ pb: pbKit, peso: 100 }];
      cfg.adesao.promo.ligada = false;
      op.pbRenovacao = pbKit;

      // compra minima: libera a tabela toda; ~3/4 dela libera os primeiros niveis
      var pbMin = Math.max(10, Math.round(r.minimo / rp));
      cfg.ativacao.pbDez = pbMin;
      cfg.ativacao.pbCinco = Math.max(5, Math.round(pbMin * 0.77));
      op.pbMedioDez = Math.round(pbMin * 1.08);
      op.pbMedioCinco = Math.round(cfg.ativacao.pbCinco * 1.1);

      // rede de hoje e ritmo de entrada
      op.consultoresIniciais = r.rede;
      op.linhasFundadoras = r.rede >= 1000 ? 12 : r.rede >= 300 ? 8 : 4;
      op.novosCadastros = r.novos;
      op.tetoCadastros = Math.max(r.novos * 5, 50);

      if (r.online === "nao") {
        cfg.bonus.link.ligado = false;
        cfg.bonus.liderancaDigital.ligado = false;
        op.consumidores = 0;
      } else {
        cfg.bonus.link.ligado = true;
      }

      op.custoFixo = r.custos;
      op.investimento = r.investimento;

      cfg = SIM.normalizar(cfg);
      return calibrar(cfg, r.generosidade);
    }

    // ------------------------------------------------------------- leitura
    var CENARIOS = { conservador: "Cauteloso", base: "Provável", expansao: "Otimista" };

    // O veredito do motor olha so a margem de cada venda: "fecha a conta" com o
    // caixa em −R$ 135 mil no mes 12 confundia (visto no prototipo, 02/12). Pro
    // leigo a pergunta e "isso se paga?": a situacao junta margem, resultado do
    // mes (ja com custo fixo) e retorno do investimento, em ordem de gravidade.
    function situacao(v, u, total) {
      if (v.nivel === "quebra") return "quebra";   // cada venda perde dinheiro
      if (u.resultado < 0) return "custo-fixo";    // a margem nao paga o custo fixo
      if (!total.retorno) return "demora";         // da lucro, investimento volta depois
      if (v.nivel !== "fecha") return "apertado";  // se paga com margem fina
      return "paga";
    }

    function resumo(cfg, cenario) {
      var res = SIM.simular(cfg, cenario || "base", 12), u = res.meses[11], fat = u.faturamento || 1;
      var v = SIM.veredito(res);
      var pct = function (x) { return x / fat * 100; };
      var fretOp = u.frete + u.operacao;
      return {
        cenario: cenario || "base",
        ativos: Math.round(u.ativos),
        faturamentoMes: u.faturamento,
        faturamentoAno: res.total.faturamento,
        bonusMes: u.bonusTotal,
        // para onde vao R$ 100 vendidos no mes 12
        por100: {
          bonus: pct(u.bonusTotal), produto: pct(u.cmv), impostos: pct(u.impostos),
          freteOperacao: pct(fretOp), sobra: pct(u.contribuicao)
        },
        sobraPct: v.sobra,
        payoutPct: v.payout,
        nivel: v.nivel,
        situacao: situacao(v, u, res.total),
        resultadoMes: u.resultado,
        caixaFinal: res.total.caixaFinal,
        caixaMinimo: res.total.caixaMinimo,
        retorno: res.total.retorno,
        equilibrio: res.total.equilibrio,
        caixaMeses: res.meses.map(function (m) { return m.caixa; }),
        resultadoMeses: res.meses.map(function (m) { return m.resultado; })
      };
    }

    // Dicas CALCULADAS: cada uma roda o plano de novo com uma mudanca e mostra o
    // numero que muda. Nada de regra de bolso.
    function dicas(resp) {
      var r = completar(resp), base = resumo(montarPlano(r)), out = [];
      if (r.generosidade > 60) {
        var menos = completar(Object.assign({}, r, { generosidade: r.generosidade - 20 }));
        var s = resumo(montarPlano(menos));
        out.push({ tipo: "bonus", alt: { generosidade: menos.generosidade },
          texto: "Com um teto menor (até R$ " + Math.round(tetosDoNivel(menos.generosidade).recompra) + " de cada R$ 100 na recompra), sobrariam R$ " + Math.round(s.por100.sobra) +
            " de cada R$ 100 vendidos (hoje: R$ " + Math.round(base.por100.sobra) + ")" +
            (s.retorno && (!base.retorno || s.retorno < base.retorno) ? " e o investimento voltaria no mês " + s.retorno + "." : ".") });
      }
      if (!base.retorno) {
        var achou = null;
        [1.5, 2, 3, 4].some(function (f) {
          var alt = completar(Object.assign({}, r, { novos: Math.round(r.novos * f) }));
          var s2 = resumo(montarPlano(alt));
          if (s2.retorno) { achou = { novos: alt.novos, mes: s2.retorno }; return true; }
          return false;
        });
        out.push({ tipo: "caixa", alt: achou ? { novos: achou.novos } : null,
          texto: achou
            ? "Pro investimento voltar em 12 meses, a rede precisaria trazer umas " + achou.novos + " pessoas novas por mês (volta no mês " + achou.mes + ")."
            : "Mesmo com 4 vezes mais gente entrando, o investimento não volta em 12 meses: o custo fixo pesa mais que a margem. Vale rever o custo mensal ou o tamanho do bônus." });
      }
      // so vale dizer quando o caixa desce ALEM do investimento inicial
      if (base.caixaMinimo < -r.investimento - 1000) {
        out.push({ tipo: "folego", alt: null,
          texto: "Além do investimento, a empresa precisa de mais " + moeda(-base.caixaMinimo - r.investimento) +
            " de fôlego: no pior mês o caixa chega a " + moeda(base.caixaMinimo) + "." });
      }
      return out;
    }

    function moeda(v) {
      var a = Math.abs(v), s;
      if (a >= 1e6) s = "R$ " + (a / 1e6).toFixed(1).replace(".", ",") + " mi";
      else if (a >= 1e4) s = "R$ " + Math.round(a / 1e3) + " mil";
      else s = "R$ " + Math.round(a).toLocaleString("pt-BR");
      return (v < 0 ? "−" : "") + s;
    }

    // link pro simulador completo com a mesma config (mesmo formato do #p= de la)
    function pacoteCompleto(cfg, cenario) {
      return { v: cfg.versao, c: cenario || "base", d: SIM.diferenca(SIM.planoPadrao(cfg.versao), cfg) || {} };
    }

    return { PERGUNTAS: PERGUNTAS, PADRAO: PADRAO, CMV: CMV, NOME_SEGMENTO: NOME_SEGMENTO, CENARIOS: CENARIOS,
             TETO_REF: TETO_REF, tetosDoNivel: tetosDoNivel, tetoRecompra: tetoRecompra,
             completar: completar, montarPlano: montarPlano, calibrar: calibrar, payout: payout,
             resumo: resumo, dicas: dicas, moeda: moeda, pacoteCompleto: pacoteCompleto };
  }

  if (typeof module !== "undefined" && module.exports) module.exports = fabrica;
  if (raiz.SIM) raiz.SIMW = fabrica(raiz.SIM);
})(typeof window !== "undefined" ? window : globalThis);
