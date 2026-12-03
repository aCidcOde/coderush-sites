<?php
/*
[Conversa com IA sobre o site — botoes do ChatGPT e do Claude no topo]
@since 2026-12-03
Usuario: "o site esta muito grande [...] logo no Hero: voce quer conversar sobre esse
site atraves da IA? [...] ja manda enviesado o que faz [...] o link do simulador, o
link do demo [...] e dai o cara nem precisa ler, ele ja abre na IA dele e troca ideia".
E depois: "nesse pulo voce pede pro cara os dados" — o clique passa pelo cadastro
(inc/zap-gate.php, porta "ia": so o WhatsApp e obrigatorio) e so entao abre a IA.
A mensagem e montada aqui (servidor): o link funciona sem JS e a promocao vigente
entra sozinha (inc/promo.php). Sem dado pessoal na mensagem: nome e telefone ficam
no nosso banco, nao no texto que vai pra IA. A IA le o guia em /guia-ia/.
Uso: <?= conversaIa('home-hero') ?>  (a pagina precisa incluir inc/promo.php e inc/zap-gate.php)
*/

const CONVERSA_IA_LOGOS = [
    'openai' => '<svg class="sia-logo" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M22.2819 9.8211a5.9847 5.9847 0 0 0-.5157-4.9108 6.0462 6.0462 0 0 0-6.5098-2.9A6.0651 6.0651 0 0 0 4.9807 4.1818a5.9847 5.9847 0 0 0-3.9977 2.9 6.0462 6.0462 0 0 0 .7427 7.0966 5.98 5.98 0 0 0 .511 4.9107 6.051 6.051 0 0 0 6.5146 2.9001A5.9847 5.9847 0 0 0 13.2599 24a6.0557 6.0557 0 0 0 5.7718-4.2058 5.9894 5.9894 0 0 0 3.9977-2.9001 6.0557 6.0557 0 0 0-.7475-7.0729zm-9.022 12.6081a4.4755 4.4755 0 0 1-2.8764-1.0408l.1419-.0804 4.7783-2.7582a.7948.7948 0 0 0 .3927-.6813v-6.7369l2.02 1.1686a.071.071 0 0 1 .038.052v5.5826a4.504 4.504 0 0 1-4.4945 4.4944zm-9.6607-4.1254a4.4708 4.4708 0 0 1-.5346-3.0137l.142.0852 4.783 2.7582a.7712.7712 0 0 0 .7806 0l5.8428-3.3685v2.3324a.0804.0804 0 0 1-.0332.0615L9.74 19.9502a4.4992 4.4992 0 0 1-6.1408-1.6464zM2.3408 7.8956a4.485 4.485 0 0 1 2.3655-1.9728V11.6a.7664.7664 0 0 0 .3879.6765l5.8144 3.3543-2.0201 1.1685a.0757.0757 0 0 1-.071 0l-4.8303-2.7865A4.504 4.504 0 0 1 2.3408 7.872zm16.5963 3.8558L13.1038 8.364 15.1192 7.2a.0757.0757 0 0 1 .071 0l4.8303 2.7913a4.4944 4.4944 0 0 1-.6765 8.1042v-5.6772a.79.79 0 0 0-.407-.667zm2.0107-3.0231l-.142-.0852-4.7735-2.7818a.7759.7759 0 0 0-.7854 0L9.409 9.2297V6.8974a.0662.0662 0 0 1 .0284-.0615l4.8303-2.7866a4.4992 4.4992 0 0 1 6.6802 4.66zM8.3065 12.863l-2.02-1.1638a.0804.0804 0 0 1-.038-.0567V6.0742a4.4992 4.4992 0 0 1 7.3757-3.4537l-.142.0805L8.704 5.459a.7948.7948 0 0 0-.3927.6813zm1.0976-2.3654l2.602-1.4998 2.6069 1.4998v2.9994l-2.5974 1.4997-2.6067-1.4997Z"/></svg>',
    'claude' => '<svg class="sia-logo" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="m4.7144 15.9555 4.7174-2.6471.079-.2307-.079-.1275h-.2307l-.7893-.0486-2.6956-.0729-2.3375-.0971-2.2646-.1214-.5707-.1215-.5343-.7042.0546-.3522.4797-.3218.686.0608 1.5179.1032 2.2767.1578 1.6514.0972 2.4468.255h.3886l.0546-.1579-.1336-.0971-.1032-.0972L6.973 9.8356l-2.55-1.6879-1.3356-.9714-.7225-.4918-.3643-.4614-.1578-1.0078.6557-.7225.8803.0607.2246.0607.8925.686 1.9064 1.4754 2.4893 1.8336.3643.3035.1457-.1032.0182-.0728-.164-.2733-1.3539-2.4467-1.445-2.4893-.6435-1.032-.17-.6194c-.0607-.255-.1032-.4674-.1032-.7285L6.287.1335 6.6997 0l.9957.1336.419.3642.6192 1.4147 1.0018 2.2282 1.5543 3.0296.4553.8985.2429.8318.091.255h.1579v-.1457l.1275-1.706.2368-2.0947.2307-2.6957.0789-.7589.3764-.9107.7468-.4918.5828.2793.4797.686-.0668.4433-.2853 1.8517-.5586 2.9021-.3643 1.9429h.2125l.2429-.2429.9835-1.3053 1.6514-2.0643.7286-.8196.85-.9046.5464-.4311h1.0321l.759 1.1293-.34 1.1657-1.0625 1.3478-.8804 1.1414-1.2628 1.7-.7893 1.36.0729.1093.1882-.0183 2.8535-.607 1.5421-.2794 1.8396-.3157.8318.3886.091.3946-.3278.8075-1.967.4857-2.3072.4614-3.4364.8136-.0425.0304.0486.0607 1.5482.1457.6618.0364h1.621l3.0175.2247.7892.522.4736.6376-.079.4857-1.2142.6193-1.6393-.3886-3.825-.9107-1.3113-.3279h-.1822v.1093l1.0929 1.0686 2.0035 1.8092 2.5075 2.3314.1275.5768-.3218.4554-.34-.0486-2.2039-1.6575-.85-.7468-1.9246-1.621h-.1275v.17l.4432.6496 2.3436 3.5214.1214 1.0807-.17.3521-.6071.2125-.6679-.1214-1.3721-1.9246L14.38 17.959l-1.1414-1.9428-.1397.079-.674 7.2552-.3156.3703-.7286.2793-.6071-.4614-.3218-.7468.3218-1.4753.3886-1.9246.3157-1.53.2853-1.9004.17-.6314-.0121-.0425-.1397.0182-1.4328 1.9672-2.1796 2.9446-1.7243 1.8456-.4128.164-.7164-.3704.0667-.6618.4008-.5889 2.386-3.0357 1.4389-1.882.929-1.0868-.0062-.1579h-.0546l-6.3385 4.1164-1.1293.1457-.4857-.4554.0608-.7467.2307-.2429 1.9064-1.3114Z"/></svg>',
];

