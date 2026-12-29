
<?= $this->extend('layouts/app') ?>

<?= $this->section('title') ?>Ajukan Surat Tugas<?= $this->endSection() ?>

<?= $this->section('page_header') ?>

<div class="page-heading">
    <div>
        <p class="eyebrow">LAYANAN PERSURATAN</p>
        <h1>Pengajuan Surat Tugas</h1>
        <p>
            Lengkapi data anggota dan kegiatan untuk mengajukan
            Surat Tugas individu maupun kelompok.
        </p>
    </div>

    <div class="page-actions">
        <a
            href="<?= site_url('dashboard') ?>"
            class="btn btn-outline"
        >
            ← Kembali ke Dashboard
        </a>
    </div>
</div>

<?= $this->endSection() ?>


<?= $this->section('content') ?>

<?php
$jenisLama = strtoupper(
    (string) old('jenis_kegiatan', 'INDIVIDU')
);

if (!in_array($jenisLama, ['INDIVIDU', 'KELOMPOK'], true)) {
    $jenisLama = 'INDIVIDU';
}

$anggotaLama = old('anggota');

if (!is_array($anggotaLama) || empty($anggotaLama)) {
    $anggotaLama = [
        [
            'nama' => '',
            'nidn_nim' => '',
            'jabatan_id' => '',
            'program_studi_id' => '',
        ],
    ];
}

if ($jenisLama === 'INDIVIDU') {
    $anggotaLama = [reset($anggotaLama)];
}

if (!is_array($anggotaLama[0] ?? null)) {
    $anggotaLama = [
        [
            'nama' => '',
            'nidn_nim' => '',
            'jabatan_id' => '',
            'program_studi_id' => '',
        ],
    ];
}
?>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success" role="status">
        <strong>
            <?= esc(session()->getFlashdata('success')) ?>
        </strong>
    </div>
<?php endif; ?>

<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-error" role="alert">
        <strong>
            <?= esc(session()->getFlashdata('error')) ?>
        </strong>
    </div>
<?php endif; ?>


