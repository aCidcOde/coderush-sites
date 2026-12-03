<?php
/*
[Jornada do visitante — recebe os passos do js/jornada.js]
@since 2026-12-03
Pagina vista, tempo na pagina e evento (cadastro, demonstracao, simulador...). Grava
em storage/jornada.sqlite via inc/jornada.php. Responde sempre 204: quem manda e
sendBeacon, ninguem le a resposta, e robo nao ganha pista do que foi aceito.
*/
declare(strict_types=1);

header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    exit;
}
$origem = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
$ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
if (($origem !== '' && !preg_match('#^https://(www\.)?sistemavendadireta\.com\.br$#', $origem))
    || $ua === '' || preg_match('~bot|crawl|spider|slurp|headless|lighthouse|pagespeed|preview|python|curl|wget|http-client~i', $ua)) {
    http_response_code(204);
    exit;
}
$corpo = json_decode((string) file_get_contents('php://input', false, null, 0, 4096), true);
if (is_array($corpo)) {
    require __DIR__ . '/inc/jornada.php';
    jornadaGravar($corpo);
}
http_response_code(204);
