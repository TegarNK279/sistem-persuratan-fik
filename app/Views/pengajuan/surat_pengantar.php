
<?= $this->extend('layouts/app') ?>

<?= $this->section('title') ?>Pengajuan Surat Pengantar<?= $this->endSection() ?>

<?= $this->section('page_header') ?>
<div class="page-heading">
    <div>
        <p class="eyebrow">LAYANAN PERSURATAN</p>
        <h1>Pengajuan Surat Pengantar</h1>
        <p>
            Lengkapi data pengajuan, informasi mitra, serta identitas peserta
            untuk keperluan penerbitan Surat Pengantar.
        </p>
    </div>

    <div class="page-actions">
        <a href="<?= site_url('dashboard') ?>" class="btn btn-outline">
            ← Kembali ke Dashboard
        </a>
    </div>
</div>
<?= $this->endSection() ?>


<?= $this->section('content') ?>

<?php
$periodOptions = is_array($periode ?? null) ? $periode : [];
$mitraOptions = is_array($mitra ?? null) ? $mitra : [];
$jabatanOptions = is_array($jabatan ?? null) ? $jabatan : [];
$programStudiOptions = is_array($programStudi ?? null)
    ? $programStudi
    : [];

$kategoriLama = strtoupper(
    (string) old('kategori_pengantar', 'MAGANG_FAKULTAS')
);

if (!in_array($kategoriLama, ['MAGANG_FAKULTAS', 'MAGANG_MANDIRI'], true)) {
    $kategoriLama = 'MAGANG_FAKULTAS';
}

$jenisLama = strtoupper(
    (string) old('jenis_kegiatan', 'INDIVIDU')
);

if (!in_array($jenisLama, ['INDIVIDU', 'KELOMPOK'], true)) {
    $jenisLama = 'INDIVIDU';
}

$anggotaLama = old('anggota');

if (!is_array($anggotaLama) || empty($anggotaLama)) {
    $anggotaLama = [[
        'nama' => '',
        'nidn_nim' => '',
        'jabatan_id' => '',
        'program_studi_id' => '',
    ]];
}

$anggotaLama = array_values(array_filter(
    $anggotaLama,
    static fn ($item) => is_array($item)
));

if (empty($anggotaLama)) {
    $anggotaLama = [[
        'nama' => '',
        'nidn_nim' => '',
        'jabatan_id' => '',
        'program_studi_id' => '',
    ]];
}

if ($jenisLama === 'INDIVIDU') {
    $anggotaLama = [reset($anggotaLama)];
}

$isMagangFakultas = $kategoriLama === 'MAGANG_FAKULTAS';
?>

<?php if ($success = session()->getFlashdata('success')): ?>
    <div class="alert alert-success" role="status">
        <?= esc($success) ?>
    </div>
<?php endif; ?>

<?php if ($error = session()->getFlashdata('error')): ?>
    <div class="alert alert-error" role="alert">
        <?= esc($error) ?>
    </div>
<?php endif; ?>


