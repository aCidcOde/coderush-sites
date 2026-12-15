#!/usr/bin/env python3
"""
[Modulo Ads SVD — ajustes das campanhas em que o Google escolhe: Performance Max e AI Max]
@since 2026-12-07

POR QUE EXISTE: a "SVD - Performance MAX" nasceu na reuniao de 07/12/2026 sem nenhuma
negativa, por "presenca ou interesse", com expansao de URL livre e duas telas antigas
da loja (uma reprovada pelo Google, outra com marca d'agua iStock). O AI Max da
Pesquisa tambem escolhe pagina sozinho. Liberado pelo usuario em 07/12: negativas na
PMax, PMax so por presenca, excluir paginas da expansao, trocar as imagens antigas.

Uso (sempre da pra ensaiar com --dry-run):
  python3 ajustes-ia.py --copiar-negativas [--de="SVD - Promocao Fim de Ano"] [--para="SVD - Performance MAX"]
                        [--extra="renda extra,como entrar"]       # frase
  python3 ajustes-ia.py --presenca [--para=...]
  python3 ajustes-ia.py --excluir-urls="/blog/,/20" --campanhas="SVD - Performance MAX,SVD - Promocao Fim de Ano"
  python3 ajustes-ia.py --trocar-imagens --tirar=86714284807,86726909180 --por=img1.jpg,img2.jpg
  python3 ajustes-ia.py --trocar-imagens --tirar=... --usar=<id de imagem ja subida>,...
        (paisagem 1.91:1 e quadrada 1:1; vale pro grupo da PMax e pras imagens da Pesquisa)
        LIMITE: 20 imagens ativas por grupo de recursos — a remocao vai antes na mesma chamada.
  python3 ajustes-ia.py --pmax-recursos [--tirar=<ids de recurso>] [--por=img.jpg,...] [--logo=logo.png]
                        [--videos=<id do YouTube>,...]
        (08/12, so a PMax: imagem em qualquer formato — 1,91:1, 1:1, 4:5 e 9:16 —, logo quadrado
        da campanha e video do YouTube. --tirar serve pra imagem e video do grupo.)
  python3 ajustes-ia.py --subir-videos=v1.mp4,v2.mp4 [--titulo="..."] [--ligar --tirar=<ids dos automaticos>]
                        [--uploads=<id do envio>,...]   # retoma: so espera o YouTube e liga
        (08/12: sobe o MP4 pelo YouTubeVideoUploadService da API do Ads, sem login do YouTube.
        Sem channel_id o video vai pro canal que o Google mantem pra conta de anuncios, sempre
        "nao listado" — o mesmo lugar dos videos automaticos. Espera o YouTube processar e, com
        --ligar, poe na PMax e tira os --tirar na mesma chamada.)
  python3 ajustes-ia.py --pmax-extensoes        # 09/12: sitelinks proprios da PMax (SITELINKS_PMAX, sem UTM)
                                                #        + frases de destaque da Pesquisa (menos promocao)
  python3 ajustes-ia.py --pmax-textos --tirar=<ids> [--titulos="A|B"] [--longos="..."] [--descricoes="..."]
        (09/12: troca titulo <=30, titulo longo <=90 e descricao <=90 do grupo da PMax; o grupo ja
        esta no maximo, entao o --tirar sai antes na mesma chamada. Texto e imutavel: corrigir
        acento e tirar o antigo e por o novo.)
  python3 ajustes-ia.py --pesquisa-imagens [--usar=<ids de imagem>] [--tirar=<ids>] [--logo-id=<id do logo>]
        (09/12: so a Pesquisa — imagem do anuncio SEM TEXTO, senao reprova por "texto sobreposto",
        e o logo da empresa na campanha; o --trocar-imagens mexe na PMax junto.)
  python3 ajustes-ia.py --sem-expansao-url [--campanhas="SVD - Performance MAX,SVD - Promocao Fim de Ano"]
        (14/12: desliga a expansao de URL final. A exclusao de URL de 07/12 nao segurou: post e loja
        de cliente em subdominio seguiram recebendo clique. Voltar: --sem-expansao-url --religar)
  python3 ajustes-ia.py --sem-cpa-alvo [--campanha="SVD - Promocao Fim de Ano"]
        (14/12: tira o CPA desejado do maximizar conversoes. Voltar: --sem-cpa-alvo --cpa=98.40)
  python3 ajustes-ia.py --zap-mensagem[="texto"] [--campanha="SVD - Performance MAX"]
        (15/12: mensagem pronta do WhatsApp do anuncio so dessa campanha, pra conversa dizer de onde
        veio. Padrao: ZAP_PMAX. Voltar pro recurso da conta: --zap-mensagem --voltar)
Negativa e exclusao nao reiniciam o aprendizado do lance. Registre no historico do painel.
"""
import sys
import warnings

warnings.filterwarnings("ignore")
sys.path.insert(0, "/data/coderush-sites/automation/ads")
import _conta  # noqa: E402

PESQUISA = "SVD - Promocao Fim de Ano"
PMAX = "SVD - Performance MAX"


def arg(nome, padrao=None):
    for a in sys.argv[1:]:
        if a == f"--{nome}":
            return True
        if a.startswith(f"--{nome}="):
            return a.split("=", 1)[1]
    return padrao


def lista(v):
    return [x.strip() for x in str(v or "").split(",") if x.strip()]


def erro_curto(ex):
    m = str(ex)
    i = m.find("message:")
    return m[i:i + 200] if i >= 0 else m[:200]


