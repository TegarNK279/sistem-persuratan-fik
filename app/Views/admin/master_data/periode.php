
<?= $this->extend('layouts/app') ?>

<?= $this->section('title') ?>Master Data Periode Magang<?= $this->endSection() ?>


<?= $this->section('page_header') ?>

<div class="page-heading">

    <div>
        <p class="eyebrow">MASTER DATA</p>

        <h1>Periode Magang</h1>

        <p>
            Kelola semester dan tahun magang serta atur
            timeline kegiatan untuk setiap periode.
        </p>
    </div>

    <div class="page-actions">
        <a
            href="#form-tambah-periode"
            class="btn btn-primary"
        >
            <span>+</span>
            Tambah Periode
        </a>
    </div>

</div>

<?= $this->endSection() ?>


<?= $this->section('content') ?>

<?php
$daftarPeriode = is_array($periode ?? null)
    ? $periode
    : [];

$totalPeriode = count($daftarPeriode);
$totalAktif = 0;
$totalNonaktif = 0;

foreach ($daftarPeriode as $item) {
    if ((int) ($item['aktif'] ?? 0) === 1) {
        $totalAktif++;
    } else {
        $totalNonaktif++;
    }
}
?>


<!-- NOTIFIKASI -->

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


<!-- STATISTIK -->

<div class="stat-grid">

    <article class="stat-card">

        <div class="stat-icon">▦</div>

        <div class="stat-content">
            <span class="stat-label">Seluruh Periode</span>

            <strong class="stat-value">
                <?= esc($totalPeriode) ?>
            </strong>

            <span class="stat-note">
                Terdaftar di master data
            </span>
        </div>

    </article>


    <article class="stat-card stat-approved">

        <div class="stat-icon">✓</div>

        <div class="stat-content">
            <span class="stat-label">Periode Aktif</span>

            <strong class="stat-value">
                <?= esc($totalAktif) ?>
            </strong>

            <span class="stat-note">
                Tersedia untuk pengajuan
            </span>
        </div>

    </article>


    <article class="stat-card stat-rejected">

        <div class="stat-icon">×</div>

        <div class="stat-content">
            <span class="stat-label">Periode Nonaktif</span>

            <strong class="stat-value">
                <?= esc($totalNonaktif) ?>
            </strong>

            <span class="stat-note">
                Tidak tersedia untuk pengajuan baru
            </span>
        </div>

    </article>

</div>


