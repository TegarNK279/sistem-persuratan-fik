<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;

class SuratPengantarService
{
    private BaseConnection $db;
    private DateTimeZone $timezone;

    public function __construct()
    {
        $this->db = db_connect();
        $this->timezone = new DateTimeZone('Asia/Jakarta');
    }

    /**
     * Menyimpan Surat Pengantar Magang Fakultas atau Mandiri.
     *
     * MAGANG_FAKULTAS:
     * - Periode wajib.
     * - Timeline tetap dikelola melalui periode.
     * - Template dan alur lama dipertahankan.
     *
     * MAGANG_MANDIRI:
     * - Periode dan timeline tidak digunakan.
     * - Tanggal pelaksanaan disimpan langsung pada detail pengajuan.
     * - Template dokumen ditentukan saat proses persetujuan.
     */
    public function submit(
        int $userId,
        string $kategoriPengantar,
        string $jenisKegiatan,
        ?int $periodeId,
        int $mitraId,
        ?string $tanggalMulai,
        ?string $tanggalSelesai,
        array $anggota,
        string $buktiKegiatanUrl
    ): int {
        $kategoriPengantar = strtoupper(trim($kategoriPengantar));
        $jenisKegiatan = strtoupper(trim($jenisKegiatan));
        $buktiKegiatanUrl = trim($buktiKegiatanUrl);

        /*
         * 1. Validasi pengguna dan kategori.
         */
        if ($userId <= 0) {
            throw new RuntimeException('User tidak valid.');
        }

        if (!in_array(
            $kategoriPengantar,
            ['MAGANG_FAKULTAS', 'MAGANG_MANDIRI'],
            true
        )) {
            throw new RuntimeException(
                'Pilih kategori Surat Pengantar yang valid.'
            );
        }

        if (!in_array(
            $jenisKegiatan,
            ['INDIVIDU', 'KELOMPOK'],
            true
        )) {
            throw new RuntimeException(
                'Jenis kegiatan harus INDIVIDU atau KELOMPOK.'
            );
        }

        /*
         * 2. Aturan periode dan tanggal pelaksanaan.
         */
        if ($kategoriPengantar === 'MAGANG_FAKULTAS') {
            if ($periodeId === null || $periodeId <= 0) {
                throw new RuntimeException(
                    'Periode magang wajib dipilih untuk Magang Fakultas.'
                );
            }

            $periode = $this->db
                ->table('periode_magang')
                ->where('id', $periodeId)
                ->where('aktif', 1)
                ->get()
                ->getRowArray();

            if ($periode === null) {
                throw new RuntimeException(
                    'Periode magang tidak ditemukan atau sudah nonaktif.'
                );
            }

            /*
             * Magang Fakultas tetap memakai timeline yang sudah ada.
             * Tanggal Mandiri tidak menggantikan timeline Fakultas.
             */
            $tanggalMulai = null;
            $tanggalSelesai = null;

        } else {
            /*
             * Magang Mandiri tidak boleh bergantung pada periode.
             */
            $periodeId = null;

            $tanggalMulai = $this->validateDate(
                $tanggalMulai,
                'Tanggal mulai magang'
            );

            $tanggalSelesai = $this->validateDate(
                $tanggalSelesai,
                'Tanggal selesai magang'
            );

            if ($tanggalSelesai < $tanggalMulai) {
                throw new RuntimeException(
                    'Tanggal selesai magang tidak boleh sebelum tanggal mulai.'
                );
            }
        }

        /*
         * 3. Validasi master mitra yang sama untuk kedua kategori.
         */
        if ($mitraId <= 0) {
            throw new RuntimeException(
                'Mitra magang wajib dipilih.'
            );
        }

        $mitra = $this->db
            ->table('mitra_magang')
            ->where('id', $mitraId)
            ->where('aktif', 1)
            ->get()
            ->getRowArray();

        if ($mitra === null) {
            throw new RuntimeException(
                'Mitra magang tidak ditemukan atau sudah nonaktif.'
            );
        }

        /*
         * 4. Validasi URL bukti kegiatan.
         */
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

        $scheme = strtolower(
            (string) parse_url(
                $buktiKegiatanUrl,
                PHP_URL_SCHEME
            )
        );

        if (!in_array($scheme, ['http', 'https'], true)) {
            throw new RuntimeException(
                'Link bukti kegiatan harus menggunakan HTTP atau HTTPS.'
            );
        }

        /*
         * 5. Validasi jumlah anggota.
         */
        if (
            $jenisKegiatan === 'INDIVIDU'
            && count($anggota) !== 1
        ) {
            throw new RuntimeException(
                'Pengajuan individu harus memiliki tepat satu anggota.'
            );
        }

        if (
            $jenisKegiatan === 'KELOMPOK'
            && count($anggota) < 2
        ) {
            throw new RuntimeException(
                'Pengajuan kelompok harus memiliki minimal dua anggota.'
            );
        }

        /*
         * 6. Pastikan jenis Surat Pengantar kode 03 aktif.
         *
         * Kode tetap sama untuk Magang Fakultas dan Mandiri.
         */
        $jenisSurat = $this->db
            ->table('jenis_surat')
            ->where('kode', '03')
            ->where('aktif', 1)
            ->get()
            ->getRowArray();

        if ($jenisSurat === null) {
            throw new RuntimeException(
                'Jenis Surat Pengantar kode 03 tidak ditemukan.'
            );
        }

        $now = (new DateTimeImmutable(
            'now',
            $this->timezone
        ))->format('Y-m-d H:i:s');

        /*
         * 7. Simpan seluruh data dalam satu transaksi.
         */
        $this->db->transBegin();

        try {
            $inserted = $this->db
                ->table('pengajuan')
                ->insert([
                    'user_id'            => $userId,
                    'jenis_surat_id'     => $jenisSurat['id'],
                    'jenis_kegiatan'     => $jenisKegiatan,
                    'kategori_pengantar' => $kategoriPengantar,
                    'bukti_kegiatan_url' => $buktiKegiatanUrl,
                    'status'             => 'MENUNGGU',
                    'submitted_at'       => $now,
                    'reviewed_at'        => null,
                    'reviewed_by'        => null,
                    'approved_at'        => null,
                    'rejection_comment'  => null,
                    'created_at'         => $now,
                    'updated_at'         => $now,
                ]);

            if ($inserted === false) {
                throw new RuntimeException(
                    'Gagal membuat pengajuan Surat Pengantar.'
                );
            }

            $pengajuanId = (int) $this->db->insertID();

            if ($pengajuanId <= 0) {
                throw new RuntimeException(
                    'ID pengajuan Surat Pengantar tidak berhasil dibuat.'
                );
            }

            /*
             * 8. Simpan detail pengajuan.
             *
             * Kolom tanggal_mulai/tanggal_selesai dan periode_id
             * harus tersedia setelah migration dijalankan.
             */
            $inserted = $this->db
                ->table('pengajuan_surat_pengantar')
                ->insert([
                    'pengajuan_id'  => $pengajuanId,
                    'periode_id'    => $periodeId,
                    'mitra_id'      => $mitraId,
                    'tanggal_mulai' => $tanggalMulai,
                    'tanggal_selesai' => $tanggalSelesai,
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ]);

            if ($inserted === false) {
                throw new RuntimeException(
                    'Gagal menyimpan detail Surat Pengantar.'
                );
            }

            /*
             * 9. Validasi dan simpan data anggota.
             */
            foreach (array_values($anggota) as $index => $dataAnggota) {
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

                if (mb_strlen($nama) > 200) {
                    throw new RuntimeException(
                        "Nama anggota ke-{$urutan} maksimal 200 karakter."
                    );
                }

                if ($nidnNim === '') {
                    throw new RuntimeException(
                        "NIDN/NIM anggota ke-{$urutan} wajib diisi."
                    );
                }

                if (mb_strlen($nidnNim) > 50) {
                    throw new RuntimeException(
                        "NIDN/NIM anggota ke-{$urutan} maksimal 50 karakter."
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

                $inserted = $this->db
                    ->table('pengajuan_anggota')
                    ->insert([
                        'pengajuan_id'           => $pengajuanId,
                        'urutan'                 => $urutan,
                        'nama'                   => $nama,
                        'nidn_nim'               => $nidnNim,
                        'jabatan_id'             => $jabatanId,
                        'jabatan_snapshot'       => $jabatan['nama'],
                        'program_studi_id'       => $programStudiId,
                        'program_studi_snapshot' => $programStudi['nama'],
                        'created_at'             => $now,
                        'updated_at'             => $now,
                    ]);

                if ($inserted === false) {
                    throw new RuntimeException(
                        "Gagal menyimpan anggota ke-{$urutan}."
                    );
                }
            }

            /*
             * 10. Catat audit log.
             */
            $metadata = [
                'jenis_surat'        => 'SURAT PENGANTAR',
                'jenis_surat_kode'   => '03',
                'kategori_pengantar' => $kategoriPengantar,
                'jenis_kegiatan'     => $jenisKegiatan,
                'periode_id'         => $periodeId,
                'mitra_id'           => $mitraId,
                'tanggal_mulai'      => $tanggalMulai,
                'tanggal_selesai'    => $tanggalSelesai,
                'jumlah_anggota'     => count($anggota),
            ];

            $inserted = $this->db
                ->table('pengajuan_logs')
                ->insert([
                    'pengajuan_id'   => $pengajuanId,
                    'actor_id'       => $userId,
                    'aksi'           => 'DIAJUKAN',
                    'status_sebelum' => null,
                    'status_sesudah' => 'MENUNGGU',
                    'komentar'       => null,
                    'metadata'       => json_encode(
                        $metadata,
                        JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                        | JSON_THROW_ON_ERROR
                    ),
                    'created_at' => $now,
                ]);

            if ($inserted === false) {
                throw new RuntimeException(
                    'Gagal mencatat riwayat pengajuan.'
                );
            }

            if ($this->db->transStatus() === false) {
                throw new RuntimeException(
                    'Transaksi pengajuan Surat Pengantar gagal.'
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
     * Validasi tanggal format Y-m-d.
     */
    private function validateDate(
        ?string $value,
        string $label
    ): string {
        $value = trim((string) $value);

        if ($value === '') {
            throw new RuntimeException(
                $label . ' wajib diisi untuk Magang Mandiri.'
            );
        }

        $date = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $value,
            $this->timezone
        );

        $errors = DateTimeImmutable::getLastErrors();

        if (
            $date === false
            || $date->format('Y-m-d') !== $value
            || (
                is_array($errors)
                && (
                    $errors['warning_count'] > 0
                    || $errors['error_count'] > 0
                )
            )
        ) {
            throw new RuntimeException(
                $label . ' tidak valid.'
            );
        }

        return $date->format('Y-m-d');
    }
}
