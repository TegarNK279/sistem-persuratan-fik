
<?= $this->extend('layouts/app') ?>

<?= $this->section('title') ?>
Detail Pengajuan #<?= esc($pengajuan['id']) ?>
<?= $this->endSection() ?>


<?= $this->section('page_header') ?>

<?php
$statusPengajuan = strtoupper(
    (string) ($pengajuan['status'] ?? '')
);

$statusClass = match ($statusPengajuan) {
    'DISETUJUI' => 'badge badge-success',
    'DITOLAK' => 'badge badge-danger',
    'MENUNGGU' => 'badge badge-warning',
    default => 'badge badge-neutral',
};

$statusLabel = match ($statusPengajuan) {
    'DISETUJUI' => 'Disetujui',
    'DITOLAK' => 'Ditolak',
    'MENUNGGU' => 'Menunggu',
    default => $statusPengajuan,
};

$kodeSurat = (string) (
    $pengajuan['jenis_surat_kode'] ?? ''
);

$surat = $surat ?? null;
$suratTugas = $suratTugas ?? null;
$suratPengantar = $suratPengantar ?? null;
$anggota = is_array($anggota ?? null) ? $anggota : [];
$logs = is_array($logs ?? null) ? $logs : [];

/*
 * Penandatangan disimpan pada data_snapshot arsip surat.
 * Fitur ini hanya digunakan untuk Surat Tugas.
 */
$suratSnapshot = [];

if (!empty($surat['data_snapshot'])) {
    $decodedSnapshot = json_decode(
        (string) $surat['data_snapshot'],
        true
    );

    if (is_array($decodedSnapshot)) {
        $suratSnapshot = $decodedSnapshot;
    }
}

$penandatanganSurat = strtoupper((string) (
    $suratSnapshot['penandatangan']
    ?? $suratSnapshot['template']['penandatangan']
    ?? ''
));

$penandatanganLabel = match ($penandatanganSurat) {
    'DEKAN' => 'Dekan',
    'WAKIL_DEKAN' => 'Wakil Dekan',
    default => '-',
};

$submittedAt = $pengajuan['submitted_at']
    ?? $pengajuan['created_at']
    ?? null;

$formatTanggalLengkap = static function ($tanggal): string {
    if (empty($tanggal)) {
        return '-';
    }

    $timestamp = strtotime((string) $tanggal);

    if ($timestamp === false) {
        return (string) $tanggal;
    }

    $bulan = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    return date('j', $timestamp)
        . ' '
        . $bulan[(int) date('n', $timestamp)]
        . ' '
        . date('Y', $timestamp);
};

$formatTanggalWaktu = static function ($tanggal): string {
    if (empty($tanggal)) {
        return '-';
    }

    $timestamp = strtotime((string) $tanggal);

    if ($timestamp === false) {
        return (string) $tanggal;
    }

    return date('d-m-Y H:i', $timestamp);
};

$buktiUrl = trim(
    (string) ($pengajuan['bukti_kegiatan_url'] ?? '')
);

$buktiScheme = strtolower(
    (string) parse_url($buktiUrl, PHP_URL_SCHEME)
);

$buktiValid = (
    filter_var($buktiUrl, FILTER_VALIDATE_URL) !== false
    && in_array($buktiScheme, ['http', 'https'], true)
);
?>

<div class="page-heading">

    <div>
        <p class="eyebrow">ADMINISTRASI FAKULTAS</p>

        <h1>
            Detail Pengajuan #<?= esc($pengajuan['id']) ?>
        </h1>

        <p>
            Periksa informasi pemohon, data kegiatan,
            bukti keikutsertaan, serta dokumen surat.
        </p>
    </div>

    <div class="page-actions">

        <span class="<?= esc($statusClass) ?>">
            <?= esc($statusLabel) ?>
        </span>

        <a
            href="<?= site_url('admin/pengajuan') ?>"
            class="btn btn-outline"
        >
            ← Kembali ke Daftar
        </a>

    </div>

</div>

