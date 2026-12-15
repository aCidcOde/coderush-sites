<?php
/*
[Textos do follow-up do SVD — e-mails da sequencia e alerta pro comercial]
@since 2026-12-03
Tom do site: consultivo, leve, educativo, sem pressao (feedback_blog_content_tone).
Nunca contar pra pessoa o que ela fez escondido ("vi que voce voltou 3 vezes");
so o que ela fez com a gente de forma explicita (abriu a demonstracao, o simulador).
Cases citados: so os publicos no site (MedPlant nunca). Mexeu em texto: gere a previa
(php follow-up.php --previa=<dir>) e mostre pro usuario antes de subir.
*/

/** Token do link "nao quero mais receber" (chave em storage/followup.key). */
function followupLinkSair(int $leadId): string
{
    return URL_SITE . '/descadastrar/?l=' . $leadId . '&t=' . svdTokenSair($leadId);
}

function followupWhats(string $texto): string
{
    return 'https://wa.me/' . SVD_WHATS . '?text=' . rawurlencode($texto);
}

/**
 * E-mail da sequencia. $etapa: d1 | d4 | d10. Devolve [assunto, texto puro, html].
 */
function followupEmail(string $etapa, array $lead, string $linkSair, ?int $envioId = null): array
{
    $nome = passosPrimeiroNome((string) ($lead['nome'] ?? ''));
    $oi = 'Oi' . ($nome !== '' ? ' ' . $nome : '') . ',';
    $porta = passosPorta($lead);
    $zap = followupWhats('Oi! Recebi o e-mail da Sistema Venda Direta e quero conversar.');
    $botoes = [];

    if ($etapa === 'd1' && $porta === 'simulador') {
        $assunto = 'Seu plano no simulador: quer revisar junto?';
        $paras = [
            'Você abriu o simulador de plano da Sistema Venda Direta. Um plano de comissões fica de pé quando três contas fecham: quanto o consultor ganha, quanto sobra para a empresa e o que o sistema precisa ter para pagar tudo certo.',
            'Se quiser, a gente revisa o seu plano junto, em 15 minutos e sem compromisso. É só responder este e-mail ou chamar no WhatsApp.',
        ];
        $botoes = [['Chamar no WhatsApp', $zap], ['Abrir o simulador', URL_SITE . '/simulador/']];
    } elseif ($etapa === 'd1' && $porta === 'demo') {
        $assunto = '3 telas que valem a pena na demonstração';
        $paras = [
            'Você abriu a demonstração da Sistema Venda Direta. Se ainda não deu tempo de olhar com calma, estas três telas mostram o que muda no dia a dia da operação:',
            ['o escritório do consultor: pontos do mês, título e quanto falta para a próxima meta;',
             'a rede em níveis: quem está ativo e quem ficou sem plano;',
             'a composição dos bônus: de onde vem cada real que o consultor recebe.'],
            'Quer ver tudo isso com o plano de comissões da sua empresa? Em 15 minutos a gente mostra.',
        ];
        $botoes = [['Chamar no WhatsApp', $zap], ['Abrir a demonstração', URL_SITE . '/demonstracao/']];
    } elseif ($etapa === 'd1' && $porta === 'ia') {
        $assunto = 'Ficou alguma dúvida da conversa com a IA?';
        $paras = [
            'Você abriu uma conversa com IA sobre a Sistema Venda Direta. A IA responde bem o que está no site, mas preço para o seu caso, prazo e migração do que você usa hoje quem confirma é a nossa equipe.',
            'Se quiser, responda este e-mail com a sua principal dúvida, ou veja o sistema funcionando na demonstração.',
        ];
        $botoes = [['Chamar no WhatsApp', $zap], ['Abrir a demonstração', URL_SITE . '/demonstracao/']];
    } elseif ($etapa === 'd1') {
        $assunto = 'Sobre a sua operação de venda direta';
        $paras = [
            'Você falou com a gente pelo site da Sistema Venda Direta. Se a conversa ainda não andou, o caminho mais rápido é este: responda este e-mail contando quantos consultores você tem (ou pretende ter) e como funciona o plano de comissões hoje.',
            'Com isso a gente já diz o que o sistema resolve de saída e o que precisaria ajustar para a sua regra.',
        ];
        $botoes = [['Chamar no WhatsApp', $zap], ['Ver como funciona', URL_SITE . '/sistema-mmn/']];
    } elseif ($etapa === 'd4') {
        $assunto = 'Como outras operações colocaram a rede no ar';
        $paras = [
            'Uma referência que costuma ajudar quem está escolhendo sistema: operações que já rodam na plataforma, com o que foi entregue em cada uma.',
            ['Henovar: assinatura de energia renovável e marketplace na mesma rede, com plano de carreira em 12 níveis;',
             'New Professional\'s: operação no Paraguai em três idiomas, com preço em guarani;',
             'Velaro: atacado para lojistas, com catálogo e preço liberados só depois que o revendedor é aprovado.'],
            'Se quiser testar o seu plano antes de conversar, o simulador mostra em poucos minutos se a conta fecha.',
        ];
        $botoes = [['Ver os cases', URL_SITE . '/cases/'], ['Abrir o simulador', URL_SITE . '/simulador/']];
    } else {
        $assunto = 'Posso encerrar por aqui?';
        $paras = [
            'Como a gente não conseguiu conversar, este é o último e-mail sobre o assunto. Não quero lotar a sua caixa.',
            'Se em algum momento fizer sentido rever o sistema da sua operação de venda direta, é só responder esta mensagem ou chamar no WhatsApp. A gente retoma de onde parou.',
        ];
        $botoes = [['Chamar no WhatsApp', $zap]];
    }

    // 03/12/2026: abertura (pixel) e clique (redirect gravado) — o painel mostra se leu.
    // Link pro site leva UTM de e-mail (trafego externo: o GA4 e a jornada mostram
    // "voltou pelo e-mail"). Sem $envioId (previa), link direto.
    if ($envioId) {
        foreach ($botoes as $i => [$rot, $url]) {
            if (strpos($url, URL_SITE) === 0) {
                $url .= (strpos($url, '?') === false ? '?' : '&') . 'utm_source=email&utm_medium=followup&utm_campaign=' . $etapa;
            }
            $botoes[$i][1] = URL_SITE . '/e/c.php?i=' . $envioId . '&u=' . rawurlencode($url) . '&t=' . svdTokenEnvio($envioId, $url);
        }
    }
    $quando = !empty($lead['created_at']) ? ' em ' . jornadaQuando((int) strtotime((string) $lead['created_at'])) : '';
    $rodape = 'Você recebeu este e-mail porque se cadastrou no site sistemavendadireta.com.br' . $quando . '.';

    // texto puro
    $t = [$oi, ''];
    foreach ($paras as $p) {
        $t[] = is_array($p) ? implode("\n", array_map(static fn ($i) => '• ' . $i, $p)) : $p;
        $t[] = '';
    }
    foreach ($botoes as [$rot, $url]) {
        $t[] = $rot . ': ' . $url;
    }
    $t = array_merge($t, ['', 'Abraço,', 'Equipe Sistema Venda Direta', '', '--', $rodape, 'Não quer mais receber? ' . $linkSair]);
    $texto = implode("\n", $t);

    // html (tabela + estilo inline: cliente de e-mail ignora <style>)
    $e = static fn (string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    $corpo = '<p style="margin:0 0 16px">' . $e($oi) . '</p>';
    foreach ($paras as $p) {
        $corpo .= is_array($p)
            ? '<ul style="margin:0 0 16px;padding-left:20px">' . implode('', array_map(static fn ($i) => '<li style="margin:0 0 6px">' . $e($i) . '</li>', $p)) . '</ul>'
            : '<p style="margin:0 0 16px">' . $e($p) . '</p>';
    }
    $bt = '';
    foreach ($botoes as $i => [$rot, $url]) {
        $bt .= $i === 0
            ? '<a href="' . $e($url) . '" style="display:inline-block;margin:0 8px 8px 0;padding:11px 18px;border-radius:999px;background:#0b3a8c;color:#ffffff;font-weight:700;text-decoration:none">' . $e($rot) . '</a>'
            : '<a href="' . $e($url) . '" style="display:inline-block;margin:0 8px 8px 0;padding:10px 17px;border-radius:999px;border:1px solid #0b3a8c;color:#0b3a8c;font-weight:700;text-decoration:none">' . $e($rot) . '</a>';
    }
    $html = '<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . $e($assunto) . '</title></head>'
        . '<body style="margin:0;padding:0;background:#eef2f8">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#eef2f8"><tr><td align="center" style="padding:24px 12px">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:14px">'
        . '<tr><td style="padding:22px 26px 0;font:700 15px Arial,Helvetica,sans-serif;color:#0b3a8c">&lt;sistema&gt; venda direta</td></tr>'
        . '<tr><td style="padding:16px 26px 8px;font:15px/1.6 Arial,Helvetica,sans-serif;color:#1d2b44">' . $corpo
        . '<div style="margin:6px 0 18px">' . $bt . '</div>'
        . '<p style="margin:0">Abraço,<br>Equipe Sistema Venda Direta</p></td></tr>'
        . '<tr><td style="padding:18px 26px 22px;font:12px/1.5 Arial,Helvetica,sans-serif;color:#7a869a;border-top:1px solid #e6eaf1">'
        . $e($rodape) . ' <a href="' . $e($linkSair) . '" style="color:#7a869a">Não quero mais receber</a>.</td></tr>'
        . '</table>'
        . ($envioId ? '<img src="' . $e(URL_SITE . '/e/a.php?i=' . $envioId . '&t=' . svdTokenEnvio($envioId)) . '" width="1" height="1" alt="" style="display:block;border:0;width:1px;height:1px">' : '')
        . '</td></tr></table></body></html>';
    return [$assunto, $texto, $html];
}

/** Alerta pro comercial: o lead voltou ao site. Devolve [assunto, corpo]. */
function alertaVolta(array $lead, array $jr, array $volta): array
{
    $nome = trim((string) ($lead['nome'] ?? ''));
    $nome = $nome === '' || stripos($nome, 'nao informado') === 0 ? 'Lead sem nome' : mb_convert_case(mb_strtolower($nome), MB_CASE_TITLE);
    $fez = array_values(array_unique(array_map(static fn ($ev) => JORNADA_MARCOS[$ev['nome']], $volta['eventos'])));
    $paginas = array_values(array_unique($volta['paginas']));
    $etapa = ['novo' => 'novo (ninguém marcou contato)', 'qualificado' => 'qualificado', 'demo' => 'reunião agendada',
              'frio' => 'frio (tinha passado 10 dias parado; vale reaquecer no painel)',
              'perdido' => 'perdido (voltou depois de encerrado; vale reabrir no painel)'][$lead['status']] ?? (string) $lead['status'];
    $passo = proximoPasso($lead, $jr);
    $msg = $passo['msg'] ?? passosMensagem(in_array($lead['status'], ['frio', 'perdido'], true) ? 'quente' : 'd1', $lead, $jr);
    $wa = passosWhats($lead, $msg);
    $assunto = '[SVD] ' . $nome . ' voltou ao site' . ($fez ? ' — ' . $fez[0] : ($paginas ? ' — ' . $paginas[0] : ''));
    $l = [
        $nome . ($lead['telefone'] ? ' (' . $lead['telefone'] . ')' : '') . ' voltou ao site em ' . jornadaQuando($volta['inicio'])
            . ' — ' . $jr['depois'] . 'ª visita depois do cadastro.',
        '',
        'Nesta visita: ' . ($volta['origem'] !== '' ? $volta['origem'] : 'origem não identificada')
            . ($volta['tela'] !== '' ? ', pelo ' . $volta['tela'] : '') . '.',
        $paginas ? 'Páginas: ' . implode(' → ', array_slice($paginas, 0, 8)) . '.' : '',
        $fez ? 'Fez: ' . implode(', ', $fez) . '.' : '',
        '',
        'Etapa no painel: ' . $etapa . '. Cadastro: ' . jornadaQuando((int) strtotime((string) $lead['created_at'])) . ' — ' . ($lead['servico'] ?? '') . '.',
        '',
        'Jornada completa:',
        jornadaTexto($jr),
        '',
        'Mensagem sugerida pro WhatsApp:',
        $msg,
        $wa !== '' ? 'Abrir no WhatsApp: ' . $wa : '',
        '',
        'Painel: ' . URL_SITE . '/painel-leads/?aba=funil',
        '(1 aviso por lead a cada 12 h. Quem voltou também aparece em "Próximos passos" no painel.)',
    ];
    return [$assunto, implode("\n", array_filter($l, static fn ($x) => $x !== null))];
}
