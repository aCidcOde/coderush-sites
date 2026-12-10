<?php
/*
[Jornada do visitante — banco, gravacao e resumo pro comercial]
@since 2026-12-03
Usuario: "pra gente dentro do site e saber por onde o cara navegou [...] montar o
contexto e mandar pro comercial depois, por onde o cara foi [...] que ele foi no demo,
que ele foi no simulador, que acessou uma vez, ai acessou no outro dia [...] quantas
vezes o cara voltou".

O GA4 nao entrega a jornada de UMA pessoa (o ga_client_id do lead nao vira consulta na
API), entao o site grava a propria trilha, primeira parte, sem dado pessoal:
  - js/jornada.js da a cada aparelho um id aleatorio (cookie svd_vid + localStorage) e
    manda pagina vista, tempo na pagina e os eventos que ja vao pro GA4 (cadastro,
    demonstracao, simulador, IA...) pro /jornada.php;
  - quem se cadastra (enviar-contato.php) leva o cookie junto: o lead ganha a coluna
    "visitante" e a trilha de antes E de depois do cadastro passa a ter dono;
  - o painel de leads e o e-mail do lead mostram o resumo (jornadaResumo/jornadaTexto).
Sem IP, sem user-agent: so o id aleatorio, o caminho e a origem (UTM/site que mandou).
Guarda 13 meses. Robo (navigator.webdriver, UA de bot) nao grava.
*/

const JORNADA_DB = __DIR__ . '/../storage/jornada.sqlite';
const JORNADA_VISITA_MIN = 30; // minutos parado = a proxima pagina abre visita nova

const JORNADA_MARCOS = [
    'demo_gate_aberto' => 'abriu o cadastro da demonstração',
    'demo_click' => 'entrou na demonstração',
    'simulador_gate_aberto' => 'abriu o cadastro do simulador',
    'simulador_aberto' => 'entrou no simulador',
    'simw_inicio' => 'começou o simulador guiado',
    'simw_resultado' => 'viu o resultado do simulador guiado',
    'simw_pronto' => 'abriu um plano pronto do simulador',
    'simw_avancado' => 'abriu o simulador completo (avançado)',
    'simulador_plano_uso' => 'montou plano no simulador avançado',
    'simulador_salvar' => 'salvou um plano',
    'simulador_carregar' => 'reabriu um plano salvo',
    'simw_comparar' => 'comparou planos',
    'simw_compartilhar' => 'compartilhou o plano',
    'simulador_link' => 'copiou o link do plano',
    'simulador_ia' => 'levou o plano pra uma IA',
    'simw_link_ia' => 'voltou da IA com um plano',
    'simulador_link_ia' => 'voltou da IA com um plano',
    'simulador_plano_pdf' => 'baixou o PDF do plano',
    'telas_sistema' => 'ampliou telas do sistema',
    'cases_lateral' => 'navegou pelos cases',
    'whatsapp_gate_aberto' => 'abriu o cadastro do WhatsApp',
    'whatsapp_click' => 'foi pro WhatsApp',
    'simulador_zap' => 'clicou no WhatsApp dentro do simulador',
    'generate_lead' => 'deixou nome e WhatsApp',
    'ia_gate_aberto' => 'abriu o cadastro da conversa com IA',
    'site_ia' => 'abriu a conversa com IA sobre o site',
];

const JORNADA_PAGINAS = [
    '/' => 'home', '/sistema-mmn/' => 'Sistema MMN', '/sistema-venda-direta/' => 'promoção (Sistema Venda Direta)',
    '/simulador/' => 'simulador', '/simulador/guiado/' => 'simulador guiado', '/cases/' => 'cases', '/blog/' => 'blog',
    '/demonstracao/' => 'demonstração', '/inteligencia-artificial/' => 'IA para MMN', '/wordpress/' => 'WordPress',
];

