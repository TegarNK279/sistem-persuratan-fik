<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSuratTable extends Migration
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

            'nomor_slot_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],

            'template_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],

            'nomor_surat' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
            ],

            'tanggal_surat' => [
                'type' => 'DATE',
            ],

            'docx_path' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],

            'pdf_path' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],

            'data_snapshot' => [
                'type' => 'JSON',
                'null' => true,
            ],

            'generated_at' => [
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

        // Satu pengajuan hanya menghasilkan satu surat final.
        $this->forge->addUniqueKey('pengajuan_id');

        // Satu slot nomor hanya boleh dipakai satu surat.
        $this->forge->addUniqueKey('nomor_slot_id');

        // Nomor surat final harus unik.
        $this->forge->addUniqueKey('nomor_surat');

        $this->forge->addKey('template_id');
        $this->forge->addKey('tanggal_surat');
        $this->forge->addKey('generated_at');

        // Relasi ke pengajuan.
        $this->forge->addForeignKey(
            'pengajuan_id',
            'pengajuan',
            'id',
            'RESTRICT',
            'CASCADE'
        );

        // Relasi ke slot nomor.
        $this->forge->addForeignKey(
            'nomor_slot_id',
            'nomor_surat_slots',
            'id',
            'RESTRICT',
            'CASCADE'
        );

        // Relasi ke template.
        $this->forge->addForeignKey(
            'template_id',
            'template_surat',
            'id',
            'RESTRICT',
            'CASCADE'
        );

        $this->forge->createTable('surat');
    }

    public function down()
    {
        $this->forge->dropTable('surat', true);
    }
}