
<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

$routes->get('/', 'AuthController::login');

$routes->get('/login', 'AuthController::login');
$routes->post('/login', 'AuthController::processLogin');

// Lupa Password
$routes->get(
    '/lupa-password',
    'PasswordResetController::requestForm'
);

$routes->post(
    '/lupa-password',
    'PasswordResetController::sendLink'
);

// Reset Password
$routes->get(
    '/reset-password/(:segment)',
    'PasswordResetController::resetForm/$1'
);

$routes->post(
    '/reset-password',
    'PasswordResetController::updatePassword'
);

$routes->get('/register', 'AuthController::register');
$routes->post('/register', 'AuthController::processRegister');

/*
 * Verifikasi alamat email.
 * Route ini tidak memakai filter auth karena pengguna belum login.
 */
$routes->get('/verify-email', 'AuthController::verifyEmail');
$routes->post('/verify-email', 'AuthController::processVerifyEmail');
$routes->post(
    '/verify-email/resend',
    'AuthController::resendVerificationCode'
);

$routes->get('/logout', 'AuthController::logout');

$routes->get('/dashboard', 'AuthController::dashboard', [
    'filter' => 'auth',
]);

$routes->get('/admin', 'AdminController::index', [
    'filter' => 'admin',
]);

$routes->get('/admin/pengajuan', 'AdminController::pengajuan', [
    'filter' => 'admin',
]);

$routes->get(
    '/pengajuan/surat-tugas',
    'PengajuanController::suratTugasForm',
    ['filter' => 'auth']
);

$routes->post(
    '/pengajuan/surat-tugas',
    'PengajuanController::simpanSuratTugas',
    ['filter' => 'auth']
);

$routes->get(
    '/admin/pengajuan/(:num)',
    'AdminController::detailPengajuan/$1',
    ['filter' => 'admin']
);

$routes->post(
    '/admin/pengajuan/(:num)/reject',
    'AdminController::rejectPengajuan/$1',
    ['filter' => 'admin']
);

$routes->post(
    '/admin/pengajuan/(:num)/approve',
    'AdminController::approvePengajuan/$1',
    ['filter' => 'admin']
);

/*
 * Membuat ulang dokumen untuk pengajuan yang sudah disetujui.
 */
$routes->post(
    '/admin/pengajuan/(:num)/generate-dokumen',
    'AdminController::generateDokumen/$1',
    ['filter' => 'admin']
);

/*
 * Unduh dokumen dari halaman admin.
 */
$routes->get(
    '/admin/pengajuan/(:num)/dokumen/(:segment)',
    'AdminController::downloadDokumen/$1/$2',
    ['filter' => 'admin']
);

/*
 * Unduh dokumen dari dashboard pengguna.
 * AuthController memeriksa kepemilikan pengajuan.
 */
$routes->get(
    '/pengajuan/(:num)/dokumen/(:segment)',
    'AuthController::downloadDokumen/$1/$2',
    ['filter' => 'auth']
);

/*
 * Master Data Admin.
 */
$routes->get(
    '/admin/master-data',
    'MasterDataController::index',
    ['filter' => 'admin']
);

$routes->get(
    '/admin/master-data/mitra',
    'MasterDataController::mitra',
    ['filter' => 'admin']
);

$routes->post(
    '/admin/master-data/mitra',
    'MasterDataController::simpanMitra',
    ['filter' => 'admin']
);

$routes->post(
    '/admin/master-data/mitra/(:num)/toggle',
    'MasterDataController::toggleMitra/$1',
    ['filter' => 'admin']
);

$routes->get(
    '/admin/master-data/periode',
    'MasterDataController::periode',
    ['filter' => 'admin']
);

$routes->post(
    '/admin/master-data/periode',
    'MasterDataController::simpanPeriode',
    ['filter' => 'admin']
);

$routes->post(
    '/admin/master-data/periode/(:num)/toggle',
    'MasterDataController::togglePeriode/$1',
    ['filter' => 'admin']
);

$routes->get(
    '/admin/master-data/periode/(:num)/timeline',
    'MasterDataController::timeline/$1',
    ['filter' => 'admin']
);

$routes->post(
    '/admin/master-data/periode/(:num)/timeline',
    'MasterDataController::simpanTimeline/$1',
    ['filter' => 'admin']
);

$routes->post(
    '/admin/master-data/timeline/(:num)/toggle',
    'MasterDataController::toggleTimeline/$1',
    ['filter' => 'admin']
);

/*
 * Pengajuan Surat Pengantar.
 */
$routes->get(
    '/pengajuan/surat-pengantar',
    'SuratPengantarController::form',
    ['filter' => 'auth']
);

$routes->post(
    '/pengajuan/surat-pengantar',
    'SuratPengantarController::simpan',
    ['filter' => 'auth']
);

/*
 * Edit Mitra Magang.
 */
$routes->post(
    '/admin/master-data/mitra/(:num)/edit',
    'MasterDataController::updateMitra/$1',
    ['filter' => 'admin']
);

/*
 * Edit Timeline Magang.
 */
$routes->post(
    '/admin/master-data/periode/(:num)/timeline/(:num)/edit',
    'MasterDataController::updateTimeline/$1/$2',
    ['filter' => 'admin']
);

/*
 * Arsip surat.
 */
$routes->get('/admin/arsip', 'AdminController::arsipSurat', [
    'filter' => 'admin',
]);

/*
 * Detail dan riwayat pengajuan milik pengguna.
 */
$routes->get(
    '/pengajuan/(:num)',
    'AuthController::detailPengajuan/$1',
    ['filter' => 'auth']
);

$routes->get('/riwayat-pengajuan', 'AuthController::riwayatPengajuan', [
    'filter' => 'auth',
]);

$routes->get('/panduan-pengajuan', 'PanduanController::index', [
    'filter' => 'auth',
]);