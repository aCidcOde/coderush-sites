<?php
/*
 * Instrucoes do simulador pra assistentes de IA (02/12/2026). Usuario: "ve se tem
 * como por um botao pra abrir o simulador junto com uma IA [...] faca ele IA
 * friendly". O texto e gerado do proprio simulador por
 * automation/simulador/doc-ia.js (motor, perguntas do guiado e ajuda dos "?"):
 * mudou regra ou texto, rode de novo. O botao "Usar IA" (js/simulador-ia.js) manda
 * a IA ler esta pagina. Texto puro (markdown), fora do indice do Google.
 */
header('Content-Type: text/markdown; charset=utf-8');
header('X-Robots-Tag: noindex, follow');
header('Cache-Control: public, max-age=3600');
header('Access-Control-Allow-Origin: *');
readfile(__DIR__ . '/instrucoes.md');
