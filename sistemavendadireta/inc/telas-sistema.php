<?php
/*
[Telas do sistema — galeria de fotos reais do ambiente de demonstracao]
@since 2026-12-02
Usuario: "acessa a demo e tira varias fotos pra por no site, nao tem foto do sistema,
analisa o que por em cada lugar". As fotos sao do demo (painel.sistemavendadireta.com.br),
tiradas por script (scratchpad demo-finais.js): nome da conta demo trocado por
"Consultora Demo" e cortadas antes de listas com nome de pessoa/empresa, CNPJ e produtos
do cliente. Arquivos em imagens/sistema/<chave>.webp (1600 px) e <chave>-800.webp.

Uso: echo telasSistema(['escritorio-inicio', ...], '../', ['titulo' => '...', 'sub' => '...']);
$base e o caminho ate a raiz do site a partir da pagina ('' na home, '../' um nivel abaixo).
Clique abre a foto grande (dialog), com setas e Esc. CSS/JS proprios (o Tailwind e
pre-compilado) e impressos uma vez por pagina.
*/

const TELAS_SISTEMA = [
    'escritorio-inicio' => ['Escritório do consultor', 'Pontos do mês, título atual, próxima meta e saldo assim que o consultor entra.'],
    'escritorio-graduacao' => ['Carreira e graduações', 'Quanto falta para a próxima graduação, com o volume de cada linha e o limite por linha.'],
    'escritorio-rede' => ['Rede em níveis', 'Quantas pessoas em cada nível, ativas e sem plano, com busca e exportação.'],
    'escritorio-bonus' => ['Composição dos bônus', 'De onde vem cada real que o consultor ganhou: bônus por tipo, lançamentos e período.'],
    'escritorio-links' => ['Links de divulgação', 'Catálogo, convite, loja e cadastro: cada link já vinculado ao consultor, pronto pro WhatsApp.'],
    'admin-visao-geral' => ['Painel administrativo', 'Vendas dos consultores, loja, centros de distribuição e consultores ativos, com pedidos x bônus pagos.'],
    'admin-relatorios' => ['Central de relatórios', 'Relatórios organizados pela pergunta que respondem: plano, vendas, rede e financeiro.'],
    'admin-plano' => ['Plano de compensação', 'As regras do plano no painel: graduações, metas por linha, pool e bônus.'],
    'loja-produtos' => ['Loja do consultor', 'Vitrine com foto, preço e compra em um clique: o pedido do cliente entra na rede de quem indicou.'],
];

