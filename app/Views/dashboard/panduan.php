
<?= $this->extend('layouts/app') ?>

<?= $this->section('title') ?>Panduan Pengajuan<?= $this->endSection() ?>

<?= $this->section('page_header') ?>

<div class="page-heading">
    <div>
        <p class="eyebrow">PUSAT BANTUAN PENGGUNA</p>
        <h1>Panduan Pengajuan Surat</h1>
        <p>
            Pelajari langkah-langkah pengajuan dan cara memantau
            hasilnya melalui Sistem Persuratan.
        </p>
    </div>

    <div class="page-actions">
        <a
            href="<?= site_url('riwayat-pengajuan') ?>"
            class="btn btn-outline"
        >
            Lihat Riwayat →
        </a>
    </div>
</div>

<?= $this->endSection() ?>


<?= $this->section('content') ?>

<style>
    .guide-hero {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 22px;
        margin-bottom: 22px;
        padding: 25px;
        border: 1px solid #e6daf9;
        border-radius: 17px;
        background: linear-gradient(120deg, #f5efff 0%, #ffffff 80%);
    }

    .guide-hero-copy {
        max-width: 650px;
    }

    .guide-kicker {
        display: inline-flex;
        align-items: center;
        padding: 6px 10px;
        border-radius: 8px;
        background: #e9ddff;
        color: #4b239c;
        font-size: 10px;
        font-weight: 850;
        letter-spacing: .5px;
    }

    .guide-hero h2 {
        margin: 13px 0 9px;
        color: #2b1a48;
        font-size: 22px;
        line-height: 1.4;
    }

    .guide-hero p {
        margin: 0;
        color: #756b86;
        font-size: 13px;
        line-height: 1.8;
    }

    .guide-hero-icon {
        display: grid;
        place-items: center;
        flex: 0 0 auto;
        width: 75px;
        height: 75px;
        border-radius: 22px;
        background: #4b239c;
        color: #ffffff;
        font-size: 30px;
        font-weight: 850;
        box-shadow: 0 12px 25px rgba(75, 35, 156, .19);
    }

    .guide-section {
        margin-bottom: 20px;
        padding: 24px;
        border: 1px solid #eae3f4;
        border-radius: 16px;
        background: #ffffff;
    }

    .guide-section-header {
        display: flex;
        align-items: flex-start;
        gap: 13px;
        margin-bottom: 22px;
    }

    .guide-section-icon {
        display: grid;
        place-items: center;
        flex: 0 0 auto;
        width: 44px;
        height: 44px;
        border-radius: 13px;
        background: #f0e8ff;
        color: #4b239c;
        font-size: 18px;
        font-weight: 850;
    }

    .guide-section-icon.yellow {
        background: #fff4ca;
        color: #8c6200;
    }

    .guide-section-header h2 {
        margin: 0 0 6px;
        color: #302044;
        font-size: 17px;
        font-weight: 850;
    }

    .guide-section-header p {
        margin: 0;
        color: #827891;
        font-size: 12px;
        line-height: 1.7;
    }

    .guide-steps {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 13px;
    }

    .guide-step {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        min-width: 0;
        padding: 17px;
        border: 1px solid #eee8f6;
        border-radius: 13px;
        background: #fdfcff;
    }

    .guide-step-number {
        display: grid;
        place-items: center;
        flex: 0 0 auto;
        width: 31px;
        height: 31px;
        border-radius: 10px;
        background: #eee5ff;
        color: #4b239c;
        font-size: 12px;
        font-weight: 900;
    }

    .guide-step h3 {
        margin: 1px 0 6px;
        color: #302541;
        font-size: 13px;
        font-weight: 800;
    }

    .guide-step p {
        margin: 0;
        color: #756b86;
        font-size: 12px;
        line-height: 1.8;
    }

    .guide-note {
        margin-top: 17px;
        padding: 14px 16px;
        border: 1px solid #e9e0fa;
        border-radius: 12px;
        background: #faf7ff;
    }

    .guide-note strong {
        display: block;
        margin-bottom: 5px;
        color: #4b239c;
        font-size: 12px;
    }

    .guide-note p {
        margin: 0;
        color: #665b77;
        font-size: 12px;
        line-height: 1.8;
    }

    .guide-status-list {
        display: grid;
        gap: 12px;
    }

    .guide-status-row {
        display: grid;
        grid-template-columns: 130px minmax(0, 1fr);
        align-items: start;
        gap: 14px;
        padding: 15px;
        border: 1px solid #eee8f6;
        border-radius: 12px;
    }

    .guide-status-row p {
        margin: 1px 0 0;
        color: #756b86;
        font-size: 12px;
        line-height: 1.8;
    }

    .guide-final-actions {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 16px;
        padding: 23px;
        border: 1px solid #e6daf9;
        border-radius: 16px;
        background: #faf7ff;
    }

    .guide-final-actions h2 {
        margin: 0 0 7px;
        color: #302044;
        font-size: 16px;
    }

    .guide-final-actions p {
        margin: 0;
        color: #756b86;
        font-size: 12px;
        line-height: 1.7;
    }

    @media (max-width: 720px) {
        .guide-hero {
            align-items: flex-start;
            padding: 19px;
        }

        .guide-hero-icon {
            width: 54px;
            height: 54px;
            border-radius: 16px;
            font-size: 23px;
        }

        .guide-steps {
            grid-template-columns: minmax(0, 1fr);
        }

        .guide-section {
            padding: 18px;
        }

        .guide-status-row {
            grid-template-columns: minmax(0, 1fr);
            gap: 8px;
        }
    }

    @media (max-width: 460px) {
        .guide-hero-icon {
            display: none;
        }

        .guide-final-actions {
            align-items: stretch;
            flex-direction: column;
        }

        .guide-final-actions .btn {
            width: 100%;
            text-align: center;
        }
    }
</style>


<!-- PENGANTAR -->

<section class="guide-hero">
    <div class="guide-hero-copy">
        <span class="guide-kicker">PANDUAN PENGGUNA</span>

        <h2>Mulai dari memilih surat hingga memantau hasilnya.</h2>

        <p>
            Lengkapi data dengan teliti, kirim pengajuan, lalu pantau
            prosesnya lewat halaman Riwayat Pengajuan. Jika ada informasi
            yang perlu diperbaiki, baca catatan administrator pada detail.
        </p>
    </div>

    <div class="guide-hero-icon">?</div>
</section>


<!-- PANDUAN SURAT TUGAS -->

<section class="guide-section">

    <div class="guide-section-header">
        <div class="guide-section-icon">▧</div>

        <div>
            <h2>1. Cara Mengajukan Surat Tugas</h2>
            <p>
                Gunakan alur ini untuk kegiatan individu maupun kelompok.
            </p>
        </div>
    </div>

    <div class="guide-steps">

        <article class="guide-step">
            <div class="guide-step-number">01</div>
            <div>
                <h3>Buka layanan Surat Tugas</h3>
                <p>
                    Pilih menu Surat Tugas pada sidebar atau tekan tombol
                    Ajukan Surat Tugas di Dashboard.
                </p>
            </div>
        </article>

        <article class="guide-step">
            <div class="guide-step-number">02</div>
            <div>
                <h3>Tentukan jenis kegiatan</h3>
                <p>
                    Pilih individu atau kelompok sesuai dengan kegiatan
                    yang benar-benar akan dilaksanakan.
                </p>
            </div>
        </article>

        <article class="guide-step">
            <div class="guide-step-number">03</div>
            <div>
                <h3>Lengkapi informasi kegiatan</h3>
                <p>
                    Isi seluruh kolom yang tersedia, termasuk tujuan,
                    lokasi, tanggal, dan informasi anggota jika pengajuan
                    dilakukan secara berkelompok.
                </p>
            </div>
        </article>

        <article class="guide-step">
            <div class="guide-step-number">04</div>
            <div>
                <h3>Periksa kembali dan kirim</h3>
                <p>
                    Pastikan data tidak salah dan seluruh informasi
                    wajib sudah diisi sebelum mengirim pengajuan.
                </p>
            </div>
        </article>

    </div>

    <div class="guide-note">
        <strong>Periksa tanggal kegiatan</strong>
        <p>
            Pastikan tanggal mulai dan selesai sesuai rencana kegiatan.
            Tanggal surat tugas mengikuti aturan sistem yang berlaku,
            sehingga tidak selalu sama dengan tanggal pengajuan.
        </p>
    </div>

    <div class="page-actions" style="margin-top: 18px;">
        <a
            href="<?= site_url('pengajuan/surat-tugas') ?>"
            class="btn btn-primary"
        >
            Mulai Pengajuan Surat Tugas →
        </a>
    </div>

</section>


<!-- PANDUAN SURAT PENGANTAR -->

<section class="guide-section">

    <div class="guide-section-header">
        <div class="guide-section-icon yellow">▤</div>

        <div>
            <h2>2. Cara Mengajukan Surat Pengantar</h2>
            <p>
                Ikuti langkah ini untuk mengajukan surat pengantar.
            </p>
        </div>
    </div>

    <div class="guide-steps">

        <article class="guide-step">
            <div class="guide-step-number">01</div>
            <div>
                <h3>Buka layanan Surat Pengantar</h3>
                <p>
                    Pilih menu Surat Pengantar dari sidebar atau Dashboard.
                </p>
            </div>
        </article>

        <article class="guide-step">
            <div class="guide-step-number">02</div>
            <div>
                <h3>Pilih jenis kegiatan</h3>
                <p>
                    Tentukan individu atau kelompok sesuai kebutuhan
                    pengajuan.
                </p>
            </div>
        </article>

        <article class="guide-step">
            <div class="guide-step-number">03</div>
            <div>
                <h3>Pilih data periode dan mitra</h3>
                <p>
                    Gunakan periode dan mitra yang tersedia pada sistem.
                    Periksa kembali pilihan sebelum melanjutkan.
                </p>
            </div>
        </article>

        <article class="guide-step">
            <div class="guide-step-number">04</div>
            <div>
                <h3>Lengkapi dan kirim pengajuan</h3>
                <p>
                    Periksa seluruh informasi serta data anggota jika
                    diperlukan, lalu kirim pengajuan untuk diperiksa admin.
                </p>
            </div>
        </article>

    </div>

    <div class="guide-note">
        <strong>Data harus sesuai</strong>
        <p>
            Periksa penulisan nama, informasi mitra, periode, dan
            data anggota. Gunakan pilihan master data yang tersedia
            pada formulir.
        </p>
    </div>

    <div class="page-actions" style="margin-top: 18px;">
        <a
            href="<?= site_url('pengajuan/surat-pengantar') ?>"
            class="btn btn-primary"
        >
            Mulai Pengajuan Surat Pengantar →
        </a>
    </div>

</section>


<!-- PANTAU STATUS -->

<section class="guide-section">

    <div class="guide-section-header">
        <div class="guide-section-icon">◷</div>

        <div>
            <h2>3. Cara Memantau Status Pengajuan</h2>
            <p>
                Status dan informasi keputusan dapat dilihat setelah
                pengajuan dikirim.
            </p>
        </div>
    </div>

    <div class="guide-status-list">

        <div class="guide-status-row">
            <div>
                <span class="badge badge-warning">Menunggu</span>
            </div>
            <p>
                Pengajuan sedang menunggu pemeriksaan administrator.
                Buka detail jika ingin memeriksa kembali informasi
                yang sudah dikirim.
            </p>
        </div>

        <div class="guide-status-row">
            <div>
                <span class="badge badge-success">Disetujui</span>
            </div>
            <p>
                Pengajuan telah disetujui. Buka detail untuk memeriksa
                nomor surat dan ketersediaan file DOCX atau PDF.
            </p>
        </div>

        <div class="guide-status-row">
            <div>
                <span class="badge badge-danger">Ditolak</span>
            </div>
            <p>
                Buka detail pengajuan untuk membaca alasan penolakan
                yang dicatat administrator. Gunakan catatan tersebut
                sebagai acuan sebelum mengajukan kembali sesuai prosedur
                yang berlaku.
            </p>
        </div>

    </div>

</section>


<!-- DOKUMEN DAN RIWAYAT -->

<section class="guide-section">

    <div class="guide-section-header">
        <div class="guide-section-icon">▣</div>

        <div>
            <h2>4. Melihat Detail dan Mengunduh Dokumen</h2>
            <p>
                Riwayat Pengajuan menjadi tempat utama untuk memantau
                semua pengajuan milikmu.
            </p>
        </div>
    </div>

    <div class="guide-steps">

        <article class="guide-step">
            <div class="guide-step-number">01</div>
            <div>
                <h3>Buka Riwayat Pengajuan</h3>
                <p>
                    Pilih menu Riwayat Pengajuan pada sidebar untuk
                    melihat seluruh pengajuan yang pernah dikirim.
                </p>
            </div>
        </article>

        <article class="guide-step">
            <div class="guide-step-number">02</div>
            <div>
                <h3>Gunakan pencarian dan filter</h3>
                <p>
                    Cari berdasarkan ID, jenis surat, atau kegiatan,
                    lalu saring berdasarkan status jika diperlukan.
                </p>
            </div>
        </article>

        <article class="guide-step">
            <div class="guide-step-number">03</div>
            <div>
                <h3>Tekan Lihat Detail</h3>
                <p>
                    Periksa informasi pengajuan, status, catatan
                    keputusan, dan riwayat proses yang tersedia.
                </p>
            </div>
        </article>

        <article class="guide-step">
            <div class="guide-step-number">04</div>
            <div>
                <h3>Unduh dokumen yang tersedia</h3>
                <p>
                    Jika surat sudah disetujui dan file telah tersedia,
                    pilih tombol DOCX atau PDF pada kolom Dokumen.
                </p>
            </div>
        </article>

    </div>

</section>


<!-- AKSI PENUTUP -->

<section class="guide-final-actions">
    <div>
        <h2>Siap mengajukan surat?</h2>
        <p>
            Pilih jenis surat atau buka riwayat jika ingin memeriksa
            perkembangan pengajuan sebelumnya.
        </p>
    </div>

    <div class="page-actions">
        <a href="<?= site_url('riwayat-pengajuan') ?>"
           class="btn btn-outline">
            Buka Riwayat
        </a>

        <a href="<?= site_url('dashboard') ?>"
           class="btn btn-primary">
            Kembali ke Dashboard
        </a>
    </div>
</section>

<?= $this->endSection() ?>
