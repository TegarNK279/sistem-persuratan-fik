
<?= $this->extend('layouts/app') ?>

<?= $this->section('title') ?>Master Data Mitra Magang<?= $this->endSection() ?>


<?= $this->section('page_header') ?>

<div class="page-heading">

    <div>
        <p class="eyebrow">MASTER DATA</p>

        <h1>Mitra Magang</h1>

        <p>
            Kelola nama dan alamat mitra atau perusahaan
            tujuan untuk pengajuan Surat Pengantar.
        </p>
    </div>

    <div class="page-actions">
        <a
            href="#form-tambah-mitra"
            class="btn btn-primary"
        >
            <span>+</span>
            Tambah Mitra
        </a>
    </div>

</div>

<?= $this->endSection() ?>


<?= $this->section('content') ?>

<?php
$daftarMitra = is_array($mitra ?? null)
    ? $mitra
    : [];

$editData = is_array($editMitra ?? null)
    ? $editMitra
    : null;

$totalMitra = count($daftarMitra);
$totalAktif = 0;
$totalNonaktif = 0;

foreach ($daftarMitra as $item) {
    if ((int) ($item['aktif'] ?? 0) === 1) {
        $totalAktif++;
    } else {
        $totalNonaktif++;
    }
}
?>


<!-- PESAN SISTEM -->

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


<!-- RINGKASAN MITRA -->

<div class="stat-grid">

    <article class="stat-card">

        <div class="stat-icon">▤</div>

        <div class="stat-content">
            <span class="stat-label">Seluruh Mitra</span>

            <strong class="stat-value">
                <?= esc($totalMitra) ?>
            </strong>

            <span class="stat-note">
                Terdaftar di master data
            </span>
        </div>

    </article>


    <article class="stat-card stat-approved">

        <div class="stat-icon">✓</div>

        <div class="stat-content">
            <span class="stat-label">Mitra Aktif</span>

            <strong class="stat-value">
                <?= esc($totalAktif) ?>
            </strong>

            <span class="stat-note">
                Tersedia untuk dipilih
            </span>
        </div>

    </article>


    <article class="stat-card stat-rejected">

        <div class="stat-icon">×</div>

        <div class="stat-content">
            <span class="stat-label">Mitra Nonaktif</span>

            <strong class="stat-value">
                <?= esc($totalNonaktif) ?>
            </strong>

            <span class="stat-note">
                Tidak tersedia pada pengajuan baru
            </span>
        </div>

    </article>

</div>


<!-- FORM EDIT MITRA -->

<?php if ($editData !== null): ?>

    <section class="card" id="form-edit-mitra">

        <div class="section-header">

            <div class="section-heading">

                <p class="eyebrow">PERUBAHAN DATA</p>

                <h2>
                    Edit Mitra #<?= esc($editData['id']) ?>
                </h2>

                <p>
                    Perbarui informasi mitra tanpa harus
                    menonaktifkan dan membuat ulang data.
                </p>

            </div>

            <span class="badge badge-warning">
                Mode Edit
            </span>

        </div>


        <form
            action="<?= site_url(
                'admin/master-data/mitra/'
                . (int) $editData['id']
                . '/edit'
            ) ?>"
            method="post"
            class="application-form"
        >

            <?= csrf_field() ?>


            <div class="form-field-grid">

                <div class="form-field form-field-full">

                    <label for="edit_nama_mitra">
                        Nama Mitra
                        <span class="form-required">*</span>
                    </label>

                    <input
                        class="form-control"
                        type="text"
                        id="edit_nama_mitra"
                        name="nama_mitra"
                        maxlength="200"
                        value="<?= esc(
                            old(
                                'nama_mitra',
                                $editData['nama_mitra'] ?? ''
                            )
                        ) ?>"
                        placeholder="Masukkan nama mitra"
                        required
                    >

                </div>


                <div class="form-field form-field-full">

                    <label for="edit_alamat">
                        Alamat Mitra
                    </label>

                    <textarea
                        class="form-control"
                        id="edit_alamat"
                        name="alamat"
                        rows="4"
                        placeholder="Masukkan alamat lengkap mitra"
                    ><?= esc(
                        old(
                            'alamat',
                            $editData['alamat'] ?? ''
                        )
                    ) ?></textarea>

                    <small class="form-help-text">
                        Periksa ejaan, nomor jalan, kecamatan,
                        kabupaten, dan kode pos sebelum menyimpan.
                    </small>

                </div>

            </div>


            <div class="application-form-footer">

                <p class="form-footer-note">
                    Perubahan akan diterapkan pada data mitra
                    yang dipilih.
                </p>

                <div class="form-footer-actions">

                    <a
                        href="<?= site_url('admin/master-data/mitra') ?>"
                        class="btn btn-outline"
                    >
                        Batal
                    </a>

                    <button
                        type="submit"
                        class="btn btn-primary"
                    >
                        Simpan Perubahan
                    </button>

                </div>

            </div>

        </form>

    </section>

