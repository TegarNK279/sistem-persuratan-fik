<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#29145C">

    <title>Atur Ulang Password | Sistem Persuratan</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600;9..40,700&display=swap">

    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/auth-login-minimal.css') ?>">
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
                Amankan kembali
                akunmu.
            </h1>

            <p>
                Buat password baru yang kuat untuk melindungi
                akses akun dan dokumen persuratan.
            </p>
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
                <h2>Buat password baru</h2>

                <p>
                    Masukkan password baru dan konfirmasi untuk
                    menyelesaikan pemulihan akun.
                </p>
            </div>


            <?php if (session()->getFlashdata('error')): ?>
                <div class="auth-alert auth-alert-error" role="alert">
                    <strong>Gagal</strong>
                    <span>
                        <?= esc(session()->getFlashdata('error')) ?>
                    </span>
                </div>
            <?php endif; ?>


            <form
                action="<?= site_url('reset-password') ?>"
                method="post"
                class="auth-form"
            >

                <?= csrf_field() ?>

                <input
                    type="hidden"
                    name="token"
                    value="<?= esc($token ?? '') ?>"
                >

                <div class="auth-field">
                    <label for="password">Password Baru</label>

                    <div class="auth-password-wrapper">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Masukkan password baru"
                            autocomplete="new-password"
                            minlength="8"
                            required
                        >

                        <button
                            type="button"
                            class="auth-password-toggle"
                            data-password-target="password"
                            aria-label="Tampilkan password"
                            aria-pressed="false"
                        >
                            Lihat
                        </button>
                    </div>

                    <small>
                        Gunakan minimal 8 karakter.
                    </small>
                </div>


                <div class="auth-field">
                    <label for="password_confirmation">
                        Konfirmasi Password Baru
                    </label>

                    <div class="auth-password-wrapper">
                        <input
                            type="password"
                            id="password_confirmation"
                            name="password_confirmation"
                            placeholder="Ulangi password baru"
                            autocomplete="new-password"
                            minlength="8"
                            required
                        >

                        <button
                            type="button"
                            class="auth-password-toggle"
                            data-password-target="password_confirmation"
                            aria-label="Tampilkan password"
                            aria-pressed="false"
                        >
                            Lihat
                        </button>
                    </div>
                </div>


                <button type="submit" class="auth-submit">
                    <span>Simpan Password Baru</span>
                </button>

            </form>


            <p class="auth-switch">
                <a href="<?= site_url('login') ?>">
                    ← Kembali ke halaman masuk
                </a>
            </p>

            <div class="auth-security-note">
                <span>
                    Tautan reset berlaku 15 menit dan hanya dapat digunakan
                    satu kali. Apabila tautan kedaluwarsa, ajukan tautan baru.
                </span>
            </div>

        </div>

    </section>

</div>


<script>
document.querySelectorAll('[data-password-target]').forEach(function (button) {
    button.addEventListener('click', function () {
        const targetId = button.getAttribute('data-password-target');
        const passwordInput = document.getElementById(targetId);

        if (!passwordInput) {
            return;
        }

        const isHidden = passwordInput.type === 'password';

        passwordInput.type = isHidden ? 'text' : 'password';
        button.textContent = isHidden ? 'Sembunyikan' : 'Lihat';

        button.setAttribute(
            'aria-label',
            isHidden ? 'Sembunyikan password' : 'Tampilkan password'
        );

        button.setAttribute(
            'aria-pressed',
            isHidden ? 'true' : 'false'
        );
    });
});
</script>

</body>
</html>
