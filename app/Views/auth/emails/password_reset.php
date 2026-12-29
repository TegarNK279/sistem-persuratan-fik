<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Reset Password</title>
</head>

<body style="
    margin: 0;
    padding: 30px 15px;
    background: #F5F3FA;
    font-family: Arial, Helvetica, sans-serif;
    color: #29243B;
">

<div style="
    max-width: 560px;
    margin: 0 auto;
    padding: 35px;
    background: #FFFFFF;
    border-radius: 14px;
">

    <h2 style="
        margin-top: 0;
        color: #29145C;
    ">
        Sistem Persuratan FIK AMIKOM
    </h2>

    <p>
        Halo <strong><?= esc($name) ?></strong>,
    </p>

    <p style="line-height: 1.7;">
        Kami menerima permintaan untuk mengatur ulang password
        akun Sistem Persuratan kamu.
    </p>

    <p style="line-height: 1.7;">
        Klik tombol berikut untuk membuat password baru:
    </p>

    <p style="margin: 30px 0;">

        <a
            href="<?= esc($resetUrl, 'attr') ?>"
            style="
                display: inline-block;
                padding: 14px 22px;
                border-radius: 9px;
                color: #FFFFFF;
                background: #542AA6;
                text-decoration: none;
                font-weight: bold;
            "
        >
            Atur Ulang Password
        </a>

    </p>

    <p style="line-height: 1.7;">
        Tautan ini hanya berlaku selama
        <strong>15 menit</strong> dan hanya dapat digunakan satu kali.
    </p>

    <p style="line-height: 1.7;">
        Jika kamu tidak meminta pengaturan ulang password,
        abaikan email ini. Password akunmu tidak akan berubah.
    </p>

    <hr style="
        margin: 30px 0;
        border: 0;
        border-top: 1px solid #E8E3F0;
    ">

    <p style="
        color: #8B849B;
        font-size: 12px;
        line-height: 1.6;
    ">
        Email otomatis dari Sistem Persuratan
        Fakultas Ilmu Komputer Universitas AMIKOM Purwokerto.
    </p>

</div>

</body>
</html>