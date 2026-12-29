<?php

namespace App\Services;

use Config\Email as EmailConfig;
use RuntimeException;
use Throwable;

/**
 * Mengirim email notifikasi keputusan pengajuan.
 * Panggil service ini setelah transaksi status pengajuan selesai.
 */
class PengajuanNotificationService
{
    /**
     * Notifikasi saat pengajuan disetujui.
     */
    public function sendApprovalNotification(
        int $pengajuanId,
        string $nomorSurat,
        string $jenisSuratNama
    ): void {
        $data = $this->getPengajuanNotificationData($pengajuanId);

        if ($data['status'] !== 'DISETUJUI') {
            throw new RuntimeException(
                'Notifikasi persetujuan hanya dapat dikirim untuk pengajuan yang disetujui.'
            );
        }

        $detailUrl = site_url('pengajuan/' . $pengajuanId);
        $nama = (string) $data['user_name'];
        $kategori = $this->getKategoriLabel($data);

        $labelKategori = (string) $data['jenis_surat_kode'] === '03'
            ? 'Kategori Surat Pengantar'
            : 'Jenis Kegiatan';

        $subject = 'Pengajuan Disetujui - ' . $jenisSuratNama;

        $html = $this->renderEmail(
            'Pengajuan Berhasil Disetujui',
            'Yth. ' . esc($nama) . ',',
            '<p style="margin:0 0 16px;line-height:1.7;color:#655a78;">'
                . 'Pengajuan surat kamu telah disetujui oleh administrator '
                . 'Fakultas Ilmu Komputer Universitas AMIKOM Purwokerto.'
                . '</p>'
                . $this->detailCard([
                    'ID Pengajuan' => '#' . $pengajuanId,
                    'Jenis Surat' => $jenisSuratNama,
                    $labelKategori => $kategori,
                    'Nomor Surat' => $nomorSurat,
                ])
                . '<p style="margin:18px 0 0;line-height:1.7;color:#655a78;">'
                . 'Silakan buka portal untuk melihat informasi terbaru '
                . 'dan mengakses dokumen DOCX/PDF apabila sudah tersedia.'
                . '</p>',
            $detailUrl,
            'Lihat Detail Pengajuan'
        );

        $text = "Yth. {$nama},\n\n"
            . "Pengajuan surat kamu telah disetujui.\n"
            . "ID Pengajuan: #{$pengajuanId}\n"
            . "Jenis Surat: {$jenisSuratNama}\n"
            . "{$labelKategori}: {$kategori}\n"
            . "Nomor Surat: {$nomorSurat}\n\n"
            . "Silakan buka portal untuk melihat detail dan dokumen jika tersedia:\n"
            . $detailUrl;

        $this->send($data['user_email'], $subject, $html, $text);
    }

