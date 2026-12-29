<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin</title>
</head>
<body>

    <h1>Admin Dashboard</h1>

    <p>
        Nama:
        <strong><?= esc($user['name']) ?></strong>
    </p>

    <p>
        Email:
        <?= esc($user['email']) ?>
    </p>

    <p>
        Role:
        <?= esc($user['role']) ?>
    </p>

    <p>
        Auth + Admin Filter berhasil.
    </p>

    <a href="<?= site_url('logout') ?>">
        Logout
    </a>

</body>
</html>