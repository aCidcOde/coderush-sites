#!/usr/bin/env python3
"""
[Modulo Ads SVD — leitura do que o Google decide sozinho: Performance Max e AI Max]
@since 2026-12-07

POR QUE EXISTE: na reuniao de 07/12/2026 o especialista do Google criou a "SVD -
Performance MAX" (R$ 20/dia, maximizar conversoes) e ligou o AI Max na Pesquisa
(busca alem das palavras-chave, texto gerado e expansao de URL). Nos dois casos e o
Google que escolhe o termo, o canal, a pagina e o criativo — e o relatorio diario
so olhava palavra-chave e search_term_view da Pesquisa. Sem esta leitura a verba
nova seria uma caixa-preta. O usuario: "consegue rastrear e trazer pra gente
otimizar melhor isso?".

O que ele mostra (so leitura, nada e alterado):
  1. campanhas ativas, lance, verba e status (aprendizado, limitada...)
  2. PMax por canal (Pesquisa, YouTube, Display, Discover, Gmail, Maps)
  3. grupo de recursos e cada recurso (titulo, imagem, video) com numero
  4. termos de busca da PMax — e os que batem nas negativas da Pesquisa
     (as 146 negativas NAO valem pra PMax)
  5. onde a PMax apareceu (sites, apps, videos)
  6. paginas de destino que o Google escolheu (expansao de URL)
  7. AI Max: quanto veio de palavra-chave nossa x termo que o Google ampliou
  8. leads do site com gclid -> campanha, grupo e palavra (click_view)

Uso:
  python3 pmax.py                       # ultimos 7 dias
  python3 pmax.py --dias=14
  python3 pmax.py --desde=2026-12-07 [--ate=2026-12-20]
  python3 pmax.py --leads               # so o cruzamento lead -> campanha
O relatorio-diario.py usa resumo_diario(); o ga-stats.py usa mapear_gclids()
pro painel mostrar de qual campanha veio cada lead.
"""
import re
import sqlite3
import sys
import warnings
from datetime import date, timedelta

warnings.filterwarnings("ignore")
sys.path.insert(0, "/data/coderush-sites/automation/ads")
import _conta  # noqa: E402

LEADS_DB = "/data/coderush-sites/sistemavendadireta/storage/leads.sqlite"

# paginas que a campanha QUER como destino; o resto veio da expansao de URL
DESTINOS_PREVISTOS = {"/", "/sistema-mmn/", "/sistema-venda-direta/", "/simulador/",
                      "/simulador/guiado/", "/cases/", "/demonstracao/",
                      "painel.sistemavendadireta.com.br/primeiros-passos"}  # sitelink da demonstracao

# busca de quem quer trabalhar/ganhar dinheiro com MMN, e nao comprar o sistema.
# E o risco classico de deixar o Google ampliar termo neste nicho.
SUSPEITOS = re.compile(
    r"emprego|vaga|trabalh|renda extra|ganhar dinheiro|revend|como entrar|curso|"
    r"gr[aá]tis|gratuit|download|apk|login|golpe|pir[aâ]mide|reclame|o que [eé]|"
    r"significado|faculdade|tcc|pdf|livro", re.I)

CANAL = {"SEARCH": "Pesquisa", "SEARCH_PARTNERS": "Parceiros de pesquisa", "CONTENT": "Display",
         "YOUTUBE": "YouTube", "YOUTUBE_SEARCH": "YouTube", "YOUTUBE_WATCH": "YouTube",
         "DISCOVER": "Discover", "GMAIL": "Gmail", "MAPS": "Maps", "GOOGLE_TV": "Google TV",
         "MIXED": "Misto", "CROSS_NETWORK": "Várias redes"}


def arg(nome, padrao=None):
    for a in sys.argv[1:]:
        if a == f"--{nome}":
            return True
        if a.startswith(f"--{nome}="):
            return a.split("=", 1)[1]
    return padrao


def brl(v):
    return f"R$ {v:,.2f}".replace(",", "X").replace(".", ",").replace("X", ".")


