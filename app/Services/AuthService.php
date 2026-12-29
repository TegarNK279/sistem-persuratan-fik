<?php

namespace App\Services;

use App\Models\UserModel;
use RuntimeException;

class AuthService
{
    public const EMAIL_NOT_VERIFIED = 'EMAIL_NOT_VERIFIED';

    private UserModel $userModel;

    public function __construct()
    {
        $this->userModel = new UserModel();
    }

    /**
     * Registrasi pengguna baru.
     * Pendaftaran dari form publik selalu menghasilkan role USER.
     */
    public function register(
        string $name,
        string $email,
        string $password
    ): array {
        $name = trim($name);
        $email = strtolower(trim($email));

        if ($name === '') {
            throw new RuntimeException('Nama wajib diisi.');
        }

        if (mb_strlen($name) > 150) {
            throw new RuntimeException(
                'Nama maksimal 150 karakter.'
            );
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Format email tidak valid.');
        }

        if (strlen($email) > 150) {
            throw new RuntimeException(
                'Alamat email maksimal 150 karakter.'
            );
        }

        if (strlen($password) < 8) {
            throw new RuntimeException(
                'Password minimal 8 karakter.'
            );
        }

        $existingUser = $this->userModel
            ->where('email', $email)
            ->first();

        if ($existingUser !== null) {
            throw new RuntimeException(
                'Email sudah terdaftar. Silakan masuk atau gunakan email lain.'
            );
        }

        $userId = $this->userModel->insert([
            'name'              => $name,
            'email'             => $email,
            'password_hash'     => password_hash(
                $password,
                PASSWORD_DEFAULT
            ),
            'google_id'         => null,
            'role'              => 'USER',
            'active'            => 1,
            'email_verified_at' => null,
            'last_login_at'     => null,
        ], true);

        if (!$userId) {
            throw new RuntimeException('Gagal membuat akun.');
        }

        $user = $this->userModel->find($userId);

        if ($user === null) {
            throw new RuntimeException(
                'Akun berhasil dibuat tetapi data tidak ditemukan.'
            );
        }

        return $user;
    }

    /**
     * Cari akun berdasarkan email.
     */
    public function findByEmail(string $email): ?array
    {
        $email = strtolower(trim($email));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        $user = $this->userModel
            ->where('email', $email)
            ->first();

        return $user ?: null;
    }

    /**
     * Login menggunakan email dan password.
     */
    public function login(
        string $email,
        string $password
    ): array {
        $email = strtolower(trim($email));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException(
                'Email atau password salah.'
            );
        }

        $user = $this->userModel
            ->where('email', $email)
            ->first();

        if ($user === null) {
            throw new RuntimeException(
                'Email atau password salah.'
            );
        }

        if ((int) $user['active'] !== 1) {
            throw new RuntimeException(
                'Akun sedang dinonaktifkan.'
            );
        }

        /*
         * Akun dengan login password wajib memiliki password yang benar.
         * Akun Google-only dapat memiliki password_hash NULL.
         */
        if (
            empty($user['password_hash'])
            || !password_verify(
                $password,
                $user['password_hash']
            )
        ) {
            throw new RuntimeException(
                'Email atau password salah.'
            );
        }

        /*
         * Jangan membuat sesi sebelum email terverifikasi.
         * Pemeriksaan ini dilakukan setelah password benar supaya
         * status verifikasi tidak membocorkan informasi akun.
         */
        if (empty($user['email_verified_at'])) {
            throw new RuntimeException(
                self::EMAIL_NOT_VERIFIED
            );
        }

        /*
         * Regenerasi session ID untuk mencegah session fixation.
         */
        $session = service('session');
        $session->regenerate(true);

        $session->remove([
            'pending_email_verification_user_id',
            'pending_email_verification_email',
        ]);

        $session->set([
            'user_id'    => (int) $user['id'],
            'user_name'  => $user['name'],
            'user_email' => $user['email'],
            'user_role'  => $user['role'],
            'logged_in'  => true,
        ]);

        $now = date('Y-m-d H:i:s');

        $this->userModel->update(
            $user['id'],
            [
                'last_login_at' => $now,
            ]
        );

        $user['last_login_at'] = $now;

        return $user;
    }

    /**
     * Mengecek apakah pengguna sedang login.
     */
    public function isLoggedIn(): bool
    {
        return (bool) service('session')->get('logged_in');
    }

    /**
     * Mengambil pengguna yang sedang login.
     */
    public function getCurrentUser(): ?array
    {
        if (!$this->isLoggedIn()) {
            return null;
        }

        $userId = service('session')->get('user_id');

        if (!$userId) {
            return null;
        }

        $user = $this->userModel->find($userId);

        if ($user === null) {
            service('session')->destroy();

            return null;
        }

        if ((int) $user['active'] !== 1) {
            service('session')->destroy();

            return null;
        }

        /*
         * Perlindungan tambahan apabila status verifikasi akun berubah.
         */
        if (empty($user['email_verified_at'])) {
            service('session')->destroy();

            return null;
        }

        return $user;
    }

    /**
     * Mengecek apakah pengguna yang sedang login merupakan admin.
     */
    public function isAdmin(): bool
    {
        $user = $this->getCurrentUser();

        if ($user === null) {
            return false;
        }

        return strtoupper($user['role']) === 'ADMIN';
    }

    /**
     * Logout pengguna.
     */
    public function logout(): void
    {
        service('session')->destroy();
    }
}
