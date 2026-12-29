<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePengajuanSuratPengantarTable extends Migration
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

            'periode_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],

            'mitra_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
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

        // Satu pengajuan hanya memiliki satu detail Surat Pengantar.
        $this->forge->addUniqueKey('pengajuan_id');

        $this->forge->addKey('periode_id');
        $this->forge->addKey('mitra_id');

        // Relasi ke pengajuan
        $this->forge->addForeignKey(
            'pengajuan_id',
            'pengajuan',
            'id',
            'CASCADE',
            'CASCADE'
        );

        // Relasi ke periode magang
        $this->forge->addForeignKey(
            'periode_id',
            'periode_magang',
            'id',
            'RESTRICT',
            'CASCADE'
        );

        // Relasi ke mitra
        $this->forge->addForeignKey(
            'mitra_id',
            'mitra_magang',
            'id',
            'RESTRICT',
            'CASCADE'
        );

        $this->forge->createTable('pengajuan_surat_pengantar');
    }

    public function down()
    {
        $this->forge->dropTable('pengajuan_surat_pengantar', true);
    }
}