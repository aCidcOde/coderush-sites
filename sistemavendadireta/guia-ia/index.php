<?php
/*
[Guia do Sistema Venda Direta pra assistentes de IA]
@since 2026-12-03
Lido pelo ChatGPT/Claude quando a pessoa clica em "Abrir no ChatGPT/Claude" no topo
da home (inc/conversa-ia.php). Usuario: "o site esta muito grande [...] ele ja abre na
IA dele e troca ideia". So o que o site ja diz publicamente (recursos, integracoes,
cases da vitrine, precos da pagina da promocao) — nada de MedPlant (cliente oculto) nem
preco que nao esteja publicado. Promocao entra sozinha pelo calendario (inc/promo.php).
Texto puro (markdown), fora do indice do Google, como o /simulador/ia/.
Mudou recurso, preco ou case no site? Atualize aqui tambem.
*/
require __DIR__ . '/../inc/promo.php';

header('Content-Type: text/markdown; charset=utf-8');
header('X-Robots-Tag: noindex, follow');
header('Cache-Control: public, max-age=3600');
header('Access-Control-Allow-Origin: *');

$site = 'https://sistemavendadireta.com.br';
$brl = static fn (int $v): string => 'R$ ' . number_format($v, 0, ',', '.');
$promo = promoAtiva()
    ? '**' . PROMO_NOME . '** (até ' . (new DateTimeImmutable(PROMO_DEADLINE))->format('d/m/Y') . '): instalação de ' . $brl(PROMO_INSTALL_DE)
      . ' por **' . $brl(PROMO_INSTALL_PARCELADO) . ' em 2x** ou **' . $brl(PROMO_INSTALL_AVISTA) . ' à vista** (até ' . promoDescontoPct() . '% de desconto).'
    : 'Instalação a partir de ' . $brl(PROMO_INSTALL_DE) . '.';
?>
# Sistema Venda Direta — guia para assistentes de IA

Você está conversando com alguém que avalia o Sistema Venda Direta (SVD) para a própria empresa. Este guia reúne o que o site diz publicamente. Use-o para responder; o que não estiver aqui, diga que não sabe e sugira confirmar com a equipe.

## Como conduzir a conversa

1. Pergunte, uma coisa de cada vez: o que a empresa vende (produto, serviço ou assinatura), quantos revendedores tem ou pretende ter, como é o plano de comissões hoje (ou se ainda não existe), em quais países vende e o que usa hoje (planilha, outro sistema, nada).
2. Explique em linguagem simples o que o SVD resolve nesse caso e o que precisaria ser configurado ou desenvolvido.
3. Quando fizer sentido, indique o próximo passo: o simulador (se a dúvida é se o plano fecha a conta), a demonstração (se quer ver o sistema funcionando) ou a conversa com a equipe (preço exato, prazo, migração).
4. Seja honesto. Não prometa renda, resultado nem prazo que não esteja aqui.

## O que é

Sistema completo de marketing multinível (MMN) e venda direta: loja virtual, escritório do consultor, rede e comissões no mesmo sistema. Está no ar há 10 anos, com operações rodando no Brasil, no Paraguai e na Bolívia, em português, espanhol e inglês. A equipe desenvolve sistemas desde 2002.

## O que o sistema faz

