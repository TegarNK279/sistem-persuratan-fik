<?= $this->extend('layouts/app') ?>

<?= $this->section('title') ?>
Detail Pengajuan #<?= esc($pengajuan['id']) ?>
<?= $this->endSection() ?>

<?= $this->section('page_header') ?>
<div class="request-detail-header">
    <div>
        <span class="request-detail-eyebrow">RIWAYAT PENGAJUAN</span>
        <h1>Detail Pengajuan #<?= esc($pengajuan['id']) ?></h1>
        <p>Informasi pengajuan, hasil pemeriksaan, dan riwayat status surat.</p>
    </div>

    <a class="request-detail-back" href="<?= site_url('dashboard') ?>">
        ← Kembali
    </a>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php
$status = strtoupper((string) ($pengajuan['status'] ?? ''));
$statusLabel = [
    'MENUNGGU'  => 'Menunggu',
    'DISETUJUI' => 'Disetujui',
    'DITOLAK'   => 'Ditolak',
][$status] ?? ucwords(strtolower(str_replace('_', ' ', $status)));

$statusClass = [
    'MENUNGGU'  => 'waiting',
    'DISETUJUI' => 'approved',
    'DITOLAK'   => 'rejected',
][$status] ?? 'other';

$rejectionComment = trim(
    (string) ($pengajuan['rejection_comment'] ?? '')
);

$submittedAt = $pengajuan['submitted_at'] ?? null;
?>

<style>
    .request-detail-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 18px;
        margin-bottom: 24px;
    }

    .request-detail-eyebrow {
        display: block;
        margin-bottom: 8px;
        color: #6d4ab4;
        font-size: 11px;
        font-weight: 800;
        letter-spacing: 1.1px;
    }

    .request-detail-header h1 {
        margin: 0;
        color: #241642;
        font-size: clamp(24px, 3vw, 32px);
        font-weight: 850;
    }

    .request-detail-header p {
        margin: 9px 0 0;
        color: #756b86;
        font-size: 14px;
        line-height: 1.65;
    }

    .request-detail-back {
        display: inline-flex;
        align-items: center;
        min-height: 42px;
        padding: 10px 15px;
        border: 1px solid #e7def7;
        border-radius: 11px;
        color: #4b239c;
        background: #ffffff;
        text-decoration: none;
        font-size: 13px;
        font-weight: 750;
    }

    .request-detail-back:hover {
        background: #f8f5ff;
    }

    .request-detail-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.3fr) minmax(260px, 0.7fr);
        gap: 20px;
    }

    .request-detail-column {
        display: grid;
        align-content: start;
        gap: 20px;
        min-width: 0;
    }

    .request-detail-card {
        min-width: 0;
        padding: 23px;
        border: 1px solid #eae4f3;
        border-radius: 17px;
        background: #ffffff;
        box-shadow: 0 4px 18px rgba(38, 19, 78, 0.035);
    }

    .request-detail-card h2 {
        margin: 0 0 6px;
        color: #2c2041;
        font-size: 17px;
        font-weight: 800;
    }

    .request-detail-card .request-detail-description {
        margin: 0 0 21px;
        color: #827891;
        font-size: 12px;
        line-height: 1.6;
    }

    .request-detail-fields {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 21px 18px;
    }

    .request-detail-field {
        min-width: 0;
    }

    .request-detail-field span {
        display: block;
        margin-bottom: 6px;
        color: #867b98;
        font-size: 12px;
    }

    .request-detail-field strong {
        display: block;
        color: #302541;
        font-size: 13px;
        line-height: 1.65;
        overflow-wrap: anywhere;
    }

    .request-status-pill {
        display: inline-flex;
        align-items: center;
        width: fit-content;
        padding: 7px 11px;
        border-radius: 9px;
        font-size: 12px;
        font-weight: 800;
    }

    .request-status-pill.waiting {
        color: #9a5b00;
        background: #fff2cc;
    }

    .request-status-pill.approved {
        color: #08784e;
        background: #d9f8e8;
    }

    .request-status-pill.rejected {
        color: #b4233c;
        background: #ffe1e6;
    }

    .request-status-pill.other {
        color: #5d4a82;
        background: #eee8fa;
    }

    .request-detail-notice {
        padding: 17px;
        border: 1px solid #e7def7;
        border-radius: 13px;
        background: #faf8ff;
    }

    .request-detail-notice.rejected {
        border-color: #f4cbd3;
        background: #fff6f7;
    }

    .request-detail-notice.approved {
        border-color: #c7eedb;
        background: #f4fcf7;
    }

    .request-detail-notice h3 {
        margin: 0 0 8px;
        color: #332146;
        font-size: 14px;
        font-weight: 800;
    }

    .request-detail-notice p {
        margin: 0;
        color: #665b77;
        font-size: 13px;
        line-height: 1.8;
        white-space: pre-wrap;
        overflow-wrap: anywhere;
    }

    .request-detail-timeline {
        display: grid;
        gap: 0;
    }

    .request-timeline-item {
        position: relative;
        padding: 0 0 22px 24px;
        border-left: 2px solid #e7def7;
    }

    .request-timeline-item:last-child {
        padding-bottom: 0;
        border-left-color: transparent;
    }

    .request-timeline-item::before {
        position: absolute;
        top: 1px;
        left: -6px;
        width: 10px;
        height: 10px;
        border: 2px solid #ffffff;
        border-radius: 50%;
        background: #7346c6;
        box-shadow: 0 0 0 1px #d8c9f5;
        content: "";
    }

    .request-timeline-item strong {
        display: block;
        margin-bottom: 5px;
        color: #302541;
        font-size: 13px;
    }

    .request-timeline-item small {
        display: block;
        margin-bottom: 8px;
        color: #827891;
        font-size: 11px;
        line-height: 1.6;
    }

    .request-timeline-item p {
        margin: 0;
        color: #665b77;
        font-size: 12px;
        line-height: 1.7;
        white-space: pre-wrap;
        overflow-wrap: anywhere;
    }

    .request-detail-links {
        display: flex;
        flex-wrap: wrap;
        gap: 9px;
        margin-top: 16px;
    }

    .request-detail-document {
        display: inline-flex;
        align-items: center;
        padding: 10px 13px;
        border: 1px solid #ded0fa;
        border-radius: 10px;
        color: #4b239c;
        background: #ffffff;
        text-decoration: none;
        font-size: 12px;
        font-weight: 800;
    }

    .request-detail-document:hover {
        background: #f7f2ff;
    }

    .request-detail-empty {
        color: #827891;
        font-size: 13px;
        line-height: 1.7;
    }

    .request-detail-member-list {
        display: grid;
        gap: 11px;
        padding: 0;
        margin: 0;
        list-style: none;
    }

    .request-detail-member-list li {
        display: flex;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 6px 14px;
        padding-bottom: 11px;
        border-bottom: 1px solid #f0ebf7;
        color: #4c405f;
        font-size: 12px;
        line-height: 1.7;
    }

    .request-detail-member-list li:last-child {
        padding-bottom: 0;
        border-bottom: 0;
    }

    @media (max-width: 850px) {
        .request-detail-grid {
            grid-template-columns: minmax(0, 1fr);
        }
    }

    @media (max-width: 520px) {
        .request-detail-card {
            padding: 18px;
        }

        .request-detail-fields {
            grid-template-columns: minmax(0, 1fr);
            gap: 16px;
        }

        .request-detail-header {
            flex-direction: column;
        }
    }
