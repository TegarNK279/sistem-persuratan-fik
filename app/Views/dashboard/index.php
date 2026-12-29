<?= $this->extend('layouts/app') ?>

<?= $this->section('title') ?>Dashboard<?= $this->endSection() ?>

<?= $this->section('page_header') ?>

<div class="page-heading">
    <div>
        <p class="eyebrow">RINGKASAN AKTIVITAS</p>

        <h1>
            Selamat datang, <?= esc($user['name'] ?? 'Pengguna') ?>
        </h1>

        <p>
            Pantau perkembangan surat dan akses layanan persuratan dari satu tempat.
        </p>
    </div>

    <div class="page-actions">
        <a href="<?= site_url('pengajuan/surat-tugas') ?>"
           class="btn btn-primary">
            + Surat Tugas
        </a>

        <a href="<?= site_url('pengajuan/surat-pengantar') ?>"
           class="btn btn-secondary">
            + Surat Pengantar
        </a>
    </div>
</div>

<?= $this->endSection() ?>


<?= $this->section('content') ?>

<?php
$daftarPengajuan = is_array($pengajuan ?? null) ? $pengajuan : [];

$totalPengajuan = count($daftarPengajuan);
$totalMenunggu = 0;
$totalDisetujui = 0;
$totalDitolak = 0;

foreach ($daftarPengajuan as $item) {
    $statusItem = strtoupper((string) ($item['status'] ?? ''));

    if ($statusItem === 'MENUNGGU') {
        $totalMenunggu++;
    } elseif ($statusItem === 'DISETUJUI') {
        $totalDisetujui++;
    } elseif ($statusItem === 'DITOLAK') {
        $totalDitolak++;
    }
}

$pengajuanTerbaru = array_slice($daftarPengajuan, 0, 3);

$formatTanggal = static function ($tanggal): string {
    if (empty($tanggal)) {
        return '-';
    }

    $timestamp = strtotime((string) $tanggal);

    if ($timestamp === false) {
        return (string) $tanggal;
    }

    $bulan = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];

    return date('d', $timestamp)
        . ' ' . $bulan[(int) date('n', $timestamp)]
        . ' ' . date('Y', $timestamp);
};

$getBadgeClass = static function ($status): string {
    return match (strtoupper((string) $status)) {
        'DISETUJUI' => 'badge badge-success',
        'DITOLAK' => 'badge badge-danger',
        'MENUNGGU' => 'badge badge-warning',
        default => 'badge badge-neutral',
    };
};

$getStatusLabel = static function ($status): string {
    $status = strtoupper((string) $status);

    return match ($status) {
        'DISETUJUI' => 'Disetujui',
        'DITOLAK' => 'Ditolak',
        'MENUNGGU' => 'Menunggu',
        default => $status !== '' ? $status : 'Belum diketahui',
    };
};

$flashSuccess = session()->getFlashdata('success');
$flashError = session()->getFlashdata('error');
?>

