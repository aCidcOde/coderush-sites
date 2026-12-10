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
 * O "quanto devolver pra rede" e o teto de cada pedido (generosidade). Desde
 * 10/12/2026 a pessoa tambem diz quantos niveis paga e o % de cada um
 * (resp.divisao, aplicarDivisao); sem isso, calibrar() escala as tabelas do
 * modelo ate o teto.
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
      // MARGEM (10/12/2026). Usuario: "percebi que o produto altera a margem de
      // lucro.. melhor voce por a margem media de lucro do que o tipo do produto".
      // 1a versao: opcoes por tipo de produto com a margem no rotulo; no mesmo
      // dia virou seletor ("margem poe um seletor. Melhor"). A resposta e a
      // margem em % (custo do produto = 100 - margem); os tipos de produto viram
      // atalhos com a margem media (refs) e ficam no plano como "segmento" (so o
      // digital muda outra conta: sem frete).
      { id: "margem", tipo: "faixa", formato: "margem", titulo: "Qual a margem do seu produto?",
        ajuda: "Margem é o que sobra do preço de venda depois de pagar o produto: com margem de 80%, o que você vende a R$ 100 custou R$ 20. Arraste até a sua.",
        min: 20, max: 95, passo: 1, icone: "caixa", opcoes: [],
        refs: [
          { seg: "digital", rot: "Digital", v: 95 },
          { seg: "cosmeticos", rot: "Cosméticos", v: 80 },
          { seg: "suplementos", rot: "Suplementos", v: 78 },
          { seg: "outro", rot: "Outros", v: 70 },
          { seg: "moda", rot: "Moda", v: 65 },
          { seg: "alimentos", rot: "Alimentos", v: 60 }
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
      // 10/12/2026 (noite): custos ainda mais enxutos e sistema em R$ 500.
      // Usuario: "deixa o custo fixo de 500 [...] que e o preco start do sistema
      // [...] pode diminuir tudo ali do custo, se ele quiser ele aumenta. A ideia
      // e que a gente faca o cara sair do azul logo [...] 2 meses no maximo".
      // E o imposto sobre as vendas, que o motor ja descontava (12%) sem a
      // pessoa ver: "pode ser uma da barra junto la dos custos fixos".
      { id: "custos", tipo: "custos", titulo: "Quanto custa manter a empresa por mês?",
        ajuda: "Já começa com uma estrutura enxuta pro tamanho da sua rede. Ajuste cada item: o que você paga vendendo ou não entra no cálculo.",
        icone: "predio", opcoes: [],
        itens: [
          { k: "equipe", rot: "Equipe", ajuda: "salários e pró-labore", icone: "pessoas", min: 0, max: 60000, passo: 250, padrao: 2500 },
          { k: "aluguel", rot: "Aluguel e estrutura", ajuda: "escritório, galpão, contas", icone: "casa", min: 0, max: 20000, passo: 250, padrao: 500 },
          { k: "sistema", rot: "Sistema e tecnologia", ajuda: "plataforma, loja, ferramentas", icone: "digital", min: 0, max: 10000, passo: 100, padrao: 500 },
          { k: "marketing", rot: "Marketing", ajuda: "anúncios, eventos, material", icone: "vendas", min: 0, max: 40000, passo: 250, padrao: 1000 },
          { k: "operacional", rot: "Custo operacional", ajuda: "contador, atendimento, logística fixa", icone: "predio", min: 0, max: 20000, passo: 250, padrao: 500 }
        ],
        imposto: { k: "imposto", rot: "Imposto sobre as vendas", ajuda: "% do que a empresa vende que vai pra impostos. Confirme com o seu contador.", icone: "predio", min: 0, max: 30, passo: 0.5, padrao: 12 } },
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
      // DIVISAO POR NIVEL (10/12/2026). Usuario: "quantos niveis voce quer
      // pagar? ... coloca quanto % em cada nivel ... um total embaixo ... uma
      // barra ... vai diminuindo todos em proporcao". Mesma resposta de antes
      // (generosidade = o total, em % do pedido) mais a divisao (resp.divisao).
      { id: "generosidade", tipo: "divisao", formato: "pct",
        titulo: "Como você divide cada pedido com a rede?",
        ajuda: "Escolha quantos níveis ganham bônus e quanto vai pra cada um. Embaixo aparece o total: a barra sobe ou desce todos os níveis juntos, na mesma proporção.",
        min: 1, max: 50, passo: 0.5, icone: "balanca", marca: { v: 25, rot: "Plano SVD" }, opcoes: [] }
    ];

    // custo do produto, % do preco ao consumidor — ponto de partida por segmento
    // digital: sem estoque nem frete; o custo e plataforma/entrega (02/12, usuario)
    var CMV = { cosmeticos: 20, suplementos: 22, moda: 35, alimentos: 40, digital: 5, outro: 30 };
    var NOME_SEGMENTO = { cosmeticos: "Cosméticos e perfumaria", suplementos: "Suplementos e bem-estar", moda: "Moda e acessórios",
                          alimentos: "Alimentos e bebidas", digital: "Produtos digitais", outro: "Outro produto" };
    // margem media do tipo de produto (plano antigo e link sem "margem")
    function margemDoSegmento(seg) { return 100 - (CMV[seg] || CMV.outro); }

    var PADRAO = { segmento: "cosmeticos", margem: 80, rede: 40, novos: 30, kit: 300, minimo: 200, modelo: "unilevel",
                   generosidade: 20, clientes: 1, ticket: 180, comissao: 25, custos: 5000, investimento: 0, imposto: 12 };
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
    // Conta: com as outras respostas no padrao (umas 30 pessoas novas por mes),
    // o caixa sai do vermelho ate o mes 2 e o custo fica abaixo do lucro do mes
    // 12 (nao volta pro vermelho). "sistema" em R$ 500 em todas: o preco de
    // entrada do sistema (usuario, 10/12/2026); a pessoa sobe se quiser.
    var CUSTOS_POR_REDE = {
      10: { equipe: 1000, aluguel: 0, sistema: 500, marketing: 500, operacional: 300 },
      40: { equipe: 2500, aluguel: 500, sistema: 500, marketing: 1000, operacional: 500 },
      120: { equipe: 5000, aluguel: 1500, sistema: 500, marketing: 3000, operacional: 1500 },
      300: { equipe: 9000, aluguel: 3000, sistema: 500, marketing: 5000, operacional: 2500 },
      750: { equipe: 18000, aluguel: 5000, sistema: 500, marketing: 10000, operacional: 5000 },
      1500: { equipe: 30000, aluguel: 8000, sistema: 500, marketing: 15000, operacional: 7000 }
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

    // ------------------------------------------------- divisao por nivel
    // resp.divisao = { niveis: [% do pedido por nivel, 1o = quem indicou],
    // carreira: % (maior taxa de titulo), lideres: % (lideranca + conquistas,
    // so no completo) }. Tudo em % do valor do pedido de recompra.
    var MAX_NIVEIS = 10;
    function r10(v, passo) { return Math.round(Math.round(v / passo) * passo * 100) / 100; }
    function soma(l) { return l.reduce(function (s, x) { return s + (+x || 0); }, 0); }
    // R$ de bonus por R$ 1 de pedido pra cada ponto da tabela (PB%)
    function fatorPedido(cfg) { return cfg.economia.valorPB / cfg.economia.reaisPorPB * cfg.pbBonifSobreQual.recompra / 100; }
    function somaDiv(d, modelo) { return soma(d.niveis) + (+d.carreira || 0) + (modelo === "svd" ? +d.lideres || 0 : 0); }
    var FORMATO = {};
    // a divisao do proprio modelo (unilevel 6 niveis + carreira; completo 10
    // niveis + carreira + lideres), em % do pedido
    function formatoDoModelo(modelo) {
      if (FORMATO[modelo]) return FORMATO[modelo];
      var cfg = SIM.aplicarModelo(SIM.planoPadrao(), modelo), B = cfg.bonus, k = fatorPedido(cfg);
      return (FORMATO[modelo] = {
        niveis: B.rede.niveis.map(function (x) { return x * k; }),
        carreira: B.carreira.ligado ? Math.max.apply(null, cfg.titulos.map(function (t) { return +t.taxa || 0; }).concat([0])) * k : 0,
        lideres: modelo === "svd" ? (soma(B.lideranca.geracoes) + (+B.conquistas.fundo || 0)) * k : 0
      });
    }
    // escala a divisao pra somar `total`, arredonda em `passo` e acerta a sobra
    // do arredondamento no maior pedaco (a soma bate com o total mostrado)
    function escalaDiv(d, total, modelo, passo) {
      var s = somaDiv(d, modelo), f = s > 0 ? total / s : 0;
      var o = { niveis: d.niveis.map(function (x) { return r10(x * f, passo); }), carreira: r10((+d.carreira || 0) * f, passo),
                lideres: modelo === "svd" ? r10((+d.lideres || 0) * f, passo) : 0 };
      var dif = r10(total - somaDiv(o, modelo), passo);
      if (dif) {
        var maior = { v: -1 };
        o.niveis.forEach(function (x, i) { if (x > maior.v) maior = { v: x, i: i }; });
        if (o.carreira > maior.v) maior = { v: o.carreira, k: "carreira" };
        if (modelo === "svd" && o.lideres > maior.v) maior = { v: o.lideres, k: "lideres" };
        if (maior.k) o[maior.k] = Math.max(0, r10(o[maior.k] + dif, passo));
        else if (maior.i !== undefined) o.niveis[maior.i] = Math.max(0, r10(o.niveis[maior.i] + dif, passo));
      }
      return o;
    }
    function divisaoPadrao(modelo, total) { return escalaDiv(formatoDoModelo(modelo), total, modelo, 0.5); }
    // le a divisao salva/do link. Faltou carreira ou lideres (link de IA so com
    // niveis, ou o plano passou pro completo depois): entra na proporcao do modelo
    function lerDivisao(d, modelo) {
      if (!d || !Array.isArray(d.niveis) || !d.niveis.length) return null;
      var lim = function (v) { v = +v; return isFinite(v) ? Math.max(0, Math.min(30, r10(v, 0.1))) : 0; };
      var o = { niveis: d.niveis.slice(0, MAX_NIVEIS).map(lim) }, fm = formatoDoModelo(modelo), sn = soma(fm.niveis) || 1, base = soma(o.niveis);
      o.carreira = d.carreira === undefined || d.carreira === null || d.carreira === "" ? r10(base * fm.carreira / sn, 0.1) : lim(d.carreira);
      o.lideres = d.lideres === undefined || d.lideres === null || d.lideres === "" ? (modelo === "svd" ? r10(base * fm.lideres / sn, 0.1) : 0) : lim(d.lideres);
      return somaDiv(o, modelo) > 0 ? o : null;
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
      var im = +r.imposto;
      r.imposto = isFinite(im) ? Math.max(0, Math.min(30, Math.round(im * 2) / 2)) : PADRAO.imposto;
      // rede fora das opcoes (o 500 do antigo "De 200 a 1.000") vai pra mais perto
      var redes = PERGUNTAS[1].opcoes.map(function (o) { return o.v; }), rd = +r.rede;
      if (redes.indexOf(rd) < 0) r.rede = isFinite(rd) && rd > 0 ? redes.reduce(function (a, b) { return Math.abs(b - rd) < Math.abs(a - rd) ? b : a; }) : PADRAO.rede;
      // "Casa e utilidades" saiu da lista (02/12, usuario: "apenas 6 opcoes")
      if (r.segmento === "casa" || !CMV.hasOwnProperty(r.segmento)) r.segmento = "outro";
      // margem (10/12/2026): sem ela, a media do tipo de produto
      var mg = resp && resp.margem !== undefined && resp.margem !== null ? +resp.margem : margemDoSegmento(r.segmento);
      r.margem = Math.max(20, Math.min(95, Math.round(isFinite(mg) ? mg : PADRAO.margem)));
      // binario e "me sugira" sairam da pergunta (02/12): plano salvo assim vira o simples
      if (r.modelo === "binario" || r.modelo === "sugerir") r.modelo = "unilevel";
      r.minimo = Math.max(10, Math.min(500, Math.round(+r.minimo / 10) * 10 || PADRAO.minimo));
      r.kit = Math.max(50, Math.min(2000, Math.round(+r.kit / 10) * 10 || PADRAO.kit));
      // divisao por nivel (10/12/2026): o total (generosidade) escala a divisao.
      // Sem divisao, o total vai pras tabelas do modelo (calibrar), como antes.
      var div = lerDivisao(resp && resp.divisao, r.modelo);
      if (div) {
        var gd = resp.generosidade !== undefined && resp.generosidade !== null && isFinite(+resp.generosidade) ? +resp.generosidade : somaDiv(div, r.modelo);
        r.generosidade = Math.max(1, Math.min(50, Math.round(gd * 10) / 10));
        r.divisao = escalaDiv(div, r.generosidade, r.modelo, 0.1);
      }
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
        resp: { segmento: "cosmeticos", margem: 80, rede: 10, novos: 30, kit: 300, minimo: 150, modelo: "unilevel", clientes: 2, ticket: 150, comissao: 25,
                custosItens: CUSTOS_POR_REDE[10], generosidade: 20 } },
      { id: "crescendo", nome: "Rede pequena crescendo", para: "Pra quem já tem de 50 a 200 revendedores e quer acelerar a entrada de gente nova.", icone: "pessoas",
        resp: { segmento: "suplementos", margem: 78, rede: 120, novos: 60, kit: 300, minimo: 200, modelo: "unilevel", clientes: 2, ticket: 180, comissao: 25,
                custosItens: CUSTOS_POR_REDE[120], generosidade: 22 } },
      { id: "formada", nome: "Rede formada, plano completo", para: "Pra quem já tem centenas de revendedores e quer carreira, títulos e prêmios.", icone: "degraus",
        resp: { segmento: "cosmeticos", margem: 80, rede: 750, novos: 120, kit: 500, minimo: 250, modelo: "svd", clientes: 2, ticket: 200, comissao: 25,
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
      cfg.cmv = 100 - r.margem;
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
      op.impostos = r.imposto;
      op.investimento = 0; // o caixa do guiado comeca do zero (10/12/2026)

      cfg = SIM.normalizar(cfg);
      return r.divisao ? aplicarDivisao(cfg, r) : calibrar(cfg, r.generosidade);
    }

    // A divisao da pessoa vai direto pras tabelas: niveis = unilevel da
    // recompra, carreira = maior taxa dos titulos (os outros na mesma
    // proporcao), lideres = lideranca + fundo de conquistas. A entrada (bonus de
    // inicio) e a lideranca digital seguem o total, como no calibrar.
    function aplicarDivisao(base, r) {
      var d = r.divisao, cfg = clone(base), B = cfg.bonus, k = fatorPedido(cfg), alvo = tetosDoTeto(r.generosidade);
      B.rede.niveis = d.niveis.map(function (x) { return x / k; });
      B.rede.ligado = d.niveis.some(function (x) { return x > 0; });
      var maxT = Math.max.apply(null, cfg.titulos.map(function (t) { return +t.taxa || 0; }).concat([0]));
      if (d.carreira > 0 && maxT > 0) {
        var fc = d.carreira / k / maxT;
        cfg.titulos = cfg.titulos.map(function (t) { var n = clone(t); n.taxa = (+t.taxa || 0) * fc; return n; });
        B.carreira.ligado = true;
      } else B.carreira.ligado = false;
      if (r.modelo === "svd") {
        var lid = soma(B.lideranca.geracoes) + (+B.conquistas.fundo || 0);
        if (d.lideres > 0 && lid > 0) {
          var fl = d.lideres / k / lid;
          B.lideranca.geracoes = B.lideranca.geracoes.map(function (x) { return x * fl; });
          B.conquistas.fundo = (+B.conquistas.fundo || 0) * fl;
        } else { B.lideranca.ligado = false; B.conquistas.ligado = false; }
      }
      if (B.inicio.ligado) {
        var ini = fatiaInicio(cfg), resto = SIM.tetoPorPedido(cfg, "adesao").pct - ini, quer = alvo.adesao - resto;
        if (ini > 0 && quer > 0) B.inicio.niveis = B.inicio.niveis.map(function (x) { return Math.max(0, arred(x * quer / ini, 0.5)); });
      }
      if (B.liderancaDigital.ligado) B.liderancaDigital.taxa = arred(alvo.liderancaDigital, 0.5);
      return cfg;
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
        var menos = completar(Object.assign({}, r, { generosidade: Math.max(5, Math.round((r.generosidade - 5) * 2) / 2) }));
        var s = resumo(montarPlano(menos));
        out.push({ tipo: "bonus", alt: { generosidade: menos.generosidade },
          texto: "Dividindo " + pct(menos.generosidade) + " de cada pedido em vez de " + pct(r.generosidade) + (r.divisao ? " (todos os níveis na mesma proporção)" : "") + ", sobrariam R$ " + Math.round(s.por100.sobra) +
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

    // ------------------------------------------- caminhos pro lucro (10/12/2026)
    // Usuario: "qdo der prejuizo vamos dar insights de mudancas no plano. Qdo ele
    // clicar ja cria o novo e leva ele pra la.. pra ele ir melhorando ate chegar
    // no plano que de lucro". Cada alavanca anda em passos ate o plano dar lucro
    // (se paga ou margem apertada: lucro no mes 12 e caixa fora do vermelho); a
    // menor mudanca de cada uma vira um caminho. Nenhuma sozinha resolve: junta
    // as que mais ajudam, uma por vez, ate dar lucro. Tudo pelo motor.
    function daLucro(r) { return r.situacao === "paga" || r.situacao === "apertado"; }
    function caminhos(resp) {
      var r0 = completar(resp), base = resumo(montarPlano(resp));
      if (daLucro(base)) return { lucro: true, lista: [] };
      var itens0 = itensDe(resp, r0);
      function custosVezes(f) {
        var o = {};
        // "sistema" nao entra no corte: nao sugerir pagar menos pelo sistema
        Q_CUSTOS.itens.forEach(function (it) { o[it.k] = it.k === "sistema" ? +itens0[it.k] || 0 : Math.max(it.min, Math.round((+itens0[it.k] || 0) * f / 50) * 50); });
        return { custosItens: o, custos: somaCustos(o) };
      }
      function passos(de, ate, passo) { var l = []; for (var v = de + passo; passo > 0 ? v <= ate + 1e-9 : v >= ate - 1e-9; v += passo) l.push(Math.round(v * 100) / 100); return l; }
      var novosOps = PERGUNTAS.filter(function (q) { return q.id === "novos"; })[0].opcoes.map(function (o) { return o.v; });
      // [tipo, nome curto, candidatos (alt) em ordem crescente de mudanca, tamanho relativo, texto]
      var ALAV = [
        { tipo: "custos", curto: "custo menor", cands: [0.9, 0.8, 0.7, 0.6].map(function (f) { var a = custosVezes(f); a._t = 1 - f; return a; }),
          texto: function (a) { return "Cortar o custo fixo de " + moeda(r0.custos) + " pra " + moeda(a.custos) + " por mês"; } },
        { tipo: "teto", curto: "bônus menor", cands: passos(r0.generosidade, Math.max(10, r0.generosidade - 20), -1).map(function (v) { return { generosidade: v, _t: (r0.generosidade - v) / r0.generosidade }; }),
          texto: function (a) { return "Dividir menos com a rede: de " + pct(r0.generosidade) + " pra " + pct(a.generosidade) + " de cada pedido" + (r0.divisao ? ", baixando todos os níveis na mesma proporção" : ""); } },
        { tipo: "kit", curto: "entrada maior", cands: passos(r0.kit, Math.min(2000, r0.kit * 2), 50).map(function (v) { return { kit: v, _t: (v - r0.kit) / r0.kit }; }),
          texto: function (a) { return "Subir a entrada (kit ou pedido mínimo) de R$ " + inteiroBR(r0.kit) + " pra R$ " + inteiroBR(a.kit); } },
        { tipo: "minimo", curto: "compra mínima maior", cands: passos(r0.minimo, Math.min(500, r0.minimo * 2), 10).map(function (v) { return { minimo: v, _t: (v - r0.minimo) / r0.minimo }; }),
          texto: function (a) { return "Subir a compra mínima por mês de R$ " + inteiroBR(r0.minimo) + " pra R$ " + inteiroBR(a.minimo); } },
        { tipo: "margem", curto: "margem maior", cands: passos(r0.margem, Math.min(95, r0.margem + 10), 1).map(function (v) { return { margem: v, _t: (v - r0.margem) / (100 - r0.margem) }; }), // tamanho = quanto o custo do produto cai
          texto: function (a) { return "Melhorar a margem do produto de " + r0.margem + "% pra " + a.margem + "% (preço um pouco maior ou produto mais barato)"; } },
        { tipo: "clientes", curto: "mais vendas pra clientes", cands: passos(r0.clientes, Math.min(10, r0.clientes + 3), 1).map(function (v) { return { clientes: v, _t: (v - r0.clientes) / Math.max(1, r0.clientes) }; }),
          texto: function (a) { return "Cada revendedor vender pra " + a.clientes + (a.clientes === 1 ? " cliente" : " clientes") + " por mês (hoje " + r0.clientes + ")"; } },
        { tipo: "novos", curto: "mais gente entrando", cands: novosOps.filter(function (v) { return v > r0.novos; }).map(function (v) { return { novos: v, _t: (v - r0.novos) / r0.novos }; }),
          texto: function (a) { return "Trazer " + (a.novos >= 120 ? "mais de 100" : "umas " + a.novos) + " pessoas novas por mês (hoje " + (r0.novos >= 120 ? "mais de 100" : "umas " + r0.novos) + ")"; } }
      ];
      function aplica(alt, sobre) {
        var a = Object.assign({}, sobre || resp);
        Object.keys(alt).forEach(function (k) { if (k.charAt(0) !== "_") a[k] = alt[k]; });
        return a;
      }
      function limpo(alt) { var o = {}; Object.keys(alt).forEach(function (k) { if (k.charAt(0) !== "_") o[k] = alt[k]; }); return o; }
      var resolve = [], ajuda = [];
      ALAV.forEach(function (L) {
        // a menor mudanca que da lucro com folga (sai do vermelho ate o mes 11);
        // sem folga, a menor que da lucro
        var melhor = null, justo = null;
        for (var i = 0; i < L.cands.length; i++) {
          var rr = resumo(montarPlano(aplica(L.cands[i])));
          if (daLucro(rr)) {
            var item = { tipo: L.tipo, curto: L.curto, texto: L.texto(L.cands[i]), alt: limpo(L.cands[i]), tam: L.cands[i]._t, r: rr, justo: !(rr.semVermelho || rr.retorno <= 11) };
            if (rr.semVermelho || rr.retorno <= 11) { resolve.push(item); return; }
            if (!justo) justo = item;
          }
          if (!melhor || rr.caixaFinal > melhor.r.caixaFinal) melhor = { tipo: L.tipo, curto: L.curto, alt: L.cands[i], r: rr, L: L };
        }
        if (justo) { resolve.push(justo); return; }
        if (melhor) ajuda.push(melhor);
      });
      // primeiro o que da lucro com folga; dentro disso, a menor mudanca
      resolve.sort(function (a, b) { return (a.justo ? 1 : 0) - (b.justo ? 1 : 0) || a.tam - b.tam; });
      var lista = resolve.slice(0, 3).map(function (c) { return { tipo: c.tipo, curto: c.curto, texto: c.texto, alt: c.alt, r: c.r, resolve: true }; });
      if (lista.length < 2) {
        // juntar: a cada rodada aplica a alavanca que mais melhora o caixa do mes 12
        var atual = Object.assign({}, resp), usadas = [], textos = [], rr2 = null;
        for (var rodada = 0; rodada < 4; rodada++) {
          var r0b = completar(atual), melhorJ = null;
          ALAV.forEach(function (L) {
            if (usadas.indexOf(L.tipo) >= 0) return;
            var c = L.cands[L.cands.length - 1];
            if (!c) return;
            var t = resumo(montarPlano(aplica(c, atual)));
            if (!melhorJ || t.caixaFinal > melhorJ.r.caixaFinal) melhorJ = { L: L, c: c, r: t };
          });
          if (!melhorJ) break;
          atual = aplica(melhorJ.c, atual); usadas.push(melhorJ.L.tipo); textos.push(melhorJ.L.texto(melhorJ.c)); rr2 = melhorJ.r;
          if (daLucro(rr2)) break;
        }
        if (rr2 && daLucro(rr2)) {
          var altJ = {};
          Object.keys(atual).forEach(function (k) { if (JSON.stringify(atual[k]) !== JSON.stringify(resp[k])) altJ[k] = atual[k]; });
          lista.push({ tipo: "juntar", curto: "várias mudanças", texto: textos.join("; ") , alt: altJ, r: rr2, resolve: true, varias: textos });
        } else {
          ajuda.sort(function (a, b) { return b.r.caixaFinal - a.r.caixaFinal; });
          ajuda.slice(0, 3 - lista.length).forEach(function (m) {
            lista.push({ tipo: m.tipo, curto: m.curto, texto: m.L.texto(m.alt), alt: limpo(m.alt), r: m.r, resolve: false });
          });
        }
      }
      return { lucro: false, base: base, lista: lista };
    }
    function pct(v) { return String(Math.round(v * 10) / 10).replace(".", ",") + "%"; }
    function inteiroBR(v) { return Math.round(v).toLocaleString("pt-BR"); }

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
    // .<empresa>" — uns 60 caracteres contra ~1.500 do #p= com a config inteira.
    // O "1" e a versao do formato: mudou a ordem, muda o numero.
    // codigo do segmento = posicao NESTA lista, que nunca muda (links ja enviados);
    // "casa" saiu da pergunta em 02/12 mas segura a posicao 4 — o completar() troca por "outro"
    var SEG = ["cosmeticos", "suplementos", "moda", "alimentos", "casa", "digital", "outro"];
    // v2 (02/12/2026, noite): "2.<seg>.<rede>.<novos>.<entrada>.<minimo>.<modelo>
    // .<clientes>.<ticket/10>.<comissao>.<custos>.<investimento/1000>.<teto*2>
    // .<empresa>". O "1" (com o sim/nao da internet) continua abrindo.
    // v3 (10/12/2026): igual ao v2, mas a posicao do investimento (que saiu do
    // guiado) leva a MARGEM em %. No v2 essa posicao e ignorada e a margem vem do
    // tipo de produto.
    // v4 (10/12/2026): teto em decimos (*10, a divisao soma com 0,1) e mais um
    // campo com a divisao por nivel antes da empresa: "<niveis*10 com ->_
    // <carreira*10>_<lideres*10>", ou "n" (sem divisao: tabelas do modelo).
    // v5 (10/12/2026, noite): igual ao v4 com o imposto (*2) antes da empresa.
    var MOD = ["unilevel", "svd"], ONL = ["sim", "nao"];
    function codDivisao(d) {
      if (!d) return "n";
      return d.niveis.map(function (x) { return Math.round(x * 10); }).join("-") + "_" + Math.round(d.carreira * 10) + "_" + Math.round((d.lideres || 0) * 10);
    }
    function lerCodDivisao(t) {
      var m = /^([0-9]{1,3}(?:-[0-9]{1,3}){0,14})_([0-9]{1,3})_([0-9]{1,3})$/.exec(String(t || ""));
      if (!m) return null;
      return { niveis: m[1].split("-").map(function (x) { return +x / 10; }), carreira: +m[2] / 10, lideres: +m[3] / 10 };
    }
    function itensDe(resp, r) {
      if (resp && resp.custosItens) return Object.assign(custosPadrao(), resp.custosItens);
      // sem custo nenhum: a estrutura enxuta do tamanho da rede (10/12/2026)
      if (!resp || resp.custos === undefined || resp.custos === null) return custosSugeridos(r.rede);
      // plano antigo so com o total: reparte na proporcao do padrao
      var pad = custosPadrao(), k = r.custos / (somaCustos(pad) || 1), o = {};
      Object.keys(pad).forEach(function (c) { o[c] = Math.round(pad[c] * k / 50) * 50; });
      return o;
    }
    // ---------------------------------------------- link legivel (IA, 02/12/2026)
    // /simulador/guiado/?empresa=..&margem=..&segmento=..&rede=..&novos=..&kit=..&minimo=..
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
      // tipo de produto (desde 10/12 so um atalho da margem; vale pro frete do digital)
      var segBruto = get("segmento");
      if (segBruto) {
        var sx = semAcento(segBruto); achou = true;
        resp.segmento = CMV.hasOwnProperty(sx) ? sx : /cosm|beleza|perfum/.test(sx) ? "cosmeticos" : /suple|saude|bem-estar|nutri/.test(sx) ? "suplementos" : /moda|roupa|acess/.test(sx) ? "moda" : /alime|bebid|comid/.test(sx) ? "alimentos" : /digit|curso|app|assina|servic/.test(sx) ? "digital" : "outro";
      }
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
          else if (isFinite(total) && total >= 0) { resp.custosItens = itensDe({ custos: total }, { custos: total }); achou = true; }
          if (resp.custosItens) resp.custos = somaCustos(resp.custosItens);
          return;
        }
        if (bruto == null || bruto === "") return;
        achou = true;
        if (q.id === "modelo") { resp.modelo = MODELO_NOME[semAcento(bruto)] || PADRAO.modelo; return; }
        var v = parseFloat(String(bruto).replace(",", "."));
        if (!isFinite(v)) { achou = achou; return; }
        if (q.opcoes && q.opcoes.length && typeof q.opcoes[0].v === "number") v = maisPerto(q.opcoes.map(function (o) { return o.v; }), v);
        resp[q.id] = v;
      });
      var emp = get("empresa");
      if (emp) { resp.empresa = String(emp).replace(/\s+/g, " ").trim().slice(0, 60); achou = true; }
      // divisao por nivel (10/12/2026): niveis=10-5-3 (% de cada nivel, decimal
      // com ponto), carreira= e lideres= opcionais. Com niveis e sem teto, o
      // total e a soma
      var impBruto = get("imposto");
      if (impBruto != null && impBruto !== "" && isFinite(parseFloat(String(impBruto).replace(",", ".")))) { resp.imposto = parseFloat(String(impBruto).replace(",", ".")); achou = true; }
      var nivBruto = get("niveis");
      if (nivBruto) {
        var nv = String(nivBruto).split(/[-;,|\s_]+/).map(parseFloat).filter(function (x) { return isFinite(x) && x >= 0; });
        if (nv.length) {
          var num = function (k) { var x = parseFloat(String(get(k) == null ? "" : get(k)).replace(",", ".")); return isFinite(x) ? x : undefined; };
          resp.divisao = { niveis: nv, carreira: num("carreira"), lideres: num("lideres") };
          achou = true;
        }
      }
      if (!achou) return null;
      // o que faltou fica no padrao: o plano abre completo, direto no resultado
      var c = completar(resp);
      PERGUNTAS.forEach(function (q) { if (resp[q.id] === undefined) resp[q.id] = c[q.id]; });
      ["clientes", "ticket", "comissao", "minimo", "kit", "generosidade", "rede", "margem", "segmento", "imposto"].forEach(function (k) { resp[k] = c[k]; });
      if (c.divisao) resp.divisao = c.divisao; else delete resp.divisao;
      if (!resp.custosItens) { resp.custosItens = custosSugeridos(c.rede); resp.custos = somaCustos(resp.custosItens); }
      return resp;
    }
    function paraParametros(resp) {
      var r = completar(resp), itens = itensDe(resp, r), q = [];
      function add(k, v) { q.push(k + "=" + encodeURIComponent(v)); }
      if (resp && resp.empresa) add("empresa", resp.empresa);
      add("margem", r.margem); add("segmento", r.segmento); add("rede", r.rede); add("novos", r.novos); add("kit", r.kit); add("minimo", r.minimo);
      add("modelo", r.modelo === "svd" ? "completo" : "simples");
      add("clientes", r.clientes); add("ticket", r.ticket); add("comissao", r.comissao);
      Q_CUSTOS.itens.forEach(function (it) { add(it.k, Math.round(+itens[it.k] || 0)); });
      add("imposto", r.imposto);
      add("teto", r.generosidade);
      if (r.divisao) {
        add("niveis", r.divisao.niveis.join("-")); add("carreira", r.divisao.carreira);
        if (r.modelo === "svd") add("lideres", r.divisao.lideres);
      }
      return q.join("&");
    }

    function codificar(resp) {
      var r = completar(resp), itens = itensDe(resp, r);
      var partes = ["5", Math.max(0, SEG.indexOf(r.segmento)), r.rede, r.novos, r.kit, r.minimo, Math.max(0, MOD.indexOf(r.modelo)),
        r.clientes, Math.round(r.ticket / 10), r.comissao,
        Q_CUSTOS.itens.map(function (it) { return Math.round((+itens[it.k] || 0) / 50); }).join("-"),
        r.margem, Math.round(r.generosidade * 10), codDivisao(r.divisao), Math.round(r.imposto * 2)];
      var emp = resp && typeof resp.empresa === "string" ? resp.empresa.trim().slice(0, 60) : "";
      return partes.join(".") + (emp ? "." + encodeURIComponent(emp) : "");
    }
    function decodificar(txt) {
      try {
        var a = String(txt || "").split(".");
        var v5 = a[0] === "5", v4 = a[0] === "4" || v5, v3 = a[0] === "3" || v4, v2 = a[0] === "2" || v3;
        if (!(v5 && a.length >= 15) && !(a[0] === "4" && a.length >= 14) && !(!v4 && v2 && a.length >= 13) && !(a[0] === "1" && a.length >= 11)) return null;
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
          resp.generosidade = n(12) / (v4 ? 10 : 2);
          if (v3 && isFinite(n(11))) resp.margem = n(11);
          if (v4) { var dv = lerCodDivisao(a[13]); if (dv) resp.divisao = dv; }
          if (v5 && isFinite(n(14))) resp.imposto = n(14) / 2;
        } else {
          resp.generosidade = n(7) / 2; resp.online = ONL[n(8)] || "sim";
        }
        var emp = a.slice(v5 ? 15 : v4 ? 14 : v2 ? 13 : 11).join(".");
        if (emp) resp.empresa = decodeURIComponent(emp).replace(/\s+/g, " ").trim().slice(0, 60);
        var c = completar(resp);
        resp.minimo = c.minimo; resp.generosidade = c.generosidade; resp.kit = c.kit; resp.rede = c.rede;
        resp.clientes = c.clientes; resp.ticket = c.ticket; resp.comissao = c.comissao; resp.margem = c.margem; resp.imposto = c.imposto;
        if (c.divisao) resp.divisao = c.divisao; else delete resp.divisao;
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
             MAX_NIVEIS: MAX_NIVEIS, divisaoPadrao: divisaoPadrao, somaDiv: somaDiv, formatoDoModelo: formatoDoModelo, escalaDiv: escalaDiv,
             custosPadrao: custosPadrao, somaCustos: somaCustos, custosSugeridos: custosSugeridos, SUGESTOES: SUGESTOES, codificar: codificar, decodificar: decodificar,
             deParametros: deParametros, paraParametros: paraParametros, divisao100: divisao100,
             completar: completar, montarPlano: montarPlano, calibrar: calibrar, payout: payout,
             resumo: resumo, dicas: dicas, moeda: moeda, caminhos: caminhos, daLucro: daLucro, pacoteCompleto: pacoteCompleto };
  }

  if (typeof module !== "undefined" && module.exports) module.exports = fabrica;
  if (raiz.SIM) raiz.SIMW = fabrica(raiz.SIM);
})(typeof window !== "undefined" ? window : globalThis);
