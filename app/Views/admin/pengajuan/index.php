
<?= $this->extend('layouts/app') ?>

<?= $this->section('title') ?>Daftar Pengajuan<?= $this->endSection() ?>

<?= $this->section('page_header') ?>

<div class="page-heading">

    <div>
        <p class="eyebrow">ADMINISTRASI FAKULTAS</p>

        <h1>Daftar Pengajuan</h1>

        <p>
            Periksa pengajuan surat, tinjau data pemohon,
            dan proses persetujuan melalui satu halaman.
        </p>
    </div>

</div>

<?= $this->endSection() ?>


<?= $this->section('content') ?>

<?php
$daftar = is_array($pengajuan ?? null)
    ? $pengajuan
    : [];

$total = count($daftar);
$menunggu = 0;
$disetujui = 0;
$ditolak = 0;

foreach ($daftar as $item) {
    $status = strtoupper((string) ($item['status'] ?? ''));

    if ($status === 'MENUNGGU') {
        $menunggu++;
    } elseif ($status === 'DISETUJUI') {
        $disetujui++;
    } elseif ($status === 'DITOLAK') {
        $ditolak++;
    }
}

$getBadgeClass = static function ($status): string {
    return match (strtoupper((string) $status)) {
        'DISETUJUI' => 'badge badge-success',
        'DITOLAK' => 'badge badge-danger',
        'MENUNGGU' => 'badge badge-warning',
        default => 'badge badge-neutral',
    };
};

$getStatusLabel = static function ($status): string {
    return match (strtoupper((string) $status)) {
        'DISETUJUI' => 'Disetujui',
        'DITOLAK' => 'Ditolak',
        'MENUNGGU' => 'Menunggu',
        default => ucfirst(strtolower((string) $status)),
    };
};

