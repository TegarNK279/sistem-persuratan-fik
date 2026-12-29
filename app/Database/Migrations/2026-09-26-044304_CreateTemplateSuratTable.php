<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateTemplateSuratTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],

            'jenis_surat_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],

            'jenis_kegiatan' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
            ],

            'nama_template' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
            ],

            'versi' => [
                'type'     => 'INT',
                'unsigned' => true,
                'default'  => 1,
            ],

            'file_path' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
            ],

            'aktif' => [
                'type'    => 'BOOLEAN',
                'default' => true,
            ],

            'created_by' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
                'null'     => true,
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

        $this->forge->addKey('jenis_surat_id');
        $this->forge->addKey('jenis_kegiatan');
        $this->forge->addKey('aktif');
        $this->forge->addKey('created_by');

        // Satu kombinasi jenis surat + jenis kegiatan
        // tidak boleh memiliki nomor versi yang sama.
        $this->forge->addUniqueKey([
            'jenis_surat_id',
            'jenis_kegiatan',
            'versi',
        ]);

        // Relasi ke jenis surat.
        $this->forge->addForeignKey(
            'jenis_surat_id',
            'jenis_surat',
            'id',
            'RESTRICT',
            'CASCADE'
        );

        // Admin yang membuat/mengupload template.
        $this->forge->addForeignKey(
            'created_by',
            'users',
            'id',
            'SET NULL',
            'CASCADE'
        );

        $this->forge->createTable('template_surat');
    }

    public function down()
    {
        $this->forge->dropTable('template_surat', true);
    }
}