<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPenandatanganToTemplateSurat extends Migration
{
    public function up()
    {
        // Penandatangan default untuk seluruh template lama adalah Dekan.
        $this->db->query("
            ALTER TABLE `template_surat`
            ADD COLUMN `penandatangan` VARCHAR(20)
            NOT NULL DEFAULT 'DEKAN'
            AFTER `kategori_pengantar`
        ");

        /*
         * Perbarui unique index agar template Dekan dan Wakil Dekan
         * bisa memiliki versi yang sama untuk jenis kegiatan yang sama.
         */
        $this->db->query("
            ALTER TABLE `template_surat`
            DROP INDEX `uq_template_surat_kategori_versi`,
            ADD UNIQUE KEY `uq_template_surat_penandatangan_versi`
            (
                `jenis_surat_id`,
                `jenis_kegiatan`,
                `kategori_pengantar`,
                `penandatangan`,
                `versi`
            )
        ");
    }

    public function down()
    {
        // Kembalikan struktur index seperti semula.
        $this->db->query("
            ALTER TABLE `template_surat`
            DROP INDEX `uq_template_surat_penandatangan_versi`,
            DROP COLUMN `penandatangan`,
            ADD UNIQUE KEY `uq_template_surat_kategori_versi`
            (
                `jenis_surat_id`,
                `jenis_kegiatan`,
                `kategori_pengantar`,
                `versi`
            )
        ");
    }
}