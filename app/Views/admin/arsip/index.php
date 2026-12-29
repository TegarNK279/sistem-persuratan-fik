
<?= $this->extend('layouts/app') ?>

<?= $this->section('title') ?>Arsip Surat<?= $this->endSection() ?>


<?= $this->section('page_header') ?>

<div class="page-heading">

    <div>
        <p class="eyebrow">ARSIP DIGITAL FAKULTAS</p>

        <h1>Arsip Surat</h1>

        <p>
            Lihat surat yang sudah diterbitkan, cari berdasarkan
            nomor surat atau pemohon, dan unduh dokumennya.
        </p>
    </div>

</div>

<?= $this->endSection() ?>


<?= $this->section('content') ?>

<?php
$daftarArsip = is_array($arsip ?? null)
    ? $arsip
    : [];

$totalArsip = count($daftarArsip);
$totalDocx = 0;
$totalPdf = 0;

foreach ($daftarArsip as $item) {
    if (!empty($item['docx_path'])) {
        $totalDocx++;
    }

    if (!empty($item['pdf_path'])) {
        $totalPdf++;
    }
}

$formatTanggalArsip = static function ($tanggal): string {
    if (empty($tanggal)) {
        return '-';
    }

    $timestamp = strtotime((string) $tanggal);

    if ($timestamp === false) {
        return (string) $tanggal;
    }

    $bulan = [
        1 => 'Jan',
        2 => 'Feb',
        3 => 'Mar',
        4 => 'Apr',
        5 => 'Mei',
        6 => 'Jun',
        7 => 'Jul',
        8 => 'Agu',
        9 => 'Sep',
        10 => 'Okt',
        11 => 'Nov',
        12 => 'Des',
    ];

    return date('d', $timestamp)
        . ' '
        . $bulan[(int) date('n', $timestamp)]
        . ' '
        . date('Y', $timestamp);
};
?>


<!-- RINGKASAN ARSIP -->

<div class="stat-grid">

    <article class="stat-card">

        <div class="stat-icon">▤</div>

        <div class="stat-content">
            <span class="stat-label">Total Surat</span>

            <strong class="stat-value">
                <?= esc($totalArsip) ?>
            </strong>

            <span class="stat-note">
                Surat yang sudah diterbitkan
            </span>
        </div>

    </article>


    <article class="stat-card stat-approved">

        <div class="stat-icon">W</div>

        <div class="stat-content">
            <span class="stat-label">Dokumen DOCX</span>

            <strong class="stat-value">
                <?= esc($totalDocx) ?>
            </strong>

            <span class="stat-note">
                Tersedia dari <?= esc($totalArsip) ?> surat
            </span>
        </div>

    </article>


    <article class="stat-card">

        <div class="stat-icon">P</div>

        <div class="stat-content">
            <span class="stat-label">Dokumen PDF</span>

            <strong class="stat-value">
                <?= esc($totalPdf) ?>
            </strong>

            <span class="stat-note">
                Tersedia dari <?= esc($totalArsip) ?> surat
            </span>
        </div>

    </article>

</div>


<!-- DAFTAR ARSIP -->

