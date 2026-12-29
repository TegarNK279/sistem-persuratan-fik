<?php

namespace App\Models;

use CodeIgniter\Model;

class NomorSuratSlotModel extends Model
{
    protected $table            = 'nomor_surat_slots';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useAutoIncrement = true;

    protected $allowedFields = [
        'tahun',
        'tanggal_slot',
        'slot_ke',
        'nomor_urut',
        'status',
        'pengajuan_id',
        'used_at',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
}