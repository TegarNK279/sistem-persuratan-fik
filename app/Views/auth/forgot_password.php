<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#29145C">

    <title>Lupa Password | Sistem Persuratan</title>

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
                Pulihkan akses
                akunmu.
            </h1>

            <p>
                Atur ulang password untuk kembali menggunakan
                layanan persuratan Fakultas Ilmu Komputer.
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
                <h2>Lupa password?</h2>

                <p>
                    Masukkan email yang terdaftar. Kami akan mengirimkan
                    tautan untuk membuat password baru.
                </p>
            </div>


            <?php if (session()->getFlashdata('success')): ?>
                <div class="auth-alert auth-alert-success" role="status">
                    <strong>Permintaan diterima</strong>
                    <span>
                        <?= esc(session()->getFlashdata('success')) ?>
                    </span>
                </div>
            <?php endif; ?>


            <?php if (session()->getFlashdata('error')): ?>
                <div class="auth-alert auth-alert-error" role="alert">
                    <strong>Permintaan gagal</strong>
                    <span>
                        <?= esc(session()->getFlashdata('error')) ?>
                    </span>
                </div>
            <?php endif; ?>


            <form
                action="<?= site_url('lupa-password') ?>"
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
                        placeholder="Masukkan email terdaftar"
                        autocomplete="email"
                        maxlength="255"
                        required
                        autofocus
                    >

                    <small>
                        Gunakan alamat email yang terdaftar pada sistem.
                    </small>
                </div>

                <button type="submit" class="auth-submit">
                    <span>Kirim Tautan Reset</span>
                </button>

            </form>


            <p class="auth-switch">
                <a href="<?= site_url('login') ?>">
                    ← Kembali ke halaman masuk
                </a>
            </p>

            <div class="auth-security-note">
                <span>
                    Tautan reset berlaku selama 15 menit dan hanya
                    dapat digunakan satu kali.
                </span>
            </div>

        </div>

    </section>

</div>

</body>
</html>