class Conta:
    def __init__(self):
        self.cid = _conta.resolver(sys.argv)
        self.cli = _conta.cliente()
        self.svc = self.cli.get_service("GoogleAdsService")
        self.seco = bool(arg("dry-run"))

    def q(self, gaql):
        return list(self.svc.search(customer_id=self.cid, query=gaql))

    def campanha(self, nome):
        r = self.q(f"SELECT campaign.resource_name, campaign.id, campaign.advertising_channel_type "
                   f"FROM campaign WHERE campaign.name = '{nome}' AND campaign.status != 'REMOVED'")
        if not r:
            raise SystemExit(f"campanha nao encontrada: {nome}")
        return r[0].campaign

    def criterios(self, ops):
        if not ops:
            return
        if self.seco:
            print(f"  (dry-run: {len(ops)} operacao(oes) nao enviadas)")
            return
        svc = self.cli.get_service("CampaignCriterionService")
        for i in range(0, len(ops), 500):
            svc.mutate_campaign_criteria(customer_id=self.cid, operations=ops[i:i + 500])
        print(f"  {len(ops)} criterio(s) gravado(s)")


def copiar_negativas(c):
    de, para = c.campanha(arg("de", PESQUISA)), c.campanha(arg("para", PMAX))
    origem = [(r.campaign_criterion.keyword.text, r.campaign_criterion.keyword.match_type.name) for r in c.q(
        f"SELECT campaign_criterion.keyword.text, campaign_criterion.keyword.match_type FROM campaign_criterion "
        f"WHERE campaign.id = {de.id} AND campaign_criterion.type = 'KEYWORD' AND campaign_criterion.negative = TRUE")]
    origem += [(t, "PHRASE") for t in lista(arg("extra"))]
    ja = {(r.campaign_criterion.keyword.text.lower(), r.campaign_criterion.keyword.match_type.name) for r in c.q(
        f"SELECT campaign_criterion.keyword.text, campaign_criterion.keyword.match_type FROM campaign_criterion "
        f"WHERE campaign.id = {para.id} AND campaign_criterion.type = 'KEYWORD' AND campaign_criterion.negative = TRUE")}
    novas, vistas = [], set()
    for t, mt in origem:
        k = (t.lower(), mt)
        if k in ja or k in vistas:
            continue
        vistas.add(k)
        novas.append((t, mt))
    print(f"negativas: {len(origem)} na origem/extra, {len(ja)} ja no destino, {len(novas)} novas -> {arg('para', PMAX)}")
    ops = []
    for t, mt in novas:
        op = c.cli.get_type("CampaignCriterionOperation")
        cr = op.create
        cr.campaign = para.resource_name
        cr.negative = True
        cr.keyword.text = t
        cr.keyword.match_type = getattr(c.cli.enums.KeywordMatchTypeEnum, mt)
        ops.append(op)
    c.criterios(ops)


def presenca(c):
    camp = c.campanha(arg("para", PMAX))
    print(f"geo: {arg('para', PMAX)} -> so presenca" + (" (dry-run)" if c.seco else ""))
    if c.seco:
        return
    from google.protobuf import field_mask_pb2
    op = c.cli.get_type("CampaignOperation")
    op.update.resource_name = camp.resource_name
    op.update.geo_target_type_setting.positive_geo_target_type = c.cli.enums.PositiveGeoTargetTypeEnum.PRESENCE
    c.cli.copy_from(op.update_mask, field_mask_pb2.FieldMask(paths=["geo_target_type_setting.positive_geo_target_type"]))
    c.cli.get_service("CampaignService").mutate_campaigns(customer_id=c.cid, operations=[op])
    print("  gravado")


def sem_expansao_url(c):
    """Expansao de URL final: OPTED_OUT (ou OPTED_IN com --religar).

    A lista asset_automation_settings e regravada inteira, com os outros itens como
    estavam: a mascara do campo troca a lista toda, e mandar so o item da URL apagaria
    as demais automacoes (texto gerado, imagem extraida).
    """
    from google.protobuf import field_mask_pb2
    en = c.cli.enums
    alvo = en.AssetAutomationStatusEnum.OPTED_IN if arg("religar") else en.AssetAutomationStatusEnum.OPTED_OUT
    tipo = en.AssetAutomationTypeEnum.FINAL_URL_EXPANSION_TEXT_ASSET_AUTOMATION
    for nome in lista(arg("campanhas", f"{PMAX},{PESQUISA}")):
        camp = c.campanha(nome)
        atual = [(s.asset_automation_type, s.asset_automation_status) for r in c.q(
            f"SELECT campaign.asset_automation_settings FROM campaign WHERE campaign.id = {camp.id}")
            for s in r.campaign.asset_automation_settings]
        print(f"{nome}: antes " + ", ".join(f"{t.name}={st.name}" for t, st in atual))
        novo = [(t, alvo if t == tipo else st) for t, st in atual]
        if not any(t == tipo for t, _ in novo):
            novo.append((tipo, alvo))
        if c.seco:
            print("  (dry-run) depois " + ", ".join(f"{t.name}={st.name}" for t, st in novo))
            continue
        op = c.cli.get_type("CampaignOperation")
        op.update.resource_name = camp.resource_name
        for t, st in novo:
            item = c.cli.get_type("Campaign").AssetAutomationSetting()
            item.asset_automation_type = t
            item.asset_automation_status = st
            op.update.asset_automation_settings.append(item)
        c.cli.copy_from(op.update_mask, field_mask_pb2.FieldMask(paths=["asset_automation_settings"]))
        c.cli.get_service("CampaignService").mutate_campaigns(customer_id=c.cid, operations=[op])
        depois = [(s.asset_automation_type.name, s.asset_automation_status.name) for r in c.q(
            f"SELECT campaign.asset_automation_settings FROM campaign WHERE campaign.id = {camp.id}")
            for s in r.campaign.asset_automation_settings]
        print("  gravado; depois " + ", ".join(f"{t}={st}" for t, st in depois))


