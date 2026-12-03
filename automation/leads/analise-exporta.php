<?php
/*
[Analise diaria de leads — exporta o comportamento dos leads ativos pro Claude]
@since 2026-12-03
Usuario: "poe uma breve analise de IA, ai voce faz um loop pra todo dia ler o
comportamento do cliente e nos avisar". Roda no container como uid 82 e imprime JSON
no stdout (automation/leads/claude-diario.sh). SEM dado pessoal: nem nome, nem
telefone, nem e-mail, nem a mensagem livre — so o id do lead e o comportamento.
Quem junta o nome de volta e o analise-importa.php, aqui no servidor.
*/
declare(strict_types=1);

const SITE = __DIR__ . '/../../sistemavendadireta';
require_once SITE . '/inc/jornada.php';
require_once SITE . '/inc/proximos-passos.php';
date_default_timezone_set('America/Sao_Paulo');

$L = new PDO('sqlite:' . SITE . '/storage/leads.sqlite');
$L->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$cols = array_column($L->query('PRAGMA table_info(leads)')->fetchAll(PDO::FETCH_ASSOC), 'name');
$temEnvios = (bool) $L->query("SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = 'followup_envios'")->fetchColumn();
$agora = time();

$leads = $L->query('SELECT * FROM leads WHERE status IN ("novo","qualificado","demo") AND created_at >= datetime("now", "-60 days") ORDER BY id')
           ->fetchAll(PDO::FETCH_ASSOC);
$saida = [];
foreach ($leads as $lead) {
    $id = (int) $lead['id'];
    $vids = array_merge([(string) ($lead['visitante'] ?? '')], jornadaVidsVinculados([$id]));
    $jr = jornadaResumo($vids, (string) $lead['created_at']);
    $cad = (int) strtotime((string) $lead['created_at']);
    $desde = !empty($lead['status_em']) ? (int) strtotime((string) $lead['status_em']) : $cad;
    $item = [
        'id' => $id,
        'etapa' => ['novo' => 'novo (ninguém marcou contato)', 'qualificado' => 'qualificado (já conversaram)', 'demo' => 'reunião agendada'][$lead['status']],
        'porta' => ['simulador' => 'simulador', 'demo' => 'demonstração', 'whatsapp' => 'WhatsApp', 'ia' => 'conversa com IA sobre o site', 'form' => 'formulário'][passosPorta($lead)],
        'cadastro' => date('d/m H:i', $cad),
        'dias_desde_cadastro' => (int) floor(($agora - $cad) / 86400),
        'dias_na_etapa' => (int) floor(($agora - $desde) / 86400),
        'tem_email' => !empty($lead['email']),
        'campanha' => (string) ($lead['utm_campaign'] ?? ''),
        'origem_cadastro' => trim((string) ($lead['utm_source'] ?? '') . ' ' . (string) ($lead['utm_medium'] ?? '')),
        'faixa_simulada' => (string) ($lead['sim_faturamento'] ?? ''),
        'descadastrou_email' => !empty($lead['optout_em']),
    ];
    if ($jr) {
        $item['jornada'] = [
            'visitas' => $jr['visitas'], 'dias_distintos' => $jr['dias'], 'voltas_depois_do_cadastro' => $jr['depois'],
            'paginas_vistas' => $jr['paginas'], 'minutos_no_site' => round($jr['tempo'] / 60, 1),
            'primeira_visita' => date('d/m H:i', $jr['primeira']), 'ultima_atividade' => date('d/m H:i', $jr['ultima']),
            'origem_primeira_visita' => $jr['origem'], 'entrou_por' => $jr['entrada'],
            'visitas_detalhe' => array_map(static fn ($v) => [
                'quando' => date('d/m H:i', $v['inicio']), 'origem' => $v['origem'], 'aparelho' => $v['tela'],
                'minutos' => round($v['seg'] / 60, 1), 'paginas' => array_slice($v['paginas'], 0, 12),
                'acoes' => array_values(array_unique(array_map(static fn ($ev) => JORNADA_MARCOS[$ev['nome']], $v['eventos']))),
                'depois_do_cadastro' => $v['inicio'] > $cad + 120,
            ], array_slice($jr['lista'], -8)),
        ];
    } else {
        $item['jornada'] = null; // cadastro anterior a 03/12 ou aparelho sem cookie
    }
    $evs = array_values(array_filter((array) json_decode((string) ($lead['eventos'] ?? ''), true), static fn ($e) => is_array($e) && isset($e['tipo'])));
    $item['acoes_no_simulador'] = array_map(static fn ($e) => ['quando' => date('d/m H:i', (int) strtotime((string) ($e['em'] ?? ''))),
        'tipo' => (string) $e['tipo'], 'destino' => (string) ($e['destino'] ?? '')], array_slice($evs, -6));
    $item['emails'] = [];
    if ($temEnvios) {
        $st = $L->prepare('SELECT * FROM followup_envios WHERE lead_id = ? ORDER BY id');
        $st->execute([$id]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $e) {
            $item['emails'][] = $e['tipo'] === 'alerta_volta'
                ? ['tipo' => 'aviso de volta enviado ao comercial', 'quando' => date('d/m H:i', (int) strtotime((string) $e['em']))]
                : ['tipo' => 'e-mail ' . strtoupper(str_replace('d', 'D+', (string) $e['chave'])), 'quando' => date('d/m H:i', (int) strtotime((string) $e['em'])),
                   'status' => (string) $e['status'], 'abriu' => !empty($e['aberto_em']), 'clicou' => !empty($e['clique_em']),
                   'clicou_em' => !empty($e['clique_url']) ? preg_replace('#\?.*$#', '', (string) $e['clique_url']) : ''];
        }
    }
    if (in_array('ia_analise', $cols, true) && !empty($lead['ia_analise'])) {
        $item['analise_anterior'] = ['quando' => date('d/m', (int) strtotime((string) $lead['ia_em'])), 'temperatura' => (string) $lead['ia_temperatura'],
                                     'texto' => (string) $lead['ia_analise']];
    }
    $saida[] = $item;
}

