/*
 * Texto do post: OpenAI direto (OPENAI_API_KEY), gpt-4o-mini.
 *
 * 02/12/2026 — o OpenRouter saiu da geracao (usuario: "tira o openrouter da
 * geracao.. nao precisamos mais de banner"). Ele servia a duas coisas: o texto
 * (o mesmo gpt-4o-mini, revendido) e a capa por IA, que estava desligada desde
 * 05/10 — a capa e tipografica local (scripts/capa-local.py). Sobrava um
 * intermediario com saldo proprio pra recarregar, e foi esse saldo que parou a
 * publicacao em 22/09–05/10. Sem chave, o run cai no texto de reserva
 * (generateFallbackContent) e o relatorio marca aiUsed=false.
 */
function resolveAiConfig(env = process.env) {
  const openAiKey = String(env.OPENAI_API_KEY || "").trim();
  if (!openAiKey) return null;
  return {
    provider: "openai",
    apiKey: openAiKey,
    textModel: env.BLOG_BOT_OPENAI_MODEL || "gpt-4o-mini"
  };
}

const SYSTEM_ROLE =
  "Voce escreve para um blog consultivo de tecnologia em pt-BR. " +
  "Tom: consultivo, direto, levemente descontraido (como conversa com colega senior, sem formalidade nem hype, sem girias). " +
  "O leitor chegou via busca: a primeira resposta no answerBox precisa ser direta. " +
  "Responda APENAS com JSON valido conforme o schema pedido pelo usuario.";

function parseJsonResponse(raw) {
  if (raw === undefined || raw === null) {
    throw new Error("Resposta vazia do LLM.");
  }
  const text = String(raw).trim();
  try {
    return JSON.parse(text);
  } catch {
    // try stripping ```json ... ``` or ``` ... ``` fences
    const fenceMatch = text.match(/```(?:json)?\s*([\s\S]*?)\s*```/i);
    if (fenceMatch) {
      return JSON.parse(fenceMatch[1].trim());
    }
    // try extracting first {...} or [...] block
    const objMatch = text.match(/[{\[][\s\S]*[}\]]/);
    if (objMatch) {
      return JSON.parse(objMatch[0]);
    }
    throw new Error(`Resposta do LLM nao e JSON valido: ${text.slice(0, 120)}`);
  }
}

async function generateWithOpenAI({ apiKey, model, prompt }) {
  const response = await fetch("https://api.openai.com/v1/chat/completions", {
    method: "POST",
    headers: {
      "Content-Type": "application/json",
      Authorization: `Bearer ${apiKey}`
    },
    body: JSON.stringify({
      model,
      temperature: 0.7,
      messages: [
        { role: "system", content: SYSTEM_ROLE },
        { role: "user", content: prompt }
      ],
      response_format: { type: "json_object" }
    })
  });

  if (!response.ok) {
    const text = await response.text();
    throw new Error(`OpenAI API error (${response.status}): ${text}`);
  }

  const data = await response.json();
  const content = data.choices?.[0]?.message?.content;
  if (!content) {
    throw new Error("Resposta da OpenAI sem conteudo.");
  }

  return parseJsonResponse(content);
}

function joinList(items, fallback = "") {
  const list = (items || []).filter(Boolean);
  if (list.length === 0) return fallback;
  if (list.length === 1) return list[0];
  if (list.length === 2) return `${list[0]} e ${list[1]}`;
  return `${list.slice(0, -1).join(", ")} e ${list[list.length - 1]}`;
}

function capitalize(value) {
  const text = String(value || "").trim();
  return text ? text[0].toUpperCase() + text.slice(1) : text;
}

