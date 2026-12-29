<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;

class ApprovalService
{
    private BaseConnection $db;
    private NomorSuratService $nomorSuratService;
    private DateTimeZone $timezone;

    public function __construct()
    {
        $this->db = db_connect();
        $this->nomorSuratService = new NomorSuratService();
        $this->timezone = new DateTimeZone('Asia/Jakarta');
    }

    /**
     * Menolak pengajuan dengan komentar administrator.
     */
    public function reject(
        int $pengajuanId,
        int $adminId,
        string $komentar
    ): void {
        $komentar = trim($komentar);

        if ($pengajuanId <= 0 || $adminId <= 0) {
            throw new RuntimeException(
                'ID pengajuan atau admin tidak valid.'
            );
        }

        if ($komentar === '') {
            throw new RuntimeException(
                'Komentar penolakan wajib diisi.'
            );
        }

        $this->db->transBegin();

        try {
            $pengajuan = $this->db
                ->query(
                    'SELECT id, status
                     FROM pengajuan
                     WHERE id = ?
                     FOR UPDATE',
                    [$pengajuanId]
                )
                ->getRowArray();

            if ($pengajuan === null) {
                throw new RuntimeException(
                    'Pengajuan tidak ditemukan.'
                );
            }

            if ($pengajuan['status'] !== 'MENUNGGU') {
                throw new RuntimeException(
                    'Pengajuan sudah diproses sebelumnya.'
                );
            }

            $now = $this->now();

            $updated = $this->db
                ->table('pengajuan')
                ->where('id', $pengajuanId)
                ->where('status', 'MENUNGGU')
                ->update([
                    'status'            => 'DITOLAK',
                    'reviewed_at'       => $now,
                    'reviewed_by'       => $adminId,
                    'approved_at'       => null,
                    'rejection_comment' => $komentar,
                    'updated_at'        => $now,
                ]);

            if (
                $updated === false
                || $this->db->transStatus() === false
            ) {
                throw new RuntimeException(
                    'Gagal memperbarui status pengajuan.'
                );
            }

            $inserted = $this->db
                ->table('pengajuan_logs')
                ->insert([
                    'pengajuan_id'   => $pengajuanId,
                    'actor_id'       => $adminId,
                    'aksi'           => 'DITOLAK',
                    'status_sebelum' => 'MENUNGGU',
                    'status_sesudah' => 'DITOLAK',
                    'komentar'       => $komentar,
                    'metadata'       => json_encode(
                        ['pengajuan_id' => $pengajuanId],
                        JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                        | JSON_THROW_ON_ERROR
                    ),
                    'created_at' => $now,
                ]);

            if (
                $inserted === false
                || $this->db->transStatus() === false
            ) {
                throw new RuntimeException(
                    'Gagal menyimpan riwayat penolakan.'
                );
            }

            $this->db->transCommit();

        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    /**
     * Persetujuan Surat Tugas.
     *
     * Tanggal surat tetap mengikuti aturan H-2 dari tanggal
     * mulai kegiatan.
     *
     * Penandatangan:
     * - DEKAN
     * - WAKIL_DEKAN
     */
    public function approveSuratTugas(
        int $pengajuanId,
        int $adminId,
        string $penandatangan = 'DEKAN'
    ): array {
        if ($pengajuanId <= 0 || $adminId <= 0) {
            throw new RuntimeException(
                'ID pengajuan atau admin tidak valid.'
            );
        }

        $penandatangan = strtoupper(
            trim($penandatangan)
        );

        if (!in_array(
            $penandatangan,
            ['DEKAN', 'WAKIL_DEKAN'],
            true
        )) {
            throw new RuntimeException(
                'Pilihan penandatangan Surat Tugas tidak valid.'
            );
        }

        $detail = $this->db
            ->table('pengajuan_surat_tugas')
            ->where('pengajuan_id', $pengajuanId)
            ->get()
            ->getRowArray();

        if ($detail === null) {
            throw new RuntimeException(
                'Detail Surat Tugas tidak ditemukan.'
            );
        }

        $tanggalMulai = (string) $detail['tanggal_mulai'];

        $tanggalMulaiObj = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $tanggalMulai,
            $this->timezone
        );

        if (
            $tanggalMulaiObj === false
            || $tanggalMulaiObj->format('Y-m-d') !== $tanggalMulai
        ) {
            throw new RuntimeException(
                'Tanggal mulai kegiatan tidak valid.'
            );
        }

        $targetDate = $tanggalMulaiObj
            ->modify('-2 days')
            ->format('Y-m-d');

        return $this->approveWithTargetDate(
            $pengajuanId,
            $adminId,
            '06',
            $targetDate,
            false,
            null,
            $penandatangan
        );
    }

    /**
     * Persetujuan Surat Pengantar.
     *
     * Baik Magang Fakultas maupun Magang Mandiri mengikuti
     * tanggal ACC sebagai tanggal surat.
     *
     * Kategori menentukan template dan penggunaan periode/timeline.
     */
    public function approveSuratPengantar(
        int $pengajuanId,
        int $adminId
    ): array {
        if ($pengajuanId <= 0 || $adminId <= 0) {
            throw new RuntimeException(
                'ID pengajuan atau admin tidak valid.'
            );
        }

        $approvalTimestamp = $this->now();
        $approvalDate = substr($approvalTimestamp, 0, 10);

        return $this->approveWithTargetDate(
            $pengajuanId,
            $adminId,
            '03',
            $approvalDate,
            true,
            $approvalTimestamp
        );
    }

    /**
     * Proses persetujuan bersama.
     */
    private function approveWithTargetDate(
        int $pengajuanId,
        int $adminId,
        string $expectedCode,
        string $targetDate,
        bool $mustUseTargetDate,
        ?string $approvalTimestamp,
        ?string $penandatangan = null
    ): array {
        if ($pengajuanId <= 0 || $adminId <= 0) {
            throw new RuntimeException(
                'ID pengajuan atau admin tidak valid.'
            );
        }

        $targetDateObj = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $targetDate,
            $this->timezone
        );

        if (
            $targetDateObj === false
            || $targetDateObj->format('Y-m-d') !== $targetDate
        ) {
            throw new RuntimeException(
                'Tanggal target surat tidak valid.'
            );
        }

        $targetYear = (int) $targetDateObj->format('Y');

        /*
         * Pastikan slot nomor untuk tahun target tersedia.
         */
        $this->nomorSuratService->initializeYear($targetYear);

        $this->db->transBegin();

        try {
            /*
             * Kunci pengajuan untuk mencegah persetujuan ganda.
             */
            $pengajuan = $this->db
                ->query(
                    'SELECT
                        p.*,
                        js.kode AS jenis_surat_kode,
                        js.nama AS jenis_surat_nama
                     FROM pengajuan p
                     INNER JOIN jenis_surat js
                        ON js.id = p.jenis_surat_id
                     WHERE p.id = ?
                     FOR UPDATE',
                    [$pengajuanId]
                )
                ->getRowArray();

            if ($pengajuan === null) {
                throw new RuntimeException(
                    'Pengajuan tidak ditemukan.'
                );
            }

            if ($pengajuan['status'] !== 'MENUNGGU') {
                throw new RuntimeException(
                    'Pengajuan sudah diproses sebelumnya.'
                );
            }

            if (
                (string) $pengajuan['jenis_surat_kode']
                !== $expectedCode
            ) {
                throw new RuntimeException(
                    'Jenis surat tidak sesuai dengan proses persetujuan.'
                );
            }

            /*
             * Cegah pembuatan arsip surat ganda.
             */
            $existingSurat = $this->db
                ->table('surat')
                ->where('pengajuan_id', $pengajuanId)
                ->get()
                ->getRowArray();

            if ($existingSurat !== null) {
                throw new RuntimeException(
                    'Arsip surat untuk pengajuan ini sudah ada.'
                );
            }

            /*
             * Kategori hanya berlaku pada kode Surat Pengantar 03.
             */
            $kategoriPengantar = null;

            if ($expectedCode === '03') {
                $kategoriPengantar = strtoupper(
                    trim((string) (
                        $pengajuan['kategori_pengantar']
                        ?? 'MAGANG_FAKULTAS'
                    ))
                );

                if (!in_array(
                    $kategoriPengantar,
                    ['MAGANG_FAKULTAS', 'MAGANG_MANDIRI'],
                    true
                )) {
                    throw new RuntimeException(
                        'Kategori Surat Pengantar tidak valid.'
                    );
                }
            }

            /*
             * Penandatangan hanya boleh digunakan untuk Surat Tugas.
             */
            if ($expectedCode === '06') {
                if (!in_array(
                    $penandatangan,
                    ['DEKAN', 'WAKIL_DEKAN'],
                    true
                )) {
                    throw new RuntimeException(
                        'Penandatangan Surat Tugas tidak valid.'
                    );
                }
            } else {
                $penandatangan = null;
            }

            $detail = [];
            $detailSuratPengantar = null;

            /*
             * DETAIL SURAT TUGAS
             */
            if ($expectedCode === '06') {
                $detail = $this->db
                    ->table('pengajuan_surat_tugas')
                    ->where('pengajuan_id', $pengajuanId)
                    ->get()
                    ->getRowArray();

                if ($detail === null) {
                    throw new RuntimeException(
                        'Detail Surat Tugas tidak ditemukan.'
                    );
                }

            } else {
                /*
                 * DETAIL SURAT PENGANTAR
                 *
                 * LEFT JOIN periode agar Mandiri tanpa periode
                 * tetap dapat diproses.
                 */
                $detailSuratPengantar = $this->db
                    ->table('pengajuan_surat_pengantar psp')
                    ->select(
                        'psp.*,
                         pm.semester,
                         pm.tahun_mulai,
                         pm.tahun_selesai,
                         mm.nama_mitra,
                         mm.alamat AS alamat_mitra'
                    )
                    ->join(
                        'periode_magang pm',
                        'pm.id = psp.periode_id',
                        'left'
                    )
                    ->join(
                        'mitra_magang mm',
                        'mm.id = psp.mitra_id',
                        'inner'
                    )
                    ->where('psp.pengajuan_id', $pengajuanId)
                    ->get()
                    ->getRowArray();

                if ($detailSuratPengantar === null) {
                    throw new RuntimeException(
                        'Detail Surat Pengantar atau mitra tidak ditemukan.'
                    );
                }

                if (
                    $kategoriPengantar === 'MAGANG_FAKULTAS'
                    && (int) (
                        $detailSuratPengantar['periode_id'] ?? 0
                    ) <= 0
                ) {
                    throw new RuntimeException(
                        'Magang Fakultas wajib memiliki periode magang.'
                    );
                }

                if ($kategoriPengantar === 'MAGANG_MANDIRI') {
                    /*
                     * Mandiri tidak memakai periode/timeline.
                     * Tanggal pelaksanaan diambil dari detail pengajuan.
                     */
                    $tanggalMulai = (string) (
                        $detailSuratPengantar['tanggal_mulai'] ?? ''
                    );

                    $tanggalSelesai = (string) (
                        $detailSuratPengantar['tanggal_selesai'] ?? ''
                    );

                    if (
                        $tanggalMulai === ''
                        || $tanggalSelesai === ''
                    ) {
                        throw new RuntimeException(
                            'Tanggal mulai dan selesai Magang Mandiri '
                            . 'belum tersedia.'
                        );
                    }

                    $this->validateDateRange(
                        $tanggalMulai,
                        $tanggalSelesai
                    );

                    $detailSuratPengantar['semester'] = '';
                    $detailSuratPengantar['tahun_mulai'] = '';
                    $detailSuratPengantar['tahun_selesai'] = '';
                }

                $detail = [
                    'tujuan_kegiatan' =>
                        'Pengantar Kegiatan '
                        . (
                            $kategoriPengantar === 'MAGANG_MANDIRI'
                                ? 'Magang Mandiri'
                                : 'Magang Fakultas'
                        ),

                    'tempat_pelaksanaan' =>
                        (string) $detailSuratPengantar['nama_mitra'],

                    /*
                     * Tanggal pelaksanaan Mandiri masuk ke snapshot.
                     * Fakultas tetap memakai timeline yang lama.
                     */
                    'tanggal_mulai' =>
                        $kategoriPengantar === 'MAGANG_MANDIRI'
                            ? $detailSuratPengantar['tanggal_mulai']
                            : '',

                    'tanggal_selesai' =>
                        $kategoriPengantar === 'MAGANG_MANDIRI'
                            ? $detailSuratPengantar['tanggal_selesai']
                            : '',
                ];
            }

            /*
             * PILIH TEMPLATE
             *
             * Surat Tugas:
             * Template dipilih berdasarkan jenis kegiatan
             * dan penandatangan.
             *
             * Surat Pengantar:
             * Template dipilih berdasarkan kategori.
             */
            $templateBuilder = $this->db
                ->table('template_surat t')
                ->select(
                    't.*,
                     js.kode AS jenis_surat_kode,
                     js.nama AS jenis_surat_nama'
                )
                ->join(
                    'jenis_surat js',
                    'js.id = t.jenis_surat_id'
                )
                ->where('js.kode', $expectedCode)
                ->where(
                    't.jenis_kegiatan',
                    $pengajuan['jenis_kegiatan']
                )
                ->where('t.aktif', 1);

            if ($expectedCode === '03') {
                $templateBuilder->where(
                    't.kategori_pengantar',
                    $kategoriPengantar
                );
            }

            if ($expectedCode === '06') {
                $templateBuilder->where(
                    't.penandatangan',
                    $penandatangan
                );
            }

            $template = $templateBuilder
                ->orderBy('t.versi', 'DESC')
                ->get()
                ->getRowArray();

            if ($template === null) {
                if ($expectedCode === '06') {
                    $penandatanganLabel = (
                        $penandatangan === 'WAKIL_DEKAN'
                            ? 'Wakil Dekan'
                            : 'Dekan'
                    );

                    throw new RuntimeException(
                        'Template Surat Tugas '
                        . $pengajuan['jenis_kegiatan']
                        . ' dengan penandatangan '
                        . $penandatanganLabel
                        . ' belum tersedia atau belum aktif. '
                        . 'Daftarkan template terlebih dahulu.'
                    );
                }

                $kategoriLabel = match ($kategoriPengantar) {
                    'MAGANG_MANDIRI' => 'Magang Mandiri',
                    'MAGANG_FAKULTAS' => 'Magang Fakultas',
                    default => 'Surat Pengantar',
                };

                throw new RuntimeException(
                    'Template aktif untuk '
                    . $kategoriLabel
                    . ' dan jenis kegiatan '
                    . $pengajuan['jenis_kegiatan']
                    . ' tidak ditemukan. Daftarkan dan aktifkan template '
                    . 'yang sesuai sebelum menyetujui pengajuan.'
                );
            }

            /*
             * Pastikan template yang dipilih benar-benar sesuai
             * dengan jenis kegiatan dan penandatangan.
             */
            if (
                $expectedCode === '06'
                && strtoupper(
                    (string) $template['penandatangan']
                ) !== $penandatangan
            ) {
                throw new RuntimeException(
                    'Penandatangan pada template tidak sesuai.'
                );
            }

            /*
             * ANGGOTA DAN PEMOHON
             */
            $anggota = $this->db
                ->table('pengajuan_anggota')
                ->where('pengajuan_id', $pengajuanId)
                ->orderBy('urutan', 'ASC')
                ->get()
                ->getResultArray();

            if (empty($anggota)) {
                throw new RuntimeException(
                    'Data anggota pengajuan tidak ditemukan.'
                );
            }

            $pemohon = $this->db
                ->table('users')
                ->where('id', $pengajuan['user_id'])
                ->get()
                ->getRowArray();

            if ($pemohon === null) {
                throw new RuntimeException(
                    'Data pemohon tidak ditemukan.'
                );
            }

            /*
             * ALOKASI NOMOR
             *
             * Surat Pengantar memakai tanggal ACC.
             * Surat Tugas memakai target H-2.
             */
            $slot = $this->nomorSuratService
                ->allocateSlotInTransaction(
                    $targetDate,
                    $pengajuanId
                );

            $tanggalSurat = (string) $slot['tanggal_slot'];

            if (
                $mustUseTargetDate
                && $tanggalSurat !== $targetDate
            ) {
                throw new RuntimeException(
                    'Slot nomor surat untuk tanggal ACC '
                    . $targetDate
                    . ' sudah penuh. Pengajuan belum disetujui. '
                    . 'Periksa alokasi nomor surat.'
                );
            }

            $tanggalSuratObj = new DateTimeImmutable(
                $tanggalSurat,
                $this->timezone
            );

            $nomorUrut = (int) $slot['nomor_urut'];

            $nomorSurat = sprintf(
                '%d/AMIKOMPWT/FIK/%s/%s/%s',
                $nomorUrut,
                $expectedCode,
                $this->bulanRomawi(
                    (int) $tanggalSuratObj->format('n')
                ),
                $tanggalSuratObj->format('Y')
            );

            $now = $approvalTimestamp ?? $this->now();

            if (
                $mustUseTargetDate
                && substr($now, 0, 10) !== $targetDate
            ) {
                throw new RuntimeException(
                    'Tanggal berubah saat proses persetujuan. '
                    . 'Silakan ulangi persetujuan.'
                );
            }

            /*
             * SNAPSHOT ANGGOTA
             */
            $anggotaSnapshot = array_map(
                static function (array $item): array {
                    return [
                        'urutan' => $item['urutan'],
                        'nama' => $item['nama'],
                        'nidn_nim' => $item['nidn_nim'],
                        'jabatan' => $item['jabatan_snapshot'] ?? '',
                        'program_studi' =>
                            $item['program_studi_snapshot'] ?? '',
                    ];
                },
                $anggota
            );

            /*
             * SNAPSHOT UTAMA
             */
            $snapshot = [
                'pemohon' => [
                    'id' => $pemohon['id'],
                    'name' => $pemohon['name'],
                    'email' => $pemohon['email'],
                ],

                'pengajuan' => [
                    'id' => $pengajuan['id'],
                    'jenis_surat' => $pengajuan['jenis_surat_nama'],
                    'jenis_surat_kode' => $expectedCode,
                    'jenis_kegiatan' => $pengajuan['jenis_kegiatan'],
                ],

                'anggota' => $anggotaSnapshot,

                'kegiatan' => [
                    'tujuan' => $detail['tujuan_kegiatan'] ?? '',
                    'tempat' => $detail['tempat_pelaksanaan'] ?? '',
                    'tanggal_mulai' => $detail['tanggal_mulai'] ?? '',
                    'tanggal_selesai' => $detail['tanggal_selesai'] ?? '',
                ],

                'nomor' => [
                    'nomor_surat' => $nomorSurat,
                    'nomor_urut' => $nomorUrut,
                    'tanggal_surat' => $tanggalSurat,
                    'slot_ke' => $slot['slot_ke'],
                    'target_date' => $targetDate,
                ],

                'template' => [
                    'id' => $template['id'],
                    'nama_template' => $template['nama_template'],
                    'versi' => $template['versi'],
                    'file_path' => $template['file_path'],
                    'penandatangan' => $penandatangan,
                ],
            ];

            /*
             * SNAPSHOT PENANDATANGAN KHUSUS SURAT TUGAS.
             */
            if ($expectedCode === '06') {
                $snapshot['penandatangan'] = $penandatangan;
            }

            /*
             * SNAPSHOT KHUSUS SURAT PENGANTAR.
             */
            if ($expectedCode === '03') {
                $snapshot['pengajuan']['kategori_pengantar'] =
                    $kategoriPengantar;

                $snapshot['surat_pengantar'] = [
                    'kategori_pengantar' => $kategoriPengantar,
                    'periode_id' =>
                        $detailSuratPengantar['periode_id'] ?? null,
                    'semester' =>
                        $detailSuratPengantar['semester'] ?? '',
                    'tahun_mulai' =>
                        $detailSuratPengantar['tahun_mulai'] ?? '',
                    'tahun_selesai' =>
                        $detailSuratPengantar['tahun_selesai'] ?? '',
                    'mitra_id' => $detailSuratPengantar['mitra_id'],
                    'nama_mitra' => $detailSuratPengantar['nama_mitra'],
                    'alamat_mitra' => $detailSuratPengantar['alamat_mitra'],
                    'tanggal_mulai' =>
                        $detailSuratPengantar['tanggal_mulai'] ?? null,
                    'tanggal_selesai' =>
                        $detailSuratPengantar['tanggal_selesai'] ?? null,
                ];
            }

            /*
             * BUAT ARSIP SURAT
             */
            $inserted = $this->db
                ->table('surat')
                ->insert([
                    'pengajuan_id' => $pengajuanId,
                    'nomor_slot_id' => $slot['id'],
                    'template_id' => $template['id'],
                    'nomor_surat' => $nomorSurat,
                    'tanggal_surat' => $tanggalSurat,
                    'docx_path' => null,
                    'pdf_path' => null,
                    'data_snapshot' => json_encode(
                        $snapshot,
                        JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                        | JSON_THROW_ON_ERROR
                    ),
                    'generated_at' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

            if ($inserted === false) {
                throw new RuntimeException(
                    'Gagal membuat arsip surat.'
                );
            }

            $suratId = (int) $this->db->insertID();

            if ($suratId <= 0) {
                throw new RuntimeException(
                    'ID arsip surat tidak berhasil dibuat.'
                );
            }

            /*
             * UPDATE STATUS PENGAJUAN
             */
            $updated = $this->db
                ->table('pengajuan')
                ->where('id', $pengajuanId)
                ->where('status', 'MENUNGGU')
                ->update([
                    'status' => 'DISETUJUI',
                    'reviewed_at' => $now,
                    'reviewed_by' => $adminId,
                    'approved_at' => $now,
                    'rejection_comment' => null,
                    'updated_at' => $now,
                ]);

            if (
                $updated === false
                || $this->db->transStatus() === false
            ) {
                throw new RuntimeException(
                    'Gagal memperbarui status pengajuan.'
                );
            }

            /*
             * CATAT RIWAYAT PERSETUJUAN
             */
            $logMetadata = [
                'surat_id' => $suratId,
                'nomor_surat' => $nomorSurat,
                'nomor_slot_id' => $slot['id'],
                'jenis_surat_kode' => $expectedCode,
                'kategori_pengantar' => $kategoriPengantar,
                'tanggal_target' => $targetDate,
                'tanggal_surat' => $tanggalSurat,
                'template_id' => $template['id'],
                'penandatangan' => $penandatangan,
            ];

            $inserted = $this->db
                ->table('pengajuan_logs')
                ->insert([
                    'pengajuan_id' => $pengajuanId,
                    'actor_id' => $adminId,
                    'aksi' => 'DISETUJUI',
                    'status_sebelum' => 'MENUNGGU',
                    'status_sesudah' => 'DISETUJUI',
                    'komentar' => null,
                    'metadata' => json_encode(
                        $logMetadata,
                        JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                        | JSON_THROW_ON_ERROR
                    ),
                    'created_at' => $now,
                ]);

            if (
                $inserted === false
                || $this->db->transStatus() === false
            ) {
                throw new RuntimeException(
                    'Gagal mencatat riwayat persetujuan.'
                );
            }

            $this->db->transCommit();

            return [
                'surat_id' => $suratId,
                'nomor_surat' => $nomorSurat,
                'tanggal_surat' => $tanggalSurat,
                'target_date' => $targetDate,
                'nomor_slot_id' => $slot['id'],
                'template_id' => $template['id'],
                'kategori_pengantar' => $kategoriPengantar,
                'penandatangan' => $penandatangan,
            ];

        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    /**
     * Validasi rentang tanggal pelaksanaan Mandiri.
     */
    private function validateDateRange(
        string $tanggalMulai,
        string $tanggalSelesai
    ): void {
        $mulai = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $tanggalMulai,
            $this->timezone
        );

        $selesai = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $tanggalSelesai,
            $this->timezone
        );

        if (
            $mulai === false
            || $selesai === false
            || $mulai->format('Y-m-d') !== $tanggalMulai
            || $selesai->format('Y-m-d') !== $tanggalSelesai
        ) {
            throw new RuntimeException(
                'Tanggal pelaksanaan Magang Mandiri tidak valid.'
            );
        }

        if ($selesai < $mulai) {
            throw new RuntimeException(
                'Tanggal selesai magang tidak boleh sebelum tanggal mulai.'
            );
        }
    }

    /**
     * Mengubah angka bulan menjadi Romawi.
     */
    private function bulanRomawi(int $bulan): string
    {
        $daftarBulan = [
            1 => 'I',
            2 => 'II',
            3 => 'III',
            4 => 'IV',
            5 => 'V',
            6 => 'VI',
            7 => 'VII',
            8 => 'VIII',
            9 => 'IX',
            10 => 'X',
            11 => 'XI',
            12 => 'XII',
        ];

        if (!isset($daftarBulan[$bulan])) {
            throw new RuntimeException(
                'Bulan nomor surat tidak valid.'
            );
        }

        return $daftarBulan[$bulan];
    }

    /**
     * Waktu sistem dalam zona waktu Asia/Jakarta.
     */
    private function now(): string
    {
        return (new DateTimeImmutable(
            'now',
            $this->timezone
        ))->format('Y-m-d H:i:s');
    }
}