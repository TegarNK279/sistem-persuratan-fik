
<?= $this->extend('layouts/app') ?>

<?= $this->section('title') ?>Timeline Magang<?= $this->endSection() ?>


<?= $this->section('page_header') ?>

<?php
$semesterLabel = ucfirst(
    strtolower((string) ($periode['semester'] ?? ''))
);

$tahunMulai = $periode['tahun_mulai'] ?? '-';
$tahunSelesai = $periode['tahun_selesai'] ?? '-';

$daftarTimeline = is_array($timeline ?? null)
    ? $timeline
    : [];

$editData = is_array($editTimeline ?? null)
    ? $editTimeline
    : null;

$totalTimeline = count($daftarTimeline);
$totalAktif = 0;
$totalNonaktif = 0;

foreach ($daftarTimeline as $item) {
    if ((int) ($item['aktif'] ?? 0) === 1) {
        $totalAktif++;
    } else {
        $totalNonaktif++;
    }
}
?>

<div class="page-heading">

    <div>
        <p class="eyebrow">MASTER DATA / TIMELINE</p>

        <h1>Timeline Magang</h1>

        <p>
            Kelola urutan kegiatan dan waktu pelaksanaan
            untuk periode magang yang dipilih.
        </p>

        <div style="margin-top: 12px;">
            <span class="master-data-period-label">
                <?= esc($semesterLabel) ?>
                <?= esc($tahunMulai) ?>/<?= esc($tahunSelesai) ?>
            </span>
        </div>
    </div>

    <div class="page-actions">
        <a
            href="<?= site_url('admin/master-data/periode') ?>"
            class="btn btn-outline"
        >
            ← Kembali ke Periode
        </a>
    </div>

</div>

<?= $this->endSection() ?>


<?= $this->section('content') ?>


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


<!-- RINGKASAN -->

<div class="stat-grid">

    <article class="stat-card">

        <div class="stat-icon">▦</div>

        <div class="stat-content">
            <span class="stat-label">Seluruh Kegiatan</span>

            <strong class="stat-value">
                <?= esc($totalTimeline) ?>
            </strong>

            <span class="stat-note">
                Dalam periode ini
            </span>
        </div>

    </article>


    <article class="stat-card stat-approved">

        <div class="stat-icon">✓</div>

        <div class="stat-content">
            <span class="stat-label">Kegiatan Aktif</span>

            <strong class="stat-value">
                <?= esc($totalAktif) ?>
            </strong>

            <span class="stat-note">
                Tersedia pada timeline
            </span>
        </div>

    </article>


    <article class="stat-card stat-rejected">

        <div class="stat-icon">×</div>

        <div class="stat-content">
            <span class="stat-label">Kegiatan Nonaktif</span>

            <strong class="stat-value">
                <?= esc($totalNonaktif) ?>
            </strong>

            <span class="stat-note">
                Tidak ditampilkan sebagai kegiatan aktif
            </span>
        </div>

    </article>

</div>


