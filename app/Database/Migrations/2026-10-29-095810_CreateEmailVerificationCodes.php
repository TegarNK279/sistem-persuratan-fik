<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateEmailVerificationCodes extends Migration
{
    public function up(): void
    {
        /*
         * Tabel ini menyimpan satu kode verifikasi aktif
         * untuk setiap akun pengguna.
         */
        if (!$this->db->tableExists('email_verification_codes')) {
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
                'code_hash' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                ],
                'expires_at' => [
                    'type' => 'DATETIME',
                ],
                'sent_at' => [
                    'type' => 'DATETIME',
                ],
                'attempts' => [
                    'type'       => 'TINYINT',
                    'unsigned'   => true,
                    'default'    => 0,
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
            $this->forge->addUniqueKey(
                'user_id',
                'uq_email_verification_codes_user'
            );

            $this->forge->addForeignKey(
                'user_id',
                'users',
                'id',
                'CASCADE',
                'CASCADE',
                'fk_email_verification_codes_user'
            );

            $this->forge->createTable(
                'email_verification_codes',
                true
            );
        }

        /*
         * Akun yang sudah ada sebelum fitur verifikasi diterapkan
         * tetap dapat digunakan tanpa meminta verifikasi ulang.
         *
         * Akun baru yang dibuat setelah fitur diaktifkan akan
         * memulai dengan email_verified_at bernilai NULL.
         */
        if ($this->db->fieldExists('email_verified_at', 'users')) {
            $this->db->query(
                "UPDATE `users`
                 SET `email_verified_at` = COALESCE(`created_at`, NOW())
                 WHERE `email_verified_at` IS NULL"
            );
        }
    }

    public function down(): void
    {
        /*
         * Rollback hanya menghapus tabel kode verifikasi.
         * Status verifikasi akun lama tidak dihapus.
         */
        if ($this->db->tableExists('email_verification_codes')) {
            $this->forge->dropTable(
                'email_verification_codes',
                true
            );
        }
    }
}