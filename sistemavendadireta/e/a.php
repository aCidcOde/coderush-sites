<?php
/*
[Abertura de e-mail do follow-up — pixel 1x1]
@since 2026-12-03
Usuario: "se leu ou nao leu email, pra gente se orientar". Grava a abertura no envio
(followup_envios). Abertura e indicio, nao certeza: o Apple Mail baixa a imagem sozinho
e o Gmail cacheia — clique (e/c.php) e o sinal firme. Sempre devolve o gif.
*/
declare(strict_types=1);

$id = (int) ($_GET['i'] ?? 0);
$t = (string) ($_GET['t'] ?? '');
if ($id > 0 && preg_match('/^[a-f0-9]{20}$/', $t)) {
    require_once __DIR__ . '/../inc/email-svd.php';
    if (hash_equals(svdTokenEnvio($id), $t)) {
        try {
            $pdo = new PDO('sqlite:' . __DIR__ . '/../storage/leads.sqlite');
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_TIMEOUT, 3);
            $pdo->prepare('UPDATE followup_envios SET aberto_em = COALESCE(aberto_em, ?), aberturas = aberturas + 1 WHERE id = ?')
                ->execute([date('c'), $id]);
        } catch (Throwable $e) {
        }
    }
}
header('Content-Type: image/gif');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('X-Robots-Tag: noindex, nofollow');
echo base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7');
