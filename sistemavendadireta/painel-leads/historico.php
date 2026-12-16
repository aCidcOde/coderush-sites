<?php
/*
[Modulo Painel de Leads SVD — historico de otimizacoes]
@Author: André Gomes ( @acidcode )
@since 2026-08-14

Registro do que foi mudado na operacao, por que, e o que aconteceu depois.
Serve pra dois fins: nao repetir decisao ja tomada (nem desfazer sem querer uma
que funcionou) e mostrar o trabalho acumulado.

Arquivo .php de proposito: se fosse .json ficaria legivel pela web.

Campos:
  data      AAAA-MM-DD
  area      ads | medicao | painel | site
  titulo    o que foi feito, em uma linha
  porque    o problema que motivou — a parte que se esquece primeiro
  efeito    resultado observado depois (preencher quando houver leitura)
*/

return [
    [
        'data' => '2026-12-16',
        'area' => 'painel',
        'titulo' => 'Só fica aquecido quem responde: 7 qualificados para Frios e botão "Frio" no card',
        'porque' => 'O vendedor contou (áudio) que conversa só com 2: o Marcelo, do Rio, que não está no painel, e um de '
            . 'Campinas. O resto ou não sabia o que era o sistema ("o que é esse negócio de multinível?") ou não responde depois '
            . 'de 3 ou 4 mensagens, a maioria de DDD 9x. Usuário: "deixo só quem tá respondendo aquecido, pra mapear a origem".',
        'efeito' => '#81, #82, #83, #84, #86, #87 e #88 foram para Frios (etapa de antes guardada; "↺ Reaquecer" devolve). '
            . 'Fica qualificado só o #85 (DDD 19, região de Campinas). O card ganhou o botão "Frio" para não esperar os 10 dias; '
            . 'não manda evento ao Google.',
    ],
    [
        'data' => '2026-12-16',
        'area' => 'ads',
        'titulo' => 'De onde vieram as conversas fracas do WhatsApp do anúncio, e 19 negativas',
        'porque' => 'As 6 "Conversation started" de 08–12/12 contam como conversão principal. As 4 da PMax vieram da Pesquisa '
            . 'que a PMax compra, com buscas de marca de cosméticos (inclusive de cliente nosso), puxadas pela expansão para as '
            . 'lojas dos clientes. As 2 da Pesquisa vieram de termos do AI Max com nome de concorrente ("rd", "appmax").',
        'efeito' => 'Desde 15/12, com a expansão de URL desligada em 14/12, os termos de cosméticos sumiram: a PMax está '
            . 'quase toda no YouTube (135 cliques, R$ 23, nenhum lead). 19 negativas de frase nas duas campanhas (concorrentes, '
            . '"whatsapp business", "site oficial" e a marca do cliente). Para decidir em 21/12: "Conversation started" passar a '
            . 'secundária, para os lances deixarem de correr atrás do toque no WhatsApp.',
    ],
    [
        'data' => '2026-12-15',
        'area' => 'painel',
        'titulo' => 'Fechados e perdidos ganharam aba própria, com histórico de etapas e aviso de quem volta',
        'porque' => 'Usuário: "remove as fileiras fecharam e perdidos desse filtro.. ai poe um novo menu pra colocar esse relatorio '
            . 'de fechados e perdidos.. e vamos gerando historico pra futuro email marketing, remarketing e etc [...] ou caso ele volte".',
        'efeito' => 'Funil só com o que está aberto (Entraram, Qualificados, Reunião, Frios). Aba "Fechados e perdidos": vendas, '
            . 'receita, perdidos, por origem e de que etapa saiu quem se perdeu. Toda mudança de etapa fica gravada (lead_etapas) '
            . 'e aparece no card. Perdido que volta ao site entra em Próximos passos e dispara o alerta; frio ou perdido que chama '
            . 'de novo pelo WhatsApp do anúncio volta pra Entraram em vez de duplicar.',
    ],
    [
        'data' => '2026-12-15',
        'area' => 'painel',
        'titulo' => 'Funil ganhou a etapa "Frios": parado mais de 10 dias vai pra lá sozinho',
        'porque' => 'Usuário: "quando ele esfriar mais de 10 dias, cria lá um pipeline escrito frio, que daí eu decido com o Ale '
            . 'se a gente vai tirar ou não" e "os frios entram lá depois de 10 dias sem movimentação". Lead parado sumia da fila '
            . 'de próximos passos aos 30 dias sem virar decisão.',
        'efeito' => 'A rotina de cada minuto (follow-up.php) leva pra "frio" quem passa de 10 dias sem mudar de etapa (novo, '
            . 'clique WhatsApp, qualificado, reunião) e guarda a etapa de antes. No card: "↺ Reaquecer" (volta pra ela e conta '
            . 'os 10 dias de novo) ou "Perdido". Nada é apagado sozinho. Primeiros: #64, #65 e #66, qualificados desde 04/12. '
            . 'A exportação de conversões continua contando quem esfriou depois de qualificado ou reunião.',
    ],
    [
        'data' => '2026-12-15',
        'area' => 'ads',
        'titulo' => 'WhatsApp do anúncio: mensagem pronta diferente em cada campanha',
        'porque' => 'A mesma mensagem ("…quero saber mais.") estava na conta e nas duas campanhas, então a conversa não dizia '
            . 'de onde veio e 4 das 5 registradas em 14/12 ficaram como "Não sei". Usuário: "sim".',
        'efeito' => 'Performance Max com recurso próprio (448903119621): "Olá! Vi o Sistema Venda Direta no Google e quero '
            . 'conhecer o sistema." A Pesquisa segue com "…quero saber mais.". O formulário do funil mostra qual texto é qual. '
            . 'No mesmo dia os leads #83 a #87 foram marcados como qualificados a pedido do usuário (vai cobrar resposta do '
            . 'comercial). Voltar: ajustes-ia.py --zap-mensagem --voltar.',
    ],
    [
        'data' => '2026-12-14',
        'area' => 'painel',
        'titulo' => 'Funil: registrar conversa que veio do WhatsApp do próprio anúncio',
        'porque' => 'Usuário mandou 5 conversas com "Vi o anúncio do Sistema Venda Direta no Google" e perguntou "como vamos '
            . 'rastrear esses zaps vindo do google". O botão do anúncio abre o WhatsApp direto: sem site, sem cadastro, sem gclid. '
            . 'O Google conta "Conversation started" (6 em 08–12/12), mas não diz quem é nem se virou venda.',
        'efeito' => 'Formulário no topo do funil (número, nome, quando, campanha, mensagem). Vira lead "novo" com origem '
            . '"Google Ads · WhatsApp do anúncio", entra nos próximos passos e não duplica quem já está no painel. Telefone fica só no '
            . 'painel. As 5 conversas dos prints foram registradas (#83 a #87); só a de 11/12 tem dia e campanha certos (PMax).',
    ],
    [
        'data' => '2026-12-14',
        'area' => 'ads',
        'titulo' => 'Anúncio só leva para as nossas páginas (sem expansão de URL) e a Pesquisa sem CPA desejado',
        'porque' => 'Leitura de 07–13/12: a PMax mandou 17 cliques (R$ 30) para a loja de um cliente (subdomínio) e as duas '
            . 'campanhas seguiam levando para post do blog, apesar da exclusão de URL de 07/12. O CPA desejado de R$ 98,40 '
            . 'entrou em 09/12 junto com o "aumentar verba" das recomendações (não foi do especialista do Google), e as '
            . 'exibições da Pesquisa caíram de 50–97 para 13–27 por dia. Usuário: "pode fazer então". AI Max mantido até '
            . 'a leitura de 21/12, com negativa diária (9 termos de outras empresas negativados hoje).',
        'efeito' => 'Medir: exibições por dia da Pesquisa voltam a subir? A PMax mantém clique e visita indo só para a home e os '
            . 'sitelinks? Voltar: ajustes-ia.py --sem-expansao-url --religar e --sem-cpa-alvo --cpa=98.40.',
    ],
    [
        'data' => '2026-12-11',
        'area' => 'site',
        'titulo' => 'Title da home abre com a marca: "Sistema Venda Direta: sistema para venda direta e MMN há 10 anos"',
        'porque' => 'Aval do usuário ("sim") à proposta de 10/12. A home e a /sistema-mmn/ disputavam as mesmas 19 buscas de MMN '
            . '(90 dias); nelas a home ficava na 2ª página ("sistema mmn" 16, "sistema marketing multinivel" 15,8) e quase não '
            . 'trazia clique. O clique da home vem de "sistema venda direta" (posição 3,9). Title antigo: "Sistema de Marketing '
            . 'Multinível e Venda Direta há 10 Anos".',
        'efeito' => 'Medir semana a semana no Search Console: posição de "sistema mmn" e "sistema marketing multinivel" por '
            . 'página (a /sistema-mmn/ deve subir) e se "sistema venda direta" segue no topo. H1 e description da home iguais.',
    ],
    [
        'data' => '2026-12-10',
        'area' => 'site',
        'titulo' => '/sistema-mmn/ repaginada no padrão da home, com planos e bônus e o simulador',
        'porque' => 'Usuário: "essa página tá meio degradada [...] desatualizada em relação à index. Dá uma repaginada [...] você acha '
            . 'que ela não tá concorrendo com a outra?". Search Console, 90 dias: as duas aparecem nas mesmas 19 buscas de MMN e a '
            . 'home ganha quase todas ("sistema mmn": home 16, esta 37); esta teve 1 clique em 90 dias. É destino do grupo MMN dos anúncios.',
        'efeito' => 'Cabeçalho, rodapé (com CNPJ), conversa com IA, tela real no topo, botão flutuante e rastreio iguais aos da '
            . 'home. Conteúdo próprio de MMN: recursos com ícone, seção nova "Planos de compensação que o sistema MMN calcula" '
            . '(8 bônus), cartão do simulador atualizado, 6 telas, IA, cases, integrações, preço, FAQ em sanfona (+1 pergunta), '
            . 'leitura no blog. Title, H1, URL e as âncoras dos anúncios (#demonstracao, #integracoes, #falar) mantidos. Os '
            . 'scripts copiados saíram (o do WhatsApp nem rodava) e entrou o zap-tracking: clique sai como pagina-sistema-mmn.',
    ],
    [
        'data' => '2026-12-10',
        'area' => 'site',
        'titulo' => 'Botão flutuante do WhatsApp só com o ícone e sem caixa vazia no "Por que escolher" no celular',
        'porque' => 'Usuário, no celular: "a imagem não carregou e o WhatsApp tá a palavra. Coloca só um ícone de WhatsApp ali. '
            . 'Não esquece de checar se tá rastreando esse clique". A animação do "Por que escolher" é desligada no celular '
            . '(data-lottie-mobile=false) e deixava a moldura vazia.',
        'efeito' => 'Nas 10 páginas com o botão do canto, ele virou um círculo verde com o ícone do WhatsApp (data-cta="flutuante"). '
            . 'Conferido no navegador: o clique manda whatsapp_botao e whatsapp_gate_aberto (ou whatsapp_click e '
            . 'svd_whatsapp_aberto, de quem já se cadastrou) com botao=flutuante. A jornada do lead passou a guardar o botão. '
            . 'A moldura da animação some no celular (home e IA).',
    ],
    [
        'data' => '2026-12-10',
        'area' => 'site',
        'titulo' => 'Simulador: custo fixo mais enxuto (sistema R$ 500) e imposto sobre as vendas à vista',
        'porque' => 'Usuário: "deixa o custo fixo de 500, que é o preço start do sistema. Não faz sentido ter 1.500 [...] pode '
            . 'diminuir tudo ali do custo [...] a ideia é que a gente faça o cara sair do azul logo [...] 2 meses no máximo" e '
            . '"ele levou em consideração o cálculo do imposto [...] mas não definiu em nenhum lugar o imposto".',
        'efeito' => 'Custo sugerido por tamanho de rede: 10 → R$ 2.300, 40 → R$ 5.000, 120 → R$ 11.500, 300 → R$ 20.000, '
            . '750 → R$ 38.500, 1.500 → R$ 60.500, sempre com sistema em R$ 500. Com as outras respostas no padrão (umas 30 '
            . 'pessoas novas por mês), o caixa sai do vermelho até o mês 2 em todos os tamanhos e não volta. O imposto (12%, '
            . 'que o motor já descontava) virou uma barra na pergunta de custos, fora do total do mês. Link curto v5.',
    ],
    [
        'data' => '2026-12-10',
        'area' => 'site',
        'titulo' => 'Simulador: bônus por nível — quantos níveis, % de cada um e o total com barra',
        'porque' => 'Usuário, sobre a pergunta do teto: "a gente tem que falar assim, quantos níveis você quer pagar? [...] Aí você '
            . 'coloca ali quanto % em cada nível [...] coloca um total embaixo [...] uma barra [...] vai diminuindo todos em '
            . 'proporção". A pergunta só pedia um % total e o simulador dividia sozinho.',
        'efeito' => 'A última pergunta virou "Como você divide cada pedido com a rede?": escolhe de 1 a 10 níveis, põe o % de '
            . 'cada nível (mais carreira e, no completo, prêmios de líderes) e vê o total; a barra do total sobe ou desce '
            . 'todos juntos, na mesma proporção. Vai direto pras tabelas do motor. Planos, links e prontos sem divisão seguem '
            . 'com a divisão do modelo (mesmo resultado de antes). Link curto v4 e link da IA com niveis=8-5-3&carreira=4.',
    ],
    [
        'data' => '2026-12-10',
        'area' => 'site',
        'titulo' => 'Simulador: sem cenários, "Como chegar no lucro" quando dá prejuízo e margem com seletor',
        'porque' => 'Usuário: "cauteloso, provável e otimista tb remove isso. Só deixa o plano que ele configurou. Qdo der '
            . 'prejuízo vamos dar insights de mudanças no plano. Qdo ele clicar já cria o novo e leva ele pra lá [...] a ideia '
            . 'é que ele veja lucros e só fiz cálculo que deu preju" e "margem põe um seletor".',
        'efeito' => 'O resultado e a comparação mostram só o plano configurado (sem a troca de cenário). Plano no prejuízo '
            . 'ganha, logo abaixo do veredito, o quadro "Como chegar no lucro": até 3 mudanças calculadas no próprio plano '
            . '(custo fixo, teto de bônus, entrada, compra mínima, margem, vendas pra clientes, gente nova), a menor de cada '
            . 'uma que dá lucro; sem nenhuma sozinha, junta várias. "Criar essa versão" cria o plano novo e abre o resultado '
            . 'dele (o anterior fica em Meus planos). A margem virou seletor de 20% a 95%, com atalhos da média por tipo de '
            . 'produto; planos e links antigos usam a média do tipo que tinham.',
    ],
    [
        'data' => '2026-12-10',
        'area' => 'site',
        'titulo' => 'Simulador só no modo guiado, com planos prontos que fecham a conta e a margem na primeira pergunta',
        'porque' => 'Usuário: "tira o avançado por enquanto, esconde [...] galera não vai conseguir usar o avançado. Vão focar no '
            . 'processo do simples", "qdo for abrir põe sugestões de planos que deem certo" e "o produto altera a margem de '
            . 'lucro.. melhor pôr a margem média". As respostas padrão ainda fechavam o ano no vermelho (custo fixo de R$ 20 mil '
            . 'pra qualquer rede).',
        'efeito' => 'O /simulador/ manda direto pro guiado. O avançado só abre pelo "Simulador completo" no fim do resultado '
            . '(saíram a tela de escolha, o botão do topo e o "Ajuste fino" da barra; a barra destaca "Novo plano"). A abertura '
            . 'mostra 3 planos prontos (começando, rede pequena, rede formada), cada um conferido no cálculo: só aparece se '
            . 'se paga no cenário provável. A 1ª pergunta virou "Qual a margem do seu produto?", com a margem média de cada '
            . 'tipo. O custo fixo começa numa estrutura enxuta pro tamanho da rede. Na jornada do lead, o resultado do guiado '
            . 'leva o veredito e o código do plano, e o resumo traz o link pra abrir o mesmo plano.',
    ],
    [
        'data' => '2026-12-10',
        'area' => 'site',
        'titulo' => 'Simulador guiado sem investimento inicial: o caixa começa do zero, prejuízo em vermelho e lucro em verde',
        'porque' => 'A pergunta "quanto você vai investir pra começar?" jogava o caixa negativo desde o mês 1 e deixava o '
            . 'gráfico quase todo abaixo do zero, mesmo em plano que dá lucro. Usuário: "tira essa parada de investir no '
            . 'começo [...] começa zerado deixando os meses de prejuízo vermelho e qdo começa dar lucro verde".',
        'efeito' => 'O guiado tem 9 perguntas (saiu a do investimento) e o caixa soma o lucro de cada mês a partir do zero. '
            . 'Barra vermelha enquanto está no prejuízo, verde quando passa a dar lucro. "O investimento volta no mês X" '
            . 'virou "o caixa sai do vermelho no mês X", e o "pior momento" segue dizendo quanto dinheiro é preciso pra '
            . 'atravessar o começo. Links e planos salvos antigos abrem do mesmo jeito; o investimento que vier neles é '
            . 'ignorado. O simulador completo mantém o campo "Investimento inicial" (o ajuste fino abre com zero). A foto do '
            . 'resultado na home e na página dos anúncios foi refeita, e o guia das IAs atualizado.',
    ],
    [
        'data' => '2026-12-09',
        'area' => 'site',
        'titulo' => 'CNPJ no site: rodapés, cases, Política de Privacidade, guia das IAs e dados do Google',
        'porque' => 'Uma IA avaliando o fornecedor apontou que o site não tinha razão social, CNPJ nem endereço, e disse para '
            . 'pedir o CNPJ antes de tudo (Receita, Jusbrasil, Reclame Aqui). Sem ele, a conversa começa com desconfiança.',
        'efeito' => 'CNPJ 23.775.966/0001-04 com o nome fantasia Sistema Venda Direta (a razão social não aparece, pedido do '
            . 'usuário). Sede: Barueri/SP, só a cidade, como na consulta pública; o endereço de São Paulo virou '
            . '"Atendimento". Está nos rodapés da home, cases, IA, WordPress, página MMN, 5 páginas de anúncio e 24 posts '
            . '(e nos posts novos), na Política de Privacidade (controlador), no /guia-ia/ e no taxID do JSON-LD da home. '
            . 'Conferido na Receita: ATIVA desde 02/12/2015.',
    ],
    [
        'data' => '2026-12-09',
        'area' => 'site',
        'titulo' => 'Cadastro só uma vez: quem já preencheu abre demonstração e simulador direto',
        'porque' => 'A caixa de cadastro aparecia sempre na demonstração (regra de 27/11) e no simulador (02/12), mesmo '
            . 'para quem já tinha deixado nome e WhatsApp: vinha preenchida, mas era mais um clique a cada visita. '
            . 'Usuário: "depois q ele preenche os dados 1x, não aparece isso denovo. Libera tudo mais vai guardando '
            . 'aonde ele acessa".',
        'efeito' => 'Identificado neste navegador (cadastro ou formulário) passa direto na demonstração, no simulador, '
            . 'no WhatsApp e na IA; a /demonstracao/ e o sitelink ?abrir=demo abrem o painel sozinhos. Cada abertura '
            . 'continua na jornada do lead ("entrou na demonstração", "entrou no simulador", páginas vistas). Quem '
            . 'nunca preencheu segue vendo a caixa. Para testar a caixa num aparelho já cadastrado: aba anônima.',
    ],
    [
        'data' => '2026-12-09',
        'area' => 'site',
        'titulo' => 'Topo da página dos anúncios arrumado no celular (e nas 4 páginas por segmento)',
        'porque' => 'No celular, o logo e os 3 links ("Ver demonstração", "Simulador de plano", "Cases") dividiam uma linha: '
            . 'o logo encolhia para ~90 px, os links quebravam em duas linhas e a faixa da promoção também. É a primeira '
            . 'tela de quem chega pelo anúncio.',
        'efeito' => 'Abaixo de 768 px: logo de 160 px + botão amarelo "Ver demonstração" em cima, "Simulador de plano" e '
            . '"Cases" numa linha fina embaixo; faixa em uma linha ("Fim de Ano: até 40% OFF", campo curto em '
            . 'inc/promo.php). Conferido em 320, 360, 375, 768, 1024 e 1280 px; no computador ficou como era.',
    ],
    [
        'data' => '2026-12-09',
        'area' => 'ads',
        'titulo' => '8 negativas de nomes de outras empresas que o AI Max comprou; AI Max segue ligado (decisão do usuário)',
        'porque' => 'Desde 07/12 o AI Max da Pesquisa leva quase toda a verba para buscas por outras empresas: em 08/12, R$ 26 em '
            . '"simplifique", "softcom" e "appmax"; em 09/12 até 11h, R$ 28 em "soften", "e commerce", "appmax", "fruitfy" e '
            . '"upseller" (CPC R$ 5,61, visita de 1 s). Em 08/12 a Pesquisa perdeu 90% das aparições por verba, faltando '
            . 'dinheiro para as palavras que trouxeram os leads.',
        'efeito' => 'Negativas de frase appmax, soften, softcom, simplifique, fruitfy e upseller; exatas [e commerce] e '
            . '[ecommerce]. Valem na Pesquisa e na PMax (154 na Pesquisa). Usuário escolheu "Manter e só negativar": o AI '
            . 'Max continua, e os nomes novos são negativados todo dia pelo bloco "AI MAX NA PESQUISA" do relatório.',
    ],
    [
        'data' => '2026-12-09',
        'area' => 'ads',
        'titulo' => 'Pesquisa: verba foi a R$ 41 por uma recomendação e voltou a R$ 20; CPA desejado de R$ 98,40 ficou; anúncio sugerido pausado',
        'porque' => 'O usuário aplicou recomendações do Google ("adicionei 20 em cada campanha"). Às 09:43, a recomendação de verba '
            . 'levou a Pesquisa de R$ 20 para R$ 41 e pôs CPA desejado de R$ 98,40, que antes não havia (CPA real de 25/11 a '
            . '08/12: R$ 79,66, 5 conversões). A PMax continuou em R$ 20, sem mudança registrada. O "Adicionar anúncios '
            . 'responsivos" criou no grupo Venda Direta um segundo anúncio com 6 títulos genéricos ("Fale Conosco", "Entre Em '
            . 'Contato") e destino na home.',
        'efeito' => 'Anúncio sugerido pausado a pedido do usuário; fica só o de 15 títulos. A aplicação automática de recomendações '
            . 'segue ligada por decisão do usuário (anúncio responsivo, força do anúncio, correspondência ampla, aumento de CPA, '
            . 'rotação). Mais tarde o usuário voltou a verba da Pesquisa para R$ 20 ("voltei custo pra 20, ai fica 20 de cada"): '
            . 'as duas campanhas seguem com R$ 20 por dia. O CPA desejado de R$ 98,40, que veio junto com a recomendação, continua '
            . 'na Pesquisa.',
    ],
    [
        'data' => '2026-12-09',
        'area' => 'ads',
        'titulo' => 'Pesquisa: logo de 1200 px; recomendações do Google avaliadas (imagens seguem fora)',
        'porque' => 'Planilha de recomendações do Google para a Pesquisa (nota 88%). Usuário: "o q da pra melhorar" → '
            . 'escolheu imagens e logo. A maior recomendação era pôr imagem: as 3 telas reais de 07/12 estavam '
            . 'reprovadas por "texto sobreposto" (na Pesquisa a imagem não pode ter texto; a PMax aprova as mesmas).',
        'efeito' => 'Logo antigo (142 px) trocado pelo de 1200 px da PMax, só na campanha. As 5 fotos de banco gratuitas '
            . 'do Google também reprovaram na hora (texto ou colagem) e saíram junto com as 3 telas: a Pesquisa segue '
            . 'sem imagem até haver foto real sem texto. Recusadas: anúncio sugerido com títulos genéricos, Rede de '
            . 'Display, lista de clientes (dado pessoal ao Google), formulário de lead do Google. Gateway da tag do '
            . 'Google depende do Cloudflare, com o usuário.',
    ],
    [
        'data' => '2026-12-09',
        'area' => 'ads',
        'titulo' => 'Performance Max: 8 sitelinks, 8 frases de destaque e 16 textos reescritos',
        'porque' => 'A PMax não tinha nenhum sitelink nem frase de destaque (estavam só na Pesquisa) e o grupo aparecia '
            . 'com "Sitelinks" em branco na qualidade do anúncio. Dos 15 títulos, 4 estavam sem acento ("Fabricas", '
            . '"Industrias", "Industria", "Gestao") e vários eram genéricos ("Plataforma Completa", "Consultores Ativos"). '
            . 'Os títulos longos e as descrições falavam em "Tudo em 1 para o Sucesso" e "Revolucionar", sem dizer o que '
            . 'o sistema faz. Usuário: "vamos trabalhar os siteslinks pra melhorar o anuncio" → "o titulos tb" → '
            . '"Trocar tudo", com o preço.',
        'efeito' => 'Sitelinks próprios da PMax, sem UTM (o gclid já dá a campanha no GA4): Ver demonstração, Simular '
            . 'comissões, Planos e mensalidade, Cases reais, Integração com ERP e NF, Falar com especialista, Suporte 24h '
            . 'com IA e Montar plano de comissão. As 8 frases de destaque da Pesquisa, menos a da promoção. Saíram 9 '
            . 'títulos, 4 títulos longos e 3 descrições. Entraram textos concretos: comissão e bônus automáticos, loja '
            . 'e escritório no celular, demonstração real, 5 países, binário ou unilevel e "Mensalidade desde R$ 500". '
            . 'O preço serve para afastar o clique só por curiosidade. Ficaram os que mais trouxeram clique (Portal do '
            . 'Distribuidor B2B, Controle de Estoque e CDs, Suporte 24h com IA). Tudo entrou em análise no Google em 09/12. '
            . 'Script: ajustes-ia.py --pmax-extensoes / --pmax-textos. A leitura de 15/12 junta esta troca e a das '
            . 'imagens de 08/12.',
    ],
    [
        'data' => '2026-12-08',
        'area' => 'ads',
        'titulo' => 'Performance Max: imagens com telas reais, logo em 1200 px, sem os vídeos de 2023 e sem transmissão ao vivo',
        'porque' => 'Primeiro dia da PMax (07–08/12): R$ 23,53, 72 cliques e nenhum lead. 93% das impressões foram no '
            . 'YouTube do celular, em jogo de futebol, oração ao vivo, ruído branco e funk. As 53 visitas do dia 07 ficaram na home, '
            . 'com cerca de 24 s cada: 1 clique no botão do WhatsApp e nenhum cadastro. As imagens da reunião eram geradas por IA (gente olhando '
            . 'um painel inventado com a nossa marca). Os 6 vídeos eram automáticos, e 2 ainda mostravam a tela de 2023 com '
            . 'o banner de outra empresa. O logo tinha 139 px. Usuário: "deveriamos melhorar as fotos e videos do '
            . 'performance max ne?" → "pode fazer, autorizo".',
        'efeito' => 'Saíram as 9 imagens geradas por IA e os 2 vídeos com a tela de 2023. Entraram 9 imagens com telas '
            . 'reais da demonstração (painel, rede, graduação, bônus, loja e celular) nos 4 formatos: 1,91:1, 1:1, 4:5 '
            . 'e 9:16. O grupo ficou com 12 telas reais e 8 fotos de banco. Logo quadrado redesenhado em vetor, 1200 px. '
            . 'Exclusão de transmissão ao vivo na conta (só YouTube e Display). Três vídeos reais de 20 s (16:9, 9:16 '
            . 'e 1:1, com as telas reais) subidos pela API do Ads ("manda os videos via api") para o canal que o Google '
            . 'mantém para a conta, como não listados: youtu.be/D1mGfVDyRlk, youtu.be/T4CinpuLKMU, youtu.be/apWISfpHPIc. '
            . 'Entraram no lugar dos 4 automáticos. Gerador: automation/ads/criativos/. Acompanhamento no relatório das 7h '
            . '(taxa de clique por origem do criativo e qualidade da visita por campanha). Leituras: 09/12 (primeiro dia '
            . 'inteiro), 15/12 (semana) e 21/12 (decisão da verba).',
    ],
    [
        'data' => '2026-12-07',
        'area' => 'medicao',
        'titulo' => 'GTM versão 8: conversões do WhatsApp e do formulário disparam na hora certa',
        'porque' => 'A versão 7 (da consultora) disparava "Whatsapp" no clique do botão da caixa (#zg-b) e em qualquer '
            . 'clique em wa.me: contava cadastro da demonstração como WhatsApp, contava quem desistia na caixa e NÃO '
            . 'contava quem já era cadastrado. "Formulário" disparava no envio e se perdia na troca de página. Usuário: '
            . '"a consultora não vai ajudar, vc que vai administrar" — deu permissão total à conta de serviço.',
        'efeito' => 'Acionadores novos: evento svd_whatsapp_aberto (WhatsApp abriu de fato) e svd_formulario_enviado '
            . '(tela de sucesso); os 3 antigos apagados. Publicado pela API como versão 8, com nota (voltar = publicar a 7). '
            . 'Testado no site no ar: cadastro novo e já cadastrado contam; demonstração e desistência não; '
            . 'formulário conta completo. Leitura do conteiner: automation/ads/gtm.py.',
    ],
    [
        'data' => '2026-12-07',
        'area' => 'ads',
        'titulo' => 'WhatsApp do anúncio: mensagem pronta diz que veio do Google',
        'porque' => 'O botão de WhatsApp no anúncio (criado na reunião) leva direto pra conversa, sem passar pelo site: '
            . 'não vira lead no painel nem conversão. A mensagem pronta era "Seja bem vindo ao Sistema de Venda Direta", '
            . 'que não dizia de onde a pessoa veio. Usuário: "pode fazer".',
        'efeito' => 'Agora: "Olá! Vi o anúncio do Sistema Venda Direta no Google e quero saber mais." (mesmo recurso nas '
            . 'duas campanhas e na conta). Quem chegar com essa frase veio do anúncio: o comercial registra no painel.',
    ],
    [
        'data' => '2026-12-07',
        'area' => 'medicao',
        'titulo' => '1 lead = 1 conversão: só o cadastro (generate_lead) conta pro lance; remarketing liberado na política',
        'porque' => 'Com as duas campanhas em maximizar conversões, um lead de WhatsApp ou formulário contava 2 '
            . '(generate_lead + a conversão do GTM), e o acionador do GTM (botão #zg-b) contava o cadastro da '
            . 'demonstração como "WhatsApp". Teste no Chrome confirmou. Usuário escolheu "1 lead = 1 conversão" e '
            . '"quero remarketing" (a tag do Ads do GTM já mandava remarketing e a política dizia que não).',
        'efeito' => '"Whatsapp - Sistema Venda Direta", "Formulário Contato - SVD" e "Contato" viraram secundárias '
            . '(seguem medidas); metas do YouTube (inscrição e visualização) fora do lance; generate_lead conta 1 por '
            . 'sessão no GA4 (no Ads a contagem de ação importada do GA4 não muda pela API). Ferramenta: '
            . 'automation/ads/metas-conversao.py. /privacidade/ atualizada: remarketing no Google, YouTube e parceiros, '
            . 'cookies do Google, como desligar. 12 leads "Teste Google" (#68–#79, gclid falso) apagados do painel a '
            . 'pedido; cópia em /data/backup/svd-leads/testes-google-2026-12-07.json.',
    ],
    [
        'data' => '2026-12-07',
        'area' => 'ads',
        'titulo' => 'Performance Max e AI Max: 149 negativas, só presença, páginas fora da expansão e telas reais no lugar das de 2023',
        'porque' => 'A PMax nasceu sem nenhuma negativa (as 146 da Pesquisa não valem pra ela), por "presença ou '
            . 'interesse" (a Pesquisa é só presença desde 30/11) e com expansão de URL livre; das 2 telas da loja de 2023, '
            . 'uma foi reprovada pelo Google e a outra tinha marca d\'água iStock. Liberado pelo usuário.',
        'efeito' => 'PMax: as 146 negativas da Pesquisa + 3 de quem procura trabalho ("seja revendedora", "quero ser '
            . 'revendedora", "trabalhe conosco"; as outras 8 já existiam). Geo: só presença. As duas campanhas não '
            . 'mandam mais clique pra /blog, posts (/20..), /privacidade, /descadastrar, /guia-ia, /painel-leads e '
            . '/simulador/ia. Imagens: saíram as 2 de 2023; entraram 3 telas reais (início do escritório e visão geral '
            . 'do admin, paisagem e quadrada) na PMax e na Pesquisa — o grupo da PMax tem limite de 20 imagens. PMax '
            . 'segue em janeiro sem data de fim (decisão do usuário); a agenda de 02/01 não pausa mais o relatório '
            . 'diário se houver outra campanha ligada. Ferramenta: automation/ads/ajustes-ia.py.',
    ],
    [
        'data' => '2026-12-07',
        'area' => 'medicao',
        'titulo' => 'Google Tag Manager em todas as páginas; GA4 e Google Ads passam a vir só pelo GTM',
        'porque' => 'O pessoal do Google criou o contêiner GTM-5GVDDWJR na reunião. Usuário: "adicionar isso em '
            . 'todas as paginas" e "pode remover o analytics do site, senão dá conflito.. vou pôr no tag manager" '
            . '/ "remove só o analytics" (avisado antes de que o GA4 ficaria sem medição até a tag ser publicada no GTM).',
        'efeito' => 'GTM carrega pelo inc/analytics.php, fora pra equipe, robô e quem desligou a medição (o Tag '
            . 'Assistant com ?gtm_debug= carrega sempre). Os 23 posts usavam um bloco de GA4 próprio, sem a tag do '
            . 'Google Ads (a conversão do WhatsApp não disparava neles) e, nos 21 anteriores a 03/12, sem o "desligar '
            . 'a medição"; agora carregam o mesmo include, e o template do blog-bot também. Teste no Chrome: com o '
            . 'GA4 vindo do GTM, os eventos do site (generate_lead, whatsapp_click, whatsapp_botao, demo_click…) iam '
            . 'só pro Google Ads e o GA4 recebia só a page_view. O gtag() do site passou a mandar todo evento sem '
            . 'destino com send_to do GA4, e eles voltaram a chegar. NÃO criar no GTM tag de evento que o site já '
            . 'manda nem conversão de WhatsApp: conta em dobro. Voltar o GA4 pro código: SVD_GA4_PELO_GTM = false. '
            . 'Na sequência o usuário pediu o mesmo pro Google Ads ("tem que remover as do google ads, vai ficar só pelo '
            . 'tag manager"): a tag AW e a conversão do WhatsApp saíram do código. Pro GTM o site manda no dataLayer '
            . 'svd_whatsapp_aberto (WhatsApp abriu, depois do cadastro), svd_cadastro e svd_demo_aberta, com svd_pagina, '
            . 'svd_botao e svd_metodo. A conversão do WhatsApp no GTM tem que usar o svd_whatsapp_aberto (rótulo '
            . 'k1oFCNfL9M8CELiu0eUD) e o Vinculador de conversões em todas as páginas. Até a consultora publicar, a '
            . 'conversão do WhatsApp não dispara. Voltar: SVD_ADS_PELO_GTM = false. Formulário: o acionador de envio de '
            . 'formulário do GTM disparava, mas a página troca na hora e o pedido principal da conversão se perdia '
            . '(teste no Chrome); o site passou a mandar svd_formulario_enviado na tela de sucesso (?mail=ok), uma vez por '
            . 'sessão. Visto no mesmo teste: a tag do Ads do GTM manda remarketing (rmkt/collect), e a /privacidade/ diz '
            . 'que não usamos dado pra anúncio personalizado — decidir: desligar no GTM ou atualizar a política.',
    ],
    [
        'data' => '2026-12-07',
        'area' => 'ads',
        'titulo' => 'Performance Max criada com o Google: "SVD - Performance MAX", R$ 20/dia, maximizar conversões',
        'porque' => 'Proposta do especialista do Google na reunião de 07/12 (criada às 15h20): levar o anúncio '
            . 'além da Pesquisa (YouTube, Display, Gmail, Discover, Maps). Contraria o "não aceitar Performance Max '
            . 'agora" da pauta; decisão do usuário com o Google.',
        'efeito' => 'Verba própria de R$ 20/dia, sem data de fim, Brasil (presença OU interesse), português. 1 grupo '
            . 'de recursos (final: home, com expansão de URL ligada): 15 títulos, 5 títulos longos, 5 descrições, '
            . '18 imagens (9 geradas pela IA do Google, 7 de banco de imagem, 2 telas antigas da loja de 2023, uma '
            . 'com marca d\'água iStock), 6 vídeos do YouTube gerados pelo Google, logo, WhatsApp. Sinal de público: '
            . '12 temas de busca voltados a indústria/fabricante B2B + 1 público. Exclui 18–24 e 65+ anos e a renda '
            . '50% mais baixa. Sem palavra negativa (as 146 da Pesquisa não valem aqui). Metas da campanha: lead, '
            . 'contato (WhatsApp), compra e ligação. Leitura: automation/ads/pmax.py.',
    ],
    [
        'data' => '2026-12-07',
        'area' => 'ads',
        'titulo' => 'Reunião com o Google: Pesquisa em maximizar conversões, verba R$ 30 → R$ 20, AI Max e WhatsApp no anúncio',
        'porque' => 'Ajustes feitos pelo especialista do Google com o usuário na reunião de 07/12 (14h33–15h20). '
            . 'De manhã a leitura era perda por ranking de 39–55% com verba sobrando.',
        'efeito' => 'Lance: maximizar cliques (teto R$ 10) → maximizar conversões, sem CPA alvo; entrou em '
            . 'aprendizado. Verba R$ 30 → R$ 20/dia (total da conta com a PMax: R$ 40/dia). AI Max ligado: busca '
            . 'além das palavras-chave, textos gerados pelo Google e expansão de URL final; termos proibidos nesses '
            . 'textos: ChatGPT, Ferramenta Gratuita, Grátis. WhatsApp no anúncio (botão "Posso ajudar?", 11 99456-6726) '
            . 'na conta toda: esse clique vai direto pro WhatsApp, sem passar pelo site nem pelo cadastro. Logo, nome da '
            . 'empresa e 2 imagens na Pesquisa. Títulos: saiu a contagem regressiva "Desconto Acaba em…" dos dois '
            . 'anúncios; Sistema MMN ganhou "Aplicativo para MMN", "Site de Marketing Multinivel" e "Script Marketing '
            . 'Multinivel" (saíram "Plano Binário e Unilevel" e "Sistema Binário Multinível"); Venda Direta trocou o '
            . 'título fixo 1 "Sistema de Venda Direta" por "Aplicativo de Venda Direta" e ganhou "Escritorio Virtual '
            . 'MMN". Grupo Sistema MMN: exclui 18–24 e 65+ anos e a renda 50% mais baixa. Horário 06–24h e as 146 '
            . 'negativas continuam.',
    ],
    [
        'data' => '2026-12-07',
        'area' => 'medicao',
        'titulo' => 'Tag do Google Ads no site e gatilho do WhatsApp: a conversão "Whatsapp - Sistema Venda Direta" passa a disparar',
        'porque' => 'O pessoal do Google: "esse botão precisa ser rastreado, tem que ter um gatilho". A conversão era '
            . 'PRINCIPAL na conta, mas o site nunca tinha carregado a tag do Ads (só o GA4): zero disparo desde sempre.',
        'efeito' => 'Tag AW-1018451768 (sem personalização de anúncio; fora pra equipe, robô e quem desligou a '
            . 'medição). A conversão dispara quando o WhatsApp abre de fato. Evento whatsapp_botao no clique, antes do '
            . 'cadastro, com o botão (flutuante, cabeçalho, formulário, meio da página); dimensão "botao" no GA4 e '
            . 'quadro "Qual botão de WhatsApp" na aba Interesse. Atenção: um lead novo pelo WhatsApp conta 2 conversões '
            . 'principais (generate_lead + WhatsApp), e desde a reunião isso pesa no lance.',
    ],
    [
        'data' => '2026-12-07',
        'area' => 'ads',
        'titulo' => 'Teto do maximizar cliques R$ 8 → R$ 10, horário 06h–24h, 6 negativas e "sistema para multinivel"',
        'porque' => 'Leitura de 23/11 a 06/12: perda de parcela por ranking de 39–55% desde 03/12, com 0% por verba; '
            . 'madrugada (00–06h) com 12% do gasto e nenhuma conversão; R$ 45+ em termos sem lead útil (stc, '
            . '"empresa de multinível", "mkt multinivel").',
        'efeito' => 'Aplicado de manhã (automation/ads/teto-horario.py, negativas.py, palavras.py). O teto durou até '
            . 'a tarde: na reunião com o Google o lance virou maximizar conversões e o teto deixou de existir. '
            . 'Horário, negativas e a palavra nova continuam valendo.',
    ],
    [
        'data' => '2026-12-02',
        'area' => 'site',
        'titulo' => 'Fotos reais do sistema no site (home, Sistema MMN, promoção e demonstração)',
        'porque' => 'Usuário: "acessa a demo e tira várias fotos pra pôr no site, não tem foto do sistema, analisa o que '
            . 'pôr em cada lugar". O site só tinha ícones e uma animação genérica no topo.',
        'efeito' => '9 telas da demonstração (escritório, rede, graduação, bônus, links, loja, painel, relatórios, plano) '
            . '+ escritório no celular. Home: topo com painel + celular e galeria "O sistema por dentro"; '
            . '/sistema-mmn/, /sistema-venda-direta/ e /demonstracao/ com as telas do assunto. Clique amplia; GA4 '
            . 'telas_sistema. Nome da conta demo trocado e listas com nomes cortadas. ATENÇÃO: a própria demo mostra '
            . 'nomes e empresas que parecem reais (rede, qualificação) e produtos do cliente no painel.',
    ],
    [
        'data' => '2026-12-02',
        'area' => 'painel',
        'titulo' => 'Lead mostra o que a pessoa fez no simulador: zap, compartilhar, IA e comparar',
        'porque' => 'Usuário: "põe gatilhos pra gente saber o comportamento do cliente quando clica no zap, quando '
            . 'compartilha com alguém, quando usa IA, quando compara".',
        'efeito' => 'Cada gatilho grava no lead (leads.eventos, /lead-evento.php, casado pelo WhatsApp do cadastro) '
            . 'com o link do plano da hora, e vai pro GA4 (simulador_zap, simw_compartilhar, simulador_link, '
            . 'simw_comparar, simulador_ia). O card do lead ganha uma etiqueta por tipo e a linha do tempo das 5 '
            . 'últimas ações, com "abrir o plano".',
    ],
    [
        'data' => '2026-12-02',
        'area' => 'site',
        'titulo' => 'Simulador "IA friendly": montar o plano com ChatGPT ou Claude, e o lead mostra quem levou pra IA',
        'porque' => 'Usuário: "ve se tem como pôr um botão pra abrir o simulador junto com uma IA... faça ele IA friendly", '
            . '"põe ícones do Claude e do Codex" e "salva isso no lead pra gente saber que ele levou a conversa pra IA".',
        'efeito' => 'Chamada "Prefere conversar?" com os logos no guiado, no avançado e na escolha de modo; o botão abre '
            . 'o ChatGPT ou o Claude já com as instruções e o plano atual. A IA lê /simulador/ia/ (gerado de '
            . 'automation/simulador/doc-ia.js; /llms.txt aponta pra ela) e devolve um link legível '
            . '(?segmento=...&teto=... ou ?modo=avancado&bonus.rede.niveis=...) que abre direto no resultado. '
            . 'O clique grava no lead (coluna eventos, /lead-evento.php) e o card ganha a etiqueta "levou pra IA" '
            . 'com o link do plano. GA4: simulador_ia, simulador_ia_aberto, simw_link_ia, simulador_link_ia. '
            . 'Bloco do PB do avançado ficou só com o valor do PB (o resto em "Mais opções do ponto").',
    ],
    [
        'data' => '2026-12-02',
        'area' => 'site',
        'titulo' => 'Simulador avançado repensado: 3 passos, Carregar, "?" de ajuda e sem binário',
        'porque' => 'Usuário, testando o /simulador/?modo=avancado: "tira o binário daqui", "arruma isso, tá confuso '
            . 'tudo junto", "tem que ter um carregar" e "põe um ? do lado de cada label, quando clica abre um modal '
            . 'explicando o que é cada coisa, com imagem". O guiado é a referência ("o wizard tá ótimo").',
        'efeito' => 'Abas viram 3 passos (Regras do plano > Rede e custos > Resultado) + "Mais detalhes", com '
            . 'Voltar/Continuar no fim. Carregar abre planos do guiado e salvos no avançado; F5 não perde nada '
            . '(rascunho automático). ~100 "?" (110 explicações com exemplo e figura, js/simulador-ajuda.js). '
            . 'Binário fora (link antigo abre como unilevel). Guiado: 6 opções em produto e rede. '
            . 'Eventos GA4: simulador_carregar, simulador_carregar_aberto, simulador_salvar.',
    ],
    [
        'data' => '2026-12-02',
        'area' => 'site',
        'titulo' => 'Home: selo "Novo" no Simulador do menu e card do simulador guiado',
        'porque' => 'Usuário: "no simulador do menu do site, dá um destaque como novidade.. e põe um card '
            . 'também". A home não tinha card do simulador, só o link no menu.',
        'efeito' => 'Menu (computador e celular) com selo "Novo"; no celular o Simulador subiu pra 2ª opção. '
            . 'Card em destaque logo depois do topo (#simulador-plano) com a tela real do resultado e o '
            . 'botão "Simular meu plano" (abre a caixa de cadastro e depois o modo guiado). O card '
            . '"Plano de Compensação" ganhou o link "Simular o meu".',
    ],
    [
        'data' => '2026-12-02',
        'area' => 'site',
        'titulo' => 'Simulador guiado (10 perguntas) e escolha guiado × avançado logo depois do cadastro',
        'porque' => 'Usuário: "o simulador ainda tá bem confuso... imagina pra uma pessoa leiga usar". O /simulador/ '
            . 'mostrava ~70 regras com termo técnico (PB, compressão, níveis 50·5·5·5).',
        'efeito' => 'Novo /simulador/guiado/: 10 perguntas com ícones, resultado em linguagem simples (para onde '
            . 'vão R$ 100 vendidos, caixa mês a mês, dicas calculadas), vários planos e comparação. Mesmo motor '
            . 'e mesmo cadastro. Depois do cadastro o /simulador/ pergunta "Guiado (recomendado) ou Avançado". '
            . 'Leads do guiado entram com origem "Simulador guiado". Eventos GA4: simulador_escolha, simw_*.',
    ],
    [
        'data' => '2026-12-02',
        'area' => 'site',
        'titulo' => 'Simulador passa pelo cadastro (nome + WhatsApp), como a demonstração',
        'porque' => 'O /simulador/ abria livre desde 26/11 ("sem lead capturado à força") e o menu levava '
            . 'direto pra ele. Usuário: "botão simulador do menu não tá pegando dados". A regra de 23/11 '
            . 'vale pra ele também: quem não deixa contato não tem interesse.',
        'efeito' => 'Link pro simulador abre a caixa sempre (preenchida pra quem já se identificou; mesmos dados '
            . 'não geram lead novo). Chegar direto no /simulador/ (Google, link copiado) abre a caixa com o '
            . 'simulador borrado atrás e o botão "Liberar o simulador". Canal "simulador" no lead, '
            . 'generate_lead com metodo=simulador, evento simulador_gate_aberto. As calculadoras de faixa '
            . 'das páginas de produto seguem livres.',
    ],
    [
        'data' => '2026-11-30',
        'area' => 'ads',
        'titulo' => 'Pausa de "plataforma (de) venda direta", +25 negativas, localização só por presença',
        'porque' => 'De 27 a 30/11 a campanha gastou R$ 115 em 19 cliques e trouxe 2 leads. Um era comprador '
            . '("como montar um mmn", no cadastro da demonstração). O outro era consumidor procurando o Yampi, '
            . 'e 6 dos 19 cliques (R$ 34, 29%) foram buscas de quem procurava outra empresa ("dealers venda '
            . 'direta", "trazpraca club", "yampi é confiavel"), todas pelas duas palavras com "plataforma". '
            . '[yampi] já era negativa exata e não barrou a busca com "é confiavel".',
        'efeito' => 'As duas palavras pausadas. 20 negativas de frase (nomes de empresa, líderes e escolas de MMN) '
            . 'e 5 exatas (multinivel, multinível…). Localização de "presença ou interesse" para "presença". '
            . 'Parceiros de pesquisa seguem ligados (R$ 1,95 no mês; foram o canal mais barato em outubro). '
            . 'Lead 61 marcado perdido; o Google não aceita retirar conversão importada do GA4, e o lance '
            . '(maximizar cliques) não aprende com conversão. coderush.com.br/sistemavendadireta/ passou a '
            . 'redirecionar (301) pro domínio do SVD.',
    ],
    [
        'data' => '2026-11-27',
        'area' => 'medicao',
        'titulo' => 'Demonstração passa pelo cadastro (nome + WhatsApp); anúncio troca "sem cadastro" por "agora"',
        'porque' => 'O último lead real foi em 26/10. Em 28 dias de Fim de Ano, dos visitantes pagos, 8 clicaram '
            . 'em "ver demonstração", 12 usaram a calculadora e nenhum abriu WhatsApp ou formulário: o anúncio '
            . 'prometia "Demonstração sem Cadastro", a pessoa entrava no painel e saía sem deixar contato. O '
            . 'sitelink "Ver demonstração" ia direto pro painel, pulando o site (e o GA4). A verba também tinha '
            . 'caído de ~R$ 250/semana (set–out, quando vinham 2–4 leads por semana) para R$ 60–120.',
        'efeito' => 'inc/zap-gate.php intercepta também os links da demonstração (caixa âmbar, lead com canal '
            . '"demo", generate_lead com metodo=demo, evento demo_gate_aberto); posts do blog recebem o cadastro '
            . 'pela faixa da promoção. Sitelink aponta pra /sistema-mmn/?abrir=demo, que abre o cadastro na '
            . 'chegada. Título fixo dos dois anúncios: "Veja a Demonstração Agora"; destaque "Demonstração na '
            . 'hora"; textos do site sem "sem cadastro" na demonstração (calculadora e simulador seguem livres). '
            . 'Verba de R$ 20 para R$ 30/dia. Relatório diário conta a seca desde o último lead real, lendo também '
            . 'o arquivo de 23/11. À tarde, a pedido do usuário ("só vê apresentação quem deixar um contato pelo '
            . 'menos"): nenhum link do site aponta mais pro painel — home, LPs, simulador, 44 links em 22 posts e o '
            . 'blog-bot vão pra /demonstracao/ (noindex), que abre o cadastro na chegada; clique do meio, nova aba e '
            . 'link copiado deixam de pular o cadastro. As 4 LPs de segmento ganharam o botão da demonstração.',
    ],
    [
        'data' => '2026-11-23',
        'area' => 'site',
        'titulo' => 'Blog de 49 para 20 posts (repetidos juntados com 301), temas novos e reforço da /sistema-mmn/',
        'porque' => 'O blog fez 989 impressões e 7 cliques em 28 dias, 66% num post só: 13 grupos de post '
            . 'repetido (6 sobre pagamento e logística, 6 sobre CRM, 5 sobre governança — dois com o mesmo '
            . 'título) dividiam as impressões, porque o bot sorteava de lista fixa e só evitava os 8 últimos '
            . 'temas. E as buscas de compra ("sistema mmn", "sistema de marketing multinível"…, ~1.000 '
            . 'impressões em 90 dias) caíam todas na home, posição 12-15, e não na /sistema-mmn/.',
        'efeito' => '29 posts viraram 301 para o melhor do grupo (scripts/juntar-posts.js, mapa no nginx). O '
            . 'bot passou a excluir todo tema já publicado e ganhou 10 temas novos do Search Console. Home com '
            . 'dois links no corpo para a /sistema-mmn/; "software" no title dela; âncoras dos posts '
            . 'nomeando o produto. Leitura marcada para 21/12 em docs/seo-medicao.md.',
    ],
    [
        'data' => '2026-11-23',
        'area' => 'medicao',
        'titulo' => 'Cadastro obrigatório antes de abrir o WhatsApp (nome + WhatsApp, e-mail opcional)',
        'porque' => 'Todo botão de WhatsApp abria o app direto e o painel ganhava só uma linha "zap" anônima, '
            . 'com um código [ref] e mais nada: sem nome, sem telefone, sem como retornar se a pessoa '
            . 'desistisse antes de mandar a mensagem, e sem dado pra remarketing. Decisão do usuário: "se ele '
            . 'não der alguma informação, é que ele não tem interesse" — sem botão de pular.',
        'efeito' => 'inc/zap-gate.php nas 12 páginas com WhatsApp (home, ofertas, MMN, cases, simulador, IA, '
            . 'blog, WordPress). Cada cadastro vira lead com nome no painel (mesmos filtros de spam e mesmo '
            . 'e-mail pra equipe), dispara generate_lead — a conversão principal no Ads, sem contagem dupla — '
            . 'com telefone/e-mail no user_data da tag, e abre o WhatsApp com "Olá! Sou {nome}" e o [ref]. '
            . 'Quem já se identificou passa direto. Evento whatsapp_gate_aberto mede quem desiste no cadastro.',
    ],
    [
        'data' => '2026-11-23',
        'area' => 'ads',
        'titulo' => 'Fim de Ano religada em 23/11 com o plot "Feche 2026 na planilha pela última vez"',
        'porque' => 'Na pausa (05–22/11) o site teve ~2 visitas reais por dia e nenhum lead: das 115 sessões do '
            . 'GA4, 33 eram reais — o resto, robô (inclusive "Paid Search" com gclid da promoção vindo da '
            . 'Albânia e dos EUA, com gasto zero). No Search Console, "sistema venda direta" segue top 3 e '
            . '"sistema mmn" caiu pra posição 20–30. A /sistema-venda-direta/, destino do grupo Venda Direta, '
            . 'abria falando de multinível e segurava o visitante pago 12 s (3,5 min na /sistema-mmn/).',
        'efeito' => 'LP de venda direta: H1 de venda direta, demonstração como botão do topo, três blocos de '
            . 'processo num só, assistente de IA no escritório e formulário de "demonstração guiada com o seu '
            . 'plano". Home: selo da promoção, frase de benefício no topo, IA e cases subindo. Anúncios: '
            . '"Comece 2027 com Sistema Novo", "Comissão sem Planilha em 2027", "Assistente de IA no '
            . 'Escritório" e contagem regressiva a partir de 15/12. Religada no mesmo dia a pedido do '
            . 'usuário ("pra gente ir alinhando até 01/12"), com o relatório diário; no crontab ficaram '
            . 'verba R$ 10 em 24/12 e relatório pausado em 02/01.',
    ],
    [
        'data' => '2026-11-23',
        'area' => 'painel',
        'titulo' => 'Painel de leads zerado para contar só a campanha de dezembro',
        'porque' => 'Pedido do usuário: começar a contagem de novo. Os 44 registros (ago–nov: 2 vendas '
            . 'fechadas, R$ 8.500; 4 qualificados e 2 em demonstração ainda abertos; 25 robôs) misturavam '
            . 'campanhas encerradas com o que vem agora. Sete deles eram spam "Free AI API" de 22–23/11.',
        'efeito' => 'Histórico arquivado em /data/backup/svd-leads (sqlite + CSV) e no Drive '
            . '(backup:backup/svd-leads). Numeração segue do 58, sem colidir com o arquivo. Filtro do '
            . 'formulário barra mensagem com 2+ links e celular sem o 9. Relatório diário conta a seca a '
            . 'partir de 23/11 enquanto o banco estiver vazio. Abas de tráfego e investimento usam janelas '
            . 'móveis do GA4/Ads e não precisaram de reset.',
    ],
    [
        'data' => '2026-11-16',
        'area' => 'site',
        'titulo' => 'Preparação para dezembro: promoção que não sobrevive ao prazo, vitrine sem MedPlant/Accenti, IA na home',
        'porque' => 'Simulando 01/01/2027, as LPs seguiam vendendo a Fim de Ano: a conta de dias truncava '
            . '"10 horas depois do prazo" pra 0 e mantinha a promoção ativa um dia inteiro; e, mesmo '
            . 'desligada, título, H1, preço riscado, "garantir o desconto" e rodapé legal continuavam no ar. '
            . 'A MedPlant estava sob embargo do cliente mas aparecia nas 6 LPs (lista e card com loja); a '
            . 'loja da Accenti responde 522 do Cloudflare. Na home, o botão "Quero testar uma demonstração" '
            . 'levava ao formulário, e o texto prometia "qualquer plano de compensação" e "todas as '
            . 'integrações que você vai precisar".',
        'efeito' => 'Dias contados por calendário (promoDiasRestantes, usado pelas 5 LPs). Sem promoção '
            . 'vigente as LPs mostram preço cheio (R$ 5.000), "Quero uma proposta", card da home e nenhum '
            . 'texto de desconto — conferido renderizando em 01/01/2027. CLIENTES_OCULTOS em inc/promo.php '
            . 'tira MedPlant e Accenti das vitrines. Home: "Entrar na demonstração" (sem cadastro) + "Falar '
            . 'com um especialista"; seção nova do assistente de IA no escritório (Medinho como exemplo, sem '
            . 'citar cliente), separada do agente de WhatsApp da BFR; "Tecnologia que evolui com o seu '
            . 'negócio" com revisão humana explícita; pergunta do assistente no FAQ. O modal da home, morto '
            . 'desde 31/08 por prazo cravado, agora lê o calendário mas segue desligado (interstitial no celular).',
    ],
    [
        'data' => '2026-11-04',
        'area' => 'ads',
        'titulo' => 'Campanha "SVD - Promocao Fim de Ano" pausada até dezembro, a pedido',
        'porque' => 'Decisão do usuário: pausa pra entregar outros trabalhos, volta em dezembro com '
            . 'campanha nova. Nenhum lead desde o #50 (26/10). Pausada só no nível da campanha — '
            . 'grupos e anúncios seguem ativos, religar é um clique. O e-mail diário de Ads foi '
            . 'comentado no cron (#PAUSA-ADS) pra não mandar "R$ 0,00" todo dia.',
        'efeito' => 'Leitura dos 4 primeiros dias (01 a 04/11, contra 25 a 31/10 da 10 Anos): 18 cliques '
            . 'e R$ 78,10 — CPC R$ 4,34 (era R$ 5,63), ~5 cliques/dia (eram ~3), CTR 14% (era 7%). '
            . 'A demonstração funcionou como chamada: 4 demo_click em 17 sessões pagas, todos vindos '
            . 'da /sistema-mmn/. Zero WhatsApp e zero lead. As 7 sessões pagas da /sistema-venda-direta/ '
            . 'ficaram em média 12 s (na semana anterior, 5 min) — amostra pequena, mas é a primeira '
            . 'coisa a olhar na volta. Parceiros: 2 cliques, R$ 1,95. Negativas "ltda" e '
            . '"componentes de metal" (busca por empresa homônima, R$ 3,34).',
    ],
    [
        'data' => '2026-10-27',
        'area' => 'ads',
        'titulo' => 'Campanha nova "SVD - Promocao Fim de Ano" (01/11 a 31/12): Maximizar cliques, parceiros ligados, demonstração no anúncio',
        'porque' => 'A 10 Anos termina em 31/10 e foi decidido não estender. A leitura de outubro mostrou '
            . 'que o problema não era aparecer: de 06 a 25/10 foram 70 cliques e R$ 301 sem lead, com a '
            . 'meta de topo batida. Parcela de impressão otimiza pra ser visto; o gargalo era a pessoa '
            . 'chegar e não chamar. Cruzando os 11 gclids dos leads pagos com o click_view: 3 vieram de '
            . 'parceiros de pesquisa (108 cliques, R$ 99,60 — ~R$ 33 por lead) contra 8 do Google '
            . '(R$ 1.557 — ~R$ 195 por lead).',
        'efeito' => 'Criada pelo automation/ads/criar-campanha-fim-de-ano.py, ativa com início em 01/11: '
            . 'R$ 20/dia, Maximizar cliques com teto R$ 8, Google + parceiros. Só os grupos com busca '
            . '(Sistema MMN, 24 palavras; Venda Direta, 8) — Concorrentes e Fundo de Funil ficaram de fora '
            . 'por falta de volume. Título 1 fixo no produto, título 2 alterna "Até 40% de Desconto" e '
            . '"Demonstração sem Cadastro". 102 negativas e destaques herdados; sitelinks e promoção '
            . '(até 40%) novos, com utm_campaign=promo-fim-de-ano. No site, a promoção vira sozinha à '
            . 'meia-noite de 01/11 (calendário em inc/promo.php), sem herdar as "7 das 10 vagas". '
            . 'Leitura: 08/11 (cliques/dia, CPC, parcela de parceiros, demo_click) e 15/11 (lead).',
    ],
    [
        'data' => '2026-10-27',
        'area' => 'site',
        'titulo' => 'Card de compartilhamento da oferta dizia "ATÉ 31/08" havia dois meses',
        'porque' => 'O og:image das LPs era uma imagem só, com o prazo desenhado nela. A data no texto da '
            . 'página vinha da constante; a da imagem, ninguém atualizou. Todo link da oferta mandado no '
            . 'WhatsApp desde setembro abria com uma promoção vencida no card.',
        'efeito' => 'Uma imagem por promoção (imagens/og-oferta-<slug>.jpg), escolhida pelo calendário. '
            . 'Também: a demonstração sem cadastro ganhou chamada no primeiro bloco da /sistema-venda-direta/ '
            . '(antes só no cabeçalho), e o GA4 passou a registrar demo_click (evento-chave), que aparece '
            . 'no painel. Público GA4 novo pro remarketing: "Visitou LP do SVD sem chamar (60d)" — o '
            . 'antigo filtrava /oferta/, que não existe desde 14/09.',
    ],
    [
        'data' => '2026-10-27',
        'area' => 'medicao',
        'titulo' => 'Primeiro lead em 21 dias veio do anúncio — e entrou no banco como "home"',
        'porque' => 'Lead #50, 26/10: clique no anúncio do grupo Sistema MMN às 15h21, 9 minutos na '
            . '/sistema-mmn/, foi pra home e chamou no WhatsApp às 15h30 (o log do nginx mostra a '
            . 'sequência pelo IP). Gravou sem gclid e sem campanha porque quem guardava a atribuição na '
            . 'sessão era o js/scripts.js, e a /sistema-mmn/ não carrega esse arquivo. O Google Ads '
            . 'contou o clique de WhatsApp (pelo GA4); o painel contou orgânico.',
        'efeito' => 'A captura foi pro inc/analytics.php, que está no head de toda página. Testado no '
            . 'Chrome: entrada na /sistema-mmn/ com gclid, clique de zap na home, e o beacon leva gclid '
            . 'e UTMs. O lead #50 foi corrigido no banco em 27/10 (gclid, google/cpc, promo-10-anos, mmn), '
            . 'com o gclid tirado do log do nginx.',
    ],
    [
        'data' => '2026-10-23',
        'area' => 'ads',
        'titulo' => 'Leitura do teto de R$ 9: o topo voltou e o clique subiu, mas devagar — mantido até 31/10',
        'porque' => 'Leitura combinada em 19/10. Quatro dias fechados (19-22/10) contra os sete anteriores, '
            . 'só no Sistema MMN: topo de 18-44% para 30-56% (meta 40% batida desde o dia 21), cliques '
            . 'de 1,4 para 2,5 por dia, gasto de R$ 8,40 para R$ 15,10 por dia. O CPC subiu todo dia — '
            . 'R$ 1,42, 5,23, 8,12, 8,58 — e passou de R$ 8 nos dois últimos.',
        'efeito' => 'O critério de reversão era "CPC acima de R$ 8 SEM o clique subir". O clique subiu 75%, '
            . 'abaixo da meta de 3 por dia, e cada clique a mais custou ~R$ 6, perto do CPC médio: não é '
            . 'a exposição marginal cara de 12/09. Mantido até o fim da campanha em 31/10 — mexer a oito '
            . 'dias do fim zera a calibração por pouco ganho. CTR do MMN foi de 4,7% para 5,4% com o pin, '
            . 'dentro do ruído. Zero lead nos quatro dias: 18 dias secos.',
    ],
    [
        'data' => '2026-10-22',
        'area' => 'medicao',
        'titulo' => '16 dias sem lead: o funil está de pé, e a seca tem precedente do mesmo tamanho',
        'porque' => 'Último lead real em 05/10. Desde 06/10, 70 cliques pagos (fora o robô de 11/10) e '
            . 'R$ 301 sem lead nenhum, nem pago nem orgânico. Conferido ponta a ponta: o anúncio traz '
            . 'gente (3 a 19 chegadas com gclid por dia no log), o clique simulado no Chrome dispara '
            . 'whatsapp_click e o beacon pro /zap-lead.php nas duas LPs, sem erro de JavaScript, e o '
            . 'endpoint responde. Não é medição quebrada: a pessoa chega e não chama.',
        'efeito' => 'Na taxa histórica (11 leads em ~270 cliques, ~4%) eram esperados 2-3 leads; zero por '
            . 'azar acontece ~7% das vezes. Improvável, mas já aconteceu: de 05/09 a 21/09 foram 71 '
            . 'cliques, R$ 400 e zero lead, e de 22/09 a 05/10 vieram 7. Achado no caminho: 2 dos 7 '
            . 'links da vitrine "quem já fechou" estão quebrados — parceiroaccenti.com.br expirou em '
            . '07/10 e não resolve, e a loja da MedPlant pede senha. É a prova que a página manda o '
            . 'visitante abrir pra ver o sistema rodando. Accenti passou pra '
            . 'accenti.sistemavendadireta.com.br no mesmo dia; a senha da MedPlant é de pré-lançamento '
            . 'e fica, porque a loja abre em poucos dias.',
    ],
    [
        'data' => '2026-10-19',
        'area' => 'ads',
        'titulo' => 'Pin do "Até 40% de Desconto" de volta na posição 1, nos 9 anúncios',
        'porque' => 'Na criação (10/08) o título da oferta foi fixado na posição 1: é o argumento que '
            . 'separa o anúncio dos concorrentes na mesma página. As trocas de data pelo anuncios.py '
            . 'remontavam os títulos só com o texto e soltavam a fixação. Em 19/10 nenhum anúncio tinha '
            . 'pin, e o título da oferta era sorteado como qualquer um dos 15.',
        'efeito' => 'Refixado com o --fixar novo, que manda a lista inteira de títulos e preserva fixação '
            . 'existente. Conferido depois: 15 títulos e 4 descrições em cada anúncio, os 9 aprovados. A '
            . 'promoção vai até 31/10 sem extensão (decidido em 19/10); depois entra oferta nova. Quebra '
            . 'a regra de uma variável por vez — pin e teto mudaram no mesmo dia. A separação na leitura '
            . 'de 22-23/10 é pelo indicador: o teto mexe na parcela de topo, o pin no CTR.',
    ],
    [
        'data' => '2026-10-19',
        'area' => 'ads',
        'titulo' => 'A queda não veio do nada: o leilão do Sistema MMN encareceu e o teto de R$ 7 virou freio',
        'porque' => 'As impressões caíram de ~100/dia para 24-54 a partir de 12/10, com duas causas '
            . 'sobrepostas. No grupo Venda Direta, a pausa de 10/10 tirou 90% do volume (de 30-74 para '
            . '2-9 impressões/dia) — esperado, e sem custo de lead. No Sistema MMN, de onde vieram 8 dos '
            . '11 leads pagos, a procura não mudou: ~75 buscas elegíveis por dia nas duas semanas '
            . '(impressões divididas pela parcela). O que caiu foi a nossa fatia do topo, de 40-75% '
            . '(28/09 a 10/10) para 18-44% (11 a 18/10), com o CPC médio encostado no teto: R$ 5,97 a '
            . 'R$ 6,96 entre 13 e 16/10. A meta da estratégia é 40% de topo; abaixo dela e pagando o '
            . 'teto, quem freia é o teto. Descartados antes: índice de qualidade estável no período (5 a '
            . '8 nas palavras que vendem), extensões todas aprovadas e veiculando, AdsBot recebendo 200 '
            . 'nas duas páginas de destino.',
        'efeito' => 'Teto de R$ 7 para R$ 9, meta mantida em 40%. É diferente de 12/09, quando subi meta '
            . '(20% para 70%) E teto (R$ 6 para R$ 12) e o CPC dobrou sem trazer clique: lá não havia '
            . 'volume sobrando; aqui sobram ~40 buscas/dia no MMN, e com a meta parada o Google só paga '
            . 'mais até recuperar os 40%. Leitura em 22-23/10, com dias úteis fechados: topo do MMN de '
            . 'volta a 40% ou mais e 3+ cliques/dia. Se o CPC passar de R$ 8 sem os cliques subirem — a '
            . 'assinatura de 12/09 — volta para R$ 7.',
    ],
    [
        'data' => '2026-10-19',
        'area' => 'ads',
        'titulo' => 'Os 11 leads pagos vieram de 7 palavras — "plataforma de venda direta" segue pausada',
        'porque' => 'Diante da queda de volume, a tentação era religar o que trazia impressão. Antes, '
            . 'cruzei o gclid de cada lead do banco com o click_view do Ads, que diz qual palavra gerou '
            . 'aquele clique exato — a pergunta é "o que vendeu", não "o que tinha volume".',
        'efeito' => 'sistema de venda direta (3 leads, um fechado), sistema multinivel (2), plataforma de '
            . 'mmn (2, um fechado), sistema mmn, software mmn, script mmn e site de marketing multinivel. '
            . 'Nenhum veio de "plataforma de venda direta" nem de "plataforma venda direta" desde agosto. '
            . 'Religá-las devolveria impressão, não lead. O esforço vai para a parcela das sete que '
            . 'vendem — por isso o teto, na entrada acima.',
    ],
    [
        'data' => '2026-10-19',
        'area' => 'ads',
        'titulo' => '"Comissões Automáticas" estava reprovado como conteúdo enganoso no anúncio do Venda Direta',
        'porque' => 'O anúncio aparecia como "aprovado (limitado)" com MISLEADING_CONTENT e ninguém tinha '
            . 'notado — o status do anúncio não diz qual texto caiu. Lendo título a título, era um só: '
            . '"Comissões Automáticas". Em anúncio de MMN o Google lê como promessa de ganho fácil. O '
            . 'mesmo título está APROVADO no anúncio do Sistema MMN.',
        'efeito' => 'Trocado por "Cálculo de Comissão por Cargo" só nesse anúncio — "comissão por cargo" '
            . 'já passava numa descrição aprovada. O do Sistema MMN não foi tocado: é o que gera lead, e '
            . 'editar manda o anúncio pra revisão. O anúncio segue no ar com os outros 14 títulos '
            . 'enquanto o novo é revisado — aprovado no mesmo dia, e o anúncio saiu de "aprovado '
            . '(limitado)" para aprovado sem restrição. De quebra: o pin do "Até 40% de Desconto" tinha sumido de '
            . 'todos os anúncios, porque o anuncios.py --trocar remontava os títulos só com o texto e '
            . 'soltava a fixação a cada troca de data. Corrigido no script.',
    ],
    [
        'data' => '2026-10-19',
        'area' => 'ads',
        'titulo' => 'Negativas entrar, login e amway — gente procurando acessar outro site',
        'porque' => '"amway entrar", "www amway do brasil entrar", "clubemultinivel login", "mmn login": '
            . 'buscas de navegação, a pessoa já sabe aonde quer ir. Em 69 dias somaram 34 impressões, 2 '
            . 'cliques e R$ 9,59, nenhuma conversão. Impressão sem clique não custa, mas puxa o CTR para '
            . 'baixo, e o CTR esperado entra no índice de qualidade.',
        'efeito' => 'Em frase, total de 102 negativas na campanha. Conferido antes que nenhuma busca com '
            . 'essas três palavras trouxe lead.',
    ],
    [
        'data' => '2026-10-16',
        'area' => 'ads',
        'titulo' => 'Teto voltou de R$ 4 para R$ 7 — o corte de 15/10 tirou o MMN do topo',
        'porque' => 'Em 15/10 o Sistema MMN fez 21 impressões, 0 clique e 20% de parcela: o leilão dele '
            . 'cobrava R$ 5,73-6,96 e o teto de R$ 4 deixou o anúncio fora das posições que recebem '
            . 'clique. Revertido às 16h43 de 16/10. Esta entrada só foi escrita em 19/10: a reversão '
            . 'apareceu no log de alterações da conta sem registro aqui, e o painel continuou dizendo '
            . 'R$ 4 por três dias.',
        'efeito' => 'Depois da reversão vieram 4 cliques entre 19h e 23h de 16/10. Mas o fim de semana '
            . 'fechou em 0 clique (29 e 24 impressões) já com R$ 7, contra 3 a 10 cliques nos fins de '
            . 'semana anteriores. O teto de R$ 4 explicava o dia 15, não a queda — ver 19/10.',
    ],
    [
        'data' => '2026-10-15',
        'area' => 'site',
        'titulo' => 'A queda no orgânico é migração de endereço, não perda — e eu subestimei o efeito',
        'porque' => 'As impressões caíram de ~120/dia para 42 no dia 12/10, batendo exatamente na '
            . 'troca de canonical do dia 10. Fui ver qual versão o Google tinha indexada: entre 25/09 '
            . 'e 09/10, 66% das impressões vinham do endereço COM www. Ou seja, ele estava mesmo '
            . 'indexando o www, apesar do 301 que mandava pra non-www.',
        'efeito' => 'Em quatro dias o www caiu de 66% para 18% das impressões — a migração está '
            . 'rápida e no sentido certo. Mas é troca de endereço de dois terços do site, e durante '
            . 'ela as páginas rendem menos. Quando fiz a correção eu tratei como "só um sinal '
            . 'contraditório, o sitemap já aponta pra non-www" e não avisei que haveria queda '
            . 'temporária. Estava certo no diagnóstico e errado no tamanho. Leitura só em 24/10: '
            . 'o que acompanhar é a proporção www/non-www chegar perto de 0/100, as impressões '
            . 'voltarem pra faixa de 100-140 e a posição média voltar pra ~8-9.',
    ],
    [
        'data' => '2026-10-13',
        'area' => 'site',
        'titulo' => 'Espaço de URL infinito queimava o orçamento de rastreamento: 13.998 respostas 200 em um dia',
        'porque' => 'Em 10/10 corrigi o try_files do sistemavendadireta pra devolver 404 em caminho '
            . 'inexistente, mas deixei os blocos do coderush.com.br e do codafacil.dev com o fallback '
            . 'antigo, que serve a HOME com status 200 pra qualquer endereço. Sozinho seria soft-404. '
            . 'Combinado com os links relativos da home (2026/07/18/x/, blog/, sem barra inicial) vira '
            . 'recursão infinita: caminho inexistente devolve a home, a home tem link relativo, o link '
            . 'vira o próximo nível do mesmo caminho, e assim por diante.',
        'efeito' => 'Em um único dia foram 13.908 respostas 200 nesse padrão — 12.065 do '
            . 'SERankingBacklinksBot e 1.886 do MJ12bot seguindo as próprias pegadas. Nenhuma pessoa. '
            . 'Provavelmente é parte da explicação de 26 dos 43 posts não terem uma impressão sequer: '
            . 'o Google gastava o orçamento de rastreamento no labirinto em vez das páginas reais. '
            . 'Depois do 404 e do bloqueio desses crawlers, caiu de 13.998 para 57 por dia. Googlebot '
            . 'e Bingbot não foram bloqueados — é o tráfego deles que paga a conta.',
    ],
    [
        'data' => '2026-10-13',
        'area' => 'medicao',
        'titulo' => 'Robô fez 59 cliques e queimou R$ 53,75 em seis horas',
        'porque' => 'Entre 21h de 11/10 e 02h50 de 12/10 entraram 18 cliques de WhatsApp, um a cada '
            . '1 a 40 minutos, madrugada adentro, e pararam de vez. Nenhum virou mensagem nem e-mail. '
            . 'O GA4 daqueles dias: 70 usos do simulador para 79 pageviews, 6 scrolls, 16 segundos de '
            . 'sessão média e visitante novo em 67 das 74 sessões. Pessoa real faz o contrário.',
        'efeito' => 'O Google filtrou ZERO cliques inválidos nesse dia — no dia 05/10 ele tinha pego '
            . '7 de 24. A diferença é que este tráfego usava navegador de verdade, cookie novo a cada '
            . 'visita e user agents variados de celular mediano: foi montado pra passar. Os 18 ficaram '
            . 'gravados com status "robo" em vez de apagados — descartar a única amostra do padrão '
            . 'seria perder a base da próxima detecção. A trava automática barra a partir do terceiro '
            . 'clique de zap em 60 minutos; o limiar veio do histórico, onde o máximo legítimo em uma '
            . 'hora sempre foi 2, contra 8 no pico.',
    ],
    [
        'data' => '2026-10-13',
        'area' => 'medicao',
        'titulo' => 'IP real do visitante nunca chegava ao sistema — corrigido nas duas pontas',
        'porque' => 'Todo lead do banco gravava 172.21.0.1 desde agosto, o gateway do Docker. A cadeia '
            . 'é Cloudflare -> nginx do host -> container, e nenhuma das duas pontas resolvia o endereço '
            . 'de origem. Sem isso não dá pra bloquear abuso nem pra abrir reclamação de clique inválido '
            . 'no Google com evidência de onde os cliques vieram.',
        'efeito' => 'A primeira tentativa configurou só o container e não funcionou — ele enxerga o IP '
            . 'do host, nunca o do Cloudflare. Precisava das duas pontas, cada uma confiando numa fonte '
            . 'diferente: o host lê CF-Connecting-IP das faixas do Cloudflare, o container lê X-Real-IP '
            . 'só da rede do Docker. X-Real-IP e não X-Forwarded-For de propósito: o primeiro sobrescreve '
            . 'o que o cliente enviar, o segundo acumula e deixaria alguém se passar pelo IP de origem. '
            . 'Conferido ponta a ponta: log do host e campo ip do lead passaram a gravar o endereço real.',
    ],
    [
        'data' => '2026-10-15',
        'area' => 'ads',
        'titulo' => 'Teto de CPC de R$ 7 para R$ 4 — a previsão do corte anterior não se confirmou',
        'porque' => 'Ao pausar as palavras com "plataforma venda direta" em 10/10, eu previ gasto de '
            . 'R$ 20-25/dia e CPC caindo pra faixa de R$ 2-3, porque "sistema de venda direta" entregava '
            . 'clique a R$ 1,06. O gasto caiu mais do que eu disse (R$ 13/dia) mas o CPC quase não se '
            . 'mexeu: de R$ 3,94 pra R$ 3,31, e nos dias 13 e 14 subiu pra R$ 6,55 e R$ 6,11.',
        'efeito' => 'O erro foi de leitura: assumi que o CPC histórico da palavra barata representaria '
            . 'o novo mix. Não representa. Quem sobrou gastando é o grupo Sistema MMN a R$ 5,73-6,96 o '
            . 'clique — a palavra barata trouxe 6 cliques, as caras trouxeram 5 por R$ 33. O teto em '
            . 'R$ 4 corta as caras sem mexer em palavra nenhuma, e é reversível num comando. Se em uma '
            . 'semana o volume continuar em 2-4 cliques/dia, o problema é que cortei demanda demais e '
            . 'alguma das palavras pausadas precisa voltar.',
    ],
    [
        'data' => '2026-10-10',
        'area' => 'ads',
        'titulo' => 'Não era "plataforma": era "plataforma + venda direta". Duas palavras pausadas',
        'porque' => 'As 5 palavras com "plataforma" gastaram R$ 156,79 em 7 dias com ZERO conversão, '
            . 'contra R$ 85,47 e 3 conversões das com "sistema". A tentação era pausar as cinco. Antes '
            . 'disso, olhei QUE BUSCA cada uma capturou em 30 dias — dado que já estava pago e respondia '
            . 'sem precisar de teste.',
        'efeito' => 'A separação é limpa. "plataforma de venda direta": R$ 148,36, 35 cliques, zero '
            . 'conversão, e 70% do gasto em marca ou marketplace (vdi R$ 46,71, shopee R$ 41,81, kaiross, '
            . 'dealers club, vendadireta.com.br). O resto é "venda direta online", pesquisa sobre o '
            . 'conceito. Nenhuma busca de produto, nenhuma. "plataforma venda direta": R$ 18,19, 100% '
            . 'marca. Já "plataforma mmn", "plataforma de mmn" e "plataforma marketing multinivel" '
            . 'capturaram só busca de produto ("sistema de mmn pronto", "erp mmn", "sites para mmn") e '
            . 'uma delas converteu. Pausadas as duas de venda direta; as três de MMN seguem. Em '
            . 'português, "plataforma de venda direta" é onde a pessoa VENDE (marketplace); "sistema de '
            . 'venda direta" é o software que ela OPERA — e esta última entrega clique a R$ 1,06 e foi '
            . 'de onde vieram as 2 conversas de 05/10.',
    ],
    [
        'data' => '2026-10-10',
        'area' => 'ads',
        'titulo' => '"vdi venda direta" era o termo que mais gastava — e eu tinha decidido não negativar',
        'porque' => 'R$ 46,71 em 10 cliques nos últimos 30 dias, zero lead. É busca de marca: alguém '
            . 'procurando a VDI, uma empresa de venda direta. Em 05/10 eu vi esse termo no relatório '
            . '(26 impressões, 4 cliques, R$ 14,19), considerei negativar e decidi NÃO, anotando que era '
            . '"arguably intenção relevante". Era navegacional. A decisão errada custou mais R$ 32 em '
            . 'quatro dias e puxou o dia 09/10 para R$ 74,81, o maior da campanha.',
        'efeito' => 'Negativadas vdi, dealers club, wedrop e atommn. A lição é de método: termo que é '
            . 'nome de empresa não se avalia por "parece relevante" — se a busca nomeia um concorrente '
            . 'ou um portal, a pessoa já sabe aonde quer ir e não é a nós. No mesmo dia o Google filtrou '
            . 'ZERO cliques inválidos, então o gasto foi todo de tráfego legítimo e mal mirado.',
    ],
    [
        'data' => '2026-10-05',
        'area' => 'site',
        'titulo' => 'Canonical de 13 páginas apontava para www, que redireciona para non-www',
        'porque' => 'Cada página escrita à mão declarava "a versão oficial é www.sistemavendadireta.com.br/..." '
            . 'e o servidor responde 301 de www para non-www. O sitemap sempre listou non-www. Os dois '
            . 'sinais que mais pesam na escolha da URL canônica se contradiziam em todo o site, e a home '
            . 'estava em posição média 14,4 com 894 impressões em 28 dias.',
        'efeito' => 'Os 41 posts do blog nunca tiveram o problema — o publisher usa o baseUrl do '
            . 'sites.json, que é non-www. O erro estava só no que foi escrito à mão, e justamente nas '
            . 'páginas comerciais: home, LP da promoção, /sistema-mmn/, /cases/, /simulador/, /blog/, '
            . '/inteligencia-artificial/, /wordpress/ e as 4 LPs de segmento. Leitura em ~3 semanas, '
            . 'que é o tempo de recrawl.',
    ],
    [
        'data' => '2026-10-05',
        'area' => 'medicao',
        'titulo' => '/sistema-mmn/ não disparava generate_lead — 30 dias de "0 conversões" falso',
        'porque' => 'A página tem cópia própria do script de rastreamento (não usa inc/zap-tracking.php) '
            . 'e só mandava whatsapp_click. O envio do formulário gravava no banco e não emitia evento '
            . 'nenhum. Como ela recebe o grupo de anúncio mais caro, o Ads marcou 0 conversões por 30 '
            . 'dias enquanto Karina (22/09), Francisco (23/09) e Alex Shimoda (01/10) entravam pelo form.',
        'efeito' => 'Quem lia o painel do Ads concluía que a campanha não converte; quem lia o banco via '
            . 'três leads. A ação generate_lead do GA4 está marcada como primária na conta — o lugar que '
            . 'deveria contar esperava um evento que ninguém enviava. Segue pendente na conta: a ação '
            . 'whatsapp_click está como NÃO primária, então os 6 cliques de zap de setembro caem em '
            . '"todas as conversões" e não na coluna que o relatório diário lê.',
    ],
    [
        'data' => '2026-10-05',
        'area' => 'site',
        'titulo' => 'LP da promoção era a única página indexável com preço e sem dado estruturado',
        'porque' => 'A /sistema-mmn/ emite SoftwareApplication, Offer e FAQPage desde que nasceu. A LP da '
            . 'promoção, destino de 3 dos 4 grupos de anúncio, não emitia nada — o preço e o prazo '
            . 'estavam escritos no corpo e no título do anúncio, mas em nenhum lugar que o Google leia '
            . 'como dado. Eloss e Aliadus, os dois concorrentes que mais aparecem na busca, publicam '
            . 'FAQPage e Offer.',
        'efeito' => 'As 7 perguntas do FAQ já existiam em HTML; faltava marcar. O priceValidUntil lê de '
            . 'PROMO_DEADLINE em vez de data cravada — foi data cravada em seis lugares que deixou o '
            . '"até 31/08" sobreviver 12 dias vencido. Fora da promoção a marcação volta ao valor cheio '
            . 'em vez de calar o preço.',
    ],
    [
        'data' => '2026-10-05',
        'area' => 'ads',
        'titulo' => '14 negativas novas; "shopee" era o termo que mais gastava',
        'porque' => '"sistema de venda direta na shopee" e "sistema de venda direta shopee" somaram 69 '
            . 'impressões, 11 cliques e R$ 41,81 em 14 dias — o maior gasto de termo da campanha, e é '
            . 'gente querendo vender dentro do marketplace, não empresa querendo montar operação de '
            . 'rede. Mesma raiz do erro da campanha Afiliados, pausada em 14/09.',
        'efeito' => 'Entraram em frase: shopee, kaiross, kairos, compradiretaempresas, dealerclub, '
            . 'polishop, pre lancamento/lançamento, clube multinivel/multinível. Em exata: marketing de '
            . 'rede, rede de marketing, multi seller, mlm network. Exata nos dois primeiros de propósito '
            . '— em frase matariam a palavra "sistema de marketing de rede", que é nossa e tem clique.',
    ],
    [
        'data' => '2026-10-05',
        'area' => 'site',
        'titulo' => 'Formulário das páginas do include não enviava atribuição',
        'porque' => 'O clique de WhatsApp manda gclid e UTM desde 14/09; o formulário das páginas que '
            . 'usam inc/zap-tracking.php (home, /cases/, /simulador/, /blog/, /inteligencia-artificial/) '
            . 'mandava só o que a pessoa digitou. Foi assim que o lead #24 (27/09) entrou pela home sem '
            . 'gclid, sem campanha e sem page_url.',
        'efeito' => 'Mesma rede de segurança do beacon: lê a URL primeiro e o sessionStorage depois, e '
            . 'manda a page_url sempre, porque em WebView o storage volta vazio. Não sobrescreve campo '
            . 'que a página já declara — a home continua marcando origem "home-svd".',
    ],
    [
        'data' => '2026-09-16',
        'area' => 'medicao',
        'titulo' => 'Relatório diário da campanha por e-mail, às 7h',
        'porque' => 'A leitura diária era feita à mão, e o valor dela é justamente não depender de '
            . 'alguém lembrar. Dois erros que isso teria pego cedo: o "até 31/08" ficou 12 dias no ar '
            . 'depois de vencido, e a meta de parcela em 70% levou quatro dias para mostrar que dobrava '
            . 'o CPC sem trazer clique.',
        'efeito' => 'Só alerta quando há motivo — perda por orçamento acima de 30%, cliques sem '
            . 'conversão ou CPC acima de R$ 8. Canal separado do conteúdo: quando houver provedor de '
            . 'WhatsApp, entra só a chamada HTTP e a análise não muda. Descoberto no caminho que o '
            . 'msmtp da máquina estava com a senha revogada; passou a usar o SMTP do site.',
    ],
    [
        'data' => '2026-09-16',
        'area' => 'ads',
        'titulo' => 'Meta de parcela revertida de 70% para 40%, teto de R$ 12 para R$ 7',
        'porque' => 'A subida para 70% em 12/09 não se pagou. Em 11 dias antes: R$ 89,97 e 24 cliques '
            . '(CPC R$ 3,75). Nos 4 dias depois: R$ 168,63 e 23 cliques (CPC R$ 7,33). Praticamente o '
            . 'mesmo número de cliques por quase o dobro do dinheiro, e zero lead. O que faltou pesar é '
            . 'que o volume de busca é pequeno e FIXO — cerca de 35 impressões por dia no nicho inteiro. '
            . 'Parcela de impressão redistribui quem aparece dentro de um bolo que não cresce; ir de 30% '
            . 'para 55% de topo compra exposição marginal, e justamente a mais cara.',
        'efeito' => 'Baseline congelado nos dois períodos para medir. Leitura em 19/09. O sintoma de que '
            . 'havia passado do ponto apareceu em 14/09: a perda migrou de "ranking" para "orçamento" '
            . '(50%) sem os cliques aumentarem.',
    ],
    [
        'data' => '2026-09-14',
        'area' => 'ads',
        'titulo' => 'Pausadas as 4 campanhas por segmento; só a Promoção 10 Anos no ar',
        'porque' => 'Parceiros, Cosméticos e Suplementos tiveram ZERO impressão desde que subiram — o '
            . 'nicho não é buscado, e isso não é problema de anúncio. A Afiliados tinha volume real (137 '
            . 'impressões em 2 dias) mas era gente querendo SER afiliado da Shopee e da Amazon, não '
            . 'empresa querendo montar programa: R$ 25 gastos e zero lead.',
        'efeito' => 'A palavra "plataforma de afiliados" foi pausada antes, não filtrada: nenhuma '
            . 'negativa conserta palavra cuja raiz mira o público oposto. A campanha estava 90% limitada '
            . 'por orçamento — se a leitura tivesse sido "tem volume, sobe a verba", teria multiplicado o '
            . 'desperdício por dez.',
    ],
    [
        'data' => '2026-09-14',
        'area' => 'site',
        'titulo' => '/oferta/ virou /sistema-venda-direta/, com 301 da árvore inteira',
        'porque' => 'O endereço antigo nomeava a promoção, e a promoção acaba em 30/09 — a URL não pode '
            . 'acabar junto. O novo nomeia o produto, que é o que a pessoa busca. A página também passou a '
            . 'ser indexável: enquanto era "oferta", manter fora do índice fazia sentido.',
        'efeito' => 'Atualizados 31 links internos, sitemap, 8 anúncios e 3 sitelinks — apontar para o '
            . 'endereço velho custaria um salto extra em cada clique pago. As 4 LPs por segmento seguem '
            . 'noindex: são 91% a 97% idênticas entre si, e indexar cinco páginas quase iguais é pedir '
            . 'para o Google escolher uma e descartar as outras.',
    ],
    [
        'data' => '2026-09-14',
        'area' => 'medicao',
        'titulo' => 'Cinco páginas tinham WhatsApp e nenhuma medição',
        'porque' => 'Home, /cases/, /simulador/, /inteligencia-artificial/ e /blog/ tinham link de zap sem '
            . 'evento, sem beacon, sem nada. A home é a maior porta de entrada orgânica e a /cases/ é '
            . 'destino de sitelink dos anúncios — ou seja, tráfego pago também caía ali e sumia.',
        'efeito' => 'Não dava para concluir que o orgânico não converte, porque a conversão do orgânico '
            . 'nunca tinha sido contada. O script virou include único (inc/zap-tracking.php), já com a '
            . 'leitura da atribuição pela URL — a lição do WebView que custou o gclid da venda de R$ 3.500.',
    ],
    [
        'data' => '2026-09-12',
        'area' => 'ads',
        'titulo' => 'Meta de parcela de impressão subiu de 20% para 70% (revertido em 16/09)',
        'porque' => 'Durante semanas a leitura foi "quase não aparecemos e o concorrente aparece toda '
            . 'hora", e a hipótese era lance baixo. Era falso: sob TARGET_IMPRESSION_SHARE os lances por '
            . 'palavra viram enfeite, e a campanha estava configurada com meta de 20% no topo — entregando '
            . '31%, ou seja, ACIMA da própria meta. O Google segurava por instrução nossa, com 0% de perda '
            . 'por orçamento.',
        'efeito' => 'A parcela de topo subiu de 30% para 53%, mas o CPC dobrou (R$ 3,75 para R$ 7,33) sem '
            . 'aumentar cliques. Revertido em 16/09. O diagnóstico do freio estava certo; a conclusão sobre '
            . 'o remédio, não — ver a entrada de 16/09.',
    ],
    [
        'data' => '2026-09-12',
        'area' => 'ads',
        'titulo' => 'Prazo vencido nos 9 anúncios da conta, cinco deles no ar',
        'porque' => 'Todos anunciavam "até 31/08" — vencido havia 12 dias — enquanto o site vendia com '
            . 'prazo 30/09. Ninguém tinha olhado desde a criação. Prazo vencido não é só constrangimento: '
            . 'quem clica, compara com a página e desiste, e o clique a gente paga igual.',
        'efeito' => 'É desperdício que não aparece em nenhum relatório de termo de busca, porque o tráfego '
            . 'estava certo. Corrigido preservando o histórico dos anúncios, e a varredura virou rotina '
            . '(anuncios.py --auditar). O mesmo prazo estava cravado à mão nas 5 páginas de oferta; agora '
            . 'deriva da constante PROMO_DEADLINE.',
    ],
    [
        'data' => '2026-09-09',
        'area' => 'ads',
        'titulo' => 'Lance de R$ 9 para R$ 12 em "sistema mmn" e "sistema de venda direta"',
        'porque' => 'Duas palavras ainda estavam em R$ 9 com 65% de perda por ranking — as que '
            . 'mais tinham espaço. As outras ficaram como estavam de propósito: "sistema multinivel" '
            . 'tem lance de R$ 12 e paga R$ 2,45 de CPC real, ou seja, o lance não é o gargalo dela; '
            . 'e "software para mmn" já está com 92% de parcela, não há mais leilão para comprar.',
        'efeito' => 'O aumento anterior (31/08) levou uma semana para assentar e a parcela saiu de '
            . '28% para 67%, com o CPC caindo de R$ 4,90 para R$ 3,76. Orçamento segue sobrando: '
            . 'R$ 66,78 gastos de R$ 350 disponíveis na semana, perda por orçamento em zero.',
    ],
    [
        'data' => '2026-08-31',
        'area' => 'ads',
        'titulo' => 'Lances subiram: R$ 6 para R$ 10–12 nos grupos principais',
        'porque' => 'A operação ganhou um vendedor e precisa de mais volume. O dado mostrou que '
            . 'aumentar orçamento não resolveria: gastávamos R$ 49 de R$ 350 disponíveis por semana, '
            . 'com perda por orçamento em ZERO. A perda era 62,7% por RANKING — posição no leilão, '
            . 'que se compra com lance, não com verba. O mercado comporta ~935 impressões por semana '
            . 'e estávamos pegando 37%.',
        'efeito' => 'Grupo Sistema MMN de R$ 6 para R$ 10, Venda Direta para R$ 9, e lance próprio '
            . 'de R$ 11–12 nas cinco palavras com maior perda por ranking. Orçamento mantido em '
            . 'R$ 50/dia, que estava sobrando. Meta: parcela de impressões de 38% para 55–65%.',
    ],
    [
        'data' => '2026-08-17',
        'area' => 'medicao',
        'titulo' => 'Primeiro lead da campanha, com atribuição completa',
        'porque' => 'Marco da operação: a cadeia inteira fechou o ciclo pela primeira vez — '
            . 'clique no anúncio, landing page, uso do simulador, clique no WhatsApp, lead '
            . 'gravado com gclid, evento no GA4 e conversão importada de volta no Google Ads.',
        'efeito' => 'Lead de 14/08 19h, grupo Sistema MMN, faturamento simulado até R$ 50 mil '
            . '(faixa de R$ 500/mês), referência R94KZ. Custo por lead de R$ 36,99 — todo o '
            . 'investido até então. Revelou também uma falha de leitura: a coluna de conversões '
            . 'do Ads mostrava zero por atraso de importação, enquanto o lead já estava no banco. '
            . 'Cruzar as duas fontes daqui pra frente.',
    ],
    [
        'data' => '2026-08-17',
        'area' => 'site',
        'titulo' => 'LP /oferta/ passou a falar "marketing multinível"',
        'porque' => 'O Índice de Qualidade formou e deu nota 5/10 nas duas palavras pontuadas, '
            . 'com a experiência da página de destino marcada como ABAIXO DA MÉDIA (o anúncio, '
            . 'em contraste, ficou acima da média). Investigando: a palavra "multinível" não '
            . 'aparecia nenhuma vez na página, embora a campanha compre "sistema multinivel" e '
            . '"sistema marketing multinivel". Quem buscava o termo caía numa página que nunca '
            . 'o usava, e cujo título falava de desconto em vez do produto.',
        'efeito' => 'Title, description, H1, subtítulo e seção de recursos reescritos nomeando '
            . 'o produto. Nota baixa encarece o clique de todas as palavras, então a correção '
            . 'vale para a campanha inteira. Velocidade estava ok (0,09s, 46 KB) — não era isso.',
    ],
    [
        'data' => '2026-08-17',
        'area' => 'ads',
        'titulo' => '3 palavras do fim de semana e negativa de dropshipping',
        'porque' => 'O relatório de termos do fim de semana veio limpo pela primeira vez — '
            . 'nenhum recrutador, nenhum "mlm". Sobraram buscas qualificadas que não tínhamos '
            . '("site mmn", "site de marketing multinivel", "plataforma marketing multinivel") '
            . 'e um vazamento de outro mercado ("nuvemshop dropshipping").',
        'efeito' => '44 palavras positivas e 54 negativas.',
    ],
    [
        'data' => '2026-08-15',
        'area' => 'ads',
        'titulo' => 'Negativas por intenção: o cluster "quero entrar na rede"',
        'porque' => 'Dos 4 cliques de 14/08 (R$ 23,70), três eram público errado: '
            . '"empresas de marketing multinivel", "mlm" e "recrutador mmn". Ficou claro que '
            . 'não era azar — o vocabulário de MMN é dominado por quem quer ENTRAR numa rede, '
            . 'não por quem quer COMPRAR software. Bloquear termo a termo virou enxuga-gelo: '
            . 'a cada dia surgia variante nova a R$ 6 o clique.',
        'efeito' => '11 negativas de uma vez atacando a intenção (recrutador, recrutamento, '
            . 'ganhar dinheiro, renda extra, quero entrar, ser consultor...), totalizando 52.',
    ],
    [
        'data' => '2026-08-15',
        'area' => 'painel',
        'titulo' => 'Guideline do agente de tráfego pago',
        'porque' => 'O aprendizado estava espalhado por commits e conversas. Cada regra do '
            . 'documento nasceu de um erro que custou dinheiro ou de um diagnóstico que levou '
            . 'dias pra aparecer — a ordem certa de ler métricas, quando frase vaza e exata '
            . 'resolve, por que negativa não casa acento, quais alavancas mexer primeiro.',
        'efeito' => 'docs/guideline-agente-trafego-pago.md, atualizado a cada aprendizado novo.',
    ],
    [
        'data' => '2026-08-14',
        'area' => 'ads',
        'titulo' => '7 palavras novas e lance concentrado, escolhidos pelo Search Console',
        'porque' => 'Com o dado real de busca deu pra ver o que faltava: "sistema multinivel" '
            . 'tinha 77 impressões orgânicas e nem estava na campanha, e "software para marketing '
            . 'multinivel" tinha 84. Também ficou claro que "sistema mmn" é a maior demanda '
            . 'comercial (176 impressões) com a pior posição orgânica (25ª) — ou seja, o lugar '
            . 'onde a busca natural não nos salva e o anúncio precisa cobrir.',
        'efeito' => 'Campanha passou de 34 para 41 palavras. Lance de "sistema mmn" isolado em '
            . 'R$ 9 contra R$ 6 do resto do grupo. Mais 4 negativas informacionais '
            . '(340 impressões orgânicas com zero clique), totalizando 41.',
    ],
    [
        'data' => '2026-08-14',
        'area' => 'medicao',
        'titulo' => 'Search Console conectado — escolha de palavra deixou de ser palpite',
        'porque' => 'O GA4 não entrega termo de busca orgânica desde 2011 ("not provided"), '
            . 'então as 34 palavras da campanha tinham sido escolhidas por intuição — e 19 delas '
            . 'vieram marcadas pelo Google como "raramente veiculada". O Search Console mostra a '
            . 'busca real, o volume e em que posição estamos.',
        'efeito' => '90 dias de histórico já disponíveis: 7.320 impressões, 125 cliques, posição '
            . 'média 12,9. Revelou que "sistema mmn" tem 176 impressões com a gente na posição 25, '
            . 'e que "sistema multinivel" (77 impressões) nem estava na campanha.',
    ],
    [
        'data' => '2026-08-14',
        'area' => 'ads',
        'titulo' => '"sistema marketing multinivel" trocada de frase para exata',
        'porque' => 'Em correspondência de frase ela captava busca informativa: trouxe '
            . '"marketing multinivel" num dia e "empresas de marketing multinivel" no outro. '
            . 'Bloquear variante por variante era enxugar gelo — cada nova forma custava um '
            . 'clique de ~R$ 6 antes de dar pra negativar. Essa palavra respondeu por 75 das '
            . '120 impressões e pela maior parte do desperdício.',
        'efeito' => '',
    ],
    [
        'data' => '2026-08-14',
        'area' => 'ads',
        'titulo' => 'Negativa "empresas de marketing multinivel"',
        'porque' => 'O clique de R$ 5,97 do dia veio desse termo — gente procurando empresa '
            . 'para entrar numa rede, não software para vender. Em frase, pega também '
            . '"melhores empresas de marketing multinivel".',
        'efeito' => '',
    ],
    [
        'data' => '2026-08-13',
        'area' => 'ads',
        'titulo' => '14 negativas em correspondência exata',
        'porque' => 'Nos 3 primeiros dias, R$ 7,47 de R$ 13,29 (56%) foram numa única palavra '
            . 'captando busca genérica: "mmn no brasil", "multinivel moderno", "marketing '
            . 'multinivel funciona". Exata em vez de frase porque negativar "marketing '
            . 'multinivel" derrubaria também "sistema de marketing multinivel", que é comprador.',
        'efeito' => 'Impressões caíram de 57 para 16 no dia seguinte e o CTR subiu de 1,8% '
            . 'para 12,5% — menos gente vendo, gente mais certa.',
    ],
    [
        'data' => '2026-08-13',
        'area' => 'ads',
        'titulo' => 'Negativa "grátis" com acento',
        'porque' => 'A negativa "gratis" existia desde o início, mas a busca "mmn grátis" '
            . 'passou mesmo assim: negativa do Google não casa acento nem variação, cada '
            . 'forma precisa ser cadastrada.',
        'efeito' => '',
    ],
    [
        'data' => '2026-08-12',
        'area' => 'ads',
        'titulo' => '11 extensões: 4 sitelinks, 6 frases de destaque e telefone',
        'porque' => 'No primeiro dia a campanha pegava só 10% dos leilões elegíveis e perdia '
            . '90% por ranking (0% por orçamento — ou seja, não era falta de verba). A campanha '
            . 'tinha sido criada sem nenhuma extensão. Cada sitelink levou UTM própria pra '
            . 'saber qual puxa clique.',
        'efeito' => 'Parcela de impressões subiu de 10% para 60% em três dias; a perda por '
            . 'ranking caiu de 90% para 40%.',
    ],
    [
        'data' => '2026-08-11',
        'area' => 'ads',
        'titulo' => 'Campanha Promoção 10 Anos no ar',
        'porque' => 'Primeira campanha de Pesquisa do SVD: 5 grupos, 34 palavras, 20 negativas, '
            . 'R$ 50/dia, só Rede de Pesquisa, término em 31/08 junto com a promoção. As outras '
            . '4 campanhas (verticais) ficaram pausadas de propósito — dividir o pouco volume do '
            . 'nicho em cinco frentes impediria qualquer uma de aprender.',
        'efeito' => '',
    ],
    [
        'data' => '2026-08-11',
        'area' => 'medicao',
        'titulo' => 'Conversões do GA4 ativadas no Google Ads',
        'porque' => 'generate_lead, whatsapp_click e purchase estavam importadas mas ocultas — '
            . 'nesse estado o Google não conta conversão nenhuma, e a campanha rodaria cega. '
            . 'As ações marcadas como principais eram herdadas de outra conta (oficina mecânica), '
            . 'sujando a coluna de conversões com evento que nunca dispararia aqui.',
        'efeito' => 'generate_lead virou a conversão principal; whatsapp_click e purchase, '
            . 'secundárias. A categoria "obter rota" deixou de contar.',
    ],
    [
        'data' => '2026-08-11',
        'area' => 'ads',
        'titulo' => 'Campanha antiga "Sistema Venda Direta" removida',
        'porque' => 'Ela voltou a veicular sozinha quando o cartão foi cadastrado e gastou '
            . 'R$ 16,09 em um dia — 84% em Display, com clique acidental de celular indo pra '
            . 'home, 100% de rejeição e 2,1s de permanência.',
        'efeito' => 'Histórico de métricas preservado (remover no Google não apaga dado).',
    ],
    [
        'data' => '2026-08-10',
        'area' => 'painel',
        'titulo' => 'Painel reorganizado em abas e integrado ao Google Ads',
        'porque' => 'Filtro de período, drill-down de página e etapa do funil disputavam a mesma '
            . 'barra — ilegível. E não dava pra ver gasto e leads lado a lado sem abrir o Ads.',
        'efeito' => 'Quatro abas com filtro próprio, e a aba Investimento com as mesmas colunas '
            . 'do Google Ads (CTR, CPC, custo/conv., taxa de conversão), atualizada a cada 3h.',
    ],
    [
        'data' => '2026-08-10',
        'area' => 'medicao',
        'titulo' => 'Descoberto que a conta estava sem faturamento ativo',
        'porque' => 'Nenhuma campanha veiculava e a causa não aparecia em lugar nenhum: o último '
            . 'pagamento tinha sido em abril de 2024. Sem cartão válido o Google aceita ativar '
            . 'campanha, mas não veicula.',
        'efeito' => 'Cartão cadastrado; a veiculação voltou no mesmo dia.',
    ],
];
