<?php
/*
[Follow-up do SVD — alerta "voltou ao site" pro comercial + sequencia de e-mail pro lead]
@since 2026-12-03
Usuario (03/12): "quantas vezes o cara voltou, ai talvez a gente comecar a pensar em
mandar e-mail [...] se o lead nao caminhou, a gente mandar mensagem. Vamos montar essa
camada de estrategia". Decisoes dele no mesmo dia: alerta por e-mail na hora quando o
lead volta; sequencia D+1, D+4, D+10 pra quem deixou e-mail (textos aprovados antes de ligar).

Roda DENTRO do container, como o usuario do PHP (uid 82) — o mesmo dono dos bancos
SQLite (root criaria -wal/-shm que o PHP nao consegue gravar). Cron do host, 1/min:
  docker exec -u 82 coderush-app php /var/www/html/automation/leads/follow-up.php
Modos:
  --ensaio          mostra o que faria, nao envia nem grava
  --previa=<dir>    gera os e-mails da sequencia (HTML) pra revisao, com lead ficticio

1) ALERTA DE VOLTA (ligado): lead ativo (novo, qualificado, reuniao) cujo aparelho abre
   uma visita nova depois do cadastro. Espera 3 min da visita (pra contar o que ele fez),
   no maximo 1 aviso por lead a cada 12 h, visita de ate 6 h atras. Aparelho da equipe
   (interno) nao conta. Vai pro e-mail que ja recebe os leads.
2) SEQUENCIA (SEQUENCIA_ATIVA): lead "novo" com e-mail, cadastrado a partir de
   SEQUENCIA_DESDE, sem descadastro. D+1, D+4, D+10, em ordem, no maximo 1 a cada 48 h,
   dias uteis 9h-18h. Para quando a etapa muda no painel ou a pessoa se descadastra.
3) FRIO (15/12/2026): lead aberto (novo, clique WhatsApp, qualificado, reuniao) parado ha
   mais de FRIO_DIAS na mesma etapa vai pra etapa "frio"; frio_de guarda de onde veio, pro
   painel reaquecer. Usuario: "quando ele esfriar mais de 10 dias, cria la um pipeline la
   escrito frio, que dai eu decido com o Ale se a gente vai tirar ou nao". Nada e apagado
   nem marcado como perdido sozinho. Quem esta na sequencia so esfria depois do D+10.
   O alerta de volta (1) vale tambem pro lead frio e pro perdido (visita depois de encerrar):
   "ou caso ele volte". A mudanca fica em lead_etapas (inc/lead-etapas.php).
*/
declare(strict_types=1);

const SITE = __DIR__ . '/../../sistemavendadireta';
const SEQUENCIA_ATIVA = true;           // 03/12/2026: textos aprovados ("manda bala")
const SEQUENCIA_DESDE = '2026-12-03';   // so lead cadastrado a partir do dia que ligou
const FRIO_DIAS = 10;                   // 15/12/2026: parado mais que isso na mesma etapa -> "frio"
const FRIO_ETAPAS = ['novo', 'zap', 'qualificado', 'demo'];
const SVD_WHATS = '5511994566726';
const URL_SITE = 'https://sistemavendadireta.com.br';

require_once SITE . '/inc/jornada.php';
require_once SITE . '/inc/proximos-passos.php';
require_once SITE . '/inc/email-svd.php';
require_once SITE . '/inc/lead-etapas.php';
require_once __DIR__ . '/follow-up-textos.php';

$args = getopt('', ['ensaio', 'previa:']);
$ensaio = isset($args['ensaio']);
date_default_timezone_set('UTC');

function logf(string $msg): void
{
    echo '[' . date('c') . '] ' . $msg . "\n";
}

// ------------------------------------------------------------------ previa
if (isset($args['previa'])) {
    $dir = rtrim((string) $args['previa'], '/');
    @mkdir($dir, 0775, true);
    $lead = ['id' => 0, 'nome' => 'Maria Souza', 'email' => 'maria@exemplo.com', 'servico' => ''];
    foreach (['simulador' => 'Simulador — cadastro antes de abrir', 'demo' => 'Demonstração — cadastro antes de abrir',
              'whatsapp' => 'WhatsApp — cadastro antes da conversa'] as $porta => $servico) {
        $lead['servico'] = $servico;
        foreach (['d1', 'd4', 'd10'] as $etapa) {
            if ($etapa !== 'd1' && $porta !== 'simulador') {
                continue; // D+4 e D+10 sao iguais pras tres portas
            }
            [$assunto, $texto, $html] = followupEmail($etapa, $lead, URL_SITE . '/descadastrar/?l=0&t=previa');
            file_put_contents("$dir/$etapa-$porta.html", "<!-- Assunto: $assunto -->\n" . $html);
            file_put_contents("$dir/$etapa-$porta.txt", "Assunto: $assunto\n\n" . $texto);
        }
    }
    logf("previa em $dir");
    exit(0);
}

