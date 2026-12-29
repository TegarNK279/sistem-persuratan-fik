<?php

namespace App\Controllers;

use CodeIgniter\Database\BaseConnection;

class MasterDataController extends BaseController
{
    private BaseConnection $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    /**
     * Halaman utama master data.
     */
    public function index()
    {
        return redirect()->to('/admin/master-data/mitra');
    }

    /**
     * MENAMPILKAN DAFTAR MITRA DAN FORM EDIT.
     */
    public function mitra()
    {
        helper(['form']);

        $mitra = $this->db
            ->table('mitra_magang')
            ->orderBy('nama_mitra', 'ASC')
            ->get()
            ->getResultArray();

        $editMitra = null;
        $editId = (int) $this->request->getGet('edit');

        if ($editId > 0) {
            $editMitra = $this->db
                ->table('mitra_magang')
                ->where('id', $editId)
                ->get()
                ->getRowArray();

            if ($editMitra === null) {
                return redirect()
                    ->to('/admin/master-data/mitra')
                    ->with('error', 'Mitra tidak ditemukan.');
            }
        }

        return view('admin/master_data/mitra', [
            'mitra'     => $mitra,
            'editMitra' => $editMitra,
        ]);
    }

    /**
     * MENAMBAHKAN MITRA MAGANG.
     */
    public function simpanMitra()
    {
        $namaMitra = trim(
            (string) $this->request->getPost('nama_mitra')
        );

        $alamat = trim(
            (string) $this->request->getPost('alamat')
        );

        if ($namaMitra === '') {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Nama mitra wajib diisi.');
        }

        if (mb_strlen($namaMitra) > 200) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Nama mitra maksimal 200 karakter.');
        }

        if ($alamat === '') {
            $alamat = null;
        }

        $existing = $this->db
            ->table('mitra_magang')
            ->where('nama_mitra', $namaMitra)
            ->get()
            ->getRowArray();

        if ($existing !== null) {
            return redirect()
                ->back()
                ->withInput()
                ->with(
                    'error',
                    'Nama mitra sudah terdaftar. '
                    . 'Periksa daftar mitra terlebih dahulu.'
                );
        }

        $now = date('Y-m-d H:i:s');

        $inserted = $this->db
            ->table('mitra_magang')
            ->insert([
                'nama_mitra' => $namaMitra,
                'alamat'     => $alamat,
                'aktif'      => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

        if ($inserted === false) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Gagal menyimpan data mitra.');
        }

        return redirect()
            ->to('/admin/master-data/mitra')
            ->with('success', 'Mitra magang berhasil ditambahkan.');
    }