<section class="card">

    <div class="section-header">

        <div class="section-heading">

            <h2>Daftar Surat Terbit</h2>

            <p>
                Surat diurutkan berdasarkan tanggal surat
                terbaru. Pilih detail untuk melihat pengajuan asalnya.
            </p>

        </div>

        <span class="badge badge-neutral">
            <?= esc($totalArsip) ?> Surat
        </span>

    </div>


    <!-- PENCARIAN DAN FILTER -->

    <div class="admin-filter-panel">

        <div class="admin-filter-grid">

            <div class="form-field">

                <label for="cari-arsip">
                    Pencarian
                </label>

                <input
                    class="form-control"
                    type="search"
                    id="cari-arsip"
                    placeholder="Nomor surat, nama pemohon, atau email..."
                    autocomplete="off"
                >

            </div>


            <div class="form-field">

                <label for="filter-jenis-arsip">
                    Jenis Surat
                </label>

                <select
                    class="form-control"
                    id="filter-jenis-arsip"
                >

                    <option value="">
                        Semua Jenis Surat
                    </option>

                    <option value="03">
                        Surat Pengantar
                    </option>

                    <option value="06">
                        Surat Tugas
                    </option>

                </select>

            </div>


            <div class="form-field">

                <label for="filter-format-arsip">
                    Ketersediaan Dokumen
                </label>

                <select
                    class="form-control"
                    id="filter-format-arsip"
                >

                    <option value="">
                        Semua Format
                    </option>

                    <option value="docx">
                        DOCX tersedia
                    </option>

                    <option value="pdf">
                        PDF tersedia
                    </option>

                    <option value="lengkap">
                        DOCX dan PDF tersedia
                    </option>

                </select>

            </div>


            <div class="admin-filter-actions">

                <button
                    type="button"
                    class="btn btn-outline"
                    id="reset-filter-arsip"
                >
                    Reset
                </button>

            </div>

        </div>

    </div>


    <?php if (empty($daftarArsip)): ?>

        <div class="empty-state">

            <div class="empty-state-icon">▤</div>

            <h3>Belum Ada Arsip Surat</h3>

            <p>
                Surat akan muncul di sini setelah pengajuan
                disetujui dan data arsipnya berhasil dibuat.
            </p>

            <a
                href="<?= site_url('admin/pengajuan') ?>"
                class="btn btn-primary"
            >
                Buka Daftar Pengajuan
                <span>→</span>
            </a>

        </div>

    <?php else: ?>

        <div class="table-wrap">

            <table
                class="data-table"
                id="tabel-arsip"
            >

                <thead>

                    <tr>
                        <th>Nomor Surat</th>
                        <th>Pemohon</th>
                        <th>Jenis Surat</th>
                        <th>Tanggal Surat</th>
                        <th>Dokumen</th>
                        <th>Aksi</th>
                    </tr>

                </thead>


                <tbody>

                <?php foreach ($daftarArsip as $item): ?>

                    <?php
                    $pengajuanId = (int) (
                        $item['pengajuan_id'] ?? 0
                    );

                    $kodeSurat = (string) (
                        $item['jenis_surat_kode'] ?? ''
                    );

                    $nomorSurat = (string) (
                        $item['nomor_surat'] ?? ''
                    );

                    $namaPemohon = (string) (
                        $item['user_name'] ?? '-'
                    );

                    $emailPemohon = (string) (
                        $item['user_email'] ?? ''
                    );

                    $namaJenisSurat = (string) (
                        $item['jenis_surat_nama'] ?? '-'
                    );

                    $tanggalSurat = $item['tanggal_surat'] ?? null;

                    $adaDocx = !empty($item['docx_path']);
                    $adaPdf = !empty($item['pdf_path']);

                    $formatTersedia = [];

                    if ($adaDocx) {
                        $formatTersedia[] = 'docx';
                    }

                    if ($adaPdf) {
                        $formatTersedia[] = 'pdf';
                    }

                    $searchText = strtolower(
                        $nomorSurat . ' '
                        . $namaPemohon . ' '
                        . $emailPemohon . ' '
                        . $namaJenisSurat . ' '
                        . $kodeSurat . ' '
                        . $pengajuanId
                    );
                    ?>

                    <tr
                        data-search="<?= esc($searchText, 'attr') ?>"
                        data-kode="<?= esc($kodeSurat, 'attr') ?>"
                        data-docx="<?= $adaDocx ? '1' : '0' ?>"
                        data-pdf="<?= $adaPdf ? '1' : '0' ?>"
                    >

                        <!-- NOMOR SURAT -->

                        <td>

                            <div class="admin-table-title">

                                <strong class="arsip-nomor">
                                    <?= esc($nomorSurat ?: '-') ?>
                                </strong>

                                <span>
                                    Pengajuan #<?= esc($pengajuanId) ?>
                                </span>

                            </div>

                        </td>


                        <!-- PEMOHON -->

                        <td>

                            <div class="admin-table-title">

                                <strong>
                                    <?= esc($namaPemohon) ?>
                                </strong>

                                <span>
                                    <?= esc($emailPemohon) ?>
                                </span>

                            </div>

                        </td>


                        <!-- JENIS SURAT -->

                        <td>

                            <div class="admin-table-title">

                                <strong>
                                    <?= esc($namaJenisSurat) ?>
                                </strong>

                                <span>
                                    Kode <?= esc($kodeSurat ?: '-') ?>
                                </span>

                            </div>

                        </td>


                        <!-- TANGGAL SURAT -->

                        <td>
                            <?= esc(
                                $formatTanggalArsip($tanggalSurat)
                            ) ?>
                        </td>


                        <!-- STATUS FORMAT DOKUMEN -->

                        <td>

                            <div class="arsip-format-list">

                                <?php if ($adaDocx): ?>

                                    <span class="badge badge-success">
                                        DOCX
                                    </span>

                                <?php else: ?>

                                    <span class="badge badge-neutral">
                                        DOCX belum ada
                                    </span>

                                <?php endif; ?>


                                <?php if ($adaPdf): ?>

                                    <span class="badge badge-success">
                                        PDF
                                    </span>

                                <?php else: ?>

                                    <span class="badge badge-neutral">
                                        PDF belum ada
                                    </span>

                                <?php endif; ?>

                            </div>

                        </td>


                        <!-- AKSI -->

                        <td>

                            <div class="arsip-action-list">

                                <?php if ($adaDocx): ?>

                                    <a
                                        href="<?= site_url(
                                            'admin/pengajuan/'
                                            . $pengajuanId
                                            . '/dokumen/docx'
                                        ) ?>"
                                        class="admin-action-link"
                                    >
                                        Unduh DOCX
                                    </a>

                                <?php endif; ?>


                                <?php if ($adaPdf): ?>

                                    <a
                                        href="<?= site_url(
                                            'admin/pengajuan/'
                                            . $pengajuanId
                                            . '/dokumen/pdf'
                                        ) ?>"
                                        class="admin-action-link"
                                    >
                                        Unduh PDF
                                    </a>

                                <?php endif; ?>


                                <a
                                    href="<?= site_url(
                                        'admin/pengajuan/'
                                        . $pengajuanId
                                    ) ?>"
                                    class="btn btn-outline"
                                >
                                    Detail
                                </a>

                            </div>

                        </td>

                    </tr>

                <?php endforeach; ?>

                </tbody>

            </table>

        </div>


        <div class="table-footer">

            <span
                id="jumlah-hasil-arsip"
                class="admin-results-count"
                aria-live="polite"
            >
                Menampilkan <?= esc($totalArsip) ?>
                dari <?= esc($totalArsip) ?> surat
            </span>

            <span>
                Arsip mengikuti dokumen yang sudah tersimpan.
            </span>

        </div>


        <div
            class="empty-state"
            id="arsip-tidak-ditemukan"
            hidden
        >

            <div class="empty-state-icon">⌕</div>

            <h3>Arsip Tidak Ditemukan</h3>

            <p>
                Tidak ada surat yang sesuai dengan pencarian
                atau filter saat ini.
            </p>

            <button
                type="button"
                class="btn btn-outline"
                id="reset-filter-arsip-kosong"
            >
                Hapus Filter
            </button>

        </div>

    <?php endif; ?>

