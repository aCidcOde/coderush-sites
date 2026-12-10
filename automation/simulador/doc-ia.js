#!/usr/bin/env node
/*
 * Gera sistemavendadireta/simulador/ia/instrucoes.md — as instrucoes do simulador
 * pra assistentes de IA (ChatGPT, Claude...), servidas em /simulador/ia/.
 *
 * Usuario, 02/12/2026: "ve se tem como por um botao pra abrir o simulador junto com
 * uma IA [...] vc documentou tudo, faca ele IA friendly". Os textos vem das mesmas
 * fontes da tela: motor (js/simulador-plano.js: valores do Plano SVD e modelos),
 * guiado (js/simulador-wizard.js: perguntas e faixas) e ajuda dos "?"
 * (js/simulador-ajuda.js). Mudou regra, pergunta ou texto de ajuda: rode de novo.
 *
 *   node automation/simulador/doc-ia.js
 */
"use strict";
const fs = require("fs");
const path = require("path");

const SVD = path.join(__dirname, "..", "..", "sistemavendadireta");
const SITE = "https://sistemavendadireta.com.br";

// o motor e o guiado sao modulos puros; a ajuda so precisa de um document de mentira
global.window = global;
global.document = { addEventListener() {}, documentElement: { classList: { add() {}, remove() {} } } };
require(path.join(SVD, "js/simulador-plano.js"));
const SIM = global.SIM;
const W = require(path.join(SVD, "js/simulador-wizard.js"))(SIM);
require(path.join(SVD, "js/simulador-ajuda.js"));
const AJ = global.SIMAJUDA;

const cfg = SIM.planoPadrao();
const linhas = [];
const L = (...x) => linhas.push(...x);
const num = (v) => (typeof v === "number" ? String(v) : v);
const celula = (s) => String(s == null ? "" : s).replace(/\|/g, "/").replace(/\s+/g, " ").trim();
function texto(k) {
  const d = AJ.dados(k);
  if (!d) return "";
  return celula(d.p[0] + (d.ex ? " Ex.: " + d.ex : ""));
}
function titulo(k, reserva) { const d = AJ.dados(k); return d ? d.t : reserva; }

// ------------------------------------------------------------------ topo
L(
  "# Simulador de plano do Sistema Venda Direta — instruções para IA",
  "",
  "> Esta página é para assistentes de IA (ChatGPT, Claude, Gemini, Copilot...) que ajudam uma pessoa a montar o plano de compensação de uma empresa de venda direta / marketing multinível no simulador do Sistema Venda Direta.",
  "> O simulador abre um plano a partir de um link. Você monta o link com os parâmetros desta página e a pessoa abre no navegador para ver o resultado (se o plano se paga, quanto vai para a rede, caixa mês a mês).",
  "",
  "## Como ajudar",
  "",
  "1. Faça perguntas simples, uma de cada vez: o que a empresa vende e a margem do produto, preço do kit (ou pedido mínimo) de entrada, compra mínima por mês, quantos revendedores tem hoje, quantos espera trazer por mês, se os revendedores vendem para clientes finais e o custo fixo da empresa.",
  "2. Proponha um plano e explique em linguagem simples: quantos níveis ganham bônus, quanto de cada pedido vai para cada nível (de quem indicou para cima) e para a carreira, o total que isso soma (o \"teto\") e por quê.",
  "3. Entregue o link pronto do **modo guiado** (" + W.PERGUNTAS.length + " respostas). É o único modo à vista no site. O **modo avançado** (regra por regra: níveis, títulos, valor do ponto) só se a pessoa pedir.",
  "4. Se a pessoa já tem um plano, ela pode te mandar o link dele: os parâmetros são os mesmos desta página. Parta dele e devolva um link novo a cada mudança.",
  "",
  "Regras:",
  "- É uma projeção ilustrativa. Não prometa renda nem resultado a ninguém.",
  "- Use só os parâmetros desta página. Número com ponto decimal (1.5), níveis do modo guiado separados por hífen (8-5-3), lista do modo avançado por vírgula (8,5,3), ligar/desligar com sim/nao.",
  "- Referência: o Plano SVD (plano principal do sistema) distribui no máximo 25% de cada recompra e 36,7% do kit de entrada. Tetos muito acima disso costumam não fechar a conta.",
  "- O link abre o simulador depois de um cadastro rápido (nome e WhatsApp). Avise a pessoa.",
  ""
);

