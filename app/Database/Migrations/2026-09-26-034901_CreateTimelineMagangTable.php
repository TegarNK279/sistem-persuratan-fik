<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateTimelineMagangTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],

            'periode_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],

            'urutan' => [
                'type'       => 'INT',
                'unsigned'   => true,
            ],

            'kegiatan' => [
                'type' => 'TEXT',
            ],

            'waktu_pelaksanaan' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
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

        $this->forge->addForeignKey(
            'periode_id',
            'periode_magang',
            'id',
            'CASCADE',
            'CASCADE'
        );

        $this->forge->createTable('timeline_magang');
    }

    public function down()
    {
        $this->forge->dropTable('timeline_magang', true);
    }
}