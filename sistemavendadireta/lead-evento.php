<?php
/*
 * Marca no lead o que ele fez depois do cadastro (02/12/2026). Usuario: "ai vc ja
 * salva isso no lead pra gente saber que ele levou a conversa pra IA".
 *
 * O botao "Usar IA" do simulador (js/simulador-ia.js) manda o WhatsApp que a pessoa
 * deu no cadastro (localStorage svd-lead-contato, inc/zap-gate.php), qual IA e o link
 * do plano. Aqui acha o lead mais recente com esse telefone (ultimos 60 dias) e
 * acrescenta o evento em leads.eventos (JSON, os 20 ultimos). O painel mostra.
 *
 * Nao da pra escrever texto livre no lead por aqui: evento, destino e modo vem de
 * lista fechada e o plano so entra se for link do proprio simulador. Sem lead com
 * esse telefone, nao grava nada. Responde sempre 204 (nao diz se o telefone existe).
 */
header('Cache-Control: no-store');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    exit;
}

$digitos = preg_replace('/\D+/', '', (string) ($_POST['whatsapp'] ?? '')) ?? '';
$evento = (string) ($_POST['evento'] ?? '');
$destino = (string) ($_POST['destino'] ?? '');
$modo = (string) ($_POST['modo'] ?? '');
$plano = trim((string) ($_POST['plano'] ?? ''));

$destinos = ['chatgpt' => 'ChatGPT', 'claude' => 'Claude', 'copiar' => 'outra IA (copiou o texto)'];
if ($evento !== 'ia' || !isset($destinos[$destino]) || strlen($digitos) < 10 || strlen($digitos) > 13) {
    http_response_code(204);
    exit;
}
if (!in_array($modo, ['guiado', 'avancado', 'escolha'], true)) {
    $modo = '';
}
if ($plano !== '' && (strlen($plano) > 2500 || !preg_match('#^https://sistemavendadireta\.com\.br/simulador/[A-Za-z0-9/?&=%._,~+-]*$#', $plano))) {
    $plano = '';
}

try {
    $pdo = new PDO('sqlite:' . __DIR__ . '/storage/leads.sqlite');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $colunas = array_column($pdo->query('PRAGMA table_info(leads)')->fetchAll(PDO::FETCH_ASSOC), 'name');
    if (!in_array('eventos', $colunas, true)) {
        $pdo->exec('ALTER TABLE leads ADD COLUMN eventos TEXT');
    }
    $st = $pdo->prepare('SELECT id, eventos FROM leads WHERE telefone_digits = ? AND created_at >= ? ORDER BY id DESC LIMIT 1');
    $st->execute([$digitos, date('c', strtotime('-60 days'))]);
    $lead = $st->fetch(PDO::FETCH_ASSOC);
    if (!$lead) {
        http_response_code(204);
        exit;
    }
    $lista = json_decode((string) ($lead['eventos'] ?? ''), true);
    $lista = is_array($lista) ? $lista : [];
    $ultimo = end($lista) ?: null;
    // mesmo clique repetido em menos de 10 minutos nao conta de novo
    $repetido = $ultimo && ($ultimo['tipo'] ?? '') === 'ia' && ($ultimo['destino'] ?? '') === $destino
        && ($ultimo['plano'] ?? '') === $plano && (time() - strtotime((string) ($ultimo['em'] ?? '0'))) < 600;
    if (!$repetido) {
        $lista[] = ['em' => date('c'), 'tipo' => 'ia', 'destino' => $destino, 'modo' => $modo, 'plano' => $plano];
        $lista = array_slice($lista, -20);
        $up = $pdo->prepare('UPDATE leads SET eventos = ? WHERE id = ?');
        $up->execute([json_encode($lista, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), (int) $lead['id']]);
    }
} catch (Throwable $e) {
    @file_put_contents(__DIR__ . '/storage/contact-errors.log', sprintf("[%s] lead-evento falhou: %s\n", date('c'), $e->getMessage()), FILE_APPEND);
}
http_response_code(204);
