<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\Email as EmailConfig;
use Throwable;

class TestEmail extends BaseCommand
{
    protected $group = 'Email';
    protected $name = 'email:test';
    protected $description = 'Menguji pengiriman email melalui SMTP.';
    protected $usage = 'email:test alamat-penerima@example.com';

    public function run(array $params)
    {
        $recipient = trim((string) ($params[0] ?? ''));

        if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            CLI::error(
                'Masukkan alamat email penerima yang valid.'
            );

            CLI::write(
                'Contoh: php spark email:test nama@gmail.com'
            );

            return EXIT_ERROR;
        }

        $config = config(EmailConfig::class);

        /*
         * Periksa konfigurasi tanpa menampilkan password SMTP.
         */
        $requiredSettings = [
            'protocol'  => $config->protocol,
            'fromEmail' => $config->fromEmail,
            'SMTPHost'  => $config->SMTPHost,
            'SMTPUser'  => $config->SMTPUser,
            'SMTPPass'  => $config->SMTPPass,
        ];

        foreach ($requiredSettings as $key => $value) {
            if (trim((string) $value) === '') {
                CLI::error(
                    'Konfigurasi email belum lengkap: ' . $key
                );

                return EXIT_ERROR;
            }
        }

        if (strtolower($config->protocol) !== 'smtp') {
            CLI::error(
                'Protocol email belum menggunakan SMTP.'
            );

            return EXIT_ERROR;
        }

        $email = service('email');
        $email->clear(true);

        try {
            $email->setFrom(
                $config->fromEmail,
                $config->fromName ?: 'Sistem Persuratan'
            );

            $email->setTo($recipient);

            $email->setSubject(
                'Tes Email - Sistem Persuratan'
            );

            $email->setMessage(
                '<!doctype html>
                <html lang="id">
                <head>
                    <meta charset="UTF-8">
                    <title>Tes Email</title>
                </head>
                <body style="font-family:Arial,sans-serif;color:#29145c;">
                    <h2>Pengiriman Email Berhasil</h2>
                    <p>
                        Email ini merupakan pengujian konfigurasi SMTP
                        Sistem Persuratan FIK AMIKOM Purwokerto.
                    </p>
                    <p>
                        Jika pesan ini diterima, konfigurasi pengiriman
                        email dasar telah berfungsi.
                    </p>
                </body>
                </html>'
            );

            $email->setAltMessage(
                'Pengiriman email berhasil. '
                . 'Email ini merupakan pengujian SMTP '
                . 'Sistem Persuratan FIK AMIKOM Purwokerto.'
            );

            if (!$email->send(false)) {
                CLI::error('Email gagal dikirim.');

                CLI::write(
                    'Periksa konfigurasi SMTP, App Password, '
                    . 'koneksi internet, dan log aplikasi.'
                );

                return EXIT_ERROR;
            }

            CLI::write(
                'EMAIL BERHASIL DIKIRIM',
                'green'
            );

            CLI::write('Penerima: ' . $recipient);
            CLI::write(
                'Periksa kotak masuk dan folder Spam.'
            );

            return EXIT_SUCCESS;

        } catch (Throwable $e) {
            log_message(
                'error',
                'Tes SMTP gagal: ' . $e->getMessage()
            );

            CLI::error(
                'Pengiriman email mengalami kesalahan.'
            );

            CLI::write(
                'Periksa writable/logs untuk detail kesalahan.'
            );

            return EXIT_ERROR;

        } finally {
            $email->clear(true);
        }
    }
}