<?= $this->endSection() ?>


<?= $this->section('content') ?>

<?php if (session()->getFlashdata('success')): ?>

    <div class="alert alert-success" role="status">
        <strong>Berhasil</strong>
        <?= esc(session()->getFlashdata('success')) ?>
    </div>

<?php endif; ?>


<?php if (session()->getFlashdata('error')): ?>

    <div class="alert alert-error" role="alert">
        <strong>Terjadi kendala</strong>
        <?= esc(session()->getFlashdata('error')) ?>
    </div>

<?php endif; ?>


<div class="admin-detail-grid">

    <!-- KOLOM KIRI -->

    <div class="admin-detail-stack">


        <!-- INFORMASI UMUM -->

        <section class="card">

            <div class="section-header">

                <div class="section-heading">
                    <h2>Informasi Pengajuan</h2>
                    <p>
                        Identitas pemohon dan status pengajuan.
                    </p>
                </div>

                <span class="admin-id-label">
                    #<?= esc($pengajuan['id']) ?>
                </span>

            </div>


            <div class="admin-info-grid">

                <div class="admin-info-item">
                    <span class="admin-info-label">
                        Nama Pemohon
                    </span>

                    <span class="admin-info-value">
                        <?= esc($pengajuan['user_name'] ?? '-') ?>
                    </span>
                </div>


                <div class="admin-info-item">
                    <span class="admin-info-label">
                        Email Pemohon
                    </span>

                    <span class="admin-info-value">
                        <?= esc($pengajuan['user_email'] ?? '-') ?>
                    </span>
                </div>


                <div class="admin-info-item">
                    <span class="admin-info-label">
                        Jenis Surat
                    </span>

                    <span class="admin-info-value">
                        <?= esc($pengajuan['jenis_surat_nama'] ?? '-') ?>
                        (<?= esc($kodeSurat ?: '-') ?>)
                    </span>
                </div>


                <div class="admin-info-item">
                    <span class="admin-info-label">
                        Jenis Kegiatan
                    </span>

                    <span class="admin-info-value">
                        <?= esc(
                            ucfirst(
                                strtolower(
                                    (string) (
                                        $pengajuan['jenis_kegiatan'] ?? '-'
                                    )
                                )
                            )
                        ) ?>
                    </span>
                </div>


                <div class="admin-info-item">
                    <span class="admin-info-label">
                        Tanggal Pengajuan
                    </span>

                    <span class="admin-info-value">
                        <?= esc($formatTanggalWaktu($submittedAt)) ?>
                    </span>
                </div>


                <div class="admin-info-item">
                    <span class="admin-info-label">
                        Status
                    </span>

                    <span>
                        <span class="<?= esc($statusClass) ?>">
                            <?= esc($statusLabel) ?>
                        </span>
                    </span>
                </div>

            </div>

        </section>


        <!-- BUKTI KEGIATAN -->

        <section class="card">

            <div class="section-header">

                <div class="section-heading">
                    <h2>Bukti Kegiatan</h2>

                    <p>
                        Tautan ini digunakan untuk pemeriksaan admin,
                        bukan untuk dicetak dalam surat.
                    </p>
                </div>

            </div>


            <div class="admin-evidence-box">

                <div class="admin-evidence-icon">
                    ↗
                </div>

                <div class="admin-evidence-content">

                    <strong>Link Bukti Keikutsertaan</strong>

                    <?php if ($buktiValid): ?>

                        <p>
                            Periksa bukti kegiatan sebelum menyetujui
                            pengajuan.
                        </p>

                        <a
                            href="<?= esc($buktiUrl, 'attr') ?>"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="btn btn-primary"
                        >
                            Buka Bukti Kegiatan
                            <span>↗</span>
                        </a>

                    <?php else: ?>

                        <p>
                            Bukti kegiatan belum tersedia atau tautan
                            tidak valid. Hubungi pemohon sesuai prosedur
                            fakultas sebelum mengambil keputusan.
                        </p>

                    <?php endif; ?>

                </div>

            </div>

        </section>


        <!-- DETAIL SURAT TUGAS -->

        <?php if ($kodeSurat === '06' && $suratTugas !== null): ?>

            <section class="card">

                <div class="section-header">

                    <div class="section-heading">
                        <h2>Detail Surat Tugas</h2>

                        <p>
                            Informasi kegiatan yang diajukan.
                        </p>
                    </div>

                </div>


                <div class="admin-info-grid">

                    <div class="admin-info-item full-width">
                        <span class="admin-info-label">
                            Tujuan Kegiatan
                        </span>

                        <span class="admin-info-value">
                            <?= nl2br(
                                esc(
                                    $suratTugas['tujuan_kegiatan'] ?? '-'
                                )
                            ) ?>
                        </span>
                    </div>


                    <div class="admin-info-item full-width">
                        <span class="admin-info-label">
                            Tempat Pelaksanaan
                        </span>

                        <span class="admin-info-value">
                            <?= esc(
                                $suratTugas['tempat_pelaksanaan'] ?? '-'
                            ) ?>
                        </span>
                    </div>


                    <div class="admin-info-item">
                        <span class="admin-info-label">
                            Tanggal Mulai
                        </span>

                        <span class="admin-info-value">
                            <?= esc(
                                $formatTanggalLengkap(
                                    $suratTugas['tanggal_mulai'] ?? null
                                )
                            ) ?>
                        </span>
                    </div>


                    <div class="admin-info-item">
                        <span class="admin-info-label">
                            Tanggal Selesai
                        </span>

                        <span class="admin-info-value">
                            <?= esc(
                                $formatTanggalLengkap(
                                    $suratTugas['tanggal_selesai'] ?? null
                                )
                            ) ?>
                        </span>
                    </div>

                </div>

            </section>

        <?php endif; ?>


        <!-- DETAIL SURAT PENGANTAR -->

        <?php if (
            $kodeSurat === '03'
            && $suratPengantar !== null
        ): ?>

            <section class="card">

                <div class="section-header">

                    <div class="section-heading">
                        <h2>Detail Surat Pengantar</h2>

                        <p>
                            Periode magang dan mitra tujuan.
                        </p>
                    </div>

                </div>


                <div class="admin-info-grid">

                    <div class="admin-info-item full-width">
                        <span class="admin-info-label">
                            Mitra / Perusahaan Tujuan
                        </span>

                        <span class="admin-info-value">
                            <?= esc(
                                $suratPengantar['nama_mitra'] ?? '-'
                            ) ?>
                        </span>
                    </div>


                    <div class="admin-info-item full-width">
                        <span class="admin-info-label">
                            Alamat Mitra
                        </span>

                        <span class="admin-info-value">
                            <?= nl2br(
                                esc(
                                    $suratPengantar['alamat_mitra'] ?? '-'
                                )
                            ) ?>
                        </span>
                    </div>


                    <div class="admin-info-item">
                        <span class="admin-info-label">
                            Periode Magang
                        </span>

                        <span class="admin-info-value">
                            <?= esc(
                                ucfirst(
                                    strtolower(
                                        (string) (
                                            $suratPengantar['periode_semester']
                                            ?? '-'
                                        )
                                    )
                                )
                            ) ?>

                            <?= esc(
                                $suratPengantar['periode_tahun_mulai']
                                ?? '-'
                            ) ?>

                            /

                            <?= esc(
                                $suratPengantar['periode_tahun_selesai']
                                ?? '-'
                            ) ?>
                        </span>
                    </div>

                </div>

            </section>

        <?php endif; ?>


        <!-- DAFTAR ANGGOTA -->

        <section class="card">

            <div class="section-header">

                <div class="section-heading">
                    <h2>Data Anggota</h2>

                    <p>
                        Seluruh anggota yang akan tercantum
                        di dalam dokumen surat.
                    </p>
                </div>

                <span class="badge badge-neutral">
                    <?= esc(count($anggota)) ?> Anggota
                </span>

            </div>


            <?php if (empty($anggota)): ?>

                <div class="empty-state">

                    <div class="empty-state-icon">♙</div>

                    <h3>Data Anggota Tidak Tersedia</h3>

                    <p>
                        Tidak ada anggota yang ditemukan untuk pengajuan ini.
                    </p>

                </div>

            <?php else: ?>

                <div class="table-wrap">

                    <table class="data-table">

                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama</th>
                                <th>NIDN/NIM</th>
                                <th>Jabatan</th>
                                <th>Program Studi</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php foreach ($anggota as $item): ?>

                            <tr>

                                <td>
                                    <?= esc($item['urutan'] ?? '-') ?>
                                </td>

                                <td class="cell-strong">
                                    <?= esc($item['nama'] ?? '-') ?>
                                </td>

                                <td>
                                    <?= esc($item['nidn_nim'] ?? '-') ?>
                                </td>

                                <td>
                                    <?= esc(
                                        $item['jabatan_snapshot'] ?? '-'
                                    ) ?>
                                </td>

                                <td>
                                    <?= esc(
                                        $item['program_studi_snapshot'] ?? '-'
                                    ) ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        </section>


        <!-- RIWAYAT AUDIT -->

        <section class="card">

            <div class="section-header">

                <div class="section-heading">
                    <h2>Riwayat Pengajuan</h2>

                    <p>
                        Catatan aktivitas dan perubahan status.
                    </p>
                </div>

            </div>


            <?php if (empty($logs)): ?>

                <div class="empty-state">

                    <div class="empty-state-icon">◷</div>

                    <h3>Belum Ada Riwayat</h3>

                    <p>
                        Aktivitas pengajuan akan tercatat di sini.
                    </p>

                </div>

            <?php else: ?>

                <ol class="admin-timeline-list">

                    <?php foreach ($logs as $index => $log): ?>

                        <?php
                        $statusSebelum = (string) (
                            $log['status_sebelum'] ?? '-'
                        );

                        $statusSesudah = (string) (
                            $log['status_sesudah'] ?? '-'
                        );
                        ?>

                        <li class="admin-timeline-item">

                            <span class="admin-timeline-marker">
                                <?= esc($index + 1) ?>
                            </span>

                            <div class="admin-timeline-content">

                                <strong>
                                    <?= esc(
                                        str_replace(
                                            '_',
                                            ' ',
                                            (string) (
                                                $log['aksi'] ?? 'Aktivitas'
                                            )
                                        )
                                    ) ?>
                                </strong>

                                <span>
                                    <?= esc(
                                        $log['actor_name'] ?? '-'
                                    ) ?>
                                    ·
                                    <?= esc(
                                        $formatTanggalWaktu(
                                            $log['created_at'] ?? null
                                        )
                                    ) ?>
                                </span>

                                <span>
                                    Status:
                                    <?= esc($statusSebelum) ?>
                                    →
                                    <?= esc($statusSesudah) ?>
                                </span>

                                <?php if (!empty($log['komentar'])): ?>

                                    <span>
                                        Catatan:
                                        <?= nl2br(
                                            esc($log['komentar'])
                                        ) ?>
                                    </span>

                                <?php endif; ?>

                            </div>

                        </li>

                    <?php endforeach; ?>

                </ol>

            <?php endif; ?>

        </section>

    </div>


    <!-- KOLOM KANAN -->

    <aside class="admin-detail-stack">


        <!-- TINDAKAN PERSETUJUAN -->

        <?php if ($statusPengajuan === 'MENUNGGU'): ?>

            <section class="admin-approval-box">

                <h3>Keputusan Admin</h3>

                <p>
                    Periksa data pemohon dan bukti kegiatan.
                    Setelah disetujui, sistem akan mengalokasikan
                    nomor surat dan membuat dokumen secara otomatis.
                </p>


                <div class="admin-approval-actions">

                    <form
                        action="<?= site_url(
                            'admin/pengajuan/'
                            . $pengajuan['id']
                            . '/approve'
                        ) ?>"
                        method="post"
                        onsubmit="return confirm(
                            'Setujui pengajuan ini? Proses akan mengalokasikan nomor surat.'
                        );"
                    >
                        <?= csrf_field() ?>

                        <?php if ($kodeSurat === '06'): ?>
                            <div class="form-field" style="margin-bottom: 12px;">
                                <label
                                    for="penandatangan"
                                    class="admin-info-label"
                                    style="
                                        display: block;
                                        margin-bottom: 7px;
                                        color: var(--ink-700);
                                        font-weight: 750;
                                    "
                                >
                                    Penandatangan Surat Tugas
                                </label>

                                <select
                                    class="form-control"
                                    id="penandatangan"
                                    name="penandatangan"
                                    required
                                >
                                    <option value="" selected disabled>
                                        Pilih penandatangan
                                    </option>

                                    <option value="DEKAN">
                                        Dekan
                                    </option>

                                    <option value="WAKIL_DEKAN">
                                        Wakil Dekan
                                    </option>
                                </select>

                                <small class="form-help-text">
                                    Pilihan ini menentukan template Surat Tugas
                                    yang digunakan untuk membuat DOCX dan PDF.
                                </small>
                            </div>
                        <?php endif; ?>

                        <button
                            type="submit"
                            class="btn btn-primary w-full"
                        >
                            ✓ Setujui Pengajuan
                        </button>

                    </form>


                    <form
                        action="<?= site_url(
                            'admin/pengajuan/'
                            . $pengajuan['id']
                            . '/reject'
                        ) ?>"
                        method="post"
                        class="admin-reject-form"
                    >

                        <?= csrf_field() ?>

                        <label for="komentar">
                            Komentar Penolakan
                        </label>

                        <textarea
                            id="komentar"
                            name="komentar"
                            rows="4"
                            maxlength="5000"
                            placeholder="Jelaskan alasan penolakan kepada pemohon..."
                            required
                        ></textarea>

                        <button
                            type="submit"
                            class="btn btn-danger w-full"
                            onclick="return confirm(
                                'Tolak pengajuan ini? Pastikan komentar sudah benar.'
                            );"
                        >
                            Tolak Pengajuan
                        </button>

                    </form>

                </div>

            </section>

        <?php elseif ($statusPengajuan === 'DITOLAK'): ?>

            <section class="admin-approval-box">

                <h3>Pengajuan Ditolak</h3>

                <p>
                    Pengajuan ini sudah memiliki keputusan penolakan.
                </p>

                <div class="admin-rejection-note">

                    <?= nl2br(
                        esc(
                            $pengajuan['rejection_comment']
                            ?? $pengajuan['komentar_penolakan']
                            ?? 'Komentar penolakan tidak tersedia.'
                        )
                    ) ?>

                </div>

            </section>

        <?php else: ?>

            <section class="admin-approval-box">

                <h3>Pengajuan Sudah Diproses</h3>

                <p>
                    Status pengajuan ini adalah
                    <strong><?= esc($statusLabel) ?></strong>.
                    Nomor surat tidak akan dialokasikan ulang
                    hanya karena halaman ini dibuka.
                </p>

            </section>

        <?php endif; ?>


        <!-- DOKUMEN -->

        <?php if ($statusPengajuan === 'DISETUJUI'): ?>

            <section class="card">

                <div class="section-header">

                    <div class="section-heading">
                        <h2>Dokumen Surat</h2>

                        <p>
                            Nomor surat dan file yang tersedia.
                        </p>
                    </div>

                </div>


                <?php if (!empty($surat)): ?>

                    <div class="admin-info-item mb-16">
                        <span class="admin-info-label">
                            Nomor Surat
                        </span>

                        <span class="admin-info-value">
                            <?= esc($surat['nomor_surat'] ?? '-') ?>
                        </span>
                    <?php if (
                        $kodeSurat === '06'
                        && $penandatanganSurat !== ''
                    ): ?>
                        <div class="admin-info-item mb-16">
                            <span class="admin-info-label">
                                Penandatangan
                            </span>

                            <span class="admin-info-value">
                                <?= esc($penandatanganLabel) ?>
                            </span>
                        </div>
                    <?php endif; ?>


                    <div class="admin-document-list">

                        <div class="admin-document-row">

                            <div class="admin-document-icon">
                                DOCX
                            </div>

                            <div class="admin-document-meta">
                                <strong>Dokumen Word</strong>

                                <span>
                                    <?= !empty($surat['docx_path'])
                                        ? 'File siap diunduh'
                                        : 'File belum tersedia' ?>
                                </span>
                            </div>

                            <?php if (!empty($surat['docx_path'])): ?>

                                <a
                                    href="<?= site_url(
                                        'admin/pengajuan/'
                                        . $pengajuan['id']
                                        . '/dokumen/docx'
                                    ) ?>"
                                    class="admin-action-link"
                                >
                                    Unduh
                                </a>

                            <?php endif; ?>

                        </div>


                        <div class="admin-document-row">

                            <div class="admin-document-icon">
                                PDF
                            </div>

                            <div class="admin-document-meta">
                                <strong>Dokumen PDF</strong>

                                <span>
                                    <?= !empty($surat['pdf_path'])
                                        ? 'File siap diunduh'
                                        : 'File belum tersedia' ?>
                                </span>
                            </div>

                            <?php if (!empty($surat['pdf_path'])): ?>

                                <a
                                    href="<?= site_url(
                                        'admin/pengajuan/'
                                        . $pengajuan['id']
                                        . '/dokumen/pdf'
                                    ) ?>"
                                    class="admin-action-link"
                                >
                                    Unduh
                                </a>

                            <?php endif; ?>

                        </div>

                    </div>


                    <?php if (
                        empty($surat['docx_path'])
                        || empty($surat['pdf_path'])
                    ): ?>

                        <div class="divider"></div>

                        <p class="text-muted mb-16">
                            Salah satu format belum tersedia.
                            Kamu bisa mencoba membuat dokumen kembali
                            dengan nomor surat yang sudah ada.
                        </p>

                        <form
                            action="<?= site_url(
                                'admin/pengajuan/'
                                . $pengajuan['id']
                                . '/generate-dokumen'
                            ) ?>"
                            method="post"
                            onsubmit="return confirm(
                                'Buat ulang dokumen menggunakan nomor surat yang sama?'
                            );"
                        >
                            <?= csrf_field() ?>

                            <button
                                type="submit"
                                class="btn btn-secondary w-full"
                            >
                                Buat Ulang Dokumen
                            </button>

                        </form>

                    <?php endif; ?>

                <?php else: ?>

                    <div class="empty-state">

                        <div class="empty-state-icon">▤</div>

                        <h3>Arsip Surat Tidak Ditemukan</h3>

                        <p>
                            Status sudah disetujui, tetapi data arsip
                            surat belum tersedia. Periksa database
                            sebelum mencoba tindakan lanjutan.
                        </p>

                    </div>

                <?php endif; ?>

            </section>

        <?php endif; ?>


        <!-- CATATAN PROSES -->

        <section class="application-side-card">

            <h3>Informasi Proses</h3>

            <?php if ($kodeSurat === '06'): ?>

                <p>
                    Surat Tugas mengikuti aturan tanggal surat H-2
                    dari tanggal mulai kegiatan. Penomoran mengikuti
                    slot tanggal yang dialokasikan oleh sistem.
                </p>

            <?php elseif ($kodeSurat === '03'): ?>

                <p>
                    Surat Pengantar menggunakan tanggal persetujuan
                    dan timeline kegiatan dari periode magang
                    yang dipilih.
                </p>

            <?php else: ?>

                <p>
                    Periksa jenis surat serta aturan prosesnya
                    sebelum mengambil keputusan.
                </p>

            <?php endif; ?>

        </section>

    </aside>

</div>

<?= $this->endSection() ?>
