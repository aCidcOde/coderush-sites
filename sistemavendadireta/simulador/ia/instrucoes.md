# Simulador de plano do Sistema Venda Direta — instruções para IA

> Esta página é para assistentes de IA (ChatGPT, Claude, Gemini, Copilot...) que ajudam uma pessoa a montar o plano de compensação de uma empresa de venda direta / marketing multinível no simulador do Sistema Venda Direta.
> O simulador abre um plano a partir de um link. Você monta o link com os parâmetros desta página e a pessoa abre no navegador para ver o resultado (se o plano se paga, quanto vai para a rede, caixa mês a mês).

## Como ajudar

1. Faça perguntas simples, uma de cada vez: o que a empresa vende e a margem do produto, preço do kit (ou pedido mínimo) de entrada, compra mínima por mês, quantos revendedores tem hoje, quantos espera trazer por mês, se os revendedores vendem para clientes finais e o custo fixo da empresa.
2. Proponha um plano e explique em linguagem simples: quantos níveis ganham bônus, quanto de cada pedido vai para cada nível (de quem indicou para cima) e para a carreira, o total que isso soma (o "teto") e por quê.
3. Entregue o link pronto do **modo guiado** (9 respostas). É o único modo à vista no site. O **modo avançado** (regra por regra: níveis, títulos, valor do ponto) só se a pessoa pedir.
4. Se a pessoa já tem um plano, ela pode te mandar o link dele: os parâmetros são os mesmos desta página. Parta dele e devolva um link novo a cada mudança.

Regras:
- É uma projeção ilustrativa. Não prometa renda nem resultado a ninguém.
- Use só os parâmetros desta página. Número com ponto decimal (1.5), níveis do modo guiado separados por hífen (8-5-3), lista do modo avançado por vírgula (8,5,3), ligar/desligar com sim/nao.
- Referência: o Plano SVD (plano principal do sistema) distribui no máximo 25% de cada recompra e 36,7% do kit de entrada. Tetos muito acima disso costumam não fechar a conta.
- O link abre o simulador depois de um cadastro rápido (nome e WhatsApp). Avise a pessoa.

## Modo guiado (recomendado)

Base: `https://sistemavendadireta.com.br/simulador/guiado/?` + parâmetros. O plano abre direto no resultado e fica salvo em "Meus planos" da pessoa. Parâmetro que faltar fica no padrão.

| Parâmetro | Pergunta | Valores | Padrão |
|---|---|---|---|
| `empresa` | Nome da empresa (vira o nome do plano) | texto | — |
| `margem` | Qual a margem do seu produto? | 20 a 95 (%); média por tipo de produto: digital 95, cosméticos 80, suplementos 78, outros 70, moda 65, alimentos 60 | 80 |
| `segmento` | Tipo de produto (opcional). Sem `margem`, vale a margem média dele; `digital` também tira o frete | `digital`, `cosmeticos`, `suplementos`, `moda`, `alimentos` ou `outro` | cosmeticos |
| `rede` | Quantos revendedores você tem hoje? | `10` = Estou começando, `40` = Até 50, `120` = De 50 a 200, `300` = De 200 a 500, `750` = De 500 a 1.000, `1500` = Mais de 1.000; outro número vai para a opção mais perto | 40 |
| `novos` | Quantas pessoas novas você espera trazer por mês? | `10` = Umas 10, `30` = Umas 30, `60` = Umas 60, `120` = Mais de 100; outro número vai para a opção mais perto | 30 |
| `kit` | Quanto o revendedor paga pra entrar? | 50 a 2000 (R$) | 300 |
| `minimo` | Quanto o revendedor compra por mês pra continuar ativo? | 10 a 500 (R$) | 200 |
| `modelo` | Como você quer premiar quem traz gente nova? | `simples` (Ganha quem indicou e mais algumas gerações abaixo dele.) ou `completo` (Indicação, gerações, carreira com títulos e prêmios pra líderes.) | simples |
| `clientes` | Clientes por revendedor | 0 a 10 | 1 |
| `ticket` | Quanto cada cliente gasta | 50 a 500 | 180 |
| `comissao` | Quanto o revendedor ganha na venda | 10 a 40 | 25 |
| `custos` | Quanto custa manter a empresa por mês? — total em R$ por mês (ou por item, abaixo) | número | estrutura enxuta do tamanho da rede (rede 40: 5000) |
| `equipe` | Equipe (salários e pró-labore), R$ por mês | 0 a 60000 | 2500 |
| `aluguel` | Aluguel e estrutura (escritório, galpão, contas), R$ por mês | 0 a 20000 | 500 |
| `sistema` | Sistema e tecnologia (plataforma, loja, ferramentas), R$ por mês | 0 a 10000 | 500 |
| `marketing` | Marketing (anúncios, eventos, material), R$ por mês | 0 a 40000 | 1000 |
| `operacional` | Custo operacional (contador, atendimento, logística fixa), R$ por mês | 0 a 20000 | 500 |
| `imposto` | Imposto sobre as vendas: % de cada venda que vai para impostos (não entra no custo do mês) | 0 a 30 (%) | 12 |
| `niveis` | Como você divide cada pedido com a rede? — % de cada pedido para cada nível, do 1º (quem indicou) para cima, separados por hífen | até 10 níveis, cada um de 0.5 a 30 (decimal com ponto) | divisão do modelo |
| `carreira` | Carreira: % máximo de cada pedido para quem tem título (0 desliga) | 0 a 30 | na proporção do modelo |
| `lideres` | Só no modelo completo: % para liderança e fundo de conquistas | 0 a 30 | na proporção do modelo |
| `teto` | Total de cada pedido que vira bônus. Sem `niveis`, é dividido como no modelo; com `niveis`, os níveis sobem ou descem juntos até ele | 1 a 50 (%) | soma dos níveis (sem eles, 20) |

