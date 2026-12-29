<?php

namespace App\Services;

use App\Models\UserModel;
use Config\Email as EmailConfig;
use RuntimeException;
use Throwable;

class EmailVerificationService
{
    private const CODE_LENGTH = 6;
    private const CODE_LIFETIME_MINUTES = 10;
    private const RESEND_COOLDOWN_SECONDS = 60;
    private const MAX_ATTEMPTS = 5;

    private UserModel $userModel;

    public function __construct()
    {
        $this->userModel = new UserModel();
    }

    /**
     * Membuat dan mengirim kode verifikasi.
     *
     * Permintaan pengiriman ulang dibatasi oleh jeda 60 detik.
     */
    public function sendCode(
        int $userId,
        bool $isResend = false
    ): void {
        $user = $this->userModel->find($userId);

        if ($user === null) {
            throw new RuntimeException('Akun tidak ditemukan.');
        }

        if (!empty($user['email_verified_at'])) {
            throw new RuntimeException(
                'Alamat email akun ini sudah terverifikasi.'
            );
        }

        if ((int) $user['active'] !== 1) {
            throw new RuntimeException(
                'Akun sedang dinonaktifkan.'
            );
        }

        $db = db_connect();

        $table = $db->table('email_verification_codes');

        $existingCode = $table
            ->where('user_id', $userId)
            ->get()
            ->getRowArray();

        if ($isResend && $existingCode !== null) {
            $sentTimestamp = strtotime(
                (string) $existingCode['sent_at']
            );

            if ($sentTimestamp !== false) {
                $elapsed = time() - $sentTimestamp;

                if ($elapsed < self::RESEND_COOLDOWN_SECONDS) {
                    $remaining = self::RESEND_COOLDOWN_SECONDS
                        - max(0, $elapsed);

                    throw new RuntimeException(
                        'Silakan tunggu '
                        . $remaining
                        . ' detik sebelum meminta kode baru.'
                    );
                }
            }
        }

        $code = str_pad(
            (string) random_int(0, 999999),
            self::CODE_LENGTH,
            '0',
            STR_PAD_LEFT
        );

        $now = date('Y-m-d H:i:s');

        $data = [
            'user_id' => $userId,
            'code_hash' => password_hash(
                $code,
                PASSWORD_DEFAULT
            ),
            'expires_at' => date(
                'Y-m-d H:i:s',
                time() + (self::CODE_LIFETIME_MINUTES * 60)
            ),
            'sent_at' => $now,
            'attempts' => 0,
            'updated_at' => $now,
        ];

        if ($existingCode !== null) {
            $table
                ->where('user_id', $userId)
                ->update($data);
        } else {
            $data['created_at'] = $now;

            $table->insert($data);
        }

        /*
         * Waktu aktivasi tombol untuk tampilan.
         * Server tetap memeriksa sent_at di database, sehingga
         * countdown pada browser bukan satu-satunya pengaman.
         */
        service('session')->set(
            'email_verification_resend_available_at',
            time() + self::RESEND_COOLDOWN_SECONDS
        );

        /*
         * Catatan kode disimpan sebelum pengiriman email.
         * Jika SMTP gagal, akun tetap belum terverifikasi.
         * Jeda pengiriman tetap berlaku.
         */
        try {
            $this->sendVerificationEmail(
                (string) $user['email'],
                (string) $user['name'],
                $code
            );
        } catch (Throwable $e) {
            log_message(
                'error',
                'Pengiriman email verifikasi gagal. '
                . 'Periksa konfigurasi SMTP.'
            );

            throw new RuntimeException(
                'Kode verifikasi belum berhasil dikirim. '
                . 'Periksa konfigurasi SMTP dan coba kembali '
                . 'setelah jeda pengiriman berakhir.'
            );
        }
    }