def sem_cpa_alvo(c):
    """Maximizar conversoes sem CPA desejado (ou com --cpa=<reais> para voltar)."""
    from google.protobuf import field_mask_pb2
    nome = arg("campanha", PESQUISA)
    camp = c.campanha(nome)
    r = c.q(f"SELECT campaign.bidding_strategy_type, campaign.maximize_conversions.target_cpa_micros "
            f"FROM campaign WHERE campaign.id = {camp.id}")[0].campaign
    if r.bidding_strategy_type.name != "MAXIMIZE_CONVERSIONS":
        raise SystemExit(f"{nome} nao esta em maximizar conversoes ({r.bidding_strategy_type.name})")
    novo = int(round(float(arg("cpa", 0)) * 1_000_000))
    print(f"{nome}: CPA desejado R$ {r.maximize_conversions.target_cpa_micros / 1e6:.2f} -> "
          + (f"R$ {novo / 1e6:.2f}" if novo else "sem CPA desejado") + (" (dry-run)" if c.seco else ""))
    if c.seco:
        return
    op = c.cli.get_type("CampaignOperation")
    op.update.resource_name = camp.resource_name
    op.update.maximize_conversions.target_cpa_micros = novo
    c.cli.copy_from(op.update_mask, field_mask_pb2.FieldMask(paths=["maximize_conversions.target_cpa_micros"]))
    c.cli.get_service("CampaignService").mutate_campaigns(customer_id=c.cid, operations=[op])
    v = c.q(f"SELECT campaign.maximize_conversions.target_cpa_micros FROM campaign WHERE campaign.id = {camp.id}")[0]
    print(f"  gravado; agora R$ {v.campaign.maximize_conversions.target_cpa_micros / 1e6:.2f}")


ZAP_PMAX = "Olá! Vi o Sistema Venda Direta no Google e quero conhecer o sistema."
BM = "asset.business_message_asset"


def zap_mensagem(c):
    """Mensagem pronta do botao de WhatsApp do anuncio, propria de uma campanha (15/12).

    O recurso da conta (446741202814, "...quero saber mais.") estava na conta e nas duas
    campanhas, entao a conversa nao dizia de onde veio. Recurso no nivel da campanha
    substitui o da conta do mesmo tipo: a PMax ganha o seu, com o mesmo numero e o mesmo
    botao, e o da conta sai so dela. Com --voltar, a campanha volta pro recurso da conta.
    """
    E = c.cli.enums.AssetFieldTypeEnum
    nome = arg("campanha", PMAX)
    camp = c.campanha(nome)
    base = c.q(f"SELECT asset.resource_name, {BM}.starter_message, {BM}.call_to_action.call_to_action_selection, "
               f"{BM}.call_to_action.call_to_action_description, {BM}.whatsapp_info.country_code, "
               f"{BM}.whatsapp_info.phone_number FROM customer_asset WHERE customer_asset.field_type = 'BUSINESS_MESSAGE' "
               f"AND customer_asset.status = 'ENABLED'")
    if len(base) != 1:
        raise SystemExit(f"esperava 1 recurso de mensagem na conta, achei {len(base)}")
    base = base[0].asset
    texto = base.business_message_asset.starter_message if arg("voltar") else arg("zap-mensagem")
    texto = ZAP_PMAX if texto is True else texto
    ligados = [(r.campaign_asset.resource_name, r.asset.resource_name, r.asset.business_message_asset.starter_message)
               for r in c.q(f"SELECT campaign.id, campaign_asset.resource_name, asset.resource_name, {BM}.starter_message "
                            f"FROM campaign_asset WHERE campaign.id = {camp.id} AND campaign_asset.field_type = "
                            f"'BUSINESS_MESSAGE' AND campaign_asset.status != 'REMOVED'")]
    for _, _, t in ligados:
        print(f"{nome}: hoje {t!r}")
    if [t for *_, t in ligados] == [texto]:
        print("  nada a fazer")
        return
    alvo = base.resource_name if arg("voltar") else next(
        (r.asset.resource_name for r in c.q(f"SELECT asset.resource_name, {BM}.starter_message FROM asset "
                                            f"WHERE asset.type = 'BUSINESS_MESSAGE' AND {BM}.message_provider = 'WHATSAPP'")
         if r.asset.business_message_asset.starter_message == texto), None)
    print(f"  passa a {texto!r} ({'recurso ja existe' if alvo else 'recurso novo'})" + (" (dry-run)" if c.seco else ""))
    if c.seco:
        return
    if not alvo:
        op = c.cli.get_type("AssetOperation")
        b = op.create.business_message_asset
        # explicito: sem o provedor o recurso nasce UNSPECIFIED e o Google so devolve "500 Internal error"
        b.message_provider = c.cli.enums.BusinessMessageProviderEnum.WHATSAPP
        b.starter_message = texto
        b.whatsapp_info.country_code = base.business_message_asset.whatsapp_info.country_code
        b.whatsapp_info.phone_number = base.business_message_asset.whatsapp_info.phone_number
        b.call_to_action.call_to_action_selection = base.business_message_asset.call_to_action.call_to_action_selection
        b.call_to_action.call_to_action_description = base.business_message_asset.call_to_action.call_to_action_description
        alvo = c.cli.get_service("AssetService").mutate_assets(customer_id=c.cid, operations=[op]).results[0].resource_name
        print(f"  recurso criado: {alvo}")
    ops = []
    op = c.cli.get_type("CampaignAssetOperation")
    op.create.campaign = camp.resource_name
    op.create.asset = alvo
    op.create.field_type = E.BUSINESS_MESSAGE
    ops.append(op)
    for rn, asset, _ in ligados:
        if asset != alvo:
            op = c.cli.get_type("CampaignAssetOperation")
            op.remove = rn
            ops.append(op)
    c.cli.get_service("CampaignAssetService").mutate_campaign_assets(customer_id=c.cid, operations=ops)
    for r in c.q(f"SELECT campaign.id, asset.id, {BM}.starter_message FROM campaign_asset WHERE campaign.id = {camp.id} "
                 f"AND campaign_asset.field_type = 'BUSINESS_MESSAGE' AND campaign_asset.status != 'REMOVED'"):
        print(f"  gravado; agora {r.asset.id} {r.asset.business_message_asset.starter_message!r}")