def _q(svc, cid, gaql):
    try:
        return list(svc.search(customer_id=cid, query=gaql))
    except Exception as ex:  # um bloco que falha nao derruba o relatorio inteiro
        msg = str(ex)
        i = msg.find("message:")
        print(f"  (consulta falhou: {msg[i:i + 160] if i >= 0 else msg[:160]})", file=sys.stderr)
        return []


def campanhas(svc, cid):
    """Campanhas ligadas: id -> dict com nome, tipo, lance, verba, status."""
    out = {}
    for r in _q(svc, cid, """SELECT campaign.id, campaign.name, campaign.advertising_channel_type,
            campaign.bidding_strategy_type, campaign.primary_status, campaign.primary_status_reasons,
            campaign.ai_max_setting.enable_ai_max, campaign_budget.amount_micros
            FROM campaign WHERE campaign.status = 'ENABLED'"""):
        c = r.campaign
        out[c.id] = dict(nome=c.name, tipo=c.advertising_channel_type.name, lance=c.bidding_strategy_type.name,
                         status=c.primary_status.name, razoes=[x.name for x in c.primary_status_reasons],
                         ai_max=bool(c.ai_max_setting.enable_ai_max), verba=r.campaign_budget.amount_micros / 1e6)
    return out


def _entre(ini, fim):
    return f"segments.date BETWEEN '{ini}' AND '{fim}'"


def negativas(svc, cid, canal):
    """[(texto, EXACT|PHRASE|BROAD)] das campanhas ligadas do canal (SEARCH ou PERFORMANCE_MAX)."""
    return [(r.campaign_criterion.keyword.text, r.campaign_criterion.keyword.match_type.name) for r in _q(svc, cid, f"""
        SELECT campaign_criterion.keyword.text, campaign_criterion.keyword.match_type FROM campaign_criterion
        WHERE campaign_criterion.type = 'KEYWORD' AND campaign_criterion.negative = TRUE
        AND campaign.advertising_channel_type = '{canal}' AND campaign.status = 'ENABLED'""")]


def bloqueia(termo, negs):
    """A negativa que barra o termo, pela regra do Google, ou None.
    Exata: a busca inteira. Frase: as palavras em sequencia. Ampla: todas, em qualquer ordem.
    Sem variacao (acento, plural), como no Google. 17/12/2026: antes era "texto contido",
    e a exata [marketing multinível] acusava "sistema de marketing multinível", que ela nao barra."""
    t = termo.lower().split()
    for texto, tipo in negs:
        n = texto.lower().split()
        if not n:
            continue
        if (t == n if tipo == "EXACT" else
                any(t[i:i + len(n)] == n for i in range(len(t) - len(n) + 1)) if tipo == "PHRASE" else
                set(n) <= set(t)):
            return texto
    return None


def pmax_canais(svc, cid, pmax_ids, ini, fim):
    lin = {}
    for r in _q(svc, cid, f"""SELECT segments.ad_network_type, metrics.impressions, metrics.clicks,
            metrics.cost_micros, metrics.conversions FROM campaign
            WHERE campaign.id IN ({','.join(map(str, pmax_ids))}) AND {_entre(ini, fim)}"""):
        k = CANAL.get(r.segments.ad_network_type.name, r.segments.ad_network_type.name)
        a = lin.setdefault(k, [0, 0, 0.0, 0.0])
        m = r.metrics
        a[0] += m.impressions; a[1] += m.clicks; a[2] += m.cost_micros / 1e6; a[3] += m.conversions
    return sorted(lin.items(), key=lambda kv: -kv[1][2])


def pmax_termos(svc, cid, pmax_ids, ini, fim, limite=40):
    out = []
    for pid in pmax_ids:
        for r in _q(svc, cid, f"""SELECT campaign_search_term_view.search_term, metrics.impressions,
                metrics.clicks, metrics.cost_micros, metrics.conversions FROM campaign_search_term_view
                WHERE campaign.id = {pid} AND {_entre(ini, fim)}
                ORDER BY metrics.impressions DESC LIMIT {limite}"""):
            m = r.metrics
            out.append((r.campaign_search_term_view.search_term, m.impressions, m.clicks,
                        m.cost_micros / 1e6, m.conversions))
    return out


