<?php

namespace App\Controllers;

use App\Services\SuratPengantarService;

class SuratPengantarController extends BaseController
{
    private SuratPengantarService $suratPengantarService;

    public function __construct()
    {
        $this->suratPengantarService = new SuratPengantarService();
    }

    /**
     * Menampilkan formulir Surat Pengantar.
     *
     * Kedua kategori memakai formulir yang sama:
     * - MAGANG_FAKULTAS
     * - MAGANG_MANDIRI
     */
    public function form()
    {
        $db = db_connect();

        $periode = $db
            ->table('periode_magang')
            ->where('aktif', 1)
            ->orderBy('tahun_mulai', 'DESC')
            ->get()
            ->getResultArray();

        $mitra = $db
            ->table('mitra_magang')
            ->where('aktif', 1)
            ->orderBy('nama_mitra', 'ASC')
            ->get()
            ->getResultArray();

        $jabatan = $db
            ->table('jabatan')
            ->where('aktif', 1)
            ->orderBy('nama', 'ASC')
            ->get()
            ->getResultArray();

        $programStudi = $db
            ->table('program_studi')
            ->where('aktif', 1)
            ->orderBy('nama', 'ASC')
            ->get()
            ->getResultArray();

        return view('pengajuan/surat_pengantar', [
            'periode'      => $periode,
            'mitra'        => $mitra,
            'jabatan'      => $jabatan,
            'programStudi' => $programStudi,
        ]);
    }

    /**
     * Menyimpan pengajuan Surat Pengantar.
     */
    public function simpan()
    {
        $userId = (int) session()->get('user_id');

        if ($userId <= 0) {
            return redirect()
                ->to('/login')
                ->with(
                    'error',
                    'Silakan login terlebih dahulu.'
                );
        }

        /*
         * Ambil kategori surat.
         */
        $kategoriPengantar = strtoupper(trim(
            (string) $this->request->getPost(
                'kategori_pengantar'
            )
        ));

        /*
         * Ambil jenis kegiatan.
         */
        $jenisKegiatan = strtoupper(trim(
            (string) $this->request->getPost(
                'jenis_kegiatan'
            )
        ));

        /*
         * Parse periode.
         *
         * Jika kosong atau bukan angka, nilainya NULL.
         * Service akan memastikan Mandiri tidak memakai periode.
         */
        $periodePost = $this->request->getPost('periode_id');

        $periodeId = is_scalar($periodePost)
            && trim((string) $periodePost) !== ''
            && is_numeric($periodePost)
                ? (int) $periodePost
                : null;

        /*
         * Mitra tetap digunakan oleh kedua kategori.
         */
        $mitraId = (int) $this->request->getPost('mitra_id');

        /*
         * Tanggal pelaksanaan khusus Magang Mandiri.
         *
         * Magang Fakultas tidak memakai kedua field ini.
         */
        $tanggalMulaiPost = $this->request->getPost(
            'tanggal_mulai'
        );

        $tanggalSelesaiPost = $this->request->getPost(
            'tanggal_selesai'
        );

        $tanggalMulai = is_scalar($tanggalMulaiPost)
            && trim((string) $tanggalMulaiPost) !== ''
                ? trim((string) $tanggalMulaiPost)
                : null;

        $tanggalSelesai = is_scalar($tanggalSelesaiPost)
            && trim((string) $tanggalSelesaiPost) !== ''
                ? trim((string) $tanggalSelesaiPost)
                : null;

        /*
         * Link bukti kegiatan.
         */
        $buktiKegiatanUrl = trim(
            (string) $this->request->getPost(
                'bukti_kegiatan_url'
            )
        );

        /*
         * Normalisasi data anggota.
         */
        $anggotaInput = $this->request->getPost('anggota');

        if (!is_array($anggotaInput)) {
            $anggotaInput = [];
        }

        $anggota = [];

        foreach ($anggotaInput as $item) {
            if (!is_array($item)) {
                continue;
            }

            $nama = trim(
                (string) ($item['nama'] ?? '')
            );

            $nidnNim = trim(
                (string) ($item['nidn_nim'] ?? '')
            );

            $jabatanId = (int) (
                $item['jabatan_id'] ?? 0
            );

            $programStudiId = (int) (
                $item['program_studi_id'] ?? 0
            );

            /*
             * Lewati baris anggota yang benar-benar kosong.
             */
            if (
                $nama === ''
                && $nidnNim === ''
                && $jabatanId === 0
                && $programStudiId === 0
            ) {
                continue;
            }

            $anggota[] = [
                'nama'             => $nama,
                'nidn_nim'         => $nidnNim,
                'jabatan_id'       => $jabatanId,
                'program_studi_id' => $programStudiId,
            ];
        }

        try {
            /*
             * Parameter harus sesuai dengan signature
             * SuratPengantarService::submit().
             */
            $pengajuanId = $this->suratPengantarService->submit(
                $userId,
                $kategoriPengantar,
                $jenisKegiatan,
                $periodeId,
                $mitraId,
                $tanggalMulai,
                $tanggalSelesai,
                $anggota,
                $buktiKegiatanUrl
            );

            $namaKategori = match ($kategoriPengantar) {
                'MAGANG_MANDIRI' => 'Surat Pengantar Magang Mandiri',
                'MAGANG_FAKULTAS' => 'Surat Pengantar Magang Fakultas',
                default => 'Surat Pengantar',
            };

            return redirect()
                ->to('/dashboard')
                ->with(
                    'success',
                    $namaKategori
                    . ' berhasil diajukan. ID pengajuan: '
                    . $pengajuanId
                    . '. Status: MENUNGGU.'
                );

        } catch (\Throwable $e) {
            log_message(
                'error',
                'Gagal mengajukan Surat Pengantar. '
                . 'User ID: ' . $userId
                . '. Kategori: ' . $kategoriPengantar
                . '. Error: ' . $e->getMessage()
            );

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
