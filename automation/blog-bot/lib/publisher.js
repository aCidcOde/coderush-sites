const fs = require("node:fs");
const path = require("node:path");
const { spawnSync } = require("node:child_process");
const { siteProfile } = require("./site-strategy");
const { inserirTelas } = require("./telas-produto");
const { topoDoCard, fundoDoPost } = require("./card-topo");

const HOME_MARKERS = {
  start: "<!-- BLOG-HOME-CARDS:START -->",
  end: "<!-- BLOG-HOME-CARDS:END -->"
};

const INDEX_MARKERS = {
  start: "<!-- BLOG-INDEX-CARDS:START -->",
  end: "<!-- BLOG-INDEX-CARDS:END -->"
};

const SITE_COPY = {
  coderush: {
    blogName: "Blog CodeRush",
    homeSectionTitle: "Blog CodeRush",
    homeSectionDescription:
      "Conteúdo sobre software sob medida, IA, automação e governança para empresas que precisam escalar com critério.",
    indexTitle: "Blog CodeRush | Todos os posts",
    indexDescription:
      "Artigos da CodeRush sobre software sob medida, IA, automação e operação de tecnologia.",
    articleLabel: "Blog CodeRush",
    footerBlurb:
      "A CodeRush conecta software sob medida, IA e automação ao objetivo do negócio com execução pragmática.",
    ctaTitle: "Quer destravar uma iniciativa de tecnologia com critério?",
    ctaBody:
      "A CodeRush estrutura arquitetura, entrega e automação para tirar iniciativas críticas do papel sem improviso.",
    ctaPath: "#contato",
    ctaLabel: "Fale com a CodeRush",
    phone: "11 99456-6726",
    email: "contato@coderush.com.br",
    accentLinkClass: "text-blue-400 hover:text-blue-300",
    headingBarClass: "bg-blue-400",
    bodyClass: "min-h-screen bg-[#020b1a] text-white antialiased",
    headerClass: "border-b border-white/10 bg-[#020b1a]/95 backdrop-blur",
    footerClass: "border-t border-white/10 bg-[#020b1a]/80",
    navLinks: [
      { href: "", label: "Site principal" },
      { href: "#empresas", label: "Empresas" },
      { href: "blog/", label: "Blog" },
      { href: "#contato", label: "Contato" }
    ]
  },
  codafacil: {
    blogName: "Blog Codafacil.dev",
    homeSectionTitle: "Blog Codafacil.dev",
    homeSectionDescription:
      "Conteúdo sobre software sob medida, entrega orientada por IA, integrações e automação para times de produto e operação.",
    indexTitle: "Blog Codafacil.dev | Todos os posts",
    indexDescription:
      "Artigos da Codafacil.dev sobre desenvolvimento com IA, integrações e software sob medida.",
    articleLabel: "Blog Codafacil.dev",
    footerBlurb:
      "A Codafacil.dev acelera software sob medida com IA sem abrir mão de engenharia, testes e clareza de escopo.",
    ctaTitle: "Precisa tirar um produto ou integração do papel?",
    ctaBody:
      "A Codafacil.dev combina engenharia e IA aplicada para acelerar a entrega sem perder governança técnica.",
    ctaPath: "#contato",
    ctaLabel: "Fale com a Codafacil.dev",
    phone: "11 99456-6726",
    email: "",
    accentLinkClass: "text-sky-300 hover:text-white",
    headingBarClass: "bg-sky-300",
    bodyClass: "min-h-screen bg-[#04110d] text-white antialiased",
    headerClass: "border-b border-white/10 bg-[#04110d]/95 backdrop-blur",
    footerClass: "border-t border-white/10 bg-[#04110d]/80",
    navLinks: [
      { href: "", label: "Site principal" },
      { href: "#servicos", label: "Serviços" },
      { href: "blog/", label: "Blog" },
      { href: "#contato", label: "Contato" }
    ]
  },
  fluxointeligenteia: {
    blogName: "Blog FluxoInteligente IA",
    homeSectionTitle: "Blog FluxoInteligente IA",
    homeSectionDescription:
      "Conteúdo sobre agentes corporativos, RAG, tools, automação segura e IA aplicada a operações que precisam escalar com governança.",
    indexTitle: "Blog FluxoInteligente IA | Todos os posts",
    indexDescription:
      "Artigos da FluxoInteligente IA sobre agentes corporativos, RAG, tools, permissões, auditoria, canais e automação com IA.",
    articleLabel: "Blog FluxoInteligente IA",
    footerBlurb:
      "A FluxoInteligente IA cria agentes corporativos conectados a documentos, sistemas, canais e tools, com permissões, auditoria e governança.",
    ctaTitle: "Quer criar um agente corporativo em produção?",
    ctaBody:
      "A FluxoInteligente IA estrutura RAG, tools, integrações, canais e controles para colocar agentes corporativos em operação real.",
    ctaPath: "#contato",
    ctaLabel: "Fale com a FluxoInteligente IA",
    phone: "11 99456-6726",
    email: "contato@fluxointeligenteia.com.br",
    accentLinkClass: "text-emerald-400 hover:text-emerald-300",
    headingBarClass: "bg-emerald-400",
    bodyClass: "min-h-screen bg-[#04110d] text-white antialiased",
    headerClass: "border-b border-white/10 bg-[#04110d]/95 backdrop-blur",
    footerClass: "border-t border-white/10 bg-[#04110d]/80",
    navLinks: [
      { href: "", label: "Site principal" },
      { href: "#solucoes", label: "Soluções" },
      { href: "blog/", label: "Blog" },
      { href: "#contato", label: "Contato" }
    ]
  },
  bfrintelligence: {
    blogName: "Conteúdos BFR Intelligence",
    homeSectionTitle: "Conteúdos",
    homeSectionDescription:
      "Guias, análises e playbooks para colocar agentes de IA na operação real — com contexto, integração, segurança e resultado mensurável.",
    indexTitle: "Conteúdos | BFR Intelligence",
    indexDescription:
      "Artigos da BFR Intelligence sobre engenharia de agentes, automação e integrações, governança e ROI de IA na operação.",
    articleLabel: "BFR Intelligence",
    footerBlurb:
      "A BFR Intelligence coloca agentes de IA na operação real, com contexto, integração, segurança e resultado mensurável.",
    ctaTitle: "Quer tirar a IA do piloto e colocar na operação?",
    ctaBody:
      "A BFR estrutura agentes com contexto do negócio, integração aos seus sistemas, governança e ROI mensurável.",
    ctaPath: "#contato",
    ctaLabel: "Criar meu agente",
    phone: "",
    email: "",
    accentLinkClass: "",
    headingBarClass: "",
    bodyClass: "bfr-blog",
    headerClass: "",
    footerClass: "",
    navLinks: [
      { href: "", label: "Início" },
      { href: "conteudos/", label: "Conteúdos" },
      { href: "#contato", label: "Contato" }
    ]
  },
  sistemavendadireta: {
    blogName: "Blog SVD",
    homeSectionTitle: "Blog SVD",
    homeSectionDescription:
      "Conteúdo sobre vendas diretas, software, IA aplicada ao negócio e evolução operacional com foco em resultado.",
    indexTitle: "Blog de venda direta e marketing multinível | SVD",
    indexDescription:
      "Artigos sobre venda direta e marketing multinível: plano de comissão, cadastro de consultores, ERP, nota fiscal e IA na operação da rede.",
    articleLabel: "Blog SVD",
    footerBlurb:
      "A Sistema Venda Direta desenvolve soluções para operação comercial, vendas diretas e evolução tecnológica com IA aplicada.",
    // O CTA anterior vendia consultoria de IA ("arquitetura, integração e
    // governança") — nao e o que o SVD vende, e mandava pra ancora #contato do
    // proprio post, um beco sem saida. Agora nomeia o produto que as buscas
    // organicas procuram e leva pra home, que tem a explicacao completa e o
    // formulario. UTM marcada pra medir o fluxo blog -> produto no painel.
    ctaTitle: "Precisa de um sistema de marketing multinível pronto para operar?",
    ctaBody:
      "O Sistema Venda Direta já roda no Brasil, Paraguai e Bolívia: rede binária e unilevel, "
      + "escritório do consultor, loja virtual e financeiro integrados, parametrizados para o seu plano.",
    // Passou a apontar pra /sistema-mmn/ em 23/09/2026. O CTA levava pra home,
    // que fala de tudo; quem acabou de ler sobre comissionamento ou rede quer a
    // pagina do produto, nao a institucional. E a home ja recebe link de sobra
    // do cabecalho e do rodape de cada post.
    // Sem UTM desde 26/11/2026: UTM em link INTERNO reescreve a origem da sessao
    // (GA4 abre sessao nova "blog / post") e o svd-attribution trocava a campanha
    // do lead que veio do anuncio por "cta-artigo". O clique continua medido pelo
    // evento cta_interno (inc/analytics.php).
    ctaPath: "sistema-mmn/",
    ctaLabel: "Conhecer o sistema MMN",
    // Links de apoio no rodape do artigo. Os 39 posts publicados nao tinham
    // NENHUM link pras paginas de produto — so pra home, blog e outros posts.
    // Pagina que ninguem linka o Google trata como periferica, e a /sistema-mmn/
    // ficou um mes sem receber uma unica impressao.
    ctaLinks: [
      { path: "sistema-mmn/", label: "Sistema MMN por dentro" },
      { path: "simulador/", label: "Simular o plano de comissões" },
      { path: "cases/", label: "Operações que já usam" },
    ],
    phone: "11 99456-6726",
    email: "contato@sistemavendadireta.com.br",
    accentLinkClass: "text-white hover:text-white/80",
    headingBarClass: "bg-white",
    bodyClass: "min-h-screen bg-brand text-white antialiased",
    headerClass: "border-b border-white/10 bg-brand/95 backdrop-blur",
    footerClass: "border-t border-white/15 bg-brand-dark/40",
    navLinks: [
      { href: "", label: "Site principal" },
      { href: "inteligencia-artificial/", label: "IA para MMN" },
      { href: "wordpress/", label: "WordPress" },
      { href: "blog/", label: "Blog" }
    ]
  }
};