def destinos(svc, cid, ini, fim):
    """(campanha, caminho, cliques, custo, conv) das paginas que receberam clique.
    A mesma pagina vem em varias linhas (uma por URL com parametro): soma por caminho.
    Dominio diferente do site (a demonstracao no painel.) fica no caminho."""
    soma = {}
    for r in _q(svc, cid, f"""SELECT campaign.name, expanded_landing_page_view.expanded_final_url,
            metrics.clicks, metrics.cost_micros, metrics.conversions FROM expanded_landing_page_view
            WHERE {_entre(ini, fim)} AND metrics.clicks > 0"""):
        url = r.expanded_landing_page_view.expanded_final_url.split("?")[0].split("#")[0]
        m = re.match(r"^https?://(?:www\.)?([^/]+)(/.*)?$", url)
        host, caminho = (m.group(1), m.group(2) or "/") if m else ("", url)
        if host and host != "sistemavendadireta.com.br":
            caminho = host + caminho.rstrip("/")
        a = soma.setdefault((r.campaign.name, caminho), [0, 0.0, 0.0])
        a[0] += r.metrics.clicks; a[1] += r.metrics.cost_micros / 1e6; a[2] += r.metrics.conversions
    return [(c, p, v[0], v[1], v[2]) for (c, p), v in soma.items()]


def ai_max_origem(svc, cid, ini, fim):
    """Pesquisa: termo -> origem (palavra-chave nossa, ampliacao do AI Max, etc.)."""
    por = {}
    termos = []
    for r in _q(svc, cid, f"""SELECT search_term_view.search_term, segments.search_term_match_source,
            metrics.impressions, metrics.clicks, metrics.cost_micros, metrics.conversions
            FROM search_term_view WHERE {_entre(ini, fim)}"""):
        fonte = r.segments.search_term_match_source.name
        m = r.metrics
        a = por.setdefault(fonte, [0, 0, 0.0, 0.0])
        a[0] += m.impressions; a[1] += m.clicks; a[2] += m.cost_micros / 1e6; a[3] += m.conversions
        termos.append((r.search_term_view.search_term, fonte, m.impressions, m.clicks, m.cost_micros / 1e6, m.conversions))
    return por, termos


def mapear_gclids(svc, cid, dias=90, ja=None):
    """gclid dos leads do site -> campanha/grupo/palavra/rede, via click_view.

    click_view so aceita UM dia por consulta e guarda 90 dias. O clique e quase
    sempre do mesmo dia do lead (o gclid vive no sessionStorage da visita);
    olha tambem o dia anterior por causa da virada da meia-noite.
    """
    try:
        con = sqlite3.connect(f"file:{LEADS_DB}?mode=ro", uri=True)
        linhas = con.execute("SELECT gclid, substr(created_at, 1, 10) FROM leads WHERE gclid IS NOT NULL "
                             "AND gclid != '' AND created_at >= date('now', ?)", (f"-{dias - 1} days",)).fetchall()
        con.close()
    except Exception as ex:
        print(f"  (leads.sqlite: {ex})", file=sys.stderr)
        return {}
    ja = {g: v for g, v in (ja or {}).items() if isinstance(v, dict)}
    linhas = [(g, d) for g, d in linhas if g not in ja]
    faltam = {g for g, _ in linhas}
    dias_q = sorted({d for _, d in linhas} | {(date.fromisoformat(d) - timedelta(days=1)).isoformat() for _, d in linhas},
                    reverse=True)
    limite = (date.today() - timedelta(days=dias - 1)).isoformat()
    out = dict(ja)
    for d in dias_q:
        if not faltam or d < limite:
            break
        for r in _q(svc, cid, f"""SELECT click_view.gclid, campaign.name, campaign.advertising_channel_type,
                ad_group.name, click_view.keyword_info.text, segments.ad_network_type
                FROM click_view WHERE segments.date = '{d}'"""):
            g = r.click_view.gclid
            if g in faltam:
                out[g] = dict(campanha=r.campaign.name, tipo=r.campaign.advertising_channel_type.name,
                              grupo=r.ad_group.name, palavra=r.click_view.keyword_info.text,
                              rede=CANAL.get(r.segments.ad_network_type.name, r.segments.ad_network_type.name), dia=d)
                faltam.discard(g)
    return out


