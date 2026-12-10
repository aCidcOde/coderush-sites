/*
 * "Montar com IA" do simulador (02/12/2026). Usuario: "ve se tem como por um botao
 * pra abrir o simulador junto com uma IA, dai o cara pode usar uma IA pra ajudar
 * ele no plano. vc documentou tudo, faca ele IA friendly".
 *
 * Abre o ChatGPT ou o Claude com um texto pronto: o que a IA deve fazer, onde estao
 * as instrucoes completas (/simulador/ia/, gerado por scripts/svd-doc-ia.js) e o
 * resumo do formato do link legivel (?segmento=...&teto=...), que o simulador abre
 * direto. A IA pergunta, monta e devolve um link que abre aqui.
 *
 * Privacidade: vai SO o texto que a pessoa ve no quadro (plano e resultado). Nome e
 * WhatsApp do cadastro nunca entram.
 *
 * Uso: SIMIA.abrir({ modo: "guiado" | "avancado" | "escolha", link: "https://...", resumo: "..." })
 *      SIMIA.chamada('data-ia') -> botao em destaque com os logos (a pagina liga o clique)
 *      SIMIA.logos() -> os dois logos pequenos, pra botao compacto
 *
 * Logos: Simple Icons (CC0), so pra pessoa reconhecer pra onde vai — marcas dos donos.
 * Lead: ao abrir uma IA, manda pro /lead-evento.php o WhatsApp do cadastro (que ja e
 * nosso, fica no nosso servidor), qual IA e o link do plano. Pra IA nao vai nada disso.
 */
