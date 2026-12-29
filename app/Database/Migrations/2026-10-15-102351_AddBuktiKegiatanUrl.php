<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddBuktiKegiatanUrl extends Migration
{
    public function up(): void
    {
        // Aman jika kolom sudah ditambahkan secara manual sebelumnya.
        if (!$this->db->fieldExists('bukti_kegiatan_url', 'pengajuan')) {
            $this->forge->addColumn('pengajuan', [
                'bukti_kegiatan_url' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
            ]);
        }
    }

    public function down(): void
    {
        // Menghapus kolom hanya saat migration di-rollback.
        if ($this->db->fieldExists('bukti_kegiatan_url', 'pengajuan')) {
            $this->forge->dropColumn('pengajuan', 'bukti_kegiatan_url');
        }
    }
}