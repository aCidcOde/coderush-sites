<?php
/*
[Proximos passos — fila de follow-up do comercial]
@since 2026-12-03
Usuario: "quantas vezes o cara voltou, ai talvez a gente comecar a pensar em mandar
e-mail [...] daqui a tantos dias, se o lead nao caminhou, a gente mandar mensagem.
Vamos montar essa camada de estrategia".

Fila calculada de cada lead ativo (novo, qualificado, reuniao), com a jornada de
inc/jornada.php:
  quente  — voltou ao site depois do cadastro nas ultimas 72 h (interesse vivo: chamar hoje)
  d1      — novo, ninguem falou ainda e o cadastro tem 1 dia ou mais
  d7      — novo/qualificado parado ha 7 dias ou mais (mensagem de "posso encerrar?")
Leads com mais de 30 dias parados saem da fila (vira decisao: perdido ou nao). Desde 15/12/2026
o automation/leads/follow-up.php leva pra etapa "frio" quem passa de 10 dias parado, entao a
fila so ve ate ai: "Esfriando" (7 dias) e o ultimo aviso antes da coluna Frios do funil.
Nada e enviado sozinho: o painel mostra a mensagem sugerida e o botao do WhatsApp; o
envio automatico (e-mail pra quem deixou e-mail) espera a cadencia ser aprovada.
"Parado" conta de status_em (gravado quando a etapa muda no painel, desde 03/12);
lead mais antigo usa a data do cadastro.
*/

require_once __DIR__ . '/jornada.php';

const PASSOS_NIVEIS = [
    'quente' => ['Voltou ao site', 'chamar hoje'],
    'd1' => ['Ninguém falou ainda', 'primeiro contato'],
    'd7' => ['Esfriando', 'última tentativa'],
];

function passosPrimeiroNome(string $nome): string
{
    $n = trim(preg_replace('/\s+/', ' ', $nome) ?? '');
    if ($n === '' || stripos($n, 'nao informado') === 0 || stripos($n, 'não informado') === 0 || preg_match('/\d|@/', $n)) {
        return '';
    }
    $p = explode(' ', $n)[0];
    return mb_convert_case(mb_strtolower($p), MB_CASE_TITLE);
}

/** Porta por onde a pessoa entrou (o cadastro grava em "servico"). */
function passosPorta(array $lead): string
{
    $sv = (string) ($lead['servico'] ?? '');
    if (stripos($sv, 'Simulador') === 0) {
        return 'simulador';
    }
    if (stripos($sv, 'Demonstra') === 0) {
        return 'demo';
    }
    if (stripos($sv, 'IA ') === 0) {
        return 'ia';
    }
    return stripos($sv, 'WhatsApp') === 0 || ($lead['status'] ?? '') === 'zap' ? 'whatsapp' : 'form';
}

/** wa.me do lead (DDD sem 55 ganha o 55). */
function passosWhats(array $lead, string $texto): string
{
    $d = preg_replace('/\D+/', '', (string) ($lead['telefone_digits'] ?? $lead['telefone'] ?? '')) ?? '';
    $d = ltrim($d, '0');
    if (strlen($d) === 10 || strlen($d) === 11) {
        $d = '55' . $d;
    }
    return strlen($d) >= 12 ? 'https://wa.me/' . $d . '?text=' . rawurlencode($texto) : '';
}

/**
 * Mensagem sugerida. Tom do site: consultivo, leve, sem pressao — e sem contar pra
 * pessoa que ela foi observada ("vi que voce voltou 3 vezes" assusta). Fala do que
 * ELA fez com a gente de forma explicita (abriu a demonstracao, montou um plano).
 */
