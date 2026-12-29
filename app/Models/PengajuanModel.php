<?php

namespace App\Models;

use CodeIgniter\Model;

class PengajuanModel extends Model
{
    protected $table            = 'pengajuan';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useAutoIncrement = true;

    protected $allowedFields = [
        'user_id',
        'jenis_surat_id',
        'jenis_kegiatan',
        'bukti_kegiatan_url',
        'status',
        'submitted_at',
        'reviewed_at',
        'reviewed_by',
        'approved_at',
        'rejection_comment',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
}