function generateFallbackContent({ siteName, theme, focus, profile = {}, angle = "", research = [] }) {
  const persona = profile.persona || "gestores de operacao";
  const personaShort = profile.personaShort || persona;
  const offering = profile.offering || "tecnologia aplicada";
  const differentiators = joinList(profile.differentiators, "execucao com governanca");
  const ctaLabel = profile.cta?.label || "Fale com o time";
  const ctaPath = profile.cta?.path || "#contato";
  const angleLabel = angle || (profile.angleBias && profile.angleBias[0]) || "aplicacao pratica";
  const primaryKeyword = profile.keywords?.primary?.[0] || theme;
  const secondaryKeyword = profile.keywords?.secondary?.[0] || focus;
  const longTailKeyword = profile.keywords?.longTail?.[0] || "";

  const evidenceLine = research.length
    ? `Movimentos recentes do setor (${research
        .slice(0, 2)
        .map((item) => item.title)
        .filter(Boolean)
        .join("; ")}) reforcam a urgencia de tratar ${primaryKeyword} como capacidade.`
    : `Movimentos do setor reforcam a urgencia de tratar ${primaryKeyword} como capacidade, nao como projeto isolado.`;

  const longTailLine = longTailKeyword
    ? ` Em conversas com ${personaShort}, ${longTailKeyword} aparece como pergunta recorrente.`
    : "";

  return {
    eyebrow: "Guia pratico",
    headline: `${capitalize(primaryKeyword)}: o que ${personaShort} precisam decidir sobre ${angleLabel}`,
    summary: `Guia pratico sobre ${primaryKeyword} no contexto de ${theme}, com leitura de ${secondaryKeyword} e foco em ${differentiators}.`,
    answerBox: {
      question: `Como aplicar ${primaryKeyword} sem virar projeto sem fim?`,
      answer: `${capitalize(primaryKeyword)} entrega valor quando entra em um fluxo critico medido. O caminho curto: escolher um recorte com KPI claro, validar em 30 dias e so escalar com retorno comprovado. ${capitalize(personaShort)} usam ${differentiators} pra evitar reescrita de sistema.`
    },
    tldr: [
      `Recorte um fluxo critico antes de escalar ${primaryKeyword}.`,
      `Meca impacto em 30 dias com KPI definido.`,
      `${capitalize(differentiators)} reduz risco de reescrita.`
    ],
    sections: [
      {
        type: "prose",
        title: `Contexto: ${primaryKeyword} no dia a dia`,
        body: `${capitalize(personaShort)} ja sentem o peso de adotar ${secondaryKeyword} sem criterio. ${evidenceLine}${longTailLine} Antes de escalar, e preciso definir onde ${primaryKeyword} cria valor real e onde ainda e ruido.`
      },
      {
        type: "list",
        title: `Quando ${primaryKeyword} faz sentido na operacao`,
        items: [
          `Existe um fluxo critico onde a operacao trava recorrentemente.`,
          `Os dados de entrada estao razoavelmente estruturados.`,
          `Ha KPI mensuravel para validar em 30 dias.`,
          `O time de operacao consegue dedicar 1-2h por semana de feedback.`
        ]
      },
      {
        type: "callout",
        body: `Ja estruturamos esse recorte em projetos parecidos: ${offering}. Se faz sentido pro seu cenario, vale uma conversa de 30min sem compromisso.`,
        ctaLabel,
        ctaHref: ctaPath
      },
      {
        type: "prose",
        title: `Como avaliar ${secondaryKeyword} sem reescrever tudo`,
        body: `Tratar ${primaryKeyword} como projeto isolado costuma falhar. O caminho mais eficiente e mapear um fluxo critico, medir o impacto e replicar onde houver retorno. ${capitalize(siteName)} aplica ${differentiators} em contextos parecidos, sem eliminar a etapa interna de validacao com os times de operacao.`
      },
      {
        type: "cta-inline",
        body: `Quer ver como esse recorte se aplica ao seu cenario?`,
        ctaLabel,
        ctaHref: ctaPath
      },
      {
        type: "prose",
        title: "Trade-offs e o que evitar",
        body: `O erro mais comum e tratar ${primaryKeyword} como solucao universal. Sem recorte, sem KPI e sem fallback humano, a iniciativa vira ruido operacional. ${capitalize(angleLabel)} exige escolher o ponto certo de automacao e medir efeito antes de generalizar para outros fluxos.`
      }
    ],
    faq: [
      {
        q: `Quanto tempo leva pra ver retorno com ${primaryKeyword}?`,
        a: `Com recorte bem definido, a primeira leitura de impacto vem em 30 dias. Generalizacao para outros fluxos depende do KPI da fase 1 — sem isso, vira projeto sem fim.`
      },
      {
        q: `Precisa reescrever os sistemas atuais?`,
        a: `Nao. ${capitalize(siteName)} prioriza integracao com os sistemas existentes, mantendo as regras de negocio. Reescrita so quando a divida tecnica trava o resultado.`
      },
      {
        q: `Quem deve liderar essa frente internamente?`,
        a: `O time de operacao que sente o problema, com sponsor de tecnologia. Sem dono claro do fluxo critico, ${primaryKeyword} nao gera retorno mensuravel.`
      }
    ]
  };
}

module.exports = {
  resolveAiConfig,
  generateWithOpenAI,
  generateFallbackContent
};
