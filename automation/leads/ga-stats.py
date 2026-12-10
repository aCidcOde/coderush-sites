#!/usr/bin/env python3
"""
[Modulo Leads SVD — snapshot de estatisticas do GA4]
@Author: Andre Gomes ( @acidcode )
@since 2026-08-03
Roda no HOST (cron, a cada 3h): consulta a Data API do GA4 com a service account
e grava um JSON que o painel-leads renderiza. Sem credencial no container web.
Desde 2026-08-10 tambem puxa investimento e cliques da API do Google Ads.
Saida: sistemavendadireta/storage/ga-stats.json
"""
import json, os, datetime

os.environ["GOOGLE_APPLICATION_CREDENTIALS"] = "/root/.config/svd-analytics/sa-key.json"
from google.analytics.data_v1beta import (BetaAnalyticsDataClient, RunReportRequest,
    DateRange, Dimension, Metric, OrderBy)

OUT = "/data/coderush-sites/sistemavendadireta/storage/ga-stats.json"
PROPS = [("properties/379315278", "sistemavendadireta.com.br")]
# demo_click (27/10/2026): a Promocao de Fim de Ano anuncia a demonstracao sem
# cadastro — e o clique que ela promete, entao precisa aparecer no painel.
# whatsapp_gate_aberto (23/11/2026): abriu o cadastro obrigatorio antes do WhatsApp;
# comparado com generate_lead, mostra quantos desistem de deixar o contato.
# demo_gate_aberto (27/11/2026): idem, no cadastro antes de abrir a demonstracao.
# whatsapp_botao (07/12/2026): clique em qualquer botao de WhatsApp, antes do cadastro,
# com o parametro botao (flutuante, cabecalho, formulario, pagina).
FOCUS_EVENTS = ["generate_lead", "whatsapp_botao", "whatsapp_gate_aberto", "demo_gate_aberto", "whatsapp_click", "demo_click",
                "simulator_use", "form_start", "purchase"]

c = BetaAnalyticsDataClient()

def report(prop, dims, mets, limit=10, days="28daysAgo", order_metric=None):
    req = RunReportRequest(property=prop,
        date_ranges=[DateRange(start_date=days, end_date="today")],
        dimensions=[Dimension(name=d) for d in dims],
        metrics=[Metric(name=m) for m in mets], limit=limit)
    if order_metric:
        req.order_bys = [OrderBy(metric=OrderBy.MetricOrderBy(metric_name=order_metric), desc=True)]
    return c.run_report(req)

def rows(resp):
    return [{"d": [v.value for v in r.dimension_values],
             "m": [v.value for v in r.metric_values]} for r in resp.rows]

# ------------------------------------------------------------ interesse (03/12/2026)
# Usuario: "fizemos grandes avancos no site, no demo, no simulador.. precisamos medir o
# que vai nos trazer acesso, interesse". Conta PESSOAS (activeUsers), nao cliques: quem
# ampliou 10 telas conta 1. Tres grupos — interagiu, abriu um cadastro, virou lead — por
# semana (7 dias completos x os 7 anteriores; hoje ainda esta pela metade), por canal
# (IA separada do "Referral" do GA) e por pagina de entrada. As quebras usam as
# dimensoes personalizadas criadas em 03/12 (modo, metodo, destino, tela, case): so tem
# dado dali pra frente.
EV_INTERESSE = ["telas_sistema", "cases_lateral", "cta_interno", "simulador_escolha", "simw_inicio",
                "simw_resultado", "simulador_plano_uso", "simulador_salvar", "simulador_carregar",
                "simw_comparar", "simw_compartilhar", "simulador_link", "simulador_ia", "simw_link_ia",
                "simulador_link_ia", "simulador_plano_pdf", "simulador_zap",
                # 10/12/2026: planos prontos e o link pro simulador completo no fim do guiado
                "simw_pronto", "simw_avancado"]