</section>


<style>
.arsip-nomor {
    min-width: 160px;
    max-width: 300px;
    overflow-wrap: anywhere;
    word-break: break-word;
}

.arsip-format-list,
.arsip-action-list {
    display: flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;

    min-width: 145px;
}

.arsip-action-list > a {
    white-space: nowrap;
}

@media (max-width: 640px) {
    .arsip-nomor {
        min-width: 0;
        max-width: none;
    }

    #tabel-arsip tbody tr {
        display: block;
        width: 100%;
        margin-bottom: 12px;
        padding: 10px 13px;

        border: 1px solid var(--line);
        border-radius: 12px;
        background: #FFFFFF;

        box-shadow: var(--shadow-sm);
    }

    #tabel-arsip thead {
        display: none;
    }

    #tabel-arsip,
    #tabel-arsip tbody {
        display: block;
        width: 100%;
        min-width: 0;
    }

    #tabel-arsip tbody tr[hidden] {
        display: none !important;
    }

    #tabel-arsip tbody td {
        display: grid;
        grid-template-columns: minmax(90px, 34%) minmax(0, 1fr);
        align-items: start;
        gap: 8px;

        padding: 10px 0;

        border: 0;
        border-bottom: 1px solid var(--line);

        text-align: right;
        font-size: 12px;
        overflow-wrap: anywhere;
    }

    #tabel-arsip tbody td:last-child {
        border-bottom: 0;
    }

    #tabel-arsip tbody td::before {
        color: var(--ink-500);
        font-size: 10px;
        font-weight: 800;
        text-align: left;
    }

    #tabel-arsip tbody td:nth-child(1)::before {
        content: "Nomor Surat";
    }

    #tabel-arsip tbody td:nth-child(2)::before {
        content: "Pemohon";
    }

    #tabel-arsip tbody td:nth-child(3)::before {
        content: "Jenis Surat";
    }

    #tabel-arsip tbody td:nth-child(4)::before {
        content: "Tanggal Surat";
    }

    #tabel-arsip tbody td:nth-child(5)::before {
        content: "Format";
    }

    #tabel-arsip tbody td:nth-child(6)::before {
        content: "Aksi";
    }

    #tabel-arsip tbody td:nth-child(5),
    #tabel-arsip tbody td:nth-child(6) {
        display: flex;
        justify-content: space-between;
        gap: 8px;
        flex-wrap: wrap;
        text-align: left;
    }

    .arsip-format-list,
    .arsip-action-list {
        justify-content: flex-end;
        min-width: 0;
    }

    .arsip-action-list > a {
        min-height: 31px;
        padding: 6px 8px;
        font-size: 10px;
    }
}
</style>


