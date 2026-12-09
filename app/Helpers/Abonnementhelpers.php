<?php

/**
 * Vrai si l'agence a un abonnement payé et non expiré.
 * Usage : helper('abonnement'); if (!agence_abonnement_actif($agenceId)) { ... }
 */
function agence_abonnement_actif(int $agenceId): bool
{
    return db_connect()->table('abonnements')
        ->where('agence_id', $agenceId)
        ->where('statut', 'paye')
        ->where('date_fin >=', date('Y-m-d H:i:s'))
        ->countAllResults() > 0;
}