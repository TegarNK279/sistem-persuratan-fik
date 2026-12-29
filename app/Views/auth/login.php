
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#29145C">

    <title>Masuk | Sistem Persuratan</title>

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
                Persuratan akademik,
                lebih teratur.
            </h1>

            <p>
                Ajukan surat, pantau proses persetujuan,
                dan akses dokumen resmi dalam satu portal.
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

                <h2>Selamat datang kembali</h2>

                <p>
                    Masuk untuk mengakses layanan persuratan
                    Fakultas Ilmu Komputer.
                </p>

            </div>


            <?php if (session()->getFlashdata('success')): ?>
                <div class="auth-alert auth-alert-success" role="status">
                    <strong>Berhasil</strong>

                    <span>
                        <?= esc(session()->getFlashdata('success')) ?>
                    </span>
                </div>
            <?php endif; ?>


            <?php if (session()->getFlashdata('error')): ?>
                <div class="auth-alert auth-alert-error" role="alert">
                    <strong>Gagal masuk</strong>

                    <span>
                        <?= esc(session()->getFlashdata('error')) ?>
                    </span>
                </div>
            <?php endif; ?>


            <form
                action="<?= site_url('login') ?>"
                method="post"
                class="auth-form"
            >

                <?= csrf_field() ?>

                <div class="auth-field">

                    <label for="email">Alamat Email</label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="<?= esc(old('email') ?? '') ?>"
                        placeholder="Masukkan alamat email"
                        autocomplete="email"
                        maxlength="255"
                        required
                        autofocus
                    >

                    <small>
                        Gunakan email yang terdaftar pada sistem.
                    </small>

                </div>


                <div class="auth-field">

                    <div class="auth-label-row">
                        <label for="password">Password</label>

                        <a
                            href="<?= site_url('lupa-password') ?>"
                            class="auth-forgot-link"
                        >
                            Lupa password?
                        </a>
                    </div>

                    <div class="auth-password-wrapper">

                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Masukkan password"
                            autocomplete="current-password"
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

                </div>


                <button type="submit" class="auth-submit">
                    <span>Masuk ke Akun</span>
                </button>

            </form>


            <p class="auth-switch">
                Belum memiliki akun?
                <a href="<?= site_url('register') ?>">
                    Daftar sekarang
                </a>
            </p>


            <div class="auth-security-note">
                <span>
                    Gunakan akun pribadi dan jangan bagikan
                    password kepada orang lain.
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