GA4_PROP = "properties/379315278"
GA4_CHAVE = "/root/.config/svd-analytics/sa-key.json"


def visita_ga4(ini, fim, nomes):
    """Qualidade da visita por campanha no GA4 (08/12/2026). O Ads so ve clique; o que mostrou o
    problema da PMax no 1o dia foi o GA4: 53 visitas na home, ~24 s cada, 1 clique no botao do WhatsApp
    e nenhum cadastro.
    nome da campanha -> dict(sessoes, engajadas, seg, zap, leads)."""
    from google.oauth2 import service_account
    from google.analytics.data_v1beta import BetaAnalyticsDataClient
    from google.analytics.data_v1beta.types import RunReportRequest, DateRange, Dimension, Metric
    cred = service_account.Credentials.from_service_account_file(
        GA4_CHAVE, scopes=["https://www.googleapis.com/auth/analytics.readonly"])
    ga = BetaAnalyticsDataClient(credentials=cred)

    def rep(dims, mets):
        r = ga.run_report(RunReportRequest(property=GA4_PROP, date_ranges=[DateRange(start_date=ini, end_date=fim)],
                                           dimensions=[Dimension(name=d) for d in dims],
                                           metrics=[Metric(name=m) for m in mets], limit=500))
        return [([v.value for v in x.dimension_values], [float(v.value) for v in x.metric_values]) for x in r.rows]

    out = {n: dict(sessoes=0, engajadas=0, seg=0.0, zap=0, leads=0) for n in nomes}
    for (camp,), (ses, eng, dur) in rep(["sessionCampaignName"], ["sessions", "engagedSessions", "userEngagementDuration"]):
        if camp in out:
            out[camp].update(sessoes=int(ses), engajadas=int(eng), seg=dur / ses if ses else 0.0)
    for (camp, ev), (n,) in rep(["sessionCampaignName", "eventName"], ["eventCount"]):
        if camp in out and ev == "whatsapp_botao":
            out[camp]["zap"] = int(n)
        elif camp in out and ev == "generate_lead":
            out[camp]["leads"] = int(n)
    return out


def origem_criativo(nome, tipo):
    """Agrupa os recursos da PMax pela origem: os reais de 08/12 x o que veio da reuniao."""
    if nome.startswith(("SVD tela real", "SVD video real")):
        return "video real" if tipo == "YOUTUBE_VIDEO" else "tela real"
    if "banco de imagens" in nome:
        return "foto de banco"
    if tipo == "YOUTUBE_VIDEO":
        return "video automatico"
    if nome.startswith("Imagem gerada"):
        return "imagem de IA"
    return None  # texto e outros: fora desta conta


def pmax_criativos(svc, cid, pmax_ids, ini, fim):
    agg = {}
    for r in _q(svc, cid, f"""SELECT asset.name, asset.type, metrics.impressions, metrics.clicks, metrics.cost_micros
            FROM asset_group_asset WHERE campaign.id IN ({",".join(map(str, pmax_ids))})
            AND {_entre(ini, fim)}"""):
        o = origem_criativo(r.asset.name, r.asset.type.name)
        if o:
            a = agg.setdefault(o, [0, 0, 0.0])
            a[0] += r.metrics.impressions; a[1] += r.metrics.clicks; a[2] += r.metrics.cost_micros / 1e6
    return sorted(agg.items(), key=lambda x: -x[1][0])


