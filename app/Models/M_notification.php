<?php

namespace App\Models;

use CodeIgniter\Model;

class M_notification extends Model
{
    protected $table = 'notifications';
    protected $primaryKey = 'id';

    protected $allowedFields = [
        'agence_id',
        'reservation_id',
        'titre',
        'message',
        'type',
        'lu',
    ];

    protected $useTimestamps = true;
     protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
}