function jornadaPdo(): ?PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    try {
        $dir = dirname(JORNADA_DB);
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            return null;
        }
        $pdo = new PDO('sqlite:' . JORNADA_DB);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_TIMEOUT, 3);
        $pdo->exec('PRAGMA journal_mode = WAL');
        $pdo->exec('CREATE TABLE IF NOT EXISTS passos (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            em TEXT NOT NULL,
            vid TEXT NOT NULL,
            tipo TEXT NOT NULL,
            nome TEXT NOT NULL,
            dados TEXT,
            interno INTEGER NOT NULL DEFAULT 0
        )');
        $pdo->exec('CREATE INDEX IF NOT EXISTS passos_vid ON passos (vid, em)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS passos_em ON passos (em)');
        // aparelho ligado ao lead por clique no e-mail de follow-up (e/c.php): o lead
        // cadastrou no computador e abriu o e-mail no celular — a jornada junta os dois
        $pdo->exec('CREATE TABLE IF NOT EXISTS vinculos (vid TEXT NOT NULL, lead_id INTEGER NOT NULL, em TEXT NOT NULL, PRIMARY KEY (vid, lead_id))');
        return $pdo;
    } catch (Throwable $e) {
        $pdo = null;
        return null;
    }
}

function jornadaVid($v): string
{
    $v = is_string($v) ? strtolower(trim($v)) : '';
    return preg_match('/^[a-f0-9]{16,32}$/', $v) ? $v : '';
}

function jornadaVincular(string $vid, int $leadId): void
{
    $vid = jornadaVid($vid);
    $pdo = $vid !== '' && $leadId > 0 ? jornadaPdo() : null;
    if ($pdo) {
        try {
            $pdo->prepare('INSERT OR IGNORE INTO vinculos (vid, lead_id, em) VALUES (?, ?, ?)')->execute([$vid, $leadId, date('c')]);
        } catch (Throwable $e) {
        }
    }
}

/** Aparelhos ligados ao lead por clique em e-mail (alem do aparelho do cadastro). */
function jornadaVidsVinculados(array $leadIds): array
{
    $leadIds = array_values(array_filter(array_map('intval', $leadIds)));
    $pdo = $leadIds ? jornadaPdo() : null;
    if (!$pdo) {
        return [];
    }
    try {
        $st = $pdo->prepare('SELECT vid FROM vinculos WHERE lead_id IN (' . implode(',', array_fill(0, count($leadIds), '?')) . ')');
        $st->execute($leadIds);
        return $st->fetchAll(PDO::FETCH_COLUMN);
    } catch (Throwable $e) {
        return [];
    }
}

/** Lead dono de um aparelho por vinculo de e-mail (ou 0). */
function jornadaLeadsDoVid(array $vids): array
{
    $pdo = $vids ? jornadaPdo() : null;
    if (!$pdo) {
        return [];
    }
    try {
        $st = $pdo->prepare('SELECT DISTINCT lead_id FROM vinculos WHERE vid IN (' . implode(',', array_fill(0, count($vids), '?')) . ')');
        $st->execute(array_values($vids));
        return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    } catch (Throwable $e) {
        return [];
    }
}

