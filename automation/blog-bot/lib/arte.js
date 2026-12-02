/**
 * [Modulo Blog Bot — arte do post desenhada pelo Claude Code]
 * @Author: Andre Gomes ( @acidcode )
 * @since 2026-12-02
 *
 * POR QUE ISSO EXISTE: em 02/12/2026 o usuario tirou a IA paga da geracao e
 * pediu que o proprio Claude Code escrevesse o post E fizesse a imagem ("pq vc
 * mesmo nao gera a imagem?"). O Claude nao gera foto; ele desenha em codigo.
 * Entao a arte de cada post e um SVG escrito a mao pra aquele assunto, e este
 * modulo so faz duas coisas deterministicas com ele:
 *
 *   1. confere as regras da arte (sem texto, sem script, sem recurso externo,
 *      1200x630) — o que a IA de imagem errava (texto alucinado na arte) aqui
 *      vira erro de validacao, antes de ir pro ar;
 *   2. rasteriza pra PNG com o Chrome headless da maquina.
 *
 * O PNG vira o fundo do topo do post (fundos/<slug>.webp) e, com o titulo
 * desenhado por cima pelo capa-local.py, a capa .jpg do og:image.
 */
const fs = require("node:fs");
const os = require("node:os");
const path = require("node:path");
const { spawnSync } = require("node:child_process");

const LARGURA = 1200;
const ALTURA = 630;

const CHROMES = [
  process.env.CHROME_BIN,
  "/usr/bin/google-chrome",
  "/usr/bin/google-chrome-stable",
  "/usr/bin/chromium",
  "/usr/bin/chromium-browser"
].filter(Boolean);

function acharChrome() {
  return CHROMES.find((p) => fs.existsSync(p)) || null;
}

/**
 * Regras da arte. Devolve a lista de erros (vazia = ok).
 *
 * Texto e proibido porque o titulo ja vai em HTML no topo e desenhado na capa:
 * letra na arte repete a frase ou, pior, briga com ela. Script/foreignObject e
 * recurso externo sao proibidos porque o SVG e aberto num navegador de verdade
 * pra rasterizar — e porque arte que depende de rede nao e reproduzivel.
 */
function validarSvg(texto) {
  const erros = [];
  const svg = String(texto || "");
  if (!/<svg[\s>]/i.test(svg)) erros.push("nao e um SVG (falta a tag <svg>)");
  if (/<text[\s>]|<tspan[\s>]|<textPath[\s>]/i.test(svg)) {
    erros.push("a arte nao pode ter texto (<text>/<tspan>/<textPath>) — o titulo entra por cima depois");
  }
  if (/<script[\s>]/i.test(svg)) erros.push("sem <script> na arte");
  if (/<foreignObject[\s>]/i.test(svg)) erros.push("sem <foreignObject> na arte");
  if (/<image[\s>]/i.test(svg)) erros.push("sem <image>: a arte e vetorial, desenhada no proprio SVG");
  if (/(?:href|src)\s*=\s*["']\s*(?:https?:|\/\/|data:|file:)/i.test(svg) || /url\(\s*["']?\s*(?:https?:|\/\/|file:)/i.test(svg)) {
    erros.push("sem recurso externo (http, data:, file:) — so referencias internas (#id)");
  }
  const viewBox = svg.match(/viewBox\s*=\s*["']\s*([\d.\-]+)[\s,]+([\d.\-]+)[\s,]+([\d.]+)[\s,]+([\d.]+)/i);
  if (!viewBox || Number(viewBox[3]) !== LARGURA || Number(viewBox[4]) !== ALTURA) {
    erros.push(`viewBox precisa ser "0 0 ${LARGURA} ${ALTURA}"`);
  }
  if (Buffer.byteLength(svg, "utf8") > 400 * 1024) erros.push("SVG acima de 400 KB — simplifique");
  return erros;
}

/**
 * SVG -> PNG 1200x630. Lanca erro com a mensagem do Chrome se falhar.
 *
 * Perfil temporario proprio: sem ele, um Chrome ja aberto na maquina (o
 * puppeteer dos testes, por exemplo) segura o lock do perfil padrao e o
 * --screenshot sai sem arquivo.
 */
function rasterizarSvg(svgPath, pngPath) {
  const svg = fs.readFileSync(svgPath, "utf8");
  const erros = validarSvg(svg);
  if (erros.length) {
    throw new Error(`arte invalida (${path.basename(svgPath)}): ${erros.join("; ")}`);
  }
  const chrome = acharChrome();
  if (!chrome) throw new Error("Chrome/Chromium nao encontrado (defina CHROME_BIN)");

  const perfil = fs.mkdtempSync(path.join(os.tmpdir(), "arte-chrome-"));
  // pagina sem margem com o SVG no tamanho exato: abrir o .svg direto depende
  // de width/height no proprio arquivo, que o autor pode ter deixado de fora
  const pagina = path.join(perfil, "arte.html");
  fs.writeFileSync(pagina,
    `<!doctype html><html><head><meta charset="utf-8"><style>html,body{margin:0;padding:0;background:#040c1e;overflow:hidden}` +
    `img{display:block;width:${LARGURA}px;height:${ALTURA}px}</style></head>` +
    `<body><img src="file://${path.resolve(svgPath)}"></body></html>`);
  fs.rmSync(pngPath, { force: true });
  const r = spawnSync(chrome, [
    "--headless=new",
    "--no-sandbox",
    "--disable-gpu",
    "--hide-scrollbars",
    "--allow-file-access-from-files",
    "--force-device-scale-factor=1",
    `--user-data-dir=${perfil}`,
    `--window-size=${LARGURA},${ALTURA}`,
    "--virtual-time-budget=2000",
    `--screenshot=${path.resolve(pngPath)}`,
    `file://${pagina}`
  ], { encoding: "utf8", timeout: 90000 });
  fs.rmSync(perfil, { recursive: true, force: true });

  if (!fs.existsSync(pngPath)) {
    const detalhe = (r.stderr || r.error?.message || "").split("\n").filter((l) => !/dbus|DBus/.test(l)).slice(-3).join(" ");
    throw new Error(`Chrome nao gerou o PNG da arte: ${detalhe || "sem detalhe"}`);
  }
  return pngPath;
}

module.exports = { validarSvg, rasterizarSvg, LARGURA, ALTURA };