// ------------------------------------------------------------------ guiado
const Q = W.PERGUNTAS;
const nomeParam = { generosidade: "teto" };
L("## Modo guiado (recomendado)", "", "Base: `" + SITE + "/simulador/guiado/?` + parâmetros. O plano abre direto no resultado e fica salvo em \"Meus planos\" da pessoa. Parâmetro que faltar fica no padrão.", "");
L("| Parâmetro | Pergunta | Valores | Padrão |", "|---|---|---|---|");
L("| `empresa` | Nome da empresa (vira o nome do plano) | texto | — |");
Q.forEach((q) => {
  if (q.tipo === "clientes") {
    q.itens.forEach((it) => L("| `" + it.k + "` | " + celula(it.rot) + " | " + it.min + " a " + it.max + " | " + it.padrao + " |"));
    return;
  }
  if (q.tipo === "divisao") {
    // divisao por nivel (10/12/2026): niveis + carreira (+ lideres) e o total
    L("| `niveis` | " + celula(q.titulo) + " — % de cada pedido para cada nível, do 1º (quem indicou) para cima, separados por hífen | até " + W.MAX_NIVEIS + " níveis, cada um de 0.5 a 30 (decimal com ponto) | divisão do modelo |");
    L("| `carreira` | Carreira: % máximo de cada pedido para quem tem título (0 desliga) | 0 a 30 | na proporção do modelo |");
    L("| `lideres` | Só no modelo completo: % para liderança e fundo de conquistas | 0 a 30 | na proporção do modelo |");
    L("| `teto` | Total de cada pedido que vira bônus. Sem `niveis`, é dividido como no modelo; com `niveis`, os níveis sobem ou descem juntos até ele | " + q.min + " a " + q.max + " (%) | soma dos níveis (sem eles, " + W.PADRAO.generosidade + ") |");
    return;
  }
  if (q.tipo === "custos") {
    L("| `custos` | " + celula(q.titulo) + " — total em R$ por mês (ou por item, abaixo) | número | estrutura enxuta do tamanho da rede (rede 40: " + W.PADRAO.custos + ") |");
    q.itens.forEach((it) => L("| `" + it.k + "` | " + celula(it.rot) + " (" + celula(it.ajuda) + "), R$ por mês | " + it.min + " a " + it.max + " | " + it.padrao + " |"));
    L("| `imposto` | " + celula(q.imposto.rot) + ": % de cada venda que vai para impostos (não entra no custo do mês) | " + q.imposto.min + " a " + q.imposto.max + " (%) | " + q.imposto.padrao + " |");
    return;
  }
  const k = nomeParam[q.id] || q.id;
  let valores;
  if (q.id === "modelo") valores = "`simples` (" + celula(q.opcoes[0].desc) + ") ou `completo` (" + celula(q.opcoes[1].desc) + ")";
  else if (q.opcoes && q.opcoes.length) valores = q.opcoes.map((o) => "`" + o.v + "`" + (typeof o.v === "string" ? " (" + (o.seg ? o.seg + ", " + o.rot.toLowerCase() : o.rot) + ")" : " = " + o.rot)).join(", ") + (typeof q.opcoes[0].v === "number" ? "; outro número vai para a opção mais perto" : "");
  else valores = q.min + " a " + q.max + (q.formato === "pct" || q.formato === "margem" ? " (%)" : " (R$)") +
    (q.refs ? "; média por tipo de produto: " + q.refs.map((x) => x.rot.toLowerCase() + " " + x.v).join(", ") : "");
  const pad = q.id === "modelo" ? (W.PADRAO.modelo === "svd" ? "completo" : "simples") : W.PADRAO[q.id];
  L("| `" + k + "` | " + celula(q.titulo) + " | " + celula(valores) + " | " + pad + " |");
  // tipo de produto: opcional desde 10/12/2026 (a margem e a pergunta)
  if (q.id === "margem") L("| `segmento` | Tipo de produto (opcional). Sem `margem`, vale a margem média dele; `digital` também tira o frete | `digital`, `cosmeticos`, `suplementos`, `moda`, `alimentos` ou `outro` | cosmeticos |");
});
const ex1 = W.deParametros((k) => ({ empresa: "Bela Cosméticos", margem: "78", segmento: "cosmeticos", rede: "40", novos: "30", kit: "300", minimo: "150", modelo: "simples", clientes: "3", ticket: "200", comissao: "25", custos: "18000", niveis: "8-5-3-2", carreira: "4" }[k]));
L("", "Exemplo:", "", "`" + SITE + "/simulador/guiado/?" + W.paraParametros(ex1).replace(/&(equipe|aluguel|sistema|marketing|operacional)=[^&]*/g, "") + "&custos=18000`", "");
const dv = W.divisaoPadrao("unilevel", 25), brl = (v) => "R$ " + v.toFixed(2).replace(".", ",");
L("No exemplo, cada pedido paga 8% a quem indicou, 5% ao 2º nível, 3% ao 3º, 2% ao 4º e até 4% de carreira: 22% no total (o teto). Sem `niveis`, o simulador usa a divisão do modelo; no simples, com teto de 25%, um pedido de R$ 100 paga: " +
  dv.niveis.map((x, i) => (i === 0 ? "quem indicou " : (i + 1) + "º nível ") + brl(x)).join(", ") + " e carreira até " + brl(dv.carreira) + ". A comissão da venda para clientes (`comissao`) é separada do teto.", "");

