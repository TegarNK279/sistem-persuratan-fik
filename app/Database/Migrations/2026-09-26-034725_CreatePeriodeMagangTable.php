<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePeriodeMagangTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],

            'semester' => [
                'type'       => 'ENUM',
                'constraint' => ['GASAL', 'GENAP'],
            ],

            'tahun_mulai' => [
                'type' => 'YEAR',
            ],

            'tahun_selesai' => [
                'type' => 'YEAR',
            ],

            'aktif' => [
                'type'    => 'BOOLEAN',
                'default' => true,
            ],

            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],

            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);

        $this->forge->createTable('periode_magang');
    }

    public function down()
    {
        $this->forge->dropTable('periode_magang', true);
    }
}