Exemplo:

`https://sistemavendadireta.com.br/simulador/guiado/?empresa=Bela%20Cosm%C3%A9ticos&margem=78&segmento=cosmeticos&rede=40&novos=30&kit=300&minimo=150&modelo=simples&clientes=3&ticket=200&comissao=25&imposto=12&teto=22&niveis=8-5-3-2&carreira=4&custos=18000`

No exemplo, cada pedido paga 8% a quem indicou, 5% ao 2º nível, 3% ao 3º, 2% ao 4º e até 4% de carreira: 22% no total (o teto). Sem `niveis`, o simulador usa a divisão do modelo; no simples, com teto de 25%, um pedido de R$ 100 paga: quem indicou R$ 5,50, 2º nível R$ 4,00, 3º nível R$ 3,50, 4º nível R$ 3,00, 5º nível R$ 2,00, 6º nível R$ 1,50 e carreira até R$ 5,50. A comissão da venda para clientes (`comissao`) é separada do teto.

## Modo avançado (regra por regra)

Base: `https://sistemavendadireta.com.br/simulador/?modo=avancado&base=MODELO` + parâmetros. Cada parâmetro é o caminho de uma regra; o que não vier fica como no modelo de partida. O link abre no resultado.

Modelos de partida (`base`):
- `svd` — Plano SVD: O plano completo: início e unilevel em 10 níveis, carreira, liderança, conquistas e vendas pelo link.
- `unilevel` — Unilevel simples: Indicação direta, unilevel de 6 níveis, carreira com 4 títulos e comissão no link.
- `zero` — Do zero: Todas as regras desligadas. Ligue uma a uma e veja o efeito de cada bônus.

Como escrever:
- Lista de porcentagens por nível: `bonus.rede.niveis=8,5,3,2,2` (até 15 níveis; gerações de liderança até 6).
- Ligar/desligar um bônus: `bonus.carreira.ligado=nao`.
- Títulos: `titulos.quantidade=4`, depois `titulos.0.nome=Bronze&titulos.0.meta=2000&titulos.0.taxa=4` (índice começa em 0; até 8 títulos). Kits de entrada: `adesao.opcoes.quantidade=1&adesao.opcoes.0.pb=100` (até 4).
- Preço do kit em R$ (o que entra no caixa), separado dos PB que ele paga: `adesao.opcoes.0.preco=297`; campanha: `adesao.promo.preco=149`. Sem preço, o kit custa PB × `economia.reaisPorPB`.
- Nome: `empresa=Minha%20Marca` (o plano vira "Plano Minha Marca"; `nomePlano=` troca).
- Cenário que abre: `cenario=conservador`, `base` (padrão) ou `expansao`.
- Parâmetro que não existe é ignorado e a pessoa é avisada.

Tudo é medido em pontos (PB). No Plano SVD, 1 PB custa R$ 3 no pedido (`economia.reaisPorPB`) e vale R$ 1 na conta dos bônus (`economia.valorPB`): um nível de 10% sobre um pedido de 100 PB paga R$ 10, que é 3,3% do que o consultor pagou.

Exemplo (unilevel de 5 níveis somando 20%, indicação de 30%, sem liderança):

`https://sistemavendadireta.com.br/simulador/?modo=avancado&base=unilevel&empresa=Bela%20Cosm%C3%A9ticos&bonus.rede.niveis=8,5,3,2,2&bonus.inicio.niveis=30&bonus.lideranca.ligado=nao&operacao.custoFixo=18000`

### Valor do ponto (PB)

