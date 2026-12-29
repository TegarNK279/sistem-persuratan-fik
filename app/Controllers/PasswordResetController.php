<?php

namespace App\Controllers;

use App\Services\PasswordResetService;
use Throwable;

class PasswordResetController extends BaseController
{
    private PasswordResetService $passwordResetService;

    public function __construct()
    {
        $this->passwordResetService = new PasswordResetService();
    }

    /**
     * Halaman permintaan reset password.
     */
    public function requestForm()
    {
        helper(['form']);

        return view('auth/forgot_password');
    }

    /**
     * Memproses permintaan tautan reset.
     */
    public function sendLink()
    {
        helper(['form']);

        $email = strtolower(
            trim((string) $this->request->getPost('email'))
        );

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Masukkan alamat email yang valid.');
        }

        // Maksimal 5 permintaan per IP dalam 15 menit.
        $ip = (string) $this->request->getIPAddress();

        $throttler = service('throttler');

        $allowed = $throttler->check(
            'password-reset-' . hash('sha256', $ip),
            5,
            900
        );

        if (!$allowed) {
            return redirect()
                ->back()
                ->withInput()
                ->with(
                    'error',
                    'Terlalu banyak permintaan. Silakan coba kembali nanti.'
                );
        }

        try {
            $this->passwordResetService->sendResetLink($email);

        } catch (Throwable $e) {
            log_message(
                'error',
                'Permintaan reset password gagal: '
                . $e->getMessage()
            );
        }

        /*
         * Pesan dibuat sama, baik email ditemukan maupun tidak.
         * Ini mencegah orang mengetahui email yang terdaftar.
         */
        return redirect()
            ->to('/lupa-password')
            ->with(
                'success',
                'Jika email terdaftar dan akun aktif, '
                . 'tautan reset password akan dikirim. '
                . 'Tautan berlaku selama 15 menit. '
                . 'Periksa juga folder Spam.'
            );
    }

    /**
     * Halaman pembuatan password baru.
     */
    public function resetForm(string $token)
    {
        helper(['form']);

        if (!$this->passwordResetService->isTokenValid($token)) {
            return redirect()
                ->to('/lupa-password')
                ->with(
                    'error',
                    'Tautan reset tidak valid atau sudah kedaluwarsa. '
                    . 'Silakan minta tautan baru.'
                );
        }

        return view('auth/reset_password', [
            'token' => $token,
        ]);
    }

    /**
     * Memproses password baru.
     */
    public function updatePassword()
    {
        helper(['form']);

        $token = (string) $this->request->getPost('token');

        $password = (string) $this->request->getPost('password');

        $confirmation = (string) $this->request->getPost(
            'password_confirmation'
        );

        if (strlen($password) < 8) {
            return redirect()
                ->back()
                ->withInput()
                ->with(
                    'error',
                    'Password baru minimal 8 karakter.'
                );
        }

        if ($password !== $confirmation) {
            return redirect()
                ->back()
                ->withInput()
                ->with(
                    'error',
                    'Konfirmasi password tidak cocok.'
                );
        }

        $success = $this->passwordResetService->resetPassword(
            $token,
            $password
        );

        if (!$success) {
            return redirect()
                ->to('/lupa-password')
                ->with(
                    'error',
                    'Tautan reset tidak valid, sudah digunakan, '
                    . 'atau telah kedaluwarsa. Silakan minta tautan baru.'
                );
        }

        return redirect()
            ->to('/login')
            ->with(
                'success',
                'Password berhasil diperbarui. Silakan masuk menggunakan password baru.'
            );
    }
}