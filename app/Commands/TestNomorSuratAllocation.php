<?php

namespace App\Commands;

use App\Services\NomorSuratService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\BaseConnection;

class TestNomorSuratAllocation extends BaseCommand
{
    protected $group       = 'Surat';
    protected $name        = 'nomor:test-allocation';
    protected $description = 'Menguji alokasi nomor surat dan fallback tanggal.';
    protected $usage       = 'nomor:test-allocation';

    public function run(array $params)
    {
        $db = db_connect();
        $service = new NomorSuratService();

        $targetDate = '2026-01-02';

        $createdUserId = null;
        $createdPengajuanIds = [];
        $allocatedSlots = [];

        try {
            CLI::write('=== TEST NOMOR SURAT ===', 'yellow');
            CLI::newLine();

            /*
             * Pastikan slot tanggal target dan tanggal fallback
             * masih kosong sebelum testing.
             */
            $targetUsed = $db
                ->table('nomor_surat_slots')
                ->where('tanggal_slot', $targetDate)
                ->where('status', 'TERPAKAI')
                ->countAllResults();

            $fallbackUsed = $db
                ->table('nomor_surat_slots')
                ->where('tanggal_slot', '2026-01-01')
                ->where('status', 'TERPAKAI')
                ->countAllResults();

            if ($targetUsed > 0 || $fallbackUsed > 0) {
                throw new \RuntimeException(
                    'Slot testing 2026-01-01 atau 2026-01-02 sudah terpakai. '
                    . 'Testing dihentikan agar data tidak terganggu.'
                );
            }

            /*
             * Buat user dummy.
             */
            $email = 'test.nomor.' . date('YmdHis') . '@example.local';

            $db->table('users')->insert([
                'name'      => 'TEST NOMOR SURAT',
                'email'     => $email,
                'role'      => 'USER',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

            $createdUserId = $db->insertID();

            if (!$createdUserId) {
                throw new \RuntimeException(
                    'User testing gagal dibuat.'
                );
            }

            /*
             * Buat 8 pengajuan dummy.
             */
            for ($i = 1; $i <= 8; $i++) {
                $db->table('pengajuan')->insert([
                    'user_id'         => $createdUserId,
                    'jenis_surat_id'  => 1,
                    'jenis_kegiatan'  => 'INDIVIDU',
                    'status'          => 'MENUNGGU',
                    'submitted_at'    => date('Y-m-d H:i:s'),
                    'created_at'      => date('Y-m-d H:i:s'),
                    'updated_at'      => date('Y-m-d H:i:s'),
                ]);

                $pengajuanId = $db->insertID();

                if (!$pengajuanId) {
                    throw new \RuntimeException(
                        "Pengajuan testing ke-{$i} gagal dibuat."
                    );
                }

                $createdPengajuanIds[] = $pengajuanId;
            }

            CLI::write(
                '8 pengajuan dummy berhasil dibuat.',
                'green'
            );

            CLI::newLine();

            /*
             * TEST 1
             * Ambil satu slot dari tanggal target.
             */
            CLI::write(
                "TEST 1: Alokasi normal pada {$targetDate}",
                'cyan'
            );

            $normalSlot = $service->allocateSlot(
                $targetDate,
                $createdPengajuanIds[0]
            );

            $allocatedSlots[] = $normalSlot;

            if ($normalSlot['tanggal_slot'] !== $targetDate) {
                throw new \RuntimeException(
                    'TEST 1 gagal: slot tidak diambil dari tanggal target.'
                );
            }

            CLI::write(
                sprintf(
                    'Berhasil → nomor %s, tanggal %s, slot %s',
                    $normalSlot['nomor_urut'],
                    $normalSlot['tanggal_slot'],
                    $normalSlot['slot_ke']
                ),
                'green'
            );

            /*
             * Reset slot pertama agar kita bisa melakukan
             * pengujian fallback dari kondisi awal.
             */
            $db->table('nomor_surat_slots')
                ->where('id', $normalSlot['id'])
                ->update([
                    'status'       => 'TERSEDIA',
                    'pengajuan_id' => null,
                    'used_at'      => null,
                ]);

            array_pop($allocatedSlots);

            CLI::newLine();

            /*
             * TEST 2
             * Penuhi seluruh 7 slot pada 2026-01-02.
             */
            CLI::write(
                'TEST 2: Memenuhi 7 slot pada tanggal target.',
                'cyan'
            );

            for ($i = 0; $i < 7; $i++) {
                $slot = $service->allocateSlot(
                    $targetDate,
                    $createdPengajuanIds[$i]
                );

                $allocatedSlots[] = $slot;
            }

            $targetUsedAfterFill = $db
                ->table('nomor_surat_slots')
                ->where('tanggal_slot', $targetDate)
                ->where('status', 'TERPAKAI')
                ->countAllResults();

            if ($targetUsedAfterFill !== 7) {
                throw new \RuntimeException(
                    "TEST 2 gagal: seharusnya 7 slot terpakai, "
                    . "tetapi ditemukan {$targetUsedAfterFill}."
                );
            }

            CLI::write(
                '7 slot target berhasil dipenuhi.',
                'green'
            );

            CLI::newLine();

            /*
             * TEST 3
             * Karena 2026-01-02 penuh, sistem harus mundur
             * ke 2026-01-01.
             */
            CLI::write(
                'TEST 3: Pengujian fallback ke tanggal sebelumnya.',
                'cyan'
            );

            $fallbackSlot = $service->allocateSlot(
                $targetDate,
                $createdPengajuanIds[7]
            );

            $allocatedSlots[] = $fallbackSlot;

            if ($fallbackSlot['tanggal_slot'] !== '2026-01-01') {
                throw new \RuntimeException(
                    'TEST 3 gagal: sistem tidak melakukan fallback '
                    . 'ke 2026-01-01.'
                );
            }

            CLI::write(
                sprintf(
                    'Berhasil → fallback ke %s, nomor %s, slot %s',
                    $fallbackSlot['tanggal_slot'],
                    $fallbackSlot['nomor_urut'],
                    $fallbackSlot['slot_ke']
                ),
                'green'
            );

            CLI::newLine();

            /*
             * TEST 4
             * Pastikan tidak ada dua nomor sama.
             */
            CLI::write(
                'TEST 4: Memastikan nomor yang dialokasikan unik.',
                'cyan'
            );

            $numbers = [];

            foreach ($allocatedSlots as $slot) {
                $numbers[] = (int) $slot['nomor_urut'];
            }

            if (count($numbers) !== count(array_unique($numbers))) {
                throw new \RuntimeException(
                    'TEST 4 gagal: ditemukan nomor yang duplikat.'
                );
            }

            CLI::write(
                'Semua nomor yang diuji unik.',
                'green'
            );

            CLI::newLine();

            /*
             * CLEANUP
             *
             * Reset seluruh slot yang dipakai testing.
             */
            CLI::write(
                'Membersihkan data testing...',
                'yellow'
            );

            foreach ($allocatedSlots as $slot) {
                $db->table('nomor_surat_slots')
                    ->where('id', $slot['id'])
                    ->update([
                        'status'       => 'TERSEDIA',
                        'pengajuan_id' => null,
                        'used_at'      => null,
                    ]);
            }

            /*
             * Hapus pengajuan dummy.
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

            CLI::newLine();

            CLI::write(
                'SEMUA TEST NOMOR SURAT BERHASIL.',
                'green'
            );

            CLI::write(
                'Data testing sudah dibersihkan.',
                'green'
            );

        } catch (\Throwable $e) {
            CLI::newLine();
            CLI::error(
                'TEST GAGAL: ' . $e->getMessage()
            );

            /*
             * Cleanup jika terjadi error.
             */
            foreach ($allocatedSlots as $slot) {
                $db->table('nomor_surat_slots')
                    ->where('id', $slot['id'])
                    ->update([
                        'status'       => 'TERSEDIA',
                        'pengajuan_id' => null,
                        'used_at'      => null,
                    ]);
            }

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

            CLI::error(
                'Data testing yang sempat dibuat sudah dicoba dibersihkan.'
            );
        }
    }
}