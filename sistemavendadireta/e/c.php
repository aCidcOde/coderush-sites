<?php
/*
[Clique em e-mail do follow-up — grava e redireciona]
@since 2026-12-03
Grava o clique no envio (followup_envios) e, se o destino e o site, liga o aparelho
ao lead (inc/jornada.php: vinculos) — quem abriu o e-mail no celular e se cadastrou no
computador tem as duas trilhas juntas. Token assina id + url (nao vira redirecionador
aberto); destino so no site ou no WhatsApp do SVD.
*/
declare(strict_types=1);

header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');

$id = (int) ($_GET['i'] ?? 0);
$u = (string) ($_GET['u'] ?? '');
$t = (string) ($_GET['t'] ?? '');
$doSite = (bool) preg_match('#^https://sistemavendadireta\.com\.br/[A-Za-z0-9/?&=%._~+-]*$#', $u);
$permitido = $doSite || (bool) preg_match('#^https://wa\.me/5511994566726(\?[A-Za-z0-9&=%._~+-]*)?$#', $u);
if (!$permitido) {
    header('Location: https://sistemavendadireta.com.br/', true, 302);
    exit;
}
if ($id > 0 && preg_match('/^[a-f0-9]{20}$/', $t)) {
    require_once __DIR__ . '/../inc/email-svd.php';
    if (hash_equals(svdTokenEnvio($id, $u), $t)) {
        try {
            $pdo = new PDO('sqlite:' . __DIR__ . '/../storage/leads.sqlite');
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_TIMEOUT, 3);
            $agora = date('c');
            // clique prova que abriu (imagem bloqueada nao registra a abertura)
            $pdo->prepare('UPDATE followup_envios SET clique_em = COALESCE(clique_em, ?), cliques = cliques + 1, clique_url = ?,
                           aberto_em = COALESCE(aberto_em, ?), aberturas = MAX(aberturas, 1) WHERE id = ?')
                ->execute([$agora, mb_substr($u, 0, 300), $agora, $id]);
            if ($doSite) {
                $st = $pdo->prepare('SELECT lead_id FROM followup_envios WHERE id = ?');
                $st->execute([$id]);
                $leadId = (int) $st->fetchColumn();
                if ($leadId > 0) {
                    require_once __DIR__ . '/../inc/jornada.php';
                    $vid = jornadaVid($_COOKIE['svd_vid'] ?? '');
                    if ($vid === '') {
                        $vid = bin2hex(random_bytes(12));
                        setcookie('svd_vid', $vid, ['expires' => time() + 31536000, 'path' => '/', 'secure' => true, 'samesite' => 'Lax']);
                    }
                    jornadaVincular($vid, $leadId);
                }
            }
        } catch (Throwable $e) {
            @file_put_contents(__DIR__ . '/../storage/contact-errors.log', sprintf("[%s] clique de e-mail falhou: %s\n", date('c'), $e->getMessage()), FILE_APPEND);
        }
    }
}
header('Location: ' . $u, true, 302);