// ------------------------------------------------------------------ bancos
try {
    $L = new PDO('sqlite:' . SITE . '/storage/leads.sqlite');
    $L->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $L->setAttribute(PDO::ATTR_TIMEOUT, 5);
} catch (Throwable $e) {
    logf('sem banco de leads: ' . $e->getMessage());
    exit(0);
}
$cols = array_column($L->query('PRAGMA table_info(leads)')->fetchAll(PDO::FETCH_ASSOC), 'name');
if (!in_array('visitante', $cols, true)) {
    exit(0); // nenhum lead com jornada ainda (a coluna nasce no primeiro cadastro)
}
foreach (['optout_em', 'status_em', 'frio_de'] as $c) {
    if (!in_array($c, $cols, true) && !$ensaio) {
        $L->exec("ALTER TABLE leads ADD COLUMN $c TEXT");
    }
}
if (!$ensaio) {
    $L->exec('CREATE TABLE IF NOT EXISTS followup_envios (
        id INTEGER PRIMARY KEY AUTOINCREMENT, lead_id INTEGER NOT NULL, tipo TEXT NOT NULL,
        chave TEXT NOT NULL, em TEXT NOT NULL, status TEXT NOT NULL, detalhe TEXT)');
    $L->exec('CREATE INDEX IF NOT EXISTS followup_lead ON followup_envios (lead_id, tipo)');
    // abertura e clique (e/a.php, e/c.php)
    $colsE = array_column($L->query('PRAGMA table_info(followup_envios)')->fetchAll(PDO::FETCH_ASSOC), 'name');
    foreach (['aberto_em' => 'TEXT', 'aberturas' => 'INTEGER NOT NULL DEFAULT 0', 'clique_em' => 'TEXT',
              'cliques' => 'INTEGER NOT NULL DEFAULT 0', 'clique_url' => 'TEXT'] as $c => $tipoC) {
        if (!in_array($c, $colsE, true)) {
            $L->exec("ALTER TABLE followup_envios ADD COLUMN $c $tipoC");
        }
    }
}
$jaFoi = static function (int $leadId, string $tipo, ?string $chave = null, ?int $desde = null) use ($L): bool {
    try {
        $sql = 'SELECT 1 FROM followup_envios WHERE lead_id = ? AND tipo = ?';
        $p = [$leadId, $tipo];
        if ($chave !== null) { $sql .= ' AND chave = ?'; $p[] = $chave; }
        if ($desde !== null) { $sql .= ' AND em >= ?'; $p[] = date('c', $desde); }
        $st = $L->prepare($sql . ' LIMIT 1');
        $st->execute($p);
        return (bool) $st->fetchColumn();
    } catch (Throwable $e) {
        return false; // tabela ainda nao existe (ensaio)
    }
};
$registra = static function (int $leadId, string $tipo, string $chave, string $status, string $detalhe = '') use ($L, $ensaio): void {
    if ($ensaio) {
        return;
    }
    $L->prepare('INSERT INTO followup_envios (lead_id, tipo, chave, em, status, detalhe) VALUES (?, ?, ?, ?, ?, ?)')
      ->execute([$leadId, $tipo, $chave, date('c'), $status, mb_substr($detalhe, 0, 300)]);
};
$agora = time();

