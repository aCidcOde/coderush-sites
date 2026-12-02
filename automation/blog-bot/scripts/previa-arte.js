#!/usr/bin/env node
/**
 * [Modulo Blog Bot — previa da arte do post]
 * @Author: Andre Gomes ( @acidcode )
 * @since 2026-12-02
 *
 * O Claude Code desenha a arte do post em SVG (lib/arte.js) e precisa VER o
 * resultado antes de publicar — SVG escrito sem olhar sai com elemento fora do
 * quadro, contraste ruim atras do titulo, composicao torta. Este script gera as
 * duas imagens que vao pro ar, sem publicar nada:
 *
 *   <pasta do svg>/previa-arte.png  — a arte pura (vira o fundo do topo do post)
 *   <pasta do svg>/previa-capa.jpg  — a capa com o titulo (og:image)
 *
 * Uso: node automation/blog-bot/scripts/previa-arte.js --svg=<arte.svg> --titulo="..." [--eyebrow="..."]
 */
const fs = require("node:fs");
const path = require("node:path");
const { spawnSync } = require("node:child_process");
const { rasterizarSvg } = require("../lib/arte");
const { siteProfile } = require("../lib/site-strategy");

function arg(nome) {
  const achado = process.argv.slice(2).find((a) => a.startsWith(`--${nome}=`));
  return achado ? achado.slice(nome.length + 3) : "";
}

const svg = arg("svg");
const titulo = arg("titulo");
const eyebrow = arg("eyebrow");
const siteId = arg("site") || "sistemavendadireta";
if (!svg || !titulo) {
  console.error('uso: node automation/blog-bot/scripts/previa-arte.js --svg=<arte.svg> --titulo="..." [--eyebrow="..."]');
  process.exit(2);
}

try {
  const dir = path.dirname(path.resolve(svg));
  const png = rasterizarSvg(svg, path.join(dir, "previa-arte.png"));
  const capa = path.join(dir, "previa-capa.jpg");
  const paleta = (siteProfile(siteId)?.coverArt?.paletteHex || []).join(",");
  const config = JSON.parse(fs.readFileSync(path.resolve(__dirname, "..", "config", "sites.json"), "utf8"));
  const site = (Array.isArray(config) ? config : config.sites).find((s) => s.id === siteId) || {};
  const r = spawnSync("python3", [
    path.resolve(__dirname, "capa-local.py"),
    `--saida=${capa}`,
    `--titulo=${titulo}`,
    `--eyebrow=${eyebrow}`,
    `--marca=${site.name || siteId}`,
    ...(paleta ? [`--paleta=${paleta}`] : []),
    `--fundo=${png}`
  ], { encoding: "utf8" });
  if (r.status !== 0 || !fs.existsSync(capa)) {
    throw new Error(`capa-local.py falhou: ${(r.stderr || "").trim()}`);
  }
  console.log(`arte: ${png}`);
  console.log(`capa: ${capa}`);
} catch (error) {
  console.error(error.message);
  process.exit(1);
}