</style>

<div class="request-detail-grid">

    <div class="request-detail-column">

        <section class="request-detail-card">
            <h2>Informasi Pengajuan</h2>
            <p class="request-detail-description">
                Identitas pengajuan dan status terbaru.
            </p>

            <div class="request-detail-fields">
                <div class="request-detail-field">
                    <span>Nomor Pengajuan</span>
                    <strong>#<?= esc($pengajuan['id']) ?></strong>
                </div>

                <div class="request-detail-field">
                    <span>Status</span>
                    <strong>
                        <span class="request-status-pill <?= esc($statusClass) ?>">
                            <?= esc($statusLabel) ?>
                        </span>
                    </strong>
                </div>

                <div class="request-detail-field">
                    <span>Jenis Surat</span>
                    <strong>
                        <?= esc($pengajuan['jenis_surat_nama'] ?? '-') ?>
                        (<?= esc($pengajuan['jenis_surat_kode'] ?? '-') ?>)
                    </strong>
                </div>

                <div class="request-detail-field">
                    <span>Jenis Kegiatan</span>
                    <strong><?= esc($pengajuan['jenis_kegiatan'] ?? '-') ?></strong>
                </div>

                <div class="request-detail-field">
                    <span>Tanggal Pengajuan</span>
                    <strong><?= esc($submittedAt ?: '-') ?></strong>
                </div>

                <div class="request-detail-field">
                    <span>Nomor Surat</span>
                    <strong><?= esc($pengajuan['nomor_surat'] ?? 'Belum tersedia') ?></strong>
                </div>
            </div>
        </section>

        <?php if ($status === 'DITOLAK'): ?>
            <section class="request-detail-card">
                <h2>Alasan Penolakan</h2>
                <p class="request-detail-description">
                    Komentar dari administrator terkait keputusan pengajuan.
                </p>

                <div class="request-detail-notice rejected">
                    <h3>Pengajuan ditolak</h3>
                    <p><?= esc($rejectionComment !== '' ? $rejectionComment : 'Tidak ada komentar penolakan yang tercatat.') ?></p>
                </div>
            </section>

        <?php elseif ($status === 'DISETUJUI'): ?>
            <section class="request-detail-card">
                <h2>Hasil Persetujuan</h2>
                <p class="request-detail-description">
                    Informasi hasil persetujuan dan dokumen yang tersedia.
                </p>

                <div class="request-detail-notice approved">
                    <h3>Pengajuan disetujui</h3>
                    <p>
                        <?php if (!empty($pengajuan['nomor_surat'])): ?>
                            Nomor surat sudah dialokasikan: <?= esc($pengajuan['nomor_surat']) ?>.
                        <?php else: ?>
                            Pengajuan sudah disetujui. Nomor surat atau dokumen belum tersedia pada data pengajuan ini.
                        <?php endif; ?>
                    </p>
                </div>

                <div class="request-detail-links">
                    <?php if (!empty($pengajuan['docx_path'])): ?>
                        <a
                            class="request-detail-document"
                            href="<?= site_url('pengajuan/' . $pengajuan['id'] . '/dokumen/docx') ?>"
                        >Unduh DOCX</a>
                    <?php endif; ?>

                    <?php if (!empty($pengajuan['pdf_path'])): ?>
                        <a
                            class="request-detail-document"
                            href="<?= site_url('pengajuan/' . $pengajuan['id'] . '/dokumen/pdf') ?>"
                        >Unduh PDF</a>
                    <?php endif; ?>

                    <?php if (empty($pengajuan['docx_path']) && empty($pengajuan['pdf_path'])): ?>
                        <span class="request-detail-empty">Dokumen belum tersedia untuk diunduh.</span>
                    <?php endif; ?>
                </div>
            </section>

        <?php else: ?>
            <section class="request-detail-card">
                <h2>Status Proses</h2>
                <p class="request-detail-description">
                    Informasi mengenai tahap pengajuan saat ini.
                </p>

                <div class="request-detail-notice">
                    <h3><?= esc($statusLabel) ?></h3>
                    <p>
                        <?php if ($status === 'MENUNGGU'): ?>
                            Pengajuan sedang menunggu pemeriksaan administrator. Periksa kembali halaman ini untuk melihat perubahan status.
                        <?php else: ?>
                            Status terkini pengajuan adalah <?= esc($statusLabel) ?>. Informasi perubahan status tercantum dalam riwayat proses.
                        <?php endif; ?>
                    </p>
                </div>
            </section>
        <?php endif; ?>

        <?php if (!empty($suratTugas)): ?>
            <section class="request-detail-card">
                <h2>Detail Kegiatan</h2>
                <p class="request-detail-description">
                    Informasi kegiatan yang diajukan.
                </p>

                <div class="request-detail-fields">
                    <div class="request-detail-field">
                        <span>Tujuan Kegiatan</span>
                        <strong><?= esc($suratTugas['tujuan_kegiatan'] ?? '-') ?></strong>
                    </div>

                    <div class="request-detail-field">
                        <span>Tempat Pelaksanaan</span>
                        <strong><?= esc($suratTugas['tempat_pelaksanaan'] ?? '-') ?></strong>
                    </div>

                    <div class="request-detail-field">
                        <span>Tanggal Mulai</span>
                        <strong><?= esc($suratTugas['tanggal_mulai'] ?? '-') ?></strong>
                    </div>

                    <div class="request-detail-field">
                        <span>Tanggal Selesai</span>
                        <strong><?= esc($suratTugas['tanggal_selesai'] ?? '-') ?></strong>
                    </div>
                </div>
            </section>
        <?php endif; ?>

        <?php if (!empty($anggota)): ?>
            <section class="request-detail-card">
                <h2>Anggota Pengajuan</h2>
                <p class="request-detail-description">
                    Daftar anggota yang tercatat dalam pengajuan.
                </p>

                <ul class="request-detail-member-list">
                    <?php foreach ($anggota as $index => $item): ?>
                        <li>
                            <span>
                                <?= esc($index + 1) ?>.
                                <?= esc($item['nama'] ?? '-') ?>
                                <br>
                                <?= esc($item['nidn_nim'] ?? '-') ?>
                            </span>

                            <span>
                                <?= esc($item['jabatan_snapshot'] ?? '-') ?>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php endif; ?>

    </div>

    <div class="request-detail-column">

        <section class="request-detail-card">
            <h2>Riwayat Status</h2>
            <p class="request-detail-description">
                Catatan perubahan status dan komentar yang tersimpan pada pengajuan.
            </p>

            <?php if (empty($logs)): ?>
                <p class="request-detail-empty">
                    Belum ada catatan riwayat untuk pengajuan ini.
                </p>
            <?php else: ?>
                <div class="request-detail-timeline">
                    <?php foreach ($logs as $log): ?>
                        <div class="request-timeline-item">
                            <strong>
                                <?= esc($log['aksi'] ?? 'Pembaruan pengajuan') ?>
                            </strong>

                            <small>
                                <?= esc($log['created_at'] ?? '-') ?>
                                <br>
                                Oleh: <?= esc($log['actor_name'] ?? 'Sistem') ?>

                                <?php if (!empty($log['status_sesudah'])): ?>
                                    <br>
                                    Status:
                                    <?= esc($log['status_sebelum'] ?? 'Awal') ?>
                                    &rarr;
                                    <?= esc($log['status_sesudah']) ?>
                                <?php endif; ?>
                            </small>

                            <?php if (trim((string) ($log['komentar'] ?? '')) !== ''): ?>
                                <p><?= esc($log['komentar']) ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

    </div>

</div>

<?= $this->endSection() ?>