def resumo_diario(svc, cid, dia):
    """Linhas + alertas pro relatorio-diario.py (um dia)."""
    d = dia.isoformat()
    camps = campanhas(svc, cid)
    pmax = [i for i, c in camps.items() if c["tipo"] == "PERFORMANCE_MAX"]
    L, al = [], []
    if pmax:
        canais = pmax_canais(svc, cid, pmax, d, d)
        if canais:
            L.append("PERFORMANCE MAX POR CANAL")
            for k, (i, c, cu, cv) in canais:
                L.append(f"  {k:22} {i:5} impr · {c:3} cliques · {brl(cu):>10} · conv {cv:.1f}")
            L.append("")
        # criativos: os reais (08/12) x o que veio da reuniao. Impressao e clique por recurso
        # se sobrepoem (um anuncio mostra varios) — comparar a taxa de clique, nao somar.
        cri = pmax_criativos(svc, cid, pmax, d, d)
        if cri:
            L.append("PERFORMANCE MAX POR CRIATIVO (CTR = cliques/impressoes)")
            for o, (i, c, cu) in cri:
                L.append(f"  {o:18} {i:5} impr · {c:3} cliques · CTR {c / i * 100 if i else 0:4.1f}%")
            L.append("")
        neg_pesq, neg_pmax = negativas(svc, cid, "SEARCH"), negativas(svc, cid, "PERFORMANCE_MAX")
        ja_neg = []
        for t, i, c, cu, cv in pmax_termos(svc, cid, pmax, d, d):
            if SUSPEITOS.search(t):
                al.append(f'PMax comprou "{t}" ({c} clique(s), {brl(cu)}) — cara de quem procura trabalho/curso, nao sistema')
            elif bloqueia(t, neg_pmax):
                ja_neg.append(t)
            elif bloqueia(t, neg_pesq):
                al.append(f'PMax apareceu em "{t}", que e NEGATIVA na Pesquisa e falta na PMax — rodar ajustes-ia.py --copiar-negativas')
        if ja_neg:
            # a negativa de hoje so vale dali pra frente: o termo do proprio dia ainda aparece.
            # Se o mesmo termo voltar no dia seguinte, a PMax nao esta respeitando a negativa.
            al.append(f"PMax apareceu em {len(ja_neg)} termo(s) que ja sao negativa nela (antes de a negativa entrar, "
                      f"ou a PMax nao respeitou; conferir se repete amanha): {', '.join(ja_neg[:8])}")
        for st in [c for c in camps.values() if c["tipo"] == "PERFORMANCE_MAX"]:
            if st["status"] in ("NOT_ELIGIBLE", "PAUSED") or "ASSET_GROUP_DISAPPROVED" in st["razoes"]:
                al.append(f"{st['nome']}: status {st['status']} ({', '.join(st['razoes'])})")
    # qualidade da visita (GA4): o que separa clique bom de clique de YouTube por engano
    nomes = [c["nome"] for c in camps.values()]
    try:
        vis = visita_ga4(d, d, nomes)
        if any(v["sessoes"] for v in vis.values()):
            L.append("QUALIDADE DA VISITA (GA4)")
            for n, v in vis.items():
                if v["sessoes"]:
                    L.append(f"  {n[:26]:26} {v['sessoes']:3} visitas · {v['engajadas'] / v['sessoes'] * 100:3.0f}% engajadas · "
                             f"{v['seg']:4.0f} s/visita · botao WhatsApp {v['zap']} · cadastros {v['leads']}")
            L.append("")
        for st in [c for c in camps.values() if c["tipo"] == "PERFORMANCE_MAX"]:
            v = vis.get(st["nome"], {})
            if v.get("sessoes", 0) >= 20 and v["seg"] < 30 and not v["leads"]:
                al.append(f"{st['nome']}: {v['sessoes']} visitas com ~{v['seg']:.0f} s cada, {v['zap']} clique(s) no botao do "
                          f"WhatsApp e nenhum cadastro — visita de baixa intencao (1o dia, 07/12: 53 visitas, ~24 s, 1 clique, 0 cadastros)")
    except Exception as ex:
        al.append(f"leitura do GA4 por campanha falhou: {str(ex)[:120]}")
    for camp, caminho, c, cu, cv in destinos(svc, cid, d, d):
        if caminho not in DESTINOS_PREVISTOS:
            al.append(f'{camp}: {c} clique(s) caíram em {caminho} ({brl(cu)}) — expansao de URL escolheu essa pagina')
    if any(c["ai_max"] for c in camps.values()):
        por, termos = ai_max_origem(svc, cid, d, d)
        amp = {k: v for k, v in por.items() if k.startswith("AI_MAX")}
        if amp:
            i = sum(v[0] for v in amp.values()); c = sum(v[1] for v in amp.values())
            cu = sum(v[2] for v in amp.values()); cv = sum(v[3] for v in amp.values())
            tot = sum(v[2] for v in por.values()) or 1
            L.append(f"AI MAX NA PESQUISA: {i} impr · {c} cliques · {brl(cu)} ({cu / tot * 100:.0f}% do custo) · conv {cv:.1f}")
            for t, f, i2, c2, cu2, cv2 in sorted([x for x in termos if x[1].startswith("AI_MAX") and x[3]], key=lambda x: -x[4])[:5]:
                L.append(f"  {brl(cu2):>10}  {c2}c  {t}")
            L.append("")
            for t, f, i2, c2, cu2, cv2 in termos:
                if f.startswith("AI_MAX") and c2 and SUSPEITOS.search(t):
                    al.append(f'AI Max comprou "{t}" ({c2} clique(s), {brl(cu2)}) — candidata a negativa')
    return L, al


