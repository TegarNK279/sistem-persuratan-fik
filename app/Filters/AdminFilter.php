<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AdminFilter implements FilterInterface
{
    public function before(
        RequestInterface $request,
        $arguments = null
    ) {
        $session = service('session');

        // Belum login
        if (!$session->get('logged_in')) {
            return redirect()
                ->to('/login')
                ->with(
                    'error',
                    'Silakan login terlebih dahulu.'
                );
        }

        // Sudah login tetapi bukan ADMIN
        if (strtoupper((string) $session->get('user_role')) !== 'ADMIN') {
            return redirect()
                ->to('/dashboard')
                ->with(
                    'error',
                    'Kamu tidak memiliki akses ke halaman tersebut.'
                );
        }

        return null;
    }

    public function after(
        RequestInterface $request,
        ResponseInterface $response,
        $arguments = null
    ) {
        return $response;
    }
}