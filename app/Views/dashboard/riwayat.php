
<?= $this->extend('layouts/app') ?>

<?= $this->section('title') ?>Riwayat Pengajuan<?= $this->endSection() ?>

<?= $this->section('page_header') ?>

<div class="page-heading history-page-heading">
    <div>
        <p class="eyebrow">PENGELOLAAN PENGAJUAN</p>
        <h1>Riwayat Pengajuan</h1>
        <p>
            Pantau status pengajuan, periksa alasan penolakan,
            dan unduh dokumen surat yang tersedia.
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
$daftarPengajuan = is_array($pengajuan ?? null)
    ? $pengajuan
    : [];

$totalPengajuan = count($daftarPengajuan);
$totalMenunggu = 0;
$totalDisetujui = 0;
$totalDitolak = 0;

foreach ($daftarPengajuan as $row) {
    $rowStatus = strtoupper((string) ($row['status'] ?? ''));

    if ($rowStatus === 'MENUNGGU') {
        $totalMenunggu++;
    } elseif ($rowStatus === 'DISETUJUI') {
        $totalDisetujui++;
    } elseif ($rowStatus === 'DITOLAK') {
        $totalDitolak++;
    }
}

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
    return match (strtoupper((string) $status)) {
        'DISETUJUI' => 'Disetujui',
        'DITOLAK' => 'Ditolak',
        'MENUNGGU' => 'Menunggu',
        default => 'Belum diketahui',
    };
};
?>