function esc(value) {
  return String(value || "")
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;");
}

function decodeEntities(value) {
  return String(value || "")
    .replace(/&quot;/g, '"')
    .replace(/&#039;/g, "'")
    .replace(/&amp;/g, "&")
    .replace(/&lt;/g, "<")
    .replace(/&gt;/g, ">");
}

function stripTags(value) {
  return decodeEntities(String(value || "").replace(/<[^>]+>/g, " "))
    .replace(/\s+/g, " ")
    .trim();
}

function formatDateParts(isoDate) {
  const [year, month, day] = isoDate.split("-");
  return { year, month, day };
}

function brDate(isoDate) {
  const [year, month, day] = isoDate.split("-");
  return `${day}/${month}/${year}`;
}

function escapeRegex(value) {
  return value.replace(/[.*+?^${}()|[\]\\]/g, "\\$&");
}

function normalizeSiteRelativePath(value) {
  const cleaned = String(value || "").replace(/\\/g, "/");
  if (!cleaned || cleaned === ".") {
    return "";
  }
  return cleaned.replace(/^\/+/, "");
}

function relativeLink(prefix, sitePath) {
  const normalized = normalizeSiteRelativePath(sitePath);
  if (!normalized) {
    return prefix || "./";
  }
  if (/^(https?:)?\/\//.test(normalized)) {
    return normalized;
  }
  if (normalized.startsWith("#")) {
    return `${prefix}${normalized}`;
  }
  return `${prefix}${normalized}`;
}

function joinUrl(baseUrl, sitePath) {
  const normalized = normalizeSiteRelativePath(sitePath);
  if (!normalized) {
    return `${baseUrl}/`;
  }
  return `${baseUrl}/${normalized}`;
}

function relativeAssetPrefix(context) {
  if (context === "home") {
    return "";
  }
  if (context === "blog-index") {
    return "../";
  }
  return "../../../../";
}

function normalizePostPath(candidate) {
  const match = String(candidate || "").replace(/\\/g, "/").match(/(\d{4}\/\d{2}\/\d{2}\/[^/"'>]+\/)/);
  return match ? match[1] : "";
}

function normalizeImagePath(candidate) {
  const match = String(candidate || "").replace(/\\/g, "/").match(/(imagens\/posts\/[^?"'\s>]+)/);
  return match ? match[1] : "";
}

function slugFromPostPath(postPath) {
  const cleaned = normalizePostPath(postPath).replace(/\/$/, "");
  const parts = cleaned.split("/");
  return parts[parts.length - 1] || "";
}

function dateFromPostPath(postPath) {
  const match = normalizePostPath(postPath).match(/^(\d{4})\/(\d{2})\/(\d{2})\//);
  return match ? `${match[1]}-${match[2]}-${match[3]}` : "";
}

function ensureDir(dirPath) {
  fs.mkdirSync(dirPath, { recursive: true });
}

function extractMarkedSegment(content, markers) {
  const regex = new RegExp(`${escapeRegex(markers.start)}([\\s\\S]*?)${escapeRegex(markers.end)}`);
  const match = content.match(regex);
  return match ? match[1] : "";
}

function replaceMarkedSegment(content, markers, replacement) {
  const regex = new RegExp(`${escapeRegex(markers.start)}[\\s\\S]*?${escapeRegex(markers.end)}`);
  if (!regex.test(content)) {
    throw new Error(`Marcadores não encontrados: ${markers.start}`);
  }
  return content.replace(regex, `${markers.start}\n${replacement}\n${markers.end}`);
}

function extractArticles(markup) {
  return String(markup || "").match(/<article\b[\s\S]*?<\/article>/g) || [];
}

function parseCard(articleHtml) {
  const titleMatch =
    articleHtml.match(/<h[23][^>]*>\s*<a[^>]*>([\s\S]*?)<\/a>\s*<\/h[23]>/i) ||
    articleHtml.match(/<a[^>]*class="[^"]*hover:underline[^"]*"[^>]*>([\s\S]*?)<\/a>/i);
  const excerptMatch = articleHtml.match(/<p(?=[\s>])[^>]*>([\s\S]*?)<\/p>/i);
  const href =
    articleHtml.match(/data-blog-path="([^"]+)"/i)?.[1] ||
    articleHtml.match(/<a[^>]+href="([^"]+)"/i)?.[1] ||
    "";
  const image =
    articleHtml.match(/data-blog-image="([^"]+)"/i)?.[1] ||
    articleHtml.match(/<img[^>]+src="([^"]+)"/i)?.[1] ||
    "";
  const postPath = normalizePostPath(href);
  if (!postPath) {
    return null;
  }

  const title = stripTags(titleMatch?.[1] || "");
  const excerpt = stripTags(excerptMatch?.[1] || "");
  return {
    postPath,
    imagePath: normalizeImagePath(image) || `imagens/posts/${slugFromPostPath(postPath)}.jpg`,
    title,
    excerpt,
    slug: slugFromPostPath(postPath),
    date: dateFromPostPath(postPath)
  };
}

function parseCards(markup) {
  return extractArticles(markup).map(parseCard).filter(Boolean);
}

function sortCards(cards) {
  return [...cards].sort((left, right) => {
    const leftKey = `${left.date}|${left.postPath}`;
    const rightKey = `${right.date}|${right.postPath}`;
    return rightKey.localeCompare(leftKey);
  });
}

function mergeCards(cards, maxItems = Infinity) {
  const bySlug = new Map();
  for (const card of sortCards(cards)) {
    if (!card.slug) {
      continue;
    }
    if (!bySlug.has(card.slug)) {
      bySlug.set(card.slug, card);
    }
  }

  return sortCards([...bySlug.values()]).slice(0, maxItems);
}

function truncate(value, maxLength = 180) {
  const text = String(value || "").trim();
  if (text.length <= maxLength) {
    return text;
  }

  return `${text.slice(0, maxLength - 3).trim()}...`;
}

function buildCardRecord(contract) {
  const { year, month, day } = formatDateParts(contract.date);
  return {
    date: contract.date,
    slug: contract.slug,
    title: contract.content.headline,
    excerpt: truncate(contract.content.summary, 180),
    imagePath: `imagens/posts/${contract.slug}.jpg`,
    postPath: `${year}/${month}/${day}/${contract.slug}/`
  };
}

/**
 * <picture> servindo WebP com o original como fallback.
 *
 * As capas saem do gerador em JPG de ~190 KB e o card exibe 176px de altura;
 * convertidas dao -78%. Isso nao e capricho: o Indice de Qualidade do Google
 * marcava "experiencia da pagina" abaixo da media em quase toda palavra da
 * campanha, e velocidade entra nessa nota — nota baixa custa posicao pelo mesmo
 * lance.
 *
 * ARMADILHA: <source> apontando pra arquivo inexistente NAO cai no <img>. O
 * navegador confia no srcset, tenta baixar e mostra imagem quebrada. Por isso o
 * source so e emitido quando o .webp existe de fato no disco.
 *
 * O og:image continua em JPG de proposito: crawler de rede social costuma nao
 * interpretar WebP.
 */
function imagemComWebp(imageSrc, alt, siteRootAbs, imagePath) {
  const img = `<img src="${imageSrc}" alt="${alt}" class="h-44 w-full object-cover" width="1200" height="630" loading="lazy" />`;
  if (!siteRootAbs || !imagePath) return img;
  const webpRel = imagePath.replace(/\.(jpe?g|png)$/i, ".webp");
  if (webpRel === imagePath) return img;
  if (!fs.existsSync(path.resolve(siteRootAbs, webpRel))) return img;
  const webpSrc = imageSrc.replace(/\.(jpe?g|png)$/i, ".webp");
  return `<picture><source srcset="${webpSrc}" type="image/webp" />${img}</picture>`;
}

/**
 * Capa grande no topo do post. Mesma regra do card, com duas diferencas:
 * loading="eager" (e o LCP da pagina — adiar seria piorar de proposito) e classe
 * variavel, porque cada template do hub estiliza o hero de um jeito.
 */
function heroComWebp(root, site, contract, relativeRoot, alt, extraAttrs) {
  const jpg = `${relativeRoot}imagens/posts/${contract.slug}.jpg`;
  const img = `<img src="${jpg}" alt="${alt}"${extraAttrs} width="1200" height="630" loading="eager" decoding="async" />`;
  // sem root/site no escopo (template que nao recebeu), serve o JPG e segue:
  // capa quebrada por otimizacao seria pior que capa pesada
  if (!root || !site?.siteRoot) return img;
  const webpAbs = path.resolve(root, site.siteRoot, `imagens/posts/${contract.slug}.webp`);
  if (!fs.existsSync(webpAbs)) return img;
  return `<picture><source srcset="${relativeRoot}imagens/posts/${contract.slug}.webp" type="image/webp" />${img}</picture>`;
}

function renderCard(card, context, siteRootAbs) {
  const prefix = relativeAssetPrefix(context);
  const href = `${prefix}${card.postPath}`;
  const imageSrc = `${prefix}${card.imagePath}`;
  const headingTag = context === "post-related" ? "h3" : "h2";

  const abertura = `<article class="overflow-hidden rounded-2xl border border-white/15 bg-white/5" data-blog-path="${esc(
    card.postPath
  )}" data-blog-image="${esc(card.imagePath)}" data-blog-slug="${esc(card.slug)}" data-blog-date="${esc(card.date)}">`;

  // 26/11/2026: com fundo gerado no disco, o card repete o topo do post (titulo
  // uma vez so, sobre o fundo) — ver lib/card-topo.js. Sem fundo, segue o card
  // antigo com a capa.
  const fundoSrc = fundoDoPost(card.slug, prefix, siteRootAbs);
  if (fundoSrc) {
    return [
      abertura,
      topoDoCard({ href, title: card.title, dateIso: card.date, fundoSrc, headingTag }),
      '  <div class="p-4">',
      `    <p class="text-sm leading-relaxed text-white/80">${esc(card.excerpt)}</p>`,
      "  </div>",
      "</article>"
    ].join("\n");
  }

  return [
    abertura,
    `  <a href="${href}">`,
    `    ${imagemComWebp(imageSrc, esc(card.title), siteRootAbs, card.imagePath)}`,
    "  </a>",
    '  <div class="p-4">',
    `    <${headingTag} class="text-base font-semibold leading-snug"><a href="${href}" class="hover:underline">${esc(
      card.title
    )}</a></${headingTag}>`,
    `    <p class="mt-2 text-sm leading-relaxed text-white/80">${esc(card.excerpt)}</p>`,
    "  </div>",
    "</article>"
  ].join("\n");
}

function stylesheetLinks(root, site, prefix) {
  const candidateFiles = [
    "css/site-tailwind.css",
    "css/hub-parity.css",
    "css/styles.css",
    "css/site-optimizations.css"
  ];

  return candidateFiles
    .filter((relativePath) => fs.existsSync(path.resolve(root, site.siteRoot, relativePath)))
    // ?v= pela data do arquivo (03/12/2026): sem isso o Cloudflare segurava o CSS velho
    // depois de mudanca (regra nova de grade nao chegava no blog)
    .map((relativePath) => `  <link rel="stylesheet" href="${prefix}${relativePath}?v=${Math.floor(fs.statSync(path.resolve(root, site.siteRoot, relativePath)).mtimeMs / 1000)}" />`)
    .join("\n");
}

function renderNavLinks(copy, prefix) {
  return copy.navLinks
    .map(
      (item) =>
        `          <a href="${relativeLink(prefix, item.href)}" class="text-sm text-white/85 hover:text-white">${esc(
          item.label
        )}</a>`
    )
    .join("\n");
}

function renderFooterLinks(copy, prefix) {
  return copy.navLinks
    .map(
      (item) =>
        `            <a href="${relativeLink(prefix, item.href)}" class="hover:underline">${esc(item.label)}</a>`
    )
    .join("\n");
}

const SEO_TITLE_PIXEL_BUDGET = 65; // total chars; o contrato permite ate 70 e 60 decepava frase
// Palavras que nao podem terminar um titulo: deixam a frase pendurada.
// "sua"/"seu" faltavam e produziam titulos como "Como um CRM pode potencializar
// sua | Sistema Venda Direta" — quem ve isso na busca acha que o site quebrou.
const STOP_TAIL = new Set([
  "a","o","as","os","de","da","do","das","dos","e","em","na","no","nas","nos",
  "para","por","com","ao","aos","um","uma","uns","umas","sobre","entre","ja","só",
  "sua","seu","suas","seus","que","pode","podem","ser","como","mais","the","of",
  "ou","se","ate","até","sem","seus","minha","meu","nossa","nosso","dele","dela"
]);

function smartTruncate(text, max) {
  const clean = String(text || "").trim();
  if (clean.length <= max) return clean;
  const minMeaningful = Math.max(28, Math.floor(max * 0.6));
  // priorizar corte em pontuacao APENAS se gerar prefixo informativo
  for (const sep of [": ", " — ", " - ", "; "]) {
    const idx = clean.indexOf(sep);
    if (idx >= minMeaningful && idx <= max) return clean.slice(0, idx);
  }
  // corte por palavra
  const words = clean.split(/\s+/);
  let out = "";
  for (const w of words) {
    const next = out ? `${out} ${w}` : w;
    if (next.length > max) break;
    out = next;
  }
  while (out) {
    const lastSpace = out.lastIndexOf(" ");
    if (lastSpace < 0) break;
    const tail = out.slice(lastSpace + 1).toLowerCase();
    if (!STOP_TAIL.has(tail)) break;
    out = out.slice(0, lastSpace);
  }
  return out || clean.slice(0, max);
}

/**
 * Monta o <title>.
 *
 * O bug que isso corrige: o sufixo " | Sistema Venda Direta" consome 23 dos 60
 * caracteres do orcamento, sobrando 37 pro titulo. Nesse espaco toda headline era
 * decepada no meio ("Como um CRM pode potencializar sua"), e — pior — um seoTitle
 * proprio, bem escrito, de ~55 caracteres era DESCARTADO por nao caber nos 37.
 *
 * Agora o titulo vem primeiro e a marca so entra se sobrar espaco. Google
 * costuma anexar o nome do site sozinho quando ele falta, entao perder o sufixo
 * custa pouco; perder metade da frase custa o clique.
 */
function buildSeoTitle(contract, site) {
  const explicit = String(contract?.content?.seoTitle || contract?.seoTitle || "").trim();
  const headline = String(contract?.content?.headline || "").trim();

  const base = explicit && explicit.length <= SEO_TITLE_PIXEL_BUDGET
    ? explicit
    : smartTruncate(explicit || headline, SEO_TITLE_PIXEL_BUDGET);

  const suffix = ` | ${site.name}`;
  return base.length + suffix.length <= SEO_TITLE_PIXEL_BUDGET
    ? `${base}${suffix}`
    : base;
}

function buildMetaDescription(contract) {
  const answer = typeof contract?.content?.answerBox?.answer === "string" ? contract.content.answerBox.answer.trim() : "";
  const desc = String(contract.description || "").trim();
  // meta description longa e cortada pelo Google e polui og/twitter — teto ~160.
  // A resposta do answerBox passa de 160 quase sempre e o corte terminava no meio
  // da frase ("...webhooks que avisam quando", 26/11/2026): se ela nao cabe e a
  // description do contrato cabe, vale a description, que ja e frase inteira.
  //
  // 02/12/2026: a description do contrato do run.js e PLACEHOLDER ("Atualizacao
  // semanal de php para Sistema Venda Direta, com foco em <tema>") e foi assim
  // pro Google no post de 02/12. O summary do post vem antes dela; o placeholder
  // nunca e usado.
  const summary = typeof contract?.content?.summary === "string" ? contract.content.summary.trim() : "";
  const descReal = /^Atualiza(?:ção|cao) semanal de /i.test(desc) ? "" : desc;
  if (answer.length >= 80 && answer.length <= 160) return answer;
  if (summary.length >= 70 && summary.length <= 160) return summary;
  if (descReal.length >= 70 && descReal.length <= 160) return descReal;
  return smartTruncate(answer || summary || descReal, 160);
}

function buildJsonLd(site, contract, canonicalUrl, imageUrl) {
  return JSON.stringify(
    {
      "@context": "https://schema.org",
      "@type": "BlogPosting",
      headline: `${contract.content.headline} | ${site.name}`,
      description: buildMetaDescription(contract),
      datePublished: `${contract.date}T09:00:00-03:00`,
      dateModified: `${contract.date}T09:00:00-03:00`,
      mainEntityOfPage: { "@type": "WebPage", "@id": canonicalUrl },
      image: [imageUrl],
      author: { "@type": "Organization", name: site.name, url: `${site.baseUrl}/` },
      publisher: { "@type": "Organization", name: site.name }
    },
    null,
    2
  );
}

function buildFaqJsonLd(contract) {
  const faq = contract?.content?.faq;
  if (!Array.isArray(faq) || faq.length === 0) return "";
  return JSON.stringify(
    {
      "@context": "https://schema.org",
      "@type": "FAQPage",
      mainEntity: faq.map((item) => ({
        "@type": "Question",
        name: item.q,
        acceptedAnswer: { "@type": "Answer", text: item.a }
      }))
    },
    null,
    2
  );
}

const SITE_ACCENT = {
  coderush: "blue-400",
  codafacil: "sky-300",
  fluxointeligenteia: "emerald-400",
  sistemavendadireta: "white"
};

function accentFor(siteId) {
  return SITE_ACCENT[siteId] || "white";
}

function renderProseSection(section) {
  return [
    '      <section class="mt-8">',
    `        <h2 class="text-xl font-semibold text-white sm:text-2xl">${esc(section.title)}</h2>`,
    `        <p class="mt-3 text-sm leading-7 text-white/85 sm:text-base">${esc(section.body)}</p>`,
    "      </section>"
  ].join("\n");
}

function renderListSection(section, accent) {
  const items = (section.items || []).map((item) => `
        <li class="flex gap-3">
          <span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-${accent}" aria-hidden="true"></span>
          <span>${esc(item)}</span>
        </li>`).join("");
  return [
    '      <section class="mt-8">',
    `        <h2 class="text-xl font-semibold text-white sm:text-2xl">${esc(section.title)}</h2>`,
    `        <ul class="mt-4 space-y-2 text-sm leading-7 text-white/85 sm:text-base">${items}
        </ul>`,
    "      </section>"
  ].join("\n");
}

function renderCalloutSection(section, accent, relativeRoot) {
  const href = relativeLink(relativeRoot, section.ctaHref || "#contato");
  const linkPart = section.ctaLabel
    ? ` <a href="${href}" class="font-semibold text-${accent} underline decoration-${accent}/40 underline-offset-4 hover:text-white">${esc(section.ctaLabel)} →</a>`
    : "";
  return [
    `      <aside class="my-8 rounded-2xl border-l-4 border-${accent} bg-${accent}/10 p-5 sm:p-6">`,
    `        <p class="text-sm leading-7 text-white/90 sm:text-base">${esc(section.body)}${linkPart}</p>`,
    "      </aside>"
  ].join("\n");
}

function renderCtaInlineSection(section, accent, relativeRoot) {
  const href = relativeLink(relativeRoot, section.ctaHref || "#contato");
  const label = section.ctaLabel ? esc(section.ctaLabel) : "Fale com o time";
  return [
    `      <p class="my-6 text-sm leading-7 text-white/85 sm:text-base">`,
    `        ${esc(section.body)} <a href="${href}" class="font-semibold text-${accent} underline decoration-${accent}/40 underline-offset-4 hover:text-white">${label} →</a>`,
    `      </p>`
  ].join("\n");
}

function renderSection(section, accent, relativeRoot) {
  if (!section) return "";
  const type = section.type || "prose";
  switch (type) {
    case "list":       return renderListSection(section, accent);
    case "callout":    return renderCalloutSection(section, accent, relativeRoot);
    case "cta-inline": return renderCtaInlineSection(section, accent, relativeRoot);
    case "prose":
    default:           return renderProseSection(section);
  }
}

function renderSections(contract, accent, relativeRoot) {
  return (contract.content.sections || [])
    .map((section) => renderSection(section, accent, relativeRoot))
    .filter(Boolean)
    .join("\n");
}

function renderAnswerBox(answerBox, accent) {
  if (!answerBox || !answerBox.answer) return "";
  return [
    `      <aside class="mt-6 rounded-2xl border-l-4 border-${accent} bg-white/[0.04] p-5 sm:p-6">`,
    answerBox.question
      ? `        <h3 class="text-sm font-semibold uppercase tracking-[0.18em] text-${accent}">${esc(answerBox.question)}</h3>`
      : "",
    `        <p class="mt-2 text-base leading-7 text-white/90 sm:text-lg">${esc(answerBox.answer)}</p>`,
    "      </aside>"
  ].filter(Boolean).join("\n");
}

function renderTldr(tldr) {
  if (!Array.isArray(tldr) || tldr.length === 0) return "";
  const items = tldr.map((item) => `
        <li class="rounded-xl border border-white/10 bg-white/5 p-4 text-sm leading-6 text-white/90">${esc(item)}</li>`).join("");
  return [
    `      <section class="mt-6">`,
    `        <p class="text-[11px] font-semibold uppercase tracking-[0.22em] text-white/55">Em resumo</p>`,
    `        <ul class="mt-3 grid gap-3 sm:grid-cols-3">${items}
        </ul>`,
    "      </section>"
  ].join("\n");
}

function renderFaq(faq) {
  if (!Array.isArray(faq) || faq.length === 0) return "";
  const items = faq.map((item) => `
        <details class="mt-3 rounded-xl border border-white/10 bg-white/5 p-4">
          <summary class="cursor-pointer text-base font-semibold text-white">${esc(item.q)}</summary>
          <p class="mt-2 text-sm leading-6 text-white/85">${esc(item.a)}</p>
        </details>`).join("");
  return [
    `      <section class="mt-10">`,
    `        <h2 class="text-xl font-semibold text-white sm:text-2xl">Perguntas frequentes</h2>${items}`,
    "      </section>"
  ].join("\n");
}

function renderRelatedSection() {
  return [
    "    <!-- BLOG-LEIA-TAMBEM START -->",
    "    <!-- BLOG-LEIA-TAMBEM END -->",
    "    <!-- BLOG-CROSS-SITE START -->",
    "    <!-- BLOG-CROSS-SITE END -->"
  ].join("\n");
}

function renderBfrSections(contract, relativeRoot, copy) {
  const content = contract.content || {};
  const parts = [];
  const ab = content.answerBox || {};
  if (ab.question) {
    parts.push(`      <div class="bfr-callout"><h2>${esc(ab.question)}</h2><p>${esc(ab.answer || "")}</p></div>`);
  }
  const tldr = Array.isArray(content.tldr) ? content.tldr : [];
  if (tldr.length) {
    parts.push(`      <h2>Em resumo</h2>\n      <ul>${tldr.map((t) => `<li>${esc(t)}</li>`).join("")}</ul>`);
  }
  for (const s of content.sections || []) {
    const title = s.title ? `      <h2>${esc(s.title)}</h2>\n` : "";
    if (s.type === "prose") {
      parts.push(`${title}      <p>${esc(s.body || "")}</p>`);
    } else if (s.type === "list") {
      parts.push(`${title}      <ul>${(s.items || []).map((i) => `<li>${esc(i)}</li>`).join("")}</ul>`);
    } else if (s.type === "callout") {
      parts.push(`      <div class="bfr-callout"><h2>${esc(s.title || "Atenção")}</h2><p>${esc(s.body || "")}</p></div>`);
    } else if (s.type === "cta-inline") {
      const href = s.ctaHref && s.ctaHref.startsWith("/") ? `${relativeRoot}${s.ctaHref.slice(1)}` : (s.ctaHref || `${relativeRoot}${copy.ctaPath.replace(/^#/, "#")}`);
      parts.push(`      <div class="bfr-cta"><h2>${esc(s.title || copy.ctaTitle)}</h2><p>${esc(s.body || copy.ctaBody)}</p><a href="${esc(href)}">${esc(s.ctaLabel || copy.ctaLabel)}</a></div>`);
    }
  }
  const faq = Array.isArray(content.faq) ? content.faq : [];
  if (faq.length) {
    parts.push(
      `      <h2>Perguntas frequentes</h2>\n`
        + faq.map((f) => `      <h3>${esc(f.q)}</h3>\n      <p>${esc(f.a)}</p>`).join("\n")
    );
  }
  return parts.join("\n\n");
}

function renderBfrPostTemplate({ root, relativeRoot, contract, copy, site, seoTitle, metaDescription, canonicalUrl, imageUrl, faqJsonLd }) {
  const content = contract.content || {};
  const dateBr = brDate(contract.date);
  const hay = `${contract.theme || ""} ${contract.angle || ""}`.toLowerCase();
  const category = contract.bfrCategory
    || (/governan|auditoria|permiss|roi|seguran|observabilidade|log/.test(hay) ? "Governança e ROI"
      : /automa|integra|n8n|canal|canais|atendimento/.test(hay) ? "Automação e integrações"
      : "Engenharia de agentes");
  const bfrKeywords = [...new Set([
    ...(contract.theme ? [contract.theme] : []),
    ...(contract.angle ? [contract.angle] : []),
    "agentes de IA", "IA na operação", category.toLowerCase(), "BFR Intelligence"
  ])].join(", ");
  return `<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>${esc(seoTitle)}</title>
  <meta name="description" content="${esc(metaDescription)}" />
  <meta name="keywords" content="${esc(bfrKeywords)}" />
  <meta name="author" content="BFR Intelligence" />
  <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1" />
  <link rel="canonical" href="${canonicalUrl}" />
  <link rel="icon" type="image/png" href="${relativeRoot}assets/logo-bfr.png" />
  <meta property="og:type" content="article" />
  <meta property="og:title" content="${esc(seoTitle)}" />
  <meta property="og:description" content="${esc(metaDescription)}" />
  <meta property="og:url" content="${canonicalUrl}" />
  <meta property="og:image" content="${imageUrl}" />
  <meta property="og:site_name" content="BFR Intelligence" />
  <meta name="twitter:card" content="summary_large_image" />
  <meta name="twitter:image" content="${imageUrl}" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="${relativeRoot}conteudos/blog.css?v=20260806-1" />
  <script type="application/ld+json">
${buildJsonLd(site, contract, canonicalUrl, imageUrl)}
  </script>${faqJsonLd ? `
  <script type="application/ld+json">
${faqJsonLd}
  </script>` : ""}
  <!-- Google tag (gtag.js) -->
  <script async src="https://www.googletagmanager.com/gtag/js?id=G-BF0KGVD1LN"></script>
  <script>
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    gtag('js', new Date());
    gtag('config', 'G-BF0KGVD1LN');
  </script>
</head>
<body class="bfr-blog">
  <nav class="bfr-nav">
    <div class="bfr-nav-inner">
      <a class="bfr-logo" href="${relativeRoot}"><span class="bfr-logo-mark">B</span><b>BFR Intelligence</b></a>
      <div class="bfr-nav-links">
        <a href="${relativeRoot}">Início</a>
        <a href="${relativeRoot}conteudos/">Conteúdos</a>
        <a class="bfr-nav-cta" href="${relativeRoot}#contato">Criar meu agente</a>
      </div>
    </div>
  </nav>

  <main class="bfr-main">
    <p class="bfr-crumb"><a href="${relativeRoot}conteudos/">Conteúdos</a> / ${esc(category)}</p>
    <article class="bfr-article">
      <span class="bfr-chip">${esc(category)}</span>
      <h1>${esc(content.headline || contract.title)}</h1>
      <p class="bfr-meta">BFR Intelligence · ${esc(dateBr)}</p>
      <p class="bfr-excerpt">${esc(content.summary || contract.description || "")}</p>
      <figure class="bfr-cover">
        ${heroComWebp(root, site, contract, relativeRoot, esc(contract.coverAlt || content.headline || contract.title), "")}
      </figure>
      <div class="bfr-content">
${renderBfrSections(contract, relativeRoot, copy)}
      </div>
    </article>

    <div class="bfr-cta" id="cta">
      <h2>${esc(copy.ctaTitle)}</h2>
      <p>${esc(copy.ctaBody)}</p>
      <a href="${relativeRoot}#contato">${esc(copy.ctaLabel)}</a>
    </div>

    <section class="bfr-related">
      <div class="bfr-cards">
${renderRelatedSection()}
      </div>
    </section>
  </main>

  <footer class="bfr-footer">
    <div class="bfr-footer-inner">
      <span>© BFR Intelligence — Todos os direitos reservados.</span>
      <span><a href="${relativeRoot}termos.html">Termos</a> · <a href="${relativeRoot}privacidade.html">Privacidade</a> · <a href="${relativeRoot}lgpd.html">LGPD</a></span>
    </div>
  </footer>
</body>
</html>
`;
}

function renderFluxoPostTemplate({
  root,
  relativeRoot,
  contract,
  copy,
  site,
  seoTitle,
  metaDescription,
  canonicalUrl,
  imageUrl,
  faqJsonLd,
  styles,
  fluxoFontPreload,
  headerMarkup,
  footerMarkup
}) {
  const accent = accentFor(site.id);
  return `<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>${esc(seoTitle)}</title>
  <meta name="description" content="${esc(metaDescription)}" />
  <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1" />
  <link rel="canonical" href="${canonicalUrl}" />
  <link rel="icon" type="image/svg+xml" href="${relativeRoot}favicon.svg" />
  <link rel="alternate icon" href="${relativeRoot}favicon.ico" />
  <link rel="apple-touch-icon" sizes="180x180" href="${relativeRoot}apple-touch-icon.png" />
  <meta property="og:type" content="article" />
  <meta property="og:title" content="${esc(seoTitle)}" />
  <meta property="og:description" content="${esc(metaDescription)}" />
  <meta property="og:url" content="${canonicalUrl}" />
  <meta property="og:image" content="${imageUrl}" />
  <meta property="og:site_name" content="${esc(site.name)}" />
  <meta name="twitter:card" content="summary_large_image" />
  <meta name="twitter:title" content="${esc(seoTitle)}" />
  <meta name="twitter:description" content="${esc(metaDescription)}" />
  <meta name="twitter:image" content="${imageUrl}" />${fluxoFontPreload}
${styles}
  <script type="application/ld+json">
${buildJsonLd(site, contract, canonicalUrl, imageUrl)}
  </script>${faqJsonLd ? `
  <script type="application/ld+json">
${faqJsonLd}
  </script>` : ""}
</head>
<body class="${copy.bodyClass}" data-site="post">
  ${headerMarkup}

  <nav class="post-subnav rv" aria-label="Atalhos do artigo">
    <div class="container post-subnav-inner">
      <a href="${relativeRoot}blog/" class="pn-btn pn-portal"><span aria-hidden="true">←</span> Portal</a>
      <a href="${relativeRoot}" class="pn-btn pn-mini">Início site</a>
      <a href="#post-content" class="pn-btn pn-mini">Conteúdo</a>
      <a href="${relativeRoot}#form-section" class="pn-btn pn-top">Criar agente <span aria-hidden="true">↗</span></a>
    </div>
  </nav>

  <section class="post-hero">
    <div class="container">
      <nav class="post-breadcrumb rv" aria-label="Localização neste site">
        <a class="bc-link" href="${relativeRoot}">FluxoInteligente IA</a>
        <span class="bc-sep" aria-hidden="true">/</span>
        <a class="bc-link" href="${relativeRoot}blog/">Blog</a>
        <span class="bc-sep" aria-hidden="true">/</span>
        <span class="bc-current">${esc(contract.content.eyebrow || copy.articleLabel)}</span>
      </nav>
      <h1 class="rv rv-d1">${esc(contract.content.headline)}</h1>
      <p class="sub rv rv-d2">${esc(contract.content.summary)}</p>
      <div class="meta rv rv-d3">
        <span class="tag">${esc(contract.content.eyebrow || copy.articleLabel)}</span>
        <span>${brDate(contract.date)}</span>
        <span>Guia prático</span>
      </div>
    </div>
  </section>
  <div class="sec-divider"></div>

  <main class="container post-wrap" id="main">
    <article class="rv rv-scale post-article">
      <div class="cover cover-interactive">
        ${heroComWebp(root, site, contract, relativeRoot, esc(contract.coverAlt || contract.content.headline), "")}
      </div>
      <div class="article-read-track" aria-hidden="true">
        <div class="article-read-fill"></div>
      </div>
      <div class="content" id="post-content">
${renderAnswerBox(contract.content.answerBox, accent)}
${renderTldr(contract.content.tldr)}
${renderSections(contract, accent, relativeRoot)}
${renderFaq(contract.content.faq)}
      </div>
    </article>

    <aside class="side" aria-label="Apoio do artigo">
      <div class="panel rv rv-d1">
        <h4>Neste artigo</h4>
        <div class="toc">
          ${(contract.content.sections || []).slice(0, 6).map((section) => section?.title ? `<a href="#post-content">${esc(section.title)}</a>` : "").filter(Boolean).join("\n          ")}
        </div>
      </div>
      <div class="panel rv rv-d2">
        <h4>Próximo passo</h4>
        <p>Mapeie processos, permissões e integrações antes de colocar um agente em produção.</p>
        <a href="${relativeRoot}#form-section" class="panel-link">Conversar com especialista</a>
      </div>
    </aside>
  </main>

  <section class="container post-cta rv">
    <h2>${esc(copy.ctaTitle)}</h2>
    <p>${esc(copy.ctaBody)}</p>
    <a href="${relativeLink(relativeRoot, copy.ctaPath)}">${esc(copy.ctaLabel)}</a>
  </section>

  <div class="container post-related-wrap">
${renderRelatedSection()}
  </div>

  ${footerMarkup}
</body>
</html>
`;
}

function buildPostTemplate(root, site, contract, relatedCards) {
  const copy = SITE_COPY[site.id];
  const relativeRoot = "../../../../";
  const canonicalPath = buildCardRecord(contract).postPath;
  const canonicalUrl = `${site.baseUrl}/${canonicalPath}`;
  const imageUrl = `${site.baseUrl}/imagens/posts/${contract.slug}.jpg`;
  const isFluxo = site.id === "fluxointeligenteia";
  const isBfr = site.id === "bfrintelligence";

  const emailMarkup = copy.email
    ? `        <p class="mt-3 text-sm text-white/80">Email: <a href="mailto:${esc(copy.email)}" class="font-semibold hover:underline">${esc(
        copy.email
      )}</a></p>`
    : "";

  const styles = isFluxo
    ? `  <link rel="stylesheet" href="${relativeRoot}assets/css/blog.css" />\n  <link rel="stylesheet" href="${relativeRoot}assets/css/site-shell.css" />\n${stylesheetLinks(root, site, relativeRoot)}`
    : stylesheetLinks(root, site, relativeRoot);
  const fluxoFontPreload = isFluxo
    ? `\n  <link rel="preconnect" href="https://fonts.googleapis.com">\n  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>\n  <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">`
    : "";
  const bodyAttrs = isFluxo ? ' data-site="post"' : "";
  const headerMarkup = isFluxo
    ? `<div id="cursor-dot" aria-hidden="true"></div>
  <div id="cursor-ring" aria-hidden="true"></div>
  <div id="scroll-progress"></div>
  <div id="flux-slot-header" aria-hidden="true"></div>`
    : `<header class="${copy.headerClass}">
    <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-4 sm:px-6">
      <a href="${relativeRoot}" class="text-lg font-semibold tracking-tight text-white">${esc(site.name)}</a>
      <nav class="hidden items-center gap-5 md:flex">
${renderNavLinks(copy, relativeRoot)}
      </nav>
    </div>
  </header>`;
  const footerMarkup = isFluxo
    ? `<div id="flux-slot-footer" aria-hidden="true"></div>
  <script defer src="${relativeRoot}assets/js/site-layout.js"></script>
  <script defer src="${relativeRoot}assets/js/site-shell.js"></script>`
    : `<footer class="${copy.footerClass}">
    <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6">
      <div class="grid gap-8 md:grid-cols-3">
        <div>
          <h2 class="text-xl font-semibold text-white">${esc(site.name)}</h2>
          <p class="mt-3 max-w-sm text-sm leading-7 text-white/80">${esc(copy.footerBlurb)}</p>
          <p class="mt-3 text-sm text-white/80">Telefone: <a href="tel:+5511994566726" class="font-semibold hover:underline">${esc(
            copy.phone
          )}</a></p>
${emailMarkup}
        </div>
        <div>
          <h3 class="text-lg font-semibold text-white">Navegacao</h3>
          <nav class="mt-4 grid gap-2 text-sm text-white/85" aria-label="Mapa do site">
${renderFooterLinks(copy, relativeRoot)}
          </nav>
        </div>
        <div>
          <h3 class="text-lg font-semibold text-white">Próximo passo</h3>
          <p class="mt-3 text-sm leading-7 text-white/80">Resposta humana, sem fila generica. Fale com o time comercial do site.</p>
          <a href="${relativeLink(relativeRoot, copy.ctaPath)}" class="mt-4 inline-flex rounded-full border border-white/40 px-5 py-2.5 text-sm font-semibold uppercase tracking-[0.2em] text-white hover:bg-white/10">
            ${esc(copy.ctaLabel)}
          </a>
        </div>
      </div>
      <div class="mt-8 border-t border-white/10 pt-4 text-xs text-white/45">© ${esc(site.name)} - Todos os direitos reservados.${site.id === "sistemavendadireta" ? ' · CNPJ 23.775.966/0001-04 · Sede: Barueri/SP · Atendimento: Rua Oscar Gomes Cardim, 161, Vila Cordeiro, São Paulo/SP · <a href="/privacidade/" style="color:inherit;text-decoration:underline">Política de Privacidade</a>' : ""}</div>
    </div>
  </footer>`;

  const seoTitle = buildSeoTitle(contract, site);
  const metaDescription = buildMetaDescription(contract);
  const faqJsonLd = buildFaqJsonLd(contract);
  if (isBfr) {
    return renderBfrPostTemplate({ root, relativeRoot, contract, copy, site, seoTitle, metaDescription, canonicalUrl, imageUrl, faqJsonLd });
  }
  // SVD (07/12/2026): o post carrega o inc/analytics.php, como as paginas do site.
  // O bloco inline abaixo nao tinha a tag do Google Ads (a conversao do WhatsApp nao
  // disparava nos posts), nem o Tag Manager, e os posts anteriores a 03/12 nem
  // respeitavam o "desligar a medicao" da /privacidade/.
  const gaSnippet = site.id === "sistemavendadireta"
    ? `
  <?php require __DIR__ . '/${relativeRoot.replace(/\/$/, "")}/inc/analytics.php'; ?>`
    : site.ga4Id
    ? `
  <!-- Google tag (gtag.js) -->
  <script async src="https://www.googletagmanager.com/gtag/js?id=${site.ga4Id}"></script>
  <script>
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    gtag('js', new Date());
    // trafego interno (03/12/2026): aparelho da equipe (abriu o painel de leads ou
    // entrou com ?interno=1; ?interno=0 desfaz) e navegador automatizado ficam fora
    // da medicao de interesse — o coletor (ga-stats.py) exclui interno=1|robo
    // LGPD (03/12/2026): "desligar a medicao" na /privacidade/ — sem GA4 neste navegador
    try { if (localStorage.getItem("svd-sem-medicao") === "1") window["ga-disable-${site.ga4Id}"] = true; } catch (e) {}
    var svdInterno = "";
    try {
      if (/[?&]interno=1(&|$)/.test(location.search)) localStorage.setItem("svd-interno", "1");
      if (/[?&]interno=0(&|$)/.test(location.search)) localStorage.removeItem("svd-interno");
      svdInterno = localStorage.getItem("svd-interno") === "1" ? "1" : "";
    } catch (e) {}
    if (!svdInterno && navigator.webdriver) svdInterno = "robo";
    if (svdInterno) gtag("set", { interno: svdInterno, traffic_type: "internal" });
    gtag('config', '${site.ga4Id}');
    // cta_interno: clique pra pagina de produto. Os links internos nao levam UTM
    // (26/11/2026) — UTM interno reescrevia a origem do lead que veio do anuncio.
    document.addEventListener("click", function (ev) {
      var a = ev.target.closest && ev.target.closest("a[href]");
      if (!a || a.host !== location.host) return;
      var d = (a.pathname.match(/^\\/(sistema-mmn|sistema-venda-direta|simulador|cases|blog)\\//) || [])[1];
      if (d && a.pathname !== location.pathname) gtag("event", "cta_interno", { page: location.pathname, destino: d });
    });
  </script>
  <script src="/js/jornada.js" defer></script>`
    : "";
  if (isFluxo) {
    return renderFluxoPostTemplate({
      root,
      relativeRoot,
      contract,
      copy,
      site,
      seoTitle,
      metaDescription,
      canonicalUrl,
      imageUrl,
      faqJsonLd,
      styles,
      fluxoFontPreload,
      headerMarkup,
      footerMarkup
    });
  }
  return `<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>${esc(seoTitle)}</title>
  <meta name="description" content="${esc(metaDescription)}" />
  <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1" />
  <link rel="canonical" href="${canonicalUrl}" />
  <link rel="icon" type="image/svg+xml" href="${relativeRoot}favicon.svg" />
  <link rel="alternate icon" href="${relativeRoot}favicon.ico" />
  <link rel="apple-touch-icon" sizes="180x180" href="${relativeRoot}apple-touch-icon.png" />
  <meta property="og:type" content="article" />
  <meta property="og:title" content="${esc(seoTitle)}" />
  <meta property="og:description" content="${esc(metaDescription)}" />
  <meta property="og:url" content="${canonicalUrl}" />
  <meta property="og:image" content="${imageUrl}" />
  <meta property="og:site_name" content="${esc(site.name)}" />
  <meta name="twitter:card" content="summary_large_image" />
  <meta name="twitter:title" content="${esc(seoTitle)}" />
  <meta name="twitter:description" content="${esc(metaDescription)}" />
  <meta name="twitter:image" content="${imageUrl}" />${fluxoFontPreload}
${styles}
  <script type="application/ld+json">
${buildJsonLd(site, contract, canonicalUrl, imageUrl)}
  </script>${faqJsonLd ? `
  <script type="application/ld+json">
${faqJsonLd}
  </script>` : ""}${gaSnippet}
</head>
<body class="${copy.bodyClass}"${bodyAttrs}>
  ${headerMarkup}

  <main class="mx-auto max-w-4xl px-4 py-8 sm:px-6 sm:py-10">
    <a href="${relativeRoot}" class="inline-flex rounded-full border border-white/40 px-4 py-2 text-xs font-semibold uppercase tracking-[0.2em] text-white/85 hover:bg-white/10">
      Voltar para o site principal
    </a>

    <article class="mt-5 overflow-hidden rounded-3xl border border-white/15 bg-white/5">
      <header class="relative overflow-hidden" style="background:#040c1e url('${relativeRoot}imagens/posts/fundos/${contract.slug}.webp') center/cover no-repeat">
        <div class="pointer-events-none absolute inset-0" style="background:linear-gradient(90deg,rgba(4,12,30,.55) 0%,rgba(4,12,30,.25) 65%,rgba(4,12,30,0) 100%)" aria-hidden="true"></div>
        <div class="relative p-5 sm:p-8 lg:p-10" style="min-height:260px;display:flex;flex-direction:column;justify-content:flex-end">
          <span class="block h-1 w-12 rounded-full ${copy.headingBarClass}" aria-hidden="true"></span>
          <p class="mt-3 text-[11px] font-semibold uppercase tracking-[0.22em] text-white/85 sm:text-xs">${esc(contract.content.eyebrow || copy.articleLabel)} • ${brDate(
            contract.date
          )}</p>
          <h1 class="mt-2 text-2xl font-semibold leading-tight text-white sm:text-3xl lg:text-4xl">${esc(
            contract.content.headline
          )}</h1>
          <p class="mt-3 max-w-3xl text-sm leading-6 text-white/90 sm:text-base sm:leading-7">${esc(contract.content.summary)}</p>
        </div>
      </header>
      <div class="p-5 sm:p-8">
${renderAnswerBox(contract.content.answerBox, accentFor(site.id))}
${renderTldr(contract.content.tldr)}
${renderSections(contract, accentFor(site.id), relativeRoot)}
${renderFaq(contract.content.faq)}
      </div>
    </article>

${site.id === "sistemavendadireta" ? `
${site.id === "sistemavendadireta" ? `    <?php /* 04/12/2026 (SEO, core update de novembro): quem escreve — experiencia real
             visivel no post, nao so "Organization" no JSON-LD */ ?>
    <aside class="mt-6 rounded-2xl border border-white/15 bg-white/5 p-5" aria-label="Quem escreve">
      <p class="text-xs font-semibold uppercase tracking-[0.18em] text-amber-200">Quem escreve</p>
      <p class="mt-2 text-sm leading-relaxed text-white/85">Equipe do <strong>Sistema Venda Direta</strong>, que desenvolve e mantém sistemas de venda direta e marketing multinível há 10 anos, com operações rodando no Brasil, no Paraguai e na Bolívia. <a href="/cases/" class="underline">Veja as operações</a>.</p>
    </aside>

` : ""}    <?php /* Faixa da promocao vigente. Some sozinha quando PROMO_DEADLINE passa,
             virando convite neutro — nenhum post fica anunciando oferta vencida.
             Voltou ao template em 30/09/2026: os 7 posts mais recentes tinham
             saido SEM ela, e sao justamente os mais lidos. */ ?>
    <?php require_once __DIR__ . '/${relativeRoot.replace(/\/$/, "")}/inc/promo.php'; echo promoStrip('${contract.slug}'); ?>
` : ""}
    <section class="mt-8 rounded-2xl border border-white/15 bg-white/5 p-5">
      <h2 class="text-xl font-semibold text-white">${esc(copy.ctaTitle)}</h2>
      <p class="mt-3 text-sm leading-7 text-white/85 sm:text-base">${esc(copy.ctaBody)}</p>
      <a href="${relativeLink(relativeRoot, copy.ctaPath)}" class="mt-4 inline-flex rounded-full border border-white/40 px-5 py-2.5 text-sm font-semibold uppercase tracking-[0.2em] text-white hover:bg-white/10">
        ${esc(copy.ctaLabel)}
      </a>
${(copy.ctaLinks || []).length ? `      <p class="mt-4 text-sm text-white/70">
        Veja também:
        ${copy.ctaLinks.map((l) => `<a href="${relativeRoot}${esc(l.path)}" class="underline decoration-white/40 underline-offset-4 hover:text-white">${esc(l.label)}</a>`).join(" · ")}
      </p>` : ""}
    </section>

    <section class="mt-6 flex items-center justify-center">
      <a href="${relativeRoot}blog/" class="inline-flex rounded-full border border-white/40 px-5 py-2.5 text-sm font-semibold uppercase tracking-[0.2em] text-white hover:bg-white/10">
        Veja mais no blog
      </a>
    </section>

${renderRelatedSection()}
  </main>

  ${footerMarkup}
</body>
</html>
`;
}

function buildBlogIndexTemplate(root, site) {
  const copy = SITE_COPY[site.id];
  const styles = stylesheetLinks(root, site, "../");
  return `<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>${esc(copy.indexTitle)}</title>
  <meta name="description" content="${esc(copy.indexDescription)}" />
  <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1" />
  <link rel="canonical" href="${site.baseUrl}/blog/" />
  <meta property="og:type" content="website" />
  <meta property="og:title" content="${esc(copy.indexTitle)}" />
  <meta property="og:description" content="${esc(copy.indexDescription)}" />
  <meta property="og:url" content="${site.baseUrl}/blog/" />
${styles}
</head>
<body class="${copy.bodyClass}">
  <header class="${copy.headerClass}">
    <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-4 sm:px-6">
      <a href="../" class="text-lg font-semibold tracking-tight text-white">${esc(site.name)}</a>
      <nav class="hidden items-center gap-5 md:flex">
${renderNavLinks(copy, "../")}
      </nav>
    </div>
  </header>

  <main class="mx-auto max-w-6xl px-4 py-8 sm:px-6 sm:py-10">
    <a href="../" class="inline-flex rounded-full border border-white/40 px-4 py-2 text-xs font-semibold uppercase tracking-[0.2em] text-white/85 hover:bg-white/10">
      Voltar para o site principal
    </a>

    <section class="py-6">
      <h1 class="text-3xl font-semibold text-white sm:text-4xl">${esc(copy.blogName)}</h1>
      <div class="mt-2 h-1 w-[72px] rounded-full ${copy.headingBarClass}"></div>
      <p class="mt-4 max-w-3xl text-sm leading-7 text-white/85">${esc(copy.homeSectionDescription)}</p>

      <div class="mt-6 grid gap-4 md:grid-cols-2 lg:grid-cols-3 destaca-md2 destaca-lg3">
${INDEX_MARKERS.start}
${INDEX_MARKERS.end}
      </div>
    </section>
  </main>

  <footer class="${copy.footerClass}">
    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6">
      <div class="flex flex-col gap-3 text-sm text-white/75 md:flex-row md:items-center md:justify-between">
        <p>${esc(copy.footerBlurb)}</p>
        <a href="../" class="font-semibold text-white hover:text-white/80">Voltar ao site</a>
      </div>
    </div>
  </footer>
</body>
</html>
`;
}

function ensureBlogIndexFile(root, site) {
  const filePath = path.resolve(root, site.siteRoot, site.blogIndexPath);
  if (fs.existsSync(filePath)) {
    return filePath;
  }

  ensureDir(path.dirname(filePath));
  fs.writeFileSync(filePath, buildBlogIndexTemplate(root, site), "utf8");
  return filePath;
}

function readCardsFromFile(filePath, markers) {
  if (!fs.existsSync(filePath)) {
    return [];
  }

  const content = fs.readFileSync(filePath, "utf8");
  const markup = extractMarkedSegment(content, markers);
  return parseCards(markup);
}

function updateCardsInFile(filePath, markers, cards, context, maxItems, siteRootAbs) {
  const content = fs.readFileSync(filePath, "utf8");
  const existingCards = readCardsFromFile(filePath, markers);
  const nextCards = mergeCards([...cards, ...existingCards], maxItems);
  const replacement = nextCards.map((card) => renderCard(card, context, siteRootAbs)).join("\n");
  const updatedContent = replaceMarkedSegment(content, markers, replacement);
  const updated = updatedContent !== content;

  if (updated) {
    fs.writeFileSync(filePath, updatedContent, "utf8");
  }

  return { updated, cards: nextCards };
}

/**
 * A capa NAO passa por IA — nem como opcao (02/12/2026).
 *
 * Desligada em 05/10/2026: custava dinheiro e o saldo do OpenRouter acabou no
 * meio do mes, parando a publicacao; falhando, derrubava o post no destino de
 * API; e vazava texto alucinado na arte em 3 de 3 posts do run de 22/09. Em
 * 02/12 o usuario tirou o OpenRouter de vez ("nao precisamos mais de banner") e o
 * agente de capa (lib/cover-agent.js, scripts/preview-cover.js e regen-covers.js)
 * saiu do repo — git log traz de volta se um dia quiser comparar CTR.
 *
 * Quem faz a pessoa clicar num resultado de busca ou num card e o titulo. A capa
 * tipografica entrega o titulo duas vezes (texto do card e imagem), custa zero, e
 * o .jpg dela segue sendo o og:image (rede social nao le o fundo do topo).
 *
 * Ainda em 02/12 o usuario pediu que o proprio Claude Code fizesse a imagem
 * ("pq vc mesmo nao gera a imagem?"): `fundo` e o PNG da arte SVG que ele
 * desenhou pro post (lib/arte.js). Com ela, a capa e titulo sobre a arte; sem
 * ela, titulo sobre a malha gerada por codigo, como antes.
 */
function coverLocalFallback({ site, contract, targetPath, fundo = null }) {
  const perfil = siteProfile(site.id) || {};
  const paleta = (perfil.coverArt?.paletteHex || []).join(",")
    || "#0d1118,#0f172a,#d89b1a,#f3c65a";
  const script = path.resolve(__dirname, "..", "scripts", "capa-local.py");
  const r = spawnSync("python3", [
    script,
    `--saida=${targetPath}`,
    `--titulo=${contract.content?.headline || contract.theme || site.name || site.id}`,
    `--eyebrow=${contract.content?.eyebrow || contract.angle || ""}`,
    `--marca=${site.name || site.id}`,
    `--paleta=${paleta}`,
    ...(fundo ? [`--fundo=${fundo}`] : [])
  ], { encoding: "utf8" });

  if (r.status !== 0 || !fs.existsSync(targetPath)) {
    throw new Error(
      `capa local tambem falhou: ${(r.stderr || r.error?.message || "sem detalhe").trim()}`
    );
  }
  return targetPath;
}

/**
 * Fundo do topo do post (26/11/2026): o topo deixou de ser a capa. A capa e
 * tipografica (titulo desenhado na imagem) e o titulo em HTML por cima repetia
 * a frase duas vezes. Agora o topo e so texto sobre este fundo — mesma malha da
 * capa (semente = titulo), sem nenhuma letra. Ver scripts/topo-sem-capa.py,
 * que aplicou o mesmo markup nos posts ja publicados.
 */
function ensureHeroBackground(root, site, contract, fundo = null) {
  if (!root || !site?.siteRoot) return null;
  const alvo = path.resolve(root, site.siteRoot, "imagens/posts/fundos", `${contract.slug}.webp`);
  if (fs.existsSync(alvo)) return alvo;
  ensureDir(path.dirname(alvo));
  const perfil = siteProfile(site.id) || {};
  const paleta = (perfil.coverArt?.heroPaletteHex || ["#040c1e", "#0b3a8a", "#7cb8ff"]).join(",");
  const r = spawnSync("python3", [
    path.resolve(__dirname, "..", "scripts", "capa-local.py"),
    `--saida=${alvo}`,
    `--titulo=${contract.content?.headline || contract.theme || site.name || site.id}`,
    `--paleta=${paleta}`,
    "--sem-texto",
    // arte do Claude Code (02/12/2026): o topo mostra a arte inteira, sem veu —
    // o gradiente escuro por cima do texto ja vem do proprio HTML do topo
    ...(fundo ? [`--fundo=${fundo}`] : [])
  ], { encoding: "utf8" });
  // sem fundo o topo cai na cor solida do style (#040c1e) — feio nao, so liso
  return r.status === 0 && fs.existsSync(alvo) ? alvo : null;
}

async function ensureCoverImage(root, site, contract, { artePng = null } = {}) {
  const postsDir = path.resolve(root, site.siteRoot, site.assets.postsDir);
  ensureDir(postsDir);

  const targetPath = path.resolve(postsDir, `${contract.slug}.jpg`);
  if (fs.existsSync(targetPath)) {
    return { path: targetPath, source: "existing", warning: null, altText: "", leakage: null };
  }

  let warning = null;

  /*
   * Antes da fallbackCover estatica, tenta a capa tipografica local.
   *
   * A fallbackCover e a MESMA imagem em todo post que cai nela. Com a IA de
   * imagem fora do ar — e em 05/10/2026 ela ficou, por saldo zerado no
   * OpenRouter — isso significa um indice de blog inteiro com a mesma arte
   * repetida. A capa local leva o titulo do proprio post, entao cada uma e
   * diferente, e sai na paleta da marca.
   *
   * A estatica continua existindo como ultimo degrau: se o Python ou o Pillow
   * nao estiverem na maquina, melhor capa repetida que post sem capa.
   */
  try {
    coverLocalFallback({ site, contract, targetPath, fundo: artePng });
    return {
      path: targetPath,
      source: artePng ? "arte-claude-code" : "local-tipografica",
      warning,
      altText: contract.content?.headline || "",
      leakage: null
    };
  } catch (error) {
    warning = `${warning || ""} Capa local tambem falhou: ${String(error.message || error)}`.trim();
  }

  const fallbackPath = path.resolve(root, site.siteRoot, site.assets.fallbackCover);
  if (!fs.existsSync(fallbackPath)) {
    throw new Error(`Capa fallback não encontrada para ${site.id}: ${site.assets.fallbackCover}`);
  }

  fs.copyFileSync(fallbackPath, targetPath);
  return { path: targetPath, source: "fallback-raw", warning, altText: "", leakage: null };
}

/**
 * Gera o .webp ao lado do .jpg da capa.
 *
 * O JPG continua sendo a fonte da verdade — e ele que vai no og:image, porque
 * crawler de rede social costuma nao ler WebP. O WebP existe so pro <picture>
 * da pagina, onde vale -78% de bytes.
 *
 * Sai por Python/Pillow em vez de sharp: o projeto nao tem lib de imagem em Node
 * e adicionar sharp (binario nativo, ~30 MB) pra converter uma imagem por post
 * nao se paga. Pillow ja esta na maquina e serve os scripts de SEO.
 *
 * Falha aqui NAO derruba a publicacao: sem o .webp o <picture> simplesmente nao
 * e emitido e a pagina serve o JPG, como antes.
 */
function ensureCoverWebp(jpgPath) {
  const webpPath = jpgPath.replace(/\.jpe?g$/i, ".webp");
  if (webpPath === jpgPath || fs.existsSync(webpPath)) return webpPath;
  try {
    const { execFileSync } = require("node:child_process");
    execFileSync("python3", ["-c",
      "import sys;from PIL import Image;i=Image.open(sys.argv[1]).convert('RGB');" +
      "i.save(sys.argv[2],'WEBP',quality=82,method=6)", jpgPath, webpPath],
      { stdio: "pipe", timeout: 60000 });
    return fs.existsSync(webpPath) ? webpPath : null;
  } catch (error) {
    return null;
  }
}

function writePostFile(root, site, contract, relatedCards) {
  const { year, month, day } = formatDateParts(contract.date);
  const siteRelativeDir = path.join(year, month, day, contract.slug);
  const dirPath = path.resolve(root, site.siteRoot, siteRelativeDir);
  ensureDir(dirPath);

  const fileName = `index.${site.renderExtension}`;
  const filePath = path.resolve(dirPath, fileName);
  let html = buildPostTemplate(root, site, contract, relatedCards);
  // telas do sistema no meio do texto (26/11/2026) — so o SVD tem banco de
  // telas; ver lib/telas-produto.js
  if (site.id === "sistemavendadireta") {
    html = inserirTelas(html, { slug: contract.slug, relativeRoot: "../../../../" });
  }
  fs.writeFileSync(filePath, html, "utf8");

  return {
    filePath,
    relativePath: path.relative(root, filePath).replace(/\\/g, "/"),
    siteRelativePath: path.join(siteRelativeDir, fileName).replace(/\\/g, "/")
  };
}

function buildSitemapXml(site, cards) {
  const latestDate = cards[0]?.date || new Date().toISOString().slice(0, 10);
  const entries = [
    {
      url: `${site.baseUrl}/`,
      lastmod: latestDate,
      changefreq: "weekly",
      priority: "1.0"
    },
    {
      url: `${site.baseUrl}/${(site.blogIndexPath || "blog/index.html").replace(/\/?index\.\w+$/, "")}/`.replace(/\/+$/, "/"),
      lastmod: latestDate,
      changefreq: "weekly",
      priority: "0.9"
    },
    ...(site.seo?.extraPaths || []).map((entry) => ({
      url: `${site.baseUrl}${entry.path}`,
      lastmod: entry.lastmod,
      changefreq: entry.changefreq,
      priority: entry.priority
    })),
    ...cards.map((card) => ({
      url: `${site.baseUrl}/${card.postPath}`,
      lastmod: card.date,
      changefreq: "monthly",
      priority: "0.8"
    }))
  ];

  return [
    '<?xml version="1.0" encoding="UTF-8"?>',
    '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
    ...entries.map((entry) =>
      [
        "  <url>",
        `    <loc>${entry.url}</loc>`,
        `    <lastmod>${entry.lastmod}</lastmod>`,
        `    <changefreq>${entry.changefreq}</changefreq>`,
        `    <priority>${entry.priority}</priority>`,
        "  </url>"
      ].join("\n")
    ),
    "</urlset>",
    ""
  ].join("\n");
}

function updateSitemap(root, site, cards) {
  const filePath = path.resolve(root, site.siteRoot, site.seo.sitemapPath);
  const nextContent = buildSitemapXml(site, mergeCards(cards));
  const currentContent = fs.existsSync(filePath) ? fs.readFileSync(filePath, "utf8") : "";
  const updated = currentContent !== nextContent;

  if (updated) {
    fs.writeFileSync(filePath, nextContent, "utf8");
  }

  return { updated, filePath };
}

function updateRobots(root, site) {
  const filePath = path.resolve(root, site.siteRoot, site.seo.robotsPath);
  const disallows = (site.seo?.disallow || []).map((p) => `Disallow: ${p}`);
  const nextContent = [
    "User-agent: *",
    "Allow: /",
    ...disallows,
    "",
    `Sitemap: ${site.baseUrl}/sitemap.xml`,
    ""
  ].join("\n");
  const currentContent = fs.existsSync(filePath) ? fs.readFileSync(filePath, "utf8") : "";
  const updated = currentContent !== nextContent;

  if (updated) {
    fs.writeFileSync(filePath, nextContent, "utf8");
  }

  return { updated, filePath };
}

function buildPhpLintTargets(root, site, postSiteRelativePath) {
  if (!site.requiresPhpLint) {
    return [];
  }

  const targets = [...(site.lintTargets || [])];
  if (site.renderExtension === "php") {
    targets.push(postSiteRelativePath);
  }

  return [...new Set(targets)].map((relativePath) =>
    path.relative(root, path.resolve(root, site.siteRoot, relativePath)).replace(/\\/g, "/")
  );
}

/**
 * opcoes.artePng: PNG da arte do post (lib/arte.js). Opcional — sem ele a capa e
 * o fundo do topo saem da malha gerada pelo capa-local.py.
 */
async function publishSitePost(root, site, contract, opcoes = {}) {
  const { artePng = null } = opcoes || {};
  const blogIndexFile = ensureBlogIndexFile(root, site);
  const existingBlogCards = readCardsFromFile(blogIndexFile, INDEX_MARKERS);
  const newCard = buildCardRecord(contract);
  const relatedCards = mergeCards(existingBlogCards.filter((card) => card.slug !== contract.slug), 3);

  const cover = await ensureCoverImage(root, site, contract, { artePng });
  // precisa vir ANTES de montar os cards: imagemComWebp so emite o <source> se
  // o arquivo ja existir no disco
  ensureCoverWebp(cover.path);
  ensureHeroBackground(root, site, contract, artePng);
  if (cover.altText) {
    contract.coverAlt = cover.altText;
  }
  const post = writePostFile(root, site, contract, relatedCards);

  const homeFile = path.resolve(root, site.siteRoot, site.homePath);
  const siteRootAbs = path.resolve(root, site.siteRoot);
  const home = updateCardsInFile(homeFile, HOME_MARKERS, [newCard], "home", 3, siteRootAbs);
  const blog = updateCardsInFile(blogIndexFile, INDEX_MARKERS, [newCard], "blog-index", Infinity, siteRootAbs);
  const sitemap = updateSitemap(root, site, blog.cards);
  const robots = updateRobots(root, site);

  return {
    postPath: post.relativePath,
    homeUpdated: home.updated,
    blogUpdated: blog.updated,
    sitemapUpdated: sitemap.updated,
    robotsUpdated: robots.updated,
    coverSource: cover.source,
    coverAlt: cover.altText || "",
    coverLeakage: cover.leakage || null,
    warning: cover.warning,
    phpLintTargets: buildPhpLintTargets(root, site, post.siteRelativePath)
  };
}

module.exports = {
  coverLocalFallback,
  // exportado pra dar pra regerar o sitemap sem publicar post:
  // o sitemap e derivado de seo.extraPaths + cards, e mudar so o config
  // nao reescreve o XML ate a proxima rodada do bot
  updateSitemap,
  readCardsFromFile,
  // exportado pra re-renderizar os cards ja publicados quando o desenho muda (scripts/cards-sem-capa.js)
  updateCardsInFile,
  HOME_MARKERS,
  INDEX_MARKERS,
  publishSitePost,
  buildPostTemplate,
  buildSeoTitle,
  smartTruncate
};