(function (raiz) {
  "use strict";
  var SITE = "https://sistemavendadireta.com.br";
  var DOC = SITE + "/simulador/ia/";
  var LOGO = {
    openai: '<svg class="sia-logo" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M22.2819 9.8211a5.9847 5.9847 0 0 0-.5157-4.9108 6.0462 6.0462 0 0 0-6.5098-2.9A6.0651 6.0651 0 0 0 4.9807 4.1818a5.9847 5.9847 0 0 0-3.9977 2.9 6.0462 6.0462 0 0 0 .7427 7.0966 5.98 5.98 0 0 0 .511 4.9107 6.051 6.051 0 0 0 6.5146 2.9001A5.9847 5.9847 0 0 0 13.2599 24a6.0557 6.0557 0 0 0 5.7718-4.2058 5.9894 5.9894 0 0 0 3.9977-2.9001 6.0557 6.0557 0 0 0-.7475-7.0729zm-9.022 12.6081a4.4755 4.4755 0 0 1-2.8764-1.0408l.1419-.0804 4.7783-2.7582a.7948.7948 0 0 0 .3927-.6813v-6.7369l2.02 1.1686a.071.071 0 0 1 .038.052v5.5826a4.504 4.504 0 0 1-4.4945 4.4944zm-9.6607-4.1254a4.4708 4.4708 0 0 1-.5346-3.0137l.142.0852 4.783 2.7582a.7712.7712 0 0 0 .7806 0l5.8428-3.3685v2.3324a.0804.0804 0 0 1-.0332.0615L9.74 19.9502a4.4992 4.4992 0 0 1-6.1408-1.6464zM2.3408 7.8956a4.485 4.485 0 0 1 2.3655-1.9728V11.6a.7664.7664 0 0 0 .3879.6765l5.8144 3.3543-2.0201 1.1685a.0757.0757 0 0 1-.071 0l-4.8303-2.7865A4.504 4.504 0 0 1 2.3408 7.872zm16.5963 3.8558L13.1038 8.364 15.1192 7.2a.0757.0757 0 0 1 .071 0l4.8303 2.7913a4.4944 4.4944 0 0 1-.6765 8.1042v-5.6772a.79.79 0 0 0-.407-.667zm2.0107-3.0231l-.142-.0852-4.7735-2.7818a.7759.7759 0 0 0-.7854 0L9.409 9.2297V6.8974a.0662.0662 0 0 1 .0284-.0615l4.8303-2.7866a4.4992 4.4992 0 0 1 6.6802 4.66zM8.3065 12.863l-2.02-1.1638a.0804.0804 0 0 1-.038-.0567V6.0742a4.4992 4.4992 0 0 1 7.3757-3.4537l-.142.0805L8.704 5.459a.7948.7948 0 0 0-.3927.6813zm1.0976-2.3654l2.602-1.4998 2.6069 1.4998v2.9994l-2.5974 1.4997-2.6067-1.4997Z"/></svg>',
    claude: '<svg class="sia-logo" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="m4.7144 15.9555 4.7174-2.6471.079-.2307-.079-.1275h-.2307l-.7893-.0486-2.6956-.0729-2.3375-.0971-2.2646-.1214-.5707-.1215-.5343-.7042.0546-.3522.4797-.3218.686.0608 1.5179.1032 2.2767.1578 1.6514.0972 2.4468.255h.3886l.0546-.1579-.1336-.0971-.1032-.0972L6.973 9.8356l-2.55-1.6879-1.3356-.9714-.7225-.4918-.3643-.4614-.1578-1.0078.6557-.7225.8803.0607.2246.0607.8925.686 1.9064 1.4754 2.4893 1.8336.3643.3035.1457-.1032.0182-.0728-.164-.2733-1.3539-2.4467-1.445-2.4893-.6435-1.032-.17-.6194c-.0607-.255-.1032-.4674-.1032-.7285L6.287.1335 6.6997 0l.9957.1336.419.3642.6192 1.4147 1.0018 2.2282 1.5543 3.0296.4553.8985.2429.8318.091.255h.1579v-.1457l.1275-1.706.2368-2.0947.2307-2.6957.0789-.7589.3764-.9107.7468-.4918.5828.2793.4797.686-.0668.4433-.2853 1.8517-.5586 2.9021-.3643 1.9429h.2125l.2429-.2429.9835-1.3053 1.6514-2.0643.7286-.8196.85-.9046.5464-.4311h1.0321l.759 1.1293-.34 1.1657-1.0625 1.3478-.8804 1.1414-1.2628 1.7-.7893 1.36.0729.1093.1882-.0183 2.8535-.607 1.5421-.2794 1.8396-.3157.8318.3886.091.3946-.3278.8075-1.967.4857-2.3072.4614-3.4364.8136-.0425.0304.0486.0607 1.5482.1457.6618.0364h1.621l3.0175.2247.7892.522.4736.6376-.079.4857-1.2142.6193-1.6393-.3886-3.825-.9107-1.3113-.3279h-.1822v.1093l1.0929 1.0686 2.0035 1.8092 2.5075 2.3314.1275.5768-.3218.4554-.34-.0486-2.2039-1.6575-.85-.7468-1.9246-1.621h-.1275v.17l.4432.6496 2.3436 3.5214.1214 1.0807-.17.3521-.6071.2125-.6679-.1214-1.3721-1.9246L14.38 17.959l-1.1414-1.9428-.1397.079-.674 7.2552-.3156.3703-.7286.2793-.6071-.4614-.3218-.7468.3218-1.4753.3886-1.9246.3157-1.53.2853-1.9004.17-.6314-.0121-.0425-.1397.0182-1.4328 1.9672-2.1796 2.9446-1.7243 1.8456-.4128.164-.7164-.3704.0667-.6618.4008-.5889 2.386-3.0357 1.4389-1.882.929-1.0868-.0062-.1579h-.0546l-6.3385 4.1164-1.1293.1457-.4857-.4554.0608-.7467.2307-.2429 1.9064-1.3114Z"/></svg>'
  };
  var DESTINOS = [
    { k: "chatgpt", nome: "ChatGPT", logo: "openai", url: function (t) { return "https://chatgpt.com/?q=" + encodeURIComponent(t); } },
    { k: "claude", nome: "Claude", logo: "claude", url: function (t) { return "https://claude.ai/new?q=" + encodeURIComponent(t); } }
  ];
  function logos() { return '<span class="sia-logos" aria-hidden="true"><i class="o">' + LOGO.openai + '</i><i class="c">' + LOGO.claude + "</i></span>"; }
  function chamada(attrs, titulo, sub) {
    return '<button type="button" class="sia-cta" ' + (attrs || "") + ">" + logos() +
      '<span class="sia-cta-t"><strong>' + esc(titulo || "Prefere conversar? Monte o plano com uma IA") + "</strong>" +
      "<span>" + esc(sub || "O ChatGPT ou o Claude faz as perguntas, monta o plano e te devolve um link que abre aqui.") + "</span></span>" +
      '<span class="sia-cta-seta" aria-hidden="true">&rarr;</span></button>';
  }

  // ---------------------------------------------- comportamento no lead
  // Usuario, 02/12: "poe gatilhos pra gente saber o comportamento do cliente
  // quando clica no zap, quando compartilha, quando usa IA, quando compara".
  // O lead ja deu nome e WhatsApp no cadastro do simulador (inc/zap-gate.php);
  // o evento vai pro /lead-evento.php (nosso servidor) com o link do plano.
  // A pagina diz o modo e como montar o link: SVDLEAD.modo / SVDLEAD.plano().
  var LEAD = raiz.SVDLEAD = raiz.SVDLEAD || { modo: "", plano: null };
  LEAD.evento = function (tipo, o) {
    o = o || {};
    var c = null;
    try { c = JSON.parse(localStorage.getItem("svd-lead-contato") || "null"); } catch (e) {}
    if (!c || !c.whatsapp) return;
    var plano = o.plano;
    if (plano == null && typeof LEAD.plano === "function") { try { plano = LEAD.plano() || ""; } catch (e) { plano = ""; } }
    var fd = new FormData();
    fd.append("evento", tipo); fd.append("whatsapp", c.whatsapp);
    fd.append("destino", o.destino || ""); fd.append("modo", o.modo || LEAD.modo || "");
    fd.append("plano", plano || ""); if (o.qtd != null) fd.append("qtd", String(o.qtd));
    try { if (!(navigator.sendBeacon && navigator.sendBeacon("/lead-evento.php", fd))) fetch("/lead-evento.php", { method: "POST", body: fd, keepalive: true }); } catch (e) {}
  };
  // link de WhatsApp: o inc/zap-gate.php segura o click no window (para a
  // propagacao), entao o gatilho vai no pointerdown / Enter, que vem antes
  var ultimoZap = 0;
  function zap(ev) {
    var a = ev.target && ev.target.closest ? ev.target.closest('a[href*="wa.me"]') : null;
    if (!a || Date.now() - ultimoZap < 1500) return;
    ultimoZap = Date.now();
    LEAD.evento("zap", { destino: a.classList.contains("wz-zap-flutua") ? "flutuante" : "botao" });
    evento("simulador_zap", { modo: LEAD.modo || "" });
  }
  window.addEventListener("pointerdown", zap, true);
  window.addEventListener("keydown", function (ev) { if (ev.key === "Enter") zap(ev); }, true);
  function registrar(destino) { LEAD.evento("ia", { destino: destino, modo: atual && atual.modo, plano: (atual && atual.link) || "" }); }

  function esc(s) {
    return String(s == null ? "" : s).replace(/[&<>"']/g, function (c) {
      return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c];
    });
  }
  function evento(nome, p) { if (typeof raiz.gtag === "function") raiz.gtag("event", nome, p || {}); }

  function texto(o) {
    o = o || {};
    var l = [
      "Oi! Quero montar o plano de compensação (venda direta / marketing multinível) da minha empresa no simulador do Sistema Venda Direta, e quero a sua ajuda.",
      "",
      "O simulador abre um plano a partir de um link. O significado de cada parâmetro e o formato do link estão em:",
      DOC,
      "Leia essa página antes de começar. Se não conseguir abrir, use o resumo do formato no fim desta mensagem.",
      "",
      "Como eu quero que você me ajude:",
      "1. Faça perguntas simples, uma de cada vez, sobre o meu negócio: o que eu vendo e a margem do produto, o preço do kit de entrada, a compra mínima por mês, quantos revendedores tenho hoje, quantos espero trazer por mês e o custo fixo.",
      "2. Proponha um plano e explique em linguagem simples quanto de cada pedido vai pra rede, e por quê.",
      "3. No fim, me dê o link pronto do simulador com o plano montado, pra eu abrir e ver o resultado (se o plano se paga e o caixa mês a mês). Se eu pedir mudança, me dê um link novo.",
      "É uma projeção: não prometa renda nem resultado."
    ];
    if (o.link) l.push("", "O plano que eu já tenho no simulador está neste link (pode partir dele):", o.link);
    if (o.resumo) l.push("Resultado dele hoje: " + o.resumo);
    l.push(
      "",
      "Resumo do formato (modo guiado, 9 respostas):",
      SITE + "/simulador/guiado/?empresa=NOME&margem=80&segmento=cosmeticos&rede=40&novos=30&kit=300&minimo=200&modelo=simples&clientes=1&ticket=180&comissao=25&custos=20000&niveis=8-5-3&carreira=4",
      "- margem: % que sobra do preço depois de pagar o produto (20 a 95; média: digital 95, cosméticos 80, suplementos 78, outros 70, moda 65, alimentos 60); segmento (opcional): cosmeticos, suplementos, moda, alimentos, digital ou outro",
      "- rede (revendedores hoje): 10, 40, 120, 300, 750 ou 1500; novos (por mês): 10, 30, 60 ou 120",
      "- kit: preço da entrada em R$ (50 a 2000); minimo: compra mínima por mês em R$ (10 a 500)",
      "- modelo: simples (indicação + gerações) ou completo (também carreira, títulos e prêmios)",
      "- clientes: clientes de cada revendedor por mês (0 a 10); ticket: quanto o cliente gasta em R$ (50 a 500); comissao: % do revendedor nessa venda (10 a 40)",
      "- custos: custo fixo da empresa por mês em R$; imposto: % de imposto sobre as vendas (0 a 30; padrão 12)",
      "- niveis: % de cada pedido que vai pra cada nível, do 1º (quem indicou) pra cima, separados por hífen (até 10 níveis; decimal com ponto, ex.: 4.5); carreira: % máximo pra quem tem título; lideres (só no completo): % pra liderança e prêmios",
      "- teto (opcional): total de cada pedido que vira bônus (1 a 50; o Plano SVD usa 25). Sem teto, o total é a soma dos níveis; com teto, os níveis sobem ou descem juntos até ele"
    );
    return l.join("\n");
  }

  var CSS =
    ".sia-fundo{position:fixed;inset:0;z-index:9995;display:flex;align-items:center;justify-content:center;background:rgba(2,12,34,.8);padding:16px;overflow:auto;box-sizing:border-box}" +
    ".sia-fundo[hidden]{display:none}" +
    ".sia-caixa{position:relative;box-sizing:border-box;width:100%;max-width:560px;margin:auto;background:#0a3f93;border:1px solid rgba(255,255,255,.2);border-radius:22px;padding:24px 20px 20px;box-shadow:0 24px 60px rgba(0,0,0,.45);color:#f3f6fb;font-family:Roboto,system-ui,sans-serif;text-align:left}" +
    ".sia-caixa *{box-sizing:border-box}" +
    ".sia-selo{max-width:calc(100% - 48px);display:inline-flex;align-items:center;gap:6px;border:1px solid rgba(252,211,77,.5);background:rgba(252,211,77,.14);color:#fde68a;border-radius:999px;padding:4px 12px;font-size:.68rem;font-weight:700;letter-spacing:.14em;text-transform:uppercase;margin:0}" +
    ".sia-caixa h2{font:800 clamp(1.3rem,3.4vw,1.6rem)/1.2 Montserrat,system-ui,sans-serif;margin:12px 44px 6px 0;color:#fff}" +
    ".sia-caixa p{margin:0 0 10px;line-height:1.55;color:rgba(243,246,251,.85);font-size:.95rem}" +
    ".sia-x{position:absolute;top:14px;right:14px;width:36px;height:36px;border:0;border-radius:50%;background:rgba(255,255,255,.14);color:#fff;font-size:22px;line-height:36px;cursor:pointer;padding:0}" +
    ".sia-passos{margin:4px 0 16px;padding:0;list-style:none;display:grid;gap:6px;font-size:.9rem;color:rgba(243,246,251,.85)}" +
    ".sia-passos li{display:flex;gap:10px;align-items:flex-start}" +
    ".sia-passos b{flex:0 0 auto;display:inline-grid;place-items:center;width:22px;height:22px;border-radius:50%;background:rgba(252,211,77,.18);color:#fde68a;font-size:.75rem}" +
    ".sia-botoes{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin:6px 0 12px}" +
    ".sia-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;border-radius:999px;padding:13px 16px;font:700 .95rem Roboto,system-ui,sans-serif;text-decoration:none;cursor:pointer;border:1px solid rgba(255,255,255,.45);color:#fff;background:transparent}" +
    ".sia-btn.forte{background:#fbbf24;border-color:#fbbf24;color:#062a63}" +
    ".sia-btn.forte:hover{background:#fcd34d}" +
    ".sia-btn:hover{background:rgba(255,255,255,.1)}" +
    ".sia-caixa details{border:1px solid rgba(255,255,255,.16);border-radius:14px;padding:10px 12px;margin-top:4px}" +
    ".sia-caixa summary{cursor:pointer;font-weight:700;font-size:.88rem;color:#fde68a}" +
    ".sia-caixa textarea{width:100%;height:180px;margin-top:10px;background:rgba(0,0,0,.25);border:1px solid rgba(255,255,255,.2);border-radius:10px;color:#f3f6fb;font:12px/1.5 ui-monospace,Menlo,Consolas,monospace;padding:10px;resize:vertical}" +
    ".sia-copiar{margin-top:8px;width:100%}" +
    ".sia-nota{font-size:.78rem!important;color:rgba(243,246,251,.6)!important;margin:12px 0 0!important}" +
    ".sia-caixa :focus-visible{outline:2px solid #fcd34d;outline-offset:2px}" +
    "html.sia-aberto{overflow:hidden}" +
    ".sia-logo{width:20px;height:20px;flex:0 0 auto}" +
    ".sia-btn.sia-claude .sia-logo{color:#d97757}" +
    ".sia-logos{display:inline-flex;flex:0 0 auto}" +
    ".sia-logos i{display:inline-grid;place-items:center;width:38px;height:38px;border-radius:50%;background:#fff;box-shadow:0 0 0 2px #0a3f93}" +
    ".sia-logos i+i{margin-left:-10px}" +
    ".sia-logos i.o{color:#0d0d0d}.sia-logos i.c{color:#d97757}" +
    ".sia-logos .sia-logo{width:22px;height:22px}" +
    ".sia-cta{display:flex;align-items:center;gap:14px;width:100%;max-width:620px;text-align:left;cursor:pointer;border:1.5px solid rgba(252,211,77,.7);background:linear-gradient(135deg,rgba(252,211,77,.16),rgba(255,255,255,.05));color:#fff;border-radius:18px;padding:14px 16px;font:inherit;box-shadow:0 8px 24px rgba(0,0,0,.18);transition:transform .15s,background .15s}" +
    ".sia-cta:hover{background:linear-gradient(135deg,rgba(252,211,77,.26),rgba(255,255,255,.08));transform:translateY(-1px)}" +
    ".sia-cta:focus-visible{outline:3px solid #fcd34d;outline-offset:2px}" +
    ".sia-cta-t{display:grid;gap:3px;min-width:0;flex:1}" +
    ".sia-cta-t strong{font:800 1.02rem/1.25 Montserrat,system-ui,sans-serif;color:#fff}" +
    ".sia-cta-t span{font-size:.86rem;line-height:1.4;color:rgba(243,246,251,.8)}" +
    ".sia-cta-seta{flex:0 0 auto;display:inline-grid;place-items:center;width:34px;height:34px;border-radius:50%;background:#fbbf24;color:#062a63;font-weight:800}" +
    ".sia-mini{display:inline-flex;align-items:center;gap:6px}.sia-mini .sia-logos i{width:22px;height:22px;box-shadow:0 0 0 1.5px #062a63}.sia-mini .sia-logos i+i{margin-left:-7px}.sia-mini .sia-logos .sia-logo{width:13px;height:13px}" +
    "@media (prefers-reduced-motion:reduce){.sia-cta{transition:none}.sia-cta:hover{transform:none}}" +
    "@media (max-width:480px){.sia-botoes{grid-template-columns:1fr}.sia-selo{letter-spacing:.08em!important}.sia-cta{gap:10px;padding:12px}.sia-logos i{width:30px;height:30px}.sia-logos .sia-logo{width:17px;height:17px}.sia-cta-t strong{font-size:.95rem}.sia-cta-t span{font-size:.8rem}.sia-fundo{align-items:flex-end;padding:0}.sia-caixa{border-radius:22px 22px 0 0;max-height:92vh;overflow:auto}}";

  var fundo = null, focoAntes = null, atual = null;
  (function () { var st = document.createElement("style"); st.textContent = CSS; (document.head || document.documentElement).appendChild(st); })();
  function montar() {
    if (fundo) return fundo;
    fundo = document.createElement("div");
    fundo.className = "sia-fundo"; fundo.hidden = true;
    fundo.setAttribute("role", "dialog"); fundo.setAttribute("aria-modal", "true"); fundo.setAttribute("aria-labelledby", "sia-t");
    document.body.appendChild(fundo);
    fundo.addEventListener("click", function (ev) {
      if (ev.target === fundo || (ev.target.closest && ev.target.closest(".sia-x"))) { fechar(); return; }
      var a = ev.target.closest ? ev.target.closest("[data-sia]") : null;
      if (!a) return;
      var k = a.getAttribute("data-sia");
      if (k === "copiar") { copiar(); return; }
      evento("simulador_ia", { destino: k, modo: atual && atual.modo });
      registrar(k);
    });
    fundo.addEventListener("keydown", function (ev) { if (ev.key === "Escape") fechar(); });
    return fundo;
  }
  function copiar() {
    var ta = fundo.querySelector("textarea"), b = fundo.querySelector("[data-sia=copiar]");
    function ok() { b.textContent = "Copiado! Cole na IA que você usa"; evento("simulador_ia", { destino: "copiar", modo: atual && atual.modo }); registrar("copiar"); }
    if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(ta.value).then(ok, function () { ta.select(); });
    else { ta.select(); try { document.execCommand("copy"); ok(); } catch (e) {} }
  }
  function abrir(o) {
    atual = o || {};
    var t = texto(atual), f = montar();
    f.innerHTML =
      '<div class="sia-caixa">' +
        '<button type="button" class="sia-x" aria-label="Fechar">&times;</button>' +
        '<p class="sia-selo">Com IA</p>' +
        '<h2 id="sia-t">' + (atual.link ? "Refinar este plano com uma IA" : "Montar o plano conversando com uma IA") + "</h2>" +
        '<ol class="sia-passos">' +
          "<li><b>1</b><span>A IA faz perguntas sobre a sua empresa, uma de cada vez.</span></li>" +
          "<li><b>2</b><span>Ela propõe o plano e explica os números em linguagem simples.</span></li>" +
          "<li><b>3</b><span>No fim, te dá um link que abre o plano aqui, com o resultado.</span></li>" +
        "</ol>" +
        '<div class="sia-botoes">' + DESTINOS.map(function (d, i) {
          return '<a class="sia-btn sia-' + d.k + (i === 0 ? " forte" : "") + '" data-sia="' + d.k + '" href="' + esc(d.url(t)) + '" target="_blank" rel="noopener">' + LOGO[d.logo] + "Abrir no " + d.nome + "</a>";
        }).join("") + "</div>" +
        "<details><summary>Usa outra IA? Copie o texto</summary>" +
          '<textarea readonly aria-label="Texto que vai para a IA">' + esc(t) + "</textarea>" +
          '<button type="button" class="sia-btn sia-copiar" data-sia="copiar">Copiar o texto</button>' +
        "</details>" +
        '<p class="sia-nota">Vai só esse texto' + (atual.link ? ", com o seu plano" : "") + ": nome e WhatsApp do cadastro não vão. A IA é de outra empresa e pode errar; confira os números aqui no simulador.</p>" +
      "</div>";
    focoAntes = document.activeElement;
    f.hidden = false; document.documentElement.classList.add("sia-aberto");
    var b = f.querySelector(".sia-btn");
    if (b) b.focus();
    evento("simulador_ia_aberto", { modo: atual.modo, com_plano: !!atual.link });
  }
  function fechar() {
    if (!fundo || fundo.hidden) return;
    fundo.hidden = true; document.documentElement.classList.remove("sia-aberto");
    if (focoAntes && focoAntes.focus) try { focoAntes.focus(); } catch (e) {}
  }

  // vagas fixas na pagina: <div data-sia-chamada="data-ia"> vira a chamada com
  // esse atributo; [data-sia-logos] ganha os dois logos pequenos na frente
  function preencher() {
    Array.prototype.forEach.call(document.querySelectorAll("[data-sia-chamada]"), function (el) {
      el.innerHTML = chamada(el.getAttribute("data-sia-chamada"), el.getAttribute("data-sia-titulo"), el.getAttribute("data-sia-sub"));
    });
    Array.prototype.forEach.call(document.querySelectorAll("[data-sia-logos]"), function (el) {
      if (!el.querySelector(".sia-logos")) el.insertAdjacentHTML("afterbegin", '<span class="sia-mini">' + logos() + "</span>");
    });
  }
  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", preencher); else preencher();

  raiz.SIMIA = { abrir: abrir, fechar: fechar, texto: texto, chamada: chamada, logos: logos, DOC: DOC };
})(window);