<style>
    .history-page-heading {
        align-items: center;
    }

    .history-summary-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 20px;
    }

    .history-summary-card {
        min-width: 0;
        padding: 18px 20px;
        border: 1px solid #eae3f4;
        border-radius: 15px;
        background: #ffffff;
    }

    .history-summary-card span {
        display: block;
        margin-bottom: 10px;
        color: #827891;
        font-size: 12px;
    }

    .history-summary-card strong {
        display: block;
        color: #302044;
        font-size: 27px;
        font-weight: 850;
    }

    .history-summary-card.total {
        border-color: #e4d9f8;
        background: #faf7ff;
    }

    .history-summary-card.waiting strong {
        color: #a36500;
    }

    .history-summary-card.approved strong {
        color: #08784e;
    }

    .history-summary-card.rejected strong {
        color: #bf2945;
    }

    .history-intro {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 18px;
    }

    .history-intro h2 {
        margin: 0 0 6px;
        color: #302044;
        font-size: 17px;
        font-weight: 800;
    }

    .history-intro p {
        margin: 0;
        color: #827891;
        font-size: 12px;
        line-height: 1.7;
    }

    .history-count {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 7px 11px;
        border-radius: 9px;
        background: #f0edf5;
        color: #514665;
        white-space: nowrap;
        font-size: 11px;
        font-weight: 800;
    }

    .history-toolbar {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(360px, 500px);
        align-items: center;
        gap: 20px;
        margin-bottom: 17px;
        padding: 15px 16px;
        border: 1px solid #eee8f6;
        border-radius: 13px;
        background: #fcfbfe;
    }

    .history-toolbar-copy strong {
        display: block;
        margin-bottom: 5px;
        color: #3a2c4f;
        font-size: 12px;
    }

    .history-toolbar-copy p {
        margin: 0;
        color: #827891;
        font-size: 11px;
        line-height: 1.7;
    }

    .history-filters {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 165px;
        gap: 9px;
        width: 100%;
        min-width: 0;
    }

    .history-search,
    .history-status-filter {
        display: block;
        width: 100%;
        min-width: 0;
        min-height: 42px;
        padding: 10px 12px;
        border: 1px solid #e3dced;
        border-radius: 10px;
        outline: none;
        background: #ffffff;
        color: #302541;
        font: inherit;
        font-size: 12px;
    }

    .history-search:focus,
    .history-status-filter:focus {
        border-color: #9a7bd6;
        box-shadow: 0 0 0 3px rgba(103, 67, 178, 0.10);
    }

    .history-table-wrap {
        width: 100%;
        overflow-x: auto;
        border: 1px solid #e8e1f1;
        border-radius: 13px;
        background: #ffffff;
        scrollbar-width: thin;
    }

    .history-table {
        width: 100%;
        min-width: 1080px;
        border-collapse: separate;
        border-spacing: 0;
    }

    .history-table th {
        padding: 14px 13px;
        border-bottom: 1px solid #e8e1f1;
        background: #faf8fd;
        color: #827891;
        text-align: left;
        white-space: nowrap;
        font-size: 10px;
        font-weight: 850;
        letter-spacing: .35px;
        text-transform: uppercase;
    }

    .history-table td {
        padding: 14px 13px;
        border-bottom: 1px solid #eee8f6;
        color: #594d6c;
        vertical-align: middle;
        font-size: 12px;
        line-height: 1.65;
    }

    .history-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .history-table tbody tr:hover {
        background: #fcfaff;
    }

    .history-table .col-id {
        width: 65px;
    }

    .history-table .col-date {
        width: 125px;
    }

    .history-table .col-status {
        width: 125px;
    }

    .history-table .col-detail {
        width: 145px;
    }

    .history-table .col-docs {
        width: 155px;
    }

    .history-title {
        display: block;
        color: #302541;
        font-weight: 800;
        line-height: 1.6;
    }

    .history-id-link {
        color: #5127a5;
        text-decoration: none;
        font-weight: 850;
    }

    .history-id-link:hover {
        text-decoration: underline;
    }

    .history-muted {
        display: block;
        margin-top: 4px;
        color: #867b98;
        font-size: 11px;
    }

    .history-action-buttons,
    .history-docs {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 7px;
    }

    .history-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 34px;
        padding: 8px 11px;
        border: 1px solid #ded0fa;
        border-radius: 9px;
        background: #f8f4ff;
        color: #4b239c;
        text-decoration: none;
        white-space: nowrap;
        font-size: 11px;
        font-weight: 800;
        transition: background .15s ease, border-color .15s ease;
    }

    .history-button:hover {
        border-color: #c7b3f1;
        background: #eee6ff;
    }

    .history-button.docx {
        border-color: #cddffb;
        background: #f2f7ff;
        color: #2455a4;
    }

    .history-button.docx:hover {
        background: #e4efff;
    }

    .history-button.pdf {
        border-color: #f3cfd4;
        background: #fff4f5;
        color: #b52c43;
    }

    .history-button.pdf:hover {
        background: #ffe7ea;
    }

    .history-doc-empty {
        max-width: 130px;
        color: #867b98;
        font-size: 11px;
        line-height: 1.6;
    }

    .history-empty {
        padding: 40px 20px;
        text-align: center;
    }

    .history-empty-icon {
        display: grid;
        place-items: center;
        width: 52px;
        height: 52px;
        margin: 0 auto 15px;
        border-radius: 16px;
        background: #f0e8ff;
        color: #4b239c;
        font-size: 23px;
        font-weight: 800;
    }

    .history-empty h3 {
        margin: 0 0 8px;
        color: #302541;
        font-size: 16px;
    }

    .history-empty p {
        max-width: 460px;
        margin: 0 auto 18px;
        color: #756b86;
        font-size: 13px;
        line-height: 1.8;
    }

    .history-no-results td {
        padding: 27px;
        color: #827891;
        text-align: center;
    }

    .history-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        margin-top: 16px;
        color: #827891;
        font-size: 11px;
    }

    .history-footer a {
        color: #5127a5;
        font-weight: 800;
        text-decoration: none;
    }

    .history-footer a:hover {
        text-decoration: underline;
    }

    @media (max-width: 1050px) {
        .history-toolbar {
            grid-template-columns: minmax(0, 1fr);
            gap: 13px;
        }

        .history-filters {
            grid-template-columns: minmax(0, 1fr) 190px;
            max-width: 650px;
        }
    }

    @media (max-width: 750px) {
        .history-summary-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .history-page-heading {
            align-items: flex-start;
        }
    }

    @media (max-width: 520px) {
        .history-summary-card {
            padding: 14px;
        }

        .history-summary-card strong {
            font-size: 23px;
        }

        .history-toolbar {
            padding: 13px;
        }

        .history-filters {
            grid-template-columns: minmax(0, 1fr);
            max-width: none;
        }

        .history-search,
        .history-status-filter {
            min-height: 43px;
        }
    }
</style>


<!-- RINGKASAN STATUS -->

<div class="history-summary-grid">

    <div class="history-summary-card total">
        <span>Total Pengajuan</span>
        <strong><?= esc($totalPengajuan) ?></strong>
    </div>

    <div class="history-summary-card waiting">
        <span>Menunggu</span>
        <strong><?= esc($totalMenunggu) ?></strong>
    </div>

    <div class="history-summary-card approved">
        <span>Disetujui</span>
        <strong><?= esc($totalDisetujui) ?></strong>
    </div>

    <div class="history-summary-card rejected">
        <span>Ditolak</span>
        <strong><?= esc($totalDitolak) ?></strong>
    </div>

