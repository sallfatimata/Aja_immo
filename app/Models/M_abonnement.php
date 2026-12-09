<?php

namespace App\Models;

use CodeIgniter\Model;

class M_abonnement extends Model
{
    protected $table            = 'abonnements';
    protected $primaryKey       = 'id_abonnement';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';

    protected $allowedFields = [
        'nom',
        'email',
        'type_abonnement',
        'montant',
        'operateur',
        'statut',
        'reference_paiement',
        'date_debut',
        'date_fin'
    ];

    protected $useTimestamps = false;
}