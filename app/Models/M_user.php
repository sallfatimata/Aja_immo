<?php

namespace App\Models;

use CodeIgniter\Model;

class M_user extends Model
{
    protected $table            = 'users';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'nom', 'prenom', 'email', 'telephone', 'password',
        'role',  'statut', 'derniere_connexion'
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

  

    // Hash automatique du mot de passe avant insertion/update
    // protected $beforeInsert = ['hashPassword'];
    // protected $beforeUpdate = ['hashPassword'];

    // protected function hashPassword(array $data)
    // {
    //     if (isset($data['data']['password'])) {
    //         $data['data']['password'] = password_hash($data['data']['password'], PASSWORD_DEFAULT);
    //     }
    //     return $data;
    // }

    // Vérifie les identifiants au login
public function verifyCredentials(string $email, string $password)
{
    $user = $this->where('email', $email)->first();

    if ($user && password_verify($password, $user['password'])) {
        return $user;
    }

    return null;
}

    // Récupère les biens visibles selon le rôle du user
    public function getScopeAgenceId(array $user): ?int
    {
        return $user['role'] === 'admin' ? null : $user['agence_id'];
    }
}