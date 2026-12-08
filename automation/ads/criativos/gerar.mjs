// [Gera as imagens e os videos da PMax a partir do pecas.html — Chrome headless + ffmpeg]
// @since 2026-12-08 — ver o comentario do pecas.html.
// Uso:
//   node gerar.mjs --saida=/caminho [--imagens[=id,id]] [--videos=16x9,9x16,1x1] [--previa=7.5]
//   FFMPEG=/caminho/ffmpeg (o servidor nao tem ffmpeg no sistema; pip install --target <dir> imageio-ffmpeg)
// --previa=<segundos>: so um quadro de cada video, pra conferir a composicao.
import { spawn } from "node:child_process";
import { mkdirSync, writeFileSync, rmSync } from "node:fs";
import { fileURLToPath } from "node:url";
import path from "node:path";

const arg = (n, p) => { const a = process.argv.find(x => x === `--${n}` || x.startsWith(`--${n}=`)); return a === undefined ? p : (a.includes("=") ? a.split("=")[1] : true); };
const SAIDA = arg("saida"); if (!SAIDA) throw new Error("--saida= obrigatorio");
mkdirSync(SAIDA, { recursive: true });
const PAG = "file://" + path.join(path.dirname(fileURLToPath(import.meta.url)), "pecas.html");
const FPS = 30;
const porta = 9400 + Math.floor(Math.random() * 400);
const perfil = path.join(SAIDA, `.chrome-${porta}`);

const chrome = spawn("google-chrome", ["--headless=new", "--no-sandbox", "--hide-scrollbars", "--force-color-profile=srgb",
  `--remote-debugging-port=${porta}`, `--user-data-dir=${perfil}`, "about:blank"], { stdio: "ignore" });
let alvos;
for (let k = 0; k < 30 && !alvos; k++) { await new Promise(r => setTimeout(r, 500)); try { alvos = await (await fetch(`http://127.0.0.1:${porta}/json`)).json(); } catch (e) {} }
const ws = new WebSocket(alvos.find(t => t.type === "page").webSocketDebuggerUrl);
await new Promise(r => ws.onopen = r);
let id = 0; const pend = {};
ws.onmessage = e => { const m = JSON.parse(e.data); if (m.id && pend[m.id]) { pend[m.id](m); delete pend[m.id]; } };
const cmd = (method, params = {}) => new Promise((r, x) => { const i = ++id; pend[i] = m => m.error ? x(new Error(method + ": " + m.error.message)) : r(m.result); ws.send(JSON.stringify({ id: i, method, params })); });
const ev = async (expr) => { const r = await cmd("Runtime.evaluate", { expression: expr, returnByValue: true, awaitPromise: true }); if (r.exceptionDetails) throw new Error(r.exceptionDetails.exception?.description || r.exceptionDetails.text); return r.result.value; };
await cmd("Page.enable");

async function abrir(query, W, H) {
  await cmd("Emulation.setDeviceMetricsOverride", { width: W, height: H, deviceScaleFactor: 1, mobile: false });
  await cmd("Page.navigate", { url: `${PAG}?${query}` });
  for (let k = 0; k < 40; k++) { await new Promise(r => setTimeout(r, 250)); if (await ev("document.readyState") === "complete") break; }
  await ev("pronto()");
}
const foto = async () => Buffer.from((await cmd("Page.captureScreenshot", { format: "jpeg", quality: 92, captureBeyondViewport: false })).data, "base64");

try {
  const imgs = arg("imagens");
  if (imgs) {
    await abrir("p=_", 100, 100);
    const pecas = await ev("JSON.stringify(Object.fromEntries(Object.entries(PECAS).map(([k, v]) => [k, [v.w, v.h]])))").then(JSON.parse);
    const lista = imgs === true ? Object.keys(pecas) : imgs.split(",");
    for (const p of lista) {
      const [W, H] = pecas[p];
      await abrir(`p=${p}`, W, H);
      const f = path.join(SAIDA, `${p}-${W}x${H}.jpg`);
      writeFileSync(f, await foto());
      console.log("imagem", f);
    }
  }
  const vids = arg("videos");
  if (vids) {
    const TAM = { "16x9": [1920, 1080], "9x16": [1080, 1920], "1x1": [1080, 1080] };
    for (const fmt of vids.split(",")) {
      const [W, H] = TAM[fmt];
      await abrir(`v=${fmt}`, W, H);
      const dur = await ev("DURACAO");
      const previa = arg("previa");
      if (previa) {
        for (const s of String(previa).split("+")) {
          await ev(`render(${Number(s)})`);
          const f = path.join(SAIDA, `previa-${fmt}-${s}s.jpg`); writeFileSync(f, await foto()); console.log("previa", f);
        }
        continue;
      }
      const out = path.join(SAIDA, `svd-pmax-${fmt}.mp4`);
      const ff = spawn(process.env.FFMPEG || "ffmpeg", ["-y", "-loglevel", "error", "-f", "image2pipe", "-framerate", String(FPS), "-vcodec", "mjpeg", "-i", "-",
        "-f", "lavfi", "-i", "anullsrc=channel_layout=stereo:sample_rate=48000", "-shortest",
        "-vf", "scale=in_range=pc:out_range=tv,format=yuv420p", // o JPEG vem em faixa cheia; YouTube espera faixa de TV
        "-c:v", "libx264", "-preset", "slow", "-crf", "18", "-r", String(FPS), "-c:a", "aac", "-b:a", "128k", "-movflags", "+faststart", out],
        { stdio: ["pipe", "inherit", "inherit"] });
      const fim = new Promise((r, x) => ff.on("close", c => c === 0 ? r() : x(new Error("ffmpeg saiu com " + c))));
      const N = Math.round(dur * FPS);
      for (let i = 0; i < N; i++) {
        await ev(`render(${i / FPS})`);
        const b = await foto();
        if (!ff.stdin.write(b)) await new Promise(r => ff.stdin.once("drain", r));
        if (i % 150 === 0) process.stdout.write(`  ${fmt} ${i}/${N}\n`);
      }
      ff.stdin.end(); await fim;
      console.log("video", out);
    }
  }
} finally {
  ws.close(); chrome.kill();
  await new Promise(r => setTimeout(r, 500));
  rmSync(perfil, { recursive: true, force: true });
}
