<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateJabatanTable extends Migration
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
                'constraint' => 100,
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

        $this->forge->createTable('jabatan');

        $this->db->table('jabatan')->insertBatch([
            [
                'nama'  => 'Dosen',
                'aktif' => 1,
            ],
            [
                'nama'  => 'Ketua Program Studi',
                'aktif' => 1,
            ],
            [
                'nama'  => 'Sekretaris Program Studi',
                'aktif' => 1,
            ],
            [
                'nama'  => 'Dekan',
                'aktif' => 1,
            ],
            [
                'nama'  => 'Wakil Dekan',
                'aktif' => 1,
            ],
            [
                'nama'  => 'Mahasiswa',
                'aktif' => 1,
            ],
            [
                'nama'  => 'Staff',
                'aktif' => 1,
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropTable('jabatan', true);
    }
}