def excluir_urls(c):
    trechos = lista(arg("excluir-urls"))
    for nome in lista(arg("campanhas", f"{PMAX},{PESQUISA}")):
        camp = c.campanha(nome)
        ja = set()
        for r in c.q(f"SELECT campaign_criterion.webpage.conditions FROM campaign_criterion WHERE campaign.id = {camp.id} "
                     f"AND campaign_criterion.type = 'WEBPAGE' AND campaign_criterion.negative = TRUE"):
            for cond in r.campaign_criterion.webpage.conditions:
                ja.add(cond.argument)
        ops = []
        for t in trechos:
            if t in ja:
                continue
            op = c.cli.get_type("CampaignCriterionOperation")
            cr = op.create
            cr.campaign = camp.resource_name
            cr.negative = True
            cr.webpage.criterion_name = f"fora da expansao: {t}"[:64]
            cond = c.cli.get_type("WebpageConditionInfo")
            cond.operand = c.cli.enums.WebpageConditionOperandEnum.URL
            cond.operator = c.cli.enums.WebpageConditionOperatorEnum.CONTAINS
            cond.argument = t
            cr.webpage.conditions.append(cond)
            ops.append(op)
        print(f"urls excluidas em {nome}: {len(ops)} novas ({', '.join(t for t in trechos if t not in ja)})")
        c.criterios(ops)


def trocar_imagens(c):
    import os
    from PIL import Image
    tirar = [int(x) for x in lista(arg("tirar"))]
    novas = lista(arg("por"))
    pmax, pesq = c.campanha(PMAX), c.campanha(PESQUISA)
    if arg("usar"):  # imagens ja subidas (ex.: a chamada anterior parou no limite de 20)
        ids = []
        for r in c.q(f"SELECT asset.resource_name, asset.image_asset.full_size.width_pixels, "
                     f"asset.image_asset.full_size.height_pixels FROM asset WHERE asset.id IN ({arg('usar')})"):
            w, h = r.asset.image_asset.full_size.width_pixels, r.asset.image_asset.full_size.height_pixels
            ids.append((r.asset.resource_name, "SQUARE" if abs(w / h - 1) < 0.02 else "LANDSCAPE"))
        print("usando:", ids)
        if c.seco:
            return
        return _ligar(c, ids, tirar, pmax, pesq)
    # 1) sobe as imagens novas
    criadas = []
    for p in novas:
        w, h = Image.open(p).size
        tipo = "SQUARE" if abs(w / h - 1) < 0.02 else ("LANDSCAPE" if abs(w / h - 1.91) < 0.03 else None)
        if not tipo:
            raise SystemExit(f"{p}: {w}x{h} nao e 1:1 nem 1.91:1")
        criadas.append((p, tipo))
    print("imagens novas:", ", ".join(f"{os.path.basename(p)} ({t})" for p, t in criadas) + (" (dry-run)" if c.seco else ""))
    if c.seco:
        print("tirar:", tirar)
        return
    asvc = c.cli.get_service("AssetService")
    ops = []
    for p, t in criadas:
        op = c.cli.get_type("AssetOperation")
        a = op.create
        a.name = f"SVD tela real - {os.path.basename(p)}"
        a.type_ = c.cli.enums.AssetTypeEnum.IMAGE
        a.image_asset.data = open(p, "rb").read()
        ops.append(op)
    res = asvc.mutate_assets(customer_id=c.cid, operations=ops)
    ids = [(r.resource_name, t) for r, (_, t) in zip(res.results, criadas)]
    print("  subidas:", [r for r, _ in ids])
    _ligar(c, ids, tirar, pmax, pesq)


def _ligar(c, ids, tirar, pmax, pesq):
    # 2) PMax: tira as antigas ANTES (limite de 20 imagens por grupo conta na ordem) e liga as novas
    grupo = c.q(f"SELECT asset_group.resource_name FROM asset_group WHERE campaign.id = {pmax.id}")[0].asset_group.resource_name
    gops = []
    ligadas = set()
    for r in c.q(f"SELECT asset_group_asset.resource_name, asset.resource_name, asset.id FROM asset_group_asset "
                 f"WHERE campaign.id = {pmax.id} AND asset_group_asset.status != 'REMOVED'"):
        ligadas.add(r.asset.resource_name)
        if r.asset.id in tirar:
            op = c.cli.get_type("AssetGroupAssetOperation")
            op.remove = r.asset_group_asset.resource_name
            gops.append(op)
    removidas = len(gops)
    for rn, t in ids:
        if rn in ligadas:
            continue
        op = c.cli.get_type("AssetGroupAssetOperation")
        g = op.create
        g.asset_group = grupo
        g.asset = rn
        g.field_type = c.cli.enums.AssetFieldTypeEnum.SQUARE_MARKETING_IMAGE if t == "SQUARE" else c.cli.enums.AssetFieldTypeEnum.MARKETING_IMAGE
        gops.append(op)
    if gops:
        c.cli.get_service("AssetGroupAssetService").mutate_asset_group_assets(customer_id=c.cid, operations=gops)
    print(f"  PMax: {len(gops) - removidas} ligadas, {removidas} antigas tiradas do grupo")
    # 3) Pesquisa: imagens do anuncio (campaign_asset AD_IMAGE)
    cops = []
    ligadas = set()
    for r in c.q(f"SELECT campaign.id, campaign_asset.resource_name, asset.resource_name, asset.id FROM campaign_asset "
                 f"WHERE campaign.id = {pesq.id} AND campaign_asset.field_type = 'AD_IMAGE' AND campaign_asset.status != 'REMOVED'"):
        ligadas.add(r.asset.resource_name)
        if r.asset.id in tirar:
            op = c.cli.get_type("CampaignAssetOperation")
            op.remove = r.campaign_asset.resource_name
            cops.append(op)
    removidas = len(cops)
    for rn, t in ids:
        if rn in ligadas:
            continue
        op = c.cli.get_type("CampaignAssetOperation")
        ca = op.create
        ca.campaign = pesq.resource_name
        ca.asset = rn
        ca.field_type = c.cli.enums.AssetFieldTypeEnum.AD_IMAGE
        cops.append(op)
    if cops:
        c.cli.get_service("CampaignAssetService").mutate_campaign_assets(customer_id=c.cid, operations=cops)
    print(f"  Pesquisa: {len(cops) - removidas} ligadas, {removidas} antigas tiradas")