EV_CADASTRO = ["simulador_gate_aberto", "demo_gate_aberto", "whatsapp_gate_aberto", "ia_gate_aberto"]
EV_PASSOU = ["simulador_aberto", "demo_click", "whatsapp_click", "site_ia"]
EV_LEAD = ["generate_lead"]
EVENTOS_INTERESSE = EV_INTERESSE + EV_CADASTRO + EV_PASSOU + EV_LEAD
FONTES_IA = ("chatgpt", "openai", "claude", "anthropic", "perplexity", "gemini", "copilot", "deepseek", "grok", "meta.ai")
QUEBRAS = [("simulador_escolha", "modo"), ("simulador_ia", "destino"), ("generate_lead", "metodo"),
           ("telas_sistema", "tela"), ("cases_lateral", "case"), ("cta_interno", "destino"), ("site_ia", "destino"),
           ("whatsapp_botao", "botao")]
PERIODOS = {"d7": ("7daysAgo", "yesterday"), "ant7": ("14daysAgo", "8daysAgo"), "d28": ("28daysAgo", "yesterday")}


# interno=1 (aparelho da equipe) e interno=robo (navegador automatizado) ficam fora —
# o site manda o parametro desde 03/12/2026 (inc/analytics.php). A dimensao foi criada
# no mesmo dia; enquanto a API nao a reconhece, roda sem a exclusao (EXCLUI_INTERNO).
FORA_INTERNO = {"not_expression": {"filter": {"field_name": "customEvent:interno",
                                              "in_list_filter": {"values": ["1", "robo"]}}}}
EXCLUI_INTERNO = True


def _filtro_eventos(nomes):
    ev = {"filter": {"field_name": "eventName", "in_list_filter": {"values": list(nomes)}}} if nomes else None
    if not EXCLUI_INTERNO:
        return ev
    return {"and_group": {"expressions": [FORA_INTERNO, ev]}} if ev else FORA_INTERNO


def _run(prop, periodo, dims=(), mets=("activeUsers",), eventos=None, limit=200):
    ini, fim = PERIODOS[periodo]
    req = RunReportRequest(property=prop, date_ranges=[DateRange(start_date=ini, end_date=fim)],
                           dimensions=[Dimension(name=d) for d in dims], metrics=[Metric(name=m) for m in mets],
                           limit=limit)
    filtro = _filtro_eventos(eventos)
    if filtro:
        req.dimension_filter = filtro
    return rows(c.run_report(req))


def _canal(grupo, fonte):
    f = (fonte or "").lower()
    if grupo == "AI Assistant" or any(k in f for k in FONTES_IA):
        return "AI Assistant"
    return grupo


