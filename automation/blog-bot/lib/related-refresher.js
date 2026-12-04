const fs = require("node:fs");
const path = require("node:path");
const { buildCrossSiteIndex, pickRelatedFromOtherSites, pickSameSiteRelated } = require("./cross-site");
const {
  SAME_SITE_MARKERS,
  CROSS_SITE_MARKERS,
  renderSameSiteSection,
  renderCrossSiteSection
} = require("./related-renderer");

function escapeRegex(value) {
  return String(value).replace(/[.*+?^${}()|[\]\\]/g, "\\$&");
}

const FOCUS_LABELS = [
  { match: /\b(langchain|langgraph|agentes? inteligentes?|agentes? de ia|agente)\b/i, label: "agentes de IA" },
  { match: /\b(n8n|automação de processos?|orquestração)\b/i, label: "automação de processos" },
  // 04/12/2026: MMN/venda direta antes de PHP — o post do SVD que citava PHP de passagem
  // saia com "Leia tambem sobre PHP e Laravel" (assunto errado pro Google e pro leitor)
  { match: /\b(crm|comissionamento|mmn|venda direta|vendas? diretas?|marketing multinível)\b/i, label: "vendas diretas" },
  { match: /\b(php|laravel)\b/i, label: "PHP e Laravel" },
  { match: /\b(arquitetura|sistemas? legados?|modernização)\b/i, label: "arquitetura de software" },
  { match: /\b(governança|compliance|segurança)\b/i, label: "governança de tecnologia" },
  { match: /\b(ia|inteligência artificial|llm|gpt|copilot)\b/i, label: "IA aplicada" }
];

function inferFocusLabel(title, text) {
  const haystack = `${title || ""} ${text || ""}`;
  for (const entry of FOCUS_LABELS) {
    if (entry.match.test(haystack)) return entry.label;
  }
  return "";
}

function listPostFiles(rootDir, sitesConfig) {
  const files = [];
  for (const site of sitesConfig.sites) {
    if (site.target === "api" || !site.siteRoot) continue;
    const siteRoot = path.resolve(rootDir, site.siteRoot);
    if (!fs.existsSync(siteRoot)) continue;
    const ext = site.renderExtension || "php";
    walkPostFiles(siteRoot, ext).forEach((filePath) => {
      files.push({ siteId: site.id, filePath });
    });
  }
  return files;
}

function walkPostFiles(siteRoot, ext) {
  const out = [];
  const yearRegex = /^\d{4}$/;
  const monthDayRegex = /^\d{2}$/;

  if (!fs.existsSync(siteRoot)) return out;
  for (const yearEntry of fs.readdirSync(siteRoot)) {
    if (!yearRegex.test(yearEntry)) continue;
    const yearPath = path.join(siteRoot, yearEntry);
    if (!fs.statSync(yearPath).isDirectory()) continue;
    for (const monthEntry of fs.readdirSync(yearPath)) {
      if (!monthDayRegex.test(monthEntry)) continue;
      const monthPath = path.join(yearPath, monthEntry);
      if (!fs.statSync(monthPath).isDirectory()) continue;
      for (const dayEntry of fs.readdirSync(monthPath)) {
        if (!monthDayRegex.test(dayEntry)) continue;
        const dayPath = path.join(monthPath, dayEntry);
        if (!fs.statSync(dayPath).isDirectory()) continue;
        for (const slugEntry of fs.readdirSync(dayPath)) {
          const slugPath = path.join(dayPath, slugEntry);
          if (!fs.statSync(slugPath).isDirectory()) continue;
          const candidate = path.join(slugPath, `index.${ext}`);
          if (fs.existsSync(candidate)) {
            out.push(candidate);
          }
        }
      }
    }
  }
  return out;
}

function postPathFromFile(filePath, siteRoot) {
  const rel = path.relative(siteRoot, filePath).replace(/\\/g, "/");
  const match = rel.match(/^(\d{4}\/\d{2}\/\d{2}\/[^/]+)\/index\.[a-z]+$/);
  return match ? `${match[1]}/` : "";
}

function extractTitle(content) {
  const titleMatch = content.match(/<title>([\s\S]*?)<\/title>/i);
  if (titleMatch) {
    return titleMatch[1].split(" | ")[0].replace(/\s+/g, " ").trim();
  }
  const h1Match = content.match(/<h1[^>]*>([\s\S]*?)<\/h1>/i);
  if (h1Match) {
    return h1Match[1].replace(/<[^>]+>/g, " ").replace(/\s+/g, " ").trim();
  }
  return "";
}

function extractSummary(content) {
  const descMatch = content.match(/<meta\s+name="description"\s+content="([^"]+)"/i);
  if (descMatch) return descMatch[1];
  const firstP = content.match(/<p(?=[\s>])[^>]*>([\s\S]*?)<\/p>/i);
  if (firstP) return firstP[1].replace(/<[^>]+>/g, " ").trim();
  return "";
}

function replaceMarkedSegment(content, markers, replacement) {
  const regex = new RegExp(`${escapeRegex(markers.start)}[\\s\\S]*?${escapeRegex(markers.end)}`);
  if (regex.test(content)) {
    return { updated: content.replace(regex, replacement), inserted: false };
  }
  return { updated: content, inserted: true };
}

