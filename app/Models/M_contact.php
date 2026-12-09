<?php

namespace App\Models;

use CodeIgniter\Model;

class M_contact extends Model
{
    protected $table = 'contacts';
    protected $primaryKey = 'id';

    protected $allowedFields = [
        'nom_complet',
        'email',
        'telephone',
        'objet',
        'message'
    ];

    protected $useTimestamps = true;
}