<?php
declare(strict_types=1);

/*
[Modulo Painel de Leads SVD — dashboard]
@Author: André Gomes ( @acidcode )
@since 2026-08-03
@updated 2026-08-03 (dashboard: icones, barras, efeitos, responsivo; GA so SVD, snapshot 3/3h)
Cockpit protegido por senha: leads do formulario, cliques de WhatsApp com ref,
receita registrada e estatisticas do GA4 (storage/ga-stats.json via cron no host).
Senha em LEADS_PANEL_PASSWORD no .env da raiz.
*/

session_start();

function envPassword(): string
{
    $path = __DIR__ . '/../../.env';
    if (!is_file($path)) {
        return '';
    }
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (str_starts_with(trim($line), 'LEADS_PANEL_PASSWORD=')) {
            return trim(trim(explode('=', $line, 2)[1]), "\"'");
        }
    }
    return '';
}

$expected = envPassword();
$authed = ($_SESSION['svd_leads_auth'] ?? false) === true;
$error = '';
$diasFiltro = (int) ($_GET['dias'] ?? 28);
if (!in_array($diasFiltro, [7, 28, 90], true)) { $diasFiltro = 28; }
$paginaSel = isset($_GET['pagina']) ? (string) $_GET['pagina'] : '';
$etapaSel = (string) ($_GET['etapa'] ?? '');

// Abas: cada assunto na sua tela, com o filtro que pertence a ela. Misturar
// periodo de audiencia com etapa do funil na mesma barra confundia a leitura.
const ABAS = ['visao' => 'Visão geral', 'interesse' => 'Interesse', 'trafego' => 'Tráfego', 'ads' => 'Investimento',
              'funil' => 'Funil de leads', 'encerrados' => 'Fechados e perdidos', 'historico' => 'Histórico'];
$aba = (string) ($_GET['aba'] ?? 'visao');
if (!array_key_exists($aba, ABAS)) { $aba = 'visao'; }
// 15/12/2026: fechados e perdidos sairam do funil (usuario: "remove as fileiras fecharam e
// perdidos [...] poe um novo menu pra colocar esse relatorio"). O card e o mesmo nas duas
// abas; a acao feita num card volta pra aba de onde veio.
$abaVolta = $aba === 'encerrados' ? 'encerrados' : 'funil';
require_once __DIR__ . '/../inc/lead-etapas.php';

/** URL da propria pagina preservando o estado relevante da aba. */
function abaUrl(string $aba, array $extra = []): string
{
    return '?' . http_build_query(array_filter(array_merge(['aba' => $aba], $extra),
        static fn ($v) => $v !== '' && $v !== null));
}

if (isset($_POST['senha'])) {
    if ($expected !== '' && hash_equals($expected, (string) $_POST['senha'])) {
        $_SESSION['svd_leads_auth'] = true;
        header('Location: ./', true, 303);
        exit;
    }
    sleep(1);
    $error = 'Senha incorreta.';
}

// LGPD (03/12/2026): pedido de exclusao do titular (/privacidade/, item 6). Apaga o lead,
// o historico de e-mails/alertas e o percurso no site (aparelho do cadastro + aparelhos
// ligados por clique em e-mail). Fica so o registro de que houve exclusao (id e data,
// sem dado pessoal) em storage/lgpd-exclusoes.log, pra prestar contas.
if ($authed && isset($_POST['apagar_lead']) && ($_POST['confirma'] ?? '') === 'APAGAR') {
    $leadId = (int) ($_POST['lead_id'] ?? 0);
    if ($leadId > 0) {
        try {
            require_once __DIR__ . '/../inc/jornada.php';
            $db = new PDO('sqlite:' . __DIR__ . '/../storage/leads.sqlite');
            $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $sel = $db->prepare('SELECT visitante FROM leads WHERE id = ?');
            $sel->execute([$leadId]);
            $vids = array_values(array_filter(array_merge([(string) $sel->fetchColumn()], jornadaVidsVinculados([$leadId])),
                static fn ($v) => jornadaVid($v) !== ''));
            $db->prepare('DELETE FROM leads WHERE id = ?')->execute([$leadId]);
            if ($db->query("SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = 'followup_envios'")->fetchColumn()) {
                $db->prepare('DELETE FROM followup_envios WHERE lead_id = ?')->execute([$leadId]);
            }
            $jp = jornadaPdo();
            if ($jp) {
                if ($vids) {
                    $in = implode(',', array_fill(0, count($vids), '?'));
                    $jp->prepare("DELETE FROM passos WHERE vid IN ($in)")->execute($vids);
                    $jp->prepare("DELETE FROM vinculos WHERE vid IN ($in)")->execute($vids);
                }
                $jp->prepare('DELETE FROM vinculos WHERE lead_id = ?')->execute([$leadId]);
            }
            @file_put_contents(__DIR__ . '/../storage/lgpd-exclusoes.log',
                sprintf("[%s] lead #%d excluido a pedido do titular (%d aparelho(s))\n", date('c'), $leadId, count($vids)), FILE_APPEND | LOCK_EX);
        } catch (Throwable $e) {
            @file_put_contents(__DIR__ . '/../storage/contact-errors.log', sprintf("[%s] exclusao LGPD falhou: %s\n", date('c'), $e->getMessage()), FILE_APPEND);
        }
    }
    header('Location: ./' . abaUrl($abaVolta, ['apagado' => 1]), true, 303);
    exit;
}