<style>
    .dashboard-welcome-card {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 18px;
        margin-bottom: 20px;
        padding: 22px 24px;
        border: 1px solid #e7def7;
        border-radius: 16px;
        background: linear-gradient(115deg, #faf7ff, #ffffff);
    }

    .dashboard-welcome-card h2 {
        margin: 0 0 8px;
        color: #2b1a48;
        font-size: 17px;
    }

    .dashboard-welcome-card p {
        margin: 0;
        color: #756b86;
        font-size: 13px;
        line-height: 1.7;
    }

    .dashboard-welcome-card .btn {
        white-space: nowrap;
    }

    .dashboard-latest-table {
        width: 100%;
        border-collapse: collapse;
    }

    .dashboard-latest-table th,
    .dashboard-latest-table td {
        padding: 15px 12px;
        text-align: left;
        border-bottom: 1px solid #eee8f6;
        vertical-align: middle;
        font-size: 12px;
    }

    .dashboard-latest-table th {
        color: #827891;
        background: #faf8fd;
        font-size: 10px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: .4px;
    }

    .dashboard-latest-table tr:last-child td {
        border-bottom: 0;
    }

    .dashboard-latest-table .latest-title {
        display: block;
        color: #302541;
        font-weight: 800;
        line-height: 1.6;
    }

    .dashboard-latest-table .latest-subtitle {
        display: block;
        margin-top: 3px;
        color: #867b98;
        font-size: 11px;
    }

    .dashboard-detail-button,
    .dashboard-doc-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        padding: 8px 11px;
        border: 1px solid #ded0fa;
        border-radius: 9px;
        background: #f8f4ff;
        color: #4b239c;
        text-decoration: none;
        white-space: nowrap;
        font-size: 11px;
        font-weight: 800;
    }

    .dashboard-detail-button:hover,
    .dashboard-doc-button:hover {
        background: #eee6ff;
    }

    .dashboard-service-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
    }

    .dashboard-service-card {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        gap: 12px;
        padding: 22px;
        border: 1px solid #eae3f4;
        border-radius: 15px;
        background: #ffffff;
    }

    .dashboard-service-icon {
        display: grid;
        place-items: center;
        width: 44px;
        height: 44px;
        border-radius: 13px;
        background: #f0e8ff;
        color: #4b239c;
        font-size: 19px;
        font-weight: 800;
    }

    .dashboard-service-icon.yellow {
        background: #fff5ce;
        color: #895b00;
    }

    .dashboard-service-card h3 {
        margin: 0;
        color: #302541;
        font-size: 15px;
    }

    .dashboard-service-card p {
        margin: 0;
        color: #756b86;
        font-size: 12px;
        line-height: 1.8;
    }

    .dashboard-service-card .btn {
        margin-top: auto;
    }

    .dashboard-guide-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
    }

    .dashboard-guide-item {
        padding: 18px;
        border: 1px solid #ece6f5;
        border-radius: 13px;
        background: #ffffff;
    }

    .dashboard-guide-number {
        display: grid;
        place-items: center;
        width: 30px;
        height: 30px;
        margin-bottom: 12px;
        border-radius: 10px;
        background: #f0e8ff;
        color: #4b239c;
        font-size: 12px;
        font-weight: 900;
    }

    .dashboard-guide-item strong {
        display: block;
        margin-bottom: 7px;
        color: #302541;
        font-size: 13px;
    }

    .dashboard-guide-item p {
        margin: 0;
        color: #756b86;
        font-size: 12px;
        line-height: 1.8;
    }

    .dashboard-section-action {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 9px 13px;
        border: 1px solid #ded0fa;
        border-radius: 10px;
        background: #f8f4ff;
        color: #4b239c;
        text-decoration: none;
        font-size: 12px;
        font-weight: 800;
    }

    .dashboard-section-action:hover {
        background: #eee6ff;
    }

    .dashboard-empty {
        padding: 28px 16px;
        text-align: center;
    }

    .dashboard-empty h3 {
        margin: 0 0 8px;
        color: #302541;
        font-size: 16px;
    }

    .dashboard-empty p {
        max-width: 440px;
        margin: 0 auto 18px;
        color: #756b86;
        font-size: 13px;
        line-height: 1.8;
    }

    @media (max-width: 850px) {
        .dashboard-guide-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 650px) {
        .dashboard-service-grid {
            grid-template-columns: 1fr;
        }

        .dashboard-latest-table {
            min-width: 670px;
        }

        .dashboard-welcome-card {
            align-items: flex-start;
            padding: 18px;
        }
    }
</style>

<?php if (!empty($flashSuccess)): ?>
    <div class="alert alert-success" role="status">
        <span>✓</span>
        <div>
            <strong>Berhasil</strong>
            <?= esc($flashSuccess) ?>
        </div>
    </div>
<?php endif; ?>

<?php if (!empty($flashError)): ?>
    <div class="alert alert-error" role="alert">
        <span>!</span>
        <div>
            <strong>Terjadi kendala</strong>
            <?= esc($flashError) ?>
        </div>
    </div>
<?php endif; ?>


<!-- PESAN SELAMAT DATANG -->

<div class="dashboard-welcome-card">
    <div>
        <h2>Semua kebutuhan surat, lebih mudah dipantau</h2>
        <p>
            Lihat status pengajuan terbaru, periksa hasil persetujuan,
            dan unduh dokumen surat ketika sudah tersedia.
        </p>
    </div>

    <a href="<?= site_url('riwayat-pengajuan') ?>"
       class="btn btn-outline">
        Lihat Semua Riwayat →
    </a>
</div>


<!-- STATISTIK PENGAJUAN -->

<div class="stat-grid">

    <article class="stat-card">
        <div class="stat-icon">▤</div>
        <div class="stat-content">
            <span class="stat-label">Total Pengajuan</span>
            <strong class="stat-value"><?= esc($totalPengajuan) ?></strong>
            <span class="stat-note">Semua pengajuan kamu</span>
        </div>
    </article>

    <article class="stat-card stat-pending">
        <div class="stat-icon">◷</div>
        <div class="stat-content">
            <span class="stat-label">Menunggu</span>
            <strong class="stat-value"><?= esc($totalMenunggu) ?></strong>
            <span class="stat-note">Menunggu pemeriksaan</span>
        </div>
    </article>

    <article class="stat-card stat-approved">
        <div class="stat-icon">✓</div>
        <div class="stat-content">
            <span class="stat-label">Disetujui</span>
            <strong class="stat-value"><?= esc($totalDisetujui) ?></strong>
            <span class="stat-note">Pengajuan telah disetujui</span>
        </div>
    </article>

    <article class="stat-card stat-rejected">
        <div class="stat-icon">×</div>
        <div class="stat-content">
            <span class="stat-label">Ditolak</span>
            <strong class="stat-value"><?= esc($totalDitolak) ?></strong>
            <span class="stat-note">Periksa alasan penolakan</span>
        </div>
    </article>

</div>


<!-- LAYANAN SURAT -->

