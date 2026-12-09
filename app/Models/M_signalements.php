<?php

namespace App\Models;

use CodeIgniter\Model;

class M_signalements extends Model
{
    protected $table            = 'signalements';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';

    protected $allowedFields = [
        'user_id',
        'property_id',
        'objet',
        'message',
        'statut',
        'reponse_admin'
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
}