// [Video da PMax — roteiro de 20 s com as telas reais; render(t) deterministico]
// @since 2026-12-08 — ver o comentario do pecas.html. O gerar.mjs chama render(t) para
// cada quadro (30 por segundo) e tira um screenshot; nada aqui depende do relogio.
// Roteiro: pergunta pro dono da empresa → painel → bonus → loja e celular → fechamento.
(function () {
  const q = new URLSearchParams(location.search);
  const fmt = q.get("v");
  if (!fmt) return;

  const FORMATOS = {
    "16x9": { W: 1920, H: 1080,
      marca: { x: 110, y: 78, h: 56 },
      leg: { x: 110, y: 330, w: 620, f: 70 },
      gancho: { x: 160, y: 360, w: 1600, f: 104 },
      jan: { x: 800, y: 170, w: 1040, h: 760 },
      cel: { x: 1560, y: 330, w: 300 },
      fim: { marcaH: 150, y: 300, f: 46, cta: 44 } },
    "9x16": { W: 1080, H: 1920,
      marca: { x: 80, y: 96, h: 64 },
      leg: { x: 80, y: 260, w: 920, f: 78 },
      gancho: { x: 80, y: 640, w: 920, f: 108 },
      jan: { x: 60, y: 760, w: 960, h: 980 },
      cel: { x: 560, y: 940, w: 440 },
      // no celular em pe a tela precisa de mais zoom pra ler: recorta a area de conteudo
      crops: { painel: { x: 268, w: 820 }, bonus: { x: 290, w: 780 }, loja: { x: 300, w: 1000 } },
      fim: { marcaH: 160, y: 620, f: 50, cta: 48 } },
    "1x1": { W: 1080, H: 1080,
      marca: { x: 70, y: 46, h: 46 },
      leg: { x: 70, y: 132, w: 940, f: 58 },
      gancho: { x: 80, y: 330, w: 920, f: 88 },
      jan: { x: 90, y: 400, w: 900, h: 760 },
      cel: { x: 650, y: 420, w: 320 },
      fim: { marcaH: 120, y: 250, f: 42, cta: 40 } },
  };
  const F = FORMATOS[fmt];
  const DUR = 20.5;
  // cenas: [inicio, fim]
  const C = { gancho: [0, 3.4], painel: [3.4, 7.8], bonus: [7.8, 12.2], loja: [12.2, 16.4], fim: [16.4, DUR] };

  const palco = document.getElementById("palco");
  palco.style.width = F.W + "px"; palco.style.height = F.H + "px";
  const novo = (tag, cls, html) => { const e = document.createElement(tag); e.className = cls || ""; if (html) e.innerHTML = html; palco.appendChild(e); return e; };

  const marca = novo("img", "marca"); marca.src = MARCA;
  Object.assign(marca.style, { left: F.marca.x + "px", top: F.marca.y + "px", height: F.marca.h + "px" });

  const LEG = {
    gancho: "Tem indústria ou empresa de <b>venda direta</b>?",
    painel: "Toda a operação <b>num painel só</b>",
    bonus: "Bônus e comissões <b>calculados sozinhos</b>",
    loja: "Loja e escritório do consultor, <b>também no celular</b>",
  };
  const legs = {};
  for (const k of Object.keys(LEG)) {
    const g = k === "gancho" ? F.gancho : F.leg;
    const e = novo("div", "leg", LEG[k] + '<span class="tra"></span>');
    Object.assign(e.style, { left: g.x + "px", top: g.y + "px", width: g.w + "px", fontSize: g.f + "px" });
    if (k === "gancho") e.style.textAlign = fmt === "16x9" ? "center" : "left";
    if (k === "gancho" && fmt === "16x9") e.querySelector(".tra").style.margin = ".45em auto 0";
    legs[k] = e;
  }

  const J = F.jan; const K = F.crops || {};
  const jans = {
    painel: janela({ img: "admin-visao-geral", x: J.x, y: J.y, w: J.w, h: J.h, crop: { x: 0, w: 1250, ...K.painel, y: 0 } }),
    bonus: janela({ img: "escritorio-bonus", x: J.x, y: J.y, w: J.w, h: J.h, crop: { x: 0, w: 1150, ...K.bonus, y: 0 } }),
    loja: janela({ img: "loja-produtos", x: J.x, y: J.y, w: J.w, h: J.h, crop: { x: 150, w: 1300, ...K.loja, y: 0 } }),
  };
  const cel = celular({ img: "celular-escritorio", x: F.cel.x, y: F.cel.y, w: F.cel.w });

  // fechamento
  const fimMarca = novo("img", "marca"); fimMarca.src = MARCA;
  const fimTxt = novo("div", "leg", "Sistema para <b>venda direta</b> e marketing multinível");
  const fimCta = novo("div", "cta", "Veja o sistema funcionando");
  const fimUrl = novo("div", "url", "sistemavendadireta.com.br");

  const cl = (v, a = 0, b = 1) => Math.max(a, Math.min(b, v));
  const eo = (x) => 1 - Math.pow(1 - cl(x), 3);              // ease-out
  const eio = (x) => { x = cl(x); return x < .5 ? 4 * x * x * x : 1 - Math.pow(-2 * x + 2, 3) / 2; };
  // entra em 0,55 s, sai nos ultimos 0,35 s da cena
  const vis = (t, [a, b], ent = .55, sai = .35) => Math.min(eo((t - a) / ent), b >= DUR ? 1 : cl((b - t) / sai));

  function janelaNaCena(j, t, cena, panY) {
    const [a, b] = C[cena]; const d = j._d; const v = vis(t, C[cena], .6);
    const s = d.w / d.crop.w; const max = nat(d.img)[1] - (d.h - 34) / s;
    const p = eio((t - a - .5) / (b - a - .9));
    posJanela(j, { ...d, y: d.y + (1 - eo((t - a) / .6)) * 90, op: v, esc: 1 + .03 * p,
      crop: { ...d.crop, y: Math.max(0, Math.min(max, panY * p)) } });
  }

  window.DURACAO = DUR;
  window.render = function (t) {
    // marca pequena nas cenas 1–4
    marca.style.opacity = cl(1 - (t - (C.fim[0] - .3)) / .3) * eo(t / .5);
    for (const k of Object.keys(legs)) {
      const v = vis(t, C[k]); const e = legs[k];
      e.style.opacity = v; e.style.transform = `translateY(${(1 - eo((t - C[k][0]) / .55)) * 36}px)`;
      e.querySelector(".tra").style.width = (96 * eo((t - C[k][0] - .25) / .5)) + "px";
    }
    janelaNaCena(jans.painel, t, "painel", 260);
    janelaNaCena(jans.bonus, t, "bonus", 320);
    janelaNaCena(jans.loja, t, "loja", 160);
    // celular entra na cena da loja, por cima da janela
    const [la] = C.loja; const vc = vis(t, C.loja, .7);
    posCelular(cel, { img: "celular-escritorio", x: F.cel.x, y: F.cel.y + (1 - eo((t - la - .25) / .7)) * 260, w: F.cel.w, op: vc, rot: 3 * (1 - eo((t - la) / 1.2)) });

    // fechamento centralizado
    const [fa] = C.fim; const f = F.fim;
    const vm = eo((t - fa) / .6);
    const mw = f.marcaH * 1000 / 300;
    Object.assign(fimMarca.style, { left: (F.W - mw) / 2 + "px", top: f.y + "px", height: f.marcaH + "px", opacity: vm, transform: `scale(${.92 + .08 * vm})` });
    const tw = Math.min(F.W - 160, 1200);
    Object.assign(fimTxt.style, { left: (F.W - tw) / 2 + "px", width: tw + "px", top: (f.y + f.marcaH + 50) + "px", fontSize: f.f + "px", textAlign: "center", opacity: eo((t - fa - .35) / .6) });
    fimTxt.querySelector(".tra")?.remove();
    const vc2 = eo((t - fa - .8) / .5);
    Object.assign(fimCta.style, { fontSize: f.cta + "px", padding: `${f.cta * .5}px ${f.cta * 1.1}px`, opacity: vc2,
      top: (f.y + f.marcaH + 50 + f.f * 2.6 + 40) + "px", left: "50%", transform: `translateX(-50%) scale(${.85 + .15 * vc2})` });
    Object.assign(fimUrl.style, { fontSize: (f.cta * .78) + "px", opacity: eo((t - fa - 1.1) / .5), left: "50%", transform: "translateX(-50%)",
      top: (f.y + f.marcaH + 50 + f.f * 2.6 + 40 + f.cta * 2.2 + 36) + "px" });
    return true;
  };
})();