<div class="application-layout">

    <form
        id="surat-tugas-form"
        class="application-form"
        action="<?= site_url('pengajuan/surat-tugas') ?>"
        method="post"
    >

        <?= csrf_field() ?>


        <!-- JENIS KEGIATAN -->

        <section class="form-panel">

            <div class="form-panel-heading">
                <span class="form-step-number">01</span>

                <div>
                    <h2>Jenis Kegiatan</h2>
                    <p>
                        Pilih apakah surat diajukan untuk satu orang
                        atau untuk kelompok.
                    </p>
                </div>
            </div>

            <div class="form-field">

                <span class="form-label">
                    Jenis pengajuan
                    <span class="form-required">*</span>
                </span>

                <div class="form-type-choice">

                    <label class="form-choice-card" for="jenis-individu">
                        <input
                            type="radio"
                            id="jenis-individu"
                            name="jenis_kegiatan"
                            value="INDIVIDU"
                            <?= $jenisLama === 'INDIVIDU' ? 'checked' : '' ?>
                            onchange="ubahJenisKegiatan()"
                        >

                        <span class="form-choice-copy">
                            <strong>Individu</strong>
                            <small>
                                Surat untuk satu orang.
                            </small>
                        </span>
                    </label>

                    <label class="form-choice-card" for="jenis-kelompok">
                        <input
                            type="radio"
                            id="jenis-kelompok"
                            name="jenis_kegiatan"
                            value="KELOMPOK"
                            <?= $jenisLama === 'KELOMPOK' ? 'checked' : '' ?>
                            onchange="ubahJenisKegiatan()"
                        >

                        <span class="form-choice-copy">
                            <strong>Kelompok</strong>
                            <small>
                                Surat untuk beberapa anggota.
                            </small>
                        </span>
                    </label>

                </div>

            </div>

        </section>


        <!-- DATA ANGGOTA -->

        <section class="form-panel">

            <div class="form-panel-heading">
                <span class="form-step-number">02</span>

                <div>
                    <h2>Data Anggota</h2>
                    <p>
                        Pastikan nama, NIDN/NIM, jabatan, dan program
                        studi setiap anggota sudah benar.
                    </p>
                </div>
            </div>


            <div
                id="anggota-container"
                class="member-list"
            >

                <?php foreach (array_values($anggotaLama) as $index => $item): ?>

                    <?php
                    if (!is_array($item)) {
                        $item = [];
                    }
                    ?>

                    <div class="member-card">

                        <div class="member-card-heading">

                            <div class="member-card-title">
                                <span class="member-index">
                                    <?= $index + 1 ?>
                                </span>

                                <div>
                                    <strong>
                                        Anggota
                                        <span class="nomor-anggota">
                                            <?= $index + 1 ?>
                                        </span>
                                    </strong>

                                    <small>
                                        Data personal anggota
                                    </small>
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

                                <label
                                    for="anggota-<?= $index ?>-nama"
                                >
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
                                    placeholder="Masukkan nama lengkap"
                                    autocomplete="name"
                                    required
                                >

                            </div>


                            <div class="form-field">

                                <label
                                    for="anggota-<?= $index ?>-nidn"
                                >
                                    NIDN/NIM
                                    <span class="form-required">*</span>
                                </label>

                                <input
                                    class="form-control"
                                    type="text"
                                    id="anggota-<?= $index ?>-nidn"
                                    name="anggota[<?= $index ?>][nidn_nim]"
                                    data-member-field="nidn_nim"
                                    value="<?= esc($item['nidn_nim'] ?? '') ?>"
                                    maxlength="50"
                                    placeholder="Masukkan NIDN/NIM"
                                    required
                                >

                            </div>


                            <div class="form-field">

                                <label
                                    for="anggota-<?= $index ?>-jabatan"
                                >
                                    Jabatan
                                    <span class="form-required">*</span>
                                </label>

                                <select
                                    class="form-control"
                                    id="anggota-<?= $index ?>-jabatan"
                                    name="anggota[<?= $index ?>][jabatan_id]"
                                    data-member-field="jabatan_id"
                                    required
                                >

                                    <option value="">
                                        -- Pilih Jabatan --
                                    </option>

                                    <?php foreach ($jabatan as $opsi): ?>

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

                                <label
                                    for="anggota-<?= $index ?>-prodi"
                                >
                                    Program Studi
                                    <span class="form-required">*</span>
                                </label>

                                <select
                                    class="form-control"
                                    id="anggota-<?= $index ?>-prodi"
                                    name="anggota[<?= $index ?>][program_studi_id]"
                                    data-member-field="program_studi_id"
                                    required
                                >

                                    <option value="">
                                        -- Pilih Program Studi --
                                    </option>

                                    <?php foreach ($programStudi as $opsi): ?>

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
                    Tambah Anggota
                </button>

                <p
                    id="pesan-anggota"
                    class="form-help-text"
                    aria-live="polite"
                ></p>

            </div>

        </section>


        <!-- DETAIL KEGIATAN -->

        <section class="form-panel">

            <div class="form-panel-heading">
                <span class="form-step-number">03</span>

                <div>
                    <h2>Detail Kegiatan</h2>
                    <p>
                        Informasi kegiatan yang akan tercantum pada
                        Surat Tugas.
                    </p>
                </div>
            </div>


            <div class="form-field-grid">

                <div class="form-field form-field-full">

                    <label for="tujuan_kegiatan">
                        Tujuan Kegiatan
                        <span class="form-required">*</span>
                    </label>

                    <textarea
                        class="form-control"
                        id="tujuan_kegiatan"
                        name="tujuan_kegiatan"
                        rows="4"
                        maxlength="5000"
                        placeholder="Tuliskan jenis kegiatan, tema atau judul, nama penyelenggara, serta tujuan keikutsertaan."
                        required
                    ><?= esc(old('tujuan_kegiatan', '')) ?></textarea>

                    <div
                        class="form-help-text"
                        style="
                            margin-top: 10px;
                            padding: 13px 15px;
                            border: 1px solid #E8E2F5;
                            border-radius: 10px;
                            background: #F8F6FC;
                            color: #716B82;
                            line-height: 1.65;
                        "
                    >
                        <strong style="
                            display: block;
                            color: #49328B;
                            margin-bottom: 5px;
                        ">
                            Panduan Pengisian Tujuan Kegiatan
                        </strong>

                        <span>
                            Tuliskan informasi berikut dalam bentuk kalimat:
                        </span>

                        <ul style="
                            margin: 6px 0 10px;
                            padding-left: 20px;
                        ">
                            <li>
                                Jenis kegiatan, misalnya seminar,
                                konferensi, workshop, atau pelatihan.
                            </li>
                            <li>
                                Tema atau judul kegiatan, termasuk
                                judul paper jika berkaitan.
                            </li>
                            <li>
                                Nama penyelenggara atau institusi
                                yang mengadakan kegiatan.
                            </li>
                            <li>
                                Tujuan atau keperluan mengikuti kegiatan,
                                misalnya sebagai peserta, presenter,
                                pemakalah, atau narasumber.
                            </li>
                        </ul>

                        <strong style="color: #49328B;">
                            Contoh pengisian:
                        </strong>

                        <p style="margin: 4px 0 0;">
                            Mengikuti kegiatan Seminar dengan tema
                            "Advancing The Frontiers of Artificial
                            Intelligence and Data Science" yang
                            diselenggarakan oleh International Conference
                            on Current Research in Artificial Intelligence
                            and Data Science (ICCRAIDS) 2026.
                        </p>

                        <p style="margin: 8px 0 0;">
                            Tempat pelaksanaan dan tanggal kegiatan
                            diisi pada kolom masing-masing di bawah ini,
                            sehingga tidak perlu ditulis ulang pada
                            bagian ini.
                        </p>
                    </div>

                </div>


                <div class="form-field form-field-full">

                    <label for="tempat_pelaksanaan">
                        Tempat Pelaksanaan
                    </label>

                    <input
                        class="form-control"
                        type="text"
                        id="tempat_pelaksanaan"
                        name="tempat_pelaksanaan"
                        value="<?= esc(old('tempat_pelaksanaan', '')) ?>"
                        maxlength="255"
                        placeholder="Masukkan tempat pelaksanaan"
                    >

                    <small class="form-help-text">
                        Kosongkan jika belum ada tempat pelaksanaan.
                    </small>

                </div>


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
                        required
                    >

                </div>


                <div class="form-field">

                    <label for="tanggal_selesai">
                        Tanggal Selesai
                    </label>

                    <input
                        class="form-control"
                        type="date"
                        id="tanggal_selesai"
                        name="tanggal_selesai"
                        value="<?= esc(old('tanggal_selesai', '')) ?>"
                    >

                    <small class="form-help-text">
                        Kosongkan jika kegiatan hanya berlangsung satu hari.
                    </small>

                </div>

            </div>

        </section>


        <!-- BUKTI KEGIATAN -->

        <section class="form-panel">

            <div class="form-panel-heading">
                <span class="form-step-number">04</span>

                <div>
                    <h2>Bukti Kegiatan</h2>
                    <p>
                        Masukkan satu tautan bukti yang dapat diperiksa
                        oleh admin fakultas.
                    </p>
                </div>
            </div>


            <div class="form-field">

                <label for="bukti_kegiatan_url">
                    Link Bukti Kegiatan
                    <span class="form-required">*</span>
                </label>

                <input
                    class="form-control"
                    type="url"
                    id="bukti_kegiatan_url"
                    name="bukti_kegiatan_url"
                    value="<?= esc(old('bukti_kegiatan_url', '')) ?>"
                    placeholder="https://drive.google.com/..."
                    maxlength="2048"
                    autocomplete="url"
                    required
                >

                <small class="form-help-text">
                    Pastikan tautan dapat dibuka oleh admin.
                    Link ini hanya dipakai untuk verifikasi dan tidak
                    dicetak pada dokumen surat.
                </small>

            </div>

        </section>


        <!-- AKSI FORM -->

        <div class="application-form-footer">

            <p class="form-footer-note">
                Periksa kembali informasi sebelum mengirim.
                Pengajuan akan diteruskan kepada admin untuk diperiksa.
            </p>

            <div class="form-footer-actions">

                <a
                    href="<?= site_url('dashboard') ?>"
                    class="btn btn-outline"
                >
                    Batal
                </a>

                <button
                    type="submit"
                    class="btn btn-primary"
                >
                    Ajukan Surat Tugas
                    <span>→</span>
                </button>

            </div>

        </div>

    </form>


    <!-- INFORMASI SAMPING -->

    <aside class="application-side">

        <section class="application-side-card application-info-highlight">

            <div class="info-marker">i</div>

            <h3>Sebelum Mengirim</h3>

            <p>
                Pastikan semua informasi sesuai dengan kegiatan
                yang benar-benar dilaksanakan.
            </p>

            <ul>
                <li>Nama dan NIDN/NIM harus benar.</li>
                <li>Jabatan dan program studi wajib dipilih.</li>
                <li>Kegiatan kelompok memerlukan minimal dua anggota.</li>
                <li>Link bukti harus bisa diakses admin.</li>
            </ul>

        </section>


        <section class="application-side-card">

            <h3>Proses Pengajuan</h3>

            <p>
                Setelah diajukan, status akan tampil di dashboard.
                Admin akan memeriksa bukti dan data sebelum memutuskan
                persetujuan atau penolakan.
            </p>

        </section>



    </aside>