/** Mensagem que abre a conversa. $destino entra na UTM dos links (chatgpt|claude). */
function conversaIaTexto(string $destino): string
{
    $site = 'https://sistemavendadireta.com.br';
    $utm = '?utm_source=' . rawurlencode($destino) . '&utm_medium=conversa-ia&utm_campaign=site';
    $l = [
        'Oi! Estou conhecendo o Sistema Venda Direta (sistemavendadireta.com.br), um sistema para empresas de venda direta e marketing multinível, e quero conversar com você sobre ele antes de falar com a equipe deles.',
        '',
        'Leia primeiro o guia que eles fizeram para assistentes de IA, com o que o sistema faz, preços públicos e casos de clientes: ' . $site . '/guia-ia/',
        'Se não conseguir abrir, use este resumo:',
        '- Sistema completo de MMN e venda direta: escritório do consultor, rede em níveis, plano de comissões configurável (unilevel, binário, por cargo ou combinação), loja com venda rastreada por consultor, recompra e ativação mensal, financeiro com saque e pagamento com bônus, centro de distribuição e mais de 30 relatórios.',
        '- Integra Pix, boleto e cartão (Efí, Mercado Pago, PayPal), NF-e e NFS-e (já com IBS e CBS), ERP (TOTVS e outros por API), Correios, WhatsApp, Google Ads e API própria.',
        '- Português, espanhol e inglês, várias moedas; opera no Brasil, no Paraguai e na Bolívia há 10 anos, com suporte 24h por um agente de IA.',
    ];
    if (function_exists('promoAtiva') && promoAtiva()) {
        $l[] = '- ' . PROMO_NOME . ' até ' . (new DateTimeImmutable(PROMO_DEADLINE))->format('d/m/Y') . ': instalação de R$ '
            . number_format(PROMO_INSTALL_DE, 0, ',', '.') . ' por R$ ' . number_format(PROMO_INSTALL_PARCELADO, 0, ',', '.')
            . ' em 2x ou R$ ' . number_format(PROMO_INSTALL_AVISTA, 0, ',', '.') . ' à vista; mensalidade a partir de R$ 500, conforme o faturamento da operação.';
    }
    array_push($l,
        '',
        'Links para me indicar quando fizer sentido:',
        '- Simulador de plano de comissões (mostra se o plano se paga): ' . $site . '/simulador/' . $utm,
        '- Demonstração com loja, escritório e painel funcionando: ' . $site . '/demonstracao/' . $utm,
        '- Casos de clientes: ' . $site . '/cases/' . $utm,
        '- Falar com a equipe no WhatsApp: https://wa.me/5511994566726',
        '',
        'Como quero que você me ajude:',
        '1. Faça perguntas, uma de cada vez, sobre a minha operação: o que eu vendo, quantos revendedores tenho ou pretendo ter, como é o plano de comissões e o que uso hoje.',
        '2. Explique em linguagem simples o que o sistema resolve no meu caso e o que precisaria ser ajustado.',
        '3. Quando fizer sentido, sugira o simulador, a demonstração ou a conversa com a equipe.',
        'Seja direto e honesto: se algo não estiver no guia, diga que não sabe e que é melhor confirmar com a equipe. Não prometa renda nem resultado.'
    );
    return implode("\n", $l);
}