/** Grava um passo vindo do js/jornada.js. Silencioso: entrada ruim e ignorada. */
function jornadaGravar(array $j): void
{
    $vid = jornadaVid($j['vid'] ?? ($_COOKIE['svd_vid'] ?? ''));
    $tipo = (string) ($j['tipo'] ?? '');
    $nome = (string) ($j['nome'] ?? '');
    if ($vid === '' || !in_array($tipo, ['pagina', 'evento', 'tempo'], true)) {
        return;
    }
    $caminho = '#^/[A-Za-z0-9/_.\-]{0,160}$#';
    if ($tipo === 'evento' ? !preg_match('/^[a-z_]{3,40}$/', $nome) : !preg_match($caminho, $nome)) {
        return;
    }
    $pdo = jornadaPdo();
    if (!$pdo) {
        return;
    }
    try {
        $agora = time();
        // limite por aparelho/dia: loop ou robo que escapou nao enche o banco
        $st = $pdo->prepare('SELECT COUNT(*) FROM passos WHERE vid = ? AND em >= ?');
        $st->execute([$vid, date('c', $agora - 86400)]);
        if ((int) $st->fetchColumn() >= 400) {
            return;
        }
        if ($tipo === 'tempo') {
            // tempo na pagina soma na ultima vez que esta pagina foi vista (ate 2 h atras)
            $seg = max(0, min(3600, (int) ($j['seg'] ?? 0)));
            $st = $pdo->prepare('SELECT id, dados FROM passos WHERE vid = ? AND tipo = "pagina" AND nome = ? AND em >= ? ORDER BY id DESC LIMIT 1');
            $st->execute([$vid, $nome, date('c', $agora - 7200)]);
            $r = $st->fetch(PDO::FETCH_ASSOC);
            if ($r && $seg > 0) {
                $d = json_decode((string) $r['dados'], true) ?: [];
                $d['seg'] = min(7200, (int) ($d['seg'] ?? 0) + $seg);
                $pdo->prepare('UPDATE passos SET dados = ? WHERE id = ?')
                    ->execute([json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), (int) $r['id']]);
            }
            return;
        }
        $dados = [];
        foreach ((array) ($j['dados'] ?? []) as $k => $v) {
            if (count($dados) >= 12) {
                break;
            }
            if (is_string($k) && preg_match('/^[a-z_]{1,20}$/', $k) && (is_string($v) || is_int($v))) {
                $dados[$k] = mb_substr(trim(strip_tags((string) $v)), 0, 80);
            }
        }
        if ($tipo === 'pagina' && !empty($j['titulo']) && is_string($j['titulo'])) {
            $dados['titulo'] = mb_substr(trim(strip_tags($j['titulo'])), 0, 90);
        }
        if ($tipo === 'evento' && isset($j['pagina']) && is_string($j['pagina']) && preg_match($caminho, $j['pagina'])) {
            $dados['pagina'] = $j['pagina'];
        }
        $pdo->prepare('INSERT INTO passos (em, vid, tipo, nome, dados, interno) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([date('c', $agora), $vid, $tipo, $nome,
                       $dados ? json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
                       !empty($j['interno']) ? 1 : 0]);
        if (random_int(1, 400) === 1) {
            $pdo->prepare('DELETE FROM passos WHERE em < ?')->execute([date('c', $agora - 400 * 86400)]);
        }
    } catch (Throwable $e) {
        @file_put_contents(__DIR__ . '/../storage/contact-errors.log',
            sprintf("[%s] jornada falhou: %s\n", date('c'), $e->getMessage()), FILE_APPEND);
    }
}

/** De onde a visita veio, em portugues de gente. */
function jornadaOrigem(array $d): string
{
    $camp = trim((string) ($d['utm_campaign'] ?? ''));
    $med = strtolower((string) ($d['utm_medium'] ?? ''));
    if (!empty($d['gclid']) || in_array($med, ['cpc', 'ppc', 'paid'], true)) {
        return 'Google Ads' . ($camp !== '' ? ' (' . $camp . ')' : '');
    }
    if (!empty($d['utm_source'])) {
        return (string) $d['utm_source'] . ($med !== '' ? ' / ' . $med : '') . ($camp !== '' ? ' (' . $camp . ')' : '');
    }
    $ref = strtolower((string) ($d['ref'] ?? ''));
    if ($ref === '') {
        return 'acesso direto';
    }
    $mapa = ['google.' => 'busca no Google', 'bing.' => 'busca no Bing', 'yahoo.' => 'busca no Yahoo', 'duckduckgo' => 'DuckDuckGo',
             'chatgpt' => 'ChatGPT', 'openai' => 'ChatGPT', 'claude.ai' => 'Claude', 'perplexity' => 'Perplexity', 'gemini' => 'Gemini',
             'copilot' => 'Copilot', 'facebook' => 'Facebook', 'instagram' => 'Instagram', 'linkedin' => 'LinkedIn', 'l.wl.co' => 'link no WhatsApp',
             'whatsapp' => 'link no WhatsApp', 'youtube' => 'YouTube', 'coderush' => 'site da Coderush', 'x.com' => 'X (Twitter)', 't.co' => 'X (Twitter)'];
    foreach ($mapa as $k => $rot) {
        if (strpos($ref, $k) !== false) {
            return $rot;
        }
    }
    return 'link em ' . $ref;
}

function jornadaRotuloPagina(string $caminho, string $titulo = ''): string
{
    $c = rtrim($caminho, '/') . '/';
    if (isset(JORNADA_PAGINAS[$c])) {
        return JORNADA_PAGINAS[$c];
    }
    if (preg_match('#^/20\d\d/\d\d/\d\d/#', $c)) {
        return 'post “' . ($titulo !== '' ? $titulo : basename($c)) . '”';
    }
    if (strpos($c, '/sistema-venda-direta/') === 0) {
        return 'página de ' . basename($c);
    }
    return $titulo !== '' ? $titulo : $caminho;
}

