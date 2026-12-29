<?php

namespace App\Controllers;

use App\Models\UserModel;
use App\Services\AuthService;
use App\Services\EmailVerificationService;
use CodeIgniter\Exceptions\PageNotFoundException;
use Throwable;

class AuthController extends BaseController
{
    private AuthService $authService;
    private EmailVerificationService $emailVerificationService;

    public function __construct()
    {
        $this->authService = new AuthService();
        $this->emailVerificationService = new EmailVerificationService();
    }

    public function login()
    {
        helper(['form']);

        return view('auth/login');
    }

    public function processLogin()
    {
        helper(['form']);

        $email = (string) $this->request->getPost('email');
        $password = (string) $this->request->getPost('password');

        try {
            $this->authService->login($email, $password);

            $session = service('session');

            $role = strtoupper(
                (string) $session->get('user_role')
            );

            if ($role === 'ADMIN') {
                return redirect()
                    ->to('/admin/pengajuan')
                    ->with('success', 'Login admin berhasil.');
            }

            return redirect()
                ->to('/dashboard')
                ->with('success', 'Login berhasil.');

        } catch (Throwable $e) {
            /*
             * AuthService hanya melempar kode ini setelah password benar.
             * Karena itu, pengguna boleh diarahkan ke proses verifikasi.
             */
            if (
                $e->getMessage() === AuthService::EMAIL_NOT_VERIFIED
            ) {
                $user = $this->authService->findByEmail($email);

                if (
                    $user !== null
                    && empty($user['email_verified_at'])
                    && (int) $user['active'] === 1
                ) {
                    service('session')->set([
                        'pending_email_verification_user_id' =>
                            (int) $user['id'],
                        'pending_email_verification_email' =>
                            $user['email'],
                    ]);

                    return redirect()
                        ->to('/verify-email')
                        ->with(
                            'error',
                            'Alamat email belum terverifikasi. '
                            . 'Masukkan kode yang dikirim ke email kamu.'
                        );
                }
            }

            return redirect()
                ->back()
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }

    public function register()
    {
        helper(['form']);

        return view('auth/register');
    }

    public function processRegister()
    {
        helper(['form']);

        $name = (string) $this->request->getPost('name');
        $email = (string) $this->request->getPost('email');
        $password = (string) $this->request->getPost('password');

        $passwordConfirmation = (string) $this->request->getPost(
            'password_confirmation'
        );

        if ($password !== $passwordConfirmation) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Konfirmasi password tidak cocok.');
        }

        /*
         * Tahap pertama: buat akun tanpa login otomatis.
         */
        try {
            $user = $this->authService->register(
                $name,
                $email,
                $password
            );
        } catch (Throwable $e) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', $e->getMessage());
        }

        /*
         * Simpan penanda sementara dalam session, bukan session login.
         * User belum dapat membuka halaman yang memerlukan autentikasi.
         */
        service('session')->set([
            'pending_email_verification_user_id' =>
                (int) $user['id'],
            'pending_email_verification_email' =>
                $user['email'],
        ]);

