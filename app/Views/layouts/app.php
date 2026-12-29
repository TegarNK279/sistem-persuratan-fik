
<?php
$currentPath = trim(uri_string(), '/');

$layoutUser = isset($user) && is_array($user) ? $user : [];

$layoutName = (string) (
    $layoutUser['name']
    ?? session()->get('user_name')
    ?? 'Pengguna'
);

$layoutEmail = (string) (
    $layoutUser['email']
    ?? session()->get('user_email')
    ?? ''
);

$layoutRole = strtoupper((string) (
    $layoutUser['role']
    ?? session()->get('user_role')
    ?? 'USER'
));

$isAdmin = in_array(
    $layoutRole,
    ['ADMIN', 'ADMINISTRATOR'],
    true
);

$isUserDashboard = !$isAdmin && $currentPath === 'dashboard';

$isAdminPengajuan = $isAdmin
    && str_starts_with($currentPath, 'admin/pengajuan');

$isAdminArsip = $isAdmin
    && str_starts_with($currentPath, 'admin/arsip');

$isMasterMitra = $isAdmin
    && str_starts_with($currentPath, 'admin/master-data/mitra');

$isMasterPeriode = $isAdmin && (
    str_starts_with($currentPath, 'admin/master-data/periode')
    || str_starts_with($currentPath, 'admin/master-data/timeline')
);

$isSuratTugas = !$isAdmin
    && $currentPath === 'pengajuan/surat-tugas';

$isSuratPengantar = !$isAdmin
    && $currentPath === 'pengajuan/surat-pengantar';

$isUserHistory = !$isAdmin
    && $currentPath === 'riwayat-pengajuan';

$homeUrl = $isAdmin
    ? site_url('admin/pengajuan')
    : site_url('dashboard');
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="theme-color" content="#29145C">

    <title>
        <?= $this->renderSection('title') ?> | Sistem Persuratan
    </title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600;9..40,700&display=swap">

    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>">

    <!-- CSS tambahan untuk logo dan drawer mobile -->
    <link rel="stylesheet" href="<?= base_url('assets/css/app-mobile-drawer.css') ?>">

    <!-- Tema tampilan modern (dimuat paling akhir; hapus baris ini untuk kembali ke tampilan lama) -->
    <link rel="stylesheet" href="<?= base_url('assets/css/app-modern.css') ?>">
</head>

<body>