    /**
     * Memvalidasi kode yang dimasukkan pengguna.
     */
    public function verifyCode(
        int $userId,
        string $submittedCode
    ): void {
        $user = $this->userModel->find($userId);

        if ($user === null) {
            throw new RuntimeException('Akun tidak ditemukan.');
        }

        if (!empty($user['email_verified_at'])) {
            throw new RuntimeException(
                'Alamat email akun ini sudah terverifikasi.'
            );
        }

        $db = db_connect();

        $record = $db
            ->table('email_verification_codes')
            ->where('user_id', $userId)
            ->get()
            ->getRowArray();

        if ($record === null) {
            throw new RuntimeException(
                'Kode verifikasi belum tersedia. Silakan kirim ulang.'
            );
        }

        if ((int) $record['attempts'] >= self::MAX_ATTEMPTS) {
            throw new RuntimeException(
                'Batas percobaan telah tercapai. '
                . 'Silakan minta kode verifikasi baru.'
            );
        }

        $expiresTimestamp = strtotime(
            (string) $record['expires_at']
        );

        if (
            $expiresTimestamp === false
            || $expiresTimestamp < time()
        ) {
            throw new RuntimeException(
                'Kode verifikasi telah kedaluwarsa. '
                . 'Silakan minta kode baru.'
            );
        }

        $submittedCode = trim($submittedCode);

        $validFormat = preg_match(
            '/^\d{6}$/',
            $submittedCode
        ) === 1;

        $validCode = $validFormat
            && password_verify(
                $submittedCode,
                (string) $record['code_hash']
            );

        if (!$validCode) {
            $newAttempts = (int) $record['attempts'] + 1;

            $db->table('email_verification_codes')
                ->where('user_id', $userId)
                ->update([
                    'attempts' => $newAttempts,
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);

            $remaining = max(
                0,
                self::MAX_ATTEMPTS - $newAttempts
            );

            if ($remaining === 0) {
                throw new RuntimeException(
                    'Kode tidak sesuai. Batas percobaan telah tercapai. '
                    . 'Silakan minta kode baru.'
                );
            }

            throw new RuntimeException(
                'Kode verifikasi tidak sesuai. Sisa percobaan: '
                . $remaining
                . '.'
            );
        }

        /*
         * Perbarui status akun dan hapus kode dalam satu transaksi.
         */
        $db->transBegin();

        try {
            $updated = $this->userModel->update(
                $userId,
                [
                    'email_verified_at' => date('Y-m-d H:i:s'),
                ]
            );

            if ($updated === false) {
                throw new RuntimeException(
                    'Status verifikasi akun gagal diperbarui.'
                );
            }

            $db->table('email_verification_codes')
                ->where('user_id', $userId)
                ->delete();

            if (!$db->transStatus()) {
                throw new RuntimeException(
                    'Transaksi verifikasi email gagal.'
                );
            }

            $db->transCommit();
        } catch (Throwable $e) {
            $db->transRollback();

            throw new RuntimeException(
                'Verifikasi email belum berhasil disimpan. '
                . 'Silakan coba lagi.'
            );
        }
    }

    /**
     * Mengirim email kode verifikasi melalui SMTP.
     */
    private function sendVerificationEmail(
        string $recipient,
        string $name,
        string $code
    ): void {
        $config = config(EmailConfig::class);

        if (
            strtolower((string) $config->protocol) !== 'smtp'
            || trim((string) $config->fromEmail) === ''
            || trim((string) $config->SMTPHost) === ''
            || trim((string) $config->SMTPUser) === ''
            || trim((string) $config->SMTPPass) === ''
        ) {
            throw new RuntimeException(
                'Konfigurasi SMTP belum lengkap.'
            );
        }

        $email = service('email');

        $email->clear(true);

        $fromName = trim((string) $config->fromName);

        if ($fromName === '') {
            $fromName = 'Sistem Persuratan FIK AMIKOM Purwokerto';
        }

        $safeName = esc($name);

        $message = '
        <!doctype html>
        <html lang="id">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Verifikasi Alamat Email</title>
        </head>
        <body style="margin:0;padding:0;background:#f5f2fb;font-family:Arial,Helvetica,sans-serif;color:#291b45;">
            <div style="max-width:560px;margin:0 auto;padding:32px 16px;">
                <div style="background:#ffffff;border:1px solid #e8e0f7;border-radius:18px;overflow:hidden;">
                    <div style="background:#32176b;padding:26px 28px;color:#ffffff;">
                        <div style="font-size:12px;letter-spacing:2px;font-weight:bold;color:#ffcf3a;">
                            SISTEM PERSURATAN
                        </div>
                        <h1 style="margin:12px 0 0;font-size:23px;line-height:1.3;">
                            Verifikasi Alamat Email
                        </h1>
                    </div>

                    <div style="padding:28px;">
                        <p style="margin:0 0 14px;">Yth. '
                            . $safeName
                            . ',</p>

                        <p style="margin:0 0 20px;line-height:1.7;color:#655a78;">
                            Gunakan kode berikut untuk memverifikasi alamat email
                            yang terdaftar pada Sistem Persuratan Fakultas Ilmu Komputer
                            Universitas AMIKOM Purwokerto.
                        </p>

                        <div style="margin:24px 0;padding:22px 12px;text-align:center;background:#f8f5ff;border:1px solid #e5dafb;border-radius:14px;">
                            <div style="font-size:11px;letter-spacing:2px;color:#6e5b91;font-weight:bold;">
                                KODE VERIFIKASI
                            </div>
                            <div style="margin-top:12px;font-size:34px;letter-spacing:8px;font-weight:bold;color:#48209a;">
                                '
                                . esc($code)
                                . '
                            </div>
                        </div>

                        <p style="margin:0 0 12px;line-height:1.7;color:#655a78;">
                            Kode berlaku selama '
                            . self::CODE_LIFETIME_MINUTES
                            . ' menit sejak dikirim.
                        </p>

                        <p style="margin:0;line-height:1.7;color:#655a78;">
                            Jika kamu tidak melakukan registrasi, abaikan email ini.
                        </p>
                    </div>

                    <div style="padding:18px 28px;background:#fbfaff;border-top:1px solid #eee8f7;font-size:11px;line-height:1.6;color:#827795;">
                        Pesan otomatis dari Sistem Persuratan FIK AMIKOM Purwokerto.
                        Mohon tidak membalas email ini.
                    </div>
                </div>
            </div>
        </body>
        </html>';

        $textMessage =
            "Yth. {$name},\n\n"
            . "Kode verifikasi email Sistem Persuratan: {$code}\n"
            . 'Kode berlaku selama '
            . self::CODE_LIFETIME_MINUTES
            . " menit.\n\n"
            . 'Jika kamu tidak melakukan registrasi, abaikan email ini.';

        try {
            $email->setFrom(
                (string) $config->fromEmail,
                $fromName
            );

            $email->setTo($recipient);
            $email->setSubject(
                'Kode Verifikasi Email - Sistem Persuratan'
            );
            $email->setMessage($message);
            $email->setAltMessage($textMessage);

            if (!$email->send(false)) {
                throw new RuntimeException(
                    'Layanan email tidak berhasil mengirim pesan.'
                );
            }
        } finally {
            $email->clear(true);
        }
    }
}