</div>


<!-- DAFTAR RIWAYAT -->

<section class="card">

    <div class="history-intro">
        <div>
            <h2>Semua Pengajuan</h2>
            <p>
                Detail dan dokumen menggunakan kolom terpisah.
                Gunakan pencarian untuk menemukan pengajuan lebih cepat.
            </p>
        </div>

        <span class="history-count">
            <span id="historyVisibleCount"><?= esc($totalPengajuan) ?></span>
            Pengajuan
        </span>
    </div>


    <?php if (empty($daftarPengajuan)): ?>

        <div class="history-empty">
            <div class="history-empty-icon">▤</div>

            <h3>Belum Ada Riwayat Pengajuan</h3>

            <p>
                Semua pengajuan yang kamu kirim akan muncul di halaman ini.
                Pilih layanan surat untuk memulai pengajuan pertama.
            </p>

            <div class="page-actions">
                <a
                    href="<?= site_url('pengajuan/surat-tugas') ?>"
                    class="btn btn-primary"
                >
                    Ajukan Surat Tugas
                </a>

                <a
                    href="<?= site_url('pengajuan/surat-pengantar') ?>"
                    class="btn btn-outline"
                >
                    Ajukan Surat Pengantar
                </a>
            </div>
        </div>

    <?php else: ?>

        <div class="history-toolbar">

            <div class="history-toolbar-copy">
                <strong>Temukan pengajuan</strong>
                <p>
                    Cari berdasarkan ID, jenis surat, kegiatan, atau nomor surat.
                </p>
            </div>

            <div class="history-filters">
                <input
                    type="search"
                    id="historySearch"
                    class="history-search"
                    placeholder="Cari pengajuan..."
                    aria-label="Cari riwayat pengajuan"
                >

                <select
                    id="historyStatus"
                    class="history-status-filter"
                    aria-label="Filter status pengajuan"
                >
                    <option value="">Semua Status</option>
                    <option value="MENUNGGU">Menunggu</option>
                    <option value="DISETUJUI">Disetujui</option>
                    <option value="DITOLAK">Ditolak</option>
                </select>
            </div>

        </div>


        <div class="history-table-wrap">

            <table class="history-table" id="historyTable">

                <thead>
                    <tr>
                        <th class="col-id">ID</th>
                        <th>Jenis Surat</th>
                        <th>Kegiatan</th>
                        <th class="col-date">Tanggal Pengajuan</th>
                        <th>Nomor Surat</th>
                        <th class="col-status">Status</th>
                        <th class="col-detail">Detail</th>
                        <th class="col-docs">Dokumen</th>
                    </tr>
                </thead>

                <tbody>

                <?php foreach ($daftarPengajuan as $item): ?>

                    <?php
                    $status = strtoupper(
                        (string) ($item['status'] ?? '')
                    );

                    $nomorSurat = trim(
                        (string) ($item['nomor_surat'] ?? '')
                    );

                    $docxPath = trim(
                        (string) ($item['docx_path'] ?? '')
                    );

                    $pdfPath = trim(
                        (string) ($item['pdf_path'] ?? '')
                    );

                    $tanggalPengajuan = $item['submitted_at']
                        ?? $item['created_at']
                        ?? null;

                    $detailUrl = site_url(
                        'pengajuan/' . (int) ($item['id'] ?? 0)
                    );

                    $searchValue = strtolower(implode(' ', [
                        (string) ($item['id'] ?? ''),
                        (string) ($item['jenis_surat_nama'] ?? ''),
                        (string) ($item['jenis_surat_kode'] ?? ''),
                        (string) ($item['jenis_kegiatan'] ?? ''),
                        $nomorSurat,
                        $status,
                        $formatTanggal($tanggalPengajuan),
                    ]));
                    ?>

                    <tr
                        data-status="<?= esc($status, 'attr') ?>"
                        data-search="<?= esc($searchValue, 'attr') ?>"
                    >

                        <td>
                            <a
                                href="<?= esc($detailUrl, 'attr') ?>"
                                class="history-id-link"
                            >
                                #<?= esc($item['id'] ?? '-') ?>
                            </a>
                        </td>

                        <td>
                            <span class="history-title">
                                <?= esc($item['jenis_surat_nama'] ?? '-') ?>
                            </span>

                            <span class="history-muted">
                                Kode <?= esc($item['jenis_surat_kode'] ?? '-') ?>
                            </span>
                        </td>

                        <td>
                            <?= esc(
                                ucfirst(strtolower(
                                    (string) ($item['jenis_kegiatan'] ?? '-')
                                ))
                            ) ?>
                        </td>

                        <td>
                            <?= esc($formatTanggal($tanggalPengajuan)) ?>
                        </td>

                        <td>
                            <?php if ($status === 'DISETUJUI' && $nomorSurat !== ''): ?>
                                <span class="history-title">
                                    <?= esc($nomorSurat) ?>
                                </span>
                            <?php else: ?>
                                <span class="history-muted">
                                    Belum tersedia
                                </span>
                            <?php endif; ?>
                        </td>

                        <td>
                            <span class="<?= esc($getBadgeClass($status)) ?>">
                                <?= esc($getStatusLabel($status)) ?>
                            </span>
                        </td>

                        <!-- KOLOM DETAIL -->

                        <td>
                            <div class="history-action-buttons">
                                <a
                                    href="<?= esc($detailUrl, 'attr') ?>"
                                    class="history-button"
                                >
                                    Lihat Detail →
                                </a>
                            </div>
                        </td>

                        <!-- KOLOM DOKUMEN -->

                        <td>
                            <div class="history-docs">

                                <?php if ($status === 'DISETUJUI'): ?>

                                    <?php if ($docxPath !== ''): ?>
                                        <a
                                            href="<?= site_url(
                                                'pengajuan/'
                                                . (int) $item['id']
                                                . '/dokumen/docx'
                                            ) ?>"
                                            class="history-button docx"
                                        >
                                            DOCX
                                        </a>
                                    <?php endif; ?>

                                    <?php if ($pdfPath !== ''): ?>
                                        <a
                                            href="<?= site_url(
                                                'pengajuan/'
                                                . (int) $item['id']
                                                . '/dokumen/pdf'
                                            ) ?>"
                                            class="history-button pdf"
                                        >
                                            PDF
                                        </a>
                                    <?php endif; ?>

                                    <?php if ($docxPath === '' && $pdfPath === ''): ?>
                                        <span class="history-doc-empty">
                                            Dokumen belum tersedia
                                        </span>
                                    <?php endif; ?>

                                <?php elseif ($status === 'MENUNGGU'): ?>

                                    <span class="history-doc-empty">
                                        Menunggu persetujuan
                                    </span>

                                <?php else: ?>

                                    <span class="history-doc-empty">
                                        Tidak tersedia
                                    </span>

                                <?php endif; ?>

                            </div>
                        </td>

                    </tr>

                <?php endforeach; ?>

                    <tr id="historyNoResults" class="history-no-results" hidden>
                        <td colspan="8">
                            Tidak ada pengajuan yang cocok dengan pencarian atau filter.
                        </td>
                    </tr>

                </tbody>

            </table>

        </div>


        <div class="history-footer">
            <span>
                Menampilkan <strong id="historyFooterCount"><?= esc($totalPengajuan) ?></strong>
                dari <?= esc($totalPengajuan) ?> pengajuan
            </span>

            <a href="<?= site_url('dashboard') ?>">
                ← Kembali ke Dashboard
            </a>
        </div>

    <?php endif; ?>

