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
    if not feito:
        print(__doc__)


if __name__ == "__main__":
    main()
