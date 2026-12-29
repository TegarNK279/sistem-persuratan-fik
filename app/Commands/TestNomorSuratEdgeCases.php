<?php

namespace App\Commands;

use App\Services\NomorSuratService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class TestNomorSuratEdgeCases extends BaseCommand
{
    protected $group       = 'Surat';
    protected $name        = 'nomor:test-edge';
    protected $description = 'Menguji edge case mesin nomor surat.';
    protected $usage       = 'nomor:test-edge';

    private int $testYear = 2099;

    public function run(array $params)
    {
        $db = db_connect();
        $service = new NomorSuratService();

        $createdUserId = null;
        $createdPengajuanIds = [];

        try {
            CLI::write('=== EDGE CASE TEST NOMOR SURAT ===', 'yellow');
            CLI::newLine();

            /*
             * Pastikan tahun testing belum pernah dipakai.
             */
            $existingSlots = $db
                ->table('nomor_surat_slots')
                ->where('tahun', $this->testYear)
                ->countAllResults();

            if ($existingSlots > 0) {
                throw new \RuntimeException(
                    "Tahun testing {$this->testYear} sudah memiliki slot. "
                    . "Testing dihentikan agar data tidak terganggu."
                );
            }

            /*
             * Inisialisasi tahun testing.
             */
            $created = $service->initializeYear($this->testYear);

            CLI::write(
                "Slot tahun {$this->testYear}: {$created}",
                'green'
            );

            /*
             * Buat user dummy.
             */
            $email = 'test.edge.' . date('YmdHis') . '@example.local';

            $db->table('users')->insert([
                'name'       => 'TEST EDGE NOMOR',
                'email'      => $email,
                'role'       => 'USER',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

            $createdUserId = $db->insertID();

            /*
             * Buat 22 pengajuan dummy.
             *
             * 7  -> memenuhi tanggal target
             * 7  -> memenuhi tanggal sebelumnya
             * 1  -> test fallback berikutnya
             * sisanya untuk test tambahan
             */
            for ($i = 1; $i <= 22; $i++) {
                $db->table('pengajuan')->insert([
                    'user_id'        => $createdUserId,
                    'jenis_surat_id' => 1,
                    'jenis_kegiatan' => 'INDIVIDU',
                    'status'         => 'MENUNGGU',
                    'submitted_at'   => date('Y-m-d H:i:s'),
                    'created_at'     => date('Y-m-d H:i:s'),
                    'updated_at'     => date('Y-m-d H:i:s'),
                ]);

                $id = $db->insertID();

                if (!$id) {
                    throw new \RuntimeException(
                        "Gagal membuat pengajuan dummy ke-{$i}."
                    );
                }

                $createdPengajuanIds[] = $id;
            }

            CLI::write(
                '22 pengajuan dummy berhasil dibuat.',
                'green'
            );

            CLI::newLine();

            /*
             * TEST A
             * 01/01/2099 kosong.
             */
            CLI::write(
                'TEST A: Alokasi pada 01/01/2099.',
                'cyan'
            );

            $slotA = $service->allocateSlot(
                '2099-01-01',
                $createdPengajuanIds[0]
            );

            if ($slotA['tanggal_slot'] !== '2099-01-01') {
                throw new \RuntimeException(
                    'TEST A gagal: slot tidak diambil dari 01/01/2099.'
                );
            }

            if ((int) $slotA['nomor_urut'] !== 1) {
                throw new \RuntimeException(
                    'TEST A gagal: nomor pertama bukan 1.'
                );
            }

            CLI::write(
                'Berhasil → 01/01/2099, nomor 1.',
                'green'
            );

            /*
             * Reset supaya test berikutnya benar-benar dimulai
             * dari keadaan kosong.
             */
            $db->table('nomor_surat_slots')
                ->where('id', $slotA['id'])
                ->update([
                    'status'       => 'TERSEDIA',
                    'pengajuan_id' => null,
                    'used_at'      => null,
                ]);

            CLI::newLine();

            /*
             * TEST B
             * Penuhi seluruh slot tanggal target.
             */
            CLI::write(
                'TEST B: Memenuhi 7 slot pada 03/01/2099.',
                'cyan'
            );

            for ($i = 0; $i < 7; $i++) {
                $service->allocateSlot(
                    '2099-01-03',
                    $createdPengajuanIds[$i]
                );
            }

            $targetUsed = $db
                ->table('nomor_surat_slots')
                ->where('tanggal_slot', '2099-01-03')
                ->where('status', 'TERPAKAI')
                ->countAllResults();

            if ($targetUsed !== 7) {
                throw new \RuntimeException(
                    "TEST B gagal: ditemukan {$targetUsed} slot terpakai."
                );
            }

            /*
             * Panggilan ke-8 dari 03/01 harus fallback
             * ke 02/01.
             */
            $fallbackOne = $service->allocateSlot(
                '2099-01-03',
                $createdPengajuanIds[7]
            );

            if ($fallbackOne['tanggal_slot'] !== '2099-01-02') {
                throw new \RuntimeException(
                    'TEST B gagal: fallback tidak menuju 02/01/2099.'
                );
            }

            CLI::write(
                'Berhasil → 03/01 penuh, fallback ke 02/01.',
                'green'
            );

            /*
             * TEST C
             * Penuhi sisa 6 slot tanggal 02/01.
             */
            CLI::write(
                'TEST C: Memenuhi tanggal 02/01/2099.',
                'cyan'
            );

            for ($i = 0; $i < 6; $i++) {
                $service->allocateSlot(
                    '2099-01-03',
                    $createdPengajuanIds[8 + $i]
                );
            }

            /*
             * Sekarang 03/01 dan 02/01 sudah penuh.
             * Pengajuan berikutnya harus masuk 01/01.
             */
            $fallbackTwo = $service->allocateSlot(
                '2099-01-03',
                $createdPengajuanIds[14]
            );

            if ($fallbackTwo['tanggal_slot'] !== '2099-01-01') {
                throw new \RuntimeException(
                    'TEST C gagal: fallback tidak menuju 01/01/2099.'
                );
            }

            CLI::write(
                'Berhasil → dua tanggal penuh, fallback ke 01/01.',
                'green'
            );

            /*
             * TEST D
             * Uji batas tahun.
             *
             * Kita isi 6 slot tersisa pada 01/01.
             * Setelah itu 01/01 juga penuh.
             */
            CLI::write(
                'TEST D: Menguji batas awal tahun.',
                'cyan'
            );

            for ($i = 0; $i < 6; $i++) {
                $service->allocateSlot(
                    '2099-01-01',
                    $createdPengajuanIds[15 + $i]
                );
            }

            $failedAsExpected = false;

            try {
                $service->allocateSlot(
                    '2099-01-01',
                    $createdPengajuanIds[21]
                );
            } catch (\Throwable $e) {
                $failedAsExpected = true;

                if (
                    !str_contains(
                        $e->getMessage(),
                        'Tidak tersedia slot nomor surat'
                    )
                ) {
                    throw $e;
                }
            }

            if (!$failedAsExpected) {
                throw new \RuntimeException(
                    'TEST D gagal: sistem melewati batas tahun.'
                );
            }

            CLI::write(
                'Berhasil → tidak melewati tahun sebelumnya.',
                'green'
            );

            /*
             * TEST E
             * Pastikan nomor yang digunakan benar-benar unik.
             */
            CLI::write(
                'TEST E: Memastikan nomor tetap unik.',
                'cyan'
            );

            $usedNumbers = $db
                ->table('nomor_surat_slots')
                ->select('nomor_urut')
                ->where('tahun', $this->testYear)
                ->where('status', 'TERPAKAI')
                ->get()
                ->getResultArray();

            $numbers = array_map(
                static fn ($row) => (int) $row['nomor_urut'],
                $usedNumbers
            );

            if (count($numbers) !== count(array_unique($numbers))) {
                throw new \RuntimeException(
                    'TEST E gagal: ditemukan nomor duplikat.'
                );
            }

            CLI::write(
                'Semua nomor yang digunakan unik.',
                'green'
            );

            CLI::newLine();

            /*
             * Cleanup
             */
            CLI::write(
                'Membersihkan data testing...',
                'yellow'
            );

            /*
             * Hapus pengajuan dummy terlebih dahulu.
             */
            if (!empty($createdPengajuanIds)) {
                $db->table('pengajuan')
                    ->whereIn('id', $createdPengajuanIds)
                    ->delete();
            }

            /*
             * Hapus user dummy.
             */
            if ($createdUserId !== null) {
                $db->table('users')
                    ->where('id', $createdUserId)
                    ->delete();
            }

            /*
             * Hapus seluruh slot tahun testing.
             */
            $db->table('nomor_surat_slots')
                ->where('tahun', $this->testYear)
                ->delete();

            CLI::newLine();

            CLI::write(
                'SEMUA EDGE CASE TEST BERHASIL.',
                'green'
            );

            CLI::write(
                'Data testing sudah dibersihkan.',
                'green'
            );
        } catch (\Throwable $e) {
            CLI::newLine();

            CLI::error(
                'EDGE TEST GAGAL: ' . $e->getMessage()
            );

            /*
             * Cleanup jika terjadi kegagalan.
             */
            if (!empty($createdPengajuanIds)) {
                $db->table('pengajuan')
                    ->whereIn('id', $createdPengajuanIds)
                    ->delete();
            }

            if ($createdUserId !== null) {
                $db->table('users')
                    ->where('id', $createdUserId)
                    ->delete();
            }

            $db->table('nomor_surat_slots')
                ->where('tahun', $this->testYear)
                ->delete();

            CLI::error(
                'Data testing sudah dicoba dibersihkan.'
            );
        }
    }
}