function passosMensagem(string $nivel, array $lead, ?array $jr): string
{
    $nome = passosPrimeiroNome((string) ($lead['nome'] ?? ''));
    $oi = 'Oi' . ($nome !== '' ? ' ' . $nome : '') . ', tudo bem? Aqui é da Sistema Venda Direta.';
    $porta = passosPorta($lead);
    $simulou = $jr && (isset($jr['marcos']['viu o resultado do simulador guiado']) || isset($jr['marcos']['montou plano no simulador avançado']));
    if ($nivel === 'd7') {
        return $oi . ' Passando pra saber se ainda faz sentido a gente conversar sobre o sistema pra sua operação. '
            . 'Se agora não for o momento, sem problema — me avisa que eu encerro por aqui e fico à disposição.';
    }
    if ($porta === 'simulador' || $simulou) {
        return $oi . ' Você montou um plano no nosso simulador — quer que a gente revise junto? '
            . 'Em 15 minutos dá pra ver se o plano se paga e o que o sistema precisa ter pra rodar ele.';
    }
    if ($porta === 'ia') {
        return $oi . ' Você abriu uma conversa com IA sobre o nosso sistema — ficou alguma dúvida que eu possa responder? '
            . 'Se quiser, te mostro o sistema funcionando em 15 minutos.';
    }
    if ($porta === 'demo') {
        return $oi . ' Você abriu a nossa demonstração — conseguiu ver o escritório do consultor e o painel da empresa? '
            . 'Se quiser, te mostro em 15 minutos com o plano de comissões da sua empresa.';
    }
    return $oi . ' Você falou com a gente pelo site — como posso ajudar? '
        . 'Me conta um pouco da operação (quantos consultores, como é o plano hoje) que eu já te direciono.';
}

/**
 * Proximo passo de um lead, ou null se nao precisa de nada agora.
 * $jr: jornadaResumo() do lead (pode ser null — lead de antes da jornada).
 */
function proximoPasso(array $lead, ?array $jr, ?int $agora = null): ?array
{
    $agora = $agora ?? time();
    $status = (string) ($lead['status'] ?? '');
    // "zap" (clique antigo no WhatsApp, antes do cadastro de 23/11) fica fora: a conversa ja foi por la
    // 15/12/2026: frio e perdido so entram se voltarem ao site depois de encerrados ("ou caso ele volte")
    $encerrado = in_array($status, ['frio', 'perdido'], true);
    if (!in_array($status, ['novo', 'qualificado', 'demo'], true) && !$encerrado) {
        return null;
    }
    $cadastro = (int) strtotime((string) $lead['created_at']);
    $desde = !empty($lead['status_em']) ? (int) strtotime((string) $lead['status_em']) : $cadastro;
    $parado = (int) floor(($agora - $desde) / 86400);
    $marco = $encerrado ? max($cadastro, $desde) : $cadastro;

    // voltou ao site depois do cadastro, nas ultimas 72 h
    if ($jr && $jr['depois'] > 0) {
        $volta = null;
        foreach (array_reverse($jr['lista']) as $v) {
            if ($v['inicio'] > $marco + 120) {
                $volta = $v;
                break;
            }
        }
        if ($volta && $agora - $volta['inicio'] <= 72 * 3600) {
            $fez = array_values(array_unique(array_map(static fn ($ev) => JORNADA_MARCOS[$ev['nome']], $volta['eventos'])));
            $motivo = ($encerrado ? 'Estava ' . ($status === 'frio' ? 'frio' : 'perdido') . ' e voltou' : 'Voltou')
                . ' ao site em ' . jornadaQuando($volta['inicio'])
                . ($jr['depois'] > 1 ? ' (' . $jr['depois'] . 'ª volta)' : '')
                . ($volta['paginas'] ? ': ' . implode(' → ', array_slice(array_values(array_unique($volta['paginas'])), 0, 4)) : '')
                . ($fez ? ' — ' . implode(', ', $fez) : '') . '.';
            return ['nivel' => 'quente', 'motivo' => $motivo,
                    'msg' => passosMensagem($status === 'novo' ? 'd1' : 'quente', $lead, $jr), 'dias' => $parado];
        }
    }
    if ($encerrado || $parado > 30 || $status === 'demo') {
        return null;
    }
    if ($parado >= 7 && in_array($status, ['novo', 'qualificado'], true)) {
        return ['nivel' => 'd7', 'motivo' => 'Parado há ' . $parado . ' dias' . ($status === 'qualificado' ? ' como qualificado' : ' sem conversa') . '.',
                'msg' => passosMensagem('d7', $lead, $jr), 'dias' => $parado];
    }
    if ($parado >= 1 && $status === 'novo') {
        return ['nivel' => 'd1', 'motivo' => 'Cadastrou há ' . $parado . ($parado === 1 ? ' dia' : ' dias') . ' e ainda está como novo.',
                'msg' => passosMensagem('d1', $lead, $jr), 'dias' => $parado];
    }
    return null;
}
