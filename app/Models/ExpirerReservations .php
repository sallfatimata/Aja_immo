<?php

namespace App\Commands;

use App\Models\M_paiement;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * php spark paiements:expirer
 * À lancer toutes les 15 min (cron / planificateur de tâches) pour libérer les biens
 * dont le client n'a pas payé dans les 48 h.
 */
class ExpirerReservations extends BaseCommand
{
    protected $group       = 'AJAMAT';
    protected $name        = 'paiements:expirer';
    protected $description = 'Expire les réservations non payées et libère les biens.';

    public function run(array $params)
    {
        $n = (new M_paiement())->expirerEnRetard();
        CLI::write("{$n} réservation(s) expirée(s).", 'green');
    }
}