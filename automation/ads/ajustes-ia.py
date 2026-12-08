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
    if not feito:
        print(__doc__)


if __name__ == "__main__":
    main()
