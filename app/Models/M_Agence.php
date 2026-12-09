<?php
namespace App\Models;

use CodeIgniter\Model;

class M_Agence extends Model
{
    protected $table = 'agences';

    protected $primaryKey = 'id';

    protected $returnType = 'array';

    protected $useTimestamps = true;

    protected $allowedFields = [
        'nom',
        'email',
        'telephone',
        'ville',
        'quartier',
        'adresse',
        'responsable',
        'logo',
        'statut',
        'description',
        'id_user',
    ];
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
}
