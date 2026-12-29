<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

class AddKategoriPengantar extends Migration
{
    public function up(): void
    {
        /*
         * 1. Kategori pada pengajuan.
         */
        if (!$this->db->fieldExists('kategori_pengantar', 'pengajuan')) {
            $this->forge->addColumn('pengajuan', [
                'kategori_pengantar' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 20,
                    'null'       => true,
                    'default'    => null,
                ],
            ]);
        }

        /*
         * 2. Kategori pada template.
         */
        if (!$this->db->fieldExists('kategori_pengantar', 'template_surat')) {
            $this->forge->addColumn('template_surat', [
                'kategori_pengantar' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 20,
                    'null'       => true,
                    'default'    => null,
                ],
            ]);
        }

        /*
         * 3. Tanggal pelaksanaan khusus Magang Mandiri.
         * Tidak menggantikan tanggal ACC pada tabel pengajuan
         * dan tidak mengubah tanggal_surat di tabel surat.
         */
        if (
            !$this->db->fieldExists(
                'tanggal_mulai',
                'pengajuan_surat_pengantar'
            )
        ) {
            $this->forge->addColumn('pengajuan_surat_pengantar', [
                'tanggal_mulai' => [
                    'type' => 'DATE',
                    'null' => true,
                    'default' => null,
                ],
            ]);
        }

        if (
            !$this->db->fieldExists(
                'tanggal_selesai',
                'pengajuan_surat_pengantar'
            )
        ) {
            $this->forge->addColumn('pengajuan_surat_pengantar', [
                'tanggal_selesai' => [
                    'type' => 'DATE',
                    'null' => true,
                    'default' => null,
                ],
            ]);
        }

        /*
         * 4. Periode tetap wajib pada Magang Fakultas,
         * tetapi boleh NULL pada Magang Mandiri.
         *
         * Tipe BIGINT UNSIGNED dipertahankan agar sesuai
         * dengan foreign key yang sudah ada.
         */
        if (
            $this->db->fieldExists(
                'periode_id',
                'pengajuan_surat_pengantar'
            )
        ) {
            $this->forge->modifyColumn(
                'pengajuan_surat_pengantar',
                [
                    'periode_id' => [
                        'name'     => 'periode_id',
                        'type'     => 'BIGINT',
                        'unsigned' => true,
                        'null'     => true,
                        'default'  => null,
                    ],
                ]
            );
        }

        /*
         * 5. Pertahankan semua pengajuan lama sebagai
         * Surat Pengantar Magang Fakultas.
         */
        $jenisSurat = $this->db
            ->table('jenis_surat')
            ->select('id')
            ->where('kode', '03')
            ->get()
            ->getRowArray();

        if ($jenisSurat !== null) {
            $jenisSuratId = (int) $jenisSurat['id'];

            $this->db
                ->table('pengajuan')
                ->where('jenis_surat_id', $jenisSuratId)
                ->where('kategori_pengantar', null)
                ->update([
                    'kategori_pengantar' => 'MAGANG_FAKULTAS',
                ]);

            /*
             * Template aktif yang sudah ada tetap menjadi Fakultas,
             * termasuk template individu dan kelompok.
             */
            $this->db
                ->table('template_surat')
                ->where('jenis_surat_id', $jenisSuratId)
                ->where('kategori_pengantar', null)
                ->update([
                    'kategori_pengantar' => 'MAGANG_FAKULTAS',
                ]);
        }
    }

    public function down(): void
    {
        /*
         * Jangan rollback ke NOT NULL jika sudah ada
         * pengajuan Mandiri tanpa periode.
         */
        if (
            $this->db->tableExists('pengajuan_surat_pengantar')
            && $this->db->fieldExists(
                'periode_id',
                'pengajuan_surat_pengantar'
            )
        ) {
            $jumlahTanpaPeriode = $this->db
                ->table('pengajuan_surat_pengantar')
                ->where('periode_id', null)
                ->countAllResults();

            if ($jumlahTanpaPeriode > 0) {
                throw new RuntimeException(
                    'Rollback dibatalkan karena masih ada pengajuan '
                    . 'tanpa periode. Data Magang Mandiri perlu '
                    . 'ditangani sebelum rollback.'
                );
            }

            $this->forge->modifyColumn(
                'pengajuan_surat_pengantar',
                [
                    'periode_id' => [
                        'name'     => 'periode_id',
                        'type'     => 'BIGINT',
                        'unsigned' => true,
                        'null'     => false,
                    ],
                ]
            );
        }

        if (
            $this->db->fieldExists(
                'tanggal_mulai',
                'pengajuan_surat_pengantar'
            )
        ) {
            $this->forge->dropColumn(
                'pengajuan_surat_pengantar',
                'tanggal_mulai'
            );
        }

        if (
            $this->db->fieldExists(
                'tanggal_selesai',
                'pengajuan_surat_pengantar'
            )
        ) {
            $this->forge->dropColumn(
                'pengajuan_surat_pengantar',
                'tanggal_selesai'
            );
        }

        if ($this->db->fieldExists('kategori_pengantar', 'pengajuan')) {
            $this->forge->dropColumn(
                'pengajuan',
                'kategori_pengantar'
            );
        }

        if ($this->db->fieldExists('kategori_pengantar', 'template_surat')) {
            $this->forge->dropColumn(
                'template_surat',
                'kategori_pengantar'
            );
        }
    }
}
