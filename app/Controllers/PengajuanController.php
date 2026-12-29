<?php

namespace App\Controllers;

use App\Services\PengajuanService;

class PengajuanController extends BaseController
{
    private PengajuanService $pengajuanService;

    public function __construct()
    {
        $this->pengajuanService = new PengajuanService();
    }

    /**
     * Form pengajuan Surat Tugas.
     */
    public function suratTugasForm()
    {
        $db = db_connect();

        $programStudi = $db
            ->table('program_studi')
            ->where('aktif', 1)
            ->orderBy('nama', 'ASC')
            ->get()
            ->getResultArray();

        $jabatan = $db
            ->table('jabatan')
            ->where('aktif', 1)
            ->orderBy('nama', 'ASC')
            ->get()
            ->getResultArray();

        return view('pengajuan/surat_tugas', [
            'programStudi' => $programStudi,
            'jabatan'      => $jabatan,
        ]);
    }

    /**
     * Proses submit Surat Tugas.
     */
    public function simpanSuratTugas()
    {
        $session = service('session');

        $userId = (int) $session->get('user_id');

        if ($userId <= 0) {
            return redirect()
                ->to('/login')
                ->with(
                    'error',
                    'Silakan login terlebih dahulu.'
                );
        }

        $jenisKegiatan = (string) $this->request->getPost(
            'jenis_kegiatan'
        );

        $anggotaInput = $this->request->getPost('anggota');

        $tujuanKegiatan = (string) $this->request->getPost(
            'tujuan_kegiatan'
        );

        $tempatPelaksanaan = $this->request->getPost(
            'tempat_pelaksanaan'
        );

        $tanggalMulai = (string) $this->request->getPost(
            'tanggal_mulai'
        );

        $tanggalSelesai = $this->request->getPost(
            'tanggal_selesai'
        );

        $buktiKegiatanUrl = trim(
            (string) $this->request->getPost('bukti_kegiatan_url')
            );

        if (!is_array($anggotaInput)) {
            $anggotaInput = [];
        }

        /*
         * Normalisasi anggota dari form.
         */
        $anggota = [];

        foreach ($anggotaInput as $item) {
            if (!is_array($item)) {
                continue;
            }

            $anggota[] = [
                'nama' => (string) (
                    $item['nama'] ?? ''
                ),

                'nidn_nim' => (string) (
                    $item['nidn_nim'] ?? ''
                ),

                'jabatan_id' => (int) (
                    $item['jabatan_id'] ?? 0
                ),

                'program_studi_id' => (int) (
                    $item['program_studi_id'] ?? 0
                ),
            ];
        }

        /*
         * Input kosong dikonversi menjadi NULL.
         */
        $tempatPelaksanaan = $tempatPelaksanaan !== null
            ? trim((string) $tempatPelaksanaan)
            : null;

        $tanggalSelesai = $tanggalSelesai !== ''
            ? (string) $tanggalSelesai
            : null;

        try {
            $pengajuanId = $this->pengajuanService
                ->submitSuratTugas(
                    $userId,
                    $jenisKegiatan,
                    $anggota,
                    $tujuanKegiatan,
                    $tempatPelaksanaan,
                    $tanggalMulai,
                    $tanggalSelesai,
                    $buktiKegiatanUrl
                );

            return redirect()
                ->to('/dashboard')
                ->with(
                    'success',
                    "Pengajuan Surat Tugas berhasil dibuat. "
                    . "ID pengajuan: {$pengajuanId}."
                );
        } catch (\Throwable $e) {
            return redirect()
                ->back()
                ->withInput()
                ->with(
                    'error',
                    $e->getMessage()
                );
        }
    }
}