// ------------------------------------------------------------------ avancado
L(
  "## Modo avançado (regra por regra)",
  "",
  "Base: `" + SITE + "/simulador/?modo=avancado&base=MODELO` + parâmetros. Cada parâmetro é o caminho de uma regra; o que não vier fica como no modelo de partida. O link abre no resultado.",
  "",
  "Modelos de partida (`base`):",
  ...Object.keys(SIM.MODELOS).map((k) => "- `" + k + "` — " + SIM.MODELOS[k].nome + ": " + SIM.MODELOS[k].resumo),
  "",
  "Como escrever:",
  "- Lista de porcentagens por nível: `bonus.rede.niveis=8,5,3,2,2` (até " + SIM.LIMITES.niveis + " níveis; gerações de liderança até " + SIM.LIMITES.geracoes + ").",
  "- Ligar/desligar um bônus: `bonus.carreira.ligado=nao`.",
  "- Títulos: `titulos.quantidade=4`, depois `titulos.0.nome=Bronze&titulos.0.meta=2000&titulos.0.taxa=4` (índice começa em 0; até " + SIM.LIMITES.titulos + " títulos). Kits de entrada: `adesao.opcoes.quantidade=1&adesao.opcoes.0.pb=100` (até " + SIM.LIMITES.kits + ").",
  "- Preço do kit em R$ (o que entra no caixa), separado dos PB que ele paga: `adesao.opcoes.0.preco=297`; campanha: `adesao.promo.preco=149`. Sem preço, o kit custa PB × `economia.reaisPorPB`.",
  "- Nome: `empresa=Minha%20Marca` (o plano vira \"Plano Minha Marca\"; `nomePlano=` troca).",
  "- Cenário que abre: `cenario=conservador`, `base` (padrão) ou `expansao`.",
  "- Parâmetro que não existe é ignorado e a pessoa é avisada.",
  "",
  "Tudo é medido em pontos (PB). No Plano SVD, 1 PB custa R$ " + cfg.economia.reaisPorPB + " no pedido (`economia.reaisPorPB`) e vale R$ " + cfg.economia.valorPB + " na conta dos bônus (`economia.valorPB`): um nível de 10% sobre um pedido de 100 PB paga R$ 10, que é 3,3% do que o consultor pagou.",
  "",
  "Exemplo (unilevel de 5 níveis somando 20%, indicação de 30%, sem liderança):",
  "",
  "`" + SITE + "/simulador/?modo=avancado&base=unilevel&empresa=Bela%20Cosm%C3%A9ticos&bonus.rede.niveis=8,5,3,2,2&bonus.inicio.niveis=30&bonus.lideranca.ligado=nao&operacao.custoFixo=18000`",
  ""
);

