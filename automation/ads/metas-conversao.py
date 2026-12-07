#!/usr/bin/env python3
"""
[Modulo Ads SVD — o que conta como conversao pro lance]
@since 2026-12-07

POR QUE EXISTE: na reuniao de 07/12/2026 as duas campanhas passaram a maximizar
conversoes, e a conta tinha 4 acoes principais pra um mesmo lead: o generate_lead do
GA4 (todas as portas), "Whatsapp - Sistema Venda Direta" e "Formulario Contato - SVD"
(GTM, por cima do mesmo lead) e "Contato" (morta). Lead de WhatsApp ou formulario
contava 2, e o acionador do GTM contava o cadastro da demonstracao como WhatsApp.
Decisao do usuario em 07/12: 1 lead = 1 conversao — generate_lead principal, o resto
secundario (segue medido, nao mexe no lance); metas do YouTube fora do lance.

Uso:
  python3 metas-conversao.py --ver
  python3 metas-conversao.py --secundaria=704456151,703843805 --principal=7707695278 [--dry-run]
  python3 metas-conversao.py --uma-por-clique=7707695278
  python3 metas-conversao.py --fora-do-lance=ENGAGEMENT/YOUTUBE_HOSTED,YOUTUBE_FOLLOW_ON_VIEWS/YOUTUBE_HOSTED
Mudar meta reinicia o aprendizado do lance: fazer de uma vez e registrar no historico.
"""
import sys
import warnings

warnings.filterwarnings("ignore")
sys.path.insert(0, "/data/coderush-sites/automation/ads")
import _conta  # noqa: E402
from google.protobuf import field_mask_pb2  # noqa: E402


def arg(nome, padrao=None):
    for a in sys.argv[1:]:
        if a == f"--{nome}":
            return True
        if a.startswith(f"--{nome}="):
            return a.split("=", 1)[1]
    return padrao


def lista(v):
    return [x.strip() for x in str(v or "").split(",") if x.strip()]


def ver(svc, cid):
    print("ACOES DE CONVERSAO (ativas)")
    for r in svc.search(customer_id=cid, query="""SELECT conversion_action.id, conversion_action.name, conversion_action.category,
            conversion_action.primary_for_goal, conversion_action.counting_type, conversion_action.type
            FROM conversion_action WHERE conversion_action.status = 'ENABLED'"""):
        a = r.conversion_action
        print(f"  {a.id:>11} {'PRINCIPAL ' if a.primary_for_goal else 'secundaria'} {a.category.name:18} {a.counting_type.name:15} {a.name}")
    print("METAS DA CONTA NO LANCE")
    for r in svc.search(customer_id=cid, query="SELECT customer_conversion_goal.category, customer_conversion_goal.origin, customer_conversion_goal.biddable FROM customer_conversion_goal"):
        g = r.customer_conversion_goal
        if g.biddable:
            print(f"  {g.category.name}/{g.origin.name}")


def main():
    cid = _conta.resolver(sys.argv)
    cli = _conta.cliente()
    svc = cli.get_service("GoogleAdsService")
    seco = bool(arg("dry-run"))
    ops = []
    for ids, prim in ((lista(arg("secundaria")), False), (lista(arg("principal")), True)):
        for i in ids:
            op = cli.get_type("ConversionActionOperation")
            op.update.resource_name = f"customers/{cid}/conversionActions/{i}"
            op.update.primary_for_goal = prim
            cli.copy_from(op.update_mask, field_mask_pb2.FieldMask(paths=["primary_for_goal"]))
            ops.append(op)
            print(f"acao {i} -> {'principal' if prim else 'secundaria'}" + (" (dry-run)" if seco else ""))
    for i in lista(arg("uma-por-clique")):
        op = cli.get_type("ConversionActionOperation")
        op.update.resource_name = f"customers/{cid}/conversionActions/{i}"
        op.update.counting_type = cli.enums.ConversionActionCountingTypeEnum.ONE_PER_CLICK
        cli.copy_from(op.update_mask, field_mask_pb2.FieldMask(paths=["counting_type"]))
        ops.append(op)
        print(f"acao {i} -> uma por clique" + (" (dry-run)" if seco else ""))
    if ops and not seco:
        casvc = cli.get_service("ConversionActionService")
        for op in ops:  # uma por vez: se o Google recusar uma (ex.: acao importada do GA4), as outras passam
            try:
                casvc.mutate_conversion_actions(customer_id=cid, operations=[op])
                print(f"  ok {op.update.resource_name.rsplit('/', 1)[1]}")
            except Exception as ex:
                m = str(ex); i = m.find("message:")
                print(f"  RECUSADO {op.update.resource_name.rsplit('/', 1)[1]}: {m[i:i + 160] if i >= 0 else m[:160]}")
    gops = []
    for par in lista(arg("fora-do-lance")):
        cat, orig = par.split("/")
        op = cli.get_type("CustomerConversionGoalOperation")
        op.update.resource_name = f"customers/{cid}/customerConversionGoals/{cat}~{orig}"
        op.update.biddable = False
        cli.copy_from(op.update_mask, field_mask_pb2.FieldMask(paths=["biddable"]))
        gops.append(op)
        print(f"meta {cat}/{orig} -> fora do lance" + (" (dry-run)" if seco else ""))
    if gops and not seco:
        cli.get_service("CustomerConversionGoalService").mutate_customer_conversion_goals(customer_id=cid, operations=gops)
        print("  metas gravadas")
    if arg("ver") or ops or gops:
        print()
        ver(svc, cid)


if __name__ == "__main__":
    main()
