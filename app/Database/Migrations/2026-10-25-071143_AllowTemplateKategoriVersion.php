<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

class AllowTemplateKategoriVersion extends Migration
{
    private string $oldIndex = 'jenis_surat_id_jenis_kegiatan_versi';

    private string $newIndex = 'uq_template_surat_kategori_versi';

    public function up(): void
    {
        if (
            !$this->db->fieldExists(
                'kategori_pengantar',
                'template_surat'
            )
        ) {
            throw new RuntimeException(
                'Kolom kategori_pengantar belum tersedia. '
                . 'Jalankan migration AddKategoriPengantar terlebih dahulu.'
            );
        }

        /*
         * Template selain Surat Pengantar menggunakan kategori UMUM.
         * Ini menjaga konsistensi indeks unik untuk Surat Tugas
         * dan jenis surat lainnya.
         */
        $this->db->query(
            "UPDATE template_surat t
             INNER JOIN jenis_surat js
                ON js.id = t.jenis_surat_id
             SET t.kategori_pengantar = 'UMUM'
             WHERE js.kode <> '03'
               AND t.kategori_pengantar IS NULL"
        );

        /*
         * Hapus indeks unik lama jika masih ada.
         */
        if ($this->indexExists($this->oldIndex)) {
            $this->db->query(
                'ALTER TABLE `template_surat` DROP INDEX `'
                . $this->oldIndex
                . '`'
            );
        }

        /*
         * Tambahkan indeks unik baru.
         *
         * Sekarang satu jenis surat dan kegiatan dapat mempunyai
         * versi 1 untuk MAGANG_FAKULTAS serta versi 1 untuk
         * MAGANG_MANDIRI.
         */
        if (!$this->indexExists($this->newIndex)) {
            $this->db->query(
                'ALTER TABLE `template_surat`
                 ADD UNIQUE INDEX `'
                . $this->newIndex
                . '` (
                    `jenis_surat_id`,
                    `jenis_kegiatan`,
                    `kategori_pengantar`,
                    `versi`
                 )'
            );
        }
    }

    public function down(): void
    {
        /*
         * Jangan mengembalikan indeks lama bila terdapat dua
         * kategori dengan jenis kegiatan dan versi yang sama.
         */
        $duplicates = $this->db->query(
            'SELECT
                jenis_surat_id,
                jenis_kegiatan,
                versi,
                COUNT(*) AS jumlah
             FROM template_surat
             GROUP BY
                jenis_surat_id,
                jenis_kegiatan,
                versi
             HAVING COUNT(*) > 1
             LIMIT 1'
        )->getRowArray();

        if ($duplicates !== null) {
            throw new RuntimeException(
                'Rollback dibatalkan karena ada template lintas kategori '
                . 'dengan versi yang sama. Hapus atau sesuaikan template '
                . 'Mandiri terlebih dahulu jika rollback memang diperlukan.'
            );
        }

        if ($this->indexExists($this->newIndex)) {
            $this->db->query(
                'ALTER TABLE `template_surat` DROP INDEX `'
                . $this->newIndex
                . '`'
            );
        }

        if (!$this->indexExists($this->oldIndex)) {
            $this->db->query(
                'ALTER TABLE `template_surat`
                 ADD UNIQUE INDEX `'
                . $this->oldIndex
                . '` (
                    `jenis_surat_id`,
                    `jenis_kegiatan`,
                    `versi`
                 )'
            );
        }
    }

    private function indexExists(string $indexName): bool
    {
        $result = $this->db->query(
            'SELECT COUNT(*) AS total
             FROM INFORMATION_SCHEMA.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = ?
               AND INDEX_NAME = ?',
            ['template_surat', $indexName]
        )->getRowArray();

        return (int) ($result['total'] ?? 0) > 0;
    }
}