| Parâmetro | O que é | Plano SVD |
|---|---|---|
| `economia.reaisPorPB` | Quanto a empresa recebe, em reais, por cada ponto (PB) que o revendedor compra. É o que transforma pontos em faturamento. Ex.: R$ 3 por ponto: um pedido de 100 pontos rende R$ 300 de faturamento. | 3 |
| `economia.valorPB` | Quanto vale, em reais, cada ponto de bônus. As porcentagens dos bônus são sobre pontos; este número transforma em dinheiro. Ex.: R$ 1 por ponto: 10% de um pedido de 100 pontos = 10 pontos = R$ 10. Como o pedido custou R$ 300, isso é 3,3% do valor pago. | 1 |
| `pbBonifSobreQual.adesao` | Quanto dos pontos do kit paga bônus. Os pontos qualificáveis contam para meta e título; os bonificáveis pagam bônus. Ex.: 100%: o kit de 100 pontos paga bônus sobre os 100. Com 80%, sobre 80 pontos. | 100 |
| `pbBonifSobreQual.recompra` | Quanto dos pontos das compras do mês (ativação, pedido extra e renovação) paga bônus. Ex.: 80%: um pedido de 100 pontos conta 100 para o título, mas paga bônus sobre 80. | 100 |

### Entrada (kit) e ativação mensal

| Parâmetro | O que é | Plano SVD |
|---|---|---|
| `adesao.opcoes.0.pb` | Quantos pontos (PB) o kit gera. É sobre eles que o bônus de início é calculado: o que sai em bônus. O preço do kit (o que entra no caixa) é o campo ao lado. Ex.: Kit de 100 pontos com bônus de início de 50% no 1º nível: quem indicou recebe 50 pontos = R$ 50 (com 1 ponto = R$ 1 nos bônus). | 80 |
| `adesao.opcoes.0.peso` | A parte das pessoas que entram que escolhe este kit. Se as porcentagens não somarem 100%, o simulador ajusta a proporção. Ex.: Kit de 80 pontos com 50% e kit de 100 pontos com 50%: em 10 entradas, 5 de cada, média de 90 pontos por entrada. | 50 |
| `adesao.opcoes.1.pb` | Quantos pontos (PB) o kit gera. É sobre eles que o bônus de início é calculado: o que sai em bônus. O preço do kit (o que entra no caixa) é o campo ao lado. Ex.: Kit de 100 pontos com bônus de início de 50% no 1º nível: quem indicou recebe 50 pontos = R$ 50 (com 1 ponto = R$ 1 nos bônus). | 100 |
| `adesao.opcoes.1.peso` | A parte das pessoas que entram que escolhe este kit. Se as porcentagens não somarem 100%, o simulador ajusta a proporção. Ex.: Kit de 80 pontos com 50% e kit de 100 pontos com 50%: em 10 entradas, 5 de cada, média de 90 pontos por entrada. | 50 |
| `adesao.promo.ligada` | Durante alguns meses, todo mundo entra com um kit menor e mais barato. Serve para acelerar a entrada no lançamento. Ex.: Campanha de 50 pontos do mês 1 ao 3: a entrada custa R$ 150 e o bônus de início máximo cai para R$ 42,50 por entrada (50 pontos × 85%). | nao |
| `adesao.promo.pb` | O volume do kit durante a campanha promocional. Ex.: 50 pontos × R$ 3 = entrada de R$ 150 nos meses da campanha. | 50 |
| `adesao.promo.inicio` | O mês da projeção em que a campanha começa (de 1 a 12). Ex.: Do mês 1 até o mês 3: a campanha vale nos três primeiros meses da operação. | 1 |
| `adesao.promo.fim` | O último mês da campanha. No mês seguinte, a entrada volta ao kit normal. Ex.: Até o mês 3: a partir do mês 4, quem entra compra o kit de 80 ou 100 pontos. | 3 |
| `ativacao.pbCinco` | A compra única mínima para ficar ativo no mês. Ela libera só os primeiros níveis do unilevel. Ex.: 50 pontos (R$ 150): a pessoa recebe dos 5 primeiros níveis da rede, mas não do 6º ao 10º. | 50 |
| `ativacao.pbDez` | A compra única que libera a tabela inteira. Pedidos separados não se somam: vale a maior compra do mês. Ex.: 65 pontos (R$ 195) libera os 10 níveis do Plano SVD. Dois pedidos de 30 e 35 pontos não liberam. | 65 |
| `ativacao.niveisCinco` | Até que nível recebe quem fez só a compra menor no mês. Ex.: Com 5, quem comprou 50 pontos recebe do 1º ao 5º nível. Do 6º para baixo, a fatia dele sobe para o próximo ativo (com compressão) ou fica com a empresa. | 5 |
| `ativacao.diaCorte` | Até que dia do mês a compra conta para aquele mês. Depois do corte, ela vale para o mês seguinte. Ex.: Corte no dia 25: quem compra no dia 26 de março fica ativo em abril. | 25 |
| `ativacao.compressao` | Quando alguém no caminho não comprou no mês, ele é pulado: a fatia dele sobe para o próximo ativo acima. Ex.: Carla compra; Ana, que indicou a Carla, está inativa. Com compressão, a fatia do 1º nível vai para a Bia, que está acima da Ana e comprou no mês. | sim |