# formato da imagem -> campo do grupo de recursos da PMax
FORMATOS_PMAX = ((1.91, "MARKETING_IMAGE"), (1.0, "SQUARE_MARKETING_IMAGE"),
                 (0.8, "PORTRAIT_MARKETING_IMAGE"), (0.5625, "TALL_PORTRAIT_MARKETING_IMAGE"))


def pmax_recursos(c):
    """Troca imagem, video e logo so na PMax (08/12/2026: as imagens geradas por IA mostravam um
    painel inventado; os videos automaticos repetiam as telas de 2023; o logo tinha 139 px)."""
    import os
    from PIL import Image
    E = c.cli.enums.AssetFieldTypeEnum
    pmax = c.campanha(PMAX)
    grupo = c.q(f"SELECT asset_group.resource_name FROM asset_group WHERE campaign.id = {pmax.id}")[0].asset_group.resource_name
    tirar = [int(x) for x in lista(arg("tirar"))]
    novas = []
    for p in lista(arg("por")):
        w, h = Image.open(p).size
        campo = next((f for r, f in FORMATOS_PMAX if abs(w / h - r) / r < 0.02), None)
        if not campo:
            raise SystemExit(f"{p}: {w}x{h} nao e 1,91:1, 1:1, 4:5 nem 9:16")
        novas.append((p, campo))
    logo = arg("logo")
    if logo:
        w, h = Image.open(logo).size
        if w != h or w < 128:
            raise SystemExit(f"{logo}: logo quadrado precisa ser 1:1 e ter 128 px ou mais ({w}x{h})")
    videos = lista(arg("videos"))
    ligados = {}
    for r in c.q(f"SELECT asset_group_asset.resource_name, asset_group_asset.field_type, asset.id, asset.resource_name "
                 f"FROM asset_group_asset WHERE campaign.id = {pmax.id} AND asset_group_asset.status != 'REMOVED'"):
        ligados[r.asset.id] = (r.asset_group_asset.resource_name, r.asset_group_asset.field_type.name, r.asset.resource_name)
    falta = [i for i in tirar if i not in ligados]
    if falta:
        raise SystemExit(f"nao estao no grupo da PMax: {falta}")
    print("tirar do grupo:", ", ".join(f"{i} ({ligados[i][1]})" for i in tirar) or "-")
    print("imagens novas:", ", ".join(f"{os.path.basename(p)} ({f})" for p, f in novas) or "-")
    print("videos novos:", ", ".join(videos) or "-", "| logo:", logo or "-")
    if c.seco:
        print("  (dry-run)")
        return
    asvc = c.cli.get_service("AssetService")

    def subir(itens):
        ops = []
        for nome, preenche in itens:
            op = c.cli.get_type("AssetOperation")
            op.create.name = nome
            preenche(op.create)
            ops.append(op)
        return [r.resource_name for r in asvc.mutate_assets(customer_id=c.cid, operations=ops).results] if ops else []

    def img(p):
        def f(a):
            a.type_ = c.cli.enums.AssetTypeEnum.IMAGE
            a.image_asset.data = open(p, "rb").read()
        return f

    def yt(v):
        def f(a):
            a.type_ = c.cli.enums.AssetTypeEnum.YOUTUBE_VIDEO
            a.youtube_video_asset.youtube_video_id = v
        return f

    rn_img = subir([(f"SVD tela real - {os.path.basename(p)}", img(p)) for p, _ in novas])
    rn_vid = subir([(f"SVD video real - {v}", yt(v)) for v in videos])
    ja = {v[2] for v in ligados.values()}
    gops = []
    for i in tirar:  # remover antes: o limite de 20 imagens conta na ordem das operacoes
        op = c.cli.get_type("AssetGroupAssetOperation")
        op.remove = ligados[i][0]
        gops.append(op)
    for rn, campo in list(zip(rn_img, [f for _, f in novas])) + [(r, "YOUTUBE_VIDEO") for r in rn_vid]:
        if rn in ja:
            print(f"  ja estava no grupo: {rn}")
            continue
        op = c.cli.get_type("AssetGroupAssetOperation")
        op.create.asset_group = grupo
        op.create.asset = rn
        op.create.field_type = getattr(E, campo)
        gops.append(op)
    if gops:
        c.cli.get_service("AssetGroupAssetService").mutate_asset_group_assets(customer_id=c.cid, operations=gops)
    print(f"  grupo da PMax: {len(gops) - len(tirar)} ligado(s), {len(tirar)} tirado(s)")
    if logo:
        rn = subir([(f"SVD logo quadrado - {os.path.basename(logo)}", img(logo))])[0]
        cops = []
        op = c.cli.get_type("CampaignAssetOperation")  # o novo entra antes: a campanha nao pode ficar sem logo
        op.create.campaign = pmax.resource_name
        op.create.asset = rn
        op.create.field_type = E.LOGO
        cops.append(op)
        for r in c.q(f"SELECT campaign.id, campaign_asset.resource_name, asset.resource_name FROM campaign_asset WHERE campaign.id = {pmax.id} "
                     f"AND campaign_asset.field_type = 'LOGO' AND campaign_asset.status != 'REMOVED'"):
            if r.asset.resource_name != rn:
                op = c.cli.get_type("CampaignAssetOperation")
                op.remove = r.campaign_asset.resource_name
                cops.append(op)
        c.cli.get_service("CampaignAssetService").mutate_campaign_assets(customer_id=c.cid, operations=cops)
        print(f"  logo: {rn} no lugar de {len(cops) - 1} antigo(s)")