function findLegacyLeiaTambemSection(content) {
  const heading = /<section[^>]*>[\s\S]*?<h2[^>]*>\s*Leia\s+(tamb[ée]m|Tamb[ée]m)\s*<\/h2>/i;
  const match = content.match(heading);
  if (!match) return null;
  const start = match.index;
  const closing = "</section>";
  const close = content.indexOf(closing, start);
  if (close === -1) return null;
  return { start, end: close + closing.length };
}

function ensureSameSiteSection(content, sectionHtml) {
  if (!sectionHtml) return content;
  const replaced = replaceMarkedSegment(content, SAME_SITE_MARKERS, sectionHtml);
  if (!replaced.inserted) return replaced.updated;

  const legacy = findLegacyLeiaTambemSection(content);
  if (legacy) {
    return content.slice(0, legacy.start) + sectionHtml + content.slice(legacy.end);
  }
  const mainCloseIndex = content.lastIndexOf("</main>");
  if (mainCloseIndex === -1) return content;
  return `${content.slice(0, mainCloseIndex)}${sectionHtml}\n${content.slice(mainCloseIndex)}`;
}

function ensureCrossSiteSection(content, sectionHtml) {
  if (!sectionHtml) return content;
  const replaced = replaceMarkedSegment(content, CROSS_SITE_MARKERS, sectionHtml);
  if (!replaced.inserted) return replaced.updated;

  const sameSiteEndIndex = content.indexOf(SAME_SITE_MARKERS.end);
  if (sameSiteEndIndex !== -1) {
    const insertAt = sameSiteEndIndex + SAME_SITE_MARKERS.end.length;
    return `${content.slice(0, insertAt)}\n${sectionHtml}${content.slice(insertAt)}`;
  }
  const mainCloseIndex = content.lastIndexOf("</main>");
  if (mainCloseIndex === -1) return content;
  return `${content.slice(0, mainCloseIndex)}${sectionHtml}\n${content.slice(mainCloseIndex)}`;
}

const SITES_SEM_HUB = new Set(["sistemavendadireta"]);

function refreshPostContent({ content, currentSite, currentPostPath, currentTitle, currentText, index, siteRootAbs }) {
  const sameCards = pickSameSiteRelated({
    currentSiteId: currentSite.id,
    currentPostPath,
    currentTitle,
    currentText,
    index,
    max: 3
  });
  // SVD sem a secao "Conheca tambem o hub CodeRush" desde 26/11/2026: o usuario
  // decidiu "focar tudo no sistema venda direta" — post do SVD nao manda o leitor
  // (nem o link) pra Codafacil, CodeRush ou BFR. Os outros sites continuam cruzando.
  const crossCards = SITES_SEM_HUB.has(currentSite.id) ? [] : pickRelatedFromOtherSites({
    currentSiteId: currentSite.id,
    currentTitle,
    currentText,
    index,
    max: 3
  });

  const sitePathPrefix = "../../../../";
  const blogHref = `${sitePathPrefix}blog/`;

  const focusLabel = inferFocusLabel(currentTitle, currentText);
  const sameSection = renderSameSiteSection(sameCards, sitePathPrefix, blogHref, {
    currentSiteId: currentSite.id,
    focusLabel,
    siteRootAbs
  });
  const crossSection = renderCrossSiteSection(crossCards, { currentSiteId: currentSite.id });

  let updated = content;
  updated = ensureSameSiteSection(updated, sameSection);
  updated = ensureCrossSiteSection(updated, crossSection);

  return {
    content: updated,
    sameCount: sameCards.length,
    crossCount: crossCards.length
  };
}

// opcoes.soSites: reescreve so os posts desses sites (o indice cruzado continua
// usando todos). Existe pra mudar o desenho de um site sem mexer nos outros.
function refreshAllPosts(rootDir, sitesConfig, opcoes = {}) {
  const index = buildCrossSiteIndex(rootDir, sitesConfig);
  const files = listPostFiles(rootDir, sitesConfig);
  const sitesById = Object.fromEntries(sitesConfig.sites.map((s) => [s.id, s]));

  let touched = 0;
  let unchanged = 0;
  const errors = [];

  for (const { siteId, filePath } of files) {
    const site = sitesById[siteId];
    if (!site) continue;
    if (opcoes.soSites && !opcoes.soSites.includes(siteId)) continue;

    try {
      const content = fs.readFileSync(filePath, "utf8");
      const siteRoot = path.resolve(rootDir, site.siteRoot);
      const currentPostPath = postPathFromFile(filePath, siteRoot);
      const currentTitle = extractTitle(content);
      const currentText = extractSummary(content);

      const result = refreshPostContent({
        content,
        currentSite: site,
        currentPostPath,
        currentTitle,
        currentText,
        index,
        siteRootAbs: siteRoot
      });

      if (result.content !== content) {
        fs.writeFileSync(filePath, result.content, "utf8");
        touched += 1;
      } else {
        unchanged += 1;
      }
    } catch (error) {
      errors.push({ filePath, error: error.message || String(error) });
    }
  }

  return { touched, unchanged, errors, totalCards: index.length, totalFiles: files.length };
}

module.exports = {
  refreshAllPosts,
  refreshPostContent,
  listPostFiles
};