/**
 * Resumo da trilha de um ou mais aparelhos (o mesmo lead em celular e computador).
 * $cadastroEm: quando virou lead — separa o antes do depois (quantas vezes voltou).
 */
function jornadaResumo(array $vids, ?string $cadastroEm = null): ?array
{
    $vids = array_values(array_unique(array_filter(array_map('jornadaVid', $vids))));
    $pdo = $vids ? jornadaPdo() : null;
    if (!$pdo) {
        return null;
    }
    try {
        $in = implode(',', array_fill(0, count($vids), '?'));
        $st = $pdo->prepare("SELECT em, tipo, nome, dados FROM passos WHERE vid IN ($in) ORDER BY em, id LIMIT 4000");
        $st->execute($vids);
        $linhas = $st->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        return null;
    }
    if (!$linhas) {
        return null;
    }
    $cad = $cadastroEm ? (strtotime($cadastroEm) ?: null) : null;
    $tz = new DateTimeZone('America/Sao_Paulo');
    $visitas = [];
    $ultimo = null;
    $planoGuiado = null; // ultimo plano visto no guiado (10/12/2026)
    foreach ($linhas as $r) {
        $t = (int) strtotime((string) $r['em']);
        $d = json_decode((string) $r['dados'], true) ?: [];
        if (!$visitas || ($r['tipo'] === 'pagina' && $t - $ultimo > JORNADA_VISITA_MIN * 60)) {
            $visitas[] = ['inicio' => $t, 'fim' => $t, 'origem' => $r['tipo'] === 'pagina' ? jornadaOrigem($d) : '',
                          'entrada' => $r['tipo'] === 'pagina' ? jornadaRotuloPagina((string) $r['nome'], (string) ($d['titulo'] ?? '')) : '',
                          'paginas' => [], 'eventos' => [], 'seg' => 0, 'tela' => (string) ($d['tela'] ?? '')];
        }
        $i = count($visitas) - 1;
        if ($r['tipo'] === 'pagina') {
            $visitas[$i]['paginas'][] = jornadaRotuloPagina((string) $r['nome'], (string) ($d['titulo'] ?? ''));
            $visitas[$i]['seg'] += (int) ($d['seg'] ?? 0);
        } elseif (isset(JORNADA_MARCOS[$r['nome']])) {
            $visitas[$i]['eventos'][] = ['nome' => (string) $r['nome'], 't' => $t, 'd' => $d];
            if ($r['nome'] === 'simw_resultado' && !empty($d['plano']) && preg_match('/^[0-9][0-9.\-_n]{10,119}$/', (string) $d['plano'])) {
                $planoGuiado = ['t' => $t, 'resultado' => (string) ($d['resultado'] ?? ''), 'codigo' => (string) $d['plano']];
            }
        }
        $visitas[$i]['fim'] = $t;
        $ultimo = $t;
    }
    $dias = [];
    $marcos = [];
    $marcosAntes = [];
    $marcosDepois = [];
    $tempo = 0;
    $paginas = 0;
    $posts = [];
    $antes = 0;
    $depois = 0;
    foreach ($visitas as $v) {
        $dias[(new DateTimeImmutable('@' . $v['inicio']))->setTimezone($tz)->format('Y-m-d')] = true;
        $tempo += $v['seg'];
        $paginas += count($v['paginas']);
        foreach ($v['paginas'] as $p) {
            if (strpos($p, 'post “') === 0) {
                $posts[$p] = true;
            }
        }
        // visita que comeca 2 min depois do cadastro conta como volta (a do cadastro nao)
        $depoisDoCadastro = $cad && $v['inicio'] > $cad + 120;
        if ($cad && $depoisDoCadastro) {
            $depois++;
        } else {
            $antes++;
        }
        foreach ($v['eventos'] as $ev) {
            $rot = JORNADA_MARCOS[$ev['nome']];
            // qual botao de WhatsApp (10/12/2026; o js/jornada.js passou a mandar "botao")
            $bt = (string) ($ev['d']['botao'] ?? '');
            if ($bt !== '' && strpos($ev['nome'], 'whatsapp_') === 0) {
                $rot .= ' (' . (['flutuante' => 'botão do canto', 'cabecalho' => 'topo da página', 'formulario' => 'formulário', 'pagina' => 'botão da página'][$bt] ?? mb_substr($bt, 0, 30)) . ')';
            }
            $marcos[$rot] = ($marcos[$rot] ?? 0) + 1;
            if ($cad && $ev['t'] > $cad) {
                $marcosDepois[$rot] = ($marcosDepois[$rot] ?? 0) + 1;
            } else {
                $marcosAntes[$rot] = ($marcosAntes[$rot] ?? 0) + 1;
            }
        }
    }
    return [
        'visitas' => count($visitas), 'dias' => count($dias), 'primeira' => $visitas[0]['inicio'],
        'ultima' => end($visitas)['fim'], 'origem' => $visitas[0]['origem'], 'entrada' => $visitas[0]['entrada'],
        'antes' => $antes, 'depois' => $depois, 'paginas' => $paginas, 'tempo' => $tempo,
        'marcos' => $marcos, 'marcos_antes' => $marcosAntes, 'marcos_depois' => $marcosDepois,
        'posts' => array_keys($posts), 'lista' => $visitas, 'cadastro' => $cad,
        'plano_guiado' => $planoGuiado,
    ];
}