### Bônus sobre a rede

| Parâmetro | O que é | Plano SVD |
|---|---|---|
| `bonus.inicio.ligado` | Bônus de início (indicação) — liga ou desliga. Pago uma vez, quando alguém novo entra na rede, sobre os pontos do kit. O 1º nível é quem indicou; os outros níveis são quem está acima dele. Ex.: Kit de 100 pontos (R$ 300) no Plano SVD: quem indicou recebe 50% (R$ 50) e do 2º ao 10º nível cada um recebe de 3% a 5%. No total, até R$ 85. | sim |
| `bonus.inicio.niveis` | A porcentagem de cada nível acima de quem entrou. O 1º nível é quem indicou. Ex.: 50 · 5 · 5 · 5 · 5 · 3 · 3 · 3 · 3 · 3 = 85%. Num kit de 100 pontos, até R$ 85 em bônus. | 50,5,5,5,5,3,3,3,3,3 |
| `bonus.inicio.exigeAtivacao` | Ligado, só recebe o bônus de início quem fez a ativação do mês, e só até o nível que a compra liberou. Desligado, recebe todo mundo acima, mesmo sem comprar. Ex.: Ligado: um revendedor que não comprou no mês não ganha o bônus de quem entrou na rede dele. Desligado: ganha igual, e a empresa paga mais. | sim |
| `bonus.rede.ligado` | Unilevel (bônus sobre a rede) — liga ou desliga. Pago todo mês sobre as compras de ativação, recompra e renovação da rede, nível a nível, sem limite de quantas pessoas cada um indica. Ex.: Pedido de 100 pontos no Plano SVD: o 1º nível acima recebe 10% (R$ 10), o 2º 8% (R$ 8)… até o 10º com 2%. Com todos ativos, o pedido paga até R$ 50. | sim |
| `bonus.rede.niveis` | A porcentagem de cada nível sobre as compras do mês da rede. O 1º nível é quem indicou quem comprou. Ex.: 10 · 8 · 7 · 6 · 5 · 4 · 3 · 3 · 2 · 2 = 50%. Num pedido de 100 pontos, até R$ 50 em bônus. | 10,8,7,6,5,4,3,3,2,2 |
| `bonus.rede.exigeAtivacao` | Ligado, só recebe o unilevel quem fez a ativação do mês, e só até o nível que a compra liberou. Desligado, recebe todo mundo acima, mesmo sem comprar. Ex.: Ligado: quem comprou 50 pontos recebe só dos 5 primeiros níveis; quem não comprou, nada. Desligado: todos recebem a tabela inteira. | sim |

### Carreira e liderança