    /**
     * Notifikasi saat pengajuan ditolak.
     */
    public function sendRejectionNotification(int $pengajuanId): void
    {
        $data = $this->getPengajuanNotificationData($pengajuanId);

        if ($data['status'] !== 'DITOLAK') {
            throw new RuntimeException(
                'Notifikasi penolakan hanya dapat dikirim untuk pengajuan yang ditolak.'
            );
        }

        $detailUrl = site_url('pengajuan/' . $pengajuanId);
        $nama = (string) $data['user_name'];
        $jenisSuratNama = (string) $data['jenis_surat_nama'];
        $kategori = $this->getKategoriLabel($data);
        $komentar = trim((string) ($data['rejection_comment'] ?? ''));

        $labelKategori = (string) $data['jenis_surat_kode'] === '03'
            ? 'Kategori Surat Pengantar'
            : 'Jenis Kegiatan';

        if ($komentar === '') {
            $komentar = 'Administrator tidak menyertakan komentar penolakan.';
        }

        $subject = 'Pengajuan Perlu Diperbaiki - ' . $jenisSuratNama;

        $html = $this->renderEmail(
            'Pengajuan Belum Dapat Disetujui',
            'Yth. ' . esc($nama) . ',',
            '<p style="margin:0 0 16px;line-height:1.7;color:#655a78;">'
                . 'Setelah dilakukan pemeriksaan, administrator belum dapat '
                . 'menyetujui pengajuan surat kamu. Silakan tinjau catatan '
                . 'penolakan berikut melalui portal.'
                . '</p>'
                . $this->detailCard([
                    'ID Pengajuan' => '#' . $pengajuanId,
                    'Jenis Surat' => $jenisSuratNama,
                    $labelKategori => $kategori,
                    'Status' => 'Ditolak',
                ])
                . '<div style="margin-top:20px;padding:17px;background:#fff4f5;border:1px solid #f2d4d9;border-radius:12px;">'
                . '<div style="font-size:11px;letter-spacing:1px;font-weight:bold;color:#9c243c;margin-bottom:8px;">'
                . 'CATATAN ADMINISTRATOR'
                . '</div>'
                . '<div style="line-height:1.7;color:#6f2635;white-space:pre-line;">'
                . nl2br(esc($komentar))
                . '</div></div>'
                . '<p style="margin:18px 0 0;line-height:1.7;color:#655a78;">'
                . 'Buka halaman detail pengajuan untuk memeriksa catatan '
                . 'dan mengajukan kembali sesuai ketentuan yang berlaku.'
                . '</p>',
            $detailUrl,
            'Lihat Catatan Pengajuan'
        );

        $text = "Yth. {$nama},\n\n"
            . "Pengajuan surat kamu belum dapat disetujui.\n"
            . "ID Pengajuan: #{$pengajuanId}\n"
            . "Jenis Surat: {$jenisSuratNama}\n"
            . "{$labelKategori}: {$kategori}\n"
            . "Status: Ditolak\n\n"
            . "Catatan administrator:\n{$komentar}\n\n"
            . "Buka halaman detail pengajuan:\n{$detailUrl}";

        $this->send($data['user_email'], $subject, $html, $text);
    }