        /*
         * Tahap kedua: kirim kode verifikasi.
         *
         * Jika email gagal dikirim, akun tetap tersimpan tetapi belum
         * terverifikasi. Pengguna dapat mencoba mengirim ulang kode.
         */
        try {
            $this->emailVerificationService->sendCode(
                (int) $user['id']
            );

            return redirect()
                ->to('/verify-email')
                ->with(
                    'success',
                    'Akun berhasil dibuat. Kode verifikasi telah dikirim '
                    . 'ke alamat email kamu.'
                );
        } catch (Throwable $e) {
            return redirect()
                ->to('/verify-email')
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Menampilkan halaman verifikasi.
     */
    public function verifyEmail()
    {
        helper(['form']);

        $session = service('session');

        $userId = (int) $session->get(
            'pending_email_verification_user_id'
        );

        if ($userId <= 0) {
            return redirect()
                ->to('/register')
                ->with(
                    'error',
                    'Silakan buat akun terlebih dahulu untuk verifikasi email.'
                );
        }

        $user = (new UserModel())->find($userId);

        if ($user === null) {
            $this->clearPendingVerification();

            return redirect()
                ->to('/register')
                ->with(
                    'error',
                    'Akun tidak ditemukan. Silakan daftar kembali.'
                );
        }

        if (!empty($user['email_verified_at'])) {
            $this->clearPendingVerification();

            return redirect()
                ->to('/login')
                ->with(
                    'success',
                    'Alamat email sudah terverifikasi. Silakan masuk.'
                );
        }

        return view('auth/verify_email', [
            'email' => $user['email'],
        ]);
    }

    /**
     * Memproses kode verifikasi.
     */
    public function processVerifyEmail()
    {
        helper(['form']);

        $session = service('session');

        $userId = (int) $session->get(
            'pending_email_verification_user_id'
        );

        if ($userId <= 0) {
            return redirect()
                ->to('/register')
                ->with(
                    'error',
                    'Sesi verifikasi tidak ditemukan. Silakan daftar kembali.'
                );
        }

        $code = trim(
            (string) $this->request->getPost('code')
        );

        try {
            $this->emailVerificationService->verifyCode(
                $userId,
                $code
            );

            $this->clearPendingVerification();

            return redirect()
                ->to('/login')
                ->with(
                    'success',
                    'Alamat email berhasil diverifikasi. '
                    . 'Silakan masuk menggunakan akun kamu.'
                );

        } catch (Throwable $e) {
            return redirect()
                ->to('/verify-email')
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Mengirim ulang kode verifikasi.
     */
    public function resendVerificationCode()
    {
        $session = service('session');

        $userId = (int) $session->get(
            'pending_email_verification_user_id'
        );

        if ($userId <= 0) {
            return redirect()
                ->to('/register')
                ->with(
                    'error',
                    'Sesi verifikasi tidak ditemukan. Silakan daftar kembali.'
                );
        }

        try {
            $this->emailVerificationService->sendCode(
                $userId,
                true
            );

            return redirect()
                ->to('/verify-email')
                ->with(
                    'success',
                    'Kode verifikasi baru telah dikirim. '
                    . 'Silakan periksa kotak masuk email kamu.'
                );

        } catch (Throwable $e) {
            return redirect()
                ->to('/verify-email')
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Menghapus data verifikasi sementara dari session.
     */
    private function clearPendingVerification(): void
    {
        service('session')->remove([
            'pending_email_verification_user_id',
            'pending_email_verification_email',
        ]);
    }

    public function logout()
    {
        $this->authService->logout();

        return redirect()
            ->to('/login')
            ->with('success', 'Kamu sudah logout.');
    }

    /**
     * Dashboard hanya menampilkan pengajuan milik user yang login.
     */
    public function dashboard()
    {
        $user = $this->authService->getCurrentUser();

        if ($user === null) {
            return redirect()->to('/login');
        }

        $role = strtoupper(
            (string) service('session')->get('user_role')
        );

        if ($role === 'ADMIN') {
            return redirect()->to('/admin/pengajuan');
        }

        $pengajuanModel = new \App\Models\PengajuanModel();

        $pengajuan = $pengajuanModel
            ->select(
                'pengajuan.*,
                 jenis_surat.nama AS jenis_surat_nama,
                 jenis_surat.kode AS jenis_surat_kode,
                 surat.id AS surat_id,
                 surat.nomor_surat AS nomor_surat,
                 surat.docx_path AS docx_path,
                 surat.pdf_path AS pdf_path'
            )
            ->join(
                'jenis_surat',
                'jenis_surat.id = pengajuan.jenis_surat_id'
            )
            ->join(
                'surat',
                'surat.pengajuan_id = pengajuan.id',
                'left'
            )
            ->where('pengajuan.user_id', (int) $user['id'])
            ->orderBy('pengajuan.created_at', 'DESC')
            ->findAll();

        return view('dashboard/index', [
            'user' => $user,
            'pengajuan' => $pengajuan,
        ]);
    }

    /**
     * Detail pengajuan hanya dapat diakses oleh pemilik pengajuan.
     */
    public function detailPengajuan(int $id)
    {
        $user = $this->authService->getCurrentUser();

        if ($user === null) {
            return redirect()->to('/login');
        }

        $db = db_connect();

        $pengajuan = $db
            ->table('pengajuan p')
            ->select(
                'p.*,
                 js.nama AS jenis_surat_nama,
                 js.kode AS jenis_surat_kode,
                 s.id AS surat_id,
                 s.nomor_surat AS nomor_surat,
                 s.docx_path AS docx_path,
                 s.pdf_path AS pdf_path'
            )
            ->join(
                'jenis_surat js',
                'js.id = p.jenis_surat_id'
            )
            ->join(
                'surat s',
                's.pengajuan_id = p.id',
                'left'
            )
            ->where('p.id', $id)
            ->where('p.user_id', (int) $user['id'])
            ->orderBy('s.id', 'DESC')
            ->get()
            ->getRowArray();

        if ($pengajuan === null) {
            throw PageNotFoundException::forPageNotFound(
                'Pengajuan tidak ditemukan atau bukan milik akun ini.'
            );
        }

        $suratTugas = $db
            ->table('pengajuan_surat_tugas')
            ->where('pengajuan_id', $id)
            ->get()
            ->getRowArray();

        $anggota = $db
            ->table('pengajuan_anggota')
            ->where('pengajuan_id', $id)
            ->orderBy('urutan', 'ASC')
            ->get()
            ->getResultArray();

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

        return view('dashboard/detail_pengajuan', [
            'user'       => $user,
            'pengajuan'  => $pengajuan,
            'suratTugas' => $suratTugas,
            'anggota'    => $anggota,
            'logs'       => $logs,
        ]);
    }

    /**
     * Halaman riwayat pengajuan milik pengguna yang sedang login.
     */
    public function riwayatPengajuan()
    {
        $user = $this->authService->getCurrentUser();

        if ($user === null) {
            return redirect()->to('/login');
        }

        $pengajuanModel = new \App\Models\PengajuanModel();

        $pengajuan = $pengajuanModel
            ->select(
                'pengajuan.*,
                 jenis_surat.nama AS jenis_surat_nama,
                 jenis_surat.kode AS jenis_surat_kode,
                 surat.id AS surat_id,
                 surat.nomor_surat AS nomor_surat,
                 surat.docx_path AS docx_path,
                 surat.pdf_path AS pdf_path'
            )
            ->join(
                'jenis_surat',
                'jenis_surat.id = pengajuan.jenis_surat_id'
            )
            ->join(
                'surat',
                'surat.pengajuan_id = pengajuan.id',
                'left'
            )
            ->where(
                'pengajuan.user_id',
                (int) $user['id']
            )
            ->orderBy(
                'pengajuan.created_at',
                'DESC'
            )
            ->findAll();

        return view('dashboard/riwayat', [
            'user' => $user,
            'pengajuan' => $pengajuan,
        ]);
    }

    /**
     * Unduh DOCX atau PDF dari pengajuan milik pengguna yang login.
     * ID di URL merupakan ID pengajuan, bukan ID surat.
     */
    public function downloadDokumen(
        int $pengajuanId,
        string $format
    ) {
        $user = $this->authService->getCurrentUser();

        if ($user === null) {
            return redirect()->to('/login');
        }

        $format = strtolower(trim($format));

        if (!in_array($format, ['docx', 'pdf'], true)) {
            throw PageNotFoundException::forPageNotFound(
                'Format dokumen tidak valid.'
            );
        }

        $db = db_connect();

        $surat = $db
            ->table('surat s')
            ->select(
                's.id,
                 s.pengajuan_id,
                 s.docx_path,
                 s.pdf_path'
            )
            ->join(
                'pengajuan p',
                'p.id = s.pengajuan_id'
            )
            ->where('s.pengajuan_id', $pengajuanId)
            ->where('p.user_id', (int) $user['id'])
            ->where('p.status', 'DISETUJUI')
            ->orderBy('s.id', 'DESC')
            ->get()
            ->getRowArray();

        if ($surat === null) {
            throw PageNotFoundException::forPageNotFound(
                'Dokumen tidak ditemukan atau bukan milik akun ini.'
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
            throw PageNotFoundException::forPageNotFound(
                'File dokumen belum tersedia.'
            );
        }

        /*
         * File hanya boleh diunduh dari direktori writable/surat.
         */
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
            || strtolower(
                pathinfo($fullPath, PATHINFO_EXTENSION)
            ) !== $format
        ) {
            throw PageNotFoundException::forPageNotFound(
                'File dokumen tidak ditemukan.'
            );
        }

        return $this->response
            ->download($fullPath, null)
            ->setFileName(basename($fullPath));
    }
}