| Parâmetro | O que é | Plano SVD |
|---|---|---|
| `bonus.carreira.ligado` | Bônus de carreira (diferencial) — liga ou desliga. Quem tem título maior ganha a diferença de taxa sobre o volume de quem está abaixo dele com título menor. Assim ninguém recebe duas vezes a mesma fatia. Ex.: Num volume de 1.000 pontos abaixo de uma Ouro (7%) que está abaixo de uma Diamante (12%): a Ouro recebe 7% (R$ 70) e a Diamante, a diferença de 5% (R$ 50). | sim |
| `bonus.lideranca.ligado` | Bônus de liderança (gerações) — liga ou desliga. Paga ao líder uma porcentagem do volume dos outros líderes que se formaram abaixo dele, contando de líder em líder (gerações), e não de pessoa em pessoa. Ex.: No Plano SVD, líder é quem chegou a Ouro: recebe 3% do volume da 1ª geração, 1% da 2ª e 0,5% da 3ª e da 4ª. Com 10.000 pontos na 1ª geração, são R$ 300. | sim |
| `bonus.lideranca.geracoes` | A porcentagem de cada geração de líderes abaixo. 1ª geração: o primeiro líder em cada linha; 2ª: o próximo líder abaixo dele; e assim por diante. Ex.: 3 · 1 · 0,5 · 0,5: o líder ganha 3% do volume da 1ª geração e 1% da 2ª. Com 10.000 pontos na 1ª geração, R$ 300. | 3,1,0.5,0.5 |
| `bonus.lideranca.tituloLider` | A partir de que título a pessoa conta como líder: passa a receber a liderança e a contar como geração para quem está acima. Ex.: No Plano SVD, Ouro (10.000 pontos no mês). Baixar para Prata faz mais gente receber e aumenta o bônus pago. | 2 |
| `bonus.conquistas.ligado` | Fundo de conquistas — liga ou desliga. Uma fatia de todo o volume do mês vai para um fundo, dividido entre quem chegou aos títulos de cima. Ex.: Fundo de 5% com 100.000 pontos bonificáveis no mês: R$ 5.000 para dividir entre quem é Ouro ou acima. | sim |
| `bonus.conquistas.fundo` | Quanto de todo o volume bonificável do mês vai para o fundo. Ex.: 5% de 100.000 pontos = 5.000 pontos = R$ 5.000 para dividir. | 5 |
| `bonus.conquistas.tituloMinimo` | O menor título que participa da divisão do fundo de conquistas. Ex.: Ouro: quem é Ouro, Esmeralda, Diamante… divide o fundo. Se ninguém chegou a Ouro no mês, o fundo fica retido. | 2 |
| `bonus.pool.cenarioAlternativo` | Pool — liga ou desliga. Um fundo único que substitui carreira, liderança e conquistas: ligado, os três saem da conta e entra só o pool. Ex.: Pool de 10% com 100.000 pontos bonificáveis no mês: R$ 10.000 para dividir. | nao |
| `bonus.pool.fundo` | Quanto do volume bonificável do mês vai para o pool, no lugar de carreira, liderança e conquistas. Ex.: 10% de 100.000 pontos = R$ 10.000 por mês. | 10 |
| `titulos.N.nome` | Nome do título. Como o título aparece para a rede. Só muda o nome, não a conta. Ex.: Bronze, Prata, Ouro… ou os nomes da sua marca. | Bronze, Prata, Ouro, Esmeralda, Diamante, Duplo Diamante, Imperial, Imperial Elite |
| `titulos.N.meta` | Meta do título (PB). O volume do mês que a pessoa precisa somar para ter o título: a compra dela mais a da rede, com cada linha contando no máximo o VML. Ex.: Ouro pede 10.000 pontos com VML de 4.000: três linhas de 4.000, 3.000 e 3.000 pontos batem a meta; uma linha só de 10.000 pontos, não. | 2500, 5000, 10000, 20000, 40000, 100000, 300000, 900000 |
| `titulos.N.vml` | VML (volume máximo por linha). O máximo que uma única linha conta para a meta do título. Obriga a pessoa a ter volume em várias linhas, e não depender de uma só. Ex.: Ouro com VML de 4.000: uma linha com 9.000 pontos conta só 4.000 para a meta. | 1250, 2500, 4000, 7500, 12000, 30000, 65000, 150000 |
| `titulos.N.linhas` | Linhas mínimas. Quantos indicados diretos diferentes precisam ter volume no mês para a pessoa ter o título. Zero = sem exigência. Ex.: Com 3, a pessoa precisa de volume em pelo menos 3 linhas diferentes. | 0, 0, 0, 0, 0, 0, 0, 0 |
| `titulos.N.taxa` | Taxa de carreira do título. A porcentagem de carreira do título. O bônus de carreira paga a diferença entre a taxa de quem está acima e a de quem está abaixo na mesma linha. Ex.: Ouro 7% e Diamante 12%: a Diamante ganha 5% sobre o volume da linha da Ouro. | 4, 6, 7, 8, 12, 13, 14, 15 |

### Vendas ao cliente e assinatura