</section>


<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('historySearch');
    const statusSelect = document.getElementById('historyStatus');
    const table = document.getElementById('historyTable');

    if (!searchInput || !statusSelect || !table) {
        return;
    }

    const rows = Array.from(
        table.querySelectorAll('tbody tr[data-status]')
    );

    const noResults = document.getElementById('historyNoResults');
    const visibleCount = document.getElementById('historyVisibleCount');
    const footerCount = document.getElementById('historyFooterCount');

    function filterHistory() {
        const query = searchInput.value.trim().toLowerCase();
        const selectedStatus = statusSelect.value;
        let count = 0;

        rows.forEach(function (row) {
            const rowSearch = row.dataset.search || '';
            const rowStatus = row.dataset.status || '';

            const matchesQuery = rowSearch.includes(query);
            const matchesStatus =
                selectedStatus === '' || rowStatus === selectedStatus;

            const visible = matchesQuery && matchesStatus;

            row.hidden = !visible;

            if (visible) {
                count++;
            }
        });

        if (noResults) {
            noResults.hidden = count !== 0;
        }

        if (visibleCount) {
            visibleCount.textContent = String(count);
        }

        if (footerCount) {
            footerCount.textContent = String(count);
        }
    }

    searchInput.addEventListener('input', filterHistory);
    statusSelect.addEventListener('change', filterHistory);
});
</script>

<?= $this->endSection() ?>
