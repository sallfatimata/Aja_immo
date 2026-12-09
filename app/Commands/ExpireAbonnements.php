<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Passe en 'expire' les abonnements payés dont la date_fin est dépassée.
 * Lancer : php spark abonnements:expirer   (à mettre en cron, 1x/jour)
 */
class ExpireAbonnements extends BaseCommand
{
    protected $group       = 'Abonnements';
    protected $name        = 'abonnements:expirer';
    protected $description = 'Expire les abonnements arrivés à échéance.';

    public function run(array $params)
    {
        $db = db_connect();
        $db->table('abonnements')->where('statut', 'paye')->where('date_fin <', date('Y-m-d H:i:s'))->update(['statut' => 'expire']);
        CLI::write($db->affectedRows() . ' abonnement(s) expiré(s).', 'green');
    }
}