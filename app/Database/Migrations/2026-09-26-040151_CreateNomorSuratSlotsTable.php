<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateNomorSuratSlotsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],

            'tahun' => [
                'type' => 'YEAR',
            ],

            'tanggal_slot' => [
                'type' => 'DATE',
            ],

            'slot_ke' => [
                'type'     => 'TINYINT',
                'unsigned' => true,
            ],

            'nomor_urut' => [
                'type'     => 'INT',
                'unsigned' => true,
            ],

            'status' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'TERSEDIA',
            ],

            'pengajuan_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
                'null'     => true,
            ],

            'used_at' => [
                'type' => 'DATETIME',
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

        // Satu tanggal hanya memiliki slot 1-7.
        $this->forge->addUniqueKey([
            'tahun',
            'tanggal_slot',
            'slot_ke',
        ]);

        // Nomor tidak boleh sama dalam satu tahun.
        $this->forge->addUniqueKey([
            'tahun',
            'nomor_urut',
        ]);

        $this->forge->addKey('tanggal_slot');
        $this->forge->addKey('status');
        $this->forge->addKey('pengajuan_id');

        $this->forge->addForeignKey(
            'pengajuan_id',
            'pengajuan',
            'id',
            'RESTRICT',
            'CASCADE'
        );

        $this->forge->createTable('nomor_surat_slots');
    }

    public function down()
    {
        $this->forge->dropTable('nomor_surat_slots', true);
    }
}