<div class="app-shell">

    <!-- SIDEBAR / DRAWER -->

    <aside
        class="sidebar"
        id="appSidebar"
        aria-label="Navigasi utama"
    >

        <a href="<?= $homeUrl ?>" class="brand">

            <img
                src="<?= base_url('assets/images/logo-amikom-mark.png') ?>"
                alt="Lambang Universitas AMIKOM Purwokerto"
                class="brand-logo"
                width="44"
                height="44"
            >

            <div class="brand-copy">
                <strong>Sistem Persuratan</strong>
                <span>FIK AMIKOM Purwokerto</span>
            </div>

        </a>


        <div class="sidebar-divider"></div>


        <div class="nav-section-label">
            MENU UTAMA
        </div>


        <nav class="sidebar-nav">

            <?php if ($isAdmin): ?>

                <a
                    href="<?= site_url('admin/pengajuan') ?>"
                    class="nav-link <?= $isAdminPengajuan ? 'active' : '' ?>"
                    <?= $isAdminPengajuan ? 'aria-current="page"' : '' ?>
                >
                    <span class="nav-icon">▤</span>
                    <span>Kelola Pengajuan</span>
                </a>

                <a
                    href="<?= site_url('admin/arsip') ?>"
                    class="nav-link <?= $isAdminArsip ? 'active' : '' ?>"
                    <?= $isAdminArsip ? 'aria-current="page"' : '' ?>
                >
                    <span class="nav-icon">▣</span>
                    <span>Arsip Surat</span>
                </a>


                <div class="nav-section-label nav-section-spaced">
                    MASTER DATA
                </div>

                <a
                    href="<?= site_url('admin/master-data/mitra') ?>"
                    class="nav-link <?= $isMasterMitra ? 'active' : '' ?>"
                    <?= $isMasterMitra ? 'aria-current="page"' : '' ?>
                >
                    <span class="nav-icon">⌘</span>
                    <span>Mitra Magang</span>
                </a>

                <a
                    href="<?= site_url('admin/master-data/periode') ?>"
                    class="nav-link <?= $isMasterPeriode ? 'active' : '' ?>"
                    <?= $isMasterPeriode ? 'aria-current="page"' : '' ?>
                >
                    <span class="nav-icon">▦</span>
                    <span>Periode &amp; Timeline</span>
                </a>


            <?php else: ?>

                <a
                    href="<?= site_url('dashboard') ?>"
                    class="nav-link <?= $isUserDashboard ? 'active' : '' ?>"
                    <?= $isUserDashboard ? 'aria-current="page"' : '' ?>
                >
                    <span class="nav-icon">⌂</span>
                    <span>Dashboard</span>
                </a>


                <div class="nav-section-label nav-section-spaced">
                    PENGAJUAN SURAT
                </div>

                <a
                    href="<?= site_url('pengajuan/surat-tugas') ?>"
                    class="nav-link <?= $isSuratTugas ? 'active' : '' ?>"
                    <?= $isSuratTugas ? 'aria-current="page"' : '' ?>
                >
                    <span class="nav-icon">▧</span>
                    <span>Surat Tugas</span>
                </a>

                <a
                    href="<?= site_url('pengajuan/surat-pengantar') ?>"
                    class="nav-link <?= $isSuratPengantar ? 'active' : '' ?>"
                    <?= $isSuratPengantar ? 'aria-current="page"' : '' ?>
                >
                    <span class="nav-icon">▤</span>
                    <span>Surat Pengantar</span>
                </a>

                <a
                    href="<?= site_url('riwayat-pengajuan') ?>"
                    class="nav-link <?= $isUserHistory ? 'active' : '' ?>"
                    <?= $isUserHistory ? 'aria-current="page"' : '' ?>
                >
                    <span class="nav-icon">◷</span>
                    <span>Riwayat Pengajuan</span>
                </a>

            <?php endif; ?>

        </nav>


        <!-- AREA BAWAH SIDEBAR -->

        <div class="sidebar-bottom">

            <div class="sidebar-help">

                <div class="help-mark">i</div>

                <div>
                    <strong>
                        <?= $isAdmin
                            ? 'Panel Administrator'
                            : 'Butuh bantuan?' ?>
                    </strong>

                    <span>
                        <?= $isAdmin
                            ? 'Periksa bukti kegiatan dan data sebelum memproses pengajuan.'
                            : 'Buka Panduan Pengajuan untuk melihat langkah-langkahnya. <a href="' . site_url('panduan-pengajuan') . '" class="history-guide-link">Baca Panduan Pengajuan →</a>' ?>
                    </span>
                </div>

            </div>


            <a
                href="<?= site_url('logout') ?>"
                class="logout-link"
            >
                <span class="nav-icon">↪</span>
                <span>Keluar dari akun</span>
            </a>


            <div class="sidebar-footer">
                © <?= date('Y') ?> Sistem Persuratan
                <span>Fakultas Ilmu Komputer</span>
            </div>

        </div>

    </aside>


    <!-- LATAR GELAP SAAT DRAWER TERBUKA -->

    <button
        type="button"
        class="mobile-drawer-backdrop"
        id="mobileDrawerBackdrop"
        aria-label="Tutup menu navigasi"
        tabindex="-1"
        hidden
    ></button>


    <!-- AREA KONTEN -->

    <div class="main-area">

        <header class="topbar">

            <!-- Tombol hamburger, hanya tampil pada mobile -->

            <button
                type="button"
                class="mobile-menu-toggle"
                id="mobileMenuToggle"
                aria-label="Buka menu navigasi"
                aria-controls="appSidebar"
                aria-expanded="false"
            >
                <span class="hamburger-icon" aria-hidden="true">
                    <span></span>
                    <span></span>
                    <span></span>
                </span>
            </button>


            <div class="topbar-context">
                <span class="topbar-label">
                    <?= $isAdmin
                        ? 'ADMINISTRASI FAKULTAS'
                        : 'PORTAL MAHASISWA' ?>
                </span>

                <span class="topbar-subtitle">
                    Sistem Layanan Persuratan Digital
                </span>
            </div>


            <!-- INFORMASI PENGGUNA -->

            <div class="topbar-user">

                <div class="user-avatar">
                    <?= esc(
                        strtoupper(
                            function_exists('mb_substr')
                                ? mb_substr($layoutName, 0, 1)
                                : substr($layoutName, 0, 1)
                        )
                    ) ?>
                </div>

                <div class="user-meta">
                    <strong><?= esc($layoutName) ?></strong>

                    <span>
                        <?= esc($isAdmin ? 'Administrator' : 'Pengguna') ?>
                    </span>
                </div>

                <span class="user-role-indicator">
                    <?= esc($isAdmin ? 'ADM' : 'USR') ?>
                </span>

            </div>

        </header>


        <main class="page-content">

            <?= $this->renderSection('page_header') ?>

            <?= $this->renderSection('content') ?>

        </main>


        <footer class="main-footer">
            <span>Sistem Persuratan</span>

            <span>
                Fakultas Ilmu Komputer · Universitas AMIKOM Purwokerto
            </span>
        </footer>

    </div>

