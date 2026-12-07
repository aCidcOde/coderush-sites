#!/usr/bin/env python3
"""
[Modulo Ads SVD — teto de CPC do "maximizar cliques" e programacao de horario]
@since 2026-12-07

POR QUE EXISTE: o lance.py mexe no lance por grupo (CPC manual). Na estrategia
"maximizar cliques" (TARGET_SPEND) o que limita o leilao e o TETO da campanha
(target_spend.cpc_bid_ceiling_micros), e o lance do grupo e ignorado. A leitura de
07/12/2026 mostrou perda por RANKING de 39-55% com 0% de perda por verba: o teto de
R$ 8 e a alavanca (docs/guideline-agente-trafego-pago.md, "Leitura de 07/12/2026").
A programacao de horario (ad_schedule) nao tinha script: madrugada (00-06h) era 12%
do gasto sem nenhuma conversao.

Uso:
  python3 teto-horario.py --ver
  python3 teto-horario.py --teto=10 --dry-run
  python3 teto-horario.py --teto=10
  python3 teto-horario.py --horario=6-24 --dry-run      # todos os dias, 06h ate meia-noite
  python3 teto-horario.py --horario=6-24
  python3 teto-horario.py --sem-horario                 # volta a rodar 24h
  --campanha="SVD - Promocao Fim de Ano" (padrao) | --conta=svd
Horario no fuso da conta. Mudou? Registre no historico do painel (por que + efeito).
"""
import sys
from google.protobuf import field_mask_pb2
import _conta

CAMPANHA_PADRAO = "SVD - Promocao Fim de Ano"
DIAS = ["MONDAY", "TUESDAY", "WEDNESDAY", "THURSDAY", "FRIDAY", "SATURDAY", "SUNDAY"]


def arg(nome, padrao=None):
    for a in sys.argv[1:]:
        if a == f"--{nome}":
            return True
        if a.startswith(f"--{nome}="):
            return a.split("=", 1)[1]
    return padrao


def main():
    cid = _conta.resolver(sys.argv)
    cli = _conta.cliente()
    svc = cli.get_service("GoogleAdsService")
    nome = arg("campanha", CAMPANHA_PADRAO)
    seco = bool(arg("dry-run"))
    rows = list(svc.search(customer_id=cid, query=(
        "SELECT campaign.resource_name, campaign.name, campaign.bidding_strategy_type, "
        "campaign.target_spend.cpc_bid_ceiling_micros, customer.time_zone "
        f"FROM campaign WHERE campaign.name = '{nome}'")))
    if not rows:
        raise SystemExit(f"campanha nao encontrada: {nome}")
    camp = rows[0].campaign
    fuso = rows[0].customer.time_zone
    agenda = list(svc.search(customer_id=cid, query=(
        "SELECT campaign_criterion.resource_name, campaign_criterion.ad_schedule.day_of_week, "
        "campaign_criterion.ad_schedule.start_hour, campaign_criterion.ad_schedule.end_hour "
        f"FROM campaign_criterion WHERE campaign.name = '{nome}' AND campaign_criterion.type = 'AD_SCHEDULE'")))

    print(f"campanha  {camp.name}")
    print(f"estrategia {camp.bidding_strategy_type.name} | teto R$ {camp.target_spend.cpc_bid_ceiling_micros / 1e6:.2f} | fuso {fuso}")
    print("horario   " + (", ".join(f"{a.campaign_criterion.ad_schedule.day_of_week.name[:3]} "
                                    f"{a.campaign_criterion.ad_schedule.start_hour}-{a.campaign_criterion.ad_schedule.end_hour}h"
                                    for a in agenda) or "sem programacao (24h)"))
    if arg("ver"):
        return

    teto = arg("teto")
    if teto:
        if camp.bidding_strategy_type.name != "TARGET_SPEND":
            raise SystemExit("o teto so vale para maximizar cliques (TARGET_SPEND); use lance.py no CPC manual")
        valor = float(str(teto).replace(",", "."))
        if not 1 <= valor <= 30:
            raise SystemExit("teto fora da faixa sensata (R$ 1 a R$ 30)")
        print(f"\nteto: R$ {camp.target_spend.cpc_bid_ceiling_micros / 1e6:.2f} -> R$ {valor:.2f}" + (" (dry-run)" if seco else ""))
        if not seco:
            op = cli.get_type("CampaignOperation")
            op.update.resource_name = camp.resource_name
            op.update.target_spend.cpc_bid_ceiling_micros = int(round(valor * 1_000_000))
            cli.copy_from(op.update_mask, field_mask_pb2.FieldMask(paths=["target_spend.cpc_bid_ceiling_micros"]))
            cli.get_service("CampaignService").mutate_campaigns(customer_id=cid, operations=[op])
            print("  teto atualizado")

    horario = arg("horario")
    sem = arg("sem-horario")
    if horario or sem:
        ops = []
        for a in agenda:  # troca a agenda inteira: nada de sobra de programacao antiga
            o = cli.get_type("CampaignCriterionOperation")
            o.remove = a.campaign_criterion.resource_name
            ops.append(o)
        if horario:
            ini, fim = (int(x) for x in str(horario).split("-"))
            if not (0 <= ini < fim <= 24):
                raise SystemExit("horario invalido: use INICIO-FIM, ex.: 6-24")
            for dia in DIAS:
                o = cli.get_type("CampaignCriterionOperation")
                c = o.create
                c.campaign = camp.resource_name
                c.ad_schedule.day_of_week = getattr(cli.enums.DayOfWeekEnum, dia)
                c.ad_schedule.start_hour = ini
                c.ad_schedule.end_hour = fim
                c.ad_schedule.start_minute = cli.enums.MinuteOfHourEnum.ZERO
                c.ad_schedule.end_minute = cli.enums.MinuteOfHourEnum.ZERO
                ops.append(o)
            print(f"\nhorario: todos os dias {ini:02d}h-{fim:02d}h ({fuso})" + (" (dry-run)" if seco else ""))
        else:
            print("\nhorario: remove a programacao (volta a 24h)" + (" (dry-run)" if seco else ""))
        if not seco and ops:
            cli.get_service("CampaignCriterionService").mutate_campaign_criteria(customer_id=cid, operations=ops)
            print("  programacao atualizada")
    if seco:
        print("\n(dry-run — nada foi alterado)")


if __name__ == "__main__":
    main()
