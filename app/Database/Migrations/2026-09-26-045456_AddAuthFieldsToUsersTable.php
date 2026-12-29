<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddAuthFieldsToUsersTable extends Migration
{
    public function up()
    {
        $this->forge->addColumn('users', [
            'active' => [
                'type'       => 'BOOLEAN',
                'default'    => true,
                'after'      => 'role',
            ],

            'last_login_at' => [
                'type'  => 'DATETIME',
                'null'  => true,
                'after' => 'email_verified_at',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('users', [
            'active',
            'last_login_at',
        ]);
    }
}