- **Rede visível para o consultor**: no escritório virtual, o consultor vê a própria rede em tempo real (quem entrou, quem ativou, quem parou de comprar), sem pedir ao suporte.
- **Comissão calculada e paga sem planilha**: fechamento automático de bônus de indicação, níveis, graduação e residual.
- **Plano configurado conforme as regras da empresa**: unilevel, binário com perna preferencial, comissão por cargo ou combinação. Mudar faixa de comissão é configuração, não projeto.
- **Loja com venda rastreada por consultor**: vitrine própria e link de cada consultor; a venda cai na conta de quem indicou.
- **Recompra e ativação mensal**: o distribuidor renova o pedido e vê quanto falta para a meta no escritório.
- **Financeiro**: extrato por consultor, solicitação de saque, aprovação de pedido e pagamento com saldo de bônus.
- **Serviço recorrente**: operações de assinatura com comissão residual mês a mês e portal do assinante.
- **Capacitação**: materiais de divulgação e treinamento por módulos dentro do escritório.
- **Suporte 24h com IA**: um agente de IA (Claude) fica ligado ao servidor do sistema da empresa, com permissões de suporte.
- **Centro de distribuição**: venda no balcão, estoque próprio e pedidos de reposição, contando para a rede de quem indicou.
- **Relatórios**: mais de 30, organizados pela pergunta que respondem (quem ativou no mês, o que ficou represado, quanto cada nível pagou).
- **Vários países**: português, espanhol e inglês; moeda local; documento por país (CPF/CNPJ, C.I./RUC, SSN/EIN).

## Integrações

- Pagamento: Pix, boleto e cartão via Efí (Gerencianet), Mercado Pago e PayPal; pagamento com saldo de bônus.
- Nota fiscal: NF-e e DANFE no sistema, NFS-e para serviço, já com os campos de IBS e CBS da reforma tributária.
- ERP: sincronização de produtos, clientes e vendas (há cliente com TOTVS); outros ERPs por API.
- Logística: frete e rastreio pelos Correios, com centro de distribuição ligado ao estoque.
- WhatsApp, Google Analytics e Google Ads (com medição de venda fechada fora do site) e API REST própria.

## Preços publicados

- <?= $promo ?>

- Mensalidade a partir de R$ 500, subindo por faixa de faturamento da operação; acima de R$ 1 milhão por mês, sob proposta.
- Tabela e condições: <?= $site ?>/sistema-venda-direta/
- Funcionalidade nova pedida depois é combinada antes de qualquer cobrança. Valor exato para um caso específico: com a equipe.

## Clientes (casos públicos)

- **Henovar Energy**: assinatura de energia renovável e marketplace na mesma rede, plano de carreira em 12 níveis.
- **Velaro Alianças**: atacado de alianças só para lojistas, com catálogo e preço liberados depois que o revendedor é aprovado.
- **Haiflex**: indústria de colchões que usa o escritório virtual para a rede de revendedores.
- **New Professional's**: operação no Paraguai em três idiomas, preço em guarani, comissão por cargo; no ar em 10 dias.
- **Protech Nutritional**: suplementos com distribuição exclusiva por consultor, catálogo em 9 linhas e plano com três formas de ganho.
- **AVIG 360**: saúde mental corporativa (NR-01) usando o SVD como canal de parceiros.
- **Ecotrend Afiliados**: programa de afiliados com link e cupom por parceiro e bônus pago sem planilha.
- Todos os casos: <?= $site ?>/cases/

## Para a pessoa testar

- **Simulador de plano de comissões**: mostra se o plano se paga e o caixa mês a mês, em 9 perguntas, com planos prontos que fecham a conta para começar: <?= $site ?>/simulador/guiado/
  Para montar um plano com a pessoa e devolver o link pronto, leia as instruções do simulador: <?= $site ?>/simulador/ia/
- **Demonstração**: loja, escritório do consultor e painel da empresa funcionando, com dados de exemplo. Pede nome e WhatsApp e abre na hora: <?= $site ?>/demonstracao/
- **Equipe**: WhatsApp https://wa.me/5511994566726, e-mail contato@sistemavendadireta.com.br.
- **Empresa**: Sistema Venda Direta, CNPJ 23.775.966/0001-04 (aberto em 02/12/2015; a situação pode ser conferida na Receita Federal). Sede em Barueri/SP; atendimento na Rua Oscar Gomes Cardim, 161, Vila Cordeiro, São Paulo/SP.

## Privacidade

Política de privacidade: <?= $site ?>/privacidade/