// Marcar estagio do lead: grava no sqlite e enfileira o evento pro GA4
// (o watcher no host e quem tem credencial e dispara via Measurement Protocol).
if ($authed && isset($_POST['marcar_lead'])) {
    $leadId = (int) ($_POST['lead_id'] ?? 0);
    $novo = (string) ($_POST['marcar_lead'] ?? '');
    $mapa = [
        'qualificado' => 'qualify_lead',
        'demo' => 'schedule_demo',
        'fechado' => 'purchase',
        'perdido' => null,
        'novo' => null,
        'reaquecer' => null, // 15/12/2026: tira do "frio" e volta pra etapa de onde esfriou
        // 16/12/2026: esfriar na mao. O vendedor contou quem nao responde (3, 4 mensagens
        // sem volta) e o usuario quis deixar aquecido so quem esta conversando, sem esperar os 10 dias.
        'frio' => null,
    ];
    $valorVenda = (float) str_replace(',', '.', (string) ($_POST['valor'] ?? 0));
    if ($leadId > 0 && array_key_exists($novo, $mapa)) {
        try {
            $db = new PDO('sqlite:' . __DIR__ . '/../storage/leads.sqlite');
            $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            // 03/12/2026: quando a etapa mudou — a fila "Proximos passos" conta "parado ha N dias" daqui
            if (!in_array('status_em', array_column($db->query('PRAGMA table_info(leads)')->fetchAll(PDO::FETCH_ASSOC), 'name'), true)) {
                $db->exec('ALTER TABLE leads ADD COLUMN status_em TEXT');
            }
            $temFrio = in_array('frio_de', array_column($db->query('PRAGMA table_info(leads)')->fetchAll(PDO::FETCH_ASSOC), 'name'), true);
            $sel = $db->prepare('SELECT ga_client_id, gclid, origem, status' . ($temFrio ? ', frio_de' : '') . ' FROM leads WHERE id = ?');
            $sel->execute([$leadId]);
            $lead = $sel->fetch(PDO::FETCH_ASSOC);
            $deFrio = $lead && $lead['status'] === 'frio' ? (string) ($lead['frio_de'] ?? '') : null;
            if ($novo === 'reaquecer') {
                $novo = in_array($deFrio, ['novo', 'zap', 'qualificado', 'demo'], true) ? $deFrio : 'novo';
            }
            // so esfria quem esta aberto; frio, fechado e perdido ficam como estao
            $esfriaValido = $lead && $temFrio && in_array($lead['status'], ['novo', 'zap', 'qualificado', 'demo'], true);
            if ($novo === 'frio' && !$esfriaValido) {
                throw new RuntimeException('esfriar so lead aberto');
            }
            $db->prepare('UPDATE leads SET status_em = ? WHERE id = ?')->execute([date('c'), $leadId]);
            if ($novo === 'fechado') {
                $db->prepare('UPDATE leads SET status = ?, closed_at = ?, close_value = ?, transaction_id = ? WHERE id = ?')
                   ->execute(['fechado', date('c'), $valorVenda, 'svd-' . $leadId . '-' . date('Ymd'), $leadId]);
            } else {
                $db->prepare('UPDATE leads SET status = ? WHERE id = ?')->execute([$novo, $leadId]);
            }
            if ($temFrio) {
                // frio_de guarda de onde esfriou, pro "Reaquecer" saber pra onde voltar
                $db->prepare('UPDATE leads SET frio_de = ? WHERE id = ?')
                   ->execute([$novo === 'frio' ? $lead['status'] : null, $leadId]);
            }
            if ($lead) {
                leadEtapaRegistra($db, $leadId, (string) $lead['status'], $novo, 'painel');
            }
            // voltar do frio pra etapa em que ja estava nao e conversao nova (o Google ja recebeu)
            if ($lead && ($mapa[$novo] ?? null) && $deFrio !== $novo) {
                $fila = __DIR__ . '/../storage/ga-events.queue';
                @file_put_contents($fila, json_encode([
                    'lead_id' => $leadId,
                    'event' => $mapa[$novo],
                    'client_id' => $lead['ga_client_id'] ?: null,
                    'origem' => $lead['origem'] ?? '',
                    'valor' => $novo === 'fechado' ? $valorVenda : null,
                    'ts' => date('c'),
                ], JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND | LOCK_EX);
            }
        } catch (Throwable $e) {
            // silencioso: o painel nao pode quebrar por causa do marcador
        }
    }
    header('Location: ./' . abaUrl($abaVolta, ['etapa' => $etapaSel, 'marcado' => 1]), true, 303);
    exit;
}

// Dar nome a oportunidade. Lead de clique no WhatsApp nasce como
// "(clique WhatsApp)" — sem nome nao da pra reconhecer quem e depois da conversa,
// e o funil vira uma lista de anonimos.
if ($authed && isset($_POST['renomear_lead'])) {
    $leadId = (int) ($_POST['lead_id'] ?? 0);
    $nome = mb_substr(trim(strip_tags((string) ($_POST['nome_oportunidade'] ?? ''))), 0, 90);
    if ($leadId > 0 && $nome !== '') {
        try {
            $db = new PDO('sqlite:' . __DIR__ . '/../storage/leads.sqlite');
            $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $db->prepare('UPDATE leads SET nome = ? WHERE id = ?')->execute([$nome, $leadId]);
        } catch (Throwable $e) {
            // silencioso: renomear nao pode derrubar o painel
        }
    }
    header('Location: ./' . abaUrl($abaVolta, ['etapa' => $etapaSel]), true, 303);
    exit;
}

// 14/12/2026 — CONVERSA QUE VEIO DO WHATSAPP DO PROPRIO ANUNCIO. O botao de WhatsApp do
// anuncio (Pesquisa e Performance Max) abre a conversa direto, sem passar pelo site:
// nao ha cadastro, gclid nem lead. O Google conta como "Conversation started", mas so o
// numero; quem e e se virou venda so o comercial sabe. Usuario: "como vamos rastrear
// esses zaps vindo do google". Registro manual, com a campanha pela mensagem pronta.
// O telefone fica so aqui no painel: nao vai ao Google nem a analise da IA.
const ZAP_ANUNCIO_CAMPANHAS = ['pesquisa' => 'Pesquisa', 'pmax' => 'Performance Max', '' => 'Não sei'];
if ($authed && isset($_POST['registrar_zap_anuncio'])) {
    $tel = preg_replace('/\D+/', '', (string) ($_POST['telefone'] ?? '')) ?? '';
    if (strlen($tel) >= 12 && str_starts_with($tel, '55')) {
        $tel = substr($tel, 2); // guarda como o site: DDD + numero
    }
    $nome = mb_substr(trim(strip_tags((string) ($_POST['nome'] ?? ''))), 0, 90);
    $msg = mb_substr(trim(strip_tags((string) ($_POST['mensagem'] ?? ''))), 0, 500);
    $camp = (string) ($_POST['campanha'] ?? '');
    $camp = array_key_exists($camp, ZAP_ANUNCIO_CAMPANHAS) ? $camp : '';
    $resultado = 'zap_erro';
    if (strlen($tel) >= 10 && strlen($tel) <= 11) {
        try {
            $sp = new DateTimeZone('America/Sao_Paulo');
            $quando = trim((string) ($_POST['quando'] ?? ''));
            $dt = $quando !== '' ? new DateTimeImmutable($quando, $sp) : new DateTimeImmutable('now', $sp);
            if ($dt > new DateTimeImmutable('now', $sp)) {
                $dt = new DateTimeImmutable('now', $sp);
            }
            $db = new PDO('sqlite:' . __DIR__ . '/../storage/leads.sqlite');
            $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            // mesma pessoa ja no painel (cadastro no site ou registro anterior): nao duplica
            $ja = $db->prepare("SELECT id FROM leads WHERE substr(replace(telefone_digits, ' ', ''), -11) = ?
                                 AND status NOT IN ('robo','teste') ORDER BY id DESC LIMIT 1");
            $ja->execute([substr($tel, -11)]);
            $existente = (int) $ja->fetchColumn();
            if ($existente > 0) {
                // 15/12/2026, "ou caso ele volte": frio ou perdido que chama de novo volta pra entrada
                $stA = $db->prepare('SELECT status FROM leads WHERE id = ?');
                $stA->execute([$existente]);
                $antes = (string) $stA->fetchColumn();
                if (in_array($antes, ['frio', 'perdido'], true)) {
                    $temFrioZ = in_array('frio_de', array_column($db->query('PRAGMA table_info(leads)')->fetchAll(PDO::FETCH_ASSOC), 'name'), true);
                    $db->prepare("UPDATE leads SET status = 'novo', status_em = ?" . ($temFrioZ ? ', frio_de = NULL' : '') . ' WHERE id = ?')
                       ->execute([date('c'), $existente]);
                    leadEtapaRegistra($db, $existente, $antes, 'novo', 'whatsapp-anuncio');
                    header('Location: ./' . abaUrl('funil', ['zap_volta' => $existente, 'zap_antes' => $antes]) . '#lead-' . $existente, true, 303);
                    exit;
                }
                header('Location: ./' . abaUrl($antes === 'fechado' ? 'encerrados' : 'funil', ['zap_ja' => $existente]) . '#lead-' . $existente, true, 303);
                exit;
            }
            $fmt = strlen($tel) === 11
                ? sprintf('(%s) %s-%s', substr($tel, 0, 2), substr($tel, 2, 5), substr($tel, 7))
                : sprintf('(%s) %s-%s', substr($tel, 0, 2), substr($tel, 2, 4), substr($tel, 6));
            $db->prepare('INSERT INTO leads (created_at, nome, email, telefone, telefone_digits, origem, servico, mensagem,
                    utm_source, utm_medium, utm_campaign, status, status_em) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
               ->execute([
                   $dt->setTimezone(new DateTimeZone('UTC'))->format('c'),
                   $nome !== '' ? $nome : '(WhatsApp do anúncio)',
                   '',
                   $fmt,
                   $tel,
                   'anuncio-whatsapp',
                   'WhatsApp do anúncio — direto, sem passar pelo site',
                   $msg,
                   'google',
                   'cpc',
                   $camp,
                   'novo',
                   date('c'),
               ]);
            leadEtapaRegistra($db, (int) $db->lastInsertId(), null, 'novo', 'whatsapp-anuncio');
            $resultado = 'zap_ok';
        } catch (Throwable $e) {
            @file_put_contents(__DIR__ . '/../storage/contact-errors.log',
                sprintf("[%s] registro de WhatsApp do anuncio falhou: %s\n", date('c'), $e->getMessage()), FILE_APPEND);
        }
    }
    header('Location: ./' . abaUrl('funil', [$resultado => 1]), true, 303);
    exit;
}

// Exportacao das conversoes offline no formato de upload do Google Ads
if ($authed && isset($_GET['exportar']) && $_GET['exportar'] === 'ads') {
    $db = new PDO('sqlite:' . __DIR__ . '/../storage/leads.sqlite');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // 15/12/2026: quem esfriou depois de qualificado ou reuniao continua sendo essa conversao
    $temFrio = in_array('frio_de', array_column($db->query('PRAGMA table_info(leads)')->fetchAll(PDO::FETCH_ASSOC), 'name'), true);
    $q = $db->query("SELECT gclid, " . ($temFrio ? "CASE WHEN status = 'frio' THEN frio_de ELSE status END" : 'status') . " AS status,
                     created_at, closed_at, close_value FROM leads
                     WHERE gclid IS NOT NULL AND gclid != '' AND (status IN ('qualificado','demo','fechado')"
                     . ($temFrio ? " OR (status = 'frio' AND frio_de IN ('qualificado','demo'))" : '') . ")
                     ORDER BY id DESC");
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="conversoes-offline-svd.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "Parameters:TimeZone=America/Sao_Paulo\n");
    fputcsv($out, ['Google Click ID', 'Conversion Name', 'Conversion Time', 'Conversion Value', 'Conversion Currency']);
    // Os nomes tem que casar EXATAMENTE com as acoes de conversao criadas no Ads,
    // senao o upload e recusado. "Venda fechada (offline)" e do tipo UPLOAD_CLICKS,
    // a unica que aceita gclid vindo de fora. Ver automation/ads/enviar-conversoes.py.
    $nomes = ['qualificado' => 'Lead qualificado', 'demo' => 'Demonstração agendada',
              'fechado' => 'Venda fechada (offline)'];
    foreach ($q as $r) {
        $quando = $r['status'] === 'fechado' && $r['closed_at'] ? $r['closed_at'] : $r['created_at'];
        $dt = new DateTimeImmutable($quando);
        fputcsv($out, [
            $r['gclid'],
            $nomes[$r['status']] ?? 'Lead qualificado',
            $dt->setTimezone(new DateTimeZone('America/Sao_Paulo'))->format('Y-m-d H:i:s'),
            $r['status'] === 'fechado' ? (float) $r['close_value'] : 0,
            'BRL',
        ]);
    }
    fclose($out);
    exit;
}

// Pedido de atualizacao do snapshot do GA: o container so cria o arquivo-gatilho;
// quem tem credencial e roda a Data API e o watcher no host (a cada minuto).
if ($authed && isset($_POST['atualizar_ga'])) {
    $flag = __DIR__ . '/../storage/ga-refresh.request';
    @file_put_contents($flag, date('c'));
    header('Location: ./' . abaUrl($aba, ['atualizando' => 1]), true, 303);
    exit;
}

if (isset($_GET['sair'])) {
    unset($_SESSION['svd_leads_auth']);
    header('Location: ./', true, 303);
    exit;
}

$authed = ($_SESSION['svd_leads_auth'] ?? false) === true;

$leads = [];
$totals = ['total' => 0, 'ultimos7' => 0, 'fechados' => 0, 'receita' => 0.0, 'zap' => 0];
$porOrigem = [];
$leadsPorPorta = [];
$ativosFollow = [];
$enviosFollow = [];
$etapasLead = [];
$funil = [];
$dbAviso = '';
$ga = null;
$gaSite = null;
$ads = null;

if ($authed) {
    $dbPath = __DIR__ . '/../storage/leads.sqlite';
    if (!is_file($dbPath)) {
        $dbAviso = 'Ainda não há leads registrados.';
    } else {
        try {
            $pdo = new PDO('sqlite:' . $dbPath);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            if ($aba === 'encerrados') {
                // a base de quem fechou ou se perdeu cresce sempre: ordena pelo encerramento
                $leads = $pdo->query('SELECT * FROM leads WHERE status IN ("fechado","perdido")
                    ORDER BY COALESCE(status_em, closed_at, created_at) DESC LIMIT 1000')->fetchAll(PDO::FETCH_ASSOC);
            } elseif ($etapaSel !== '' && $etapaSel !== 'todos') {
                $st = $pdo->prepare('SELECT * FROM leads WHERE status = ? ORDER BY id DESC LIMIT 200');
                $st->execute([$etapaSel]);
                $leads = $st->fetchAll(PDO::FETCH_ASSOC);
            } else {
                $leads = $pdo->query('SELECT * FROM leads WHERE status NOT IN ("fechado","perdido") ORDER BY id DESC LIMIT 300')->fetchAll(PDO::FETCH_ASSOC);
            }
            $etapasLead = leadEtapasTodas($pdo);
            $totals['total'] = (int) $pdo->query('SELECT COUNT(*) FROM leads WHERE status NOT IN ("teste","zap","robo")')->fetchColumn();
            $totals['zap'] = (int) $pdo->query('SELECT COUNT(*) FROM leads WHERE status = "zap"')->fetchColumn();
            $totals['ultimos7'] = (int) $pdo->query('SELECT COUNT(*) FROM leads WHERE status NOT IN ("teste","zap","robo") AND created_at >= datetime("now", "-7 days")')->fetchColumn();
            $totals['fechados'] = (int) $pdo->query('SELECT COUNT(*) FROM leads WHERE status = "fechado"')->fetchColumn();
            foreach ($pdo->query('SELECT status, COUNT(*) AS qtd FROM leads WHERE status NOT IN ("teste","robo") GROUP BY status') as $r) {
                $funil[$r['status']] = (int) $r['qtd'];
            }
            $totals['receita'] = (float) $pdo->query('SELECT COALESCE(SUM(close_value), 0) FROM leads WHERE status = "fechado"')->fetchColumn();
            foreach ($pdo->query('SELECT COALESCE(origem, "sem origem") AS origem, COUNT(*) AS qtd FROM leads WHERE status NOT IN ("teste","robo") GROUP BY origem ORDER BY qtd DESC LIMIT 8') as $row) {
                $porOrigem[] = $row;
            }
            // 03/12/2026: o que o follow-up ja mandou (automation/leads/follow-up.php)
            if ($pdo->query("SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = 'followup_envios'")->fetchColumn()) {
                foreach ($pdo->query('SELECT * FROM followup_envios ORDER BY id') as $r) {
                    $enviosFollow[(int) $r['lead_id']][] = $r;
                }
            }
            // 03/12/2026: leads ativos pra fila "Proximos passos" (independe do filtro de etapa)
            // 15/12/2026: frio e perdido entram so pra avisar se voltarem ao site ("ou caso ele volte")
            $ativosFollow = $pdo->query('SELECT * FROM leads WHERE (status IN ("novo","qualificado","demo") AND created_at >= datetime("now", "-60 days"))
                OR status IN ("frio","perdido") ORDER BY id DESC LIMIT 400')->fetchAll(PDO::FETCH_ASSOC);
            // 03/12/2026 (aba Interesse): leads dos ultimos 28 dias por porta — o cadastro
            // grava a porta em "servico"; anuncio = gclid ou UTM de campanha do Google
            foreach ($pdo->query('SELECT servico, gclid, utm_source, utm_medium, utm_campaign FROM leads WHERE status NOT IN ("teste","robo","zap") AND created_at >= datetime("now", "-28 days")') as $row) {
                $sv = (string) $row['servico'];
                $porta = strpos($sv, 'Simulador') === 0 ? 'simulador' : (strpos($sv, 'Demonstra') === 0 ? 'demo' : (strpos($sv, 'WhatsApp') === 0 ? 'whatsapp' : (strpos($sv, 'IA ') === 0 ? 'ia' : 'form')));
                $pago = !empty($row['gclid']) || in_array((string) $row['utm_medium'], ['cpc', 'ppc', 'paid'], true)
                    || ((string) $row['utm_source'] === 'google' && (string) $row['utm_campaign'] !== '');
                $leadsPorPorta[$porta]['total'] = ($leadsPorPorta[$porta]['total'] ?? 0) + 1;
                $leadsPorPorta[$porta]['pago'] = ($leadsPorPorta[$porta]['pago'] ?? 0) + ($pago ? 1 : 0);
            }
        } catch (Throwable $e) {
            $dbAviso = 'Erro ao ler o banco de leads: ' . $e->getMessage();
        }
    }

    $gaStatsPath = __DIR__ . '/../storage/ga-stats.json';
    $ga = is_file($gaStatsPath) ? json_decode((string) file_get_contents($gaStatsPath), true) : null;
    $gaSite = is_array($ga) ? ($ga['sites'][0] ?? null) : null;
    $ads = is_array($ga) ? ($ga['ads'] ?? null) : null;
    // gclid -> campanha/grupo/palavra (ga-stats.py, 07/12/2026) — usado em origemLegivel()
    $GLOBALS['adsCliques'] = is_array($ads['cliques'] ?? null) ? $ads['cliques'] : [];
}

require_once __DIR__ . '/../inc/jornada.php';
require_once __DIR__ . '/../inc/proximos-passos.php';

/**
 * Jornada do lead (03/12/2026): o aparelho do cadastro e os dos outros cadastros com o
 * mesmo WhatsApp (celular + computador), separando antes e depois do cadastro.
 */
function jornadaDoLead(array $lead, array $todos): ?array
{
    $vids = array_merge([(string) ($lead['visitante'] ?? '')], jornadaVidsVinculados([(int) $lead['id']]));
    $tel = (string) ($lead['telefone_digits'] ?? '');
    if (strlen($tel) >= 10) {
        foreach ($todos as $outro) {
            if (($outro['telefone_digits'] ?? '') === $tel && !empty($outro['visitante'])) {
                $vids[] = (string) $outro['visitante'];
            }
        }
    }
    return jornadaResumo($vids, (string) $lead['created_at']);
}

const TEMPERATURAS_IA = ['quente' => 'quente', 'morno' => 'morno', 'frio' => 'frio'];
const ROTULO_ETAPA = ['novo' => 'novo', 'zap' => 'WhatsApp', 'qualificado' => 'qualificado', 'demo' => 'reunião',
                      'fechado' => 'venda', 'frio' => 'frio', 'perdido' => 'perdido', 'teste' => 'teste', 'robo' => 'robô'];

/** Faixa da calculadora de mensalidade (pagina da promocao), por extenso. */
function faixaFaturamento(string $f): string
{
    $mapa = ['ate-50k' => 'até R$ 50 mil/mês', '50k-100k' => 'R$ 50 a 100 mil/mês', '100k-200k' => 'R$ 100 a 200 mil/mês',
             '200k-350k' => 'R$ 200 a 350 mil/mês', '350k-500k' => 'R$ 350 a 500 mil/mês', '500k-1M' => 'R$ 500 mil a 1 milhão/mês',
             'acima-1M' => 'acima de R$ 1 milhão/mês'];
    return $mapa[$f] ?? $f;
}

/**
 * Mensagem pronta pro WhatsApp do vendedor (04/12/2026). Usuario: "poe um card pra eu
 * copiar e colar no zap do Alessandro, que e o vendedor. Traz os dados, quando entrou,
 * o percurso, a analise, dados de entrada". Formato do WhatsApp: *negrito*, uma linha
 * por informacao, sem tabela.
 */
function textoVendedor(array $lead, ?array $jr, array $envios, array $org): string
{
    $nome = trim((string) $lead['nome']);
    $semNome = in_array($nome, ['', '(clique WhatsApp)', 'Nao informado'], true);
    $tel = (string) ($lead['telefone'] ?? '');
    $waLead = preg_replace('/\?text=.*$/', '', passosWhats($lead, ''));
    $l = ['*Lead SVD — ' . ($semNome ? 'sem nome' : $nome) . '*', ''];
    if ($tel !== '') {
        $l[] = '*WhatsApp:* ' . $tel . ($waLead !== '' ? ' — ' . $waLead : '');
    }
    if (!empty($lead['email'])) {
        $l[] = '*E-mail:* ' . $lead['email'];
    }
    $l[] = '*Cadastro:* ' . brDateTime($lead['created_at']) . (!empty($lead['servico']) ? ' — ' . preg_replace('/ — .*$/', '', (string) $lead['servico']) : '');
    $l[] = '*Etapa no painel:* ' . (ROTULO_ETAPA[$lead['status']] ?? $lead['status']);
    $l[] = '*Origem:* ' . $org['rotulo'] . (!empty($lead['utm_campaign']) && ($lead['origem'] ?? '') !== 'anuncio-whatsapp'
        ? ' · campanha ' . $lead['utm_campaign'] : '');
    if ($jr) {
        $l[] = '*Entrou por:* ' . ($jr['entrada'] !== '' ? $jr['entrada'] : '—') . ', em ' . jornadaQuando($jr['primeira']) . ', vindo de ' . $jr['origem'];
    } elseif (!empty($org['onde'])) {
        $l[] = '*Entrou por:* ' . $org['onde'];
    }
    if (!empty($lead['sim_faturamento'])) {
        $l[] = '*Faturamento que simulou:* ' . faixaFaturamento((string) $lead['sim_faturamento']);
    }
    if (!empty($lead['ia_analise'])) {
        $l[] = '';
        $l[] = '*Análise' . (!empty($lead['ia_temperatura']) ? ' (' . $lead['ia_temperatura'] . ')' : '') . ':* ' . $lead['ia_analise'];
        if (!empty($lead['ia_passo'])) {
            $l[] = '*Próximo passo:* ' . $lead['ia_passo'];
        }
    }
    $l[] = '';
    if ($jr) {
        $l[] = '*Percurso no site:* ' . $jr['visitas'] . ($jr['visitas'] === 1 ? ' visita' : ' visitas') . ' em ' . $jr['dias'] . ($jr['dias'] === 1 ? ' dia' : ' dias')
            . ($jr['depois'] > 0 ? ', voltou ' . $jr['depois'] . 'x depois do cadastro' : '');
        foreach (array_slice(array_reverse($jr['lista']), 0, 6) as $v) {
            $fez = array_values(array_unique(array_map(static fn ($ev) => JORNADA_MARCOS[$ev['nome']], $v['eventos'])));
            $l[] = '• ' . jornadaQuando($v['inicio']) . ' — ' . ($v['origem'] !== '' ? $v['origem'] : 'origem ?') . ($v['tela'] !== '' ? ', ' . $v['tela'] : '')
                . ($v['seg'] >= 10 ? ', ' . jornadaDuracao($v['seg']) : '')
                . ($v['paginas'] ? ': ' . implode(' → ', array_slice(array_values(array_unique($v['paginas'])), 0, 5)) : '')
                . ($fez ? ' | ' . implode(', ', $fez) : '');
        }
    } else {
        $l[] = '*Percurso no site:* não registrado (cadastro antes de 03/12 ou navegador sem cookie)';
    }
    $emails = array_values(array_filter($envios, static fn ($x) => $x['tipo'] === 'email'));
    if ($emails || !empty($lead['optout_em'])) {
        $l[] = '';
        $partes = [];
        foreach ($emails as $e) {
            $partes[] = strtoupper(str_replace('d', 'D+', (string) $e['chave'])) . ' ' . date('d/m', (int) strtotime((string) $e['em']))
                . (!empty($e['clique_em']) ? ' (clicou em ' . rotuloCliqueEmail((string) ($e['clique_url'] ?? '')) . ')' : (!empty($e['aberto_em']) ? ' (abriu)' : ' (não abriu)'));
        }
        $l[] = '*E-mails:* ' . ($partes ? implode(' · ', $partes) : '') . (!empty($lead['optout_em']) ? ($partes ? ' · ' : '') . 'pediu pra não receber' : '');
    }
    $passo = proximoPasso($lead, $jr);
    $msg = $passo['msg'] ?? passosMensagem('d1', $lead, $jr);
    $l[] = '';
    $l[] = '*Mensagem sugerida pra mandar pro lead:*';
    $l[] = $msg;
    $l[] = '';
    $l[] = 'Painel: https://sistemavendadireta.com.br/painel-leads/?aba=funil#lead-' . (int) $lead['id'];
    return implode("\n", $l);
}

/** Pra onde o clique do e-mail levou, em uma palavra. */
function rotuloCliqueEmail(string $url): string
{
    foreach (['wa.me' => 'WhatsApp', '/simulador/' => 'simulador', '/demonstracao/' => 'demonstração', '/cases/' => 'cases',
              '/sistema-mmn/' => 'Sistema MMN'] as $k => $rot) {
        if (strpos($url, $k) !== false) {
            return $rot;
        }
    }
    return 'site';
}

/** Formata numero em pt-BR sem repetir number_format em toda linha. */
function num($v, int $casas = 0): string
{
    return number_format((float) $v, $casas, ',', '.');
}

/** Custo por lead: quanto do investimento foi preciso pra cada lead que entrou. */
function custoPorLead(float $custo, int $leads): string
{
    return $leads > 0 ? 'R$ ' . num($custo / $leads, 2) : '—';
}

function e(?string $v): string
{
    return htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Traduz a atribuicao crua do lead numa linha que se le de relance.
 *
 * O card mostrava so utm_campaign — que e "promo-10-anos" em TODO lead pago,
 * portanto nao distingue nada — e um selo "Ads". Lead vindo do ChatGPT ou de
 * acesso direto nao mostrava origem nenhuma, e era exatamente esse o problema:
 * "entra lead mas nao da pra saber de onde".
 *
 * A ordem do if importa: gclid e o sinal mais forte (veio de clique pago e da
 * pra devolver a conversao ao Google), entao vem primeiro mesmo quando ha utm.
 */
function origemLegivel(array $lead): array
{
    $fonte = trim((string) ($lead['utm_source'] ?? ''));
    $meio = trim((string) ($lead['utm_medium'] ?? ''));
    $grupo = trim((string) ($lead['utm_content'] ?? ''));
    $pagina = trim((string) ($lead['origem'] ?? ''));

    // nome amigavel da pagina; a chave e o que o rastreamento grava
    $paginas = [
        'pagina-sistema-mmn' => 'Sistema MMN',
        'lp-sistema-mmn' => 'Sistema MMN (formulário)',
        'lp-oferta-instalacao' => 'Landing de oferta',
        'home' => 'Home',
        'cases' => 'Cases',
        'simulador' => 'Simulador',
        'simulador-guiado' => 'Simulador guiado',
        'pagina-ia' => 'Página de IA',
        'blog-index' => 'Blog',
        'site' => 'Site',
    ];
    $ondeLabel = $paginas[$pagina] ?? ($pagina !== '' ? $pagina : 'não identificada');

    if ($pagina === 'anuncio-whatsapp') {
        $camp = ZAP_ANUNCIO_CAMPANHAS[(string) ($lead['utm_campaign'] ?? '')] ?? '';
        return ['rotulo' => 'Google Ads · WhatsApp do anúncio' . ($camp !== '' && $camp !== 'Não sei' ? ' · ' . $camp : ''),
                'classe' => 'ads', 'onde' => 'direto no WhatsApp, sem passar pelo site'];
    }
    if (!empty($lead['gclid'])) {
        // 07/12/2026: com a Performance Max e o AI Max no ar, diz QUAL campanha trouxe o
        // lead (click_view, via ga-stats.py). Sem o clique ligado ainda: rotulo antigo.
        $clique = ($GLOBALS['adsCliques'] ?? [])[(string) $lead['gclid']] ?? null;
        if (is_array($clique)) {
            if (($clique['tipo'] ?? '') === 'PERFORMANCE_MAX') {
                $rot = 'Google Ads · Performance Max' . (!empty($clique['rede']) ? ' · ' . $clique['rede'] : '');
            } else {
                $rot = 'Google Ads · Pesquisa' . (!empty($clique['grupo']) ? ' · ' . $clique['grupo'] : '')
                    . (!empty($clique['palavra']) ? ' · "' . $clique['palavra'] . '"' : '');
            }
            return ['rotulo' => $rot, 'classe' => 'ads', 'onde' => $ondeLabel];
        }
        $g = $grupo !== '' ? ' · grupo ' . $grupo : '';
        return ['rotulo' => 'Google Ads' . $g, 'classe' => 'ads', 'onde' => $ondeLabel];
    }
    if ($fonte === 'chatgpt.com' || str_contains($fonte, 'chatgpt') || str_contains($fonte, 'perplexity')) {
        return ['rotulo' => 'IA (' . $fonte . ')', 'classe' => 'ia', 'onde' => $ondeLabel];
    }
    if ($meio === 'cpc' || $fonte === 'google' && $meio !== '') {
        return ['rotulo' => 'Google Ads (sem gclid)', 'classe' => 'ads', 'onde' => $ondeLabel];
    }
    if ($fonte === 'blog' || $meio === 'conteudo' || $meio === 'post') {
        return ['rotulo' => 'Blog', 'classe' => '', 'onde' => $ondeLabel];
    }
    if ($fonte === 'site' || $meio === 'interno' || $meio === 'sistema-mmn') {
        return ['rotulo' => 'Navegação no site', 'classe' => '', 'onde' => $ondeLabel];
    }
    if ($fonte !== '') {
        return ['rotulo' => $fonte, 'classe' => '', 'onde' => $ondeLabel];
    }
    // Sem utm e sem gclid: digitou o endereco, veio de favorito, de app ou de
    // busca organica (o Google nao passa o termo desde 2011). Nao e "sem origem"
    // — e origem que o navegador nao conta, e chamar de direto e mais honesto.
    return ['rotulo' => 'Direto ou orgânico', 'classe' => 'direto', 'onde' => $ondeLabel];
}

function brDateTime(?string $iso): string
{
    if (!$iso) {
        return '-';
    }
    try {
        $dt = new DateTimeImmutable($iso);
        return $dt->setTimezone(new DateTimeZone('America/Sao_Paulo'))->format('d/m/Y H:i');
    } catch (Throwable $e) {
        return $iso;
    }
}


/** AAAA-MM-DD -> "14 de agosto de 2026" */
function brDate(string $iso): string
{
    $meses = [1 => 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho',
              'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
    $p = explode('-', $iso);
    if (count($p) !== 3) {
        return $iso;
    }
    return (int) $p[2] . ' de ' . ($meses[(int) $p[1]] ?? '?') . ' de ' . $p[0];
}

/** Recorta uma serie diaria pelos ultimos N dias. */
function ultimosDias(array $serie, int $dias): array
{
    if (count($serie) <= $dias) {
        return $serie;
    }
    return array_slice($serie, -$dias);
}

/** Soma um campo da serie. */
function somaSerie(array $serie, string $campo): int
{
    return array_sum(array_map(static fn ($d) => (int) ($d[$campo] ?? 0), $serie));
}

/** Grafico SVG de evolucao diaria (area = sessoes, linha = usuarios). Sem libs externas. */
function dailyChart(array $dias, string $campoA = 'sessoes', string $campoB = 'usuarios', string $rotuloA = 'sessões', string $rotuloB = 'usuários', int $casas = 0): string
{
    $n = count($dias);
    if ($n < 2) {
        return '<p class="muted">Ainda não há dias suficientes pra desenhar a evolução — volta amanhã.</p>';
    }
    $W = 860; $H = 250; $padL = 34; $padR = 12; $padT = 14; $padB = 30;
    $iw = $W - $padL - $padR; $ih = $H - $padT - $padB;
    $max = 0.0;
    foreach ($dias as $d) { $max = max($max, (float) ($d[$campoA] ?? 0), (float) ($d[$campoB] ?? 0)); }
    $max = max($max, $casas > 0 ? 0.01 : 1);
    $x = static fn (int $i): float => $padL + ($n > 1 ? $i * $iw / ($n - 1) : 0);
    $y = static fn (float $v): float => $padT + $ih - ($v / $max * $ih);

    $ptsS = $ptsU = [];
    foreach ($dias as $i => $d) {
        $ptsS[] = round($x($i), 1) . ',' . round($y((float) ($d[$campoA] ?? 0)), 1);
        $ptsU[] = round($x($i), 1) . ',' . round($y((float) ($d[$campoB] ?? 0)), 1);
    }
    $area = 'M' . str_replace(',', ' ', $ptsS[0]) . ' L' . implode(' L', array_map(static fn ($p) => str_replace(',', ' ', $p), $ptsS))
        . ' L' . round($x($n - 1), 1) . ' ' . ($padT + $ih) . ' L' . $padL . ' ' . ($padT + $ih) . ' Z';

    $grid = '';
    for ($g = 0; $g <= 4; $g++) {
        $gy = round($padT + $ih - $g * $ih / 4, 1);
        $gv = number_format($max * $g / 4, $casas, ',', '.');
        $grid .= '<line x1="' . $padL . '" y1="' . $gy . '" x2="' . ($W - $padR) . '" y2="' . $gy . '" stroke="rgba(255,255,255,.08)" />'
            . '<text x="' . ($padL - 7) . '" y="' . ($gy + 4) . '" text-anchor="end" font-size="11" fill="rgba(255,255,255,.45)">' . $gv . '</text>';
    }
    $labels = '';
    $step = max(1, (int) ceil($n / 7));
    foreach ($dias as $i => $d) {
        if ($i % $step !== 0 && $i !== $n - 1) continue;
        $dt = $d['data'];
        $lbl = substr($dt, 6, 2) . '/' . substr($dt, 4, 2);
        $labels .= '<text x="' . round($x($i), 1) . '" y="' . ($H - 8) . '" text-anchor="middle" font-size="11" fill="rgba(255,255,255,.5)">' . $lbl . '</text>';
    }
    $dots = '';
    foreach ($dias as $i => $d) {
        $dots .= '<circle cx="' . round($x($i), 1) . '" cy="' . round($y((float) ($d[$campoA] ?? 0)), 1) . '" r="3.5" fill="#fcd34d">'
            . '<title>' . substr($d['data'], 6, 2) . '/' . substr($d['data'], 4, 2) . ' — '
            . number_format((float) ($d[$campoA] ?? 0), $casas, ',', '.') . ' ' . $rotuloA . ' · '
            . number_format((float) ($d[$campoB] ?? 0), $casas, ',', '.') . ' ' . $rotuloB . '</title></circle>';
    }
    return '<svg class="chart-svg" viewBox="0 0 ' . $W . ' ' . $H . '" style="width:100%;height:auto;display:block;" role="img" aria-label="Evolução diária de sessões e usuários">'
        . '<defs><linearGradient id="gArea" x1="0" y1="0" x2="0" y2="1">'
        . '<stop offset="0" stop-color="#fcd34d" stop-opacity=".35"/><stop offset="1" stop-color="#fcd34d" stop-opacity="0"/></linearGradient></defs>'
        . $grid
        . '<path d="' . $area . '" fill="url(#gArea)" />'
        . '<polyline points="' . implode(' ', $ptsS) . '" fill="none" stroke="#fcd34d" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round" />'
        . '<polyline points="' . implode(' ', $ptsU) . '" fill="none" stroke="#60a5fa" stroke-width="2" stroke-dasharray="5 4" stroke-linejoin="round" stroke-linecap="round" />'
        . $dots . $labels
        . '</svg>'
        . '<p class="muted" style="margin-top:8px;font-size:12px;">'
        . '<span style="color:#fcd34d;font-weight:700;">━</span> ' . $rotuloA . ' &nbsp;&nbsp;'
        . '<span style="color:#60a5fa;font-weight:700;">┄</span> ' . $rotuloB . ' · ' . count($dias) . ' dias</p>';
}

/** Lista com barra proporcional: $rows = [['label' =>, 'value' => int]] */
function barList(array $rows): string
{
    if (!$rows) {
        return '<p class="muted">Sem dados ainda.</p>';
    }
    $max = max(array_map(static fn ($r) => (int) $r['value'], $rows));
    $max = max($max, 1);
    $html = '<ul class="bars">';
    foreach ($rows as $r) {
        $pct = (int) round((int) $r['value'] / $max * 100);
        $rot = e((string) $r['label']);
        if (!empty($r['href'])) {
            $rot = '<a class="bar-link" href="' . e((string) $r['href']) . '">' . $rot . '</a>';
        }
        $html .= '<li><div class="bar-top"><span class="bar-label">' . $rot
            . '</span><span class="bar-value">' . number_format((int) $r['value'], 0, ',', '.')
            . '</span></div><div class="bar-track"><div class="bar-fill" style="width:' . $pct . '%"></div></div></li>';
    }
    return $html . '</ul>';
}

/** Icones SVG inline (stroke herda a cor do chip) */
function icon(string $name): string
{
    $paths = [
        'users' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'clock' => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
        'zap' => '<path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>',
        'check' => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>',
        'money' => '<line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>',
        'target' => '<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/>',
        'globe' => '<circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>',
        'file' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/>',
        'chart' => '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>',
        'gauge' => '<path d="M12 2a10 10 0 1 0 10 10"/><polyline points="12 6 12 12 16 14"/>',
        'eye' => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
        'megaphone' => '<path d="M3 11h3l9-7v16l-9-7H3z"/><path d="M18 8a5 5 0 0 1 0 8"/>',
        'refresh' => '<polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/>',
        'lock' => '<rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
    ];
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($paths[$name] ?? '') . '</svg>';
}

/*
 * ABA INTERESSE — 03/12/2026. Usuario: "fizemos grandes avancos no site, no demo, no
 * simulador.. precisamos medir o que vai nos trazer acesso, interesse". Dados do bloco
 * "interesse" do ga-stats.json (automation/leads/ga-stats.py): PESSOAS por acao, semana
 * completa x anterior, por canal e por pagina de entrada, sem robo nem aparelho da equipe.
 */
const ACOES_INTERESSE = [
    'Interesse' => [
        'telas_sistema' => ['Ampliou uma tela do sistema', 'fotos reais da demo na home, promoção, sistema MMN e demonstração'],
        'cases_lateral' => ['Navegou pelos cases na lateral', '/cases/'],
        'cta_interno' => ['Saiu do blog pra uma página do sistema', 'link dentro do post'],
        'simulador_escolha' => ['Escolheu guiado ou avançado', 'tela de entrada do simulador'],
        'simw_inicio' => ['Começou o simulador guiado', ''],
        'simw_resultado' => ['Chegou ao resultado do guiado', 'viu se o plano se paga'],
        'simw_pronto' => ['Abriu um plano pronto (guiado)', 'cartões da tela de entrada, desde 10/12'],
        'simw_avancado' => ['Abriu o simulador completo pelo guiado', 'link no fim do resultado, desde 10/12'],
        'simulador_plano_uso' => ['Mexeu no simulador avançado', ''],
        'simulador_salvar' => ['Salvou um plano', ''],
        'simulador_carregar' => ['Abriu um plano salvo', 'voltou pra refinar'],
        'simw_comparar' => ['Comparou planos', ''],
        'simw_compartilhar' => ['Compartilhou o plano (guiado)', 'celular, WhatsApp ou link'],
        'simulador_link' => ['Copiou o link do plano (avançado)', ''],
        'simulador_ia' => ['Levou o plano pra uma IA', 'ChatGPT, Claude ou copiou o texto'],
        'simw_link_ia' => ['Voltou da IA com um plano (guiado)', 'abriu o link que a IA montou'],
        'simulador_link_ia' => ['Voltou da IA com um plano (avançado)', 'abriu o link que a IA montou'],
        'simulador_plano_pdf' => ['Baixou o PDF do plano', ''],
        'simulador_zap' => ['Clicou no WhatsApp dentro do simulador', ''],
    ],
    'Cadastro (nome + WhatsApp)' => [
        'simulador_gate_aberto' => ['Abriu o cadastro do simulador', ''],
        'simulador_aberto' => ['Entrou no simulador', 'passou do cadastro ou já era cadastrado'],
        'demo_gate_aberto' => ['Abriu o cadastro da demonstração', ''],
        'demo_click' => ['Entrou na demonstração', 'passou do cadastro ou já era cadastrado'],
        'whatsapp_gate_aberto' => ['Abriu o cadastro do WhatsApp', ''],
        'whatsapp_click' => ['Foi pro WhatsApp', ''],
        'ia_gate_aberto' => ['Abriu o cadastro da conversa com IA', 'topo da home'],
        'site_ia' => ['Abriu a conversa com IA sobre o site', 'ChatGPT ou Claude, com o resumo do sistema'],
    ],
    'Lead' => [
        'generate_lead' => ['Deixou nome e WhatsApp', 'qualquer porta'],
    ],
];
const PORTAS_INTERESSE = [
    'simulador' => ['Simulador', 'simulador_gate_aberto', 'simulador_aberto'],
    'demo' => ['Demonstração', 'demo_gate_aberto', 'demo_click'],
    'whatsapp' => ['WhatsApp', 'whatsapp_gate_aberto', 'whatsapp_click'],
    'ia' => ['Conversa com IA', 'ia_gate_aberto', 'site_ia'],
];
const CANAIS_INTERESSE = [
    'Paid Search' => 'Google Ads (busca paga)', 'Organic Search' => 'Google orgânico', 'Direct' => 'Direto (sem origem)',
    'Referral' => 'Outros sites', 'Unassigned' => 'Não classificado', 'Organic Social' => 'Redes sociais',
    'Paid Social' => 'Redes sociais pagas', 'AI Assistant' => 'IA (ChatGPT, Claude...)', 'Cross-network' => 'Google Ads (outras redes)',
    'Email' => 'E-mail', 'Organic Video' => 'Vídeo',
];
const QUEBRAS_INTERESSE = [
    'simulador_gate_aberto,demo_gate_aberto,whatsapp_gate_aberto:page' => 'Onde abriram o cadastro',
    'generate_lead:metodo' => 'Lead por porta',
    // 07/12/2026: qual botao de WhatsApp foi clicado (antes do cadastro)
    'whatsapp_botao:botao' => 'Qual botão de WhatsApp',
    'simulador_escolha:modo' => 'Simulador escolhido',
    'simulador_ia:destino' => 'IA usada',
    'site_ia:destino' => 'IA da conversa sobre o site',
    'telas_sistema:tela' => 'Telas mais ampliadas',
    'cases_lateral:case' => 'Cases clicados na lateral',
    'cta_interno:destino' => 'Do blog pra onde',
];

/** Variacao absoluta (numeros pequenos: % mentiria — 1 pra 4 nao e "+300%"). */
function deltaHtml(int $agora, int $antes): string
{
    $d = $agora - $antes;
    if ($d === 0) {
        return '<span class="muted">=</span>';
    }
    return '<span class="' . ($d > 0 ? 'm-bom' : 'm-alerta') . '">' . ($d > 0 ? '▲ +' : '▼ ') . $d . '</span>';
}

function kpiDelta(string $ic, string $cor, int $agora, int $antes, string $rot, string $rotAntes = 'na semana anterior'): string
{
    return '<div class="kpi"><div class="chip ' . $cor . '">' . icon($ic) . '</div><div><b>' . num($agora) . '</b><span>' . e($rot)
        . '</span><small class="kpi-delta">' . deltaHtml($agora, $antes) . ' · ' . num($antes) . ' ' . e($rotAntes) . '</small></div></div>';
}

/** Posicao no Google: 1 = primeiro resultado. Verde ate 10 (1a pagina), vermelho acima de 20. */
function posClasse(?float $p): string
{
    return $p === null ? 'muted' : ($p <= 10 ? 'm-bom' : ($p > 20 ? 'm-alerta' : ''));
}

function rotuloQuebra(string $chave, string $valor): string
{
    static $fixos = ['guiado' => 'Guiado', 'avancado' => 'Avançado', 'chatgpt' => 'ChatGPT', 'claude' => 'Claude',
                     'copiar' => 'Copiou o texto', 'simulador' => 'Simulador', 'demo' => 'Demonstração', 'whatsapp' => 'WhatsApp',
                     'flutuante' => 'Flutuante (canto da tela)', 'cabecalho' => 'Cabeçalho', 'formulario' => 'Formulário', 'pagina' => 'No meio da página'];
    if (strpos($chave, 'telas_sistema') === 0) {
        if (!defined('TELAS_SISTEMA') && is_file(__DIR__ . '/../inc/telas-sistema.php')) {
            require_once __DIR__ . '/../inc/telas-sistema.php';
        }
        return defined('TELAS_SISTEMA') && isset(TELAS_SISTEMA[$valor]) ? TELAS_SISTEMA[$valor][0] : $valor;
    }
    return strpos($chave, ':page') === false ? ($fixos[$valor] ?? $valor) : $valor;
}

$gaEventos = [];
if ($gaSite && !empty($gaSite['eventos'])) {
    $nomes = [
        'generate_lead' => 'Leads (formulário + cadastros do WhatsApp e da demonstração)',
        // 23/11/2026: abriu o cadastro antes do WhatsApp. A diferenca pra
        // generate_lead e quem desistiu de deixar nome e telefone.
        'whatsapp_gate_aberto' => 'Abriu o cadastro do WhatsApp',
        // 27/11/2026: a demonstracao tambem pede nome e WhatsApp antes de abrir
        'demo_gate_aberto' => 'Abriu o cadastro da demonstração',
        'whatsapp_click' => 'Cliques WhatsApp',
        // 07/12/2026: clique no botao, antes do cadastro (gatilho pedido pelo Google)
        'whatsapp_botao' => 'Clicou num botão de WhatsApp',
        'demo_click' => 'Entradas na demonstração',
        'simulator_use' => 'Uso do simulador',
        'form_start' => 'Começou o formulário',
        'purchase' => 'Vendas (purchase)',
    ];
    foreach ($nomes as $key => $label) {
        if (isset($gaSite['eventos'][$key])) {
            $gaEventos[] = ['label' => $label, 'value' => (int) $gaSite['eventos'][$key]];
        }
    }
}
?>
<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Painel SVD | Leads &amp; Audiência</title>
  <meta name="robots" content="noindex, nofollow" />
  <style>
    :root {
      color-scheme: dark;
      --bg: #041233; --bg2: #06215c;
      --card: rgba(255,255,255,.055); --line: rgba(255,255,255,.13);
      --amber: #fcd34d; --green: #34d399; --blue: #60a5fa; --text-soft: rgba(255,255,255,.62);
    }
    * { box-sizing: border-box; margin: 0; }
    body {
      font-family: system-ui, -apple-system, "Segoe UI", sans-serif;
      background: radial-gradient(1200px 600px at 85% -10%, rgba(96,165,250,.16), transparent 60%),
                  radial-gradient(900px 500px at -10% 110%, rgba(252,211,77,.08), transparent 55%),
                  linear-gradient(160deg, var(--bg) 0%, var(--bg2) 100%);
      background-attachment: fixed;
      color: #fff; min-height: 100vh;
    }
    .wrap { max-width: 1280px; margin: 0 auto; padding: 22px 16px 70px; }

    /* topo */
    .topbar { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 22px; }
    .brand { display: flex; align-items: center; gap: 12px; }
    .brand-icon { width: 42px; height: 42px; border-radius: 12px; display: grid; place-items: center;
      background: linear-gradient(135deg, var(--amber), #f59e0b); color: #04173a; }
    .brand-icon svg { width: 22px; height: 22px; }
    h1 { font-size: 19px; letter-spacing: -.01em; }
    .sub { color: var(--text-soft); font-size: 12px; margin-top: 2px; }
    .btn-refresh {
      display: inline-flex; align-items: center; gap: 7px; width: auto; margin: 0;
      padding: 7px 15px; font-size: 13px; border-radius: 99px; cursor: pointer;
      background: rgba(255,255,255,.06); border: 1px solid var(--line); color: rgba(255,255,255,.85);
      font-weight: 600; transition: .18s;
    }
    .btn-refresh:hover:not(:disabled) { border-color: var(--amber); color: var(--amber); transform: none; box-shadow: none; }
    .btn-refresh:disabled { opacity: .55; cursor: progress; }
    .btn-refresh svg { width: 14px; height: 14px; }
    .aviso-refresh {
      margin: -10px 0 18px; padding: 10px 14px; border-radius: 12px; font-size: 13px;
      background: rgba(252,211,77,.12); border: 1px solid rgba(252,211,77,.3); color: #fcd34d;
    }
    .sair { display: inline-flex; align-items: center; gap: 7px; color: var(--text-soft); font-size: 13px;
      text-decoration: none; border: 1px solid var(--line); padding: 7px 15px; border-radius: 99px; transition: .18s; }
    .sair:hover { color: #fff; border-color: rgba(255,255,255,.4); }
    .sair svg { width: 14px; height: 14px; }

    /* abas — cada assunto na sua tela */
    .tabs { display: flex; gap: 4px; margin: 0 0 26px; border-bottom: 1px solid var(--line);
      overflow-x: auto; scrollbar-width: none; }
    .tabs::-webkit-scrollbar { display: none; }
    .tab { flex-shrink: 0; display: inline-flex; align-items: center; gap: 8px; padding: 11px 18px;
      font-size: 13.5px; font-weight: 600; color: var(--text-soft); text-decoration: none;
      border-bottom: 2px solid transparent; margin-bottom: -1px; transition: .15s; white-space: nowrap; }
    .tab svg { width: 15px; height: 15px; }
    .tab:hover { color: #fff; }
    .tab.ativo { color: var(--amber); border-bottom-color: var(--amber); }
    .tab .badge { font-size: 11px; font-weight: 700; padding: 1px 8px; border-radius: 99px;
      background: rgba(255,255,255,.1); color: rgba(255,255,255,.75); }
    .tab.ativo .badge { background: rgba(252,211,77,.18); color: var(--amber); }

    /* barra de filtro: rotulo fixo a esquerda, opcoes agrupadas — nao mistura com o resto */
    .zap-anuncio { margin: 0 0 18px; border: 1px solid var(--line, #e2e8f0); border-radius: 12px; padding: 10px 14px; }
    .zap-anuncio summary { cursor: pointer; font-weight: 600; display: flex; align-items: center; gap: 6px; }
    .zap-anuncio-form { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 10px; align-items: end; margin-top: 10px; }
    .zap-anuncio-form label { display: grid; gap: 4px; font-size: 12px; }
    .zap-anuncio-form input, .zap-anuncio-form select { font: inherit; font-size: 14px; padding: 8px 10px; border-radius: 8px; border: 1px solid var(--line, #cbd5e1); background: transparent; color: inherit; min-width: 0; }
    .zap-anuncio-form option { color: #0f172a; }
    .zap-anuncio-form .zap-anuncio-msg { grid-column: 1 / -1; }
    .zap-anuncio-form button { font: inherit; font-weight: 600; padding: 9px 14px; border-radius: 8px; border: 0; background: #16a34a; color: #fff; cursor: pointer; }
    .barra-filtro { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; margin: 0 0 18px;
      padding: 11px 14px; background: rgba(255,255,255,.03); border: 1px solid var(--line); border-radius: 14px; }
    .barra-filtro + .barra-filtro { margin-top: -8px; }
    .bf-label { font-size: 11px; color: var(--text-soft); text-transform: uppercase;
      letter-spacing: .07em; font-weight: 700; flex-shrink: 0; }
    .bf-grupo { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; }
    .bf-sep { flex: 1 1 auto; }

    /* linha do tempo do historico de otimizacoes */
    .linha-tempo { list-style: none; position: relative; padding: 4px 0 4px 26px; }
    .linha-tempo::before { content: ""; position: absolute; left: 5px; top: 12px; bottom: 12px;
      width: 2px; background: linear-gradient(180deg, var(--amber), rgba(252,211,77,.12)); }
    .linha-tempo li { position: relative; margin-bottom: 14px; }
    .lt-marca { position: absolute; left: -26px; top: 20px; width: 12px; height: 12px;
      border-radius: 50%; background: var(--amber); box-shadow: 0 0 0 4px rgba(252,211,77,.16); }
    .lt-corpo { background: var(--card); border: 1px solid var(--line); border-radius: 14px;
      padding: 15px 17px; transition: .18s; }
    .lt-corpo:hover { border-color: rgba(255,255,255,.28); transform: translateX(2px); }
    .lt-topo { display: flex; align-items: center; gap: 10px; margin-bottom: 7px; flex-wrap: wrap; }
    .lt-data { font-size: 11.5px; color: var(--text-soft); text-transform: uppercase; letter-spacing: .06em; }
    .lt-corpo h4 { font-size: 14.5px; margin-bottom: 8px; letter-spacing: -.01em; }
    .lt-porque, .lt-efeito, .lt-pendente { font-size: 13px; line-height: 1.6; margin-top: 6px; }
    .lt-porque { color: var(--text-soft); }
    .lt-porque b { color: rgba(255,255,255,.8); }
    .lt-efeito { color: #a7f3d0; background: rgba(52,211,153,.08); border-left: 3px solid var(--green);
      padding: 8px 11px; border-radius: 0 8px 8px 0; }
    .lt-efeito b { color: var(--green); }
    .lt-pendente { color: rgba(255,255,255,.35); font-style: italic; font-size: 12px; }
    .tag.area-ads { background: rgba(252,211,77,.18); color: var(--amber); }
    .tag.area-medicao { background: rgba(96,165,250,.18); color: #93c5fd; }
    .tag.area-painel { background: rgba(52,211,153,.18); color: #6ee7b7; }
    .tag.area-site { background: rgba(255,255,255,.12); color: rgba(255,255,255,.75); }

    /* kanban do funil — colunas por etapa, uma oportunidade por card.
       Tabela nao parece funil: le-se linha a linha e nao se enxerga onde trava. */
    .kanban { display: grid; grid-auto-flow: column; grid-auto-columns: minmax(268px, 1fr);
      gap: 12px; overflow-x: auto; padding-bottom: 8px; align-items: start; }
    .col-etapa { background: rgba(255,255,255,.03); border: 1px solid var(--line);
      border-radius: 16px; padding: 12px; min-height: 120px; }
    .col-topo { display: flex; align-items: center; justify-content: space-between;
      gap: 8px; margin-bottom: 10px; padding: 0 2px; }
    .col-topo b { font-size: 13px; }
    .col-contagem { font-size: 11px; font-weight: 700; padding: 2px 9px; border-radius: 99px;
      background: rgba(255,255,255,.1); color: rgba(255,255,255,.8); }
    .card-lead { background: var(--card); border: 1px solid var(--line); border-radius: 13px;
      padding: 12px; margin-bottom: 9px; transition: .15s; }
    .card-lead:hover { border-color: rgba(255,255,255,.3); transform: translateY(-1px); }
    .card-nome { font-size: 13.5px; font-weight: 700; line-height: 1.3; }
    .card-meta { font-size: 11px; color: var(--text-soft); margin-top: 5px; line-height: 1.6; }
    .card-meta b { color: rgba(255,255,255,.75); font-weight: 600; }
    .card-tags { display: flex; flex-wrap: wrap; gap: 4px; margin-top: 8px; }
    .mini-tag.tag-ev { background: rgba(196,181,253,.2); color: #c4b5fd; }
    .mini-tag.tag-ev-zap { background: rgba(37,211,102,.18); color: #86efac; }
    .mini-tag.tag-ev-compartilhar { background: rgba(125,211,252,.18); color: #7dd3fc; }
    .mini-tag.tag-ev-comparar { background: rgba(252,211,77,.18); color: #fde68a; }
    /* cartao enxuto + modal do lead (03/12/2026) */
    /* espaco entre os cartoes da coluna (usuario, 04/12: "descola os cards") */
    button.card-mini { display: grid; gap: 5px; width: 100%; margin: 0 0 10px; padding: 11px 12px; text-align: left; font: inherit; font-weight: 400;
      color: #fff; background: var(--card); border: 1px solid var(--line); border-radius: 13px; cursor: pointer; box-shadow: none; }
    button.card-mini:hover { border-color: rgba(252,211,77,.55); transform: translateY(-1px); box-shadow: none; }
    button.card-mini:focus-visible { outline: 2px solid var(--amber); outline-offset: 2px; }
    .card-mini .card-nome { font-weight: 700; font-size: 13.5px; }
    .card-mini .card-resumo { font-size: 11px; color: var(--text-soft); }
    .card-sinais { display: flex; flex-wrap: wrap; gap: 4px; }
    .card-sinais:empty { display: none; }
    .sinal { display: inline-block; font-size: 10px; font-weight: 700; padding: 2px 7px; border-radius: 99px; background: rgba(255,255,255,.1); color: rgba(255,255,255,.75); }
    .sinal.t-quente { background: rgba(248,113,113,.2); color: #fca5a5; }
    .sinal.t-morno { background: rgba(252,211,77,.18); color: var(--amber); }
    .sinal.t-frio { background: rgba(147,197,253,.16); color: #93c5fd; }
    .sinal.s-volta { background: rgba(252,211,77,.18); color: var(--amber); }
    .sinal.s-email { background: rgba(52,211,153,.16); color: var(--green); }
    .lead-dlg { margin: auto; width: min(980px, calc(100vw - 24px)); max-height: calc(100vh - 32px); padding: 0; border: 1px solid var(--line); border-radius: 18px;
      background: #0b1d42; color: #fff; overflow: auto; }
    .lead-dlg::backdrop { background: rgba(2,10,28,.72); }
    .lead-dlg-topo { position: sticky; top: 0; z-index: 1; display: flex; justify-content: space-between; align-items: flex-start; gap: 12px;
      padding: 16px 20px; background: #0b1d42; border-bottom: 1px solid var(--line); }
    .lead-dlg-nome { margin: 0; font-size: 18px; font-weight: 800; display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
    .lead-dlg-sub { margin: 3px 0 0; font-size: 12px; }
    .lead-dlg-btns { display: flex; align-items: center; gap: 8px; flex-shrink: 0; }
    button.lead-dlg-x { width: 34px; height: 34px; margin: 0; padding: 0; border-radius: 50%; background: rgba(255,255,255,.08); color: #fff;
      border: 1px solid var(--line); font-size: 20px; line-height: 1; box-shadow: none; }
    button.lead-dlg-x:hover { border-color: var(--amber); color: var(--amber); transform: none; box-shadow: none; }
    .lead-dlg-grade { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 14px; padding: 16px 20px 0; }
    @media (max-width: 760px) { .lead-dlg-grade { grid-template-columns: minmax(0, 1fr); } }
    .lead-dlg-col { display: grid; gap: 14px; align-content: start; min-width: 0; }
    .lead-sec { background: rgba(255,255,255,.04); border: 1px solid var(--line); border-radius: 13px; padding: 13px 15px; font-size: 13px; line-height: 1.5; min-width: 0; }
    .lead-sec h4 { margin: 0 0 8px; font-size: 11px; text-transform: uppercase; letter-spacing: .08em; color: var(--amber); }
    .lead-sec p { margin: 0 0 6px; }
    .lead-sec-ia { border-color: rgba(196,181,253,.35); background: rgba(196,181,253,.07); }
    .lead-passo { margin-top: 8px !important; }
    .lead-nota { font-size: 11px; margin-top: 6px !important; }
    .lead-entrada { margin-top: 8px !important; font-size: 12.5px; }
    .lead-emails { margin: 0; padding-left: 16px; display: grid; gap: 5px; font-size: 12.5px; }
    .lead-acoes { margin: 14px 20px 18px; }
    .lead-vendedor { margin: 14px 20px 0; border-color: rgba(52,211,153,.35); background: rgba(52,211,153,.06); }
    .lead-vendedor h4 { color: var(--green); }
    .lead-msg { margin: 0 0 10px; max-height: 260px; overflow: auto; white-space: pre-wrap; word-break: break-word; font: 12.5px/1.55 ui-monospace, Menlo, Consolas, monospace;
      color: rgba(255,255,255,.9); background: rgba(0,0,0,.22); border: 1px solid var(--line); border-radius: 10px; padding: 10px 12px; }
    .lead-vendedor .jr-copiar { font: inherit; font-size: 12px; padding: 6px 13px; border-radius: 99px; border: 1px solid var(--line);
      background: rgba(255,255,255,.1); color: #fff; cursor: pointer; transform: none; box-shadow: none; width: auto; margin: 0; }
    .lead-lgpd { margin-top: 12px; padding-top: 10px; border-top: 1px solid rgba(255,255,255,.08); }
    .lead-lgpd button { width: auto; margin: 0; padding: 5px 12px; font-size: 11px; font-weight: 600; border-radius: 99px;
      background: transparent; color: #fca5a5; border: 1px solid rgba(248,113,113,.45); box-shadow: none; }
    .lead-lgpd button:hover { background: rgba(248,113,113,.12); transform: none; box-shadow: none; }
    .lead-sec .jr-visitas { font-size: 12px; }
    .lead-sec .jr-copiar { font: inherit; font-size: 11px; padding: 4px 11px; border-radius: 99px; border: 1px solid var(--line);
      background: rgba(255,255,255,.08); color: #fff; cursor: pointer; transform: none; box-shadow: none; width: auto; margin: 0 0 6px; }
    /* fila Proximos passos (03/12/2026) */
    .passos { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 12px; margin-bottom: 8px; }
    .passo { background: var(--card); border: 1px solid var(--line); border-left: 4px solid var(--blue); border-radius: 13px; padding: 13px 15px; font-size: 13px; }
    .passo-quente { border-left-color: var(--amber); }
    .passo-d7 { border-left-color: rgba(255,255,255,.35); }
    .passo p { margin: 0; }
    .passo-topo { font-size: 11px; text-transform: uppercase; letter-spacing: .07em; }
    .passo-nivel { font-weight: 800; color: var(--blue); }
    .passo-quente .passo-nivel { color: var(--amber); }
    .passo-d7 .passo-nivel { color: rgba(255,255,255,.75); }
    .passo-nome { margin-top: 6px !important; font-weight: 700; font-size: 14.5px; }
    .passo-motivo { margin-top: 4px !important; color: rgba(255,255,255,.85); line-height: 1.45; }
    .passo-ctx { margin-top: 6px; font-size: 12px; color: var(--text-soft); }
    .passo-ctx summary { cursor: pointer; }
    .passo-ctx p { margin-top: 5px !important; line-height: 1.5; }
    .passo-msg { margin: 9px 0 0; padding: 9px 11px; border-radius: 9px; background: rgba(52,211,153,.08); border-left: 3px solid var(--green);
      font-size: 12.5px; line-height: 1.5; color: rgba(255,255,255,.9); }
    .passo-acoes { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin-top: 10px; }
    .passo-btn { display: inline-flex; align-items: center; gap: 6px; padding: 6px 13px; border-radius: 99px; background: rgba(52,211,153,.16);
      color: var(--green); font-weight: 700; font-size: 12px; text-decoration: none; border: 1px solid rgba(52,211,153,.35); }
    .passo-btn:hover { background: rgba(52,211,153,.26); }
    .passo-btn svg { width: 14px; height: 14px; }
    .passo .jr-copiar { font: inherit; font-size: 11px; padding: 5px 11px; border-radius: 99px; border: 1px solid var(--line);
      background: rgba(255,255,255,.08); color: #fff; cursor: pointer; transform: none; box-shadow: none; width: auto; }
    .card-envios { margin: 6px 0 0; display: grid; gap: 2px; font-size: 11px; color: var(--text-soft); }
    /* jornada no cartao (03/12/2026) */
    .card-jornada { margin: 8px 0 0; padding: 7px 9px; border-radius: 8px; background: rgba(96,165,250,.1); font-size: 11.5px; color: rgba(255,255,255,.82); }
    .card-jornada summary { cursor: pointer; line-height: 1.45; }
    .card-jornada summary b { color: var(--blue); }
    .jr-volta { font-weight: 700; color: var(--amber); }
    .jr-texto { margin: 8px 0 6px; line-height: 1.5; }
    .card-jornada .jr-copiar { font: inherit; font-size: 11px; padding: 4px 11px; border-radius: 99px; border: 1px solid var(--line);
      background: rgba(255,255,255,.08); color: #fff; cursor: pointer; transform: none; box-shadow: none; width: auto; }
    .card-jornada .jr-copiar:hover { border-color: var(--amber); color: var(--amber); }
    .jr-visitas { margin: 9px 0 0; padding-left: 16px; display: grid; gap: 7px; line-height: 1.45; }
    .jr-ev { color: #c4b5fd; }
    .card-ia { list-style: none; margin: 6px 0 0; padding: 6px 8px; border-radius: 8px; background: rgba(196,181,253,.1); font-size: 11px; color: rgba(255,255,255,.75); display: grid; gap: 2px; }
    .card-ia b { color: #c4b5fd; }
    .card-ia a { color: #c4b5fd; }
    .mini-tag { font-size: 10px; font-weight: 700; padding: 2px 7px; border-radius: 99px;
      background: rgba(255,255,255,.1); color: rgba(255,255,255,.7); }
    .mini-tag.ads { background: rgba(252,211,77,.18); color: var(--amber); }
    .mini-tag.ia { background: rgba(125,211,252,.18); color: #7dd3fc; }
    .mini-tag.direto { background: rgba(255,255,255,.08); color: rgba(255,255,255,.55); }
    .card-origem { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; margin-top: 8px; }
    .card-onde { font-size: 11px; color: rgba(255,255,255,.55); }
    .card-acoes { display: flex; flex-wrap: wrap; gap: 4px; margin-top: 10px;
      padding-top: 9px; border-top: 1px solid rgba(255,255,255,.08); }
    .form-nome { display: flex; gap: 4px; margin-top: 8px; }
    .form-nome input { flex: 1; min-width: 0; padding: 4px 8px; font-size: 11.5px;
      border-radius: 8px; border: 1px solid var(--line); background: rgba(255,255,255,.07); color: #fff; }
    .form-nome button { width: auto; margin: 0; padding: 4px 9px; font-size: 11px; border-radius: 8px;
      background: rgba(255,255,255,.12); color: rgba(255,255,255,.85); border: 1px solid var(--line);
      font-weight: 700; cursor: pointer; }
    .form-nome button:hover { transform: none; box-shadow: none; border-color: var(--amber); color: var(--amber); }
    /* perdidos: uma linha (nome cortado + data/origem); o clique abre o card inteiro */
    .card-compacto { padding: 9px 12px; opacity: .75; }
    .card-compacto[open] { padding: 12px; opacity: 1; }
    .card-compacto summary { list-style: none; cursor: pointer; display: grid;
      grid-template-columns: minmax(0, 1fr) auto; column-gap: 8px; align-items: center; }
    .card-compacto summary::-webkit-details-marker { display: none; }
    .card-compacto summary::after { content: "▸"; grid-column: 2; grid-row: 1 / span 2;
      font-size: 11px; color: rgba(255,255,255,.5); transition: transform .15s; }
    .card-compacto[open] summary::after { transform: rotate(90deg); }
    .card-compacto summary .card-nome { font-size: 12.5px; grid-column: 1;
      white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .card-compacto[open] summary .card-nome { font-size: 13.5px; white-space: normal; }
    .card-resumo { grid-column: 1; font-size: 10.5px; color: rgba(255,255,255,.5); margin-top: 2px;
      white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .card-compacto[open] .card-resumo { display: none; }
    .card-compacto summary:focus-visible { outline: 2px solid var(--amber); outline-offset: 4px; border-radius: 6px; }
    .col-vazia { font-size: 12px; color: rgba(255,255,255,.3); text-align: center; padding: 14px 6px; font-style: italic; }

    /* tabela de metricas de midia (mesmas colunas do Google Ads) */
    .metricas th { text-align: right; }
    .metricas th:first-child, .metricas td:first-child { text-align: left; white-space: normal; min-width: 180px; }
    .metricas td { text-align: right; font-variant-numeric: tabular-nums; }
    .metricas tfoot td { font-weight: 800; border-top: 1px solid var(--line); border-bottom: 0; color: var(--amber); }
    .m-alerta { color: #fca5a5; }
    .m-bom { color: var(--green); }
    .nota { font-size: 12.5px; line-height: 1.55; color: var(--text-soft); margin-top: 12px;
      padding: 11px 13px; border-left: 3px solid rgba(252,211,77,.5); background: rgba(252,211,77,.06);
      border-radius: 0 10px 10px 0; }
    .nota b { color: var(--amber); }

    /* KPI cards */
    .kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(168px, 1fr)); gap: 12px; margin-bottom: 26px; }
    /* 8 metricas: auto-fit deixaria 7+1 orfao — trava em 4+4 e desce de forma limpa */
    .kpis-4 { grid-template-columns: repeat(4, minmax(0, 1fr)); }
    @media (max-width: 1080px) { .kpis-4 { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (max-width: 780px)  { .kpis-4 { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 460px)  { .kpis-4 { grid-template-columns: minmax(0, 1fr); } }
    .kpis-4 .kpi b { white-space: nowrap; }
    .kpi { position: relative; overflow: hidden; background: var(--card); border: 1px solid var(--line); border-radius: 16px;
      padding: 16px; display: flex; gap: 13px; align-items: center; backdrop-filter: blur(6px);
      transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease; animation: rise .45s ease both; }
    .kpi:hover { transform: translateY(-3px); box-shadow: 0 14px 30px rgba(0,0,0,.35); border-color: rgba(255,255,255,.28); }
    .kpi .chip { width: 42px; height: 42px; border-radius: 12px; display: grid; place-items: center; flex-shrink: 0; }
    .kpi .chip svg { width: 21px; height: 21px; }
    .box svg:not([viewBox='0 0 860 250']) { max-width: 22px; max-height: 22px; }
    .kpi b { display: block; font-size: 24px; line-height: 1.1; letter-spacing: -.02em; }
    .kpi span { font-size: 11px; color: var(--text-soft); text-transform: uppercase; letter-spacing: .07em; }
    .c-amber { background: rgba(252,211,77,.16); color: var(--amber); }
    .c-green { background: rgba(52,211,153,.16); color: var(--green); }
    .c-blue  { background: rgba(96,165,250,.16); color: var(--blue); }
    @keyframes rise { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: none; } }
    .kpi:nth-child(2) { animation-delay: .05s; } .kpi:nth-child(3) { animation-delay: .1s; }
    .kpi:nth-child(4) { animation-delay: .15s; } .kpi:nth-child(5) { animation-delay: .2s; }

    /* section headers */
    .sec { display: flex; align-items: baseline; gap: 10px; margin: 30px 0 14px; }
    .sec h2 { font-size: 16px; display: flex; align-items: center; gap: 9px; }
    .sec h2 svg { width: 17px; height: 17px; color: var(--amber); }
    .sec .muted { font-size: 12px; }
    .quicklinks { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin: -8px 0 22px; }
    .ql-label { display: inline-flex; align-items: center; gap: 6px; font-size: 12px; color: var(--text-soft); text-transform: uppercase; letter-spacing: .07em; }
    .ql-label svg { width: 14px; height: 14px; color: var(--amber); }
    .ql { font-size: 12.5px; font-weight: 600; color: rgba(255,255,255,.85); text-decoration: none;
      border: 1px solid var(--line); border-radius: 99px; padding: 5px 13px; transition: .15s; }
    .ql:hover { border-color: var(--amber); color: var(--amber); transform: translateY(-1px); }
    .filtros { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin: 4px 0 16px; }
    .chip-filtro { font-size: 12.5px; font-weight: 600; color: rgba(255,255,255,.8); text-decoration: none;
      border: 1px solid var(--line); border-radius: 99px; padding: 5px 14px; transition: .15s; }
    .chip-filtro:hover { border-color: var(--amber); color: var(--amber); }
    .chip-filtro.ativo { background: rgba(252,211,77,.16); border-color: var(--amber); color: var(--amber); }
    .chip-filtro.limpar { color: var(--text-soft); }
    .chip-filtro { display: inline-flex; align-items: center; gap: 6px; }
    .chip-filtro svg { width: 14px; height: 14px; flex: 0 0 14px; }
    /* trava global: nenhum icone escapa do tamanho, exceto o grafico */
    svg:not(.chart-svg) { max-width: 24px; max-height: 24px; }
    .brand-icon svg { max-width: 22px; max-height: 22px; }
    .bar-link { color: inherit; text-decoration: none; border-bottom: 1px dotted rgba(255,255,255,.25); }
    .bar-link:hover { color: var(--amber); border-color: var(--amber); }
    .funil { display: grid; grid-template-columns: repeat(auto-fit, minmax(128px, 1fr)); gap: 10px; margin-bottom: 18px; }
    .funil-etapa { background: var(--card); border: 1px solid var(--line); border-radius: 14px; padding: 12px 14px; text-align: center; }
    .funil-etapa b { display: block; font-size: 22px; margin-bottom: 6px; }
    .acoes { display: flex; gap: 5px; margin: 0; align-items: center; flex-wrap: wrap; }
    .venda-wrap { display: inline-flex; align-items: center; gap: 4px; }
    .inp-valor { width: 62px; padding: 4px 7px; font-size: 11px; border-radius: 8px;
      border: 1px solid var(--line); background: rgba(255,255,255,.07); color: #fff; }
    .btn-etapa.e-fechado:hover { border-color: var(--green); color: var(--green); }
    a.funil-etapa { text-decoration: none; color: inherit; display: block; transition: .15s; }
    a.funil-etapa:hover { border-color: var(--amber); transform: translateY(-2px); }
    .btn-etapa { width: auto; margin: 0; padding: 4px 10px; font-size: 11px; font-weight: 700; border-radius: 99px;
      cursor: pointer; border: 1px solid var(--line); background: rgba(255,255,255,.06); color: rgba(255,255,255,.8); transition: .15s; }
    .btn-etapa:hover { transform: none; box-shadow: none; }
    .btn-etapa.e-qualificado:hover { border-color: var(--amber); color: var(--amber); }
    .btn-etapa.e-demo:hover { border-color: var(--blue); color: var(--blue); }
    .btn-etapa.e-perdido:hover { border-color: #fca5a5; color: #fca5a5; }
    .tag.qualificado { background: rgba(252,211,77,.18); color: var(--amber); }
    .tag.demo { background: rgba(96,165,250,.18); color: #93c5fd; }
    .tag.perdido { background: rgba(248,113,113,.15); color: #fca5a5; }
    .tag.frio { background: rgba(103,232,249,.14); color: #67e8f9; }
    .sinal.s-frio { border: 1px solid rgba(103,232,249,.4); color: #67e8f9; background: transparent; }
    .sinal.s-perdido { border: 1px solid rgba(248,113,113,.4); color: #fca5a5; background: transparent; }
    .sinal.s-fechado { border: 1px solid rgba(74,222,128,.4); color: #86efac; background: transparent; }
    .btn-etapa.e-reaquecer:hover, .btn-etapa.e-frio:hover { border-color: #67e8f9; color: #67e8f9; }
    .lead-frio { margin: 0 0 10px; padding: 8px 10px; border-radius: 8px; border: 1px solid rgba(103,232,249,.35);
      background: rgba(103,232,249,.07); font-size: 12.5px; }
    .muted { color: var(--text-soft); }

    /* boxes grid */
    /* aba Interesse (03/12/2026) */
    .kpi-delta { display: block; margin-top: 5px; font-size: 11.5px; color: var(--text-soft); }
    .portas { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; }
    @media (max-width: 1180px) { .portas { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 900px) { .portas { grid-template-columns: minmax(0, 1fr); } }
    .porta-num { font-size: 14px; margin: 10px 0 8px; line-height: 1.5; }
    .porta-num b { font-size: 22px; color: var(--amber); }
    .metricas tr.grupo td { font-weight: 800; color: var(--amber); text-transform: uppercase; font-size: 11px;
      letter-spacing: .08em; padding-top: 16px; text-align: left; }
    .metricas small.obs { display: block; font-size: 11.5px; color: var(--text-soft); font-weight: 400; }
    .boxes { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
    .boxes.boxes-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); } /* 9 quadros: 3x3, sem buraco */
    @media (max-width: 900px) { .boxes.boxes-3 { grid-template-columns: minmax(0, 1fr); } }
    @media (max-width: 900px) { .boxes { grid-template-columns: minmax(0, 1fr); } }
    .box { min-width: 0; overflow: hidden; background: var(--card); border: 1px solid var(--line); border-radius: 16px; padding: 18px;
      backdrop-filter: blur(6px); animation: rise .5s ease both; }
    .box h3 { font-size: 13px; text-transform: uppercase; letter-spacing: .07em; color: var(--text-soft);
      display: flex; align-items: center; gap: 8px; margin-bottom: 14px; }
    .box h3 svg { width: 15px; height: 15px; color: var(--amber); }

    /* bar lists */
    .bars { list-style: none; display: grid; gap: 11px; }
    .bar-top { display: flex; justify-content: space-between; gap: 10px; font-size: 13px; margin-bottom: 4px; min-width: 0; }
    .bar-label { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .bar-value { flex-shrink: 0; font-weight: 700; color: var(--amber); }
    .bar-track { height: 6px; border-radius: 99px; background: rgba(255,255,255,.08); overflow: hidden; }
    .bar-fill { height: 100%; border-radius: 99px; background: linear-gradient(90deg, #f59e0b, var(--amber));
      box-shadow: 0 0 10px rgba(252,211,77,.35); transition: width .6s ease; }

    /* tables */
    .tbl-scroll { overflow-x: auto; }
    table { width: 100%; border-collapse: collapse; font-size: 13px; }
    th, td { text-align: left; padding: 9px 10px; border-bottom: 1px solid rgba(255,255,255,.08); vertical-align: top; white-space: nowrap; }
    td:nth-child(3), td:nth-child(6) { white-space: normal; }
    th { color: var(--text-soft); font-size: 10.5px; text-transform: uppercase; letter-spacing: .07em; }
    tr:hover td { background: rgba(255,255,255,.04); }
    .tag { display: inline-block; padding: 2px 9px; border-radius: 99px; font-size: 11px; font-weight: 600; }
    .tag.novo { background: rgba(96,165,250,.18); color: #93c5fd; }
    .tag.fechado { background: rgba(52,211,153,.18); color: #6ee7b7; }
    .tag.teste { background: rgba(255,255,255,.1); color: var(--text-soft); }
    .tag.zap { background: rgba(52,211,153,.13); color: #6ee7b7; }

    /* login */
    .login { max-width: 370px; margin: 14vh auto 0; background: var(--card); border: 1px solid var(--line);
      border-radius: 20px; padding: 32px; backdrop-filter: blur(8px); animation: rise .4s ease both; }
    .login .brand { justify-content: center; margin-bottom: 20px; }
    input[type=password] { width: 100%; padding: 13px 15px; border-radius: 12px; border: 1px solid rgba(255,255,255,.25);
      background: rgba(255,255,255,.08); color: #fff; font-size: 15px; outline: none; transition: border-color .15s; }
    input[type=password]:focus { border-color: var(--amber); }
    button { width: 100%; margin-top: 13px; padding: 13px; border: 0; border-radius: 12px;
      background: linear-gradient(135deg, var(--amber), #f59e0b); color: #04173a; font-weight: 800; font-size: 14px;
      cursor: pointer; transition: transform .15s, box-shadow .15s; }
    button:hover { transform: translateY(-1px); box-shadow: 0 10px 22px rgba(245,158,11,.3); }
    .err { color: #fca5a5; font-size: 13px; margin-top: 12px; text-align: center; }

    @media (max-width: 640px) {
      .kpi b { font-size: 20px; }
      .wrap { padding-top: 16px; }
    }
  </style>
</head>
<body>
<?php if (!$authed): ?>
  <div class="login">
    <div class="brand">
      <div class="brand-icon"><?= icon('lock') ?></div>
      <div><h1>Painel SVD</h1><p class="sub">Leads &amp; Audiência</p></div>
    </div>
    <form method="post">
      <input type="password" name="senha" placeholder="Senha" autofocus required />
      <button type="submit">Entrar</button>
      <?php if ($error !== ''): ?><p class="err"><?= e($error) ?></p><?php endif; ?>
      <?php if ($expected === ''): ?><p class="err">LEADS_PANEL_PASSWORD não configurada no .env.</p><?php endif; ?>
    </form>
  </div>
<?php else: ?>
  <div class="wrap">
    <div class="topbar">
      <div class="brand">
        <div class="brand-icon"><?= icon('chart') ?></div>
        <div>
          <h1>Painel SVD — Leads &amp; Audiência</h1>
          <p class="sub">sistemavendadireta.com.br · horário de Brasília<?= $ga ? ' · Google atualizado ' . e(brDateTime($ga['gerado_em'] ?? null)) . ' (a cada 3h)' : '' ?></p>
        </div>
      </div>
      <div style="display:flex;gap:9px;align-items:center;">
        <?php $pendente = is_file(__DIR__ . '/../storage/ga-refresh.request'); ?>
        <form method="post" style="margin:0;">
          <button type="submit" name="atualizar_ga" value="1" class="btn-refresh" <?= $pendente ? 'disabled' : '' ?>>
            <?= icon('refresh') ?> <?= $pendente ? 'Atualizando…' : 'Atualizar dados' ?>
          </button>
        </form>
        <a class="sair" href="?sair=1"><?= icon('lock') ?> Sair</a>
      </div>
    </div>

    <?php if (!empty($_GET['atualizando']) || (isset($pendente) && $pendente)): ?>
      <p class="aviso-refresh">Atualização solicitada — os dados do Google chegam em até 1 minuto. Recarregue a página.</p>
    <?php endif; ?>

    <?php
    $totalLeads = $totals['total'] + $totals['zap'];
    $abaIcones = ['visao' => 'gauge', 'interesse' => 'target', 'trafego' => 'globe', 'ads' => 'money',
                  'funil' => 'users', 'encerrados' => 'check', 'historico' => 'clock'];
    $historico = is_file(__DIR__ . '/historico.php') ? (require __DIR__ . '/historico.php') : [];
    $abaBadges = ['funil' => (string) $totalLeads, 'historico' => (string) count($historico),
                  'encerrados' => (string) (($funil['fechado'] ?? 0) + ($funil['perdido'] ?? 0))];
    if ($ads && empty($ads['erro'])) {
        $abaBadges['ads'] = 'R$ ' . num($ads['periodos']['d28']['custo'] ?? 0);
    }
    ?>
    <nav class="tabs">
      <?php foreach (ABAS as $chave => $rot): ?>
        <a class="tab <?= $aba === $chave ? 'ativo' : '' ?>" href="<?= e(abaUrl($chave)) ?>">
          <?= icon($abaIcones[$chave]) ?> <?= e($rot) ?>
          <?php if (!empty($abaBadges[$chave])): ?><span class="badge"><?= e($abaBadges[$chave]) ?></span><?php endif; ?>
        </a>
      <?php endforeach; ?>
    </nav>

    <?php if ($aba === 'visao'): ?>
    <div class="kpis">
      <div class="kpi"><div class="chip c-amber"><?= icon('users') ?></div><div><b><?= $totals['total'] ?></b><span>Leads (form)</span></div></div>
      <div class="kpi"><div class="chip c-blue"><?= icon('clock') ?></div><div><b><?= $totals['ultimos7'] ?></b><span>Últimos 7 dias</span></div></div>
      <div class="kpi"><div class="chip c-green"><?= icon('zap') ?></div><div><b><?= $totals['zap'] ?></b><span>Cliques WhatsApp</span></div></div>
      <div class="kpi"><div class="chip c-green"><?= icon('check') ?></div><div><b><?= $totals['fechados'] ?></b><span>Vendas fechadas</span></div></div>
      <div class="kpi"><div class="chip c-amber"><?= icon('money') ?></div><div><b>R$ <?= number_format($totals['receita'], 0, ',', '.') ?></b><span>Receita registrada</span></div></div>
    </div>

    <?php if ($gaSite): ?>
      <div class="sec"><h2><?= icon('gauge') ?> Audiência (Google Analytics)</h2></div>
      <div class="kpis">
        <div class="kpi"><div class="chip c-blue"><?= icon('users') ?></div><div><b><?= (int) ($gaSite['d7']['usuarios'] ?? 0) ?></b><span>Usuários · 7 dias</span></div></div>
        <div class="kpi"><div class="chip c-blue"><?= icon('eye') ?></div><div><b><?= (int) ($gaSite['d7']['sessoes'] ?? 0) ?></b><span>Sessões · 7 dias</span></div></div>
        <div class="kpi"><div class="chip c-amber"><?= icon('users') ?></div><div><b><?= (int) ($gaSite['d28']['usuarios'] ?? 0) ?></b><span>Usuários · 28 dias</span></div></div>
        <div class="kpi"><div class="chip c-amber"><?= icon('eye') ?></div><div><b><?= (int) ($gaSite['d28']['pageviews'] ?? 0) ?></b><span>Pageviews · 28 dias</span></div></div>
      </div>
    <?php endif; ?>

    <?php if ($ads && empty($ads['erro'])): $p28 = $ads['periodos']['d28']; $pHoje = $ads['periodos']['hoje']; ?>
      <div class="sec">
        <h2><?= icon('money') ?> Investimento em anúncios · 28 dias</h2>
        <span class="muted">hoje: R$ <?= num($pHoje['custo'], 2) ?></span>
      </div>
      <div class="kpis">
        <div class="kpi"><div class="chip c-amber"><?= icon('money') ?></div><div><b>R$ <?= num($p28['custo'], 2) ?></b><span>Investido</span></div></div>
        <div class="kpi"><div class="chip c-blue"><?= icon('target') ?></div><div><b><?= num($p28['cliques']) ?></b><span>Cliques</span></div></div>
        <div class="kpi"><div class="chip c-blue"><?= icon('money') ?></div><div><b>R$ <?= num($p28['cpc_medio'], 2) ?></b><span>CPC médio</span></div></div>
        <div class="kpi"><div class="chip c-green"><?= icon('check') ?></div><div><b><?= num($p28['conversoes'], 1) ?></b><span>Conversões</span></div></div>
        <div class="kpi"><div class="chip c-green"><?= icon('users') ?></div><div><b><?= custoPorLead((float) $p28['custo'], $totals['ultimos7']) ?></b><span>Custo por lead</span></div></div>
      </div>
    <?php endif; ?>

    <?php $serieGeral = ultimosDias($gaSite['diario'] ?? [], 28); ?>
    <?php if (!empty($serieGeral)): ?>
      <div class="box" style="margin-bottom:22px;">
        <h3><?= icon('chart') ?> Evolução de acessos · últimos 28 dias</h3>
        <?= dailyChart($serieGeral) ?>
      </div>
    <?php endif; ?>

    <div class="quicklinks">
      <span class="ql-label"><?= icon('megaphone') ?> LPs da campanha:</span>
      <?php
      $lps = [
          ['Geral', '/sistema-venda-direta/'],
          ['Suplementos', '/sistema-venda-direta/suplementos/'],
          ['Cosméticos', '/sistema-venda-direta/cosmeticos/'],
          ['Afiliados', '/sistema-venda-direta/afiliados/'],
          ['Parceiros', '/sistema-venda-direta/parceiros/'],
          ['Cases', '/cases/'],
          ['Site', '/'],
      ];
      foreach ($lps as [$nome, $path]): ?>
        <a class="ql" href="https://sistemavendadireta.com.br<?= e($path) ?>" target="_blank" rel="noopener"><?= e($nome) ?></a>
      <?php endforeach; ?>
    </div>
    <?php endif; /* fim da aba visao */ ?>

    <?php if ($aba === 'interesse'): $int = $gaSite['interesse'] ?? null; ?>
      <?php if (!$int || empty($int['grupos'])): ?>
        <p class="muted">Os números de interesse chegam na próxima coleta do Google Analytics (a cada 3 horas). Use o botão de atualizar no topo para puxar agora.</p>
      <?php else:
        $g7 = $int['grupos']['d7']; $gA = $int['grupos']['ant7'];
        $pp = static fn (string $per, string $ev): int => (int) ($int[$per][$ev] ?? 0);
        $direto = array_values(array_filter($int['canais'] ?? [], static fn ($l) => $l['nome'] === 'Direct'))[0] ?? null;
        $tabelaCanal = static function (array $linhas, bool $canal): string {
            $h = '<div class="tbl-scroll"><table class="metricas"><tr><th>' . ($canal ? 'Canal' : 'Página de entrada')
               . '</th><th>Visitas</th><th>Engajadas</th><th>Interagiram</th><th>Abriram cadastro</th><th>Leads</th></tr>';
            foreach ($linhas as $l) {
                $robo = $l['sessoes'] >= 10 && $l['engajadas'] * 3 < $l['sessoes'];
                $h .= '<tr><td>' . e($canal ? (CANAIS_INTERESSE[$l['nome']] ?? $l['nome']) : $l['nome']) . '</td><td>' . (int) $l['sessoes']
                    . '</td><td' . ($robo ? ' class="m-alerta" title="Menos de 1 em 3 visitas engajou: muito robô"' : '') . '>' . (int) $l['engajadas']
                    . '</td><td>' . (int) $l['interagiram'] . '</td><td>' . (int) $l['cadastro'] . '</td><td>' . (int) $l['lead'] . '</td></tr>';
            }
            return $h . '</table></div>';
        };
      ?>
        <p class="nota" style="margin:0 0 18px;">Conta <b>pessoas</b>, não cliques. <b>Semana</b> = os 7 dias completos até ontem, comparados com os 7 anteriores.
          <b>Visita engajada</b> = ficou mais de 10 s, viu 2 páginas ou converteu; robô não engaja<?php if ($direto && $direto['sessoes'] > 0): ?>
          (em 28 dias, <?= (int) ($direto['sessoes'] - $direto['engajadas']) ?> das <?= (int) $direto['sessoes'] ?> visitas “diretas” não engajaram)<?php endif; ?>.
          Aparelhos da equipe saem da conta desde 03/12: abra este painel uma vez em cada celular e computador seu, ou entre no site com <b>?interno=1</b>.</p>

        <div class="kpis kpis-4">
          <?= kpiDelta('eye', 'c-blue', (int) $g7['engajadas'], (int) $gA['engajadas'], 'Visitas engajadas · semana') ?>
          <?= kpiDelta('chart', 'c-amber', (int) $g7['interagiram'], (int) $gA['interagiram'], 'Pessoas que interagiram') ?>
          <?= kpiDelta('target', 'c-amber', (int) $g7['cadastro'], (int) $gA['cadastro'], 'Abriram um cadastro') ?>
          <?= kpiDelta('check', 'c-green', (int) $g7['lead'], (int) $gA['lead'], 'Viraram lead') ?>
        </div>

        <div class="sec"><h2><?= icon('users') ?> As portas de entrada · 28 dias</h2><span class="muted">pessoas que abriram o cadastro e que entraram</span></div>
        <div class="portas">
          <?php foreach (PORTAS_INTERESSE as $chave => [$rot, $evCad, $evEntrou]): $ld = $leadsPorPorta[$chave] ?? ['total' => 0, 'pago' => 0]; ?>
            <div class="box">
              <h3><?= e($rot) ?></h3>
              <p class="porta-num"><b><?= $pp('d28', $evCad) ?></b> abriram o cadastro → <b><?= $pp('d28', $evEntrou) ?></b> entraram</p>
              <p class="muted" style="margin:0;font-size:12.5px;"><?= (int) $ld['total'] ?> lead<?= (int) $ld['total'] === 1 ? '' : 's' ?> no banco por esta porta<?= $ld['total'] ? ' (' . (int) $ld['pago'] . ' de anúncio)' : '' ?>. Quem já tinha cadastro entra direto.</p>
            </div>
          <?php endforeach; ?>
        </div>

        <div class="sec"><h2><?= icon('globe') ?> De onde vêm e o que fazem · 28 dias</h2><span class="muted">em vermelho: canal com muito robô</span></div>
        <div class="box" style="margin-bottom:14px;"><?= $tabelaCanal($int['canais'] ?? [], true) ?></div>
        <div class="box"><?= $tabelaCanal($int['entradas'] ?? [], false) ?></div>

        <div class="sec"><h2><?= icon('chart') ?> O que fizeram</h2><span class="muted">pessoas por ação</span></div>
        <div class="box"><div class="tbl-scroll"><table class="metricas">
          <tr><th>Ação</th><th>Semana</th><th>Anterior</th><th>Variação</th><th>28 dias</th><th>Vezes · 28 d</th></tr>
          <?php foreach (ACOES_INTERESSE as $grupo => $acoes): ?>
            <tr class="grupo"><td colspan="6"><?= e($grupo) ?></td></tr>
            <?php foreach ($acoes as $ev => [$rot, $obs]): ?>
              <tr><td><?= e($rot) ?><?php if ($obs !== ''): ?><small class="obs"><?= e($obs) ?></small><?php endif; ?></td>
                <td><?= $pp('d7', $ev) ?></td><td><?= $pp('ant7', $ev) ?></td><td><?= deltaHtml($pp('d7', $ev), $pp('ant7', $ev)) ?></td>
                <td><?= $pp('d28', $ev) ?></td><td><?= (int) ($int['vezes_d28'][$ev] ?? 0) ?></td></tr>
            <?php endforeach; ?>
          <?php endforeach; ?>
        </table></div></div>

        <?php
        // 04/12/2026: Google organico (Search Console via ga-stats.py). Usuario: "SEO rank
        // sera que ta bom das nossas paginas?" — os termos de MMN cairam com o core update
        // de novembro; aqui se ve a recuperacao semana a semana.
        $seo = $ga['organico'] ?? null;
        if ($seo && empty($seo['erro']) && !empty($seo['d28'])): $s28 = $seo['d28']; $s0 = $seo['ant28'];
            $pAgora = (float) $s28['posicao']; $pAntes = (float) $s0['posicao']; ?>
        <div class="sec"><h2><?= icon('globe') ?> Google orgânico</h2><span class="muted">Search Console · 28 dias até <?= e(date('d/m', strtotime((string) $seo['ate']))) ?> (o Google atrasa 3 dias) · comparado com os 28 anteriores</span></div>
        <div class="kpis kpis-4">
          <?= kpiDelta('target', 'c-green', (int) $s28['cliques'], (int) $s0['cliques'], 'Cliques do Google', 'nos 28 anteriores') ?>
          <?= kpiDelta('eye', 'c-blue', (int) $s28['impressoes'], (int) $s0['impressoes'], 'Vezes que apareceu', 'nos 28 anteriores') ?>
          <div class="kpi"><div class="chip c-amber"><?= icon('chart') ?></div><div><b><?= num($pAgora, 1) ?></b><span>Posição média</span>
            <small class="kpi-delta"><?php if (abs($pAgora - $pAntes) < 0.1): ?><span class="muted">=</span><?php elseif ($pAgora < $pAntes): ?><span class="m-bom">▲ subiu</span><?php else: ?><span class="m-alerta">▼ caiu</span><?php endif; ?> · era <?= num($pAntes, 1) ?> (menor é melhor)</small></div></div>
          <div class="kpi"><div class="chip c-blue"><?= icon('users') ?></div><div><b><?= num((float) $s28['ctr'], 1) ?>%</b><span>Clicam quando aparece</span>
            <small class="kpi-delta">era <?= num((float) $s0['ctr'], 1) ?>%</small></div></div>
        </div>
        <div class="box" style="margin-bottom:14px;">
          <h3><?= icon('globe') ?> Posição nas buscas que importam, semana a semana</h3>
          <div class="tbl-scroll"><table class="metricas">
            <tr><th>Busca</th><?php foreach ($seo['semanas'] as $sem): ?><th><?= e($sem) ?></th><?php endforeach; ?><th>28 dias</th><th>Página que aparece</th></tr>
            <?php foreach ($seo['termos'] as $t): ?>
              <tr><td><?= e($t['termo']) ?><small class="obs"><?= (int) $t['impr28'] ?> vezes · <?= (int) $t['cliques28'] ?> clique<?= (int) $t['cliques28'] === 1 ? '' : 's' ?> em 28 dias</small></td>
                <?php foreach ($t['semanas'] as $w): ?><td class="<?= posClasse($w ? (float) $w['pos'] : null) ?>"><?= $w ? num((float) $w['pos'], 1) : '—' ?></td><?php endforeach; ?>
                <td class="<?= posClasse($t['pos28'] !== null ? (float) $t['pos28'] : null) ?>"><b><?= $t['pos28'] !== null ? num((float) $t['pos28'], 1) : '—' ?></b></td>
                <td><?= e($t['pagina'] !== '' ? $t['pagina'] : '—') ?></td></tr>
            <?php endforeach; ?>
          </table></div>
          <p class="nota">Posição 1 = primeiro resultado do Google; verde = primeira página (até 10), vermelho = depois da 20ª. Semana começa na segunda; com poucas buscas por semana o número oscila — olhe a tendência. A queda de novembro coincide com a atualização do Google de 10 a 24/11 (core update).</p>
        </div>
        <div class="box">
          <h3><?= icon('file') ?> Páginas que mais aparecem no Google · 28 dias</h3>
          <div class="tbl-scroll"><table class="metricas">
            <tr><th>Página</th><th>Cliques</th><th>Vezes</th><th>Posição</th><th>Antes</th></tr>
            <?php foreach ($seo['paginas'] as $pg): ?>
              <tr><td><?= e($pg['pagina']) ?></td><td><?= (int) $pg['cliques'] ?></td><td><?= (int) $pg['impressoes'] ?></td>
                <td class="<?= posClasse((float) $pg['posicao']) ?>"><?= num((float) $pg['posicao'], 1) ?></td>
                <td class="muted"><?= $pg['antes'] !== null ? num((float) $pg['antes'], 1) : 'nova' ?></td></tr>
            <?php endforeach; ?>
          </table></div>
        </div>
        <?php elseif ($seo && !empty($seo['erro'])): ?>
          <p class="muted">Google orgânico: o Search Console não respondeu na última coleta (<?= e((string) $seo['erro']) ?>).</p>
        <?php endif; ?>

        <div class="sec"><h2><?= icon('target') ?> Detalhes · 28 dias</h2><span class="muted">coletados desde 03/12</span></div>
        <div class="boxes boxes-3">
          <?php foreach (QUEBRAS_INTERESSE as $k => $rot): $lst = $int['quebras'][$k] ?? []; ?>
            <div class="box">
              <h3><?= e($rot) ?></h3>
              <?= $lst ? barList(array_map(static fn ($r) => ['label' => rotuloQuebra($k, (string) $r['valor']), 'value' => $r['eventos']], $lst))
                       : '<p class="muted">Ainda sem dado: este detalhe começou a ser coletado em 03/12.</p>' ?>
            </div>
          <?php endforeach; ?>
          <div class="box">
            <h3>Visitas vindas de IA</h3>
            <?= !empty($int['fontes_ia']) ? barList(array_map(static fn ($r) => ['label' => $r['fonte'], 'value' => $r['sessoes']], $int['fontes_ia']))
                 : '<p class="muted">Nenhuma visita de ChatGPT, Claude, Perplexity ou Gemini em 28 dias.</p>' ?>
          </div>
        </div>
      <?php endif; ?>
    <?php endif; /* fim da aba interesse */ ?>

    <?php if ($aba === 'trafego' && $gaSite): ?>
      <div class="barra-filtro">
        <span class="bf-label">Período</span>
        <span class="bf-grupo">
          <?php foreach ([7 => '7 dias', 28 => '28 dias', 90 => '90 dias'] as $d => $rot): ?>
            <a class="chip-filtro <?= $diasFiltro === $d ? 'ativo' : '' ?>"
               href="<?= e(abaUrl('trafego', ['dias' => $d, 'pagina' => $paginaSel])) ?>"><?= $rot ?></a>
          <?php endforeach; ?>
        </span>
        <?php if ($paginaSel !== ''): ?>
          <span class="bf-sep"></span>
          <span class="bf-label">Página</span>
          <span class="bf-grupo">
            <a class="chip-filtro ativo" href="<?= e(abaUrl('trafego', ['dias' => $diasFiltro])) ?>">✕ <?= e($paginaSel) ?></a>
          </span>
        <?php endif; ?>
      </div>

      <?php
      $serieGeral = ultimosDias($gaSite['diario'] ?? [], $diasFiltro);
      $seriePagina = $paginaSel !== '' ? ultimosDias($gaSite['paginas_diario'][$paginaSel] ?? [], $diasFiltro) : [];

      // Periodo anterior de mesmo tamanho, pra responder "esta crescendo?".
      // Numero solto nao diz nada: 40 usuarios e bom ou ruim depende do que veio antes.
      $todos = $gaSite['diario'] ?? [];
      $anterior = count($todos) > $diasFiltro
          ? array_slice($todos, max(0, count($todos) - $diasFiltro * 2), $diasFiltro)
          : [];
      $usuarios = somaSerie($serieGeral, 'usuarios');
      $sessoes = somaSerie($serieGeral, 'sessoes');
      $usuariosAntes = somaSerie($anterior, 'usuarios');
      $sessoesAntes = somaSerie($anterior, 'sessoes');
      $variacao = static function (int $agora, int $antes): array {
          if ($antes <= 0) {
              return ['—', 'muted'];
          }
          $pct = ($agora - $antes) / $antes * 100;
          $seta = $pct > 0 ? '▲' : ($pct < 0 ? '▼' : '=');
          return [$seta . ' ' . number_format(abs($pct), 0, ',', '.') . '%',
                  $pct >= 0 ? 'm-bom' : 'm-alerta'];
      };
      [$varUsuarios, $corUsuarios] = $variacao($usuarios, $usuariosAntes);
      [$varSessoes, $corSessoes] = $variacao($sessoes, $sessoesAntes);
      $mediaDia = $serieGeral ? $usuarios / count($serieGeral) : 0;
      ?>

      <div class="kpis kpis-4">
        <div class="kpi"><div class="chip c-blue"><?= icon('users') ?></div>
          <div><b><?= num($usuarios) ?></b><span>Usuários únicos · <?= $diasFiltro ?>d</span></div></div>
        <div class="kpi"><div class="chip c-blue"><?= icon('eye') ?></div>
          <div><b><?= num($sessoes) ?></b><span>Sessões</span></div></div>
        <div class="kpi"><div class="chip c-amber"><?= icon('chart') ?></div>
          <div><b><?= num($mediaDia, 1) ?></b><span>Usuários por dia</span></div></div>
        <div class="kpi"><div class="chip c-green"><?= icon('gauge') ?></div>
          <div><b class="<?= $corUsuarios ?>"><?= e($varUsuarios) ?></b><span>vs. <?= $diasFiltro ?>d anteriores</span></div></div>
      </div>

      <?php if ($anterior): ?>
        <p class="nota">
          Nos <?= $diasFiltro ?> dias anteriores foram <b><?= num($usuariosAntes) ?></b> usuários e
          <b><?= num($sessoesAntes) ?></b> sessões. Agora são <b><?= num($usuarios) ?></b> e
          <b><?= num($sessoes) ?></b> — <?= e($varUsuarios) ?> em usuários e <?= e($varSessoes) ?> em sessões.
        </p>
      <?php endif; ?>

      <?php if ($paginaSel !== ''): ?>
        <div class="box" style="margin-bottom:14px;">
          <h3><?= icon('file') ?> <?= e($paginaSel) ?> · últimos <?= $diasFiltro ?> dias</h3>
          <?php if ($seriePagina): ?>
            <div class="kpis" style="margin:6px 0 18px;">
              <div class="kpi"><div class="chip c-amber"><?= icon('eye') ?></div><div><b><?= number_format(somaSerie($seriePagina, 'views'), 0, ',', '.') ?></b><span>Visualizações</span></div></div>
              <div class="kpi"><div class="chip c-blue"><?= icon('users') ?></div><div><b><?= number_format(somaSerie($seriePagina, 'usuarios'), 0, ',', '.') ?></b><span>Usuários</span></div></div>
              <div class="kpi"><div class="chip c-green"><?= icon('chart') ?></div><div><b><?= number_format(somaSerie($seriePagina, 'views') / max(1, count($seriePagina)), 1, ',', '.') ?></b><span>Média por dia</span></div></div>
            </div>
            <?= dailyChart($seriePagina, 'views', 'usuarios', 'visualizações', 'usuários') ?>
            <div class="tbl-scroll" style="margin-top:18px;max-height:320px;overflow-y:auto;">
              <table>
                <tr><th>Dia</th><th>Visualizações</th><th>Usuários</th></tr>
                <?php foreach (array_reverse($seriePagina) as $d): ?>
                  <tr>
                    <td><?= e(substr($d['data'], 6, 2) . '/' . substr($d['data'], 4, 2) . '/' . substr($d['data'], 0, 4)) ?></td>
                    <td><?= (int) $d['views'] ?></td>
                    <td><?= (int) $d['usuarios'] ?></td>
                  </tr>
                <?php endforeach; ?>
              </table>
            </div>
          <?php else: ?>
            <p class="muted">Sem acessos registrados nessa página no período — experimente ampliar para 90 dias.</p>
          <?php endif; ?>
        </div>
      <?php endif; ?>

      <?php if (!empty($serieGeral)): ?>
        <div class="box" style="margin-bottom:14px;">
          <h3><?= icon('chart') ?> Evolução de acessos do site · últimos <?= $diasFiltro ?> dias</h3>
          <?= dailyChart($serieGeral) ?>
        </div>
      <?php endif; ?>

      <div class="boxes">
        <div class="box">
          <h3><?= icon('target') ?> Eventos-chave · 28d</h3>
          <?= barList($gaEventos) ?>
        </div>
        <div class="box">
          <h3><?= icon('globe') ?> Origem do tráfego · 28d</h3>
          <?= barList(array_map(static fn ($r) => ['label' => $r['fonte'], 'value' => $r['sessoes']], $gaSite['fontes'] ?? [])) ?>
        </div>
        <div class="box">
          <h3><?= icon('file') ?> Páginas acessadas · 28d <span class="muted" style="font-weight:400;text-transform:none;letter-spacing:0;">· clique para ver a evolução</span></h3>
          <?= barList(array_map(static fn ($r) => [
              'label' => $r['pagina'],
              'value' => $r['views'],
              'href' => isset($gaSite['paginas_diario'][$r['pagina']])
                  ? abaUrl('trafego', ['dias' => $diasFiltro, 'pagina' => $r['pagina']])
                  : null,
          ], $gaSite['paginas'] ?? [])) ?>
        </div>
        <?php $campanhas = array_values(array_filter($gaSite['campanhas'] ?? [], static fn ($r) => !in_array($r['campanha'], ['(not set)', '(direct)'], true))); ?>
        <div class="box">
          <h3><?= icon('megaphone') ?> Campanhas · 28d</h3>
          <?php if ($campanhas): ?>
            <div class="tbl-scroll"><table>
              <tr><th>Campanha</th><th>Sessões</th><th>Conversões</th></tr>
              <?php foreach ($campanhas as $row): ?>
                <tr><td><?= e($row['campanha']) ?></td><td><?= (int) $row['sessoes'] ?></td><td><?= e((string) $row['conversoes']) ?></td></tr>
              <?php endforeach; ?>
            </table></div>
          <?php else: ?>
            <p class="muted">Nenhuma sessão de campanha ainda — os UTMs aparecem aqui assim que os anúncios rodarem.</p>
          <?php endif; ?>
        </div>
        <?php if (!empty($gaSite['faixas_simuladas'])): ?>
          <div class="box">
            <h3><?= icon('chart') ?> Faixas simuladas · 28d</h3>
            <?= barList(array_map(static fn ($r) => ['label' => $r['faixa'], 'value' => $r['eventos']], $gaSite['faixas_simuladas'])) ?>
          </div>
        <?php endif; ?>
        <?php if ($porOrigem): ?>
          <div class="box">
            <h3><?= icon('target') ?> Leads por LP de origem</h3>
            <?= barList(array_map(static fn ($r) => ['label' => $r['origem'], 'value' => $r['qtd']], $porOrigem)) ?>
          </div>
        <?php endif; ?>
      </div>
    <?php elseif ($aba === 'trafego'): ?>
      <p class="muted">Snapshot do Google Analytics ainda não gerado. Use “Atualizar dados” no topo.</p>
    <?php endif; /* fim da aba trafego */ ?>

    <?php if ($aba === 'ads'): ?>
      <?php if (!$ads || !empty($ads['erro'])): ?>
        <p class="aviso-refresh">Dados do Google Ads indisponíveis<?= $ads && !empty($ads['erro']) ? ': ' . e($ads['erro']) : '' ?>.
           <?php if ($ads && str_contains((string) $ads['erro'], 'invalid_grant')): ?>
             <br />O acesso à API do Google Ads expirou — é preciso gerar um novo token
             (<code>python3 automation/ads/renovar-token.py</code>).
           <?php else: ?>
             Use “Atualizar dados” no topo.
           <?php endif; ?>
        </p>
      <?php else:
        if (!empty($ads['aviso'])) {
            echo '<p class="aviso-refresh">' . e($ads['aviso']) . '</p>';
        }
        $periodoAds = (string) ($_GET['p'] ?? 'd28');
        if (!in_array($periodoAds, ['hoje', 'd7', 'd28'], true)) { $periodoAds = 'd28'; }
        $rotPeriodo = ['hoje' => 'Hoje', 'd7' => '7 dias', 'd28' => '28 dias'][$periodoAds];
        $p = $ads['periodos'][$periodoAds];
        $linhas = $ads['campanhas'][$periodoAds];
        $leadsNoPeriodo = $periodoAds === 'd28' ? $totals['total'] : $totals['ultimos7'];
      ?>
      <div class="barra-filtro">
        <span class="bf-label">Período</span>
        <span class="bf-grupo">
          <?php foreach (['hoje' => 'Hoje', 'd7' => '7 dias', 'd28' => '28 dias'] as $k => $rot): ?>
            <a class="chip-filtro <?= $periodoAds === $k ? 'ativo' : '' ?>"
               href="<?= e(abaUrl('ads', ['p' => $k])) ?>"><?= $rot ?></a>
          <?php endforeach; ?>
        </span>
        <span class="bf-sep"></span>
        <a class="chip-filtro" href="<?= e(abaUrl('funil', ['exportar' => 'ads'])) ?>"
           title="CSV no formato de upload de conversões offline do Google Ads">
          <?= icon('chart') ?> Exportar conversões
        </a>
      </div>

      <div class="kpis kpis-4">
        <div class="kpi"><div class="chip c-amber"><?= icon('money') ?></div><div><b>R$ <?= num($p['custo'], 2) ?></b><span>Custo · <?= e($rotPeriodo) ?></span></div></div>
        <div class="kpi"><div class="chip c-blue"><?= icon('target') ?></div><div><b><?= num($p['cliques']) ?></b><span>Cliques</span></div></div>
        <div class="kpi"><div class="chip c-blue"><?= icon('eye') ?></div><div><b><?= num($p['impressoes']) ?></b><span>Impressões</span></div></div>
        <div class="kpi"><div class="chip c-blue"><?= icon('chart') ?></div><div><b><?= num($p['ctr'], 2) ?>%</b><span>CTR</span></div></div>
        <div class="kpi"><div class="chip c-amber"><?= icon('money') ?></div><div><b>R$ <?= num($p['cpc_medio'], 2) ?></b><span>CPC médio</span></div></div>
        <div class="kpi"><div class="chip c-green"><?= icon('check') ?></div><div><b><?= num($p['conversoes'], 1) ?></b><span>Conversões</span></div></div>
        <div class="kpi"><div class="chip c-green"><?= icon('money') ?></div><div><b><?= $p['conversoes'] > 0 ? 'R$ ' . num($p['custo_por_conversao'], 2) : '—' ?></b><span>Custo / conv.</span></div></div>
        <div class="kpi"><div class="chip c-green"><?= icon('target') ?></div><div><b><?= num($p['taxa_conversao'], 2) ?>%</b><span>Taxa de conv.</span></div></div>
      </div>

      <div class="box" style="margin-bottom:14px;">
        <h3><?= icon('megaphone') ?> Desempenho por campanha · <?= e($rotPeriodo) ?></h3>
        <?php if ($linhas): ?>
          <div class="tbl-scroll"><table class="metricas">
            <thead>
              <tr>
                <th>Campanha</th><th>Status</th><th>Cliques</th><th>Impr.</th><th>CTR</th>
                <th>CPC méd.</th><th>Custo</th><th>Conv.</th><th>Custo/conv.</th><th>Taxa conv.</th><th>Impr. perdidas</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($linhas as $row): ?>
                <tr>
                  <td><?= e($row['nome']) ?></td>
                  <td><span class="tag <?= $row['status'] === 'ENABLED' ? 'fechado' : 'teste' ?>"><?= $row['status'] === 'ENABLED' ? 'ativa' : 'pausada' ?></span></td>
                  <td><?= num($row['cliques']) ?></td>
                  <td><?= num($row['impressoes']) ?></td>
                  <td><?= num($row['ctr'], 2) ?>%</td>
                  <td>R$ <?= num($row['cpc_medio'], 2) ?></td>
                  <td><b>R$ <?= num($row['custo'], 2) ?></b></td>
                  <td class="<?= $row['conversoes'] > 0 ? 'm-bom' : 'm-alerta' ?>"><?= num($row['conversoes'], 1) ?></td>
                  <td><?= $row['conversoes'] > 0 ? 'R$ ' . num($row['custo_por_conversao'], 2) : '—' ?></td>
                  <td><?= num($row['taxa_conversao'], 2) ?>%</td>
                  <td class="muted"><?php
                    $perdas = [];
                    if (!empty($row['perdida_orcamento'])) { $perdas[] = num($row['perdida_orcamento'], 1) . '% orç.'; }
                    if (!empty($row['perdida_ranking'])) { $perdas[] = num($row['perdida_ranking'], 1) . '% rank'; }
                    echo $perdas ? e(implode(' · ', $perdas)) : '—';
                  ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
            <tfoot>
              <tr>
                <td>Total</td><td></td>
                <td><?= num($p['cliques']) ?></td><td><?= num($p['impressoes']) ?></td>
                <td><?= num($p['ctr'], 2) ?>%</td><td>R$ <?= num($p['cpc_medio'], 2) ?></td>
                <td>R$ <?= num($p['custo'], 2) ?></td><td><?= num($p['conversoes'], 1) ?></td>
                <td><?= $p['conversoes'] > 0 ? 'R$ ' . num($p['custo_por_conversao'], 2) : '—' ?></td>
                <td><?= num($p['taxa_conversao'], 2) ?>%</td><td></td>
              </tr>
            </tfoot>
          </table></div>
          <p class="nota">
            No período: <b>R$ <?= num($p['custo'], 2) ?></b> investidos e <b><?= num($p['cliques']) ?></b> cliques.
            Entraram <b><?= (int) $leadsNoPeriodo ?></b> leads no site, o que dá
            <b><?= custoPorLead((float) $p['custo'], (int) $leadsNoPeriodo) ?></b> por lead.
            <?php if ($p['cliques'] > 0 && $p['conversoes'] == 0): ?>
              <br />Nenhuma conversão registrada pelo Google ainda — confira abaixo se as ações de conversão estão ativas.
            <?php endif; ?>
          </p>
        <?php else: ?>
          <p class="muted">Nenhuma campanha com atividade nesse período.</p>
        <?php endif; ?>
      </div>

      <?php $serieAds = ultimosDias($ads['diario'] ?? [], $periodoAds === 'hoje' ? 7 : ($periodoAds === 'd7' ? 7 : 28)); ?>
      <?php if (count($serieAds) > 1): ?>
        <div class="box" style="margin-bottom:14px;">
          <h3><?= icon('chart') ?> Investimento diário</h3>
          <?= dailyChart($serieAds, 'custo', 'cliques', 'reais', 'cliques', 2) ?>
        </div>
      <?php endif; ?>

      <div class="boxes">
        <?php $campHoje = $gaSite['campanhas_periodo'][$periodoAds] ?? []; ?>
        <div class="box">
          <h3><?= icon('globe') ?> Acessos por campanha (Analytics) · <?= e($rotPeriodo) ?></h3>
          <?php if ($campHoje): ?>
            <div class="tbl-scroll"><table class="metricas">
              <thead><tr><th>Campanha</th><th>Sessões</th><th>Conv.</th><th>Rejeição</th><th>Tempo</th></tr></thead>
              <tbody>
                <?php foreach ($campHoje as $row): ?>
                  <tr>
                    <td><?= e($row['campanha']) ?><br /><span class="muted" style="font-size:11px;"><?= e($row['origem']) ?></span></td>
                    <td><?= (int) $row['sessoes'] ?></td>
                    <td><?= num($row['conversoes'], 1) ?></td>
                    <td class="<?= $row['rejeicao'] >= 90 ? 'm-alerta' : '' ?>"><?= num($row['rejeicao'], 0) ?>%</td>
                    <td><?= num($row['duracao'], 0) ?>s</td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table></div>
            <p class="nota">Cliques cobrados pelo Google costumam ser <b>mais</b> que as sessões daqui: quem
              fecha antes da página carregar não vira sessão. Diferença muito grande indica clique acidental.</p>
          <?php else: ?>
            <p class="muted">Nenhuma sessão de campanha no período.</p>
          <?php endif; ?>
        </div>

        <div class="box">
          <h3><?= icon('file') ?> Onde o clique de campanha cai · 28d</h3>
          <?php $lpPagas = $gaSite['landing_pagas'] ?? []; ?>
          <?php if ($lpPagas): ?>
            <div class="tbl-scroll"><table class="metricas">
              <thead><tr><th>Página de entrada</th><th>Sessões</th><th>Rejeição</th></tr></thead>
              <tbody>
                <?php foreach ($lpPagas as $row): ?>
                  <tr>
                    <td><?= e($row['pagina'] !== '' ? $row['pagina'] : '(não informada)') ?><br />
                        <span class="muted" style="font-size:11px;"><?= e($row['campanha']) ?></span></td>
                    <td><?= (int) $row['sessoes'] ?></td>
                    <td class="<?= $row['rejeicao'] >= 90 ? 'm-alerta' : '' ?>"><?= num($row['rejeicao'], 0) ?>%</td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table></div>
          <?php else: ?>
            <p class="muted">Sem dados de página de entrada por campanha.</p>
          <?php endif; ?>
        </div>

        <?php $convCfg = $ads['conversoes_config'] ?? []; ?>
        <?php if ($convCfg): ?>
          <div class="box" style="grid-column:1/-1;">
            <h3><?= icon('target') ?> Ações de conversão configuradas no Google Ads</h3>
            <div class="tbl-scroll"><table class="metricas">
              <thead><tr><th>Ação</th><th>Status</th><th>Categoria</th><th>Usada para lances</th></tr></thead>
              <tbody>
                <?php foreach ($convCfg as $row): ?>
                  <tr>
                    <td><?= e($row['nome']) ?></td>
                    <td class="<?= $row['status'] !== 'ENABLED' ? 'm-alerta' : 'm-bom' ?>"><?= e(strtolower($row['status'])) ?></td>
                    <td class="muted"><?= e(strtolower($row['categoria'])) ?></td>
                    <td><?= $row['principal'] ? 'sim' : '—' ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table></div>
            <p class="nota">As ações vindas do GA4 (<b>generate_lead</b>, <b>whatsapp_click</b>, <b>purchase</b>)
              precisam estar <b>ativas</b> para o Google contar conversão. Se aparecerem como “hidden”,
              nenhuma conversão será registrada mesmo com lead entrando no site.</p>
          </div>
        <?php endif; ?>
      </div>
      <?php endif; ?>
    <?php endif; /* fim da aba ads */ ?>

    <?php if ($aba === 'funil' || $aba === 'encerrados'): /* as duas abas usam o mesmo card de lead */ ?>
    <?php if ($aba === 'funil'): ?>
    <div class="kpis">
      <div class="kpi"><div class="chip c-amber"><?= icon('users') ?></div><div><b><?= $totals['total'] ?></b><span>Leads (form)</span></div></div>
      <div class="kpi"><div class="chip c-blue"><?= icon('clock') ?></div><div><b><?= $totals['ultimos7'] ?></b><span>Últimos 7 dias</span></div></div>
      <div class="kpi"><div class="chip c-green"><?= icon('zap') ?></div><div><b><?= $totals['zap'] ?></b><span>Cliques WhatsApp</span></div></div>
      <div class="kpi"><div class="chip c-green"><?= icon('check') ?></div><div><b><?= $totals['fechados'] ?></b><span>Vendas fechadas</span></div></div>
      <div class="kpi"><div class="chip c-amber"><?= icon('money') ?></div><div><b>R$ <?= num($totals['receita']) ?></b><span>Receita registrada</span></div></div>
    </div>

    <?php
    // 03/12/2026 — PROXIMOS PASSOS (inc/proximos-passos.php). Usuario: "se o lead nao
    // caminhou, a gente mandar mensagem. Vamos montar essa camada de estrategia".
    // Nada sai sozinho: mensagem sugerida + botao do WhatsApp pro comercial.
    $fila = [];
    foreach ($ativosFollow as $lf) {
        $jrF = jornadaDoLead($lf, $ativosFollow);
        $passo = proximoPasso($lf, $jrF);
        if ($passo) {
            $fila[] = [$lf, $passo, $jrF];
        }
    }
    $ordemNivel = ['quente' => 0, 'd1' => 1, 'd7' => 2];
    usort($fila, static fn ($a, $b) => [$ordemNivel[$a[1]['nivel']], $a[1]['dias']] <=> [$ordemNivel[$b[1]['nivel']], $b[1]['dias']]);
    ?>
    <div class="sec"><h2><?= icon('zap') ?> Próximos passos <span class="muted" style="font-weight:400;font-size:12px;">· <?= count($fila) ?> lead<?= count($fila) === 1 ? '' : 's' ?> pedindo ação · nada é enviado sozinho</span></h2></div>
    <?php if (!$fila): ?>
      <p class="muted" style="margin:-4px 0 18px;">Ninguém parado agora. Entra aqui quem voltou ao site depois do cadastro (72 h), quem está como novo há 1 dia ou mais e quem está parado há 7 dias.</p>
    <?php else: ?>
    <div class="passos">
      <?php foreach ($fila as [$lf, $passo, $jrF]): $wa = passosWhats($lf, $passo['msg']); ?>
        <article class="passo passo-<?= e($passo['nivel']) ?>">
          <p class="passo-topo"><span class="passo-nivel"><?= e(PASSOS_NIVEIS[$passo['nivel']][0]) ?></span> <span class="muted">· <?= e(PASSOS_NIVEIS[$passo['nivel']][1]) ?></span></p>
          <p class="passo-nome"><?= e($lf['nome'] ?: 'Sem nome') ?> <span class="muted">· <?= e(brDateTime($lf['created_at'])) ?></span></p>
          <p class="passo-motivo"><?= e($passo['motivo']) ?></p>
          <?php if ($jrF): ?><details class="passo-ctx"><summary>contexto da navegação</summary><p><?= e(jornadaTexto($jrF)) ?></p></details><?php endif; ?>
          <blockquote class="passo-msg"><?= e($passo['msg']) ?></blockquote>
          <div class="passo-acoes">
            <?php if ($wa !== ''): ?><a class="passo-btn" href="<?= e($wa) ?>" target="_blank" rel="noopener"><?= icon('zap') ?> Abrir no WhatsApp</a><?php endif; ?>
            <button type="button" class="jr-copiar" data-copiar="<?= e($passo['msg']) ?>">copiar mensagem</button>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="sec"><h2><?= icon('target') ?> Etapas <span class="muted" style="font-weight:400;font-size:12px;">· clique para filtrar a lista</span></h2></div>
    <div class="funil">
      <?php
      $etapasFunil = [
          'novo' => ['Novos', 'novo'],
          'zap' => ['Cliques WhatsApp', 'zap'],
          'qualificado' => ['Qualificados', 'qualificado'],
          'demo' => ['Demo agendada', 'demo'],
          'frio' => ['Frios', 'frio'],
      ];
      foreach ($etapasFunil as $chave => [$rot, $cls]): ?>
        <a class="funil-etapa" href="<?= e(abaUrl('funil', ['etapa' => $chave])) ?>">
          <b><?= (int) ($funil[$chave] ?? 0) ?></b>
          <span class="tag <?= $cls ?>"><?= $rot ?></span>
        </a>
      <?php endforeach; ?>
    </div>

    <div class="barra-filtro">
      <span class="bf-label">Mostrar</span>
      <span class="bf-grupo">
        <?php
        $filtrosEtapa = ['' => 'Todos', 'novo' => 'Novos', 'zap' => 'WhatsApp', 'qualificado' => 'Qualificados',
                         'demo' => 'Reunião', 'frio' => 'Frios', 'teste' => 'Testes', 'robo' => 'Robô'];
        foreach ($filtrosEtapa as $chave => $rot): ?>
          <a class="chip-filtro <?= $etapaSel === $chave ? 'ativo' : '' ?>"
             href="<?= e(abaUrl('funil', ['etapa' => $chave])) ?>"><?= $rot ?></a>
        <?php endforeach; ?>
      </span>
      <span class="bf-sep"></span>
      <a class="chip-filtro" href="?exportar=ads" title="CSV no formato de upload de conversões offline do Google Ads">
        <?= icon('chart') ?> Exportar conversões
      </a>
    </div>

    <details class="zap-anuncio">
      <summary><?= icon('zap') ?> Registrar conversa do WhatsApp do anúncio</summary>
      <p class="muted">Para quem chamou pelo botão de WhatsApp do próprio anúncio. Essa pessoa não passa pelo site,
        então só entra aqui se for registrada. O telefone fica só neste painel.</p>
      <p class="muted">A mensagem pronta diz a campanha (desde 15/12/2026):
        "…<strong>quero saber mais</strong>." é a <strong>Pesquisa</strong>;
        "…<strong>quero conhecer o sistema</strong>." é a <strong>Performance Max</strong>.
        Antes de 15/12 as duas usavam "quero saber mais": nesse caso, "Não sei".</p>
      <form method="post" class="zap-anuncio-form">
        <input type="hidden" name="registrar_zap_anuncio" value="1">
        <label>WhatsApp <input name="telefone" required inputmode="tel" placeholder="+55 11 99999-9999"></label>
        <label>Nome <input name="nome" maxlength="90" placeholder="como aparece no WhatsApp"></label>
        <label>Quando chegou <input type="datetime-local" name="quando" value="<?= e((new DateTimeImmutable('now', new DateTimeZone('America/Sao_Paulo')))->format('Y-m-d\TH:i')) ?>"></label>
        <label>Campanha <select name="campanha">
          <?php foreach (ZAP_ANUNCIO_CAMPANHAS as $k => $rot): ?><option value="<?= e($k) ?>"<?= $k === '' ? ' selected' : '' ?>><?= e($rot) ?></option><?php endforeach; ?>
        </select></label>
        <label class="zap-anuncio-msg">Mensagem (se escreveu algo além da pronta) <input name="mensagem" maxlength="500"></label>
        <button type="submit">Registrar</button>
      </form>
    </details>
    <?php if (!empty($_GET['zap_ok'])): ?>
      <p class="aviso-refresh">Conversa registrada como lead novo, com origem "WhatsApp do anúncio".</p>
    <?php elseif (!empty($_GET['zap_ja'])): ?>
      <p class="aviso-refresh">Esse número já está no painel (lead #<?= (int) $_GET['zap_ja'] ?>). Nada foi duplicado.</p>
    <?php elseif (!empty($_GET['zap_volta'])): ?>
      <p class="aviso-refresh">Esse número estava como <?= e(ROTULO_ETAPA[(string) ($_GET['zap_antes'] ?? '')] ?? 'perdido') ?> (lead #<?= (int) $_GET['zap_volta'] ?>)
        e voltou: foi para Entraram, com o histórico guardado.</p>
    <?php elseif (!empty($_GET['zap_erro'])): ?>
      <p class="aviso-refresh">Não deu para registrar: confira o número com DDD.</p>
    <?php endif; ?>
    <?php endif; /* fim da parte so do funil */ ?>

    <?php if ($aba === 'encerrados'):
      $fechE = array_values(array_filter($leads, static fn ($l) => $l['status'] === 'fechado'));
      $perdE = array_values(array_filter($leads, static fn ($l) => $l['status'] === 'perdido'));
      $receitaE = array_sum(array_map(static fn ($l) => (float) ($l['close_value'] ?? 0), $fechE));
      $taxaE = ($fechE || $perdE) ? (int) round(100 * count($fechE) / (count($fechE) + count($perdE))) : null;
      // de que etapa saiu quem se perdeu (o historico de etapas comeca em 15/12/2026)
      $perdeuDe = [];
      foreach ($perdE as $l) {
          $ult = null;
          foreach (array_reverse($etapasLead[(int) $l['id']] ?? []) as $x) {
              if ($x['para'] === 'perdido') { $ult = $x; break; }
          }
          $k = $ult ? (ROTULO_ETAPA[(string) $ult['de']] ?? ((string) $ult['de'] ?: 'sem etapa')) : 'antes do histórico';
          $perdeuDe[$k] = ($perdeuDe[$k] ?? 0) + 1;
      }
      arsort($perdeuDe);
      $origemE = [];
      foreach ($leads as $l) {
          $o = origemLegivel($l)['rotulo'];
          $origemE[$o] = $origemE[$o] ?? ['fechado' => 0, 'perdido' => 0];
          $origemE[$o][$l['status']]++;
      }
      uasort($origemE, static fn ($a, $b) => array_sum($b) <=> array_sum($a));
    ?>
    <div class="kpis">
      <div class="kpi"><div class="chip c-green"><?= icon('check') ?></div><div><b><?= count($fechE) ?></b><span>Vendas fechadas</span></div></div>
      <div class="kpi"><div class="chip c-amber"><?= icon('money') ?></div><div><b>R$ <?= num($receitaE) ?></b><span>Receita registrada</span></div></div>
      <div class="kpi"><div class="chip c-blue"><?= icon('users') ?></div><div><b><?= count($perdE) ?></b><span>Perdidos</span></div></div>
      <div class="kpi"><div class="chip c-blue"><?= icon('target') ?></div><div><b><?= $taxaE === null ? '—' : $taxaE . '%' ?></b><span>Fecharam, dos encerrados</span></div></div>
    </div>
    <p class="muted" style="margin:-4px 0 18px;">Quem fechou ou se perdeu sai do funil e fica guardado aqui com o caminho de etapas,
      para e-mail marketing, remarketing ou caso a pessoa volte. Se voltar ao site, aparece em Próximos passos e chega o alerta
      por e-mail; se chamar de novo pelo WhatsApp do anúncio, o registro devolve para Entraram. Guarda: até 24 meses parado
      (página de privacidade); quem pediu descadastro não recebe e-mail.</p>
    <?php if ($origemE): ?>
    <div class="sec"><h2><?= icon('globe') ?> Por origem</h2></div>
    <div class="box" style="margin-bottom:14px;"><div class="tbl-scroll"><table class="metricas">
      <tr><th>Origem</th><th>Vendas</th><th>Perdidos</th></tr>
      <?php foreach ($origemE as $o => $q): ?>
        <tr><td><?= e($o) ?></td><td><?= (int) $q['fechado'] ?></td><td><?= (int) $q['perdido'] ?></td></tr>
      <?php endforeach; ?>
    </table></div></div>
    <?php endif; ?>
    <?php if ($perdeuDe): ?>
    <p class="muted" style="margin:0 0 18px;"><b>Perdidos saíram de:</b>
      <?= e(implode(' · ', array_map(static fn ($k, $v) => "$k $v", array_keys($perdeuDe), $perdeuDe))) ?></p>
    <?php endif; ?>
    <?php endif; /* cabecalho da aba fechados e perdidos */ ?>
    <?php if (!empty($_GET['apagado'])): ?>
      <p class="aviso-refresh">Dados do lead apagados (cadastro, percurso e e-mails). Cópias de segurança e dados já enviados ao Google seguem o prazo deles.</p>
    <?php endif; ?>
    <?php if (!empty($_GET['marcado'])): ?>
      <p class="aviso-refresh">Etapa registrada — o evento correspondente vai pro Google em até 1 minuto.</p>
    <?php endif; ?>
    <?php if ($dbAviso !== ''): ?>
      <p class="muted"><?= e($dbAviso) ?></p>
    <?php else: ?>
      <?php
      // Kanban: uma coluna por etapa. "novo" e "zap" ficam juntos como entrada —
      // sao a mesma coisa do ponto de vista comercial: alguem chegou e ninguem falou.
      $colunas = $aba === 'encerrados' ? [
          'fechado' => ['Fecharam', ['fechado']],
          'perdido' => ['Perdidos', ['perdido']],
      ] : [
          'entrada' => ['Entraram', ['novo', 'zap']],
          'qualificado' => ['Qualificados', ['qualificado']],
          'demo' => ['Reunião', ['demo']],
          // 15/12/2026: parado mais de 10 dias (automation/leads/follow-up.php). Decisao com o vendedor:
          // reaquecer (volta pra etapa de onde esfriou) ou perdido. Fecharam e Perdidos tem aba propria.
          'frio' => ['Frios', ['frio']],
      ];
      $porColuna = array_fill_keys(array_keys($colunas), []);
      foreach ($leads as $lead) {
          foreach ($colunas as $chave => [$rot, $status]) {
              if (in_array($lead['status'], $status, true)) {
                  $porColuna[$chave][] = $lead;
                  break;
              }
          }
      }
      ?>
      <div class="kanban">
        <?php foreach ($colunas as $chave => [$rotulo, $status]): ?>
          <div class="col-etapa">
            <div class="col-topo">
              <b><?= e($rotulo) ?></b>
              <span class="col-contagem"><?= count($porColuna[$chave]) ?></span>
            </div>

            <?php if (!$porColuna[$chave]): ?>
              <p class="col-vazia">vazio</p>
            <?php endif; ?>

            <?php foreach ($porColuna[$chave] as $lead): ?>
              <?php
              // "Nao informado": cadastro da conversa com IA (so WhatsApp obrigatorio, 03/12)
              $semNome = in_array(trim((string) $lead['nome']), ['', '(clique WhatsApp)', 'Nao informado'], true);
              $ref = '';
              if (preg_match('/ref zap:\s*(\S+)/i', (string) $lead['mensagem'], $m)) { $ref = $m[1]; }
              $org = origemLegivel($lead);
              $nomeHtml = $semNome ? '<span class="muted">sem nome</span>' : e($lead['nome']);
              $idL = (int) $lead['id'];
              // 03/12/2026: "ideal agora e so ter o card, quando clica abre um modal com os dados
              // dele, percurso, entrada, se leu ou nao leu email [...] e uma breve analise de IA"
              $jr = jornadaDoLead($lead, $leads);
              $envL = $enviosFollow[$idL] ?? [];
              $emailsL = array_values(array_filter($envL, static fn ($x) => $x['tipo'] === 'email'));
              $abriuL = count(array_filter($emailsL, static fn ($x) => !empty($x['aberto_em'])));
              $clicouL = count(array_filter($emailsL, static fn ($x) => !empty($x['clique_em'])));
              $tempL = (string) ($lead['ia_temperatura'] ?? '');
              $waL = passosWhats($lead, '');
              ?>
              <button type="button" class="card-lead card-mini" data-abre-lead="<?= $idL ?>">
                <span class="card-nome"><?= $nomeHtml ?></span>
                <span class="card-resumo"><?= e(brDateTime($lead['created_at'])) ?> · <?= e($org['rotulo']) ?></span>
                <span class="card-sinais">
                  <?php if (in_array($lead['status'], ['frio', 'perdido', 'fechado'], true)): /* a IA so le lead aberto: a temperatura sairia velha */
                      $quandoL = substr(brDateTime($lead['status'] === 'fechado' ? ($lead['closed_at'] ?? $lead['status_em'] ?? null) : ($lead['status_em'] ?? null)), 0, 5); ?>
                    <span class="sinal s-<?= e((string) $lead['status']) ?>"><?= ['frio' => 'esfriou', 'perdido' => 'perdido', 'fechado' => 'fechou'][$lead['status']] ?><?= $quandoL !== '-' ? ' em ' . e($quandoL) : '' ?><?= $lead['status'] === 'fechado' && (float) ($lead['close_value'] ?? 0) > 0 ? ' · R$ ' . num((float) $lead['close_value']) : '' ?></span>
                  <?php elseif ($tempL !== '' && isset(TEMPERATURAS_IA[$tempL])): ?><span class="sinal t-<?= e($tempL) ?>"><?= e(TEMPERATURAS_IA[$tempL]) ?></span><?php endif; ?>
                  <?php if ($jr): ?><span class="sinal"><?= (int) $jr['visitas'] ?> visita<?= $jr['visitas'] === 1 ? '' : 's' ?></span><?php endif; ?>
                  <?php if ($jr && $jr['depois'] > 0): ?><span class="sinal s-volta">voltou <?= (int) $jr['depois'] ?>×</span><?php endif; ?>
                  <?php if ($clicouL): ?><span class="sinal s-email">clicou no e-mail</span><?php elseif ($abriuL): ?><span class="sinal s-email">abriu e-mail</span><?php elseif ($emailsL): ?><span class="sinal">e-mail não aberto</span><?php endif; ?>
                </span>
              </button>
              <dialog class="lead-dlg" id="lead-<?= $idL ?>" aria-label="Lead <?= e($semNome ? 'sem nome' : (string) $lead['nome']) ?>">
                <div class="lead-dlg-topo">
                  <div>
                    <p class="lead-dlg-nome"><?= $nomeHtml ?> <span class="tag <?= e((string) $lead['status']) ?>"><?= e(ROTULO_ETAPA[$lead['status']] ?? (string) $lead['status']) ?></span></p>
                    <p class="muted lead-dlg-sub">cadastro em <?= e(brDateTime($lead['created_at'])) ?><?= !empty($lead['servico']) ? ' · ' . e((string) $lead['servico']) : '' ?></p>
                    <?php if (!empty($etapasLead[$idL])): /* 15/12/2026: caminho gravado em inc/lead-etapas.php */ ?>
                      <p class="muted lead-dlg-sub">etapas: <?= e(implode(' → ', array_map(static fn ($x) => (ROTULO_ETAPA[(string) $x['para']] ?? $x['para'])
                          . ' ' . substr(brDateTime($x['em']), 0, 5) . ($x['por'] === 'auto' ? ' (sozinho)' : ''), $etapasLead[$idL]))) ?></p>
                    <?php endif; ?>
                  </div>
                  <div class="lead-dlg-btns">
                    <?php if ($waL !== ''): ?><a class="passo-btn" href="<?= e($waL) ?>" target="_blank" rel="noopener"><?= icon('zap') ?> WhatsApp</a><?php endif; ?>
                    <button type="button" class="lead-dlg-x" data-fecha-lead aria-label="Fechar">×</button>
                  </div>
                </div>
                <div class="lead-dlg-grade">
                  <div class="lead-dlg-col">
                    <section class="lead-sec lead-sec-ia">
                      <h4>Análise da IA</h4>
                      <?php if (!empty($lead['ia_analise'])): ?>
                        <p><?php if ($tempL !== '' && isset(TEMPERATURAS_IA[$tempL])): ?><span class="sinal t-<?= e($tempL) ?>"><?= e(TEMPERATURAS_IA[$tempL]) ?></span> <?php endif; ?><?= e((string) $lead['ia_analise']) ?></p>
                        <?php if (!empty($lead['ia_passo'])): ?><p class="lead-passo"><b>Próximo passo:</b> <?= e((string) $lead['ia_passo']) ?></p><?php endif; ?>
                        <p class="muted lead-nota">análise de <?= e(brDateTime($lead['ia_em'] ?? null)) ?> · o Claude lê o comportamento todo dia de manhã, sem nome nem telefone</p>
                      <?php else: ?>
                        <p class="muted">Ainda sem análise. O Claude lê o comportamento dos leads ativos todo dia às 7h45 e escreve aqui.</p>
                      <?php endif; ?>
                    </section>
                    <section class="lead-sec">
                      <h4>Dados e entrada</h4>
                <p class="card-meta">
                  <?= e(brDateTime($lead['created_at'])) ?>
                  <?php if ($ref !== ''): ?><br />ref <b><?= e($ref) ?></b><?php endif; ?>
                  <?php if (!empty($lead['telefone'])): ?><br /><b><?= e($lead['telefone']) ?></b><?php endif; ?>
                  <?php if (!empty($lead['email'])): ?><br /><?= e($lead['email']) ?><?php endif; ?>
                  <?php if ($lead['close_value'] !== null): ?><br />fechado por <b>R$ <?= num((float) $lead['close_value']) ?></b><?php endif; ?>
                </p>
                <p class="card-origem">
                  <span class="mini-tag <?= e($org['classe']) ?>"><?= e($org['rotulo']) ?></span>
                  <span class="card-onde"><?= $org['onde'] === 'não identificada' ? 'página de entrada não identificada' : 'na ' . e($org['onde']) ?></span>
                </p>
                <div class="card-tags">
                  <?php if (!empty($lead['utm_campaign']) && ($lead['origem'] ?? '') !== 'anuncio-whatsapp'): ?><span class="mini-tag"><?= e($lead['utm_campaign']) ?></span><?php endif; ?>
                  <?php if (!empty($lead['sim_faturamento'])): ?><span class="mini-tag">simulou <?= e($lead['sim_faturamento']) ?></span><?php endif; ?>
                  <?php
                  // 02/12/2026: "salva isso no lead pra gente saber que ele levou a conversa
                  // pra IA" — eventos gravados pelo /lead-evento.php (botao Usar IA do simulador)
                  // 02/12/2026: + "gatilhos [...] quando clica no zap, quando compartilha,
                  // quando usa IA, quando compara" — uma etiqueta por tipo e a linha do tempo
                  $eventosLead = array_values(array_filter((array) json_decode((string) ($lead['eventos'] ?? ''), true), static fn ($ev) => is_array($ev) && isset($ev['tipo'])));
                  $rotTipo = ['ia' => 'levou pra IA', 'zap' => 'chamou no zap', 'compartilhar' => 'compartilhou o plano', 'comparar' => 'comparou planos'];
                  $qtdTipo = array_count_values(array_map(static fn ($ev) => (string) $ev['tipo'], $eventosLead));
                  foreach ($rotTipo as $tipoEv => $rotEv):
                      if (!empty($qtdTipo[$tipoEv])): ?><span class="mini-tag tag-ev tag-ev-<?= e($tipoEv) ?>"><?= e($rotEv) ?><?= $qtdTipo[$tipoEv] > 1 ? ' ×' . (int) $qtdTipo[$tipoEv] : '' ?></span><?php endif;
                  endforeach; ?>
                </div>
                      <?php if ($jr): ?><p class="lead-entrada">Entrou em <b><?= e($jr['entrada'] !== '' ? $jr['entrada'] : '—') ?></b> por <b><?= e($jr['origem']) ?></b> em <?= e(jornadaQuando($jr['primeira'])) ?></p><?php endif; ?>
                    </section>
                    <section class="lead-sec">
                      <h4>E-mails</h4>
                      <?php if (!$envL && empty($lead['optout_em'])): ?>
                        <p class="muted"><?= empty($lead['email']) ? 'Sem e-mail no cadastro: a sequência não se aplica. Contato pelo WhatsApp.' : (in_array($lead['status'], ['novo'], true) ? 'Nada enviado ainda. O D+1 sai 1 dia depois do cadastro (dias úteis, 9h às 18h).' : 'A sequência só roda enquanto o lead está como novo.') ?></p>
                      <?php else: ?>
                        <ul class="lead-emails">
                          <?php foreach ($envL as $ev):
                              $rotE = $ev['tipo'] === 'alerta_volta' ? 'Aviso de volta pro comercial' : 'E-mail ' . strtoupper(str_replace('d', 'D+', (string) $ev['chave'])); ?>
                            <li>
                              <b><?= e($rotE) ?></b> · <?= e(brDateTime($ev['em'])) ?>
                              <?php if ($ev['status'] !== 'enviado'): ?> · <span class="m-alerta"><?= $ev['status'] === 'enviando' ? 'enviando' : 'falhou' ?></span>
                              <?php elseif ($ev['tipo'] === 'email'): ?>
                                <?php if (!empty($ev['clique_em'])): ?> · <span class="m-bom">clicou em <?= e(rotuloCliqueEmail((string) ($ev['clique_url'] ?? ''))) ?> · <?= e(brDateTime($ev['clique_em'])) ?></span>
                                <?php elseif (!empty($ev['aberto_em'])): ?> · <span class="m-bom">abriu <?= e(brDateTime($ev['aberto_em'])) ?><?= (int) ($ev['aberturas'] ?? 0) > 1 ? ' (' . (int) $ev['aberturas'] . '×)' : '' ?></span>
                                <?php else: ?> · <span class="muted">não abriu</span><?php endif; ?>
                              <?php endif; ?>
                            </li>
                          <?php endforeach; ?>
                          <?php if (!empty($lead['optout_em'])): ?><li class="m-alerta">Pediu pra não receber e-mail · <?= e(brDateTime($lead['optout_em'])) ?></li><?php endif; ?>
                        </ul>
                        <p class="muted lead-nota">Abertura é indício (o Apple Mail baixa a imagem sozinho); clique é certeza.</p>
                      <?php endif; ?>
                    </section>
                  </div>
                  <div class="lead-dlg-col">
                    <section class="lead-sec">
                      <h4>Percurso no site</h4>
                      <?php if ($jr): $txtJr = jornadaTexto($jr); ?>
                        <p class="jr-resumo"><b><?= (int) $jr['visitas'] ?> visita<?= $jr['visitas'] === 1 ? '' : 's' ?></b> em <?= (int) $jr['dias'] ?> dia<?= $jr['dias'] === 1 ? '' : 's' ?><?php if ($jr['depois'] > 0): ?> · <span class="jr-volta">voltou <?= (int) $jr['depois'] ?>× depois do cadastro</span><?php endif; ?> · última <?= e(jornadaQuando($jr['ultima'])) ?></p>
                        <p class="jr-texto"><?= e($txtJr) ?></p>
                        <button type="button" class="jr-copiar" data-copiar="<?= e($txtJr) ?>">copiar resumo</button>
                        <ol class="jr-visitas">
                          <?php foreach (array_reverse($jr['lista']) as $v): ?>
                            <li><b><?= e(jornadaQuando($v['inicio'])) ?></b> · <?= e($v['origem'] !== '' ? $v['origem'] : '—') ?><?= $v['tela'] !== '' ? ' · ' . e($v['tela']) : '' ?><?= $v['seg'] >= 10 ? ' · ' . e(jornadaDuracao($v['seg'])) : '' ?>
                              <?php if ($v['paginas']): ?><br /><?= e(implode(' → ', array_slice($v['paginas'], 0, 10))) ?><?= count($v['paginas']) > 10 ? ' …' : '' ?><?php endif; ?>
                              <?php if ($v['eventos']): ?><br /><span class="jr-ev"><?= e(implode(' · ', array_values(array_unique(array_map(static fn ($ev) => JORNADA_MARCOS[$ev['nome']], $v['eventos']))))) ?></span><?php endif; ?></li>
                          <?php endforeach; ?>
                        </ol>
                      <?php else: ?>
                        <p class="muted">Sem percurso registrado: a jornada é gravada desde 03/12, e este cadastro é anterior ou veio de um aparelho que bloqueia cookies.</p>
                      <?php endif; ?>
                <?php if ($eventosLead): ?>
                <ul class="card-ia">
                  <?php foreach (array_slice(array_reverse($eventosLead), 0, 5) as $ev):
                      $tipoEv = (string) $ev['tipo'];
                      $destEv = (string) ($ev['destino'] ?? '');
                      if ($tipoEv === 'ia') { $txtEv = 'levou pra IA: ' . (['chatgpt' => 'ChatGPT', 'claude' => 'Claude', 'copiar' => 'outra IA (copiou o texto)'][$destEv] ?? 'IA'); }
                      elseif ($tipoEv === 'zap') { $txtEv = 'chamou no WhatsApp'; }
                      elseif ($tipoEv === 'compartilhar') { $txtEv = 'compartilhou o plano' . (['celular' => ' pelo celular', 'copiar' => ' (copiou o link)', 'whatsapp' => ' pelo WhatsApp'][$destEv] ?? ''); }
                      elseif ($tipoEv === 'comparar') { $txtEv = 'comparou ' . (int) ($ev['qtd'] ?? 0) . ' planos'; }
                      else { continue; }
                      $modoEv = ['guiado' => 'guiado', 'avancado' => 'avançado', 'escolha' => 'antes de escolher o modo'][$ev['modo'] ?? ''] ?? ''; ?>
                  <li><?= e(brDateTime($ev['em'] ?? null)) ?> · <b><?= e($txtEv) ?></b><?= $modoEv !== '' ? ' · ' . e($modoEv) : '' ?><?php if (!empty($ev['plano'])): ?> · <a href="<?= e($ev['plano']) ?>" target="_blank" rel="noopener">abrir o plano</a><?php endif; ?></li>
                  <?php endforeach; ?>
                </ul>
                <?php endif; ?>
                    </section>
                  </div>
                </div>
                <?php $txtVend = textoVendedor($lead, $jr, $envL, $org); ?>
                <section class="lead-sec lead-vendedor">
                  <h4>Mandar pro vendedor</h4>
                  <p class="muted lead-nota" style="margin:0 0 8px !important;">Mensagem pronta pro WhatsApp: dados, entrada, percurso, análise e o que mandar pro lead.</p>
                  <pre class="lead-msg"><?= e($txtVend) ?></pre>
                  <div class="passo-acoes">
                    <button type="button" class="jr-copiar" data-copiar="<?= e($txtVend) ?>">copiar mensagem</button>
                    <a class="passo-btn" href="https://wa.me/?text=<?= e(rawurlencode($txtVend)) ?>" target="_blank" rel="noopener"><?= icon('zap') ?> Abrir no WhatsApp e escolher o vendedor</a>
                  </div>
                </section>
                <section class="lead-sec lead-acoes">
                  <h4>Ações</h4>
                <form method="post" class="form-nome">
                  <input type="hidden" name="lead_id" value="<?= (int) $lead['id'] ?>" />
                  <input type="text" name="nome_oportunidade" maxlength="90"
                         placeholder="<?= $semNome ? 'Nome da oportunidade' : 'Renomear' ?>"
                         value="<?= $semNome ? '' : e($lead['nome']) ?>" />
                  <button type="submit" name="renomear_lead" value="1" title="Salvar o nome">salvar</button>
                </form>

                <?php if ($lead['status'] === 'frio'):
                    $rotFrio = ROTULO_ETAPA[(string) ($lead['frio_de'] ?? '')] ?? 'novo';
                    $porFrio = '';
                    foreach ($etapasLead[$idL] ?? [] as $x) {
                        if ($x['para'] === 'frio') $porFrio = (string) $x['por'];
                    } ?>
                  <p class="lead-frio"><b>Esfriou em <?= e(brDateTime($lead['status_em'] ?? null)) ?></b>:
                    <?= $porFrio === 'painel' ? 'posto no frio pelo painel' : 'passou mais de 10 dias parado' ?>
                    como <?= e($rotFrio) ?>. Decidir com o vendedor: reaquecer (volta pra essa etapa) ou perdido.</p>
                <?php endif; ?>
                <form method="post" class="card-acoes">
                  <input type="hidden" name="lead_id" value="<?= (int) $lead['id'] ?>" />
                  <?php if ($lead['status'] === 'frio'): ?>
                    <button type="submit" name="marcar_lead" value="reaquecer" class="btn-etapa e-reaquecer"
                            title="Voltar pra <?= e(ROTULO_ETAPA[(string) ($lead['frio_de'] ?? '')] ?? 'novo') ?> e contar os 10 dias de novo">↺ Reaquecer</button>
                  <?php endif; ?>
                  <?php
                  $etapas = [
                      'qualificado' => ['Qualificar', 'Falei com ele: é oportunidade real'],
                      'demo' => ['Reunião', 'Demonstração ou reunião agendada'],
                      'perdido' => ['Perdido', 'Não seguiu'],
                  ];
                  foreach ($etapas as $ch => [$rot, $titulo]):
                      if ($lead['status'] === $ch || $lead['status'] === 'fechado') continue; ?>
                    <button type="submit" name="marcar_lead" value="<?= $ch ?>" class="btn-etapa e-<?= $ch ?>" title="<?= e($titulo) ?>"><?= $rot ?></button>
                  <?php endforeach; ?>
                  <?php if (in_array($lead['status'], ['novo', 'zap', 'qualificado', 'demo'], true)): ?>
                    <button type="submit" name="marcar_lead" value="frio" class="btn-etapa e-frio"
                            title="Não responde: vai pra Frios sem esperar os 10 dias (dá pra reaquecer depois)">Frio</button>
                  <?php endif; ?>
                  <?php if ($lead['status'] !== 'fechado'): ?>
                    <span class="venda-wrap">
                      <input type="text" name="valor" value="3000" class="inp-valor" title="Valor fechado (R$)" inputmode="decimal" />
                      <button type="submit" name="marcar_lead" value="fechado" class="btn-etapa e-fechado" title="Comprou: registra a venda e manda o valor pro Google">Comprou</button>
                    </span>
                  <?php else: ?>
                    <button type="submit" name="marcar_lead" value="novo" class="btn-etapa" title="Reabrir a oportunidade">↺ reabrir</button>
                  <?php endif; ?>
                </form>
                  <form method="post" class="lead-lgpd" onsubmit="return confirm('Apagar todos os dados deste lead? Cadastro, percurso no site e histórico de e-mails somem do painel e não tem volta. Use só a pedido da pessoa (LGPD).');">
                    <input type="hidden" name="lead_id" value="<?= $idL ?>" />
                    <input type="hidden" name="confirma" value="APAGAR" />
                    <button type="submit" name="apagar_lead" value="1">Apagar dados (pedido LGPD)</button>
                  </form>
                </section>
              </dialog>
            <?php endforeach; ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
    <?php endif; /* fim das abas funil e fechados e perdidos */ ?>

    <?php if ($aba === 'historico'): ?>
      <?php
      $areaSel = (string) ($_GET['area'] ?? '');
      $areas = ['ads' => 'Anúncios', 'medicao' => 'Medição', 'painel' => 'Painel', 'site' => 'Site'];
      $lista = $historico;
      if ($areaSel !== '' && isset($areas[$areaSel])) {
          $lista = array_values(array_filter($lista, static fn ($h) => ($h['area'] ?? '') === $areaSel));
      }
      $porArea = [];
      foreach ($historico as $h) { $porArea[$h['area'] ?? '?'] = ($porArea[$h['area'] ?? '?'] ?? 0) + 1; }
      $comEfeito = count(array_filter($historico, static fn ($h) => trim((string) ($h['efeito'] ?? '')) !== ''));
      ?>
      <div class="kpis">
        <div class="kpi"><div class="chip c-amber"><?= icon('check') ?></div><div><b><?= count($historico) ?></b><span>Melhorias aplicadas</span></div></div>
        <div class="kpi"><div class="chip c-green"><?= icon('chart') ?></div><div><b><?= $comEfeito ?></b><span>Com efeito medido</span></div></div>
        <div class="kpi"><div class="chip c-blue"><?= icon('megaphone') ?></div><div><b><?= $porArea['ads'] ?? 0 ?></b><span>Em anúncios</span></div></div>
        <div class="kpi"><div class="chip c-blue"><?= icon('target') ?></div><div><b><?= $porArea['medicao'] ?? 0 ?></b><span>Em medição</span></div></div>
      </div>

      <div class="barra-filtro">
        <span class="bf-label">Área</span>
        <span class="bf-grupo">
          <a class="chip-filtro <?= $areaSel === '' ? 'ativo' : '' ?>" href="<?= e(abaUrl('historico')) ?>">Todas</a>
          <?php foreach ($areas as $k => $rot): if (empty($porArea[$k])) continue; ?>
            <a class="chip-filtro <?= $areaSel === $k ? 'ativo' : '' ?>"
               href="<?= e(abaUrl('historico', ['area' => $k])) ?>"><?= e($rot) ?> <?= (int) $porArea[$k] ?></a>
          <?php endforeach; ?>
        </span>
      </div>

      <?php if (!$lista): ?>
        <p class="muted">Nenhum registro nessa área.</p>
      <?php else: ?>
        <ol class="linha-tempo">
          <?php foreach ($lista as $h): ?>
            <li>
              <div class="lt-marca"></div>
              <div class="lt-corpo">
                <div class="lt-topo">
                  <span class="lt-data"><?= e(brDate($h['data'] ?? '')) ?></span>
                  <span class="tag area-<?= e($h['area'] ?? '') ?>"><?= e($areas[$h['area'] ?? ''] ?? $h['area'] ?? '-') ?></span>
                </div>
                <h4><?= e($h['titulo'] ?? '') ?></h4>
                <?php if (!empty($h['porque'])): ?>
                  <p class="lt-porque"><b>Por quê:</b> <?= e($h['porque']) ?></p>
                <?php endif; ?>
                <?php if (!empty($h['efeito'])): ?>
                  <p class="lt-efeito"><b>Resultado:</b> <?= e($h['efeito']) ?></p>
                <?php else: ?>
                  <p class="lt-pendente">Efeito ainda em observação.</p>
                <?php endif; ?>
              </div>
            </li>
          <?php endforeach; ?>
        </ol>
      <?php endif; ?>
    <?php endif; /* fim da aba historico */ ?>
  </div>
<?php endif; ?>
<?php if ($authed): ?>
<script>
  (function () {
    function abre(id) {
      var d = document.getElementById("lead-" + id);
      if (!d || !d.showModal) return;
      d.showModal();
      try { history.replaceState(null, "", "#lead-" + id); } catch (e) {}
    }
    document.addEventListener("click", function (ev) {
      var c = ev.target.closest && ev.target.closest("[data-abre-lead]");
      if (c) { abre(c.getAttribute("data-abre-lead")); return; }
      var d = ev.target.closest && ev.target.closest("dialog.lead-dlg");
      if (d && (ev.target === d || ev.target.closest("[data-fecha-lead]"))) d.close();
    });
    document.addEventListener("close", function (ev) {
      if (ev.target.matches && ev.target.matches("dialog.lead-dlg")) { try { history.replaceState(null, "", location.pathname + location.search); } catch (e) {} }
    }, true);
    var m = location.hash.match(/^#lead-(\d+)$/);
    if (m) abre(m[1]);
  })();
  document.addEventListener("click", function (ev) {
    var b = ev.target.closest && ev.target.closest("[data-copiar]");
    if (!b) return;
    var orig = b.getAttribute("data-rotulo") || b.textContent;
    b.setAttribute("data-rotulo", orig);
    var volta = function () { b.textContent = "copiado!"; setTimeout(function () { b.textContent = orig; }, 1600); };
    try { navigator.clipboard.writeText(b.getAttribute("data-copiar")).then(volta, function () {}); } catch (e) {}
  });
  /* 03/12/2026: quem entra no painel e da equipe — este aparelho deixa de contar como
     visitante no GA4 (o site manda interno=1; o coletor da aba Interesse exclui). */
  try { localStorage.setItem("svd-interno", "1"); } catch (e) {}
</script>
<?php endif; ?>
</body>
</html>
