<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePengajuanAnggotaTable extends Migration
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

            'urutan' => [
                'type'     => 'INT',
                'unsigned' => true,
            ],

            'nama' => [
                'type'       => 'VARCHAR',
                'constraint' => 200,
            ],

            'nidn_nim' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
            ],

            'jabatan_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
                'null'     => true,
            ],

            'jabatan_snapshot' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],

            'program_studi_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],

            'program_studi_snapshot' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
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

        $this->forge->addKey('pengajuan_id');
        $this->forge->addKey('jabatan_id');
        $this->forge->addKey('program_studi_id');

        // Satu pengajuan dapat memiliki banyak anggota.
        $this->forge->addForeignKey(
            'pengajuan_id',
            'pengajuan',
            'id',
            'CASCADE',
            'CASCADE'
        );

        // Jabatan boleh NULL karena Surat Pengantar tidak memerlukannya.
        $this->forge->addForeignKey(
            'jabatan_id',
            'jabatan',
            'id',
            'SET NULL',
            'CASCADE'
        );

        // Program studi wajib ada.
        $this->forge->addForeignKey(
            'program_studi_id',
            'program_studi',
            'id',
            'RESTRICT',
            'CASCADE'
        );

        $this->forge->createTable('pengajuan_anggota');
    }

    public function down()
    {
        $this->forge->dropTable('pengajuan_anggota', true);
    }
}