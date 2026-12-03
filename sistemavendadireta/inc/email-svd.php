<?php
/*
[E-mail do SVD — envio pelo SMTP do .env, pra equipe e pro lead]
@since 2026-12-03
Mesmo transporte do enviar-contato.php (PHPMailer + MAIL_* do .env), em funcao
reaproveitavel: alerta "voltou ao site" pro comercial e a sequencia de follow-up
(automation/leads/follow-up.php). So define funcoes — chamado direto pela web, nao faz nada.
*/

require_once __DIR__ . '/../../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;

function svdEnv(): array
{
    static $env = null;
    if ($env !== null) {
        return $env;
    }
    $env = [];
    $arq = __DIR__ . '/../../.env';
    foreach (is_file($arq) ? (file($arq, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: []) : [] as $linha) {
        $linha = trim($linha);
        if ($linha === '' || $linha[0] === '#' || strpos($linha, '=') === false) {
            continue;
        }
        [$k, $v] = explode('=', $linha, 2);
        $env[trim($k)] = trim(trim($v), "\"'");
    }
    return $env;
}

function svdEnvValor(array $chaves, string $padrao = ''): string
{
    $env = svdEnv();
    foreach ($chaves as $k) {
        if (!empty($env[$k])) {
            return (string) $env[$k];
        }
    }
    return $padrao;
}

/**
 * Token do link "nao quero mais receber" (/descadastrar/). Chave aleatoria em
 * storage/followup.key, criada no primeiro uso pelo usuario do PHP (fora do git e da web).
 */
function svdTokenSair(int $leadId): string
{
    $arq = __DIR__ . '/../storage/followup.key';
    $chave = is_file($arq) ? trim((string) file_get_contents($arq)) : '';
    if (strlen($chave) < 32) {
        $chave = bin2hex(random_bytes(32));
        @file_put_contents($arq, $chave, LOCK_EX);
        @chmod($arq, 0640);
    }
    return substr(hash_hmac('sha256', 'sair:' . $leadId, $chave), 0, 24);
}

/** Token da abertura/clique de um envio (e/a.php, e/c.php). $extra = url do clique. */
function svdTokenEnvio(int $envioId, string $extra = ''): string
{
    return substr(hash_hmac('sha256', 'envio:' . $envioId . '|' . $extra, svdChave()), 0, 20);
}

function svdChave(): string
{
    svdTokenSair(0); // garante a chave
    return trim((string) file_get_contents(__DIR__ . '/../storage/followup.key'));
}

/** Endereco que ja recebe os leads (MAIL_TO_ADDRESS) — o comercial. */
function svdEmailEquipe(): string
{
    return svdEnvValor(['MAIL_TO_ADDRESS', 'CONTACT_EMAIL_TO'], 'contato@coderush.com.br');
}

/**
 * Envia um e-mail. $html opcional (vai multipart com o texto). $cabecalhos extras
 * (ex.: List-Unsubscribe). Devolve true/false e o motivo da falha em $erro.
 */
function svdEnviarEmail(string $para, string $assunto, string $texto, ?string $html = null, ?string $responderPara = null,
                        array $cabecalhos = [], ?string &$erro = null, ?string $nomeRemetente = null): bool
{
    $host = svdEnvValor(['MAIL_HOST', 'SMTP_HOST']);
    $porta = (int) svdEnvValor(['MAIL_PORT', 'SMTP_PORT'], '587');
    $usuario = svdEnvValor(['MAIL_USERNAME', 'SMTP_USERNAME']);
    $senha = svdEnvValor(['MAIL_PASSWORD', 'SMTP_PASSWORD']);
    $cripto = strtolower(svdEnvValor(['MAIL_ENCRYPTION', 'SMTP_ENCRYPTION'], 'tls'));
    if ($host === '' || $porta <= 0 || $usuario === '' || $senha === '') {
        $erro = 'SMTP config incompleto';
        return false;
    }
    $m = new PHPMailer(true);
    try {
        $m->isSMTP();
        $m->Host = $host;
        $m->Port = $porta;
        $m->SMTPAuth = true;
        $m->Username = $usuario;
        $m->Password = $senha;
        $m->CharSet = PHPMailer::CHARSET_UTF8;
        $m->Timeout = 15;
        if ($cripto === 'ssl') {
            $m->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        } elseif ($cripto === 'tls' || $cripto === 'starttls') {
            $m->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        } else {
            $m->SMTPSecure = '';
            $m->SMTPAutoTLS = false;
        }
        $de = svdEnvValor(['MAIL_FROM_ADDRESS', 'CONTACT_EMAIL_FROM'], $usuario);
        $m->setFrom($de, $nomeRemetente ?? svdEnvValor(['MAIL_FROM_NAME', 'APP_NAME'], 'Sistema Venda Direta'));
        $m->addAddress($para);
        if ($responderPara) {
            $m->addReplyTo($responderPara);
        }
        foreach ($cabecalhos as $nome => $valor) {
            $m->addCustomHeader($nome, $valor);
        }
        $m->Subject = $assunto;
        if ($html !== null) {
            $m->isHTML(true);
            $m->Body = $html;
            $m->AltBody = $texto;
        } else {
            $m->Body = $texto;
        }
        $m->send();
        return true;
    } catch (Throwable $e) {
        $erro = trim($m->ErrorInfo !== '' ? $m->ErrorInfo : $e->getMessage());
        return false;
    }
}