// ------------------------------------------------------------------ 1) alerta de volta
$J = jornadaPdo();
$recentes = [];
if ($J) {
    $st = $J->prepare('SELECT DISTINCT vid FROM passos WHERE em >= ? AND interno = 0 AND tipo = "pagina"');
    $st->execute([date('c', $agora - 6 * 3600)]);
    $recentes = $st->fetchAll(PDO::FETCH_COLUMN);
}
if ($recentes) {
    $in = implode(',', array_fill(0, count($recentes), '?'));
    $porVinculo = jornadaLeadsDoVid($recentes);
    $inV = $porVinculo ? ' OR id IN (' . implode(',', $porVinculo) . ')' : '';
    $st = $L->prepare("SELECT * FROM leads WHERE (visitante IN ($in)$inV) AND status IN ('novo','qualificado','demo','frio','perdido')");
    $st->execute($recentes);
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $lead) {
        $id = (int) $lead['id'];
        $vids = array_merge([(string) $lead['visitante']], jornadaVidsVinculados([$id]));
        if (strlen((string) $lead['telefone_digits']) >= 10) {
            $o = $L->prepare('SELECT visitante FROM leads WHERE telefone_digits = ? AND visitante IS NOT NULL');
            $o->execute([$lead['telefone_digits']]);
            $vids = array_merge($vids, $o->fetchAll(PDO::FETCH_COLUMN));
        }
        $jr = jornadaResumo($vids, (string) $lead['created_at']);
        if (!$jr || $jr['depois'] < 1) {
            continue;
        }
        $cad = (int) strtotime((string) $lead['created_at']);
        $volta = null;
        foreach (array_reverse($jr['lista']) as $v) {
            if ($v['inicio'] > $cad + 120) { $volta = $v; break; }
        }
        if (!$volta || $agora - $volta['inicio'] < 180 || $agora - $volta['inicio'] > 6 * 3600) {
            continue;
        }
        // frio ou perdido: so a visita depois de encerrar conta como volta
        if (in_array($lead['status'], ['frio', 'perdido'], true) && $volta['inicio'] <= (int) strtotime((string) ($lead['status_em'] ?: $lead['created_at']))) {
            continue;
        }
        $chave = 'v' . $volta['inicio'];
        if ($jaFoi($id, 'alerta_volta', $chave) || $jaFoi($id, 'alerta_volta', null, $agora - 12 * 3600)) {
            continue;
        }
        [$assunto, $corpo] = alertaVolta($lead, $jr, $volta);
        if ($ensaio) {
            logf("ENSAIO alerta lead #$id: $assunto\n$corpo\n");
            continue;
        }
        $erro = null;
        $ok = svdEnviarEmail(svdEmailEquipe(), $assunto, $corpo, null, null, [], $erro, 'Painel SVD');
        $registra($id, 'alerta_volta', $chave, $ok ? 'enviado' : 'falhou', $ok ? '' : (string) $erro);
        logf("alerta lead #$id " . ($ok ? 'enviado' : 'FALHOU: ' . $erro));
    }
}

// ------------------------------------------------------------------ 2) sequencia
$brt = new DateTimeImmutable('@' . $agora);
$brt = $brt->setTimezone(new DateTimeZone('America/Sao_Paulo'));
$horario = (int) $brt->format('N') <= 5 && (int) $brt->format('G') >= 9 && (int) $brt->format('G') < 18;
if ((SEQUENCIA_ATIVA || $ensaio) && ($horario || $ensaio)) {
    $etapas = ['d1' => 1, 'd4' => 4, 'd10' => 10];
    $st = $L->prepare("SELECT * FROM leads WHERE status = 'novo' AND email IS NOT NULL AND email != '' AND created_at >= ?"
        . (in_array('optout_em', $cols, true) ? ' AND optout_em IS NULL' : ''));
    $st->execute([SEQUENCIA_DESDE]);
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $lead) {
        $id = (int) $lead['id'];
        if (!filter_var($lead['email'], FILTER_VALIDATE_EMAIL) || $jaFoi($id, 'email', null, $agora - 48 * 3600)) {
            continue;
        }
        $dias = ($agora - (int) strtotime((string) $lead['created_at'])) / 86400;
        foreach ($etapas as $etapa => $dia) {
            if ($jaFoi($id, 'email', $etapa)) {
                continue;
            }
            if ($dias < $dia) {
                break;
            }
            if ($ensaio) {
                [$assunto] = followupEmail($etapa, $lead, followupLinkSair($id));
                logf("ENSAIO e-mail $etapa pro lead #$id: $assunto");
                break;
            }
            // registra antes: o id do envio vai no pixel de abertura e nos links rastreados
            $registra($id, 'email', $etapa, 'enviando');
            $envioId = (int) $L->lastInsertId();
            [$assunto, $texto, $html] = followupEmail($etapa, $lead, followupLinkSair($id), $envioId);
            $erro = null;
            $ok = svdEnviarEmail((string) $lead['email'], $assunto, $texto, $html, svdEmailEquipe(),
                ['List-Unsubscribe' => '<' . followupLinkSair($id) . '>', 'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click'],
                $erro, 'Sistema Venda Direta');
            $L->prepare('UPDATE followup_envios SET status = ?, detalhe = ? WHERE id = ?')
              ->execute([$ok ? 'enviado' : 'falhou', $ok ? '' : mb_substr((string) $erro, 0, 300), $envioId]);
            logf("e-mail $etapa lead #$id " . ($ok ? 'enviado' : 'FALHOU: ' . $erro));
            break; // um por vez
        }
    }
}

