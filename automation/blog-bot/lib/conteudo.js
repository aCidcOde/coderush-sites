/**
 * [Modulo Blog Bot — conferencia do conteudo escrito pelo Claude Code]
 * @Author: Andre Gomes ( @acidcode )
 * @since 2026-12-02
 *
 * POR QUE ISSO EXISTE: com a API, o JSON voltava no schema por forca do
 * response_format e o que fugisse quebrava no render. Agora quem escreve e o
 * Claude Code, num arquivo (conteudo.json), e o run.js confere ANTES de gravar
 * qualquer coisa: estrutura que o template exige (6 sections na ordem certa,
 * CTA exato), limites que viram meta tag (headline, summary, answerBox) e as
 * regras editoriais que ja custaram retrabalho (palavra proibida, nome de
 * cliente, link externo no corpo). Erro aqui = nada publicado e a lista volta
 * pro Claude corrigir.
 */
const { sitePromptStyle, siteProfile } = require("./site-strategy");

const ORDEM_SECTIONS = ["prose", "list", "callout", "prose", "cta-inline", "prose"];

function semAcento(texto) {
  return String(texto || "").normalize("NFD").replace(/[̀-ͯ]/g, "").toLowerCase();
}

function palavras(texto) {
  return String(texto || "").trim().split(/\s+/).filter(Boolean).length;
}

function textoCorrido(c) {
  const partes = [c.eyebrow, c.headline, c.summary, c.answerBox?.question, c.answerBox?.answer, ...(c.tldr || [])];
  for (const s of c.sections || []) partes.push(s?.title, s?.body, ...(s?.items || []));
  for (const f of c.faq || []) partes.push(f?.q, f?.a);
  return partes.filter(Boolean).join("\n");
}

function texto(v) {
  return typeof v === "string" && v.trim().length > 0;
}

/**
 * Devolve { erros, avisos }. Erro bloqueia a publicacao; aviso so vai pro
 * relatorio (limites do briefing que o template tolera, ex.: headline 68 chars).
 */
function validarConteudo(site, c) {
  const erros = [];
  const avisos = [];
  const estilo = sitePromptStyle(site);
  const perfil = siteProfile(site.id) || {};

  if (!c || typeof c !== "object" || Array.isArray(c)) {
    return { erros: ["conteudo.json precisa ser um objeto com eyebrow, headline, summary, answerBox, tldr, sections e faq"], avisos };
  }

  if (!texto(c.eyebrow)) erros.push("eyebrow vazio");
  else if (c.eyebrow.length > 40) erros.push(`eyebrow com ${c.eyebrow.length} chars (max 40)`);

  if (!texto(c.headline)) erros.push("headline vazia");
  else {
    if (c.headline.length < 35 || c.headline.length > 80) erros.push(`headline com ${c.headline.length} chars (aceito 35-80; alvo 50-65)`);
    else if (c.headline.length < 50 || c.headline.length > 65) avisos.push(`headline com ${c.headline.length} chars (alvo 50-65)`);
  }

  if (!texto(c.summary)) erros.push("summary vazio");
  else if (c.summary.length > 300) erros.push(`summary com ${c.summary.length} chars (max 300; alvo 140)`);
  else if (c.summary.length > 160) avisos.push(`summary com ${c.summary.length} chars (alvo 140)`);

  if (!texto(c.answerBox?.question) || !texto(c.answerBox?.answer)) erros.push("answerBox precisa de question e answer");
  else {
    const n = palavras(c.answerBox.answer);
    if (n < 30 || n > 70) erros.push(`answerBox.answer com ${n} palavras (aceito 30-70; alvo 40-50) — vira a meta description`);
  }

  if (!Array.isArray(c.tldr) || c.tldr.length !== 3 || !c.tldr.every(texto)) erros.push("tldr precisa ter exatamente 3 bullets");

  if (!Array.isArray(c.sections) || c.sections.length !== ORDEM_SECTIONS.length) {
    erros.push(`sections precisa ter exatamente ${ORDEM_SECTIONS.length} itens na ordem [${ORDEM_SECTIONS.join(", ")}]`);
  } else {
    c.sections.forEach((s, i) => {
      const esperado = ORDEM_SECTIONS[i];
      if (s?.type !== esperado) {
        erros.push(`sections[${i}].type = "${s?.type}", esperado "${esperado}"`);
        return;
      }
      if (esperado === "prose") {
        if (!texto(s.title) || !texto(s.body)) erros.push(`sections[${i}] (prose) precisa de title e body`);
        else if (palavras(s.body) < 70) erros.push(`sections[${i}].body com ${palavras(s.body)} palavras (min 70)`);
      }
      if (esperado === "list") {
        if (!texto(s.title)) erros.push(`sections[${i}] (list) precisa de title`);
        if (!Array.isArray(s.items) || s.items.length < 4 || s.items.length > 6 || !s.items.every(texto)) {
          erros.push(`sections[${i}].items precisa ter 4-6 itens`);
        }
      }
      if (esperado === "callout" || esperado === "cta-inline") {
        if (!texto(s.body)) erros.push(`sections[${i}] (${esperado}) precisa de body`);
        if (s.ctaLabel !== estilo.cta.label || s.ctaHref !== estilo.cta.path) {
          erros.push(`sections[${i}] (${esperado}): ctaLabel/ctaHref devem ser exatamente "${estilo.cta.label}" / "${estilo.cta.path}"`);
        }
        if (/!/.test(s.body || "")) erros.push(`sections[${i}] (${esperado}) sem exclamacao`);
      }
    });
  }

  if (!Array.isArray(c.faq) || c.faq.length < 3 || c.faq.length > 5 || !c.faq.every((f) => texto(f?.q) && texto(f?.a))) {
    erros.push("faq precisa de 3-5 itens, cada um com q e a");
  }

  const corrido = textoCorrido(c);
  const normal = semAcento(corrido);

  for (const proibida of estilo.bannedWords || []) {
    if (proibida && normal.includes(semAcento(proibida))) erros.push(`palavra proibida no texto: "${proibida}"`);
  }
  // nome de cliente/case nunca aparece em post (perfil.nomesProibidos)
  for (const nome of perfil.nomesProibidos || []) {
    if (new RegExp(`\\b${semAcento(nome)}\\b`).test(normal)) erros.push(`nome que nao pode aparecer em post publico: "${nome}"`);
  }
  if (estilo.excludeSourcesFromContent && /https?:\/\/|\]\(/.test(corrido)) {
    erros.push("sem link externo nem markdown de link no texto (este site nao cita fonte no corpo)");
  }
  // pt-BR com acento: texto todo sem acento e sinal de que saiu em ASCII
  if (corrido.length > 1500 && !/[áàâãéêíóôõúç]/i.test(corrido)) {
    erros.push("texto sem nenhum acento — escreva em portugues com acentuacao correta");
  }

  return { erros, avisos };
}

module.exports = { validarConteudo, ORDEM_SECTIONS };
