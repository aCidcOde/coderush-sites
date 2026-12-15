<?php
/*
[Historico de etapas do lead — cada mudanca fica gravada, nada se sobrescreve]
@since 2026-12-15
Usuario (15/12): fechados e perdidos num menu proprio e "vamos gerando historico pra
futuro email marketing, remarketing e etc [...] ou caso ele volte". A coluna status so
guarda a etapa de agora; esta tabela guarda o caminho (novo -> qualificado -> frio ->
perdido), com quando e quem mudou. Serve pra separar publico depois (perdeu depois de
qualificado, esfriou sem conversa, comprou) e pra saber de onde voltou quem reaparece.

Quem grava: o painel (botoes de etapa e registro do WhatsApp do anuncio),
automation/leads/follow-up.php (frio) e automation/leads/registrar-venda.php (venda).
Mudanca anterior a 15/12 nao tem historico: so a etapa atual e status_em.
*/
declare(strict_types=1);

function leadEtapasTabela(PDO $db): void
{
    $db->exec('CREATE TABLE IF NOT EXISTS lead_etapas (
        id INTEGER PRIMARY KEY AUTOINCREMENT, lead_id INTEGER NOT NULL,
        de TEXT, para TEXT NOT NULL, em TEXT NOT NULL, por TEXT NOT NULL)');
    $db->exec('CREATE INDEX IF NOT EXISTS lead_etapas_lead ON lead_etapas (lead_id, id)');
}

/** $por: 'painel', 'auto' (rotina do frio), 'venda' (script) ou 'whatsapp-anuncio'. */
function leadEtapaRegistra(PDO $db, int $leadId, ?string $de, string $para, string $por, ?string $em = null): void
{
    if ($de === $para) {
        return;
    }
    try {
        leadEtapasTabela($db);
        $db->prepare('INSERT INTO lead_etapas (lead_id, de, para, em, por) VALUES (?, ?, ?, ?, ?)')
           ->execute([$leadId, $de, $para, $em ?? date('c'), $por]);
    } catch (Throwable $e) {
        // o historico nunca pode impedir a mudanca de etapa
    }
}

/** [lead_id => [['de','para','em','por'], ...]] em ordem. */
function leadEtapasTodas(PDO $db): array
{
    $out = [];
    try {
        if (!$db->query("SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = 'lead_etapas'")->fetchColumn()) {
            return [];
        }
        foreach ($db->query('SELECT lead_id, de, para, em, por FROM lead_etapas ORDER BY id') as $r) {
            $out[(int) $r['lead_id']][] = $r;
        }
    } catch (Throwable $e) {
    }
    return $out;
}