$formatTanggal = static function ($tanggal): string {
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

<?php if (session()->getFlashdata('success')): ?>

    <div class="alert alert-success" role="status">
        <?= esc(session()->getFlashdata('success')) ?>
    </div>

<?php endif; ?>

<?php if (session()->getFlashdata('error')): ?>

    <div class="alert alert-error" role="alert">
        <?= esc(session()->getFlashdata('error')) ?>
    </div>

<?php endif; ?>


<!-- RINGKASAN -->

<div class="stat-grid">

    <article class="stat-card">

        <div class="stat-icon">▤</div>

        <div class="stat-content">
            <span class="stat-label">Seluruh Pengajuan</span>

            <strong class="stat-value">
                <?= esc($total) ?>
            </strong>

            <span class="stat-note">
                Semua jenis surat
            </span>
        </div>

    </article>


    <article class="stat-card stat-pending">

        <div class="stat-icon">◷</div>

        <div class="stat-content">
            <span class="stat-label">Menunggu</span>

            <strong class="stat-value">
                <?= esc($menunggu) ?>
            </strong>

            <span class="stat-note">
                Memerlukan pemeriksaan
            </span>
        </div>

    </article>


    <article class="stat-card stat-approved">

        <div class="stat-icon">✓</div>

        <div class="stat-content">
            <span class="stat-label">Disetujui</span>

            <strong class="stat-value">
                <?= esc($disetujui) ?>
            </strong>

            <span class="stat-note">
                Sudah diproses
            </span>
        </div>

    </article>


    <article class="stat-card stat-rejected">

        <div class="stat-icon">×</div>

        <div class="stat-content">
            <span class="stat-label">Ditolak</span>

            <strong class="stat-value">
                <?= esc($ditolak) ?>
            </strong>

            <span class="stat-note">
                Memiliki keputusan penolakan
            </span>
        </div>

    </article>

</div>


<!-- PENCARIAN DAN FILTER -->

<section class="admin-filter-panel">

    <div class="section-header">

        <div class="section-heading">
            <h2>Filter Pengajuan</h2>

            <p>
                Cari berdasarkan pemohon, ID, jenis surat,
                atau email.
            </p>
        </div>

    </div>


    <div class="admin-filter-grid">

        <div class="form-field">

            <label for="search-pengajuan">
                Pencarian
            </label>

            <input
                class="form-control"
                type="search"
                id="search-pengajuan"
                placeholder="Nama pemohon, email, atau ID..."
                autocomplete="off"
            >

        </div>


        <div class="form-field">

            <label for="filter-jenis-surat">
                Jenis Surat
            </label>

            <select
                class="form-control"
                id="filter-jenis-surat"
            >
                <option value="">Semua Jenis Surat</option>
                <option value="03">Surat Pengantar</option>
                <option value="06">Surat Tugas</option>
            </select>

        </div>


        <div class="form-field">

            <label for="filter-status">
                Status
            </label>

            <select
                class="form-control"
                id="filter-status"
            >
                <option value="">Semua Status</option>
                <option value="MENUNGGU">Menunggu</option>
                <option value="DISETUJUI">Disetujui</option>
                <option value="DITOLAK">Ditolak</option>
            </select>

        </div>


        <div class="admin-filter-actions">

            <button
                type="button"
                class="btn btn-outline"
                id="reset-filter"
            >
                Reset
            </button>

        </div>

    </div>

</section>


<!-- TABEL PENGAJUAN -->

<section class="card">

    <div class="section-header">

        <div class="section-heading">
            <h2>Semua Pengajuan Surat</h2>

            <p>
                Pilih detail untuk memeriksa bukti kegiatan,
                anggota, dan memproses keputusan.
            </p>
        </div>

        <span class="badge badge-neutral">
            <?= esc($total) ?> Data
        </span>

    </div>


    <?php if (empty($daftar)): ?>

        <div class="empty-state">

            <div class="empty-state-icon">▤</div>

            <h3>Belum Ada Pengajuan</h3>

            <p>
                Pengajuan yang dikirim oleh pengguna akan
                muncul di halaman ini.
            </p>

        </div>

    <?php else: ?>

        <div class="table-wrap">

            <table class="data-table" id="tabel-pengajuan">

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Pemohon</th>
                        <th>Jenis Surat</th>
                        <th>Kegiatan</th>
                        <th>Tanggal Pengajuan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                <?php foreach ($daftar as $item): ?>

                    <?php
                    $id = (int) ($item['id'] ?? 0);

                    $status = strtoupper(
                        (string) ($item['status'] ?? '')
                    );

                    $kodeSurat = (string) (
                        $item['jenis_surat_kode'] ?? ''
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

                    $jenisKegiatan = (string) (
                        $item['jenis_kegiatan'] ?? '-'
                    );

                    $tanggalPengajuan = $item['submitted_at']
                        ?? $item['created_at']
                        ?? null;

                    $searchText = strtolower(
                        $id . ' '
                        . $namaPemohon . ' '
                        . $emailPemohon . ' '
                        . $namaJenisSurat . ' '
                        . $kodeSurat . ' '
                        . $jenisKegiatan
                    );
                    ?>

                    <tr
                        data-status="<?= esc($status, 'attr') ?>"
                        data-kode="<?= esc($kodeSurat, 'attr') ?>"
                        data-search="<?= esc($searchText, 'attr') ?>"
                    >

                        <td>
                            <span class="admin-id-label">
                                #<?= esc($id) ?>
                            </span>
                        </td>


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


                        <td>
                            <?= esc(
                                ucfirst(
                                    strtolower($jenisKegiatan)
                                )
                            ) ?>
                        </td>


                        <td>
                            <?= esc(
                                $formatTanggal($tanggalPengajuan)
                            ) ?>
                        </td>


                        <td>
                            <span class="<?= esc($getBadgeClass($status)) ?>">
                                <?= esc($getStatusLabel($status)) ?>
                            </span>
                        </td>


                        <td class="cell-actions">
                            <a
                                href="<?= site_url(
                                    'admin/pengajuan/' . $id
                                ) ?>"
                                class="admin-action-link"
                            >
                                Lihat Detail
                                <span>→</span>
                            </a>
                        </td>

                    </tr>

                <?php endforeach; ?>

                </tbody>

            </table>

        </div>


        <div class="table-footer">

            <span
                class="admin-results-count"
                id="jumlah-hasil"
                aria-live="polite"
            >
                Menampilkan <?= esc($total) ?> dari <?= esc($total) ?>
                pengajuan
            </span>

            <span>
                Klik detail untuk memproses pengajuan.
            </span>

        </div>


        <div
            class="empty-state"
            id="hasil-kosong"
            hidden
        >

            <div class="empty-state-icon">⌕</div>

            <h3>Tidak Ada Hasil</h3>

            <p>
                Tidak ada pengajuan yang sesuai dengan pencarian
                dan filter saat ini.
            </p>

            <button
                type="button"
                class="btn btn-outline"
                id="reset-filter-kosong"
            >
                Hapus Filter
            </button>

        </div>

    <?php endif; ?>

</section>


<script>
(function () {
    'use strict';

    const search = document.getElementById('search-pengajuan');
    const filterJenis = document.getElementById('filter-jenis-surat');
    const filterStatus = document.getElementById('filter-status');
    const resetButton = document.getElementById('reset-filter');
    const resetEmptyButton = document.getElementById('reset-filter-kosong');
    const resultCount = document.getElementById('jumlah-hasil');
    const emptyState = document.getElementById('hasil-kosong');
    const table = document.getElementById('tabel-pengajuan');

    if (!table) {
        return;
    }

    const rows = Array.from(
        table.querySelectorAll('tbody tr')
    );

    function applyFilters() {
        const query = (search.value || '').trim().toLowerCase();
        const jenis = filterJenis.value;
        const status = filterStatus.value;

        let visibleCount = 0;

        rows.forEach(function (row) {
            const rowSearch = row.dataset.search || '';
            const rowKode = row.dataset.kode || '';
            const rowStatus = row.dataset.status || '';

            const matchSearch =
                query === '' || rowSearch.includes(query);

            const matchJenis =
                jenis === '' || rowKode === jenis;

            const matchStatus =
                status === '' || rowStatus === status;

            const visible =
                matchSearch && matchJenis && matchStatus;

            row.hidden = !visible;

            if (visible) {
                visibleCount++;
            }
        });

        if (resultCount) {
            resultCount.textContent =
                'Menampilkan ' + visibleCount
                + ' dari ' + rows.length + ' pengajuan';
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
        filterStatus.value = '';

        applyFilters();
    }

    search.addEventListener('input', applyFilters);
    filterJenis.addEventListener('change', applyFilters);
    filterStatus.addEventListener('change', applyFilters);

    resetButton.addEventListener('click', resetFilters);

    if (resetEmptyButton) {
        resetEmptyButton.addEventListener('click', resetFilters);
    }

    applyFilters();
})();
</script>

<?= $this->endSection() ?>
