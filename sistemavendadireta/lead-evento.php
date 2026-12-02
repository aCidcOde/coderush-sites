<?php
/*
 * Marca no lead o que ele fez depois do cadastro (02/12/2026). Usuario: "ai vc ja
 * salva isso no lead pra gente saber que ele levou a conversa pra IA" e depois
 * "poe gatilhos [...] quando clica no zap, quando compartilha, quando usa IA,
 * quando compara". Tipos: ia, zap, compartilhar, comparar.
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

// 02/12/2026: alem da IA, WhatsApp, compartilhar e comparar ("poe gatilhos pra
// gente saber o comportamento do cliente")
$tipos = [
    'ia' => ['chatgpt', 'claude', 'copiar'],
    'zap' => ['flutuante', 'botao', ''],
    'compartilhar' => ['whatsapp', 'celular', 'copiar', ''],
    'comparar' => [''],
];
if (!isset($tipos[$evento]) || !in_array($destino, $tipos[$evento], true) || strlen($digitos) < 10 || strlen($digitos) > 13) {
    http_response_code(204);
    exit;
}
$qtd = max(0, min(6, (int) ($_POST['qtd'] ?? 0)));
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
    $repetido = $ultimo && ($ultimo['tipo'] ?? '') === $evento && ($ultimo['destino'] ?? '') === $destino
        && ($ultimo['plano'] ?? '') === $plano && (time() - strtotime((string) ($ultimo['em'] ?? '0'))) < 600;
    if (!$repetido) {
        $novo = ['em' => date('c'), 'tipo' => $evento, 'destino' => $destino, 'modo' => $modo, 'plano' => $plano];
        if ($evento === 'comparar') {
            $novo['qtd'] = $qtd;
        }
        $lista[] = $novo;
        $lista = array_slice($lista, -20);
        $up = $pdo->prepare('UPDATE leads SET eventos = ? WHERE id = ?');
        $up->execute([json_encode($lista, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), (int) $lead['id']]);
    }
} catch (Throwable $e) {
    @file_put_contents(__DIR__ . '/storage/contact-errors.log', sprintf("[%s] lead-evento falhou: %s\n", date('c'), $e->getMessage()), FILE_APPEND);
}
http_response_code(204);
