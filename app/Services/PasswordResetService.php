<?php

namespace App\Services;

use Throwable;

class PasswordResetService
{
    /**
     * Membuat token dan mengirim tautan reset password.
     *
     * Token asli hanya dikirim melalui email.
     * Database menyimpan SHA-256 dari token tersebut.
     */
    public function sendResetLink(string $email): void
    {
        $email = strtolower(trim($email));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        $db = db_connect();

        // Hanya akun aktif yang dapat meminta reset.
        $user = $db->table('users')
            ->select('id, name, email')
            ->where('email', $email)
            ->where('active', 1)
            ->get()
            ->getRowArray();

        // Tidak memberikan informasi apakah email terdaftar.
        if ($user === null) {
            return;
        }

        // Token acak 64 karakter.
        $plainToken = bin2hex(random_bytes(32));

        // Hanya hash token yang masuk database.
        $tokenHash = hash('sha256', $plainToken);

        $now = date('Y-m-d H:i:s');

        // Masa berlaku token tepat 15 menit.
        $expiresAt = date(
            'Y-m-d H:i:s',
            time() + (15 * 60)
        );

        // Perbarui token yang ada atau buat token baru.
        $existing = $db->table('password_reset_tokens')
            ->where('user_id', (int) $user['id'])
            ->get()
            ->getRowArray();

        $tokenData = [
            'token_hash' => $tokenHash,
            'expires_at' => $expiresAt,
            'used_at'    => null,
            'updated_at' => $now,
        ];

        if ($existing !== null) {
            $db->table('password_reset_tokens')
                ->where('id', (int) $existing['id'])
                ->update($tokenData);
        } else {
            $db->table('password_reset_tokens')->insert([
                'user_id'    => (int) $user['id'],
                'token_hash' => $tokenHash,
                'expires_at' => $expiresAt,
                'used_at'    => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // URL menggunakan baseURL dari konfigurasi aplikasi.
        $resetUrl = site_url(
            'reset-password/' . $plainToken
        );

        $mailer = service('email');

        $sent = false;

        try {
            $mailer->clear(true);

            $emailConfig = config('Email');

            if (!empty($emailConfig->fromEmail)) {
                $mailer->setFrom(
                    $emailConfig->fromEmail,
                    $emailConfig->fromName ?: 'Sistem Persuratan FIK'
                );
            }

            $mailer->setTo($user['email']);

            $mailer->setSubject(
                'Reset Password - Sistem Persuratan FIK AMIKOM'
            );

            $mailer->setMailType('html');

            $mailer->setMessage(view(
                'auth/emails/password_reset',
                [
                    'name'     => $user['name'],
                    'resetUrl' => $resetUrl,
                ]
            ));

            $mailer->setAltMessage(
                "Halo {$user['name']},\n\n"
                . "Kami menerima permintaan reset password.\n"
                . "Buka tautan berikut untuk membuat password baru:\n"
                . $resetUrl
                . "\n\nTautan berlaku selama 15 menit."
            );

            $sent = $mailer->send(false);

        } catch (Throwable $e) {
            log_message(
                'error',
                'Pengiriman email reset password gagal: '
                . $e->getMessage()
            );

        } finally {
            $mailer->clear(true);
        }

        // Jika email gagal dikirim, hapus token yang baru dibuat.
        if (!$sent) {
            $db->table('password_reset_tokens')
                ->where('token_hash', $tokenHash)
                ->delete();

            log_message(
                'error',
                'Email reset password tidak berhasil dikirim. Periksa konfigurasi SMTP.'
            );
        }
    }

    /**
     * Memastikan token masih valid dan belum pernah digunakan.
     */
    public function isTokenValid(string $token): bool
    {
        $tokenHash = $this->getTokenHash($token);

        if ($tokenHash === null) {
            return false;
        }

        $now = date('Y-m-d H:i:s');

        $result = db_connect()->query(
            'SELECT prt.id
             FROM password_reset_tokens prt
             INNER JOIN users u ON u.id = prt.user_id
             WHERE prt.token_hash = ?
               AND prt.used_at IS NULL
               AND prt.expires_at > ?
               AND u.active = 1
             LIMIT 1',
            [$tokenHash, $now]
        )->getRowArray();

        return $result !== null;
    }

    /**
     * Mengganti password menggunakan token yang valid.
     */
    public function resetPassword(
        string $token,
        string $newPassword
    ): bool {
        if (strlen($newPassword) < 8) {
            return false;
        }

        $tokenHash = $this->getTokenHash($token);

        if ($tokenHash === null) {
            return false;
        }

        $db = db_connect();

        $db->transBegin();

        try {
            $now = date('Y-m-d H:i:s');

            /*
             * FOR UPDATE mengunci catatan token selama transaksi,
             * mencegah satu token dipakai bersamaan.
             */
            $reset = $db->query(
                'SELECT prt.id, prt.user_id
                 FROM password_reset_tokens prt
                 INNER JOIN users u ON u.id = prt.user_id
                 WHERE prt.token_hash = ?
                   AND prt.used_at IS NULL
                   AND prt.expires_at > ?
                   AND u.active = 1
                 LIMIT 1
                 FOR UPDATE',
                [$tokenHash, $now]
            )->getRowArray();

            if ($reset === null) {
                $db->transRollback();
                return false;
            }

            // Password menggunakan mekanisme hashing PHP.
            $db->table('users')
                ->where('id', (int) $reset['user_id'])
                ->where('active', 1)
                ->update([
                    'password_hash' => password_hash(
                        $newPassword,
                        PASSWORD_DEFAULT
                    ),
                    'updated_at' => $now,
                ]);

            if ($db->affectedRows() !== 1) {
                $db->transRollback();
                return false;
            }

            // Tandai token sebagai sudah digunakan.
            $db->table('password_reset_tokens')
                ->where('id', (int) $reset['id'])
                ->where('used_at', null)
                ->update([
                    'used_at'    => $now,
                    'updated_at' => $now,
                ]);

            if (
                $db->affectedRows() !== 1
                || $db->transStatus() === false
            ) {
                $db->transRollback();
                return false;
            }

            $db->transCommit();

            return true;

        } catch (Throwable $e) {
            $db->transRollback();

            log_message(
                'error',
                'Proses reset password gagal: ' . $e->getMessage()
            );

            return false;
        }
    }

    /**
     * Memastikan format token benar sebelum di-hash.
     */
    private function getTokenHash(string $token): ?string
    {
        $token = trim($token);

        if (!preg_match('/\A[a-f0-9]{64}\z/i', $token)) {
            return null;
        }

        return hash('sha256', $token);
    }
}