</div>


<script>
(function () {
    'use strict';

    const form = document.getElementById('surat-tugas-form');
    const container = document.getElementById('anggota-container');
    const buttonAdd = document.getElementById('tambah-anggota');
    const message = document.getElementById('pesan-anggota');

    if (!form || !container || !buttonAdd) {
        return;
    }

    function getJenisKegiatan() {
        const selected = document.querySelector(
            'input[name="jenis_kegiatan"]:checked'
        );

        return selected ? selected.value : 'INDIVIDU';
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
                const associatedField = label.parentElement
                    ? label.parentElement.querySelector(
                        '[data-member-field]'
                    )
                    : null;

                if (associatedField) {
                    label.htmlFor = associatedField.id;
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
                    ? 'Minimal dua anggota harus terdaftar untuk kegiatan kelompok.'
                    : 'Pengajuan individu hanya memiliki satu anggota.';
        }
    }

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

    form.addEventListener('submit', function (event) {
        const jenis = getJenisKegiatan();
        const cards = container.querySelectorAll('.member-card');

        if (jenis === 'KELOMPOK' && cards.length < 2) {
            event.preventDefault();

            if (message) {
                message.textContent =
                    'Tambahkan minimal satu anggota lagi untuk mengajukan kegiatan kelompok.';
            }

            buttonAdd.focus();
        }
    });

    const tanggalMulai = document.getElementById('tanggal_mulai');
    const tanggalSelesai = document.getElementById('tanggal_selesai');

    function updateTanggalSelesaiMin() {
        if (tanggalMulai && tanggalSelesai && tanggalMulai.value) {
            tanggalSelesai.min = tanggalMulai.value;
        }
    }

    if (tanggalMulai) {
        tanggalMulai.addEventListener('change', updateTanggalSelesaiMin);
    }

    if (tanggalSelesai) {
        tanggalSelesai.addEventListener('change', function () {
            if (
                tanggalMulai.value &&
                tanggalSelesai.value &&
                tanggalSelesai.value < tanggalMulai.value
            ) {
                tanggalSelesai.setCustomValidity(
                    'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.'
                );
            } else {
                tanggalSelesai.setCustomValidity('');
            }
        });
    }

    updateTanggalSelesaiMin();
    updateMemberNames();
})();
</script>

<?= $this->endSection() ?>
