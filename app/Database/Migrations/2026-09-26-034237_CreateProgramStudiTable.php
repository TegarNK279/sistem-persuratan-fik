<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateProgramStudiTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],

            'nama' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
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

        $this->forge->createTable('program_studi');

        $this->db->table('program_studi')->insertBatch([
            [
                'nama'  => 'Sistem Informasi',
                'aktif' => 1,
            ],
            [
                'nama'  => 'Informatika',
                'aktif' => 1,
            ],
            [
                'nama'  => 'Teknologi Informasi',
                'aktif' => 1,
            ],
            [
                'nama'  => 'S2 Magister Ilmu Komputer',
                'aktif' => 1,
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropTable('program_studi', true);
    }
}