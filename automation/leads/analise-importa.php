<?php
/*
[Analise diaria de leads — grava a analise do Claude no lead e avisa o comercial]
@since 2026-12-03
Le do stdin o JSON que o Claude devolveu (automation/leads/claude-diario.sh), confere
cada id contra os leads ativos, grava ia_analise / ia_temperatura / ia_passo / ia_em
(o modal do painel mostra) e manda pro e-mail que recebe os leads o resumo do dia,
com nome e WhatsApp juntados AQUI (o Claude nunca viu dado pessoal).
Roda no container como uid 82.
  --sem-email     so grava
  --falha=<msg>   avisa a equipe que a analise de hoje nao saiu
*/
declare(strict_types=1);

const SITE = __DIR__ . '/../../sistemavendadireta';
const URL_SITE = 'https://sistemavendadireta.com.br';
require_once SITE . '/inc/jornada.php';
require_once SITE . '/inc/proximos-passos.php';
require_once SITE . '/inc/email-svd.php';
date_default_timezone_set('America/Sao_Paulo');

$args = getopt('', ['sem-email', 'falha:']);
if (isset($args['falha'])) {
    $ok = svdEnviarEmail(svdEmailEquipe(), '[SVD] Análise diária dos leads não saiu hoje',
        "A análise automática dos leads de hoje falhou:\n\n" . mb_substr((string) $args['falha'], 0, 800)
        . "\n\nO painel continua com a análise anterior. Log em /var/log/leads-claude/ no servidor.", null, null, [], $erro, 'Painel SVD');
    echo $ok ? "aviso de falha enviado\n" : "aviso de falha nao saiu: $erro\n";
    exit(0);
}

$j = json_decode((string) stream_get_contents(STDIN), true);
if (!is_array($j) || !isset($j['leads']) || !is_array($j['leads'])) {
    fwrite(STDERR, "JSON invalido\n");
    exit(1);
}
$L = new PDO('sqlite:' . SITE . '/storage/leads.sqlite');
$L->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$L->setAttribute(PDO::ATTR_TIMEOUT, 5);
$cols = array_column($L->query('PRAGMA table_info(leads)')->fetchAll(PDO::FETCH_ASSOC), 'name');
foreach (['ia_analise', 'ia_temperatura', 'ia_passo', 'ia_em', 'ia_prioridade'] as $c) {
    if (!in_array($c, $cols, true)) {
        $L->exec("ALTER TABLE leads ADD COLUMN $c TEXT");
    }
}
$ativos = [];
foreach ($L->query('SELECT * FROM leads WHERE status IN ("novo","qualificado","demo")') as $r) {
    $ativos[(int) $r['id']] = $r;
}
$limpa = static fn ($v, int $max): string => mb_substr(trim(preg_replace('/\s+/', ' ', strip_tags((string) $v)) ?? ''), 0, $max);
$agora = date('c');
$itens = [];
$up = $L->prepare('UPDATE leads SET ia_analise = ?, ia_temperatura = ?, ia_passo = ?, ia_prioridade = ?, ia_em = ? WHERE id = ?');
foreach ($j['leads'] as $a) {
    $id = (int) ($a['id'] ?? 0);
    if (!isset($ativos[$id])) {
        continue; // id que nao e lead ativo: ignora (nao confia no que veio)
    }
    $temp = in_array($a['temperatura'] ?? '', ['quente', 'morno', 'frio'], true) ? $a['temperatura'] : 'morno';
    $prio = max(1, min(5, (int) ($a['prioridade'] ?? 3)));
    $analise = $limpa($a['analise'] ?? '', 700);
    $passo = $limpa($a['proximo_passo'] ?? '', 300);
    if ($analise === '') {
        continue;
    }
    $up->execute([$analise, $temp, $passo, (string) $prio, $agora, $id]);
    $itens[] = ['lead' => $ativos[$id], 'temp' => $temp, 'prio' => $prio, 'analise' => $analise, 'passo' => $passo];
}
$resumo = $limpa($j['resumo_do_dia'] ?? '', 1200);
echo count($itens) . " analises gravadas\n";
if (isset($args['sem-email']) || !$itens) {
    exit(0);
}

usort($itens, static fn ($a, $b) => $b['prio'] <=> $a['prio']);
$quentes = count(array_filter($itens, static fn ($i) => $i['temp'] === 'quente'));
$assunto = '[SVD] Leads de hoje: ' . count($itens) . ' ativo' . (count($itens) === 1 ? '' : 's')
    . ($quentes ? ', ' . $quentes . ' quente' . ($quentes === 1 ? '' : 's') : '');
$l = ['Resumo do dia (análise do Claude, sem dado pessoal):', $resumo, '', 'Por prioridade:', ''];
foreach ($itens as $n => $i) {
    $lead = $i['lead'];
    $nome = trim((string) $lead['nome']);
    $nome = $nome === '' || stripos($nome, 'nao informado') === 0 ? 'Lead sem nome' : mb_convert_case(mb_strtolower($nome), MB_CASE_TITLE);
    $wa = passosWhats($lead, '');
    $l[] = ($n + 1) . ') ' . $nome . (!empty($lead['telefone']) ? ' — ' . $lead['telefone'] : '') . ' — ' . strtoupper($i['temp'])
        . ' — ' . (['novo' => 'novo', 'qualificado' => 'qualificado', 'demo' => 'reunião'][$lead['status']] ?? $lead['status']);
    $l[] = '   ' . $i['analise'];
    if ($i['passo'] !== '') {
        $l[] = '   Próximo passo: ' . $i['passo'];
    }
    if ($wa !== '') {
        $l[] = '   WhatsApp: ' . $wa;
    }
    $l[] = '   Painel: ' . URL_SITE . '/painel-leads/?aba=funil#lead-' . (int) $lead['id'];
    $l[] = '';
}
$l[] = '(Todo dia de manhã. A análise também fica no modal de cada lead no painel.)';
$erro = null;
$ok = svdEnviarEmail(svdEmailEquipe(), $assunto, implode("\n", $l), null, null, [], $erro, 'Painel SVD');
echo $ok ? "resumo enviado\n" : "resumo NAO saiu: $erro\n";