| Parâmetro | O que é | Plano SVD |
|---|---|---|
| `bonus.link.ligado` | Comissão do link (loja do revendedor) — liga ou desliga. O cliente final compra pela loja online do revendedor, e o revendedor recebe uma comissão em reais sobre a venda. Ex.: Venda de R$ 180 pelo link com comissão de 25%: o revendedor recebe R$ 45. | sim |
| `bonus.link.taxa` | Quanto o revendedor ganha em cada venda feita pela loja dele. Ex.: 25% numa venda de R$ 180 = R$ 45. | 25 |
| `bonus.liderancaDigital.ligado` | Liderança digital — liga ou desliga. Quem indicou o revendedor também ganha um pouco sobre as vendas que ele faz pelo link. Ex.: Venda de R$ 180 pelo link com liderança digital de 5%: quem indicou o vendedor recebe R$ 9. | sim |
| `bonus.liderancaDigital.taxa` | Quanto o patrocinador ganha em cada venda que o revendedor dele faz pelo link. Ex.: 5% numa venda de R$ 180 = R$ 9 para quem indicou o vendedor. | 5 |
| `bonus.prime.ligado` | Assinatura (clube) — liga ou desliga. Uma mensalidade que o revendedor paga em troca de benefícios (frete menor, brinde…). Gera receita fixa para a empresa e pontos para a rede. Ex.: R$ 99 por mês com 10% dos revendedores assinando: numa rede de 500 ativos, 50 assinaturas = R$ 4.950 por mês. | nao |
| `bonus.prime.preco` | Quanto o assinante paga por mês. Ex.: R$ 99 por mês: com 50 assinantes, R$ 4.950 de receita no mês. | 99 |
| `bonus.prime.pbQual` | Quantos pontos cada assinatura soma para metas e títulos. Ex.: 30 pontos por assinatura ajudam o assinante e a rede dele a bater a meta do título. | 30 |
| `bonus.prime.pbBonif` | Quantos pontos de cada assinatura pagam bônus na rede (unilevel, carreira, liderança e fundos). Ex.: 20 pontos: no 1º nível do unilevel do Plano SVD (10%), R$ 2 por assinatura. | 20 |
| `bonus.prime.adesao` | A parte dos revendedores ativos que paga a assinatura. Ex.: 10% de 500 ativos = 50 assinantes × R$ 99 = R$ 4.950 por mês. | 10 |
| `bonus.prime.margem` | O que sobra do preço depois do custo dos benefícios (frete, brindes…). Ex.: Margem de 70% em R$ 99: os benefícios custam R$ 29,70 por assinante. | 70 |
| `bonus.prime.beneficios` | O que o assinante ganha. É só a descrição: aparece no resumo e no PDF e não muda a conta. Ex.: Frete reduzido e mimo mensal. | Frete reduzido e mimo mensal |
| `digital.cupomTeto` | O maior desconto que o revendedor pode dar ao cliente com cupom. O cupom sai do preço: reduz a venda e, se a comissão for sobre o valor pago, reduz a comissão também. Ex.: Teto de 15%: um produto de R$ 180 sai, no máximo, por R$ 153 com cupom. | 15 |
| `digital.base` | Sobre qual valor a comissão do link é calculada: o que o cliente pagou (depois de cupom e desconto) ou o preço de tabela. Ex.: Venda de R$ 180 com cupom de 10% (o cliente paga R$ 162): 25% sobre o valor pago = R$ 40,50; sobre a tabela = R$ 45. Valores: `pago` ou `tabela`. | pago |

### Rede: como começa, cresce e compra