</div>


<!-- MODAL KONFIRMASI -->

<div id="appConfirmModal" class="app-confirm-overlay" hidden>

    <div
        class="app-confirm-dialog"
        role="dialog"
        aria-modal="true"
        aria-labelledby="appConfirmTitle"
        aria-describedby="appConfirmMessage"
    >

        <div id="appConfirmIcon" class="app-confirm-icon">?</div>

        <h2 id="appConfirmTitle">Konfirmasi tindakan</h2>

        <p id="appConfirmMessage">
            Apakah kamu yakin ingin melanjutkan?
        </p>

        <div id="appConfirmDetails" class="app-confirm-details" hidden>
            <strong id="appConfirmDetailsLabel"></strong>
            <p id="appConfirmDetailsText"></p>
        </div>

        <div class="app-confirm-actions">

            <button
                type="button"
                id="appConfirmCancel"
                class="app-confirm-btn app-confirm-cancel"
            >
                Batal
            </button>

            <button
                type="button"
                id="appConfirmOk"
                class="app-confirm-btn app-confirm-primary"
            >
                Ya, lanjutkan
            </button>

        </div>

    </div>

</div>


<style>
    .app-confirm-overlay[hidden] {
        display: none !important;
    }

    .app-confirm-overlay {
        position: fixed;
        inset: 0;
        z-index: 99999;

        display: flex;
        align-items: center;
        justify-content: center;

        padding: 20px;

        background: rgba(20, 12, 40, .60);
        backdrop-filter: blur(5px);
        -webkit-backdrop-filter: blur(5px);
    }

    .app-confirm-dialog {
        width: min(100%, 440px);
        padding: 28px;

        border: 1px solid #ece7f8;
        border-radius: 22px;

        background: #fff;
        box-shadow: 0 24px 80px rgba(28, 15, 62, .25);

        animation: appConfirmAppear .18s ease-out;
    }

    .app-confirm-icon {
        display: flex;
        align-items: center;
        justify-content: center;

        width: 48px;
        height: 48px;
        margin-bottom: 18px;

        border-radius: 15px;
        background: #f0eaff;
        color: #4b239c;

        font-size: 23px;
        font-weight: 800;
    }

    .app-confirm-dialog h2 {
        margin: 0 0 10px;
        color: #241642;
        font-size: 21px;
        font-weight: 800;
    }

    .app-confirm-dialog > p {
        margin: 0;
        color: #6f6682;
        font-size: 14px;
        line-height: 1.7;
    }

    .app-confirm-details {
        margin-top: 18px;
        padding: 13px 15px;

        border: 1px solid #e9e1fa;
        border-radius: 12px;
        background: #faf8ff;
    }

    .app-confirm-details strong {
        display: block;
        margin-bottom: 6px;
        color: #4b239c;
        font-size: 12px;
    }

    .app-confirm-details p {
        margin: 0;
        color: #4c435d;
        font-size: 13px;
        line-height: 1.6;
        white-space: pre-wrap;
        overflow-wrap: anywhere;
    }

    .app-confirm-actions {
        display: flex;
        justify-content: flex-end;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 26px;
    }

    .app-confirm-btn {
        min-height: 42px;
        padding: 10px 17px;

        border: 1px solid transparent;
        border-radius: 11px;

        cursor: pointer;
        font: inherit;
        font-size: 13px;
        font-weight: 700;

        transition: background .15s ease, transform .15s ease;
    }

    .app-confirm-btn:hover {
        transform: translateY(-1px);
    }

    .app-confirm-cancel {
        border-color: #e8e2f1;
        background: #fff;
        color: #55496b;
    }

    .app-confirm-cancel:hover {
        background: #f7f4fc;
    }

    .app-confirm-primary {
        background: #48209a;
        color: #fff;
    }

    .app-confirm-primary:hover {
        background: #371775;
    }

    .app-confirm-primary.is-danger {
        background: #c52f4b;
    }

    .app-confirm-primary.is-danger:hover {
        background: #a9203a;
    }

    @keyframes appConfirmAppear {
        from {
            opacity: 0;
            transform: translateY(8px) scale(.98);
        }

        to {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
    }

    @media (max-width: 480px) {
        .app-confirm-dialog {
            padding: 22px;
            border-radius: 18px;
        }

        .app-confirm-actions {
            flex-direction: column-reverse;
        }

        .app-confirm-btn {
            width: 100%;
        }
    }
</style>


<script>
(function () {
    'use strict';

    const sidebar = document.getElementById('appSidebar');
    const toggle = document.getElementById('mobileMenuToggle');
    const backdrop = document.getElementById('mobileDrawerBackdrop');

    if (!sidebar || !toggle || !backdrop) {
        return;
    }

    function isMobile() {
        return window.matchMedia('(max-width: 760px)').matches;
    }

    function openDrawer() {
        if (!isMobile()) {
            return;
        }

        sidebar.classList.add('is-open');
        document.body.classList.add('mobile-drawer-open');

        backdrop.hidden = false;
        toggle.setAttribute('aria-expanded', 'true');
        toggle.setAttribute('aria-label', 'Tutup menu navigasi');

        const firstLink = sidebar.querySelector('.sidebar-nav a');

        if (firstLink) {
            firstLink.focus();
        }
    }

    function closeDrawer(returnFocus) {
        sidebar.classList.remove('is-open');
        document.body.classList.remove('mobile-drawer-open');

        backdrop.hidden = true;
        toggle.setAttribute('aria-expanded', 'false');
        toggle.setAttribute('aria-label', 'Buka menu navigasi');

        if (returnFocus && isMobile()) {
            toggle.focus();
        }
    }

    toggle.addEventListener('click', function () {
        const isOpen = sidebar.classList.contains('is-open');

        if (isOpen) {
            closeDrawer(true);
        } else {
            openDrawer();
        }
    });

    backdrop.addEventListener('click', function () {
        closeDrawer(true);
    });

    sidebar.querySelectorAll('.sidebar-nav a, .brand').forEach(function (link) {
        link.addEventListener('click', function () {
            if (isMobile()) {
                closeDrawer(false);
            }
        });
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && sidebar.classList.contains('is-open')) {
            closeDrawer(true);
        }
    });

    window.addEventListener('resize', function () {
        if (!isMobile()) {
            closeDrawer(false);
        }
    });

})();
</script>