<?php endif; ?>


<!-- FORM TAMBAH MITRA -->

<section class="card" id="form-tambah-mitra">

    <div class="section-header">

        <div class="section-heading">

            <h2>Tambah Mitra Baru</h2>

            <p>
                Daftarkan mitra atau perusahaan yang belum
                tersedia pada master data.
            </p>

        </div>

    </div>


    <form
        action="<?= site_url('admin/master-data/mitra') ?>"
        method="post"
        class="application-form"
    >

        <?= csrf_field() ?>


        <div class="form-field-grid">

            <div class="form-field form-field-full">

                <label for="nama_mitra">
                    Nama Mitra
                    <span class="form-required">*</span>
                </label>

                <input
                    class="form-control"
                    type="text"
                    id="nama_mitra"
                    name="nama_mitra"
                    maxlength="200"
                    value="<?= esc(old('nama_mitra') ?? '') ?>"
                    placeholder="Contoh: Fakultas Ilmu Komputer Universitas AMIKOM Purwokerto"
                    required
                >

            </div>


            <div class="form-field form-field-full">

                <label for="alamat">
                    Alamat Mitra
                </label>

                <textarea
                    class="form-control"
                    id="alamat"
                    name="alamat"
                    rows="3"
                    placeholder="Masukkan alamat lengkap mitra"
                ><?= esc(old('alamat') ?? '') ?></textarea>

                <small class="form-help-text">
                    Gunakan alamat yang sesuai dengan data resmi mitra.
                </small>

            </div>

        </div>


        <div class="application-form-footer">

            <p class="form-footer-note">
                Mitra baru akan ditambahkan melalui proses
                penyimpanan yang sudah ada.
            </p>

            <div class="form-footer-actions">

                <button
                    type="reset"
                    class="btn btn-outline"
                >
                    Bersihkan Form
                </button>

                <button
                    type="submit"
                    class="btn btn-primary"
                >
                    Simpan Mitra
                    <span>→</span>
                </button>

            </div>

        </div>

    </form>

</section>


<!-- DAFTAR MITRA -->

