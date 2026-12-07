#!/usr/bin/env python3
"""
[Modulo Ads SVD — leitura do Google Tag Manager (GTM-5GVDDWJR)]
@since 2026-12-07

POR QUE EXISTE: desde 07/12/2026 o GA4 e o Google Ads do site vem SO pelo GTM, e o
usuario passou a administracao pra ca ("a consultora nao vai ajudar, vc q vai
administrar"). A conta de servico svd-analytics@svd-analytics-2026.iam.gserviceaccount.com
tem permissao total no conteiner; a Tag Manager API esta ativada no projeto
svd-analytics-2026.

So leitura: versao publicada, mudancas pendentes na area de trabalho, tags e o que
dispara cada uma. Pra mudar: editar na area de trabalho pela API, quick_preview
(compila?), create_version com nota (o que e por que) e publish — e testar no site
com o Chrome headless (cadastro novo, demo, desistencia, ja cadastrado, formulario).
Voltar atras = publicar a versao anterior.

ARMADILHA: o site manda os eventos de conversao no dataLayer (inc/zap-gate.php e
inc/analytics.php): svd_whatsapp_aberto, svd_cadastro, svd_demo_aberta,
svd_formulario_enviado. Acionador de clique em #zg-b ou em link wa.me conta errado
(demo como WhatsApp, quem desiste no cadastro) — foi o que a versao 7 fazia.

Uso:
  python3 gtm.py            # versao publicada, pendencias, tags e acionadores
"""
import json
import warnings

warnings.filterwarnings("ignore")

CHAVE = "/root/.config/svd-analytics/sa-key.json"
CONTEINER = "accounts/6435937260/containers/326566649"


def main():
    from google.oauth2 import service_account
    from googleapiclient.discovery import build
    cred = service_account.Credentials.from_service_account_file(
        CHAVE, scopes=["https://www.googleapis.com/auth/tagmanager.readonly"])
    tm = build("tagmanager", "v2", credentials=cred, cache_discovery=False)
    c = tm.accounts().containers()
    v = c.versions().live(parent=CONTEINER).execute()
    print(f"publicada: versao {v.get('containerVersionId')} — {v.get('name', '')}")
    if v.get("notes"):
        print(f"  nota: {v['notes'][:300]}")
    gatilho = {t["triggerId"]: t for t in v.get("trigger", [])}
    for tg in v.get("tag", []):
        p = {x["key"]: x.get("value") for x in tg.get("parameter", []) if "value" in x}
        disp = []
        for tid in tg.get("firingTriggerId", []):
            t = gatilho.get(tid)
            if not t:
                disp.append("todas as paginas" if tid.startswith("2147479") else tid)
                continue
            filtro = t.get("customEventFilter") or t.get("filter") or []
            alvo = ", ".join(x["parameter"][1]["value"] for x in filtro if len(x.get("parameter", [])) > 1)
            disp.append(f"{t['type']}:{alvo or t['name']}")
        print(f"  TAG {tg['name']} [{tg['type']}] {p.get('conversionLabel') or p.get('tagId') or ''}"
              f" <- {'; '.join(disp)}" + (" (PAUSADA)" if tg.get("paused") else ""))
    for w in c.workspaces().list(parent=CONTEINER).execute().get("workspace", []):
        st = c.workspaces().getStatus(path=w["path"]).execute()
        ch = st.get("workspaceChange", [])
        print(f"area de trabalho '{w['name']}': {len(ch)} mudanca(s) nao publicada(s)")
        for x in ch:
            obj = next((x[k] for k in ("tag", "trigger", "variable", "folder", "builtInVariable") if k in x), {})
            print(f"  {x.get('changeStatus')}: {obj.get('name') or json.dumps(obj)[:80]}")


if __name__ == "__main__":
    main()