<script>
(function () {
    'use strict';

    const modal = document.getElementById('appConfirmModal');

    if (!modal) {
        return;
    }

    const titleElement = document.getElementById('appConfirmTitle');
    const messageElement = document.getElementById('appConfirmMessage');
    const iconElement = document.getElementById('appConfirmIcon');
    const detailsElement = document.getElementById('appConfirmDetails');
    const detailsLabel = document.getElementById('appConfirmDetailsLabel');
    const detailsText = document.getElementById('appConfirmDetailsText');
    const cancelButton = document.getElementById('appConfirmCancel');
    const confirmButton = document.getElementById('appConfirmOk');

    let pendingAction = null;

    function openModal(options, action) {
        titleElement.textContent = options.title;
        messageElement.textContent = options.message;
        iconElement.textContent = options.icon || '?';
        confirmButton.textContent = options.confirmText || 'Ya, lanjutkan';

        confirmButton.classList.toggle(
            'is-danger',
            options.danger === true
        );

        if (options.details) {
            detailsElement.hidden = false;
            detailsLabel.textContent = options.details.label;
            detailsText.textContent = options.details.text;
        } else {
            detailsElement.hidden = true;
            detailsLabel.textContent = '';
            detailsText.textContent = '';
        }

        pendingAction = action;
        modal.hidden = false;
        document.body.style.overflow = 'hidden';

        cancelButton.focus();
    }

    function closeModal() {
        modal.hidden = true;
        document.body.style.overflow = '';
        pendingAction = null;
    }

    cancelButton.addEventListener('click', closeModal);

    modal.addEventListener('click', function (event) {
        if (event.target === modal) {
            closeModal();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && !modal.hidden) {
            closeModal();
        }
    });

    confirmButton.addEventListener('click', function () {
        const action = pendingAction;

        closeModal();

        if (typeof action === 'function') {
            action();
        }
    });

    /*
     * Konfirmasi tindakan menyetujui atau menolak pengajuan.
     */
    document.addEventListener('submit', function (event) {
        const form = event.target;

        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        const actionUrl = new URL(form.action, window.location.href);
        const path = actionUrl.pathname;

        const isApprove = /\/admin\/pengajuan\/\d+\/approve\/?$/.test(path);
        const isReject = /\/admin\/pengajuan\/\d+\/reject\/?$/.test(path);

        if (!isApprove && !isReject) {
            return;
        }

        if (form.dataset.appConfirmed === '1') {
            delete form.dataset.appConfirmed;
            return;
        }

        event.preventDefault();

        if (isReject) {
            const textarea = form.querySelector('textarea[name="komentar"]');
            const komentar = textarea ? textarea.value.trim() : '';

            if (!komentar) {
                if (textarea) {
                    textarea.setCustomValidity(
                        'Komentar penolakan wajib diisi.'
                    );

                    textarea.reportValidity();

                    textarea.addEventListener('input', function () {
                        textarea.setCustomValidity('');
                    }, { once: true });
                }

                return;
            }

            openModal({
                title: 'Tolak pengajuan?',
                message: 'Periksa komentar penolakan sebelum melanjutkan.',
                icon: '!',
                confirmText: 'Ya, tolak',
                danger: true,
                details: {
                    label: 'Komentar penolakan',
                    text: komentar
                }
            }, function () {
                form.dataset.appConfirmed = '1';
                form.requestSubmit();
            });

            return;
        }

        openModal({
            title: 'Setujui pengajuan?',
            message: 'Sistem akan menjalankan proses persetujuan dan alokasi nomor surat.',
            icon: '?',
            confirmText: 'Ya, setujui'
        }, function () {
            form.dataset.appConfirmed = '1';
            form.requestSubmit();
        });
    });

    /*
     * Konfirmasi logout menggunakan modal aplikasi.
     */
    document.addEventListener('click', function (event) {
        const link = event.target.closest('a.logout-link[href]');

        if (!link) {
            return;
        }

        event.preventDefault();

        const logoutUrl = link.href;

        openModal({
            title: 'Keluar dari akun?',
            message: 'Kamu akan keluar dari sesi Sistem Persuratan.',
            icon: '↪',
            confirmText: 'Ya, keluar'
        }, function () {
            window.location.href = logoutUrl;
        });
    });

})();
</script>
<script src="<?= base_url('assets/js/app-native-confirm-cleanup.js') ?>"></script>
</body>
</html>