def main():
    cid = _conta.resolver(sys.argv)
    svc = _conta.cliente().get_service("GoogleAdsService")
    fim = date.fromisoformat(arg("ate")) if arg("ate") else date.today()
    ini = date.fromisoformat(arg("desde")) if arg("desde") else fim - timedelta(days=int(arg("dias", 7)) - 1)
    a, b = ini.isoformat(), fim.isoformat()

    if arg("leads"):
        mapa = mapear_gclids(svc, cid)
        print(f"leads com gclid ligados a um clique (90 dias): {len(mapa)}")
        for g, v in sorted(mapa.items(), key=lambda kv: kv[1]["dia"]):
            print(f"  {v['dia']}  {v['campanha']} · {v['rede']} · grupo '{v['grupo']}' · palavra '{v['palavra']}'")
        return

    camps = campanhas(svc, cid)
    print(f"=== {ini.strftime('%d/%m')} a {fim.strftime('%d/%m/%Y')}\n")
    print("CAMPANHAS LIGADAS")
    for i, c in camps.items():
        print(f"  {c['nome']} | {c['tipo']} | {c['lance']} | {brl(c['verba'])}/dia | {c['status']}"
              + (f" ({', '.join(c['razoes'])})" if c["razoes"] else "") + (" | AI Max" if c["ai_max"] else ""))
    pmax = [i for i, c in camps.items() if c["tipo"] == "PERFORMANCE_MAX"]

    if pmax:
        print("\nPERFORMANCE MAX POR CANAL")
        canais = pmax_canais(svc, cid, pmax, a, b)
        for k, (i, c, cu, cv) in canais:
            print(f"  {k:22} {i:6} impr · {c:4} cliques · {brl(cu):>11} · conv {cv:.1f}")
        if not canais:
            print("  sem entrega no periodo")

        print("\nGRUPOS DE RECURSOS")
        for r in _q(svc, cid, f"""SELECT asset_group.name, asset_group.primary_status, asset_group.ad_strength,
                metrics.impressions, metrics.clicks, metrics.cost_micros, metrics.conversions
                FROM asset_group WHERE {_entre(a, b)}"""):
            m = r.metrics
            print(f"  {r.asset_group.name} | {r.asset_group.primary_status.name} | forca {r.asset_group.ad_strength.name}"
                  f" | {m.impressions} impr · {m.clicks} cliques · {brl(m.cost_micros / 1e6)} · conv {m.conversions:.1f}")

        print("\nRECURSOS (com impressao no periodo; status de reprovacao sempre)")
        for r in _q(svc, cid, f"""SELECT asset_group_asset.field_type, asset_group_asset.primary_status,
                asset_group_asset.primary_status_reasons, asset.name, asset.text_asset.text,
                asset.youtube_video_asset.youtube_video_id, metrics.impressions, metrics.clicks,
                metrics.cost_micros, metrics.conversions FROM asset_group_asset WHERE {_entre(a, b)}
                ORDER BY metrics.impressions DESC"""):
            g, s, m = r.asset_group_asset, r.asset, r.metrics
            nome = s.text_asset.text or (f"youtu.be/{s.youtube_video_asset.youtube_video_id}"
                                         if s.youtube_video_asset.youtube_video_id else s.name)
            ruim = g.primary_status.name in ("NOT_ELIGIBLE", "LIMITED") or any("DISAPPROVED" in x.name for x in g.primary_status_reasons)
            if m.impressions or ruim:
                print(f"  {g.field_type.name[:16]:16} {m.impressions:6} impr {m.clicks:4}c {brl(m.cost_micros / 1e6):>10} conv {m.conversions:.1f}"
                      f"  {nome[:70]}" + (f"  <<< {g.primary_status.name} {[x.name for x in g.primary_status_reasons]}" if ruim else ""))

        print("\nTERMOS DE BUSCA DA PMAX (por impressao)")
        neg_pesq, neg_pmax = negativas(svc, cid, "SEARCH"), negativas(svc, cid, "PERFORMANCE_MAX")
        for t, i, c, cu, cv in pmax_termos(svc, cid, pmax, a, b):
            marca = " <<< parece busca de trabalho/curso" if SUSPEITOS.search(t) else \
                (" <<< ja negativa na PMax" if bloqueia(t, neg_pmax) else
                 " <<< negativa na Pesquisa, falta na PMax" if bloqueia(t, neg_pesq) else "")
            print(f"  {i:5} impr {c:3}c {brl(cu):>10} conv {cv:.1f}  {t}{marca}")

        print("\nONDE A PMAX APARECEU (sites, apps, videos — so impressao)")
        tipos = {}
        for r in _q(svc, cid, f"""SELECT performance_max_placement_view.display_name, performance_max_placement_view.placement_type,
                performance_max_placement_view.target_url, metrics.impressions FROM performance_max_placement_view
                WHERE {_entre(a, b)} ORDER BY metrics.impressions DESC LIMIT 25"""):
            v = r.performance_max_placement_view
            tipos[v.placement_type.name] = tipos.get(v.placement_type.name, 0) + r.metrics.impressions
            print(f"  {r.metrics.impressions:6} impr  {v.placement_type.name[:18]:18} {v.display_name[:50]}  {v.target_url[:60]}")
        if tipos:
            print("  por tipo (top 25):", ", ".join(f"{k} {v}" for k, v in tipos.items()))

    print("\nPAGINAS DE DESTINO (todas as campanhas)")
    for camp, caminho, c, cu, cv in sorted(destinos(svc, cid, a, b), key=lambda x: -x[2]):
        fora = "" if caminho in DESTINOS_PREVISTOS else "  <<< expansao de URL"
        print(f"  {camp[:26]:26} {c:4}c {brl(cu):>10} conv {cv:.1f}  {caminho}{fora}")

    if any(c["ai_max"] for c in camps.values()):
        por, termos = ai_max_origem(svc, cid, a, b)
        print("\nPESQUISA: DE ONDE VEIO O TERMO (palavra-chave nossa x AI Max)")
        for k, (i, c, cu, cv) in sorted(por.items(), key=lambda kv: -kv[1][2]):
            print(f"  {k:28} {i:6} impr · {c:4} cliques · {brl(cu):>11} · conv {cv:.1f}")
        amp = sorted([x for x in termos if x[1].startswith("AI_MAX") and (x[3] or x[2] >= 3)], key=lambda x: (-x[4], -x[2]))
        if amp:
            print("  termos ampliados pelo AI Max (com clique ou 3+ impressoes):")
            for t, f, i, c, cu, cv in amp[:30]:
                print(f"    {i:4} impr {c:3}c {brl(cu):>10} conv {cv:.1f}  {t}" + ("  <<< candidata a negativa" if SUSPEITOS.search(t) else ""))

    mapa = mapear_gclids(svc, cid, dias=max(7, (fim - ini).days + 2))
    print(f"\nLEADS DO SITE POR CAMPANHA (gclid -> clique; {len(mapa)} ligados)")
    for g, v in sorted(mapa.items(), key=lambda kv: kv[1]["dia"]):
        print(f"  {v['dia']}  {v['campanha']} · {v['rede']} · grupo '{v['grupo']}' · palavra '{v['palavra']}'")


if __name__ == "__main__":
    main()
