<?php

namespace App\Services;

use App\Models\NomorSuratSlotModel;
use CodeIgniter\Database\BaseConnection;
use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;

class NomorSuratService
{
    private NomorSuratSlotModel $slotModel;
    private BaseConnection $db;
    private DateTimeZone $timezone;

    public function __construct()
    {
        $this->slotModel = new NomorSuratSlotModel();
        $this->db = db_connect();
        $this->timezone = new DateTimeZone('Asia/Jakarta');
    }

    /**
     * Membuat 7 slot nomor untuk seluruh tanggal
     * dalam satu tahun.
     *
     * Contoh:
     * 01/01 -> nomor 1-7
     * 02/01 -> nomor 8-14
     * dst.
     *
     * Return:
     * jumlah slot baru yang berhasil dibuat.
     */
    public function initializeYear(int $year): int
    {
        if ($year < 2000 || $year > 2100) {
            throw new RuntimeException('Tahun tidak valid.');
        }

        $start = new DateTimeImmutable(
            sprintf('%04d-01-01', $year),
            $this->timezone
        );

        $end = new DateTimeImmutable(
            sprintf('%04d-12-31', $year),
            $this->timezone
        );

        $existingCount = $this->slotModel
            ->where('tahun', $year)
            ->countAllResults();

        $expectedDays = $start->diff($end)->days + 1;
        $expectedSlots = $expectedDays * 7;

        // Tahun sudah lengkap.
        if ($existingCount === $expectedSlots) {
            return 0;
        }

        $created = 0;
        $current = $start;
        $dayNumber = 1;

        while ($current <= $end) {
            $date = $current->format('Y-m-d');

            $existingSlots = $this->slotModel
                ->where('tahun', $year)
                ->where('tanggal_slot', $date)
                ->countAllResults();

            if ($existingSlots === 0) {
                $firstNumber = (($dayNumber - 1) * 7) + 1;

                $rows = [];

                for ($slot = 1; $slot <= 7; $slot++) {
                    $rows[] = [
                        'tahun'        => $year,
                        'tanggal_slot' => $date,
                        'slot_ke'      => $slot,
                        'nomor_urut'   => $firstNumber + ($slot - 1),
                        'status'       => 'TERSEDIA',
                        'pengajuan_id' => null,
                        'used_at'      => null,
                    ];
                }

                $this->slotModel->insertBatch($rows);

                $created += 7;
            } elseif ($existingSlots !== 7) {
                throw new RuntimeException(
                    "Slot tanggal {$date} tidak lengkap. "
                    . "Ditemukan {$existingSlots} slot."
                );
            }

            $current = $current->modify('+1 day');
            $dayNumber++;
        }

        return $created;
    }

    /**
     * Alokasi nomor untuk pemakaian normal.
     *
     * Method ini membuat transaction sendiri.
     *
     * Cocok untuk:
     * - testing
     * - operasi sederhana
     *
     * Untuk proses besar seperti approval + generate surat,
     * gunakan allocateSlotInTransaction().
     */
    public function allocateSlot(
        string $targetDate,
        int $pengajuanId
    ): array {
        $this->validatePengajuanId($pengajuanId);

        $year = $this->getYearFromDate($targetDate);

        // Pastikan slot tahun tersebut sudah tersedia.
        $this->initializeYear($year);

        $this->db->transBegin();

        try {
            $slot = $this->allocateSlotInTransaction(
                $targetDate,
                $pengajuanId
            );

            if ($this->db->transStatus() === false) {
                throw new RuntimeException(
                    'Transaksi alokasi nomor gagal.'
                );
            }

            $this->db->transCommit();

            return $slot;
        } catch (\Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }
    }

    /**
     * Alokasi nomor ketika caller SUDAH membuka transaction.
     *
     * Method ini TIDAK melakukan:
     * - transBegin()
     * - transCommit()
     * - transRollback()
     *
     * Jadi method ini bisa dipakai nantinya:
     *
     * begin transaction
     *      ↓
     * approve pengajuan
     *      ↓
     * allocateSlotInTransaction()
     *      ↓
     * generate/simpan metadata surat
     *      ↓
     * commit
     */
    public function allocateSlotInTransaction(
        string $targetDate,
        int $pengajuanId
    ): array {
        $this->validatePengajuanId($pengajuanId);

        try {
            $currentDate = new DateTimeImmutable(
                $targetDate,
                $this->timezone
            );
        } catch (\Exception $e) {
            throw new RuntimeException(
                'Tanggal target tidak valid.',
                previous: $e
            );
        }

        $year = (int) $currentDate->format('Y');

        $startOfYear = new DateTimeImmutable(
            sprintf('%04d-01-01', $year),
            $this->timezone
        );

        while ($currentDate >= $startOfYear) {
            $date = $currentDate->format('Y-m-d');

            /**
             * Ambil slot tersedia pertama dan lock baris tersebut.
             *
             * SELECT ... FOR UPDATE hanya aman jika dipanggil
             * di dalam transaction.
             */
            $query = $this->db->query(
                "
                SELECT
                    id,
                    tahun,
                    tanggal_slot,
                    slot_ke,
                    nomor_urut,
                    status,
                    pengajuan_id,
                    used_at
                FROM nomor_surat_slots
                WHERE tahun = ?
                  AND tanggal_slot = ?
                  AND status = 'TERSEDIA'
                ORDER BY slot_ke ASC
                LIMIT 1
                FOR UPDATE
                ",
                [$year, $date]
            );

            $slot = $query->getRowArray();

            if ($slot !== null) {
                $usedAt = (new DateTimeImmutable(
                    'now',
                    $this->timezone
                ))->format('Y-m-d H:i:s');

                $updated = $this->db
                    ->table('nomor_surat_slots')
                    ->where('id', $slot['id'])
                    ->where('status', 'TERSEDIA')
                    ->update([
                        'status'       => 'TERPAKAI',
                        'pengajuan_id' => $pengajuanId,
                        'used_at'      => $usedAt,
                    ]);

                if (!$updated) {
                    throw new RuntimeException(
                        'Slot nomor gagal dikunci.'
                    );
                }

                return [
                    'id'            => $slot['id'],
                    'tahun'         => $slot['tahun'],
                    'tanggal_slot'  => $slot['tanggal_slot'],
                    'slot_ke'       => $slot['slot_ke'],
                    'nomor_urut'    => $slot['nomor_urut'],
                    'status'        => 'TERPAKAI',
                    'pengajuan_id'  => $pengajuanId,
                    'used_at'       => $usedAt,
                ];
            }

            // Semua slot pada tanggal ini penuh.
            // Mundur satu hari.
            $currentDate = $currentDate->modify('-1 day');
        }

        throw new RuntimeException(
            "Tidak tersedia slot nomor surat pada tahun {$year}."
        );
    }

    /**
     * Mendapatkan tahun dari string tanggal.
     */
    private function getYearFromDate(string $date): int
    {
        try {
            $parsedDate = new DateTimeImmutable(
                $date,
                $this->timezone
            );
        } catch (\Exception $e) {
            throw new RuntimeException(
                'Tanggal target tidak valid.',
                previous: $e
            );
        }

        return (int) $parsedDate->format('Y');
    }

    /**
     * Memastikan ID pengajuan valid.
     */
    private function validatePengajuanId(int $pengajuanId): void
    {
        if ($pengajuanId <= 0) {
            throw new RuntimeException(
                'ID pengajuan tidak valid.'
            );
        }
    }
}