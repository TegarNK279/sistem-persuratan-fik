<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use PhpOffice\PhpWord\Settings;
use PhpOffice\PhpWord\TemplateProcessor;
use RuntimeException;
use Throwable;

class DocumentService
{
    private BaseConnection $db;

    /**
     * Path executable LibreOffice.
     * Bisa diatur melalui .env dengan LIBREOFFICE_PATH.
     */
    private string $libreOfficePath;

    public function __construct()
    {
        $this->db = db_connect();

        $configuredPath = trim((string) env('LIBREOFFICE_PATH', ''));

        if ($configuredPath !== '') {
            $this->libreOfficePath = $configuredPath;
        } elseif (PHP_OS_FAMILY === 'Windows') {
            $this->libreOfficePath =
                'C:/Program Files/LibreOffice/program/soffice.exe';
        } else {
            // Lokasi standar pada banyak distro Linux.
            $this->libreOfficePath = '/usr/bin/soffice';
        }
    }

    /**
     * Membuat DOCX dari template yang dipilih saat approval,
     * kemudian mengonversinya menjadi PDF menggunakan LibreOffice.
     *
     * Surat Tugas:
     * - Template ditentukan oleh template_id pada arsip surat.
     * - Pilihan Dekan/Wakil Dekan sudah tersimpan pada template_id.
     * - Mendukung Individu dan Kelompok.
     *
     * Surat Pengantar:
     * - MAGANG_FAKULTAS memakai periode dan timeline.
     * - MAGANG_MANDIRI tidak memakai periode atau timeline.
     */
    public function generateDocx(int $suratId): string
    {
        // Beri waktu lebih panjang untuk proses konversi DOCX ke PDF.
        if (function_exists('set_time_limit')) {
            @set_time_limit(240);
        }

        if ($suratId <= 0) {
            throw new RuntimeException('ID surat tidak valid.');
        }

        $surat = $this->db
            ->table('surat s')
            ->select(
                's.*,
                 t.file_path,
                 t.nama_template,
                 t.versi,
                 t.jenis_kegiatan,
                 t.kategori_pengantar AS template_kategori_pengantar,
                 t.penandatangan AS template_penandatangan,
                 js.kode AS jenis_surat_kode,
                 js.nama AS jenis_surat_nama'
            )
            ->join('template_surat t', 't.id = s.template_id')
            ->join('jenis_surat js', 'js.id = t.jenis_surat_id')
            ->where('s.id', $suratId)
            ->get()
            ->getRowArray();

        if ($surat === null) {
            throw new RuntimeException('Surat tidak ditemukan.');
        }

        if (empty($surat['data_snapshot'])) {
            throw new RuntimeException(
                'Data snapshot surat tidak tersedia.'
            );
        }

        try {
            $snapshot = json_decode(
                $surat['data_snapshot'],
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (Throwable $e) {
            throw new RuntimeException(
                'Data snapshot surat tidak valid.',
                previous: $e
            );
        }

        if (!is_array($snapshot)) {
            throw new RuntimeException(
                'Struktur snapshot surat tidak valid.'
            );
        }

        $kodeSurat = (string) $surat['jenis_surat_kode'];

        $jenisKegiatan = strtoupper(
            trim((string) $surat['jenis_kegiatan'])
        );

        if (!in_array($jenisKegiatan, ['INDIVIDU', 'KELOMPOK'], true)) {
            throw new RuntimeException(
                'Jenis kegiatan pada template tidak valid.'
            );
        }

        $anggota = $snapshot['anggota'] ?? [];
        $kegiatan = $snapshot['kegiatan'] ?? [];
        $dataPengantar = $snapshot['surat_pengantar'] ?? [];

        if (!is_array($anggota) || empty($anggota)) {
            throw new RuntimeException(
                'Data anggota surat tidak tersedia.'
            );
        }

        if (!is_array($kegiatan)) {
            $kegiatan = [];
        }

        if (!is_array($dataPengantar)) {
            $dataPengantar = [];
        }

        /*
         * Penentuan kategori Surat Pengantar.
         * Fallback MAGANG_FAKULTAS untuk arsip lama.
         */
        $kategoriPengantar = 'MAGANG_FAKULTAS';

        if ($kodeSurat === '03') {
            $kategoriPengantar = strtoupper(
                trim((string) (
                    $snapshot['pengajuan']['kategori_pengantar']
                    ?? $dataPengantar['kategori_pengantar']
                    ?? $surat['template_kategori_pengantar']
                    ?? 'MAGANG_FAKULTAS'
                ))
            );

            if (!in_array(
                $kategoriPengantar,
                ['MAGANG_FAKULTAS', 'MAGANG_MANDIRI'],
                true
            )) {
                throw new RuntimeException(
                    'Kategori Surat Pengantar pada snapshot tidak valid.'
                );
            }

            $kategoriTemplate = strtoupper(
                trim((string) (
                    $surat['template_kategori_pengantar'] ?? ''
                ))
            );

            if (
                $kategoriTemplate !== ''
                && $kategoriTemplate !== $kategoriPengantar
            ) {
                throw new RuntimeException(
                    'Kategori template tidak cocok dengan kategori '
                    . 'pengajuan Surat Pengantar.'
                );
            }
        }

        $isMagangFakultas = (
            $kodeSurat === '03'
            && $kategoriPengantar === 'MAGANG_FAKULTAS'
        );

        $isMagangMandiri = (
            $kodeSurat === '03'
            && $kategoriPengantar === 'MAGANG_MANDIRI'
        );

        /*
         * Validasi penandatangan untuk arsip Surat Tugas.
         * Template aktual tetap dipilih melalui template_id.
         */
        if ($kodeSurat === '06') {
            $penandatangan = strtoupper(trim((string) (
                $snapshot['penandatangan']
                ?? $snapshot['template']['penandatangan']
                ?? $surat['template_penandatangan']
                ?? 'DEKAN'
            )));

            if (!in_array(
                $penandatangan,
                ['DEKAN', 'WAKIL_DEKAN'],
                true
            )) {
                throw new RuntimeException(
                    'Penandatangan Surat Tugas pada arsip tidak valid.'
                );
            }

            if (
                !empty($surat['template_penandatangan'])
                && strtoupper((string) $surat['template_penandatangan'])
                    !== $penandatangan
            ) {
                throw new RuntimeException(
                    'Penandatangan pada template tidak sesuai dengan snapshot.'
                );
            }
        }

        /*
         * Path template berasal dari kolom file_path.
         */
        $templatePath = WRITEPATH . ltrim(
            (string) $surat['file_path'],
            '/\\'
        );

        if (!is_file($templatePath)) {
            throw new RuntimeException(
                "File template tidak ditemukan: {$templatePath}"
            );
        }

        /*
         * Timeline hanya untuk Surat Pengantar Magang Fakultas.
         */
        $timeline = [];

        if ($isMagangFakultas) {
            $periodeId = (int) (
                $dataPengantar['periode_id'] ?? 0
            );

            if ($periodeId <= 0) {
                throw new RuntimeException(
                    'ID periode tidak tersedia pada snapshot '
                    . 'Surat Pengantar Magang Fakultas.'
                );
            }

            $timeline = $this->db
                ->table('timeline_magang')
                ->where('periode_id', $periodeId)
                ->where('aktif', 1)
                ->orderBy('urutan', 'ASC')
                ->get()
                ->getResultArray();

            if (empty($timeline)) {
                throw new RuntimeException(
                    'Belum ada timeline aktif untuk periode magang ini.'
                );
            }
        }

        /*
         * Nama file berdasarkan nomor surat dan anggota pertama.
         */
        $nomorFile = $this->sanitizeFilename(
            (string) ($surat['nomor_surat'] ?? '')
        );

        $namaAnggota = $this->sanitizeFilename(
            (string) ($anggota[0]['nama'] ?? '')
        );

        if ($nomorFile === '') {
            $nomorFile = 'surat-' . $suratId;
        }

        if ($namaAnggota === '') {
            $namaAnggota = 'tanpa-nama';
        }

        $baseFilename = $nomorFile . ' - ' . $namaAnggota;
        $outputDirectory = WRITEPATH . 'surat' . DIRECTORY_SEPARATOR;

        if (
            !is_dir($outputDirectory)
            && !mkdir($outputDirectory, 0775, true)
            && !is_dir($outputDirectory)
        ) {
            throw new RuntimeException(
                'Gagal membuat folder output surat.'
            );
        }

        $outputFilename = $baseFilename . '.docx';
        $outputPath = $outputDirectory . $outputFilename;

        /*
         * Penting: aktifkan XML escaping agar teks yang mengandung
         * karakter &, <, atau > tidak merusak XML di dalam DOCX.
         */
        Settings::setOutputEscapingEnabled(true);

        try {
            $template = new TemplateProcessor($templatePath);
        } catch (Throwable $e) {
            throw new RuntimeException(
                'Gagal membuka template DOCX.',
                previous: $e
            );
        }

        $variables = $template->getVariables();

        /*
         * PLACEHOLDER UMUM
         */
        $template->setValue(
            'nomor_surat',
            (string) ($surat['nomor_surat'] ?? '')
        );

        $template->setValue(
            'tanggal_surat',
            $this->formatTanggalIndonesia(
                $surat['tanggal_surat'] ?? null
            )
        );

        $template->setValue(
            'tujuan_kegiatan',
            (string) ($kegiatan['tujuan'] ?? '')
        );

        $template->setValue(
            'tempat_pelaksanaan',
            (string) ($kegiatan['tempat'] ?? '')
        );

        $template->setValue(
            'tanggal_mulai',
            $this->formatTanggalIndonesia(
                $kegiatan['tanggal_mulai'] ?? null
            )
        );

        $template->setValue(
            'tanggal_selesai',
            $this->formatTanggalIndonesia(
                $kegiatan['tanggal_selesai'] ?? null
            )
        );

        // Placeholder Peran untuk template Surat Tugas Individu.
        $template->setValue(
            'peran',
            (string) ($kegiatan['peran'] ?? '')
        );

        /*
         * PLACEHOLDER SURAT PENGANTAR
         */
        $template->setValue(
            'kategori_pengantar',
            $isMagangMandiri
                ? 'Magang Mandiri'
                : 'Magang Fakultas'
        );

        $template->setValue(
            'jenis_magang',
            $isMagangMandiri
                ? 'Magang Mandiri'
                : 'Magang Fakultas'
        );

        $template->setValue(
            'nama_mitra',
            (string) ($dataPengantar['nama_mitra'] ?? '')
        );

        $template->setValue(
            'alamat_mitra',
            (string) ($dataPengantar['alamat_mitra'] ?? '')
        );

        $template->setValue(
            'semester',
            (string) ($dataPengantar['semester'] ?? '')
        );

        $tahunMulai = (string) (
            $dataPengantar['tahun_mulai'] ?? ''
        );

        $tahunSelesai = (string) (
            $dataPengantar['tahun_selesai'] ?? ''
        );

        $template->setValue(
            'tahun_periode',
            $tahunMulai !== '' && $tahunSelesai !== ''
                ? $tahunMulai . '/' . $tahunSelesai
                : ''
        );

        /*
         * ISI DATA ANGGOTA
         */
        if ($jenisKegiatan === 'KELOMPOK') {
            $rowMarker = null;

            foreach (['no', 'urutan', 'nomor'] as $candidate) {
                if (in_array($candidate, $variables, true)) {
                    $rowMarker = $candidate;
                    break;
                }
            }

            if ($rowMarker === null) {
                throw new RuntimeException(
                    'Template kelompok tidak mempunyai placeholder '
                    . 'baris berulang. Gunakan ${no}, ${urutan}, '
                    . 'atau ${nomor} di tabel anggota.'
                );
            }

            $template->cloneRow($rowMarker, count($anggota));

            foreach (array_values($anggota) as $index => $item) {
                $row = $index + 1;

                $valueMap = [
                    'no' => (string) ($item['urutan'] ?? $row),
                    'urutan' => (string) ($item['urutan'] ?? $row),
                    'nomor' => (string) ($item['urutan'] ?? $row),
                    'nama' => (string) ($item['nama'] ?? ''),
                    'nama_mahasiswa' => (string) ($item['nama'] ?? ''),
                    'nidn_nim' => (string) ($item['nidn_nim'] ?? ''),
                    'nim' => (string) ($item['nidn_nim'] ?? ''),
                    'jabatan' => (string) ($item['jabatan'] ?? ''),
                    'program_studi' => (string) (
                        $item['program_studi'] ?? ''
                    ),
                    'prodi' => (string) (
                        $item['program_studi'] ?? ''
                    ),
                ];

                foreach ($valueMap as $placeholder => $value) {
                    if (in_array($placeholder, $variables, true)) {
                        $template->setValue(
                            $placeholder . '#' . $row,
                            $value
                        );
                    }
                }
            }
        } else {
            $orang = $anggota[0];

            $individualValues = [
                'nama' => (string) ($orang['nama'] ?? ''),
                'nama_mahasiswa' => (string) ($orang['nama'] ?? ''),
                'nidn_nim' => (string) ($orang['nidn_nim'] ?? ''),
                'nim' => (string) ($orang['nidn_nim'] ?? ''),
                'jabatan' => (string) ($orang['jabatan'] ?? ''),
                'program_studi' => (string) (
                    $orang['program_studi'] ?? ''
                ),
                'prodi' => (string) (
                    $orang['program_studi'] ?? ''
                ),
                'no' => (string) ($orang['urutan'] ?? '1'),
                'urutan' => (string) ($orang['urutan'] ?? '1'),
            ];

            foreach ($individualValues as $placeholder => $value) {
                if (in_array($placeholder, $variables, true)) {
                    $template->setValue($placeholder, $value);
                }
            }
        }

        /*
         * TIMELINE SURAT PENGANTAR MAGANG FAKULTAS
         */
        if ($isMagangFakultas) {
            foreach (
                ['tno', 'timeline_kegiatan', 'timeline_waktu']
                as $placeholder
            ) {
                if (!in_array($placeholder, $variables, true)) {
                    throw new RuntimeException(
                        'Template Surat Pengantar Fakultas tidak memiliki '
                        . 'placeholder ${' . $placeholder . '}. '
                        . 'Periksa baris contoh tabel timeline.'
                    );
                }
            }

            $template->cloneRow('tno', count($timeline));

            foreach (array_values($timeline) as $index => $item) {
                $row = $index + 1;

                $template->setValue(
                    "tno#{$row}",
                    (string) ($item['urutan'] ?? $row)
                );

                $template->setValue(
                    "timeline_kegiatan#{$row}",
                    (string) ($item['kegiatan'] ?? '')
                );

                $template->setValue(
                    "timeline_waktu#{$row}",
                    (string) ($item['waktu_pelaksanaan'] ?? '')
                );
            }
        }

        /*
         * SIMPAN DOCX
         */
        try {
            $template->saveAs($outputPath);
        } catch (Throwable $e) {
            throw new RuntimeException(
                'Gagal menyimpan DOCX hasil generate.',
                previous: $e
            );
        }

        if (!is_file($outputPath)) {
            throw new RuntimeException(
                'File DOCX hasil generate tidak ditemukan.'
            );
        }

        /*
         * KONVERSI DOCX KE PDF MENGGUNAKAN LIBREOFFICE
         */
        $pdfPath = $this->generatePdf(
            $outputPath,
            $outputDirectory
        );

        $relativeDocxPath = 'surat/' . $outputFilename;
        $relativePdfPath = 'surat/' . basename($pdfPath);
        $now = date('Y-m-d H:i:s');

        $updated = $this->db
            ->table('surat')
            ->where('id', $suratId)
            ->update([
                'docx_path' => $relativeDocxPath,
                'pdf_path' => $relativePdfPath,
                'generated_at' => $now,
                'updated_at' => $now,
            ]);

        if ($updated === false) {
            throw new RuntimeException(
                'Dokumen berhasil dibuat, tetapi database gagal diperbarui.'
            );
        }

        return $relativeDocxPath;
    }

    /**
     * Konversi DOCX ke PDF secara headless dengan LibreOffice.
     */
    private function generatePdf(
        string $docxPath,
        string $outputDirectory
    ): string {
        if (!function_exists('proc_open')) {
            throw new RuntimeException(
                'Fungsi PHP proc_open() tidak tersedia atau dinonaktifkan. '
                . 'LibreOffice membutuhkan fungsi ini untuk dijalankan.'
            );
        }

        if (!is_file($docxPath)) {
            throw new RuntimeException(
                'DOCX untuk konversi PDF tidak ditemukan.'
            );
        }

        $binary = $this->resolveLibreOfficePath();

        $pdfPath = $outputDirectory
            . pathinfo($docxPath, PATHINFO_FILENAME)
            . '.pdf';

        if (is_file($pdfPath) && !@unlink($pdfPath)) {
            throw new RuntimeException(
                'PDF lama tidak dapat ditimpa. Tutup PDF yang sedang terbuka '
                . 'dan coba kembali.'
            );
        }

        $tempDirectory = WRITEPATH . 'temp' . DIRECTORY_SEPARATOR;

        if (
            !is_dir($tempDirectory)
            && !mkdir($tempDirectory, 0775, true)
            && !is_dir($tempDirectory)
        ) {
            throw new RuntimeException(
                'Gagal membuat direktori sementara LibreOffice.'
            );
        }

        $uniqueId = bin2hex(random_bytes(8));
        $profilePath = $tempDirectory . 'lo_profile_' . $uniqueId;
        $stdoutPath = $tempDirectory . 'lo_stdout_' . $uniqueId . '.log';
        $stderrPath = $tempDirectory . 'lo_stderr_' . $uniqueId . '.log';

        if (!mkdir($profilePath, 0775, true) && !is_dir($profilePath)) {
            throw new RuntimeException(
                'Gagal membuat profil sementara LibreOffice.'
            );
        }

        $profileUri = $this->pathToFileUri($profilePath);

        $command = [
            $binary,
            '-env:UserInstallation=' . $profileUri,
            '--headless',
            '--convert-to',
            'pdf:writer_pdf_Export',
            '--outdir',
            $outputDirectory,
            $docxPath,
        ];

        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['file', $stdoutPath, 'w'],
            2 => ['file', $stderrPath, 'w'],
        ];

        $process = proc_open(
            $command,
            $descriptors,
            $pipes,
            $outputDirectory
        );

        if (!is_resource($process)) {
            $this->removeDirectory($profilePath);
            @unlink($stdoutPath);
            @unlink($stderrPath);

            throw new RuntimeException(
                'Gagal menjalankan proses konversi LibreOffice.'
            );
        }

        if (isset($pipes[0]) && is_resource($pipes[0])) {
            fclose($pipes[0]);
        }

        $exitCode = proc_close($process);

        $stdout = is_file($stdoutPath)
            ? (string) file_get_contents($stdoutPath)
            : '';

        $stderr = is_file($stderrPath)
            ? (string) file_get_contents($stderrPath)
            : '';

        $this->removeDirectory($profilePath);
        @unlink($stdoutPath);
        @unlink($stderrPath);

        if ($exitCode !== 0 || !is_file($pdfPath) || filesize($pdfPath) === 0) {
            throw new RuntimeException(
                "Konversi PDF dengan LibreOffice gagal.\n"
                . "Exit code: {$exitCode}\n"
                . "Output: {$stdout}\n"
                . "Error: {$stderr}"
            );
        }

        return $pdfPath;
    }

    /**
     * Cari executable LibreOffice dari konfigurasi atau lokasi umum.
     */
    private function resolveLibreOfficePath(): string
    {
        $candidates = [$this->libreOfficePath];

        if (PHP_OS_FAMILY === 'Windows') {
            $candidates[] = 'C:/Program Files/LibreOffice/program/soffice.exe';
            $candidates[] = 'C:/Program Files (x86)/LibreOffice/program/soffice.exe';
        } else {
            $candidates[] = '/usr/bin/soffice';
            $candidates[] = '/usr/bin/libreoffice';
            $candidates[] = '/usr/local/bin/soffice';
            $candidates[] = '/usr/local/bin/libreoffice';
        }

        foreach (array_unique($candidates) as $candidate) {
            if (!is_file($candidate)) {
                continue;
            }

            if (
                PHP_OS_FAMILY !== 'Windows'
                && !is_executable($candidate)
            ) {
                continue;
            }

            return $candidate;
        }

        throw new RuntimeException(
            'Executable LibreOffice tidak ditemukan. '
            . 'Periksa nilai LIBREOFFICE_PATH pada file .env. '
            . 'Path saat ini: ' . $this->libreOfficePath
        );
    }

    /**
     * Ubah path folder menjadi URI file:// untuk profil LibreOffice.
     */
    private function pathToFileUri(string $path): string
    {
        $path = str_replace('\\', '/', $path);

        if (str_starts_with($path, '/')) {
            $uri = 'file://' . $path;
        } else {
            $uri = 'file:///' . $path;
        }

        return str_replace(' ', '%20', $uri);
    }

    /**
     * Membersihkan nama file agar aman di Windows dan Linux.
     */
    private function sanitizeFilename(string $value): string
    {
        $value = trim($value);

        $value = preg_replace(
            '/[<>:"\/\\\\|?*\x00-\x1F]+/',
            '-',
            $value
        ) ?? '';

        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;
        $value = preg_replace('/-+/', '-', $value) ?? $value;
        $value = trim($value, " .\t\n\r\0\x0B");

        if (function_exists('mb_substr')) {
            $value = mb_substr($value, 0, 100);
        } else {
            $value = substr($value, 0, 100);
        }

        return trim($value, ' .-');
    }

    /**
     * Format tanggal ke bahasa Indonesia.
     */
    private function formatTanggalIndonesia(
        ?string $tanggal
    ): string {
        if (empty($tanggal)) {
            return '';
        }

        $timestamp = strtotime($tanggal);

        if ($timestamp === false) {
            return $tanggal;
        }

        $bulan = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        return date('j', $timestamp)
            . ' '
            . $bulan[(int) date('n', $timestamp)]
            . ' '
            . date('Y', $timestamp);
    }

    /**
     * Hapus direktori profil sementara LibreOffice secara rekursif.
     */
    private function removeDirectory(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }

        $items = scandir($directory);

        if ($items === false) {
            return;
        }

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $path = $directory . DIRECTORY_SEPARATOR . $item;

            if (is_dir($path) && !is_link($path)) {
                $this->removeDirectory($path);
            } else {
                @unlink($path);
            }
        }

        @rmdir($directory);
    }
}