<style>
    /*
     * Kartu pemilihan kategori.
     * Override ini mempertahankan ukuran radio dan lebar teks
     * agar tidak berbenturan dengan CSS global app.css.
     */

    .form-field .pengantar-category-grid {
        display: grid !important;
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        align-items: stretch;
        gap: 14px;
        width: 100%;
        min-width: 0;
    }

    .form-field .pengantar-category-option {
        box-sizing: border-box;
        display: flex !important;
        flex-direction: row !important;
        align-items: flex-start !important;
        justify-content: flex-start !important;
        gap: 12px;
        position: relative;
        width: 100% !important;
        min-width: 0 !important;
        max-width: 100%;
        height: auto !important;
        min-height: 0 !important;
        margin: 0 !important;
        padding: 18px !important;
        overflow: visible;
        border: 1px solid #e7dff2;
        border-radius: 14px;
        background: #ffffff;
        cursor: pointer;
        text-align: left;
        white-space: normal;
        transition:
            border-color .15s ease,
            background .15s ease,
            box-shadow .15s ease;
    }

    .form-field .pengantar-category-option:has(input:checked) {
        border-color: #8060c6;
        background: #faf7ff;
        box-shadow: 0 0 0 3px rgba(103, 67, 178, .08);
    }

    .form-field .pengantar-category-option > input[type="radio"] {
        appearance: auto;
        -webkit-appearance: radio;
        position: static !important;
        display: block !important;
        flex: 0 0 18px !important;
        width: 18px !important;
        min-width: 18px !important;
        max-width: 18px !important;
        height: 18px !important;
        min-height: 18px !important;
        margin: 3px 0 0 !important;
        padding: 0 !important;
        transform: none !important;
        opacity: 1 !important;
        accent-color: #4b239c;
        cursor: pointer;
    }

    .form-field .pengantar-category-copy {
        display: block !important;
        flex: 1 1 auto !important;
        width: auto !important;
        min-width: 0 !important;
        max-width: 100% !important;
        margin: 0;
        padding: 0;
        overflow-wrap: break-word;
        word-break: normal;
        white-space: normal;
        text-align: left;
    }

    .pengantar-category-copy strong {
        display: block;
        margin: 0 0 7px;
        color: #302044;
        font-size: 13px;
        font-weight: 850;
        line-height: 1.5;
        white-space: normal;
        overflow-wrap: break-word;
    }

    .pengantar-category-copy small {
        display: block;
        margin: 0;
        color: #756b86;
        font-size: 12px;
        font-weight: 400;
        line-height: 1.7;
        white-space: normal;
        overflow-wrap: break-word;
    }

    .pengantar-category-badge {
        display: inline-flex;
        align-items: center;
        margin-top: 12px;
        padding: 5px 9px;
        border-radius: 7px;
        background: #eee6ff;
        color: #4b239c;
        font-size: 10px;
        font-weight: 800;
        line-height: 1.5;
    }

    .pengantar-category-badge.mandiri {
        background: #fff3cd;
        color: #895b00;
    }

    .pengantar-category-note,
    .pengantar-date-note {
        margin-top: 13px;
        padding: 13px 15px;
        border: 1px solid #e7def7;
        border-radius: 11px;
        background: #faf8ff;
        color: #655876;
        font-size: 12px;
        line-height: 1.8;
    }

    .pengantar-category-note strong,
    .pengantar-date-note strong {
        color: #4b239c;
    }

    .periode-field[hidden],
    .mandiri-date-fields[hidden],
    .application-side-card[hidden] {
        display: none !important;
    }

    .mandiri-date-fields {
        grid-column: 1 / -1;
        box-sizing: border-box;
        min-width: 0;
        padding: 17px;
        border: 1px solid #eadffb;
        border-radius: 13px;
        background: #fcfaff;
    }

    .mandiri-date-fields h3 {
        margin: 0 0 6px;
        color: #302044;
        font-size: 14px;
    }

    .mandiri-date-fields > p {
        margin: 0 0 15px;
        color: #756b86;
        font-size: 12px;
        line-height: 1.7;
    }

    .mandiri-date-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px;
    }

    .mandiri-date-grid > .form-field {
        min-width: 0;
    }

    .mandiri-date-grid input {
        box-sizing: border-box;
        max-width: 100%;
    }

    .history-guide-link {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        margin-top: 10px;
        color: #4b239c;
        font-size: 12px;
        font-weight: 800;
        text-decoration: none;
    }

    .history-guide-link:hover {
        text-decoration: underline;
    }

    @media (max-width: 760px) {
        .form-field .pengantar-category-grid {
            grid-template-columns: minmax(0, 1fr) !important;
        }

        .mandiri-date-grid {
            grid-template-columns: minmax(0, 1fr);
        }

        .form-field .pengantar-category-option {
            padding: 15px !important;
        }
    }
</style>


