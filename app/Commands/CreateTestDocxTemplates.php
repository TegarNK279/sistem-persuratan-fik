<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\IOFactory;

class CreateTestDocxTemplates extends BaseCommand
{
    protected $group       = 'Surat';
    protected $name        = 'surat:create-test-templates';
    protected $description = 'Membuat template DOCX test untuk pengembangan.';
    protected $usage       = 'surat:create-test-templates';

    public function run(array $params)
    {
        $directory = WRITEPATH . 'templates/test/';

        if (!is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        $templates = [
            'surat_tugas_individu_v1.docx' => 'SURAT TUGAS - TEST INDIVIDU',
            'surat_tugas_kelompok_v1.docx' => 'SURAT TUGAS - TEST KELOMPOK',
            'surat_pengantar_individu_v1.docx' => 'SURAT PENGANTAR - TEST INDIVIDU',
            'surat_pengantar_kelompok_v1.docx' => 'SURAT PENGANTAR - TEST KELOMPOK',
        ];

        foreach ($templates as $filename => $title) {
            $phpWord = new PhpWord();

            $section = $phpWord->addSection();

            $section->addText(
                $title,
                [
                    'bold' => true,
                    'size' => 16,
                ]
            );

            $section->addTextBreak();

            $section->addText(
                'Nomor Surat: ${nomor_surat}'
            );

            $section->addText(
                'Tanggal Surat: ${tanggal_surat}'
            );

            $section->addTextBreak();

            $section->addText(
                'Nama: ${nama}'
            );

            $section->addText(
                'NIDN/NIM: ${nidn_nim}'
            );

            $section->addText(
                'Jabatan: ${jabatan}'
            );

            $section->addText(
                'Program Studi: ${program_studi}'
            );

            $section->addTextBreak();

            $section->addText(
                'Tujuan Kegiatan: ${tujuan_kegiatan}'
            );

            $section->addText(
                'Tempat Pelaksanaan: ${tempat_pelaksanaan}'
            );

            $section->addText(
                'Tanggal Mulai: ${tanggal_mulai}'
            );

            $section->addText(
                'Tanggal Selesai: ${tanggal_selesai}'
            );

            $path = $directory . $filename;

            $writer = IOFactory::createWriter(
                $phpWord,
                'Word2007'
            );

            $writer->save($path);

            CLI::write(
                "Dibuat: {$path}",
                'green'
            );
        }

        CLI::newLine();

        CLI::write(
            'Semua template DOCX test berhasil dibuat.',
            'green'
        );
    }
}