def interesse(prop):
    global EXCLUI_INTERNO
    try:
        _run(prop, "d7", limit=1)
    except Exception:
        EXCLUI_INTERNO = False
    res = {"periodos": {k: list(v) for k, v in PERIODOS.items()}, "exclui_interno": EXCLUI_INTERNO}
    # pessoas por evento (e quantas vezes, no 28d)
    for per in PERIODOS:
        res[per] = {r["d"][0]: int(r["m"][0]) for r in _run(prop, per, ["eventName"], eventos=EVENTOS_INTERESSE)}
    res["vezes_d28"] = {r["d"][0]: int(r["m"][0]) for r in _run(prop, "d28", ["eventName"], ["eventCount"], eventos=EVENTOS_INTERESSE)}
    # totais distintos por grupo (quem fez qualquer um dos eventos do grupo)
    res["grupos"] = {}
    for per in PERIODOS:
        tot = _run(prop, per, mets=("activeUsers", "sessions", "engagedSessions"))
        g = {"visitantes": int(tot[0]["m"][0]) if tot else 0, "sessoes": int(tot[0]["m"][1]) if tot else 0,
             "engajadas": int(tot[0]["m"][2]) if tot else 0}
        for nome, evs in (("interagiram", EV_INTERESSE), ("cadastro", EV_CADASTRO), ("lead", EV_LEAD)):
            r = _run(prop, per, eventos=evs)
            g[nome] = int(r[0]["m"][0]) if r else 0
        res["grupos"][per] = g

    # por canal e por pagina de entrada (28d): visitas, e quantas pessoas de cada um interagiram,
    # abriram cadastro e viraram lead
    def tabela(dims, chave):
        linhas = {}
        for r in _run(prop, "d28", dims, ("sessions", "activeUsers", "engagedSessions")):
            k = chave(r["d"])
            if k in ("(not set)", ""):
                continue
            l = linhas.setdefault(k, {"sessoes": 0, "visitantes": 0, "engajadas": 0, "interagiram": 0, "cadastro": 0, "lead": 0})
            l["sessoes"] += int(r["m"][0]); l["visitantes"] += int(r["m"][1]); l["engajadas"] += int(r["m"][2])
        for nome, evs in (("interagiram", EV_INTERESSE), ("cadastro", EV_CADASTRO), ("lead", EV_LEAD)):
            for r in _run(prop, "d28", dims, eventos=evs):
                k = chave(r["d"])
                if k in linhas:
                    linhas[k][nome] += int(r["m"][0])
        # ordena por visita engajada: robo enche "sessoes" e nao engaja
        return sorted(({"nome": k, **v} for k, v in linhas.items()), key=lambda x: (x["engajadas"], x["sessoes"]), reverse=True)

    res["canais"] = tabela(["sessionDefaultChannelGroup", "sessionSource"], lambda d: _canal(d[0], d[1]))
    res["entradas"] = tabela(["landingPage"], lambda d: d[0])[:12]
    res["fontes_ia"] = [{"fonte": r["d"][0], "sessoes": int(r["m"][0])}
                        for r in _run(prop, "d28", ["sessionSource"], ("sessions",))
                        if any(k in r["d"][0].lower() for k in FONTES_IA)]
    res["quebras"] = {}
    for ev, dim in QUEBRAS + [(",".join(EV_CADASTRO), "page")]:
        try:
            r = _run(prop, "d28", ["customEvent:" + dim], ("eventCount",), eventos=ev.split(","), limit=15)
            res["quebras"][ev + ":" + dim] = sorted(({"valor": x["d"][0], "eventos": int(x["m"][0])} for x in r
                                                      if x["d"][0] not in ("", "(not set)")), key=lambda x: -x["eventos"])
        except Exception:  # dimensao recem-criada demora a aparecer na API
            res["quebras"][ev + ":" + dim] = []
    return res


out = {"gerado_em": datetime.datetime.now(datetime.timezone(datetime.timedelta(hours=-3))).isoformat(timespec="seconds"),
       "sites": []}

