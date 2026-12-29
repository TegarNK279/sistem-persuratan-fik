<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateJenisSuratTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],

            'kode' => [
                'type'       => 'CHAR',
                'constraint' => 2,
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
        $this->forge->addUniqueKey('kode');

        $this->forge->createTable('jenis_surat');

        $this->db->table('jenis_surat')->insertBatch([
            [
                'kode'  => '03',
                'nama'  => 'Surat Pengantar',
                'aktif' => 1,
            ],
            [
                'kode'  => '06',
                'nama'  => 'Surat Tugas',
                'aktif' => 1,
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropTable('jenis_surat', true);
    }
}