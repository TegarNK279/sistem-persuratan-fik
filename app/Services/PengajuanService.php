<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use RuntimeException;

class PengajuanService
{
    private BaseConnection $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    /**
     * Membuat pengajuan Surat Tugas beserta:
     * - pengajuan
     * - anggota
     * - detail Surat Tugas
     * - log pengajuan
     *
     * Semua disimpan dalam satu transaction.
     */
    public function submitSuratTugas(
        int $userId,
        string $jenisKegiatan,
        array $anggota,
        string $tujuanKegiatan,
        ?string $tempatPelaksanaan,
        string $tanggalMulai,
        ?string $tanggalSelesai,
        string $buktiKegiatanUrl
    ): int {
        $jenisKegiatan = strtoupper(trim($jenisKegiatan));
        $buktiKegiatanUrl = trim($buktiKegiatanUrl);

        if (
            $buktiKegiatanUrl === ''
            || filter_var(
                $buktiKegiatanUrl,
                FILTER_VALIDATE_URL
            ) === false
        ) {
            throw new RuntimeException(
                'Link bukti kegiatan wajib diisi dengan URL yang valid.'
            );
        }

        $skemaUrl = strtolower(
            (string) parse_url(
                $buktiKegiatanUrl,
                PHP_URL_SCHEME
            )
        );

        if (!in_array($skemaUrl, ['http', 'https'], true)) {
            throw new RuntimeException(
                'Link bukti kegiatan harus menggunakan HTTP atau HTTPS.'
            );
        }
        $tujuanKegiatan = trim($tujuanKegiatan);
        $tempatPelaksanaan = $tempatPelaksanaan !== null
            ? trim($tempatPelaksanaan)
            : null;

        if ($userId <= 0) {
            throw new RuntimeException(
                'User tidak valid.'
            );
        }

        if (!in_array(
            $jenisKegiatan,
            ['INDIVIDU', 'KELOMPOK'],
            true
        )) {
            throw new RuntimeException(
                'Jenis kegiatan tidak valid.'
            );
        }

        if ($tujuanKegiatan === '') {
            throw new RuntimeException(
                'Tujuan kegiatan wajib diisi.'
            );
        }

        if (empty($anggota)) {
            throw new RuntimeException(
                'Minimal satu anggota harus diisi.'
            );
        }

        if ($jenisKegiatan === 'INDIVIDU' && count($anggota) !== 1) {
            throw new RuntimeException(
                'Kegiatan individu harus memiliki tepat satu anggota.'
            );
        }

        if ($jenisKegiatan === 'KELOMPOK' && count($anggota) < 2) {
            throw new RuntimeException(
                'Kegiatan kelompok harus memiliki minimal dua anggota.'
            );
        }

        $this->validateDateRange(
            $tanggalMulai,
            $tanggalSelesai
        );

        /*
         * Ambil jenis surat berdasarkan kode 06.
         */
        $jenisSurat = $this->db
            ->table('jenis_surat')
            ->where('kode', '06')
            ->where('aktif', 1)
            ->get()
            ->getRowArray();

        if ($jenisSurat === null) {
            throw new RuntimeException(
                'Jenis Surat Tugas tidak ditemukan.'
            );
        }

        $now = date('Y-m-d H:i:s');

        $this->db->transBegin();

        try {
            /*
             * 1. Buat pengajuan induk.
             */
            $this->db->table('pengajuan')->insert([
                'user_id'         => $userId,
                'jenis_surat_id'  => $jenisSurat['id'],
                'jenis_kegiatan'  => $jenisKegiatan,
                'bukti_kegiatan_url' => $buktiKegiatanUrl,
                'status'          => 'MENUNGGU',
                'submitted_at'    => $now,
                'reviewed_at'     => null,
                'reviewed_by'     => null,
                'approved_at'     => null,
                'rejection_comment' => null,
                'created_at'      => $now,
                'updated_at'      => $now,
            ]);

            $pengajuanId = (int) $this->db->insertID();

            if ($pengajuanId <= 0) {
                throw new RuntimeException(
                    'Gagal membuat pengajuan.'
                );
            }

            /*
             * 2. Simpan detail Surat Tugas.
             */
            $this->db->table('pengajuan_surat_tugas')->insert([
                'pengajuan_id'      => $pengajuanId,
                'tujuan_kegiatan'   => $tujuanKegiatan,
                'tempat_pelaksanaan' => $tempatPelaksanaan,
                'tanggal_mulai'     => $tanggalMulai,
                'tanggal_selesai'   => $tanggalSelesai,
                'created_at'        => $now,
                'updated_at'        => $now,
            ]);

            /*
             * 3. Simpan anggota.
             *
             * Nama dan NIDN/NIM merupakan snapshot dari
             * data yang diajukan user.
             *
             * Nama jabatan dan program studi juga disimpan
             * sebagai snapshot agar histori surat tidak
             * berubah ketika master data berubah.
             */
            foreach ($anggota as $index => $dataAnggota) {
                $urutan = $index + 1;

                $nama = trim(
                    (string) ($dataAnggota['nama'] ?? '')
                );

                $nidnNim = trim(
                    (string) ($dataAnggota['nidn_nim'] ?? '')
                );

                $jabatanId = (int) (
                    $dataAnggota['jabatan_id'] ?? 0
                );

                $programStudiId = (int) (
                    $dataAnggota['program_studi_id'] ?? 0
                );

                if ($nama === '') {
                    throw new RuntimeException(
                        "Nama anggota ke-{$urutan} wajib diisi."
                    );
                }

                if ($nidnNim === '') {
                    throw new RuntimeException(
                        "NIDN/NIM anggota ke-{$urutan} wajib diisi."
                    );
                }

                if ($jabatanId <= 0) {
                    throw new RuntimeException(
                        "Jabatan anggota ke-{$urutan} wajib dipilih."
                    );
                }

                if ($programStudiId <= 0) {
                    throw new RuntimeException(
                        "Program Studi anggota ke-{$urutan} wajib dipilih."
                    );
                }

                $jabatan = $this->db
                    ->table('jabatan')
                    ->where('id', $jabatanId)
                    ->where('aktif', 1)
                    ->get()
                    ->getRowArray();

                if ($jabatan === null) {
                    throw new RuntimeException(
                        "Jabatan anggota ke-{$urutan} tidak valid."
                    );
                }

                $programStudi = $this->db
                    ->table('program_studi')
                    ->where('id', $programStudiId)
                    ->where('aktif', 1)
                    ->get()
                    ->getRowArray();

                if ($programStudi === null) {
                    throw new RuntimeException(
                        "Program Studi anggota ke-{$urutan} tidak valid."
                    );
                }

                $this->db->table('pengajuan_anggota')->insert([
                    'pengajuan_id'          => $pengajuanId,
                    'urutan'                => $urutan,
                    'nama'                  => $nama,
                    'nidn_nim'              => $nidnNim,
                    'jabatan_id'            => $jabatanId,
                    'jabatan_snapshot'      => $jabatan['nama'],
                    'program_studi_id'      => $programStudiId,
                    'program_studi_snapshot' => $programStudi['nama'],
                    'created_at'            => $now,
                    'updated_at'            => $now,
                ]);
            }

            /*
             * 4. Catat histori pengajuan.
             */
            $this->db->table('pengajuan_logs')->insert([
                'pengajuan_id'   => $pengajuanId,
                'actor_id'       => $userId,
                'aksi'           => 'DIAJUKAN',
                'status_sebelum' => null,
                'status_sesudah' => 'MENUNGGU',
                'komentar'       => null,
                'metadata'       => json_encode([
                    'jenis_surat'    => 'SURAT TUGAS',
                    'jenis_kegiatan' => $jenisKegiatan,
                    'jumlah_anggota' => count($anggota),
                ], JSON_UNESCAPED_UNICODE),
                'created_at'     => $now,
            ]);

            if ($this->db->transStatus() === false) {
                throw new RuntimeException(
                    'Gagal menyimpan pengajuan.'
                );
            }

            $this->db->transCommit();

            return $pengajuanId;
        } catch (\Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }
    }

    /**
     * Validasi tanggal kegiatan.
     */
    private function validateDateRange(
        string $tanggalMulai,
        ?string $tanggalSelesai
    ): void {
        $start = \DateTimeImmutable::createFromFormat(
            'Y-m-d',
            $tanggalMulai
        );

        if (
            $start === false ||
            $start->format('Y-m-d') !== $tanggalMulai
        ) {
            throw new RuntimeException(
                'Tanggal mulai tidak valid.'
            );
        }

        if ($tanggalSelesai === null || $tanggalSelesai === '') {
            return;
        }

        $end = \DateTimeImmutable::createFromFormat(
            'Y-m-d',
            $tanggalSelesai
        );

        if (
            $end === false ||
            $end->format('Y-m-d') !== $tanggalSelesai
        ) {
            throw new RuntimeException(
                'Tanggal selesai tidak valid.'
            );
        }

        if ($end < $start) {
            throw new RuntimeException(
                'Tanggal selesai tidak boleh lebih awal '
                    . 'daripada tanggal mulai.'
            );
        }
    }
}