for prop, host in PROPS:
    site = {"host": host}
    for label, days in (("d7", "7daysAgo"), ("d28", "28daysAgo")):
        r = report(prop, [], ["activeUsers", "sessions", "screenPageViews"], days=days)
        m = r.rows[0].metric_values if r.rows else None
        site[label] = {"usuarios": int(m[0].value) if m else 0,
                       "sessoes": int(m[1].value) if m else 0,
                       "pageviews": int(m[2].value) if m else 0}
    # serie diaria geral (90d, o painel filtra 7/28/90 em cima disso)
    diario = report(prop, ["date"], ["activeUsers", "sessions"], limit=100, days="90daysAgo")
    dias = sorted(rows(diario), key=lambda r: r["d"][0])
    site["diario"] = [{"data": r["d"][0], "usuarios": int(r["m"][0]), "sessoes": int(r["m"][1])} for r in dias]

    # serie diaria POR PAGINA (top 15 paginas, 90d) — alimenta o drill-down do painel
    pg_diario = report(prop, ["pagePath", "date"], ["screenPageViews", "activeUsers"],
                       limit=2000, days="90daysAgo", order_metric="screenPageViews")
    por_pagina = {}
    for r in rows(pg_diario):
        caminho, data = r["d"][0], r["d"][1]
        por_pagina.setdefault(caminho, []).append(
            {"data": data, "views": int(r["m"][0]), "usuarios": int(r["m"][1])})
    top = sorted(por_pagina.items(), key=lambda kv: sum(d["views"] for d in kv[1]), reverse=True)[:15]
    site["paginas_diario"] = {k: sorted(v, key=lambda d: d["data"]) for k, v in top}
    ev = report(prop, ["eventName"], ["eventCount"], limit=30)
    site["eventos"] = {r2["d"][0]: int(r2["m"][0]) for r2 in rows(ev) if r2["d"][0] in FOCUS_EVENTS}
    src = report(prop, ["sessionSourceMedium"], ["sessions"], limit=8, order_metric="sessions")
    site["fontes"] = [{"fonte": r2["d"][0], "sessoes": int(r2["m"][0])} for r2 in rows(src)]
    pg = report(prop, ["pagePath"], ["screenPageViews"], limit=10, order_metric="screenPageViews")
    site["paginas"] = [{"pagina": r2["d"][0], "views": int(r2["m"][0])} for r2 in rows(pg)]
    if prop.endswith("379315278"):
        camp = report(prop, ["sessionCampaignName"], ["sessions", "keyEvents"], limit=10, order_metric="sessions")
        site["campanhas"] = [{"campanha": r2["d"][0], "sessoes": int(r2["m"][0]),
                              "conversoes": float(r2["m"][1])} for r2 in rows(camp)]
        # acessos vindos das campanhas, por periodo — cruza com o custo do Ads no painel
        site["campanhas_periodo"] = {}
        for label, days in (("hoje", "today"), ("d7", "7daysAgo"), ("d28", "28daysAgo")):
            cp = report(prop, ["sessionCampaignName", "sessionSourceMedium"],
                        ["sessions", "keyEvents", "bounceRate", "averageSessionDuration"],
                        limit=25, days=days, order_metric="sessions")
            site["campanhas_periodo"][label] = [
                {"campanha": r2["d"][0], "origem": r2["d"][1], "sessoes": int(r2["m"][0]),
                 "conversoes": float(r2["m"][1]), "rejeicao": round(float(r2["m"][2]) * 100, 1),
                 "duracao": round(float(r2["m"][3]), 1)}
                for r2 in rows(cp) if r2["d"][0] not in ("(direct)", "(not set)", "(organic)")]
        # onde o clique pago cai — sem isso nao da pra ver verba indo pra home errada
        lp = report(prop, ["landingPagePlusQueryString", "sessionCampaignName"],
                    ["sessions", "bounceRate"], limit=15, days="28daysAgo", order_metric="sessions")
        site["landing_pagas"] = [{"pagina": r2["d"][0], "campanha": r2["d"][1],
                                  "sessoes": int(r2["m"][0]), "rejeicao": round(float(r2["m"][1]) * 100, 1)}
                                 for r2 in rows(lp) if r2["d"][1] not in ("(direct)", "(not set)", "(organic)")]
        sim = report(prop, ["customEvent:sim_faturamento"], ["eventCount"], limit=10, order_metric="eventCount")
        site["faixas_simuladas"] = [{"faixa": r2["d"][0], "eventos": int(r2["m"][0])}
                                    for r2 in rows(sim) if r2["d"][0] not in ("", "(not set)")]
        site["interesse"] = interesse(prop)
    out["sites"].append(site)

# ------------------------------------------------------- Google organico (04/12/2026)
# Usuario: "SEO rank sera que ta bom das nossas paginas?". Leitura de 04/12: os termos de
# MMN cairam junto com o core update do Google (10 a 24/11); a aba Interesse mostra a
# recuperacao semana a semana. Search Console atrasa ~3 dias: as janelas terminam la.
TERMOS_SEO = ["sistema venda direta", "sistema de venda direta", "sistema mmn", "software mmn", "plataforma mmn",
              "sistema de marketing multinivel", "sistema para marketing multinivel", "software de marketing multinivel"]


