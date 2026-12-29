<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePengajuanLogsTable extends Migration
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

            'actor_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
                'null'     => true,
            ],

            'aksi' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
            ],

            'status_sebelum' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => true,
            ],

            'status_sesudah' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => true,
            ],

            'komentar' => [
                'type' => 'TEXT',
                'null' => true,
            ],

            'metadata' => [
                'type' => 'JSON',
                'null' => true,
            ],

            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);

        $this->forge->addKey('pengajuan_id');
        $this->forge->addKey('actor_id');
        $this->forge->addKey('aksi');
        $this->forge->addKey('created_at');

        // Pengajuan tidak boleh dihapus jika sudah memiliki histori.
        $this->forge->addForeignKey(
            'pengajuan_id',
            'pengajuan',
            'id',
            'RESTRICT',
            'CASCADE'
        );

        // Jika akun pelaku sudah tidak tersedia,
        // histori tetap disimpan dan actor_id menjadi NULL.
        $this->forge->addForeignKey(
            'actor_id',
            'users',
            'id',
            'SET NULL',
            'CASCADE'
        );

        $this->forge->createTable('pengajuan_logs');
    }

    public function down()
    {
        $this->forge->dropTable('pengajuan_logs', true);
    }
}