// ------------------------------------------------------------------ 3) frio
// "Parado" e o mesmo da fila de proximos passos: desde a ultima mudanca de etapa
// (status_em) ou, sem ela, desde o cadastro. A fila chama de "Esfriando" a partir de 7 dias;
// passou de FRIO_DIAS, sai da fila e vira a coluna "Frios" do funil, pra decidir com o vendedor.
if (in_array('frio_de', array_column($L->query('PRAGMA table_info(leads)')->fetchAll(PDO::FETCH_ASSOC), 'name'), true)) {
    $in = implode(',', array_fill(0, count(FRIO_ETAPAS), '?'));
    $st = $L->prepare("SELECT id, status, email, created_at, status_em" . (in_array('optout_em', $cols, true) ? ', optout_em' : '')
        . " FROM leads WHERE status IN ($in) AND julianday('now') - julianday(COALESCE(status_em, created_at)) > " . (int) FRIO_DIAS);
    $st->execute(FRIO_ETAPAS); // o limite vai na consulta: parametro do PDO chega como texto e numero < texto no SQLite
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $lead) {
        $id = (int) $lead['id'];
        $naSequencia = SEQUENCIA_ATIVA && $lead['status'] === 'novo' && filter_var((string) $lead['email'], FILTER_VALIDATE_EMAIL)
            && (string) $lead['created_at'] >= SEQUENCIA_DESDE && empty($lead['optout_em']);
        if ($naSequencia && !$jaFoi($id, 'email', 'd10')) {
            continue; // o ultimo e-mail (D+10) ainda nao saiu: esfria depois dele
        }
        $dias = (int) floor(($agora - (int) strtotime((string) ($lead['status_em'] ?: $lead['created_at']))) / 86400);
        if ($ensaio) {
            logf("ENSAIO lead #$id esfriaria ({$lead['status']}, parado ha $dias dias)");
            continue;
        }
        $up = $L->prepare("UPDATE leads SET frio_de = status, status = 'frio', status_em = ? WHERE id = ? AND status = ?");
        $up->execute([date('c', $agora), $id, $lead['status']]);
        if ($up->rowCount() > 0) {
            leadEtapaRegistra($L, $id, (string) $lead['status'], 'frio', 'auto', date('c', $agora));
            logf("lead #$id esfriou ({$lead['status']}, parado ha $dias dias)");
        }
    }
}

// ------------------------------------------------------------------ 4) prazos de guarda (LGPD)
// Os da /privacidade/: IP e navegador do cadastro, 6 meses; lead parado ha 24 meses e
// anonimizado (cliente que fechou fica: contrato e lei). A navegacao (13 meses) e limpa
// pelo proprio inc/jornada.php. Uma vez por dia, 3h10.
$hora = (new DateTimeImmutable('@' . $agora))->setTimezone(new DateTimeZone('America/Sao_Paulo'))->format('H:i');
if ($hora === '03:10' && !$ensaio) {
    $L->prepare('UPDATE leads SET ip = NULL, user_agent = NULL WHERE created_at < ? AND (ip IS NOT NULL OR user_agent IS NOT NULL)')
      ->execute([date('c', $agora - 183 * 86400)]);
    $limite = date('c', $agora - 730 * 86400);
    $st = $L->prepare("UPDATE leads SET nome = 'Anonimizado (LGPD)', email = NULL, telefone = NULL, telefone_digits = NULL,
        mensagem = NULL, ga_client_id = NULL, gclid = NULL, page_url = NULL, ip = NULL, user_agent = NULL, visitante = NULL, eventos = NULL
        WHERE status != 'fechado' AND nome != 'Anonimizado (LGPD)' AND created_at < ? AND COALESCE(status_em, created_at) < ?");
    $st->execute([$limite, $limite]);
    if ($st->rowCount() > 0) {
        logf('LGPD: ' . $st->rowCount() . ' lead(s) anonimizado(s) por prazo');
    }
}