# 09/12/2026: a PMax nao tinha sitelink nem frase de destaque — os 6 sitelinks e os destaques
# estavam so na Pesquisa, e o grupo marcava "Sitelinks" em branco na qualidade do anuncio.
# Os sitelinks da Pesquisa levam utm_campaign=promo-fim-de-ano, entao a PMax ganha os seus, SEM
# UTM: a marcacao automatica (gclid) ja da o nome da campanha no GA4, e a PMax segue em janeiro.
# Cada sitelink num endereco diferente (o Google reprova destino repetido).
# Frase de destaque nao tem URL: reaproveita o recurso da Pesquisa (as metricas somam), menos
# promocao com data.
SITE_SVD = "https://sistemavendadireta.com.br"
SITELINKS_PMAX = [  # (texto <=25, linha 1 <=35, linha 2 <=35, caminho)
    ("Ver demonstração", "Sistema real, abre na hora", "Loja, escritório e painel", "/sistema-mmn/?abrir=demo#demonstracao"),
    ("Simular comissões", "Custo da rede por consultor", "Simulador em 30 segundos", "/simulador/"),
    ("Planos e mensalidade", "A partir de R$ 500 por mês", "Proporcional ao faturamento", "/sistema-venda-direta/#simulador"),
    ("Cases reais", "Quem já opera com o SVD", "Brasil, Paraguai e Bolívia", "/cases/"),
    ("Integração com ERP e NF", "Bling, TOTVS, Efí e Correios", "NF-e com os campos de IBS e CBS", "/sistema-mmn/#integracoes"),
    ("Falar com especialista", "Tire dúvidas sem compromisso", "Resposta no mesmo dia", "/sistema-venda-direta/#garantir"),
    ("Suporte 24h com IA", "Agente de IA no seu servidor", "Dúvida de madrugada respondida", "/sistema-venda-direta/#ia-bfr"),
    ("Montar plano de comissão", "Binário, unilevel ou o seu", "Veja se a conta fecha mês a mês", "/sistema-venda-direta/#simulador-plano"),
]


def pmax_extensoes(c):
    """Sitelinks proprios da PMax (sem UTM) e as frases de destaque da Pesquisa. Idempotente."""
    E = c.cli.enums.AssetFieldTypeEnum
    pmax = c.campanha(PMAX)
    erros = [f"{x!r} {len(x)}/{n}" for t, l1, l2, _ in SITELINKS_PMAX for x, n in ((t, 25), (l1, 35), (l2, 35)) if len(x) > n]
    urls = [u for *_, u in SITELINKS_PMAX]
    if erros or len(set(urls)) != len(urls):
        raise SystemExit(f"sitelink fora do limite ou endereco repetido: {erros}")
    ja = {}
    for r in c.q(f"SELECT campaign.id, campaign_asset.field_type, asset.id, asset.sitelink_asset.link_text, "
                 f"asset.callout_asset.callout_text FROM campaign_asset WHERE campaign.id = {pmax.id} "
                 f"AND campaign_asset.status != 'REMOVED' AND campaign_asset.field_type IN ('SITELINK','CALLOUT')"):
        ja[r.asset.sitelink_asset.link_text or r.asset.callout_asset.callout_text] = r.asset.id
    novos = [s for s in SITELINKS_PMAX if s[0] not in ja]
    pesq = c.campanha(PESQUISA)
    destaques = []
    for r in c.q(f"SELECT campaign.id, asset.resource_name, asset.callout_asset.callout_text FROM campaign_asset "
                 f"WHERE campaign.id = {pesq.id} AND campaign_asset.field_type = 'CALLOUT' AND campaign_asset.status != 'REMOVED'"):
        t = r.asset.callout_asset.callout_text
        if t not in ja and "promo" not in t.lower():
            destaques.append((t, r.asset.resource_name))
    for t, l1, l2, u in novos:
        print(f"  sitelink novo: {t} | {l1} | {l2} -> {SITE_SVD}{u}")
    for t, _ in destaques:
        print(f"  destaque da Pesquisa: {t}")
    print(f"  ja na PMax: {len(ja)}")
    if c.seco or not (novos or destaques):
        print("  (dry-run)" if c.seco else "  nada a fazer")
        return
    ops = []
    for t, l1, l2, u in novos:
        op = c.cli.get_type("AssetOperation")
        a = op.create
        a.name = f"PMax sitelink - {t}"
        a.final_urls.append(SITE_SVD + u)
        a.sitelink_asset.link_text = t
        a.sitelink_asset.description1 = l1
        a.sitelink_asset.description2 = l2
        ops.append(op)
    rns = [r.resource_name for r in c.cli.get_service("AssetService").mutate_assets(customer_id=c.cid, operations=ops).results] if ops else []
    cops = []
    for rn, campo in [(r, E.SITELINK) for r in rns] + [(r, E.CALLOUT) for _, r in destaques]:
        op = c.cli.get_type("CampaignAssetOperation")
        op.create.campaign = pmax.resource_name
        op.create.asset = rn
        op.create.field_type = campo
        cops.append(op)
    c.cli.get_service("CampaignAssetService").mutate_campaign_assets(customer_id=c.cid, operations=cops)
    print(f"  PMax: {len(rns)} sitelink(s) e {len(destaques)} destaque(s) ligados")


