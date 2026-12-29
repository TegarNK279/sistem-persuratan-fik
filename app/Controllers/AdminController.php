<?php

namespace App\Controllers;

use App\Models\PengajuanModel;
use App\Services\ApprovalService;
use App\Services\DocumentService;

class AdminController extends BaseController
{
    private PengajuanModel $pengajuanModel;
    private ApprovalService $approvalService;
    private DocumentService $documentService;

    public function __construct()
    {
        $this->pengajuanModel = new PengajuanModel();
        $this->approvalService = new ApprovalService();
        $this->documentService = new DocumentService();
    }

    public function index()
    {
        $session = service('session');

        return view('admin/index', [
            'user' => [
                'name' => $session->get('user_name'),
                'email' => $session->get('user_email'),
                'role' => $session->get('user_role'),
            ],
        ]);
    }

    /**
     * Daftar semua pengajuan.
     */
    public function pengajuan()
    {
        $pengajuan = $this->pengajuanModel
            ->select(
                'pengajuan.*,
                 users.name AS user_name,
                 users.email AS user_email,
                 jenis_surat.nama AS jenis_surat_nama,
                 jenis_surat.kode AS jenis_surat_kode'
            )
            ->join(
                'users',
                'users.id = pengajuan.user_id'
            )
            ->join(
                'jenis_surat',
                'jenis_surat.id = pengajuan.jenis_surat_id'
            )
            ->orderBy('pengajuan.created_at', 'DESC')
            ->findAll();

        return view('admin/pengajuan/index', [
            'pengajuan' => $pengajuan,
        ]);
    }

    /**
     * Arsip seluruh surat yang sudah disetujui.
     */
    public function arsipSurat()
    {
        $db = db_connect();

        $arsip = $db
            ->table('surat s')
            ->select(
                's.id AS surat_id,
                 s.pengajuan_id,
                 s.nomor_surat,
                 s.tanggal_surat,
                 s.docx_path,
                 s.pdf_path,
                 s.generated_at,
                 p.jenis_kegiatan,
                 p.status,
                 p.submitted_at,
                 u.name AS user_name,
                 u.email AS user_email,
                 js.nama AS jenis_surat_nama,
                 js.kode AS jenis_surat_kode'
            )
            ->join(
                'pengajuan p',
                'p.id = s.pengajuan_id'
            )
            ->join(
                'users u',
                'u.id = p.user_id'
            )
            ->join(
                'jenis_surat js',
                'js.id = p.jenis_surat_id'
            )
            ->where('p.status', 'DISETUJUI')
            ->orderBy('s.tanggal_surat', 'DESC')
            ->orderBy('s.id', 'DESC')
            ->get()
            ->getResultArray();

        return view('admin/arsip/index', [
            'arsip' => $arsip,
        ]);
    }

    /**
     * Detail pengajuan untuk Surat Tugas maupun Surat Pengantar.
     */
    public function detailPengajuan(int $id)
    {
        $db = db_connect();

        $pengajuan = $db
            ->table('pengajuan p')
            ->select(
                'p.*,
                 u.name AS user_name,
                 u.email AS user_email,
                 js.nama AS jenis_surat_nama,
                 js.kode AS jenis_surat_kode'
            )
            ->join(
                'users u',
                'u.id = p.user_id'
            )
            ->join(
                'jenis_surat js',
                'js.id = p.jenis_surat_id'
            )
            ->where('p.id', $id)
            ->get()
            ->getRowArray();

        if ($pengajuan === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(
                'Pengajuan tidak ditemukan.'
            );
        }

        $anggota = $db
            ->table('pengajuan_anggota')
            ->where('pengajuan_id', $id)
            ->orderBy('urutan', 'ASC')
            ->get()
            ->getResultArray();

        $suratTugas = $db
            ->table('pengajuan_surat_tugas')
            ->where('pengajuan_id', $id)
            ->get()
            ->getRowArray();

        $suratPengantar = $db
            ->table('pengajuan_surat_pengantar psp')
            ->select(
                'psp.*,
                 pm.semester AS periode_semester,
                 pm.tahun_mulai AS periode_tahun_mulai,
                 pm.tahun_selesai AS periode_tahun_selesai,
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
                'left'
            )
            ->where('psp.pengajuan_id', $id)
            ->get()
            ->getRowArray();

        $surat = $db
            ->table('surat')
            ->where('pengajuan_id', $id)
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();

        $logs = $db
            ->table('pengajuan_logs l')
            ->select(
                'l.*,
                 u.name AS actor_name'
            )
            ->join(
                'users u',
                'u.id = l.actor_id',
                'left'
            )
            ->where('l.pengajuan_id', $id)
            ->orderBy('l.created_at', 'ASC')
            ->get()
            ->getResultArray();

        return view('admin/pengajuan/detail', [
            'pengajuan' => $pengajuan,
            'anggota' => $anggota,
            'suratTugas' => $suratTugas,
            'suratPengantar' => $suratPengantar,
            'surat' => $surat,
            'logs' => $logs,
        ]);
    }

