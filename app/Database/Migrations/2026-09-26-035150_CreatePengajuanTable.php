<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePengajuanTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],

            'user_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],

            'jenis_surat_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],

            'jenis_kegiatan' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
            ],

            'status' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'MENUNGGU',
            ],

            'submitted_at' => [
                'type' => 'DATETIME',
            ],

            'reviewed_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],

            'reviewed_by' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
                'null'     => true,
            ],

            'approved_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],

            'rejection_comment' => [
                'type' => 'TEXT',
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

        // Index untuk pencarian/filter
        $this->forge->addKey('user_id');
        $this->forge->addKey('jenis_surat_id');
        $this->forge->addKey('status');
        $this->forge->addKey('submitted_at');

        // Relasi ke users
        $this->forge->addForeignKey(
            'user_id',
            'users',
            'id',
            'RESTRICT',
            'CASCADE'
        );

        // Relasi ke jenis_surat
        $this->forge->addForeignKey(
            'jenis_surat_id',
            'jenis_surat',
            'id',
            'RESTRICT',
            'CASCADE'
        );

        // Admin yang melakukan pemeriksaan
        $this->forge->addForeignKey(
            'reviewed_by',
            'users',
            'id',
            'SET NULL',
            'CASCADE'
        );

        $this->forge->createTable('pengajuan');
    }

    public function down()
    {
        $this->forge->dropTable('pengajuan', true);
    }
}