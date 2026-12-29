<?php

namespace App\Controllers;

use App\Services\AuthService;

class PanduanController extends BaseController
{
    private AuthService $authService;

    public function __construct()
    {
        $this->authService = new AuthService();
    }

    /**
     * Halaman panduan penggunaan layanan persuratan.
     * Hanya bisa dibuka oleh pengguna yang sudah login.
     */
    public function index()
    {
        $user = $this->authService->getCurrentUser();

        if ($user === null) {
            return redirect()->to('/login');
        }

        $role = strtoupper((string) ($user['role'] ?? 'USER'));

        if (in_array($role, ['ADMIN', 'ADMINISTRATOR'], true)) {
            return redirect()->to('/admin/pengajuan');
        }

        return view('dashboard/panduan', [
            'user' => $user,
        ]);
    }
}