function telasSistema(array $chaves, string $base = '', array $opc = []): string
{
    static $estiloImpresso = false;
    $esc = static fn (string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    $id = 'ts-' . substr(md5(implode(',', $chaves)), 0, 6);
    $h = '';
    if (!$estiloImpresso) {
        $estiloImpresso = true;
        $h .= '<style>
.ts-sec{padding:2.5rem 0}
.ts-sec h2{font-family:var(--font-heading,Montserrat),system-ui,sans-serif;font-weight:700;font-size:clamp(1.5rem,3vw,2rem);line-height:1.2;margin:0}
.ts-barra-tit{height:4px;width:72px;border-radius:4px;background:#fcd34d;margin-top:8px}
.ts-sub{margin:14px 0 0;max-width:48rem;color:rgba(255,255,255,.88);line-height:1.6}
/* colunas pelo total de telas: nunca sobra buraco na ultima linha (usuario, 03/12) */
.ts-grade{display:grid;gap:16px;grid-template-columns:1fr;margin-top:22px}
@media (min-width:640px){.ts-grade.c4{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media (min-width:760px){.ts-grade.c3{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media (min-width:1100px){.ts-grade.c4{grid-template-columns:repeat(4,minmax(0,1fr))}}
.ts-card{display:flex;flex-direction:column;text-align:left;border:1px solid rgba(255,255,255,.18);background:rgba(255,255,255,.05);border-radius:20px;padding:10px;color:#fff;font:inherit;cursor:zoom-in;transition:transform .15s,background .15s,border-color .15s}
.ts-card:hover{transform:translateY(-2px);background:rgba(255,255,255,.09);border-color:rgba(252,211,77,.5)}
.ts-card:focus-visible{outline:3px solid #fcd34d;outline-offset:3px}
.ts-janela{display:block;border-radius:12px;overflow:hidden;background:#fff;box-shadow:0 10px 30px rgba(0,0,0,.25)}
.ts-janela .ts-pontos{display:flex;gap:5px;padding:7px 9px;background:#e8edf5}
.ts-janela .ts-pontos i{width:8px;height:8px;border-radius:50%;background:#c3ccd9}
.ts-janela img{display:block;width:100%;height:auto;aspect-ratio:16/10;object-fit:cover;object-position:top}
.ts-card strong{display:block;margin:12px 6px 2px;font-size:1rem}
.ts-card span.ts-txt{display:block;margin:0 6px 6px;font-size:.86rem;line-height:1.45;color:rgba(255,255,255,.8)}
.ts-nota{margin:14px 0 0;font-size:.78rem;color:rgba(255,255,255,.6)}
.ts-dlg{border:0;padding:0;background:transparent;max-width:min(1200px,96vw);width:100%;color:#fff}
.ts-dlg::backdrop{background:rgba(2,12,34,.88)}
.ts-dlg figure{margin:0}
.ts-dlg img{display:block;width:100%;height:auto;max-height:80vh;object-fit:contain;border-radius:12px;background:#fff}
.ts-dlg figcaption{margin-top:10px;font-size:.95rem;line-height:1.5;text-align:center}
.ts-dlg figcaption b{display:block;font-size:1.05rem}
.ts-dlg .ts-nav{display:flex;justify-content:center;gap:10px;margin-top:12px}
.ts-dlg button{border:1px solid rgba(255,255,255,.5);background:rgba(255,255,255,.08);color:#fff;border-radius:999px;padding:9px 16px;font:700 .9rem Roboto,system-ui,sans-serif;cursor:pointer}
.ts-dlg button:hover{background:rgba(255,255,255,.18)}
@media (prefers-reduced-motion:reduce){.ts-card{transition:none}.ts-card:hover{transform:none}}
</style>
<script>
(function(){
  document.addEventListener("click",function(ev){
    var c=ev.target.closest&&ev.target.closest("[data-ts-abre]");
    if(!c)return;
    var g=c.closest("[data-ts-grade]"),d=document.getElementById(g.getAttribute("data-ts-grade")+"-dlg"),cards=[].slice.call(g.querySelectorAll("[data-ts-abre]"));
    var i=cards.indexOf(c);
    function mostra(k){i=(k+cards.length)%cards.length;var e=cards[i];d.querySelector("img").src=e.getAttribute("data-ts-abre");d.querySelector("img").alt=e.getAttribute("data-ts-alt");d.querySelector("figcaption").innerHTML="<b>"+e.querySelector("strong").textContent+"</b>"+e.querySelector(".ts-txt").textContent;}
    mostra(i);
    if(!d.dataset.ligado){d.dataset.ligado="1";
      d.addEventListener("click",function(e){if(e.target===d||e.target.closest("[data-ts-fecha]"))d.close();else if(e.target.closest("[data-ts-ant]"))mostra(i-1);else if(e.target.closest("[data-ts-prox]"))mostra(i+1);});
      d.addEventListener("keydown",function(e){if(e.key==="ArrowLeft")mostra(i-1);else if(e.key==="ArrowRight")mostra(i+1);});
    }
    if(d.showModal)d.showModal();else window.open(c.getAttribute("data-ts-abre"),"_blank");
    if(typeof window.gtag==="function")window.gtag("event","telas_sistema",{tela:c.getAttribute("data-ts-chave"),page:location.pathname});
  });
})();
</script>
';
    }
    $h .= '<section class="ts-sec" id="' . $esc($opc['ancora'] ?? 'telas-do-sistema') . '">';
    if (!empty($opc['titulo'])) {
        $h .= '<h2>' . $esc($opc['titulo']) . '</h2><div class="ts-barra-tit"></div>';
    }
    if (!empty($opc['sub'])) {
        $h .= '<p class="ts-sub">' . $esc($opc['sub']) . '</p>';
    }
    // 8, 12... vira 4 (2 no tablet); 3, 6, 9 vira 3; o resto, 4
    $n = count(array_filter($chaves, static fn ($k) => isset(TELAS_SISTEMA[$k])));
    $cols = ($n % 4 === 0) ? 'c4' : (($n % 3 === 0) ? 'c3' : 'c4');
    $h .= '<div class="ts-grade ' . $cols . '" data-ts-grade="' . $id . '">';
    foreach ($chaves as $k) {
        if (!isset(TELAS_SISTEMA[$k])) {
            continue;
        }
        [$titulo, $texto] = TELAS_SISTEMA[$k];
        $src = $base . 'imagens/sistema/' . $k;
        $h .= '<button type="button" class="ts-card" data-ts-abre="' . $esc($src . '.webp') . '" data-ts-chave="' . $esc($k) . '" data-ts-alt="' . $esc('Tela do sistema: ' . $titulo) . '" aria-label="' . $esc('Ampliar: ' . $titulo) . '">'
            . '<span class="ts-janela"><span class="ts-pontos" aria-hidden="true"><i></i><i></i><i></i></span>'
            . '<img src="' . $esc($src . '-800.webp') . '" srcset="' . $esc($src . '-800.webp') . ' 800w, ' . $esc($src . '.webp') . ' 1600w" sizes="(min-width: 1024px) 33vw, 100vw"'
            . ' alt="' . $esc('Tela do sistema: ' . $titulo) . '" width="1600" height="1000" loading="lazy" decoding="async" /></span>'
            . '<strong>' . $esc($titulo) . '</strong><span class="ts-txt">' . $esc($texto) . '</span></button>';
    }
    $h .= '</div><p class="ts-nota">Telas reais do ambiente de demonstração, com dados de exemplo; o nome da conta foi trocado por privacidade.</p>'
        . '<dialog class="ts-dlg" id="' . $id . '-dlg" aria-label="Tela do sistema ampliada"><figure><img src="" alt="" /><figcaption></figcaption></figure>'
        . '<div class="ts-nav"><button type="button" data-ts-ant aria-label="Tela anterior">&larr;</button><button type="button" data-ts-fecha>Fechar</button><button type="button" data-ts-prox aria-label="Próxima tela">&rarr;</button></div></dialog>'
        . '</section>';
    return $h;
}