    /**
     * Ambil data pengguna dan pengajuan dari database.
     */
    private function getPengajuanNotificationData(int $pengajuanId): array
    {
        if ($pengajuanId <= 0) {
            throw new RuntimeException('ID pengajuan tidak valid.');
        }

        $data = db_connect()
            ->table('pengajuan p')
            ->select(
                'p.id AS pengajuan_id,
                 p.status,
                 p.jenis_kegiatan,
                 p.kategori_pengantar,
                 p.rejection_comment,
                 u.name AS user_name,
                 u.email AS user_email,
                 js.nama AS jenis_surat_nama,
                 js.kode AS jenis_surat_kode'
            )
            ->join('users u', 'u.id = p.user_id')
            ->join('jenis_surat js', 'js.id = p.jenis_surat_id')
            ->where('p.id', $pengajuanId)
            ->get()
            ->getRowArray();

        if ($data === null) {
            throw new RuntimeException(
                'Data pengajuan atau penerima notifikasi tidak ditemukan.'
            );
        }

        if (!filter_var((string) $data['user_email'], FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException(
                'Alamat email pemohon tidak valid.'
            );
        }

        return $data;
    }

    /**
     * Nama kategori Surat Pengantar atau jenis kegiatan Surat Tugas.
     */
    private function getKategoriLabel(array $data): string
    {
        $kategori = strtoupper(
            trim((string) ($data['kategori_pengantar'] ?? ''))
        );

        return match ($kategori) {
            'MAGANG_FAKULTAS' => 'Magang Fakultas',
            'MAGANG_MANDIRI' => 'Magang Mandiri',
            default => (string) ($data['jenis_kegiatan'] ?? '-') === 'KELOMPOK'
                ? 'Kelompok'
                : 'Individu',
        };
    }

    /**
     * Kartu ringkasan HTML untuk email.
     */
    private function detailCard(array $details): string
    {
        $html = '<div style="margin:18px 0;padding:16px 18px;background:#f8f5ff;border:1px solid #e5dafb;border-radius:12px;">';

        foreach ($details as $label => $value) {
            $html .= '<div style="padding:7px 0;border-bottom:1px solid #eee7fa;">'
                . '<div style="font-size:11px;color:#77668f;margin-bottom:4px;">'
                . esc((string) $label)
                . '</div>'
                . '<div style="font-size:14px;font-weight:bold;color:#38206d;overflow-wrap:anywhere;">'
                . esc((string) $value)
                . '</div></div>';
        }

        return $html . '</div>';
    }

    /**
     * Template email dengan header ungu dan tombol menuju portal.
     */
    private function renderEmail(
        string $heading,
        string $greeting,
        string $content,
        string $detailUrl,
        string $buttonLabel
    ): string {
        return '<!doctype html>
        <html lang="id">
        <head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"><title>'
            . esc($heading)
            . '</title></head>
        <body style="margin:0;padding:0;background:#f5f2fb;font-family:Arial,Helvetica,sans-serif;color:#291b45;">
            <div style="max-width:600px;margin:0 auto;padding:28px 14px;">
                <div style="background:#ffffff;border:1px solid #e8e0f7;border-radius:18px;overflow:hidden;">
                    <div style="background:#32176b;padding:25px 27px;color:#ffffff;">
                        <div style="font-size:11px;letter-spacing:2px;font-weight:bold;color:#ffcf3a;">SISTEM PERSURATAN</div>
                        <h1 style="margin:12px 0 0;font-size:22px;line-height:1.35;">'
                            . esc($heading)
                            . '</h1>
                    </div>
                    <div style="padding:27px;">
                        <p style="margin:0 0 18px;">'
                            . $greeting
                            . '</p>'
                            . $content
                            . '<div style="margin:24px 0 12px;text-align:center;">
                                <a href="'
                                    . esc($detailUrl)
                                    . '" style="display:inline-block;padding:13px 21px;border-radius:10px;background:#5125b5;color:#ffffff;font-weight:bold;font-size:13px;text-decoration:none;">'
                                    . esc($buttonLabel)
                                    . '</a>
                            </div>
                            <p style="margin:20px 0 0;font-size:12px;line-height:1.7;color:#827795;">Jika tombol tidak dapat dibuka, salin alamat berikut ke browser:<br><a href="'
                                . esc($detailUrl)
                                . '" style="color:#5125b5;overflow-wrap:anywhere;">'
                                . esc($detailUrl)
                                . '</a></p>
                    </div>
                    <div style="padding:17px 27px;background:#fbfaff;border-top:1px solid #eee8f7;font-size:11px;line-height:1.7;color:#827795;">Pesan otomatis dari Sistem Persuratan Fakultas Ilmu Komputer Universitas AMIKOM Purwokerto. Mohon tidak membalas email ini.</div>
                </div>
            </div>
        </body></html>';
    }

    /**
     * Kirim email melalui konfigurasi SMTP CodeIgniter.
     */
    private function send(
        string $recipient,
        string $subject,
        string $html,
        string $text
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

        try {
            $fromName = trim((string) $config->fromName);

            if ($fromName === '') {
                $fromName = 'Sistem Persuratan FIK AMIKOM Purwokerto';
            }

            $email->setFrom((string) $config->fromEmail, $fromName);
            $email->setTo($recipient);
            $email->setSubject($subject);
            $email->setMessage($html);
            $email->setAltMessage($text);

            if (!$email->send(false)) {
                throw new RuntimeException(
                    'Layanan SMTP tidak berhasil mengirim email.'
                );
            }
        } catch (Throwable $e) {
            log_message(
                'error',
                'Pengiriman email notifikasi gagal. '
                . 'Subject: ' . $subject
                . '. Error: ' . $e->getMessage()
            );

            throw new RuntimeException(
                'Email notifikasi gagal dikirim melalui SMTP.'
            );
        } finally {
            $email->clear(true);
        }
    }
}