def pesquisa_imagens(c):
    """So a campanha de Pesquisa: imagem do anuncio (AD_IMAGE) e logo da empresa (BUSINESS_LOGO).
    09/12/2026: as 3 telas reais de 07/12 foram reprovadas na Pesquisa por IMAGE_EXTENSIONS_TEXT_OR_GRAPHIC_OVERLAY
    (na Pesquisa a imagem nao pode ter texto; tela de sistema e texto) — na PMax as mesmas foram aprovadas.
    Na mesma hora, as 5 fotos de banco gratuitas do Google (as da PMax) tambem reprovaram: texto
    sobreposto e colagem. Imagem da Pesquisa so passa com foto real sem nenhum texto.
    O --trocar-imagens mexe nas duas campanhas: aqui o --tirar nao toca a PMax."""
    E = c.cli.enums.AssetFieldTypeEnum
    pesq = c.campanha(PESQUISA)
    usar = [int(x) for x in lista(arg("usar"))]
    tirar = [int(x) for x in lista(arg("tirar"))]
    logo = arg("logo-id")
    atual = {}
    for r in c.q(f"SELECT campaign.id, campaign_asset.resource_name, campaign_asset.field_type, asset.id, asset.name "
                 f"FROM campaign_asset WHERE campaign.id = {pesq.id} AND campaign_asset.status != 'REMOVED' "
                 f"AND campaign_asset.field_type IN ('AD_IMAGE','BUSINESS_LOGO')"):
        atual[(r.campaign_asset.field_type.name, r.asset.id)] = (r.campaign_asset.resource_name, r.asset.name)
    novas = []
    if usar:
        for r in c.q(f"SELECT asset.id, asset.resource_name, asset.name, asset.image_asset.full_size.width_pixels, "
                     f"asset.image_asset.full_size.height_pixels FROM asset WHERE asset.id IN ({','.join(map(str, usar))})"):
            w, h = r.asset.image_asset.full_size.width_pixels, r.asset.image_asset.full_size.height_pixels
            if not (abs(w / h - 1) < 0.01 or abs(w / h - 1.91) / 1.91 < 0.01):
                raise SystemExit(f"{r.asset.id} {w}x{h}: imagem da Pesquisa e 1:1 ou 1,91:1")
            if ("AD_IMAGE", r.asset.id) not in atual:
                novas.append((r.asset.resource_name, f"{r.asset.id} {r.asset.name} {w}x{h}"))
    falta = [i for i in tirar if ("AD_IMAGE", i) not in atual]
    if falta:
        raise SystemExit(f"nao sao imagens da Pesquisa: {falta}")
    for _, d in novas:
        print(f"  entra imagem: {d}")
    for i in tirar:
        print(f"  sai imagem: {i} {atual[('AD_IMAGE', i)][1]}")
    logos_velhos = [k for k in atual if k[0] == "BUSINESS_LOGO" and str(k[1]) != str(logo)] if logo else []
    if logo:
        print(f"  logo: {logo} no lugar de {[k[1] for k in logos_velhos]}")
    if c.seco:
        print("  (dry-run)")
        return
    ops = []
    for rn, _ in novas:  # entra antes de sair
        op = c.cli.get_type("CampaignAssetOperation")
        op.create.campaign = pesq.resource_name
        op.create.asset = rn
        op.create.field_type = E.AD_IMAGE
        ops.append(op)
    if logo and ("BUSINESS_LOGO", int(logo)) not in atual:
        op = c.cli.get_type("CampaignAssetOperation")
        op.create.campaign = pesq.resource_name
        op.create.asset = c.cli.get_service("AssetService").asset_path(c.cid, logo)
        op.create.field_type = E.BUSINESS_LOGO
        ops.append(op)
    for k in [("AD_IMAGE", i) for i in tirar] + logos_velhos:
        op = c.cli.get_type("CampaignAssetOperation")
        op.remove = atual[k][0]
        ops.append(op)
    if ops:
        c.cli.get_service("CampaignAssetService").mutate_campaign_assets(customer_id=c.cid, operations=ops)
    print(f"  Pesquisa: {len(novas)} imagem(ns) dentro, {len(tirar)} fora" + (f", logo trocado" if logo else ""))


LIMITE_TEXTO = {"HEADLINE": (30, 3, 15), "LONG_HEADLINE": (90, 1, 5), "DESCRIPTION": (90, 2, 5)}  # (caracteres, min, max)


def pmax_textos(c):
    """Troca titulo, titulo longo e descricao do grupo da PMax. --tirar sai antes na mesma chamada
    (o grupo ja esta no maximo: 15 titulos, 5 longos, 5 descricoes). Textos separados por |."""
    E = c.cli.enums.AssetFieldTypeEnum
    pmax = c.campanha(PMAX)
    grupo = c.q(f"SELECT asset_group.resource_name FROM asset_group WHERE campaign.id = {pmax.id}")[0].asset_group.resource_name
    atual = {}
    for r in c.q(f"SELECT asset_group_asset.resource_name, asset_group_asset.field_type, asset.id, asset.text_asset.text "
                 f"FROM asset_group_asset WHERE campaign.id = {pmax.id} AND asset_group_asset.status != 'REMOVED' "
                 f"AND asset_group_asset.field_type IN ('HEADLINE','LONG_HEADLINE','DESCRIPTION')"):
        atual[r.asset.id] = (r.asset_group_asset.resource_name, r.asset_group_asset.field_type.name, r.asset.text_asset.text)
    tirar = [int(x) for x in lista(arg("tirar"))]
    falta = [i for i in tirar if i not in atual]
    if falta:
        raise SystemExit(f"nao sao textos do grupo da PMax: {falta}")
    novos = [(campo, t.strip()) for campo, chave in (("HEADLINE", "titulos"), ("LONG_HEADLINE", "longos"), ("DESCRIPTION", "descricoes"))
             for t in str(arg(chave, "")).split("|") if t.strip()]
    textos_atuais = {(v[1], v[2]) for i, v in atual.items() if i not in tirar}
    novos = [n for n in novos if n not in textos_atuais]
    erros = []
    for campo, (n, mn, mx) in LIMITE_TEXTO.items():
        fica = [v[2] for i, v in atual.items() if v[1] == campo and i not in tirar] + [t for f, t in novos if f == campo]
        erros += [f"{campo} {len(t)}/{n}: {t}" for t in fica if len(t) > n]
        if not mn <= len(fica) <= mx:
            erros.append(f"{campo}: ficariam {len(fica)} (aceita {mn} a {mx})")
        if campo == "DESCRIPTION" and not any(len(t) <= 60 for t in fica):
            erros.append("DESCRIPTION: precisa de pelo menos uma com ate 60 caracteres")
        erros += [f"{campo} com exclamacao: {t}" for t in fica if "!" in t]
    if erros:
        raise SystemExit("\n".join(erros))
    for i in tirar:
        print(f"  sai  {atual[i][1]:13} {atual[i][2]}")
    for f, t in novos:
        print(f"  entra {f:13} {t}")
    if c.seco:
        print("  (dry-run)")
        return
    ops = []
    for f, t in novos:
        op = c.cli.get_type("AssetOperation")
        op.create.text_asset.text = t
        ops.append(op)
    rns = [r.resource_name for r in c.cli.get_service("AssetService").mutate_assets(customer_id=c.cid, operations=ops).results] if ops else []
    gops = []
    for i in tirar:
        op = c.cli.get_type("AssetGroupAssetOperation")
        op.remove = atual[i][0]
        gops.append(op)
    for rn, (f, _) in zip(rns, novos):
        op = c.cli.get_type("AssetGroupAssetOperation")
        op.create.asset_group = grupo
        op.create.asset = rn
        op.create.field_type = getattr(E, f)
        gops.append(op)
    c.cli.get_service("AssetGroupAssetService").mutate_asset_group_assets(customer_id=c.cid, operations=gops)
    print(f"  grupo da PMax: {len(tirar)} texto(s) fora, {len(rns)} dentro")


