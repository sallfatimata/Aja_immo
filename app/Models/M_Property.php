<?php

namespace App\Models;

use CodeIgniter\Model;

class M_Property extends Model
{
    protected $table      = 'offres';   // ⚠️ table réelle = "offres"
    protected $primaryKey = 'id';

    protected $allowedFields = [
        'titre', 'categorie', 'type_offre', 'prix', 'ville',
        'adresse', 'description', 'chambres', 'salles_bain',
        'image', 'est_verifie', 'agence_id',  'salon',
        'toilettes',
          'cuisine','statut',
          'latitude', 'longitude',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
      // Règles de validation pour le cahier des charges Ajamat
    protected $validationRules  = [
        'titre'     => 'required|min_length[3]|max_length[255]',
        'categorie' => 'required|in_list[immobilier,hotel,voiture]',
        'prix'      => 'required|numeric',
        'ville'     => 'required|string',
        
    ];
}


    
  