<section class="card">

    <div class="section-header">

        <div class="section-heading">

            <h2>Daftar Mitra</h2>

            <p>
                Cari mitra, periksa statusnya, atau perbarui
                data yang perlu dikoreksi.
            </p>

        </div>

        <span class="badge badge-neutral">
            <?= esc($totalMitra) ?> Data
        </span>

    </div>


    <!-- PENCARIAN DAN FILTER -->

    <div class="admin-filter-panel">

        <div class="admin-filter-grid">

            <div class="form-field">

                <label for="cari-mitra">
                    Pencarian
                </label>

                <input
                    class="form-control"
                    type="search"
                    id="cari-mitra"
                    placeholder="Cari nama atau alamat mitra..."
                    autocomplete="off"
                >

            </div>


            <div class="form-field">

                <label for="filter-status-mitra">
                    Status Mitra
                </label>

                <select
                    class="form-control"
                    id="filter-status-mitra"
                >
                    <option value="">Semua Status</option>
                    <option value="aktif">Aktif</option>
                    <option value="nonaktif">Nonaktif</option>
                </select>

            </div>


            <div class="admin-filter-actions">

                <button
                    type="button"
                    class="btn btn-outline"
                    id="reset-filter-mitra"
                >
                    Reset
                </button>

            </div>

        </div>

    </div>


    <?php if (empty($daftarMitra)): ?>

        <div class="empty-state">

            <div class="empty-state-icon">▤</div>

            <h3>Belum Ada Mitra</h3>

            <p>
                Tambahkan mitra magang melalui formulir di atas.
            </p>

            <a
                href="#form-tambah-mitra"
                class="btn btn-primary"
            >
                + Tambah Mitra
            </a>

        </div>

    <?php else: ?>

        <div class="table-wrap">

            <table class="data-table" id="tabel-mitra">

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama Mitra</th>
                        <th>Alamat</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>


                <tbody>

                <?php foreach ($daftarMitra as $item): ?>

                    <?php
                    $id = (int) ($item['id'] ?? 0);

                    $namaMitra = (string) (
                        $item['nama_mitra'] ?? ''
                    );

                    $alamatMitra = (string) (
                        $item['alamat'] ?? ''
                    );

                    $aktif = (int) (
                        $item['aktif'] ?? 0
                    ) === 1;

                    $statusMitra = $aktif
                        ? 'aktif'
                        : 'nonaktif';

                    $teksCari = strtolower(
                        $id . ' '
                        . $namaMitra . ' '
                        . $alamatMitra
                    );
                    ?>

                    <tr
                        data-search="<?= esc($teksCari, 'attr') ?>"
                        data-status="<?= esc($statusMitra, 'attr') ?>"
                    >

                        <td>
                            <span class="admin-id-label">
                                #<?= esc($id) ?>
                            </span>
                        </td>


                        <td>

                            <div class="admin-table-title">

                                <strong>
                                    <?= esc($namaMitra ?: '-') ?>
                                </strong>

                                <span>
                                    Mitra magang
                                </span>

                            </div>

                        </td>


                        <td>

                            <div class="mitra-alamat">
                                <?php if (trim($alamatMitra) !== ''): ?>

                                    <?= nl2br(esc($alamatMitra)) ?>

                                <?php else: ?>

                                    <span class="text-muted">
                                        Alamat belum diisi
                                    </span>

                                <?php endif; ?>
                            </div>

                        </td>


                        <td>

                            <?php if ($aktif): ?>

                                <span class="badge badge-success">
                                    Aktif
                                </span>

                            <?php else: ?>

                                <span class="badge badge-neutral">
                                    Nonaktif
                                </span>

                            <?php endif; ?>

                        </td>


                        <td>

                            <div class="mitra-action-group">

                                <a
                                    href="<?= site_url(
                                        'admin/master-data/mitra'
                                    ) ?>?edit=<?= $id ?>#form-edit-mitra"
                                    class="admin-action-link"
                                >
                                    Edit
                                </a>


                                <form
                                    action="<?= site_url(
                                        'admin/master-data/mitra/'
                                        . $id
                                        . '/toggle'
                                    ) ?>"
                                    method="post"
                                    onsubmit="return confirm(
                                        '<?= $aktif
                                            ? 'Nonaktifkan mitra ini?'
                                            : 'Aktifkan kembali mitra ini?' ?>'
                                    );"
                                >

                                    <?= csrf_field() ?>

                                    <button
                                        type="submit"
                                        class="<?= $aktif
                                            ? 'btn btn-outline-danger'
                                            : 'btn btn-outline' ?>"
                                    >
                                        <?= $aktif
                                            ? 'Nonaktifkan'
                                            : 'Aktifkan' ?>
                                    </button>

                                </form>

                            </div>

                        </td>

                    </tr>

                <?php endforeach; ?>

                </tbody>

            </table>

        </div>


        <div class="table-footer">

            <span
                class="admin-results-count"
                id="jumlah-mitra"
                aria-live="polite"
            >
                Menampilkan <?= esc($totalMitra) ?>
                dari <?= esc($totalMitra) ?> mitra
            </span>

            <span>
                Mitra nonaktif tetap tersimpan di master data.
            </span>

        </div>


        <div
            class="empty-state"
            id="mitra-tidak-ditemukan"
            hidden
        >

            <div class="empty-state-icon">⌕</div>

            <h3>Mitra Tidak Ditemukan</h3>

            <p>
                Tidak ada mitra yang sesuai dengan pencarian
                atau filter status saat ini.
            </p>

            <button
                type="button"
                class="btn btn-outline"
                id="reset-filter-mitra-kosong"
            >
                Hapus Filter
            </button>

        </div>

    <?php endif; ?>

