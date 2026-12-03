<?php
/*
[Descadastro dos e-mails de follow-up]
@since 2026-12-03
Link do rodape dos e-mails da sequencia (automation/leads/follow-up.php) e do cabecalho
List-Unsubscribe (o "cancelar inscricao" do Gmail manda POST aqui). Grava optout_em no
lead; a sequencia para. Token = HMAC do id (inc/email-svd.php: svdTokenSair).
*/
declare(strict_types=1);

header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
require_once __DIR__ . '/../inc/email-svd.php';

$id = (int) ($_GET['l'] ?? $_POST['l'] ?? 0);
$token = (string) ($_GET['t'] ?? $_POST['t'] ?? '');
$valido = $id > 0 && preg_match('/^[a-f0-9]{24}$/', $token) && hash_equals(svdTokenSair($id), $token);
$feito = false;

// GET mostra o botao (link aberto por antivirus/previa de e-mail nao descadastra
// sozinho); POST confirma — inclusive o one-click do Gmail (List-Unsubscribe-Post).
if ($valido && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    try {
        $pdo = new PDO('sqlite:' . __DIR__ . '/../storage/leads.sqlite');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $cols = array_column($pdo->query('PRAGMA table_info(leads)')->fetchAll(PDO::FETCH_ASSOC), 'name');
        if (!in_array('optout_em', $cols, true)) {
            $pdo->exec('ALTER TABLE leads ADD COLUMN optout_em TEXT');
        }
        $pdo->prepare('UPDATE leads SET optout_em = COALESCE(optout_em, ?) WHERE id = ?')->execute([date('c'), $id]);
        $feito = true;
    } catch (Throwable $e) {
        @file_put_contents(__DIR__ . '/../storage/contact-errors.log', sprintf("[%s] descadastro falhou: %s\n", date('c'), $e->getMessage()), FILE_APPEND);
    }
}
$esc = static fn (string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <meta name="robots" content="noindex, nofollow" />
  <title>Descadastro | Sistema Venda Direta</title>
  <style>
    :root { color-scheme: light; }
    body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #eef2f8; font: 16px/1.6 Arial, Helvetica, sans-serif; color: #1d2b44; padding: 16px; box-sizing: border-box; }
    main { max-width: 460px; width: 100%; background: #fff; border-radius: 14px; padding: 28px; box-shadow: 0 10px 30px rgba(11,58,140,.08); }
    .marca { font-weight: 700; color: #0b3a8c; margin: 0 0 14px; }
    h1 { font-size: 1.3rem; margin: 0 0 10px; }
    button { margin-top: 8px; padding: 11px 20px; border-radius: 999px; border: 0; background: #0b3a8c; color: #fff; font: 700 15px Arial, Helvetica, sans-serif; cursor: pointer; }
    a { color: #0b3a8c; }
  </style>
</head>
<body>
  <main>
    <p class="marca">&lt;sistema&gt; venda direta</p>
    <?php if (!$valido): ?>
      <h1>Link inválido ou incompleto</h1>
      <p>Confira se o link do e-mail foi copiado inteiro. Se preferir, responda o próprio e-mail pedindo para sair da lista que a gente tira na hora.</p>
    <?php elseif ($feito): ?>
      <h1>Pronto, você não recebe mais esses e-mails.</h1>
      <p>Se um dia quiser conversar sobre o sistema, é só chamar pelo <a href="https://sistemavendadireta.com.br/">site</a>.</p>
    <?php else: ?>
      <h1>Parar de receber nossos e-mails?</h1>
      <p>Você deixa de receber as mensagens de acompanhamento da Sistema Venda Direta.</p>
      <form method="post">
        <input type="hidden" name="l" value="<?= (int) $id ?>" />
        <input type="hidden" name="t" value="<?= $esc($token) ?>" />
        <button type="submit">Não quero mais receber</button>
      </form>
    <?php endif; ?>
  </main>
</body>
</html>
