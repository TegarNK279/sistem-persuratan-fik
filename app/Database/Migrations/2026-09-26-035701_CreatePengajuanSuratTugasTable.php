<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePengajuanSuratTugasTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],

            'pengajuan_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],

            'tujuan_kegiatan' => [
                'type' => 'TEXT',
            ],

            'tempat_pelaksanaan' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],

            'tanggal_mulai' => [
                'type' => 'DATE',
            ],

            'tanggal_selesai' => [
                'type' => 'DATE',
                'null' => true,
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

        // Satu pengajuan hanya memiliki satu detail Surat Tugas.
        $this->forge->addUniqueKey('pengajuan_id');

        $this->forge->addForeignKey(
            'pengajuan_id',
            'pengajuan',
            'id',
            'CASCADE',
            'CASCADE'
        );

        $this->forge->createTable('pengajuan_surat_tugas');
    }

    public function down()
    {
        $this->forge->dropTable('pengajuan_surat_tugas', true);
    }
}