<div class="application-layout">

    <form
        id="surat-pengantar-form"
        class="application-form"
        action="<?= site_url('pengajuan/surat-pengantar') ?>"
        method="post"
    >
        <?= csrf_field() ?>


        <!-- 01. DATA PENGAJUAN -->

        <section class="form-panel">

            <div class="form-panel-heading">
                <span class="form-step-number">01</span>

                <div>
                    <h2>Data Pengajuan</h2>
                    <p>
                        Tentukan kategori surat, jenis kegiatan,
                        periode atau rentang waktu pelaksanaan,
                        serta mitra tujuan.
                    </p>
                </div>
            </div>


            <div class="form-field-grid">

                <!-- KATEGORI SURAT -->

                <div class="form-field form-field-full">

                    <label>
                        Kategori Surat Pengantar
                        <span class="form-required">*</span>
                    </label>

                    <div class="pengantar-category-grid">

                        <label class="pengantar-category-option">
                            <input
                                type="radio"
                                name="kategori_pengantar"
                                value="MAGANG_FAKULTAS"
                                required
                                <?= $kategoriLama === 'MAGANG_FAKULTAS'
                                    ? 'checked'
                                    : '' ?>
                            >

                            <span class="pengantar-category-copy">
                                <strong>
                                    Surat Pengantar Magang Fakultas
                                </strong>

                                <small>
                                    Diperuntukkan bagi kegiatan magang
                                    melalui program fakultas dengan
                                    mengacu pada periode dan jadwal
                                    yang telah ditetapkan.
                                </small>

                                <span class="pengantar-category-badge">
                                    Program Fakultas
                                </span>
                            </span>
                        </label>


                        <label class="pengantar-category-option">
                            <input
                                type="radio"
                                name="kategori_pengantar"
                                value="MAGANG_MANDIRI"
                                required
                                <?= $kategoriLama === 'MAGANG_MANDIRI'
                                    ? 'checked'
                                    : '' ?>
                            >

                            <span class="pengantar-category-copy">
                                <strong>
                                    Surat Pengantar Magang Mandiri
                                </strong>

                                <small>
                                    Diperuntukkan bagi kegiatan magang
                                    yang diinisiasi secara mandiri oleh
                                    mahasiswa dengan rentang waktu
                                    pelaksanaan yang dicantumkan dalam
                                    pengajuan.
                                </small>

                                <span class="pengantar-category-badge mandiri">
                                    Inisiatif Mandiri
                                </span>
                            </span>
                        </label>

                    </div>

                    <div
                        id="kategori-pengantar-note"
                        class="pengantar-category-note"
                        aria-live="polite"
                    ></div>

                </div>


                <!-- JENIS KEGIATAN -->

                <div class="form-field form-field-full">
                    <label for="jenis_kegiatan">
                        Jenis Kegiatan
                        <span class="form-required">*</span>
                    </label>

                    <select
                        class="form-control"
                        id="jenis_kegiatan"
                        name="jenis_kegiatan"
                        required
                    >
                        <option
                            value="INDIVIDU"
                            <?= $jenisLama === 'INDIVIDU' ? 'selected' : '' ?>
                        >
                            Individu
                        </option>

                        <option
                            value="KELOMPOK"
                            <?= $jenisLama === 'KELOMPOK' ? 'selected' : '' ?>
                        >
                            Kelompok
                        </option>
                    </select>

                    <small class="form-help-text">
                        Pilih Individu apabila surat mencantumkan satu peserta.
                        Pilih Kelompok apabila surat mencantumkan lebih
                        dari satu peserta.
                    </small>
                </div>


                <!-- PERIODE, KHUSUS MAGANG FAKULTAS -->

                <div
                    id="periode-field"
                    class="form-field form-field-full periode-field"
                    <?= $isMagangFakultas ? '' : 'hidden' ?>
                >
                    <label for="periode_id">
                        Periode Magang
                        <span
                            id="periode-required-mark"
                            class="form-required"
                            <?= $isMagangFakultas ? '' : 'hidden' ?>
                        >*</span>
                    </label>

                    <select
                        class="form-control"
                        id="periode_id"
                        name="periode_id"
                        <?= $isMagangFakultas ? 'required' : '' ?>
                        <?= $isMagangFakultas ? '' : 'disabled' ?>
                    >
                        <option value="">-- Pilih Periode Magang --</option>

                        <?php foreach ($periodOptions as $item): ?>
                            <?php
                            if ((int) ($item['aktif'] ?? 1) !== 1) {
                                continue;
                            }

                            $periodeIdOption = (string) ($item['id'] ?? '');

                            $semester = ucfirst(strtolower(
                                (string) ($item['semester'] ?? '')
                            ));

                            $tahunMulai = (string) ($item['tahun_mulai'] ?? '');
                            $tahunSelesai = (string) ($item['tahun_selesai'] ?? '');

                            $labelPeriode = trim(
                                $semester . ' '
                                . $tahunMulai . '/'
                                . $tahunSelesai
                            );
                            ?>

                            <option
                                value="<?= esc($periodeIdOption) ?>"
                                <?= (string) old('periode_id', '') === $periodeIdOption
                                    ? 'selected'
                                    : '' ?>
                            >
                                <?= esc($labelPeriode) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <small class="form-help-text">
                        Periode magang wajib dipilih untuk kategori
                        Magang Fakultas. Bagian ini tidak berlaku
                        untuk kategori Magang Mandiri.
                    </small>
                </div>


                <!-- RENTANG WAKTU, KHUSUS MAGANG MANDIRI -->

                <div
                    id="mandiri-date-fields"
                    class="mandiri-date-fields"
                    <?= $isMagangFakultas ? 'hidden' : '' ?>
                >
                    <h3>Waktu Pelaksanaan Magang Mandiri</h3>

                    <p>
                        Cantumkan tanggal mulai dan tanggal selesai
                        kegiatan sesuai dengan rencana pelaksanaan
                        magang yang diajukan.
                    </p>

                    <div class="mandiri-date-grid">

                        <div class="form-field">
                            <label for="tanggal_mulai">
                                Tanggal Mulai
                                <span class="form-required">*</span>
                            </label>

                            <input
                                class="form-control"
                                type="date"
                                id="tanggal_mulai"
                                name="tanggal_mulai"
                                value="<?= esc(old('tanggal_mulai', '')) ?>"
                                <?= $isMagangFakultas ? 'disabled' : 'required' ?>
                            >
                        </div>

                        <div class="form-field">
                            <label for="tanggal_selesai">
                                Tanggal Selesai
                                <span class="form-required">*</span>
                            </label>

                            <input
                                class="form-control"
                                type="date"
                                id="tanggal_selesai"
                                name="tanggal_selesai"
                                value="<?= esc(old('tanggal_selesai', '')) ?>"
                                <?= $isMagangFakultas ? 'disabled' : 'required' ?>
                            >
                        </div>

                    </div>

                    <div class="pengantar-date-note">
                        <strong>Catatan:</strong>
                        rentang tanggal tersebut menunjukkan waktu
                        pelaksanaan kegiatan, bukan tanggal penerbitan surat.
                    </div>
                </div>


                <!-- MITRA UNTUK KEDUA KATEGORI -->

                <div class="form-field form-field-full">
                    <label for="mitra_id">
                        Mitra / Perusahaan Tujuan
                        <span class="form-required">*</span>
                    </label>

                    <select
                        class="form-control"
                        id="mitra_id"
                        name="mitra_id"
                        required
                    >
                        <option value="">-- Pilih Mitra --</option>

                        <?php foreach ($mitraOptions as $item): ?>
                            <?php
                            if ((int) ($item['aktif'] ?? 1) !== 1) {
                                continue;
                            }

                            $mitraIdOption = (string) ($item['id'] ?? '');
                            ?>

                            <option
                                value="<?= esc($mitraIdOption) ?>"
                                <?= (string) old('mitra_id', '') === $mitraIdOption
                                    ? 'selected'
                                    : '' ?>
                            >
                                <?= esc($item['nama_mitra'] ?? '') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <small class="form-help-text">
                        Kedua kategori menggunakan daftar mitra yang sama,
                        berdasarkan data mitra aktif yang tersedia pada sistem.
                    </small>
                </div>

            </div>

        </section>


        <!-- 02. DATA PESERTA -->

        <section class="form-panel">

            <div class="form-panel-heading">
                <span class="form-step-number">02</span>

                <div>
                    <h2>Data Peserta</h2>
                    <p>
                        Masukkan identitas peserta yang akan dicantumkan
                        dalam Surat Pengantar.
                    </p>
                </div>
            </div>


            <div id="anggota-container" class="member-list">

                <?php foreach (array_values($anggotaLama) as $index => $item): ?>
                    <div class="member-card">

                        <div class="member-card-heading">
                            <div class="member-card-title">
                                <span class="member-index">
                                    <?= $index + 1 ?>
                                </span>

                                <div>
                                    <strong>
                                        Peserta
                                        <span class="nomor-anggota">
                                            <?= $index + 1 ?>
                                        </span>
                                    </strong>

                                    <small>Identitas peserta magang</small>
                                </div>
                            </div>

                            <button
                                type="button"
                                class="member-remove-button hapus-anggota"
                                onclick="hapusAnggota(this)"
                                <?= $index === 0 ? 'hidden' : '' ?>
                            >
                                Hapus
                            </button>
                        </div>


                        <div class="form-field-grid">

                            <div class="form-field form-field-full">
                                <label for="anggota-<?= $index ?>-nama">
                                    Nama Lengkap Beserta Gelar
                                    <span class="form-required">*</span>
                                </label>

                                <input
                                    class="form-control"
                                    type="text"
                                    id="anggota-<?= $index ?>-nama"
                                    name="anggota[<?= $index ?>][nama]"
                                    data-member-field="nama"
                                    value="<?= esc($item['nama'] ?? '') ?>"
                                    maxlength="200"
                                    required
                                >
                            </div>


                            <div class="form-field">
                                <label for="anggota-<?= $index ?>-nidn_nim">
                                    NIDN/NIM
                                    <span class="form-required">*</span>
                                </label>

                                <input
                                    class="form-control"
                                    type="text"
                                    id="anggota-<?= $index ?>-nidn_nim"
                                    name="anggota[<?= $index ?>][nidn_nim]"
                                    data-member-field="nidn_nim"
                                    value="<?= esc($item['nidn_nim'] ?? '') ?>"
                                    maxlength="50"
                                    required
                                >
                            </div>


                            <div class="form-field">
                                <label for="anggota-<?= $index ?>-jabatan_id">
                                    Jabatan
                                    <span class="form-required">*</span>
                                </label>

                                <select
                                    class="form-control"
                                    id="anggota-<?= $index ?>-jabatan_id"
                                    name="anggota[<?= $index ?>][jabatan_id]"
                                    data-member-field="jabatan_id"
                                    required
                                >
                                    <option value="">-- Pilih Jabatan --</option>

                                    <?php foreach ($jabatanOptions as $opsi): ?>
                                        <option
                                            value="<?= esc($opsi['id']) ?>"
                                            <?= (string) ($item['jabatan_id'] ?? '')
                                                === (string) $opsi['id']
                                                ? 'selected'
                                                : '' ?>
                                        >
                                            <?= esc($opsi['nama']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>


                            <div class="form-field form-field-full">
                                <label for="anggota-<?= $index ?>-program_studi_id">
                                    Program Studi
                                    <span class="form-required">*</span>
                                </label>

                                <select
                                    class="form-control"
                                    id="anggota-<?= $index ?>-program_studi_id"
                                    name="anggota[<?= $index ?>][program_studi_id]"
                                    data-member-field="program_studi_id"
                                    required
                                >
                                    <option value="">
                                        -- Pilih Program Studi --
                                    </option>

                                    <?php foreach ($programStudiOptions as $opsi): ?>
                                        <option
                                            value="<?= esc($opsi['id']) ?>"
                                            <?= (string) ($item['program_studi_id'] ?? '')
                                                === (string) $opsi['id']
                                                ? 'selected'
                                                : '' ?>
                                        >
                                            <?= esc($opsi['nama']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                        </div>

                    </div>
                <?php endforeach; ?>

            </div>


            <div style="margin-top: 14px;">
                <button
                    type="button"
                    id="tambah-anggota"
                    class="member-add-button"
                    onclick="tambahAnggota()"
                    hidden
                >
                    <span>+</span>
                    Tambah Peserta
                </button>

                <p
                    id="pesan-anggota"
                    class="form-help-text"
                    aria-live="polite"
                ></p>
            </div>

        </section>


        <!-- 03. BUKTI KEGIATAN -->

        <section class="form-panel">

            <div class="form-panel-heading">
                <span class="form-step-number">03</span>

                <div>
                    <h2>Dokumen Pendukung</h2>
                    <p>
                        Cantumkan tautan bukti kegiatan untuk
                        keperluan verifikasi pengajuan.
                    </p>
                </div>
            </div>

            <div class="form-field">
                <label for="bukti_kegiatan_url">
                    Tautan Bukti Kegiatan
                    <span class="form-required">*</span>
                </label>

                <input
                    class="form-control"
                    type="url"
                    id="bukti_kegiatan_url"
                    name="bukti_kegiatan_url"
                    value="<?= esc(old('bukti_kegiatan_url', '')) ?>"
                    maxlength="2048"
                    placeholder="https://drive.google.com/..."
                    required
                >

                <small class="form-help-text">
                    Pastikan tautan dapat diakses oleh administrator
                    untuk keperluan verifikasi. Tautan ini digunakan
                    sebagai dokumen pendukung dan tidak dicetak
                    dalam surat.
                </small>
            </div>

        </section>


        <!-- AKSI FORM -->

        <div class="application-form-footer">
            <p class="form-footer-note">
                Pastikan seluruh informasi yang dimasukkan telah benar
                sebelum pengajuan dikirimkan.
            </p>

            <div class="form-footer-actions">
                <a href="<?= site_url('dashboard') ?>" class="btn btn-outline">
                    Batal
                </a>

                <button type="submit" class="btn btn-primary">
                    Kirim Pengajuan <span>→</span>
                </button>
            </div>
        </div>

    </form>


    <!-- PANEL INFORMASI -->

    <aside class="application-side">

        <section class="application-side-card application-info-highlight">
            <div class="info-marker">i</div>

            <h3>Ketentuan Pengajuan</h3>

            <p>
                Perhatikan ketentuan berikut sebelum mengajukan
                Surat Pengantar.
            </p>

            <ul>
                <li>Tentukan kategori surat sesuai dengan jenis kegiatan magang.</li>
                <li>Gunakan mitra yang tersedia pada daftar mitra aktif.</li>
                <li>Pengajuan kelompok harus mencantumkan minimal dua peserta.</li>
                <li>Pastikan tautan dokumen pendukung dapat diakses administrator.</li>
            </ul>

            <a
                href="<?= site_url('panduan-pengajuan') ?>"
                class="history-guide-link"
            >
                Baca Panduan Pengajuan →
            </a>
        </section>


        <section
            id="timeline-info-card"
            class="application-side-card"
            <?= $isMagangFakultas ? '' : 'hidden' ?>
        >
            <h3>Ketentuan Magang Fakultas</h3>

            <p>
                Periode dan jadwal pelaksanaan kegiatan mengacu pada
                ketentuan yang telah ditetapkan oleh fakultas.
                Tanggal penerbitan surat mengikuti mekanisme yang
                berlaku untuk Surat Pengantar Magang Fakultas.
            </p>
        </section>


        <section
            id="mandiri-info-card"
            class="application-side-card"
            <?= $isMagangFakultas ? 'hidden' : '' ?>
        >
            <h3>Ketentuan Magang Mandiri</h3>

            <p>
                Pemohon wajib mencantumkan rentang waktu pelaksanaan
                kegiatan secara lengkap. Pengajuan ini tidak menggunakan
                periode maupun jadwal pelaksanaan magang fakultas.
                Tanggal penerbitan surat ditetapkan berdasarkan tanggal
                persetujuan pengajuan oleh administrator.
            </p>
        </section>


        <section class="application-side-card">
            <h3>Proses Setelah Pengajuan</h3>

            <p>
                Administrator akan melakukan verifikasi terhadap
                data pengajuan dan dokumen pendukung. Status pengajuan,
                catatan keputusan, nomor surat, serta dokumen yang
                telah diterbitkan dapat dilihat melalui halaman
                detail pengajuan.
            </p>

            <a
                href="<?= site_url('riwayat-pengajuan') ?>"
                class="btn btn-outline"
                style="margin-top: 12px;"
            >
                Lihat Riwayat →
            </a>
        </section>

    </aside>

</div>


<script>
(function () {
    'use strict';

    const form = document.getElementById('surat-pengantar-form');
    const container = document.getElementById('anggota-container');
    const selectJenis = document.getElementById('jenis_kegiatan');
    const buttonAdd = document.getElementById('tambah-anggota');
    const message = document.getElementById('pesan-anggota');

    const periodeField = document.getElementById('periode-field');
    const periodeSelect = document.getElementById('periode_id');
    const periodeRequiredMark = document.getElementById(
        'periode-required-mark'
    );

    const mandiriDateFields = document.getElementById(
        'mandiri-date-fields'
    );

    const tanggalMulai = document.getElementById('tanggal_mulai');
    const tanggalSelesai = document.getElementById('tanggal_selesai');

    const categoryNote = document.getElementById(
        'kategori-pengantar-note'
    );

    const timelineInfoCard = document.getElementById('timeline-info-card');
    const mandiriInfoCard = document.getElementById('mandiri-info-card');

    const categoryInputs = document.querySelectorAll(
        'input[name="kategori_pengantar"]'
    );

    if (
        !form
        || !container
        || !selectJenis
        || !buttonAdd
        || !periodeField
        || !periodeSelect
        || !mandiriDateFields
        || !tanggalMulai
        || !tanggalSelesai
    ) {
        return;
    }

    function getJenisKegiatan() {
        return selectJenis.value || 'INDIVIDU';
    }

    function getKategoriPengantar() {
        const selected = document.querySelector(
            'input[name="kategori_pengantar"]:checked'
        );

        return selected ? selected.value : 'MAGANG_FAKULTAS';
    }

    function updateKategoriPengantar() {
        const isFakultas =
            getKategoriPengantar() === 'MAGANG_FAKULTAS';

        periodeField.hidden = !isFakultas;
        periodeSelect.required = isFakultas;
        periodeSelect.disabled = !isFakultas;

        if (periodeRequiredMark) {
            periodeRequiredMark.hidden = !isFakultas;
        }

        mandiriDateFields.hidden = isFakultas;

        tanggalMulai.required = !isFakultas;
        tanggalMulai.disabled = isFakultas;

        tanggalSelesai.required = !isFakultas;
        tanggalSelesai.disabled = isFakultas;

        if (timelineInfoCard) {
            timelineInfoCard.hidden = !isFakultas;
        }

        if (mandiriInfoCard) {
            mandiriInfoCard.hidden = isFakultas;
        }

        if (categoryNote) {
            categoryNote.textContent = isFakultas
                ? 'Magang Fakultas: periode magang wajib dipilih. Jadwal pelaksanaan kegiatan mengacu pada ketentuan yang telah ditetapkan oleh fakultas.'
                : 'Magang Mandiri: pemohon wajib mencantumkan tanggal mulai dan tanggal selesai kegiatan. Tanggal penerbitan surat ditetapkan berdasarkan tanggal persetujuan pengajuan oleh administrator.';
        }

        updateMemberNames();
    }

    function updateMemberNames() {
        const cards = container.querySelectorAll('.member-card');

        cards.forEach(function (card, index) {
            const badge = card.querySelector('.member-index');
            const titleNumber = card.querySelector('.nomor-anggota');
            const deleteButton = card.querySelector('.hapus-anggota');

            if (badge) {
                badge.textContent = String(index + 1);
            }

            if (titleNumber) {
                titleNumber.textContent = String(index + 1);
            }

            card.querySelectorAll('[data-member-field]').forEach(
                function (field) {
                    const fieldName = field.dataset.memberField;

                    field.name = `anggota[${index}][${fieldName}]`;
                    field.id = `anggota-${index}-${fieldName}`;
                }
            );

            card.querySelectorAll('label').forEach(function (label) {
                const field = label.parentElement
                    ? label.parentElement.querySelector('[data-member-field]')
                    : null;

                if (field) {
                    label.htmlFor = field.id;
                }
            });

            if (deleteButton) {
                deleteButton.hidden =
                    getJenisKegiatan() !== 'KELOMPOK';
            }
        });

        if (message) {
            message.textContent =
                getJenisKegiatan() === 'KELOMPOK'
                    ? 'Pengajuan kelompok harus mencantumkan minimal dua peserta.'
                    : 'Pengajuan individu mencantumkan satu peserta.';
        }
    }

    window.tambahAnggota = function () {
        if (getJenisKegiatan() !== 'KELOMPOK') {
            return;
        }

        const cards = container.querySelectorAll('.member-card');

        if (cards.length === 0) {
            return;
        }

        const newCard = cards[0].cloneNode(true);

        newCard.querySelectorAll('[data-member-field]').forEach(
            function (field) {
                if (field.tagName === 'SELECT') {
                    field.selectedIndex = 0;
                } else {
                    field.value = '';
                }
            }
        );

        container.appendChild(newCard);
        updateMemberNames();

        const firstInput = newCard.querySelector(
            '[data-member-field="nama"]'
        );

        if (firstInput) {
            firstInput.focus();
        }
    };

    window.hapusAnggota = function (button) {
        if (getJenisKegiatan() !== 'KELOMPOK') {
            return;
        }

        const cards = container.querySelectorAll('.member-card');

        if (cards.length <= 1) {
            return;
        }

        const card = button.closest('.member-card');

        if (card) {
            card.remove();
            updateMemberNames();
        }
    };

    window.ubahJenisKegiatan = function () {
        const jenis = getJenisKegiatan();
        const cards = container.querySelectorAll('.member-card');

        if (jenis === 'INDIVIDU') {
            for (let i = cards.length - 1; i >= 1; i--) {
                cards[i].remove();
            }

            buttonAdd.hidden = true;
        } else {
            buttonAdd.hidden = false;
        }

        updateMemberNames();
    };

    tanggalMulai.addEventListener('change', function () {
        tanggalSelesai.min = tanggalMulai.value || '';

        if (
            tanggalMulai.value
            && tanggalSelesai.value
            && tanggalSelesai.value < tanggalMulai.value
        ) {
            tanggalSelesai.value = '';
        }
    });

    tanggalSelesai.addEventListener('input', function () {
        tanggalSelesai.setCustomValidity('');
    });

    form.addEventListener('submit', function (event) {
        const kategori = getKategoriPengantar();
        const jenis = getJenisKegiatan();
        const cards = container.querySelectorAll('.member-card');

        if (
            kategori === 'MAGANG_FAKULTAS'
            && !periodeSelect.value
        ) {
            event.preventDefault();
            periodeSelect.reportValidity();
            return;
        }

        if (kategori === 'MAGANG_MANDIRI') {
            if (!tanggalMulai.value) {
                event.preventDefault();
                tanggalMulai.reportValidity();
                return;
            }

            if (!tanggalSelesai.value) {
                event.preventDefault();
                tanggalSelesai.reportValidity();
                return;
            }

            if (tanggalSelesai.value < tanggalMulai.value) {
                event.preventDefault();

                tanggalSelesai.setCustomValidity(
                    'Tanggal selesai tidak boleh sebelum tanggal mulai.'
                );

                tanggalSelesai.reportValidity();
                return;
            }
        }

        tanggalSelesai.setCustomValidity('');

        if (jenis === 'KELOMPOK' && cards.length < 2) {
            event.preventDefault();

            if (message) {
                message.textContent =
                    'Pengajuan kelompok harus mencantumkan minimal dua peserta.';
            }

            buttonAdd.focus();
        }
    });

    categoryInputs.forEach(function (input) {
        input.addEventListener('change', updateKategoriPengantar);
    });

    selectJenis.addEventListener(
        'change',
        window.ubahJenisKegiatan
    );

    updateKategoriPengantar();
    window.ubahJenisKegiatan();
})();
</script>

<?= $this->endSection() ?>
