<?php

namespace App\Commands;

use App\Services\DocumentService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class GenerateSuratDocx extends BaseCommand
{
    protected $group       = 'Surat';
    protected $name        = 'surat:generate-docx';
    protected $description = 'Generate DOCX dari surat yang sudah diterbitkan.';
    protected $usage       = 'surat:generate-docx <surat_id>';

    public function run(array $params)
    {
        $suratId = $params[0] ?? null;

        if ($suratId === null || !ctype_digit((string) $suratId)) {
            CLI::error(
                'ID surat wajib diisi.'
            );

            CLI::write(
                'Contoh: php spark surat:generate-docx 1'
            );

            return;
        }

        try {
            $service = new DocumentService();

            $path = $service->generateDocx(
                (int) $suratId
            );

            CLI::write(
                "DOCX berhasil dibuat: {$path}",
                'green'
            );
        } catch (\Throwable $e) {
            CLI::error(
                'Gagal generate DOCX: ' .
                $e->getMessage()
            );
        }
    }
}