</section>


<style>
/* Penyempurnaan khusus tabel mitra */

.mitra-alamat {
    min-width: 180px;
    max-width: 430px;

    color: var(--ink-600);
    font-size: 12px;
    line-height: 1.75;

    overflow-wrap: anywhere;
}

.mitra-action-group {
    display: flex;
    align-items: center;
    gap: 7px;
    flex-wrap: wrap;

    min-width: 150px;
}

.mitra-action-group form {
    margin: 0;
}

.mitra-action-group .btn {
    white-space: nowrap;
}

.btn-outline-danger {
    display: inline-flex;
    align-items: center;
    justify-content: center;

    min-height: 33px;
    padding: 7px 10px;

    border: 1px solid #F5B8C3;
    border-radius: 8px;

    color: var(--red-700);
    background: #FFF5F6;

    font-size: 11px;
    font-weight: 800;

    cursor: pointer;
}

.btn-outline-danger:hover {
    border-color: #EFA7B5;
    background: var(--red-100);
}

@media (max-width: 580px) {
    .mitra-alamat {
        min-width: 190px;
        max-width: 280px;
    }

    .mitra-action-group {
        flex-direction: column;
        align-items: stretch;
    }

    .mitra-action-group > a,
    .mitra-action-group form,
    .mitra-action-group form button {
        width: 100%;
    }
}
</style>


<script>
(function () {
    'use strict';

    const search = document.getElementById('cari-mitra');
    const filterStatus = document.getElementById('filter-status-mitra');
    const resetButton = document.getElementById('reset-filter-mitra');
    const resetEmptyButton = document.getElementById(
        'reset-filter-mitra-kosong'
    );

    const table = document.getElementById('tabel-mitra');
    const countLabel = document.getElementById('jumlah-mitra');
    const emptyState = document.getElementById(
        'mitra-tidak-ditemukan'
    );

    if (!search || !filterStatus || !table) {
        return;
    }

    const rows = Array.from(
        table.querySelectorAll('tbody tr')
    );

    function applyFilters() {
        const query = search.value.trim().toLowerCase();
        const status = filterStatus.value;

        let visibleCount = 0;

        rows.forEach(function (row) {
            const teks = row.dataset.search || '';
            const rowStatus = row.dataset.status || '';

            const cocokTeks =
                query === '' || teks.includes(query);

            const cocokStatus =
                status === '' || rowStatus === status;

            const tampil = cocokTeks && cocokStatus;

            row.hidden = !tampil;

            if (tampil) {
                visibleCount++;
            }
        });

        if (countLabel) {
            countLabel.textContent =
                'Menampilkan ' + visibleCount
                + ' dari ' + rows.length + ' mitra';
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
        filterStatus.value = '';

        applyFilters();
    }

    search.addEventListener('input', applyFilters);
    filterStatus.addEventListener('change', applyFilters);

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
