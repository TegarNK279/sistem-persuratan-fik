<?php

namespace App\Database\Seeds;

use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\Seeder;
use RuntimeException;
use Throwable;

class TemplateSuratSeeder extends Seeder
{
    public function run()
    {
        $db = $this->db;

        /*
         * Pastikan struktur database sudah menggunakan
         * migration terbaru.
         */
        if (!$db->tableExists('template_surat')) {
            throw new RuntimeException(
                'Tabel template_surat belum tersedia. Jalankan migration terlebih dahulu.'
            );
        }

        foreach (['kategori_pengantar', 'penandatangan'] as $field) {
            if (!$db->fieldExists($field, 'template_surat')) {
                throw new RuntimeException(
                    "Kolom {$field} belum tersedia. Jalankan migration terbaru."
                );
            }
        }

        /*
         * Ambil ID jenis surat berdasarkan kode:
         * 03 = Surat Pengantar
         * 06 = Surat Tugas
         */
        $jenisSuratRows = $db
            ->table('jenis_surat')
            ->whereIn('kode', ['03', '06'])
            ->where('aktif', 1)
            ->get()
            ->getResultArray();

        $jenisSuratIds = [];

        foreach ($jenisSuratRows as $row) {
            $jenisSuratIds[$row['kode']] = (int) $row['id'];
        }

        foreach (['03', '06'] as $kode) {
            if (!isset($jenisSuratIds[$kode])) {
                throw new RuntimeException(
                    "Jenis surat dengan kode {$kode} belum tersedia atau tidak aktif."
                );
            }
        }

        /*
         * Cari akun ADMIN aktif untuk created_by.
         */
        $admin = $db
            ->table('users')
            ->where('role', 'ADMIN')
            ->where('active', 1)
            ->orderBy('id', 'ASC')
            ->get()
            ->getRowArray();

        if ($admin === null) {
            throw new RuntimeException(
                'Tidak ditemukan akun ADMIN aktif. '
                . 'Buat akun administrator terlebih dahulu.'
            );
        }

        $adminId = (int) $admin['id'];

        /*
         * Definisi delapan template surat.
         *
         * Surat Tugas:
         * - kategori_pengantar = UMUM
         * - penandatangan = DEKAN / WAKIL_DEKAN
         *
         * Surat Pengantar:
         * - kategori_pengantar = MAGANG_FAKULTAS / MAGANG_MANDIRI
         * - penandatangan = DEKAN (nilai default kolom)
         */
        $templates = [
            // ==========================================
            // SURAT TUGAS - DEKAN
            // ==========================================

            [
                'kode_surat'        => '06',
                'jenis_kegiatan'    => 'INDIVIDU',
                'kategori_pengantar' => 'UMUM',
                'penandatangan'     => 'DEKAN',
                'nama_template'     => 'Surat Tugas Individu - Dekan',
                'file_path'         => 'templates/test/surat_tugas_individu_v1.docx',
                'versi'             => 1,
            ],

            // ==========================================
            // SURAT TUGAS - WAKIL DEKAN
            // ==========================================

            [
                'kode_surat'        => '06',
                'jenis_kegiatan'    => 'INDIVIDU',
                'kategori_pengantar' => 'UMUM',
                'penandatangan'     => 'WAKIL_DEKAN',
                'nama_template'     => 'Surat Tugas Individu - Wakil Dekan',
                'file_path'         => 'templates/test/surat_tugas_individu_wakil_dekan_v1.docx',
                'versi'             => 1,
            ],

            // ==========================================
            // SURAT TUGAS KELOMPOK - DEKAN
            // ==========================================

            [
                'kode_surat'        => '06',
                'jenis_kegiatan'    => 'KELOMPOK',
                'kategori_pengantar' => 'UMUM',
                'penandatangan'     => 'DEKAN',
                'nama_template'     => 'Surat Tugas Kelompok - Dekan',
                'file_path'         => 'templates/test/surat_tugas_kelompok_v1.docx',
                'versi'             => 1,
            ],

            // ==========================================
            // SURAT TUGAS KELOMPOK - WAKIL DEKAN
            // ==========================================

            [
                'kode_surat'        => '06',
                'jenis_kegiatan'    => 'KELOMPOK',
                'kategori_pengantar' => 'UMUM',
                'penandatangan'     => 'WAKIL_DEKAN',
                'nama_template'     => 'Surat Tugas Kelompok - Wakil Dekan',
                'file_path'         => 'templates/test/surat_tugas_kelompok_wakil_dekan_v1.docx',
                'versi'             => 1,
            ],

            // ==========================================
            // SURAT PENGANTAR - MAGANG FAKULTAS
            // ==========================================

            [
                'kode_surat'        => '03',
                'jenis_kegiatan'    => 'INDIVIDU',
                'kategori_pengantar' => 'MAGANG_FAKULTAS',
                'penandatangan'     => 'DEKAN',
                'nama_template'     => 'Surat Pengantar Magang Fakultas - Individu',
                'file_path'         => 'templates/test/surat_pengantar_individu_v1.docx',
                'versi'             => 1,
            ],

            [
                'kode_surat'        => '03',
                'jenis_kegiatan'    => 'KELOMPOK',
                'kategori_pengantar' => 'MAGANG_FAKULTAS',
                'penandatangan'     => 'DEKAN',
                'nama_template'     => 'Surat Pengantar Magang Fakultas - Kelompok',
                'file_path'         => 'templates/test/surat_pengantar_kelompok_v1.docx',
                'versi'             => 1,
            ],

            // ==========================================
            // SURAT PENGANTAR - MAGANG MANDIRI
            // ==========================================

            [
                'kode_surat'        => '03',
                'jenis_kegiatan'    => 'INDIVIDU',
                'kategori_pengantar' => 'MAGANG_MANDIRI',
                'penandatangan'     => 'DEKAN',
                'nama_template'     => 'Surat Pengantar Magang Mandiri - Individu',
                'file_path'         => 'templates/test/surat_pengantar_mandiri_individu_v1.docx',
                'versi'             => 1,
            ],

            [
                'kode_surat'        => '03',
                'jenis_kegiatan'    => 'KELOMPOK',
                'kategori_pengantar' => 'MAGANG_MANDIRI',
                'penandatangan'     => 'DEKAN',
                'nama_template'     => 'Surat Pengantar Magang Mandiri - Kelompok',
                'file_path'         => 'templates/test/surat_pengantar_mandiri_kelompok_v1.docx',
                'versi'             => 1,
            ],
        ];

        /*
         * Validasi seluruh file sebelum memasukkan data.
         * Dengan demikian, seeder tidak memproses sebagian
         * template apabila ada file DOCX yang hilang.
         */
        foreach ($templates as $template) {
            $jenisSuratId = $jenisSuratIds[$template['kode_surat']];

            if ($jenisSuratId <= 0) {
                throw new RuntimeException(
                    'ID jenis surat tidak valid.'
                );
            }

            $templatePath = WRITEPATH . str_replace(
                ['/', '\\'],
                DIRECTORY_SEPARATOR,
                ltrim($template['file_path'], '/\\')
            );

            if (!is_file($templatePath)) {
                throw new RuntimeException(
                    'File template tidak ditemukan: '
                    . $template['file_path']
                );
            }
        }

        /*
         * Proses penyimpanan dilakukan dalam transaksi.
         * Jika terjadi kegagalan, perubahan dibatalkan.
         */
        $inserted = 0;
        $skipped = 0;

        $db->transBegin();

        try {
            foreach ($templates as $template) {
                $jenisSuratId = $jenisSuratIds[
                    $template['kode_surat']
                ];

                /*
                 * Periksa berdasarkan seluruh kombinasi
                 * unique index:
                 *
                 * jenis_surat_id
                 * jenis_kegiatan
                 * kategori_pengantar
                 * penandatangan
                 * versi
                 */
                $exists = $db
                    ->table('template_surat')
                    ->where('jenis_surat_id', $jenisSuratId)
                    ->where('jenis_kegiatan', $template['jenis_kegiatan'])
                    ->where('kategori_pengantar', $template['kategori_pengantar'])
                    ->where('penandatangan', $template['penandatangan'])
                    ->where('versi', $template['versi'])
                    ->get()
                    ->getRowArray();

                /*
                 * Jangan menimpa template yang sudah ada.
                 * Ini menjaga perubahan yang mungkin sudah
                 * dilakukan administrator.
                 */
                if ($exists !== null) {
                    $skipped++;
                    continue;
                }

                $now = date('Y-m-d H:i:s');

                $data = [
                    'jenis_surat_id' => $jenisSuratId,
                    'jenis_kegiatan' => $template['jenis_kegiatan'],
                    'kategori_pengantar' => $template['kategori_pengantar'],
                    'penandatangan' => $template['penandatangan'],
                    'nama_template' => $template['nama_template'],
                    'versi' => $template['versi'],
                    'file_path' => $template['file_path'],
                    'aktif' => 1,
                    'created_by' => $adminId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                if (!$db->table('template_surat')->insert($data)) {
                    throw new RuntimeException(
                        'Gagal menyimpan template: '
                        . $template['nama_template']
                    );
                }

                $inserted++;
            }

            if (!$db->transStatus()) {
                throw new RuntimeException(
                    'Transaksi database gagal. Seluruh proses dibatalkan.'
                );
            }

            $db->transCommit();

        } catch (Throwable $e) {
            $db->transRollback();

            throw $e;
        }

        /*
         * Ringkasan hasil seeder.
         */
        CLI::write('');
        CLI::write('SEEDER TEMPLATE SURAT BERHASIL', 'green');
        CLI::write('Total template didefinisikan : ' . count($templates));
        CLI::write('Template baru ditambahkan   : ' . $inserted, 'green');
        CLI::write('Template sudah tersedia     : ' . $skipped, 'yellow');
        CLI::write('');
    }
}
