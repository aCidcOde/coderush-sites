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
      // MARGEM NA FRENTE (10/12/2026). Usuario: "percebi que o produto altera a
      // margem de lucro.. melhor voce por a margem media de lucro do que o tipo do
      // produto. Ou por isso descrito nas opcoes". O valor continua sendo o
      // segmento (links, codigo curto e IA nao mudam); o rotulo e a margem media
      // (100 - CMV abaixo) e o tipo de produto vira a descricao (seg).
      { id: "segmento", titulo: "Qual a margem do seu produto?",
        ajuda: "Margem é o que sobra do preço de venda depois de pagar o produto: com margem de 80%, o que você vende a R$ 100 custou R$ 20. Não sabe a sua? Escolha pelo tipo de produto.",
        opcoes: [
          { v: "digital", rot: "Margem de 95%", seg: "Produtos digitais", desc: "Produtos digitais: cursos, apps, assinaturas", icone: "digital" },
          { v: "cosmeticos", rot: "Margem de 80%", seg: "Cosméticos e perfumaria", desc: "Cosméticos e perfumaria", icone: "frasco" },
          { v: "suplementos", rot: "Margem de 78%", seg: "Suplementos e bem-estar", desc: "Suplementos e bem-estar", icone: "folha" },
          { v: "outro", rot: "Margem de 70%", seg: "Outro produto", desc: "Outros produtos: casa, utilidades, eletrônicos", icone: "caixa" },
          { v: "moda", rot: "Margem de 65%", seg: "Moda e acessórios", desc: "Moda e acessórios", icone: "camiseta" },
          { v: "alimentos", rot: "Margem de 60%", seg: "Alimentos e bebidas", desc: "Alimentos e bebidas", icone: "xicara" }
        ] },
      { id: "rede", titulo: "Quantos revendedores você tem hoje?",
        ajuda: "Se está começando, conte só você e os primeiros parceiros.",
        opcoes: [
          { v: 10, rot: "Estou começando", desc: "até 10 pessoas", icone: "semente" },
          { v: 40, rot: "Até 50", icone: "pessoa" },
          { v: 120, rot: "De 50 a 200", icone: "pessoas" },
          { v: 300, rot: "De 200 a 500", icone: "grupo" },
          { v: 750, rot: "De 500 a 1.000", icone: "multidao" },
          { v: 1500, rot: "Mais de 1.000", icone: "globo" }
        ] },
      { id: "novos", titulo: "Quantas pessoas novas você espera trazer por mês?",
        ajuda: "Gente que entra na rede pagando a entrada (kit ou pedido mínimo). Na dúvida, escolha a menor.",
        opcoes: [
          { v: 10, rot: "Umas 10", icone: "mais1" },
          { v: 30, rot: "Umas 30", icone: "mais2" },
          { v: 60, rot: "Umas 60", icone: "mais3" },
          { v: 120, rot: "Mais de 100", icone: "foguete" }
        ] },
      // usuario, 02/12: "pode ser kit ou pedido minimo" — no motor e a mesma
      // coisa (adesao em PB), so muda como o dono do plano chama
      // e virou slider (usuario: "kd o seletor de preco nessa fase?")
      { id: "kit", tipo: "faixa", formato: "reais", titulo: "Quanto o revendedor paga pra entrar?",
        ajuda: "Pode ser um kit de entrada ou um pedido mínimo de produtos pra começar a vender. Arraste pra escolher.",
        min: 50, max: 2000, passo: 10, icone: "pacote", opcoes: [] },
      // usuario, 02/12: "poe uma select pra ele selecionar de 10 a 500 reais por
      // mes... vai mostrando de acordo que ele vai arrastando o slider"
      { id: "minimo", tipo: "faixa", titulo: "Quanto o revendedor compra por mês pra continuar ativo?",
        ajuda: "A compra mínima mensal. Quem compra recebe os bônus daquele mês. Arraste pra escolher.",
        min: 10, max: 500, passo: 10, icone: "carrinho", opcoes: [] },
      { id: "modelo", titulo: "Como você quer premiar quem traz gente nova?",
        ajuda: "Você pode mudar depois e comparar os modelos lado a lado.",
        opcoes: [
          { v: "unilevel", rot: "Simples", desc: "Ganha quem indicou e mais algumas gerações abaixo dele.", icone: "arvore" },
          { v: "svd", rot: "Completo", desc: "Indicação, gerações, carreira com títulos e prêmios pra líderes.", icone: "degraus" },
        ] },
      // VENDAS PRA CLIENTES (02/12/2026). Era "os revendedores vao vender pela
      // internet? sim/nao" — usuario: "qual diferenca faz? ta mto superficial".
      // O sim/nao escondia tres premissas (2 clientes por revendedor, R$ 180,
      // compra a cada 2 meses) que mudavam quase metade do faturamento, e o "nao"
      // sumia com clientes que na vida real compram pelo revendedor. Agora sao
      // elas, explicitas. Canal (loja online ou pedido anotado) nao muda a conta.
      // A comissao e o lucro do revendedor na venda: nao depende do teto de bonus.
      { id: "clientes", tipo: "clientes", titulo: "Quanto os revendedores vendem pros clientes deles?",
        ajuda: "Além do que compra pra si, o revendedor vende pra clientes finais — pela loja online dele ou anotando o pedido. Pra conta, tanto faz o canal: importam o volume e a comissão.",
        icone: "pessoas", opcoes: [],
        itens: [
          { k: "clientes", rot: "Clientes por revendedor", ajuda: "quantos compram dele por mês", icone: "pessoas", min: 0, max: 10, passo: 1, padrao: 1, formato: "clientes" },
          { k: "ticket", rot: "Quanto cada cliente gasta", ajuda: "valor médio de uma compra", icone: "carrinho", min: 50, max: 500, passo: 10, padrao: 180, formato: "reais" },
          { k: "comissao", rot: "Quanto o revendedor ganha na venda", ajuda: "comissão sobre a venda pro cliente (Plano SVD: 25%)", icone: "presente", min: 10, max: 40, passo: 1, padrao: 25, formato: "pct" }
        ] },
      // usuario, 02/12: "poe algumas opcoes pra ele preencher, tipo custo
      // operacional, aluguel, com o seletor pra ele simular os custos dele".
      // A resposta e o total (custos); os itens ficam em custosItens.
      // 10/12/2026: os itens comecam numa estrutura enxuta pro tamanho da rede
      // (custosSugeridos); antes era R$ 20 mil pra qualquer rede e o plano padrao
      // fechava o ano no vermelho
      { id: "custos", tipo: "custos", titulo: "Quanto custa manter a empresa por mês?",
        ajuda: "Já começa com uma estrutura enxuta pro tamanho da sua rede. Ajuste cada item: o que você paga vendendo ou não entra no cálculo.",
        icone: "predio", opcoes: [],
        itens: [
          { k: "equipe", rot: "Equipe", ajuda: "salários e pró-labore", icone: "pessoas", min: 0, max: 60000, passo: 500, padrao: 8000 },
          { k: "aluguel", rot: "Aluguel e estrutura", ajuda: "escritório, galpão, contas", icone: "casa", min: 0, max: 20000, passo: 250, padrao: 3000 },
          { k: "sistema", rot: "Sistema e tecnologia", ajuda: "plataforma, loja, ferramentas", icone: "digital", min: 0, max: 10000, passo: 100, padrao: 1500 },
          { k: "marketing", rot: "Marketing", ajuda: "anúncios, eventos, material", icone: "vendas", min: 0, max: 40000, passo: 500, padrao: 5000 },
          { k: "operacional", rot: "Custo operacional", ajuda: "contador, atendimento, logística fixa", icone: "predio", min: 0, max: 20000, passo: 250, padrao: 2500 }
        ] },
      // SEM PERGUNTA DE INVESTIMENTO (10/12/2026). Usuario: "tira essa parada de
      // investir no comeco. Senao ele induz esse grafico ficar negativo. Comeca
      // zerado deixando os meses de prejuizo vermelho e qdo comeca dar lucro
      // verde". O caixa do guiado comeca em zero; o "pior momento" do grafico ja
      // diz quanto dinheiro a empresa precisa pra atravessar o comeco. O
      // investimento inicial continua no simulador completo (operacao.investimento).
      // TETO DE BONUS — ultima pergunta (02/12/2026). Historico: comecou como
      // alvo em R$ (15/20/25), virou nivel do teto do Plano SVD (usuario: "pega o
      // teto do bonus que tem no plano") e depois slider em % ("vai deixando
      // vermelho quanto mais"). A resposta e o teto da RECOMPRA em %; o da entrada
      // anda na mesma proporcao do Plano SVD (25% -> 36,67%). Foi pro fim
      // (usuario: "nao entendi esse passo"): com todas as respostas dadas, a tela
      // mostra ao vivo o pedido de R$ 100 dividido por geracao e o resultado
      // completo do plano (quanto a rede recebe, quanto sobra, quando volta).
      { id: "generosidade", tipo: "faixa", formato: "pct",
        titulo: "Quanto de cada pedido você divide com a rede?",
        ajuda: "É o máximo que um pedido distribui entre quem indicou e as gerações acima dele. Na prática a rede recebe menos: só ganha quem comprou no mês.",
        min: 5, max: 50, passo: 0.5, icone: "balanca", marca: { v: 25, rot: "Plano SVD" }, opcoes: [] }
    ];

    // custo do produto, % do preco ao consumidor — ponto de partida por segmento
    // digital: sem estoque nem frete; o custo e plataforma/entrega (02/12, usuario)
    var CMV = { cosmeticos: 20, suplementos: 22, moda: 35, alimentos: 40, digital: 5, outro: 30 };
    var NOME_SEGMENTO = {};
    PERGUNTAS[0].opcoes.forEach(function (o) { NOME_SEGMENTO[o.v] = o.seg; });

    var PADRAO = { segmento: "cosmeticos", rede: 40, novos: 30, kit: 300, minimo: 200, modelo: "unilevel",
                   generosidade: 20, clientes: 1, ticket: 180, comissao: 25, custos: 20000, investimento: 0 };
    var Q_CUSTOS = PERGUNTAS.filter(function (q) { return q.id === "custos"; })[0];
    function custosPadrao() {
      var o = {};
      Q_CUSTOS.itens.forEach(function (it) { o[it.k] = it.padrao; });
      return o;
    }
    function somaCustos(itens) {
      return Q_CUSTOS.itens.reduce(function (s, it) { return s + Math.max(0, +(itens || {})[it.k] || 0); }, 0);
    }
    // estrutura enxuta por tamanho de rede (ponto de partida, a pessoa ajusta).
    // "sistema" fica em R$ 1.500 em todas: nao e preco do SVD e nao deve parecer
    var CUSTOS_POR_REDE = {
      10: { equipe: 3000, aluguel: 500, sistema: 1500, marketing: 1500, operacional: 500 },
      40: { equipe: 5000, aluguel: 1500, sistema: 1500, marketing: 2500, operacional: 1500 },
      120: { equipe: 6000, aluguel: 2000, sistema: 1500, marketing: 4000, operacional: 1500 },
      300: { equipe: 10000, aluguel: 4000, sistema: 1500, marketing: 6000, operacional: 3500 },
      750: { equipe: 25000, aluguel: 8000, sistema: 1500, marketing: 12000, operacional: 6000 },
      1500: { equipe: 40000, aluguel: 12000, sistema: 1500, marketing: 20000, operacional: 8000 }
    };
    function custosSugeridos(rede) { return Object.assign({}, CUSTOS_POR_REDE[rede] || CUSTOS_POR_REDE[PADRAO.rede]); }

    // teto do plano de referencia (Plano SVD): o maximo que um pedido distribui
    // com toda a rede acima qualificada
    var REF = SIM.planoPadrao();
    var TETO_REF = {
      recompra: SIM.tetoPorPedido(REF, "recompra").pct,   // 25%
      adesao: SIM.tetoPorPedido(REF, "adesao").pct,       // 36,67%
      link: REF.bonus.link.taxa,                          // 25%
      liderancaDigital: REF.bonus.liderancaDigital.taxa   // 5%
    };
    // teto da recompra (a resposta, em %) -> tetos de entrada, link e lideranca
    // digital na mesma proporcao do Plano SVD
    function tetosDoTeto(pct) {
      var k = pct / TETO_REF.recompra;
      return { recompra: pct, adesao: TETO_REF.adesao * k, link: Math.min(40, TETO_REF.link * k),
               liderancaDigital: TETO_REF.liderancaDigital * k };
    }

    function completar(resp) {
      var r = {};
      Object.keys(PADRAO).forEach(function (k) { r[k] = resp && resp[k] !== undefined && resp[k] !== null ? resp[k] : PADRAO[k]; });
      // formatos antigos do prototipo (02/12): nivel 60/80/100 do teto do Plano
      // SVD vira % da recompra (15/20/25 — os da 1a versao ja estao nessa escala)
      var g = +r.generosidade;
      if (g >= 60) g = g / 100 * TETO_REF.recompra;
      r.generosidade = Math.max(5, Math.min(50, Math.round((g || PADRAO.generosidade) * 2) / 2));
      // custo fixo por itens: o total e a soma
      if (resp && resp.custosItens && typeof resp.custosItens === "object") r.custos = somaCustos(resp.custosItens);
      // plano salvo com o sim/nao da internet: "nao" = sem venda pra cliente
      if (resp && resp.online === "nao" && resp.clientes === undefined) r.clientes = 0;
      r.clientes = Math.max(0, Math.min(10, Math.round(+r.clientes)));
      if (!isFinite(r.clientes)) r.clientes = PADRAO.clientes;
      r.ticket = Math.max(50, Math.min(500, Math.round(+r.ticket / 10) * 10 || PADRAO.ticket));
      r.comissao = Math.max(10, Math.min(40, Math.round(+r.comissao) || PADRAO.comissao));
      // rede fora das opcoes (o 500 do antigo "De 200 a 1.000") vai pra mais perto
      var redes = PERGUNTAS[1].opcoes.map(function (o) { return o.v; }), rd = +r.rede;
      if (redes.indexOf(rd) < 0) r.rede = isFinite(rd) && rd > 0 ? redes.reduce(function (a, b) { return Math.abs(b - rd) < Math.abs(a - rd) ? b : a; }) : PADRAO.rede;
      // "Casa e utilidades" saiu da lista (02/12, usuario: "apenas 6 opcoes")
      if (r.segmento === "casa" || !CMV.hasOwnProperty(r.segmento)) r.segmento = "outro";
      // binario e "me sugira" sairam da pergunta (02/12): plano salvo assim vira o simples
      if (r.modelo === "binario" || r.modelo === "sugerir") r.modelo = "unilevel";
      r.minimo = Math.max(10, Math.min(500, Math.round(+r.minimo / 10) * 10 || PADRAO.minimo));
      r.kit = Math.max(50, Math.min(2000, Math.round(+r.kit / 10) * 10 || PADRAO.kit));
      // sem custo informado: a estrutura enxuta do tamanho da rede (10/12/2026)
      if (!resp || ((resp.custos === undefined || resp.custos === null) && !resp.custosItens)) r.custos = somaCustos(custosSugeridos(r.rede));
      // plano salvo antes de 10/12 traz o investimento da pergunta que saiu
      r.investimento = 0;
      return r;
    }

    // ------------------------------------------------------- planos prontos
    // Usuario, 10/12/2026: "qdo for abrir poe sugestoes de planos que deem
    // certo". Tres pontos de partida por tamanho de rede, conferidos no motor:
    // cenario provavel "se paga" e o caixa sai do vermelho em 12 meses (a tela
    // so mostra o que passar nessa conta, entao mudanca no motor nao vira
    // sugestao furada). Nomes genericos: nenhum cliente aqui.
    var SUGESTOES = [
      { id: "comecando", nome: "Começando do zero", para: "Pra quem está lançando a marca, com poucos revendedores e estrutura enxuta.", icone: "semente",
        resp: { segmento: "cosmeticos", rede: 10, novos: 30, kit: 300, minimo: 150, modelo: "unilevel", clientes: 2, ticket: 150, comissao: 25,
                custosItens: CUSTOS_POR_REDE[10], generosidade: 20 } },
      { id: "crescendo", nome: "Rede pequena crescendo", para: "Pra quem já tem de 50 a 200 revendedores e quer acelerar a entrada de gente nova.", icone: "pessoas",
        resp: { segmento: "suplementos", rede: 120, novos: 60, kit: 300, minimo: 200, modelo: "unilevel", clientes: 2, ticket: 180, comissao: 25,
                custosItens: CUSTOS_POR_REDE[120], generosidade: 22 } },
      { id: "formada", nome: "Rede formada, plano completo", para: "Pra quem já tem centenas de revendedores e quer carreira, títulos e prêmios.", icone: "degraus",
        resp: { segmento: "cosmeticos", rede: 750, novos: 120, kit: 500, minimo: 250, modelo: "svd", clientes: 2, ticket: 200, comissao: 25,
                custosItens: CUSTOS_POR_REDE[750], generosidade: 25 } }
    ];
    SUGESTOES.forEach(function (s) { s.resp.custos = somaCustos(s.resp.custosItens); });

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
    function calibrar(base, pct) {
      var alvo = tetosDoTeto(pct), cfg = clone(base), B = cfg.bonus;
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
      if (B.liderancaDigital.ligado) B.liderancaDigital.taxa = arred(alvo.liderancaDigital, 0.5);
      return cfg;
    }

    // ------------------------------------------------------ resposta -> plano
    function montarPlano(resp) {
      var r = completar(resp);
      var modelo = r.modelo;
      var cfg = SIM.aplicarModelo(SIM.planoPadrao(), modelo);
      var rp = cfg.economia.reaisPorPB, op = cfg.operacao;
      // nome da empresa (1a tela do guiado) vai junto pro simulador completo
      var empresa = resp && typeof resp.empresa === "string" ? resp.empresa.trim().slice(0, 60) : "";
      if (empresa) cfg.empresa = empresa;
      cfg.nomePlano = empresa ? "Plano " + empresa : "Meu plano";
      cfg.cmv = CMV[r.segmento] || 30;
      if (r.segmento === "digital") { op.freteValor = 0; op.freteParcela = 0; }

      // kit unico; renovacao anual com kit do mesmo tamanho
      var pbKit = Math.max(10, Math.round(r.kit / rp));
      cfg.adesao.opcoes = [{ pb: pbKit, peso: 100 }];
      cfg.adesao.promo.ligada = false;
      op.pbRenovacao = pbKit;

      // compra minima: libera a tabela toda; ~3/4 dela libera os primeiros niveis
      var pbMin = Math.max(1, Math.round(r.minimo / rp));
      cfg.ativacao.pbDez = pbMin;
      cfg.ativacao.pbCinco = Math.max(1, Math.round(pbMin * 0.77));
      op.pbMedioDez = Math.round(pbMin * 1.08);
      op.pbMedioCinco = Math.round(cfg.ativacao.pbCinco * 1.1);

      // rede de hoje e ritmo de entrada
      op.consultoresIniciais = r.rede;
      op.linhasFundadoras = r.rede >= 1000 ? 12 : r.rede >= 300 ? 8 : 4;
      op.novosCadastros = r.novos;
      op.tetoCadastros = Math.max(r.novos * 5, 50);

      // vendas pra clientes: "clientes" = pedidos de cliente por revendedor ativo
      // no mes (o motor faz consumidores x pedidosConsumidor x ticket)
      op.consumidores = r.clientes;
      op.pedidosConsumidor = 1;
      op.ticketDigital = r.ticket;
      if (r.clientes > 0) {
        cfg.bonus.link.ligado = true;
        cfg.bonus.link.taxa = r.comissao;
      } else {
        cfg.bonus.link.ligado = false;
        cfg.bonus.liderancaDigital.ligado = false;
      }

      op.custoFixo = r.custos;
      op.investimento = 0; // o caixa do guiado comeca do zero (10/12/2026)

      cfg = SIM.normalizar(cfg);
      return calibrar(cfg, r.generosidade);
    }

    // ------------------------------------------------------------- leitura
    var CENARIOS = { conservador: "Cauteloso", base: "Provável", expansao: "Otimista" };

    // O veredito do motor olha so a margem de cada venda: "fecha a conta" com o
    // caixa em −R$ 135 mil no mes 12 confundia (visto no prototipo, 02/12). Pro
    // leigo a pergunta e "isso se paga?": a situacao junta margem, resultado do
    // mes (ja com custo fixo) e o mes em que o caixa sai do vermelho, em ordem
    // de gravidade.
    function situacao(v, u, saiDoVermelho) {
      if (v.nivel === "quebra") return "quebra";   // cada venda perde dinheiro
      if (u.resultado < 0) return "custo-fixo";    // a margem nao paga o custo fixo
      if (!saiDoVermelho) return "demora";         // da lucro no mes, mas o caixa segue negativo
      if (v.nivel !== "fecha") return "apertado";  // se paga com margem fina
      return "paga";
    }

    function resumo(cfg, cenario) {
      var res = SIM.simular(cfg, cenario || "base", 12), u = res.meses[11], fat = u.faturamento || 1;
      var v = SIM.veredito(res);
      var pct = function (x) { return x / fat * 100; };
      var fretOp = u.frete + u.operacao;
      // "retorno" no guiado = mes em que o caixa sai do vermelho e nao volta mais
      // (o caixa comeca em zero). Caixa nunca negativo: mes 1.
      var ultimoNeg = -1;
      res.meses.forEach(function (m, i) { if (m.caixa < 0) ultimoNeg = i; });
      var saiDoVermelho = ultimoNeg < 0 ? 1 : ultimoNeg < res.meses.length - 1 ? ultimoNeg + 2 : null;
      return {
        cenario: cenario || "base",
        ativos: Math.round(u.ativos),
        faturamentoMes: u.faturamento,
        faturamentoAno: res.total.faturamento,
        bonusMes: u.bonusTotal,
        comissaoClientes: u.bonus.link.projetado,
        bonusRede: u.bonusTotal - u.bonus.link.projetado,
        vendasClientes: u.receita.digital,
        // para onde vao R$ 100 vendidos no mes 12
        por100: {
          bonus: pct(u.bonusTotal), produto: pct(u.cmv), impostos: pct(u.impostos),
          freteOperacao: pct(fretOp), sobra: pct(u.contribuicao)
        },
        sobraPct: v.sobra,
        payoutPct: v.payout,
        nivel: v.nivel,
        situacao: situacao(v, u, saiDoVermelho),
        resultadoMes: u.resultado,
        caixaFinal: res.total.caixaFinal,
        caixaMinimo: res.total.caixaMinimo,
        retorno: saiDoVermelho,
        semVermelho: ultimoNeg < 0,
        equilibrio: res.total.equilibrio,
        sobraMes: u.contribuicao,
        custoFixoMes: u.custoFixo,
        aquisicaoMes: u.cac,
        investimento: cfg.operacao.investimento,
        meses: res.meses.map(function (m) {
          return { ativos: Math.round(m.ativos), vendas: m.faturamento, bonus: m.bonusTotal, resultado: m.resultado, caixa: m.caixa };
        }),
        caixaMeses: res.meses.map(function (m) { return m.caixa; }),
        resultadoMeses: res.meses.map(function (m) { return m.resultado; })
      };
    }

    // Dicas CALCULADAS: cada uma roda o plano de novo com uma mudanca e mostra o
    // numero que muda. Nada de regra de bolso.
    function dicas(resp) {
      var r = completar(resp), base = resumo(montarPlano(r)), out = [];
      if (r.generosidade > 15) {
        var menos = completar(Object.assign({}, r, { generosidade: Math.max(5, r.generosidade - 5) }));
        var s = resumo(montarPlano(menos));
        out.push({ tipo: "bonus", alt: { generosidade: menos.generosidade },
          texto: "Com teto de " + String(menos.generosidade).replace(".", ",") + "% (até R$ " + Math.round(menos.generosidade) + " de cada R$ 100 na recompra), sobrariam R$ " + Math.round(s.por100.sobra) +
            " de cada R$ 100 vendidos (hoje: R$ " + Math.round(base.por100.sobra) + ")" +
            (s.retorno && (!base.retorno || s.retorno < base.retorno) ? " e o caixa sairia do vermelho no mês " + s.retorno + "." : ".") });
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
            ? "Pro caixa sair do vermelho em 12 meses, a rede precisaria trazer umas " + achou.novos + " pessoas novas por mês (sai no mês " + achou.mes + ")."
            : "Mesmo com 4 vezes mais gente entrando, o caixa não sai do vermelho em 12 meses: o custo fixo pesa mais que a margem. Vale rever o custo mensal ou o tamanho do bônus." });
      }
      // a dica de "folego" (caixa descendo alem do investimento) saiu em 10/12
      // junto com o investimento: o "pior momento" do grafico ja diz isso
      return out;
    }

    function moeda(v) {
      var a = Math.abs(v), s;
      if (a >= 1e6) s = "R$ " + (a / 1e6).toFixed(1).replace(".", ",") + " mi";
      else if (a >= 1e4) s = "R$ " + Math.round(a / 1e3) + " mil";
      else s = "R$ " + Math.round(a).toLocaleString("pt-BR");
      return (v < 0 ? "−" : "") + s;
    }

    // Um pedido de R$ 100 na recompra, dividido: quanto vai pra cada geracao e
    // quanto pode ir pra carreira/lideres. Soma = teto (tetoPorPedido).
    function divisao100(cfg) {
      var B = cfg.bonus, k = cfg.economia.valorPB / cfg.economia.reaisPorPB * cfg.pbBonifSobreQual.recompra / 100;
      var soma = function (l) { return l.reduce(function (s, x) { return s + (+x || 0); }, 0); };
      return {
        geracoes: B.rede.ligado ? B.rede.niveis.map(function (x) { return x * k; }).filter(function (x) { return x > 0; }) : [],
        carreira: B.carreira.ligado ? Math.max.apply(null, cfg.titulos.map(function (t) { return +t.taxa || 0; }).concat([0])) * k : 0,
        lideres: ((B.lideranca.ligado ? soma(B.lideranca.geracoes) : 0) + (B.conquistas.ligado ? +B.conquistas.fundo || 0 : 0)) * k,
        binario: B.binario.ligado ? B.binario.taxa * k : 0
      };
    }

    // ---------------------------------------------------------- link curto
    // Usuario, 02/12: "cria um hash menor e se ele divulgar o link, alguem
    // consegue carregar tb esse plano". O plano do guiado E as respostas, entao
    // o link leva so elas, em ordem: "1.<segmento>.<rede>.<novos>.<entrada>.
    // <minimo>.<modelo>.<teto*2>.<online>.<custos/50 por item>.<investimento/1000>
    // .<empresa>". O investimento saiu do guiado em 10/12/2026: a posicao fica
    // (vai 0) pra nao mudar o formato, e o que vier nela e ignorado. — uns 60 caracteres contra ~1.500 do #p= com a config inteira.
    // O "1" e a versao do formato: mudou a ordem, muda o numero.
    // codigo do segmento = posicao NESTA lista, que nunca muda (links ja enviados);
    // "casa" saiu da pergunta em 02/12 mas segura a posicao 4 — o completar() troca por "outro"
    var SEG = ["cosmeticos", "suplementos", "moda", "alimentos", "casa", "digital", "outro"];
    // v2 (02/12/2026, noite): "2.<seg>.<rede>.<novos>.<entrada>.<minimo>.<modelo>
    // .<clientes>.<ticket/10>.<comissao>.<custos>.<investimento/1000>.<teto*2>
    // .<empresa>". O "1" (com o sim/nao da internet) continua abrindo.
    var MOD = ["unilevel", "svd"], ONL = ["sim", "nao"];
    function itensDe(resp, r) {
      if (resp && resp.custosItens) return Object.assign(custosPadrao(), resp.custosItens);
      // plano antigo so com o total: reparte na proporcao do padrao
      var pad = custosPadrao(), k = r.custos / (somaCustos(pad) || 1), o = {};
      Object.keys(pad).forEach(function (c) { o[c] = Math.round(pad[c] * k / 50) * 50; });
      return o;
    }
    // ---------------------------------------------- link legivel (IA, 02/12/2026)
    // /simulador/guiado/?empresa=..&segmento=..&rede=..&novos=..&kit=..&minimo=..
    // &modelo=simples|completo&clientes=..&ticket=..&comissao=..&custos=..
    // &teto=..  (custo por item: equipe, aluguel, sistema,
    // marketing, operacional). Opcao fora da lista vai pra mais perto; o que faltar
    // fica no padrao. Documentado em /simulador/ia/ (scripts/svd-doc-ia.js).
    var NOME_PARAM = { generosidade: "teto" };
    var MODELO_NOME = { simples: "unilevel", unilevel: "unilevel", completo: "svd", svd: "svd" };
    function semAcento(s) { return String(s).toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "").trim(); }
    function maisPerto(lista, v) { return lista.reduce(function (a, b) { return Math.abs(b - v) < Math.abs(a - v) ? b : a; }); }
    function deParametros(get) {
      var resp = {}, achou = false;
      PERGUNTAS.forEach(function (q) {
        var bruto = get(NOME_PARAM[q.id] || q.id);
        if (bruto == null && q.id === "generosidade") bruto = get("generosidade");
        if (q.id === "clientes") {
          ["clientes", "ticket", "comissao"].forEach(function (k) { var v = parseFloat(String(get(k) || "").replace(",", ".")); if (isFinite(v)) { resp[k] = v; achou = true; } });
          return;
        }
        if (q.id === "custos") {
          var itens = {}, temItem = false;
          Q_CUSTOS.itens.forEach(function (it) { var v = parseFloat(get(it.k)); if (isFinite(v)) { itens[it.k] = Math.max(it.min, Math.min(it.max, v)); temItem = true; } });
          var total = parseFloat(bruto);
          if (temItem) { resp.custosItens = Object.assign(custosPadrao(), itens); achou = true; }
          else if (isFinite(total) && total >= 0) { resp.custosItens = itensDe(null, { custos: total }); achou = true; }
          if (resp.custosItens) resp.custos = somaCustos(resp.custosItens);
          return;
        }
        if (bruto == null || bruto === "") return;
        achou = true;
        if (q.id === "segmento") { var s = semAcento(bruto); resp.segmento = CMV.hasOwnProperty(s) ? s : /cosm|beleza|perfum/.test(s) ? "cosmeticos" : /suple|saude|bem-estar|nutri/.test(s) ? "suplementos" : /moda|roupa|acess/.test(s) ? "moda" : /alime|bebid|comid/.test(s) ? "alimentos" : /digit|curso|app|assina|servic/.test(s) ? "digital" : "outro"; return; }
        if (q.id === "modelo") { resp.modelo = MODELO_NOME[semAcento(bruto)] || PADRAO.modelo; return; }
        var v = parseFloat(String(bruto).replace(",", "."));
        if (!isFinite(v)) { achou = achou; return; }
        if (q.opcoes && q.opcoes.length && typeof q.opcoes[0].v === "number") v = maisPerto(q.opcoes.map(function (o) { return o.v; }), v);
        resp[q.id] = v;
      });
      var emp = get("empresa");
      if (emp) { resp.empresa = String(emp).replace(/\s+/g, " ").trim().slice(0, 60); achou = true; }
      if (!achou) return null;
      // o que faltou fica no padrao: o plano abre completo, direto no resultado
      var c = completar(resp);
      PERGUNTAS.forEach(function (q) { if (resp[q.id] === undefined) resp[q.id] = c[q.id]; });
      ["clientes", "ticket", "comissao", "minimo", "kit", "generosidade", "rede"].forEach(function (k) { resp[k] = c[k]; });
      if (!resp.custosItens) { resp.custosItens = custosSugeridos(c.rede); resp.custos = somaCustos(resp.custosItens); }
      return resp;
    }
    function paraParametros(resp) {
      var r = completar(resp), itens = itensDe(resp, r), q = [];
      function add(k, v) { q.push(k + "=" + encodeURIComponent(v)); }
      if (resp && resp.empresa) add("empresa", resp.empresa);
      add("segmento", r.segmento); add("rede", r.rede); add("novos", r.novos); add("kit", r.kit); add("minimo", r.minimo);
      add("modelo", r.modelo === "svd" ? "completo" : "simples");
      add("clientes", r.clientes); add("ticket", r.ticket); add("comissao", r.comissao);
      Q_CUSTOS.itens.forEach(function (it) { add(it.k, Math.round(+itens[it.k] || 0)); });
      add("teto", r.generosidade);
      return q.join("&");
    }

    function codificar(resp) {
      var r = completar(resp), itens = itensDe(resp, r);
      var partes = ["2", Math.max(0, SEG.indexOf(r.segmento)), r.rede, r.novos, r.kit, r.minimo, Math.max(0, MOD.indexOf(r.modelo)),
        r.clientes, Math.round(r.ticket / 10), r.comissao,
        Q_CUSTOS.itens.map(function (it) { return Math.round((+itens[it.k] || 0) / 50); }).join("-"),
        0, Math.round(r.generosidade * 2)];
      var emp = resp && typeof resp.empresa === "string" ? resp.empresa.trim().slice(0, 60) : "";
      return partes.join(".") + (emp ? "." + encodeURIComponent(emp) : "");
    }
    function decodificar(txt) {
      try {
        var a = String(txt || "").split(".");
        var v2 = a[0] === "2";
        if (!(v2 && a.length >= 13) && !(a[0] === "1" && a.length >= 11)) return null;
        var n = function (i) { var v = Number(a[i]); return isFinite(v) ? v : NaN; };
        var opcao = function (id, v) {
          var q = PERGUNTAS.filter(function (x) { return x.id === id; })[0];
          return q.opcoes.some(function (o) { return o.v === v; }) ? v : PADRAO[id];
        };
        var custos = a[v2 ? 10 : 9].split("-"), itens = {};
        Q_CUSTOS.itens.forEach(function (it, i) {
          var v = Number(custos[i]) * 50;
          itens[it.k] = isFinite(v) ? Math.max(it.min, Math.min(it.max, v)) : it.padrao;
        });
        var resp = {
          segmento: completar({ segmento: SEG[n(1)] || PADRAO.segmento }).segmento, rede: n(2), novos: opcao("novos", n(3)),
          kit: n(4), minimo: n(5), modelo: MOD[n(6)] || PADRAO.modelo,
          custosItens: itens, custos: somaCustos(itens)
        };
        if (v2) {
          resp.clientes = n(7); resp.ticket = n(8) * 10; resp.comissao = n(9);
          resp.generosidade = n(12) / 2;
        } else {
          resp.generosidade = n(7) / 2; resp.online = ONL[n(8)] || "sim";
        }
        var emp = a.slice(v2 ? 13 : 11).join(".");
        if (emp) resp.empresa = decodeURIComponent(emp).replace(/\s+/g, " ").trim().slice(0, 60);
        var c = completar(resp);
        resp.minimo = c.minimo; resp.generosidade = c.generosidade; resp.kit = c.kit; resp.rede = c.rede;
        resp.clientes = c.clientes; resp.ticket = c.ticket; resp.comissao = c.comissao;
        delete resp.online;
        return resp;
      } catch (e) { return null; }
    }

    // link pro simulador completo com a mesma config (mesmo formato do #p= de la)
    function pacoteCompleto(cfg, cenario) {
      return { v: cfg.versao, c: cenario || "base", d: SIM.diferenca(SIM.planoPadrao(cfg.versao), cfg) || {} };
    }

    return { PERGUNTAS: PERGUNTAS, PADRAO: PADRAO, CMV: CMV, NOME_SEGMENTO: NOME_SEGMENTO, CENARIOS: CENARIOS,
             TETO_REF: TETO_REF, tetosDoTeto: tetosDoTeto, tetoRecompra: tetoRecompra,
             custosPadrao: custosPadrao, somaCustos: somaCustos, custosSugeridos: custosSugeridos, SUGESTOES: SUGESTOES, codificar: codificar, decodificar: decodificar,
             deParametros: deParametros, paraParametros: paraParametros, divisao100: divisao100,
             completar: completar, montarPlano: montarPlano, calibrar: calibrar, payout: payout,
             resumo: resumo, dicas: dicas, moeda: moeda, pacoteCompleto: pacoteCompleto };
  }

  if (typeof module !== "undefined" && module.exports) module.exports = fabrica;
  if (raiz.SIM) raiz.SIMW = fabrica(raiz.SIM);
})(typeof window !== "undefined" ? window : globalThis);