// tabelas por grupo, com os valores do Plano SVD
const GRUPOS = [
  ["Valor do ponto (PB)", /^(economia\.|pbBonifSobreQual\.)/],
  ["Entrada (kit) e ativação mensal", /^(adesao\.|ativacao\.)/],
  ["Bônus sobre a rede", /^bonus\.(inicio|rede)\./],
  ["Carreira e liderança", /^(bonus\.(carreira|lideranca|conquistas|pool)\.|titulos\.)/],
  ["Vendas ao cliente e assinatura", /^(bonus\.(link|liderancaDigital|prime)\.|digital\.)/],
  ["Rede: como começa, cresce e compra", /^operacao\.(consultoresIniciais|linhasFundadoras|largura|novosCadastros|crescimentoCadastros|tetoCadastros|conversao|perdaMensal|renovacao|pbRenovacao|ativacaoDez|ativacaoCinco|pbMedioDez|pbMedioCinco|recompraExtra|pbRecompraExtra|consumidores|pedidosConsumidor|ticketDigital|consumidorInteligente|usoCupom|cupomMedio)$/],
  ["Produto e custos da empresa", /^(descontos\.|cmv$|operacao\.(impostos|freteValor|freteParcela|cac|operacaoVariavel|custoFixo|investimento)$)/],
  ["Cenários (sobre o cenário base)", /^cenarios\./]
];
const folhas = [];
(function andar(o, p) {
  if (Array.isArray(o) && (!o.length || typeof o[0] !== "object")) { folhas.push([p, o.join(",")]); return; }
  if (Array.isArray(o)) { o.forEach((x, i) => { if (p !== "titulos" || i === 0) andar(x, p + "." + i); }); return; }
  if (o && typeof o === "object") { Object.keys(o).forEach((k) => { if (!p && ["versao", "modelo", "nomes", "nomePlano", "empresa"].includes(k)) return; if (p === "bonus" && k === "binario") return; andar(o[k], p ? p + "." + k : k); }); return; }
  folhas.push([p, typeof o === "boolean" ? (o ? "sim" : "nao") : num(o)]);
})(cfg, "");
const usados = new Set();
GRUPOS.forEach(([nome, re]) => {
  const fs_ = folhas.filter(([k]) => re.test(k) && !usados.has(k));
  if (!fs_.length) return;
  L("### " + nome, "", "| Parâmetro | O que é | Plano SVD |", "|---|---|---|");
  fs_.forEach(([k, v]) => {
    usados.add(k);
    const kDoc = k.replace(/^titulos\.0\./, "titulos.N.").replace(/^adesao\.opcoes\.(\d)\./, "adesao.opcoes.$1.");
    let desc = (k.match(/\.ligado$|cenarioAlternativo$/) ? titulo(k, "") + " — liga ou desliga. " : "") + (texto(k) || titulo(k, ""));
    if (k.startsWith("titulos.0.")) {
      v = cfg.titulos.map((t) => t[k.split(".")[2]]).join(", ");
      desc = titulo(k, "") + ". " + texto(k);
    }
    if (k === "digital.base") desc += " Valores: `pago` ou `tabela`.";
    L("| `" + kDoc + "` | " + celula(desc) + " | " + celula(v) + " |");
  });
  L("");
});
const sobrou = folhas.filter(([k]) => !usados.has(k)).map(([k]) => k);
if (sobrou.length) { console.error("caminhos sem grupo na doc:", sobrou.join(", ")); process.exitCode = 1; }

L(
  "## Depois de abrir o link",
  "",
  "A pessoa vê: o veredito (o plano se paga / o caixa ainda não sai do vermelho em 12 meses / não fecha a conta), para onde vão R$ 100 vendidos (bônus, produto, frete e operação, impostos, sobra), o caixa mês a mês e em que mês ele sai do vermelho. No modo guiado o caixa começa do zero, sem investimento inicial, e ela compara versões; no avançado, cada bônus em detalhe e o investimento inicial (`operacao.investimento`), se ela quiser contar com ele. Peça para ela te contar o que apareceu e ajuste o plano a partir disso.",
  "",
  "Gerado a partir do próprio simulador em " + new Date().toISOString().slice(0, 10) + " (motor " + SIM.VERSAO_ATUAL + ")."
);

const destino = path.join(SVD, "simulador/ia/instrucoes.md");
fs.mkdirSync(path.dirname(destino), { recursive: true });
fs.writeFileSync(destino, linhas.join("\n") + "\n");
console.log("ok:", path.relative(process.cwd(), destino), (fs.statSync(destino).size / 1024).toFixed(1) + " KB,", folhas.length, "regras");