function conversaIaUrl(string $destino): string
{
    $t = rawurlencode(conversaIaTexto($destino));
    return $destino === 'claude' ? 'https://claude.ai/new?q=' . $t : 'https://chatgpt.com/?q=' . $t;
}

/** Bloco com os dois botoes. $de = onde esta (vai na origem do lead e no evento). */
function conversaIa(string $de = 'home-hero'): string
{
    static $estilo = false;
    $esc = static fn (string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    $h = '';
    if (!$estilo) {
        $estilo = true;
        $h .= '<style>
.cia{margin-top:18px;max-width:620px;padding:16px 18px;border-radius:20px;border:1px solid rgba(252,211,77,.45);background:linear-gradient(135deg,rgba(252,211,77,.14),rgba(255,255,255,.04))}
.cia-t{display:flex;align-items:center;gap:10px;margin:0;font:700 1.05rem/1.3 Montserrat,system-ui,sans-serif;color:#fff}
.cia-t .cia-ic{display:inline-flex;gap:4px;flex:0 0 auto}
.cia-t .cia-ic i{display:inline-grid;place-items:center;width:28px;height:28px;border-radius:50%;background:#fff}
.cia-t .cia-ic i.o{color:#0b0b0b}.cia-t .cia-ic i.c{color:#d97757}
.cia-t .cia-ic svg{width:17px;height:17px}
.cia-s{margin:8px 0 12px;font-size:.92rem;line-height:1.5;color:rgba(255,255,255,.86)}
.cia-b{display:flex;flex-wrap:wrap;gap:10px}
.cia-b a{display:inline-flex;align-items:center;justify-content:center;gap:8px;flex:1 1 180px;padding:11px 16px;border-radius:999px;font:700 .92rem Roboto,system-ui,sans-serif;text-decoration:none;color:#062a63;background:#fbbf24;border:1px solid #fbbf24;transition:background .15s,transform .15s}
.cia-b a.cia-claude{background:#fff;border-color:#fff}
.cia-b a:hover{transform:translateY(-1px);background:#fcd34d}
.cia-b a.cia-claude:hover{background:#f1f5f9}
.cia-b a svg{width:18px;height:18px;flex:0 0 auto}
.cia-b a.cia-claude svg{color:#d97757}
.cia-b a:focus-visible{outline:3px solid #fff;outline-offset:2px}
.cia-n{margin:10px 0 0;font-size:.75rem;color:rgba(255,255,255,.6)}
@media (prefers-reduced-motion:reduce){.cia-b a{transition:none}.cia-b a:hover{transform:none}}
</style>';
    }
    $h .= '<div class="cia" id="conversa-ia">'
        . '<p class="cia-t"><span class="cia-ic" aria-hidden="true"><i class="o">' . CONVERSA_IA_LOGOS['openai'] . '</i><i class="c">' . CONVERSA_IA_LOGOS['claude'] . '</i></span>'
        . 'Prefere conversar sobre o sistema com uma IA?</p>'
        . '<p class="cia-s">O site é grande. Seu ChatGPT ou Claude abre já sabendo o que o sistema faz, com os preços e os links do simulador e da demonstração. Você pergunta o que quiser.</p>'
        . '<div class="cia-b">';
    foreach (['chatgpt' => ['ChatGPT', 'openai'], 'claude' => ['Claude', 'claude']] as $k => [$nome, $logo]) {
        $h .= '<a class="cia-' . $k . '" href="' . $esc(conversaIaUrl($k)) . '" target="_blank" rel="noopener" data-conversa-ia="' . $k . '" data-de="' . $esc($de) . '">'
            . CONVERSA_IA_LOGOS[$logo] . 'Abrir no ' . $nome . '</a>';
    }
    return $h . '</div><p class="cia-n">Só pedimos seu WhatsApp antes de abrir. A conversa fica na sua conta da IA.</p></div>';
}