function jornadaQuando(int $t): string
{
    return (new DateTimeImmutable('@' . $t))->setTimezone(new DateTimeZone('America/Sao_Paulo'))->format('d/m H:i');
}

function jornadaDuracao(int $seg): string
{
    if ($seg < 60) {
        return $seg . ' s';
    }
    $m = (int) round($seg / 60);
    return $m < 60 ? $m . ' min' : intdiv($m, 60) . ' h ' . ($m % 60) . ' min';
}

/** Lista "a, b e c" com a contagem quando repetiu. */
function jornadaLista(array $marcos): string
{
    $itens = [];
    foreach ($marcos as $rot => $qtd) {
        $itens[] = $rot . ($qtd > 1 ? ' (' . $qtd . '×)' : '');
    }
    if (count($itens) <= 1) {
        return implode('', $itens);
    }
    $ultimo = array_pop($itens);
    return implode(', ', $itens) . ' e ' . $ultimo;
}

/** Texto corrido pro comercial (e-mail do lead, botao "copiar" no painel). */
function jornadaTexto(?array $r): string
{
    if (!$r) {
        return '';
    }
    $l = [];
    $l[] = 'Chegou em ' . jornadaQuando($r['primeira']) . ' por ' . $r['origem']
        . ($r['entrada'] !== '' ? ', entrando em ' . $r['entrada'] : '') . '.';
    $l[] = $r['visitas'] . ($r['visitas'] === 1 ? ' visita' : ' visitas') . ' em ' . $r['dias'] . ($r['dias'] === 1 ? ' dia' : ' dias')
        . ', ' . $r['paginas'] . ($r['paginas'] === 1 ? ' página' : ' páginas')
        . ($r['tempo'] >= 30 ? ', ' . jornadaDuracao($r['tempo']) . ' no site' : '')
        . ($r['visitas'] > 1 ? ' (última: ' . jornadaQuando($r['ultima']) . ')' : '') . '.';
    if ($r['posts']) {
        $l[] = 'Leu ' . implode(', ', array_slice($r['posts'], 0, 3)) . (count($r['posts']) > 3 ? ' e mais ' . (count($r['posts']) - 3) : '') . '.';
    }
    if ($r['cadastro']) {
        if ($r['marcos_antes']) {
            $l[] = 'Antes do cadastro: ' . jornadaLista($r['marcos_antes']) . '.';
        }
        if ($r['marcos_depois']) {
            $l[] = 'Depois do cadastro: ' . jornadaLista($r['marcos_depois']) . '.';
        }
        if ($r['depois'] > 0) {
            $l[] = 'Voltou ao site ' . $r['depois'] . ($r['depois'] === 1 ? ' vez' : ' vezes') . ' depois de se cadastrar.';
        }
    } elseif ($r['marcos']) {
        $l[] = 'No site: ' . jornadaLista($r['marcos']) . '.';
    }
    if (!empty($r['plano_guiado'])) {
        $pg = $r['plano_guiado'];
        $l[] = 'Último plano no simulador (' . jornadaQuando($pg['t']) . ')' . ($pg['resultado'] !== '' ? ': ' . $pg['resultado'] : '')
            . '. Abrir: https://sistemavendadireta.com.br/simulador/guiado/#c=' . $pg['codigo'];
    }
    return implode(' ', $l);
}