<div class="master-data-layout">

    <div class="master-data-main">


        <!-- FORM TAMBAH PERIODE -->

        <section
            class="card master-data-form-card"
            id="form-tambah-periode"
        >

            <div class="section-header">

                <div class="section-heading">

                    <h2>Tambah Periode Baru</h2>

                    <p>
                        Tentukan semester dan rentang tahun
                        sesuai kalender magang fakultas.
                    </p>

                </div>

            </div>


            <form
                action="<?= site_url('admin/master-data/periode') ?>"
                method="post"
                class="application-form"
            >

                <?= csrf_field() ?>


                <div class="form-field-grid">

                    <div class="form-field form-field-full">

                        <label for="semester">
                            Semester
                            <span class="form-required">*</span>
                        </label>

                        <select
                            class="form-control"
                            id="semester"
                            name="semester"
                            required
                        >

                            <option value="">
                                -- Pilih Semester --
                            </option>

                            <option
                                value="GASAL"
                                <?= old('semester') === 'GASAL'
                                    ? 'selected'
                                    : '' ?>
                            >
                                Gasal
                            </option>

                            <option
                                value="GENAP"
                                <?= old('semester') === 'GENAP'
                                    ? 'selected'
                                    : '' ?>
                            >
                                Genap
                            </option>

                        </select>

                    </div>


                    <div class="form-field">

                        <label for="tahun_mulai">
                            Tahun Mulai
                            <span class="form-required">*</span>
                        </label>

                        <input
                            class="form-control"
                            type="number"
                            id="tahun_mulai"
                            name="tahun_mulai"
                            min="1901"
                            max="2155"
                            step="1"
                            value="<?= esc(old('tahun_mulai') ?? '') ?>"
                            placeholder="Contoh: 2026"
                            required
                        >

                    </div>


                    <div class="form-field">

                        <label for="tahun_selesai">
                            Tahun Selesai
                            <span class="form-required">*</span>
                        </label>

                        <input
                            class="form-control"
                            type="number"
                            id="tahun_selesai"
                            name="tahun_selesai"
                            min="1901"
                            max="2155"
                            step="1"
                            value="<?= esc(old('tahun_selesai') ?? '') ?>"
                            placeholder="Contoh: 2027"
                            required
                        >

                    </div>

                </div>


                <div class="master-data-note">

                    <span class="master-data-note-icon">i</span>

                    <span>
                        Pastikan tahun mulai dan tahun selesai sesuai
                        periode resmi. Form ini tidak mengubah
                        periode yang sudah terdaftar.
                    </span>

                </div>


                <div class="application-form-footer">

                    <p class="form-footer-note">
                        Setelah disimpan, atur timeline kegiatan
                        melalui daftar periode.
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
                            Simpan Periode
                            <span>→</span>
                        </button>

                    </div>

                </div>

            </form>

        </section>


        <!-- DAFTAR PERIODE -->

        <section class="card">

            <div class="section-header">

                <div class="section-heading">

                    <h2>Daftar Periode</h2>

                    <p>
                        Periksa status periode dan buka timeline
                        untuk mengelola jadwal kegiatan.
                    </p>

                </div>

                <span class="badge badge-neutral">
                    <?= esc($totalPeriode) ?> Data
                </span>

            </div>


            <div class="master-data-filter">

                <div class="form-field">

                    <label for="cari-periode">
                        Cari Periode
                    </label>

                    <input
                        class="form-control"
                        type="search"
                        id="cari-periode"
                        placeholder="Cari semester atau tahun..."
                        autocomplete="off"
                    >

                </div>

                <button
                    type="button"
                    class="btn btn-outline"
                    id="reset-cari-periode"
                >
                    Reset
                </button>

            </div>


            <?php if (empty($daftarPeriode)): ?>

                <div class="empty-state master-data-empty">

                    <div class="empty-state-icon">▦</div>

                    <h3>Belum Ada Periode Magang</h3>

                    <p>
                        Tambahkan periode berdasarkan kalender
                        resmi yang ditetapkan fakultas.
                    </p>

                    <a
                        href="#form-tambah-periode"
                        class="btn btn-primary"
                    >
                        + Tambah Periode
                    </a>

                </div>

            <?php else: ?>

                <div class="table-wrap">

                    <table
                        class="data-table master-data-table"
                        id="tabel-periode"
                    >

                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Semester</th>
                                <th>Periode Tahun</th>
                                <th>Status</th>
                                <th>Timeline</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>


                        <tbody>

                        <?php foreach ($daftarPeriode as $item): ?>

                            <?php
                            $id = (int) ($item['id'] ?? 0);

                            $semesterAsli = strtoupper(
                                (string) ($item['semester'] ?? '')
                            );

                            $semesterLabel = ucfirst(
                                strtolower($semesterAsli)
                            );

                            $tahunMulai = (string) (
                                $item['tahun_mulai'] ?? ''
                            );

                            $tahunSelesai = (string) (
                                $item['tahun_selesai'] ?? ''
                            );

                            $aktif = (int) (
                                $item['aktif'] ?? 0
                            ) === 1;

                            $searchText = strtolower(
                                $id . ' '
                                . $semesterLabel . ' '
                                . $tahunMulai . ' '
                                . $tahunSelesai
                            );
                            ?>

                            <tr
                                data-search="<?= esc($searchText, 'attr') ?>"
                            >

                                <td>
                                    <span class="admin-id-label">
                                        #<?= esc($id) ?>
                                    </span>
                                </td>


                                <td>
                                    <span class="master-data-period-label">
                                        <?= esc($semesterLabel) ?>
                                    </span>
                                </td>


                                <td>
                                    <span class="master-data-year">
                                        <?= esc($tahunMulai) ?>
                                        /
                                        <?= esc($tahunSelesai) ?>
                                    </span>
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
                                    <a
                                        href="<?= site_url(
                                            'admin/master-data/periode/'
                                            . $id
                                            . '/timeline'
                                        ) ?>"
                                        class="admin-action-link"
                                    >
                                        Kelola Timeline
                                        <span>→</span>
                                    </a>
                                </td>


                                <td class="cell-actions">

                                    <div class="master-data-action-group">

                                        <form
                                            action="<?= site_url(
                                                'admin/master-data/periode/'
                                                . $id
                                                . '/toggle'
                                            ) ?>"
                                            method="post"
                                            onsubmit="return confirm(
                                                '<?= $aktif
                                                    ? 'Nonaktifkan periode ini?'
                                                    : 'Aktifkan kembali periode ini?' ?>'
                                            );"
                                        >

                                            <?= csrf_field() ?>

                                            <?php if ($aktif): ?>

                                                <button
                                                    type="submit"
                                                    class="btn btn-outline-danger"
                                                >
                                                    Nonaktifkan
                                                </button>

                                            <?php else: ?>

                                                <button
                                                    type="submit"
                                                    class="btn btn-outline"
                                                >
                                                    Aktifkan
                                                </button>

                                            <?php endif; ?>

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
                        id="jumlah-periode"
                        class="admin-results-count"
                        aria-live="polite"
                    >
                        Menampilkan <?= esc($totalPeriode) ?>
                        dari <?= esc($totalPeriode) ?> periode
                    </span>

                    <span>
                        Kelola jadwal melalui tombol Kelola Timeline.
                    </span>

                </div>


                <div
                    class="empty-state master-data-empty"
                    id="periode-tidak-ditemukan"
                    hidden
                >

                    <div class="empty-state-icon">⌕</div>

                    <h3>Periode Tidak Ditemukan</h3>

                    <p>
                        Tidak ada periode yang sesuai dengan pencarian.
                    </p>

                    <button
                        type="button"
                        class="btn btn-outline"
                        id="reset-cari-periode-kosong"
                    >
                        Hapus Pencarian
                    </button>

                </div>

            <?php endif; ?>

        </section>

    </div>


    <!-- PANEL INFORMASI -->

    <aside class="master-data-side">

        <section class="master-data-side-card">

            <div class="info-marker">i</div>

            <h3>Pengelolaan Periode</h3>

            <p>
                Periode magang menjadi dasar pemilihan jadwal
                kegiatan dan tujuan mitra pada formulir Surat Pengantar.
            </p>

            <ul>
                <li>Pilih semester Gasal atau Genap.</li>
                <li>Gunakan rentang tahun sesuai kalender resmi.</li>
                <li>Nonaktifkan periode yang tidak lagi digunakan.</li>
            </ul>

        </section>


        <section class="master-data-side-card">

            <h3>Timeline Magang</h3>

            <p>
                Setiap periode memiliki daftar kegiatan, urutan,
                dan waktu pelaksanaan sendiri. Kelola melalui
                tombol Kelola Timeline pada tabel.
            </p>

        </section>


        <section class="master-data-side-card">

            <h3>Perlu Diperhatikan</h3>

            <p>
                Menonaktifkan periode membuatnya tidak tersedia
                untuk pengajuan baru. Periksa dampaknya sebelum
                mengubah status periode yang masih digunakan.
            </p>

        </section>

    </aside>