<div class="master-data-layout">

    <div class="master-data-main">


        <!-- EDIT TIMELINE -->

        <?php if ($editData !== null): ?>

            <section
                class="card master-data-form-card"
                id="form-edit-timeline"
            >

                <div class="section-header">

                    <div class="section-heading">

                        <p class="eyebrow">PERUBAHAN DATA</p>

                        <h2>
                            Edit Kegiatan #<?= esc($editData['id']) ?>
                        </h2>

                        <p>
                            Perbarui informasi kegiatan
                            tanpa perlu membuat ulang data.
                        </p>

                    </div>

                    <span class="badge badge-warning">
                        Mode Edit
                    </span>

                </div>


                <form
                    action="<?= site_url(
                        'admin/master-data/periode/'
                        . $periode['id']
                        . '/timeline/'
                        . $editData['id']
                        . '/edit'
                    ) ?>"
                    method="post"
                    class="application-form"
                >

                    <?= csrf_field() ?>


                    <div class="form-field-grid">

                        <div class="form-field">

                            <label for="edit_urutan">
                                Urutan Kegiatan
                                <span class="form-required">*</span>
                            </label>

                            <input
                                class="form-control"
                                type="number"
                                id="edit_urutan"
                                name="urutan"
                                min="1"
                                step="1"
                                value="<?= esc(
                                    old(
                                        'urutan',
                                        $editData['urutan'] ?? ''
                                    )
                                ) ?>"
                                required
                            >

                        </div>


                        <div class="form-field">

                            <label for="edit_waktu_pelaksanaan">
                                Waktu Pelaksanaan
                                <span class="form-required">*</span>
                            </label>

                            <input
                                class="form-control"
                                type="text"
                                id="edit_waktu_pelaksanaan"
                                name="waktu_pelaksanaan"
                                maxlength="255"
                                value="<?= esc(
                                    old(
                                        'waktu_pelaksanaan',
                                        $editData['waktu_pelaksanaan'] ?? ''
                                    )
                                ) ?>"
                                placeholder="Contoh: 19-23 Oktober 2026"
                                required
                            >

                        </div>


                        <div class="form-field form-field-full">

                            <label for="edit_kegiatan">
                                Nama Kegiatan
                                <span class="form-required">*</span>
                            </label>

                            <textarea
                                class="form-control"
                                id="edit_kegiatan"
                                name="kegiatan"
                                rows="4"
                                required
                            ><?= esc(
                                old(
                                    'kegiatan',
                                    $editData['kegiatan'] ?? ''
                                )
                            ) ?></textarea>

                        </div>

                    </div>


                    <div class="application-form-footer">

                        <p class="form-footer-note">
                            Periksa kembali urutan, nama, dan jadwal
                            kegiatan sebelum menyimpan perubahan.
                        </p>

                        <div class="form-footer-actions">

                            <a
                                href="<?= site_url(
                                    'admin/master-data/periode/'
                                    . $periode['id']
                                    . '/timeline'
                                ) ?>"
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


        <!-- FORM TAMBAH KEGIATAN -->

        <section class="card master-data-form-card">

            <div class="section-header">

                <div class="section-heading">

                    <h2>Tambah Kegiatan Timeline</h2>

                    <p>
                        Tambahkan kegiatan baru pada
                        <?= esc($semesterLabel) ?>
                        <?= esc($tahunMulai) ?>/<?= esc($tahunSelesai) ?>.
                    </p>

                </div>

            </div>


            <form
                action="<?= site_url(
                    'admin/master-data/periode/'
                    . $periode['id']
                    . '/timeline'
                ) ?>"
                method="post"
                class="application-form"
            >

                <?= csrf_field() ?>


                <div class="form-field-grid">

                    <div class="form-field">

                        <label for="urutan">
                            Urutan Kegiatan
                            <span class="form-required">*</span>
                        </label>

                        <input
                            class="form-control"
                            type="number"
                            id="urutan"
                            name="urutan"
                            min="1"
                            step="1"
                            value="<?= esc(old('urutan') ?? '') ?>"
                            placeholder="Contoh: 1"
                            required
                        >

                        <small class="form-help-text">
                            Masukkan posisi kegiatan dalam timeline.
                        </small>

                    </div>


                    <div class="form-field">

                        <label for="waktu_pelaksanaan">
                            Waktu Pelaksanaan
                            <span class="form-required">*</span>
                        </label>

                        <input
                            class="form-control"
                            type="text"
                            id="waktu_pelaksanaan"
                            name="waktu_pelaksanaan"
                            maxlength="255"
                            value="<?= esc(
                                old('waktu_pelaksanaan') ?? ''
                            ) ?>"
                            placeholder="Contoh: 19-23 Oktober 2026"
                            required
                        >

                        <small class="form-help-text">
                            Gunakan format tanggal atau rentang tanggal
                            yang jelas dan konsisten.
                        </small>

                    </div>


                    <div class="form-field form-field-full">

                        <label for="kegiatan">
                            Nama Kegiatan
                            <span class="form-required">*</span>
                        </label>

                        <textarea
                            class="form-control"
                            id="kegiatan"
                            name="kegiatan"
                            rows="3"
                            placeholder="Jelaskan nama dan kegiatan yang akan dilaksanakan"
                            required
                        ><?= esc(old('kegiatan') ?? '') ?></textarea>

                    </div>

                </div>


                <div class="master-data-note">

                    <span class="master-data-note-icon">i</span>

                    <span>
                        Gunakan urutan dan jadwal yang sesuai dengan
                        timeline resmi. Kegiatan aktif akan tersedia
                        dalam timeline periode ini.
                    </span>

                </div>


                <div class="application-form-footer">

                    <p class="form-footer-note">
                        Kegiatan akan ditambahkan pada periode
                        yang sedang dibuka.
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
                            Simpan Kegiatan
                            <span>→</span>
                        </button>

                    </div>

                </div>

            </form>

        </section>


        <!-- DAFTAR TIMELINE -->

        <section class="card">

            <div class="section-header">

                <div class="section-heading">

                    <h2>Daftar Timeline</h2>

                    <p>
                        Periksa urutan, jadwal, dan status
                        kegiatan pada periode ini.
                    </p>

                </div>

                <span class="badge badge-neutral">
                    <?= esc($totalTimeline) ?> Kegiatan
                </span>

            </div>


            <div class="master-data-filter">

                <div class="form-field">

                    <label for="cari-timeline">
                        Pencarian
                    </label>

                    <input
                        class="form-control"
                        type="search"
                        id="cari-timeline"
                        placeholder="Cari nama kegiatan atau jadwal..."
                        autocomplete="off"
                    >

                </div>

                <button
                    type="button"
                    class="btn btn-outline"
                    id="reset-cari-timeline"
                >
                    Reset
                </button>

            </div>


            <?php if (empty($daftarTimeline)): ?>

                <div class="empty-state master-data-empty">

                    <div class="empty-state-icon">▦</div>

                    <h3>Belum Ada Kegiatan</h3>

                    <p>
                        Tambahkan kegiatan sesuai jadwal resmi
                        untuk periode magang ini.
                    </p>

                </div>

            <?php else: ?>

                <div class="table-wrap">

                    <table
                        class="data-table master-data-table"
                        id="tabel-timeline"
                    >

                        <thead>
                            <tr>
                                <th>Urutan</th>
                                <th>Kegiatan</th>
                                <th>Waktu Pelaksanaan</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>


                        <tbody>

                        <?php foreach ($daftarTimeline as $item): ?>

                            <?php
                            $id = (int) ($item['id'] ?? 0);

                            $urutan = (int) ($item['urutan'] ?? 0);

                            $namaKegiatan = (string) (
                                $item['kegiatan'] ?? ''
                            );

                            $waktu = (string) (
                                $item['waktu_pelaksanaan'] ?? ''
                            );

                            $aktif = (int) (
                                $item['aktif'] ?? 0
                            ) === 1;

                            $searchText = strtolower(
                                $urutan . ' '
                                . $namaKegiatan . ' '
                                . $waktu
                            );
                            ?>

                            <tr
                                data-search="<?= esc($searchText, 'attr') ?>"
                            >

                                <td>
                                    <span class="master-data-timeline-order">
                                        <?= esc($urutan) ?>
                                    </span>
                                </td>


                                <td>

                                    <div class="master-data-activity">
                                        <?= nl2br(esc($namaKegiatan)) ?>

                                        <small>
                                            ID kegiatan: #<?= esc($id) ?>
                                        </small>
                                    </div>

                                </td>


                                <td>
                                    <span class="master-data-year">
                                        <?= esc($waktu ?: '-') ?>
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


                                <td class="cell-actions">

                                    <div class="master-data-action-group">

                                        <a
                                            href="<?= site_url(
                                                'admin/master-data/periode/'
                                                . $periode['id']
                                                . '/timeline'
                                            ) ?>?edit=<?= $id ?>#form-edit-timeline"
                                            class="admin-action-link"
                                        >
                                            Edit
                                        </a>


                                        <form
                                            action="<?= site_url(
                                                'admin/master-data/timeline/'
                                                . $id
                                                . '/toggle'
                                            ) ?>"
                                            method="post"
                                            onsubmit="return confirm(
                                                '<?= $aktif
                                                    ? 'Nonaktifkan kegiatan ini?'
                                                    : 'Aktifkan kembali kegiatan ini?' ?>'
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
                        id="jumlah-hasil-timeline"
                        class="admin-results-count"
                        aria-live="polite"
                    >
                        Menampilkan <?= esc($totalTimeline) ?>
                        dari <?= esc($totalTimeline) ?> kegiatan
                    </span>

                    <span>
                        Edit untuk memperbaiki nama, urutan, atau jadwal.
                    </span>

                </div>


                <div
                    class="empty-state master-data-empty"
                    id="timeline-tidak-ditemukan"
                    hidden
                >

                    <div class="empty-state-icon">⌕</div>

                    <h3>Kegiatan Tidak Ditemukan</h3>

                    <p>
                        Tidak ada kegiatan yang sesuai dengan pencarian.
                    </p>

                    <button
                        type="button"
                        class="btn btn-outline"
                        id="reset-cari-timeline-kosong"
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

            <div class="master-data-note-icon">i</div>

            <h3>Periode yang Dipilih</h3>

            <p>
                <strong>
                    <?= esc($semesterLabel) ?>
                    <?= esc($tahunMulai) ?>/<?= esc($tahunSelesai) ?>
                </strong>
            </p>

            <ul>
                <li>
                    Total kegiatan:
                    <strong><?= esc($totalTimeline) ?></strong>
                </li>

                <li>
                    Kegiatan aktif:
                    <strong><?= esc($totalAktif) ?></strong>
                </li>

                <li>
                    Kegiatan nonaktif:
                    <strong><?= esc($totalNonaktif) ?></strong>
                </li>
            </ul>

        </section>


        <section class="master-data-side-card">

            <h3>Pengaturan Urutan</h3>

            <p>
                Kolom urutan menentukan posisi kegiatan
                pada timeline. Jika melakukan perubahan,
                periksa kembali urutan seluruh kegiatan agar
                sesuai dengan jadwal resmi fakultas.
            </p>

        </section>


        <section class="master-data-side-card">

            <h3>Aktif dan Nonaktif</h3>

            <p>
                Kegiatan nonaktif tetap tersimpan dalam
                master data. Gunakan fitur aktifkan kembali
                apabila kegiatan diperlukan lagi.
            </p>

        </section>


        <a
            href="<?= site_url('admin/master-data/periode') ?>"
            class="btn btn-outline w-full"
        >
            ← Kembali ke Periode
        </a>

    </aside>

</div>


<script>
(function () {
    'use strict';

    const search = document.getElementById('cari-timeline');
    const resetButton = document.getElementById('reset-cari-timeline');
    const resetEmptyButton = document.getElementById(
        'reset-cari-timeline-kosong'
    );

    const table = document.getElementById('tabel-timeline');
    const countLabel = document.getElementById('jumlah-hasil-timeline');
    const emptyState = document.getElementById(
        'timeline-tidak-ditemukan'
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
                + ' dari ' + rows.length + ' kegiatan';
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