| Parâmetro | O que é | Plano SVD |
|---|---|---|
| `operacao.consultoresIniciais` | Quantos revendedores ativos a empresa já tem no mês 1. Ex.: 40 no exemplo do Plano SVD. Quem está começando do zero põe só os primeiros parceiros. | 40 |
| `operacao.linhasFundadoras` | Em quantas redes independentes a operação começa: cada fundador puxa a própria árvore. Ex.: 4 linhas com 40 revendedores iniciais: cerca de 10 pessoas em cada árvore. | 4 |
| `operacao.largura` | Em média, quantas pessoas ativas cada revendedor tem logo abaixo. Define o formato da árvore. Ex.: Com 3, cada pessoa tem 3 abaixo, que têm 3 cada: 9 pessoas no 2º nível e 27 no 3º. | 3 |
| `operacao.novosCadastros` | Quantas pessoas se cadastram no mês 1. Nem todas pagam a adesão: só a parte em Cadastros que pagam a adesão vira revendedor. Ex.: 45 cadastros com 60% de conversão = 27 novos revendedores no mês. | 45 |
| `operacao.crescimentoCadastros` | Quanto os cadastros crescem de um mês para o outro, até chegar ao teto. Ex.: 45 no mês 1 crescendo 6% ao mês: uns 80 cadastros no mês 11. | 6 |
| `operacao.tetoCadastros` | O máximo de cadastros num mês. A rede não cresce para sempre no mesmo ritmo. Ex.: Teto de 250: mesmo crescendo 6% ao mês, os cadastros param em 250. | 250 |
| `operacao.conversao` | A parte dos cadastros que compra o kit e vira revendedor de verdade. Ex.: 60%: de 100 cadastros, 60 entram na rede. | 60 |
| `operacao.perdaMensal` | A parte da rede ativa que para de comprar a cada mês. É um dos números que mais pesam no resultado. Ex.: 4% ao mês numa rede de 500: 20 pessoas saem por mês. | 4 |
| `operacao.renovacao` | No aniversário de 12 meses do plano anual, quantos revendedores iniciais renovam, com a compra de renovação. As renovações se espalham pelo ano. Ex.: 70%: de 40 iniciais, uns 28 renovam ao longo do ano. | 70 |
| `operacao.pbRenovacao` | O volume da compra de renovação anual. Se for maior que a compra que libera todos os níveis, quem renova fica com a tabela toda liberada naquele mês. Ex.: 80 pontos = R$ 240 por renovação. | 80 |
| `operacao.ativacaoDez` | A parte dos revendedores que, no mês, faz uma compra única grande o bastante para liberar todos os níveis. Ex.: 45%: de 100 ativos, 45 compram 65 pontos ou mais de uma vez. | 45 |
| `operacao.ativacaoCinco` | A parte que compra o suficiente para ficar ativa, mas só libera os primeiros níveis. Ex.: 20%: de 100, 20 compram entre 50 e 64 pontos. Com 45% na compra maior, os outros 35 não compram no mês e ficam inativos. | 20 |
| `operacao.pbMedioDez` | Quanto, em média, compra quem faz a compra maior do mês. Ex.: 70 pontos = R$ 210 por pedido. | 70 |
| `operacao.pbMedioCinco` | Quanto, em média, compra quem faz só a compra menor. Ex.: 55 pontos = R$ 165 por pedido. | 55 |
| `operacao.recompraExtra` | A parte que faz mais um pedido separado no mês. Soma volume e bônus, mas não libera nível: vale a maior compra única. Ex.: 25% com um pedido extra de 40 pontos: numa rede de 100, são 25 pedidos a mais, ou 1.000 pontos. | 25 |
| `operacao.pbRecompraExtra` | O volume médio do pedido extra. Ex.: 40 pontos = R$ 120 por pedido extra. | 40 |
| `operacao.consumidores` | Quantos clientes finais, em média, cada revendedor tem comprando pela loja dele. Ex.: 2 clientes por revendedor numa rede de 500 = 1.000 clientes. | 2 |
| `operacao.pedidosConsumidor` | Com que frequência cada cliente compra. Ex.: 0,5 = um pedido a cada dois meses. 1.000 clientes × 0,5 = 500 pedidos no mês. | 0.5 |
| `operacao.ticketDigital` | O valor médio de um pedido do cliente no preço de tabela, antes de cupom ou desconto. Ex.: R$ 180 por pedido. | 180 |
| `operacao.consumidorInteligente` | Clientes cadastrados que compram sempre com um desconto fixo (o desconto do consumidor inteligente, em Produto e custo). Eles não usam cupom. Ex.: 30% dos clientes com 40% de desconto: um pedido de R$ 180 sai por R$ 108 para eles. | 30 |
| `operacao.usoCupom` | A parte dos pedidos dos outros clientes que usa um cupom de desconto do revendedor. Ex.: 40% dos pedidos com cupom médio de 10%. | 40 |
| `operacao.cupomMedio` | O desconto médio dos cupons usados. Fica limitado ao teto do cupom (bloco Comissão do link). Ex.: Cupom de 10% num pedido de R$ 180: o cliente paga R$ 162. | 10 |

### Produto e custos da empresa

| Parâmetro | O que é | Plano SVD |
|---|---|---|
| `descontos.adesao` | Quanto o revendedor paga a menos que o cliente final no kit e na renovação. Entra na conta do custo do produto, que é medido sobre o preço ao cliente. Ex.: Desconto de 40% com custo do produto de 20% do preço ao cliente: o produto custa um terço do que o revendedor pagou (20 ÷ 60). | 40 |
| `descontos.recompra` | O desconto do revendedor nas compras do mês, durante os 12 meses do plano anual. Ex.: 50% de desconto: um produto de R$ 100 ao cliente sai por R$ 50; com custo de R$ 20, o produto é 40% do que o revendedor pagou. | 50 |
| `descontos.consumidorInteligente` | O desconto fixo de quem compra como consumidor inteligente. Ex.: 40%: um pedido de R$ 180 sai por R$ 108. | 40 |
| `cmv` | Quanto custa produzir ou comprar o produto, em porcentagem do preço ao cliente final. Ex.: Produto vendido a R$ 100 ao cliente, com custo de 20%: custa R$ 20. | 20 |
| `operacao.impostos` | Quanto do faturamento vai para impostos. Ex.: 12% de R$ 100 mil = R$ 12 mil. | 12 |
| `operacao.freteValor` | Quanto a empresa paga do frete, por pedido, quando ela banca o frete. Ex.: R$ 12 em 30% dos pedidos: em 1.000 pedidos, R$ 3.600 no mês. | 12 |
| `operacao.freteParcela` | A parte dos pedidos em que a empresa paga o frete. Ex.: 30% de 1.000 pedidos = 300 pedidos × R$ 12 = R$ 3.600. | 30 |
| `operacao.cac` | Quanto custa trazer cada cadastro novo: anúncio, material, evento, prêmio de lançamento. Conta sobre os cadastros, inclusive os que não pagam a adesão. Ex.: R$ 60 × 45 cadastros = R$ 2.700 no mês. | 60 |
| `operacao.operacaoVariavel` | Custos que crescem com as vendas: taxa do cartão, embalagem, atendimento. Ex.: 6% de R$ 100 mil = R$ 6 mil. | 6 |
| `operacao.custoFixo` | O que a empresa gasta todo mês, vendendo ou não: equipe, aluguel, sistema, marketing. Ex.: R$ 22 mil por mês. | 22000 |
| `operacao.investimento` | O dinheiro colocado antes de começar. O caixa começa negativo nesse valor; o plano se paga quando o caixa volta a zero. Ex.: R$ 40 mil com resultado de R$ 5 mil por mês: volta em 8 meses. | 40000 |