def _organico():
    from google.oauth2 import service_account
    from googleapiclient.discovery import build
    cred = service_account.Credentials.from_service_account_file(
        os.environ["GOOGLE_APPLICATION_CREDENTIALS"], scopes=["https://www.googleapis.com/auth/webmasters.readonly"])
    sc = build("searchconsole", "v1", credentials=cred, cache_discovery=False)
    site = "sc-domain:sistemavendadireta.com.br"
    so_site = {"dimension": "page", "operator": "includingRegex", "expression": r"^https://sistemavendadireta\.com\.br/"}
    fim = datetime.date.today() - datetime.timedelta(days=3)
    ini = fim - datetime.timedelta(days=27)
    fim0, ini0 = ini - datetime.timedelta(days=1), ini - datetime.timedelta(days=28)

    def q(dims, a, b, filtros=(), limit=1000):
        body = {"startDate": a.isoformat(), "endDate": b.isoformat(), "dimensions": list(dims), "rowLimit": limit,
                "dimensionFilterGroups": [{"filters": [so_site] + list(filtros)}]}
        return sc.searchanalytics().query(siteUrl=site, body=body).execute().get("rows", [])

    def total(a, b):
        r = q([], a, b)
        t = r[0] if r else {}
        return {"cliques": int(t.get("clicks", 0)), "impressoes": int(t.get("impressions", 0)),
                "ctr": round(t.get("ctr", 0) * 100, 2), "posicao": round(t.get("position", 0), 1)}

    res = {"ate": fim.isoformat(), "d28": total(ini, fim), "ant28": total(ini0, fim0), "termos": [], "paginas": []}
    # semanas completas (segunda a domingo) ate o fim da janela
    ult_dom = fim - datetime.timedelta(days=(fim.weekday() + 1) % 7)
    semanas = [(ult_dom - datetime.timedelta(days=6 + 7 * i), ult_dom - datetime.timedelta(days=7 * i)) for i in range(7, -1, -1)]
    res["semanas"] = [a.strftime("%d/%m") for a, _ in semanas]
    for t in TERMOS_SEO:
        filtro = [{"dimension": "query", "operator": "equals", "expression": t}]
        por_sem = []
        for a, b in semanas:
            r = q([], a, b, filtro)
            # posicao 0 vem em linha vazia do Google: e "sem dado", nao primeiro lugar
            por_sem.append({"pos": round(r[0]["position"], 1), "impr": int(r[0]["impressions"])}
                           if r and r[0].get("impressions", 0) > 0 and r[0].get("position", 0) >= 1 else None)
        r28 = q(["page"], ini, fim, filtro, limit=5)
        top = max(r28, key=lambda x: x["impressions"]) if r28 else None
        tot = q([], ini, fim, filtro)
        res["termos"].append({"termo": t, "semanas": por_sem,
                              "pos28": round(tot[0]["position"], 1) if tot else None, "impr28": int(tot[0]["impressions"]) if tot else 0,
                              "cliques28": int(tot[0]["clicks"]) if tot else 0,
                              "pagina": top["keys"][0].replace("https://sistemavendadireta.com.br", "") if top else ""})
    ant = {r["keys"][0]: r for r in q(["page"], ini0, fim0)}
    for r in sorted(q(["page"], ini, fim), key=lambda x: -x["impressions"])[:10]:
        a = ant.get(r["keys"][0])
        res["paginas"].append({"pagina": r["keys"][0].replace("https://sistemavendadireta.com.br", ""), "cliques": int(r["clicks"]),
                               "impressoes": int(r["impressions"]), "posicao": round(r["position"], 1),
                               "antes": round(a["position"], 1) if a else None})
    return res


try:
    out["organico"] = _organico()
except Exception as e:  # Search Console fora do ar nao derruba o resto do painel
    out["organico"] = {"erro": str(e)[:200]}

# ---------------------------------------------------------------- Google Ads
# Investimento vem da API do Ads (numero oficial cobrado), nao do GA: o GA so
# enxerga sessao, e clique pago nem sempre vira sessao (bounce antes do tag).
ADS_CID = "3578927161"


def _env(path="/data/coderush-sites/.env"):
    env = {}
    if not os.path.isfile(path):
        return env
    for line in open(path, encoding="utf-8"):
        line = line.strip()
        if line and not line.startswith("#") and "=" in line:
            k, v = line.split("=", 1)
            env[k.strip()] = v.strip().strip("\"'")
    return env


