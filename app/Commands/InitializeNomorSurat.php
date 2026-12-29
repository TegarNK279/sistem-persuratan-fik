<?php

namespace App\Commands;

use App\Services\NomorSuratService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class InitializeNomorSurat extends BaseCommand
{
    protected $group       = 'Surat';
    protected $name        = 'nomor:initialize';
    protected $description = 'Membuat slot nomor surat untuk satu tahun.';
    protected $usage       = 'nomor:initialize <tahun>';

    public function run(array $params)
    {
        $year = $params[0] ?? null;

        if ($year === null || !ctype_digit((string) $year)) {
            CLI::error('Tahun wajib diisi.');
            CLI::write('Contoh: php spark nomor:initialize 2026');

            return;
        }

        $year = (int) $year;

        try {
            $service = new NomorSuratService();

            CLI::write("Menginisialisasi slot nomor surat tahun {$year}...");

            $created = $service->initializeYear($year);

            CLI::write(
                "Selesai. {$created} slot baru berhasil dibuat.",
                'green'
            );
        } catch (\Throwable $e) {
            CLI::error($e->getMessage());
        }
    }
}