// contexto do site (aba Interesse): semana x anterior
$site = null;
$ga = @json_decode((string) @file_get_contents(SITE . '/storage/ga-stats.json'), true);
if (is_array($ga) && !empty($ga['sites'][0]['interesse']['grupos'])) {
    $g = $ga['sites'][0]['interesse']['grupos'];
    // so o que nao e inflado por robo: visita engajada e o que as pessoas fizeram
    $so = static fn ($x) => is_array($x) ? array_intersect_key($x, array_flip(['engajadas', 'interagiram', 'cadastro', 'lead'])) : null;
    $site = ['semana' => $so($g['d7'] ?? null), 'semana_anterior' => $so($g['ant7'] ?? null),
             'nota' => 'pessoas por semana (7 dias completos ate ontem): visitas engajadas (sem robo), pessoas que interagiram, que abriram cadastro e que viraram lead'];
}

// regras da operacao, pro Claude nao cobrar o que nao se aplica
$regras = [
    'sequencia_de_email' => 'D+1, D+4 e D+10 saem so pra lead em "novo" com e-mail, cadastrado a partir de 03/12/2026, em dia util das 9h as 18h; qualificado e reuniao nao recebem; para quando a etapa muda ou a pessoa se descadastra',
    'aviso_de_volta' => 'quando um lead ativo volta ao site, o comercial recebe e-mail na hora',
    'jornada' => 'o percurso no site e gravado desde 03/12/2026; lead anterior tem jornada null',
    'etapas' => 'novo = ninguem marcou contato no painel; qualificado = ja conversaram; reuniao = demonstracao/reuniao agendada',
];
echo json_encode(['hoje' => date('d/m/Y H:i'), 'regras' => $regras, 'leads_ativos' => $saida, 'site' => $site],
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT), "\n";