def _ads_snapshot():
    env = _env()
    need = ["GOOGLE_ADS_DEVELOPER_TOKEN", "GOOGLE_ADS_CLIENT_ID",
            "GOOGLE_ADS_CLIENT_SECRET", "GOOGLE_ADS_REFRESH_TOKEN"]
    if not all(env.get(k) for k in need):
        return {"erro": "credenciais do Google Ads ausentes no .env"}
    from google.ads.googleads.client import GoogleAdsClient
    cli = GoogleAdsClient.load_from_dict({
        "developer_token": env["GOOGLE_ADS_DEVELOPER_TOKEN"],
        "client_id": env["GOOGLE_ADS_CLIENT_ID"],
        "client_secret": env["GOOGLE_ADS_CLIENT_SECRET"],
        "refresh_token": env["GOOGLE_ADS_REFRESH_TOKEN"],
        "use_proto_plus": True})
    svc = cli.get_service("GoogleAdsService")

    hoje = datetime.datetime.now(datetime.timezone(datetime.timedelta(hours=-3))).date()
    faixas = {"hoje": (hoje, hoje),
              "d7": (hoje - datetime.timedelta(days=7), hoje),
              "d28": (hoje - datetime.timedelta(days=28), hoje)}

    # metricas cruas -> as derivadas (CTR, CPC, custo/conv, taxa) sao recalculadas
    # a partir dos totais; media de medias mentiria ao somar campanhas.
    MET = ("metrics.clicks, metrics.impressions, metrics.cost_micros, metrics.conversions, "
           "metrics.conversions_value, metrics.search_impression_share, "
           "metrics.search_budget_lost_impression_share, metrics.search_rank_lost_impression_share")

    def derivar(cli_, imp, custo, conv, valor, share=None, perd_orc=None, perd_rank=None):
        return {
            "cliques": cli_, "impressoes": imp, "custo": round(custo, 2),
            "conversoes": round(conv, 2), "valor_conversoes": round(valor, 2),
            "ctr": round(cli_ / imp * 100, 2) if imp else 0.0,
            "cpc_medio": round(custo / cli_, 2) if cli_ else 0.0,
            "custo_por_conversao": round(custo / conv, 2) if conv else 0.0,
            "taxa_conversao": round(conv / cli_ * 100, 2) if cli_ else 0.0,
            "roas": round(valor / custo, 2) if custo else 0.0,
            "parcela_impressoes": round(share * 100, 1) if share else None,
            "perdida_orcamento": round(perd_orc * 100, 1) if perd_orc else None,
            "perdida_ranking": round(perd_rank * 100, 1) if perd_rank else None,
        }

    ads = {"conta": ADS_CID, "periodos": {}, "campanhas": {}, "diario": []}

    for label, (ini, fim) in faixas.items():
        entre = f"BETWEEN '{ini.isoformat()}' AND '{fim.isoformat()}'"
        tot = dict(c=0, i=0, cu=0.0, cv=0.0, vl=0.0)
        camps = []
        for r in svc.search(customer_id=ADS_CID, query=f"""
                SELECT campaign.id, campaign.name, campaign.status, campaign_budget.amount_micros,
                       {MET} FROM campaign WHERE segments.date {entre}"""):
            m, cp = r.metrics, r.campaign
            custo = m.cost_micros / 1e6
            tot["c"] += m.clicks; tot["i"] += m.impressions; tot["cu"] += custo
            tot["cv"] += m.conversions; tot["vl"] += m.conversions_value
            if m.impressions == 0 and m.clicks == 0 and custo == 0:
                continue  # campanha sem atividade no periodo nao polui a tabela
            camps.append(dict(
                id=str(cp.id), nome=cp.name, status=cp.status.name,
                orcamento=round(r.campaign_budget.amount_micros / 1e6, 2),
                **derivar(m.clicks, m.impressions, custo, m.conversions, m.conversions_value,
                          m.search_impression_share, m.search_budget_lost_impression_share,
                          m.search_rank_lost_impression_share)))
        ads["periodos"][label] = derivar(tot["c"], tot["i"], tot["cu"], tot["cv"], tot["vl"])
        ads["campanhas"][label] = sorted(camps, key=lambda x: x["custo"], reverse=True)

    # serie diaria de custo (90d) para o grafico do painel
    ini90 = (hoje - datetime.timedelta(days=90)).isoformat()
    por_dia = {}
    for r in svc.search(customer_id=ADS_CID, query=f"""
            SELECT segments.date, metrics.cost_micros, metrics.clicks, metrics.impressions,
                   metrics.conversions FROM campaign
            WHERE segments.date BETWEEN '{ini90}' AND '{hoje.isoformat()}'"""):
        d = r.segments.date.replace("-", "")
        acc = por_dia.setdefault(d, dict(custo=0.0, cliques=0, impressoes=0, conversoes=0.0))
        acc["custo"] += r.metrics.cost_micros / 1e6
        acc["cliques"] += r.metrics.clicks
        acc["impressoes"] += r.metrics.impressions
        acc["conversoes"] += r.metrics.conversions
    ads["diario"] = [dict(data=k, custo=round(v["custo"], 2), cliques=v["cliques"],
                          impressoes=v["impressoes"], conversoes=round(v["conversoes"], 2))
                     for k, v in sorted(por_dia.items())]

    # acoes de conversao ativas — o painel avisa se generate_lead nao estiver contando
    ads["conversoes_config"] = []
    for r in svc.search(customer_id=ADS_CID, query="""
            SELECT conversion_action.name, conversion_action.status, conversion_action.category,
                   conversion_action.primary_for_goal FROM conversion_action
            WHERE conversion_action.status != 'REMOVED'"""):
        a = r.conversion_action
        ads["conversoes_config"].append({"nome": a.name, "status": a.status.name,
                                         "categoria": a.category.name, "principal": a.primary_for_goal})

    # lead -> campanha (07/12/2026): com a Performance Max e o AI Max, "Google Ads" no
    # card nao diz mais nada. click_view liga o gclid do lead ao clique: campanha, grupo,
    # palavra e rede (automation/ads/pmax.py). Reaproveita o que ja foi ligado antes.
    try:
        import sys as _sys
        _sys.path.insert(0, "/data/coderush-sites/automation/ads")
        from pmax import mapear_gclids
        anteriores = {}
        if os.path.isfile(OUT):
            try:
                anteriores = ((json.load(open(OUT, encoding="utf-8")) or {}).get("ads") or {}).get("cliques") or {}
            except Exception:
                anteriores = {}
        ads["cliques"] = mapear_gclids(svc, ADS_CID, ja=anteriores)
    except Exception as e:
        ads["cliques_erro"] = str(e)[:160]
    return ads


# Falha de auth e transitoria (refresh token expira quando o app OAuth esta em
# modo Teste: 7 dias). Sobrescrever o bloco bom com {"erro": ...} apagava semanas
# de historico de investimento no painel — preserva o ultimo snapshot valido e so
# anexa o aviso.
try:
    out["ads"] = _ads_snapshot()
except Exception as e:
    anterior = {}
    if os.path.isfile(OUT):
        try:
            anterior = (json.load(open(OUT, encoding="utf-8")) or {}).get("ads") or {}
        except Exception:
            anterior = {}
    anterior.pop("erro", None)
    if anterior.get("periodos"):
        anterior["aviso"] = "dados de " + str(anterior.get("atualizado_em", "snapshot anterior")) \
                            + " — nao foi possivel atualizar: " + str(e)[:160]
        out["ads"] = anterior
    else:
        out["ads"] = {"erro": str(e)[:200]}
if out["ads"].get("periodos"):
    out["ads"].setdefault("atualizado_em", out["gerado_em"])

tmp = OUT + ".tmp"
with open(tmp, "w", encoding="utf-8") as f:
    json.dump(out, f, ensure_ascii=False, indent=1)
os.replace(tmp, OUT)
os.chmod(OUT, 0o644)
print("gravado", OUT)
