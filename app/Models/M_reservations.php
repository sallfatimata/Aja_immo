<?php

namespace App\Models;

use CodeIgniter\Model;

class M_reservations extends Model
{
    protected $table = 'reservations';
    protected $primaryKey = 'id';

    protected $allowedFields = [
        'offre_id',
        'agence_id',
        'nom_client',
        'telephone',
        'email',
        'date_debut',
        'date_fin',
        'message',
        'statut',
    ];

    protected $useTimestamps = true;
}