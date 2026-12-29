<?php

$flashSuccess = session()->getFlashdata('success');
$flashError = session()->getFlashdata('error');

$resendAvailableAt = (int) (
    session()->get('email_verification_resend_available_at') ?? 0
);

$resendCooldown = $resendAvailableAt > 0
    ? max(0, $resendAvailableAt - time())
    : 0;

/*
 * Kompatibilitas untuk pesan cooldown dari percobaan sebelumnya,
 * ketika session timestamp belum tersedia.
 */
if (
    $resendAvailableAt <= 0
    && is_string($flashError)
    && preg_match(
        '/Silakan tunggu\s+(\d+)\s+detik/i',
        $flashError,
        $matches
    )
) {
    $resendCooldown = max(0, (int) $matches[1]);
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#29145C">

    <title>Verifikasi Email | Sistem Persuratan</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600;9..40,700&display=swap">

    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/auth-login-minimal.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/auth-verify.css') ?>">
</head>

<body class="auth-page auth-login">

<div class="auth-page-shell">

    <section class="auth-brand-panel">

        <a href="<?= site_url('login') ?>" class="auth-brand">
            <img
                src="<?= base_url('assets/images/logo-amikom-mark.png') ?>"
                alt="Lambang Universitas AMIKOM Purwokerto"
                class="auth-brand-logo"
                width="52"
                height="52"
            >

            <span class="auth-brand-copy">
                <strong>Sistem Persuratan</strong>
                <small>FIK AMIKOM Purwokerto</small>
            </span>
        </a>

        <div class="auth-brand-content">

            <h1>
                Verifikasi email
                untuk melanjutkan.
            </h1>

            <p>
                Verifikasi memastikan alamat email yang digunakan
                dapat menerima informasi resmi dari Sistem Persuratan.
            </p>

        </div>

        <div class="verify-info-card">
            <span class="verify-info-icon" aria-hidden="true"></span>

            <div>
                <strong>Informasi keamanan</strong>
                <p>
                    Kode verifikasi hanya berlaku selama 10 menit.
                    Jangan membagikan kode ini kepada orang lain.
                </p>
            </div>
        </div>

        <div class="auth-brand-footer">
            <span>Universitas AMIKOM Purwokerto</span>
            <span>© <?= date('Y') ?> · Fakultas Ilmu Komputer</span>
        </div>

    </section>


    <section class="auth-form-panel">

        <div class="auth-form-container">

            <div class="auth-mobile-brand">
                <img
                    src="<?= base_url('assets/images/logo-amikom-mark.png') ?>"
                    alt="Lambang Universitas AMIKOM Purwokerto"
                    class="auth-brand-logo"
                    width="52"
                    height="52"
                >

                <span>
                    <strong>Sistem Persuratan</strong>
                    <small>FIK AMIKOM Purwokerto</small>
                </span>
            </div>

            <div class="auth-form-heading">

                <div class="verify-icon" aria-hidden="true"></div>

                <h2>Periksa email kamu</h2>

                <p>
                    Kami mengirimkan kode verifikasi ke alamat email
                    berikut. Masukkan kode enam digit untuk
                    mengaktifkan akun.
                </p>

            </div>


            <div class="verify-email-chip">
                <?= esc($email) ?>
            </div>


            <?php if (!empty($flashSuccess)): ?>
                <div class="auth-alert auth-alert-success" role="status">
                    <strong>Berhasil</strong>

                    <span>
                        <?= esc($flashSuccess) ?>
                    </span>
                </div>
            <?php endif; ?>


            <?php if (!empty($flashError)): ?>
                <div class="auth-alert auth-alert-error" role="alert">
                    <strong>Verifikasi belum berhasil</strong>

                    <span>
                        <?= esc($flashError) ?>
                    </span>
                </div>
            <?php endif; ?>


            <form
                action="<?= site_url('verify-email') ?>"
                method="post"
                class="auth-form"
            >

                <?= csrf_field() ?>

                <div class="auth-field">

                    <label for="code">Kode Verifikasi</label>

                    <input
                        type="text"
                        id="code"
                        name="code"
                        class="verify-code-input"
                        inputmode="numeric"
                        autocomplete="one-time-code"
                        pattern="[0-9]{6}"
                        minlength="6"
                        maxlength="6"
                        placeholder="000000"
                        aria-describedby="verify-code-help"
                        required
                        autofocus
                    >

                    <small id="verify-code-help">
                        Masukkan enam digit yang dikirim melalui email.
                        Kode hanya berlaku selama 10 menit.
                    </small>

                </div>

                <button type="submit" class="auth-submit">
                    <span>Verifikasi Email</span>
                </button>

            </form>


            <form
                action="<?= site_url('verify-email/resend') ?>"
                method="post"
                id="resend-form"
                class="verify-resend-form"
                data-available-at="<?= esc((string) $resendAvailableAt) ?>"
                data-initial-cooldown="<?= esc((string) $resendCooldown) ?>"
            >

                <?= csrf_field() ?>

                <button
                    type="submit"
                    class="verify-secondary"
                    id="resend-button"
                    <?= $resendCooldown > 0 ? 'disabled' : '' ?>
                >
                    Kirim Ulang Kode
                </button>

                <p
                    class="verify-countdown"
                    id="resend-countdown"
                    role="status"
                    aria-live="polite"
                >
                    <?php if ($resendCooldown > 0): ?>
                        Kode baru tersedia dalam
                        <strong>
                            <?= sprintf(
                                '%02d:%02d',
                                intdiv($resendCooldown, 60),
                                $resendCooldown % 60
                            ) ?>
                        </strong>.
                    <?php else: ?>
                        Kamu dapat meminta kode baru sekarang.
                    <?php endif; ?>
                </p>

            </form>


            <p class="auth-switch">
                <a href="<?= site_url('login') ?>">
                    Kembali ke halaman masuk
                </a>
            </p>


            <div class="auth-security-note">
                <span>
                    Setelah email terverifikasi, kamu dapat masuk
                    menggunakan alamat email dan password yang sudah
                    didaftarkan.
                </span>
            </div>

        </div>

    </section>

</div>

<script>
(function () {
    'use strict';

    const form = document.getElementById('resend-form');
    const button = document.getElementById('resend-button');
    const countdown = document.getElementById('resend-countdown');

    if (!form || !button || !countdown) {
        return;
    }

    const availableAt = Number(form.dataset.availableAt || 0);
    const initialCooldown = Number(
        form.dataset.initialCooldown || 0
    );

    /*
     * Gunakan waktu dari session jika tersedia.
     * Jika session timestamp belum tersedia, gunakan sisa waktu
     * dari pesan cooldown yang diberikan server.
     */
    let cooldownUntil = availableAt > 0
        ? availableAt * 1000
        : 0;

    if (cooldownUntil <= Date.now() && initialCooldown > 0) {
        cooldownUntil = Date.now() + initialCooldown * 1000;
    }

    function formatTime(seconds) {
        const minutes = Math.floor(seconds / 60);
        const remainingSeconds = seconds % 60;

        return String(minutes).padStart(2, '0')
            + ':'
            + String(remainingSeconds).padStart(2, '0');
    }

    function updateCountdown() {
        const remaining = cooldownUntil > 0
            ? Math.max(
                0,
                Math.ceil((cooldownUntil - Date.now()) / 1000)
            )
            : 0;

        if (remaining > 0) {
            button.disabled = true;

            button.textContent =
                'Kirim Ulang Kode (' + formatTime(remaining) + ')';

            countdown.textContent =
                'Kode baru tersedia dalam ' + formatTime(remaining) + '.';

            return;
        }

        button.disabled = false;
        button.textContent = 'Kirim Ulang Kode';
        countdown.textContent =
            'Kamu dapat meminta kode baru sekarang.';
    }

    updateCountdown();

    window.setInterval(updateCountdown, 1000);
})();

(function () {
    'use strict';

    const codeInput = document.getElementById('code');

    if (!codeInput) {
        return;
    }

    /* Hanya terima angka, termasuk saat kode ditempel dari email. */
    codeInput.addEventListener('input', function () {
        const digits = codeInput.value.replace(/\D/g, '').slice(0, 6);

        if (codeInput.value !== digits) {
            codeInput.value = digits;
        }
    });
})();
</script>

</body>
</html>