<section class="card mb-16">
    <div class="section-header">
        <div class="section-heading">
            <h2>Ajukan Surat Baru</h2>
            <p>Pilih jenis surat sesuai kebutuhan kamu.</p>
        </div>
        <span class="user-role-indicator">LAYANAN SURAT</span>
    </div>

    <div class="dashboard-service-grid">

        <div class="dashboard-service-card">
            <div class="dashboard-service-icon">▧</div>
            <h3>Surat Tugas</h3>
            <p>
                Untuk pengajuan surat tugas kegiatan individu maupun kelompok.
                Isi informasi kegiatan dengan benar sebelum mengirim pengajuan.
            </p>
            <a href="<?= site_url('pengajuan/surat-tugas') ?>"
               class="btn btn-outline">
                Ajukan Surat Tugas →
            </a>
        </div>

        <div class="dashboard-service-card">
            <div class="dashboard-service-icon yellow">▤</div>
            <h3>Surat Pengantar</h3>
            <p>
                Untuk kebutuhan surat pengantar berdasarkan periode,
                mitra, dan informasi kegiatan yang tersedia.
            </p>
            <a href="<?= site_url('pengajuan/surat-pengantar') ?>"
               class="btn btn-outline">
                Ajukan Surat Pengantar →
            </a>
        </div>

    </div>
</section>


<!-- PENGAJUAN TERBARU -->

<section class="card mb-16">
    <div class="section-header">
        <div class="section-heading">
            <h2>Pengajuan Terbaru</h2>
            <p>Tiga pengajuan terakhir yang kamu kirim.</p>
        </div>

        <a href="<?= site_url('riwayat-pengajuan') ?>"
           class="dashboard-section-action">
            Lihat Semua →
        </a>
    </div>

    <?php if (empty($pengajuanTerbaru)): ?>

        <div class="dashboard-empty">
            <h3>Belum ada pengajuan surat</h3>
            <p>
                Mulai dengan memilih layanan Surat Tugas atau Surat Pengantar.
                Setelah dikirim, status pengajuan akan muncul di halaman ini.
            </p>
            <a href="<?= site_url('pengajuan/surat-tugas') ?>"
               class="btn btn-primary">
                Buat Pengajuan Pertama
            </a>
        </div>

    <?php else: ?>

        <div class="table-wrap">
            <table class="dashboard-latest-table">
                <thead>
                    <tr>
                        <th>Pengajuan</th>
                        <th>Tanggal</th>
                        <th>Status</th>
                        <th>Detail</th>
                    </tr>
                </thead>

                <tbody>
                <?php foreach ($pengajuanTerbaru as $item): ?>
                    <?php
                    $status = strtoupper((string) ($item['status'] ?? ''));
                    $detailUrl = site_url(
                        'pengajuan/' . (int) ($item['id'] ?? 0)
                    );
                    ?>
                    <tr>
                        <td>
                            <span class="latest-title">
                                #<?= esc($item['id'] ?? '-') ?>
                                · <?= esc($item['jenis_surat_nama'] ?? 'Surat') ?>
                            </span>
                            <span class="latest-subtitle">
                                Kode <?= esc($item['jenis_surat_kode'] ?? '-') ?>
                                · <?= esc($item['jenis_kegiatan'] ?? '-') ?>
                            </span>
                        </td>

                        <td>
                            <?= esc($formatTanggal(
                                $item['submitted_at']
                                ?? $item['created_at']
                                ?? null
                            )) ?>
                        </td>

                        <td>
                            <span class="<?= esc($getBadgeClass($status)) ?>">
                                <?= esc($getStatusLabel($status)) ?>
                            </span>
                        </td>

                        <td>
                            <a href="<?= esc($detailUrl, 'attr') ?>"
                               class="dashboard-detail-button">
                                Detail →
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php endif; ?>
</section>


<!-- PANDUAN PROSES -->

<section class="card">
    <div class="section-header">
        <div class="section-heading">
            <h2>Bagaimana Proses Pengajuan Berjalan?</h2>
            <p>Gambaran singkat dari pengajuan hingga dokumen tersedia.</p>
        </div>
    </div>

    <div class="dashboard-guide-grid">

        <div class="dashboard-guide-item">
            <div class="dashboard-guide-number">01</div>
            <strong>Kirim Pengajuan</strong>
            <p>
                Pilih jenis surat dan lengkapi data kegiatan serta anggota
                jika diperlukan.
            </p>
        </div>

        <div class="dashboard-guide-item">
            <div class="dashboard-guide-number">02</div>
            <strong>Tunggu Pemeriksaan</strong>
            <p>
                Administrator memeriksa informasi dan bukti kegiatan
                sebelum menentukan keputusan.
            </p>
        </div>

        <div class="dashboard-guide-item">
            <div class="dashboard-guide-number">03</div>
            <strong>Periksa Hasilnya</strong>
            <p>
                Buka detail pengajuan untuk melihat status, komentar,
                nomor surat, dan dokumen yang tersedia.
            </p>
        </div>

    </div>
</section>

<?= $this->endSection() ?>