</div>


<script>
(function () {
    'use strict';

    const search = document.getElementById('cari-periode');
    const resetButton = document.getElementById('reset-cari-periode');
    const resetEmptyButton = document.getElementById(
        'reset-cari-periode-kosong'
    );

    const table = document.getElementById('tabel-periode');
    const countLabel = document.getElementById('jumlah-periode');
    const emptyState = document.getElementById(
        'periode-tidak-ditemukan'
    );

    if (!search || !table) {
        return;
    }

    const rows = Array.from(
        table.querySelectorAll('tbody tr')
    );

    function applySearch() {
        const query = search.value.trim().toLowerCase();
        let visibleCount = 0;

        rows.forEach(function (row) {
            const text = row.dataset.search || '';
            const visible = query === '' || text.includes(query);

            row.hidden = !visible;

            if (visible) {
                visibleCount++;
            }
        });

        if (countLabel) {
            countLabel.textContent =
                'Menampilkan ' + visibleCount
                + ' dari ' + rows.length + ' periode';
        }

        if (emptyState) {
            emptyState.hidden = visibleCount !== 0;
        }

        const tableWrap = table.closest('.table-wrap');

        if (tableWrap) {
            tableWrap.hidden = visibleCount === 0;
        }
    }

    function resetSearch() {
        search.value = '';
        applySearch();
    }

    search.addEventListener('input', applySearch);

    if (resetButton) {
        resetButton.addEventListener('click', resetSearch);
    }

    if (resetEmptyButton) {
        resetEmptyButton.addEventListener('click', resetSearch);
    }

    applySearch();
})();
</script>

<?= $this->endSection() ?>