<script>
(function () {
    'use strict';

    const search = document.getElementById('cari-arsip');
    const filterJenis = document.getElementById('filter-jenis-arsip');
    const filterFormat = document.getElementById('filter-format-arsip');

    const resetButton = document.getElementById('reset-filter-arsip');
    const resetEmptyButton = document.getElementById(
        'reset-filter-arsip-kosong'
    );

    const table = document.getElementById('tabel-arsip');
    const countLabel = document.getElementById('jumlah-hasil-arsip');
    const emptyState = document.getElementById('arsip-tidak-ditemukan');

    if (!table || !search || !filterJenis || !filterFormat) {
        return;
    }

    const rows = Array.from(
        table.querySelectorAll('tbody tr')
    );

    function applyFilters() {
        const query = search.value.trim().toLowerCase();
        const jenis = filterJenis.value;
        const format = filterFormat.value;

        let visibleCount = 0;

        rows.forEach(function (row) {
            const text = row.dataset.search || '';
            const kode = row.dataset.kode || '';
            const hasDocx = row.dataset.docx === '1';
            const hasPdf = row.dataset.pdf === '1';

            const matchText =
                query === '' || text.includes(query);

            const matchJenis =
                jenis === '' || kode === jenis;

            let matchFormat = true;

            if (format === 'docx') {
                matchFormat = hasDocx;
            } else if (format === 'pdf') {
                matchFormat = hasPdf;
            } else if (format === 'lengkap') {
                matchFormat = hasDocx && hasPdf;
            }

            const visible =
                matchText && matchJenis && matchFormat;

            row.hidden = !visible;

            if (visible) {
                visibleCount++;
            }
        });

        if (countLabel) {
            countLabel.textContent =
                'Menampilkan ' + visibleCount
                + ' dari ' + rows.length + ' surat';
        }

        if (emptyState) {
            emptyState.hidden = visibleCount !== 0;
        }

        const tableWrap = table.closest('.table-wrap');

        if (tableWrap) {
            tableWrap.hidden = visibleCount === 0;
        }
    }

    function resetFilters() {
        search.value = '';
        filterJenis.value = '';
        filterFormat.value = '';

        applyFilters();
    }

    search.addEventListener('input', applyFilters);
    filterJenis.addEventListener('change', applyFilters);
    filterFormat.addEventListener('change', applyFilters);

    if (resetButton) {
        resetButton.addEventListener('click', resetFilters);
    }

    if (resetEmptyButton) {
        resetEmptyButton.addEventListener('click', resetFilters);
    }

    applyFilters();
})();
</script>

<?= $this->endSection() ?>