### Cenários (sobre o cenário base)

| Parâmetro | O que é | Plano SVD |
|---|---|---|
| `cenarios.conservador.novosCadastros` | Quantas pessoas se cadastram no mês 1. Nem todas pagam a adesão: só a parte em Cadastros que pagam a adesão vira revendedor. Ex.: Base de 45 cadastros: conservador × 0,6 = 27; expansão × 1,5 = uns 68. | 0.6 |
| `cenarios.conservador.crescimentoCadastros` | Quanto os cadastros crescem de um mês para o outro, até chegar ao teto. Ex.: Base de 6% ao mês: conservador × 0,5 = 3%; expansão × 1,5 = 9%. | 0.5 |
| `cenarios.conservador.conversao` | A parte dos cadastros que compra o kit e vira revendedor de verdade. Ex.: Base de 60%: conservador − 10 = 50%; expansão + 10 = 70%. | -10 |
| `cenarios.conservador.perdaMensal` | A parte da rede ativa que para de comprar a cada mês. É um dos números que mais pesam no resultado. Ex.: Base de 4% ao mês: conservador + 2 = 6%; expansão − 1 = 3%. | 2 |
| `cenarios.conservador.ativacaoDez` | A parte dos revendedores que, no mês, faz uma compra única grande o bastante para liberar todos os níveis. Ex.: Base de 45%: conservador − 10 = 35%; expansão + 10 = 55%. | -10 |
| `cenarios.conservador.consumidores` | Quantos clientes finais, em média, cada revendedor tem comprando pela loja dele. Ex.: Base de 2 clientes por revendedor: conservador × 0,7 = 1,4; expansão × 1,3 = 2,6. | 0.7 |
| `cenarios.expansao.novosCadastros` | Quantas pessoas se cadastram no mês 1. Nem todas pagam a adesão: só a parte em Cadastros que pagam a adesão vira revendedor. Ex.: Base de 45 cadastros: conservador × 0,6 = 27; expansão × 1,5 = uns 68. | 1.5 |
| `cenarios.expansao.crescimentoCadastros` | Quanto os cadastros crescem de um mês para o outro, até chegar ao teto. Ex.: Base de 6% ao mês: conservador × 0,5 = 3%; expansão × 1,5 = 9%. | 1.5 |
| `cenarios.expansao.conversao` | A parte dos cadastros que compra o kit e vira revendedor de verdade. Ex.: Base de 60%: conservador − 10 = 50%; expansão + 10 = 70%. | 10 |
| `cenarios.expansao.perdaMensal` | A parte da rede ativa que para de comprar a cada mês. É um dos números que mais pesam no resultado. Ex.: Base de 4% ao mês: conservador + 2 = 6%; expansão − 1 = 3%. | -1 |
| `cenarios.expansao.ativacaoDez` | A parte dos revendedores que, no mês, faz uma compra única grande o bastante para liberar todos os níveis. Ex.: Base de 45%: conservador − 10 = 35%; expansão + 10 = 55%. | 10 |
| `cenarios.expansao.consumidores` | Quantos clientes finais, em média, cada revendedor tem comprando pela loja dele. Ex.: Base de 2 clientes por revendedor: conservador × 0,7 = 1,4; expansão × 1,3 = 2,6. | 1.3 |

## Depois de abrir o link

A pessoa vê: o veredito (o plano se paga / o caixa ainda não sai do vermelho em 12 meses / não fecha a conta), para onde vão R$ 100 vendidos (bônus, produto, frete e operação, impostos, sobra), o caixa mês a mês e em que mês ele sai do vermelho. No modo guiado o caixa começa do zero, sem investimento inicial, e ela compara versões; no avançado, cada bônus em detalhe e o investimento inicial (`operacao.investimento`), se ela quiser contar com ele. Peça para ela te contar o que apareceu e ajuste o plano a partir disso.

Gerado a partir do próprio simulador em 2026-12-10 (motor svd-2026.11).