    /**
     * Menolak pengajuan dengan komentar admin.
     */
    public function rejectPengajuan(int $id)
    {
        $adminId = (int) session()->get('user_id');

        if ($adminId <= 0) {
            return redirect()
                ->to('/login')
                ->with('error', 'Session admin tidak valid.');
        }

        $komentar = (string) $this->request->getPost('komentar');

        try {
            $this->approvalService->reject(
                $id,
                $adminId,
                $komentar
            );

            return redirect()
                ->to("/admin/pengajuan/{$id}")
                ->with('success', 'Pengajuan berhasil ditolak.');

        } catch (\Throwable $e) {
            return redirect()
                ->to("/admin/pengajuan/{$id}")
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Menyetujui Surat Tugas atau Surat Pengantar,
     * lalu menghasilkan DOCX dan PDF otomatis.
     */
    public function approvePengajuan(int $id)
    {
        $adminId = (int) session()->get('user_id');

        if ($adminId <= 0) {
            return redirect()
                ->to('/login')
                ->with('error', 'Session admin tidak valid.');
        }

        $db = db_connect();

        $pengajuan = $db
            ->table('pengajuan p')
            ->select(
                'p.id,
                 p.status,
                 js.kode AS jenis_surat_kode,
                 js.nama AS jenis_surat_nama'
            )
            ->join(
                'jenis_surat js',
                'js.id = p.jenis_surat_id'
            )
            ->where('p.id', $id)
            ->get()
            ->getRowArray();

        if ($pengajuan === null) {
            return redirect()
                ->to('/admin/pengajuan')
                ->with('error', 'Pengajuan tidak ditemukan.');
        }

        if ($pengajuan['status'] !== 'MENUNGGU') {
            return redirect()
                ->to("/admin/pengajuan/{$id}")
                ->with(
                    'error',
                    'Pengajuan sudah diproses sebelumnya.'
                );
        }

        /*
         * TAHAP 1: persetujuan dan alokasi nomor.
         */
        try {
            if ($pengajuan['jenis_surat_kode'] === '06') {
                /*
                 * Surat Tugas:
                 * Admin wajib memilih Dekan atau Wakil Dekan.
                 */
                $penandatangan = strtoupper(
                    trim(
                        (string) $this->request->getPost(
                            'penandatangan'
                        )
                    )
                );

                if (!in_array(
                    $penandatangan,
                    ['DEKAN', 'WAKIL_DEKAN'],
                    true
                )) {
                    return redirect()
                        ->to("/admin/pengajuan/{$id}")
                        ->with(
                            'error',
                            'Silakan pilih penandatangan Surat Tugas.'
                        );
                }

                $result = $this->approvalService
                    ->approveSuratTugas(
                        $id,
                        $adminId,
                        $penandatangan
                    );

            } elseif ($pengajuan['jenis_surat_kode'] === '03') {
                /*
                 * Surat Pengantar:
                 * Tidak menggunakan pilihan penandatangan.
                 */
                $result = $this->approvalService
                    ->approveSuratPengantar(
                        $id,
                        $adminId
                    );

            } else {
                throw new \RuntimeException(
                    'Jenis surat ini belum didukung.'
                );
            }

        } catch (\Throwable $e) {
            return redirect()
                ->to("/admin/pengajuan/{$id}")
                ->with('error', $e->getMessage());
        }

        /*
         * TAHAP 2: generate dokumen setelah transaksi approval commit.
         */
        try {
            $this->documentService->generateDocx(
                (int) $result['surat_id']
            );

            $successMessage = $pengajuan['jenis_surat_nama']
                . ' berhasil disetujui. Nomor surat: '
                . $result['nomor_surat']
                . '. DOCX dan PDF telah dibuat.';

            if (!empty($result['penandatangan'])) {
                $labelPenandatangan = (
                    $result['penandatangan'] === 'WAKIL_DEKAN'
                        ? 'Wakil Dekan'
                        : 'Dekan'
                );

                $successMessage .= ' Penandatangan: '
                    . $labelPenandatangan
                    . '.';
            }

            return redirect()
                ->to("/admin/pengajuan/{$id}")
                ->with('success', $successMessage);

        } catch (\Throwable $e) {
            log_message(
                'error',
                'Generate dokumen setelah persetujuan gagal. '
                . 'Pengajuan ID: ' . $id
                . ', Surat ID: ' . (int) $result['surat_id']
                . '. Error: ' . $e->getMessage()
            );

            return redirect()
                ->to("/admin/pengajuan/{$id}")
                ->with(
                    'error',
                    'Pengajuan sudah disetujui dengan nomor '
                    . $result['nomor_surat']
                    . ', tetapi dokumen gagal dibuat. '
                    . 'Gunakan tombol Buat Ulang Dokumen untuk mencoba lagi.'
                );
        }
    }

    /**
     * Membuat ulang dokumen tanpa mengambil nomor baru.
     */
    public function generateDokumen(int $pengajuanId)
    {
        $adminId = (int) session()->get('user_id');

        if ($adminId <= 0) {
            return redirect()
                ->to('/login')
                ->with('error', 'Session admin tidak valid.');
        }

        $db = db_connect();

        $pengajuan = $db
            ->table('pengajuan')
            ->where('id', $pengajuanId)
            ->get()
            ->getRowArray();

        if ($pengajuan === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(
                'Pengajuan tidak ditemukan.'
            );
        }

        if ($pengajuan['status'] !== 'DISETUJUI') {
            return redirect()
                ->to("/admin/pengajuan/{$pengajuanId}")
                ->with(
                    'error',
                    'Dokumen hanya dapat dibuat untuk pengajuan '
                    . 'yang sudah disetujui.'
                );
        }

        $surat = $db
            ->table('surat')
            ->where('pengajuan_id', $pengajuanId)
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();

        if ($surat === null) {
            return redirect()
                ->to("/admin/pengajuan/{$pengajuanId}")
                ->with(
                    'error',
                    'Arsip surat tidak ditemukan.'
                );
        }

        try {
            $this->documentService->generateDocx(
                (int) $surat['id']
            );

            return redirect()
                ->to("/admin/pengajuan/{$pengajuanId}")
                ->with(
                    'success',
                    'DOCX dan PDF berhasil dibuat ulang. '
                    . 'Nomor surat tetap '
                    . $surat['nomor_surat']
                    . '.'
                );

        } catch (\Throwable $e) {
            log_message(
                'error',
                'Generate ulang gagal. '
                . 'Pengajuan ID: ' . $pengajuanId
                . ', Surat ID: ' . (int) $surat['id']
                . '. Error: ' . $e->getMessage()
            );

            return redirect()
                ->to("/admin/pengajuan/{$pengajuanId}")
                ->with(
                    'error',
                    'Dokumen gagal dibuat. Detail: '
                    . $e->getMessage()
                );
        }
    }

    /**
     * Mengunduh DOCX atau PDF dari halaman admin.
     */
    public function downloadDokumen(
        int $pengajuanId,
        string $format
    ) {
        $format = strtolower(trim($format));

        if (!in_array($format, ['docx', 'pdf'], true)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(
                'Format dokumen tidak valid.'
            );
        }

        $db = db_connect();

        $pengajuan = $db
            ->table('pengajuan')
            ->where('id', $pengajuanId)
            ->get()
            ->getRowArray();

        if (
            $pengajuan === null
            || $pengajuan['status'] !== 'DISETUJUI'
        ) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(
                'Dokumen hanya tersedia untuk pengajuan yang disetujui.'
            );
        }

        $surat = $db
            ->table('surat')
            ->where('pengajuan_id', $pengajuanId)
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();

        if ($surat === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(
                'Arsip surat tidak ditemukan.'
            );
        }

        $column = $format === 'pdf'
            ? 'pdf_path'
            : 'docx_path';

        $relativePath = $surat[$column] ?? '';

        if (
            !is_string($relativePath)
            || trim($relativePath) === ''
        ) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(
                'File dokumen belum tersedia.'
            );
        }

        $baseDirectory = realpath(WRITEPATH . 'surat');

        $fullPath = realpath(
            WRITEPATH . ltrim($relativePath, '/\\')
        );

        if (
            $baseDirectory === false
            || $fullPath === false
            || !str_starts_with(
                $fullPath,
                $baseDirectory . DIRECTORY_SEPARATOR
            )
            || !is_file($fullPath)
        ) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(
                'File dokumen tidak ditemukan.'
            );
        }

        return $this->response
            ->download($fullPath, null)
            ->setFileName(basename($fullPath));
    }
}