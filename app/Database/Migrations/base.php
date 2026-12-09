<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePropertiesTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'titre'       => ['type' => 'VARCHAR', 'constraint' => '255'],
            'categorie'   => ['type' => 'ENUM', 'constraint' => ['immobilier', 'hotel', 'voiture'], 'default' => 'immobilier'],
            'type_offre'  => ['type' => 'ENUM', 'constraint' => ['vente', 'location'], 'default' => 'location'],
            'prix'        => ['type' => 'DECIMAL', 'constraint' => '12,2'],
            'ville'       => ['type' => 'VARCHAR', 'constraint' => '100'],
            'adresse'     => ['type' => 'TEXT', 'null' => true],
            'description' => ['type' => 'TEXT', 'null' => true],
            'chambres'    => ['type' => 'INT', 'constraint' => 5, 'default' => 0],
            'salles_bain' => ['type' => 'INT', 'constraint' => 5, 'default' => 0],
            'image'       => ['type' => 'VARCHAR', 'constraint' => '255', 'null' => true],
            'est_verifie' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('properties');
    }

    public function down()
    {
        $this->forge->dropTable('properties');
    }
}