def subir_videos(c):
    """Sobe MP4 pro YouTube pela API do Ads (08/12/2026, usuario: "manda os videos via api")."""
    import os
    import time
    arqs = lista(arg("subir-videos"))
    titulo = arg("titulo", "Sistema Venda Direta - demonstracao")
    descr = ("Sistema para industrias e empresas de venda direta e marketing multinivel: painel, bonus e "
             "comissoes, loja e escritorio do consultor. sistemavendadireta.com.br")
    for a in arqs:
        if not os.path.isfile(a):
            raise SystemExit(f"arquivo nao existe: {a}")
    print("subir:", ", ".join(os.path.basename(a) for a in arqs) + (" (dry-run)" if c.seco else ""))
    if c.seco:
        return
    # ARMADILHA (google-ads 31.2.0): o upload resumivel da v25 chama
    # errors.raise_formatted_for_status(response) sem o argumento "version" e quebra em TODA
    # resposta, ate nas boas ("missing 1 required positional argument: 'version'"). Corrige so aqui.
    from google.ads.googleads import errors as gerr
    from google.ads.googleads.v25.services.services.you_tube_video_upload_service.transports import resumable_upload as ru
    ru.raise_formatted_for_status = lambda resp, version="v25": gerr.raise_formatted_for_status(resp, version)
    svc = c.cli.get_service("YouTubeVideoUploadService")
    envios = []
    # --uploads=<id>,... retoma envios ja feitos (so espera o processamento e liga), sem subir de novo
    ja = lista(arg("uploads"))
    if ja:
        if len(ja) != len(arqs):
            raise SystemExit("--uploads precisa de um id por arquivo, na mesma ordem")
        envios = [(a, f"customers/{c.cid}/youTubeVideoUploads/{u}") for a, u in zip(arqs, ja)]
    for a in arqs if not ja else []:
        up = c.cli.get_type("YouTubeVideoUpload")
        up.video_title = f"{titulo} ({os.path.basename(a).rsplit('.', 1)[0].rsplit('-', 1)[-1]})"
        up.video_description = descr
        up.video_privacy = c.cli.enums.YouTubeVideoPrivacyEnum.UNLISTED
        with open(a, "rb") as f:
            r = svc.create_you_tube_video_upload(customer_id=c.cid, you_tube_video_upload=up, stream=f)
        envios.append((a, r.resource_name))
        print(f"  enviado {os.path.basename(a)} -> {r.resource_name}")
    # o YouTube processa o video antes de ele poder virar recurso
    nomes = ",".join(f"'{rn}'" for _, rn in envios)
    ids = {}
    for _ in range(60):
        estado = {}
        # no GAQL o recurso e "you_tube_video_upload" (nao "youtube_video_upload")
        for r in c.q(f"SELECT you_tube_video_upload.resource_name, you_tube_video_upload.video_id, you_tube_video_upload.state "
                     f"FROM you_tube_video_upload WHERE you_tube_video_upload.resource_name IN ({nomes})"):
            u = r.you_tube_video_upload
            estado[u.resource_name] = (u.state.name, u.video_id)
        if any(e[0] in ("FAILED", "REJECTED", "UNAVAILABLE") for e in estado.values()):
            raise SystemExit(f"falhou: {estado}")
        if len(estado) == len(envios) and all(e[0] == "PROCESSED" for e in estado.values()):
            ids = {rn: e[1] for rn, e in estado.items()}
            break
        print("  aguardando o YouTube:", ", ".join(f"{e[0]}" for e in estado.values()))
        time.sleep(20)
    if not ids:
        raise SystemExit("o YouTube nao terminou de processar em 20 min; rode de novo so com --pmax-recursos --videos=")
    vids = [ids[rn] for _, rn in envios]
    for (a, _), v in zip(envios, vids):
        print(f"  {os.path.basename(a)}: https://youtu.be/{v}")
    if arg("ligar"):
        sys.argv.append("--videos=" + ",".join(vids))
        pmax_recursos(c)


def main():
    c = Conta()
    feito = False
    if arg("copiar-negativas"):
        copiar_negativas(c); feito = True
    if arg("presenca"):
        presenca(c); feito = True
    if arg("excluir-urls"):
        excluir_urls(c); feito = True
    if arg("trocar-imagens"):
        trocar_imagens(c); feito = True
    if arg("pmax-recursos"):
        pmax_recursos(c); feito = True
    if arg("subir-videos"):
        subir_videos(c); feito = True
    if arg("pmax-extensoes"):
        pmax_extensoes(c); feito = True
    if arg("pmax-textos"):
        pmax_textos(c); feito = True
    if arg("pesquisa-imagens"):
        pesquisa_imagens(c); feito = True
    if arg("sem-expansao-url"):
        sem_expansao_url(c); feito = True
    if arg("sem-cpa-alvo"):
        sem_cpa_alvo(c); feito = True
    if arg("zap-mensagem"):
        zap_mensagem(c); feito = True
    if not feito:
        print(__doc__)


if __name__ == "__main__":
    main()