    /**
     * MEMPERBARUI DATA MITRA.
     */
    public function updateMitra(int $id)
    {
        $editUrl = site_url('/admin/master-data/mitra')
            . '?edit=' . $id;

        $namaMitra = trim(
            (string) $this->request->getPost('nama_mitra')
        );

        $alamat = trim(
            (string) $this->request->getPost('alamat')
        );

        if ($namaMitra === '') {
            return redirect()
                ->to($editUrl)
                ->withInput()
                ->with('error', 'Nama mitra wajib diisi.');
        }

        if (mb_strlen($namaMitra) > 200) {
            return redirect()
                ->to($editUrl)
                ->withInput()
                ->with('error', 'Nama mitra maksimal 200 karakter.');
        }

        if ($alamat === '') {
            $alamat = null;
        }

        $mitra = $this->db
            ->table('mitra_magang')
            ->where('id', $id)
            ->get()
            ->getRowArray();

        if ($mitra === null) {
            return redirect()
                ->to('/admin/master-data/mitra')
                ->with('error', 'Mitra yang akan diedit tidak ditemukan.');
        }

        /*
         * Cegah nama mitra duplikat,
         * tetapi izinkan nama tetap sama pada data itu sendiri.
         */
        $duplikat = $this->db
            ->table('mitra_magang')
            ->where('nama_mitra', $namaMitra)
            ->where('id !=', $id)
            ->countAllResults();

        if ($duplikat > 0) {
            return redirect()
                ->to($editUrl)
                ->withInput()
                ->with(
                    'error',
                    'Nama mitra sudah digunakan oleh mitra lain.'
                );
        }

        $updated = $this->db
            ->table('mitra_magang')
            ->where('id', $id)
            ->update([
                'nama_mitra' => $namaMitra,
                'alamat'     => $alamat,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

        if ($updated === false) {
            return redirect()
                ->to($editUrl)
                ->withInput()
                ->with('error', 'Gagal memperbarui data mitra.');
        }

        return redirect()
            ->to('/admin/master-data/mitra')
            ->with('success', 'Data mitra berhasil diperbarui.');
    }

    /**
     * MENGAKTIFKAN ATAU MENONAKTIFKAN MITRA.
     */
    public function toggleMitra(int $id)
    {
        $mitra = $this->db
            ->table('mitra_magang')
            ->where('id', $id)
            ->get()
            ->getRowArray();

        if ($mitra === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(
                'Mitra tidak ditemukan.'
            );
        }

        $statusBaru = (int) $mitra['aktif'] === 1 ? 0 : 1;

        $updated = $this->db
            ->table('mitra_magang')
            ->where('id', $id)
            ->update([
                'aktif'      => $statusBaru,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

        if ($updated === false) {
            return redirect()
                ->to('/admin/master-data/mitra')
                ->with('error', 'Gagal mengubah status mitra.');
        }

        return redirect()
            ->to('/admin/master-data/mitra')
            ->with(
                'success',
                $statusBaru === 1
                    ? 'Mitra berhasil diaktifkan.'
                    : 'Mitra berhasil dinonaktifkan.'
            );
    }

    /**
     * MENAMPILKAN DAFTAR PERIODE MAGANG.
     */
    public function periode()
    {
        $periode = $this->db
            ->table('periode_magang')
            ->orderBy('tahun_mulai', 'DESC')
            ->orderBy('semester', 'ASC')
            ->get()
            ->getResultArray();

        return view('admin/master_data/periode', [
            'periode' => $periode,
        ]);
    }

    /**
     * MENAMBAHKAN PERIODE MAGANG.
     */
    public function simpanPeriode()
    {
        $semester = strtoupper(
            trim((string) $this->request->getPost('semester'))
        );

        $tahunMulai = (int) $this->request->getPost('tahun_mulai');
        $tahunSelesai = (int) $this->request->getPost('tahun_selesai');

        if (!in_array($semester, ['GASAL', 'GENAP'], true)) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Semester harus Gasal atau Genap.');
        }

        if (
            $tahunMulai < 1901
            || $tahunMulai > 2155
            || $tahunSelesai < 1901
            || $tahunSelesai > 2155
        ) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Tahun periode tidak valid.');
        }

        if ($tahunSelesai < $tahunMulai) {
            return redirect()
                ->back()
                ->withInput()
                ->with(
                    'error',
                    'Tahun selesai tidak boleh lebih awal '
                    . 'daripada tahun mulai.'
                );
        }

        $existing = $this->db
            ->table('periode_magang')
            ->where('semester', $semester)
            ->where('tahun_mulai', $tahunMulai)
            ->where('tahun_selesai', $tahunSelesai)
            ->get()
            ->getRowArray();

        if ($existing !== null) {
            return redirect()
                ->back()
                ->withInput()
                ->with(
                    'error',
                    'Periode dengan semester dan tahun tersebut '
                    . 'sudah terdaftar.'
                );
        }

        $now = date('Y-m-d H:i:s');

        $inserted = $this->db
            ->table('periode_magang')
            ->insert([
                'semester'      => $semester,
                'tahun_mulai'   => $tahunMulai,
                'tahun_selesai' => $tahunSelesai,
                'aktif'         => 1,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);

        if ($inserted === false) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Gagal menyimpan periode magang.');
        }

        return redirect()
            ->to('/admin/master-data/periode')
            ->with('success', 'Periode magang berhasil ditambahkan.');
    }

    /**
     * MENGAKTIFKAN ATAU MENONAKTIFKAN PERIODE.
     */
    public function togglePeriode(int $id)
    {
        $periode = $this->db
            ->table('periode_magang')
            ->where('id', $id)
            ->get()
            ->getRowArray();

        if ($periode === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(
                'Periode magang tidak ditemukan.'
            );
        }

        $statusBaru = (int) $periode['aktif'] === 1 ? 0 : 1;

        $updated = $this->db
            ->table('periode_magang')
            ->where('id', $id)
            ->update([
                'aktif'      => $statusBaru,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

        if ($updated === false) {
            return redirect()
                ->to('/admin/master-data/periode')
                ->with('error', 'Gagal mengubah status periode.');
        }

        return redirect()
            ->to('/admin/master-data/periode')
            ->with(
                'success',
                $statusBaru === 1
                    ? 'Periode berhasil diaktifkan.'
                    : 'Periode berhasil dinonaktifkan.'
            );
    }

    /**
     * MENAMPILKAN TIMELINE UNTUK SATU PERIODE.
     */
    public function timeline(int $periodeId)
    {
        helper(['form']);

        $periode = $this->db
            ->table('periode_magang')
            ->where('id', $periodeId)
            ->get()
            ->getRowArray();

        if ($periode === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(
                'Periode magang tidak ditemukan.'
            );
        }

        $timeline = $this->db
            ->table('timeline_magang')
            ->where('periode_id', $periodeId)
            ->orderBy('urutan', 'ASC')
            ->get()
            ->getResultArray();

        $editTimeline = null;
        $editId = (int) $this->request->getGet('edit');

        if ($editId > 0) {
            $editTimeline = $this->db
                ->table('timeline_magang')
                ->where('id', $editId)
                ->where('periode_id', $periodeId)
                ->get()
                ->getRowArray();

            if ($editTimeline === null) {
                return redirect()
                    ->to(
                        "/admin/master-data/periode/{$periodeId}/timeline"
                    )
                    ->with('error', 'Timeline tidak ditemukan.');
            }
        }

        return view('admin/master_data/timeline', [
            'periode'      => $periode,
            'timeline'     => $timeline,
            'editTimeline' => $editTimeline,
        ]);
    }

    /**
     * MENAMBAHKAN KEGIATAN TIMELINE.
     */
    public function simpanTimeline(int $periodeId)
    {
        $periode = $this->db
            ->table('periode_magang')
            ->where('id', $periodeId)
            ->get()
            ->getRowArray();

        if ($periode === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(
                'Periode magang tidak ditemukan.'
            );
        }

        $urutan = (int) $this->request->getPost('urutan');

        $kegiatan = trim(
            (string) $this->request->getPost('kegiatan')
        );

        $waktuPelaksanaan = trim(
            (string) $this->request->getPost('waktu_pelaksanaan')
        );

        if ($urutan <= 0) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Urutan timeline harus lebih dari nol.');
        }

        if ($kegiatan === '') {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Nama kegiatan wajib diisi.');
        }

        if ($waktuPelaksanaan === '') {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Waktu pelaksanaan wajib diisi.');
        }

        if (mb_strlen($waktuPelaksanaan) > 255) {
            return redirect()
                ->back()
                ->withInput()
                ->with(
                    'error',
                    'Waktu pelaksanaan maksimal 255 karakter.'
                );
        }

        $existing = $this->db
            ->table('timeline_magang')
            ->where('periode_id', $periodeId)
            ->where('urutan', $urutan)
            ->get()
            ->getRowArray();

        if ($existing !== null) {
            return redirect()
                ->back()
                ->withInput()
                ->with(
                    'error',
                    'Urutan tersebut sudah digunakan pada periode ini.'
                );
        }

        $now = date('Y-m-d H:i:s');

        $inserted = $this->db
            ->table('timeline_magang')
            ->insert([
                'periode_id'        => $periodeId,
                'urutan'            => $urutan,
                'kegiatan'          => $kegiatan,
                'waktu_pelaksanaan' => $waktuPelaksanaan,
                'aktif'             => 1,
                'created_at'        => $now,
                'updated_at'        => $now,
            ]);

        if ($inserted === false) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Gagal menyimpan timeline magang.');
        }

        return redirect()
            ->to("/admin/master-data/periode/{$periodeId}/timeline")
            ->with('success', 'Timeline magang berhasil ditambahkan.');
    }

    /**
     * MEMPERBARUI TIMELINE.
     */
    public function updateTimeline(int $periodeId, int $id)
    {
        $editUrl = site_url(
            "/admin/master-data/periode/{$periodeId}/timeline"
        ) . '?edit=' . $id;

        $periode = $this->db
            ->table('periode_magang')
            ->where('id', $periodeId)
            ->get()
            ->getRowArray();

        if ($periode === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(
                'Periode magang tidak ditemukan.'
            );
        }

        $timeline = $this->db
            ->table('timeline_magang')
            ->where('id', $id)
            ->where('periode_id', $periodeId)
            ->get()
            ->getRowArray();

        if ($timeline === null) {
            return redirect()
                ->to(
                    "/admin/master-data/periode/{$periodeId}/timeline"
                )
                ->with('error', 'Timeline yang diedit tidak ditemukan.');
        }

        $urutan = (int) $this->request->getPost('urutan');

        $kegiatan = trim(
            (string) $this->request->getPost('kegiatan')
        );

        $waktuPelaksanaan = trim(
            (string) $this->request->getPost('waktu_pelaksanaan')
        );

        if ($urutan <= 0) {
            return redirect()
                ->to($editUrl)
                ->withInput()
                ->with('error', 'Urutan timeline harus lebih dari nol.');
        }

        if ($kegiatan === '') {
            return redirect()
                ->to($editUrl)
                ->withInput()
                ->with('error', 'Nama kegiatan wajib diisi.');
        }

        if (mb_strlen($kegiatan) > 65535) {
            return redirect()
                ->to($editUrl)
                ->withInput()
                ->with('error', 'Nama kegiatan terlalu panjang.');
        }

        if ($waktuPelaksanaan === '') {
            return redirect()
                ->to($editUrl)
                ->withInput()
                ->with('error', 'Waktu pelaksanaan wajib diisi.');
        }

        if (mb_strlen($waktuPelaksanaan) > 255) {
            return redirect()
                ->to($editUrl)
                ->withInput()
                ->with(
                    'error',
                    'Waktu pelaksanaan maksimal 255 karakter.'
                );
        }

        /*
         * Urutan tidak boleh sama dengan timeline lain
         * di dalam periode yang sama.
         */
        $duplikatUrutan = $this->db
            ->table('timeline_magang')
            ->where('periode_id', $periodeId)
            ->where('urutan', $urutan)
            ->where('id !=', $id)
            ->countAllResults();

        if ($duplikatUrutan > 0) {
            return redirect()
                ->to($editUrl)
                ->withInput()
                ->with(
                    'error',
                    'Urutan tersebut sudah digunakan pada periode ini.'
                );
        }

        $updated = $this->db
            ->table('timeline_magang')
            ->where('id', $id)
            ->where('periode_id', $periodeId)
            ->update([
                'urutan'            => $urutan,
                'kegiatan'          => $kegiatan,
                'waktu_pelaksanaan' => $waktuPelaksanaan,
                'updated_at'        => date('Y-m-d H:i:s'),
            ]);

        if ($updated === false) {
            return redirect()
                ->to($editUrl)
                ->withInput()
                ->with('error', 'Gagal memperbarui timeline.');
        }

        return redirect()
            ->to(
                "/admin/master-data/periode/{$periodeId}/timeline"
            )
            ->with('success', 'Timeline berhasil diperbarui.');
    }

    /**
     * MENGAKTIFKAN ATAU MENONAKTIFKAN TIMELINE.
     */
    public function toggleTimeline(int $id)
    {
        $timeline = $this->db
            ->table('timeline_magang')
            ->where('id', $id)
            ->get()
            ->getRowArray();

        if ($timeline === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(
                'Timeline magang tidak ditemukan.'
            );
        }

        $statusBaru = (int) $timeline['aktif'] === 1 ? 0 : 1;

        $updated = $this->db
            ->table('timeline_magang')
            ->where('id', $id)
            ->update([
                'aktif'      => $statusBaru,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

        $periodeId = (int) $timeline['periode_id'];

        if ($updated === false) {
            return redirect()
                ->to(
                    "/admin/master-data/periode/{$periodeId}/timeline"
                )
                ->with('error', 'Gagal mengubah status timeline.');
        }

        return redirect()
            ->to(
                "/admin/master-data/periode/{$periodeId}/timeline"
            )
            ->with(
                'success',
                $statusBaru === 1
                    ? 'Timeline berhasil diaktifkan.'
                    : 'Timeline berhasil dinonaktifkan.'
            );
    }
}